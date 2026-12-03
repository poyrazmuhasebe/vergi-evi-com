<?php
declare(strict_types=1);

namespace App\Core\Formul;

/**
 * Araç hesap tanımı: girdiler, tablolar, doğrulamalar, adlandırılmış adımlar (ara sonuçlar), çıktılar ve test vakaları.
 * JSON biçimi (docs/panel/formul-sistemi.md):
 *   {"bicim":1, "girdiler":[{"ad":"tutar","tur":"sayi","etiket":"…"}], "tablolar":{"ad":[[…]]},
 *    "dogrulamalar":[{"kosul":"tutar > 0","mesaj":"…"}], "adimlar":[{"ad":"x","formul":"…","aciklama":"…"}],
 *    "ciktilar":[{"ad":"brut","formul":"x / 100","etiket":"…"}], "testler":[{"ad":"…","girdi":{…},"param":{…},"beklenen":{…}|"hata":"…"}]}
 * derle() tanımı yapı, ad, kapsam ve sözdizimi açısından denetler; calistir() derlenmiş tanımı değerlendirir.
 * İstemci karşılığı assets/js/formul.js (Formul.derle / Formul.calistir) — aynı kurallar, aynı hata metinleri.
 */
final class Tanim
{
    public const BICIM = 1;
    public const MAKS_JSON = 100000;
    public const TURLER = ['sayi', 'metin', 'secim', 'tarih', 'liste'];
    /** Liste girdisi sütun türleri ve sınırları. */
    public const LISTE_TURLER = ['sayi', 'metin', 'tarih'];
    public const MAKS_LISTE = 5000;
    /** Test vakalarında süre bekçisi (s): yalnız yönetim/test yolunda; araç sayfası 0,5 s kullanır. */
    public const TEST_SURE = 5.0;
    /** Girdinin kaynağı (panelde rozet): form = kullanıcının girdiği; kod = araç kodunda hesaplanıp verilen; parametre = Yıllık Parametreler / dönemler. */
    public const KAYNAKLAR = ['form', 'kod', 'parametre'];
    private const ALAN_DESEN = '/^[A-Za-z0-9_\-\[\],]{1,60}$/D'; // virgülle birden çok alan (ör. giris,cikis)
    private const AYRILMIS = ['ve', 'veya', 'degil', 'dogru', 'yanlis', 'param', 'tablo'];
    private const AD_DESEN = '/^[A-Za-zÇĞİÖŞÜçğıöşüÂâÎîÛû][A-Za-z0-9_ÇĞİÖŞÜçğıöşüÂâÎîÛû]{0,39}$/uD';

    /** JSON metnini çözüp derler. */
    public static function derleJson(string $json, ?array $izinliParam = null): array
    {
        if (strlen($json) > self::MAKS_JSON) {
            throw new Hata('Tanım çok büyük (en çok 100 KB).');
        }
        $t = json_decode($json, true);
        if (!is_array($t)) {
            throw new Hata('Tanım geçerli JSON değil.');
        }
        return self::derle($t, $izinliParam);
    }

    /** Derleme hataları listesi (boşsa tanım geçerli). @return string[] */
    public static function hatalar(array $t, ?array $izinliParam = null): array
    {
        try {
            self::derle($t, $izinliParam);
            return [];
        } catch (Hata $e) {
            return explode("\n", $e->getMessage());
        }
    }

    private static function metinAlan(mixed $v, int $maks): ?string
    {
        if ($v === null) {
            return '';
        }
        return is_string($v) && mb_strlen($v) <= $maks ? $v : null;
    }

