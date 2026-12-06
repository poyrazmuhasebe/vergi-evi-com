<?php
declare(strict_types=1);

namespace App\Core\Ziyaretci;

use App\Core\Config;
use App\Core\Database;

/**
 * Ziyaretçi kayıtlarının veritabanı tarafı (migration 0074; ziyaretçi v2 / Z2 dalga 1: migration 0082):
 *  - ziyaretci_kayitlari: istek ayrıntısı (IP, UA, yol, durum, cihaz, konum, kaynak alan adı, site içi önceki yol, dil, UA-ailesi,
 *    ziyaret kimliği, kanal, bot puanı/sınıfı, iç trafik bayrağı). Tam IP ve tam UA IP_TAM_GUN (7) gün sonra maskelenir (IPv4 son
 *    oktet 0, IPv6 /48; UA → UA-ailesi özeti; Depo::maskele, idempotent); satırlar SAKLAMA_GUN (30) gün sonra silinir.
 *  - ziyaretler: ziyaret (oturum) özeti, IP/UA İÇERMEZ; ZIYARET_SAKLAMA_GUN (400) gün. SAKLAMA_GUN (30) gün sonra kimlik özeti
 *    boşaltılır, bas/son saate yuvarlanır (süre ayrı 'sure' sütununda kalır; migration 0087) ve görüntülemesi olmayan ziyaretler
 *    silinir. Yedeğe girmez (Backup::DATA_EXCLUDED_TABLES).
 *  - ziyaretci_saatlik (saat × kova) ve ziyaretci_gunluk (gün × boyut × değer × kova): kimliği doğrudan belirlemeyen toplamlar,
 *    KALICI. IP/UA/kimlik içermez. Kova ("bot" sütunu): 0 insan, 1 bot, 2 şüpheli, 3 iç trafik (BotPuani::kova). "Ziyaretçi" o saatin/günün tekil özet
 *    SAYISIDIR. Sayfa boyutu günde en çok BOYUT_TAVAN değer tutar.
 * SAYIM TANIMI (H3/H4): "sayfa görüntüleme" yalnız GET ve durum < 400 olan satırdır (GORUNTULEME). POST (form/hesap gönderimi) ve
 * 4xx/5xx (404 avcıları, 429 hız sınırı) satır olarak kalır, "istek" boyutunda ayrı sayılır (goruntuleme / post / hata); "toplam",
 * saatlik, sayfa ve diğer boyutlar aynı tanımı kullandığı için kart toplamı ile tablo toplamı birbirini tutar. Tekil ziyaretçi =
 * görüntülemesi olan farklı günlük kimlik; kimlik-gün tek kovaya aittir (sınıf kimlik-gün düzeyinde), kovalar toplanabilir.
 * Toplamlar yalnız TAMAMLANMIŞ günler için üretilir; bugünün değerleri panelde aynı fonksiyonla (gunVerisi) ayrıntıdan hesaplanır ve
 * panel öncesinde bekleyen kuyruk (bu dakika dahil) aktarılır (aktar zorla) — bugün de bütün göstergeler aynı satırlardan gelir (H5).
 *
 * Büyüme tahmini (satır ≈ 300 bayt + 6 ikincil indeks ≈ 200 bayt → ~0,5 KB): günde 5.000 istek → ~2,5 MB/gün, 30 gün ~75 MB.
 * Günlük üst sınır GUNLUK_TAVAN satırı aşan istekler ayrıntıya yazılmaz. Tek IP bu tavanı dolduramasın diye IP başına sınır da
 * vardır (IP_DAKIKA_SINIR / IP_GUNLUK_SINIR): aşan istekler yalnız ziyaretci_asim sayacında toplanır (tam IP 7 gün sonra maskelenir,
 * sayaç 30 gün sonra silinir; IP'siz gün toplamı ziyaretci_gunluk'ta boyut 'asim' olarak kalır).
 * Saklama sınırları ZAMANA göre hesaplanır (gün başına yuvarlanmaz; denetim M3.3/m11): saatlik bakımla tam IP en çok 7 gün + 1 saat,
 * ayrıntı en çok 30 gün + 1 saat tutulur. Aktarım idempotenttir: işlenen kuyruk dosyasının özeti satırlarla aynı işlemde
 * ziyaretci_aktarilan'a yazılır, yarıda kalan aktarım aynı dosyayı ikinci kez yazmaz (denetim m5).
 * Eşzamanlılık: aktarım, geçmişi yeniden hesaplama ve maskeleme aynı süreç kilidini (storage/ziyaretci/.aktarim.kilit) kullanır.
 */
final class Depo
{
    public const TABLO = 'ziyaretci_kayitlari';
    public const ASIM = 'ziyaretci_asim';
    public const ZIYARET = 'ziyaretler';
    /** Tek IP'nin bir dakikada / bir günde ayrıntıya yazılan en çok satırı (fazlası yalnız ASIM sayacına). */
    public const IP_DAKIKA_SINIR = 60;
    public const IP_GUNLUK_SINIR = 3000;
    /** ziyaretci_gunluk.deger sütun uzunluğu; uzun değer kesilir + özet eklenir (kesilen iki yol aynı anahtara düşmesin). */
    public const DEGER_UZUNLUK = 190;
    public const SAATLIK = 'ziyaretci_saatlik';
    public const GUNLUK = 'ziyaretci_gunluk';
    public const SAKLAMA_GUN = 30;
    /** Tam IP ve tam UA bu kadar gün tutulur, sonra maskelenir (kullanıcı kararı 2, 2026-12-05). */
    public const IP_TAM_GUN = 7;
    public const ZIYARET_SAKLAMA_GUN = 400;
    public const GUNLUK_TAVAN = 400000;
    public const BOYUT_TAVAN = 300;
    /** Kuyruk dosyası bu kadar gün aktarılamazsa (veritabanı uzun süre yok) silinir: tam IP saklama süresi aşılmasın. */
    public const KUYRUK_EN_ESKI_GUN = 7;
    /** Sınıflama sürümü: settings.ziyaretci_siniflama_surum bundan küçükse geçmiş YENIDEN_GUN gün yeniden hesaplanmayı bekler. */
    public const SINIFLAMA_SURUM = 1;
    public const YENIDEN_GUN = 30;
    /**
     * Yeniden hesaplama bu kadar saattir bekliyorsa (ayarın updated_at'i) maskeleme yine yapılır, günlüğe ve panele uyarı düşer
     * (denetim M2: hesaplama hep başarısız olursa tam IP süresiz kalmasın).
     */
    public const YENIDEN_EN_COK_SAAT = 48;
    /** Aktarılmış kuyruk dosyası özetleri (idempotent aktarım; migration 0087). */
    public const AKTARILAN = 'ziyaretci_aktarilan';
    /**
     * Puanlamadaki "aynı ham UA çok IP'de" kümesi bu kadar saniye önbellekte tutulur (her dakika bütün günü taramasın; m4).
     * null: üretimde 3600, test kipinde 0 (her aktarım taze hesaplar). Önbellek dosyası yalnız UA'ların SHA-1 özetini tutar.
     */
    public static ?int $cokIpSure = null;
    /** Sayfa görüntüleme tanımı (SQL ifadesi; yalnız sabit). */
    public const GORUNTULEME = "(yontem = 'G' AND durum < 400)";
    /** Rapor kovası (SQL ifadesi; BotPuani::kova ile aynı). */
    public const KOVA = "(CASE WHEN ic = 1 THEN 3 WHEN sinif = 'b' OR bot <> '' THEN 1 WHEN sinif = 's' THEN 2 ELSE 0 END)";
    /** Ziyaret tablosu için kova ifadesi (bot adı sütunu yok; puanla bot adlıları 'b' yazar). */
    public const KOVA_ZIYARET = "(CASE WHEN ic = 1 THEN 3 WHEN sinif = 'b' THEN 1 WHEN sinif = 's' THEN 2 ELSE 0 END)";
    public const KOVA_SAYISI = 4;
    /** İnsan ziyaretçi boyutları: boyut adı => ayrıntı sütunu (kova 0, 2, 3 için; botlar ayrı) */
    public const BOYUTLAR = ['sayfa' => 'yol', 'kaynak' => 'kaynak', 'motor' => 'motor', 'kanal' => 'kanal', 'cihaz' => 'cihaz', 'tarayici' => 'tarayici', 'os' => 'os', 'ulke' => 'ulke'];
    private const SUTUNLAR = ['zaman', 'ziyaretci', 'ip', 'yontem', 'yol', 'durum', 'cihaz', 'tarayici', 'os', 'bot', 'ulke', 'bolge', 'sehir', 'kaynak', 'motor', 'ua',
        'ziyaret_id', 'giris', 'kanal', 'ic_onceki', 'dil', 'aile', 'baslik', 'ic', 'sinif', 'bot_puan'];

    /** @var resource|null */
    private static $kilitDosya = null;
    private static int $kilitDerinlik = 0;

    /** Süreç kilidi (yeniden girişli). $bekle=false: başkası tutuyorsa hemen false. */
    public static function kilitle(bool $bekle): bool
    {
        if (self::$kilitDerinlik > 0) {
            self::$kilitDerinlik++;
            return true;
        }
        $dizin = Kayit::dizin();
        if (!is_dir($dizin)) {
            @mkdir($dizin, 0770, true);
        }
        $h = @fopen($dizin . '/.aktarim.kilit', 'c');
        if ($h === false) {
            return true; // depolama yazılamıyor: kilitsiz devam (eski davranış)
        }
        if (!flock($h, LOCK_EX | ($bekle ? 0 : LOCK_NB))) {
            fclose($h);
            return false;
        }
        self::$kilitDosya = $h;
        self::$kilitDerinlik = 1;
        return true;
    }

    public static function birak(): void
    {
        if (self::$kilitDerinlik > 1) {
            self::$kilitDerinlik--;
            return;
        }
        self::$kilitDerinlik = 0;
        if (self::$kilitDosya !== null) {
            flock(self::$kilitDosya, LOCK_UN);
            fclose(self::$kilitDosya);
            self::$kilitDosya = null;
        }
    }

