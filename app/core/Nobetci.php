<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Nöbetçi: sunucu ve uygulama sağlığını zamanlanmış görevden (cron, www-data, beş dakikada bir) denetler; ziyaretçi isteğinin
 * yolunda hiçbir şey çalışmaz. Günlükleri, dosya sistemini ve veritabanını yalnız okur.
 *
 * Denetimler: nginx erişim günlüğünde son pencerede 5xx ve 429 sayısı, son bir saatte başarısız yönetim girişi, disk doluluğu
 * (bayt ve inode),
 * TLS sertifikasının bitişine kalan gün, gece yedeğinin durum dosyası, bakım ve otomatik güncelleme cron'larının günlük izleri,
 * webroot'un git'e göre bütünlüğü ve (kuruluysa) root denetimlerinin yazdığı sonuç dosyası.
 *
 * Uyarı akışı: her bulgunun bir anahtarı vardır. Yeni bulgu hemen bildirilir; aynı anahtar sürdükçe en çok "nobetci_tekrar_saat"te
 * bir hatırlatılır; seviyesi yükselirse (uyarı → alarm) beklemeden bildirilir. Bulgu kaybolunca DUZELME_BEKLEME_SN boyunca geri
 * gelmezse "düzeldi" bildirimi gider; sınırda gidip gelen değer her turda e-posta üretmez. Düzelen anahtar "nobetci_tekrar_saat"
 * içinde yeniden açılırsa yeni olay sayılmaz (histerezis): hatırlatma ve "düzeldi" bildirimi sürüp giden olaydaki gibi en çok
 * o aralıkta bir gider. Günlük e-posta sayısı EPOSTA_GUNLUK_TAVAN ile sınırlıdır. Bir turdaki bütün değişiklikler tek
 * e-postada toplanır. Durum storage/nobetci/durum.json'dadır; panelin Özet ekranı (Health) yalnız bu dosyayı okur.
 *
 * İletilere IP adresi, parola, anahtar ve yönetim paneli yolu yazılmaz; günlük satırı alıntılanırsa içindeki IP ve e-posta maskelenir.
 */
final class Nobetci
{
    public const DURUM_SURUM = 1;
    /** Bulgu kaybolduktan sonra "düzeldi" denmeden önce geçmesi gereken süre. */
    public const DUZELME_BEKLEME_SN = 900;
    /** Panelde "nöbetçi çalışmıyor" uyarısı: cron beş dakikada bir, birkaç tur kaçırılabilir. */
    public const CALISMADI_UYARI_SN = 1800;
    /** Gönderilemeyen e-posta bu süre dolmadan yeniden denenmez (posta sunucusu düşükken her turda hata günlüğü yazılmasın). */
    public const EPOSTA_BEKLEME_SN = 1800;
    public const OLAY_SAKLA = 50;
    /**
     * Günde gönderilecek en çok e-posta. Bazı bulgular dışarıdan tetiklenebilir (429 sayısı, başarısız giriş): sınır, saldırganın
     * gelen kutusunu doldurup gerçek uyarıyı gömmesini önler. Sınır dolunca bildirimler yalnız panelde görünür; o gün henüz
     * bildirilmemiş bir anahtarın yeni ALARM'ı yine gönderilir (sınırı doldurmak gerçek bir alarmı susturamasın).
     */
    public const EPOSTA_GUNLUK_TAVAN = 12;
    /** Bakım görevi saatliktir; bir tur kaçırmak ve gecikme payı. */
    public const BAKIM_GECIKME_SN = 7800;
    /** Root denetim dosyası bu kadar süredir yenilenmediyse root görevi durmuş sayılır. */
    public const ROOT_ESKI_SN = 1800;

    /** Denetim adı => en kısa yeniden çalışma aralığı (sn; 0 = her tur). Aralık dolmadıysa önceki sonuç geçerli kalır. */
    public const KONTROLLER = [
        'erisim' => 0,
        'giris' => 0,
        'disk' => 0,
        'inode' => 0,
        'sertifika' => 21600,
        'yedek' => 0,
        'cron' => 0,
        'butunluk' => 0,
        'root' => 0,
    ];

    private const SEVIYE_SIRA = ['uyari' => 1, 'alarm' => 2];
    private const YUKLEME_UZANTILARI = ['svg', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'ico', 'avif', 'pdf'];
    private const AY = ['Jan' => 1, 'Feb' => 2, 'Mar' => 3, 'Apr' => 4, 'May' => 5, 'Jun' => 6, 'Jul' => 7, 'Aug' => 8, 'Sep' => 9,
        'Oct' => 10, 'Nov' => 11, 'Dec' => 12];

    /** @var array<string, mixed> */
    private array $opt;
    private int $simdi;
    /** @var callable(string, string, string, string): bool */
    private $gonder;
    /** Bu turda okunan webroot HEAD'i (yayın değişikliğini olay olarak kaydetmek için). */
    private ?string $head = null;
    /** Root dosyasındaki tek seferlik bilgiler (ör. SSH girişi) ve dosyanın zamanı. */
    private array $rootBilgi = [];
    private int $rootZaman = 0;
    /** Turun başında okunan durum (root dosyasının daha önce işlenip işlenmediği için). */
    private array $onceki = [];

    /**
     * @param array<string, mixed> $opt Yolların ve davranışın üzerine yazılması (testler ve config 'nobetci' bölümü):
     *   durum_dosyasi, erisim_gunlugu, sertifika, alan_adi, tls_adres, tls (bool), yedek_durum, root_durum, bakim_gunlugu,
     *   guncelleme_gunlugu, webroot, git, disk (array{0:float,1:float} toplam/boş bayt), inode (array{0:int,1:int} toplam/boş;
     *   false = denetleme), disk_yolu, butunluk_haric (list), arama_parcalari (?list: kayıtlı arama dizini parçaları),
     *   duzelme_sn, eposta (bool; false = hiç gönderme)
     * @param ?callable(string, string, string, string): bool $gonder alıcı, konu, başlık, gövde → başarı. Varsayılan Mailer.
     */
    public function __construct(array $opt = [], ?int $simdi = null, ?callable $gonder = null)
    {
        $this->simdi = $simdi ?? time();
        $this->opt = $opt + self::varsayilanlar();
        $this->gonder = $gonder
            ?? static fn (string $to, string $konu, string $baslik, string $govde): bool => Mailer::sendTemplate($to, $konu, $baslik, $govde);
    }

    /** @return array<string, mixed> */
    public static function varsayilanlar(): array
    {
        $cfg = (array) Config::get('nobetci', []);
        $alan = (string) ($cfg['alan_adi'] ?? (parse_url((string) Config::get('base_url', ''), PHP_URL_HOST) ?: ''));
        if (in_array($alan, ['localhost', '127.0.0.1', '::1'], true) || str_ends_with($alan, '.localhost') || str_ends_with($alan, '.test')) {
            $alan = '';
        }
        return [
            'durum_dosyasi' => self::durumDosyasi(),
            'erisim_gunlugu' => (string) ($cfg['erisim_gunlugu'] ?? '/var/log/nginx/access.log'),
            'alan_adi' => $alan,
            'sertifika' => (string) ($cfg['sertifika'] ?? ($alan !== '' ? '/etc/letsencrypt/live/' . $alan . '/fullchain.pem' : '')),
            'tls_adres' => (string) ($cfg['tls_adres'] ?? '127.0.0.1'),
            'tls' => (bool) ($cfg['tls'] ?? true),
            'yedek_durum' => (string) ($cfg['yedek_durum'] ?? '/var/lib/vergievi-yedek/durum.json'),
            'root_durum' => (string) ($cfg['root_durum'] ?? '/var/lib/vergievi-izleme/sistem-durum.json'),
            'bakim_gunlugu' => STORAGE_PATH . '/logs/bakim.log',
            'guncelleme_gunlugu' => STORAGE_PATH . '/logs/guncelleme-cron.log',
            'webroot' => ROOT_PATH,
            'git' => (string) ($cfg['git'] ?? 'git'),
            'disk' => null,
            'inode' => null,
            'disk_yolu' => ROOT_PATH,
            'butunluk_haric' => (array) ($cfg['butunluk_haric'] ?? ['storage/cache/.gitkeep']),
            'duzelme_sn' => self::DUZELME_BEKLEME_SN,
            'eposta' => true,
        ];
    }

