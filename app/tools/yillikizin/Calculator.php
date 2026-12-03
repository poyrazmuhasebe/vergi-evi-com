<?php
declare(strict_types=1);

namespace App\Tools\Yillikizin;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Formul\Plan;
use App\Core\Num;
use App\Tools\Ihbar\Calculator as Ihbar;
use App\Tools\Isgunu\Calculator as Isgunu;
use App\Tools\Kidem\Calculator as Kidem;

/**
 * Yıllık ücretli izin (4857 sayılı İş Kanunu md. 53–59).
 *
 * 1) Hak edilen izin (md. 53): hizmet süresi giriş ve hesap günü dahil sayılır (Ihbar::sure, kıdem aracıyla aynı yöntem).
 *    n. hizmet yılı, giriş tarihine 12·n ay eklenen günün bir önceki gününde dolar (Ihbar::addMonths; 29 Şubat → 28 Şubat).
 *    n. yılın izni: 1–5. yıl 14, 6–14. yıl 20, 15. yıl ve sonrası 26 iş günü. O yılın dolduğu tarihte işçi 18 yaş veya
 *    altında ya da 50 yaş veya üstündeyse en az 20 gün. Yer altı işlerinde bulunan süreye 4 gün eklenir.
 *    "Kıdeme göre izin süresi" hesap tarihinin içinde bulunduğu hizmet yılının (tam yıl dolduysa o yılın) iznidir:
 *    tam 5 yıl → 14, 5 yıl 1 gün → 20, tam 15 yıl → 26.
 * 2) İzin planı (md. 56/5): izne denk gelen hafta tatili (Pazar), ulusal bayram ve genel tatiller izinden sayılmaz.
 *    5 günlük çalışmada Cumartesi seçeneğe göre sayılır (varsayılan sayılmaz). Arife ve 28 Ekim (öğleden sonra tatil)
 *    izin günü sayılır. Tatiller Isgunu\Calculator::tatiller ile üretilir.
 * 3) Kullanılmayan izin ücreti (md. 59): Kidem\Calculator::hesapla'nın izin ücreti kalemi kullanılır (çıplak brüt / 30 × gün,
 *    SGK işçi + işsizlik payı çıkış ayının prim günü × günlük üst sınırına kadar (5510 md. 82; prim günü girilmezse 30), GV kümülatif matrahla ücret tarifesinden, damga binde 7,59).
 * Aynı kurallar görünüm betiğinde birebir tekrarlanır (app/tools/yillikizin/views/index.php).
 */
final class Calculator
{
    /*
     * 4857 md. 53 kanuni sabitleri; yıllık parametre değildir: izin kademeleri 14 / 20 / 26 iş günü (kademe), 18 yaş ve altı ile
     * 50 yaş ve üstü için en az 20 gün ve yer altı işlerinde +4 gün (yilGunu). Kanun değişmedikçe Site Ayarları'na taşınmaz.
     */
    public const ISLEMLER = ['hak' => 'Hak edilen izin', 'plan' => 'İzin planı', 'ucret' => 'Kullanılmayan izin ücreti'];
    public const AZAMI_YIL = 60;
    public const AZAMI_PLAN_GUN = 120;
    private const GUNLER = ['', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi', 'Pazar'];

    /**
     * Hata mesajı başlangıcı → hatalı alan(lar). Görünüm aynı tabloyu betiğe de basar (JS ve sunucu aynı alanları işaretler).
     * Sıra önemlidir: ilk eşleşen kullanılır.
     */
    public const HATA_MAP = [
        'Hesap türünü' => ['islem'],
        'İşe giriş tarihini' => ['giris'],
        'Hesap tarihini' => ['hesap'],
        'Doğum tarihini' => ['dogum'],
        'Doğum tarihi işe' => ['dogum', 'giris'],
        'Hesap tarihi işe' => ['giris', 'hesap'],
        'Hizmet süresi en fazla' => ['giris', 'hesap'],
        'Kullanılan izin' => ['kullanilan'],
        'İzin başlangıç' => ['bas'],
        'İzin gün sayısı' => ['gun'],
        'Haftalık çalışma' => ['calisma'],
        'Aylık brüt' => ['brut'],
        'Kullanılmayan izin' => ['izinGun'],
        'Kullanılmamış izin' => ['izinGun'],
        'Kümülatif' => ['kum'],
        'Çıkış ayının SGK' => ['sgkAy'],
        'Çıkış ayının prim' => ['sgkGun'],
    ];

    /** Y-m-d biçimli, takvimde var olan ve 1900–2100 arasındaki tarih (UTC gece yarısı); aksi halde null. JS: dnum. */
    public static function tarih(mixed $v): ?\DateTimeImmutable
    {
        $s = is_string($v) ? trim($v) : '';
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) && (int) $m[1] >= 1900 && (int) $m[1] <= 2100
            ? new \DateTimeImmutable($s, new \DateTimeZone('UTC')) : null;
    }

