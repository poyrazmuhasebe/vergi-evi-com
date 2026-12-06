<?php
declare(strict_types=1);

namespace App\Core\Ziyaretci;

/**
 * Bot puanı ve sınıf: insan (i) / şüpheli (s) / bot (b) — ziyaretçi v2, Z2 dalga 1 (Z4 ilk dalga); Z1 raporu §2.1, §3.5.
 *
 * Puan KİMLİK-GÜN düzeyinde hesaplanır (bir günlük özetin o günkü bütün istekleri) ve o kimliğin o günkü bütün satırlarına yazılır;
 * her aktarımda o gün dokunulan kimlikler için yeniden hesaplanır (gün içinde biriken belirti geriye dönük sınıfı değiştirir).
 * Bileşenler (toplam 0–100 arasına kırpılır):
 *
 *   AD          bilinen bot adı / UA yok                                        +100
 *   DIL         Accept-Language yok (tarayıcı her sayfada gönderir)              +60
 *   HIZ         60 sn içinde >= HIZ_DAKIKA istek ya da >= HIZ_ARDISIK kez < 2 sn  +30
 *               (ardışık sayımına yalnız sayfa görüntülemeleri — GET, durum < 400 — girer: form gönderip dönmek ya da
 *               Ctrl+tıkla 2 sekme açmak gerçek kişiyi tek başına şüpheliye itmesin; denetim m9)
 *   BASLIK      HTTPS'te modern tarayıcı iddiası + Sec-Fetch-* başlığı yok        +30
 *   HATA404     404 oranı > %50                                                   +25
 *   COK_IP      aynı ham UA aynı gün >= max(6, günün IP'lerinin %10'u) IP'de      +20
 *   ESKI        eski tarayıcı (Chrome/Edge güncelden 24, Firefox 30 sürüm geride; Safari < 15)  +15
 *   TR_DISI     ülke TR değil (bilinmeyen/yerel ağ sayılmaz)                       +10
 *
 *   Sınıf: >= BOT_ESIK (60) bot, >= SUPHE_ESIK (30) şüpheli, altı insan. "Şüpheli" raporlarda insanlardan ayrı gösterilir.
 *
 * Varlık dosyası (CSS/JS/görsel) isteği PHP'ye ulaşmadığı için ilk dalgada ölçülemez; Z1'in en güçlü sinyali olan "JS çalıştı"
 * işareti (beacon, dalga 2) gelince −60 bileşeni eklenecek. Tek başına hiçbir zayıf belirti (TR dışı, eski sürüm, çok IP) şüpheli
 * eşiğine ulaşmaz; ikisi birlikte ya da bir güçlü belirti (hız, başlık eksikliği) gerekir. Eşikler dev/tests/_ziyaretci_bot.php ile
 * sınanır ve docs/denetim/ziyaretci-v2-analiz.md "Uygulama (Z2 dalga 1)" bölümünde belgelidir.
 *
 * İç trafik (VE_IC çerezi ya da o gün etkin yönetici oturumuyla aynı IP + aynı UA-ailesi) puandan bağımsız ayrı bir bayraktır.
 */
final class BotPuani
{
    public const BOT_ESIK = 60;
    public const SUPHE_ESIK = 30;
    public const PUAN = ['AD' => 100, 'DIL' => 60, 'HIZ' => 30, 'BASLIK' => 30, 'HATA404' => 25, 'COK_IP' => 20, 'ESKI' => 15, 'TR_DISI' => 10];
    public const HIZ_DAKIKA = 6;
    public const HIZ_ARDISIK = 3;
    public const COK_IP_EN_AZ = 6;
    public const COK_IP_ORAN = 0.10;
    public const DIL_YOK = 'Dil başlığı yok (otomasyon)';

    /**
     * Eski sürüm sınırı göreli: güncel ana sürüm tarihten tahmin edilir (taban sürüm + geçen gün / ortalama yayın aralığı),
     * sınır = tahmin − GERI. Chrome 120: 2023-12-05, ~31 günde bir; Firefox 115: 2023-07-04, 28 günde bir. Safari sabit (iOS
     * güncellemesi cihaz ömrüne bağlı; çok eski iPhone'daki gerçek kişiyi cezalandırmamak için yalnız < 15).
     */
    private const SURUM_MODELI = ['Chrome' => [120, '2023-12-05', 31.2, 24], 'Edge' => [120, '2023-12-07', 31.2, 24], 'Firefox' => [115, '2023-07-04', 28.0, 30]];
    public const SAFARI_ESKI = 15;

    /** Tahmini güncel ana sürüm ve eski sayılma sınırı (testler ve belge için). @return array{0: int, 1: int}|null */
    public static function surumSiniri(string $tarayici, string $gun): ?array
    {
        if (!isset(self::SURUM_MODELI[$tarayici])) {
            return null;
        }
        [$taban, $tarih, $aralik, $geri] = self::SURUM_MODELI[$tarayici];
        $tahmin = $taban + (int) floor(max(0, (strtotime($gun) - strtotime($tarih)) / 86400) / $aralik);
        return [$tahmin, $tahmin - $geri];
    }

    public static function eskiMi(string $ua, string $gun): bool
    {
        $t = Cozumleyici::tarayici($ua);
        $s = Kimlik::surum($ua, $t);
        if ($s <= 0) {
            return $t === 'Internet Explorer';
        }
        if ($t === 'Safari') {
            return $s < self::SAFARI_ESKI;
        }
        $sinir = self::surumSiniri($t, $gun);
        return $sinir !== null && $s < $sinir[1];
    }

