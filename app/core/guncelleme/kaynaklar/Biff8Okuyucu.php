<?php
declare(strict_types=1);

namespace App\Core\Guncelleme\Kaynaklar;

/**
 * YARDIMCI (Kaynak değildir; KaynakKaydi atlar) — eski Excel (.xls, BIFF8 / OLE2 bileşik dosya) için en küçük salt okuyucu.
 * Kütüphane yok (cPanel: Composer/build yok); yalnız resmî tabloların sayı ve metin hücrelerini okumaya yeter:
 *  - OLE2: başlık, FAT (+DIFAT zinciri), dizin, "Workbook"/"Book" akışı (512 baytlık sektör ya da 64 baytlık mini akış).
 *  - BIFF8 kayıtları: BOF/EOF, BOUNDSHEET (sayfa adı), CODEPAGE, SST (+CONTINUE), LABELSST, LABEL, NUMBER, RK, MULRK,
 *    FORMULA (yalnız önbellekteki sayı sonucu). FILEPASS (şifreli) → hata. Biçim, birleştirme, stil OKUNMAZ.
 * Sıkıştırılmış (8 bit) metinler CODEPAGE 1254 ise CP1254, değilse ISO-8859-1 olarak çözülür; 16 bit metinler UTF-16LE.
 * Güvenlik/sınır: girdi ≤ 8 MB; her sektör zinciri ziyaret kümesiyle izlenir (döngü → hata) ve sektör sayısıyla sınırlı;
 * SST ≤ 200.000 dize; hücre ≤ 500.000; her kayıt en az 4 bayt ilerler (sonsuz döngü yok). Bozuk/beklenmeyen yapı →
 * \RuntimeException (çağıran "okunamadı" hatası üretir). Uydurma değer yok: okunamayan hücre yoktur.
 */
final class Biff8Okuyucu
{
    public const AZAMI_BAYT = 8 * 1024 * 1024;
    private const AZAMI_SST = 200000;
    private const AZAMI_HUCRE = 500000;
    private const SON_ZINCIR = -2; // ENDOFCHAIN (0xFFFFFFFE)

    /** @var array<string, array<int, array<int, string|float>>> sayfa adı => satır => sütun => değer */
    private array $sayfalar = [];

    private function __construct()
    {
    }

    /**
     * XLS baytlarını okur. @return array<string, array<int, array<int, string|float>>> sayfa adı => [satır][sütun] (0 tabanlı)
     * @throws \RuntimeException bozuk, şifreli ya da desteklenmeyen dosya
     */
    public static function oku(string $bayt): array
    {
        if ($bayt === '' || strlen($bayt) > self::AZAMI_BAYT) {
            throw new \RuntimeException('XLS dosyası boş ya da çok büyük.');
        }
        $o = new self();
        $o->biff(self::akis($bayt));
        return $o->sayfalar;
    }

