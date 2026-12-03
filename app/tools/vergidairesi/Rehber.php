<?php
declare(strict_types=1);

namespace App\Tools\Vergidairesi;

use App\Core\TextMatch as TM;

/**
 * Vergi dairesi kodları rehberi: liste (data.php), akıllı arama (App\Core\TextMatch), il süzgeci ve sayfalama.
 *
 * Süzme kuralı tek yerdedir (burada). JS kapalıyken form GET ile gönderilir ve sonuç sunucuda basılır; JS açıkken
 * assets/js/tools/vergidairesi.js aynı adresi ?parca=1 ile ister ve yalnız sonuç bölümünü (views/sonuc.php) değiştirir.
 * Tam liste sayfaya gömülmez (sayfa başına SAYFA_BOYUTU kayıt).
 *
 * Arama: alanlar daire adı (10) > il (6) > kod (4); rakam terimleri kodda kodUyar() kuralıyla (plaka, kod başı/sonu),
 * daire adında tam sözcük olarak ("19 Mayıs") aranır. Bölüm eş anlamlıları ortak sözlükte (esAnlamlilar()). Listedeki her kayıt bir vergi
 * dairesi olduğundan "vd", "vergi dairesi", "müdürlüğü" sözcükleri sorgudan atılır (GURULTU). Yazım hatası toleransı
 * yalnız hatasız arama sonuç vermezse devreye girer. Hız: TextMatch puanlamasından önce sözlük tabanlı aday süzgeci.
 */
final class Rehber
{
    /** Bölüm eş anlamlıları (gerçek daire adlarına göre; TextMatch grupları): ortak sözlük app/data/es_anlamlilar.php 'vergi_dairesi'. */
    public static function esAnlamlilar(): array
    {
        return TM::esAnlamlilar('vergi_dairesi');
    }
    /**
     * Sorgudan atılan sözcükler (katlanmış): her kayıt bir vergi dairesi kodudur, bu sözcükler süzmeye bir şey katmaz
     * ("kadıköy vergi dairesi kodu" → kadıköy). Yalnız bunlardan oluşan sorgu tüm listeyi gösterir.
     */
    public const GURULTU = ['vd', 'vdm', 'vergi', 'dairesi', 'daire', 'vergidairesi', 'mudurlugu', 'mudurluk', 'mudurlu',
        'kod', 'kodu', 'kodlari', 'kodlar', 'numara', 'numarasi', 'numaralari', 'no'];

    public const SAYFA_BOYUTU = 50;
    public const AZAMI_SORGU = 80;
    public const IL_HATA = 'Seçilen il listede yok; sonuçlar tüm iller için gösteriliyor.';
    /** Listede kodlu kaydı bulunmayan iller (sonuçta not düşülür). GİB listesinde 81 ilin tamamı var. */
    public const EKSIK_ILLER = [];
    /** Kaynak: GİB "Defterdarlık ve Vergi Daireleri Listesi" tarihi. */
    public const KAYNAK_TARIHI = '18.06.2026';
    /** Son kontrol (listenin resmî kaynakla karşılaştırıldığı) tarih. */
    public const DERLEME = '24.11.2026';

    /** @var list<array{kod:string, ad:string, il:string, not:string, hay:string}>|null */
    private static ?array $liste = null;

