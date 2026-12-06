<?php
declare(strict_types=1);

use App\Core\Config;
use App\Core\Csrf;
use App\Core\Media;
use App\Core\Request;
use App\Core\Settings;

/** HTML çıktısı için kaçış. Tüm kullanıcı/veritabanı verisi bununla basılmalıdır. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Site içi mutlak URL. url('/kdv-hesaplama') */
function url(string $path = '/'): string
{
    if (preg_match('#^https?://#', $path)) {
        return $path;
    }
    return Request::baseUrl() . '/' . ltrim($path, '/');
}

/** Site içi göreli yol (alt klasör kurulumunu dikkate alır). */
function path(string $path = '/'): string
{
    return Request::basePath() . '/' . ltrim($path, '/');
}

/** Statik dosya yolu; önbellek kırmak için dosya değişim zamanı eklenir. */
function asset(string $file): string
{
    $file = ltrim($file, '/');
    $full = ROOT_PATH . '/assets/' . $file;
    $v = is_file($full) ? (string) filemtime($full) : APP_VERSION;
    return path('assets/' . $file) . '?v=' . $v;
}

function admin_path(string $sub = ''): string
{
    $base = trim((string) Config::get('admin_path', 'yonetim'), '/');
    return path($base . ($sub !== '' ? '/' . ltrim($sub, '/') : ''));
}

function csrf_field(): string
{
    return Csrf::field();
}

function csrf_token(): string
{
    return Csrf::token();
}

function setting(string $key, string $default = ''): string
{
    return Settings::get($key, $default);
}

/** Admin panelinden değiştirilebilir görselin URL'si. */
function media_url(string $key): string
{
    return Media::url($key);
}

/** Görsel için hazır <img> etiketi (lazy-load, boyutlar, alt metin). */
function media_img(string $key, array $attrs = []): string
{
    return Media::img($key, $attrs);
}

/** Satır içi SVG ikon (assets/img/icons.svg sprite). */
function icon(string $name, string $class = 'ico'): string
{
    return '<svg class="' . e($class) . '" aria-hidden="true" focusable="false"><use href="' . e(asset('img/icons.svg')) . '#' . e($name) . '"></use></svg>';
}

function old(string $key, string $default = ''): string
{
    $old = $_SESSION['_old'] ?? [];
    return is_array($old) && isset($old[$key]) && is_string($old[$key]) ? $old[$key] : $default;
}

/** Türkçe para biçimi: 1.234,56 */
function tl(float|int|string $amount, int $decimals = 2): string
{
    return number_format((float) $amount, $decimals, ',', '.');
}

/**
 * Sayının (ya da tarihin, kesrin) Türkçe okunuşundaki SON sözcük; ek uyumu buna göre kurulur.
 *   50 → "elli" · 1000 → "bin" · 2000000 → "milyon" · 0 → "sıfır" · 12.5 / "12,5" → "beş" (on iki virgül beş)
 *   "1,05" → "beş" (bir virgül sıfır beş) · "%50" → "elli" · "31.12.2026" → "altı" (tarihte yıl) · "1/4" → "bir" (dörtte bir)
 * Metin: Türkçe biçim ("1.250,50"; nokta binlik, virgül ondalık). "12.5" gibi tek noktalı ve üç haneli olmayan kesir ondalık sayılır;
 * "1.500" ise binliktir (1500). Sayı olmayan metinde son harf öbeği döner ("TL" gibi ünlüsüz kısaltmalarda ek uyumu kurulamaz).
 * İstemci karşılığı: assets/js/calc-kit.js → Calc.sonSozcuk.
 */
