# Kurum numaraları veri biçimi

Bu klasördeki her `*.php` dosyası (alt çizgiyle başlayanlar hariç) aşağıdaki diziyi döndürür. Migration 0008 bunları
`kurumlar` ve `kurum_numaralari` tablolarına aktarır; sonrasında kayıtlar Yönetim → Kurum Numaraları ekranından düzenlenir.

```php
<?php
declare(strict_types=1);
// Kaynak: … · Son kontrol: 22.11.2026
return [
    [
        'kurum'  => 'Adalar Vergi Dairesi',          // Başlık; büyük/küçük harf düzgün (İSTANBUL değil İstanbul)
        'tur'    => 'vergi_dairesi',                 // vergi_dairesi | sgk | bakanlik | belediye | diger
        'il'     => 'İstanbul',
        'ilce'   => 'Adalar',                        // bilinmiyorsa ''
        'kod'    => '034295',                        // vergi dairesi kodu vb.; yoksa ''
        'adres'  => 'Maden Mah. Akdemir Sok. No:2/4 Büyükada / İstanbul',
        'eposta' => 'adalarvd@gelirler.gov.tr',
        'web'    => '',
        'not'    => 'Tasfiye hâlinde',               // kısa, isteğe bağlı
        'kaynak_turu' => 'resmi',                    // resmi | derleme  (derleme = resmî kaynakla doğrulanmamış)
        'kaynak' => 'GİB İstanbul Vergi Dairesi Başkanlığı — Vergi Dairesi Müdürlükleri servis telefonları (PDF)',
        'numaralar' => [
            // birim: servis/birim adı; telefon: "0216 382 74 19" biçiminde (alan kodu + 7 hane, boşluklu);
            // dahili: "11" ya da "11, 12"; ikisinden en az biri dolu. kaynak_turu verilmezse kurumunkini alır.
            ['birim' => 'Santral', 'telefon' => '0216 382 74 19', 'dahili' => '', 'not' => ''],
            ['birim' => 'Özlük', 'telefon' => '', 'dahili' => '11', 'not' => ''],
            ['birim' => 'Faks', 'telefon' => '0216 382 50 30', 'dahili' => '', 'not' => 'faks'],
            // Gizli kayıt (yalnız yönetim panelinde görünür, sitede yayımlanmaz):
            // ['birim' => 'İcra haciz takip', 'telefon' => '0535 …', 'dahili' => '', 'not' => 'Kişisel olabilir', 'gizli' => true],
        ],
    ],
];
```

Kurallar:
- Kişisel veri yok: personel adı ("… BEY/HANIM"), kişisel cep numarası yayımlanmaz (cep → `'gizli' => true`).
- Aynı kurum farklı dosyalarda geçebilir; aktarım `kurum` + `il` (büyük/küçük harf ve Türkçe karakter duyarsız) ile birleştirir;
  numaralar eklenir, kurum bilgisi ilk dolu değerle tamamlanır. Derleme numaraları resmî kurumun altına "doğrulanmamış" etiketiyle eklenir.
- Telefon biçimi: `0212 453 82 00` (başında 0, alan kodu 4 hane, ardından 3-2-2). Ankara/0312 aynı biçim. 444 / 0850 numaraları olduğu gibi.
