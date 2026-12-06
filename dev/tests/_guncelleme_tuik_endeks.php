<?php
declare(strict_types=1);

/**
 * OG v2 D4 — anahtarsız TÜFE/Yİ-ÜFE kaynağı (TuikEndeks) + BIFF8 okuyucu (Biff8Okuyucu). AĞ YOK: sahte İstemci + depodaki
 * fikstürler (dev/tests/tuik-endeks-fikstur: Kasım 2026 TÜİK bülten JSON'u (kırpılmış), TÜİK XLS'leri (yazar alanı boşaltılmış),
 * TCMB enflasyon tabloları (kırpılmış)). Hata enjeksiyonu: bozuk/kesik/döngülü XLS, başlık değişmiş, eksik ay, sıçrama, TCMB tutmaz.
 * Test veritabanında değiştirilen parametreler sonunda geri yüklenir.
 */

use App\Core\Database;
use App\Core\Guncelleme\Depo;
use App\Core\Guncelleme\Istemci;
use App\Core\Guncelleme\IstemciHatasi;
use App\Core\Guncelleme\KaynakKaydi;
use App\Core\Guncelleme\Kaynaklar\Biff8Okuyucu;
use App\Core\Guncelleme\Kaynaklar\TuikBulten;
use App\Core\Guncelleme\Kaynaklar\TuikEndeks;
use App\Core\Guncelleme\Sonuc;
use App\Core\Guncelleme\Yanit;
use App\Core\Guncelleme\Yonetici;
use App\Core\Tax;
use App\Core\Tools;

$db = Database::instance();
if (!Yonetici::tablolarHazir()) {
    $eq('tuik-endeks: güncelleme tabloları yok', false, true);
    return;
}
$fx = __DIR__ . '/tuik-endeks-fikstur/';
$oku = static fn (string $f): string => (string) file_get_contents($fx . $f);
$TUFE = 'enflasyon_tufe_tablosu';
$YIUFE = 'yiufe_tablosu';

// ------------------------------------------------------------------ 1) BIFF8 okuyucu
$tufeXls = $oku('tufe_kasim.xls');
$yiufeXls = $oku('yiufe_kasim.xls');
$st = Biff8Okuyucu::oku($tufeXls);
$sy = Biff8Okuyucu::oku($yiufeXls);
$eq('biff8: sayfa adları, Türkçe başlık (SST), sayı hücreleri', [
    array_keys($st), $st['Tablo1'][0][0] ?? null, array_keys($sy), $sy['T3'][0][0] ?? null, $st['Tablo1'][3][11] ?? null,
], [['Tablo1'], 'Tüketici fiyat endeksi (TÜFE) ve değişim oranları', ['T3'], 'Yurt içi üretici fiyat endeksi ve değişim oranı, Kasım 2026', 'Kasım']);
$xt = TuikEndeks::xlsSeri($st, '2025=100');
$xy = TuikEndeks::xlsSeri($sy, '2003=100');
$eq('xls seri: endeks + oran bölümleri (TÜFE 2025=100, Yİ-ÜFE 2003=100)', [
    $xt['endeks']['2026-11'] ?? null, $xt['endeks']['2026-10'] ?? null, $xt['endeks']['2025-12'] ?? null, array_keys($xt['oranlar']),
    $xt['oranlar']['aylik']['2026-11'] ?? null, $xt['oranlar']['ortalama']['2026-11'] ?? null, isset($xt['endeks']['2026-12']),
    $xy['endeks']['2026-11'] ?? null, $xy['endeks']['2026-10'] ?? null, $xy['oranlar']['yillik']['2026-11'] ?? null, array_key_first($xy['endeks']),
], [142.33, 140.77, 110.386963, ['aylik', 'aralik', 'yillik', 'ortalama'], 1.11, 31.13, false, 6076.82, 5998.51, 28.0, '2010-01']);

