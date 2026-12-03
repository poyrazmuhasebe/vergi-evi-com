<?php
declare(strict_types=1);

namespace App\Tools\Pismanlik;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Formul\Plan;
use App\Core\Logger;
use App\Core\Num;
use App\Core\Tax;
use App\Core\Takvim;
use App\Tools\Gecikmezammi\Calculator as Gz;

/**
 * Pişmanlık zammı (VUK md. 371) ve gecikme faizi (VUK md. 112/3) hesabı. Oran: 6183 sayılı Kanun md. 51 gecikme zammı oranı;
 * oran tarihçesi gecikme zammı aracıyla ortaktır ("gecikmezammi_oran_tarihcesi", App\Tools\Gecikmezammi\Calculator).
 *
 * Süre ve oran kuralları (GİB Pişmanlıkla Beyan Rehberi, Ağustos 2024, Örnek 2; Tahsilat Genel Tebliği A-1 kıyasen):
 * - Aylık dönemler normal vade gününe bağlı takvim aylarıdır: vade 26.08 → 27.08–26.09, 27.09–26.10, … (ay sonu kırpılır: 31.01 → 28.02).
 * - Her dönemin oranı, o dönemin ilk gününde yürürlükteki aylık orandır; ay içinde oran değişirse dönemin tamamına eski oran uygulanır.
 * - Pişmanlık zammı: süre vadeden ödeme gününe (girilmemişse 15 günlük ödeme süresinin son gününe) kadar; ay kesri tam ay sayılır.
 *   Son ödeme günü = pişmanlık beyan tarihi + 15 gün, tatile denk gelirse VUK md. 18'e göre ilk iş günü (App\Core\Takvim::kaydir).
 * - Gecikme faizi: süre vadeden tahakkuk / yargı kararının tebliği / vazgeçme dilekçesi tarihine kadar; ay kesirleri dikkate alınmaz.
 * - Zam/faiz = vergi × toplam oran / 100, kuruşa yuvarlanır. Dönem tutarları ayrı ayrı kuruşa yuvarlanır; yuvarlama farkı son döneme eklenir.
 * Aynı hesap görünüm betiğinde birebir tekrarlanır (app/tools/pismanlik/views/index.php).
 * Formül sistemi (dalga 3b): yayındaki formül (app/tools/pismanlik/formul.json — oran tarihçesi ve tatil listesi liste girdisi; dönemler,
 * her dönemin oranı, son ödeme günü kaydırması ve toplamlar formülde) varsa onunla; yoksa / bozuksa / sınır dışıysa aşağıdaki kod (yedek).
 */
final class Calculator
{
    public const MODLAR = ['pismanlik' => 'Pişmanlık zammı (VUK 371)', 'faiz' => 'Gecikme faizi (VUK 112/3)'];

    /** Gecikme faizinin bitiş tarihi türleri: [etiket, tarih alanı etiketi, açıklama]. */
    public const BITIS_TURLERI = [
        'tahakkuk' => ['Tahakkuk', 'Tahakkuk tarihi', 'Tarhiyata karşı dava açılmadıysa verginin tahakkuk ettiği tarih.'],
        'yargi' => ['Yargı kararı', 'Yargı kararının tebliğ tarihi', 'Dava açıldıysa vergi mahkemesi, bölge idare mahkemesi veya Danıştay kararının tebliğ edildiği tarih.'],
        'vazgecme' => ['Vazgeçme', 'Vazgeçme dilekçesinin tarihi', 'Dava açıldıktan sonra davadan ya da kanun yolundan vazgeçildiyse dilekçenin verildiği tarih.'],
    ];

    /** Pişmanlık beyanını izleyen ödeme süresi (gün). */
    public const ODEME_SURESI = 15;

    /** Ödeme süresi (gün, VUK md. 371): Yıllık Parametreler → pismanlik_odeme_suresi (formüldeki aşağı(param.*) ile aynı); sabit kod varsayılanı. */
    public static function odemeSuresi(): int
    {
        return (int) floor(Tax::sayiParam('pismanlik_odeme_suresi', self::ODEME_SURESI));
    }

    /** Akla yatkın süre sınırı (ay); aşılırsa hata. */
    public const MAX_AY = 600;

