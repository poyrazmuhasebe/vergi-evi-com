<?php
declare(strict_types=1);

namespace App\Core\Pdf;

/**
 * TrueType (glyf tabanlı) yazı tipi okuyucu — yalnız PDF gömmesi için gerekenler:
 *  - tablo dizini, head/hhea/maxp/hmtx/OS2/post/name metrikleri,
 *  - cmap: (3,10)/(0,4..6) format 12 öncelikli, yoksa (3,1)/(0,3) format 4,
 *  - glif genişlikleri (hmtx, yazı birimi),
 *  - alt küme: glif numaraları KORUNUR (Identity CID = GID), kullanılmayan glifler boşaltılır (loca/glyf yeniden yazılır);
 *    bileşik glifin parçaları otomatik eklenir; PDF'te gereksiz tablolar (GSUB/GPOS/GDEF/STAT, post glif adları) atılır.
 * Değişken yazı tipi ve CFF (OTTO) desteklenmez; dosya bozuksa \RuntimeException.
 */
final class YaziTipi
{
    /** @var array<string, self> */
    private static array $onbellek = [];

    private string $veri;
    /** @var array<string, array{0:int,1:int}> etiket → [ofset, uzunluk] */
    private array $tablolar = [];

    public int $birimEm = 1000;
    public int $glifSayisi = 0;
    public int $yukselis = 0;      // hhea ascender (yazı birimi)
    public int $inis = 0;          // hhea descender (negatif)
    public int $buyukHarf = 0;     // OS/2 sCapHeight
    public int $agirlik = 400;     // OS/2 usWeightClass
    public float $italikAci = 0.0;
    public bool $sabitAralik = false;
    /** @var array{0:int,1:int,2:int,3:int} */
    public array $kutu = [0, 0, 0, 0];
    public string $psAdi = '';

    /** @var array<int, int> kod noktası → glif no */
    private array $cmap = [];
    /** @var list<int> glif no → ilerleme genişliği */
    private array $genislikler = [];
    private int $locaBicim = 0;

    public static function yukle(string $yol): self
    {
        $anahtar = realpath($yol) ?: $yol;
        return self::$onbellek[$anahtar] ??= new self($yol);
    }

    private function __construct(string $yol)
    {
        $veri = is_file($yol) ? file_get_contents($yol) : false;
        if ($veri === false || strlen($veri) < 12) {
            throw new \RuntimeException('Yazı tipi dosyası okunamadı: ' . basename($yol));
        }
        $this->veri = $veri;
        $surum = $this->u32(0);
        if ($surum !== 0x00010000 && $surum !== 0x74727565) {
            throw new \RuntimeException('Desteklenmeyen yazı tipi biçimi (yalnız TrueType glyf): ' . basename($yol));
        }
        $n = $this->u16(4);
        for ($i = 0; $i < $n; $i++) {
            $k = 12 + $i * 16;
            $this->tablolar[substr($veri, $k, 4)] = [$this->u32($k + 8), $this->u32($k + 12)];
        }
        foreach (['head', 'hhea', 'maxp', 'hmtx', 'cmap', 'loca', 'glyf'] as $gerekli) {
            if (!isset($this->tablolar[$gerekli])) {
                throw new \RuntimeException("Yazı tipinde {$gerekli} tablosu yok: " . basename($yol));
            }
            [$o, $u] = $this->tablolar[$gerekli];
            if ($o + $u > strlen($veri)) {
                throw new \RuntimeException("Yazı tipi tablosu taşıyor ({$gerekli}): " . basename($yol));
            }
        }
        if (isset($this->tablolar['fvar'])) {
            throw new \RuntimeException('Değişken yazı tipi gömülemez; statik örnek kullanın: ' . basename($yol));
        }
        $this->metrikleriOku();
        $this->cmapOku();
    }

