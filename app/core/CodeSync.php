<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Araç kodundaki kayıt bilgisini (app/tools/<modul>/meta.php) veritabanıyla karşılaştırır ve seçilen alanları aktarır.
 *
 * Panel düzenlemesini korumak için her alanın en son koddan aktarılan değerinin özeti code_sync tablosunda tutulur:
 *  - same      : veritabanı = kod (işlem yok)
 *  - code      : veritabanı son aktarımla aynı, kod değişmiş → güvenle güncellenebilir (önceden seçili)
 *  - conflict  : veritabanı son aktarımdan sonra panelde değiştirilmiş → kullanıcı karar verir (seçili değil)
 *  - unknown   : aktarım geçmişi yok → panelde düzenlenip düzenlenmediği bilinmiyor (seçili değil)
 * Ayarlar (Yıllık Parametreler) yalnızca EKSİKSE eklenir; var olan değer asla değiştirilmez.
 */
final class CodeSync
{
    public const FIELDS = [
        'module' => 'Modül',
        'status' => 'Durum',
        'name' => 'Ad',
        'menu_label' => 'Menü etiketi',
        'short_desc' => 'Kısa açıklama',
        'intro' => 'Giriş metni',
        'content' => 'İçerik',
        'faq_json' => 'SSS',
    ];

    /** @return array<string, array> slug => meta (+module) */
    public static function metas(): array
    {
        $out = [];
        foreach (glob(APP_PATH . '/tools/*/meta.php') ?: [] as $f) {
            $m = require $f;
            if (is_array($m) && !empty($m['slug'])) {
                $out[(string) $m['slug']] = $m + ['module' => basename(dirname($f))];
            }
        }
        ksort($out);
        return $out;
    }

    /** meta.php'deki alanları veritabanı biçimine çevirir (yalnızca tanımlı olanlar). */
    public static function codeValues(array $m): array
    {
        $v = ['module' => (string) $m['module']];
        foreach (['status', 'name', 'menu_label', 'short_desc', 'intro', 'content'] as $k) {
            if (isset($m[$k])) {
                $v[$k] = (string) $m[$k];
            }
        }
        if (isset($v['status']) && !in_array($v['status'], ['live', 'beta', 'planned'], true)) {
            unset($v['status']);
        }
        if (isset($m['faq'])) {
            $v['faq_json'] = json_encode($m['faq'], JSON_UNESCAPED_UNICODE);
        }
        return $v;
    }

    /** Yeni araç için arama anahtar kelimeleri: meta.php 'keywords' (metin ya da dizi) ya da database/content/arama-anahtar-kelimeleri.php */
    public static function keywordsOf(array $m, string $slug): string
    {
        $kw = $m['keywords'] ?? null;
        if (is_array($kw)) {
            $kw = implode(', ', array_filter(array_map(static fn ($k) => is_scalar($k) ? trim((string) $k) : '', $kw), static fn ($k) => $k !== ''));
        }
        if (!is_string($kw)) {
            $seed = require ROOT_PATH . '/database/content/arama-anahtar-kelimeleri.php';
            $kw = is_string($seed[$slug] ?? null) ? $seed[$slug] : '';
        }
        return mb_substr($kw, 0, 500);
    }

    public static function hash(?string $v): string
    {
        return hash('sha256', self::norm($v));
    }

    private static function norm(?string $v): string
    {
        return rtrim(str_replace("\r\n", "\n", (string) $v));
    }