    /**
     * Hata mesajı başlangıcı → işaretlenecek alanlar (görünüm ve betik aynı tabloyu kullanır; ilk eşleşen geçerlidir).
     * @var array<string, list<string>>
     */
    public const HATA_ALAN = [
        'Hesaplama türünü' => ['mod'],
        'Vergi tutarını' => ['tutar'],
        'Normal vade tarihini' => ['vade'],
        'Pişmanlık beyan tarihini' => ['beyan'],
        'Pişmanlık beyan tarihi normal' => ['vade', 'beyan'],
        'Ödeme tarihi geçerli' => ['odeme'],
        'Ödeme tarihi pişmanlık beyan' => ['beyan', 'odeme'],
        'Ödeme tarihi pişmanlık süresinin' => ['odeme'],
        'Bitiş tarihi türünü' => ['bitistur'],
        'Bitiş tarihini' => ['bitis'],
        'Bitiş tarihi normal' => ['vade', 'bitis'],
        'Oran tablosu' => ['vade'],
        'Süre' => ['vade'],
    ];

    /** @return list<string> */
    public static function hataAlan(?string $hata): array
    {
        foreach ($hata === null ? [] : self::HATA_ALAN as $k => $a) {
            if (str_starts_with($hata, $k)) {
                return $a;
            }
        }
        return [];
    }

    /**
     * Pişmanlık beyanını izleyen 15. gün ve VUK md. 18'e göre kaydırılmış hâli.
     * @return array{asil: \DateTimeImmutable, son: \DateTimeImmutable}
     */
    public static function sonOdemeGunu(\DateTimeImmutable $beyan): array
    {
        $asil = $beyan->modify('+' . self::odemeSuresi() . ' days');
        return ['asil' => $asil, 'son' => Takvim::kaydir($asil)];
    }

    /**
     * Sitede yürürlük tarihi bilinen tam gün resmî tatiller (JS'teki kaydırma için), $ilk–$son yılları.
     * @return list<string>
     */
    public static function tatilListesi(int $ilk, int $son): array
    {
        $out = [];
        for ($y = $ilk; $y <= $son; $y++) {
            foreach (Takvim::tatiller($y) as $iso => [, $yarim]) {
                if (!$yarim) {
                    $out[] = $iso;
                }
            }
        }
        return $out;
    }

