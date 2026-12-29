<?php
declare(strict_types=1);

/**
 * Sohbet asistanı (App\Core\Asistan, AsistanController): içerik doğrulama ve tohum (eksik anahtar eklenir, var olan ezilmez),
 * istemci verisi (yer tutucu, bağlantı, ölü seçenek, WhatsApp kapalı), serbest metin eşleştirme (tam ifade, kök, yazım hatası,
 * eş anlamlı, özgüllük, bağlam), site araması yedeği, anlaşılamayan sorunun maskelenmesi ve sayımı, tutar yakalama ve uçlar
 * (JSON, ETag/304, oturumsuz, 204 olay, 429 hız sınırı, kapalıyken 404).
 * Kendi küçük içeriğiyle çalışır (gerçek içerik dosyasından bağımsız); sonunda tabloları içerik dosyasından yeniden doldurur.
 * dev/test-araclar.php yükler ($eq).
 */

use App\Controllers\AsistanController;
use App\Core\Asistan\Eslestirici;
use App\Core\Asistan\Kayit;
use App\Core\Asistan\Tohum;
use App\Core\Asistan\Veri;
use App\Core\Cache;
use App\Core\Config;
use App\Core\Database;
use App\Core\RateLimit;
use App\Core\RateWidgets;
use App\Core\Settings;

if (!Config::isTest()) {
    return;
}
$db = Database::instance();
$asBosalt = static function () use ($db): void {
    foreach (['asistan_dugum', 'asistan_secenek', 'asistan_niyet', 'asistan_bulunamayan', 'asistan_olay'] as $t) {
        $db->query('DELETE FROM ' . $t);
    }
    Veri::gecersiz();
};
$asFix = [
    'surum' => 1,
    'dugumler' => [
        'baslangic' => ['mesaj' => ['Size nasıl yardımcı olabilirim?', 'Hangi konuda yardım istersiniz?'], 'secenekler' => [
            ['etiket' => 'Kıdem tazminatı', 'tur' => 'dugum', 'hedef' => 'kidem'],
            ['etiket' => 'SGK primleri', 'tur' => 'dugum', 'hedef' => 'sgk'],
            ['etiket' => 'Kapalı konu', 'tur' => 'dugum', 'hedef' => 'kapali'],
            ['etiket' => 'Olmayan düğüm', 'tur' => 'dugum', 'hedef' => 'yok-boyle'],
            ['etiket' => 'Sorunum çözüldü', 'tur' => 'cozuldu', 'hedef' => 'yok sayılır'],
        ]],
        'kidem' => ['mesaj' => 'Kıdem tazminatı için en az bir yıl çalışmış olmak gerekir. Gecikme zammı oranı: %{{gecikme:oran}} {{tablo:asgari-ucret}}<b>kalın</b> brüt < 5', 'secenekler' => [
            ['etiket' => 'Kıdem tavanı', 'tur' => 'dugum', 'hedef' => 'kidem-tavan'],
            ['etiket' => 'Kıdem tazminatı hesapla', 'tur' => 'baglanti', 'hedef' => '/araclar/kidem-tazminati-hesaplama#sss-1'],
            ['etiket' => 'WhatsApp’tan yazın', 'tur' => 'whatsapp', 'hedef' => 'Kıdem sorusu'],
        ]],
        'kidem-tavan' => ['mesaj' => ['Kıdem tazminatı tavanı dönemlik açıklanır.'], 'secenekler' => [
            ['etiket' => 'Sorunum çözüldü', 'tur' => 'cozuldu', 'hedef' => ''],
        ]],
        'sgk' => ['mesaj' => ['SGK prim oranları sayfasına bakabilirsiniz.'], 'secenekler' => [
            ['etiket' => 'SGK tavanı', 'tur' => 'dugum', 'hedef' => 'sgk-tavan'],
        ]],
        'sgk-tavan' => ['mesaj' => ['SGK prime esas kazanç üst sınırı asgari ücretin 9 katıdır.'], 'secenekler' => []],
        'maas' => ['mesaj' => ['Net ve brüt maaşı maaş hesaplama aracı gösterir.'], 'secenekler' => [
            ['etiket' => 'Maaş hesapla', 'tur' => 'baglanti', 'hedef' => '/araclar/maas-hesaplama'],
        ]],
        'kapali' => ['mesaj' => ['Görünmemeli'], 'aktif' => false, 'secenekler' => []],
        'anlasilamadi' => ['mesaj' => ['Bunu anlayamadım.'], 'secenekler' => [
            ['etiket' => 'WhatsApp’tan yazın', 'tur' => 'whatsapp', 'hedef' => ''],
            ['etiket' => 'Baştan başla', 'tur' => 'dugum', 'hedef' => 'baslangic'],
        ]],
        // geçersizler: atlanmalı
        'Büyük Harf' => ['mesaj' => ['x']],
        'mesajsiz' => ['mesaj' => [], 'secenekler' => []],
        'hatali-secenek' => ['mesaj' => ['m'], 'secenekler' => [
            ['etiket' => 'Dış site', 'tur' => 'baglanti', 'hedef' => 'https://ornek.com'],
            ['etiket' => 'Şemasız dış', 'tur' => 'baglanti', 'hedef' => '//ornek.com/x'],
            ['etiket' => 'Bilinmeyen tür', 'tur' => 'telefon', 'hedef' => ''],
            ['etiket' => '', 'tur' => 'cozuldu', 'hedef' => ''],
            ['etiket' => 'Geçerli', 'tur' => 'baglanti', 'hedef' => '/iletisim'],
        ]],
    ],
    'niyetler' => [
        ['anahtar' => 'kidem', 'ifadeler' => ['kıdem', 'kıdem tazminatı', 'işten çıkınca tazminat'], 'dugum' => 'kidem'],
        ['anahtar' => 'kidem-tavan', 'ifadeler' => ['kıdem tavanı', 'kıdem tazminatı tavanı', 'tavan'], 'dugum' => 'kidem-tavan'],
        ['anahtar' => 'sgk-tavan', 'ifadeler' => "sgk tavanı\nprime esas kazanç üst sınırı\ntavan", 'dugum' => 'sgk-tavan'],
        ['anahtar' => 'maas', 'ifadeler' => ['maaş', 'net maaş'], 'dugum' => 'maas'],
        ['anahtar' => 'kapali-niyet', 'ifadeler' => ['gizli konu'], 'dugum' => 'kapali'],
        ['anahtar' => 'kidem', 'ifadeler' => ['yinelenen'], 'dugum' => 'kidem'],
        ['anahtar' => 'bos', 'ifadeler' => [], 'dugum' => 'kidem'],
        ['anahtar' => 'Gecersiz', 'ifadeler' => ['x'], 'dugum' => 'kidem'],
    ],
];

