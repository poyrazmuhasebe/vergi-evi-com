<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Ortak vergi / bordro parametreleri ve formülleri. Değerler Site Ayarları → Yıllık Parametreler'den
 * (settings tablosu, sgroup='parametreler') okunur; ayar yoksa aşağıdaki 2026 varsayılanları kullanılır.
 *
 * Tarife biçimi (JSON): [[dilim_üst_sınırı, oran_yüzde], ..., [null, oran_yüzde]]
 */
final class Tax
{
    public const DEFAULTS = [
        'gv_tarife_ucret' => '[[190000,15],[400000,20],[1500000,27],[5300000,35],[null,40]]',
        'gv_tarife_diger' => '[[190000,15],[400000,20],[1000000,27],[5300000,35],[null,40]]',
        'asgari_ucret_brut' => '33030',
        'sgk_isci_orani' => '14',
        'issizlik_isci_orani' => '1',
        'sgk_isveren_orani' => '21.75',
        'sgk_isveren_tesvik_puani' => '5',
        'sgk_tesvik_imalat' => '5',
        'sgk_tesvik_diger' => '2',
        'issizlik_isveren_orani' => '2',
        'sgk_tavan_katsayi' => '9',
        'damga_ucret_binde' => '7.59',
        'kidem_tavani_1' => '64948.77',
        'kidem_tavani_2' => '73729.87',
        'kidem_tavani_2_baslangic' => '2026-07-01',
        // 27.11.2026'dan itibaren aylık %3,2 (12028 s. CK, RG 27.11.2026/33443). Yalnız settings satırı yoksa kullanılır; kurulu sitede
        // 2026 temel değeri (3.7) Site Ayarları'nda, 3.2 Parametre dönemlerinde (0049) durur.
        'gecikme_zammi_aylik' => '3.2',
        'stopaj_smm' => '20',
        'stopaj_kira' => '20',
        'kdv_genel' => '20',
        'parametre_yili' => '2026',
        // Kredi vergileri (faiz tutarı üzerinden; KKDF: 88/12944 s. Karar, BSMV: 6802 s.K. md. 28, 7345 s. CK)
        'kkdf_tuketici' => '15',
        'bsmv_tuketici' => '15',
        'kkdf_konut' => '0',
        'bsmv_konut' => '0',
        'kkdf_ticari' => '0',
        'bsmv_ticari' => '5',
        'kdv_oranlari' => '1,10,20',
    ];

    /**
     * Eski (araca özgü) anahtar → ortak anahtar. Eski anahtarla yapılan Tax::get çağrıları ortak anahtarın değerini döndürür
     * (ör. Tax::get('kredi_bsmv_tuketici') === Tax::get('bsmv_tuketici')); migration 0024 eski değerleri ortak anahtara taşır.
     */
    public const ALIASES = [
        'kredi_kkdf_tuketici' => 'kkdf_tuketici',
        'kredi_bsmv_tuketici' => 'bsmv_tuketici',
        'kredi_kkdf_ticari' => 'kkdf_ticari',
        'kredi_bsmv_ticari' => 'bsmv_ticari',
        'erkenkapama_kkdf' => 'kkdf_tuketici',
        'erkenkapama_bsmv' => 'bsmv_tuketici',
    ];

    /** Ortak anahtarın henüz kaydı yoksa (migration uygulanmadan önce) bakılacak eski anahtarlar, öncelik sırasıyla. */
    private const LEGACY = [
        'kkdf_tuketici' => ['kredi_kkdf_tuketici', 'erkenkapama_kkdf'],
        'bsmv_tuketici' => ['kredi_bsmv_tuketici', 'erkenkapama_bsmv'],
        'kkdf_ticari' => ['kredi_kkdf_ticari'],
        'bsmv_ticari' => ['kredi_bsmv_ticari'],
    ];

    /** Kredi türleri (kreditVergileri). */
    public const KREDI_TURLERI = ['tuketici', 'konut', 'ticari'];

    /** Hesapta kullanılan tarih (dönem seçimi). null = bugün. */
    private static ?\DateTimeImmutable $date = null;
    /** @var array<string, array<int, array{0:string,1:string}>>|null yayındaki dönemli değerler: anahtar => [[valid_from, değer], ...] (artan) */
    private static ?array $overrides = null;

