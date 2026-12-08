<?php
declare(strict_types=1);

namespace App\Core\Formul;

use App\Core\Cache;
use App\Core\Database;
use App\Core\Logger;
use App\Core\Tax;

/**
 * Araç ↔ formül sistemi köprüsü. Aracın YAYINDAKİ formül sürümü varsa hesap onunla yapılır (sunucuda Calculator,
 * tarayıcıda assets/js/formul.js); yoksa ya da tanım bozuksa / çalışırken formül hatası verirse null döner ve araç
 * koddaki mevcut (yedek) hesabını kullanır. Doğrulama kuralı sağlanmazsa DogrulamaHatasi (InvalidArgumentException)
 * fırlatılır — araçların kullanıcıya hata gösterme akışıyla aynı.
 *
 * Yayındaki sürümler tek önbellek kaydında tutulur ('formuller_yayinda'); yönetim ekranı yayın değişince flush() çağırır.
 * Kod tarafındaki ilk tanım: app/tools/<modul>/formul.json (migration 0038 ve "Koddan içe aktar" bunu kullanır).
 */
final class Arac
{
    private static bool $kodYolu = false;
    /** Teşhis sayacı: yayındaki formülün çalıştırılma sayısı (dev/tests/formul-koruma.php nöbetin formüle ulaştığını doğrular). */
    public static int $cagriSayisi = 0;
    /** @var array<string, array{surum:int, tanim:array}>|null */
    private static ?array $yayinda = null;
    /** @var array<string, array|false> */
    private static array $derli = [];
    /** @var string[]|null */
    private static ?array $izinli = null;

    /**
     * Formülde param.x ile okunabilecek anahtarlar — AÇIK BEYAZ LİSTE (yalnız vergi/hesap parametreleri):
     * Tax::DEFAULTS + Tax::ALIASES + gelir vergisi tarifeleri + Yıllık Parametreler (settings.sgroup = 'parametreler')
     * + Parametre dönemleri (param_values) + araç meta.php 'settings' anahtarları. Diğer Site Ayarları (iletişim, kod, e-posta…)
     * formülden okunamaz (derleme: "Bilinmeyen parametre"; çalışma: bulunamadı).
     * @return string[]
     */
    public static function izinliParametreler(): array
    {
        if (self::$izinli !== null) {
            return self::$izinli;
        }
        $k = Cache::remember('formul_param_izinli', 3600, static function (): array {
            $k = array_merge(array_keys(Tax::DEFAULTS), array_keys(Tax::ALIASES), ['gv_tarife_ucret', 'gv_tarife_diger']);
            foreach (\App\Core\CodeSync::metas() as $m) { // araç meta.php 'settings' anahtarları
                foreach ((array) ($m['settings'] ?? []) as $st) {
                    if (is_array($st) && isset($st[0])) {
                        $k[] = $st[0];
                    }
                }
            }
            try {
                $db = Database::instance();
                $k = array_merge($k, array_column($db->fetchAll("SELECT skey FROM settings WHERE sgroup = 'parametreler'"), 'skey'),
                    array_column($db->fetchAll('SELECT DISTINCT skey FROM param_values'), 'skey'));
            } catch (\Throwable) {
                // tablo yoksa yalnız kod listesi
            }
            $k = array_values(array_unique(array_filter(array_map('strval', $k), static fn (string $x): bool => preg_match('/^[a-z0-9_]{1,64}$/D', $x) === 1)));
            sort($k);
            return $k;
        });
        return self::$izinli = $k;
    }

    /**
     * true iken formül sistemi yok sayılır: testler (koddaki yedek hesapla karşılaştırma) ve formülün reddettiği bir girdiye
     * rağmen yalnız gösterim amaçlı koddaki sonuç gereken yerler (ör. asgariucret hata yolundaki puansız döküm). Çağıran geri almalıdır.
     */
    public static function kodYolunaZorla(bool $on): void
    {
        self::$kodYolu = $on;
    }

