<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * Başlık, menü seçimi ve iç bağlantı düzeltmeleri. Her değer yalnız bir önceki varsayılanla birebir aynıysa (ya da boşsa) değişir;
 * panelden değiştirilmiş değere dokunulmaz, audit_log'a not düşülür. İdempotent.
 *  1) seo_meta: aranan ifadeyi başa alan başlıklar ("Tazminat Hesaplama", "Brütten Nete Maaş Hesaplama", "Fazla Mesai Ücreti",
 *     "Net Bugünkü Değer", "Gelecek Aylara Ait Giderler", "AAÜT 2027", SGK ve e-Fatura destek hattı kurum başlıkları); bordro kategori
 *     başlığı "Tazminat Hesaplama" kalıbını bırakır (o sorgunun sahibi işten çıkış aracı). Kira artış oranı sayfasının başlığı ve kıdem
 *     tavanı sayfasının açıklaması {{…}} yer tutucusuyla ay, oran ve tutarı parametreden alır. Yeni değerler database/content/seo.php'den.
 *  2) tools: ad (H1), menü etiketi ve kısa açıklama ile içerik (meta.php'den): kıdem kümesinde gövde bağlantıları, kıdem metnindeki
 *     tavan yılı düzeltmesi, makale içindeki ikinci "İlgili araçlar" başlığının konuya özgü başlığa dönmesi.
 *  3) tools.is_featured / sort_order: mega menü kategori başına ilk 6 aracı (öne çıkan, sonra sıra) gösterir; düşük hacimli araçların
 *     yerine yüksek hacimliler girer, menüdeki bağlantı sayısı değişmez.
 */
