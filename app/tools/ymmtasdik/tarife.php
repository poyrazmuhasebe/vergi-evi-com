<?php
declare(strict_types=1);

/**
 * YMM tasdik ücreti aracının tarife verisi (2026 SM/SMMM/YMM Asgari Ücret Tarifesi, RG 17.12.2025/33110, Ek-3). Tutarlar KDV dahil (Ek-3 Not 4).
 * Dilim tabloları [kümülatif üst sınır, oran %]; son sonlu dilimin üst sınırı tarifede yazılı "… TL'yi aşan kısım" eşiğidir
 * (tam tasdikte 4.293.103.466 TL; dilim genişlikleri toplamı 4.293.103.465 TL. KDV iadesinde 11.476.897 TL; genişlikler toplamı 11.476.877 TL).
 * 'maktu': Yıllık Parametreler → ymm_maktu_kalemler varsayılanı ([[kod, tutar], …]); etiketler 'kalemler'de (kod => [etiket, grup, birim]).
 * Üretim: ozel-gelistirme-paketi/p1-smmm/gelistirme/uret.py.
 */
return [
 'kalemler' => [
  'EK3-I-3-g' => ['AB fonlarınca desteklenen projelerin denetlenmesi ve raporlanması — proje bazında en az (saat esası)', 'I. Gelir ve kurumlar vergisi işlemleri', 'TL (en az)'],
  'EK3-I-3-h' => ['İthalat gözetim kapsamı ürünler faaliyet raporu — en az (saat esası)', 'I. Gelir ve kurumlar vergisi işlemleri', 'TL (en az)'],
  'EK3-I-4' => ['Münferit beyanname tasdiki', 'I. Gelir ve kurumlar vergisi işlemleri', 'TL'],
  'EK3-I-5-b' => ['KVK 17, 18, 20. madde beyannameleri — saat ücreti, en az', 'I. Gelir ve kurumlar vergisi işlemleri', 'TL (en az)'],
  'EK3-III-2-a' => ['Sermaye ödendiğinin ve mevcudiyetinin tespiti ve geçmiş yıllar kârlarının sermayeye eklenmesi', 'III. Diğer tasdik işlemleri', 'TL'],
  'EK3-III-2-b' => ['Limited şirketlerin kuruluş, nevi değişikliği ve sermaye artırımlarında öz varlık ve değer tespiti', 'III. Diğer tasdik işlemleri', 'TL'],
  'EK3-III-3-a-i' => ['Dernek/vakıf muafiyet ve istisna tasdiki — iktisadi işletmesi olmayanlar', 'III. Diğer tasdik işlemleri', 'TL'],
  'EK3-III-3-a-ii' => ['Dernek/vakıf muafiyet ve istisna tasdiki — iktisadi işletmesi olanlar', 'III. Diğer tasdik işlemleri', 'TL'],
  'EK3-III-3-b-I' => ['Dernek/vakıf hesap tasdiki — iktisadi işletmesi olmayanlar', 'III. Diğer tasdik işlemleri', 'TL'],
  'EK3-III-4-b-i' => ['Yatırım teşvik belgesi kapama (rapor tanzimi) — gerçekleşen yatırımın 4.549.400 TL\'ye kadar olan kısmı', 'III. Diğer tasdik işlemleri', 'TL'],
  'EK3-III-4-b-ii' => ['Yatırım teşvik belgesi kapama — sonraki her 5.181.264 TL için (ücret 77.846 TL\'yi aşarsa taraflarca belirlenir)', 'III. Diğer tasdik işlemleri', 'TL/dilim'],
  'EK3-III-13' => ['Doğal afetlerde terkin işleri', 'III. Diğer tasdik işlemleri', 'TL'],
  'EK3-III-16-i' => ['İşletmenin KOBİ kapsamında olduğuna ilişkin rapor', 'III. Diğer tasdik işlemleri', 'TL'],
  'EK3-III-16-ii' => ['KOBİ beyannamesi tasdiki', 'III. Diğer tasdik işlemleri', 'TL'],
  'EK3-III-16-iii' => ['İthalatçı belgesi tasdiki', 'III. Diğer tasdik işlemleri', 'TL'],
  'EK3-III-16-iv' => ['Onaylanmış kişi statü belgesinin onaylanması', 'III. Diğer tasdik işlemleri', 'TL'],
  'EK3-III-16-v' => ['Yerli Malı Tebliği kapsamında yerli katkı oranı tespit raporu', 'III. Diğer tasdik işlemleri', 'TL'],
  'EK3-III-16-vi' => ['KİK Tebliği kapsamında tesis, makine, teçhizat ve diğer ekipman tespit raporu', 'III. Diğer tasdik işlemleri', 'TL'],
  'EK3-III-16-vii' => ['KİK\'e tabi olmayan kuruluşlarca istenen tespit raporları', 'III. Diğer tasdik işlemleri', 'TL'],
  'EK3-III-16-viii' => ['Maden devlet hakkı tespit raporları', 'III. Diğer tasdik işlemleri', 'TL'],
  'EK3-III-16-ix' => ['İhracatçılara yeşil pasaport verilmesine ilişkin tespit raporu', 'III. Diğer tasdik işlemleri', 'TL'],
  'EK3-V-1-A' => ['YMM kuruluş işlemleri — Tek şahıs işletmeleri', 'V. Diğer işlemler (kuruluş, danışmanlık, denetim)', 'TL'],
  'EK3-V-1-B' => ['YMM kuruluş işlemleri — Adi ortaklıklar', 'V. Diğer işlemler (kuruluş, danışmanlık, denetim)', 'TL'],
  'EK3-V-1-C' => ['YMM kuruluş işlemleri — Limited, kollektif ve adi komandit şirketler ve kooperatifler', 'V. Diğer işlemler (kuruluş, danışmanlık, denetim)', 'TL'],
  'EK3-V-1-D' => ['YMM kuruluş işlemleri — Anonim şirketler', 'V. Diğer işlemler (kuruluş, danışmanlık, denetim)', 'TL'],
  'EK3-V-2-A' => ['YMM değişiklikler — Adres değişikliği', 'V. Diğer işlemler (kuruluş, danışmanlık, denetim)', 'TL'],
  'EK3-V-2-B' => ['YMM değişiklikler — Pay devirleri', 'V. Diğer işlemler (kuruluş, danışmanlık, denetim)', 'TL'],
  'EK3-V-2-C-a' => ['YMM değişiklikler — Ana sözleşme — Adi ortaklık, adi komandit ve kollektif', 'V. Diğer işlemler (kuruluş, danışmanlık, denetim)', 'TL'],
  'EK3-V-2-C-b' => ['YMM değişiklikler — Ana sözleşme — Kooperatifler', 'V. Diğer işlemler (kuruluş, danışmanlık, denetim)', 'TL'],
  'EK3-V-2-C-c' => ['YMM değişiklikler — Ana sözleşme — Eshamlı komandit ve limited', 'V. Diğer işlemler (kuruluş, danışmanlık, denetim)', 'TL'],
  'EK3-V-2-C-d' => ['YMM değişiklikler — Ana sözleşme — Anonim şirketler', 'V. Diğer işlemler (kuruluş, danışmanlık, denetim)', 'TL'],
  'EK3-V-2-D' => ['YMM değişiklikler — Yabancı sermayeli şirket kuruluşu', 'V. Diğer işlemler (kuruluş, danışmanlık, denetim)', 'TL'],
  'EK3-V-2-E' => ['YMM değişiklikler — Nevi değiştirme', 'V. Diğer işlemler (kuruluş, danışmanlık, denetim)', 'TL'],
  'EK3-V-2-F' => ['YMM değişiklikler — Birleşme', 'V. Diğer işlemler (kuruluş, danışmanlık, denetim)', 'TL'],
  'EK3-V-2-G' => ['YMM değişiklikler — Bölünme', 'V. Diğer işlemler (kuruluş, danışmanlık, denetim)', 'TL'],
  'EK3-V-3-A-a' => ['YMM sürekli danışmanlık — önceki yıl net satışları 109.686.536 TL\'den az (aylık)', 'V. Diğer işlemler (kuruluş, danışmanlık, denetim)', 'TL/ay'],
  'EK3-V-3-A-b' => ['YMM sürekli danışmanlık — 109.686.536 TL ile 219.373.063 TL arası (aylık)', 'V. Diğer işlemler (kuruluş, danışmanlık, denetim)', 'TL/ay'],
  'EK3-V-3-A-c' => ['YMM sürekli danışmanlık — 219.373.063 TL\'yi aşan (aylık)', 'V. Diğer işlemler (kuruluş, danışmanlık, denetim)', 'TL/ay'],
  'EK3-V-3-B-a' => ['YMM arızi danışmanlık ve standart dışı işlemler — Büroda', 'V. Diğer işlemler (kuruluş, danışmanlık, denetim)', 'TL/saat'],
  'EK3-V-3-B-b' => ['YMM arızi danışmanlık ve standart dışı işlemler — İlgili işletmede', 'V. Diğer işlemler (kuruluş, danışmanlık, denetim)', 'TL/saat'],
  'EK3-V-3-D-a' => ['YMM firma muhasebe sisteminin kurulması — Hizmet-alım/satım', 'V. Diğer işlemler (kuruluş, danışmanlık, denetim)', 'TL'],
  'EK3-V-3-D-b' => ['YMM firma muhasebe sisteminin kurulması — İnşaat-imalat', 'V. Diğer işlemler (kuruluş, danışmanlık, denetim)', 'TL'],
  'EK3-V-5' => ['YMM hakemlik — karşılıklı anlaşma, en az', 'V. Diğer işlemler (kuruluş, danışmanlık, denetim)', 'TL (en az)'],
  'EK3-V-6-a' => ['SPK, EPDK, BDDK vb. bağımsız denetim — standart saat ücreti (yıllık en az 96, ara 32, fon/özel 48 saat)', 'V. Diğer işlemler (kuruluş, danışmanlık, denetim)', 'TL/saat'],
  'EK3-V-6-c-i' => ['Hazine ve Maliye Bakanlığınca istenecek özel amaçlı raporlar — en az', 'V. Diğer işlemler (kuruluş, danışmanlık, denetim)', 'TL (en az)'],
  'EK3-V-6-c-ii' => ['Diğer kurumlarca istenebilecek özel amaçlı raporlar — en az', 'V. Diğer işlemler (kuruluş, danışmanlık, denetim)', 'TL (en az)'],
  'EK3-V-8' => ['İlaç fiyatları tespit ve değerlendirmesi — her tespit için en az (3.089 TL/saat)', 'V. Diğer işlemler (kuruluş, danışmanlık, denetim)', 'TL (en az)'],
  'EK3-NOT-10' => ['Tarifede yer almayan hizmetler — saat ücreti en az', 'V. Diğer işlemler (kuruluş, danışmanlık, denetim)', 'TL/saat'],
 ],
 'maktu' => '[["EK3-I-3-g",29197],["EK3-I-3-h",19462],["EK3-I-4",31969],["EK3-I-5-b",25955],["EK3-III-2-a",12908],["EK3-III-2-b",17172],["EK3-III-3-a-i",20864],["EK3-III-3-a-ii",30596],["EK3-III-3-b-I",20864],["EK3-III-4-b-i",20864],["EK3-III-4-b-ii",3720],["EK3-III-13",12909],["EK3-III-16-i",12650],["EK3-III-16-ii",3807],["EK3-III-16-iii",6325],["EK3-III-16-iv",6325],["EK3-III-16-v",12650],["EK3-III-16-vi",12650],["EK3-III-16-vii",12650],["EK3-III-16-viii",12650],["EK3-III-16-ix",12650],["EK3-V-1-A",1918],["EK3-V-1-B",2547],["EK3-V-1-C",6440],["EK3-V-1-D",9731],["EK3-V-2-A",3864],["EK3-V-2-B",5123],["EK3-V-2-C-a",6497],["EK3-V-2-C-b",7785],["EK3-V-2-C-c",10447],["EK3-V-2-C-d",12908],["EK3-V-2-D",46709],["EK3-V-2-E",30968],["EK3-V-2-F",46709],["EK3-V-2-G",77848],["EK3-V-3-A-a",7785],["EK3-V-3-A-b",12765],["EK3-V-3-A-c",25701],["EK3-V-3-B-a",2662],["EK3-V-3-B-b",3921],["EK3-V-3-D-a",12908],["EK3-V-3-D-b",25959],["EK3-V-5",12914],["EK3-V-6-a",3089],["EK3-V-6-c-i",16111],["EK3-V-6-c-ii",19344],["EK3-V-8",9356],["EK3-NOT-10",3089]]',
 'tam_tasdik' => '[[143103449,0.2],[286206898,0.175],[500862071,0.125],[715517244,0.075],[1287931039,0.0375],[4293103466,0.002],[null,0.0015]]',
 'kdv_iade' => '[[772755,7.0],[2295363,5.5],[4556399,3.5],[7624535,1.5],[11476897,0.55],[null,0.25]]',
];
