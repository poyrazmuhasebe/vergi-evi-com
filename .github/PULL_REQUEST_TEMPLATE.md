## Ne değişti?

<!-- Kısa açıklama. İlgili konu: #... -->

## Neden?

## Resmî kaynak (oran, tutar, kural değişikliğinde ZORUNLU)

<!-- Bağlantı + belge adı + madde/fıkra + yürürlük tarihi. Kaynaksız değer değişikliği birleştirilmez. -->

## Kontrol listesi

- [ ] Tüm commit'ler DCO imzalı (`git commit -s`)
- [ ] `php -c dev/php-dev-linux.ini dev/test-araclar.php` ve `dev/test-earsiv.php` yerelde geçti
- [ ] Yeni/değişen hesap için test eklendi (örnek hesap + kenar durumlar + hata durumu); beklenen değerler bağımsız hesaplandı
- [ ] Satır içi betik / `on*=` niteliği yok (CSP); tüm çıktılar `e()` ile kaçışlı; SQL hazır ifadeli
- [ ] Şema değiştiyse yeni migration eklendi, yayınlanmış migration değiştirilmedi; gerekiyorsa `seed.sql`/`database.sql` `dev/setup.php` ile yeniden üretildi
- [ ] Kullanıcıya görünen metinler Türkçe; gerçek kişisel veri, parola, anahtar, sunucu bilgisi eklenmedi
- [ ] Görünüm değiştiyse mobil ve masaüstü ekran görüntüsü eklendi

## Ekran görüntüleri (varsa)
