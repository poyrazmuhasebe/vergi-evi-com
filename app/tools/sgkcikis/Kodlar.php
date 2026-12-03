<?php
declare(strict_types=1);

namespace App\Tools\Sgkcikis;

use App\Core\TextMatch;

/**
 * SGK işten ayrılış (çıkış) kodları rehberi.
 *
 * Kod listesi: SGK 2013/11 sayılı Genelge ekindeki "İşten Ayrılış Nedenleri" tablosu; 2021/9 sayılı Genelge (01.04.2021)
 * ile 29 kodu çıkarılmış, 42–50 kodları (4857 s.K. md. 25/II-a…ı) eklenmiştir. 06 ve 07 numaraları tabloda yoktur.
 * Hak etkileri, kodun karşılık geldiği fesih nedenine kanunun bağladığı GENEL sonuçtur:
 *   kıdem   — 1475 s.K. md. 14/1 (en az 1 yıl kıdem; bentler: 1 işveren feshi (25/II hariç), 2 işçi haklı feshi, 3 askerlik,
 *              4 yaşlılık/malullük aylığı veya toptan ödeme, 5 yaş dışı emeklilik şartları; son cümle: kadının evlenmesi, ölüm)
 *   ihbar   — 4857 s.K. md. 17 (belirsiz süreli sözleşmenin bildirim süresine uyulmadan feshi; haklı fesihte yok)
 *   işsizlik — 4447 s.K. md. 51 (sayılan fesih halleri + 600 gün prim, son 120 gün kesintisiz, 30 gün içinde başvuru)
 * Etkinin kanundan doğrudan çıkmadığı ya da somut olaya göre değiştiği kodlarda değer 'degisir'dir (uydurma yok).
 * Arama ortak eşleştirme çekirdeğiyle (App\Core\TextMatch; JS: assets/js/textmatch.js) yapılır: sunucuda (JS kapalıyken)
 * ara(), tarayıcıda assets/js/tools/sgkcikis.js. Alanlar (alanlar()) ve eş anlamlılar (esAnlam(); ortak sözlük) istemciye görünümdeki JSON
 * veri bloğuyla aynen geçirilir; tek kaynak burasıdır. Sayısal kural (tam kod) ve dayanak araması JS'te aynı tanımlıdır.
 */
final class Kodlar
{
    /**
     * Bölüme özgü eş anlamlı öbekleri (öbekteki terimler birbirinin yerine aranır; eş anlamlıdan gelen eşleşme ×0,75).
     * Kayıtlara göre ayarlı: istifa öbeğinde tek başına "ayrılma" ve "kendi isteği" yok (08, 09, 12, 13'teki "işten ayrılma"
     * ve 50'deki "kendi isteği ya da savsaması" istifa aramasına karışıyordu; yerine "kendi isteğiyle ayrılma" öbeği);
     * "sataşma" mobbing öbeğine konmadı (45 işçinin sataşmasıdır; 25 metninde "sataşma" zaten var).
     * Tek kaynak: ortak sözlük app/data/es_anlamlilar.php 'sgk_cikis'.
     */
    public static function esAnlam(): array
    {
        return TextMatch::esAnlamlilar('sgk_cikis');
    }

    /** Alan ağırlıkları (alanlar() sırası): kod, başlık, açıklama, arama sözcükleri, dayanak. */
    public const AGIRLIK = [12, 10, 6, 8, 4];

    public const EVET = 'evet';
    public const HAYIR = 'hayir';
    public const DEGISIR = 'degisir';

    public const HAKLAR = ['kidem' => 'Kıdem tazminatı', 'ihbar' => 'İhbar tazminatı', 'issizlik' => 'İşsizlik ödeneği'];
    public const HAK_SECENEK = ['tumu' => 'Tüm kodlar', 'kidem' => 'Kıdem tazminatı', 'ihbar' => 'İhbar tazminatı', 'issizlik' => 'İşsizlik ödeneği'];
    public const ETKI_SECENEK = ['evet' => 'Hak doğurur', 'degisir' => 'Duruma bağlı', 'hayir' => 'Hak doğurmaz'];
    public const ETKI_ETIKET = ['evet' => 'Var', 'degisir' => 'Duruma bağlı', 'hayir' => 'Yok'];
    public const AZAMI_SORGU = 80;
    public const HAK_HATA = 'Geçersiz hak türü seçildi; tüm kodlar gösteriliyor.';
    public const ETKI_HATA = 'Geçersiz etki seçildi; "Hak doğurur" kabul edildi.';

