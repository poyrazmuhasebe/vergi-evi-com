<?php
declare(strict_types=1);

namespace App\Core\Guncelleme;

use App\Core\Audit;
use App\Core\Database;
use App\Core\Logger;
use App\Core\Settings;

/**
 * Otomatik güncelleme yöneticisi (BRIEF "OG" API anlaşması): kaynak sorgusu → doğrulama → (güvenliyse) uygulama ya da öneri,
 * geçmiş kaydı, öneri onay/ret, geri alma ve cron koşusu. Panel (OtomatikGuncellemeController) ve app/cli/guncelle.php kullanır.
 *
 * OG v2 hattı (docs/denetim/og-v2-mimari.md §2): değerlendir (çek, ayrıştır, Dogrulayici: biçim + süreklilik + Profiller) →
 * politika (karma uygulama) → GÖLGE (Golge: tek işlemde yaz, tüm araç sayfaları + formül taban testleri, ROLLBACK) → uygula / öneri /
 * KARANTİNA. Karantina (biçim bozuk B, makul aralık dışı ya da ölçek hatası B/D, gölge duman başarısız F) hiç uygulanmaz ve onaya da
 * sunulmaz; geçmişte durum 'karantina' + JSON 'karantina' (kategori, nedenler) ve 'golge' özeti, ayrıca Notlar::ekle. Gölge yapılamazsa
 * (koruma eksik, süre, kilit) otomatik aday onaya düşer. Cron'da gecenin bütün adayları tek gölge paketinde denenir (paketGolge).
 *
 * Uygulama kuralı:
 *  - panel, uygula=true: GÜVENLİ değişiklikler gölgeden geçerse uygulanır (yönetici açıkça istedi), güvenli olmayanlar öneri olur.
 *  - cron: kaynak ayarı otomatik_uygula=1, kaynak otomatikUygunMu() ve parametrenin profili (Profiller) varsa güvenli değişiklikler
 *    gölgeden geçerse uygulanır; aksi hâlde hepsi öneri.
 *  - uygula=false: hiçbir şey yazılmaz; değişiklik varsa öneri ("onay bekliyor") kaydı oluşur (aynı öneri zaten bekliyorsa yinelenmez).
 *  - Kaynak hatası → HİÇBİR ŞEY yazılmaz, durum 'hata' (ya da kaynağın bildirdiği 'eksik'/'okunamadi'); herhangi bir biçim hatası →
 *    durum 'karantina' (kategori B); ikisi de geçmişe ve günlüğe yazılır.
 *  - Cron + yalnız-öneri kaynağı (otomatikUygunMu false; RG kaynakları son 7 günü tarar): daha önce REDDEDİLEN öneriyle aynı
 *    değişiklik (aynı özet) yeniden onaya sunulmaz; panelden elle sorgu yine öneri oluşturur.
 *  - İzleme bildirimleri (Sonuc::bildirimler, IzlemeKaynagi): parametreye dokunulmaz; her bildirim geçmişe durum 'izleme',
 *    onay_durumu 'incelenecek' kaydı olarak BİR KEZ yazılır (özet = bağlantı + konu); yönetici bildirimIncelendi() ile kapatır.
 */
final class Yonetici
{
    public const TETIKLER = ['cron', 'panel'];
    public const ONAY = ['yok', 'bekliyor', 'onaylandi', 'reddedildi', 'geri_alindi', 'incelenecek', 'incelendi'];
    public const IZLEME = 'izleme';
    public const DURUMLAR = [Sonuc::GUNCEL, Sonuc::GUNCELLEME_VAR, Sonuc::HATA, Sonuc::EKSIK, Sonuc::OKUNAMADI, Sonuc::KARANTINA, self::IZLEME];
    public const SAAT = 3; // Europe/Istanbul 03:00
    public const SAAT_DILIMI = 'Europe/Istanbul';
    public const SAYFA_BOYU = 30;

    /** Varsayılan istemci (yalnız testler: sahte istemciyi uçtan uca istek testinde controller'a vermek için). */
    private static ?Istemci $varsayilanIstemci = null;

    private Istemci $http;
    private Depo $depo;
    /** @var array<string, Kaynak>|null */
    private ?array $kaynaklar;
    /** Gölge denetleyicisi (null → varsayılan Golge; testler hata enjeksiyonu için Duman/ek denetimli Golge verir). */
    private ?Golge $golge = null;
    /** @var array<int, array<string, mixed>> bu nesnenin yaptığı gölge koşularının özetleri (ön deneme / günlük için) */
    private array $sonKosular = [];
    /** M4: gölge + uygulama TEK kilit penceresinde; tutuluyorsa golgeKos/sonuclandir kilidi yeniden almaz. */
    private ?Kilit $uygulamaKilidi = null;
    /** M4: pencere kilidi alınamadıysa nedeni (iç adımlar ikinci kez beklemez, aynı mesajla düşer). */
    private ?string $uygulamaKilidiHatasi = null;
    /** Ön deneme karar dosyası (yalnız testler; null → config). */
    private ?string $onDenemeDosyasi = null;

    /** @param Kaynak[]|null $kaynaklar null → KaynakKaydi */
    public function __construct(?Istemci $http = null, ?array $kaynaklar = null, ?Depo $depo = null, private ?string $bugun = null)
    {
        $this->http = $http ?? self::$varsayilanIstemci ?? new Istemci();
        $this->depo = $depo ?? new Depo();
        if ($kaynaklar !== null) {
            $m = [];
            foreach ($kaynaklar as $k) {
                $m[$k->kod()] = $k;
            }
            $this->kaynaklar = $m;
        } else {
            $this->kaynaklar = null;
        }
    }

    /** Gölge denetleyicisini değiştirir (null → varsayılan). */
    public function golgeKullan(?Golge $golge): self
    {
        $this->golge = $golge;
        return $this;
    }

    /** @return array<int, array<string, mixed>> yapılan gölge koşuları (kodlar, durum, neden, alarm, süre) */
    public function golgeKosulari(): array
    {
        return $this->sonKosular;
    }

    public static function varsayilanIstemci(?Istemci $http): void
    {
        self::$varsayilanIstemci = $http;
    }

