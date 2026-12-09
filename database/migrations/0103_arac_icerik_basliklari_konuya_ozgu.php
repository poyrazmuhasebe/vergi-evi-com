<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * En çok aranan 20 aracın içerik metninde kalıp başlıklar ("Formül", "Örnek hesaplama", "Dikkat edilmesi gerekenler",
 * "Sık yapılan hatalar") bölümün anlattığı konuyu ve okurun sorusunu adlandıran başlıklarla değişir; "Etiket:" diye başlayan kalın
 * madde listelerinin bir kısmı düz cümleye ya da tabloya, "…-abilirsiniz" ile biten bağlantı cümlelerinin bir kısmı kısa cümleye döner.
 * Rakam, oran, tarih, formül, örnek hesap, kanun ve madde atıfları ile bağlantılar aynıdır. "X nasıl hesaplanır?" ve "Yasal dayanak"
 * başlıkları kalır (ilki arama sorgusunun karşılığı, ikincisi resmî kaynak bağlantılarının bölüm işareti). SSS'ye dokunulmaz.
 * Editoryal İlkeler'deki "Dikkat edilmesi gerekenler bölümünde" diyen madde de genel bir anlatıma döner (aşağıda).
 *
 * İçerik yalnız bir önceki varsayılanı taşıyorsa (sha256 özeti) ya da kodla son eşitlenen değerle aynıysa (code_sync özeti; panelden
 * değiştirilmediğini gösterir) değişir; panelden değiştirilmiş içeriğe dokunulmaz, audit_log'a not düşülür. İdempotent.
 * Yeni değerin kaynağı aracın meta.php'sidir.
 * content_updated_at değişmez: hesap ve mevzuat içeriği aynı kaldı, yalnız başlıklar ve cümle biçimi değişti; 20 sayfanın aynı gün
 * güncellenmiş görünmesi (sitemap lastmod, dateModified, "Son güncelleme") okuru ve arama motorunu yanıltır.
 */
