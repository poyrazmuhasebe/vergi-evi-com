<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\AdminListe;
use App\Core\Audit;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Guncelleme\GizliAyar;
use App\Core\Guncelleme\GuncellemeHatasi;
use App\Core\Guncelleme\IzlemeKaynagi;
use App\Core\Guncelleme\Kaynak;
use App\Core\Guncelleme\NotDeposu;
use App\Core\Guncelleme\Notlar;
use App\Core\Guncelleme\Sonuc;
use App\Core\Guncelleme\Yonetici;
use App\Core\Request;
use App\Core\Response;
use App\Core\Settings;
use App\Core\Tools;

/**
 * Yönetim → Otomatik güncelleme. İzin: parametre (tam yönetici + Hesaplama sorumlusu) — sayfa, sorgu, kaynak başına
 * aktif/mod, öneri onay/ret, geri al. Genel aç/kapat ve EVDS API anahtarı site geneli ayarlardır: ek olarak 'ayar' izni gerekir.
 * Görünüm bazı değerleri iki adla alır: ayrıntılı dizi ve kısa eş adlar.
 * Panel sorgusu İSTEMCİ GÜDÜMLÜ: tarayıcı her istekte TEK kaynak POST eder (…/sorgula); sunucuda uzun süren arka plan işi yok.
 * Tüm POST'lar CSRF ara katmanından geçer (App.php yönetim grubu); JSON uçları X-CSRF-Token başlığını kullanır.
 */
final class OtomatikGuncellemeController extends AdminController
{
    public const IZIN = 'parametre';
    public const GENEL_IZIN = 'ayar';

    private ?Yonetici $yonetici = null;

    /** Testler sahte istemcili yönetici verebilir. */
    public function setYonetici(Yonetici $y): void
    {
        $this->yonetici = $y;
    }

    private function y(): Yonetici
    {
        return $this->yonetici ??= new Yonetici();
    }

    public function index(Request $req): void
    {
        $this->requirePermission(self::IZIN);
        $hazir = Yonetici::tablolarHazir();
        $kaynaklar = $hazir ? $this->kaynakSatirlari() : [];
        $bekleyenler = [];
        $sonGecmis = [];
        $bildirimler = [];
        if ($hazir) {
            $bildirimler = $this->bildirimSatirlari();
            $db = Database::instance();
            $sql = 'SELECT g.*, COALESCE(NULLIF(a.name, \'\'), a.username) AS admin_adi FROM guncelleme_gecmis g LEFT JOIN admins a ON a.id = g.admin_id';
            $bekleyenler = array_map([$this->y(), 'gecmisSatiri'], $db->fetchAll($sql . " WHERE g.onay_durumu = 'bekliyor' ORDER BY g.id DESC LIMIT 50"));
        }
        $gsayfa = max(1, $req->int('gsayfa', 1));
        $g = $hazir ? $this->y()->gecmis($gsayfa, [], 20) : ['kayitlar' => [], 'sayfa' => 1, 'sayfa_sayisi' => 1, 'toplam' => 0];
        $sonGecmis = $g['kayitlar'];
        $f = [
            'q' => AdminListe::q($req),
            'kategori' => mb_substr($req->str('kategori'), 0, 40),
            'siklik' => mb_substr($req->str('siklik'), 0, 20),
            'durum' => AdminListe::secim($req, 'durum', ['guncel', 'guncelleme_var', 'hata', 'karantina', 'eksik', 'okunamadi', 'bekliyor', 'yok']),
            'mod' => AdminListe::secim($req, 'mod', ['otomatik', 'oneri', 'pasif']),
        ];
        $ayar = $this->ayarDurumu($hazir);
        $cron = self::cronSatirlari();
        $this->view('admin/otomatik-guncelleme/index', [
            'kaynaklar' => $kaynaklar,
            'kategoriler' => array_values(array_unique(array_column($kaynaklar, 'kategori'))),
            'sikliklar' => array_values(array_unique(array_column($kaynaklar, 'siklik'))),
            'ayar' => $ayar,
            'cron' => $cron,
            'bekleyenler' => $bekleyenler,
            'bildirimler' => $bildirimler,
            'evds' => ['kayitli' => GizliAyar::varMi(GizliAyar::EVDS), 'bozuk' => GizliAyar::bozukMu(GizliAyar::EVDS)],
            'genelYetki' => Auth::can(self::GENEL_IZIN),
            'notRozet' => NotDeposu::rozet(),
            'sonGecmis' => $sonGecmis,
            'yollar' => self::yollar(),
            'csrf' => Csrf::token(),
            'f' => $f,
            // Aynı değerlerin görünümün kullandığı kısa adları
            'aktif' => $ayar['aktif'],
            'sonCalisma' => $ayar['son_calisma'],
            'sonCalismaSonuc' => $ayar['son_calisma_sonuc'],
            'cronKomut' => $cron['linux_komut'],
            'phpYolu' => $cron['php'],
            'oneriler' => $bekleyenler,
            'gecmis' => ['rows' => $sonGecmis, 'sayfa' => $g['sayfa'], 'toplamSayfa' => $g['sayfa_sayisi'], 'toplam' => $g['toplam']],
            'active' => 'otomatik-guncelleme',
        ]);
    }