    /**
     * Parametre değeri: seçili dönem tarihinde yürürlükte olan YAYINDAKİ dönemli değer (param_values), yoksa
     * Site Ayarları'ndaki temel değer, o da yoksa kod varsayılanı. Araçlara özgü parametreler de buradan okunmalıdır.
     */
    public static function get(string $key, string $default = ''): string
    {
        return self::getAt($key, self::date(), $default);
    }

    /**
     * Belirli bir tarihte yürürlükteki değer (seçili dönemden bağımsız). Olay tarihine bağlı parametreler için
     * (ör. kıdem tavanı işten çıkış tarihine göre) kullanılır.
     *
     * Kural: temel yıldan (parametre_yili) ÖNCE başlayan dönemli kayıtlar yalnızca temel yıl başından önceki tarihler
     * için geçerlidir; temel yılın 1 Ocak'ından itibaren Site Ayarları'ndaki temel değer onların önüne geçer. Böylece
     * geçmiş yıl kaydı (ör. 2025-01-01) temel yılı etkilemez ve koruyucu kayda gerek kalmaz; temel yıl ilerlediğinde
     * (ör. 2027) eski yılın dönemli kaydı da kendiliğinden geride kalır. Temel yıl başında veya sonrasında başlayan
     * kayıtlar, yürürlük tarihlerinden itibaren temel değerin önüne geçer.
     */
    public static function getAt(string $key, \DateTimeInterface $at, string $default = ''): string
    {
        $key = self::ALIASES[$key] ?? $key;
        if (isset(self::$varsayim[$key])) {
            return self::$varsayim[$key];
        }
        if (self::$iz !== null && self::$tasima === 0) {
            self::$iz[$key] = true;
        }
        $v = self::resolve($key, $at);
        if ($v !== null) {
            return $v;
        }
        // Ortak anahtarın kaydı yok (migration 0024 öncesi): eski anahtarlar; panelde varsayılandan farklı girilmiş değer öncelikli (0024 ile aynı kural).
        $first = null;
        foreach (self::LEGACY[$key] ?? [] as $old) {
            $v = self::resolve($old, $at);
            if ($v !== null && $v !== self::DEFAULTS[$key]) {
                return $v;
            }
            $first ??= $v;
        }
        return $first ?? self::DEFAULTS[$key] ?? self::metaDefault($key) ?? $default;
    }

    /** @var array<string, string> varsayimla() çalışırken geçerli değerler; dışında her zaman boş */
    private static array $varsayim = [];

    /**
     * $fn'i verilen günün parametreleriyle, $degerler'deki anahtarlar verilen değerdeymiş gibi çalıştırır; sonunda (istisnada da) önceki
     * hâle döner. Açıklanmış ama yayına alınmamış tutarın tablosunu aracın kendi hesap sınıfıyla üretmek içindir (YeniYil::bekleyenle):
     * değer hiçbir yere kaydedilmez, dönem listesi (periods) ve araçların dönem seçimi değişmez.
     * @param array<string, string> $degerler parametre => değer
     */
    public static function varsayimla(array $degerler, \DateTimeImmutable $gun, callable $fn): mixed
    {
        [$eski, $tarih, $secili] = [self::$varsayim, self::$date, self::$selected];
        self::$varsayim = $degerler + $eski;
        self::setDate($gun);
        try {
            return $fn();
        } finally {
            [self::$varsayim, self::$date, self::$selected] = [$eski, $tarih, $secili];
        }
    }

    /** @var array<string, true>|null çalışma anı izi (izle): okunan parametre anahtarları; null = iz kapalı */
    private static ?array $iz = null;
    /** > 0 iken okumalar ize yazılmaz: clientParams'ın her sayfaya taşıdığı ortak paket "kullanım" sayılmaz. */
    private static int $tasima = 0;

    /**
     * Çalışma anı izi: $fn çalışırken get/getAt ile okunan parametre anahtarları $anahtarlar'a yazılır (istisnada da). Statik taramanın
     * göremediği dinamik anahtarları ('emeklizam_tufe_' . $yariYil vb.) yakalar; otomatik güncellemenin etki eşlemesi (hangi parametre
     * hangi aracı etkiler) gölge dumanında böyle üretilir. İç içe kullanılabilir (iç iz dışa da eklenir). clientParams'ın ortak paketi
     * (Tax::DEFAULTS anahtarları, tarifeler, kıdem tablosu) "taşıma" sayılır ve ize girmez — yoksa her araç her parametreyi kullanır görünürdü.
     * @param string[]|null $anahtarlar
     */
    public static function izle(callable $fn, ?array &$anahtarlar = null): mixed
    {
        $dis = self::$iz;
        self::$iz = [];
        try {
            return $fn();
        } finally {
            $ic = self::$iz ?? [];
            $anahtarlar = array_keys($ic);
            sort($anahtarlar);
            self::$iz = $dis === null ? null : $dis + $ic;
        }
    }