    /**
     * Tanımı denetler ve derler. Tüm hatalar satır satır tek Hata iletisinde toplanır.
     * @return array{kaynak: array, girdiler: array, tablolar: array, dogrulamalar: array, adimlar: array, ciktilar: array, parametreler: string[]}
     */
    public static function derle(array $t, ?array $izinliParam = null): array
    {
        // Tüm giriş yolları (JSON, alan kipi, kod) için boyut sınırı
        $boyut = strlen((string) json_encode($t, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR));
        if ($boyut > self::MAKS_JSON) {
            throw new Hata('Tanım çok büyük (en çok 100 KB).');
        }
        $izinli = $izinliParam === null ? null : array_flip($izinliParam);
        if ($t !== [] && array_is_list($t)) {
            throw new Hata('Tanım geçerli JSON değil.');
        }
        $h = [];
        $ekle = static function (string $m) use (&$h): void {
            if (count($h) < 50) {
                $h[] = $m;
            }
        };
        $bicim = $t['bicim'] ?? null;
        if (!((is_int($bicim) || is_float($bicim)) && $bicim == self::BICIM)) {
            $ekle('Tanım biçimi 1 olmalıdır ("bicim": 1).');
        }
        foreach (array_keys($t) as $k) {
            if (!in_array($k, ['bicim', 'girdiler', 'tablolar', 'islevler', 'dogrulamalar', 'adimlar', 'ciktilar', 'testler', 'aciklama'], true)) {
                $ekle("Bilinmeyen alan '" . $k . "'.");
            }
        }
        $liste = static function (string $k, int $en, int $cok) use ($t, $ekle): array {
            $v = $t[$k] ?? [];
            if (!is_array($v) || !array_is_list($v)) {
                $ekle("'" . $k . "' bir liste olmalıdır.");
                return [];
            }
            if (count($v) < $en || count($v) > $cok) {
                $ekle("'" . $k . "' " . $en . ' ile ' . $cok . ' arasında öğe içermelidir.');
                return array_slice($v, 0, $cok);
            }
            return $v;
        };
        $adGecerli = static fn (mixed $ad): bool => is_string($ad) && preg_match(self::AD_DESEN, $ad) === 1
            && !in_array(Ayristirici::katla($ad), self::AYRILMIS, true);
        $kapsam = [];
        $kaynak = ['bicim' => self::BICIM];
        if (isset($t['aciklama'])) {
            $kaynak['aciklama'] = self::metinAlan($t['aciklama'], 1000) ?? '';
        }

        // Girdiler
        $girdiler = [];
        foreach ($liste('girdiler', 1, 30) as $i => $g) {
            $no = 'Girdi ' . ($i + 1);
            if (!is_array($g) || !$adGecerli($g['ad'] ?? null)) {
                $ekle($no . ': Ad geçersiz (harfle başlamalı; harf, rakam ve _ içerebilir; ayrılmış sözcük olamaz).');
                continue;
            }
            $ad = $g['ad'];
            $tur = $g['tur'] ?? 'sayi';
            if (!in_array($tur, self::TURLER, true)) {
                $ekle($no . " ('" . $ad . "'): Tür sayi, metin, secim, tarih ya da liste olmalıdır.");
                continue;
            }
            if (isset($kapsam[$ad])) {
                $ekle($no . ": '" . $ad . "' adı birden çok kez kullanılmış.");
                continue;
            }
            $etiket = self::metinAlan($g['etiket'] ?? null, 100);
            $sec = $g['secenekler'] ?? [];
            if ($etiket === null || !is_array($sec) || !array_is_list($sec) || count($sec) > 20
                || array_filter($sec, static fn ($s): bool => !is_string($s) || mb_strlen($s) > 60) !== []) {
                $ekle($no . " ('" . $ad . "'): Etiket en çok 100 karakter; seçenekler en çok 20 kısa metin olmalıdır.");
                continue;
            }
            $gk = $g['kaynak'] ?? 'form';
            $gAcik = self::metinAlan($g['aciklama'] ?? null, 300);
            if (!in_array($gk, self::KAYNAKLAR, true) || $gAcik === null) {
                $ekle($no . " ('" . $ad . "'): Kaynak form, kod ya da parametre olmalıdır; açıklama en çok 300 karakter.");
                continue;
            }
            $sutunlar = null;
            if ($tur === 'liste') {
                $su = $g['sutunlar'] ?? null;
                $sutunlar = [];
                $sAd = [];
                $ok = is_array($su) && array_is_list($su) && count($su) >= 1 && count($su) <= 20;
                foreach ($ok ? $su : [] as $c) {
                    if (!is_array($c) || !$adGecerli($c['ad'] ?? null) || isset($sAd[$c['ad']]) || !in_array($c['tur'] ?? 'sayi', self::LISTE_TURLER, true)
                        || array_diff(array_keys($c), ['ad', 'tur']) !== []) {
                        $ok = false;
                        break;
                    }
                    $sAd[$c['ad']] = true;
                    $sutunlar[] = ['ad' => $c['ad'], 'tur' => $c['tur'] ?? 'sayi'];
                }
                if (!$ok) {
                    $ekle($no . " ('" . $ad . "'): Liste sütunları {\"ad\", \"tur\"} listesi olmalıdır (1–20 sütun; tür sayi, metin ya da tarih).");
                    continue;
                }
            }
            $kapsam[$ad] = true;
            $g2 = ['ad' => $ad, 'tur' => $tur];
            if ($etiket !== '') {
                $g2['etiket'] = $etiket;
            }
            if ($gk !== 'form') {
                $g2['kaynak'] = $gk;
            }
            if ($gAcik !== '') {
                $g2['aciklama'] = $gAcik;
            }
            if ($tur === 'secim') {
                $g2['secenekler'] = $sec;
            }
            if ($sutunlar !== null) {
                $g2['sutunlar'] = $sutunlar;
            }
            $girdiler[] = $g2;
        }
        $kaynak['girdiler'] = $girdiler;
        $girdiKapsam = $kapsam;

        // Tablolar
        $tablolar = [];
        $tv = $t['tablolar'] ?? [];
        if ($tv === [] || $tv === null) {
            $tv = [];
        } elseif (!is_array($tv) || array_is_list($tv) || count($tv) > 10) {
            $ekle("'tablolar' ad → tablo eşlemesi olmalıdır (en çok 10).");
            $tv = [];
        }
        foreach ($tv as $ad => $tab) {
            $ad = (string) $ad;
            $hz = Degerlendirici::tabloHazirla($tab);
            if (!$adGecerli($ad) || $hz === null) {
                $ekle("Tablo '" . $ad . "': Ad ya da içerik geçersiz (satır listesi; en çok 500 satır, 10 sütun; hücre sayı, metin ya da boş).");
                continue;
            }
            $tablolar[$ad] = $hz;
        }
        if ($tablolar !== []) {
            $kaynak['tablolar'] = $tv;
        }

        $parametreler = [];
        /** @param array<string, int> $islevMap çağrılabilir tanım işlevleri; $planAdlari: plan satırındaysa o planın adım adları */
        $formul = static function (mixed $metin, array $kapsam, string $baglam, array $islevMap = [], ?array $planAdlari = null)
            use ($ekle, $tablolar, $izinli, &$parametreler): ?array {
            if (!is_string($metin) || trim($metin) === '') {
                $ekle($baglam . ': Formül boş.');
                return null;
            }
            try {
                $ast = Ayristirici::ayristir($metin, $islevMap);
                foreach (Ayristirici::cagrilar($ast) as $c) {
                    if (!empty($c['u'])) {
                        continue;
                    }
                    if (($c['f'] === 'satir' || $c['f'] === 'onceki') && $planAdlari === null) {
                        throw new Hata('Konum ' . $c['p'] . ": '" . $c['ad'] . "' yalnız plan satırında kullanılabilir.");
                    }
                    if ($c['f'] === 'onceki' && !isset($planAdlari[$c['a'][0]['v']])) {
                        throw new Hata('Konum ' . $c['a'][0]['p'] . ": '" . $c['a'][0]['v'] . "' bu planın bir adımı değil.");
                    }
                    if ($c['f'] === 'ikili_ara' || $c['f'] === 'kok_bul') {
                        $j = Ayristirici::AD_ARGUMAN[$c['f']];
                        $ref = $c['a'][$j];
                        if (!isset($islevMap[$ref['v']])) {
                            throw new Hata('Konum ' . $ref['p'] . ": Bilinmeyen işlev '" . $ref['v'] . "'.");
                        }
                        $ver = count($c['a']) - $j;
                        if ($islevMap[$ref['v']] !== $ver) {
                            throw new Hata('Konum ' . $ref['p'] . ": '" . $ref['v'] . "' işlevi " . $islevMap[$ref['v']] . ' bağımsız değişken alır; burada '
                                . $ver . ' verilir (aranan değer + ' . ($ver - 1) . ' ek).');
                        }
                    }
                }
                foreach (Ayristirici::adlar($ast) as [$ad, $p]) {
                    if (str_starts_with($ad, 'param.')) {
                        $k = substr($ad, 6);
                        if (!preg_match('/^[a-z0-9_]{1,64}$/D', $k)) {
                            throw new Hata('Konum ' . $p . ": Geçersiz parametre adı '" . $ad . "'.");
                        }
                        if ($izinli !== null && !isset($izinli[$k])) {
                            throw new Hata('Konum ' . $p . ": Bilinmeyen parametre '" . $ad . "' (yalnız vergi/hesap parametreleri kullanılabilir).");
                        }
                        $parametreler[$k] = true;
                    } elseif (str_starts_with($ad, 'tablo.') ? !isset($tablolar[substr($ad, 6)])
                        : !isset($kapsam[$ad]) && !(str_contains($ad, '.') && isset($kapsam[strstr($ad, '.', true)]))) {
                        throw new Hata('Konum ' . $p . ": Tanımsız ad '" . $ad . "'.");
                    }
                }
                return $ast;
            } catch (Hata $e) {
                $ekle($baglam . ': ' . $e->getMessage());
                return null;
            }
        };

        // Adım listesi derleyicisi (ana adımlar, işlev adımları, plan satır adımları). Plan adımı: {"ad", "plan": {"satir", "dur"?, "adimlar"}}.
        $dongulu = false;
        $adimDerle = static function (mixed $liste, array &$kapsam, callable $et, callable $etNo, array $islevMap, bool $planIzin, ?array $planAdlari,
            ?array &$kaynakListe) use (&$adimDerle, $ekle, $adGecerli, $formul, &$dongulu): array {
            $out = [];
            $kaynakListe = [];
            foreach ($liste as $i => $a) {
                if (!is_array($a) || !$adGecerli($a['ad'] ?? null)) {
                    $ekle($etNo($i + 1) . ': Ad geçersiz (harfle başlamalı; harf, rakam ve _ içerebilir; ayrılmış sözcük olamaz).');
                    continue;
                }
                $ad = $a['ad'];
                $acik = self::metinAlan($a['aciklama'] ?? null, 200);
                if ($acik === null) {
                    $ekle($et($ad) . ': Açıklama en çok 200 karakter olmalıdır.');
                }
                if (isset($kapsam[$ad]) && $kapsam[$ad] !== 'golge') { // 'golge': işlev içinde gölgelenebilen girdi adı
                    $ekle($et($ad) . ': Bu ad zaten bir girdi ya da önceki adım için kullanılmış.');
                    continue;
                }
                if (array_key_exists('plan', $a)) {
                    $kapsam[$ad] = true;
                    $dongulu = true;
                    $pl = $a['plan'];
                    if (!$planIzin) {
                        $ekle($et($ad) . ': Plan satırının adımı yeniden plan olamaz (iç içe plan yok; bir işlev çağırın).');
                        continue;
                    }
                    if (isset($a['formul']) && (!is_string($a['formul']) || trim($a['formul']) !== '')) {
                        $ekle($et($ad) . ': Adım ya formül ya plan olmalıdır (ikisi birden olamaz).');
                        continue;
                    }
                    if (!is_array($pl) || ($pl !== [] && array_is_list($pl)) || array_diff(array_keys($pl), ['satir', 'dur', 'adimlar']) !== []
                        || !is_string($pl['satir'] ?? null) || (isset($pl['dur']) && !is_string($pl['dur'])) || !is_array($pl['adimlar'] ?? null)
                        || !array_is_list($pl['adimlar']) || count($pl['adimlar']) < 1 || count($pl['adimlar']) > 40) {
                        $ekle($et($ad) . ': Plan {"satir": "…", "dur": "…" (isteğe bağlı), "adimlar": [1–40 adım]} olmalıdır.');
                        continue;
                    }
                    $kapsamDis = $kapsam;
                    unset($kapsamDis[$ad]);
                    $satir = $formul($pl['satir'], $kapsamDis, $et($ad) . ', satır sayısı', $islevMap, null);
                    $adlar = [];
                    foreach ($pl['adimlar'] as $x) {
                        if (is_array($x) && is_string($x['ad'] ?? null)) {
                            $adlar[$x['ad']] = true;
                        }
                    }
                    $ic = $kapsamDis;
                    $kSatir = null;
                    $satirlar = $adimDerle($pl['adimlar'], $ic, static fn (string $x): string => $et($ad) . ", satır adımı '" . $x . "'",
                        static fn (int $n): string => $et($ad) . ', satır adımı ' . $n, $islevMap, false, $adlar, $kSatir);
                    $dur = null;
                    $durVar = isset($pl['dur']) && trim($pl['dur']) !== '';
                    if ($durVar) {
                        $dur = $formul($pl['dur'], $ic, $et($ad) . ', dur', $islevMap, $adlar);
                    }
                    if ($satir !== null && count($satirlar) === count($pl['adimlar']) && (!$durVar || $dur !== null)) {
                        $out[] = ['ad' => $ad, 'plan' => ['satir' => $satir, 'dur' => $dur, 'adimlar' => $satirlar]];
                    }
                    $kp = ['satir' => $pl['satir']] + ($durVar ? ['dur' => $pl['dur']] : []) + ['adimlar' => $kSatir];
                    $kaynakListe[] = ['ad' => $ad, 'plan' => $kp] + ($acik ? ['aciklama' => $acik] : []);
                    continue;
                }
                $ast = $formul($a['formul'] ?? null, $kapsam, $et($ad), $islevMap, $planAdlari);
                $kapsam[$ad] = true;
                if ($ast !== null) {
                    $out[] = ['ad' => $ad, 'ast' => $ast];
                }
                $k = ['ad' => $ad, 'formul' => (string) ($a['formul'] ?? '')];
                if ($acik) {
                    $k['aciklama'] = $acik;
                }
                $kaynakListe[] = $k;
            }
            return $out;
        };

        // İşlevler (alt hesaplar): girdiler + parametreleri + kendi adımları; yalnız ÖNCE tanımlı işlevleri çağırabilir (özyineleme yok)
        $islevler = [];
        $islevMap = [];
        $iv = $t['islevler'] ?? [];
        if (!is_array($iv) || !array_is_list($iv) || count($iv) > 10) {
            $ekle("'islevler' en çok 10 işlevden oluşan bir liste olmalıdır.");
            $iv = [];
        }
        $kIslev = [];
        foreach ($iv as $i => $f) {
            $no = 'İşlev ' . ($i + 1);
            if (!is_array($f) || !$adGecerli($f['ad'] ?? null) || isset(Ayristirici::ISLEVLER[Ayristirici::katla($f['ad'])])
                || isset($islevMap[$f['ad']]) || isset($girdiKapsam[$f['ad']])) {
                $ekle($no . ': Ad geçersiz (ad kuralları adımlarla aynı; yerleşik işlev, girdi ya da başka işlevle aynı olamaz).');
                continue;
            }
            $fad = $f['ad'];
            $par = $f['parametreler'] ?? [];
            $acik = self::metinAlan($f['aciklama'] ?? null, 300);
            $okPar = is_array($par) && array_is_list($par) && count($par) <= 10 && array_filter($par, static fn ($x): bool => !is_string($x)) === []
                && count(array_unique($par)) === count($par);
            foreach ($okPar ? $par : [] as $x) {
                if (!$adGecerli($x)) {
                    $okPar = false;
                }
            }
            $fa = $f['adimlar'] ?? [];
            if (!$okPar || $acik === null || !is_array($fa) || !array_is_list($fa) || count($fa) > 30
                || array_diff(array_keys($f), ['ad', 'parametreler', 'adimlar', 'sonuc', 'aciklama']) !== []
                || (isset($f['sonuc']) && !is_string($f['sonuc'])) || ($fa === [] && trim((string) ($f['sonuc'] ?? '')) === '')) {
                $ekle("İşlev '" . $fad . "': {\"ad\", \"parametreler\": [en çok 10 ad], \"adimlar\": [en çok 30], \"sonuc\" (isteğe bağlı), \"aciklama\"} olmalıdır.");
                $islevMap[$fad] = is_array($par) ? count($par) : 0;
                continue;
            }
            $fk = array_fill_keys(array_keys($girdiKapsam), 'golge'); // işlev parametresi ve adımı girdi adını gölgeleyebilir
            foreach ($par as $x) {
                $fk[$x] = true;
            }
            $kAd = null;
            $once = $islevMap;
            $fs = $adimDerle($fa, $fk, static fn (string $x): string => "İşlev '" . $fad . "', adım '" . $x . "'",
                static fn (int $n): string => "İşlev '" . $fad . "', adım " . $n, $once, true, null, $kAd);
            $sonuc = null;
            $sonucVar = isset($f['sonuc']) && trim($f['sonuc']) !== '';
            if ($sonucVar) {
                $sonuc = $formul($f['sonuc'], $fk, "İşlev '" . $fad . "', sonuç", $once, null);
            }
            $islevMap[$fad] = count($par);
            if (count($fs) === count($fa) && (!$sonucVar || $sonuc !== null)) {
                $islevler[$fad] = ['parametreler' => $par, 'adimlar' => $fs, 'sonuc' => $sonuc];
            }
            $kIslev[] = ['ad' => $fad, 'parametreler' => $par, 'adimlar' => $kAd] + ($sonucVar ? ['sonuc' => $f['sonuc']] : [])
                + ($acik !== '' ? ['aciklama' => $acik] : []);
        }
        if ($kIslev !== []) {
            $kaynak['islevler'] = $kIslev;
            $dongulu = true;
        }

        // Doğrulamalar (girdiler, parametreler ve tablolar; "sonra" verilmişse o adıma kadarki adımlar da — adımdan hemen sonra denetlenir)
        $dogrulamalar = [];
        $sonraBekleyen = [];
        $kaynak['dogrulamalar'] = [];
        foreach ($liste('dogrulamalar', 0, 30) as $i => $d) {
            $no = 'Doğrulama ' . ($i + 1);
            $mesaj = is_array($d) ? self::metinAlan($d['mesaj'] ?? null, 300) : null;
            if ($mesaj === null || trim($mesaj) === '') {
                $ekle($no . ': Hata mesajı boş ya da 300 karakterden uzun.');
                continue;
            }
            $alan = $d['alan'] ?? null;
            if ($alan !== null && (!is_string($alan) || preg_match(self::ALAN_DESEN, $alan) !== 1)) {
                $ekle($no . ': Alan adı geçersiz (harf, rakam, _ - [ ] ve virgül; en çok 60 karakter).');
                continue;
            }
            $sonra = $d['sonra'] ?? null;
            if ($sonra !== null && !is_string($sonra)) {
                $ekle($no . ": 'sonra' bir adım adı olmalıdır.");
                continue;
            }
            if ($sonra !== null) {
                $sonraBekleyen[] = [$i, $d, $mesaj, $alan, $sonra];
            } else {
                $ast = $formul($d['kosul'] ?? null, $girdiKapsam, $no, $islevMap);
                if ($ast !== null) {
                    $dogrulamalar[] = ['kosul' => $ast, 'mesaj' => $mesaj, 'alan' => $alan, 'no' => $i + 1, 'sonra' => null];
                }
            }
            $kaynak['dogrulamalar'][] = ['kosul' => (string) ($d['kosul'] ?? ''), 'mesaj' => $mesaj] + ($alan !== null ? ['alan' => $alan] : [])
                + ($sonra !== null ? ['sonra' => $sonra] : []);
        }

        // Adımlar (sırayla; her adım yalnız kendinden öncekileri görür)
        $kAdim = null;
        $adimSirasi = [];
        $kapsamlar = [];
        $ham = $liste('adimlar', 0, 60);
        $adimlar = $adimDerle($ham, $kapsam, static fn (string $x): string => "Adım '" . $x . "'", static fn (int $n): string => 'Adım ' . $n,
            $islevMap, true, null, $kAdim);
        $kaynak['adimlar'] = $kAdim;
        // "sonra" doğrulamaları: o adıma kadarki kapsamla
        $kapsamAdim = $girdiKapsam;
        foreach ($ham as $a) {
            if (is_array($a) && is_string($a['ad'] ?? null) && $adGecerli($a['ad']) && !isset($kapsamAdim[$a['ad']])) {
                $kapsamAdim[$a['ad']] = true;
                $kapsamlar[$a['ad']] = $kapsamAdim;
            }
        }
        foreach ($sonraBekleyen as [$i, $d, $mesaj, $alan, $sonra]) {
            $no = 'Doğrulama ' . ($i + 1);
            if (!isset($kapsamlar[$sonra])) {
                $ekle($no . ": 'sonra' adımı bulunamadı: '" . $sonra . "'.");
                continue;
            }
            $ast = $formul($d['kosul'] ?? null, $kapsamlar[$sonra], $no, $islevMap);
            if ($ast !== null) {
                $dogrulamalar[] = ['kosul' => $ast, 'mesaj' => $mesaj, 'alan' => $alan, 'no' => $i + 1, 'sonra' => $sonra];
            }
        }
        unset($adimSirasi);

        // Çıktılar (tüm girdi ve adımları görür; formül yoksa aynı adlı adım/girdi)
        $ciktilar = [];
        $kaynak['ciktilar'] = [];
        $ciktiAd = [];
        foreach ($liste('ciktilar', 1, 30) as $i => $c) {
            $no = 'Çıktı ' . ($i + 1);
            if (!is_array($c) || !$adGecerli($c['ad'] ?? null)) {
                $ekle($no . ': Ad geçersiz.');
                continue;
            }
            $ad = $c['ad'];
            if (isset($ciktiAd[$ad])) {
                $ekle("Çıktı '" . $ad . "': Ad birden çok kez kullanılmış.");
                continue;
            }
            $ciktiAd[$ad] = true;
            $etiket = self::metinAlan($c['etiket'] ?? null, 100);
            if ($etiket === null) {
                $ekle("Çıktı '" . $ad . "': Etiket en çok 100 karakter olmalıdır.");
            }
            $f = isset($c['formul']) && is_string($c['formul']) && trim($c['formul']) !== '' ? $c['formul'] : $ad;
            $ast = $formul($f, $kapsam, "Çıktı '" . $ad . "'", $islevMap);
            if ($ast !== null) {
                $ciktilar[] = ['ad' => $ad, 'ast' => $ast];
            }
            $k = ['ad' => $ad];
            if ($f !== $ad) {
                $k['formul'] = $f;
            }
            if ($etiket) {
                $k['etiket'] = $etiket;
            }
            $kaynak['ciktilar'][] = $k;
        }

        // Test vakaları (yalnız yapı; çalıştırma testler() ile)
        $kaynak['testler'] = [];
        foreach ($liste('testler', 0, 100) as $i => $v) {
            $no = 'Test ' . ($i + 1);
            if (!is_array($v) || self::metinAlan($v['ad'] ?? null, 100) === null || !is_array($v['girdi'] ?? null)
                || (isset($v['param']) && !is_array($v['param'])) || (isset($v['beklenen']) && !is_array($v['beklenen']))
                || (isset($v['hata']) && !is_string($v['hata'])) || (!isset($v['beklenen']) && !isset($v['hata']))
                || (isset($v['tolerans']) && (!is_int($v['tolerans']) && !is_float($v['tolerans']) || $v['tolerans'] < 0 || $v['tolerans'] > 1))
                || !self::skalerHarita($v['girdi'])) {
                $ekle($no . ': {"ad", "girdi": {…}, "beklenen": {…} ya da "hata": "…", isteğe bağlı "param", "tolerans" (0–1)} olmalıdır; girdiler sayı ya da en çok 200 karakterlik metin.');
                continue;
            }
            $kaynak['testler'][] = $v;
        }

        if ($h !== []) {
            throw new Hata(implode("\n", $h));
        }
        $p = array_keys($parametreler);
        sort($p);
        foreach ($girdiler as $g) {
            $dongulu = $dongulu || $g['tur'] === 'liste';
        }
        return ['kaynak' => $kaynak, 'girdiler' => $girdiler, 'tablolar' => $tablolar, 'islevler' => $islevler, 'dogrulamalar' => $dogrulamalar,
            'adimlar' => $adimlar, 'ciktilar' => $ciktilar, 'parametreler' => $p,
            'butce' => $dongulu ? Degerlendirici::MAKS_ISLEM_DONGU : Degerlendirici::MAKS_ISLEM];
    }

