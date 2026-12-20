<?php
declare(strict_types=1);

/**
 * Resmî kurum duyuruları (App\Core\Duyurular, App\Core\ResmiDuyuru): ayrıştırıcılar kaydedilmiş örnek sayfalarla (dev/tests/veri/duyuru,
 * Resmî Gazete için dev/tests/og-rg-fikstur), .gov.tr dışı / https olmayan bağlantı reddi, yönlendirme sınırı, tekrar kayıt yok,
 * 2 yıldan eski kayıt silme ve eklenmeme, hata sayacı (bir kaynağın hatası diğerini durdurmaz, boş liste hata), kilit, ön yüz listesi
 * (gizli kayıt yok, sıralama, sayfalama, önbellek temizliği), kaynak süzgeci (Türkçe büyük/küçük harf, koru listesi, gerçek başlıklar,
 * süzgeç öncesinden kalan kayıtların temizliği), panel uçları (yetki, CSRF, gizle/göster).
 * Ağa çıkmaz: istemcinin gonder()'i ezilir. dev/test-araclar.php yükler ($eq).
 */

use App\Core\Config;
use App\Core\Database;
use App\Core\Duyurular;
use App\Core\Guncelleme\IstemciHatasi;
use App\Core\Guncelleme\Kilit;
use App\Core\Guncelleme\Yanit;
use App\Core\ResmiDuyuru\Ayristirici;
use App\Core\ResmiDuyuru\Istemci;
use App\Core\ResmiDuyuru\Toplayici;

if (!Config::isTest()) {
    return;
}
$db = Database::instance();
$veri = __DIR__ . '/veri/duyuru/';
$rdTemizle = static function () use ($db): void {
    $db->query('DELETE FROM resmi_duyurular');
    $db->query('DELETE FROM resmi_duyuru_kaynak');
    Duyurular::onbellekTemizle();
};

/** Sahte istemci: adres → [durum, gövde, başlıklar] ya da IstemciHatasi; istenen adresler (POST'ta gövdesi de) kaydedilir. */
$sahte = static function (array $yanitlar): Istemci {
    return new class ($yanitlar) extends Istemci {
        /** @var list<string> */
        public array $istenen = [];
        /** @var array<string, string> */
        public array $sonBasliklar = [];

        public function __construct(private array $yanitlar)
        {
        }

        protected function gonder(string $url, array $basliklar, int $zamanAsimi): Yanit
        {
            $this->istenen[] = $url;
            $this->sonBasliklar = $basliklar;
            $y = $this->yanitlar[$url] ?? null;
            if ($y === null) {
                throw new IstemciHatasi('Bağlantı hatası (test: ' . $url . ').');
            }
            return new Yanit($y[0], $y[1], $y[2] ?? [], $url);
        }

        /** @var list<array{url: string, govde: string, basliklar: array<string, string>}> */
        public array $postlar = [];

        protected function gonderPost(string $url, string $govde, array $basliklar, int $zamanAsimi): Yanit
        {
            $this->postlar[] = ['url' => $url, 'govde' => $govde, 'basliklar' => $basliklar];
            return $this->gonder($url, $basliklar, $zamanAsimi);
        }
    };
};