    /**
     * Tüm kayıtlar (kod sırasıyla; ilk üç hane plaka olduğundan iller plaka sırasıyla gelir).
     * @return list<array{kod:string, ad:string, il:string, not:string, hay:string}>
     */
    public static function liste(): array
    {
        if (self::$liste !== null) {
            return self::$liste;
        }
        // Arama tokenları (tok) her istekte yeniden üretilmesin: data.php ve Rehber.php imzasıyla önbellek (storage/cache)
        $dosya = __DIR__ . '/data.php';
        // TextMatch token kuralı değişince de yenilenir
        $imza = filemtime($dosya) . '|' . filesize($dosya) . '|' . filemtime(__FILE__) . '|' . filemtime(dirname(__DIR__, 2) . '/core/TextMatch.php');
        $onbellek = \App\Core\Cache::get('vergidairesi_liste');
        if (is_array($onbellek) && ($onbellek['imza'] ?? null) === $imza && is_array($onbellek['liste'] ?? null)) {
            return self::$liste = $onbellek['liste'];
        }
        $out = [];
        foreach (require $dosya as [$kod, $ad, $il, $not]) {
            $out[] = ['kod' => $kod, 'ad' => $ad, 'il' => $il, 'not' => $not, 'hay' => self::norm($kod . ' ' . $ad . ' ' . $il),
                'tok' => array_fill_keys(TM::tokens($ad . ' ' . $il), true)];
        }
        \App\Core\Cache::set('vergidairesi_liste', ['imza' => $imza, 'liste' => $out], 0);
        return self::$liste = $out;
    }

    /**
     * İl adları, Türkçe alfabe sırasıyla.
     * @return list<string>
     */
    public static function iller(): array
    {
        $iller = array_values(array_unique(array_column(self::liste(), 'il')));
        usort($iller, static fn (string $a, string $b): int => strcmp(self::siraAnahtari($a), self::siraAnahtari($b)));
        return $iller;
    }

    /** Sorgudaki il değerini listedeki yazımına çevirir ("istanbul" → "İstanbul"); listede yoksa null. */
    public static function il(string $deger): ?string
    {
        $n = self::norm($deger);
        foreach (self::iller() as $il) {
            if (self::norm($il) === $n) {
                return $il;
            }
        }
        return null;
    }

    /**
     * Türkçe büyük/küçük harf ve çengel/şapka farkını kaldırır: "İSTANBUL Kadıköy" → "istanbul kadikoy".
     * Arama yalnız sunucuda yapılır (JS de sonucu sunucudan ister).
     */
    public static function norm(string $s): string
    {
        $s = strtr($s, ['İ' => 'i', 'I' => 'ı', 'Â' => 'a', 'Î' => 'i', 'Û' => 'u']);
        $s = mb_strtolower($s, 'UTF-8');
        $s = strtr($s, ['ç' => 'c', 'ğ' => 'g', 'ı' => 'i', 'ö' => 'o', 'ş' => 's', 'ü' => 'u', 'â' => 'a', 'î' => 'i', 'û' => 'u', 'i̇' => 'i']);
        $s = preg_replace('/[^a-z0-9]+/', ' ', $s) ?? '';
        return trim($s);
    }

    /** @return list<string> sorgunun aranacak parçaları */
    public static function parcalar(string $q): array
    {
        $q = self::norm(mb_substr($q, 0, self::AZAMI_SORGU));
        return $q === '' ? [] : explode(' ', $q);
    }

    /** Sorgudan gürültü sözcüklerini (GURULTU) atar; yalnız onlardan oluşan sorgu boş olur (tüm liste). */
    public static function sorgu(string $q): string
    {
        $kalan = [];
        foreach (preg_split('/\s+/u', mb_substr(trim($q), 0, self::AZAMI_SORGU)) ?: [] as $w) {
            $n = TM::fold($w);
            if ($n !== '' && array_diff(explode(' ', $n), self::GURULTU) !== []) {
                $kalan[] = $w;
            }
        }
        return implode(' ', $kalan);
    }

    /** TextMatch seçenekleri: rakam terimi kod alanında kodPuan() (baş/plaka 1.0, son 0.6), daire adında tam sayı olarak ("9 Eylül"), il alanında eşleşmez. */
    public static function secenekler(bool $typo = false): array
    {
        return ['typo' => $typo, 'maxQuery' => self::AZAMI_SORGU, 'numeric' => static fn (string $t, string $raw, int $fi): bool|float|null => match ($fi) {
            2 => self::kodPuan($raw, $t),
            0 => self::addaSayi($raw, $t),
            default => false,
        }];
    }

