<?php
declare(strict_types=1);

namespace App\Core\Ziyaretci;

use App\Core\Config;
use App\Core\Database;

/**
 * Ziyaretçi kayıtlarının veritabanı tarafı (migration 0074):
 *  - ziyaretci_kayitlari: istek ayrıntısı (tam IP, UA, yol, durum, cihaz, konum, kaynak alan adı). SAKLAMA_GUN (30) gün sonra silinir.
 *  - ziyaretci_saatlik (saat × insan/bot) ve ziyaretci_gunluk (gün × boyut × değer × insan/bot): anonim toplamlar, KALICI.
 *    Kişisel veri içermez: IP, özet, UA yoktur; "ziyaretçi" o saatin/günün tekil özet SAYISIDIR. Sayfa boyutu yalnız < 400
 *    yanıtlardan ve günde en çok BOYUT_TAVAN değer tutulur (404 tarayan botların uydurma adresleri toplamlara girmez).
 * Toplamlar yalnız TAMAMLANMIŞ günler için üretilir (ozetle: dünden geriye, kuyrukta o güne ait dosya kalmadıysa); bugünün
 * değerleri panelde doğrudan ayrıntı tablosundan hesaplanır. Ayrıntı silinmeden önce o günün toplamı mutlaka üretilmiş olur.
 *
 * Büyüme tahmini (satır ≈ 260 bayt veri + 4 ikincil indeks ≈ 150 bayt → ~0,4 KB): günde 5.000 istek (bot dahil) → ~2 MB/gün,
 * 30 günlük pencere ~60 MB, ~150 bin satır; günde 20.000 istekte ~240 MB. Toplamlar günde ≈ 1.500 satır × ~60 bayt ≈ 0,1 MB
 * (yılda ~35 MB). Günlük üst sınır GUNLUK_TAVAN satırı aşan istekler ayrıntıya yazılmaz (sel saldırısında tablo sınırlı kalır).
 * Tek IP bu tavanı dolduramasın diye IP başına sınır da vardır (IP_DAKIKA_SINIR / IP_GUNLUK_SINIR): aşan istekler ayrıntıya
 * yazılmaz, yalnız ziyaretci_asim sayacında (gün × IP: adet, dakika tepesi) toplanır; güvenlik ekranında "sınırı aşan IP"
 * olarak görünür, 30 gün sonra ayrıntıyla birlikte silinir (anonim gün toplamı ziyaretci_gunluk'ta boyut 'asim' olarak kalır).
 */
final class Depo
{
    public const TABLO = 'ziyaretci_kayitlari';
    public const ASIM = 'ziyaretci_asim';
    /** Tek IP'nin bir dakikada / bir günde ayrıntıya yazılan en çok satırı (fazlası yalnız ASIM sayacına). */
    public const IP_DAKIKA_SINIR = 60;
    public const IP_GUNLUK_SINIR = 3000;
    /** ziyaretci_gunluk.deger sütun uzunluğu; uzun değer kesilir + özet eklenir (kesilen iki yol aynı anahtara düşmesin). */
    public const DEGER_UZUNLUK = 190;
    public const SAATLIK = 'ziyaretci_saatlik';
    public const GUNLUK = 'ziyaretci_gunluk';
    public const SAKLAMA_GUN = 30;
    public const GUNLUK_TAVAN = 400000;
    public const BOYUT_TAVAN = 300;
    /** Kuyruk dosyası bu kadar gün aktarılamazsa (veritabanı uzun süre yok) silinir: tam IP saklama süresi aşılmasın. */
    public const KUYRUK_EN_ESKI_GUN = 7;
    /** İnsan ziyaretçi boyutları: boyut adı => ayrıntı sütunu */
    public const BOYUTLAR = ['sayfa' => 'yol', 'kaynak' => 'kaynak', 'motor' => 'motor', 'cihaz' => 'cihaz', 'tarayici' => 'tarayici', 'os' => 'os', 'ulke' => 'ulke'];
    private const SUTUNLAR = ['zaman', 'ziyaretci', 'ip', 'yontem', 'yol', 'durum', 'cihaz', 'tarayici', 'os', 'bot', 'ulke', 'bolge', 'sehir', 'kaynak', 'motor', 'ua'];

