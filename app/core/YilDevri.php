<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Yıl devri koruması: Site Ayarları → parametre_yili ilerletilirken (ör. 2026 → 2027) eski temel yılda yürürlüğe giren dönemli
 * değerlerin (param_values; otomatik güncellemenin yazdıkları ve migration 0049/0062 kayıtları dahil) kaybolmasını önler.
 *
 * Sorun: Tax::resolve kuralı gereği temel yıldan ÖNCE başlayan dönemli kayıt, temel yıl başından sonraki tarihlerde yok sayılır.
 * Yıl ilerleyince 2026-11-27 tarihli %3,2 gecikme zammı 2027'de görünmez olur ve Site Ayarları'ndaki eski temel değer (%3,7) geri gelir.
 *
 * Karar (taşıma, settings'e DEĞİL yeni yılın 1 Ocak dönemine): her anahtarın eski temel yıl içinde başlayan SON yayındaki dönemli
 * değeri temel değerden farklıysa, aynı değer yeni temel yılın 1 Ocak tarihli dönemine (yayında) yazılır. Böylece
 *  - yeni yıldaki tarihlerde değer korunur (dönem kaydı temel yıl başında başladığı için temel değerin önüne geçer);
 *  - geçmiş tarihli hesaplar HİÇ değişmez (temel değer ve eski kayıtlara dokunulmaz; Tax::timeline gün gün aynı kalır).
 * Temel değeri (settings) değiştirmek geçmişi bozardı: ilk dönem kaydından önceki tarihler eski temel değer yerine taşınan değeri görürdü
 * (ör. vergi tecil faizi 27.11.2026 öncesi günlerde %39 yerine %29).
 * Yeni yılın 1 Ocak döneminde anahtarın zaten bir değeri varsa (yönetici girmiş) dokunulmaz. O tarihte TASLAK bir dönem varsa taşıma
 * yapılmaz ve yıl devri engellenir (taslağa yayındaki değer eklemek dönemin durumunu karıştırırdı): yönetici listeyi görüp taslağı
 * tamamlar/yayına alır ya da siler. Aynı istekte temel değeri değiştirilen anahtarlar taşınmaz (yöneticinin yeni değeri geçerli olsun).
 */
final class YilDevri
{
    public const NOT = 'Yıl devri: önceki yılın son dönem değeri taşındı';

    /**
     * Taşınması gereken değerler.
     * @param string[] $atla bu istekte temel değeri değişen anahtarlar
     * @return array<int, array{skey: string, kaynak: string, deger: string, temel: string}>
     */
    public static function tasinacaklar(int $eski, int $yeni, array $atla = []): array
    {
        if ($yeni <= $eski || $eski < 1900 || $yeni > 2200) {
            return [];
        }
        $db = Database::instance();
        $bas = sprintf('%04d-01-01', $eski);
        $hedef = sprintf('%04d-01-01', $yeni);
        $son = [];
        foreach ($db->fetchAll("SELECT skey, valid_from, svalue FROM param_values WHERE status = 'yayinda' AND skey <> 'parametre_yili'
            AND valid_from >= ? AND valid_from < ? ORDER BY valid_from", [$bas, $hedef]) as $r) {
            $son[(string) $r['skey']] = ['kaynak' => substr((string) $r['valid_from'], 0, 10), 'deger' => (string) $r['svalue']];
        }
        if ($son === []) {
            return [];
        }
        $temel = [];
        foreach ($db->fetchAll("SELECT skey, svalue FROM settings WHERE sgroup = 'parametreler'") as $r) {
            $temel[(string) $r['skey']] = (string) $r['svalue'];
        }
        $dolu = [];
        foreach ($db->fetchAll('SELECT skey FROM param_values WHERE valid_from = ?', [$hedef]) as $r) {
            $dolu[(string) $r['skey']] = true;
        }
        $out = [];
        foreach ($son as $k => $v) {
            $t = $temel[$k] ?? (Tax::DEFAULTS[$k] ?? '');
            if (trim($v['deger']) === '' || in_array($k, $atla, true) || isset($dolu[$k]) || self::ayni($v['deger'], $t)) {
                continue;
            }
            $out[] = ['skey' => $k, 'kaynak' => $v['kaynak'], 'deger' => $v['deger'], 'temel' => $t];
        }
        return $out;
    }

    /** Yıl devri engelleniyorsa nedeni (yeni yılın 1 Ocak'ında taslak dönem var ve taşınacak değer var); yoksa null. */
    public static function engel(int $eski, int $yeni, array $atla = []): ?string
    {
        $liste = self::tasinacaklar($eski, $yeni, $atla);
        if ($liste === []) {
            return null;
        }
        $hedef = sprintf('%04d-01-01', $yeni);
        $durum = Database::instance()->value('SELECT status FROM param_values WHERE valid_from = ? AND skey = ?', [$hedef, 'parametre_yili']);
        if ($durum !== 'taslak') {
            return null;
        }
        return 'Parametre yılı ' . $yeni . ' yapılmadı: ' . tr_date($hedef) . ' tarihli dönem taslakta ve şu dönemli değerler yeni yıla taşınmalı: '
            . self::ozet($liste) . '. Parametre dönemleri ekranında bu değerleri taslak döneme girip yayına alın (ya da taslağı silin), sonra yılı yeniden değiştirin.';
    }

    /**
     * Taşımayı yapar (çağıran engel()'i önceden denetler). Açık bir veritabanı işlemi varsa onun içinde çalışır.
     * @param string[] $atla
     * @return array<int, array{skey: string, kaynak: string, deger: string, temel: string}> taşınanlar
     */
    public static function tasi(int $eski, int $yeni, array $atla = []): array
    {
        $liste = self::tasinacaklar($eski, $yeni, $atla);
        if ($liste === []) {
            return [];
        }
        $db = Database::instance();
        $hedef = sprintf('%04d-01-01', $yeni);
        $yaz = static function () use ($db, $liste, $hedef, $eski, $yeni): void {
            $simdi = Database::now();
            if (!$db->value('SELECT 1 FROM param_values WHERE valid_from = ? AND skey = ?', [$hedef, 'parametre_yili'])) {
                $db->insert('param_values', ['skey' => 'parametre_yili', 'valid_from' => $hedef, 'svalue' => (string) $yeni, 'status' => 'yayinda',
                    'note' => mb_substr(self::NOT . ' (' . $eski . ' → ' . $yeni . ')', 0, 255), 'updated_at' => $simdi]);
            }
            foreach ($liste as $x) {
                $db->insert('param_values', ['skey' => $x['skey'], 'valid_from' => $hedef, 'svalue' => $x['deger'], 'status' => 'yayinda',
                    'note' => mb_substr(self::NOT . ': ' . $x['kaynak'], 0, 255), 'updated_at' => $simdi]);
            }
        };
        if ($db->pdo()->inTransaction()) {
            $yaz();
        } else {
            $db->transaction(static function () use ($yaz): void {
                $yaz();
            });
        }
        Tax::flush();
        Cache::clear();
        Audit::log('parametre_yil_devri', mb_substr('Parametre yılı ' . $eski . ' → ' . $yeni . '; ' . $hedef . ' dönemine taşınan: ' . self::ozet($liste), 0, 500));
        return $liste;
    }

    /** @param array<int, array{skey: string, kaynak: string, deger: string, temel: string}> $liste */
    public static function ozet(array $liste): string
    {
        return implode('; ', array_map(static fn (array $x): string => $x['skey'] . ' = ' . mb_strimwidth($x['deger'], 0, 40, '…')
            . ' (' . tr_date($x['kaynak']) . ' dönemi; temel değer ' . ($x['temel'] === '' ? 'boş' : mb_strimwidth($x['temel'], 0, 40, '…')) . ')', $liste));
    }

    private static function ayni(string $a, string $b): bool
    {
        $a = trim($a);
        $b = trim($b);
        return $a === $b || (is_numeric($a) && is_numeric($b) && (float) $a === (float) $b);
    }
}
