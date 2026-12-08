<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * Araç kısa açıklamaları, araç giriş metinleri ve kategori sayfalarının açılış paragrafı kaynak dosyalardaki yeni metne taşınır.
 * Kısa açıklamaların çoğu aynı "…hesaplayın." kalıbıyla bitiyor, giriş metinleri "şunu girin; şunu görün" formülünü tekrarlıyor,
 * sekiz kategori sayfası da aynı "… araçları hakkında / Bu bölümdeki araçlar" açılışıyla başlıyordu; kart listelerinde ve arama
 * sonuçlarında metinler birbirinden ayırt edilemiyordu. Yeni metinler konuya özgüdür; tutar, oran ve mevzuat atıfları aynıdır.
 *
 * Her alan yalnız bir önceki varsayılanı taşıyorsa değişir (önceki değerler sha256 özetiyle tanınır); panelden değiştirilmiş değere
 * dokunulmaz, audit_log'a not düşülür. Boş giriş metni doldurulmaz (yeni kurulumda da boştur). İdempotent.
 * content_updated_at değişmez: hesap ve mevzuat içeriği aynı kaldı, yalnız tanıtım cümleleri değişti; sayfaların hepsinin aynı gün
 * güncellenmiş görünmesi okuru yanıltır.
 * Yeni değerin kaynağı: kısa açıklama ve giriş metni için aracın meta.php'si; meta.php'de kısa açıklaması olmayan araçlarınki aşağıda.
 * Kategori açılışı için yalnız ilk başlık ve ilk paragraf yerinde değişir; içeriğin geri kalanındaki panel düzenlemeleri korunur.
 */
