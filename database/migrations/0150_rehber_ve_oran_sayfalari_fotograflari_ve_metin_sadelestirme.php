<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;
use App\Core\PageImages;

/*
 * Rehber ve oran sayfalarında sayfa fotoğrafları ve sadeleştirilmiş metin. İdempotent; SQLite ve MySQL uyumlu.
 *  1) media: sayfa fotoğraflarının kayıtları (başlık bandı, içerik figürleri, kapanış; App\Core\PageImages). Liste üretim betiğinin
 *     yazdığı database/content/sayfa-gorselleri.php'den okunur; yalnız eksik kayıt eklenir, panelde değiştirilmiş kayda dokunulmaz.
 *     İçeriğinde zaten iki fotoğraf olan rehberde yalnız bant ve kapanış vardır (sayfa başına en çok dört fotoğraf). Daha önce
 *     kaydı olan sayfalarda yalnız dosya yenilendi; boyutlar aynı kaldığı için media kaydı değişmez.
 *  2) İçerik: tekrar eden ve dolgu cümleleri çıkarılmış metin. Oran/tutar, tarih, tablolar, yer tutucular, bağlantılar, SSS, kaynaklar ve
 *     son kontrol tarihleri aynen kalır. Yeni değer database/content/oranlar.php ve rehberler.php'den okunur. Alan yalnız önceki
 *     varsayılanı (sha256) taşıyorsa değişir; panelden yazılmış metne dokunulmaz ve audit_log'a tek not düşer. Yalnız kısaltma olduğu
 *     için "Son güncelleme" tarihi ilerletilmez (içerik bilgisi değişmedi).
 */