    /** @var array<string, string>|null araç meta.php 'settings' varsayılanları (anahtar => değer) */
    private static ?array $metaDefaults = null;

    /**
     * Araç meta.php 'settings' listesinde tanımlı parametrenin kod varsayılanı (settings satırı henüz eklenmemiş kurulum:
     * kod eşitlemesi / migration öncesi). Böylece formüldeki `param.x` ve aracın kodu satır yokken de aynı değeri okur.
     */
    public static function metaDefault(string $key): ?string
    {
        if (self::$metaDefaults === null) {
            self::$metaDefaults = [];
            foreach (glob(APP_PATH . '/tools/*/meta.php') ?: [] as $f) {
                $m = require $f;
                foreach ((array) (is_array($m) ? ($m['settings'] ?? []) : []) as $st) {
                    if (is_array($st) && isset($st[0], $st[1]) && is_scalar($st[1])) {
                        self::$metaDefaults[(string) $st[0]] ??= (string) $st[1];
                    }
                }
            }
        }
        return self::$metaDefaults[$key] ?? null;
    }

    /**
     * Anahtarın değer zaman çizelgesi: [[başlangıç YYYY-AA-GG, değer], …] (artan). İlk satırın başlangıcı '0000-01-01'dir.
     * Değişim noktaları yayındaki dönemli kayıtların ve temel yıl başının tarihleridir; her noktanın değeri getAt ile bulunur
     * (temel yıl kuralı dahil), ardışık aynı değerler birleştirilir. Gün gün oran değişen hesaplar (ör. vergi tecil faizi) kullanır.
     * @return array<int, array{0:string,1:string}>
     */
    public static function timeline(string $key, string $default = ''): array
    {
        $key = self::ALIASES[$key] ?? $key;
        $points = ['0000-01-01', sprintf('%04d-01-01', self::baseYear())];
        foreach (self::overrides()[$key] ?? [] as [$from]) {
            $points[] = $from;
        }
        $points = array_values(array_unique($points));
        sort($points);
        $out = [];
        foreach ($points as $p) {
            $v = self::getAt($key, new \DateTimeImmutable($p === '0000-01-01' ? '0001-01-01' : $p), $default);
            if ($out === [] || $out[count($out) - 1][1] !== $v) {
                $out[] = [$p, $v];
            }
        }
        return $out;
    }

    /** Anahtarın tarihteki yayındaki dönemli değeri ya da Site Ayarları değeri; ikisi de yoksa (veya boşsa) null. */
    private static function resolve(string $key, \DateTimeInterface $at): ?string
    {
        $date = $at->format('Y-m-d');
        $baseStart = sprintf('%04d-01-01', self::baseYear());
        $value = null;
        foreach (self::overrides()[$key] ?? [] as [$from, $v]) {
            if ($from <= $date && ($from >= $baseStart || $date < $baseStart)) {
                $value = $v;
            }
        }
        if ($value !== null && $value !== '') {
            return $value;
        }
        $s = Settings::get($key);
        return $s !== '' ? $s : null;
    }

    /** Anahtarın verilen yıl içinde yürürlüğe giren YAYINDAKİ dönemli değeri var mı? (Temel yıl her zaman var sayılır.) */
    public static function hasValueInYear(string $key, int $year): bool
    {
        $key = self::ALIASES[$key] ?? $key;
        if ($year === self::baseYear()) {
            return true;
        }
        foreach (self::overrides()[$key] ?? [] as [$from]) {
            if ((int) substr($from, 0, 4) === $year) {
                return true;
            }
        }
        return false;
    }

    /** Anahtarın tam $gun (YYYY-AA-GG) tarihinde başlayan yayındaki dönemli kaydı var mı? Bellekteki dönem listesinden okunur. */
    public static function kayitVar(string $key, string $gun): bool
    {
        foreach (self::overrides()[self::ALIASES[$key] ?? $key] ?? [] as [$from]) {
            if ($from === $gun) {
                return true;
            }
        }
        return false;
    }