    /** OLE2 bileşik dosyasından Workbook akışını çıkarır. */
    public static function akis(string $b): string
    {
        $n = strlen($b);
        if ($n < 512 || substr($b, 0, 8) !== "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1") {
            throw new \RuntimeException('XLS değil (OLE2 imzası yok).');
        }
        $h = unpack('vsektorUs/vminiUs', $b, 0x1E);
        $sUs = (int) $h['sektorUs'];
        $mUs = (int) $h['miniUs'];
        if (!in_array($sUs, [9, 12], true) || $mUs !== 6) {
            throw new \RuntimeException('OLE2 sektör boyutu desteklenmiyor.');
        }
        $ss = 1 << $sUs;
        $sektorSayisi = intdiv($n - 512, $ss) + 1;
        $u = static fn (int $ofs): int => unpack('V', $b, $ofs)[1];
        $i32 = static fn (int $v): int => $v >= 0x80000000 ? $v - 0x100000000 : $v;
        $fatSayisi = $u(0x2C);
        $dizinIlk = $i32($u(0x30));
        $miniKesme = $u(0x38);
        $miniFatIlk = $i32($u(0x3C));
        $difatIlk = $i32($u(0x44));
        $difatSayisi = $u(0x48);
        if ($fatSayisi < 1 || $fatSayisi > $sektorSayisi || $difatSayisi > $sektorSayisi) {
            throw new \RuntimeException('OLE2 başlığı bozuk.');
        }
        $sektor = static function (int $s) use ($b, $ss, $n): string {
            $ofs = 512 + $s * $ss;
            if ($s < 0 || $ofs + $ss > $n + $ss || $ofs >= $n) {
                throw new \RuntimeException('OLE2 sektörü dosya dışında.');
            }
            return str_pad(substr($b, $ofs, $ss), $ss, "\0");
        };
        // FAT sektör listesi: başlıktaki 109 DIFAT girdisi + DIFAT zinciri
        $fatSektorleri = [];
        for ($i = 0; $i < 109 && count($fatSektorleri) < $fatSayisi; $i++) {
            $fatSektorleri[] = $i32($u(0x4C + 4 * $i));
        }
        $d = $difatIlk;
        $gorulen = [];
        for ($k = 0; $k < $difatSayisi && count($fatSektorleri) < $fatSayisi; $k++) {
            if ($d < 0 || isset($gorulen[$d])) {
                throw new \RuntimeException('OLE2 DIFAT zinciri bozuk.');
            }
            $gorulen[$d] = true;
            $s = $sektor($d);
            $adet = intdiv($ss, 4) - 1;
            for ($i = 0; $i < $adet && count($fatSektorleri) < $fatSayisi; $i++) {
                $fatSektorleri[] = $i32(unpack('V', $s, 4 * $i)[1]);
            }
            $d = $i32(unpack('V', $s, 4 * $adet)[1]);
        }
        $fat = [];
        foreach ($fatSektorleri as $fs) {
            foreach (unpack('V*', $sektor($fs)) as $v) {
                $fat[] = $i32($v);
            }
        }
        $zincir = static function (int $ilk, array $tablo, int $sinir): array {
            $out = [];
            $gorulen = [];
            for ($s = $ilk; $s !== self::SON_ZINCIR; $s = $tablo[$s] ?? throw new \RuntimeException('OLE2 zinciri tablo dışında.')) {
                if ($s < 0 || isset($gorulen[$s]) || count($out) >= $sinir) {
                    throw new \RuntimeException('OLE2 zinciri bozuk (döngü ya da geçersiz sektör).');
                }
                $gorulen[$s] = true;
                $out[] = $s;
            }
            return $out;
        };
        $oku = static function (int $ilk) use ($zincir, $fat, $sektor, $sektorSayisi): string {
            $out = '';
            foreach ($zincir($ilk, $fat, $sektorSayisi) as $s) {
                $out .= $sektor($s);
            }
            return $out;
        };
        $dizin = $oku($dizinIlk);
        $kok = null;
        $kitap = null;
        for ($ofs = 0; $ofs + 128 <= strlen($dizin); $ofs += 128) {
            $adUz = unpack('v', $dizin, $ofs + 64)[1];
            $tur = ord($dizin[$ofs + 66]);
            if ($adUz < 2 || $adUz > 64) {
                continue;
            }
            $ad = mb_convert_encoding(substr($dizin, $ofs, $adUz - 2), 'UTF-8', 'UTF-16LE');
            $giris = ['ilk' => $i32(unpack('V', $dizin, $ofs + 116)[1]), 'boy' => unpack('V', $dizin, $ofs + 120)[1]];
            if ($tur === 5 && $kok === null) {
                $kok = $giris;
            } elseif ($tur === 2 && $kitap === null && ($ad === 'Workbook' || $ad === 'Book')) {
                $kitap = $giris;
            }
        }
        if ($kitap === null || $kok === null) {
            throw new \RuntimeException('XLS içinde Workbook akışı yok.');
        }
        if ($kitap['boy'] > self::AZAMI_BAYT) {
            throw new \RuntimeException('Workbook akışı çok büyük.');
        }
        if ($kitap['boy'] >= $miniKesme) {
            $veri = $oku($kitap['ilk']);
        } else {
            // Mini akış: kök girişin akışı, mini FAT ile 64 baytlık parçalar
            $miniFat = [];
            if ($miniFatIlk >= 0) {
                foreach (unpack('V*', $oku($miniFatIlk)) as $v) {
                    $miniFat[] = $i32($v);
                }
            }
            $miniAkis = $kok['ilk'] >= 0 ? $oku($kok['ilk']) : '';
            $veri = '';
            foreach ($zincir($kitap['ilk'], $miniFat, max(1, count($miniFat))) as $s) {
                if (($s + 1) * 64 > strlen($miniAkis)) {
                    throw new \RuntimeException('OLE2 mini sektörü akış dışında.');
                }
                $veri .= substr($miniAkis, $s * 64, 64);
            }
        }
        if (strlen($veri) < $kitap['boy']) {
            throw new \RuntimeException('Workbook akışı kısa (dosya kesik).');
        }
        return substr($veri, 0, $kitap['boy']);
    }

