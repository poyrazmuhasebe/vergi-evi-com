<?php
declare(strict_types=1);

namespace App\Core\Formul;

use App\Core\Database;

/**
 * formuller / formul_surumleri veri erişimi (yalnız PDO hazır ifadeleri). Her kayıt yeni bir sürümdür (taslak);
 * yayına alma tek sürümü yayinda=1 yapar (önceki yayındaki 0 olur); geri alma = eski sürümü yeniden yayına almak.
 * Sürümler silinmez (geçmiş ve denetim izi).
 */
final class Depo
{
    public static function formul(string $modul): ?array
    {
        return Database::instance()->fetch('SELECT * FROM formuller WHERE arac_slug = ?', [$modul]);
    }

    /** @return array<string, array> modül => formuller satırı (+ son_surum) */
    public static function hepsi(): array
    {
        $out = [];
        foreach (Database::instance()->fetchAll('SELECT f.*, (SELECT MAX(surum_no) FROM formul_surumleri s WHERE s.formul_id = f.id) AS son_surum
            FROM formuller f ORDER BY f.arac_slug') as $r) {
            $out[(string) $r['arac_slug']] = $r;
        }
        return $out;
    }

    /** @return array<int, array> yeniden eskiye */
    public static function surumler(int $formulId): array
    {
        return Database::instance()->fetchAll('SELECT id, surum_no, degistiren, notu, testler_gecti, test_ozeti, yayinda, olusturma
            FROM formul_surumleri WHERE formul_id = ? ORDER BY surum_no DESC', [$formulId]);
    }

    public static function surum(int $formulId, int $no): ?array
    {
        return Database::instance()->fetch('SELECT * FROM formul_surumleri WHERE formul_id = ? AND surum_no = ?', [$formulId, $no]);
    }

    public static function yayindakiSurum(int $formulId): ?array
    {
        return Database::instance()->fetch('SELECT * FROM formul_surumleri WHERE formul_id = ? AND yayinda = 1', [$formulId]);
    }

    public static function sonSurum(int $formulId): ?array
    {
        return Database::instance()->fetch('SELECT * FROM formul_surumleri WHERE formul_id = ? ORDER BY surum_no DESC LIMIT 1', [$formulId]);
    }

    /**
     * Yeni sürüm (taslak) kaydeder; formül kaydı yoksa oluşturur.
     * @param array $kaynak Tanim::derle()['kaynak'] (normalleştirilmiş tanım)
     * @param array<int, array> $testler Tanim::testler() sonucu
     */
    public static function yeniSurum(string $modul, string $ad, array $kaynak, string $not, array $testler, string $degistiren, int $adminId): int
    {
        $db = Database::instance();
        return (int) $db->transaction(static function () use ($db, $modul, $ad, $kaynak, $not, $testler, $degistiren, $adminId): int {
            $f = self::formul($modul);
            $now = Database::now();
            if ($f === null) {
                $id = $db->insert('formuller', ['arac_slug' => $modul, 'ad' => mb_substr($ad, 0, 150), 'yayindaki_surum' => null,
                    'olusturma' => $now, 'guncelleme' => $now]);
            } else {
                $id = (int) $f['id'];
                $db->update('formuller', ['guncelleme' => $now], 'id = :id', ['id' => $id]);
            }
            $no = (int) $db->value('SELECT COALESCE(MAX(surum_no), 0) FROM formul_surumleri WHERE formul_id = ?', [$id]) + 1;
            $gecen = count(array_filter($testler, static fn (array $r): bool => $r['gecti']));
            $db->insert('formul_surumleri', [
                'formul_id' => $id,
                'surum_no' => $no,
                'tanim' => (string) json_encode($kaynak, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION),
                'degistiren' => mb_substr($degistiren, 0, 100),
                'admin_id' => $adminId,
                'notu' => mb_substr($not, 0, 255),
                'testler_gecti' => $gecen === count($testler) ? 1 : 0,
                'test_ozeti' => mb_substr($gecen . '/' . count($testler) . ' test geçti', 0, 100),
                'test_sonucu' => (string) json_encode(array_map(static fn (array $r): array => ['ad' => $r['ad'], 'gecti' => $r['gecti'], 'mesaj' => $r['mesaj']], $testler), JSON_UNESCAPED_UNICODE),
                'yayinda' => 0,
                'olusturma' => $now,
            ]);
            return $no;
        });
    }

    /** Sürümü yayına alır (diğerleri yayından çıkar). */
    public static function yayinla(int $formulId, int $no): void
    {
        $db = Database::instance();
        $db->transaction(static function () use ($db, $formulId, $no): void {
            $db->update('formul_surumleri', ['yayinda' => 0], 'formul_id = :f', ['f' => $formulId]);
            $db->update('formul_surumleri', ['yayinda' => 1], 'formul_id = :f AND surum_no = :n', ['f' => $formulId, 'n' => $no]);
            $db->update('formuller', ['yayindaki_surum' => $no, 'guncelleme' => Database::now()], 'id = :f', ['f' => $formulId]);
        });
        Arac::flush();
    }

    /** Formül sistemini araç için kapatır: hiçbir sürüm yayında değil → koddaki hesap. */
    public static function kapat(int $formulId): void
    {
        $db = Database::instance();
        $db->transaction(static function () use ($db, $formulId): void {
            $db->update('formul_surumleri', ['yayinda' => 0], 'formul_id = :f', ['f' => $formulId]);
            $db->update('formuller', ['yayindaki_surum' => null, 'guncelleme' => Database::now()], 'id = :f', ['f' => $formulId]);
        });
        Arac::flush();
    }

    /**
     * Satır satır fark (LCS). Girdi iki metin; çıktı [['=', satır] | ['-', satır] | ['+', satır]].
     * @return array<int, array{0:string,1:string}>
     */
    public static function fark(string $eski, string $yeni): array
    {
        $a = explode("\n", $eski);
        $b = explode("\n", $yeni);
        $n = count($a);
        $m = count($b);
        if ($n * $m > 400000) { // çok büyük: kaba fark
            return array_merge(array_map(static fn ($s) => ['-', $s], $a), array_map(static fn ($s) => ['+', $s], $b));
        }
        $L = array_fill(0, $n + 1, array_fill(0, $m + 1, 0));
        for ($i = $n - 1; $i >= 0; $i--) {
            for ($j = $m - 1; $j >= 0; $j--) {
                $L[$i][$j] = $a[$i] === $b[$j] ? $L[$i + 1][$j + 1] + 1 : max($L[$i + 1][$j], $L[$i][$j + 1]);
            }
        }
        $out = [];
        $i = 0;
        $j = 0;
        while ($i < $n && $j < $m) {
            if ($a[$i] === $b[$j]) {
                $out[] = ['=', $a[$i]];
                $i++;
                $j++;
            } elseif ($L[$i + 1][$j] >= $L[$i][$j + 1]) {
                $out[] = ['-', $a[$i++]];
            } else {
                $out[] = ['+', $b[$j++]];
            }
        }
        while ($i < $n) {
            $out[] = ['-', $a[$i++]];
        }
        while ($j < $m) {
            $out[] = ['+', $b[$j++]];
        }
        return $out;
    }

    /** Tanımı fark/görüntüleme için okunaklı JSON'a çevirir. */
    public static function guzel(array $kaynak): string
    {
        return (string) json_encode($kaynak, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
    }
}
