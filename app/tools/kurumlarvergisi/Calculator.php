<?php
declare(strict_types=1);

namespace App\Tools\Kurumlarvergisi;

use App\Core\Formul\Arac;
use App\Core\Num;
use App\Core\Tax;

/**
 * Kurumlar vergisi (5520 s. KVK): ticari bilanço kârından matrah akışı, genel/%30 oran (md. 32/1: finansal kurumlar,
 * tasarruf finansman şirketleri ve 7524 s.K. sonrası YİD/KÖİ sözleşme tarafı şirketler), indirimli oranlar (ihracat 5 puan
 * md. 32/7, üretim 1 puan md. 32/8, halka arz 2 puan md. 32/6), yurt içi asgari kurumlar vergisi (md. 32/C),
 * geçici vergi ve stopaj mahsubu.
 * Aynı hesap views/index.php betiğinde birebir tekrarlanır.
 *
 * Asgari KV = (ticari bilanço kârı + KKEG − asgari matrahtan düşülebilen istisnalar − mahsup edilen geçmiş yıl zararı) × %10
 * − indirimli oran nedeniyle alınmayan vergi. Geçmiş yıl zararı varsayılan olarak düşülür: Danıştay 3. Daire 25.11.2025,
 * E.2024/5700 K.2025/4831 kararıyla 23 Seri No. KVGT'nin zararın düşülmemesine ilişkin kısımları (32.5.4 ve 32.5.6) iptal
 * edildi; düşülen tutar normal hesapta mahsup edilen zararla sınırlıdır. zararAsgari=false eski tebliğ görüşünü uygular.
 * Halka arz indirimi (md. 32/6) yalnız finansal kurumlara uygulanmaz; tasarruf finansman şirketleri ve YİD/KÖİ şirketleri
 * parantez içi hariç listesinde yoktur (kurum=yid: %30 oranlı, halka arz indirimi uygulanabilen kurumlar).
 * Eski teşvik belgelerinde yatırıma katkı tutarından kaynaklanan ve asgari vergiden düşülen vergi (md. 32/C-3) hesaplanmaz.
 * Tahakkuk eden vergi = max(hesaplanan, asgari).
 * 2027 ve sonrası üretim kazancı %12,5 (7582 s.K.) hesaplanmaz; yalnız 2025 ve 2026 hesap dönemleri seçilebilir.
 */
final class Calculator
{
    public const ILK_YIL = 2025;
    public const SON_YIL = 2026;

    /** @return int[] seçilebilir hesap dönemleri */
    public static function yillar(): array
    {
        return range(self::ILK_YIL, self::SON_YIL);
    }

    /** Varsayılan dönem: Ocak–Nisan (beyan dönemi) bir önceki yıl, diğer aylarda içinde bulunulan yıl; aralık dışındaysa en yakın uç. */
    public static function varsayilanYil(?\DateTimeImmutable $bugun = null): int
    {
        $bugun ??= new \DateTimeImmutable('today');
        $y = (int) $bugun->format('Y') - ((int) $bugun->format('n') <= 4 ? 1 : 0);
        return max(self::ILK_YIL, min(self::SON_YIL, $y));
    }

    /**
     * Hesap döneminin oranları (31 Aralık itibarıyla yürürlükteki parametreler) ve beyan/ödeme son günü.
     * @return array{yil:int, genel:float, finans:float, asgari:float, ihracat:float, uretim:float, halkaArz:float, sonGun:string}
     */
    public static function params(int $yil): array
    {
        $at = new \DateTimeImmutable($yil . '-12-31');
        $num = static fn (string $k, string $def): float => (float) str_replace(',', '.', Tax::getAt($k, $at, $def));
        $d = new \DateTimeImmutable(($yil + 1) . '-04-30');
        $w = (int) $d->format('N');
        if ($w >= 6) {
            $d = $d->modify('+' . (8 - $w) . ' days');
        }
        return [
            'yil' => $yil,
            'genel' => $num('kurumlarvergisi_genel_oran', '25'),
            'finans' => $num('kurumlarvergisi_finans_oran', '30'),
            'asgari' => $num('kurumlarvergisi_asgari_oran', '10'),
            'ihracat' => $num('kurumlarvergisi_ihracat_puan', '5'),
            'uretim' => $num('kurumlarvergisi_uretim_puan', '1'),
            'halkaArz' => $num('kurumlarvergisi_halka_arz_puan', '2'),
            'sonGun' => $d->format('d.m.Y'),
        ];
    }