    /**
     * @return array{tools: array<int, array>, settings: array<int, array>, counts: array<string, int>}
     */
    public static function diff(bool $record = true): array
    {
        $db = Database::instance();
        $hashes = [];
        foreach ($db->fetchAll('SELECT tool_slug, field, hash FROM code_sync') as $r) {
            $hashes[$r['tool_slug']][$r['field']] = $r['hash'];
        }
        $tools = [];
        $counts = ['code' => 0, 'conflict' => 0, 'unknown' => 0, 'missing' => 0];
        foreach (self::metas() as $slug => $m) {
            $row = $db->fetch('SELECT * FROM tools WHERE slug = ?', [$slug]);
            if (!$row) {
                $tools[] = ['slug' => $slug, 'module' => $m['module'], 'name' => (string) ($m['name'] ?? $slug), 'missing' => true,
                    'insertable' => isset($m['name'], $m['category']), 'fields' => []];
                $counts['missing']++;
                continue;
            }
            $fields = [];
            foreach (self::codeValues($m) as $f => $code) {
                $cur = (string) ($row[$f] ?? '');
                if (self::norm($cur) === self::norm($code)) {
                    if ($record && ($hashes[$slug][$f] ?? '') !== self::hash($code)) {
                        self::record($slug, $f, $code); // eşit alanın geçmişini başlat
                    }
                    continue;
                }
                $last = $hashes[$slug][$f] ?? null;
                $state = $last === null ? 'unknown' : ($last === self::hash($cur) ? 'code' : 'conflict');
                $counts[$state]++;
                $fields[$f] = ['db' => $cur, 'code' => $code, 'state' => $state];
            }
            if ($fields) {
                $tools[] = ['slug' => $slug, 'module' => $m['module'], 'name' => (string) $row['name'], 'missing' => false, 'insertable' => false, 'fields' => $fields];
            }
        }

        $settings = [];
        foreach (self::metas() as $slug => $m) {
            foreach ($m['settings'] ?? [] as $s) {
                if (!$db->value('SELECT 1 FROM settings WHERE skey = ?', [$s[0]])) {
                    $settings[] = ['key' => (string) $s[0], 'value' => (string) $s[1], 'label' => (string) ($s[2] ?? ''), 'sort' => (int) ($s[3] ?? 50), 'tool' => $slug];
                }
            }
        }
        return ['tools' => $tools, 'settings' => $settings, 'counts' => $counts];
    }

    /** Bekleyen (önceden seçilecek) değişiklik var mı? Özet ekranı için. */
    public static function pendingCount(): int
    {
        try {
            $d = Cache::remember('code_sync_pending', 300, static fn () => self::diff(false));
            return $d['counts']['code'] + $d['counts']['missing'] + count($d['settings']);
        } catch (\Throwable) {
            return 0;
        }
    }

    private static function record(string $slug, string $field, string $value): void
    {
        $db = Database::instance();
        $db->delete('code_sync', 'tool_slug = ? AND field = ?', [$slug, $field]);
        $db->insert('code_sync', ['tool_slug' => $slug, 'field' => $field, 'hash' => self::hash($value), 'synced_at' => Database::now()]);
    }

    /**
     * Seçilen alanları uygular.
     * @param array<string, string[]> $selection slug => [alan, ...]
     * @param string[] $settingKeys eklenecek eksik ayar anahtarları
     * @param string[] $insertSlugs eklenecek eksik araçlar (meta.php'de name + category varsa)
     * @return array{fields: int, settings: int, tools: int}
     */
    public static function apply(array $selection, array $settingKeys = [], array $insertSlugs = []): array
    {
        $db = Database::instance();
        $metas = self::metas();
        $res = ['fields' => 0, 'settings' => 0, 'tools' => 0];

        $db->transaction(function () use ($db, $metas, $selection, $settingKeys, $insertSlugs, &$res): void {
            foreach ($selection as $slug => $fields) {
                if (!isset($metas[$slug]) || !is_array($fields)) {
                    continue;
                }
                $code = self::codeValues($metas[$slug]);
                $upd = [];
                foreach ($fields as $f) {
                    if (isset(self::FIELDS[$f], $code[$f])) {
                        $upd[$f] = $code[$f];
                    }
                }
                if ($upd && $db->value('SELECT 1 FROM tools WHERE slug = ?', [$slug])) {
                    // İçerik alanı değiştiyse içerik tarihi (sitemap lastmod, JSON-LD dateModified) de ilerler (Seo::contentDate)
                    $touch = array_intersect_key($upd, array_flip(Seo::CONTENT_FIELDS)) ? ['content_updated_at' => Database::now()] : [];
                    $db->update('tools', $upd + ['updated_at' => Database::now()] + $touch, 'slug = :s', ['s' => $slug]);
                    foreach ($upd as $f => $v) {
                        self::record($slug, $f, $v);
                    }
                    $res['fields'] += count($upd);
                }
            }

            $wanted = array_flip($settingKeys);
            foreach ($metas as $m) {
                foreach ($m['settings'] ?? [] as $s) {
                    if (isset($wanted[$s[0]]) && !$db->value('SELECT 1 FROM settings WHERE skey = ?', [$s[0]])) {
                        $row = ['skey' => (string) $s[0], 'svalue' => (string) $s[1], 'sgroup' => 'parametreler',
                            'label' => mb_substr((string) ($s[2] ?? ''), 0, 255), 'stype' => 'text', 'sort_order' => (int) ($s[3] ?? 50), 'updated_at' => Database::now()];
                        try {
                            // Varsayılan değer (Site Ayarları → "Varsayılana dön"; migration 0041 sütunu ekler)
                            $db->insert('settings', $row + ['default_value' => (string) $s[1]]);
                        } catch (\PDOException) {
                            $db->insert('settings', $row); // 0041 henüz uygulanmamış kurulum
                        }
                        $res['settings']++;
                        unset($wanted[$s[0]]);
                    }
                }
            }

            foreach ($insertSlugs as $slug) {
                $m = $metas[$slug] ?? null;
                if (!$m || !isset($m['name'], $m['category']) || $db->value('SELECT 1 FROM tools WHERE slug = ?', [$slug])) {
                    continue;
                }
                $catId = $db->value('SELECT id FROM tool_categories WHERE slug = ?', [(string) $m['category']]);
                $code = self::codeValues($m);
                $db->insert('tools', $code + [
                    'slug' => $slug, 'category_id' => $catId ?: null, 'icon' => (string) ($m['icon'] ?? 'calc'),
                    'status' => $code['status'] ?? 'beta',
                    'is_active' => 0, // yeni araç pasif eklenir; yayına almak panelden yapılır
                    'is_featured' => 0, 'sort_order' => 999, 'updated_at' => Database::now(), 'created_at' => Database::now(),
                    'content_updated_at' => Database::now(),
                    // Arama anahtar kelimeleri: meta.php 'keywords' ya da database/content/arama-anahtar-kelimeleri.php
                    'keywords' => self::keywordsOf($m, $slug),
                ]);
                foreach ($code as $f => $v) {
                    self::record($slug, $f, $v);
                }
                $res['tools']++;
            }
        });
        self::diff(true); // kodla eşit alanların eşitleme geçmişini başlat (yalnızca POST işleminde)
        Cache::clear();
        return $res;
    }

