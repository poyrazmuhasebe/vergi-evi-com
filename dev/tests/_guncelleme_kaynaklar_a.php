<?php
declare(strict_types=1);

/**
 * Otomatik güncelleme — A sınıfı kaynak adaptörleri (iş "OG", adaptor-a): TuikZamOrani, TcmbReeskont, TcmbKrediKarti,
 * TcmbEvdsEndeks (+ TuikBulten yardımcısı). AĞ YOK: sahte İstemci + fikstürler (devir paketi arastirma/fikstur).
 * Her kaynak için: güncel, yeni dönem var, bozuk yanıt, süreklilik ihlali → öneri; EVDS için anahtar yok ve anahtarın
 * hiçbir mesaja/geçmişe yazılmaması. Test veritabanında değiştirilen her şey sonunda geri yüklenir.
 */

use App\Core\Database;
use App\Core\Guncelleme\Depo;
use App\Core\Guncelleme\Istemci;
use App\Core\Guncelleme\IstemciHatasi;
use App\Core\Guncelleme\KaynakKaydi;
use App\Core\Guncelleme\Kaynaklar\TcmbEvdsEndeks;
use App\Core\Guncelleme\Kaynaklar\TcmbKrediKarti;
use App\Core\Guncelleme\Kaynaklar\TcmbReeskont;
use App\Core\Guncelleme\Kaynaklar\TuikBulten;
use App\Core\Guncelleme\Kaynaklar\TuikZamOrani;
use App\Core\Guncelleme\Yanit;
use App\Core\Guncelleme\Yonetici;
use App\Core\Tax;

$db = Database::instance();
if (!Yonetici::tablolarHazir()) {
    $taslak = 'ozel-gelistirme-paketi/otomatik-guncelleme/altyapi/migration.php';
    if (!is_file($taslak)) {
        $eq('og-a: migration bulunamadı', false, true);
        return;
    }
    (require $taslak)['up']($db);
}
$fx = __DIR__ . '/og-fikstur/';
$oku = static function (string $f) use ($fx, $eq): string {
    $s = @file_get_contents($fx . $f);
    if ($s === false) {
        $eq('og-a: fikstür ' . $f, false, true);
        return '';
    }
    return $s;
};

/** Sahte istemci: url => Yanit|callable; istek başlıkları kaydedilir (anahtar sızıntı denetimi için). */
$sahte = static function (array $harita): Istemci {
    return new class ($harita) extends Istemci {
        public array $cagrilar = [];
        public array $basliklar = [];

        public function __construct(public array $harita)
        {
        }

        protected function gonder(string $url, array $basliklar, int $zamanAsimi): Yanit
        {
            $this->cagrilar[] = $url;
            $this->basliklar[] = $basliklar;
            $y = $this->harita[$url] ?? null;
            if ($y === null) {
                throw new IstemciHatasi('Fikstür yok: ' . $url);
            }
            return is_callable($y) ? $y($url, $basliklar) : $y;
        }
    };
};

$listeJson = $oku('tuik_press_liste.json');
$tufeEkim = json_decode($oku('tuik_tufe_bulten_58291.json'), true)['data'] ?? [];
$yiufeEkim = json_decode($oku('tuik_yiufe_bulten_58035.json'), true)['data'] ?? [];
/** Ekim bülteninden dönem + tablo/cümle değerleri değiştirilmiş sahte bülten (yalnız test). */
$bultenYap = static function (array $b, string $donem, string $tarih, array $tablo = [], array $cumle = []): array {
    $b['period'] = $donem;
    $b['date'] = $tarih . 'T10:00:00';
    $c = str_replace('Ekim 2026', $donem, (string) $b['content']);
    foreach ($tablo as $etiket => [$eski, $yeni]) {
        $c = preg_replace('#(' . preg_quote($etiket, '#') . '</td>\s*<td[^>]*>)' . preg_quote($eski, '#') . '#u', '${1}' . $yeni, $c, 1);
    }
    foreach ($cumle as $ifade => [$eski, $yeni]) {
        $c = str_replace($ifade . ' %' . $eski, $ifade . ' %' . $yeni, $c);
    }
    $b['content'] = $c;
    return $b;
};
$ayarOku = static fn (string $k): ?string => ($v = $db->value("SELECT svalue FROM settings WHERE sgroup = 'parametreler' AND skey = ?", [$k])) === false || $v === null ? null : (string) $v;
$ayarYaz = static function (string $k, string $v) use ($db): void {
    $db->update('settings', ['svalue' => $v], "sgroup = 'parametreler' AND skey = :k", ['k' => $k]);
    Depo::onbellekTemizle();
};
$korunan = ['emeklizam_tufe_2026_1', 'memurzam_enflasyon_2026_1', 'emeklizam_tufe_2027_1', 'memurzam_enflasyon_2027_1', 'tcmb_reeskont_avans_tarihcesi', 'kredikarti_oran_tarihcesi', 'enflasyon_tufe_tablosu', 'yiufe_tablosu', 'kira_artis_tablosu'];
$onceki = [];
foreach ($korunan as $k) {
    $onceki[$k] = $ayarOku($k);
}
$pvOnceki = $db->fetchAll('SELECT * FROM param_values WHERE skey IN (' . implode(',', array_fill(0, count($korunan), '?')) . ')', $korunan);
$bugun = '2026-12-02';