    /**
     * Derlenmiş tanımı çalıştırır. Doğrulama kuralı sağlanmazsa DogrulamaHatasi (kullanıcı hatası), formül kusurunda Hata.
     * @param array<string, mixed> $girdi
     * @param callable(string):mixed $param ham parametre okuyucu
     * @return array{ciktilar: array<string, mixed>, adimlar: array<string, mixed>, islem: int}
     */
    public static function calistir(array $derli, array $girdi, callable $param, float $sure = Degerlendirici::SURE_SINIRI): array
    {
        $degisken = [];
        $listeMaliyet = 0;
        foreach ($derli['girdiler'] as $g) {
            $ad = $g['ad'];
            if (!array_key_exists($ad, $girdi)) {
                throw new Hata("Girdi eksik: '" . $ad . "'.");
            }
            $v = $girdi[$ad];
            if ($g['tur'] === 'sayi') {
                if (!is_int($v) && !is_float($v)) {
                    throw new Hata("Girdi '" . $ad . "' sayı olmalıdır.");
                }
                if (!is_finite((float) $v) || abs((float) $v) > Ayristirici::SAYI_SINIRI) {
                    throw new SinirHatasi("Girdi '" . $ad . "' sayı olmalıdır."); // NaN/sonsuz/aşırı büyük girdi: sessiz yedek
                }
                $v = (float) $v;
                $v = $v == 0.0 ? 0.0 : $v;
            } elseif ($g['tur'] === 'liste') {
                $v = self::liste($ad, $v, $g['sutunlar']);
                $listeMaliyet += count($v->satirlar) * count($v->sutunlar); // ayrıştırma maliyeti işlem bütçesine
            } elseif (!is_string($v)) {
                throw new Hata("Girdi '" . $ad . "' metin olmalıdır.");
            }
            $degisken[$ad] = $v;
        }
        $ev = new Degerlendirici($degisken, $derli['tablolar'], $param);
        $ev->butce = $derli['butce'] ?? Degerlendirici::MAKS_ISLEM;
        $ev->sureSiniri = $sure;
        $ev->islem = $listeMaliyet;
        $ev->ortam($derli['islevler'] ?? [], $degisken);
        $dogrula = static function (array $d) use ($ev): void {
            try {
                $ok = $ev->deger($d['kosul']);
                if (!is_bool($ok)) {
                    throw new Hata('Koşul doğru/yanlış değer vermelidir.');
                }
            } catch (Hata $e) {
                throw self::sar($e, 'Doğrulama ' . $d['no'] . ': ');
            }
            if (!$ok) {
                throw new DogrulamaHatasi($d['mesaj'], $d['alan'] ?? null);
            }
        };
        $sonra = [];
        foreach ($derli['dogrulamalar'] as $i => $d) {
            $d['no'] ??= $i + 1;
            if (($d['sonra'] ?? null) === null) {
                $dogrula($d);
            } else {
                $sonra[$d['sonra']][] = $d;
            }
        }
        $adimlar = [];
        foreach ($derli['adimlar'] as $a) {
            try {
                $v = $ev->adim($a);
            } catch (Hata $e) {
                throw self::sar($e, "Adım '" . $a['ad'] . "': ");
            }
            $ev->degiskenler[$a['ad']] = $v;
            $adimlar[$a['ad']] = $v;
            foreach ($sonra[$a['ad']] ?? [] as $d) {
                $dogrula($d);
            }
        }
        $out = [];
        foreach ($derli['ciktilar'] as $c) {
            try {
                $out[$c['ad']] = $ev->deger($c['ast']);
            } catch (Hata $e) {
                throw self::sar($e, "Çıktı '" . $c['ad'] . "': ");
            }
        }
        return ['ciktilar' => $out, 'adimlar' => $adimlar, 'islem' => $ev->islem];
    }

