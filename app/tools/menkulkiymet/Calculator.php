<?php
declare(strict_types=1);

namespace App\Tools\Menkulkiymet;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Num;
use App\Core\Tax;

/**
 * Menkul kıymet getirisi ve GVK geçici 67 stopajı (gerçek kişi, tam mükellef; tevkifat nihai vergidir).
 *   Repo: getiri = kuruş(anapara × yıllık oran / 100 × gün / gün esası); diğerleri: getiri = kuruş(satış/itfa − alış).
 *   Stopaj = getiri > 0 ? kuruş(getiri × oran / 100) : 0; net = getiri − stopaj.
 * Stopaj oranı kullanıcı girdisidir; boşsa ya da "otomatik" işaretliyse türe ve iktisap tarihine göre Yıllık Parametreler'deki
 * menkul_stopaj_* değerleriyle ön doldurulur (varsayilanOran; aynı kural assets/js/tools/menkulkiymet.js'te). Oran tablosu:
 * GİB Geçici 67 Rehberi (Şubat 2026) + 10041, 11107, 11444 s. CK. DİBS %0 oranı 31.12.2026'ya kadar iktisap edilenlere uygulanır.
 *
 * Formül sistemi: yayında sürüm varsa doğrulamalar ve tutarlar onunla (app/tools/menkulkiymet/formul.json); yoksa ya da formül hata
 * verirse kod() (yedek) aynı işlem sırasıyla hesaplar.
 */
final class Calculator
{
    public const TURLER = [
        'repo' => 'Repo / ters repo',
        'dibs' => 'Hazine bonosu, devlet tahvili (DİBS), kamu kira sertifikası',
        'ozel_tahvil' => 'Özel sektör / banka tahvili ve bonosu, VDMK, özel kira sertifikası',
        'finansman_bonosu' => 'Finansman bonosu',
        'fon' => 'Yatırım fonu (para piyasası, borçlanma, değişken, serbest vb.)',
        'hisse_fon' => 'Hisse senedi yoğun fon (TEFAS\'ta işlem gören)',
        'serbest_hisse_fon' => 'TEFAS dışı serbest hisse yoğun fon',
        'hisse' => 'BİST hisse senedi alım satımı (MKYO hariç)',
        'eurobond' => 'Eurobond (yurt dışı ihraç)',
    ];
    public const PARAMETRELER = ['menkul_stopaj_repo', 'menkul_stopaj_dibs_indirimli', 'menkul_dibs_indirim_son', 'menkul_stopaj_dibs', 'menkul_stopaj_ozel_tahvil',
        'menkul_dibs_indirim_bas', 'menkul_stopaj_finansman_bonosu', 'menkul_finansman_bonosu_bas', 'menkul_stopaj_finansman_bonosu_eski', 'menkul_stopaj_fon_tarihce', 'menkul_stopaj_hisse_fon', 'menkul_stopaj_serbest_hisse_fon',
        'menkul_serbest_hisse_fon_baslangic', 'menkul_stopaj_hisse'];
    public const CIKTILAR = ['maliyet', 'getiri', 'stopaj', 'net_getiri', 'net_oran', 'yillik_net_oran'];
    public const ALANLAR = ['anapara', 'faiz', 'gun', 'esas', 'alis', 'satis', 'oran'];
    public const FON_TARIHCE = [['2006-01-01', 10.0], ['2020-12-23', 0.0], ['2024-05-01', 7.5], ['2024-11-01', 10.0], ['2025-02-01', 15.0], ['2025-07-09', 17.5]];

