<?php
declare(strict_types=1);

namespace App\Core;

use App\Tools\Maas\Bordro;

/**
 * Oran sayfalarındaki canlı tablolar: içerikte `{{tablo:ad}}` yazılan yere parametrelerden üretilen tablo basılır.
 * Sütunlar dönem yıllarıdır (temel yıl … en az bir sonraki yıl). Yayında olmayan yıl "Bekleniyor" görünür; taslak
 * değerler hiçbir zaman gösterilmez. Değerler Yönetim → Parametre dönemleri'nden yayına alındığı an tablo kendiliğinden dolar.
 * Üretilen HTML yalnızca sabit metin + e()'li değerlerdir (HtmlSanitizer'dan önce uygulanır).
 */
final class RateWidgets
{
    public const NAMES = ['asgari-ucret', 'gv-ucret', 'gv-diger', 'sgk-sinirlar', 'kidem-tavani', 'gecikme-zammi', 'damga-stopaj', 'kira-artis', 'yiufe',
        'amortisman', 'hesap-plani', 'tufe', 'defter-hadleri', 'fatura-siniri', 'damga-1', 'parametreler',
        'ts-harclar', 'ts-belge', 'ts-ttsg', 'ts-oda', 'kredikarti', 'doviz-kurlari', 'kidem-tavan-donem',
        'zam-tablosu-2027', 'zam-gunlugu-2027', 'mtv-2027', 'harc-2027', 'resmi-tatiller-2027', 'degisiklik-gunlugu'];

    /**
     * Yıllı tablolar (ad-YYYY; yıl adın içinde, sayfa o yılı konu edinir): yeni yılın zam ve oran tablosu, değişiklik günlüğü, MTV ve
     * harç tutarları (App\Core\YeniYil), resmî tatiller (App\Core\ResmiTatiller). NAMES'teki yıl örnektir; her yıl yazılabilir.
     */
    private const YILLI = '/^(zam-tablosu|zam-gunlugu|mtv|harc|resmi-tatiller)-(20\d\d)$/';

    /** Yıllık tablonun üstünde yeni yıl durumunu gösteren kalem (YeniYil::durumHtml): açıklanmadıysa ne zaman ve nasıl işleneceği. */
    private const YIL_DURUMU = ['asgari-ucret' => 'asgari-ucret', 'sgk-sinirlar' => 'sgk', 'gv-ucret' => 'gelir-vergisi'];

    /**
     * Sayfanın HTTP önbellek üst sınırı (sn; null = varsayılan). {{tablo:doviz-kurlari}} TCMB'ye ulaşamayıp önbellekteki son kuru
     * ya da hata notunu bastığında kısaltılır: vekil sunucu/tarayıcı bayat tabloyu 5 dakika tutmasın (PageController uygular).
     */
    public static ?int $onbellekSiniri = null;
    /** {{tablo:doviz-kurlari}} için kısa önbellek süresi (TCMB'ye ulaşılamadığında). */
    public const KISA_ONBELLEK = 60;
    /**
     * Yıl başında yeniden belirlenen tablolar ve o yılın sütununu dolduran ANAHTARLAR: bir yılın sütunu yalnızca bu anahtarların
     * o yıl içinde yayındaki kaydı varsa dolar (aksi hâlde önceki yılın değeri yeni yıl gibi görünürdü); yoksa "Bekleniyor".
     * Anahtarların değeri açıklanmış ama dönemi yayına alınmamışsa sütun açıklanan değerden dolar ve bunu not eder (YeniYil::bekleyenGun).
     * Listede olmayan tablolar (gecikme zammı, stopaj) yıllık değil: tek "Güncel" sütun, bugün yürürlükteki değerler.
     */
    private const ANNUAL = [
        'asgari-ucret' => ['asgari_ucret_brut'],
        'gv-ucret' => ['gv_tarife_ucret'],
        'gv-diger' => ['gv_tarife_diger'],
        'sgk-sinirlar' => ['asgari_ucret_brut'],
        'kidem-tavani' => ['kidem_tavani_1'],
    ];

