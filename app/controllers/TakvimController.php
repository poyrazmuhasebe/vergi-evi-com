<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\Request;
use App\Core\Seo;
use App\Core\Settings;
use App\Core\Takvim;
use App\Core\Tools;

/**
 * /beyanname-takvimi: beyanname ve ödeme son günleri (GET ile ay/tür süzmesi; JS gerekmez),
 * /beyanname-takvimi.ics (tüm liste ya da aynı süzgeçlerle) ve /beyanname-takvimi/{id}.ics (tek kayıt).
 */
final class TakvimController extends Controller
{
    public const UYARI = 'Tarihler kanuni sürelere göre hesaplanmıştır; GİB\'in yayımladığı vergi takvimi ve süre uzatımı duyuruları esastır.';

    public function index(Request $req): void
    {
        $f = self::filters($req);
        $all = Takvim::active();
        $rows = self::filter($all, $f);
        $bugun = (new \DateTimeImmutable('today'))->format('Y-m-d');
        $siradaki = Takvim::siradaki($rows, $bugun);

        // Bu ay ve sonrası öne; önceki aylar sayfanın sonunda daraltılmış "Geçmiş aylar" bölümünde (çapa bağlantısı açar)
        $ayBasi = substr($bugun, 0, 7) . '-01';
        $gruplar = [];
        $gecmis = [];
        $gecmisSay = 0;
        foreach ($rows as $r) {
            $ym = substr((string) $r['tarih'], 0, 7);
            if ((string) $r['tarih'] < $ayBasi) {
                $gecmis[$ym][] = $r;
                $gecmisSay++;
            } else {
                $gruplar[$ym][] = $r;
            }
        }
        krsort($gecmis); // en yakın geçmiş ay üstte
        $yilMetni = Takvim::yilMetni($all, $bugun);

        $araclar = [];
        foreach (Tools::active() as $t) {
            $araclar[(string) $t['slug']] = (string) ($t['menu_label'] ?: $t['name']);
        }

        $seo = Seo::for('takvim', [
            'title' => '{yil} Beyanname ve Ödeme Takvimi: KDV, Muhtasar, SGK',
            'description' => '{yil} vergi beyanname ve ödeme son günleri: KDV, muhtasar ve prim hizmet, damga, geçici vergi, gelir ve kurumlar vergisi, SGK ve e-Defter; takvime ekleyin.',
            'canonical' => '/beyanname-takvimi',
        ]);
        // {yil} (seo_meta 'takvim' varsayılanı, migration 0072): yıl sabit yazılmaz, yıl devrinde eskimez
        foreach (['title', 'description', 'ogTitle', 'ogDescription'] as $k) {
            $seo->{$k} = Takvim::yerTut((string) $seo->{$k}, $yilMetni);
        }
        if ($f['aktif']) {
            $seo->robots = 'noindex,follow';
        }
        $seo->breadcrumbs([['Ana Sayfa', '/'], ['Beyanname Takvimi', '/beyanname-takvimi']]);
        $seo->addSchema([
            '@context' => 'https://schema.org', '@type' => 'CollectionPage', 'name' => $yilMetni . ' Beyanname ve Ödeme Takvimi',
            'url' => url('/beyanname-takvimi'), 'inLanguage' => 'tr-TR',
            'publisher' => \App\Core\Seo::orgRef(),
        ]);

        $this->view('pages/takvim', [
            'seo' => $seo, 'f' => $f, 'gruplar' => $gruplar, 'gecmis' => $gecmis, 'gecmisSay' => $gecmisSay, 'toplam' => count($all), 'say' => count($rows),
            'siradaki' => $siradaki, 'bugun' => $bugun, 'araclar' => $araclar, 'yil' => $yilMetni,
            'icsUrl' => path('/beyanname-takvimi.ics') . self::query($f),
            // Abonelik adresi ay süzgecini taşımaz (tek aya abonelik anlamsız); kitle ve tür süzgeci korunur.
            'aboneUrl' => url('/beyanname-takvimi.ics') . self::query(['ay' => 0] + $f),
        ]);
    }

    public function icsAll(Request $req): void
    {
        $f = self::filters($req);
        $rows = self::filter(Takvim::active(), $f);
        $ad = 'Beyanname ve Ödeme Takvimi' . ($f['kitle'] !== '' ? ' — ' . Takvim::KITLELER[$f['kitle']][0] : '')
            . ($f['tur'] !== '' ? ' — ' . Takvim::TURLER[$f['tur']] : '') . ($f['ay'] > 0 ? ' — ' . Takvim::AYLAR[$f['ay']] : '');
        self::sendIcs($rows, $ad, 'beyanname-takvimi.ics');
    }

    public function icsOne(Request $req, string $id): void
    {
        if (!ctype_digit($id)) {
            App::notFound();
        }
        $row = null;
        foreach (Takvim::active() as $r) {
            if ((int) $r['id'] === (int) $id) {
                $row = $r;
                break;
            }
        }
        if ($row === null) {
            App::notFound();
        }
        self::sendIcs([$row], 'Beyanname ve Ödeme Takvimi', 'beyanname-takvimi-' . (int) $row['id'] . '.ics');
    }

    /** @param array<int, array> $rows */
    private static function sendIcs(array $rows, string $calName, string $file): never
    {
        $host = (string) (parse_url(Request::baseUrl(), PHP_URL_HOST) ?: 'localhost');
        $body = Takvim::ics($rows, $host, $calName, static fn (array $r): string => url('/beyanname-takvimi') . '#t-' . (int) $r['id']);
        header('Content-Type: text/calendar; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $file . '"');
        header('X-Content-Type-Options: nosniff');
        // Takvim dosyası arama sonucunda yer almaz. robots.txt ile engellenmez: engellenirse bu başlık okunamaz.
        header('X-Robots-Tag: noindex');
        header('Cache-Control: ' . (Request::hostTrusted() ? 'public, max-age=3600' : 'private, no-store'));
        header('Content-Length: ' . strlen($body));
        echo $body;
        exit;
    }

    /** @return array{ay:int, tur:string, kitle:string, aktif:bool} */
    public static function filters(Request $req): array
    {
        $ay = $req->query('ay');
        $ay = is_string($ay) && ctype_digit($ay) && (int) $ay >= 1 && (int) $ay <= 12 ? (int) $ay : 0;
        $tur = $req->query('tur');
        $tur = is_string($tur) && isset(Takvim::TURLER[$tur]) ? $tur : '';
        $kitle = $req->query('kitle');
        $kitle = is_string($kitle) && isset(Takvim::KITLELER[$kitle]) ? $kitle : '';
        return ['ay' => $ay, 'tur' => $tur, 'kitle' => $kitle, 'aktif' => $ay > 0 || $tur !== '' || $kitle !== ''];
    }

    /** @param array<int, array> $rows @return array<int, array> */
    public static function filter(array $rows, array $f): array
    {
        return array_values(array_filter($rows, static fn ($r) => ($f['ay'] === 0 || (int) substr((string) $r['tarih'], 5, 2) === $f['ay'])
            && ($f['tur'] === '' || $r['tur'] === $f['tur'])
            && (($f['kitle'] ?? '') === '' || Takvim::kitle((string) $r['tur']) === $f['kitle'])));
    }

    /** Süzgeç sorgu dizgesi ("?ay=3&tur=kdv" ya da boş). */
    public static function query(array $f): string
    {
        $q = array_filter(['ay' => $f['ay'] ?: null, 'kitle' => ($f['kitle'] ?? '') ?: null, 'tur' => $f['tur'] ?: null]);
        return $q ? '?' . http_build_query($q) : '';
    }
}
