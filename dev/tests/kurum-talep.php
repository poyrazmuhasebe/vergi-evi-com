<?php
declare(strict_types=1);

/**
 * Kurum numarası ekleme talepleri (App\Core\KurumTalep, KurumController::talep, Yönetim → Numara talepleri).
 * 1) Doğrulama kuralları, zaman damgası, hız sınırı, yinelenen talep, onay/ret: yerel veritabanında, işlem sonunda geri alınan
 *    transaction içinde (geçici kurum ve numaralar dahil). 2) Uçtan uca istekler: index.php ayrı PHP süreçlerinde çalıştırılır
 *    (CSRF'siz POST reddi, XSS'li girdinin kaçışlanması, tuzak alan, başarılı gönderimde PRG); bu süreçlerin yazdığı kayıtlar silinir.
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Core\Cache;
use App\Core\Database;
use App\Core\KurumTalep as KT;

// ---------------------------------------------------------------- telefon / dahili biçimleri
foreach ([
    ['0212 453 82 00', '0212 453 82 00'], ['02124538200', '0212 453 82 00'], ['2124538200', '0212 453 82 00'], ['+90 212 453 82 00', '0212 453 82 00'], ['+90 0212 453 82 00', '0212 453 82 00'], ['+90(0)212 453 82 00', '0212 453 82 00'],
    ['9002124538200', '0212 453 82 00'], ['90 0532 123 45 67', '0532 123 45 67'],
    ['(0216) 301-40-34', '0216 301 40 34'], ['905321234567', '0532 123 45 67'], ['0532 123 45 67', '0532 123 45 67'], ['0850 222 0 189', '0850 222 01 89'],
    ['0800 211 00 11', '0800 211 00 11'], ['444 0 189', '444 0 189'], ['4440189', '444 0 189'], ['0 444 0 189', '444 0 189'], ['ALO 170', '170'],
    ['Alo170', '170'], ['189', '189'], ['112', '112'], ['1500', '1500'], ['', ''],
    ['0112 453 82 00', null], ['0212 453 82', null], ['12345', null], ['abc', null], ['0212-453-82-00 dahili 12', null], ['+1 212 453 8200', null],
    ['0612 345 67 89', null], ['0855 222 01 89', null], ['<script>', null], ['212 453 82 00 00', null],
] as [$in, $exp]) {
    $eq('talep telefon: ' . ($in === '' ? '(boş)' : $in), KT::telefon($in), $exp);
}
$eq('talep GSM algısı', [KT::gsmMi('0532 123 45 67'), KT::gsmMi('0212 453 82 00'), KT::gsmMi('444 0 189')], [true, false, false]);
foreach ([['8539', '8539'], ['8539, 8540', '8539, 8540'], ['8539;8540 , 8539', '8539, 8540'], ['123456', '123456'], ['', ''],
    ['1234567', null], ['12a', null], ['85 39', null], ['1,2,3,4,5,6,7,8,9,10,11', null], [',', null]] as [$in, $exp]) {
    $eq('talep dahili: ' . ($in === '' ? '(boş)' : $in), KT::dahili($in), $exp);
}
$eq('talep dahili birleştirme', KT::dahiliBirlestir('12412, 12413', '12413, 12414'), '12412, 12413, 12414');
$eq('talep dahili birleştirme (boş eski)', KT::dahiliBirlestir('', '11'), '11');
$eq('talep e-posta maskesi', [KT::epostaMaske('ahmet@ornek.com'), KT::epostaMaske(''), KT::epostaMaske('a@b')], ['ah***@o***.com', '', 'a***@b***']);
$eq('talep metin sadeleşir', KT::metin("  a\u{202E}b \n\t c "), 'a b c');
$eq('talep ip özeti açık IP içermez', [strlen(KT::ipHash('203.0.113.9')), str_contains(KT::ipHash('203.0.113.9'), '203'), KT::ipHash('203.0.113.9') === KT::ipHash('203.0.113.8')], [64, false, false]);

// ---------------------------------------------------------------- zaman damgası
$now = time();
$eq('talep belirteci: geçerli', KT::tokenHata(KT::formToken($now - 10), $now), null);
$eq('talep belirteci: çok hızlı', KT::tokenHata(KT::formToken($now - 1), $now), 'hizli');
$eq('talep belirteci: süresi dolmuş', KT::tokenHata(KT::formToken($now - KT::EN_COK_SURE - 5), $now), 'sure');
$tok = KT::formToken($now - 10);
$eq('talep belirteci: imza bozuk', KT::tokenHata(substr($tok, 0, -1) . (substr($tok, -1) === 'a' ? 'b' : 'a'), $now), 'gecersiz');
$eq('talep belirteci: zaman değiştirilmiş', KT::tokenHata(($now - 100) . substr($tok, strpos($tok, '.')), $now), 'gecersiz');
$eq('talep belirteci: boş', KT::tokenHata('', $now), 'gecersiz');
$eq('talep belirteci: aynı oturumda geçerli', KT::tokenHata(KT::formToken($now - 10, 'oturum-a'), $now, 'oturum-a'), null);
$eq('talep belirteci: başka oturumda geçersiz', KT::tokenHata(KT::formToken($now - 10, 'oturum-a'), $now, 'oturum-b'), 'gecersiz');
$eskiOturum = $_SESSION ?? null;
$_SESSION = [];
KT::tokenKullanildi($tok);
$eq('talep belirteci: gönderilmiş belirteç yeniden kullanılamaz', [KT::tokenHata($tok, $now), KT::tokenHata(KT::formToken($now - 11), $now)], ['kullanildi', null]);
if ($eskiOturum === null) { unset($_SESSION); } else { $_SESSION = $eskiOturum; }

// ---------------------------------------------------------------- veritabanı (transaction içinde; sonunda geri alınır)
$db = Database::instance();
$db->pdo()->beginTransaction();
try {
    $ts = Database::now();
    $kid = $db->insert('kurumlar', ['ad' => 'Test Talep Vergi Dairesi', 'tur' => 'vergi_dairesi', 'il' => 'İstanbul', 'ilce' => 'Testköy', 'kod' => '', 'adres' => '',
        'eposta' => '', 'web' => '', 'aciklama' => '', 'kaynak_turu' => 'resmi', 'kaynak' => 'Test', 'is_active' => 1, 'sort_order' => 99990, 'updated_at' => $ts]);
    $n1 = $db->insert('kurum_numaralari', ['kurum_id' => $kid, 'birim' => 'Santral', 'telefon' => '0212 999 00 00', 'dahili' => '', 'aciklama' => '',
        'kaynak_turu' => 'resmi', 'gizli' => 0, 'sort_order' => 10, 'updated_at' => $ts]);
    $n2 = $db->insert('kurum_numaralari', ['kurum_id' => $kid, 'birim' => 'Sicil', 'telefon' => '0212 999 00 01', 'dahili' => '12, 13', 'aciklama' => '',
        'kaynak_turu' => 'resmi', 'gizli' => 0, 'sort_order' => 20, 'updated_at' => $ts]);
    $gizli = $db->insert('kurum_numaralari', ['kurum_id' => $kid, 'birim' => 'Kişisel', 'telefon' => '0532 000 00 00', 'dahili' => '', 'aciklama' => '',
        'kaynak_turu' => 'derleme', 'gizli' => 1, 'sort_order' => 30, 'updated_at' => $ts]);
    $aciklama = 'Vergi dairesi yoklama servisinin numarası, yoklama için aranır.';
    $temel = ['tur' => 'yeni_numara', 'kurum_id' => (string) $kid, 'numara_id' => '', 'kurum_adi' => '', 'il' => '', 'ilce' => '', 'birim' => 'Yoklama',
        'telefon' => '0212 999 00 02', 'dahili' => '', 'aciklama' => $aciklama, 'kaynak' => '', 'eposta' => ''];
    $hata = static fn (array $in, bool $y = false): array => array_keys(KT::dogrula($in + $temel, $db, $y)[1]);

    [$d, $e] = KT::dogrula($temel, $db);
    $eq('doğrula: geçerli yeni numara', [$e, $d['kurum_id'], $d['telefon'], $d['numara_id']], [[], $kid, '0212 999 00 02', null]);
    $eq('doğrula: telefon normalize edilir', KT::dogrula(['telefon' => '+90 (212) 999-00-02'] + $temel, $db)[0]['telefon'], '0212 999 00 02');
    $eq('doğrula: tür geçersiz', $hata(['tur' => 'sil']), ['tur']);
    $eq('doğrula: açıklama 9 karakter', $hata(['aciklama' => '123456789']), ['aciklama']);
    $eq('doğrula: açıklama 10 karakter', $hata(['aciklama' => '1234567890']), []);
    $eq('doğrula: açıklama 300 karakter', $hata(['aciklama' => str_repeat('ş', 300)]), []);
    $eq('doğrula: açıklama 301 karakter', $hata(['aciklama' => str_repeat('ş', 301)]), ['aciklama']);
    $eq('doğrula: açıklama boşluklarla şişirilemez', $hata(['aciklama' => "a      \n\n\n      b"]), ['aciklama']);
    $eq('doğrula: e-posta geçersiz', $hata(['eposta' => 'ahmet@']), ['eposta']);
    $eq('doğrula: e-posta geçerli', $hata(['eposta' => 'ahmet@example.com']), []);
    $eq('doğrula: telefon geçersiz', $hata(['telefon' => '0212 99']), ['telefon']);
    $eq('doğrula: yeni numarada telefon zorunlu', $hata(['telefon' => '']), ['telefon']);
    $eq('doğrula: yeni numarada birim zorunlu', $hata(['birim' => '']), ['birim']);
    $eq('doğrula: dahili 7 hane', $hata(['dahili' => '1234567']), ['dahili']);
    $eq('doğrula: kaynak 301 karakter', $hata(['kaynak' => str_repeat('k', 301)]), ['kaynak']);
    $eq('doğrula: rehberde zaten olan numara', $hata(['telefon' => '02129990000']), ['telefon']);
    $eq('doğrula: aynı telefon başka dahiliyle yeni sayılır', $hata(['telefon' => '0212 999 00 01', 'dahili' => '99']), []);
    $eq('doğrula: olmayan kurum', $hata(['kurum_id' => '99999999']), ['kurum_id']);
    $eq('doğrula: yeni kurum alanları zorunlu', $hata(['kurum_id' => '0']), ['kurum_adi', 'il']);
    [$d, $e] = KT::dogrula(['kurum_id' => '0', 'kurum_adi' => 'Yeni Test Kurumu', 'il' => 'Ankara', 'ilce' => 'Çankaya'] + $temel, $db);
    $eq('doğrula: yeni kurum', [$e, $d['kurum_id'], $d['kurum_adi'], $d['il']], [[], null, 'Yeni Test Kurumu', 'Ankara']);
    $eq('doğrula: dahili türünde kurum zorunlu', $hata(['tur' => 'dahili', 'kurum_id' => '', 'dahili' => '55']), ['kurum_id']);
    // "Listede yok" seçimi (kurum_id = 0 / numara_id = 0) talebi yeni numaraya çevirir
    [$d, $e] = KT::dogrula(['tur' => 'dahili', 'kurum_id' => '0', 'dahili' => '55'] + $temel, $db);
    $eq('doğrula: dahilide "kurum listede yok" → yeni numara + yeni kurum alanları', [$d['tur'], array_keys($e)], ['yeni_numara', ['kurum_adi', 'il']]);
    [$d, $e] = KT::dogrula(['tur' => 'dahili', 'numara_id' => '0', 'dahili' => '55'] + $temel, $db);
    $eq('doğrula: dahilide "birim / numara listede yok" → kurumda yeni numara', [$d['tur'], $e, $d['kurum_id'], $d['numara_id'], $d['dahili']], ['yeni_numara', [], $kid, null, '55']);
    [$d, $e] = KT::dogrula(['tur' => 'duzeltme', 'numara_id' => '0', 'telefon' => ''] + $temel, $db);
    $eq('doğrula: düzeltmede "listede yok" → yeni numara kuralları (telefon zorunlu)', [$d['tur'], array_keys($e)], ['yeni_numara', ['telefon']]);
    $eq('doğrula: boş numara seçimi türü değiştirmez', KT::dogrula(['tur' => 'dahili', 'numara_id' => '', 'dahili' => '55'] + $temel, $db)[0]['tur'], 'dahili');
    $eq('doğrula: dahili türünde dahili zorunlu', $hata(['tur' => 'dahili', 'numara_id' => (string) $n1, 'telefon' => '']), ['dahili']);
    [$d, $e] = KT::dogrula(['tur' => 'dahili', 'kurum_id' => '', 'numara_id' => (string) $n2, 'telefon' => '', 'birim' => '', 'dahili' => '14'] + $temel, $db);
    $eq('doğrula: numaradan kurum çıkarılır', [$e, $d['kurum_id'], $d['numara_id']], [[], $kid, $n2]);
    $eq('doğrula: zaten kayıtlı dahili', $hata(['tur' => 'dahili', 'numara_id' => (string) $n2, 'telefon' => '', 'dahili' => '13, 12']), ['dahili']);
    $eq('doğrula: gizli numara ziyaretçiye hedef olamaz', $hata(['tur' => 'dahili', 'numara_id' => (string) $gizli, 'dahili' => '5']), ['numara_id']);
    $eq('doğrula: yönetici gizli numarayı hedef seçebilir', $hata(['tur' => 'dahili', 'numara_id' => (string) $gizli, 'dahili' => '5'], true), []);
    $eq('doğrula: yönetici kurumu değiştirince eski hedef bırakılır', KT::dogrula(['tur' => 'duzeltme', 'kurum_id' => (string) $db->value('SELECT MIN(id) FROM kurumlar WHERE id <> ?', [$kid]), 'numara_id' => (string) $n1] + $temel, $db, true)[0]['numara_id'], null);
    $eq('doğrula: başka kurumun numarası', $hata(['tur' => 'duzeltme', 'kurum_id' => (string) $kid, 'numara_id' => (string) ((int) $db->value('SELECT MIN(id) FROM kurum_numaralari WHERE kurum_id <> ? AND gizli = 0', [$kid]))]), ['numara_id']);
    $eq('doğrula: düzeltmede en az bir alan', $hata(['tur' => 'duzeltme', 'numara_id' => (string) $n1, 'birim' => '', 'telefon' => '', 'dahili' => '']), ['telefon']);
    $eq('doğrula: yönetici onayında hedef numara zorunlu', array_keys(KT::dogrula(['tur' => 'duzeltme', 'numara_id' => ''] + $temel, $db, true, true)[1]), ['numara_id']);
    $eq('doğrula: yönetici kaydında hedef numara henüz zorunlu değil', $hata(['tur' => 'duzeltme', 'numara_id' => ''], true), []);

    // Hız sınırı (ip_hash başına saatte 5, günde 20)
    $ip = KT::ipHash('203.0.113.250');
    $eq('sınır: boşta serbest', KT::sinirIcinde($db, $ip), true);
    $ekle = static function (string $ip, string $zaman) use ($db, $kid): void {
        $db->insert(KT::TABLO, ['tur' => 'yeni_numara', 'kurum_id' => $kid, 'numara_id' => null, 'kurum_adi' => '', 'kurum_turu' => 'diger', 'il' => '', 'ilce' => '',
            'birim' => 'X', 'telefon' => '0212 999 11 11', 'dahili' => '', 'aciklama' => 'Hız sınırı deneme kaydı', 'kaynak' => '', 'eposta' => '', 'ip_hash' => $ip,
            'durum' => 'reddedildi', 'yonetici_notu' => '', 'islem_yapan' => '', 'islem_tarihi' => null, 'created_at' => $zaman]);
    };
    for ($i = 0; $i < 4; $i++) {
        $ekle($ip, date('Y-m-d H:i:s', time() - 60 * $i));
    }
    $eq('sınır: saatte 4 talep serbest', KT::sinirIcinde($db, $ip), true);
    $ekle($ip, Database::now());
    $eq('sınır: saatte 5. talepten sonra dolu', KT::sinirIcinde($db, $ip), false);
    $eq('sınır: başka IP etkilenmez', KT::sinirIcinde($db, KT::ipHash('203.0.113.251')), true);
    $ip2 = KT::ipHash('203.0.113.252');
    for ($i = 0; $i < 20; $i++) {
        $ekle($ip2, date('Y-m-d H:i:s', time() - 7200 - 600 * $i));
    }
    $eq('sınır: günde 20 talep dolu (saatlik boş olsa da)', KT::sinirIcinde($db, $ip2), false);
    $eq('sınır: dünkü talepler sayılmaz', KT::sinirIcinde($db, $ip2, time() + 86400), true);

    // Kayıt + yinelenen talep
    [$d] = KT::dogrula($temel, $db);
    $eq('yineleme: ilk talep yinelenmiyor', KT::yineleniyor($db, $d), false);
    $t1 = KT::kaydet($db, $d, KT::ipHash('203.0.113.1'));
    $eq('yineleme: aynı telefon + kurum bekleyen talep', KT::yineleniyor($db, $d), true);
    $eq('yineleme: farklı telefon yinelenmiyor', KT::yineleniyor($db, KT::dogrula(['telefon' => '0212 999 00 09'] + $temel, $db)[0]), false);
    $yk = KT::dogrula(['kurum_id' => '0', 'kurum_adi' => 'Yeni Test Kurumu', 'il' => 'Ankara', 'ilce' => 'Çankaya'] + $temel, $db)[0];
    $t2 = KT::kaydet($db, $yk, KT::ipHash('203.0.113.1'));
    $eq('yineleme: yeni kurum adı yazım farkıyla', KT::yineleniyor($db, ['kurum_adi' => 'YENİ TEST KURUMU'] + $yk), true);
    $eq('kayıt: durum ve IP özeti', [KT::bul($db, $t1)['durum'], strlen((string) KT::bul($db, $t1)['ip_hash'])], ['bekliyor', 64]);
    $eq('bekleyen sayısı en az 2', KT::bekleyenSayisi($db) >= 2, true);

    // Onay: yeni numara (mevcut kurum)
    $r = KT::onayla($db, $t1, [], 'testyonetici', 'uygun');
    $n = $db->fetch('SELECT * FROM kurum_numaralari WHERE id = ?', [$r['numara_id']]);
    $eq('onay yeni_numara: satır eklendi', [$n['kurum_id'], $n['birim'], $n['telefon'], $n['kaynak_turu'], $n['gizli'], $n['aciklama']],
        [$kid, 'Yoklama', '0212 999 00 02', 'ziyaretci', 0, $aciklama]);
    $t = KT::bul($db, $t1);
    $eq('onay yeni_numara: talep işlendi', [$t['durum'], $t['islem_yapan'], (int) $t['numara_id'], $t['yonetici_notu'], $t['islem_tarihi'] !== null],
        ['onaylandi', 'testyonetici', $r['numara_id'], 'uygun', true]);
    $eq('onay: ikinci kez onaylanamaz', $err(fn () => KT::onayla($db, $t1, [], 'x')), 'Bu talep zaten işlenmiş.');
    $eq('onay: işlenmiş talep reddedilemez', $err(fn () => KT::reddet($db, $t1, 'x', 'x')), 'Bu talep zaten işlenmiş.');

    // Onay: yeni numara + yeni kurum (yönetici tür seçer)
    $oncekiKurum = (int) $db->value('SELECT COUNT(*) FROM kurumlar');
    $r = KT::onayla($db, $t2, ['kurum_turu' => 'belediye', 'kurum_adi' => 'Yeni Test Kurumu Müdürlüğü'], 'testyonetici');
    $k = $db->fetch('SELECT * FROM kurumlar WHERE id = ?', [$r['kurum_id']]);
    $eq('onay yeni kurum: kurum oluştu', [(int) $db->value('SELECT COUNT(*) FROM kurumlar') - $oncekiKurum, $k['ad'], $k['tur'], $k['il'], $k['ilce'], $k['kaynak_turu'], (int) $k['is_active']],
        [1, 'Yeni Test Kurumu Müdürlüğü', 'belediye', 'Ankara', 'Çankaya', 'ziyaretci', 1]);
    $eq('onay yeni kurum: numara bağlı', (int) $db->value('SELECT COUNT(*) FROM kurum_numaralari WHERE kurum_id = ?', [$r['kurum_id']]), 1);
    $eq('onay yeni kurum: talebe kurum yazıldı', (int) KT::bul($db, $t2)['kurum_id'], $r['kurum_id']);

    // Onay: dahili (birleştirir, yineleme yok)
    [$dd] = KT::dogrula(['tur' => 'dahili', 'numara_id' => (string) $n2, 'telefon' => '', 'birim' => '', 'dahili' => '13, 14'] + $temel, $db);
    $t3 = KT::kaydet($db, $dd, '');
    KT::onayla($db, $t3, [], 'testyonetici');
    $n = $db->fetch('SELECT * FROM kurum_numaralari WHERE id = ?', [$n2]);
    $eq('onay dahili: birleşti', [$n['dahili'], $n['telefon'], $n['birim'], $n['kaynak_turu']], ['12, 13, 14', '0212 999 00 01', 'Sicil', 'resmi']);
    $eq('onay dahili: yalnız dahili eklenince resmî etiket korunur', $n['kaynak_turu'], 'resmi');
    // Düzeltmede yalnız dahili değişirse etiket korunur
    [$dy] = KT::dogrula(['tur' => 'duzeltme', 'numara_id' => (string) $n2, 'birim' => '', 'telefon' => '', 'dahili' => '77'] + $temel, $db);
    KT::onayla($db, KT::kaydet($db, $dy, ''), [], 'testyonetici');
    $eq('onay düzeltme: yalnız dahili → etiket korunur', array_values($db->fetch('SELECT dahili, kaynak_turu FROM kurum_numaralari WHERE id = ?', [$n2])), ['77', 'resmi']);
    // Yönetici düzenlemesi gizli hedefe izin verir (guncelle yönetici kipinde)
    $tg = KT::kaydet($db, KT::dogrula(['tur' => 'dahili', 'numara_id' => (string) $n1, 'telefon' => '', 'dahili' => '61'] + $temel, $db)[0], '');
    $eq('düzenle: yönetici gizli hedef seçebilir', KT::guncelle($db, $tg, ['numara_id' => (string) $gizli]), []);
    $eq('düzenle: hedef gizli numara oldu', (int) KT::bul($db, $tg)['numara_id'], $gizli);
    KT::reddet($db, $tg, 'deneme', 'testyonetici');

    // Onay: düzeltme (yalnız dolu alanlar; yönetici düzenlemesiyle)
    [$dz] = KT::dogrula(['tur' => 'duzeltme', 'numara_id' => (string) $n1, 'birim' => '', 'telefon' => '0212 999 00 10', 'dahili' => ''] + $temel, $db);
    $t4 = KT::kaydet($db, $dz, '');
    $eq('düzenle: geçersiz telefonla kaydedilmez', array_keys(KT::guncelle($db, $t4, ['telefon' => '12'])), ['telefon']);
    $eq('düzenle: geçerli düzenleme', KT::guncelle($db, $t4, ['birim' => 'Santral (genel)']), []);
    KT::onayla($db, $t4, [], 'testyonetici');
    $n = $db->fetch('SELECT * FROM kurum_numaralari WHERE id = ?', [$n1]);
    $eq('onay düzeltme: güncellendi', [$n['birim'], $n['telefon'], $n['dahili'], $n['kaynak_turu']], ['Santral (genel)', '0212 999 00 10', '', 'ziyaretci']);
    $eq('onay düzeltme: hedefsiz talep onaylanamaz', $err(function () use ($db, $temel): void {
        $id = KT::kaydet($db, KT::dogrula(['tur' => 'duzeltme', 'numara_id' => '', 'telefon' => '0212 999 00 11'] + $temel, $db)[0], '');
        KT::onayla($db, $id, [], 'x');
    }), 'Onay için hedef numarayı seçin.');

    // Ret + eski retleri temizleme
    $t5 = KT::kaydet($db, KT::dogrula(['telefon' => '0212 999 00 12'] + $temel, $db)[0], '');
    KT::reddet($db, $t5, 'Kaynak doğrulanamadı', 'testyonetici');
    $t = KT::bul($db, $t5);
    $eq('ret: durum ve not', [$t['durum'], $t['yonetici_notu'], $t['islem_yapan']], ['reddedildi', 'Kaynak doğrulanamadı', 'testyonetici']);
    $eq('ret: rehbere numara eklenmez', (int) $db->value("SELECT COUNT(*) FROM kurum_numaralari WHERE telefon = '0212 999 00 12'"), 0);
    $db->update(KT::TABLO, ['islem_tarihi' => date('Y-m-d H:i:s', time() - 91 * 86400)], 'id = :id', ['id' => $t5]);
    $silinen = KT::eskiReddedilenleriSil($db, 90);
    $eq('temizle: 90 günden eski ret silinir, yenisi kalır', [$silinen >= 1, KT::bul($db, $t5), KT::bul($db, $t1) !== null], [true, null, true]);
} finally {
    $db->pdo()->rollBack();
    Cache::forget('kurum_rehberi');
}

// ---------------------------------------------------------------- uçtan uca: index.php ayrı süreçte
$root = dirname(__DIR__, 2);
$script = sys_get_temp_dir() . '/kurum-talep-istek-' . getmypid() . '.php';
$sid = 'kttest' . getmypid() . 'x' . bin2hex(random_bytes(6));
file_put_contents($script, '<?php
$o = json_decode((string) file_get_contents($argv[1]), true);
$_SERVER["REQUEST_METHOD"] = $o["m"]; $_SERVER["REQUEST_URI"] = $o["u"]; $_SERVER["SCRIPT_NAME"] = "/index.php";
$_SERVER["HTTP_HOST"] = "localhost"; $_SERVER["REMOTE_ADDR"] = $o["ip"];
parse_str((string) parse_url($o["u"], PHP_URL_QUERY), $_GET);
$_POST = $o["p"];
if ($o["csrf"]) {
    session_save_path(sys_get_temp_dir()); session_name("MA_OTURUM"); session_id($o["sid"]); session_start();
    $_SESSION["_csrf"] = "deneme-belirteci"; $_POST["_csrf"] = "deneme-belirteci"; $_COOKIE["MA_OTURUM"] = session_id();
}
register_shutdown_function(static function (): void { echo "\n@@KOD:" . http_response_code(); });
require ' . var_export($root . '/index.php', true) . ';
');
$istek = static function (string $m, string $u, array $p = [], bool $csrf = false, string $ip = '198.51.100.77') use ($script, $root, $sid): array {
    $j = $script . '.json';
    file_put_contents($j, json_encode(['m' => $m, 'u' => $u, 'p' => $p, 'csrf' => $csrf, 'ip' => $ip, 'sid' => $sid]));
    $cmd = escapeshellarg(PHP_BINARY) . (($ini = php_ini_loaded_file()) ? ' -c ' . escapeshellarg($ini) : '') . ' ' . escapeshellarg($script) . ' ' . escapeshellarg($j) . ' 2>&1';
    $out = (string) shell_exec($cmd);
    @unlink($j);
    $kod = preg_match('/@@KOD:(\d+)\s*$/', $out, $m2) ? (int) $m2[1] : 0;
    return [$kod, $out];
};
$isaret = 'uctan-uca-test-' . getmypid();
$gecerli = ['tur' => 'yeni_numara', 'kurum_id' => (string) $db->value('SELECT MIN(k.id) FROM kurumlar k JOIN kurum_numaralari n ON n.kurum_id = k.id WHERE k.is_active = 1 AND n.gizli = 0'),
    'numara_id' => '', 'kurum_adi' => '', 'il' => '', 'ilce' => '', 'birim' => 'Test birimi', 'telefon' => '0212 999 77 66', 'dahili' => '',
    'aciklama' => 'Uçtan uca deneme talebi ' . $isaret, 'kaynak' => '', 'eposta' => '', '_t' => KT::formToken(time() - 30, $sid), 'web_adresi' => ''];
try {
    [$kod, $out] = $istek('GET', '/kurum-numaralari?q=vergi'); // satır "Düzeltme öner" bağlantıları ayrıntı görünümünde (dizinde numara satırı yok)
    $eq('uç: satır bağlantıları nofollow', [preg_match('/<a class="kt-oner" rel="nofollow"/', $out), preg_match('/<a class="kt-oner" href=/', $out)], [1, 0]);
    [$kod, $rob] = $istek('GET', '/robots.txt');
    $eq('uç: robots.txt talep formunu dışlar', str_contains($rob, "Disallow: /kurum-numaralari?talep=
"), true);
    $eq('uç: düz sayfada talep formu ve CSRF alanı yok', [$kod, str_contains($out, 'id="numara-talebi"'), str_contains($out, 'name="_csrf"'), str_contains($out, 'data-kurum-talep')], [200, true, false, false]);
    $nid = (int) $db->value('SELECT MIN(n.id) FROM kurum_numaralari n JOIN kurumlar k ON k.id = n.kurum_id WHERE n.gizli = 0 AND k.is_active = 1');
    [$kod, $out] = $istek('GET', '/kurum-numaralari?talep=dahili&numara=' . $nid);
    $eq('uç: numara bağlantısı formu önceden doldurur', [$kod, str_contains($out, 'data-kurum-talep'), str_contains($out, 'name="_csrf"'),
        (bool) preg_match('/<input type="radio" name="tur" value="dahili" checked>/', $out), (bool) preg_match('/<option value="' . $nid . '" selected>/', $out), str_contains($out, 'noindex')],
        [200, true, true, true, true, true]);
    $eq('uç: talep betiği yüklenir, satır içi betik yok', [str_contains($out, 'js/kurum-talep.js'), (bool) preg_match('/<script(?![^>]*(src=|type="application\/(ld\+)?json"))[^>]*>/i', $out)], [true, false]);

    [$kod, $out] = $istek('POST', '/kurum-numaralari/talep', $gecerli);
    $eq('uç: CSRF belirteçsiz POST reddedilir', [$kod, str_contains($out, 'Güvenlik doğrulaması başarısız')], [419, true]);

    $xss = '<script>alert(1)</script>"><img src=x onerror=alert(2)>';
    [$kod, $out] = $istek('POST', '/kurum-numaralari/talep', ['birim' => $xss, 'kaynak' => $xss, 'aciklama' => 'kısa', 'telefon' => 'x'] + $gecerli, true);
    $eq('uç: hatalı gönderim 422, alan hataları, değerler korunur', [$kod, str_contains($out, 'id="kt-e-aciklama"'), str_contains($out, 'id="kt-e-telefon"'),
        str_contains($out, 'aria-invalid="true"'), str_contains($out, 'Talep gönderilemedi')], [422, true, true, true, true]);
    $eq('uç: XSS girdisi kaçışlanır', [str_contains($out, '<script>alert(1)'), str_contains($out, '<img src=x'), str_contains($out, '&lt;script&gt;alert(1)&lt;/script&gt;&quot;&gt;&lt;img')],
        [false, false, true]);

    // JS kapalı: dahilide "kurum listede yok" + eski hedef numara → yeni numaraya döner, kurum "listede yok" kalır, bilgi basılır
    [$kod, $out] = $istek('POST', '/kurum-numaralari/talep', ['tur' => 'dahili', 'kurum_id' => '0', 'numara_id' => (string) $nid, 'aciklama' => 'kısa'] + $gecerli, true);
    $eq('uç: "kurum listede yok" yeniden basımda başka kuruma kaymaz', [$kod, (bool) preg_match('/<input type="radio" name="tur" value="yeni_numara" checked>/', $out),
        (bool) preg_match('/<option value="0" data-kt-yeni selected>/', $out), (bool) preg_match('/<option value="' . $nid . '" selected>/', $out),
        str_contains($out, 'olarak değiştirildi'), str_contains($out, 'id="kt-e-kurum_adi"')], [422, true, true, false, true, true]);
    [$kod, $out] = $istek('POST', '/kurum-numaralari/talep', ['tur' => 'duzeltme', 'numara_id' => '0', 'aciklama' => 'kısa'] + $gecerli, true);
    $eq('uç: "numara listede yok" seçimi korunur, kurum kalır', [$kod, (bool) preg_match('/<option value="0" data-kt-numara-yok selected>/', $out),
        (bool) preg_match('/<option value="' . $gecerli['kurum_id'] . '" selected>/', $out), str_contains($out, 'olarak değiştirildi')], [422, true, true, true]);

    [$kod, $out] = $istek('POST', '/kurum-numaralari/talep', ['_t' => KT::formToken(time(), $sid)] + $gecerli, true);
    $eq('uç: çok hızlı gönderim reddedilir', [$kod, str_contains($out, 'Form çok hızlı'), (int) $db->value('SELECT COUNT(*) FROM ' . KT::TABLO . ' WHERE aciklama = ?', [$gecerli['aciklama']])], [422, true, 0]);

    [$kod] = $istek('POST', '/kurum-numaralari/talep', ['web_adresi' => 'http://spam.example'] + $gecerli, true);
    $eq('uç: tuzak alan başarılı gibi yanıtlanır, kaydedilmez', [$kod, (int) $db->value('SELECT COUNT(*) FROM ' . KT::TABLO . ' WHERE aciklama = ?', [$gecerli['aciklama']])], [302, 0]);

    [$kod] = $istek('POST', '/kurum-numaralari/talep', $gecerli, true);
    $row = $db->fetch('SELECT * FROM ' . KT::TABLO . ' WHERE aciklama = ?', [$gecerli['aciklama']]);
    $eq('uç: geçerli talep kaydedilir (PRG 302)', [$kod, $row['durum'] ?? null, $row['telefon'] ?? null, isset($row['ip_hash']) && !str_contains((string) $row['ip_hash'], '198.51')],
        [302, 'bekliyor', '0212 999 77 66', true]);
    [$kod, $out] = $istek('POST', '/kurum-numaralari/talep', $gecerli, true);
    $eq('uç: aynı belirteçle yeniden gönderim reddedilir', [$kod, str_contains($out, 'Bu form zaten gönderildi')], [422, true]);
    [$kod, $out] = $istek('POST', '/kurum-numaralari/talep', ['_t' => KT::formToken(time() - 40, $sid)] + $gecerli, true);
    $eq('uç: yinelenen talep reddedilir', [$kod, str_contains($out, 'incelemede bekleyen bir talep zaten var'),
        (int) $db->value('SELECT COUNT(*) FROM ' . KT::TABLO . ' WHERE aciklama = ?', [$gecerli['aciklama']])], [422, true, 1]);
} finally {
    $db->delete(KT::TABLO, 'aciklama = ?', ['Uçtan uca deneme talebi ' . $isaret]);
    @unlink($script);
    @unlink(sys_get_temp_dir() . '/sess_' . $sid);
}
