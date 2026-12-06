<?php
declare(strict_types=1);

/**
 * Dinamik "güncel oran" metinleri (RateWidgets metin yer tutucuları; migration 0064) — dev/test-araclar.php tarafından yüklenir ($eq).
 * AĞ YOK: uçtan uca kısım otomatik güncellemenin gerçek uygulama yolunu (Yonetici → Uygulayici → Depo::onbellekTemizle) sahte
 * İstemci + sahte TÜİK bülteniyle koşar: kira_artis_tablosu'na "2026-11" satırı eklenir → /oranlar/kira-artis-orani ve
 * /araclar/kira-artis-orani-hesaplama metni (SSS ve FAQPage JSON-LD dahil) yeni oranı ve ayı gösterir → geri alınır.
 */

use App\Controllers\PageController;
use App\Controllers\ToolController;
use App\Core\Database;
use App\Core\Guncelleme\Depo;
use App\Core\Guncelleme\Istemci;
use App\Core\Guncelleme\IstemciHatasi;
use App\Core\Guncelleme\Kaynaklar\TuikKiraArtis;
use App\Core\Guncelleme\Yanit;
use App\Core\Guncelleme\Yonetici;
use App\Core\LegalText;
use App\Core\RateWidgets;
use App\Core\Request;
use App\Core\Tools;

$db = Database::instance();
$root = dirname(__DIR__, 2);

// ---------------------------------------------------------------- 1) Yer tutucu değerleri (başlangıç verisi: Ekim 2026 kira verisi)
$eq('dinamik: kira yer tutucuları', RateWidgets::apply('{{kira:oran}}|{{kira:veri-ay}}|{{kira:ilan}}|{{kira:uygulama-ay}}|{{kira:sonraki-veri-ay}}|{{kira:sonraki-uygulama-ay}}|{{kira:sonraki-tarih}}'),
    '31,23|Ekim 2026|03.11.2026|Kasım 2026|Kasım 2026|Aralık 2026|03.12.2026');
$eq('dinamik: reeskont / gecikme / tecil / Yİ-ÜFE', RateWidgets::apply('{{reeskont:oran}}|{{reeskont:avans}}|{{reeskont:baslangic}}|{{gecikme:oran}}|{{gecikme:baslangic}}|{{gecikme:onceki-oran}}|{{deger:vergi_tecil_faizi}}|{{deger:sgk_tecil_faizi}}|{{ yiufe:son-ay }}'),
    '38,75|39,75|20.12.2025|3,2|27.11.2026|3,7|29|29|Ekim 2026');
$kkBugun = date('Y-m-d') >= '2026-12-01';
$eq('dinamik: kredi kartı yer tutucuları (01.12.2026 satırı)', $kkBugun ? RateWidgets::apply('{{kredikarti:baslangic}}|{{kredikarti:sinir-1}}|{{kredikarti:sinir-2}}|{{kredikarti:akdi-1}}|{{kredikarti:gecikme-1}}|{{kredikarti:akdi-3}}|{{kredikarti:gecikme-3}}') : 'atlandı',
    $kkBugun ? '01.12.2026|30.000|180.000|3,08|3,38|4,08|4,38' : 'atlandı');
$kk = RateWidgets::apply('{{tablo:kredikarti}}');
$eq('dinamik: {{tablo:kredikarti}} önceki + güncel dönem', $kkBugun ? [str_contains($kk, '<caption>TCMB azami kredi kartı faiz oranları'), str_contains($kk, '<th scope="row">30.000–180.000 TL</th><td class="n">%3,75</td><td class="n">%4,05</td><td class="n">%3,58</td><td class="n">%3,88</td>'),
    str_contains($kk, 'Akdi (01.01.2026–<wbr>30.11.2026)'), str_contains($kk, '{{')] : 'atlandı', $kkBugun ? [true, true, true, false] : 'atlandı');

