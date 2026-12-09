<?php
declare(strict_types=1);

/**
 * Nöbetçi ayarları (App\Core\Nobetci; grup 'izleme'). Kaynak tek: migration 0107 mevcut kurulumlara, dev/seed-data.php ilk kuruluma ekler.
 * Dönüş: list<[anahtar, varsayılan, etiket, tür, sıra]>
 */
return [
    ['nobetci_eposta_aktif', '1', 'Nöbetçi uyarılarını e-postayla gönder (kapalıyken uyarılar yalnız Özet ekranında görünür)', 'bool', 1],
    ['nobetci_eposta', '', 'Uyarı e-posta adresi (boşsa etkin tam yetkili yöneticilerin kayıtlı adresleri; virgülle en çok 3 adres)', 'text', 2],
    ['nobetci_tekrar_saat', '6', 'Süren bir uyarı en çok kaç saatte bir yeniden bildirilsin (1–168)', 'text', 3],
    ['nobetci_pencere_dk', '10', '5xx ve 429 sayımı için erişim günlüğünde geriye bakılan süre (dakika, 1–120)', 'text', 4],
    ['nobetci_5xx_esik', '10', 'Bu pencerede şu sayıda sunucu hatası (5xx) yanıtı alarm üretir (0: kapalı)', 'text', 5],
    ['nobetci_429_esik', '150', 'Bu pencerede şu sayıda hız sınırı (429) yanıtı uyarı üretir (0: kapalı)', 'text', 6],
    ['nobetci_giris_esik', '20', 'Son 1 saatte şu sayıda başarısız yönetim paneli girişi alarm üretir (0: kapalı)', 'text', 7],
    ['nobetci_disk_esik', '85', 'Disk doluluğu uyarı eşiği (%; 10 puan üstü alarm)', 'text', 8],
    ['nobetci_sertifika_gun', '21', 'TLS sertifikasının bitişine bu kadar gün kalınca uyar (7 günün altı alarm)', 'text', 9],
    ['nobetci_yedek_saat', '26', 'Son başarılı sunucu dışı yedek bu kadar saatten eskiyse alarm (0: yedek denetimi kapalı)', 'text', 10],
    ['nobetci_butunluk', '1', 'Webroot bütünlük denetimi (yayındaki dosyaların git deposuyla karşılaştırılması)', 'bool', 11],
];
