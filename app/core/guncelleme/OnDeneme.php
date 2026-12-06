<?php
declare(strict_types=1);

namespace App\Core\Guncelleme;

use App\Core\Config;
use App\Core\Database;
use App\Core\Settings;

/**
 * Ön deneme (canary, OG v2 §6, İP-4). İki taraf:
 *
 *  GELİŞTİRME (02:30, vgdev, `php app/cli/guncelle.php --on-deneme`): calistir() — kaynakları cron kuralıyla sorgular, gölgede dener
 *  ve geliştirme DB'sine GERÇEKTEN uygular (Yonetici::onDenemeKos), ardından 127.0.0.1 üzerinden HTTP duman (HttpDuman; önce/sonra,
 *  yalnız yeni sorunlar) ve seçili test alt kümesini (test DB'sinde, kod sinyali) koşar; sonra karar dosyasını atomik yazar.
 *  Uygulama sonrası duman bozulursa geliştirmedeki uygulamalar geri alınır.
 *
 *  CANLI (03:00, www-data, normal cron): denetle() — her otomatik aday için karar dosyasında aynı KİMLİK (kod|param|tür|anahtar|
 *  geçerlilik|yeni değer) ve aynı SON DURUM özeti (gölgede uygulama sonrası ham değerin sha256'sı) var mı bakar. Kip (ayar og_on_deneme):
 *   - kapali (varsayılan; cPanel): dosyaya hiç bakılmaz, yalnız gölge (bugünkü davranış).
 *   - izle   (ilk 7 gün): karşılaştırır, not düşer, DAVRANIŞI DEĞİŞTİRMEZ.
 *   - zorunlu: kapsanmayan aday (dosya yok / bozuk / bayat / kimlik yok / son durum farklı / ön deneme başarısız) otomatik UYGULANMAZ,
 *     onaya düşer (fail-closed). Kapsanan aday yine canlı gölgeden geçer (canlı gölge son sözü söyler).
 *
 * Güven sınırı: karar dosyası DEĞER TAŞIMAZ (yalnız sha256 özetleri ve durum sözcükleri). Ele geçirilmiş bir geliştirme ortamı en kötü
 * durumda canlıyı "uygulamamaya" ya da canlının kendi çektiği ve doğruladığı değeri uygulamaya zorlayabilir; yeni değer sokamaz.
 * Okumada: sembolik bağ reddi, ≤ 1 MB, JSON derinliği ≤ 8, alan türleri ve 64 haneli onaltılık özetler denetlenir.
 * Yol yalnız config.php'den (og_on_deneme_dosyasi) gelir; panelden değiştirilemez (dosya okuma ilkeli yaratmasın).
 */
final class OnDeneme
{
    public const SURUM = 1;
    public const KAPALI = 'kapali';
    public const IZLE = 'izle';
    public const ZORUNLU = 'zorunlu';
    public const KIPLER = [self::KAPALI, self::IZLE, self::ZORUNLU];
    public const AYAR = 'og_on_deneme';
    public const VARSAYILAN_DOSYA = '/var/lib/vergievi-og/on-deneme.json';
    public const AZAMI_BAYT = 1048576;
    /** Karar dosyası en çok bu kadar eski olabilir (02:30 koşusu 03:00'te ~0,5 sa; sunucu kapalıyken telafi koşusu için pay). */
    public const AZAMI_YAS_SN = 6 * 3600;
    /** Geliştirme koşusunun toplam süre sınırı (sn); aşılırsa karar 'zaman_asimi'. */
    public const SURE_SINIRI = 1200;

    public const SONUCLAR = ['gecti', 'kismi', 'basarisiz', 'zaman_asimi', 'yapilamadi'];
    public const KARARLAR = ['gecti', 'karantina', 'onay'];

