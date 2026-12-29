<?php
declare(strict_types=1);

namespace App\Core;

use App\Tools\Amortisman\Liste;

/**
 * Başvuru tabloları (oran sayfaları): RateWidgets `{{tablo:ad}}` üzerinden çağrılır.
 *  - amortisman   : VUK 333 listesi (app/tools/amortisman/data/liste.php; amortisman aracıyla AYNI veri), 744 satır
 *  - hesap-plani  : Tek Düzen Hesap Planı (app/data/hesap_plani.php)
 *  - tufe         : TÜFE (2025=100) aylık endeks (enflasyon_tufe_tablosu parametresi; enflasyon aracıyla aynı)
 *  - defter-hadleri: VUK 177 hadleri (defterusulu_hadleri parametresi; defter tutma usulü aracıyla aynı)
 *  - fatura-siniri: VUK 232 sınırı (2026 ve sonrası kdvtevkifat_alt_sinir parametresinden)
 *  - damga-1      : DVK (1) sayılı tablo (app/data/damga_tablo_1.php; nispi satırlar damga_* parametrelerinden canlı)
 *  - parametreler : parametre merkezi (yalnız app/data/parametre_dayanak.php beyaz listesindeki anahtarlar)
 *  - ts-harclar, ts-belge, ts-ttsg, ts-oda: ticaret sicili harçları, belge harçları, TTSG ilan ücretleri, İTO hizmet ücretleri
 *    (şirket kuruluş masrafı aracının parametreleri: App\Tools\Sirketkurulus\Calculator::params(); aynı veri)
 *  - memur-katsayi : memur aylık/taban/yan ödeme katsayıları (memur_katsayi_tarihcesi parametresi; HMB genelgeleri)
 *  - reeskont-tarihce : TCMB reeskont ve avans faiz oranları tarihçesi (tcmb_reeskont_avans_tarihcesi; App\Core\Tcmb)
 *  - kredikarti-tarihce : TCMB azami kredi kartı akdi/gecikme faiz oranları tarihçesi (kredikarti_oran_tarihcesi)
 *  - yasal-faiz   : kanuni faiz dönemleri (yasal_faiz_tarihcesi + 7589 s.K. kuralıyla reeskont tarihçesinden türetilen yarıyıllar)
 *  - ticari-faiz  : ticari temerrüt (avans) faizi, 3095 md. 2/2 altı aylık kuralı (reeskont/avans tarihçesinden)
 *  - zam-tarihce  : SSK/Bağ-Kur emekli ve memur zam oranları (emeklizam_tufe_YYYY_n / memurzam_enflasyon_YYYY_n, yoksa
 *    enflasyon_tufe_tablosu'ndan 6 aylık değişim; memurzam_toplu_sozlesme; memur_katsayi_tarihcesi)
 *  Yeni beş tablo migration 0070 (eksik oran sayfaları) ile eklendi; hepsi yalnız parametre okur (ağ yok).
 * Büyük tablolar `tbl-suzgec` sınıfı taşır: assets/js/tablo-suzgec.js arama kutusu ekler; JS kapalıyken tablo tamdır.
 * Çıktı yalnızca sabit işaretleme + e()'li değerlerdir (HtmlSanitizer'dan önce uygulanır; data-* kullanılmaz, sanitizer siler).
 */
final class OranTablolari
{
    public const NAMES = ['amortisman', 'hesap-plani', 'tufe', 'defter-hadleri', 'fatura-siniri', 'damga-1', 'parametreler',
        'ts-harclar', 'ts-belge', 'ts-ttsg', 'ts-oda', 'memur-katsayi', 'reeskont-tarihce', 'kredikarti-tarihce', 'yasal-faiz',
        'ticari-faiz', 'zam-tarihce'];

    /** VUK 177 hadlerini ilan eden tebliğler (yıl => künye). */
    private const HAD_TEBLIG = [
        2022 => 'VUK GT Sıra No 534 (RG 21.12.2021/31696)',
        2023 => 'VUK GT Sıra No 544 (RG 30.12.2022/32059 2. Mük.)',
        2024 => 'VUK GT Sıra No 556 (RG 30.12.2023/32415 2. Mük.)',
        2025 => 'VUK GT Sıra No 577 (RG 30.12.2024/32768 2. Mük.)',
        2026 => 'VUK GT Sıra No 588 (RG 31.12.2025/33124 5. Mük.)',
    ];

    /** VUK 232 fatura sınırı: resmî metinle (RG eki) doğrulanmış yıllar. Temel yıl ve sonrası kdvtevkifat_alt_sinir parametresinden. */
    private const FATURA_SINIRI = [2025 => 9900, 2026 => 12000];
    private const FATURA_PARAM = 'kdvtevkifat_alt_sinir';

    /** Parametre merkezinde dayanağı henüz teyit edilmeyen anahtarlar için not. */
    private const PARAM_NOT = [
        'emeklimaasi_en_dusuk_aylik' => 'Dayanak (kanun ve RG künyesi) teyit ediliyor.',
        'emeklizam_en_dusuk_aylik' => 'Dayanak (kanun ve RG künyesi) teyit ediliyor.',
        'yasal_faiz_tarihcesi' => 'Son satır teyit ediliyor.',
    ];

    /**
     * Satır çapası önekleri (site araması derin bağlantısı): satır kimliği render anında üretilir,
     * içerik (DB) değişmez. Açık kimlikli tablolar: hesap planı hp-<kod>, amortisman am-<sıra no>, damga dv-<sıra>,
     * parametre merkezi p-<anahtar>. Diğerleri satirKimlikleri() ile ilk hücreden: önek + slug ("2026" → fs-2026).
     */
    public const ONEK = ['hesap-plani' => 'hp', 'amortisman' => 'am', 'damga-1' => 'dv', 'parametreler' => 'p', 'tufe' => 'tufe',
        'yiufe' => 'yiufe', 'defter-hadleri' => 'dh', 'fatura-siniri' => 'fs', 'memur-katsayi' => 'mk', 'ts-harclar' => 'tsh',
        'ts-belge' => 'tsb', 'ts-ttsg' => 'tst', 'ts-oda' => 'tso', 'reeskont-tarihce' => 'ra', 'kredikarti-tarihce' => 'kk',
        'yasal-faiz' => 'yf', 'ticari-faiz' => 'tf', 'zam-tarihce' => 'zm'];

    /** Amortisman satır kimliği: "1.1.1" → am-1-1-1; aynı sıra nolu ikinci satır "31.2.2.3-2" → am-31-2-2-3_2. */
    public static function amortismanKimlik(string $no): string
    {
        return 'am-' . strtr($no, ['.' => '-', '-' => '_']);
    }

    /** Damga (1) sayılı tablo satır kimliği: "IV/2-b-bc" → dv-iv-2-b-bc; Türkçe harf çiftlenir ("I/A-10ç" → dv-i-a-10cc, "10c" ile çakışmaz). */
    public static function damgaKimlik(string $no): string
    {
        return 'dv-' . slugify(strtr($no, ['ç' => 'cc', 'Ç' => 'cc', 'ş' => 'ss', 'Ş' => 'ss', 'ğ' => 'gg', 'ı' => 'ii', 'ö' => 'oo', 'Ö' => 'oo', 'ü' => 'uu', 'Ü' => 'uu']));
    }

