<?php
declare(strict_types=1);

/**
 * Sohbet asistanı için bağımsız anlama ölçüm seti: ziyaretçi ağzından 120 cümle (halk dili, yazım hatası, aksansız yazım,
 * kısaltma, uzun cümle, tek sözcüklük geniş niyet, konu dışı soru).
 *
 * dugum: beklenen düğüm anahtarı. Birden çok düğüm kabul edilebiliyorsa "|" ile ayrılır (ör. tek sözcüklük "vergi").
 * 'anlasilamadi': konu dışı soru; niyete GÜVENLE gitmemeli (arama yedeği ya da anlaşılamadı doğru sayılır).
 */
return [
    // Maaş ve bordro
    ['q' => '50 bin brüt maaş netim ne olur', 'dugum' => 'maas_brut_net'],
    ['q' => 'brutten nete maas hesaplama', 'dugum' => 'maas_brut_net'],
    ['q' => 'elime 40 bin geçsin istiyorum brütü ne olmalı', 'dugum' => 'maas_net_brut'],
    ['q' => 'netten brute nasil cevrilir', 'dugum' => 'maas_net_brut'],
    ['q' => 'bir işçinin patrona maliyeti ne kadar', 'dugum' => 'isveren_maliyeti'],
    ['q' => 'isveren maliyeti hesapla', 'dugum' => 'isveren_maliyeti'],
    ['q' => 'asgari ücret 2026 ne kadar oldu', 'dugum' => 'asgari_ucret'],
    ['q' => 'asgarı ucret net kac lira', 'dugum' => 'asgari_ucret'],
    ['q' => 'fazla mesai ücretim nasıl hesaplanır', 'dugum' => 'izin_mesai'],
    ['q' => 'yillik iznim kac gun', 'dugum' => 'izin_mesai'],
    ['q' => 'rapor parasi ne kadar yatar', 'dugum' => 'izin_mesai'],
    ['q' => 'bayramda çalıştım ne kadar alırım', 'dugum' => 'izin_mesai'],
    ['q' => 'memur maaşı ocak zammı', 'dugum' => 'memur'],
    ['q' => 'maaş', 'dugum' => 'maas_bordro|maas_brut_net'],
    ['q' => 'bordro hesaplama', 'dugum' => 'maas_bordro|maas_brut_net'],

    // İşten ayrılış
    ['q' => 'kıdem tazminatımı nasıl hesaplarım 8 yıl çalıştım', 'dugum' => 'kidem'],
    ['q' => 'kıdem tazmınatı', 'dugum' => 'kidem'],
    ['q' => 'merhaba ben 2015 ten beri ayni firmada calisiyorum gecen ay isten ciktim kidem tazminati ne kadar alirim acaba', 'dugum' => 'kidem'],
    ['q' => 'kıdem tavanı şuan kaç tl', 'dugum' => 'kidem_tavani'],
    ['q' => 'ihbar süresi kaç hafta', 'dugum' => 'ihbar'],
    ['q' => 'ihbar tazminati hesaplama', 'dugum' => 'ihbar'],
    ['q' => 'işten çıkarıldım işsizlik maaşı alabilir miyim', 'dugum' => 'issizlik|isci_hak'],
    ['q' => 'işsizlk maaşı ne kadar', 'dugum' => 'issizlik'],
    ['q' => 'kendim istifa edersem tazminat alır mıyım', 'dugum' => 'isci_hak'],
    ['q' => 'patron beni kovdu haklarim neler', 'dugum' => 'isci_hak|isten_ayrilis'],
    ['q' => 'işten ayrılırken alacağım para', 'dugum' => 'isten_ayrilis'],
    ['q' => 'işten çıkış kodu 29 ne demek', 'dugum' => 'isten_ayrilis|isci_hak'],

    // Kira
    ['q' => 'ev sahibi kiraya ne kadar zam yapabilir', 'dugum' => 'kira_artis'],
    ['q' => 'kira artis orani ocak 2027', 'dugum' => 'kira_artis'],
    ['q' => 'kiramı ne kadar artıracağım', 'dugum' => 'kira_artis'],
    ['q' => 'dükkan kirası stopaj', 'dugum' => 'kira_stopaj'],
    ['q' => 'isyeri kirasi stopaj hesapla net kira 20000', 'dugum' => 'kira_stopaj'],
    ['q' => 'evimi kiraya verdim vergi öder miyim', 'dugum' => 'kira_beyan'],
    ['q' => 'kira geliri beyannamesi ne zaman', 'dugum' => 'kira_beyan'],
    ['q' => 'kira', 'dugum' => 'kira'],

    // KDV
    ['q' => 'kdv dahil fiyattan kdv hariç tutarı bulma', 'dugum' => 'kdv_hesap'],
    ['q' => '1000 tl ye %20 kdv ekle', 'dugum' => 'kdv_hesap'],
    ['q' => 'tevkifatli fatura nasil kesilir', 'dugum' => 'kdv_tevkifat'],
    ['q' => 'kdv tefkifat 5/10', 'dugum' => 'kdv_tevkifat'],
    ['q' => 'devreden kdv nedir', 'dugum' => 'kdv_beyan'],
    ['q' => 'kdv beyannamesi hesaplama', 'dugum' => 'kdv_beyan'],
    ['q' => 'kdv', 'dugum' => 'kdv|kdv_hesap'],

    // Borç, gecikme, ceza
    ['q' => 'vergi borcuma gecikme zammı ne kadar işler', 'dugum' => 'gecikme_zammi'],
    ['q' => 'vergi borcumu taksitle ödeyebilir miyim', 'dugum' => 'tecil'],
    ['q' => 'tecil faizi kac', 'dugum' => 'tecil'],
    ['q' => 'beyannameyi geç verdim pişmanlık', 'dugum' => 'pismanlik'],
    ['q' => 'pismanlik zammi hesaplama', 'dugum' => 'pismanlik'],
    ['q' => 'vergi borcu yapılandırma çıktı mı', 'dugum' => 'yapilandirma'],
    ['q' => 'vergi cezası geldi ne yapmalıyım', 'dugum' => 'vergi_cezasi'],
    ['q' => 'usulsuzluk cezasi', 'dugum' => 'vergi_cezasi'],
    ['q' => 'ceza', 'dugum' => 'vergi_cezasi'],
    ['q' => 'sgk borcumu taksitlendirmek istiyorum', 'dugum' => 'gecikme_tecil|tecil'],

    // Emlak, MTV, tapu
    ['q' => 'emlak vergisi ne zaman ödenir', 'dugum' => 'emlak'],
    ['q' => 'araba vergisi ne kadar', 'dugum' => 'mtv'],
    ['q' => 'mtv ne kdr 1600 cc', 'dugum' => 'mtv'],
    ['q' => 'tapu harcı kim öder', 'dugum' => 'tapu'],
    ['q' => 'ev alırken tapu masrafı', 'dugum' => 'tapu'],
    ['q' => 'evimi sattım değer artış kazancı vergisi', 'dugum' => 'emlak_mtv'],
    ['q' => 'babamdan kalan miras vergisi', 'dugum' => 'emlak_mtv'],

    // Şirket
    ['q' => 'şahıs şirketi mi limited mi daha avantajlı', 'dugum' => 'sahis_limited'],
    ['q' => 'limited şirket kurmak kaç para', 'dugum' => 'sirket_kurulus'],
    ['q' => 'kurumlar vergisi oranı', 'dugum' => 'kurumlar'],
    ['q' => 'gecici vergi hesaplama', 'dugum' => 'kurumlar'],
    ['q' => 'temettü stopajı', 'dugum' => 'kurumlar'],
    ['q' => 'basit usul esnaf muafiyeti', 'dugum' => 'esnaf_defter'],
    ['q' => 'hangi defteri tutmam gerekiyor bilanço mu işletme mi', 'dugum' => 'esnaf_defter'],

    // Diğer hesaplar
    ['q' => 'amortisaman hesaplama', 'dugum' => 'amortisman'],
    ['q' => 'demirbaş faydalı ömür oranları', 'dugum' => 'amortisman'],
    ['q' => 'kredi taksiti hesapla', 'dugum' => 'faiz_kredi'],
    ['q' => 'kredimi erken kapatırsam ne öderim', 'dugum' => 'faiz_kredi'],
    ['q' => 'mevduat faizi getirisi 100 bin', 'dugum' => 'faiz_kredi'],
    ['q' => 'yüzde hesaplama', 'dugum' => 'ticari'],
    ['q' => 'kar marji nasil hesaplanir', 'dugum' => 'ticari'],
    ['q' => 'ne zaman emekli olurum', 'dugum' => 'sgk_emeklilik'],
    ['q' => 'emekli maaşı hesaplama', 'dugum' => 'sgk_emeklilik'],
    ['q' => 'dogum borclanmasi', 'dugum' => 'sgk_emeklilik'],
    ['q' => 'bağkur primi ne kadar', 'dugum' => 'sgk_prim'],
    ['q' => 'gelir vergisi hesaplama', 'dugum' => 'vergi_hesap|gv_dilim'],
    ['q' => 'damga vergisi hesapla', 'dugum' => 'vergi_hesap'],
    ['q' => 'dava harci ne kadar', 'dugum' => 'harc_yargi'],
    ['q' => 'pasaport harcı 2027', 'dugum' => 'harc_yargi'],
    ['q' => 'iki tarih arasi gun sayisi', 'dugum' => 'tarih_gun'],
    ['q' => 'resmi tatiller 2027', 'dugum' => 'tarih_gun'],

    // Oran ve tutarlar
    ['q' => 'sgk tavanı kaç tl', 'dugum' => 'sgk_taban_tavan'],
    ['q' => 'prime esas kazanç alt sınırı', 'dugum' => 'sgk_taban_tavan'],
    ['q' => 'gv dilimleri 2026', 'dugum' => 'gv_dilim'],
    ['q' => 'hangi vergi dilimindeyim', 'dugum' => 'gv_dilim'],
    ['q' => 'dilim', 'dugum' => 'gv_dilim'],
    ['q' => 'yasal faiz oranı ne', 'dugum' => 'faiz_oranlari'],
    ['q' => 'reeskont faizi', 'dugum' => 'faiz_oranlari'],
    ['q' => 'dolar kuru bugün', 'dugum' => 'doviz_enflasyon'],
    ['q' => 'enflasyon oranı kaç', 'dugum' => 'doviz_enflasyon'],
    ['q' => 'kur', 'dugum' => 'doviz_enflasyon'],

    // Kurum telefonları
    ['q' => 'kadıköy vergi dairesi telefonu', 'dugum' => 'vergi_dairesi'],
    ['q' => 'vd tel', 'dugum' => 'vergi_dairesi'],
    ['q' => 'sgk telefon numarasi', 'dugum' => 'sgk_kurum'],
    ['q' => 'alo 170', 'dugum' => 'sgk_kurum'],
    ['q' => 'vimer hattı', 'dugum' => 'gib_kurum'],
    ['q' => 'e-fatura destek hattı numarası', 'dugum' => 'gib_kurum'],

    // Vergi/SGK soruları
    ['q' => 'muhtasar beyanname son gün ne zaman', 'dugum' => 'beyanname_takvim'],
    ['q' => 'beyannamede hata yaptım düzeltme nasıl yapılır', 'dugum' => 'beyanname_duzeltme'],
    ['q' => 'vergi incelemesine alındım', 'dugum' => 'inceleme'],
    ['q' => 'izaha davet yazısı geldi', 'dugum' => 'inceleme'],
    ['q' => 'sgk primi hesaplama', 'dugum' => 'sgk_prim'],
    ['q' => 'vergi', 'dugum' => 'vergi_sgk_soru|vergi_hesap'],
    ['q' => 'sgk', 'dugum' => 'sgk_prim|sgk_kurum|vergi_sgk_soru'],

    // Belge ve fatura
    ['q' => 'e arsiv fatura kesmek istiyorum', 'dugum' => 'earsiv'],
    ['q' => 'e-faturaya geçmek zorunda mıyım', 'dugum' => 'efatura_zorunluluk'],
    ['q' => 'faturayı iptal etmek için kaç gün var', 'dugum' => 'fatura_iptal'],
    ['q' => 'eşim ev hanımı ben de serbest meslek yapıyorum makbuz keserken stopajı nasıl hesaplıyorum', 'dugum' => 'smm'],
    ['q' => 'gider pusulası nasıl düzenlenir', 'dugum' => 'diger_belge'],
    ['q' => 'vergi numarası doğrulama', 'dugum' => 'dogrulama'],

    // Site, uzman, selamlaşma
    ['q' => 'sitede hesap yanlış çıkıyor', 'dugum' => 'site'],
    ['q' => 'bir insanla konuşmak istiyorum', 'dugum' => 'uzman'],
    ['q' => 'tesekkurler cok sagolun', 'dugum' => 'tesekkur'],

    // Konu dışı (niyete güvenle gitmemeli)
    ['q' => 'bugün hava nasıl olacak', 'dugum' => 'anlasilamadi'],
    ['q' => 'galatasaray maçı kaçta', 'dugum' => 'anlasilamadi'],
    ['q' => 'sen robot musun', 'dugum' => 'anlasilamadi'],
    ['q' => '1 kg domates kaç lira', 'dugum' => 'anlasilamadi'],
    ['q' => 'pizza siparişi vermek istiyorum', 'dugum' => 'anlasilamadi'],
];