    /**
     * Kuyruk satırını ayrıntı satırına çevirir (UA çözümleme + konum). Geçersiz satır → null.
     * @return array<string, string|int>|null
     */
    public static function satir(array $s): ?array
    {
        if (!isset($s['t'], $s['ip'], $s['z'], $s['y']) || !is_numeric($s['t']) || filter_var((string) $s['ip'], FILTER_VALIDATE_IP) === false) {
            return null;
        }
        $ua = mb_substr(mb_scrub((string) ($s['ua'] ?? ''), 'UTF-8'), 0, 400);
        $c = Cozumleyici::ua($ua, !empty($s['l']));
        [$ulke, $bolge, $sehir] = GeoIp::bul((string) $s['ip']);
        $kesik = static fn ($v, int $n): string => mb_substr(mb_scrub((string) $v, 'UTF-8'), 0, $n);
        return [
            'zaman' => date('Y-m-d H:i:s', (int) $s['t']),
            'ziyaretci' => preg_match('/^[0-9a-f]{16}$/', (string) $s['z']) ? (string) $s['z'] : str_repeat('0', 16),
            'ip' => (string) $s['ip'],
            'yontem' => ($s['m'] ?? 'G') === 'P' ? 'P' : 'G',
            'yol' => $kesik($s['y'], 255),
            'durum' => max(0, min(999, (int) ($s['d'] ?? 200))),
            'cihaz' => $c['cihaz'],
            'tarayici' => $kesik($c['tarayici'], 30),
            'os' => $kesik($c['os'], 30),
            'bot' => $kesik($c['bot'], 40),
            'ulke' => $kesik($ulke, 2),
            'bolge' => $kesik($bolge, 80),
            'sehir' => $kesik($sehir, 80),
            'kaynak' => $kesik($s['k'] ?? '', 100),
            'motor' => $kesik($s['s'] ?? '', 20),
            'ua' => $ua,
        ];
    }

    /** Kuyruk dosyasının dakikası (Unix zamanı) — ad: kuyruk-YYYYmmddHHii.jsonl[.isleniyor|.hata] */
    private static function dakika(string $dosya): ?int
    {
        if (!preg_match('/kuyruk-(\d{12})\.jsonl(?:\.isleniyor|\.hata)?$/', $dosya, $m)) {
            return null;
        }
        $t = \DateTimeImmutable::createFromFormat('YmdHi', $m[1]);
        return $t ? $t->setTime((int) $t->format('H'), (int) $t->format('i'), 0)->getTimestamp() : null;
    }