    /** @return list<array{0: string, 1: float}> arama alanları [metin, ağırlık]: ad > il > kod */
    public static function alanlar(array $r): array
    {
        return [[$r['ad'], 10], [$r['il'], 6], [$r['kod'], 4]];
    }

    /**
     * Sorguya ve ile uyan kayıtlar, puana göre (eşit puanda kod sırası). Sözcükler kelime başından ("kadi" → Kadıköy),
     * kökten ("kadıköyde"), eş anlamlıdan ("mtv" → Nakil Vasıtaları) eşleşir; yazım hatası ("kadıkoy") yalnız hatasız arama
     * boş kalırsa. Rakam terimleri kodun başında ya da (en çok 3 hanede) sonunda: "034" → İstanbul (plaka), "272" → kodu
     * 272 ile bitenler, "034272" → tek daire; 1–2 haneli sayı plaka olarak da okunur ("34" → 034…). Kodun ortası eşleşmez
     * ("062" Ankara'nın 006 2xx kodlarını getirmez). Daire adındaki sayılar tam sözcük olarak eşleşir ("19 mayıs").
     * @param list<array<string, mixed>> $liste
     * @return list<array<string, mixed>>
     */
    public static function ara(array $liste, string $q, string $il = ''): array
    {
        $ilN = $il === '' ? '' : self::norm($il);
        if ($ilN !== '') {
            $liste = array_values(array_filter($liste, static fn (array $r): bool => self::norm($r['il']) === $ilN));
        }
        $q = self::sorgu($q);
        if ($q === '') {
            return array_values($liste);
        }
        foreach ([false, true] as $typo) {
            $c = TM::compile($q, self::esAnlamlilar(), self::secenekler($typo));
            if (!$c['units']) {
                return array_values($liste);
            }
            $aday = self::adaylar($liste, $c, $typo);
            if ($aday) {
                $sonuc = TM::filter($aday, $q, [self::class, 'alanlar'], self::esAnlamlilar(), self::secenekler($typo));
                if ($sonuc) {
                    return $sonuc;
                }
            }
        }
        return [];
    }

    /**
     * Vurgulanacak terimler (gürültü sözcükleri ve onların kökleri hariç; "Vergi Dairesi" her satırda işaretlenmesin).
     * @return list<string>
     */
    public static function vurguTerimleri(string $q): array
    {
        $q = self::sorgu($q);
        if ($q === '') {
            return [];
        }
        $kok = array_map([TM::class, 'stem'], self::GURULTU);
        return array_values(array_filter(TM::terms(TM::compile($q, self::esAnlamlilar(), self::secenekler())),
            static fn (string $t): bool => !in_array($t, self::GURULTU, true) && !in_array(TM::stem($t), $kok, true)));
    }

    /** Kodu kaçışlanmış HTML olarak döndürür; sorgudaki rakam teriminin eşleştiği baş ya da son haneler <mark> içinde. */
    public static function kodVurgu(string $kod, array $terimler): string
    {
        foreach ($terimler as $t) {
            $t = (string) $t;
            if ($t === '' || !ctype_digit($t) || !self::kodUyar($kod, $t)) {
                continue;
            }
            $n = strlen($t);
            if (str_starts_with($kod, $t)) {
                [$bas, $son] = [0, $n];
            } elseif ($n === 5 && str_starts_with($kod, '0' . $t)) {
                [$bas, $son] = [0, 6];
            } elseif ($n <= 3 && str_ends_with($kod, $t)) {
                [$bas, $son] = [strlen($kod) - $n, strlen($kod)];
            } else {
                [$bas, $son] = [0, 3];
            }
            return e(substr($kod, 0, $bas)) . '<mark>' . e(substr($kod, $bas, $son - $bas)) . '</mark>' . e(substr($kod, $son));
        }
        return e($kod);
    }