$rdTemizle();
try {
    // ---------------------------------------------------------------- adres denetimi
    $eq('resmi duyuru: guvenliUrl yalnız https + .gov.tr', [
        Duyurular::guvenliUrl('https://www.sgk.gov.tr/duyuru/detay/x'),
        Duyurular::guvenliUrl('https://WWW.HMB.GOV.TR/duyuru/a?b=1'),
        Duyurular::guvenliUrl('http://www.sgk.gov.tr/x'),
        Duyurular::guvenliUrl('https://sgk.gov.tr.evil.com/x'),
        Duyurular::guvenliUrl('https://evilgov.tr/x'),
        Duyurular::guvenliUrl('https://gov.tr/x'),
        Duyurular::guvenliUrl('https://user:pw@www.sgk.gov.tr/x'),
        Duyurular::guvenliUrl('https://www.sgk.gov.tr:8443/x'),
        Duyurular::guvenliUrl('javascript:alert(1)'),
        Duyurular::guvenliUrl('https://212.174.186.1/x'),
        Duyurular::guvenliUrl("https://www.sgk.gov.tr/x\" onclick=\"y"),
        Duyurular::guvenliUrl('/duyuru/detay/y', 'https://www.sgk.gov.tr/duyuru'),
        Duyurular::guvenliUrl('//tagm.ticaret.gov.tr/h', 'https://ticaret.gov.tr/duyurular'),
        Duyurular::guvenliUrl('//evil.com/h', 'https://ticaret.gov.tr/duyurular'),
    ], ['https://www.sgk.gov.tr/duyuru/detay/x', 'https://www.hmb.gov.tr/duyuru/a?b=1', null, null, null, null, null, null, null, null, null,
        'https://www.sgk.gov.tr/duyuru/detay/y', 'https://tagm.ticaret.gov.tr/h', null]);
    $eq('resmi duyuru: tüm kaynak adresleri https + .gov.tr', array_values(array_filter(Duyurular::KAYNAKLAR,
        static fn ($k) => in_array(null, array_map(static fn ($u) => Duyurular::guvenliUrl($u), Duyurular::listeAdresleri($k, '2026-12-15')), true)
            || Duyurular::guvenliUrl($k['sayfa']) === null)), []);
    $eq('resmi duyuru: liste adresleri (ek liste, TBMM tarih aralığı GG/AA/YYYY, RG günü)', [
        Duyurular::listeAdresleri(Duyurular::KAYNAKLAR['kgk'], '2026-12-15'),
        Duyurular::listeAdresleri(Duyurular::KAYNAKLAR['tbmm'], '2026-12-16'),
        Duyurular::listeAdresleri(Duyurular::KAYNAKLAR['resmi_gazete'], '2026-03-05'),
    ], [['https://www.kgk.gov.tr/Assignments/2/0/Son-Yay%C4%B1mlananlar', 'https://www.kgk.gov.tr/Assignments/1/0/Duyurular-'],
        ['https://www.tbmm.gov.tr/Yasama/Kanun-Sorgu-Sonuc-Sayfa?draw=1&start=0&length=50&KanunKabuluBaslangicTarihi=19%2F06%2F2026&KanunKabuluBitisTarihi=16%2F12%2F2026'],
        ['https://www.resmigazete.gov.tr/eskiler/2026/03/20260305.htm']]);
    $eq('resmi duyuru: yeni kaynakların alan adları .gov.tr ve istemcinin izin kökünde', array_map(static fn ($k) => [parse_url($k['liste'], PHP_URL_HOST),
        (new Istemci())->dogrula(Duyurular::listeAdresleri($k, '2026-12-15')[0])],
        array_intersect_key(Duyurular::KAYNAKLAR, array_flip(['kgk', 'tcmb', 'tuik', 'tbmm']))), [
        'kgk' => ['www.kgk.gov.tr', 'gov.tr'], 'tcmb' => ['www.tcmb.gov.tr', 'gov.tr'], 'tuik' => ['veriportali.tuik.gov.tr', 'gov.tr'],
        'tbmm' => ['www.tbmm.gov.tr', 'gov.tr']]);
    $eq('resmi duyuru: ek başlık yalnız TÜİK ve Dijital VD tanımında (X-Requested-With yalnız TÜİK); TBMM notu kaynaklar()\'da', [
        array_keys(array_filter(Duyurular::KAYNAKLAR, static fn ($k) => !empty($k['basliklar']))),
        (Duyurular::KAYNAKLAR['tuik']['basliklar']['X-Requested-With'] ?? '') . '|' . (Duyurular::KAYNAKLAR['dijitalgib']['basliklar']['X-Requested-With'] ?? ''),
        str_contains(Duyurular::kaynaklar()['tbmm']['not'], 'yürürlük tarihi değildir'), Duyurular::kaynaklar()['sgk']['not'],
    ], [['dijitalgib', 'tuik'], 'XMLHttpRequest|', true, '']);
    $eq('resmi duyuru: başlık temizliği', Duyurular::temizBaslik("  <b>Vergi</b>&nbsp;&amp;\n\t Harç&#8217;lar  "), 'Vergi & Harç’lar');
    $eq('resmi duyuru: kaynaklar() yalnız aktifler', array_keys(Duyurular::kaynaklar()), ['dijitalgib', 'sgk', 'hmb', 'ticaret', 'kgk', 'tcmb', 'tuik', 'tbmm']);
    $eq('resmi duyuru: kurum metni çekilen kaynaklardan; uzun tam liste kısa adlarla', [Duyurular::kurumMetni(true), Duyurular::kurumMetni(),
        Duyurular::kurumMetni(false, PHP_INT_MAX)],
        ['GİB, SGK, HMB, Ticaret, KGK, TCMB, TÜİK, TBMM', 'GİB, SGK, HMB, Ticaret, KGK, TCMB, TÜİK ve TBMM',
            'GİB (Dijital Vergi Dairesi), SGK, Hazine ve Maliye Bakanlığı, Ticaret Bakanlığı, KGK, TCMB, TÜİK ve TBMM']);
    $eq('resmi duyuru: dışlama sözcüğü olan her kaynakta koru listesi; sözcükler küçük harf, kısa tuzak parçası yok', [
        array_keys(array_filter(Duyurular::KAYNAKLAR, static fn ($k) => $k['dislama'] !== [])),
        array_keys(array_filter(Duyurular::KAYNAKLAR, static fn ($k) => $k['dislama'] !== [] && $k['koru'] === [])),
        array_values(array_filter(array_merge(...array_map(static fn ($k) => array_merge($k['dislama'], $k['koru'], $k['kesin']), array_values(Duyurular::KAYNAKLAR))),
            static fn ($w) => $w !== Ayristirici::kucuk($w) || in_array($w, ['anma', 'kura', 'alım', 'alımı', 'personel', 'liste'], true))),
    ], [['dijitalgib', 'sgk', 'hmb', 'ticaret', 'kgk', 'tcmb', 'tbmm'], [], []]);
    $eq('resmi duyuru: Türkçe küçük harf (I → ı, İ → i, ayrışık İ, kaynakta küçültülmüş i̇)', array_map([Ayristirici::class, 'kucuk'],
        ['SINAV', 'İHALE', 'ISPARTA İLİ', "I\u{0307}HALE", "i\u{0307}hale", 'Atama İşlemleri', 'ŞİMŞEK ÖDÜLÜ', 'Iğdır']),
        ['sınav', 'ihale', 'ısparta ili', 'ihale', 'ihale', 'atama işlemleri', 'şimşek ödülü', 'ığdır']);
    $eq('resmi duyuru: Türkçe ay adı (büyük harf, I/İ, kısaltma)', array_map([Ayristirici::class, 'ayNo'], ['Aralık', 'MAYIS', 'NİSAN', 'ŞUBAT', 'Oca', 'ağu.', 'EYLÜL', 'Mart', 'xyz', '']),
        [12, 5, 4, 2, 1, 8, 9, 3, 0, 0]);
    $sgkBuyuk = str_replace('<div class="date-month self-center mb-0">Aral&#x131;k</div>', '<div class="date-month self-center mb-0">ARALIK</div>',
        (string) file_get_contents($veri . 'sgk-duyuru.html'));
    $eq('resmi duyuru: SGK büyük harfli ay adında tarih kaybolmaz', array_column(Ayristirici::sgk($sgkBuyuk, 'https://www.sgk.gov.tr/duyuru'), 'tarih'),
        ['2026-12-10', '2026-12-09', '2026-12-04', '2026-12-03']);
    $suzOrnek = [['baslik' => 'Vergi borçlarına tecil', 'url' => 'https://ticaret.gov.tr/a', 'tarih' => null],
        ['baslik' => 'PERSONEL ALIM İLANI', 'url' => 'https://ticaret.gov.tr/b', 'tarih' => null],
        ['baslik' => 'Sohbet toplantısı', 'url' => 'https://tagm.ticaret.gov.tr/c', 'tarih' => null],
        ['baslik' => 'Sınav sonucu', 'url' => 'https://personel.ticaret.gov.tr/d', 'tarih' => null]];
    $eq('resmi duyuru: kaynak süzgeci (izin, dışlama Türkçe büyük harfte, alt alan adı)', [
        count(Ayristirici::suz($suzOrnek, Duyurular::KAYNAKLAR['ticaret'])),
        array_column(Ayristirici::suz($suzOrnek, ['dislama' => ['alım ilanı'], 'haric_alanlar' => ['tagm.ticaret.gov.tr', 'personel.ticaret.gov.tr']]), 'url'),
        array_column(Ayristirici::suz($suzOrnek, ['izin' => ['VERGİ']]), 'url'),
    ], [1, ['https://ticaret.gov.tr/a'], ['https://ticaret.gov.tr/a']]);
    $eq('resmi duyuru: dışlama büyük harfli ve noktalı İ\'li başlıkta da tutar; koru sözcüğü dışlamayı aşar; ek alan korunur', [
        array_column(Ayristirici::suz([
            ['id' => 1, 'baslik' => 'SOSYAL GÜVENLİK DENETMEN YARDIMCILIĞI GİRİŞ SINAVI', 'url' => 'https://www.sgk.gov.tr/1', 'tarih' => null],
            ['id' => 2, 'baslik' => 'İHALE İLANI', 'url' => 'https://www.sgk.gov.tr/2', 'tarih' => null],
            ['id' => 3, 'baslik' => 'İşveren ihale ilanı değil: prim teşviki duyurusu', 'url' => 'https://www.sgk.gov.tr/3', 'tarih' => null],
        ], Duyurular::KAYNAKLAR['sgk']), 'id'),
        array_column(Ayristirici::suz([['baslik' => 'İhale kararlarında damga vergisi', 'url' => 'https://www.hmb.gov.tr/a', 'tarih' => null]],
            Duyurular::KAYNAKLAR['hmb']), 'url'),
    ], [[3], ['https://www.hmb.gov.tr/a']]);

    // Gerçek başlıklar (kurum sitelerinden): konu dışı olanlar elenir, vergi/sigorta konuluları ve şüpheliler kalır
    $gercek = [
        'sgk' => [
            'Sosyal Güvenlik Denetmen Yardımcısı Yedek Sırada Başarılı Olan Adayların Atama İşlemlerine İlişkin Duyuru' => false,
            'Sosyal Güvenlik Denetmen Yardımcılığı Giriş Sınavı Sonuçlarına İlişkin Duyuru' => false,
            'Görevde Yükselme Yazılı Sınavına Katılmaya Hak Kazanan Personele İlişkin Duyuru' => false,
            'Sağlık Bakanlığınca 3359 Sayılı Sağlık Hizmetleri Temel Kanunu’nun Ek 1’inci Maddesi Gereği 2026 Yılı 3. Dönem İlk Defa ve Yeniden Kurumumuza Yerleşen Adaylardan İstenilen Belgelere İlişkin Duyuru' => false,
            'Fatura ve Eki Belgelerin İş ve İşlemleri' => true,
            'Bedeli Ödenecek İlaçlar Listesinde Yapılan Düzenlemeler Hakkında Duyuru 2026/48' => true,
            'Türkiye - Almanya Danışma Günleri, Adana, 01-02-03 Aralık 2026' => true,
            'Emekli Aylıklarının Ödeme Tarihleri Hakkında Duyuru' => true,
            'Prim Borçlarının Yapılandırılmasına İlişkin Başvuru Süresi' => true,
            'Zorunlu Staja Tabi Öğrencilerin Sigortalılığı' => true,
            'Kısa Çalışma Ödeneğinden Yararlanma Kuralları' => true,
            'Engelli Personel Çalıştıran İşverenlere Prim Desteği' => true,
        ],
        'hmb' => [
            'Beykoz Belediye Başkanlığı İç Denetçi Alım İlanı' => false,
            'Hazine ve Maliye Bakanlığı Stajyer Muhasebat Kontrolörü Alımına İlişkin Duyuru' => false,
            '20 Aralık 2026 Tarihinde Yapılacak Stajyer Hazine Kontrolörlüğü Yazılı Sınavına Girmeye Hak Kazanan Adaylara İlişkin Duyuru' => false,
            '8 Aralık 2026 Tarihinde Gerçekleştirilen İhalelerin Sonuçlarına İlişkin Basın Duyurusu' => false,
            'Hazine ve Maliye Bakanımız Sayın Mehmet ŞİMŞEK, Bloomberg HT’nin Yeni Ekonomi Forumunda konuştu.' => false,
            'ULUDAĞ EĞİTİM VE DİNLENME TESİSİ 2026-2027 YILI FAALİYET DÖNEMİ AÇILIŞI HAKKINDA DUYURU' => false,
            'Muhasebe Uzmanlığı Yeterlik Sınavına İlişkin Duyuru' => false,
            '31 Ekim 2026 Tarihi İtibarıyla Merkezi Yönetim Borç Stoku' => false,
            '2026 Kasım Merkezi Yönetim Bütçe Gerçekleşmeleri' => true,
            'Hazine ve Maliye Bakanımız Sayın Mehmet ŞİMŞEK’in 2026 Yılı III. Çeyrek Gayrisafi Yurt İçi Hâsıla (GSYH) Büyümesine İlişkin Değerlendirmesi – 1 Aralık 2026' => true,
            'Kıymetli Maden Rafinerileri Hakkında Duyuru (2026KM-03)' => true,
            'Bakanımız Sayın Mehmet ŞİMŞEK Vergi Düzenlemelerine İlişkin Konuştu' => true,
            'Mal ve Hizmet Alımına İlişkin Usul ve Esaslar' => true,
            'Vergi Müfettiş Yardımcılığı Giriş Sınavını Kazananlara İlişkin Duyuru' => false,
            'Hazine ve Maliye Uzman Yardımcısı Olarak Atanmaya Hak Kazanan Adayların Teslim Etmeleri Gerekli Atamaya Esas Bilgi, Beyan ve Belgelere İlişkin Duyuru' => false,
            'Hazine ve Maliye Bakanımız Sayın Mehmet ŞİMŞEK’in FEB-TÜSİAD Görüşmesinde Gerçekleştirdiği Sunum' => false,
            'Sn. Mehmet ŞİMŞEK TV100 Canlı Yayınına Konuk Oldu' => false,
            'Basın Duyurusu – 12.04.2026' => true,
            'Bakan Yardımcısı Vergi Paketini Açıkladı' => true,
        ],
        'ticaret' => [
            'Ticaret Müşavirlerimizle Sektörel Elektronik Sohbet Toplantıları - Tunus - 10.12.2026' => false,
            'Ulusal Staj Programı 2027 Başvuruları Başladı' => false,
            '29. TÜKETİCİ ÖDÜLLERİ SAHİPLERİNİ BULDU' => false,
            'RESİM YARIŞMASI SONUÇLARI AÇIKLANDI!' => false,
            'Afet Zamanlarında Uluslararası Yardımlara İlişkin Uygulanacak Usul ve Esaslar - İngilizce Versiyon- 30.10.2026' => false,
            'Vergi Borçlarının Yıllık %18 Tecil Faiziyle Taksitlendirilmesine İmkân Sağlandı' => true,
            'Taşınmaz Satışlarında Güvenli Ödeme Sistemi Rehberi' => true,
            'Perakende İşletmelerin Tüketicilere Yönelik Taksitli Satışlarına İlişkin Duyuru' => true,
            'Basitleştirilmiş Gümrük Beyannamesi Kapsamında Numune İşlemleri Rehberi' => true,
            'Ticaret Bakanlığı İhracat Süreçleri ve Devlet Destekleri Eğitim Programı- 22-23-24 Aralık 2026' => true,
            'Şirket Kuruluşunda Ticaret Sicili Harçları' => true,
        ],
        'kgk' => [
            '12 Aralık 2026 Tarihinde Yapılacak Sürdürülebilirlik İç Denetim Uzmanlığı Sertifika Sınavına Katılacak Adaylara Ait Liste ve Sınav Giriş Yerleri' => false,
            '27 Haziran 2026 Tarihli Bağımsız Denetçilik ve Sürdürülebilirlik Denetçiliği Sınav Soruları ve Cevap Anahtarı' => false,
            'Kamu Gözetimi, Muhasebe ve Denetim Standartları Kurumu Uzman Yardımcılığı Giriş Sınavı’na Katılan ve Yazılı Bölümde Başarılı Olan Adaylar' => false,
            'KGK 2026-2030 Stratejik Planı Yayımlanmıştır.' => false,
            'KGK 2025 Faaliyet Raporu yayımlanmıştır' => false,
            'Etki Muhasebesi Webinarına İlişkin Duyuru' => false,
            'Türkiye Finansal Raporlama Forumuna İlişkin Duyuru' => false,
            'Nakil Yoluyla Personel Alım İlanı' => false,
            'IFRS 18: Presentation and Disclosure in Financial Statements' => false,
            'Türk Devletleri Muhasebe ve Denetim Meslek Kuruluşları ve Düzenleyici Kurumlar Birliği Resmen Kuruldu' => false,
            'Finansal Tablo Örnekleri ve Kullanım Rehberi Resmî Gazetede Yayımlanmıştır' => true,
            'TFRS Uygulama Bildirimi 2 Önemlilik Muhakemelerinin Yapılmasına Yönelik Kurul Kararının Yayımlanması' => true,
            'Sürdürülebilirlik Denetim Ekiplerine Yönelik Muafiyet' => true,
            'Güvence Denetimlerine İlişkin Çerçeve Taslak Metni Kamuoyu Görüşüne Açılmıştır' => true,
            'Şirketlerin 2026 Hesap Döneminde Denetime Tabi Olup Olmadıklarını Sorgulayabilecekleri Sistem Kullanıma Açılmıştır' => true,
            'Denetim Kuruluşlarınca Ödenecek Yıllık Harçlar' => true,
            '2025 Takvim Yılına Ait Şeffaflık Raporlarına İlişkin Duyuru' => true,
            'TFRS 18: Finansal Tablolarda Sunum ve Açıklama' => true,
        ],
        'tcmb' => [
            'Merkez Bankası Üniversite Öğrencileri Makale Yarışmasına İlişkin Basın Duyurusu (2026-54)' => false,
            'COP31 Antalya 2026 BM İklim Zirvesi Kapsamındaki İklim Değişikliği ve Merkez Bankacılığı Konferansına İlişkin Basın Duyurusu (2026-50)' => false,
            'İstanbul Ekonomi Forumu\'na İlişkin Basın Duyurusu (2026-44)' => false,
            'İİT-İSEDAK Merkez Bankaları Forumu Toplantısına İlişkin Basın Duyurusu (2026-40)' => false,
            '12 Kasım 2026 Tarihli Enflasyon Raporu 2026-IV Bilgilendirme Toplantısına İlişkin Basın Duyurusu (2026-48)' => false,
            'Faiz Oranlarına İlişkin Basın Duyurusu (2026-53)' => true,
            'Para Politikası Kurulu Toplantı Özeti (2026-47)' => true,
            'Makroihtiyati Çerçeveye İlişkin Basın Duyurusu (2026-52)' => true,
            'Türk Lirası Likidite Yönetimine İlişkin Basın Duyurusu (2026-51)' => true,
            'FAST Sistemi İşlem Tutar Limitinin Artırılması Hakkında Basın Duyurusu (2026-36)' => true,
            'Reeskont ve Avans Faiz Oranları Hakkında Duyuru' => true,
        ],
        'tuik' => [
            'Tüketici Fiyat Endeksi (Kasım 2026)' => true,
            'Yurt İçi Üretici Fiyat Endeksi (Kasım 2026)' => true,
            'İşgücü İstatistikleri (Ekim 2026)' => true,
            'İşgücü Maliyet Endeksi (III. Çeyrek 2026)' => true,
            'Ücretli Çalışan İstatistikleri (Ekim 2026)' => true,
            'Kazanç Yapısı Araştırması (2026)' => true,
            'Tarım Ürünleri Üretici Fiyat Endeksi (Kasım 2026)' => false,
            'Hizmet Üretici Fiyat Endeksi (Ekim 2026)' => false,
            'İnşaat Maliyet Endeksi (Ekim 2026)' => false,
            'Dönemsel Gayrisafi Yurt İçi Hasıla (III. Çeyrek: Temmuz-Eylül 2026)' => false,
            'Motorlu Kara Taşıtları (Kasım 2026)' => false,
            'Türkiye Spor Kültürü Araştırması (2025)' => false,
        ],
        'tbmm' => [
            'Bazı Kanunlarda Değişiklik Yapılmasına Dair Kanun (Kanun No. 7594)' => true,
            'Bazı Kanun ve Kanun Hükmünde Kararnamelerde Değişiklik Yapılmasına Dair Kanun (Kanun No. 7590)' => true,
            'Bazı Kanunlarda ve 375 Sayılı Kanun Hükmünde Kararnamede Değişiklik Yapılmasına Dair Kanun (Kanun No. 7573)' => true,
            'Vergi Kanunları ile Bazı Kanunlarda Değişiklik Yapılmasına Dair Kanun (Kanun No. 7524)' => true,
            'Sosyal Sigortalar ve Genel Sağlık Sigortası Kanunu ile Bazı Kanunlarda Değişiklik Yapılmasına Dair Kanun' => true,
            'Türk Ticaret Kanunu ile Bazı Kanunlarda Değişiklik Yapılmasına Dair Kanun' => true,
            'İş Kanunu ile Bazı Kanunlarda Değişiklik Yapılmasına Dair Kanun' => true,
            'Harçlar Kanunu ile Bazı Kanunlarda Değişiklik Yapılmasına Dair Kanun' => true,
            'Türk Kızılay Kanunu (Kanun No. 7598)' => false,
            'Çocuk Koruma Kanunu ile Bazı Kanunlarda Değişiklik Yapılmasına Dair Kanun (Kanun No. 7593)' => false,
            'Yargının Etkin ve Verimli İşlemesine Yönelik Bazı Kanunlarda Değişiklik Yapılmasına Dair Kanun (Kanun No. 7589)' => false,
            'Karayolları Trafik Kanununda Değişiklik Yapılmasına Dair Kanun (Kanun No. 7574)' => false,
            'Türkiye Cumhuriyeti Hükümeti ile Brezilya Federatif Cumhuriyeti Hükümeti Arasında Savunma Sanayi İş Birliği Anlaşmasının Onaylanmasının Uygun Bulunduğuna Dair Kanun' => false,
            'Türkiye Cumhuriyeti ile Malezya Arasında Gelir Üzerinden Alınan Vergilerde Çifte Vergilendirmeyi Önleme Anlaşmasının Onaylanmasının Uygun Bulunduğuna Dair Kanun' => false,
        ],
    ];
    $yanlis = [];
    foreach ($gercek as $kod => $basliklar) {
        foreach ($basliklar as $b => $kalmali) {
            $kaldi = Ayristirici::suz([['baslik' => $b, 'url' => Duyurular::KAYNAKLAR[$kod]['sayfa'] . 'x', 'tarih' => null]], Duyurular::KAYNAKLAR[$kod]) !== [];
            if ($kaldi !== $kalmali) {
                $yanlis[] = $kod . ': ' . $b . ($kalmali ? ' (elenmemeliydi)' : ' (kalmamalıydı)');
            }
        }
    }
    $eq('resmi duyuru: gerçek başlıklarda süzgeç (personel, ihale, tören elenir; vergi/SGK kalır)', $yanlis, []);
    $eq('resmi duyuru: HMB ucu sınav (20) ve borçlanma (35) kategorilerini dışlar; Bakan/basın (22) dışlanmaz', [
        str_contains(Duyurular::KAYNAKLAR['hmb']['liste'], '&categories_exclude=20,35'), (bool) preg_match('/categories_exclude=[0-9,]*\b22\b/', Duyurular::KAYNAKLAR['hmb']['liste'])],
        [true, false]);
    $eq('resmi duyuru: kesin sözcük koru listesini aşar', array_column(Ayristirici::suz([
        ['baslik' => 'Vergi Müfettiş Yardımcılığı Sınavı', 'url' => 'https://www.hmb.gov.tr/a', 'tarih' => null],
        ['baslik' => 'Vergi müfettişi raporu', 'url' => 'https://www.hmb.gov.tr/b', 'tarih' => null],
    ], Duyurular::KAYNAKLAR['hmb']), 'url'), ['https://www.hmb.gov.tr/b']);
    $eq('resmi duyuru: "^" ile başlayan sözcük yalnız başlığın başında eşleşir', array_column(Ayristirici::suz([
        ['baslik' => 'BAZI KANUNLARDA DEĞİŞİKLİK', 'url' => 'https://www.tbmm.gov.tr/1', 'tarih' => null],
        ['baslik' => 'Çocuk Koruma Kanunu ile Bazı Kanunlarda Değişiklik', 'url' => 'https://www.tbmm.gov.tr/2', 'tarih' => null],
        ['baslik' => 'Yeni bazı kanunlarda', 'url' => 'https://www.tbmm.gov.tr/3', 'tarih' => null],
    ], ['izin' => ['^bazı kanunlarda', '^']]), 'url'), ['https://www.tbmm.gov.tr/1']);
    $eq('resmi duyuru: Ticaret personel alt sitesi süzülür', Ayristirici::suz([['baslik' => 'Bilişim personeli duyurusu',
        'url' => 'https://personel.ticaret.gov.tr/duyurular/x', 'tarih' => null]], Duyurular::KAYNAKLAR['ticaret']), []);

    // ---------------------------------------------------------------- ayrıştırıcılar
    $sgk = Ayristirici::sgk((string) file_get_contents($veri . 'sgk-duyuru.html'), 'https://www.sgk.gov.tr/duyuru');
    $eq('resmi duyuru: SGK ayrıştırıcı (başlık, mutlak bağlantı, Türkçe ay)', [count($sgk), $sgk[3]], [4, ['baslik' => 'Fatura ve Eki Belgelerin İş ve İşlemleri',
        'url' => 'https://www.sgk.gov.tr/duyuru/detay/Fatura-ve-Eki-Belgelerin-Is-ve-Islemleri-2026-12-03-03-58-20', 'tarih' => '2026-12-03']]);
    $hmb = Ayristirici::hmb((string) file_get_contents($veri . 'hmb-posts.json'));
    $eq('resmi duyuru: HMB ayrıştırıcı (JSON, varlık çözülür, kamuya açık /duyuru/ yolu)', [count($hmb), $hmb[4]['baslik'], $hmb[1]['url'], $hmb[1]['tarih']],
        [5, 'Hazine ve Maliye Bakanımız Sayın Mehmet ŞİMŞEK, Bloomberg HT’nin Yeni Ekonomi Forumunda konuştu.',
            'https://www.hmb.gov.tr/duyuru/2026-kasim-merkezi-yonetim-butce-gerceklesmeleri', '2026-12-15']);
    $eq('resmi duyuru: HMB bozuk JSON ve tehlikeli slug', [Ayristirici::hmb('<html>'), Ayristirici::hmb('[{"slug":"../x","title":{"rendered":"A"},"date":"2026-01-01"}]')], [[], []]);
    $ticHtml = (string) file_get_contents($veri . 'ticaret-duyurular.html');
    $tic = Ayristirici::ticaret($ticHtml, 'https://ticaret.gov.tr/duyurular');
    $eq('resmi duyuru: Ticaret ayrıştırıcı (tarih yok, alt alan adı kabul)', [count($tic), $tic[0]['baslik'], $tic[0]['tarih'], parse_url($tic[1]['url'], PHP_URL_HOST)],
        [3, 'Vergi Borçlarının Yıllık %18 Tecil Faiziyle Taksitlendirilmesine İmkân Sağlandı', null, 'tagm.ticaret.gov.tr']);
    $eq('resmi duyuru: Ticaret başlığın sonundaki tarih alınır', [$tic[1]['tarih'], $tic[2]['tarih']], ['2026-12-10', '2026-12-08']);
    $eq('resmi duyuru: sondaki tarih (başlık ya da bağlantı yolu)', array_map([Ayristirici::class, 'sondakiTarih'], [
        'Toplantı - Tunus - 10.12.2026', 'Rehber Yayımladı – 27.11.2026', 'Duyuru (5.1.2026)', '/haberler/sinav-sonuclari-30-11-2026',
        'Eğitim Programı- 22-23-24 Aralık 2026', 'Ulusal Staj Programı 2027 Başvuruları', 'Kod 2026.12.10', 'Hatalı - 31.02.2026', 'Sürüm 1.10.2026x']),
        ['2026-12-10', '2026-11-27', '2026-01-05', '2026-11-30', null, null, null, null, null]);
    $kotu = str_replace('<ul class="dizin-content">', '<ul class="dizin-content"><li><a href="https://ornek.com/sahte"><h5>Sahte duyuru</h5></a></li>'
        . '<li><a href="http://ticaret.gov.tr/duz"><h5>Düz http</h5></a></li><li><a href="javascript:alert(1)"><h5>Betik</h5></a></li>', $ticHtml);
    $eq('resmi duyuru: gov.tr dışı / http / javascript bağlantılar atlanır', count(Ayristirici::ticaret($kotu, 'https://ticaret.gov.tr/duyurular')), 3);
    $eq('resmi duyuru: yapı değişince boş liste', [Ayristirici::sgk('<html><body><p>Yeni tasarım</p></body></html>', 'https://www.sgk.gov.tr/duyuru'),
        Ayristirici::ticaret('', 'https://ticaret.gov.tr/duyurular')], [[], []]);

    // KGK: iki liste aynı yapıda; bağlantıda kodlanmamış (ayrışık) Türkçe harf ve sonda boşluk
    $kgkSon = Ayristirici::kgk((string) file_get_contents($veri . 'kgk-son-yayimlananlar.html'), 'https://www.kgk.gov.tr/Assignments/2/0/Son-Yay%C4%B1mlananlar');
    $eq('resmi duyuru: KGK Son Yayımlananlar ayrıştırıcı (tarih KAS., Türkçe harf yüzde-kodlu, PDF sonundaki boşluk atılır, başka .gov.tr)', [
        count($kgkSon), $kgkSon[0]['baslik'], $kgkSon[0]['tarih'],
        $kgkSon[0]['url'], $kgkSon[2]['url'], $kgkSon[3]['url'], $kgkSon[4]['url'],
        count(array_filter($kgkSon, static fn ($x) => preg_match('/[^\x21-\x7E]/', $x['url']))),
    ], [5, 'Finansal Tablo Örnekleri ve Kullanım Rehberi Resmî Gazetede Yayımlanmıştır', '2026-11-04',
        'https://www.kgk.gov.tr/ContentAssignmentDetail/5161/Finansal-Tablo-O%CC%88rnekleri-ve-Kullan%C4%B1m-Rehberi-Resmi%CC%82-Gazetede-Yay%C4%B1mlanm%C4%B1s%CC%A7t%C4%B1r',
        'https://www.kgk.gov.tr/Portalv2Uploads/files/Duyurular/v2/Diger/Duyuru%20-%2038.pdf',
        'https://www.resmigazete.gov.tr/eskiler/2026/05/20260507-8.pdf',
        'https://www.kgk.gov.tr/Portalv2Uploads/files/Duyurular/v2/Diger/Y%C3%BCksek%20Enflasyonlu%20Sunum%20Para%20Birimine%20%C3%87evrim%20Duyuru.pdf', 0]);
    $kgkDuy = Ayristirici::kgk((string) file_get_contents($veri . 'kgk-duyurular.html'), 'https://www.kgk.gov.tr/Assignments/1/0/Duyurular-');
    $eq('resmi duyuru: KGK Duyurular ayrıştırıcı + süzgeç (sınav, aday, personel, rapor, webinar elenir)', [count($kgkDuy), $kgkDuy[0]['tarih'],
        array_column(Ayristirici::suz($kgkDuy, Duyurular::KAYNAKLAR['kgk']), 'baslik')], [11, '2026-12-03', [
        'Sürdürülebilirlik Denetim Ekiplerine Yönelik Muafiyet',
        '2026 Yılı Sürdürülebilirlik Raporlaması Muafiyetlerine İlişkin Kurul Kararları Hakkında Duyuru',
        'Güvence Denetimlerine İlişkin Çerçeve Taslak Metni Kamuoyu Görüşüne Açılmıştır',
        'Şirketlerin 2026 Hesap Döneminde Denetime Tabi Olup Olmadıklarını Sorgulayabilecekleri Sistem Kullanıma Açılmıştır.']]);
    $eq('resmi duyuru: KGK Son Yayımlananlar süzgeçte kayıp yok', count(Ayristirici::suz($kgkSon, Duyurular::KAYNAKLAR['kgk'])), 5);
    $eq('resmi duyuru: adres düzeltme ve http → https (yalnız .gov.tr)', [
        Ayristirici::adresDuzelt('  /a/Öz ve İş.pdf '), Ayristirici::adresDuzelt('/zaten%20kodlu'),
        Ayristirici::httpsYap('http://www.tcmb.gov.tr/x'), Ayristirici::httpsYap('HTTP://www.tcmb.gov.tr/x'),
        Ayristirici::httpsYap('http://ornek.com/x'), Ayristirici::httpsYap('https://www.tcmb.gov.tr/x'),
        Ayristirici::httpsYap('http://www.tcmb.gov.tr.ornek.com/x'),
    ], ['/a/%C3%96z%20ve%20%C4%B0%C5%9F.pdf', '/zaten%20kodlu', 'https://www.tcmb.gov.tr/x', 'https://www.tcmb.gov.tr/x', 'http://ornek.com/x',
        'https://www.tcmb.gov.tr/x', 'http://www.tcmb.gov.tr.ornek.com/x']);

    // TCMB: Atom, http bağlantılar https'e
    $tcmb = Ayristirici::tcmb((string) file_get_contents($veri . 'tcmb-basin-duyurulari.xml'));
    $eq('resmi duyuru: TCMB Atom ayrıştırıcı (https, Türkçe kısa ay, varlık çözülür)', [count($tcmb), $tcmb[1],
        count(array_filter($tcmb, static fn ($x) => str_starts_with($x['url'], 'https://www.tcmb.gov.tr/'))), $tcmb[6]['baslik']],
        [8, ['baslik' => 'Faiz Oranlarına İlişkin Basın Duyurusu (2026-53)',
            'url' => 'https://www.tcmb.gov.tr/wps/wcm/connect/tr/tcmb+tr/main+menu/duyurular/basin/2026/duy2026-53', 'tarih' => '2026-12-10'],
            8, 'Faiz Oranlarına İlişkin Basın Duyurusu (2026-45)']);
    $eq('resmi duyuru: TCMB süzgeci (yarışma, konferans, forum, bilgilendirme toplantısı elenir)', array_column(Ayristirici::suz($tcmb, Duyurular::KAYNAKLAR['tcmb']), 'baslik'), [
        'Faiz Oranlarına İlişkin Basın Duyurusu (2026-53)', 'Türk Lirası Likidite Yönetimine İlişkin Basın Duyurusu (2026-51)',
        'Makroihtiyati Çerçeveye İlişkin Basın Duyurusu (2026-52)', 'Faiz Oranlarına İlişkin Basın Duyurusu (2026-45)']);
    $eq('resmi duyuru: TCMB bozuk XML, DOCTYPE ve gov.tr dışı bağlantı', [Ayristirici::tcmb('<html>'),
        Ayristirici::tcmb('<?xml version="1.0"?><!DOCTYPE x [<!ENTITY e "x">]><feed xmlns="http://www.w3.org/2005/Atom"><entry><title>&e;</title><link href="http://www.tcmb.gov.tr/a"/></entry></feed>'),
        Ayristirici::tcmb('<?xml version="1.0"?><feed xmlns="http://www.w3.org/2005/Atom"><entry><title>A</title><link href="http://ornek.com/a"/><published>1 Oca 2026 10:00:00</published></entry></feed>')],
        [[], [], []]);

    // TÜİK: yalnız haber bülteni (typeId 1), başlık "Ad (Dönem)", izin listesi
    $tuik = Ayristirici::tuik((string) file_get_contents($veri . 'tuik-press-latest.json'));
    $eq('resmi duyuru: TÜİK ayrıştırıcı (yalnız bülten, dönemli başlık, kamuya açık sayfa)', [count($tuik), $tuik[0],
        count(array_filter($tuik, static fn ($x) => str_contains($x['url'], 'databrowser')))],
        [8, ['baslik' => 'Ücretli Çalışan İstatistikleri (Ekim 2026)', 'url' => 'https://veriportali.tuik.gov.tr/tr/press/57957', 'tarih' => '2026-12-15'], 0]);
    $eq('resmi duyuru: TÜİK izin listesi (TÜFE, Yİ-ÜFE, ücretli çalışan)', array_column(Ayristirici::suz($tuik, Duyurular::KAYNAKLAR['tuik']), 'baslik'),
        ['Ücretli Çalışan İstatistikleri (Ekim 2026)', 'Tüketici Fiyat Endeksi (Kasım 2026)', 'Yurt İçi Üretici Fiyat Endeksi (Kasım 2026)']);
    $eq('resmi duyuru: TÜİK bozuk JSON ve tehlikeli adres', [Ayristirici::tuik('<html>404</html>'),
        Ayristirici::tuik('{"data":[{"typeId":1,"name":"A","url":"//ornek.com/tr/press/1","date":"2026-12-01"},{"typeId":1,"name":"B","url":"/tr/press/1/../x"}]}')], [[], []]);

    // TBMM: kanun no ve GUID, kabul tarihi, büyük harf → başlık biçimi
    $tbmm = Ayristirici::tbmm((string) file_get_contents($veri . 'tbmm-kanunlar.json'));
    $eq('resmi duyuru: TBMM ayrıştırıcı (başlık biçimi, kanun no, GUID bağlantı, kabul tarihi)', [count($tbmm), $tbmm[5], $tbmm[1]['baslik']],
        [11, ['baslik' => 'Bazı Kanunlarda Değişiklik Yapılmasına Dair Kanun (Kanun No. 7594)',
            'url' => 'https://www.tbmm.gov.tr/Yasama/Kanun/16814ED0-898A-4315-8025-019FC7EFDCDF', 'tarih' => '2026-08-09'],
            'Türk Kızılay Kanunu (Kanun No. 7598)']);
    $eq('resmi duyuru: TBMM süzgeci (torba kanun alınır; anlaşma onayı ve başka kanun adıyla başlayan torba alınmaz)',
        array_column(Ayristirici::suz($tbmm, Duyurular::KAYNAKLAR['tbmm']), 'baslik'), [
        'Bazı Kanunlarda Değişiklik Yapılmasına Dair Kanun (Kanun No. 7594)',
        'Bazı Kanun ve Kanun Hükmünde Kararnamelerde Değişiklik Yapılmasına Dair Kanun (Kanun No. 7590)']);
    $eq('resmi duyuru: başlık biçimi (Türkçe İ/I, bağlaç küçük, ilk sözcük büyük)', array_map([Ayristirici::class, 'baslikHarfi'],
        ['İŞ KANUNU İLE BAZI KANUNLARDA', 'ILGAZ VE IĞDIR', 've MİLLÎ   PARKLAR', '375 SAYILI KHK']),
        ['İş Kanunu ile Bazı Kanunlarda', 'Ilgaz ve Iğdır', 'Ve Millî   Parklar', '375 Sayılı Khk']);
    $eq('resmi duyuru: TBMM bozuk satır ve sahte bağlantı atlanır', Ayristirici::tbmm('{"data":[{"kanunlarNoLink":"<a href=\\"https://ornek.com/x\\">1</a>","kabulTarihi":"01/01/2026","basligi":"VERGİ"},'
        . '{"kanunlarNoLink":"<a href=\\"/Yasama/Kanun/../x\\">2</a>","basligi":"VERGİ"},{"basligi":"VERGİ"}]}'), []);

    // Resmî Gazete: konu süzgeci (vergi, SGK, ticaret)
    $rg = Ayristirici::resmiGazete((string) file_get_contents(__DIR__ . '/og-rg-fikstur/20261127.htm'), '2026-11-27');
    $eq('resmi duyuru: Resmî Gazete yalnız vergi/SGK/ticaret başlıkları', array_map(static fn ($x) => mb_substr($x['baslik'], 0, 30), $rg), [
        'AB-Türkiye Gümrük İşbirliği Ko', 'Kaynak Kullanımını Destekleme ', '6183 Sayılı Amme Alacaklarının', 'Tahsilat Genel Tebliği (Seri:C']);
    $eq('resmi duyuru: Resmî Gazete tarih = fihrist günü, bağlantı resmigazete.gov.tr', [$rg[0]['tarih'], parse_url($rg[0]['url'], PHP_URL_HOST)],
        ['2026-11-27', 'www.resmigazete.gov.tr']);
    $eq('resmi duyuru: konu süzgeci örnekleri', array_map([Ayristirici::class, 'rgKonuUygun'], [
        'Vergi Usul Kanunu Genel Tebliği (Sıra No: 599)', 'KATMA DEĞER VERGİSİ GENEL UYGULAMA TEBLİĞİNDE DEĞİŞİKLİK',
        'Sosyal Sigorta İşlemleri Yönetmeliğinde Değişiklik', 'Ticaret Sicili Yönetmeliği', 'Türkiye Elektrik Dağıtım Anonim Şirketi Acele Kamulaştırma',
        'Korunan Alanların Tespit, Tescil ve Onayına İlişkin Yönetmelik', 'Bina Yangın Yönetmeliği', 'Anayasa Mahkemesinin Kararı']),
        [true, true, true, true, false, false, false, false]);

    // ---------------------------------------------------------------- istemci: yönlendirme yalnız .gov.tr içi, bot kimliği
    $h = $sahte(['https://www.sgk.gov.tr/a' => [302, '', ['location' => 'https://evil.com/x']],
        'https://www.sgk.gov.tr/b' => [301, '', ['location' => 'https://www.sgk.gov.tr/duyuru']],
        'https://www.sgk.gov.tr/duyuru' => [200, 'tamam']]);
    $hata = '';
    try {
        $h->get('https://www.sgk.gov.tr/a');
    } catch (IstemciHatasi $e) {
        $hata = $e->getMessage();
    }
    $eq('resmi duyuru: gov.tr dışına yönlendirme reddedilir', str_contains($hata, 'Yönlendirme reddedildi') || str_contains($hata, 'izin listesinde'), true);
    $eq('resmi duyuru: gov.tr içi yönlendirme izlenir, açık kullanıcı-ajanı', [$h->get('https://www.sgk.gov.tr/b')->govde, $h->sonBasliklar['User-Agent'] ?? ''],
        ['tamam', 'VergiEviDuyuruBot/1.0 (+https://alanadi.com)']);
    $hata = '';
    try {
        $h->get('https://ornek.com/duyuru');
    } catch (IstemciHatasi $e) {
        $hata = $e->getMessage();
    }
    $eq('resmi duyuru: gov.tr dışı adrese istek yapılmaz', [$hata !== '', in_array('https://ornek.com/duyuru', $h->istenen, true)], [true, false]);
    $h->get('https://www.sgk.gov.tr/duyuru', ['User-Agent' => 'Mozilla/5.0 Taklit', 'Referer' => 'https://www.google.com/', 'Cookie' => 'a=b',
        'X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json']);
    $eq('resmi duyuru: istemci yalnız izinli ek başlıkları geçirir; kullanıcı-ajanı ezilemez', $h->sonBasliklar, ['X-Requested-With' => 'XMLHttpRequest',
        'Accept' => 'application/json', 'User-Agent' => Istemci::KULLANICI_AJANI_BOT, 'Accept-Language' => 'tr-TR,tr;q=0.9']);

    // Toplayıcı: TÜİK başlığı yalnız TÜİK isteğine; KGK'nın iki listesi sırayla, aynı bağlantı bir kez (Son Yayımlananlar'ın ilk kaydı
    // Duyurular listesinde de var)
    $kgkSonHtml = (string) file_get_contents($veri . 'kgk-son-yayimlananlar.html');
    preg_match('#<div class="v2-announcement-item.*?</div>\s*</div>#s', $kgkSonHtml, $kgkIlk);
    $kgkDuyHtml = str_replace('<div class="v2-announcement-body">', '<div class="v2-announcement-body">' . $kgkIlk[0],
        (string) file_get_contents($veri . 'kgk-duyurular.html'));
    $basliklarKayit = new class ([
        Duyurular::KAYNAKLAR['kgk']['liste'] => [200, $kgkSonHtml],
        Duyurular::KAYNAKLAR['kgk']['ek_liste'][0] => [200, $kgkDuyHtml],
        Duyurular::KAYNAKLAR['tcmb']['liste'] => [200, (string) file_get_contents($veri . 'tcmb-basin-duyurulari.xml')],
        Duyurular::KAYNAKLAR['tuik']['liste'] => [200, (string) file_get_contents($veri . 'tuik-press-latest.json')],
        Duyurular::listeAdresleri(Duyurular::KAYNAKLAR['tbmm'], '2026-12-15')[0] => [200, (string) file_get_contents($veri . 'tbmm-kanunlar.json')],
    ]) extends Istemci {
        /** @var array<string, array<string, string>> */
        public array $basliklar = [];

        public function __construct(private array $yanitlar)
        {
        }

        protected function gonder(string $url, array $basliklar, int $zamanAsimi): Yanit
        {
            $this->basliklar[$url] = $basliklar;
            $y = $this->yanitlar[$url] ?? null;
            if ($y === null) {
                throw new IstemciHatasi('Bağlantı hatası (test: ' . $url . ').');
            }
            return new Yanit($y[0], $y[1], [], $url);
        }
    };
    $rdTemizle();
    $sYeni = (new Toplayici($basliklarKayit, $db, 0.0, '2026-12-15 23:00:00'))->calistir(['kgk', 'tcmb', 'tuik', 'tbmm']);
    $xrw = array_map(static fn ($b) => $b['X-Requested-With'] ?? null, $basliklarKayit->basliklar);
    $eq('resmi duyuru: X-Requested-With yalnız TÜİK isteğinde; tüm isteklerde bot kimliği', [
        array_keys(array_filter($xrw)), count($basliklarKayit->basliklar),
        array_values(array_unique(array_map(static fn ($b) => $b['User-Agent'] ?? '', $basliklarKayit->basliklar)))],
        [[Duyurular::KAYNAKLAR['tuik']['liste']], 5, [Istemci::KULLANICI_AJANI_BOT]]);
    $eq('resmi duyuru: yeni kaynakların çekimi (bulunan / elenen / eklenen); KGK iki listesi birleşir, yinelenen bağlantı bir kez', array_map(
        static fn ($r) => [$r['ok'], $r['bulunan'], $r['elenen'], $r['eklenen']], array_intersect_key($sYeni, array_flip(['kgk', 'tcmb', 'tuik', 'tbmm']))),
        ['kgk' => [true, 16, 7, 9], 'tcmb' => [true, 8, 4, 4], 'tuik' => [true, 8, 5, 3], 'tbmm' => [true, 11, 9, 2]]);
    $eq('resmi duyuru: kayıtlar https ve kaynak tarihleriyle; panel durumunda yeni kaynaklar', [
        (int) $db->value("SELECT COUNT(*) FROM resmi_duyurular WHERE url NOT LIKE 'https://%'"),
        (int) $db->value('SELECT COUNT(*) FROM resmi_duyurular WHERE yayim_tarihi IS NULL'),
        array_map(static fn ($d) => [$d['aktif'], $d['kayit_sayisi'], $d['uyari']], array_intersect_key(Duyurular::durumlar($db, '2026-12-15 23:30:00'), array_flip(['kgk', 'tcmb', 'tuik', 'tbmm']))),
    ], [0, 0, ['kgk' => [true, 9, false], 'tcmb' => [true, 4, false], 'tuik' => [true, 3, false], 'tbmm' => [true, 2, false]]]);
    $kgkYarim = new class ([Duyurular::KAYNAKLAR['kgk']['liste'] => [200, (string) file_get_contents($veri . 'kgk-son-yayimlananlar.html')]]) extends Istemci {
        public function __construct(private array $yanitlar)
        {
        }

        protected function gonder(string $url, array $basliklar, int $zamanAsimi): Yanit
        {
            $y = $this->yanitlar[$url] ?? null;
            if ($y === null) {
                throw new IstemciHatasi('Bağlantı hatası (test).');
            }
            return new Yanit($y[0], $y[1], [], $url);
        }
    };
    $sYarim = (new Toplayici($kgkYarim, $db, 0.0, '2026-12-15 23:00:00'))->kaynak('kgk');
    $eq('resmi duyuru: KGK listelerinden biri erişilemezse kaynak hata sayılır', [$sYarim['ok'], Duyurular::durumlar($db)['kgk']['ardisik_hata']], [false, 1]);
    $rdTemizle();


    // ---------------------------------------------------------------- Dijital Vergi Dairesi (POST ile listeleme ucu)
    $dgJson = (string) file_get_contents($veri . 'dijitalgib-duyurular.json');
    $dg = Ayristirici::ayristir('dijitalgib', $dgJson, Duyurular::KAYNAKLAR['dijitalgib']['liste'], '2026-12-16');
    $eq('resmi duyuru: Dijital VD ayrıştırıcı (sayı, ilk kayıt, adres parçasında kategori/kimlik, tarih eklenme günü)', [count($dg), $dg[0],
        count(array_filter($dg, static fn ($x) => !preg_match('~^https://dijital\.gib\.gov\.tr/duyurular#\d+/[A-Za-z0-9_-]+$~', $x['url']))),
        count(array_filter($dg, static fn ($x) => $x['tarih'] === null))], [20, ['baslik' => '0010 Vergi Kodlu Kurumlar Vergisi Beyannamesine İlişkin Önemli Duyuru (e-Beyanname)',
        'url' => 'https://dijital.gib.gov.tr/duyurular#4/I9ggeqIBJ0n3RESmVqbY', 'tarih' => '2026-12-15'], 0, 0]);
    $eq('resmi duyuru: Dijital VD aynı gün aynı başlıklı iki sistemin duyurusu sistem adıyla ayrılır; Dijital VD kategorisine ek yok', [
        array_values(array_filter(array_column($dg, 'baslik'), static fn ($b) => str_starts_with($b, 'KATMA DEĞER VERGİSİ BEYANNAMESİNDE'))),
        in_array('Taksi Mali Cihaz Onayları Hakkında Duyuru', array_column($dg, 'baslik'), true),
        count(array_unique(array_map([Duyurular::class, 'baslikAnahtar'], array_column(array_slice($dg, 7, 2), 'baslik')))),
    ], [['KATMA DEĞER VERGİSİ BEYANNAMESİNDE DEĞİŞİKLİK (e-Beyanname)', 'KATMA DEĞER VERGİSİ BEYANNAMESİNDE DEĞİŞİKLİK (Defter Beyan Sistemi)'], true, 2]);
    $eq('resmi duyuru: Dijital VD süzgeci gerçek listede kayıp vermez (bakım duyurusu kalır)', [count(Ayristirici::suz($dg, Duyurular::KAYNAKLAR['dijitalgib'])),
        in_array('e-Tebligat Planlı Bakım Çalışması', array_column(Ayristirici::suz($dg, Duyurular::KAYNAKLAR['dijitalgib']), 'baslik'), true)], [20, true]);
    $eq('resmi duyuru: Dijital VD bozuk yanıt ve geçersiz kimlik', [
        Ayristirici::dijitalGib('<html>bakım</html>'),
        Ayristirici::dijitalGib('{"duyurular":[{"id":"../x","duyuruBaslik":"A b c d"},{"id":"ok_1","duyuruBaslik":"<b>Başlık</b> metni","kategoriId":"4","eklenmeTarihi":"2026-12-01T10:00:00.000"},{"id":"ok_2","duyuruBaslik":5}]}'),
    ], [[], [['baslik' => 'Başlık metni (e-Beyanname)', 'url' => 'https://dijital.gib.gov.tr/duyurular#4/ok_1', 'tarih' => '2026-12-01']]]);

    $dgIstemci = $sahte([Duyurular::KAYNAKLAR['dijitalgib']['liste'] => [200, $dgJson]]);
    $rdTemizle();
    $dgSonuc = (new Toplayici($dgIstemci, $db, 0.0, '2026-12-16 23:00:00'))->kaynak('dijitalgib');
    $dgPost = $dgIstemci->postlar[0] ?? ['url' => '', 'govde' => '', 'basliklar' => []];
    $eq('resmi duyuru: Dijital VD toplayıcısı POST ile (GET yok), salt okuma gövdesi, bot kimliği, JSON başlıkları', [
        $dgSonuc['ok'], $dgSonuc['eklenen'], $dgSonuc['mukerrer'], count($dgIstemci->postlar), count($dgIstemci->istenen), $dgPost['url'],
        json_decode($dgPost['govde'], true), $dgPost['basliklar']['User-Agent'] ?? '', $dgPost['basliklar']['Content-Type'] ?? '', $dgPost['basliklar']['Accept'] ?? ''],
        [true, 20, 0, 1, 1, 'https://dijital.gib.gov.tr/apigateway/notice/duyuru/duyurular',
        ['meta' => ['pagination' => ['pageNo' => 1, 'pageSize' => 20]], 'data' => ['body' => ['kategoriId' => '0', 'baslangicTarihi' => '', 'bitisTarihi' => '']]],
        Istemci::KULLANICI_AJANI_BOT, 'application/json', 'application/json']);
    $dgIkinci = (new Toplayici($dgIstemci, $db, 0.0, '2026-12-17 23:00:00'))->kaynak('dijitalgib');
    $eq('resmi duyuru: Dijital VD ikinci çekimde tekrar kayıt ve mükerrer sayımı yok', [$dgIkinci['eklenen'], $dgIkinci['mukerrer'],
        (int) $db->value("SELECT COUNT(*) FROM resmi_duyurular WHERE kaynak = 'dijitalgib'")], [0, 0, 20]);
    $rdTemizle();

    // ---------------------------------------------------------------- mükerrer: bağlantı anahtarı
    $eq('resmi duyuru: urlAnahtar şema, www, sondaki /, izleme parametresi, parça ve Türkçe harf kodlaması farkını yok sayar', [
        Duyurular::urlAnahtar('https://www.sgk.gov.tr/duyuru/detay/X/'),
        Duyurular::urlAnahtar('http://SGK.gov.tr/duyuru/detay/X?utm_source=x&utm_medium=y#icerik'),
        Duyurular::urlAnahtar('https://www.kgk.gov.tr/a/G%C3%96R%C3%9C%C5%9E'),
        Duyurular::urlAnahtar('https://kgk.gov.tr/a/GO%CC%88RU%CC%88S%CC%A7'),
        Duyurular::urlAnahtar('https://kgk.gov.tr/a/GÖRÜŞ'),
        Duyurular::urlAnahtar('https://x.gov.tr/a?b=2&a=1&fbclid=z'),
        Duyurular::urlAnahtar('https://x.gov.tr/a?a=1&b=2'),
        Duyurular::urlAnahtar('https://dijital.gib.gov.tr/duyurular#4/abc'),
        Duyurular::urlAnahtar('https://dijital.gib.gov.tr/duyurular#3/abc'),
        Duyurular::urlAnahtar('https://x.gov.tr/'),
        Duyurular::urlAnahtar('https://x.gov.tr/a/b'),
    ], ['sgk.gov.tr/duyuru/detay/X', 'sgk.gov.tr/duyuru/detay/X', 'kgk.gov.tr/a/G%C3%96R%C3%9C%C5%9E', 'kgk.gov.tr/a/G%C3%96R%C3%9C%C5%9E',
        'kgk.gov.tr/a/G%C3%96R%C3%9C%C5%9E', 'x.gov.tr/a?a=1&b=2', 'x.gov.tr/a?a=1&b=2', 'dijital.gib.gov.tr/duyurular#4/abc',
        'dijital.gib.gov.tr/duyurular#3/abc', 'x.gov.tr/', 'x.gov.tr/a/b']);
    $eq('resmi duyuru: urlAnahtar idempotent; farklı yol ve sorgu ayrı kalır', [
        Duyurular::urlAnahtar('https://' . Duyurular::urlAnahtar('https://www.kgk.gov.tr/a/GO%CC%88R?utm_x=1&k=%C3%A7')) === Duyurular::urlAnahtar('https://www.kgk.gov.tr/a/GO%CC%88R?utm_x=1&k=%C3%A7'),
        Duyurular::urlAnahtar('https://x.gov.tr/a?id=1') === Duyurular::urlAnahtar('https://x.gov.tr/a?id=2'),
        Duyurular::urlAnahtar('https://x.gov.tr/A') === Duyurular::urlAnahtar('https://x.gov.tr/a'),
    ], [true, false, false]);
    $mk = [];
    $mkEklenen = Duyurular::kaydet($db, 'sgk', [
        ['baslik' => 'Prim borcu yapılandırması hakkında duyuru', 'url' => 'https://www.sgk.gov.tr/duyuru/detay/yapilandirma', 'tarih' => '2026-12-10'],
        ['baslik' => 'Prim borcu yapılandırması hakkında duyuru', 'url' => 'https://sgk.gov.tr/duyuru/detay/yapilandirma/?utm_source=bulten', 'tarih' => '2026-12-10'],
        ['baslik' => 'Prim borcu yapılandırması hakkında duyuru', 'url' => 'https://www.sgk.gov.tr/duyuru/detay/yapilandirma#ust', 'tarih' => '2026-12-10'],
    ], '2026-12-15 23:00:00', false, $mk);
    $eq('resmi duyuru: aynı duyuru farklı bağlantı biçimleriyle bir kez; saklanan bağlantı ilk yazılış', [$mkEklenen, $mk['mukerrer'],
        $db->fetchAll("SELECT url FROM resmi_duyurular WHERE kaynak = 'sgk'")], [1, 2, [['url' => 'https://www.sgk.gov.tr/duyuru/detay/yapilandirma']]]);
    $rdTemizle();

    // ---------------------------------------------------------------- mükerrer: başlık + yakın tarih
    $eq('resmi duyuru: baslikAnahtar Türkçe küçük harf, noktalama ve boşluk sadeleşir; 4 sözcükten kısa başlık null', [
        Duyurular::baslikAnahtar('KATMA DEĞER VERGİSİ  Beyannamesinde — Değişiklik!'),
        Duyurular::baslikAnahtar('Katma değer vergisi beyannamesinde değişiklik'),
        Duyurular::baslikAnahtar('Basın Duyurusu'),
        Duyurular::baslikAnahtar('Basın Duyurusu 12.04.2026'),
        Duyurular::baslikAnahtar('Basın Duyurusu (2026-53) Ek'),
        Duyurular::baslikAnahtar('VERGI BORCLARI HAKKINDA DUYURU') === Duyurular::baslikAnahtar('Vergi borcları hakkında duyuru'),
    ], ['katma değer vergisi beyannamesinde değişiklik', 'katma değer vergisi beyannamesinde değişiklik', null, null, null, true]);
    $mkBaslik = 'Vergi Borçlarının Taksitlendirilmesine İlişkin Duyuru';
    $mk = [];
    Duyurular::kaydet($db, 'hmb', [['baslik' => $mkBaslik, 'url' => 'https://www.hmb.gov.tr/duyuru/vergi-borclari', 'tarih' => '2026-12-10']], '2026-12-10 23:00:00', false, $mk);
    $db->query("UPDATE resmi_duyurular SET gizli = 1 WHERE kaynak = 'hmb'");
    $mkGib = Duyurular::kaydet($db, 'dijitalgib', [['baslik' => mb_strtoupper($mkBaslik) . '.', 'url' => 'https://dijital.gib.gov.tr/duyurular#3/vb1', 'tarih' => '2026-12-12']],
        '2026-12-12 23:00:00', false, $mk);
    $eq('resmi duyuru: iki kaynakta aynı başlık (±3 gün): daha resmî kaynak (GİB) önce gelen HMB kaydının yerine geçer, gizli işareti korunur', [$mkGib, $mk['mukerrer'],
        $db->fetchAll('SELECT kaynak, url, gizli FROM resmi_duyurular')], [1, 1, [['kaynak' => 'dijitalgib', 'url' => 'https://dijital.gib.gov.tr/duyurular#3/vb1', 'gizli' => 1]]]);
    $mk = [];
    $mkHmb = Duyurular::kaydet($db, 'hmb', [['baslik' => $mkBaslik, 'url' => 'https://www.hmb.gov.tr/duyuru/vergi-borclari', 'tarih' => '2026-12-10']], '2026-12-13 23:00:00', false, $mk);
    $eq('resmi duyuru: daha az resmî kaynak sonradan gelirse eklenmez (sonraki çekimlerde de)', [$mkHmb, $mk['mukerrer'], (int) $db->value('SELECT COUNT(*) FROM resmi_duyurular')], [0, 1, 1]);
    $mk = [];
    $mkAyni = Duyurular::kaydet($db, 'dijitalgib', [
        ['baslik' => $mkBaslik, 'url' => 'https://dijital.gib.gov.tr/duyurular#3/vb2', 'tarih' => '2026-12-14'],
        ['baslik' => $mkBaslik, 'url' => 'https://dijital.gib.gov.tr/duyurular#3/vb3', 'tarih' => '2026-12-16'],
    ], '2026-12-16 23:00:00', false, $mk);
    $eq('resmi duyuru: aynı kaynakta aynı başlık: ±3 gün içindeki eklenmez, 4 gün sonraki ayrı duyurudur', [$mkAyni, $mk['mukerrer'],
        array_column($db->fetchAll('SELECT url FROM resmi_duyurular ORDER BY id'), 'url')], [1, 1,
        ['https://dijital.gib.gov.tr/duyurular#3/vb1', 'https://dijital.gib.gov.tr/duyurular#3/vb3']]);
    $rdTemizle();
    $mk = [];
    $mkYil = Duyurular::kaydet($db, 'hmb', [
        ['baslik' => 'Vergi Kanunlarında Yapılan Değişikliklere İlişkin Basın Duyurusu', 'url' => 'https://www.hmb.gov.tr/duyuru/basin-2026', 'tarih' => '2026-04-12'],
        ['baslik' => 'Vergi Kanunlarında Yapılan Değişikliklere İlişkin Basın Duyurusu', 'url' => 'https://www.hmb.gov.tr/duyuru/basin-2025', 'tarih' => '2025-04-12'],
        ['baslik' => 'Basın Duyurusu', 'url' => 'https://www.hmb.gov.tr/duyuru/basin-a', 'tarih' => '2026-12-01'],
        ['baslik' => 'Basın Duyurusu', 'url' => 'https://www.hmb.gov.tr/duyuru/basin-b', 'tarih' => '2026-12-01'],
        ['baslik' => 'BASIN AÇIKLAMASI', 'url' => 'https://www.hmb.gov.tr/duyuru/basin-c', 'tarih' => null],
        ['baslik' => 'Basın Açıklaması', 'url' => 'https://www.hmb.gov.tr/duyuru/basin-d', 'tarih' => null],
    ], '2026-12-15 23:00:00', false, $mk);
    $mkTcmb = Duyurular::kaydet($db, 'tcmb', [['baslik' => 'Basın Duyurusu', 'url' => 'https://www.tcmb.gov.tr/basin-a', 'tarih' => '2026-12-01']],
        '2026-12-15 23:00:00', false, $mk);
    $eq('resmi duyuru: farklı yıl aynı başlık ve kısa/genel başlık mükerrer sayılmaz (yanlış birleştirme yok)', [$mkYil, $mkTcmb, $mk['mukerrer']], [6, 1, 0]);
    $rdTemizle();

    // ---------------------------------------------------------------- mükerrer: var olan kayıtların temizliği (migration)
    $mkEkle = static function (string $kaynak, string $baslik, string $url, ?string $tarih, string $bulundu = '2026-12-10 23:00:00') use ($db): int {
        return $db->insert('resmi_duyurular', ['kaynak' => $kaynak, 'baslik' => $baslik, 'url' => $url, 'url_ozet' => hash('sha256', $url),
            'yayim_tarihi' => $tarih, 'bulundu' => $bulundu, 'ilk_cekim' => 0, 'gizli' => 0]);
    };
    $mkEkle('ticaret', 'E-Ticaret Rehberi Yayımlandı Bugün', 'https://ticaret.gov.tr/duyurular/rehber', null);
    $mkEkle('ticaret', 'E-Ticaret Rehberi Yayımlandı Bugün', 'https://www.ticaret.gov.tr/duyurular/rehber/', null);
    $mkEkle('hmb', 'Asgari Ücret Desteğine İlişkin Duyuru', 'https://www.hmb.gov.tr/duyuru/asgari', '2026-12-09');
    $mkEkle('sgk', 'ASGARİ ÜCRET DESTEĞİNE İLİŞKİN DUYURU', 'https://www.sgk.gov.tr/duyuru/asgari', '2026-12-10');
    $mkEkle('hmb', 'Asgari Ücret Desteğine İlişkin Duyuru', 'https://www.hmb.gov.tr/duyuru/asgari-2025', '2025-12-10');
    $mkEkle('tcmb', 'Basın Duyurusu', 'https://www.tcmb.gov.tr/a', '2026-12-10');
    $mkEkle('hmb', 'Basın Duyurusu', 'https://www.hmb.gov.tr/duyuru/b', '2026-12-10');
    $mkSil = Duyurular::mukerrerleriTemizle($db);
    $eq('resmi duyuru: mukerrerleriTemizle bağlantı ve başlık mükerrerlerini siler (en resmî ve en eski kalır), özetleri yeniler; idempotent', [$mkSil,
        array_map(static fn ($r) => $r['kaynak'] . ' ' . $r['url'], $db->fetchAll('SELECT kaynak, url FROM resmi_duyurular ORDER BY id')),
        (int) $db->value('SELECT COUNT(*) FROM resmi_duyurular WHERE url_ozet <> SHA2(url, 256)') === 5 || $db->driver() !== 'mysql',
        Duyurular::mukerrerleriTemizle($db)], [2, ['ticaret https://ticaret.gov.tr/duyurular/rehber', 'sgk https://www.sgk.gov.tr/duyuru/asgari',
        'hmb https://www.hmb.gov.tr/duyuru/asgari-2025', 'tcmb https://www.tcmb.gov.tr/a', 'hmb https://www.hmb.gov.tr/duyuru/b'], true, 0]);
    $rdTemizle();

    // ---------------------------------------------------------------- toplayıcı
    $simdi = '2026-12-15 23:00:00';
    $yanitlar = [
        Duyurular::KAYNAKLAR['sgk']['liste'] => [200, (string) file_get_contents($veri . 'sgk-duyuru.html')],
        Duyurular::KAYNAKLAR['hmb']['liste'] => [200, (string) file_get_contents($veri . 'hmb-posts.json')],
        // ticaret: yanıt yok → bağlantı hatası
    ];
    $t = new Toplayici($sahte($yanitlar), $db, 0.0, $simdi);
    $s1 = $t->calistir();
    $eq('resmi duyuru: bir kaynağın hatası diğerlerini durdurmaz', [$s1['sgk']['eklenen'], $s1['hmb']['eklenen'], $s1['ticaret']['ok'], $s1['ticaret']['hata'] !== ''],
        [2, 1, false, true]);
    $durum = Duyurular::durumlar($db);
    $eq('resmi duyuru: kaynak durumu yazılır', [$durum['sgk']['kayit_sayisi'], $durum['sgk']['son_basari'], $durum['ticaret']['ardisik_hata'],
        $durum['ticaret']['son_basari'], $durum['resmi_gazete']['son_deneme']], [2, $simdi, 1, null, null]);
    $s2 = $t->calistir();
    $eq('resmi duyuru: tekrar kayıt yok', [$s2['sgk']['eklenen'], $s2['hmb']['eklenen'], (int) $db->value('SELECT COUNT(*) FROM resmi_duyurular')], [0, 0, 3]);
    $t->calistir();
    // Bayatlık eşiği sabit test saatine göre (gerçek saate göre birkaç gün sonra sgk da bayat görünür).
    $eq('resmi duyuru: ardışık hata 3 → uyarı', [Duyurular::durumlar($db, $simdi)['ticaret']['ardisik_hata'], Duyurular::durumlar($db, $simdi)['ticaret']['uyari'],
        Duyurular::durumlar($db, $simdi)['sgk']['uyari']], [3, true, false]);
    // Boş liste (yapı değişikliği) hata sayılır; düzelince sayaç sıfırlanır
    $yanitlar[Duyurular::KAYNAKLAR['ticaret']['liste']] = [200, '<html><body>Bakımdayız</body></html>'];
    $s4 = (new Toplayici($sahte($yanitlar), $db, 0.0, $simdi))->kaynak('ticaret');
    $eq('resmi duyuru: boş liste hata sayılır', [$s4['ok'], Duyurular::durumlar($db)['ticaret']['ardisik_hata']], [false, 4]);
    // Fikstürdeki tarihli kayıtlar (müşavir toplantıları) süzgece takılır; tarihli bir konu kaydı eklenir
    $yanitlar[Duyurular::KAYNAKLAR['ticaret']['liste']] = [200, str_replace('<ul class="dizin-content">',
        '<ul class="dizin-content"><li><a href="/duyurular/kdv-iadesi-rehberi"><h5>KDV İadesi Rehberi - 10.12.2026</h5></a></li>', $ticHtml)];
    $s5 = (new Toplayici($sahte($yanitlar), $db, 0.0, $simdi))->kaynak('ticaret');
    $eq('resmi duyuru: başarılı çekim sayacı sıfırlar; konu dışı kayıt eklenmez', [$s5['eklenen'], $s5['bulunan'], Duyurular::durumlar($db)['ticaret']['ardisik_hata'],
        Duyurular::durumlar($db)['ticaret']['son_hata']], [2, 4, 0, '']);
    $eq('resmi duyuru: ilk başarılı çekimdeki tarihsiz kayıt ilk_cekim işaretlenir (tarihliler değil)',
        $db->fetchAll("SELECT yayim_tarihi, ilk_cekim FROM resmi_duyurular WHERE kaynak = 'ticaret' ORDER BY id"),
        [['yayim_tarihi' => '2026-12-10', 'ilk_cekim' => 0], ['yayim_tarihi' => null, 'ilk_cekim' => 1]]);
    $yanitlar[Duyurular::KAYNAKLAR['ticaret']['liste']] = [200, str_replace('<ul class="dizin-content">',
        '<ul class="dizin-content"><li><a href="/duyurular/yeni-tarihsiz-duyuru"><h5>Yeni tarihsiz duyuru</h5></a></li>', $ticHtml)];
    $s6 = (new Toplayici($sahte($yanitlar), $db, 0.0, $simdi))->kaynak('ticaret');
    $eq('resmi duyuru: sonraki çekimdeki tarihsiz kayıt ilk_cekim değil', [$s6['eklenen'],
        (int) $db->value("SELECT ilk_cekim FROM resmi_duyurular WHERE url = 'https://ticaret.gov.tr/duyurular/yeni-tarihsiz-duyuru'")], [1, 0]);
    $yanitlar[Duyurular::KAYNAKLAR['ticaret']['liste']] = [500, 'hata'];
    (new Toplayici($sahte($yanitlar), $db, 0.0, $simdi))->kaynak('ticaret');
    $eq('resmi duyuru: HTTP hatası kısa metinle yazılır', str_contains(Duyurular::durumlar($db)['ticaret']['son_hata'], 'HTTP 500'), true);

    // Bayatlık: son başarılı çekim 48 saatten eskiyse uyarı (hata sayacı artmasa da)
    $bayat = Duyurular::durumlar($db, '2026-12-18 00:00:00');
    $eq('resmi duyuru: 48 saatten eski başarı → bayat uyarısı; taze değil', [$bayat['sgk']['bayat'], $bayat['sgk']['uyari'],
        Duyurular::durumlar($db, '2026-12-16 23:00:00')['sgk']['bayat'], $bayat['resmi_gazete']['bayat']], [true, true, false, false]);
    $eq('resmi duyuru: dosya sorunu yokken boş; son deneme okunur', [Duyurular::dosyaSorunlari(), Duyurular::sonDeneme($db) !== null], [[], true]);

    // Kilit: başka çekim sürerken hiçbir şey yapılmaz
    $kilit = Kilit::al(Toplayici::KILIT);
    $eq('resmi duyuru: kilit tutulurken çekim atlanır', (new Toplayici($sahte($yanitlar), $db, 0.0, $simdi))->calistir(), null);
    $kilit?->birak();

    // ---------------------------------------------------------------- saklama süresi
    $eklenen = Duyurular::kaydet($db, 'sgk', [
        ['baslik' => 'Eski duyuru', 'url' => 'https://www.sgk.gov.tr/eski-1', 'tarih' => '2024-12-01'],
        ['baslik' => 'Sınırdaki duyuru', 'url' => 'https://www.sgk.gov.tr/sinir', 'tarih' => '2024-12-15'],
        ['baslik' => 'Gelecek tarihli', 'url' => 'https://www.sgk.gov.tr/ileri', 'tarih' => '2027-06-01'],
        ['baslik' => 'Geçersiz tarih', 'url' => 'https://www.sgk.gov.tr/gecersiz', 'tarih' => '2026-02-30'],
        ['baslik' => 'Dış bağlantı', 'url' => 'https://ornek.com/x', 'tarih' => '2026-12-01'],
        ['baslik' => '   ', 'url' => 'https://www.sgk.gov.tr/bos', 'tarih' => '2026-12-01'],
    ], $simdi);
    $eq('resmi duyuru: 2 yıldan eski, dış bağlantılı ve boş başlıklı kayıt eklenmez; ileri/geçersiz tarih NULL olur', [$eklenen,
        $db->value('SELECT yayim_tarihi FROM resmi_duyurular WHERE url = ?', ['https://www.sgk.gov.tr/ileri']),
        $db->value('SELECT yayim_tarihi FROM resmi_duyurular WHERE url = ?', ['https://www.sgk.gov.tr/gecersiz'])], [3, null, null]);
    $db->insert('resmi_duyurular', ['kaynak' => 'sgk', 'baslik' => 'Eski kayıt', 'url' => 'https://www.sgk.gov.tr/e2', 'url_ozet' => Duyurular::urlOzet('https://www.sgk.gov.tr/e2'),
        'yayim_tarihi' => '2024-11-30', 'bulundu' => '2024-11-30 23:00:00', 'gizli' => 0]);
    $db->insert('resmi_duyurular', ['kaynak' => 'ticaret', 'baslik' => 'Tarihsiz eski', 'url' => 'https://ticaret.gov.tr/e3', 'url_ozet' => Duyurular::urlOzet('https://ticaret.gov.tr/e3'),
        'yayim_tarihi' => null, 'bulundu' => '2024-12-10 23:00:00', 'gizli' => 0]);
    $eq('resmi duyuru: 2 yıldan eski kayıt silinir (tarihsizde bulunduğu gün)', [Duyurular::eskileriSil($db, $simdi),
        (int) $db->value("SELECT COUNT(*) FROM resmi_duyurular WHERE url = 'https://www.sgk.gov.tr/sinir'")], [2, 1]);

    // ---------------------------------------------------------------- ön yüz listesi
    Duyurular::onbellekTemizle();
    $l = Duyurular::liste(null, 1, 5);
    $eq('resmi duyuru: liste sıralı (yeniden eskiye), sayfalı', [$l['toplam'], $l['sayfa_sayisi'], count($l['kayitlar']), $l['kayitlar'][0]['tarih'] >= $l['kayitlar'][4]['tarih']],
        [9, 2, 5, true]);
    $tic = Duyurular::liste('ticaret', 1)['kayitlar'];
    $eq('resmi duyuru: tarihsiz kayıtta bulunduğu gün ve işaret; ilk çekimdeki tarihsiz kayıt en sonda', [count($tic),
        array_map(static fn ($k) => [$k['tarih'], $k['tarih_kaynakta'], $k['ilk_cekim']], $tic), $tic[0]['kaynak_adi']],
        [3, [['2026-12-15', false, false], ['2026-12-10', true, false], ['2026-12-15', false, true]], 'Ticaret Bakanlığı']);
    $son = Duyurular::liste(null, 2, 5)['kayitlar'];
    $eq('resmi duyuru: tüm kaynaklarda da ilk çekim tarihsizi en sonda', [end($son)['ilk_cekim'], end($son)['kaynak']], [true, 'ticaret']);
    $eq('resmi duyuru: bilinmeyen kaynak boş', Duyurular::liste('yok', 1)['toplam'], 0);
    Duyurular::liste('hmb', 1);
    $gizlenecek = (int) $db->value("SELECT id FROM resmi_duyurular WHERE kaynak = 'hmb' ORDER BY id LIMIT 1");
    $db->update('resmi_duyurular', ['gizli' => 1], 'id = :id', ['id' => $gizlenecek]);
    $eq('resmi duyuru: önbellek temizlenmeden eski liste', Duyurular::liste('hmb', 1)['toplam'], 1);
    Duyurular::onbellekTemizle();
    $eq('resmi duyuru: gizli kayıt listede yok', [Duyurular::liste('hmb', 1)['toplam'], in_array($gizlenecek, array_column(Duyurular::liste('hmb', 1)['kayitlar'], 'id'), true)],
        [0, false]);
    // Kalan: sürüm anahtarı + yeni sürümün tek sayfası
    $eq('resmi duyuru: eski sürüm önbellek dosyaları silinir', count(glob(App\Core\Cache::klasor() . '/resmi_duyurular_*.cache.php') ?: []), 2);

    // ---------------------------------------------------------------- süzgeç öncesinden kalan konu dışı kayıtlar
    $gurultu = static function (string $kaynak, string $baslik, string $url) use ($db, $simdi): void {
        $db->insert('resmi_duyurular', ['kaynak' => $kaynak, 'baslik' => $baslik, 'url' => $url, 'url_ozet' => Duyurular::urlOzet($url),
            'yayim_tarihi' => '2026-12-01', 'bulundu' => $simdi, 'ilk_cekim' => 0, 'gizli' => 0]);
    };
    $oncekiSayi = (int) $db->value('SELECT COUNT(*) FROM resmi_duyurular');
    $gurultu('sgk', 'Görevde Yükselme Yazılı Sınavına İlişkin Duyuru', 'https://www.sgk.gov.tr/g1');
    $gurultu('sgk', 'Emekli Aylıklarında Yeni Dönem', 'https://www.sgk.gov.tr/g2');
    $gurultu('ticaret', 'Sözleşmeli Personel Sınav Sonucu', 'https://personel.ticaret.gov.tr/g3');
    $gurultu('ticaret', 'Bakan Tebrik Mesajı', 'https://ticaret.gov.tr/g4');
    $gurultu('resmi_gazete', 'Atama Kararı', 'https://www.resmigazete.gov.tr/g5');
    $mig = require dirname(__DIR__, 2) . '/database/migrations/0119_resmi_duyuru_konu_disi_temizligi.php';
    $mig['up']($db);
    $eq('0119: süzgece uymayan eski kayıtlar silinir; konu kaydı, süzgeçsiz kaynak ve önceki kayıtlar kalır', [
        $db->fetchAll("SELECT url FROM resmi_duyurular WHERE url LIKE '%/g_' ORDER BY url"),
        (int) $db->value('SELECT COUNT(*) FROM resmi_duyurular'),
    ], [[['url' => 'https://www.resmigazete.gov.tr/g5'], ['url' => 'https://www.sgk.gov.tr/g2']], $oncekiSayi + 2]);
    $mig['up']($db);
    $eq('0119: tekrar çalışınca bir şey silmez', (int) $db->value('SELECT COUNT(*) FROM resmi_duyurular'), $oncekiSayi + 2);
    $db->query("DELETE FROM resmi_duyurular WHERE url LIKE '%/g_'");
    $gurultu('hmb', '7 Aralık 2026 Tarihinde Gerçekleştirilecek İhaleye İlişkin Basın Duyurusu', 'https://www.hmb.gov.tr/duyuru/g6');
    $sT = (new Toplayici($sahte($yanitlar), $db, 0.0, $simdi))->calistir(['hmb']);
    $eq('resmi duyuru: çekim sonrası kaynağın konu dışı eski kaydı silinir, sayaç güncellenir', [$sT['hmb']['ok'], $sT['hmb']['suzulen'],
        (int) $db->value("SELECT COUNT(*) FROM resmi_duyurular WHERE url = 'https://www.hmb.gov.tr/duyuru/g6'"),
        Duyurular::durumlar($db)['hmb']['kayit_sayisi']], [true, 1, 0, 1]);

    // ---------------------------------------------------------------- panel uçları (ayrı süreç, oturum açılmış yönetici)
    if ($db->driver() === 'mysql') {
        $root = dirname(__DIR__, 2);
        $adminYol = '/' . trim((string) Config::get('admin_path', 'yonetim'), '/');
        $yeni = static fn (string $rol): int => $db->insert('admins', ['username' => 'test_rd_' . $rol . getmypid(), 'name' => 'Test', 'email' => 'rd@example.com',
            'password_hash' => password_hash('Resmi-Duyuru-123', PASSWORD_DEFAULT), 'role' => $rol, 'is_active' => 1, 'must_change_password' => 0,
            'created_at' => Database::now()]);
        $rdId = ['icerik' => $yeni('icerik'), 'seo' => $yeni('seo')];
        $script = sys_get_temp_dir() . '/rd-istek-' . getmypid() . '.php';
        file_put_contents($script, '<?php
$o = json_decode((string) file_get_contents($argv[1]), true);
$_SERVER["REQUEST_METHOD"] = $o["m"]; $_SERVER["REQUEST_URI"] = $o["u"]; $_SERVER["SCRIPT_NAME"] = "/index.php";
$_SERVER["HTTP_HOST"] = "localhost"; $_SERVER["REMOTE_ADDR"] = "127.0.0.1"; $_SERVER["HTTP_USER_AGENT"] = "rd-testi";
parse_str((string) parse_url($o["u"], PHP_URL_QUERY), $_GET);
$_POST = $o["p"];
session_save_path(sys_get_temp_dir()); session_name("MA_OTURUM"); session_start();
$_SESSION["admin_id"] = $o["admin"]; $_SESSION["admin_ua"] = hash("sha256", "rd-testi"); $_SESSION["_last"] = time();
$_SESSION["_csrf"] = "deneme-belirteci"; $_COOKIE["MA_OTURUM"] = session_id();
if ($o["m"] === "POST" && $o["csrf"]) { $_POST["_csrf"] = "deneme-belirteci"; }
register_shutdown_function(static function (): void { echo "\n@@KOD:" . http_response_code() . "\n@@FLASH:" . (string) ($_SESSION["_flash"]["msg"]["text"] ?? ""); session_destroy(); });
require ' . var_export($root . '/index.php', true) . ';
');
        $istek = static function (string $m, string $u, array $p = [], string $kim = 'icerik', bool $csrf = true) use ($script, $rdId, $adminYol): array {
            $j = $script . '.json';
            file_put_contents($j, json_encode(['m' => $m, 'u' => $adminYol . $u, 'p' => (object) $p, 'admin' => $rdId[$kim], 'csrf' => $csrf]));
            $cmd = escapeshellarg(PHP_BINARY) . (($ini = php_ini_loaded_file()) ? ' -c ' . escapeshellarg($ini) : '') . ' ' . escapeshellarg($script) . ' ' . escapeshellarg($j) . ' 2>&1';
            $out = (string) shell_exec($cmd);
            @unlink($j);
            $kod = preg_match('/\n@@KOD:(\d+)\n@@FLASH:(.*)$/s', $out, $mm) ? (int) $mm[1] : 0;
            return [$kod, $mm ? substr($out, 0, (int) strrpos($out, "\n@@KOD:")) : $out, trim($mm[2] ?? '')];
        };
        try {
            [$k, $o] = $istek('GET', '/resmi-duyurular');
            $eq('resmi duyuru panel: sayfa açılır, hata yok, menü bağlantısı, uyarı satırı', [$k, (bool) preg_match('/(Warning|Notice|Deprecated|Fatal error|SQLSTATE|Exception:)/', $o),
                str_contains($o, 'href="' . $adminYol . '/resmi-duyurular"'), str_contains($o, 'Haberler (resmî kaynaklar)'), str_contains($o, 'Şimdi çek')],
                [200, false, true, true, true]);
            [$k, $o] = $istek('GET', '/resmi-duyurular?kaynak=ticaret&sayfa=9');
            $eq('resmi duyuru panel: süzgeç ve taşan sayfa; ilk çekimin tarihsizi "Tarih belirtilmemiş"', [$k, substr_count($o, 'ticaret.gov.tr/') >= 3,
                str_contains($o, 'Tarih belirtilmemiş'), str_contains($o, '(bulunduğu gün)')], [200, true, true, true]);
            [$k] = $istek('GET', '/resmi-duyurular', [], 'seo');
            $eq('resmi duyuru panel: seo rolü giremez', $k === 200, false);
            $hedef = (int) $db->value("SELECT id FROM resmi_duyurular WHERE kaynak = 'sgk' AND gizli = 0 ORDER BY id LIMIT 1");
            [$k] = $istek('POST', '/resmi-duyurular/' . $hedef . '/gizle', [], 'icerik', false);
            $eq('resmi duyuru panel: CSRF olmadan gizlenmez', (int) $db->value('SELECT gizli FROM resmi_duyurular WHERE id = ?', [$hedef]), 0);
            [$k, , $fl] = $istek('POST', '/resmi-duyurular/' . $hedef . '/gizle', ['kaynak' => 'sgk', 'sayfa' => '1']);
            $eq('resmi duyuru panel: gizle', [$k, $fl, (int) $db->value('SELECT gizli FROM resmi_duyurular WHERE id = ?', [$hedef]),
                (int) $db->value("SELECT COUNT(*) FROM audit_log WHERE action = 'resmi_duyuru_gizle'") > 0], [302, 'Kayıt sitede gizlendi.', 1, true]);
            [, , $fl] = $istek('POST', '/resmi-duyurular/' . $hedef . '/gizle');
            $eq('resmi duyuru panel: göster', [$fl, (int) $db->value('SELECT gizli FROM resmi_duyurular WHERE id = ?', [$hedef])], ['Kayıt yeniden sitede görünüyor.', 0]);
            [$k, , $fl] = $istek('POST', '/resmi-duyurular/999999/gizle');
            $eq('resmi duyuru panel: olmayan kayıt', [$k, $fl], [302, 'Kayıt bulunamadı.']);
            // "Şimdi çek": son denemeden 10 dk geçmeden ağa çıkılmaz (bu test ağa çıkmaz: son deneme şimdi)
            $db->update('resmi_duyuru_kaynak', ['son_deneme' => Database::now()], 'kaynak = :k', ['k' => 'sgk']);
            $oncekiDeneme = (string) $db->value("SELECT son_deneme FROM resmi_duyuru_kaynak WHERE kaynak = 'hmb'");
            [$k, , $fl] = $istek('POST', '/resmi-duyurular/cek');
            $eq('resmi duyuru panel: Şimdi çek 10 dakika bekler, çekim yapılmaz', [$k, str_contains($fl, 'dakika sonra yeniden deneyin'),
                (string) $db->value("SELECT son_deneme FROM resmi_duyuru_kaynak WHERE kaynak = 'hmb'")], [302, true, $oncekiDeneme]);
        } finally {
            $db->query("DELETE FROM admins WHERE username LIKE 'test_rd_%'");
            @unlink($script);
        }
    }
} finally {
    $rdTemizle();
}