    /**
     * Tamamlanmış dakikaların kuyruk dosyalarını veritabanına aktarır. Dosya önce ".isleniyor" adıyla sahiplenilir (aynı anda
     * iki aktarım aynı dosyayı işlemez), satırlar tek işlemde eklenir, sonra dosya silinir. Hata olursa dosya geri adlandırılır.
     * @return int aktarılan satır
     */
    public static function aktar(?Database $db = null, ?int $simdi = null): int
    {
        $db ??= Database::instance();
        $simdi ??= time();
        $dizin = Kayit::dizin();
        $toplam = 0;
        $gunler = [];
        $dosyalar = array_merge(glob($dizin . '/kuyruk-*.jsonl') ?: [], glob($dizin . '/kuyruk-*.jsonl.isleniyor') ?: []);
        sort($dosyalar);
        foreach ($dosyalar as $f) {
            $dk = self::dakika($f);
            if ($dk === null) {
                continue;
            }
            if (str_ends_with($f, '.isleniyor')) {
                // Yarıda kalmış aktarım (süreç öldü): 10 dakikadan eskiyse yeniden dene
                if (@filemtime($f) > $simdi - 600) {
                    continue;
                }
                $is = $f;
            } else {
                if ($dk + 60 + 3 > $simdi) {
                    continue; // dakika henüz bitmedi (+3 sn yazımı süren istekler için pay)
                }
                $is = $f . '.isleniyor';
                if (!@rename($f, $is)) {
                    continue; // başka aktarım aldı
                }
            }
            if ($dk < $simdi - self::KUYRUK_EN_ESKI_GUN * 86400) {
                @unlink($is);
                continue;
            }
            try {
                $n = self::dosyaAktar($db, $is, $gunler);
                @unlink($is);
                $toplam += $n;
            } catch (\Throwable $e) {
                if (!self::dbCalisiyor($db)) {
                    // Veritabanı yok: dosya kuyruğa geri döner, sonraki aktarım yeniden dener
                    @rename($is, substr($is, 0, -strlen('.isleniyor')));
                    throw $e;
                }
                // Veritabanı çalışıyor ama bu dosya aktarılamıyor (bozuk/uyumsuz satır): kenara alınır (.hata; sonraki
                // aktarımlar ve gün özeti onu beklemez, KUYRUK_EN_ESKI_GUN sonra silinir), günlüğe yazılır, sıradakiyle devam edilir.
                $hata = substr($is, 0, -strlen('.isleniyor')) . '.hata';
                @rename($is, $hata);
                \App\Core\Logger::error('Ziyaretçi kuyruğu aktarılamadı, atlandı: ' . basename($hata) . ' (' . get_class($e) . ': ' . mb_substr($e->getMessage(), 0, 200) . ')');
            }
        }
        // Toplamı üretilmiş geçmiş güne geç gelen satır: o günü yeniden özetle
        $bugun = date('Y-m-d', $simdi);
        foreach (array_keys($gunler) as $g) {
            if ($g < $bugun && $db->value('SELECT 1 FROM ' . self::GUNLUK . " WHERE gun = ? AND boyut = 'toplam'", [$g])) {
                self::gunuOzetle($db, $g);
            }
        }
        self::ozetle($db, $simdi);
        self::tuzTemizle($simdi);
        return $toplam;
    }

    private static function dbCalisiyor(Database $db): bool
    {
        try {
            if ($db->pdo()->inTransaction()) {
                $db->pdo()->rollBack();
            }
            return (string) $db->value('SELECT 1') === '1';
        } catch (\Throwable) {
            return false;
        }
    }

