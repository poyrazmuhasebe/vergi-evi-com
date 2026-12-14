<?php
declare(strict_types=1);

/**
 * Beyanname takvimi — Aralık 2026 son günleri (database/content/beyanname-takvimi-2026-aralik.php, migration 0072), üretici
 * (App\Core\TakvimUretici) ile 2027 dosyasının eşitliği, idempotent ekleme (Takvim::importMissing), dinamik yıl başlığı ({yil}),
 * geçmiş kayıtların sayfadan gizlenmesi, yıl taşıyan ay süzgeci ve .ics kapsamı (indirme / abonelik). dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Controllers\TakvimController as T6C;
use App\Core\Database;
use App\Core\Request;
use App\Core\Takvim as TK;
use App\Core\TakvimUretici as TU;

// --- Üretici = 2027 dosyası (kapsam ve metinler birebir; üreticide bilinçsiz değişiklik bu testte yakalanır)
$t6_2027 = require ROOT_PATH . '/database/content/beyanname-takvimi-2027.php';
$eq('takvim üretici: 2027 dosyasıyla birebir aynı', TU::uret('2027-01-01', '2027-12-31') === $t6_2027, true);
$eq('takvim üretici: bayram tarihi tanımsız yıl reddedilir', (static function (): string {
    try {
        TU::uret('2031-01-01', '2031-12-31'); // 2031: Takvim::BAYRAMLAR'da yok (2024–2030)
        return 'üretildi';
    } catch (RuntimeException $e) {
        return str_contains($e->getMessage(), '2031') ? 'reddedildi' : $e->getMessage();
    }
})(), 'reddedildi');

// --- Aralık 2026 kayıtları: tarih, kaydırma, kapsam (GİB 2026 takvimi / EY ile karşılaştırıldı: 25, 28, 28, 28, 31 Aralık)
$t6 = require ROOT_PATH . '/database/content/beyanname-takvimi-2026-aralik.php';
$t6Tum = $t6; // ek türler dahil (dev/tests/_takvim_ek.php); buradaki denetimler genel kitle kayıtları için
$t6 = array_values(array_filter($t6, static fn ($r) => TK::kitle($r['tur']) === 'genel' && $r['tur'] !== 'defter' && $r['tur'] !== 'diger'));
$eq('Aralık 2026: tarih + başlık', array_map(static fn ($r) => $r['tarih'] . ' ' . $r['baslik'], $t6), [
    '2026-12-10 e-Defter berat yükleme (gelir vergisi mükellefleri)',
    '2026-12-14 e-Defter berat yükleme (kurumlar vergisi ve diğer mükellefler)',
    '2026-12-25 2 No.lu KDV beyannamesi (Kasım 2026)',
    '2026-12-28 KDV beyannamesi ve ödemesi (Kasım 2026)',
    '2026-12-28 Muhtasar ve prim hizmet beyannamesi (Kasım 2026)',
    '2026-12-28 Damga vergisi beyanı ve ödemesi (Kasım 2026)',
    '2026-12-31 SGK prim ödemesi (Kasım 2026 primleri)',
    '2026-12-31 7440 sayılı Kanun yapılandırması 43. taksit ödemesi',
]);
$t6Bul = static function (string $bas) use ($t6): array {
    foreach ($t6 as $r) {
        if (str_starts_with($r['baslik'], $bas)) {
            return $r;
        }
    }
    return [];
};
$eq('Aralık 2026: muhtasar 26 Aralık Cumartesi → 28 Aralık (VUK md. 18 notu)', [
    str_contains($t6Bul('Muhtasar')['aciklama'] ?? '', 'Kanuni son gün 26 Aralık 2026 (hafta sonu)'),
    str_contains($t6Bul('Damga')['aciklama'] ?? '', 'Kanuni son gün 26 Aralık 2026 (hafta sonu)'),
    str_contains($t6Bul('KDV beyannamesi ve')['aciklama'] ?? '', 'Kanuni son gün'),
], [true, true, false]);
$eq('Aralık 2026: e-Defter dönemleri (aylık Ağustos 2026, üç aylık Temmuz–Eylül 2026)', [
    str_contains($t6[0]['aciklama'], 'Ağustos 2026 dönemi') && str_contains($t6[0]['aciklama'], 'Temmuz–Eylül 2026 dönemi'),
    str_contains($t6[1]['aciklama'], 'Ağustos 2026 dönemi') && str_contains($t6[1]['aciklama'], 'Temmuz–Eylül 2026 dönemi'),
], [true, true]);
$eq('Aralık 2026: tümü iş günü, kaynaklı, aralıkta; Aralık 2026 tatilsiz', [
    array_values(array_filter($t6, static fn ($r) => !TK::isGunu(new DateTimeImmutable($r['tarih'])) || $r['kaynak'] === '' || substr($r['tarih'], 0, 7) !== '2026-12')),
    array_values(array_filter(array_keys(TK::tatiller(2026)), static fn ($d) => str_starts_with($d, '2026-12'))),
], [[], []]);
$eq('takvim seed: 2026-aralik + 2027 dosyaları, tekrarsız', [count(TK::seedRows()), count(array_unique(array_map(static fn ($r) => $r['tarih'] . $r['baslik'], TK::seedRows()))),
    TK::seedRows()[0]['tarih']], [count($t6Tum) + count($t6_2027), count($t6Tum) + count($t6_2027), '2026-12-10']);

// --- Migration 0072 sonrası veritabanı ve idempotent ekleme
$t6Db = Database::instance();
$t6Var = static fn (): int => (int) $t6Db->value("SELECT COUNT(*) FROM takvim WHERE tarih BETWEEN '2026-12-01' AND '2026-12-31'");
$eq('0072/0075: Aralık 2026 kayıtları veritabanında', $t6Var(), count($t6Tum));
$t6Mig = require ROOT_PATH . '/database/migrations/0072_takvim_2026_aralik.php';
$t6Mig['up']($t6Db);
$eq('0072: ikinci çalıştırma kayıt eklemez', $t6Var(), count($t6Tum));
// Panelden düzenlenmiş kayıt (tarih uzatıldı + açıklama değişti) korunur ve yinelenmez; pasifleştirilen kayıt yeniden eklenmez
$t6Id = (int) $t6Db->value("SELECT id FROM takvim WHERE baslik = 'KDV beyannamesi ve ödemesi (Kasım 2026)'");
$t6Eski = $t6Db->fetch('SELECT tarih, aciklama, is_active FROM takvim WHERE id = ?', [$t6Id]);
$t6Db->update('takvim', ['tarih' => '2026-12-30', 'aciklama' => 'GİB süre uzatımı (test)'], 'id = :id', ['id' => $t6Id]);
$t6Sgk = (int) $t6Db->value("SELECT id FROM takvim WHERE baslik = 'SGK prim ödemesi (Kasım 2026 primleri)'");
$t6Db->update('takvim', ['is_active' => 0], 'id = :id', ['id' => $t6Sgk]);
$eq('importMissing: düzenlenmiş/pasif kayıtlar yinelenmez', TK::importMissing($t6Db, $t6), 0);
$eq('importMissing: düzenlenmiş kayda dokunulmaz', $t6Db->fetch('SELECT tarih, aciklama FROM takvim WHERE id = ?', [$t6Id]),
    ['tarih' => '2026-12-30', 'aciklama' => 'GİB süre uzatımı (test)']);
$t6Db->delete('takvim', 'id = ?', [$t6Id]);
$eq('importMissing: silinen kayıt yeniden eklenir (yalnız eksik olan)', TK::importMissing($t6Db, $t6), 1);
$t6Db->update('takvim', ['is_active' => 1], 'id = :id', ['id' => $t6Sgk]);
unset($t6Eski);
TK::flush();

// --- Yıl metni (bu ayın başından itibaren gösterilen kayıtlar) ve {yil} yer tutucusu
$t6R = [['tarih' => '2026-12-28'], ['tarih' => '2027-01-26'], ['tarih' => '2027-11-30']];
$eq('yıl metni: Aralık 2026 → 2026–2027; Ocak 2027 → 2027; kayıt yoksa bugünün yılı', [
    TK::yilMetni($t6R, '2026-12-02'), TK::yilMetni($t6R, '2027-01-05'), TK::yilMetni($t6R, '2027-12-15'), TK::yilMetni([], '2027-03-01')],
    ['2026–2027', '2027', '2027', '2027']);
$eq('yıl metni: ay içinde geçmiş gün ayı düşürmez (31 Aralık 2026 → 2026–2027)', TK::yilMetni($t6R, '2026-12-31'), '2026–2027');
$eq('yer tutucu', TK::yerTut('{yil} Beyanname', '2026–2027'), '2026–2027 Beyanname');
$eq('0072: seo_meta takvim başlığı yer tutuculu', (string) $t6Db->value("SELECT title FROM seo_meta WHERE route_key = 'takvim'"),
    '{yil} Beyanname ve Ödeme Takvimi: KDV, Muhtasar, SGK');

// --- Sayfa: dinamik başlık, geçmiş kayıtlar gizli, yıl taşıyan ay süzgeci. "Bugün" sabitlenir (test gerçek tarihe bağlı kırılmasın).
$t6Bugun = '2026-12-14';
T6C::bugunAyarla($t6Bugun);
$t6Sayfa = static function (array $get): string {
    $keep = $_GET;
    $_GET = $get;
    $_SERVER['REQUEST_URI'] = '/beyanname-takvimi';
    $_SERVER['SCRIPT_NAME'] ??= '/index.php';
    set_error_handler(static fn (int $no, string $msg): bool => str_contains($msg, 'header') || str_contains($msg, 'response code'));
    ob_start();
    try {
        (new T6C())->index(new Request());
    } finally {
        $html = (string) ob_get_clean();
        restore_error_handler();
        $_GET = $keep;
    }
    return $html;
};
// .ics yanıtı exit ile biter; içerik aynı süzgeç zincirinden üretilir (icsAll ile aynı adımlar)
$t6IcsSatir = static function (array $get): array {
    $keep = $_GET;
    $_GET = $get;
    try {
        $f = T6C::filters(new Request());
    } finally {
        $_GET = $keep;
    }
    $rows = TK::active();
    return T6C::filter($f['gelecek'] ? T6C::gelecek($rows, T6C::bugun()) : $rows, $f);
};
$t6Html = $t6Sayfa([]);
$t6Yil = TK::yilMetni(TK::active(), $t6Bugun);
preg_match('#<title>(.*?)</title>#s', $t6Html, $t6T);
preg_match('#<h1>(.*?)</h1>#s', $t6Html, $t6H);
preg_match('#<meta name="description" content="([^"]*)"#', $t6Html, $t6D);
$eq('sayfa: başlık, h1 ve açıklama dinamik yıl; {yil} sızmaz', [
    str_starts_with(html_entity_decode($t6T[1] ?? ''), $t6Yil . ' Beyanname'), trim(html_entity_decode($t6H[1] ?? '')),
    str_starts_with(html_entity_decode($t6D[1] ?? ''), $t6Yil . ' vergi'), str_contains($t6Html, '{yil}')],
    [true, $t6Yil . ' Beyanname ve Ödeme Takvimi', true, false]);

// Geçmiş (dün), bugün ve gelecek ay kayıtları: dün gizli, bugün son gün olan görünür
$t6Simdi = Database::now();
$t6Ekle = static fn (string $tarih, string $baslik, string $tur = 'diger'): int => (int) $t6Db->insert('takvim', ['tarih' => $tarih, 'baslik' => $baslik,
    'tur' => $tur, 'is_active' => 1, 'created_at' => $t6Simdi, 'updated_at' => $t6Simdi]);
$t6GId = $t6Ekle('2026-12-13', 'Zq dünkü olay');
$t6EId = $t6Ekle('2026-11-20', 'Zq geçen ayın olayı');
$t6BId = $t6Ekle('2026-12-14', 'Zq bugünkü olay');
TK::flush();
$t6Html2 = $t6Sayfa([]);
$t6Gelecek = T6C::gelecek(TK::active(), $t6Bugun);
preg_match_all('#<time datetime="(\d{4}-\d{2}-\d{2})">#', $t6Html2, $t6Tarihler);
preg_match('#<p class="takvim-sayi">\s*(.*?)\s*<a #s', $t6Html2, $t6Say);
$eq('sayfa: dünkü ve geçen ayın kaydı basılmaz, bugünkü kayıt görünür ve sıradaki; en eski tarih bugün; sayı yalnız gelecek kayıtlar', [
    str_contains($t6Html2, 'id="t-' . $t6GId . '"'), str_contains($t6Html2, 'id="t-' . $t6EId . '"'), str_contains($t6Html2, 'Zq dünkü olay'),
    str_contains($t6Html2, 'id="t-' . $t6BId . '"'), min($t6Tarihler[1] ?: ['yok']),
    count($t6Tarihler[1]) === count($t6Gelecek), html_entity_decode($t6Say[1] ?? ''),
    (bool) preg_match('#<a href="\#t-\d+"><strong>14 Aralık 2026 Pazartesi</strong>#', $t6Html2)],
    [false, false, false, true, '2026-12-14', true, 'Bugünden itibaren ' . count($t6Gelecek) . ' kayıt.', true]);
$eq('sayfa: geçmişe ait kalıntı yok (bölüm, rozet, sınıf, metin)', [str_contains($t6Html2, 'takvim-gecmis'), str_contains($t6Html2, 'Süresi geçti'),
    str_contains($t6Html2, 'is-gecti'), str_contains($t6Html2, 'Geçmiş aylar'), str_contains($t6Html2, 'aşağıdaki')], [false, false, false, false, false]);

// Ay süzgeci: seçenekler yıl taşır, değer YYYY-MM, yalnız bugün ve sonrasında kaydı olan aylar (kitle/tür süzgecinden bağımsız)
$t6Secenek = static function (string $html): array {
    preg_match('#<select id="tay" name="ay">(.*?)</select>#s', $html, $m);
    preg_match_all('#<option value="([^"]*)"( selected)?>([^<]*)</option>#', $m[1] ?? '', $o, PREG_SET_ORDER);
    return array_map(static fn ($x) => [$x[1], $x[3], $x[2] !== ''], $o);
};
$t6Beklenen = array_keys(array_flip(array_map(static fn ($r) => substr((string) $r['tarih'], 0, 7), $t6Gelecek)));
sort($t6Beklenen);
$t6Ops = $t6Secenek($t6Html2);
$t6OpsOtv = $t6Secenek($t6Sayfa(['kitle' => 'otv', 'tur' => 'kdv']));
$eq('ay süzgeci: "Tüm aylar" + gelecek kayıtların ayları, "Aralık 2026" / "Ocak 2027", geçen ay yok, kitle/tür süzgecinden bağımsız', [
    $t6Ops[0] ?? null, array_column(array_slice($t6Ops, 1), 0), $t6Ops[1][1] ?? '', $t6Ops[2][1] ?? '', in_array('2026-11', array_column($t6Ops, 0), true),
    array_column($t6OpsOtv, 0) === array_column($t6Ops, 0)],
    [['', 'Tüm aylar', false], $t6Beklenen, 'Aralık 2026', 'Ocak 2027', false, true]);
$eq('ay süzgeci: seçenek değerleri YYYY-MM, metin T::donem ile', array_values(array_filter(array_slice($t6Ops, 1),
    static fn ($o) => !preg_match('/^20\d\d-(0[1-9]|1[0-2])$/', $o[0]) || $o[1] !== TK::donem((int) substr($o[0], 0, 4), (int) substr($o[0], 5, 2)))), []);

// ?ay= çözümü: YYYY-MM olduğu gibi; eski 1–12 bugünden itibaren ilk gelen yıla; geçersiz → tüm aylar
$eq('ay çözümü: YYYY-MM, eski 1–12 eşlemesi (bugün 14.12.2026), geçersiz değerler', [
    T6C::ayCoz('2027-03', $t6Bugun), T6C::ayCoz('12', $t6Bugun), T6C::ayCoz('1', $t6Bugun), T6C::ayCoz('11', $t6Bugun), T6C::ayCoz('01', $t6Bugun),
    T6C::ayCoz('3', '2027-03-31'), T6C::ayCoz('2', '2027-03-01'),
    T6C::ayCoz('0', $t6Bugun), T6C::ayCoz('13', $t6Bugun), T6C::ayCoz('2027-13', $t6Bugun), T6C::ayCoz('2027-1', $t6Bugun), T6C::ayCoz('abc', $t6Bugun),
    T6C::ayCoz(['1'], $t6Bugun), T6C::ayCoz(null, $t6Bugun), T6C::ayCoz('2027-03' . "\n", $t6Bugun), T6C::ayCoz('-1', $t6Bugun), T6C::ayCoz('001', $t6Bugun)],
    ['2027-03', '2026-12', '2027-01', '2027-11', '2027-01', '2027-03', '2028-02', '', '', '', '', '', '', '', '', '', '']);
// Eski ay=N: kaydı olan ilk gelen ay tercih edilir (bu ayın kayıtları bittiyse sonraki yılınki); geçmiş ay listesi yok sayılır
$eq('takvim 2026: eski ay=N kayıtlı aya eşlenir', [
    T6C::ayCoz('1', '2027-01-29', ['2027-02', '2028-01']), T6C::ayCoz('1', '2027-01-10', ['2027-01', '2028-01']),
    T6C::ayCoz('12', $t6Bugun, ['2025-12', '2027-12']), T6C::ayCoz('5', $t6Bugun, ['2027-06']),
], ['2028-01', '2027-01', '2027-12', '2027-05']);

// Sayfada ay süzmesi: yalnız o yılın ayı; eski bağlantı (ay=1) seçili "Ocak 2027"; geçersiz değer süzgeçsiz
$t6Ay = static function (array $get) use ($t6Sayfa, $t6Secenek): array {
    $h = $t6Sayfa($get);
    preg_match_all('#<time datetime="(\d{4}-\d{2})-\d{2}">#', $h, $m);
    $sec = array_values(array_filter($t6Secenek($h), static fn ($o) => $o[2]));
    return [array_values(array_unique($m[1])), $sec[0][0] ?? '', (bool) preg_match('#<meta name="robots" content="noindex#', $h), $h];
};
[$t6A1, $t6S1, $t6R1] = $t6Ay(['ay' => '2027-12']);
[$t6A2, $t6S2] = $t6Ay(['ay' => '1']);
[$t6A3, $t6S3] = $t6Ay(['ay' => '12']);
[$t6A4, $t6S4, $t6R4] = $t6Ay(['ay' => '13']);
$eq('sayfa ay süzmesi: 2027-12 yalnız Aralık 2027 (Aralık 2026 gelmez), noindex; ay=1 → Ocak 2027; ay=12 → Aralık 2026; ay=13 süzgeçsiz', [
    $t6A1, $t6S1, $t6R1, $t6A2, $t6S2, $t6A3, $t6S3, count($t6A4) > 2, $t6S4, $t6R4],
    [['2027-12'], '2027-12', true, ['2027-01'], '2027-01', ['2026-12'], '2026-12', true, '', false]);
[$t6A5, $t6S5, , $t6H5] = $t6Ay(['ay' => '2026-11']);
$eq('sayfa: kaydı kalmamış ay seçiliyse seçenek görünür, liste boş, boş durum metni, boş .ics indirme bağlantısı yok', [$t6A5, $t6S5,
    str_contains($t6H5, 'Seçtiğiniz süzgeçlerde bugün ve sonrasına ait son gün yok.'), str_contains($t6H5, '0 kayıt bulundu'), str_contains($t6H5, 'takvime ekle (.ics)')],
    [[], '2026-11', true, true, false]);

// .ics: varsayılan (abonelik) geçmişi korur; sayfadaki indirme bağlantısı ?gelecek=1 ile sayfadaki listeyle aynı
preg_match('#<a class="btn btn-ghost btn-sm" href="([^"]*)" download>#', $t6Html2, $t6Ind);
$t6IndAy = $t6Sayfa(['ay' => '1', 'kitle' => 'genel']);
preg_match('#<a class="btn btn-ghost btn-sm" href="([^"]*)" download>#', $t6IndAy, $t6IndAyM);
$t6Varsayilan = array_map('intval', array_column($t6IcsSatir([]), 'id'));
$t6Gel = array_map('intval', array_column($t6IcsSatir(['gelecek' => '1']), 'id'));
preg_match_all('#<li class="takvim-kayit[^"]*" id="t-(\d+)">#', $t6Html2, $t6SayfaId);
$eq('.ics: varsayılan ve kitle/tür süzgeçli adres geçmişi içerir; ?gelecek=1 yalnız bugün ve sonrası = sayfadaki liste; indirme bağlantısı gelecek=1 taşır', [
    in_array($t6GId, $t6Varsayilan, true), in_array($t6EId, $t6Varsayilan, true), in_array($t6BId, $t6Varsayilan, true),
    in_array($t6GId, array_map('intval', array_column($t6IcsSatir(['tur' => 'diger']), 'id')), true),
    in_array($t6GId, array_map('intval', array_column($t6IcsSatir(['kitle' => 'genel']), 'id')), true),
    in_array($t6GId, $t6Gel, true), in_array($t6BId, $t6Gel, true), $t6Gel === array_map('intval', $t6SayfaId[1]),
    html_entity_decode($t6Ind[1] ?? ''), html_entity_decode($t6IndAyM[1] ?? ''),
    (static function (): array { $k = $_GET; $_GET = ['gelecek' => '1']; $f = T6C::filters(new Request()); $_GET = $k; return [$f['gelecek'], $f['aktif']]; })()],
    [true, true, true, true, true, false, true, true, path('/beyanname-takvimi.ics') . '?gelecek=1',
    path('/beyanname-takvimi.ics') . '?ay=2027-01&kitle=genel&gelecek=1', [true, false]]);

// --- .ics: tüm liste Aralık 2026 kayıtlarını kapsar
$t6Ics = TK::ics(TK::active(), 'ornek.test', 'Takvim');
$eq('.ics: Aralık 2026 olayları (25, 28, 31 Aralık) dahil', [str_contains($t6Ics, 'DTSTART;VALUE=DATE:20261225'), str_contains($t6Ics, 'DTSTART;VALUE=DATE:20261228'),
    str_contains($t6Ics, 'DTSTART;VALUE=DATE:20261231')], [true, true, true]);
$t6Db->delete('takvim', 'id IN (?, ?, ?)', [$t6GId, $t6EId, $t6BId]);
TK::flush();

// Abonelik kutusu: https adresi + webcal bağlantısı; ay süzgeci abonelik adresine girmez, kitle/tür girer; ics yenileme aralığı önerir
$t6Ab = static function (string $html): array {
    preg_match('#<input type="text" readonly spellcheck="false" value="([^"]*)" data-embed-code>#', $html, $a);
    preg_match('#href="(webcal://[^"]*)"#', $html, $w);
    return [html_entity_decode($a[1] ?? ''), html_entity_decode($w[1] ?? '')];
};
$t6AbTum = $t6Ab($t6Html);
$t6AbSuz = $t6Ab($t6Sayfa(['ay' => '3', 'tur' => 'kdv']));
$t6Ics = TK::ics([], 'ornek.test', 'Takvim');
$eq('takvim aboneliği: adres, webcal, süzgeç, yenileme aralığı', [
    $t6AbTum[0], $t6AbTum[1] === preg_replace('#^https?://#', 'webcal://', $t6AbTum[0]),
    $t6AbSuz[0], str_contains($t6Html, 'Google Takvim') && str_contains($t6Html, 'Outlook') && str_contains($t6Html, 'iPhone'),
    str_contains($t6Ics, "\r\nREFRESH-INTERVAL;VALUE=DURATION:PT12H\r\n"), str_contains($t6Ics, "\r\nX-PUBLISHED-TTL:PT12H\r\n"),
], [url('/beyanname-takvimi.ics'), true, url('/beyanname-takvimi.ics') . '?tur=kdv', true, true, true]);
T6C::bugunAyarla(null);
