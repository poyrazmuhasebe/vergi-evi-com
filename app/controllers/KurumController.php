<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\KurumRehberi;
use App\Core\KurumTalep;
use App\Core\Request;
use App\Core\Seo;
use App\Core\TextMatch;
use App\Core\Session;
use App\Core\Settings;

/**
 * /kurum-numaralari: resmî kurum numaraları "telefon rehberi". Süzme her zaman sunucuda (GET filtreleri). İki görünüm:
 *  - Dizin (arama/servis/kurum süzgeci yokken): tüm kurumlar türe göre gruplu, kart başına öne çıkan (santral) numaralar +
 *    "Tüm numaralar (N)" bağlantısı (?kurum=ID). Sayfalama yok (112 kurum ≈ 1.400 DOM öğesi; tüm numaralar basılsaydı ≈ 20.000).
 *    Eski ?sayfa=N adresleri dizinde 301 ile sayfasız adrese gider (çapa korunur).
 *  - Ayrıntı (?q=, ?servis=, ?kurum=): eşleşen kurumlar tüm/eşleşen numaralarıyla, SAYFA_BOYUTU kurumluk sayfalar (?sayfa=N).
 * JS açıkken form değiştikçe aynı adres ?parca=1 ile istenir ve yalnız sonuç bölümü (partials/kurum-sonuc) değiştirilir;
 * dizindeki "Tüm numaralar" ?kurum=ID&parca=1 ile kartın içine açılır. JS kapalıyken form ve bağlantılar normal GET ile çalışır.
 *
 * Numara ekleme talebi (sayfanın altında, #numara-talebi): form yalnız ?talep=yeni_numara|dahili|duzeltme ile basılır — CSRF
 * belirteci oturum gerektirdiği için oturum yalnız formu açan ziyaretçide başlar; düz rehber sayfası çerezsiz ve önbelleklenebilir
 * kalır. Gönderim POST /kurum-numaralari/talep (App\Core\KurumTalep); hata → aynı sayfa alan bazlı hatalarla (422), başarı → PRG.
 */
final class KurumController extends Controller
{
    public const SAYFA_BOYUTU = 10;

    public function index(Request $req): void
    {
        $this->sayfa($req, self::talepGet($req));
    }

    /** POST /kurum-numaralari/talep (CSRF ara katmanı App::routes'ta). */
    public function talep(Request $req): void
    {
        $db = Database::instance();
        $in = [];
        foreach (KurumTalep::ALANLAR as $k) {
            $in[$k] = mb_substr($req->str($k), 0, 400);
        }
        // Gizli tuzak alan: insanlar görmez; doluysa bot kabul edilir (başarılı gibi yanıtlanır, kaydedilmez)
        if ($req->str('web_adresi') !== '') {
            $this->basari();
        }
        [$d, $err] = KurumTalep::dogrula($in, $db);
        $genel = null;
        $tok = KurumTalep::tokenHata($req->str('_t'));
        if ($tok === 'sure') {
            $genel = 'Formun süresi doldu. Girdiğiniz bilgiler korundu; lütfen yeniden gönderin.';
        } elseif ($tok === 'kullanildi') {
            $genel = 'Bu form zaten gönderildi. Yeni bir talep için formu yeniden gönderin.';
        } elseif ($tok !== null) {
            $genel = 'Form çok hızlı ya da eksik gönderildi. Lütfen alanları gözden geçirip yeniden gönderin.';
        } elseif (!$err) {
            $ipHash = KurumTalep::ipHash($req->ip());
            if (!KurumTalep::sinirIcinde($db, $ipHash)) {
                $genel = 'Kısa sürede çok fazla talep gönderildi. Lütfen bir süre sonra yeniden deneyin.';
            } elseif (KurumTalep::yineleniyor($db, $d)) {
                $genel = 'Bu numara için incelemede bekleyen bir talep zaten var. Yönetici incelemesinden sonra yayımlanır.';
            } else {
                KurumTalep::kaydet($db, $d, $ipHash);
                KurumTalep::tokenKullanildi($req->str('_t'));
                $this->basari();
            }
        }
        // "Listede yok" seçimi türü yeni numaraya çevirmiş olabilir: yeniden basımda eski hedef numara kurumu ezmesin
        $eski = $in;
        if ($d['tur'] === 'yeni_numara' && $eski['numara_id'] !== '0') {
            $eski['numara_id'] = '';
        }
        $t = self::talepDurumu($d['tur'], ['tur' => $d['tur']] + $eski);
        if (isset(KurumTalep::TURLER[$in['tur']]) && $in['tur'] !== $d['tur']) {
            $t['bilgi'] = 'Kurum ya da numara listede olmadığı için talep türü "Yeni numara" olarak değiştirildi. Birimi ve telefonu yazın'
                . ($in['kurum_id'] === '0' ? ', kurumun adını ve ilini ekleyin' : '') . '.';
        }
        $t['hata'] = $err;
        $t['genel'] = $genel ?? ($err ? 'Talep gönderilemedi. İşaretli alanları düzeltin.' : null);
        $this->sayfa($req, $t, 422);
    }

