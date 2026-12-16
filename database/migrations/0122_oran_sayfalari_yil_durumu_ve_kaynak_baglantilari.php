<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;
use App\Core\ResmiKaynaklar;

/*
 * Oran ve rehber sayfaları (database/content/oranlar.php, rehberler.php). İdempotent.
 *  1) Başlığında 2027 yazan ama 2026 tutarını gösteren altı oran sayfasının (asgari ücret, gelir vergisi dilimleri, SGK taban ve tavan,
 *     kıdem tazminatı tavanı, MTV, harç) ilk cümlesi {{yeniyil:ozet-<kalem>-2027}} ile başlar: 2027 değeri açıklanmadıysa önce bunu,
 *     sonra aşağıdaki tutarların 2026'ya ait olduğunu söyler; değer yayına alınınca cümle kendiliğinden yeni değeri verir.
 *  2) "Kaynaklar" bölümlerindeki kanun ve Resmî Gazete künyeleri resmî metne bağlanır (App\Core\ResmiKaynaklar); asgari ücret ve SGK
 *     taban-tavan sayfalarında asgari ücret kaynağı Resmî Gazete künyesiyle yazılır; iki sayfada Vergi Usul Kanunu bağlantısının
 *     yanlış tertip numarası düzelir.
 *
 * Sayfa içeriği yalnız bir önceki varsayılanla birebir aynıysa yenisiyle değişir. Panelden düzenlenmiş sayfada yalnız 2'deki bağlantı
 * dönüşümü ve tertip düzeltmesi uygulanır (metni değiştirmez); 1'deki ilk cümle için audit_log'a not düşülür.
 * updated_at ("Son güncelleme") yalnız ilk cümlesi değişen sayfalarda ilerler.
 */