    /**
     * Kuyruk satırını ayrıntı satırına çevirir (UA çözümleme + konum + aile). Geçersiz satır → null. Sınıf burada ön değerdir
     * (bilinen bot adı → b/100); kesin puan aktarım sonunda kimlik-gün düzeyinde hesaplanır (puanla).
     * @return array<string, string|int|null>|null
     */
    public static function satir(array $s): ?array
    {
        if (!isset($s['t'], $s['ip'], $s['z'], $s['y']) || !is_numeric($s['t']) || filter_var((string) $s['ip'], FILTER_VALIDATE_IP) === false) {
            return null;
        }
        $ua = mb_substr(mb_scrub((string) ($s['ua'] ?? ''), 'UTF-8'), 0, 400);
        $c = Cozumleyici::ua($ua, !empty($s['l']));
        [$ulke, $bolge, $sehir] = GeoIp::bul((string) $s['ip']);
        $kesik = static fn ($v, int $n): string => mb_substr(mb_scrub((string) $v, 'UTF-8'), 0, $n);
        $dil = (string) ($s['dl'] ?? '');
        $ic = (string) ($s['r'] ?? '');
        return [
            'zaman' => date('Y-m-d H:i:s', (int) $s['t']),
            'ziyaretci' => preg_match('/^[0-9a-f]{16}$/', (string) $s['z']) ? (string) $s['z'] : str_repeat('0', 16),
            'ip' => (string) $s['ip'],
            'yontem' => ($s['m'] ?? 'G') === 'P' ? 'P' : 'G',
            'yol' => $kesik($s['y'], 255),
            'durum' => max(0, min(999, (int) ($s['d'] ?? 200))),
            'cihaz' => $c['cihaz'],
            'tarayici' => $kesik($c['tarayici'], 30),
            'os' => $kesik($c['os'], 30),
            'bot' => $kesik($c['bot'], 40),
            'ulke' => $kesik($ulke, 2),
            'bolge' => $kesik($bolge, 80),
            'sehir' => $kesik($sehir, 80),
            'kaynak' => $kesik($s['k'] ?? '', 100),
            'motor' => $kesik($s['s'] ?? '', 20),
            'ua' => $ua,
            'ziyaret_id' => 0,
            'giris' => 0,
            'kanal' => '',
            'ic_onceki' => str_starts_with($ic, '/') ? $kesik($ic, 255) : '',
            'dil' => preg_match('/^[a-z]{2,3}$/', $dil) ? $dil : '',
            'aile' => Kimlik::aile($ua),
            'baslik' => isset($s['sf']) && in_array((int) $s['sf'], [0, 1], true) ? (int) $s['sf'] : null,
            // Yönetici işareti: imzalı çerezin taşıdığı iz o anki yönetici kaydıyla eşleşmeli (silinen yönetici / değişen parola → 0; m8)
            'ic' => !empty($s['ic']) && (!isset($s['ia']) || IcTrafik::izGecerli((string) $s['ia'])) ? 1 : 0,
            'sinif' => $c['bot'] !== '' ? 'b' : 'i',
            'bot_puan' => $c['bot'] !== '' ? ($c['bot'] === BotPuani::DIL_YOK ? BotPuani::PUAN['DIL'] : 100) : 0,
        ];
    }

    /** Kuyruk dosyasının dakikası (Unix zamanı) — ad: kuyruk-YYYYmmddHHii.jsonl[.isleniyor|.hata] */
    private static function dakika(string $dosya): ?int
    {
        if (!preg_match('/kuyruk-(\d{12})\.jsonl(?:\.isleniyor|\.hata)?$/', $dosya, $m)) {
            return null;
        }
        $t = \DateTimeImmutable::createFromFormat('YmdHi', $m[1]);
        return $t ? $t->setTime((int) $t->format('H'), (int) $t->format('i'), 0)->getTimestamp() : null;
    }

    /**
     * Tamamlanmış dakikaların kuyruk dosyalarını veritabanına aktarır. Dosya önce ".isleniyor" adıyla sahiplenilir (aynı anda
     * iki aktarım aynı dosyayı işlemez), satırlar tek işlemde eklenir, sonra dosya silinir. Hata olursa dosya geri adlandırılır.
     * $zorla: içinde bulunulan (bitmemiş) dakika da aktarılır — panel ekranları bugünü tutarlı göstersin diye (H5). Dosya
     * sahiplenildikten sonra kısa bir süre beklenir: adla açıp kilidi henüz almamış yazıcı satırını eski dosyaya bitirsin.
     * Başka bir aktarım / yeniden hesaplama sürüyorsa (süreç kilidi) hiçbir şey yapmadan 0 döner.
     * @return int aktarılan satır
     */
    public static function aktar(?Database $db = null, ?int $simdi = null, bool $zorla = false): int
    {
        $db ??= Database::instance();
        if (!self::kilitle(false)) {
            return 0;
        }
        try {
            return self::aktarKilitli($db, $simdi ?? time(), $zorla);
        } finally {
            self::birak();
        }
    }

    private static function aktarKilitli(Database $db, int $simdi, bool $zorla): int
    {
        $dizin = Kayit::dizin();
        $toplam = 0;
        $gunler = [];
        // Aynı aktarım koşusundaki dosyalar arasında paylaşılan sayaçlar (m4): gün satır sayısı ve gün × IP satır sayısı; kilit tutulduğu
        // için yalnız bu koşunun eklemeleriyle değişirler.
        $sayac = ['gun' => [], 'ip' => []];
        $dosyalar = array_merge(glob($dizin . '/kuyruk-*.jsonl') ?: [], glob($dizin . '/kuyruk-*.jsonl.isleniyor') ?: []);
        sort($dosyalar);
        foreach ($dosyalar as $f) {
            $dk = self::dakika($f);
            if ($dk === null) {
                continue;
            }
            if (str_ends_with($f, '.isleniyor')) {
                // Yarıda kalmış aktarım (süreç öldü): 10 dakikadan eskiyse yeniden dene (aktarılmışsa AKTARILAN kaydı yinelemeyi önler)
                if (@filemtime($f) > $simdi - 600) {
                    continue;
                }
                $is = $f;
            } else {
                $bitmedi = $dk + 60 + 3 > $simdi;
                if ($bitmedi && !$zorla) {
                    continue; // dakika henüz bitmedi (+3 sn yazımı süren istekler için pay)
                }
                $is = $f . '.isleniyor';
                if (!@rename($f, $is)) {
                    continue; // başka aktarım aldı
                }
                if ($bitmedi) {
                    usleep(50000);
                }
            }
            if ($dk < $simdi - self::KUYRUK_EN_ESKI_GUN * 86400) {
                @unlink($is);
                continue;
            }
            try {
                [$n, $dokunulan] = self::dosyaAktar($db, $is, $gunler, $sayac);
                // Satırlar commit edildi: dosya HEMEN silinir, puanlama ondan sonra (m5). Süreç bu arada ölse de AKTARILAN kaydı
                // aynı içeriğin ikinci kez yazılmasını önler.
                @unlink($is);
                $toplam += $n;
            } catch (\Throwable $e) {
                if (!self::dbCalisiyor($db)) {
                    // Veritabanı yok: dosya kuyruğa geri döner, sonraki aktarım yeniden dener
                    @rename($is, substr($is, 0, -strlen('.isleniyor')));
                    throw $e;
                }
                // Veritabanı çalışıyor ama bu dosya aktarılamıyor (bozuk/uyumsuz satır): kenara alınır (.hata; sonraki
                // aktarımlar ve gün özeti onu beklemez, KUYRUK_EN_ESKI_GUN sonra silinir), günlüğe yazılır, sıradakiyle devam edilir.
                $hata = substr($is, 0, -strlen('.isleniyor')) . '.hata';
                @rename($is, $hata);
                \App\Core\Logger::error('Ziyaretçi kuyruğu aktarılamadı, atlandı: ' . basename($hata) . ' (' . self::hataOzeti($e) . ')');
                continue;
            }
            try {
                self::puanlaVeAyir($db, $dokunulan);
            } catch (\Throwable $e) {
                if (!self::dbCalisiyor($db)) {
                    throw $e;
                }
                // Satırlar ön sınıfla kalır; kimlik bir sonraki aktarımda (ya da yeniden hesaplamada) yeniden puanlanır
                \App\Core\Logger::error('Ziyaretçi puanlaması yapılamadı (' . self::hataOzeti($e) . ')');
            }
        }
        // Toplamı üretilmiş geçmiş güne geç gelen satır: o günü yeniden özetle
        $bugun = date('Y-m-d', $simdi);
        foreach (array_keys($gunler) as $g) {
            if ($g < $bugun && $db->value('SELECT 1 FROM ' . self::GUNLUK . " WHERE gun = ? AND boyut = 'toplam'", [$g])) {
                self::gunuOzetle($db, $g);
            }
        }
        self::ozetle($db, $simdi);
        self::tuzTemizle($simdi);
        return $toplam;
    }

    /**
     * Günlüğe yazılacak hata özeti: yalnız sınıf adı ve SQLSTATE/kod (m10). İstisna metni yazılmaz: MariaDB "Duplicate entry '…'" /
     * "Incorrect string value" iletileri değerin kendisini (IP, UA) içerebilir; uygulama günlüğü 12 ay tutulur.
     */
    public static function hataOzeti(\Throwable $e): string
    {
        $kod = $e instanceof \PDOException ? (string) ($e->errorInfo[0] ?? $e->getCode()) . (isset($e->errorInfo[1]) ? '/' . $e->errorInfo[1] : '') : (string) $e->getCode();
        return get_class($e) . ($kod !== '' && $kod !== '0' ? ' ' . $kod : '');
    }

    private static function dbCalisiyor(Database $db): bool
    {
        try {
            if ($db->pdo()->inTransaction()) {
                $db->pdo()->rollBack();
            }
            return (string) $db->value('SELECT 1') === '1';
        } catch (\Throwable) {
            return false;
        }
    }

    /** AKTARILAN tablosu var mı? (migration 0087 öncesi kurulumda idempotentlik kaydı atlanır) */
    private static function aktarilanVar(Database $db): bool
    {
        static $var = [];
        $k = spl_object_id($db);
        if (!isset($var[$k])) {
            try {
                $db->value('SELECT 1 FROM ' . self::AKTARILAN . ' LIMIT 1');
                $var[$k] = true;
            } catch (\Throwable) {
                $var[$k] = false;
            }
        }
        return $var[$k];
    }