    public static function durumDosyasi(): string
    {
        return STORAGE_PATH . (Config::isTest() ? Config::testCacheDir() : '') . '/nobetci/durum.json';
    }

    // ------------------------------------------------------------------ çalışma

    /**
     * Bir tur: denetimler → değerlendirme → (gerekirse) e-posta → durum dosyası.
     * @return array{acilan: list<string>, duzelen: list<string>, aktif: int, alarm: int, eposta: ?bool, sure_ms: int}
     */
    public function calistir(): array
    {
        $t0 = hrtime(true);
        $durum = $this->onceki = self::oku((string) $this->opt['durum_dosyasi']);
        $kontroller = array_intersect_key((array) ($durum['kontroller'] ?? []), self::KONTROLLER);
        $calisan = [];
        foreach (self::KONTROLLER as $ad => $aralik) {
            $onceki = $kontroller[$ad] ?? null;
            if (is_array($onceki) && $aralik > 0 && $this->simdi - (int) ($onceki['zaman'] ?? 0) < $aralik) {
                continue;
            }
            try {
                [$ozet, $bulgular] = $this->kontrol($ad);
            } catch (\Throwable $e) {
                Logger::error('Nöbetçi denetimi çalışmadı: ' . $ad, ['hata' => get_class($e) . ': ' . $e->getMessage()]);
                $ozet = 'denetlenemedi';
                $bulgular = [self::bulgu($ad . '_hata', 'uyari', 'Nöbetçi "' . $ad . '" denetimini yapamadı (ayrıntı Hata günlüğünde).')];
            }
            foreach ($bulgular as &$b) {
                $b['kontrol'] = $ad;
            }
            unset($b);
            $kontroller[$ad] = ['zaman' => $this->simdi, 'ozet' => $ozet, 'bulgular' => $bulgular];
            $calisan[] = $ad;
        }
        $bulgular = [];
        foreach ($kontroller as $k) {
            foreach ((array) ($k['bulgular'] ?? []) as $b) {
                $bulgular[(string) $b['anahtar']] = $b;
            }
        }

        $durum = $this->degerlendir($durum, $bulgular, $calisan);
        $durum['kontroller'] = $kontroller;
        if ($this->head !== null) {
            $eski = (string) ($durum['webroot_head'] ?? '');
            if ($eski !== '' && $eski !== $this->head) {
                $durum['olaylar'][] = ['zaman' => $this->simdi, 'anahtar' => 'yayin', 'tur' => 'bilgi',
                    'mesaj' => 'Yayındaki sürüm değişti: ' . substr($eski, 0, 7) . ' → ' . substr($this->head, 0, 7)];
            }
            $durum['webroot_head'] = $this->head;
        }
        if ($this->rootZaman > 0) {
            $durum['root_islenen'] = $this->rootZaman;
        }

        $acilan = $durum['_acilan'];
        $duzelen = $durum['_duzelen'];
        unset($durum['_acilan'], $durum['_duzelen']);
        [$durum, $eposta] = $this->bildir($durum);

        $durum['olaylar'] = array_slice((array) ($durum['olaylar'] ?? []), -self::OLAY_SAKLA);
        $durum['surum'] = self::DURUM_SURUM;
        $durum['son_calisma'] = $this->simdi;
        $durum['sure_ms'] = (int) ((hrtime(true) - $t0) / 1e6);
        self::yaz((string) $this->opt['durum_dosyasi'], $durum);

        $alarm = 0;
        foreach ((array) $durum['aktif'] as $a) {
            $alarm += ($a['seviye'] ?? '') === 'alarm' && ($a['kayboldu'] ?? null) === null ? 1 : 0;
        }
        return [
            'acilan' => $acilan,
            'duzelen' => $duzelen,
            'aktif' => count(array_filter((array) $durum['aktif'], static fn ($a) => ($a['kayboldu'] ?? null) === null)),
            'alarm' => $alarm,
            'eposta' => $eposta,
            'sure_ms' => (int) $durum['sure_ms'],
        ];
    }

    /**
     * Bulguları önceki durumla karşılaştırır: açılan, süren, kaybolan ve düzelen anahtarlar. "ardisik" > 1 olan bulgu ancak o kadar
     * ardışık turda görülünce açılır (ör. yayın sırasında birkaç saniyelik webroot farkı alarm üretmesin). "tek_sefer" bulgu etkin
     * listeye girmez; yalnız bir kez bildirilir.
     * @param array<string, array> $bulgular @param list<string> $calisan
     */
    private function degerlendir(array $durum, array $bulgular, array $calisan): array
    {
        $aktif = (array) ($durum['aktif'] ?? []);
        $adaylar = (array) ($durum['adaylar'] ?? []);
        $bekleyen = (array) ($durum['duzelen'] ?? []);
        $olaylar = (array) ($durum['olaylar'] ?? []);
        $acilan = [];
        $duzelen = [];
        $bilgiler = (array) ($durum['bilgiler'] ?? []);
        // Bildirilmiş ve düzelmiş anahtarlar: tekrar aralığı içinde yeniden açılırsa önceki bildirim durumu sürer
        $tekrar = $this->ayar('nobetci_tekrar_saat', 6, 1, 168) * 3600;
        $kapanan = array_filter((array) ($durum['kapanan'] ?? []),
            fn ($c) => is_array($c) && $this->simdi - (int) ($c['zaman'] ?? 0) < $tekrar);

        foreach ($bulgular as $k => $b) {
            if (!empty($b['tek_sefer'])) {
                continue;
            }
            if (isset($aktif[$k])) {
                $aktif[$k]['kayboldu'] = null;
                $aktif[$k]['seviye'] = $b['seviye'];
                $aktif[$k]['mesaj'] = $b['mesaj'];
                continue;
            }
            $gerek = max(1, (int) ($b['ardisik'] ?? 1));
            if ($gerek > 1) {
                if (in_array($b['kontrol'] ?? '', $calisan, true)) {
                    $adaylar[$k] = (int) ($adaylar[$k] ?? 0) + 1;
                }
                if ((int) ($adaylar[$k] ?? 0) < $gerek) {
                    continue;
                }
            }
            unset($adaylar[$k]);
            $yeni = ['seviye' => $b['seviye'], 'mesaj' => $b['mesaj'], 'ilk' => $this->simdi, 'kayboldu' => null,
                'son_bildirim' => null, 'bildirilen_seviye' => null, 'son_duzeldi' => null];
            if (isset($bekleyen[$k])) {
                // "Düzeldi" henüz gönderilmeden geri geldi: aynı olayın sürmesi sayılır, yeniden "yeni uyarı" gönderilmez.
                $yeni['ilk'] = (int) $bekleyen[$k]['ilk'];
                $yeni['son_bildirim'] = $bekleyen[$k]['son_bildirim'];
                $yeni['bildirilen_seviye'] = $bekleyen[$k]['bildirilen_seviye'];
                $yeni['son_duzeldi'] = $bekleyen[$k]['son_duzeldi'] ?? null;
                unset($bekleyen[$k], $kapanan[$k]);
            } else {
                if (isset($kapanan[$k])) {
                    // Kısa süre önce düzelmişti: panelde yeni olay olarak görünür, e-postada "yeni" sayılmaz
                    $yeni['ilk'] = (int) $kapanan[$k]['ilk'];
                    $yeni['son_bildirim'] = $kapanan[$k]['son_bildirim'];
                    $yeni['bildirilen_seviye'] = $kapanan[$k]['bildirilen_seviye'];
                    $yeni['son_duzeldi'] = $kapanan[$k]['son_duzeldi'];
                    unset($kapanan[$k]);
                }
                $olaylar[] = ['zaman' => $this->simdi, 'anahtar' => $k, 'tur' => 'acildi', 'seviye' => $b['seviye'], 'mesaj' => $b['mesaj']];
                $acilan[] = $k;
            }
            $aktif[$k] = $yeni;
        }
        foreach (array_keys($adaylar) as $k) {
            if (!isset($bulgular[$k])) {
                unset($adaylar[$k]);
            }
        }
        $bekle = max(0, (int) $this->opt['duzelme_sn']);
        foreach ($aktif as $k => $a) {
            if (isset($bulgular[$k])) {
                continue;
            }
            if (($a['kayboldu'] ?? null) === null) {
                $aktif[$k]['kayboldu'] = $a['kayboldu'] = $this->simdi;
            }
            if ($this->simdi - (int) $a['kayboldu'] >= $bekle) {
                unset($aktif[$k]);
                $olaylar[] = ['zaman' => $this->simdi, 'anahtar' => $k, 'tur' => 'duzeldi', 'seviye' => $a['seviye'], 'mesaj' => $a['mesaj']];
                $duzelen[] = $k;
                if (($a['son_bildirim'] ?? null) !== null) {
                    $sonDuzeldi = $a['son_duzeldi'] ?? null;
                    // "Düzeldi" yalnız son "düzeldi"den sonra bu anahtar için bir e-posta gittiyse bildirilir: histerezisle sessizce
                    // yeniden açılıp kapanan olay her kapanışta e-posta üretmez.
                    if ((int) $a['son_bildirim'] > (int) $sonDuzeldi) {
                        $sonDuzeldi = $this->simdi;
                        $bekleyen[$k] = ['mesaj' => $a['mesaj'], 'seviye' => $a['seviye'], 'ilk' => (int) $a['ilk'], 'zaman' => $this->simdi,
                            'son_bildirim' => $a['son_bildirim'], 'bildirilen_seviye' => $a['bildirilen_seviye'] ?? null,
                            'son_duzeldi' => $sonDuzeldi];
                    }
                    $kapanan[$k] = ['zaman' => $this->simdi, 'ilk' => (int) $a['ilk'], 'son_bildirim' => (int) $a['son_bildirim'],
                        'bildirilen_seviye' => $a['bildirilen_seviye'] ?? null, 'son_duzeldi' => $sonDuzeldi];
                }
            }
        }
        foreach ($this->rootBilgi as $b) {
            $bilgiler[] = ['zaman' => $this->simdi, 'mesaj' => (string) $b['mesaj']];
            $olaylar[] = ['zaman' => $this->simdi, 'anahtar' => (string) $b['anahtar'], 'tur' => 'bilgi', 'mesaj' => (string) $b['mesaj']];
        }
        $durum['aktif'] = $aktif;
        $durum['adaylar'] = $adaylar;
        $durum['duzelen'] = $bekleyen;
        $durum['kapanan'] = $kapanan;
        $durum['bilgiler'] = array_slice($bilgiler, -20);
        $durum['olaylar'] = $olaylar;
        $durum['_acilan'] = $acilan;
        $durum['_duzelen'] = $duzelen;
        return $durum;
    }