return [
    'description' => 'Rehber ve oran sayfalarında sayfa fotoğrafları ve sadeleştirilmiş metin',
    'up' => static function (Database $db): void {
        PageImages::seed($db);

        $atlanan = [];
        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        $sha = static fn (?string $s): string => hash('sha256', $norm($s));

        // [bölüm, slug, önceki varsayılanın özeti]
        $sayfalar = [
            ['rehber', 'kagit-fatura-kalkiyor-2027', 'abad8380309b313a237ebc1533daefeeef197ba05c1ba63b6850cdca9511f8eb'],
            ['rehber', 'e-fatura-e-arsiv-zorunlulugu', 'e6719d1cf6af20dab18c7ae62cbdcf557c5f71a4bced48ed030e36ff5e53ee70'],
            ['rehber', 'e-arsiv-portal-basvurusu', '691f5891de9988f05fe2ae24660ab1da979a6178201ca2b36c2ec47ffd40ec16'],
            ['rehber', 'sahis-sirketi-nasil-kurulur', '0da059c47129c970e9d6499b575bae807aa4570c95920e7da4772e149774b552'],
            ['rehber', 'limited-sirket-nasil-kurulur', '6aa2cf0bffc77721cdb2423353cf2ec3778b74a9628fb63d82b3a1e14fc6f643'],
            ['rehber', 'resmi-tatiller-2027', '80ea9df58ff69510861f0a0bb7302f2109fb94e67b9cb2285d43fd37af484bb5'],
            ['rehber', 'bilanco-esasina-gecis-2027', 'e75ade1329627a94b6cfbd78e739e982520101855db8944a8393ee293afd0f9e'],
            ['rehber', 'mali-musavir-e-donusum-bedeli', 'e7ab165c6c0f09623f1ae968bd6731ab6b428ec656c636de4ef5bae4e04e80ba'],
            ['oranlar', 'zam-ve-oran-tablosu', '6d1b7a837df2c4d93281df38cb8cad442fe4864e410c3d8be8ae3e5840b7e2ee'],
            ['oranlar', 'asgari-ucret', '184cb55c72706222cd8cb6c9eaf09e62ac17cff71e8d180d180273d201ca36d8'],
            ['oranlar', 'gelir-vergisi-dilimleri', 'b80b1d2681da99d567068fd3e55be4bdfeb5b19fb945a2546568577b4f901e9a'],
            ['oranlar', 'kidem-tazminati-tavani', 'f8b9f48769f4640eb8027b0b43d84917557d083d9a25b5a43b1cee4bd727d000'],
            ['oranlar', 'yeniden-degerleme-orani', '8d5d53e8c443903e9a1ba5b5da4a8df9716783762f74fd96efce892aa05efb0f'],
            ['oranlar', 'kira-artis-orani', '2f949485b5418bc24665fecdaec1c4c322e357911e86357b950f3d71dd229192'],
            ['oranlar', 'yi-ufe-endeksi', 'dc99ef9d3ddcfa6edb1f08f728e5e1424939da39f1b228a3b1cfa57fca5d2399'],
            ['oranlar', 'gecikme-zammi-ve-tecil-faizi-orani', 'a22ff9b780cba13cadf2bd73371e638dd56904a225a93e92f50133cd7b961739'],
            ['oranlar', 'amortisman-oranlari-faydali-omur', '4410f6f35b7bfd225134f14eb0b92227058b8356bef51c81200b152692f1812a'],
            ['oranlar', 'yasal-faiz-orani', 'bc9da584c401903b877964938f7238af6e61bd1d0c0ff57c013227856c7bc95c'],
            ['oranlar', 'tek-duzen-hesap-plani', 'e91e07fc8bd6743445ead7d06d18763a04771edb22b7f8d2bf0ddd3fea44713e'],
            ['oranlar', 'reeskont-ve-avans-faiz-orani', '34212003a3e44eaf3ffe80fbbc3d9faaef48c3b16fe74fc446e7b18ffa884b91'],
            ['oranlar', 'tufe-endeksi-tablosu', '14d3845c2b54087c7b5c3a225fae111cb3b07738eedda2e4ecacb3e622d27a00'],
            ['oranlar', 'kredi-karti-azami-faiz-oranlari', 'f9b5b4c501ca78ce526644eee5a1f94e9f516e72dc16a2cd907b756cac6afbc9'],
            ['oranlar', 'defter-tutma-hadleri', 'f52d066f35a1ac446cdda9e06f25922a0cf92f99860358c824369b5d7905d1fd'],
            ['oranlar', 'tcmb-doviz-kurlari', '5c1b8f18adc1d2f7ec1e63879f917735b2471ead1b78b1469d24327a19cca42e'],
            ['oranlar', 'fatura-duzenleme-siniri', '26e3dc8ec72f056918d494b348acc75d6cb87928efade5484223f83cfb037057'],
            ['oranlar', 'damga-vergisi-oranlari', '194a1354380dc885d23d17f0b12923f42ba6c55924b72fee76bad7b34f9906c6'],
            ['oranlar', 'parametre-merkezi', 'cfe4f9f75005b10d6edda6f4a1b58121c54deb99009780ea7a61d1615d343a08'],
            ['oranlar', 'ticaret-sicili-harclari', '8bffa1a0f5e52a814c831d15c86ed72ca9b7dfa795329d3260b8ebc66c296a18'],
            ['oranlar', 'memur-maas-katsayilari', '971a9492bdf30794f15577a5fc1689c7145a225a4dc58498823f46fa587a50d4'],
            ['oranlar', 'memur-ve-emekli-zam-oranlari', '9cd34d3aecfb96e6b6c44b27f22070850296ca232c52b309f01831cbd9373536'],
            ['oranlar', 'mtv-tutarlari', '718dde3d999fdcfe015d3f1984718cbb92a815b5e2e839385030b70714393f56'],
            ['oranlar', 'harc-tutarlari', '4dbf75777ee20d18193b0e4ceedae43df72f7c2e3b4a797db7d5661c887d2f95'],
        ];
        $kaynaklar = [
            'oranlar' => require dirname(__DIR__) . '/content/oranlar.php',
            'rehber' => require dirname(__DIR__) . '/content/rehberler.php',
        ];
        foreach ($sayfalar as [$bolum, $slug, $eski]) {
            $yeni = (string) ($kaynaklar[$bolum][$slug][1] ?? '');
            $row = $db->fetch('SELECT id, content FROM pages WHERE slug = ? AND section = ?', [$slug, $bolum]);
            if (!$row || $yeni === '' || $norm($row['content']) === $norm($yeni)) {
                continue;
            }
            if ($sha($row['content']) !== $eski) {
                $atlanan[] = "/{$bolum}/{$slug}";
                continue;
            }
            // updated_at sayfanın görünür "Son güncelleme" tarihidir: yalnız kısaltma olduğu için ilerletilmez
            $db->query('UPDATE pages SET content = ? WHERE id = ?', [$yeni, $row['id']]);
        }

        if ($atlanan) {
            $detay = mb_substr('0150: panelden değiştirildiği için sadeleştirilmiş metin uygulanmadı: ' . implode(', ', $atlanan)
                . '. Önerilen metin database/content/oranlar.php ve rehberler.php\'de.', 0, 500);
            if (!$db->fetch("SELECT id FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail = ?", [$detay])) {
                $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => $detay, 'ip' => '', 'created_at' => Database::now()]);
            }
            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, $detay . "\n");
            }
        }
        Cache::clear();
    },
];
