<?php
declare(strict_types=1);

namespace App\Tools\Gecikmezammi;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Formul\Plan;
use App\Core\Logger;
use App\Core\Takvim;

/**
 * 6183 sayılı Kanun md. 51 kapsamında gecikme zammı hesabı (VUK md. 112 gecikme faizi aynı oranla hesaplanır).
 *
 * - Gecikme zammı vade tarihinin ertesi gününden ödeme tarihine kadar (ödeme günü dahil) işler.
 * - Süre, oran değişiklik tarihlerinde dönemlere bölünür. Her dönemde:
 *       tam ay sayısı × aylık oran + kalan gün × günlük oran
 *   Günlük oran = aylık oran / 30; oran kesir olarak (ör. 0,037 / 30 = 0,0012333…) virgülden sonra 6 haneye YUKARI yuvarlanır
 *   (0,001234 = %0,1234; %3,2 → 0,032 / 30 = 0,0010666… → 0,001067 = %0,1067; %4,5 → 0,0015; %2,5 → 0,000834). Kaynak: TÜRMOB pratik bilgiler "Gecikme zammı" notu.
 *   Ay sayımı dönemin başlangıç gününden takvim ayı ilerletilerek yapılır; ay sonunu aşan gün o ayın son gününe çekilir
 *   (31.01 → 28/29.02).
 * - Her dönemin zammı 2 haneye yuvarlanır, toplam bu yuvarlanmış tutarların toplamıdır (döküm tablosu toplamla tutarlı olsun diye).
 * Aynı formül görünüm betiğinde birebir tekrarlanır (app/tools/gecikmezammi/views/index.php).
 * Alacak türü ön ayarı (kip, 02.12.2026; docs/arastirma/yeni-araclar/kip-gecikmezammi-belediye.md): oran ve tarihçe AYNI (belediye
 * alacaklarında 2464 s.K. md. 98 ile 6183 uygulanır); türe göre aylık orana katsayı: vergi / belediye / vergi ziyaı cezası / ecrimisil 1,
 * mahkemelerce verilen ceza nitelikli alacaklar oranın yarısı (md. 51/3; parametre gecikmezammi_mahkeme_ceza_katsayi), diğer para cezaları 0
 * (gecikme zammı uygulanmaz; döküm yok, zam 0). Köylerde tahsildarca toplanan alacaklar (md. 53) süreye bağlı değil, tek seferlik
 * %10 (parametre gecikmezammi_koy_orani). Günlük oran, katsayı uygulanmış aylık orandan aynı kuralla (6 haneye yukarı) bulunur.
 * Vade kaydırması (isteğe bağlı, formda "kaydir"; varsayılan kapalı — mevcut sonuçlar değişmez): son ödeme günü hafta sonuna ya da tam gün
 * resmî tatile denk gelirse süre izleyen ilk iş gününün mesai bitiminde biter (213 VUK md. 18/4; 6183 md. 8: 6183'teki sürelerin
 * hesaplanmasında VUK uygulanır; belediye alacaklarında 2464 md. 98). Zam kaydırılmış vadenin ertesi gününden işler. Tatil takvimi sitenin
 * ortak App\Core\Takvim'i (beyanname takvimi: kaydir, kaymaNotu; arife yarım günleri süreyi uzatmaz); dinî bayram tarihleri tanımlı
 * olmayan yıllarda yalnız hafta sonu ve sabit tatiller dikkate alınır (notta belirtilir).
 * Formül sistemi (dalga 3b): yayındaki formül (app/tools/gecikmezammi/formul.json — oran tarihçesi liste girdisi, dönem seçimi formülde)
 * varsa doğrulamalar, dönemler ve toplamlar onunla; yoksa / bozuksa / sınır dışıysa aşağıdaki kod (yedek) çalışır.
 */
