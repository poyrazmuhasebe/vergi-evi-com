<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Formul\Hata;
use App\Core\Formul\Tanim;
use App\Core\Request;
use App\Core\Tools;

/**
 * Yönetim → Hesaplama formülleri (izin 'formul': tam yönetici ve Hesaplama sorumlusu rolü). Araçların hesap tanımları (girdiler, doğrulamalar, adımlar,
 * çıktılar, tablolar, test vakaları) güvenli formül dilinde düzenlenir (docs/panel/formul-sistemi.md).
 * Akış: düzenle → "Dene" (testler + yayındaki sürümle karşılaştırma) → "Kaydet" = yeni taslak sürüm (sonuç değişiyorsa
 * ya da test başarısızsa açık onay gerekir) → "Yayına al" (yalnız tüm testler geçerse) → geçmişten tek tıkla geri al.
 * Her işlem audit_log'a yazılır. Formül sunucuda kod çalıştıramaz: yorumlayıcı yalnız beyaz listedeki işlemleri bilir.
 */
final class FormulController extends AdminController
{
    public function index(Request $req): void
    {
        $this->requirePermission('formul');
        $hata = null;
        $formuller = [];
        try {
            $formuller = Depo::hepsi();
        } catch (\Throwable) {
            $hata = 'Formül tabloları bulunamadı: Yönetim → Kod ile eşitle ekranından veritabanı güncellemesini (0038) uygulayın.';
        }
        $rows = [];
        foreach (Tools::all() as $t) {
            $m = (string) ($t['module'] ?? '');
            if ($m === '' || Tools::manifest($m) === null) {
                continue;
            }
            $f = $formuller[$m] ?? null;
            $rows[] = [
                'modul' => $m,
                'ad' => (string) $t['name'],
                'aktif' => (int) $t['is_active'] === 1,
                'yayinda' => $f && $f['yayindaki_surum'] !== null ? (int) $f['yayindaki_surum'] : null,
                'son' => $f ? (int) $f['son_surum'] : null,
                'kodda' => Arac::kodTanimi($m) !== null,
            ];
        }
        usort($rows, static fn ($a, $b) => [$a['yayinda'] === null, $a['son'] === null, !$a['kodda'], $a['ad']] <=> [$b['yayinda'] === null, $b['son'] === null, !$b['kodda'], $b['ad']]);
        $this->view('admin/formul/index', ['rows' => $rows, 'hata' => $hata]);
    }

    /** Düzenleyici: ?surum=N o sürümü, yoksa son kaydedilen sürümü, o da yoksa koddaki ilk tanımı açar. */
    public function edit(Request $req, string $modul): void
    {
        $this->requirePermission('formul');
        $tool = $this->tool($modul);
        $f = Depo::formul($modul);
        $kaynak = null;
        $acilan = null;
        if ($f) {
            $s = $req->int('surum') > 0 ? Depo::surum((int) $f['id'], $req->int('surum')) : Depo::sonSurum((int) $f['id']);
            if ($s) {
                $kaynak = json_decode((string) $s['tanim'], true);
                $acilan = (int) $s['surum_no'];
            }
        }
        $kaynak = is_array($kaynak) ? $kaynak : (Arac::kodTanimi($modul) ?? self::bosTanim());
        $ek = ['acilan' => $acilan];
        // Yayına alma reddedildiyse (?red=1): açılan sürümün testleri yeniden çalıştırılıp hangi testin neden kaldığı gösterilir
        if ($req->int('red') === 1 && $acilan !== null) {
            try {
                $d = Tanim::derle($kaynak, Arac::izinliParametreler());
                $ek += ['testler' => array_merge(Tanim::testler($d, [Arac::class, 'paramOku']), Arac::tabanTestleri($modul, $d)), 'yayinRed' => true];
            } catch (Hata $e) {
                $ek += ['hatalar' => explode("\n", $e->getMessage())];
            }
        }
        $this->render($tool, $f, $kaynak, $ek);
    }

