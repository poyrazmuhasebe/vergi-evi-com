<?php
declare(strict_types=1);

namespace App\Tools\Issizlik;

use App\Core\Formul\Arac;
use App\Core\Formul\Plan;
use App\Core\Num;
use App\Core\Tax;

/**
 * İşsizlik ödeneği (4447 s.K. md. 48, 50, 51).
 *
 * - Hak şartı: fesihten önceki son 120 gün kesintisiz hizmet akdi + son 3 yılda en az 600 gün prim + kişinin isteği ve
 *   kusuru dışında fesih (istifa ve 4857 md. 25/II ahlak ve iyiniyet feshi hak doğurmaz).
 * - Süre: süre tablosundaki en büyük eşik (600 → 180, 900 → 240, 1080 → 300 gün).
 * - Aylık brüt ödenek = (son 4 ay brüt kazanç toplamı / 4) × %40; üst sınır = brüt asgari ücret × %80. Üst sınır her
 *   ödemenin tarihindeki asgari ücretten türetilir (asgari ücret haritası 'YYYY-AA' => tutar).
 * - Kesinti yalnız damga vergisi (binde 7,59, asgari ücret istisnası uygulanmaz); her ödemede kuruşa yuvarlanır.
 * - Başvuru fesihten itibaren 30 gün içinde; gecikilen gün toplam hak süresinden düşülür (md. 48).
 * - Ödeme her ayın 5'inde; ilk ödeme başvurunun izleyen ayının 5'i varsayılır (tahmini), her ödeme 30 günlüktür,
 *   son ödeme kalan günler kadardır.
 * Aynı formül görünüm betiğinde birebir tekrarlanır (views/index.php).
 */
final class Calculator
{
    public const MAX_PRIM = 1080;

    /** Fesih nedenleri: kod => [etiket, hak doğurur mu] */
    public const NEDENLER = [
        'isveren' => ['İşveren feshi (ahlak ve iyiniyet kurallarına aykırılık dışında)', true],
        'hakli' => ['İşçinin haklı nedenle feshi (4857 md. 24)', true],
        'sure' => ['Belirli süreli iş sözleşmesinin sona ermesi', true],
        'kapanma' => ['İşyerinin kapanması, el değiştirmesi veya özelleştirme', true],
        'istifa' => ['İstifa (haklı neden olmadan)', false],
        'ahlak' => ['Ahlak ve iyiniyet kurallarına aykırılık nedeniyle işveren feshi (4857 md. 25/II)', false],
    ];

    /**
     * Yönetim panelindeki parametreler (Tax::get) ve tarihe göre asgari ücret haritası.
     * @return array{oran:float, tavanOrani:float, tablo:array<int, array{0:int,1:int}>, kesintisizGun:int, basvuruGun:int, damgaBinde:float, asgari:array<string,float>}
     */
    public static function params(): array
    {
        $tablo = json_decode(Tax::get('issizlikodenek_sure_tablosu', '[[600,180],[900,240],[1080,300]]'), true);
        return [
            'oran' => (float) str_replace(',', '.', Tax::get('issizlikodenek_oran', '40')),
            'tavanOrani' => (float) str_replace(',', '.', Tax::get('issizlikodenek_tavan_orani', '80')),
            'tablo' => self::tablo(is_array($tablo) ? $tablo : []),
            'kesintisizGun' => (int) Tax::get('issizlikodenek_kesintisiz_gun', '120'),
            'basvuruGun' => (int) Tax::get('issizlikodenek_basvuru_gun', '30'),
            'damgaBinde' => Tax::float('damga_ucret_binde'),
            'asgari' => self::asgariMap(Tax::baseYear() - 3, Tax::baseYear() + 3),
        ];
    }

    /** Süre tablosunu [[eşik, gün], …] artan eşik sırasıyla döndürür; geçersiz satırlar atılır. */
    public static function tablo(array $raw): array
    {
        $out = [];
        foreach ($raw as $r) {
            if (is_array($r) && isset($r[0], $r[1]) && is_numeric($r[0]) && is_numeric($r[1])) {
                $out[] = [(int) $r[0], (int) $r[1]];
            }
        }
        usort($out, static fn (array $a, array $b): int => $a[0] <=> $b[0]);
        return $out ?: [[600, 180], [900, 240], [1080, 300]];
    }

    /**
     * Her ayın 5'inde (ödeme günü) yürürlükteki brüt asgari ücret: 'YYYY-AA' => tutar.
     * @return array<string, float>
     */
    public static function asgariMap(int $fromYear, int $toYear): array
    {
        $tz = new \DateTimeZone('Europe/Istanbul');
        $out = [];
        for ($y = $fromYear; $y <= $toYear; $y++) {
            for ($m = 1; $m <= 12; $m++) {
                $key = sprintf('%04d-%02d', $y, $m);
                $out[$key] = (float) str_replace(',', '.', Tax::getAt('asgari_ucret_brut', new \DateTimeImmutable($key . '-05', $tz)));
            }
        }
        return $out;
    }