try {
    // ---------------------------------------------------------------- içerik doğrulama
    $v = Tohum::duzenle($asFix);
    $eq('asistan: geçerli düğümler', array_keys($v['dugumler']), ['baslangic', 'kidem', 'kidem-tavan', 'sgk', 'sgk-tavan', 'maas', 'kapali', 'anlasilamadi', 'hatali-secenek']);
    $eq('asistan: geçersiz seçenekler atlanır (dış bağlantı, //, bilinmeyen tür, boş etiket)', array_column($v['dugumler']['hatali-secenek']['secenekler'], 'etiket'), ['Geçerli']);
    $eq('asistan: çözüldü seçeneğinin hedefi boşalır', $v['dugumler']['baslangic']['secenekler'][4]['hedef'], '');
    $eq('asistan: tek metin mesaj diziye döner', $v['dugumler']['kidem-tavan']['mesajlar'], ['Kıdem tazminatı tavanı dönemlik açıklanır.']);
    $eq('asistan: geçerli niyetler; satır satır ifadeler', [array_keys($v['niyetler']), $v['niyetler']['sgk-tavan']['ifadeler']],
        [['kidem', 'kidem-tavan', 'sgk-tavan', 'maas', 'kapali-niyet'], ['sgk tavanı', 'prime esas kazanç üst sınırı', 'tavan']]);
    $eq('asistan: atlanan sayısı', count($v['atlanan']), 2 + 4 + 3);
    $eq('asistan: site içi yol denetimi', array_map([Tohum::class, 'siteIciYol'], ['/a/b#c', '//x', 'http://x', '/a b', '/\\x', '/ok?x=1']),
        [true, false, false, false, false, true]);
    $eq('asistan: içerik dosyası yoksa tohum hiçbir şey yapmaz', Tohum::uygula($db, null, '/yok/boyle.php'), ['dugum' => 0, 'secenek' => 0, 'niyet' => 0, 'atlanan' => [], 'dosya' => false]);
    $asBozuk = sys_get_temp_dir() . '/asistan-bozuk-' . getmypid() . '.php';
    file_put_contents($asBozuk, '<?php return "dizi değil";');
    $eq('asistan: dizi döndürmeyen içerik dosyası okunmaz', Tohum::oku($asBozuk), null);
    file_put_contents($asBozuk, '<?php throw new RuntimeException("bozuk");');
    $eq('asistan: hata atan içerik dosyası okunmaz', Tohum::oku($asBozuk), null);
    @unlink($asBozuk);
    $sat = Tohum::satirlar($asFix, '2026-01-01 00:00:00');
    $eq('asistan: kurulum satırları (düğüm, seçenek, niyet)', [count($sat['dugum']), count($sat['secenek']), count($sat['niyet']), $sat['secenek'][0]],
        [9, 14, 5, [1, 1, 'Kıdem tazminatı', 'dugum', 'kidem', 10]]);

    // ---------------------------------------------------------------- tohum: ekler, ezmez
    $asBosalt();
    $t = Tohum::uygula($db, $asFix);
    $eq('asistan: tohum ekler', [$t['dugum'], $t['secenek'], $t['niyet']], [9, 14, 5]);
    $db->query('UPDATE asistan_dugum SET mesajlar = ? WHERE anahtar = ?', ['["Panelde değişti"]', 'sgk']);
    $t = Tohum::uygula($db, $asFix);
    $eq('asistan: ikinci tohum hiçbir şey eklemez, panel değişikliği korunur', [$t['dugum'], $t['niyet'],
        $db->value('SELECT mesajlar FROM asistan_dugum WHERE anahtar = ?', ['sgk'])], [0, 0, '["Panelde değişti"]']);
    $db->query('UPDATE asistan_dugum SET mesajlar = ? WHERE anahtar = ?', ['["SGK prim oranları sayfasına bakabilirsiniz."]', 'sgk']);
    Veri::gecersiz();

    // ---------------------------------------------------------------- istemci verisi
    // Başlangıç verisinde numara boş olabilir; düğme testleri için kurgusal numara yazılır, sonunda eski değere dönülür
    $asNumara = Settings::get('whatsapp_numara');
    if ($asNumara === '') {
        Settings::set('whatsapp_numara', '905990000001');
    }
    $vd = Veri::veri();
    $eq('asistan: veri alanları', array_keys($vd), ['surum', 'baslik', 'not', 'whatsapp', 'dugumler']);
    $eq('asistan: başlık ve not', [$vd['baslik'], $vd['not']], ['Site Adı Yardım', Veri::NOT]);
    $eq('asistan: WhatsApp açık, taban adres hazır mesajsız', [$vd['whatsapp']['etkin'], (bool) preg_match('#^https://wa\.me/\d{8,15}$#', $vd['whatsapp']['taban_url']),
        $vd['whatsapp']['mesaj_onek'] !== ''], [true, true, true]);
    $eq('asistan: yalnız etkin düğümler (kapalı düğüm yok)', array_keys($vd['dugumler']), ['baslangic', 'kidem', 'kidem-tavan', 'sgk', 'sgk-tavan', 'maas', 'anlasilamadi', 'hatali-secenek']);
    $eq('asistan: kapalı ve olmayan düğüme giden seçenek düşer', array_column($vd['dugumler']['baslangic']['secenekler'], 'etiket'), ['Kıdem tazminatı', 'SGK primleri', 'Sorunum çözüldü']);
    $eq('asistan: bağlantı path() ile, çapa korunur', $vd['dugumler']['kidem']['secenekler'][1], ['etiket' => 'Kıdem tazminatı hesapla', 'tur' => 'baglanti',
        'hedef' => path('/araclar/kidem-tazminati-hesaplama#sss-1')]);
    $eq('asistan: WhatsApp seçeneği ek mesajıyla', $vd['dugumler']['kidem']['secenekler'][2], ['etiket' => 'WhatsApp’tan yazın', 'tur' => 'whatsapp', 'hedef' => 'Kıdem sorusu']);
    $gz = RateWidgets::metin('gecikme', 'oran');
    $km = $vd['dugumler']['kidem']['mesajlar'][0];
    $eq('asistan: yer tutucu çözülür, tablo ve HTML etiketi atılır, düz "<" korunur', [str_contains($km, '{{'), str_contains($km, '<b>'), str_contains($km, 'kalın brüt < 5'),
        $gz === null || str_contains($km, '%' . $gz . ' ')], [false, false, true, true]);
    $eq('asistan: sürüm imzası kararlı', Veri::veri()['surum'], $vd['surum']);
    $eq('asistan: alt dal (bağlamın 3 adıma kadar düğüm seçenekleri)', [array_keys(Veri::altDal('kidem')), Veri::altDal('baslangic'), Veri::altDal('yok')],
        [['kidem', 'kidem-tavan'], [], []]);

    Settings::set('whatsapp_aktif', '0');
    $vw = Veri::veri();
    $eq('asistan: WhatsApp kapalı → etkin=false, not değişir, seçenekler veride kalır (istemci gizler)', [$vw['whatsapp']['etkin'], $vw['whatsapp']['taban_url'], $vw['not'],
        count($vw['dugumler']['kidem']['secenekler'])], [false, '', Veri::NOT_WHATSAPPSIZ, 3]);
    Settings::set('whatsapp_aktif', '1');
    Settings::set('asistan_baslik', 'Yardım Masası');
    $eq('asistan: başlık ayardan', Veri::veri()['baslik'], 'Yardım Masası');
    Settings::set('asistan_baslik', 'Site Adı Yardım');

    // ---------------------------------------------------------------- eşleştirme
    $nb = static fn (string $q, string $d = ''): ?string => Eslestirici::niyetBul($q, $d)['niyet'] ?? null;
    $eq('asistan: tam ifade', $nb('kıdem tazminatı'), 'kidem');
    $eq('asistan: büyük harf / Türkçe katlama', $nb('KIDEM TAZMİNATI'), 'kidem');
    $eq('asistan: ekli sözcük (kök/önek)', $nb('kıdemimi nasıl öğrenirim'), 'kidem');
    $eq('asistan: yazım hatası', $nb('kıdam tazminatı'), 'kidem');
    $eq('asistan: özgül ifade genel olanı geçer', $nb('kıdem tazminatı tavanı ne kadar'), 'kidem-tavan');
    $eq('asistan: eş anlamlı (ücret → maaş)', $nb('ücretim ne kadar'), 'maas');
    $eq('asistan: bağlam alt dalı eşitliği bozar', [$nb('tavan', 'kidem'), $nb('tavan', 'sgk'), $nb('tavan', 'sgk-tavan')], ['kidem-tavan', 'sgk-tavan', 'sgk-tavan']);
    $eq('asistan: kapalı düğümün niyeti eşleşmez', $nb('gizli konu'), null);
    $eq('asistan: alakasız soru', $nb('hava bugün nasıl'), null);
    $eq('asistan: kısa sözcükte yazım hatası kabul edilmez (maaş ≠ maaz)', [$nb('maaz'), $nb('maaşım')], [null, 'maas']);
    $k = Eslestirici::niyetBul('kıdem tazminatı');
    $eq('asistan: tam ifade kalitesi 1', $k['kalite'], 1.0);

    $r = Eslestirici::sor('Kıdem tazminatımı nasıl hesaplarım?', '', false);
    $eq('asistan: sor() niyet yanıtı', [$r['kaynak'], $r['dugum'], $r['niyet'], $r['secenekler'] === $vd['dugumler']['kidem']['secenekler'], in_array($r['mesaj'], $vd['dugumler']['kidem']['mesajlar'], true)],
        ['niyet', 'kidem', 'kidem', true, true]);
    $eq('asistan: aynı soruya aynı söyleyiş', Eslestirici::sor('Kıdem tazminatımı nasıl hesaplarım?', '', false)['mesaj'], $r['mesaj']);

    // Site araması yedeği: niyeti olmayan ama sitede karşılığı olan konu
    $r = Eslestirici::sor('amortisman oranları', '', false);
    $bag = array_values(array_filter($r['secenekler'], static fn ($s) => $s['tur'] === 'baglanti'));
    $eq('asistan: niyet yoksa site araması (1–3 bağlantı + yeniden sor, WhatsApp, çözüldü)', [$r['kaynak'], count($bag) >= 1 && count($bag) <= 3,
        array_column(array_slice($r['secenekler'], -3), 'tur'), str_starts_with($bag[0]['hedef'] ?? '', path('/'))], ['arama', true, ['dugum', 'whatsapp', 'cozuldu'], true]);
    $re = Eslestirici::sor('zxqv ali@ornek.com', '', false);
    $eq('asistan: e-posta biçimli soru aranmaz, listeye yönlendirilir', [$re['kaynak'], $re['secenekler'][0]['hedef'], str_contains(json_encode($re), 'ornek')],
        ['arama', path('/araclar'), false]);
    $r = Eslestirici::sor('12345678950', '', false);
    $eq('asistan: kimlik numarası aranmaz/yansıtılmaz, doğrulama aracına yönlendirilir', [$r['kaynak'], $r['secenekler'][0]['hedef'], str_contains(json_encode($r), '12345678950')],
        ['arama', path('/araclar/tckn-dogrulama'), false]);

    // Anlaşılamayan soru: maskeli sayım
    $db->query('DELETE FROM asistan_bulunamayan');
    $db->query('DELETE FROM asistan_olay');
    $r = Eslestirici::sor('zxqv 98765 plorkt', 'kidem');
    $eq('asistan: hiçbir şey yoksa anlaşılamadı düğümü', [$r['kaynak'], $r['dugum'], $r['mesaj'], array_column($r['secenekler'], 'tur')],
        ['yok', 'anlasilamadi', 'Bunu anlayamadım.', ['whatsapp', 'dugum']]);
    Eslestirici::sor('ZXQV plorkt 99', '');
    $eq('asistan: maskeli metin sayılır (rakam ve e-posta yok, aynı metin tek satır)', $db->fetchAll('SELECT metin, sayi FROM asistan_bulunamayan'),
        [['metin' => 'zxqv plorkt', 'sayi' => 2]]);
    $eq('asistan: bulunamadı olayı sayılır', (int) $db->value("SELECT sayi FROM asistan_olay WHERE dugum_anahtar = 'anlasilamadi' AND olay = 'bulunamadi'"), 2);
    Eslestirici::sor('qwzx plk', '', false);
    $eq('asistan: kaydet=false sayılmaz', (int) $db->value('SELECT COUNT(*) FROM asistan_bulunamayan'), 1);

    $eq('asistan: maskeleme', array_map([Kayit::class, 'maske'], ['iban TR33 0006 1005 1978 6457 8413 26', 'tel: 0532 123 45 67 arar mısınız', 'ali at gmail dot com',
        'x@y.com', '12345', str_repeat('a', 200), 'KDV %20 (iade) - 1.000 TL']),
        ['iban tr', 'tel: arar mısınız', null, null, null, str_repeat('a', 120), 'kdv (iade) tl']);
    // Kişisel bilgi içerebilecek soru hiç yazılmaz: özel ad olabilecek büyük harfli bilinmeyen sözcük (ilk sözcük hariç), sık ad/soyad
    // ya da hitap, sağlık/aile terimi, harfleri ayrık yazım. Kısaltma, ilk sözcüğün büyük harfi ve bilinen büyük harfli sözcük engel değil.
    $eq('asistan: kişisel olabilecek soru saklanmaz', array_map(static fn ($q) => Kayit::maske($q) === null, ['mehmet öztürk', 'ayşe kaya hanım',
        'kızım zeynep hasta', 'ahmet yilmaz gmail', 'a h m e t @ g m a i l', 'tazminat Karagözoğulları için', 'eşimin raporu', 'hastane faturası',
        'Kıdem tazminatı nasıl', 'bedelli askerlik ücreti', 'Bedelli askerlik', 'SGK ve KDV sorusu', 'maaş Kıdem farkı', 'düşük gelirli kârım']),
        [true, true, true, true, true, true, true, true, false, false, false, false, false, false]);
    $db->query('DELETE FROM asistan_bulunamayan');
    $eq('asistan: kişisel olabilecek soru sayılmaz', [Kayit::bulunamayan('mehmet bey zxqv'), Kayit::bulunamayan('zxqv plorkt'),
        (int) $db->value('SELECT COUNT(*) FROM asistan_bulunamayan')], [false, true, 1]);
    // Saklama: son görülmesi 1 yıldan eski satır bakımda silinir
    $db->insert('asistan_bulunamayan', ['metin' => 'eski soru', 'sayi' => 4, 'ilk_gorulme' => date('Y-m-d', strtotime('-500 days')),
        'son_gorulme' => date('Y-m-d', strtotime('-' . (Kayit::SAKLAMA_GUN + 1) . ' days'))]);
    $db->insert('asistan_bulunamayan', ['metin' => 'sınırdaki soru', 'sayi' => 1, 'ilk_gorulme' => date('Y-m-d', strtotime('-400 days')),
        'son_gorulme' => date('Y-m-d', strtotime('-' . (Kayit::SAKLAMA_GUN - 1) . ' days'))]);
    $eq('asistan: 1 yıldan eski anlaşılamayan soru silinir', [Kayit::temizle($db), array_column($db->fetchAll('SELECT metin FROM asistan_bulunamayan ORDER BY metin'), 'metin'),
        str_contains((string) file_get_contents(APP_PATH . '/cli/bakim.php'), 'Asistan\\Kayit::temizle(')], [1, ['sınırdaki soru', 'zxqv plorkt'], true]);

    // Tutar yakalama
    $eq('asistan: tutar yakalama', array_map([Eslestirici::class, 'sayi'], ['50 bin brüt', '50.000 TL', '50k', '1,5 milyon', '33.030,00 brüt maaş', '50000',
        '2026 asgari ücret', '%20 kdv', '5 yıl çalıştım', 'kdv 1.000.000', '2,5 milyar', '75 bin net 2026', 'yok']),
        [50000, 50000, 50000, 1500000, 33030, 50000, null, null, null, 1000000, 2500000000, 75000, null]);
    $eq('asistan: sor() tutarı döndürür', Eslestirici::sor('50 bin brüt maaş', '', false)['sayi'] ?? null, 50000);
    $eq('asistan: kimlik numarası tutar sayılmaz', array_key_exists('sayi', Eslestirici::sor('12345678950 maaş', '', false)), false);

    // Olay sayacı
    $eq('asistan: olay sayacı', [Kayit::olay('kidem', 'cozuldu'), Kayit::olay('kidem', 'cozuldu'), Kayit::olay('kidem', 'uydurma'), Kayit::olay('KÖTÜ anahtar', 'acildi'),
        (int) $db->value("SELECT sayi FROM asistan_olay WHERE dugum_anahtar = 'kidem' AND olay = 'cozuldu'")], [true, true, false, false, 2]);

    // Niyet dizini önbelleği içerik değişince geçersizleşir (yeni istek, açık temizlik çağrısı yok)
    $eq('asistan: yeni niyet öncesi', $nb('emeklilik ikramiyesi'), null);
    $db->insert('asistan_niyet', ['anahtar' => 'ikramiye', 'ifadeler' => "emeklilik ikramiyesi", 'dugum_anahtar' => 'maas', 'oncelik' => 0, 'aktif' => 1,
        'updated_at' => Database::now()]);
    Veri::yeniIstek();
    $eq('asistan: yeni niyet önbellek temizlenmeden bulunur', $nb('emeklilik ikramiyesi'), 'ikramiye');
    $eq('asistan: niyet dizini dosya önbelleğinde', is_array(Cache::get('asistan_niyet_dizini')), true);

    // ---------------------------------------------------------------- uçlar (ayrı süreç; başlıklar namespace içi header() sarmalıyla okunur)
    $asKok = dirname(__DIR__, 2);
    $asBetik = sys_get_temp_dir() . '/asistan-istek-' . getmypid() . '.php';
    $asSar = 'function header(string $h, bool $r = true, int $c = 0): void { $GLOBALS["__as_h"][] = $h; \header($h, $r, $c); }';
    file_put_contents($asBetik, '<?php
namespace App\Core { ' . $asSar . ' }
namespace App\Controllers { ' . $asSar . ' }
namespace {
$o = json_decode((string) file_get_contents($argv[1]), true);
$_SERVER["REQUEST_METHOD"] = $o["p"] === null ? "GET" : "POST"; $_POST = $o["p"] ?? []; $_SERVER["REQUEST_URI"] = $o["u"]; $_SERVER["SCRIPT_NAME"] = "/index.php";
$_SERVER["QUERY_STRING"] = (string) parse_url("http://x" . $o["u"], PHP_URL_QUERY);
$_SERVER["HTTP_HOST"] = "localhost"; $_SERVER["REMOTE_ADDR"] = $o["ip"]; $_SERVER["HTTP_USER_AGENT"] = "asistan-testi";
if ($o["etag"] !== "") { $_SERVER["HTTP_IF_NONE_MATCH"] = $o["etag"]; }
parse_str($_SERVER["QUERY_STRING"], $_GET);
register_shutdown_function(static function (): void {
    echo "\n@@SON:" . json_encode(["kod" => http_response_code() ?: 200, "h" => $GLOBALS["__as_h"] ?? [], "oturum" => session_status() === PHP_SESSION_ACTIVE]);
});
require ' . var_export($asKok . '/index.php', true) . ';
}
');
    /** @return array{0: int, 1: string, 2: array<string, string>, 3: bool} [kod, gövde, başlıklar, oturum açıldı mı] */
    $asIstek = static function (string $u, string $ip = '198.51.100.90', string $etag = '', bool $sinir = false, ?array $post = null) use ($asBetik): array {
        $j = $asBetik . '.' . bin2hex(random_bytes(4)) . '.json';
        file_put_contents($j, json_encode(['u' => $u, 'ip' => $ip, 'etag' => $etag, 'p' => $post]));
        $cmd = ($sinir ? 'MUHASEBE_TEST_HIZ_SINIRI=1 ' : '') . escapeshellarg(PHP_BINARY) . (($ini = php_ini_loaded_file()) ? ' -c ' . escapeshellarg($ini) : '')
            . ' ' . escapeshellarg($asBetik) . ' ' . escapeshellarg($j) . ' 2>&1';
        $out = (string) shell_exec($cmd);
        @unlink($j);
        $p = strrpos($out, "\n@@SON:");
        if ($p === false) {
            return [0, $out, [], false];
        }
        $s = json_decode(substr($out, $p + 7), true) ?: [];
        $h = [];
        foreach ($s['h'] ?? [] as $satir) {
            [$ad, $deger] = array_map('trim', explode(':', (string) $satir, 2)) + [1 => ''];
            $h[strtolower($ad)] = $deger;
        }
        return [(int) ($s['kod'] ?? 0), substr($out, 0, $p), $h, (bool) ($s['oturum'] ?? false)];
    };
    Cache::clear();

    [$kod, $govde, $h, $oturum] = $asIstek('/asistan/veri');
    $j = json_decode($govde, true);
    $eq('asistan uç: veri 200 JSON, oturumsuz, kısa önbellek, ETag, nosniff', [$kod, $h['content-type'] ?? '', $oturum, $h['cache-control'] ?? '',
        (bool) preg_match('/^"[0-9a-f]{20}"$/', $h['etag'] ?? ''), $h['x-content-type-options'] ?? '', array_keys($j ?? [])],
        [200, 'application/json; charset=utf-8', false, 'public, max-age=' . AsistanController::VERI_ONBELLEK_SN, true, 'nosniff', ['surum', 'baslik', 'not', 'whatsapp', 'dugumler']]);
    $eq('asistan uç: gövde süreç içi veriyle aynı', $j['dugumler'] ?? null, Veri::veri()['dugumler']);
    [$kod304, $g304] = $asIstek('/asistan/veri', '198.51.100.90', $h['etag'] ?? 'x');
    $eq('asistan uç: If-None-Match → 304 gövdesiz', [$kod304, $g304], [304, '']);
    [$kodE] = $asIstek('/asistan/veri', '198.51.100.90', '"baska"');
    $eq('asistan uç: farklı ETag → 200', $kodE, 200);

    $asSor = static fn (array $p, string $ip = '198.51.100.90', bool $sinir = false): array => $asIstek('/asistan/sor', $ip, '', $sinir, $p);
    [$kod, $govde, $h, $oturum] = $asSor(['q' => 'kıdem tazminatı tavanı', 'd' => 'kidem']);
    $j = json_decode($govde, true);
    $eq('asistan uç: sor POST 200, önbelleksiz, oturumsuz, CSRF istemez', [$kod, $h['cache-control'] ?? '', $oturum, $j['kaynak'] ?? null, $j['dugum'] ?? null],
        [200, 'no-store', false, 'niyet', 'kidem-tavan']);
    [$kodG] = $asIstek('/asistan/sor?q=' . rawurlencode('kıdem tazminatı'));
    $eq('asistan uç: GET /asistan/sor 405 (soru adres satırına düşmez)', $kodG, 405);
    [$kod, $govde] = $asIstek('/asistan/sor?q=kdv', '198.51.100.90', '', false, ['d' => '']);
    $eq('asistan uç: sorgu dizesindeki q okunmaz (boş soru 400)', [$kod, json_decode($govde, true)['hata'] ?? null], [400, 'Soru boş.']);
    [$kod, $govde] = $asSor(['q' => '']);
    $eq('asistan uç: boş soru 400 JSON', [$kod, json_decode($govde, true)['hata'] ?? null], [400, 'Soru boş.']);
    [$kod, $govde] = $asSor(['q' => ['x']]);
    $eq('asistan uç: dizi parametre 400', $kod, 400);
    [$kod, $govde] = $asSor(['q' => str_repeat('kıdem ', 60), 'd' => '<script>']);
    $eq('asistan uç: uzun soru 120 karaktere kısalır, geçersiz bağlam yok sayılır', [$kod, json_decode($govde, true)['kaynak'] ?? null], [200, 'niyet']);

    $db->query('DELETE FROM asistan_olay');
    [$kod, $govde, $h] = $asIstek('/asistan/olay?d=kidem&o=whatsapp');
    [$kod2] = $asIstek('/asistan/olay?d=yok-boyle&o=whatsapp');
    [$kod3] = $asIstek('/asistan/olay?d=kidem&o=bulunamadi');
    [$kod4] = $asIstek('/asistan/olay?o=acildi');
    [$kod5] = $asIstek('/asistan/olay?d=kidem&o=baglanti');
    $eq('asistan uç: olay 204 gövdesiz; yalnız bilinen olay + var olan düğüm sayılır', [$kod, $govde, $kod2, $kod3, $kod4, $kod5,
        $db->fetchAll('SELECT dugum_anahtar, olay, sayi FROM asistan_olay ORDER BY olay, dugum_anahtar')],
        [204, '', 204, 204, 204, 204, [['dugum_anahtar' => '', 'olay' => 'acildi', 'sayi' => 1], ['dugum_anahtar' => 'kidem', 'olay' => 'baglanti', 'sayi' => 1],
            ['dugum_anahtar' => 'kidem', 'olay' => 'whatsapp', 'sayi' => 1]]]);

    // Hız sınırı (IP başına dakikada): sayaç doldurulunca 429 JSON
    $asSayac = static fn (string $ad, string $ip): string => RateLimit::klasor() . '/rl_' . hash_hmac('sha256', $ad . ':' . RateLimit::istemci($ip),
        (string) Config::get('app_key', 'x')) . '.json';
    $ip = '198.51.100.91';
    file_put_contents($asSayac('asistan-sor', $ip), json_encode(array_fill(0, AsistanController::SOR_SINIRI - 1, time())));
    [$k1] = $asSor(['q' => 'kdv'], $ip, true);
    [$k2, $g2, $h2] = $asSor(['q' => 'kdv'], $ip, true);
    $eq('asistan uç: sor sınırı (30/dk) → 429 JSON, Retry-After', [$k1, $k2, json_decode($g2, true)['hata'] ?? null, $h2['retry-after'] ?? null, $h2['content-type'] ?? null],
        [200, 429, 'Çok fazla istek. Lütfen biraz sonra tekrar deneyin.', '60', 'application/json; charset=utf-8']);
    file_put_contents($asSayac('asistan-olay', $ip), json_encode(array_fill(0, AsistanController::OLAY_SINIRI, time())));
    [$k3] = $asIstek('/asistan/olay?d=kidem&o=cozuldu', $ip, '', true);
    $eq('asistan uç: olay sınırı (60/dk) → 429', $k3, 429);

    Settings::set('asistan_aktif', '0');
    [$k5] = $asIstek('/asistan/veri');
    [$k6] = $asSor(['q' => 'kdv']);
    $eq('asistan uç: kapalıyken 404', [$k5, $k6], [404, 404]);
    Settings::set('asistan_aktif', '1');

    // Düğüm yokken istemci {} almalı ([] değil): ön yüz düğümleri anahtarla okur
    $asBosalt();
    Veri::yeniIstek();
    [$k7, $g7] = $asIstek('/asistan/veri');
    $eq('asistan uç: düğüm yokken dugumler {}', [$k7, str_contains($g7, '"dugumler":{}')], [200, true]);
    @unlink($asBetik);
} finally {
    // Gerçek içerik (varsa) sonraki test dosyaları için geri yüklenir
    $asBosalt();
    Tohum::uygula($db);
    Settings::set('asistan_aktif', '1');
    Settings::set('whatsapp_aktif', '1');
    if (isset($asNumara)) {
        Settings::set('whatsapp_numara', $asNumara);
    }
    Settings::set('asistan_baslik', 'Site Adı Yardım');
}
