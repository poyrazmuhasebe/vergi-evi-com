<?php
declare(strict_types=1);

namespace App\Tools\Dovizdegerleme;

use App\Core\Formul\Arac;
use App\Core\Formul\Plan;
use App\Core\Logger;
use App\Core\Num;

/**
 * Dönem sonu döviz değerlemesi (VUK md. 280; kurlar: Hazine ve Maliye Bakanlığınca ilan edilen / TCMB kurları).
 *
 * Satır başına: yeni TL değeri = round2(döviz tutarı × değerleme kuru); kayıtlı TL değer doğrudan girilir ya da
 * round2(döviz tutarı × kayıt kuru) bulunur; kur farkı = yeni − kayıtlı.
 * - Varlıklar (kasa 100, banka 102, alacak 120): fark > 0 → 646 Kambiyo Kârları, fark < 0 → 656 Kambiyo Zararları.
 * - Kaynaklar (borç 320, banka kredisi 300): fark > 0 (TL borç arttı) → 656, fark < 0 → 646.
 * Kayıtlar aynı borç/alacak hesap çifti için toplanır. Kur canlı çekilmez; kullanıcı girer.
 * Aynı hesap assets/js/tools/dovizdegerleme.js'te tekrarlanır.
 *
 * Formül sistemi: hesapla() önce yayındaki formülle (Yönetim → Hesaplama formülleri; ilk hâli app/tools/dovizdegerleme/formul.json)
 * çalışır. Satır denetimleri (satır numaralı mesajlar) ve hesap adları burada kalır: satırlardan biri geçersizse formül çağrılmaz,
 * aşağıdaki kod aynı sırayla aynı hatayı verir. Yayında sürüm yoksa ya da formül hata verirse aşağıdaki kod (yedek) çalışır.
 */
final class Calculator
{
    public const AZAMI = 30;
    /** tür => [etiket, hesap, kaynak mı] */
    public const TURLER = [
        'kasa' => ['Kasa (efektif)', '100 Kasa', false],
        'banka' => ['Banka (döviz hesabı)', '102 Bankalar', false],
        'alacak' => ['Alacak', '120 Alıcılar', false],
        'borc' => ['Borç', '320 Satıcılar', true],
        'kredi' => ['Banka kredisi', '300 Banka Kredileri', true],
    ];
    public const DOVIZLER = ['USD', 'EUR', 'GBP', 'CHF', 'Diğer'];
    public const GELIR = '646 Kambiyo Kârları';
    public const GIDER = '656 Kambiyo Zararları';

