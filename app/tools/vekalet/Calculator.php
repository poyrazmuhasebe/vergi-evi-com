<?php
declare(strict_types=1);

namespace App\Tools\Vekalet;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Formul\Plan;
use App\Core\Num;
use App\Core\Tax;

/**
 * Avukatlık Asgari Ücret Tarifesi (AAÜT) ile vekâlet ücreti — ortak motor (icra masrafı aracı da kullanır).
 *
 * Tarife seçimi (AAÜT md. 21/1): hükmün verildiği / hukuki yardımın tamamlandığı tarihte yürürlükteki tarife; tarifeler takvim yılına
 * değil RG yayım tarihine göre değişir (AAÜT-2026: RG 04.11.2025/33067; AAÜT-2027: RG 03.11.2026/33419). Tarifeler
 * vekalet_aaut_tarifeleri JSON parametresindedir (yürürlük tarihli liste; yeni tarife panelden satır eklenerek girilir).
 *
 * - Nispi ücret (Üçüncü Kısım): dilim genişlikli artan oranlı (her dilim kendi oranıyla), sonuç kuruşa yuvarlanır.
 * - Dava (md. 13): ücret = min(max(nispi, mahkemenin maktu ücreti), kabul/red miktarı); davacı için kabul edilen, davalı için
 *   reddedilen kısım. Maddi tazminatta davalı ücreti davacınınkini geçemez (13/3), tamamı reddedilirse maktu (13/4).
 * - Kira tespiti / tahliye / nafaka (md. 9/1): yıllık tutar (kira farkı × 12, kira × 12, nafaka × 12) üzerinden nispi ücret, mahkemenin
 *   maktu ücretinden az olamaz; md. 13/2'deki "hükmedilen miktarı geçemez" tavanı bu özel hükümde yoktur.
 * - İkinci Kısım Birinci Bölümdeki işler ve konusu para olmayan işler: maktu ücret.
 * - Erken sona erme (md. 6, 7/1, 15/1): ücretin yarısı. Mahkeme üç katına kadar takdir edebilir (md. 3/1, bilgi).
 * - İcra (md. 11): takip miktarı eşiğe kadar maktu icra ücreti (2026'da asıl alacağı, 2027'de takipte kesinleşen miktarı
 *   geçemez), eşiğin üstünde nispi; tahliye takibinde maktu (11/5); ödeme süresinde ödemede dörtte üçü (11/4).
 *
 * Formül sistemi: yayında bir sürüm varsa hesap ve doğrulama onunla (ilk tanım app/tools/vekalet/formul.json; tarife kodda tarihe göre
 * seçilip girdi olarak verilir), yoksa ya da formül hata verirse aşağıdaki kod (yedek). JS: assets/js/tools/vekalet.js.
 */
final class Calculator
{
    public const ANAHTAR = 'vekalet_aaut_tarifeleri';
    public const ANAHTAR_KAT = 'vekalet_katsayilar';
    public const VARSAYILAN_KAT = ['erken' => 0.5, 'odeme_suresi' => 0.75, 'ust_kat' => 3.0];

    public const TURLER = ['dava' => 'Dava (konusu para)', 'kira' => 'Kira, tahliye, nafaka davası', 'icra' => 'İcra takibi', 'maktu' => 'Konusu para olmayan iş'];
    public const KIRA_TURLERI = ['tahliye' => 'Tahliye davası (aylık kira)', 'tespit' => 'Kira tespiti (yeni ve eski kira)', 'nafaka' => 'Nafaka davası (aylık nafaka)'];

