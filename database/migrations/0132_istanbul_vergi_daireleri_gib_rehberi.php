<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * Kurum rehberi: İstanbul Defterdarlığı ve 64 İstanbul vergi dairesi GİB İstanbul "Adres ve Telefon Bilgileri" rehberiyle
 * (istanbul.gib.gov.tr) eşitlenir. Kaynak dosyalar (kurum-numaralari/vergi-daireleri-istanbul.php, genel.php) aynı değerleri taşır;
 * yöntem ve ham veri İdempotent; SQLite ve MySQL uyumlu.
 *  - Kurum alanları (adres, ilçe, kaynak): alan yalnız önceki aktarılan değeri taşıyorsa yeni değer yazılır; panelden başka bir değer
 *    girilmişse dokunulmaz, audit_log'a "veritabani_guncelle_not" düşülür (aynı not ikinci kez yazılmaz).
 *  - Hizmet binası değişen dairelerde santral/faks satırı yerinde güncellenir: yalnız aynı birim adı ve eski numarayla duruyorsa.
 *  - Rehberde olup kayıtta olmayan numaralar resmî numaraların sonuna eklenir; aynı telefon+dahili resmî satırda (birim adı fark
 *    etmeksizin) zaten varsa eklenmez. Rehberde olmayan eski numaralar silinmez.
 *  - Değişen kurumun updated_at'i ilerler (sayfadaki "Bilgiler … tarihinde alınmıştır" bu tarihi gösterir).
 */
$pdfKaynak = 'GİB İstanbul Vergi Dairesi Başkanlığı — Vergi Dairesi Müdürlükleri servis telefonları (PDF)';
$gibKaynak = static fn (string $vdKod): string => 'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri'
    . '?il=34&katman=Vergi+Daireleri&vdKod=' . $vdKod . ' ; GİB İstanbul Vergi Dairesi Başkanlığı — servis telefonları (PDF)';