    /** n. hizmet yılı için kıdeme göre yasal en az izin (iş günü): 1–5 → 14, 6–14 → 20, 15+ → 26. */
    public static function kademe(int $n): int
    {
        return $n <= 5 ? 14 : ($n < 15 ? 20 : 26);
    }

    /** Tamamlanmış yaş (doğum günü gelmediyse bir eksik). 29 Şubat doğumlu, artık olmayan yılda 1 Mart'ta yaş alır. */
    public static function yas(\DateTimeImmutable $dogum, \DateTimeImmutable $tarih): int
    {
        $y = (int) $tarih->format('Y') - (int) $dogum->format('Y');
        $tm = (int) $tarih->format('n');
        $bm = (int) $dogum->format('n');
        if ($tm < $bm || ($tm === $bm && (int) $tarih->format('j') < (int) $dogum->format('j'))) {
            $y--;
        }
        return $y;
    }

    /**
     * Bir hizmet yılının izni.
     * @return array{gun: int, neden: string}
     */
    public static function yilGunu(int $n, ?int $yas, bool $yeralti): array
    {
        $gun = self::kademe($n);
        $neden = $n <= 5 ? '1–5 yıl' : ($n < 15 ? '5–15 yıl' : '15 yıl ve üstü');
        if ($yas !== null && ($yas <= 18 || $yas >= 50) && $gun < 20) {
            $gun = 20;
            $neden .= $yas <= 18 ? ', 18 yaş ve altı (en az 20)' : ', 50 yaş ve üstü (en az 20)';
        }
        if ($yeralti) {
            $gun += 4;
            $neden .= ', yer altı +4';
        }
        return ['gun' => $gun, 'neden' => $neden];
    }