    /**
     * "Bunu mu demek istediniz?": sonuç yoksa sorgunun daire adları ve il adlarına göre düzeltilmiş biçimi; öneri de sonuç
     * vermiyorsa null.
     */
    public static function oneri(array $liste, string $q, string $il = ''): ?string
    {
        $q2 = self::sorgu($q);
        if ($q2 === '' || mb_strlen($q2) < 3) {
            return null;
        }
        $sozluk = array_merge(array_column($liste, 'ad'), array_column($liste, 'il'));
        $s = TM::suggest($q2, array_values(array_unique($sozluk)));
        return $s !== null && TM::fold($s) !== TM::fold($q2) && self::ara($liste, $s, $il) ? $s : null;
    }

    /**
     * Puanlamadan önce ucuz aday süzgeci: her zorunlu terim birimi için, seçeneklerinden birinin tüm sözcüklerinin satırda
     * eşleşebilecek bir tokenı olmalı (TextMatch kurallarının üst kümesi: tam, kök, önek, ters önek, yazım hatası; rakamda
     * kodUyar ya da addaki sayı). Kesin puan ve sıra TextMatch::filter'dadır.
     */
    private static function adaylar(array $liste, array $c, bool $typo): array
    {
        static $sozluk = null;
        if ($sozluk === null) {
            $sozluk = [];
            foreach (self::liste() as $r) {
                $sozluk += $r['tok'];
            }
        }
        $esles = [];
        $birimler = array_values(array_filter($c['units'], static fn (array $u): bool => $u['required']));
        foreach ($birimler as $u) {
            foreach ($u['alts'] as [$words]) {
                foreach ($words as $w) {
                    $w = (string) $w;
                    if (!isset($esles[$w]) && !ctype_digit($w)) {
                        $esles[$w] = [];
                        foreach ($sozluk as $tok => $_) {
                            if (self::tokenAday($w, (string) $tok, $typo)) {
                                $esles[$w][$tok] = true;
                            }
                        }
                    }
                }
            }
        }
        $out = [];
        foreach ($liste as $r) {
            $tok = $r['tok'] ?? array_fill_keys(TM::tokens($r['ad'] . ' ' . $r['il']), true);
            foreach ($birimler as $u) {
                $birimOk = false;
                foreach ($u['alts'] as [$words]) {
                    $hepsi = true;
                    foreach ($words as $w) {
                        $w = (string) $w;
                        if (ctype_digit($w) ? !self::rakamAday($r, $w) : !array_intersect_key($tok, $esles[$w])) {
                            $hepsi = false;
                            break;
                        }
                    }
                    if ($hepsi) {
                        $birimOk = true;
                        break;
                    }
                }
                if (!$birimOk) {
                    continue 2;
                }
            }
            $out[] = $r;
        }
        return $out;
    }

    /** Rakam terimi satırda: kodda kodUyar() ya da daire adında tam sayı (ad alanının numeric kuralıyla aynı). */
    private static function rakamAday(array $r, string $w): bool
    {
        return self::kodUyar($r['kod'], $w) || self::addaSayi($r['ad'], $w);
    }

    /** Daire adında sayı tam sözcük olarak geçiyor mu ("9 Eylül" ← "9"; "19 Mayıs" ← "9" değil). */
    public static function addaSayi(string $ad, string $t): bool
    {
        return $t !== '' && ctype_digit($t) && preg_match('/(?<!\d)' . $t . '(?!\d)/', $ad) === 1;
    }

