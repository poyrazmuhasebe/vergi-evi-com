<?php
declare(strict_types=1);

namespace App\Core\Guncelleme;

use App\Core\Cache;
use App\Core\Database;
use App\Core\Logger;

/**
 * Güncelleme notlarının kalıcı hedefi (OG v2 İP-3; migration 0081): guncelleme_not tablosu + storage/logs/guncelleme-notlari.log.
 * Notlar::ekle varsayılan olarak bu hedefe yazar (Notlar::hedef(null) kapatır). Panel (İP-7) okuma/okundu işlemlerini buradan yapar.
 *
 * Kurallar (§4): başlık kodun kalıbıdır (Notlar::temizle); kaynaktan gelen metin yalnız ayrinti JSON'unda durur ve görünümde e() ile
 * basılır. Not dosyasında kişisel veri yok (yönetici adı/IP yazılmaz; yalnız zaman, önem, kaynak kodu, başlık). Gölge kipinde (Golge
 * işlemi açıkken) hiçbir şey yazılmaz: yazım geri alınacak işlemin içinde kalır ve dosyaya yan etki sızmaz.
 * Yineleme: aynı gün + önem + tür + kaynak + geçmiş kaydı + başlık bir kez yazılır (UNIQUE ozet). Gece özeti günde tek satırdır (güncellenir).
 */
final class NotDeposu implements NotHedefi
{
    public const DURUMLAR = ['acik', 'okundu', 'kapatildi'];
    /** Okunmuş (ya da sistemce kapatılmış) BİLGİ notlarının saklama süresi (kullanıcı kararı S9: 180 gün). Uyarı/alarm silinmez. */
    public const SAKLAMA_GUN = 180;
    public const SAYFA_BOYU = 50;
    public const DOSYA = '/logs/guncelleme-notlari.log';

    /** @var array<string, bool> bağlantı başına tablo var mı (istek içi) */
    private static array $hazir = [];
    private static ?array $rozet = null;

    public function __construct(private ?Database $db = null)
    {
    }

    private function db(): Database
    {
        return $this->db ?? Database::instance();
    }

    public static function tabloHazir(?Database $db = null): bool
    {
        $db ??= Database::instance();
        $k = (string) spl_object_id($db);
        if (!isset(self::$hazir[$k])) {
            try {
                $db->value('SELECT COUNT(*) FROM guncelleme_not WHERE id = 0');
                self::$hazir[$k] = true;
            } catch (\Throwable) {
                // Tablo yok (0081 uygulanmamış): sonuç önbelleğe alınmaz, migration sonrası aynı süreçte de görülür
                return false;
            }
        }
        return self::$hazir[$k];
    }

