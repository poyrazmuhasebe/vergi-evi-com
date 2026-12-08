<?php
declare(strict_types=1);

/**
 * Beyanname takvimi — Aralık 2026 son günleri (database/content/beyanname-takvimi-2026-aralik.php, migration 0072), üretici
 * (App\Core\TakvimUretici) ile 2027 dosyasının eşitliği, idempotent ekleme (Takvim::importMissing), dinamik yıl başlığı ({yil}),
 * geçmiş ayların daraltılması ve .ics kapsamı. dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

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

// --- Sayfa: dinamik başlık, geçmiş aylar daraltılmış (bugün gerçek tarih; beklenen değer aynı kuraldan)
$t6Sayfa = static function (array $get): string {
    $keep = $_GET;
    $_GET = $get;
    $_SERVER['REQUEST_URI'] = '/beyanname-takvimi';
    $_SERVER['SCRIPT_NAME'] ??= '/index.php';
    set_error_handler(static fn (int $no, string $msg): bool => str_contains($msg, 'header') || str_contains($msg, 'response code'));
    ob_start();
    try {
        (new App\Controllers\TakvimController())->index(new Request());
    } finally {
        $html = (string) ob_get_clean();
        restore_error_handler();
        $_GET = $keep;
    }
    return $html;
};
$t6Html = $t6Sayfa([]);
$t6Bugun = (new DateTimeImmutable('today'))->format('Y-m-d');
$t6Yil = TK::yilMetni(TK::active(), $t6Bugun);
preg_match('#<title>(.*?)</title>#s', $t6Html, $t6T);
preg_match('#<h1>(.*?)</h1>#s', $t6Html, $t6H);
preg_match('#<meta name="description" content="([^"]*)"#', $t6Html, $t6D);
$eq('sayfa: başlık, h1 ve açıklama dinamik yıl; {yil} sızmaz', [
    str_starts_with(html_entity_decode($t6T[1] ?? ''), $t6Yil . ' Beyanname'), trim(html_entity_decode($t6H[1] ?? '')),
    str_starts_with(html_entity_decode($t6D[1] ?? ''), $t6Yil . ' vergi'), str_contains($t6Html, '{yil}')],
    [true, $t6Yil . ' Beyanname ve Ödeme Takvimi', true, false]);
$t6AyBasi = substr($t6Bugun, 0, 7) . '-01';
$t6Gecmis = array_filter(TK::active(), static fn ($r) => (string) $r['tarih'] < $t6AyBasi);
$t6Det = strpos($t6Html, '<details class="takvim-gecmis"');
$t6IlkGelecek = null;
foreach (TK::active() as $r) {
    if ((string) $r['tarih'] >= $t6AyBasi) {
        $t6IlkGelecek = $r;
        break;
    }
}
$eq('sayfa: geçmiş aylar yalnız varsa, daraltılmış ve gelecek aylardan sonra', [
    $t6Gecmis ? $t6Det !== false && !str_contains(substr($t6Html, (int) $t6Det, 60), ' open') : $t6Det === false,
    $t6IlkGelecek === null || $t6Det === false || strpos($t6Html, 'id="t-' . (int) $t6IlkGelecek['id'] . '"') < $t6Det],
    [true, true]);
// Geçmiş kaydı oluştur: önceki ay → "Geçmiş aylar" içinde; bu ay ve sonrası dışında
$t6Simdi = Database::now();
$t6GId = $t6Db->insert('takvim', ['tarih' => (new DateTimeImmutable($t6AyBasi))->modify('-10 days')->format('Y-m-d'), 'baslik' => 'Zq geçmiş ay olayı', 'tur' => 'diger',
    'is_active' => 1, 'created_at' => $t6Simdi, 'updated_at' => $t6Simdi]);
TK::flush();
$t6Html2 = $t6Sayfa([]);
$t6Det2 = strpos($t6Html2, '<details class="takvim-gecmis"');
$eq('sayfa: önceki ayın olayı daraltılmış "Geçmiş aylar" içinde', [$t6Det2 !== false, $t6Det2 !== false && strpos($t6Html2, 'id="t-' . $t6GId . '"') > $t6Det2,
    TK::yilMetni(TK::active(), $t6Bugun) === $t6Yil], [true, true, true]);

// --- .ics: tüm liste Aralık 2026 kayıtlarını kapsar
$t6Ics = TK::ics(TK::active(), 'ornek.test', 'Takvim');
$eq('.ics: Aralık 2026 olayları (25, 28, 31 Aralık) dahil', [str_contains($t6Ics, 'DTSTART;VALUE=DATE:20261225'), str_contains($t6Ics, 'DTSTART;VALUE=DATE:20261228'),
    str_contains($t6Ics, 'DTSTART;VALUE=DATE:20261231')], [true, true, true]);
$t6Db->delete('takvim', 'id = ?', [$t6GId]);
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