    /**
     * Hak edilen yıllık izin.
     * @return array{sure: array, tamYil: int, yillar: array<int, array{n: int, bas: string, son: string, yas: ?int, gun: int, neden: string}>,
     *               toplam: int, kullanilan: ?float, kalan: ?float, buYil: array{n: int, gun: int, son: string, neden: string, doldu: bool},
     *               sonraki: ?array{n: int, gun: int, bas: string, son: string}, yasKurali: bool}
     * @throws \InvalidArgumentException
     */
    public static function hak(\DateTimeImmutable $giris, \DateTimeImmutable $hesap, ?\DateTimeImmutable $dogum, bool $yeralti, ?float $kullanilan): array
    {
        $utc = new \DateTimeZone('UTC');
        $giris = new \DateTimeImmutable($giris->format('Y-m-d'), $utc);
        $hesap = new \DateTimeImmutable($hesap->format('Y-m-d'), $utc);
        $dogum = $dogum ? new \DateTimeImmutable($dogum->format('Y-m-d'), $utc) : null;
        // Yayındaki formül (Yönetim → Hesaplama formülleri); yoksa ya da hata verirse aşağıdaki koddaki hesap (yedek).
        $f = self::formulHak($giris, $hesap, $dogum, $yeralti, $kullanilan);
        if ($f !== null) {
            return $f;
        }
        if ($hesap < $giris) {
            throw new \InvalidArgumentException('Hesap tarihi işe giriş tarihinden önce olamaz.');
        }
        if ($dogum !== null && $dogum >= $giris) {
            throw new \InvalidArgumentException('Doğum tarihi işe giriş tarihinden önce olmalıdır.');
        }
        if ($kullanilan !== null && (!Num::valid($kullanilan, 0, 10000))) {
            throw new \InvalidArgumentException('Kullanılan izin günü 0 ile 10.000 arasında olmalıdır.');
        }
        $sure = Ihbar::sure($giris, $hesap);
        if ($sure['yil'] > self::AZAMI_YIL) {
            throw new \InvalidArgumentException('Hizmet süresi en fazla ' . self::AZAMI_YIL . ' yıl olabilir.');
        }
        $yil = static function (int $n) use ($giris, $dogum, $yeralti): array {
            $bas = Ihbar::addMonths($giris, 12 * ($n - 1));
            $son = Ihbar::addMonths($giris, 12 * $n)->modify('-1 day');
            $yas = $dogum ? self::yas($dogum, $son) : null;
            return ['n' => $n, 'bas' => $bas->format('d.m.Y'), 'son' => $son->format('d.m.Y'), 'yas' => $yas] + self::yilGunu($n, $yas, $yeralti);
        };
        $tamYil = $sure['yil'];
        $yillar = [];
        $toplam = 0;
        for ($n = 1; $n <= $tamYil; $n++) {
            $yillar[] = $r = $yil($n);
            $toplam += $r['gun'];
        }
        // İçinde bulunulan hizmet yılı: tam yıl dolduysa (ay ve gün sıfır) o yıl, değilse işlemekte olan yıl.
        $doldu = $tamYil >= 1 && $sure['ay'] === 0 && $sure['gun'] === 0;
        $m = $doldu ? $tamYil : $tamYil + 1;
        $by = $yil($m);
        $sonraki = null;
        for ($n = $m + 1; $n <= $m + self::AZAMI_YIL; $n++) {
            $r = $yil($n);
            if ($r['gun'] !== $by['gun']) {
                $sonraki = ['n' => $n, 'gun' => $r['gun'], 'bas' => $r['bas'], 'son' => $r['son']];
                break;
            }
        }
        return [
            'sure' => $sure,
            'tamYil' => $tamYil,
            'yillar' => $yillar,
            'toplam' => $toplam,
            'kullanilan' => $kullanilan,
            'kalan' => $kullanilan === null ? null : $toplam - $kullanilan,
            'buYil' => ['n' => $m, 'gun' => $by['gun'], 'son' => $by['son'], 'neden' => $by['neden'], 'doldu' => $doldu],
            'sonraki' => $sonraki,
            'yasKurali' => $dogum !== null,
        ];
    }