    /** NotHedefi: tabloya ve not dosyasına yazar. */
    public function yaz(array $not): void
    {
        if (Cache::golgede()) {
            return;
        }
        $db = $this->db();
        $onem = in_array($not['onem'] ?? '', Notlar::ONEMLER, true) ? (string) $not['onem'] : Notlar::UYARI;
        $tur = (string) ($not['tur'] ?? '');
        $kod = isset($not['kod']) && $not['kod'] !== '' ? (string) $not['kod'] : null;
        $gecmisId = isset($not['gecmis_id']) ? (int) $not['gecmis_id'] : null;
        $baslik = Notlar::temizle((string) ($not['baslik'] ?? ''), 200);
        $zaman = (string) ($not['zaman'] ?? date('Y-m-d H:i:s'));
        $kosu = isset($not['kosu']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $not['kosu']) ? (string) $not['kosu'] : substr($zaman, 0, 10);
        $ayrinti = is_array($not['ayrinti'] ?? null) ? $not['ayrinti'] : [];
        $json = (string) json_encode($ayrinti, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR);
        if (strlen($json) > 60000) {
            $json = (string) json_encode(['kisaltildi' => true, 'mesaj' => mb_substr((string) ($ayrinti['mesaj'] ?? ''), 0, 500)], JSON_UNESCAPED_UNICODE);
        }
        // Gece özeti günde tek: aynı günün özeti varsa güncellenir; diğer notlar içerik özetiyle yinelenmez
        $ozet = $tur === 'ozet' ? hash('sha256', 'ozet|' . $kosu) : hash('sha256', implode('|', [$kosu, $onem, $tur, (string) $kod, (string) $gecmisId, $baslik]));
        $yeni = false;
        if (self::tabloHazir($db)) {
            $var = $db->value('SELECT id FROM guncelleme_not WHERE ozet = ?', [$ozet]);
            if ($var && $tur === 'ozet') {
                $db->update('guncelleme_not', ['zaman' => $zaman, 'baslik' => $baslik, 'ayrinti' => $json, 'durum' => 'acik', 'okuyan_id' => null, 'okunma' => null],
                    'id = :id', ['id' => (int) $var]);
                $yeni = true;
            } elseif (!$var) {
                try {
                    $db->insert('guncelleme_not', ['zaman' => $zaman, 'onem' => $onem, 'tur' => mb_substr($tur, 0, 30), 'kod' => $kod, 'gecmis_id' => $gecmisId,
                        'kosu' => $kosu, 'baslik' => $baslik, 'ayrinti' => $json, 'ozet' => $ozet, 'durum' => 'acik']);
                    $yeni = true;
                } catch (\PDOException) {
                    // eşzamanlı aynı not (UNIQUE): yinelenmez
                }
            }
            self::$rozet = null;
        } else {
            $yeni = true; // tablo yoksa en azından dosyaya
        }
        if ($yeni) {
            self::dosyayaYaz($zaman, $onem, $kod, $baslik);
        }
    }

    /** Not dosyası: tek satır düz metin `[zaman] ONEM kod: baslik` (satır sonu/ANSI temizlenmiş; günlük enjeksiyonu yok). */
    private static function dosyayaYaz(string $zaman, string $onem, ?string $kod, string $baslik): void
    {
        if (!defined('STORAGE_PATH')) {
            return;
        }
        $dosya = self::dosyaYolu();
        $satir = '[' . Notlar::temizle($zaman, 19) . '] ' . strtoupper($onem) . ' ' . ($kod ?? '-') . ': ' . Notlar::temizle($baslik, 200) . "\n";
        if (!is_dir(dirname($dosya))) {
            @mkdir(dirname($dosya), 0775, true);
        }
        $yeni = !is_file($dosya);
        if (@file_put_contents($dosya, $satir, FILE_APPEND | LOCK_EX) !== false && $yeni) {
            @chmod($dosya, 0664); // cron ve web kullanıcısı aynı grupta ise ikisi de yazabilsin
        }
        Logger::rotateIfLarge($dosya);
    }

    /** Test koşusunda (Config::isTest) kanalın önbellek klasöründe; geliştirme/canlı günlüğü kirletmez. */
    public static function dosyaYolu(): string
    {
        return \App\Core\Config::isTest() ? STORAGE_PATH . \App\Core\Config::testCacheDir() . '/guncelleme-notlari.log' : STORAGE_PATH . self::DOSYA;
    }

    /**
     * Menü rozeti: açık uyarı + alarm sayısı (bilgi sayılmaz). Tablo yoksa 0. İstek içinde bir kez sorgulanır.
     * @return array{uyari: int, alarm: int, toplam: int}
     */
    public static function rozet(): array
    {
        if (self::$rozet !== null) {
            return self::$rozet;
        }
        $r = ['uyari' => 0, 'alarm' => 0, 'toplam' => 0];
        try {
            if (self::tabloHazir()) {
                foreach (Database::instance()->fetchAll("SELECT onem, COUNT(*) AS n FROM guncelleme_not WHERE durum = 'acik' AND onem IN ('uyari', 'alarm') GROUP BY onem") as $x) {
                    $r[(string) $x['onem']] = (int) $x['n'];
                }
            }
        } catch (\Throwable) {
        }
        $r['toplam'] = $r['uyari'] + $r['alarm'];
        return self::$rozet = $r;
    }

