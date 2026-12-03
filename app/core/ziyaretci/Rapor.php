<?php
declare(strict_types=1);

namespace App\Core\Ziyaretci;

use App\Core\Database;

/**
 * Ziyaretçi paneli sorguları (salt okuma). Tüm sorgular hazırlanmış ifadeyle; sütun/tablo adları yalnız sabitlerden gelir.
 * "Ziyaretçi" sayıları çerezsiz günlük özete dayanır: bir aralıktaki toplam, günlük tekil ziyaretçilerin TOPLAMIDIR
 * (aynı kişi iki farklı günde iki kez sayılır; özet her gün değiştiği için günler arası eşleştirme bilerek yapılamaz).
 */
final class Rapor
{
    public const CANLI_DAKIKA = 5;
    public const LISTE_TAVAN = 150;
    public const EN_UZUN_ARALIK = 366;

    /**
     * Son CANLI_DAKIKA dakikadaki ziyaretçiler (veritabanı + henüz aktarılmamış kuyruk). İnsanlar ve botlar ayrı.
     * @return array{simdi: string, insan: list<array>, bot: list<array>, sayfalar: list<array{0: string, 1: int}>, insanSayi: int, botSayi: int, goruntuleme: int}
     */
    public static function canli(?Database $db = null, ?int $simdi = null): array
    {
        $db ??= Database::instance();
        $simdi ??= time();
        $bas = $simdi - self::CANLI_DAKIKA * 60;
        $satirlar = $db->fetchAll('SELECT zaman, ziyaretci, ip, yol, durum, cihaz, tarayici, os, bot, ulke, bolge, sehir, kaynak, motor FROM '
            . Depo::TABLO . ' WHERE zaman >= ? ORDER BY zaman', [date('Y-m-d H:i:s', $bas)]);
        foreach (self::kuyrukSatirlari($bas) as $r) {
            $satirlar[] = $r;
        }
        $grup = [];
        $sayfa = [];
        $goruntuleme = 0;
        foreach ($satirlar as $r) {
            $z = (string) $r['ziyaretci'];
            $t = strtotime((string) $r['zaman']);
            if ($t < $bas) {
                continue;
            }
            $g = &$grup[$z];
            if ($g === null) {
                $g = ['z' => $z, 'ip' => (string) $r['ip'], 'ilk' => $t, 'son' => $t, 'adet' => 0, 'sayfa' => '', 'durum' => 0, 'cihaz' => (string) $r['cihaz'],
                    'tarayici' => (string) $r['tarayici'], 'os' => (string) $r['os'], 'bot' => (string) $r['bot'], 'ulke' => (string) $r['ulke'],
                    'sehir' => (string) $r['sehir'], 'bolge' => (string) $r['bolge'], 'kaynak' => '', 'motor' => ''];
            }
            $g['adet']++;
            if ($t >= $g['son']) {
                $g['son'] = $t;
                $g['sayfa'] = (string) $r['yol'];
                $g['durum'] = (int) $r['durum'];
            }
            $g['ilk'] = min($g['ilk'], $t);
            if ($g['kaynak'] === '' && (string) $r['kaynak'] !== '') {
                $g['kaynak'] = (string) $r['kaynak'];
                $g['motor'] = (string) $r['motor'];
            }
            unset($g);
            if ((string) $r['bot'] === '') {
                $goruntuleme++;
                if ((int) $r['durum'] < 400) {
                    $sayfa[(string) $r['yol']] = ($sayfa[(string) $r['yol']] ?? 0) + 1;
                }
            }
        }
        $insan = $bot = [];
        foreach ($grup as $g) {
            $g['gun'] = date('Y-m-d', $g['ilk']);
            if ($g['bot'] === '') {
                $insan[] = $g;
            } else {
                $bot[] = $g;
            }
        }
        $sirala = static fn (array $a, array $b): int => $b['son'] <=> $a['son'];
        usort($insan, $sirala);
        usort($bot, $sirala);
        arsort($sayfa);
        $sayfalar = [];
        foreach (array_slice($sayfa, 0, 10, true) as $y => $n) {
            $sayfalar[] = [(string) $y, $n];
        }
        return ['simdi' => date('H:i:s', $simdi), 'insan' => array_slice($insan, 0, self::LISTE_TAVAN), 'bot' => array_slice($bot, 0, self::LISTE_TAVAN),
            'sayfalar' => $sayfalar, 'insanSayi' => count($insan), 'botSayi' => count($bot), 'goruntuleme' => $goruntuleme];
    }

