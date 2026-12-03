<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\AdminListe;
use App\Core\Arama\Gunluk;
use App\Core\Audit;
use App\Core\IslemKaydi;
use App\Core\Request;
use App\Core\Response;
use App\Core\TextMatch;

/**
 * Yönetim → Arama kayıtları: anonim site araması günlüğü (App\Core\Arama\Gunluk; kayıtlarda kişisel veri yoktur — IP/çerez/oturum
 * tutulmaz, kişisel veri biçimli sorgular hiç yazılmaz).
 * Liste (sorgu başına toplanmış): tarih aralığı (bugün / 7 / 30 / 90 gün / özel), yüzey, yalnız sonuçsuzlar, akıllı arama
 * (AdminListe::sqlSuz), sıralama, sayfa boyu 25/50/100, sayfalama; özet kartları (seçili aralık); CSV dışa aktarma.
 * Silme (POST + CSRF + sunucu onay adımı; JS'siz de çalışır, işlem kaydına kaç satır silindiği yazılır):
 *  - tek satır / seçili satırlar: seo izni (SEO sorumlusu test ve istenmeyen sorguları ayıklayabilir; kapsamı sınırlı);
 *  - seçili aralık / tümü: yalnız tam yönetici ('admin'): toplu ve geri alınamaz, tüm ekiplerin raporunu yok eder;
 *    "tümü" ayrıca kutuya SİL yazılmasını ister.
 * Şişirme koruma sayaçları (RateLimit rl_*.json, HMAC adlı) sıfırlamada SİLİNMEZ: (1) kayıttan bağımsız kötüye kullanım
 * korumasıdır — silinirse aynı gün aynı istemci aynı sorguyu yeniden saydırabilir, saatlik kota sıfırlanır; (2) dosya adı
 * HMAC(anahtar) olduğundan arama sayaçları giriş/hesap hız sınırlarından ayırt edilemez, hepsini silmek güvenlik açığı olur;
 * (3) zaten 1 gün sonra kendiliğinden silinir.
 * İzin: seo (Yetki::YOLLAR 'arama-kayitlari').
 */
final class AramaKayitlariController extends AdminController
{
    public const YUZEYLER = ['' => 'Tümü', 'sayfa' => 'Arama sayfası', 'oneri' => 'Öneri kutusu (yalnız sonuçsuz)'];
    public const CSV_MAX = 50000;
    private const SIL_TURLERI = ['tek' => 'Tek sorgu', 'secili' => 'Seçili sorgular', 'aralik' => 'Seçili aralık', 'tumu' => 'Tüm kayıtlar'];

    public function index(Request $req): void
    {
        $this->requirePermission('seo');
        $f = self::filtreler($req);
        $hata = null;
        $kesik = false;
        try {
            $kart = Gunluk::kartlar($f, 10);
            if ($f['q'] === '') {
                $toplam = Gunluk::liste($f, '', $f['sira'], 1, 0)['toplam'];
                $sayfaSayisi = max(1, (int) ceil($toplam / $f['boyut']));
                $sayfa = min(max(1, $req->int('sayfa', 1)), $sayfaSayisi);
                $rows = Gunluk::liste($f, '', $f['sira'], $f['boyut'], ($sayfa - 1) * $f['boyut'])['rows'];
            } else {
                $l = Gunluk::liste($f, $f['q'], $f['sira']);
                $kesik = $l['kesik'];
                $toplam = $l['toplam'];
                $sayfaSayisi = max(1, (int) ceil($toplam / $f['boyut']));
                $sayfa = min(max(1, $req->int('sayfa', 1)), $sayfaSayisi);
                $rows = array_slice($l['rows'], ($sayfa - 1) * $f['boyut'], $f['boyut']);
            }
        } catch (\Throwable) {
            $kart = ['toplam' => 0, 'tekil' => 0, 'sonucsuz_adet' => 0, 'sonucsuz_oran' => 0.0, 'populer' => [], 'sonucsuz' => []];
            $rows = [];
            $toplam = 0;
            $sayfa = $sayfaSayisi = 1;
            $hata = 'Arama kayıtları tablosu bulunamadı. Veritabanı güncellemesini (Kod ile eşitle → Veritabanı) uygulayın.';
        }
        $this->view('admin/arama-kayitlari', ['f' => $f + ['sayfa' => $sayfa > 1 ? (string) $sayfa : ''], 'kart' => $kart, 'rows' => $rows,
            'toplam' => $toplam, 'sayfa' => $sayfa, 'sayfaSayisi' => $sayfaSayisi, 'kesik' => $kesik, 'hata' => $hata,
            'tamYonetici' => \App\Core\Auth::can('admin')]);
    }

