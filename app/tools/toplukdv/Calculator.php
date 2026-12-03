<?php
declare(strict_types=1);

namespace App\Tools\Toplukdv;

use App\Core\Formul\Arac;
use App\Core\Formul\Plan;
use App\Core\Logger;
use App\Core\Num;

/**
 * Toplu KDV hesabı (fiyat listesi): Excel'den / metinden yapıştırılan her satır için KDV hariç, KDV ve KDV dahil tutar.
 *
 * Satır biçimi: [ürün adı] <ayraç> tutar [<ayraç> oran]. Ayraç sekme (Excel) veya noktalı virgüldür; ikisi de yoksa son
 * boşluktan bölünür. Tutarlarda Türkçe biçim (1.250,50) ve "TL" / "₺" eki kabul edilir; sekmeli/noktalı virgüllü
 * satırlarda tutar hücresindeki boşluklar (1 250,50) yok sayılır.
 * Oran sütunu: "sutun = oran" seçiliyse son sütun her satırda KDV oranıdır; "otomatik"te son sütun yalnızca % işareti
 * taşıyorsa ya da satırda en az üç sütun varsa ve değer bilinen bir orana (0, 1, 8, 10, 18, 20) eşitse oran sayılır.
 *
 * Yuvarlama (satır bazında, kuruş):
 *   KDV hariç → dahil: KDV = yuvarla(matrah × oran), toplam = matrah + KDV
 *   KDV dahil → hariç: matrah = yuvarla(toplam ÷ (1 + oran)), KDV = toplam − matrah (toplam aynen korunur)
 * Toplamlar yuvarlanmış satırların toplamıdır. Aynı hesap assets/js/tools/toplukdv.js'te birebir tekrarlanır.
 *
 * Formül sistemi: yayında bir sürüm varsa doğrulamalar ve hesap onunla yapılır (ilk tanım app/tools/toplukdv/formul.json; geçerli
 * satırlar liste girdisi, satır hesabı plan, oran dökümü grupla); metnin satırlara ayrıştırılması ve satır hataları kodda kalır.
 * Formül yoksa ya da hata verirse aşağıdaki kod (yedek) çalışır.
 */
final class Calculator
{
    public const AZAMI_SATIR = 1000;
    public const AZAMI_KARAKTER = 200000;
    /** Yürürlükteki oranlara ek olarak "otomatik" modda tanınan oranlar (%0 istisna; %8 ve %18, 10.07.2023 öncesi). */
    public const EK_TANINAN = [0, 8, 18];

    /** "Otomatik" modda oran sütunu olarak tanınan değerler: EK_TANINAN + Tax::kdvOranlari() (artan, tekrarsız). @return float[] */
    public static function taninan(): array
    {
        $out = array_values(array_unique(array_map('floatval', array_merge(self::EK_TANINAN, \App\Core\Tax::kdvOranlari()))));
        sort($out);
        return $out;
    }

    /** Baş/son boşlukları NBSP ve dar NBSP dahil kırpar (JS String.prototype.trim ile aynı sonuç). */
    public static function kirp(string $s): string
    {
        return preg_replace('/^[\s\x{00A0}\x{202F}\x{FEFF}]+|[\s\x{00A0}\x{202F}\x{FEFF}]+$/u', '', $s) ?? $s;
    }