    /** BIFF8 kayıtlarını işler. */
    private function biff(string $w): void
    {
        $n = strlen($w);
        $sst = [];
        $sayfaOfs = []; // BOF konumu => ad
        $cp1254 = false;
        $sayfa = null;
        $hucre = 0;
        $ilkBof = true;
        $sstVeri = null; // SST + CONTINUE parçaları
        for ($p = 0; $p + 4 <= $n;) {
            ['t' => $t, 'l' => $l] = unpack('vt/vl', $w, $p);
            $bas = $p;
            $d = substr($w, $p + 4, $l);
            if (strlen($d) !== $l) {
                throw new \RuntimeException('BIFF kaydı kesik.');
            }
            $p += 4 + $l;
            if ($sstVeri !== null && $t !== 0x003C) {
                $sst = self::sst($sstVeri, $cp1254);
                $sstVeri = null;
            }
            switch ($t) {
                case 0x0809: // BOF
                    if ($l < 4) {
                        throw new \RuntimeException('BIFF BOF kaydı bozuk.');
                    }
                    $surum = unpack('v', $d, 0)[1];
                    if ($ilkBof && $surum !== 0x0600) {
                        throw new \RuntimeException('BIFF8 değil (eski Excel biçimi desteklenmiyor).');
                    }
                    $ilkBof = false;
                    $sayfa = $sayfaOfs[$bas] ?? null;
                    if ($sayfa !== null) {
                        $this->sayfalar[$sayfa] ??= [];
                    }
                    break;
                case 0x000A: // EOF
                    $sayfa = null;
                    break;
                case 0x002F: // FILEPASS
                    throw new \RuntimeException('XLS şifreli; okunamaz.');
                case 0x0042: // CODEPAGE
                    $cp1254 = $l >= 2 && unpack('v', $d, 0)[1] === 1254;
                    break;
                case 0x0085: // BOUNDSHEET8
                    if ($l < 8) {
                        throw new \RuntimeException('BIFF sayfa kaydı bozuk.');
                    }
                    $ofs = unpack('V', $d, 0)[1];
                    $ad = self::kisaDize($d, 6, $cp1254);
                    $sayfaOfs[$ofs] = isset($this->sayfalar[$ad]) || in_array($ad, $sayfaOfs, true) ? $ad . ' (' . count($sayfaOfs) . ')' : $ad;
                    break;
                case 0x00FC: // SST
                    $sstVeri = [$d];
                    break;
                case 0x003C: // CONTINUE
                    if ($sstVeri !== null) {
                        $sstVeri[] = $d;
                    }
                    break;
                case 0x00FD: // LABELSST
                    if ($sayfa !== null && $l >= 10) {
                        $a = unpack('vr/vc/vx/Vi', $d);
                        if (!isset($sst[$a['i']])) {
                            throw new \RuntimeException('BIFF dize dizini SST dışında.');
                        }
                        $this->hucre($sayfa, $a['r'], $a['c'], $sst[$a['i']], $hucre);
                    }
                    break;
                case 0x0204: // LABEL (BIFF8: XLUnicodeString)
                    if ($sayfa !== null && $l >= 9) {
                        $a = unpack('vr/vc', $d);
                        $cch = unpack('v', $d, 6)[1];
                        $this->hucre($sayfa, $a['r'], $a['c'], self::dize($d, 8, $cch, $cp1254)[0], $hucre);
                    }
                    break;
                case 0x0203: // NUMBER
                    if ($sayfa !== null && $l >= 14) {
                        $a = unpack('vr/vc/vx/ev', $d);
                        $this->hucre($sayfa, $a['r'], $a['c'], (float) $a['v'], $hucre);
                    }
                    break;
                case 0x027E: // RK
                    if ($sayfa !== null && $l >= 10) {
                        $a = unpack('vr/vc/vx/Vk', $d);
                        $this->hucre($sayfa, $a['r'], $a['c'], self::rk($a['k']), $hucre);
                    }
                    break;
                case 0x00BD: // MULRK
                    if ($sayfa !== null && $l >= 12) {
                        $a = unpack('vr/vc', $d);
                        $adet = intdiv($l - 6, 6);
                        for ($i = 0; $i < $adet; $i++) {
                            $this->hucre($sayfa, $a['r'], $a['c'] + $i, self::rk(unpack('V', $d, 4 + 6 * $i + 2)[1]), $hucre);
                        }
                    }
                    break;
                case 0x0006: // FORMULA — yalnız önbellekteki sayı sonucu (fExprO 0xFFFF ise sayı değil)
                    if ($sayfa !== null && $l >= 20 && substr($d, 12, 2) !== "\xFF\xFF") {
                        $a = unpack('vr/vc/vx/ev', $d);
                        if (is_finite((float) $a['v'])) {
                            $this->hucre($sayfa, $a['r'], $a['c'], (float) $a['v'], $hucre);
                        }
                    }
                    break;
            }
        }
        if ($ilkBof) {
            throw new \RuntimeException('BIFF akışında BOF yok.');
        }
        if ($this->sayfalar === []) {
            throw new \RuntimeException('XLS içinde çalışma sayfası okunamadı.');
        }
    }