$hata = static function (callable $f): string {
    try {
        $f();
        return '';
    } catch (\RuntimeException $e) {
        return $e->getMessage();
    }
};
$t0 = microtime(true);
$bozuk = [
    'boş' => $hata(static fn () => Biff8Okuyucu::oku('')),
    'xls değil' => $hata(static fn () => Biff8Okuyucu::oku(str_repeat("PK\x03\x04", 200))),
    'kesik' => $hata(static fn () => Biff8Okuyucu::oku(substr($tufeXls, 0, 9000))),
    'çok büyük' => $hata(static fn () => Biff8Okuyucu::oku("\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1" . str_repeat("\0", Biff8Okuyucu::AZAMI_BAYT))),
    'çöp gövde' => $hata(static fn () => Biff8Okuyucu::oku(substr($tufeXls, 0, 512) . str_repeat("\xAB", 40000))),
];
// FAT döngüsü: dizin zincirinin ilk sektörü kendini gösteriyor
$h = unpack('vss', $tufeXls, 0x1E);
$ss = 1 << $h['ss'];
$fat0 = unpack('V', $tufeXls, 0x4C)[1];
$dir0 = unpack('V', $tufeXls, 0x30)[1];
$dongu = $tufeXls;
$ofs = 512 + $fat0 * $ss + 4 * $dir0;
$dongu = substr_replace($dongu, pack('V', $dir0), $ofs, 4);
$bozuk['döngü'] = $hata(static fn () => Biff8Okuyucu::oku($dongu));
// Dizin sektörü dosya dışında
$bozuk['sektör dışı'] = $hata(static fn () => Biff8Okuyucu::oku(substr_replace($tufeXls, pack('V', 999999), 0x30, 4)));
// Şifreli (FILEPASS kaydı) — Workbook akışının ilk BOF'undan sonra eklenmiş gibi: kayıt türü baytını değiştir
$wb = Biff8Okuyucu::akis($tufeXls);
$eq('biff8: Workbook akışı BOF ile başlar', substr($wb, 0, 2), "\x09\x08");
$eq('biff8: bozuk girdiler hata verir (sonsuz döngü yok, hızlı)', [
    array_map(static fn ($m) => $m !== '', $bozuk), microtime(true) - $t0 < 5.0,
], [array_fill_keys(array_keys($bozuk), true), true]);
$eq('biff8: hata mesajları Türkçe ve açıklayıcı', [str_contains($bozuk['xls değil'], 'OLE2'), str_contains($bozuk['döngü'], 'döngü') || str_contains($bozuk['döngü'], 'bozuk')], [true, true]);
$eq('xls seri: baz değişmiş → hata; tablo yapısı yok → hata', [
    str_contains($hata(static fn () => TuikEndeks::xlsSeri($st, '2003=100')), 'baz'),
    str_contains($hata(static fn () => TuikEndeks::xlsSeri(['S' => [0 => [0 => 'Başka tablo'], 1 => [0 => 2026.0, 1 => 5.0]]], '2025=100')), 'bulunamadı'),
], [true, true]);

// ------------------------------------------------------------------ 2) TCMB sayfaları
$tcT = TuikEndeks::tcmb($oku('tcmb_tufe.html'), 'tufe');
$tcU = TuikEndeks::tcmb($oku('tcmb_ufe.html'), 'ufe');
$eq('tcmb: TÜFE ve Yİ-ÜFE yıllık/aylık %', [$tcT['2026-11'] ?? null, $tcT['2026-10'] ?? null, $tcU['2026-11'] ?? null, $tcU['2026-10'] ?? null],
    [[30.08, 1.11], [29.77, 2.58], [28.0, 1.31], [27.41, 1.65]]);
$eq('tcmb: başlık değişmiş / tablo yok → null (okunamadı)', [
    TuikEndeks::tcmb(str_replace('TÜFE (Aylık % Değişim)', 'TÜFE (Aylık Değişim)', $oku('tcmb_tufe.html')), 'tufe'),
    TuikEndeks::tcmb(str_replace('<strong>Yİ-ÜFE</strong>', '<strong>ÜFE-2</strong>', $oku('tcmb_ufe.html')), 'ufe'),
    TuikEndeks::tcmb('<html>bakım</html>', 'tufe'), TuikEndeks::tcmb($oku('tcmb_tufe.html'), 'ufe'),
], [null, null, null, null]);