    /**
     * Bildirilmesi gerekenleri tek e-postada gönderir. @return array{0: array, 1: ?bool} [durum, e-posta sonucu; null = gönderim yok]
     */
    private function bildir(array $durum): array
    {
        $acik = $this->opt['eposta'] !== false && Settings::get('nobetci_eposta_aktif', '1') === '1';
        $alicilar = $acik ? $this->alicilar() : [];
        if (!$alicilar) {
            // Bildirilecek kimse yok: bekleyen "düzeldi" ve bilgi kuyruğu birikmesin; etkin uyarılar panelde görünür.
            $durum['duzelen'] = [];
            $durum['bilgiler'] = [];
            return [$durum, null];
        }
        $tekrar = $this->ayar('nobetci_tekrar_saat', 6, 1, 168) * 3600;
        $yeni = $hatirlat = [];
        foreach ((array) $durum['aktif'] as $k => $a) {
            if (($a['kayboldu'] ?? null) !== null) {
                continue;
            }
            if (($a['son_bildirim'] ?? null) === null
                || (self::SEVIYE_SIRA[$a['seviye']] ?? 0) > (self::SEVIYE_SIRA[$a['bildirilen_seviye'] ?? ''] ?? 0)) {
                $yeni[] = $k;
            } elseif ($this->simdi - (int) $a['son_bildirim'] >= $tekrar) {
                $hatirlat[] = $k;
            }
        }
        $duzelen = array_keys((array) $durum['duzelen']);
        $bilgiler = (array) ($durum['bilgiler'] ?? []);
        if (!$yeni && !$hatirlat && !$duzelen && !$bilgiler) {
            return [$durum, null];
        }
        $hata = (int) ($durum['eposta_hata']['zaman'] ?? 0);
        if ($hata > 0 && $this->simdi - $hata < self::EPOSTA_BEKLEME_SN) {
            return [$durum, null];
        }

        $bugun = date('Y-m-d', $this->simdi);
        $gun = (array) ($durum['eposta_gun'] ?? []);
        if (($gun['gun'] ?? '') !== $bugun) {
            $dunBastirilan = ($gun['bastirilan'] ?? 0) > 0 ? (string) ($gun['gun'] ?? '') : (string) ($gun['onceki_tavan'] ?? '');
            $gun = ['gun' => $bugun, 'sayi' => 0, 'bastirilan' => 0, 'anahtarlar' => [], 'onceki_tavan' => $dunBastirilan];
        }
        $kismi = false;
        if ((int) $gun['sayi'] >= self::EPOSTA_GUNLUK_TAVAN) {
            $aktif = (array) $durum['aktif'];
            $acil = array_values(array_filter($yeni, static fn ($k) => ($aktif[$k]['seviye'] ?? '') === 'alarm'
                && !in_array($k, (array) $gun['anahtarlar'], true)));
            if (!$acil) {
                $gun['bastirilan'] = (int) $gun['bastirilan'] + 1;
                $durum['eposta_gun'] = $gun;
                return [$durum, null];
            }
            // Tavan dolu: yalnız bugün ilk kez görülen alarmlar; kalanlar kuyrukta bekler (ertesi günün ilk e-postası)
            [$yeni, $hatirlat, $duzelen, $bilgiler, $kismi] = [$acil, [], [], [], true];
        }

        [$konu, $govde] = $this->ileti($durum, $yeni, $hatirlat, $duzelen, $bilgiler, (int) ($tekrar / 3600), (string) $gun['onceki_tavan']);
        $ok = false;
        foreach ($alicilar as $to) {
            try {
                $ok = ($this->gonder)($to, $konu, 'Nöbetçi bildirimi', $govde) || $ok;
            } catch (\Throwable $e) {
                Logger::error('Nöbetçi e-postası gönderilemedi', ['hata' => get_class($e)]);
            }
        }
        if (!$ok) {
            $durum['eposta_hata'] = ['zaman' => $this->simdi, 'mesaj' => Mailer::lastError()];
            return [$durum, false];
        }
        unset($durum['eposta_hata']);
        foreach (array_merge($yeni, $hatirlat) as $k) {
            $durum['aktif'][$k]['son_bildirim'] = $this->simdi;
            $durum['aktif'][$k]['bildirilen_seviye'] = $durum['aktif'][$k]['seviye'];
        }
        if (!$kismi) {
            $durum['duzelen'] = [];
            $durum['bilgiler'] = [];
            $gun['onceki_tavan'] = '';
        }
        $gun['sayi'] = (int) $gun['sayi'] + 1;
        $gun['anahtarlar'] = array_values(array_unique(array_merge((array) $gun['anahtarlar'], $yeni, $hatirlat)));
        $durum['eposta_gun'] = $gun;
        $durum['son_eposta'] = $this->simdi;
        return [$durum, true];
    }