    /**
     * JS kapalıyken gelen değerleri okur ve hesaplar.
     * @param array<string, mixed> $q ham sorgu değerleri (eksik olan null)
     * @param array<int, array{0:string,1:float}> $rates
     * @return array{in: array<string, string>, sonuc: ?array, hata: ?string}
     */
    public static function sorgu(array $q, array $rates): array
    {
        $str = static fn (mixed $v): ?string => is_string($v) ? trim($v) : null;
        $in = [
            'mod' => $str($q['mod'] ?? null) ?? 'pismanlik',
            'tutar' => $str($q['tutar'] ?? null) ?? '',
            'vade' => $str($q['vade'] ?? null) ?? '',
            'beyan' => $str($q['beyan'] ?? null) ?? '',
            'odeme' => $str($q['odeme'] ?? null) ?? '',
            'bitis' => $str($q['bitis'] ?? null) ?? '',
            'bitistur' => $str($q['bitistur'] ?? null) ?? 'tahakkuk',
        ];
        $sonuc = null;
        $hata = null;
        if ($in['tutar'] !== '') {
            try {
                $sonuc = self::girdiyleHesapla($in, $rates);
            } catch (\InvalidArgumentException $e) {
                $hata = $e->getMessage();
            }
        }
        return ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata];
    }

    /**
     * Metin girdilerini doğrular ve seçilen moda göre hesaplar (JS'teki doğrulama sırası aynıdır).
     * @param array<string, string> $in
     * @param array<int, array{0:string,1:float}> $rates
     * @throws \InvalidArgumentException
     */
    public static function girdiyleHesapla(array $in, array $rates): array
    {
        $tz = new \DateTimeZone('Europe/Istanbul');
        if (!isset(self::MODLAR[$in['mod']])) {
            throw new \InvalidArgumentException('Hesaplama türünü seçin: pişmanlık zammı veya gecikme faizi.');
        }
        $tutar = Num::parse($in['tutar']);
        if (!Num::valid($tutar, 0.01)) {
            throw new \InvalidArgumentException('Vergi tutarını yalnızca rakam ve ondalık için virgülle girin (ör. 100.000,00).');
        }
        $vade = Gz::tarih($in['vade'], $tz);
        if (!$vade) {
            throw new \InvalidArgumentException('Normal vade tarihini seçin.');
        }
        if ($in['mod'] === 'pismanlik') {
            $beyan = Gz::tarih($in['beyan'], $tz);
            if (!$beyan) {
                throw new \InvalidArgumentException('Pişmanlık beyan tarihini seçin.');
            }
            $odeme = null;
            if ($in['odeme'] !== '') {
                $odeme = Gz::tarih($in['odeme'], $tz);
                if (!$odeme) {
                    throw new \InvalidArgumentException('Ödeme tarihi geçerli bir tarih değil; boş bırakırsanız son ödeme günü kullanılır.');
                }
            }
            return self::pismanlik((float) $tutar, $vade, $beyan, $odeme, $rates);
        }
        if (!isset(self::BITIS_TURLERI[$in['bitistur']])) {
            throw new \InvalidArgumentException('Bitiş tarihi türünü seçin (tahakkuk, yargı kararı veya vazgeçme).');
        }
        $bitis = Gz::tarih($in['bitis'], $tz);
        if (!$bitis) {
            throw new \InvalidArgumentException('Bitiş tarihini seçin.');
        }
        return self::gecikmeFaizi((float) $tutar, $vade, $bitis, $in['bitistur'], $rates);
    }

    /**
     * @param array<int, array{0:string,1:float}> $rates
     * @throws \InvalidArgumentException
     */
    public static function pismanlik(float $tutar, \DateTimeImmutable $vade, \DateTimeImmutable $beyan, ?\DateTimeImmutable $odeme, array $rates): array
    {
        $f = self::formul('pismanlik', $tutar, $vade, $beyan, $odeme, null, '', $rates);
        if ($f !== null) {
            return $f;
        }
        self::tutarKontrol($tutar);
        if ($beyan <= $vade) {
            throw new \InvalidArgumentException('Pişmanlık beyan tarihi normal vade tarihinden sonra olmalıdır; vadesinde ödenen vergiye pişmanlık zammı uygulanmaz.');
        }
        ['asil' => $asil, 'son' => $son] = self::sonOdemeGunu($beyan);
        if ($odeme !== null && $odeme < $beyan) {
            throw new \InvalidArgumentException('Ödeme tarihi pişmanlık beyan tarihinden önce olamaz.');
        }
        if ($odeme !== null && $odeme > $son) {
            throw new \InvalidArgumentException('Ödeme tarihi pişmanlık süresinin son gününden (' . $son->format('d.m.Y') . ') sonra olamaz. Bu sürede ödenmeyen vergi için pişmanlık hükümleri uygulanmaz; vergi ikmalen tarh edilir, gecikme faizi ve vergi ziyaı cezası (%50 oranında) uygulanır.');
        }
        $bitis = $odeme ?? $son;
        [$ay, $gun] = Gz::span($vade, $bitis);
        $n = $ay + ($gun > 0 ? 1 : 0);
        $d = self::donemler($tutar, $vade, $n, $rates);
        $erken = null;
        if ($n >= 2) {
            $sinir = Gz::addMonths($vade, $n - 1);
            if ($sinir >= $beyan) {
                $oran = round(array_sum(array_column(array_slice($d['rows'], 0, $n - 1), 'oran')), 6);
                $erken = ['tarih' => $sinir->format('d.m.Y'), 'ay' => $n - 1, 'oran' => round($oran, 4), 'zam' => Num::round2($tutar * $oran / 100)];
            }
        }
        return $d + [
            'mod' => 'pismanlik',
            'tutar' => $tutar,
            'vade' => $vade->format('d.m.Y'),
            'beyan' => $beyan->format('d.m.Y'),
            'sonGun' => $son->format('d.m.Y'),
            'sonGunAsil' => $asil->format('d.m.Y'),
            'kaydi' => $asil->format('Y-m-d') !== $son->format('Y-m-d'),
            'bayramYok' => !Takvim::bayramTanimli((int) $asil->format('Y')),
            'odemeGirildi' => $odeme !== null,
            'bitis' => $bitis->format('d.m.Y'),
            'ay' => $n,
            'tamAy' => $ay,
            'kesirGun' => $gun,
            'erken' => $erken,
            'bitisTur' => '',
        ];
    }

    /**
     * @param array<int, array{0:string,1:float}> $rates
     * @throws \InvalidArgumentException
     */
    public static function gecikmeFaizi(float $tutar, \DateTimeImmutable $vade, \DateTimeImmutable $bitis, string $bitisTur, array $rates): array
    {
        $f = self::formul('faiz', $tutar, $vade, null, null, $bitis, $bitisTur, $rates);
        if ($f !== null) {
            return $f;
        }
        self::tutarKontrol($tutar);
        if ($bitis <= $vade) {
            throw new \InvalidArgumentException('Bitiş tarihi normal vade tarihinden sonra olmalıdır.');
        }
        [$ay, $gun] = Gz::span($vade, $bitis);
        $d = self::donemler($tutar, $vade, $ay, $rates);
        return $d + [
            'mod' => 'faiz',
            'tutar' => $tutar,
            'vade' => $vade->format('d.m.Y'),
            'bitis' => $bitis->format('d.m.Y'),
            'bitisTur' => isset(self::BITIS_TURLERI[$bitisTur]) ? $bitisTur : 'tahakkuk',
            'ay' => $ay,
            'tamAy' => $ay,
            'kesirGun' => $gun,
            'erken' => null,
        ];
    }

    /** Yüzde gösterimi: en çok 4 ondalık, sondaki sıfırlar atılır (13.5 → "13,5"). */
    public static function pct(float $n): string
    {
        $s = number_format($n, 4, ',', '.');
        return rtrim(rtrim($s, '0'), ',');
    }

    /** Sonuç tablosundaki süre metni (JS'te aynısı). */
    public static function sureMetni(array $s): string
    {
        if ($s['kesirGun'] === 0) {
            return $s['ay'] . ' ay';
        }
        return $s['mod'] === 'pismanlik'
            ? $s['ay'] . ' ay (' . ($s['tamAy'] > 0 ? $s['tamAy'] . ' ay ' : '') . $s['kesirGun'] . ' gün; ay kesri tam ay sayılır)'
            : $s['ay'] . ' ay (' . $s['kesirGun'] . ' günlük ay kesri dikkate alınmaz)';
    }

    /**
     * Sonucun altındaki bilgi notları: [tür (info|warning), metin]. JS'te aynı metinler üretilir.
     * @return list<array{0:string,1:string}>
     */
    public static function notlar(array $s): array
    {
        $out = [];
        if ($s['mod'] === 'pismanlik') {
            if ($s['erken'] !== null) {
                $e = $s['erken'];
                $out[] = ['info', 'Ödemeyi ' . $e['tarih'] . ' tarihine kadar yaparsanız süre ' . $e['ay'] . ' ay sayılır: pişmanlık zammı %' . self::pct($e['oran']) . ' = ' . Num::tl($e['zam']) . ' TL.'];
            }
            if (!$s['odemeGirildi']) {
                $out[] = ['info', 'Ödeme tarihi girilmediği için hesap, ' . self::odemeSuresi() . ' günlük ödeme süresinin son günü (' . $s['sonGun'] . ') esas alınarak yapıldı.'];
            }
            if ($s['kaydi']) {
                $out[] = ['info', 'Beyanı izleyen ' . self::odemeSuresi() . '. gün (' . $s['sonGunAsil'] . ') hafta sonu ya da resmî tatile denk geldiği için süre ilk iş günü olan ' . $s['sonGun'] . ' tarihine uzar (VUK md. 18).'];
            }
            if ($s['bayramYok']) {
                $out[] = ['warning', substr($s['sonGunAsil'], 6, 4) . ' yılının Ramazan ve Kurban Bayramı tarihleri sitedeki tatil tablosunda yok; son gün bayram tatiline denk geliyorsa izleyen ilk iş gününe uzar, bunu ayrıca kontrol edin.'];
            }
        } elseif ($s['ay'] === 0) {
            $out[] = ['info', 'Süre bir aydan kısa; gecikme faizinde ay kesirleri dikkate alınmadığından faiz hesaplanmaz.'];
        }
        return $out;
    }

    private static function tutarKontrol(float $tutar): void
    {
        if (!is_finite($tutar) || $tutar < 0.01 || $tutar > 1e13) {
            throw new \InvalidArgumentException('Vergi tutarını girin (0\'dan büyük olmalı).');
        }
    }

    /**
     * Vade gününe bağlı $n aylık dönem: her birine ilk gününde yürürlükteki oran.
     * @param array<int, array{0:string,1:float}> $rates
     * @return array{rows: list<array{no:int, baslangic:string, bitis:string, oran:float, zam:float}>, toplamOran: float, zam: float, odenecek: float}
     * @throws \InvalidArgumentException
     */
    public static function donemler(float $tutar, \DateTimeImmutable $vade, int $n, array $rates): array
    {
        if ($n > self::MAX_AY) {
            throw new \InvalidArgumentException('Süre ' . (self::MAX_AY / 12) . ' yılı aşamaz; tarihleri kontrol edin.');
        }
        $ilk = $vade->modify('+1 day');
        if (Gz::oranAt($rates, $ilk) === null) {
            $bas = $rates === [] ? '' : (new \DateTimeImmutable($rates[0][0]))->format('d.m.Y');
            throw new \InvalidArgumentException("Oran tablosu {$bas} tarihinden başlıyor; daha eski vadeler için hesap yapılamaz.");
        }
        $rows = [];
        $toplam = 0.0;
        $satirToplam = 0.0;
        for ($k = 1; $k <= $n; $k++) {
            $bas = Gz::addMonths($vade, $k - 1)->modify('+1 day');
            $oran = (float) Gz::oranAt($rates, $bas);
            $zam = Num::round2($tutar * $oran / 100);
            $toplam += $oran;
            $satirToplam += $zam;
            $rows[] = ['no' => $k, 'baslangic' => $bas->format('d.m.Y'), 'bitis' => Gz::addMonths($vade, $k)->format('d.m.Y'), 'oran' => $oran, 'zam' => $zam];
        }
        $toplam = round($toplam, 6);
        $zam = Num::round2($tutar * $toplam / 100);
        if ($rows !== []) {
            // Satır tutarlarının toplamı genel tutara eşit olsun: yuvarlama farkı son satıra.
            $rows[$n - 1]['zam'] = Num::round2($rows[$n - 1]['zam'] + $zam - Num::round2($satirToplam));
        }
        return ['rows' => $rows, 'toplamOran' => round($toplam, 4), 'zam' => $zam, 'odenecek' => Num::round2($tutar + $zam)];
    }

    /**
     * "Ödeme tarihi pişmanlık süresinin son gününden … sonra olamaz" mesajına son ödeme gününü ekler (formül mesajı sabit metindir;
     * tarih girdiye göre değiştiğinden kodda, "son gününden" ifadesinin ardına yazılır). İfade yoksa mesaj değişmez.
     */
    public static function sonGunMesaji(string $mesaj, string $sonGun): string
    {
        $k = 'son gününden';
        $i = strpos($mesaj, $k);
        return $i === false || str_starts_with(substr($mesaj, $i + strlen($k)), ' (') ? $mesaj : substr_replace($mesaj, $k . ' (' . $sonGun . ')', $i, strlen($k));
    }

    /**
     * Yayındaki formülle hesap (yoksa / bozuksa / sınır dışıysa null → koddaki hesap). Oran tarihçesi ve tam gün tatiller liste girdisi;
     * dönemler, oran seçimi, VUK md. 18 kaydırması ve toplamlar formülde. Doğrulama hatası InvalidArgumentException olarak fırlar.
     * @param array<int, array{0:string,1:float}> $rates
     */
    private static function formul(string $mod, float $tutar, \DateTimeImmutable $vade, ?\DateTimeImmutable $beyan, ?\DateTimeImmutable $odeme,
        ?\DateTimeImmutable $bitis, string $bitisTur, array $rates): ?array
    {
        $iso = static fn (?\DateTimeImmutable $t): string => $t === null ? '' : $t->format('Y-m-d');
        $dmy = static fn (string $t): string => substr($t, 8, 2) . '.' . substr($t, 5, 2) . '.' . substr($t, 0, 4);
        // Beyan yılı ve ertesi yıl: 15. gün + en çok 30 günlük kaydırma bu aralıkta kalır
        $tatiller = [];
        if ($beyan !== null) {
            $y = (int) $beyan->format('Y');
            $tatiller = array_map(static fn (string $t): array => ['tarih' => $t], self::tatilListesi($y, $y + 1));
        }
        try {
            $c = Arac::calistir('pismanlik', ['mod' => $mod, 'tutar' => $tutar, 'vade' => $iso($vade), 'beyan' => $iso($beyan), 'odeme' => $iso($odeme),
                'bitis' => $iso($bitis), 'oranlar' => array_map(static fn (array $r): array => ['baslangic' => (string) $r[0], 'oran' => (float) $r[1]], $rates),
                'tatiller' => $tatiller]);
        } catch (DogrulamaHatasi $e) {
            $m = $e->getMessage();
            if ($e->alan === 'odeme' && $beyan !== null) {
                $m = self::sonGunMesaji($m, self::sonOdemeGunu($beyan)['son']->format('d.m.Y'));
            }
            throw new \InvalidArgumentException($m);
        }
        if ($c === null) {
            return null;
        }
        $ok = ($c['dokum'] ?? null) instanceof Plan && is_bool($c['erkenVar'] ?? null) && is_string($c['bitis'] ?? null) && strlen($c['bitis']) === 10;
        foreach (['zam', 'toplamOran', 'odenecek', 'ay', 'tamAy', 'kesirGun', 'erkenAy', 'erkenOran', 'erkenZam'] as $k) {
            $ok = $ok && is_float($c[$k] ?? null);
        }
        if ($ok && $mod === 'pismanlik') {
            $ok = is_string($c['sonGun'] ?? null) && strlen($c['sonGun']) === 10 && is_string($c['sonGunAsil'] ?? null) && strlen($c['sonGunAsil']) === 10
                && (!$c['erkenVar'] || (is_string($c['erkenTarih'] ?? null) && strlen($c['erkenTarih']) === 10));
        }
        $rows = [];
        foreach ($ok ? $c['dokum']->satirlar : [] as $r) {
            if (!is_float($r['no'] ?? null) || !is_string($r['donem_basi'] ?? null) || !is_string($r['donem_sonu'] ?? null) || !is_float($r['oran'] ?? null) || !is_float($r['donem_zammi'] ?? null)) {
                $ok = false;
                break;
            }
            $rows[] = ['no' => (int) $r['no'], 'baslangic' => $dmy($r['donem_basi']), 'bitis' => $dmy($r['donem_sonu']), 'oran' => $r['oran'], 'zam' => $r['donem_zammi']];
        }
        if (!$ok) {
            Logger::error('Formül beklenen çıktıyı vermedi; koddaki hesap kullanılıyor.', ['arac' => 'pismanlik']);
            return null;
        }
        $d = ['rows' => $rows, 'toplamOran' => $c['toplamOran'], 'zam' => $c['zam'], 'odenecek' => $c['odenecek']];
        if ($mod === 'pismanlik') {
            return $d + [
                'mod' => 'pismanlik',
                'tutar' => $tutar,
                'vade' => $vade->format('d.m.Y'),
                'beyan' => $beyan?->format('d.m.Y'),
                'sonGun' => $dmy($c['sonGun']),
                'sonGunAsil' => $dmy($c['sonGunAsil']),
                'kaydi' => $c['sonGunAsil'] !== $c['sonGun'],
                'bayramYok' => !Takvim::bayramTanimli((int) substr($c['sonGunAsil'], 0, 4)),
                'odemeGirildi' => $odeme !== null,
                'bitis' => $dmy($c['bitis']),
                'ay' => (int) $c['ay'],
                'tamAy' => (int) $c['tamAy'],
                'kesirGun' => (int) $c['kesirGun'],
                'erken' => $c['erkenVar'] ? ['tarih' => $dmy($c['erkenTarih']), 'ay' => (int) $c['erkenAy'], 'oran' => $c['erkenOran'], 'zam' => $c['erkenZam']] : null,
                'bitisTur' => '',
            ];
        }
        return $d + [
            'mod' => 'faiz',
            'tutar' => $tutar,
            'vade' => $vade->format('d.m.Y'),
            'bitis' => $dmy($c['bitis']),
            'bitisTur' => isset(self::BITIS_TURLERI[$bitisTur]) ? $bitisTur : 'tahakkuk',
            'ay' => (int) $c['ay'],
            'tamAy' => (int) $c['tamAy'],
            'kesirGun' => (int) $c['kesirGun'],
            'erken' => null,
        ];
    }
}