    /**
     * Ön deneme test alt kümesi (TEST_DOSYA; dev/test-araclar.php virgüllü desen kabul eder). Gerekçe: docs/denetim/og-v2-mimari.md
     * "Uygulama durumu (dalga 2 — ön deneme)". Testler test DB'sinde koşar: YENİ DEĞERİ test etmez, "geliştirme kodu sağlam mı" sinyalidir.
     * _guncelleme.php, _guncelleme_kaynaklar_a/b.php alt kümede YOK: fikstürleri özel geliştirme paketinde, ön deneme kullanıcısı okuyamaz.
     */
    public const TEST_ALT_KUMESI = ['_guncelleme_golge', '_guncelleme_karantina', '_guncelleme_notlar', '_guncelleme_on_deneme', '_guncelleme_tuik_endeks',
        '_guncelleme_gib_takvim', '_og_panel', '_render', '_csp', '_oran_*', '_eksik_oran_sayfalari', '_parametre_donemi', '_yil_devri',
        '_dizi_parametre', '_ortak_parametre', '_takvim*'];

    /** @var callable(array<string, mixed>): array{ok: int, hata: int, cikis: int, sure_sn: float, durum: string, ozet: string} */
    private $testKosucu;

    /**
     * @param ?callable $testKosucu null → gerçek alt süreç (dev/test-araclar.php, MUHASEBE_TEST_KANAL=og); testler sahte verir
     */
    public function __construct(
        private ?Yonetici $yonetici = null,
        private ?HttpDuman $http = null,
        ?callable $testKosucu = null,
        private ?string $dosya = null,
        private bool $testler = true,
    ) {
        $this->testKosucu = $testKosucu ?? [self::class, 'altKumeKos'];
    }

    // ------------------------------------------------------------------ ortak

    public static function kip(): string
    {
        $k = trim(Settings::get(self::AYAR, self::KAPALI));
        return in_array($k, self::KIPLER, true) ? $k : self::KAPALI;
    }

    /** Ayar (yalnız CLI: guncelle.php --on-deneme-kipi=…). Etiketsiz 'guncelleme' grubu satırı (Site Ayarları'nda görünmez). */
    public static function kipAyarla(string $kip): void
    {
        if (!in_array($kip, self::KIPLER, true)) {
            throw new \InvalidArgumentException('Geçersiz ön deneme kipi.');
        }
        $db = Database::instance();
        if ($db->value('SELECT 1 FROM settings WHERE skey = ?', [self::AYAR])) {
            $db->update('settings', ['svalue' => $kip, 'updated_at' => Database::now()], 'skey = :k', ['k' => self::AYAR]);
        } else {
            $db->insert('settings', ['skey' => self::AYAR, 'svalue' => $kip, 'sgroup' => 'guncelleme', 'label' => '', 'updated_at' => Database::now()]);
        }
        Settings::flush();
    }

    public static function dosyaYolu(): string
    {
        $y = Config::get('og_on_deneme_dosyasi');
        return is_string($y) && $y !== '' ? $y : self::VARSAYILAN_DOSYA;
    }

    private function yol(): string
    {
        return $this->dosya ?? self::dosyaYolu();
    }

