<?php
declare(strict_types=1);
// Kaynak: GİB "Adres ve Telefon Bilgileri" rehberi, il Yozgat (tüm katmanlar). Son kontrol: 19.12.2026.
// Ham veri ve dönüştürme kuralları: ("Siteye uygulama (0137)"); bu dosya
// betikler/siteye_aktar.py ile üretildi. Elle düzeltme yapılabilir; migration 0137 kendi dondurulmuş verisini kullanır.
// 'sonda' => true: kurumlar dizin sırasının sonuna eklenir (mevcut kurulumların sort_order'ı kaymaz; BICIM.md).
return [
    [
        'kurum'        => 'Aydıncık Vergi Dairesi',
        'tur'          => 'vergi_dairesi',
        'il'           => 'Yozgat',
        'ilce'         => 'Aydıncık',
        'kod'          => '066269',
        'adres'        => 'Yeni Mahalle Bekir Bozdağ Caddesi Aydıncık Hükümet Konağı No:7 Aydıncık/Yozgat',
        'eposta'       => 'meis.yozgataydincik@gelirler.gov.tr',
        'web'          => '',
        'not'          => '',
        'kaynak_turu'  => 'resmi',
        'kaynak'       => 'GİB — Adres ve Telefon Bilgileri: https://www.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=66&katman=Vergi+Daireleri&vdKod=AYDINCIK+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.',
        'sonda'        => true,
        'numaralar' => [
            ['birim' => 'Faks', 'telefon' => '0354 487 12 85', 'dahili' => '', 'not' => ''],
        ],
    ],
    [
        'kurum'        => 'Çayıralan Vergi Dairesi',
        'tur'          => 'vergi_dairesi',
        'il'           => 'Yozgat',
        'ilce'         => 'Çayıralan',
        'kod'          => '066268',
        'adres'        => 'Yeni Mahalle Nuh Köşker Caddesi No:27 Çayıralan/Yozgat',
        'eposta'       => 'meis.cayiralanvd@gelirler.gov.tr',
        'web'          => '',
        'not'          => '',
        'kaynak_turu'  => 'resmi',
        'kaynak'       => 'GİB — Adres ve Telefon Bilgileri: https://www.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=66&katman=Vergi+Daireleri&vdKod=%C3%87AYIRALAN+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.',
        'sonda'        => true,
        'numaralar' => [
            ['birim' => 'Faks', 'telefon' => '0354 736 10 23', 'dahili' => '', 'not' => ''],
        ],
    ],
    [
        'kurum'        => 'Yozgat Defterdarlığı Muhakemat Müdürlüğü',
        'tur'          => 'defterdarlik',
        'il'           => 'Yozgat',
        'ilce'         => 'Merkez',
        'kod'          => '',
        'adres'        => 'Karatepe, Hoca Ahmet Yesevi Cad. No:57, 66100, 66100 Yozgat Merkez/Yozgat',
        'eposta'       => '',
        'web'          => '',
        'not'          => '',
        'kaynak_turu'  => 'resmi',
        'kaynak'       => 'GİB — Adres ve Telefon Bilgileri: https://www.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=66&katman=Muhakemat+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC&vdKod=Muhakemat+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
        'sonda'        => true,
        'numaralar' => [
            ['birim' => 'Santral', 'telefon' => '0354 212 30 00', 'dahili' => '', 'not' => ''],
        ],
    ],
    [
        'kurum'        => 'Yozgat Muhasebe Müdürlüğü',
        'tur'          => 'defterdarlik',
        'il'           => 'Yozgat',
        'ilce'         => '',
        'kod'          => '',
        'adres'        => '',
        'eposta'       => '',
        'web'          => '',
        'not'          => '',
        'kaynak_turu'  => 'resmi',
        'kaynak'       => 'GİB — Adres ve Telefon Bilgileri: https://www.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=66&katman=Muhasebe+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC&vdKod=Yozgat+Muhasebe+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
        'sonda'        => true,
        'numaralar' => [
            ['birim' => 'Santral', 'telefon' => '0354 212 30 00', 'dahili' => '', 'not' => ''],
            ['birim' => 'Faks', 'telefon' => '0354 212 50 38', 'dahili' => '', 'not' => ''],
        ],
    ],
];