    private const Y = self::EVET;
    private const N = self::HAYIR;
    private const D = self::DEGISIR;

    /**
     * kod => [başlık, açıklama, dayanak, kıdem, ihbar, işsizlik, not, arama sözcükleri]
     * Kaldırılan kod (29) için hak değerleri null'dır.
     */
    public const LISTE = [
        '01' => ['Deneme süreli iş sözleşmesinin işverence feshi', 'İşveren, deneme süresi içinde sözleşmeyi bildirim süresine gerek olmadan ve tazminatsız sona erdirir.', '4857 s.K. md. 15', self::N, self::N, self::D, 'Deneme süresi en çok 2 ay (toplu sözleşmeyle 4 ay) olduğundan kıdem şartı olan 1 yıl dolmaz. İşsizlik ödeneği için fesih halinin ve prim şartının İŞKUR\'ca değerlendirilmesi gerekir.', 'deneme suresi isveren cikardi'],
        '02' => ['Deneme süreli iş sözleşmesinin işçi tarafından feshi', 'İşçi, deneme süresi içinde sözleşmeyi bildirimsiz sona erdirir.', '4857 s.K. md. 15', self::N, self::N, self::N, '', 'deneme suresi isci ayrildi istifa'],
        '03' => ['Belirsiz süreli iş sözleşmesinin işçi tarafından feshi (istifa)', 'İşçinin haklı bir neden göstermeden kendi isteğiyle ayrılması.', '4857 s.K. md. 17', self::N, self::N, self::N, 'İşçi bildirim süresine uymadan ayrılırsa ihbar tazminatını işverene kendisi öder. Ayrılış haklı nedene dayanıyorsa 23, 24 veya 25 kodu kullanılır.', 'istifa kendi istegi ayrilma'],
        '04' => ['Belirsiz süreli iş sözleşmesinin işveren tarafından haklı sebep bildirilmeden feshi', 'İşverenin geçerli ya da haklı neden göstermeden sözleşmeyi sona erdirmesi; en sık kullanılan işten çıkarma kodu.', '4857 s.K. md. 17-18', self::Y, self::Y, self::Y, 'Kıdem için en az 1 yıl çalışma gerekir. Bildirim süresi verilmiş ya da ücreti peşin ödenmişse ayrıca ihbar tazminatı doğmaz.', 'isten cikarma isveren feshi kovulma tazminatli'],
        '05' => ['Belirli süreli iş sözleşmesinin sona ermesi', 'Süresi belirlenmiş sözleşmenin sürenin dolmasıyla kendiliğinden sona ermesi.', '4857 s.K. md. 11', self::D, self::N, self::Y, 'Belirli süreli sözleşmede bildirim süresi yoktur. Kıdem tazminatı 1475 s.K. md. 14\'te sayılmamakla birlikte yargı uygulamasında süre bitimiyle sona ermede 1 yılı dolduran işçiye ödenmesi kabul edilmektedir.', 'sozlesme suresi doldu proje bitti belirli sureli'],
        '08' => ['Emeklilik (yaşlılık) veya toptan ödeme nedeniyle', 'İşçinin yaşlılık aylığı ya da toptan ödeme almak için işten ayrılması.', '1475 s.K. md. 14/1-4', self::Y, self::N, self::N, 'İşçi kendi ayrıldığından ihbar tazminatı doğmaz; emekli olduğu için işsizlik ödeneği de bağlanmaz.', 'emekli emeklilik yaslilik toptan odeme'],
        '09' => ['Malulen emeklilik nedeniyle', 'Malullük aylığı bağlanması nedeniyle işten ayrılma.', '1475 s.K. md. 14/1-4', self::Y, self::N, self::N, '', 'malulen emeklilik maluliyet engelli'],
        '10' => ['Ölüm', 'Sigortalının ölümü nedeniyle iş sözleşmesinin sona ermesi.', '1475 s.K. md. 14/1 (son cümle: işçinin ölümü)', self::Y, self::N, self::N, 'Kıdem tazminatı yasal mirasçılara ödenir.', 'olum vefat mirasci'],
        '11' => ['İş kazası sonucu ölüm', 'Sigortalının iş kazası sonucu ölümü.', '1475 s.K. md. 14/1 (son cümle: işçinin ölümü)', self::Y, self::N, self::N, 'Kıdem tazminatı yasal mirasçılara ödenir; iş kazasından doğan diğer haklar ayrıca değerlendirilir.', 'is kazasi olum vefat'],
        '12' => ['Askerlik', 'Muvazzaf askerlik hizmeti nedeniyle işten ayrılma.', '1475 s.K. md. 14/1-3', self::Y, self::N, self::N, 'İşçi kendi ayrıldığından ihbar tazminatı doğmaz. Askerlik 4447 s.K. md. 51\'de işsizlik ödeneği doğuran haller arasında sayılmaz.', 'askerlik askere gitme muvazzaf'],
        '13' => ['Kadın işçinin evlenmesi', 'Kadın işçinin evlendiği tarihten itibaren 1 yıl içinde kendi isteğiyle ayrılması.', '1475 s.K. md. 14/1 (son cümle: kadının evlenmesi)', self::Y, self::N, self::N, 'Evlenme tarihinden itibaren 1 yıl içinde ayrılmak gerekir.', 'evlilik evlenme kadin isci'],
        '14' => ['Emeklilik için yaş dışında diğer şartların tamamlanması', 'Yaş dışındaki emeklilik şartlarını (sigortalılık süresi ve prim günü) tamamlayan işçinin ayrılması.', '1475 s.K. md. 14/1-5 (506 s.K. md. 60/A ve geçici 81)', self::Y, self::N, self::N, 'SGK\'dan alınan "kıdem tazminatı alabilir" yazısıyla kullanılır.', 'yas haric emeklilik 3600 gun 15 yil kidem yazisi'],
        '15' => ['Toplu işçi çıkarma', 'Ekonomik, teknolojik, yapısal veya benzeri nedenlerle toplu işçi çıkarılması.', '4857 s.K. md. 29', self::Y, self::Y, self::Y, '', 'toplu isci cikarma kuculme ekonomik neden'],
        '16' => ['Sözleşme sona ermeden sigortalının aynı işverene ait diğer işyerine nakli', 'İşçinin aynı işverenin başka işyerine nakli; iş sözleşmesi sona ermez.', 'SGK 2013/11 Genelgesi', self::N, self::N, self::N, 'Sözleşme devam ettiğinden tazminat ve ödenek söz konusu olmaz; kıdem süresi yeni işyerinde devam eder.', 'nakil tayin sube degisikligi ayni isveren'],
        '17' => ['İşyerinin kapanması', 'İşyerinin faaliyetine son vermesi nedeniyle sözleşmenin sona ermesi.', '4447 s.K. md. 51', self::Y, self::Y, self::Y, '', 'isyeri kapandi iflas faaliyet sona erdi'],
        '18' => ['İşin sona ermesi', 'Belirli bir işin (ör. şantiye, proje) tamamlanmasıyla sözleşmenin sona ermesi.', 'SGK 2013/11 Genelgesi', self::Y, self::D, self::Y, 'Kıdem için en az 1 yıl gerekir. İş belirli süreli sözleşmeyle yapılmışsa bildirim süresi ve ihbar tazminatı söz konusu olmaz.', 'is bitti santiye proje tamamlandi'],
        '19' => ['Mevsim bitimi', 'Mevsimlik işte sözleşmenin askıya alınması; iş yeniden başlatılmayacaksa 04 kodu kullanılır.', 'SGK 2013/11 Genelgesi', self::N, self::N, self::N, 'Sözleşme sona ermez, askıya alınır. Mevsim sonunda iş yeniden başlatılmayacaksa çıkış 04 koduyla verilir ve haklar o koda göre değerlendirilir.', 'mevsimlik sezon sonu askiya alma turizm tarim'],
        '20' => ['Kampanya bitimi', 'Kampanya işlerinde sözleşmenin askıya alınması; iş yeniden başlatılmayacaksa 04 kodu kullanılır.', 'SGK 2013/11 Genelgesi', self::N, self::N, self::N, 'Sözleşme askıya alınır; yeniden başlatılmayacaksa 04 kodu kullanılır.', 'kampanya seker fabrikasi askiya alma'],
        '21' => ['Statü değişikliği', 'Sigortalılık statüsünün değişmesi (ör. 4/a\'dan 4/b veya 4/c\'ye geçiş, ortaklık).', '5510 s.K. md. 4', self::D, self::D, self::D, 'Statünün neden değiştiğine ve iş ilişkisinin nasıl sona erdiğine göre değerlendirilir.', 'statu degisikligi 4a 4b 4c ortak oldu'],
        '22' => ['Diğer nedenler', 'Listedeki diğer kodlardan hiçbirine uymayan ayrılış nedenleri.', 'SGK 2013/11 Genelgesi', self::D, self::D, self::D, 'Gerçek ayrılış nedeni belirleyicidir; İŞKUR işsizlik ödeneği başvurusunda bu kodla verilen çıkışlarda ek belge isteyebilir.', 'diger neden'],
        '23' => ['İşçi tarafından zorunlu nedenle fesih', 'İşyerinde işçiyi bir haftadan fazla çalışamaz hale getiren zorlayıcı bir neden ortaya çıkması üzerine işçinin feshi.', '4857 s.K. md. 24/III', self::Y, self::N, self::Y, 'Haklı fesihte bildirim süresi gerekmediğinden ihbar tazminatı doğmaz.', 'zorlayici neden isci haklı fesih'],
        '24' => ['İşçi tarafından sağlık nedeniyle fesih', 'İşin işçinin sağlığı veya yaşayışı için tehlikeli olması gibi sağlık nedenleriyle işçinin haklı feshi.', '4857 s.K. md. 24/I', self::Y, self::N, self::Y, 'Haklı fesihte ihbar tazminatı doğmaz.', 'saglik nedeni isci hakli fesih hastalik'],
        '25' => ['İşçi tarafından işverenin ahlak ve iyi niyet kurallarına aykırı davranışı nedeniyle fesih', 'Ücretin ödenmemesi, çalışma koşullarına uyulmaması, sataşma, mobbing gibi nedenlerle işçinin haklı feshi.', '4857 s.K. md. 24/II', self::Y, self::N, self::Y, 'Ödenmeyen ücret ve fazla mesai gibi alacaklar ayrıca istenebilir. Haklı fesihte ihbar tazminatı doğmaz.', 'ucret odenmedi maas yatmadi mobbing hakli fesih isci'],
        '26' => ['Disiplin kurulu kararı ile fesih', 'Toplu iş sözleşmesi veya iç yönetmelikte öngörülen disiplin kurulunun kararıyla fesih.', 'Toplu iş sözleşmesi / iç yönetmelik', self::D, self::D, self::D, 'Kararın dayandığı neden 4857 s.K. md. 25/II kapsamındaysa haklar doğmaz; değilse 04 koduna benzer sonuç doğabilir.', 'disiplin kurulu karari'],
        '27' => ['İşveren tarafından zorunlu nedenlerle ve tutukluluk nedeniyle fesih', 'Zorlayıcı nedenle bir haftadan fazla iş durması ya da işçinin gözaltı/tutukluluğunun bildirim süresini aşması üzerine işverenin feshi.', '4857 s.K. md. 25/III-IV', self::Y, self::N, self::Y, 'Haklı fesihte ihbar tazminatı doğmaz. Tutukluluk (25/IV) nedeniyle fesihte işsizlik ödeneği uygulamada İŞKUR değerlendirmesine bağlıdır.', 'zorlayici neden tutuklama gozalti isveren'],
        '28' => ['İşveren tarafından sağlık nedeni ile fesih', 'İşçinin hastalık, kaza ya da bulaşıcı hastalık gibi nedenlerle uzun süre çalışamaması üzerine işverenin feshi.', '4857 s.K. md. 25/I', self::Y, self::N, self::Y, 'Haklı fesihte ihbar tazminatı doğmaz.', 'saglik hastalik rapor isveren fesih'],
        '29' => ['Kaldırıldı: İşveren tarafından işçinin ahlak ve iyi niyet kurallarına aykırı davranışı nedeniyle fesih', '01.04.2021 tarihli 2021/9 sayılı SGK Genelgesi ile kaldırıldı; yerine fesih nedenine göre 42–50 kodları kullanılır.', 'SGK 2021/9 Genelgesi', null, null, null, 'Bu kod artık seçilemez. 2021 öncesi çıkışlarda görülebilir; o çıkışlarda kıdem, ihbar ve işsizlik ödeneği hakkı doğmaz.', 'kaldirildi eski kod ahlak iyi niyet'],
        '30' => ['Vize süresinin bitimi', 'Sözleşmenin askıya alınması halinde kullanılır; iş yeniden başlatılmayacaksa 04 kodu kullanılır.', 'SGK 2013/11 Genelgesi', self::N, self::N, self::N, 'Sözleşme askıya alınır; yeniden başlatılmayacaksa 04 kodu kullanılır.', 'vize suresi askiya alma'],
        '31' => ['Borçlar Kanunu, Sendikalar Kanunu, Grev ve Lokavt Kanunu kapsamında kendi istek ve kusuru dışında fesih', 'İş Kanunu dışındaki kanunlara tabi çalışanların kendi istek ve kusurları dışında sözleşmelerinin sona ermesi.', '4447 s.K. md. 51; 6098 ve 6356 s.K.', self::D, self::D, self::Y, 'Kıdem ve ihbar hakkı, sözleşmenin tabi olduğu kanuna ve fesih biçimine göre değerlendirilir.', 'borclar kanunu sendika grev lokavt'],
        '32' => ['4046 sayılı Kanunun 21. maddesine göre özelleştirme nedeniyle fesih', 'Özelleştirme programındaki kuruluşlarda sözleşmesi feshedilen işçiler.', '4046 s.K. md. 21', self::Y, self::D, self::Y, 'Ayrıca 4046 s.K. md. 21 kapsamında iş kaybı tazminatı söz konusu olabilir.', 'ozellestirme 4046 is kaybi tazminati'],
        '33' => ['Gazeteci tarafından sözleşmenin feshi', 'Basın İş Kanunu kapsamındaki gazetecinin sözleşmeyi feshetmesi.', '5953 s.K. md. 7, 11', self::D, self::D, self::D, 'Feshin hangi nedene dayandığına göre değişir; gazetecilerin kıdem tazminatı 5953 s.K. hükümlerine tabidir.', 'gazeteci basin is kanunu 5953'],
        '34' => ['İşyerinin devri, işin veya işyerinin niteliğinin değişmesi nedeniyle fesih', 'İşyerinin el değiştirmesi ya da işin niteliğinin değişmesi nedeniyle sözleşmenin sona ermesi.', '4447 s.K. md. 51; 4857 s.K. md. 6', self::Y, self::D, self::Y, 'Devir tek başına sözleşmeyi sona erdirmez; sözleşme feshedilmişse fesih biçimine göre ihbar tazminatı doğabilir.', 'isyeri devri el degistirme nitelik degisikligi'],
        '35' => ['6495 sayılı Kanun nedeniyle devlet memurluğuna geçenler', '6495 sayılı Kanunla memur kadrosuna geçen sözleşmeli personel ve işçiler.', '6495 s.K.', self::D, self::N, self::N, 'Memurluğa geçildiği için işsizlik ödeneği söz konusu olmaz; önceki hizmetin kıdem yönünden durumu kanundaki geçiş hükümlerine göre belirlenir.', 'memurluga gecis 6495 kadro'],
        '36' => ['KHK ile işyerinin kapatılması', 'Olağanüstü hal kanun hükmünde kararnameleriyle kapatılan kurum ve kuruluşlardaki çıkışlar.', 'OHAL KHK\'leri', self::D, self::D, self::D, 'Hakların varlığı ilgili KHK hükümlerine göre belirlenir.', 'khk ohal kapatma'],
        '37' => ['KHK ile kamu görevinden çıkarma', 'Olağanüstü hal kanun hükmünde kararnameleriyle kamu görevinden çıkarılanlar.', 'OHAL KHK\'leri', self::D, self::D, self::D, 'Hakların varlığı ilgili KHK hükümlerine ve sonraki idari/yargısal kararlara göre belirlenir.', 'khk ohal ihrac kamu gorevi'],
        '38' => ['Doğum nedeniyle işten ayrılma', 'Doğum nedeniyle işten ayrılan sigortalılar için kullanılır.', 'SGK düzenlemesi', self::D, self::D, self::D, 'Ayrılışın işçinin kendi isteğiyle mi işveren feshiyle mi olduğuna göre değerlendirilir.', 'dogum annelik dogum izni ayrilma'],
        '39' => ['696 sayılı KHK ile kamu işçiliğine geçiş', 'Taşeron işçilerin 696 sayılı KHK ile kamu işçisi kadrosuna geçmesi.', '696 s.KHK', self::D, self::N, self::N, 'Çalışma kamu işçisi olarak sürdüğü için ödenek söz konusu olmaz; kıdem süresinin durumu KHK geçiş hükümlerine bağlıdır.', 'taseron kadro 696 khk kamu iscisi'],
        '40' => ['696 sayılı KHK ile kamu işçiliğine geçilememesi sebebiyle çıkış', 'Kadroya geçiş şartlarını taşımayan ya da geçiş yapmayan taşeron işçilerin çıkışı.', '696 s.KHK', self::D, self::D, self::D, 'Haklar geçişin neden yapılamadığına ve ilgili KHK hükümlerine göre belirlenir.', 'taseron kadro 696 khk gecilemedi'],
        '41' => ['Re\'sen işten ayrılış bildirgesi düzenlenenler', 'SGK tarafından çeşitli gerekçelerle re\'sen düzenlenen işten ayrılış bildirgeleri.', 'SGK düzenlemesi', self::D, self::D, self::D, 'Kodun tek başına hak doğurmaz; gerçek ayrılış nedeni araştırılır.', 'resen sgk tarafindan'],
        '42' => ['İşçinin işvereni yanıltması', 'Sözleşme yapılırken gerekli nitelikleri olmadığı halde varmış gibi göstermek ya da gerçeğe aykırı bilgi vererek işvereni yanıltmak.', '4857 s.K. md. 25/II-a', self::N, self::N, self::N, '', 'yaniltma sahte belge yanlis bilgi'],
        '43' => ['Şeref ve namusa dokunacak söz ve davranışlar', 'İşverene veya aile üyelerine şeref ve namusa dokunacak söz ve davranışlar ya da asılsız ihbar ve isnatlar.', '4857 s.K. md. 25/II-b', self::N, self::N, self::N, '', 'hakaret iftira asilsiz ihbar'],
        '44' => ['Cinsel taciz', 'İşçinin işverenin başka bir işçisine cinsel tacizde bulunması.', '4857 s.K. md. 25/II-c', self::N, self::N, self::N, '', 'cinsel taciz'],
        '45' => ['Sataşma, sarhoş veya uyuşturucu etkisinde gelme', 'İşverene, aile üyelerine ya da başka işçiye sataşma; işyerine sarhoş veya uyuşturucu almış olarak gelme ya da işyerinde kullanma.', '4857 s.K. md. 25/II-d', self::N, self::N, self::N, '', 'satasma kavga sarhos alkol uyusturucu'],
        '46' => ['Güveni kötüye kullanma, hırsızlık, meslek sırrını açıklama', 'Doğruluk ve bağlılığa uymayan davranışlar: güveni kötüye kullanma, hırsızlık, meslek sırlarını ortaya atma.', '4857 s.K. md. 25/II-e', self::N, self::N, self::N, '', 'hirsizlik guveni kotuye kullanma sir ifsa'],
        '47' => ['İşyerinde hapis cezası gerektiren suç', 'İşyerinde yedi günden fazla hapis cezası gerektiren ve cezası ertelenmeyen bir suç işlenmesi.', '4857 s.K. md. 25/II-f', self::N, self::N, self::N, '', 'suc hapis cezasi'],
        '48' => ['Devamsızlık', 'İzinsiz ve haklı nedensiz olarak ardı ardına iki işgünü, bir ay içinde iki defa tatilden sonraki işgünü ya da bir ayda üç işgünü işe gelmeme.', '4857 s.K. md. 25/II-g', self::N, self::N, self::N, 'Devamsızlık tutanakla belgelenmelidir; haklı bir mazeret varsa bu kod uygulanamaz.', 'devamsizlik ise gelmeme izinsiz'],
        '49' => ['Görevi yapmamakta ısrar', 'Yapmakla yükümlü olduğu görevleri hatırlatıldığı halde yapmamakta ısrar etme.', '4857 s.K. md. 25/II-h', self::N, self::N, self::N, '', 'gorevi yapmama israr talimata uymama'],
        '50' => ['İş güvenliğini tehlikeye düşürme veya ağır zarar', 'Kendi isteği ya da savsaması yüzünden iş güvenliğini tehlikeye düşürme veya işyerine otuz günlük ücretiyle ödeyemeyeceği zarar verme.', '4857 s.K. md. 25/II-ı', self::N, self::N, self::N, '', 'is guvenligi zarar hasar ihmal'],
    ];