// Bilinmeyen yer tutucu çiğ kalmaz (boş + hata günlüğü); kaçış; yasal yer tutucular etkilenmez
$eq('dinamik: bilinmeyen ad alanı / anahtar → boş', RateWidgets::apply('a{{kira:yok}}b{{bilinmeyen:x}}c{{deger:boyle_parametre_yok}}d'), 'abcd');
$eq('dinamik: yasal yer tutucuya dokunmaz, LegalText bilinmeyeni boşaltır', [RateWidgets::apply('{{site_adi}}'), LegalText::apply('x{{boyle_yasal_yok}}y')], ['{{site_adi}}', 'xy']);
$eq('dinamik: SSS çözümü (soru düz metin, cevap kaçışlı)', RateWidgets::faq([['q' => '{{kira:veri-ay}} oranı?', 'a' => 'Oran: %{{kira:oran}}'], 'bozuk']),
    [['q' => 'Ekim 2026 oranı?', 'a' => 'Oran: %31,23']]);

// İçerik kaynaklarında sonek hatası yok: yer tutucudan hemen sonra kesme işaretiyle ek yazılmaz ("%{{kira:oran}}'tür" gibi)
$kaynaklar = [$root . '/database/content/oranlar.php', $root . '/database/content/rehberler.php', $root . '/database/content/kategori-icerikleri.php'];
foreach (glob($root . '/app/tools/*/meta.php') ?: [] as $f) {
    $kaynaklar[] = $f;
}
$sonek = [];
$bilinmeyen = [];
foreach ($kaynaklar as $f) {
    $s = (string) file_get_contents($f);
    if (preg_match_all('/\{\{\s*[a-z_]+:[a-z0-9_-]+\s*\}\}(?:\'|\\\\\')/u', $s, $m)) {
        $sonek[] = basename(dirname($f)) . '/' . basename($f) . ': ' . implode(', ', $m[0]);
    }
    preg_match_all('/\{\{\s*([a-z_]+):[a-z0-9_-]+\s*\}\}/', $s, $m);
    foreach ($m[1] as $ns) {
        if ($ns !== 'tablo' && !in_array($ns, RateWidgets::METIN, true)) {
            $bilinmeyen[] = basename(dirname($f)) . '/' . basename($f) . ': ' . $ns;
        }
    }
}
$eq('dinamik: yer tutucudan sonra kesme işaretli ek yok', $sonek, []);
$eq('dinamik: içeriklerde yalnız bilinen ad alanları', $bilinmeyen, []);

// ---------------------------------------------------------------- 2) Sayfa üretimi yardımcıları
$sayfa = static function (string $slug) use ($db): string {
    $p = $db->fetch("SELECT * FROM pages WHERE slug = ? AND section = 'oranlar'", [$slug]);
    return $p ? PageController::content($p) : '';
};
$aracSayfasi = static function (string $slug): string {
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    $_SERVER['REQUEST_URI'] = '/araclar/' . $slug;
    $keep = $_GET;
    $_GET = [];
    set_error_handler(static fn (int $no, string $msg): bool => str_contains($msg, 'header') || str_contains($msg, 'response code'));
    ob_start();
    try {
        (new ToolController())->show(new Request(), Tools::bySlug($slug) ?? []);
    } finally {
        $html = (string) ob_get_clean();
        restore_error_handler();
        $_GET = $keep;
    }
    return $html;
};
/** FAQPage JSON-LD içindeki cevap metinleri */
$faqLd = static function (string $html): string {
    $out = '';
    preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
    foreach ($m[1] as $j) {
        $d = json_decode($j, true);
        array_walk_recursive($d, static function ($v, $k) use (&$out): void {
            if ($k === 'text' || $k === 'name') {
                $out .= ' ' . $v;
            }
        });
    }
    return $out;
};

