<?php
declare(strict_types=1);

/*
 * Aralık 2026 beyanname ve ödeme takvimi — son günü 1–31 Aralık 2026 arasına düşen yükümlülükler (takvim tablosu; dev/setup.php seed'i
 * Takvim::seedRows ile, mevcut kurulumlar migration 0072 ile yükler — yalnız eksik kayıtları ekler).
 *
 * Kapsam, kurallar ve metinler database/content/beyanname-takvimi-2027.php ile aynıdır; kayıtlar App\Core\TakvimUretici ile kanuni
 * sürelerden hesaplanır (VUK md. 18 kaydırması App\Core\Takvim). Dayanaklar için 2027 dosyasının başlığına bakın.
 * Aralık 2026'da 2429 sayılı Kanun kapsamında resmî tatil yoktur; kaydırma yalnız hafta sonundan doğar
 * (26 Aralık 2026 Cumartesi → muhtasar ve prim hizmet ile damga vergisi 28 Aralık Pazartesi).
 * 7566 sayılı Kanun (RG 19.12.2025; geçici vergi 4. dönemi) ve 7582 sayılı Kanun (RG 4.6.2026) Aralık 2026 son günlerini değiştirmez.
 *
 * Kaynak ve kontrol (02.12.2026): GİB 2026 vergi takvimi (https://gib.gov.tr/vergi-takvimi) ve EY Türkiye vergi takvimi
 * (https://www.ey.com/tr_tr/services/tax/vergi-takvimi) ile karşılaştırıldı: 2 No.lu KDV 25.12, KDV / muhtasar ve prim hizmet / damga
 * 28.12, SGK primi 31.12 aynı. e-Defter berat tarihleri (10 ve 14 Aralık) tebliğ kuralından hesaplanmıştır.
 *
 * 06.12.2026: haberleşme vergisi (Kasım 2026, 31.12) ve 2025 hesap dönemi yerel asgari tamamlayıcı kurumlar vergisi (31.12) eklendi;
 * ikisi de GİB 2026 takvimiyle aynı (dayanaklar 2027 dosyasında; mevcut kurulumlara migration 0088).
 * 06.12.2026: 7440 sayılı Kanun yapılandırması 43. taksit (31.12) eklendi; GİB 2026 takvimiyle aynı (dayanak 2027 dosyasında; mevcut
 * kurulumlara migration 0090).
 *
 * Elde düzenlemeyin: yeni dönem dosyası app/cli/takvim-uret.php ile üretilir (insan kontrolünden sonra yayımlanır).
 */

use App\Core\TakvimUretici;

if (!class_exists(TakvimUretici::class)) {
    require_once dirname(__DIR__, 2) . '/app/core/Takvim.php';
    require_once dirname(__DIR__, 2) . '/app/core/TakvimUretici.php';
}

return TakvimUretici::uret('2026-12-01', '2026-12-31');