    /** @return array{0: string, 1: string} konu ve düz metin gövde */
    private function ileti(array $durum, array $yeni, array $hatirlat, array $duzelen, array $bilgiler, int $tekrarSaat,
        string $oncekiTavan = ''): array
    {
        $aktif = (array) $durum['aktif'];
        $etiket = static fn (string $s): string => $s === 'alarm' ? 'ALARM' : 'Uyarı';
        $tarih = fn (int $t): string => date('d.m.Y H:i', $t);
        $say = ['alarm' => 0, 'uyari' => 0];
        foreach ($yeni as $k) {
            $say[$aktif[$k]['seviye']]++;
        }
        $parca = [];
        if ($say['alarm']) {
            $parca[] = $say['alarm'] . ' alarm';
        }
        if ($say['uyari']) {
            $parca[] = $say['uyari'] . ' uyarı';
        }
        if ($hatirlat) {
            $parca[] = count($hatirlat) . ' süren';
        }
        if ($duzelen) {
            $parca[] = count($duzelen) . ' düzeldi';
        }
        if ($bilgiler) {
            $parca[] = count($bilgiler) . ' bilgi';
        }
        $site = Settings::get('site_name', 'Site Adı');
        $konu = ($say['alarm'] ? 'ALARM — ' : '') . $site . ' nöbetçi: ' . implode(', ', $parca);

        $g = [];
        $alan = (string) $this->opt['alan_adi'];
        $g[] = 'Sunucu: ' . ($alan !== '' ? $alan : $site) . "\nZaman: " . $tarih($this->simdi) . ' (Türkiye saati)';
        if ($yeni) {
            $g[] = "Yeni:\n" . implode("\n", array_map(static fn ($k) => '- [' . $etiket($aktif[$k]['seviye']) . '] ' . $aktif[$k]['mesaj'], $yeni));
        }
        if ($hatirlat) {
            $g[] = "Sürüyor:\n" . implode("\n", array_map(static fn ($k) => '- [' . $etiket($aktif[$k]['seviye']) . '] ' . $aktif[$k]['mesaj']
                . ' (ilk: ' . $tarih((int) $aktif[$k]['ilk']) . ')', $hatirlat));
        }
        if ($duzelen) {
            $g[] = "Düzeldi:\n" . implode("\n", array_map(static fn ($k) => '- ' . $durum['duzelen'][$k]['mesaj']
                . ' (' . $tarih((int) $durum['duzelen'][$k]['ilk']) . ' – ' . $tarih((int) $durum['duzelen'][$k]['zaman']) . ')', $duzelen));
        }
        if ($bilgiler) {
            $g[] = "Bilgi:\n" . implode("\n", array_map(static fn ($b) => '- ' . $b['mesaj'], $bilgiler));
        }
        if ($oncekiTavan !== '' && ($t = strtotime($oncekiTavan)) !== false) {
            $g[] = date('d.m.Y', $t) . ' günü e-posta sınırı (' . self::EPOSTA_GUNLUK_TAVAN . ') doldu; o günün sonraki bildirimleri yalnız '
                . 'yönetim panelinde gösterildi (olay listesi Özet ekranında).';
        }
        $diger = array_diff(array_keys(array_filter($aktif, static fn ($a) => ($a['kayboldu'] ?? null) === null)), $yeni, $hatirlat);
        if ($diger) {
            $g[] = "Süren diğer kayıtlar (daha önce bildirildi):\n" . implode("\n", array_map(static fn ($k) => '- ' . $aktif[$k]['mesaj'], $diger));
        }
        $g[] = 'Ayrıntı yönetim panelinin Özet ekranındaki "Kurulum kontrolleri" bölümünde. Aynı kayıt sürdükçe en çok '
            . $tekrarSaat . ' saatte bir yeniden bildirilir; düzelince ayrıca haber verilir. Düzelen kayıt ' . $tekrarSaat
            . ' saat içinde yeniden açılırsa yeni e-posta gönderilmez. Günde en çok ' . self::EPOSTA_GUNLUK_TAVAN
            . ' e-posta gönderilir; sonrasında yalnız yeni alarmlar.';
        return [$konu, implode("\n\n", $g)];
    }

    /** @return list<string> Ayardaki adres(ler); boşsa etkin tam yetkili yöneticilerin kayıtlı adresleri. */
    public function alicilar(): array
    {
        $out = [];
        foreach (preg_split('/[\s,;]+/', Settings::get('nobetci_eposta', '')) ?: [] as $a) {
            if ($a !== '' && Mailer::isValidAddress($a)) {
                $out[strtolower($a)] = $a;
            }
        }
        if (!$out) {
            try {
                foreach (Database::instance()->fetchAll("SELECT email FROM admins WHERE is_active = 1 AND role = 'admin' AND email <> '' ORDER BY id") as $r) {
                    if (Mailer::isValidAddress((string) $r['email'])) {
                        $out[strtolower((string) $r['email'])] = (string) $r['email'];
                    }
                }
            } catch (\Throwable) {
            }
        }
        return array_slice(array_values($out), 0, 3);
    }

    // ------------------------------------------------------------------ denetimler

    /** @return array{0: string, 1: list<array>} [panel/günlük özeti, bulgular] */
    private function kontrol(string $ad): array
    {
        return match ($ad) {
            'erisim' => $this->kontrolErisim(),
            'giris' => $this->kontrolGiris(),
            'disk' => $this->kontrolDisk(),
            'inode' => $this->kontrolInode(),
            'sertifika' => $this->kontrolSertifika(),
            'yedek' => $this->kontrolYedek(),
            'cron' => $this->kontrolCron(),
            'butunluk' => $this->kontrolButunluk(),
            'root' => $this->kontrolRoot(),
        };
    }

    private function kontrolErisim(): array
    {
        $yol = (string) $this->opt['erisim_gunlugu'];
        if ($yol === '') {
            return ['kapalı', []];
        }
        if (!is_file($yol) || !is_readable($yol)) {
            return ['okunamadı', [self::bulgu('erisim_gunlugu', 'uyari', 'Web sunucusu erişim günlüğü okunamıyor (' . $yol . '): 5xx ve 429 sayımı yapılamadı.')]];
        }
        $dk = $this->ayar('nobetci_pencere_dk', 10, 1, 120);
        $s = self::durumSay([$yol, $yol . '.1'], $this->simdi - $dk * 60);
        $e5 = $this->ayar('nobetci_5xx_esik', 10, 0, 1000000);
        $e429 = $this->ayar('nobetci_429_esik', 150, 0, 1000000);
        $b = [];
        if ($e5 > 0 && $s['5xx'] >= $e5) {
            $b[] = self::bulgu('http_5xx', 'alarm', "Son {$dk} dakikada {$s['5xx']} sunucu hatası (5xx) yanıtı verildi; eşik {$e5}, toplam {$s['toplam']} istek.");
        }
        if ($e429 > 0 && $s['429'] >= $e429) {
            $b[] = self::bulgu('http_429', 'uyari', "Son {$dk} dakikada {$s['429']} istek hız sınırına takıldı (429); eşik {$e429}, toplam {$s['toplam']} istek. Saldırı ya da hatalı bir bot olabilir.");
        }
        return ["son {$dk} dk: {$s['toplam']} istek, {$s['5xx']} 5xx, {$s['429']} 429", $b];
    }

    private function kontrolGiris(): array
    {
        $esik = $this->ayar('nobetci_giris_esik', 20, 0, 1000000);
        if ($esik === 0) {
            return ['kapalı', []];
        }
        $db = Database::instance();
        $r = $db->fetch('SELECT COUNT(*) AS n, COUNT(DISTINCT ip) AS k FROM login_attempts WHERE success = 0 AND created_at >= ?',
            [date('Y-m-d H:i:s', $this->simdi - 3600)]) ?? ['n' => 0, 'k' => 0];
        $n = (int) $r['n'];
        $k = (int) $r['k'];
        $b = [];
        if ($n >= $esik) {
            $b[] = self::bulgu('giris_basarisiz', 'alarm', "Son 1 saatte {$n} başarısız yönetim paneli girişi denendi ({$k} farklı kaynaktan; eşik {$esik}).");
        }
        return ["son 1 saat: {$n} başarısız giriş", $b];
    }