    /**
     * @param array{ticari:float, kkeg:float, zararIstisna:float, gecmisZarar:float, digerIndirim:float, kurum:string,
     *              ihracat:float, uretim:float, halkaArz:bool, muaf:bool, asgariDus:float, zararAsgari:bool, gecici:float, stopaj:float} $g
     *        ticari: işaretli (zarar negatif); kurum: genel | finans | yid; zararAsgari: mahsup edilen geçmiş yıl zararı
     *        asgari matrahtan da düşülür (Danıştay iptal kararı), false: düşülmez (23 Seri No. KVGT görüşü)
     * @return array<string, mixed>
     */
    public static function hesapla(array $g, array $p): array
    {
        // Sayısal sonuçlar: yayındaki formül (Yönetim → Hesaplama formülleri) ya da koddaki yedek hesap; notlar kodda üretilir.
        $s = self::formul($g, $p) ?? self::sayisal($g, $p);
        $finans = $g['kurum'] === 'finans';
        $b = $s['kurumKazanci'] - $s['zararIstisna'];
        [$gzKul, $diKul, $donemZarari, $ihr, $ur] = [$s['gecmisZarar'], $s['digerIndirim'], $s['donemZarari'], $s['ihracatKul'], $s['uretimKul']];
        [$asgariZarar, $asgariFark, $iade] = [$s['asgariZarar'], $s['asgariFark'], $s['iade']];
        unset($s['ihracatKul'], $s['uretimKul']);

        $tl = static fn (float $n): string => Num::tl($n) . ' TL';
        $notlar = [];
        if ($donemZarari > 0) {
            $notlar[] = 'Dönem zararı ' . $tl($donemZarari) . '; izleyen 5 hesap döneminin kârından indirilebilir. Geçmiş yıl zararları ve kazanç şartlı indirimler bu dönem kullanılamadı.';
        }
        if ($g['gecmisZarar'] > $gzKul && $b > 0) {
            $notlar[] = 'Mahsup edilemeyen ' . $tl($g['gecmisZarar'] - $gzKul) . ' geçmiş yıl zararı, 5 yıllık süresi dolmadıysa sonraki dönemlere devreder.';
        }
        if ($g['digerIndirim'] > $diKul && $b > 0) {
            $notlar[] = 'Kazanç yetersizliği nedeniyle ' . $tl($g['digerIndirim'] - $diKul) . ' istisna ve indirim kullanılamadı; devredip devretmediği türüne göre değişir.';
        }
        if ($g['ihracat'] > $ihr || $g['uretim'] > $ur) {
            $notlar[] = 'İndirimli orana tabi kazançlar matrahı aştığı için indirimli oran en fazla matrah kadar uygulandı.';
        }
        if ($g['halkaArz'] && $finans) {
            $notlar[] = 'Finansal kurumlar halka arz indiriminden yararlanamadığı için 2 puan indirim uygulanmadı.';
        }
        if ($g['muaf']) {
            $notlar[] = 'Asgari kurumlar vergisi uygulanmadı (muafiyet seçildi).';
        } else {
            if ($asgariZarar > 0) {
                $notlar[] = 'Mahsup edilen ' . $tl($asgariZarar) . ' geçmiş yıl zararı asgari vergi matrahından da düşüldü (Danıştay 3. Daire 25.11.2025, E.2024/5700 K.2025/4831 iptal kararı). GİB 2025 kurumlar vergisi beyanname programı da geçmiş yıl zararını asgari matrahtan düşmektedir (01.04.2026 ek duyurusu).';
            } elseif ($gzKul > 0) {
                $notlar[] = 'Geçmiş yıl zararı asgari vergi matrahından düşülmedi (23 Seri No. KVGT görüşü; Danıştay bu kısmı 25.11.2025 tarihli kararla iptal etti).';
            }
            if ($asgariFark > 0) {
                $notlar[] = 'Hesaplanan kurumlar vergisi asgari kurumlar vergisinin altında kaldığı için ' . $tl($asgariFark) . ' fark eklendi.';
            }
        }
        if ($iade > 0) {
            $notlar[] = 'Mahsup edilen geçici vergi ve stopajlar tahakkuk eden vergiyi ' . $tl($iade) . ' aşıyor; fark talep üzerine iade veya mahsup edilir.';
        }

        return $s + ['notlar' => $notlar];
    }