    /** Haritada ay yoksa en yakın uçtaki değer (görünüm betiğiyle aynı kural). */
    public static function asgariAt(array $map, string $ym): float
    {
        if (isset($map[$ym])) {
            return (float) $map[$ym];
        }
        $keys = array_keys($map);
        sort($keys);
        if (!$keys) {
            return 0.0;
        }
        return (float) $map[$ym < $keys[0] ? $keys[0] : $keys[count($keys) - 1]];
    }

    /** Prim gününe göre ödenek süresi (gün); eşiğin altında 0. */
    public static function sure(int $prim, array $tablo): int
    {
        $gun = 0;
        foreach ($tablo as [$esik, $g]) {
            if ($prim >= $esik) {
                $gun = $g;
            }
        }
        return $gun;
    }

    /**
     * @param array<string, mixed>|null $p params() biçiminde; null ise yönetim panelindeki değerler
     * @return array<string, mixed>
     * @throws \InvalidArgumentException
     */
    public static function hesapla(
        float $toplamKazanc,
        int $primGun,
        bool $kesintisiz,
        string $neden,
        \DateTimeImmutable $fesih,
        ?\DateTimeImmutable $basvuru = null,
        ?array $p = null,
    ): array {
        $p ??= self::params();
        // Yayındaki formül (Yönetim → Hesaplama formülleri); yoksa ya da hata verirse aşağıdaki koddaki hesap (yedek).
        $f = self::formul($toplamKazanc, $primGun, $kesintisiz, $neden, $fesih, $basvuru, $p);
        if ($f !== null) {
            return $f;
        }
        if (!is_finite($toplamKazanc) || $toplamKazanc <= 0 || $toplamKazanc > 4e9) {
            throw new \InvalidArgumentException('Son 4 ayın brüt kazanç toplamı 0\'dan büyük olmalıdır.');
        }
        if ($primGun < 0 || $primGun > self::MAX_PRIM) {
            throw new \InvalidArgumentException('Son 3 yıldaki prim gün sayısı 0 ile 1.080 arasında olmalıdır.');
        }
        if (!isset(self::NEDENLER[$neden])) {
            throw new \InvalidArgumentException('Fesih nedenini seçin.');
        }
        $basvuruVarsayildi = $basvuru === null;
        $basvuru ??= $fesih;
        if ($basvuru < $fesih) {
            throw new \InvalidArgumentException('Başvuru tarihi fesih tarihinden önce olamaz.');
        }

        $tablo = $p['tablo'];
        $ilkEsik = $tablo[0][0];
        $sureGun = self::sure($primGun, $tablo);
        $gecen = (int) $fesih->diff($basvuru)->days;
        $gecikme = max(0, $gecen - (int) $p['basvuruGun']);
        $kalanGun = max(0, $sureGun - $gecikme);

        $nedenler = [];
        if (!self::NEDENLER[$neden][1]) {
            $nedenler[] = $neden === 'istifa'
                ? 'İstifa eden sigortalı işsizlik ödeneğine hak kazanamaz; iş sözleşmesi kişinin isteği ve kusuru dışında sona ermiş olmalıdır.'
                : 'Ahlak ve iyiniyet kurallarına aykırılık nedeniyle (4857 md. 25/II) sona eren sözleşmede işsizlik ödeneği hakkı doğmaz.';
        }
        if (!$kesintisiz) {
            $nedenler[] = 'Fesihten önceki son ' . (int) $p['kesintisizGun'] . ' gün kesintisiz hizmet akdine tabi çalışmış olmak gerekir.';
        }
        if ($sureGun === 0) {
            $nedenler[] = 'Son 3 yılda en az ' . number_format($ilkEsik, 0, ',', '.') . ' gün işsizlik sigortası primi ödenmiş olmalıdır (girilen: ' . number_format($primGun, 0, ',', '.') . ' gün).';
        } elseif ($kalanGun === 0) {
            $nedenler[] = 'Başvurudaki ' . $gecikme . ' günlük gecikme, ' . $sureGun . ' günlük hak süresinin tamamını tüketiyor.';
        }
        $hak = $nedenler === [];

        $oran = (float) $p['oran'];
        $tavanOrani = (float) $p['tavanOrani'];
        $aylikOrtalama = $toplamKazanc / 4;
        $ham = $aylikOrtalama * $oran / 100;
        $ilkOdeme = $basvuru->setDate((int) $basvuru->format('Y'), (int) $basvuru->format('n') + 1, 5);
        $tavan = self::asgariAt($p['asgari'], $ilkOdeme->format('Y-m')) * $tavanOrani / 100;
        $aylikBrut = Num::round2(min($ham, $tavan));
        $aylikDamga = Num::round2($aylikBrut * (float) $p['damgaBinde'] / 1000);

        $odemeler = [];
        $tb = 0.0;
        $td = 0.0;
        if ($hak) {
            $adet = (int) ceil($kalanGun / 30);
            for ($i = 0; $i < $adet; $i++) {
                $t = $basvuru->setDate((int) $basvuru->format('Y'), (int) $basvuru->format('n') + 1 + $i, 5);
                $gun = min(30, $kalanGun - 30 * $i);
                $cap = self::asgariAt($p['asgari'], $t->format('Y-m')) * $tavanOrani / 100;
                $b = Num::round2(min($ham, $cap) * $gun / 30);
                $dm = Num::round2($b * (float) $p['damgaBinde'] / 1000);
                $odemeler[] = ['tarih' => $t->format('d.m.Y'), 'iso' => $t->format('Y-m-d'), 'gun' => $gun, 'brut' => $b, 'damga' => $dm, 'net' => Num::round2($b - $dm)];
                $tb += $b;
                $td += $dm;
            }
        }

        return [
            'hak' => $hak,
            'nedenler' => $nedenler,
            'sureGun' => $sureGun,
            'gecikme' => $gecikme,
            'kalanGun' => $hak ? $kalanGun : 0,
            'sonBasvuru' => $fesih->modify('+' . (int) $p['basvuruGun'] . ' days')->format('d.m.Y'),
            'basvuruVarsayildi' => $basvuruVarsayildi,
            'aylikOrtalama' => $aylikOrtalama,
            'ham' => $ham,
            'tavan' => $tavan,
            'tavanUygulandi' => $ham > $tavan,
            'gunlukBrut' => $aylikBrut / 30,
            'aylikBrut' => $aylikBrut,
            'aylikDamga' => $aylikDamga,
            'aylikNet' => Num::round2($aylikBrut - $aylikDamga),
            'odemeler' => $odemeler,
            'toplamBrut' => Num::round2($tb),
            'toplamDamga' => Num::round2($td),
            'toplamNet' => Num::round2($tb - $td),
            'ilkOdeme' => $hak && $odemeler ? $odemeler[0]['tarih'] : null,
        ];
    }

