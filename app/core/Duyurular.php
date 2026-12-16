<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Resmî kurum duyuruları (ön yüzde "Haberler"): resmî kurumların duyuru listelerinden yalnız başlık, tarih, kurum ve resmî sayfanın
 * bağlantısı saklanır; metin kopyalanmaz. Kayıtlar `resmi_duyurular`, kaynak sağlığı `resmi_duyuru_kaynak` tablosundadır.
 * Toplama App\Core\ResmiDuyuru\Toplayici'de (gece cron'u app/cli/duyurular.php ve paneldeki "Şimdi çek").
 *
 * Kaynak listesi koddadır ve panelden genişletilemez: resmî olmayan bir sitenin yanlışlıkla eklenmesi ziyaretçiye "resmî duyuru"
 * diye sunulurdu. Her kaynak adresi ve her kaydın bağlantısı guvenliUrl() ile denetlenir: yalnız https ve .gov.tr ile biten alan adı.
 * Erişim araştırması.
 */
final class Duyurular
{
    /**
     * Kaynak kodu => tanım. ad: ön yüzde görünen kurum adı; kisa: sayfa başlığındaki kısa ad; kurum: tam ad; liste: çekilen adres;
     * tur: ayrıştırıcı (ResmiDuyuru\Ayristirici); sayfa: kurumun herkese açık duyuru sayfası; aktif: false ise çekilmez ve kaynaklar()'da
     * yer almaz. İsteğe bağlı süzgeçler (Ayristirici::suz; boş = kapalı): izin — başlıkta bunlardan biri geçmiyorsa kayıt alınmaz;
     * dislama — başlıkta bunlardan biri geçiyorsa alınmaz (küçük harfli sözcük parçaları); koru — başlıkta bunlardan biri geçiyorsa
     * dislama uygulanmaz (dışlama sözcüğü vergi ya da sigorta konulu bir başlıkta geçtiğinde kayıt kaybolmasın); kesin — koru'ya
     * bakılmadan dışlanır (personel sınavı başlığı "Vergi Müfettiş Yardımcılığı", "Beyan ve Belgeler" gibi koru sözcüğü taşır); haric_alanlar —
     * bağlantısı bu alan adlarında (ve alt alanlarında) olan kayıt alınmaz ("^" ile başlayan sözcük yalnız başlığın başında eşleşir).
     * Diğer isteğe bağlı alanlar: ek_liste — aynı kaynağın aynı biçimdeki başka liste adresleri (sırayla, aralarında beklenerek
     * çekilir; süzgeç hepsine uygulanır); basliklar — yalnız bu kaynağın isteğine eklenen başlıklar (ResmiDuyuru\Istemci::EK_BASLIKLAR
     * dışındakiler atılır); post — verilirse liste adresine bu JSON gövdesiyle POST gönderilir (yalnız sitenin kendi ön yüzünün
     * kullandığı herkese açık, kimlik doğrulamasız listeleme ucu; GET ile liste alınamayan kaynak için); not — ön yüzde bu kaynağın
     * her kaydının altında görünen kısa açıklama. Adres yer tutucuları:
     * listeAdresleri(). Sözcük parçası olduğundan kısa ve sık geçen parçalar
     * kullanılmaz: "anma" (yararlanma), "kura" (kural), "alım" (hizmet alımı) gibi parçalar konu başlıklarını da düşürür.
     *
     * Dışarıda bırakılanlar: gib.gov.tr ve ebelge.gib.gov.tr (robots.txt tüm siteyi yasaklıyor; gib.gov.tr için yalnız bağlantı kartı),
     * il vergi dairesi başkanlıkları (bu sunucudan bağlantı kurulamadı).
     * Resmî Gazete ayrıştırıcısı ve konu süzgeci hazırdır; site bu sunucudan yanıt vermediği için kapalı tutulur.
     */
    /** Tören, tebrik ve ziyaret haberleri: her kaynağın dislama listesine eklenir. */
    public const PROTOKOL = ['tebrik', 'kutla', 'başsağlığı', 'taziye', 'rahmetle', 'anma töreni', 'anıyoruz', 'ziyaret', 'görüştü',
        'açılış töreni', 'imza töreni'];

    /** Personel sınavı ve atama başlıkları: koru sözcüğü geçse de dışlanır (her kaynağın kesin listesi). */
    public const KESIN = ['sınav', 'mülakat', 'müfettiş yardımcı', 'uzman yardımcı', 'denetmen yardımcı', 'denetçi yardımcı',
        'kontrolör yardımcı', 'hak kazanan', 'evrak teslim', 'atanmaya'];

    /**
     * Başlıkta bunlardan biri geçen kayıt dislama sözcüğü içerse de alınır (ör. "ihale kararlarında damga vergisi", "engelli personel
     * teşviki", "stajyer öğrencilerin prim"). Kısa parçalar ("kdv", "ötv") başka sözcüklerin içinde geçmez.
     */
    public const KORU = ['vergi', 'kdv', 'ötv', 'stopaj', 'tevkifat', 'beyan', 'fatura', 'e-defter', 'e-arşiv', 'harç',
        'prim', 'sigortalı', 'emekli', 'işveren', 'teşvik', 'asgari ücret', 'yapılandırma', 'tecil', 'muhtasar'];

    /**
     * Listede okunmayan duyuru sayfaları için sabit bağlantı kartları (ön yüzde listenin üstünde): bu listeye alınmayan duyurulara
     * ziyaretçi kurumun kendi sitesinden ulaşır. Kart metni gerekçe iddiası taşımaz. url guvenliUrl()'den geçmeli.
     * gib: Dijital Vergi Dairesi duyuruları listede (kaynak dijitalgib); gib.gov.tr'nin kendi duyuru arşivi robots.txt gereği
     * okunmaz, yalnız bağlantısı verilir.
     */
    public const BAGLANTI_KARTLARI = [
        'gib' => [
            'kurum' => 'Gelir İdaresi Başkanlığı (GİB)',
            'url' => 'https://gib.gov.tr/duyuru-arsivi/guncel',
            'metin' => 'Dijital Vergi Dairesi duyuruları bu listede; gib.gov.tr\'deki duyuru arşivi (mevzuat, basın ve diğer duyurular) için GİB\'in sitesine bakın.',
            'baglanti' => 'gib.gov.tr duyuru arşivi',
        ],
    ];