    /**
     * Bir kuyruk dosyasını tek işlemde aktarır. Dosyanın özeti (ad + içerik) aynı işlemde AKTARILAN'a yazılır; özet zaten varsa
     * (önceki aktarım commit'ten sonra öldü) hiçbir satır yazılmaz (m5). Bot puanı burada YAPILMAZ: çağıran dosyayı sildikten sonra
     * döndürülen kimlik-günlerle puanlaVeAyir çağırır.
     * @param array<string, bool> $gunler dokunulan günler (çıktı)
     * @param array{gun: array<string, int>, ip: array<string, array<string, int>>} $sayac koşu içi sayaçlar (girdi/çıktı)
     * @return array{0: int, 1: array<string, array<string, bool>>} [eklenen satır, gün => kimlik => true]
     */
    private static function dosyaAktar(Database $db, string $dosya, array &$gunler, array &$sayac): array
    {
        $h = @fopen($dosya, 'rb');
        if ($h === false) {
            return [0, []];
        }
        flock($h, LOCK_SH); // eski adla açmış, yazmakta olan istek bitsin
        $icerik = (string) stream_get_contents($h);
        flock($h, LOCK_UN);
        fclose($h);
        $anahtar = sha1(preg_replace('/\.isleniyor$/', '', basename($dosya)) . "\n" . $icerik);
        $satirlar = [];
        foreach (explode("\n", $icerik) as $l) {
            if ($l === '') {
                continue;
            }
            $j = json_decode($l, true);
            if (is_array($j) && ($r = self::satir($j)) !== null) {
                $satirlar[] = $r;
            }
        }
        if (!$satirlar) {
            return [0, []];
        }
        $kayit = self::aktarilanVar($db);
        if ($kayit && $db->value('SELECT 1 FROM ' . self::AKTARILAN . ' WHERE anahtar = ?', [$anahtar])) {
            return [0, []]; // bu içerik zaten aktarıldı (yarıda kalan aktarımın kalıntısı)
        }
        // IP başına bugüne dek yazılmış satır: koşuda ilk görülen IP'ler için tek GROUP BY sorgusu (m4; eskiden IP başına bir COUNT)
        $eksik = [];
        foreach ($satirlar as $r) {
            $g = substr((string) $r['zaman'], 0, 10);
            if (!isset($sayac['ip'][$g][(string) $r['ip']])) {
                $eksik[$g][(string) $r['ip']] = true;
            }
        }
        foreach ($eksik as $g => $ipler) {
            foreach (array_chunk(array_map('strval', array_keys($ipler)), 500) as $p) {
                foreach ($p as $ip) {
                    $sayac['ip'][$g][$ip] = 0;
                }
                foreach ($db->fetchAll('SELECT ip, COUNT(*) n FROM ' . self::TABLO . ' WHERE zaman >= ? AND zaman < ? AND ip IN ('
                    . implode(',', array_fill(0, count($p), '?')) . ') GROUP BY ip', array_merge([$g . ' 00:00:00', self::sonrakiGun((string) $g)], $p)) as $x) {
                    $sayac['ip'][$g][(string) $x['ip']] = (int) $x['n'];
                }
            }
        }
        $ipDakika = [];
        $asim = [];
        $eklenecek = [];
        $onceGun = $sayac['gun'];
        $onceIp = $sayac['ip'];
        foreach ($satirlar as $r) {
            $g = substr((string) $r['zaman'], 0, 10);
            $ip = (string) $r['ip'];
            $dk = substr((string) $r['zaman'], 0, 16);
            $ipDakika[$ip][$dk] = ($ipDakika[$ip][$dk] ?? 0) + 1;
            if ($ipDakika[$ip][$dk] > self::IP_DAKIKA_SINIR || $sayac['ip'][$g][$ip] >= self::IP_GUNLUK_SINIR) {
                // IP başına sınır aşıldı: ayrıntı yazılmaz, yalnız sayaç
                $a = &$asim[$g . '|' . $ip];
                $a ??= ['gun' => $g, 'ip' => $ip, 'adet' => 0, 'tepe' => 0, 'son' => ''];
                $a['adet']++;
                $a['tepe'] = max($a['tepe'], $ipDakika[$ip][$dk]);
                $a['son'] = max($a['son'], (string) $r['zaman']);
                unset($a);
                continue;
            }
            $sayac['gun'][$g] ??= (int) $db->value('SELECT COUNT(*) FROM ' . self::TABLO . ' WHERE zaman >= ? AND zaman < ?', [$g . ' 00:00:00', self::sonrakiGun($g)]);
            if ($sayac['gun'][$g] >= self::GUNLUK_TAVAN) {
                continue;
            }
            $sayac['gun'][$g]++;
            $sayac['ip'][$g][$ip]++;
            $gunler[$g] = true;
            $eklenecek[] = $r;
        }
        usort($eklenecek, static fn (array $a, array $b): int => strcmp((string) $a['zaman'], (string) $b['zaman']));
        $pdo = $db->pdo();
        $pdo->beginTransaction();
        try {
            if ($kayit) {
                $db->insert(self::AKTARILAN, ['anahtar' => $anahtar, 'zaman' => date('Y-m-d H:i:s')]);
            }
            $eklenecek = self::ziyaretleriAta($db, $eklenecek);
            foreach ($asim as $a) {
                $gunler[$a['gun']] = true;
                $var = $db->fetch('SELECT adet, tepe, son FROM ' . self::ASIM . ' WHERE gun = ? AND ip = ?', [$a['gun'], $a['ip']]);
                if ($var) {
                    $db->query('UPDATE ' . self::ASIM . ' SET adet = ?, tepe = ?, son = ? WHERE gun = ? AND ip = ?',
                        [(int) $var['adet'] + $a['adet'], max((int) $var['tepe'], $a['tepe']), max((string) $var['son'], $a['son']), $a['gun'], $a['ip']]);
                } else {
                    $db->insert(self::ASIM, $a);
                }
            }
            foreach (array_chunk($eklenecek, 100) as $parca) {
                $yer = '(' . implode(',', array_fill(0, count(self::SUTUNLAR), '?')) . ')';
                $deg = [];
                foreach ($parca as $r) {
                    foreach (self::SUTUNLAR as $s) {
                        $deg[] = $r[$s];
                    }
                }
                $db->query('INSERT INTO ' . self::TABLO . ' (' . implode(', ', self::SUTUNLAR) . ') VALUES ' . implode(',', array_fill(0, count($parca), $yer)), $deg);
            }
            self::ziyaretleriGuncelle($db, array_column($eklenecek, 'ziyaret_id'));
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            $sayac['gun'] = $onceGun; // geri alınan eklemeler sayaçlardan da düşülür
            $sayac['ip'] = $onceIp;
            throw $e;
        }
        $dokunulan = [];
        foreach ($eklenecek as $r) {
            $dokunulan[substr((string) $r['zaman'], 0, 10)][(string) $r['ziyaretci']] = true;
        }
        return [count($eklenecek), $dokunulan];
    }

    /**
     * Bot puanı (dokunulan kimlik-günler, o günün bütün satırlarıyla; geç gelen belirti geriye dönük sınıfı değiştirir) ve ardından
     * kova ayrımı (M1): dokunulan kimliklerin ziyaretlerinde kovası ziyaretin sahibinden farklı olan satırlar ayrı ziyarete alınır.
     * Gün başına tek işlem (kimlik başına otomatik commit'li UPDATE yerine; m4).
     * @param array<string, array<string, bool>> $dokunulan gün => kimlik => true
     */
    private static function puanlaVeAyir(Database $db, array $dokunulan): void
    {
        foreach ($dokunulan as $g => $kimlikler) {
            $pdo = $db->pdo();
            $pdo->beginTransaction();
            try {
                $k = array_map('strval', array_keys($kimlikler));
                self::puanla($db, (string) $g, $k);
                $zid = [];
                foreach (array_chunk($k, 500) as $p) {
                    foreach ($db->fetchAll('SELECT DISTINCT ziyaret_id FROM ' . self::TABLO . ' WHERE zaman >= ? AND zaman < ? AND ziyaret_id > 0 AND ziyaretci IN ('
                        . implode(',', array_fill(0, count($p), '?')) . ')', array_merge([$g . ' 00:00:00', self::sonrakiGun((string) $g)], $p)) as $r) {
                        $zid[] = (int) $r['ziyaret_id'];
                    }
                }
                self::kovaAyir($db, $zid);
                $pdo->commit();
            } catch (\Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }
        }
    }

    /**
     * Kova ayrımı (denetim M1): bir ziyarette, sahibinin (ziyaretler.kimlik) kovasından farklı kovadaki başka kimliğin satırları
     * (iç Referer bağlamasıyla gelmiş, sonradan şüpheli/bot/iç sınıflanmış) o kimliğe ait YENİ bir ziyarete taşınır. Böylece bir
     * ziyaretin bütün satırları aynı kovadadır ve ziyaret tablosundan gelen sayılar (görüntüleme, süre) ayrıntıdan gelenlerle tutar.
     * Ayrılan ziyaretin kanalı kendi ilk satırından hesaplanır. Çağıranın işlemi içinde çalışır. @param list<int> $ids
     * @return int ayrılan satır
     */
    public static function kovaAyir(Database $db, array $ids): int
    {
        $ids = array_values(array_filter(array_unique(array_map('intval', $ids))));
        $n = 0;
        foreach (array_chunk($ids, 300) as $p) {
            $yer = implode(',', array_fill(0, count($p), '?'));
            $sahip = [];
            foreach ($db->fetchAll('SELECT id, kimlik, ' . self::KOVA_ZIYARET . ' b FROM ' . self::ZIYARET . ' WHERE id IN (' . $yer . ')', $p) as $z) {
                $sahip[(int) $z['id']] = [(string) $z['kimlik'], (int) $z['b']];
            }
            $tasi = []; // eski ziyaret => kimlik => satırlar
            foreach ($db->fetchAll('SELECT id, zaman, ziyaretci, ziyaret_id, yol, kaynak, motor, ic_onceki, cihaz, ulke, sinif, bot_puan, ic, ' . self::KOVA . ' b FROM '
                . self::TABLO . ' WHERE ziyaret_id IN (' . $yer . ') ORDER BY zaman, id', $p) as $r) {
                $z = (int) $r['ziyaret_id'];
                if (!isset($sahip[$z]) || (string) $r['ziyaretci'] === $sahip[$z][0] || (int) $r['b'] === $sahip[$z][1]) {
                    continue;
                }
                $tasi[$z][(string) $r['ziyaretci']][] = $r;
            }
            $guncelle = [];
            foreach ($tasi as $z => $kimlikler) {
                $guncelle[] = $z;
                foreach ($kimlikler as $satirlar) {
                    $ilk = $satirlar[0];
                    $kanal = Cozumleyici::kanal((string) $ilk['kaynak'], (string) $ilk['motor'], (string) $ilk['ic_onceki'], (string) $ilk['yol']);
                    $yeni = self::yeniZiyaret($db, $ilk, $kanal);
                    $guncelle[] = $yeni;
                    $sid = array_map(static fn (array $r): int => (int) $r['id'], $satirlar);
                    foreach (array_chunk($sid, 500) as $q) {
                        $db->query('UPDATE ' . self::TABLO . ' SET ziyaret_id = ?, kanal = ?, giris = 0 WHERE id IN (' . implode(',', array_fill(0, count($q), '?')) . ')',
                            array_merge([$yeni, $kanal], $q));
                    }
                    $db->query('UPDATE ' . self::TABLO . ' SET giris = 1 WHERE id = ?', [(int) $ilk['id']]);
                    $n += count($sid);
                }
            }
            if ($guncelle) {
                self::ziyaretleriGuncelle($db, $guncelle);
            }
        }
        return $n;
    }

