<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * Kurum rehberi: GİB İstanbul "Adres ve Telefon Bilgileri" rehberinin (istanbul.gib.gov.tr) ikinci uygulaması (0132'nin devamı; GİB'deki
 * ve sitedeki numaralar ikisi de geçerli sayılır, GİB'de olmayan numara silinmez). Kaynak dosyalar (kurum-numaralari/vergi-daireleri-istanbul.php,
 * gib-istanbul-birimleri.php) aynı değerleri taşır; yöntem ve ham veri İdempotent; SQLite ve MySQL uyumlu.
 *  - guncelle: aynı vergi dairesinde aynı birim adı için GİB farklı numara/dahili veriyorsa satır GİB değerine çekilir (çoğunda yalnız dahilisi
 *    olan satıra santral numarası eklenir; Büyükçekmece'nin "PDF tablosu kaymalı" derleme satırları resmî olur). Satır yalnız eski birim adı,
 *    telefonu ve dahilisiyle duruyorsa güncellenir; panelden değiştirilmişse dokunulmaz, audit_log'a not düşülür.
 *  - birlestir: aynı birim adıyla biri GİB'in verdiği iki satır oluşmuşsa (0132 eski numarayı bırakıp GİB'inkini eklemişti) eski satır
 *    silinir. Yalnız aynı (normalize) birim adında GİB değeri kayıtta duruyorsa silinir; durmuyorsa eski satır GİB değerine çekilir.
 *    Farklı adlı birimlere (ör. "Müdür" doğrudan hattı) ve birden çok eski satırlı gruplara (santral listeleri) dokunulmaz.
 *  - kurumlar: vergi dairesi dışındaki 91 Defterdarlık birimi (tür defterdarlik) ve Kocamustafapaşa VD (tasfiye hâlinde) yalnız aynı ad ve
 *    ilde kurum yoksa, numaralarıyla eklenir; sıra numarası yeni kurulumla aynı (dizinin sonu, mevcut sıralar kaymaz).
 *  - Kurum sayfası başlığı: adı uzun 21 yeni kurumun seo_meta kısa başlığı (database/content/seo.php).
 *  - Değişen kurumun updated_at'i ilerler.
 */