    public const KAYNAKLAR = [
        'dijitalgib' => [
            'ad' => 'GİB (Dijital Vergi Dairesi)',
            'kisa' => 'GİB',
            'kurum' => 'Gelir İdaresi Başkanlığı (Dijital Vergi Dairesi duyuruları)',
            // Sitenin /duyurular sayfası statik bir Next.js kabuğudur (SSR'da ve sitemap.xml'de duyuru yok); liste, sayfanın kendi
            // kullandığı kimlik doğrulamasız JSON ucundan POST ile gelir (GET 500 döner). robots.txt tüm siteye izin veriyor. Gövde,
            // sayfanın "Tüm Duyurular" sekmesinin gönderdiğinin aynısı (yalnız sayfa boyu 6 yerine 20).
            'liste' => 'https://dijital.gib.gov.tr/apigateway/notice/duyuru/duyurular',
            'post' => ['meta' => ['pagination' => ['pageNo' => 1, 'pageSize' => 20]],
                'data' => ['body' => ['kategoriId' => '0', 'baslangicTarihi' => '', 'bitisTarihi' => '']]],
            'basliklar' => ['Accept' => 'application/json'],
            'tur' => 'dijitalgib',
            'sayfa' => 'https://dijital.gib.gov.tr/duyurular',
            'aktif' => true,
            'izin' => [],
            // Liste beyanname, e-belge ve sistem duyurularıdır; planlı bakım ve kesinti duyuruları da kalır (beyan son gününe denk
            // gelen kesinti muhasebeci için önemlidir). Yalnız tören ve personel başlıkları dışlanır.
            'dislama' => self::PROTOKOL,
            'koru' => self::KORU,
            'kesin' => self::KESIN,
            'haric_alanlar' => [],
        ],
        'sgk' => [
            'ad' => 'SGK',
            'kisa' => 'SGK',
            'kurum' => 'Sosyal Güvenlik Kurumu',
            'liste' => 'https://www.sgk.gov.tr/duyuru',
            'tur' => 'sgk',
            'sayfa' => 'https://www.sgk.gov.tr/duyuru',
            'aktif' => true,
            'izin' => [],
            // Kurumun kendi personel duyuruları (sınav, atama, görevde yükselme) ve ihale ilanları; "staj" yok: stajyer öğrencinin
            // sigortalılığı da SGK konusudur
            'dislama' => ['sınav', 'mülakat', 'atama', 'tercih işlem', 'yedek sıra', 'aday', 'hak kazanan', 'görevde yükselme',
                'unvan değişikliği', 'personele ilişkin', 'personel alım', 'işçi alım', 'sözleşmeli', 'kura çekim', 'kurası', 'sonuç listesi',
                'başarı listesi', 'ihale', ...self::PROTOKOL],
            'koru' => self::KORU,
            'kesin' => self::KESIN,
            'haric_alanlar' => [],
        ],
        'hmb' => [
            'ad' => 'Hazine ve Maliye Bakanlığı',
            'kisa' => 'HMB',
            'kurum' => 'Hazine ve Maliye Bakanlığı',
            // Sitenin kendi ön yüzünün kullandığı herkese açık WordPress REST ucu (GET, anahtarsız). Dışlanan kategoriler: 20 sınav ve
            // personel duyuruları ("Vergi Müfettiş Yardımcılığı Sınavı" gibi koru sözcüğü taşıyanlar dahil), 35 Hazine borçlanma ihaleleri
            // ve nakit/borç verileri. 22 (Bakan ve basın) dışlanmaz: başlığı yalnız "Basın Duyurusu" olan vergi açıklaması da orada;
            // konuşma ve sunum haberleri sözcük süzgecine kalır.
            'liste' => 'https://www.hmb.gov.tr/portal/v2/posts?per_page=20&page=1&_fields=id,date,slug,title&categories_exclude=20,35',
            'tur' => 'hmb',
            'sayfa' => 'https://www.hmb.gov.tr/',
            'aktif' => true,
            'izin' => [],
            // Personel alımı ve sınavları, Hazine borçlanma ihaleleri ve borç istatistikleri, sosyal tesis duyuruları, Bakan konuşmaları
            'dislama' => ['sınav', 'mülakat', 'yeterlik', 'atama', 'aday', 'hak kazanan', 'stajyer', 'yardımcısı alım', 'denetçi alım',
                'personel alım', 'işçi alım', 'alım ilan', 'sözleşmeli', 'görevde yükselme', 'kura çekim', 'kurası', 'sonuç listesi',
                'başarı listesi', 'ihale', 'borç stoku', 'borçlanma stratejisi', 'dinlenme tesis', 'sosyal tesis', 'konuştu', 'konuşma', 'sunum', 'canlı yayın',
                'konuk oldu',
                ...self::PROTOKOL],
            'koru' => self::KORU,
            'kesin' => self::KESIN,
            'haric_alanlar' => [],
        ],
        'ticaret' => [
            'ad' => 'Ticaret Bakanlığı',
            'kisa' => 'Ticaret',
            'kurum' => 'Ticaret Bakanlığı',
            'liste' => 'https://ticaret.gov.tr/duyurular',
            'tur' => 'ticaret',
            'sayfa' => 'https://ticaret.gov.tr/duyurular',
            'aktif' => true,
            'izin' => [],
            // Personel duyuruları, staj programı, yarışma ve ödül haberleri, ticaret müşavirlerinin ülke tanıtım toplantıları, var olan
            // bir düzenlemenin İngilizce çevirisi
            'dislama' => ['sınav', 'mülakat', 'atama', 'aday', 'hak kazanan', 'personel alım', 'işçi alım', 'alım ilan', 'sözleşmeli',
                'görevde yükselme', 'kura çekim', 'kurası', 'sonuç listesi', 'başarı listesi', 'ihale', 'staj', 'yarışma', 'ödül',
                'sohbet toplantı', 'ingilizce versiyon', 'konuştu', ...self::PROTOKOL],
            'koru' => self::KORU,
            'kesin' => self::KESIN,
            // Bakanlığın personel alt sitesi yalnız sınav ve atama duyurusu yayımlar
            'haric_alanlar' => ['personel.ticaret.gov.tr'],
        ],
        'kgk' => [
            'ad' => 'KGK',
            'kisa' => 'KGK',
            'kurum' => 'Kamu Gözetimi, Muhasebe ve Denetim Standartları Kurumu',
            // Son Yayımlananlar (standartlar, uygulama bildirimleri; konu dışı kayıt yok) + Duyurular (aynı yapı; sınav duyuruları çok)
            'liste' => 'https://www.kgk.gov.tr/Assignments/2/0/Son-Yay%C4%B1mlananlar',
            'ek_liste' => ['https://www.kgk.gov.tr/Assignments/1/0/Duyurular-'],
            'tur' => 'kgk',
            'sayfa' => 'https://www.kgk.gov.tr/',
            'aktif' => true,
            'izin' => [],
            // Kurumun kendi personel alımı, kurum içi raporları ve etkinlikleri; sınav duyuruları kesin listesinde
            'dislama' => ['personel alım', 'faaliyet raporu', 'faaliyetleri raporu', 'stratejik plan', 'yıllık inceleme raporu', 'webinar',
                'forum', 'presentation', 'türk devletleri', 'başvurusu için tıklayınız', ...self::PROTOKOL],
            'koru' => ['muafiyet', 'taslak', 'kamuoyu görüş', 'denetime tabi', ...self::KORU],
            // Bağımsız denetçilik, sürdürülebilirlik ve uzman yardımcılığı sınavlarının ilan, aday listesi, sınav yeri ve sonuçları
            'kesin' => [...self::KESIN, 'aday', 'cevap anahtar'],
            'haric_alanlar' => [],
        ],
        'tcmb' => [
            'ad' => 'TCMB',
            'kisa' => 'TCMB',
            'kurum' => 'Türkiye Cumhuriyet Merkez Bankası',
            // Resmî Atom akışı (basın duyuruları); kayıt bağlantıları http:// gelir, ayrıştırıcı https'e çevirir
            'liste' => 'https://www.tcmb.gov.tr/wps/wcm/connect/TR/TCMB+TR/Bottom+Menu/Diger/RSS/Basin+Duyurulari',
            'tur' => 'tcmb',
            'sayfa' => 'https://www.tcmb.gov.tr/',
            'aktif' => true,
            'izin' => [],
            // Öğrenci yarışmaları, konferans, forum ve bilgilendirme toplantısı duyuruları
            'dislama' => ['yarışma', 'konferans', 'forum', 'zirve', 'bilgilendirme toplantısı', 'ödül', ...self::PROTOKOL],
            'koru' => ['faiz oran', 'reeskont', 'avans', 'zorunlu karşılık', ...self::KORU],
            'kesin' => self::KESIN,
            'haric_alanlar' => [],
        ],
        'tuik' => [
            'ad' => 'TÜİK',
            'kisa' => 'TÜİK',
            'kurum' => 'Türkiye İstatistik Kurumu (enflasyon ve işgücü bültenleri)',
            // Veri portalının kendi ön yüzünün kullandığı JSON ucu; site bu ucu X-Requested-With başlığı olmadan 404 ile yanıtlıyor
            'liste' => 'https://veriportali.tuik.gov.tr/api/tr/press/latest',
            'basliklar' => ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'],
            'tur' => 'tuik',
            'sayfa' => 'https://veriportali.tuik.gov.tr/',
            'aktif' => true,
            // Günde birkaç bülten yayımlanır; muhasebe ve bordroya giren endeksler dışındakiler alınmaz (TÜFE, Yİ-ÜFE: yeniden
            // değerleme, kira artışı, enflasyon düzeltmesi; işgücü ve kazanç: ücret ve istihdam)
            'izin' => ['tüketici fiyat endeksi', 'yurt içi üretici fiyat endeksi', 'işgücü', 'ücretli çalışan', 'kazanç yapısı'],
            'dislama' => [],
            'koru' => [],
            'kesin' => [],
            'haric_alanlar' => [],
        ],
        'tbmm' => [
            'ad' => 'TBMM',
            'kisa' => 'TBMM',
            'kurum' => 'Türkiye Büyük Millet Meclisi (kabul edilen kanunlar)',
            // Kanun sorgusunun JSON ucu (GET); son 180 günde kabul edilenler
            'liste' => 'https://www.tbmm.gov.tr/Yasama/Kanun-Sorgu-Sonuc-Sayfa?draw=1&start=0&length=50&KanunKabuluBaslangicTarihi={dmY-180}&KanunKabuluBitisTarihi={dmY}',
            'tur' => 'tbmm',
            'sayfa' => 'https://www.tbmm.gov.tr/Yasama/Kanunlar',
            'aktif' => true,
            // Başlığında vergi, sosyal güvenlik, iş ya da ticaret hukuku geçen kanunlar ve konusu başlıktan anlaşılmayan torba kanunlar
            // ("Bazı Kanunlarda Değişiklik…": vergi ve SGK değişikliklerinin çoğu bunlarla gelir). Başka bir kanunun adıyla başlayan torba
            // ("Çocuk Koruma Kanunu ile Bazı Kanunlarda…") başlıktan ayırt edilemediği için alınmaz.
            'izin' => ['^bazı kanunlarda', '^bazı kanun ve', 'vergi', 'harç', 'gümrük', 'sosyal sigorta', 'sosyal güvenlik', 'genel sağlık sigortası',
                'işsizlik sigortası', 'iş kanunu', 'asgari ücret', 'kıdem tazminat', 'sendika', 'ticaret kanunu', 'amme alacak', 'muhasebe',
                'bağımsız denetim', 'kooperatif', 'çek kanunu', 'icra ve iflas'],
            // Uluslararası anlaşma onayları (çifte vergilendirme anlaşmaları dahil: Resmî Gazete'de ayrıca yayımlanır, sayısı çok)
            'dislama' => ['onaylanmasının uygun bulunduğuna'],
            'koru' => ['^bazı kanunlarda', '^bazı kanun ve', 'vergi kanunları ile bazı kanunlarda'],
            'kesin' => [],
            'haric_alanlar' => [],
            'not' => 'Tarih TBMM\'de kabul tarihidir, yürürlük tarihi değildir; kanun Resmî Gazete\'de yayımlanınca (ya da metninde yazan tarihte) yürürlüğe girer.',
        ],
        'resmi_gazete' => [
            'ad' => 'Resmî Gazete',
            'kisa' => 'Resmî Gazete',
            'kurum' => 'Resmî Gazete (vergi, SGK ve ticaret başlıkları)',
            // Günün fihristi; {Y}/{m}/{Ymd} çekim anında doldurulur
            'liste' => 'https://www.resmigazete.gov.tr/eskiler/{Y}/{m}/{Ymd}.htm',
            'tur' => 'resmi_gazete',
            'sayfa' => 'https://www.resmigazete.gov.tr/',
            'aktif' => false,
            'izin' => [],
            'dislama' => [],
            'koru' => [],
            'kesin' => [],
            'haric_alanlar' => [],
        ],
    ];