    /**
     * Canlı aktarım: yeni satırlara ziyaret atar (Oturum). Motor, aynı günün son PENCERE saniyesindeki kayıtlı satırlarıyla ve
     * o gün daha önce satırı olan kimliklerin listesiyle (bağlama dışı; M1) beslenir. Yeni ziyaret satırları burada (çağıranın işlemi
     * içinde) yazılır.
     * @param list<array<string, mixed>> $satirlar zaman sırasıyla
     * @return list<array<string, mixed>>
     */
    private static function ziyaretleriAta(Database $db, array $satirlar): array
    {
        $gunlere = [];
        foreach ($satirlar as $i => $r) {
            $gunlere[substr((string) $r['zaman'], 0, 10)][] = $i;
        }
        foreach ($gunlere as $g => $idx) {
            $ilk = (string) $satirlar[$idx[0]]['zaman'];
            $bas = max($g . ' 00:00:00', date('Y-m-d H:i:s', strtotime($ilk) - Oturum::PENCERE));
            $onceki = $db->fetchAll('SELECT zaman, ziyaretci, yol, aile, dil, ic, ziyaret_id FROM ' . self::TABLO
                . ' WHERE zaman >= ? AND zaman < ? AND ziyaret_id > 0 ORDER BY zaman, id', [$bas, self::sonrakiGun((string) $g)]);
            $ziy = [];
            $ids = array_values(array_unique(array_map('intval', array_column($onceki, 'ziyaret_id'))));
            foreach (array_chunk($ids, 500) as $p) {
                foreach ($db->fetchAll('SELECT id, kaynak_alan, kanal FROM ' . self::ZIYARET . ' WHERE id IN (' . implode(',', array_fill(0, count($p), '?')) . ')', $p) as $z) {
                    $ziy[(int) $z['id']] = ['kaynak' => (string) $z['kaynak_alan'], 'kanal' => (string) $z['kanal']];
                }
            }
            // Pencereden önce o gün satırı olan kimlikler (yalnız bu dosyadaki iç Referer'lı kimlikler için sorulur)
            $sor = [];
            foreach ($idx as $i) {
                if ((string) ($satirlar[$i]['ic_onceki'] ?? '') !== '') {
                    $sor[(string) $satirlar[$i]['ziyaretci']] = true;
                }
            }
            $gorulen = [];
            foreach (array_chunk(array_map('strval', array_keys($sor)), 500) as $p) {
                foreach ($db->fetchAll('SELECT DISTINCT ziyaretci FROM ' . self::TABLO . ' WHERE zaman >= ? AND zaman < ? AND ziyaretci IN ('
                    . implode(',', array_fill(0, count($p), '?')) . ')', array_merge([$g . ' 00:00:00', self::sonrakiGun((string) $g)], $p)) as $r) {
                    $gorulen[(string) $r['ziyaretci']] = true;
                }
            }
            $motor = new Oturum($onceki, $ziy, $gorulen);
            $parca = $motor->ata(array_map(static fn (int $i): array => $satirlar[$i], $idx), static fn (array $r, string $kanal): int => self::yeniZiyaret($db, $r, $kanal));
            foreach ($idx as $j => $i) {
                $satirlar[$i] = $parca[$j];
            }
        }
        return $satirlar;
    }

    /** Yeni ziyaret satırı (IP/UA içermez); kimliği döndürür. Sınıf ve sayılar sonradan (ziyaretleriGuncelle, puanla) yazılır. */
    private static function yeniZiyaret(Database $db, array $r, string $kanal): int
    {
        $kesik = static fn ($v, int $n): string => mb_substr((string) $v, 0, $n);
        return (int) $db->insert(self::ZIYARET, [
            'gun' => substr((string) $r['zaman'], 0, 10), 'kimlik' => (string) $r['ziyaretci'], 'bas' => (string) $r['zaman'], 'son' => (string) $r['zaman'],
            'goruntuleme' => 0, 'istek' => 0, 'giris_yol' => $kesik($r['yol'], 255), 'cikis_yol' => $kesik($r['yol'], 255), 'kanal' => $kanal,
            'motor' => $kesik($r['motor'] ?? '', 20), 'kaynak_alan' => $kesik($r['kaynak'] ?? '', 100), 'cihaz' => $kesik($r['cihaz'] ?? '', 10),
            'ulke' => $kesik($r['ulke'] ?? '', 2), 'sinif' => (string) ($r['sinif'] ?? 'i'), 'bot_puan' => (int) ($r['bot_puan'] ?? 0), 'ic' => (int) ($r['ic'] ?? 0),
        ]);
    }

    /**
     * Ziyaretlerin sayılarını ayrıntıdan yeniden yazar: başlangıç/son istek, istek ve görüntüleme sayısı, giriş yolu (ilk görüntülenen
     * sayfa; görüntülemesi yoksa ilk istek) ve çıkış yolu (son görüntülenen sayfa).
     * @param list<int|string> $ids
     */
    public static function ziyaretleriGuncelle(Database $db, array $ids): void
    {
        $ids = array_values(array_filter(array_unique(array_map('intval', $ids))));
        foreach (array_chunk($ids, 300) as $p) {
            $yer = implode(',', array_fill(0, count($p), '?'));
            $v = [];
            foreach ($db->fetchAll('SELECT ziyaret_id, zaman, yol, yontem, durum FROM ' . self::TABLO . ' WHERE ziyaret_id IN (' . $yer . ') ORDER BY zaman, id', $p) as $r) {
                $z = (int) $r['ziyaret_id'];
                $gor = $r['yontem'] === 'G' && (int) $r['durum'] < 400;
                $v[$z] ??= ['bas' => (string) $r['zaman'], 'son' => '', 'istek' => 0, 'gor' => 0, 'giris' => '', 'ilk' => (string) $r['yol'], 'cikis' => ''];
                $v[$z]['son'] = (string) $r['zaman'];
                $v[$z]['istek']++;
                if ($gor) {
                    $v[$z]['gor']++;
                    if ($v[$z]['giris'] === '') {
                        $v[$z]['giris'] = (string) $r['yol'];
                    }
                    $v[$z]['cikis'] = (string) $r['yol'];
                }
            }
            $sure = self::sureVar($db);
            foreach ($v as $z => $a) {
                $d = [$a['bas'], $a['son'], min(65535, $a['istek']), min(65535, $a['gor']), $a['giris'] !== '' ? $a['giris'] : $a['ilk'],
                    $a['cikis'] !== '' ? $a['cikis'] : $a['ilk']];
                if ($sure) {
                    $d[] = max(0, strtotime($a['son']) - strtotime($a['bas']));
                }
                $d[] = $z;
                $db->query('UPDATE ' . self::ZIYARET . ' SET bas = ?, son = ?, istek = ?, goruntuleme = ?, giris_yol = ?, cikis_yol = ?' . ($sure ? ', sure = ?' : '') . ' WHERE id = ?', $d);
            }
            // Ayrıntısı kalmamış ziyaret (bütün satırları başka ziyarete ayrıldı): silinir
            $kalan = array_diff($p, array_keys($v));
            if ($kalan) {
                $db->query('DELETE FROM ' . self::ZIYARET . ' WHERE id IN (' . implode(',', array_fill(0, count($kalan), '?')) . ')', array_values($kalan));
            }
        }
    }

    /**
     * ziyaretler.sure sütunu var mı? (migration 0087; kod veritabanından önce yüklenirse aktarım durmasın). Süre (sn) = son − bas;
     * 30 günden eski ziyaretlerde bas/son saate yuvarlandığı için raporlar süreyi bu sütundan okur.
     */
    public static function sureVar(Database $db): bool
    {
        static $var = [];
        $k = spl_object_id($db);
        if (!isset($var[$k])) {
            try {
                $db->value('SELECT sure FROM ' . self::ZIYARET . ' LIMIT 1');
                $var[$k] = true;
            } catch (\Throwable) {
                $var[$k] = false;
            }
        }
        return $var[$k];
    }

    /** Ziyaret süresi SQL ifadesi (sn): sure sütunu varsa o, yoksa son − bas. */
    public static function sureIfadesi(Database $db): string
    {
        return self::sureVar($db) ? 'sure' : self::saniyeFarki('son', 'bas', $db);
    }

