<?php
declare(strict_types=1);

namespace App\Core;

/**
 * İşlem kaydı (audit_log) yardımcıları: tarayıcı özeti, eski→yeni değişiklik özeti (hassas değerler maskeli),
 * saklama süresi ayarı (audit_saklama_gun) ve eski kayıtların silinmesi (app/cli/bakim.php), CSV satırı.
 * Kayıt yazımı App\Core\Audit::log() üzerinden yapılır.
 */
final class IslemKaydi
{
    /** Saklama süresi seçenekleri (gün => etiket); 0 = süresiz. */
    public const SAKLAMA_SECENEK = [
        30 => '30 gün',
        90 => '90 gün',
        180 => '180 gün',
        365 => '1 yıl',
        730 => '2 yıl (varsayılan; KVKK Aydınlatma Metni ile aynı)',
        0 => 'Süresiz (otomatik silinmez)',
    ];
    public const SAKLAMA_VARSAYILAN = 730;

    /** Hızlı tarih aralıkları (süzgeç) => etiket */
    public const ARALIKLAR = [
        'bugun' => 'Bugün',
        '1h' => 'Son 1 hafta',
        '1a' => 'Son 1 ay',
        '3a' => 'Son 3 ay',
        'tumu' => 'Tümü',
    ];

    /** Kayda değeri yazılmayan (yalnız "değişti" denen) alan adları. */
    private const GIZLI_ALAN = '/parola|password|sifre|şifre|secret|token|belirte[cç]|kod|code|hash|anahtar|key/i';

    /** Tarayıcı bilgisinden kısa özet ("Chrome · Windows"); tam User-Agent saklanmaz. */
    public static function uaOzet(string $ua): string
    {
        if (trim($ua) === '') {
            return '';
        }
        $b = match (true) {
            str_contains($ua, 'Edg/') => 'Edge', str_contains($ua, 'OPR/') => 'Opera', str_contains($ua, 'Firefox/') => 'Firefox',
            str_contains($ua, 'Chrome/') => 'Chrome', str_contains($ua, 'Safari/') => 'Safari',
            (bool) preg_match('/curl|wget|python|bot|spider/i', $ua) => 'Otomatik istemci', default => 'Diğer',
        };
        $o = match (true) {
            str_contains($ua, 'Android') => 'Android', str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') => 'iOS',
            str_contains($ua, 'Windows') => 'Windows', str_contains($ua, 'Mac OS') => 'macOS', str_contains($ua, 'Linux') => 'Linux', default => '',
        };
        return $b . ($o !== '' ? ' · ' . $o : '');
    }

    /** Ekran/e-posta için IP özeti: IPv4 son blok, IPv6 ilk 3 grup dışı gizlenir (192.0.2.x). */
    public static function ipOzet(string $ip): string
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return (string) preg_replace('/\.\d+$/', '.x', $ip);
        }
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            $g = explode(':', $ip);
            return implode(':', array_slice($g, 0, 3)) . ':…';
        }
        return '';
    }

    /**
     * Eski ve yeni değerlerden değişiklik listesi: [[alan, eski, yeni], …]. Hassas alanların ($gizli ya da adı parola/kod
     * benzeri) değeri yazılmaz ("••••"); e-posta adresleri maskelenir; uzun değerler 80 karakterde kesilir.
     * @param array<string, mixed> $eski
     * @param array<string, mixed> $yeni
     * @param string[] $gizli
     * @return array<int, array{0: string, 1: string, 2: string}>
     */
    public static function degisiklik(array $eski, array $yeni, array $gizli = []): array
    {
        $out = [];
        foreach ($yeni as $alan => $v) {
            $o = $eski[$alan] ?? null;
            if ((string) $o === (string) $v) {
                continue;
            }
            $out[] = [(string) $alan, self::ozet((string) $alan, $o, $gizli), self::ozet((string) $alan, $v, $gizli)];
        }
        return $out;
    }

    /** Tek değerin kayda yazılacak özeti. */
    public static function ozet(string $alan, mixed $v, array $gizli = []): string
    {
        if ($v === null || $v === '') {
            return '—';
        }
        if (in_array($alan, $gizli, true) || preg_match(self::GIZLI_ALAN, $alan)) {
            return '••••';
        }
        $s = is_scalar($v) ? (string) $v : (string) json_encode($v, JSON_UNESCAPED_UNICODE);
        if (Mailer::isValidAddress($s)) {
            return HesapKurtarma::maskEmail($s);
        }
        $s = Mailer::maskText($s);
        return mb_strlen($s) > 80 ? mb_substr($s, 0, 79) . '…' : $s;
    }

    /** Ayarlı saklama süresi (gün; 0 = süresiz). Geçersiz/eksik ayar → varsayılan. */
    public static function saklamaGun(): int
    {
        try {
            $v = Settings::get('audit_saklama_gun', (string) self::SAKLAMA_VARSAYILAN);
        } catch (\Throwable) {
            return self::SAKLAMA_VARSAYILAN;
        }
        return ctype_digit($v) && array_key_exists((int) $v, self::SAKLAMA_SECENEK) ? (int) $v : self::SAKLAMA_VARSAYILAN;
    }

    /** Saklama süresinden eski kayıtları siler; süresizse hiçbir şey silmez. @return int silinen kayıt */
    public static function temizle(Database $db, ?int $gun = null, ?int $simdi = null): int
    {
        $gun ??= self::saklamaGun();
        if ($gun <= 0) {
            return 0;
        }
        $sinir = date('Y-m-d H:i:s', ($simdi ?? time()) - $gun * 86400);
        return $db->delete('audit_log', 'created_at < ?', [$sinir]);
    }

    /** Hızlı aralık → [başlangıç, bitiş] (Y-m-d; boş = sınırsız). */
    public static function aralik(string $kod, ?int $simdi = null): array
    {
        $t = $simdi ?? time();
        $bugun = date('Y-m-d', $t);
        return match ($kod) {
            'bugun' => [$bugun, $bugun],
            '1h' => [date('Y-m-d', strtotime('-6 days', $t)), $bugun],
            '1a' => [date('Y-m-d', strtotime('-1 month', $t)), $bugun],
            '3a' => [date('Y-m-d', strtotime('-3 months', $t)), $bugun],
            default => ['', ''],
        };
    }

    /** Değişiklik JSON'unu çözer (bozuk/boş → []). @return array<int, array{0: string, 1: string, 2: string}> */
    public static function degisiklikleriCoz(?string $json): array
    {
        if ($json === null || $json === '') {
            return [];
        }
        $d = json_decode($json, true);
        if (!is_array($d)) {
            return [];
        }
        $out = [];
        foreach ($d as $r) {
            if (is_array($r) && count($r) === 3) {
                $out[] = [(string) $r[0], (string) $r[1], (string) $r[2]];
            }
        }
        return $out;
    }

    /** CSV hücresi: ; ayırıcı, çift tırnak kaçışı, formül enjeksiyonuna karşı =,+,-,@ ile başlayan değere ' öneki. */
    public static function csvHucre(string $v): string
    {
        if ($v !== '' && strpbrk($v[0], "=+-@\t\r") !== false) {
            $v = "'" . $v;
        }
        return '"' . str_replace('"', '""', $v) . '"';
    }
}