    /**
     * Tüm kodlar, liste sırasıyla.
     * @return list<array{kod:string, no:int, baslik:string, aciklama:string, dayanak:string, kidem:?string, ihbar:?string, issizlik:?string, not:string, kaldirildi:bool, soz:string, hay:string, dk:string}>
     */
    public static function liste(): array
    {
        $out = [];
        foreach (self::LISTE as $kod => [$baslik, $aciklama, $dayanak, $kidem, $ihbar, $issizlik, $not, $soz]) {
            $kod = (string) $kod;
            $out[] = [
                'kod' => $kod, 'no' => (int) $kod, 'baslik' => $baslik, 'aciklama' => $aciklama, 'dayanak' => $dayanak,
                'kidem' => $kidem, 'ihbar' => $ihbar, 'issizlik' => $issizlik, 'not' => $not, 'kaldirildi' => $kidem === null, 'soz' => $soz,
                'hay' => self::norm($baslik . ' ' . $aciklama . ' ' . $dayanak . ' ' . $soz),
                'dk' => ' ' . self::norm($dayanak) . ' ',
            ];
        }
        return $out;
    }

    /**
     * Türkçe büyük/küçük harf ve çengel farkını kaldırır, "25/II-a" gibi dayanakları sözcüklere böler: "İSTİFA" → "istifa".
     * JS karşılığı sgkcikis.js → norm().
     */
    public static function norm(string $s): string
    {
        $s = strtr($s, ['İ' => 'i', 'I' => 'ı', 'Â' => 'a', 'Î' => 'i', 'Û' => 'u']);
        $s = mb_strtolower($s, 'UTF-8');
        $s = strtr($s, ['ç' => 'c', 'ğ' => 'g', 'ı' => 'i', 'ö' => 'o', 'ş' => 's', 'ü' => 'u', 'â' => 'a', 'î' => 'i', 'û' => 'u', 'i̇' => 'i']);
        $s = preg_replace('/[^a-z0-9]+/', ' ', $s) ?? '';
        return trim($s);
    }

