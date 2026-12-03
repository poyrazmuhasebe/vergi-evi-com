<?php
declare(strict_types=1);

/*
 * Binek otomobil gider ve amortisman sınırlarının kod varsayılanı (Site Ayarları → Yıllık Parametreler → binekoto_sinirlar ilk değeri).
 * Biçim: "yıl": {"kira": aylık kira sınırı (KDV hariç, araç başına), "otvkdv": iktisaptaki ÖTV+KDV gider yazma sınırı,
 *               "amort": amortisman sınırı (ÖTV+KDV hariç ilk iktisap bedeli),
 *               "amortVergili": amortisman sınırı (ÖTV+KDV maliyete eklenmiş ya da ikinci el)}
 * Kira sınırında kiranın ödendiği/tahakkuk ettiği yılın, amortisman ve ÖTV+KDV sınırlarında aracın edinildiği yılın tutarı uygulanır.
 * Kaynaklar (son kontrol 23.11.2026):
 *   2020: kira 5.500 TL GVK md. 40/1-1 ve 68/1-5 metni (7194 s. Kanun md. 13-14; 7194 ile GVK mük. 123'e eklenen hüküm uyarınca
 *         2019 için yeniden değerleme yapılmaz — https://www.mevzuat.gov.tr/mevzuatmetin/1.4.193.pdf); ÖTV+KDV 140.000, amortisman
 *         160.000 / 300.000: 310 Seri No.lu GV Genel Tebliği (RG 27.12.2019/30991 2. mük.) md. 3/2-d ve g
 *         (https://www.turmob.org.tr/arsiv/mbs/resmigazete/30991-30991-gvk-11.pdf)
 *   2021: 313 Seri No.lu GV Genel Tebliği (RG 29.12.2020/31349 mük.) md. 3/2-e ve ğ
 *         (https://www.turmob.org.tr/arsiv/mbs/resmigazete/31349-11.pdf)
 *   2022: 317 Seri No.lu GV Genel Tebliği (RG 21.12.2021/31696) md. 3/2
 *         (https://www.lexpera.com.tr/mevzuat/tebligler/tz801y2021n31696ssn317, https://www.alomaliye.com/2021/12/21/gelir-vergisi-genel-tebligi-seri-no-317/)
 *   2023: 323 Seri No.lu GV Genel Tebliği (RG 30.12.2022/32059 2. mük.) md. 3/2-e
 *   2024: 324 Seri No.lu GV Genel Tebliği (RG 30.12.2023/32415 2. mük.) md. 3/2-e
 *   2025: 329 Seri No.lu GV Genel Tebliği (RG sayı 32768, 2. mük.; GİB Yayın 566, Temmuz 2025)
 *   2026: 332 Seri No.lu GV Genel Tebliği
 */
return <<<'JSON'
{
"2020": {"kira": 5500, "otvkdv": 140000, "amort": 160000, "amortVergili": 300000},
"2021": {"kira": 6000, "otvkdv": 150000, "amort": 170000, "amortVergili": 320000},
"2022": {"kira": 8000, "otvkdv": 200000, "amort": 230000, "amortVergili": 430000},
"2023": {"kira": 17000, "otvkdv": 440000, "amort": 500000, "amortVergili": 950000},
"2024": {"kira": 26000, "otvkdv": 690000, "amort": 790000, "amortVergili": 1500000},
"2025": {"kira": 37000, "otvkdv": 990000, "amort": 1100000, "amortVergili": 2100000},
"2026": {"kira": 46000, "otvkdv": 1200000, "amort": 1380000, "amortVergili": 2600000}
}
JSON;