$kiraSayfa = $sayfa('kira-artis-orani');
$kiraArac = $aracSayfasi('kira-artis-orani-hesaplama');
$eq('dinamik: başlangıç — oran sayfası ve araç metni Ekim 2026 verisini gösterir, çiğ yer tutucu yok', [
    str_contains($kiraSayfa, 'Kasım 2026 ayında yenilenen kira sözleşmelerinde uygulanacak en yüksek artış oranı: <strong>%31,23</strong> (Ekim 2026 TÜFE'),
    str_contains($kiraSayfa, 'Kasım 2026 verisinin açıklanması beklenen tarih 03.12.2026'),
    str_contains($kiraSayfa, 'Kasım 2026 yenilemesi örneği'), str_contains($kiraSayfa, '20.000 × %31,23 = 6.246,00 TL'),
    str_contains($kiraArac, '03.11.2026 tarihinde açıklanan Ekim 2026 verisi (%31,23) kullanılır'),
    str_contains($faqLd($kiraArac), 'Kasım 2026 ayında yenilenen sözleşmelere 03.11.2026 tarihinde açıklanan Ekim 2026 verisi (%31,23)'),
    str_contains($kiraSayfa . $kiraArac, '{{'),
], [true, true, true, true, true, true, false]);

// ---------------------------------------------------------------- 3) Uçtan uca: OG "2026-11" satırını uygular → metin değişir → geri al
$sahte = static function (array $harita): Istemci {
    return new class ($harita) extends Istemci {
        public function __construct(public array $harita)
        {
        }

        protected function gonder(string $url, array $basliklar, int $zamanAsimi): Yanit
        {
            return $this->harita[$url] ?? throw new IstemciHatasi('Fikstür yok: ' . $url);
        }
    };
};
$bulten = ['data' => ['id' => 58292, 'date' => '2026-12-03T10:00:00', 'title' => 'Tüketici Fiyat Endeksi', 'period' => 'Kasım 2026',
    'content' => "TÜFE'deki değişim on iki aylık ortalamalara göre %30,95 artış olarak gerçekleşti.<table><thead><tr><th></th><th>Kasım 2026</th><th>Kasım 2025</th></tr></thead><tbody><tr><td>On iki aylık ortalamalara göre değişim oranı</td><td>30,95</td><td>35,91</td></tr></tbody></table>"]];
$istemci = $sahte([
    TuikKiraArtis::LISTE_URL => new Yanit(200, (string) json_encode(['data' => [['id' => '58292', 'title' => 'Tüketici Fiyat Endeksi']]])),
    TuikKiraArtis::BULTEN_URL . '58292' => new Yanit(200, (string) json_encode($bulten, JSON_UNESCAPED_UNICODE)),
]);
$kiraOnceki = (string) $db->value("SELECT svalue FROM settings WHERE skey = 'kira_artis_tablosu'");
$y = new Yonetici($istemci, [new TuikKiraArtis()], null, '2026-12-03');
$r = $y->sorgula('tuik_kira_artis', true, 'panel', 0);
try {
    $eq('dinamik e2e: OG Kasım 2026 satırını uyguladı', [$r['durum'], $r['uygulandi'], $r['degisiklikler'][0]['anahtar'] ?? null], ['guncelleme_var', true, '2026-11']);
    // Ek önbellek temizliği YAPILMAZ: Uygulayici'nin Depo::onbellekTemizle çağrısı yetmeli
    $kiraSayfa = $sayfa('kira-artis-orani');
    $kiraArac = $aracSayfasi('kira-artis-orani-hesaplama');
    $ld = $faqLd($kiraArac);
    $eq('dinamik e2e: oran sayfası yeni oranı ve ayı gösterir', [
        str_contains($kiraSayfa, 'Aralık 2026 ayında yenilenen kira sözleşmelerinde uygulanacak en yüksek artış oranı: <strong>%30,95</strong> (Kasım 2026 TÜFE 12 aylık ortalama değişimi, TÜİK açıklama tarihi 03.12.2026)'),
        str_contains($kiraSayfa, 'Aralık 2026 yenilemeleri için %30,95 düzeyindedir'),
        str_contains($kiraSayfa, 'Aralık 2026 verisinin açıklanması beklenen tarih 04.01.2027; bu oran Ocak 2027 yenilemelerine uygulanacaktır'),
        str_contains($kiraSayfa, '20.000 × %31,23 = 6.246,00 TL'), // tarihli örnek sabit kalır
        str_contains($kiraSayfa, '<td class="n">%30,95</td>'), // sayı hücresi (denetim C1: yalnız td.n bölünmez)
    ], [true, true, true, true, true]);
    $eq('dinamik e2e: araç içeriği, SSS ve FAQPage JSON-LD yeni oranı gösterir', [
        str_contains($kiraArac, 'kira yılı Aralık 2026 ayında yenilenen bir sözleşmede, 03.12.2026 tarihinde açıklanan Kasım 2026 verisi (%30,95) kullanılır'),
        str_contains($kiraArac, 'Aralık 2026 ayında yenilenen sözleşmelere 03.12.2026 tarihinde açıklanan Kasım 2026 verisi (%30,95) uygulanır'),
        str_contains($ld, 'Aralık 2026 ayında yenilenen sözleşmelere 03.12.2026 tarihinde açıklanan Kasım 2026 verisi (%30,95) uygulanır'),
        str_contains($ld, 'Sıradaki veri Aralık 2026 verisidir'),
        str_contains($kiraArac . $ld, '{{'),
    ], [true, true, true, true, false]);
} finally {
    if (!empty($r['uygulandi'])) {
        $y->geriAl((int) $r['gecmis_id'], 0);
    } else {
        $db->update('settings', ['svalue' => $kiraOnceki], 'skey = :k', ['k' => 'kira_artis_tablosu']);
        Depo::onbellekTemizle();
    }
}
$eq('dinamik e2e: geri alındı, metin yine Ekim 2026 verisini gösterir', [
    (string) $db->value("SELECT svalue FROM settings WHERE skey = 'kira_artis_tablosu'") === $kiraOnceki,
    str_contains($sayfa('kira-artis-orani'), 'oranı: <strong>%31,23</strong> (Ekim 2026 TÜFE'),
], [true, true]);