    /** GET /kurum-numaralari/numaralar?kurum=ID: kurumun yayımlanan numaraları (talep formunda hedef numara seçimi). Oturumsuz JSON. */
    public function numaralar(Request $req): void
    {
        $kid = is_string($req->query('kurum')) && ctype_digit((string) $req->query('kurum')) ? (int) $req->query('kurum') : 0;
        $out = [];
        foreach (KurumRehberi::publicData() as $k) {
            if ((int) $k['id'] === $kid) {
                foreach ($k['numaralar'] as $n) {
                    $out[] = ['id' => (int) $n['id'], 'ad' => self::numaraEtiketi($n), 'birim' => (string) $n['birim'],
                        'telefon' => (string) $n['telefon'], 'dahili' => (string) $n['dahili']];
                }
                break;
            }
        }
        http_response_code(200);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: public, max-age=300');
        header('X-Robots-Tag: noindex');
        echo json_encode(['numaralar' => $out], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /** Hedef numara seçeneğinin etiketi: "Sicil Servisi · 0212 453 82 00 · dahili 8539". */
    public static function numaraEtiketi(array $n): string
    {
        $p = array_filter([trim((string) $n['birim']) ?: 'Birim belirtilmemiş', trim((string) $n['telefon']),
            trim((string) $n['dahili']) !== '' ? 'dahili ' . trim((string) $n['dahili']) : '']);
        return mb_substr(implode(' · ', $p), 0, 160);
    }

    private function basari(): never
    {
        Session::flash('kurum_talep', 'Talebiniz alındı, yönetici incelemesinden sonra yayımlanır.');
        $this->redirect(path('/kurum-numaralari') . '?talep=tamam#numara-talebi');
    }

    /** GET ?talep=…[&numara=ID][&kurum=ID] → form durumu; ?talep=tamam → PRG bildirimi. */
    private static function talepGet(Request $req): array
    {
        $tur = is_string($req->query('talep')) ? (string) $req->query('talep') : '';
        if ($tur === 'tamam') {
            $msg = Session::pullFlash('kurum_talep');
            if (is_string($msg)) {
                return ['acik' => false, 'tamam' => $msg];
            }
            $tur = 'yeni_numara';
        }
        if (!isset(KurumTalep::TURLER[$tur])) {
            return ['acik' => false, 'tamam' => null];
        }
        $q = static fn (string $k): string => is_string($req->query($k)) && ctype_digit((string) $req->query($k)) ? (string) $req->query($k) : '';
        return self::talepDurumu($tur, ['tur' => $tur, 'kurum_id' => $q('kurum'), 'numara_id' => $q('numara')], true);
    }

    /**
     * Formun görünüm verisi: eski değerler, hedef numara (düzeltmede ilk açılışta şimdiki değerleriyle doldurulur), kurum seçenekleri
     * (türe göre gruplu), seçili kurumun numaraları, imzalı zaman damgası.
     */
    private static function talepDurumu(string $tur, array $old, bool $ilk = false): array
    {
        $tur = isset(KurumTalep::TURLER[$tur]) ? $tur : 'yeni_numara';
        $old = array_map(static fn ($v): string => is_string($v) ? $v : '', $old + array_fill_keys(KurumTalep::ALANLAR, ''));
        $old['tur'] = $tur;
        $all = KurumRehberi::publicData();
        $hedef = null;
        if ($old['numara_id'] !== '' && $old['numara_id'] !== '0') { // "0" = "Listede yok" seçeneği, korunur
            foreach ($all as $k) {
                foreach ($k['numaralar'] as $n) {
                    if ((string) $n['id'] === $old['numara_id']) {
                        $hedef = $n + ['kurum_ad' => $k['ad']];
                        $old['kurum_id'] = (string) $k['id'];
                    }
                }
            }
            if ($hedef === null) {
                $old['numara_id'] = '';
            }
        }
        $secenek = [];
        $kurumlar = [];
        foreach ($all as $k) {
            if ((string) $k['id'] === $old['kurum_id']) {
                $secenek = array_map(static fn (array $n): array => ['id' => (int) $n['id'], 'ad' => self::numaraEtiketi($n)], $k['numaralar']);
            }
            $ek = $k['ilce'] !== '' && !str_contains(KurumRehberi::norm($k['ad']), KurumRehberi::norm($k['ilce'])) ? ' (' . $k['ilce'] . ')' : '';
            $kurumlar[$k['tur']][] = ['id' => (int) $k['id'], 'ad' => $k['ad'] . $ek];
        }
        if ($ilk && $hedef && $tur === 'duzeltme') {
            foreach (['birim', 'telefon', 'dahili'] as $f) {
                $old[$f] = (string) $hedef[$f];
            }
        }
        Session::start(); // zaman damgası oturum kimliğine bağlıdır (formdaki CSRF alanı da oturumu zaten açar)
        return ['acik' => true, 'tamam' => null, 'old' => $old, 'hata' => [], 'genel' => null, 'hedef' => $hedef, 'secenek' => $secenek,
            'kurumlar' => $kurumlar, 'token' => KurumTalep::formToken()];
    }

    private function sayfa(Request $req, array $talep, int $status = 200): void
    {
        $f = self::filters($req);
        if ($status === 200 && !$talep['acik'] && $talep['tamam'] === null && ($eski = self::eskiSayfaAdresi($f, $_GET)) !== null) {
            \App\Core\Response::redirect($eski, 301);
        }
        $all = KurumRehberi::publicData();
        if ($status === 200 && !$talep['acik'] && $talep['tamam'] === null && ($yeni = self::kurumAdresi($all, $f, $_GET)) !== null) {
            \App\Core\Response::redirect($yeni, 301);
        }
        $sonuc = self::filter($all, $f);
        // Süzgeçsiz dizin (il seçilmemiş): İstanbul dışındaki illerin vergi daireleri ve defterdarlık birimleri il sayfalarında
        // (KurumRehberi::dizindeMi); arama, servis ve il süzgeci hepsini kapsar
        $ilSayfasinda = 0;
        if (!$f['detay'] && $f['il'] === '') {
            $tum = count($sonuc);
            $sonuc = array_values(array_filter($sonuc, [KurumRehberi::class, 'dizindeMi']));
            $ilSayfasinda = $tum - count($sonuc);
        }
        $boyut = $f['detay'] ? self::SAYFA_BOYUTU : max(1, count($sonuc));
        $toplamSayfa = max(1, (int) ceil(count($sonuc) / $boyut));
        $sayfa = is_string($req->query('sayfa')) && ctype_digit((string) $req->query('sayfa')) ? (int) $req->query('sayfa') : 1;
        $sayfa = min(max(1, $sayfa), $toplamSayfa);
        $gorunen = array_slice($sonuc, ($sayfa - 1) * $boyut, $boyut);
        $sayKurum = count($sonuc);
        $sayNo = array_sum(array_map(static fn ($k) => count($k['numaralar']), $sonuc));
        $sonucData = ['f' => $f, 'gorunen' => $gorunen, 'sayfa' => $sayfa, 'toplamSayfa' => $toplamSayfa, 'sayKurum' => $sayKurum, 'sayNo' => $sayNo,
            'vurgu' => $sonuc ? KurumRehberi::vurguTerimleri($f['q']) : [], 'oneri' => $sonuc ? null : self::oneri($all, $f),
            'santral' => $f['detay'] ? self::santraller($all, $gorunen) : []];
        if ($req->query('parca') === '1') {
            // JS'in istediği sonuç bölümü (tam sayfa değil); arama motoru dizinlemez.
            header('X-Robots-Tag: noindex');
            header('Cache-Control: no-store');
            \App\Core\Response::text(\App\Core\View::render('partials/kurum-sonuc', $sonucData), 'text/html');
        }

        $ilceler = [];
        $iller = [];
        $turSay = [];
        foreach ($all as $k) {
            // İlçe seçenekleri: il seçiliyse o ilin, değilse dizinde listelenen kurumların ilçeleri (81 ilin 600+ ilçesi tek listede olmaz)
            if ($k['ilce'] !== '' && ($f['il'] !== '' ? KurumRehberi::norm((string) $k['il']) === $f['il'] : KurumRehberi::dizindeMi($k))) {
                $ilceler[KurumRehberi::norm($k['ilce'])] = $k['ilce'];
            }
            if ($k['il'] !== '') {
                $iller[KurumRehberi::norm($k['il'])] = $k['il'];
            }
            $turSay[$k['tur']] = ($turSay[$k['tur']] ?? 0) + 1;
        }
        uasort($ilceler, static fn ($a, $b) => strcmp(KurumRehberi::norm($a), KurumRehberi::norm($b)));
        uasort($iller, static fn ($a, $b) => strcmp(KurumRehberi::norm($a), KurumRehberi::norm($b)));
        $toplamNo = array_sum(array_map(static fn ($k) => count($k['numaralar']), $all));

        $seo = Seo::for('page:kurum-numaralari', [
            'title' => 'Resmî Kurum Numaraları: Vergi Dairesi ve SGK Telefonları',
            'description' => 'İstanbul vergi daireleri, SGK merkezleri ve diğer resmî kurumların santral, servis ve dahili numaraları; ALO 170 ve VİMER 189 gibi kısa hatlar. Kuruma, ilçeye ve servise göre arayın.',
            'canonical' => '/kurum-numaralari' . ($sayfa > 1 ? '?sayfa=' . $sayfa : ''),
        ]);
        if ($sayfa > 1) {
            $seo->title .= ' (Sayfa ' . $sayfa . ')';
        }
        if ($f['aktif'] || $talep['acik'] || $talep['tamam'] !== null) {
            $seo->robots = 'noindex,follow';
        }
        if ($talep['acik'] || $talep['tamam'] !== null) {
            header('Cache-Control: no-store');
        }
        $seo->breadcrumbs([['Ana Sayfa', '/'], ['Kurum Numaraları', '/kurum-numaralari']]);
        // Yalnızca resmî kaynaklı kurumlar yapılandırılmış veri olarak işaretlenir (doğrulanmamış numara şemaya girmez).
        $items = [];
        foreach ($gorunen as $k) {
            if ($k['kaynak_turu'] !== 'resmi') {
                continue;
            }
            $tel = '';
            foreach ($k['numaralar'] as $n) {
                if ($n['kaynak_turu'] === 'resmi' && $n['telefon'] !== '' && in_array('santral', $n['servis'], true) && empty($n['eski'])) {
                    $tel = (string) preg_split('/\s*[,\/–-]\s+/u', $n['telefon'])[0];
                    break;
                }
            }
            // Dizinde (tüm kurumlar) yalnız ad + santral: <head>'deki JSON-LD ilk boyamayı geciktirmesin (112 tam kayıt ≈ 27 KB)
            $items[] = array_filter(['@type' => 'GovernmentOffice', 'name' => $k['ad'], 'telephone' => $tel ?: null,
                'email' => $f['detay'] && $k['eposta'] ? $k['eposta'] : null, 'address' => $f['detay'] && $k['adres'] ? $k['adres'] : null], static fn ($v) => $v !== null);
        }
        $seo->addSchema([
            '@context' => 'https://schema.org', '@type' => 'CollectionPage', 'name' => 'Resmî Kurum Numaraları',
            'url' => url('/kurum-numaralari'), 'inLanguage' => 'tr-TR', 'isPartOf' => ['@id' => url('/') . '#website'],
            'breadcrumb' => ['@id' => $seo->pageUrl() . '#breadcrumb'],
            'mainEntity' => ['@type' => 'ItemList', 'numberOfItems' => count($items),
                'itemListElement' => array_map(static fn ($it, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'item' => $it], $items, array_keys($items))],
            'publisher' => \App\Core\Seo::orgRef(),
        ]);

        $this->view('pages/kurumlar', $sonucData + [
            'seo' => $seo, 'ilceler' => $ilceler, 'iller' => $iller, 'turSay' => $turSay, 'kisaHatlar' => KurumRehberi::kisaHatlar($all),
            'toplamKurum' => count($all), 'toplamNo' => $toplamNo, 'talep' => $talep, 'ilSayfasinda' => $ilSayfasinda,
            'ilSayfalari' => array_map(static fn ($x) => ['ad' => $x['ad'], 'say' => count($x['kurumlar'])], KurumRehberi::iller($all)),
        ], $status);
    }

    /**
     * Eski sayfalı dizin adresi (?sayfa=N, süzgeçsiz ya da yalnız tür/il/ilçe/resmî): dizin artık tek sayfa → sayfasız adres
     * (diğer parametreler korunur; tarayıcı #kurum-N çapasını yönlendirmede taşır). Ayrıntı görünümünde ?sayfa= geçerlidir → null.
     */
    public static function eskiSayfaAdresi(array $f, array $get): ?string
    {
        if ($f['detay'] || !array_key_exists('sayfa', $get)) {
            return null;
        }
        $q = array_filter(array_diff_key($get, ['sayfa' => 1, 'parca' => 1]), static fn ($v): bool => is_string($v) && $v !== '');
        return path('/kurum-numaralari') . ($q ? '?' . http_build_query($q, '', '&', PHP_QUERY_RFC3986) : '');
    }

    /**
     * Eski tek kurum adresi (?kurum=ID, başka süzgeç ve ?parca= yokken) → kurum sayfası /kurum-numaralari/{slug}; kurum yayında
     * değilse dizin. JS'in kartta açtığı ?kurum=ID&parca=1 ve aramayla birlikte ?kurum= yönlenmez. Gerekmiyorsa null.
     */
    public static function kurumAdresi(array $all, array $f, array $get): ?string
    {
        if ($f['kurum'] <= 0 || array_diff(array_keys(array_filter($get, static fn ($v) => $v !== '')), ['kurum', 'sayfa']) !== []) {
            return null;
        }
        foreach ($all as $k) {
            if ((int) $k['id'] === $f['kurum']) {
                return path(KurumRehberi::sayfaYolu($k));
            }
        }
        return path('/kurum-numaralari');
    }

    /**
     * GET /kurum-numaralari/{slug}: kurum sayfası. Eski slug (ad değişti) → 301 yeni adres; pasif ya da yayımlanan numarası
     * olmayan kurum → 301 dizin (404/410 değil: rehberdeki karşılığı dizindir); bilinmeyen slug → 404.
     */
    public function goster(Request $req, string $slug): void
    {
        $all = KurumRehberi::publicData();
        foreach ($all as $k) {
            if ((string) ($k['slug'] ?? '') === $slug) {
                $this->kurumSayfasi($k, $all);
                return;
            }
        }
        $db = Database::instance();
        try {
            $id = $db->value('SELECT kurum_id FROM kurum_slug_gecmisi WHERE slug = ?', [$slug]);
            $id = $id !== null && $id !== false ? (int) $id : (int) ($db->value('SELECT id FROM kurumlar WHERE slug = ?', [$slug]) ?: 0);
        } catch (\Throwable) {
            $id = 0;
        }
        if ($id > 0) {
            foreach ($all as $k) {
                if ((int) $k['id'] === $id) {
                    \App\Core\Response::redirect(path(KurumRehberi::sayfaYolu($k)), 301);
                }
            }
            \App\Core\Response::redirect(path('/kurum-numaralari'), 301);
        }
        \App\Core\App::notFound();
    }

    /** İl sayfasındaki grup sırası ve başlıkları: vergi daireleri ve onlara bağlı birimler önce. */
    public const IL_GRUPLARI = [
        'vergi_dairesi' => 'Vergi daireleri ve defterdarlık',
        'defterdarlik' => 'Defterdarlık birimleri',
        'sgk' => 'SGK il müdürlükleri ve sosyal güvenlik merkezleri',
        'bakanlik' => 'Bakanlık, başkanlık ve genel müdürlükler',
        'belediye' => 'Belediyeler',
        'diger' => 'Diğer kurumlar',
    ];

    /**
     * GET /kurum-numaralari/il/{il}: ilin kurum listesi (türe göre gruplu; ad, adres, santral, kurum sayfası bağlantısı). Yalnız 81 ilden
     * biri ve yayımlanan kurumu varsa sayfa olur; kurumsuz il ya da il olmayan değer ("Türkiye geneli") 404 (ince sayfa üretilmez).
     */
    public function il(Request $req, string $il): void
    {
        $all = KurumRehberi::publicData();
        $iller = KurumRehberi::iller($all);
        if (!isset($iller[$il])) {
            \App\Core\App::notFound();
        }
        $ad = $iller[$il]['ad'];
        $gruplar = self::ilGruplari($iller[$il]['kurumlar']);
        $yol = '/kurum-numaralari/il/' . $il;
        $sayNo = array_sum(array_map(static fn ($k) => count($k['numaralar']), $iller[$il]['kurumlar']));
        $seo = Seo::for('kurum-il:' . $il, [
            'title' => self::ilBaslik($ad, $gruplar),
            'description' => self::ilAciklama($ad, $gruplar),
            'canonical' => $yol,
        ]);
        $seo->breadcrumbs([['Ana Sayfa', '/'], ['Kurum Numaraları', '/kurum-numaralari'], [$ad, $yol]]);
        $liste = [];
        foreach ($gruplar as $ks) {
            foreach ($ks as $k) {
                $liste[] = ['@type' => 'ListItem', 'position' => count($liste) + 1, 'name' => $k['ad'], 'url' => url(KurumRehberi::sayfaYolu($k))];
            }
        }
        $seo->addSchema([
            '@context' => 'https://schema.org', '@type' => 'CollectionPage', 'name' => $seo->title, 'url' => url($yol), 'inLanguage' => 'tr-TR',
            'isPartOf' => ['@id' => url('/') . '#website'], 'breadcrumb' => ['@id' => url($yol) . '#breadcrumb'],
            'about' => ['@type' => 'AdministrativeArea', 'name' => $ad, 'containedInPlace' => ['@type' => 'Country', 'name' => 'Türkiye']],
            'mainEntity' => ['@type' => 'ItemList', 'numberOfItems' => count($liste), 'itemListElement' => $liste],
            'publisher' => Seo::orgRef(),
        ]);
        $sonGuncelleme = null;
        foreach ($iller[$il]['kurumlar'] as $k) {
            $d = KurumRehberi::sonGuncelleme($k);
            $sonGuncelleme = $d !== null && ($sonGuncelleme === null || $d > $sonGuncelleme) ? $d : $sonGuncelleme;
        }
        $this->view('pages/kurum-il', ['seo' => $seo, 'h1' => self::ilBaslik($ad, $gruplar), 'il' => $ad, 'ilSlug' => $il, 'gruplar' => $gruplar, 'sayKurum' => count($iller[$il]['kurumlar']),
            'sayNo' => $sayNo, 'sonGuncelleme' => $sonGuncelleme,
            'digerIller' => array_map(static fn ($x) => $x['ad'], array_diff_key($iller, [$il => true]))]);
    }

    /**
     * İlin kurumları IL_GRUPLARI sırasıyla, grup içinde ada göre (sayılar doğal sırada: "2 No'lu" "10 No'lu"dan önce).
     * @return array<string, list<array>>
     */
    public static function ilGruplari(array $kurumlar): array
    {
        $out = [];
        foreach (array_keys(self::IL_GRUPLARI + KurumRehberi::TURLER) as $t) {
            $ks = array_values(array_filter($kurumlar, static fn ($k) => $k['tur'] === $t));
            usort($ks, static fn ($a, $b): int => strnatcmp(slugify((string) $a['ad']), slugify((string) $b['ad'])));
            if ($ks) {
                $out[$t] = $ks;
            }
        }
        return $out;
    }

    /** İl sayfası başlığı (≤ 60 karakter; en uzun il adıyla da): vergi dairesi varsa onu, yoksa genel kurum ifadesini taşır. */
    public static function ilBaslik(string $il, array $gruplar): string
    {
        return isset($gruplar['vergi_dairesi']) ? $il . ' Vergi Daireleri ve Kurum Telefonları' : $il . ' Resmî Kurum Telefon Numaraları';
    }

    /**
     * İl sayfası açıklaması (≤ 155 karakter): "{İl} resmî kurumları: 76 vergi dairesi, 91 defterdarlık birimi, 38 SGK birimi ve 6 diğer kurum. …".
     * Defterdarlığın kendisi vergi dairesi sayısına girmez (toplamda vardır). Sığmazsa küçük gruplar "toplam N kurum" içinde kalır.
     */
    public static function ilAciklama(string $il, array $gruplar): string
    {
        $ad = ['vergi_dairesi' => 'vergi dairesi', 'defterdarlik' => 'defterdarlık birimi', 'sgk' => 'SGK birimi', 'bakanlik' => 'bakanlık ve başkanlık',
            'belediye' => 'belediye', 'diger' => 'diğer kurum'];
        $toplam = array_sum(array_map('count', $gruplar));
        $parca = [];
        foreach ($gruplar as $t => $ks) {
            $n = $t === 'vergi_dairesi' ? count(array_filter($ks, static fn ($k) => !str_contains(KurumRehberi::norm((string) $k['ad']), 'defterdarlığı'))) : count($ks);
            if ($n > 0) {
                $parca[] = $n . ' ' . ($ad[$t] ?? 'kurum');
            }
        }
        // Vergi daireleri önde (sayfanın ana konusu), diğer gruplar büyükten küçüğe: kısaltmada küçük gruplar düşer
        $ilk = isset($parca[0]) && str_ends_with($parca[0], ' ' . $ad['vergi_dairesi']) ? array_shift($parca) : null;
        usort($parca, static fn (string $a, string $b): int => (int) $b <=> (int) $a);
        if ($ilk !== null) {
            array_unshift($parca, $ilk);
        }
        $son = ' Adres, santral; servis ve dahili numaralar kurum sayfalarında.';
        for ($n = count($parca); $n >= 1; $n--) {
            $l = array_slice($parca, 0, $n);
            $orta = $n === count($parca) && $n > 1 ? implode(', ', array_slice($l, 0, -1)) . ' ve ' . end($l) : implode(', ', $l) . ($n < count($parca) ? ', toplam ' . $toplam . ' kurum' : '');
            $metin = $il . ' resmî kurumları: ' . $orta . '.' . $son;
            if (mb_strlen($metin) <= 155) {
                return $metin;
            }
        }
        return $il . ' resmî kurumları: ' . $toplam . ' kurum.' . $son;
    }

    /** Birim adında cümle içinde küçük yazılan cins sözcükler; geri kalan sözcükler (özel adlar, kısaltmalar) olduğu gibi kalır. */
    private const CINS_SOZCUKLER = ['santral', 'santrali', 'telefon', 'çağrı', 'merkezi', 'genel', 'hattı'];

    /**
     * Birim adını cümle içine alır: yalnız cins sözcükler Türkçe küçük harfe iner ("Çağrı merkezi" → "çağrı merkezi"); özel adlar
     * ("Dikmen Yerleşkesi santral") ve kısaltmalar (İTO, VİMER) bozulmaz.
     */
    public static function cumleIci(string $s): string
    {
        return (string) preg_replace_callback('/\p{L}+/u', static fn (array $m): string => in_array(TextMatch::lower($m[0]), self::CINS_SOZCUKLER, true)
            ? TextMatch::lower($m[0]) : $m[0], $s);
    }

    /**
     * Birim adı numarayı tanıtmıyor mu: boş, "Telefon", "Birim belirtilmemiş", numaranın kendisi ("ALO 170") ya da kurum adını
     * tekrarlıyor (VİMER kurumunda "VİMER (yurt içi)"; cümlede "Vergi İletişim Merkezi (VİMER) VİMER (yurt içi) 189" olmasın).
     */
    private static function birimBos(string $birim, string $tel = '', string $ad = ''): bool
    {
        $b = trim($birim);
        $rakam = preg_replace('/\D/', '', $b) ?? '';
        $ilk = explode(' ', KurumRehberi::norm($b))[0];
        return $b === '' || in_array(KurumRehberi::norm($b), ['telefon', 'birim belirtilmemiş'], true)
            || ($tel !== '' && $rakam !== '' && str_contains($rakam, preg_replace('/\D/', '', $tel) ?? 'x'))
            || ($ad !== '' && $ilk !== '' && in_array($ilk, explode(' ', KurumRehberi::norm($ad)), true));
    }

    /**
     * Kurum sayfasının otomatik açıklaması (≤ 155): ad + vergi dairesi kodu + santral → en çok 3 servis adı → sokak düzeyinde adres.
     * Faks ve birimi belirsiz numaralar servis listesine girmez. Sığmayan isteğe bağlı parça kısaltılır ya da atılır (yarım cümle yok);
     * tercih sırası: önce servis sayısı azalır, sonra adres ilçe düzeyine iner, en son servisler ve adres düşer.
     */
    public static function aciklamaUret(array $k): string
    {
        $santral = KurumRehberi::oneCikan($k, 1);
        $ilkBirim = $santral ? trim($santral[0]['birim']) : '';
        $servisler = [];
        foreach ($k['numaralar'] as $x) {
            $b = trim((string) $x['birim']);
            $sv = $x['servis'] ?? KurumRehberi::servisleri($b);
            if (self::birimBos($b, '', (string) $k['ad']) || in_array('santral', $sv, true) || in_array('faks', $sv, true)) {
                continue;
            }
            $servisler[TextMatch::lower(preg_replace('/\s*\d+\s*/u', ' ', $b) ?? $b)] = preg_replace('/\s+\d+(\s|$)/u', '$1', $b) ?? $b;
        }
        unset($servisler[TextMatch::lower($ilkBirim)]);
        $servisler = array_values($servisler);
        $dahiliVar = (bool) array_filter($k['numaralar'], static fn ($x) => trim((string) $x['dahili']) !== '');

        $bas = $k['ad'] . ($k['tur'] === 'vergi_dairesi' && trim((string) $k['kod']) !== '' ? ' (kod ' . trim((string) $k['kod']) . ')' : '');
        $tel = '';
        if ($santral) {
            $tel = (self::birimBos($ilkBirim, $santral[0]['telefon'], (string) $k['ad']) ? 'telefon' : (KurumRehberi::norm($ilkBirim) === 'santral' ? 'santral' : self::cumleIci($ilkBirim)))
                . ' ' . $santral[0]['telefon'];
        }
        $servisMetni = static function (int $n, bool $uzun) use ($servisler, $dahiliVar): string {
            $l = array_slice($servisler, 0, $n);
            if (!$l) {
                return '';
            }
            return implode(', ', $l) . ($dahiliVar ? ($uzun && count($servisler) > $n ? ' ve diğer servislerin dahili numaraları' : ' dahili numaraları') : ' numaraları');
        };
        $sokak = KurumRehberi::sokakAdresi($k);
        $yer = trim($k['ilce'] . ($k['ilce'] !== '' && $k['il'] !== '' ? ', ' : '') . $k['il']);
        $adresler = array_values(array_unique(array_filter([$sokak !== '' ? 'adres ' . $sokak : '', $k['adres'] !== '' && $yer !== '' ? 'adres ' . $yer : ''])));
        // Faks ve e-posta adı (numarası değil) en düşük öncelikli ek: yalnız kalan yere sığarsa
        $faksVar = (bool) array_filter($k['numaralar'], static fn ($x) => in_array('faks', $x['servis'] ?? KurumRehberi::servisleri((string) $x['birim']), true));
        $ek = implode(' ve ', array_filter([$faksVar ? 'faks' : '', trim((string) $k['eposta']) !== '' ? 'e-posta' : '']));
        $kur = static function (string $s, string $a, string $e = '') use ($bas, $tel, $dahiliVar): string {
            $parca = implode(', ', array_filter([$tel, $s, $e]));
            $t = $tel !== '' ? $bas . ' ' . $parca : ($parca !== '' ? $bas . ': ' . $parca : $bas . ($dahiliVar ? ' dahili numaraları' : ' iletişim bilgileri'));
            return $t . ($a !== '' ? '; ' . $a : '') . '.';
        };
        $adaylar = [];
        foreach ($adresler as $a) {
            foreach ([[3, true], [3, false], [2, false]] as [$n, $uzun]) {
                $adaylar[] = [$servisMetni($n, $uzun), $a];
            }
        }
        foreach ([[1, false], [0, false]] as [$n, $uzun]) {
            foreach ([...$adresler, ''] as $a) {
                $adaylar[] = [$servisMetni($n, $uzun), $a];
            }
        }
        foreach ([[3, true], [3, false], [2, false]] as [$n, $uzun]) {
            $adaylar[] = [$servisMetni($n, $uzun), ''];
        }
        foreach ($adaylar as [$sv, $a]) {
            if (mb_strlen($kur($sv, $a)) <= 155) {
                return $ek !== '' && mb_strlen($kur($sv, $a, $ek)) <= 155 ? $kur($sv, $a, $ek) : $kur($sv, $a);
            }
        }
        return $kur('', '');
    }

    /**
     * H1 altındaki tek cümlelik cevap: yalnız resmî kaynaklı kurumun kayıtlı adresinden ve resmî kaynaklı ilk numarasından üretilir
     * (serbest metin yok). Doğrulanmamış numara cümleye girmez. GİB sayfasında vergi soruları için VİMER hattı eklenir. Veri yoksa boş.
     */
    public static function cevapCumlesi(array $k, array $all): string
    {
        if (($k['kaynak_turu'] ?? '') !== 'resmi') {
            return '';
        }
        $resmi = ['numaralar' => array_values(array_filter($k['numaralar'], static fn ($n) => ($n['kaynak_turu'] ?? '') === 'resmi'))];
        $no = KurumRehberi::oneCikan($resmi, 1)[0] ?? null;
        $noMetni = '';
        if ($no) {
            $b = trim($no['birim']);
            $noMetni = (self::birimBos($b, $no['telefon'], (string) $k['ad']) ? 'telefon' : (KurumRehberi::norm($b) === 'santral' ? 'santral' : self::cumleIci($b)))
                . ' numarası ' . $no['telefon'];
        }
        $adres = trim((string) $k['adres']);
        if ($adres !== '') {
            $c = $k['ad'] . ' hizmet binasının adresi ' . $adres . ($noMetni !== '' ? '; ' . $noMetni : '') . '.';
        } elseif ($noMetni !== '') {
            $c = $k['ad'] . ' ' . $noMetni . '.';
        } else {
            return '';
        }
        if (str_starts_with(KurumRehberi::norm((string) $k['ad']), KurumRehberi::norm('Gelir İdaresi Başkanlığı'))) {
            foreach (KurumRehberi::ilgiliHatlar($all, $k) as $h) {
                $hNo = KurumRehberi::oneCikan($h, 1)[0] ?? null;
                if (($h['slug'] ?? '') === 'vergi-iletisim-merkezi-vimer' && $hNo) {
                    $c .= ' Vergi soruları için ' . $h['ad'] . ' numarası ' . $hNo['telefon'] . '.';
                }
            }
        }
        return $c;
    }

    /**
     * "Bu kurumla ilgili hesaplar" kutusu: database/content/kurum-ilgili-araclar.php'deki ilk eşleşen kuralın hedefleri, en çok 4.
     * Araç hedefi yalnız aktif ve yayında (planlanan değil) ise, oran/rehber sayfası yalnız etkinse, takvim her zaman listelenir.
     * @return list<array{url:string, title:string}>
     */
    public static function ilgiliHesaplar(array $k, int $max = 4): array
    {
        static $kurallar = null;
        if ($kurallar === null) {
            $f = ROOT_PATH . '/database/content/kurum-ilgili-araclar.php';
            $kurallar = is_file($f) ? (array) require $f : [];
        }
        $ad = KurumRehberi::norm((string) $k['ad']);
        $hedefler = [];
        foreach ($kurallar as $kural) {
            $turUyar = !isset($kural['tur']) || $kural['tur'] === $k['tur'];
            $adUyar = !isset($kural['ad']) || (bool) array_filter((array) $kural['ad'], static fn ($w) => str_contains($ad, KurumRehberi::norm((string) $w)));
            if ($turUyar && $adUyar) {
                $hedefler = (array) $kural['hedef'];
                break;
            }
        }
        $araclar = [];
        foreach (\App\Core\Tools::active() as $t) {
            if (($t['status'] ?? '') !== 'planned') {
                $araclar[(string) $t['slug']] = (string) $t['name'];
            }
        }
        $out = [];
        foreach ($hedefler as $h) {
            if (count($out) >= $max) {
                break;
            }
            $h = (string) $h;
            if ($h === 'beyanname-takvimi') {
                $out[] = ['url' => '/beyanname-takvimi', 'title' => 'Beyanname ve ödeme takvimi'];
            } elseif (str_contains($h, '/')) {
                [$bolum, $slug] = explode('/', $h, 2);
                try {
                    $title = Database::instance()->value('SELECT title FROM pages WHERE slug = ? AND section = ? AND is_active = 1', [$slug, $bolum]);
                } catch (\Throwable) {
                    $title = null;
                }
                if (is_string($title) && $title !== '') {
                    $out[] = ['url' => '/' . $h, 'title' => $title];
                }
            } elseif (isset($araclar[$h])) {
                $out[] = ['url' => '/araclar/' . $h, 'title' => $araclar[$h]];
            }
        }
        return $out;
    }

    /** Kurum sayfası başlığında kısaltılacak kalıplar (sırayla, başlık 60 karakteri aşmayana kadar). */
    private const BASLIK_KISALT = [
        ['/ Döner Sermaye Saymanlık Müdürlüğü(?!\pL)/u', ' Döner Sermaye Saymanlığı'], ['/ Saymanlık Müdürlüğü(?!\pL)/u', ' Saymanlığı'],
        ['/^(\S+) Defterdarlığı (?=\S)/u', '$1 '], ['/ Sosyal Güvenlik Merkezi(?!\pL)/u', ' SGM'], ['/ Vergi Dairesi(?!\pL)/u', ' VD'],
        ['/(?<!\pL)Milli Savunma Bakanlığı(?!\pL)/u', 'MSB'], ['/ Üniversitesi(?!\pL)/u', ' Üniv.'], ['/ Döner Sermaye(?!\pL)/u', ' DS'],
        ['/ Müdürlüğü(?!\pL)/u', ' Md.'], ['/ Koordinatörlüğü(?!\pL)/u', ' Koord.'],
        ['/ Koordinasyon(?!\pL)/u', ' Koord.'],
    ];

    /**
     * Kurum sayfası başlığı (≤ 60 karakter, seo_meta'da panel başlığı yoksa): "Ad Telefon Numaraları"; sığmazsa "Ad Telefonları"; yine sığmazsa
     * BASLIK_KISALT kalıpları sırayla uygulanır (yüzlerce GİB il birimi için elle başlık yazılmaz); en son sözcük sınırında kısaltılır.
     * Aynı ad başka ilde de varsa (KurumRehberi::isaretle, ad_tekrar) ada il eklenir: "Kale Vergi Dairesi (Sivas) Telefon Numaraları".
     */
    public static function sayfaBasligi(array $k): string
    {
        $ad = (string) $k['ad'];
        if (!empty($k['ad_tekrar']) && trim((string) $k['il']) !== '' && !str_contains(KurumRehberi::norm($ad), KurumRehberi::norm((string) $k['il']))) {
            $ad .= ' (' . $k['il'] . ')';
        }
        // SGK merkezleri "<ilçe> sgk" diye aranır ("bağcılar sgk iletişim", "topkapı sgk telefon numarası");
        // resmî ad başlıkta parantez içinde kalır.
        if (($k['tur'] ?? '') === 'sgk' && preg_match('/^(.+?) Sosyal Güvenlik Merkezi$/u', $ad, $m)
            && !str_contains($m[1], 'Mali Hizmetler')) {
            $sgk = $m[1] . ' SGK (Sosyal Güvenlik Merkezi) Telefonları';
            if (mb_strlen($sgk) <= 60) {
                return $sgk;
            }
        }
        foreach ([' Telefon Numaraları', ' Telefonları'] as $ek) {
            if (mb_strlen($ad . $ek) <= 60) {
                return $ad . $ek;
            }
        }
        foreach (self::BASLIK_KISALT as [$desen, $yerine]) {
            $ad = (string) preg_replace($desen, $yerine, $ad);
            if (mb_strlen($ad . ' Telefonları') <= 60) {
                return $ad . ' Telefonları';
            }
        }
        $kisa = mb_substr($ad, 0, 60 - mb_strlen(' Telefonları'));
        // Sözcük sınırında kes; sonda kalan bağlaç ("… ve") ve noktalama atılır
        $kisa = (string) preg_replace(['/\s+\S*$/u', '/(?:\s+(?:ve|ile|veya))+$/u'], '', $kisa);
        if (substr_count($kisa, '(') > substr_count($kisa, ')')) {
            $kisa = mb_substr($kisa, 0, (int) mb_strrpos($kisa, '('));
        }
        return rtrim($kisa, ' ,-(') . ' Telefonları';
    }

    private function kurumSayfasi(array $k, array $all): void
    {
        $yol = KurumRehberi::sayfaYolu($k);
        $santral = KurumRehberi::oneCikan($k, 2);
        $tur = KurumRehberi::turEtiketi($k);
        $desc = self::aciklamaUret($k);
        $seo = Seo::for('kurum:' . $k['slug'], [
            'title' => self::sayfaBasligi($k),
            'description' => $desc,
            'canonical' => $yol,
        ]);
        if (KurumRehberi::inceMi($k)) {
            $seo->robots = 'noindex,follow';
        }
        // İl sayfası olan ilde hiyerarşi il üzerinden: Kurum Numaraları > İstanbul > kurum
        $ilYolu = KurumRehberi::ilYolu((string) $k['il']);
        $seo->breadcrumbs([['Ana Sayfa', '/'], ['Kurum Numaraları', '/kurum-numaralari'],
            ...($ilYolu !== null ? [[(string) KurumRehberi::ilAdi(substr($ilYolu, strlen('/kurum-numaralari/il/'))), $ilYolu]] : []), [$k['ad'], $yol]]);
        // Yapılandırılmış veri: doğrulanmamış (derleme) numara ve eski bina hattı şemaya girmez
        $resmiTel = [];
        foreach ($k['numaralar'] as $x) {
            if ($x['kaynak_turu'] === 'resmi' && !in_array('faks', $x['servis'] ?? [], true) && empty($x['eski'])) {
                foreach (KurumRehberi::telParcala((string) $x['telefon']) as $t) {
                    $resmiTel[] = ['@type' => 'ContactPoint', 'telephone' => $t, 'contactType' => trim((string) $x['birim']) ?: 'Genel'];
                }
            }
        }
        $org = array_filter([
            '@context' => 'https://schema.org', '@type' => 'GovernmentOrganization', '@id' => url($yol) . '#kurum', 'name' => $k['ad'],
            'telephone' => $resmiTel[0]['telephone'] ?? null,
            'contactPoint' => count($resmiTel) > 1 ? array_slice($resmiTel, 0, 10) : null,
            'email' => $k['eposta'] ?: null,
            'url' => $k['web'] !== '' && preg_match('#^https?://#i', $k['web']) ? $k['web'] : null,
            'address' => $k['adres'] !== '' ? array_filter(['@type' => 'PostalAddress', 'streetAddress' => $k['adres'], 'addressLocality' => $k['ilce'] ?: null,
                'addressRegion' => $k['il'] ?: null, 'addressCountry' => 'TR']) : null,
        ], static fn ($v) => $v !== null);
        $seo->addSchema($org);
        $seo->addSchema(['@context' => 'https://schema.org', '@type' => 'WebPage', 'name' => $seo->title, 'url' => url($yol), 'inLanguage' => 'tr-TR',
            'isPartOf' => ['@id' => url('/') . '#website'], 'breadcrumb' => ['@id' => url($yol) . '#breadcrumb'],
            'about' => ['@id' => url($yol) . '#kurum'], 'publisher' => Seo::orgRef()]
            + (($d = KurumRehberi::sonGuncelleme($k)) ? ['dateModified' => date('Y-m-d', (int) strtotime($d))] : []));

        $this->view('pages/kurum', ['seo' => $seo, 'k' => $k, 'santral' => $santral, 'yakin' => KurumRehberi::yakinKurumlar($all, $k),
            'tur' => $tur, 'sonGuncelleme' => KurumRehberi::sonGuncelleme($k), 'cevap' => self::cevapCumlesi($k, $all),
            'hatlar' => KurumRehberi::ilgiliHatlar($all, $k), 'hesaplar' => self::ilgiliHesaplar($k)]);
    }

    /**
     * Ayrıntı kartlarının başlığındaki santral (kurumun SÜZÜLMEMİŞ numaralarından; "kadıköy sicil" yalnız dahili döndürse de
     * aranacak santral görünür). @return array<int, list<array{birim:string, telefon:string}>>
     */
    public static function santraller(array $all, array $gorunen): array
    {
        $ids = array_fill_keys(array_map(static fn ($k) => (int) $k['id'], $gorunen), true);
        $out = [];
        foreach ($all as $k) {
            if (isset($ids[(int) $k['id']])) {
                $out[(int) $k['id']] = KurumRehberi::oneCikan($k, 1);
            }
        }
        return $out;
    }

    /** Sonuç sayısı metni (sayfadaki canlı bölge ve ?parca=1 yanıtı aynı metni kullanır). */
    public static function sayiMetni(array $f, int $sayKurum, int $sayNo, int $sayfa, int $toplamSayfa): string
    {
        return number_format($sayKurum, 0, ',', '.') . ' kurum, ' . number_format($sayNo, 0, ',', '.') . ' numara' . ($f['aktif'] ? ' bulundu.' : '.')
            . ($toplamSayfa > 1 ? ' Sayfa ' . $sayfa . ' / ' . $toplamSayfa . '.' : '');
    }

    /**
     * detay: arama, servis ya da tek kurum süzgeci var → ayrıntı görünümü (numaralar açık, sayfalı); yoksa dizin.
     * ?kurum= talep formunun ?talep=…&kurum= ön doldurmasında da kullanılır: talep açıkken liste süzgeci sayılmaz.
     * @return array{q:string,tur:string,il:string,ilce:string,servis:string,resmi:bool,kurum:int,aktif:bool,detay:bool}
     */
    public static function filters(Request $req): array
    {
        $s = static fn (string $k, int $max): string => is_string($req->query($k)) ? mb_substr(trim((string) $req->query($k)), 0, $max) : '';
        $f = [
            // ?q= (form) ya da site aramasının derin bağlantısı ?ara= (kişisel veri biçimi doldurulmaz)
            'q' => \App\Core\TextMatch::adresSorgusu($req->query('q'), $req->query('ara'), 80),
            'tur' => isset(KurumRehberi::TURLER[$s('tur', 20)]) ? $s('tur', 20) : '',
            'ilce' => KurumRehberi::norm($s('ilce', 60)),
            'servis' => isset(KurumRehberi::SERVISLER[$s('servis', 20)]) ? $s('servis', 20) : '',
            'resmi' => $s('resmi', 1) === '1',
            'il' => KurumRehberi::norm($s('il', 60)),
            'kurum' => $req->query('talep') === null && ctype_digit($s('kurum', 9)) ? (int) $s('kurum', 9) : 0,
        ];
        $f['aktif'] = $f['q'] !== '' || $f['tur'] !== '' || $f['ilce'] !== '' || $f['servis'] !== '' || $f['resmi'] || $f['il'] !== '' || $f['kurum'] > 0;
        $f['detay'] = self::detayMi($f);
        return $f;
    }

    /** Ayrıntı görünümü mü (numaralar açık, sayfalı): arama, servis ya da tek kurum süzgeci. Eksik anahtarlar boş sayılır. */
    public static function detayMi(array $f): bool
    {
        return ($f['q'] ?? '') !== '' || ($f['servis'] ?? '') !== '' || (int) ($f['kurum'] ?? 0) > 0;
    }

    /** Kurum düzeyi süzgeçleri: tür, il, ilçe, tek kurum. */
    private static function kurumSuzgeci(array $all, array $f): array
    {
        return array_values(array_filter($all, static fn (array $k): bool => (($f['tur'] ?? '') === '' || $k['tur'] === $f['tur'])
            && (($f['ilce'] ?? '') === '' || KurumRehberi::norm((string) $k['ilce']) === $f['ilce'])
            && (($f['il'] ?? '') === '' || KurumRehberi::norm((string) $k['il']) === $f['il'])
            && ((int) ($f['kurum'] ?? 0) === 0 || (int) $k['id'] === (int) $f['kurum'])));
    }

    /**
     * Sunucu tarafı süzme: kurum türü ve ilçe kurumu, resmîlik ve servis numarayı süzer; arama KurumRehberi::ara
     * (TextMatch: Türkçe katlama, kök/önek, eş anlamlılar, yazım hatası, telefonda bitişik rakam). Arama kurum adı/ilçe/kod
     * ile eşleşirse kurumun (servis filtresine uyan) tüm numaraları, aksi hâlde eksik terimleri karşılayan numaraları gösterilir.
     */
    public static function filter(array $all, array $f): array
    {
        $adaylar = self::kurumSuzgeci($all, $f);
        return KurumRehberi::ara($adaylar, (string) $f['q'], self::numaraSuzgeci($f));
    }

    /** "Bunu mu demek istediniz?" (yalnız sonuç yokken çağrılır): aynı süzgeçlerle sonuç veren düzeltilmiş sorgu ya da null. */
    public static function oneri(array $all, array $f): ?string
    {
        if ($f['q'] === '') {
            return null;
        }
        $adaylar = self::kurumSuzgeci($all, $f);
        // Tür/ilçe süzgeçleri tüm kurumları eliyorsa öneri üretilmez (öneri de sonuç vermez)
        return $adaylar ? KurumRehberi::oneri($adaylar, (string) $f['q'], self::numaraSuzgeci($f)) : null;
    }

    /** Resmîlik ve servis süzgeci (numara düzeyinde). */
    private static function numaraSuzgeci(array $f): ?callable
    {
        if (empty($f['resmi']) && ($f['servis'] ?? '') === '') {
            return null;
        }
        return static fn (array $n): bool => (empty($f['resmi']) || $n['kaynak_turu'] === 'resmi')
            && (($f['servis'] ?? '') === '' || in_array($f['servis'], $n['servis'] ?? [], true));
    }
}