    /** Hata iletisine bağlam ekler; sınır dışı (SinirHatasi) türü korunur. */
    private static function sar(Hata $e, string $on): Hata
    {
        return Degerlendirici::sar($e, $on);
    }

    /**
     * Liste girdisini plana çevirir: satır nesneleri listesi (≤ 5 000), her hücre sütun türünde ya da null.
     * @param array<int, array{ad:string, tur:string}> $sutunlar
     */
    private static function liste(string $ad, mixed $v, array $sutunlar): Plan
    {
        if (!is_array($v) || !array_is_list($v) || count($v) > self::MAKS_LISTE) {
            throw new Hata("Girdi '" . $ad . "' satır listesi olmalıdır (en çok " . self::MAKS_LISTE . ' satır).');
        }
        $rows = [];
        foreach ($v as $i => $r) {
            if (!is_array($r) || ($r !== [] && array_is_list($r))) {
                throw new Hata("Girdi '" . $ad . "', satır " . ($i + 1) . ': satır bir nesne olmalıdır.');
            }
            $row = [];
            foreach ($sutunlar as $c) {
                $x = $r[$c['ad']] ?? null;
                if ($x !== null) {
                    if ($c['tur'] === 'sayi') {
                        if (!is_int($x) && !is_float($x)) {
                            throw new Hata("Girdi '" . $ad . "', satır " . ($i + 1) . ", '" . $c['ad'] . "': sayı olmalıdır.");
                        }
                        if (!is_finite((float) $x) || abs((float) $x) > Ayristirici::SAYI_SINIRI) {
                            // NaN/sonsuz/10¹⁸'i aşan hücre: beklenen sınır durumu (skaler girdideki gibi) — sessiz yedek, günlüğe yazılmaz
                            throw new SinirHatasi("Girdi '" . $ad . "', satır " . ($i + 1) . ", '" . $c['ad'] . "': sayı olmalıdır.");
                        }
                        $x = (float) $x;
                        $x = $x == 0.0 ? 0.0 : $x;
                    } elseif (!is_string($x) || mb_strlen($x) > 200) {
                        throw new Hata("Girdi '" . $ad . "', satır " . ($i + 1) . ", '" . $c['ad'] . "': en çok 200 karakterlik metin olmalıdır.");
                    }
                }
                $row[$c['ad']] = $x;
            }
            $rows[] = $row;
        }
        return new Plan(array_column($sutunlar, 'ad'), $rows);
    }