    /**
     * @return array{ad: string, tutar: ?float, oran: ?float, hata: ?string, ham: string}
     */
    public static function parseLine(string $line, bool $oranSutunu, ?array $taninan = null): array
    {
        $taninan ??= self::taninan();
        $ham = mb_substr($line, 0, 80);
        $parts = preg_match('/[\t;]/', $line) ? preg_split('/[\t;]/', $line) : self::splitSpace($line);
        $parts = array_map(static fn ($p) => self::kirp((string) $p), $parts ?: []);
        while ($parts && end($parts) === '') {
            array_pop($parts); // Excel satır sonundaki boş hücreler
        }
        $out = ['ad' => '', 'tutar' => null, 'oran' => null, 'hata' => null, 'ham' => $ham];
        if (!$parts) {
            $out['hata'] = 'Satırda tutar yok.';
            return $out;
        }
        $son = (string) end($parts);
        $yuzde = (bool) preg_match('/%/', $son);
        $oranAday = self::rate($son);
        $oranVar = $oranSutunu
            ? count($parts) >= 2
            : $oranAday !== null && count($parts) >= 2 && ($yuzde || (count($parts) >= 3 && in_array($oranAday, $taninan, true)));
        if ($oranVar) {
            array_pop($parts);
            if ($oranAday === null) {
                $out['hata'] = 'KDV oranı okunamadı (0 ile 100 arasında olmalı, ör. 20 veya %10).';
            }
            $out['oran'] = $oranAday;
        } elseif ($oranSutunu) {
            $out['hata'] = 'Oran sütunu seçili, ama satırda tutar ve oran için iki sütun yok.';
        }
        $tutarHam = (string) array_pop($parts);
        $out['ad'] = mb_substr(self::kirp(implode(' ', $parts)), 0, 120);
        $tutar = self::amount($tutarHam);
        if ($out['hata'] === null) {
            if ($tutar === null || is_nan($tutar)) {
                $out['hata'] = 'Tutar okunamadı (ör. 1.250,50).';
            } elseif ($tutar < 0) {
                $out['hata'] = 'Tutar negatif olamaz.';
            } elseif ($tutar > 1e12) {
                $out['hata'] = 'Tutar çok büyük.';
            }
        }
        $out['tutar'] = $out['hata'] === null ? $tutar : null;
        return $out;
    }

    /** Ayraç yoksa: son boşluktan (oran % taşıyorsa son iki boşluktan) böl. @return string[] */
    private static function splitSpace(string $line): array
    {
        $tok = array_values(array_filter(preg_split('/[\s\x{00A0}\x{202F}]+/u', self::kirp($line)) ?: [], static fn ($t) => $t !== ''));
        if (count($tok) <= 1) {
            return $tok;
        }
        $last = array_pop($tok);
        if ($tok && preg_match("/^(TL|TRY|₺)$/iu", $last)) {
            $last = array_pop($tok) . $last; // "1.250,50 TL"
        }
        if (str_contains($last, '%') && count($tok) >= 1) {
            $tutar = array_pop($tok);
            return [implode(' ', $tok), $tutar, $last];
        }
        return [implode(' ', $tok), $last];
    }

    /** "1.250,50 TL" · "₺1.250,50" · "1 250,50" → 1250.5; boş → null; geçersiz → NAN */
    public static function amount(string $s): ?float
    {
        $s = preg_replace('/(TL|TRY|₺)/iu', '', $s) ?? '';
        $s = preg_replace('/[\s\x{00A0}\x{202F}]+/u', '', $s) ?? '';
        if ($s === '') {
            return null;
        }
        return Num::parse($s);
    }

    /** "%20" · "20%" · "20" · "1,5" → oran; 0–100 dışı ya da geçersiz → null */
    public static function rate(string $s): ?float
    {
        $s = self::kirp(str_replace('%', '', $s));
        if ($s === '') {
            return null;
        }
        $v = Num::parse($s);
        return $v !== null && is_finite($v) && $v >= 0 && $v <= 100 ? $v : null;
    }

    /** @return array{matrah: float, kdv: float, toplam: float} */
    public static function satir(float $tutar, float $oran, string $yon): array
    {
        $t = Num::round2($tutar);
        if ($yon === 'dahil') {
            $matrah = Num::round2($t / (1 + $oran / 100));
            return ['matrah' => $matrah, 'kdv' => Num::round2($t - $matrah), 'toplam' => $t];
        }
        $kdv = Num::round2($t * $oran / 100);
        return ['matrah' => $t, 'kdv' => $kdv, 'toplam' => Num::round2($t + $kdv)];
    }