    private function kontrolDisk(): array
    {
        $d = $this->opt['disk'];
        if (is_array($d)) {
            [$top, $bos] = [(float) $d[0], (float) $d[1]];
        } else {
            $yol = (string) $this->opt['disk_yolu'];
            $top = @disk_total_space($yol);
            $bos = @disk_free_space($yol);
        }
        if (!$top || $bos === false) {
            return ['okunamadı', [self::bulgu('disk', 'uyari', 'Disk doluluğu okunamadı.')]];
        }
        $yuzde = round((1 - $bos / $top) * 100, 1);
        $esik = $this->ayar('nobetci_disk_esik', 85, 50, 99);
        $alarmEsik = min(99, $esik + 10);
        $gb = number_format($bos / 1073741824, 1, ',', '.');
        $ozet = '%' . str_replace('.', ',', (string) $yuzde) . " dolu, {$gb} GB boş";
        if ($yuzde >= $alarmEsik) {
            return [$ozet, [self::bulgu('disk', 'alarm', "Disk {$ozet} (alarm eşiği %{$alarmEsik}). Yedekler, günlükler ve veritabanı yazılamayabilir.")]];
        }
        if ($yuzde >= $esik) {
            return [$ozet, [self::bulgu('disk', 'uyari', "Disk {$ozet} (uyarı eşiği %{$esik}).")]];
        }
        return [$ozet, []];
    }

    /**
     * Inode doluluğu: çok sayıda küçük dosya (oturum, hız sınırı sayaçları) diski bayt olarak doldurmadan dosya oluşturmayı
     * durdurabilir. PHP'de statvfs yok; "stat -f" kabuksuz çalıştırılır (proc_open; komut satırı PHP'sinde açık). Okunamazsa ya da
     * dosya sistemi sabit inode sayısı bildirmiyorsa (btrfs gibi) denetim atlanır, bulgu üretilmez.
     */
    private function kontrolInode(): array
    {
        $d = $this->opt['inode'];
        if ($d === false) {
            return ['kapalı', []];
        }
        if (is_array($d)) {
            [$top, $bos] = [(int) $d[0], (int) $d[1]];
        } else {
            [$kod, $cikti] = self::komut(['stat', '-f', '-c', '%c %d', (string) $this->opt['disk_yolu']]);
            if ($kod !== 0 || !preg_match('/^(\d+) (\d+)\s*$/', $cikti, $m)) {
                return ['okunamadı (stat -f yok), atlandı', []];
            }
            [$top, $bos] = [(int) $m[1], (int) $m[2]];
        }
        if ($top <= 0) {
            return ['dosya sistemi inode sayısı bildirmiyor, atlandı', []];
        }
        $yuzde = round((1 - $bos / $top) * 100, 1);
        $esik = $this->ayar('nobetci_disk_esik', 85, 50, 99);
        $alarmEsik = min(99, $esik + 10);
        $ozet = 'inode %' . str_replace('.', ',', (string) $yuzde) . ' dolu, ' . number_format($bos, 0, ',', '.') . ' boş';
        if ($yuzde >= $alarmEsik) {
            return [$ozet, [self::bulgu('inode', 'alarm', "Dosya sisteminde {$ozet} (alarm eşiği %{$alarmEsik}). Yeni dosya oluşturulamayabilir: "
                . 'oturumlar, yedekler ve günlükler yazılamaz. storage/cache altındaki rl_*.json sayaçlarının ve storage/sessions\'ın sayısına bakın.')]];
        }
        if ($yuzde >= $esik) {
            return [$ozet, [self::bulgu('inode', 'uyari', "Dosya sisteminde {$ozet} (uyarı eşiği %{$esik}).")]];
        }
        return [$ozet, []];
    }

    private function kontrolSertifika(): array
    {
        $alan = (string) $this->opt['alan_adi'];
        if ($alan === '') {
            return ['atlandı (alan adı yok)', []];
        }
        $bitis = null;
        $kaynak = '';
        $dosya = (string) $this->opt['sertifika'];
        if ($dosya !== '' && is_file($dosya) && is_readable($dosya)) {
            $x = @openssl_x509_parse((string) file_get_contents($dosya));
            $bitis = is_array($x) && isset($x['validTo_time_t']) ? (int) $x['validTo_time_t'] : null;
            $kaynak = 'dosya';
        } elseif ($this->opt['tls']) {
            $bitis = self::tlsBitis((string) $this->opt['tls_adres'], $alan);
            $kaynak = 'TLS';
        }
        if ($bitis === null) {
            return ['okunamadı', [self::bulgu('sertifika', 'uyari', 'TLS sertifikasının bitiş tarihi okunamadı (' . $alan . ').')]];
        }
        $gun = (int) floor(($bitis - $this->simdi) / 86400);
        $esik = $this->ayar('nobetci_sertifika_gun', 21, 1, 90);
        $ozet = "{$gun} gün kaldı (" . date('d.m.Y', $bitis) . ", {$kaynak})";
        if ($gun < 0) {
            return [$ozet, [self::bulgu('sertifika', 'alarm', "TLS sertifikasının süresi doldu ({$alan}, " . date('d.m.Y', $bitis) . '). Ziyaretçiler güvenlik uyarısı görür.')]];
        }
        if ($gun < 7) {
            return [$ozet, [self::bulgu('sertifika', 'alarm', "TLS sertifikasının bitişine {$gun} gün kaldı ({$alan}); otomatik yenileme çalışmıyor olabilir.")]];
        }
        if ($gun < $esik) {
            return [$ozet, [self::bulgu('sertifika', 'uyari', "TLS sertifikasının bitişine {$gun} gün kaldı ({$alan}; eşik {$esik} gün). Otomatik yenileme normalde 30 gün kala yapılır.")]];
        }
        return [$ozet, []];
    }

    /** Kendi alan adına TLS el sıkışması (SNI ile) ve sunulan sertifikanın bitişi; doğrulama yapılmaz, süresi dolmuşu da okumak için. */
    public static function tlsBitis(string $adres, string $alan, float $sure = 5.0): ?int
    {
        $ctx = stream_context_create(['ssl' => ['peer_name' => $alan, 'SNI_enabled' => true, 'capture_peer_cert' => true,
            'verify_peer' => false, 'verify_peer_name' => false]]);
        $hedef = str_contains($adres, ':') ? '[' . $adres . ']' : $adres;
        $fp = @stream_socket_client('ssl://' . $hedef . ':443', $no, $str, $sure, STREAM_CLIENT_CONNECT, $ctx);
        if (!is_resource($fp)) {
            return null;
        }
        $p = stream_context_get_params($fp)['options']['ssl']['peer_certificate'] ?? null;
        @fclose($fp);
        $x = $p ? @openssl_x509_parse($p) : false;
        return is_array($x) && isset($x['validTo_time_t']) ? (int) $x['validTo_time_t'] : null;
    }

