<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\RateLimit;
use App\Core\Request;
use App\Core\Seo;

/**
 * /hata-bildir: araç ve içeriklerdeki hataların bildirimi. Kayıtlar Yönetim → Hata bildirimleri'nde listelenir; e-posta gönderilmez.
 * Kişisel veri: IP saklanmaz (hız sınırı geri döndürülemez özetle tutulur), e-posta isteğe bağlıdır (1 yıl sonra silinir).
 */
final class HataBildirController extends Controller
{
    public function form(Request $req): void
    {
        $sayfa = self::sayfa((string) ($req->query('sayfa') ?? ''));
        $this->render($sayfa, null, null);
    }

    public function submit(Request $req): void
    {
        $sayfa = self::sayfa($req->str('sayfa'));
        $old = ['aciklama' => mb_substr($req->str('aciklama'), 0, 3000), 'eposta' => mb_substr($req->str('eposta'), 0, 190)];
        // Gizli tuzak alan: insanlar görmez; doluysa bot kabul edilir (başarılı gibi yanıtlanır, kaydedilmez)
        if ($req->str('web_adresi') !== '') {
            $this->render($sayfa, null, 'Bildiriminiz alındı. Teşekkür ederiz.');
            return;
        }
        $hata = null;
        if (mb_strlen($old['aciklama']) < 10) {
            $hata = 'Lütfen hatayı en az birkaç sözcükle açıklayın (en az 10 karakter).';
        } elseif ($old['eposta'] !== '' && !filter_var($old['eposta'], FILTER_VALIDATE_EMAIL)) {
            $hata = 'E-posta adresi geçerli değil. İsterseniz boş bırakabilirsiniz.';
        } elseif (!RateLimit::hit('hata-bildir:' . RateLimit::istemci($req->ip()), 5, 3600)) {
            $hata = 'Kısa sürede çok fazla bildirim gönderildi. Lütfen bir süre sonra tekrar deneyin.';
        }
        if ($hata !== null) {
            $this->render($sayfa, $hata, null, $old);
            return;
        }
        Database::instance()->insert('hata_bildirimleri', [
            'sayfa' => $sayfa, 'aciklama' => $old['aciklama'], 'eposta' => $old['eposta'],
            'durum' => 'yeni', 'yonetici_notu' => '', 'created_at' => Database::now(), 'updated_at' => Database::now(),
        ]);
        $this->render($sayfa, null, 'Bildiriminiz alındı. Teşekkür ederiz; inceledikten sonra gerekirse sayfayı düzelteceğiz.');
    }

    /** Yalnız site içi yol kabul edilir (açık yönlendirme / dış adres yok). */
    private static function sayfa(string $s): string
    {
        $s = trim($s);
        if (preg_match('#^https?://#i', $s)) {
            $s = (string) parse_url($s, PHP_URL_PATH);
        }
        if (!preg_match('#^/[a-z0-9/_-]{0,250}$#', $s) || str_contains($s, '//')) {
            return '';
        }
        return $s;
    }

    private function render(string $sayfa, ?string $hata, ?string $tamam, array $old = []): void
    {
        $seo = Seo::for('page:hata-bildir', [
            'title' => 'Hata Bildir',
            'description' => 'Hesaplama araçlarında ya da sayfa içeriklerinde fark ettiğiniz hatayı bildirin; bildirimler incelenir ve gerekirse sayfa düzeltilir.',
            'canonical' => '/hata-bildir',
        ]);
        $seo->robots = 'noindex,follow';
        $seo->breadcrumbs([['Ana Sayfa', '/'], ['Hata Bildir', '/hata-bildir']]);
        header('Cache-Control: no-store');
        $this->view('pages/hata-bildir', ['seo' => $seo, 'sayfa' => $sayfa, 'hata' => $hata, 'tamam' => $tamam, 'old' => $old]);
    }
}
