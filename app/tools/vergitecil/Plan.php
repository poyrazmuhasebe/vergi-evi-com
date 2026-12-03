<?php
declare(strict_types=1);

namespace App\Tools\Vergitecil;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Num;
use App\Tools\Sgktecil\Calculator as SgkCalculator;

/**
 * Vergi borcu tecil faizi ve taksit planı (6183 sayılı Kanun md. 48).
 *
 * Hesap motoru SGK tecil aracıyla aynıdır (App\Tools\Sgktecil\Calculator, salt okunur kullanılır):
 *     faiz = ana taksit × yıllık oran × gün / 36.000
 * Gün sayısı (Tahsilat Genel Tebliği Seri: A Sıra No: 1, tecil faizi örnekleri): tecil talep tarihi ile ödeme günü süreye
 * dahildir. Talep borcun vade tarihinden önce ya da vade gününde yapılmışsa faiz vade tarihinden (vade tarihi hariç), yani
 * vade + 1 gününden itibaren işler; bu gün ile ödeme günü dahil sayılır. Başlangıç gününü saymama seçeneği kullanıcıya açıktır.
 * Teminat: tecil edilen borç teminatsız tecil sınırını aşarsa aşan kısmın yarısı (6183 md. 48/2; kanun metninde 7582 sayılı
 * Kanunla 1 milyon TL, 11414 sayılı Cumhurbaşkanı Kararıyla 13.06.2026'dan itibaren 10 milyon TL uygulanır). Sınır ve oran parametredir.
 * Oran: kullanıcı oran yazmazsa (varsayılan) faiz, sayılan her günün tarihinde yürürlükteki yıllık oranla bulunur
 * (oran zaman çizelgesi, ortak "vergi_tecil_faizi" parametresi + dönemli değerleri; Tax::timeline):
 *     faiz = ana taksit × Σ(oranₖ × günₖ) / 36.000
 * Tahsilat Genel Tebliği Seri: C Sıra No: 10 (RG 27.11.2026): oran 27.11.2026'dan itibaren %29; önceki başvurularda başvuru
 * tarihinden 26.11.2026'ya kadar eski oran (%39), sonrasında %29 (gün bölüşümü; Seri: A Sıra No: 1 A/11-a birinci tire).
 * Tecil kararı değişiklikten ÖNCE verilmiş ve şartlara uygun ödenmekte olan borçlarda ("karar" seçeneği) bölüşüm taksit
 * vadesine göredir (A/11-a ikinci tire): 27.11.2026'ya kadar vadesi gelen taksitlere başlangıçtan itibaren eski oran,
 * 27.11.2026 ve sonrasında vadesi gelen taksitlere başlangıçtan itibaren yeni oran (%29) uygulanır ("sonra ödenmesi gereken"
 * ifadesi 27.11 vadeli taksiti de kapsayacak biçimde yorumlandı: oran = taksit vadesinde yürürlükteki oran).
 *     faiz = ana taksit × (vade günündeki oran × gün) / 36.000
 * Oran yazılırsa tüm sürede o sabit oran kullanılır (seçenek etkisiz).
 * Aynı hesap ve doğrulama sırası araç betiğinde birebir tekrarlanır (assets/js/tools/vergitecil.js).
 * Formül sistemi (dalga 3b): yayındaki formül (app/tools/vergitecil/formul.json — oran çizelgesi liste girdisi; gün bölüşümü, A/11-a karar
 * seçeneği ve taksit vadesindeki oranın seçimi formülde) varsa onunla; yoksa / bozuksa / sınır dışıysa aşağıdaki kod (yedek) çalışır.
 */
final class Plan
{
    public const FMT = 'Tutar ve oranları yalnızca rakam ve ondalık için virgülle girin (ör. 125.000,50).';
    public const HATA_ILK = 'İlk taksit tarihi başvuru tarihinden önce olamaz.';
    public const HATA_VADE = 'Başvuru vadeden önce ya da vade gününde yapıldığında ilk taksit tarihi vade tarihinden sonra olmalıdır.';
    public const HATA_VADE_TARIH = 'Borcun vade tarihini geçerli bir tarih olarak girin ya da boş bırakın.';
    public const HATA_ORAN_TABLO = 'Tecil faizi oran tablosu okunamadı; oranı elle girin.';