// ------------------------------------------------------------------ 3) Çekirdek (coz) — ağsız
$bT = json_decode($oku('tufe_bulten_kasim.json'), true)['data'];
$bY = json_decode($oku('yiufe_bulten_kasim.json'), true)['data'];
/** XLS'ten tablo: $bas … $son arası (dahil). */
$tabloYap = static function (array $endeks, string $bas, string $son): array {
    $t = [];
    foreach ($endeks as $ay => $v) {
        if (strcmp($ay, $bas) >= 0 && strcmp($ay, $son) <= 0) {
            $t[$ay] = round($v, 6);
        }
    }
    return $t;
};
$tT = $tabloYap($xt['endeks'], '2024-01', '2026-10');
$tY = $tabloYap($xy['endeks'], '2024-01', '2026-10');
$kira = ['2026-10' => [31.23, '2026-11-03'], '2026-11' => [31.13, '2026-12-03']];
$alan = static fn (array $r, string $k): array => array_column($r['degs'], $k);

$r = TuikEndeks::coz($TUFE, $tT, $bT, $xt, '', $tcT, $kira);
$eq('coz TÜFE: XLS 142,33 + TCMB %1,11/%30,08 + kira %31,13 tutuyor → tek GÜVENLİ satır', [
    $alan($r, 'anahtar'), $alan($r, 'deger'), $alan($r, 'guvenli'), $alan($r, 'neden'), str_contains($r['degs'][0]['aciklama'] ?? '', 'TCMB aylık %1.11'),
    $r['sorun'], $r['degs'][0]['aralik'] ?? null,
], [['2026-11'], [142.33], [true], [''], true, '', [133.73, 161.89]]);
$r = TuikEndeks::coz($YIUFE, $tY, $bY, $xy, '', $tcU, []);
$eq('coz Yİ-ÜFE: XLS 6076,82 + TCMB %1,31/%28,00 → GÜVENLİ', [$alan($r, 'deger'), $alan($r, 'guvenli')], [[6076.82], [true]]);

$r = TuikEndeks::coz($TUFE, $tT, $bT, $xt, '', null, $kira);
$eq('coz: TCMB okunamadı → öneri (neden yazılı)', [$alan($r, 'guvenli'), str_contains($r['degs'][0]['neden'], 'TCMB enflasyon sayfası okunamadı')], [[false], true]);
$tcEksik = $tcT;
unset($tcEksik['2026-11']);
$r = TuikEndeks::coz($TUFE, $tT, $bT, $xt, '', $tcEksik, $kira);
$eq('coz: TCMB sayfasında ay yok → öneri', [$alan($r, 'guvenli'), str_contains($r['degs'][0]['neden'], 'TCMB sayfasında Kasım 2026 yok')], [[false], true]);
$tcYanlis = $tcT;
$tcYanlis['2026-11'] = [30.08, 1.25];
$r = TuikEndeks::coz($TUFE, $tT, $bT, $xt, '', $tcYanlis, $kira);
$eq('coz: TCMB aylık tutmuyor → öneri', [$alan($r, 'guvenli'), str_contains($r['degs'][0]['neden'], 'TCMB aylık değişimi (%1.25)')], [[false], true]);
$tcYanlis['2026-11'] = [31.00, 1.11];
$r = TuikEndeks::coz($TUFE, $tT, $bT, $xt, '', $tcYanlis, $kira);
$eq('coz: TCMB yıllık tutmuyor → öneri', [$alan($r, 'guvenli'), str_contains($r['degs'][0]['neden'], 'TCMB yıllık değişimi (%31)')], [[false], true]);
$tcYanlis['2026-11'] = [30.09, 1.12];
$r = TuikEndeks::coz($TUFE, $tT, $bT, $xt, '', $tcYanlis, $kira);
$eq('coz: TCMB ±0,01 yuvarlama payı içinde → güvenli', $alan($r, 'guvenli'), [true]);