final class Calculator
{
    /**
     * Oran tarihçesi: [başlangıç tarihi, aylık %]. Kaynak: Hazine ve Maliye Bakanlığı / Ulaştırma ve Altyapı Bakanlığı
     * "Tecil faizi ve gecikme zammı oranları" tablosu (uab.gov.tr, 13.11.2025 sürümü), Cumhurbaşkanı kararları
     * (62 sayılı: 05.09.2018 %2; 1266 sayılı: 01.07.2019 %2,5; 1592 sayılı: 02.10.2019 %2; 1947 sayılı: 30.12.2019 %1,6; 10556 sayılı: 13.11.2025 %3,7;
     * 12028 sayılı: RG 27.11.2026, sayı 33443 — yürürlük tarihi kararda ayrıca belirtilmediğinden yayım günü 27.11.2026, %3,2).
     * Kaynak ve kontrol tarihi 01.12.2026.
     */
    /** Alacak türleri (kip). Kapsam dışı olanlar (belediye kira, SGK primi, su ücreti) listede yoktur; içerikte yönlendirilir. */
    public const ALACAK_TURLERI = [
        'vergi' => 'Vergi dairesi alacağı (vergi, harç)',
        'belediye' => 'Belediye alacağı (emlak vergisi, ÇTV, ilan-reklam, harç)',
        'vergi_ziyai' => 'Vergi ziyaı cezası',
        'mahkeme_ceza' => 'Mahkemelerce verilen ceza nitelikli alacak (yarım oran)',
        'diger_ceza' => 'Diğer para cezaları (usulsüzlük, idari para cezası)',
        'ecrimisil' => 'Ecrimisil (6183 sayılı Kanuna göre takip)',
        'koy' => 'Köylerde tahsildarca toplanan alacak (md. 53, tek sefer)',
    ];
    public const VARSAYILAN_MAHKEME_KATSAYI = 0.5;
    public const VARSAYILAN_KOY_ORANI = 10.0;

    public const DEFAULT_TARIHCE = '[["2009-11-19",1.95],["2010-10-19",1.4],["2018-09-05",2],["2019-07-01",2.5],["2019-10-02",2],["2019-12-30",1.6],["2022-07-21",2.5],["2023-11-14",3.5],["2024-05-21",4.5],["2025-11-13",3.7],["2026-11-27",3.2]]';