    /**
     * Faizin işlemeye başladığı gün: başvuru vadeden önce/vade gününde ise vade + 1 gün, aksi halde başvuru tarihi.
     */
    public static function baslangic(\DateTimeImmutable $basvuru, ?\DateTimeImmutable $vade): \DateTimeImmutable
    {
        return $vade !== null && $basvuru <= $vade ? $vade->modify('+1 day') : $basvuru;
    }

    /**
     * Oran zaman çizelgesini doğrular ve sıralar: [[YYYY-AA-GG, yıllık %], …]; geçersizse boş dizi.
     * @param array<int, array{0:string,1:mixed}> $rows
     * @return array<int, array{0:string,1:float}>
     */
    public static function oranlar(array $rows): array
    {
        $out = [];
        foreach ($rows as $r) {
            $v = is_array($r) && count($r) >= 2 ? Num::parse($r[1]) : null;
            if (!is_array($r) || !is_string($r[0]) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $r[0]) || $v === null || is_nan($v) || $v < 0 || $v > 200) {
                return [];
            }
            $out[] = [$r[0], $v];
        }
        usort($out, static fn ($a, $b) => strcmp($a[0], $b[0]));
        return $out;
    }

    /**
     * Σ(oran × gün): $ilk ile $son (ikisi dahil) arasındaki her gün, o gün yürürlükteki oranla. $ilk > $son ise 0.
     * @param array<int, array{0:string,1:float}> $oranlar sıralı
     */
    public static function oranGun(array $oranlar, \DateTimeImmutable $ilk, \DateTimeImmutable $son): float
    {
        $t = 0.0;
        $n = count($oranlar);
        for ($k = 0; $k < $n; $k++) {
            $bas = $k === 0 ? $ilk : max($ilk, new \DateTimeImmutable($oranlar[$k][0], $ilk->getTimezone()));
            $bit = $k + 1 < $n ? min($son, (new \DateTimeImmutable($oranlar[$k + 1][0], $ilk->getTimezone()))->modify('-1 day')) : $son;
            if ($bas <= $bit) {
                $t += $oranlar[$k][1] * ((int) $bas->diff($bit)->days + 1);
            }
        }
        return $t;
    }

    /** Tarihte yürürlükteki oran (çizelgede tarihte ya da önce başlayan son satır; ilk satır her zaman geçerli sayılır). */
    public static function oranAt(array $oranlar, \DateTimeImmutable $d): float
    {
        $iso = $d->format('Y-m-d');
        $r = $oranlar[0][1];
        foreach ($oranlar as $row) {
            if ($row[0] <= $iso) {
                $r = $row[1];
            }
        }
        return $r;
    }

    /**
     * $kararOnce: tecil kararı oran değişikliğinden önce verilmiş, taksitler ödeniyor (A/11-a ikinci tire; yalnız çizelgede).
     * $oran: sabit yıllık % ya da oran zaman çizelgesi ([[YYYY-AA-GG, yıllık %], …]; gün gün yürürlükteki oran).
     * @param float|array<int, array{0:string,1:float}> $oran
     * @return array{rows: array<int, array{no:int, tarih:string, gun:int, anapara:float, faiz:float, toplam:float}>,
     *               anaBorc: float, anaTaksit: float, toplamFaiz: float, toplamOdeme: float, ortalama: float,
     *               teminat: float, teminatAsan: float}
     * @throws \InvalidArgumentException
     */
    public static function hesapla(
        float $borc,
        int $taksit,
        float|array $oran,
        \DateTimeImmutable $basvuru,
        \DateTimeImmutable $ilkTaksit,
        bool $ilkGunDahil = true,
        int $azamiTaksit = 72,
        float $teminatsizSinir = 10000000.0,
        float $teminatOrani = 50.0,
        ?\DateTimeImmutable $vade = null,
        bool $kararOnce = false,
    ): array {
        try {
            $c = Arac::calistir('vergitecil', ['borc' => $borc, 'taksit' => (float) $taksit, 'oran_turu' => is_array($oran) ? 'cizelge' : 'sabit',
                'oran' => is_array($oran) ? 0.0 : $oran, 'basvuru' => $basvuru->format('Y-m-d'), 'ilk' => $ilkTaksit->format('Y-m-d'),
                'vade' => $vade?->format('Y-m-d') ?? '', 'dahil' => $ilkGunDahil ? 1.0 : 0.0, 'karar' => $kararOnce ? 1.0 : 0.0,
                'azami_taksit' => (float) $azamiTaksit, 'teminatsiz_sinir' => $teminatsizSinir, 'teminat_orani' => $teminatOrani,
                'oranlar' => is_array($oran) ? array_map(static fn (array $r): array => ['baslangic' => (string) $r[0], 'oran' => (float) $r[1]], $oran) : []]);
        } catch (DogrulamaHatasi $e) {
            throw new \InvalidArgumentException(SgkCalculator::azamiMesaji($e, $azamiTaksit));
        }
        $f = $c === null ? null : SgkCalculator::formulSonucu('vergitecil', $c);
        if ($f !== null) {
            return $f;
        }
        if (!is_finite($borc) || (!is_array($oran) && !is_finite($oran))) {
            throw new \InvalidArgumentException(self::FMT);
        }
        if ($ilkTaksit < $basvuru) {
            throw new \InvalidArgumentException(self::HATA_ILK);
        }
        $bas = self::baslangic($basvuru, $vade);
        if ($ilkTaksit < $bas) {
            throw new \InvalidArgumentException(self::HATA_VADE);
        }
        if (!is_array($oran)) {
            return SgkCalculator::plan($borc, $taksit, $oran, $bas, $ilkTaksit, $teminatsizSinir, $teminatOrani, $ilkGunDahil, $azamiTaksit);
        }
        if ($oran === []) {
            throw new \InvalidArgumentException(self::HATA_ORAN_TABLO);
        }
        // Doğrulama ve taksit/teminat iskeleti SGK motorundan (oran 0 ile), faiz gün gün oranla yeniden hesaplanır.
        $plan = SgkCalculator::plan($borc, $taksit, 0.0, $bas, $ilkTaksit, $teminatsizSinir, $teminatOrani, $ilkGunDahil, $azamiTaksit);
        $ilkGun = $ilkGunDahil ? $bas : $bas->modify('+1 day');
        $gun = (int) $ilkTaksit->format('j');
        $toplamFaiz = 0.0;
        foreach ($plan['rows'] as $i => &$r) {
            $tarih = SgkCalculator::monthDate($ilkTaksit, $i, $gun);
            $og = $kararOnce ? self::oranAt($oran, $tarih) * $r['gun'] : self::oranGun($oran, $ilkGun, $tarih);
            $faiz = round($r['anapara'] * $og / 36000, 2);
            $toplamFaiz += $faiz;
            $r['faiz'] = $faiz;
            $r['toplam'] = round($r['anapara'] + $faiz, 2);
        }
        unset($r);
        $plan['toplamFaiz'] = round($toplamFaiz, 2);
        $plan['toplamOdeme'] = round($plan['anaBorc'] + $toplamFaiz, 2);
        $plan['ortalama'] = round(($plan['anaBorc'] + $toplamFaiz) / $taksit, 2);
        return $plan;
    }

    /**
     * JS kapalıyken gelen sorgu parametrelerini okur ve hesaplar. Eksik parametre varsayılanı alır; gönderilmiş ama geçersiz
     * değer sessizce varsayılana dönmez, JS ile aynı sırada aynı Türkçe hatayı verir.
     * "dahil": gönderilmemişse tebliğe uygun varsayılan (dahil); form onay kutusunun önüne dahil=0 gizli alanı koyar,
     * kutu işaretliyse sonraki dahil=1 değeri geçerli olur.
     *
     * @param array<string, mixed> $q ham sorgu değerleri (eksik olan null)
     * "oran": boş (varsayılan) = oran zaman çizelgesi $p['oranlar'] (gün gün yürürlükteki oran); yazılmışsa sabit oran.
     * @param array{oran: float, oranlar: array<int, array{0:string,1:float}>, azami: int, sinir: float, teminatOrani: float} $p
     * @return array{in: array{borc:string, taksit:string, oran:string, basvuru:string, ilk:string, vade:string, dahil:bool, karar:bool}, plan: ?array, hata: ?string}
     */
    public static function sorgu(array $q, \DateTimeImmutable $today, array $p): array
    {
        $str = static fn (mixed $v): ?string => is_string($v) ? trim($v) : null;
        $tz = $today->getTimezone();
        $in = [
            'borc' => $str($q['borc'] ?? null) ?? '',
            'taksit' => $str($q['taksit'] ?? null) ?? '12',
            'oran' => $str($q['oran'] ?? null) ?? '',
            'basvuru' => $str($q['basvuru'] ?? null) ?? $today->format('Y-m-d'),
            'ilk' => $str($q['ilk'] ?? null) ?? $today->modify('last day of next month')->format('Y-m-d'),
            'vade' => $str($q['vade'] ?? null) ?? '',
            'dahil' => ($str($q['dahil'] ?? null) ?? '1') !== '0',
            // Tecil kararı oran değişikliğinden önce verildi (onay kutusu; gönderilmemişse yeni başvuru)
            'karar' => ($str($q['karar'] ?? null) ?? '') === '1',
        ];
        $plan = null;
        $hata = null;
        if ($in['borc'] !== '') {
            try {
                $borc = Num::parse($in['borc']);
                $oran = $in['oran'] === '' ? null : Num::parse($in['oran']);
                if (is_nan((float) $borc) || ($oran !== null && is_nan($oran))) {
                    throw new \InvalidArgumentException(self::FMT);
                }
                if (!($borc > 0 && $borc <= 1e12)) {
                    throw new \InvalidArgumentException('Borç tutarını girin (0\'dan büyük olmalı).');
                }
                $taksit = preg_match('/^\d{1,4}$/', $in['taksit']) ? (int) $in['taksit'] : 0;
                if ($taksit < 1 || $taksit > $p['azami']) {
                    throw new \InvalidArgumentException("Taksit sayısı 1 ile {$p['azami']} arasında olmalıdır.");
                }
                if ($oran !== null && !($oran >= 0 && $oran <= 200)) {
                    throw new \InvalidArgumentException('Tecil faizi oranı 0 ile 200 arasında olmalıdır.');
                }
                $bas = self::tarih($in['basvuru'], $tz);
                $ilk = self::tarih($in['ilk'], $tz);
                if (!$bas || !$ilk) {
                    throw new \InvalidArgumentException('Tarihleri seçin.');
                }
                $vade = null;
                if ($in['vade'] !== '') {
                    $vade = self::tarih($in['vade'], $tz);
                    if (!$vade) {
                        throw new \InvalidArgumentException(self::HATA_VADE_TARIH);
                    }
                }
                $plan = self::hesapla($borc, $taksit, $oran ?? $p['oranlar'], $bas, $ilk, $in['dahil'], $p['azami'], $p['sinir'], $p['teminatOrani'], $vade, $in['karar']);
            } catch (\InvalidArgumentException $e) {
                $hata = $e->getMessage();
            }
        }
        return ['in' => $in, 'plan' => $plan, 'hata' => $hata];
    }

    /** "YYYY-AA-GG" biçiminde geçerli bir takvim günü ise tarih, değilse null. */
    public static function tarih(string $s, \DateTimeZone $tz): ?\DateTimeImmutable
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $s) && checkdate((int) substr($s, 5, 2), (int) substr($s, 8, 2), (int) substr($s, 0, 4))
            ? new \DateTimeImmutable($s, $tz) : null;
    }
}