    /**
     * @param array<int, array{tur:string, doviz:string, tutar:float, kayit:float, kur:float, satir?:int}> $satirlar
     * @param bool $kayitKur true: kayit alanı kayıt kurudur, false: kayıtlı TL değerdir
     * @return array{rows: array, gelir: float, gider: float, net: float, varlikEski: float, varlikYeni: float, kaynakEski: float, kaynakYeni: float, kayitlar: array}
     * @throws \InvalidArgumentException
     */
    public static function hesapla(array $satirlar, bool $kayitKur): array
    {
        $f = self::formul($satirlar, $kayitKur);
        if ($f !== null) {
            return $f;
        }
        if ($satirlar === []) {
            throw new \InvalidArgumentException('En az bir dövizli hesabın tutarını, kayıtlı değerini ve değerleme kurunu girin.');
        }
        if (count($satirlar) > self::AZAMI) {
            throw new \InvalidArgumentException('En fazla ' . self::AZAMI . ' satır girilebilir.');
        }
        $rows = [];
        $kayit = [];
        $t = ['gelir' => 0.0, 'gider' => 0.0, 'varlikEski' => 0.0, 'varlikYeni' => 0.0, 'kaynakEski' => 0.0, 'kaynakYeni' => 0.0];
        foreach ($satirlar as $i => $s) {
            $no = $s['satir'] ?? $i + 1;
            $h = self::satirHatasi($s, $no, $kayitKur);
            if ($h !== null) {
                throw new \InvalidArgumentException($h);
            }
            [$ad, $hesap, $kaynak] = self::TURLER[$s['tur']];
            $eski = $kayitKur ? Num::round2($s['tutar'] * $s['kayit']) : Num::round2($s['kayit']);
            $yeni = Num::round2($s['tutar'] * $s['kur']);
            $fark = Num::round2($yeni - $eski);
            $gelirMi = $kaynak ? $fark < 0 : $fark > 0;
            $tutar = abs($fark);
            if ($tutar > 0) {
                $pair = $gelirMi ? [$hesap, self::GELIR] : [self::GIDER, $hesap];
                $key = $pair[0] . '|' . $pair[1];
                $kayit[$key] = [$pair[0], $pair[1], ($kayit[$key][2] ?? 0.0) + $tutar];
                $t[$gelirMi ? 'gelir' : 'gider'] += $tutar;
            }
            $t[$kaynak ? 'kaynakEski' : 'varlikEski'] += $eski;   // varlık ve kaynaklar ayrı toplanır
            $t[$kaynak ? 'kaynakYeni' : 'varlikYeni'] += $yeni;
            $rows[] = [
                'no' => $no, 'tur' => $s['tur'], 'ad' => $ad, 'hesap' => $hesap, 'doviz' => $s['doviz'], 'tutar' => $s['tutar'],
                'eski' => $eski, 'kur' => $s['kur'], 'yeni' => $yeni, 'fark' => $fark,
                'sonuc' => $tutar > 0 ? ($gelirMi ? 'gelir' : 'gider') : 'yok',
            ];
        }
        $kayitlar = array_map(static fn (array $k): array => [$k[0], $k[1], Num::round2($k[2])], array_values($kayit));
        return [
            'rows' => $rows,
            'gelir' => Num::round2($t['gelir']),
            'gider' => Num::round2($t['gider']),
            'net' => Num::round2($t['gelir'] - $t['gider']),
            'varlikEski' => Num::round2($t['varlikEski']),
            'varlikYeni' => Num::round2($t['varlikYeni']),
            'kaynakEski' => Num::round2($t['kaynakEski']),
            'kaynakYeni' => Num::round2($t['kaynakYeni']),
            'kayitlar' => $kayitlar,
        ];
    }

    /** Satır denetimi (sırayla ilk hata; satır numaralı mesaj), geçerliyse null. */
    private static function satirHatasi(array $s, int|string $no, bool $kayitKur): ?string
    {
        if (!isset(self::TURLER[$s['tur']])) {
            return $no . '. satırın hesap türünü seçin.';
        }
        if (!in_array($s['doviz'], self::DOVIZLER, true)) {
            return $no . '. satırın döviz cinsini seçin.';
        }
        if (is_nan($s['tutar']) || !($s['tutar'] > 0) || $s['tutar'] > 1e12) {
            return $no . '. satırın döviz tutarını girin (0\'dan büyük).';
        }
        if (is_nan($s['kayit']) || $s['kayit'] < 0 || $s['kayit'] > 1e13 || ($kayitKur && !($s['kayit'] > 0))) {
            return $no . '. satırın ' . ($kayitKur ? 'kayıt kurunu (0\'dan büyük)' : 'kayıtlı TL değerini (0 veya pozitif)') . ' girin.';
        }
        if (is_nan($s['kur']) || !($s['kur'] > 0) || $s['kur'] > 1e6) {
            return $no . '. satırın değerleme kurunu girin (0\'dan büyük, ör. 42,8623).';
        }
        return null;
    }