    private function kontrolYedek(): array
    {
        $saat = $this->ayar('nobetci_yedek_saat', 26, 0, 720);
        if ($saat === 0) {
            return ['kapalı', []];
        }
        $f = (string) $this->opt['yedek_durum'];
        if ($f === '') {
            return ['kapalı', []];
        }
        if (!is_file($f) || !is_readable($f)) {
            return ['durum dosyası yok', [self::bulgu('yedek', 'alarm', 'Gece yedeğinin durum dosyası yok ya da okunamıyor: yedeğin alındığı doğrulanamıyor.')]];
        }
        $d = json_decode((string) file_get_contents($f), true);
        if (!is_array($d)) {
            return ['durum dosyası bozuk', [self::bulgu('yedek', 'alarm', 'Gece yedeğinin durum dosyası okunamadı (JSON bozuk).')]];
        }
        $son = (int) ($d['son_basari'] ?? 0);
        $boyut = (int) ($d['boyut_db'] ?? 0);
        $ozet = ($son > 0 ? 'son başarı ' . date('d.m.Y H:i', $son) : 'hiç başarılı yedek yok')
            . ($boyut > 0 ? ', döküm ' . number_format($boyut / 1048576, 2, ',', '.') . ' MB' : '')
            . (isset($d['tablo']) ? ', ' . (int) $d['tablo'] . ' tablo' : '');
        $b = [];
        if (($d['son_sonuc'] ?? '') === 'hata') {
            $asama = preg_replace('/[^a-z0-9_ -]/i', '', (string) ($d['asama'] ?? '')) ?: 'bilinmiyor';
            $zaman = (int) ($d['son_deneme'] ?? 0);
            $neden = $asama === 'gonderim' ? 'GitHub\'a gönderilemedi' : 'yarıda kaldı (aşama: ' . mb_substr($asama, 0, 40) . ')';
            $b[] = self::bulgu('yedek', 'alarm', 'Son yedek koşusu ' . $neden . ($zaman > 0 ? ', ' . date('d.m.Y H:i', $zaman) : '')
                . '. Ayrıntı sunucudaki yedek günlüğünde.');
        } elseif ($son <= 0 || $this->simdi - $son > $saat * 3600) {
            $once = $son > 0 ? (int) floor(($this->simdi - $son) / 3600) . ' saat önce' : 'hiç';
            $b[] = self::bulgu('yedek', 'alarm', "Son başarılı sunucu dışı yedek {$once} alındı (sınır {$saat} saat). Gece yedeği çalışmıyor olabilir.");
        }
        // Şifreli yedekler yıllık depolara yazılır; bir yılın deposu o yıl bittikten bir yıl sonra silinir (gizlilik metnindeki
        // "en çok 2 yıl"). Yeni yıla girildiği hâlde eski depoya yazılıyorsa bu süre aşılmaya başlar.
        if (isset($d['depo_yili']) && preg_match('/^\d{4}$/', (string) $d['depo_yili'])) {
            $depo = (int) $d['depo_yili'];
            $yil = (int) date('Y', $this->simdi);
            $ozet .= ', depo ' . $depo;
            if ($depo < $yil) {
                $b[] = self::bulgu('yedek_depo_yili', 'uyari', "Şifreli yedekler hâlâ {$depo} yılının deposuna yazılıyor. {$yil} yılı için yeni "
                    . 'özel depo açılıp gece yedeği ona yönlendirilmeli; ' . ($yil - 2) . ' ve önceki yılların depoları (GitHub ve sunucudaki '
                    . 'kopyası) silinmeli. Gizlilik metnindeki "en çok 2 yıl" süresi buna dayanır.');
            }
        } else {
            $ozet .= ', depo yılı yazılmıyor';
        }
        return [$ozet, $b];
    }

    private function kontrolCron(): array
    {
        $b = [];
        $ozet = [];
        $f = (string) $this->opt['bakim_gunlugu'];
        if ($f !== '' && is_file($f)) {
            $yas = $this->simdi - (int) filemtime($f);
            $satirlar = self::sonSatirlar($f, 60);
            $son = $satirlar ? $satirlar[count($satirlar) - 1] : '';
            $bitis = 'günlük: döndürme/temizlik yapıldı';
            if ($yas > self::BAKIM_GECIKME_SN) {
                $b[] = self::bulgu('cron_bakim', 'uyari', 'Saatlik bakım görevi ' . (int) floor($yas / 3600) . ' saattir çalışmadı. Oturum temizliği ile ziyaretçi '
                    . 'kayıtlarının kısaltılması ve silinmesi bu göreve bağlı.');
            } elseif ($son !== $bitis) {
                $b[] = self::bulgu('cron_bakim', 'uyari', 'Son bakım koşusu yarıda kesildi; son satır: "' . self::alinti($son) . '".');
            } else {
                // Son koşunun bloğu: bir önceki bitiş satırından sonrası.
                $blok = [];
                for ($i = count($satirlar) - 2; $i >= 0 && $satirlar[$i] !== $bitis; $i--) {
                    $blok[] = $satirlar[$i];
                }
                foreach (array_reverse($blok) as $s) {
                    if (preg_match('/PHP (Fatal|Parse|Warning)|Uncaught|yapılamadı|\(UYARI\)|: atlandı \(/u', $s)) {
                        $b[] = self::bulgu('cron_bakim', 'uyari', 'Son bakım koşusunda hata izi: "' . self::alinti($s) . '".');
                        break;
                    }
                }
            }
            $ozet[] = 'bakım ' . (int) floor($yas / 60) . ' dk önce';
        }
        $f = (string) $this->opt['guncelleme_gunlugu'];
        if ($f !== '' && is_file($f)) {
            $satirlar = self::sonSatirlar($f, 80);
            $bittiler = array_keys(array_filter($satirlar, static fn ($s) => str_contains($s, '] Bitti:')));
            $bas = count($bittiler) >= 2 ? $bittiler[count($bittiler) - 2] + 1 : 0;
            foreach (array_slice($satirlar, $bas) as $s) {
                if (preg_match('/PHP (Fatal|Parse)|Uncaught|yazılamıyor/u', $s)) {
                    $b[] = self::bulgu('cron_guncelleme', 'uyari', 'Otomatik güncelleme görevinde hata izi: "' . self::alinti($s) . '".');
                    break;
                }
                if (str_contains($s, '] Bitti:') && preg_match('/(\d+) hata\b/u', $s, $m) && (int) $m[1] > 0) {
                    $b[] = self::bulgu('cron_guncelleme', 'uyari', "Otomatik güncellemenin son koşusunda {$m[1]} kaynak hata verdi (Yönetim → Otomatik güncelleme).");
                    break;
                }
            }
            $ozet[] = 'güncelleme ' . date('d.m H:i', (int) filemtime($f));
        }
        return [$ozet ? implode(', ', $ozet) : 'günlük yok', $b];
    }

    private function kontrolButunluk(): array
    {
        if (Settings::get('nobetci_butunluk', '1') !== '1') {
            return ['kapalı', []];
        }
        $kok = realpath((string) $this->opt['webroot']);
        if ($kok === false || !is_dir($kok . '/.git')) {
            return ['git deposu değil, atlandı', []];
        }
        $git = [(string) $this->opt['git'], '-c', 'safe.directory=' . $kok, '-c', 'core.fileMode=false', '--no-optional-locks', '-C', $kok];
        // Hız sınırı sayaçları (rl_*.json) sayıca çok olabilir ve betik değildir: çıktıyı şişirmesinler diye dışarıda tutulur
        [$kod, $cikti] = self::komut(array_merge($git, ['status', '--porcelain=v1', '-z', '--untracked-files=all', '--ignored', '--', '.',
            ':(exclude,glob)storage/cache/rl_*.json', ':(exclude,glob)storage/cache/*/rl_*.json']));
        if ($kod !== 0) {
            return ['denetlenemedi', [self::bulgu('webroot', 'uyari', "Webroot bütünlüğü denetlenemedi (git çıkış kodu {$kod}).", 2)]];
        }
        [$kod, $head] = self::komut(array_merge($git, ['rev-parse', 'HEAD']));
        if ($kod === 0 && preg_match('/^[0-9a-f]{40}$/', trim($head))) {
            $this->head = trim($head);
        }
        $parcalar = $this->opt['arama_parcalari'] ?? null;
        if ($parcalar === null && $kok === realpath(ROOT_PATH)) {
            $parcalar = \App\Core\Arama\Dizin::kayitliParcalar();
        }
        $farklar = self::butunlukFarklari($cikti, (array) $this->opt['butunluk_haric'], $parcalar);
        $ozet = 'HEAD ' . ($this->head ? substr($this->head, 0, 7) : '?') . ', ' . count($farklar) . ' fark';
        if (!$farklar) {
            return [$ozet, []];
        }
        $liste = implode(', ', array_slice($farklar, 0, 5)) . (count($farklar) > 5 ? ' …' : '');
        return [$ozet, [self::bulgu('webroot', 'alarm', 'Webroot\'ta git\'e göre beklenmeyen ' . count($farklar) . ' değişiklik: ' . $liste
            . '. Yayın dışında dosya değiştiyse site ele geçirilmiş olabilir: olay müdahale el kitabındaki "Site hacklendi" adımları.', 2)]];
    }

