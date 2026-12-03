<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * Yeni araçlar Y2 (12 araç + YMM tasdik ücreti) ve yeni kipler için SEO, arama anahtar kelimeleri ve iç bağlantılar. İdempotent.
 *  - seo_meta (yeni araçlar): tool:<slug> kaydı yoksa ya da başlığı ve açıklaması boşsa database/content/seo.php'den yazılır (0053 kalıbı).
 *  - seo_meta (kip eklenen araçlar: otv, harc, maas, borclanma, emeklimaasi, kredi, iban, smmmucret): başlık ve açıklama ayrı ayrı,
 *    yalnız bir önceki varsayılan metinle birebir aynıysa güncellenir; panelden değiştirilmiş alana dokunulmaz (0036 kuralı).
 *  - tools.keywords: yeni araçlarda alan boşsa dosyadan doldurulur (CodeSync aracı anahtar kelime dosyasına satır eklenmeden önce
 *    eklemiş olabilir); kip eklenen araçlarda yalnız alan sistemin yazdığı önceki varsayılan değerse genişletilmiş değer yazılır.
 *  - tool_categories.content: dört kategorinin giriş metnine yeni araç bağlantıları; yalnız bir önceki varsayılan metinle aynıysa (0010 kalıbı).
 *  - Şahıs ve limited şirket kuruluş rehberleri: karşılaştırma paragrafına sahis-limited-karsilastirma bağlantısı; aynı kural
 *    (0046, rehber denetimi ve 0053 sonrası varsayılan sürümler kabul edilir).
 * Diğer araçların gövdesindeki bağlantılar (meta.php) CodeSync / esitle ile gelir; ilgili araçlar listesi dosyadan okunur.
 */