$r = TuikEndeks::coz($TUFE, $tT, $bT, $xt, '', $tcT, ['2026-11' => [31.50, '2026-12-03']]);
$eq('coz: kira tablosu 12 ay ortalaması tutmuyor → öneri', [$alan($r, 'guvenli'), str_contains($r['degs'][0]['neden'], 'Kira tablosundaki 12 aylık ortalama')], [[false], true]);

$sicra = $xt;
$sicra['endeks']['2026-11'] = 170.00;
$r = TuikEndeks::coz($TUFE, $tT, $bT, $sicra, '', $tcT, $kira);
$eq('coz: sıçrayan değer (+%20,8) → öneri, "Sıçrama" nedeni, aralık Dogrulayici\'ye verilir', [
    $alan($r, 'guvenli'), str_contains($r['degs'][0]['neden'], 'Sıçrama'), $r['degs'][0]['aralik'],
], [[false], true, [133.73, 161.89]]);
$ondalik = $xt;
$ondalik['endeks']['2026-11'] = 142.3312;
$r = TuikEndeks::coz($TUFE, $tT, $bT, $ondalik, '', $tcT, $kira);
$eq('coz: XLS değeri 2 ondalıklı değil → öneri', [$alan($r, 'guvenli'), str_contains($r['degs'][0]['neden'], '2 ondalıklı')], [[false], true]);
$icTutarsiz = $xt;
$icTutarsiz['oranlar']['aylik']['2026-11'] = 1.40;
$r = TuikEndeks::coz($TUFE, $tT, $bT, $icTutarsiz, '', $tcT, $kira);
$eq('coz: TÜİK XLS aylık oranı endeksle çelişiyor → öneri', [$alan($r, 'guvenli'), str_contains($r['degs'][0]['neden'], 'TÜİK XLS aylık')], [[false], true]);

$bozukTablo = $tT;
$bozukTablo['2026-05'] = 128.90;
$r = TuikEndeks::coz($TUFE, $bozukTablo, $bT, $xt, '', $tcT, $kira);
$eq('coz: tablodaki geçmiş ay XLS ile farklı → düzeltme önerisi + yeni ay öneri (süreklilik)', [
    array_map(static fn ($d) => $d['anahtar'] . '=' . Sonuc::metin($d['deger']), $r['degs']), $alan($r, 'guvenli'), str_contains($r['degs'][1]['neden'], 'Süreklilik'),
], [['2026-05=128.72', '2026-11=142.33'], [false, false], true]);

$iki = $tT;
unset($iki['2026-10']);
$r = TuikEndeks::coz($TUFE, $iki, $bT, $xt, '', $tcT, $kira + ['2026-10' => [31.23, '2026-11-03']]);
$eq('coz: cron aksamış, iki ay eksik → iki ardışık güvenli satır (TCMB iki ayı da teyit eder)', [$alan($r, 'anahtar'), $alan($r, 'deger'), $alan($r, 'guvenli')],
    [['2026-10', '2026-11'], [140.77, 142.33], [true, true]]);

$xEksik = $xt;
unset($xEksik['endeks']['2026-11']);
$r = TuikEndeks::coz($TUFE, $tT, $bT, $xEksik, '', $tcT, $kira);
$eq('coz TÜFE: yeni ay XLS\'te yok → değer YOK (türetilmez), sorun yazılır', [$r['degs'], str_contains($r['sorun'], 'yayımlandı ama endeks alınamadı')], [[], true]);
$s = TuikEndeks::sonuc($r['degs'], [], [$r['sorun']]);
$eq('sonuç (Y1): yayımlandı ama okunamadı → "güncel" DEĞİL (eksik/hata), mesajda UYARI', [
    in_array($s->durum, ['eksik', 'hata'], true), $s->durum === TuikEndeks::eksik('')->durum, str_starts_with($s->mesaj, 'UYARI:'),
], [true, true, true]);
$r = TuikEndeks::coz($TUFE, $tT, $bT, null, 'XLS değil (OLE2 imzası yok).', $tcT, $kira);
$eq('coz TÜFE: XLS bozuk → sorun (nedeni mesajda)', [$r['degs'], str_contains($r['sorun'], 'OLE2')], [[], true]);