    /**
     * git status --porcelain=v1 -z --ignored çıktısından beklenmeyen farklar. Yok sayılan (!!) dosyalardan yalnız şunlar olağandır:
     * config.php, uploads/ altındaki görsel/PDF ve storage/ altındaki betik olmayan dosyalar. storage/ altında çalıştırılabilir
     * uzantılı dosya yalnız bilinen önbellek adlarıyla olağandır: Cache dosyaları (storage/cache/<anahtar>.cache.php) ve arama
     * dizini parçaları (storage/cache/arama/<kaynak>-<12 hex>.php). Kayıtlı parça listesi verilirse ($aramaParcalari; mühürlü iz
     * defteri ve manifestten) asıl dizin klasöründe yalnız listedekiler olağandır; adı uyan ama kayıtsız bir dosya da bildirilir.
     * Test önbellek klasörlerinde (storage/cache/test*) yalnız ad denetlenir.
     * @param list<string> $haric tam yol eşleşmesiyle dışarıda tutulanlar
     * @param ?list<string> $aramaParcalari storage/cache/arama/ içindeki kayıtlı PHP parçalarının dosya adları; null = bilinmiyor
     * @return list<string>
     */
    public static function butunlukFarklari(string $cikti, array $haric = [], ?array $aramaParcalari = null): array
    {
        $kayitli = $aramaParcalari === null ? null : array_flip($aramaParcalari);
        $ogeler = explode("\0", $cikti);
        $farklar = [];
        for ($i = 0, $n = count($ogeler); $i < $n; $i++) {
            $o = $ogeler[$i];
            if (strlen($o) < 4) {
                continue;
            }
            $xy = substr($o, 0, 2);
            $yol = substr($o, 3);
            if ($xy[0] === 'R' || $xy[0] === 'C') {
                $i++; // yeniden adlandırmada kaynak yol ayrı öğedir
            }
            if (in_array($yol, $haric, true)) {
                continue;
            }
            if ($xy === '!!') {
                if ($yol === 'app/config/config.php') {
                    continue;
                }
                if (str_starts_with($yol, 'uploads/')) {
                    $uz = strtolower(pathinfo($yol, PATHINFO_EXTENSION));
                    if (!in_array($uz, self::YUKLEME_UZANTILARI, true) && !in_array(basename($yol), ['.htaccess', '.gitkeep', 'index.html'], true)) {
                        $farklar[] = 'yabancı yükleme ' . $yol;
                    }
                    continue;
                }
                if (str_starts_with($yol, 'storage/')) {
                    if (preg_match('/\.(php\d?|phtml|phar|pht|phps|cgi|pl|py|sh)$/i', $yol) && !self::bilinenOnbellek($yol, $kayitli)) {
                        $farklar[] = 'storage içinde betik ' . $yol;
                    }
                    continue;
                }
                $farklar[] = 'yok sayılan ' . $yol;
                continue;
            }
            $farklar[] = ($xy === '??' ? 'izlenmeyen' : trim($xy)) . ' ' . $yol;
        }
        return $farklar;
    }

    /** @param ?array<string, int> $kayitli kayıtlı arama parçası adları (anahtar olarak); null = yalnız ad denetimi */
    private static function bilinenOnbellek(string $yol, ?array $kayitli): bool
    {
        if (!preg_match('#^storage/cache/(test[a-z0-9-]{0,20}/)?(arama/)?([^/]+)$#', $yol, $m)) {
            return false;
        }
        if ($m[2] === '') {
            return (bool) preg_match('/^[A-Za-z0-9_-]+\.cache\.php$/', $m[3]);
        }
        if (!preg_match('/^[a-z0-9_]{1,40}-[0-9a-f]{12}\.php$/', $m[3])) {
            return false;
        }
        return $kayitli === null || $m[1] !== '' || isset($kayitli[$m[3]]);
    }

    /**
     * Root denetim görevinin yazdığı sonuç dosyası (servisler, fail2ban, SSH girişi…). Dosya yoksa root görevi kurulmamıştır, bulgu yok.
     * Biçim: {"zaman": unix, "bulgular": [{"anahtar","seviye","mesaj","tek_sefer"}]}
     */
    private function kontrolRoot(): array
    {
        $f = (string) $this->opt['root_durum'];
        if ($f === '' || !is_file($f)) {
            return ['kurulu değil', []];
        }
        $d = is_readable($f) ? json_decode((string) file_get_contents($f), true) : null;
        if (!is_array($d)) {
            return ['okunamadı', [self::bulgu('root_dosya', 'uyari', 'Root denetimlerinin sonuç dosyası okunamadı.')]];
        }
        $zaman = (int) ($d['zaman'] ?? 0);
        if ($this->simdi - $zaman > self::ROOT_ESKI_SN) {
            return ['eski', [self::bulgu('root_dosya', 'uyari', 'Root denetimleri (servisler, fail2ban, SSH girişleri) ' . (int) floor(($this->simdi - $zaman) / 60)
                . ' dakikadır çalışmadı.')]];
        }
        $yeniDosya = $zaman > (int) ($this->onceki['root_islenen'] ?? 0);
        $b = [];
        foreach ((array) ($d['bulgular'] ?? []) as $r) {
            if (!is_array($r)) {
                continue;
            }
            $anahtar = 'root_' . substr((string) preg_replace('/[^a-z0-9_]/', '', strtolower((string) ($r['anahtar'] ?? ''))), 0, 40);
            $seviye = ($r['seviye'] ?? '') === 'alarm' ? 'alarm' : 'uyari';
            $mesaj = self::alinti((string) ($r['mesaj'] ?? ''), 300);
            if ($anahtar === 'root_' || $mesaj === '') {
                continue;
            }
            if (!empty($r['tek_sefer'])) {
                if ($yeniDosya) {
                    $this->rootBilgi[] = ['anahtar' => $anahtar, 'mesaj' => $mesaj];
                }
                continue;
            }
            $b[] = self::bulgu($anahtar, $seviye, $mesaj);
        }
        $this->rootZaman = $zaman;
        return [count($b) . ' bulgu (' . date('H:i', $zaman) . ')', $b];
    }

    // ------------------------------------------------------------------ yardımcılar

    /** @return array{anahtar: string, seviye: string, mesaj: string, ardisik?: int} */
    private static function bulgu(string $anahtar, string $seviye, string $mesaj, int $ardisik = 1): array
    {
        $b = ['anahtar' => $anahtar, 'seviye' => $seviye, 'mesaj' => $mesaj];
        if ($ardisik > 1) {
            $b['ardisik'] = $ardisik;
        }
        return $b;
    }

    private function ayar(string $anahtar, int $varsayilan, int $min, int $max): int
    {
        $v = trim(Settings::get($anahtar, (string) $varsayilan));
        if (!preg_match('/^\d+$/', $v)) {
            return $varsayilan;
        }
        return max($min, min($max, (int) $v));
    }