    /** POST …/ayar — genel aç/kapat ve kaynak başına aktif / otomatik_uygula. Form ya da JSON. */
    public function ayar(Request $req): void
    {
        $this->requirePermission(self::IZIN);
        $this->tablolarGerekli($req);
        $j = $req->json();
        $girdi = $j !== [] ? $j : $_POST;
        $degisen = [];
        $hata = [];
        $yetkisiz = false;
        if (!Auth::can(self::GENEL_IZIN)) {
            // Genel anahtar ve EVDS anahtarı 'ayar' izni ister; kaynak satırı ayarları (parametre) işlenmeye devam eder.
            foreach (['aktif', GizliAyar::EVDS, 'evds_sil'] as $a) {
                if (array_key_exists($a, $girdi)) {
                    unset($girdi[$a]);
                    $yetkisiz = true;
                }
            }
            if ($yetkisiz) {
                $hata[] = 'Genel aç/kapat ve EVDS API anahtarı için Site ayarları yetkisi gerekir.';
            }
        }
        if (array_key_exists('aktif', $girdi)) {
            $aktif = self::bool($girdi['aktif']) === 1;
            if ($aktif !== Yonetici::aktifMi()) {
                Settings::set('otomatik_guncelleme_aktif', $aktif ? '1' : '0');
                $degisen[] = ['otomatik güncelleme', $aktif ? 'kapalı' : 'açık', $aktif ? 'açık' : 'kapalı'];
            }
        }
        // Gizli ayar: EVDS API anahtarı. Boş gönderilirse mevcut korunur; evds_sil=1 siler. Değer yanıtta/günlükte/işlem kaydında YOK.
        if (self::bool($girdi['evds_sil'] ?? '0') === 1) {
            if (GizliAyar::varMi(GizliAyar::EVDS)) {
                GizliAyar::yaz(GizliAyar::EVDS, '');
                $degisen[] = ['EVDS API anahtarı', '•••• (kayıtlı)', '(silindi)'];
            }
        } elseif (is_string($girdi[GizliAyar::EVDS] ?? null) && trim($girdi[GizliAyar::EVDS]) !== '') {
            $yeniAnahtar = trim($girdi[GizliAyar::EVDS]);
            if (!GizliAyar::evdsGecerliMi($yeniAnahtar)) {
                $hata[] = 'EVDS API anahtarı yalnız harf ve rakamdan oluşmalı (6–64 karakter).';
            } elseif ($yeniAnahtar !== GizliAyar::evdsAnahtari()) {
                try {
                    $vardi = GizliAyar::varMi(GizliAyar::EVDS);
                    GizliAyar::yaz(GizliAyar::EVDS, $yeniAnahtar);
                    $degisen[] = ['EVDS API anahtarı', $vardi ? '•••• (gizli)' : '(boş)', '•••• (gizli)'];
                } catch (\RuntimeException $e) {
                    $hata[] = 'EVDS API anahtarı kaydedilemedi: ' . $e->getMessage();
                }
            }
            unset($yeniAnahtar);
        }
        $kaynakGirdi = $girdi['kaynaklar'] ?? $girdi['kaynak'] ?? [];
        $sonuc = [];
        if (is_array($kaynakGirdi)) {
            foreach ($kaynakGirdi as $kod => $v) {
                $kod = (string) $kod;
                if (!is_array($v) || $this->y()->kaynak($kod) === null) {
                    $hata[] = 'Bilinmeyen kaynak: ' . mb_substr($kod, 0, 60);
                    continue;
                }
                $once = $this->y()->kaynakAyar($kod);
                $istenenOto = array_key_exists('otomatik_uygula', $v) ? self::bool($v['otomatik_uygula']) === 1 : null;
                $yeni = $this->y()->kaynakAyarla($kod, array_key_exists('aktif', $v) ? self::bool($v['aktif']) === 1 : null, $istenenOto);
                if ($istenenOto === true && !$yeni['otomatik_uygula']) {
                    $hata[] = $kod . ': bu kaynak yapılandırılmış veri sunmadığı için yalnız öneri modunda çalışır.';
                }
                foreach (['aktif' => 'aktif', 'otomatik_uygula' => 'otomatik uygula'] as $a => $etiket) {
                    if ($once[$a] !== $yeni[$a]) {
                        $degisen[] = [$kod . ' ' . $etiket, $once[$a] ? 'evet' : 'hayır', $yeni[$a] ? 'evet' : 'hayır'];
                    }
                }
                $sonuc[$kod] = $yeni;
            }
        }
        if ($degisen !== []) {
            Audit::log('otomatik_guncelleme_ayar', 'Otomatik güncelleme ayarları değişti', null, 'otomatik güncelleme', $degisen);
        }
        $mesaj = $hata !== [] ? implode(' ', $hata) : ($degisen !== [] ? 'Ayarlar kaydedildi.' : 'Değişiklik yok.');
        if ($req->isAjax()) {
            Response::json(['ok' => $hata === [], 'message' => $mesaj, 'ayar' => ['aktif' => Yonetici::aktifMi()], 'kaynaklar' => $sonuc]
                + (count($sonuc) === 1 ? current($sonuc) : []), $hata === [] ? 200 : ($yetkisiz && $sonuc === [] ? 403 : 422));
        }
        $this->flash($hata === [] ? 'success' : 'error', $mesaj);
        $this->redirect(admin_path('otomatik-guncelleme'));
    }

