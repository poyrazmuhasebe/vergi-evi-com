<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Config;
use App\Core\Crypto;
use App\Core\Request;
use App\Core\Settings;
use App\Tools\Earsiv\GibClient;

/**
 * e-Arşiv bağlantı testi (yalnızca tam yetkili yönetici). Sunucu ortamını ve GİB'e kimlik bilgisi
 * OLMADAN atılan teşhis isteğinin sonucunu gösterir. Hiçbir kimlik bilgisi istenmez, gönderilmez, gösterilmez.
 */
final class EarsivDiagController extends AdminController
{
    public function index(Request $req): void
    {
        $this->requirePermission('sistem');
        $test = Settings::get('earsiv_test_mode', '0') === '1';
        $probe = null;
        if ($req->isPost()) {
            // Boş kullanıcı kodu/şifre: GİB "eksik bilgi" der; hesap kilitlenmez. Çerez kabı kullanılmaz.
            $probe = (new GibClient($test ? GibClient::HOST_TEST : GibClient::HOST_PROD))->probe();
            $probe['host'] = $test ? GibClient::HOST_TEST : GibClient::HOST_PROD;
        }
        $this->view('admin/earsiv-diag', [
            'checks' => self::checks(),
            'probe' => $probe,
            'logs' => self::recentLogs(),
            'mock' => Settings::get('earsiv_mock', '0') === '1',
            'test' => $test,
        ]);
    }

    /** @return list<array{0:string, 1:string, 2:string}> [başlık, değer, durum: ok|warn|err|info] */
    private static function checks(): array
    {
        $c = [];
        $c[] = ['PHP sürümü', PHP_VERSION . ' (' . PHP_SAPI . ', ' . PHP_OS_FAMILY . ')', version_compare(PHP_VERSION, '8.1.0', '>=') ? 'ok' : 'err'];
        foreach (['curl', 'openssl', 'mbstring', 'json', 'pdo'] as $ext) {
            $c[] = ['Eklenti: ' . $ext, extension_loaded($ext) ? 'yüklü' : 'YOK', extension_loaded($ext) ? 'ok' : 'err'];
        }
        $pdo = class_exists(\PDO::class) ? implode(', ', \PDO::getAvailableDrivers()) : '';
        $c[] = ['PDO sürücüleri', $pdo !== '' ? $pdo : 'yok', $pdo !== '' ? 'ok' : 'err'];

        if (function_exists('curl_version')) {
            $v = curl_version();
            $c[] = ['cURL / SSL', ($v['version'] ?? '?') . ' / ' . ($v['ssl_version'] ?? '?'), !empty($v['ssl_version']) ? 'ok' : 'err'];
        }
        $ca = (string) Config::get('earsiv.ca_bundle', '');
        if ($ca !== '') {
            $c[] = ['CA paketi (config earsiv.ca_bundle)', $ca . (is_file($ca) ? ' (bulundu)' : ' (DOSYA YOK)'), is_file($ca) && is_readable($ca) ? 'ok' : 'err'];
        } elseif (PHP_OS_FAMILY === 'Windows') {
            $native = defined('CURLSSLOPT_NATIVE_CA');
            $c[] = ['CA deposu', $native ? 'Windows sertifika deposu (CURLSSLOPT_NATIVE_CA)' : 'Windows deposu kullanılamıyor; config\'e earsiv.ca_bundle yazın', $native ? 'ok' : 'err'];
        } else {
            $loc = function_exists('openssl_get_cert_locations') ? openssl_get_cert_locations() : [];
            $file = (string) (ini_get('curl.cainfo') ?: ($loc['default_cert_file'] ?? ''));
            $dir = (string) ($loc['default_cert_dir'] ?? '');
            // open_basedir sistem yollarına bakmayı engeller ve her açılışta uyarı günlüğe düşer; curl depoyu bu kısıttan bağımsız okur.
            $kisitli = (string) ini_get('open_basedir') !== '';
            $ok = ($file !== '' && @is_file($file)) || ($dir !== '' && @is_dir($dir));
            $c[] = ['CA deposu (sistem)', ($file ?: '-') . ' | ' . ($dir ?: '-') . (!$ok && $kisitli ? ' (open_basedir nedeniyle denetlenemedi)' : ''),
                $ok ? 'ok' : ($kisitli ? 'info' : 'warn')];
        }

        $tz = date_default_timezone_get();
        $c[] = ['Sunucu saati', date('d.m.Y H:i:s') . ' (' . $tz . ') · UTC ' . gmdate('H:i:s'), $tz === 'Europe/Istanbul' ? 'ok' : 'warn'];

        foreach (['sessions', 'cache', 'logs'] as $d) {
            $p = STORAGE_PATH . DIRECTORY_SEPARATOR . $d;
            $w = is_dir($p) && is_writable($p);
            $c[] = ['Yazılabilir: storage/' . $d, $w ? 'evet' : 'HAYIR', $w ? 'ok' : 'err'];
        }
        $keyOk = Crypto::appKeyValid((string) Config::get('app_key', ''));
        $c[] = ['app_key (oturum anahtarı)', $keyOk ? 'geçerli' : 'GEÇERSİZ — config.php\'de en az 32 karakterlik rastgele değer olmalı', $keyOk ? 'ok' : 'err'];
        $c[] = ['HTTPS', \App\Core\Request::isHttps() ? 'evet' : 'hayır (çerezler "secure" olmadan gönderilir)', \App\Core\Request::isHttps() ? 'ok' : 'warn'];
        $c[] = ['Proje yolu ASCII mi', preg_match('/[^\x20-\x7E]/', ROOT_PATH) ? 'hayır (Türkçe karakter var; GİB çerez kabı PHP ile yönetilir)' : 'evet', preg_match('/[^\x20-\x7E]/', ROOT_PATH) ? 'info' : 'ok'];
        return $c;
    }

    /** Son e-Arşiv log satırları (kimlik bilgisi zaten loglanmaz). */
    private static function recentLogs(): array
    {
        $f = STORAGE_PATH . '/logs/app-' . date('Y-m') . '.log';
        if (!is_file($f)) {
            return [];
        }
        $size = (int) filesize($f);
        $fh = @fopen($f, 'rb');
        if ($fh === false) {
            return [];
        }
        fseek($fh, max(0, $size - 200000));
        $tail = (string) stream_get_contents($fh);
        fclose($fh);
        $lines = array_filter(explode("\n", $tail), static fn ($l) => str_contains($l, 'GİB') || str_contains($l, 'e-Arşiv'));
        return array_slice(array_values($lines), -25);
    }
}