    /** Hesap çıktılarının adları (formül çıktıları; sırası hesapla() dönüşüyle aynı). */
    public const CIKTILAR = ['kurumKazanci', 'zararIstisna', 'gecmisZarar', 'digerIndirim', 'donemZarari', 'matrah', 'oran', 'genelVergi',
        'vazgecilen', 'hesaplanan', 'asgariZarar', 'asgariMatrah', 'asgariBrut', 'asgariNet', 'asgariFark', 'tahakkuk', 'mahsup', 'odenecek',
        'iade', 'efektif', 'ihracatKul', 'uretimKul'];

    /** Formül girdileri (app/tools/kurumlarvergisi/formul.json; asgarikv ve gecicivergi aynı adları kullanır). */
    public static function formulGirdisi(array $g, array $p): array
    {
        $f = static fn (mixed $x): float => (float) $x;
        return [
            'ticari' => $f($g['ticari']), 'kkeg' => $f($g['kkeg']), 'zarar_istisna' => $f($g['zararIstisna']), 'gecmis_zarar' => $f($g['gecmisZarar']),
            'diger_indirim' => $f($g['digerIndirim']), 'kurum' => (string) $g['kurum'], 'ihracat' => $f($g['ihracat']), 'uretim' => $f($g['uretim']),
            'halka_arz' => $g['halkaArz'] ? 1.0 : 0.0, 'muaf' => $g['muaf'] ? 1.0 : 0.0, 'asgari_dus' => $f($g['asgariDus']),
            'zarar_asgari' => $g['zararAsgari'] ? 1.0 : 0.0, 'gecici' => $f($g['gecici']), 'stopaj' => $f($g['stopaj']),
            'genel_oran' => $f($p['genel']), 'finans_oran' => $f($p['finans']), 'asgari_oran' => $f($p['asgari']),
            'ihracat_puan' => $f($p['ihracat']), 'uretim_puan' => $f($p['uretim']), 'halka_arz_puan' => $f($p['halkaArz']),
        ];
    }

    /** Yayındaki formülle sayısal sonuçlar; formül yoksa/bozuksa null (yedek: sayisal()). */
    private static function formul(array $g, array $p): ?array
    {
        return Arac::sayilar('kurumlarvergisi', self::formulGirdisi($g, $p), self::CIKTILAR);
    }

    /** Koddaki (yedek) hesap — formul.json ile aynı işlem sırası. @return array<string, float> */
    public static function sayisal(array $g, array $p): array
    {
        // 1) Matrah akışı (kurumlar vergisi beyannamesi sırası)
        $kurumKazanci = $g['ticari'] + $g['kkeg'];                // indirim ve istisnalar düşülmeden önceki kazanç
        $b = $kurumKazanci - $g['zararIstisna'];                  // zarar olsa dahi indirilecek istisna ve indirimler
        if ($b > 0) {
            $gzKul = min($b, $g['gecmisZarar']);
            $c = $b - $gzKul;
            $diKul = min($c, $g['digerIndirim']);                 // kazancın bulunması hâlinde indirilecek istisna ve indirimler
            $matrah = $c - $diKul;
            $donemZarari = 0.0;
        } else {
            $gzKul = 0.0;
            $diKul = 0.0;
            $matrah = 0.0;
            $donemZarari = -$b;
        }

        // 2) Oran ve indirimli oranlar: yalnız ilgili kazanç payına ve en fazla matrah kadar ("uygulanabildiği kadar")
        $finans = $g['kurum'] === 'finans';
        $oran = $g['kurum'] === 'genel' ? $p['genel'] : $p['finans'];   // finansal kurum; YİD/KÖİ ve tasarruf finansmanı: %30
        $ihr = min($g['ihracat'], $matrah);
        $ur = min($g['uretim'], $matrah - $ihr);
        $halka = $g['halkaArz'] && !$finans;                      // 32/6 parantez içi hariç listesi: yalnız finansal kurumlar
        $vazgecilen = $ihr * $p['ihracat'] / 100 + $ur * $p['uretim'] / 100 + ($halka ? $matrah * $p['halkaArz'] / 100 : 0.0);
        $hesaplanan = $matrah * $oran / 100 - $vazgecilen;

        // 3) Yurt içi asgari kurumlar vergisi (KVK 32/C)
        $asgariZarar = $g['zararAsgari'] ? $gzKul : 0.0;         // normal hesapta mahsup edilen zararla sınırlı
        $asgariMatrah = max(0.0, $kurumKazanci - $g['asgariDus'] - $asgariZarar);
        $asgariBrut = $asgariMatrah * $p['asgari'] / 100;
        $asgariNet = max(0.0, $asgariBrut - $vazgecilen);
        $tahakkuk = $g['muaf'] ? $hesaplanan : max($hesaplanan, $asgariNet);
        $asgariFark = $tahakkuk - $hesaplanan;

        // 4) Mahsup
        $mahsup = $g['gecici'] + $g['stopaj'];
        $fark = $tahakkuk - $mahsup;
        $odenecek = max(0.0, $fark);
        $iade = max(0.0, -$fark);

        return [
            'kurumKazanci' => $kurumKazanci,
            'zararIstisna' => $g['zararIstisna'],
            'gecmisZarar' => $gzKul,
            'digerIndirim' => $diKul,
            'donemZarari' => $donemZarari,
            'matrah' => $matrah,
            'oran' => $oran,
            'genelVergi' => $matrah * $oran / 100,
            'vazgecilen' => $vazgecilen,
            'hesaplanan' => $hesaplanan,
            'asgariZarar' => $asgariZarar,
            'asgariMatrah' => $asgariMatrah,
            'asgariBrut' => $asgariBrut,
            'asgariNet' => $g['muaf'] ? 0.0 : $asgariNet,
            'asgariFark' => $asgariFark,
            'tahakkuk' => $tahakkuk,
            'mahsup' => $mahsup,
            'odenecek' => $odenecek,
            'iade' => $iade,
            'efektif' => $matrah > 0 ? $tahakkuk / $matrah * 100 : 0.0,
            'ihracatKul' => $ihr,
            'uretimKul' => $ur,
        ];
    }