    /**
     * Sec-Fetch-* göndermesi beklenen tarayıcı mı? (Chrome/Edge >= 80 iOS dışı, Firefox >= 90 iOS dışı, Safari >= 17.)
     * Uygulama içi tarayıcılar (WebView, Facebook/Instagram/LINE/WeChat) hariç: başlık davranışları tutarsız.
     */
    public static function modernMi(string $ua): bool
    {
        if ($ua === '' || preg_match('#; wv\)|FBAN|FBAV|Instagram|Line/|MicroMessenger|GSA/|SamsungBrowser|YaBrowser|UCBrowser#', $ua)) {
            return false;
        }
        $t = Cozumleyici::tarayici($ua);
        $s = Kimlik::surum($ua, $t);
        $ios = (bool) preg_match('/iPhone|iPad|iPod/', $ua);
        return match ($t) {
            'Chrome', 'Edge' => !$ios && $s >= 80,
            'Firefox' => !$ios && $s >= 90,
            'Safari' => $s >= 17,
            default => false,
        };
    }

    /**
     * Bir kimlik-günün puanı.
     * @param list<array{zaman: string, ua: string, bot: string, durum: int|string, ulke: string, baslik: int|string|null, ic?: int|string, ip?: string, aile?: string}> $satirlar
     * @param array<string, bool> $cokIpUa ham UA => true (o gün COK_IP sınırını aşan UA'lar)
     * @param list<array{ip: string, aile: string}> $yoneticiler o gün etkin yönetici oturumları
     * @return array{puan: int, sinif: string, ic: int, belirtiler: list<string>}
     */
    public static function hesapla(array $satirlar, string $gun, array $cokIpUa = [], array $yoneticiler = []): array
    {
        $b = [];
        $zaman = [];
        $gorZaman = [];
        $n404 = 0;
        $ic = 0;
        foreach ($satirlar as $r) {
            $ua = (string) $r['ua'];
            $bot = (string) $r['bot'];
            if ($bot === self::DIL_YOK) {
                $b['DIL'] = true;
            } elseif ($bot !== '' || trim($ua) === '') {
                $b['AD'] = true;
            }
            if ((int) $r['durum'] === 404) {
                $n404++;
            }
            if (isset($r['baslik']) && $r['baslik'] !== null && (string) $r['baslik'] === '0' && self::modernMi($ua)) {
                $b['BASLIK'] = true;
            }
            if (isset($cokIpUa[$ua])) {
                $b['COK_IP'] = true;
            }
            if ($bot === '' && self::eskiMi($ua, $gun)) {
                $b['ESKI'] = true;
            }
            $u = (string) $r['ulke'];
            if ($u !== '' && $u !== '--' && $u !== 'TR') {
                $b['TR_DISI'] = true;
            }
            if (!empty($r['ic'])) {
                $ic = 1;
            }
            foreach ($yoneticiler as $y) {
                if (isset($r['ip'], $r['aile']) && $y['ip'] === (string) $r['ip'] && $y['aile'] !== '' && $y['aile'] === (string) $r['aile']) {
                    $ic = 1;
                }
            }
            $zaman[] = strtotime((string) $r['zaman']);
            if (($r['yontem'] ?? 'G') === 'G' && (int) $r['durum'] < 400) {
                $gorZaman[] = strtotime((string) $r['zaman']);
            }
        }
        $n = count($satirlar);
        if ($n > 0 && $n404 * 2 > $n) {
            $b['HATA404'] = true;
        }
        sort($zaman);
        sort($gorZaman);
        for ($i = 0, $j = 0; $i < $n; $i++) {
            while ($zaman[$i] - $zaman[$j] >= 60) {
                $j++;
            }
            if ($i - $j + 1 >= self::HIZ_DAKIKA) {
                $b['HIZ'] = true;
            }
        }
        $ardisik = 0;
        for ($i = 1, $m = count($gorZaman); $i < $m; $i++) {
            if ($gorZaman[$i] - $gorZaman[$i - 1] < 2) {
                $ardisik++;
            }
        }
        if ($ardisik >= self::HIZ_ARDISIK) {
            $b['HIZ'] = true;
        }
        $puan = 0;
        foreach (array_keys($b) as $k) {
            $puan += self::PUAN[$k];
        }
        $puan = max(0, min(100, $puan));
        return ['puan' => $puan, 'sinif' => self::sinif($puan), 'ic' => $ic, 'belirtiler' => array_keys($b)];
    }

    public static function sinif(int $puan): string
    {
        return $puan >= self::BOT_ESIK ? 'b' : ($puan >= self::SUPHE_ESIK ? 's' : 'i');
    }

    /** Rapor kovası: 0 insan, 1 bot, 2 şüpheli, 3 iç trafik (iç, sınıftan önce gelir). */
    public static function kova(string $sinif, int|string $ic): int
    {
        if ((int) $ic === 1) {
            return 3;
        }
        return match ($sinif) {
            'b' => 1,
            's' => 2,
            default => 0,
        };
    }

    public const KOVALAR = [0 => 'İnsan', 1 => 'Bot', 2 => 'Şüpheli', 3 => 'İç trafik (yönetici)'];
}
