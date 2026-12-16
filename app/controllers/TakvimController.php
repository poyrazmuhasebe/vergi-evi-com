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
        $bugun = self::bugun();
        $all = Takvim::active();
        // Sayfa yalnız bugün ve sonrasını gösterir: son günü geçmiş kayıt listede yer almaz, bugün son gün olan kalır.
        $gelecek = self::gelecek($all, $bugun);
        $rows = self::filter($gelecek, $f);
        // "Sıradaki" ay süzgecinden bağımsızdır (Ocak seçiliyken Aralık'taki son gün sıradakidir); listede yoksa gösterilmez.
        $siradaki = Takvim::siradaki(self::filter($gelecek, ['ay' => ''] + $f), $bugun);
        if ($siradaki !== null && !in_array((int) $siradaki['id'], array_map(static fn ($r) => (int) $r['id'], $rows), true)) {
            $siradaki = null;
        }

        $gruplar = [];
        foreach ($rows as $r) {
            $gruplar[substr((string) $r['tarih'], 0, 7)][] = $r;
        }
        $yilMetni = Takvim::yilMetni($gelecek, $bugun); // başlıktaki yıllar sayfada gösterilen kayıtlarla aynı

        $araclar = [];
        foreach (Tools::active() as $t) {
            $araclar[(string) $t['slug']] = (string) ($t['menu_label'] ?: $t['name']);
        }

        $seo = Seo::for('takvim', [
            'title' => '{yil} Beyanname ve Ödeme Takvimi: KDV, Muhtasar, SGK',
            'description' => '{yil} vergi beyanname ve ödeme son günleri: KDV, muhtasar ve prim hizmet, damga, geçici vergi, gelir ve kurumlar vergisi, SGK ve e-Defter; takvime ekleyin.',
            'canonical' => '/beyanname-takvimi',
        ]);
        // {yil}: yıl sabit yazılmaz, yıl devrinde eskimez
        foreach (['title', 'description', 'ogTitle', 'ogDescription'] as $k) {
            $seo->{$k} = Takvim::yerTut((string) $seo->{$k}, $yilMetni);
        }
        if ($f['aktif']) {
            $seo->robots = 'noindex,follow';
        }
        $seo->breadcrumbs([['Ana Sayfa', '/'], ['Beyanname Takvimi', '/beyanname-takvimi']]);
        $seo->addSchema([
            '@context' => 'https://schema.org', '@type' => 'CollectionPage', 'name' => $yilMetni . ' Beyanname ve Ödeme Takvimi',
            'description' => $seo->description, 'url' => url('/beyanname-takvimi'), 'inLanguage' => 'tr-TR',
            'isPartOf' => ['@id' => url('/') . '#website'], 'breadcrumb' => ['@id' => url('/beyanname-takvimi') . '#breadcrumb'],
            'publisher' => \App\Core\Seo::orgRef(),
        ] + (($d = \App\Core\Database::instance()->value('SELECT MAX(updated_at) FROM takvim WHERE is_active = 1')) && strtotime((string) $d)
            ? ['dateModified' => date('c', (int) strtotime((string) $d))] : []));

        $this->view('pages/takvim', [
            'seo' => $seo, 'f' => $f, 'gruplar' => $gruplar, 'toplam' => count($gelecek), 'say' => count($rows),
            'aylar' => self::aySecenekleri($gelecek, $f['ay']),
            'siradaki' => $siradaki, 'araclar' => $araclar, 'yil' => $yilMetni,
            // İndirilen dosya sayfadaki listenin kopyasıdır (yalnız bugün ve sonrası).
            'icsUrl' => path('/beyanname-takvimi.ics') . self::query(['gelecek' => true] + $f),
            // Abonelik geçmişi de taşır (takvim uygulamasındaki geçmiş son günler silinmesin) ve ay süzgecini almaz
            // (tek aya abonelik anlamsız); kitle ve tür süzgeci korunur.
            'aboneUrl' => url('/beyanname-takvimi.ics') . self::query(['ay' => '', 'gelecek' => false] + $f),
        ]);
    }

    /**
     * Süzgeçli ya da süzgeçsiz tüm liste. Varsayılan geçmiş kayıtları da içerir (abonelik adresi bu biçimdedir);
     * ?gelecek=1 yalnız bugün ve sonrasını verir (sayfadaki indirme bağlantısı).
     */
    public function icsAll(Request $req): void
    {
        $f = self::filters($req);
        $rows = Takvim::active();
        if ($f['gelecek']) {
            $rows = self::gelecek($rows, self::bugun());
        }
        $rows = self::filter($rows, $f);
        $ad = 'Beyanname ve Ödeme Takvimi' . ($f['kitle'] !== '' ? ' — ' . Takvim::KITLELER[$f['kitle']][0] : '')
            . ($f['tur'] !== '' ? ' — ' . Takvim::TURLER[$f['tur']] : '')
            . ($f['ay'] !== '' ? ' — ' . Takvim::donem((int) substr($f['ay'], 0, 4), (int) substr($f['ay'], 5, 2)) : '');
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

    /** Sabit "bugün" (Y-m-d; testler), null → gerçek gün. */
    private static ?string $bugunSabit = null;

    public static function bugunAyarla(?string $ymd): void
    {
        self::$bugunSabit = $ymd;
    }

    public static function bugun(): string
    {
        return self::$bugunSabit ?? \App\Core\Saat::bugun()->format('Y-m-d');
    }

    /** @param array<int, array> $rows @return array<int, array> bugün ve sonrasındaki kayıtlar */
    public static function gelecek(array $rows, string $bugun): array
    {
        return array_values(array_filter($rows, static fn ($r) => (string) $r['tarih'] >= $bugun));
    }

    /**
     * Ay süzgecinin seçenekleri (değer YYYY-MM => "Ocak 2027"): kitle/tür süzgecinden bağımsız, verilen (gelecek) kayıtların ayları.
     * Seçili ay listede yoksa (kayıtları bitmiş ya da elle yazılmış ay) o da eklenir; seçim kutusu süzgeci doğru göstersin.
     * @param array<int, array> $rows @return array<string, string>
     */
    public static function aySecenekleri(array $rows, string $secili = ''): array
    {
        $aylar = [];
        foreach ($rows as $r) {
            $aylar[substr((string) $r['tarih'], 0, 7)] = true;
        }
        if ($secili !== '') {
            $aylar[$secili] = true;
        }
        ksort($aylar);
        $out = [];
        foreach (array_keys($aylar) as $ym) {
            $out[(string) $ym] = Takvim::donem((int) substr((string) $ym, 0, 4), (int) substr((string) $ym, 5, 2));
        }
        return $out;
    }

    /**
     * ?ay= değeri: YYYY-MM; eski bağlantılardaki 1–12, bugünden itibaren o ayın ilk gelen yılına eşlenir
     * (Aralık 2026'da ay=12 → 2026-12, ay=1 → 2027-01). Geçersiz değer: '' (tüm aylar).
     */
    public static function ayCoz(mixed $ay, string $bugun, array $aylar = []): string
    {
        if (!is_string($ay)) {
            return '';
        }
        if (preg_match('/^(20\d\d)-(0[1-9]|1[0-2])$/D', $ay)) {
            return $ay;
        }
        if (ctype_digit($ay) && strlen($ay) <= 2 && (int) $ay >= 1 && (int) $ay <= 12) {
            // Kaydı olan ilk gelen ay tercih edilir (ayın kayıtları bittiyse sonraki yılınki); yoksa takvim aritmetiği
            sort($aylar);
            foreach ($aylar as $ym) {
                if (is_string($ym) && str_ends_with($ym, sprintf('-%02d', (int) $ay)) && $ym >= substr($bugun, 0, 7)) {
                    return $ym;
                }
            }
            $yil = (int) substr($bugun, 0, 4) + ((int) $ay < (int) substr($bugun, 5, 2) ? 1 : 0);
            return sprintf('%04d-%02d', $yil, (int) $ay);
        }
        return '';
    }

    /** @return array{ay:string, tur:string, kitle:string, gelecek:bool, aktif:bool} */
    public static function filters(Request $req): array
    {
        $ay = self::ayCoz($req->query('ay'), self::bugun(), array_keys(self::aySecenekleri(self::gelecek(Takvim::active(), self::bugun()))));
        $tur = $req->query('tur');
        $tur = is_string($tur) && isset(Takvim::TURLER[$tur]) ? $tur : '';
        $kitle = $req->query('kitle');
        $kitle = is_string($kitle) && isset(Takvim::KITLELER[$kitle]) ? $kitle : '';
        // gelecek yalnız .ics'te anlamlıdır (sayfa her zaman bugün ve sonrasını gösterir); görünür süzgeç sayılmaz
        $gelecek = $req->query('gelecek') === '1';
        return ['ay' => $ay, 'tur' => $tur, 'kitle' => $kitle, 'gelecek' => $gelecek, 'aktif' => $ay !== '' || $tur !== '' || $kitle !== ''];
    }

    /** @param array<int, array> $rows @return array<int, array> */
    public static function filter(array $rows, array $f): array
    {
        $ay = is_string($f['ay'] ?? null) ? $f['ay'] : '';
        return array_values(array_filter($rows, static fn ($r) => ($ay === '' || substr((string) $r['tarih'], 0, 7) === $ay)
            && (($f['tur'] ?? '') === '' || $r['tur'] === $f['tur'])
            && (($f['kitle'] ?? '') === '' || Takvim::kitle((string) $r['tur']) === $f['kitle'])));
    }

    /** Süzgeç sorgu dizgesi ("?ay=2027-03&tur=kdv" ya da boş). */
    public static function query(array $f): string
    {
        $q = array_filter(['ay' => ($f['ay'] ?? '') ?: null, 'kitle' => ($f['kitle'] ?? '') ?: null, 'tur' => ($f['tur'] ?? '') ?: null,
            'gelecek' => !empty($f['gelecek']) ? 1 : null]);
        return $q ? '?' . http_build_query($q) : '';
    }
}