    /**
     * @return array{rows: array<int, array<string, mixed>>, toplam: array{matrah: float, kdv: float, toplam: float},
     *   gruplar: array<int, array{oran: float, adet: int, matrah: float, kdv: float, toplam: float}>, gecerli: int, hatali: int,
     *   baslik: bool, kesildi: bool, kisaltildi: bool}
     * @throws \InvalidArgumentException
     */
    /**
     * Satır sonlarını LF'ye çevirir, AZAMI_KARAKTER'i aşan metnin sınırdaki yarım satırını atar, satırları kırpıp boşları ayıklar.
     * @return array{0: list<string>, 1: bool} [satırlar, kısaltıldı mı]
     */
    private static function satirlar(string $metin): array
    {
        $metin = str_replace(["\r\n", "\r"], "\n", $metin);
        $kisaltildi = false;
        if (mb_strlen($metin) > self::AZAMI_KARAKTER) {
            $metin = mb_substr($metin, 0, self::AZAMI_KARAKTER);
            $son = mb_strrpos($metin, "\n");
            $metin = $son === false ? '' : mb_substr($metin, 0, $son);
            $kisaltildi = true;
        }
        return [array_values(array_filter(array_map([self::class, 'kirp'], explode("\n", $metin)), static fn ($l) => $l !== '')), $kisaltildi];
    }

    private const CIKTILAR = ['matrah', 'kdv', 'toplam', 'gecerli'];

    /**
     * Yayındaki formülle hesap (hesapla() ile aynı dönüş); formül yoksa/bozuksa null. Metin kodda satırlara ayrılır.
     * @return array<string, mixed>|null
     */
    private static function formul(string $metin, string $yon, float $varsayilan, bool $oranSutunu): ?array
    {
        if (!Arac::etkin('toplukdv')) {
            return null;
        }
        $yon = $yon === 'dahil' ? 'dahil' : 'haric';
        [$lines, $kisaltildi] = self::satirlar($metin);
        $satirSayisi = count($lines);
        $kesildi = count($lines) > self::AZAMI_SATIR;
        $lines = array_slice($lines, 0, self::AZAMI_SATIR);
        $taninan = self::taninan();
        $rows = [];
        $kalemler = [];
        $hatali = 0;
        $baslik = false;
        foreach ($lines as $i => $line) {
            $p = self::parseLine($line, $oranSutunu, $taninan);
            if ($i === 0 && $p['hata'] !== null && !preg_match('/\d/', $line)) {
                $baslik = true;
                continue;
            }
            $row = ['no' => count($rows) + 1, 'ad' => $p['ad'], 'ham' => $p['ham']];
            if ($p['hata'] !== null) {
                $row['hata'] = $p['hata'];
                $hatali++;
            } else {
                $kalemler[] = ['tutar' => (float) $p['tutar'], 'oran' => $p['oran']];
            }
            $rows[] = $row;
        }
        $c = Arac::calistir('toplukdv', ['yon' => $yon, 'varsayilan_oran' => $varsayilan, 'satir_sayisi' => (float) $satirSayisi, 'kalemler' => $kalemler]);
        if ($c === null) {
            return null;
        }
        foreach (self::CIKTILAR as $k) {
            if (!isset($c[$k]) || !is_float($c[$k])) {
                Logger::error('Formül beklenen sayısal çıktıyı vermedi; koddaki hesap kullanılıyor.', ['arac' => 'toplukdv', 'cikti' => $k]);
                return null;
            }
        }
        if (!($c['satirlar'] ?? null) instanceof Plan || !($c['oran_dokumu'] ?? null) instanceof Plan || count($c['satirlar']->satirlar) !== count($kalemler)) {
            Logger::error('Formül beklenen plan çıktısını vermedi; koddaki hesap kullanılıyor.', ['arac' => 'toplukdv']);
            return null;
        }
        $j = 0;
        foreach ($rows as &$row) {
            if (!isset($row['hata'])) {
                $r = $c['satirlar']->satirlar[$j++];
                $row += ['oran' => $r['oran'], 'matrah' => $r['matrah'], 'kdv' => $r['kdv'], 'toplam' => $r['toplam']];
            }
        }
        unset($row);
        $gruplar = array_map(static fn (array $g): array => ['oran' => $g['oran'], 'adet' => (int) $g['adet'], 'matrah' => $g['matrah'], 'kdv' => $g['kdv'],
            'toplam' => $g['toplam']], $c['oran_dokumu']->satirlar);
        return ['rows' => $rows, 'toplam' => ['matrah' => $c['matrah'], 'kdv' => $c['kdv'], 'toplam' => $c['toplam']], 'gruplar' => $gruplar,
            'gecerli' => (int) $c['gecerli'], 'hatali' => $hatali, 'baslik' => $baslik, 'kesildi' => $kesildi, 'kisaltildi' => $kisaltildi];
    }

