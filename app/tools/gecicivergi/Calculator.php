<?php
declare(strict_types=1);

namespace App\Tools\Gecicivergi;

use App\Core\Formul\Arac;
use App\Core\Formul\Plan;
use App\Core\Logger;
use App\Core\Num;
use App\Core\Takvim;
use App\Core\Tax;
use App\Tools\Kurumlarvergisi\Calculator as Kv;

/**
 * Geçici vergi (GVK mük. md. 120, KVK md. 32/2): üçer aylık kümülatif dönemler (3/6/9/12 ay; 4. dönem 7566 s.K. ile
 * 01.01.2025'ten başlayan dönemlerden itibaren).
 *
 * Gerçek kişi: oran GVK md. 103 tarifesinin (ücret dışı) ilk dilim oranıdır; tarifeden türetilir, sabit yazılmaz.
 * Kurum: oranlar, kurum türleri (genel | finans | yid), indirimli oranlar ve asgari kurumlar vergisi (KVK 32/C-4: geçici
 * vergi dönemlerinde de uygulanır) kurumlar vergisi aracının sınıfından (App\Tools\Kurumlarvergisi\Calculator::params ve
 * ::hesapla) alınır; o sınıf değiştirilmez. Her dönem kümülatif tutarlarla yeniden hesaplanır.
 *
 * Ödenecek(i) = max(0, hesaplanan(i) − önceki dönemlerde ödenen toplam − kümülatif stopaj(i)). Önceki dönemlerde ödenen,
 * tablodaki önceki satırların "ödenecek" tutarlarının toplamıdır (beyan edilip ödendiği varsayılır).
 * Aynı hesap views/index.php betiğinde birebir tekrarlanır.
 */
final class Calculator
{
    public const ILK_YIL = 2025;
    /** Kurumlar vergisi aracıyla aynı (mevzuatı kontrol edilmiş son yıl; 2027+ üretim kazancı 12,5 puan, %30 oranlı kurumda Kv::HATA_URETIM). */
    public const SON_YIL = Kv::SON_YIL;
    /** Dönem sonu ayı ve ödeme ayı (izleyen 2. ay; 4. dönem izleyen yılın Şubat'ı). */
    public const DONEMLER = [1 => 'Ocak–Mart', 2 => 'Ocak–Haziran', 3 => 'Ocak–Eylül', 4 => 'Ocak–Aralık'];
    /**
     * Ödeme son günü: izleyen 2. ayın 17'si (VUK md. 18 ile kaydırılır). Kanunda (GVK mük. md. 120) beyan ayın 14'ü, ödeme
     * 17'sidir; GİB uygulamasında beyan da 17'sine kadar verilir.
     */
    public const ODEME_GUNU = 17;

    /** Tutar alanları (form adı öneki => hesap anahtarı); her dönem için `<önek>_<dönem>`. */
    public const ALANLAR = ['ticari' => 'ticari', 'kkeg' => 'kkeg', 'istisna' => 'istisna', 'zarar' => 'zarar', 'stopaj' => 'stopaj',
        'ihracat' => 'ihracat', 'uretim' => 'uretim', 'asgaridus' => 'asgariDus'];
    /** Yalnız kurumlarda kullanılan alanlar. */
    public const KURUM_ALANLARI = ['ihracat', 'uretim', 'asgaridus'];

    /** @return int[] */
    public static function yillar(): array
    {
        return range(self::ILK_YIL, self::SON_YIL);
    }

    /**
     * Varsayılan yıl ve dönem: bugün itibarıyla sona ermiş son geçici vergi dönemi (Ocak–Mart'ta önceki yılın 4. dönemi);
     * aralık dışındaysa en yakın uç.
     * @return array{0: int, 1: int}
     */
    public static function varsayilan(?\DateTimeImmutable $bugun = null): array
    {
        $bugun ??= new \DateTimeImmutable('today');
        $y = (int) $bugun->format('Y');
        $m = (int) $bugun->format('n');
        [$y, $c] = $m <= 3 ? [$y - 1, 4] : [$y, intdiv($m - 1, 3)];
        if ($y < self::ILK_YIL) {
            return [self::ILK_YIL, 1];
        }
        if ($y > self::SON_YIL) {
            return [self::SON_YIL, 4];
        }
        return [$y, $c];
    }