    /** POST: islem = dene | kaydet. Kayıt her zaman yeni (taslak) sürümdür; yayındaki sürüm değişmez. */
    public function save(Request $req, string $modul): void
    {
        $this->requirePermission('formul');
        ini_set('display_errors', '0'); // olası ölümcül hatada yol/iz ekrana basılmaz (günlüğe yazılır)
        $tool = $this->tool($modul);
        $f = Depo::formul($modul);
        $islem = $req->str('islem') === 'kaydet' ? 'kaydet' : 'dene';
        // Boyut koruması: tüm form alanlarının toplamı en çok 100 KB (ayrıştırmadan ve bellekte çoğaltmadan önce)
        $toplam = 0;
        array_walk_recursive($_POST, static function ($v) use (&$toplam): void {
            $toplam += is_string($v) ? strlen($v) : 0;
        });
        if ($toplam > Tanim::MAKS_JSON + 4096) {
            $this->flash('error', 'Gönderilen tanım çok büyük (en çok 100 KB).');
            $this->redirect(admin_path('formuller/' . $modul));
        }
        // Alan kipinde formun son alanı (form_tamam) gelmediyse PHP max_input_vars sınırı formu kesmiştir: eksik tanım kaydedilmez
        if ($req->str('kip') !== 'json' && !isset($_POST['form_tamam'])) {
            $this->flash('error', 'Form sunucuya eksik ulaştı (alan sayısı sunucunun max_input_vars sınırını aşmış olabilir: '
                . (int) ini_get('max_input_vars') . '). Hiçbir şey kaydedilmedi; tanımı "JSON olarak düzenle" bölümünden kaydedin.');
            $this->redirect(admin_path('formuller/' . $modul));
        }
        [$ham, $girisHatasi] = $req->str('kip') === 'json' ? self::jsondan($req->str('tanim_json')) : [self::formdan($_POST), null];
        $ek = ['not' => mb_substr($req->str('not'), 0, 255), 'ornek' => $req->str('ornek')];
        if ($girisHatasi !== null) {
            $this->render($tool, $f, $ham, $ek + ['hatalar' => [$girisHatasi], 'jsonMetin' => $req->str('tanim_json')]);
            return;
        }
        try {
            $d = Tanim::derle($ham, Arac::izinliParametreler());
        } catch (Hata $e) {
            $this->render($tool, $f, strlen((string) json_encode($ham)) > Tanim::MAKS_JSON ? self::bosTanim() : $ham, $ek + ['hatalar' => explode("\n", $e->getMessage())]);
            return;
        }
        $testler = array_merge(Tanim::testler($d, [Arac::class, 'paramOku']), Arac::tabanTestleri($modul, $d));
        if ($testler === []) {
            $testler[] = ['ad' => 'Test vakası yok', 'gecti' => false, 'mesaj' => 'En az bir test vakası ekleyin; testsiz sürüm yayına alınamaz.', 'ciktilar' => null];
        }
        $eski = $this->yayindakiDerli($f);
        $karsi = self::karsilastir($d, $eski);
        $ornek = null;
        if (trim($ek['ornek']) !== '') {
            $og = json_decode($ek['ornek'], true);
            $ornek = is_array($og) && !array_is_list($og) ? self::iki($d, $eski, ['ad' => 'Örnek', 'girdi' => $og])
                : ['hata' => 'Örnek girdi bir JSON nesnesi olmalıdır, ör. {"tutar": 1000, "oran": 20}.'];
        }
        $basarisiz = count(array_filter($testler, static fn ($r) => !$r['gecti']));
        $degisen = count(array_filter($karsi, static fn ($r) => $r['farkli']));
        $ek += ['testler' => $testler, 'karsilastirma' => $karsi, 'ornekSonuc' => $ornek];
        if ($islem === 'kaydet') {
            if (($basarisiz > 0 || $degisen > 0) && $req->str('onay') !== '1') {
                $this->render($tool, $f, $d['kaynak'], $ek + ['onayGerekli' => ['basarisiz' => $basarisiz, 'degisen' => $degisen]]);
                return;
            }
            $u = Auth::user() ?? [];
            $no = Depo::yeniSurum($modul, (string) $tool['name'], $d['kaynak'], $ek['not'], $testler,
                (string) (($u['name'] ?? '') ?: ($u['username'] ?? '')), (int) ($u['id'] ?? 0));
            Audit::log('formul_kaydet', $modul . ' sürüm ' . $no . ' (' . (count($testler) - $basarisiz) . '/' . count($testler) . ' test geçti'
                . ($degisen ? ', ' . $degisen . ' test girdisinde sonuç değişti — onaylandı' : '') . ')');
            $this->flash($basarisiz ? 'error' : 'success', 'Sürüm ' . $no . ' taslak olarak kaydedildi.'
                . ($basarisiz ? ' Başarısız test olduğu için yayına alınamaz; formülü ya da test beklentisini düzeltin.' : ' Yayına almak için sürüm geçmişinden "Yayına al"ı kullanın.'));
            $this->redirect(admin_path('formuller/' . $modul) . '?surum=' . $no);
        }
        $this->render($tool, $f, $d['kaynak'], $ek);
    }