    /** @return array<string, array<int, array{0:string,1:string}>> */
    private static function overrides(): array
    {
        if (self::$overrides !== null) {
            return self::$overrides;
        }
        self::$overrides = Cache::remember('param_values', 3600, static function (): array {
            try {
                $rows = Database::instance()->fetchAll("SELECT skey, valid_from, svalue FROM param_values WHERE status = 'yayinda' ORDER BY valid_from");
            } catch (\Throwable) {
                return []; // tablo henüz yok (veritabanı güncellemesi bekleniyor)
            }
            $out = [];
            foreach ($rows as $r) {
                $out[$r['skey']][] = [substr((string) $r['valid_from'], 0, 10), (string) $r['svalue']];
            }
            return $out;
        });
        return self::$overrides;
    }

    /** Dönemli değerler değiştiğinde (yönetim paneli) önbelleği temizler. */
    public static function flush(): void
    {
        self::$overrides = null;
        Cache::forget('param_values');
    }

    public static function date(): \DateTimeImmutable
    {
        return self::$date ?? Saat::bugun();
    }

    /** Temel değerlerin yılı (Site Ayarları → parametre_yili). */
    public static function baseYear(): int
    {
        return (int) Settings::get('parametre_yili', self::DEFAULTS['parametre_yili']);
    }

    /**
     * Seçilebilir dönemler (yıllar): temel yıl + yayındaki dönemli değerlerin yılları.
     * @return int[]
     */
    public static function periods(): array
    {
        $years = [self::baseYear()];
        foreach (self::overrides() as $rows) {
            foreach ($rows as [$from]) {
                $years[] = (int) substr($from, 0, 4);
            }
        }
        $years = array_values(array_unique(array_filter($years, static fn ($y) => $y >= self::baseYear() && $y <= 2100)));
        sort($years);
        return $years;
    }

    /**
     * Bugüne göre varsayılan dönem: bugünün yılı listedeyse o, değilse listedeki en yakın geçmiş yıl. $buYil verilirse bugünün yılı
     * yerine o kullanılır (başlık yılının yıl dönümü davranışı sistem saatine dokunmadan sınanabilsin).
     */
    public static function defaultPeriod(?int $buYil = null): int
    {
        $now = $buYil ?? Saat::yil();
        $pick = self::periods()[0];
        foreach (self::periods() as $y) {
            if ($y <= $now) {
                $pick = $y;
            }
        }
        return $pick;
    }

    /** Açıkça seçilmiş dönem yılı (?donem= ya da setDate); seçim yoksa null. */
    public static function selectedPeriod(): ?int
    {
        return self::$selected;
    }

    /** Seçili dönem yılı (seçim yoksa varsayılan dönem). */
    public static function period(): int
    {
        return self::$selected ?? self::defaultPeriod();
    }

    /**
     * Dönem seçimi (ör. ?donem=2027). Geçersiz/bilinmeyen yıl yok sayılır.
     * İçinde bulunulan yıl → bugün; ileri yıl → 1 Ocak; geçmiş yıl → 31 Aralık itibarıyla yürürlükteki değerler.
     */
    public static function setPeriod(mixed $year): void
    {
        self::$date = null;
        self::$selected = null;
        if ((!is_string($year) && !is_int($year)) || !preg_match('/^\d{4}$/', (string) $year)) {
            return;
        }
        $y = (int) $year;
        if (!in_array($y, self::periods(), true)) {
            return;
        }
        $now = Saat::yil();
        self::$selected = $y;
        self::$date = match (true) {
            $y === $now => null,
            $y > $now => new \DateTimeImmutable($y . '-01-01'),
            default => new \DateTimeImmutable($y . '-12-31'),
        };
    }

    private static ?int $selected = null;

    /** Belirli bir tarih için hesap (testler ve tarih girdili araçlar). null = bugün. */
    public static function setDate(?\DateTimeImmutable $date): void
    {
        self::$date = $date;
        self::$selected = $date ? (int) $date->format('Y') : null;
    }

    /**
     * Formüle taşınmış yasal sabit / oran parametresi (seçili dönem): sayı değilse kod varsayılanı. Formüldeki `param.x` ile aynı
     * değeri okur (aralık sınırlaması yapılmaz; formül = kod eşitliği). "17,5" ve "17.5" kabul edilir.
     */
    public static function sayiParam(string $key, float $default): float
    {
        $v = str_replace(',', '.', trim(self::get($key)));
        return is_numeric($v) && is_finite((float) $v) ? (float) $v : $default;
    }

