<?php
declare(strict_types=1);

namespace App\Tools\Kiraartis;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Num;
use App\Core\Tax;

/**
 * Kira artış oranı (TBK md. 344): yenilenen kira yılında artış, sözleşmenin yenilendiği ayda açıklanmış en son
 * TÜFE 12 aylık ortalamalara göre değişim oranını geçemez (konut ve çatılı işyeri).
 *
 * Veri: tek JSON parametre `kira_artis_tablosu` (Site Ayarları → Yıllık Parametreler), Tax::get ile okunur:
 *   {"TÜFE veri ayı YYYY-AA": [oran, "bülten tarihi YYYY-AA-GG"], …}
 * Veri ayı + 1 = oranın uygulandığı kira ayı. Bozuk satırlar atlanır; tablo tamamen bozuksa kod varsayılanı (tablo.php) kullanılır.
 * views/index.php içindeki betik aynı hesabı yapar (normalize tablo sunucudan JSON olarak aktarılır).
 */
final class Calculator
{
    public const KEY = 'kira_artis_tablosu';
    public const AYLAR = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];

    public static function defaultJson(): string
    {
        return require __DIR__ . '/tablo.php';
    }

    /**
     * Normalize tablo, kira ayına göre artan.
     * @return list<array{kira:string, veri:string, oran:float, bulten:?string}>
     */
    public static function table(?string $json = null): array
    {
        $rows = self::parse($json ?? Tax::get(self::KEY, self::defaultJson()));
        return $rows ?: self::parse(self::defaultJson());
    }

    /** @return list<array{kira:string, veri:string, oran:float, bulten:?string}> */
    public static function parse(string $json): array
    {
        $data = json_decode($json, true);
        if (!is_array($data)) {
            return [];
        }
        $out = [];
        foreach ($data as $ym => $v) {
            if (!is_string($ym) || !self::validYm($ym)) {
                continue;
            }
            $rate = is_array($v) ? ($v[0] ?? null) : $v;
            $rate = is_string($rate) ? str_replace(',', '.', trim($rate)) : $rate;
            if (!is_numeric($rate) || (float) $rate < 0 || (float) $rate > 1000) {
                continue;
            }
            $b = is_array($v) && isset($v[1]) && is_string($v[1]) && self::validDate($v[1]) ? $v[1] : null;
            $out[$ym] = ['kira' => self::addMonths($ym, 1), 'veri' => $ym, 'oran' => (float) $rate, 'bulten' => $b];
        }
        ksort($out);
        return array_values($out);
    }

    public static function validYm(string $ym): bool
    {
        return (bool) preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $ym) && (int) substr($ym, 0, 4) >= 2000 && (int) substr($ym, 0, 4) <= 2100;
    }

    public static function validDate(string $s): bool
    {
        return (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $s) && checkdate((int) substr($s, 5, 2), (int) substr($s, 8, 2), (int) substr($s, 0, 4));
    }

    public static function addMonths(string $ym, int $n): string
    {
        $i = (int) substr($ym, 0, 4) * 12 + (int) substr($ym, 5, 2) - 1 + $n;
        return sprintf('%04d-%02d', intdiv($i, 12), $i % 12 + 1);
    }

    /** "2026-11" → "Kasım 2026" */
    public static function label(string $ym): string
    {
        return self::AYLAR[(int) substr($ym, 5, 2) - 1] . ' ' . substr($ym, 0, 4);
    }

    /** "2026-11-03" → "03.11.2026" */
    public static function fd(string $iso): string
    {
        return substr($iso, 8, 2) . '.' . substr($iso, 5, 2) . '.' . substr($iso, 0, 4);
    }

    /**
     * Kira ayına uygulanacak oranın beklenen açıklanma tarihi: o ayın 3'ü, hafta sonuysa izleyen pazartesi.
     * (Resmî tatiller dikkate alınmaz; kesin tarih TÜİK Ulusal Veri Yayımlama Takvimi'ndedir.)
     */
    public static function expectedBulletin(string $kiraYm): string
    {
        $d = new \DateTimeImmutable($kiraYm . '-03');
        $w = (int) $d->format('N');
        return $d->modify('+' . ($w >= 6 ? 8 - $w : 0) . ' days')->format('Y-m-d');
    }

    /** @param list<array{kira:string, veri:string, oran:float, bulten:?string}> $table */
    public static function lookup(array $table, string $kiraYm): ?array
    {
        foreach ($table as $r) {
            if ($r['kira'] === $kiraYm) {
                return $r;
            }
        }
        return null;
    }

    /**
     * Tam yıl farkı (a ≤ b, Y-m-d). a'nın b yılındaki yıldönümü, gün o ayın son gününe kırpılarak bulunur
     * (29 Şubat başlangıcının yıldönümü artık olmayan yılda 28 Şubat'tır).
     */
    public static function fullYears(string $a, string $b): int
    {
        $by = (int) substr($b, 0, 4);
        $y = $by - (int) substr($a, 0, 4);
        $m = (int) substr($a, 5, 2);
        $last = (int) (new \DateTimeImmutable(sprintf('%04d-%02d-01', $by, $m)))->format('t');
        $anniv = sprintf('%02d-%02d', $m, min((int) substr($a, 8, 2), $last));
        return substr($b, 5) < $anniv ? $y - 1 : $y;
    }

    /**
     * Seçilen kira ayının oran durumu.
     * @return array{durum:string, satir:?array, veri:string, tarih:string, gecti:bool}
     *   durum: 'var' (oran tabloda), 'bekleniyor' (henüz açıklanmadı / tabloya eklenmedi), 'once' (tablonun ilk ayından önce)
     */
    public static function status(array $table, string $kiraYm, string $today): array
    {
        $row = self::lookup($table, $kiraYm);
        $tarih = $row['bulten'] ?? self::expectedBulletin($kiraYm);
        $durum = $row ? 'var' : ($table && $kiraYm < $table[0]['kira'] ? 'once' : 'bekleniyor');
        return ['durum' => $durum, 'satir' => $row, 'veri' => self::addMonths($kiraYm, -1), 'tarih' => $tarih, 'gecti' => !$row && $today > $tarih];
    }

    /**
     * Yeni kira hesabı.
     * @param float      $kira  mevcut aylık kira (TL)
     * @param float      $yasal yasal sınır oranı (%)
     * @param float|null $karar taraflarca kararlaştırılan artış oranı (%), yoksa null
     * @param string|null $baslangic sözleşme başlangıç tarihi (Y-m-d), yoksa null
     */
    public static function calc(float $kira, string $kiraYm, float $yasal, ?float $karar = null, ?string $baslangic = null): array
    {
        // Yayındaki formül (Yönetim → Hesaplama formülleri); yoksa ya da hata verirse aşağıdaki koddaki hesap (yedek).
        $f = self::formul($kira, $kiraYm, $yasal, $karar, $baslangic);
        if ($f !== null) {
            return $f;
        }
        if (!($kira > 0) || $kira > 1e11) {
            throw new \InvalidArgumentException('Mevcut kira bedelini girin (0\'dan büyük olmalı).');
        }
        if ($karar !== null && (!is_finite($karar) || $karar < 0 || $karar > 1000)) {
            throw new \InvalidArgumentException('Kararlaştırılan artış oranı 0 ile 1000 arasında olmalıdır.');
        }
        $yil = null;
        $ayFarki = false;
        if ($baslangic !== null) {
            $day = (int) substr($baslangic, 8, 2);
            $last = (int) (new \DateTimeImmutable($kiraYm . '-01'))->format('t');
            $yen = $kiraYm . '-' . sprintf('%02d', min($day, $last));
            if ($baslangic >= $yen || self::fullYears($baslangic, $yen) < 1) {
                throw new \InvalidArgumentException('Sözleşme başlangıç tarihi, seçilen yenileme ayından en az bir yıl önce olmalıdır (kira artışı kira yılı dolunca yapılır).');
            }
            $yil = self::fullYears($baslangic, $yen);
            $ayFarki = substr($baslangic, 5, 2) !== substr($kiraYm, 5, 2);
        }
        $asim = $karar !== null && $karar > $yasal;
        $oran = $karar !== null && !$asim ? $karar : $yasal;
        $artis = Num::round2($kira * $oran / 100);
        $yeni = Num::round2($kira + $artis);
        $yasalYeni = Num::round2($kira + Num::round2($kira * $yasal / 100));
        $kararYeni = $karar !== null ? Num::round2($kira + Num::round2($kira * $karar / 100)) : null;
        return [
            'kira' => $kira,
            'yasal' => $yasal,
            'karar' => $karar,
            'oran' => $oran,
            'asim' => $asim,
            'artis' => $artis,
            'yeni' => $yeni,
            'yasalYeni' => $yasalYeni,
            'kararYeni' => $kararYeni,
            'yillikFark' => Num::round2($artis * 12),
            'yeniYillik' => Num::round2($yeni * 12),
            'yil' => $yil,
            'besYil' => $yil !== null && $yil >= 5,
            'ayFarki' => $ayFarki,
        ];
    }

    /**
     * Yayındaki formülle hesap (app/tools/kiraartis/formul.json); formül yoksa, bozuksa ya da beklenen türde çıktı vermezse null.
     * Dönüş calc() ile aynı biçimdedir. Biçimi bozuk ay/tarih formüle verilmez (koddaki hesap aynı hatayı verir).
     */
    private static function formul(float $kira, string $kiraYm, float $yasal, ?float $karar, ?string $baslangic): ?array
    {
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D', $kiraYm) || ($baslangic !== null && !self::validDate($baslangic))) {
            return null;
        }
        $c = Arac::calistir('kiraartis', [
            'kira' => $kira, 'yil' => (float) substr($kiraYm, 0, 4), 'ay' => (float) substr($kiraYm, 5, 2), 'yasal' => $yasal,
            'karar_var' => $karar === null ? 0.0 : 1.0, 'karar' => $karar ?? 0.0,
            'baslangic_var' => $baslangic === null ? 0.0 : 1.0, 'baslangic' => $baslangic ?? '2000-01-01',
        ]);
        if ($c === null) {
            return null;
        }
        foreach (['oran', 'artis', 'yeni', 'yasalYeni', 'yillikFark', 'yeniYillik'] as $k) {
            if (!is_float($c[$k] ?? null)) {
                return null;
            }
        }
        foreach (['asim', 'besYil', 'ayFarki'] as $k) {
            if (!is_bool($c[$k] ?? null)) {
                return null;
            }
        }
        foreach (['kararYeni', 'yil'] as $k) {
            if (!array_key_exists($k, $c) || ($c[$k] !== null && !is_float($c[$k]))) {
                return null;
            }
        }
        return [
            'kira' => $kira,
            'yasal' => $yasal,
            'karar' => $karar,
            'oran' => $c['oran'],
            'asim' => $c['asim'],
            'artis' => $c['artis'],
            'yeni' => $c['yeni'],
            'yasalYeni' => $c['yasalYeni'],
            'kararYeni' => $c['kararYeni'],
            'yillikFark' => $c['yillikFark'],
            'yeniYillik' => $c['yeniYillik'],
            'yil' => $c['yil'] === null ? null : (int) $c['yil'],
            'besYil' => $c['besYil'],
            'ayFarki' => $c['ayFarki'],
        ];
    }

    /**
     * Form girdileri → [in, sonuc, durum, hata, table]. Sunucu (JS kapalı) yolu; betik aynı kuralları uygular.
     * @param array<string, string> $q
     */
    public static function form(array $q, string $today): array
    {
        $table = self::table();
        $last = $table[count($table) - 1]['kira'];
        $years = range((int) substr($table[0]['kira'], 0, 4), max((int) substr($last, 0, 4), (int) substr($today, 0, 4)) + 1);
        $in = [
            'kira' => trim($q['kira'] ?? ''),
            'ay' => trim($q['ay'] ?? substr($last, 5, 2)),
            'yil' => trim($q['yil'] ?? substr($last, 0, 4)),
            'tur' => ($q['tur'] ?? '') === 'isyeri' ? 'isyeri' : 'konut',
            'oran' => trim($q['oran'] ?? ''),
            'baslangic' => trim($q['baslangic'] ?? ''),
            'years' => $years,
        ];
        $hata = null;
        $hataAlani = null; // formül doğrulamasının "alan" anahtarı (varsa görünüm hatalı alanı bundan işaretler)
        $sonuc = null;
        $durum = null;
        $ym = null;
        if (preg_match('/^\d{1,2}$/', $in['ay']) && (int) $in['ay'] >= 1 && (int) $in['ay'] <= 12 && in_array((int) $in['yil'], $years, true)) {
            $ym = sprintf('%04d-%02d', (int) $in['yil'], (int) $in['ay']);
            $durum = self::status($table, $ym, $today);
        }
        $in['ym'] = $ym;
        if ($in['kira'] === '') {
            return compact('in', 'sonuc', 'durum', 'hata', 'table', 'hataAlani');
        }
        try {
            $kira = Num::parse($in['kira']);
            $karar = Num::parse($in['oran']);
            if (($kira !== null && is_nan($kira)) || ($karar !== null && is_nan($karar))) {
                throw new \InvalidArgumentException('Tutar ve oranı yalnızca rakam ve ondalık için virgülle girin (ör. 20.000,00).');
            }
            if ($ym === null) {
                throw new \InvalidArgumentException('Yenileme ayını ve yılını listeden seçin.');
            }
            if ($in['baslangic'] !== '' && !self::validDate($in['baslangic'])) {
                throw new \InvalidArgumentException('Sözleşme başlangıç tarihi geçerli bir tarih olmalıdır.');
            }
            if ($durum['durum'] === 'once') {
                throw new \InvalidArgumentException('Yenileme ayı tablodaki ilk aydan (' . self::label($table[0]['kira']) . ') önce olamaz.');
            }
            $yasal = $durum['satir']['oran'] ?? null;
            // Oran henüz yoksa hesap yapılmaz; girdiler yine doğrulanır (aynı hata metinleri).
            $s = self::calc((float) $kira, $ym, $yasal ?? 0.0, $karar, $in['baslangic'] !== '' ? $in['baslangic'] : null);
            $sonuc = $yasal === null ? null : $s;
        } catch (\InvalidArgumentException $e) {
            $hata = $e->getMessage();
            $hataAlani = $e instanceof DogrulamaHatasi && $e->alan !== null ? explode(',', $e->alan) : null;
        }
        return compact('in', 'sonuc', 'durum', 'hata', 'table', 'hataAlani');
    }

    /**
     * Oran sayfası tablosu ({{tablo:kira-artis}}, App\Core\RateWidgets): son $n ay, en yeni üstte; sıradaki ay "Açıklanacak".
     * Yalnız sabit metin + e()'li değerler.
     */
    public static function widget(int $n = 24): string
    {
        $table = self::table();
        $next = self::addMonths($table[count($table) - 1]['kira'], 1);
        $h = '<table class="tbl tbl-oran"><caption>Kira artış oranı: TÜFE 12 aylık ortalamaya göre değişim (TBK md. 344)</caption>'
            . '<thead><tr><th scope="col">Kira yenileme ayı</th><th scope="col">TÜFE veri ayı</th><th scope="col">Azami artış oranı</th><th scope="col">Bülten tarihi</th></tr></thead><tbody>';
        $h .= '<tr><th scope="row">' . e(self::label($next)) . '</th><td>' . e(self::label(self::addMonths($next, -1))) . '</td>'
            . '<td><span class="badge badge-warn">Açıklanacak</span></td><td>' . e(self::fd(self::expectedBulletin($next))) . ' (beklenen)</td></tr>';
        foreach (array_slice(array_reverse($table), 0, $n) as $r) {
            $h .= '<tr><th scope="row">' . e(self::label($r['kira'])) . '</th><td>' . e(self::label($r['veri'])) . '</td><td>%' . e(Num::tl($r['oran'])) . '</td><td>'
                . e($r['bulten'] ? self::fd($r['bulten']) : '—') . '</td></tr>';
        }
        $h .= '</tbody></table>';
        return $h . '<p class="meta-line">Oran, sözleşmenin yenilendiği ayda açıklanmış en son veridir. Beklenen tarih ayın 3\'ü (hafta sonuysa izleyen iş günü) varsayımıyla gösterilir; kesin tarih TÜİK Ulusal Veri Yayımlama Takvimi\'ndedir. Kaynak: TÜİK Tüketici Fiyat Endeksi bültenleri.</p>';
    }
}