    /** Parametre merkezi satır kimliği: p-<settings anahtarı> (a-z0-9_). */
    public static function parametreKimlik(string $key): string
    {
        return 'p-' . (preg_replace('/[^a-z0-9_]/', '', strtolower($key)) ?? '');
    }

    /**
     * Kimliksiz gövde satırlarına ilk hücre metninden kimlik verir: önek + '-' + slug (en çok 48 karakter); tabloda tekrar
     * eden slug -2, -3 alır. Başlık satırları (th scope="col") ve zaten kimliği olan satırlar değişmez.
     */
    public static function satirKimlikleri(string $html, string $onek): string
    {
        $kullanilan = [];
        return preg_replace_callback('~<tr((?:(?!\bid=)[^>])*)>(\s*<t([hd])([^>]*)>(.*?)</t\3>)~su',
            static function (array $m) use (&$kullanilan, $onek): string {
                if (str_contains($m[4], 'scope="col"')) {
                    return $m[0];
                }
                $metin = html_entity_decode(strip_tags($m[5]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $slug = rtrim(substr(slugify($metin), 0, 48), '-');
                if ($slug === '') {
                    return $m[0];
                }
                $id = $onek . '-' . $slug;
                for ($i = 2, $temel = $id; isset($kullanilan[$id]); $i++) {
                    $id = $temel . '-' . $i;
                }
                $kullanilan[$id] = true;
                return '<tr id="' . e($id) . '"' . $m[1] . '>' . $m[2];
            }, $html) ?? $html;
    }

    /**
     * Render edilmiş tablodaki çapalı satırlar: kimlik => ilk hücrenin düz metni (site araması "satır başlığı" belgeleri).
     * @return array<string, string>
     */
    public static function satirBasliklari(string $html): array
    {
        $out = [];
        if (preg_match_all('~<tr\b[^>]*\bid="([^"]+)"[^>]*>\s*<t[hd][^>]*>(.*?)</t[hd]>~su', $html, $m, PREG_SET_ORDER)) {
            foreach ($m as $r) {
                $out[html_entity_decode($r[1], ENT_QUOTES, 'UTF-8')] = trim((string) preg_replace('/\s+/u', ' ',
                    html_entity_decode(strip_tags(str_replace('<br>', ' ', $r[2])), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
            }
        }
        return $out;
    }

    public static function render(string $name): string
    {
        return match ($name) {
            'amortisman' => self::amortisman(),
            'hesap-plani' => self::hesapPlani(),
            'tufe' => self::satirKimlikleri(self::tufe(), self::ONEK['tufe']),
            'defter-hadleri' => self::satirKimlikleri(self::defterHadleri(), self::ONEK['defter-hadleri']),
            'fatura-siniri' => self::satirKimlikleri(self::faturaSiniri(), self::ONEK['fatura-siniri']),
            'damga-1' => self::damga(),
            'parametreler' => self::parametreler(),
            'ts-harclar', 'ts-belge', 'ts-ttsg', 'ts-oda' => self::satirKimlikleri(self::ticaretSicili($name), self::ONEK[$name]),
            'memur-katsayi' => self::satirKimlikleri(self::memurKatsayi(), self::ONEK['memur-katsayi']),
            'reeskont-tarihce' => self::satirKimlikleri(self::reeskontTarihce(), self::ONEK['reeskont-tarihce']),
            'kredikarti-tarihce' => self::satirKimlikleri(self::krediKartiTarihce(), self::ONEK['kredikarti-tarihce']),
            'yasal-faiz' => self::satirKimlikleri(self::yasalFaiz(), self::ONEK['yasal-faiz']),
            'ticari-faiz' => self::satirKimlikleri(self::ticariFaiz(), self::ONEK['ticari-faiz']),
            'zam-tarihce' => self::satirKimlikleri(self::zamTarihce(), self::ONEK['zam-tarihce']),
            default => throw new \InvalidArgumentException('Bilinmeyen tablo: ' . $name),
        };
    }

    private static function pct(float $v): string
    {
        return '%' . Num::tl($v);
    }

    /** Tam sayıysa kuruşsuz, değilse iki ondalık: 12.000 / 1.269,90 */
    private static function tutar(float $v): string
    {
        return tl($v, abs($v - round($v)) < 0.0001 ? 0 : 2);
    }

    // ---------------------------------------------------------------- Amortisman

    public static function amortisman(): string
    {
        $cap = Tax::sayiParam('amortisman_azalan_azami_oran', 50.0);
        $h = '<table class="tbl tbl-oran tbl-suzgec tbl-amortisman"><caption>Amortismana tabi iktisadi kıymetler: faydalı ömür ve amortisman oranları</caption>'
            . '<thead><tr><th scope="col">Sıra no</th><th scope="col">İktisadi kıymet</th><th scope="col">Faydalı ömür (yıl)</th>'
            . '<th scope="col">Normal oran</th><th scope="col">Azalan bakiyeler oranı</th><th scope="col">Tebliğ (Sıra No)</th></tr></thead><tbody>';
        foreach (Liste::satirlar() as $r) {
            $no = (string) preg_replace('/-\d+$/', '', $r['no']);
            if ($r['yil'] === null && $r['ozel'] === null) {
                $h .= '<tr class="grup" id="' . e(self::amortismanKimlik($r['no'])) . '"><td>' . e($no) . '</td><td colspan="4"><strong>' . e($r['ad']) . '</strong></td><td>' . e($r['teblig']) . '</td></tr>';
                continue;
            }
            if ($r['yil'] === null) {
                // 44.9.x film ve kasetler: yıllara göre özel oran
                $h .= '<tr id="' . e(self::amortismanKimlik($r['no'])) . '"><td>' . e($no) . '</td><td>' . e($r['ad']) . '</td><td>—</td><td colspan="2">Özel oran: ' . e((string) $r['ozel']) . '</td><td>' . e($r['teblig']) . '</td></tr>';
                continue;
            }
            $oran = (float) ($r['oran'] ?? Liste::listeOrani((int) $r['yil']));
            $h .= '<tr id="' . e(self::amortismanKimlik($r['no'])) . '"><td>' . e($no) . '</td><td>' . e($r['ad']) . '</td><td>' . (int) $r['yil'] . '</td><td>' . e(self::pct($oran))
                . '</td><td>' . e(self::pct(min($oran * 2, $cap))) . '</td><td>' . e($r['teblig']) . '</td></tr>';
        }
        return $h . '</tbody></table>';
    }

    // ---------------------------------------------------------------- Tek Düzen Hesap Planı

    /** @return array<int, array{0:string,1:string,2:string,3:string,4:string}> */
    public static function hesapPlaniSatirlari(): array
    {
        return require APP_PATH . '/data/hesap_plani.php';
    }

    /** "MSUGT Sıra No 2 (RG …); aralık daraltma MSUGT Sıra No 12 (RG …)" → "Sıra No 2, 12" */
    private static function kisaDayanak(string $d): string
    {
        preg_match_all('/Sıra No (\d+)/u', $d, $m);
        $n = array_values(array_unique($m[1]));
        return $n ? 'Sıra No ' . implode(', ', $n) : $d;
    }

    public static function hesapPlani(): string
    {
        $rows = self::hesapPlaniSatirlari();
        $h = '<table class="tbl tbl-oran tbl-suzgec tbl-hesap-plani"><caption>Tek Düzen Hesap Planı: sınıf, grup ve büyük defter hesapları</caption>'
            . '<thead><tr><th scope="col">Kod</th><th scope="col">Hesap adı</th><th scope="col">Dayanak (MSUGT)</th><th scope="col">Not</th></tr></thead><tbody>';
        $n = count($rows);
        for ($i = 0; $i < $n; $i++) {
            [$kod, $ad, $seviye, $dayanak, $not] = $rows[$i];
            // Proje bazında aralık hesapları (170–177, 350–357): ardışık aynı adlı hesaplar tek satır
            $son = $kod;
            while ($seviye === 'hesap' && $i + 1 < $n && $rows[$i + 1][2] === 'hesap' && $rows[$i + 1][1] === $ad && (int) $rows[$i + 1][0] === (int) $son + 1) {
                $i++;
                $son = $rows[$i][0];
            }
            $kodMetni = $son !== $kod ? $kod . '–' . $son : $kod;
            $dogrula = str_contains($not, '[DOĞRULA');
            $notMetni = trim((string) preg_replace('/\[DOĞRULA:?\s*([^\]]*)\]/u', '', $not));
            if ($dogrula) {
                $notMetni = 'Teyit bekliyor: ' . $notMetni;
            }
            $cls = $seviye === 'sinif' ? ' class="grup sinif"' : ($seviye === 'grup' ? ' class="grup"' : ($dogrula ? ' class="dogrula"' : ''));
            $adHtml = $seviye === 'hesap' ? e($ad) : '<strong>' . e(($seviye === 'sinif' ? $kod . '. sınıf: ' : '') . $ad) . '</strong>';
            $h .= '<tr id="hp-' . e($kod) . '"' . $cls . '><td>' . e($kodMetni) . '</td><td>' . $adHtml . '</td><td>' . e(self::kisaDayanak($dayanak)) . '</td><td>' . e($notMetni) . '</td></tr>';
        }
        return $h . '</tbody></table>';
    }

    // ---------------------------------------------------------------- TÜFE

    /** @return array<string, float> "YYYY-AA" => endeks (artan) */
    public static function tufeTablosu(): array
    {
        return \App\Tools\Enflasyon\Calculator::tufe();
    }

    /** {{tufe:…}} yer tutucuları: son-ay, son-deger, aylik, yillik, sonraki-ay, sonraki-tarih */
    public static function tufeDeger(string $ad): string
    {
        $t = self::tufeTablosu();
        $son = Yiufe::son($t);
        $next = Yiufe::addMonths($son['ay'], 1);
        $oran = static function (int $ay) use ($t, $son): string {
            $o = $t[Yiufe::addMonths($son['ay'], $ay)] ?? null;
            return $o !== null ? '%' . Num::tl(Yiufe::degisim($o, $son['endeks'])) : '';
        };
        return match ($ad) {
            'son-ay' => Yiufe::label($son['ay']),
            'son-deger' => Num::format($son['endeks'], 6),
            'aylik' => $oran(-1),
            'yillik' => $oran(-12),
            'sonraki-ay' => Yiufe::label($next),
            'sonraki-tarih' => (new \DateTimeImmutable(Yiufe::beklenenYayim($next)))->format('d.m.Y'),
            default => '',
        };
    }

    public static function tufe(): string
    {
        $t = self::tufeTablosu();
        $son = Yiufe::son($t);
        $ilk = Yiufe::ilk($t);
        $h = '<table class="tbl tbl-oran tbl-tufe"><caption>TÜFE (2025=100) aylık genel endeks düzeyleri</caption><thead><tr><th scope="col">Yıl</th>';
        foreach (Yiufe::AYLAR_KISA as $i => $a) {
            $h .= '<th scope="col"><abbr title="' . e(Yiufe::AYLAR[$i]) . '">' . e($a) . '</abbr></th>';
        }
        $h .= '<th scope="col">Yıllık ortalama</th></tr></thead><tbody>';
        for ($y = (int) substr($son['ay'], 0, 4); $y >= (int) substr($ilk['ay'], 0, 4); $y--) {
            $turetilmis = $y < 2005;
            $h .= '<tr' . ($turetilmis ? ' class="turetilmis"' : '') . '><th scope="row">' . $y . ($turetilmis ? '*' : '') . '</th>';
            $toplam = 0.0;
            $adet = 0;
            for ($m = 1; $m <= 12; $m++) {
                $v = $t[sprintf('%04d-%02d', $y, $m)] ?? null;
                $h .= '<td>' . ($v !== null ? e(Num::format($v, 6)) : '—') . '</td>';
                if ($v !== null) {
                    $toplam += $v;
                    $adet++;
                }
            }
            $h .= '<td>' . ($adet === 12 ? e(Num::tl($toplam / 12)) : '—') . '</td></tr>';
        }
        $h .= '</tbody></table>';
        return $h . '<p class="meta-line">* 2003 ve 2004 satırları türetilmiştir: 2025=100 bazlı resmî seri Ocak 2005\'te başlar; bu iki yılın değerleri '
            . '2003=100 bazlı genel endeksin Ocak 2005\'te zincirlenmesiyle hesaplanmıştır (resmî yayım değildir). "—" henüz yayımlanmamış ayı gösterir. '
            . 'Kaynak: TÜİK Tüketici Fiyat Endeksi bültenleri; TCMB EVDS, seri TP.TUKFIY2025.GENEL.</p>';
    }

    // ---------------------------------------------------------------- Defter tutma hadleri

    public static function defterHadleri(): string
    {
        $hadler = \App\Tools\Defterusulu\Calculator::hadler();
        $h = '<table class="tbl tbl-oran tbl-defter-hadleri"><caption>Bilanço esasına göre defter tutma hadleri (VUK md. 177), TL</caption>'
            . '<thead><tr><th scope="col">Yıl</th><th scope="col">Yıllık alışlar (177/1)</th><th scope="col">Yıllık satışlar (177/1)</th>'
            . '<th scope="col">Gayrisafi iş hasılatı (177/2)</th><th scope="col">İş hasılatının 5 katı + satışlar (177/3)</th><th scope="col">Dayanak</th></tr></thead><tbody>';
        $yillar = array_keys($hadler);
        $sonYil = $yillar ? max($yillar) : Tax::baseYear();
        $bekle = max($sonYil + 1, Tax::baseYear() + 1);
        for ($y = $bekle; $y >= min($yillar ?: [$bekle]); $y--) {
            if (!isset($hadler[$y])) {
                if ($y > $sonYil) {
                    $h .= '<tr><th scope="row">' . $y . '</th><td colspan="4"><span class="badge badge-warn">Bekleniyor</span></td><td>Henüz yayımlanmadı</td></tr>';
                }
                continue;
            }
            $r = $hadler[$y];
            $h .= '<tr><th scope="row">' . $y . '</th><td>' . e(self::tutar($r['alis'])) . '</td><td>' . e(self::tutar($r['satis'])) . '</td><td>'
                . e(self::tutar($r['hasilat'])) . '</td><td>' . e(self::tutar($r['karma'])) . '</td><td>' . e(self::HAD_TEBLIG[$y] ?? 'VUK genel tebliği') . '</td></tr>';
        }
        $h .= '</tbody></table>';
        return $h . '<p class="meta-line">Tutarlar ilgili yılın 1 Ocak\'ından itibaren o yılın iş hacmi için uygulanır. Yeni yıl hadleri VUK genel tebliği Resmî Gazete\'de yayımlanınca tabloya eklenir; tahmini tutar gösterilmez.</p>';
    }

    // ---------------------------------------------------------------- Fatura düzenleme sınırı

    public static function faturaSiniri(): string
    {
        $satir = [];
        foreach (self::FATURA_SINIRI as $y => $v) {
            $satir[$y] = [self::tutar((float) $v) . ' TL', self::HAD_TEBLIG[$y] ?? ''];
        }
        $bekle = Tax::baseYear() + 1;
        for ($y = Tax::baseYear(); $y <= $bekle; $y++) {
            if ($y === Tax::baseYear() || Tax::hasValueInYear(self::FATURA_PARAM, $y)) {
                $v = str_replace(',', '.', Tax::getAt(self::FATURA_PARAM, new \DateTimeImmutable($y . '-12-31')));
                if (is_numeric($v)) {
                    $satir[$y] = [self::tutar((float) $v) . ' TL', self::HAD_TEBLIG[$y] ?? 'VUK genel tebliği'];
                    continue;
                }
            }
            if ($y > Tax::baseYear()) {
                $satir[$y] = null;
            }
        }
        krsort($satir);
        $h = '<table class="tbl tbl-oran tbl-fatura-siniri"><caption>Fatura düzenleme sınırı (VUK md. 232)</caption>'
            . '<thead><tr><th scope="col">Yıl</th><th scope="col">Sınır</th><th scope="col">Dayanak</th></tr></thead><tbody>';
        foreach ($satir as $y => $r) {
            $h .= '<tr><th scope="row">' . $y . '</th>' . ($r === null
                ? '<td><span class="badge badge-warn">Bekleniyor</span></td><td>Henüz yayımlanmadı</td>'
                : '<td>' . e($r[0]) . '</td><td>' . e($r[1]) . '</td>') . '</tr>';
        }
        return $h . '</tbody></table>';
    }

    // ---------------------------------------------------------------- Damga vergisi (1) sayılı tablo

    /** @return array{yil:int,kaynak:string,satirlar:array} */
    public static function damgaVerisi(): array
    {
        return require APP_PATH . '/data/damga_tablo_1.php';
    }

    public static function damga(): string
    {
        $d = self::damgaVerisi();
        $h = '<table class="tbl tbl-oran tbl-suzgec tbl-damga"><caption>Damga Vergisi Kanunu (1) sayılı tablo: ' . (int) $d['yil'] . ' oran ve tutarları</caption>'
            . '<thead><tr><th scope="col">Sıra</th><th scope="col">Kâğıt</th><th scope="col">Vergi</th></tr></thead><tbody>';
        foreach ($d['satirlar'] as $r) {
            if ($r[0] === 'b') {
                $h .= '<tr class="grup"><td colspan="3"><strong>' . e($r[1]) . '</strong></td></tr>';
                continue;
            }
            [$no, $ad, $tur, $deger, $param] = $r;
            $v = (float) $deger;
            if ($param !== '') {
                $p = str_replace(',', '.', Tax::get($param));
                if (is_numeric($p)) {
                    $v = (float) $p;
                }
            }
            $metin = $tur === 'binde' ? 'binde ' . Num::format($v) : tl($v) . ' TL';
            $h .= '<tr id="' . e(self::damgaKimlik($no)) . '"><td>' . e($no) . '</td><td>' . e($ad) . '</td><td>' . e($metin) . '</td></tr>';
        }
        $h .= '</tbody></table>';
        $ust = str_replace(',', '.', Tax::get('damga_ust_sinir'));
        return $h . '<p class="meta-line">Bir kâğıt için hesaplanan nispi vergi üst sınırı (DVK md. 14/1): '
            . e(is_numeric($ust) ? tl((float) $ust) . ' TL' : '—') . '. Kaynak: ' . e($d['kaynak']) . '.</p>';
    }

    // ---------------------------------------------------------------- Parametre merkezi

    /** @return array<string, array{0:string,1:string,2:string,3:string,4:string,5:string,6:string}> beyaz liste */
    public static function parametreListesi(): array
    {
        return require APP_PATH . '/data/parametre_dayanak.php';
    }

    /** Değerin birimle gösterimi; JSON tablo özetlenir; boş değer "Henüz açıklanmadı". */
    public static function parametreDegeri(string $v, string $birim): string
    {
        $v = trim($v);
        if ($v === '') {
            return 'Henüz açıklanmadı';
        }
        if ($birim === 'json' || $v[0] === '[' || $v[0] === '{') {
            $j = json_decode($v, true);
            return is_array($j) ? 'Tablo (' . count($j) . ' kayıt)' : 'Tablo';
        }
        if ($birim === 'tarih' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
            return (new \DateTimeImmutable($v))->format('d.m.Y');
        }
        $n = str_replace(',', '.', $v);
        if (!is_numeric($n)) {
            return mb_strlen($v) > 80 ? mb_substr($v, 0, 79) . '…' : $v;
        }
        $f = (float) $n;
        return match ($birim) {
            '%' => '%' . Num::format($f, 4),
            'binde' => 'binde ' . Num::format($f, 4),
            'TL' => self::tutar($f) . ' TL',
            '€' => Num::format($f) . ' €',
            'kat' => Num::format($f, 4) . ' kat',
            '' => Num::format($f, 6),
            default => Num::format($f, 4) . ' ' . $birim,
        };
    }

    public static function parametreler(): string
    {
        $liste = self::parametreListesi();
        // Ek güvence: Site Ayarları'nda başka grupta (genel, e-posta, güvenlik…) duran anahtar asla basılmaz.
        $diger = [];
        try {
            foreach (Database::instance()->fetchAll("SELECT skey FROM settings WHERE sgroup <> 'parametreler'") as $r) {
                $diger[(string) $r['skey']] = true;
            }
        } catch (\Throwable) {
            return '';
        }
        $bugun = Saat::bugun();
        $bugunS = $bugun->format('Y-m-d');
        $temel = sprintf('%04d-01-01', Tax::baseYear());
        $h = '<table class="tbl tbl-oran tbl-suzgec tbl-parametreler"><caption>Sitede kullanılan oran, tutar ve hadler (' . e($bugun->format('d.m.Y')) . ' itibarıyla)</caption>'
            . '<thead><tr><th scope="col">Parametre</th><th scope="col">Değer</th><th scope="col">Yürürlük</th><th scope="col">Dayanak</th><th scope="col">Güncelleme</th></tr></thead><tbody>';
        $konu = null;
        foreach ($liste as $key => [$k, $ad, $birim, $dayanak, $guncelleme, $kaynak, $yol]) {
            if (isset($diger[$key])) {
                continue;
            }
            if ($k !== $konu) {
                $konu = $k;
                $h .= '<tr class="grup"><td colspan="5"><strong>' . e($k) . '</strong></td></tr>';
            }
            $deger = self::parametreDegeri(Tax::getAt($key, $bugun), $birim);
            $baslangic = null;
            foreach (Tax::timeline($key) as [$from]) {
                if ($from <= $bugunS) {
                    $baslangic = $from;
                }
            }
            if ($baslangic !== null && $baslangic > $temel) {
                $yururluk = (new \DateTimeImmutable($baslangic))->format('d.m.Y') . ' itibarıyla';
            } elseif (str_starts_with($guncelleme, 'yıllık')) {
                $yururluk = Tax::baseYear() . ' yılı';
            } else {
                $yururluk = 'Güncel';
            }
            $adHtml = $yol !== '' && preg_match('#^/(araclar|oranlar)/[a-z0-9-]+$#', $yol) ? '<a href="' . e($yol) . '">' . e($ad) . '</a>' : e($ad);
            $not = isset(self::PARAM_NOT[$key]) ? '<br><small>' . e(self::PARAM_NOT[$key]) . '</small>' : '';
            $h .= '<tr id="' . e(self::parametreKimlik((string) $key)) . '"><td>' . $adHtml . $not . '</td><td>' . e($deger) . '</td><td>' . e($yururluk) . '</td><td>' . e($dayanak)
                . ($kaynak !== '' ? '<br><small>' . e($kaynak) . '</small>' : '') . '</td><td>' . e($guncelleme) . '</td></tr>';
        }
        return $h . '</tbody></table>';
    }

    // ---------------------------------------------------------------- Memur maaş katsayıları

    /** @return array<int, array{0:string,1:float,2:float,3:float,4:string}> geçerli satırlar, eskiden yeniye */
    public static function memurKatsayilari(): array
    {
        $t = json_decode(Tax::getAt('memur_katsayi_tarihcesi', Saat::bugun()), true);
        $out = [];
        foreach (is_array($t) ? $t : [] as $r) {
            if (is_array($r) && count($r) >= 4 && is_string($r[0]) && preg_match('/^\d{4}-(01|07)-01$/', $r[0])
                && is_numeric($r[1]) && is_numeric($r[2]) && is_numeric($r[3]) && $r[1] > 0 && $r[2] > 0 && $r[3] > 0) {
                $out[$r[0]] = [$r[0], (float) $r[1], (float) $r[2], (float) $r[3], is_string($r[4] ?? null) ? $r[4] : ''];
            }
        }
        ksort($out);
        return array_values($out);
    }

    /** Genelge künyesi hücresi (td nowrap): "tarih, Sıra No" + küçük satırda sayı ve parantezli not. */
    private static function kunyeHtml(string $kunye): string
    {
        if ($kunye === '') {
            return 'HMB genelgesi';
        }
        $not = '';
        if (preg_match('/^(.*?)\s*\((.+)\)$/u', $kunye, $m)) {
            [$kunye, $not] = [$m[1], $m[2]];
        }
        $p = explode(', sayı ', $kunye, 2);
        return e(str_replace(' tarihli,', ',', $p[0])) . (isset($p[1]) ? '<br><small>sayı ' . e($p[1]) . '</small>' : '')
            . ($not !== '' ? '<br><small>' . e($not) . '</small>' : '');
    }

    /** Dönemler yeniden eskiye; son dönemden sonraki yarıyıl "Bekleniyor" (tahmin gösterilmez). */
    public static function memurKatsayi(): string
    {
        $rows = self::memurKatsayilari();
        if (!$rows) {
            return '';
        }
        $etiket = static function (string $bas): string {
            $y = substr($bas, 0, 4);
            return substr($bas, 5, 2) === '01' ? '1 Ocak – 30 Haziran ' . $y : '1 Temmuz – 31 Aralık ' . $y;
        };
        $k6 = static fn (float $v): string => e(Num::tl($v, 6));
        $sonraki = (new \DateTimeImmutable($rows[count($rows) - 1][0]))->modify('+6 months')->format('Y-m-d');
        $h = '<table class="tbl tbl-oran tbl-memur-katsayi"><caption>Memur maaş katsayıları (657 s.K. md. 154; Hazine ve Maliye Bakanlığı "Mali ve Sosyal Haklar" genelgeleri)</caption>'
            . '<thead><tr><th scope="col">Dönem</th><th scope="col">Aylık katsayı</th><th scope="col">Taban aylık</th>'
            . '<th scope="col">Yan ödeme</th><th scope="col">Artış</th><th scope="col">Genelge</th></tr></thead><tbody>'
            . '<tr><th scope="row">' . e($etiket($sonraki)) . '</th><td colspan="4"><span class="badge badge-warn">Bekleniyor</span></td>'
            . '<td>Henüz açıklanmadı</td></tr>';
        for ($i = count($rows) - 1; $i >= 0; $i--) {
            [$bas, $aylik, $taban, $yan, $kunye] = $rows[$i];
            $onceki = $rows[$i - 1] ?? null;
            $artis = $onceki !== null && substr($onceki[0], 0, 7) === (new \DateTimeImmutable($bas))->modify('-6 months')->format('Y-m')
                ? self::pct(round(($aylik / $onceki[1] - 1) * 100, 2)) : '—';
            $h .= '<tr><th scope="row">' . e($etiket($bas)) . '</th><td>' . $k6($aylik) . '</td><td>' . $k6($taban) . '</td><td>' . $k6($yan)
                . '</td><td>' . e($artis) . '</td><td>' . self::kunyeHtml($kunye) . '</td></tr>';
        }
        return $h . '</tbody></table><p class="meta-line">Katsayılar Hazine ve Maliye Bakanlığı Kamu Mali Yönetim ve Dönüşüm Genel Müdürlüğünün '
            . 'genelgeleriyle ilan edilen değerlerdir; yeni dönem genelge yayımlanınca eklenir.</p>';
    }

    // ---------------------------------------------------------------- Ticaret sicili (şirket kuruluş masrafı aracıyla aynı parametreler)

    public static function ticaretSicili(string $name): string
    {
        $p = \App\Tools\Sirketkurulus\Calculator::params();
        $yil = Tax::period();
        $t = static fn (float $v): string => e(tl($v) . ' TL');
        $ist = '<td>İstisna</td>';
        $tablo = static fn (string $cap, string $bas, string $govde, string $sinif = ''): string => '<table class="tbl tbl-oran' . $sinif . '"><caption>' . e($cap)
            . '</caption><thead><tr>' . $bas . '</tr></thead><tbody>' . $govde . '</tbody></table>';
        $th = static fn (array $l): string => implode('', array_map(static fn ($x) => '<th scope="col">' . e($x) . '</th>', $l));
        if ($name === 'ts-harclar') {
            $g = static fn (string $k) => [$p['ts_harc_' . $k . '_gercek'], $p['ts_harc_' . $k . '_gercek'], $p['ts_harc_' . $k . '_sahis'], $p['ts_harc_' . $k . '_sermaye']];
            $satir = static function (string $ad, array $v, array $istisna = []) use ($t, $ist): string {
                $h = '<tr><th scope="row">' . e($ad) . '</th>';
                foreach ($v as $i => $x) {
                    $h .= in_array($i, $istisna, true) ? $ist : '<td>' . $t($x) . '</td>';
                }
                return $h . '</tr>';
            };
            $govde = $satir('Kuruluş', $g('tescil'), [1, 3]) . $satir('Şube açılışı (her şube)', $g('tescil')) . $satir('Merkez nakli', $g('tescil'))
                . $satir('Değişiklik', $g('degisiklik')) . $satir('Temsilci (her kişi için)', $g('temsilci')) . $satir('Kayıt silme (terkin)', $g('terkin'))
                . '<tr><th scope="row">Sermaye artırımı, pay devri, birleşme vb.</th><td>—</td>' . $ist . '<td>Değişiklik harcı*</td>' . $ist . '</tr>';
            return $tablo('Ticaret sicili tescil harçları ' . $yil . ' (492 s. HK (1) sayılı tarife C-I)',
                $th(['İşlem', 'Gerçek kişi', 'Kooperatif', 'Kollektif, adi komandit', 'Limited, anonim']), $govde)
                . '<p class="meta-line">* Kollektif ve adi komandit şirketin anonim ya da limited şirkete tür (nev\'i) değişikliğinin HK md. 123/2 istisnasına girip girmediği'
                . ' tartışmalıdır; işlemden önce sicil müdürlüğünden teyit edin.</p>';
        }
        if ($name === 'ts-belge') {
            return $tablo('Ticaret sicili belge harçları ' . $yil . ' (tarife C-II)', $th(['Belge', 'Harç']),
                '<tr><td>Ticaret sicili tasdiknamesi, durum belgesi, yetki belgesi, merkez nakli belgesi, iflas-konkordato belgesi</td><td>' . $t($p['ts_harc_tasdikname']) . '</td></tr>'
                . '<tr><td>Belge sureti (her sayfa)</td><td>' . $t($p['ts_harc_suret']) . '</td></tr>');
        }
        if ($name === 'ts-ttsg') {
            $k = static fn (float $v): string => e(Num::format($v) . ' TL');
            return $tablo('TTSG ilan ücretleri ' . $yil . ' (İstanbul Ticaret Odası tablosu)', $th(['İlan', 'Ücret']),
                '<tr><td>Şirket kuruluş ilanı</td><td>' . $k($p['ttsg_kelime_sirket_kurulus']) . ' / kelime</td></tr>'
                . '<tr><td>Şirket ilanları (değişiklik, şube, terkin vb.)</td><td>' . $k($p['ttsg_kelime_sirket']) . ' / kelime</td></tr>'
                . '<tr><td>Kooperatif kuruluş ilanı</td><td>' . $k($p['ttsg_kelime_koop_kurulus']) . ' / kelime</td></tr>'
                . '<tr><td>Kooperatif ilanları</td><td>' . $k($p['ttsg_kelime_koop']) . ' / kelime</td></tr>'
                . '<tr><td>Gerçek kişi ticarete başlama ilanı</td><td>' . $t($p['ttsg_gercek_baslama']) . ' (maktu)</td></tr>'
                . '<tr><td>Kadın ve engelli girişimi kooperatiflerinin ilanları</td><td>Ücretsiz</td></tr>'
                . '<tr><td>Terk, re\'sen silme ve düzeltme ilanları</td><td>Ücretsiz</td></tr>');
        }
        $alt = Num::round2($p['asgari_ucret_brut'] * $p['oda_kayit_alt_orani'] / 100);
        $ust = Num::round2($p['asgari_ucret_brut'] * $p['oda_kayit_ust_orani'] / 100);
        // Açıklanmış ama dönemi yayına alınmamış yeni yıl asgari ücreti varsa o yılın aralığı ayrı satırdır
        $yeni = YeniYil::bekleyenYil('asgari_ucret_brut');
        $yeniBrut = $yeni === null ? 0.0 : (float) YeniYil::bekleyenle($yeni, static fn (): float => Tax::float('asgari_ucret_brut'));
        $yeniSatir = $yeni === null ? '' : '<tr><td>Oda kayıt ücreti, ' . $yeni . ' (' . (YeniYil::bekleyenKunye(['asgari_ucret_brut'], $yeni) === null
            ? 'asgari ücret açıklandı, Resmî Gazete yayımı bekleniyor' : '1 Ocak ' . $yeni . ' tarihinden itibaren') . ')</td><td>'
            . $t(Num::round2($yeniBrut * $p['oda_kayit_alt_orani'] / 100)) . ' – ' . $t(Num::round2($yeniBrut * $p['oda_kayit_ust_orani'] / 100)) . '</td></tr>';
        return $tablo('İstanbul Ticaret Odası hizmet ücretleri ' . $yil . ' (5174 s. K. md. 26)', $th(['Hizmet', 'Ücret']),
            '<tr><td>Kuruluş tasdik</td><td>' . $t($p['ito_kurulus_tasdik']) . '</td></tr>'
            . '<tr><td>Anonim, limited şirket ve kooperatif kuruluş defter tasdiki</td><td>' . $t($p['ito_defter_tasdik']) . '</td></tr>'
            . '<tr><td>Birleşme, bölünme, pay devri, sermaye artırımı, tür değişikliği (her biri)</td><td>' . $t($p['ito_islem_ucreti']) . '</td></tr>'
            . '<tr><td>İlan giderleri</td><td>' . $t($p['ito_ilan_gideri']) . '</td></tr>'
            . '<tr><td>Huzurda imza beyannamesi</td><td>' . $t($p['ito_imza_beyani']) . '</td></tr>'
            . '<tr><td>Oda kayıt ücreti (kanuni aralık, tüm odalar; 5174 md. 24/2)</td><td>' . $t($alt) . ' – ' . $t($ust) . '</td></tr>' . $yeniSatir);
    }

    // ---------------------------------------------------------------- Faiz ve zam tarihçeleri (eksik oran sayfaları, migration 0070)

    private static function dmy(string $iso): string
    {
        return substr($iso, 8, 2) . '.' . substr($iso, 5, 2) . '.' . substr($iso, 0, 4);
    }

    private static function bugun(): string
    {
        return Saat::bugun()->format('Y-m-d');
    }

    /** Puan farkı: "+2,50" / "−2,50" / "0" */
    private static function puan(float $v): string
    {
        $v = round($v, 4);
        return $v === 0.0 ? '0' : ($v > 0 ? '+' : '−') . Num::tl(abs($v));
    }

    private static function bekleniyor(): string
    {
        return '<span class="badge badge-warn">Bekleniyor</span>';
    }

    /** TCMB reeskont/avans oranları tarihçesi (yeniden eskiye); ileri tarihli satır işaretlenir. */
    public static function reeskontTarihce(): string
    {
        $rows = Tcmb::oranlar();
        if (!$rows) {
            return '';
        }
        $bugun = self::bugun();
        $h = '<table class="tbl tbl-oran tbl-reeskont"><caption>TCMB reeskont (iskonto) ve avans faiz oranları (yıllık)</caption><thead><tr>'
            . '<th scope="col">Yürürlük tarihi</th><th scope="col">Reeskont oranı</th><th scope="col">Avans faiz oranı</th>'
            . '<th scope="col">Değişim (puan)</th></tr></thead><tbody>';
        for ($i = count($rows) - 1; $i >= 0; $i--) {
            [$t, $r, $a] = $rows[$i];
            $prev = $rows[$i - 1] ?? null;
            $h .= '<tr><th scope="row">' . e(self::dmy($t)) . ($t > $bugun ? ' <small>(ilan edildi, henüz yürürlükte değil)</small>' : '') . '</th><td>'
                . e(self::pct($r)) . '</td><td>' . e(self::pct($a)) . '</td><td>' . e($prev === null ? '—' : self::puan($r - $prev[1])) . '</td></tr>';
        }
        return $h . '</tbody></table><p class="meta-line">Tablo, hesaplama araçlarının kullandığı güncel oranlardan üretilir; TCMB yeni oran '
            . 'ilan ettiğinde tabloya yeni satır eklenir. Reeskont oranı vadesine en çok 3 ay kalan senetler için uygulanır.</p>';
    }

    /** TCMB azami kredi kartı faiz oranları tarihçesi (yeniden eskiye): yürürlük, bitiş, dilim sınırları, akdi / gecikme. */
    public static function krediKartiTarihce(): string
    {
        $rows = \App\Tools\Kredikarti\Calculator::parametreler(static fn (string $k, string $d): string => Tax::get($k, $d))['oran'];
        if (!$rows) {
            return '';
        }
        $bugun = self::bugun();
        $h = '<table class="tbl tbl-oran tbl-kredikarti"><caption>TCMB azami kredi kartı faiz oranları tarihçesi (aylık, TL; akdi / gecikme)</caption><thead><tr>'
            . '<th scope="col">Yürürlük</th><th scope="col">Bitiş</th><th scope="col">Dilim sınırları</th><th scope="col">1. dilim</th>'
            . '<th scope="col">2. dilim</th><th scope="col">3. dilim</th></tr></thead><tbody>';
        $n = count($rows);
        for ($i = $n - 1; $i >= 0; $i--) {
            $r = $rows[$i];
            $son = isset($rows[$i + 1]) ? self::dmy((new \DateTimeImmutable($rows[$i + 1][0]))->modify('-1 day')->format('Y-m-d')) : '—';
            $h .= '<tr><th scope="row">' . e(self::dmy($r[0])) . ($r[0] > $bugun ? ' <small>(henüz yürürlükte değil)</small>' : '') . '</th><td>' . e($son)
                . '</td><td>' . e(Num::tl($r[1], 0) . ' / ' . Num::tl($r[2], 0) . ' TL') . '</td>';
            for ($d = 1; $d <= 3; $d++) {
                $h .= '<td>' . e(self::pct($r[1 + $d * 2]) . ' / ' . self::pct($r[2 + $d * 2])) . '</td>';
            }
            $h .= '</tr>';
        }
        return $h . '</tbody></table><p class="meta-line">Dilimler ekstredeki dönem borcuna göredir: 1. dilim alt sınırın altı, 2. dilim iki sınır arası, '
            . '3. dilim üst sınırın üstü (kurumsal kartlarda her zaman 3. dilim). Satır yalnız oran değiştiğinde eklenir; TCMB oranları her ay yeniden '
            . 'ilan eder, değişmeyen aylar önceki satırın süresi içindedir. Tablo, hesaplama araçlarının kullandığı güncel oranlardan üretilir.</p>';
    }

    /** Kanuni faiz tarihçesi satırının dayanağı (yürürlük tarihine göre); türetilmiş yarıyıllar ayrıca yazılır. */
    private const YASAL_DAYANAK = [
        '2005-05-01' => '5335 s.K. md. 31 ile değişik 3095 md. 1',
        '2006-01-01' => 'Bakanlar Kurulu Kararı (3095 md. 1)',
        '2024-06-01' => 'Cumhurbaşkanı Kararı 8485',
        '2026-07-31' => '7589 s.K. (RG 31.07.2026): 31.12.2025 reeskont oranının %80\'i',
    ];

    /**
     * Kanuni faiz dönemleri: [başlangıç, oran|null (kesinleşmemiş), dayanak], eskiden yeniye; bu yıl ve gelecek yıl dahil.
     * @return array<int, array{0:string,1:?float,2:string}>
     */
    public static function yasalFaizDonemleri(): array
    {
        $Y = \App\Tools\Yasalfaiz\Calculator::class;
        $bugun = self::bugun();
        $yasal = $Y::yasalTarihce(Tax::get('yasal_faiz_tarihcesi', $Y::DEFAULT_YASAL));
        $d = $Y::yasalDonemler($yasal, Tcmb::oranlar(), (int) substr($bugun, 0, 4) + 1, $bugun);
        $out = [];
        foreach ($d as [$bas, $oran, $tahmini, ]) {
            $tureyen = !isset(array_column($yasal, 1, 0)[$bas]);
            $son = $out[count($out) - 1] ?? null;
            if ($son !== null && !$tahmini && $son[1] !== null && abs($son[1] - $oran) < 1e-9) {
                continue; // oran değişmemiş yarıyıl
            }
            $y = (int) substr($bas, 0, 4);
            $dayanak = $tureyen
                ? '7589 s.K. kuralı: ' . (substr($bas, 5, 2) === '01' ? '31.12.' . ($y - 1) : '30.06.' . $y) . ' reeskont oranının %80\'i'
                : (self::YASAL_DAYANAK[$bas] ?? '3095 md. 1');
            $out[] = [$bas, $tahmini ? null : (float) $oran, $dayanak];
        }
        return $out;
    }

    /** Kanuni faiz oranları (yeniden eskiye); kesinleşmemiş yarıyıl "Bekleniyor". */
    public static function yasalFaiz(): string
    {
        $rows = self::yasalFaizDonemleri();
        if (!$rows) {
            return '';
        }
        $h = '<table class="tbl tbl-oran tbl-yasal-faiz"><caption>Kanuni (yasal) faiz oranları (yıllık, 3095 s.K. md. 1)</caption><thead><tr>'
            . '<th scope="col">Başlangıç</th><th scope="col">Yıllık oran</th><th scope="col">Dayanak</th></tr></thead><tbody>';
        for ($i = count($rows) - 1; $i >= 0; $i--) {
            [$bas, $oran, $dayanak] = $rows[$i];
            $h .= '<tr><th scope="row">' . e(self::dmy($bas)) . '</th><td>' . ($oran === null ? self::bekleniyor() : e(self::pct($oran)))
                . '</td><td>' . e($dayanak) . '</td></tr>';
        }
        return $h . '</tbody></table><p class="meta-line">2027 ve sonraki yarıyıllar 3095 sayılı Kanun md. 1 kuralıyla TCMB reeskont tarihçesinden '
            . 'türetilir; esas alınan gün (31 Aralık / 30 Haziran) gelmeden oran gösterilmez.</p>';
    }

    /** Ticari temerrüt (avans) faizi, 3095 md. 2/2 altı aylık kuralı: 2020'den gelecek yıla (yıl başına satır, yeniden eskiye). */
    public static function ticariFaiz(): string
    {
        $Y = \App\Tools\Yasalfaiz\Calculator::class;
        $bugun = self::bugun();
        $rows = $Y::ticariTablo(Tcmb::oranlar(), 2020, (int) substr($bugun, 0, 4) + 1, $bugun);
        if (!$rows) {
            return '';
        }
        $h = '<table class="tbl tbl-oran tbl-ticari-faiz"><caption>Ticari temerrüt (avans) faizi, 3095 s.K. md. 2/2 altı aylık kuralı (yıllık)</caption><thead><tr>'
            . '<th scope="col">Yıl</th><th scope="col">Ocak–Haziran</th><th scope="col">Temmuz–Aralık</th></tr></thead><tbody>';
        foreach (array_reverse($rows) as $r) {
            $h .= '<tr><th scope="row">' . (int) $r['yil'] . '</th><td>' . ($r['t1'] ? self::bekleniyor() : e(self::pct($r['h1']))) . '</td><td>'
                . ($r['t2'] ? self::bekleniyor() : e(self::pct($r['h2']))) . '</td></tr>';
        }
        return $h . '</tbody></table><p class="meta-line">Oran, önceki yılın 31 Aralık günü TCMB avans faiz oranıdır; 30 Haziran oranı bundan 5 puan veya daha '
            . 'çok farklıysa yılın ikinci yarısında 30 Haziran oranı uygulanır. Avans oranı kanuni faizden düşükse kanuni faiz uygulanır.</p>';
    }

    /**
     * Ocak/Temmuz zam dönemleri (2024-01'den, SSK oranı bilinen son dönemden bir sonrakine kadar; eskiden yeniye):
     *  - ssk: SSK/Bağ-Kur artışı = önceki yarıyılın 6 aylık TÜFE değişimi (emeklizam_tufe_YYYY_n; boşsa enflasyon_tufe_tablosu'ndan)
     *  - tsz: memur toplu sözleşme oranı (memurzam_toplu_sozlesme; yoksa null)
     *  - memur: memur ve memur emeklisi toplam artışı — iki dönemin aylık katsayısı varsa katsayı oranı ('katsayi'), yoksa toplu
     *    sözleşme + enflasyon farkı formülü ('hesap'; App\Tools\Memurzam\Calculator ile aynı), hiçbiri yoksa null
     *  - fark: enflasyon farkı = (1 + memur) / (1 + tsz) − 1 (tsz biliniyorsa)
     * @return array<int, array{donem:string, ad:string, veri:string, ssk:?float, tsz:?float, fark:?float, memur:?float, kaynak:?string}>
     */
    public static function zamDonemleri(): array
    {
        $M = \App\Tools\Memurzam\Calculator::class;
        $tufe = self::tufeTablosu();
        $tsz = $M::topluSozlesme();
        $kat = [];
        foreach (self::memurKatsayilari() as $r) {
            $kat[substr($r[0], 0, 7)] = $r[1];
        }
        $param = static function (string $k): ?float {
            $v = str_replace(',', '.', trim(Tax::get($k, '')));
            return is_numeric($v) ? (float) $v : null;
        };
        // Önceki yarıyılın 6 aylık TÜFE değişimi: parametre (TÜİK ilanı) öncelikli, yoksa endeks oranı (2 hane)
        $alti = static function (string $donem, string $onek) use ($param, $tufe, $M): ?float {
            $v = $param($onek . $M::yariYil($donem));
            if ($v !== null) {
                return $v;
            }
            $son = Yiufe::addMonths($donem, -1);
            $bas = Yiufe::addMonths($donem, -7);
            return isset($tufe[$son], $tufe[$bas]) && $tufe[$bas] > 0 ? round(($tufe[$son] / $tufe[$bas] - 1) * 100 + 1e-9, 2) : null;
        };
        $out = [];
        for ($p = '2024-01'; ; $p = Yiufe::addMonths($p, 6)) {
            $ssk = $alti($p, 'emeklizam_tufe_');
            $enf = $alti($p, 'memurzam_enflasyon_');
            $once = $M::oncekiDonem($p);
            $memur = null;
            $kaynak = null;
            if (isset($kat[$p], $kat[$once])) {
                $memur = round(($kat[$p] / $kat[$once] - 1) * 100 + 1e-9, 2);
                $kaynak = 'katsayi';
            } elseif ($enf !== null && isset($tsz[$p], $tsz[$once])) {
                $f = max(0.0, round(((1 + $enf / 100) / (1 + $tsz[$once] / 100) - 1) * 100 + 1e-9, 2));
                $memur = round(((1 + $f / 100) * (1 + $tsz[$p] / 100) - 1) * 100 + 1e-9, 2);
                $kaynak = 'hesap';
            }
            $t = $tsz[$p] ?? null;
            $out[] = ['donem' => $p, 'ad' => $M::donemAdi($p), 'veri' => Yiufe::label(Yiufe::addMonths($p, -1)), 'ssk' => $ssk !== null ? max(0.0, $ssk) : null,
                'tsz' => $t, 'fark' => $memur !== null && $t !== null ? max(0.0, round(((1 + $memur / 100) / (1 + $t / 100) - 1) * 100 + 1e-9, 2)) : null,
                'memur' => $memur, 'kaynak' => $kaynak];
            if ($ssk === null || $p >= '2100-01') {
                break; // SSK oranı bilinmeyen ilk dönem: "Bekleniyor" satırı olarak son satır
            }
        }
        return $out;
    }

    /** Emekli ve memur zam oranları tablosu (yeniden eskiye; ilk satır sıradaki, açıklanmamış dönem). */
    public static function zamTarihce(): string
    {
        $rows = self::zamDonemleri();
        $h = '<table class="tbl tbl-oran tbl-zam"><caption>Emekli ve memur zam oranları (Ocak ve Temmuz dönemleri)</caption><thead><tr>'
            . '<th scope="col">Dönem</th><th scope="col">SSK ve Bağ-Kur emeklisi (6 aylık TÜFE)</th><th scope="col">Memur toplu sözleşme</th>'
            . '<th scope="col">Enflasyon farkı</th><th scope="col">Memur ve memur emeklisi toplam</th></tr></thead><tbody>';
        $yildiz = false;
        foreach (array_reverse($rows) as $r) {
            $memur = '—';
            if ($r['memur'] !== null) {
                $memur = e(self::pct($r['memur'])) . ($r['kaynak'] === 'hesap' ? '*' : '');
                $yildiz = $yildiz || $r['kaynak'] === 'hesap';
            } elseif ($r['tsz'] !== null && $r['ssk'] === null) {
                $memur = self::bekleniyor() . ' <small>(en az ' . e(self::pct($r['tsz'])) . ')</small>';
            }
            $h .= '<tr><th scope="row">' . e($r['ad']) . '</th><td>' . ($r['ssk'] === null ? self::bekleniyor() : e(self::pct($r['ssk'])))
                . '</td><td>' . ($r['tsz'] === null ? '—' : e(self::pct($r['tsz']))) . '</td><td>'
                . ($r['fark'] !== null ? e(self::pct($r['fark'])) : ($r['tsz'] !== null && $r['ssk'] === null ? self::bekleniyor() : '—')) . '</td><td>' . $memur . '</td></tr>';
        }
        $not = 'SSK ve Bağ-Kur sütunu önceki altı ayın TÜFE değişimidir (Ocak artışında Temmuz–Aralık, Temmuz artışında Ocak–Haziran). '
            . 'Memur sütunu memur aylık katsayısındaki artıştır; toplu sözleşme oranı yalnız 8. Dönem (2026–2027) için tabloda yer alır.';
        if ($yildiz) {
            $not .= ' * Katsayı genelgesi henüz tabloya işlenmemiş dönem: toplu sözleşme ve enflasyon farkıyla hesaplanmıştır.';
        }
        return $h . '</tbody></table><p class="meta-line">' . e($not) . '</p>';
    }
}
