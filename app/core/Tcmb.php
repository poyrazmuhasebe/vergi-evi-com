<?php
declare(strict_types=1);

namespace App\Core;

/**
 * TCMB reeskont (iskonto) ve avans faiz oranları tarihçesi — ortak altyapı.
 *
 * Parametre: tcmb_reeskont_avans_tarihcesi (Yıllık Parametreler; kaydı yasal faiz aracının meta.php'sindedir),
 * JSON [["yürürlük YYYY-AA-GG", reeskont %, avans %], …]. Bozuk veya boşsa DEFAULT kullanılır.
 * Kullananlar: yasal faiz (ticari temerrüt faizi, 2027 sonrası kanuni faiz), reeskont.
 * Eski giriş noktası App\Tools\Yasalfaiz\Calculator::avansTarihce() bu sınıfa sarmalayıcıdır.
 */
final class Tcmb
{
    public const KEY = 'tcmb_reeskont_avans_tarihcesi';
    /** Kaynak: TCMB "Reeskont ve Avans Faiz Oranları", kontrol 23.11.2026. */
    public const DEFAULT = '[["2019-12-21",12.75,13.75],["2020-06-13",9,10],["2020-12-19",15.75,16.75],["2021-12-31",14.75,15.75],["2022-12-31",9.75,10.75],["2023-06-24",15.75,16.75],["2023-09-01",25.75,26.75],["2023-09-28",30.75,31.75],["2023-11-01",35.75,36.75],["2023-12-01",40.75,41.75],["2023-12-23",43.25,44.25],["2024-04-01",50.75,51.75],["2024-12-28",48.25,49.25],["2025-03-08",43.25,44.25],["2025-09-17",41.25,42.25],["2025-12-20",38.75,39.75]]';
    /** oranAt() sütunları. */
    public const SUTUN = ['reeskont' => 1, 'avans' => 2];

    /**
     * Parametredeki (seçili dönemde yürürlükteki) tarihçe, tarihe göre artan.
     * @return array<int, array{0:string,1:float,2:float}> [yürürlük, reeskont, avans]
     */
    public static function oranlar(): array
    {
        return self::parse(Tax::get(self::KEY, self::DEFAULT));
    }

    /**
     * JSON tarihçeyi çözer; bozuksa (herhangi bir satır geçersizse) veya boşsa DEFAULT.
     * @return array<int, array{0:string,1:float,2:float}>
     */
    public static function parse(?string $json): array
    {
        $r = self::liste($json);
        return $r !== [] ? $r : self::liste(self::DEFAULT);
    }

    /**
     * $tarih (YYYY-AA-GG) günü yürürlükte olan oran (%); tarihçenin ilk satırından önceyse null.
     * @param 'reeskont'|'avans' $tur
     * @param array<int, array{0:string,1:float,2:float}>|null $tarihce null = oranlar()
     */
    public static function oranAt(string $tarih, string $tur = 'reeskont', ?array $tarihce = null): ?float
    {
        $col = self::SUTUN[$tur] ?? throw new \InvalidArgumentException('Bilinmeyen oran türü: ' . $tur);
        $satir = self::satirAt($tarih, $tarihce);
        return $satir === null ? null : $satir[$col];
    }

    /**
     * $tarih günü yürürlükte olan satır [yürürlük, reeskont, avans] (değişiklik günü dahil); yoksa null.
     * @param array<int, array{0:string,1:float,2:float}>|null $tarihce null = oranlar()
     * @return array{0:string,1:float,2:float}|null
     */
    public static function satirAt(string $tarih, ?array $tarihce = null): ?array
    {
        $s = null;
        foreach ($tarihce ?? self::oranlar() as $r) {
            if ($r[0] <= $tarih) {
                $s = $r;
            }
        }
        return $s;
    }

    /** @return array<int, array{0:string,1:float,2:float}> */
    private static function liste(?string $json): array
    {
        $t = $json === null ? null : json_decode($json, true);
        if (!is_array($t) || $t === []) {
            return [];
        }
        $out = [];
        foreach ($t as $r) {
            if (!is_array($r) || count($r) < 3 || !is_string($r[0]) || !self::okIso($r[0]) || !is_numeric($r[1]) || !is_numeric($r[2])) {
                return [];
            }
            $out[] = [$r[0], (float) $r[1], (float) $r[2]];
        }
        usort($out, static fn ($a, $b) => strcmp($a[0], $b[0]));
        return $out;
    }

    private static function okIso(string $s): bool
    {
        return (bool) preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])
            && (int) $m[1] >= 1900 && (int) $m[1] <= 2100;
    }
}