    /** POST …/sorgula — JSON {kod, uygula}. Tek kaynak; yanıt BRIEF 6'daki biçim. */
    public function sorgula(Request $req): void
    {
        $this->requirePermission(self::IZIN);
        $this->tablolarGerekli($req, true);
        $j = $req->json();
        $kod = is_string($j['kod'] ?? null) ? $j['kod'] : $req->str('kod');
        $uygula = self::bool($j['uygula'] ?? $req->input('uygula', '0')) === 1;
        if (!preg_match('/^[a-z0-9_]{2,60}$/', $kod)) {
            Response::json(['ok' => false, 'message' => 'Geçersiz kaynak kodu.'], 422);
        }
        @set_time_limit(45); // kaynak ≤10 sn + gölge denetimi (web'de ≤20 sn, Golge::WEB_SURE_SINIRI)
        try {
            $r = $this->y()->sorgula($kod, $uygula, 'panel', (int) (Auth::user()['id'] ?? 0));
        } catch (GuncellemeHatasi $e) {
            Response::json(['ok' => false, 'kod' => $kod, 'durum' => Sonuc::HATA, 'message' => $e->getMessage(), 'mesaj' => $e->getMessage()], self::kod($e));
        }
        Response::json(['ok' => true] + $r + ['onay_durumu' => $r['onay_bekliyor'] ? 'bekliyor' : 'yok']);
    }

    public function onayla(Request $req, string $id): void
    {
        $this->islem($req, $id, 'oneriOnayla', '#oneriler');
    }

    public function reddet(Request $req, string $id): void
    {
        $this->islem($req, $id, 'oneriReddet', '#oneriler');
    }

    public function geriAl(Request $req, string $id): void
    {
        $this->islem($req, $id, 'geriAl', '#gecmis');
    }

