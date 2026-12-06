<?php
declare(strict_types=1);

namespace App\Core\Guncelleme;

use App\Core\Database;
use App\Core\Formul\Arac;
use App\Core\Formul\Kayit;
use App\Core\Formul\Plan;
use App\Core\Formul\Tanim;
use App\Core\Request;
use App\Core\Tax;
use App\Core\Tools;

/**
 * Gölge duman denetimleri (OG v2 §2.2, kategori F): Golge kaydedilmemiş değerleri yazdıktan sonra AYNI süreçte çalışır — ek süreç,
 * exec/proc_open, HTTP ya da ikinci veritabanı gerekmez (cPanel paylaşımlı hostingde de çalışır).
 *
 *  1. sayfalar(): modülü olan her aktif aracın sayfası girdisiz GET olarak ToolController::show ile çizilir (dev/tests/_render.php
 *     mantığı): istisna, PHP uyarısı/bildirimi, <h1 yok, HTML < 2000 bayt ya da görünür NaN/INF → sorun. Her sayfanın okuduğu
 *     parametreler Tax::izle ile kaydedilir (etki eşlemesi). Web isteğinde (panel) çağrılırsa başlıklar ve yanıt kodu geri yüklenir.
 *  2. tabanTestleri(): app/tools/<modul>/formul.json'daki değiştirilemez taban test vakaları, vaka vaka, okunan parametreler kaydedilerek.
 *  3. ekDenetimler: kurucuya verilen ek denetimler (callable(): string[] sorunlar). Dalga 2 ortak sayfalar / testler buradan takılır.
 *
 * Karşılaştırma (karsilastir): sayfa ve vakalar uygulama ÖNCESİ (taban) ve SONRASI çalıştırılır; yalnız YENİ sorunlar sayılır (canlıda
 * zaten bozuk bir sayfa her güncellemeyi sonsuza dek karantinaya düşürmesin; taban sorunları bilgi olarak raporlanır):
 *  - sayfa: tabanda temiz, sonra sorunlu → F.
 *  - değişen parametrelerden HİÇBİRİNİ okumayan vaka: sonuç birebir aynı kalmalı (aksi F: parametreden bağımsız hesap bozuldu).
 *  - değişen parametreyi okuyan vaka: beklenen sonuç değişebilir (değer değişti); ama formül hatası ya da sonlu olmayan (NaN/INF) çıktı
 *    tabanda yokken ortaya çıkarsa F.
 */
final class Duman
{
    private static bool $calisiyor = false;

    /**
     * @param array<int, callable(): array> $ekDenetimler her biri sorun metinleri listesi döndürür (boş = temiz); istisna = sorun
     * @param array<int, array<string, mixed>>|null $araclar tools satırları (null → Tools::active())
     */
    public function __construct(private array $ekDenetimler = [], private ?array $araclar = null)
    {
    }

    /** Duman sırasında mı (yan etkili bileşenler kendini kapatabilsin). */
    public static function calisiyor(): bool
    {
        return self::$calisiyor;
    }