    private function metrikleriOku(): void
    {
        $h = $this->tablolar['head'][0];
        $this->birimEm = $this->u16($h + 18) ?: 1000;
        $this->kutu = [$this->s16($h + 36), $this->s16($h + 38), $this->s16($h + 40), $this->s16($h + 42)];
        $this->locaBicim = $this->s16($h + 50);

        $hh = $this->tablolar['hhea'][0];
        $this->yukselis = $this->s16($hh + 4);
        $this->inis = $this->s16($hh + 6);
        $hMetrikSayisi = $this->u16($hh + 34);

        $this->glifSayisi = $this->u16($this->tablolar['maxp'][0] + 4);

        $hm = $this->tablolar['hmtx'][0];
        $son = 0;
        for ($g = 0; $g < $this->glifSayisi; $g++) {
            if ($g < $hMetrikSayisi) {
                $son = $this->u16($hm + $g * 4);
            }
            $this->genislikler[] = $son;
        }

        $this->buyukHarf = (int) round($this->yukselis * 0.7);
        if (isset($this->tablolar['OS/2'])) {
            $o = $this->tablolar['OS/2'][0];
            $this->agirlik = $this->u16($o + 4) ?: 400;
            if ($this->u16($o) >= 2 && $this->tablolar['OS/2'][1] >= 90) {
                $this->buyukHarf = $this->s16($o + 88) ?: $this->buyukHarf;
            }
        }
        if (isset($this->tablolar['post'])) {
            $p = $this->tablolar['post'][0];
            $this->italikAci = $this->s16($p + 4) + $this->u16($p + 6) / 65536;
            $this->sabitAralik = $this->u32($p + 12) !== 0;
        }
        $this->psAdi = $this->adOku(6) ?: 'YaziTipi';
        $this->psAdi = preg_replace('/[^A-Za-z0-9\-]/', '', $this->psAdi) ?: 'YaziTipi';
    }

    private function adOku(int $adNo): string
    {
        if (!isset($this->tablolar['name'])) {
            return '';
        }
        $t = $this->tablolar['name'][0];
        $sayi = $this->u16($t + 2);
        $depo = $t + $this->u16($t + 4);
        $yedek = '';
        for ($i = 0; $i < $sayi; $i++) {
            $k = $t + 6 + $i * 12;
            if ($this->u16($k + 6) !== $adNo) {
                continue;
            }
            $platform = $this->u16($k);
            $ham = substr($this->veri, $depo + $this->u16($k + 10), $this->u16($k + 8));
            if ($platform === 3 || $platform === 0) {
                return (string) mb_convert_encoding($ham, 'UTF-8', 'UTF-16BE');
            }
            if ($platform === 1) {
                $yedek = $ham;
            }
        }
        return $yedek;
    }

