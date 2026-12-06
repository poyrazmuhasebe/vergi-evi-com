<?php
declare(strict_types=1);

namespace App\Tools\Asgarikv;

use App\Core\Formul\Arac;
use App\Core\Num;
use App\Tools\Kurumlarvergisi\Calculator as Kv;

/**
 * Yurt içi asgari kurumlar vergisi kontrolü (KVK md. 32/C; geçici vergide 32/C-4).
 *
 * Oranlar ve matrah akışı kurumlar vergisi aracından okunur (App\Tools\Kurumlarvergisi\Calculator::params / hesapla):
 * - Kurum kazancı = ticari bilanço kârı + KKEG (32/C-6)
 * - Normal matrah = kurum kazancı − asgari matrahtan da düşülen istisnalar − geçmiş yıl zararı − diğer istisna ve indirimler
 * - Asgari matrah = kurum kazancı − asgari matrahtan düşülen istisnalar (32/C-2) − (seçiliyse) mahsup edilen geçmiş yıl zararı
 * - Asgari KV = asgari matrah × %10 − indirimli oran nedeniyle alınmayan vergi (32/C-3); tahakkuk = max(hesaplanan, asgari)
 * Ek olarak "eşik matrah" = asgari brüt vergi × 100 ÷ oran: normal matrah bunun altına inerse asgari vergi devreye girer
 * (indirimli oran payı sabit kabul edilir). Tampon = matrah − eşik.
 * Aynı hesap assets/js/tools/asgarikv.js'te tekrarlanır.
 */
final class Calculator
{
    public const KAPSAM = ['yillik', 'gecici'];
    public const DONEMLER = [1 => '1. dönem (Ocak–Mart)', 2 => '2. dönem (Ocak–Haziran)', 3 => '3. dönem (Ocak–Eylül)', 4 => '4. dönem (Ocak–Aralık)'];

    /** @return int[] */
    public static function yillar(): array
    {
        return Kv::yillar();
    }

    /** Yıllık beyanda Ocak–Nisan önceki yıl; geçici vergi için içinde bulunulan yıl kurumlar vergisi aracının kuralıyla seçilir. */
    public static function varsayilanYil(?\DateTimeImmutable $bugun = null): int
    {
        return Kv::varsayilanYil($bugun);
    }

    /** @return array<string, mixed> */
    public static function params(int $yil): array
    {
        return Kv::params($yil);
    }

    /**
     * @param array{ticari: float, kkeg: float, istisnaAsgari: float, gecmisZarar: float, istisnaDiger: float, kurum: string,
     *              ihracat: float, uretim: float, zararAsgari: bool} $g ticari işaretli (zarar negatif)
     * @return array<string, mixed>
     */
    public static function hesapla(array $g, array $p): array
    {
        // Yayındaki formül (Yönetim → Hesaplama formülleri; app/tools/asgarikv/formul.json); yoksa koddaki hesap (kurumlar vergisi sınıfı).
        $f = Arac::sayilar('asgarikv', self::formulGirdisi($g, $p), self::CIKTILAR);
        if ($f !== null) {
            return [
                'kurumKazanci' => $f['kurumKazanci'], 'istisnaAsgari' => $f['istisnaAsgari'], 'gecmisZarar' => $f['gecmisZarar'],
                'istisnaDiger' => $f['istisnaDiger'], 'donemZarari' => $f['donemZarari'], 'matrah' => $f['matrah'], 'oran' => $f['oran'],
                'vazgecilen' => $f['vazgecilen'], 'hesaplanan' => $f['hesaplanan'], 'asgariZarar' => $f['asgariZarar'], 'asgariMatrah' => $f['asgariMatrah'],
                'asgariBrut' => $f['asgariBrut'], 'asgariNet' => $f['asgariNet'], 'fark' => $f['fark'], 'tahakkuk' => $f['tahakkuk'],
                'devrede' => $f['fark'] > 0, 'esik' => $f['esik'], 'tampon' => $f['tampon'], 'efektif' => $f['efektif'],
            ];
        }
        $k = Kv::hesapla([
            'ticari' => $g['ticari'], 'kkeg' => $g['kkeg'], 'zararIstisna' => $g['istisnaAsgari'], 'gecmisZarar' => $g['gecmisZarar'],
            'digerIndirim' => $g['istisnaDiger'], 'kurum' => $g['kurum'], 'ihracat' => $g['ihracat'], 'uretim' => $g['uretim'],
            'halkaArz' => false, 'muaf' => false, 'asgariDus' => $g['istisnaAsgari'], 'zararAsgari' => $g['zararAsgari'],
            'gecici' => 0.0, 'stopaj' => 0.0,
        ], $p);
        $esik = $k['oran'] > 0 ? $k['asgariBrut'] * 100 / $k['oran'] : 0.0;
        $devrede = $k['asgariFark'] > 0;
        return [
            'kurumKazanci' => $k['kurumKazanci'],
            'istisnaAsgari' => $k['zararIstisna'],
            'gecmisZarar' => $k['gecmisZarar'],
            'istisnaDiger' => $k['digerIndirim'],
            'donemZarari' => $k['donemZarari'],
            'matrah' => $k['matrah'],
            'oran' => $k['oran'],
            'vazgecilen' => $k['vazgecilen'],
            'hesaplanan' => $k['hesaplanan'],
            'asgariZarar' => $k['asgariZarar'],
            'asgariMatrah' => $k['asgariMatrah'],
            'asgariBrut' => $k['asgariBrut'],
            'asgariNet' => $k['asgariNet'],
            'fark' => $k['asgariFark'],
            'tahakkuk' => $k['tahakkuk'],
            'devrede' => $devrede,
            'esik' => $esik,
            'tampon' => $k['matrah'] - $esik,
            'efektif' => $k['kurumKazanci'] > 0 ? $k['tahakkuk'] / $k['kurumKazanci'] * 100 : 0.0,
        ];
    }

