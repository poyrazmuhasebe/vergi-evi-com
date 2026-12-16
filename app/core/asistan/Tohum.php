<?php
declare(strict_types=1);

namespace App\Core\Asistan;

use App\Core\Database;

/**
 * Sohbet asistanının başlangıç içeriği (database/content/asistan.php) → asistan_dugum, asistan_secenek, asistan_niyet.
 *
 * Kural: anahtar yoksa eklenir, var olan düğüm/niyet hiç değiştirilmez. Canlıda yönetim panelinden yapılmış düzenleme, içerik
 * dosyasının yeni sürümüyle ezilmesin; yeni sürümdeki yeni düğüm ve niyetler ise sonraki bir migration'ın uygula() çağrısıyla gelir.
 * Dosya yoksa ya da bozuksa hiçbir şey yapılmaz (hata atılmaz): içerik, kurulumu ya da sürüm güncellemesini durdurmamalı.
 * Geçersiz satırlar (bilinmeyen seçenek türü, site dışı bağlantı, boş mesaj …) atlanır ve sayılır.
 */
final class Tohum
{
    public const TURLER = ['dugum', 'baglanti', 'whatsapp', 'cozuldu'];
    /** Düğüm ve niyet anahtarı: panelde ve olay sayaçlarında kimlik olarak kullanılır. */
    public const ANAHTAR_DESENI = '/^[a-z0-9][a-z0-9_-]{0,59}$/';
    public const ETIKET_EN_COK = 120;
    public const HEDEF_EN_COK = 300;
    public const MESAJ_EN_COK = 1000;

    public static function dosya(): string
    {
        return dirname(__DIR__, 3) . '/database/content/asistan.php';
    }

    /** İçerik dosyasının ham dizisi; dosya yok, okunamıyor ya da dizi döndürmüyorsa null. */
    public static function oku(?string $dosya = null): ?array
    {
        $dosya ??= self::dosya();
        if (!is_file($dosya)) {
            return null;
        }
        try {
            $v = (static fn (string $f): mixed => require $f)($dosya);
        } catch (\Throwable) {
            return null;
        }
        return is_array($v) ? $v : null;
    }

    /**
     * Ham içeriği doğrulanmış biçime çevirir.
     * @return array{dugumler: array<string, array{mesajlar: list<string>, secenekler: list<array{etiket: string, tur: string, hedef: string}>, aktif: int, sira: int}>,
     *               niyetler: array<string, array{ifadeler: list<string>, dugum: string, oncelik: int, aktif: int}>, atlanan: list<string>}
     */
    public static function duzenle(array $veri): array
    {
        $dugumler = [];
        $atlanan = [];
        $sira = 0;
        foreach ((array) ($veri['dugumler'] ?? []) as $anahtar => $d) {
            $anahtar = (string) $anahtar;
            if (!preg_match(self::ANAHTAR_DESENI, $anahtar) || !is_array($d)) {
                $atlanan[] = 'düğüm ' . mb_substr($anahtar, 0, 60) . ': geçersiz anahtar ya da yapı';
                continue;
            }
            $mesajlar = [];
            foreach ((array) ($d['mesaj'] ?? $d['mesajlar'] ?? []) as $m) {
                $m = trim(str_replace("\r\n", "\n", (string) $m));
                if ($m !== '') {
                    $mesajlar[] = mb_substr($m, 0, self::MESAJ_EN_COK);
                }
            }
            if (!$mesajlar) {
                $atlanan[] = 'düğüm ' . $anahtar . ': mesaj yok';
                continue;
            }
            $secenekler = [];
            foreach ((array) ($d['secenekler'] ?? []) as $i => $s) {
                $s = is_array($s) ? self::secenek($s) : null;
                if ($s === null) {
                    $atlanan[] = 'düğüm ' . $anahtar . ': ' . ((int) $i + 1) . '. seçenek geçersiz';
                    continue;
                }
                $secenekler[] = $s;
            }
            $dugumler[$anahtar] = ['mesajlar' => $mesajlar, 'secenekler' => $secenekler,
                'aktif' => array_key_exists('aktif', $d) ? ((bool) $d['aktif'] ? 1 : 0) : 1, 'sira' => (int) ($d['sira'] ?? ++$sira * 10)];
        }
        $niyetler = [];
        foreach ((array) ($veri['niyetler'] ?? []) as $i => $n) {
            $anahtar = is_array($n) ? (string) ($n['anahtar'] ?? '') : '';
            $dugum = is_array($n) ? (string) ($n['dugum'] ?? '') : '';
            if (!preg_match(self::ANAHTAR_DESENI, $anahtar) || !preg_match(self::ANAHTAR_DESENI, $dugum) || isset($niyetler[$anahtar])) {
                $atlanan[] = 'niyet ' . ((int) $i + 1) . ': geçersiz ya da yinelenen anahtar / düğüm';
                continue;
            }
            $ifadeler = self::ifadeler($n['ifadeler'] ?? []);
            if (!$ifadeler) {
                $atlanan[] = 'niyet ' . $anahtar . ': ifade yok';
                continue;
            }
            $niyetler[$anahtar] = ['ifadeler' => $ifadeler, 'dugum' => $dugum, 'oncelik' => max(-9, min(9, (int) ($n['oncelik'] ?? 0))),
                'aktif' => array_key_exists('aktif', $n) ? ((bool) $n['aktif'] ? 1 : 0) : 1];
        }
        return ['dugumler' => $dugumler, 'niyetler' => $niyetler, 'atlanan' => $atlanan];
    }