    /** CSV (seçili süzgeç, arama ve sıralama; en çok CSV_MAX sorgu). Hücreler formül enjeksiyonuna karşı kaçışlı (IslemKaydi::csvHucre). */
    public function export(Request $req): void
    {
        $this->requirePermission('seo');
        $f = self::filtreler($req);
        $rows = array_slice(Gunluk::liste($f, $f['q'], $f['sira'], $f['q'] === '' ? self::CSV_MAX : 0)['rows'], 0, self::CSV_MAX);
        $c = [IslemKaydi::class, 'csvHucre'];
        $out = "\xEF\xBB\xBF" . implode(';', array_map($c, ['Sorgu', 'Arama sayısı', 'Gün sayısı', 'En az sonuç', 'En çok sonuç', 'İlk gün', 'Son gün'])) . "\r\n";
        foreach ($rows as $r) {
            $out .= implode(';', array_map($c, [(string) $r['sorgu'], (string) (int) $r['adet'], (string) (int) $r['gun_sayisi'], (string) (int) $r['en_az'],
                (string) (int) $r['en_cok'], (string) $r['ilk_gun'], (string) $r['son_gun']])) . "\r\n";
        }
        Audit::log('arama_kayit_disa_aktar', count($rows) . ' sorgu CSV olarak indirildi', null, 'arama kayıtları', [['süzgeç', '—', self::ozet($f)]]);
        Response::download($out, 'arama-kayitlari-' . date('Ymd-His') . '.csv', 'text/csv; charset=UTF-8');
    }

    /**
     * Silme. tur: tek (tek=<sorgu>) | secili (sorgular[]) | aralik | tumu; süzgeç alanları (aralik, bas, bit, yuzey, sonucsuz) kapsamı
     * belirler. onay=1 yoksa onay sayfası (silinecek satır sayısıyla); "tumu" onayında onay_metni = SİL.
     */
    public function delete(Request $req): void
    {
        $this->requirePermission('seo');
        $f = self::filtreler($req);
        $tek = trim($req->str('tek'));
        $tur = $tek !== '' ? 'tek' : $req->str('tur');
        if (!isset(self::SIL_TURLERI[$tur])) {
            $this->flash('error', 'Geçersiz silme isteği.');
            $this->redirect(self::geri($f));
        }
        if ($tur === 'aralik' || $tur === 'tumu') {
            $this->requirePermission('admin');
        }
        $sorgular = [];
        if ($tur === 'tek') {
            $sorgular = [mb_substr($tek, 0, 80)];
        } elseif ($tur === 'secili') {
            $ham = $req->input('sorgular', []);
            foreach (is_array($ham) ? $ham : [] as $s) {
                if (is_string($s) && trim($s) !== '') {
                    $sorgular[] = mb_substr(trim($s), 0, 80);
                }
            }
            $sorgular = array_slice(array_values(array_unique($sorgular)), 0, Gunluk::SECIM_MAX);
            if (!$sorgular) {
                $this->flash('error', 'Silmek için en az bir sorgu seçin.');
                $this->redirect(self::geri($f));
            }
        }
        $gunlukTur = $tur === 'tek' ? 'secili' : $tur;
        $onay = $req->str('onay') === '1' && ($tur !== 'tumu' || TextMatch::fold($req->str('onay_metni')) === 'sil');
        if (!$onay) {
            $this->view('admin/arama-kayitlari-sil', ['f' => $f, 'tur' => $tur, 'turAdi' => self::SIL_TURLERI[$tur], 'sorgular' => $sorgular,
                'adet' => Gunluk::sayi($gunlukTur, $f, $sorgular), 'kapsam' => self::ozet($f, $tur),
                'yanlisMetin' => $tur === 'tumu' && $req->str('onay') === '1']);
            return;
        }
        $n = Gunluk::sil($gunlukTur, $f, $sorgular);
        $hedef = $tur === 'tek' || $tur === 'secili' ? count($sorgular) . ' sorgu' : self::ozet($f, $tur);
        Audit::log('arama_kayit_sil', $n . ' arama kaydı silindi (' . self::SIL_TURLERI[$tur] . ')', null, 'arama kayıtları: ' . $hedef,
            [['kapsam', '—', self::ozet($f, $tur)], ['silinen satır', '—', (string) $n]]);
        $this->flash('success', $n . ' arama kaydı silindi.');
        $this->redirect(self::geri($f));
    }