    /**
     * Yayındaki formülle hesap; formül yoksa/bozuksa ya da bir satır geçersizse null (yedek hesap aynı hatayı verir).
     * Doğrulama hatası DogrulamaHatasi (InvalidArgumentException) fırlar.
     */
    private static function formul(array $satirlar, bool $kayitKur): ?array
    {
        $liste = [];
        foreach ($satirlar as $key => $s) {
            if (self::satirHatasi($s, $s['satir'] ?? $key + 1, $kayitKur) !== null || !is_finite($s['kayit']) || !is_finite($s['kur'])) {
                return null;
            }
            $liste[] = ['tur' => $s['tur'], 'kaynak' => self::TURLER[$s['tur']][2] ? 1.0 : 0.0, 'tutar' => $s['tutar'], 'kayit' => $s['kayit'], 'kur' => $s['kur']];
        }
        $c = Arac::calistir('dovizdegerleme', ['satirlar' => $liste, 'kayit_kur' => $kayitKur ? 1.0 : 0.0]);
        if ($c === null) {
            return null;
        }
        $ok = ($c['rows'] ?? null) instanceof Plan && count($c['rows']->satirlar) === count($liste) && ($c['kayitlar'] ?? null) instanceof Plan;
        foreach (['gelir', 'gider', 'net', 'varlikEski', 'varlikYeni', 'kaynakEski', 'kaynakYeni'] as $k) {
            $ok = $ok && is_float($c[$k] ?? null);
        }
        $rows = [];
        $kayitlar = [];
        if ($ok) {
            $i = 0;
            foreach ($satirlar as $key => $s) {
                $r = $c['rows']->satirlar[$i];
                $ok = $ok && is_float($r['eski'] ?? null) && is_float($r['yeni'] ?? null) && is_float($r['fark'] ?? null)
                    && in_array($r['sonuc'] ?? null, ['gelir', 'gider', 'yok'], true);
                [$ad, $hesap] = self::TURLER[$s['tur']];
                $rows[] = ['no' => $s['satir'] ?? $key + 1, 'tur' => $s['tur'], 'ad' => $ad, 'hesap' => $hesap, 'doviz' => $s['doviz'], 'tutar' => $s['tutar'],
                    'eski' => $r['eski'] ?? null, 'kur' => $s['kur'], 'yeni' => $r['yeni'] ?? null, 'fark' => $r['fark'] ?? null, 'sonuc' => $r['sonuc'] ?? null];
                $i++;
            }
            foreach ($c['kayitlar']->satirlar as $k) {
                if (($k['sira'] ?? null) === 0.0) {
                    continue; // kayıt doğmayan satırlar
                }
                $hesap = self::TURLER[$k['tur'] ?? ''][1] ?? null;
                $ok = $ok && $hesap !== null && is_float($k['tutar'] ?? null) && in_array($k['sonuc'] ?? null, ['gelir', 'gider'], true);
                $kayitlar[] = ($k['sonuc'] ?? null) === 'gelir' ? [$hesap, self::GELIR, $k['tutar'] ?? null] : [self::GIDER, $hesap, $k['tutar'] ?? null];
            }
        }
        if (!$ok) {
            Logger::error('Formül beklenen çıktıyı vermedi; koddaki hesap kullanılıyor.', ['arac' => 'dovizdegerleme']);
            return null;
        }
        return ['rows' => $rows, 'gelir' => $c['gelir'], 'gider' => $c['gider'], 'net' => $c['net'], 'varlikEski' => $c['varlikEski'],
            'varlikYeni' => $c['varlikYeni'], 'kaynakEski' => $c['kaynakEski'], 'kaynakYeni' => $c['kaynakYeni'], 'kayitlar' => $kayitlar];
    }

    /**
     * Form girdilerini çözer ve hesaplar.
     * @param array<string, mixed> $q degerleme, kayit_turu, tur[], doviz[], tutar[], kayit[], kur[]
     * @return array{in: array, sonuc: ?array, hata: ?string}
     */
    public static function sorgu(array $q, string $varsayilanTarih): array
    {
        $s = static fn (string $k, string $d = ''): string => is_string($q[$k] ?? null) ? mb_substr(trim($q[$k]), 0, 40) : $d;
        $arr = static fn (string $k): array => is_array($q[$k] ?? null) ? array_values($q[$k]) : [];
        $cols = ['tur', 'doviz', 'tutar', 'kayit', 'kur'];
        $a = [];
        foreach ($cols as $c) {
            $a[$c] = $arr($c);
        }
        $in = [
            'degerleme' => ($q['degerleme'] ?? null) === null ? $varsayilanTarih : $s('degerleme'),
            'kayit_turu' => $s('kayit_turu') === 'kur' ? 'kur' : 'tl',
            'satirlar' => [],
        ];
        $n = min(self::AZAMI + 1, max(array_map('count', $a)));
        for ($i = 0; $i < $n; $i++) {
            $row = [];
            foreach ($cols as $c) {
                $row[$c] = is_string($a[$c][$i] ?? null) ? mb_substr(trim($a[$c][$i]), 0, 40) : '';
            }
            $in['satirlar'][] = $row;
        }
        $bos = ['in' => $in, 'sonuc' => null, 'hata' => null];
        $dolu = array_filter($in['satirlar'], static fn (array $x): bool => $x['tutar'] !== '' || $x['kayit'] !== '' || $x['kur'] !== '');
        if ($dolu === []) {
            return ($q['tutar'] ?? null) !== null ? ['hata' => 'En az bir dövizli hesabın tutarını, kayıtlı değerini ve değerleme kurunu girin.'] + $bos : $bos;
        }
        try {
            $liste = [];
            foreach ($dolu as $i => $x) {
                $no = $i + 1;
                $nums = [];
                foreach (['tutar', 'kayit', 'kur'] as $c) {
                    $nums[$c] = Num::parse($x[$c]);
                    if ($nums[$c] !== null && is_nan($nums[$c])) {
                        throw new \InvalidArgumentException($no . '. satırın tutarlarını yalnızca rakam ve ondalık için virgülle girin (ör. 42,8623).');
                    }
                }
                $liste[] = ['tur' => $x['tur'], 'doviz' => $x['doviz'], 'tutar' => $nums['tutar'] ?? NAN, 'kayit' => $nums['kayit'] ?? NAN,
                    'kur' => $nums['kur'] ?? NAN, 'satir' => $no];
            }
            return ['in' => $in, 'sonuc' => self::hesapla($liste, $in['kayit_turu'] === 'kur'), 'hata' => null];
        } catch (\InvalidArgumentException $e) {
            return ['hata' => $e->getMessage()] + $bos;
        }
    }