    public static function hesapla(string $metin, string $yon, float $varsayilan, bool $oranSutunu): array
    {
        $f = self::formul($metin, $yon, $varsayilan, $oranSutunu);
        if ($f !== null) {
            return $f;
        }
        if ($varsayilan < 0 || $varsayilan > 100 || !is_finite($varsayilan)) {
            throw new \InvalidArgumentException('Varsayılan KDV oranı 0 ile 100 arasında olmalı.');
        }
        $yon = $yon === 'dahil' ? 'dahil' : 'haric';
        // Satır sonları LF'ye çevrilir (tarayıcı formu CRLF gönderir, textarea LF tutar: sınır iki tarafta aynı ölçülür).
        // Metin AZAMI_KARAKTER'i aşarsa sınırdaki yarım satır atılır: hiçbir satır kesik işlenmez.
        [$lines, $kisaltildi] = self::satirlar($metin);
        $taninan = self::taninan();
        if (!$lines) {
            throw new \InvalidArgumentException('En az bir satır girin (her satırda ürün adı ve tutar).');
        }
        $kesildi = count($lines) > self::AZAMI_SATIR;
        $lines = array_slice($lines, 0, self::AZAMI_SATIR);
        $rows = [];
        $top = ['matrah' => 0.0, 'kdv' => 0.0, 'toplam' => 0.0];
        $gruplar = [];
        $gecerli = 0;
        $hatali = 0;
        $baslik = false;
        foreach ($lines as $i => $line) {
            $p = self::parseLine($line, $oranSutunu, $taninan);
            if ($i === 0 && $p['hata'] !== null && !preg_match('/\d/', $line)) {
                $baslik = true; // rakam içermeyen ilk satır: Excel başlık satırı, atlanır
                continue;
            }
            $row = ['no' => count($rows) + 1, 'ad' => $p['ad'], 'ham' => $p['ham']];
            if ($p['hata'] !== null) {
                $row['hata'] = $p['hata'];
                $hatali++;
                $rows[] = $row;
                continue;
            }
            // + 0.0: "-0" oranı "0" ile aynı gruba düşer (−0.0 + 0.0 = +0.0; formül de böyle normalleştirir)
            $oran = ($p['oran'] ?? $varsayilan) + 0.0;
            $s = self::satir((float) $p['tutar'], $oran, $yon);
            $row += ['oran' => $oran] + $s;
            foreach ($s as $k => $v) {
                $top[$k] += $v;
            }
            $key = (string) (round($oran, 4) + 0.0);
            $gruplar[$key] ??= ['oran' => $oran, 'adet' => 0, 'matrah' => 0.0, 'kdv' => 0.0, 'toplam' => 0.0];
            $gruplar[$key]['adet']++;
            foreach ($s as $k => $v) {
                $gruplar[$key][$k] += $v;
            }
            $gecerli++;
            $rows[] = $row;
        }
        if ($gecerli === 0) {
            throw new \InvalidArgumentException('Hiçbir satırda geçerli bir tutar bulunamadı. Her satırda ürün adı ve tutar olmalı (ör. Kalem 1;1.250,50).');
        }
        $top = array_map(static fn (float $v) => Num::round2($v), $top);
        foreach ($gruplar as &$g) {
            foreach (['matrah', 'kdv', 'toplam'] as $k) {
                $g[$k] = Num::round2($g[$k]);
            }
        }
        unset($g);
        usort($gruplar, static fn ($a, $b) => $a['oran'] <=> $b['oran']);
        return ['rows' => $rows, 'toplam' => $top, 'gruplar' => $gruplar, 'gecerli' => $gecerli, 'hatali' => $hatali,
            'baslik' => $baslik, 'kesildi' => $kesildi, 'kisaltildi' => $kisaltildi];
    }
}