    /** Sürümü yayına alır (geri alma da budur). Testler şimdi yeniden çalıştırılır; biri bile geçmezse yayına alınmaz. */
    public function publish(Request $req, string $modul): void
    {
        $this->requirePermission('formul');
        $this->tool($modul);
        $f = Depo::formul($modul);
        $no = $req->int('surum');
        $s = $f ? Depo::surum((int) $f['id'], $no) : null;
        if (!$s) {
            $this->flash('error', 'Sürüm bulunamadı.');
            $this->redirect(admin_path('formuller/' . $modul));
        }
        try {
            $d = Tanim::derleJson((string) $s['tanim'], Arac::izinliParametreler());
            $testler = array_merge(Tanim::testler($d, [Arac::class, 'paramOku']), Arac::tabanTestleri($modul, $d));
        } catch (Hata $e) {
            Audit::log('formul_yayinla_red', $modul . ' sürüm ' . $no . ': derlenemedi');
            $this->flash('error', 'Sürüm ' . $no . ' derlenemedi; yayına alınmadı: ' . $e->getMessage());
            $this->redirect(admin_path('formuller/' . $modul) . '?surum=' . $no);
        }
        $basarisiz = array_values(array_filter($testler, static fn ($r) => !$r['gecti']));
        if (($d['kaynak']['testler'] ?? []) === []) {
            $basarisiz[] = ['ad' => 'Test vakası yok', 'mesaj' => 'testsiz sürüm yayına alınamaz'];
        }
        if ($basarisiz !== []) {
            Audit::log('formul_yayinla_red', $modul . ' sürüm ' . $no . ': ' . count($basarisiz) . ' test geçmiyor (ilki: ' . $basarisiz[0]['ad'] . ')');
            $this->flash('error', self::redMesaji($no, $basarisiz));
            $this->redirect(admin_path('formuller/' . $modul) . '?surum=' . $no . '&red=1#sonuclar');
        }
        $onceki = $f['yayindaki_surum'] !== null ? (int) $f['yayindaki_surum'] : null;
        Depo::yayinla((int) $f['id'], $no);
        Audit::log('formul_yayinla', $modul . ' sürüm ' . $no . ' yayında' . ($onceki !== null ? ' (önceki: ' . $onceki . ')' : '') . ($onceki !== null && $no < $onceki ? ' — geri alma' : ''));
        $this->flash('success', 'Sürüm ' . $no . ' yayında; araç bu formülle hesaplıyor (sunucu ve tarayıcı).');
        $this->redirect(admin_path('formuller/' . $modul));
    }

