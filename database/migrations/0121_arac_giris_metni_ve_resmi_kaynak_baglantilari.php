<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\CodeSync;
use App\Core\Database;
use App\Core\ResmiKaynaklar;

/*
 * Araç sayfaları: H1 altındaki giriş metni, resmî kaynak bağlantıları ve yıllık değerlerin Resmî Gazete künyesi. İdempotent.
 *  1) Giriş metni: giriş metni olmayan üç araca (KDV, SGK borcu taksitlendirme, e-Arşiv) aracın kuralını söyleyen cümle; toplu KDV ve
 *     finansal oran analizinde kural cümlesi; altı araçta sayfanın altındaki uyarıyı tekrarlayan "sonuç bilgilendirme amaçlıdır" kuyruğu
 *     kalkar. Boş giriş metni yalnız önceki varsayılan da boşsa ve kurulumdaki başka araçlarda giriş metni varsa doldurulur.
 *  2) "Yasal dayanak" ve "Kaynaklar" bölümlerindeki kanun adları mevzuat.gov.tr'deki güncel metne, Resmî Gazete künyeleri o günün
 *     sayısına bağlanır (App\Core\ResmiKaynaklar: yalnız açılıp doğrulanmış adresler).
 *  3) Asgari ücrete ve gelir vergisi tarifesine dayanan dokuz bordro ve SGK aracının dayanak bölümüne 2026 tutarlarının künyesi
 *     (Asgari Ücret Tespit Komisyonu Kararı, RG 26.12.2025/33119; 332 Seri No.lu GVGT, RG 31.12.2025/33124 5. mük.) eklenir.
 *
 * Alan yalnız bir önceki varsayılanı (sha256 özeti) ya da kodla son eşitlenen değeri (code_sync) taşıyorsa aracın meta.php'sindeki yeni
 * değere geçer. Panelden değiştirilmiş içerikte yalnız 2'deki bağlantı dönüşümü uygulanır (metni değiştirmez, bağlantı ekler);
 * künye ya da giriş metni değişikliği bekleyen alan için audit_log'a not düşülür.
 * content_updated_at yalnız 3'teki araçlarda ilerler (dayanak bölümüne yeni kaynak eklendi); bağlantı eklemek ve giriş cümlesi
 * hesap ya da mevzuat içeriğini değiştirmediği için diğer araçların "Son güncelleme" tarihi değişmez.
 */