    /** POST …/bildirim/{id}/incelendi — izleme bildirimini kapatır (parametre değişmez). */
    public function incelendi(Request $req, string $id): void
    {
        $this->islem($req, $id, 'bildirimIncelendi', '#bildirimler');
    }

    /** GET …/gecmis?sayfa=N&kod=&durum=&onay= — fetch'te JSON, aksi hâlde sayfa. */
    public function gecmis(Request $req): void
    {
        $this->requirePermission(self::IZIN);
        $this->tablolarGerekli($req);
        $f = [
            'kod' => preg_match('/^[a-z0-9_]{2,60}$/', $req->str('kod')) ? $req->str('kod') : '',
            'durum' => AdminListe::secim($req, 'durum', Yonetici::DURUMLAR),
            'onay' => AdminListe::secim($req, 'onay', Yonetici::ONAY),
        ];
        $g = $this->y()->gecmis($req->int('sayfa', 1), $f);
        if ($req->isAjax()) {
            Response::json(['ok' => true] + $g + ['sayfa_boyu' => Yonetici::SAYFA_BOYU]);
        }
        $this->view('admin/otomatik-guncelleme/gecmis', [
            'kayitlar' => $g['kayitlar'], 'sayfa' => $g['sayfa'], 'sayfaSayisi' => $g['sayfa_sayisi'], 'toplam' => $g['toplam'], 'f' => $f,
            'kaynaklar' => $this->kaynakSatirlari(), 'yollar' => self::yollar(), 'csrf' => Csrf::token(), 'active' => 'otomatik-guncelleme',
        ]);
    }

    private function islem(Request $req, string $id, string $metot, string $capa): void
    {
        $this->requirePermission(self::IZIN);
        $this->tablolarGerekli($req);
        if ($metot === 'oneriOnayla') {
            @set_time_limit(45); // M6: onay da gölge (web ≤20 sn) + uygulama koşar
        }
        if (!ctype_digit($id)) {
            $this->cevap($req, ['ok' => false, 'message' => 'Kayıt bulunamadı.'], 404, $capa);
        }
        try {
            $r = $this->y()->{$metot}((int) $id, (int) (Auth::user()['id'] ?? 0));
        } catch (GuncellemeHatasi $e) {
            $this->cevap($req, ['ok' => false, 'message' => $e->getMessage(), 'gecmis_id' => (int) $id], self::kod($e), $capa);
        }
        $this->cevap($req, $r, 200, $capa);
    }

    /** @param ?array $f notlar ekranı süzgeci (verilirse o süzgeçle notlar ekranına dönülür) */
    private function cevap(Request $req, array $r, int $kod, string $capa, ?array $f = null): never
    {
        if ($req->isAjax()) {
            Response::json($r, $kod);
        }
        $this->flash(!empty($r['ok']) ? 'success' : 'error', (string) $r['message']);
        if ($f !== null) {
            $this->redirect(AdminListe::url('otomatik-guncelleme/notlar', $f + ['sayfa' => (string) max(0, $req->int('sayfa'))]) . $capa);
        }
        // JS kapalıyken "Güncelleme notları" ekranından gelen onay/ret oraya döner
        $this->redirect(admin_path($req->str('don') === 'notlar' ? 'otomatik-guncelleme/notlar' : 'otomatik-guncelleme') . $capa);
    }