    /**
     * Satır bazlı basit fark (LCS). Önizleme içindir.
     * @return array<int, array{0: string, 1: string}> [' '|'-'|'+', satır]
     */
    public static function lineDiff(string $old, string $new, int $maxLines = 400): array
    {
        $a = explode("\n", self::norm($old));
        $b = explode("\n", self::norm($new));
        if (count($a) > $maxLines || count($b) > $maxLines) {
            return [['-', '(' . count($a) . ' satır)'], ['+', '(' . count($b) . ' satır) — fark gösterilemeyecek kadar uzun']];
        }
        $n = count($a);
        $m = count($b);
        $L = array_fill(0, $n + 1, array_fill(0, $m + 1, 0));
        for ($i = $n - 1; $i >= 0; $i--) {
            for ($j = $m - 1; $j >= 0; $j--) {
                $L[$i][$j] = $a[$i] === $b[$j] ? $L[$i + 1][$j + 1] + 1 : max($L[$i + 1][$j], $L[$i][$j + 1]);
            }
        }
        $out = [];
        $i = $j = 0;
        while ($i < $n && $j < $m) {
            if ($a[$i] === $b[$j]) {
                $out[] = [' ', $a[$i]];
                $i++;
                $j++;
            } elseif ($L[$i + 1][$j] >= $L[$i][$j + 1]) {
                $out[] = ['-', $a[$i++]];
            } else {
                $out[] = ['+', $b[$j++]];
            }
        }
        while ($i < $n) {
            $out[] = ['-', $a[$i++]];
        }
        while ($j < $m) {
            $out[] = ['+', $b[$j++]];
        }
        // Değişmeyen uzun blokları kısalt (2 satır bağlam).
        $keep = [];
        foreach ($out as $k => [$t]) {
            if ($t !== ' ') {
                for ($x = max(0, $k - 2); $x <= min(count($out) - 1, $k + 2); $x++) {
                    $keep[$x] = true;
                }
            }
        }
        $short = [];
        $gap = false;
        foreach ($out as $k => $line) {
            if (isset($keep[$k])) {
                $short[] = $line;
                $gap = false;
            } elseif (!$gap) {
                $short[] = ['…', ''];
                $gap = true;
            }
        }
        return $short;
    }
}