$yEksik = $xy;
unset($yEksik['endeks']['2026-11']);
$r = TuikEndeks::coz($YIUFE, $tY, $bY, $yEksik, '', $tcU, []);
$eq('coz Yİ-ÜFE: XLS\'te Kasım yok → bülten aylık %1,31\'den TÜRETİLMİŞ öneri (asla güvenli değil), üç yol nedende', [
    $alan($r, 'deger'), $alan($r, 'guvenli'), str_contains($r['degs'][0]['neden'], 'Türetildi, kesin endeks bekleniyor'),
    str_contains($r['degs'][0]['neden'], '6077.09 / 6076.97 / 6076.85'), str_contains($r['not'], 'türetildi'), $r['sorun'],
], [[6077.09], [false], true, true, true, '']);
$r = TuikEndeks::coz($YIUFE, $tY, $bY, null, 'HTTP 500', $tcU, []);
$eq('coz Yİ-ÜFE: XLS okunamadı → yine türetilmiş öneri', [$alan($r, 'deger'), $alan($r, 'guvenli')], [[6077.09], [false]]);
$turetilmis = $tY + ['2026-11' => 6077.09];
$r = TuikEndeks::coz($YIUFE, $turetilmis, $bY, $xy, '', $tcU, []);
$eq('coz Yİ-ÜFE: türetilmiş değer tabloda, XLS\'te kesin 6076,82 çıktı → düzeltme ÖNERİSİ (TCMB ile tutarlı)', [
    $alan($r, 'anahtar'), $alan($r, 'deger'), $alan($r, 'guvenli'), str_contains($r['degs'][0]['neden'], 'kesin'), str_contains($r['degs'][0]['neden'], 'tutarlı'),
], [['2026-11'], [6076.82], [false], true, true]);
$r = TuikEndeks::coz($YIUFE, $tY + ['2026-11' => 6076.82], $bY, $xy, '', null, []);
$eq('coz: tablo bülten ayını içeriyor ve XLS ile aynı → değişiklik yok, sorun yok', [$r['degs'], $r['sorun'], str_contains($r['not'], 'güncel')], [[], '', true]);

// Başlık değişmiş
$bDegis = $bT;
foreach ($bDegis['tables'] as &$t) {
    $t['title'] = str_replace('Tüketici fiyat endeksi ve değişim oranları', 'TÜFE ve değişim oranları (yeni)', $t['title']);
}
unset($t);
$eq('xls adresi: başlığa göre seçilir; başlık değişmişse hata; kötü adres reddedilir', [
    str_starts_with(TuikEndeks::xlsAdres($bT, TuikEndeks::SERILER[$TUFE]['xls']), 'https://veriportali.tuik.gov.tr/api/tr/data/downloads?t=t&pid=58299&p='),
    str_contains($hata(static fn () => TuikEndeks::xlsAdres($bDegis, TuikEndeks::SERILER[$TUFE]['xls'])), 'başlık değişmiş'),
    str_contains($hata(static function () use ($bT) {
        $b = $bT;
        $b['tables'][4]['url'] = 'https://kotu.example/x.xls';
        return TuikEndeks::xlsAdres($b, TuikEndeks::SERILER['enflasyon_tufe_tablosu']['xls']);
    }), 'beklenen biçimde değil'),
    (new Istemci())->dogrula(TuikEndeks::TCMB_TUFE_URL), (new Istemci())->dogrula(TuikEndeks::TCMB_UFE_URL),
], [true, true, true, 'tcmb.gov.tr', 'tcmb.gov.tr']);

