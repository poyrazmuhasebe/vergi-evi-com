<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Basit dosya günlükleyici. Hassas alanlar (şifre, token, kullanıcı kodu) maskelenir;
 * GİB kimlik bilgileri hiçbir koşulda günlüğe yazılmaz.
 */
final class Logger
{
    /** Tek bir günlük dosyasının en büyük boyutu; aşılınca .1 uzantısıyla arşivlenir. */
    private const MAX_BYTES = 5 * 1024 * 1024;
    /** Bu kadar aydan eski günlük dosyaları silinir. */
    private const KEEP_MONTHS = 12;

    private const SENSITIVE = ['password', 'parola', 'sifre', 'şifre', 'token', 'userid', 'kullanici_kodu', 'gib_user', 'gib_pass', 'csrf', 'sms', 'kod'];

    public static function error(string $message, array $context = []): void
    {
        self::write('ERROR', $message, $context);
    }

    public static function info(string $message, array $context = []): void
    {
        self::write('INFO', $message, $context);
    }

    /**
     * Günlük klasörü. Test kipinde (MUHASEBE_TEST_DB=1) storage/cache/test[-kanal]/logs: testlerin bilerek ürettiği hatalar
     * geliştirme sitesinin günlüğüne ve yönetim panelindeki "Son 7 günde hata kaydı" sayısına karışmaz.
     */
    public static function dir(): string
    {
        return STORAGE_PATH . (Config::isTest() ? Config::testCacheDir() . '/logs' : '/logs');
    }

    private static function write(string $level, string $message, array $context): void
    {
        $dir = self::dir();
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $line = sprintf(
            "[%s] %s: %s %s\n",
            date('Y-m-d H:i:s'),
            $level,
            self::maskText(str_replace(["\r", "\n"], ' ', $message)),
            $context ? json_encode(self::mask($context), JSON_UNESCAPED_UNICODE) : ''
        );
        $file = $dir . '/app-' . date('Y-m') . '.log';
        self::rotateIfLarge($file);
        @file_put_contents($file, $line, FILE_APPEND | LOCK_EX);
        if (random_int(1, 200) === 1) {
            self::prune();
        }
    }

    /** Dosya sınırı aşmışsa zaman damgalı bir arşive taşır (ör. app-2026-11.log → app-2026-11.20261122-1530.log). */
    public static function rotateIfLarge(string $file): void
    {
        if (is_file($file) && (int) @filesize($file) > self::MAX_BYTES) {
            @rename($file, (string) preg_replace('/\.log$/', '.' . date('Ymd-His') . '.log', $file));
        }
    }

    /** Eski aylık günlükleri siler; php-error.log çok büyüdüyse arşivler. */
    public static function prune(): void
    {
        $dir = self::dir();
        $limit = date('Y-m', strtotime('-' . self::KEEP_MONTHS . ' months'));
        foreach (glob($dir . '/app-*.log') ?: [] as $f) {
            if (preg_match('/app-(\d{4}-\d{2})/', basename($f), $m) && $m[1] < $limit) {
                @unlink($f);
            }
        }
        foreach (glob($dir . '/php-error.*.log') ?: [] as $f) {
            if (filemtime($f) < strtotime('-' . self::KEEP_MONTHS . ' months')) {
                @unlink($f);
            }
        }
        self::rotateIfLarge($dir . '/php-error.log');
    }

    /**
     * Son günlük kayıtları (en yenisi önce). En yeni 3 günlük dosyasının (arşivler dahil) sonundan okunur.
     * @return array<int, array{time: string, level: string, message: string}>
     */
    public static function recent(int $limit = 100, ?string $level = null): array
    {
        $files = glob(self::dir() . '/app-*.log') ?: [];
        usort($files, static fn ($a, $b) => filemtime($b) <=> filemtime($a));
        $out = [];
        foreach (array_slice($files, 0, 3) as $file) {
            foreach (array_reverse(self::tail($file)) as $line) {
                if (!preg_match('/^\[([^\]]+)\] (\w+): (.*)$/u', $line, $m)) {
                    continue;
                }
                if ($level !== null && $m[2] !== $level) {
                    continue;
                }
                $out[] = ['time' => $m[1], 'level' => $m[2], 'message' => $m[3]];
                if (count($out) >= $limit) {
                    return $out;
                }
            }
        }
        return $out;
    }

    /** @return string[] dosyanın son ~256 KB'ındaki tam satırlar */
    private static function tail(string $file, int $bytes = 262144): array
    {
        if (!is_file($file) || !($h = @fopen($file, 'rb'))) {
            return [];
        }
        $size = (int) filesize($file);
        $start = max(0, $size - $bytes);
        fseek($h, $start);
        $data = (string) stream_get_contents($h);
        fclose($h);
        $lines = preg_split('/\r?\n/', $data) ?: [];
        if ($start > 0) {
            array_shift($lines); // yarım kalan ilk satır
        }
        return array_values(array_filter($lines, static fn ($l) => $l !== ''));
    }

    /** İleti metnindeki olası kişisel verileri (e-posta, IBAN, 10-11 haneli VKN/TCKN) maskeler. */
    private static function maskText(string $s): string
    {
        $s = (string) preg_replace('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', '***@***', $s);
        $s = (string) preg_replace('/\bTR\d{2}[\d ]{20,30}\b/i', 'TR***', $s);
        return (string) preg_replace('/(?<![\d.:])\d{10,11}(?![\d.])/', '***', $s);
    }

    private static function mask(array $data): array
    {
        foreach ($data as $k => $v) {
            $key = mb_strtolower((string) $k);
            foreach (self::SENSITIVE as $s) {
                if (str_contains($key, $s)) {
                    $data[$k] = '***';
                    continue 2;
                }
            }
            if (is_array($v)) {
                $data[$k] = self::mask($v);
            }
        }
        return $data;
    }
}
