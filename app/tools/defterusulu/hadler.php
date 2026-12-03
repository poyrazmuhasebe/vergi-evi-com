<?php
declare(strict_types=1);

/*
 * Defter tutma hadleri (VUK md. 177) — Yıllık Parametreler → defterusulu_hadleri kod varsayılanı (JSON).
 * Biçim: {"YYYY": {"alis": 177/1 alış, "satis": 177/1 satış, "hasilat": 177/2 hasılat, "karma": 177/3 karma, "teyit": 1|0}}.
 * 2026: 588 Sıra No.lu VUK Genel Tebliği (RG 31.12.2025, 33124 5. Mük.; yürürlük 1.1.2026) — mevzuat.gov.tr VUK md. 177 ve dipnot 51.
 * 2022–2025: 534, 544, 556, 577 Sıra No.lu tebliğler — RG ekleriyle teyit edildi (Y1 denetimi A, 2026-12-02). teyit 0 yazılan yıl için araç uyarır.
 * 2027 tutarları tebliğ yayımlanınca eklenir (tahmin girilmez).
 */
return '{"2022":{"alis":400000,"satis":570000,"hasilat":200000,"karma":400000,"teyit":1},'
    . '"2023":{"alis":890000,"satis":1270000,"hasilat":440000,"karma":890000,"teyit":1},'
    . '"2024":{"alis":1400000,"satis":2000000,"hasilat":690000,"karma":1400000,"teyit":1},'
    . '"2025":{"alis":2000000,"satis":2800000,"hasilat":990000,"karma":2000000,"teyit":1},'
    . '"2026":{"alis":2500000,"satis":3500000,"hasilat":1200000,"karma":2500000,"teyit":1}}';