    /**
     * Yıl ve dönem seçimini doğrular (tool.php). Boş değer varsayılana döner; tabloda olmayan değer (ör. yil=2030, ceyrek=9)
     * sessizce varsayılana dönmez, Türkçe hata ve işaretlenecek alan döner (görünüm varsayılanla basılır, hesap yapılmaz).
     * @return array{yil:int, ceyrek:int, hata:?string, hataAlan:string[]}
     */
    public static function secim(string $yil, string $ceyrek, ?\DateTimeImmutable $bugun = null): array
    {
        [$vYil, $vCeyrek] = self::varsayilan($bugun);
        $yillar = self::yillar();
        $hata = [];
        $alan = [];
        $y = $vYil;
        if ($yil !== '') {
            if (preg_match('/^\d{4}$/', $yil) && in_array((int) $yil, $yillar, true)) {
                $y = (int) $yil;
            } else {
                $hata[] = 'Seçilen yıl (' . mb_substr($yil, 0, 12) . ') için geçici vergi hesaplanamıyor; ' . min($yillar) . '–' . max($yillar) . ' arasında bir yıl seçin.';
                $alan[] = 'yil';
            }
        }
        $c = $yil === '' ? $vCeyrek : 4;
        if ($ceyrek !== '') {
            if (preg_match('/^[1-4]$/', $ceyrek)) {
                $c = (int) $ceyrek;
            } else {
                $hata[] = 'Geçici vergi dönemi 1 ile 4 arasında olmalıdır (seçilen: ' . mb_substr($ceyrek, 0, 12) . ').';
                $alan[] = 'ceyrek';
            }
        }
        return ['yil' => $y, 'ceyrek' => $c, 'hata' => $hata ? implode(' ', $hata) : null, 'hataAlan' => $alan];
    }

    /**
     * Seçilen döneme kadar herhangi bir tutar alanı dolu mu (gerçek kişide kurum alanları sayılmaz)? Doluysa form() çalışır;
     * ticari kâr boşsa form() "ticari kârı girin" hatası verir (görünüm betiğiyle aynı kural).
     * @param array<string, string> $in
     */
    public static function dolu(array $in, int $ceyrek, bool $kurum): bool
    {
        for ($c = 1; $c <= $ceyrek; $c++) {
            foreach (array_keys(self::ALANLAR) as $a) {
                if (!$kurum && in_array($a, self::KURUM_ALANLARI, true)) {
                    continue;
                }
                if (trim((string) ($in[$a . '_' . $c] ?? '')) !== '') {
                    return true;
                }
            }
        }
        return false;
    }

    /** Dönemin ödeme son günü (VUK md. 18 kaydırması uygulanmış). */
    public static function sonGun(int $yil, int $ceyrek): \DateTimeImmutable
    {
        [$y, $ay] = $ceyrek === 4 ? [$yil + 1, 2] : [$yil, $ceyrek * 3 + 2];
        return Takvim::sonGun($y, $ay, self::ODEME_GUNU)['son'];
    }

    /**
     * Yılın parametreleri (31 Aralık itibarıyla yürürlükteki dönemli değerler) ve son ödeme günleri.
     * @return array{yil:int, gercek:float, kv:array, sonGunler:array<int,string>, kaymaNotlari:array<int,string>}
     */
    public static function params(int $yil): array
    {
        $at = new \DateTimeImmutable($yil . '-12-31');
        $raw = Tax::getAt('gv_tarife_diger', $at, Tax::DEFAULTS['gv_tarife_diger']);
        $t = json_decode($raw, true);
        if (!is_array($t) || !isset($t[0][1])) {
            $t = json_decode(Tax::DEFAULTS['gv_tarife_diger'], true);
        }
        $sonGunler = [];
        $notlar = [];
        foreach (array_keys(self::DONEMLER) as $c) {
            [$y, $ay] = $c === 4 ? [$yil + 1, 2] : [$yil, $c * 3 + 2];
            ['asil' => $asil, 'son' => $son] = Takvim::sonGun($y, $ay, self::ODEME_GUNU);
            $sonGunler[$c] = $son->format('d.m.Y');
            $notlar[$c] = Takvim::kaymaNotu($asil, $son);
        }
        return [
            'yil' => $yil,
            'gercek' => (float) $t[0][1],
            'kv' => Kv::params($yil),
            'sonGunler' => $sonGunler,
            'kaymaNotlari' => $notlar,
        ];
    }