    /** Test girdisi: en çok 30 anahtar, değerler sayı, ≤200 karakter metin ya da liste girdisi (satır nesneleri; hücre sayı/metin/null). */
    private static function skalerHarita(array $g): bool
    {
        if (count($g) > 30) {
            return false;
        }
        $skaler = static fn (mixed $v): bool => is_int($v) || is_float($v) || (is_string($v) && mb_strlen($v) <= 200);
        foreach ($g as $v) {
            if (is_array($v) && array_is_list($v) && count($v) <= self::MAKS_LISTE) {
                foreach ($v as $r) {
                    if (!is_array($r) || ($r !== [] && array_is_list($r)) || count($r) > 20
                        || array_filter($r, static fn ($x): bool => $x !== null && !$skaler($x)) !== []) {
                        return false;
                    }
                }
                continue;
            }
            if (!$skaler($v)) {
                return false;
            }
        }
        return true;
    }

    /** JSON'dan gelen girdiyi dil değerine çevirir (tam sayılar → float). */
    private static function girdiHazirla(array $g): array
    {
        return array_map(static fn ($v) => is_int($v) ? (float) $v : $v, $g);
    }

    /** İki değer eşit mi (sayılarda tolerans)? */
    public static function esit(mixed $gelen, mixed $beklenen, float $tol = 0.0): bool
    {
        if (is_int($beklenen)) {
            $beklenen = (float) $beklenen;
        }
        if (is_float($gelen) && is_float($beklenen)) {
            return $tol > 0 ? abs($gelen - $beklenen) <= $tol : $gelen === $beklenen;
        }
        // Plan / kayıt: beklenen satır nesneleri listesi / alan nesnesi (hücreler aynı kuralla)
        if ($gelen instanceof Plan || $gelen instanceof Kayit) {
            $sat = $gelen instanceof Plan ? $gelen->satirlar : [$gelen->alanlar];
            // Plan beklenen değeri satır listesi ya da JSON biçimi {"sutunlar": […], "satirlar": […]}
            if ($gelen instanceof Plan && is_array($beklenen) && array_key_exists('satirlar', $beklenen)) {
                if (isset($beklenen['sutunlar']) && $beklenen['sutunlar'] !== $gelen->sutunlar) {
                    return false;
                }
                $beklenen = $beklenen['satirlar'];
            }
            $bek = $gelen instanceof Plan ? $beklenen : [$beklenen];
            if (!is_array($bek) || !array_is_list($bek) || count($bek) !== count($sat)) {
                return false;
            }
            foreach ($sat as $i => $r) {
                if (!is_array($bek[$i]) || array_diff(array_keys($bek[$i]), array_keys($r)) !== []) {
                    return false;
                }
                foreach ($bek[$i] as $k => $b) {
                    if (!self::esit($r[$k], $b, $tol)) {
                        return false;
                    }
                }
            }
            return true;
        }
        return $gelen === $beklenen;
    }