    /** Formül sistemini araç için kapatır (yayında sürüm kalmaz → koddaki hesap). */
    public function close(Request $req, string $modul): void
    {
        $this->requirePermission('formul');
        $this->tool($modul);
        $f = Depo::formul($modul);
        if ($f && $f['yayindaki_surum'] !== null) {
            Depo::kapat((int) $f['id']);
            Audit::log('formul_kapat', $modul . ' (yayındaki sürüm ' . (int) $f['yayindaki_surum'] . ' kaldırıldı; koddaki hesap)');
        }
        $this->flash('success', 'Formül yayından kaldırıldı; araç koddaki hesabı kullanıyor.');
        $this->redirect(admin_path('formuller/' . $modul));
    }

    /** Koddaki ilk tanımı (app/tools/<modul>/formul.json) yeni taslak sürüm olarak içe aktarır. */
    public function import(Request $req, string $modul): void
    {
        $this->requirePermission('formul');
        $tool = $this->tool($modul);
        $t = Arac::kodTanimi($modul);
        $izinli = Arac::izinliParametreler();
        if ($t === null) {
            $this->flash('error', 'Bu araç için kodda formül tanımı yok.');
            $this->redirect(admin_path('formuller/' . $modul));
        }
        try {
            $d = Tanim::derle($t, $izinli);
        } catch (Hata $e) {
            $this->flash('error', 'Koddaki tanım derlenemedi: ' . $e->getMessage());
            $this->redirect(admin_path('formuller/' . $modul));
        }
        $testler = Tanim::testler($d, [Arac::class, 'paramOku']);
        $u = Auth::user() ?? [];
        $no = Depo::yeniSurum($modul, (string) $tool['name'], $d['kaynak'], 'Koddan içe aktarıldı (formul.json).', $testler,
            (string) (($u['name'] ?? '') ?: ($u['username'] ?? '')), (int) ($u['id'] ?? 0));
        Audit::log('formul_ice_aktar', $modul . ' sürüm ' . $no);
        $this->flash('success', 'Koddaki tanım sürüm ' . $no . ' olarak (taslak) kaydedildi.');
        $this->redirect(admin_path('formuller/' . $modul) . '?surum=' . $no);
    }

    /** Sürüm ayrıntısı: tanım, kayıt anındaki test sonucu, yayındaki sürümle satır satır fark. */
    public function version(Request $req, string $modul, string $no): void
    {
        $this->requirePermission('formul');
        $tool = $this->tool($modul);
        $f = Depo::formul($modul);
        $s = $f && ctype_digit($no) ? Depo::surum((int) $f['id'], (int) $no) : null;
        if (!$s) {
            $this->flash('error', 'Sürüm bulunamadı.');
            $this->redirect(admin_path('formuller/' . $modul));
        }
        $y = Depo::yayindakiSurum((int) $f['id']);
        $buJ = json_decode((string) $s['tanim'], true);
        $yJ = $y ? json_decode((string) $y['tanim'], true) : null;
        $fark = Depo::fark(is_array($yJ) ? Depo::guzel($yJ) : '', is_array($buJ) ? Depo::guzel($buJ) : (string) $s['tanim']);
        $this->view('admin/formul/surum', ['tool' => $tool, 'modul' => $modul, 'surum' => $s, 'yayindaki' => $y, 'fark' => $fark,
            'testSonucu' => json_decode((string) ($s['test_sonucu'] ?? '[]'), true) ?: []]);
    }

    // ---------------------------------------------------------------- yardımcılar

    private function tool(string $modul): array
    {
        $t = preg_match('/^[a-z0-9_]{1,60}$/D', $modul) && Tools::manifest($modul) !== null ? Tools::byModule($modul) : null;
        if (!$t) {
            $this->flash('error', 'Araç bulunamadı.');
            $this->redirect(admin_path('formuller'));
        }
        return $t;
    }