    /**
     * @param (callable(): void)|null $nobetci her sayfadan sonra çağrılır (örtük commit / süre denetimi; istisna atarak durdurur)
     * @return array{sayfa: int, sorunlar: array<string, string[]>, iz: array<string, string[]>}
     */
    public function sayfalar(?callable $nobetci = null): array
    {
        $yedek = [$_GET, $_POST, $_SERVER['REQUEST_METHOD'] ?? null, $_SERVER['REQUEST_URI'] ?? null];
        $web = PHP_SAPI !== 'cli';
        $basliklar = $web && !headers_sent() ? headers_list() : [];
        $kod = $web ? http_response_code() : false;
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['HTTP_HOST'] ??= 'localhost';
        $_SERVER['SCRIPT_NAME'] ??= '/index.php';
        $_GET = [];
        $_POST = [];
        $out = ['sayfa' => 0, 'sorunlar' => [], 'iz' => []];
        self::$calisiyor = true;
        try {
            foreach ($this->araclar ?? Tools::active() as $tool) {
                $modul = (string) ($tool['module'] ?? '');
                $manifest = $modul !== '' ? Tools::manifest($modul) : null;
                if (!$manifest || !isset($manifest['render']) || $modul === 'earsiv') {
                    continue; // e-Arşiv oturum/GİB gerektirir
                }
                $slug = (string) $tool['slug'];
                $_SERVER['REQUEST_URI'] = '/araclar/' . $slug;
                $sorun = [];
                $html = '';
                set_error_handler(static function (int $no, string $msg, string $file, int $line) use (&$sorun): bool {
                    if (str_contains($msg, 'headers already sent') || str_contains($msg, 'Cannot modify header') || str_contains($msg, 'Cannot set response code')) {
                        return true; // CLI'da önceki çıktı yüzünden; sayfa hatası değil
                    }
                    $sorun[] = $msg . ' (' . basename($file) . ':' . $line . ')';
                    return true;
                });
                ob_start();
                $iz = [];
                try {
                    Tax::izle(static function () use ($slug, $tool): void {
                        (new \App\Controllers\ToolController())->show(new Request(), Tools::bySlug($slug) ?? $tool);
                    }, $iz);
                } catch (\Throwable $e) {
                    $sorun[] = (new \ReflectionClass($e))->getShortName() . ': ' . mb_substr($e->getMessage(), 0, 200);
                } finally {
                    $html = (string) ob_get_clean();
                    restore_error_handler();
                }
                if ($sorun === []) {
                    if (!str_contains($html, '<h1') || strlen($html) <= 2000) {
                        $sorun[] = 'Sayfa içeriksiz (<h1 yok ya da çok kısa).';
                    } elseif (preg_match('/>[^<]*(?<![\w.-])(NaN|-?INF)(?![\w.-])[^<]*</', $html, $m)) {
                        $sorun[] = 'Sayfada sonlu olmayan sayı: ' . $m[1];
                    }
                }
                $out['sayfa']++;
                $out['iz'][$slug] = $iz;
                if ($sorun !== []) {
                    $out['sorunlar'][$slug] = array_slice($sorun, 0, 5);
                }
                if ($nobetci !== null) {
                    $nobetci();
                }
            }
        } finally {
            self::$calisiyor = false;
            [$_GET, $_POST] = [$yedek[0], $yedek[1]];
            foreach (['REQUEST_METHOD' => $yedek[2], 'REQUEST_URI' => $yedek[3]] as $k => $v) {
                if ($v === null) {
                    unset($_SERVER[$k]);
                } else {
                    $_SERVER[$k] = $v;
                }
            }
            \App\Core\Tax::setDate(null);
            if ($web && !headers_sent()) {
                // Panel isteği: araç sayfalarının başlıkları (CSP, içerik türü…) JSON yanıtına karışmasın
                header_remove();
                foreach ($basliklar as $b) {
                    header($b, false);
                }
                if (is_int($kod)) {
                    http_response_code($kod);
                }
            }
        }
        return $out;
    }