    /**
     * Tanımdaki test vakalarını çalıştırır.
     * @param callable(string):mixed $param temel parametre okuyucu (vakanın "param" alanı bunun önüne geçer)
     * @param bool $hataYalnizVarlik true: "hata" beklenen vakada mesajın birebir aynısı değil, bir doğrulama hatası oluşması yeter
     *             (koddaki taban testleri; yönetici mesaj metnini panelden değiştirebilsin). Sayısal sonuçlar her durumda birebir.
     * @return array<int, array{ad:string, gecti:bool, mesaj:string, ciktilar:?array}>
     */
    public static function testler(array $derli, callable $param, bool $hataYalnizVarlik = false): array
    {
        $out = [];
        foreach ($derli['kaynak']['testler'] ?? [] as $v) {
            $ust = $v['param'] ?? [];
            $pr = static fn (string $k): mixed => array_key_exists($k, $ust) ? $ust[$k] : $param($k);
            $r = ['ad' => (string) ($v['ad'] ?? ''), 'gecti' => false, 'mesaj' => '', 'ciktilar' => null];
            try {
                // Test vakaları (panel kayıt/yayın kapısı, test koşusu) yük altında rastgele kalmasın: süre bekçisi gevşek (işlem bütçesi aynı)
                $c = self::calistir($derli, self::girdiHazirla($v['girdi']), $pr, self::TEST_SURE)['ciktilar'];
                $r['ciktilar'] = $c;
                if (isset($v['hata'])) {
                    $r['mesaj'] = 'Hata bekleniyordu: ' . $v['hata'];
                } else {
                    $fark = [];
                    foreach ($v['beklenen'] as $k => $b) {
                        if (!array_key_exists($k, $c)) {
                            $fark[] = "'" . $k . "' çıktısı yok";
                        } elseif (!self::esit($c[$k], $b, (float) ($v['tolerans'] ?? 0))) {
                            $fark[] = "'" . $k . "': beklenen " . self::goster($b) . ', gelen ' . self::goster($c[$k]);
                        }
                    }
                    $r['gecti'] = $fark === [];
                    $r['mesaj'] = implode('; ', $fark);
                }
            } catch (DogrulamaHatasi $e) {
                // $hataYalnizVarlik (taban testleri): doğrulama hatası beklenen vakada mesaj metni değil, hatanın oluşması karşılaştırılır
                $r['gecti'] = isset($v['hata']) && ($hataYalnizVarlik || $v['hata'] === $e->getMessage());
                $r['mesaj'] = $r['gecti'] ? '' : 'Doğrulama hatası: ' . $e->getMessage();
            } catch (Hata $e) {
                $r['mesaj'] = 'Formül hatası: ' . $e->getMessage();
            }
            $out[] = $r;
        }
        return $out;
    }

    /** Değeri kısa gösterir (yönetim ekranı ve test mesajları). */
    public static function goster(mixed $v): string
    {
        return match (true) {
            is_float($v), is_int($v) => str_replace('.', ',', preg_replace('/\.0$/', '', (string) json_encode((float) $v)) ?? ''),
            is_bool($v) => $v ? 'doğru' : 'yanlış',
            is_string($v) => '"' . $v . '"',
            is_array($v) => 'tablo (' . count($v) . ' satır)',
            $v instanceof Plan => 'plan (' . count($v->satirlar) . ' satır)',
            $v instanceof Kayit => 'kayıt (' . count($v->alanlar) . ' alan)',
            default => 'boş',
        };
    }
}