    /**
     * @param array{mukellef:string, kurum:string, ceyrek:int, halkaArz:bool, muaf:bool, zararAsgari:bool,
     *              donemler: array<int, array{ticari:float, kkeg:float, istisna:float, zarar:float, stopaj:float,
     *              ihracat:float, uretim:float, asgariDus:float}>} $g
     *        donemler: 1..ceyrek, kümülatif tutarlar; ticari işaretli (zarar negatif); mukellef: gercek | kurum
     * @return array{satirlar: array<int, array<string, mixed>>, son: array<string, mixed>, oran: float, notlar: string[]}
     */
    public static function hesapla(array $g, array $p): array
    {
        $kurum = $g['mukellef'] === 'kurum';
        $kurumTuru = in_array($g['kurum'], ['finans', 'yid'], true) ? $g['kurum'] : 'genel';
        $oran = $kurum ? ($kurumTuru === 'genel' ? $p['kv']['genel'] : $p['kv']['finans']) : $p['gercek'];
        $satirlar = [];
        $odenen = 0.0;
        $oncekiStopaj = 0.0;
        $stopajAzaldi = false;
        $asgariDonemler = [];
        // Yayındaki formül (Yönetim → Hesaplama formülleri; app/tools/gecicivergi/formul.json): oran ve dönem satırları; yoksa koddaki hesap.
        $fs = self::formul($g, $p, $kurumTuru);
        if ($fs !== null) {
            $oran = $fs['oran'];
        }
        for ($c = 1; $c <= $g['ceyrek']; $c++) {
            $d = $g['donemler'][$c];
            if ($fs !== null) {
                $x = $fs['satirlar'][$c - 1];
                $r = [
                    'zararli' => $x['zararli'] === 1.0, 'kazanc' => $x['kazanc'], 'indirim' => $x['indirim'], 'zararKul' => $x['zarar_kul'],
                    'matrah' => $x['matrah'], 'vergi' => $x['vergi'], 'vazgecilen' => $x['vazgecilen'], 'normal' => $x['normal'],
                    'asgariMatrah' => $x['asgari_matrah'], 'asgari' => $x['asgari'], 'asgariFark' => $x['asgari_fark'], 'hesaplanan' => $x['hesaplanan'],
                    'donem' => $c, 'onceki' => $x['onceki'], 'stopaj' => $x['stopaj'], 'odenecek' => $x['odenecek'], 'fazla' => $x['fazla'],
                    'sonGun' => $p['sonGunler'][$c],
                ];
                if ($d['stopaj'] < $oncekiStopaj) {
                    $stopajAzaldi = true;
                }
                $oncekiStopaj = $d['stopaj'];
                if ($r['asgariFark'] > 0) {
                    $asgariDonemler[] = $c;
                }
                $satirlar[$c] = $r;
                continue;
            }
            if ($kurum) {
                $k = Kv::hesapla([
                    'ticari' => $d['ticari'], 'kkeg' => $d['kkeg'], 'zararIstisna' => $d['istisna'], 'gecmisZarar' => $d['zarar'],
                    'digerIndirim' => 0.0, 'kurum' => $kurumTuru, 'ihracat' => $d['ihracat'], 'uretim' => $d['uretim'],
                    'halkaArz' => $g['halkaArz'], 'muaf' => $g['muaf'], 'asgariDus' => $d['asgariDus'],
                    'zararAsgari' => $g['zararAsgari'], 'gecici' => 0.0, 'stopaj' => 0.0,
                ], $p['kv']);
                $r = [
                    'zararli' => $k['kurumKazanci'] - $d['istisna'] < 0,
                    'kazanc' => $k['kurumKazanci'],
                    'indirim' => $k['zararIstisna'] + $k['gecmisZarar'],
                    'zararKul' => $k['gecmisZarar'],
                    'matrah' => $k['matrah'],
                    'vergi' => $k['genelVergi'],
                    'vazgecilen' => $k['vazgecilen'],
                    'normal' => $k['hesaplanan'],
                    'asgariMatrah' => $k['asgariMatrah'],
                    'asgari' => $k['asgariNet'],
                    'asgariFark' => $k['asgariFark'],
                    'hesaplanan' => $k['tahakkuk'],
                ];
            } else {
                $kazanc = $d['ticari'] + $d['kkeg'];
                $b = $kazanc - $d['istisna'];
                $zararKul = $b > 0 ? min($b, $d['zarar']) : 0.0;
                $matrah = $b > 0 ? $b - $zararKul : 0.0;
                $vergi = $matrah * $oran / 100;
                $r = [
                    'zararli' => $b < 0,
                    'kazanc' => $kazanc,
                    'indirim' => $d['istisna'] + $zararKul,
                    'zararKul' => $zararKul,
                    'matrah' => $matrah,
                    'vergi' => $vergi,
                    'vazgecilen' => 0.0,
                    'normal' => $vergi,
                    'asgariMatrah' => 0.0,
                    'asgari' => 0.0,
                    'asgariFark' => 0.0,
                    'hesaplanan' => $vergi,
                ];
            }
            $fark = $r['hesaplanan'] - $odenen - $d['stopaj'];
            $r += [
                'donem' => $c,
                'onceki' => $odenen,
                'stopaj' => $d['stopaj'],
                'odenecek' => max(0.0, $fark),
                'fazla' => max(0.0, -$fark),
                'sonGun' => $p['sonGunler'][$c],
            ];
            if ($d['stopaj'] < $oncekiStopaj) {
                $stopajAzaldi = true;
            }
            $oncekiStopaj = $d['stopaj'];
            if ($r['asgariFark'] > 0) {
                $asgariDonemler[] = $c;
            }
            $odenen += $r['odenecek'];
            $satirlar[$c] = $r;
        }
        $son = $satirlar[$g['ceyrek']];

        $tl = static fn (float $n): string => Num::tl($n) . ' TL';
        $notlar = [];
        if ($son['zararli']) {
            $notlar[] = 'Kümülatif dönem sonucu zarar olduğu için geçici vergi matrahı oluşmadı. Geçici vergi döneminde oluşan zarar sonraki geçici vergi dönemine devretmez; aynı yılın sonraki dönemlerinde kümülatif kazanç içinde kendiliğinden dikkate alınır.';
        }
        if ($asgariDonemler) {
            $notlar[] = implode(', ', array_map(static fn (int $c): string => $c . '.', $asgariDonemler))
                . ' dönemde hesaplanan geçici vergi asgari kurumlar vergisinin altında kaldığı için asgari vergi uygulandı (KVK md. 32/C-4).';
        }
        if ($kurum && !$g['muaf'] && $g['zararAsgari'] && $son['zararKul'] > 0) {
            $notlar[] = 'Mahsup edilen geçmiş yıl zararı asgari vergi matrahından da düşüldü (Danıştay 3. Daire 25.11.2025, E.2024/5700 K.2025/4831 iptal kararı). GİB 2025 kurumlar vergisi beyanname programı da geçmiş yıl zararını asgari matrahtan düşmektedir (01.04.2026 ek duyurusu); geçici vergi beyannamesindeki uygulamayı da kontrol edin.';
        } elseif ($kurum && !$g['muaf'] && $son['zararKul'] > 0) {
            $notlar[] = 'Geçmiş yıl zararı asgari vergi matrahından düşülmedi (23 Seri No. KVGT görüşü; Danıştay bu kısmı 25.11.2025 tarihli kararla iptal etti).';
        }
        if ($kurum && !empty($p['kv']['uretim7582']) && ($g['donemler'][$g['ceyrek']]['uretim'] ?? 0.0) > 0) {
            $notlar[] = 'Üretim kazancı payına kurumlar vergisi oranı ' . Num::format($p['kv']['uretim']) . ' puan indirimli uygulandı (KVK md. 32/8, 7582 sayılı Kanun; 26 Seri No.lu tebliğ; 2027 ve sonrası dönemler, geçici vergi dahil). Pay her dönemin kümülatif tutarlarıyla matrah × (üretim kazancı ÷ ticari bilanço kârı) olarak bulunur; ihraç edilen ürünlerin kazancına ayrıca ihracat indirimi uygulanmaz.';
        }
        if ($kurum && $g['halkaArz'] && $kurumTuru === 'finans') {
            $notlar[] = 'Finansal kurumlar halka arz indiriminden yararlanamadığı için 2 puan indirim uygulanmadı.';
        }
        if ($son['fazla'] > 0) {
            $notlar[] = 'Önceki dönemlerde ödenen geçici vergi ve kümülatif stopaj bu dönemin hesaplanan vergisini ' . $tl($son['fazla'])
                . ' aşıyor; geçici vergi beyannamesinde fark iade edilmez, yıllık beyannamede mahsup edilir.';
        }
        if ($stopajAzaldi) {
            $notlar[] = 'Stopaj tutarı bir dönemde öncekinden küçük girildi; stopaj satırına dönem başından itibaren kesilen toplam (kümülatif) tutarı yazın.';
        }

        return ['satirlar' => $satirlar, 'son' => $son, 'oran' => $oran, 'notlar' => $notlar];
    }