    public static function rozetSifirla(): void
    {
        self::$rozet = null;
    }

    /**
     * Süzgeç: onem (bilgi|uyari|alarm), kod (kaynak), tur, okunmamis ('1' → yalnız açık).
     * @return array{0: string, 1: array<string, mixed>} (adlandırılmış parametreler: Database::update ile birlikte kullanılabilir)
     */
    private static function kosul(array $f): array
    {
        $w = [];
        $p = [];
        if (in_array($f['onem'] ?? '', Notlar::ONEMLER, true)) {
            $w[] = 'onem = :f_onem';
            $p['f_onem'] = $f['onem'];
        }
        if (is_string($f['kod'] ?? null) && preg_match('/^[a-z0-9_]{2,60}$/', $f['kod'])) {
            $w[] = 'kod = :f_kod';
            $p['f_kod'] = $f['kod'];
        }
        if (is_string($f['tur'] ?? null) && preg_match('/^[a-z0-9_]{2,30}$/', $f['tur'])) {
            $w[] = 'tur = :f_tur';
            $p['f_tur'] = $f['tur'];
        }
        if (($f['okunmamis'] ?? '') === '1') {
            $w[] = "durum = 'acik'";
        }
        return [$w ? ' WHERE ' . implode(' AND ', $w) : '', $p];
    }

    /** @return array{kayitlar: array, sayfa: int, sayfa_sayisi: int, toplam: int} */
    public function liste(array $f, int $sayfa = 1, int $boy = self::SAYFA_BOYU): array
    {
        $db = $this->db();
        [$w, $p] = self::kosul($f);
        $toplam = (int) $db->value('SELECT COUNT(*) FROM guncelleme_not' . $w, $p);
        $sayfaSayisi = max(1, (int) ceil($toplam / $boy));
        $sayfa = min(max(1, $sayfa), $sayfaSayisi);
        $rows = $db->fetchAll('SELECT * FROM guncelleme_not' . $w . ' ORDER BY id DESC LIMIT ' . (int) $boy . ' OFFSET ' . (int) (($sayfa - 1) * $boy), $p);
        return ['kayitlar' => array_map([self::class, 'satir'], $rows), 'sayfa' => $sayfa, 'sayfa_sayisi' => $sayfaSayisi, 'toplam' => $toplam];
    }

    /** Görünüm biçimi (ayrinti JSON çözülür). */
    public static function satir(array $r): array
    {
        $a = json_decode((string) ($r['ayrinti'] ?? ''), true);
        return [
            'id' => (int) $r['id'], 'zaman' => (string) $r['zaman'], 'onem' => (string) $r['onem'], 'tur' => (string) $r['tur'],
            'kod' => $r['kod'] !== null ? (string) $r['kod'] : null, 'gecmis_id' => $r['gecmis_id'] !== null ? (int) $r['gecmis_id'] : null,
            'kosu' => (string) ($r['kosu'] ?? ''), 'baslik' => (string) $r['baslik'], 'ayrinti' => is_array($a) ? $a : [],
            'durum' => (string) $r['durum'], 'okunma' => $r['okunma'] !== null ? (string) $r['okunma'] : null,
        ];
    }