    /**
     * İzin planı: başlangıç tarihinden itibaren $gun izin günü sayılır; Pazar, (5 günlük çalışmada seçeneğe göre) Cumartesi ve
     * tam gün resmî tatiller atlanır.
     * @param array<int, array{ramazan?: string, kurban?: string}> $bayramlar
     * @return array{fiiliBas: string, bitis: string, donus: string, donusGun: string, takvim: int, pazar: int, cumartesi: int, tatil: int,
     *               liste: array<int, array{tarih: string, gun: string, ad: string, etki: string}>, eksikYillar: int[]}
     * @throws \InvalidArgumentException
     */
    public static function plan(\DateTimeImmutable $bas, int $gun, int $calisma, bool $cumartesiSay, array $bayramlar): array
    {
        // Yayındaki formül (Yönetim → Hesaplama formülleri); yoksa ya da hata verirse aşağıdaki koddaki hesap (yedek).
        $f = self::formulPlan($bas, $gun, $calisma, $cumartesiSay, $bayramlar);
        if ($f !== null) {
            return $f;
        }
        if ($gun < 1 || $gun > self::AZAMI_PLAN_GUN) {
            throw new \InvalidArgumentException('İzin gün sayısı 1 ile ' . self::AZAMI_PLAN_GUN . ' arasında tam sayı olmalıdır.');
        }
        if ($calisma !== 5 && $calisma !== 6) {
            throw new \InvalidArgumentException('Haftalık çalışma gününü seçin: 6 gün ya da 5 gün.');
        }
        $g = new \DateTimeImmutable($bas->format('Y-m-d'), new \DateTimeZone('UTC'));
        $cmtSay = $calisma === 6 || $cumartesiSay;
        $yillar = [];
        $tatil = static function (\DateTimeImmutable $d) use ($bayramlar, &$yillar): ?array {
            $y = (int) $d->format('Y');
            $yillar[$y] ??= Isgunu::tatiller($y, $bayramlar);
            return $yillar[$y][$d->format('Y-m-d')] ?? null;
        };
        $sayilan = 0;
        $fiiliBas = null;
        $bitis = null;
        $pazar = $cmt = $tatilGun = 0;
        $liste = [];
        for ($i = 0; $sayilan < $gun; $i++, $g = $g->modify('+1 day')) {
            $dow = (int) $g->format('N');
            $h = $tatil($g);
            if ($dow === 7) {
                $etki = 'Hafta tatiline denk geliyor';
                $say = false;
                $tur = 'pazar';
            } elseif ($dow === 6 && !$cmtSay) {
                $etki = 'Cumartesiye denk geliyor';
                $say = false;
                $tur = 'cmt';
            } elseif ($h !== null && $h[1] < 0.5) {
                $etki = 'İzinden sayılmadı, izin uzadı';
                $say = false;
                $tur = 'tatil';
            } else {
                $etki = 'İzin günü sayıldı (yarım gün tatil)';
                $say = true;
                $tur = '';
            }
            if ($say) {
                $sayilan++;
                $fiiliBas ??= $g;
                $bitis = $g;
            } elseif ($fiiliBas !== null) {
                // Başlangıçtan önceki sayılmayan günler süreye girmez.
                $tur === 'pazar' ? $pazar++ : ($tur === 'cmt' ? $cmt++ : $tatilGun++);
            }
            if ($h !== null) {
                $liste[] = ['tarih' => $g->format('d.m.Y'), 'gun' => self::GUNLER[$dow], 'ad' => $h[0], 'etki' => $fiiliBas === null && !$say ? 'İzin başlamadan önce' : $etki];
            }
        }
        // İşe dönüş: izin bitişinden sonraki ilk çalışma günü (Pazar, 5 günlük çalışmada Cumartesi ve tam gün tatiller atlanır).
        $d = $bitis->modify('+1 day');
        for ($i = 0; $i < 30; $i++, $d = $d->modify('+1 day')) {
            $dow = (int) $d->format('N');
            $h = $tatil($d);
            $calisilir = $dow !== 7 && !($dow === 6 && $calisma === 5) && !($h !== null && $h[1] < 0.5);
            if ($h !== null) {
                $liste[] = ['tarih' => $d->format('d.m.Y'), 'gun' => self::GUNLER[$dow], 'ad' => $h[0], 'etki' => $calisilir ? 'İşe dönüş günü (yarım gün tatil)' : 'İzin bitiminden sonra; işe dönüş ertelendi'];
            }
            if ($calisilir) {
                break;
            }
        }
        $eksik = [];
        for ($y = (int) $bas->format('Y'); $y <= (int) $d->format('Y'); $y++) {
            if (empty($bayramlar[$y]['ramazan']) || empty($bayramlar[$y]['kurban'])) {
                $eksik[] = $y;
            }
        }
        return [
            'fiiliBas' => $fiiliBas->format('d.m.Y'),
            'bitis' => $bitis->format('d.m.Y'),
            'donus' => $d->format('d.m.Y'),
            'donusGun' => self::GUNLER[(int) $d->format('N')],
            'takvim' => intdiv($bitis->getTimestamp() - $fiiliBas->getTimestamp(), 86400) + 1,
            'pazar' => $pazar,
            'cumartesi' => $cmt,
            'tatil' => $tatilGun,
            'liste' => $liste,
            'eksikYillar' => $eksik,
        ];
    }

    /** Formüle kullanılmayan (öteki hesap türünün) tarih girdileri yerine verilen değer. */
    private const YER_TUTUCU = '2000-01-01';

    /**
     * Formül girdisi (app/tools/yillikizin/formul.json): iki hesap türü tek tanımda; kullanılmayan girdiler yer tutucudur.
     * @param array<string, mixed> $g
     * @return array<string, mixed>
     */
    private static function formulGirdi(array $g): array
    {
        return $g + ['islem' => 'hak', 'giris' => self::YER_TUTUCU, 'hesap' => self::YER_TUTUCU, 'dogum_var' => 0.0, 'dogum' => self::YER_TUTUCU,
            'yeralti' => 0.0, 'kullanilan_var' => 0.0, 'kullanilan' => 0.0, 'bas' => self::YER_TUTUCU, 'gun' => 1.0, 'calisma' => 5.0,
            'cumartesi' => 0.0, 'tatiller' => []];
    }