    /** Plan satırında okunan sütunlar (formul.json → satirlar). */
    private const SATIR_SUTUNLARI = ['zararli', 'kazanc', 'indirim', 'zarar_kul', 'matrah', 'vergi', 'vazgecilen', 'normal', 'asgari_matrah', 'asgari',
        'asgari_fark', 'hesaplanan', 'onceki', 'stopaj', 'odenecek', 'fazla'];

    /** Formül girdileri (app/tools/gecicivergi/formul.json): seçimler, dönem satırları (liste) ve oranlar (kaynak: parametre). */
    public static function formulGirdisi(array $g, array $p, string $kurumTuru): array
    {
        $f = static fn (mixed $x): float => (float) $x;
        $donemler = [];
        for ($c = 1; $c <= $g['ceyrek']; $c++) {
            $d = $g['donemler'][$c];
            $donemler[] = ['ticari' => $f($d['ticari']), 'kkeg' => $f($d['kkeg']), 'istisna' => $f($d['istisna']), 'zarar' => $f($d['zarar']),
                'stopaj' => $f($d['stopaj']), 'ihracat' => $f($d['ihracat']), 'uretim' => $f($d['uretim']), 'asgari_dus' => $f($d['asgariDus'])];
        }
        return [
            'mukellef' => $g['mukellef'] === 'kurum' ? 'kurum' : 'gercek', 'kurum_turu' => $kurumTuru, 'halka_arz' => $g['halkaArz'] ? 1.0 : 0.0,
            'muaf' => $g['muaf'] ? 1.0 : 0.0, 'zarar_asgari' => $g['zararAsgari'] ? 1.0 : 0.0, 'donemler' => $donemler,
            'gercek_oran' => $f($p['gercek']), 'genel_oran' => $f($p['kv']['genel']), 'finans_oran' => $f($p['kv']['finans']), 'asgari_oran' => $f($p['kv']['asgari']),
            'ihracat_puan' => $f($p['kv']['ihracat']), 'uretim_puan' => $f($p['kv']['uretim']), 'halka_arz_puan' => $f($p['kv']['halkaArz']),
        ];
    }