    /** @return array<string, mixed> oran ön doldurma kuralının parametreleri (JS'e de aynen gider) */
    public static function params(): array
    {
        $tarih = static function (string $k, string $d): string {
            $v = trim(Tax::get($k, $d));
            return preg_match('/^\d{4}-\d{2}-\d{2}$/D', $v) === 1 ? $v : $d;
        };
        $t = json_decode(Tax::get('menkul_stopaj_fon_tarihce', ''), true);
        $tarihce = [];
        foreach (is_array($t) ? $t : [] as $s) {
            if (is_array($s) && isset($s[0], $s[1]) && is_string($s[0]) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $s[0]) === 1 && is_numeric($s[1])) {
                $tarihce[] = [$s[0], (float) $s[1]];
            }
        }
        usort($tarihce, static fn ($a, $b) => strcmp($a[0], $b[0]));
        return [
            'repo' => Tax::sayiParam('menkul_stopaj_repo', 15.0),
            'dibs_indirimli' => Tax::sayiParam('menkul_stopaj_dibs_indirimli', 0.0),
            'dibs_bas' => $tarih('menkul_dibs_indirim_bas', '2021-12-22'),
            'dibs_son' => $tarih('menkul_dibs_indirim_son', '2026-12-31'),
            'dibs' => Tax::sayiParam('menkul_stopaj_dibs', 10.0),
            'ozel_tahvil' => Tax::sayiParam('menkul_stopaj_ozel_tahvil', 10.0),
            'finansman_bonosu' => Tax::sayiParam('menkul_stopaj_finansman_bonosu', 15.0),
            'finansman_bas' => $tarih('menkul_finansman_bonosu_bas', '2020-05-24'),
            'finansman_bonosu_eski' => Tax::sayiParam('menkul_stopaj_finansman_bonosu_eski', 10.0),
            'fon' => $tarihce ?: self::FON_TARIHCE,
            'hisse_fon' => Tax::sayiParam('menkul_stopaj_hisse_fon', 0.0),
            'serbest_hisse_fon' => Tax::sayiParam('menkul_stopaj_serbest_hisse_fon', 17.5),
            'serbest_bas' => $tarih('menkul_serbest_hisse_fon_baslangic', '2026-03-27'),
            'hisse' => Tax::sayiParam('menkul_stopaj_hisse', 0.0),
        ];
    }

    /** Bugünün tarihi (iktisap tarihi girilmemişse; seçili dönemden bağımsız). */
    public static function bugun(): string
    {
        return (new \DateTimeImmutable('now', new \DateTimeZone('Europe/Istanbul')))->format('Y-m-d');
    }

    /**
     * Türe ve iktisap tarihine göre varsayılan stopaj oranı (%).
     * @param array<string, mixed> $p params()
     */
    public static function varsayilanOran(string $tur, string $iktisap, array $p): float
    {
        switch ($tur) {
            case 'repo':
                return $p['repo'];
            case 'dibs':
                return $iktisap >= $p['dibs_bas'] && $iktisap <= $p['dibs_son'] ? $p['dibs_indirimli'] : $p['dibs'];
            case 'finansman_bonosu':
                return $iktisap >= $p['finansman_bas'] ? $p['finansman_bonosu'] : $p['finansman_bonosu_eski'];
            case 'ozel_tahvil':
            case 'hisse_fon':
            case 'hisse':
                return $p[$tur];
            case 'serbest_hisse_fon':
                return $iktisap >= $p['serbest_bas'] ? $p['serbest_hisse_fon'] : $p['hisse_fon'];
            case 'fon':
                $o = $p['fon'][0][1];
                foreach ($p['fon'] as [$bas, $oran]) {
                    if ($iktisap >= $bas) {
                        $o = $oran;
                    }
                }
                return $o;
        }
        return 0.0; // eurobond: Türkiye'de stopaj yapılmaz (geçici 67 kapsamı dışı; beyan)
    }

    private static function sayi(?float $x): float
    {
        return $x !== null && is_finite($x) && abs($x) <= 1e18 ? $x : -1.0;
    }

    private static function tarih(string $s): string
    {
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $s);
        return $d !== false && $d->format('Y-m-d') === $s ? $s : '';
    }

    /**
     * Form değerleri: oran boşsa ya da önceki ön doldurulmuş değerle (oran_onceki) aynıysa varsayılanla doldurulur.
     * @param array<string, mixed> $q
     * @return array{in: array<string, string>, f: array<string, float|string>, varsayilan: float}
     */
    public static function oku(array $q, array $p): array
    {
        $s = static fn (string $k): string => is_string($q[$k] ?? null) ? trim($q[$k]) : '';
        $tur = array_key_exists($s('tur'), self::TURLER) ? $s('tur') : 'repo';
        $iktisap = self::tarih($s('iktisap'));
        $vars = self::varsayilanOran($tur, $iktisap !== '' ? $iktisap : self::bugun(), $p);
        // Oran boşsa ya da önceki ön doldurulmuş değerle aynıysa (kullanıcı değiştirmemiş) türe/tarihe göre yeniden ön doldurulur.
        $oranG = Num::parse($s('oran'));
        $oto = $s('oran') === '' || ($s('oran_onceki') !== '' && $oranG !== null && $oranG === Num::parse($s('oran_onceki')));
        $in = ['tur' => $tur, 'iktisap' => $iktisap !== '' ? $iktisap : $s('iktisap'), 'anapara' => $s('anapara'), 'faiz' => $s('faiz'), 'gun' => $s('gun'),
            'esas' => $s('esas') === '360' ? '360' : '365', 'alis' => $s('alis'), 'satis' => $s('satis'),
            'oran' => $oto ? Num::format($vars, 4) : $s('oran'), 'oran_onceki' => Num::format($vars, 4)];
        $esas = Num::parse($s('esas') !== '' ? $s('esas') : '365');
        $f = ['tur' => $tur, 'anapara' => self::sayi(Num::parse($in['anapara'])), 'faiz' => self::sayi(Num::parse($in['faiz'])),
            'gun' => self::sayi(Num::parse($in['gun'])), 'esas' => $esas === 360.0 || $esas === 365.0 ? $esas : -1.0,
            'alis' => self::sayi(Num::parse($in['alis'])), 'satis' => self::sayi(Num::parse($in['satis'])),
            'oran' => $oto ? $vars : self::sayi(Num::parse($in['oran']))];
        return ['in' => $in, 'f' => $f, 'varsayilan' => $vars];
    }

    /**
     * @param array<string, float|string> $f
     * @return array<string, float>
     */
    public static function hesapla(array $f): array
    {
        try {
            $c = Arac::calistir('menkulkiymet', $f);
        } catch (DogrulamaHatasi $e) {
            throw new \InvalidArgumentException($e->getMessage(), self::alanKodu($e->alan));
        }
        if ($c !== null) {
            $r = [];
            foreach (self::CIKTILAR as $k) {
                if (!is_float($c[$k] ?? null)) {
                    $r = null;
                    break;
                }
                $r[$k] = $c[$k];
            }
            if ($r !== null) {
                return $r;
            }
        }
        return self::kod($f);
    }

    private static function alanKodu(?string $alan): int
    {
        $i = array_search($alan === null ? 'alis' : explode(',', $alan)[0], self::ALANLAR, true);
        return $i === false ? 4 : (int) $i;
    }

    private static function hata(string $mesaj, string $alan): never
    {
        throw new \InvalidArgumentException($mesaj, self::alanKodu($alan));
    }

    /**
     * Koddaki (yedek) hesap — formul.json ile aynı doğrulama sırası, mesajlar ve işlem sırası.
     * @param array<string, float|string> $f
     * @return array<string, float>
     */
    public static function kod(array $f): array
    {
        $repo = $f['tur'] === 'repo';
        if (!(!$repo || ($f['anapara'] > 0 && $f['anapara'] <= 1e13))) {
            self::hata('Repo anaparasını girin (0\'dan büyük).', 'anapara');
        }
        if (!(!$repo || ($f['faiz'] > 0 && $f['faiz'] <= 1000))) {
            self::hata('Yıllık faiz oranını girin (%0\'dan büyük, en çok %1000).', 'faiz');
        }
        if (!(!$repo || ($f['gun'] >= 1 && $f['gun'] <= 3650 && floor($f['gun']) == $f['gun']))) {
            self::hata('Gün sayısı 1 ile 3650 arasında tam sayı olmalı.', 'gun');
        }
        if (!(!$repo || $f['esas'] > 0)) {
            self::hata('Gün esasını listeden seçin.', 'esas');
        }
        if (!($repo || ($f['alis'] > 0 && $f['alis'] <= 1e13))) {
            self::hata('Alış bedelini girin (0\'dan büyük).', 'alis');
        }
        if (!($repo || ($f['satis'] >= 0 && $f['satis'] <= 1e13))) {
            self::hata('Satış ya da itfa bedelini girin (0 veya daha büyük).', 'satis');
        }
        if (!($f['oran'] >= 0 && $f['oran'] <= 100)) {
            self::hata('Stopaj oranı %0 ile %100 arasında olmalı.', 'oran');
        }
        $maliyet = $repo ? $f['anapara'] : $f['alis'];
        $getiri = $repo ? Num::round2($f['anapara'] * $f['faiz'] / 100 * $f['gun'] / $f['esas']) : Num::round2($f['satis'] - $f['alis']);
        $stopaj = $getiri > 0 ? Num::round2($getiri * $f['oran'] / 100) : 0.0;
        $net = Num::round2($getiri - $stopaj);
        return ['maliyet' => (float) $maliyet, 'getiri' => $getiri, 'stopaj' => $stopaj, 'net_getiri' => $net, 'net_oran' => $net / $maliyet * 100,
            'yillik_net_oran' => $repo ? $net / $f['anapara'] * $f['esas'] / $f['gun'] * 100 : 0.0];
    }

    /**
     * @param array<string, string> $in
     * @param array<string, float|string> $f
     * @param array<string, mixed> $p
     * @return string[]
     */
    public static function notlar(array $in, array $f, ?array $r, float $vars, array $p): array
    {
        $n = [];
        $tf = static fn (string $t): string => implode('.', array_reverse(explode('-', $t)));
        $ik = $in['iktisap'] !== '' && self::tarih($in['iktisap']) !== '' ? $in['iktisap'] : '';
        if ($f['tur'] === 'dibs') {
            $n[] = 'DİBS ve kamu kira sertifikalarında %' . Num::format($p['dibs_indirimli']) . ' oran ' . $tf($p['dibs_bas']) . ' ile ' . $tf($p['dibs_son'])
                . ' arasında iktisap edilenlere uygulanır; ' . $tf($p['dibs_bas']) . ' öncesinde ve ' . $tf($p['dibs_son'])
                . ' sonrasında (yeni karar çıkmazsa) iktisap edilenlerde %' . Num::format($p['dibs']) . ' uygulanır.';
        }
        if ($f['tur'] === 'eurobond') {
            $n[] = 'Yurt dışında ihraç edilen eurobondların faiz ve alım satım kazancından Türkiye\'de stopaj yapılmaz; gelir, tutarına ve diğer gelirlerinize göre yıllık beyannameyle beyan edilebilir.';
        }
        if ($f['tur'] === 'fon' && $ik !== '' && $ik >= '2020-12-23' && $ik < '2024-11-01') {
            $n[] = 'Bu dönemdeki %0 ve %7,5 oranları değişken, karma, eurobond, dış borçlanma, yabancı, serbest ve döviz fonlarına uygulanmadı; bu fonlarda oranı kontrol edin.';
        }
        if ($f['tur'] === 'ozel_tahvil' && $ik !== '' && $ik < '2025-02-01') {
            $n[] = '01.02.2025 öncesi iktisap edilen özel sektör ve banka tahvillerinde indirimli oranlar vadeye göre değişir; oranı kontrol edin.';
        }
        if (in_array($f['tur'], ['fon', 'hisse_fon', 'serbest_hisse_fon'], true)) {
            $n[] = 'Portföyünün sürekli en az %51\'i BİST hisse senedi olan fonların bir yıldan fazla elde tutulan paylarında tevkifat yapılmaz (TEFAS dışı serbest fonlar hariç).';
        }
        if ($ik !== '' && $ik < '2006-01-01') {
            $n[] = '01.01.2006 öncesi iktisap edilen menkul kıymetler geçici 67 kapsamında değildir; eski mevzuata göre değerlendirilir.';
        }
        if ($r !== null && $r['getiri'] <= 0) {
            $n[] = 'Getiri yok ya da zarar var; stopaj hesaplanmaz. Aynı türden menkul kıymet kazanç ve zararlarının mahsubunu aracı kurum yapar.';
        }
        if (abs((float) $f['oran'] - $vars) > 1e-9 && $f['oran'] >= 0) {
            $n[] = 'Girdiğiniz stopaj oranı (%' . Num::format((float) $f['oran'], 4) . ') seçilen tür ve tarih için önerilen orandan (%' . Num::format($vars, 4) . ') farklı.';
        }
        if ($f['tur'] !== 'eurobond') {
            $n[] = 'Geçici 67 kapsamında tevkif edilen vergi nihai vergidir; bu gelir için ayrıca yıllık beyanname verilmez.';
        }
        return $n;
    }

    /**
     * @param array<string, mixed> $q
     * @return array{in: array<string, string>, f: array, sonuc: ?array, notlar: string[], hata: ?string, hataAlan: string, varsayilan: float}
     */
    public static function sorgu(array $q, ?array $p = null): array
    {
        $p ??= self::params();
        ['in' => $in, 'f' => $f, 'varsayilan' => $vars] = self::oku($q, $p);
        $ana = $f['tur'] === 'repo' ? 'anapara' : 'alis';
        $bos = ['in' => $in, 'f' => $f, 'sonuc' => null, 'notlar' => [], 'hata' => null, 'hataAlan' => '', 'varsayilan' => $vars];
        if ($in[$ana] === '') {
            if (array_key_exists($ana, $q) && $q[$ana] !== null) {
                $bos['hata'] = $ana === 'anapara' ? 'Repo anaparasını girin (0\'dan büyük).' : 'Alış bedelini girin (0\'dan büyük).';
                $bos['hataAlan'] = $ana;
            }
            $bos['notlar'] = self::notlar($in, $f, null, $vars, $p);
            return $bos;
        }
        try {
            $r = self::hesapla($f);
            return ['sonuc' => $r, 'notlar' => self::notlar($in, $f, $r, $vars, $p)] + $bos;
        } catch (\InvalidArgumentException $e) {
            return ['hata' => $e->getMessage(), 'hataAlan' => self::ALANLAR[$e->getCode()] ?? 'alis', 'notlar' => self::notlar($in, $f, null, $vars, $p)] + $bos;
        }
    }
}