    /** Değişikliğin kimliği: aynı kaynak, aynı hedef, aynı YENİ değer (değerin kendisi dosyaya yazılmaz, yalnız özeti). */
    public static function kimlik(string $kod, array $d): string
    {
        return hash('sha256', (string) json_encode([$kod, (string) ($d['param'] ?? ''), (string) ($d['tur'] ?? ''), $d['anahtar'] ?? null,
            $d['valid_from'] ?? null, $d['deger'] ?? ($d['yeni'] ?? null)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION));
    }

    /**
     * Parametrenin gölgedeki uygulama sonrası son durum özeti: Golge 'son_durum' (hedef anahtarı "tablo|skey|valid_from" =>
     * sha256(ham değer)) içinden bu parametrenin hedefleri, sıralı. Hedef yoksa ''.
     * @param array<string, string> $sonDurum
     */
    public static function sonDurum(array $sonDurum, string $param): string
    {
        $s = [];
        foreach ($sonDurum as $h => $ozet) {
            $p = explode('|', (string) $h);
            if (($p[1] ?? null) === $param) {
                $s[(string) $h] = (string) $ozet;
            }
        }
        if ($s === []) {
            return '';
        }
        ksort($s);
        return hash('sha256', (string) json_encode($s));
    }

    /** OG çekirdeğinin kod imzası (app/core/guncelleme/**): farklıysa yalnız bilgi notu (canlı kodu canlı gölgesi denetler). */
    public static function kodImzasi(): string
    {
        $kok = APP_PATH . '/core/guncelleme';
        $out = [];
        if (is_dir($kok)) {
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($kok, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $f) {
                if ($f->isFile() && str_ends_with($f->getFilename(), '.php')) {
                    $out[substr($f->getPathname(), strlen($kok))] = (string) hash_file('sha256', $f->getPathname());
                }
            }
        }
        ksort($out);
        return hash('sha256', (string) json_encode($out));
    }

    private static function sonMigration(): string
    {
        try {
            return (string) Database::instance()->value('SELECT MAX(version) FROM schema_migrations');
        } catch (\Throwable) {
            return '';
        }
    }

    // ------------------------------------------------------------------ karar dosyası

    /** Atomik yazım: aynı klasörde geçici dosya (0640) + rename. Hedef sembolik bağsa yazmaz. */
    public static function dosyaYaz(string $yol, array $karar): bool
    {
        $dir = dirname($yol);
        if (!is_dir($dir) || is_link($yol)) {
            return false;
        }
        $json = json_encode($karar, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_PRESERVE_ZERO_FRACTION);
        if ($json === false) {
            return false;
        }
        $tmp = $dir . '/.on-deneme-' . bin2hex(random_bytes(6)) . '.tmp';
        $old = umask(0027);
        try {
            if (@file_put_contents($tmp, $json . "\n", LOCK_EX) === false) {
                return false;
            }
            @chmod($tmp, 0640);
            if (!@rename($tmp, $yol)) {
                @unlink($tmp);
                return false;
            }
            return true;
        } finally {
            umask($old);
        }
    }

    /**
     * Karar dosyasını okur ve doğrular.
     * @return array{durum: string, neden: string, karar: ?array} durum: yok | bozuk | bayat | gecerli
     */
    public static function dosyaOku(string $yol, \DateTimeImmutable $simdi, int $azamiYas = self::AZAMI_YAS_SN): array
    {
        $tz = new \DateTimeZone(Yonetici::SAAT_DILIMI);
        $simdi = $simdi->setTimezone($tz);
        clearstatcache(true, $yol);
        if (is_link($yol)) {
            return ['durum' => 'bozuk', 'neden' => 'Karar dosyası sembolik bağ; okunmadı.', 'karar' => null];
        }
        if (!is_file($yol)) {
            return ['durum' => 'yok', 'neden' => 'Ön deneme karar dosyası yok.', 'karar' => null];
        }
        $boy = @filesize($yol);
        if ($boy === false || $boy > self::AZAMI_BAYT) {
            return ['durum' => 'bozuk', 'neden' => 'Karar dosyası okunamadı ya da çok büyük.', 'karar' => null];
        }
        $ham = @file_get_contents($yol, false, null, 0, self::AZAMI_BAYT + 1);
        if (!is_string($ham)) {
            return ['durum' => 'bozuk', 'neden' => 'Karar dosyası okunamadı (izin?).', 'karar' => null];
        }
        try {
            $k = json_decode($ham, true, 8, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return ['durum' => 'bozuk', 'neden' => 'Karar dosyası geçerli JSON değil.', 'karar' => null];
        }
        $hex = static fn ($v): bool => is_string($v) && preg_match('/^[0-9a-f]{64}$/', $v) === 1;
        $hexBos = static fn ($v): bool => $v === '' || $hex($v);
        if (!is_array($k) || ($k['surum'] ?? null) !== self::SURUM || !is_string($k['kosu'] ?? null) || !is_string($k['bitis'] ?? null)
            || !in_array($k['sonuc'] ?? null, self::SONUCLAR, true) || !is_array($k['degisiklikler'] ?? null) || count($k['degisiklikler']) > 5000) {
            return ['durum' => 'bozuk', 'neden' => 'Karar dosyasının biçimi tanınmıyor.', 'karar' => null];
        }
        foreach ($k['degisiklikler'] as $d) {
            if (!is_array($d) || !$hex($d['kimlik'] ?? null) || !$hexBos($d['son_durum'] ?? null) || !in_array($d['karar'] ?? null, self::KARARLAR, true)) {
                return ['durum' => 'bozuk', 'neden' => 'Karar dosyasında geçersiz değişiklik kaydı.', 'karar' => null];
            }
        }
        try {
            $bitis = new \DateTimeImmutable($k['bitis']);
        } catch (\Throwable) {
            return ['durum' => 'bozuk', 'neden' => 'Karar dosyasında bitiş zamanı geçersiz.', 'karar' => null];
        }
        $yas = $simdi->getTimestamp() - $bitis->getTimestamp();
        if ($k['kosu'] !== $simdi->format('Y-m-d') || $yas < 0 || $yas > $azamiYas) {
            return ['durum' => 'bayat', 'neden' => 'Karar dosyası bayat (koşu ' . mb_substr((string) $k['kosu'], 0, 10) . ').', 'karar' => $k];
        }
        return ['durum' => 'gecerli', 'neden' => '', 'karar' => $k];
    }

    /**
     * Tek adayın kapsama kararı. @return array{kapsam: string, neden: string}
     * kapsam: kapsandi | veto | kapsanmadi | son_durum_farkli
     */
    public static function kapsam(array $dosya, string $kimlik, string $sonDurum): array
    {
        if ($dosya['durum'] !== 'gecerli') {
            return ['kapsam' => 'kapsanmadi', 'neden' => $dosya['neden']];
        }
        $k = $dosya['karar'];
        $kayit = null;
        foreach ($k['degisiklikler'] as $d) {
            if (hash_equals((string) $d['kimlik'], $kimlik)) {
                $kayit = $d;
                break;
            }
        }
        if (!in_array($k['sonuc'], ['gecti', 'kismi'], true)) {
            return ['kapsam' => 'veto', 'neden' => 'Ön deneme sonucu: ' . $k['sonuc'] . '.'];
        }
        if ($kayit === null) {
            return ['kapsam' => 'kapsanmadi', 'neden' => 'Değişiklik ön denemede yoktu (veri sapması ya da sonradan yayımlandı).'];
        }
        if ($kayit['karar'] !== 'gecti') {
            return ['kapsam' => 'veto', 'neden' => 'Ön denemede ' . ($kayit['karar'] === 'karantina' ? 'karantinaya alındı' : 'onaya düştü') . '.'];
        }
        if (!hash_equals((string) $kayit['son_durum'], $sonDurum)) {
            return ['kapsam' => 'son_durum_farkli', 'neden' => 'Ön denemedeki son durum canlıdan farklı (geliştirme verisi sapmış; gece eşitlemesini denetleyin).'];
        }
        return ['kapsam' => 'kapsandi', 'neden' => ''];
    }

    // ------------------------------------------------------------------ canlı (A8)

    /**
     * Canlı A8: cron listesindeki otomatik adayları karar dosyasıyla karşılaştırır. 'kapali' kipinde hiçbir şey yapmaz.
     * $gunIci (denetim m3, 2026-12-05): gün içi ek koşu (12:00/15:00/17:30). O gün 02:30'da yazılmış dosya yaş sınırı (AZAMI_YAS_SN)
     * olmadan kabul edilir — koşu günü yine aynı olmalı ve aday yine kimlik + son durumla eşleşmeli (yeni/sapmış aday zorunlu kipte onaya
     * düşer; fail-closed korunur). Aday yokken "dosya kullanılamadı" uyarısı yalnız günlük koşuda düşer (gün içinde rozet şişmez).
     * @param array<int, array<string, mixed>> $liste Yonetici::degerlendir kayıtları (paketGolge sonrası; golge.son_durum dolu)
     * @return array{kip: string, dosya: string, cikarilan: int, ozet: array<string, array<int, array<string, string>>>}
     *         $liste yerinde değişir: zorunlu kipte kapsanmayan adaylar çıkarılır (guvenli=false + neden), her kayda 'on_deneme' eklenir.
     */
    public static function denetle(array &$liste, \DateTimeImmutable $simdi, ?string $yol = null, ?string $kip = null, bool $gunIci = false): array
    {
        $kip ??= self::kip();
        $out = ['kip' => $kip, 'dosya' => '', 'cikarilan' => 0, 'ozet' => []];
        if ($kip === self::KAPALI) {
            return $out;
        }
        $varMi = false;
        foreach ($liste as $a) {
            if ($a['adaylar'] !== [] && ($a['golge']['durum'] ?? null) === Golge::GECTI) {
                $varMi = true;
                break;
            }
        }
        $dosya = self::dosyaOku($yol ?? self::dosyaYolu(), $simdi, $gunIci ? 86400 : self::AZAMI_YAS_SN);
        $out['dosya'] = $dosya['durum'];
        if ($dosya['durum'] === 'gecerli' && (string) ($dosya['karar']['kod']['og_imza'] ?? '') !== self::kodImzasi()) {
            Notlar::ekle(Notlar::BILGI, 'on_deneme', 'Ön deneme farklı OG kod sürümünde yapıldı (canlı kodu canlı gölgesi denetler).', ['kip' => $kip]);
        }
        if (!$varMi) {
            if ($dosya['durum'] !== 'gecerli' && $kip === self::ZORUNLU && !$gunIci) {
                Notlar::ekle(Notlar::UYARI, 'on_deneme', 'Ön deneme karar dosyası kullanılamadı: ' . $dosya['neden'], ['kip' => $kip, 'dosya' => $dosya['durum']]);
            }
            return $out;
        }
        foreach ($liste as $i => $a) {
            if ($a['adaylar'] === [] || ($a['golge']['durum'] ?? null) !== Golge::GECTI) {
                continue;
            }
            $son = (array) ($a['golge']['son_durum'] ?? []);
            $kalan = [];
            $ozet = [];
            foreach ($a['adaylar'] as $j) {
                $d = $a['degs'][$j];
                $kp = self::kapsam($dosya, self::kimlik((string) $a['kod'], $d), self::sonDurum($son, (string) $d['param']));
                $ozet[] = ['param' => (string) $d['param'], 'anahtar' => (string) ($d['anahtar'] ?? $d['valid_from'] ?? ''), 'kapsam' => $kp['kapsam'], 'neden' => $kp['neden']];
                if ($kp['kapsam'] === 'kapsandi' || $kip !== self::ZORUNLU) {
                    $kalan[] = $j;
                    continue;
                }
                $liste[$i]['degs'][$j]['guvenli'] = false;
                $liste[$i]['degs'][$j]['neden'] = trim(($d['neden'] ?? '') . ' Ön deneme: ' . $kp['neden'] . ' Otomatik uygulanmadı, onay gerekir.');
                $out['cikarilan']++;
            }
            $liste[$i]['on_deneme'] = ['kip' => $kip, 'dosya' => $dosya['durum'], 'adaylar' => $ozet];
            $out['ozet'][(string) $a['kod']] = $ozet;
            $kapsanmayan = array_values(array_filter($ozet, static fn (array $o): bool => $o['kapsam'] !== 'kapsandi'));
            if ($kip === self::ZORUNLU) {
                $liste[$i]['adaylar'] = $kalan;
                if ($kapsanmayan !== []) {
                    Notlar::ekle(Notlar::UYARI, 'on_deneme', 'Ön deneme kapsamadı: ' . count($kapsanmayan) . ' otomatik değişiklik onaya düştü (' . $kapsanmayan[0]['kapsam'] . ').',
                        ['kip' => $kip, 'adaylar' => $ozet], (string) $a['kod']);
                }
            } else {
                Notlar::ekle($kapsanmayan === [] ? Notlar::BILGI : Notlar::UYARI, 'on_deneme', 'Ön deneme (izle): ' . (count($ozet) - count($kapsanmayan)) . ' kapsandı, '
                    . count($kapsanmayan) . ' kapsanmadı' . ($kapsanmayan !== [] ? ' (' . $kapsanmayan[0]['kapsam'] . '); zorunlu kipte onaya düşerdi' : '') . '. Davranış değişmedi.',
                    ['kip' => $kip, 'adaylar' => $ozet], (string) $a['kod']);
            }
        }
        return $out;
    }

    // ------------------------------------------------------------------ geliştirme (02:30)

    /**
     * Geliştirme koşusu: uygula + duman + test alt kümesi + karar dosyası. @return array<string, mixed> karar (dosyaya yazılan) + 'yazildi'
     */
    public function calistir(?\DateTimeImmutable $simdi = null): array
    {
        $tz = new \DateTimeZone(Yonetici::SAAT_DILIMI);
        $simdi ??= new \DateTimeImmutable('now', $tz);
        $t0 = microtime(true);
        $karar = ['surum' => self::SURUM, 'kosu' => $simdi->setTimezone($tz)->format('Y-m-d'), 'baslangic' => $simdi->setTimezone($tz)->format(DATE_ATOM),
            'bitis' => '', 'kod' => ['migration' => self::sonMigration(), 'og_imza' => self::kodImzasi()], 'sonuc' => 'yapilamadi', 'neden' => '',
            'testler' => null, 'duman' => null, 'kaynaklar' => [], 'degisiklikler' => []];
        $y = $this->yonetici ?? new Yonetici();
        $http = $this->http;
        $onceHttp = null;
        try {
            $r = $y->onDenemeKos(function () use (&$onceHttp, $http): void {
                // Uygulamadan hemen önce taban HTTP dumanı (yalnız uygulanacak bir şey varsa çağrılır)
                $onceHttp = ($http ?? new HttpDuman())->tara();
            });
        } catch (\Throwable $e) {
            \App\Core\Logger::error('Ön deneme: ' . $e->getMessage());
            $r = ['calisti' => false, 'neden' => 'hata', 'kaynaklar' => []];
        }
        if (!$r['calisti']) {
            $karar['neden'] = ['kilitli' => 'Başka bir güncelleme koşusu sürüyor.', 'kilit_yazilamiyor' => 'Kilit dosyası yazılamıyor.',
                'tablo_yok' => 'guncelleme_* tabloları yok.', 'hata' => 'Beklenmeyen hata (ayrıntı hata günlüğünde).'][$r['neden']] ?? (string) $r['neden'];
            return $this->bitir($karar, $tz);
        }
        $uygulanan = [];
        $karantinaTum = false;
        foreach ($r['kaynaklar'] as $k) {
            $karar['kaynaklar'][] = ['kod' => $k['kod'], 'durum' => $k['durum'], 'golge' => $k['golge_durum']];
            foreach ($k['adaylar'] as $d) {
                $karar['degisiklikler'][] = ['kimlik' => self::kimlik((string) $k['kod'], $d), 'son_durum' => self::sonDurum((array) $k['son_durum'], (string) $d['param']),
                    'karar' => !empty($d['uygulandi']) ? 'gecti' : (!empty($d['karantina']) ? 'karantina' : 'onay'), 'kod' => (string) $k['kod'], 'param' => (string) $d['param']];
            }
            if ($k['uygulandi'] && $k['gecmis_id'] !== null) {
                $uygulanan[] = (int) $k['gecmis_id'];
            }
        }
        $sorun = '';
        if ($uygulanan !== []) {
            // 1) HTTP duman (gerçek web yığını; önce/sonra karşılaştırmalı)
            $sonraHttp = ($http ?? new HttpDuman())->tara();
            $hd = HttpDuman::karsilastir($onceHttp, $sonraHttp);
            $karar['duman'] = ['durum' => $hd['durum'], 'sayfa' => $hd['sayfa'], 'hata' => count($hd['sorunlar']), 'sorunlar' => array_slice($hd['sorunlar'], 0, 10),
                'onceden' => count($hd['onceden']), 'sure_ms' => $hd['sure_ms']];
            if ($hd['durum'] === HttpDuman::BASARISIZ) {
                $sorun = 'HTTP duman: ' . ($hd['sorunlar'][0] ?? '?');
                $karantinaTum = true;
            } elseif ($hd['durum'] === HttpDuman::YAPILAMADI) {
                $sorun = 'HTTP duman yapılamadı: ' . $hd['neden'];
            }
            // 2) Test alt kümesi (kod sinyali; yeni değeri test etmez)
            $kalanSure = self::SURE_SINIRI - (microtime(true) - $t0);
            if ($sorun === '' && $this->testler) {
                if ($kalanSure < 60) {
                    $karar['sonuc'] = 'zaman_asimi';
                    $sorun = 'Test için süre kalmadı.';
                } else {
                    $t = ($this->testKosucu)(['desenler' => self::TEST_ALT_KUMESI, 'sure_siniri' => (int) $kalanSure]);
                    $karar['testler'] = ['alt_kume' => $t['durum'], 'ok' => $t['ok'], 'hata' => $t['hata'], 'sure_sn' => $t['sure_sn'], 'ozet' => mb_substr((string) $t['ozet'], 0, 300)];
                    if ($t['durum'] === 'zaman_asimi') {
                        $karar['sonuc'] = 'zaman_asimi';
                        $sorun = 'Test alt kümesi süre sınırını aştı.';
                    } elseif ($t['durum'] !== 'gecti') {
                        $sorun = 'Test alt kümesi: ' . $t['hata'] . ' hata.';
                    }
                }
            }
        }
        if ($karantinaTum) {
            // Değer geliştirme sitesini bozdu: geliştirmede geri al (site kullanılabilir kalsın), değişiklikler karantina sayılır
            foreach (array_reverse($uygulanan) as $id) {
                try {
                    $y->geriAl($id, 0);
                } catch (\Throwable $e) {
                    $sorun .= ' Geri alma #' . $id . ' başarısız: ' . mb_substr($e->getMessage(), 0, 120);
                }
            }
            foreach ($karar['degisiklikler'] as &$d) {
                if ($d['karar'] === 'gecti') {
                    $d['karar'] = 'karantina';
                }
            }
            unset($d);
            Notlar::ekle(Notlar::UYARI, 'on_deneme', 'Ön deneme başarısız; geliştirmedeki uygulamalar geri alındı: ' . $sorun, ['gecmis' => $uygulanan]);
        }
        if (microtime(true) - $t0 > self::SURE_SINIRI && $karar['sonuc'] !== 'zaman_asimi') {
            $karar['sonuc'] = 'zaman_asimi';
            $sorun = trim($sorun . ' Süre sınırı aşıldı.');
        }
        if ($karar['sonuc'] !== 'zaman_asimi') {
            $gecmeyen = array_filter($karar['degisiklikler'], static fn (array $d): bool => $d['karar'] !== 'gecti');
            $karar['sonuc'] = $sorun !== '' ? 'basarisiz' : ($gecmeyen !== [] ? 'kismi' : 'gecti');
        }
        $karar['neden'] = mb_substr(trim($sorun), 0, 500);
        return $this->bitir($karar, $tz);
    }

    private function bitir(array $karar, \DateTimeZone $tz): array
    {
        $karar['bitis'] = (new \DateTimeImmutable('now', $tz))->format(DATE_ATOM);
        $karar['yazildi'] = self::dosyaYaz($this->yol(), array_diff_key($karar, ['yazildi' => 1]));
        return $karar;
    }

    /**
     * Gerçek test alt kümesi: ayrı PHP süreci, test kanalı 'og' (veritabanı <test_name>_og — kurulum adımı), TEST_DOSYA virgüllü desen.
     * @param array{desenler: string[], sure_siniri: int, kanal?: string} $p
     * @return array{ok: int, hata: int, cikis: int, sure_sn: float, durum: string, ozet: string}
     */
    public static function altKumeKos(array $p): array
    {
        $t0 = microtime(true);
        $kok = ROOT_PATH;
        $cmd = [PHP_BINARY];
        if (is_file($kok . '/dev/php-dev-linux.ini')) {
            array_push($cmd, '-c', $kok . '/dev/php-dev-linux.ini');
        }
        $cmd[] = $kok . '/dev/test-araclar.php';
        if (!is_file($kok . '/dev/test-araclar.php')) {
            return ['ok' => 0, 'hata' => 0, 'cikis' => -1, 'sure_sn' => 0.0, 'durum' => 'yapilamadi', 'ozet' => 'dev/test-araclar.php yok.'];
        }
        $kanal = preg_match('/^[a-z0-9]{1,16}$/', (string) ($p['kanal'] ?? '')) ? (string) $p['kanal'] : 'og';
        $env = ['PATH' => (string) getenv('PATH'), 'MUHASEBE_TEST_KANAL' => $kanal, 'TEST_DOSYA' => implode(',', $p['desenler']), 'LANG' => 'C.UTF-8'];
        $out = tempnam(sys_get_temp_dir(), 'og-test');
        $proc = proc_open($cmd, [0 => ['file', '/dev/null', 'r'], 1 => ['file', $out, 'w'], 2 => ['redirect', 1]], $pipes, $kok, $env);
        if (!is_resource($proc)) {
            @unlink($out);
            return ['ok' => 0, 'hata' => 0, 'cikis' => -1, 'sure_sn' => 0.0, 'durum' => 'yapilamadi', 'ozet' => 'Test süreci başlatılamadı.'];
        }
        $son = $t0 + max(30, $p['sure_siniri']);
        $zamanAsimi = false;
        while (($st = proc_get_status($proc))['running']) {
            if (microtime(true) > $son) {
                proc_terminate($proc, 9);
                $zamanAsimi = true;
                break;
            }
            usleep(200000);
        }
        $cikis = $zamanAsimi ? -1 : (int) $st['exitcode'];
        proc_close($proc);
        $metin = (string) @file_get_contents($out);
        @unlink($out);
        $ok = $hata = 0;
        if (preg_match_all('/^(\d+) başarılı, (\d+) hatalı$/mu', $metin, $m)) {
            $ok = (int) end($m[1]);
            $hata = (int) end($m[2]);
        }
        $ilkHata = preg_match('/^HATA: (.{0,200})$/mu', $metin, $h) ? $h[1] : '';
        $durum = $zamanAsimi ? 'zaman_asimi' : ($cikis === 0 && $hata === 0 && $ok > 0 ? 'gecti' : 'basarisiz');
        return ['ok' => $ok, 'hata' => $hata, 'cikis' => $cikis, 'sure_sn' => round(microtime(true) - $t0, 1), 'durum' => $durum,
            'ozet' => $durum === 'gecti' ? '' : ($ilkHata !== '' ? $ilkHata : mb_substr(trim(substr($metin, -400)), 0, 300))];
    }
}