// Denetim S6: {{deger:x}} yalnız Yıllık Parametreler (sgroup 'parametreler'); diğer gruplar (WhatsApp numarası, saklama süresi, gizli
// eski anahtarlar, e-posta) içerikte okunamaz. Mevcut içeriklerde (sayfalar, araç içerik/SSS, kategori metni, kod içerikleri) kullanılan
// tüm deger anahtarları hâlâ çözülür.
RateWidgets::flush();
$dgAnahtar = [];
$dgMetin = implode("\n", array_merge(
    array_map('strval', array_column($db->fetchAll('SELECT content FROM pages'), 'content')),
    array_map('strval', array_column($db->fetchAll('SELECT content, faq_json FROM tools'), 'content')),
    array_map('strval', array_column($db->fetchAll('SELECT faq_json FROM tools'), 'faq_json')),
    array_map('strval', array_column($db->fetchAll('SELECT content FROM tool_categories'), 'content')),
));
foreach (array_merge(glob(dirname(__DIR__, 2) . '/app/tools/*/meta.php') ?: [], glob(dirname(__DIR__, 2) . '/database/content/*.php') ?: []) as $f) {
    $dgMetin .= "\n" . file_get_contents($f);
}
preg_match_all('/\{\{\s*deger:([a-z0-9_-]+)\s*\}\}/', $dgMetin, $dgM);
foreach (array_unique($dgM[1]) as $k) {
    if ($k !== 'parametre_anahtari') { // panel yardım metnindeki örnek
        $dgAnahtar[$k] = RateWidgets::metin('deger', $k) !== null;
    }
}
$eq('dinamik S6: içeriklerde kullanılan tüm deger anahtarları çözülür (' . count($dgAnahtar) . ' anahtar)', [count($dgAnahtar) >= 8, array_keys(array_filter($dgAnahtar, static fn ($v) => !$v))], [true, []]);
$eq('dinamik S6: parametre dışı ayarlar okunamaz (boş basılır)', [RateWidgets::apply('a{{deger:whatsapp_numara}}b{{deger:audit_saklama_gun}}c{{deger:embed_aktif}}d{{deger:earsiv_idle_minutes}}e'),
    RateWidgets::degerIzinli('asgari_ucret_brut'), RateWidgets::degerIzinli('whatsapp_numara'), RateWidgets::degerIzinli('ziyaretci_kaydi')], ['abcde', true, false, false]);