    /** Hak doğmayan durumların açıklamaları (hesapla() ile aynı metin ve sıra). @return string[] */
    private static function nedenMetinleri(string $neden, bool $nedenHakki, bool $kesintisiz, int $sureGun, int $kalanGun, int $gecikme, int $primGun, array $p): array
    {
        $nedenler = [];
        if (!$nedenHakki) {
            $nedenler[] = $neden === 'istifa'
                ? 'İstifa eden sigortalı işsizlik ödeneğine hak kazanamaz; iş sözleşmesi kişinin isteği ve kusuru dışında sona ermiş olmalıdır.'
                : 'Ahlak ve iyiniyet kurallarına aykırılık nedeniyle (4857 md. 25/II) sona eren sözleşmede işsizlik ödeneği hakkı doğmaz.';
        }
        if (!$kesintisiz) {
            $nedenler[] = 'Fesihten önceki son ' . (int) $p['kesintisizGun'] . ' gün kesintisiz hizmet akdine tabi çalışmış olmak gerekir.';
        }
        if ($sureGun === 0) {
            $nedenler[] = 'Son 3 yılda en az ' . number_format($p['tablo'][0][0], 0, ',', '.') . ' gün işsizlik sigortası primi ödenmiş olmalıdır (girilen: ' . number_format($primGun, 0, ',', '.') . ' gün).';
        } elseif ($kalanGun === 0) {
            $nedenler[] = 'Başvurudaki ' . $gecikme . ' günlük gecikme, ' . $sureGun . ' günlük hak süresinin tamamını tüketiyor.';
        }
        return $nedenler;
    }