    /**
     * GET …/notlar — Güncelleme notları: okunmamış uyarı/alarm özeti, onay bekleyen öneriler (gölge kanıtıyla), karantina kuyruğu
     * (son 30 gün) ve süzülebilir not listesi (önem, kaynak, tür, yalnız okunmamış). İzin: parametre.
     */
    public function notlar(Request $req): void
    {
        $this->requirePermission(self::IZIN);
        $hazir = Yonetici::tablolarHazir() && NotDeposu::tabloHazir();
        $f = self::notSuzgeci($req);
        $liste = ['kayitlar' => [], 'sayfa' => 1, 'sayfa_sayisi' => 1, 'toplam' => 0];
        $bekleyenler = [];
        $karantina = [];
        $acikGecmis = [];
        if ($hazir) {
            $liste = (new NotDeposu())->liste($f, max(1, $req->int('sayfa', 1)));
            $db = Database::instance();
            $sql = 'SELECT g.*, COALESCE(NULLIF(a.name, \'\'), a.username) AS admin_adi FROM guncelleme_gecmis g LEFT JOIN admins a ON a.id = g.admin_id';
            $bekleyenler = array_map([$this->y(), 'gecmisSatiri'], $db->fetchAll($sql . " WHERE g.onay_durumu = 'bekliyor' ORDER BY g.id DESC LIMIT 50"));
            $karantina = array_map([$this->y(), 'gecmisSatiri'], $db->fetchAll($sql . " WHERE g.durum = 'karantina' AND g.zaman >= ? ORDER BY g.id DESC LIMIT 30",
                [date('Y-m-d H:i:s', strtotime('-30 days'))]));
            foreach ($db->fetchAll("SELECT DISTINCT gecmis_id FROM guncelleme_not WHERE durum = 'acik' AND gecmis_id IS NOT NULL AND tur IN ('karantina', 'golge_alarm')") as $r) {
                $acikGecmis[(int) $r['gecmis_id']] = true;
            }
        }
        $kaynakAdi = [];
        foreach ($this->y()->kaynaklar() as $k) {
            $kaynakAdi[$k->kod()] = $k->ad();
        }
        // Otomatik güncelleme kaynağı olmayan ama notlara yazan aylık kurum rehberi kontrolü
        $kaynakAdi[\App\Core\KurumKontrol\Kontrol::KOD] = 'GİB kurum rehberi (aylık)';
        asort($kaynakAdi);
        $this->view('admin/otomatik-guncelleme/notlar', [
            'hazir' => $hazir, 'notlar' => $liste['kayitlar'], 'sayfa' => $liste['sayfa'], 'sayfaSayisi' => $liste['sayfa_sayisi'], 'toplam' => $liste['toplam'],
            'f' => $f, 'ozet' => $hazir ? NotDeposu::ozetKutusu() : null, 'bekleyenler' => $bekleyenler, 'karantina' => $karantina, 'acikGecmis' => $acikGecmis,
            'kaynakAdi' => $kaynakAdi, 'yollar' => self::yollar(), 'active' => 'otomatik-guncelleme/notlar',
        ]);
    }

    /**
     * POST …/notlar/okundu — okundu işaretle: 'tek' (tek not), 'id[]' (seçilenler), 'gecmis' (karantina kaydının açık notları) ya da
     * 'tumu=1' (süzgece uyan tüm açık notlar; süzgeç alanları formda gizli). Okunan not silinmez; bilgi notları 180 gün sonra bakımda silinir.
     */
    public function okundu(Request $req): void
    {
        $this->requirePermission(self::IZIN);
        if (!NotDeposu::tabloHazir()) {
            $this->cevap($req, ['ok' => false, 'message' => 'Veritabanı güncellemesi gerekli (guncelleme_not tablosu yok).'], 503, '');
        }
        $depo = new NotDeposu();
        $admin = (int) (Auth::user()['id'] ?? 0);
        $f = self::notSuzgeci($req);
        $tek = $req->int('tek');
        $gecmis = $req->int('gecmis');
        $idler = $req->input('id', []);
        if ($tek > 0) {
            $n = $depo->okundu([$tek], $admin);
        } elseif ($gecmis > 0) {
            $ids = array_map('intval', array_column(Database::instance()->fetchAll("SELECT id FROM guncelleme_not WHERE gecmis_id = ? AND durum = 'acik'", [$gecmis]), 'id'));
            $n = $ids === [] ? 0 : $depo->okundu($ids, $admin);
        } elseif (is_array($idler) && $idler !== []) {
            $n = $depo->okundu(array_map(static fn ($v) => is_scalar($v) ? (int) $v : 0, $idler), $admin);
        } elseif ($req->str('tumu') === '1') {
            $n = $depo->okundu([], $admin, $f);
        } else {
            $this->cevap($req, ['ok' => false, 'message' => 'Okundu işaretlenecek not seçilmedi.'], 422, '', $f);
        }
        $r = ['ok' => true, 'message' => $n > 0 ? $n . ' not okundu olarak işaretlendi.' : 'Okunmamış not yoktu; değişiklik yapılmadı.', 'okunan' => $n,
            'rozet' => NotDeposu::rozet()];
        $this->cevap($req, $r, 200, '', $f);
    }

