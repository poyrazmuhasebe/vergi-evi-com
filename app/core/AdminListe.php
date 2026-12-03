<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Yönetim paneli listeleri için ortak arama / süzgeç / sayfalama yardımcısı (İP-10, 2026-12).
 *
 * Süzgeçler GET parametreleriyle çalışır (JS kapalıyken de); sayfa geçişlerinde süzgeç korunur. Metin araması (suz(),
 * dalga AA): ortak akıllı eşleşme TextMatch — Türkçe karakter/büyük-küçük harf duyarsız, kök ve önek, eş anlamlı (ortak
 * sözlük 'genel'), birden çok kelimede VE, yazım hatası yalnız başka eşleşme yoksa ("odeme" → "Ödeme", "katma değer" → KDV,
 * "kdv hesaplma" → KDV Hesaplama); eski alt dize kuralı da geçerli ("kdv-hes", "lama" → hesaplama). Büyük tablolar
 * (işlem kaydı, hata bildirimleri, arama kayıtları) sqlSuz(): SQL ön süzgeç + PHP son süzgeç, sayfalama PHP'de (doğru toplam).
 * JS (assets/js/admin-liste.js) aynı adresi fetch ile isteyip yalnız [data-liste-sonuc] bölümünü değiştirir; yerel listelerde
 * aynı kuralı window.TextMatch ile tarayıcıda uygular.
 */
final class AdminListe
{
    public const MAX_Q = 80;

    /** Arama sorgusu: kırpılmış, en çok 80 karakter. */
    public static function q(Request $req, string $ad = 'q'): string
    {
        return trim(mb_substr(trim($req->str($ad)), 0, self::MAX_Q));
    }

    /** İzinli değerlerden biri (anahtar listesi ya da anahtar => etiket dizisi); değilse $vars. */
    public static function secim(Request $req, string $ad, array $izinli, string $vars = ''): string
    {
        $v = $req->str($ad);
        $anahtarlar = array_is_list($izinli) ? $izinli : array_map('strval', array_keys($izinli));
        return in_array($v, $anahtarlar, true) ? $v : $vars;
    }