    /**
     * Mükerrer duyuruda hangi kaynağın kaydı kalır (önce gelen daha resmî): asıl düzenleyici kurum, aynı konuyu aktaran kurumdan önce.
     * Listede olmayan kaynak en sona düşer.
     */
    public const ONCELIK = ['resmi_gazete', 'tbmm', 'dijitalgib', 'sgk', 'hmb', 'ticaret', 'kgk', 'tcmb', 'tuik'];
    /** Başlık eşleşmesinde iki kaydın tarihleri arasındaki en büyük fark (gün). */
    public const MUKERRER_GUN = 3;
    /** Harf içeren sözcük sayısı bundan azsa başlık genel sayılır ("Basın Duyurusu 12.04.2026") ve yalnız bağlantıyla eşleşir. */
    public const MUKERRER_ASGARI_SOZCUK = 4;
    /** Bağlantı anahtarında atılan izleme parametreleri (utm_ ile başlayanlar ayrıca). */
    private const IZLEME_PARAMETRELERI = ['fbclid', 'gclid', 'msclkid', 'yclid', 'mc_cid', 'mc_eid', '_ga', 'igshid'];

    /** Kayıtlar bu kadar süre saklanır; daha eski tarihli kayıt hiç eklenmez. */
    public const SAKLAMA = '-2 years';
    public const BASLIK_AZAMI = 300;
    public const URL_AZAMI = 600;
    /** Bu kadar ardışık başarısız çekimden sonra kaynak panelde uyarı olarak görünür. */
    public const UYARI_ESIGI = 3;
    /** Son başarılı çekim bundan eskiyse (saat) gece çekimi çalışmıyor sayılır: cron eksik, kilit/günlük yazılamıyor ya da süreç başlamıyor. */
    public const BAYAT_SAAT = 48;
    private const SURUM_ANAHTARI = 'resmi_duyurular_surum';
    private const LISTE_TTL = 3600;