    /** @return array{onem: string, kod: string, tur: string, okunmamis: string} */
    private static function notSuzgeci(Request $req): array
    {
        $kod = $req->str('kod');
        $tur = $req->str('tur');
        return [
            'onem' => AdminListe::secim($req, 'onem', Notlar::ONEMLER),
            'kod' => preg_match('/^[a-z0-9_]{2,60}$/', $kod) ? $kod : '',
            'tur' => preg_match('/^[a-z0-9_]{2,30}$/', $tur) ? $tur : '',
            'okunmamis' => $req->str('okunmamis') === '1' ? '1' : '',
        ];
    }

    private function tablolarGerekli(Request $req, bool $json = false): void
    {
        if (!Yonetici::tablolarHazir()) {
            $m = 'Veritabanı güncellemesi gerekli (Yönetim → Kod ile eşitle → Veritabanını güncelle).';
            if ($json || $req->isAjax()) {
                Response::json(['ok' => false, 'message' => $m], 503);
            }
            $this->flash('error', $m);
            $this->redirect(admin_path('otomatik-guncelleme'));
        }
    }

    private static function kod(GuncellemeHatasi $e): int
    {
        return in_array($e->getCode(), [404, 409, 422, 503], true) ? (int) $e->getCode() : 422;
    }

    /**
     * İncelenecek izleme bildirimleri: geçmiş satırı + parametre etiketleri ve araç adları/bağlantıları.
     * @return array<int, array<string, mixed>>
     */
    private function bildirimSatirlari(): array
    {
        $satirlar = $this->y()->bildirimler(100);
        if ($satirlar === []) {
            return [];
        }
        $etiket = [];
        foreach (Database::instance()->fetchAll("SELECT skey, label FROM settings WHERE sgroup = 'parametreler'") as $r) {
            $etiket[(string) $r['skey']] = (string) $r['label'];
        }
        foreach ($satirlar as &$s) {
            $b = is_array($s['bildirim'] ?? null) ? $s['bildirim'] : [];
            $s['baslik'] = (string) ($b['baslik'] ?? $s['mesaj']);
            $s['url'] = preg_match('#^https://#', (string) ($b['url'] ?? '')) ? (string) $b['url'] : '';
            $s['yayin_tarihi'] = (string) ($b['tarih'] ?? '');
            $s['konu'] = (string) ($b['konu'] ?? '');
            $s['yayin'] = (string) ($b['yayin'] ?? 'Resmî Gazete');
            $s['parametreler'] = array_map(static fn (string $p) => ['skey' => $p, 'label' => ($etiket[$p] ?? '') !== '' ? $etiket[$p] : $p, 'var' => isset($etiket[$p])],
                array_map('strval', (array) ($b['parametreler'] ?? [])));
            $s['araclar'] = array_map(static function (string $slug): array {
                $t = Tools::bySlug($slug);
                return ['slug' => $slug, 'ad' => $t ? (string) $t['name'] : $slug, 'url' => url('/araclar/' . $slug)];
            }, array_map('strval', (array) ($b['araclar'] ?? [])));
        }
        unset($s);
        return $satirlar;
    }