    /**
     * Formül taban testleri, vaka vaka. Anahtar "modul#sıra".
     * @return array<string, array{ad: string, gecti: bool, formul_hatasi: bool, sonlu: bool, ozet: string, anahtarlar: string[]}>
     */
    public function tabanTestleri(?callable $nobetci = null): array
    {
        $out = [];
        $moduller = [];
        foreach ($this->araclar ?? Tools::active() as $tool) {
            $m = (string) ($tool['module'] ?? '');
            if ($m !== '' && preg_match('/^[a-z0-9_]{1,60}$/', $m)) {
                $moduller[$m] = true;
            }
        }
        self::$calisiyor = true;
        try {
            foreach (array_keys($moduller) as $modul) {
                $kod = Arac::kodTanimi($modul);
                $testler = is_array($kod['testler'] ?? null) ? array_values(array_filter($kod['testler'], 'is_array')) : [];
                if ($testler === []) {
                    continue;
                }
                $derli = Arac::derli($modul);
                if ($derli === null) {
                    try {
                        $derli = Tanim::derle($kod, Arac::izinliParametreler());
                    } catch (\Throwable) {
                        continue; // kod tanımı derlenemiyor: taban testi yok (araç kod hesabıyla çalışır; sayfa dumanı kapsar)
                    }
                }
                foreach ($testler as $i => $v) {
                    $d = $derli;
                    $d['kaynak']['testler'] = [$v];
                    $okunan = [];
                    $param = static function (string $k) use (&$okunan): mixed {
                        $okunan[$k] = true;
                        return Arac::paramOku($k);
                    };
                    try {
                        $r = Tanim::testler($d, $param, true)[0] ?? null;
                    } catch (\Throwable $e) {
                        $r = ['ad' => (string) ($v['ad'] ?? ''), 'gecti' => false, 'mesaj' => 'Formül hatası: ' . (new \ReflectionClass($e))->getShortName(), 'ciktilar' => null];
                    }
                    if ($r === null) {
                        continue;
                    }
                    $sonlu = true;
                    $norm = self::normal($r['ciktilar'], $sonlu);
                    $anahtarlar = array_keys($okunan);
                    sort($anahtarlar);
                    $out[$modul . '#' . $i] = ['ad' => (string) $r['ad'], 'gecti' => (bool) $r['gecti'],
                        'formul_hatasi' => str_starts_with((string) $r['mesaj'], 'Formül hatası'), 'sonlu' => $sonlu,
                        'ozet' => hash('sha256', (string) json_encode([$r['gecti'], $norm])), 'anahtarlar' => $anahtarlar];
                }
                if ($nobetci !== null) {
                    $nobetci();
                }
            }
        } finally {
            self::$calisiyor = false;
        }
        return $out;
    }

    /** @return string[] ek denetimlerin sorunları */
    public function ekDenetimler(): array
    {
        $out = [];
        foreach ($this->ekDenetimler as $i => $f) {
            try {
                foreach ((array) $f() as $s) {
                    $out[] = 'Ek denetim ' . ($i + 1) . ': ' . mb_substr((string) $s, 0, 200);
                }
            } catch (\Throwable $e) {
                $out[] = 'Ek denetim ' . ($i + 1) . ': ' . (new \ReflectionClass($e))->getShortName() . ': ' . mb_substr($e->getMessage(), 0, 200);
            }
        }
        return $out;
    }

    /**
     * Önce/sonra karşılaştırması.
     * @param array{sayfalar: array, testler: array} $once
     * @param array{sayfalar: array, testler: array, ek: string[]} $sonra
     * @param string[] $degisen değişen parametre anahtarları
     * @return array{sorunlar: string[], onceden: string[], etkilenen: string[], degisen_vaka: int}
     */
    public static function karsilastir(array $once, array $sonra, array $degisen): array
    {
        $degisen = array_fill_keys(array_map(static fn ($k) => Tax::ALIASES[$k] ?? $k, $degisen), true);
        $sorunlar = [];
        $onceden = [];
        foreach ($sonra['sayfalar']['sorunlar'] as $slug => $s) {
            if (isset($once['sayfalar']['sorunlar'][$slug])) {
                $onceden[] = 'Sayfa ' . $slug . ' uygulamadan önce de sorunlu: ' . $s[0];
            } else {
                $sorunlar[] = 'Sayfa ' . $slug . ': ' . $s[0];
            }
        }
        $degisenVaka = 0;
        foreach ($sonra['testler'] as $id => $t) {
            $o = $once['testler'][$id] ?? null;
            if ($o === null) {
                continue;
            }
            $bagli = array_intersect_key(array_fill_keys(array_merge($o['anahtarlar'], $t['anahtarlar']), true), $degisen) !== [];
            if (!$bagli) {
                if ($o['ozet'] !== $t['ozet']) {
                    $sorunlar[] = 'Formül vakası ' . $id . ' (' . $t['ad'] . '): değişen parametreyi okumadığı hâlde sonucu değişti.';
                }
                continue;
            }
            if ($t['formul_hatasi'] && !$o['formul_hatasi']) {
                $sorunlar[] = 'Formül vakası ' . $id . ' (' . $t['ad'] . '): yeni değerle formül hatası.';
            } elseif (!$t['sonlu'] && $o['sonlu']) {
                $sorunlar[] = 'Formül vakası ' . $id . ' (' . $t['ad'] . '): yeni değerle sonlu olmayan sonuç (NaN/INF).';
            } elseif ($o['ozet'] !== $t['ozet']) {
                $degisenVaka++;
            }
        }
        foreach ($sonra['ek'] ?? [] as $s) {
            $sorunlar[] = $s;
        }
        $etkilenen = [];
        foreach ($sonra['sayfalar']['iz'] as $slug => $iz) {
            if (array_intersect_key(array_fill_keys($iz, true), $degisen) !== []) {
                $etkilenen[] = (string) $slug;
            }
        }
        return ['sorunlar' => $sorunlar, 'onceden' => $onceden, 'etkilenen' => $etkilenen, 'degisen_vaka' => $degisenVaka];
    }