    /**
     * Ön yüzün kaynak süzgeci: yalnız çekilen kaynaklar. not: kaydın altında gösterilecek kısa açıklama (yoksa boş).
     * @return array<string, array{ad: string, kisa: string, kurum: string, sayfa: string, not: string}>
     */
    public static function kaynaklar(): array
    {
        $out = [];
        foreach (self::KAYNAKLAR as $kod => $k) {
            if ($k['aktif']) {
                $out[$kod] = ['ad' => $k['ad'], 'kisa' => $k['kisa'], 'kurum' => $k['kurum'], 'sayfa' => $k['sayfa'], 'not' => (string) ($k['not'] ?? '')];
            }
        }
        return $out;
    }

    /**
     * Kaynağın çekilecek adresleri (liste + ek_liste), yer tutucular $gun'e (Y-m-d) göre doldurulmuş: {Y}, {m}, {Ymd}; {dmY} ve
     * {dmY-N} (N gün öncesi) GG%2FAA%2FYYYY biçiminde (TBMM sorgusu).
     * @param array<string, mixed> $k
     * @return list<string>
     */
    public static function listeAdresleri(array $k, string $gun): array
    {
        $d = new \DateTimeImmutable($gun);
        $out = [];
        foreach (array_merge([(string) $k['liste']], array_values((array) ($k['ek_liste'] ?? []))) as $sablon) {
            $url = strtr((string) $sablon, ['{Y}' => $d->format('Y'), '{m}' => $d->format('m'), '{Ymd}' => $d->format('Ymd')]);
            $out[] = (string) preg_replace_callback('/\{dmY(?:-(\d{1,4}))?\}/', static fn (array $m): string =>
                rawurlencode((isset($m[1]) && $m[1] !== '' ? $d->modify('-' . (int) $m[1] . ' days') : $d)->format('d/m/Y')), $url);
        }
        return $out;
    }

    /**
     * Ön yüzdeki sabit bağlantı kartları; adresi güvenli resmî adres olmayan kart atlanır.
     * @return list<array{kod: string, kurum: string, url: string, metin: string, baglanti: string}>
     */
    public static function baglantiKartlari(): array
    {
        $out = [];
        foreach (self::BAGLANTI_KARTLARI as $kod => $k) {
            $url = self::guvenliUrl($k['url']);
            if ($url !== null) {
                $out[] = ['kod' => $kod, 'kurum' => $k['kurum'], 'url' => $url, 'metin' => $k['metin'], 'baglanti' => $k['baglanti']];
            }
        }
        return $out;
    }

    /**
     * Kaynağın süzgecine (Ayristirici::suz) bugün uymayan kayıtları siler. Süzgeç yalnız yeni çekimde uygulandığından, sözcük listesi
     * genişleyince önceden kaydedilmiş konu dışı kayıtlar da temizlenmiş olur; silinen kayıt sonraki çekimde süzgece takıldığı için
     * geri gelmez. Silinen kayıt sayısını döndürür (önbellek temizliği çağırana kalır).
     */
    public static function suzgeceUymayanlariSil(Database $db, string $kaynak): int
    {
        $k = self::KAYNAKLAR[$kaynak] ?? null;
        if ($k === null || ($k['izin'] === [] && $k['dislama'] === [] && $k['kesin'] === [] && $k['haric_alanlar'] === [])) {
            return 0;
        }
        $satirlar = $db->fetchAll('SELECT id, baslik, url FROM resmi_duyurular WHERE kaynak = ?', [$kaynak]);
        $kalan = array_flip(array_map(static fn (array $r): int => (int) $r['id'],
            \App\Core\ResmiDuyuru\Ayristirici::suz(array_map(static fn (array $r): array => ['id' => (int) $r['id'],
                'baslik' => (string) $r['baslik'], 'url' => (string) $r['url'], 'tarih' => null], $satirlar), $k)));
        $silinen = 0;
        foreach ($satirlar as $r) {
            if (!isset($kalan[(int) $r['id']])) {
                $silinen += $db->delete('resmi_duyurular', 'id = ?', [(int) $r['id']]);
            }
        }
        return $silinen;
    }

    /** Tam adlarla kurum metni bundan uzunsa kısa adlar kullanılır (sayfa açıklaması 160 karakter sınırına sığsın). */
    public const KURUM_METNI_AZAMI = 60;