return [
    'description' => 'Araç kısa açıklamaları, giriş metinleri ve kategori açılış paragrafları konuya özgü metinle',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $notlar = [];
        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        $sha = static fn (?string $s): string => hash('sha256', $norm($s));
        $metaOku = static function (string $modul): array {
            $f = ROOT_PATH . '/app/tools/' . $modul . '/meta.php';
            return is_file($f) ? (array) require $f : [];
        };

        // slug => [modül, önceki değerlerin özeti, yeni değer (null: meta.php'den)]
        $kisa = [
            'kdv-hesaplama' => ['kdv', ['6090434ef0e21659af28fb9c4aed6dd1850664405edbd07c68d9cc026b63a30e'], 'KDV dahil tutardan matrahı ayırır, KDV hariç tutara %1, %10 ya da %20 KDV ekler.'],
            'mtv-hesaplama' => ['mtv', ['817513c0d8218d7c0358ebb6872db696ef23247034edc6b162c0906c7d7d1726'], 'Taşıtın türü, motor hacmi, yaşı ve değerine göre motorlu taşıtlar vergisi (MTV): yıllık tutar ve taksit başına ödeme.'],
            'stopaj-hesaplama' => ['stopaj', ['c6f7043adbb329939e90a343a3b73e11efb3173c9745944799bbfd991525c1ac'], null],
            'iki-bilinmeyenli-kdv-matrah-hesaplama' => ['kdvmatrah', ['9695308c41be00c1ee2e86b4b93356639f4c9817789cfd99ec794e228e7f536f'], 'Z raporu ya da mali hafıza raporunda yalnız toplamı ve KDV\'si bilinen satışlarda iki (veya üç) farklı KDV oranının matrahı ayrı ayrı bulunur.'],
            'kdv-beyannamesi-hesaplama' => ['kdvbeyan', ['655c120d8b250c1765aa6d682c998f5e98642ce672135f7c1829bb4cd7b78afc'], null],
            'toplu-kdv-hesaplama' => ['toplukdv', ['5d926ba5ebf21fc616ae4a049a72378f96bc1361f4cea172e8a0e35f34e615b4'], null],
            'kdv2-sorumlu-sifatiyla-hesaplama' => ['kdv2', ['10c97b462a0bd03dc1aa315fb5d7cd567418b1d25d4cc12e47bca59b0793cd77'], null],
            'kdv-tevkifat-hesaplama' => ['kdvtevkifat', ['d4755ff43542f6e8086e616eb1edb41a1ef31ff805872bedebf53c861a53827b'], 'Tevkifatlı faturada iş türüne göre alıcının tevkif edeceği KDV, satıcıya ödenecek tutar ve fatura toplamı.'],
            'kira-stopaji-hesaplama' => ['kirastopaji', ['fcd1a4f151b6efa70ee4ea8407f881827e78dcf0445b1bc1f4d4d5ce3b024d28'], 'İşyeri kirasında brüt kiradan %20 stopajı ayırır, kiracının ödeyeceği neti bulur; netten brüte de çevirir.'],
            'kira-geliri-vergisi-hesaplama' => ['kirageliri', ['eeea59d47788024e85dac101e70e2351f9efe89df761834320dcec4b1c893fb5'], 'Konut ve işyeri kira gelirinde istisna ve gider düşüldükten sonra çıkan gelir vergisi.'],
            'gecici-vergi-hesaplama' => ['gecicivergi', ['81306c7c6e1baa6a77a6ebc8664803eb78a50a01d74e66cbe4f64b6bc74f48d2'], null],
            'emlak-vergisi-hesaplama' => ['emlak', ['d96461073c99679c0e0bcb5e426459ba9bb492cad79dd73843a92f93b54a6210'], 'Konut, işyeri, arsa ve arazinin yıllık emlak vergisi; büyükşehir oranı, hisse, 2026 artış sınırı ve tek konut muafiyeti dahil.'],
            'degerli-konut-vergisi-hesaplama' => ['degerlikonut', ['88b070aa876863f591b3d56a827b72bc0d3c58576e139eb741c8f84f707881e3'], 'Konutunuz emlak vergi değerine göre değerli konut vergisine giriyor mu, giriyorsa dilim dilim ne kadar?'],
            'deger-artis-kazanci-hesaplama' => ['degerartis', ['03413050886ba552939305a2b24efad74ed32ba9c7151c89d827c284e9ba09c7'], 'Gayrimenkulü beş yıl dolmadan satanlar için Yİ-ÜFE endekslemeli değer artış kazancı ve vergisi.'],
            'harc-hesaplama' => ['harc', ['0dd5b98041a49b2ae8e1e8a900fcebb3fe58dfd2d3edcce16cd24d497627a91a'], null],
            'veraset-ve-intikal-vergisi-hesaplama' => ['veraset', ['cb8582a87e8d2dc7e3846938265ba48c677ab8d12c5a109d68fef02e5b37f627'], 'Miras ve bağışta istisnaları düşer, kalan tutara veraset ve intikal vergisi tarifesini uygular.'],
            'otv-hesaplama' => ['otv', ['33ac197480b35829e1b5163f683f3194667b005c0e8d39f732ae2f0478b40c76'], 'Vergisiz fiyatı belli bir binek otomobilin ÖTV\'si, KDV\'si ve anahtar teslim fiyatı.'],
            'defter-tutma-usulu-tespiti' => ['defterusulu', ['1f389f6d094c1ce8a02d93224b93a7a7317d728ebb24f03b762debf0b354bd8e'], null],
            'gumruk-vergisi-hesaplama' => ['gumruk', ['1774b81c7a35b2de2a2ff406c9383ea01eb9f4c547385f49c79b78dfa770311f'], null],
            'esnaf-muafiyeti-kontrol' => ['esnafmuaf', ['fd7b09f0d1750cb37e02cfaca9b3871408256cc59b739e2b71309dd6d378e478'], 'Faaliyetinize ve hasılatınıza göre esnaf muaflığından mı, basit usulden mi yararlanırsınız, yoksa gerçek usule mi girersiniz?'],
            'kambiyo-vergisi-hesaplama' => ['kambiyo', ['982259dc378b09573ab658b3740b38cdef20f0797e9c8183d00fc9bbb3654b84'], null],
            'konaklama-vergisi-hesaplama' => ['konaklama', ['7ec6a001cc95ae61affe648851086638349a7df9916db99f4163a56c9caac2eb'], null],
            'e-tebligat-sure-hesaplama' => ['etebligat', ['323fb2a85aeea897b8393dac780d58ecd384bac2e5447d07b1f5094226081be5'], null],
            'sahis-limited-karsilastirma' => ['sahislimited', ['bcba62a673ff959728bda1ec1c138af2b58a711435124327fb65dea86796b818'], null],
            'kar-dagitimi-hesaplama' => ['kardagitimi', ['fc764aa23ed7aafad3d83de88ac7d6dc44dbf6ae817177c3889ff431472098a2'], null],
            'binek-oto-gider-kisitlamasi-hesaplama' => ['binekoto', ['e8f69a9a44f6ba01896617d0d96370044d56150c70f192dcdf47bc577595da4c'], null],
            'engellilik-indirimi-hesaplama' => ['engelli', ['185e637f9b7e9a3bae7c38623daa51e50f77e4efd6baa25e3bbe8293e8fc2d4d'], null],
            'ucret-geliri-beyan-kontrolu' => ['ucretbeyan', ['5cb18299ee7b28f74272ec18a092843c913a1ff63cea198e3046b59084b414ab'], null],
            'maas-hesaplama' => ['maas', ['8b1a306b19842276ee87c0a6167aa4d3126040d1d3d534e05806df8de764df32'], 'Brüt ücretten SGK, işsizlik sigortası, gelir ve damga vergisi kesintileri düşülmüş net maaş, ay ay.'],
            'isten-cikis-hesaplama' => ['istencikis', ['1d9f9934245123bf1504c3b484d55f08f0dfc03c13acad5de99688fed4d8c431'], null],
            'issizlik-maasi-hesaplama' => ['issizlik', ['0ce6ad30045ef451c0c89591c4f8959909b74e1938c5f3cdaf35b39e3e6d4a51'], null],
            'emekli-maasi-hesaplama' => ['emeklimaasi', ['b6e159126cfd4d1148096a273c87430cb2392a6bd61fb201a13fdae15fa7b54a'], 'Prim gününe ve kazançlara göre emekli olunca bağlanacak aylık maaş tutarı.'],
            'netten-brute-maas-hesaplama' => ['nettenbrute', ['5c2e1e47cb73e5ab0bf445cf0514a40a42201cd4e8dbd41b852dd8b4199cd88c'], 'İş görüşmesinde net ücret konuşulduysa bordroya yazılacak brüt karşılık ve işveren maliyeti.'],
            'yillik-izin-hesaplama' => ['yillikizin', ['db970de3fd387ded13c9fefbba014792062b96f674b29ead6605afd59d2fd14b'], 'Kaç gün yıllık izin hakkınız var, izin bitince hangi gün işe dönülür, kullanılmayan iznin ücreti ne kadar?'],
            'emeklilik-hesaplama' => ['emeklilik', ['b406f47aae154f0f2d8e7ea85438f0d1da4bd70b8805e8ec434a524e9054a39e'], 'İşe giriş tarihinize ve prim gününüze göre ne zaman emekli olursunuz, kaç gün priminiz eksik?'],
            'sgk-tesvik-hesaplama' => ['sgktesvik', ['46c37123ad565ef6d1237eb265720745f3527dca83f131352ff4f2f5a3016250'], 'İşveren SGK prim teşviklerinin (5 puan, 6111 vb.) aylık tutarı.'],
            'saatlik-ucret-hesaplama' => ['saatlikucret', ['f6263ace7b843279b1e5ffd5cdcd46b2ea98d113dc517505d370fa3f8825d084'], null],
            'dogum-izni-hesaplama' => ['dogumizni', ['e48936e51b0cac94883e27e17d89aa7b22ca4a580e6c0f2646de5a6af4290a42'], null],
            'memur-maasi-hesaplama' => ['memurmaasi', ['a0f27bc41d1b56274633cd5703dd65c74657f869d8e53d6860670fd9744a6530'], null],
            'emekli-ikramiyesi-hesaplama' => ['emekliikramiye', ['5d0ef8a6a9480ad35dc056e62fef3f8082879d72f7e2e75393b10682e9115f11'], null],
            'yemek-ve-yol-istisnasi-hesaplama' => ['yemekyol', ['b6410540fe95d83adf1c97d3f95aacc095d06e495b3022a971eee23853e11f22'], 'Yemek kartı, nakit yemek ve yol yardımında 2026 gelir vergisi ve SGK istisnası, ücrete eklenecek tutar ve damga vergisi.'],
            'gss-primi-hesaplama' => ['gssprimi', ['a764adf92f52cdeb3e22e32d15c7dd2334a4f80f30b1ce376845b28740cb2672'], null],
            'mazeret-izni-hesaplama' => ['mazeretizni', ['c43eb139de3135424504f7b45c31152cbbde5d472f4407b62be53d68eb5b2de6'], null],
            'resmi-tatil-mesaisi-hesaplama' => ['tatilmesai', ['7a63a23259ff9721617d42e29e1d0946e53836eea244415749381a056fa85f0d'], 'Bayramda ya da resmî tatilde çalıştıysanız her gün için ödenecek ek ücretin brüt ve net tutarı.'],
            'rapor-parasi-hesaplama' => ['raporparasi', ['22eebf30a64a69c657436b7b08866e9029f583711da98613ace7cd00f83c4ee8'], 'Hastalık, iş kazası ya da analık raporunda SGK\'nın ödeyeceği rapor parası (geçici iş göremezlik ödeneği) tutarı.'],
            'isveren-maliyeti-hesaplama' => ['isverenmaliyeti', ['26c1b1bed71dfdc19a9e7467ecf26607cf9474aadbb2dd18ad7902b5c790f200'], 'Brüt ya da net ücretten SGK ve işsizlik işveren payları, Hazine teşviki ve bir çalışanın toplam işveren maliyeti.'],
            'kisa-calisma-odenegi-hesaplama' => ['kisacalisma', ['137a1dc46e54a227b56199c23f1d656c8cf4b69633b8d4d64163b0c1995b6d03'], 'Kısa çalışma döneminde işçiye ödenecek ödeneği günlük brüt kazanç ve tavan sınırıyla bulur.'],
            'huzur-hakki-hesaplama' => ['huzurhakki', ['fd6e3abd8378aa4c3cea5c86c9b438daa8510a5b82730b4cc734bbba9e97e796'], 'Yönetim kurulu üyesine ödenen huzur hakkından kesilen vergiler, SGK primi ve kalan net tutar.'],
            'memur-maas-zammi-hesaplama' => ['memurzam', ['96ac6c0c84f6770a6cf5abd25c37e3cccb1c87311d85e9e2025086ae5198ead2'], 'Toplu sözleşme zammı ve enflasyon farkından sonra memur maaşının yeni dönemdeki tutarı.'],
            'bes-devlet-katkisi-hesaplama' => ['besdevlet', ['532c08dade01efb7825328f6461585443f5b06fcd44e1625756c03f402487852'], null],
            'sgk-borcu-taksitlendirme-hesaplama' => ['sgktecil', ['8ee63bddb4fd4a6bc64a6945b8b8f26a9cd0cafad42e8cd551f71ae11661a981'], 'SGK ve Bağ-Kur prim borcunda 72 aya kadar tecil ve taksit planı, tecil faizi ve teminat tutarı.'],
            'yasal-faiz-hesaplama' => ['yasalfaiz', ['259106ec4d532f65f08b9e867b736442b121827297a30627aca72c0c2249d0ad'], null],
            'yapilandirma-hesaplama' => ['yapilandirma', ['b4cf70cff0793f5db2bf4318691ceb75ca659494ed24793484d7c52e1c49ee3b'], null],
            'mevduat-faizi-hesaplama' => ['mevduat', ['b0b4c1ae49fbe1a8a1ad0c707e99a09769e97525adfb004fffa92c4b06c4d361'], null],
            'kredi-erken-kapama-hesaplama' => ['erkenkapama', ['1e41ccf09022eeb05b0ce3bdf4ce690cdbfcf6244477165e3329582c1bcd9bab'], 'Tüketici ya da konut kredisinde erken kapama tutarı ve faizden yapılacak indirim.'],
            'menkul-kiymet-getiri-hesaplama' => ['menkulkiymet', ['538f5ce41df7350117cde4f59d363f9c116a04e0e14ff61ef3aee4ba5838607b'], null],
            'leasing-kredi-karsilastirma' => ['leasing', ['f7dcedf2c81c57bac0e861f62aa08608014c86586c22b35453141eab28a9f745'], null],
            'faiz-hesaplama' => ['faiz', ['b19dc3034aafdb1193000c55586ad0d82f0fdcd0afda42fe0f7842069855f180'], null],
            'adat-hesaplama' => ['adat', ['10906ab8c910ba21f2ce3b85001a82b384de030476437e513ff3bec9f4f403bb'], null],
            'dava-harci-hesaplama' => ['davaharci', ['11c3e5baf714d1c72262506aa4ba83ada21244c6a2db286a681cf06b92115054'], null],
            'icra-masrafi-hesaplama' => ['icramasrafi', ['24237b4256fbb27ce7d8bcd48f080edbc9895f50e41ff3bb701b03e37f6db2dc'], null],
            'enflasyon-duzeltmesi-katsayisi' => ['enflasyonkatsayi', ['1c562aa4aadb814ff02710393910b93884c178a3d84a3ff8a1301eab417f4b72'], 'Parasal olmayan kıymetlerin enflasyon düzeltme katsayısını Yİ-ÜFE endekslerinden bulur, düzeltilmiş tutarı verir.'],
            'gecmis-yil-zarari-mahsubu' => ['gyzarar', ['09598cd52ef474f199bd7c1f39207d7cc8a624a38e906cc7ef0f40cfd950b180'], 'Beş yıllık süre içindeki geçmiş yıl zararlarını kâra mahsup eder, kalan devreden zararı yıl yıl gösterir.'],
            'finansal-oran-analizi' => ['finansaloran', ['6bb078331ebf0f2fae92ee697400c971f69a91111e63f5c4df6f9030a1abeada'], null],
            'reeskont-hesaplama' => ['reeskont', ['747535a12de3baddce7e6bea941186993b1378be164b0f1e82a6a7734afaf1e2'], null],
            'kur-farki-hesaplama' => ['kurfarki', ['ec0a65cbb2144dc49083b7882d287e3f793ef68541143920b8ec6f0ff97e1102'], null],
            'pesin-gider-dagitimi-hesaplama' => ['pesingider', ['d0468d0c127d038eac5b450d67499d3b3fcf54dbb34f5d6ebc9bedf86fc3e0aa'], null],
            'stok-maliyeti-hesaplama' => ['stokmaliyet', ['d6800c71ed4e75838ea5ec26b7097a7b698792ec8f3e56d8e6cf9649b91d0fd2'], null],
            'is-gunu-hesaplama' => ['isgunu', ['2c0dd41dc1915ecf638c84db81893e66d65d4769ae400bfacd5506e25185c35a'], 'İki tarih arasında hafta sonları ve resmî tatiller düşülünce kaç iş günü kalır?'],
            'ortalama-vade-hesaplama' => ['ortalamavade', ['96dd1f0af9041aa2a571cf0868e5810910f02518ef7f689ff5580ea642c576f7'], 'Farklı tarih ve tutardaki çek ve senetlerin ortalama vade tarihini tutarla ağırlıklandırarak bulur.'],
            'noter-ucreti-hesaplama' => ['noter', ['30a65845606cd399956c9899a580be43d63b29f134e31695c77b534b1ddb41c8'], null],
            'pazaryeri-kar-hesaplama' => ['pazaryeri', ['13c63ed7401a823e3b639ceac3f196558a2cb2c2dcf23684f4fc72a5e2fc2783'], null],
            'emlakci-komisyonu-hesaplama' => ['emlakci', ['367b1039b3bf4b0fa77ebbcf4f381649972586b6f4b2703984748955ad924b1b'], null],
            'sirket-kurulus-masrafi-hesaplama' => ['sirketkurulus', ['2d998052d0fa4dd05b7d76142e26953f15cc6b9aef9649ae9af29db611167152'], null],
            'desi-hesaplama' => ['desi', ['86927db756bc60b379f92b9c3b5aa1627434065a98a00789fee2d353970de14a'], null],
            'ymm-tasdik-ucreti-hesaplama' => ['ymmtasdik', ['3f6da8472f6d059cf9bac3c8ddce30f1ec04516b073121e246ea697581e575e6'], null],
            'yuzde-hesaplama' => ['yuzde', ['8f6ab8a92ba4701ec142c96239cec51ef9b674fe00d912e2bebc608151ab7c8a'], null],
            'e-fatura-e-arsiv-zorunluluk-kontrolu' => ['efaturazorunluluk', ['d3ec622dc69554da741ff686a89c40159e42913f84df37f46088338594702ac2'], 'Hasılatınıza, defter türünüze ve faaliyetinize göre e-Fatura, e-Arşiv ya da e-SMM\'ye ne zaman geçmeniz gerekir?'],
            'gider-pusulasi-hesaplama' => ['giderpusulasi', ['53717f7dc9d9563f9cab4cd47424920ae44a979d5a995d6001be4b95e7d92533'], 'Esnaf muafından, mükellef olmayandan ya da çiftçiden alım yaptığınızda gider pusulasındaki GVK 94 stopajı, brütten nete ve netten brüte.'],
            'mustahsil-makbuzu-hesaplama' => ['mustahsil', ['218bbb0e0105852ad68c69885391611d9084b8693d2c4c149dacb11648f3bfb9'], 'Çiftçiden yapılan alımlarda müstahsil makbuzu stopajı, SGK kesintisi ve borsa tescil ücreti.'],
            'fatura-iptal-suresi' => ['faturaiptal', ['4b8c6f9493d512794ba40b5680b1a9a878c2a05152c5d413f5d25cd9e81bed28'], 'Hatalı fatura geldiğinde e-Arşiv iptali, e-Fatura itirazı ve TTK 21 itirazı için son gün, fatura tarihine göre.'],
            'vkn-dogrulama' => ['vkn', ['c433cbd5fbe8c6f61478c5d351f78c3ad6662ad65aaeb85f0147908f12ad123e'], '10 haneli vergi kimlik numarasının kontrol basamağı algoritmasına uyup uymadığını denetler.'],
            'tckn-dogrulama' => ['tckn', ['6f095455ef3de78da72a5a637e022a3d564ffd92c231bc27b9a7ee7808af9004'], '11 haneli TC kimlik numarasının 10. ve 11. hane kurallarını denetler; numara tarayıcıdan çıkmaz.'],
            'iban-dogrulama' => ['iban', ['9f02651a7f6f798cc433dd1053db01fe2e6b49ab1c64875810da5e9cca524ee5'], 'Ödeme göndermeden önce TR IBAN\'ın uzunluğu, kontrol basamakları ve banka kodundan banka.'],
        ];
        // slug => [modül, önceki değerlerin özeti]; yeni değer meta.php'den
        $giris = [
            'mtv-hesaplama' => ['mtv', ['d7d8545dadc8f4f4b38c683733a1a26fba973b9a078d932e53cdf84409c0f862']],
            'stopaj-hesaplama' => ['stopaj', ['83814084231eb6a5921646071a535d1d10b5c02b70cb487d200bb9d985b30f41']],
            'iki-bilinmeyenli-kdv-matrah-hesaplama' => ['kdvmatrah', ['2da49b3dafb16290f5b8959e1fbc5d95eead1b35999cef5683cd8f21db43d13a']],
            'kdv-beyannamesi-hesaplama' => ['kdvbeyan', ['b045405302896769db27406ddd6028297064d6a0af742835759f1c524ba49bb6']],
            'toplu-kdv-hesaplama' => ['toplukdv', ['91c09c8de8d2c5d5b06cc33fa6fead4c17d74eb7c06f2993d36907a15e642179']],
            'kdv2-sorumlu-sifatiyla-hesaplama' => ['kdv2', ['d7176ca088c3ba57dbf0ccd2ab1b7886b8a5e18aa2880697f5d1e7a3b8982f44']],
            'kdv-tevkifat-hesaplama' => ['kdvtevkifat', ['196ac135fd8867aceb580af5e2f187d539a5ef2d1276154d6b0e1183a7ce9fd0']],
            'tevkifat-kodu-bul' => ['tevkifatkodu', ['4de41c442c1b533c21838c7fce3565a785e0f8a329cc74242304437152772114', 'b186faad9943e56c3f4df75d4a58004aa3029cf79a39ccaad18254aa80499acc']],
            'asgari-kurumlar-vergisi-hesaplama' => ['asgarikv', ['0de09629fee94506a21fc9b7bde30b02bc3d619527e1729312b0867d4e8c02d0']],
            'gelir-vergisi-hesaplama' => ['gelirvergisi', ['d56dda4a7dccafcbef351fe121588b4d13264b602e51edf393f9174759dc4ad4']],
            'gelir-vergisi-dilimleri' => ['gvdilimleri', ['6272aa48fdd645720f94d18ac1b40b6a06db54e6f81568c1b59e16f000b8e42b']],
            'serbest-meslek-makbuzu-hesaplama' => ['smm', ['0953933b289ea7d730793a44fc1560fabc797a7c07dc3d66c20b99ebc004cc59']],
            'kira-stopaji-hesaplama' => ['kirastopaji', ['7b451d601f135c8e2ffed3b082e655997574d1ea1954ec42707cb5bbcf6341a1']],
            'kira-geliri-vergisi-hesaplama' => ['kirageliri', ['15daafac351e96386aa3715ae2b3d8ae19220d46d716b73138369ce20bc94d7f']],
            'kurumlar-vergisi-hesaplama' => ['kurumlarvergisi', ['540b2bbc76423aba782703566a2bd4e2bc5f50f8f1f2d8ae8b94e76bd2bcfb75']],
            'gecici-vergi-hesaplama' => ['gecicivergi', ['7c296aea10f47b8ca10275ee0090722b3b612399158eb8a670bbb073b2079fe5']],
            'damga-vergisi-hesaplama' => ['damga', ['5690303f953a6fa303300f222205fb30346d2b9a28553808a123bea4b6683bcd']],
            'emlak-vergisi-hesaplama' => ['emlak', ['289dea7bf823cd88c37e407fffb5ad5bcb19e0aad6d7eb51fa035466b274dd1b']],
            'degerli-konut-vergisi-hesaplama' => ['degerlikonut', ['8c96c54a882c6b7ee72f4e6de6d173641738cad8b1e7b972c9a30fa97d1db569']],
            'deger-artis-kazanci-hesaplama' => ['degerartis', ['908722025748a0ae60fcd1e26080d2b53a107ba1c57eeb5e741f982809815d36']],
            'tapu-harci-hesaplama' => ['tapuharci', ['abb7c1aee0a03ca4c205da7d4649fa5ca6b0eefb475e7ba4eb2c4831b474fcd1']],
            'harc-hesaplama' => ['harc', ['a6069ae8d23df8969d8caedafb3fdcfda28ebb68277628886ea3b7e03783c66e']],
            'veraset-ve-intikal-vergisi-hesaplama' => ['veraset', ['2a8c3e6b83cabe3e513e1a0b5dab0551bbe7d485cdf194c73857f9d032fb3ecf']],
            'vergi-cezasi-hesaplama' => ['vergicezasi', ['57e00a9528a42de263cf4c59e37adf81270ce696717a40185073cba600512ac9']],
            'otv-hesaplama' => ['otv', ['08ffdef8386fc3d48bc83625bffbb7959162f51838a7c1d61e3b96080b9633bb']],
            'defter-tutma-usulu-tespiti' => ['defterusulu', ['20e6671d563e2a2708e207073b2229c442a1d596d41c90856fa6625dec4046c6']],
            'gumruk-vergisi-hesaplama' => ['gumruk', ['fd81e33295f79f695de1c76cbe42540b198acdaae09ae5962f348c840e6edf93']],
            'esnaf-muafiyeti-kontrol' => ['esnafmuaf', ['8db8cd4b91e9a84c39b1e09a8f128a06b1e58d30335389470fbba50bb5c9ac68']],
            'kambiyo-vergisi-hesaplama' => ['kambiyo', ['5ab1a604e2fd6d687a726f0f56c41ac349fedd1712a7e8f9fbf3e18073848318']],
            'konaklama-vergisi-hesaplama' => ['konaklama', ['ee51fc32afe398aa5f7146361c0afb28b8882fd2ac90bb6bcc5227a476218704']],
            'e-tebligat-sure-hesaplama' => ['etebligat', ['a564c9e498aaab513c3f793699924416d625322d2ab89532036690779e426dcc']],
            'sahis-limited-karsilastirma' => ['sahislimited', ['fc9954a86099a4e6aa872d81ccad2acd3b5308f2ccb1016fd8c99f68b008b708']],
            'kar-dagitimi-hesaplama' => ['kardagitimi', ['44c842daa4370809045da89497207d426466cc91dac04e09e57c9bad8de1c425']],
            'binek-oto-gider-kisitlamasi-hesaplama' => ['binekoto', ['38e933c2fca75c9455fe9b82d82060e318c2e19aa742d5bfe375c48fe3904ea4']],
            'engellilik-indirimi-hesaplama' => ['engelli', ['94ad7d1b4fb417efd27d97d411b8898e7243a34a58dbee983f853070c87286a9']],
            'ucret-geliri-beyan-kontrolu' => ['ucretbeyan', ['8ad6ac3bd971ccf98e91ec9d93b8521abd099216f638eaa25f864243bfa65188']],
            'maas-hesaplama' => ['maas', ['cba46ae458a6ac6c7a782faa1d3d5cdbc2b9f106b61fb569dbb82843ff0ed5a2']],
            'kidem-tazminati-hesaplama' => ['kidem', ['fdf492d2c81540aff4a498a55055c286147d9909ec2c9dc31b904bd5d33498cb']],
            'isten-cikis-hesaplama' => ['istencikis', ['3c2b94946f98a55fed8ddd4090e50258698978c6d779fb652a29d7f03db23deb']],
            'ihbar-tazminati-hesaplama' => ['ihbar', ['eb59df975f26cdb05b8fc86cb898460e878d252d84116f8024994d2f3f491317']],
            'issizlik-maasi-hesaplama' => ['issizlik', ['397a7967def49986db67c9059916f1b59f64a67056a3edcd09732ae35a73816e']],
            'emekli-maasi-hesaplama' => ['emeklimaasi', ['091b9453cdec00844ea4e3925ac34af10d22bd75195918d706542ff9ee66ec30']],
            'netten-brute-maas-hesaplama' => ['nettenbrute', ['e436648c9213f061b2becb21db0af84e40e307fff1a91503910a834f48c23579']],
            'asgari-ucret-hesaplama' => ['asgariucret', ['a8d8df06a4be0700dfb724b646ae42e214436c558f481f0748b3e2197c160fef']],
            'yillik-izin-hesaplama' => ['yillikizin', ['423dce5d8da7b0d01a981fee8e77eb6465a7882e82e775eda07902e1235f8449']],
            'fazla-mesai-hesaplama' => ['fazlamesai', ['620b3d20266e9588e6b2097bc06b208b916c276f70e4fee1674631e499be22e9']],
            'borclanma-hesaplama' => ['borclanma', ['63ebbc617ec803c5047272e61cf9c9ada1e8a3aadf7a418a2ccd777892dee318']],
            'emeklilik-hesaplama' => ['emeklilik', ['2ae47f0ccfa831b96c82f7fac7cd226815392c7e9d31bff7343d51261922b072']],
            'sgk-tesvik-hesaplama' => ['sgktesvik', ['977ccacd6efff0421fe57a1a586b2ffaf93d141401d5b59f6da71f4489b477ed']],
            'saatlik-ucret-hesaplama' => ['saatlikucret', ['f3204f6a6a556b5bb837a8a5cd719b124ab9f549aecb2f5855a2fa3da70befd8']],
            'dogum-izni-hesaplama' => ['dogumizni', ['86d091c7eaf21f4699f9b04c0239539f15698a5b3f70b7e25987c7b05e8a0ef1']],
            'memur-maasi-hesaplama' => ['memurmaasi', ['7e0b517b1f49fe971f06e6fb6463cc1480ad927e468b40d7db94dc518cc678ed']],
            'emekli-ikramiyesi-hesaplama' => ['emekliikramiye', ['da48f001ebf38fd8dc7a9988aa123016b1f17bc36173281da3d6984c8ed5c339']],
            'yemek-ve-yol-istisnasi-hesaplama' => ['yemekyol', ['92cc360309ea97caf1bd6f3e74c33c8cddaec79e2b3995960390808e7fb6e0c5']],
            'asgari-iscilik-hesaplama' => ['asgariiscilik', ['4ea7b1c0f1819539151bb0ad92ff40639423333ffb108dfce804ab38c7a42d12']],
            'gss-primi-hesaplama' => ['gssprimi', ['d308aa0a3f00e8715d476dce8a4eb561fbe14a7a91cddf305f7be4113f289bf5']],
            'mazeret-izni-hesaplama' => ['mazeretizni', ['374a0cc47cfd774fbc4a71aefb6c7a3153cd339f60b4e0a97cbe8a19bfe24797']],
            'resmi-tatil-mesaisi-hesaplama' => ['tatilmesai', ['59fe6a8146b67c23b1f6c7488880fb02d95d0d42cf6a6571449ff6d351464792']],
            'rapor-parasi-hesaplama' => ['raporparasi', ['245807abc67bd3c68303ff96e46c9fcfb8d3c3238c20de3fc3bae71ed6e62bc8']],
            'isveren-maliyeti-hesaplama' => ['isverenmaliyeti', ['82fb19b04e1aaa78dfaed7c37aba9dd0e5f20c3d49b86c23c6091330163f2186']],
            'harcirah-hesaplama' => ['harcirah', ['28567be7176c8894a510bacd1a90f44f7ebce2f34f2b1cd7edc62ab81e756670']],
            'kisa-calisma-odenegi-hesaplama' => ['kisacalisma', ['3235454d4d3da77baeed52e5f04a7db56db180a9e3b57038337acf8a2cf8cbcd']],
            'sgk-primi-hesaplama' => ['sgkprimi', ['639cc5ad5dc3bf8dc34fcea582c3b349b6a26a01f32dae6786589b66ace81601']],
            'huzur-hakki-hesaplama' => ['huzurhakki', ['bf406f11770cc845250fdb18a56fab9e37abafbaebaa44de29a8f47fd633c8bd']],
            'sgk-isten-cikis-kodlari' => ['sgkcikis', ['c7527097f364e35fa31998a92f76ff235d619fa96780569f1dd9da065a149aee']],
            'bag-kur-primi-hesaplama' => ['bagkurprimi', ['66a17e16f1b908317ed1456dbc91106e828328f32099083ce63c857de5725a9d']],
            'memur-maas-zammi-hesaplama' => ['memurzam', ['3f56ba764074f515a54d60bc00fe056a9235fa2b3497ebc4eb9313c80f1fbd26']],
            'emekli-zammi-hesaplama' => ['emeklizam', ['dcdb5e53acfa1b5803793ebd1fc19d1b94dff4bcf7c8ef33e794cefc31dbbc6d']],
            'bes-devlet-katkisi-hesaplama' => ['besdevlet', ['785b78e95d861dac3c925836e69829e3a2be3dbcfbb6f29fcc014397f66e41e7']],
            'gecikme-zammi-hesaplama' => ['gecikmezammi', ['eb0350c5cffb9dd44640f3b955dbb34e979a0f76fd46f6afa9f6cdd72afc95d7']],
            'yasal-faiz-hesaplama' => ['yasalfaiz', ['018f5dab64ed0bee124a8a79e7ba94a519666509e3802461c1c78e76b1144b76']],
            'yapilandirma-hesaplama' => ['yapilandirma', ['1ccc50ed4d85510fe561eda151c3622ba6ba038011bd08905daa229fdee94549']],
            'mevduat-faizi-hesaplama' => ['mevduat', ['0b52069ebbf92162f96d544f5e9f8f9150550520f80b6aacac88f88448add633']],
            'kredi-hesaplama' => ['kredi', ['2571f3ab4b9fdf070744d87fe170261d109f83f42178082ceddb66bd9b01347c']],
            'tecil-faizi-hesaplama' => ['vergitecil', ['40d74a744514b5b336ea76cc68e53e80a9c8057204b5538167d62bc27c9b9ef7']],
            'kredi-erken-kapama-hesaplama' => ['erkenkapama', ['66f079e0cc0f42657846d7f1b13993b9711e822380f26be2fab5c6f58ec07bb5']],
            'kredi-karti-gecikme-faizi-hesaplama' => ['kredikarti', ['27db48ff491276d9ec74df7a464b2aea2271196f585916db4b2a40dedf1ee034']],
            'menkul-kiymet-getiri-hesaplama' => ['menkulkiymet', ['603470ba6c01a26547919718bd0f7757c40ec2b8499952ab7c98a0b5b9b3c3a8']],
            'leasing-kredi-karsilastirma' => ['leasing', ['bd94551028aa7d97c797ba1e8adc98d470cd710f1050c0a02f73a1314603fb12']],
            'pismanlik-zammi-hesaplama' => ['pismanlik', ['1a5891d1af488e9bce8587290890c081ee1b9b71ba60606c3c92729953ba5b61']],
            'faiz-hesaplama' => ['faiz', ['86f2afa070d2d06e8a6e4a15a5900073465401fa5fdc3a4950aeae30ea833b86']],
            'adat-hesaplama' => ['adat', ['208f4b053c4015eed9b6a128b0e8fae195818605ea837369110719189c303367']],
            'dava-harci-hesaplama' => ['davaharci', ['d143bf5de139777a187653ef68a589b6685cefd733e5a7ac17b0d4d12d76acad']],
            'vekalet-ucreti-hesaplama' => ['vekalet', ['a0ed7153a52a53102c5acf65573e1d2fc5710fb60bff4f1820a0514c2a008611']],
            'icra-masrafi-hesaplama' => ['icramasrafi', ['1e1b3cc99b6d261b208a996e65022e7b461cd94f8758d968026806d0bbeb0bcb']],
            'amortisman-hesaplama' => ['amortisman', ['4c1af105b2b40d9e0ec59b0070fec662f588cd425b434f922aa15ef19507455c']],
            'doviz-degerleme-hesaplama' => ['dovizdegerleme', ['cacbfe981b2c57f22aac7d269d066d8f5bf23085fe0fff7bba213586bf3505b7']],
            'enflasyon-duzeltmesi-katsayisi' => ['enflasyonkatsayi', ['1a6938a418ccffc562ed301a176df0c815d5837ceebce8cda42d978affa98d6f']],
            'finansman-gider-kisitlamasi-hesaplama' => ['fgk', ['f5424e0571127ab0386dddc27ec15382ffd4e8d1527ffd78e79e6900e033571c']],
            'gecmis-yil-zarari-mahsubu' => ['gyzarar', ['286a91e9562561b1d91a96b79be9a5117fa9e88d592df4144f6e3cb43e4d35a0']],
            'kidem-tazminati-karsiligi-hesaplama' => ['kidemkarsilik', ['e886270ab885bdaf3b32e98e66d841c532adb993781a2cc6406e1fa4fdb93426']],
            'yeniden-degerleme-hesaplama' => ['yenidendegerleme', ['65e4a3875b925217b60c7faaf9b6b705cc675367aa8e3e2d754591045b8c8f3e']],
            'reeskont-hesaplama' => ['reeskont', ['00f44c2a98f6107bdc376b72c4d60b716fb3c46fcdc5cd9910ce50dc8a47eda3']],
            'kur-farki-hesaplama' => ['kurfarki', ['95cc3e0ba43520e80242cb23601a550f51fa956bb182c9e21c04e37f03a17147']],
            'pesin-gider-dagitimi-hesaplama' => ['pesingider', ['ab55b1a3e518bdcf1cf2e7879f693db5ceea53d8c9d4f9c00e1774f66d77af72']],
            'stok-maliyeti-hesaplama' => ['stokmaliyet', ['cde3baf9c955d7c1ead1e613ae4c87b7fc57ced13d3912908fbe37a11b5937be']],
            'kar-marji-hesaplama' => ['karmarji', ['eea3792bec23be42539d3da71e3ffc844598124bcaca37269ac1b005315601be']],
            'kira-artis-orani-hesaplama' => ['kiraartis', ['89cb472ec96f6b25c3c135c4aa4205de61e02732f0d7df88b3dfdb201a98bf55']],
            'doviz-cevirici' => ['dovizcevirici', ['ef8106c244c2f2de2bebbd3c26b573aa7e06b819c75c5690e712722d394635fc']],
            'is-gunu-hesaplama' => ['isgunu', ['1d082e4a3fe675626fad141c7ddcf6d49ba157b5d9e7d19f3a7095e13f3aac65']],
            'gun-hesaplama' => ['gunfarki', ['07697e10cf0aa63d6b3755962bc3f63be8800253ddb37bd8ce70cace0b2e7ba3']],
            'zam-hesaplama' => ['zam', ['ba50d6f7e97100151172059e8c42eef25a37961d200ff8977d77e2a333f7e9b8']],
            'ortalama-vade-hesaplama' => ['ortalamavade', ['920eed2ea245de7fd3ca779785fc85da1c3ca5da74fb3cabbae5bcafd2c28168']],
            'basabas-noktasi-hesaplama' => ['basabas', ['288326c1cfe077ae4836b7ceb47cc3f3d85491c87ee35b45708f3572009db6e4']],
            'noter-ucreti-hesaplama' => ['noter', ['21f3231f662c7c802a8e2b21f62a43d025b9b60071c351c9042f279fa37e5578']],
            'enflasyon-hesaplama' => ['enflasyon', ['c4b0b19a5d71d66180912a7c8293e18ae8616cbf0124543e4be883f76a7931ea']],
            'pazaryeri-kar-hesaplama' => ['pazaryeri', ['47fccf13377de8762850f4850c8dd3d4ae815dca3fec3c6f94438c1bf0153880']],
            'emlakci-komisyonu-hesaplama' => ['emlakci', ['1e02752d1b824e79f463aac1badcb48e047080d13813bf43541b957027317b02']],
            'sirket-kurulus-masrafi-hesaplama' => ['sirketkurulus', ['0e88955ee10c6b76eac48a4060aa98effd98f3d908515d75598db139465ef21a']],
            'sermaye-artirimi-hesaplama' => ['sermayeartirimi', ['b8ff1fb42ca9f5c9657a0e896b7a7b6c9f2e03923620968ee360b9c09c7af8cb']],
            'desi-hesaplama' => ['desi', ['d0a996da452461bd3ab77ad437da62c592004522c978f302c9bf1fe52b2abc37']],
            'ymm-tasdik-ucreti-hesaplama' => ['ymmtasdik', ['320a4d80d8285cf4885c20c484eb6473f753ad136311de33c303e2bc6511724c']],
            'iskonto-hesaplama' => ['iskonto', ['ac44f8fd2ac1f943c4b17256ae6d6a1f1aefac7897bd623583760df3d7b7a0cf']],
            'yuzde-hesaplama' => ['yuzde', ['331f276d7cfc7b89b62ff58071019a92bee839132a998c05689f028d2596e165']],
            'vade-farki-hesaplama' => ['vadefarki', ['eadb15943614a66ff56f8c9d6f6c1b56fc660c573c198c79719466c5d1a895d3']],
            'smmm-ucret-tarifesi-hesaplama' => ['smmmucret', ['2a66b23e510f5953b50ee4007a18788a2201e1cb67843d2c9584b68d69bbfdde']],
            'net-bugunku-deger-hesaplama' => ['nbd', ['f21f4231d1fbb79a47f842b9cd0fd17cc2d2fcac9da9577444013560702d091a']],
            'tutari-yaziya-cevirme' => ['yaziyla', ['99a21442c16d375649f28633de801bbbef1cf9b4009bec1f6931a1ef5ad04f62']],
            'e-fatura-e-arsiv-zorunluluk-kontrolu' => ['efaturazorunluluk', ['6ac1e5ec8901afe9d37f8060a423e14a25313aa79fa8cded34052d610be38187']],
            'gider-pusulasi-hesaplama' => ['giderpusulasi', ['894fd89bfb332a073bfba8fba9730aedfc11e49c35bee1000cc28b23d14c7192']],
            'mustahsil-makbuzu-hesaplama' => ['mustahsil', ['75dd52edc22755122d639d4cf7dcf2b348cfb3b163eb54bb80c910ba264642bc']],
            'proforma-fatura' => ['proforma', ['e3e883f077c7f6bef44201f4b7f68916b19972823c136335ce09c5d0ed84d920']],
            'fatura-iptal-suresi' => ['faturaiptal', ['fae02e13318876c6b1915c3ad17c76c5066d8a74bb63439f3a438b4863d257ec']],
            'vkn-dogrulama' => ['vkn', ['5292c980be2e0987511d1145dcbb44ab9ad62c9f012dc5ebc2288430b76e5831']],
            'tckn-dogrulama' => ['tckn', ['c1f81b875d7ba6d20cce2871e75ecd3326967d08c39d0358ff2962360d87a675']],
            'iban-dogrulama' => ['iban', ['c14e88c799b5cc7f20b2959d722c883cd5e199f95d04ff6fd26c4278f9daff51']],
            'vergi-dairesi-kodlari' => ['vergidairesi', ['e5503c941375dd87719e7cb7f048cd77bc7d93fb93d621b70df48f80d71e73b2']],
        ];

        $alanlar = [];
        foreach ($kisa as $slug => [$modul, $eski, $yeni]) {
            $alanlar[$slug]['short_desc'] = [$eski, $yeni ?? ($metaOku($modul)['short_desc'] ?? null)];
        }
        foreach ($giris as $slug => [$modul, $eski]) {
            $alanlar[$slug]['intro'] = [$eski, $metaOku($modul)['intro'] ?? null];
        }
        foreach ($alanlar as $slug => $set) {
            $row = $db->fetch('SELECT id, short_desc, intro FROM tools WHERE slug = ?', [$slug]);
            if (!$row) {
                continue;
            }
            $upd = [];
            foreach ($set as $alan => [$eski, $yeni]) {
                $cur = $row[$alan];
                if (!is_string($yeni) || $yeni === '' || $norm($cur) === $norm($yeni)) {
                    continue;
                }
                if ($alan === 'intro' && $norm($cur) === '') {
                    continue;
                }
                if (in_array($sha($cur), $eski, true)) {
                    $upd[$alan] = $yeni;
                } else {
                    $notlar[] = "{$slug} {$alan} panelden değiştirilmiş; önerilen metin aracın meta.php dosyasında (ya da dev/seed-data.php'de)";
                }
            }
            if ($upd) {
                $db->update('tools', $upd + ['updated_at' => $now], 'id = :id', ['id' => $row['id']]);
            }
        }

        // kategori slug => [önceki açılış (ilk başlık + ilk paragraf), yeni açılış]
        $acilis = [
            'vergi-hesaplamalari' => [
                '<h2>Vergi hesaplama araçları hakkında</h2>
<p>Bu bölümdeki araçlar katma değer vergisi, gelir ve kurumlar vergisi, stopaj, damga vergisi, gayrimenkul ve taşıt vergileri ile vergi cezaları gibi konularda tutarı adım adım hesaplar. Her araç seçilen dönemde yürürlükte olan oran ve tarifeyi kullanır; kullanılan değer, formül ve mevzuat dayanağı aracın sayfasında yazılıdır.</p>',
                '<h2>KDV, gelir vergisi, stopaj ve diğer vergiler</h2>
<p>Katma değer vergisi, gelir ve kurumlar vergisi, stopaj, damga vergisi, gayrimenkul ve taşıt vergileri ile vergi cezalarında tutar, işlemin yapıldığı dönemde yürürlükte olan oran ve tarifeyle bulunur; geçmiş bir dönem hesaplanırken o dönemin oranı seçilir. Kullanılan değer, formül ve mevzuat dayanağı her hesabın kendi sayfasında yazılıdır.</p>',
            ],
            'bordro-sgk-tazminat' => [
                '<h2>Bordro, SGK ve tazminat araçları hakkında</h2>
<p>Bu bölümdeki araçlar ücret bordrosu, sosyal güvenlik primleri, işten ayrılışta ödenen tazminatlar, emeklilik ve çeşitli ödenekler için hesap yapar. Asgari ücret, prime esas kazanç sınırları ve kıdem tazminatı tavanı gibi değerler seçilen dönemdeki resmî tutarlardan alınır ve aracın sayfasında gösterilir.</p>',
                '<h2>Ücret, prim, tazminat ve emeklilik</h2>
<p>Bordrodaki net ücretten işten ayrılışta ödenen tazminata kadar bu hesapların çoğu birkaç resmî tutara dayanır: asgari ücret, prime esas kazanç sınırları ve kıdem tazminatı tavanı. Bu tutarlar seçilen dönemin resmî değerlerinden alınır ve her hesabın sayfasında gösterilir; sosyal güvenlik primleri, emeklilik ve çeşitli ödenekler de aynı dönem değerleriyle hesaplanır.</p>',
            ],
            'faiz-ve-gecikme' => [
                '<h2>Faiz ve gecikme araçları hakkında</h2>
<p>Bu bölümdeki araçlar vergi ve SGK borçlarında gecikme zammı, tecil faizi ve yapılandırma tutarlarını, alacaklarda yasal ve ticari faizi, kredi ve mevduat hesaplarını gösterir. Dönem içinde değişen oranlar her dönem için ayrı ayrı uygulanır ve hesap dökümünde gösterilir.</p>',
                '<h2>Gecikme zammı, tecil, yasal faiz, kredi ve mevduat</h2>
<p>Vadesinde ödenmeyen vergi ve SGK borcuna gecikme zammı, taksitlendirilen borca tecil faizi işler; alacaklarda ise yasal ya da ticari faiz uygulanır. Oran dönem içinde değiştiyse her dönem kendi oranıyla ayrı hesaplanır ve dökümde ayrı satırda görünür; yapılandırma tutarları, kredi ve mevduat hesapları da bu bölümdedir.</p>',
            ],
            'donem-sonu-ve-degerleme' => [
                '<h2>Dönem sonu ve değerleme araçları hakkında</h2>
<p>Bu bölümdeki araçlar bilanço günü yapılan değerleme ve dağıtım işlemlerini hesaplar: amortisman, yeniden değerleme, reeskont, yabancı paraların değerlemesi, stok maliyeti, peşin giderlerin dağıtımı ve kıdem tazminatı karşılığı. Her araç Vergi Usul Kanunu\'ndaki değerleme ölçüsünü ve önerilen muhasebe kaydını birlikte gösterir.</p>',
                '<h2>Bilanço günü değerleme ve dağıtım işlemleri</h2>
<p>Amortisman, yeniden değerleme, reeskont, yabancı paraların değerlemesi, stok maliyeti, peşin giderlerin dağıtımı ve kıdem tazminatı karşılığı bilanço günü yapılan işlemlerdir; tutarı Vergi Usul Kanunu\'ndaki değerleme ölçüsü belirler. Her hesap bu ölçüyü önerilen muhasebe kaydıyla birlikte gösterir.</p>',
            ],
            'ticari-hesaplamalar' => [
                '<h2>Ticari hesaplama araçları hakkında</h2>
<p>Bu bölümdeki araçlar günlük ticari işlerde sık yapılan hesapları kolaylaştırır: yüzde, zam ve iskonto, kâr marjı, kira artışı, tarih ve vade hesapları, yatırım değerlendirmesi ve hizmet ücretleri. Her araçta formül ve sayısal örnek birlikte verilir.</p>',
                '<h2>Zam, iskonto, kâr marjı, kira artışı ve vade</h2>
<p>Tezgâhta ve cari hesapta her gün dönen hesaplar: yüzde, zam ve iskonto, kâr marjı, kira artışı, tarih ve vade hesapları, yatırım değerlendirmesi ve hizmet ücretleri. Her birinde formül ve sayısal örnek birlikte verilir.</p>',
            ],
            'fatura-ve-belge' => [
                '<h2>Fatura ve belge araçları hakkında</h2>
<p>Bu bölümdeki araçlar fatura ve benzeri belgelerin düzenlenmesine yardımcı olur: GİB e-Arşiv Portal üzerinden fatura düzenleme yardımcısı, e-Fatura ve e-Arşiv\'e geçiş zorunluluğunun kontrolü, proforma fatura, tutarın yazıyla yazılması, gider pusulası ve müstahsil makbuzu hesapları ile itiraz ve iptal süreleri.</p>',
                '<h2>Fatura düzenleme, belge türleri ve itiraz süreleri</h2>
<p>GİB e-Arşiv Portal üzerinden fatura düzenleme yardımcısı, e-Fatura ve e-Arşiv\'e geçiş zorunluluğunun kontrolü, proforma fatura ve tutarın yazıyla yazılması belge düzenlerken; gider pusulası ve müstahsil makbuzu hesapları esnaf muafından, çiftçiden ya da mükellef olmayandan alımda; itiraz ve iptal süreleri ise hatalı bir fatura geldiğinde kullanılır.</p>',
            ],
            'dogrulama-araclari' => [
                '<h2>Doğrulama araçları hakkında</h2>
<p>Bu bölümdeki araçlar vergi kimlik numarası, TC kimlik numarası ve TR IBAN\'ın kontrol basamaklarını algoritmayla denetler; ödeme ve fatura öncesinde yazım hatalarını bulmaya yardımcı olur. Kontrol yalnızca numaranın biçimsel olarak geçerli olup olmadığını gösterir, kişi ya da firma kaydı sorgulanmaz.</p>',
                '<h2>VKN, TC kimlik numarası ve IBAN kontrolü</h2>
<p>Vergi kimlik numarası ile TC kimlik numarasının son haneleri, TR IBAN\'da ise ülke kodundan sonraki iki hane kontrol basamağıdır ve algoritmayla denetlenir; yanlış yazılmış bir hane çoğu zaman ödeme ya da fatura öncesinde bu basamaklarla yakalanır. Kontrol yalnızca numaranın biçimsel olarak geçerli olup olmadığını gösterir, kişi ya da firma kaydı sorgulanmaz.</p>',
            ],
            'harc-ve-yargi-giderleri' => [
                '<h2>Harç ve yargı gideri araçları hakkında</h2>
<p>Bu bölümdeki araçlar dava açarken, dava sürerken ve icra takibinde ödenen başlıca giderleri hesaplar: 492 sayılı Harçlar Kanunu\'na bağlı (1) sayılı tarifedeki yargı ve icra harçları, Avukatlık Asgari Ücret Tarifesi\'ne göre vekalet ücreti ve takip açılışında yatırılan masraflar. Harç tutarları yılbaşında, vekalet ücreti tarifesi ise Resmî Gazete\'de yayımlandığı gün değişir; her araç kullandığı tarifeyi ve dayanağını kendi sayfasında gösterir.</p>',
                '<h2>Dava harcı, icra masrafı ve vekalet ücreti</h2>
<p>Dava açarken, dava sürerken ve icra takibinde ödenen başlıca giderler üç kaynaktan gelir: 492 sayılı Harçlar Kanunu\'na bağlı (1) sayılı tarifedeki yargı ve icra harçları, Avukatlık Asgari Ücret Tarifesi\'ne göre vekalet ücreti ve takip açılışında yatırılan masraflar. Harç tutarları yılbaşında, vekalet ücreti tarifesi ise Resmî Gazete\'de yayımlandığı gün değişir; her hesap kullandığı tarifeyi ve dayanağını kendi sayfasında gösterir.</p>',
            ],
        ];
        $katIcerik = require dirname(__DIR__) . '/content/kategori-icerikleri.php';
        foreach ($acilis as $slug => [$eski, $yeni]) {
            $row = $db->fetch('SELECT id, content FROM tool_categories WHERE slug = ?', [$slug]);
            if (!$row) {
                continue;
            }
            $metin = str_replace("\r\n", "\n", (string) $row['content']);
            if (str_contains($metin, $yeni)) {
                continue;
            }
            if (trim($metin) === '' && isset($katIcerik[$slug])) {
                $yeniMetin = $katIcerik[$slug];
            } elseif (substr_count($metin, $eski) === 1) {
                $yeniMetin = str_replace($eski, $yeni, $metin);
            } else {
                $notlar[] = "/kategori/{$slug} içeriği panelden değiştirilmiş; açılış başlığı ve paragrafını database/content/kategori-icerikleri.php'deki metinle elle eşitleyin";
                continue;
            }
            $db->update('tool_categories', ['content' => $yeniMetin, 'updated_at' => $now], 'id = :id', ['id' => $row['id']]);
        }

        foreach ($notlar as $not) {
            $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => mb_substr('0101: ' . $not, 0, 500), 'ip' => '', 'created_at' => $now]);
            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, "0101 not: {$not}\n");
            }
        }
        Cache::clear();
    },
];