// Denetim C1: oran tablolarında yalnız kısa sayı/tarih hücreleri "n" (bölünmez); metin ve " / " çiftleri sarılır
$eq('dinamik C1: sayı hücresi işaretleme', RateWidgets::sayiHucreleri('<td>%27,83</td><td class="x">01.12.2026</td><td>Mukavelenameler ve taahhütnameler</td><td>%3,08 / %3,38</td><td>—</td><td>binde 9,48</td><td colspan="2">Sıra No 5</td>'),
    '<td class="n">%27,83</td><td class="x n">01.12.2026</td><td>Mukavelenameler ve taahhütnameler</td><td>%3,08 / %3,38</td><td class="n">—</td><td class="n">binde 9,48</td><td colspan="2" class="n">Sıra No 5</td>');

// Denetim C2: TÜİK yayım tarihi beklenen ve dinamik (Yiufe::beklenenYayim); C4: kart başlığı yılı yürürlükteki değerin yılını aşmaz
$eq('dinamik C2: {{tufe:yayim-2026-12}} beklenen yayım tarihi', [RateWidgets::apply('{{tufe:yayim-2026-12}}'), RateWidgets::apply('{{tufe:yayim-2026-12}}') === (new DateTimeImmutable(\App\Core\Yiufe::beklenenYayim('2026-12')))->format('d.m.Y')], ['04.01.2027', true]);
$eq('dinamik C4: kart başlığı dönem yılı', [
    \App\Core\CardValue::donemBasligi('2027 Asgari Ücret (Brüt ve Net)', new DateTimeImmutable('2026-12-02')),
    \App\Core\CardValue::donemBasligi('2026 Gelir Vergisi Dilimleri', new DateTimeImmutable('2026-12-02')),
    \App\Core\CardValue::donemBasligi('2027 Asgari Ücret', new DateTimeImmutable('2027-01-01')),
    \App\Core\CardValue::donemBasligi('Kıdem Tazminatı Tavanı', new DateTimeImmutable('2026-12-02'))],
    ['2026 Asgari Ücret (Brüt ve Net)', '2026 Gelir Vergisi Dilimleri', '2027 Asgari Ücret', 'Kıdem Tazminatı Tavanı']);
// Denetim C5 + dış denetim F1: sayfa çizimi yalnız kalıcı yedekten okur (TcmbKur::sayfa); yedek yokken TCMB beklemesi ≤ 2 sn;
// kurlar bakım cron'unda önceden çekilir
$eq('dinamik C5: döviz sayfa bütçesi ve cron ön yükleme', [\App\Tools\Dovizcevirici\TcmbKur::SAYFA_SURE <= 2, method_exists(\App\Tools\Dovizcevirici\TcmbKur::class, 'onceden'),
    str_contains((string) file_get_contents(ROOT_PATH . '/app/cli/bakim.php'), 'TcmbKur::onceden()'), str_contains((string) file_get_contents(ROOT_PATH . '/app/core/RateWidgets.php'), '$K::sayfa()'),
    str_contains((string) file_get_contents(ROOT_PATH . '/app/tools/dovizcevirici/TcmbKur.php'), "self::gun(\$bugun, 'ilan', self::SAYFA_SURE)")], [true, true, true, true, true]);
$eq('dinamik C1: çok satırlı / noktalı virgüllü dayanak hücresi sayı sayılmaz', RateWidgets::sayiHucreleri('<td>GVK 94; 2009/14592 BKK<br><small>RG</small></td><td>GVK md. 103 2026 yılı</td><td>2026 yılı</td>'),
    '<td>GVK 94; 2009/14592 BKK<br><small>RG</small></td><td>GVK md. 103 2026 yılı</td><td class="n">2026 yılı</td>');