    /**
     * Yayındaki formülle oran ve dönem satırları; formül yoksa/bozuksa ya da çıktı beklenen biçimde değilse null (koddaki hesap).
     * @return array{oran: float, satirlar: array<int, array<string, mixed>>}|null
     */
    private static function formul(array $g, array $p, string $kurumTuru): ?array
    {
        $girdi = self::formulGirdisi($g, $p, $kurumTuru);
        foreach ($girdi['donemler'] as $d) {
            foreach ($d as $x) {
                if (!is_finite($x) || abs($x) > 1e15) {
                    return null; // sınır dışı tutar (yalnız doğrudan çağrıda; form 1e13 ile sınırlar): sessizce koddaki hesap
                }
            }
        }
        $c = Arac::calistir('gecicivergi', $girdi);
        if ($c === null) {
            return null;
        }
        $plan = $c['satirlar'] ?? null;
        $tamam = is_float($c['oran'] ?? null) && $plan instanceof Plan && count($plan->satirlar) === (int) $g['ceyrek'];
        foreach ($tamam ? $plan->satirlar : [] as $x) {
            foreach (self::SATIR_SUTUNLARI as $k) {
                $tamam = $tamam && is_float($x[$k] ?? null);
            }
        }
        if (!$tamam) {
            Logger::error('Formül beklenen dönem satırlarını vermedi; koddaki hesap kullanılıyor.', ['arac' => 'gecicivergi']);
            return null;
        }
        return ['oran' => $c['oran'], 'satirlar' => $plan->satirlar];
    }