    private function yayindakiDerli(?array $f): ?array
    {
        $y = $f ? Depo::yayindakiSurum((int) $f['id']) : null;
        if (!$y) {
            return null;
        }
        try {
            return Tanim::derleJson((string) $y['tanim'], Arac::izinliParametreler()) + ['_surum' => (int) $y['surum_no']];
        } catch (Hata) {
            return null;
        }
    }

    private function render(array $tool, ?array $f, array $kaynak, array $ek = []): void
    {
        $modul = (string) $tool['module'];
        $surumler = $f ? Depo::surumler((int) $f['id']) : [];
        // Tarayıcıdaki anlık denetim/test için: YALNIZ izinli (vergi/hesap) parametreler, çözülmüş değerleriyle (ham metin değil)
        $izinli = Arac::izinliParametreler();
        $param = ['izinli' => $izinli, 'deger' => (object) Arac::cozulmusParametreler($izinli)];
        $this->view('admin/formul/edit', $ek + [
            'tool' => $tool, 'modul' => $modul, 'formul' => $f, 'kaynak' => $kaynak, 'surumler' => $surumler,
            'yayinda' => $f && $f['yayindaki_surum'] !== null ? (int) $f['yayindaki_surum'] : null,
            'kodda' => Arac::kodTanimi($modul) !== null, 'param' => $param, 'islevKopyalari' => self::islevKopyalari($modul, $kaynak),
            'jsonMetin' => $ek['jsonMetin'] ?? Depo::guzel($kaynak),
        ]);
    }

    /**
     * Yayına alma reddinin nedeni (flash): kalan testlerin ilk üçü "ad — beklenen/gelen" ile; taban (kod) testi kaldıysa neden
     * panelden geçirilemediği ve yasal oranın nerede değiştirileceği açıklanır. Ayrıntılı tablo düzenleyicide (?red=1) gösterilir.
     * @param array<int, array{ad:string, mesaj:string}> $basarisiz
     */
    public static function redMesaji(int $no, array $basarisiz): string
    {
        $parca = array_map(static fn (array $r): string => $r['ad'] . ($r['mesaj'] !== '' ? ' — ' . $r['mesaj'] : ''), array_slice($basarisiz, 0, 3));
        $m = 'Sürüm ' . $no . ' yayına alınmadı: ' . count($basarisiz) . ' test geçmiyor. ' . implode(' | ', $parca)
            . (count($basarisiz) > 3 ? ' | … (tümü aşağıdaki "Test sonuçları" tablosunda)' : '') . '.';
        if (array_filter($basarisiz, static fn (array $r): bool => str_starts_with($r['ad'], 'Taban (kod):')) !== []) {
            $m .= ' "Taban (kod)" testleri koddaki formul.json\'dan gelir ve panelden değiştirilemez; yöntemi korur. Yasal oran ve süreler'
                . ' Yıllık Parametreler / Parametre dönemlerindedir: oranı orada değiştirin (taban testleri kendi oranlarını sabitler, etkilenmez).'
                . ' Hesap yöntemi gerçekten değiştiyse koddaki formul.json güncellenmelidir.';
        }
        return $m;
    }

    /**
     * Tanımdaki her işlevin (ada göre) başka formüllerdeki kopyaları: yayındaki tanım, yoksa koddaki formul.json. Ortak işlev tanımı
     * mekanizması yoktur (docs/panel/formul-sistemi.md §5); yönetici bir kopyayı değiştirince diğerlerini ayrıca güncellemelidir.
     * @return array<string, array<int, array{modul:string, ayni:bool}>> işlev adı => kopyalar
     */
    public static function islevKopyalari(string $modul, array $kaynak): array
    {
        $bu = [];
        foreach (is_array($kaynak['islevler'] ?? null) ? $kaynak['islevler'] : [] as $f) {
            if (is_array($f) && is_string($f['ad'] ?? null)) {
                $bu[$f['ad']] = self::sirali($f);
            }
        }
        if ($bu === []) {
            return [];
        }
        $yayinda = Arac::yayindakiler();
        $out = [];
        foreach (glob(APP_PATH . '/tools/*/formul.json') ?: [] as $dosya) {
            $m = basename(dirname($dosya));
            if ($m === $modul) {
                continue;
            }
            $t = $yayinda[$m]['tanim'] ?? Arac::kodTanimi($m);
            foreach (is_array($t['islevler'] ?? null) ? $t['islevler'] : [] as $f) {
                if (is_array($f) && is_string($f['ad'] ?? null) && isset($bu[$f['ad']])) {
                    $out[$f['ad']][] = ['modul' => $m, 'ayni' => self::sirali($f) === $bu[$f['ad']]];
                }
            }
        }
        return $out;
    }

