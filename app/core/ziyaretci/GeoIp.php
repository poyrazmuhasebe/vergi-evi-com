<?php
declare(strict_types=1);

namespace App\Core\Ziyaretci;

use App\Core\Config;

/**
 * Yerel IP → ülke/şehir çözümleme. Kaynak: DB-IP "IP to City Lite" (CC BY 4.0, https://db-ip.com; atıf panelde gösterilir).
 * Veri dosyaları storage/geoip/ altındadır (depoya girmez); app/cli/geoip-guncelle.php ayda bir CSV'yi indirip bu biçime çevirir:
 *  - ip4.bin: 12 baytlık kayıtlar [başlangıç u32][bitiş u32][konum ofseti u32], başlangıca göre sıralı;
 *  - ip6.bin: 20 baytlık kayıtlar [başlangıç /64 öneki 8 bayt][bitiş öneki 8 bayt][konum ofseti u32] (64 bitten ince konum anlamsız);
 *  - konum.txt: "ÜLKE\tBÖLGE\tŞEHİR\n" satırları; kayıtlar satırın bayt ofsetini taşır (yinelenen konumlar tek satır);
 *  - bilgi.json: sürüm (yyyy-aa), oluşturulma zamanı, kayıt sayıları.
 * Arama ikili aramadır (≈ 22 okuma, < 0,1 ms); yalnız toplu aktarımda ve panelde çağrılır, ziyaretçi isteğinde hiç çağrılmaz.
 * Dosya yoksa ya da okunamazsa ['', '', ''] döner ("bilinmiyor"); özel/yerel adresler '--' ülke koduyla döner.
 */
final class GeoIp
{
    public const KAYIT4 = 12;
    public const KAYIT6 = 20;
    public const ATIF = 'IP konum verisi: DB-IP (db-ip.com) "IP to City Lite", CC BY 4.0 lisansıyla.';
    public const ATIF_URL = 'https://db-ip.com';

    /** Test ve dönüştürücü için değiştirilebilir. */
    public static ?string $dizin = null;
    /** @var array<string, resource|false> */
    private static array $fh = [];
    /** @var array<string, array{0: string, 1: string, 2: string}> */
    private static array $onbellek = [];

    public static function dizin(): string
    {
        return self::$dizin ?? (STORAGE_PATH . (Config::isTest() ? Config::testCacheDir() . '/geoip' : '/geoip'));
    }

    public static function kapat(): void
    {
        foreach (self::$fh as $h) {
            if (is_resource($h)) {
                fclose($h);
            }
        }
        self::$fh = [];
        self::$onbellek = [];
    }

    /** @return array{surum?: string, olusturma?: string, ip4?: int, ip6?: int}|null */
    public static function bilgi(): ?array
    {
        $f = self::dizin() . '/bilgi.json';
        $j = is_file($f) ? json_decode((string) file_get_contents($f), true) : null;
        return is_array($j) ? $j : null;
    }

    /**
     * @return array{0: string, 1: string, 2: string} [ülke kodu, bölge, şehir]; bilinmiyorsa boş dizgeler
     */
    public static function bul(string $ip): array
    {
        if (isset(self::$onbellek[$ip])) {
            return self::$onbellek[$ip];
        }
        if (count(self::$onbellek) > 5000) {
            self::$onbellek = [];
        }
        return self::$onbellek[$ip] = self::ara($ip);
    }