    /** İkinci Kısım İkinci Bölüm (konusu para olmayan işler; konusu para olan davada taban). */
    public const IKINCI_BOLUM = [
        'asliye' => 'Asliye mahkemeleri (asliye hukuk, ticaret, iş, aile, kadastro)', 'sulh_hukuk' => 'Sulh hukuk mahkemeleri', 'tuketici' => 'Tüketici mahkemeleri',
        'fsh' => 'Fikri ve sınai haklar mahkemeleri', 'icra_mahkemesi_is' => 'İcra mahkemesinde takip edilen işler',
        'icra_mahkemesi_dava' => 'İcra mahkemesinde dava ve duruşmalı işler', 'idare_vergi_durusmasiz' => 'İdare ve vergi mahkemeleri (duruşmasız)',
        'idare_vergi_durusmali' => 'İdare ve vergi mahkemeleri (duruşmalı)', 'bam_bim_ilk_derece' => 'Bölge adliye / bölge idare ilk derece davaları',
        'istinaf_tek_durusma' => 'İstinaf: bir duruşmalı işler', 'istinaf_cok_durusma' => 'İstinaf: birden çok duruşma veya keşifli işler',
        'yargitay_ilk_derece' => 'Yargıtay ilk derece davaları', 'danistay_ilk_derece_durusmasiz' => 'Danıştay ilk derece (duruşmasız)',
        'danistay_ilk_derece_durusmali' => 'Danıştay ilk derece (duruşmalı)', 'temyiz_durusma' => 'Yargıtay, Danıştay, Sayıştay temyiz duruşması',
        'sayistay_durusmasiz' => 'Sayıştay hesap yargılaması (duruşmasız)', 'sayistay_durusmali' => 'Sayıştay hesap yargılaması (duruşmalı)',
        'uyusmazlik' => 'Uyuşmazlık Mahkemesi', 'icra_dairesi' => 'İcra dairelerindeki takipler', 'tahliye_takibi' => 'Tahliyeye ilişkin icra takipleri',
        'icra_ceza' => 'İcra mahkemesinde ceza işleri', 'cocuk_teslimi' => 'Çocuk teslimi ve kişisel ilişki işleri', 'ceza_sorusturma' => 'Ceza soruşturma evresi',
        'sulh_ceza_infaz' => 'Sulh ceza ve infaz hâkimlikleri', 'agir_ceza' => 'Ağır ceza mahkemeleri', 'cocuk' => 'Çocuk mahkemeleri',
        'cocuk_agir_ceza' => 'Çocuk ağır ceza mahkemeleri', 'askeri_disiplin' => 'Askerî disiplin kurulları', 'aym_yuce_divan' => 'Anayasa Mahkemesi: Yüce Divan',
        'aym_bireysel_durusmasiz' => 'Anayasa Mahkemesi bireysel başvuru (duruşmasız)', 'aym_bireysel_durusmali' => 'Anayasa Mahkemesi bireysel başvuru (duruşmalı)',
        'aym_diger' => 'Anayasa Mahkemesi: diğer dava ve işler',
    ];
    /** İkinci Kısım Birinci Bölüm (konusu para olsa bile maktu). */
    public const BIRINCI_BOLUM = [
        'ihtiyati_durusmasiz' => 'İhtiyati haciz / tedbir, delil tespiti (duruşmasız)', 'ihtiyati_durusmali' => 'İhtiyati haciz / tedbir, delil tespiti (duruşmalı)',
        'ortakligin_giderilmesi' => 'Ortaklığın giderilmesi ve taksim davaları', 'ortaklik_satis_memurlugu' => 'Ortaklığın giderilmesi: satış memurluğu işleri',
        'vergi_mah_durusmasiz' => 'Vergi mahkemesi dava ve işleri (duruşmasız)', 'vergi_mah_durusmali' => 'Vergi mahkemesi dava ve işleri (duruşmalı)',
        'tuketici_kredi_uyarlama' => 'Tüketici mahkemesi: kredi taksiti / faiz uyarlaması',
    ];

    public const ALANLAR = [1 => 'tur', 2 => 'mahkeme', 3 => 'kabul', 4 => 'red', 5 => 'kira_tur', 6 => 'aylik', 7 => 'eski_kira', 8 => 'takip', 9 => 'kesinlesen', 10 => 'tarih'];
    public const CIKTILAR = ['esas', 'nispi', 'nispi_red', 'ucret', 'davali_ucret', 'ust_sinir', 'uygulanan'];
    public const EN_ESKI_HATA = 'Bu tarihten önceki tarifeler araçta yok (en eski tarife 04.11.2025 tarihinde yürürlüğe girdi).';
    public const TARIH_HATA = 'Karar tarihini GG.AA.YYYY biçiminde girin.';

    /** Kod varsayılanı: app/tools/vekalet/tarifeler.json (meta.php settings değeri de bu dosyadır). */
    public static function varsayilanJson(): string
    {
        return trim((string) file_get_contents(__DIR__ . '/tarifeler.json'));
    }