    /** Günlük alıntısı: kontrol karakteri, IP ve e-posta maskelenir, kısaltılır. */
    public static function alinti(string $s, int $uzunluk = 160): string
    {
        $s = (string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', $s);
        $s = (string) preg_replace('/\b\d{1,3}(?:\.\d{1,3}){3}\b/', '***', $s);
        // IPv6: en az üç iki nokta ya da "::" (saat damgası 03:00:10 maskelenmez)
        $s = (string) preg_replace('/(?<![\w:])(?=[0-9a-f:]*::|(?:[0-9a-f]*:){3})[0-9a-f:]{2,39}(?![\w:])/i', '***', $s);
        $s = Mailer::maskText($s);
        $s = trim($s);
        return mb_strlen($s) > $uzunluk ? mb_substr($s, 0, $uzunluk) . '…' : $s;
    }

    /**
     * nginx erişim günlüğünde zamanı $baslangic ve sonrasında olan satırların durum kodu sayımı. Dosyayı sondan geriye okur, daha eski
     * bir satıra gelince durur; ilk dosyanın başına kadar eski satır yoksa (günlük yeni döndürülmüş) sıradaki dosyaya (.1) geçer.
     * Biçimden bağımsızdır: "[zaman] "istek" durum" dizisi yeter (combined ve sorgusuz özel biçim).
     * @param list<string> $dosyalar yeni → eski
     * @return array{toplam: int, '5xx': int, '429': int}
     */
    public static function durumSay(array $dosyalar, int $baslangic, int $enCokBayt = 33554432): array
    {
        $say = ['toplam' => 0, '5xx' => 0, '429' => 0];
        $okunan = 0;
        foreach ($dosyalar as $f) {
            if (!is_file($f) || !is_readable($f) || str_ends_with($f, '.gz')) {
                break;
            }
            $fp = @fopen($f, 'rb');
            if ($fp === false) {
                break;
            }
            fseek($fp, 0, SEEK_END);
            $pos = (int) ftell($fp);
            $kalan = '';
            $bitti = false;
            while ($pos > 0 && !$bitti && $okunan < $enCokBayt) {
                $n = min(65536, $pos);
                $pos -= $n;
                fseek($fp, $pos);
                $parca = (string) fread($fp, $n);
                $okunan += $n;
                $satirlar = explode("\n", $parca . $kalan);
                $kalan = $pos > 0 ? (string) array_shift($satirlar) : '';
                for ($i = count($satirlar) - 1; $i >= 0; $i--) {
                    $r = self::erisimSatiri($satirlar[$i]);
                    if ($r === null) {
                        continue;
                    }
                    if ($r[0] < $baslangic) {
                        $bitti = true;
                        break;
                    }
                    $say['toplam']++;
                    if ($r[1] >= 500 && $r[1] <= 599) {
                        $say['5xx']++;
                    } elseif ($r[1] === 429) {
                        $say['429']++;
                    }
                }
            }
            fclose($fp);
            if ($bitti || $okunan >= $enCokBayt) {
                break;
            }
        }
        return $say;
    }

    /** @return ?array{0: int, 1: int} [unix zaman, durum kodu] */
    public static function erisimSatiri(string $s): ?array
    {
        if (!preg_match('~\[(\d{2})/([A-Z][a-z]{2})/(\d{4}):(\d{2}):(\d{2}):(\d{2}) ([+-])(\d{2})(\d{2})\] "(?:[^"\\\\]|\\\\.)*" (\d{3}) ~', $s, $m)
            || !isset(self::AY[$m[2]])) {
            return null;
        }
        $t = gmmktime((int) $m[4], (int) $m[5], (int) $m[6], self::AY[$m[2]], (int) $m[1], (int) $m[3]);
        $fark = ((int) $m[8] * 3600 + (int) $m[9] * 60) * ($m[7] === '-' ? -1 : 1);
        return [$t - $fark, (int) $m[10]];
    }

    /** Dosyanın son $n satırı (boş satırlar hariç; en çok 256 KB okunur). @return list<string> */
    public static function sonSatirlar(string $f, int $n): array
    {
        $fp = @fopen($f, 'rb');
        if ($fp === false) {
            return [];
        }
        fseek($fp, 0, SEEK_END);
        $boy = (int) ftell($fp);
        $oku = min($boy, 262144);
        fseek($fp, $boy - $oku);
        $veri = (string) fread($fp, $oku);
        fclose($fp);
        $satirlar = array_values(array_filter(array_map('rtrim', explode("\n", $veri)), static fn ($s) => $s !== ''));
        if ($oku < $boy && $satirlar) {
            array_shift($satirlar); // ilk satır yarım olabilir
        }
        return array_slice($satirlar, -$n);
    }

    /** Kabuksuz komut (dizi biçimi; argümanlar kabuğa verilmez). @param list<string> $argv @return array{0: int, 1: string} */
    private static function komut(array $argv): array
    {
        $p = @proc_open($argv, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (!is_resource($p)) {
            return [127, ''];
        }
        $out = (string) stream_get_contents($pipes[1]);
        stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        return [proc_close($p), $out];
    }

    public static function oku(string $f): array
    {
        $d = is_file($f) ? json_decode((string) @file_get_contents($f), true) : null;
        return is_array($d) ? $d : [];
    }

    private static function yaz(string $f, array $durum): void
    {
        $dir = dirname($f);
        if (!is_dir($dir) && !@mkdir($dir, 0770, true) && !is_dir($dir)) {
            throw new \RuntimeException('Nöbetçi durum klasörü oluşturulamadı.');
        }
        if (!is_file($dir . '/.htaccess')) {
            @file_put_contents($dir . '/.htaccess', "Require all denied\n");
        }
        $tmp = $f . '.' . bin2hex(random_bytes(4)) . '.tmp';
        $json = json_encode($durum, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($json === false || @file_put_contents($tmp, $json . "\n", LOCK_EX) === false || !@rename($tmp, $f)) {
            @unlink($tmp);
            throw new \RuntimeException('Nöbetçi durum dosyası yazılamadı.');
        }
        @chmod($f, 0660);
    }

    /**
     * Panel (Health) için: etkin bulgular ve nöbetçinin kendi sağlığı. Durum dosyası yoksa nöbetçi kurulmamıştır, boş döner.
     * Yalnız dosya okur, hiçbir zaman istisna atmaz.
     * @return list<array{level: 'error'|'warning', message: string}>
     */
    public static function panelUyarilari(?string $dosya = null, ?int $simdi = null): array
    {
        try {
            $f = $dosya ?? self::durumDosyasi();
            if (!is_file($f)) {
                return [];
            }
            $simdi ??= time();
            $d = self::oku($f);
            $out = [];
            $son = (int) ($d['son_calisma'] ?? 0);
            if ($simdi - $son > self::CALISMADI_UYARI_SN) {
                $out[] = ['level' => 'warning', 'message' => 'Nöbetçi ' . ($son > 0 ? (int) floor(($simdi - $son) / 60) . ' dakikadır' : 'hiç')
                    . ' çalışmadı: sunucu izleme uyarıları üretilmiyor. Zamanlanmış görevi (app/cli/nobetci.php) kontrol edin.'];
            }
            foreach ((array) ($d['aktif'] ?? []) as $a) {
                if (!is_array($a) || ($a['kayboldu'] ?? null) !== null) {
                    continue;
                }
                $out[] = ['level' => ($a['seviye'] ?? '') === 'alarm' ? 'error' : 'warning',
                    'message' => 'Nöbetçi: ' . (string) ($a['mesaj'] ?? '') . ' (ilk görülme ' . date('d.m.Y H:i', (int) ($a['ilk'] ?? 0)) . ')'];
            }
            $gun = (array) ($d['eposta_gun'] ?? []);
            if (($gun['gun'] ?? '') === date('Y-m-d', $simdi) && (int) ($gun['bastirilan'] ?? 0) > 0) {
                $out[] = ['level' => 'warning', 'message' => 'Nöbetçi bugün günlük e-posta sınırına (' . self::EPOSTA_GUNLUK_TAVAN
                    . ') ulaştı: sonraki bildirimler yalnız bu panelde görünür, yeni alarmlar yine e-postayla gider. Çok sayıda bildirim '
                    . 'saldırı ya da sürekli gidip gelen bir sorun olabilir; olay listesine bakın.'];
            }
            if (isset($d['eposta_hata']['zaman'])) {
                $out[] = ['level' => 'warning', 'message' => 'Nöbetçi uyarı e-postası gönderilemedi (son deneme '
                    . date('d.m.Y H:i', (int) $d['eposta_hata']['zaman']) . '); ayrıntı Hata günlüğünde. Yönetim → E-posta ekranından posta sunucusunu kontrol edin.'];
            }
            return $out;
        } catch (\Throwable) {
            return [];
        }
    }
}
