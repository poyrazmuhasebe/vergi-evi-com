<?php
declare(strict_types=1);

/*
 * İçerik dosyalarındaki (database/content/) resmî kaynak bağlantıları, oran sayfalarının yıl durumu cümlesi ve kurumsal sayfa
 * eklemelerinden (migration 0121–0123) ÖNCEKİ metin: [dosya => [slug => [yeni parça => önceki parça]]], strtr ile uygulanır.
 * Önceki migration'ların testleri, eski varsayılan metni bugünkü içerik dosyasından geri kurarken önce bunu uygular.
 */
return array (
  'oranlar' => 
  array (
    'asgari-ucret' => 
    array (
      '<p>{{yeniyil:ozet-asgari-ucret-2027}} Brütten nete yalnız SGK ve işsizlik sigortası işçi payları düşülür; asgari ücrete isabet eden gelir ve damga vergisi istisnadır.</p>
<h' => '<p>2027 asgari ücret brüt, net ve işveren maliyeti tutarları; 2026\'da brüt 33.030,00 TL, net 28.075,50 TL. 2027 tutarı Aralık\'ta açıklanınca tablo güncellenir.</p>
<h',
      'ul>
<li>Asgari Ü' => 'ul>
<li>Çalışma ve Sosyal Güvenlik Bakanlığı, 2026 yılı asgari ücret tutarları (Asgari Ü',
      'misyonu Kararı, 2026 yılı tutarları (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251226.htm">Resmî Gazete 26.12.2025, sayı 33119</a>)</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayı' => 'misyonu kararı)</li>
<li>193 sayı',
      'i Kanunu</a>, md. 23' => 'i Kanunu, md. 23',
      'li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayı' => 'li>
<li>488 sayı',
      'i Kanunu</a></li>
<l' => 'i Kanunu</li>
<l',
      'li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 say' => 'li>
<li>5510 say',
      'ı Kanunu</a></li>
</' => 'ı Kanunu</li>
</',
    ),
    'gelir-vergisi-dilimleri' => 
    array (
      '<p>{{yeniyil:ozet-gelir-vergisi-2027}} 2026 ta' => '<p>2027 gelir vergisi dilimleri ve oranları; 2026 ta',
      'limlidir: matrah dilimlere bölünür ve her dilim kendi oranıyla vergilenir; üçüncü dilimin sınırı ücretlerde ve ücre' => 'limlidir. Ücret ve ücre',
      'irlerde farklıdır.</p>
<h' => 'irlerde 3. dilim farkı ve kümülatif matrah.</p>
<h',
      'ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayı' => 'ul>
<li>193 sayı',
      'i Kanunu</a>, md. 10' => 'i Kanunu, md. 10',
      'ebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">Resmî Ga' => 'ebliği (Resmî Ga',
      'mükerrer</a>)</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayı' => 'mükerrer)</li>
<li>213 sayı',
      'l Kanunu</a>, mükerr' => 'l Kanunu, mükerr',
    ),
    'sgk-taban-tavan' => 
    array (
      '<p>{{yeniyil:ozet-sgk-2027}} Prime esas kazancın tabanı brüt asgari ücrete, tavanı tabanın 9 katına eşittir; bu yüzden yeni sınırlar asgari ücretle aynı gün belli olur.</p>
<h' => '<p>2027 SGK taban ve tavan tutarları ile prim oranları; 2026\'da prime esas kazanç tabanı 33.030 TL, tavanı 297.270 TL. Yeni değerler asgari ücretle belirlenir.</p>
<h',
      'ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 say' => 'ul>
<li>5510 say',
      'ı Kanunu</a>, md. 82' => 'ı Kanunu, md. 82',
      'li>
<li>Asgari Ücret Tespit Komisyonu Kararı, 2026 yılı tutarları (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251226.htm">Resmî Gazete 26.12.2025, sayı 33119</a>)</li>
</' => 'li>
<li>Çalışma ve Sosyal Güvenlik Bakanlığı, 2026 yılı asgari ücret tutarları</li>
</',
    ),
    'kidem-tazminati-tavani' => 
    array (
      '<p>{{yeniyil:ozet-kidem-2027}} Tavan yılda iki kez, Ocak ve Temmuz\'da memur maaş katsayılarıyla değişir; 2026\'da Ocak\'ta' => '<p>2027 kıdem tazminatı tavanı ve dayanağı; 2026\'da tavan Ocak\'ta',
      ' TL oldu.</p>
<h' => ' TL oldu. 2027 Ocak tavanı memur katsayısıyla belli olur.</p>
<h',
    ),
    'yeniden-degerleme-orani' => 
    array (
      'ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayı' => 'ul>
<li>213 sayı',
      'l Kanunu</a>, mükerr' => 'l Kanunu, mükerr',
      'ebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2025/11/20251127.htm">Resmî Ga' => 'ebliği (Resmî Ga',
      'yı 33090</a>)</li>
<' => 'yı 33090)</li>
<',
      'ebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2026/11/20261124.htm">Resmî Ga' => 'ebliği (Resmî Ga',
      'yı 33440</a>; 2026 y' => 'yı 33440; 2026 y',
      'li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayı' => 'li>
<li>193 sayı',
      'i Kanunu</a>, md. 12' => 'i Kanunu, md. 12',
    ),
    'gecikme-zammi-ve-tecil-faizi-orani' => 
    array (
      'ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6183&amp;MevzuatTur=1&amp;MevzuatTertip=3">6183 say' => 'ul>
<li>6183 say',
      'da Kanun</a>, md. 48' => 'da Kanun, md. 48',
      'li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayı' => 'li>
<li>213 sayı',
      'l Kanunu</a>, md. 11' => 'l Kanunu, md. 11',
      'k %3,2; <a href="https://www.resmigazete.gov.tr/eskiler/2026/11/20261127.htm">Resmî Ga' => 'k %3,2; Resmî Ga',
      'yı 33443</a>)</li>
<' => 'yı 33443)</li>
<',
      'li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 say' => 'li>
<li>5510 say',
      'lı Kanun</a>, md. 88' => 'lı Kanun, md. 88',
    ),
    'kira-artis-orani' => 
    array (
      'ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6098&amp;MevzuatTur=1&amp;MevzuatTertip=5">6098 say' => 'ul>
<li>6098 say',
      'r Kanunu</a>, md. 33' => 'r Kanunu, md. 33',
    ),
    'yi-ufe-endeksi' => 
    array (
      'li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayı' => 'li>
<li>193 sayı',
      'i Kanunu</a>, mükerr' => 'i Kanunu, mükerr',
      'li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayı' => 'li>
<li>213 sayı',
      'l Kanunu</a>, mükerr' => 'l Kanunu, mükerr',
    ),
    'amortisman-oranlari-faydali-omur' => 
    array (
      'ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayı' => 'ul>
<li>213 sayı',
      'l Kanunu</a>, md. 31' => 'l Kanunu, md. 31',
      'ebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2004/04/20040428.htm">Resmî Ga' => 'ebliği (Resmî Ga',
      'yı 25446</a>) ve ekl' => 'yı 25446) ve ekl',
      'li>439 (<a href="https://www.resmigazete.gov.tr/eskiler/2014/08/20140807.htm">RG 07.08' => 'li>439 (RG 07.08',
      'yı 29081</a>), 458 (<a href="https://www.resmigazete.gov.tr/eskiler/2015/12/20151225.htm">RG 25.12' => 'yı 29081), 458 (RG 25.12',
      'yı 29573</a>), 506 (<a href="https://www.resmigazete.gov.tr/eskiler/2019/03/20190309.htm">RG 09.03' => 'yı 29573), 506 (RG 09.03',
      'yı 30709</a>) ve 576 (<a href="https://www.resmigazete.gov.tr/eskiler/2024/12/20241207.htm">RG 07.12' => 'yı 30709) ve 576 (RG 07.12',
      'yı 32745</a>) Sıra N' => 'yı 32745) Sıra N',
    ),
    'tek-duzen-hesap-plani' => 
    array (
      'ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayı' => 'ul>
<li>213 sayı',
      'l Kanunu</a>, md. 17' => 'l Kanunu, md. 17',
    ),
    'defter-tutma-hadleri' => 
    array (
      'ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayı' => 'ul>
<li>213 sayı',
      'l Kanunu</a>, md. 17' => 'l Kanunu, md. 17',
      'ebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231.htm">Resmî Ga' => 'ebliği (Resmî Ga',
      'yı 33124</a>, 5. mük' => 'yı 33124, 5. mük',
      'ebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2024/12/20241230.htm">Resmî Ga' => 'ebliği (Resmî Ga',
      'yı 32768</a>, 2. mük' => 'yı 32768, 2. mük',
    ),
    'fatura-duzenleme-siniri' => 
    array (
      'ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayı' => 'ul>
<li>213 sayı',
      'l Kanunu</a>, md. 23' => 'l Kanunu, md. 23',
      'ebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231.htm">Resmî Ga' => 'ebliği (Resmî Ga',
      'yı 33124</a>, 5. mük' => 'yı 33124, 5. mük',
      'ebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2024/12/20241230.htm">Resmî Ga' => 'ebliği (Resmî Ga',
      'yı 32768</a>, 2. mük' => 'yı 32768, 2. mük',
    ),
    'damga-vergisi-oranlari' => 
    array (
      'ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayı' => 'ul>
<li>488 sayı',
      'i Kanunu</a>, md. 1,' => 'i Kanunu, md. 1,',
      'o: 71), <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231.htm">Resmî Ga' => 'o: 71), Resmî Ga',
      'yı 33124</a> (5. mük' => 'yı 33124 (5. mük',
    ),
    'ticaret-sicili-harclari' => 
    array (
      'ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=492&amp;MevzuatTur=1&amp;MevzuatTertip=5">492 sayı' => 'ul>
<li>492 sayı',
      'r Kanunu</a> md. 123' => 'r Kanunu md. 123',
      'o: 98), <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231.htm">Resmî Ga' => 'o: 98), Resmî Ga',
      'yı 33124</a> (5. mük' => 'yı 33124 (5. mük',
    ),
    'memur-maas-katsayilari' => 
    array (
      'ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=657&amp;MevzuatTur=1&amp;MevzuatTertip=5">657 sayı' => 'ul>
<li>657 sayı',
      'ı Kanunu</a> md. 43 ' => 'ı Kanunu md. 43 ',
      'Kararı, <a href="https://www.resmigazete.gov.tr/eskiler/2025/08/20250827.htm">Resmî Ga' => 'Kararı, Resmî Ga',
      'yı 32999</a></li>
<l' => 'yı 32999</li>
<l',
    ),
    'yasal-faiz-orani' => 
    array (
      '2 ve 3; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=7589&amp;MevzuatTur=1&amp;MevzuatTertip=5">7589 say' => '2 ve 3; 7589 say',
      'lı Kanun</a> ile değ' => 'lı Kanun ile değ',
      ' md. 1, <a href="https://www.resmigazete.gov.tr/eskiler/2026/07/20260731.htm">RG 31.07.2026</a>)</li>
<' => ' md. 1, RG 31.07.2026)</li>
<',
    ),
    'reeskont-ve-avans-faiz-orani' => 
    array (
      '<a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">' => '<a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=5">',
    ),
    'tcmb-doviz-kurlari' => 
    array (
      '<a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">' => '<a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=5">',
    ),
    'memur-ve-emekli-zam-oranlari' => 
    array (
      'Kararı, <a href="https://www.resmigazete.gov.tr/eskiler/2025/08/20250827.htm">Resmî Ga' => 'Kararı, Resmî Ga',
      'yı 32999</a> (8. Dön' => 'yı 32999 (8. Dön',
    ),
    'zam-ve-oran-tablosu' => 
    array (
      'Kararı, <a href="https://www.resmigazete.gov.tr/eskiler/2025/08/20250827.htm">Resmî Ga' => 'Kararı, Resmî Ga',
      'yı 32999</a></li>
<l' => 'yı 32999</li>
<l',
      'ebliği, <a href="https://www.resmigazete.gov.tr/eskiler/2026/11/20261124.htm">Resmî Ga' => 'ebliği, Resmî Ga',
      'yı 33440</a></li>
</' => 'yı 33440</li>
</',
    ),
    'mtv-tutarlari' => 
    array (
      '<p>{{yeniyil:ozet-mtv-2027}} Aracınız' => '<p>Aracınız',
      'o: 58), <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">Resmî Ga' => 'o: 58), Resmî Ga',
      'mükerrer</a></li>
<l' => 'mükerrer</li>
<l',
    ),
    'harc-tutarlari' => 
    array (
      '<p>{{yeniyil:ozet-harc-2027}} Ocak 202' => '<p>Ocak 202',
      'o: 98), <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">Resmî Ga' => 'o: 98), Resmî Ga',
      'mükerrer</a></li>
<l' => 'mükerrer</li>
<l',
    ),
  ),
  'rehberler' => 
  array (
    'kagit-fatura-kalkiyor-2027' => 
    array (
      'ebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">Resmî Ga' => 'ebliği (Resmî Ga',
      'mükerrer</a>)</li>
<' => 'mükerrer)</li>
<',
      'li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayı' => 'li>
<li>213 sayı',
      'l Kanunu</a>, md. 35' => 'l Kanunu, md. 35',
    ),
    'bilanco-esasina-gecis-2027' => 
    array (
      'ebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">Resmî Ga' => 'ebliği (Resmî Ga',
      'mükerrer</a>): 2026 ' => 'mükerrer): 2026 ',
      'ebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2024/12/20241230M2.htm">Resmî Ga' => 'ebliği (Resmî Ga',
      'mükerrer</a>): 2025 ' => 'mükerrer): 2025 ',
      'ebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2026/11/20261124.htm">Resmî Ga' => 'ebliği (Resmî Ga',
      'yı 33440</a>): 2026 ' => 'yı 33440): 2026 ',
      'No: 5), <a href="https://www.resmigazete.gov.tr/eskiler/2024/11/20241108.htm">Resmî Ga' => 'No: 5), Resmî Ga',
      'yı 32716</a></li>
<l' => 'yı 32716</li>
<l',
    ),
    'e-fatura-e-arsiv-zorunlulugu' => 
    array (
      'ebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">Resmî Ga' => 'ebliği (Resmî Ga',
      'mükerrer</a>)</li>
<' => 'mükerrer)</li>
<',
    ),
    'e-arsiv-portal-basvurusu' => 
    array (
      'ebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">Resmî Ga' => 'ebliği (Resmî Ga',
      'mükerrer</a>)</li>
<' => 'mükerrer)</li>
<',
    ),
    'sahis-sirketi-nasil-kurulur' => 
    array (
      'ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayı' => 'ul>
<li>213 sayı',
      'l Kanunu</a>, md. 10' => 'l Kanunu, md. 10',
      'li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayı' => 'li>
<li>193 sayı',
      'i Kanunu</a>, md. 9,' => 'i Kanunu, md. 9,',
      'li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 say' => 'li>
<li>3065 say',
      'i Kanunu</a>, md. 17' => 'i Kanunu, md. 17',
      'li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6102&amp;MevzuatTur=1&amp;MevzuatTertip=5">6102 say' => 'li>
<li>6102 say',
      't Kanunu</a>, md. 11' => 't Kanunu, md. 11',
      'li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=492&amp;MevzuatTur=1&amp;MevzuatTertip=5">492 sayı' => 'li>
<li>492 sayı',
      'r Kanunu</a>, (1) sa' => 'r Kanunu, (1) sa',
      'o: 98), <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231.htm">RG 31.12' => 'o: 98), RG 31.12',
      'yı 33124</a> (5. mük.); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5174&amp;MevzuatTur=1&amp;MevzuatTertip=5">5174 say' => 'yı 33124 (5. mük.); 5174 say',
      'lı Kanun</a>, md. 10' => 'lı Kanun, md. 10',
      'li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=657&amp;MevzuatTur=1&amp;MevzuatTertip=5">657 sayı' => 'li>
<li>657 sayı',
      'ı Kanunu</a>, md. 28' => 'ı Kanunu, md. 28',
      'li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 say' => 'li>
<li>5510 say',
      'ı Kanunu</a>, md. 4,' => 'ı Kanunu, md. 4,',
      'md. 23 (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251219.htm">RG 19.12.2025</a>)</li>
<' => 'md. 23 (RG 19.12.2025)</li>
<',
      'Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251211.htm">RG 11.12.2025</a>); 100 N' => 'Kararı (RG 11.12.2025); 100 N',
      '9, 596 (<a href="https://www.resmigazete.gov.tr/eskiler/2026/10/20261011.htm">RG 11.10.2026</a>) ve 598 (<a href="https://www.resmigazete.gov.tr/eskiler/2026/11/20261124.htm">RG 24.11.2026</a>) Sıra N' => '9, 596 (RG 11.10.2026) ve 598 (RG 24.11.2026) Sıra N',
    ),
    'limited-sirket-nasil-kurulur' => 
    array (
      'ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6102&amp;MevzuatTur=1&amp;MevzuatTertip=5">6102 say' => 'ul>
<li>6102 say',
      't Kanunu</a>, md. 40' => 't Kanunu, md. 40',
      'Tebliğ (<a href="https://www.resmigazete.gov.tr/eskiler/2026/10/20261017.htm">RG 17.10' => 'Tebliğ (RG 17.10',
      'yı 33403</a>)</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=492&amp;MevzuatTur=1&amp;MevzuatTertip=5">492 sayı' => 'yı 33403)</li>
<li>492 sayı',
      'r Kanunu</a>, md. 12' => 'r Kanunu, md. 12',
      'o: 98), <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231.htm">RG 31.12' => 'o: 98), RG 31.12',
      'yı 33124</a> (5. mük.); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayı' => 'yı 33124 (5. mük.); 488 sayı',
      'i Kanunu</a>, (2) sa' => 'i Kanunu, (2) sa',
      ' IV-16; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4054&amp;MevzuatTur=1&amp;MevzuatTertip=5">4054 say' => ' IV-16; 4054 say',
      'lı Kanun</a>, md. 39; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5174&amp;MevzuatTur=1&amp;MevzuatTertip=5">5174 say' => 'lı Kanun, md. 39; 5174 say',
      'lı Kanun</a>, md. 24' => 'lı Kanun, md. 24',
      'li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayı' => 'li>
<li>213 sayı',
      'l Kanunu</a>, md. 10' => 'l Kanunu, md. 10',
      've 596 (<a href="https://www.resmigazete.gov.tr/eskiler/2026/10/20261011.htm">RG 11.10.2026</a>) Sıra N' => 've 596 (RG 11.10.2026) Sıra N',
      'li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5520&amp;MevzuatTur=1&amp;MevzuatTertip=5">5520 say' => 'li>
<li>5520 say',
      'i Kanunu</a>, md. 14' => 'i Kanunu, md. 14',
      'li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayı' => 'li>
<li>193 sayı',
      'i Kanunu</a>, md. 22' => 'i Kanunu, md. 22',
      'li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 say' => 'li>
<li>5510 say',
      'lı Kanun</a>, md. 4,' => 'lı Kanun, md. 4,',
      ' 9, 53; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6183&amp;MevzuatTur=1&amp;MevzuatTertip=3">6183 say' => ' 9, 53; 6183 say',
      'lı Kanun</a>, md. 35' => 'lı Kanun, md. 35',
    ),
    'resmi-tatiller-2027' => 
    array (
      'li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4857&amp;MevzuatTur=1&amp;MevzuatTertip=5">4857 say' => 'li>
<li>4857 say',
      'ş Kanunu</a>, md. 44' => 'ş Kanunu, md. 44',
      'li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayı' => 'li>
<li>213 sayı',
      'l Kanunu</a>, md. 18' => 'l Kanunu, md. 18',
    ),
  ),
  'kurumsal-sayfalar' => 
  array (
    'hakkimizda' => 
    array (
      ' Sitede {{arac_sayisi}} hesapla' => ' Sitede 100\'ü aşkın hesapla',
      'ez.</p>
<h2 id="buro-degildir">Muhasebe bürosu değildir</h2>
<p>{{site_adi}} bir bilgi ve hesaplama sitesidir; defter tutmaz, beyanname vermez, kişiye özel vergi ya da bordro danışmanlığı yapmaz. Sayfaların sağ altındaki WhatsApp bağlantısı ise siteden ayrı bir mali müşavirlik bürosuna yazmanızı sağlar. O yazışma sizinle o büro arasındadır; mesajlar bu siteye gelmez, sitedeki hesaplar ve içerik de o büronun hizmeti değildir.</p>
<h2>Veri' => 'ez.</p>
<h2>Veri',
      'eler</a>, hesapların nasıl kurulduğu ve hangi değerin hangi resmî kaynaktan geldiği <a href="/hesaplama-yontemi-ve-kaynaklar">Hesaplama yöntemi ve kaynaklar</a> sayfasında anlatılır. Son 90 günde değişen araç, oran sayfası ve değerler <a href="/degisiklik-gunlugu">Değişiklik günlüğü</a>nde tarihiyle listelenir.</p>
<h' => 'eler</a> sayfasında açıklanır.</p>
<h',
      'dayanağı, resmî metne bağlantısı ve son güncelleme tarihi ' => 'dayanağı ve son kontrol tarihi ',
      'rı için {{arac_sayisi}} ücretsi' => 'rı için 100\'ü aşkın ücretsi',
    ),
  ),
  'yasal-metinler' => 
  array (
    'iletisim' => 
    array (
      '{{site_adi}} bağımsız bir bilgi sitesidir ve mali müşavirlik hizmeti vermez; WhatsApp bağlantısı siteden ayrı bir mali müşavirlik bürosuna gider.</p>
<p>' => '',
    ),
  ),
);