return [
    'description' => 'Öncelikli 20 aracın içeriğinde konuya özgü başlıklar, sadeleşen kalın etiketli listeler ve bağlantı cümleleri; editoryal ilkelerde başlık maddesi',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $notlar = [];
        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        $sha = static fn (?string $s): string => hash('sha256', $norm($s));

        // slug => [modül, önceki içeriğin özeti]
        $araclar = [
            'asgari-ucret-hesaplama' => ['asgariucret', 'b646df650e8b9f1ec31565121932743c998b952e726de1726035c6f128988abb'],
            'damga-vergisi-hesaplama' => ['damga', 'ddb6fac49cb15f5c96eb01facca469269ed164281c3939d0a368271e6c98f17f'],
            'emekli-maasi-hesaplama' => ['emeklimaasi', '47ed45cf04c0f37959ac3e8047289898a6e57df923d89895455d1e2f9aa9461f'],
            'emlak-vergisi-hesaplama' => ['emlak', '87021441fa1e372e0acb205168647f0f4006f38939913332eb14728d5c68789a'],
            'enflasyon-hesaplama' => ['enflasyon', 'd067172d6e65bb2df039d6aa172e2515b32c9455464f9c7f5335db576ac68fe0'],
            'gecikme-zammi-hesaplama' => ['gecikmezammi', 'f5499c49ec9d4b5d0478ea1097d40d71a5d9ea0eb501613c61e328a92b7d4ace'],
            'gelir-vergisi-dilimleri' => ['gvdilimleri', 'c3a03a82c5f3460eb525c9c7b303576c4d51ecbca77ad4405327adbd08d47f54'],
            'ihbar-tazminati-hesaplama' => ['ihbar', 'c37a9ea71d70fa4e4f8b5f74e693f3abe6390a5cfeeca9ce39d0899e8f7e8fdd'],
            'issizlik-maasi-hesaplama' => ['issizlik', '96ebfc174044fdd0c40d8b05c812bc56746b496c3de3ea5fd04aa516c3a49865'],
            'isten-cikis-hesaplama' => ['istencikis', 'd370478b2ef8d7f593a284a6b3e9b269bc294e477ba576da059bd8ec505f2c1f'],
            'kdv-hesaplama' => ['kdv', 'ec6188df15b5f785157d70d95df8e48540cc5feea36ed37ff975fc0f233e1168'],
            'kdv-tevkifat-hesaplama' => ['kdvtevkifat', '5b5a4442a34d894d66af649c96e0862d6ff45c63218703c8f0dc06d6fce39b72'],
            'kidem-tazminati-hesaplama' => ['kidem', '2af6bfe1ef55ebcb124e132aa1f8192200c296d4e4df471db6f3ddefdd525620'],
            'kira-artis-orani-hesaplama' => ['kiraartis', '848c1d82e5866caf4fbc0fb0ce7cf25c93a76bd24c7ec5cbc74c0be7aef840ed'],
            'maas-hesaplama' => ['maas', 'e4ab025c71340b160f5397f4449e45382dc689861bba82d44ed11fa3a0b89075'],
            'mtv-hesaplama' => ['mtv', '2b0e200517dfa2697e6bf37d4da7c8d987c5e43f6fdde0785b8c9bc7bf592f82'],
            'netten-brute-maas-hesaplama' => ['nettenbrute', '5654f88eb932f07c2c1d3c735c5690be5f83705c3c2e5ae7c2660e960d2cb013'],
            'sgk-primi-hesaplama' => ['sgkprimi', '958caf3b262343cfb7573b435db46a65fded413e3e3a24779730b9975dc69b89'],
            'yeniden-degerleme-hesaplama' => ['yenidendegerleme', '8bfd7ce1514b506eebcd029517a1bf2e381b9bd582cd1058624e6fcbfae0dcb8'],
            'yillik-izin-hesaplama' => ['yillikizin', '0379537cfbf42888a09135c7f9873b54c0d53cc37cf74ec113d81471722ab80f'],
        ];
        foreach ($araclar as $slug => [$modul, $eski]) {
            $f = ROOT_PATH . '/app/tools/' . $modul . '/meta.php';
            $row = $db->fetch('SELECT id, content FROM tools WHERE slug = ?', [$slug]);
            if (!$row || !is_file($f)) {
                continue;
            }
            $yeni = (string) (((array) require $f)['content'] ?? '');
            $mevcut = (string) $row['content'];
            if ($yeni === '' || $norm($mevcut) === $norm($yeni)) {
                continue;
            }
            $eslenen = $db->value("SELECT hash FROM code_sync WHERE tool_slug = ? AND field = 'content'", [$slug]);
            if ($sha($mevcut) === $eski || (is_string($eslenen) && $eslenen === $sha($mevcut))) {
                $db->update('tools', ['content' => $yeni, 'updated_at' => $now], 'id = :id', ['id' => $row['id']]);
            } else {
                $notlar[] = "{$slug} içeriği panelden değiştirilmiş; dokunulmadı, önerilen metin aracın meta.php dosyasında (Kod ile eşitle ile karşılaştırın)";
            }
        }

        // Editoryal İlkeler sabit bir "Dikkat edilmesi gerekenler" bölümü vaat ediyordu; o başlık konuya özgü başlıklara dönüyor. Yalnız bu
        // madde yerinde değişir, sayfanın geri kalanındaki panel düzenlemeleri korunur. Yeni metnin kaynağı database/content/kurumsal-sayfalar.php.
        $eskiMadde = '<li>Bir kuralın istisnası veya sonucu değiştirebilecek özel durumlar "Dikkat edilmesi gerekenler" bölümünde ayrıca belirtilir.</li>';
        $yeniMadde = '<li>Bir kuralın istisnası veya sonucu değiştirebilecek özel durumlar, konusunu adlandıran ayrı bir başlık altında belirtilir.</li>';
        $sayfa = $db->fetch("SELECT id, content FROM pages WHERE slug = 'editoryal-ilkeler' AND section = ''");
        if ($sayfa) {
            $metin = str_replace("\r\n", "\n", (string) $sayfa['content']);
            if (substr_count($metin, $eskiMadde) === 1) {
                $db->update('pages', ['content' => str_replace($eskiMadde, $yeniMadde, $metin), 'updated_at' => $now], 'id = :id', ['id' => $sayfa['id']]);
            } elseif (!str_contains($metin, $yeniMadde)) {
                $notlar[] = '/editoryal-ilkeler içeriği panelden değiştirilmiş; "Dikkat edilmesi gerekenler" bölümünü anan maddeyi database/content/kurumsal-sayfalar.php\'deki metinle elle eşitleyin';
            }
        }

        foreach ($notlar as $not) {
            $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => mb_substr('0103: ' . $not, 0, 500), 'ip' => '', 'created_at' => $now]);
            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, "0103 not: {$not}\n");
            }
        }
        Cache::clear();
    },
];