    /** @param array<string, bool> $gunler dokunulan günler (çıktı) */
    private static function dosyaAktar(Database $db, string $dosya, array &$gunler): int
    {
        $h = @fopen($dosya, 'rb');
        if ($h === false) {
            return 0;
        }
        flock($h, LOCK_SH); // eski adla açmış, yazmakta olan istek bitsin
        $satirlar = [];
        while (($l = fgets($h)) !== false) {
            $j = json_decode($l, true);
            if (is_array($j) && ($r = self::satir($j)) !== null) {
                $satirlar[] = $r;
            }
        }
        flock($h, LOCK_UN);
        fclose($h);
        if (!$satirlar) {
            return 0;
        }
        $gunSayisi = [];
        $ipGun = [];
        $ipDakika = [];
        $asim = [];
        $eklenecek = [];
        foreach ($satirlar as $r) {
            $g = substr((string) $r['zaman'], 0, 10);
            $ip = (string) $r['ip'];
            $dk = substr((string) $r['zaman'], 0, 16);
            $ipDakika[$ip][$dk] = ($ipDakika[$ip][$dk] ?? 0) + 1;
            $ipGun[$g][$ip] ??= (int) $db->value('SELECT COUNT(*) FROM ' . self::TABLO . ' WHERE ip = ? AND zaman >= ? AND zaman < ?', [$ip, $g . ' 00:00:00', self::sonrakiGun($g)]);
            if ($ipDakika[$ip][$dk] > self::IP_DAKIKA_SINIR || $ipGun[$g][$ip] >= self::IP_GUNLUK_SINIR) {
                // IP başına sınır aşıldı: ayrıntı yazılmaz, yalnız sayaç
                $a = &$asim[$g . '|' . $ip];
                $a ??= ['gun' => $g, 'ip' => $ip, 'adet' => 0, 'tepe' => 0, 'son' => ''];
                $a['adet']++;
                $a['tepe'] = max($a['tepe'], $ipDakika[$ip][$dk]);
                $a['son'] = max($a['son'], (string) $r['zaman']);
                unset($a);
                continue;
            }
            $gunSayisi[$g] ??= (int) $db->value('SELECT COUNT(*) FROM ' . self::TABLO . ' WHERE zaman >= ? AND zaman < ?', [$g . ' 00:00:00', self::sonrakiGun($g)]);
            if ($gunSayisi[$g] >= self::GUNLUK_TAVAN) {
                continue;
            }
            $gunSayisi[$g]++;
            $ipGun[$g][$ip]++;
            $gunler[$g] = true;
            $eklenecek[] = $r;
        }
        $pdo = $db->pdo();
        $pdo->beginTransaction();
        try {
            foreach ($asim as $a) {
                $gunler[$a['gun']] = true;
                $var = $db->fetch('SELECT adet, tepe, son FROM ' . self::ASIM . ' WHERE gun = ? AND ip = ?', [$a['gun'], $a['ip']]);
                if ($var) {
                    $db->query('UPDATE ' . self::ASIM . ' SET adet = ?, tepe = ?, son = ? WHERE gun = ? AND ip = ?',
                        [(int) $var['adet'] + $a['adet'], max((int) $var['tepe'], $a['tepe']), max((string) $var['son'], $a['son']), $a['gun'], $a['ip']]);
                } else {
                    $db->insert(self::ASIM, $a);
                }
            }
            foreach (array_chunk($eklenecek, 100) as $parca) {
                $yer = '(' . implode(',', array_fill(0, count(self::SUTUNLAR), '?')) . ')';
                $deg = [];
                foreach ($parca as $r) {
                    foreach (self::SUTUNLAR as $s) {
                        $deg[] = $r[$s];
                    }
                }
                $db->query('INSERT INTO ' . self::TABLO . ' (' . implode(', ', self::SUTUNLAR) . ') VALUES ' . implode(',', array_fill(0, count($parca), $yer)), $deg);
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        return count($eklenecek);
    }

    private static function sonrakiGun(string $g): string
    {
        return date('Y-m-d', strtotime($g . ' +1 day')) . ' 00:00:00';
    }

    /**
     * Fırsat aktarımı: PHP-FPM / LiteSpeed'de yanıt istemciye gönderildikten SONRA, dakikada en çok bir istek tarafından.
     * Bu işlevler yoksa (CGI, CLI) hiçbir şey yapmaz; aktarım panel ve bakım cron'u ile olur.
     */
    public static function firsatAktarim(): void
    {
        if (Config::isTest()) {
            return;
        }
        $bitir = function_exists('fastcgi_finish_request') ? 'fastcgi_finish_request' : (function_exists('litespeed_finish_request') ? 'litespeed_finish_request' : null);
        if ($bitir === null) {
            return;
        }
        $isaret = Kayit::dizin() . '/.son-aktarim';
        $mt = @filemtime($isaret);
        if ($mt !== false && $mt > time() - 60) {
            return;
        }
        $h = @fopen($isaret, 'c');
        if ($h === false || !flock($h, LOCK_EX | LOCK_NB)) {
            return;
        }
        touch($isaret);
        $bitir();
        try {
            self::aktar();
        } finally {
            flock($h, LOCK_UN);
            fclose($h);
        }
    }

    /**
     * Tamamlanmış ve henüz özetlenmemiş günlerin toplamlarını üretir (en son özetlenen günden düne kadar; kuyrukta o güne
     * ait dosya varsa durur). @return int özetlenen gün sayısı
     */
    public static function ozetle(?Database $db = null, ?int $simdi = null): int
    {
        $db ??= Database::instance();
        $simdi ??= time();
        $bugun = date('Y-m-d', $simdi);
        $son = $db->value('SELECT MAX(gun) FROM ' . self::GUNLUK . " WHERE boyut = 'toplam'");
        $ilk = $db->value('SELECT MIN(zaman) FROM ' . self::TABLO);
        if ($ilk === null || $ilk === false) {
            return 0;
        }
        $g = substr((string) $ilk, 0, 10);
        if ($son) {
            $g = max($g, date('Y-m-d', strtotime((string) $son . ' +1 day')));
        }
        // Bekleyen kuyruk dosyası olan gün özetlenmez (geç satır gelecek). Kenara alınmış (.hata) ve silinmeyi bekleyen
        // eski (KUYRUK_EN_ESKI_GUN) dosyalar beklenmez: özet sonsuza dek takılmasın.
        $kuyruk = [];
        foreach (glob(Kayit::dizin() . '/kuyruk-*') ?: [] as $f) {
            $dk = self::dakika($f);
            if ($dk !== null && !str_ends_with($f, '.hata') && $dk >= $simdi - self::KUYRUK_EN_ESKI_GUN * 86400) {
                $kuyruk[] = (string) $dk;
            }
        }
        $n = 0;
        while ($g < $bugun) {
            foreach ($kuyruk as $dk) {
                if ($dk !== '' && date('Y-m-d', (int) $dk) <= $g) {
                    return $n; // o güne ait aktarılmamış satır var
                }
            }
            self::gunuOzetle($db, $g);
            $n++;
            $g = date('Y-m-d', strtotime($g . ' +1 day'));
        }
        return $n;
    }

    /** Bir günün toplamlarını (yeniden) yazar. Satırı olmayan gün de 'toplam' satırlarıyla (0) işaretlenir. */
    public static function gunuOzetle(Database $db, string $gun): void
    {
        $v = self::gunVerisi($db, $gun);
        $pdo = $db->pdo();
        $pdo->beginTransaction();
        try {
            $db->query('DELETE FROM ' . self::GUNLUK . ' WHERE gun = ?', [$gun]);
            $db->query('DELETE FROM ' . self::SAATLIK . ' WHERE saat >= ? AND saat < ?', [$gun . ' 00:00:00', self::sonrakiGun($gun)]);
            foreach ([0, 1] as $b) {
                $t = $v['toplam'][$b];
                $db->insert(self::GUNLUK, ['gun' => $gun, 'boyut' => 'toplam', 'deger' => '', 'bot' => $b, 'goruntuleme' => $t[0], 'ziyaretci' => $t[1]]);
            }
            // Sınırı aşan istekler (IP'siz gün toplamı; ayrıntı ve sayaç 30 gün sonra silinse de bu kalır)
            $as = self::asimToplam($db, $gun);
            if ($as[0] > 0) {
                $v['boyut']['asim'][''][1] = $as;
            }
            foreach ($v['boyut'] as $boyut => $degerler) {
                foreach ($degerler as $deger => $botlar) {
                    foreach ($botlar as $b => $t) {
                        self::gunlukEkle($db, $gun, (string) $boyut, self::deger((string) $deger), (int) $b, $t[0], $t[1]);
                    }
                }
            }
            foreach ($v['saatlik'] as $saat => $botlar) {
                foreach ($botlar as $b => $t) {
                    $db->insert(self::SAATLIK, ['saat' => $saat . ':00:00', 'bot' => $b, 'goruntuleme' => $t[0], 'ziyaretci' => $t[1]]);
                }
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Toplam tablosu anahtarı: DEGER_UZUNLUK'u aşan değer kesilir ve sonuna tam değerin kısa özeti eklenir
     * (ortak önekli iki uzun yol aynı anahtara düşüp birincil anahtar çakışmasıyla günün özetini düşürmesin).
     */
    public static function deger(string $d): string
    {
        if (mb_strlen($d) <= self::DEGER_UZUNLUK) {
            return $d;
        }
        return mb_substr($d, 0, self::DEGER_UZUNLUK - 10) . '…#' . substr(hash('sha256', $d), 0, 8);
    }

    /**
     * Toplam satırı ekler; anahtar zaten varsa (harmanlama büyük/küçük harf ya da sondaki boşluğu eşit sayabilir) sayıları toplar.
     */
    private static function gunlukEkle(Database $db, string $gun, string $boyut, string $deger, int $bot, int $g, int $z): void
    {
        $varMi = $db->fetch('SELECT goruntuleme, ziyaretci FROM ' . self::GUNLUK . ' WHERE gun = ? AND boyut = ? AND deger = ? AND bot = ?', [$gun, $boyut, $deger, $bot]);
        if ($varMi) {
            $db->query('UPDATE ' . self::GUNLUK . ' SET goruntuleme = ?, ziyaretci = ? WHERE gun = ? AND boyut = ? AND deger = ? AND bot = ?',
                [(int) $varMi['goruntuleme'] + $g, (int) $varMi['ziyaretci'] + $z, $gun, $boyut, $deger, $bot]);
            return;
        }
        $db->insert(self::GUNLUK, ['gun' => $gun, 'boyut' => $boyut, 'deger' => $deger, 'bot' => $bot, 'goruntuleme' => $g, 'ziyaretci' => $z]);
    }

    /** @return array{0: int, 1: int} [sınırı aşan istek, IP sayısı] */
    private static function asimToplam(Database $db, string $gun): array
    {
        try {
            $r = $db->fetch('SELECT COALESCE(SUM(adet), 0) a, COUNT(*) n FROM ' . self::ASIM . ' WHERE gun = ?', [$gun]);
            return [(int) ($r['a'] ?? 0), (int) ($r['n'] ?? 0)];
        } catch (\Throwable) {
            return [0, 0];
        }
    }

    /**
     * Bir günün (ya da [bas, bit) aralığının) toplamları, doğrudan ayrıntı tablosundan.
     * @return array{toplam: array<int, array{0: int, 1: int}>, boyut: array<string, array<string, array<int, array{0: int, 1: int}>>>, saatlik: array<string, array<int, array{0: int, 1: int}>>}
     */
    public static function gunVerisi(Database $db, string $gun, ?string $bit = null): array
    {
        $a = [$gun . ' 00:00:00', $bit ?? self::sonrakiGun($gun)];
        $w = ' FROM ' . self::TABLO . ' WHERE zaman >= ? AND zaman < ?';
        $v = ['toplam' => [0 => [0, 0], 1 => [0, 0]], 'boyut' => [], 'saatlik' => []];
        foreach ($db->fetchAll("SELECT CASE WHEN bot = '' THEN 0 ELSE 1 END b, COUNT(*) g, COUNT(DISTINCT ziyaretci) z" . $w . ' GROUP BY b', $a) as $r) {
            $v['toplam'][(int) $r['b']] = [(int) $r['g'], (int) $r['z']];
        }
        foreach ($db->fetchAll("SELECT SUBSTR(zaman, 1, 13) s, CASE WHEN bot = '' THEN 0 ELSE 1 END b, COUNT(*) g, COUNT(DISTINCT ziyaretci) z" . $w . ' GROUP BY s, b', $a) as $r) {
            $v['saatlik'][str_replace('T', ' ', (string) $r['s'])][(int) $r['b']] = [(int) $r['g'], (int) $r['z']];
        }
        foreach (self::BOYUTLAR as $boyut => $sutun) {
            $ek = $boyut === 'sayfa' ? ' AND durum < 400' : (in_array($boyut, ['kaynak', 'motor'], true) ? " AND {$sutun} <> ''" : '');
            foreach ($db->fetchAll("SELECT {$sutun} d, COUNT(*) g, COUNT(DISTINCT ziyaretci) z" . $w . " AND bot = ''" . $ek
                . " GROUP BY {$sutun} ORDER BY g DESC LIMIT " . self::BOYUT_TAVAN, $a) as $r) {
                $v['boyut'][$boyut][(string) $r['d']][0] = [(int) $r['g'], (int) $r['z']];
            }
        }
        foreach ($db->fetchAll("SELECT durum d, CASE WHEN bot = '' THEN 0 ELSE 1 END b, COUNT(*) g, COUNT(DISTINCT ziyaretci) z" . $w . ' GROUP BY durum, b', $a) as $r) {
            $v['boyut']['durum'][(string) $r['d']][(int) $r['b']] = [(int) $r['g'], (int) $r['z']];
        }
        foreach ($db->fetchAll("SELECT bot d, COUNT(*) g, COUNT(DISTINCT ziyaretci) z" . $w . " AND bot <> '' GROUP BY bot ORDER BY g DESC LIMIT " . self::BOYUT_TAVAN, $a) as $r) {
            $v['boyut']['bot'][(string) $r['d']][1] = [(int) $r['g'], (int) $r['z']];
        }
        return $v;
    }

    /**
     * Saklama: önce toplamlar üretilir, sonra SAKLAMA_GUN'den eski ayrıntı satırları (yalnız toplamı üretilmiş günler) silinir;
     * eski kuyruk dosyaları ve tuzlar temizlenir. @return int silinen ayrıntı satırı
     */
    public static function temizle(?Database $db = null, ?int $simdi = null): int
    {
        $db ??= Database::instance();
        $simdi ??= time();
        // Dosya tarafı (veritabanına bağlı değil): her koşulda önce
        foreach (glob(Kayit::dizin() . '/kuyruk-*') ?: [] as $f) {
            $dk = self::dakika($f);
            if ($dk !== null && $dk < $simdi - self::KUYRUK_EN_ESKI_GUN * 86400) {
                @unlink($f);
            }
        }
        self::tuzTemizle($simdi);
        try {
            self::ozetle($db, $simdi);
        } catch (\Throwable $e) {
            \App\Core\Logger::error('Ziyaretçi gün özeti üretilemedi (silme yine yapılır): ' . mb_substr($e->getMessage(), 0, 200));
        }
        // SAKLAMA_GUN sınırı KESİNDİR (KVKK metni: 30 gün). Sınırdan eski olup özeti hâlâ üretilmemiş gün varsa silmeden hemen
        // önce tek tek özetlenmeye çalışılır; başaramazsa da ayrıntı silinir (toplam kaybı, saklama süresini aşmaktan iyidir).
        $sinirGun = date('Y-m-d', $simdi - self::SAKLAMA_GUN * 86400);
        $sinir = $sinirGun . ' 00:00:00';
        $ilk = $db->value('SELECT MIN(zaman) FROM ' . self::TABLO . ' WHERE zaman < ?', [$sinir]);
        if ($ilk) {
            for ($g = substr((string) $ilk, 0, 10); $g < $sinirGun; $g = date('Y-m-d', strtotime($g . ' +1 day'))) {
                try {
                    if (!$db->value('SELECT 1 FROM ' . self::GUNLUK . " WHERE gun = ? AND boyut = 'toplam'", [$g])) {
                        self::gunuOzetle($db, $g);
                    }
                } catch (\Throwable $e) {
                    \App\Core\Logger::error('Ziyaretçi gün özeti üretilemedi, ayrıntı yine silinecek: ' . $g);
                }
            }
        }
        $n = 0;
        if ($db->driver() === 'mysql') {
            do {
                $k = $db->query('DELETE FROM ' . self::TABLO . ' WHERE zaman < ? LIMIT 5000', [$sinir])->rowCount();
                $n += $k;
            } while ($k === 5000);
        } else {
            $n = $db->query('DELETE FROM ' . self::TABLO . ' WHERE zaman < ?', [$sinir])->rowCount();
        }
        try {
            $db->query('DELETE FROM ' . self::ASIM . ' WHERE gun < ?', [$sinirGun]);
        } catch (\Throwable) {
            // tablo yok (eski kurulum)
        }
        return $n;
    }

    /**
     * Bugünden önceki günlerin tuzlarını siler ("gün bitince imha"). Özet istek anında, o günün tuzuyla üretilir; aktarım ve
     * gün özeti tuza hiç ihtiyaç duymaz, bu yüzden dünkü tuz da tutulmaz. Silmeyi tetikleyenler: yeni günün ilk isteği
     * (Kayit::tuz yeni tuzu üretince), her aktarım ve bakım cron'u.
     */
    public static function tuzTemizle(?int $simdi = null): int
    {
        $simdi ??= time();
        $bugun = date('Y-m-d', $simdi);
        $n = 0;
        foreach (glob(Kayit::dizin() . '/tuz-*') ?: [] as $f) {
            $g = substr(basename($f), 4);
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $g) && $g < $bugun) {
                @unlink($f) && $n++;
            }
        }
        return $n;
    }
}