    /** Henüz aktarılmamış kuyruk dosyalarındaki ($bas sonrası) satırlar, ayrıntı satırı biçiminde. */
    public static function kuyrukSatirlari(int $bas): array
    {
        $out = [];
        foreach (glob(Kayit::dizin() . '/kuyruk-*.jsonl') ?: [] as $f) {
            if (!preg_match('/kuyruk-(\d{12})\.jsonl$/', $f, $m) || strtotime(substr($m[1], 0, 8) . ' ' . substr($m[1], 8, 2) . ':' . substr($m[1], 10, 2)) + 60 < $bas) {
                continue;
            }
            foreach (@file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $l) {
                $j = json_decode($l, true);
                if (is_array($j) && (float) ($j['t'] ?? 0) >= $bas && ($r = Depo::satir($j)) !== null) {
                    $out[] = $r;
                }
            }
        }
        return $out;
    }

    /**
     * Geçmiş: [bas, bit] gün aralığı (bit dahil). Tamamlanmış günler toplam tablolarından, bugün ayrıntıdan.
     * @return array{gunler: array<string, array{0: array{0:int,1:int}, 1: array{0:int,1:int}}>, saatler: array<string, array<int, array{0:int,1:int}>>, boyut: array<string, list<array{d: string, g: int, z: int}>>, toplam: array<int, array{0:int,1:int}>}
     */
    public static function gecmis(string $bas, string $bit, ?Database $db = null, ?int $simdi = null): array
    {
        $db ??= Database::instance();
        $simdi ??= time();
        $bugun = date('Y-m-d', $simdi);
        $gunler = [];
        for ($g = $bas; $g <= $bit; $g = date('Y-m-d', strtotime($g . ' +1 day'))) {
            $gunler[$g] = [0 => [0, 0], 1 => [0, 0]];
        }
        $boyut = [];
        $saatler = [];
        $ekle = static function (string $b, string $d, int $bot, int $g, int $z) use (&$boyut): void {
            $boyut[$b][$bot][$d][0] = ($boyut[$b][$bot][$d][0] ?? 0) + $g;
            $boyut[$b][$bot][$d][1] = ($boyut[$b][$bot][$d][1] ?? 0) + $z;
        };
        $kapali = min($bit, date('Y-m-d', strtotime($bugun . ' -1 day')));
        if ($bas <= $kapali) {
            foreach ($db->fetchAll('SELECT gun, boyut, deger, bot, SUM(goruntuleme) g, SUM(ziyaretci) z FROM ' . Depo::GUNLUK
                . ' WHERE gun >= ? AND gun <= ? GROUP BY gun, boyut, deger, bot', [$bas, $kapali]) as $r) {
                if ($r['boyut'] === 'toplam') {
                    $gunler[substr((string) $r['gun'], 0, 10)][(int) $r['bot']] = [(int) $r['g'], (int) $r['z']];
                } else {
                    $ekle((string) $r['boyut'], (string) $r['deger'], (int) $r['bot'], (int) $r['g'], (int) $r['z']);
                }
            }
            foreach ($db->fetchAll('SELECT saat, bot, goruntuleme g, ziyaretci z FROM ' . Depo::SAATLIK . ' WHERE saat >= ? AND saat < ?',
                [$bas . ' 00:00:00', date('Y-m-d', strtotime($kapali . ' +1 day')) . ' 00:00:00']) as $r) {
                $saatler[substr((string) $r['saat'], 0, 13)][(int) $r['bot']] = [(int) $r['g'], (int) $r['z']];
            }
        }
        if ($bas <= $bugun && $bit >= $bugun) {
            $v = Depo::gunVerisi($db, $bugun);
            foreach (self::kuyrukSatirlari(strtotime($bugun . ' 00:00:00')) as $r) {
                // Aktarılmamış son dakika: yalnız toplamlara eklenir (yaklaşık; tekil sayı ayrı kümede tutulmaz)
                $b = (string) $r['bot'] === '' ? 0 : 1;
                $v['toplam'][$b][0]++;
                $s = substr((string) $r['zaman'], 0, 13);
                $v['saatlik'][$s][$b][0] = ($v['saatlik'][$s][$b][0] ?? 0) + 1;
                $v['saatlik'][$s][$b][1] ??= 0;
            }
            $gunler[$bugun] = $v['toplam'];
            foreach ($v['saatlik'] as $s => $bl) {
                $saatler[$s] = $bl;
            }
            foreach ($v['boyut'] as $b => $degerler) {
                foreach ($degerler as $d => $botlar) {
                    foreach ($botlar as $bot => $t) {
                        $ekle($b, (string) $d, (int) $bot, $t[0], $t[1]);
                    }
                }
            }
        }
        $liste = [];
        foreach ($boyut as $b => $botlar) {
            foreach ($botlar as $bot => $degerler) {
                uasort($degerler, static fn ($x, $y) => $y[0] <=> $x[0]);
                foreach (array_slice($degerler, 0, 50, true) as $d => $t) {
                    $liste[$b][$bot][] = ['d' => (string) $d, 'g' => $t[0], 'z' => $t[1]];
                }
            }
        }
        ksort($saatler);
        $toplam = [0 => [0, 0], 1 => [0, 0]];
        foreach ($gunler as $t) {
            foreach ([0, 1] as $b) {
                $toplam[$b][0] += $t[$b][0];
                $toplam[$b][1] += $t[$b][1];
            }
        }
        return ['gunler' => $gunler, 'saatler' => $saatler, 'boyut' => $liste, 'toplam' => $toplam];
    }