return [
    'description' => 'Araç giriş metinleri, yasal dayanakta resmî kaynak bağlantıları ve bordro araçlarında Resmî Gazete künyesi',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $notlar = [];
        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        $sha = static fn (?string $s): string => hash('sha256', $norm($s));
        $bos = $sha('');
        $girisEslenmis = (int) $db->value("SELECT COUNT(*) FROM tools WHERE intro IS NOT NULL AND intro <> ''") > 0;
        $kunye = ['bagkurprimi', 'huzurhakki', 'issizlik', 'isverenmaliyeti', 'kidem', 'kisacalisma', 'raporparasi', 'saatlikucret', 'sgkprimi'];

        // slug => [modül, [alan => önceki varsayılanın özeti]]
        $araclar = [
            'adat-hesaplama' => ['adat', ['content' => '7688d3fd8ed6f88c29efb9af0bcb752d94a55b8ef55daa1f6d060918f3549634']],
            'amortisman-hesaplama' => ['amortisman', ['content' => '802904ce675e86e8bdb0d1f3b61f7b58e3ff52bf96e4d00fd04f5a730db5757d']],
            'asgari-iscilik-hesaplama' => ['asgariiscilik', ['content' => 'a52e8b7e549be3f1690026b8d402b9be78b0b4f4d52c1788e87d6c2d65369993']],
            'asgari-kurumlar-vergisi-hesaplama' => ['asgarikv', ['content' => 'f355c67c8fa7ce32501cd9277ee27cfe13688d3b41674d071039df385ba0bb8f']],
            'bag-kur-primi-hesaplama' => ['bagkurprimi', ['content' => 'd541cad0fa37818bb3d93cff12c16184e190b072d74f116abe5aa3a7422a15b8']],
            'bes-devlet-katkisi-hesaplama' => ['besdevlet', ['content' => 'dab3814e89a006d3728148493db4b83ff84986de47d8c60f6cc5b64f44a3889c']],
            'binek-oto-gider-kisitlamasi-hesaplama' => ['binekoto', ['content' => '1ab097d207c23506a87219431448ac66adb26ab1423757df2c0cafa39548537d']],
            'borclanma-hesaplama' => ['borclanma', ['content' => '2257ccfcf869f7ccce536f613c86f0192762d8708afe306943053bf42129c5c6']],
            'damga-vergisi-hesaplama' => ['damga', ['content' => '0e514e74f7c9347117cd681c627a8421c93d43a4a907f377761bb1572166a4ea']],
            'dava-harci-hesaplama' => ['davaharci', ['content' => '843df7df3099389902a2ea0649c8d1467874b4e6afdebd0d63c4f2e8c1b3b546']],
            'defter-tutma-usulu-tespiti' => ['defterusulu', ['content' => '28311794f6256a9a06a6dc6f340191c16d0940ffd2a724b8d299774a1b4fc896']],
            'deger-artis-kazanci-hesaplama' => ['degerartis', ['content' => '144c3a417bb12eff07e74984fe8b34e1f31d207c34b310ff06a011485c84c969']],
            'degerli-konut-vergisi-hesaplama' => ['degerlikonut', ['content' => '3afce28d275d3507c574433f6d44bef703a4611fc141fa9db067821b22ef35b2']],
            'dogum-izni-hesaplama' => ['dogumizni', ['content' => '92b5cdc083b530f06bbecc61cb0a0039b4f617ff71203cbfb86909c184c65135']],
            'doviz-cevirici' => ['dovizcevirici', ['intro' => '8d5ce744e2c31a566beb7671584d8102f1dba99948c9cca458755accfb4f6450', 'content' => 'e6822f2fc9aca77a2d9a943ec4446440522df3b1a01a0d24bcc433355415135e']],
            'doviz-degerleme-hesaplama' => ['dovizdegerleme', ['content' => '5156f0118e22df84fc03ddd3879ac8fe7e245e8f7016cae2ca4123d0a1537273']],
            'e-arsiv-fatura' => ['earsiv', ['intro' => 'e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855', 'content' => '993c388f4f740a4e4ec82291814e27d2791a5adafeef63c5ebc2ef71db60141e']],
            'e-fatura-e-arsiv-zorunluluk-kontrolu' => ['efaturazorunluluk', ['content' => '8dea5ed8bf172b6dbd488682c6562116eb357fd56619f4e104f47125b8376227']],
            'e-tebligat-sure-hesaplama' => ['etebligat', ['intro' => '7fa596a2a42cf4bae3d23741e09271a6e16fbe93404b830743265f5df19a20e5', 'content' => '4d624b577c961979c8593e7ec9bad300249512da508f7aa9cc13518c3f1eae99']],
            'emekli-ikramiyesi-hesaplama' => ['emekliikramiye', ['content' => 'adfb03e120147e70954137d8273ed97c0480c13b9cfed0bdf66661a8753627e5']],
            'emekli-zammi-hesaplama' => ['emeklizam', ['content' => 'c13bc660350b703b25c50ae2ced1ef775c56a8780791a2da9104bfa6bb46fe20']],
            'emlak-vergisi-hesaplama' => ['emlak', ['content' => '6b1b2540b043de590ccaaa11deff307f1a3edbd12b98dc08d498af0035f848ab']],
            'emlakci-komisyonu-hesaplama' => ['emlakci', ['content' => 'd0cb3b38482d896e8ea296b2aa6f439006ebedc94f1558c39ce4e549262c573e']],
            'enflasyon-duzeltmesi-katsayisi' => ['enflasyonkatsayi', ['content' => '9b0dff39db172037c21dcedbeed9060629cbd8dd04a9cd20fe3a517b15dde055']],
            'enflasyon-hesaplama' => ['enflasyon', ['content' => '5992e578c762af89762525f009d0f2ec21dbd19a28285e7ab6fba809b591d24a']],
            'engellilik-indirimi-hesaplama' => ['engelli', ['content' => '41d391dc89ae2b4ae95b78ede82b2fbfa540c724bf405d7ec319584d6ca1c266']],
            'esnaf-muafiyeti-kontrol' => ['esnafmuaf', ['content' => '57d3b986ff644933c860aa9a240114912a79091e29df4fbf88301279aa86b5c6']],
            'faiz-hesaplama' => ['faiz', ['content' => '7653cc5d632850856c223a8ffe1d7a4be29e81dca4df733cf3bfeba703d58479']],
            'fatura-iptal-suresi' => ['faturaiptal', ['content' => '2dac3b286986a84d53e47fb8176b6581347c987fdd6ebc35e6b1bf04e11a919f']],
            'finansal-oran-analizi' => ['finansaloran', ['intro' => 'f6c252e516adf300fe234027ff4af580788addc45f2a15d72fa2ac61406b5244', 'content' => '19c88709ae5ffeb674b970f3a956a322e2431ea45707ff05ac534916e45669c5']],
            'finansman-gider-kisitlamasi-hesaplama' => ['fgk', ['content' => '6c87ae05becc439e4a4c2a8d98b4b97a814b7a32dd31b107aba02bec90be5cfe']],
            'gecici-vergi-hesaplama' => ['gecicivergi', ['content' => 'd2fa0f7580e1f4fa9954179414e6fd8afe02319a1f48cb1820e06342bc4d9aa1']],
            'gecikme-zammi-hesaplama' => ['gecikmezammi', ['content' => '55795cbd646676a714a3582a0dd827187769711c1a8bffb3e11dad99e332fe6c']],
            'gecmis-yil-zarari-mahsubu' => ['gyzarar', ['content' => '99ededcad93984c818c6ee8f1c0d631267e37992d8f3a9a54024c617f75c6681']],
            'gelir-vergisi-dilimleri' => ['gvdilimleri', ['content' => '2cd7c206e0dd7c54829bf05bb49333d0557bed2579242a58c0602eb789086c86']],
            'gider-pusulasi-hesaplama' => ['giderpusulasi', ['content' => '9d6bc31ea7f64bd1a159b55769522882ee9702574fe3f6441bced0a849779481']],
            'gss-primi-hesaplama' => ['gssprimi', ['content' => '5bdd5310423de5683b8f6098bf53519bf8dc5ec90a284ac82d1acfc0fb1872e5']],
            'gumruk-vergisi-hesaplama' => ['gumruk', ['intro' => '5b70ba5495a8ee95eda89852823a7f395867f5289113b06282f63ca106a067ef', 'content' => 'd6010dd7327f847b20d2f589e61f9f800d2b4073de41d2ad50a03888f87613c5']],
            'harc-hesaplama' => ['harc', ['content' => '23020f45c0cee5c6c4728743ec1e6569f64484726c948565fb4a7c04774a56c6']],
            'harcirah-hesaplama' => ['harcirah', ['content' => 'f550aec3f4cc629ddf8c3ec3097a67178d0671568e511bbd1c6cbc53c6a5085b']],
            'huzur-hakki-hesaplama' => ['huzurhakki', ['content' => 'e44a387894230c2bba2479af2c91d22e1b6d9b62a4f097eb139bb27d322f437a']],
            'iban-dogrulama' => ['iban', ['content' => 'cf9d8ee1447405b0014824f45b3c9461159c4f5efe55f21d7390349793881b54']],
            'icra-masrafi-hesaplama' => ['icramasrafi', ['content' => '9ec960c162fd95ce4bc73b1f61857ca441ad49bd680a95bb09cb39e2e0d016ee']],
            'iki-bilinmeyenli-kdv-matrah-hesaplama' => ['kdvmatrah', ['content' => 'b220b75b2144bb8d83942a7a16141bda529a9e74165385711338ba9d76756ed1']],
            'is-gunu-hesaplama' => ['isgunu', ['content' => '61e3d1878ab5060d74ce895be5470c9ae956de99d21aee7edbfce6f9cb2da732']],
            'iskonto-hesaplama' => ['iskonto', ['content' => '6409009f277804675f0885a0001ed0732698ff35f0610e0d2706dde3bed195eb']],
            'issizlik-maasi-hesaplama' => ['issizlik', ['content' => '6ccf5a7ca46e65219d477e6a90d49dad1053855c34768701809e97e1ec0421b4']],
            'isveren-maliyeti-hesaplama' => ['isverenmaliyeti', ['content' => '1c82e50d2287ecd85a29ebc37e2b2db5a3fb14200f452502227c11b0da137272']],
            'kambiyo-vergisi-hesaplama' => ['kambiyo', ['intro' => 'c6bfc9040d84f73ffca396434387883672bbec0d862d538615e3d90b75c0e1ec', 'content' => '227f5ecf76b075e0caac75ff015553d7fb5a01dc095de55f7a19e8769f49d14d']],
            'kar-dagitimi-hesaplama' => ['kardagitimi', ['content' => '471c9b6c206eb9fa5a30fbaff08e72d7925291baa4be9e8ca8992f18a8bb46fa']],
            'kar-marji-hesaplama' => ['karmarji', ['content' => '6491952848342a26ac7f41339c963794a09a0348513e3d8bd258adec2ac094a1']],
            'kdv-beyannamesi-hesaplama' => ['kdvbeyan', ['content' => '1853b1a669a51ab26b55ce168b3e34963defd42c6f19b81d127818100fe177c0']],
            'kdv-hesaplama' => ['kdv', ['intro' => 'e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855']],
            'kdv2-sorumlu-sifatiyla-hesaplama' => ['kdv2', ['intro' => '64dadfdb277d19e9a27b0eded526c54d945d898407c506ec1ff33c86bdfc474a', 'content' => 'fc6b59f0c6e68e590366f01c30ed7336b5f6a005f6d7a7b0ee021ff0dfcdbb79']],
            'kidem-tazminati-hesaplama' => ['kidem', ['content' => 'cb9cb4f4d382c2c15fa93a7a367ce9deb475895f78a9bbf272ee13091e52216f']],
            'kidem-tazminati-karsiligi-hesaplama' => ['kidemkarsilik', ['content' => '5f5ccb9667e18b7926497632b7877b94f79c2759d9d7ab4dea66e7dbb13f1f6e']],
            'kira-geliri-vergisi-hesaplama' => ['kirageliri', ['content' => '2504218d5b39d7aaace869ede6b0740a9bae390e714ccdf7f2e93559e9e87b87']],
            'kira-stopaji-hesaplama' => ['kirastopaji', ['content' => '9dea161d9e82a4dd21d87a6b04c2a5f5890207abfc7620424b301bf8d8e94c2f']],
            'kisa-calisma-odenegi-hesaplama' => ['kisacalisma', ['content' => '2e174d536c4fb7b5e6f7a3ab21c888f03f7682b0df3bb75b94e49ce9b268e3e9']],
            'konaklama-vergisi-hesaplama' => ['konaklama', ['intro' => 'fc10230422fe6d21a193ee9450441a7cfd8066943c6856c17fb789d61345aaf7', 'content' => 'ab8d6f8b34d9087e6152497326004cd83184b0f9f976143ed69988b7c9e9b95a']],
            'kredi-erken-kapama-hesaplama' => ['erkenkapama', ['content' => '19259ba98f54476748cbf6369c0610ffd055c030cfeb26a56ca50f07ec760d53']],
            'kredi-hesaplama' => ['kredi', ['content' => 'fc5544a1e9eefa4ed5c8664f9a48193eda34ee1028ce32242f8a32353213cb96']],
            'kredi-karti-gecikme-faizi-hesaplama' => ['kredikarti', ['content' => 'a343c9267164f33a1596a8cbb9efdecb732c258cc0a740d4a4b22082f5094720']],
            'kur-farki-hesaplama' => ['kurfarki', ['content' => 'c99b7764ae927eaf4ba3caf51375e136cb550509d9b39a3c774f4d344f210891']],
            'kurumlar-vergisi-hesaplama' => ['kurumlarvergisi', ['content' => 'd8a52ab56c19319584605e55379883ce1d4eed083d4ae3673dd6881b79c7e581']],
            'leasing-kredi-karsilastirma' => ['leasing', ['content' => 'b3c33ed0cccfdc9032b3d86e279fa35fb5907707e6074738f4ec55e75092b856']],
            'mazeret-izni-hesaplama' => ['mazeretizni', ['content' => '1fa2af967e31547d4fe1efbc836e410364fc42bc37367cc807d8d98b0251f738']],
            'memur-maas-zammi-hesaplama' => ['memurzam', ['content' => '3fd645da916efb25b95ae5e747d5e34e6bed866b16542fd4fcd3fb3b1256db7b']],
            'memur-maasi-hesaplama' => ['memurmaasi', ['content' => '209aa3038eb073f8333aa1cfbeb8771fddd3636dfd8bdc7e6f5641a1393e906e']],
            'menkul-kiymet-getiri-hesaplama' => ['menkulkiymet', ['content' => '08b2a2de117c48233ef88b342979a2073ca738dd5f6b26933d038188ba70999a']],
            'mevduat-faizi-hesaplama' => ['mevduat', ['content' => '432930b73db031c9c2621b844d3ca1e6973f9d649bbffd166d894028bc62eedc']],
            'mustahsil-makbuzu-hesaplama' => ['mustahsil', ['content' => '4ff08e3a2b4a1e7a862a13152c55f679272121bc34279e27144e920cd98cde27']],
            'noter-ucreti-hesaplama' => ['noter', ['content' => '126968c6d59704b6b274c4284d5e26d4926f39ade0b409ef6db388cd3c9297c9']],
            'ortalama-vade-hesaplama' => ['ortalamavade', ['content' => '9e820eecee2422d321aa8d05e9622589e10f97ef71b1fe36e068049443d84d5a']],
            'pazaryeri-kar-hesaplama' => ['pazaryeri', ['content' => 'dd7895337c30f6b42ea873734969ac69dea0ec4a39d8df1c85deecee36b38737']],
            'pismanlik-zammi-hesaplama' => ['pismanlik', ['content' => '7dd4befc0b39db03ed9e203cc5b2151b853b451ed650f24e0fbc6e51b4dab9eb']],
            'proforma-fatura' => ['proforma', ['content' => 'dc6cf4096efb10189f8c68ed2df243930e4da55f5e20ea3aea59c5239b33f250']],
            'rapor-parasi-hesaplama' => ['raporparasi', ['content' => '24a8d06e33d3fb0eca6e38829ac32c2b264c10c04b42fcded653a4741028eb71']],
            'reeskont-hesaplama' => ['reeskont', ['content' => '44a6b843e0f81584d4fd3c8085e7825c3720957a79dd7db9f77218ca47e28d5f']],
            'resmi-tatil-mesaisi-hesaplama' => ['tatilmesai', ['content' => '768308ebeac59acc7c48cda7a3cea0ca908e944e3f9ef17393c6ba2444911d4b']],
            'saatlik-ucret-hesaplama' => ['saatlikucret', ['content' => 'd90a9a5ca30071994f5463b7b4488a05e756916286b70fdc1199f3de22f0528b']],
            'sahis-limited-karsilastirma' => ['sahislimited', ['content' => '47a5149e1c1e30e3467adc9d9b56ed1f68305d44a036f6977833e89858dc7d65']],
            'serbest-meslek-makbuzu-hesaplama' => ['smm', ['content' => '31a312629c77a16169b06d6b0d83fa1724997738118ecfe11561a9bf04740694']],
            'sermaye-artirimi-hesaplama' => ['sermayeartirimi', ['content' => '4129226156f0757eed78b29f0a65fd5d5ce9d6ff74c8f25835a30ac952c78e25']],
            'sgk-borcu-taksitlendirme-hesaplama' => ['sgktecil', ['intro' => 'e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855', 'content' => 'a53f7ce1220aa1d0ff206145ac324364eaf6aabe66929f28c4b32a6317996f55']],
            'sgk-primi-hesaplama' => ['sgkprimi', ['content' => 'de7c2e5ad4b329fe1d7a4acfcb7f9beadae7dd0c8e159b3edb3af6848cdb3421']],
            'sgk-tesvik-hesaplama' => ['sgktesvik', ['content' => '15d3c554ffe41b9ee84623d75c38f9b31f16e480138750b0ad28ed98898b1265']],
            'sirket-kurulus-masrafi-hesaplama' => ['sirketkurulus', ['content' => 'b9051d03c64d293092f8b9922aaa9644cfb08b6c38236afbf78169cf6f06f569']],
            'smmm-ucret-tarifesi-hesaplama' => ['smmmucret', ['content' => '8ddc0c0661ebd88250922c692ca74af431e4ccd4054d265b247f5ae60ddf0a89']],
            'stok-maliyeti-hesaplama' => ['stokmaliyet', ['content' => '4a609c6ec7488741016f0891ecf150efa470304e41aa1a4ba4c84bf86c585a38']],
            'tckn-dogrulama' => ['tckn', ['content' => 'd7f6f09b28ea60c89fc8cab88aa9cd69ddcfaf9653d1743382e8810bf5bd2c93']],
            'tecil-faizi-hesaplama' => ['vergitecil', ['content' => '90f59a4cd7f501cb211fc863c56ce1fbe1023f70c97307d4bc3fd03552a88f12']],
            'tevkifat-kodu-bul' => ['tevkifatkodu', ['content' => '52da2cc67e9cb717045b7ac45b9ef9d400faf7e28a71c616a33b4b16d8f1f321']],
            'toplu-kdv-hesaplama' => ['toplukdv', ['intro' => '57735076c1e02acfb776ca98df621e94ee8c56a2a426ba0fa0edee9d05f721c1', 'content' => '4503796bf847e2fb34af05a996e51bf232b417e535d5e85dc4257af8b2877aac']],
            'tutari-yaziya-cevirme' => ['yaziyla', ['content' => '278143af17e94f8cd5f5ee290e36a3589a50de30d0529ad798d2bb29327e6f00']],
            'ucret-geliri-beyan-kontrolu' => ['ucretbeyan', ['content' => '5f4a2496113cf27db0e8caa5ac2f2e59aca8213a7297a03ada38a2a1d2468d52']],
            'vade-farki-hesaplama' => ['vadefarki', ['content' => 'f9c4b62ba5262a07515b7f6a44a407dce616bbe5edd684140e686d66e9dbec3d']],
            'vekalet-ucreti-hesaplama' => ['vekalet', ['content' => 'c06cfb4999a8bfff25470ffbc63f38b92a99374955f4c1570feeb69b02a6cb60']],
            'veraset-ve-intikal-vergisi-hesaplama' => ['veraset', ['content' => '593e734fa9dbc0527db84ebf27b003a66f946d90b6b416a2f6b9b5e734fc93b4']],
            'vergi-cezasi-hesaplama' => ['vergicezasi', ['content' => 'deadcdff15a0ac7af6a50d61303935cad9bfa92543338925beece947dbe71420']],
            'vkn-dogrulama' => ['vkn', ['content' => '45d62ef9ecf9aa9bb3bc4468e21050e3d5216077dd50c95a7446227b6a1f9146']],
            'yapilandirma-hesaplama' => ['yapilandirma', ['content' => 'aa66287cd56bd1574b3a383033b76b77c47a78c9e6d9b60bf7ed62ea4e8b7e2b']],
            'yasal-faiz-hesaplama' => ['yasalfaiz', ['content' => '3c7999d457668cd746cf987ac3781aa0bb275640e03fb6f722947a1f1ffb9aa5']],
            'yemek-ve-yol-istisnasi-hesaplama' => ['yemekyol', ['content' => 'ff68c31d09b56629c7387dd34eab9a5b165d1a4614f39799758a57bbf9a0d0c9']],
            'yeniden-degerleme-hesaplama' => ['yenidendegerleme', ['content' => 'fb35797d5f890f7a4969f2cc3a252faad63e91d120d641cc315926b7860785f7']],
            'ymm-tasdik-ucreti-hesaplama' => ['ymmtasdik', ['content' => '7c2e74552882e2f677ccac1f0271579827d0e72586b3c39265b7c9e92244b359']],
        ];

        foreach ($araclar as $slug => [$modul, $alanlar]) {
            $f = ROOT_PATH . '/app/tools/' . $modul . '/meta.php';
            $row = $db->fetch('SELECT * FROM tools WHERE slug = ?', [$slug]);
            if (!$row || !is_file($f)) {
                continue;
            }
            $kod = CodeSync::codeValues(((array) require $f) + ['module' => $modul]);
            $degisen = [];
            $eslenecek = [];
            foreach ($alanlar as $alan => $eski) {
                $yeni = (string) ($kod[$alan] ?? '');
                $mevcut = (string) ($row[$alan] ?? '');
                if ($yeni === '' || $norm($mevcut) === $norm($yeni)) {
                    continue;
                }
                if ($alan === 'intro' && trim($mevcut) === '' && ($eski !== $bos || !$girisEslenmis)) {
                    // Boş giriş metni kısa açıklamayı gösterir. Yalnız hiç giriş metni olmayan araçlar ve yalnız başka araçlarda giriş metni
                    // bulunan kurulumda doldurulur; yeni kurulumda (database.sql) tüm giriş metinleri boştur, "Kod ile eşitle" doldurur.
                    continue;
                }
                $eslenen = $db->value('SELECT hash FROM code_sync WHERE tool_slug = ? AND field = ?', [$slug, $alan]);
                if ($sha($mevcut) === $eski || (is_string($eslenen) && $eslenen === $sha($mevcut))) {
                    $degisen[$alan] = $yeni;
                    $eslenecek[$alan] = $yeni;
                    continue;
                }
                if ($alan === 'content') {
                    $bagli = ResmiKaynaklar::bagla($mevcut);
                    if ($bagli !== $mevcut) {
                        $degisen['content'] = $bagli;
                    }
                }
                if ($alan === 'intro' || in_array($modul, $kunye, true)) {
                    $notlar[] = "{$slug} {$alan} alanı panelden değiştirilmiş; " . ($alan === 'intro' ? 'giriş metni' : 'Resmî Gazete künyesi')
                        . ' eklenmedi, önerilen metin aracın meta.php dosyasında (Kod ile eşitle ile karşılaştırın)';
                }
            }
            if (!$degisen) {
                continue;
            }
            $guncel = $degisen + ['updated_at' => $now];
            if (isset($eslenecek['content']) && in_array($modul, $kunye, true)) {
                $guncel['content_updated_at'] = $now;
            }
            $db->update('tools', $guncel, 'id = :id', ['id' => $row['id']]);
            foreach ($eslenecek as $alan => $deger) {
                $db->delete('code_sync', 'tool_slug = ? AND field = ?', [$slug, $alan]);
                $db->insert('code_sync', ['tool_slug' => $slug, 'field' => $alan, 'hash' => $sha($deger), 'synced_at' => $now]);
            }
        }

        foreach ($notlar as $not) {
            $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => mb_substr('0121: ' . $not, 0, 500), 'ip' => '', 'created_at' => $now]);
            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, "0121 not: {$not}\n");
            }
        }
        Cache::clear();
    },
];