    /** YYYY-AA-GG biçiminde geçerli tarih; değilse ''. */
    public static function tarih(Request $req, string $ad): string
    {
        $v = $req->str($ad);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
            return '';
        }
        $dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $v);
        return $dt !== false && $dt->format('Y-m-d') === $v ? $v : '';
    }

    /**
     * Satırın arama metni (yerel listelerde data-ara niteliği): alanlar satır sonuyla ayrılır — admin-liste.js her satırı ayrı
     * alan sayar (suz() ile aynı: çok kelimeli eş anlamlı tek alanda geçmeli); katlama tarayıcıda, tireli yazım korunur.
     */
    public static function metin(string ...$alanlar): string
    {
        return implode("\n", array_map(static fn ($a) => trim(str_replace(["\r", "\n"], ' ', $a)), $alanlar));
    }

    /** Panel aramalarının eş anlamlı sözlüğü: ortak sözlüğün 'genel' bölümü (app/data/es_anlamlilar.php). */
    public static function esAnlam(): array
    {
        return TextMatch::esAnlamlilar('genel');
    }

    /** Eş anlamlı sözlüğü JSON veri bloğu (yerel listelerde admin-liste.js okur; CSP: çalıştırılmayan veri bloğu). */
    public static function esAnlamBlogu(): string
    {
        return '<script type="application/json" id="admin-liste-esanlam">'
            . json_encode(self::esAnlam(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) . '</script>';
    }

    /**
     * Panel listelerinin TEK arama yardımcısı (dalga AA, 2026-12): satırları sorguya göre süzer, özgün sıra korunur.
     * Eşleşme = TextMatch (Türkçe karakter/büyük-küçük harf, kök, önek, eş anlamlı 'genel' sözlük, birden çok kelimede AND)
     * ∪ eski kural (sorgunun her sözcüğü katlanmış metinde alt dize: "lama" → hesaplama, "1" → #12; davranış kaybı olmasın).
     * Yazım hatası (levenshtein) yalnız başka eşleşme yoksa: önce yazım hatasız; hiçbir satır uymazsa ya da bir kelimenin listede
     * güçlü eşleşmesi yoksa (zayifKelimeVar) yazım hatalı tur eklenir (TextMatch::score — kelimenin o satırda başka eşleşmesi
     * yoksa). "kira" listede Kira varken "Kara"yı getirmez; "kdv hesaplma" KDV Hesaplama'yı bulur. JS: admin-liste.js eslesenler().
     * @param callable(mixed): list<string> $alanlar satırın aranan alanları
     */
    public static function suz(array $rows, string $q, callable $alanlar): array
    {
        $q = mb_substr(trim($q), 0, self::MAX_Q);
        $kelimeler = array_values(array_filter(explode(' ', TextMatch::fold($q)), static fn ($w) => $w !== ''));
        if (!$kelimeler) {
            return array_values($rows);
        }
        $metin = [];
        $altDize = [];
        foreach ($rows as $k => $r) {
            $metin[$k] = array_map('strval', $alanlar($r));
            $hay = ' ' . TextMatch::fold(implode(' ', $metin[$k])) . ' ';
            $ok = true;
            foreach ($kelimeler as $w) {
                if (!str_contains($hay, $w)) {
                    $ok = false;
                    break;
                }
            }
            if ($ok) {
                $altDize[$k] = true;
            }
        }
        // Tek harfli sözcükler TextMatch'te terim sayılmaz ("a" → birim yok → filter tüm satırları döndürür): o zaman yalnız alt dize
        $c = TextMatch::compile($q, self::esAnlam(), ['maxQuery' => self::MAX_Q]);
        if (!$c['units'] || $c['allGeneric']) {
            return array_values(array_intersect_key($rows, $altDize));
        }
        $alan = static fn ($k) => array_map(static fn ($t) => [$t, 1], $metin[$k]);
        $akilli = TextMatch::filter(array_keys($rows), $q, $alan, self::esAnlam(), ['keepOrder' => true, 'typo' => false, 'maxQuery' => self::MAX_Q]);
        $esle = $altDize + array_fill_keys($akilli, true);
        if ($esle === [] || self::zayifKelimeVar($kelimeler, array_keys($rows), $alan)) {
            foreach (array_keys($rows) as $k) {
                if (TextMatch::score($c, $alan($k)) > 0) {
                    $esle[$k] = true;
                }
            }
        }
        $out = [];
        foreach ($rows as $k => $r) {
            if (isset($esle[$k])) {
                $out[] = $r;
            }
        }
        return $out;
    }

    /**
     * Yazım hatası turu gerekir mi: sorgunun (4+ harfli, rakamsız) bir kelimesinin listede güçlü (tam, kök ya da önek; puan ≥ 0,8)
     * eşleşmesi yok. Ters önek (0,7: "hesaplma" → "hesap") güçlü sayılmaz; yoksa ilgisiz "cari hesap" satırı "kdv hesaplma"nın
     * KDV Hesaplama'yı bulmasını engellerdi. JS: admin-liste.js zayifKelimeVar.
     * @param list<string> $kelimeler katlanmış sorgu kelimeleri
     */
    private static function zayifKelimeVar(array $kelimeler, array $anahtarlar, callable $alan): bool
    {
        foreach (array_unique($kelimeler) as $w) {
            if (strlen($w) < 4 || preg_match('/\d/', $w)) {
                continue;
            }
            $c = TextMatch::compile($w, [], ['typo' => false]);
            $guclu = false;
            foreach ($anahtarlar as $k) {
                if (TextMatch::score($c, $alan($k)) >= 0.8) {
                    $guclu = true;
                    break;
                }
            }
            if (!$guclu) {
                return true;
            }
        }
        return false;
    }

    /** Tek satır eşleşir mi (yalnız tek kayıtlık denetimler; listelerde suz() kullanılır — yazım hatası kuralı listeye bağlıdır). */
    public static function eslesir(string $q, string ...$alanlar): bool
    {
        return self::suz([0], $q, static fn () => $alanlar) !== [];
    }

    /**
     * Arama vurgusu: kaçışlanmış HTML, eşleşen sözcükler <mark> içinde (TextMatch::highlightTerms; yalnız <mark> eklenir).
     * Terimler sorgu + eş anlamlılar; sorgu boşsa yalnız e().
     */
    public static function vurgu(string $metin, string $q): string
    {
        static $onbellek = [];
        $q = mb_substr(trim($q), 0, self::MAX_Q);
        if (TextMatch::fold($q) === '') {
            return e($metin);
        }
        $onbellek[$q] ??= TextMatch::terms(TextMatch::compile($q, self::esAnlam(), ['maxQuery' => self::MAX_Q]));
        return TextMatch::highlightTerms($metin, $onbellek[$q]);
    }

    /**
     * Büyük tablolar için SQL ön süzgeci: $ifade (ör. "CONCAT_WS(' ', l.detail, l.target)") üzerinde, suz()'un bulanık
     * olmayan her eşleşmesini kapsayan (üst küme) parametreli LIKE koşulu. Birim (sorgu terimi) başına VE, eş anlamlı
     * seçenekleri arasında VEYA. Sözcük deseni: katlanmış kelimenin kök/ters önek payı bırakılmış öneki (en az 3 harf),
     * Türkçe karşılığı olan harfler (c g i o s u) tek karakter joker "_": utf8mb4_turkish_ci "o" ile "ö"yü ayırdığı için
     * "odeme" → "%_dem%" "ödeme"yi de bulur. Kesin sonuç her zaman PHP'de suz() ile süzülür. Sorgu boşsa ['', []].
     * @return array{0: string, 1: list<string>}
     */
    public static function sqlOnSuzgec(string $q, string $ifade): array
    {
        $c = TextMatch::compile(mb_substr(trim($q), 0, self::MAX_Q), self::esAnlam(), ['maxQuery' => self::MAX_Q]);
        $desen = static function (string $w): string {
            $len = strlen($w);
            $p = $len <= 3 ? $len : min($len, max(3, $len - 3), max(3, strlen(TextMatch::stemKey($w))));
            return '%' . strtr(addcslashes(substr($w, 0, $p), '%_\\'), ['c' => '_', 'g' => '_', 'i' => '_', 'o' => '_', 's' => '_', 'u' => '_']) . '%';
        };
        $birimler = [];
        $param = [];
        foreach ($c['units'] as $u) {
            // Seçenek: aynı alanda geçmesi gereken desenler (yinelenenler tek)
            $secenek = [];
            foreach ($u['alts'] as [$words]) {
                $d = array_values(array_unique(array_map(static fn ($w) => $desen((string) $w), $words)));
                $secenek[implode("\0", $d)] = $d;
            }
            // Eski alt dize kuralı: sorgunun ham sözcükleri hep birlikte
            $d = array_values(array_unique(array_map($desen, array_filter(explode(' ', (string) $u['label']), static fn ($w) => $w !== ''))));
            if ($d) {
                $secenek[implode("\0", $d)] = $d;
            }
            $veya = [];
            foreach ($secenek as $d) {
                $veya[] = '(' . implode(' AND ', array_fill(0, count($d), $ifade . ' LIKE ?')) . ')';
                array_push($param, ...$d);
            }
            $birimler[] = '(' . implode(' OR ', $veya) . ')';
        }
        return [$birimler ? implode(' AND ', $birimler) : '', $param];
    }

    /**
     * Büyük tablo araması (SQL ön süzgeç + PHP suz() son süzgeç). $getir(ekKosul, ekParam, sinir): satırlar — çağıran
     * kendi WHERE'ine ekKosul'u (boşsa yok) VE ile ekler, sıralı ve LIMIT sinir ile döndürür. 1. geçiş: ön süzgeçli adaylar;
     * eşleşme yoksa 2. geçiş: ön süzgeçsiz son $sinir kayıt (yazım hatası yalnız böyle bulunur — LIKE onu kapsayamaz).
     * Sonuç tam listedir; sayfalama çağıranda (sayfala) yapılır, böylece toplam ve sayfa sayısı doğru kalır.
     * @return array{rows: list<mixed>, kesik: bool} kesik: aday sınırına ulaşıldı (en yeni $sinir aday tarandı)
     */
    public static function sqlSuz(string $q, string $ifade, callable $getir, callable $alanlar, int $sinir = 5000): array
    {
        [$kosul, $param] = self::sqlOnSuzgec($q, $ifade);
        $aday = $getir($kosul, $param, $sinir + 1);
        $kesik = count($aday) > $sinir;
        $rows = self::suz(array_slice($aday, 0, $sinir), $q, $alanlar);
        if ($rows === [] && $kosul !== '') {
            $aday = $getir('', [], $sinir + 1);
            $kesik = count($aday) > $sinir;
            $rows = self::suz(array_slice($aday, 0, $sinir), $q, $alanlar);
        }
        return ['rows' => $rows, 'kesik' => $kesik];
    }

    /**
     * Dizi sayfalama. Sayfa numarası 1..toplamSayfa aralığına çekilir.
     * @return array{rows: array, toplam: int, sayfa: int, toplamSayfa: int, boyut: int}
     */
    public static function sayfala(array $rows, Request $req, int $boyut): array
    {
        $toplam = count($rows);
        $toplamSayfa = max(1, (int) ceil($toplam / max(1, $boyut)));
        $sayfa = min(max(1, $req->int('sayfa', 1)), $toplamSayfa);
        return ['rows' => array_slice(array_values($rows), ($sayfa - 1) * $boyut, $boyut), 'toplam' => $toplam,
            'sayfa' => $sayfa, 'toplamSayfa' => $toplamSayfa, 'boyut' => $boyut];
    }

    /** Boş değerleri atarak sorgu dizgili adres üretir (admin_path alt yolu + süzgeçler). */
    public static function url(string $altYol, array $param): string
    {
        $p = array_filter($param, static fn ($v) => $v !== '' && $v !== null && $v !== 0 && $v !== '0' && $v !== false);
        return admin_path($altYol) . ($p ? '?' . http_build_query($p, '', '&', PHP_QUERY_RFC3986) : '');
    }

    /** Süzgeç etkin mi (sayfa hariç herhangi bir parametre dolu)? */
    public static function etkin(array $f): bool
    {
        foreach ($f as $k => $v) {
            if ($k !== 'sayfa' && $v !== '' && $v !== null && $v !== 0 && $v !== '0' && $v !== false) {
                return true;
            }
        }
        return false;
    }

    /**
     * Sonuç özeti satırı: "N kayıt (toplam M) · Sayfa x / y · Süzgeci temizle". aria-live ile JS güncellemesinde duyurulur.
     */
    public static function ozet(string $altYol, array $f, int $bulunan, int $hepsi, int $sayfa = 1, int $toplamSayfa = 1, string $birim = 'kayıt'): string
    {
        $etkin = self::etkin($f);
        $h = '<p class="liste-ozet" role="status" aria-live="polite" data-birim="' . e($birim) . '"><span>';
        $h .= $etkin ? e(number_format($bulunan, 0, ',', '.') . ' ' . $birim . ' bulundu (toplam ' . number_format($hepsi, 0, ',', '.') . ')')
            : e(number_format($hepsi, 0, ',', '.') . ' ' . $birim);
        if ($toplamSayfa > 1) {
            $h .= ' · Sayfa ' . $sayfa . ' / ' . $toplamSayfa;
        }
        $h .= '</span>';
        if ($etkin) {
            $h .= ' <a class="btn btn-ghost btn-sm" href="' . e(admin_path($altYol)) . '" data-liste-temizle>Süzgeci temizle</a>';
        }
        return $h . '</p>';
    }

    /** sqlSuz() aday sınırına ulaştığında gösterilen not (boş dize: sınır aşılmadı). */
    public static function kesikNotu(bool $kesik, int $sinir): string
    {
        return $kesik ? '<p class="alert alert-warning liste-kesik" role="status">Arama en yeni ' . e(number_format($sinir, 0, ',', '.'))
            . ' aday kayıtta yapıldı; daha eskileri için tarih aralığını daraltın.</p>' : '';
    }

    /** Boş sonuç iletisi (tablo satırı ya da paragraf). */
    public static function bos(string $altYol, array $f, int $kolon = 0): string
    {
        $metin = self::etkin($f)
            ? 'Süzgece uyan kayıt yok. <a href="' . e(admin_path($altYol)) . '" data-liste-temizle>Süzgeci temizleyin</a> ya da farklı bir arama deneyin.'
            : 'Kayıt yok.';
        return $kolon > 0 ? '<tr class="liste-bos"><td colspan="' . $kolon . '" class="muted">' . $metin . '</td></tr>'
            : '<p class="muted liste-bos">' . $metin . '</p>';
    }

    /** Sayfa gezintisi (süzgeç parametreleri korunur). Çok sayfada ilk/son ve çevresi gösterilir. */
    public static function sayfaNav(string $altYol, array $f, int $sayfa, int $toplamSayfa, string $etiket = 'Liste sayfaları'): string
    {
        if ($toplamSayfa <= 1) {
            return '';
        }
        $h = '<nav class="pager row-gap" aria-label="' . e($etiket) . '">';
        $onceki = 0;
        for ($p = 1; $p <= $toplamSayfa; $p++) {
            if ($p !== 1 && $p !== $toplamSayfa && abs($p - $sayfa) > 2) {
                continue;
            }
            if ($onceki && $p - $onceki > 1) {
                $h .= '<span class="muted">…</span>';
            }
            $onceki = $p;
            $h .= $p === $sayfa
                ? '<span class="btn btn-sm btn-primary" aria-current="page">' . $p . '</span>'
                : '<a class="btn btn-sm btn-ghost" href="' . e(self::url($altYol, array_merge($f, ['sayfa' => $p > 1 ? (string) $p : '']))) . '" aria-label="Sayfa ' . $p . '">' . $p . '</a>';
        }
        return $h . '</nav>';
    }

    /** Liste sayfasının betikleri (harici dosya; CSP script-src 'self') ve eş anlamlı sözlük veri bloğu. */
    public static function betikler(): string
    {
        return self::esAnlamBlogu() . '<script src="' . e(asset('js/textmatch.js')) . '" defer></script>'
            . '<script src="' . e(asset('js/admin-liste.js')) . '" defer></script>';
    }
}