    /**
     * Tek ziyaretçinin oturum yolu (günlük özet) — sayfa sırası ve sayfada kalma süresi (bir sonraki isteğe kadar; 30 dk'dan uzunsa
     * yeni oturum sayılır, süre boş). @return list<array>
     */
    public static function ziyaretci(string $z, ?Database $db = null): array
    {
        $db ??= Database::instance();
        if (!preg_match('/^[0-9a-f]{16}$/', $z)) {
            return [];
        }
        $rows = $db->fetchAll('SELECT zaman, ip, yontem, yol, durum, cihaz, tarayici, os, bot, ulke, bolge, sehir, kaynak, motor, ua FROM ' . Depo::TABLO
            . ' WHERE ziyaretci = ? ORDER BY zaman, id LIMIT 1000', [$z]);
        foreach (self::kuyrukSatirlari(time() - 600) as $r) {
            if ($r['ziyaretci'] === $z) {
                $rows[] = $r;
            }
        }
        usort($rows, static fn ($a, $b) => strcmp((string) $a['zaman'], (string) $b['zaman']));
        $n = count($rows);
        for ($i = 0; $i < $n; $i++) {
            $sonraki = $i + 1 < $n ? strtotime((string) $rows[$i + 1]['zaman']) - strtotime((string) $rows[$i]['zaman']) : null;
            $rows[$i]['sure'] = $sonraki !== null && $sonraki <= 1800 ? $sonraki : null;
            $rows[$i]['yeniOturum'] = $i === 0 || strtotime((string) $rows[$i]['zaman']) - strtotime((string) $rows[$i - 1]['zaman']) > 1800;
        }
        return $rows;
    }