    private function hucre(string $sayfa, int $r, int $c, string|float $v, int &$sayac): void
    {
        if (++$sayac > self::AZAMI_HUCRE) {
            throw new \RuntimeException('XLS çok fazla hücre içeriyor.');
        }
        $this->sayfalar[$sayfa][$r][$c] = $v;
    }

    /** RK sayısı (IEEE üst 30 bit ya da 30 bit tamsayı; ×100 bayrağı). */
    private static function rk(int $k): float
    {
        $bol = ($k & 1) === 1;
        if (($k & 2) === 2) {
            $v = (float) (($k >> 2) - (($k & 0x80000000) !== 0 ? 0x40000000 : 0));
        } else {
            $v = unpack('e', "\0\0\0\0" . pack('V', $k & 0xFFFFFFFC))[1];
        }
        return $bol ? $v / 100 : $v;
    }

    /** ShortXLUnicodeString (cch 1 bayt + bayrak). */
    private static function kisaDize(string $d, int $ofs, bool $cp1254): string
    {
        if ($ofs + 2 > strlen($d)) {
            throw new \RuntimeException('BIFF dizesi bozuk.');
        }
        return self::dize($d, $ofs + 1, ord($d[$ofs]), $cp1254)[0];
    }

    /**
     * Bayrak baytından başlayan karakter dizisi (zengin metin/uzak doğu ekleri atlanır). @return array{0: string, 1: int} [metin, son konum]
     */
    private static function dize(string $d, int $ofs, int $cch, bool $cp1254): array
    {
        $n = strlen($d);
        if ($ofs >= $n) {
            throw new \RuntimeException('BIFF dizesi bozuk.');
        }
        $f = ord($d[$ofs++]);
        $rt = 0;
        $sz = 0;
        if ($f & 0x08) {
            $rt = unpack('v', $d, $ofs)[1];
            $ofs += 2;
        }
        if ($f & 0x04) {
            $sz = unpack('V', $d, $ofs)[1];
            $ofs += 4;
        }
        $uz = ($f & 0x01) ? $cch * 2 : $cch;
        if ($ofs + $uz > $n) {
            throw new \RuntimeException('BIFF dizesi kayıt dışına taşıyor.');
        }
        $ham = substr($d, $ofs, $uz);
        $metin = self::coz($ham, ($f & 0x01) === 1, $cp1254);
        return [$metin, $ofs + $uz + 4 * $rt + $sz];
    }