    /** @return array<int, array<string, mixed>> */
    private function kaynakSatirlari(): array
    {
        $bekleyen = [];
        $incelenecek = [];
        foreach (Database::instance()->fetchAll("SELECT kod, onay_durumu, COUNT(*) AS n FROM guncelleme_gecmis WHERE onay_durumu IN ('bekliyor', 'incelenecek') GROUP BY kod, onay_durumu") as $r) {
            if ($r['onay_durumu'] === 'bekliyor') {
                $bekleyen[(string) $r['kod']] = (int) $r['n'];
            } else {
                $incelenecek[(string) $r['kod']] = (int) $r['n'];
            }
        }
        $etiket = [];
        foreach (Database::instance()->fetchAll("SELECT skey, label FROM settings WHERE sgroup = 'parametreler'") as $r) {
            $etiket[(string) $r['skey']] = (string) $r['label'];
        }
        $out = [];
        foreach ($this->y()->kaynaklar() as $k) {
            /** @var Kaynak $k */
            $a = $this->y()->kaynakAyar($k->kod());
            $out[] = [
                'kod' => $k->kod(), 'ad' => $k->ad(), 'aciklama' => $k->aciklama(), 'kategori' => $k->kategori(), 'siklik' => $k->siklik(),
                'kaynak_url' => $k->kaynakUrl(),
                'parametreler' => array_map(static fn (string $p) => ['skey' => $p, 'label' => ($etiket[$p] ?? '') !== '' ? $etiket[$p] : $p], $k->parametreler()),
                'araclar' => array_map(static function (string $slug): array {
                    $t = Tools::bySlug($slug);
                    return ['slug' => $slug, 'ad' => $t ? (string) $t['name'] : $slug, 'url' => url('/araclar/' . $slug)];
                }, $k->araclar()),
                'otomatik_uygun' => $k->otomatikUygunMu(),
                'aktif' => $a['aktif'], 'otomatik_uygula' => $a['otomatik_uygula'] && $k->otomatikUygunMu(),
                'son_sorgu' => $a['son_sorgu'], 'son_durum' => $a['son_durum'], 'son_mesaj' => $a['son_mesaj'],
                'bekleyen' => $bekleyen[$k->kod()] ?? 0,
                'izleme' => $k instanceof IzlemeKaynagi,
                'incelenecek' => $incelenecek[$k->kod()] ?? 0,
            ];
        }
        return $out;
    }