function sayi_son_sozcuk(string|int|float $sayi): string
{
    $ond = '';
    if (is_int($sayi)) {
        $tam = ltrim((string) $sayi, '-');
    } elseif (is_float($sayi)) {
        if (!is_finite($sayi)) {
            return '';
        }
        $s = rtrim(rtrim(number_format(abs($sayi), 10, '.', ''), '0'), '.');
        [$tam, $ond] = explode('.', $s) + [1 => ''];
    } else {
        $s = (string) preg_replace('/[\s\x{00A0}\x{202F}]+/u', '', $sayi);
        $s = (string) preg_replace('/^[%+\-\x{2212}]+/u', '', $s);
        if (preg_match('/^\d{1,2}\.\d{1,2}\.(\d{4})$/', $s, $m)) {
            $tam = $m[1];                                   // gg.aa.yyyy → yıl
        } elseif (preg_match('/^(\d+)\/\d+$/', $s, $m)) {
            $tam = $m[1];                                   // kesir: payda önce okunur, son sözcük pay
        } elseif (preg_match('/^\d{1,3}(?:\.\d{3})+(?:,\d+)?$/', $s) || preg_match('/^\d+(?:,\d+)?$/', $s)) {
            [$tam, $ond] = explode(',', str_replace('.', '', $s)) + [1 => ''];
        } elseif (preg_match('/^\d+\.\d+$/', $s)) {
            [$tam, $ond] = explode('.', $s);                // makine biçimi ondalık (12.5)
        } else {
            $s = mb_strtolower(strtr($s, ['I' => 'ı', 'İ' => 'i']), 'UTF-8');
            return preg_match('/(\p{L}+)\P{L}*$/u', $s, $m) ? $m[1] : '';
        }
    }
    // Ondalıkta virgülden sonraki kısım kendi başına sayı gibi okunur: 12,25 → "yirmi beş"; 4,50 → "elli".
    $rakam = ltrim($ond !== '' ? $ond : $tam, '0');
    if ($rakam === '') {
        return 'sıfır';
    }
    $birler = ['', 'bir', 'iki', 'üç', 'dört', 'beş', 'altı', 'yedi', 'sekiz', 'dokuz'];
    $onlar = ['', 'on', 'yirmi', 'otuz', 'kırk', 'elli', 'altmış', 'yetmiş', 'seksen', 'doksan'];
    $buyuk = ['', 'bin', 'milyon', 'milyar', 'trilyon', 'katrilyon', 'kentilyon'];
    $gruplar = array_reverse(str_split(str_pad($rakam, (int) ceil(strlen($rakam) / 3) * 3, '0', STR_PAD_LEFT), 3));
    foreach ($gruplar as $i => $g) {
        if ($g === '000') {
            continue;
        }
        if ($i > 0) {
            return $buyuk[$i] ?? '';
        }
        return $g[2] !== '0' ? $birler[(int) $g[2]] : ($g[1] !== '0' ? $onlar[(int) $g[1]] : 'yüz');
    }
    return 'sıfır';
}

/**
 * Sayıdan sonra kesme işaretiyle yazılan Türkçe ek: ek(50, 'si') → "'si" (%50'si), ek('31.12.2026', 'de') → "'da".
 * Ek, sayının okunuşundaki son sözcüğe göre (sayi_son_sozcuk) büyük/küçük ünlü uyumu, ünsüz sertleşmesi (f s t k ç ş h p → t)
 * ve ünlüyle biten sözcükte kaynaştırma ünsüzü (y / s / n) ile kurulur. Sayının kendisi ayrıca basılır:
 *   $s = Num::format($oran); echo '%' . $s . ek($s, 'si');      // %50'si · %25'i · %3'ü · %40'ı
 * $tur: 'de' (bulunma: 'de/'da/'te/'ta) · 'den' (ayrılma) · 'e' (yönelme: 'e/'a/'ye/'ya) · 'i' (belirtme: 'i/'ı/'u/'ü/'yi…)
 *       'si' (3. tekil iyelik: 'i/'si…) · 'sini' (iyelik + belirtme: %25'ini, %50'sini) · 'sinin' (iyelik + ilgi)
 *       'sidir' (iyelik + ek fiil: binde 5'idir, %6'sıdır)
 *       'in' (ilgi: 'in/'nin…) · 'le' (vasıta: 'le/'yla…) · 'ler' (çokluk) · 'dir' (ek fiil: 'dir/'tır…).
 * Okunuşta ünlü bulunamazsa (ünlüsüz kısaltma) ekin yazıldığı biçim döner. İstemci karşılığı: Calc.ek (assets/js/calc-kit.js).
 * @throws InvalidArgumentException bilinmeyen ek türü
 */