    /**
     * Yayındaki formülle hesap (app/tools/issizlik/formul.json); formül yoksa, bozuksa ya da beklenen türde çıktı vermezse null.
     * Süre tablosu ve ay ay asgari ücret liste girdisi olarak verilir; dönüş hesapla() ile aynı biçimdedir.
     */
    private static function formul(float $toplamKazanc, int $primGun, bool $kesintisiz, string $neden, \DateTimeImmutable $fesih, ?\DateTimeImmutable $basvuru, array $p): ?array
    {
        $asgari = [];
        $map = $p['asgari'] ?? [];
        ksort($map);
        foreach ($map as $ym => $t) {
            if (!preg_match('/^(\d{4})-(\d{2})$/D', (string) $ym, $m)) {
                return null;
            }
            $asgari[] = ['donem' => (float) ((int) $m[1] * 100 + (int) $m[2]), 'tutar' => (float) $t];
        }
        $tablo = array_map(static fn (array $r): array => ['esik' => (float) $r[0], 'gun' => (float) $r[1]], $p['tablo'] ?? []);
        if ($asgari === [] || $tablo === []) {
            return null;
        }
        $bas = $basvuru ?? $fesih;
        $c = Arac::calistir('issizlik', [
            'toplam_kazanc' => $toplamKazanc, 'prim_gun' => (float) $primGun, 'kesintisiz' => $kesintisiz ? 1.0 : 0.0, 'neden' => $neden,
            'fesih' => $fesih->format('Y-m-d'), 'basvuru' => $bas->format('Y-m-d'),
            'oran' => (float) $p['oran'], 'tavan_orani' => (float) $p['tavanOrani'], 'basvuru_gun' => (float) (int) $p['basvuruGun'],
            'damga_binde' => (float) $p['damgaBinde'], 'sure_tablosu' => $tablo, 'asgari' => $asgari,
        ]);
        if ($c === null || !(($c['odemeler'] ?? null) instanceof Plan)) {
            return null;
        }
        foreach (['sureGun', 'gecikme', 'kalanGunHam', 'kalanGun', 'aylikOrtalama', 'ham', 'tavan', 'gunlukBrut', 'aylikBrut', 'aylikDamga', 'aylikNet', 'toplamBrut', 'toplamDamga', 'toplamNet'] as $k) {
            if (!is_float($c[$k] ?? null)) {
                return null;
            }
        }
        foreach (['hak', 'nedenHakki', 'tavanUygulandi'] as $k) {
            if (!is_bool($c[$k] ?? null)) {
                return null;
            }
        }
        $odemeler = [];
        foreach ($c['odemeler']->satirlar as $r) {
            if (!is_string($r['odeme_tarihi'] ?? null) || !is_float($r['gun'] ?? null) || !is_float($r['brut'] ?? null) || !is_float($r['damga'] ?? null) || !is_float($r['net'] ?? null)) {
                return null;
            }
            $t = \DateTimeImmutable::createFromFormat('!Y-m-d', $r['odeme_tarihi']);
            if ($t === false) {
                return null;
            }
            $odemeler[] = ['tarih' => $t->format('d.m.Y'), 'iso' => $r['odeme_tarihi'], 'gun' => (int) $r['gun'], 'brut' => $r['brut'], 'damga' => $r['damga'], 'net' => $r['net']];
        }
        $hak = $c['hak'];
        return [
            'hak' => $hak,
            'nedenler' => self::nedenMetinleri($neden, $c['nedenHakki'], $kesintisiz, (int) $c['sureGun'], (int) $c['kalanGunHam'], (int) $c['gecikme'], $primGun, $p),
            'sureGun' => (int) $c['sureGun'],
            'gecikme' => (int) $c['gecikme'],
            'kalanGun' => (int) $c['kalanGun'],
            'sonBasvuru' => $fesih->modify('+' . (int) $p['basvuruGun'] . ' days')->format('d.m.Y'),
            'basvuruVarsayildi' => $basvuru === null,
            'aylikOrtalama' => $c['aylikOrtalama'],
            'ham' => $c['ham'],
            'tavan' => $c['tavan'],
            'tavanUygulandi' => $c['tavanUygulandi'],
            'gunlukBrut' => $c['gunlukBrut'],
            'aylikBrut' => $c['aylikBrut'],
            'aylikDamga' => $c['aylikDamga'],
            'aylikNet' => $c['aylikNet'],
            'odemeler' => $odemeler,
            'toplamBrut' => $c['toplamBrut'],
            'toplamDamga' => $c['toplamDamga'],
            'toplamNet' => $c['toplamNet'],
            'ilkOdeme' => $hak && $odemeler ? $odemeler[0]['tarih'] : null,
        ];
    }

    /** "170 gün (5 ay 20 gün)" */
    public static function sureMetni(int $gun): string
    {
        $ay = intdiv($gun, 30);
        $kalan = $gun % 30;
        $parca = ($ay > 0 ? $ay . ' ay' : '') . ($ay > 0 && $kalan > 0 ? ' ' : '') . ($kalan > 0 ? $kalan . ' gün' : '');
        return $gun . ' gün' . ($gun > 0 ? ' (' . $parca . ')' : '');
    }
}
