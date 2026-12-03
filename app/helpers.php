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
function donem_field(string $label = 'Parametre dönemi'): string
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