    private function ayarDurumu(bool $hazir): array
    {
        $son = Settings::get('otomatik_guncelleme_son_calisma');
        $ozet = null;
        if ($hazir && $son !== '') {
            // Son cron koşusunun kayıtları: koşu başında işaretlenen zamandan sonraki cron kayıtları (izleme bildirimleri ayrı sayılır)
            $r = Database::instance()->fetchAll("SELECT durum, uygulandi, onay_durumu FROM guncelleme_gecmis WHERE tetik = 'cron' AND zaman >= ?", [$son]);
            $n = ['guncel' => 0, 'guncellendi' => 0, 'bekliyor' => 0, 'karantina' => 0, 'hata' => 0, 'diger' => 0];
            $kaynak = 0;
            $bildirim = 0;
            foreach ($r as $x) {
                if ($x['durum'] === Yonetici::IZLEME) {
                    $bildirim++;
                    continue;
                }
                $kaynak++;
                $t = $x['durum'] === Sonuc::KARANTINA ? 'karantina' : (in_array($x['durum'], Sonuc::BASARISIZ, true) ? 'hata' : ((int) $x['uygulandi'] === 1 ? 'guncellendi'
                    : ($x['onay_durumu'] === 'bekliyor' ? 'bekliyor' : ($x['durum'] === Sonuc::GUNCEL ? 'guncel' : 'diger'))));
                $n[$t]++;
            }
            if ($kaynak > 0) {
                $p = [];
                foreach (['guncel' => 'güncel', 'guncellendi' => 'güncellendi', 'bekliyor' => 'onay bekliyor', 'karantina' => 'karantina', 'hata' => 'hata'] as $a => $e) {
                    if ($n[$a] > 0) {
                        $p[] = $n[$a] . ' ' . $e;
                    }
                }
                $ozet = $kaynak . ' kaynak' . ($p ? ': ' . implode(', ', $p) : '') . ($bildirim > 0 ? '; ' . $bildirim . ' yeni düzenleme bildirimi' : '');
            }
        }
        return [
            'aktif' => Yonetici::aktifMi(),
            'son_calisma' => $son !== '' ? $son : null,
            'son_calisma_zaman' => $son !== '' && preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}(:\d{2})?$/', $son) ? $son : null,
            'son_calisma_ozet' => $ozet,
            'son_calisma_sonuc' => $ozet,
            'saat' => sprintf('%02d:00', Yonetici::SAAT),
            'saat_dilimi' => Yonetici::SAAT_DILIMI,
            'tablolar_hazir' => $hazir,
            'kilit_sorunlari' => \App\Core\Guncelleme\Kilit::sorunlar(),
        ];
    }

    /** Cron satırları — gerçek kurulum yoluyla (ROOT_PATH). */
    public static function cronSatirlari(): array
    {
        $betik = APP_PATH . '/cli/guncelle.php';
        $q = static fn (string $s): string => "'" . str_replace("'", "'\\''", $s) . "'";
        $php = self::phpYolu();
        $kullanici = 'www-data';
        if (function_exists('posix_getpwuid') && function_exists('posix_geteuid')) {
            $u = @posix_getpwuid(@fileowner(STORAGE_PATH) ?: posix_geteuid());
            if (is_array($u) && preg_match('/^[a-z_][a-z0-9_-]*$/i', (string) $u['name'])) {
                $kullanici = (string) $u['name'];
            }
        }
        $komut = $php . ' ' . $q($betik) . ' >/dev/null 2>&1';
        return [
            'linux' => '0 * * * * ' . $kullanici . ' ' . $komut,
            'linux_komut' => '0 * * * * ' . $komut,
            'linux_dosya' => '/etc/cron.d/vergievi-guncelleme',
            'linux_kullanici' => $kullanici,
            // cPanel "Cron İşleri": zaman alanları ayrı seçilir, komut alanına yalnız komut (aynı gerçek PHP yolu)
            'cpanel' => $komut,
            'cpanel_zaman' => ['dakika' => '0', 'saat' => '*', 'gun' => '*', 'ay' => '*', 'haftanin_gunu' => '*'],
            'betik' => $betik,
            'php' => $php,
            // Elle deneme cron kullanıcısıyla: root ile çalıştırılırsa kilit/günlük dosyaları root'a kalır, cron "yazılamıyor" ile durur
            'elle' => 'sudo -u ' . $kullanici . ' ' . $php . ' ' . $q($betik) . ' --zorla',
            'elle_cpanel' => $php . ' ' . $q($betik) . ' --zorla',
            'gunluk' => STORAGE_PATH . '/logs/guncelleme.log',
        ];
    }

    /**
     * Komut satırı PHP ikilisinin yolu ("command -v php" mantığı; sabit yol varsayılmaz):
     *  1) PHP_BINARY zaten komut satırı ikilisiyse (…/php, …/php8.3) o;
     *  2) web isteğinde PHP_BINARY php-fpm / lsphp / php-cgi olur → aynı klasörde ve (sbin ise) yanındaki bin klasöründe php8.3 / php;
     *  3) PATH'teki (yoksa standart klasörlerdeki) ilk çalıştırılabilir php8.3 / php; 4) bulunamazsa "php".
     */
    public static function phpYolu(?string $ikili = null, ?string $path = null): string
    {
        $b = $ikili ?? PHP_BINARY;
        if ($b !== '' && preg_match('#/php[0-9.]*$#', $b)) {
            return $b;
        }
        $adlar = ['php' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION, 'php'];
        $klasorler = [];
        if ($b !== '' && str_contains($b, '/')) {
            $d = dirname($b);
            $klasorler[] = $d;
            if (basename($d) === 'sbin') {
                $klasorler[] = dirname($d) . '/bin';
            }
        }
        foreach (explode(':', $path ?? (string) getenv('PATH')) as $d) {
            if ($d !== '' && str_starts_with($d, '/')) {
                $klasorler[] = rtrim($d, '/');
            }
        }
        array_push($klasorler, '/usr/local/bin', '/usr/bin', '/bin');
        foreach (array_unique($klasorler) as $d) {
            foreach ($adlar as $a) {
                if (@is_file($d . '/' . $a) && @is_executable($d . '/' . $a)) {
                    return $d . '/' . $a;
                }
            }
        }
        return 'php';
    }

    private static function yollar(): array
    {
        $b = admin_path('otomatik-guncelleme');
        return ['sayfa' => $b, 'sorgula' => $b . '/sorgula', 'ayar' => $b . '/ayar', 'gecmis' => $b . '/gecmis', 'oneri' => $b . '/oneri', 'gecmis_geri_al' => $b . '/gecmis',
            'bildirim' => $b . '/bildirim', 'notlar' => $b . '/notlar', 'okundu' => $b . '/notlar/okundu'];
    }
}
