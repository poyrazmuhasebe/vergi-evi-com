<?php
declare(strict_types=1);

namespace App\Core\Guncelleme;

use App\Core\Cache;
use App\Core\Database;
use App\Core\Logger;
use App\Core\Search;
use App\Core\Settings;
use App\Core\Tax;

/**
 * Gölge uygulama (OG v2 §2.2, aşama A7): değişiklik paketi TEK veritabanı işleminde gerçek yazma yoluyla (Uygulayici → Depo) yazılır,
 * tüm araç sayfaları ve formül taban testleri AYNI süreçte bu kaydedilmemiş değerlerle çalıştırılır, sonra ROLLBACK yapılır ve her
 * hedef geri okunarak "hiçbir şey kalmadı" doğrulanır. Ek süreç / exec / ikinci veritabanı gerekmez (cPanel uyumlu); InnoDB +
 * REPEATABLE-READ'de kaydedilmemiş değeri ziyaretçi bağlantıları görmez.
 *
 * Zorunlu korumalar (biri eksikse gölge BAŞLAMAZ → 'yapilamadi'; çağıran değişikliği onaya düşürür, uygulamaz):
 *  1. Cache::golgeKipi: dosya önbelleği okunmaz/yazılmaz/silinmez (Y3; Arama\Dizin ve RateLimit de uyar).
 *  2. İç içe işlem: Uygulayici'nın transaction'ı SAVEPOINT olur (Database, Y2).
 *  3. MySQL: innodb_lock_wait_timeout = 5 (oturum), süre sınırı (varsayılan 60 sn) her sayfa/araç sonrası denetlenir.
 *  4. Örtük commit nöbetçisi: her adımdan sonra inTransaction(); false ise yazımlar Uygulayici::geriAl ile geri alınır + ALARM.
 *  5. Geri okuma: ROLLBACK sonrası her hedef Depo::oku ile 'onceki'ye eşit olmalı; değilse ALARM.
 *  6. Statik bellekler (Tax, Settings, Formül, Arama, oran kutuları) gölgeye girerken ve çıkarken sıfırlanır — çıkışta dosyaya
 *     dokunmadan (sıfırlama gölge kipi açıkken yapılır, sonra kip kapanır).
 *
 * Sonuç ('durum'): 'gecti' | 'basarisiz' (kategori F ya da uygulama/biçim hatası; karantina) | 'yapilamadi' (koruma eksik, süre aşımı,
 * kilit; onaya düşer). 'alarm' true ise (örtük commit, geri okuma farkı) kullanıcı mutlaka görmeli. 'son_durum' hedef başına
 * uygulama SONRASI ham değerin sha256'sı: ön deneme (İP-4) kapsama kuralı için.
 */
final class Golge
{
    public const SURE_SINIRI = 60.0;
    /** Web isteğinde (panel "uygula"/onay) süre sınırı: PHP max_execution_time ve tarayıcı bekleme süresi içinde kalsın. */
    public const WEB_SURE_SINIRI = 20.0;
    public const KILIT_BEKLEME_SN = 5;

    public const GECTI = 'gecti';
    public const BASARISIZ = 'basarisiz';
    public const YAPILAMADI = 'yapilamadi';

    private static bool $aktif = false;

    public function __construct(
        private Depo $depo,
        private ?string $bugun = null,
        private ?Duman $duman = null,
        private float $sureSiniri = self::SURE_SINIRI,
    ) {
        if (PHP_SAPI !== 'cli') {
            $this->sureSiniri = min($this->sureSiniri, self::WEB_SURE_SINIRI);
        }
    }

    /** Şu an bir gölge denetimi sürüyor mu? */
    public static function aktif(): bool
    {
        return self::$aktif;
    }

