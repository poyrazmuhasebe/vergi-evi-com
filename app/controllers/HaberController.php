<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\Duyurular;
use App\Core\Request;
use App\Core\Seo;

/**
 * /haberler: yalnız resmî kurum sitelerinden (gov.tr) toplanan haber ve duyuruların başlık + bağlantı listesi (en yeni üstte).
 * Kuruma göre süzgeç (?kaynak=) ve sayfalama (?sayfa=) düz GET bağlantılarıdır; JS gerekmez.
 * Süzgeçli görünüm ana listenin alt kümesi olduğundan dizinlenmez (noindex,follow; canonical ana liste).
 * Sayfalı görünüm (?sayfa=N) kendi adresini canonical verir: eski kayıtlara giden bağlantılar taranabilsin.
 */
final class HaberController extends Controller
{
    public const SAYFA_BOYUTU = 30;

    public function index(Request $req): void
    {
        $kaynaklar = Duyurular::kaynaklar();
        $kaynak = $req->query('kaynak');
        $kaynak = is_string($kaynak) ? trim($kaynak) : '';
        if ($kaynak !== '' && !isset($kaynaklar[$kaynak])) {
            App::notFound(); // bilinmeyen kurum: boş liste yerine 404 (yinelenen ince sayfa oluşmasın)
        }
        $sayfaHam = $req->query('sayfa');
        $sayfa = is_string($sayfaHam) && ctype_digit($sayfaHam) && strlen($sayfaHam) < 7 ? max(1, (int) $sayfaHam) : 1;

        $sonuc = Duyurular::liste($kaynak !== '' ? $kaynak : null, $sayfa, self::SAYFA_BOYUTU);
        $toplam = (int) ($sonuc['toplam'] ?? 0);
        $toplamSayfa = max(1, (int) ceil($toplam / self::SAYFA_BOYUTU));
        if ($sayfa > $toplamSayfa) {
            App::notFound();
        }
        $kayitlar = [];
        foreach ((array) ($sonuc['kayitlar'] ?? []) as $r) {
            if (is_array($r)) {
                $kayitlar[] = $r;
            }
        }

        $seo = Seo::for('haberler', [
            'title' => 'Duyurular: {kurumlar}',
            'description' => 'Yalnız resmî kurum sitelerinden toplanan duyurular ({kurumlar_tam}): başlık, tarih ve kurumun kendi sayfasına bağlantı.',
            'canonical' => '/haberler' . ($kaynak === '' && $sayfa > 1 ? '?sayfa=' . $sayfa : ''),
        ]);
        // Kurum adları koddaki kaynak listesinden: panelde yazılmış metindeki yer tutucular da doldurulur (açıklamada uzun liste kısa
        // adlarla; sayfanın giriş metninde tam adlar)
        $yer = ['{kurumlar}' => Duyurular::kurumMetni(true), '{kurumlar_tam}' => Duyurular::kurumMetni()];
        foreach (['title', 'description', 'ogTitle', 'ogDescription'] as $alan) {
            $seo->{$alan} = strtr((string) $seo->{$alan}, $yer);
        }
        // Süzgeçli görünüm beyanname takvimindeki kalıpla aynı: noindex,follow + canonical ana liste
        if ($kaynak !== '') {
            $seo->title .= ' — ' . $kaynaklar[$kaynak]['ad'];
            $seo->robots = 'noindex,follow';
        }
        if ($sayfa > 1) {
            $seo->title .= ' (Sayfa ' . $sayfa . ')';
            // Sayfalar aynı açıklamayı taşımasın; sayfa numarası başa gelir, sınırı aşan kuyruk sözcük sınırında kısalır
            $on = 'Sayfa ' . $sayfa . ': ';
            $d = $seo->description;
            if (mb_strlen($on . $d) > Seo::DESCRIPTION_MAX) {
                $d = mb_substr($d, 0, Seo::DESCRIPTION_MAX - mb_strlen($on) - 1);
                $d = (string) preg_replace('/\s+\S*$/u', '', $d) . '…';
            }
            $seo->description = $on . $d;
        }
        $seo->breadcrumbs([['Ana Sayfa', '/'], ['Haberler', '/haberler']]);
        $seo->addSchema([
            '@context' => 'https://schema.org', '@type' => 'CollectionPage', 'name' => 'Resmî kurum haberleri ve duyuruları',
            'url' => url('/haberler'), 'inLanguage' => 'tr-TR', 'publisher' => Seo::orgRef(),
        ]);

        $this->view('pages/haberler', [
            'seo' => $seo, 'kaynaklar' => $kaynaklar, 'kaynak' => $kaynak, 'sayfa' => $sayfa, 'toplamSayfa' => $toplamSayfa,
            'toplam' => $toplam, 'kayitlar' => $kayitlar, 'kurumlarTam' => Duyurular::kurumMetni(false, PHP_INT_MAX),
            'kartlar' => Duyurular::baglantiKartlari(),
        ]);
    }

    /** Süzgeç ve sayfa korunarak liste adresi (yol; path() ile basılır). */
    public static function adres(string $kaynak, int $sayfa): string
    {
        $q = array_filter(['kaynak' => $kaynak, 'sayfa' => $sayfa > 1 ? (string) $sayfa : ''], static fn (string $v): bool => $v !== '');
        return '/haberler' . ($q ? '?' . http_build_query($q) : '');
    }

    /**
     * Gösterilecek tarih (Duyurular::liste kaydı): kaynakta yayım tarihi varsa o; yoksa toplayıcının bulduğu gün (tarih_kaynakta = false;
     * sayfada ayrıca belirtilir). Kaynağın ilk çekiminde bulunan tarihsiz kayıt (ilk_cekim) eski olabilir; bulunduğu gün yeni sanılacağı
     * için gösterilmez → belirtilmemis.
     * @return array{tarih: string, bulundu: bool, belirtilmemis: bool}|null
     */
    public static function tarih(array $r): ?array
    {
        if (!empty($r['ilk_cekim']) && empty($r['tarih_kaynakta'])) {
            return ['tarih' => '', 'bulundu' => false, 'belirtilmemis' => true];
        }
        $t = (string) ($r['tarih'] ?? '');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}/', $t) || strtotime(substr($t, 0, 10)) === false) {
            return null;
        }
        return ['tarih' => substr($t, 0, 10), 'bulundu' => empty($r['tarih_kaynakta']), 'belirtilmemis' => false];
    }
}