    /** Formül çıktıları (app/tools/asgarikv/formul.json). */
    public const CIKTILAR = ['kurumKazanci', 'istisnaAsgari', 'gecmisZarar', 'istisnaDiger', 'donemZarari', 'matrah', 'oran', 'vazgecilen', 'hesaplanan',
        'asgariZarar', 'asgariMatrah', 'asgariBrut', 'asgariNet', 'fark', 'tahakkuk', 'esik', 'tampon', 'efektif'];

    /** Formül girdileri: hesapla() girdisi + kurumlar vergisi oranları (kaynak: parametre). */
    public static function formulGirdisi(array $g, array $p): array
    {
        $f = static fn (mixed $x): float => (float) $x;
        return [
            'ticari' => $f($g['ticari']), 'kkeg' => $f($g['kkeg']), 'istisna_asgari' => $f($g['istisnaAsgari']), 'gecmis_zarar' => $f($g['gecmisZarar']),
            'istisna_diger' => $f($g['istisnaDiger']), 'kurum' => (string) $g['kurum'], 'ihracat' => $f($g['ihracat']), 'uretim' => $f($g['uretim']),
            'zarar_asgari' => $g['zararAsgari'] ? 1.0 : 0.0, 'genel_oran' => $f($p['genel']), 'finans_oran' => $f($p['finans']),
            'asgari_oran' => $f($p['asgari']), 'ihracat_puan' => $f($p['ihracat']), 'uretim_puan' => $f($p['uretim']),
        ];
    }

    /** Sonucun tek cümlelik özeti (görünüm ve betikle aynı). */
    public static function ozet(array $r, string $kapsam): string
    {
        $tl = static fn (float $n): string => Num::tl(Num::round2($n)) . ' TL';
        $vergi = $kapsam === 'gecici' ? 'geçici vergi' : 'kurumlar vergisi';
        if ($r['kurumKazanci'] <= 0 || $r['asgariNet'] <= 0) {
            return 'Asgari kurumlar vergisi doğmuyor: indirim ve istisnalar düşülmeden önceki kurum kazancı veya asgari matrah sıfır.';
        }
        if ($r['devrede']) {
            return 'Asgari vergi devrede: hesaplanan ' . $vergi . ' asgari vergiden ' . $tl($r['fark']) . ' düşük; tahakkuk ' . $tl($r['tahakkuk']) . ' olur.';
        }
        return 'Asgari vergi devrede değil: hesaplanan ' . $vergi . ' asgari vergiyi ' . $tl($r['hesaplanan'] - $r['asgariNet']) . ' aşıyor. Matrah '
            . $tl($r['esik']) . ' altına inerse asgari vergi uygulanır.';
    }

    /**
     * Form girdilerini doğrular ve hesaplar (tool.php; betikle aynı sıra ve metinler).
     * @param array<string, string> $in
     * @return array{sonuc: ?array, hata: ?string, hataAlan: string[]}
     */
    public static function form(array $in, array $p): array
    {
        $keys = ['ticari', 'kkeg', 'istisna_asgari', 'gecmis_zarar', 'istisna_diger', 'ihracat', 'uretim'];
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
        $kurum = in_array($in['kurum'] ?? '', ['finans', 'yid'], true) ? $in['kurum'] : 'genel';
        $uh = Kv::uretimHatasi($p, $kurum, $n['uretim']);
        if ($uh !== null) {
            return $hata($uh, ['uretim']);   // Kv::HATA_URETIM (2027+ %30 oranlı kurumda üretim kazancı)
        }
        $v = static fn (string $k): float => $n[$k] ?? 0.0;
        try {
            $sonuc = self::hesapla([
                'ticari' => ($in['sonuc_turu'] ?? 'kar') === 'zarar' ? -$v('ticari') : $v('ticari'),
                'kkeg' => $v('kkeg'),
                'istisnaAsgari' => $v('istisna_asgari'),
                'gecmisZarar' => $v('gecmis_zarar'),
                'istisnaDiger' => $v('istisna_diger'),
                'kurum' => $kurum,
                'ihracat' => $v('ihracat'),
                'uretim' => $v('uretim'),
                'zararAsgari' => ($in['zarar_asgari'] ?? '1') !== '0',
            ], $p);
        } catch (\App\Core\Formul\DogrulamaHatasi $e) {   // yayındaki formülün doğrulaması (alan: formülün "alan" anahtarı)
            return $hata($e->getMessage(), $e->alan !== null ? explode(',', $e->alan) : []);
        }
        return ['sonuc' => $sonuc, 'hata' => null, 'hataAlan' => []];
    }
}