    /** @return array{0: string, 1: string, 2: string} */
    private static function ara(string $ip): array
    {
        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return ['', '', ''];
        }
        // IPv4 eşlemeli IPv6 önce IPv4'e çevrilir: yeni PHP sürümleri ::ffff:0:0/96 aralığının tamamını ayrılmış sayar
        $bin = (string) inet_pton($ip);
        if (strlen($bin) === 16 && str_starts_with($bin, str_repeat("\0", 10) . "\xff\xff")) {
            $bin = substr($bin, 12);
            $ip = (string) inet_ntop($bin);
        }
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return ['--', '', 'Yerel ağ'];
        }
        [$dosya, $boy, $anahtarBoy] = strlen($bin) === 4 ? ['ip4.bin', self::KAYIT4, 4] : ['ip6.bin', self::KAYIT6, 8];
        $anahtar = substr($bin, 0, $anahtarBoy);
        $h = self::ac($dosya);
        if ($h === false) {
            return ['', '', ''];
        }
        $n = intdiv((int) fstat($h)['size'], $boy);
        $lo = 0;
        $hi = $n - 1;
        $bulunan = -1;
        // Başlangıcı anahtardan küçük ya da eşit olan son kayıt
        while ($lo <= $hi) {
            $mid = ($lo + $hi) >> 1;
            fseek($h, $mid * $boy);
            $bas = (string) fread($h, $anahtarBoy);
            if (strcmp($bas, $anahtar) <= 0) {
                $bulunan = $mid;
                $lo = $mid + 1;
            } else {
                $hi = $mid - 1;
            }
        }
        if ($bulunan < 0) {
            return ['', '', ''];
        }
        fseek($h, $bulunan * $boy);
        $kayit = (string) fread($h, $boy);
        if (strcmp(substr($kayit, $anahtarBoy, $anahtarBoy), $anahtar) < 0) {
            return ['', '', ''];
        }
        $ofset = unpack('N', substr($kayit, 2 * $anahtarBoy, 4))[1];
        $k = self::ac('konum.txt');
        if ($k === false) {
            return ['', '', ''];
        }
        fseek($k, (int) $ofset);
        $p = explode("\t", rtrim((string) fgets($k, 512), "\n"));
        $ulke = (string) ($p[0] ?? '');
        return [$ulke === 'ZZ' ? '' : $ulke, (string) ($p[1] ?? ''), (string) ($p[2] ?? '')];
    }

    /** @return resource|false */
    private static function ac(string $ad)
    {
        if (!array_key_exists($ad, self::$fh)) {
            $f = self::dizin() . '/' . $ad;
            self::$fh[$ad] = is_file($f) ? @fopen($f, 'rb') : false;
        }
        return self::$fh[$ad];
    }

    /**
     * DB-IP City Lite CSV(.gz) → ikili dosyalar ($hedef dizinine, önce geçici adlarla; sonunda yerine taşınır).
     * Satır: başlangıç, bitiş, kıta, ülke, bölge, şehir, enlem, boylam. Ardışık ve aynı konumlu aralıklar birleştirilir.
     *
     * @return array{ip4: int, ip6: int, konum: int}
     */
    public static function donustur(string $csv, string $hedef, string $surum): array
    {
        if (!is_dir($hedef) && !@mkdir($hedef, 0775, true) && !is_dir($hedef)) {
            throw new \RuntimeException('Hedef klasör oluşturulamadı: ' . $hedef);
        }
        $in = str_ends_with($csv, '.gz') ? @gzopen($csv, 'rb') : @fopen($csv, 'rb');
        if (!$in) {
            throw new \RuntimeException('CSV açılamadı: ' . $csv);
        }
        $oku = str_ends_with($csv, '.gz') ? 'gzgets' : 'fgets';
        $out4 = fopen($hedef . '/ip4.bin.yeni', 'wb');
        $out6 = fopen($hedef . '/ip6.bin.yeni', 'wb');
        $outK = fopen($hedef . '/konum.txt.yeni', 'wb');
        $konumlar = [];
        $kOfset = 0;
        $say = ['ip4' => 0, 'ip6' => 0, 'konum' => 0];
        $bekleyen = [4 => null, 16 => null]; // [başlangıç, bitiş, ofset] — birleştirme için
        $yaz = static function (int $tur, ?array $r) use ($out4, $out6, &$say): void {
            if ($r === null) {
                return;
            }
            if ($tur === 4) {
                fwrite($out4, $r[0] . $r[1] . pack('N', $r[2]));
                $say['ip4']++;
            } else {
                fwrite($out6, $r[0] . $r[1] . pack('N', $r[2]));
                $say['ip6']++;
            }
        };
        while (($satir = $oku($in)) !== false) {
            $c = str_getcsv(rtrim($satir, "\r\n"), ',', '"', '');
            if (count($c) < 6) {
                continue;
            }
            $a = @inet_pton($c[0]);
            $b = @inet_pton($c[1]);
            if ($a === false || $b === false || strlen($a) !== strlen($b)) {
                continue;
            }
            $tur = strlen($a);
            if ($tur === 16) {
                $a = substr($a, 0, 8);
                $b = substr($b, 0, 8);
            }
            $temiz = static fn (string $s): string => mb_substr(trim(str_replace(["\t", "\n", "\r"], ' ', $s)), 0, 80);
            $konum = strtoupper(substr(trim($c[3]), 0, 2)) . "\t" . $temiz($c[4]) . "\t" . $temiz($c[5]);
            if (!isset($konumlar[$konum])) {
                $konumlar[$konum] = $kOfset;
                $kOfset += fwrite($outK, $konum . "\n");
                $say['konum']++;
            }
            $of = $konumlar[$konum];
            $p = $bekleyen[$tur];
            if ($p !== null && $p[2] === $of && ($p[1] === $a || self::artir($p[1]) === $a)) {
                $bekleyen[$tur][1] = $b; // ardışık aynı konum → birleştir
                continue;
            }
            if ($p !== null && strcmp($a, $p[0]) <= 0) {
                continue; // sırasız/yinelenen satır (aynı /64 içindeki IPv6 alt aralıkları): ilk kayıt kalır
            }
            $yaz($tur === 4 ? 4 : 16, $p);
            $bekleyen[$tur] = [$a, $b, $of];
        }
        $yaz(4, $bekleyen[4]);
        $yaz(16, $bekleyen[16]);
        str_ends_with($csv, '.gz') ? gzclose($in) : fclose($in);
        fclose($out4);
        fclose($out6);
        fclose($outK);
        if ($say['ip4'] === 0) {
            foreach (['ip4.bin', 'ip6.bin', 'konum.txt'] as $f) {
                @unlink($hedef . '/' . $f . '.yeni');
            }
            throw new \RuntimeException('CSV içinde geçerli IPv4 aralığı yok; dosyalar değiştirilmedi.');
        }
        self::kapat();
        foreach (['ip4.bin', 'ip6.bin', 'konum.txt'] as $f) {
            rename($hedef . '/' . $f . '.yeni', $hedef . '/' . $f);
        }
        file_put_contents($hedef . '/bilgi.json', json_encode(['surum' => $surum, 'olusturma' => date('Y-m-d H:i:s')] + $say, JSON_UNESCAPED_UNICODE));
        return $say;
    }

    /** İkili sayıya 1 ekler (taşmada aynı uzunlukta sıfırlar). */
    private static function artir(string $b): string
    {
        for ($i = strlen($b) - 1; $i >= 0; $i--) {
            $o = ord($b[$i]);
            if ($o < 255) {
                return substr($b, 0, $i) . chr($o + 1) . str_repeat("\0", strlen($b) - $i - 1);
            }
        }
        return str_repeat("\0", strlen($b));
    }
}