    /** @return array<string, array{surum:int, tanim:array}> modül => yayındaki sürüm */
    public static function yayindakiler(): array
    {
        if (self::$yayinda !== null) {
            return self::$yayinda;
        }
        self::$yayinda = Cache::remember('formuller_yayinda', 3600, static function (): array {
            try {
                $rows = Database::instance()->fetchAll('SELECT f.arac_slug, s.surum_no, s.tanim FROM formuller f
                    JOIN formul_surumleri s ON s.formul_id = f.id AND s.yayinda = 1 ORDER BY f.arac_slug');
            } catch (\Throwable) {
                return []; // tablo henüz yok (migration 0038 bekleniyor)
            }
            $out = [];
            foreach ($rows as $r) {
                $t = json_decode((string) $r['tanim'], true);
                if (is_array($t)) {
                    $out[(string) $r['arac_slug']] = ['surum' => (int) $r['surum_no'], 'tanim' => $t];
                }
            }
            return $out;
        });
        return self::$yayinda;
    }

    public static function flush(): void
    {
        self::$yayinda = null;
        self::$derli = [];
        self::$izinli = null;
        Cache::forget('formuller_yayinda');
        Cache::forget('formul_param_izinli');
    }

    /** Yayındaki tanımın derlenmiş hâli; formül yoksa ya da derlenemiyorsa null (hata günlüğe yazılır). */
    public static function derli(string $modul): ?array
    {
        if (self::$kodYolu) {
            return null;
        }
        if (!array_key_exists($modul, self::$derli)) {
            $y = self::yayindakiler()[$modul] ?? null;
            self::$derli[$modul] = false;
            if ($y !== null) {
                try {
                    self::$derli[$modul] = Tanim::derle($y['tanim'], self::izinliParametreler());
                } catch (Hata $e) {
                    Logger::error('Formül tanımı derlenemedi; koddaki hesap kullanılıyor.', ['arac' => $modul, 'surum' => $y['surum'], 'hata' => $e->getMessage()]);
                }
            }
        }
        return self::$derli[$modul] ?: null;
    }

    /** Araç için yayındaki formül kullanılıyor mu? */
    public static function etkin(string $modul): bool
    {
        return self::derli($modul) !== null;
    }

    /**
     * Yayındaki formülle hesaplar. Formül yok/bozuk → null (yedek hesap). Doğrulama → DogrulamaHatasi.
     * @param array<string, mixed> $girdi
     * @return array<string, mixed>|null çıktılar
     */
    public static function calistir(string $modul, array $girdi): ?array
    {
        $d = self::derli($modul);
        if ($d === null) {
            return null;
        }
        self::$cagriSayisi++;
        try {
            return Tanim::calistir($d, $girdi, [self::class, 'paramOku'])['ciktilar'];
        } catch (DogrulamaHatasi $e) {
            throw $e;
        } catch (SinirHatasi) {
            return null; // beklenen sınır dışı girdi (|x| > 1e18, 1900–2200 dışı tarih): sessizce koddaki hesap
        } catch (Hata $e) {
            Logger::error('Formül çalışırken hata verdi; koddaki hesap kullanılıyor.', ['arac' => $modul, 'hata' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * calistir() + çıktı denetimi: istenen çıktıların hepsi sayı değilse (yönetici formülü beklenmeyen tür döndürdü)
     * null döner ve araç koddaki hesaba geçer.
     * @param array<string, mixed> $girdi
     * @param string[] $anahtarlar
     * @return array<string, float>|null
     */
    public static function sayilar(string $modul, array $girdi, array $anahtarlar): ?array
    {
        $c = self::calistir($modul, $girdi);
        if ($c === null) {
            return null;
        }
        $out = [];
        foreach ($anahtarlar as $k) {
            if (!isset($c[$k]) || !is_float($c[$k])) {
                Logger::error('Formül beklenen sayısal çıktıyı vermedi; koddaki hesap kullanılıyor.', ['arac' => $modul, 'cikti' => $k]);
                return null;
            }
            $out[$k] = $c[$k];
        }
        return $out;
    }

    /**
     * Parametre okuyucu (seçili dönem): gelir vergisi tarifeleri Tax::tariff ile (bozuksa kod varsayılanı; istemci paketiyle
     * aynı), diğerleri Tax::get metni. Bilinmeyen anahtar '' döner (dil "Parametre bulunamadı" der).
     */
    public static function paramOku(string $k): mixed
    {
        if (!in_array($k, self::izinliParametreler(), true)) {
            return ''; // beyaz liste dışı: "Parametre bulunamadı"
        }
        return match ($k) {
            'gv_tarife_ucret' => Tax::tariff('ucret'),
            'gv_tarife_diger' => Tax::tariff('diger'),
            default => Tax::get($k),
        };
    }

    /** Yayındaki formülün kullandığı parametre anahtarları (Tax::clientParams'a eklenir). @return string[] */
    public static function paramAnahtarlari(string $modul): array
    {
        return self::derli($modul)['parametreler'] ?? [];
    }

    /**
     * Araç sayfasına basılacak blok: yayındaki tanım (JSON veri bloğu; CSP uyumlu) + formul.js. Formül yoksa boş.
     * Araç betiği bundan SONRA yüklenmelidir (ikisi de defer; sıra korunur).
     */
    public static function istemciBlogu(string $modul): string
    {
        $d = self::derli($modul);
        if ($d === null) {
            return '';
        }
        // Formülün kullandığı parametrelerin seçili dönemdeki ÇÖZÜLMÜŞ değerleri (yalnız sayı / tarih / tablo; ham metin basılmaz)
        $param = self::cozulmusParametreler($d['parametreler']);
        $json = json_encode(['arac' => $modul, 'surum' => self::yayindakiler()[$modul]['surum'] ?? 0, 'tanim' => $d['kaynak'], 'param' => (object) $param],
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            return '';
        }
        return '<script type="application/json" id="formul-tanim">' . $json . "</script>\n"
            . '<script src="' . e(asset('js/formul.js')) . '" defer></script>' . "\n";
    }

    /**
     * Beyaz listedeki anahtarların dil değerleri (sayı, YYYY-AA-GG, tablo); çözülemeyen ya da izinsiz anahtar atlanır.
     * @param string[] $anahtarlar
     * @return array<string, float|string|array>
     */
    public static function cozulmusParametreler(array $anahtarlar): array
    {
        $out = [];
        foreach ($anahtarlar as $k) {
            if (!in_array($k, self::izinliParametreler(), true)) {
                continue;
            }
            try {
                $out[$k] = Degerlendirici::paramDeger(self::paramOku($k), $k, 0);
            } catch (Hata) {
                // bozuk/boş değer: istemciye gönderilmez
            }
        }
        return $out;
    }

    /**
     * Değiştirilemez taban testleri: koddaki app/tools/<modul>/formul.json'un test vakaları, verilen (aday) tanımla çalıştırılır
     * (hata vakalarında yalnız hatanın oluşması aranır; doğrulama mesajının kelimesi panelden değiştirilebilir).
     * Panelden değiştirilemez; yayına almada hepsinin geçmesi zorunludur. Kodda tanım yoksa boş liste.
     * @return array<int, array{ad:string, gecti:bool, mesaj:string, ciktilar:?array}>
     */
    public static function tabanTestleri(string $modul, array $derli): array
    {
        $kod = self::kodTanimi($modul);
        $testler = is_array($kod['testler'] ?? null) ? array_values(array_filter($kod['testler'], 'is_array')) : [];
        if ($testler === []) {
            return [];
        }
        $derli['kaynak']['testler'] = $testler;
        // Hata vakalarında mesaj metni değil hatanın varlığı karşılaştırılır (mesaj panelden değiştirilebilir); sayısal sonuçlar birebir.
        return array_map(static fn (array $r): array => ['ad' => 'Taban (kod): ' . $r['ad']] + $r, Tanim::testler($derli, [self::class, 'paramOku'], true));
    }

    /**
     * Plan / liste çıktısını araç sayfasına basmak için ORTAK görünüm yardımcısı (plan/liste çıktılı araçlar bunu kullanır):
     * her hücre ve başlık e() ile kaçışlanır (liste girdisindeki metinler ziyaretçiden gelebilir).
     * @param array<string, string> $sutunlar planın sütun adı => tablo başlığı (sırayla)
     * @param callable(mixed, string):string|null $bicim hücreyi KAÇIŞSIZ metne çevirir (ör. Num::tl); yoksa sayı/metin olduğu gibi
     */
    public static function planTablosu(Plan $plan, array $sutunlar, ?callable $bicim = null, string $sinif = 'tbl'): string
    {
        $bicim ??= static fn (mixed $v): string => match (true) {
            $v === null => '',
            is_bool($v) => $v ? 'evet' : 'hayır',
            is_float($v) => str_replace('.', ',', (string) $v),
            is_string($v) => $v,
            default => Tanim::goster($v),
        };
        $h = '<table class="' . e($sinif) . '"><thead><tr>';
        foreach ($sutunlar as $baslik) {
            $h .= '<th scope="col">' . e($baslik) . '</th>';
        }
        $h .= '</tr></thead><tbody>';
        foreach ($plan->satirlar as $r) {
            $h .= '<tr>';
            foreach (array_keys($sutunlar) as $s) {
                $h .= '<td>' . e($bicim($r[$s] ?? null, (string) $s)) . '</td>';
            }
            $h .= '</tr>';
        }
        return $h . '</tbody></table>';
    }

    /** Koddaki ilk tanım (app/tools/<modul>/formul.json); yoksa ya da JSON bozuksa null. */
    public static function kodTanimi(string $modul): ?array
    {
        if (!preg_match('/^[a-z0-9_]{1,60}$/D', $modul)) {
            return null;
        }
        $f = APP_PATH . '/tools/' . $modul . '/formul.json';
        if (!is_file($f)) {
            return null;
        }
        $t = json_decode((string) file_get_contents($f), true);
        return is_array($t) ? $t : null;
    }
}