    public static function float(string $key): float
    {
        return (float) str_replace(',', '.', self::get($key));
    }

    /** @return array<int, array{0:?float,1:float}> */
    public static function tariff(string $type = 'ucret'): array
    {
        $raw = self::get($type === 'ucret' ? 'gv_tarife_ucret' : 'gv_tarife_diger');
        $t = json_decode($raw, true);
        if (!is_array($t) || $t === []) {
            $t = json_decode(self::DEFAULTS[$type === 'ucret' ? 'gv_tarife_ucret' : 'gv_tarife_diger'], true);
        }
        return array_map(static fn ($r) => [$r[0] === null ? null : (float) $r[0], (float) $r[1]], $t);
    }

    /** Artan oranlı tarifeye göre toplam gelir vergisi (GVK 103). */
    public static function incomeTax(float $matrah, string $type = 'ucret'): float
    {
        if ($matrah <= 0) {
            return 0.0;
        }
        $tax = 0.0;
        $prev = 0.0;
        foreach (self::tariff($type) as [$limit, $rate]) {
            $upper = $limit === null ? $matrah : min($matrah, $limit);
            if ($upper > $prev) {
                $tax += ($upper - $prev) * $rate / 100;
            }
            if ($limit === null || $matrah <= $limit) {
                break;
            }
            $prev = $limit;
        }
        return $tax;
    }

    /**
     * Dilim dilim döküm: her dilime düşen matrah ve vergi.
     * @return array<int, array{alt: float, ust: ?float, oran: float, matrah: float, vergi: float}>
     */
    public static function tariffBreakdown(float $matrah, string $type = 'ucret'): array
    {
        $out = [];
        $prev = 0.0;
        foreach (self::tariff($type) as [$limit, $rate]) {
            $upper = $limit === null ? max($matrah, $prev) : $limit;
            $part = max(0.0, min($matrah, $upper) - $prev);
            $out[] = ['alt' => $prev, 'ust' => $limit, 'oran' => $rate, 'matrah' => $part, 'vergi' => $part * $rate / 100];
            if ($limit === null) {
                break;
            }
            $prev = $limit;
        }
        return $out;
    }

    /** Kümülatif matrahı olan bir ay için vergi: tarife(kümülatif + bu ay) − tarife(kümülatif). */
    public static function incomeTaxCumulative(float $cumulativeBefore, float $matrah, string $type = 'ucret'): float
    {
        return self::incomeTax($cumulativeBefore + $matrah, $type) - self::incomeTax($cumulativeBefore, $type);
    }

    /** Ücretlerde damga vergisi (binde 7,59). */
    public static function stampOnWage(float $brut): float
    {
        return $brut * self::float('damga_ucret_binde') / 1000;
    }

    /**
     * Kredi türüne göre faiz üzerinden alınan KKDF ve BSMV oranları (%): tuketici (ihtiyaç, taşıt), konut, ticari (TL).
     * Ortak anahtarlar kkdf_<tür>, bsmv_<tür>. "17.5" (nokta + en çok 2 hane) ondalık, diğerleri Türkçe sayı olarak okunur;
     * 0–100 dışı ya da bozuk değerde kod varsayılanı. İstemci karşılığı: Calc.kredi(tur).
     * @return array{kkdf: float, bsmv: float}
     */
    public static function kreditVergileri(string $tur): array
    {
        if (!in_array($tur, self::KREDI_TURLERI, true)) {
            throw new \InvalidArgumentException('Bilinmeyen kredi türü: ' . $tur);
        }
        $out = [];
        foreach (['kkdf', 'bsmv'] as $v) {
            $key = $v . '_' . $tur;
            $out[$v] = self::percent(self::get($key), (float) self::DEFAULTS[$key]);
        }
        return $out;
    }

    /** Yüzde parametresi: "17.5" ondalık, "17,5" / "1.250" Türkçe sayı; 0–100 dışı veya bozuksa $fallback. */
    private static function percent(string $raw, float $fallback): float
    {
        $raw = trim($raw);
        $v = preg_match('/^\d+\.\d{1,2}$/', $raw) ? (float) $raw : Num::parse($raw);
        return $v !== null && is_finite($v) && $v >= 0 && $v <= 100 ? $v : $fallback;
    }