return [
    'description' => 'Tazminat ve maaş başlıkları, mega menüde yüksek hacimli araçlar, kıdem kümesi bağlantıları, boş kısa açıklamalar',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $notlar = [];
        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        $sha = static fn (?string $s): string => hash('sha256', $norm($s));

        // 1) seo_meta: rota => [alan => önceki varsayılan]
        $seo = require dirname(__DIR__) . '/content/seo.php';
        $onceki = [
            'category:bordro-sgk-tazminat' => ['title' => 'Maaş, SGK ve Tazminat Hesaplama Araçları {Yıl}'],
            'tool:maas-hesaplama' => ['title' => 'Brütten Nete Maaş ve Maaş Zammı Hesaplama {Yıl}'],
            'tool:fazla-mesai-hesaplama' => ['title' => 'Fazla Mesai Hesaplama {Yıl}: Saatlik Ücret'],
            'tool:isten-cikis-hesaplama' => ['title' => 'İşten Çıkış Hesaplama {Yıl}: Kıdem, İhbar, İzin ve Maaş'],
            'tool:net-bugunku-deger-hesaplama' => ['title' => 'NBD ve İç Verim Oranı Hesaplama (NPV, IRR)'],
            'tool:pesin-gider-dagitimi-hesaplama' => ['title' => 'Peşin Gider Dağıtımı: 180 ve 280 Hesap'],
            'tool:vekalet-ucreti-hesaplama' => ['title' => 'Vekalet Ücreti Hesaplama: AAÜT Avukatlık Ücreti {Yıl}'],
            'page:kira-artis-orani' => ['title' => 'TÜFE 12 Aylık Ortalama {Yıl}: Kira Artış Oranı Tablosu'],
            'page:kidem-tazminati-tavani' => ['description' => '2027 kıdem tazminatı tavanı, memur katsayısına bağlı hesaplanışı ve dönemleri; 2026 Ocak ve Temmuz tavanları, geçmiş yıllar tablosu ve çıkış tarihi kuralı.'],
            'kurum:gelir-idaresi-baskanligi-e-belge-uygulamalari' => ['title' => 'Gelir İdaresi e-Belge Uygulamaları Telefon Numaraları'],
            'kurum:sosyal-guvenlik-kurumu-baskanligi' => ['title' => ''],
        ];
        foreach ($onceki as $key => $alanlar) {
            if (!isset($seo[$key])) {
                continue;
            }
            $yeni = ['title' => (string) $seo[$key][0], 'description' => (string) $seo[$key][1]];
            $row = $db->fetch('SELECT id, title, description FROM seo_meta WHERE route_key = ?', [$key]);
            if (!$row) {
                $db->insert('seo_meta', ['route_key' => $key, 'title' => $yeni['title'], 'description' => str_starts_with($key, 'kurum:') ? '' : $yeni['description'], 'updated_at' => $now]);
                continue;
            }
            $set = [];
            foreach ($alanlar as $alan => $eski) {
                $mevcut = trim((string) $row[$alan]);
                if ($mevcut === $yeni[$alan]) {
                    continue;
                }
                if ($mevcut === '' || $mevcut === $eski) {
                    $set[$alan] = $yeni[$alan];
                } else {
                    $notlar[] = "{$key} {$alan} panelden girilmiş; dokunulmadı (öneri: {$yeni[$alan]})";
                }
            }
            if ($set) {
                $db->update('seo_meta', $set + ['updated_at' => $now], 'id = :id', ['id' => $row['id']]);
            }
        }

        // 2) tools: meta.php'deki yeni değer; alan => önceki değer(ler). İçerikte önceki değer(ler) sha256 özetidir: kıdem kümesindeki
        // dört araçta ikinci özet, aynı metnin Yasal dayanak bölümüne resmî kaynak bağlantısı eklenmiş hâlidir (0097 önce çalışmışsa).
        $araclar = [
            'kidem-tazminati-hesaplama' => ['kidem', ['menu_label' => ['Kıdem Tazminatı'], 'content' => ['52c6e473ff2721b1d6c04676e8cf6cef4746d279bd16a0bbc9fe4980bdae73e1', '60c9cae199012192c4e57278a99871e891872d2ed5313828967a777cd8617c8d']]],
            'ihbar-tazminati-hesaplama' => ['ihbar', ['content' => ['2318218775e498b7345270e215d13cf2cfc2dc21a9be3148b9052151498da242', '695d75f439da8e81dfcd982e2e56e6bb45bffad99c305412a10f3c18d6af688f']]],
            'yillik-izin-hesaplama' => ['yillikizin', ['content' => ['899fcb3361064c48dc799a8c1fa5395c043c0bc8d8fecb5ba1c7e729e4bbfd6e', '84d6eee89ddc0d3729101262a3dad7e9688b558df08fdc29e5c033b3aaafcded']]],
            'isten-cikis-hesaplama' => ['istencikis', ['name' => ['İşten Çıkış Hesaplama (Kıdem, İhbar, İzin, Son Maaş)'], 'content' => ['8915d6ee66dfaf20e116978a337a6a6acdf164d1b9f34663f846d02c7084b9a8', '026f5ec3701fd5c96f9c6081021505ca5c25968ee9c94a6955095e7e2587743c']]],
            'kidem-tazminati-karsiligi-hesaplama' => ['kidemkarsilik', ['content' => 'bf1fc136e2bb90c9a9d75e5a5368b04aaa4da052d25789ca5fa44a588d76acb1']],
            'gelir-vergisi-dilimleri' => ['gvdilimleri', ['name' => ['Gelir Vergisi Dilimleri']]],
            'harc-hesaplama' => ['harc', ['name' => ['Harç Hesaplama (Pasaport, Ehliyet, Kimlik)']]],
            'issizlik-maasi-hesaplama' => ['issizlik', ['short_desc' => ['', 'Son 4 ayın brüt kazancı ve prim gününe göre işsizlik ödeneği hakkını, süresini, aylık brüt ve net tutarını, geç başvuru kesintisini ve ödeme günlerini hesaplayın.']]],
            'kar-dagitimi-hesaplama' => ['kardagitimi', ['short_desc' => ['', 'Dağıtılabilir kârı, yedek akçeleri, ortak türüne göre kâr payı stopajını ve gerçek kişi ortağın beyanını hesaplayın.']]],
            'pismanlik-zammi-hesaplama' => ['pismanlik', ['short_desc' => ['', 'Pişmanlıkla beyanda pişmanlık zammını (VUK 371) ve ikmalen tarhiyatta gecikme faizini (VUK 112) aylık dönem oranlarıyla hesaplayın.']]],
            'doviz-cevirici' => ['dovizcevirici', ['content' => '4288b37f44158b70cc5dd11af4c584debcde225d8ce7e40218763e1f9eb6f0aa']],
            'e-tebligat-sure-hesaplama' => ['etebligat', ['content' => '985b3a13c77dd4edd91be0b2487caa6a1c563454c4f079b60109dc4a50f2c657']],
            'emlakci-komisyonu-hesaplama' => ['emlakci', ['content' => 'ee4f17713217e96a2b259f61091f6c4f1e08761bbcf62b602d88c0045f6071b9']],
            'finansal-oran-analizi' => ['finansaloran', ['content' => '0106a446e0f249712363ff7b714d4b68915abbe3b781383ace386b6c05d5099b']],
            'gumruk-vergisi-hesaplama' => ['gumruk', ['content' => '9bdc17f90e1cbfce0fdd14525f222c3c24f39c6799c6e3c82c90e992b18f2805']],
            'kambiyo-vergisi-hesaplama' => ['kambiyo', ['content' => 'cb3f6c2b806cf1a1be60d776462c5bd67075656f91b6fb31ad5589609e6eaca9']],
            'kdv2-sorumlu-sifatiyla-hesaplama' => ['kdv2', ['content' => 'a4f34a23bb37768b52b1d6db31e9ee7de5b56a88e588be782171b794bc62e7eb']],
            'konaklama-vergisi-hesaplama' => ['konaklama', ['content' => '3423dec085ce68fb2e8dbe5ea180582af80d246df058880c36f1cc102606a5d4']],
            'menkul-kiymet-getiri-hesaplama' => ['menkulkiymet', ['content' => '663b6d5fdda77c382993d7c834118b88320bf2af7d2e1669b1c15b6af130c74e']],
            'pazaryeri-kar-hesaplama' => ['pazaryeri', ['content' => '88a5ebce94f88fb2fed6b26f3363ce64aa8c18e032d6f94cefa0db278914a995']],
        ];
        foreach ($araclar as $slug => [$modul, $alanlar]) {
            $f = ROOT_PATH . '/app/tools/' . $modul . '/meta.php';
            $row = $db->fetch('SELECT * FROM tools WHERE slug = ?', [$slug]);
            if (!$row || !is_file($f)) {
                continue;
            }
            $m = require $f;
            $set = [];
            foreach ($alanlar as $alan => $eski) {
                $yeni = (string) ($m[$alan] ?? '');
                $mevcut = (string) ($row[$alan] ?? '');
                if ($yeni === '' || $norm($mevcut) === $norm($yeni)) {
                    continue;
                }
                $uygun = $alan === 'content' ? in_array($sha($mevcut), (array) $eski, true) : in_array(trim($mevcut), $eski, true);
                if ($uygun) {
                    $set[$alan] = $yeni;
                } else {
                    $notlar[] = "{$slug} {$alan} panelden değiştirilmiş; dokunulmadı (Kod ile eşitle ile karşılaştırın)";
                }
            }
            if ($set) {
                $set['updated_at'] = $now;
                if (isset($set['content'])) {
                    $set['content_updated_at'] = $now;
                }
                $db->update('tools', $set, 'slug = :s', ['s' => $slug]);
            }
        }

        // 3) Mega menü seçimi: [slug, alan, önceki değer(ler), yeni]. Eski kurulum verisindeki sıra (140, 160) da önceki sayılır.
        $menu = [
            ['iki-bilinmeyenli-kdv-matrah-hesaplama', 'is_featured', 1, 0],
            ['gelir-vergisi-hesaplama', 'is_featured', 0, 1],
            ['mtv-hesaplama', 'sort_order', 120, 12],
            ['stopaj-hesaplama', 'sort_order', [999, 140], 13],
            ['toplu-kdv-hesaplama', 'sort_order', 11, 16],
            ['kidem-tazminati-hesaplama', 'sort_order', 40, 20],
            ['ihbar-tazminati-hesaplama', 'sort_order', 50, 26],
            ['issizlik-maasi-hesaplama', 'sort_order', [999, 160], 27],
            ['emekli-maasi-hesaplama', 'sort_order', 100, 28],
            ['netten-brute-maas-hesaplama', 'sort_order', 20, 29],
            ['tecil-faizi-hesaplama', 'sort_order', 6, 36],
            ['doviz-cevirici', 'sort_order', 70, 20],
            ['ortalama-vade-hesaplama', 'sort_order', 20, 60],
        ];
        foreach ($menu as [$slug, $alan, $eski, $yeni]) {
            $row = $db->fetch('SELECT id, ' . ($alan === 'is_featured' ? 'is_featured' : 'sort_order') . ' AS v FROM tools WHERE slug = ?', [$slug]);
            if (!$row || (int) $row['v'] === $yeni) {
                continue;
            }
            if (in_array((int) $row['v'], (array) $eski, true)) {
                $db->update('tools', [$alan => $yeni, 'updated_at' => $now], 'id = :id', ['id' => $row['id']]);
            } else {
                $notlar[] = "{$slug} {$alan} panelden değiştirilmiş ({$row['v']}); menü seçimi için önerilen değer {$yeni}";
            }
        }

        foreach ($notlar as $n) {
            $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => mb_substr('0096: ' . $n, 0, 500), 'ip' => '', 'created_at' => $now]);
            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, "0096 not: {$n}\n");
            }
        }
        Cache::clear();
    },
];