    /** "YYYY-AA-GG" (formül tarihi) → "GG.AA.YYYY"; biçim bozuksa null. */
    private static function trTarih(mixed $iso): ?string
    {
        $d = is_string($iso) ? \DateTimeImmutable::createFromFormat('!Y-m-d', $iso, new \DateTimeZone('UTC')) : false;
        return $d === false ? null : $d->format('d.m.Y');
    }

    /** hak() formül yolu: dönüş hak() ile aynı biçimde; formül yoksa / beklenmeyen çıktıda null. */
    private static function formulHak(\DateTimeImmutable $giris, \DateTimeImmutable $hesap, ?\DateTimeImmutable $dogum, bool $yeralti, ?float $kullanilan): ?array
    {
        $c = Arac::calistir('yillikizin', self::formulGirdi([
            'islem' => 'hak', 'giris' => $giris->format('Y-m-d'), 'hesap' => $hesap->format('Y-m-d'), 'dogum_var' => $dogum === null ? 0.0 : 1.0,
            'dogum' => $dogum === null ? self::YER_TUTUCU : $dogum->format('Y-m-d'), 'yeralti' => $yeralti ? 1.0 : 0.0,
            'kullanilan_var' => $kullanilan === null ? 0.0 : 1.0, 'kullanilan' => $kullanilan ?? 0.0,
        ]));
        if ($c === null || !(($c['yillar'] ?? null) instanceof Plan)) {
            return null;
        }
        foreach (['sureYil', 'sureAy', 'sureGun', 'sureAylar', 'sureGunToplam', 'toplam', 'buYil', 'buYilGun'] as $k) {
            if (!is_float($c[$k] ?? null)) {
                return null;
            }
        }
        $buSon = self::trTarih($c['buYilSon'] ?? null);
        if ($buSon === null || !is_bool($c['doldu'] ?? null) || !array_key_exists('kalan', $c) || ($c['kalan'] !== null && !is_float($c['kalan']))
            || !array_key_exists('buYilYas', $c) || ($c['buYilYas'] !== null && !is_float($c['buYilYas']))) {
            return null;
        }
        $yillar = [];
        foreach ($c['yillar']->satirlar as $r) {
            $bas = self::trTarih($r['yil_bas'] ?? null);
            $son = self::trTarih($r['yil_son'] ?? null);
            if ($bas === null || $son === null || !is_float($r['n'] ?? null) || !is_float($r['izin'] ?? null) || ($r['yas'] !== null && !is_float($r['yas']))) {
                return null;
            }
            $n = (int) $r['n'];
            $yas = $r['yas'] === null ? null : (int) $r['yas'];
            $yillar[] = ['n' => $n, 'bas' => $bas, 'son' => $son, 'yas' => $yas, 'gun' => (int) $r['izin'], 'neden' => self::yilGunu($n, $yas, $yeralti)['neden']];
        }
        $sonraki = null;
        if (($c['sonrakiYil'] ?? null) !== null) {
            $sb = self::trTarih($c['sonrakiBas'] ?? null);
            $ss = self::trTarih($c['sonrakiSon'] ?? null);
            if (!is_float($c['sonrakiYil']) || !is_float($c['sonrakiGun'] ?? null) || $sb === null || $ss === null) {
                return null;
            }
            $sonraki = ['n' => (int) $c['sonrakiYil'], 'gun' => (int) $c['sonrakiGun'], 'bas' => $sb, 'son' => $ss];
        }
        $m = (int) $c['buYil'];
        return [
            'sure' => ['yil' => (int) $c['sureYil'], 'ay' => (int) $c['sureAy'], 'gun' => (int) $c['sureGun'], 'aylar' => (int) $c['sureAylar'], 'gunToplam' => (int) $c['sureGunToplam']],
            'tamYil' => (int) $c['sureYil'],
            'yillar' => $yillar,
            'toplam' => (int) $c['toplam'],
            'kullanilan' => $kullanilan,
            'kalan' => $c['kalan'],
            'buYil' => ['n' => $m, 'gun' => (int) $c['buYilGun'], 'son' => $buSon,
                'neden' => self::yilGunu($m, $c['buYilYas'] === null ? null : (int) $c['buYilYas'], $yeralti)['neden'], 'doldu' => $c['doldu']],
            'sonraki' => $sonraki,
            'yasKurali' => $dogum !== null,
        ];
    }