    private function cmapOku(): void
    {
        $t = $this->tablolar['cmap'][0];
        $sayi = $this->u16($t + 2);
        $f12 = null;
        $f4 = null;
        for ($i = 0; $i < $sayi; $i++) {
            $k = $t + 4 + $i * 8;
            $pl = $this->u16($k);
            $kod = $this->u16($k + 2);
            $alt = $t + $this->u32($k + 4);
            $bicim = $this->u16($alt);
            if ($bicim === 12 && (($pl === 3 && $kod === 10) || $pl === 0)) {
                $f12 ??= $alt;
            } elseif ($bicim === 4 && (($pl === 3 && ($kod === 1 || $kod === 10)) || $pl === 0)) {
                $f4 ??= $alt;
            }
        }
        if ($f12 !== null) {
            $grup = $this->u32($f12 + 12);
            for ($i = 0; $i < $grup; $i++) {
                $k = $f12 + 16 + $i * 12;
                $bas = $this->u32($k);
                $bit = min($this->u32($k + 4), 0x10FFFF);
                $g = $this->u32($k + 8);
                for ($c = $bas; $c <= $bit; $c++, $g++) {
                    if ($g > 0 && $g < $this->glifSayisi) {
                        $this->cmap[$c] ??= $g;
                    }
                }
            }
        }
        if ($f4 !== null) {
            $seg = intdiv($this->u16($f4 + 6), 2);
            $sonlar = $f4 + 14;
            $baslar = $sonlar + $seg * 2 + 2;
            $farklar = $baslar + $seg * 2;
            $araliklar = $farklar + $seg * 2;
            for ($s = 0; $s < $seg; $s++) {
                $bit = $this->u16($sonlar + $s * 2);
                $bas = $this->u16($baslar + $s * 2);
                $fark = $this->s16($farklar + $s * 2);
                $aralik = $this->u16($araliklar + $s * 2);
                for ($c = $bas; $c <= $bit && $c !== 0xFFFF; $c++) {
                    if ($aralik === 0) {
                        $g = ($c + $fark) & 0xFFFF;
                    } else {
                        $adres = $araliklar + $s * 2 + $aralik + ($c - $bas) * 2;
                        $g = $adres + 2 <= strlen($this->veri) ? $this->u16($adres) : 0;
                        if ($g !== 0) {
                            $g = ($g + $fark) & 0xFFFF;
                        }
                    }
                    if ($g > 0 && $g < $this->glifSayisi) {
                        $this->cmap[$c] ??= $g;
                    }
                }
            }
        }
        if ($this->cmap === []) {
            throw new \RuntimeException('Yazı tipinde kullanılabilir Unicode cmap yok.');
        }
    }

    /** Kod noktasının glif numarası; glif yoksa null. */
    public function glif(int $kodNoktasi): ?int
    {
        return $this->cmap[$kodNoktasi] ?? null;
    }

    /** Glifin ilerleme genişliği (yazı birimi). */
    public function genislik(int $glif): int
    {
        return $this->genislikler[$glif] ?? ($this->genislikler[0] ?? 0);
    }

    /** Glif genişliği 1000 birimlik PDF ölçeğinde. */
    public function pdfGenislik(int $glif): int
    {
        return (int) round($this->genislik($glif) * 1000 / $this->birimEm);
    }

    public function pdfOlcek(int $deger): int
    {
        return (int) round($deger * 1000 / $this->birimEm);
    }

    /**
     * Gömülecek TrueType baytları: glif numaraları korunur, $glifler dışındakiler (ve bileşik glif parçaları dışındakiler) boşaltılır.
     * @param array<int, mixed> $glifler kullanılan glifler; ANAHTAR = glif numarası (değer önemsiz)
     */
    public function altKume(array $glifler): string
    {
        [$glyfO] = $this->tablolar['glyf'];
        $konum = function (int $g): array {
            $l = $this->tablolar['loca'][0];
            if ($this->locaBicim === 0) {
                return [$this->u16($l + $g * 2) * 2, $this->u16($l + $g * 2 + 2) * 2];
            }
            return [$this->u32($l + $g * 4), $this->u32($l + $g * 4 + 4)];
        };
        $tut = [];
        $kuyruk = array_merge([0], array_keys($glifler)); // .notdef her zaman
        while ($kuyruk !== []) {
            $g = (int) array_pop($kuyruk);
            if ($g < 0 || $g >= $this->glifSayisi || isset($tut[$g])) {
                continue;
            }
            $tut[$g] = true;
            [$a, $b] = $konum($g);
            if ($b - $a < 10 || $this->s16($glyfO + $a) >= 0) {
                continue;
            }
            // Bileşik glif: parçaları da tut.
            $k = $glyfO + $a + 10;
            $son = $glyfO + $b;
            do {
                $bayrak = $this->u16($k);
                $parca = $this->u16($k + 2);
                if (!isset($tut[$parca])) {
                    $kuyruk[] = $parca;
                }
                $k += 4 + (($bayrak & 0x0001) ? 4 : 2);
                if ($bayrak & 0x0008) {
                    $k += 2;
                } elseif ($bayrak & 0x0040) {
                    $k += 4;
                } elseif ($bayrak & 0x0080) {
                    $k += 8;
                }
            } while (($bayrak & 0x0020) && $k + 4 <= $son);
        }

        $glyf = '';
        $loca = '';
        for ($g = 0; $g < $this->glifSayisi; $g++) {
            $loca .= pack('N', strlen($glyf));
            if (isset($tut[$g])) {
                [$a, $b] = $konum($g);
                if ($b > $a) {
                    $glyf .= substr($this->veri, $glyfO + $a, $b - $a);
                    $glyf .= str_repeat("\0", (4 - strlen($glyf) % 4) % 4);
                }
            }
        }
        $loca .= pack('N', strlen($glyf));

        $head = $this->tabloVerisi('head');
        $head = substr_replace($head, "\0\0\0\0", 8, 4);          // checkSumAdjustment sonra
        $head = substr_replace($head, pack('n', 1), 50, 2);       // indexToLocFormat = uzun

        $yeni = ['head' => $head, 'glyf' => $glyf, 'loca' => $loca];
        foreach (['cmap', 'cvt ', 'fpgm', 'gasp', 'hhea', 'hmtx', 'maxp', 'name', 'OS/2', 'prep'] as $etiket) {
            if (isset($this->tablolar[$etiket])) {
                $yeni[$etiket] = $this->tabloVerisi($etiket);
            }
        }
        if (isset($this->tablolar['post'])) {
            // post format 3: glif adları yok (32 bayt başlık yeter).
            $yeni['post'] = pack('N', 0x00030000) . substr($this->tabloVerisi('post'), 4, 28);
        }
        ksort($yeni, SORT_STRING);
        return $this->sfntYaz($yeni);
    }