try {
    // ---------------------------------------------------------------- Kayıt + yardımcı
    $eq('og-a kayıt: dört kaynak klasörden bulunur, yardımcı (TuikBulten) kaynak sayılmaz', [
        KaynakKaydi::bul('tuik_emekli_memur_zam') instanceof TuikZamOrani, KaynakKaydi::bul('tcmb_reeskont') instanceof TcmbReeskont,
        KaynakKaydi::bul('tcmb_kredikarti') instanceof TcmbKrediKarti, KaynakKaydi::bul('tcmb_evds_endeks') instanceof TcmbEvdsEndeks,
        count(array_filter(KaynakKaydi::hepsi(), static fn ($k) => $k instanceof TuikBulten)),
    ], [true, true, true, true, 0]);
    $eq('og-a bülten: tablo + cümle + previousPresses + dönem', [
        TuikBulten::tablo($tufeEkim)[TuikBulten::ARALIK] ?? null, TuikBulten::cumle($tufeEkim, 'bir önceki yılın Aralık ayına göre'),
        TuikBulten::oncekiId($tufeEkim, TuikBulten::TUFE, '2026-06'), TuikBulten::ay($tufeEkim, TuikBulten::TUFE), TuikBulten::ayAdi('2026-06'),
        TuikBulten::tablo($yiufeEkim)[TuikBulten::AYLIK] ?? null,
    ], [27.52, 27.52, '58289', '2026-10', 'Haziran 2026', 1.65]);
    $eq('og-a izin listesi: kaynak adresleri izinli (tuik/tcmb)', [
        (new Istemci())->dogrula(TcmbReeskont::URL), (new Istemci())->dogrula(TcmbKrediKarti::URL),
        (new Istemci())->dogrula(TcmbEvdsEndeks::adres($bugun)), (new Istemci())->dogrula(TuikBulten::LISTE_URL),
    ], ['tcmb.gov.tr', 'tcmb.gov.tr', 'tcmb.gov.tr', 'tuik.gov.tr']);

    // ---------------------------------------------------------------- 1) TÜİK emekli/memur zammı
    $tufeTablo = json_decode(Tax::get('enflasyon_tufe_tablosu'), true) ?: [];
    $dolu = ['emeklizam_tufe_2026_1' => '17.76', 'memurzam_enflasyon_2026_1' => '17.76'];
    $r = TuikZamOrani::coz($tufeEkim, null, $dolu, $tufeTablo);
    $eq('og-a zam: Ekim bülteni, 2026_1 dolu → güncel (değişiklik yok, istek gerekmez)', [$r->durum, $r->degisiklikler], ['guncel', []]);

    $haz27 = $bultenYap($tufeEkim, 'Haziran 2027', '2027-07-05', [ 'Bir önceki yılın Aralık ayına göre değişim oranı' => ['27,52', '15,10']],
        ['bir önceki yılın Aralık ayına göre' => ['27,52', '15,10']]);
    $bos27 = ['emeklizam_tufe_2027_1' => '', 'memurzam_enflasyon_2027_1' => ''];
    $r = TuikZamOrani::coz($haz27, $haz27, $bos27, $tufeTablo);
    $eq('og-a zam: Haziran 2027 bülteni, anahtarlar boş → iki güvenli değer (yürürlük = bülten tarihi)', [
        $r->durum, array_column($r->degisiklikler, 'param'), array_column($r->degisiklikler, 'yeni'), array_column($r->degisiklikler, 'valid_from'),
        array_column($r->degisiklikler, 'guvenli'),
    ], ['guncelleme_var', ['emeklizam_tufe_2027_1', 'memurzam_enflasyon_2027_1'], ['15.1', '15.1'], ['2027-07-05', '2027-07-05'], [true, true]]);
    $farkli = $bultenYap($tufeEkim, 'Haziran 2027', '2027-07-05', ['Bir önceki yılın Aralık ayına göre değişim oranı' => ['27,52', '15,10']],
        ['bir önceki yılın Aralık ayına göre' => ['27,52', '15,20']]);
    $r = TuikZamOrani::coz($farkli, $farkli, $bos27, $tufeTablo);
    $eq('og-a zam: tablo ≠ metin → öneri', [$r->degisiklikler[0]['guvenli'] ?? null, str_contains($r->degisiklikler[0]['neden'] ?? '', 'farklı')], [false, true]);
    $r = TuikZamOrani::coz($haz27, $haz27, ['emeklizam_tufe_2027_1' => '15.00', 'memurzam_enflasyon_2027_1' => ''], $tufeTablo);
    $eq('og-a zam: mevcut dolu değer farklı → o anahtar öneri', array_column($r->degisiklikler, 'guvenli'), [false, true]);
    $bozuk = $haz27;
    $bozuk['content'] = '<p>tablo yok</p>';
    $eq('og-a zam: bozuk bülten (değer yok) → hata, uydurma yok', TuikZamOrani::coz($bozuk, $bozuk, $bos27, $tufeTablo)->durum, 'hata');
    $r = TuikZamOrani::coz($haz27, $haz27, ['emeklizam_tufe_2027_1' => null, 'memurzam_enflasyon_2027_1' => null], $tufeTablo);
    $eq('og-a zam: yılın anahtarı tanımlı değil → değişiklik yok, mesajda öneri (yeni parametre yaratılmaz)',
        [$r->durum, $r->degisiklikler, str_contains($r->mesaj, 'Öneri: emeklizam_tufe_2027_1, memurzam_enflasyon_2027_1')], ['guncel', [], true]);
    $ara26 = $bultenYap($tufeEkim, 'Aralık 2026', '2027-01-05');
    $tt = $tufeTablo + ['2026-12' => 152.50];
    $ikinci = App\Core\Guncelleme\Sonuc::sayi(round((152.50 / (float) ($tufeTablo['2026-06'] ?? 1) - 1) * 100, 2));
    $r = TuikZamOrani::coz($ara26, null, $dolu + ['emeklizam_tufe_2026_2' => '', 'memurzam_enflasyon_2026_2' => ''], $tt);
    $eq('og-a zam: Aralık bülteni → _2 türetilir (Aralık/Haziran), YALNIZ öneri', [
        array_column($r->degisiklikler, 'param'), array_column($r->degisiklikler, 'yeni'), array_column($r->degisiklikler, 'guvenli'),
        $r->degisiklikler[0]['valid_from'] ?? null,
    ], [['emeklizam_tufe_2026_2', 'memurzam_enflasyon_2026_2'], [$ikinci, $ikinci], [false, false], '2027-01-05']);
    $r = TuikZamOrani::coz($ara26, null, $dolu + ['emeklizam_tufe_2026_2' => '', 'memurzam_enflasyon_2026_2' => ''], $tufeTablo);
    $eq('og-a zam: Aralık endeksi tabloda yoksa _2 üretilmez (bilgi)', [$r->degisiklikler, str_contains($r->mesaj, 'Aralık 2026 endeksi yok')], [[], true]);

    // Uçtan uca (Yonetici + test DB): en güncel bülten Ekim 2027, 2027_1 boş → Haziran 2027 bülteni previousPresses'ten istenir
    $ekim27 = $bultenYap($tufeEkim, 'Ekim 2027', '2027-11-03');
    $ekim27['previousPresses'] = [['title' => 'Tüketici Fiyat Endeksi', 'period' => 'Haziran 2027', 'url' => '/tr/press/58289']];
    $h = $sahte([
        TuikBulten::LISTE_URL => new Yanit(200, $listeJson),
        TuikBulten::BULTEN_URL . '58291' => new Yanit(200, (string) json_encode(['data' => $ekim27], JSON_UNESCAPED_UNICODE)),
        TuikBulten::BULTEN_URL . '58289' => new Yanit(200, (string) json_encode(['data' => $haz27], JSON_UNESCAPED_UNICODE)),
    ]);
    $y = new Yonetici($h, [new TuikZamOrani()], null, '2027-11-04');
    $r = $y->sorgula('tuik_emekli_memur_zam', true, 'panel', 0);
    // Yıla bağlı anahtar (…_YYYY_1): Site Ayarları temel değerine yazılır (dönemli kayıt değil; yıl devrinde görünmez olmasın — denetim MAJOR-1)
    $eq('og-a zam uçtan uca: Haziran bülteni bulunur, boş anahtarlara temel değer olarak yazılır (X-Requested-With başlığıyla)', [
        $r['durum'], $r['uygulandi'], array_column($r['degisiklikler'], 'param'), array_column($r['degisiklikler'], 'yeni'),
        $db->value("SELECT svalue FROM settings WHERE skey = 'emeklizam_tufe_2027_1'"),
        (int) $db->value("SELECT COUNT(*) FROM param_values WHERE skey IN ('emeklizam_tufe_2027_1', 'memurzam_enflasyon_2027_1')"), $h->cagrilar[2] ?? null,
        $h->basliklar[0]['X-Requested-With'] ?? null, str_contains($r['degisiklikler'][0]['not'] ?? '', 'Site Ayarları'),
    ], ['guncelleme_var', true, ['emeklizam_tufe_2027_1', 'memurzam_enflasyon_2027_1'], ['15.1', '15.1'], '15.1', 0, TuikBulten::BULTEN_URL . '58289', 'XMLHttpRequest', true]);
    $y->geriAl($r['gecmis_id'], 0);
    $eq('og-a zam: geri al → temel değer yeniden boş', [(string) $db->value("SELECT svalue FROM settings WHERE skey = 'emeklizam_tufe_2027_1'"),
        (string) $db->value("SELECT svalue FROM settings WHERE skey = 'memurzam_enflasyon_2027_1'")], ['', '']);
    $r = (new Yonetici($sahte([TuikBulten::LISTE_URL => new Yanit(200, $listeJson), TuikBulten::BULTEN_URL . '58291' => new Yanit(200, '{bozuk')]), [new TuikZamOrani()], null, $bugun))
        ->sorgula('tuik_emekli_memur_zam', true, 'panel', 0);
    $eq('og-a zam: bozuk JSON yanıt → hata, hiçbir şey değişmez', [$r['durum'], $r['uygulandi']], ['hata', false]);

    // ---------------------------------------------------------------- 2) TCMB reeskont/avans
    $reHtml = $oku('tcmb_reeskont.html');
    $reMevcut = json_decode((string) $onceki['tcmb_reeskont_avans_tarihcesi'], true) ?: [];
    $ekSatir = static fn (string $html, string $t, string $r, string $a): string => preg_replace('#(\s*</tbody>\s*</table>)#u',
        "\n<tr><td>$t</td><td>$r</td><td>&nbsp; $a</td></tr>$1", $html, 1);
    $r = TcmbReeskont::coz($reHtml, $reMevcut, $bugun);
    $eq('og-a reeskont: fikstür = tarihçe (16 satır birebir) → güncel', [$r->durum, count(TcmbReeskont::ayristir($reHtml) ?? []), $r->degisiklikler], ['guncel', 51, []]);
    $yeni = $ekSatir($reHtml, '13.12.2026', '37,50', '38,50');
    $r = TcmbReeskont::coz($yeni, $reMevcut, $bugun);
    $eq('og-a reeskont: yeni yürürlük satırı → tek güvenli satır', [$r->durum, count($r->degisiklikler), $r->degisiklikler[0]['deger'] ?? null, $r->degisiklikler[0]['guvenli'] ?? null],
        ['guncelleme_var', 1, ['2026-12-13', 37.5, 38.5], true]);
    $ihlal = str_replace('<td style="text-align: center;">41,25</td>', '<td style="text-align: center;">41,50</td>', $yeni);
    $r = TcmbReeskont::coz($ihlal, $reMevcut, $bugun);
    $eq('og-a reeskont: eski satır farklı (süreklilik ihlali) → eski + yeni satır öneri', [
        array_column($r->degisiklikler, 'anahtar'), array_column($r->degisiklikler, 'guvenli'), str_contains($r->degisiklikler[1]['neden'] ?? '', 'Süreklilik'),
    ], [['2025-09-17', '2026-12-13'], [false, false], true]);
    $r = TcmbReeskont::coz($ekSatir($reHtml, '13.12.2026', '39,50', '38,50'), $reMevcut, $bugun);
    $eq('og-a reeskont: avans < reeskont → öneri', $r->degisiklikler[0]['guvenli'] ?? null, false);
    $eq('og-a reeskont: bozuk yanıt (başlık değişmiş / tablo yok / satır bozuk) → hata', [
        TcmbReeskont::coz(str_replace('Yürürlük Tarihi', 'Tarih', $reHtml), $reMevcut, $bugun)->durum, TcmbReeskont::coz('<html>bakım</html>', $reMevcut, $bugun)->durum,
        TcmbReeskont::coz($ekSatir($reHtml, '2026/12/13', '37,50', '38,50'), $reMevcut, $bugun)->durum,
    ], ['hata', 'hata', 'hata']);
    // Uçtan uca: uygula=true → biçim korunarak eklenir, geri alınır
    $y = new Yonetici($sahte([TcmbReeskont::URL => new Yanit(200, $yeni)]), [new TcmbReeskont()], null, $bugun);
    $r = $y->sorgula('tcmb_reeskont', true, 'panel', 0);
    $sonra = (string) $ayarOku('tcmb_reeskont_avans_tarihcesi');
    $eq('og-a reeskont uçtan uca: güvenli yeni satır uygulanır, sona eklenir; ikinci sorgu güncel', [
        $r['uygulandi'], substr($sonra, -79), $y->sorgula('tcmb_reeskont', true, 'panel', 0)['durum'],
    ], [true, '["2025-09-17",41.25,42.25],["2025-12-20",38.75,39.75],["2026-12-13",37.5,38.5]]', 'guncel']);
    $y->geriAl($r['gecmis_id'], 0);
    $eq('og-a reeskont: geri al → tarihçe aynen döner', $ayarOku('tcmb_reeskont_avans_tarihcesi'), $onceki['tcmb_reeskont_avans_tarihcesi']);

    // ---------------------------------------------------------------- 3) TCMB kredi kartı azami faiz
    $kkHtml = $oku('tcmb_kredikarti.html');
    $kkMevcut = json_decode((string) $onceki['kredikarti_oran_tarihcesi'], true) ?: [];
    $kkSatir = static fn (string $t, array $o): string => '<tr><td>' . $t . '</td><td>2,90</td>' . implode('', array_map(static fn ($x) => '<td>' . $x . '</td>', $o))
        . '<td>4,00</td><td>4,30</td><td>2,80</td><td>3,10</td></tr>';
    $kkEkle = static function (string $html, string $satir): string {
        $p = strrpos(substr($html, 0, (int) strpos($html, '>1/12/2026<')), '<tr');
        return substr($html, 0, (int) $p) . $satir . substr($html, (int) $p);
    };
    $r = TcmbKrediKarti::coz($kkHtml, $kkMevcut, $bugun);
    $eq('og-a kredi kartı: fikstür ↔ sıkıştırılmış tarihçe (2 satır) → güncel; sınırlar başlıktan', [$r->durum, $r->degisiklikler, array_slice(TcmbKrediKarti::ayristir($kkHtml)['2026-12-01'] ?? [], 0, 3)],
        ['guncel', [], [30000, 180000, 3.08]]);
    $ocak = $kkEkle($kkHtml, $kkSatir('1/1/2027', ['2,95', '3,25', '3,45', '3,75', '3,95', '4,25']));
    $r = TcmbKrediKarti::coz($ocak, $kkMevcut, '2027-01-02');
    $eq('og-a kredi kartı: yeni ay, oran değişmiş → güvenli yeni satır', [$r->durum, $r->degisiklikler[0]['deger'] ?? null, $r->degisiklikler[0]['guvenli'] ?? null],
        ['guncelleme_var', ['2027-01-01', 30000, 180000, 2.95, 3.25, 3.45, 3.75, 3.95, 4.25], true]);
    $r = TcmbKrediKarti::coz($kkEkle($kkHtml, $kkSatir('1/1/2027', ['3,08', '3,38', '3,58', '3,88', '4,08', '4,38'])), $kkMevcut, '2027-01-02');
    $eq('og-a kredi kartı: yeni ay, oran aynı → satır eklenmez (sıkıştırılmış tarihçe)', [$r->durum, $r->degisiklikler], ['guncel', []]);
    $p = strpos($ocak, '>3,25<', (int) strpos($ocak, '>1/11/2026<'));
    $ihlal = substr($ocak, 0, $p) . '>3,20<' . substr($ocak, $p + 6);
    $r = TcmbKrediKarti::coz($ihlal, $kkMevcut, '2027-01-02');
    $eq('og-a kredi kartı: geçmiş ay tarihçeden farklı (süreklilik ihlali) → hepsi öneri', [array_column($r->degisiklikler, 'anahtar'), array_column($r->degisiklikler, 'guvenli')],
        [['2026-11-01', '2027-01-01'], [false, false]]);
    $r = TcmbKrediKarti::coz($kkEkle($kkHtml, $kkSatir('1/1/2027', ['2,95', '3,35', '3,45', '3,75', '3,95', '4,25'])), $kkMevcut, '2027-01-02');
    $eq('og-a kredi kartı: gecikme − akdi ≠ 0,30 → öneri', [$r->degisiklikler[0]['guvenli'] ?? null, str_contains($r->degisiklikler[0]['neden'] ?? '', '0,30')], [false, true]);
    $eq('og-a kredi kartı: bozuk yanıt (dilim başlığı yok / oran biçimi bozuk / tablo yok) → hata', [
        TcmbKrediKarti::coz(str_replace('30.000 TL altında', 'Alt dilim', $kkHtml), $kkMevcut, $bugun)->durum,
        TcmbKrediKarti::coz($kkEkle($kkHtml, $kkSatir('1/1/2027', ['2.95', '3,25', '3,45', '3,75', '3,95', '4,25'])), $kkMevcut, $bugun)->durum,
        TcmbKrediKarti::coz('', $kkMevcut, $bugun)->durum,
    ], ['hata', 'hata', 'hata']);
    $y = new Yonetici($sahte([TcmbKrediKarti::URL => new Yanit(200, $ocak)]), [new TcmbKrediKarti()], null, '2027-01-02');
    $r = $y->sorgula('tcmb_kredikarti', false, 'panel', 0);
    $eq('og-a kredi kartı uçtan uca: Dogrulayici + panel doğrulamasından geçer, uygula=false → öneri', [$r['durum'], $r['onay_bekliyor'], $r['degisiklikler'][0]['guvenli'] ?? null, $ayarOku('kredikarti_oran_tarihcesi') === $onceki['kredikarti_oran_tarihcesi']],
        ['guncelleme_var', true, true, true]);
    $y->oneriReddet($r['gecmis_id'], 0);

    // ---------------------------------------------------------------- 4) TCMB EVDS endeksleri
    $tablolar = ['enflasyon_tufe_tablosu' => $tufeTablo, 'yiufe_tablosu' => json_decode(Tax::get('yiufe_tablosu'), true) ?: []];
    $kira = json_decode(Tax::get('kira_artis_tablosu'), true) ?: [];
    $tufeKasim = $bultenYap($tufeEkim, 'Kasım 2026', '2026-12-03', ['Bir önceki aya göre değişim oranı' => ['2,58', '1,94']]);
    $yiufeKasim = $bultenYap($yiufeEkim, 'Kasım 2026', '2026-12-03', ['Bir önceki aya göre değişim oranı' => ['1,65', '1,36']]);
    $evdsYap = static function (array $ek = [], array $degis = []) use ($tablolar): array {
        $items = [];
        foreach (array_keys($tablolar['enflasyon_tufe_tablosu']) as $ay) {
            if ($ay < '2025-01') {
                continue;
            }
            [$yil, $a] = explode('-', (string) $ay);
            $items[$ay] = ['Tarih' => $yil . '-' . (int) $a, 'TP_TUKFIY2025_GENEL' => number_format((float) $tablolar['enflasyon_tufe_tablosu'][$ay], 2, '.', ''),
                'TP_TUFE1YI_T1' => isset($tablolar['yiufe_tablosu'][$ay]) ? number_format((float) $tablolar['yiufe_tablosu'][$ay], 2, '.', '') : null];
        }
        foreach ($ek + $degis as $ay => [$t, $u]) {
            [$yil, $a] = explode('-', $ay);
            $items[$ay] = ['Tarih' => $yil . '-' . (int) $a, 'TP_TUKFIY2025_GENEL' => $t, 'TP_TUFE1YI_T1' => $u];
        }
        ksort($items);
        return ['totalCount' => count($items), 'items' => array_values($items)];
    };
    $r = TcmbEvdsEndeks::coz($evdsYap(), $tablolar, $kira, []);
    $eq('og-a evds: EVDS = tablolar (son 12 ay, 2 ondalık) → güncel', [$r->durum, $r->degisiklikler], ['guncel', []]);
    $kasim = ['2026-11' => ['143.50', '6080.00']];
    $r = TcmbEvdsEndeks::coz($evdsYap($kasim), $tablolar, $kira, ['enflasyon_tufe_tablosu' => $tufeKasim, 'yiufe_tablosu' => $yiufeKasim]);
    $eq('og-a evds: yeni ay + TÜİK aylık değişimi tutuyor → iki güvenli satır', [
        $r->durum, array_column($r->degisiklikler, 'param'), array_column($r->degisiklikler, 'anahtar'), array_column($r->degisiklikler, 'deger'), array_column($r->degisiklikler, 'guvenli'),
    ], ['guncelleme_var', ['enflasyon_tufe_tablosu', 'yiufe_tablosu'], ['2026-11', '2026-11'], [143.5, 6080.0], [true, true]]);
    $r = TcmbEvdsEndeks::coz($evdsYap($kasim), $tablolar, $kira, []);
    $eq('og-a evds: çapraz denetim yapılamazsa öneri', [array_column($r->degisiklikler, 'guvenli'), str_contains($r->degisiklikler[0]['neden'] ?? '', 'çapraz')], [[false, false], true]);
    $r = TcmbEvdsEndeks::coz($evdsYap(['2026-11' => ['143.50', '6080.00']]), $tablolar, $kira,
        ['enflasyon_tufe_tablosu' => $bultenYap($tufeEkim, 'Kasım 2026', '2026-12-03', ['Bir önceki aya göre değişim oranı' => ['2,58', '2,10']]), 'yiufe_tablosu' => $yiufeKasim]);
    $eq('og-a evds: bülten aylık değişimi uyuşmuyor → o seri öneri', array_column($r->degisiklikler, 'guvenli'), [false, true]);
    $kiraKasim = $kira + ['2026-11' => [99.99, '2026-12-03']];
    $r = TcmbEvdsEndeks::coz($evdsYap($kasim), $tablolar, $kiraKasim, ['enflasyon_tufe_tablosu' => $tufeKasim, 'yiufe_tablosu' => $yiufeKasim]);
    $eq('og-a evds: kira tablosuyla (12 aylık ortalama) tutarsız → TÜFE öneri', [$r->degisiklikler[0]['guvenli'] ?? null, str_contains($r->degisiklikler[0]['neden'] ?? '', 'Kira')], [false, true]);
    $r = TcmbEvdsEndeks::coz($evdsYap($kasim, ['2026-05' => ['128.90', '5454.58']]), $tablolar, $kira, ['enflasyon_tufe_tablosu' => $tufeKasim, 'yiufe_tablosu' => $yiufeKasim]);
    $eq('og-a evds: geçmiş ay EVDS ile farklı (süreklilik ihlali) → farklı satır + TÜFE yeni ay öneri, Yİ-ÜFE etkilenmez', [
        array_map(static fn ($d) => $d['param'] . ':' . $d['anahtar'], $r->degisiklikler), array_column($r->degisiklikler, 'guvenli'),
    ], [['enflasyon_tufe_tablosu:2026-05', 'enflasyon_tufe_tablosu:2026-11', 'yiufe_tablosu:2026-11'], [false, false, true]]);
    $eq('og-a evds: bozuk yanıt (items yok / sayı değil) → hata; Tarih biçimleri', [
        TcmbEvdsEndeks::coz(['status' => '403'], $tablolar)->durum, TcmbEvdsEndeks::coz($evdsYap(['2026-11' => ['abc', '6080']]), $tablolar)->durum,
        TcmbEvdsEndeks::ay('2026-1'), TcmbEvdsEndeks::ay('01-11-2026'), TcmbEvdsEndeks::ay('2026-13'),
    ], ['hata', 'hata', '2026-01', '2026-11', null]);

    // Anahtar yok → TÜİK listesinden yeni ay tespiti. Y1: yeni ay tabloda yoksa ya da TÜİK okunamazsa ASLA "güncel" değil.
    $tuikHarita = [
        TuikBulten::LISTE_URL => new Yanit(200, $listeJson),
        TuikBulten::BULTEN_URL . '58291' => new Yanit(200, (string) json_encode(['data' => $tufeEkim], JSON_UNESCAPED_UNICODE)),
        TuikBulten::BULTEN_URL . '58035' => new Yanit(200, (string) json_encode(['data' => $yiufeEkim], JSON_UNESCAPED_UNICODE)),
    ];
    $eksikDurum = \App\Core\Guncelleme\Kaynaklar\TuikEndeks::eksik('')->durum; // 'eksik' (Yonetici tanıyorsa) ya da 'hata'
    $eksikTablo = $tablolar;
    unset($eksikTablo['enflasyon_tufe_tablosu']['2026-10']);
    $r = TcmbEvdsEndeks::anahtarsiz($sahte($tuikHarita), $eksikTablo);
    $eq('og-a evds anahtarsız (Y1): yeni ay yayımlandı, tabloda yok → eksik/hata (güncel DEĞİL), değişiklik yok, mesajda ay', [
        $r->durum, $r->degisiklikler, str_contains($r->mesaj, 'anahtarı girilmemiş'), str_contains($r->mesaj, 'TÜFE Ekim 2026'), str_contains($r->mesaj, 'Yİ-ÜFE Ekim'),
    ], [$eksikDurum, [], true, true, false]);
    $r = TcmbEvdsEndeks::anahtarsiz($sahte([]), $tablolar);
    $eq('og-a evds anahtarsız (Y1): TÜİK de okunamazsa güncel DEĞİL', [$r->durum, str_contains($r->mesaj, 'okunamadı')], [$eksikDurum, true]);
    $r = TcmbEvdsEndeks::anahtarsiz($sahte($tuikHarita), $tablolar);
    $eq('og-a evds anahtarsız: tablolar bültenlerle aynı ayda → güncel', [$r->durum, str_contains($r->mesaj, 'tablolar güncel')], ['guncel', true]);
    $hBos = $sahte($tuikHarita);
    $y = new Yonetici($hBos, [new TcmbEvdsEndeks(static fn () => '')], null, $bugun);
    $r = $y->sorgula('tcmb_evds_endeks', false, 'panel', 0);
    $eq('og-a evds anahtarsız uçtan uca: durum ≠ hata, EVDS\'ye istek yok', [$r['durum'] !== 'hata', count(array_filter($hBos->cagrilar, static fn ($u) => str_contains($u, 'evds')))], [true, 0]);

    // Anahtar var: başlıkta gönderilir, adreste/mesajda/geçmişte YOK
    $anahtar = 'GizliTestAnahtari987';
    $evdsUrl = TcmbEvdsEndeks::adres(date('Y-m-d'));
    $hk = $sahte($tuikHarita + [$evdsUrl => new Yanit(200, (string) json_encode($evdsYap($kasim)))]);
    $hk->harita[TuikBulten::BULTEN_URL . '58291'] = new Yanit(200, (string) json_encode(['data' => $tufeKasim], JSON_UNESCAPED_UNICODE));
    $hk->harita[TuikBulten::BULTEN_URL . '58035'] = new Yanit(200, (string) json_encode(['data' => $yiufeKasim], JSON_UNESCAPED_UNICODE));
    $y = new Yonetici($hk, [new TcmbEvdsEndeks(static fn () => $anahtar)], null, $bugun);
    $r = $y->sorgula('tcmb_evds_endeks', false, 'panel', 0);
    $eq('og-a evds uçtan uca: anahtar yalnız "key" başlığında; yeni ay güvenli öneri; geçmişte anahtar yok', [
        $r['durum'], array_column($r['degisiklikler'], 'guvenli'), $hk->basliklar[0]['key'] ?? null, str_contains($hk->cagrilar[0], $anahtar),
        str_contains((string) json_encode($r), $anahtar),
        (int) $db->value('SELECT COUNT(*) FROM guncelleme_gecmis WHERE mesaj LIKE ? OR degisiklikler LIKE ?', ['%' . $anahtar . '%', '%' . $anahtar . '%']),
    ], ['guncelleme_var', [true, true], $anahtar, false, false, 0]);
    $y->oneriReddet($r['gecmis_id'], 0);
    $y = new Yonetici($sahte([$evdsUrl => new Yanit(403, '{"status":"403","message":"Required request header \'key\' is not present"}')]), [new TcmbEvdsEndeks(static fn () => $anahtar)], null, $bugun);
    $r = $y->sorgula('tcmb_evds_endeks', false, 'panel', 0);
    $eq('og-a evds: anahtar reddedilirse hata mesajı anahtarı içermez', [$r['durum'], str_contains($r['mesaj'], 'anahtar'), str_contains((string) json_encode($r), $anahtar),
        (int) $db->value('SELECT COUNT(*) FROM guncelleme_gecmis WHERE mesaj LIKE ? OR degisiklikler LIKE ?', ['%' . $anahtar . '%', '%' . $anahtar . '%'])], ['hata', true, false, 0]);
    $r = (new Yonetici($sahte([]), [new TcmbEvdsEndeks(static fn () => "ab\ncd")], null, $bugun))->sorgula('tcmb_evds_endeks', false, 'panel', 0);
    $eq('og-a evds: geçersiz biçimli anahtar → istek yapılmadan hata', $r['durum'], 'hata');
} finally {
    foreach ($onceki as $k => $v) {
        if ($v !== null) {
            $db->update('settings', ['svalue' => $v], "sgroup = 'parametreler' AND skey = :k", ['k' => $k]);
        }
    }
    $db->delete('param_values', 'skey IN (' . implode(',', array_fill(0, count($korunan), '?')) . ')', $korunan);
    foreach ($pvOnceki as $row) {
        $db->insert('param_values', $row);
    }
    Depo::onbellekTemizle();
}
