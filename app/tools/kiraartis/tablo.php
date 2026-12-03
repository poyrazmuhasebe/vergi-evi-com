<?php
declare(strict_types=1);

/*
 * Kira artış oranı tablosunun kod varsayılanı (Site Ayarları → Yıllık Parametreler → kira_artis_tablosu ilk değeri).
 * Biçim: "TÜFE veri ayı (YYYY-AA)": [12 aylık ortalamalara göre değişim %, "bülten tarihi YYYY-AA-GG"]
 * Oran, veri ayını izleyen ayda yenilenen kira sözleşmelerine uygulanır (ör. "2026-10" → Kasım 2026 yenilemeleri).
 * Kaynak: TÜİK TÜFE bültenleri (alomaliye.com bülten aktarımları ve ayboga.av.tr tablosuyla çapraz kontrol); son kontrol 23.11.2026.
 * Özel kapsamlı TÜFE göstergeleri KULLANILMAZ.
 */
return <<<'JSON'
{
"2024-12": [58.51, "2025-01-03"],
"2025-01": [56.35, "2025-02-03"],
"2025-02": [53.83, "2025-03-03"],
"2025-03": [51.26, "2025-04-03"],
"2025-04": [48.73, "2025-05-05"],
"2025-05": [45.80, "2025-06-03"],
"2025-06": [43.23, "2025-07-03"],
"2025-07": [41.13, "2025-08-04"],
"2025-08": [39.62, "2025-09-03"],
"2025-09": [38.36, "2025-10-03"],
"2025-10": [37.15, "2025-11-03"],
"2025-11": [35.91, "2025-12-03"],
"2025-12": [34.88, "2026-01-05"],
"2026-01": [33.98, "2026-02-03"],
"2026-02": [33.39, "2026-03-03"],
"2026-03": [32.82, "2026-04-03"],
"2026-04": [32.43, "2026-05-04"],
"2026-05": [32.24, "2026-06-05"],
"2026-06": [32.03, "2026-07-03"],
"2026-07": [31.90, "2026-08-03"],
"2026-08": [31.79, "2026-09-03"],
"2026-09": [31.49, "2026-10-05"],
"2026-10": [31.23, "2026-11-03"]
}
JSON;