// kurum adı => [tür, [alan => [eski, yeni]], [[birim, eski telefon, yeni telefon]], [[birim, telefon, dahili]]]
$veri = static fn (): array => [
    'İstanbul Defterdarlığı' => ['vergi_dairesi',
        [
            'kaynak' => ['GİB — Adres ve Telefon Bilgileri (İstanbul › Defterdarlık › İstanbul Defterdarlığı): https://www.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Defterdarl%C4%B1k&vdKod=%C4%B0stanbul+Defterdarl%C4%B1%C4%9F%C4%B1', 'GİB — Adres ve Telefon Bilgileri (İstanbul › Defterdarlık › İstanbul Defterdarlığı): https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Defterdarl%C4%B1k&vdKod=%C4%B0stanbul+Defterdarl%C4%B1%C4%9F%C4%B1'],
        ],
        [],
        [],
    ],
    'Adalar Vergi Dairesi' => ['vergi_dairesi',
        [
            'kaynak' => [$pdfKaynak, $gibKaynak('ADALAR+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [],
    ],
    'Alemdağ Vergi Dairesi' => ['vergi_dairesi',
        [
            'adres' => ['Yamanevler Mah. Dr. Fazıl Küçük Cd. No:9 Ümraniye/İstanbul', 'Yamanevler Mahallesi Dr. Fazıl Küçük Caddesi No: 9/A Ümraniye/İstanbul'],
            'kaynak' => [$pdfKaynak, $gibKaynak('ALEMDA%C4%9E+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [],
    ],
    'Anadolu Kurumlar Vergi Dairesi' => ['vergi_dairesi',
        [
            'adres' => ['Maliye Kompleksi Bostancı San.Sit. Değirmenyolu Sk. No.18 İçerenköy/Ataşehir', 'İçerenköy Mahallesi Değirmenyolu Caddesi Bostancı Maliye Kompleksi No: 27 Ataşehir/İstanbul'],
            'kaynak' => [$pdfKaynak, $gibKaynak('ANADOLU+KURUMLAR+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [],
    ],
    'Atışalanı Vergi Dairesi' => ['vergi_dairesi',
        [
            'kaynak' => [$pdfKaynak, $gibKaynak('ATI%C5%9EALANI+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [
            ['Faks', '0212 440 80 27', ''],
        ],
    ],
    'Avcılar Vergi Dairesi' => ['vergi_dairesi',
        [
            'adres' => ['Avcılar Hükümet Konağı Cihangir Mah.Ormanlı Caddesi No:55 Avcılar/İstanbul', 'Avcılar Hükümet Konağı Cihangir Mahallesi Ormanlı Caddesi No: 55 Avcılar/İstanbul'],
            'kaynak' => [$pdfKaynak, $gibKaynak('AVCILAR+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [
            ['Sicil Yoklama', '0212 422 00 32', '1434'],
            ['Süpervizör', '0212 422 00 32', '1424'],
            ['Takip Servisi', '0212 422 00 32', '1428'],
            ['Vezne', '0212 422 00 32', '1423'],
            ['Takdir Komisyonu', '0212 422 00 32', '1430'],
        ],
    ],
    'Bakırköy Vergi Dairesi' => ['vergi_dairesi',
        [
            'kaynak' => [$pdfKaynak, $gibKaynak('BAKIRK%C3%96Y+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [],
    ],
    'Başakşehir Vergi Dairesi' => ['vergi_dairesi',
        [
            'adres' => ['Ziya Gökalp Mah. Turgut Özal Cad. İ.O.S.B. Dolapdere Sanayi Sitesi Maliye Kompleksi İkitelli, Başakşehir/İstanbul', 'Ziya Gökalp Mahallesi Turgut Özal Caddesi İ.O.S.B. Dolapdere 27. Ada Sanayi Sitesi Maliye Kompleksi No: 44 İkitelli Başakşehir/İstanbul'],
            'kaynak' => [$pdfKaynak, $gibKaynak('BA%C5%9EAK%C5%9EEH%C4%B0R+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [
            ['Vergilendirme 1', '0212 692 13 13', ''],
            ['Vergilendirme 1', '0212 692 13 14', ''],
            ['Vergilendirme 2', '0212 692 13 15', ''],
            ['Vergilendirme 2', '0212 692 13 16', ''],
            ['Vergilendirme 3', '0212 692 13 17', ''],
            ['Vergilendirme 3', '0212 692 13 18', ''],
            ['Vergilendirme 4', '0212 692 13 19', ''],
            ['Vergilendirme 4', '0212 692 13 20', ''],
            ['Vergilendirme 5', '0212 692 13 21', ''],
            ['Vergilendirme 5', '0212 692 13 22', ''],
            ['Sicil Servisi', '0212 692 13 23', ''],
            ['Sicil Servisi', '0212 692 13 24', ''],
            ['Evrak Kayıt', '0212 692 13 25', ''],
            ['Evrak Kayıt', '0212 692 13 26', ''],
            ['İcra Servisi', '0212 692 13 27', ''],
            ['İcra Servisi', '0212 692 13 28', ''],
            ['Takip Servisi', '0212 692 13 29', ''],
            ['Takip Servisi', '0212 692 13 30', ''],
            ['İhtilaflı İşler', '0212 692 13 31', ''],
            ['Tarama Kontrol', '0212 692 13 32', ''],
            ['Muhasebe Servisi', '0212 692 13 33', ''],
            ['Süpervizör', '0212 692 13 34', ''],
            ['KDV 1', '0212 692 13 35', ''],
            ['KDV 1', '0212 692 13 36', ''],
            ['KDV 2', '0212 692 13 38', ''],
            ['Özlük', '0212 692 13 39', ''],
        ],
    ],
    'Bayrampaşa Vergi Dairesi' => ['vergi_dairesi',
        [
            'adres' => ['Akşemsettin Mah. Adnan Menderes Bul. No:56 Fatih/İstanbul', 'Oruç Reis Mahallesi Tekstilciler Caddesi No:23 Esenler/İstanbul'],
            'ilce' => ['Fatih', 'Esenler'],
            'kaynak' => [$pdfKaynak, $gibKaynak('BAYRAMPA%C5%9EA+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [['Santral', '0212 453 82 00', '0212 440 81 00'], ['Faks', '0212 523 60 64', '0212 440 80 91']],
        [],
    ],
    'Beşiktaş Vergi Dairesi' => ['vergi_dairesi',
        [
            'adres' => ['Mevlüt Pehlivan Cad. Şenol Sok. No:4 Gayrettepe/İstanbul', 'Fulya Mahallesi Mevlüt Pehlivan Caddesi Şenol Sokak No: 4 Şişli/İstanbul'],
            'ilce' => ['Beşiktaş', 'Şişli'],
            'kaynak' => [$pdfKaynak, $gibKaynak('BE%C5%9E%C4%B0KTA%C5%9E+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [
            ['Sekreter', '0212 212 45 41', '3005'],
            ['Özlük', '0212 212 45 41', '3005'],
            ['Süpervizör', '0212 212 45 41', '3063'],
            ['Muhasebe', '0212 212 45 41', '3126'],
        ],
    ],
    'Beyazıt Vergi Dairesi' => ['vergi_dairesi',
        [
            'kaynak' => [$pdfKaynak, $gibKaynak('BEYAZIT+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [],
    ],
    'Beykoz Vergi Dairesi' => ['vergi_dairesi',
        [
            'adres' => ['Yamanevler Mah. Dr. Fazıl Küçük Cd. No:9 Ümraniye/İstanbul', 'Yamanevler Mahallesi Dr. Fazıl Küçük Caddesi No: 9/A Ümraniye/İstanbul'],
            'kaynak' => [$pdfKaynak, $gibKaynak('BEYKOZ+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [],
    ],
    'Beylikdüzü Vergi Dairesi' => ['vergi_dairesi',
        [
            'adres' => ['Avcılar Hükümet Konağı Cihangir Mah.Ormanlı Caddesi No:55 Avcılar/İstanbul', 'Avcılar Hükümet Konağı Cihangir Mahallesi Ormanlı Caddesi No: 55 Avcılar/İstanbul'],
            'kaynak' => [$pdfKaynak, $gibKaynak('BEYL%C4%B0KD%C3%9CZ%C3%9C+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [
            ['Süpervizör', '0212 422 00 32', '1487'],
            ['Arşivler', '0212 422 00 32', '1446'],
            ['Satış Tebligat', '0212 422 00 32', '1480'],
            ['Takdir Komisyonu', '0212 422 00 32', '1486'],
        ],
    ],
    'Beyoğlu Vergi Dairesi' => ['vergi_dairesi',
        [
            'adres' => ['Meşrutiyet Cad. No:289 Şişhane-Beyoğlu/İstanbul', 'Akşemsettin Mahallesi Adnan Menderes Bulvarı (Vatan Caddesi) No:56 Fatih/İstanbul'],
            'ilce' => ['Beyoğlu', 'Fatih'],
            'kaynak' => [$pdfKaynak, $gibKaynak('BEYO%C4%9ELU+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [['Santral', '0212 244 03 83', '0212 453 82 00']],
        [
            ['Evrak Kayıt', '0212 453 85 04', ''],
            ['KDV 1 Servisi', '0212 453 85 13', ''],
            ['KDV 2 Servisi', '0212 453 85 14', ''],
            ['İcra Servisi', '0212 453 85 19', ''],
            ['Takip Servisi', '0212 453 85 23', ''],
            ['Satış Servisi', '0212 453 85 19', ''],
            ['Vergilendirme 2', '0212 453 85 07', ''],
            ['Vergilendirme 3', '0212 453 85 08', ''],
            ['Vergilendirme 4', '0212 453 85 10', ''],
            ['Vergilendirme 5', '0212 453 85 10', ''],
            ['Vergilendirme 6', '0212 453 85 21', ''],
            ['Tarama Kontrol', '0212 453 85 16', ''],
            ['Sicil Yoklama', '0212 453 85 22', ''],
            ['Muhasebe Kayıt', '0212 453 85 00', ''],
            ['Özlük-Mutemetlik', '0212 453 85 09', ''],
            ['İhtilaflı İşler', '0212 453 85 17', ''],
            ['Sekreterlik', '0212 453 84 92', ''],
        ],
    ],
    'Boğaziçi Kurumlar Vergi Dairesi' => ['vergi_dairesi',
        [
            'kaynak' => [$pdfKaynak, $gibKaynak('BO%C4%9EAZ%C4%B0%C3%87%C4%B0+KUR.+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [],
    ],
    'Büyükçekmece Vergi Dairesi' => ['vergi_dairesi',
        [
            'adres' => ['Ulus Mahallesi Özgem Sokak No: 9 Büyükçekmece/İstanbul', 'Ulus Mahallesi Kültür Caddesi Özgem Sokak No: 9 Tepecik Büyükçekmece/İstanbul'],
            'kaynak' => [$pdfKaynak, $gibKaynak('B%C3%9CY%C3%9CK%C3%87EKMECE+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [
            ['Sekreter', '0212 881 33 65', '110'],
            ['Sicil Servisi', '0212 881 33 65', '116'],
            ['Vergilendirme 1', '0212 881 33 65', '121'],
            ['KDV İade 3', '0212 881 33 65', '152'],
            ['Vezne', '0212 881 33 65', '165'],
            ['Nakil Vasıtaları', '0212 881 33 65', '166'],
            ['Tapu Harcı', '0212 881 33 65', '170'],
            ['Sekreter', '0212 881 33 65', '199'],
        ],
    ],
    'Büyük Mükellefler Vergi Dairesi' => ['vergi_dairesi',
        [
            'kaynak' => [$pdfKaynak, $gibKaynak('B%C3%9CY%C3%9CK+M%C3%9CKELLEFLER+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [
            ['Sicil ve Takdir Komisyonu Servisi', '0216 547 40 63', ''],
            ['Sürekli Yükümlülükler 1 Enerji Şirketleri Sektörü', '0216 547 40 76', ''],
            ['Sürekli Yükümlülükler 1 Enerji Şirketleri Sektörü', '0216 547 42 46', ''],
            ['Sürekli Yükümlülükler 3 Teknoloji, Yapı ve Ticaret Şirketleri Sektörü', '0216 547 40 81', ''],
            ['Sürekli Yükümlülükler 3 Teknoloji, Yapı ve Ticaret Şirketleri Sektörü', '0216 547 43 17', ''],
            ['Sürekli Yükümlülükler 4 Kimya Şirketleri Sektörü', '0216 547 40 79', ''],
            ['Sürekli Yükümlülükler 4 Kimya Şirketleri Sektörü', '0216 547 41 95', ''],
            ['Sürekli Yükümlülükler 5 Ağır Sanayi Şirketleri Sektörü', '0216 547 40 35', ''],
            ['Sürekli Yükümlülükler 5 Ağır Sanayi Şirketleri Sektörü', '0216 547 41 57', ''],
            ['KDV-ÖTV İade Teknoloji ve Ticaret Şirketleri', '0216 547 40 74', ''],
            ['KDV-ÖTV İade Teknoloji ve Ticaret Şirketleri', '0216 547 41 78', ''],
            ['KDV-ÖTV İade Yapı ve Hafif Sanayi Şirketleri', '0216 547 40 73', ''],
            ['KDV-ÖTV İade Yapı ve Hafif Sanayi Şirketleri', '0216 547 41 28', ''],
            ['KDV-ÖTV İade Kimya Sanayi Şirketleri', '0216 547 40 77', ''],
            ['KDV-ÖTV İade Kimya Sanayi Şirketleri', '0216 547 41 21', ''],
            ['KDV-ÖTV İade Ağır Sanayi Şirketleri', '0216 547 41 29', ''],
            ['KDV-ÖTV İade Ağır Sanayi Şirketleri', '0216 547 42 84', ''],
            ['KDV-ÖTV İade Enerji ve Lojistik Şirketleri', '0216 547 40 73', ''],
            ['KDV-ÖTV İade Enerji ve Lojistik Şirketleri', '0216 547 41 05', ''],
            ['Tarama ve Kontrol Servisi', '0216 547 40 76', ''],
            ['Tarama ve Kontrol Servisi', '0216 547 42 66', ''],
            ['Ön Tespit ve İzah', '0216 547 42 66', ''],
            ['Ön Tespit ve İzah', '0216 547 42 51', ''],
            ['Açık İhracat İşlemleri Servisi', '0216 547 42 67', ''],
            ['Açık İhracat İşlemleri Servisi', '0216 547 42 09', ''],
            ['Takip İcra ve Satış', '0216 547 40 77', ''],
            ['Takip İcra ve Satış', '0216 547 42 34', ''],
            ['Dava Destek Servisi', '0216 547 40 35', ''],
            ['Dava Destek Servisi', '0216 547 42 64', ''],
            ['Muhasebe Kayıt Servisi', '0216 547 40 71', ''],
            ['Muhasebe Kayıt Servisi', '0216 547 42 28', ''],
            ['Özlük Yazışma ve Arşiv', '0216 547 40 81', ''],
            ['Özlük Yazışma ve Arşiv', '0216 547 42 47', ''],
            ['Süpervizör', '0216 547 40 44', ''],
            ['Evrak Kayıt', '0216 547 40 74', ''],
            ['Evrak Kayıt', '0216 547 42 00', ''],
        ],
    ],
    'Çamlıca İhtisas Vergi Dairesi' => ['vergi_dairesi',
        [
            'adres' => ['Yamanevler Mah. Dr. Fazıl Küçük Cd. No:9 Ümraniye/İstanbul', 'Yamanevler Mahallesi Dr. Fazıl Küçük Caddesi No: 9/A Ümraniye/İstanbul'],
            'kaynak' => [$pdfKaynak, $gibKaynak('%C3%87AMLICA+%C4%B0HT%C4%B0SAS+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [],
    ],
    'Davutpaşa Vergi Dairesi' => ['vergi_dairesi',
        [
            'adres' => ['Akşemsettin Mahallesi Adnan Menderes Bulvarı No:56 Fatih/İstanbul', 'Akşemsettin Mahallesi Adnan Menderes Vatan Bulvarı No: 56 Fatih/İstanbul'],
            'kaynak' => [$pdfKaynak, $gibKaynak('DAVUTPA%C5%9EA+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [],
    ],
    'Erenköy Vergi Dairesi' => ['vergi_dairesi',
        [
            'adres' => ['Maliye Kompleksi Bostancı San. Sitesi Değirmen Yolu Sok. No:18 İçerenköy/Ataşehir/İstanbul', 'Bostancı Maliye Kompleksi İçerenköy Mahallesi Değirmenyolu Caddesi No: 29 Ataşehir/İstanbul'],
            'kaynak' => [$pdfKaynak, $gibKaynak('ERENK%C3%96Y+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [],
    ],
    'Esenler Vergi Dairesi' => ['vergi_dairesi',
        [
            'kaynak' => [$pdfKaynak, $gibKaynak('ESENLER+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [],
    ],
    'Esenyurt Vergi Dairesi' => ['vergi_dairesi',
        [
            'adres' => ['Namık Kemal Mah.Doğan Aras cd. No:79 K:3 Esenyurt/İstanbul', 'Esenyurt Hükümet Konağı Zafer Mahallesi Deniz Gezmiş Caddesi No: 3 Kat: 2-3 Esenyurt/İstanbul'],
            'kaynak' => [$pdfKaynak, $gibKaynak('ESENYURT+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [],
    ],
    'Fatih Vergi Dairesi' => ['vergi_dairesi',
        [
            'kaynak' => [$pdfKaynak, $gibKaynak('FAT%C4%B0H+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [],
    ],
    'Gaziosmanpaşa Vergi Dairesi' => ['vergi_dairesi',
        [
            'kaynak' => [$pdfKaynak, $gibKaynak('GAZ%C4%B0OSMANPA%C5%9EA+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [],
    ],
    'Göztepe Vergi Dairesi' => ['vergi_dairesi',
        [
            'adres' => ['Halitağa Caddesi No:31 Kadıköy/İstanbul', 'Bostancı Maliye Kompleksi İçerenköy Mahallesi Değirmenyolu Caddesi No: 27 Ataşehir/İstanbul'],
            'ilce' => ['Kadıköy', 'Ataşehir'],
            'kaynak' => [$pdfKaynak, $gibKaynak('G%C3%96ZTEPE+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [['Santral', '0216 414 53 75', '0216 655 06 00'], ['Faks', '0216 330 66 57', '0216 570 10 27']],
        [],
    ],
    'Güneşli Vergi Dairesi' => ['vergi_dairesi',
        [
            'kaynak' => [$pdfKaynak, $gibKaynak('G%C3%9CNE%C5%9EL%C4%B0+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [
            ['Faks', '0212 484 30 26', ''],
        ],
    ],
    'Güngören Vergi Dairesi' => ['vergi_dairesi',
        [
            'kaynak' => [$pdfKaynak, $gibKaynak('G%C3%9CNG%C3%96REN+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [],
    ],
    'Haliç İhtisas Vergi Dairesi' => ['vergi_dairesi',
        [
            'kaynak' => [$pdfKaynak, $gibKaynak('HAL%C4%B0%C3%87+%C4%B0HT%C4%B0SAS+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [
            ['KDV İade 2', '0212 453 82 60', ''],
            ['Tarama Kontrol - Dava Takip', '0212 453 85 71', ''],
        ],
    ],
    'Halkalı Vergi Dairesi' => ['vergi_dairesi',
        [
            'adres' => ['Ziya Gökalp Mah. Turgut Özal Cad. İ.O.S.B. Dolapdere Sanayi Sitesi Maliye Kompleksi İkitelli, Başakşehir/İstanbul', 'Ziya Gökalp Mahallesi Turgut Özal Caddesi İ.O.S.B. Dolapdere 27. Ada Sanayi Sitesi Maliye Kompleksi No: 44 İkitelli Başakşehir/İstanbul'],
            'kaynak' => [$pdfKaynak, $gibKaynak('HALKALI+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [
            ['Süpervizör', '0212 692 12 82', ''],
            ['10 No\'lu Takdir Komisyonu', '0212 692 12 87', ''],
            ['10 No\'lu Takdir Komisyonu', '0212 692 12 88', ''],
        ],
    ],
    'Hisar Veraset ve Harçlar Vergi Dairesi' => ['vergi_dairesi',
        [
            'adres' => ['Hobyar Mah. Yalıköşkü Cad. No:16-1 Sirkeci/İstanbul', 'Alemdar Mahallesi Ankara Caddesi Hükümet Konağı Sokak No:11 Cağaloğlu Fatih/İstanbul'],
            'kaynak' => [$pdfKaynak, $gibKaynak('H%C4%B0SAR+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [['Santral', '0212 527 47 96', '0212 402 61 00'], ['Faks', '0212 527 83 86', '0212 402 65 65']],
        [],
    ],
    'Hocapaşa Vergi Dairesi' => ['vergi_dairesi',
        [
            'kaynak' => [$pdfKaynak, $gibKaynak('HOCAPA%C5%9EA+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [
            ['Vergilendirme 2', '0212 453 84 71', ''],
            ['Tarama Kontrol', '0212 453 82 64', ''],
            ['Tarama Kontrol', '0212 453 84 70', ''],
            ['Süpervizör', '0212 453 84 65', ''],
            ['Takdir Komisyonu', '0212 453 84 66', ''],
        ],
    ],
    'İkitelli Vergi Dairesi' => ['vergi_dairesi',
        [
            'adres' => ['Ziya Gökalp Mah. Turgut Özal Cad. İ.O.S.B. Dolapdere Sanayi Sitesi Maliye Kompleksi İkitelli, Başakşehir/İstanbul', 'Ziya Gökalp Mahallesi Turgut Özal Caddesi İ.O.S.B. Dolapdere 27. Ada Sanayi Sitesi Maliye Kompleksi No: 44 İkitelli Başakşehir/İstanbul'],
            'kaynak' => [$pdfKaynak, $gibKaynak('%C4%B0K%C4%B0TELL%C4%B0+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [
            ['Vezne', '0212 692 12 26', ''],
            ['Süpervizör', '0212 692 12 32', ''],
        ],
    ],
    'Kadıköy Vergi Dairesi' => ['vergi_dairesi',
        [
            'adres' => ['Halitağa Caddesi No:31 Kadıköy/İstanbul', 'Bostancı Maliye Kompleksi İçerenköy Mahallesi Değirmenyolu Caddesi No: 27 Ataşehir/İstanbul'],
            'ilce' => ['Kadıköy', 'Ataşehir'],
            'kaynak' => [$pdfKaynak, $gibKaynak('KADIK%C3%96Y+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [['Santral', '0216 414 53 75', '0216 655 06 00']],
        [],
    ],
    'Kağıthane Vergi Dairesi' => ['vergi_dairesi',
        [
            'adres' => ['Halide Edip Adıvar Mah. Darulaceze Cad. No:7 Şişli', 'Maliye Kompleksi Halide Edip Adıvar Mahallesi Darulaceze Caddesi No: 7 Şişli/İstanbul'],
            'kaynak' => [$pdfKaynak, $gibKaynak('KA%C4%9EITHANE+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [],
    ],
    'Kartal Vergi Dairesi' => ['vergi_dairesi',
        [
            'adres' => ['Hürriyet Mahallesi Yakacık D-100 Kuzey Yanyol Caddesi No:47/A-B Kartal/İstanbul', 'Hürriyet Mahallesi Yakacık D-100 Kuzey Yanyol Caddesi No: 47/A-B Kat: 4-5 Kartal/İstanbul'],
            'kaynak' => [$pdfKaynak, $gibKaynak('KARTAL+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [],
    ],
    'Kasımpaşa Vergi Dairesi' => ['vergi_dairesi',
        [
            'adres' => ['Halide Edip Adıvar Mah. Darulaceze Cad. No:7 Şişli', 'Maliye Kompleksi Halide Edip Adıvar Mahallesi Darulaceze Caddesi No:7 Şişli/İstanbul'],
            'kaynak' => [$pdfKaynak, $gibKaynak('KASIMPA%C5%9EA+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [],
    ],
    'Kocasinan Vergi Dairesi' => ['vergi_dairesi',
        [
            'kaynak' => [$pdfKaynak, $gibKaynak('KOCAS%C4%B0NAN+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [],
    ],
    'Kozyatağı Vergi Dairesi' => ['vergi_dairesi',
        [
            'adres' => ['Maliye Kompleksi Bostancı Sanayi Sitesi Değirmen Yolu Sok. No:18 İçerenköy/Ataşehir/İstanbul', 'Bostancı Maliye Kompleksi İçerenköy Mahallesi Değirmenyolu Caddesi No: 29 Ataşehir/İstanbul'],
            'kaynak' => [$pdfKaynak, $gibKaynak('KOZYATA%C4%9EI+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [],
    ],
    'Küçükçekmece Vergi Dairesi' => ['vergi_dairesi',
        [
            'adres' => ['Ziya Gökalp Mah. Turgut Özal Cad. İ.O.S.B. Dolapdere Sanayi Sitesi Maliye Kompleksi İkitelli, Başakşehir/İstanbul', 'Ziya Gökalp Mahallesi Turgut Özal Caddesi İ.O.S.B. Dolapdere 27. Ada Sanayi Sitesi Maliye Kompleksi No: 44 İkitelli Başakşehir/İstanbul'],
            'kaynak' => [$pdfKaynak, $gibKaynak('K%C3%9C%C3%87%C3%9CK%C3%87EKMECE+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [
            ['Süpervizör', '0212 692 12 56', ''],
        ],
    ],
    'Küçükköy Vergi Dairesi' => ['vergi_dairesi',
        [
            'kaynak' => [$pdfKaynak, $gibKaynak('K%C3%9C%C3%87%C3%9CKK%C3%96Y+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [],
    ],
    'Küçükyalı Vergi Dairesi' => ['vergi_dairesi',
        [
            'adres' => ['Hürriyet Mahallesi Yakacık D-100 Kuzey Yanyol Caddesi No:47/A-B Kartal/İstanbul', 'Hürriyet Mahallesi Yakacık D-100 Kuzey Yanyol Caddesi No: 47/A-B Kat: 2-3 Kartal/İstanbul'],
            'kaynak' => [$pdfKaynak, $gibKaynak('K%C3%9C%C3%87%C3%9CKYALI+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [],
    ],
    'Marmara Kurumlar Vergi Dairesi' => ['vergi_dairesi',
        [
            'kaynak' => [$pdfKaynak, $gibKaynak('MARMARA+KUR.+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [],
    ],
    'Maslak Vergi Dairesi' => ['vergi_dairesi',
        [
            'adres' => ['Halide Edip Adıvar Mah. Darulaceze Cad. No:7 Şişli', 'Maliye Kompleksi Halide Edip Adıvar Mahallesi Darulaceze Caddesi No: 7 Şişli/İstanbul'],
            'kaynak' => [$pdfKaynak, $gibKaynak('MASLAK+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [],
    ],
    'Mecidiyeköy Vergi Dairesi' => ['vergi_dairesi',
        [
            'adres' => ['Mevlüt Pehlivan Cad. Şenol Sok. No:4 Gayrettepe/İstanbul', 'Fulya Mahallesi Mevlüt Pehlivan Caddesi Şenol Sokak No: 4 Şişli/İstanbul'],
            'ilce' => ['Beşiktaş', 'Şişli'],
            'kaynak' => [$pdfKaynak, $gibKaynak('MEC%C4%B0D%C4%B0YEK%C3%96Y+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [
            ['Sekreter', '0212 212 45 41', '3003'],
            ['Özlük', '0212 212 45 41', '3003'],
            ['Süpervizör', '0212 212 45 41', '3129'],
        ],
    ],
    'Merter Vergi Dairesi' => ['vergi_dairesi',
        [
            'kaynak' => [$pdfKaynak, $gibKaynak('MERTER+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [],
    ],
    'Nakil Vasıtaları Vergi Dairesi' => ['vergi_dairesi',
        [
            'adres' => ['Yamanevler Mah. Dr. Fazıl Küçük Cd. No:9 Ümraniye/İstanbul', 'Yamanevler Mahallesi Dr. Fazıl Küçük Caddesi No: 9/A Ümraniye/İstanbul'],
            'kaynak' => [$pdfKaynak, $gibKaynak('NAK%C4%B0L+VASITA+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [
            ['Santral', '0216 613 22 22', ''],
        ],
    ],
    'Pendik Vergi Dairesi' => ['vergi_dairesi',
        [
            'adres' => ['Hürriyet Mahallesi Yakacık D-100 Kuzey Yanyol Caddesi No:47/A-B Kartal/İstanbul', 'Hürriyet Mahallesi Yakacık D-100 Kuzey Yanyol Caddesi No: 47/A-B Kat: 4-5 Kartal/İstanbul'],
            'kaynak' => [$pdfKaynak, $gibKaynak('PEND%C4%B0K+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [],
    ],
    'Rıhtım Veraset ve Harçlar Vergi Dairesi' => ['vergi_dairesi',
        [
            'adres' => ['Maliye Kompleksi Bostancı San. Sitesi Değirmen Yolu Sok. No:18 İçerenköy/Ataşehir/İstanbul', 'Bostancı Maliye Kompleksi İçerenköy Mahallesi Değirmenyolu Caddesi No: 27 Ataşehir/İstanbul'],
            'kaynak' => [$pdfKaynak, $gibKaynak('RIHTIM+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [],
    ],
    'Sarıgazi Vergi Dairesi' => ['vergi_dairesi',
        [
            'adres' => ['Yamanevler Mah. Dr. Fazıl Küçük Cd. No:9 Ümraniye/İstanbul', 'Yamanevler Mahallesi Dr. Fazıl Küçük Caddesi No: 9/A Ümraniye/İstanbul'],
            'kaynak' => [$pdfKaynak, $gibKaynak('SARIGAZ%C4%B0+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [],
    ],
    'Sarıyer Vergi Dairesi' => ['vergi_dairesi',
        [
            'adres' => ['Büyükdere Mah. Çayırbaşı Cad. No:125 Sarıyer/İstanbul', 'Akşemsettin Mahallesi Adnan Menderes Bul. No: 56 Fatih/İstanbul'],
            'ilce' => ['Sarıyer', 'Fatih'],
            'kaynak' => [$pdfKaynak, $gibKaynak('SARIYER+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [['Santral', '0212 242 22 61', '0212 453 82 00'], ['Faks', '0212 242 22 64', '0212 453 84 92']],
        [
            ['Vergilendirme 1', '0212 453 60 14', ''],
            ['Vergilendirme 2', '0212 453 60 12', ''],
            ['Vergilendirme 3', '0212 453 60 16', ''],
            ['Vergilendirme 4 (GMSİ)', '0212 453 60 15', ''],
            ['Özlük', '0212 453 60 32', ''],
            ['Sekreter', '0212 453 89 11', ''],
            ['Tarama Kontrol', '0212 453 60 18', ''],
            ['KDV', '0212 453 60 05', ''],
            ['Muhasebe Kayıt', '0212 453 60 17', ''],
            ['Sicil Yoklama', '0212 453 60 10', ''],
            ['İcra Satış', '0212 453 60 08', ''],
            ['Hesap Takip', '0212 453 60 07', ''],
            ['Evrak Kayıt', '0212 453 60 11', ''],
            ['Takdir Komisyonu', '0212 453 60 04', ''],
            ['İhtilaflı İşler', '0212 453 60 13', ''],
            ['Süreksizler', '0212 453 60 06', ''],
        ],
    ],
    'Silivri Vergi Dairesi' => ['vergi_dairesi',
        [
            'adres' => ['Piri Mehmet Paşa Mah. Albay Yunus Dirik Cad. No:50/1 Silivri-İstanbul', 'Piri Mehmet Paşa Mahallesi Atatürk Caddesi No: 47 Silivri/İstanbul'],
            'kaynak' => [$pdfKaynak, $gibKaynak('S%C4%B0L%C4%B0VR%C4%B0+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [],
    ],
    'Sultanbeyli Vergi Dairesi' => ['vergi_dairesi',
        [
            'adres' => ['Hürriyet Mahallesi Yakacık D-100 Kuzey Yanyol Caddesi No:47/A-B Kartal/İstanbul', 'Hürriyet Mahallesi Yakacık D-100 Kuzey Yanyol Caddesi No: 47 B Blok Zemin Kat Kartal/İstanbul'],
            'kaynak' => [$pdfKaynak, $gibKaynak('SULTANBEYL%C4%B0+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [
            ['Faks', '0216 301 42 06', ''],
        ],
    ],
    'Şile Vergi Dairesi' => ['vergi_dairesi',
        [
            'adres' => ['Çavuş Mah. Üsküdar Cad. Şile/İstanbul', 'Çavuş Mahallesi Üsküdar Caddesi No: 10 Şile/İstanbul'],
            'kaynak' => [$pdfKaynak, $gibKaynak('%C5%9E%C4%B0LE+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [],
    ],
    'Şişli Vergi Dairesi' => ['vergi_dairesi',
        [
            'adres' => ['Mevlüt Pehlivan Cad. Şenol Sok. No:4 Gayrettepe/İstanbul', 'Fulya Mahallesi Mevlüt Pehlivan Caddesi Şenol Sokak No: 4 Şişli/İstanbul'],
            'ilce' => ['Beşiktaş', 'Şişli'],
            'kaynak' => [$pdfKaynak, $gibKaynak('%C5%9E%C4%B0%C5%9EL%C4%B0+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [
            ['Sekreter', '0212 212 45 41', '3001'],
            ['Özlük', '0212 212 45 41', '3042'],
            ['Süpervizör', '0212 212 45 41', '3041'],
            ['KDV 1', '0212 212 45 41', '3025'],
        ],
    ],
    'Tuna Vergi Dairesi' => ['vergi_dairesi',
        [
            'kaynak' => [$pdfKaynak, $gibKaynak('TUNA+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [],
    ],
    'Tuzla Vergi Dairesi' => ['vergi_dairesi',
        [
            'adres' => ['Hürriyet Mah.Yakacık D-100 Kuzey Yanyol Cd.No:47/A B Blok Kartal/İstanbul', 'Hürriyet Mahallesi Yakacık D-100 Kuzey Yanyol Caddesi No: 47/A B Blok Kat: 2-3 Kartal/İstanbul'],
            'kaynak' => [$pdfKaynak, $gibKaynak('TUZLA+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [],
    ],
    'Ümraniye Vergi Dairesi' => ['vergi_dairesi',
        [
            'adres' => ['Yamanevler Mah. Dr. Fazıl Küçük Cd. No:9 Ümraniye/İstanbul', 'Yamanevler Mahallesi Dr. Fazıl Küçük Caddesi No: 9/A Ümraniye/İstanbul'],
            'kaynak' => [$pdfKaynak, $gibKaynak('%C3%9CMRAN%C4%B0YE+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [],
    ],
    'Üsküdar Vergi Dairesi' => ['vergi_dairesi',
        [
            'adres' => ['Yamanevler Mah. Dr. Fazıl Küçük Cd. No:9 Ümraniye/İstanbul', 'Yamanevler Mahallesi Dr. Fazıl Küçük Caddesi No: 9/A Ümraniye/İstanbul'],
            'kaynak' => [$pdfKaynak, $gibKaynak('%C3%9CSK%C3%9CDAR+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [
            ['Faks', '0216 495 57 93', ''],
        ],
    ],
    'Vatan İhtisas Vergi Dairesi' => ['vergi_dairesi',
        [
            'kaynak' => [$pdfKaynak, $gibKaynak('VATAN+%C4%B0HT%C4%B0SAS+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [
            ['Süpervizör', '0212 453 82 56', ''],
        ],
    ],
    'Yakacık Vergi Dairesi' => ['vergi_dairesi',
        [
            'adres' => ['Hürriyet Mahallesi Yakacık D-100 Kuzey Yanyol Caddesi No:47/A-B Kartal/İstanbul', 'Hürriyet Mahallesi Yakacık D-100 Kuzey Yanyol Caddesi No: 47 A Blok Zemin Kat Kartal/İstanbul'],
            'kaynak' => [$pdfKaynak, $gibKaynak('YAKACIK+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [],
    ],
    'Yeditepe Veraset ve Harçlar Vergi Dairesi' => ['vergi_dairesi',
        [
            'kaynak' => [$pdfKaynak, $gibKaynak('YED%C4%B0TEPE+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [
            ['Santral', '0212 453 82 00', ''],
        ],
    ],
    'Yenibosna Vergi Dairesi' => ['vergi_dairesi',
        [
            'kaynak' => [$pdfKaynak, $gibKaynak('YEN%C4%B0BOSNA+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [],
    ],
    'Yenikapı Vergi Dairesi' => ['vergi_dairesi',
        [
            'kaynak' => [$pdfKaynak, $gibKaynak('YEN%C4%B0KAPI+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [],
    ],
    'Zeytinburnu Vergi Dairesi' => ['vergi_dairesi',
        [
            'kaynak' => [$pdfKaynak, $gibKaynak('ZEYT%C4%B0NBURNU+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [],
    ],
    'Zincirlikuyu Vergi Dairesi' => ['vergi_dairesi',
        [
            'adres' => ['Halide Edip Adıvar Mah. Darulaceze Cad. No:7 Şişli', 'Maliye Kompleksi Halide Edip Adıvar Mahallesi Darulaceze Caddesi No: 7 Şişli/İstanbul'],
            'kaynak' => [$pdfKaynak, $gibKaynak('Z%C4%B0NC%C4%B0RL%C4%B0KUYU+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.')],
        ],
        [],
        [],
    ],
];

return [
    'description' => 'Kurum rehberi: İstanbul vergi daireleri GİB İstanbul adres-telefon rehberiyle eşitlendi',
    'veri' => $veri,
    'up' => static function (Database $db) use ($veri): void {
        $now = Database::now();
        $notlar = [];
        $rakam = static fn (string $s): string => (string) preg_replace('/\D/', '', $s);
        foreach ($veri() as $ad => [$tur, $alanlar, $guncelle, $ekle]) {
            $k = $db->fetch('SELECT * FROM kurumlar WHERE ad = ? AND tur = ? AND il = ?', [$ad, $tur, 'İstanbul']);
            if (!$k) {
                $notlar[] = "{$ad} kaydı bulunamadı; GİB İstanbul adres-telefon rehberindeki numaraları elle ekleyin";
                continue;
            }
            $degisti = false;
            $set = [];
            foreach ($alanlar as $alan => [$eski, $yeni]) {
                $mevcut = trim((string) $k[$alan]);
                if ($mevcut === $yeni) {
                    continue;
                }
                if ($mevcut === $eski) {
                    $set[$alan] = $yeni;
                } else {
                    $notlar[] = "{$ad} {$alan} alanı panelden değiştirilmiş (\"{$mevcut}\"); GİB rehberindeki değer \"{$yeni}\", elle kontrol edin";
                }
            }
            if ($set) {
                $db->update('kurumlar', $set, 'id = :id', ['id' => $k['id']]);
                $degisti = true;
            }
            $numaralar = $db->fetchAll('SELECT id, birim, telefon, dahili, kaynak_turu, sort_order FROM kurum_numaralari WHERE kurum_id = ?', [$k['id']]);
            $varMi = static function (string $tel, string $dah) use (&$numaralar, $rakam): bool {
                foreach ($numaralar as $n) {
                    // Derleme satırı sayılmaz: GİB'de geçen derleme numarası resmî birim adıyla ayrıca eklenir
                    if ($n['kaynak_turu'] === 'resmi' && $rakam((string) $n['telefon']) === $rakam($tel) && $rakam((string) $n['dahili']) === $rakam($dah)) {
                        return true;
                    }
                }
                return false;
            };
            foreach ($guncelle as [$birim, $eski, $yeni]) {
                if ($varMi($yeni, '')) {
                    continue;
                }
                $satir = null;
                foreach ($numaralar as $i => $n) {
                    if ((string) $n['birim'] === $birim && (string) $n['telefon'] === $eski) {
                        $satir = $i;
                        break;
                    }
                }
                if ($satir === null) {
                    $notlar[] = "{$ad} {$birim} {$eski} satırı panelden değiştirilmiş ya da silinmiş; GİB rehberindeki numara {$yeni}, elle kontrol edin";
                    continue;
                }
                $db->update('kurum_numaralari', ['telefon' => $yeni, 'updated_at' => $now], 'id = :id', ['id' => $numaralar[$satir]['id']]);
                $numaralar[$satir]['telefon'] = $yeni;
                $degisti = true;
            }
            // Aynı numara farklı birimlerde geçebilir (ör. sekreter ve özlük aynı dahili): yalnız kayıtta hiç olmayan numaralar eklenir.
            // Yeni kurulumda resmî numaralar derleme numaralarından önce gelir: eklenenler son resmî satırın ardına yazılır, sonraki
            // (derleme) satırlar eklenen sayı kadar kaydırılır
            $yeniler = array_values(array_filter($ekle, static fn ($e) => !$varMi($e[1], $e[2])));
            $tekil = [];
            foreach ($yeniler as $e) {
                $tekil[mb_strtolower($e[0]) . '|' . $rakam($e[1]) . '|' . $rakam($e[2])] ??= $e;
            }
            $yeniler = array_values($tekil);
            if ($yeniler) {
                $sira = (int) max([0, ...array_map(static fn ($n) => (int) $n['sort_order'], array_filter($numaralar, static fn ($n) => $n['kaynak_turu'] === 'resmi'))]);
                $kaydir = 10 * count($yeniler);
                foreach ($numaralar as $n) {
                    if ((int) $n['sort_order'] > $sira) {
                        $db->update('kurum_numaralari', ['sort_order' => (int) $n['sort_order'] + $kaydir], 'id = :id', ['id' => $n['id']]);
                    }
                }
                foreach ($yeniler as [$birim, $tel, $dah]) {
                    $sira += 10;
                    $db->insert('kurum_numaralari', ['kurum_id' => $k['id'], 'birim' => $birim, 'telefon' => $tel, 'dahili' => $dah, 'aciklama' => '',
                        'kaynak_turu' => 'resmi', 'gizli' => 0, 'sort_order' => $sira, 'updated_at' => $now]);
                }
                $degisti = true;
            }
            if ($degisti) {
                $db->update('kurumlar', ['updated_at' => $now], 'id = :id', ['id' => $k['id']]);
            }
        }
        foreach ($notlar as $not) {
            $detay = mb_substr('0132: ' . $not, 0, 500);
            if ($db->fetch("SELECT id FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail = ?", [$detay])) {
                continue;
            }
            $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => $detay, 'ip' => '', 'created_at' => $now]);
            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, $detay . "\n");
            }
        }
        Cache::clear();
    },
];