function ek(string|int|float $sayi, string $tur): string
{
    $turler = ['de', 'den', 'e', 'i', 'si', 'sini', 'sinin', 'sidir', 'in', 'le', 'ler', 'dir'];
    if (!in_array($tur, $turler, true)) {
        throw new InvalidArgumentException('Bilinmeyen ek türü: ' . $tur);
    }
    $w = sayi_son_sozcuk($sayi);
    if (!preg_match_all('/[aeıioöuü]/u', $w, $m)) {
        return "'" . $tur;
    }
    $v = (string) end($m[0]);
    $a = in_array($v, ['a', 'ı', 'o', 'u'], true) ? 'a' : 'e';
    $i = ['a' => 'ı', 'ı' => 'ı', 'o' => 'u', 'u' => 'u', 'e' => 'i', 'i' => 'i', 'ö' => 'ü', 'ü' => 'ü'][$v];
    $unlu = (bool) preg_match('/[aeıioöuü]$/u', $w);
    $d = preg_match('/[fstkçşhp]$/u', $w) ? 't' : 'd';
    return "'" . match ($tur) {
        'de' => $d . $a,
        'den' => $d . $a . 'n',
        'e' => ($unlu ? 'y' : '') . $a,
        'i' => ($unlu ? 'y' : '') . $i,
        'si' => ($unlu ? 's' : '') . $i,
        'sini' => ($unlu ? 's' : '') . $i . 'n' . $i,
        'sinin' => ($unlu ? 's' : '') . $i . 'n' . $i . 'n',
        'sidir' => ($unlu ? 's' : '') . $i . 'd' . $i . 'r',
        'in' => ($unlu ? 'n' : '') . $i . 'n',
        'le' => ($unlu ? 'y' : '') . 'l' . $a,
        'ler' => 'l' . $a . 'r',
        'dir' => $d . $i . 'r',
    };
}

/** Sayı (olduğu gibi) + ek: ekli('%50', 'si') → "%50'si"; ekli(Num::format($oran), 'si') → "25'i". Kaçış çağırana aittir: e(ekli(…)). */
function ekli(string|int|float $sayi, string $tur): string
{
    return $sayi . ek($sayi, $tur);
}

/** Türkçe karakterleri dönüştürerek URL uyumlu slug üretir. */
function slugify(string $text): string
{
    $map = ['ç' => 'c', 'Ç' => 'c', 'ğ' => 'g', 'Ğ' => 'g', 'ı' => 'i', 'I' => 'i', 'İ' => 'i', 'ö' => 'o', 'Ö' => 'o', 'ş' => 's', 'Ş' => 's', 'ü' => 'u', 'Ü' => 'u', 'â' => 'a', 'Â' => 'a', 'î' => 'i', 'Î' => 'i', 'û' => 'u', 'Û' => 'u'];
    $text = strtr($text, $map);
    $text = mb_strtolower($text, 'UTF-8');
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    return trim($text, '-');
}

/** Tarihi Türkçe gösterir: 22 Kasım 2026 */
function tr_date(?string $date): string
{
    if (!$date) {
        return '';
    }
    $ts = strtotime($date);
    if ($ts === false) {
        return '';
    }
    $aylar = ['', 'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
    return (int) date('j', $ts) . ' ' . $aylar[(int) date('n', $ts)] . ' ' . date('Y', $ts);
}

/**
 * Admin tarafından girilen zengin içerik için güvenli HTML süzgeci.
 * İzin verilen etiketler dışındakiler ve tüm olay (on*) öznitelikleri, javascript: bağlantıları temizlenir.
 */
function safe_html(?string $html): string
{
    if ($html === null || $html === '') {
        return '';
    }
    return App\Core\HtmlSanitizer::clean($html);
}

/**
 * Hesap formlarında "Dönem" seçimi (ör. 2026 / 2027). Yalnızca birden fazla parametre dönemi yayındaysa görünür;
 * tek dönem varken hiçbir şey basmaz. Seçim formla birlikte gider (?donem=2027) ve calc-kit.js istemci parametrelerini değiştirir.
 */
function donem_field(string $label = 'Hesap yılı'): string
{
    $periods = App\Core\Tax::periods();
    if (count($periods) < 2) {
        return '';
    }
    $cur = App\Core\Tax::period();
    $opts = '';
    foreach ($periods as $y) {
        $opts .= '<option value="' . $y . '"' . ($y === $cur ? ' selected' : '') . '>' . $y . '</option>';
    }
    return '<div class="fld fld-donem"><label for="donem">' . e($label) . '</label><select id="donem" name="donem">' . $opts
        . '</select><small>Oran ve tutarlar seçilen yılın resmî değerleriyle hesaplanır.</small></div>';
}

/**
 * Araç sayfasında "İçerik kontrolü" metni: araca özel reviewed_by, yoksa Site Ayarları → Yasal / Veri Sorumlusu (ad + unvan).
 * Ad girilmemişse boş döner (satır gösterilmez). Tanıtım/iletişim bilgisi içermez (TÜRMOB reklam yasağı).
 */
function tool_reviewer(array $tool): string
{
    $own = trim((string) ($tool['reviewed_by'] ?? ''));
    if ($own !== '') {
        return $own;
    }
    $ad = trim(setting('vs_ad_soyad'));
    if ($ad === '') {
        return '';
    }
    $unvan = trim(setting('vs_unvan'));
    return $unvan !== '' ? $ad . ', ' . $unvan : $ad;
}