    /** Karşılaştırma için: ilişkisel dizilerin anahtarları sıralanır, tam sayılar float yapılır (liste sırası korunur). */
    private static function sirali(mixed $v): mixed
    {
        if (is_int($v)) {
            return (float) $v;
        }
        if (!is_array($v)) {
            return $v;
        }
        $v = array_map([self::class, 'sirali'], $v);
        if (!array_is_list($v)) {
            ksort($v);
        }
        return $v;
    }

    private static function bosTanim(): array
    {
        return ['bicim' => 1, 'girdiler' => [['ad' => 'tutar', 'tur' => 'sayi', 'etiket' => 'Tutar']], 'dogrulamalar' => [],
            'adimlar' => [], 'ciktilar' => [['ad' => 'sonuc', 'formul' => 'tutar', 'etiket' => 'Sonuç']], 'testler' => []];
    }

    /** @return array{0: array, 1: ?string} */
    private static function jsondan(string $json): array
    {
        if (strlen($json) > Tanim::MAKS_JSON) {
            return [self::bosTanim(), 'Tanım çok büyük (en çok 100 KB).'];
        }
        $t = json_decode($json, true);
        return is_array($t) ? [$t, null] : [self::bosTanim(), 'Tanım geçerli JSON değil: ' . json_last_error_msg()];
    }