    /**
     * Sayfa metinleri için çekilen kurumların adları: kisa = virgülle (başlık; "Hazine ve Maliye" içindeki "ve" ile karışmasın),
     * değilse "A, B ve C" — tam adlarla $azami karakteri aşarsa kısa adlarla ("SGK, HMB, … ve TBMM"). Kaynak listesi değişince metin
     * kendiliğinden uyar; çekilmeyen kurumun adı geçmez.
     */
    public static function kurumMetni(bool $kisa = false, int $azami = self::KURUM_METNI_AZAMI): string
    {
        $adlar = array_values(array_map(static fn (array $k): string => $kisa ? $k['kisa'] : $k['ad'], self::kaynaklar()));
        if ($kisa || count($adlar) < 2) {
            return implode(', ', $adlar);
        }
        $son = array_pop($adlar);
        $metin = implode(', ', $adlar) . ' ve ' . $son;
        if (mb_strlen($metin) > $azami) {
            $kisalar = array_values(array_map(static fn (array $k): string => $k['kisa'], self::kaynaklar()));
            $son = array_pop($kisalar);
            $metin = implode(', ', $kisalar) . ' ve ' . $son;
        }
        return $metin;
    }

    /**
     * Yayındaki (gizlenmemiş) kayıtlar, en yeniden eskiye. Tarih kaynaktan alınamadıysa sıralama ve gösterim bulunduğu gündür
     * (tarih_kaynakta = false; ön yüz bunu açıkça belirtmeli). Kaynağın ilk çekiminde bulunan tarihsiz kayıtlar (ilk_cekim) en sona
     * gelir: o gün listede duran eski duyurular da "bugün bulundu" sayılıp yeni duyuruların üstüne yığılmasın. Bilinmeyen kaynak kodu boş liste verir. Sonuç önbelleklidir;
     * kayıt eklenince/gizlenince onbellekTemizle() tüm sayfaları geçersiz kılar.
     *
     * @return array{kayitlar: list<array{id: int, kaynak: string, kaynak_adi: string, baslik: string, url: string,
     *   tarih: string, tarih_kaynakta: bool, bulundu: string, ilk_cekim: bool}>, toplam: int, sayfa: int, sayfa_sayisi: int, adet: int}
     */
    public static function liste(?string $kaynak, int $sayfa, int $adet = 30): array
    {
        $adet = max(1, min(100, $adet));
        $sayfa = max(1, $sayfa);
        $bos = ['kayitlar' => [], 'toplam' => 0, 'sayfa' => $sayfa, 'sayfa_sayisi' => 0, 'adet' => $adet];
        if ($kaynak !== null && $kaynak !== '' && !isset(self::KAYNAKLAR[$kaynak])) {
            return $bos;
        }
        $kaynak = $kaynak === '' ? null : $kaynak;
        $anahtar = 'resmi_duyurular_' . self::surum() . '_' . ($kaynak ?? 'tum') . '_' . $sayfa . '_' . $adet;
        $hazir = Cache::get($anahtar);
        if (is_array($hazir)) {
            return $hazir;
        }
        try {
            $db = Database::instance();
            $kosul = 'gizli = 0' . ($kaynak !== null ? ' AND kaynak = ?' : '');
            $p = $kaynak !== null ? [$kaynak] : [];
            $toplam = (int) $db->value('SELECT COUNT(*) FROM resmi_duyurular WHERE ' . $kosul, $p);
            $satirlar = $db->fetchAll('SELECT id, kaynak, baslik, url, yayim_tarihi, bulundu, ilk_cekim FROM resmi_duyurular WHERE ' . $kosul
                . ' ORDER BY ilk_cekim ASC, COALESCE(yayim_tarihi, ' . self::gunIfadesi($db) . ') DESC, id DESC LIMIT ' . $adet . ' OFFSET ' . (($sayfa - 1) * $adet), $p);
        } catch (\Throwable) {
            return $bos; // tablo yoksa (migration öncesi) sayfa boş liste gösterir
        }
        $kayitlar = [];
        foreach ($satirlar as $r) {
            $tarih = $r['yayim_tarihi'] !== null ? substr((string) $r['yayim_tarihi'], 0, 10) : substr((string) $r['bulundu'], 0, 10);
            $kayitlar[] = ['id' => (int) $r['id'], 'kaynak' => (string) $r['kaynak'],
                'kaynak_adi' => self::KAYNAKLAR[$r['kaynak']]['ad'] ?? (string) $r['kaynak'], 'baslik' => (string) $r['baslik'],
                'url' => (string) $r['url'], 'tarih' => $tarih, 'tarih_kaynakta' => $r['yayim_tarihi'] !== null,
                'bulundu' => (string) $r['bulundu'], 'ilk_cekim' => (int) $r['ilk_cekim'] === 1];
        }
        $out = ['kayitlar' => $kayitlar, 'toplam' => $toplam, 'sayfa' => $sayfa, 'sayfa_sayisi' => (int) ceil($toplam / $adet), 'adet' => $adet];
        Cache::set($anahtar, $out, self::LISTE_TTL);
        return $out;
    }

    /**
     * Tüm liste önbelleğini geçersiz kılar: sürüm anahtarı değişir (o an okunmakta olan eski sayfa yeni sürümle karışmaz), eski
     * sürümlerin dosyaları silinir (sayfa × kaynak sayısı kadar dosya birikmesin).
     */
    public static function onbellekTemizle(): void
    {
        $yeni = bin2hex(random_bytes(4));
        Cache::set(self::SURUM_ANAHTARI, $yeni, 0);
        foreach (glob(Cache::klasor() . '/resmi_duyurular_*.cache.php') ?: [] as $f) {
            if (!str_starts_with(basename($f), 'resmi_duyurular_' . $yeni . '_') && basename($f) !== self::SURUM_ANAHTARI . '.cache.php') {
                @unlink($f);
            }
        }
    }

    private static function surum(): string
    {
        $s = Cache::get(self::SURUM_ANAHTARI);
        if (!is_string($s) || $s === '') {
            $s = bin2hex(random_bytes(4));
            Cache::set(self::SURUM_ANAHTARI, $s, 0);
        }
        return $s;
    }

    private static function gunIfadesi(Database $db): string
    {
        return $db->driver() === 'sqlite' ? 'date(bulundu)' : 'DATE(bulundu)';
    }