    private static function coz(string $ham, bool $genis, bool $cp1254): string
    {
        if ($genis) {
            return mb_convert_encoding($ham, 'UTF-8', 'UTF-16LE');
        }
        return $cp1254 ? (string) iconv('CP1254', 'UTF-8//IGNORE', $ham) : mb_convert_encoding($ham, 'UTF-8', 'ISO-8859-1');
    }

    /**
     * SST: dizeler CONTINUE sınırını aşabilir; sınırda karakterler yeniden bir bayrak baytıyla (sıkıştırma) başlar.
     * @param string[] $parcalar SST verisi + CONTINUE verileri
     * @return string[]
     */
    private static function sst(array $parcalar, bool $cp1254): array
    {
        $ilk = $parcalar[0];
        if (strlen($ilk) < 8) {
            throw new \RuntimeException('BIFF SST bozuk.');
        }
        $adet = unpack('V', $ilk, 4)[1];
        if ($adet > self::AZAMI_SST) {
            throw new \RuntimeException('BIFF SST çok büyük.');
        }
        $pi = 0;
        $p = 8;
        $out = [];
        // Okuma imleci: ($pi, $p). Gerekirse sonraki parçaya geçer.
        $ileri = static function () use (&$pi, &$p, $parcalar): void {
            while ($p >= strlen($parcalar[$pi])) {
                if (!isset($parcalar[$pi + 1])) {
                    throw new \RuntimeException('BIFF SST erken bitti.');
                }
                $pi++;
                $p = 0;
            }
        };
        $al = static function (int $k) use (&$pi, &$p, $parcalar, $ileri): string {
            $s = '';
            while ($k > 0) {
                $ileri();
                $parca = substr($parcalar[$pi], $p, $k);
                $s .= $parca;
                $p += strlen($parca);
                $k -= strlen($parca);
            }
            return $s;
        };
        for ($i = 0; $i < $adet; $i++) {
            $cch = unpack('v', $al(2))[1];
            $f = ord($al(1));
            $rt = ($f & 0x08) ? unpack('v', $al(2))[1] : 0;
            $sz = ($f & 0x04) ? unpack('V', $al(4))[1] : 0;
            $genis = ($f & 0x01) === 1;
            $metin = '';
            $kalan = $cch;
            while ($kalan > 0) {
                if ($p >= strlen($parcalar[$pi])) {
                    // Karakter dizisi CONTINUE'ya taşıyor: yeni parça bir bayrak baytıyla (fHighByte) başlar
                    if (!isset($parcalar[$pi + 1]) || $parcalar[$pi + 1] === '') {
                        throw new \RuntimeException('BIFF SST erken bitti.');
                    }
                    $pi++;
                    $genis = (ord($parcalar[$pi][0]) & 0x01) === 1;
                    $p = 1;
                    continue;
                }
                $bb = $genis ? 2 : 1;
                $sigan = min($kalan, intdiv(strlen($parcalar[$pi]) - $p, $bb));
                if ($sigan <= 0) {
                    throw new \RuntimeException('BIFF SST dizesi bozuk.');
                }
                $metin .= self::coz(substr($parcalar[$pi], $p, $sigan * $bb), $genis, $cp1254);
                $p += $sigan * $bb;
                $kalan -= $sigan;
            }
            if ($rt + $sz > 0) {
                $al(4 * $rt + $sz);
            }
            $out[] = $metin;
        }
        return $out;
    }
}