    /**
     * Form girdilerini doğrular ve hesaplar (tool.php; görünüm betiğiyle aynı sıra ve metinler).
     * @param array<string, string> $in
     * @return array{sonuc: ?array, hata: ?string, hataAlan: string[]}
     */
    public static function form(array $in, array $p): array
    {
        $keys = ['ticari', 'kkeg', 'zarar_istisna', 'gecmis_zarar', 'diger_indirim', 'ihracat', 'uretim', 'asgari_dus', 'gecici', 'stopaj'];
        $n = [];
        foreach ($keys as $k) {
            $n[$k] = Num::parse($in[$k] ?? '');
        }
        $hata = static fn (string $m, array $alan): array => ['sonuc' => null, 'hata' => $m, 'hataAlan' => $alan];
        $bad = array_keys(array_filter($n, static fn (?float $x): bool => $x !== null && is_nan($x)));
        if ($bad) {
            return $hata('Tutarları yalnızca rakam ve ondalık için virgülle girin (ör. 1.250.000,00).', $bad);
        }
        $neg = array_keys(array_filter($n, static fn (?float $x): bool => $x !== null && $x < 0));
        if ($neg) {
            return $hata('Tutarlar negatif olamaz; dönem zararını "Zarar" seçeneğiyle girin.', $neg);
        }
        $big = array_keys(array_filter($n, static fn (?float $x): bool => $x !== null && $x > 1e13));
        if ($big) {
            return $hata('Tutar en fazla 10.000.000.000.000 TL olabilir.', $big);
        }
        if ($n['ticari'] === null) {
            return $hata('Ticari bilanço kârını ya da zararını girin.', ['ticari']);
        }
        $v = static fn (string $k): float => $n[$k] ?? 0.0;
        try {
            $sonuc = self::hesapla([
                'ticari' => ($in['sonuc_turu'] ?? 'kar') === 'zarar' ? -$v('ticari') : $v('ticari'),
                'kkeg' => $v('kkeg'),
                'zararIstisna' => $v('zarar_istisna'),
                'gecmisZarar' => $v('gecmis_zarar'),
                'digerIndirim' => $v('diger_indirim'),
                'kurum' => in_array($in['kurum'] ?? '', ['finans', 'yid'], true) ? $in['kurum'] : 'genel',
                'ihracat' => $v('ihracat'),
                'uretim' => $v('uretim'),
                'halkaArz' => ($in['halka_arz'] ?? '') === '1',
                'muaf' => ($in['asgari_muaf'] ?? '') === '1',
                'asgariDus' => $v('asgari_dus'),
                'zararAsgari' => ($in['zarar_asgari'] ?? '1') !== '0',    // varsayılan: düşülür (alan yoksa da)
                'gecici' => $v('gecici'),
                'stopaj' => $v('stopaj'),
            ], $p);
        } catch (\App\Core\Formul\DogrulamaHatasi $e) {   // yayındaki formülün doğrulaması (alan: formülün "alan" anahtarı)
            return $hata($e->getMessage(), $e->alan !== null ? explode(',', $e->alan) : []);
        }
        return ['sonuc' => $sonuc, 'hata' => null, 'hataAlan' => []];
    }
}
