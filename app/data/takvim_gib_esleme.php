<?php
declare(strict_types=1);

/*
 * GİB vergi takvimi ↔ site takvimi (takvim tablosu) tür eşlemesi — kaynak gib_takvim (App\Core\Guncelleme\Kaynaklar\GibVergiTakvimi).
 * Dayanak: docs/arastirma/otomatik-guncelleme/takvim-analizi.md §3a (2026'da 22 türde 248 eşleşme; prototip
 * docs/arastirma/otomatik-guncelleme/gib-takvim-karsilastir.php.txt). Desenler sınırlayıcısız PCRE, büyük/küçük harf duyarsız (u).
 *
 * Satır: [sınıf, GİB title deseni, GİB description deseni (null: yok), site tur, site baslik deseni, ters denetim].
 *  - Bir GİB kaydı İLK eşleşen satırın sınıfına girer (sıra önemli: ÖTV listeleri, e-Defter gelir/diğer).
 *  - Dönem: GİB periodDescription ("Kasım 2026 Dönemi", "16-30 Kasım 2026 Dönemi") ile site başlığının son parantezi ("(Kasım 2026)",
 *    "(16–30 Kasım 2026)") aynı biçime çevrilir; iki tarafta da dönem okunursa eşleme dönemle, okunamazsa ±15 gün içindeki en yakın
 *    tarihle yapılır (e-Defter, geçici vergi, yıllık işler).
 *  - ters = true: GİB'in yayımladığı tarih aralığında sitede olup GİB'de karşılığı bulunmayan kayıt için not düşülür. e-Defter
 *    (bir site kaydı birden çok dönemi kapsar) ve GİB'in listelemediği türler (SGK prim ödemesi) için false.
 * GİB KKDF'yi bazı aylarda bozuk başlıkla yayımlıyor ("…Fonu K Kullanımını Ödemesi"): desen yalnız başlığın başına bakar.
 */
return [
    ['kdv1', '^Katma Değer Vergisinin Beyan', null, 'kdv', '^KDV beyannamesi', true],
    ['kdv2', '^Katma Değer Vergisi Tevkifatı', null, 'kdv', '^2 No\.lu KDV', true],
    ['muhtasar', '^Gelir ve Kurumlar Vergisi Tevkifatlarının', null, 'muhtasar', '^Muhtasar ve prim', true],
    ['damga', '^Sürekli Mükellefiyette Makbuz', null, 'damga', '^Damga vergisi', true],
    ['konaklama', '^Konaklama Vergisi', null, 'konaklama', '^Konaklama vergisi', true],
    ['dhv', '^Dijital Hizmet', null, 'dhv', '^Dijital hizmet', true],
    ['turizm', '^Kurumlar Vergisi Mükelleflerinin Turizm', null, 'turizm', '^Turizm payı', true],
    ['sov', '^Şans Oyunları Vergisi', null, 'sov', '^Şans oyunları', true],
    ['oiv', '^Özel İletişim', null, 'oiv', '^Özel iletişim', true],
    ['bsmv', '^Banka ve Sigorta', null, 'bsmv', '^Banka ve sigorta', true],
    ['kkdf', '^Kaynak Kullanımını Destekleme Fonu', null, 'kkdf', '^KKDF', true],
    ['gkkp', '^Geri Kazanım', null, 'gkkp', '^Geri kazanım', true],
    ['gecici', '^(Gelir|Kurum) Geçici Vergisi', null, 'gecici', '^Geçici vergi', true],
    ['otv1', '^Özel Tüketim Vergisi', 'Petrol ve Doğal ?gaz', 'otv', '^ÖTV \(I\) ', true],
    ['otv2', '^Özel Tüketim Vergisi', 'Motorlu Taşıt', 'otv', '^ÖTV \(II\) ', true],
    ['otv3', '^Özel Tüketim Vergisi', 'Alkollü|Tütün', 'otv', '^ÖTV \(III\) ', true],
    ['otv4', '^Özel Tüketim Vergisi', 'Dayanıklı Tüketim', 'otv', '^ÖTV \(IV\) ', true],
    ['mtv', '^Motorlu Taşıtlar', null, 'diger', '^Motorlu taşıtlar', true],
    ['emlak', '^Emlak Vergisinin', null, 'diger', '^Emlak vergisi', true],
    ['dkv_taksit', '^Değerli Konut Vergisinin Taksit', null, 'diger', 'değerli konut vergisi \d\. taksit', true],
    ['dkv_beyan', '^Değerli Konut Vergisinin Beyanı', null, 'diger', 'değerli konut vergisi beyannamesi', true],
    ['gelir', '^Yıllık Gelir Vergisi Beyan', null, 'gelir', 'gelir vergisi beyannamesi ve 1', true],
    ['kurumlar', '^Kurumlar Vergisi Beyan', null, 'kurumlar', 'kurumlar vergisi beyannamesi', true],
    ['defter', '^Yasal Defterlerin Açılış', null, 'defter', 'açılış tasdiki', true],
    // 2026-12-06 kapsam ekleme (takvim-analizi.md "Kapsam ekleme: YAKV + haberleşme"): GİB title "Haberleşme Vergisi Beyan ve Ödemesi"
    // (dönem "Kasım 2026 Dönemi"), "Yerel Asgari Tamamlayıcı Kurumlar Vergisi Beyan ve Ödemesi" (dönem "2025 Yılı" → ±15 gün eşleme)
    ['haberlesme', '^Haberleşme Vergisi', null, 'haberlesme', '^Haberleşme vergisi', true],
    ['yakv', '^Yerel Asgari Tamamlayıcı Kurumlar Vergisi', null, 'yakv', 'yerel asgari tamamlayıcı kurumlar vergisi', true],
    // 2026-12-06 (takvim-analizi.md "Kapsam ekleme: 7440 taksitleri"): GİB title "7440 Sayılı Kanunun Taksit Ödemesi", dönem "43. Taksit"
    // (dönem okunmaz → ±15 gün içindeki en yakın site kaydı; taksitler bir ay arayla olduğundan tek aday kalır)
    ['y7440', '^7440 Sayılı Kanun', null, 'yapilandirma', '^7440 sayılı Kanun yapılandırması', true],
    ['edefter_gelir', '^Elektronik Defter', 'Gelir Vergisi Mükelleflerinin', 'edefter', '^e-Defter berat yükleme \(gelir', false],
    ['edefter_diger', '^Elektronik Defter', 'Diğer Mükelleflerin', 'edefter', '^e-Defter berat yükleme \(kurumlar', false],
];