    /**
     * GET/POST süzgeçleri. Eski ?gun=7|30|90 bağlantıları aralığa çevrilir.
     * @return array{aralik: string, bas: string, bit: string, yuzey: string, sonucsuz: string, q: string, sira: string, boyut: int}
     */
    public static function filtreler(Request $req): array
    {
        $aralik = AdminListe::secim($req, 'aralik', Gunluk::ARALIKLAR);
        if ($aralik === '' && in_array($req->str('gun'), ['7', '30', '90'], true)) {
            $aralik = $req->str('gun');
        }
        $bas = AdminListe::tarih($req, 'bas');
        $bit = AdminListe::tarih($req, 'bit');
        if ($aralik === '') {
            $aralik = $bas !== '' || $bit !== '' ? 'ozel' : '30';
        }
        if ($aralik !== 'ozel') {
            $bas = $bit = '';
        } elseif ($bas !== '' && $bit !== '' && $bas > $bit) {
            [$bas, $bit] = [$bit, $bas];
        }
        $boyut = (int) $req->str('boyut');
        return [
            'aralik' => $aralik,
            'bas' => $bas,
            'bit' => $bit,
            'yuzey' => AdminListe::secim($req, 'yuzey', ['sayfa', 'oneri']),
            'sonucsuz' => $req->str('sonucsuz') === '1' ? '1' : '',
            'q' => AdminListe::q($req),
            'sira' => AdminListe::secim($req, 'sira', Gunluk::SIRALAR, 'adet'),
            'boyut' => in_array($boyut, Gunluk::BOYUTLAR, true) ? $boyut : 25,
        ];
    }

    /** Liste adres parametreleri (varsayılanlar atılır). */
    public static function param(array $f): array
    {
        return [
            'aralik' => $f['aralik'] === '30' ? '' : $f['aralik'], 'bas' => $f['bas'], 'bit' => $f['bit'], 'yuzey' => $f['yuzey'],
            'sonucsuz' => $f['sonucsuz'], 'q' => $f['q'], 'sira' => $f['sira'] === 'adet' ? '' : $f['sira'],
            'boyut' => $f['boyut'] === 25 ? '' : (string) $f['boyut'], 'sayfa' => $f['sayfa'] ?? '',
        ];
    }

    private static function geri(array $f): string
    {
        return AdminListe::url('arama-kayitlari', ['sayfa' => ''] + self::param($f));
    }

    /** Kapsamın okunur özeti (onay sayfası ve işlem kaydı). */
    private static function ozet(array $f, string $tur = ''): string
    {
        if ($tur === 'tumu') {
            return 'tüm kayıtlar (tüm tarihler ve yüzeyler)';
        }
        [$bas, $bit] = Gunluk::tarihler($f);
        $tr = static fn (string $d): string => date('d.m.Y', (int) strtotime($d));
        $s = [$f['aralik'] === 'ozel' ? ($bas !== '' ? $tr($bas) : '…') . ' – ' . ($bit !== '' ? $tr($bit) : '…') : Gunluk::ARALIKLAR[$f['aralik']] . ' (' . $tr($bas) . ' –)'];
        $s[] = 'yüzey: ' . self::YUZEYLER[$f['yuzey']];
        if ($f['sonucsuz'] === '1') {
            $s[] = 'yalnız sonuçsuzlar';
        }
        if ($tur === '' && $f['q'] !== '') {
            $s[] = 'arama: ' . $f['q'];
        }
        return implode(', ', $s);
    }
}