    /** @return list<string> */
    public static function parcalar(string $q): array
    {
        $q = self::norm(mb_substr($q, 0, self::AZAMI_SORGU));
        return $q === '' ? [] : explode(' ', $q);
    }

    /**
     * Bir kodun TextMatch alanları [[metin, ağırlık], …] (sıra AGIRLIK ile aynı; 0. alan koddur). Not alanı aranmaz.
     * @param array<string, mixed> $r
     * @return list<array{0: string, 1: int}>
     */
    public static function alanlar(array $r): array
    {
        $a = self::AGIRLIK;
        return [[(string) $r['kod'], $a[0]], [(string) $r['baslik'], $a[1]], [(string) $r['aciklama'], $a[2]], [(string) $r['soz'], $a[3]], [(string) $r['dayanak'], $a[4]]];
    }

    /**
     * Sayısal kural (tam kod): bir-iki haneli sayı kod alanında yalnız kod numarasına eşittir ("4" = "04", "15" yalnız 15).
     * Sorgu tek parçaysa ($tek) bir-iki haneli sayı metinde aranmaz; çok parçalıysa ve 3+ haneli sayılarda ("1475")
     * diğer alanlarda çekirdeğin varsayılan kuralı geçerlidir. JS: sgkcikis.js → sayisal.
     */
    public static function sayisal(bool $tek): \Closure
    {
        return static function (string $t, string $raw, int $fi) use ($tek): ?bool {
            if ($fi === 0) {
                return strlen($t) <= 2 && (int) $t === (int) $raw;
            }
            return $tek && strlen($t) <= 2 ? false : null;
        };
    }