    /** Alan alan düzenleyiciden tanım: boş satırlar atlanır; tablolar ve testler JSON alanlarıdır. */
    private static function formdan(array $p): array
    {
        // Boş satır atlanır; seçim kutuları (tür, kaynak) her zaman dolu olduğundan boşluk yalnız metin alanlarına bakılarak anlaşılır
        $satirlar = static function (mixed $grup, array $alanlar, array $secimler = [], int $azami = 200): array {
            $grup = is_array($grup) ? $grup : [];
            $n = 0;
            foreach ($alanlar as $a) {
                $n = max($n, is_array($grup[$a] ?? null) ? count($grup[$a]) : 0);
            }
            $out = [];
            for ($i = 0; $i < min($n, $azami); $i++) {
                $r = [];
                foreach ($alanlar as $a) {
                    $v = $grup[$a][$i] ?? '';
                    $r[$a] = is_string($v) ? trim(str_replace("\r", '', $v)) : '';
                }
                if (implode('', array_diff_key($r, array_flip($secimler))) !== '') {
                    $out[] = $r;
                }
            }
            return $out;
        };
        $t = ['bicim' => 1];
        $aciklama = is_string($p['aciklama'] ?? null) ? trim($p['aciklama']) : '';
        if ($aciklama !== '') {
            $t['aciklama'] = $aciklama;
        }
        $t['girdiler'] = array_map(static function (array $r): array {
            $g = ['ad' => $r['ad'], 'tur' => $r['tur'] ?: 'sayi'];
            if ($r['etiket'] !== '') {
                $g['etiket'] = $r['etiket'];
            }
            if ($r['kaynak'] !== '' && $r['kaynak'] !== 'form') {
                $g['kaynak'] = $r['kaynak'];
            }
            if ($r['aciklama'] !== '') {
                $g['aciklama'] = $r['aciklama'];
            }
            if ($g['tur'] === 'secim') {
                $g['secenekler'] = array_values(array_filter(array_map('trim', preg_split('/[,;]/', $r['secenekler']) ?: []), static fn ($s) => $s !== ''));
            }
            if ($g['tur'] === 'liste') {
                // "tutar:sayi, oran:sayi" → [{"ad": "tutar", "tur": "sayi"}, …]
                $g['sutunlar'] = array_values(array_map(static function (string $x): array {
                    $q = array_map('trim', explode(':', $x, 2));
                    return ['ad' => $q[0], 'tur' => ($q[1] ?? '') !== '' ? $q[1] : 'sayi'];
                }, array_filter(array_map('trim', preg_split('/[,;]/', $r['sutunlar']) ?: []), static fn ($s) => $s !== '')));
            }
            return $g;
        }, $satirlar($p['girdi'] ?? [], ['ad', 'tur', 'etiket', 'secenekler', 'sutunlar', 'kaynak', 'aciklama'], ['tur', 'kaynak']));
        $t['dogrulamalar'] = array_map(static fn (array $r): array => ['kosul' => $r['kosul'], 'mesaj' => $r['mesaj']] + ($r['alan'] !== '' ? ['alan' => $r['alan']] : [])
            + ($r['sonra'] !== '' ? ['sonra' => $r['sonra']] : []), $satirlar($p['dogrulama'] ?? [], ['kosul', 'mesaj', 'alan', 'sonra']));
        // Alt adımlar (plan satır adımları ve işlev adımları): her satır "sahip" alanıyla bağlı olduğu adımın / işlevin anahtarını taşır.
        $cocuk = [];
        foreach ($satirlar($p['altadim'] ?? [], ['sahip', 'anahtar', 'ad', 'formul', 'aciklama', 'plan_satir', 'plan_dur'], ['sahip', 'anahtar'], 2000) as $r) {
            if ($r['sahip'] !== '') {
                $cocuk[$r['sahip']][] = $r;
            }
        }
        // Adım: plan alanları (satır sayısı / dur) ya da satır adımı varsa {"ad", "plan": {"satir", "dur"?, "adimlar"}}, yoksa {"ad", "formul"}.
        // Eski biçim (adim[plan][] JSON metni) de kabul edilir. Derinlik sınırı: kendi kendine bağlanan anahtar sonsuz döngü yapamaz.
        $adimYap = static function (array $r, int $derinlik) use (&$adimYap, $cocuk): array {
            $acik = ($r['aciklama'] ?? '') !== '' ? ['aciklama' => $r['aciklama']] : [];
            $formul = ($r['formul'] ?? '') !== '' ? ['formul' => $r['formul']] : [];
            if (($r['plan'] ?? '') !== '') {
                $pl = json_decode($r['plan'], true);
                return ['ad' => $r['ad'], 'plan' => $pl ?? $r['plan']] + $formul + $acik;
            }
            $alt = $derinlik < 3 && ($r['anahtar'] ?? '') !== '' ? ($cocuk[$r['anahtar']] ?? []) : [];
            if (($r['plan_satir'] ?? '') !== '' || ($r['plan_dur'] ?? '') !== '' || $alt !== []) {
                $pl = ['satir' => $r['plan_satir'] ?? ''] + (($r['plan_dur'] ?? '') !== '' ? ['dur' => $r['plan_dur']] : [])
                    + ['adimlar' => array_map(static fn (array $x): array => $adimYap($x, $derinlik + 1), $alt)];
                return ['ad' => $r['ad'], 'plan' => $pl] + $formul + $acik;
            }
            return ['ad' => $r['ad'], 'formul' => $r['formul'] ?? ''] + $acik;
        };
        $t['adimlar'] = array_map(static fn (array $r): array => $adimYap($r, 0),
            $satirlar($p['adim'] ?? [], ['anahtar', 'ad', 'formul', 'aciklama', 'plan', 'plan_satir', 'plan_dur'], ['anahtar']));
        $t['ciktilar'] = array_map(static fn (array $r): array => array_filter(['ad' => $r['ad'], 'formul' => $r['formul'], 'etiket' => $r['etiket']],
            static fn ($v, $k) => $k === 'ad' || $v !== '', ARRAY_FILTER_USE_BOTH), $satirlar($p['cikti'] ?? [], ['ad', 'formul', 'etiket']));
        // İşlevler: alan alan (islev[...] + alt adımlar); eski biçim (islevler JSON metni) de kabul edilir
        $islevJson = !isset($p['islev']) ? ['islevler' => '[]'] : [];
        if (isset($p['islev'])) {
            $t['islevler'] = array_map(static function (array $r) use ($adimYap, $cocuk): array {
                $par = array_values(array_filter(array_map('trim', preg_split('/[,;]/', $r['parametreler']) ?: []), static fn ($x) => $x !== ''));
                $alt = $r['anahtar'] !== '' ? ($cocuk[$r['anahtar']] ?? []) : [];
                return ['ad' => $r['ad'], 'parametreler' => $par, 'adimlar' => array_map(static fn (array $x): array => $adimYap($x, 1), $alt)]
                    + ($r['sonuc'] !== '' ? ['sonuc' => $r['sonuc']] : []) + ($r['aciklama'] !== '' ? ['aciklama' => $r['aciklama']] : []);
            }, $satirlar($p['islev'], ['anahtar', 'ad', 'parametreler', 'sonuc', 'aciklama'], ['anahtar'], 20));
        }
        foreach (['tablolar' => '{}'] + $islevJson + ['testler' => '[]'] as $k => $bos) {
            $s = is_string($p[$k] ?? null) && trim($p[$k]) !== '' ? $p[$k] : $bos;
            $v = json_decode($s, true);
            $t[$k] = $v ?? $s; // bozuk JSON: derleme hatası olarak gösterilir
        }
        if ($t['tablolar'] === []) {
            unset($t['tablolar']);
        }
        if (($t['islevler'] ?? null) === []) {
            unset($t['islevler']);
        }
        return $t;
    }

