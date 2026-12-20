<?php
declare(strict_types=1);
// Kaynak: GİB "Adres ve Telefon Bilgileri" rehberi, il Ardahan (tüm katmanlar). Son kontrol: 19.12.2026.
// Ham veri ve dönüştürme kuralları: ("Siteye uygulama (0137)"); bu dosya
// betikler/siteye_aktar.py ile üretildi. Elle düzeltme yapılabilir; migration 0137 kendi dondurulmuş verisini kullanır.
// 'sonda' => true: kurumlar dizin sırasının sonuna eklenir (mevcut kurulumların sort_order'ı kaymaz; BICIM.md).
return [
    [
        'kurum'        => 'Ardahan Vergi Dairesi',
        'tur'          => 'vergi_dairesi',
        'il'           => 'Ardahan',
        'ilce'         => '',
        'kod'          => '075201',
        'adres'        => 'Karagöl Mahallesi Kongre Caddesi No: 2 Yeni Hükümet Konağı D Blok Kat: 1 75000 Ardahan',
        'eposta'       => 'meis.ardahanvd@gelirler.gov.tr',
        'web'          => '',
        'not'          => '',
        'kaynak_turu'  => 'resmi',
        'kaynak'       => 'GİB — Adres ve Telefon Bilgileri: https://www.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=75&katman=Vergi+Daireleri&vdKod=ARDAHAN+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.',
        'sonda'        => true,
        'numaralar' => [
            ['birim' => 'Santral', 'telefon' => '0478 211 24 00', 'dahili' => '', 'not' => ''],
            ['birim' => 'Faks', 'telefon' => '0478 216 11 90', 'dahili' => '', 'not' => ''],
            ['birim' => 'Çıldır Şubesi', 'telefon' => '0478 311 25 94', 'dahili' => '', 'not' => 'Şube adresi: Atıf Atabey Caddesi Dedekorkut Mahallesi No: 78 75400 Çıldır/Ardahan'],
            ['birim' => 'Damal Şubesi', 'telefon' => '0478 651 42 96', 'dahili' => '', 'not' => 'Şube adresi: Konuk Sever Mahallesi İstiklal Caddesi No: 2 Kat: 3 Hükümet Konağı 75600 Damal/Ardahan'],
        ],
    ],
    [
        'kurum'        => 'Ardahan Muhasebe Müdürlüğü',
        'tur'          => 'defterdarlik',
        'il'           => 'Ardahan',
        'ilce'         => '',
        'kod'          => '',
        'adres'        => '',
        'eposta'       => '',
        'web'          => '',
        'not'          => '',
        'kaynak_turu'  => 'resmi',
        'kaynak'       => 'GİB — Adres ve Telefon Bilgileri: https://www.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=75&katman=Muhasebe+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC&vdKod=Ardahan+Muhasebe+M%C3%BCd%C3%BCrl%C3%BC%C4%9F%C3%BC',
        'sonda'        => true,
        'numaralar' => [
            ['birim' => 'Santral', 'telefon' => '0478 211 32 17', 'dahili' => '', 'not' => ''],
            ['birim' => 'Faks', 'telefon' => '0478 211 30 53', 'dahili' => '', 'not' => ''],
        ],
    ],
];