    /** Tek seçenek; geçersizse null. Bağlantı yalnız site içi yol ("/…", çapa serbest); "//alan" ve şemalı adres reddedilir. */
    public static function secenek(array $s): ?array
    {
        $etiket = trim((string) ($s['etiket'] ?? ''));
        $tur = (string) ($s['tur'] ?? '');
        $hedef = trim((string) ($s['hedef'] ?? ''));
        if ($etiket === '' || mb_strlen($etiket) > self::ETIKET_EN_COK || !in_array($tur, self::TURLER, true) || mb_strlen($hedef) > self::HEDEF_EN_COK) {
            return null;
        }
        if ($tur === 'dugum' && !preg_match(self::ANAHTAR_DESENI, $hedef)) {
            return null;
        }
        if ($tur === 'baglanti' && !self::siteIciYol($hedef)) {
            return null;
        }
        if ($tur === 'cozuldu') {
            $hedef = '';
        }
        return ['etiket' => $etiket, 'tur' => $tur, 'hedef' => $hedef];
    }

    public static function siteIciYol(string $yol): bool
    {
        return (bool) preg_match('#^/(?![/\\\\])[^\s<>"\'\\\\]*$#u', $yol);
    }

    /** İfadeler dizi ya da satır satır metin olabilir (panel textarea'sı satır satır yazar). @return list<string> */
    public static function ifadeler(mixed $v): array
    {
        $liste = is_array($v) ? $v : preg_split('/\R/u', (string) $v);
        $out = [];
        foreach ($liste ?: [] as $i) {
            $i = trim((string) preg_replace('/\s+/u', ' ', (string) $i));
            if ($i !== '' && mb_strlen($i) <= 120 && !in_array($i, $out, true)) {
                $out[] = $i;
            }
        }
        return $out;
    }

    /**
     * Eksik düğüm (seçenekleriyle) ve niyetleri ekler. $veri verilmezse içerik dosyası ($dosya ya da varsayılan) okunur.
     * @return array{dugum: int, secenek: int, niyet: int, atlanan: list<string>, dosya: bool}
     */
    public static function uygula(Database $db, ?array $veri = null, ?string $dosya = null): array
    {
        $sonuc = ['dugum' => 0, 'secenek' => 0, 'niyet' => 0, 'atlanan' => [], 'dosya' => false];
        $veri ??= self::oku($dosya);
        if ($veri === null) {
            return $sonuc;
        }
        $sonuc['dosya'] = true;
        $v = self::duzenle($veri);
        $sonuc['atlanan'] = $v['atlanan'];
        $now = Database::now();
        try {
            $db->transaction(static function () use ($db, $v, $now, &$sonuc): void {
                foreach ($v['dugumler'] as $anahtar => $d) {
                    if ($db->value('SELECT 1 FROM asistan_dugum WHERE anahtar = ?', [$anahtar])) {
                        continue;
                    }
                    $id = $db->insert('asistan_dugum', ['anahtar' => $anahtar, 'mesajlar' => self::json($d['mesajlar']), 'aktif' => $d['aktif'],
                        'sira' => $d['sira'], 'updated_at' => $now]);
                    $sonuc['dugum']++;
                    foreach ($d['secenekler'] as $i => $s) {
                        $db->insert('asistan_secenek', $s + ['dugum_id' => $id, 'sira' => ($i + 1) * 10]);
                        $sonuc['secenek']++;
                    }
                }
                foreach ($v['niyetler'] as $anahtar => $n) {
                    if ($db->value('SELECT 1 FROM asistan_niyet WHERE anahtar = ?', [$anahtar])) {
                        continue;
                    }
                    $db->insert('asistan_niyet', ['anahtar' => $anahtar, 'ifadeler' => implode("\n", $n['ifadeler']), 'dugum_anahtar' => $n['dugum'],
                        'oncelik' => $n['oncelik'], 'aktif' => $n['aktif'], 'updated_at' => $now]);
                    $sonuc['niyet']++;
                }
            });
        } catch (\Throwable $e) {
            // Tablolar henüz yok (migration bekliyor) ya da yazılamadı: kurulum akışı durmaz, eklenen sayısı 0 kalır
            $sonuc['atlanan'][] = 'yazılamadı: ' . mb_substr($e->getMessage(), 0, 160);
            $sonuc['dugum'] = $sonuc['secenek'] = $sonuc['niyet'] = 0;
            return $sonuc;
        }
        Veri::gecersiz();
        return $sonuc;
    }

    /**
     * Yeni kurulum verisi (dev/setup.php → seed.sql) için sıralı kimlikli satırlar; uygula() ile aynı doğrulama.
     * @return array{dugum: list<array>, secenek: list<array>, niyet: list<array>}
     */
    public static function satirlar(?array $veri, string $now): array
    {
        $out = ['dugum' => [], 'secenek' => [], 'niyet' => []];
        if ($veri === null) {
            return $out;
        }
        $v = self::duzenle($veri);
        $sid = 0;
        foreach (array_values(array_keys($v['dugumler'])) as $i => $anahtar) {
            $d = $v['dugumler'][$anahtar];
            $out['dugum'][] = [$i + 1, $anahtar, self::json($d['mesajlar']), $d['aktif'], $d['sira'], $now];
            foreach ($d['secenekler'] as $j => $s) {
                $out['secenek'][] = [++$sid, $i + 1, $s['etiket'], $s['tur'], $s['hedef'], ($j + 1) * 10];
            }
        }
        $nid = 0;
        foreach ($v['niyetler'] as $anahtar => $n) {
            $out['niyet'][] = [++$nid, $anahtar, implode("\n", $n['ifadeler']), $n['dugum'], $n['oncelik'], $n['aktif'], $now];
        }
        return $out;
    }

    public static function json(array $mesajlar): string
    {
        return (string) json_encode(array_values($mesajlar), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