    /**
     * Bot puanı ve iç trafik bayrağı (BotPuani), kimlik-gün düzeyinde; o günün satırlarına ve ziyaretlerine yazılır.
     * $kimlikler null → günün bütün kimlikleri. Bütün satırları maskelenmiş kimlik-gün yeniden puanlanmaz (tam IP/UA artık yok;
     * kayıtlı sınıf korunur — yeniden hesaplama idempotent kalır).
     * @param list<string>|null $kimlikler
     * @return array{i: int, s: int, b: int, ic: int} kimlik-gün sayıları
     */
    public static function puanla(Database $db, string $gun, ?array $kimlikler = null): array
    {
        $a = [$gun . ' 00:00:00', self::sonrakiGun($gun)];
        $w = ' FROM ' . self::TABLO . ' WHERE zaman >= ? AND zaman < ?';
        // Aynı ham UA'nın o gün görüldüğü IP sayısı (yalnız adı olmayan, maskelenmemiş satırlar): önbellekli küme (UA özeti => true)
        [$cokIpOzet, $yeniUa] = self::cokIpKumesi($db, $gun, $kimlikler === null);
        if ($kimlikler !== null && $yeniUa) {
            // Önbellek yenilenince kümeye yeni giren UA'ların o günkü kimlikleri de yeniden puanlanır (eski puanları bu belirtiyi görmedi)
            foreach (array_chunk($yeniUa, 200) as $p) {
                foreach ($db->fetchAll('SELECT DISTINCT ziyaretci' . $w . " AND bot = '' AND maskeli = 0 AND ua IN (" . implode(',', array_fill(0, count($p), '?')) . ')',
                    array_merge($a, $p)) as $r) {
                    $kimlikler[] = (string) $r['ziyaretci'];
                }
            }
        }
        // O gün etkin yönetici oturumları (VE_IC çerezi olmayan cihaz/eski oturum için yedek kural: aynı IP + aynı UA-ailesi)
        $yonetici = [];
        try {
            foreach ($db->fetchAll('SELECT ip, user_agent FROM admin_sessions WHERE created_at < ? AND last_seen_at >= ?', [$a[1], $a[0]]) as $r) {
                $yonetici[] = ['ip' => (string) $r['ip'], 'aile' => Kimlik::aile((string) $r['user_agent'])];
            }
        } catch (\Throwable) {
            // tablo yok
        }
        if ($kimlikler === null) {
            $kimlikler = array_map('strval', array_column($db->fetchAll('SELECT DISTINCT ziyaretci' . $w, $a), 'ziyaretci'));
        }
        $say = ['i' => 0, 's' => 0, 'b' => 0, 'ic' => 0];
        foreach (array_chunk(array_values(array_unique($kimlikler)), 200) as $p) {
            $grup = [];
            $cokIp = [];
            foreach ($db->fetchAll('SELECT ziyaretci, zaman, ip, ua, bot, yontem, durum, ulke, baslik, ic, aile, maskeli, sinif, bot_puan' . $w
                . ' AND ziyaretci IN (' . implode(',', array_fill(0, count($p), '?')) . ') ORDER BY zaman, id', array_merge($a, $p)) as $r) {
                $grup[(string) $r['ziyaretci']][] = $r;
                if (isset($cokIpOzet[sha1((string) $r['ua'])])) {
                    $cokIp[(string) $r['ua']] = true;
                }
            }
            foreach ($grup as $k => $satirlar) {
                $eski = [(string) $satirlar[0]['sinif'], (int) $satirlar[0]['bot_puan'], (int) $satirlar[0]['ic']];
                $tumMaskeli = !array_filter($satirlar, static fn (array $r): bool => (int) $r['maskeli'] === 0);
                $tutarli = count(array_unique(array_map(static fn (array $r): string => $r['sinif'] . '|' . $r['bot_puan'] . '|' . $r['ic'], $satirlar))) === 1;
                if ($tumMaskeli && $tutarli) {
                    $yeni = $eski;
                } else {
                    $h = BotPuani::hesapla($satirlar, $gun, $cokIp, $yonetici);
                    $yeni = [$h['sinif'], $h['puan'], $h['ic']];
                }
                $say[$yeni[0]]++;
                $say['ic'] += $yeni[2];
                if (!$tutarli || $yeni !== $eski) {
                    $db->query('UPDATE ' . self::TABLO . ' SET sinif = ?, bot_puan = ?, ic = ? WHERE ziyaretci = ? AND zaman >= ? AND zaman < ?', [$yeni[0], $yeni[1], $yeni[2], $k, $a[0], $a[1]]);
                }
                $db->query('UPDATE ' . self::ZIYARET . ' SET sinif = ?, bot_puan = ?, ic = ? WHERE gun = ? AND kimlik = ? AND (sinif <> ? OR bot_puan <> ? OR ic <> ?)',
                    [$yeni[0], $yeni[1], $yeni[2], $gun, $k, $yeni[0], $yeni[1], $yeni[2]]);
            }
        }
        return $say;
    }

    /**
     * "Aynı ham UA aynı gün çok IP'de" (BotPuani COK_IP) kümesi: UA'nın SHA-1 özeti => true. $taze değilse ve önbellek dosyası
     * cokIpSure saniyeden yeniyse dosyadan okunur (her dakikalık aktarımda günün bütün satırlarını taramamak için; m4). Yeniden
     * hesaplanınca önceki kümede olmayan UA'lar (ham) ikinci değer olarak döner: çağıran onların kimliklerini yeniden puanlar.
     * Dosya yalnız özet tutar (ham UA yazılmaz); dünden eski dosyalar tuzTemizle'de silinir.
     * @return array{0: array<string, bool>, 1: list<string>}
     */
    private static function cokIpKumesi(Database $db, string $gun, bool $taze): array
    {
        $sure = self::$cokIpSure ?? (Config::isTest() ? 0 : 3600);
        $dosya = Kayit::dizin() . '/.cokip-' . $gun . '.json';
        $eski = null;
        $j = is_file($dosya) ? json_decode((string) @file_get_contents($dosya), true) : null;
        if (is_array($j) && isset($j['h']) && is_array($j['h'])) {
            $eski = array_fill_keys(array_map('strval', $j['h']), true);
            if (!$taze && $sure > 0 && (int) ($j['t'] ?? 0) > time() - $sure) {
                return [$eski, []];
            }
        }
        $a = [$gun . ' 00:00:00', self::sonrakiGun($gun)];
        $w = ' FROM ' . self::TABLO . ' WHERE zaman >= ? AND zaman < ?';
        $ipSayisi = (int) $db->value('SELECT COUNT(DISTINCT ip)' . $w . " AND bot = '' AND maskeli = 0", $a);
        $esik = max(BotPuani::COK_IP_EN_AZ, (int) ceil($ipSayisi * BotPuani::COK_IP_ORAN));
        $kume = [];
        $yeni = [];
        foreach ($db->fetchAll('SELECT ua' . $w . " AND bot = '' AND maskeli = 0 GROUP BY ua HAVING COUNT(DISTINCT ip) >= ?", array_merge($a, [$esik])) as $r) {
            $h = sha1((string) $r['ua']);
            $kume[$h] = true;
            if ($eski !== null && !isset($eski[$h])) {
                $yeni[] = (string) $r['ua'];
            }
        }
        if ($sure > 0) {
            $dizin = Kayit::dizin();
            if (is_dir($dizin)) {
                @file_put_contents($dosya, json_encode(['t' => time(), 'h' => array_keys($kume)]), LOCK_EX);
            }
        }
        return [$kume, $yeni];
    }

    private static function sonrakiGun(string $g): string
    {
        return date('Y-m-d', strtotime($g . ' +1 day')) . ' 00:00:00';
    }

    /**
     * Fırsat aktarımı: PHP-FPM / LiteSpeed'de yanıt istemciye gönderildikten SONRA, dakikada en çok bir istek tarafından.
     * Bu işlevler yoksa (CGI, CLI) hiçbir şey yapmaz; aktarım panel ve bakım cron'u ile olur.
     */
    public static function firsatAktarim(): void
    {
        if (Config::isTest()) {
            return;
        }
        $bitir = function_exists('fastcgi_finish_request') ? 'fastcgi_finish_request' : (function_exists('litespeed_finish_request') ? 'litespeed_finish_request' : null);
        if ($bitir === null) {
            return;
        }
        $isaret = Kayit::dizin() . '/.son-aktarim';
        $mt = @filemtime($isaret);
        if ($mt !== false && $mt > time() - 60) {
            return;
        }
        $h = @fopen($isaret, 'c');
        if ($h === false || !flock($h, LOCK_EX | LOCK_NB)) {
            return;
        }
        touch($isaret);
        $bitir();
        try {
            self::aktar();
        } finally {
            flock($h, LOCK_UN);
            fclose($h);
        }
    }

    /**
     * Tamamlanmış ve henüz özetlenmemiş günlerin toplamlarını üretir (en son özetlenen günden düne kadar; kuyrukta o güne
     * ait dosya varsa durur). @return int özetlenen gün sayısı
     */
    public static function ozetle(?Database $db = null, ?int $simdi = null): int
    {
        $db ??= Database::instance();
        $simdi ??= time();
        $bugun = date('Y-m-d', $simdi);
        $son = $db->value('SELECT MAX(gun) FROM ' . self::GUNLUK . " WHERE boyut = 'toplam'");
        $ilk = $db->value('SELECT MIN(zaman) FROM ' . self::TABLO);
        if ($ilk === null || $ilk === false) {
            return 0;
        }
        $g = substr((string) $ilk, 0, 10);
        if ($son) {
            $g = max($g, date('Y-m-d', strtotime((string) $son . ' +1 day')));
        }
        // Bekleyen kuyruk dosyası olan gün özetlenmez (geç satır gelecek). Kenara alınmış (.hata) ve silinmeyi bekleyen
        // eski (KUYRUK_EN_ESKI_GUN) dosyalar beklenmez: özet sonsuza dek takılmasın.
        $kuyruk = [];
        foreach (glob(Kayit::dizin() . '/kuyruk-*') ?: [] as $f) {
            $dk = self::dakika($f);
            if ($dk !== null && !str_ends_with($f, '.hata') && $dk >= $simdi - self::KUYRUK_EN_ESKI_GUN * 86400) {
                $kuyruk[] = (string) $dk;
            }
        }
        $n = 0;
        while ($g < $bugun) {
            foreach ($kuyruk as $dk) {
                if ($dk !== '' && date('Y-m-d', (int) $dk) <= $g) {
                    return $n; // o güne ait aktarılmamış satır var
                }
            }
            self::gunuOzetle($db, $g);
            $n++;
            $g = date('Y-m-d', strtotime($g . ' +1 day'));
        }
        return $n;
    }