// ------------------------------------------------------------------ 4) Kayıt, sözleşme, migration 0080
KaynakKaydi::ayarla(null);
$k = KaynakKaydi::bul('tuik_endeks');
(require dirname(__DIR__, 2) . '/database/migrations/0080_tuik_endeks_kaynagi.php')['up']($db);
$yon = new Yonetici();
$eq('kayıt: tuik_endeks bulunur, Biff8Okuyucu kaynak değil; parametre ve araçlar var; 0080: TÜİK aktif+otomatik, EVDS pasif', [
    $k instanceof TuikEndeks, count(array_filter(KaynakKaydi::hepsi(), static fn ($x) => $x instanceof Biff8Okuyucu)), $k?->otomatikUygunMu(),
    array_values(array_filter($k?->parametreler() ?? [], static fn ($p) => (new Depo())->tanim($p) === null)),
    array_values(array_filter($k?->araclar() ?? [], static fn ($s) => Tools::bySlug($s) === null)),
    $yon->kaynakAyar('tuik_endeks')['aktif'], $yon->kaynakAyar('tuik_endeks')['otomatik_uygula'], $yon->kaynakAyar('tcmb_evds_endeks')['aktif'],
], [true, 0, true, [], [], true, true, false]);

// ------------------------------------------------------------------ 5) Uçtan uca (sahte istemci + Yonetici)
$sahte = static function (array $harita): Istemci {
    return new class ($harita) extends Istemci {
        public array $cagrilar = [];

        public function __construct(public array $harita)
        {
        }

        protected function gonder(string $url, array $basliklar, int $zamanAsimi): Yanit
        {
            $this->cagrilar[] = $url;
            $y = $this->harita[$url] ?? null;
            if ($y === null) {
                throw new IstemciHatasi('Fikstür yok: ' . $url);
            }
            return is_callable($y) ? $y($url, $basliklar) : $y;
        }
    };
};
$xlsT = TuikEndeks::xlsAdres($bT, TuikEndeks::SERILER[$TUFE]['xls']);
$xlsY = TuikEndeks::xlsAdres($bY, TuikEndeks::SERILER[$YIUFE]['xls']);
$harita = [
    TuikBulten::LISTE_URL => new Yanit(200, $oku('liste.json')),
    TuikBulten::BULTEN_URL . '58299' => new Yanit(200, $oku('tufe_bulten_kasim.json')),
    TuikBulten::BULTEN_URL . '58036' => new Yanit(200, $oku('yiufe_bulten_kasim.json')),
    $xlsT => new Yanit(200, $tufeXls, ['content-type' => 'application/vnd.ms-excel']),
    $xlsY => new Yanit(200, $yiufeXls, ['content-type' => 'application/vnd.ms-excel']),
    TuikEndeks::TCMB_TUFE_URL => new Yanit(200, $oku('tcmb_tufe.html')),
    TuikEndeks::TCMB_UFE_URL => new Yanit(200, $oku('tcmb_ufe.html')),
];
$ayarOku = static fn (string $k): ?string => ($v = $db->value("SELECT svalue FROM settings WHERE sgroup = 'parametreler' AND skey = ?", [$k])) === false || $v === null ? null : (string) $v;
$ayarYaz = static function (string $k, string $v) use ($db): void {
    $db->update('settings', ['svalue' => $v], "sgroup = 'parametreler' AND skey = :k", ['k' => $k]);
    Depo::onbellekTemizle();
};
$korunan = [$TUFE, $YIUFE, 'kira_artis_tablosu'];
$onceki = array_combine($korunan, array_map($ayarOku, $korunan));
$pvOnceki = $db->fetchAll('SELECT * FROM param_values WHERE skey IN (?, ?, ?)', $korunan);
$bugun = '2026-12-05';
try {
    $tamT = json_decode((string) $onceki[$TUFE], true) ?: [];
    $tamY = json_decode((string) $onceki[$YIUFE], true) ?: [];
    // Test tabloları: mevcut tablo (2026-11 hariç) + son 34 ay XLS'teki resmî değerler (test veritabanı eski olabilir)
    $yaz = static function (array $mevcut, array $xls) use ($tabloYap): string {
        $t = array_filter($mevcut, static fn ($k) => strcmp((string) $k, '2026-11') < 0, ARRAY_FILTER_USE_KEY);
        $t = $tabloYap($xls, '2024-01', '2026-10') + $t;
        ksort($t);
        return (string) json_encode($t);
    };
    $ayarYaz($TUFE, $yaz($tamT, $xt['endeks']));
    $ayarYaz($YIUFE, $yaz($tamY, $xy['endeks']));
    $kiraT = json_decode((string) $onceki['kira_artis_tablosu'], true) ?: [];
    unset($kiraT['2026-11']);
    $ayarYaz('kira_artis_tablosu', (string) json_encode($kiraT));

    $h = $sahte($harita);
    $y = new Yonetici($h, [new TuikEndeks($bugun)], null, $bugun);
    $r = $y->sorgula('tuik_endeks', false, 'panel', 0);
    $eq('uçtan uca: Kasım TÜFE 142,33 + Yİ-ÜFE 6076,82 → iki güvenli öneri; istekler yalnız TÜİK/TCMB, 7 istek', [
        $r['durum'], array_column($r['degisiklikler'], 'param'), array_column($r['degisiklikler'], 'yeni'), array_column($r['degisiklikler'], 'guvenli'),
        array_values(array_unique(array_map(static fn ($u) => Istemci::izinliKok((string) parse_url($u, PHP_URL_HOST)), $h->cagrilar))), count($h->cagrilar),
    ], ['guncelleme_var', [$TUFE, $YIUFE], ['142.33', '6076.82'], [true, true], ['tuik.gov.tr', 'tcmb.gov.tr'], 7]);
    $y->oneriReddet($r['gecmis_id'], 0);

    // cron + otomatik_uygula: güvenli değişiklikler uygulanır, sonra geri alınır
    $r = $y->sorgula('tuik_endeks', true, 'cron', 0);
    $tabloSimdi = json_decode(Tax::get($TUFE), true);
    $eq('uçtan uca cron: otomatik uygulandı (TÜFE 2026-11 = 142,33 tabloda)', [$r['uygulandi'], $tabloSimdi['2026-11'] ?? null, json_decode(Tax::get($YIUFE), true)['2026-11'] ?? null],
        [true, 142.33, 6076.82]);
    $y->geriAl($r['gecmis_id'], 0);
    $eq('uçtan uca: geri alma tabloyu eski hâline getirir', array_key_exists('2026-11', json_decode(Tax::get($TUFE), true)), false);

    // TÜFE XLS sunucu hatası + Yİ-ÜFE sağlam → Yİ-ÜFE ilerler, TÜFE için UYARI (sessiz değil)
    $h2 = $sahte([$xlsT => new Yanit(500, 'hata')] + $harita);
    $r = (new Yonetici($h2, [new TuikEndeks($bugun)], null, $bugun))->sorgula('tuik_endeks', false, 'panel', 0);
    $eq('uçtan uca: TÜFE XLS okunamadı, Yİ-ÜFE okundu → güncelleme var + mesajda UYARI (TÜFE)', [
        $r['durum'], array_column($r['degisiklikler'], 'param'), str_contains($r['mesaj'], 'UYARI: TÜFE Kasım 2026 yayımlandı ama endeks alınamadı'),
    ], ['guncelleme_var', [$YIUFE], true]);
    $y->oneriReddet($r['gecmis_id'], 0);

    // İkisi de okunamadı (TÜFE XLS bozuk, Yİ-ÜFE bülten başlığı listede yok) → asla "güncel" değil (Y1)
    $liste = json_decode($oku('liste.json'), true);
    foreach ($liste['data'] as &$b) {
        $b['title'] = $b['title'] === 'Yurt İçi Üretici Fiyat Endeksi' ? 'Yurt İçi Üretici Fiyat Endeksi (Yeni)' : $b['title'];
    }
    unset($b);
    $h3 = $sahte([TuikBulten::LISTE_URL => new Yanit(200, (string) json_encode($liste, JSON_UNESCAPED_UNICODE)), $xlsT => new Yanit(200, substr($tufeXls, 0, 3000))] + $harita);
    $r = (new Yonetici($h3, [new TuikEndeks($bugun)], null, $bugun))->sorgula('tuik_endeks', false, 'panel', 0);
    $eq('uçtan uca (Y1): bozuk XLS + başlık değişmiş → durum güncel DEĞİL, değişiklik yok, iki neden de mesajda', [
        $r['durum'] !== 'guncel', in_array($r['durum'], ['eksik', 'hata'], true), $r['degisiklikler'],
        str_contains($r['mesaj'], 'TÜFE Kasım 2026'), str_contains($r['mesaj'], 'başlığı bulunamadı'),
    ], [true, true, [], true, true]);
    $r = (new Yonetici($sahte([]), [new TuikEndeks($bugun)], null, $bugun))->sorgula('tuik_endeks', false, 'panel', 0);
    $eq('uçtan uca: TÜİK listesi okunamadı → hata (güncel değil)', $r['durum'] !== 'guncel', true);

    // Tablolar güncel, yayımdan 7 günden fazla geçmiş → yalnız liste + 2 bülten (XLS/TCMB isteği yok)
    $ayarYaz($TUFE, (string) json_encode(json_decode($yaz($tamT, $xt['endeks']), true) + ['2026-11' => 142.33]));
    $ayarYaz($YIUFE, (string) json_encode(json_decode($yaz($tamY, $xy['endeks']), true) + ['2026-11' => 6076.82]));
    $h4 = $sahte($harita);
    $r = (new Yonetici($h4, [new TuikEndeks('2026-12-20')], null, '2026-12-20'))->sorgula('tuik_endeks', false, 'panel', 0);
    $eq('uçtan uca: tablolar güncel (yayımdan 17 gün sonra) → güncel, 3 istek (XLS/TCMB yok)', [$r['durum'], count($h4->cagrilar)], ['guncel', 3]);
    $h5 = $sahte($harita);
    $r = (new Yonetici($h5, [new TuikEndeks('2026-12-06')], null, '2026-12-06'))->sorgula('tuik_endeks', false, 'panel', 0);
    $eq('uçtan uca: yayımdan 3 gün sonra kesinleşme denetimi → XLS indirilir, değer aynı → güncel', [$r['durum'], count($h5->cagrilar)], ['guncel', 5]);
    // Türetilmiş Yİ-ÜFE tabloda → kesin değer düzeltme önerisi
    $ayarYaz($YIUFE, (string) json_encode(json_decode($yaz($tamY, $xy['endeks']), true) + ['2026-11' => 6077.09]));
    $r = (new Yonetici($sahte($harita), [new TuikEndeks('2026-12-06')], null, '2026-12-06'))->sorgula('tuik_endeks', true, 'cron', 0);
    $eq('uçtan uca: türetilmiş 6077,09 → kesin 6076,82 düzeltmesi onaya düşer (otomatik uygulanmaz)', [
        $r['durum'], array_column($r['degisiklikler'], 'yeni'), $r['uygulandi'], $r['onay_bekliyor'], json_decode(Tax::get($YIUFE), true)['2026-11'] ?? null,
    ], ['guncelleme_var', ['6076.82'], false, true, 6077.09]);
    $y->oneriReddet($r['gecmis_id'], 0);
} finally {
    foreach ($onceki as $k => $v) {
        if ($v !== null) {
            $db->update('settings', ['svalue' => $v], "sgroup = 'parametreler' AND skey = :k", ['k' => $k]);
        }
    }
    $db->delete('param_values', 'skey IN (?, ?, ?)', $korunan);
    foreach ($pvOnceki as $row) {
        $db->insert('param_values', $row);
    }
    Depo::onbellekTemizle();
}