    /**
     * Form girdilerini doğrular ve hesaplar (tool.php; görünüm betiğiyle aynı sıra ve metinler).
     * @param array<string, string> $in  mukellef, kurum, ceyrek, halka_arz, asgari_muaf, zarar_asgari ve `<alan>_<dönem>` tutarları
     * @return array{sonuc: ?array, hata: ?string, hataAlan: string[]}
     */
    public static function form(array $in, array $p): array
    {
        $ceyrek = max(1, min(4, (int) ($in['ceyrek'] ?? 4)));
        $kurum = ($in['mukellef'] ?? '') !== 'gercek';   // varsayılan: kurum (tool.php ile aynı)
        $n = [];
        for ($c = 1; $c <= $ceyrek; $c++) {
            foreach (array_keys(self::ALANLAR) as $a) {
                if (!$kurum && in_array($a, self::KURUM_ALANLARI, true)) {
                    continue;
                }
                $n[$a . '_' . $c] = Num::parse($in[$a . '_' . $c] ?? '');
            }
        }
        $hata = static fn (string $m, array $alan): array => ['sonuc' => null, 'hata' => $m, 'hataAlan' => array_values($alan)];
        $bad = array_keys(array_filter($n, static fn (?float $x): bool => $x !== null && is_nan($x)));
        if ($bad) {
            return $hata('Tutarları yalnızca rakam ve ondalık için virgülle girin (ör. 1.250.000,00).', $bad);
        }
        $neg = array_keys(array_filter($n, static fn (?float $x, string $k): bool => $x !== null && $x < 0 && !str_starts_with($k, 'ticari_'), ARRAY_FILTER_USE_BOTH));
        if ($neg) {
            return $hata('Ticari kâr dışındaki tutarlar negatif olamaz; zararı ticari kâr satırına eksi işaretiyle yazın.', $neg);
        }
        $big = array_keys(array_filter($n, static fn (?float $x): bool => $x !== null && abs($x) > 1e13));
        if ($big) {
            return $hata('Tutar en fazla 10.000.000.000.000 TL olabilir.', $big);
        }
        $eksik = array_values(array_filter(array_map(static fn (int $c): string => 'ticari_' . $c, range(1, $ceyrek)), static fn (string $k): bool => $n[$k] === null));
        if ($eksik) {
            return $hata('Seçilen döneme kadar her dönem için kümülatif ticari kârı ya da zararı girin (zarar için eksi işaretiyle, ör. -250.000).', $eksik);
        }
        $kurumTuru = in_array($in['kurum'] ?? '', ['finans', 'yid'], true) ? $in['kurum'] : 'genel';
        $uretim = $kurum
            ? array_values(array_filter(array_map(static fn (int $c): string => 'uretim_' . $c, range(1, $ceyrek)),
                static fn (string $k): bool => Kv::uretimHatasi($p['kv'], $kurumTuru, $n[$k] ?? null) !== null))
            : [];
        if ($uretim) {
            return $hata($p['kv']['uretimHata'], $uretim);   // Kv::HATA_URETIM (2027+ %30 oranlı kurumda üretim kazancı)
        }
        $donemler = [];
        for ($c = 1; $c <= $ceyrek; $c++) {
            foreach (self::ALANLAR as $a => $k) {
                $donemler[$c][$k] = $n[$a . '_' . $c] ?? 0.0;
            }
        }
        try {
            $sonuc = self::hesapla([
                'mukellef' => $kurum ? 'kurum' : 'gercek',
                'kurum' => $kurumTuru,
                'ceyrek' => $ceyrek,
                'halkaArz' => ($in['halka_arz'] ?? '') === '1',
                'muaf' => ($in['asgari_muaf'] ?? '') === '1',
                'zararAsgari' => ($in['zarar_asgari'] ?? '1') !== '0',   // varsayılan: düşülür (alan yoksa da)
                'donemler' => $donemler,
            ], $p);
        } catch (\App\Core\Formul\DogrulamaHatasi $e) {   // yayındaki formülün doğrulaması (alan: formülün "alan" anahtarı)
            return $hata($e->getMessage(), $e->alan !== null ? explode(',', $e->alan) : []);
        }
        return ['sonuc' => $sonuc, 'hata' => null, 'hataAlan' => []];
    }
}