    /** Bir günün toplamlarını (yeniden) yazar. Satırı olmayan gün de 'toplam' satırlarıyla (0) işaretlenir. */
    public static function gunuOzetle(Database $db, string $gun): void
    {
        $v = self::gunVerisi($db, $gun);
        $pdo = $db->pdo();
        $pdo->beginTransaction();
        try {
            $db->query('DELETE FROM ' . self::GUNLUK . ' WHERE gun = ?', [$gun]);
            $db->query('DELETE FROM ' . self::SAATLIK . ' WHERE saat >= ? AND saat < ?', [$gun . ' 00:00:00', self::sonrakiGun($gun)]);
            foreach (array_keys($v['toplam']) as $b) {
                $t = $v['toplam'][$b];
                $db->insert(self::GUNLUK, ['gun' => $gun, 'boyut' => 'toplam', 'deger' => '', 'bot' => $b, 'goruntuleme' => $t[0], 'ziyaretci' => $t[1]]);
            }
            // Sınırı aşan istekler (IP'siz gün toplamı; ayrıntı ve sayaç 30 gün sonra silinse de bu kalır)
            $as = self::asimToplam($db, $gun);
            if ($as[0] > 0) {
                $v['boyut']['asim'][''][1] = $as;
            }
            foreach ($v['boyut'] as $boyut => $degerler) {
                foreach ($degerler as $deger => $botlar) {
                    foreach ($botlar as $b => $t) {
                        self::gunlukEkle($db, $gun, (string) $boyut, self::deger((string) $deger), (int) $b, $t[0], $t[1]);
                    }
                }
            }
            foreach ($v['saatlik'] as $saat => $botlar) {
                foreach ($botlar as $b => $t) {
                    $db->insert(self::SAATLIK, ['saat' => $saat . ':00:00', 'bot' => $b, 'goruntuleme' => $t[0], 'ziyaretci' => $t[1]]);
                }
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * Toplam tablosu anahtarı: DEGER_UZUNLUK'u aşan değer kesilir ve sonuna tam değerin kısa özeti eklenir
     * (ortak önekli iki uzun yol aynı anahtara düşüp birincil anahtar çakışmasıyla günün özetini düşürmesin).
     */
    public static function deger(string $d): string
    {
        if (mb_strlen($d) <= self::DEGER_UZUNLUK) {
            return $d;
        }
        return mb_substr($d, 0, self::DEGER_UZUNLUK - 10) . '…#' . substr(hash('sha256', $d), 0, 8);
    }

    /**
     * Toplam satırı ekler; anahtar zaten varsa (harmanlama büyük/küçük harf ya da sondaki boşluğu eşit sayabilir) sayıları toplar.
     */
    private static function gunlukEkle(Database $db, string $gun, string $boyut, string $deger, int $bot, int $g, int $z): void
    {
        $varMi = $db->fetch('SELECT goruntuleme, ziyaretci FROM ' . self::GUNLUK . ' WHERE gun = ? AND boyut = ? AND deger = ? AND bot = ?', [$gun, $boyut, $deger, $bot]);
        if ($varMi) {
            $db->query('UPDATE ' . self::GUNLUK . ' SET goruntuleme = ?, ziyaretci = ? WHERE gun = ? AND boyut = ? AND deger = ? AND bot = ?',
                [(int) $varMi['goruntuleme'] + $g, (int) $varMi['ziyaretci'] + $z, $gun, $boyut, $deger, $bot]);
            return;
        }
        $db->insert(self::GUNLUK, ['gun' => $gun, 'boyut' => $boyut, 'deger' => $deger, 'bot' => $bot, 'goruntuleme' => $g, 'ziyaretci' => $z]);
    }

    /** @return array{0: int, 1: int} [sınırı aşan istek, IP sayısı] */
    private static function asimToplam(Database $db, string $gun): array
    {
        try {
            $r = $db->fetch('SELECT COALESCE(SUM(adet), 0) a, COUNT(*) n FROM ' . self::ASIM . ' WHERE gun = ?', [$gun]);
            return [(int) ($r['a'] ?? 0), (int) ($r['n'] ?? 0)];
        } catch (\Throwable) {
            return [0, 0];
        }
    }

    /**
     * Bir günün (ya da [bas, bit) aralığının) toplamları, doğrudan ayrıntı ve ziyaret tablolarından. Kova anahtarı: 0 insan, 1 bot,
     * 2 şüpheli, 3 iç trafik. [g, z]: g = sayfa görüntüleme (GORUNTULEME), z = görüntülemesi olan tekil günlük kimlik.
     * Boyutlar: sayfa/kaynak/motor/kanal/cihaz/tarayici/os/ulke (kova 0, 2, 3; yalnız görüntülemeler); durum (bütün istekler, her kova);
     * istek (goruntuleme/post/hata: bütün istekler, her kova; toplamı = durum toplamı); bot (kova 1: bot adı ya da "Davranış (puan)");
     * ziyaret (sayi: g görüntüleme, z ziyaret | tek: z tek sayfalık ziyaret | sure: g toplam saniye, z çok sayfalı ziyaret).
     * @return array{toplam: array<int, array{0: int, 1: int}>, boyut: array<string, array<string, array<int, array{0: int, 1: int}>>>, saatlik: array<string, array<int, array{0: int, 1: int}>>}
     */
    public static function gunVerisi(Database $db, string $gun, ?string $bit = null): array
    {
        $a = [$gun . ' 00:00:00', $bit ?? self::sonrakiGun($gun)];
        $w = ' FROM ' . self::TABLO . ' WHERE zaman >= ? AND zaman < ?';
        $k = self::KOVA;
        $gor = self::GORUNTULEME;
        $sayim = "SUM(CASE WHEN {$gor} THEN 1 ELSE 0 END) g, COUNT(DISTINCT CASE WHEN {$gor} THEN ziyaretci END) z";
        $v = ['toplam' => array_fill(0, self::KOVA_SAYISI, [0, 0]), 'boyut' => [], 'saatlik' => []];
        foreach ($db->fetchAll("SELECT {$k} b, {$sayim}" . $w . ' GROUP BY b', $a) as $r) {
            $v['toplam'][(int) $r['b']] = [(int) $r['g'], (int) $r['z']];
        }
        foreach ($db->fetchAll("SELECT SUBSTR(zaman, 1, 13) s, {$k} b, {$sayim}" . $w . ' GROUP BY s, b', $a) as $r) {
            $v['saatlik'][str_replace('T', ' ', (string) $r['s'])][(int) $r['b']] = [(int) $r['g'], (int) $r['z']];
        }
        foreach (self::BOYUTLAR as $boyut => $sutun) {
            $ek = in_array($boyut, ['kaynak', 'motor'], true) ? " AND {$sutun} <> ''" : '';
            $sayac = [];
            foreach ($db->fetchAll("SELECT {$k} b, {$sutun} d, COUNT(*) g, COUNT(DISTINCT ziyaretci) z" . $w . " AND {$gor} AND {$k} <> 1" . $ek
                . " GROUP BY b, {$sutun} ORDER BY g DESC", $a) as $r) {
                $b = (int) $r['b'];
                if (($sayac[$b] = ($sayac[$b] ?? 0) + 1) <= self::BOYUT_TAVAN) {
                    $v['boyut'][$boyut][(string) $r['d']][$b] = [(int) $r['g'], (int) $r['z']];
                }
            }
        }
        foreach ($db->fetchAll("SELECT durum d, {$k} b, COUNT(*) g, COUNT(DISTINCT ziyaretci) z" . $w . ' GROUP BY durum, b', $a) as $r) {
            $v['boyut']['durum'][(string) $r['d']][(int) $r['b']] = [(int) $r['g'], (int) $r['z']];
        }
        foreach ($db->fetchAll("SELECT CASE WHEN {$gor} THEN 'goruntuleme' WHEN yontem = 'P' THEN 'post' ELSE 'hata' END d, {$k} b, COUNT(*) g, COUNT(DISTINCT ziyaretci) z"
            . $w . ' GROUP BY d, b', $a) as $r) {
            $v['boyut']['istek'][(string) $r['d']][(int) $r['b']] = [(int) $r['g'], (int) $r['z']];
        }
        foreach ($db->fetchAll("SELECT CASE WHEN bot <> '' THEN bot ELSE 'Davranış (yüksek puan)' END d, COUNT(*) g, COUNT(DISTINCT ziyaretci) z" . $w
            . " AND {$k} = 1 GROUP BY d ORDER BY g DESC LIMIT " . self::BOYUT_TAVAN, $a) as $r) {
            $v['boyut']['bot'][(string) $r['d']][1] = [(int) $r['g'], (int) $r['z']];
        }
        try {
            $zw = ' FROM ' . self::ZIYARET . ' WHERE gun >= ? AND gun < ? AND goruntuleme > 0';
            $za = [$gun, substr($a[1], 0, 10)];
            foreach ($db->fetchAll('SELECT ' . self::KOVA_ZIYARET . " b, COUNT(*) n, SUM(goruntuleme) g, SUM(CASE WHEN goruntuleme = 1 THEN 1 ELSE 0 END) tek,"
                . ' SUM(CASE WHEN goruntuleme > 1 THEN 1 ELSE 0 END) cok, SUM(CASE WHEN goruntuleme > 1 THEN ' . self::sureIfadesi($db) . ' ELSE 0 END) sure'
                . $zw . ' GROUP BY b', $za) as $r) {
                $b = (int) $r['b'];
                $v['boyut']['ziyaret']['sayi'][$b] = [(int) $r['g'], (int) $r['n']];
                $v['boyut']['ziyaret']['tek'][$b] = [0, (int) $r['tek']];
                $v['boyut']['ziyaret']['sure'][$b] = [(int) $r['sure'], (int) $r['cok']];
            }
        } catch (\Throwable) {
            // ziyaretler tablosu yok (migration 0082 öncesi)
        }
        return $v;
    }

    /** İki DATETIME sütununun saniye farkı (SQL ifadesi; sütun adları yalnız sabit). */
    public static function saniyeFarki(string $son, string $bas, Database $db): string
    {
        return $db->driver() === 'sqlite' ? "(strftime('%s', {$son}) - strftime('%s', {$bas}))" : "TIMESTAMPDIFF(SECOND, {$bas}, {$son})";
    }

    /**
     * Saklama: önce toplamlar üretilir, sonra SAKLAMA_GUN'den eski ayrıntı satırları (yalnız toplamı üretilmiş günler) silinir;
     * eski kuyruk dosyaları ve tuzlar temizlenir. @return int silinen ayrıntı satırı
     */
    public static function temizle(?Database $db = null, ?int $simdi = null): int
    {
        $db ??= Database::instance();
        $simdi ??= time();
        // Dosya tarafı (veritabanına bağlı değil): her koşulda önce
        foreach (glob(Kayit::dizin() . '/kuyruk-*') ?: [] as $f) {
            $dk = self::dakika($f);
            if ($dk !== null && $dk < $simdi - self::KUYRUK_EN_ESKI_GUN * 86400) {
                @unlink($f);
            }
        }
        self::tuzTemizle($simdi);
        try {
            self::ozetle($db, $simdi);
        } catch (\Throwable $e) {
            \App\Core\Logger::error('Ziyaretçi gün özeti üretilemedi (silme yine yapılır): ' . mb_substr($e->getMessage(), 0, 200));
        }
        // SAKLAMA_GUN sınırı KESİNDİR (KVKK metni: 30 gün) ve zamana göredir (gün başına yuvarlanmaz; m11): saatlik bakımla en çok
        // 30 gün + 1 saat. Sınırdan eski satırı olan ve özeti hâlâ üretilmemiş gün varsa silmeden hemen önce tek tek özetlenmeye
        // çalışılır (sınır gününün kendisi de: o gün kısmen silinecek); başaramazsa da ayrıntı silinir (toplam kaybı, saklama süresini
        // aşmaktan iyidir).
        $sinir = date('Y-m-d H:i:s', $simdi - self::SAKLAMA_GUN * 86400);
        $sinirGun = substr($sinir, 0, 10);
        $ilk = $db->value('SELECT MIN(zaman) FROM ' . self::TABLO . ' WHERE zaman < ?', [$sinir]);
        if ($ilk) {
            for ($g = substr((string) $ilk, 0, 10); $g <= $sinirGun && $g < date('Y-m-d', $simdi); $g = date('Y-m-d', strtotime($g . ' +1 day'))) {
                try {
                    if (!$db->value('SELECT 1 FROM ' . self::GUNLUK . " WHERE gun = ? AND boyut = 'toplam'", [$g])) {
                        self::gunuOzetle($db, $g);
                    }
                } catch (\Throwable $e) {
                    \App\Core\Logger::error('Ziyaretçi gün özeti üretilemedi, ayrıntı yine silinecek: ' . $g . ' (' . self::hataOzeti($e) . ')');
                }
            }
        }
        $n = 0;
        if ($db->driver() === 'mysql') {
            do {
                $k = $db->query('DELETE FROM ' . self::TABLO . ' WHERE zaman < ? LIMIT 5000', [$sinir])->rowCount();
                $n += $k;
            } while ($k === 5000);
        } else {
            $n = $db->query('DELETE FROM ' . self::TABLO . ' WHERE zaman < ?', [$sinir])->rowCount();
        }
        try {
            // Sınır aşımı sayacı: son isteği sınırdan eski olan gün sayaçları
            $db->query('DELETE FROM ' . self::ASIM . ' WHERE son < ?', [$sinir]);
        } catch (\Throwable) {
            // tablo yok (eski kurulum)
        }
        try {
            self::ziyaretleriKisalt($db, $sinir);
            $db->query('DELETE FROM ' . self::ZIYARET . ' WHERE gun < ?', [date('Y-m-d', $simdi - self::ZIYARET_SAKLAMA_GUN * 86400)]);
        } catch (\Throwable $e) {
            // tablo yok (migration 0082 öncesi)
        }
        try {
            if (self::aktarilanVar($db)) {
                // İdempotentlik kayıtları: kuyruk dosyası en çok KUYRUK_EN_ESKI_GUN gün beklediği için bir gün fazlası yeter
                $db->query('DELETE FROM ' . self::AKTARILAN . ' WHERE zaman < ?', [date('Y-m-d H:i:s', $simdi - (self::KUYRUK_EN_ESKI_GUN + 1) * 86400)]);
            }
        } catch (\Throwable) {
        }
        try {
            self::maskele($db, $simdi);
        } catch (\Throwable $e) {
            \App\Core\Logger::error('Ziyaretçi IP maskeleme yapılamadı: ' . self::hataOzeti($e));
        }
        return $n;
    }

    /**
     * SAKLAMA_GUN'den eski ziyaret özetleri (Z5 riski 3, denetim m2; idempotent): kimlik özeti boşaltılır, başlangıç ve bitiş saate
     * yuvarlanır (süre 'sure' sütununda kalır), görüntülemesi olmayan ziyaretler (yalnız 404/POST; giriş yolu ziyaretçinin yazdığı
     * rastgele yol olabilir, hiçbir raporda kullanılmaz) silinir. Ölçüt ziyaretin son isteği (son < sınır).
     * @return array{kimlik: int, yuvarlanan: int, silinen: int}
     */
    public static function ziyaretleriKisalt(Database $db, string $sinir): array
    {
        $out = ['kimlik' => 0, 'yuvarlanan' => 0, 'silinen' => 0];
        $out['silinen'] = $db->query('DELETE FROM ' . self::ZIYARET . ' WHERE son < ? AND goruntuleme = 0', [$sinir])->rowCount();
        $out['kimlik'] = $db->query('UPDATE ' . self::ZIYARET . " SET kimlik = '' WHERE son < ? AND kimlik <> ''", [$sinir])->rowCount();
        if (!self::sureVar($db)) {
            return $out; // süre sütunu yokken yuvarlama süreyi bozardı (0087 öncesi)
        }
        $saat = static fn (string $s): string => $db->driver() === 'sqlite' ? "strftime('%Y-%m-%d %H:00:00', {$s})" : "DATE_FORMAT({$s}, '%Y-%m-%d %H:00:00')";
        $out['yuvarlanan'] = $db->query('UPDATE ' . self::ZIYARET . ' SET bas = ' . $saat('bas') . ', son = ' . $saat('son')
            . ' WHERE son < ? AND (bas <> ' . $saat('bas') . ' OR son <> ' . $saat('son') . ')', [$sinir])->rowCount();
        return $out;
    }

    /**
     * Tam IP ve tam UA IP_TAM_GUN × 24 saatten sonra maskelenir (kullanıcı kararı 2; sınır zamana göre, saatlik bakımla en çok 7 gün
     * + 1 saat): IP → Kimlik::maskeIp (IPv4 /24, IPv6 /48), UA → UA-ailesi özeti (ör. "Chrome 131|Windows|masaustu"); ülke/şehir, yol,
     * sınıf ve ziyaret bilgisi kalır. ziyaretci_asim sayacının IP'si de maskelenir (son isteği sınırdan eski gün sayaçları; aynı gün
     * aynı maskeye düşen sayaçlar birleşir). İdempotent (maskeli = 1 satırlara dokunulmaz).
     * Geçmiş yeniden hesaplama bekliyorsa (yenidenBekliyor) beklenir: sınıflama tam UA/IP ile bir kez yapılabilsin. AMA bekleme
     * YENIDEN_EN_COK_SAAT'i aştıysa (hesaplama hep başarısız: istisna, bellek, yetki…) maskeleme yine yapılır ve günlüğe hata yazılır
     * (denetim M2); panel de yenidenGecikti ile uyarı gösterir.
     * @return int maskelenen ayrıntı satırı
     */
    public static function maskele(Database $db, ?int $simdi = null): int
    {
        $simdi ??= time();
        if (self::yenidenBekliyor($db)) {
            if (!self::yenidenGecikti($db, $simdi)) {
                return 0;
            }
            \App\Core\Logger::error('Ziyaretçi geçmişi ' . self::YENIDEN_EN_COK_SAAT . ' saattir yeniden hesaplanamadı; tam IP/UA maskelemesi beklemeden yapılıyor'
                . ' (php app/cli/ziyaretci-yeniden.php ile elle çalıştırıp hatayı inceleyin).');
        }
        $sinir = date('Y-m-d H:i:s', $simdi - self::IP_TAM_GUN * 86400);
        self::kilitle(true);
        try {
            $n = 0;
            do {
                $rows = $db->fetchAll('SELECT id, ip, ua, aile FROM ' . self::TABLO . ' WHERE maskeli = 0 AND zaman < ? ORDER BY id LIMIT 2000', [$sinir]);
                $grup = [];
                foreach ($rows as $r) {
                    $aile = (string) $r['aile'] !== '' ? (string) $r['aile'] : Kimlik::aile((string) $r['ua']);
                    $grup[Kimlik::maskeIp((string) $r['ip']) . "\n" . $aile][] = (int) $r['id'];
                }
                foreach ($grup as $anahtar => $ids) {
                    [$ip, $aile] = explode("\n", $anahtar, 2);
                    foreach (array_chunk($ids, 500) as $p) {
                        $db->query('UPDATE ' . self::TABLO . ' SET ip = ?, ua = ?, aile = ?, maskeli = 1 WHERE id IN (' . implode(',', array_fill(0, count($p), '?')) . ')',
                            array_merge([$ip, $aile, $aile], $p));
                    }
                }
                $n += count($rows);
            } while (count($rows) === 2000);
            // Sınır aşımı sayacı
            $asim = $db->fetchAll('SELECT gun, ip, adet, tepe, son FROM ' . self::ASIM . ' WHERE maskeli = 0 AND son < ?', [$sinir]);
            if ($asim) {
                $pdo = $db->pdo();
                $pdo->beginTransaction();
                try {
                    foreach ($asim as $a) {
                        $db->query('DELETE FROM ' . self::ASIM . ' WHERE gun = ? AND ip = ? AND maskeli = 0', [$a['gun'], $a['ip']]);
                        $m = Kimlik::maskeIp((string) $a['ip']);
                        $var = $db->fetch('SELECT adet, tepe, son FROM ' . self::ASIM . ' WHERE gun = ? AND ip = ?', [$a['gun'], $m]);
                        if ($var) {
                            $db->query('UPDATE ' . self::ASIM . ' SET adet = ?, tepe = ?, son = ?, maskeli = 1 WHERE gun = ? AND ip = ?',
                                [(int) $var['adet'] + (int) $a['adet'], max((int) $var['tepe'], (int) $a['tepe']), max((string) $var['son'], (string) $a['son']), $a['gun'], $m]);
                        } else {
                            $db->insert(self::ASIM, ['gun' => $a['gun'], 'ip' => $m, 'adet' => $a['adet'], 'tepe' => $a['tepe'], 'son' => $a['son'], 'maskeli' => 1]);
                        }
                    }
                    $pdo->commit();
                } catch (\Throwable $e) {
                    $pdo->rollBack();
                    throw $e;
                }
            }
            return $n;
        } finally {
            self::birak();
        }
    }

    /**
     * Panel uyarısı (gösterge paneli sağlık listesi ve ziyaretçi paneli başlığı; denetim M2): geçmiş yeniden hesaplama
     * YENIDEN_EN_COK_SAAT saati aştıysa metin, yoksa null. Veritabanı okunamazsa null (başka uyarılar bunu zaten söyler).
     */
    public static function uyari(?Database $db = null): ?string
    {
        try {
            $db ??= Database::instance();
            if (!self::yenidenGecikti($db)) {
                return null;
            }
        } catch (\Throwable) {
            return null;
        }
        return 'Ziyaretçi geçmişi ' . self::YENIDEN_EN_COK_SAAT . ' saattir yeniden hesaplanamadı; tam IP/tarayıcı maskelemesi bu yüzden beklemeden yapılıyor'
            . ' (sınıflama eski kalabilir). Sunucuda php app/cli/ziyaretci-yeniden.php çalıştırıp hatayı Hata günlüğünde inceleyin.';
    }

    /**
     * Yeniden hesaplama YENIDEN_EN_COK_SAAT saatten uzun süredir mi bekliyor? (ayar satırının updated_at'i; 0082 ayarı yazarken
     * doldurur. Tarih yoksa/bozuksa beklemenin süresi bilinemez: gecikmiş sayılır — güvenli taraf, maskeleme yapılır.)
     */
    public static function yenidenGecikti(Database $db, ?int $simdi = null): bool
    {
        if (!self::yenidenBekliyor($db)) {
            return false;
        }
        try {
            $t = $db->value('SELECT updated_at FROM settings WHERE skey = ?', ['ziyaretci_siniflama_surum']);
        } catch (\Throwable) {
            return true;
        }
        $ts = is_string($t) && $t !== '' ? strtotime($t) : false;
        return $ts === false || $ts < ($simdi ?? time()) - self::YENIDEN_EN_COK_SAAT * 3600;
    }

    /** Geçmiş yeniden hesaplama bekliyor mu? (settings.ziyaretci_siniflama_surum < SINIFLAMA_SURUM; ayar yoksa hayır) */
    public static function yenidenBekliyor(Database $db): bool
    {
        try {
            $v = $db->value('SELECT svalue FROM settings WHERE skey = ?', ['ziyaretci_siniflama_surum']);
        } catch (\Throwable) {
            return false;
        }
        return $v !== null && $v !== false && (int) $v < self::SINIFLAMA_SURUM;
    }

    /**
     * Geçmişi yeni modelle yeniden hesaplar (kullanıcı kararı 4): son $gunSayisi günün (bugün dahil) her günü için ziyaretler yeniden
     * kurulur, kimlik-gün puanları yeniden hesaplanır ve tamamlanmış günlerin günlük/saatlik toplamları yeniden üretilir. İdempotent
     * (aynı veriyle ikinci koşu aynı toplamları verir). Süreç kilidi GÜN BAŞINA alınır ve günler arasında bırakılır (m6): her gün
     * ayrı işlemdir; iki gün arasında AKTARIM_ARA saniyeden uzun süre geçtiyse bekleyen kuyruk aktarılır (panel bugünü dakikalarca
     * eski veriyle göstermesin; bugün en son yeniden kurulur). Yarıda kesilirse kalan günler eski hâliyle tutarlı kalır, yeniden
     * çalıştırmak güvenlidir. Bitince settings.ziyaretci_siniflama_surum = SINIFLAMA_SURUM yazılır (maskeleme bundan sonra başlar).
     * @param (callable(string): void)|null $ilerleme
     * @return array{gun: int, satir: int, ziyaret: int, sure_ms: int}
     */
    public static function yenidenHesapla(Database $db, int $gunSayisi = self::YENIDEN_GUN, ?int $simdi = null, ?callable $ilerleme = null): array
    {
        $gercekZaman = $simdi === null;
        $simdi ??= time();
        $t0 = hrtime(true);
        $out = ['gun' => 0, 'satir' => 0, 'ziyaret' => 0, 'sure_ms' => 0];
        $bugun = date('Y-m-d', $simdi);
        $bas = date('Y-m-d', strtotime($bugun . ' -' . max(0, $gunSayisi - 1) . ' days'));
        $gunler = array_map(static fn (array $r): string => substr((string) $r['g'], 0, 10),
            $db->fetchAll('SELECT DISTINCT SUBSTR(zaman, 1, 10) g FROM ' . self::TABLO . ' WHERE zaman >= ? ORDER BY g', [$bas . ' 00:00:00']));
        $sonAktarim = hrtime(true);
        foreach ($gunler as $g) {
            if ($g > $bugun) {
                continue;
            }
            if ($gercekZaman && (hrtime(true) - $sonAktarim) / 1e9 > self::AKTARIM_ARA) {
                try {
                    self::aktar($db, time()); // kilidi kısa süre alır; bekleyen kuyruk birikmesin
                } catch (\Throwable $e) {
                    \App\Core\Logger::error('Yeniden hesaplama sırasında kuyruk aktarılamadı (' . self::hataOzeti($e) . ')');
                }
                $sonAktarim = hrtime(true);
            }
            self::kilitle(true);
            try {
                $s = self::gunuYenidenKur($db, $g);
                if ($g < $bugun) {
                    self::gunuOzetle($db, $g);
                }
            } finally {
                self::birak();
            }
            $out['gun']++;
            $out['satir'] += $s['satir'];
            $out['ziyaret'] += $s['ziyaret'];
            if ($ilerleme !== null) {
                $ilerleme($g . ': ' . $s['satir'] . ' satır, ' . $s['ziyaret'] . ' ziyaret, sınıf i/s/b/iç ' . implode('/', [$s['puan']['i'], $s['puan']['s'], $s['puan']['b'], $s['puan']['ic']]));
            }
        }
        $db->query('UPDATE settings SET svalue = ?, updated_at = ? WHERE skey = ?', [(string) self::SINIFLAMA_SURUM, Database::now(), 'ziyaretci_siniflama_surum']);
        $out['sure_ms'] = (int) ((hrtime(true) - $t0) / 1e6);
        return $out;
    }

    /** Yeniden hesaplamada iki gün arasında bekleyen kuyruğun aktarılacağı en kısa aralık (sn). */
    public const AKTARIM_ARA = 20;
    /** gunuYenidenKur'un satırları okuduğu parça boyu (bellek; m6). Testler küçültebilir. */
    public static int $yenidenParca = 20000;

    /**
     * Bir günün ziyaretlerini ve puanlarını ayrıntıdan baştan kurar (Oturum + puanla + kovaAyir). Satırlar
     * parçalarla ($yenidenParca), tam UA olmadan okunur (UA yalnız aile sütunu boş, maskelenmemiş 0082 öncesi satırlarda; m6) ve aynı motor
     * nesnesine sırayla verilir. Eksik UA-ailesi tam UA'dan doldurulur. Tek işlem.
     * @return array{satir: int, ziyaret: int, puan: array{i: int, s: int, b: int, ic: int}}
     */
    public static function gunuYenidenKur(Database $db, string $gun): array
    {
        $a = [$gun . ' 00:00:00', self::sonrakiGun($gun)];
        $pdo = $db->pdo();
        $pdo->beginTransaction();
        try {
            $db->query('DELETE FROM ' . self::ZIYARET . ' WHERE gun = ?', [$gun]);
            $motor = new Oturum();
            $yeni = static fn (array $r, string $kanal): int => self::yeniZiyaret($db, $r, $kanal);
            $zidler = [];
            $satir = 0;
            $son = ['', 0];
            do {
                $kosul = $son[0] === '' ? '' : ' AND (zaman > ? OR (zaman = ? AND id > ?))';
                $rows = $db->fetchAll("SELECT id, zaman, ziyaretci, yontem, yol, durum, cihaz, ulke, kaynak, motor, CASE WHEN aile = '' AND maskeli = 0 THEN ua ELSE '' END ua,"
                    . ' ic_onceki, dil, aile, maskeli, sinif, bot_puan, ic FROM ' . self::TABLO . ' WHERE zaman >= ? AND zaman < ?' . $kosul
                    . ' ORDER BY zaman, id LIMIT ' . max(1, self::$yenidenParca), $son[0] === '' ? $a : array_merge($a, [$son[0], $son[0], $son[1]]));
                if (!$rows) {
                    break;
                }
                $son = [(string) $rows[count($rows) - 1]['zaman'], (int) $rows[count($rows) - 1]['id']];
                $satir += count($rows);
                $aileGrup = [];
                foreach ($rows as $i => $r) {
                    if ((string) $r['aile'] === '' && (int) $r['maskeli'] === 0 && ($aile = Kimlik::aile((string) $r['ua'])) !== '') {
                        $rows[$i]['aile'] = $aile;
                        $aileGrup[$aile][] = (int) $r['id'];
                    }
                    unset($rows[$i]['ua']);
                }
                foreach ($aileGrup as $aile => $ids) {
                    foreach (array_chunk($ids, 500) as $p) {
                        $db->query('UPDATE ' . self::TABLO . ' SET aile = ? WHERE id IN (' . implode(',', array_fill(0, count($p), '?')) . ')', array_merge([$aile], $p));
                    }
                }
                $atanmis = $motor->ata($rows, $yeni);
                unset($rows);
                $grup = [];
                $girisler = [];
                foreach ($atanmis as $r) {
                    $grup[(int) $r['ziyaret_id'] . "\n" . $r['kanal']][] = (int) $r['id'];
                    if ((int) $r['giris'] === 1) {
                        $girisler[] = (int) $r['id'];
                    }
                    $zidler[(int) $r['ziyaret_id']] = true;
                }
                unset($atanmis);
                foreach ($grup as $anahtar => $ids) {
                    [$zid, $kanal] = explode("\n", $anahtar, 2);
                    foreach (array_chunk($ids, 500) as $p) {
                        $db->query('UPDATE ' . self::TABLO . ' SET ziyaret_id = ?, kanal = ?, giris = 0 WHERE id IN (' . implode(',', array_fill(0, count($p), '?')) . ')',
                            array_merge([(int) $zid, $kanal], $p));
                    }
                }
                foreach (array_chunk($girisler, 500) as $p) {
                    $db->query('UPDATE ' . self::TABLO . ' SET giris = 1 WHERE id IN (' . implode(',', array_fill(0, count($p), '?')) . ')', $p);
                }
            } while (true);
            $zidler = array_keys($zidler);
            self::ziyaretleriGuncelle($db, $zidler);
            $puan = self::puanla($db, $gun);
            self::kovaAyir($db, $zidler);
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        return ['satir' => $satir, 'ziyaret' => (int) $db->value('SELECT COUNT(*) FROM ' . self::ZIYARET . ' WHERE gun = ?', [$gun]), 'puan' => $puan];
    }

    /**
     * Bugünden önceki günlerin tuzlarını siler ("gün bitince imha"). Özet istek anında, o günün tuzuyla üretilir; aktarım ve
     * gün özeti tuza hiç ihtiyaç duymaz, bu yüzden dünkü tuz da tutulmaz. Silmeyi tetikleyenler: yeni günün ilk isteği
     * (Kayit::tuz yeni tuzu üretince), her aktarım ve bakım cron'u.
     */
    public static function tuzTemizle(?int $simdi = null): int
    {
        $simdi ??= time();
        $bugun = date('Y-m-d', $simdi);
        $n = 0;
        foreach (glob(Kayit::dizin() . '/tuz-*') ?: [] as $f) {
            $g = substr(basename($f), 4);
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $g) && $g < $bugun) {
                @unlink($f) && $n++;
            }
        }
        $dun = date('Y-m-d', strtotime($bugun . ' -1 day'));
        foreach (glob(Kayit::dizin() . '/.cokip-*.json') ?: [] as $f) {
            if (preg_match('/^\.cokip-(\d{4}-\d{2}-\d{2})\.json$/', basename($f), $m) && $m[1] < $dun) {
                @unlink($f);
            }
        }
        return $n;
    }
}
