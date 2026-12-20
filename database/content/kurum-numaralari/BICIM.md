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
        'tur'    => 'vergi_dairesi',                 // vergi_dairesi | sgk | bakanlik | belediye | diger | defterdarlik
        'il'     => 'İstanbul',
        'ilce'   => 'Adalar',                        // bilinmiyorsa ''
        'kod'    => '034295',                        // vergi dairesi kodu vb.; yoksa ''
        'adres'  => 'Maden Mah. Akdemir Sok. No:2/4 Büyükada / İstanbul',
        'eposta' => 'adalarvd@gelirler.gov.tr',
        'web'    => '',
        'not'    => 'Tasfiye hâlinde',               // kısa, isteğe bağlı
        'kaynak_turu' => 'resmi',                    // resmi | derleme  (derleme = resmî kaynakla doğrulanmamış)
        'kaynak' => 'GİB İstanbul Vergi Dairesi Başkanlığı — Vergi Dairesi Müdürlükleri servis telefonları (PDF)',
        // 'sonda' => true,                          // isteğe bağlı; aşağıdaki "Sıra" kuralı
        // 'birlesti' => 'Hedef Kurum Adı',          // isteğe bağlı; aşağıdaki "Birleşen kurum" kuralı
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
- Tür `defterdarlik` ("Defterdarlık birimi"): defterdarlığa bağlı, vergi dairesi olmayan birimler (uygulama denetim müdürlükleri, daimi
  takdir komisyonları, muhasebe müdürlükleri, döner sermaye/saymanlık müdürlükleri, defterdarlık grup müdürlükleri). Defterdarlığın kendisi
  `vergi_dairesi` türünde kalır (dizinde vergi daireleriyle birlikte, rozet "Defterdarlık").
- Sıra: dizin sırası (`sort_order`) türe, sonra ada göre kurulur. Mevcut kurulumlara migration'la eklenen kurum araya girerse sonraki tüm
  kurumların sırası kayar (yükseltme testi `sort_order` karşılaştırır). Bu yüzden sonradan eklenen kurum `'sonda' => true` taşır: dizinin
  sonuna, dosya sırasıyla (dosyalar ada göre okunur) gelir; migration aynı sıra numarasını yazar. Dizin sayfası türe göre grupladığı için
  kurum yine kendi türünün başlığı altında, grubun sonunda görünür.
- İl dosyaları (`iller/<il>.php`): GİB "Adres ve Telefon Bilgileri" rehberinden İstanbul dışındaki 80 ilin vergi daireleri, defterdarlıkları
  ve defterdarlık birimleri. Elle düzenlenmez; `docs/arastirma/gib-il-telefon-rehberi/betikler/siteye_aktar.py` üretir (kurallar:
  `docs/arastirma/gib-il-telefon-rehberi.md` → "Siteye uygulama (0137)"). Kök dosyalardan SONRA, ada göre okunur; her kurum `'sonda' => true`.
  Sitede: süzgeçsiz dizin bu kurumları göstermez (il sayfası, il süzgeci ve aramada çıkar; `KurumRehberi::dizindeMi`); yalnız ilin
  defterdarlık santralini/faksını veren defterdarlık birimi ince sayfadır (noindex, site haritası dışı; `KurumRehberi::isaretle`).
  Satır adı "Defterdarlık santrali" / "Defterdarlık faksı": birimin doğrudan hattı değil, defterdarlığın ortak numarası.
- Birleşen kurum: aynı birimin iki kaydı (ör. derlemedeki eski ad + GİB'deki resmî kayıt) `'birlesti' => 'Hedef Kurum Adı'` ile birleştirilir
  (hedef aynı ilde olmalı; yoksa aktarım hata verir). Kaydın numaraları kendi kaynak türüyle hedefin listesine eklenir (derleme →
  "doğrulanmamış"), kurum yayımlanmaz ama dizin sırasındaki yeri boş tutulur: kaydı silmek sonraki kurumların `sort_order`'ını kaydırırdı.
  Mevcut kurulumlarda aynı birleştirmeyi migration yapar (numaraları taşır, kurumu siler, eski adresi `kurum_slug_gecmisi` ile hedefe yönlendirir).
- Eski hizmet binası hattı: binası taşınmış kurumda güncel resmî listede olmayan numara silinmez; `'not'` alanı
  `KurumRehberi::ESKI_BINA_NOTU` ("Eski hizmet binası hattı; daire taşındı, güncelliği doğrulanmadı") olur. Sayfada soluk, "Eski bina"
  etiketli ve listenin sonunda görünür; öne çıkan numara ve yapılandırılmış veri dışında kalır.
  Güncel resmî listede BAŞKA bir kuruma ait görünen numara (birebir telefon, dahili varsa telefon+dahili eşleşmesi) eski bina satırı
  olarak da tutulmaz, kaldırılır (sayfada başka kurumun hattı bu kurumunki gibi görünmesin; santral bloğu benzerliği yetmez).