    /**
     * Geçerli KDV oranları (%; artan, tekrarsız), parametre kdv_oranlari ("1,10,20"; ayırıcı virgül, noktalı virgül veya boşluk).
     * Bozuk/boşsa kod varsayılanı. 0 (istisna) listede yoktur; gerekiyorsa araç ekler. İstemci karşılığı: Calc.kdvOranlari().
     * @return int[]|float[]
     */
    public static function kdvOranlari(): array
    {
        $parse = static function (string $s): array {
            $out = [];
            foreach (preg_split('/[\s,;]+/', trim($s), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $p) {
                if (!preg_match('/^\d{1,2}(\.\d{1,2})?$/', $p) || (float) $p <= 0) {
                    return [];
                }
                $f = (float) $p;
                $out[] = floor($f) === $f ? (int) $f : $f;
            }
            $out = array_values(array_unique($out, SORT_REGULAR));
            sort($out);
            return $out;
        };
        return $parse(self::get('kdv_oranlari')) ?: $parse(self::DEFAULTS['kdv_oranlari']);
    }

    public static function sgkCeiling(): float
    {
        return self::float('asgari_ucret_brut') * self::float('sgk_tavan_katsayi');
    }

    /** Tarih için geçerli kıdem tazminatı tavanı. */
    public static function severanceCeiling(\DateTimeInterface $date): float
    {
        // Tavan, seçili dönemden bağımsız olarak işten çıkış tarihinde yürürlükteki değerlerle belirlenir.
        // (Yıl içi ikinci dönem tavanı aynı yılın dönem kaydına kidem_tavani_2 + kidem_tavani_2_baslangic olarak girilir.)
        $num = static fn (string $k): float => (float) str_replace(',', '.', self::getAt($k, $date, self::DEFAULTS[$k] ?? ''));
        // Çıkış gününde en son başlamış tavan uygulanır. İkinci dönem tavanı başladıysa ve Ocak tavanından sonra başladıysa o geçerlidir;
        // yeni yılın Ocak tavanı girildiyse önceki yılın Temmuz tavanı onun gerisinde kalır. Sonraki yarıyılın tutarı henüz girilmemişse
        // (Ocak'ta yeni yıl, Temmuz'da ikinci dönem) en son bilinen tavan kullanılır; sonraki yıllara eski bir Temmuz tavanı taşınmaz.
        $start = self::getAt('kidem_tavani_2_baslangic', $date, self::DEFAULTS['kidem_tavani_2_baslangic']);
        // Yalnız başlangıç günü girilip ikinci dönem tutarı girilmemişse o başlangıç yok sayılır: tutar hangi yıla aitse o yılın başlangıcı
        // geçerlidir, yoksa Ocak tavanı 1 Temmuz'da önceki yılın Temmuz tavanına düşerdi.
        $tutarYili = substr(self::effectiveFrom('kidem_tavani_2', $date), 0, 4);
        if ($tutarYili !== '0000' && $tutarYili < substr($start, 0, 4)) {
            $start = self::getAt('kidem_tavani_2_baslangic', new \DateTimeImmutable($tutarYili . '-12-31'), self::DEFAULTS['kidem_tavani_2_baslangic']);
        }
        $second = $date->format('Y-m-d') >= $start && $start >= self::effectiveFrom('kidem_tavani_1', $date);
        return $second ? $num('kidem_tavani_2') : $num('kidem_tavani_1');
    }

    /**
     * Anahtarın $at gününde yürürlükteki değerinin başladığı gün (resolve ile aynı kural): yayındaki dönemli kaydın valid_from'u; değer
     * Site Ayarları'ndan geliyorsa temel yılın 1 Ocak'ı (temel yıldan önceki günlerde '0000-01-01').
     */
    private static function effectiveFrom(string $key, \DateTimeInterface $at): string
    {
        $date = $at->format('Y-m-d');
        $baseStart = sprintf('%04d-01-01', self::baseYear());
        $from = null;
        $value = null;
        foreach (self::overrides()[$key] ?? [] as [$f, $v]) {
            if ($f <= $date && ($f >= $baseStart || $date < $baseStart)) {
                $from = $f;
                $value = $v;
            }
        }
        if ($from !== null && $value !== '') {
            return $from;
        }
        return $date >= $baseStart ? $baseStart : '0000-01-01';
    }

    /**
     * Kıdem tavanının tarih aralıkları: [[başlangıç YYYY-AA-GG, tavan], …] (artan). severanceCeiling($t) = başlangıcı ≤ $t olan son satır;
     * ilk satır 1900-01-01. Geçmiş yılların dönem kayıtları dahil, seçili dönemden bağımsızdır. İstemcide Calc.severanceCeiling(iso).
     * @return array<int, array{0:string,1:float}>
     */
    public static function severanceTable(): array
    {
        $keys = ['kidem_tavani_1', 'kidem_tavani_2', 'kidem_tavani_2_baslangic'];
        $years = [self::baseYear(), ...self::periods()];
        $dates = ['1900-01-01'];
        foreach ($keys as $k) {
            foreach (self::overrides()[$k] ?? [] as [$from, $v]) {
                $years[] = (int) substr($from, 0, 4);
                $dates[] = $from;
                if ($k === 'kidem_tavani_2_baslangic' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
                    $dates[] = $v;
                }
            }
        }
        $dates[] = self::get('kidem_tavani_2_baslangic');
        $dates[] = (string) Settings::get('kidem_tavani_2_baslangic', self::DEFAULTS['kidem_tavani_2_baslangic']);
        for ($y = max(1900, min($years)); $y <= min(2100, max($years) + 1); $y++) {
            $dates[] = sprintf('%04d-01-01', $y);
        }
        $dates = array_values(array_unique(array_filter($dates, static fn ($d) => is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d))));
        sort($dates);
        $out = [];
        foreach ($dates as $d) {
            $v = self::severanceCeiling(new \DateTimeImmutable($d));
            if ($out === [] || $out[count($out) - 1][1] !== $v) {
                $out[] = [$d, $v];
            }
        }
        return $out;
    }