$veri = static fn (): array => [
    'guncelle' => [
        'Avcılar Vergi Dairesi' => [
            ['Vergilendirme 1 Servisi', '', '1419', '0212 422 00 32', '1419'],
            ['Vergilendirme 2 Servisi', '', '1432', '0212 422 00 32', '1432'],
            ['Vergilendirme 3 Servisi', '', '1420', '0212 422 00 32', '1420'],
            ['Vergilendirme 4 Servisi', '', '1421', '0212 422 00 32', '1421'],
            ['Vergilendirme 5 Servisi', '', '1422', '0212 422 00 32', '1422'],
            ['İhtilaflı İşler Servisi', '', '1431', '0212 422 00 32', '1431'],
            ['Satış Servisi', '', '1425', '0212 422 00 32', '1425'],
            ['İcra Servisi', '', '1429', '0212 422 00 32', '1429'],
            ['Sekreter', '', '1412', '0212 422 50 42', ''],
        ],
        'Beşiktaş Vergi Dairesi' => [
            ['Vergilendirme 1 Servisi', '', '3075', '0212 212 45 41', '3075'],
            ['Vergilendirme 2 Servisi', '', '3118', '0212 212 45 41', '3118'],
            ['Vergilendirme 3 Servisi', '', '3077', '0212 212 45 41', '3077'],
            ['Vergilendirme 4 Servisi', '', '3059', '0212 212 45 41', '3059'],
            ['Vergilendirme 5 Servisi', '', '3124', '0212 212 45 41', '3124'],
            ['Vergilendirme 6 Servisi', '', '3068', '0212 212 45 41', '3068'],
            ['İhtilaflı İşler Servisi', '', '3058', '0212 212 45 41', '3058'],
            ['Tarama Kontrol Servisi', '', '3075', '0212 212 45 41', '3064'],
            ['Evrak Kayıt Servisi', '', '3132', '0212 212 45 41', '3132'],
            ['Takip Servisi', '', '3066', '0212 212 45 41', '3066'],
            ['İcra Satış Servisi', '', '3061', '0212 212 45 41', '3061'],
        ],
        'Beylikdüzü Vergi Dairesi' => [
            ['Sekreter', '', '1452', '0212 422 00 32', '1452'],
            ['Özlük', '', '1463', '0212 422 00 32', '1463'],
            ['Takip Servisi', '', '1497', '0212 422 00 32', '1497'],
            ['Tarama Kontrol Servisi', '', '1472', '0212 422 00 32', '1472'],
            ['Vergilendirme 1 Servisi', '', '1459', '0212 422 00 32', '1459'],
            ['Vergilendirme 2 Servisi', '', '1466', '0212 422 00 32', '1466'],
            ['Vergilendirme 3 Servisi', '', '1460', '0212 422 00 32', '1460'],
            ['Vergilendirme 4 Servisi', '', '1467', '0212 422 00 32', '1467'],
            ['Vergilendirme 5 Servisi', '', '1462', '0212 422 00 32', '1462'],
            ['İcra Servisi', '', '1469', '0212 422 00 32', '1469'],
            ['İhtilaflı İşler Servisi', '', '1488', '0212 422 00 32', '1488'],
        ],
        'Büyükçekmece Vergi Dairesi' => [
            ['Takip Servisi', '', '153', '0212 881 33 65', '117', true],
            ['İcra Servisi', '', '117', '0212 881 33 65', '118', true],
            ['Süreksiz Yükümlülükler 2 Servisi', '', '150', '0212 881 33 65', '119', true],
            ['Süreksiz Yükümlülükler 1 Servisi', '', '119', '0212 881 33 65', '120', true],
            ['Vergilendirme 2 Servisi', '', '123', '0212 881 33 65', '122', true],
            ['Vergilendirme 3 Servisi', '', '124', '0212 881 33 65', '123', true],
            ['Vergilendirme 4 Servisi', '', '125', '0212 881 33 65', '124', true],
            ['Vergilendirme 5 Servisi', '', '126', '0212 881 33 65', '125', true],
            ['KDV İade 1 Servisi', '', '151', '0212 881 33 65', '150', true],
            ['KDV İade 2 Servisi', '', '116, 156', '0212 881 33 65', '151', true],
            ['Muhasebe Kayıt Servisi', '', '154', '0212 881 33 65', '153', true],
            ['Tarama Kontrol Servisi', '', '155', '0212 881 33 65', '154', true],
            ['Evrak Kayıt Servisi', '', '168', '0212 881 33 65', '155', true],
            ['Özlük', '', '111', '0212 881 33 65', '162', true],
        ],
        'Halkalı Vergi Dairesi' => [
            ['Sicil Servisi', '0212 692 12 71', '', '0212 692 12 70', ''],
        ],
        'Hocapaşa Vergi Dairesi' => [
            ['Vergilendirme 3 Servisi', '0212 453 84 69', '', '0212 453 84 75', ''],
            ['Vergilendirme 5 Servisi', '0212 453 84 85', '', '0212 453 84 69', ''],
        ],
        'Mecidiyeköy Vergi Dairesi' => [
            ['İhtilaflı İşler Servisi', '', '3100', '0212 212 45 41', '3100'],
            ['Vergilendirme 1 Servisi', '', '3093', '0212 212 45 41', '3093'],
            ['Vergilendirme 2 Servisi', '', '3142', '0212 212 45 41', '3079'],
            ['Vergilendirme 3 Servisi', '', '3082', '0212 212 45 41', '3082'],
            ['Vergilendirme 4 Servisi', '', '3081', '0212 212 45 41', '3081'],
            ['Tarama Kontrol Servisi', '', '3078', '0212 212 45 41', '3078'],
            ['Evrak Kayıt Servisi', '', '3141', '0212 212 45 41', '3141'],
            ['Takip Servisi', '', '3096', '0212 212 45 41', '3096'],
        ],
        'Şişli Vergi Dairesi' => [
            ['Vergilendirme 2 Servisi', '', '3036', '0212 212 45 41', '3035'],
            ['Vergilendirme 3 Servisi', '', '3135', '0212 212 45 41', '3034'],
            ['Vergilendirme 4 Servisi', '', '3034', '0212 212 45 41', '3134'],
            ['İhtilaflı İşler Servisi', '', '3012', '0212 212 45 41', '3107'],
            ['Tarama Kontrol Servisi', '', '3107', '0212 212 45 41', '3021'],
            ['Evrak Kayıt Servisi', '', '3134', '0212 212 45 41', '3031'],
            ['Takip Servisi', '', '3108', '0212 212 45 41', '3108'],
        ],
    ],
    'birlestir' => [
        'Atışalanı Vergi Dairesi' => [
            ['Faks', '0212 440 80 56', '', [['0212 440 80 27', '']]],
        ],
        'Beşiktaş Vergi Dairesi' => [
            ['Sekreter', '0212 217 01 37', '', [['0212 212 45 41', '3005']]],
            ['Özlük', '0212 217 01 37', '', [['0212 212 45 41', '3005']]],
        ],
        'Beyoğlu Vergi Dairesi' => [
            ['Evrak Kayıt Servisi', '', '132', [['0212 453 85 04', '']]],
            ['İcra Servisi', '', '129', [['0212 453 85 19', '']]],
            ['Takip Servisi', '', '128', [['0212 453 85 23', '']]],
            ['Satış Servisi', '', '130', [['0212 453 85 19', '']]],
            ['Vergilendirme 2 Servisi', '', '119', [['0212 453 85 07', '']]],
            ['Vergilendirme 3 Servisi', '', '120', [['0212 453 85 08', '']]],
            ['Vergilendirme 4 Servisi', '', '121', [['0212 453 85 10', '']]],
            ['Vergilendirme 5 Servisi', '', '122', [['0212 453 85 10', '']]],
            ['Vergilendirme 6 Servisi', '', '123', [['0212 453 85 21', '']]],
            ['Tarama Kontrol Servisi', '', '134', [['0212 453 85 16', '']]],
            ['Muhasebe Kayıt Servisi', '', '131', [['0212 453 85 00', '']]],
            ['İhtilaflı İşler Servisi', '', '133', [['0212 453 85 17', '']]],
        ],
        'Büyükçekmece Vergi Dairesi' => [
            ['Sekreter', '', '122', [['0212 881 33 65', '110'], ['0212 881 33 65', '199']]],
            ['Sicil Servisi', '', '118', [['0212 881 33 65', '116']]],
        ],
        'Esenyurt Vergi Dairesi' => [
            ['Santral', '0212 620 14 46', '', [['0212 620 14 41', ''], ['0212 620 14 42', ''], ['0212 620 14 43', '']]],
        ],
        'Haliç İhtisas Vergi Dairesi' => [
            ['KDV İade 2 Servisi', '0212 453 85 60', '', [['0212 453 82 60', ''], ['0212 453 85 61', '']]],
            ['KDV İade 5 Servisi', '0212 453 85 66', '', [['0212 453 85 64', '']]],
            ['KDV İade 6 Servisi', '0212 453 85 64', '', [['0212 453 85 66', '']]],
            ['KDV İade 7 Servisi', '0212 453 85 68', '', [['0212 453 87 09', '']]],
            ['KDV İade 8 Servisi', '0212 453 87 09', '', [['0212 453 85 68', '']]],
        ],
        'Halkalı Vergi Dairesi' => [
            ['Tarama Kontrol Servisi', '0212 692 12 80', '', [['0212 692 12 79', '']]],
        ],
        'Hocapaşa Vergi Dairesi' => [
            ['Vergilendirme 2 Servisi', '0212 453 84 75', '', [['0212 453 84 71', '']]],
            ['Tarama Kontrol Servisi', '0212 453 84 64', '', [['0212 453 82 64', ''], ['0212 453 84 70', '']]],
        ],
        'İkitelli Vergi Dairesi' => [
            ['Faks', '0212 692 13 02', '', [['0212 692 13 01', '']]],
            ['Sicil Servisi', '0212 692 12 22', '', [['0212 692 12 23', '']]],
        ],
        'Mecidiyeköy Vergi Dairesi' => [
            ['Sekreter', '0212 212 45 52', '', [['0212 212 45 41', '3003']]],
            ['Özlük', '0212 212 45 52', '', [['0212 212 45 41', '3003']]],
        ],
        'Nakil Vasıtaları Vergi Dairesi' => [
            ['Santral', '0216 613 20 00', '', [['0216 613 22 22', '']]],
        ],
        'Sarıyer Vergi Dairesi' => [
            ['Vergilendirme 2 Servisi', '', '126', [['0212 453 60 12', '']]],
            ['Vergilendirme 3 Servisi', '', '120', [['0212 453 60 16', '']]],
            ['Özlük', '', '118', [['0212 453 60 32', '']]],
            ['Sekreter', '', '118', [['0212 453 89 11', '']]],
            ['Tarama Kontrol Servisi', '', '129', [['0212 453 60 18', '']]],
            ['Muhasebe Kayıt Servisi', '', '119', [['0212 453 60 17', '']]],
            ['Evrak Kayıt Servisi', '', '136', [['0212 453 60 11', '']]],
            ['İhtilaflı İşler Servisi', '', '131', [['0212 453 60 13', '']]],
        ],
        'Sultanbeyli Vergi Dairesi' => [
            ['Faks', '0216 301 42 05', '', [['0216 301 42 06', '']]],
        ],
        'Şişli Vergi Dairesi' => [
            ['Sekreter', '0212 212 46 96', '', [['0212 212 45 41', '3001']]],
            ['Özlük', '0212 212 46 96', '', [['0212 212 45 41', '3042']]],
        ],
        'Üsküdar Vergi Dairesi' => [
            ['Faks', '0216 504 93 46', '', [['0216 495 57 93', '']]],
        ],
        'Yeditepe Veraset ve Harçlar Vergi Dairesi' => [
            ['Santral', '0212 453 82 11', '', [['0212 453 82 00', '']]],
        ],
    ],
    'kurumlar' => [
        ['Avcılar Uygulama Denetim Müdürlüğü', 'defterdarlik', 'Avcılar', '', 'Avcılar Hükümet Konağı Cihangir Mahallesi Ormanlı Caddesi No: 55 Kat: 1 Avcılar/İstanbul', '', 1130,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Uygulama+Grup+M%C3%BCd%C3%BCrl%C3%BCkleri&vdKod=Avc%C4%B1lar+Uygulama+Denetim+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 422 00 32', ''], ['Özlük', '0212 422 00 32', '1414'], ['Denetim Yoklama', '0212 422 00 32', '1450'], ['Tebligat Servisi', '0212 422 00 32', '1492'], ['İhbar', '0212 422 00 32', '1441'], ['İnceleme 1', '0212 422 00 32', '1404'], ['İnceleme 2', '0212 422 00 32', '1406'], ['İnceleme 3', '0212 422 00 32', '1485'], ['Faks', '0212 422 70 71', '']]],
        ['Bahçelievler Uygulama Denetim Müdürlüğü', 'defterdarlik', 'Bahçelievler', '', 'Siyavuşpaşa Mahallesi Barbaros Caddesi No: 13 Bahçelievler/İstanbul', '', 1140,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Uygulama+Grup+M%C3%BCd%C3%BCrl%C3%BCkleri&vdKod=Bah%C3%A7elievler+Uygulama+Denetim+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 484 30 00', ''], ['Faks', '0212 484 30 30', '']]],
        ['Büyük Mükellefler Uygulama Denetim Müdürlüğü', 'defterdarlik', 'Ataşehir', '', 'Barbaros, Ardıç Sk. No:10, 34746 Ataşehir/İstanbul', '', 1150,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Uygulama+Grup+M%C3%BCd%C3%BCrl%C3%BCkleri&vdKod=B%C3%BCy%C3%BCk+M%C3%BCkellefler+Uygulama+Denetim+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0216 547 40 00', ''], ['Yoklama ve Yaygın Yoğun Denetim 1', '0216 547 43 03', ''], ['Yoklama ve Yaygın Yoğun Denetim 2', '0216 547 43 05', ''], ['Yoklama ve Yaygın Yoğun Denetim', '0216 547 42 39', ''], ['Yoklama ve Yaygın Yoğun Denetim 4', '0216 547 42 93', ''], ['İnceleme Servisi 1', '0216 547 41 64', ''], ['İnceleme Servisi 2', '0216 547 43 02', ''], ['İnceleme Servisi 3', '0216 547 43 03', '']]],
        ['Esenler Uygulama Denetim Müdürlüğü Büyük Mükellef', 'defterdarlik', 'Esenler', '', 'Oruç Reis Mahallesi Tekstilciler Caddesi No: 23 Esenler/İstanbul', '', 1160,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Uygulama+Grup+M%C3%BCd%C3%BCrl%C3%BCkleri&vdKod=Esenler+Uygulama+Denetim+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC+B%C3%BCy%C3%BCk+M%C3%BCkellef',
            [['Santral', '0212 440 81 00', ''], ['Faks', '0212 440 79 02', '']]],
        ['Fatih Uygulama Denetim Müdürlüğü', 'defterdarlik', 'Fatih', '', 'Akşemsettin Mahallesi Adnan Menderes Bulvarı Vatan Caddesi No: 56 Fatih/İstanbul', '', 1170,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Uygulama+Grup+M%C3%BCd%C3%BCrl%C3%BCkleri&vdKod=Fatih+Uygulama+Denetim+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 453 82 00', ''], ['Faks', '0212 523 60 77', '']]],
        ['İkitelli Uygulama Denetim Müdürlüğü', 'defterdarlik', 'Başakşehir', '', 'Ziya Gökalp Mahallesi Turgut Özal Caddesi İ.O.S.B. Dolapdere 27. Ada Sanayi Sitesi Maliye Kompleksi No: 44 İkitelli Başakşehir/İstanbul', '', 1180,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Uygulama+Grup+M%C3%BCd%C3%BCrl%C3%BCkleri&vdKod=%C4%B0kitelli+Uygulama+Denetim+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 692 12 00', ''], ['Sekreter', '0212 692 12 90', ''], ['Denetim', '0212 692 12 95', ''], ['İnceleme Şef', '0212 692 12 92', ''], ['İnceleme', '0212 692 12 93', ''], ['Faks', '0212 692 13 00', '']]],
        ['Kadıköy Uygulama Denetim Müdürlüğü', 'defterdarlik', 'Ataşehir', '', 'Bostancı Maliye Kompleksi İçerenköy Mahallesi Değirmenyolu Caddesi No: 27 Ataşehir/İstanbul', '', 1190,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Uygulama+Grup+M%C3%BCd%C3%BCrl%C3%BCkleri&vdKod=Kad%C4%B1k%C3%B6y+Uygulama+Denetim+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0216 655 06 00', ''], ['Faks', '0216 655 07 14', '']]],
        ['Kağıthane Uygulama Denetim Müdürlüğü', 'defterdarlik', 'Şişli', '', 'Halide Edip Adıvar Mahallesi Darülaceze Caddesi Maliye Kompleksi No: 7 Şişli/İstanbul', '', 1200,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Uygulama+Grup+M%C3%BCd%C3%BCrl%C3%BCkleri&vdKod=Ka%C4%9F%C4%B1thane+Uygulama+Denetim+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 314 57 00', ''], ['Faks', '0212 314 58 31', '']]],
        ['Mecidiyeköy Uygulama Denetim Müdürlüğü', 'defterdarlik', 'Şişli', '', 'Fulya Mahallesi Mevlüt Pehlivan Caddesi Şenol Sokak No: 4 Şişli/İstanbul', '', 1210,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Uygulama+Grup+M%C3%BCd%C3%BCrl%C3%BCkleri&vdKod=Mecidiyek%C3%B6y+Uygulama+Denetim+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 212 45 41', ''], ['Sekreter', '0212 212 45 41', '3010'], ['Yoklama 1', '0212 212 45 41', '3111'], ['Yoklama 2', '0212 212 45 41', '3112'], ['İzaha Davet 1', '0212 212 45 41', '3113'], ['İzaha Davet 2', '0212 212 45 41', '3116'], ['İhbar', '0212 212 45 41', '3115'], ['İnceleme 1', '0212 212 45 41', '3110'], ['İnceleme 2', '0212 212 45 41', '3117'], ['İnceleme 3', '0212 212 45 41', '3151'], ['İnceleme 4', '0212 212 45 41', '3208'], ['Faks', '0212 272 55 76', '']]],
        ['Pendik Uygulama Denetim Müdürlüğü', 'defterdarlik', 'Kartal', '', 'Hürriyet Mahallesi Yakacık D-100 Kuzey Yanyol Caddesi No: 47 A-B Blok Kat: 6 Kartal/İstanbul', '', 1220,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Uygulama+Grup+M%C3%BCd%C3%BCrl%C3%BCkleri&vdKod=Pendik+Uygulama+Denetim+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0216 301 40 00', ''], ['Faks', '0216 301 42 02', '']]],
        ['Topkapı Uygulama Denetim Müdürlüğü', 'defterdarlik', 'Fatih', '', 'Akşemsettin Mahallesi Adnan Menderes Bulvarı Vatan Caddesi No: 56 Fatih/İstanbul', '', 1230,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Uygulama+Grup+M%C3%BCd%C3%BCrl%C3%BCkleri&vdKod=Topkap%C4%B1+Uygulama+Denetim+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 453 82 00', ''], ['Yaygın Yoğun (Yoklama ve Denetim Servisi)', '0212 453 87 13', ''], ['Yaygın Yoğun (Yoklama ve Denetim Servisi)', '0212 453 87 08', ''], ['İnceleme Servisi', '0212 453 87 74', ''], ['Faks', '0212 523 60 77', '']]],
        ['Ümraniye Uygulama Denetim Müdürlüğü', 'defterdarlik', 'Ümraniye', '', 'Yamanevler Mahallesi Dr. Fazıl Küçük Caddesi No: 9/A Ümraniye/İstanbul', '', 1240,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Uygulama+Grup+M%C3%BCd%C3%BCrl%C3%BCkleri&vdKod=%C3%9Cmraniye+Uygulama+Denetim+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0216 613 22 22', ''], ['Faks', '0216 504 19 10', '']]],
        ['1 No\'lu Daimi Takdir Komisyonu', 'defterdarlik', 'Beyoğlu', '', 'Meşrutiyet Caddesi No: 289 Şişhane Beyoğlu/İstanbul', '', 1250,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Komisyonlar&vdKod=1+No%27lu+Daimi+Takdir+Komisyonu',
            [['Santral', '0212 244 03 83', '138–142'], ['Faks', '0212 252 92 13', '']]],
        ['2 No\'lu Daimi Takdir Komisyonu', 'defterdarlik', 'Fatih', '', 'Akşemsettin Mahallesi Adnan Menderes Bulvarı No: 56 Fatih/İstanbul', '', 1260,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Komisyonlar&vdKod=2+No%27lu+Daimi+Takdir+Komisyonu',
            [['Santral', '0212 453 82 11', ''], ['Faks', '0212 523 60 41', '']]],
        ['3 No\'lu Daimi Takdir Komisyonu', 'defterdarlik', 'Şişli', '', 'Mevlüt Pehlivan Caddesi Şenol Sokak No: 50 Gayrettepe/İstanbul', '', 1270,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Komisyonlar&vdKod=3+No%27lu+Daimi+Takdir+Komisyonu',
            [['Santral', '0212 212 45 41', '3057'], ['Faks', '0212 216 33 02', '']]],
        ['4 No\'lu Daimi Takdir Komisyonu', 'defterdarlik', 'Fatih', '', 'Akşemsettin Mahallesi Adnan Menderes Bulvarı No: 56 Fatih/İstanbul', '', 1280,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Komisyonlar&vdKod=4+No%27lu+Daimi+Takdir+Komisyonu',
            [['Santral', '0212 453 86 85', ''], ['Faks', '0212 453 86 78', '']]],
        ['5 No\'lu Daimi Takdir Komisyonu', 'defterdarlik', 'Fatih', '', 'Akşemsettin Mahallesi Adnan Menderes Bulvarı No: 56 Fatih/İstanbul', '', 1290,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Komisyonlar&vdKod=5+No%27lu+Daimi+Takdir+Komisyonu',
            [['Santral', '0212 453 83 50', ''], ['Faks', '0212 453 86 70', '']]],
        ['6 No\'lu Daimi Takdir Komisyonu', 'defterdarlik', 'Bahçelievler', '', 'Maliye Kompleksi Şirinevler Mahallesi Barbaros Caddesi Bahçelievler/İstanbul', '', 1300,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Komisyonlar&vdKod=6+No%27lu+Daimi+Takdir+Komisyonu',
            [['Santral', '0212 484 31 33', ''], ['Faks', '0212 484 31 08', '']]],
        ['7 No\'lu Daimi Takdir Komisyonu', 'defterdarlik', 'Ümraniye', '', 'Yamanevler Mahallesi Dr. Fazıl Küçük Caddesi No: 9 Ümraniye/İstanbul', '', 1310,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Komisyonlar&vdKod=7+No%27lu+Daimi+Takdir+Komisyonu',
            [['Santral', '0216 613 20 70', ''], ['Santral', '0216 613 20 71', '']]],
        ['8 No\'lu Daimi Takdir Komisyonu', 'defterdarlik', 'Fatih', '', 'Akşemsettin Mahallesi Adnan Menderes Bulvarı No: 56 Fatih/İstanbul', '', 1320,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Komisyonlar&vdKod=8+No%27lu+Daimi+Takdir+Komisyonu',
            [['Santral', '0212 453 84 66', ''], ['Faks', '0212 453 86 69', '']]],
        ['9 No\'lu Daimi Takdir Komisyonu', 'defterdarlik', 'Fatih', '', 'Akşemsettin Mahallesi Adnan Menderes Bulvarı No: 56 Fatih/İstanbul', '', 1330,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Komisyonlar&vdKod=9+No%27lu+Daimi+Takdir+Komisyonu',
            [['Santral', '0212 453 87 23', ''], ['Faks', '0212 523 60 62', '']]],
        ['10 No\'lu Daimi Takdir Komisyonu', 'defterdarlik', 'Başakşehir', '', 'Maliye Kompleksi Ziya Gökalp Mahallesi Turgut Özal Caddesi İ.O.S.B. Dolapdere Sanayi Sitesi İkitelli Başakşehir/İstanbul', '', 1340,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Komisyonlar&vdKod=10+No%27lu+Daimi+Takdir+Komisyonu',
            [['Santral', '0212 692 12 00', ''], ['Santral', '0212 692 12 87', '']]],
        ['11 No\'lu Daimi Takdir Komisyonu', 'defterdarlik', 'Avcılar', '', 'Avcılar Hükümet Konağı Cihangir Mahallesi Ormanlı Caddesi No: 55 Avcılar/İstanbul', '', 1350,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Komisyonlar&vdKod=11+No%27lu+Daimi+Takdir+Komisyonu',
            [['Santral', '0212 422 00 32', '1430'], ['Faks', '0212 422 77 07', '']]],
        ['12 No\'lu Daimi Takdir Komisyonu', 'defterdarlik', 'Kartal', '', 'Hürriyet Mahallesi Yakacık D-100 Kuzey Yanyol Caddesi No: 47/A-B Kartal/İstanbul', '', 1360,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Komisyonlar&vdKod=12+No%27lu+Daimi+Takdir+Komisyonu',
            [['Santral', '0216 301 41 28', ''], ['Faks', '0216 301 42 03', '']]],
        ['13 No\'lu Daimi Takdir Komisyonu', 'defterdarlik', 'Esenler', '', 'Oruç Reis Mahallesi Tekstilciler Caddesi No: 23 Esenler/İstanbul', '', 1370,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Komisyonlar&vdKod=13+No%27lu+Daimi+Takdir+Komisyonu',
            [['Santral', '0212 440 80 89', '']]],
        ['14 No\'lu Daimi Takdir Komisyonu', 'defterdarlik', 'Bahçelievler', '', 'Bahçelievler Maliye Kompleksi Şirinevler Mahallesi Barbaros Caddesi Bahçelievler/İstanbul', '', 1380,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Komisyonlar&vdKod=14+No%27lu+Daimi+Takdir+Komisyonu',
            [['Santral', '0212 484 30 25', '']]],
        ['15 No\'lu Daimi Takdir Komisyonu', 'defterdarlik', 'Fatih', '', 'Hobyar Mahallesi Yalıköşkü Caddesi No: 16-1 Sirkeci/İstanbul', '', 1390,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Komisyonlar&vdKod=15+No%27lu+Daimi+Takdir+Komisyonu',
            [['Santral', '0212 513 53 47', '']]],
        ['16 No\'lu Daimi Takdir Komisyonu', 'defterdarlik', 'Ümraniye', '', 'Yamanevler Mahallesi Dr. Fazıl Küçük Caddesi No: 9 Ümraniye/İstanbul', '', 1400,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Komisyonlar&vdKod=16+No%27lu+Daimi+Takdir+Komisyonu',
            [['Santral', '0216 613 20 92', ''], ['Faks', '0216 514 92 28', '']]],
        ['17 No\'lu Daimi Takdir Komisyonu', 'defterdarlik', 'Esenler', '', 'Oruç Reis Mahallesi Tekstilciler Caddesi No: 23 Esenler/İstanbul', '', 1410,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Komisyonlar&vdKod=17+No%27lu+Daimi+Takdir+Komisyonu',
            [['Santral', '0212 440 79 92', ''], ['Faks', '0212 440 79 62', '']]],
        ['18 No\'lu Daimi Takdir Komisyonu', 'defterdarlik', 'Ataşehir', '', 'Maliye Kompleksi Bostancı Sanayi Sitesi Değirmenyolu Sokak No: 18 İçerenköy Ataşehir/İstanbul', '', 1420,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Komisyonlar&vdKod=18+No%27lu+Daimi+Takdir+Komisyonu',
            [['Santral', '0216 655 07 09', ''], ['Faks', '0216 655 07 10', '']]],
        ['19 No\'lu Daimi Takdir Komisyonu', 'defterdarlik', 'Kartal', '', 'Hürriyet Mahallesi Yakacık D-100 Kuzey Yanyol Caddesi No: 48/A Kartal/İstanbul', '', 1430,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Komisyonlar&vdKod=19+No%27lu+Daimi+Takdir+Komisyonu',
            [['Santral', '0216 301 40 58', '']]],
        ['20 No\'lu Daimi Takdir Komisyonu', 'defterdarlik', 'Ümraniye', '', 'Yamanevler Mahallesi Dr. Fazıl Küçük Caddesi No: 9 Ümraniye/İstanbul', '', 1440,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Komisyonlar&vdKod=20+No%27lu+Daimi+Takdir+Komisyonu',
            [['Santral', '0216 613 21 33', '']]],
        ['21 No\'lu Daimi Takdir Komisyonu', 'defterdarlik', 'Kadıköy', '', 'Altıyol Halitağa Caddesi No: 19 Kadıköy/İstanbul', '', 1450,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Komisyonlar&vdKod=21+No%27lu+Daimi+Takdir+Komisyonu',
            [['Santral', '0216 414 53 75', '132, 133'], ['Faks', '0216 345 74 57', '']]],
        ['22 No\'lu Daimi Takdir Komisyonu', 'defterdarlik', 'Sarıyer', '', 'Büyükdere Mahallesi Çayırbaşı Caddesi No: 125 Sarıyer/İstanbul', '', 1460,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Komisyonlar&vdKod=22+No%27lu+Daimi+Takdir+Komisyonu',
            [['Santral', '0212 242 22 61', '125'], ['Faks', '0212 242 22 64', '']]],
        ['23 No\'lu Daimi Takdir Komisyonu', 'defterdarlik', 'Esenler', '', 'Oruç Reis Mahallesi Tekstilciler Caddesi No: 23 Esenler/İstanbul', '', 1470,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Komisyonlar&vdKod=23+No%27lu+Daimi+Takdir+Komisyonu',
            [['Santral', '0212 440 79 58', ''], ['Faks', '0212 440 79 25', '']]],
        ['24 No\'lu Daimi Takdir Komisyonu', 'defterdarlik', 'Ataşehir', '', 'Barbaros Ardıç Sokak No: 10 34746 Ataşehir/İstanbul', '', 1480,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Komisyonlar&vdKod=24+No%27lu+Daimi+Takdir+Komisyonu',
            [['Santral', '0216 547 40 00', '']]],
        ['Denetim Koordinasyon Müdürlüğü', 'defterdarlik', 'Fatih', '', 'Akşemsettin Mahallesi Adnan Menderes Bulvarı Vatan Caddesi No: 56 Fatih/İstanbul', '', 1490,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Denetim+Grup+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC&vdKod=Denetim+Koordinasyon+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 453 82 00', ''], ['Faks', '0212 453 84 54', '']]],
        ['İhbar ve Şikayetleri Değerlendirme Müdürlüğü', 'defterdarlik', 'Fatih', '', 'Akşemsettin Mahallesi Adnan Menderes Bulvarı Vatan Caddesi No: 56 Fatih/İstanbul', '', 1500,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Denetim+Grup+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC&vdKod=%C4%B0hbar+ve+%C5%9Eikayetleri+De%C4%9Ferlendirme+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 453 82 00', ''], ['Faks', '0212 453 87 06', '']]],
        ['Gelir ve Kurumlar Vergileri Müdürlüğü', 'defterdarlik', 'Fatih', '', 'Akşemsettin Mahallesi Adnan Menderes Bulvarı Vatan Caddesi No: 56 Fatih/İstanbul', '', 1510,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Gelir+Kanunlar%C4%B1+Gelir+ve+Kurumlar+Vergileri+Grup+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC&vdKod=Gelir+ve+Kurumlar+Vergileri+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 453 82 00', ''], ['Özlük', '0212 453 88 18', ''], ['Evrak Kayıt', '0212 453 88 27', ''], ['Evrak Kayıt', '0212 453 88 08', ''], ['Özelge 1', '0212 453 88 24', ''], ['Özelge 1', '0212 453 88 10', ''], ['Özelge 2', '0212 453 88 26', ''], ['Özelge 2', '0212 453 88 07', ''], ['Özelge 3', '0212 453 88 25', ''], ['Sekreter', '0212 453 88 98', ''], ['Engelli Servisi', '0212 453 83 36', ''], ['Engelli Servisi', '0212 453 83 32', ''], ['Engelli Servisi 2', '0212 453 83 33', ''], ['Engelli Servisi 2', '0212 453 83 35', ''], ['Faks', '0212 453 86 83', '']]],
        ['KDV-ÖTV Müdürlüğü', 'defterdarlik', 'Fatih', '', 'Akşemsettin Mahallesi Adnan Menderes Bulvarı Vatan Caddesi No: 56 Fatih/İstanbul', '', 1520,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Gelir+Kanunlar%C4%B1+KDV-%C3%96TV+Grup+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC&vdKod=KDV-%C3%96TV+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 453 82 00', ''], ['Faks', '0212 453 83 41', '']]],
        ['Diğer Vergiler Müdürlüğü', 'defterdarlik', 'Fatih', '', 'Akşemsettin Mahallesi Adnan Menderes Bulvarı Vatan Caddesi No: 56 Fatih/İstanbul', '', 1530,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Gelir+Kanunlar%C4%B1+Di%C4%9Fer+Vergiler+Grup+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC&vdKod=Di%C4%9Fer+Vergiler+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 453 82 00', ''], ['Faks', '0212 453 86 77', '']]],
        ['Usul Müdürlüğü', 'defterdarlik', 'Fatih', '', 'Akşemsettin Mahallesi Adnan Menderes Bulvarı Vatan Caddesi No: 56 Fatih/İstanbul', '', 1540,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Gelir+Kanunlar%C4%B1+Usul+Grup+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC&vdKod=Usul+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 453 82 00', ''], ['Sekreterlik', '0212 453 87 25', ''], ['Evrak Kayıt', '0212 453 87 31', ''], ['Anlaşmalı Matbaalar', '0212 453 87 30', ''], ['Özelge 1', '0212 453 87 37', ''], ['Özelge 1', '0212 453 87 39', ''], ['Özelge 2', '0212 453 87 38', ''], ['Özelge 3', '0212 453 87 31', ''], ['Özelge 4', '0212 453 87 32', ''], ['Özlük', '0212 453 87 33', ''], ['Uzlaşma', '0212 453 87 34', ''], ['Uzlaşma', '0212 453 87 35', ''], ['Faks', '0212 453 87 96', '']]],
        ['Tahsilat Müdürlüğü', 'defterdarlik', 'Fatih', '', 'Akşemsettin Mahallesi Adnan Menderes Bulvarı Vatan Caddesi No: 56 Fatih/İstanbul', '', 1550,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Gelir+Kanunlar%C4%B1+Tahsilat+Grup+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC&vdKod=Tahsilat+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 453 82 00', ''], ['Faks', '0212 453 83 69', '']]],
        ['Tahsilat Takip Koordinasyon ve Değerlendirme Müdürlüğü', 'defterdarlik', 'Fatih', '', 'Akşemsettin Mahallesi Adnan Menderes Bulvarı Vatan Caddesi No: 56 Fatih/İstanbul', '', 1560,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Gelir+Kanunlar%C4%B1+Tahsilat+Grup+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC&vdKod=Tahsilat+Takip+Koordinasyon+ve+De%C4%9Ferlendirme+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 453 82 00', ''], ['Faks', '0212 453 83 69', '']]],
        ['Mükellef Hizmetleri Müdürlüğü', 'defterdarlik', 'Fatih', '', 'Akşemsettin Mahallesi Adnan Menderes Bulvarı Vatan Caddesi No: 56 Fatih/İstanbul', '', 1570,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=M%C3%BCkellef+Hizmetleri+ve+Strateji+Grup+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC&vdKod=M%C3%BCkellef+Hizmetleri+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 453 82 00', ''], ['Faks', '0212 453 83 69', '']]],
        ['Strateji Müdürlüğü', 'defterdarlik', 'Fatih', '', 'Akşemsettin Mahallesi Adnan Menderes Bulvarı Vatan Caddesi No: 56 Fatih/İstanbul', '', 1580,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=M%C3%BCkellef+Hizmetleri+ve+Strateji+Grup+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC&vdKod=Strateji+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC+%281%29',
            [['Santral', '0212 453 82 00', ''], ['Santral', '0212 453 82 01', ''], ['Faks', '0212 453 83 69', '']]],
        ['Hukuk İşleri Müdürlüğü', 'defterdarlik', 'Fatih', '', 'Akşemsettin Mahallesi Adnan Menderes Bulvarı Vatan Caddesi No: 56 Fatih/İstanbul', '', 1590,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Hukuk+ve+%C4%B0htilafl%C4%B1+%C4%B0%C5%9Fler+Grup+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC&vdKod=Hukuk+%C4%B0%C5%9Fleri+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 453 82 00', ''], ['Faks', '0212 453 86 81', '']]],
        ['Muhakemat Müdürlüğü', 'defterdarlik', 'Fatih', '', 'Molla Ferani Mahallesi Şeref Efendi Sokak No: 34 Nuruosmaniye Fatih/İstanbul', '', 1600,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Muhakemat+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC&vdKod=Muhakemat+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 514 01 51', '136'], ['Faks', '0212 522 31 91', '']]],
        ['Bilgi Edinme Müdürlüğü', 'defterdarlik', 'Fatih', '', 'Akşemsettin Mahallesi Adnan Menderes Bulvarı Vatan Caddesi No: 56 Fatih/İstanbul', '', 1610,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Personel+Grup+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC&vdKod=Bilgi+Edinme+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 453 82 00', ''], ['Faks', '0212 453 83 22', '']]],
        ['Eğitim Müdürlüğü', 'defterdarlik', 'Fatih', '', 'Hobyar Mahallesi Yalıköşkü Caddesi No: 16 - 18 Fatih/İstanbul', '', 1620,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Personel+Grup+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC&vdKod=E%C4%9Fitim+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 511 23 44', ''], ['Faks', '0212 511 23 30', '']]],
        ['Özel Büro Müdürlüğü', 'defterdarlik', 'Fatih', '', 'Akşemsettin Mahallesi Adnan Menderes Bulvarı Vatan Caddesi No: 56 Fatih/İstanbul', '', 1630,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Personel+Grup+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC&vdKod=%C3%96zel+B%C3%BCro+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 453 82 00', ''], ['Faks', '0212 523 60 66', '']]],
        ['Personel Müdürlüğü', 'defterdarlik', 'Fatih', '', 'Akşemsettin Mahallesi Adnan Menderes Bulvarı Vatan Caddesi No: 56 Fatih/İstanbul', '', 1640,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Personel+Grup+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC&vdKod=Personel+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 453 82 00', ''], ['Faks', '0212 453 89 65', '']]],
        ['Bilgi İşlem ve Elektronik Belge Yönetimi Müdürlüğü', 'defterdarlik', 'Fatih', '', 'Akşemsettin Mahallesi Adnan Menderes Bulvarı Vatan Caddesi No: 56 Fatih/İstanbul', '', 1650,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Destek+Hizmetleri+Grup+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC&vdKod=Bilgi+%C4%B0%C5%9Flem+ve+Elektronik+Belge+Y%C3%B6netimi+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 453 82 00', ''], ['Faks', '0212 453 86 76', '']]],
        ['İdari ve Mali İşler Müdürlüğü', 'defterdarlik', 'Fatih', '', 'Akşemsettin Mahallesi Adnan Menderes Bulvarı Vatan Caddesi No: 56 Fatih/İstanbul', '', 1660,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Destek+Hizmetleri+Grup+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC&vdKod=%C4%B0dari+ve+Mali+%C4%B0%C5%9Fler+M%C3%BCd%C3%BCrl%C3%BC%C4%9F',
            [['Santral', '0212 453 82 00', ''], ['Faks', '0212 453 86 76', '']]],
        ['İstanbul Muhasebe Müdürlüğü', 'defterdarlik', 'Fatih', '', 'Alemdar Mahallesi Ankara Caddesi Hükümet Konağı Sokak No: 11 Cağaloğlu Fatih/İstanbul', '', 1670,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Muhasebe+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC&vdKod=%C4%B0stanbul+Muhasebe+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 402 40 00', '4222'], ['Faks', '0212 514 05 44', '']]],
        ['İstanbul 2 No\'lu Muhasebe Müdürlüğü', 'defterdarlik', 'Fatih', '', 'Karagümrük Mah. Özkan Sok. Adnan Menderes Bulvarı Vatan Cad. Hükümet Konağı No:66 D Blok Kat:4 Fatih/İstanbul', '', 1680,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Muhasebe+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC&vdKod=%C4%B0stanbul+2+No%27lu+Muhasebe+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 532 56 77', '']]],
        ['İstanbul 3 No\'lu Muhasebe Müdürlüğü', 'defterdarlik', 'Avcılar', '', 'Cihangir Mah. Ormanlı Cad. Hükümet Konağı No:55 Avcılar/İstanbul', '', 1690,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Muhasebe+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC&vdKod=%C4%B0stanbul+3+No%27lu+Muhasebe+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 676 03 08', ''], ['Faks', '0212 590 66 97', '']]],
        ['İstanbul 4 No\'lu Muhasebe Müdürlüğü', 'defterdarlik', 'Eyüpsultan', '', 'İslambey Mah. Hz. Halit Bulvarı Hükümet Konağı C Blok Kat:1 Eyüpsultan/İstanbul', '', 1700,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Muhasebe+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC&vdKod=%C4%B0stanbul+4+No%27lu+Muhasebe+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 563 32 44', '']]],
        ['İstanbul 5 No\'lu Muhasebe Müdürlüğü', 'defterdarlik', 'Bahçelievler', '', 'Şirinevler Mah. Barbaros Cad. Bahçelievler Hükümet Konağı No:11/3 Bahçelievler/İstanbul', '', 1710,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Muhasebe+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC&vdKod=%C4%B0stanbul+5+No%27lu+Muhasebe+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 441 96 96', '']]],
        ['İstanbul 6 No\'lu Muhasebe Müdürlüğü', 'defterdarlik', 'Ümraniye', '', 'Ümraniye Kaymakamlığı Tantavi Mah. Egemenlik Cad. No:16 Ümraniye/İstanbul', '', 1720,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Muhasebe+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC&vdKod=%C4%B0stanbul+6+No%27lu+Muhasebe+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0216 521 15 72', '']]],
        ['İstanbul 7 No\'lu Muhasebe Müdürlüğü', 'defterdarlik', 'Pendik', '', 'Pendik Kaymakamlığı Doğu Mah. İnce Sk. B-Blok No:12 Kat:4 Pendik/İstanbul', '', 1730,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Muhasebe+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC&vdKod=%C4%B0stanbul+7+No%27lu+Muhasebe+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0216 354 21 59', '']]],
        ['İstanbul 8 No\'lu Muhasebe Müdürlüğü', 'defterdarlik', 'Büyükçekmece', '', 'Büyükçekmece Kaymakamlığı Dizdariye Mah. Çınar Sok. No:1 Büyükçekmece/İstanbul', '', 1740,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Muhasebe+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC&vdKod=%C4%B0stanbul+8+No%27lu+Muhasebe+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 883 87 61', ''], ['Faks', '0212 883 38 35', '']]],
        ['İstanbul 9 No\'lu Muhasebe Müdürlüğü', 'defterdarlik', 'Sarıyer', '', 'Sarıyer Kaymakamlığı Ferahevler Mah. Muhtar Cad. No:6 Sarıyer/İstanbul', '', 1750,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Muhasebe+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC&vdKod=%C4%B0stanbul+9+No%27lu+Muhasebe+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 314 58 38', ''], ['Faks', '0212 222 99 63', '']]],
        ['İstanbul 10 No\'lu Muhasebe Müdürlüğü', 'defterdarlik', 'Bağcılar', '', 'Bağcılar Kaymakamlığı Yavuz Selim Mahallesi 1000. Sokak No: 10-12 Bağcılar/İstanbul', '', 1760,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Muhasebe+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC&vdKod=%C4%B0stanbul+10+No%27lu+Muhasebe+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 443 41 76', '']]],
        ['İstanbul 11 No\'lu Muhasebe Müdürlüğü', 'defterdarlik', 'Üsküdar', '', 'Üsküdar Hükümet Konağı (B Blok Kat:2) Mimar Sinan Mahallesi Doktor Fahri Atabey Caddesi No: 21 Üsküdar/İstanbul', '', 1770,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Muhasebe+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC&vdKod=%C4%B0stanbul+11+No%27lu+Muhasebe+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0216 201 20 52', ''], ['Faks', '0216 201 20 50', '']]],
        ['İstanbul 12 No\'lu Muhasebe Müdürlüğü', 'defterdarlik', 'Maltepe', '', 'Maltepe Kaymakamlığı Altayçeşme Mah. Oba Çıkmazı No:8 Kat:4 Maltepe/İstanbul', '', 1780,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Muhasebe+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC&vdKod=%C4%B0stanbul+12+No%27lu+Muhasebe+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0216 371 16 91', '']]],
        ['Muhasebe Denetmenleri Koordinatörlüğü', 'defterdarlik', 'Fatih', '', 'Hobyar Mahallesi Aşır Efendi Caddesi No: 9 Eminönü Sirkeci Fatih/İstanbul', '', 1790,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Muhasebe+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC&vdKod=Muhasebe+Denetmenleri+Koordinat%C3%B6rl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 514 01 51', '136'], ['Faks', '0212 513 46 06', '']]],
        ['1. Ordu Saymanlık Müdürlüğü', 'defterdarlik', 'Üsküdar', '', '1. Ordu Komutanlığı Selimiye Üsküdar/İstanbul', '', 1800,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=D%C3%B6ner+Sermaye+ve+Saymanl%C4%B1k+M%C3%BCd%C3%BCrl%C3%BCkleri&vdKod=1.+Ordu+Saymanl%C4%B1k+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0216 342 52 27', ''], ['Faks', '0216 553 76 76', '']]],
        ['Adli Tıp Kurumu Döner Sermaye Saymanlık Müdürlüğü', 'defterdarlik', 'Bahçelievler', '', 'Çobançeşme Mahallesi Kımız Sokak No: 1 Yenibosna/İstanbul', '', 1810,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=D%C3%B6ner+Sermaye+ve+Saymanl%C4%B1k+M%C3%BCd%C3%BCrl%C3%BCkleri&vdKod=Adli+T%C4%B1p+Kurumu+D%C3%B6ner+Sermaye+Saymanl%C4%B1k+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 454 15 55', ''], ['Faks', '0212 454 15 87', '']]],
        ['Ambarlı Gümrük Saymanlık Müdürlüğü', 'defterdarlik', 'Beylikdüzü', '', 'Marmara Mahallesi Liman Caddesi Gümrük Binası Asma Kat Beylikdüzü/İstanbul', '', 1820,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=D%C3%B6ner+Sermaye+ve+Saymanl%C4%B1k+M%C3%BCd%C3%BCrl%C3%BCkleri&vdKod=Ambarl%C4%B1+G%C3%BCmr%C3%BCk+Saymanl%C4%B1k+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 875 71 19', ''], ['Faks', '0212 875 71 19', '']]],
        ['Atatürk Hava Limanı Gümrük Saymanlık Müdürlüğü', 'defterdarlik', 'Bakırköy', '', 'Atatürk Havalimanı Kargo Terminali Gümrük Binası K: 1 Yeşilköy/İstanbul', '', 1830,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=D%C3%B6ner+Sermaye+ve+Saymanl%C4%B1k+M%C3%BCd%C3%BCrl%C3%BCkleri&vdKod=Atat%C3%BCrk+Hava+Liman%C4%B1+G%C3%BCmr%C3%BCk+Saymanl%C4%B1k+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 465 58 59', ''], ['Faks', '0212 465 58 60', '']]],
        ['Boğaziçi Üniversitesi Döner Sermaye Saymanlık Müdürlüğü', 'defterdarlik', 'Beşiktaş', '', 'Cevdet Paşa Caddesi No: 115 34342 Bebek/İstanbul', '', 1840,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=D%C3%B6ner+Sermaye+ve+Saymanl%C4%B1k+M%C3%BCd%C3%BCrl%C3%BCkleri&vdKod=Bo%C4%9Fazi%C3%A7i+%C3%9Cniversitesi+D%C3%B6ner+Sermaye+Saymanl%C4%B1k+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 359 74 79', ''], ['Santral', '0212 359 69 17', ''], ['Faks', '0212 287 19 02', '']]],
        ['Darphane ve Damga Matbaası Genel Müdürlüğü Döner Sermaye Saymanlık Müdürlüğü', 'defterdarlik', 'Beşiktaş', '', 'Emirhan Caddesi Fikirtaş Beşiktaş/İstanbul', '', 1850,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=D%C3%B6ner+Sermaye+ve+Saymanl%C4%B1k+M%C3%BCd%C3%BCrl%C3%BCkleri',
            [['Santral', '0212 370 90 00', ''], ['Faks', '0212 370 90 96', '']]],
        ['Darphane ve Damga Matbaası Saymanlık Müdürlüğü', 'defterdarlik', 'Kartal', '', 'Orhantepe Mahallesi Tekel Caddesi No: 6 Kartal/İstanbul', '', 1860,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=D%C3%B6ner+Sermaye+ve+Saymanl%C4%B1k+M%C3%BCd%C3%BCrl%C3%BCkleri&vdKod=Darphane+ve+Damga+Matbaas%C4%B1+Saymanl%C4%B1k+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 370 90 00', '2620'], ['Santral', '0212 370 90 00', ''], ['Santral', '0212 370 90 26', ''], ['Faks', '0212 370 90 97', '']]],
        ['Erenköy Gümrük Saymanlık Müdürlüğü', 'defterdarlik', 'Ataşehir', '', 'Kayışdağı Caddesi İETT Garajı Yanı Küçükbakkalköy Ataşehir/İstanbul', '', 1870,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=D%C3%B6ner+Sermaye+ve+Saymanl%C4%B1k+M%C3%BCd%C3%BCrl%C3%BCkleri&vdKod=Erenk%C3%B6y+G%C3%BCmr%C3%BCk+Saymanl%C4%B1k+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0216 364 29 79', ''], ['Faks', '0216 364 29 84', '']]],
        ['Galatasaray Üniversitesi Döner Sermaye Saymanlık Müdürlüğü', 'defterdarlik', 'Beşiktaş', '', 'Yıldız Mahallesi Çırağan Caddesi No: 36 Beşiktaş/İstanbul', '', 1880,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=D%C3%B6ner+Sermaye+ve+Saymanl%C4%B1k+M%C3%BCd%C3%BCrl%C3%BCkleri&vdKod=Galatasaray+%C3%9Cniversitesi+D%C3%B6ner+Sermaye+Saymanl%C4%B1k+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 227 44 80', '3701'], ['Santral', '0212 227 44 80', ''], ['Santral', '0212 227 44 37', ''], ['Faks', '0212 975 22 90', '']]],
        ['Hava Harp Okulu Saymanlık Müdürlüğü', 'defterdarlik', 'Bakırköy', '', 'Eski Havaalanı Caddesi Havacılık Müzesi Yanı Yeşilköy/İstanbul', '', 1890,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=D%C3%B6ner+Sermaye+ve+Saymanl%C4%B1k+M%C3%BCd%C3%BCrl%C3%BCkleri&vdKod=Hava+Harp+Okulu+Saymanl%C4%B1k+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 663 24 90', ''], ['Faks', '0212 663 28 29', '']]],
        ['Haydarpaşa Gümrük Saymanlık Müdürlüğü', 'defterdarlik', 'Üsküdar', '', 'Haydarpaşa Gümrük Saymanlık Müdürlüğü Burhan Felek Caddesi Kat: 3 Üsküdar/İstanbul', '', 1900,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=D%C3%B6ner+Sermaye+ve+Saymanl%C4%B1k+M%C3%BCd%C3%BCrl%C3%BCkleri&vdKod=Haydarpa%C5%9Fa+G%C3%BCmr%C3%BCk+Saymanl%C4%B1k+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0216 337 91 73', ''], ['Faks', '0216 330 65 36', '']]],
        ['İstanbul Boğaz Komutanlığı Saymanlık Müdürlüğü', 'defterdarlik', 'Beykoz', '', 'Anadolu Kavağı Mah. 34825 Beykoz/İstanbul', '', 1910,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=D%C3%B6ner+Sermaye+ve+Saymanl%C4%B1k+M%C3%BCd%C3%BCrl%C3%BCkleri&vdKod=%C4%B0stanbul+Bo%C4%9Faz+Komutanl%C4%B1%C4%9F%C4%B1+Saymanl%C4%B1k+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0216 320 25 27', '']]],
        ['İstanbul Gümrük Saymanlık Müdürlüğü', 'defterdarlik', 'Bakırköy', '', 'Yeşilköy Mahallesi Havalimanı Atatürk Caddesi No: 4 34149 Bakırköy/İstanbul', '', 1920,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=D%C3%B6ner+Sermaye+ve+Saymanl%C4%B1k+M%C3%BCd%C3%BCrl%C3%BCkleri&vdKod=%C4%B0stanbul+G%C3%BCmr%C3%BCk+Saymanl%C4%B1k+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 463 69 43', ''], ['Faks', '0212 249 36 26', '']]],
        ['İstanbul Havalimanı Gümrük Saymanlık Müdürlüğü', 'defterdarlik', 'Arnavutköy', '', 'Tayakadın Mahallesi Ulubatlı Hasan Caddesi Kargo Şehri Gümrük İdare Binası Kat: 1 Arnavutköy/İstanbul', '', 1930,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=D%C3%B6ner+Sermaye+ve+Saymanl%C4%B1k+M%C3%BCd%C3%BCrl%C3%BCkleri&vdKod=%C4%B0stanbul+Havaliman%C4%B1+G%C3%BCmr%C3%BCk+Saymanl%C4%B1k+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 891 96 95', ''], ['Faks', '0212 891 96 20', '']]],
        ['İstanbul Teknik Üniversitesi Döner Sermaye Saymanlık Müdürlüğü', 'defterdarlik', 'Sarıyer', '', 'İstanbul Teknik Üniversitesi Ayazağa Kampüsü Maslak/İstanbul', '', 1940,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=D%C3%B6ner+Sermaye+ve+Saymanl%C4%B1k+M%C3%BCd%C3%BCrl%C3%BCkleri&vdKod=%C4%B0stanbul+Teknik+%C3%9Cniversitesi+D%C3%B6ner+Sermaye+Saymanl%C4%B1k+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 285 39 68', '130'], ['Santral', '0212 285 69 24', ''], ['Faks', '0212 285 39 89', '']]],
        ['İstanbul Üniversitesi Döner Sermaye Saymanlık Müdürlüğü', 'defterdarlik', 'Fatih', '', 'İstanbul Üniversitesi Tıp Fakültesi Dekanlığı Döner Sermaye Saymanlık Müdürlüğü Kat: 3 Fatih/İstanbul', '', 1950,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=D%C3%B6ner+Sermaye+ve+Saymanl%C4%B1k+M%C3%BCd%C3%BCrl%C3%BCkleri&vdKod=%C4%B0stanbul+%C3%9Cniversitesi+D%C3%B6ner+Sermaye+Saymanl%C4%B1k+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 414 21 00', '31436'], ['Santral', '0212 414 20 00', '322'], ['Faks', '0212 635 11 77', '']]],
        ['İstanbul Üniversitesi-Cerrahpaşa Döner Sermaye Saymanlık Müdürlüğü', 'defterdarlik', 'Avcılar', '', 'Bağlariçi Caddesi No: 7 D: 1A Üniversite 34320 Avcılar/İstanbul', '', 1960,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=D%C3%B6ner+Sermaye+ve+Saymanl%C4%B1k+M%C3%BCd%C3%BCrl%C3%BCkleri&vdKod=%C4%B0stanbul+%C3%9Cniversitesi-Cerrahpa%C5%9Fa+D%C3%B6ner+Sermaye+Saymanl%C4%B1k+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 404 07 87', ''], ['Faks', '0212 404 07 88', '']]],
        ['Jandarma Saymanlık Müdürlüğü', 'defterdarlik', 'Kartal', '', 'Şehit Yarbay Mesut Kuru Kışlası E-5 Yanyol Soğanlık Yeni Kartal/İstanbul', '', 1970,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=D%C3%B6ner+Sermaye+ve+Saymanl%C4%B1k+M%C3%BCd%C3%BCrl%C3%BCkleri&vdKod=Jandarma+Saymanl%C4%B1k+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0216 309 32 90', ''], ['Faks', '0216 377 82 78', '']]],
        ['Kültür Bakanlığı İstanbul Döner Sermaye Saymanlık Müdürlüğü', 'defterdarlik', 'Fatih', '', 'Hobyar Mahallesi Hayri Efendi Caddesi No: 2/1 Eminönü Fatih/İstanbul', '', 1980,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=D%C3%B6ner+Sermaye+ve+Saymanl%C4%B1k+M%C3%BCd%C3%BCrl%C3%BCkleri',
            [['Santral', '0212 522 41 76', ''], ['Faks', '0212 522 41 76', '']]],
        ['Kuzey Deniz Saha Komutanlığı Saymanlık Müdürlüğü', 'defterdarlik', 'Beyoğlu', '', 'Turabibaba Caddesi Kasımpaşa Beyoğlu/İstanbul', '', 1990,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=D%C3%B6ner+Sermaye+ve+Saymanl%C4%B1k+M%C3%BCd%C3%BCrl%C3%BCkleri&vdKod=Kuzey+Deniz+Saha+Komutanl%C4%B1%C4%9F%C4%B1+Saymanl%C4%B1k+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 254 31 50', ''], ['Faks', '0212 254 88 99', '']]],
        ['Marmara Üniversitesi Döner Sermaye Saymanlık Müdürlüğü', 'defterdarlik', 'Kadıköy', '', 'Marmara Üniversitesi Göztepe Kampüsü Göztepe/İstanbul', '', 2000,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=D%C3%B6ner+Sermaye+ve+Saymanl%C4%B1k+M%C3%BCd%C3%BCrl%C3%BCkleri&vdKod=Marmara+%C3%9Cniversitesi+D%C3%B6ner+Sermaye+Saymanl%C4%B1k+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0216 777 19 92', ''], ['Santral', '0216 777 19 90', ''], ['Faks', '0216 777 19 91', '']]],
        ['Milli Savunma Bakanlığı Tedarik Bölge Başkanlığı Saymanlık Müdürlüğü', 'defterdarlik', 'Fatih', '', 'İstasyon Arkası Sokak Sirkeci Fatih/İstanbul', '', 2010,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=D%C3%B6ner+Sermaye+ve+Saymanl%C4%B1k+M%C3%BCd%C3%BCrl%C3%BCkleri',
            [['Santral', '0212 514 00 10', ''], ['Faks', '0212 513 87 81', '']]],
        ['Tuzla Piyade Okulu Saymanlık Müdürlüğü', 'defterdarlik', 'Tuzla', '', 'Tuzla Piyade Okulu Saymanlık Müdürlüğü Tuzla/İstanbul', '', 2020,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=D%C3%B6ner+Sermaye+ve+Saymanl%C4%B1k+M%C3%BCd%C3%BCrl%C3%BCkleri&vdKod=Tuzla+Piyade+Okulu+Saymanl%C4%B1k+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0216 395 00 42', '104'], ['Faks', '0216 446 02 76', '']]],
        ['Yıldız Teknik Üniversitesi Döner Sermaye Saymanlık Müdürlüğü', 'defterdarlik', 'Esenler', '', 'Yıldız Teknik Üniversitesi Davutpaşa Kampüsü Taş Kışla Bina Zemin Kat: A-1031 Esenler/İstanbul', '', 2030,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=D%C3%B6ner+Sermaye+ve+Saymanl%C4%B1k+M%C3%BCd%C3%BCrl%C3%BCkleri&vdKod=Y%C4%B1ld%C4%B1z+Teknik+%C3%9Cniversitesi+D%C3%B6ner+Sermaye+Saymanl%C4%B1k+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
            [['Santral', '0212 383 34 17', ''], ['Faks', '0212 327 37 27', '']]],
        ['Kocamustafapaşa Vergi Dairesi', 'vergi_dairesi', 'Fatih', '034273', 'Akşemsettin Mahallesi Adnan Menderes Bulvarı No: 56 Fatih/İstanbul', 'Tasfiye hâlinde', 2040,
            'GİB — Adres ve Telefon Bilgileri: https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Vergi+Daireleri&vdKod=KOCAMUSTAFAPA%C5%9EA+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.',
            [['Santral', '0212 453 82 00', '']]],
    ],
];

return [
    'description' => 'Kurum rehberi: GİB İstanbul rehberiyle aynı birimin numarası güncellendi, Defterdarlık birimleri ve Kocamustafapaşa VD eklendi',
    'veri' => $veri,
    'up' => static function (Database $db) use ($veri): void {
        $now = Database::now();
        $notlar = [];
        $rakam = static fn (string $s): string => (string) preg_replace('/\D/', '', $s);
        // Birim adı karşılaştırması: büyük/küçük harf, noktalama ve "Servisi" eki fark etmez ("Vergilendirme 1 Servisi" = "Vergilendirme-1")
        $bn = static fn (string $s): string => trim((string) preg_replace(['/\b(servisi|servis)\b/u', '/\s+/u'], ['', ' '], App\Core\KurumRehberi::norm($s)));
        $kayma = 'PDF tablosu kaymalı; servis–dahili eşleşmesi doğrulanmadı';
        $v = $veri();
        $kurumId = static fn (string $ad): int => (int) $db->value('SELECT id FROM kurumlar WHERE ad = ? AND il = ?', [$ad, 'İstanbul']);
        $degisen = [];

        foreach ($v['guncelle'] as $ad => $satirlar) {
            $kid = $kurumId($ad);
            if ($kid === 0) {
                $notlar[] = "{$ad} kaydı bulunamadı; GİB İstanbul adres-telefon rehberindeki servis numaralarını elle kontrol edin";
                continue;
            }
            foreach ($satirlar as $s) {
                [$birim, $eTel, $eDah, $yTel, $yDah] = $s;
                $resmiYap = !empty($s[5]);
                $id = (int) $db->value('SELECT id FROM kurum_numaralari WHERE kurum_id = ? AND birim = ? AND telefon = ? AND dahili = ? ORDER BY id LIMIT 1', [$kid, $birim, $eTel, $eDah]);
                if ($id === 0) {
                    if (!$db->value('SELECT 1 FROM kurum_numaralari WHERE kurum_id = ? AND birim = ? AND telefon = ? AND dahili = ?', [$kid, $birim, $yTel, $yDah])) {
                        $notlar[] = "{$ad} {$birim} " . trim("{$eTel} {$eDah}") . " satırı panelden değiştirilmiş ya da silinmiş; GİB rehberindeki değer " . trim("{$yTel} {$yDah}") . ', elle kontrol edin';
                    }
                    continue;
                }
                $set = ['telefon' => $yTel, 'dahili' => $yDah, 'updated_at' => $now];
                if ($resmiYap) {
                    $set['kaynak_turu'] = 'resmi';
                    if ((string) $db->value('SELECT aciklama FROM kurum_numaralari WHERE id = ?', [$id]) === $kayma) {
                        $set['aciklama'] = '';
                    }
                }
                $db->update('kurum_numaralari', $set, 'id = :id', ['id' => $id]);
                $degisen[$kid] = true;
            }
        }

        foreach ($v['birlestir'] as $ad => $satirlar) {
            $kid = $kurumId($ad);
            if ($kid === 0) {
                continue;
            }
            foreach ($satirlar as [$birim, $tel, $dah, $gib]) {
                $id = (int) $db->value('SELECT id FROM kurum_numaralari WHERE kurum_id = ? AND birim = ? AND telefon = ? AND dahili = ? ORDER BY id LIMIT 1', [$kid, $birim, $tel, $dah]);
                if ($id === 0) {
                    continue; // zaten birleştirilmiş ya da panelden silinmiş
                }
                $gibAnahtar = array_map(static fn ($g) => $rakam($g[0]) . '/' . $rakam($g[1]), $gib);
                $gibVar = false;
                foreach ($db->fetchAll('SELECT id, birim, telefon, dahili FROM kurum_numaralari WHERE kurum_id = ? AND id <> ?', [$kid, $id]) as $n) {
                    if ($bn((string) $n['birim']) === $bn($birim) && in_array($rakam((string) $n['telefon']) . '/' . $rakam((string) $n['dahili']), $gibAnahtar, true)) {
                        $gibVar = true;
                        break;
                    }
                }
                if ($gibVar) {
                    $db->query('DELETE FROM kurum_numaralari WHERE id = ?', [$id]);
                } else {
                    $db->update('kurum_numaralari', ['telefon' => $gib[0][0], 'dahili' => $gib[0][1], 'kaynak_turu' => 'resmi', 'updated_at' => $now], 'id = :id', ['id' => $id]);
                }
                $degisen[$kid] = true;
            }
        }

        $mevcut = [];
        foreach ($db->fetchAll('SELECT ad, il FROM kurumlar') as $k) {
            $mevcut[App\Core\KurumRehberi::kurumKey((string) $k['ad']) . '|' . App\Core\KurumRehberi::norm((string) $k['il'])] = (string) $k['ad'];
        }
        foreach ($v['kurumlar'] as [$ad, $tur, $ilce, $kod, $adres, $aciklama, $sira, $kaynak, $numaralar]) {
            $anahtar = App\Core\KurumRehberi::kurumKey($ad) . '|' . App\Core\KurumRehberi::norm('İstanbul');
            if (isset($mevcut[$anahtar])) {
                if ($mevcut[$anahtar] !== $ad || !$db->value('SELECT 1 FROM kurumlar WHERE ad = ? AND il = ? AND tur = ?', [$ad, 'İstanbul', $tur])) {
                    $notlar[] = "{$ad} adlı (ya da aynı adlı) kurum zaten var; GİB İstanbul rehberindeki kayıt eklenmedi, elle kontrol edin";
                }
                continue;
            }
            $kid = (int) $db->insert('kurumlar', ['ad' => $ad, 'tur' => $tur, 'il' => 'İstanbul', 'ilce' => $ilce, 'kod' => $kod, 'adres' => $adres, 'eposta' => '',
                'web' => '', 'aciklama' => $aciklama, 'kaynak_turu' => 'resmi', 'kaynak' => $kaynak, 'is_active' => 1, 'sort_order' => $sira, 'updated_at' => $now]);
            foreach ($numaralar as $i => [$birim, $tel, $dah]) {
                $db->insert('kurum_numaralari', ['kurum_id' => $kid, 'birim' => $birim, 'telefon' => $tel, 'dahili' => $dah, 'aciklama' => '',
                    'kaynak_turu' => 'resmi', 'gizli' => 0, 'sort_order' => ($i + 1) * 10, 'updated_at' => $now]);
            }
            $mevcut[$anahtar] = $ad;
        }

        // Kurum sayfası başlığı: ad + " Telefon Numaraları" 60 karakteri aşan yeni kurumlara seo.php'deki kısa başlık (kayıt yoksa eklenir,
        // başlık boşsa yazılır; panelden yazılmış başlığa dokunulmaz, not düşer). Açıklama boş: KurumController kurumdan üretir.
        $seo = require dirname(__DIR__) . '/content/seo.php';
        foreach ([
            'kurum:buyuk-mukellefler-uygulama-denetim-mudurlugu',
            'kurum:esenler-uygulama-denetim-mudurlugu-buyuk-mukellef',
            'kurum:ihbar-ve-sikayetleri-degerlendirme-mudurlugu',
            'kurum:tahsilat-takip-koordinasyon-ve-degerlendirme-mudurlugu',
            'kurum:bilgi-islem-ve-elektronik-belge-yonetimi-mudurlugu',
            'kurum:adli-tip-kurumu-doner-sermaye-saymanlik-mudurlugu',
            'kurum:ataturk-hava-limani-gumruk-saymanlik-mudurlugu',
            'kurum:bogazici-universitesi-doner-sermaye-saymanlik-mudurlugu',
            'kurum:darphane-ve-damga-matbaasi-genel-mudurlugu-doner-sermaye-saymanlik-mudurlugu',
            'kurum:darphane-ve-damga-matbaasi-saymanlik-mudurlugu',
            'kurum:galatasaray-universitesi-doner-sermaye-saymanlik-mudurlugu',
            'kurum:istanbul-bogaz-komutanligi-saymanlik-mudurlugu',
            'kurum:istanbul-havalimani-gumruk-saymanlik-mudurlugu',
            'kurum:istanbul-teknik-universitesi-doner-sermaye-saymanlik-mudurlugu',
            'kurum:istanbul-universitesi-doner-sermaye-saymanlik-mudurlugu',
            'kurum:istanbul-universitesi-cerrahpasa-doner-sermaye-saymanlik-mudurlugu',
            'kurum:kultur-bakanligi-istanbul-doner-sermaye-saymanlik-mudurlugu',
            'kurum:kuzey-deniz-saha-komutanligi-saymanlik-mudurlugu',
            'kurum:marmara-universitesi-doner-sermaye-saymanlik-mudurlugu',
            'kurum:milli-savunma-bakanligi-tedarik-bolge-baskanligi-saymanlik-mudurlugu',
            'kurum:yildiz-teknik-universitesi-doner-sermaye-saymanlik-mudurlugu',
        ] as $key) {
            $baslik = (string) ($seo[$key][0] ?? '');
            if ($baslik === '') {
                continue;
            }
            $row = $db->fetch('SELECT id, title FROM seo_meta WHERE route_key = ?', [$key]);
            if (!$row) {
                $db->insert('seo_meta', ['route_key' => $key, 'title' => $baslik, 'description' => '', 'updated_at' => $now]);
            } elseif ((string) $row['title'] === '') {
                $db->update('seo_meta', ['title' => $baslik, 'updated_at' => $now], 'id = :id', ['id' => $row['id']]);
            } elseif ((string) $row['title'] !== $baslik) {
                $notlar[] = "SEO {$key} başlık panelden değiştirilmiş; önerilen metin: \"{$baslik}\"";
            }
        }

        foreach (array_keys($degisen) as $kid) {
            $db->update('kurumlar', ['updated_at' => $now], 'id = :id', ['id' => $kid]);
        }
        foreach ($notlar as $not) {
            $detay = mb_substr('0134: ' . $not, 0, 500);
            if ($db->fetch("SELECT id FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail = ?", [$detay])) {
                continue;
            }
            $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => $detay, 'ip' => '', 'created_at' => $now]);
            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, $detay . "\n");
            }
        }
        Cache::clear();
        if (class_exists(\App\Core\Search::class)) {
            \App\Core\Search::flush();
        }
    },
];