    /**
     * Metin tutarlılık taraması (Y4; bilgi, uygulamayı durdurmaz): değişen tekil sayısal parametrenin ESKİ değeri etkilenen araçların
     * içerik/SSS metninde sabit yazılmışsa ("%3,7", "3,7") metnin elle güncellenmesi gerekir.
     * @param array<int, array<string, mixed>> $degisiklikler
     * @param string[] $etkilenen araç slug'ları
     * @return string[]
     */
    public static function metinTaramasi(array $degisiklikler, array $etkilenen): array
    {
        if ($etkilenen === []) {
            return [];
        }
        $out = [];
        $db = Database::instance();
        $yer = implode(',', array_fill(0, count($etkilenen), '?'));
        $satirlar = $db->fetchAll('SELECT slug, content, faq_json FROM tools WHERE slug IN (' . $yer . ')', array_values($etkilenen));
        foreach ($degisiklikler as $d) {
            if (($d['tur'] ?? '') !== 'deger' || !is_numeric($d['eski'] ?? null)) {
                continue;
            }
            $eski = str_replace('.', ',', Sonuc::sayi((float) $d['eski']));
            if (!str_contains($eski, ',')) {
                continue; // tam sayılar ("29") metinde çok yaygın; yanlış alarm üretmesin
            }
            foreach ($satirlar as $r) {
                $metin = (string) $r['content'] . ' ' . (string) $r['faq_json'];
                if (preg_match('/(?<![\d,])' . preg_quote($eski, '/') . '(?![\d,])/', $metin)) {
                    $out[] = $r['slug'] . ': metinde eski değer "' . $eski . '" geçiyor (' . $d['param'] . '); içeriği elle gözden geçirin.';
                }
            }
        }
        return $out;
    }

    /** Çıktıları karşılaştırılabilir yapıya çevirir (Plan/Kayit → dizi); sonlu olmayan sayı $sonlu'yu false yapar. */
    private static function normal(mixed $v, bool &$sonlu): mixed
    {
        if (is_float($v)) {
            if (!is_finite($v)) {
                $sonlu = false;
                return is_nan($v) ? 'NaN' : ($v > 0 ? 'INF' : '-INF');
            }
            return round($v, 9);
        }
        if ($v instanceof Plan) {
            return ['plan' => self::normal($v->satirlar, $sonlu)];
        }
        if ($v instanceof Kayit) {
            return ['kayit' => self::normal($v->alanlar, $sonlu)];
        }
        if (is_object($v)) {
            return self::normal(get_object_vars($v), $sonlu);
        }
        if (is_array($v)) {
            $o = [];
            foreach ($v as $k => $x) {
                $o[$k] = self::normal($x, $sonlu);
            }
            return $o;
        }
        return $v;
    }
}