    /**
     * Yürürlük tarihli tarife listesi (artan). Bozuk satırlar atlanır; geçerli satır kalmazsa kod varsayılanı.
     * @return list<array{yururluk: string, rg: string, nispi: list<array{0: ?float, 1: float}>, icra_esik: float, icra_sinir: string, maktu: array<string, float>}>
     */
    public static function tarifeler(?string $json = null): array
    {
        $json ??= Tax::get(self::ANAHTAR, '');
        $oku = static function (string $j): array {
            $t = json_decode($j, true);
            $out = [];
            foreach (is_array($t) && array_is_list($t) ? $t : [] as $r) {
                if (!is_array($r) || !is_string($r['yururluk'] ?? null) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $r['yururluk'])
                    || !is_array($r['nispi'] ?? null) || !is_array($r['maktu'] ?? null) || !is_numeric($r['icra_esik'] ?? null)) {
                    continue;
                }
                $nispi = [];
                $ok = $r['nispi'] !== [] && array_is_list($r['nispi']) && count($r['nispi']) <= 30;
                foreach ($ok ? $r['nispi'] : [] as $i => $d) {
                    $son = $i === count($r['nispi']) - 1;
                    if (!is_array($d) || count($d) !== 2 || !is_numeric($d[1]) || (float) $d[1] < 0 || (float) $d[1] > 100
                        || ($son ? $d[0] !== null : (!is_numeric($d[0]) || (float) $d[0] <= 0))) {
                        $ok = false;
                        break;
                    }
                    $nispi[] = [$d[0] === null ? null : (float) $d[0], (float) $d[1]];
                }
                $maktu = [];
                foreach (self::IKINCI_BOLUM + self::BIRINCI_BOLUM as $k => $_) {
                    $v = $r['maktu'][$k] ?? null;
                    if (!is_numeric($v) || (float) $v <= 0 || (float) $v > 1e9) {
                        $ok = false;
                        break;
                    }
                    $maktu[$k] = (float) $v;
                }
                if ($ok && (float) $r['icra_esik'] > 0) {
                    $out[] = ['yururluk' => $r['yururluk'], 'rg' => is_string($r['rg'] ?? null) ? $r['rg'] : '', 'nispi' => $nispi,
                        'icra_esik' => (float) $r['icra_esik'], 'icra_sinir' => ($r['icra_sinir'] ?? '') === 'asil_alacak' ? 'asil_alacak' : 'kesinlesen', 'maktu' => $maktu];
                }
            }
            usort($out, static fn (array $a, array $b): int => strcmp($a['yururluk'], $b['yururluk']));
            return $out;
        };
        $t = $oku($json);
        return $t !== [] ? $t : $oku(self::varsayilanJson());
    }

    /** @return array{erken: float, odeme_suresi: float, ust_kat: float} */
    public static function katsayilar(?string $json = null): array
    {
        $t = json_decode($json ?? Tax::get(self::ANAHTAR_KAT, ''), true);
        $out = self::VARSAYILAN_KAT;
        foreach (self::VARSAYILAN_KAT as $k => $v) {
            if (is_array($t) && isset($t[$k]) && is_numeric($t[$k]) && (float) $t[$k] > 0 && (float) $t[$k] <= 10) {
                $out[$k] = (float) $t[$k];
            }
        }
        return $out;
    }

    /** Tarihte yürürlükteki tarife (md. 21/1); tarihten önce tarife yoksa null. */
    public static function tarifeAt(array $tarifeler, string $tarih): ?array
    {
        $sec = null;
        foreach ($tarifeler as $t) {
            if ($t['yururluk'] <= $tarih) {
                $sec = $t;
            }
        }
        return $sec;
    }

    /** Sayı girdisi ortak biçimi: boş → −1, sayı değil / sonsuz / çok büyük → −2. */
    public static function sn(?float $x): float
    {
        if ($x === null) {
            return -1.0;
        }
        return is_finite($x) && abs($x) <= 1e15 ? $x : -2.0;
    }

    /**
     * Formül / kod ortak girdisi.
     * @param array<string, mixed> $g tur, mahkeme, kira_tur (metin); kabul, red, aylik, eski_kira, takip, kesinlesen (?float); odeme, tahliye, erken, maddi (bool)
     */
    public static function formulGirdisi(array $g, array $tarife, array $kat): array
    {
        $s = static fn (string $k): string => is_string($g[$k] ?? null) ? $g[$k] : '';
        $n = static fn (string $k): float => self::sn(isset($g[$k]) && (is_float($g[$k]) || is_int($g[$k])) ? (float) $g[$k] : null);
        $b = static fn (string $k): float => !empty($g[$k]) ? 1.0 : 0.0;
        $mahkeme = $s('mahkeme');
        return [
            'tur' => $s('tur'), 'kira_tur' => $s('kira_tur'),
            'kabul' => $n('kabul'), 'red' => $n('red'), 'aylik' => $n('aylik'), 'eski_kira' => $n('eski_kira'), 'takip' => $n('takip'), 'kesinlesen' => $n('kesinlesen'),
            'odeme' => $b('odeme'), 'tahliye_takibi' => $b('tahliye'), 'erken' => $b('erken'), 'maddi' => $b('maddi'),
            'maktu' => $tarife['maktu'][$mahkeme] ?? 0.0, 'sadece_maktu' => isset(self::BIRINCI_BOLUM[$mahkeme]) ? 1.0 : 0.0,
            'icra_maktu' => $tarife['maktu']['icra_dairesi'], 'tahliye_maktu' => $tarife['maktu']['tahliye_takibi'], 'icra_esik' => $tarife['icra_esik'],
            'erken_kat' => $kat['erken'], 'odeme_kat' => $kat['odeme_suresi'], 'ust_kat' => $kat['ust_kat'],
            'dilimler' => array_map(static fn (array $d): array => ['genislik' => $d[0], 'oran' => $d[1]], $tarife['nispi']),
        ];
    }

    /**
     * @return array{esas: float, nispi: float, nispi_red: float, ucret: float, davali_ucret: float, ust_sinir: float, uygulanan: float, dilimler: list<array{alt: float, ust: ?float, oran: float, tutar: float, ucret: float}>}
     * @throws \InvalidArgumentException (kod: ALANLAR)
     */
    public static function hesapla(array $g, array $tarife, array $kat): array
    {
        $x = self::formulGirdisi($g, $tarife, $kat);
        return self::formul($x) ?? self::kod($x);
    }

    private static function formul(array $x): ?array
    {
        try {
            $c = Arac::calistir('vekalet', $x);
        } catch (DogrulamaHatasi $e) {
            $kod = $e->alan !== null ? array_search($e->alan, self::ALANLAR, true) : false;
            throw new \InvalidArgumentException($e->getMessage(), $kod !== false ? (int) $kod : 1, $e);
        }
        if ($c === null) {
            return null;
        }
        $out = [];
        foreach (self::CIKTILAR as $k) {
            if (!isset($c[$k]) || !is_float($c[$k])) {
                return null;
            }
            $out[$k] = $c[$k];
        }
        if (!($c['dilim_dokumu'] ?? null) instanceof Plan) {
            return null;
        }
        $out['dilimler'] = array_map(static fn (array $r): array => ['alt' => $r['alt'], 'ust' => $r['ust'], 'oran' => $r['oran'], 'tutar' => $r['tutar'],
            'ucret' => $r['dilim_ucreti']], $c['dilim_dokumu']->satirlar);
        return $out;
    }

    /** Dilim genişlikli artan oranlı nispi ücret (kuruşsuz toplam) ve döküm. @return array{0: float, 1: list<array>} */
    private static function nispi(float $tutar, array $dilimler): array
    {
        $alt = 0.0;
        $toplam = 0.0;
        $dokum = [];
        foreach ($dilimler as $d) {
            $gen = $d['genislik'];
            $ust = $gen === null ? null : $alt + $gen;
            $parca = max(0.0, ($ust === null ? $tutar : min($tutar, $ust)) - $alt);
            $ucret = $parca * $d['oran'] / 100;
            $toplam += $ucret;
            $dokum[] = ['alt' => $alt, 'ust' => $ust, 'oran' => $d['oran'], 'tutar' => $parca, 'ucret' => $ucret];
            if ($ust === null || $tutar <= $ust) {
                break;
            }
            $alt = $ust;
        }
        return [$toplam, $dokum];
    }

    /** Koddaki (yedek) hesap — formul.json ile aynı sıra ve aynı mesajlar. */
    public static function kod(array $x): array
    {
        $tur = $x['tur'];
        if (!isset(self::TURLER[$tur])) {
            throw new \InvalidArgumentException('Hesap türünü seçin.', 1);
        }
        if ($tur !== 'icra' && !($x['maktu'] > 0)) {
            throw new \InvalidArgumentException('Mahkemeyi veya işi seçin.', 2);
        }
        if ($tur === 'dava') {
            if (!($x['kabul'] >= 0 && $x['kabul'] <= 1e12)) {
                throw new \InvalidArgumentException('Kabul edilen tutar 0 ile 1 trilyon TL arasında olmalı.', 3);
            }
            if (!($x['red'] >= 0 && $x['red'] <= 1e12)) {
                throw new \InvalidArgumentException('Reddedilen tutar 0 ile 1 trilyon TL arasında olmalı.', 4);
            }
            if (!($x['kabul'] + $x['red'] > 0 || $x['sadece_maktu'] === 1.0)) {
                throw new \InvalidArgumentException('Kabul edilen ya da reddedilen tutarı girin.', 3);
            }
        }
        if ($tur === 'kira') {
            if (!isset(self::KIRA_TURLERI[$x['kira_tur']])) {
                throw new \InvalidArgumentException('Kira veya nafaka davasının türünü seçin.', 5);
            }
            if (!($x['aylik'] > 0 && $x['aylik'] <= 1e10)) {
                throw new \InvalidArgumentException('Aylık kira veya nafaka tutarını girin (0\'dan büyük).', 6);
            }
            if ($x['kira_tur'] === 'tespit' && !($x['eski_kira'] >= 0 && $x['eski_kira'] < $x['aylik'])) {
                throw new \InvalidArgumentException('Tespit edilen kira, eski kiradan büyük olmalı.', 7);
            }
        }
        if ($tur === 'icra' && $x['tahliye_takibi'] !== 1.0) {
            if (!($x['takip'] > 0 && $x['takip'] <= 1e12)) {
                throw new \InvalidArgumentException('Takip tutarını girin (0\'dan büyük).', 8);
            }
            if (!($x['kesinlesen'] === -1.0 || ($x['kesinlesen'] > 0 && $x['kesinlesen'] <= $x['takip']))) {
                throw new \InvalidArgumentException('Kesinleşen miktar 0\'dan büyük ve takip tutarından fazla olmamalı.', 9);
            }
        }
        $kiraTutari = $tur === 'kira' ? ($x['kira_tur'] === 'tespit' ? ($x['aylik'] - $x['eski_kira']) * 12 : $x['aylik'] * 12) : 0.0;
        $esas = match ($tur) { 'dava' => $x['kabul'], 'kira' => $kiraTutari, 'icra' => $x['tahliye_takibi'] === 1.0 ? 0.0 : $x['takip'], default => 0.0 };
        [$ham, $dokum] = self::nispi($esas, $x['dilimler']);
        $nispi = Num::round2($ham);
        $red = $tur === 'dava' ? $x['red'] : 0.0;
        $nispiRed = Num::round2(self::nispi($red, $x['dilimler'])[0]);
        $maktu = $x['maktu'];
        $sadece = $x['sadece_maktu'] === 1.0 || $tur === 'maktu';
        $sinir = $x['kesinlesen'] < 0 ? $x['takip'] : $x['kesinlesen'];
        $davaci = match (true) {
            $tur === 'icra' => $x['tahliye_takibi'] === 1.0 ? $x['tahliye_maktu'] : ($x['takip'] <= $x['icra_esik'] ? min($x['icra_maktu'], $sinir) : $nispi),
            $sadece => $maktu,
            $tur === 'kira' => max($nispi, $maktu), // md. 9/1: maktu ücretten az olamaz; 13/2 tavanı yok
            $esas > 0 => min(max($nispi, $maktu), $esas),
            default => 0.0,
        };
        $davaliHam = $tur === 'dava' && !$sadece && $red > 0
            ? ($x['maddi'] === 1.0 && $x['kabul'] === 0.0 ? min($maktu, $red) : min(max($nispiRed, $maktu), $red)) : 0.0;
        $davali = $x['maddi'] === 1.0 && $x['kabul'] > 0 ? min($davaliHam, $davaci) : $davaliHam;
        $carpan = $tur === 'icra' ? ($x['odeme'] === 1.0 ? $x['odeme_kat'] : 1.0) : ($x['erken'] === 1.0 ? $x['erken_kat'] : 1.0);
        $ucret = Num::round2($davaci * $carpan);
        $davaliUcret = Num::round2($davali * $carpan);
        $uygulanan = match (true) {
            $tur === 'icra' => $x['tahliye_takibi'] === 1.0 ? 4.0 : ($x['takip'] <= $x['icra_esik'] ? ($x['icra_maktu'] <= $sinir ? 4.0 : 3.0) : 1.0),
            $sadece => 4.0,
            $nispi >= $maktu => 1.0,
            $tur === 'kira' || $maktu <= $esas => 2.0,
            default => 3.0,
        };
        return [
            'esas' => $esas, 'nispi' => $nispi, 'nispi_red' => $nispiRed, 'ucret' => $ucret, 'davali_ucret' => $davaliUcret,
            'ust_sinir' => $tur === 'icra' ? 0.0 : Num::round2($ucret * $x['ust_kat']), 'uygulanan' => $uygulanan, 'dilimler' => $dokum,
        ];
    }

    /**
     * Form (JS kapalı POST / paylaşılan GET).
     * @return array{in: array<string,string>, sonuc: ?array, hata: ?string, hataAlan: string[], dolu: bool, tarife: ?array}
     */
    public static function sorgu(array $q, array $tarifeler, array $kat, string $bugun): array
    {
        $s = static fn (string $k): string => is_string($q[$k] ?? null) ? trim($q[$k]) : '';
        $in = ['tur' => $s('tur') === '' ? 'dava' : $s('tur'), 'mahkeme' => $s('mahkeme') === '' ? 'asliye' : $s('mahkeme'),
            'kira_tur' => $s('kira_tur') === '' ? 'tahliye' : $s('kira_tur'), 'tarih' => $s('tarih')];
        foreach (['kabul', 'red', 'aylik', 'eski_kira', 'takip', 'kesinlesen'] as $k) {
            $in[$k] = $s($k);
        }
        foreach (['odeme', 'tahliye', 'erken', 'maddi'] as $k) {
            $in[$k] = $s($k) === '1' ? '1' : '';
        }
        $tarih = $in['tarih'] === '' ? $bugun : $in['tarih'];
        $tarife = preg_match('/^\d{4}-\d{2}-\d{2}$/D', $tarih) ? self::tarifeAt($tarifeler, $tarih) : null;
        $dolu = $s('tur') !== '' || $in['kabul'] !== '' || $in['takip'] !== '' || $in['aylik'] !== '';
        $bos = ['in' => $in, 'sonuc' => null, 'hata' => null, 'hataAlan' => [], 'dolu' => $dolu, 'tarife' => $tarife ?? self::tarifeAt($tarifeler, $bugun)];
        if (!$dolu) {
            return $bos;
        }
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $tarih);
        if (!$d || $d->format('Y-m-d') !== $tarih) {
            return ['hata' => self::TARIH_HATA, 'hataAlan' => ['tarih']] + $bos;
        }
        if ($tarife === null) {
            return ['hata' => self::EN_ESKI_HATA, 'hataAlan' => ['tarih']] + $bos;
        }
        // Seçim alanları ham değerle: boş / eksik seçim JS ile aynı hatayı verir (varsayılan yalnız formun ilk görünümü için)
        $g = ['tur' => $s('tur'), 'mahkeme' => $s('mahkeme'), 'kira_tur' => $s('kira_tur'),
            'odeme' => $in['odeme'] === '1', 'tahliye' => $in['tahliye'] === '1', 'erken' => $in['erken'] === '1', 'maddi' => $in['maddi'] === '1'];
        $varsayilan = ['kabul' => 0.0, 'red' => 0.0, 'eski_kira' => 0.0];
        foreach (['kabul', 'red', 'aylik', 'eski_kira', 'takip', 'kesinlesen'] as $k) {
            $g[$k] = $in[$k] === '' ? ($varsayilan[$k] ?? null) : Num::parse($in[$k]);
        }
        try {
            return ['sonuc' => self::hesapla($g, $tarife, $kat), 'tarife' => $tarife] + $bos;
        } catch (\InvalidArgumentException $e) {
            return ['hata' => $e->getMessage(), 'hataAlan' => [self::ALANLAR[$e->getCode()] ?? 'kabul'], 'tarife' => $tarife] + $bos;
        }
    }

    /**
     * İcra takibi vekâlet ücreti (md. 11) — icra masrafı aracının ortak girişi. Tarife bugünün (ya da verilen tarihin) tarifesidir.
     * @return array{ucret: float, tarife: array}|null takip geçersizse ya da tarife yoksa null
     */
    public static function icraUcreti(float $takip, ?float $kesinlesen, bool $odemeSuresinde, string $tarih): ?array
    {
        $tarife = self::tarifeAt(self::tarifeler(), $tarih);
        if ($tarife === null) {
            return null;
        }
        try {
            $r = self::hesapla(['tur' => 'icra', 'takip' => $takip, 'kesinlesen' => $kesinlesen, 'odeme' => $odemeSuresinde], $tarife, self::katsayilar());
        } catch (\InvalidArgumentException) {
            return null;
        }
        return ['ucret' => $r['ucret'], 'tarife' => $tarife];
    }
}