    /** @return array<string, mixed> TextMatch seçenekleri ($q: sayısal kuralın "tek parça" bilgisi için) */
    public static function secenekler(string $q): array
    {
        return ['numeric' => self::sayisal(count(self::parcalar($q)) === 1)] + self::istemciSecenekleri();
    }

    /**
     * Zorunlu sayılmayan genel sözcükler (katlanmış): her kayıt bir SGK işten çıkış kodudur; "istifa çıkış kodu", "emeklilik
     * kodu" gibi doğal sorgularda bu sözcükler eşleşmese de sonuç elenmez. "işten çıkarma" eş anlamlı öbeği önce tanındığından
     * etkilenmez. Yalnız bunlardan oluşan sorgu tüm listeyi gösterir. JS aynı listeyi #sc-veri bloğundan (opts.generic) alır.
     */
    public const GENEL = ['kod', 'kodu', 'kodlari', 'kodlar', 'cikis', 'cikisi', 'isten', 'sgk', 'nedeni', 'sebebi'];

    /** Sayısal kural dışındaki seçenekler (PHP ve JS ortak). @return array<string, mixed> */
    public static function istemciSecenekleri(): array
    {
        return ['maxQuery' => self::AZAMI_SORGU, 'generic' => self::GENEL];
    }

    /**
     * Sorgu + hak süzgeci, puana göre sıralı (eşit puanda liste sırası). Tek başına yazılan bir-iki haneli sayı yalnız kod
     * numarasıyla eşleşir ("4" = "04"). Rakam içeren çok parçalı sorgu sözcük dizisi olarak bir kodun dayanağında
     * geçiyorsa yalnız dayanağı uyan kodlar döner, liste sırasıyla ("25/II-a" → 42, "md. 25/II" → 42–50). Diğer sorgular
     * TextMatch ile aranır (kelime sırası, Türkçe karakter, ek, önek, yazım hatası, esAnlam()). Hak süzgecinde kaldırılan
     * kod (29) gösterilmez.
     * @param list<array<string, mixed>> $liste
     * @return list<array<string, mixed>>
     */
    public static function ara(array $liste, string $q, string $hak = 'tumu', string $etki = self::EVET): array
    {
        $tum = $liste;
        $liste = array_values(array_filter($liste, static fn (array $r): bool => $hak === 'tumu' || (!$r['kaldirildi'] && $r[$hak] === $etki)));
        $bitisik = self::dayanakSorgusu($q);
        // Sorgu bir kanun maddesine (dayanak) uyuyorsa yalnız o kodlar döner; uymuyorsa sözcük araması yapılır.
        if ($bitisik !== null && array_filter($tum, static fn (array $r): bool => str_contains($r['dk'], $bitisik)) !== []) {
            return array_values(array_filter($liste, static fn (array $r): bool => str_contains($r['dk'], $bitisik)));
        }
        return TextMatch::filter($liste, $q, static fn (array $r): array => self::alanlar($r), self::esAnlam(), self::secenekler($q));
    }