    /**
     * Yeni tanım ile yayındaki sürümün test girdilerindeki sonuçlarını karşılaştırır.
     * @return array<int, array{ad:string, girdi:array, eski:?array, yeni:array, farkli:bool}>
     */
    private static function karsilastir(array $yeni, ?array $eski): array
    {
        $out = [];
        foreach ($yeni['kaynak']['testler'] ?? [] as $v) {
            $out[] = self::iki($yeni, $eski, $v);
        }
        return $out;
    }

    /** Tek girdiyi iki tanımla çalıştırır. */
    private static function iki(array $yeni, ?array $eski, array $v): array
    {
        $ust = is_array($v['param'] ?? null) ? $v['param'] : [];
        $pr = static fn (string $k): mixed => array_key_exists($k, $ust) ? $ust[$k] : Arac::paramOku($k);
        $girdi = array_map(static fn ($x) => is_int($x) ? (float) $x : $x, is_array($v['girdi'] ?? null) ? $v['girdi'] : []);
        $calis = static function (array $d) use ($girdi, $pr): array {
            try {
                return ['ciktilar' => Tanim::calistir($d, $girdi, $pr, Tanim::TEST_SURE)['ciktilar']];
            } catch (DogrulamaHatasi $e) {
                return ['dogrulama' => $e->getMessage()];
            } catch (Hata $e) {
                return ['hata' => $e->getMessage()];
            }
        };
        $y = $calis($yeni);
        $e = $eski ? $calis($eski) : null;
        return ['ad' => (string) ($v['ad'] ?? ''), 'girdi' => $girdi, 'eski' => $e, 'yeni' => $y, 'farkli' => $e !== null && $e !== $y,
            'eskiSurum' => $eski['_surum'] ?? null];
    }
}