    /**
     * Metin içi canlı değer ad alanları ({{ad-alani:anahtar}}). Değerler yalnızca parametrelerden (Tax) okunur, Türkçe sayı/tarih
     * biçimiyle ve e() ile kaçışlanarak basılır; otomatik güncelleme (OG) bir parametreyi değiştirip önbelleği temizlediğinde
     * (Depo::onbellekTemizle) sayfa metni de bir sonraki istekte yeni değeri gösterir. Örnek: "%{{kira:oran}}" → "%31,23".
     * Sonek uyumu: Türkçe ek sayıya göre değiştiği için yer tutucudan sonra ek yazılmaz ("%{{kira:oran}}'tür" değil, "oran: %{{kira:oran}}").
     *  - deger:<parametre>       bugün yürürlükteki sayısal parametre ("3,2"); sayı değilse boş + günlük
     *  - tufe:son-ay|son-deger|aylik|yillik|sonraki-ay|sonraki-tarih          (OranTablolari::tufeDeger)
     *  - tufe:yayim-YYYY-AA                                                    o ayın verisinin beklenen yayım günü (Yiufe::beklenenYayim)
     *  - yiufe:son-ay|son-deger|yillik|sonraki-ay|sonraki-tarih                (Yiufe)
     *  - kira:oran|veri-ay|ilan|uygulama-ay|sonraki-veri-ay|sonraki-uygulama-ay|sonraki-tarih   (kira_artis_tablosu son satırı)
     *  - reeskont:oran|avans|baslangic|onceki-oran|onceki-avans|onceki-baslangic (tcmb_reeskont_avans_tarihcesi, bugün yürürlükteki satır
     *                                                                          ve bir öncekisi)
     *  - kredikarti:baslangic|sinir-1|sinir-2|akdi-1..3|gecikme-1..3           (kredikarti_oran_tarihcesi, bugün yürürlükteki satır)
     *  - gecikme:oran|baslangic|onceki-oran|onceki-baslangic                   (gecikmezammi_oran_tarihcesi, bugün yürürlükteki satır)
     *  - yasalfaiz:oran|baslangic|onceki-oran|ticari|sonraki-gun               (kanuni faiz dönemleri ve ticari temerrüt faizi; OranTablolari)
     *  - zam:son-donem|ssk-oran|memur-oran|memur-fark|memur-tsz|sonraki-donem|sonraki-veri-ay|sonraki-tarih|sonraki-tsz|sonraki-esik|
     *        en-dusuk|en-dusuk-donem                                           (OranTablolari::zamDonemleri; emeklizam_en_dusuk_*)
     *  - yeniyil:aciklanan-YYYY|toplam-YYYY|durum-|ozet-|kayit-|arac-<kalem>-YYYY   yılın zam ve oran kalemlerinden açıklananlar; ozet: yıl durumu
     *  - yeniyil:noter-ucreti-YYYY|defter-tasdik-YYYY   noter araçlarının hangi yılın tarifesiyle hesapladığı
     *                                                                          cümlesi (YeniYil::metin)
     * Bilinmeyen ad alanı/anahtar ya da çözülemeyen değer: boş metin + hata günlüğü (yer tutucu sayfada çiğ görünmez).
     */
    public const METIN = ['deger', 'tufe', 'yiufe', 'kira', 'reeskont', 'kredikarti', 'gecikme', 'yasalfaiz', 'zam', 'yeniyil'];

    public static function apply(string $html): string
    {
        if (!str_contains($html, '{{')) {
            return $html;
        }
        $html = (string) preg_replace_callback('/\{\{\s*([a-z_]+):([a-z0-9_-]+)\s*\}\}/', static function ($m): string {
            if ($m[1] === 'tablo') {
                return $m[0]; // aşağıda (HTML tablo)
            }
            try {
                $v = self::metin($m[1], $m[2]);
            } catch (\Throwable $e) {
                $v = null;
            }
            if ($v === null || $v === '') {
                Logger::error('İçerik yer tutucusu çözülemedi', ['yer_tutucu' => mb_substr($m[0], 0, 80)]);
                return '';
            }
            return e($v);
        }, $html);
        if (!str_contains($html, '{{tablo:')) {
            return $html;
        }
        return (string) preg_replace_callback('/\{\{\s*tablo:([a-z0-9-]+)\s*\}\}/', static function ($m): string {
            try {
                return self::sayiHucreleri(self::render($m[1]));
            } catch (\Throwable $e) {
                Logger::error('Oran tablosu üretilemedi', ['tablo' => $m[1], 'hata' => $e->getMessage()]);
                return '';
            }
        }, $html);
    }