    /**
     * Açık notları okundu işaretler. $idler boşsa ve $f verilmişse süzgece uyan TÜM açık notlar (toplu).
     * @param int[] $idler
     * @return int işaretlenen sayısı
     */
    public function okundu(array $idler, int $adminId, ?array $f = null): int
    {
        $db = $this->db();
        $alan = ['durum' => 'okundu', 'okuyan_id' => $adminId > 0 ? $adminId : null, 'okunma' => Database::now()];
        $idler = array_values(array_unique(array_filter(array_map('intval', $idler), static fn (int $i): bool => $i > 0)));
        if ($idler !== []) {
            $idler = array_slice($idler, 0, 500);
            $p = [];
            foreach ($idler as $i => $id) {
                $p['i' . $i] = $id;
            }
            $n = $db->update('guncelleme_not', $alan, "durum = 'acik' AND id IN (:" . implode(', :', array_keys($p)) . ')', $p);
        } elseif ($f !== null) {
            [$w, $p] = self::kosul($f + ['okunmamis' => '1']);
            $n = $db->update('guncelleme_not', $alan, substr($w, 7), $p);
        } else {
            $n = 0;
        }
        self::$rozet = null;
        return $n;
    }

    /**
     * Sistem kapatması (okuyan yok): ilgili geçmiş kaydının açık notları (öneri onaylandı/reddedildi/eskidi) ya da bir kaynağın belirli
     * türdeki açık notları (kaynak düzeldi → ardışık hata alarmı). @param string[] $turler
     */
    public static function kapat(?int $gecmisId, array $turler, ?string $kod = null): int
    {
        try {
            if (!self::tabloHazir() || $turler === [] || ($gecmisId === null && $kod === null)) {
                return 0;
            }
            $p = [];
            foreach (array_values($turler) as $i => $t) {
                $p['t' . $i] = (string) $t;
            }
            $w = "durum = 'acik' AND tur IN (:" . implode(', :', array_keys($p)) . ')';
            if ($gecmisId !== null) {
                $w .= ' AND gecmis_id = :g';
                $p['g'] = $gecmisId;
            }
            if ($kod !== null) {
                $w .= ' AND kod = :k';
                $p['k'] = $kod;
            }
            $n = Database::instance()->update('guncelleme_not', ['durum' => 'kapatildi', 'okunma' => Database::now()], $w, $p);
            self::$rozet = null;
            return $n;
        } catch (\Throwable $e) {
            Logger::error('Güncelleme notu kapatılamadı: ' . $e->getMessage());
            return 0;
        }
    }

    /** Bakım: SAKLAMA_GUN'den eski okunmuş/kapatılmış BİLGİ notlarını siler (uyarı ve alarm kalıcıdır). @return int silinen */
    public static function temizle(?Database $db = null, int $gun = self::SAKLAMA_GUN): int
    {
        $db ??= Database::instance();
        if (!self::tabloHazir($db)) {
            return 0;
        }
        return $db->delete('guncelleme_not', "onem = 'bilgi' AND durum <> 'acik' AND zaman < ?", [date('Y-m-d H:i:s', strtotime('-' . max(1, $gun) . ' days'))]);
    }

    /**
     * Panel ana sayfası ve notlar ekranı özeti.
     * @return array{alarm: int, uyari: int, bekleyen: int, karantina: int, ozet: ?array}
     */
    public static function ozetKutusu(): array
    {
        $db = Database::instance();
        $r = self::rozet();
        $out = ['alarm' => $r['alarm'], 'uyari' => $r['uyari'], 'bekleyen' => 0, 'karantina' => 0, 'ozet' => null];
        try {
            $out['bekleyen'] = (int) $db->value("SELECT COUNT(*) FROM guncelleme_gecmis WHERE onay_durumu = 'bekliyor'");
            $out['karantina'] = (int) $db->value("SELECT COUNT(*) FROM guncelleme_gecmis WHERE durum = 'karantina' AND zaman >= ?", [date('Y-m-d H:i:s', strtotime('-7 days'))]);
        } catch (\Throwable) {
        }
        try {
            if (self::tabloHazir($db)) {
                $o = $db->fetch("SELECT * FROM guncelleme_not WHERE tur = 'ozet' ORDER BY id DESC LIMIT 1");
                $out['ozet'] = $o ? self::satir($o) : null;
            }
        } catch (\Throwable) {
        }
        return $out;
    }
}