    /**
     * JSON oran tarihçesini çözer; bozuksa varsayılanı kullanır. Sıralı döner.
     * @return array<int, array{0:string,1:float}>
     */
    public static function rates(?string $json = null): array
    {
        $parse = static function (string $j): array {
            $t = json_decode($j, true);
            $out = [];
            if (!is_array($t)) {
                return [];
            }
            foreach ($t as $r) {
                if (!is_array($r) || count($r) < 2 || !is_string($r[0]) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $r[0]) || !is_numeric($r[1])) {
                    return [];
                }
                $out[] = [$r[0], (float) $r[1]];
            }
            usort($out, static fn ($a, $b) => strcmp($a[0], $b[0]));
            return $out;
        };
        $r = $json !== null ? $parse($json) : [];
        return $r !== [] ? $r : $parse(self::DEFAULT_TARIHCE);
    }

    /**
     * Tarihçenin son satırının oranı ortak "gecikme_zammi_aylik" parametresiyle aynı mı? (İki yer birlikte güncellenmeli.)
     * @param array<int, array{0:string,1:float}> $rates
     */
    public static function uyumlu(array $rates, float $ortakOran): bool
    {
        return $rates !== [] && abs($rates[count($rates) - 1][1] - $ortakOran) < 1e-9;
    }

    /**
     * JS kapalıyken gelen sorgu parametrelerini okur ve hesaplar. Eksik ödeme tarihi bugünü alır; gönderilmiş ama boş/geçersiz
     * tarih sessizce bugüne dönmez, JS ile aynı Türkçe hatayı verir.
     *
     * @param array<string, mixed> $q ham sorgu değerleri (eksik olan null)
     * @param array<int, array{0:string,1:float}> $rates
     * @param array<string, array{0: float, 1: float}>|null $ayarlar turAyarlari() (parametrelerden); null → varsayılanlar
     * @return array{in: array{tutar:string, vade:string, odeme:string, tur:string}, sonuc: ?array, hata: ?string}
     */
    public static function sorgu(array $q, \DateTimeImmutable $today, array $rates, ?array $ayarlar = null): array
    {
        $str = static fn (mixed $v): ?string => is_string($v) ? trim($v) : null;
        $in = [
            'tutar' => $str($q['tutar'] ?? null) ?? '',
            'vade' => $str($q['vade'] ?? null) ?? '',
            'odeme' => $str($q['odeme'] ?? null) ?? $today->format('Y-m-d'),
            'tur' => isset(self::ALACAK_TURLERI[$str($q['tur'] ?? null) ?? '']) ? (string) $str($q['tur']) : 'vergi',
            'kaydir' => $str($q['kaydir'] ?? null) === '1' ? '1' : '',
        ];
        $kayma = null;
        [$katsayi, $tekSefer] = ($ayarlar ?? self::turAyarlari())[$in['tur']];
        $sonuc = null;
        $hata = null;
        if ($in['tutar'] !== '') {
            try {
                $tutar = \App\Core\Num::parse($in['tutar']);
                if (!\App\Core\Num::valid($tutar, 0.01)) {
                    throw new \InvalidArgumentException('Tutarı yalnızca rakam ve ondalık için virgülle girin (ör. 10.000,00).');
                }
                $vade = self::tarih($in['vade'], $today->getTimezone());
                $odeme = self::tarih($in['odeme'], $today->getTimezone());
                if (!$vade || !$odeme) {
                    throw new \InvalidArgumentException('Vade ve ödeme tarihini seçin.');
                }
                if ($in['kaydir'] === '1') {
                    [$vade, $kayma] = self::vadeKaydir($vade);
                }
                $sonuc = self::hesapla($tutar, $vade, $odeme, $rates, $katsayi, $tekSefer);
            } catch (\InvalidArgumentException $e) {
                $hata = $e->getMessage();
            }
        }
        return ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'kayma' => $kayma];
    }

    /** Vade kaydırmasının uygulandığı yıllar (JS ile aynı; dışında tarih olduğu gibi kalır). */
    public const KAYDIRMA_YIL_ALT = 2000;
    public const KAYDIRMA_YIL_UST = 2100;

    /**
     * Son ödeme günü hafta sonu / tam gün resmî tatilse izleyen ilk iş günü (VUK md. 18/4, 6183 md. 8) ve açıklama notu
     * (kayma yoksa ve yarım gün de değilse null).
     * @return array{0: \DateTimeImmutable, 1: ?string}
     */
    public static function vadeKaydir(\DateTimeImmutable $vade): array
    {
        $yil = (int) $vade->format('Y');
        if ($yil < self::KAYDIRMA_YIL_ALT || $yil > self::KAYDIRMA_YIL_UST) {
            return [$vade, null];
        }
        $son = Takvim::kaydir($vade);
        $not = Takvim::kaymaNotu($vade, $son);
        $kaydi = $son->format('Y-m-d') !== $vade->format('Y-m-d');
        if ($kaydi) {
            $not = str_replace(['ilk iş gününe uzar', '(VUK md. 18).'], ['ilk iş gününe (' . Takvim::tarihKisa($son) . ') uzar', '(VUK md. 18; 6183 md. 8).'], $not)
                . ' Gecikme zammı ' . Takvim::tarihKisa($son->modify('+1 day')) . ' tarihinden itibaren işler.';
        }
        $bayramsiz = array_values(array_filter(array_unique([$yil, (int) $son->format('Y')]), static fn (int $y): bool => !Takvim::bayramTanimli($y)));
        if ($bayramsiz !== []) {
            $not = ltrim($not . ' ' . implode(', ', $bayramsiz) . ' yılı dinî bayram tarihleri sitede tanımlı olmadığından yalnız hafta sonu ve sabit tatiller dikkate alındı.');
        }
        return [$kaydi ? $son : $vade, $not === '' ? null : $not];
    }

    /**
     * Alacak türü → [aylık orana katsayı, tek seferlik oran %]. Bilinmeyen tür vergi dairesi alacağı sayılır.
     * @return array<string, array{0: float, 1: float}>
     */
    public static function turAyarlari(float $mahkemeKatsayi = self::VARSAYILAN_MAHKEME_KATSAYI, float $koyOrani = self::VARSAYILAN_KOY_ORANI): array
    {
        $m = is_finite($mahkemeKatsayi) && $mahkemeKatsayi >= 0 && $mahkemeKatsayi <= 1 ? $mahkemeKatsayi : self::VARSAYILAN_MAHKEME_KATSAYI;
        $k = is_finite($koyOrani) && $koyOrani > 0 && $koyOrani <= 100 ? $koyOrani : self::VARSAYILAN_KOY_ORANI;
        return ['vergi' => [1.0, 0.0], 'belediye' => [1.0, 0.0], 'vergi_ziyai' => [1.0, 0.0], 'mahkeme_ceza' => [$m, 0.0], 'diger_ceza' => [0.0, 0.0],
            'ecrimisil' => [1.0, 0.0], 'koy' => [1.0, $k]];
    }

    /** "YYYY-AA-GG" biçiminde geçerli bir takvim günü ise tarih, değilse null. */
    public static function tarih(string $s, \DateTimeZone $tz): ?\DateTimeImmutable
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $s) && checkdate((int) substr($s, 5, 2), (int) substr($s, 8, 2), (int) substr($s, 0, 4))
            ? new \DateTimeImmutable($s, $tz) : null;
    }

    /**
     * Ay kesri için günlük oran (yüzde olarak): aylık % / 30, kesir olarak 6 haneye yukarı yuvarlanmış hâli.
     * 3,7 → 0,1234 · 3,2 → 0,1067 · 4,5 → 0,15 · 2,5 → 0,0834. Kayan nokta gürültüsü için önce 6 haneye yuvarlanır, sonra yukarı.
     */
    public static function gunlukOran(float $aylik): float
    {
        return ceil(round($aylik * 10000 / 30, 6)) / 10000;
    }

    /**
     * $d gününde yürürlükteki aylık oran (tarihçede $d'de ya da önce başlayan son satır); tablo öncesiyse null.
     * Pişmanlık zammı aracı da kullanır (app/tools/pismanlik).
     * @param array<int, array{0:string,1:float}> $rates sıralı
     */
    public static function oranAt(array $rates, \DateTimeImmutable $d): ?float
    {
        $iso = $d->format('Y-m-d');
        $r = null;
        foreach ($rates as $row) {
            if ($row[0] <= $iso) {
                $r = $row[1];
            }
        }
        return $r;
    }

    /** $a tarihine $n takvim ayı ekler; gün, hedef ayın gün sayısına kırpılır. YALNIZ $n ≥ 0 ("+-N months" PHP'de +N olur; kodda negatif çağrı yok — dalga 3a denetimi m4). */
    public static function addMonths(\DateTimeImmutable $a, int $n): \DateTimeImmutable
    {
        $base = $a->modify('first day of this month')->modify("+{$n} months");
        return $base->setDate((int) $base->format('Y'), (int) $base->format('n'), min((int) $a->format('j'), (int) $base->format('t')));
    }

    /**
     * $a (hariç) ile $e (dahil) arasındaki süre: [tam ay, kalan gün].
     * @return array{0:int,1:int}
     */
    public static function span(\DateTimeImmutable $a, \DateTimeImmutable $e): array
    {
        $n = ((int) $e->format('Y') - (int) $a->format('Y')) * 12 + (int) $e->format('n') - (int) $a->format('n');
        while ($n > 0 && self::addMonths($a, $n) > $e) {
            $n--;
        }
        $n = max(0, $n);
        return [$n, (int) self::addMonths($a, $n)->diff($e)->days];
    }

    /**
     * @param array<int, array{0:string,1:float}> $rates
     * @return array{rows: array<int, array{baslangic:string, bitis:string, ay:int, gun:int, oran:float, uygulanan:float, zam:float}>,
     *               tutar: float, toplamGun: int, toplamOran: float, toplamZam: float, odenecek: float, katsayi: float, uygulanmaz: bool, tekSefer: bool}
     * @param float $katsayi aylık orana katsayı (alacak türü; 1 = tam oran, 0,5 = mahkeme cezaları, 0 = uygulanmaz)
     * @param float $tekSeferOrani > 0 ise süreye bağlı olmayan tek seferlik zam oranı (%; 6183 md. 53)
     * @throws \InvalidArgumentException
     */
    public static function hesapla(float $tutar, \DateTimeImmutable $vade, \DateTimeImmutable $odeme, array $rates, float $katsayi = 1.0, float $tekSeferOrani = 0.0): array
    {
        $f = self::formul($tutar, $vade, $odeme, $rates, $katsayi, $tekSeferOrani);
        if ($f !== null) {
            return $f;
        }
        if (!is_finite($tutar) || $tutar <= 0 || $tutar > 1e13) {
            throw new \InvalidArgumentException('Borç tutarını girin (0\'dan büyük olmalı).');
        }
        if ($odeme <= $vade) {
            throw new \InvalidArgumentException('Ödeme tarihi vade tarihinden sonra olmalıdır; vadesinde yapılan ödemeye gecikme zammı uygulanmaz.');
        }
        if ($rates === [] || $vade->format('Y-m-d') < (new \DateTimeImmutable($rates[0][0], $vade->getTimezone()))->modify('-1 day')->format('Y-m-d')) {
            $ilk = $rates === [] ? '' : (new \DateTimeImmutable($rates[0][0]))->format('d.m.Y');
            throw new \InvalidArgumentException("Oran tablosu {$ilk} tarihinden başlıyor; daha eski vadeler için hesap yapılamaz.");
        }
        $tz = $vade->getTimezone();
        $rows = [];
        $toplamZam = 0.0;
        $toplamOran = 0.0;
        $ilkGun = $vade->modify('+1 day');
        $count = count($rates);
        for ($k = 0; $k < $count; $k++) {
            $bas = new \DateTimeImmutable($rates[$k][0], $tz);
            $son = $k + 1 < $count ? (new \DateTimeImmutable($rates[$k + 1][0], $tz))->modify('-1 day') : $odeme;
            $first = $bas > $ilkGun ? $bas : $ilkGun;
            $last = $son < $odeme ? $son : $odeme;
            if ($first > $last) {
                continue;
            }
            [$ay, $gun] = self::span($first->modify('-1 day'), $last);
            $r = $rates[$k][1] * $katsayi;
            $uyg = $ay * $r + $gun * self::gunlukOran($r);
            $zam = round($tutar * $uyg / 100, 2);
            $toplamZam += $zam;
            $toplamOran += $uyg;
            $rows[] = [
                'baslangic' => $first->format('d.m.Y'),
                'bitis' => $last->format('d.m.Y'),
                'ay' => $ay,
                'gun' => $gun,
                'oran' => $r,
                'uygulanan' => round($uyg, 4),
                'zam' => $zam,
            ];
        }
        $tek = $tekSeferOrani > 0;
        $toplamZam = $tek ? round($tutar * $tekSeferOrani / 100, 2) : round($toplamZam, 2);
        return [
            'rows' => $tek || $katsayi == 0 ? [] : $rows,
            'tutar' => $tutar,
            'toplamGun' => (int) $vade->diff($odeme)->days,
            'toplamOran' => $tek ? $tekSeferOrani : round($toplamOran, 4),
            'toplamZam' => $toplamZam,
            'odenecek' => round($tutar + $toplamZam, 2),
            'katsayi' => $katsayi,
            'uygulanmaz' => !$tek && $katsayi == 0,
            'tekSefer' => $tek,
        ];
    }

    /** Yayındaki formül alacak türü katsayısını (kip, 02.12.2026) tanıyor mu? Eski sürüm yayındaysa kip istekleri koddaki hesaba gider. */
    public static function formulKipli(): bool
    {
        $d = Arac::derli('gecikmezammi');
        return $d !== null && in_array('katsayi', array_column($d['girdiler'], 'ad'), true);
    }

    /**
     * Yayındaki formülle hesap (yoksa / bozuksa / sınır dışıysa null → koddaki hesap). Oran tarihçesi liste girdisi olarak verilir;
     * hangi güne hangi oranın düştüğü (dönemlere bölme) formülde. Doğrulama hatası InvalidArgumentException olarak fırlar.
     * @param array<int, array{0:string,1:float}> $rates
     */
    private static function formul(float $tutar, \DateTimeImmutable $vade, \DateTimeImmutable $odeme, array $rates, float $katsayi, float $tekSeferOrani): ?array
    {
        if (($katsayi != 1 || $tekSeferOrani > 0) && !self::formulKipli()) {
            return null; // yayındaki sürüm alacak türü kipinden önceki tanım: katsayılı hesap koddaki hesapla (yanlış sonuç vermesin)
        }
        $oranlar = array_map(static fn (array $r): array => ['baslangic' => (string) $r[0], 'oran' => (float) $r[1]], $rates);
        try {
            $c = Arac::calistir('gecikmezammi', ['tutar' => $tutar, 'vade' => $vade->format('Y-m-d'), 'odeme' => $odeme->format('Y-m-d'), 'oranlar' => $oranlar,
                'katsayi' => $katsayi, 'tek_sefer_orani' => $tekSeferOrani]);
        } catch (DogrulamaHatasi $e) {
            throw new \InvalidArgumentException($e->getMessage());
        }
        if ($c === null) {
            return null;
        }
        $ok = ($c['donemler'] ?? null) instanceof Plan && is_bool($c['uygulanmaz'] ?? null) && is_bool($c['tekSefer'] ?? null);
        foreach (['toplamZam', 'toplamOran', 'odenecek', 'toplamGun'] as $k) {
            $ok = $ok && is_float($c[$k] ?? null);
        }
        $rows = [];
        $dmy = static fn (string $iso): string => substr($iso, 8, 2) . '.' . substr($iso, 5, 2) . '.' . substr($iso, 0, 4);
        foreach ($ok ? $c['donemler']->satirlar : [] as $r) {
            if (($r['uygulanir'] ?? null) === false) {
                continue;
            }
            if (($r['uygulanir'] ?? null) !== true || !is_string($r['baslangic'] ?? null) || !is_string($r['bitis'] ?? null)
                || count(array_filter([$r['ay'] ?? null, $r['gun'] ?? null, $r['oran'] ?? null, $r['uygulanan'] ?? null, $r['zam'] ?? null], 'is_float')) !== 5) {
                $ok = false;
                break;
            }
            $rows[] = ['baslangic' => $dmy($r['baslangic']), 'bitis' => $dmy($r['bitis']), 'ay' => (int) $r['ay'], 'gun' => (int) $r['gun'],
                'oran' => $r['oran'], 'uygulanan' => $r['uygulanan'], 'zam' => $r['zam']];
        }
        if (!$ok) {
            Logger::error('Formül beklenen çıktıyı vermedi; koddaki hesap kullanılıyor.', ['arac' => 'gecikmezammi']);
            return null;
        }
        return ['rows' => $c['tekSefer'] || $c['uygulanmaz'] ? [] : $rows, 'tutar' => $tutar, 'toplamGun' => (int) $c['toplamGun'], 'toplamOran' => $c['toplamOran'],
            'toplamZam' => $c['toplamZam'], 'odenecek' => $c['odenecek'], 'katsayi' => $katsayi, 'uygulanmaz' => $c['uygulanmaz'], 'tekSefer' => $c['tekSefer']];
    }
}
