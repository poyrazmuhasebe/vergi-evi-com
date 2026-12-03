<?php
declare(strict_types=1);

namespace App\Tools\Adat;

use App\Core\Formul\Arac;
use App\Core\Formul\Plan;
use App\Core\Logger;
use App\Core\Num;
use App\Core\Tax;

/**
 * Adat (cari hesap faizi) hesabı.
 *
 * Hareketler tarih sırasına dizilir (aynı gündeki hareketler girildiği sırada kalır). Her hareketten sonra oluşan bakiye,
 * bir sonraki hareketin tarihine (son bakiye kapanış tarihine) kadar geçen takvim günüyle çarpılır:
 *
 *   gün        = sonraki tarih − hareket tarihi      (başlangıç günü sayılır, bitiş günü sayılmaz)
 *   adat       = |bakiye| × gün                     (bakiye > 0 → borç adatı, bakiye < 0 → alacak adatı)
 *   net adat   = Σ borç adatı − Σ alacak adatı      (= Σ (borç − alacak) × (kapanış − hareket tarihi))
 *   faiz       = net adat × yıllık oran / (gün esası × 100)     gün esası 365 veya 360
 *   fatura     = matrah yuvarla(|faiz|), KDV = yuvarla(matrah × KDV oranı / 100)
 *
 * Bakiye işareti: borç (+), alacak (−). Pozitif net faiz hesabın borçlusu aleyhinedir.
 * Yuvarlama yalnızca fatura özetinde (kuruş) yapılır. Aynı hesap assets/js/tools/adat.js'te birebir tekrarlanır.
 *
 * Formül sistemi: yayında bir sürüm varsa sıralama, adat cetveli, toplamlar, faiz ve fatura onunla hesaplanır (ilk tanım
 * app/tools/adat/formul.json; yapıştırılan listenin okunması burada kalır, hareketler liste girdisi olur). Kapanıştan sonraki
 * hareket (mesajında satır no ve tarih), gün esası ve KDV oranı (mesajı yürürlükteki oranlara bağlı) denetimleri kodda, formülün
 * doğrulamalarından sonra ve koddaki sırayla yapılır (sonrakiDenetimler). Formül yoksa / hata verirse aşağıdaki kod (yedek) çalışır.
 */
final class Calculator
{
    public const AZAMI_SATIR = 1000;
    public const AZAMI_KARAKTER = 100000;
    public const ESASLAR = [365, 360];
    public const AZAMI_TUTAR = 1e13;

    private const BOSLUK = '\s\x{00A0}\x{202F}\x{FEFF}';

    /** Baş/son boşlukları NBSP dahil kırpar (JS trim ile aynı sonuç). */
    public static function kirp(string $s): string
    {
        return preg_replace('/^[' . self::BOSLUK . ']+|[' . self::BOSLUK . ']+$/u', '', $s) ?? $s;
    }