    /**
     * @param array<int, array<string, mixed>> $degisiklikler Dogrulayici'dan geçmiş, uygulanacak değişiklikler
     * @return array{durum: string, neden: string, alarm: bool, sorunlar: string[], onceden: string[], etkilenen: string[],
     *               metin: string[], sayfa: int, vaka: int, degisen_vaka: int, yazim: int, son_durum: array<string, string>,
     *               iz: array<string, string[]>, sure_ms: int}
     */
    public function dene(array $degisiklikler): array
    {
        $t0 = hrtime(true);
        $s = ['durum' => self::YAPILAMADI, 'neden' => '', 'alarm' => false, 'sorunlar' => [], 'onceden' => [], 'etkilenen' => [], 'metin' => [],
            'sayfa' => 0, 'vaka' => 0, 'degisen_vaka' => 0, 'yazim' => 0, 'son_durum' => [], 'iz' => [], 'sure_ms' => 0];
        $bitir = static function (array $s) use ($t0): array {
            $s['sure_ms'] = (int) round((hrtime(true) - $t0) / 1e6);
            return $s;
        };
        if ($degisiklikler === []) {
            $s['durum'] = self::GECTI;
            return $bitir($s);
        }
        $db = $this->depo->db();
        if (self::$aktif || Cache::golgede()) {
            $s['neden'] = 'İç içe gölge denetimi desteklenmez.';
            return $bitir($s);
        }
        if (!in_array($db->driver(), ['mysql', 'sqlite'], true)) {
            $s['neden'] = 'Veritabanı sürücüsü gölge denetimini desteklemiyor.';
            return $bitir($s);
        }
        if ($db->inTransaction()) {
            $s['neden'] = 'Açık bir veritabanı işlemi var; gölge denetimi başlatılmadı.';
            return $bitir($s);
        }
        $duman = $this->duman ?? new Duman();
        $degisen = array_values(array_unique(array_map(static fn (array $d): string => (string) $d['param'], $degisiklikler)));
        $sonSure = microtime(true) + $this->sureSiniri;
        $kilitEski = null;
        $yazimlar = [];
        $ortukCommit = false;
        $kapanis = static function (): void {
            // Süreç gölgenin ortasında düşerse (fatal, exit): bağlantı kapanınca MySQL işlemi kendiliğinden geri alır; iz bırak
            if (Golge::aktif()) {
                Logger::error('Otomatik güncelleme: süreç gölge denetimi sırasında sonlandı (değişiklikler kaydedilmedi; işlem bağlantıyla geri alındı).');
            }
        };
        register_shutdown_function($kapanis);
        self::$aktif = true;
        Cache::golgeKipi(true);
        self::statikSifirla();
        try {
            if ($db->driver() === 'mysql') {
                $kilitEski = $db->value('SELECT @@SESSION.innodb_lock_wait_timeout');
                $db->pdo()->exec('SET SESSION innodb_lock_wait_timeout = ' . self::KILIT_BEKLEME_SN);
            }
            $nobetci = function () use ($db, $sonSure, &$ortukCommit): void {
                if (!$db->inTransaction()) {
                    $ortukCommit = true;
                    throw new GolgeKesildi('İşlem dışarıdan kapandı (örtük commit).');
                }
                if (microtime(true) > $sonSure) {
                    throw new GolgeKesildi('Gölge denetimi süre sınırını aştı (' . (int) $this->sureSiniri . ' sn).');
                }
            };
            $sureNobetci = function () use ($sonSure): void {
                if (microtime(true) > $sonSure) {
                    throw new GolgeKesildi('Gölge denetimi süre sınırını aştı (' . (int) $this->sureSiniri . ' sn).');
                }
            };
            // Taban (uygulama öncesi, aynı koşullarda): yalnız YENİ sorunlar sayılsın
            $once = ['sayfalar' => $duman->sayfalar($sureNobetci), 'testler' => $duman->tabanTestleri($sureNobetci)];
            self::statikSifirla();
            $db->begin();
            try {
                $yazimlar = (new Uygulayici($this->depo, $this->bugun))->uygula($degisiklikler);
            } catch (GuncellemeHatasi $e) {
                $s['durum'] = self::BASARISIZ;
                $s['neden'] = 'Gölgede uygulama başarısız: ' . $e->getMessage();
                $s['sorunlar'][] = $s['neden'];
                return $bitir($s);
            }
            $nobetci();
            $s['yazim'] = count($yazimlar);
            foreach ($yazimlar as $y) {
                $s['son_durum'][self::hedefAnahtari($y['hedef'])] = hash('sha256', (string) $y['sonraki']);
            }
            self::statikSifirla();
            $sonra = ['sayfalar' => $duman->sayfalar($nobetci)];
            $sonra['testler'] = $duman->tabanTestleri($nobetci);
            $sonra['ek'] = $duman->ekDenetimler();
            $nobetci();
            $k = Duman::karsilastir($once, $sonra, $degisen);
            $s['sayfa'] = $sonra['sayfalar']['sayfa'];
            $s['vaka'] = count($sonra['testler']);
            $s['iz'] = $sonra['sayfalar']['iz'];
            $s['sorunlar'] = $k['sorunlar'];
            $s['onceden'] = $k['onceden'];
            $s['etkilenen'] = $k['etkilenen'];
            $s['degisen_vaka'] = $k['degisen_vaka'];
            try {
                $s['metin'] = Duman::metinTaramasi($degisiklikler, $k['etkilenen']);
            } catch (\Throwable) {
                $s['metin'] = []; // bilgi amaçlı; hata denetimi durdurmaz
            }
            if ($k['sorunlar'] !== []) {
                $s['durum'] = self::BASARISIZ;
                $s['neden'] = 'Gölge duman denetimi başarısız: ' . $k['sorunlar'][0] . (count($k['sorunlar']) > 1 ? ' (+' . (count($k['sorunlar']) - 1) . ' sorun)' : '');
            } else {
                $s['durum'] = self::GECTI;
            }
        } catch (GolgeKesildi $e) {
            $s['durum'] = $ortukCommit ? self::BASARISIZ : self::YAPILAMADI;
            $s['neden'] = $e->getMessage();
            $s['sorunlar'][] = $e->getMessage();
        } catch (\Throwable $e) {
            Logger::error('Otomatik güncelleme gölge denetimi: ' . $e->getMessage());
            $s['durum'] = self::YAPILAMADI;
            $s['neden'] = 'Gölge denetimi beklenmeyen hatayla durdu (' . (new \ReflectionClass($e))->getShortName() . ').';
        } finally {
            if (!$db->rollBack() && $yazimlar !== []) {
                $ortukCommit = true;
            }
            self::statikSifirla(); // gölge kipi açıkken: dosyaya dokunmadan yalnız süreç belleği
            Cache::golgeKipi(false);
            self::$aktif = false;
            if ($kilitEski !== null) {
                try {
                    $db->pdo()->exec('SET SESSION innodb_lock_wait_timeout = ' . max(1, (int) $kilitEski));
                } catch (\Throwable) {
                }
            }
        }
        if ($ortukCommit) {
            // Değerler gerçekten kaydedildi: hemen geri al (ham önceki değerlerle) ve alarm ver
            $s['durum'] = self::BASARISIZ;
            $s['alarm'] = true;
            $s['neden'] = 'Gölge sırasında veritabanı işlemi dışarıdan kapandı (örtük commit); yazılan değerler geri alındı.';
            try {
                (new Uygulayici($this->depo, $this->bugun))->geriAl($yazimlar);
            } catch (\Throwable $e) {
                $s['neden'] = 'Gölge sırasında örtük commit oldu ve GERİ ALMA BAŞARISIZ: ' . $e->getMessage() . ' Parametre dönemlerini elle denetleyin.';
                Logger::error('Otomatik güncelleme: ' . $s['neden']);
            }
        }
        // Geri okuma: hiçbir hedefte gölge değeri kalmamalı
        foreach ($yazimlar as $y) {
            if ($this->depo->oku($y['hedef']) !== $y['onceki']) {
                $s['durum'] = self::BASARISIZ;
                $s['alarm'] = true;
                $s['neden'] = 'Gölge sonrası geri okuma farkı: ' . $y['hedef']['skey'] . ' önceki değerine dönmedi.';
                $s['sorunlar'][] = $s['neden'];
                Logger::error('Otomatik güncelleme: ' . $s['neden']);
                break;
            }
        }
        return $bitir($s);
    }

    /** Ön deneme / kapsama için hedef anahtarı: "tablo|skey|valid_from". */
    public static function hedefAnahtari(array $h): string
    {
        return $h['tablo'] . '|' . $h['skey'] . '|' . ($h['valid_from'] ?? '');
    }

    /** İstek içi statik bellekleri sıfırlar (gölge kipindeyken çağrılırsa dosya önbelleğine dokunmaz). */
    private static function statikSifirla(): void
    {
        Tax::flush();
        Tax::setDate(null);
        Settings::flush();
        Search::flush();
        \App\Core\RateWidgets::flush();
        if (class_exists(\App\Core\Formul\Arac::class)) {
            \App\Core\Formul\Arac::flush();
        }
    }
}