    /** Sözcük tokenla TextMatch kurallarından biriyle eşleşebilir mi (üst küme; kesin karar puanlamada). */
    private static function tokenAday(string $w, string $tok, bool $typo): bool
    {
        static $kok = [];
        if ($tok === $w) {
            return true;
        }
        $lw = strlen($w);
        $lt = strlen($tok);
        if (($lw >= 3 && $lt > $lw && str_starts_with($tok, $w)) || ($lt >= 3 && $lt < $lw && str_starts_with($w, $tok))) {
            return true;
        }
        $kw = $kok[$w] ??= TM::stem($w);
        $kt = $kok[$tok] ??= TM::stem($tok);
        if ($kw === $kt || $tok === $kw) {
            return true;
        }
        if ($typo && $lw >= 4 && $lt >= 3) {
            $max = TM::typoMax($lw);
            return abs($lt - $lw) <= $max && levenshtein($w, $tok) <= $max;
        }
        return false;
    }

    /** Rakam parçasının koda uyup uymadığı (bkz. ara(), kodPuan()). */
    public static function kodUyar(string $kod, string $t): bool
    {
        return self::kodPuan($kod, $t) > 0;
    }

    /**
     * Rakam parçasının kod puanı: kod başı ya da plaka (1–2 hane, başına 0 eklenerek: "34" → 034…) 1.0; baştaki sıfırı
     * yazılmamış 5 haneli kod ("34272" → 034272) 1.0; en çok 3 haneli kod sonu 0.6 ("35" → İzmir 035… önce, 034235 arkada);
     * kodun ortası 0.
     */
    public static function kodPuan(string $kod, string $t): float
    {
        $n = strlen($t);
        if ($n === 0) {
            return 0.0;
        }
        if (str_starts_with($kod, $t) || ($n <= 2 && str_starts_with($kod, str_pad($t, 3, '0', STR_PAD_LEFT)))
            || ($n === 5 && str_starts_with($kod, '0' . $t))) {
            return 1.0;
        }
        return $n <= 3 && str_ends_with($kod, $t) ? 0.6 : 0.0;
    }

    /**
     * Sayfa numarasını doğrular (rakam değilse 1, aralık dışındaysa — çok büyük sayılar dahil — en yakın sayfa) ve o sayfanın kayıtlarını döndürür.
     * @param list<array<string, string>> $sonuc
     * @return array{0: list<array<string, string>>, 1: int, 2: int} [görünen, sayfa, toplam sayfa]
     */
    public static function sayfa(array $sonuc, mixed $sayfa, int $boyut = self::SAYFA_BOYUTU): array
    {
        $toplam = max(1, (int) ceil(count($sonuc) / $boyut));
        if (is_string($sayfa) && $sayfa !== '' && ctype_digit($sayfa)) {
            $s = strlen(ltrim($sayfa, '0')) > 9 ? $toplam : (int) $sayfa;
        } else {
            $s = 1;
        }
        $s = min(max(1, $s), $toplam);
        return [array_slice($sonuc, ($s - 1) * $boyut, $boyut), $s, $toplam];
    }

    /**
     * Sayfa bağlantısında gösterilecek sayfa numaraları (ilk, son, geçerli ±2); aradaki boşluk null.
     * @return list<int|null>
     */
    public static function sayfaDizisi(int $sayfa, int $toplam): array
    {
        $out = [];
        $son = 0;
        for ($p = 1; $p <= $toplam; $p++) {
            if ($p === 1 || $p === $toplam || abs($p - $sayfa) <= 2) {
                if ($son && $p - $son > 1) {
                    $out[] = null;
                }
                $out[] = $p;
                $son = $p;
            }
        }
        return $out;
    }

    /** Türkçe alfabe sırası için karşılaştırma anahtarı (ç c'den, ı/i h'den, ö o'dan, ş s'den, ü u'dan sonra). */
    private static function siraAnahtari(string $s): string
    {
        $s = mb_strtolower(strtr($s, ['İ' => 'i', 'I' => 'ı']), 'UTF-8');
        return strtr($s, ['c' => 'c0', 'ç' => 'c1', 'g' => 'g0', 'ğ' => 'g1', 'ı' => 'h9', 'i' => 'i0', 'o' => 'o0', 'ö' => 'o1', 's' => 's0', 'ş' => 's1', 'u' => 'u0', 'ü' => 'u1']);
    }
}
