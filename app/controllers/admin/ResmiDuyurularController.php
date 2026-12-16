<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\Database;
use App\Core\Duyurular;
use App\Core\Guncelleme\Kilit;
use App\Core\Request;
use App\Core\ResmiDuyuru\Istemci;
use App\Core\ResmiDuyuru\Toplayici;

/**
 * Yönetim → Haberler (resmî kaynaklar): kaynak durumu (son çekim, son hata, ardışık hata uyarısı, kayıt sayısı), kayıt listesi
 * (gizle/göster) ve elle "Şimdi çek". Veri App\Core\Duyurular'da; her işlem işlem kaydına yazılır.
 */
final class ResmiDuyurularController extends AdminController
{
    public const IZIN = 'icerik';
    private const SAYFA_ADET = 50;
    /** "Şimdi çek" iki çekim arasında en az bu kadar bekler (dakika): art arda basış kurum sitelerine yük bindirmesin. */
    public const CEK_BEKLEME_DK = 10;

    public function index(Request $req): void
    {
        $this->requirePermission(self::IZIN);
        $db = Database::instance();
        $kaynak = $req->query('kaynak', '');
        $kaynak = is_string($kaynak) && isset(Duyurular::KAYNAKLAR[$kaynak]) ? $kaynak : '';
        $sayfa = max(1, (int) (is_numeric($req->query('sayfa')) ? $req->query('sayfa') : 1));
        $kosul = $kaynak !== '' ? 'WHERE kaynak = ?' : '';
        $p = $kaynak !== '' ? [$kaynak] : [];
        $toplam = (int) $db->value('SELECT COUNT(*) FROM resmi_duyurular ' . $kosul, $p);
        $toplamSayfa = max(1, (int) ceil($toplam / self::SAYFA_ADET));
        $sayfa = min($sayfa, $toplamSayfa);
        $rows = $db->fetchAll('SELECT id, kaynak, baslik, url, yayim_tarihi, bulundu, ilk_cekim, gizli FROM resmi_duyurular ' . $kosul
            . ' ORDER BY ilk_cekim ASC, COALESCE(yayim_tarihi, DATE(bulundu)) DESC, id DESC LIMIT ' . self::SAYFA_ADET . ' OFFSET ' . (($sayfa - 1) * self::SAYFA_ADET), $p);
        $this->view('admin/resmi-duyurular/index', [
            'durumlar' => Duyurular::durumlar($db), 'dosyaSorunlari' => Duyurular::dosyaSorunlari(), 'rows' => $rows, 'kaynak' => $kaynak, 'sayfa' => $sayfa,
            'toplamSayfa' => $toplamSayfa, 'toplam' => $toplam,
        ]);
    }

    public function gizle(Request $req, string $id): void
    {
        $this->requirePermission(self::IZIN);
        $db = Database::instance();
        $r = $db->fetch('SELECT id, baslik, gizli FROM resmi_duyurular WHERE id = ?', [(int) $id]);
        $geri = admin_path('resmi-duyurular') . self::geriSorgu($req);
        if (!$r) {
            $this->flash('error', 'Kayıt bulunamadı.');
            $this->redirect($geri);
        }
        $yeni = (int) $r['gizli'] === 1 ? 0 : 1;
        $db->update('resmi_duyurular', ['gizli' => $yeni], 'id = :id', ['id' => $r['id']]);
        Duyurular::onbellekTemizle();
        Audit::log('resmi_duyuru_gizle', mb_substr((string) $r['baslik'], 0, 150) . ' → ' . ($yeni ? 'gizli' : 'görünür'));
        $this->flash('success', $yeni ? 'Kayıt sitede gizlendi.' : 'Kayıt yeniden sitede görünüyor.');
        $this->redirect($geri);
    }

    public function cek(Request $req): void
    {
        $this->requirePermission(self::IZIN);
        $son = Duyurular::sonDeneme(Database::instance());
        $gecen = $son !== null ? (int) floor((time() - (int) strtotime($son)) / 60) : null;
        // İleri tarihli son deneme (saat kayması) de beklemeye sayılır: sınır hiçbir durumda atlanmasın
        if ($gecen !== null && $gecen < self::CEK_BEKLEME_DK) {
            $gecen = max(0, $gecen);
            $this->flash('error', 'Son çekim ' . ($gecen === 0 ? '1 dakikadan kısa süre' : $gecen . ' dakika') . ' önce yapıldı; kurum sitelerine yük olmaması için '
                . (self::CEK_BEKLEME_DK - $gecen) . ' dakika sonra yeniden deneyin.');
            $this->redirect(admin_path('resmi-duyurular'));
        }
        @set_time_limit(120);
        $sonuc = (new Toplayici(new Istemci(), Database::instance(), 1.0))->calistir();
        if ($sonuc === null) {
            $this->flash('error', Kilit::sonNeden() === 'yazilamiyor' ? Kilit::hataMesaji(Toplayici::KILIT) : 'Başka bir çekim sürüyor; biraz sonra yeniden deneyin.');
            $this->redirect(admin_path('resmi-duyurular'));
        }
        $parca = [];
        $hata = 0;
        foreach ($sonuc as $kod => $s) {
            if ($kod === '_silinen') {
                continue;
            }
            $ad = Duyurular::KAYNAKLAR[$kod]['ad'];
            $parca[] = $s['ok'] ? $ad . ': ' . $s['eklenen'] . ' yeni' : $ad . ': hata';
            $hata += $s['ok'] ? 0 : 1;
        }
        Audit::log('resmi_duyuru_cek', implode('; ', $parca));
        $this->flash($hata > 0 ? 'error' : 'success', 'Çekim bitti. ' . implode(' · ', $parca) . ($hata > 0 ? ' (ayrıntı kaynak tablosunda)' : '') . '.');
        $this->redirect(admin_path('resmi-duyurular'));
    }

    /** Gizle/göster sonrası aynı süzgece ve sayfaya dönülür. */
    private static function geriSorgu(Request $req): string
    {
        $k = $req->str('kaynak');
        $s = $req->int('sayfa');
        $p = array_filter(['kaynak' => isset(Duyurular::KAYNAKLAR[$k]) ? $k : '', 'sayfa' => $s > 1 ? (string) $s : '']);
        return $p ? '?' . http_build_query($p) : '';
    }
}