    /**
     * İstemci tarafına aktarılacak parametre paketi (calc-kit.js): seçili dönemin ortak parametreleri + istenen araç
     * parametreleri. Birden fazla dönem yayındaysa `_donemler` her dönemin paketini taşır; calc-kit `[name=donem]`
     * seçimine göre değiştirir.
     * @param string[] $extraKeys araca özgü parametre anahtarları (ör. ['kdvtevkifat_alt_sinir'])
     */
    public static function clientParams(array $extraKeys = []): array
    {
        // Kıdem tavanı tarih tablosu dönemden bağımsızdır; her pakete aynısı konur (calc-kit dönem değişince paketi değiştirir).
        // Ortak paket (DEFAULTS, tarifeler, kıdem tablosu) izde "taşıma" sayılır (Tax::izle); araca özgü $extraKeys kullanım sayılır.
        $kidemTavan = self::tasi(static fn (): array => self::severanceTable());
        $pack = static function () use ($extraKeys, $kidemTavan): array {
            $out = self::tasi(static function (): array {
                $o = [];
                foreach (array_keys(self::DEFAULTS) as $k) {
                    $o[$k] = self::get($k);
                }
                return $o;
            });
            foreach ($extraKeys as $k) {
                $out[$k] = self::get($k);
            }
            self::tasi(static function () use (&$out): void {
                $out['gv_tarife_ucret'] = self::tariff('ucret');
                $out['gv_tarife_diger'] = self::tariff('diger');
            });
            // Bu dönemin yılında yayındaki kaydı olan anahtarlar (temel yılda hepsi): yıl içi kurallar için (ör. kıdem tavanı)
            $y = self::period();
            // Bu paketin hesap tarihi (sunucuyla aynı kural; istemci kendi saatini kullanmaz)
            $out['_tarih'] = self::date()->format('Y-m-d');
            $out['_kidemTavan'] = $kidemTavan;
            $out['_kayitli'] = array_values(array_filter(array_keys($out), static fn ($k) => !str_starts_with((string) $k, '_') && self::hasValueInYear((string) $k, $y)));
            return $out;
        };
        $out = $pack();
        $out['_donem'] = self::period();
        $periods = self::periods();
        if (count($periods) > 1) {
            [$keepDate, $keepSel] = [self::$date, self::$selected];
            $all = [];
            foreach ($periods as $y) {
                self::setPeriod($y);
                $all[(string) $y] = $pack();
            }
            [self::$date, self::$selected] = [$keepDate, $keepSel];
            $out['_donemler'] = $all;
        }
        return $out;
    }

    /** $fn içindeki okumalar ize yazılmaz (ortak paket taşıması). */
    private static function tasi(callable $fn): mixed
    {
        self::$tasima++;
        try {
            return $fn();
        } finally {
            self::$tasima--;
        }
    }
}