    /**
     * Kip "TCMB kurunu tarihe göre doldur": değerleme günü GEÇERLİ olan TCMB kurlarıyla (önceki iş günü ilan edilen; 590 s. VUK GT'deki
     * 31.12.2025 kurları = TCMB 30.12.2025 dosyası) tutarı ya da kayıtlı değeri girilmiş satırların kur[] alanını doldurur.
     * Kasa (efektif) satırında efektif alış (yoksa döviz alış), diğerlerinde döviz alış kuru (590 s. VUK GT md. 4). "Diğer" döviz doldurulmaz.
     * Kurlar App\Tools\Dovizcevirici\TcmbKur ile sunucuda alınır; alınamazsa satırlara dokunulmaz ve hata döner (kur uydurulmaz).
     * @param array<string, mixed> $q form sorgusu (degerleme, tur[], doviz[], tutar[], kayit[], kur[])
     * @param null|\Closure(string): array $gunAl test için (tarih → TcmbKur::gun sonucu); null → TcmbKur::gun($tarih, 'gecerli')
     * @return array{q: array, not: ?string, hata: ?string}
     */
    public static function tcmbDoldur(array $q, string $varsayilanTarih, ?\Closure $gunAl = null): array
    {
        $tarih = is_string($q['degerleme'] ?? null) ? mb_substr(trim($q['degerleme']), 0, 40) : $varsayilanTarih;
        $arr = static fn (string $k): array => is_array($q[$k] ?? null) ? array_values($q[$k]) : [];
        $tur = $arr('tur');
        $doviz = $arr('doviz');
        $tutar = $arr('tutar');
        $kayit = $arr('kayit');
        $kur = $arr('kur');
        $n = min(self::AZAMI + 1, max(count($tur), count($doviz), count($tutar), count($kayit), count($kur)));
        $hedef = [];
        for ($i = 0; $i < $n; $i++) {
            $dolu = (is_string($tutar[$i] ?? null) && trim($tutar[$i]) !== '') || (is_string($kayit[$i] ?? null) && trim($kayit[$i]) !== '');
            if ($dolu) {
                $hedef[] = $i;
            }
        }
        if ($hedef === []) {
            return ['q' => $q, 'not' => null, 'hata' => 'Doldurulacak satır yok: önce döviz tutarını ya da kayıtlı değeri girin.'];
        }
        try {
            $gun = $gunAl !== null ? $gunAl($tarih) : \App\Tools\Dovizcevirici\TcmbKur::gun($tarih, 'gecerli');
        } catch (\InvalidArgumentException $e) {
            return ['q' => $q, 'not' => null, 'hata' => 'Değerleme günü: ' . $e->getMessage()];
        }
        if (($gun['tarih'] ?? null) === null) {
            return ['q' => $q, 'not' => null, 'hata' => (string) ($gun['mesaj'] ?? 'TCMB kurları alınamadı.')];
        }
        $dolan = 0;
        $atlanan = 0;
        // Yıl sonu (31 Aralık): Bakanlık tebliğinin ekindeki listede her döviz için TEK kur (TCMB döviz alış) ilan edilir ve md. 3 uyarınca
        // kasa dahil tüm kalemlere o uygulanır (590 s. VUK GT, RG 24.01.2026/33147). Efektif alış / döviz alış ayrımı (md. 4) yalnız
        // Bakanlıkça kur ilan edilmeyen değerleme günleri içindir.
        $yilSonu = self::yilSonuMu($tarih);
        for ($k = 0; $k < $n; $k++) {
            $kur[$k] = is_string($kur[$k] ?? null) ? $kur[$k] : '';
        }
        foreach ($hedef as $i) {
            $dv = is_string($doviz[$i] ?? null) ? $doviz[$i] : '';
            $satir = $gun['kurlar'][$dv] ?? null;
            if ($dv === 'Diğer' || $satir === null) {
                $atlanan++;
                continue;
            }
            $v = (!$yilSonu && ($tur[$i] ?? '') === 'kasa' ? ($satir['efektif_alis'] ?? null) : null) ?? $satir['doviz_alis'] ?? null;
            if (!is_float($v)) {
                $atlanan++;
                continue;
            }
            $kur[$i] = Num::format($v / $satir['birim'], 6);
            $dolan++;
        }
        $q['kur'] = $kur;
        $d = \App\Tools\Dovizcevirici\TcmbKur::dmy(...);
        $not = $d($tarih) . ' günü geçerli TCMB kurları (' . $d($gun['tarih']) . ' tarihinde ilan edilen) ile ' . $dolan . ' satırın değerleme kuru dolduruldu: '
            . ($yilSonu ? self::YIL_SONU_NOTU : 'kasa satırlarında efektif alış, diğerlerinde döviz alış kuru.') . ($atlanan > 0 ? ' ' . $atlanan . ' satırın kurunu elle girin ("Diğer" döviz ya da TCMB listesinde yok).' : '');
        if (($gun['durum'] ?? '') === 'eski' && isset($gun['notlar'][0])) {
            $not = $gun['notlar'][0] . ' ' . $not;
        }
        return ['q' => $q, 'not' => $not, 'hata' => null];
    }