    /** Bir IP'nin istekleri (yeniden eskiye, en çok 500) ve özeti. */
    public static function ip(string $ip, ?Database $db = null): array
    {
        $db ??= Database::instance();
        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return ['rows' => [], 'ozet' => null];
        }
        $rows = $db->fetchAll('SELECT zaman, ziyaretci, yontem, yol, durum, cihaz, tarayici, os, bot, ulke, sehir, kaynak, motor FROM ' . Depo::TABLO
            . ' WHERE ip = ? ORDER BY zaman DESC, id DESC LIMIT 500', [$ip]);
        $ozet = $db->fetch('SELECT COUNT(*) g, COUNT(DISTINCT ziyaretci) z, MIN(zaman) ilk, MAX(zaman) son, SUM(CASE WHEN durum = 404 THEN 1 ELSE 0 END) n404,'
            . ' SUM(CASE WHEN durum = 429 THEN 1 ELSE 0 END) n429 FROM ' . Depo::TABLO . ' WHERE ip = ?', [$ip]);
        return ['rows' => $rows, 'ozet' => $ozet];
    }

    /** Bot ve güvenlik görünümü: son $saat saat. */
    public static function guvenlik(int $saat, ?Database $db = null, ?int $simdi = null): array
    {
        $db ??= Database::instance();
        $simdi ??= time();
        $a = [date('Y-m-d H:i:s', $simdi - $saat * 3600)];
        $t = Depo::TABLO;
        $say = "COUNT(*) g, SUM(CASE WHEN durum = 404 THEN 1 ELSE 0 END) n404, SUM(CASE WHEN durum = 429 THEN 1 ELSE 0 END) n429, MAX(bot) bot, MAX(ulke) ulke, COUNT(DISTINCT yol) yollar, MAX(zaman) son";
        return [
            'botlar' => $db->fetchAll("SELECT bot, COUNT(*) g, COUNT(DISTINCT ip) ipler, MAX(zaman) son FROM {$t} WHERE zaman >= ? AND bot <> '' GROUP BY bot ORDER BY g DESC LIMIT 50", $a),
            'toplam' => $db->fetch("SELECT COUNT(*) g, SUM(CASE WHEN bot <> '' THEN 1 ELSE 0 END) bot, SUM(CASE WHEN durum = 404 THEN 1 ELSE 0 END) n404,"
                . " SUM(CASE WHEN durum = 429 THEN 1 ELSE 0 END) n429, COUNT(DISTINCT ip) ipler FROM {$t} WHERE zaman >= ?", $a),
            'ipler' => $db->fetchAll("SELECT ip, {$say} FROM {$t} WHERE zaman >= ? GROUP BY ip ORDER BY g DESC LIMIT 50", $a),
            'avcilar' => $db->fetchAll("SELECT ip, {$say} FROM {$t} WHERE zaman >= ? GROUP BY ip HAVING SUM(CASE WHEN durum = 404 THEN 1 ELSE 0 END) >= 5 ORDER BY n404 DESC LIMIT 50", $a),
            'yollar404' => $db->fetchAll("SELECT yol, COUNT(*) g, COUNT(DISTINCT ip) ipler FROM {$t} WHERE zaman >= ? AND durum = 404 GROUP BY yol ORDER BY g DESC LIMIT 30", $a),
            'sinir' => $db->fetchAll("SELECT ip, {$say} FROM {$t} WHERE zaman >= ? GROUP BY ip HAVING SUM(CASE WHEN durum = 429 THEN 1 ELSE 0 END) > 0 ORDER BY n429 DESC LIMIT 50", $a),
            // Davranış: tarayıcı gibi görünen (bot adı yok) ama bir dakikada ŞUPHE_DAKIKA+ istek atan IP'ler
            'supheli' => $db->fetchAll("SELECT ip, MAX(c) tepe, SUM(c) g, MAX(dk) son FROM (SELECT ip, SUBSTR(zaman, 1, 16) dk, COUNT(*) c FROM {$t}"
                . " WHERE zaman >= ? AND bot = '' GROUP BY ip, SUBSTR(zaman, 1, 16)) x GROUP BY ip HAVING MAX(c) >= " . self::SUPHE_DAKIKA . ' ORDER BY tepe DESC LIMIT 50', $a),
            'asanlar' => self::asanlar($db, $a[0]),
        ];
    }

    /**
     * IP başına kayıt sınırını (Depo::IP_DAKIKA_SINIR / IP_GUNLUK_SINIR) aşan IP'ler: aşan istekler ayrıntıya yazılmadı, yalnız sayıldı.
     * @return list<array{ip: string, adet: int, tepe: int, son: string}>
     */
    public static function asanlar(Database $db, string $bas): array
    {
        try {
            return $db->fetchAll('SELECT ip, SUM(adet) adet, MAX(tepe) tepe, MAX(son) son FROM ' . Depo::ASIM
                . ' WHERE son >= ? GROUP BY ip ORDER BY adet DESC LIMIT 50', [$bas]);
        } catch (\Throwable) {
            return []; // tablo yok (migration 0077 uygulanmadı)
        }
    }

    /** Bir dakikada bu kadar ve üstü sayfa isteği atan "insan" görünümlü IP şüpheli sayılır. */
    public const SUPHE_DAKIKA = 30;
}