    /** "GG.AA.YYYY", "G/A/YYYY", "GG-AA-YYYY" veya "YYYY-AA-GG" (ardından saat olabilir) → gün numarası (1970'ten, UTC); geçersiz → null */
    public static function gunNo(string $s): ?int
    {
        $s = self::kirp($s);
        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})(?:[ T]\d{1,2}:\d{2}(?::\d{2})?)?$/', $s, $m)) {
            [$y, $mo, $g] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } elseif (preg_match('/^(\d{1,2})[.\/-](\d{1,2})[.\/-](\d{4})(?: \d{1,2}:\d{2}(?::\d{2})?)?$/', $s, $m)) {
            [$y, $mo, $g] = [(int) $m[3], (int) $m[2], (int) $m[1]];
        } else {
            return null;
        }
        if ($y < 1900 || $y > 2200 || !checkdate($mo, $g, $y)) {
            return null;
        }
        return (int) floor(gmmktime(0, 0, 0, $mo, $g, $y) / 86400);
    }

    /** Gün numarası → "GG.AA.YYYY" */
    public static function fd(int $n): string
    {
        return gmdate('d.m.Y', $n * 86400);
    }

    /**
     * Tutar hücresi: "1.250,50 TL" · "₺1.250,50" → 1250.5; boş → null; geçersiz → NAN. Hücre içindeki boşluk atılır ("1 250,50" →
     * 1250.5) — bu yalnızca sekme / noktalı virgül ayraçlı satırlarda geçerlidir; boşluk ayraçlı satırda boşluk sütun ayracıdır ve
     * böyle bir tutar belirsiz sayılıp hata verilir (bkz. oku).
     */
    public static function tutar(string $s): ?float
    {
        $s = preg_replace('/(TL|TRY|₺)/iu', '', $s) ?? '';
        $s = preg_replace('/[' . self::BOSLUK . ']+/u', '', $s) ?? '';
        return $s === '' ? null : Num::parse($s);
    }

    /**
     * Yapıştırılan hareket listesini okur. Satır: tarih <ayraç> [açıklama] <ayraç> borç <ayraç> alacak — ya da tarih ve tek
     * işaretli tutar (artı borç, eksi alacak). Ayraç: sekme (Excel), yoksa noktalı virgül, o da yoksa boşluk.
     * Harf içeren hücreler açıklama sayılır. Boşluk ayraçlı satırda tutar yalnızca SON bir veya iki parçadır; açıklamanın arasına
     * girmiş ya da fazladan sayısal parça ("Fatura 15 1.000,00"), açıklamalı satırda iki tutar ve binlik boşluğuna benzeyen iki parça
     * ("1 250,50") belirsiz sayılır ve satır numaralı hata verilir (sessizce yanlış okunmaz).
     * Rakam içermeyen ilk satır başlık olarak atlanır. Satır numaraları metindeki
     * fiziksel satırlardır (boş satırlar dahil).
     * @return array{hareketler: array<int, array{gun: int, borc: float, alacak: float, no: int, aciklama: string}>, baslik: bool}
     * @throws \InvalidArgumentException
     */
    public static function oku(string $metin): array
    {
        $metin = str_replace(["\r\n", "\r"], "\n", $metin);
        if (mb_strlen($metin) > self::AZAMI_KARAKTER) {
            throw new \InvalidArgumentException('Liste çok uzun (en fazla ' . Num::tl(self::AZAMI_KARAKTER, 0) . ' karakter).');
        }
        $out = [];
        $baslik = false;
        $ilk = true;
        foreach (explode("\n", $metin) as $i => $line) {
            $no = $i + 1;
            if (self::kirp($line) === '') {
                continue;
            }
            $ilkSatir = $ilk;
            $ilk = false;
            $bosluk = false;
            if (str_contains($line, "\t")) {
                $cells = explode("\t", $line);
            } elseif (str_contains($line, ';')) {
                $cells = explode(';', $line);
            } else {
                $cells = preg_split('/[' . self::BOSLUK . ']+/u', self::kirp($line)) ?: [];
                // Boşluk ayraçlı satırda tarihten sonraki saat ve tek başına para birimi atılır.
                if (isset($cells[1]) && preg_match('/^\d{1,2}:\d{2}(?::\d{2})?$/', $cells[1])) {
                    array_splice($cells, 1, 1);
                }
                $cells = array_values(array_filter($cells, static fn (string $c): bool => !preg_match('/^(TL|TRY|₺)$/iu', $c)));
                $bosluk = true;
            }
            $cells = array_map([self::class, 'kirp'], $cells);
            $gun = self::gunNo($cells[0] ?? '');
            if ($gun === null) {
                if ($ilkSatir && !preg_match('/\d/', $line)) {
                    $baslik = true;
                    continue;
                }
                throw new \InvalidArgumentException("{$no}. satır: tarih okunamadı; GG.AA.YYYY biçiminde yazın (ör. 15.01.2026).");
            }
            if (count($out) >= self::AZAMI_SATIR) {
                throw new \InvalidArgumentException('En fazla ' . Num::tl(self::AZAMI_SATIR, 0) . ' hareket girilebilir.');
            }
            $tutarlar = [];
            $aciklama = [];
            $sayiHam = [];
            foreach (array_slice($cells, 1) as $c) {
                $v = self::tutar($c);
                if ($v === null) {
                    $tutarlar[] = null;
                } elseif (!is_nan($v)) {
                    if ($bosluk && $aciklama !== [] && $tutarlar !== []) {
                        throw new \InvalidArgumentException(self::belirsiz($no)); // sayı, açıklamanın arasında
                    }
                    $tutarlar[] = $v;
                    $sayiHam[] = $c;
                } elseif (preg_match('/\p{L}/u', $c)) {
                    if ($bosluk && $tutarlar !== []) {
                        throw new \InvalidArgumentException(self::belirsiz($no)); // tutardan sonra açıklama
                    }
                    $aciklama[] = $c;
                } else {
                    throw new \InvalidArgumentException("{$no}. satır: tutar okunamadı; rakam ve ondalık için virgül kullanın (ör. 1.250,50).");
                }
            }
            while ($tutarlar && end($tutarlar) === null) {
                array_pop($tutarlar);
            }
            if ($bosluk && (count($tutarlar) > 2 || (count($tutarlar) === 2 && ($aciklama !== [] || self::binlikGibi($sayiHam[0], $sayiHam[1]))))) {
                throw new \InvalidArgumentException(self::belirsiz($no));
            }
            if (count($tutarlar) > 2) {
                throw new \InvalidArgumentException("{$no}. satır: tarihten sonra en çok iki tutar sütunu (borç, alacak) olabilir; bakiye ve belge no sütunlarını çıkarın.");
            }
            if (count($tutarlar) === 1) {
                $v = (float) $tutarlar[0];
                [$borc, $alacak] = $v >= 0 ? [$v, 0.0] : [0.0, -$v];
            } else {
                $borc = (float) ($tutarlar[0] ?? 0);
                $alacak = (float) ($tutarlar[1] ?? 0);
                if ($borc < 0 || $alacak < 0) {
                    throw new \InvalidArgumentException("{$no}. satır: borç ve alacak sütunlarına eksi tutar yazmayın.");
                }
            }
            if ($borc === 0.0 && $alacak === 0.0) {
                throw new \InvalidArgumentException("{$no}. satır: tutar eksik ya da 0.");
            }
            if ($borc > self::AZAMI_TUTAR || $alacak > self::AZAMI_TUTAR) {
                throw new \InvalidArgumentException("{$no}. satır: tutar çok büyük.");
            }
            $out[] = ['gun' => $gun, 'borc' => $borc, 'alacak' => $alacak, 'no' => $no, 'aciklama' => mb_substr(implode(' ', $aciklama), 0, 120)];
        }
        if ($out === []) {
            throw new \InvalidArgumentException('Hareket listesine en az bir satır girin (tarih ve tutar).');
        }
        return ['hareketler' => $out, 'baslik' => $baslik];
    }

    private static function belirsiz(int $no): string
    {
        return "{$no}. satır: boşlukla ayrılmış satırda tutar belirsiz (açıklamadaki sayı ya da binlik boşluğu tutar sanılabilir); sütunları sekme (Excel) ya da noktalı virgülle ayırın, tutarda binlik ayracı olarak nokta kullanın.";
    }

    /** "1" + "250,50" gibi, birleşince binlik gruplu tek sayı olabilecek iki parça. */
    private static function binlikGibi(string $a, string $b): bool
    {
        return (bool) preg_match('/^[+-]?[1-9]\d{0,2}$/', $a) && (bool) preg_match('/^\d{3}(?:[.,]\d+)?$/', $b);
    }

    /** @return array<int, int|float> Yürürlükteki KDV oranları (Tax::kdvOranlari) */
    public static function kdvOranlari(): array
    {
        return Tax::kdvOranlari();
    }

    /** Varsayılan KDV oranı: kdv_genel listede ise o, değilse listedeki en yüksek oran. */
    public static function varsayilanKdv(): int|float
    {
        $o = self::kdvOranlari();
        $g = Num::parse(Tax::get('kdv_genel'));
        foreach ($o as $x) {
            if ($g !== null && (float) $x === $g) {
                return $x;
            }
        }
        return end($o);
    }

    private static function oranMetni(): string
    {
        $p = array_map(static fn ($o): string => '%' . Num::format((float) $o), self::kdvOranlari());
        $son = array_pop($p);
        return ($p ? implode(', ', $p) . ' veya ' : '') . $son;
    }

    /**
     * Formül yolunda, formül doğrulamalarından sonra koddaki sırayla: kapanıştan sonraki hareket, gün esası, KDV oranı.
     * @param array<int, array{gun: int, no?: int}> $hareketler
     * @throws \InvalidArgumentException
     */
    private static function sonrakiDenetimler(array $hareketler, int $kapanis, int $esas, int|float|null $kdvOrani): void
    {
        $sira = array_keys($hareketler);
        usort($sira, static fn (int $a, int $b): int => [$hareketler[$a]['gun'], $a] <=> [$hareketler[$b]['gun'], $b]);
        foreach ($sira as $k) {
            if ($hareketler[$k]['gun'] > $kapanis) {
                throw new \InvalidArgumentException(($hareketler[$k]['no'] ?? 0) . '. satır: hareket tarihi kapanış tarihinden (' . self::fd($kapanis) . ') sonra; kapanış tarihini ileri alın ya da satırı çıkarın.');
            }
        }
        if (!in_array($esas, self::ESASLAR, true)) {
            throw new \InvalidArgumentException('Gün esasını 365 veya 360 seçin.');
        }
        if ($kdvOrani !== null && !in_array((float) $kdvOrani, array_map('floatval', self::kdvOranlari()), true)) {
            throw new \InvalidArgumentException('KDV oranı ' . self::oranMetni() . ' olmalıdır.');
        }
    }

    /**
     * Yayındaki formülle hesap (yoksa / bozuksa null); formül doğrulaması DogrulamaHatasi, koddaki denetimler InvalidArgumentException.
     * @param array<int, array{gun: int, borc: float, alacak: float, no?: int, aciklama?: string}> $hareketler
     * @return array<string, mixed>|null
     */
    private static function formul(array $hareketler, int $kapanis, float $oran, int $esas, int|float|null $kdvOrani): ?array
    {
        $liste = [];
        $hs = array_values($hareketler);
        foreach ($hs as $i => $x) {
            $b = (float) $x['borc'];
            $a = (float) $x['alacak'];
            if (!is_finite($b) || !is_finite($a) || abs($b) > 1e18 || abs($a) > 1e18) {
                return null; // okunmamış (doğrudan çağrı) sınır dışı değer: koddaki hesap
            }
            $liste[] = ['sira' => (float) ($i + 1), 'tarih' => gmdate('Y-m-d', $x['gun'] * 86400), 'borc' => $b, 'alacak' => $a];
        }
        $ko = $kdvOrani === null ? 0.0 : (float) $kdvOrani;
        $c = Arac::calistir('adat', ['hareketler' => $liste, 'kapanis' => gmdate('Y-m-d', $kapanis * 86400), 'oran' => is_finite($oran) && abs($oran) <= 1e18 ? $oran : -1.0,
            'esas' => (float) (in_array($esas, self::ESASLAR, true) ? $esas : 365), 'kdv_var' => $kdvOrani === null ? 0.0 : 1.0, 'kdv_orani' => is_finite($ko) && abs($ko) <= 1e18 ? $ko : -1.0]);
        if ($c === null) {
            return null;
        }
        self::sonrakiDenetimler($hareketler, $kapanis, $esas, $kdvOrani);
        $iso = static fn (mixed $v): ?string => is_string($v) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $v, $m) ? $m[3] . '.' . $m[2] . '.' . $m[1] : null;
        $ok = ($c['cetvel'] ?? null) instanceof Plan && count($c['cetvel']->satirlar) === count($hs) && in_array($c['yon'] ?? null, ['yok', 'borc', 'alacak'], true)
            && $iso($c['ilk'] ?? null) !== null;
        foreach (['borc', 'alacak', 'sonBakiye', 'borcAdat', 'alacakAdat', 'netAdat', 'borcFaiz', 'alacakFaiz', 'faiz', 'toplamGun', 'matrah', 'kdv', 'toplam'] as $k) {
            $ok = $ok && is_float($c[$k] ?? null);
        }
        $rows = [];
        if ($ok) {
            foreach ($c['cetvel']->satirlar as $r) {
                $sira = $r['sira'] ?? null;
                $x = is_float($sira) && isset($hs[(int) $sira - 1]) ? $hs[(int) $sira - 1] : null;
                $row = ['tarih' => $iso($r['hareket_tarihi'] ?? null), 'aciklama' => $x['aciklama'] ?? '', 'borc' => $r['borc'] ?? null, 'alacak' => $r['alacak'] ?? null,
                    'bakiye' => $r['bakiye'] ?? null, 'gun' => $r['gun'] ?? null, 'borcAdat' => $r['borc_adat'] ?? null, 'alacakAdat' => $r['alacak_adat'] ?? null];
                if ($x === null || $row['tarih'] === null || count(array_filter($row, 'is_float')) !== 6) {
                    $ok = false;
                    break;
                }
                // Borç/alacak hücreleri kullanıcının girdiği değerler (koddaki satırla aynı tür)
                [$row['borc'], $row['alacak'], $row['gun']] = [$x['borc'], $x['alacak'], (int) $row['gun']];
                $rows[] = $row;
            }
        }
        if (!$ok) {
            Logger::error('Formül beklenen çıktıyı vermedi; koddaki hesap kullanılıyor.', ['arac' => 'adat']);
            return null;
        }
        return [
            'rows' => $rows,
            'borc' => $c['borc'], 'alacak' => $c['alacak'], 'sonBakiye' => $c['sonBakiye'],
            'borcAdat' => $c['borcAdat'], 'alacakAdat' => $c['alacakAdat'], 'netAdat' => $c['netAdat'],
            'borcFaiz' => $c['borcFaiz'], 'alacakFaiz' => $c['alacakFaiz'], 'faiz' => $c['faiz'], 'yon' => $c['yon'],
            'ilk' => $iso($c['ilk']), 'kapanis' => self::fd($kapanis), 'toplamGun' => (int) $c['toplamGun'],
            'oran' => $oran, 'esas' => $esas,
            'fatura' => ['matrah' => $c['matrah'], 'kdvOrani' => $kdvOrani, 'kdv' => $c['kdv'], 'toplam' => $c['toplam']],
        ];
    }

    /**
     * @param array<int, array{gun: int, borc: float, alacak: float, no?: int, aciklama?: string}> $hareketler
     * @param float|null $kdvOrani null → KDV uygulanmaz
     * @return array<string, mixed>
     * @throws \InvalidArgumentException
     */
    public static function hesap(array $hareketler, int $kapanis, float $oran, int $esas, int|float|null $kdvOrani = null): array
    {
        $f = self::formul($hareketler, $kapanis, $oran, $esas, $kdvOrani);
        if ($f !== null) {
            return $f;
        }
        if ($hareketler === []) {
            throw new \InvalidArgumentException('Hareket listesine en az bir satır girin (tarih ve tutar).');
        }
        if (!is_finite($oran) || $oran <= 0 || $oran > 1000) {
            throw new \InvalidArgumentException('Yıllık faiz oranını girin (0\'dan büyük, en fazla %1.000).');
        }
        // Kararlı sıralama: aynı gündeki hareketler girildiği sırada kalır.
        $sira = array_keys($hareketler);
        usort($sira, static fn (int $a, int $b): int => [$hareketler[$a]['gun'], $a] <=> [$hareketler[$b]['gun'], $b]);
        $h = array_map(static fn (int $k): array => $hareketler[$k], $sira);
        foreach ($h as $x) {
            if ($x['gun'] > $kapanis) {
                throw new \InvalidArgumentException(($x['no'] ?? 0) . '. satır: hareket tarihi kapanış tarihinden (' . self::fd($kapanis) . ') sonra; kapanış tarihini ileri alın ya da satırı çıkarın.');
            }
        }
        if (!in_array($esas, self::ESASLAR, true)) {
            throw new \InvalidArgumentException('Gün esasını 365 veya 360 seçin.');
        }
        if ($kdvOrani !== null && !in_array((float) $kdvOrani, array_map('floatval', self::kdvOranlari()), true)) {
            throw new \InvalidArgumentException('KDV oranı ' . self::oranMetni() . ' olmalıdır.');
        }
        $bakiye = 0.0;
        $rows = [];
        $top = ['borc' => 0.0, 'alacak' => 0.0, 'borcAdat' => 0.0, 'alacakAdat' => 0.0];
        $n = count($h);
        foreach ($h as $i => $x) {
            $bakiye += $x['borc'] - $x['alacak'];
            $sonraki = $i + 1 < $n ? $h[$i + 1]['gun'] : $kapanis;
            $gun = $sonraki - $x['gun'];
            $adat = abs($bakiye) * $gun;
            $ba = $bakiye > 0 ? $adat : 0.0;
            $aa = $bakiye < 0 ? $adat : 0.0;
            $top['borc'] += $x['borc'];
            $top['alacak'] += $x['alacak'];
            $top['borcAdat'] += $ba;
            $top['alacakAdat'] += $aa;
            $rows[] = [
                'tarih' => self::fd($x['gun']), 'aciklama' => $x['aciklama'] ?? '', 'borc' => $x['borc'], 'alacak' => $x['alacak'],
                'bakiye' => $bakiye, 'gun' => $gun, 'borcAdat' => $ba, 'alacakAdat' => $aa,
            ];
        }
        $bolen = $esas * 100;
        $net = $top['borcAdat'] - $top['alacakAdat'];
        $faiz = $net * $oran / $bolen;
        $matrah = Num::round2(abs($faiz));
        $kdv = $kdvOrani === null ? 0.0 : Num::round2($matrah * $kdvOrani / 100);
        return [
            'rows' => $rows,
            'borc' => $top['borc'], 'alacak' => $top['alacak'], 'sonBakiye' => $bakiye,
            'borcAdat' => $top['borcAdat'], 'alacakAdat' => $top['alacakAdat'], 'netAdat' => $net,
            'borcFaiz' => $top['borcAdat'] * $oran / $bolen, 'alacakFaiz' => $top['alacakAdat'] * $oran / $bolen, 'faiz' => $faiz,
            'yon' => $matrah === 0.0 ? 'yok' : ($faiz > 0 ? 'borc' : 'alacak'),
            'ilk' => self::fd($h[0]['gun']), 'kapanis' => self::fd($kapanis), 'toplamGun' => $kapanis - $h[0]['gun'],
            'oran' => $oran, 'esas' => $esas,
            'fatura' => ['matrah' => $matrah, 'kdvOrani' => $kdvOrani, 'kdv' => $kdv, 'toplam' => Num::round2($matrah + $kdv)],
        ];
    }

    /** Hata mesajının işaret ettiği form alanları (JS: alan()). @return string[] */
    public static function alan(string $hata): array
    {
        return match (true) {
            str_contains($hata, 'kapanış tarihinden') => ['hareketler', 'kapanis'],
            (bool) preg_match('/^(\d+\. satır|Hareket listesine|Liste çok|En fazla)/u', $hata) => ['hareketler'],
            str_starts_with($hata, 'Yıllık faiz') => ['oran'],
            str_starts_with($hata, 'Adat kapanış') => ['kapanis'],
            str_starts_with($hata, 'Gün esası') => ['esas'],
            str_starts_with($hata, 'KDV') => ['kdvoran'],
            default => [],
        };
    }

    /**
     * Form girdilerini okur ve hesaplar. Doğrulama sırası JS ile aynıdır: liste, oran, kapanış tarihi, gün esası, KDV.
     * Kapanış tarihi gönderilmemişse bugün kullanılır. Liste boşsa hesap ve hata yoktur.
     * @param array<string, mixed> $q hareketler, oran, kapanis, esas, kdv ('1' işaretli), kdvoran
     * @return array{in: array<string, mixed>, sonuc: ?array, hata: ?string, alan: string[], baslik: bool, dolu: bool}
     */
    public static function sorgu(array $q, \DateTimeImmutable $today): array
    {
        $s = static fn (string $k, string $d = ''): string => array_key_exists($k, $q) ? (is_string($q[$k]) ? trim($q[$k]) : '') : $d;
        $gonderildi = array_key_exists('hareketler', $q);
        $esasRaw = $s('esas', '365');
        $koRaw = $s('kdvoran', (string) self::varsayilanKdv());
        $in = [
            'hareketler' => is_string($q['hareketler'] ?? null) ? $q['hareketler'] : '',
            'oran' => $s('oran'),
            'kapanis' => $s('kapanis', $today->format('Y-m-d')),
            'esas' => in_array($esasRaw, ['365', '360'], true) ? $esasRaw : '365',
            'kdv' => $gonderildi ? $s('kdv') === '1' : true,
            'kdvoran' => $koRaw,
        ];
        $sonuc = null;
        $hata = null;
        $baslik = false;
        $dolu = self::kirp($in['hareketler']) !== '';
        if ($dolu) {
            try {
                $okunan = self::oku($in['hareketler']);
                $baslik = $okunan['baslik'];
                $oran = Num::parse(str_replace('%', '', $in['oran']));
                if ($oran === null || !is_finite($oran) || $oran <= 0 || $oran > 1000) {
                    throw new \InvalidArgumentException('Yıllık faiz oranını girin (0\'dan büyük, en fazla %1.000).');
                }
                $kapanis = preg_match('/^\d{4}-\d{2}-\d{2}$/', $in['kapanis']) ? self::gunNo($in['kapanis']) : null;
                if ($kapanis === null) {
                    throw new \InvalidArgumentException('Adat kapanış tarihini seçin.');
                }
                $ko = null;
                if ($in['kdv']) {
                    $ko = Num::parse($koRaw);
                    if ($ko === null || is_nan($ko)) {
                        $ko = -1.0;
                    }
                    foreach (self::kdvOranlari() as $x) {
                        if ((float) $x === $ko) {
                            $ko = $x;
                        }
                    }
                }
                $sonuc = self::hesap($okunan['hareketler'], $kapanis, $oran, (int) $esasRaw, $ko);
            } catch (\InvalidArgumentException $e) {
                $hata = $e->getMessage();
            }
        }
        return ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'alan' => $hata ? self::alan($hata) : [], 'baslik' => $baslik, 'dolu' => $gonderildi];
    }
}