    /**
     * plan() formül yolu: izin başlangıç yılı ve sonraki yılın tatilleri liste girdisi; tatil listesi (döküm) formülün gün
     * satırlarından, adlarıyla kodda kurulur. Dönüş plan() ile aynı biçimde.
     * @param array<int, array{ramazan?: string, kurban?: string}> $bayramlar
     */
    private static function formulPlan(\DateTimeImmutable $bas, int $gun, int $calisma, bool $cumartesiSay, array $bayramlar): ?array
    {
        $y0 = (int) $bas->format('Y');
        $yillar = [$y0 => Isgunu::tatiller($y0, $bayramlar), $y0 + 1 => Isgunu::tatiller($y0 + 1, $bayramlar)];
        $liste = [];
        foreach ($yillar as $t) {
            foreach ($t as $tarih => $h) {
                $liste[] = ['tarih' => $tarih, 'deger' => (float) $h[1]];
            }
        }
        $c = Arac::calistir('yillikizin', self::formulGirdi([
            'islem' => 'plan', 'bas' => $bas->format('Y-m-d'), 'gun' => (float) $gun, 'calisma' => (float) $calisma, 'cumartesi' => $cumartesiSay ? 1.0 : 0.0,
            'tatiller' => $liste,
        ]));
        if ($c === null || !(($c['izinGunleri'] ?? null) instanceof Plan) || !(($c['donusGunleri'] ?? null) instanceof Plan)) {
            return null;
        }
        foreach (['takvim', 'pazar', 'cumartesi', 'tatil'] as $k) {
            if (!is_float($c[$k] ?? null)) {
                return null;
            }
        }
        $fiili = self::trTarih($c['fiiliBas'] ?? null);
        $bitis = self::trTarih($c['bitis'] ?? null);
        $donusD = is_string($c['donus'] ?? null) ? \DateTimeImmutable::createFromFormat('!Y-m-d', $c['donus'], new \DateTimeZone('UTC')) : false;
        if ($fiili === null || $bitis === null || $donusD === false) {
            return null;
        }
        $satir = static function (array $r) use ($yillar): ?array {
            $t = is_string($r['tarih'] ?? null) ? $r['tarih'] : '';
            $h = $yillar[(int) substr($t, 0, 4)][$t] ?? null;
            $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $t, new \DateTimeZone('UTC'));
            return $h === null || $d === false ? null : ['tarih' => $d->format('d.m.Y'), 'gun' => self::GUNLER[(int) $d->format('N')], 'ad' => $h[0]];
        };
        $dokum = [];
        foreach ($c['izinGunleri']->satirlar as $r) {
            if (!is_float($r['tatil'] ?? null) || $r['tatil'] < 0) {
                continue;
            }
            $x = $satir($r);
            if ($x === null || !is_float($r['atlanan'] ?? null) || !is_float($r['sayilan'] ?? null)) {
                return null;
            }
            $etki = match ((int) $r['atlanan']) {
                1 => 'Hafta tatiline denk geliyor',
                2 => 'Cumartesiye denk geliyor',
                3 => 'İzinden sayılmadı, izin uzadı',
                default => 'İzin günü sayıldı (yarım gün tatil)',
            };
            $dokum[] = $x + ['etki' => $r['sayilan'] == 0 && $r['atlanan'] != 0 ? 'İzin başlamadan önce' : $etki];
        }
        foreach ($c['donusGunleri']->satirlar as $r) {
            if (!is_float($r['tatil'] ?? null) || $r['tatil'] < 0) {
                continue;
            }
            $x = $satir($r);
            if ($x === null || !is_bool($r['calisilir'] ?? null)) {
                return null;
            }
            $dokum[] = $x + ['etki' => $r['calisilir'] ? 'İşe dönüş günü (yarım gün tatil)' : 'İzin bitiminden sonra; işe dönüş ertelendi'];
        }
        $eksik = [];
        for ($y = $y0; $y <= (int) $donusD->format('Y'); $y++) {
            if (empty($bayramlar[$y]['ramazan']) || empty($bayramlar[$y]['kurban'])) {
                $eksik[] = $y;
            }
        }
        return [
            'fiiliBas' => $fiili,
            'bitis' => $bitis,
            'donus' => $donusD->format('d.m.Y'),
            'donusGun' => self::GUNLER[(int) $donusD->format('N')],
            'takvim' => (int) $c['takvim'],
            'pazar' => (int) $c['pazar'],
            'cumartesi' => (int) $c['cumartesi'],
            'tatil' => (int) $c['tatil'],
            'liste' => $dokum,
            'eksikYillar' => $eksik,
        ];
    }

    /**
     * Kullanılmayan izin ücreti: Kidem\Calculator::hesapla'nın izin kalemi (ihbar hakkı doğmayan neden seçilerek yalnız izin hesaplanır).
     * Prim günü (0–30) çıkış ayının SGK sınırını belirler (gün × günlük üst sınır); verilmezse 30 (tam ay = aylık tavan).
     * @return array{gun: float, gunluk: float, brut: float, sgkTavan: float, sgkGun: float, sgkSinir: float, sgkMatrah: float, sgkTavanUygulandi: bool, sgk: float,
     *               matrah: float, gv: float, damga: float, net: float}
     * @throws \InvalidArgumentException
     */
    public static function ucret(float $brut, float $gun, float $kum, float $sgkAy, \DateTimeImmutable $tarih, ?float $sgkGun = null): array
    {
        // Brüt ücret denetimi Kidem::hesapla'dadır; ücret geçerliyken gün 0 veya negatifse ayrıca uyarılır.
        if ($brut > 0 && !($gun > 0)) {
            throw new \InvalidArgumentException('Kullanılmayan izin gününü girin (0\'dan büyük olmalı).');
        }
        $r = Kidem::hesapla([
            'giris' => $tarih, 'cikis' => $tarih, 'brut' => $brut, 'neden' => 'istifa', 'ek' => true,
            'izin' => $gun, 'kum' => $kum, 'sgkAy' => $sgkAy, 'sgkGun' => $sgkGun ?? 30.0,
        ]);
        return $r['izin'] + ['gunluk' => Num::round2($brut / 30)];
    }

    /**
     * Sorgu parametrelerini (JS kapalıyken POST formu ya da paylaşılan bağlantı) okur ve seçilen hesabı yapar.
     * @param array<string, mixed> $q
     * @param array<int, array{ramazan?: string, kurban?: string}> $bayramlar
     * @return array{in: array<string, mixed>, islem: string, sonuc: ?array, hata: ?string, hataAlan: string[], girdi: bool}
     */
    public static function sorgu(array $q, \DateTimeImmutable $today, array $bayramlar): array
    {
        $str = static fn (string $k, string $def = ''): string => is_string($q[$k] ?? null) ? mb_substr(trim($q[$k]), 0, 40) : $def;
        $alanlar = ['islem', 'giris', 'hesap', 'dogum', 'kullanilan', 'bas', 'gun', 'brut', 'izinGun', 'kum', 'sgkAy', 'sgkGun'];
        $girdi = false;
        foreach ($alanlar as $k) {
            $girdi = $girdi || array_key_exists($k, $q);
        }
        $bugun = $today->format('Y-m-d');
        $in = [
            'islem' => $str('islem', 'hak'),
            'giris' => $str('giris'),
            'hesap' => $str('hesap', $bugun),
            'dogum' => $str('dogum'),
            'yeralti' => $str('yeralti') === '1',
            'kullanilan' => $str('kullanilan'),
            'bas' => $str('bas'),
            'gun' => $str('gun'),
            'calisma' => $str('calisma', '5'),
            'cumartesi' => $str('cumartesi') === '1',
            'brut' => $str('brut'),
            'izinGun' => $str('izinGun'),
            'kum' => $str('kum'),
            'sgkAy' => $str('sgkAy'),
            'sgkGun' => $str('sgkGun'),
        ];
        $sonuc = null;
        $hata = null;
        $alan = null;
        if ($girdi) {
            try {
                $sonuc = self::hesapGirdi($in, $today, $bayramlar);
            } catch (\InvalidArgumentException $e) {
                $hata = $e->getMessage();
                // Formül doğrulaması hatalı alanı "alan" anahtarıyla bildirir (mesaj panelden değişse de doğru alan işaretlenir).
                // (Ücret hesabı kıdem aracının formülüyle yapılır; onun alan adları bu formun alanları değildir.)
                $alan = $e instanceof DogrulamaHatasi && $e->alan !== null && $in['islem'] !== 'ucret' ? explode(',', $e->alan) : null;
            }
        }
        return ['in' => $in, 'islem' => isset(self::ISLEMLER[$in['islem']]) ? $in['islem'] : 'hak', 'sonuc' => $sonuc, 'hata' => $hata,
            'hataAlan' => $alan ?? self::hataAlan($hata), 'girdi' => $girdi];
    }

    /** Hata mesajından hatalı alan adları (HATA_MAP). */
    public static function hataAlan(?string $hata): array
    {
        foreach ($hata !== null ? self::HATA_MAP : [] as $k => $a) {
            if (str_starts_with($hata, $k)) {
                return $a;
            }
        }
        return [];
    }

    /**
     * Ham form değerlerinden seçilen hesabı yapar (doğrulama sırası görünüm betiğiyle aynı).
     * @param array<string, mixed> $in
     * @param array<int, array{ramazan?: string, kurban?: string}> $bayramlar
     * @throws \InvalidArgumentException
     */
    public static function hesapGirdi(array $in, \DateTimeImmutable $today, array $bayramlar): array
    {
        $sayi = static function (string $v, string $mesaj): ?float {
            $n = Num::parse($v);
            if ($n !== null && !is_finite($n)) {
                throw new \InvalidArgumentException($mesaj);
            }
            return $n;
        };
        switch ($in['islem']) {
            case 'hak':
                $giris = self::tarih($in['giris']);
                if ($giris === null) {
                    throw new \InvalidArgumentException('İşe giriş tarihini seçin.');
                }
                $hesap = self::tarih($in['hesap']);
                if ($hesap === null) {
                    throw new \InvalidArgumentException('Hesap tarihini seçin.');
                }
                $dogum = null;
                if ($in['dogum'] !== '') {
                    $dogum = self::tarih($in['dogum']);
                    if ($dogum === null) {
                        throw new \InvalidArgumentException('Doğum tarihini geçerli biçimde seçin ya da boş bırakın.');
                    }
                }
                $kul = $sayi($in['kullanilan'], 'Kullanılan izin gününü yalnızca rakamla girin (ör. 14 ya da 2,5).');
                return self::hak($giris, $hesap, $dogum, (bool) $in['yeralti'], $kul);
            case 'plan':
                $bas = self::tarih($in['bas']);
                if ($bas === null) {
                    throw new \InvalidArgumentException('İzin başlangıç tarihini seçin.');
                }
                if (!preg_match('/^\d{1,3}$/', (string) $in['gun'])) {
                    throw new \InvalidArgumentException('İzin gün sayısı 1 ile ' . self::AZAMI_PLAN_GUN . ' arasında tam sayı olmalıdır.');
                }
                if (!in_array($in['calisma'], ['5', '6'], true)) {
                    throw new \InvalidArgumentException('Haftalık çalışma gününü seçin: 6 gün ya da 5 gün.');
                }
                return self::plan($bas, (int) $in['gun'], (int) $in['calisma'], (bool) $in['cumartesi'], $bayramlar);
            case 'ucret':
                $brut = $sayi($in['brut'], 'Aylık brüt ücreti yalnızca rakam ve ondalık için virgülle girin (ör. 45.000,00).');
                $gun = $sayi($in['izinGun'], 'Kullanılmayan izin gününü yalnızca rakamla girin (ör. 12 ya da 12,5).');
                $kum = $sayi($in['kum'], 'Kümülatif GV matrahını yalnızca rakam ve ondalık için virgülle girin (ör. 344.250,00).');
                $sgkAy = $sayi($in['sgkAy'], 'Çıkış ayının SGK matrahını yalnızca rakam ve ondalık için virgülle girin (ör. 45.000,00).');
                $sgkGun = $sayi($in['sgkGun'] ?? '', 'Çıkış ayının prim gününü yalnızca rakamla girin (ör. 30).');
                if ($brut === null || !($brut > 0)) {
                    throw new \InvalidArgumentException('Aylık brüt ücreti girin (0\'dan büyük olmalı).');
                }
                if ($gun === null) {
                    throw new \InvalidArgumentException('Kullanılmayan izin gününü girin (0\'dan büyük olmalı).');
                }
                return self::ucret($brut, $gun, $kum ?? 0.0, $sgkAy ?? 0.0, $today, $sgkGun);
            default:
                throw new \InvalidArgumentException('Hesap türünü seçin: hak edilen izin, izin planı ya da kullanılmayan izin ücreti.');
        }
    }
}