return [
    'description' => 'Oran sayfalarında 2027 durum cümlesi, kaynaklarda resmî metin bağlantıları',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $notlar = [];
        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        $sha = static fn (?string $s): string => hash('sha256', $norm($s));
        $ilkCumle = ['asgari-ucret', 'gelir-vergisi-dilimleri', 'sgk-taban-tavan', 'kidem-tazminati-tavani', 'mtv-tutarlari', 'harc-tutarlari'];
        $kaynak = [
            'oranlar' => require dirname(__DIR__) . '/content/oranlar.php',
            'rehber' => require dirname(__DIR__) . '/content/rehberler.php',
        ];
        $tertip = ['MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=5' => 'MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4'];

        // [bölüm, slug, önceki varsayılanın özeti]
        $sayfalar = [
            ['oranlar', 'asgari-ucret', 'ef7ceaa473bbc300825e106972685322a0ae0b00667351c24d155f93d08af9cc'],
            ['oranlar', 'gelir-vergisi-dilimleri', 'add7bb3270b79627eb17b4470ea861e4617b31d5329cf1f22acf3c352a19d8cd'],
            ['oranlar', 'sgk-taban-tavan', 'effef36b11710ca1f8f8ad244adc7a4b4f001befbe56890c3fcf0aecb680129f'],
            ['oranlar', 'kidem-tazminati-tavani', '4f99a8dc1713c5acb508166054c9c591cbb732468fb67b24a9a4a148d18d4b92'],
            ['oranlar', 'yeniden-degerleme-orani', '93c5003c85c98fe6f0243109b233dbf81527a32eb7026c27851916b4b308674a'],
            ['oranlar', 'gecikme-zammi-ve-tecil-faizi-orani', '4c6d1670cd041f322eca8d2cbd52e351bd73baa9dd2bd04e7c0ba6e259e3cd34'],
            ['oranlar', 'kira-artis-orani', 'd43069da1def7c65801b265fe862fc08f2721cc32ae669d3457814023f62e2b4'],
            ['oranlar', 'yi-ufe-endeksi', 'c126cfd73b714ef95d6f3502b5f728fbc253b4e6c1b3c232ba891161affc6a78'],
            ['oranlar', 'amortisman-oranlari-faydali-omur', '3fd7db5bffc4367c49c96d8c84559097419b4eb86c16c6b4410dec01c4354257'],
            ['oranlar', 'tek-duzen-hesap-plani', '410ce8b9ec82f59340802dfc1f2a88db110320da74380c9959e04dc9c6e2eda9'],
            ['oranlar', 'defter-tutma-hadleri', '6eb315abca229006a5573c9e657cd6a70cd1748c6224f708528b3c48fbff7f6c'],
            ['oranlar', 'fatura-duzenleme-siniri', '4ba7b32c903b1438e4ca9d7fbb144ef49ce864514435d3d95d4391946ceff092'],
            ['oranlar', 'damga-vergisi-oranlari', 'c98e40f005f253b3529ed7026932db87876d4bf2e43a20e9acb816b61dc9a970'],
            ['oranlar', 'ticaret-sicili-harclari', 'e444edfde7dade93a4caa698795a2f7503ce9c29abb403d2d3395833b8c8ff25'],
            ['oranlar', 'memur-maas-katsayilari', '2cc90f2e2edc72c0503395eed0b0fce8c48840634c441725650ff07ba9bede7b'],
            ['oranlar', 'yasal-faiz-orani', '9fbaf8137e13518a7193f617d58de01ba52a21b6220ac18be4b7b64f5d3ea818'],
            ['oranlar', 'reeskont-ve-avans-faiz-orani', '4b368edb7d6157d4f8d2653fb398b7a1209fb0b8f8c985a9d39da28425e78475'],
            ['oranlar', 'tcmb-doviz-kurlari', 'a30f35ef29ae483f1b7248befac079c88c2ba17bb45ef0d80554396b69bea422'],
            ['oranlar', 'memur-ve-emekli-zam-oranlari', '0461be387b96d03ac40e7179fffe4c407abcc17dbcd410d470d38ac1b141e2a3'],
            ['oranlar', 'zam-ve-oran-tablosu', '0ced064775cd02bc37b6c96cd1799e89078e36efced3d8777f7208c5dfb0f49f'],
            ['oranlar', 'mtv-tutarlari', '4b3b1b5620badccd78829ab9d02a061dd2d931b4cfc5cb11cc4a51bd08eafd44'],
            ['oranlar', 'harc-tutarlari', '4ec37044b0c53c987a816eb4e4b992dc776e6092c86dba51e5b8803a9f2e4d35'],
            ['rehber', 'kagit-fatura-kalkiyor-2027', '4247670a99e2164669655dba428d126afc355be71d11e869260af8bbee24d12b'],
            ['rehber', 'bilanco-esasina-gecis-2027', 'b099600795ab832851073b2b93b7517c2033072fb70e0f8d9116d3416698fd78'],
            ['rehber', 'e-fatura-e-arsiv-zorunlulugu', 'ad8f57486fd6c338fc5dd3a15ae60a955106b6f7afd0e0745eb3dc7fa60952ee'],
            ['rehber', 'e-arsiv-portal-basvurusu', 'a9a3f4024c8ea84a4cc71471d8ec997dddb7600ec4f9aead0a85ef883bac54b5'],
            ['rehber', 'sahis-sirketi-nasil-kurulur', '743e206b1c94ae0a1673b6b0ab5088fac207619e5dbc3f6f56ab56dd5d89f367'],
            ['rehber', 'limited-sirket-nasil-kurulur', '1e04d3fcc2ffe7e48748dd69aa6762f3d5d0d75e05e16fb687cd157ad6b701e0'],
            ['rehber', 'resmi-tatiller-2027', '733f034c074795893280cc69a63665c03ca89dba42b4066aea79768144ec1ef4'],
        ];

        foreach ($sayfalar as [$bolum, $slug, $eski]) {
            $yeni = (string) ($kaynak[$bolum][$slug][1] ?? '');
            $row = $db->fetch('SELECT id, content FROM pages WHERE slug = ? AND section = ?', [$slug, $bolum]);
            if (!$row || $yeni === '' || $norm($row['content']) === $norm($yeni)) {
                continue;
            }
            $mevcut = (string) $row['content'];
            if ($sha($mevcut) === $eski) {
                $guncel = ['content' => $yeni];
                if (in_array($slug, $ilkCumle, true)) {
                    $guncel['updated_at'] = $now;
                }
                $db->update('pages', $guncel, 'id = :id', ['id' => $row['id']]);
                continue;
            }
            $bagli = strtr(ResmiKaynaklar::bagla($mevcut), $tertip);
            if ($bagli !== $mevcut) {
                $db->update('pages', ['content' => $bagli], 'id = :id', ['id' => $row['id']]);
            }
            if (in_array($slug, $ilkCumle, true) && !str_contains($mevcut, '{{yeniyil:ozet-')) {
                $notlar[] = "/{$bolum}/{$slug} içeriği panelden değiştirilmiş; ilk cümleyi {{yeniyil:ozet-…-2027}} ile başlatın (database/content/oranlar.php)";
            }
        }

        foreach ($notlar as $not) {
            $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => mb_substr('0122: ' . $not, 0, 500), 'ip' => '', 'created_at' => $now]);
            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, "0122 not: {$not}\n");
            }
        }
        Cache::clear();
    },
];