    /** Rakam içeren çok parçalı sorgunun dayanak arama biçimi (" 25 ii a "); dayanak sorgusu değilse null. */
    public static function dayanakSorgusu(string $q): ?string
    {
        $p = self::parcalar($q);
        $bitisik = ' ' . implode(' ', $p) . ' ';
        return count($p) > 1 && preg_match('/\d/', $bitisik) === 1 ? $bitisik : null;
    }

    /**
     * "Bunu mu demek istediniz?" sözlüğü: başlık, açıklama ve eş anlamlılar (arama sözcükleri yalnız bilinen: bilinenler()).
     * @param list<array<string, mixed>> $liste
     * @return list<string>
     */
    public static function sozluk(array $liste): array
    {
        $v = [];
        foreach ($liste as $r) {
            $v[] = $r['baslik'] . ' ' . $r['aciklama'];
        }
        return array_merge($v, ...self::esAnlam());
    }

    /** @param list<array<string, mixed>> $liste @return list<string> öneride yalnız bilinen sayılan metinler (katlanmış arama sözcükleri) */
    public static function bilinenler(array $liste): array
    {
        return array_values(array_map(static fn (array $r): string => (string) $r['soz'], $liste));
    }

    /**
     * Sonuç bulunamayan sorgu için öneri (Türkçe yazımlı adaylardan); öneri de aynı süzgeçle sonuç vermiyorsa null.
     * @param list<array<string, mixed>> $liste
     */
    public static function oneri(array $liste, string $q, string $hak = 'tumu', string $etki = self::EVET): ?string
    {
        if (trim($q) === '') {
            return null;
        }
        $s = TextMatch::suggest($q, self::sozluk($liste), ['known' => self::bilinenler($liste)]);
        return $s !== null && self::ara($liste, $s, $hak, $etki) !== [] ? $s : null;
    }

    /**
     * İstemci verisi (görünümdeki JSON bloğu): eş anlamlılar ve liste sırasıyla [kod, alanlar]. Öneri sözlüğü JS'te
     * sozluk() ile aynı biçimde (1–3. alanlar + eş anlamlılar) kurulur.
     * @param list<array<string, mixed>> $liste
     * @return array{syn: list<list<string>>, rows: list<array{k: string, f: list<array{0: string, 1: int}>}>}
     */
    public static function istemciVerisi(array $liste): array
    {
        $rows = [];
        foreach ($liste as $r) {
            $rows[] = ['k' => (string) $r['kod'], 'f' => self::alanlar($r)];
        }
        return ['syn' => self::esAnlam(), 'opts' => self::istemciSecenekleri(), 'rows' => $rows];
    }
}