    /** tcmbDoldur yıl sonu notu (JS ile aynı metin). */
    public const YIL_SONU_NOTU = 'yıl sonu değerlemesinde Bakanlık tebliğinin listesindeki tek kur (TCMB döviz alış) kasa dahil tüm satırlara yazıldı '
        . '(yıl sonu VUK Genel Tebliği; 2025 için 590 Sıra No.lu Tebliğ md. 3).';

    /** Değerleme günü 31 Aralık mı (geçerli YYYY-AA-GG)? */
    public static function yilSonuMu(string $iso): bool
    {
        return (bool) preg_match('/^\d{4}-12-31$/D', $iso);
    }

    /**
     * Formun varsayılan değerleme günü (YYYY-AA-GG): min(dönem yılının 31 Aralık'ı, bugün) — Türkiye saati. Dönem sonu işlemleri izleyen
     * yılın ilk aylarında yapıldığından Ocak–Mart'ta dönem yılı önceki yıldır (önceki yıl sonu); Nisan–Aralık'ta içinde bulunulan yıl,
     * yani 31 Aralık gelene kadar bugün. Gelecek tarih önerilmez (TCMB'de kuru yoktur; "TCMB kurlarını doldur" 400 dönerdi).
     */
    public static function varsayilanTarih(?\DateTimeImmutable $simdi = null): string
    {
        $bugun = ($simdi ?? new \DateTimeImmutable('now'))->setTimezone(new \DateTimeZone('Europe/Istanbul'));
        $yil = (int) $bugun->format('Y') - ((int) $bugun->format('n') <= 3 ? 1 : 0);
        return min($yil . '-12-31', $bugun->format('Y-m-d'));
    }

    public static function dmy(string $iso): string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $iso) ? substr($iso, 8, 2) . '.' . substr($iso, 5, 2) . '.' . substr($iso, 0, 4) : '';
    }
}