    /** guncelleme_kaynak / guncelleme_gecmis tabloları var mı (migration uygulanmış mı)? */
    public static function tablolarHazir(): bool
    {
        try {
            Database::instance()->value('SELECT COUNT(*) FROM guncelleme_gecmis WHERE id = 0');
            Database::instance()->value('SELECT COUNT(*) FROM guncelleme_kaynak WHERE kod = ?', ['']);
            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    public static function aktifMi(): bool
    {
        return Settings::get('otomatik_guncelleme_aktif', '0') === '1';
    }

    /** @return array<string, Kaynak> */
    public function kaynaklar(): array
    {
        return $this->kaynaklar ?? KaynakKaydi::hepsi();
    }

    public function kaynak(string $kod): ?Kaynak
    {
        return $this->kaynaklar()[$kod] ?? null;
    }

    /** @return array{aktif: bool, otomatik_uygula: bool, son_sorgu: ?string, son_durum: ?string, son_mesaj: string} */
    public function kaynakAyar(string $kod): array
    {
        $r = $this->depo->db()->fetch('SELECT aktif, otomatik_uygula, son_sorgu, son_durum, son_mesaj FROM guncelleme_kaynak WHERE kod = ?', [$kod]);
        return [
            'aktif' => $r ? (int) $r['aktif'] === 1 : true,
            'otomatik_uygula' => $r ? (int) $r['otomatik_uygula'] === 1 : false,
            'son_sorgu' => $r && $r['son_sorgu'] !== null ? (string) $r['son_sorgu'] : null,
            'son_durum' => $r && (string) $r['son_durum'] !== '' ? (string) $r['son_durum'] : null,
            'son_mesaj' => $r ? (string) $r['son_mesaj'] : '',
        ];
    }

    /** Kaynak ayarını değiştirir (null = değiştirme). otomatikUygunMu() false olan kaynakta otomatik_uygula hep 0 kalır. */
    public function kaynakAyarla(string $kod, ?bool $aktif, ?bool $otomatik): array
    {
        $k = $this->kaynak($kod) ?? throw new GuncellemeHatasi('Kaynak bulunamadı: ' . $kod, 404);
        $simdi = $this->kaynakAyar($kod);
        $yeni = ['aktif' => $aktif ?? $simdi['aktif'], 'otomatik_uygula' => ($otomatik ?? $simdi['otomatik_uygula']) && $k->otomatikUygunMu()];
        $this->kaynakSatiri($kod, ['aktif' => $yeni['aktif'] ? 1 : 0, 'otomatik_uygula' => $yeni['otomatik_uygula'] ? 1 : 0]);
        return $yeni;
    }

    /**
     * Tek kaynağı sorgular (panel isteği ya da cron --kaynak). Hat: değerlendir (A1–A6) → otomatik adaylar varsa gölge (A7) →
     * sonuçlandır (uygula / öneri / karantina + geçmiş + not). Sonuç panelin JSON yanıtıdır.
     * @return array{kod: string, durum: string, mesaj: string, degisiklikler: array, uygulandi: bool, onay_bekliyor: bool, gecmis_id: ?int, sure_ms: int}
     */
    public function sorgula(string $kod, bool $uygula, string $tetik, int $adminId): array
    {
        $a = $this->degerlendir($kod, $uygula, $tetik);
        if ($a['adaylar'] === []) {
            return $this->sonuclandir($a, $adminId);
        }
        // M4: gölge ile uygulama arasında başka bir uygulama araya giremesin (ağ sorgusu kilit DIŞINDA kaldı)
        $kendi = $this->uygulamaKilidiAl();
        try {
            $liste = [$a];
            $this->paketGolge($liste);
            return $this->sonuclandir($liste[0], $adminId);
        } finally {
            if ($kendi) {
                $this->uygulamaKilidiBirak();
            }
        }
    }

    /**
     * M4: 'guncelleme-uygula' kilidini bu nesne için alır ve gölge + uygulama boyunca tutar. Zaten tutuluyorsa false (dış pencere
     * bırakır). true dönerse çağıran finally'de uygulamaKilidiBirak() çağırır. Alınamazsa kilit tutulmaz, neden saklanır:
     * golgeKos/sonuclandir ikinci kez beklemeden aynı mesajla düşer (gölge 'yapilamadi' + kilit → durum 'hata', eski davranış).
     */
    private function uygulamaKilidiAl(): bool
    {
        if ($this->uygulamaKilidi !== null) {
            return false;
        }
        $this->uygulamaKilidi = Kilit::al('guncelleme-uygula', 5.0);
        if ($this->uygulamaKilidi === null) {
            $this->uygulamaKilidiHatasi = Kilit::hataMesaji('guncelleme-uygula');
            return true; // çağıran yine uygulamaKilidiBirak() çağırsın: hata durumu sıfırlansın
        }
        return true;
    }

    private function uygulamaKilidiBirak(): void
    {
        $this->uygulamaKilidi?->birak();
        $this->uygulamaKilidi = null;
        $this->uygulamaKilidiHatasi = null;
    }

    /**
     * A1–A6: kaynağı sorgula, doğrula (biçim, süreklilik, profil), politika (karma uygulama, K1). Hiçbir şey yazmaz.
     * @return array<string, mixed> aday kaydı: kod, kaynak, sonuc, tetik, degs, durum, mesaj, adaylar (otomatik uygulanacak indeksler),
     *         karantina (?array), golge (?array), t0
     */
    private function degerlendir(string $kod, bool $uygula, string $tetik): array
    {
        $t0 = hrtime(true);
        $k = $this->kaynak($kod) ?? throw new GuncellemeHatasi('Kaynak bulunamadı: ' . $kod, 404);
        $tetik = in_array($tetik, self::TETIKLER, true) ? $tetik : 'panel';
        try {
            $s = $k->sorgula($this->http);
        } catch (IstemciHatasi $e) {
            $s = Sonuc::hata($e->getMessage());
        } catch (\Throwable $e) {
            Logger::error('Otomatik güncelleme kaynağı ' . $kod . ': ' . $e->getMessage());
            $s = Sonuc::hata('Kaynak verisi işlenemedi (' . (new \ReflectionClass($e))->getShortName() . ').');
        }
        $degs = [];
        $durum = $s->durum;
        $mesaj = $s->mesaj;
        $karantina = null;
        if (in_array($durum, [Sonuc::GUNCEL, Sonuc::GUNCELLEME_VAR], true)) {
            [$degs, $hatalar] = (new Dogrulayici($this->depo, $this->bugun))->dogrula($k, $s->degisiklikler);
            $kd = array_values(array_filter($degs, static fn (array $d): bool => !empty($d['karantina'])));
            if ($hatalar !== []) {
                // Kategori B: biçim bozuk / izinsiz parametre → kaynağın HİÇBİR değeri uygulanmaz ve onaya da sunulmaz
                $durum = Sonuc::KARANTINA;
                $mesaj = 'Kaynak verisi biçim denetiminden geçmedi (karantina), hiçbir şey değiştirilmedi: ' . implode(' ', array_slice($hatalar, 0, 5));
                $karantina = ['kategori' => 'B', 'nedenler' => array_slice($hatalar, 0, 10)];
                $degs = [];
            } elseif ($kd !== []) {
                // Kategori B/D (profil): makul aralık dışı ya da birim/ölçek hatası → kaynağın tamamı karantinada (kaynak yapısı şüpheli)
                $durum = Sonuc::KARANTINA;
                $nedenler = array_map(static fn (array $d): string => ($d['param_adi'] ?? $d['param']) . ($d['anahtar'] !== null ? ' [' . $d['anahtar'] . ']' : '')
                    . ': ' . $d['neden'], $kd);
                $mesaj = 'Değer güvenlik denetimini geçmedi (karantina), hiçbir şey değiştirilmedi: ' . implode(' ', array_slice($nedenler, 0, 3));
                $karantina = ['kategori' => (string) ($kd[0]['kategori'] ?? 'D'), 'nedenler' => array_slice($nedenler, 0, 10)];
            } elseif ($degs === []) {
                $durum = Sonuc::GUNCEL;
                $mesaj = 'Veriler güncel.' . ($s->mesaj !== '' && $s->mesaj !== 'Veriler güncel.' ? ' ' . $s->mesaj : '');
            } else {
                $durum = Sonuc::GUNCELLEME_VAR;
            }
        }
        $adaylar = [];
        if ($durum === Sonuc::GUNCELLEME_VAR) {
            // K1 karma uygulama: cron'da yalnız yapılandırılmış kaynak (otomatikUygunMu) + kaynak ayarı otomatik_uygula + güvenli + profilli
            // parametre; panelde yönetici "uygula" dediyse güvenli değişiklikler. RG metninden çıkan değer Dogrulayici'da zaten güvensiz (onay).
            $otomatik = $uygula && ($tetik === 'panel' || ($this->kaynakAyar($kod)['otomatik_uygula'] && $k->otomatikUygunMu()));
            if ($otomatik) {
                foreach ($degs as $i => $d) {
                    if (!$d['guvenli']) {
                        continue;
                    }
                    if ($tetik === 'cron' && !Profiller::otomatikIzinli((string) $d['param'])) {
                        $degs[$i]['guvenli'] = false;
                        $degs[$i]['neden'] = 'Parametre profili (makul aralık) tanımlı değil; otomatik uygulanmaz, onay gerekir.';
                        continue;
                    }
                    $adaylar[] = $i;
                }
            }
        }
        return ['kod' => $kod, 'kaynak' => $k, 'sonuc' => $s, 'tetik' => $tetik, 'degs' => $degs, 'durum' => $durum, 'mesaj' => $mesaj,
            'adaylar' => $adaylar, 'karantina' => $karantina, 'golge' => null, 't0' => $t0];
    }

    /**
     * A7: otomatik adayların gölge denetimi. Gecenin bütün adayları TEK pakette denenir (iki kaynağın değişikliği birlikte bir aracı
     * bozabilir). Paket başarısızsa ve birden çok kaynak varsa kaynaklar sırayla eklenerek yeniden denenir: kabul kümesine eklendiğinde
     * gölgeyi bozan kaynak karantinaya alınır, diğerleri ilerler; böylece canlıya giden küme her zaman BİR BÜTÜN olarak denenmiş olur
     * (ikiye bölme yerine artımlı: n ≤ birkaç kaynak için n+1 koşu; "ikisi ayrı ayrı geçer ama birlikte bozar" durumu da yakalanır).
     * Her aday kaydına 'golge' (sonuç özeti) yazılır.
     * @param array<int, array<string, mixed>> $liste degerlendir() kayıtları
     * @return array<int, array<string, mixed>> koşu özetleri
     */
    private function paketGolge(array &$liste): array
    {
        $grup = array_keys(array_filter($liste, static fn (array $a): bool => $a['adaylar'] !== []));
        if ($grup === []) {
            return [];
        }
        $kosular = [];
        $g = $this->golgeKos($liste, $grup, $kosular);
        if ($g['durum'] !== Golge::BASARISIZ || count($grup) === 1 || $g['alarm']) {
            foreach ($grup as $i) {
                $liste[$i]['golge'] = $g;
            }
            return $kosular;
        }
        $kabul = [];
        foreach ($grup as $i) {
            $g = $this->golgeKos($liste, [...$kabul, $i], $kosular);
            $liste[$i]['golge'] = $g;
            if ($g['durum'] === Golge::GECTI) {
                $kabul[] = $i;
                foreach ($kabul as $j) {
                    $liste[$j]['golge'] = $g; // son geçen koşu kabul kümesinin tamamını denedi
                }
            } elseif ($g['alarm']) {
                break; // örtük commit / geri okuma farkı: başka deneme yapılmaz
            }
        }
        return $kosular;
    }

    /** @param int[] $grup */
    private function golgeKos(array $liste, array $grup, array &$kosular): array
    {
        $degs = [];
        foreach ($grup as $i) {
            foreach ($liste[$i]['adaylar'] as $j) {
                $degs[] = $liste[$i]['degs'][$j];
            }
        }
        $kodlar = array_map(static fn (int $i): string => (string) $liste[$i]['kod'], $grup);
        $tutulan = $this->uygulamaKilidi !== null;
        $kilit = $tutulan ? $this->uygulamaKilidi : ($this->uygulamaKilidiHatasi !== null ? null : Kilit::al('guncelleme-uygula', 5.0));
        if ($kilit === null) {
            $g = ['durum' => Golge::YAPILAMADI, 'kilit' => true, 'neden' => $this->uygulamaKilidiHatasi ?? Kilit::hataMesaji('guncelleme-uygula'), 'alarm' => false, 'sorunlar' => [], 'onceden' => [],
                'etkilenen' => [], 'metin' => [], 'sayfa' => 0, 'vaka' => 0, 'degisen_vaka' => 0, 'yazim' => 0, 'son_durum' => [], 'iz' => [], 'sure_ms' => 0];
        } else {
            try {
                $g = ($this->golge ?? new Golge($this->depo, $this->bugun))->dene($degs);
            } finally {
                if (!$tutulan) {
                    $kilit->birak();
                }
            }
        }
        $g['paket'] = $kodlar;
        $kosular[] = ['kodlar' => $kodlar, 'durum' => $g['durum'], 'neden' => $g['neden'], 'alarm' => $g['alarm'], 'sure_ms' => $g['sure_ms']];
        $this->sonKosular[] = end($kosular);
        return $g;
    }

    /** Geçmişe/nota yazılacak gölge özeti (iz ve uzun listeler kısaltılır). */
    private static function golgeOzeti(?array $g): ?array
    {
        if ($g === null) {
            return null;
        }
        return ['durum' => $g['durum'], 'neden' => mb_substr((string) $g['neden'], 0, 300), 'alarm' => (bool) $g['alarm'], 'paket' => $g['paket'] ?? [],
            'sayfa' => $g['sayfa'], 'vaka' => $g['vaka'], 'degisen_vaka' => $g['degisen_vaka'], 'yazim' => $g['yazim'], 'sure_ms' => $g['sure_ms'],
            'etkilenen' => array_slice($g['etkilenen'], 0, 60), 'sorunlar' => array_slice($g['sorunlar'], 0, 10), 'onceden' => array_slice($g['onceden'], 0, 5),
            'metin' => array_slice($g['metin'], 0, 10), 'son_durum' => $g['son_durum']];
    }

    /** A9 (kayıt): gölge kararına göre uygula / öneri / karantina; geçmiş satırı, kaynak durumu, denetim kaydı ve not. */
    private function sonuclandir(array $a, int $adminId): array
    {
        $kod = (string) $a['kod'];
        /** @var Kaynak $k */
        $k = $a['kaynak'];
        /** @var Sonuc $s */
        $s = $a['sonuc'];
        $tetik = (string) $a['tetik'];
        $degs = $a['degs'];
        $durum = (string) $a['durum'];
        $mesaj = (string) $a['mesaj'];
        $karantina = $a['karantina'];
        $g = $a['golge'];
        $uygulanacak = $a['adaylar'];
        $yazimlar = [];
        $notlar = [];
        if ($durum === Sonuc::GUNCELLEME_VAR && $uygulanacak !== []) {
            if ($g !== null && !empty($g['kilit'])) {
                // Uygulama kilidi alınamadı (başka güncelleme sürüyor / kilit yazılamıyor): geçici durum, öneri üretilmez; sonraki koşu dener
                $durum = Sonuc::HATA;
                $mesaj = 'Uygulama başarısız, hiçbir şey değiştirilmedi: ' . $g['neden'];
                $uygulanacak = [];
            } elseif ($g === null || $g['durum'] === Golge::YAPILAMADI) {
                // Koruma eksik / süre / kilit: değer kaybolmaz, onaya düşer (fail-closed)
                $neden = 'Gölge denetimi yapılamadı' . ($g !== null && $g['neden'] !== '' ? ' (' . $g['neden'] . ')' : '') . '; otomatik uygulanmadı, onay gerekir.';
                foreach ($uygulanacak as $i) {
                    $degs[$i]['guvenli'] = false;
                    $degs[$i]['neden'] = trim($degs[$i]['neden'] . ' ' . $neden);
                }
                $uygulanacak = [];
                $notlar[] = [Notlar::UYARI, 'golge_yapilamadi', $k->ad() . ': gölge denetimi yapılamadı; değişiklik onaya düştü.'];
            } elseif ($g['durum'] === Golge::BASARISIZ) {
                // Kategori F: gölgede bir araç/vaka bozuldu → kaynağın değişiklikleri karantinada (uygulanmaz, onaya sunulmaz)
                $durum = Sonuc::KARANTINA;
                $mesaj = 'Gölge denetimi başarısız (karantina), hiçbir şey değiştirilmedi: ' . $g['neden'];
                $karantina = ['kategori' => 'F', 'nedenler' => array_slice($g['sorunlar'], 0, 10), 'alarm' => (bool) $g['alarm']];
                foreach ($uygulanacak as $i) {
                    $degs[$i]['guvenli'] = false;
                    $degs[$i]['karantina'] = true;
                    $degs[$i]['kategori'] = 'F';
                    $degs[$i]['neden'] = trim($degs[$i]['neden'] . ' Gölge denetimi başarısız.');
                }
                $uygulanacak = [];
            }
        }
        if ($durum === Sonuc::GUNCELLEME_VAR) {
            if ($uygulanacak !== []) {
                $tutulan = $this->uygulamaKilidi !== null;
                $kilit = $tutulan ? $this->uygulamaKilidi : ($this->uygulamaKilidiHatasi !== null ? null : Kilit::al('guncelleme-uygula', 5.0));
                try {
                    if ($kilit === null) {
                        throw new GuncellemeHatasi($this->uygulamaKilidiHatasi ?? Kilit::hataMesaji('guncelleme-uygula'), 409);
                    }
                    $yazimlar = (new Uygulayici($this->depo, $this->bugun))->uygula(array_map(static fn ($i) => $degs[$i], $uygulanacak));
                    foreach ($uygulanacak as $i) {
                        $degs[$i]['uygulandi'] = true;
                    }
                } catch (\Throwable $e) {
                    if (!$e instanceof GuncellemeHatasi) {
                        Logger::error('Otomatik güncelleme uygulama ' . $kod . ': ' . $e->getMessage());
                    }
                    $durum = Sonuc::HATA;
                    $mesaj = 'Uygulama başarısız, hiçbir şey değiştirilmedi: ' . ($e instanceof GuncellemeHatasi ? $e->getMessage() : 'veritabanı hatası.');
                    $yazimlar = [];
                    foreach ($degs as &$d) {
                        $d['uygulandi'] = false;
                    }
                    unset($d);
                } finally {
                    if (!$tutulan) {
                        $kilit?->birak();
                    }
                }
            }
            if ($durum !== Sonuc::HATA) {
                $u = count(array_filter($degs, static fn ($d) => $d['uygulandi']));
                $b = count($degs) - $u;
                $mesaj = trim(($u > 0 ? $u . ' değişiklik uygulandı.' : '') . ($b > 0 ? ' ' . $b . ' değişiklik onay bekliyor.' : '')
                    . ($s->mesaj !== '' ? ' ' . $s->mesaj : ''));
            }
        }
        $uygulandi = $yazimlar !== [];
        $bekleyen = $durum === Sonuc::GUNCELLEME_VAR && count(array_filter($degs, static fn ($d) => !$d['uygulandi'])) > 0;
        $mesaj = mb_substr($mesaj, 0, 500);
        $gecmisId = null;
        $yeniOneri = false;
        $ozet = $degs === [] ? '' : hash('sha256', (string) json_encode(array_map(static fn ($d) => [$d['param'], $d['anahtar'], $d['valid_from'], $d['yeni']], $degs)));
        if ($bekleyen && !$uygulandi) {
            $onceki = $this->depo->db()->fetch("SELECT id, onay_durumu FROM guncelleme_gecmis WHERE kod = ? AND onay_durumu IN ('bekliyor', 'reddedildi') AND ozet = ? ORDER BY id DESC LIMIT 1", [$kod, $ozet]);
            if ($onceki && $onceki['onay_durumu'] === 'bekliyor') {
                $gecmisId = (int) $onceki['id'];
            } elseif ($onceki && $tetik === 'cron' && !$k->otomatikUygunMu()) {
                $bekleyen = false;
                $mesaj = mb_substr('Daha önce reddedilen öneriyle aynı (#' . (int) $onceki['id'] . '); yeniden onaya sunulmadı. ' . $mesaj, 0, 500);
            }
        }
        if ($gecmisId === null) {
            $kayit = ['degisiklikler' => $degs, 'yazimlar' => $yazimlar];
            if ($karantina !== null) {
                $kayit['karantina'] = $karantina;
            }
            if ($g !== null) {
                $kayit['golge'] = self::golgeOzeti($g);
            }
            if (isset($a['on_deneme'])) {
                $kayit['on_deneme'] = $a['on_deneme']; // A8 kapsama kararı (yalnız özetler/durum sözcükleri)
            }
            $gecmisId = $this->depo->db()->insert('guncelleme_gecmis', [
                'kod' => $kod, 'zaman' => Database::now(), 'tetik' => $tetik, 'durum' => $durum, 'mesaj' => $mesaj,
                'degisiklikler' => self::jsonKodla($kayit), 'ozet' => $ozet,
                'uygulandi' => $uygulandi ? 1 : 0, 'onay_durumu' => $bekleyen ? 'bekliyor' : 'yok',
                'admin_id' => $adminId > 0 ? $adminId : null, 'islem_zamani' => $uygulandi ? Database::now() : null,
            ]);
            $yeniOneri = $bekleyen;
        }
        $this->kaynakSatiri($kod, ['son_sorgu' => Database::now(), 'son_durum' => $durum, 'son_mesaj' => $mesaj]);
        if ($uygulandi) {
            Audit::log('otomatik_guncelleme', mb_substr($k->ad() . ' (' . $tetik . '): ' . $mesaj, 0, 500), $adminId, 'kaynak: ' . $kod,
                self::auditDegisiklik(array_filter($degs, static fn ($d) => $d['uygulandi'])));
            $this->eskiyenOnerileriKapat(array_values(array_filter($degs, static fn ($d) => $d['uygulandi'])), $gecmisId);
        }
        if (in_array($durum, Sonuc::BASARISIZ, true)) {
            Logger::info('Otomatik güncelleme ' . $kod . ' (' . $tetik . '): ' . $mesaj);
        }
        // Notlar (tek giriş noktası; dalga 2'de guncelleme_not tablosuna da yazılır)
        $ayrinti = ['durum' => $durum, 'mesaj' => $mesaj, 'tetik' => $tetik];
        if ($durum === Sonuc::KARANTINA) {
            $alarm = !empty($karantina['alarm']);
            // M5: örtük commit / geri okuma farkı ayrı ALARM türüyle (panelde kırmızı "elle denetleyin")
            Notlar::ekle($alarm ? Notlar::ALARM : Notlar::UYARI, $alarm ? 'golge_alarm' : 'karantina', ($alarm ? 'ALARM: ' : '') . $k->ad()
                . ': değer karantinaya alındı (kategori ' . ($karantina['kategori'] ?? '?') . '), uygulanmadı.' . ($alarm ? ' Gölge işlemi dışarıdan kapandı ya da geri okuma farkı var; parametre dönemlerini elle denetleyin.' : ''),
                $ayrinti + ['karantina' => $karantina, 'golge' => self::golgeOzeti($g)], $kod, $gecmisId);
        } elseif (in_array($durum, [Sonuc::HATA, Sonuc::EKSIK, Sonuc::OKUNAMADI], true)) {
            // Panel elle sorgusunda yönetici sonucu zaten gördü: rozet şişmesin diye bilgi; cron'da uyarı (3 koşuda ALARM: GeceNotlari)
            Notlar::ekle($tetik === 'cron' ? Notlar::UYARI : Notlar::BILGI, $durum, $k->ad() . ': ' . ['hata' => 'kaynak sorgusu başarısız.', 'eksik' => 'yeni dönem yayımlanmış ama değer alınamadı.',
                'okunamadi' => 'kaynak okunamadı.'][$durum], $ayrinti, $kod, $gecmisId);
        }
        foreach ($notlar as [$onem, $tur, $baslik]) {
            Notlar::ekle($onem, $tur, $baslik, $ayrinti + ['golge' => self::golgeOzeti($g)], $kod, $gecmisId);
        }
        if ($uygulandi) {
            Notlar::ekle(Notlar::BILGI, 'uygulandi', $k->ad() . ': ' . count($yazimlar) . ' yazım uygulandı (' . $tetik . ').',
                $ayrinti + ['golge' => self::golgeOzeti($g)], $kod, $gecmisId);
            if ($g !== null && $g['metin'] !== []) {
                Notlar::ekle(Notlar::BILGI, 'metin_tutarsiz', $k->ad() . ': araç metinlerinde eski değer geçiyor; içeriği elle gözden geçirin.',
                    ['satirlar' => array_slice($g['metin'], 0, 20)], $kod, $gecmisId);
            }
        } elseif ($yeniOneri) {
            Notlar::ekle(Notlar::UYARI, 'onay_bekliyor', $k->ad() . ': değişiklik onay bekliyor.', $ayrinti, $kod, $gecmisId);
        }
        $yeniBildirim = in_array($durum, Sonuc::BASARISIZ, true) ? 0 : $this->bildirimleriYaz($kod, $tetik, $s->bildirimler);
        if ($yeniBildirim > 0) {
            $mesaj = mb_substr($yeniBildirim . ' yeni düzenleme incelenmeli. ' . $mesaj, 0, 500);
            $this->depo->db()->update('guncelleme_gecmis', ['mesaj' => $mesaj], 'id = :id', ['id' => $gecmisId]);
            $this->kaynakSatiri($kod, ['son_mesaj' => $mesaj]);
        }
        return [
            'kod' => $kod, 'durum' => $durum, 'mesaj' => $mesaj, 'degisiklikler' => array_map([self::class, 'disDegisiklik'], $degs),
            'uygulandi' => $uygulandi, 'onay_bekliyor' => $bekleyen, 'gecmis_id' => $gecmisId,
            'sure_ms' => (int) round((hrtime(true) - $a['t0']) / 1e6),
        ] + ($s->bildirimler !== [] ? ['bildirim' => $yeniBildirim] : []) + ($g !== null ? ['golge' => self::golgeOzeti($g)] : [])
          + ($karantina !== null ? ['karantina' => $karantina] : []);
    }

    /**
     * İzleme bildirimlerini geçmişe yazar (yalnız yeni olanlar; parametreye dokunmaz). @return int yeni bildirim sayısı
     * @param array<int, array<string, mixed>> $bildirimler
     */
    private function bildirimleriYaz(string $kod, string $tetik, array $bildirimler): int
    {
        $db = $this->depo->db();
        $n = 0;
        foreach ($bildirimler as $b) {
            if (!is_array($b) || !is_string($b['url'] ?? null) || trim((string) ($b['baslik'] ?? '')) === ''
                || !preg_match('#^https://[a-z0-9.-]+/#i', $b['url'])) {
                continue;
            }
            $b = Sonuc::bildirim((string) $b['baslik'], $b['url'], (string) ($b['tarih'] ?? ''), (string) ($b['konu'] ?? ''),
                array_map('strval', (array) ($b['parametreler'] ?? [])), array_map('strval', (array) ($b['araclar'] ?? [])), (string) ($b['yayin'] ?? 'Resmî Gazete'));
            $ozet = hash('sha256', 'izleme|' . $b['url'] . '|' . $b['konu']);
            if ($db->value('SELECT 1 FROM guncelleme_gecmis WHERE kod = ? AND ozet = ?', [$kod, $ozet])) {
                continue;
            }
            $db->insert('guncelleme_gecmis', [
                'kod' => $kod, 'zaman' => Database::now(), 'tetik' => $tetik, 'durum' => self::IZLEME, 'mesaj' => mb_substr($b['baslik'], 0, 500),
                'degisiklikler' => self::jsonKodla(['degisiklikler' => [], 'yazimlar' => [], 'bildirim' => $b]), 'ozet' => $ozet,
                'uygulandi' => 0, 'onay_durumu' => 'incelenecek', 'admin_id' => null, 'islem_zamani' => null,
            ]);
            $n++;
        }
        return $n;
    }

    /** İzleme bildirimini "incelendi" işaretler (parametre değişmez). */
    public function bildirimIncelendi(int $id, int $adminId): array
    {
        $r = $this->kayit($id);
        if ($r['durum'] !== self::IZLEME || $r['onay_durumu'] !== 'incelenecek') {
            throw new GuncellemeHatasi('Bu kayıt incelenecek bir düzenleme bildirimi değil.', 409);
        }
        $this->depo->db()->update('guncelleme_gecmis', ['onay_durumu' => 'incelendi', 'admin_id' => $adminId > 0 ? $adminId : null,
            'islem_zamani' => Database::now()], 'id = :id', ['id' => $id]);
        Audit::log('otomatik_guncelleme_incelendi', mb_substr('Düzenleme bildirimi incelendi (#' . $id . '): ' . $r['mesaj'], 0, 500), $adminId, 'kaynak: ' . $r['kod']);
        return ['ok' => true, 'message' => 'Bildirim incelendi olarak işaretlendi.', 'gecmis_id' => $id, 'onay_durumu' => 'incelendi'];
    }

    /** @return array<int, array<string, mixed>> incelenmeyi bekleyen bildirimler (geçmiş satırı biçiminde, yeniden eskiye) */
    public function bildirimler(int $limit = 50): array
    {
        $rows = $this->depo->db()->fetchAll("SELECT g.*, '' AS admin_adi FROM guncelleme_gecmis g WHERE g.durum = ? AND g.onay_durumu = 'incelenecek' ORDER BY g.id DESC LIMIT " . max(1, min(200, $limit)), [self::IZLEME]);
        return array_map([$this, 'gecmisSatiri'], $rows);
    }

    /** Bekleyen öneriyi uygular (yönetici onayı: güvenli olmayan değişiklikler de uygulanır; durum yeniden doğrulanır). */
    public function oneriOnayla(int $id, int $adminId): array
    {
        $r = $this->kayit($id);
        if ($r['onay_durumu'] !== 'bekliyor') {
            throw new GuncellemeHatasi('Bu kayıt onay beklemiyor.', 409);
        }
        $k = $this->kaynak((string) $r['kod']) ?? throw new GuncellemeHatasi('Kaynak artık tanımlı değil: ' . $r['kod'], 404);
        $veri = self::jsonCoz($r['degisiklikler']);
        $bekleyen = array_values(array_filter($veri['degisiklikler'], static fn ($d) => empty($d['uygulandi'])));
        // Yeniden doğrulama: güncel eski değerler okunur, artık değişmeyenler atılır (yönetici onayı 'guvenli'yi geçersiz kılar).
        $tazele = array_map(static fn ($d) => array_intersect_key($d, array_flip(['param', 'tur', 'anahtar', 'yeni', 'deger', 'valid_from', 'aciklama'])) + ['guvenli' => true], $bekleyen);
        [$kalan, $hatalar] = (new Dogrulayici($this->depo, $this->bugun))->dogrula($k, $tazele);
        if ($hatalar !== []) {
            throw new GuncellemeHatasi('Öneri artık geçerli değil: ' . implode(' ', array_slice($hatalar, 0, 3)), 422);
        }
        // Eskimiş öneri: öneri oluşturulduktan sonra hedef değer değişmişse (ör. türetilmiş değer önerisi beklerken kesin değer otomatik
        // uygulandı) onay o değeri EZMEZ; öneri kapatılır.
        $saklananEski = [];
        foreach ($bekleyen as $d) {
            $saklananEski[self::dk($d)] = $d['eski'] ?? null;
        }
        foreach ($kalan as $d) {
            if (!self::ayniDeger($saklananEski[self::dk($d)] ?? null, $d['eski'] ?? null)) {
                $this->eskimisKapat($id, 'Eskimiş öneri: ' . ($d['param_adi'] ?? $d['param']) . ($d['anahtar'] !== null ? ' [' . $d['anahtar'] . ']' : '')
                    . ' bu öneriden sonra değişti (şimdi ' . mb_substr((string) ($d['eski'] ?? '(yok)'), 0, 60) . '); öneri uygulanmadan kapatıldı.', $adminId, (string) $r['kod']);
                throw new GuncellemeHatasi('Öneri eskimiş: değer bu öneriden sonra değişti; öneri kapatıldı, hiçbir şey yazılmadı.', 409);
            }
        }
        $kd = array_values(array_filter($kalan, static fn (array $d): bool => !empty($d['karantina'])));
        if ($kd !== []) {
            throw new GuncellemeHatasi('Öneri artık güvenlik denetimini geçmiyor (karantina): ' . $kd[0]['neden'], 422);
        }
        // Yönetici onayı da gölgeden geçer: yapıyı bozan değer onayla bile canlıya gitmez (gölge yapılamazsa onay geçerli kalır)
        // M4: gölge ve uygulama TEK kilit penceresinde (arada başka uygulama denenmemiş bir taban oluşturamaz)
        $kendi = $this->uygulamaKilidiAl();
        if ($this->uygulamaKilidi === null) {
            $hata = $this->uygulamaKilidiHatasi ?? Kilit::hataMesaji('guncelleme-uygula');
            if ($kendi) {
                $this->uygulamaKilidiBirak();
            }
            throw new GuncellemeHatasi($hata, 409);
        }
        try {
            $kosular = [];
            $g = $kalan === [] ? null : $this->golgeKos([['kod' => (string) $r['kod'], 'adaylar' => array_keys($kalan), 'degs' => $kalan]], [0], $kosular);
            if ($g !== null && $g['durum'] === Golge::BASARISIZ) {
                if (!empty($g['alarm'])) {
                    Notlar::ekle(Notlar::ALARM, 'golge_alarm', 'ALARM: ' . $k->ad() . ': öneri onayının gölge denetiminde işlem dışarıdan kapandı ya da geri okuma farkı var; parametre dönemlerini elle denetleyin.',
                        ['mesaj' => mb_substr((string) $g['neden'], 0, 300), 'golge' => self::golgeOzeti($g)], (string) $r['kod'], $id);
                }
                throw new GuncellemeHatasi('Gölge denetimi başarısız, değer uygulanmadı: ' . $g['neden'], 422);
            }
            $yazimlar = (new Uygulayici($this->depo, $this->bugun))->uygula($kalan);
        } finally {
            if ($kendi) {
                $this->uygulamaKilidiBirak();
            }
        }
        $uygulananlar = [];
        foreach ($kalan as $d) {
            $uygulananlar[self::dk($d)] = true;
        }
        foreach ($veri['degisiklikler'] as &$d) {
            if (empty($d['uygulandi']) && isset($uygulananlar[self::dk($d)])) {
                $d['uygulandi'] = true;
            }
        }
        unset($d);
        $veri['yazimlar'] = array_merge($veri['yazimlar'], $yazimlar);
        if ($g !== null) {
            $veri['golge_onay'] = self::golgeOzeti($g);
        }
        $veri = array_filter($veri, static fn ($v) => $v !== null);
        $this->depo->db()->update('guncelleme_gecmis', [
            'degisiklikler' => self::jsonKodla($veri), 'uygulandi' => ($veri['yazimlar'] !== []) ? 1 : 0, 'onay_durumu' => 'onaylandi',
            'admin_id' => $adminId > 0 ? $adminId : null, 'islem_zamani' => Database::now(),
        ], 'id = :id', ['id' => $id]);
        if ($yazimlar !== []) {
            $this->eskiyenOnerileriKapat($kalan, $id);
        }
        $mesaj = $yazimlar === [] ? 'Öneri onaylandı; değerler zaten güncel olduğu için değişiklik yapılmadı.' : count($kalan) . ' değişiklik uygulandı.';
        Audit::log('otomatik_guncelleme_onay', mb_substr($k->ad() . ': ' . $mesaj, 0, 500), $adminId, 'kaynak: ' . $r['kod'], self::auditDegisiklik($kalan));
        NotDeposu::kapat($id, ['onay_bekliyor']); // öneri sonuçlandı: "onay bekliyor" notu rozetten düşer
        return ['ok' => true, 'message' => $mesaj, 'gecmis_id' => $id, 'onay_durumu' => 'onaylandi'];
    }

    /**
     * Yeni değer uygulandığında aynı hedefe (param + satır anahtarı / yürürlük) değer öneren BEKLEYEN öneriler eskir: bekleyen
     * değişikliklerinin tamamı uygulananlarca kapsanıyorsa öneri kendiliğinden kapatılır (reddedildi + "eskimiş" mesajı). Kısmen kapsanan
     * öneri açık kalır; onay anında eskimiş denetimi (oneriOnayla) yine ezmeyi engeller.
     * @param array<int, array<string, mixed>> $uygulanan
     */
    private function eskiyenOnerileriKapat(array $uygulanan, int $haricId): void
    {
        $anahtar = [];
        foreach ($uygulanan as $d) {
            $anahtar[self::dk($d)] = true;
        }
        if ($anahtar === []) {
            return;
        }
        foreach ($this->depo->db()->fetchAll("SELECT id, kod, degisiklikler FROM guncelleme_gecmis WHERE onay_durumu = 'bekliyor' AND id <> ?", [$haricId]) as $o) {
            $bek = array_filter(self::jsonCoz((string) $o['degisiklikler'])['degisiklikler'], static fn ($d) => empty($d['uygulandi']));
            if ($bek === []) {
                continue;
            }
            foreach ($bek as $d) {
                if (!isset($anahtar[self::dk($d)])) {
                    continue 2;
                }
            }
            $this->eskimisKapat((int) $o['id'], 'Eskimiş öneri: aynı değer(ler) #' . $haricId . ' ile uygulandı; öneri kendiliğinden kapatıldı.', 0, (string) $o['kod']);
        }
    }

    private function eskimisKapat(int $id, string $mesaj, int $adminId, string $kod): void
    {
        $this->depo->db()->update('guncelleme_gecmis', ['onay_durumu' => 'reddedildi', 'mesaj' => mb_substr($mesaj, 0, 500),
            'admin_id' => $adminId > 0 ? $adminId : null, 'islem_zamani' => Database::now()], 'id = :id', ['id' => $id]);
        Audit::log('otomatik_guncelleme_ret', mb_substr('Eskimiş öneri kapatıldı (#' . $id . ')', 0, 500), $adminId, 'kaynak: ' . $kod);
        Notlar::ekle(Notlar::BILGI, 'oneri_eskidi', 'Eskimiş öneri kapatıldı (#' . $id . ').', ['mesaj' => $mesaj], $kod, $id);
        NotDeposu::kapat($id, ['onay_bekliyor']);
    }

    /** Ham değer eşitliği (sayılar sayısal, diziler JSON çözülerek; null yalnız null'a eşit). */
    private static function ayniDeger(?string $a, ?string $b): bool
    {
        if ($a === null || $b === null) {
            return $a === $b;
        }
        $c = static function (string $s): mixed {
            $s = trim($s);
            if (is_numeric($s)) {
                return (float) $s;
            }
            $j = json_decode($s, true);
            return $j === null && $s !== 'null' ? $s : $j;
        };
        return Tablo::esit($c($a), $c($b));
    }

    public function oneriReddet(int $id, int $adminId): array
    {
        $r = $this->kayit($id);
        if ($r['onay_durumu'] !== 'bekliyor') {
            throw new GuncellemeHatasi('Bu kayıt onay beklemiyor.', 409);
        }
        $this->depo->db()->update('guncelleme_gecmis', ['onay_durumu' => 'reddedildi', 'admin_id' => $adminId > 0 ? $adminId : null,
            'islem_zamani' => Database::now()], 'id = :id', ['id' => $id]);
        Audit::log('otomatik_guncelleme_ret', 'Öneri reddedildi (#' . $id . ')', $adminId, 'kaynak: ' . $r['kod']);
        NotDeposu::kapat($id, ['onay_bekliyor']);
        return ['ok' => true, 'message' => 'Öneri reddedildi; hiçbir değer değiştirilmedi.', 'gecmis_id' => $id, 'onay_durumu' => 'reddedildi'];
    }

    /** Kayıttaki uygulanmış yazımları geri alır (değer arada elle değiştiyse 409). */
    public function geriAl(int $gecmisId, int $adminId): array
    {
        $r = $this->kayit($gecmisId);
        $veri = self::jsonCoz($r['degisiklikler']);
        if ((int) $r['uygulandi'] !== 1 || $r['onay_durumu'] === 'geri_alindi' || $veri['yazimlar'] === []) {
            throw new GuncellemeHatasi('Bu kayıtta geri alınacak uygulanmış değişiklik yok.', 409);
        }
        $kilit = Kilit::al('guncelleme-uygula', 5.0) ?? throw new GuncellemeHatasi(Kilit::hataMesaji('guncelleme-uygula'), 409);
        try {
            (new Uygulayici($this->depo, $this->bugun))->geriAl($veri['yazimlar']);
        } finally {
            $kilit->birak();
        }
        $this->depo->db()->update('guncelleme_gecmis', ['onay_durumu' => 'geri_alindi', 'admin_id' => $adminId > 0 ? $adminId : null,
            'islem_zamani' => Database::now()], 'id = :id', ['id' => $gecmisId]);
        $ad = ($k = $this->kaynak((string) $r['kod'])) ? $k->ad() : (string) $r['kod'];
        Audit::log('otomatik_guncelleme_geri_al', mb_substr($ad . ': güncelleme geri alındı (#' . $gecmisId . ')', 0, 500), $adminId, 'kaynak: ' . $r['kod'],
            array_map(static fn ($c) => [$c[0], $c[2], $c[1]], self::auditDegisiklik(array_filter($veri['degisiklikler'], static fn ($d) => !empty($d['uygulandi'])))));
        return ['ok' => true, 'message' => 'Güncelleme geri alındı; önceki değerler yazıldı.', 'gecmis_id' => $gecmisId, 'onay_durumu' => 'geri_alindi'];
    }

    /** Cron çalışmalı mı: İstanbul saatiyle 03:00 veya sonrası ve bugün henüz çalışmadı ($sonCalisma: 'Y-m-d[ H:i:s]', İstanbul). */
    public static function cronZamaniMi(\DateTimeImmutable $simdi, string $sonCalisma): bool
    {
        $ist = $simdi->setTimezone(new \DateTimeZone(self::SAAT_DILIMI));
        return (int) $ist->format('G') >= self::SAAT && substr(trim($sonCalisma), 0, 10) !== $ist->format('Y-m-d');
    }

    /**
     * Cron koşusu (app/cli/guncelle.php). Ayar kapalıysa HİÇBİR ŞEY yapmaz (günlük de yazmaz).
     * @return array{calisti: bool, neden: string, sonuclar: array<int, array>}
     */
    public function cron(bool $zorla = false, ?string $kod = null, ?\DateTimeImmutable $simdi = null): array
    {
        if (!self::aktifMi()) {
            return ['calisti' => false, 'neden' => 'kapali', 'sonuclar' => []];
        }
        if (!self::tablolarHazir()) {
            return ['calisti' => false, 'neden' => 'tablo_yok', 'sonuclar' => []];
        }
        $simdi ??= new \DateTimeImmutable('now', new \DateTimeZone(self::SAAT_DILIMI));
        $gunIci = null;
        if (!$zorla && !self::cronZamaniMi($simdi, Settings::get('otomatik_guncelleme_son_calisma'))) {
            // Gün içi ek kontrol (OG v2 karar 6): yalnız GİB takvim kaynağı, son güne yakın kayıt varken 12:00/15:00/17:30
            $gunIci = $kod === null ? $this->gunIciDilim($simdi) : null;
            if ($gunIci === null) {
                return ['calisti' => false, 'neden' => 'zamani_degil', 'sonuclar' => []];
            }
            $kod = Kaynaklar\GibVergiTakvimi::KOD;
        }
        if ($kod !== null && $this->kaynak($kod) === null) {
            return ['calisti' => false, 'neden' => 'kaynak_yok', 'sonuclar' => []];
        }
        $kilit = Kilit::al('guncelleme-cron');
        if ($kilit === null) {
            return ['calisti' => false, 'neden' => Kilit::sonNeden() === 'yazilamiyor' ? 'kilit_yazilamiyor' : 'kilitli', 'sonuclar' => []];
        }
        try {
            if ($gunIci !== null) {
                // Gün içi dilim KİLİT ALINDIKTAN SONRA işaretlenir (denetim m2): kilit meşgulse dilim tüketilmez, sonraki cron dener.
                Settings::set(Kaynaklar\GibVergiTakvimi::GUN_ICI_AYARI, $gunIci);
            }
            if (!$zorla && $kod === null) {
                // Başta işaretlenir: bir kaynak süreci düşürse bile aynı gün saatte bir yeniden denenip kaynak yorulmaz.
                Settings::set('otomatik_guncelleme_son_calisma', $simdi->setTimezone(new \DateTimeZone(self::SAAT_DILIMI))->format('Y-m-d H:i:s'));
            }
            // 1) Tüm aktif kaynaklar değerlendirilir (A1–A6; hiçbir şey yazılmaz)
            $hataSonucu = static fn (string $k): array => ['kod' => $k, 'durum' => Sonuc::HATA, 'mesaj' => 'Beklenmeyen hata.', 'degisiklikler' => [],
                'uygulandi' => false, 'onay_bekliyor' => false, 'gecmis_id' => null, 'sure_ms' => 0];
            $liste = [];
            $sira = []; // kaynak sırası: ['a', indeks] (değerlendirildi) ya da ['h', sonuç] (beklenmeyen hata)
            foreach ($this->kaynaklar() as $k) {
                if ($kod !== null ? $k->kod() !== $kod : !$this->kaynakAyar($k->kod())['aktif']) {
                    continue;
                }
                try {
                    $liste[] = $this->degerlendir($k->kod(), true, 'cron');
                    $sira[] = ['a', count($liste) - 1];
                } catch (\Throwable $e) {
                    Logger::error('Otomatik güncelleme cron ' . $k->kod() . ': ' . $e->getMessage());
                    $sira[] = ['h', $hataSonucu($k->kod())];
                }
            }
            // M4: gölge → (A8) → uygulama TEK 'guncelleme-uygula' kilit penceresinde (ağ sorguları yukarıda, kilit dışında)
            $kendi = $this->uygulamaKilidiAl();
            $onDeneme = null;
            try {
                // 2) Gecenin bütün otomatik adayları TEK gölge paketinde (bozulursa kaynak kaynak ayrıştırılır)
                $kosular = $this->paketGolge($liste);
                // 2b) A8 ön deneme kapsaması (kip kapali → hiçbir şey; izle → yalnız not; zorunlu → kapsanmayan onaya)
                $onDeneme = OnDeneme::denetle($liste, $simdi, $this->onDenemeDosyasi, null, $gunIci !== null);
                if ($onDeneme['cikarilan'] > 0) {
                    // Uygulanacak küme küçüldü: canlıya giden küme yine BÜTÜN olarak gölgede denenmiş olsun
                    foreach ($liste as $i => $a) {
                        if ($a['adaylar'] !== []) {
                            $liste[$i]['golge'] = null;
                        }
                    }
                    $kosular = array_merge($kosular, $this->paketGolge($liste));
                }
                // 3) Sonuçlandır: uygula / öneri / karantina + geçmiş + not
                $sonuclar = [];
                foreach ($sira as [$tur, $x]) {
                    if ($tur === 'h') {
                        $sonuclar[] = $x;
                        continue;
                    }
                    try {
                        $sonuclar[] = $this->sonuclandir($liste[$x], 0);
                    } catch (\Throwable $e) {
                        Logger::error('Otomatik güncelleme cron ' . $liste[$x]['kod'] . ': ' . $e->getMessage());
                        $sonuclar[] = $hataSonucu((string) $liste[$x]['kod']);
                    }
                }
            } finally {
                if ($kendi) {
                    $this->uygulamaKilidiBirak();
                }
            }
            if ($kod === null) {
                // Notlar (İP-3): ardışık hata sayacı (3 koşuda ALARM) + gecenin tek özet notu
                GeceNotlari::isle($sonuclar, $kosular, $simdi, array_map(static fn (Kaynak $x): string => $x->ad(), $this->kaynaklar()), $this->depo->db());
            }
            return ['calisti' => true, 'neden' => '', 'sonuclar' => $sonuclar, 'golge' => $kosular, 'on_deneme' => $onDeneme]
                + ($gunIci !== null ? ['gun_ici' => $gunIci] : []);
        } finally {
            $kilit->birak();
        }
    }

    /** Karar dosyası yolu (yalnız testler; null → config.php og_on_deneme_dosyasi). */
    public function onDenemeDosyasi(?string $yol): self
    {
        $this->onDenemeDosyasi = $yol;
        return $this;
    }

    /**
     * Ön deneme (GELİŞTİRME kopyası, 02:30; OnDeneme::calistir çağırır): cron kuralıyla (tetik 'cron', kaynak otomatik_uygula ayarı,
     * profil) tüm aktif kaynakları değerlendirir, gölgede dener ve geçenleri geliştirme DB'sine GERÇEKTEN uygular. Ayar
     * otomatik_guncelleme_aktif ve "bugün çalıştı" işaretine bakmaz, işaretlemez (açık CLI isteği). A8 yoktur.
     * $uygulamadanOnce: gölgeden sonra, uygulamadan hemen önce çağrılır (HTTP duman tabanı); yalnız uygulanacak bir şey varsa.
     * @return array{calisti: bool, neden: string, kaynaklar: array<int, array{kod: string, durum: string, golge_durum: ?string,
     *         son_durum: array<string, string>, adaylar: array<int, array>, uygulandi: bool, gecmis_id: ?int}>}
     */
    public function onDenemeKos(?callable $uygulamadanOnce = null): array
    {
        if (!self::tablolarHazir()) {
            return ['calisti' => false, 'neden' => 'tablo_yok', 'kaynaklar' => []];
        }
        $kilit = Kilit::al('guncelleme-cron');
        if ($kilit === null) {
            return ['calisti' => false, 'neden' => Kilit::sonNeden() === 'yazilamiyor' ? 'kilit_yazilamiyor' : 'kilitli', 'kaynaklar' => []];
        }
        try {
            Depo::onbellekTemizle(); // gece eşitlemesi DB'yi dışarıdan değiştirdi: dosya önbelleği bayat olabilir
            $liste = [];
            foreach ($this->kaynaklar() as $k) {
                if (!$this->kaynakAyar($k->kod())['aktif']) {
                    continue;
                }
                try {
                    $liste[] = $this->degerlendir($k->kod(), true, 'cron');
                } catch (\Throwable $e) {
                    Logger::error('Ön deneme ' . $k->kod() . ': ' . $e->getMessage());
                }
            }
            $kendi = $this->uygulamaKilidiAl();
            $out = [];
            try {
                $this->paketGolge($liste);
                if ($uygulamadanOnce !== null && array_filter($liste, static fn (array $a): bool => $a['adaylar'] !== [] && ($a['golge']['durum'] ?? null) === Golge::GECTI) !== []) {
                    $uygulamadanOnce();
                }
                foreach ($liste as $a) {
                    try {
                        $r = $this->sonuclandir($a, 0);
                    } catch (\Throwable $e) {
                        Logger::error('Ön deneme ' . $a['kod'] . ': ' . $e->getMessage());
                        $r = ['durum' => Sonuc::HATA, 'degisiklikler' => [], 'uygulandi' => false, 'gecmis_id' => null];
                    }
                    // Aday değişikliklerin son hâli (uygulandı / karantina / onaya düştü); sonuclandir indeks sırasını korur
                    $adaylar = [];
                    foreach ($a['adaylar'] as $j) {
                        $d = $a['degs'][$j];
                        $dis = $r['degisiklikler'][$j] ?? [];
                        $d['uygulandi'] = (bool) ($dis['uygulandi'] ?? false);
                        $d['karantina'] = $r['durum'] === Sonuc::KARANTINA;
                        $adaylar[] = $d;
                    }
                    $out[] = ['kod' => (string) $a['kod'], 'durum' => (string) $r['durum'], 'golge_durum' => $a['golge']['durum'] ?? null,
                        'son_durum' => (array) ($a['golge']['son_durum'] ?? []), 'adaylar' => $adaylar, 'uygulandi' => (bool) $r['uygulandi'],
                        'gecmis_id' => isset($r['gecmis_id']) ? (int) $r['gecmis_id'] : null];
                }
            } finally {
                if ($kendi) {
                    $this->uygulamaKilidiBirak();
                }
            }
            return ['calisti' => true, 'neden' => '', 'kaynaklar' => $out];
        } finally {
            $kilit->birak();
        }
    }

    /**
     * Gün içi ek kontrol dilimi (GibVergiTakvimi::GUN_ICI_SAATLER): kaynak tanımlı ve aktif, dilim geçilmiş ve bugün yapılmamış, son güne
     * ≤ GUN_ICI_YAKIN gün kalan kayıt var → dilimi döner; aksi null. İşaretlemeyi cron() kilidi aldıktan sonra yapar (bir kez). Günde en
     * çok 3 ek koşu. 17:30 dilimi için cron en az yarım saatte bir koşmalı (saat başı cron'da dilim 18:00'de koşar).
     */
    private function gunIciDilim(\DateTimeImmutable $simdi): ?string
    {
        $kod = Kaynaklar\GibVergiTakvimi::KOD;
        if ($this->kaynak($kod) === null || !$this->kaynakAyar($kod)['aktif']) {
            return null;
        }
        $dilim = Kaynaklar\GibVergiTakvimi::gunIciDilim($simdi, Settings::get(Kaynaklar\GibVergiTakvimi::GUN_ICI_AYARI));
        if ($dilim === null || !Kaynaklar\GibVergiTakvimi::sonGunYakin($this->depo->db(), substr($dilim, 0, 10))) {
            return null;
        }
        return $dilim;
    }

    /** Geçmiş kaydını görünüm/JSON biçimine çevirir (GORUNUM-VERILERI.md "Geçmiş satırı"). */
    public function gecmisSatiri(array $r): array
    {
        $veri = self::jsonCoz($r['degisiklikler'] ?? null);
        $k = $this->kaynak((string) $r['kod']);
        return [
            'id' => (int) $r['id'], 'kod' => (string) $r['kod'], 'kaynak_ad' => $k ? $k->ad() : (string) $r['kod'],
            'zaman' => (string) $r['zaman'], 'tetik' => (string) $r['tetik'], 'durum' => (string) $r['durum'], 'mesaj' => (string) $r['mesaj'],
            'uygulandi' => (int) $r['uygulandi'] === 1, 'onay_durumu' => (string) $r['onay_durumu'],
            'admin_adi' => isset($r['admin_adi']) && $r['admin_adi'] !== '' ? (string) $r['admin_adi'] : null,
            'geri_alinabilir' => (int) $r['uygulandi'] === 1 && $r['onay_durumu'] !== 'geri_alindi' && $veri['yazimlar'] !== [],
            'degisiklikler' => array_map([self::class, 'disDegisiklik'], $veri['degisiklikler']),
            'bildirim' => $veri['bildirim'],
            'karantina' => $veri['karantina'], 'golge' => $veri['golge'],
        ];
    }

    /**
     * Sayfalı geçmiş. Süzgeç: kod, durum, onay.
     * @return array{kayitlar: array, sayfa: int, sayfa_sayisi: int, toplam: int}
     */
    public function gecmis(int $sayfa, array $f = [], int $boy = self::SAYFA_BOYU): array
    {
        $where = [];
        $p = [];
        if (($f['kod'] ?? '') !== '') {
            $where[] = 'g.kod = ?';
            $p[] = (string) $f['kod'];
        }
        if (in_array($f['durum'] ?? '', self::DURUMLAR, true)) {
            $where[] = 'g.durum = ?';
            $p[] = $f['durum'];
        }
        if (in_array($f['onay'] ?? '', self::ONAY, true)) {
            $where[] = 'g.onay_durumu = ?';
            $p[] = $f['onay'];
        }
        $w = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $db = $this->depo->db();
        $toplam = (int) $db->value('SELECT COUNT(*) FROM guncelleme_gecmis g' . $w, $p);
        $sayfaSayisi = max(1, (int) ceil($toplam / $boy));
        $sayfa = min(max(1, $sayfa), $sayfaSayisi);
        $rows = $db->fetchAll('SELECT g.*, COALESCE(NULLIF(a.name, \'\'), a.username) AS admin_adi FROM guncelleme_gecmis g LEFT JOIN admins a ON a.id = g.admin_id'
            . $w . ' ORDER BY g.id DESC LIMIT ' . (int) $boy . ' OFFSET ' . (int) (($sayfa - 1) * $boy), $p);
        return ['kayitlar' => array_map([$this, 'gecmisSatiri'], $rows), 'sayfa' => $sayfa, 'sayfa_sayisi' => $sayfaSayisi, 'toplam' => $toplam];
    }

    /** Değişikliğin dışa verilen biçimi (iç alanlar deger/aralik çıkarılır). */
    public static function disDegisiklik(array $d): array
    {
        return [
            'param' => (string) ($d['param'] ?? ''), 'param_adi' => (string) ($d['param_adi'] ?? $d['param'] ?? ''),
            'tur' => (string) ($d['tur'] ?? 'deger'), 'anahtar' => isset($d['anahtar']) ? (string) $d['anahtar'] : null,
            'eski' => isset($d['eski']) ? (string) $d['eski'] : null, 'yeni' => (string) ($d['yeni'] ?? ''),
            'valid_from' => isset($d['valid_from']) ? (string) $d['valid_from'] : null, 'aciklama' => (string) ($d['aciklama'] ?? ''),
            'guvenli' => (bool) ($d['guvenli'] ?? false), 'neden' => (string) ($d['neden'] ?? ''), 'uygulandi' => (bool) ($d['uygulandi'] ?? false),
            'not' => Depo::hedefNotu($d),
        ] + (($d['tur'] ?? '') === 'takvim' && is_array($d['takvim_metin'] ?? null)
            ? ['takvim_metin' => array_map('strval', array_intersect_key($d['takvim_metin'], array_flip(['eski_aciklama', 'yeni_aciklama', 'eski_kaynak', 'yeni_kaynak'])))]
            : []);
    }

    private function kayit(int $id): array
    {
        $r = $this->depo->db()->fetch('SELECT * FROM guncelleme_gecmis WHERE id = ?', [$id]);
        return $r ?: throw new GuncellemeHatasi('Kayıt bulunamadı.', 404);
    }

    private function kaynakSatiri(string $kod, array $alanlar): void
    {
        $db = $this->depo->db();
        $alanlar['updated_at'] = Database::now();
        if ($db->value('SELECT 1 FROM guncelleme_kaynak WHERE kod = ?', [$kod])) {
            $db->update('guncelleme_kaynak', $alanlar, 'kod = :kod', ['kod' => $kod]);
        } else {
            $db->insert('guncelleme_kaynak', $alanlar + ['kod' => $kod, 'aktif' => 1, 'otomatik_uygula' => 0, 'son_durum' => '', 'son_mesaj' => '']);
        }
    }

    private static function dk(array $d): string
    {
        return ($d['param'] ?? '') . '|' . ($d['anahtar'] ?? '') . '|' . ($d['valid_from'] ?? '');
    }

    /** @return array<int, array{0: string, 1: string, 2: string}> */
    private static function auditDegisiklik(array $degs): array
    {
        $out = [];
        foreach ($degs as $d) {
            $ad = ($d['param_adi'] ?? $d['param']) . ($d['anahtar'] !== null ? ' [' . $d['anahtar'] . ']' : ' (' . $d['valid_from'] . ')');
            $out[] = [mb_substr($ad, 0, 120), $d['eski'] === null ? '(yok)' : mb_substr((string) $d['eski'], 0, 150), mb_substr((string) $d['yeni'], 0, 150)];
        }
        return $out;
    }

    private static function jsonKodla(array $v): string
    {
        return (string) json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
    }

    /** @return array{degisiklikler: array, yazimlar: array, bildirim: ?array, karantina: ?array, golge: ?array, golge_onay: ?array} */
    private static function jsonCoz(?string $s): array
    {
        $d = $s ? json_decode($s, true) : null;
        $out = ['degisiklikler' => is_array($d['degisiklikler'] ?? null) ? $d['degisiklikler'] : [], 'yazimlar' => is_array($d['yazimlar'] ?? null) ? $d['yazimlar'] : [],
            'bildirim' => is_array($d['bildirim'] ?? null) ? $d['bildirim'] : null];
        foreach (['karantina', 'golge', 'golge_onay'] as $k) {
            $out[$k] = is_array($d[$k] ?? null) ? $d[$k] : null;
        }
        return $out;
    }
}