    /**
     * Tablo hücrelerinden kısa sayı/tarih olanlara "n" sınıfı ekler (CSS: .tbl-oran td.n bölünmez; metin hücreleri sarılır).
     * Ölçüt: tek satır (br yok), etiketsiz metin en çok 24 karakter ve 3 sözcük, en az bir rakam, ";" ve 6+ harfli sözcük yok ("%27,83", "30.000,00 TL", "binde 9,48",
     * "01.12.2026", "Sıra No 1"). Böylece dar ekranda oran tabloları metin sütunlarını sararak makul genişlikte kalır.
     */
    public static function sayiHucreleri(string $html): string
    {
        return (string) preg_replace_callback('/<td(\s[^>]*)?>(.*?)<\/td>/s', static function (array $m): string {
            if (preg_match('/<br|<p|<li/i', $m[2])) {
                return $m[0]; // çok satırlı hücre (ör. dayanak + kaynak) sayı hücresi değildir
            }
            $t = trim(html_entity_decode(strip_tags($m[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            // "—" / "-" (boş değer) de kısa hücredir; " / " ile eşlenmiş çift değer ("%3,08 / %3,38") eğik çizgide sarılabilsin diye işaretlenmez
            $kisa = in_array($t, ['—', '–', '-'], true);
            if (!$kisa && ($t === '' || mb_strlen($t) > 24 || !preg_match('/\d/', $t) || preg_match('/\p{L}{6,}/u', $t) || str_contains($t, ' / ') || str_contains($t, ';')
                || count(preg_split('/\s+/u', $t) ?: []) > 3)) {
                return $m[0];
            }
            $at = $m[1] ?? '';
            if (preg_match('/\bclass="([^"]*)"/', $at)) {
                $at = (string) preg_replace('/\bclass="([^"]*)"/', 'class="$1 n"', $at, 1);
            } else {
                $at .= ' class="n"';
            }
            return '<td' . $at . '>' . $m[2] . '</td>';
        }, $html);
    }

    /**
     * SSS listesinde (soru + cevap) yer tutucuları çözer: sayfa SSS'si ve FAQPage JSON-LD aynı çözülmüş metni kullanır.
     * @param array<int, mixed> $faq
     * @return array<int, array{q:string,a:string}>
     */
    public static function faq(array $faq): array
    {
        $out = [];
        foreach ($faq as $f) {
            if (!is_array($f)) {
                continue;
            }
            $q = (string) ($f['q'] ?? '');
            // Soru düz metindir (e() ile basılır): çözülen değer kaçışsız kalmalı
            $q = str_contains($q, '{{') ? html_entity_decode(self::apply($q), ENT_QUOTES | ENT_HTML5, 'UTF-8') : $q;
            $out[] = ['q' => $q, 'a' => self::apply((string) ($f['a'] ?? ''))] + $f;
        }
        return $out;
    }

    /** Tek bir metin yer tutucusunun düz değeri; bilinmiyorsa null. */
    public static function metin(string $ns, string $key): ?string
    {
        $bugun = Saat::bugun()->format('Y-m-d');
        $tarih = static fn (string $iso): string => (new \DateTimeImmutable($iso))->format('d.m.Y');
        switch ($ns) {
            case 'deger':
                if (!self::degerIzinli($key)) {
                    return null; // yalnız Yıllık Parametreler (sgroup 'parametreler'); site/gizli/iletişim ayarları içerikte okunamaz
                }
                $v = str_replace(',', '.', Tax::getAt($key, Saat::bugun()));
                return is_numeric($v) ? Num::format((float) $v) : null;
            case 'tufe':
                // yayim-YYYY-AA: o ayın TÜFE (ve Yİ-ÜFE; aynı bülten) verisinin BEKLENEN yayım günü — Yiufe::beklenenYayim (izleyen ayın 3'ü,
                // hafta sonuysa pazartesi; resmî tatil ve TÜİK takvimi dikkate alınmaz → metinde "beklenen" niteliğiyle kullanılır)
                if (preg_match('/^yayim-(\d{4})-(0[1-9]|1[0-2])$/', $key, $ym)) {
                    return $tarih(Yiufe::beklenenYayim($ym[1] . '-' . $ym[2]));
                }
                return OranTablolari::tufeDeger($key) ?: null;
            case 'yiufe':
                $son = Yiufe::son();
                $next = Yiufe::addMonths($son['ay'], 1);
                return match ($key) {
                    'son-ay' => Yiufe::label($son['ay']),
                    'son-deger' => Num::tl($son['endeks']),
                    // 12 ay önceki aya göre değişim, TÜFE ile aynı biçim ("%27,05"); önceki yılın ayı tabloda yoksa çözülemez
                    'yillik' => ($o = Yiufe::get(Yiufe::addMonths($son['ay'], -12))) !== null ? '%' . Num::tl(Yiufe::degisim($o, $son['endeks'])) : null,
                    'sonraki-ay' => Yiufe::label($next),
                    'sonraki-tarih' => $tarih(Yiufe::beklenenYayim($next)),
                    default => null,
                };
            case 'kira':
                $t = \App\Tools\Kiraartis\Calculator::table();
                if (!$t) {
                    return null;
                }
                $son = $t[count($t) - 1];
                $sonrakiKira = \App\Tools\Kiraartis\Calculator::addMonths($son['kira'], 1);
                return match ($key) {
                    'oran' => Num::tl($son['oran']),
                    'veri-ay' => \App\Tools\Kiraartis\Calculator::label($son['veri']),
                    'ilan' => $son['bulten'] !== null ? $tarih($son['bulten']) : null,
                    'uygulama-ay' => \App\Tools\Kiraartis\Calculator::label($son['kira']),
                    'sonraki-veri-ay' => \App\Tools\Kiraartis\Calculator::label($son['kira']),
                    'sonraki-uygulama-ay' => \App\Tools\Kiraartis\Calculator::label($sonrakiKira),
                    'sonraki-tarih' => $tarih(\App\Tools\Kiraartis\Calculator::expectedBulletin($sonrakiKira)),
                    default => null,
                };
            case 'reeskont':
                $gecerli = array_values(array_filter(Tcmb::oranlar(), static fn ($r) => $r[0] <= $bugun));
                $s = str_starts_with($key, 'onceki-') ? ($gecerli[count($gecerli) - 2] ?? null) : ($gecerli[count($gecerli) - 1] ?? null);
                if ($s === null) {
                    return null;
                }
                return match ($key) {
                    'oran', 'onceki-oran' => Num::tl($s[1]),
                    'avans', 'onceki-avans' => Num::tl($s[2]),
                    'baslangic', 'onceki-baslangic' => $tarih($s[0]),
                    default => null,
                };
            case 'yasalfaiz':
                $d = array_values(array_filter(OranTablolari::yasalFaizDonemleri(), static fn ($r) => $r[0] <= $bugun && $r[1] !== null));
                $n = count($d);
                if ($key === 'ticari') {
                    $y = (int) substr($bugun, 0, 4);
                    $t = \App\Tools\Yasalfaiz\Calculator::ticariTablo(Tcmb::oranlar(), $y, $y, $bugun)[0] ?? null;
                    $v = $t === null ? null : ((int) substr($bugun, 5, 2) <= 6 ? $t['h1'] : $t['h2']);
                    // 3095 md. 2/2: avans oranı kanuni faizden düşükse kanuni faiz
                    return $v === null || $n === 0 ? null : Num::format(max($v, (float) $d[$n - 1][1]));
                }
                if ($key === 'sonraki-gun') {
                    // Bir sonraki oranı belirleyecek gün: 30 Haziran ya da 31 Aralık
                    return (int) substr($bugun, 5, 2) <= 6 && substr($bugun, 5, 5) !== '06-30' ? '30.06.' . substr($bugun, 0, 4) : '31.12.' . substr($bugun, 0, 4);
                }
                $sec = match ($key) {
                    'oran', 'baslangic' => $d[$n - 1] ?? null,
                    'onceki-oran' => $d[$n - 2] ?? null,
                    default => null,
                };
                return $sec === null ? null : ($key === 'baslangic' ? $tarih($sec[0]) : Num::format((float) $sec[1]));
            case 'zam':
                if ($key === 'en-dusuk') {
                    $v = str_replace(',', '.', Tax::get('emeklizam_en_dusuk_aylik', ''));
                    return is_numeric($v) ? Num::tl((float) $v, abs((float) $v - round((float) $v)) < 0.005 ? 0 : 2) : null;
                }
                if ($key === 'en-dusuk-donem') {
                    $v = trim(Tax::get('emeklizam_en_dusuk_donem', ''));
                    return $v !== '' ? $v : null;
                }
                $z = OranTablolari::zamDonemleri();
                $bilinen = array_values(array_filter($z, static fn ($r) => $r['ssk'] !== null));
                $son = $bilinen[count($bilinen) - 1] ?? null;
                $sonraki = $z[count($z) - 1] ?? null;
                if ($sonraki !== null && $sonraki['ssk'] !== null) {
                    $sonraki = null; // zamDonemleri her zaman bilinmeyen dönemle biter; değilse (2100 sınırı) yok
                }
                $pct = static fn (?float $v): ?string => $v === null ? null : Num::format($v);
                return match ($key) {
                    'son-donem' => $son['ad'] ?? null,
                    'ssk-oran' => $pct($son['ssk'] ?? null),
                    'memur-oran' => $pct($son['memur'] ?? null),
                    'memur-fark' => $pct($son['fark'] ?? null),
                    'memur-tsz' => $pct($son['tsz'] ?? null),
                    'sonraki-donem' => $sonraki['ad'] ?? null,
                    'sonraki-veri-ay' => $sonraki['veri'] ?? null,
                    'sonraki-tarih' => $sonraki !== null ? $tarih(Yiufe::beklenenYayim(Yiufe::addMonths($sonraki['donem'], -1))) : null,
                    'sonraki-tsz' => $pct($sonraki['tsz'] ?? null),
                    'sonraki-esik' => $sonraki !== null ? $pct(\App\Tools\Memurzam\Calculator::topluSozlesme()[\App\Tools\Memurzam\Calculator::oncekiDonem($sonraki['donem'])] ?? null) : null,
                    default => null,
                };
            case 'kredikarti':
                $s = self::krediKartiSatirlari($bugun)[0] ?? null;
                if ($s === null) {
                    return null;
                }
                if (preg_match('/^(akdi|gecikme)-([1-3])$/', $key, $k)) {
                    return Num::tl($s[($k[1] === 'akdi' ? 1 : 2) + (int) $k[2] * 2]);
                }
                return match ($key) {
                    'baslangic' => $tarih($s[0]),
                    'sinir-1' => Num::tl($s[1], 0),
                    'sinir-2' => Num::tl($s[2], 0),
                    default => null,
                };
            case 'gecikme':
                $r = \App\Tools\Gecikmezammi\Calculator::rates(Tax::get('gecikmezammi_oran_tarihcesi', \App\Tools\Gecikmezammi\Calculator::DEFAULT_TARIHCE));
                $r = array_values(array_filter($r, static fn ($x) => $x[0] <= $bugun));
                $n = count($r);
                $sec = match ($key) {
                    'oran', 'baslangic' => $r[$n - 1] ?? null,
                    'onceki-oran', 'onceki-baslangic' => $r[$n - 2] ?? null,
                    default => null,
                };
                if ($sec === null) {
                    return null;
                }
                return str_ends_with($key, 'oran') ? Num::format($sec[1]) : $tarih($sec[0]);
        }
        if ($ns === 'yeniyil') {
            return YeniYil::metin($key);
        }
        // /oranlar kart değeri ek ad alanları (asgari, sgk, kidem, ydo, gv, memur, defter; CardValue)
        return in_array($ns, CardValue::METIN, true) ? CardValue::metin($ns, $key) : null;
    }

    /**
     * {{deger:x}} ile okunabilecek anahtarlar dışında bilinçli izin listesi (Yıllık Parametreler grubunda olmayan ama içerikte
     * gösterilmesi istenen sayısal ayar). Şimdilik boş: içeriklerde kullanılan tüm anahtarlar 'parametreler' grubundadır.
     */
    public const DEGER_IZINLI = [];
    /** @var array<string, string>|null settings anahtar => grup (istek başına bir sorgu) */
    private static ?array $gruplar = null;

    /**
     * {{deger:x}} yalnız Yıllık Parametreler'i okur: settings satırı sgroup = 'parametreler' olan anahtar, satırı henüz
     * eklenmemiş kod parametresi (Tax::DEFAULTS / araç meta.php 'settings') ya da DEGER_IZINLI. Diğer gruplar (genel, gizli, iletişim,
     * e-posta, güvenlik, analitik, e-Arşiv…) içerik yazarı tarafından sayfaya basılamaz (ör. WhatsApp numarası, saklama süreleri).
     */
    public static function degerIzinli(string $key): bool
    {
        if (in_array($key, self::DEGER_IZINLI, true)) {
            return true;
        }
        $key = Tax::ALIASES[$key] ?? $key;
        if (self::$gruplar === null) {
            self::$gruplar = [];
            try {
                foreach (Database::instance()->fetchAll('SELECT skey, sgroup FROM settings') as $r) {
                    self::$gruplar[(string) $r['skey']] = (string) $r['sgroup'];
                }
            } catch (\Throwable) {
                // veritabanı yok: yalnız kod parametreleri
            }
        }
        if (isset(self::$gruplar[$key])) {
            return self::$gruplar[$key] === 'parametreler';
        }
        return array_key_exists($key, Tax::DEFAULTS) || Tax::metaDefault($key) !== null;
    }

    /** Testler: grup ve veri tarihi önbelleklerini sıfırla. */
    public static function flush(): void
    {
        self::$gruplar = null;
        self::$veriTarihleri = null;
    }

    /** @var array<string, string>|null parametre anahtarı => verinin en yeni yazım zamanı (istek başına iki sorgu) */
    private static ?array $veriTarihleri = null;

    /**
     * İçeriğin yer tutucularla ({{kira:oran}}, {{tablo:yiufe}} …) çektiği verinin en yeni yazım tarihi; yer tutucu yoksa null
     * Otomatik güncelleme (OG) ve yönetim paneli parametreyi değiştirince settings.updated_at ya da yayındaki
     * param_values.updated_at ilerler; sayfa metni (pages.updated_at) değişmez. Oran sayfasının görünür "Son güncelleme" tarihi,
     * JSON-LD dateModified ve sitemap lastmod bu tarihle metin tarihinin en yenisidir (PageController::modified).
     * Yalnız sayfanın gerçekten okuduğu anahtarlar sayılır (dataKeys; sahte tazelik yok). Panel ayarı yalnız değer değişince yazılır.
     */
    public static function dataDate(string $content): ?string
    {
        $keys = self::dataKeys($content);
        if (!$keys) {
            return null;
        }
        if (self::$veriTarihleri === null) {
            self::$veriTarihleri = [];
            try {
                $db = Database::instance();
                foreach ($db->fetchAll('SELECT skey, updated_at FROM settings WHERE updated_at IS NOT NULL') as $r) {
                    self::$veriTarihleri[(string) $r['skey']] = (string) $r['updated_at'];
                }
                foreach ($db->fetchAll("SELECT skey, MAX(updated_at) AS u FROM param_values WHERE status = 'yayinda' AND updated_at IS NOT NULL GROUP BY skey") as $r) {
                    $k = (string) $r['skey'];
                    if (!isset(self::$veriTarihleri[$k]) || (string) $r['u'] > self::$veriTarihleri[$k]) {
                        self::$veriTarihleri[$k] = (string) $r['u'];
                    }
                }
            } catch (\Throwable) {
                // veritabanı yok / tablo henüz yok: veri tarihi bilinmiyor
            }
        }
        $d = [];
        foreach ($keys as $k) {
            $v = self::$veriTarihleri[$k] ?? '';
            if ($v !== '' && strtotime($v) !== false) {
                $d[] = $v;
            }
        }
        return $d ? max($d) : null;
    }

    /**
     * İçerikteki yer tutucuların okuduğu parametre anahtarları (sıralı). Elle eşleme tablosu yok: yer tutucular Tax::izle altında
     * çözülür ve okunan anahtarlar kaydedilir (dinamik anahtarlar dahil). Sonuç yer tutucu kümesine göre önbelleklenir (1 gün;
     * OG önbelleği temizleyince yeniden üretilir) — sitemap her sayfayı yeniden çözmez. {{tablo:doviz-kurlari}} parametre okumaz
     * ve TCMB'ye ağ isteği yapar; izden çıkarılır.
     * @return string[]
     */
    public static function dataKeys(string $content): array
    {
        if (!str_contains($content, '{{') || !preg_match_all('/\{\{\s*([a-z_]+):([a-z0-9_-]+)\s*\}\}/', $content, $m)) {
            return [];
        }
        $yer = [];
        foreach ($m[1] as $i => $ns) {
            $y = $ns . ':' . $m[2][$i];
            if ($y !== 'tablo:doviz-kurlari') {
                $yer[$y] = true;
            }
        }
        if (!$yer) {
            return [];
        }
        $yer = array_keys($yer);
        sort($yer);
        $keys = Cache::remember('rw_veri_anahtarlari_' . md5(implode(',', $yer)), 86400, static function () use ($yer): array {
            $anahtarlar = [];
            Tax::izle(static fn () => self::apply(implode("\n", array_map(static fn (string $y): string => '{{' . $y . '}}', $yer))), $anahtarlar);
            return $anahtarlar ?? [];
        });
        return is_array($keys) ? array_values(array_filter($keys, 'is_string')) : [];
    }

    /**
     * Kredi kartı azami oran tarihçesi: bugün yürürlükteki satır ve bir öncekisi (yeniden eskiye).
     * @return array<int, array<int, mixed>> [yürürlük, alt sınır, üst sınır, akdi1, gecikme1, akdi2, gecikme2, akdi3, gecikme3]
     */
    private static function krediKartiSatirlari(string $bugun): array
    {
        $p = \App\Tools\Kredikarti\Calculator::parametreler(static fn (string $k, string $d): string => Tax::get($k, $d));
        $gecerli = array_values(array_filter($p['oran'], static fn ($r) => $r[0] <= $bugun));
        return array_reverse(array_slice($gecerli, -2));
    }

    /**
     * {{tablo:kredikarti}}: bugün yürürlükteki TCMB azami kredi kartı faiz oranları (ve dilim sınırları aynıysa bir önceki dönem).
     * İleri tarihli satır (ilan edilmiş, henüz yürürlükte olmayan) ayrıca not olarak gösterilir. Yalnız sabit metin + e()'li değerler.
     */
    private static function krediKarti(): string
    {
        $bugun = Saat::bugun()->format('Y-m-d');
        $satirlar = self::krediKartiSatirlari($bugun);
        if (!$satirlar) {
            return '';
        }
        $cur = $satirlar[0];
        $prev = $satirlar[1] ?? null;
        if ($prev !== null && ($prev[1] !== $cur[1] || $prev[2] !== $cur[2])) {
            $prev = null; // dilim sınırları değişmiş: satırlar karşılaştırılamaz
        }
        $tr = static fn (string $iso): string => (new \DateTimeImmutable($iso))->format('d.m.Y');
        $pct = static fn (float $v): string => '%' . Num::tl($v);
        $h = '<table class="tbl tbl-oran"><caption>TCMB azami kredi kartı faiz oranları (aylık, TL)</caption><thead><tr><th scope="col">Dönem borcu</th>';
        if ($prev !== null) {
            $aralik = $tr($prev[0]) . '–' . $tr((new \DateTimeImmutable($cur[0]))->modify('-1 day')->format('Y-m-d'));
            // Dar ekranda başlık tarih aralığında kırılabilsin (<wbr>): sütun genişliğini uzun başlık değil değer belirlesin
            $aralik = e($aralik);
            $aralik = str_replace('–', '–<wbr>', $aralik);
            $h .= '<th scope="col">Akdi (' . $aralik . ')</th><th scope="col">Gecikme (' . $aralik . ')</th>';
        }
        // Tarihten sonra ek yazılmaz (Türkçe ek güne göre değişir): "… itibarıyla"
        $h .= '<th scope="col">Akdi (' . e($tr($cur[0])) . ' itibarıyla)</th><th scope="col">Gecikme (' . e($tr($cur[0])) . ' itibarıyla)</th></tr></thead><tbody>';
        $etiket = [1 => Num::tl($cur[1], 0) . ' TL altı', 2 => Num::tl($cur[1], 0) . '–' . Num::tl($cur[2], 0) . ' TL', 3 => Num::tl($cur[2], 0) . ' TL üzeri'];
        foreach ($etiket as $d => $ad) {
            $h .= '<tr><th scope="row">' . e($ad) . '</th>';
            if ($prev !== null) {
                $h .= '<td>' . e($pct($prev[1 + $d * 2])) . '</td><td>' . e($pct($prev[2 + $d * 2])) . '</td>';
            }
            $h .= '<td>' . e($pct($cur[1 + $d * 2])) . '</td><td>' . e($pct($cur[2 + $d * 2])) . '</td></tr>';
        }
        $h .= '</tbody></table>';
        $p = \App\Tools\Kredikarti\Calculator::parametreler(static fn (string $k, string $d): string => Tax::get($k, $d));
        $ileri = array_values(array_filter($p['oran'], static fn ($r) => $r[0] > $bugun));
        $not = 'Tablo, kredi kartı hesaplama aracının kullandığı güncel oranlardan üretilir; TCMB yeni oranları ilan ettiğinde güncellenir.';
        if ($ileri) {
            $not .= ' İlan edilmiş sonraki oranlar ' . $tr($ileri[0][0]) . ' tarihinden itibaren uygulanacaktır.';
        }
        return $h . '<p class="meta-line">' . e($not) . '</p>';
    }

    /**
     * {{tablo:doviz-kurlari}}: bugün ilan edilmiş (yoksa son iş günü) TCMB gösterge niteliğindeki kurlar — döviz alış/satış, efektif alış/satış.
     * Veri App\Tools\Dovizcevirici\TcmbKur::sayfa() ile: sayfa TCMB'ye çıkmaz, saatlik bakım cron'unun tazelediği kalıcı yedekten
     * (son başarılı tablo + son kontrol anı; Cache::clear onu silmez) okur. Son kontrol TcmbKur::YEDEK_TAZE'den eskiyse tablo tarihli
     * "güncel kur alınamadı" uyarısıyla basılır; yedek hiç yoksa en çok SAYFA_SURE sn TCMB denenir, olmazsa yalnız not basılır. Bayat
     * tablo ve notta sayfanın HTTP önbelleği KISA_ONBELLEK'e iner. Kur asla tahmin edilmez. Geçmiş tarih için döviz çevirici aracına
     * bağlantı içerik metnindedir.
     */
    private static function dovizKurlari(): string
    {
        $K = \App\Tools\Dovizcevirici\TcmbKur::class;
        try {
            // Sayfa çizimi TCMB'yi beklemez: kurlar bakım cron'unda çekilip kalıcı yedeğe yazılır (TcmbKur::onceden); yedek yoksa ≤ SAYFA_SURE sn
            $r = $K::sayfa();
        } catch (\Throwable $e) {
            Logger::error('Döviz kurları tablosu üretilemedi', ['hata' => $e->getMessage()]);
            $r = ['durum' => 'hata', 'kurlar' => [], 'notlar' => [], 'mesaj' => $K::MESAJ_HATA];
        }
        if (!in_array($r['durum'], ['ok', 'eski'], true) || !$r['kurlar']) {
            self::$onbellekSiniri = self::KISA_ONBELLEK;
            return '<p class="meta-line"><strong>TCMB\'ye şu an ulaşılamadı.</strong> ' . e((string) ($r['mesaj'] ?? $K::MESAJ_HATA))
                . ' Kurları TCMB\'nin kendi sayfasından ya da biraz sonra bu sayfadan görebilirsiniz.</p>';
        }
        if ($r['durum'] === 'eski') {
            self::$onbellekSiniri = self::KISA_ONBELLEK;
        }
        $k = static fn (?float $v): string => $v === null ? '—' : e(Num::tl($v, 4));
        $bulten = $r['bulten'] !== '' ? ', bülten ' . $r['bulten'] : '';
        $h = '<table class="tbl tbl-oran tbl-doviz"><caption>TCMB gösterge niteliğindeki döviz kurları, ' . e($K::dmy((string) $r['tarih']) . $bulten)
            . ' (TL)</caption><thead><tr><th scope="col">Kod</th><th scope="col">Döviz</th><th scope="col">Birim</th><th scope="col">Döviz alış</th>'
            . '<th scope="col">Döviz satış</th><th scope="col">Efektif alış</th><th scope="col">Efektif satış</th></tr></thead><tbody>';
        foreach ($r['kurlar'] as $kod => $c) {
            $h .= '<tr><th scope="row">' . e((string) $kod) . '</th><td>' . e((string) $c['isim']) . '</td><td>'
                . (int) $c['birim'] . '</td><td>' . $k($c['doviz_alis']) . '</td><td>' . $k($c['doviz_satis']) . '</td><td>' . $k($c['efektif_alis'])
                . '</td><td>' . $k($c['efektif_satis']) . '</td></tr>';
        }
        $h .= '</tbody></table>';
        foreach ($r['notlar'] as $n) {
            $h .= '<p class="meta-line">' . e((string) $n) . '</p>';
        }
        return $h;
    }

    /** @return int[] tabloda gösterilecek yıllar */
    public static function years(): array
    {
        $periods = Tax::periods();
        $last = max(max($periods), Tax::baseYear() + 1);
        return range(Tax::baseYear(), $last);
    }

    public static function render(string $name): string
    {
        if (preg_match(self::YILLI, $name, $m)) {
            $yil = (int) $m[2];
            return match ($m[1]) {
                'zam-tablosu' => YeniYil::tabloHtml($yil),
                'zam-gunlugu' => YeniYil::gunlukHtml($yil),
                'mtv' => YeniYil::mtvHtml($yil),
                'harc' => YeniYil::harcHtml($yil),
                default => ResmiTatiller::tabloHtml($yil),
            };
        }
        if (isset(self::YIL_DURUMU[$name])) {
            return YeniYil::durumHtml(self::YIL_DURUMU[$name]) . self::yillik($name);
        }
        return self::yillik($name);
    }

    private static function yillik(string $name): string
    {
        if ($name === 'degisiklik-gunlugu') {
            // Sitenin kendi kayıtlarından üretilen son değişiklikler (araç içerik tarihi, oran/rehber sayfası, yayına alınan değer)
            return DegisiklikGunlugu::html();
        }
        if ($name === 'kidem-tavan-donem') {
            // Dönem dönem tavan (2024'ten bugüne + sonraki yarıyıl "Bekleniyor"): kıdem aracının sayfasındaki tabloyla aynı kaynak
            return TutarTablolari::tabloHtml($name);
        }
        if ($name === 'kira-artis') {
            // Aylık tablo (yıllık sütun düzeni değil): app/tools/kiraartis, aynı veri kaynağı (kira_artis_tablosu); son 24 ay, en yeni üstte
            return \App\Tools\Kiraartis\Calculator::widget(24);
        }
        if (in_array($name, OranTablolari::NAMES, true)) {
            // Başvuru tabloları (amortisman listesi, hesap planı, TÜFE, defter hadleri, fatura sınırı, damga (1) sayılı tablo, parametre merkezi)
            return OranTablolari::render($name);
        }
        if ($name === 'kredikarti') {
            return self::krediKarti();
        }
        if ($name === 'doviz-kurlari') {
            return OranTablolari::satirKimlikleri(self::dovizKurlari(), 'kur');
        }
        if ($name === 'yiufe') {
            // Aylık endeks tablosu (yıllar satır, aylar sütun): App\Core\Yiufe, aynı veri kaynağı (yiufe_tablosu)
            return OranTablolari::satirKimlikleri(Yiufe::widget(), OranTablolari::ONEK['yiufe']);
        }
        $annual = self::ANNUAL[$name] ?? null;
        $rows = [];      // [etiket, [sütun => değer metni]]
        $caption = '';
        $note = '';
        if ($annual === null) {
            // Yıllık olmayan oran: yalnızca bugün yürürlükteki değer
            Tax::setPeriod(null);
            Tax::setDate(null);
            foreach (self::rowsFor($name, $caption, $note) as $i => [$label, $value]) {
                $rows[$i] = [$label, ['Güncel' => $value]];
            }
            return self::table($name, $caption, ['Güncel'], $rows, $note);
        }
        $years = self::years();
        $filled = [];
        $aciklanan = [];
        foreach ($years as $y) {
            if (($gun = YeniYil::bekleyenGun($annual, $y)) !== null) {
                $filled[] = $y;
                $aciklanan[$y] = $gun;
                foreach (YeniYil::bekleyenle($y, static fn (): array => self::rowsFor($name, $caption, $note)) as $i => [$label, $value]) {
                    $rows[$i][0] ??= $label;
                    $rows[$i][1][$y] = $value;
                }
                continue;
            }
            $ready = true;
            foreach ($annual as $k) {
                $ready = $ready && Tax::hasValueInYear($k, $y);
            }
            if (!$ready || !in_array($y, Tax::periods(), true)) {
                continue;
            }
            $filled[] = $y;
            Tax::setPeriod($y);
            foreach (self::rowsFor($name, $caption, $note) as $i => [$label, $value]) {
                $rows[$i][0] = $label;
                $rows[$i][1][$y] = $value;
            }
        }
        Tax::setPeriod(null);
        foreach ($aciklanan as $y => $gun) {
            $kunye = YeniYil::bekleyenKunye($annual, $y);
            $note = trim($note . ' ' . $y . ' sütunu ' . ($kunye === null ? $gun . '\'da açıklanan tutardan hesaplandı; Resmî Gazete yayımı bekleniyor.'
                : YeniYil::kunyeMetni($kunye) . ' yayımlanan karara göre hesaplandı; ' . YeniYil::yururluk($y) . '.'));
        }
        $missing = array_diff($years, $filled);
        if ($missing) {
            $note = trim($note . ' ' . implode(', ', $missing) . ' değerleri resmî olarak yayımlandığında bu tabloya eklenir.');
        }
        return self::table($name, $caption, $years, $rows, $note);
    }

    /** @param array<int|string> $cols */
    private static function table(string $name, string $caption, array $cols, array $rows, string $note): string
    {
        if (!$rows) {
            return '';
        }
        $first = str_starts_with($name, 'gv-') ? 'Dilim' : 'Kalem';
        $h = '<table class="tbl tbl-oran"><caption>' . e($caption) . '</caption><thead><tr><th scope="col">' . $first . '</th>';
        foreach ($cols as $c) {
            $h .= '<th scope="col">' . e((string) $c) . '</th>';
        }
        $h .= '</tr></thead><tbody>';
        foreach ($rows as [$label, $vals]) {
            $h .= '<tr><th scope="row">' . e($label) . '</th>';
            foreach ($cols as $c) {
                $h .= isset($vals[$c]) ? '<td>' . e($vals[$c]) . '</td>' : '<td><span class="badge badge-warn">Bekleniyor</span></td>';
            }
            $h .= '</tr>';
        }
        $h .= '</tbody></table>';
        return $h . ($note !== '' ? '<p class="meta-line">' . e($note) . '</p>' : '');
    }

    /**
     * Seçili dönem için tablo satırları.
     * @return array<int, array{0:string,1:string}>
     */
    private static function rowsFor(string $name, string &$caption, string &$note): array
    {
        $tl = static fn (float $v): string => tl($v) . ' TL';
        $pct = static fn (float $v): string => '%' . Num::format($v);
        switch ($name) {
            case 'asgari-ucret':
                $caption = 'Aylık asgari ücret (tam ay, bekâr, teşviksiz)';
                $p = Bordro::params();
                $r = Bordro::ay($p['asgari'], 1, 0.0, $p, 0.0);
                return [
                    ['Brüt asgari ücret', $tl($p['asgari'])],
                    ['SGK işçi payı', $tl($r['sgk'])],
                    ['İşsizlik sigortası işçi payı', $tl($r['issizlik'])],
                    ['Gelir vergisi (istisna sonrası)', $tl($r['gv'])],
                    ['Damga vergisi (istisna sonrası)', $tl($r['damga'])],
                    ['Net asgari ücret', $tl($r['net'])],
                    ['Günlük brüt', $tl(Num::round2($p['asgari'] / 30))],
                    ['İşverene toplam maliyet (teşviksiz)', $tl($r['maliyet'])],
                ];
            case 'gv-ucret':
            case 'gv-diger':
                $type = $name === 'gv-ucret' ? 'ucret' : 'diger';
                $caption = $type === 'ucret' ? 'Gelir vergisi tarifesi — ücret gelirleri (GVK md. 103)' : 'Gelir vergisi tarifesi — ücret dışı gelirler (GVK md. 103)';
                $out = [];
                $prev = 0.0;
                foreach (Tax::tariff($type) as $i => [$limit, $rate]) {
                    $label = ($i + 1) . '. dilim (%' . Num::format($rate) . ')';
                    $out[] = [$label, $limit === null ? tl($prev, 0) . ' TL üzeri' : tl($prev, 0) . ' – ' . tl($limit, 0) . ' TL'];
                    $prev = (float) ($limit ?? $prev);
                }
                return $out;
            case 'sgk-sinirlar':
                $caption = 'SGK prime esas kazanç sınırları ve prim oranları (4/a)';
                $asg = Tax::float('asgari_ucret_brut');
                $tavan = Tax::sgkCeiling();
                return [
                    ['Aylık alt sınır (taban)', $tl($asg)],
                    ['Aylık üst sınır (tavan)', $tl($tavan)],
                    ['Günlük alt sınır', $tl(Num::round2($asg / 30))],
                    ['Günlük üst sınır', $tl(Num::round2($tavan / 30))],
                    ['SGK işçi payı', $pct(Tax::float('sgk_isci_orani'))],
                    ['SGK işveren payı (teşviksiz)', $pct(Tax::float('sgk_isveren_orani'))],
                    ['İşsizlik sigortası işçi / işveren', $pct(Tax::float('issizlik_isci_orani')) . ' / ' . $pct(Tax::float('issizlik_isveren_orani'))],
                ];
            case 'kidem-tavani':
                $caption = 'Kıdem tazminatı tavanı';
                $start = Tax::get('kidem_tavani_2_baslangic');
                $y = (string) Tax::period();
                $out = [['Ocak dönemi', $tl(Tax::float('kidem_tavani_1'))]];
                $out[] = ['Temmuz dönemi', str_starts_with($start, $y) && isset(array_column(Tax::severanceTable(), 1, 0)[$start]) ? $tl(Tax::float('kidem_tavani_2')) . ' (' . tr_date($start) . ' itibarıyla)' : 'Bekleniyor'];
                return $out;
            case 'gecikme-zammi':
                $caption = 'Gecikme zammı (6183 sayılı Kanun md. 51)';
                $m = Tax::float('gecikme_zammi_aylik');
                return [
                    ['Aylık oran', $pct($m)],
                    ['Günlük oran (ay kesri için aylık / 30, 6 haneye yukarı yuvarlanır)', '%' . Num::format(\App\Tools\Gecikmezammi\Calculator::gunlukOran($m), 4)],
                    ['Yıllık karşılığı (basit)', $pct($m * 12)],
                ];
            case 'damga-stopaj':
                $caption = 'Ücret damga vergisi ve stopaj oranları';
                return [
                    ['Ücretlerde damga vergisi', 'binde ' . Num::format(Tax::float('damga_ucret_binde'))],
                    ['Serbest meslek kazancı stopajı', $pct(Tax::float('stopaj_smm'))],
                    ['Kira stopajı (işyeri)', $pct(Tax::float('stopaj_kira'))],
                    ['Genel KDV oranı', $pct(Tax::float('kdv_genel'))],
                ];
        }
        throw new \InvalidArgumentException('Bilinmeyen tablo: ' . $name);
    }
}