    /**
     * Adres güvenli bir resmî kurum adresi mi? https, kullanıcı bilgisi yok, port yok ya da 443, ana makine alan adı (IP değil) ve
     * ".gov.tr" ile bitiyor. Göreli adres $taban'a göre çözülür. Uygunsa ana makinesi küçük harfe çevrilmiş adres, değilse null.
     */
    public static function guvenliUrl(string $url, ?string $taban = null): ?string
    {
        $url = trim(html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($url === '' || preg_match('/[\x00-\x20\x7f"<>\\\\]/', $url)) {
            return null;
        }
        if ($taban !== null && !preg_match('#^[a-z][a-z0-9+.-]*:#i', $url)) {
            $tb = parse_url($taban);
            if (!is_array($tb) || !isset($tb['scheme'], $tb['host'])) {
                return null;
            }
            if (str_starts_with($url, '//')) {
                $url = 'https:' . $url;
            } elseif (str_starts_with($url, '/')) {
                $url = 'https://' . $tb['host'] . $url;
            } else {
                $dizin = isset($tb['path']) ? substr($tb['path'], 0, (int) strrpos($tb['path'], '/') + 1) : '/';
                $url = 'https://' . $tb['host'] . ($dizin === '' ? '/' : $dizin) . $url;
            }
        }
        if (strlen($url) > self::URL_AZAMI) {
            return null;
        }
        $p = parse_url($url);
        if (!is_array($p) || !isset($p['scheme'], $p['host']) || strtolower($p['scheme']) !== 'https'
            || isset($p['user']) || isset($p['pass']) || (isset($p['port']) && (int) $p['port'] !== 443)) {
            return null;
        }
        $host = strtolower($p['host']);
        if (filter_var($host, FILTER_VALIDATE_IP) !== false || !str_ends_with($host, '.gov.tr')
            || !preg_match('/^[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)+$/', $host)) {
            return null;
        }
        return 'https://' . $host . ($p['path'] ?? '/') . (isset($p['query']) ? '?' . $p['query'] : '') . (isset($p['fragment']) ? '#' . $p['fragment'] : '');
    }

    /** Başlık metni: etiketler ve varlıklar çözülür, Unicode NFC'ye getirilir, boşluklar teke iner, en çok BASLIK_AZAMI karakter. */
    public static function temizBaslik(string $s): string
    {
        $s = html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        // Ayrışık yazılmış harf ("O" + birleşik iki nokta) süzgeç sözcükleriyle eşleşmez; intl yoksa olduğu gibi kalır
        if (class_exists(\Normalizer::class)) {
            $s = \Normalizer::normalize($s, \Normalizer::FORM_C) ?: $s;
        }
        $s = (string) preg_replace('/[\p{Cc}\p{Z}\x{200B}-\x{200D}\x{FEFF}]+/u', ' ', $s);
        $s = trim($s);
        return mb_strlen($s) > self::BASLIK_AZAMI ? rtrim(mb_substr($s, 0, self::BASLIK_AZAMI - 1)) . '…' : $s;
    }

    /** Tekrar kayıt anahtarı: bağlantının urlAnahtar() biçiminin SHA-256 özeti (aynı sayfanın farklı yazılışları aynı özeti verir). */
    public static function urlOzet(string $url): string
    {
        return hash('sha256', self::urlAnahtar($url));
    }

    /**
     * Bağlantının karşılaştırma biçimi (yalnız tekrar denetimi için; saklanan ve gösterilen bağlantı kurumun yazdığı gibi kalır):
     * şema yok sayılır (http = https), ana makine küçük harf ve baştaki "www." atılır, 443 portu atılır; yol yüzde-kodu çözülüp
     * Unicode NFC'ye getirilerek yeniden kodlanır (kurumlar "Ö"yü bazen %C3%96, bazen O + birleşik iki nokta %CC%88 diye yazar) ve
     * sondaki "/" atılır; utm_* ve bilinen izleme parametreleri atılır, kalanlar sıralanır; adres parçası (#…) atılır — yalnız "/"
     * içeren parça (istemci yönlendirmeli sitede sayfanın kimliği, ör. dijital.gib.gov.tr/duyurular#4/abc) kalır. İdempotenttir.
     */
    public static function urlAnahtar(string $url): string
    {
        $p = parse_url(trim($url));
        if (!is_array($p) || !isset($p['host'])) {
            return trim($url);
        }
        $host = strtolower($p['host']);
        if (str_starts_with($host, 'www.')) {
            $host = substr($host, 4);
        }
        $yol = self::kodNormal($p['path'] ?? '', '/');
        $yol = rtrim($yol, '/');
        $sorgu = '';
        if (isset($p['query']) && $p['query'] !== '') {
            $parcalar = [];
            foreach (explode('&', $p['query']) as $ciftHam) {
                if ($ciftHam === '') {
                    continue;
                }
                [$ad, $deger] = array_pad(explode('=', $ciftHam, 2), 2, null);
                $ad = self::kodNormal((string) $ad, '');
                $adKucuk = strtolower(rawurldecode($ad));
                if (str_starts_with($adKucuk, 'utm_') || in_array($adKucuk, self::IZLEME_PARAMETRELERI, true)) {
                    continue;
                }
                $parcalar[] = $ad . ($deger !== null ? '=' . self::kodNormal($deger, '') : '');
            }
            sort($parcalar, SORT_STRING);
            $sorgu = $parcalar !== [] ? '?' . implode('&', $parcalar) : '';
        }
        $parca = '';
        if (isset($p['fragment']) && str_contains($p['fragment'], '/')) {
            $parca = '#' . self::kodNormal($p['fragment'], '/');
        }
        return $host . ($yol === '' ? '/' : $yol) . $sorgu . $parca;
    }

    /** Yüzde-kodlu metni çözüp NFC'ye getirerek tek biçimde yeniden kodlar; $koru'daki ayraç kodlanmaz. "+" boşluk sayılır. */
    private static function kodNormal(string $s, string $koru): string
    {
        $parcalar = $koru !== '' ? explode($koru, $s) : [$s];
        foreach ($parcalar as $i => $x) {
            $x = rawurldecode(str_replace('+', '%20', $x));
            if (class_exists(\Normalizer::class) && mb_check_encoding($x, 'UTF-8')) {
                $x = \Normalizer::normalize($x, \Normalizer::FORM_C) ?: $x;
            }
            $parcalar[$i] = rawurlencode($x);
        }
        return implode($koru, $parcalar);
    }

    /**
     * Başlığın karşılaştırma biçimi: Türkçe küçük harf (ı = i), harf ve rakam dışı her şey boşluk, boşluklar teke. Harf içeren sözcük sayısı
     * MUKERRER_ASGARI_SOZCUK'tan azsa null (genel başlık; yalnız bağlantıyla eşleşir).
     */
    public static function baslikAnahtar(string $baslik): ?string
    {
        $s = self::temizBaslik($baslik);
        // "ı" ile "i" aynı sayılır: büyük harfli başlıkta İ yerine I yazılması (VERGI → "vergı") eşleşmeyi bozmasın
        $s = str_replace('ı', 'i', \App\Core\ResmiDuyuru\Ayristirici::kucuk($s));
        $s = trim((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', $s));
        $harfli = count(array_filter(explode(' ', $s), static fn (string $w): bool => (bool) preg_match('/\p{L}/u', $w)));
        return $harfli < self::MUKERRER_ASGARI_SOZCUK ? null : $s;
    }

    /** Kaynağın ONCELIK'teki sırası (küçük = daha resmî). */
    public static function oncelik(string $kaynak): int
    {
        $i = array_search($kaynak, self::ONCELIK, true);
        return $i === false ? count(self::ONCELIK) : (int) $i;
    }

    /**
     * Aynı duyurunun başka bir kaydı: normalleştirilmiş başlığı aynı ve tarihi (tarih yoksa bulunduğu gün) ±MUKERRER_GUN içinde olan
     * kayıt (kaynak fark etmez). Genel başlıkta (baslikAnahtar null) aranmaz.
     * @return array{id: int, kaynak: string, gizli: int}|null
     */
    private static function baslikEsi(Database $db, string $baslik, string $gun, ?int $haric = null): ?array
    {
        $anahtar = self::baslikAnahtar($baslik);
        if ($anahtar === null) {
            return null;
        }
        $d = new \DateTimeImmutable($gun);
        $gunIfade = 'COALESCE(yayim_tarihi, ' . self::gunIfadesi($db) . ')';
        $satirlar = $db->fetchAll('SELECT id, kaynak, baslik, gizli FROM resmi_duyurular WHERE ' . $gunIfade . ' BETWEEN ? AND ?'
            . ($haric !== null ? ' AND id <> ?' : '') . ' ORDER BY id',
            array_merge([$d->modify('-' . self::MUKERRER_GUN . ' days')->format('Y-m-d'), $d->modify('+' . self::MUKERRER_GUN . ' days')->format('Y-m-d')],
                $haric !== null ? [$haric] : []));
        foreach ($satirlar as $r) {
            if (self::baslikAnahtar((string) $r['baslik']) === $anahtar) {
                return ['id' => (int) $r['id'], 'kaynak' => (string) $r['kaynak'], 'gizli' => (int) $r['gizli']];
            }
        }
        return null;
    }

    /**
     * Ayrıştırılmış kayıtları ekler; var olan (aynı bağlantı, urlAnahtar ile), güvensiz bağlantılı, boş başlıklı ve saklama süresinden
     * eski kayıtlar atlanır. Eklenen kayıt sayısını döndürür. $ilkCekim: kaynağın ilk başarılı çekimi; bu çekimdeki tarihsiz kayıtlar
     * ilk_cekim = 1 işaretlenir (bkz. liste()).
     *
     * Mükerrer duyuru kayıt anında engellenir (listede gizlenmez): aynı bağlantının başka yazılışı ya da baslikEsi() eşleşmesi. Eş
     * kayıt aynı ya da daha resmî kaynaktansa yeni kayıt eklenmez; yeni kayıt daha resmî kaynaktansa (ONCELIK) eski kaydın yerine geçer
     * (paneldeki gizli işareti korunur). Kayıtta engellemenin nedeni: liste, sayım, sayfalama ve önbellek tek tabloya dayanır; panel
     * ziyaretçinin gördüğünün aynısını gösterir. Yanlış birleştirmeyi önlemek için eşleşme dardır (tam başlık, ±MUKERRER_GUN gün,
     * genel başlık hariç). $sayac['mukerrer']: bu yolla eklenmeyen ya da yerine geçen kayıt sayısı.
     * @param list<array{baslik: string, url: string, tarih: ?string}> $kayitlar
     * @param array<string, int> $sayac
     */
    public static function kaydet(Database $db, string $kaynak, array $kayitlar, ?string $simdi = null, bool $ilkCekim = false, array &$sayac = []): int
    {
        $sayac['mukerrer'] ??= 0;
        if (!isset(self::KAYNAKLAR[$kaynak])) {
            throw new \InvalidArgumentException('Bilinmeyen kaynak: ' . $kaynak);
        }
        $simdi ??= Database::now();
        $esik = (new \DateTimeImmutable($simdi))->modify(self::SAKLAMA)->format('Y-m-d');
        $yarin = (new \DateTimeImmutable($simdi))->modify('+1 day')->format('Y-m-d');
        $eklenen = 0;
        foreach ($kayitlar as $k) {
            $url = self::guvenliUrl((string) ($k['url'] ?? ''));
            $baslik = self::temizBaslik((string) ($k['baslik'] ?? ''));
            if ($url === null || $baslik === '') {
                continue;
            }
            $tarih = self::gecerliTarih($k['tarih'] ?? null);
            if ($tarih !== null && $tarih > $yarin) {
                $tarih = null; // ileri tarih kaynağın hatasıdır; bulunduğu gün gösterilir
            }
            if (($tarih ?? substr($simdi, 0, 10)) < $esik) {
                continue;
            }
            $ozet = self::urlOzet($url);
            $var = $db->value('SELECT url FROM resmi_duyurular WHERE url_ozet = ?', [$ozet]);
            if ($var !== null && $var !== false) {
                if ((string) $var !== $url) {
                    $sayac['mukerrer']++;
                }
                continue;
            }
            $gizli = 0;
            $es = self::baslikEsi($db, $baslik, $tarih ?? substr($simdi, 0, 10));
            if ($es !== null) {
                $sayac['mukerrer']++;
                if (self::oncelik($kaynak) >= self::oncelik($es['kaynak'])) {
                    continue;
                }
                $db->delete('resmi_duyurular', 'id = ?', [$es['id']]);
                $gizli = $es['gizli'];
            }
            try {
                $db->insert('resmi_duyurular', ['kaynak' => $kaynak, 'baslik' => $baslik, 'url' => $url, 'url_ozet' => $ozet,
                    'yayim_tarihi' => $tarih, 'bulundu' => $simdi, 'ilk_cekim' => $ilkCekim && $tarih === null ? 1 : 0, 'gizli' => $gizli]);
                $eklenen++;
            } catch (\PDOException) {
                // Eşzamanlı ekleme benzersiz anahtara takıldı: kayıt zaten var
            }
        }
        return $eklenen;
    }

    /**
     * Var olan kayıtlardaki mükerrerleri temizler (bağlantı özetinin urlAnahtar'a geçişi ve başlık eşleşmesi öncesinden kalanlar):
     * url_ozet yeniden hesaplanır, aynı özete düşen kayıtlardan ve baslikEsi() eşleşen kayıtlardan yalnız en resmî kaynağın en eski
     * kaydı kalır. Silinen kayıt sayısını döndürür. İdempotent.
     */
    public static function mukerrerleriTemizle(Database $db): int
    {
        $satirlar = $db->fetchAll('SELECT id, kaynak, baslik, url, url_ozet, yayim_tarihi, bulundu, gizli FROM resmi_duyurular ORDER BY id');
        usort($satirlar, static fn (array $a, array $b): int => [self::oncelik((string) $a['kaynak']), (int) $a['id']]
            <=> [self::oncelik((string) $b['kaynak']), (int) $b['id']]);
        $silinen = 0;
        $tutulan = [];
        $guncelle = [];
        $silinenId = [];
        foreach ($satirlar as $r) {
            $ozet = self::urlOzet((string) $r['url']);
            if (isset($tutulan[$ozet])) {
                $silinen += $db->delete('resmi_duyurular', 'id = ?', [(int) $r['id']]);
                $silinenId[(int) $r['id']] = true;
                continue;
            }
            $tutulan[$ozet] = true;
            if ($ozet !== (string) $r['url_ozet']) {
                $guncelle[(int) $r['id']] = $ozet;
            }
        }
        foreach ($guncelle as $id => $ozet) {
            $db->update('resmi_duyurular', ['url_ozet' => $ozet], 'id = :id', ['id' => $id]);
        }
        $kalan = [];
        foreach ($satirlar as $r) {
            if (isset($silinenId[(int) $r['id']])) {
                continue;
            }
            $anahtar = self::baslikAnahtar((string) $r['baslik']);
            $gun = $r['yayim_tarihi'] !== null ? substr((string) $r['yayim_tarihi'], 0, 10) : substr((string) $r['bulundu'], 0, 10);
            if ($anahtar !== null) {
                $es = false;
                foreach ($kalan[$anahtar] ?? [] as $g) {
                    if (abs((int) ((strtotime($g) - strtotime($gun)) / 86400)) <= self::MUKERRER_GUN) {
                        $es = true;
                        break;
                    }
                }
                if ($es) {
                    $silinen += $db->delete('resmi_duyurular', 'id = ?', [(int) $r['id']]);
                    continue;
                }
                $kalan[$anahtar][] = $gun;
            }
        }
        return $silinen;
    }

    /** Saklama süresinden eski kayıtları siler (tarih yoksa bulunduğu gün esas). */
    public static function eskileriSil(Database $db, ?string $simdi = null): int
    {
        $esik = (new \DateTimeImmutable($simdi ?? Database::now()))->modify(self::SAKLAMA)->format('Y-m-d');
        return $db->delete('resmi_duyurular', '(yayim_tarihi IS NOT NULL AND yayim_tarihi < ?) OR (yayim_tarihi IS NULL AND bulundu < ?)',
            [$esik, $esik . ' 00:00:00']);
    }

    public static function gecerliTarih(mixed $t): ?string
    {
        if (!is_string($t) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $t, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return null;
        }
        return $t;
    }

    /**
     * Panel: her kaynağın son durumu (tabloda satırı olmayan kaynak hiç çekilmemiştir). bayat: son başarılı çekim BAYAT_SAAT'ten eski
     * (ya da hiç başarı yokken ilk deneme o kadar eski) — hata sayacı artmadan sessizce duran çekimi de yakalar.
     * @return array<string, array{ad: string, aktif: bool, son_deneme: ?string, son_basari: ?string, ardisik_hata: int, son_hata: string,
     *   kayit_sayisi: int, bayat: bool, uyari: bool}>
     */
    public static function durumlar(Database $db, ?string $simdi = null): array
    {
        $esik = (new \DateTimeImmutable($simdi ?? Database::now()))->modify('-' . self::BAYAT_SAAT . ' hours')->format('Y-m-d H:i:s');
        $satir = [];
        try {
            foreach ($db->fetchAll('SELECT * FROM resmi_duyuru_kaynak') as $r) {
                $satir[(string) $r['kaynak']] = $r;
            }
        } catch (\Throwable) {
        }
        $out = [];
        foreach (self::KAYNAKLAR as $kod => $k) {
            $r = $satir[$kod] ?? [];
            $hata = (int) ($r['ardisik_hata'] ?? 0);
            $basari = isset($r['son_basari']) ? (string) $r['son_basari'] : null;
            $deneme = isset($r['son_deneme']) ? (string) $r['son_deneme'] : null;
            $bayat = $k['aktif'] && ($basari !== null ? $basari < $esik : ($deneme !== null && $deneme < $esik));
            $out[$kod] = ['ad' => $k['ad'], 'aktif' => $k['aktif'], 'son_deneme' => $deneme, 'son_basari' => $basari,
                'ardisik_hata' => $hata, 'son_hata' => (string) ($r['son_hata'] ?? ''), 'kayit_sayisi' => (int) ($r['kayit_sayisi'] ?? 0),
                'bayat' => $bayat, 'uyari' => $k['aktif'] && ($hata >= self::UYARI_ESIGI || $bayat)];
        }
        return $out;
    }

    /** Son çekim denemesi (herhangi bir kaynak; panelin "Şimdi çek" bekleme süresi için) ya da null. */
    public static function sonDeneme(Database $db): ?string
    {
        try {
            $v = $db->value('SELECT MAX(son_deneme) FROM resmi_duyuru_kaynak');
        } catch (\Throwable) {
            return null;
        }
        return $v !== null && $v !== false ? (string) $v : null;
    }

    /**
     * Gece çekimini sessizce durduran dosya sorunları: kilit ya da günlük dosyası bu süreçce yazılamıyor (ör. betik root ile elle
     * çalıştırılmış). Görünen yollar.
     * @return string[]
     */
    public static function dosyaSorunlari(): array
    {
        return \App\Core\Guncelleme\Kilit::sorunlar([\App\Core\ResmiDuyuru\Toplayici::KILIT], ['duyurular.log']);
    }
}