return [
    'description' => 'Yeni araçlar Y2 ve kipler: SEO başlık/açıklamaları, arama anahtar kelimeleri, kategori ve rehber metinlerine iç bağlantılar',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        $seo = require dirname(__DIR__) . '/content/seo.php';

        $yeniSluglar = ['emlakci-komisyonu-hesaplama', 'menkul-kiymet-getiri-hesaplama', 'sahis-limited-karsilastirma',
            'sermaye-artirimi-hesaplama', 'kambiyo-vergisi-hesaplama', 'konaklama-vergisi-hesaplama', 'kdv2-sorumlu-sifatiyla-hesaplama',
            'e-tebligat-sure-hesaplama', 'desi-hesaplama', 'leasing-kredi-karsilastirma', 'gss-primi-hesaplama', 'mazeret-izni-hesaplama',
            'ymm-tasdik-ucreti-hesaplama'];
        foreach ($yeniSluglar as $slug) {
            $key = 'tool:' . $slug;
            if (!isset($seo[$key])) {
                continue;
            }
            [$title, $desc] = $seo[$key];
            $row = $db->fetch('SELECT id, title, description FROM seo_meta WHERE route_key = ?', [$key]);
            if (!$row) {
                $db->insert('seo_meta', ['route_key' => $key, 'title' => $title, 'description' => $desc, 'updated_at' => $now]);
            } elseif (trim((string) $row['title']) === '' && trim((string) $row['description']) === '') {
                $db->update('seo_meta', ['title' => $title, 'description' => $desc, 'updated_at' => $now], 'id = :id', ['id' => $row['id']]);
            }
        }

        // Kip eklenen araçlar: slug => [önceki varsayılan başlık, önceki varsayılan açıklama]
        $seoOnceki = [
            'otv-hesaplama' => ['ÖTV Hesaplama {Yıl}: Binek Araç ÖTV Matrahı',
                'Binek otomobilde vergisiz fiyat, motor hacmi ve matraha göre ÖTV ve KDV dahil satış fiyatını hesaplayın; elektrikli ve hibrit araçlar, örnek hesaplama.'],
            'harc-hesaplama' => ['Pasaport, Ehliyet ve Kimlik Harcı {Yıl}',
                'Pasaport (6 ay–10 yıl), sürücü belgesi ve kimlik kartı harçlarını ve kart bedellerini güncel tarifeyle hesaplayın; yenileme ve kayıp durumları.'],
            'maas-hesaplama' => ['Brütten Nete Maaş Hesaplama {Yıl}: Net Maaş',
                'Brüt maaştan SGK, işsizlik, gelir ve damga vergisi kesintilerini düşerek net maaşı 12 ay için hesaplayın; asgari ücret istisnası ve işveren maliyeti dahil.'],
            'borclanma-hesaplama' => ['Askerlik ve Doğum Borçlanması Hesaplama {Yıl}',
                'Askerlik ve doğum borçlanması tutarını gün sayısı ve günlük kazançla hesaplayın; alt ve üst sınır, prim oranı ve emeklilik tarihine etkisiyle birlikte.'],
            'emekli-maasi-hesaplama' => ['Emekli Maaşı Hesaplama {Yıl}: Tahmini Aylık',
                'Prim günü, sigorta başlangıcı ve kazançlarınızla tahmini emekli aylığınızı hesaplayın; aylık bağlama oranı, en düşük aylık ve dönem zamları dahil.'],
            'kredi-hesaplama' => ['Kredi Hesaplama: Taksit ve Ödeme Planı',
                'Kredi tutarı, faiz oranı ve vadeye göre aylık taksiti, KKDF ve BSMV dahil toplam geri ödemeyi hesaplayın; her taksitte faiz, vergi ve anapara ayrı.'],
            'iban-dogrulama' => ['IBAN Doğrulama ve Banka Bulma: TR IBAN',
                'TR IBAN\'ın kontrol basamaklarını doğrulayın ve banka kodundan bankayı bulun; ödeme talimatı öncesinde eksik ya da yanlış yazılmış haneleri yakalayın.'],
            'smmm-ucret-tarifesi-hesaplama' => ['SMMM Ücret Tarifesi {Yıl}: Muhasebe Ücreti',
                'Asgari Ücret Tarifesi tablolarına göre defter türü, il grubu ve işletme ölçeğiyle aylık muhasebe hizmeti asgari ücretini {Yıl} tarifesiyle hesaplayın.'],
        ];
        foreach ($seoOnceki as $slug => [$eskiT, $eskiD]) {
            $key = 'tool:' . $slug;
            $row = $db->fetch('SELECT id, title, description FROM seo_meta WHERE route_key = ?', [$key]);
            if (!$row || !isset($seo[$key])) {
                continue;
            }
            $set = [];
            if ((string) $row['title'] === $eskiT) {
                $set['title'] = $seo[$key][0];
            }
            if ((string) $row['description'] === $eskiD) {
                $set['description'] = $seo[$key][1];
            }
            if ($set) {
                $db->update('seo_meta', $set + ['updated_at' => $now], 'id = :id', ['id' => $row['id']]);
            }
        }

        // Arama anahtar kelimeleri
        $kw = require dirname(__DIR__) . '/content/arama-anahtar-kelimeleri.php';
        foreach ($yeniSluglar as $slug) {
            if (isset($kw[$slug])) {
                $db->query("UPDATE tools SET keywords = ? WHERE slug = ? AND (keywords IS NULL OR keywords = '')", [mb_substr($kw[$slug], 0, 500), $slug]);
            }
        }
        $kwOnceki = [
            'otv-hesaplama' => 'ötv, özel tüketim vergisi, araba ötv, otomobil ötv, binek araç ötv matrahı, ötv dilimi, sıfır araç vergisi',
            'harc-hesaplama' => 'harç, pasaport harcı, ehliyet harcı, kimlik kartı harcı, sürücü belgesi harcı, harç ücretleri',
            'maas-hesaplama' => 'maaş, brütten nete, net maaş, brüt maaş, bordro, ücret hesaplama, maaş bordrosu',
            'borclanma-hesaplama' => 'borçlanma, askerlik borçlanması, doğum borçlanması, sgk borçlanma, prim borçlanma',
            'emekli-maasi-hesaplama' => 'emekli maaşı, emekli aylığı, yaşlılık aylığı, bağlanacak aylık, emekli maaş hesaplama',
            'kredi-hesaplama' => 'kredi, ihtiyaç kredisi, konut kredisi, taşıt kredisi, ödeme planı, taksit tutarı, kkdf bsmv',
            'iban-dogrulama' => 'iban, iban kontrol, iban sorgulama, banka hesap numarası, tr iban',
            'smmm-ucret-tarifesi-hesaplama' => 'smmm, mali müşavir ücreti, muhasebeci ücreti, muhasebe ücreti, asgari ücret tarifesi',
        ];
        foreach ($kwOnceki as $slug => $eski) {
            if (isset($kw[$slug]) && $kw[$slug] !== $eski) {
                $db->query('UPDATE tools SET keywords = ? WHERE slug = ? AND keywords = ?', [mb_substr($kw[$slug], 0, 500), $slug, $eski]);
            }
        }

        // Kategori giriş metinleri: slug => bir önceki varsayılan metnin sha256 özeti (0053 sonrası)
        $kategoriOnceki = [
            'vergi-hesaplamalari' => ['2e209810a607d4bdcf6f2ee28558770831bffe19e9bb09729fa7b74a65334607'],
            'bordro-sgk-tazminat' => ['c8db4188a4abde4bdcaa5802bcd6c86cfd62e31885909dc90a8554be5d579ab4'],
            'faiz-ve-gecikme' => ['0f1ac64fb35924706045c87c14a0651463c1b73c537621b1676652e7862daed8'],
            'ticari-hesaplamalar' => ['b7e623ace61b3e7301d17655699a7e763248f80f5d63127779b4c0bf37a74fe5'],
        ];
        $kategori = require dirname(__DIR__) . '/content/kategori-icerikleri.php';
        foreach ($kategoriOnceki as $slug => $hashes) {
            $row = $db->fetch('SELECT content FROM tool_categories WHERE slug = ?', [$slug]);
            if ($row && isset($kategori[$slug]) && in_array(hash('sha256', $norm($row['content'])), $hashes, true)) {
                $db->update('tool_categories', ['content' => $kategori[$slug], 'updated_at' => $now], 'slug = :s', ['s' => $slug]);
            }
        }

        // Rehberler: 0046 ilk sürüm, rehber denetimi sonrası sürüm ve 0053 sürümü kabul edilir
        $rehberOnceki = [
            'sahis-sirketi-nasil-kurulur' => ['3049ecc63c234ac350bd093a8f9a202092a400ca5b35c6125dc444d5b369f343',
                '98aaa7d30983cc8c6bf48f91c5a559526b06ec294423f733686e118c055065f6',
                'f4d5281ecc7d55d859b4553818956e80d08c5affdf901dda04776051c7760956'],
            'limited-sirket-nasil-kurulur' => ['00be512bd3edc41b534314e47f8c98bc59056d3d813f3575141c64d21787de76',
                '8c0ff07b558af23898f9d699ead1b8af7dfca637ac31b5133794293d126d54aa',
                'b92831c7780b20655504a7d4abf18106bbd007b510fbb80eb4cb939195dcb42e'],
        ];
        $rehber = require dirname(__DIR__) . '/content/rehberler.php';
        foreach ($rehberOnceki as $slug => $hashes) {
            $row = $db->fetch('SELECT content FROM pages WHERE slug = ?', [$slug]);
            if ($row && isset($rehber[$slug]) && in_array(hash('sha256', $norm($row['content'])), $hashes, true)) {
                [$title, $html] = $rehber[$slug];
                $db->update('pages', ['title' => $title, 'content' => $html, 'updated_at' => $now], 'slug = :s', ['s' => $slug]);
            }
        }
        Cache::clear();
    },
];
