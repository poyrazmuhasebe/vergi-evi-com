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
 * Uygulama kuralı:
 *  - panel, uygula=true: GÜVENLİ değişiklikler uygulanır (yönetici açıkça istedi), güvenli olmayanlar öneri olur.
 *  - cron: kaynak ayarı otomatik_uygula=1 ve kaynak otomatikUygunMu() ise güvenli değişiklikler uygulanır; aksi hâlde hepsi öneri.
 *  - uygula=false: hiçbir şey yazılmaz; değişiklik varsa öneri ("onay bekliyor") kaydı oluşur (aynı öneri zaten bekliyorsa yinelenmez).
 *  - Kaynak hatası ya da herhangi bir biçim hatası → HİÇBİR ŞEY yazılmaz, durum 'hata', geçmişe ve günlüğe yazılır.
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
    public const DURUMLAR = [Sonuc::GUNCEL, Sonuc::GUNCELLEME_VAR, Sonuc::HATA, self::IZLEME];
    public const SAAT = 3; // Europe/Istanbul 03:00
    public const SAAT_DILIMI = 'Europe/Istanbul';
    public const SAYFA_BOYU = 30;

    /** Varsayılan istemci (yalnız testler: sahte istemciyi uçtan uca istek testinde controller'a vermek için). */
    private static ?Istemci $varsayilanIstemci = null;

    private Istemci $http;
    private Depo $depo;
    /** @var array<string, Kaynak>|null */
    private ?array $kaynaklar;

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
     * Tek kaynağı sorgular (panel isteği ya da cron). Sonuç panelin JSON yanıtıdır.
     * @return array{kod: string, durum: string, mesaj: string, degisiklikler: array, uygulandi: bool, onay_bekliyor: bool, gecmis_id: ?int, sure_ms: int}
     */
    public function sorgula(string $kod, bool $uygula, string $tetik, int $adminId): array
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
        $yazimlar = [];
        $durum = $s->durum;
        $mesaj = $s->mesaj;
        if ($durum !== Sonuc::HATA) {
            [$degs, $hatalar] = (new Dogrulayici($this->depo, $this->bugun))->dogrula($k, $s->degisiklikler);
            if ($hatalar !== []) {
                $durum = Sonuc::HATA;
                $mesaj = 'Kaynak verisi doğrulamadan geçmedi, hiçbir şey değiştirilmedi: ' . implode(' ', array_slice($hatalar, 0, 5));
                $degs = [];
            } elseif ($degs === []) {
                $durum = Sonuc::GUNCEL;
                $mesaj = 'Veriler güncel.' . ($s->mesaj !== '' && $s->mesaj !== 'Veriler güncel.' ? ' ' . $s->mesaj : '');
            } else {
                $durum = Sonuc::GUNCELLEME_VAR;
            }
        }
        if ($durum === Sonuc::GUNCELLEME_VAR) {
            $otomatik = $uygula && ($tetik === 'panel' || ($this->kaynakAyar($kod)['otomatik_uygula'] && $k->otomatikUygunMu()));
            $uygulanacak = $otomatik ? array_keys(array_filter($degs, static fn (array $d): bool => $d['guvenli'])) : [];
            if ($uygulanacak !== []) {
                $kilit = Kilit::al('guncelleme-uygula', 5.0);
                try {
                    if ($kilit === null) {
                        throw new GuncellemeHatasi(Kilit::hataMesaji('guncelleme-uygula'), 409);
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
                    $kilit?->birak();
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
            $gecmisId = $this->depo->db()->insert('guncelleme_gecmis', [
                'kod' => $kod, 'zaman' => Database::now(), 'tetik' => $tetik, 'durum' => $durum, 'mesaj' => $mesaj,
                'degisiklikler' => self::jsonKodla(['degisiklikler' => $degs, 'yazimlar' => $yazimlar]), 'ozet' => $ozet,
                'uygulandi' => $uygulandi ? 1 : 0, 'onay_durumu' => $bekleyen ? 'bekliyor' : 'yok',
                'admin_id' => $adminId > 0 ? $adminId : null, 'islem_zamani' => $uygulandi ? Database::now() : null,
            ]);
        }
        $this->kaynakSatiri($kod, ['son_sorgu' => Database::now(), 'son_durum' => $durum, 'son_mesaj' => $mesaj]);
        if ($uygulandi) {
            Audit::log('otomatik_guncelleme', mb_substr($k->ad() . ' (' . $tetik . '): ' . $mesaj, 0, 500), $adminId, 'kaynak: ' . $kod,
                self::auditDegisiklik(array_filter($degs, static fn ($d) => $d['uygulandi'])));
        }
        if ($durum === Sonuc::HATA) {
            Logger::info('Otomatik güncelleme ' . $kod . ' (' . $tetik . '): ' . $mesaj);
        }
        $yeniBildirim = $durum === Sonuc::HATA ? 0 : $this->bildirimleriYaz($kod, $tetik, $s->bildirimler);
        if ($yeniBildirim > 0) {
            $mesaj = mb_substr($yeniBildirim . ' yeni düzenleme incelenmeli. ' . $mesaj, 0, 500);
            $this->depo->db()->update('guncelleme_gecmis', ['mesaj' => $mesaj], 'id = :id', ['id' => $gecmisId]);
            $this->kaynakSatiri($kod, ['son_mesaj' => $mesaj]);
        }
        return [
            'kod' => $kod, 'durum' => $durum, 'mesaj' => $mesaj, 'degisiklikler' => array_map([self::class, 'disDegisiklik'], $degs),
            'uygulandi' => $uygulandi, 'onay_bekliyor' => $bekleyen, 'gecmis_id' => $gecmisId,
            'sure_ms' => (int) round((hrtime(true) - $t0) / 1e6),
        ] + ($s->bildirimler !== [] ? ['bildirim' => $yeniBildirim] : []);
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
        $kilit = Kilit::al('guncelleme-uygula', 5.0) ?? throw new GuncellemeHatasi(Kilit::hataMesaji('guncelleme-uygula'), 409);
        try {
            $yazimlar = (new Uygulayici($this->depo, $this->bugun))->uygula($kalan);
        } finally {
            $kilit->birak();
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
        $this->depo->db()->update('guncelleme_gecmis', [
            'degisiklikler' => self::jsonKodla($veri), 'uygulandi' => ($veri['yazimlar'] !== []) ? 1 : 0, 'onay_durumu' => 'onaylandi',
            'admin_id' => $adminId > 0 ? $adminId : null, 'islem_zamani' => Database::now(),
        ], 'id = :id', ['id' => $id]);
        $mesaj = $yazimlar === [] ? 'Öneri onaylandı; değerler zaten güncel olduğu için değişiklik yapılmadı.' : count($kalan) . ' değişiklik uygulandı.';
        Audit::log('otomatik_guncelleme_onay', mb_substr($k->ad() . ': ' . $mesaj, 0, 500), $adminId, 'kaynak: ' . $r['kod'], self::auditDegisiklik($kalan));
        return ['ok' => true, 'message' => $mesaj, 'gecmis_id' => $id, 'onay_durumu' => 'onaylandi'];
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
        if (!$zorla && !self::cronZamaniMi($simdi, Settings::get('otomatik_guncelleme_son_calisma'))) {
            return ['calisti' => false, 'neden' => 'zamani_degil', 'sonuclar' => []];
        }
        if ($kod !== null && $this->kaynak($kod) === null) {
            return ['calisti' => false, 'neden' => 'kaynak_yok', 'sonuclar' => []];
        }
        $kilit = Kilit::al('guncelleme-cron');
        if ($kilit === null) {
            return ['calisti' => false, 'neden' => Kilit::sonNeden() === 'yazilamiyor' ? 'kilit_yazilamiyor' : 'kilitli', 'sonuclar' => []];
        }
        try {
            if (!$zorla && $kod === null) {
                // Başta işaretlenir: bir kaynak süreci düşürse bile aynı gün saatte bir yeniden denenip kaynak yorulmaz.
                Settings::set('otomatik_guncelleme_son_calisma', $simdi->setTimezone(new \DateTimeZone(self::SAAT_DILIMI))->format('Y-m-d H:i:s'));
            }
            $sonuclar = [];
            foreach ($this->kaynaklar() as $k) {
                if ($kod !== null ? $k->kod() !== $kod : !$this->kaynakAyar($k->kod())['aktif']) {
                    continue;
                }
                try {
                    $sonuclar[] = $this->sorgula($k->kod(), true, 'cron', 0);
                } catch (\Throwable $e) {
                    Logger::error('Otomatik güncelleme cron ' . $k->kod() . ': ' . $e->getMessage());
                    $sonuclar[] = ['kod' => $k->kod(), 'durum' => Sonuc::HATA, 'mesaj' => 'Beklenmeyen hata.', 'degisiklikler' => [], 'uygulandi' => false,
                        'onay_bekliyor' => false, 'gecmis_id' => null, 'sure_ms' => 0];
                }
            }
            return ['calisti' => true, 'neden' => '', 'sonuclar' => $sonuclar];
        } finally {
            $kilit->birak();
        }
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
        ];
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

    /** @return array{degisiklikler: array, yazimlar: array, bildirim: ?array} */
    private static function jsonCoz(?string $s): array
    {
        $d = $s ? json_decode($s, true) : null;
        return ['degisiklikler' => is_array($d['degisiklikler'] ?? null) ? $d['degisiklikler'] : [], 'yazimlar' => is_array($d['yazimlar'] ?? null) ? $d['yazimlar'] : [],
            'bildirim' => is_array($d['bildirim'] ?? null) ? $d['bildirim'] : null];
    }
}