    /** @param array<string, string> $tablolar */
    private function sfntYaz(array $tablolar): string
    {
        $n = count($tablolar);
        $us = 1;
        $e = 0;
        while ($us * 2 <= $n) {
            $us *= 2;
            $e++;
        }
        $bas = pack('Nnnnn', 0x00010000, $n, $us * 16, $e, $n * 16 - $us * 16);
        $dizin = '';
        $govde = '';
        $ofset = 12 + 16 * $n;
        foreach ($tablolar as $etiket => $icerik) {
            $dizin .= $etiket . pack('NNN', self::sagla($icerik), $ofset + strlen($govde), strlen($icerik));
            $govde .= $icerik . str_repeat("\0", (4 - strlen($icerik) % 4) % 4);
        }
        $font = $bas . $dizin . $govde;
        $duzelt = (0xB1B0AFBA - self::sagla($font)) & 0xFFFFFFFF;
        // head tablosunun ofsetini bul ve checkSumAdjustment'ı yaz.
        $i = 0;
        foreach ($tablolar as $etiket => $_) {
            if ($etiket === 'head') {
                $headOfset = unpack('N', substr($dizin, $i * 16 + 8, 4))[1];
                $font = substr_replace($font, pack('N', $duzelt), $headOfset + 8, 4);
                break;
            }
            $i++;
        }
        return $font;
    }

    private static function sagla(string $s): int
    {
        $s .= str_repeat("\0", (4 - strlen($s) % 4) % 4);
        $t = 0;
        foreach (unpack('N*', $s) ?: [] as $v) {
            $t = ($t + $v) & 0xFFFFFFFF;
        }
        return $t;
    }

    private function tabloVerisi(string $etiket): string
    {
        [$o, $u] = $this->tablolar[$etiket];
        return substr($this->veri, $o, $u);
    }

    private function u16(int $o): int
    {
        return (ord($this->veri[$o]) << 8) | ord($this->veri[$o + 1]);
    }

    private function s16(int $o): int
    {
        $v = $this->u16($o);
        return $v >= 0x8000 ? $v - 0x10000 : $v;
    }

    private function u32(int $o): int
    {
        return unpack('N', substr($this->veri, $o, 4))[1];
    }
}
