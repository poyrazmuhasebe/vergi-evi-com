<?php
declare(strict_types=1);

namespace App\Core\KurumKontrol;

use App\Core\Config;
use App\Core\Database;
use App\Core\Guncelleme\Kilit;
use App\Core\Guncelleme\Notlar;
use App\Core\Logger;
use App\Core\Mailer;
use App\Core\Nobetci;

/**
 * Kurum rehberinin aylık GİB kontrolü (app/cli/kurum-rehberi-kontrol.php). Akış:
 *  1. Kilit (storage/cache/kurum-rehberi-kontrol.lock; otomatik güncellemenin kilidinden ayrı: 7 saatlik tarama 03:00 işini bekletmez).
 *  2. Ayda bir: bu dönemin tam koşusu bitmişse çıkar; yarıda kalmışsa (süreç öldü) kaldığı yerden sürer; GİB durdurduysa kendiliğinden
 *     yeniden başlamaz (--devam ile elle).
 *  3. Tarama (Tarayici + GibIstemci; yavaşlık ve durma kuralları orada).
 *  4. Dönüşüm (Donusturucu), önceki görüntüyle karşılaştırma ve sınıflandırma (Karsilastirici), eşik korumaları.
 *  5. Yalnız tam taramada, kuru değilse ve eşikler geçtiyse: güvenli farklar tek işlemde yazılır + sağlık denetimi (Uygulama);
 *     kaynak görüntüsü aynı işlemde güncellenir.
 *  6. Koşu kaydı (kurum_rehberi_kosu) ve bildirim: panel notu (guncelleme_not, kod kurum_rehberi) + yönetici e-postası (Nöbetçi alıcıları).
 *     Bildirim her koşuda: değişiklik yok / N uygulandı / N onay bekliyor / tarama durdu / eşik aşıldı / uygulama geri alındı.
 */
final class Kontrol
{
    public const KOD = 'kurum_rehberi';
    public const KILIT = 'kurum-rehberi-kontrol';
    public const SATIR_SINIRI = 2000;

    /** @var callable(string): void */
    private $log;
    /** @var callable(string, string, string, string): bool */
    private $gonder;
    private Database $db;

    public function __construct(?Database $db = null, private ?GibIstemci $istemci = null, ?callable $log = null, ?callable $gonder = null,
        private $denetle = null)
    {
        $this->db = $db ?? Database::instance();
        $this->log = $log ?? static function (string $s): void {
        };
        $this->gonder = $gonder
            ?? static fn (string $to, string $konu, string $baslik, string $govde): bool => Mailer::sendTemplate($to, $konu, $baslik, $govde);
    }

    /** Tarama durum klasörü (test koşusunda kanalın önbellek klasöründe). */
    public static function klasor(): string
    {
        return Config::isTest() ? STORAGE_PATH . Config::testCacheDir() . '/kurum-rehberi' : STORAGE_PATH . '/kurum-rehberi';
    }

    public static function tabloHazir(Database $db): bool
    {
        try {
            $db->value('SELECT COUNT(*) FROM kurum_rehberi_kosu WHERE id = 0');
            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /** @return array<string, array> il => görüntü */
    public static function goruntuOku(Database $db): array
    {
        $out = [];
        foreach ($db->fetchAll('SELECT il, veri FROM kurum_rehberi_kaynak') as $r) {
            $g = json_decode((string) $r['veri'], true);
            if (is_array($g)) {
                $out[(string) $r['il']] = $g;
            }
        }
        return $out;
    }

    /** @param array<string, array> $goruntu yalnız yazılacak iller */
    public static function goruntuYaz(Database $db, array $goruntu, string $tarama): void
    {
        $now = Database::now();
        foreach ($goruntu as $il => $g) {
            unset($g['eklenmeyen']);
            $alan = ['veri' => (string) json_encode($g, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'birim_sayisi' => (int) $g['birim_sayisi'],
                'kurum_sayisi' => count($g['kurumlar']), 'satir_sayisi' => array_sum(array_map(static fn ($k) => count($k['satirlar']), $g['kurumlar'])),
                'tarama' => $tarama, 'updated_at' => $now];
            if ($db->value('SELECT 1 FROM kurum_rehberi_kaynak WHERE il = ?', [$il])) {
                $db->update('kurum_rehberi_kaynak', $alan, 'il = :il', ['il' => $il]);
            } else {
                $db->insert('kurum_rehberi_kaynak', $alan + ['il' => $il]);
            }
        }
    }

    /**
     * @param array{il?: ?string, kuru?: bool, zorla?: bool, devam?: bool, eposta?: bool} $o
     *        il: yalnız bu il (GİB adı, ör. BAYBURT; hiçbir zaman uygulamaz); kuru: karşılaştır, uygulama; zorla: bu ay yapılmış olsa da yeni
     *        tam koşu; devam: GİB'in durdurduğu koşuyu kaldığı yerden sürdür; eposta: false → e-posta gönderme
     * @return array{calisti: bool, neden: string, kosu_id?: int, durum?: string, baslik?: string}
     */
    public function calistir(array $o = []): array
    {
        if (!self::tabloHazir($this->db)) {
            return ['calisti' => false, 'neden' => 'tablo_yok'];
        }
        $kilit = Kilit::al(self::KILIT);
        if ($kilit === null) {
            return ['calisti' => false, 'neden' => Kilit::sonNeden() === 'yazilamiyor' ? 'kilit_yazilamiyor' : 'kilitli'];
        }
        try {
            return $this->kos($o);
        } finally {
            $kilit->birak();
        }
    }

    private function kos(array $o): array
    {
        $tekIl = isset($o['il']) && $o['il'] !== null && $o['il'] !== '' ? strtoupper((string) $o['il']) : null;
        $kapsam = $tekIl !== null ? 'il' : 'tam';
        $kuru = !empty($o['kuru']) || $kapsam === 'il';
        $donem = date('Y-m');
        $klasor = self::klasor() . ($kapsam === 'il' ? '/il-' . preg_replace('/[^A-Z0-9]/', '', $tekIl) : '/tam');
        $durumYolu = $klasor . '/durum.json';
        $durum = Tarayici::oku($durumYolu);
        // Elle yapılan kuru tam deneme ayın gerçek koşusunun yerini tutmaz
        $son = $this->db->fetch("SELECT * FROM kurum_rehberi_kosu WHERE kapsam = 'tam' AND donem = ? AND kuru = ? ORDER BY id DESC LIMIT 1", [$donem, $kuru ? 1 : 0]);

        $yeni = true;
        if ($kapsam === 'tam' && empty($o['zorla'])) {
            if ($son !== null && $son['durum'] === 'durdu' && empty($o['devam'])) {
                return ['calisti' => false, 'neden' => 'durdu', 'kosu_id' => (int) $son['id']];
            }
            if ($son !== null && !in_array($son['durum'], ['suruyor', 'durdu'], true)) {
                return ['calisti' => false, 'neden' => 'bu_ay_yapildi', 'kosu_id' => (int) $son['id']];
            }
            // Görüntünün tamamı bu ay taranmışsa (ör. başlangıç taraması) aynı ay GİB'e yeniden 2.800 istek atılmaz
            $enEski = $kuru ? null : $this->db->value('SELECT MIN(tarama) FROM kurum_rehberi_kaynak');
            if ($son === null && is_string($enEski) && $enEski !== '' && substr($enEski, 0, 7) === $donem) {
                return ['calisti' => false, 'neden' => 'bu_ay_yapildi', 'kosu_id' => 0];
            }
            if ($son !== null && is_array($durum) && (int) ($durum['kosu_id'] ?? 0) === (int) $son['id'] && empty($durum['bitti'])) {
                $yeni = false; // yarıda kalan (ya da --devam ile sürdürülen) koşu
            }
        } elseif ($kapsam === 'tam' && !empty($o['devam']) && $son !== null && is_array($durum) && (int) ($durum['kosu_id'] ?? 0) === (int) $son['id']
            && empty($durum['bitti'])) {
            $yeni = false;
        }

        if ($yeni) {
            $this->klasorTemizle($klasor);
            // Durum dosyası kaybolmuş yarım koşu kalmasın
            $this->db->update('kurum_rehberi_kosu', ['durum' => 'yarida', 'bitis' => Database::now()], "durum = 'suruyor' AND kapsam = :k", ['k' => $kapsam]);
            $kosuId = $this->db->insert('kurum_rehberi_kosu', ['donem' => $donem, 'kapsam' => $kapsam, 'kuru' => $kuru ? 1 : 0,
                'baslangic' => Database::now(), 'durum' => 'suruyor']);
            $durum = ['kosu_id' => $kosuId, 'donem' => $donem, 'kapsam' => $kapsam, 'kuru' => $kuru, 'secili' => $tekIl, 'baslangic' => Database::now(),
                'iller' => null, 'biten' => [], 'istek' => 0, 'durdu' => null, 'bitti' => false];
            Tarayici::yaz($durumYolu, $durum);
            ($this->log)("Koşu #{$kosuId} başladı ({$kapsam}" . ($tekIl ? " {$tekIl}" : '') . ($kuru ? ', kuru' : '') . ').');
        } else {
            $kosuId = (int) $durum['kosu_id'];
            $kuru = (bool) ($durum['kuru'] ?? $kuru) || !empty($o['kuru']);
            $durum['durdu'] = null;
            $this->db->update('kurum_rehberi_kosu', ['durum' => 'suruyor', 'kuru' => $kuru ? 1 : 0], 'id = :id', ['id' => $kosuId]);
            ($this->log)("Koşu #{$kosuId} kaldığı yerden sürüyor (" . count((array) $durum['biten']) . ' il bitmiş).');
        }

        $tarayici = new Tarayici($this->istemci ?? new GibIstemci(null, null, (int) ($durum['istek'] ?? 0)), $klasor, $this->log);
        $durum = $tarayici->tara($durum, $tekIl !== null ? [$tekIl] : null);
        $istek = (int) ($durum['istek'] ?? 0);

        if ($durum['durdu'] !== null) {
            $neden = (string) $durum['durdu'];
            $kosu = ['id' => $kosuId, 'durum' => 'durdu', 'kapsam' => $kapsam, 'kuru' => $kuru, 'istek' => $istek, 'mesaj' => $neden,
                'biten' => count((array) $durum['biten']), 'il_sayisi' => $tekIl !== null ? 1 : count((array) $durum['iller'])];
            $this->kosuYaz($kosuId, $kosu, [], [], null, []);
            $b = $this->bildir($kosu, []);
            return ['calisti' => true, 'neden' => 'durdu', 'kosu_id' => $kosuId, 'durum' => 'durdu', 'baslik' => $b];
        }

        // Dönüşüm: taranan iller
        $hamlar = [];
        foreach ((array) $durum['iller'] as $il) {
            if (in_array($il['il'], (array) $durum['biten'], true)) {
                $h = Tarayici::oku($tarayici->hamYolu((string) $il['il']));
                if (is_array($h)) {
                    $hamlar[] = $h;
                }
            }
        }
        $normal = [];
        foreach ($hamlar as $h) {
            array_push($normal, ...Donusturucu::normalize($h));
        }
        $sayac = Donusturucu::adSayaci($normal);
        $eski = self::goruntuOku($this->db);
        $yeniG = [];
        foreach ($hamlar as $h) {
            $g = Donusturucu::il($h, $sayac);
            $yeniG[$g['il']] = Karsilastirici::adlariUyumla($eski[$g['il']] ?? ['kurumlar' => []], $g);
        }
        $farklar = Karsilastirici::siniflandir(Karsilastirici::farklar($eski, $yeniG), $this->db);
        $esik = Karsilastirici::esikler($eski, $yeniG, $farklar, $kapsam === 'tam' && count($yeniG) === Karsilastirici::IL_SAYISI);

        $uyg = null;
        $kabul = array_values(array_filter($farklar, static fn ($f) => in_array($f['sinif'], ['otomatik', 'zaten', 'bildirim'], true)));
        if ($kapsam === 'tam' && !$kuru && $esik['gecti']) {
            $tarama = Database::now();
            $islemIci = static function (Database $db) use ($eski, $yeniG, $kabul, $tarama): void {
                $g = Karsilastirici::goruntuyeIsle($eski, $kabul);
                foreach ($yeniG as $il => $y) {
                    $g[$il]['birim_sayisi'] = $y['birim_sayisi'];
                    $g[$il]['il'] = $il;
                    $g[$il]['kurumlar'] ??= [];
                }
                self::goruntuYaz($db, array_intersect_key($g, $yeniG), $tarama);
            };
            $uyg = (new Uygulama($this->db, $this->denetle))->uygula($farklar, $islemIci);
            if (!in_array($uyg['durum'], ['uygulandi', 'bos'], true)) {
                // Hiçbir şey yazılmadı: otomatik farklar onaya düşer
                foreach ($farklar as &$f) {
                    if ($f['sinif'] === 'otomatik') {
                        $f['sinif'] = 'bekliyor';
                        $f['neden'] = 'Uygulama geri alındı: ' . $uyg['neden'];
                    }
                }
                unset($f);
            }
        } elseif ($kapsam === 'tam' && !$kuru) {
            foreach ($farklar as &$f) {
                if ($f['sinif'] === 'otomatik') {
                    $f['sinif'] = 'bekliyor';
                    $f['neden'] = 'Eşik aşıldı; otomatik uygulanmadı';
                }
            }
            unset($f);
        }

        $sinifSay = array_count_values(array_column($farklar, 'sinif')) + ['otomatik' => 0, 'bekliyor' => 0, 'zaten' => 0, 'bildirim' => 0];
        $durumAd = match (true) {
            $kuru => 'kuru',
            !$esik['gecti'] => 'esik_asildi',
            $uyg !== null && !in_array($uyg['durum'], ['uygulandi', 'bos'], true) => 'uygulama_hatasi',
            default => 'tamam',
        };
        $uygulanan = $uyg !== null && $uyg['durum'] === 'uygulandi' ? count($uyg['kayit']) : 0;
        $kosu = ['id' => $kosuId, 'durum' => $durumAd, 'kapsam' => $kapsam, 'kuru' => $kuru, 'istek' => $istek, 'il_sayisi' => count($yeniG),
            'uygulanan' => $uygulanan, 'otomatik_aday' => $kuru ? $sinifSay['otomatik'] : 0, 'bekleyen' => $sinifSay['bekliyor'],
            'bildirim' => $sinifSay['bildirim'], 'zaten' => $sinifSay['zaten'],
            'mesaj' => match ($durumAd) {
                'esik_asildi' => 'Eşik aşıldı: ' . implode('; ', $esik['nedenler']),
                'uygulama_hatasi' => (string) $uyg['neden'],
                default => '',
            }];
        $this->kosuYaz($kosuId, $kosu, $farklar, $esik, $uyg, $sinifSay);
        $durum['bitti'] = true;
        Tarayici::yaz($durumYolu, $durum);
        $b = $this->bildir($kosu, $farklar);
        ($this->log)("Koşu #{$kosuId} bitti: {$b}");
        return ['calisti' => true, 'neden' => '', 'kosu_id' => $kosuId, 'durum' => $durumAd, 'baslik' => $b];
    }

    private function klasorTemizle(string $klasor): void
    {
        foreach (glob($klasor . '/ham/*.json') ?: [] as $f) {
            @unlink($f);
        }
        @unlink($klasor . '/durum.json');
    }

    private function kosuYaz(int $id, array $kosu, array $farklar, array $esik, ?array $uyg, array $sinifSay): void
    {
        // Kaydedilen ayrıntı: farklar (en çok SATIR_SINIRI; sıralama: önce otomatik/bekleyen), eşikler, uygulama kaydı (geri alma için tam)
        $sira = ['otomatik' => 0, 'bekliyor' => 1, 'bildirim' => 2, 'zaten' => 3];
        usort($farklar, static fn ($a, $b) => ($sira[$a['sinif']] ?? 9) <=> ($sira[$b['sinif']] ?? 9));
        $ayrinti = ['farklar' => array_slice($farklar, 0, self::SATIR_SINIRI), 'fark_sayisi' => count($farklar), 'siniflar' => $sinifSay,
            'esik' => $esik ? array_diff_key($esik, ['iller' => true]) + ['iller' => array_filter($esik['iller'] ?? [],
                static fn ($s) => $s['birim_eski'] !== $s['birim_yeni'] || $s['kurum_eski'] !== $s['kurum_yeni'])] : null,
            'uygulama' => $uyg, 'biten' => $kosu['biten'] ?? null, 'il_sayisi' => $kosu['il_sayisi'] ?? null];
        $json = (string) json_encode($ayrinti, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR);
        $this->db->update('kurum_rehberi_kosu', ['bitis' => Database::now(), 'durum' => $kosu['durum'], 'mesaj' => mb_substr((string) $kosu['mesaj'], 0, 500),
            'istek' => (int) $kosu['istek'], 'uygulanan' => (int) ($kosu['uygulanan'] ?? 0), 'bekleyen' => (int) ($kosu['bekleyen'] ?? 0),
            'ayrinti' => $json], 'id = :id', ['id' => $id]);
    }

    /** Bir farkın tek satırlık okunur metni (panel ve e-posta). */
    public static function farkMetni(array $f): string
    {
        $satir = static fn (?array $r): string => $r === null ? '—' : trim(($r[0] !== '' ? $r[0] . ': ' : '') . $r[1] . ($r[2] !== '' ? ' (dahili ' . $r[2] . ')' : ''));
        $bas = "{$f['il']} / {$f['kurum']}";
        $govde = match ($f['tur']) {
            'numara_degisti' => 'numara değişti: ' . $satir($f['eski']) . ' → ' . $f['yeni'][1] . ($f['yeni'][2] !== '' ? ' (dahili ' . $f['yeni'][2] . ')' : ''),
            'numara_eklendi' => 'yeni numara: ' . $satir($f['yeni']),
            'numara_kayboldu' => "GİB'de artık yok: " . $satir($f['eski']),
            'birim_adi_degisti' => 'birim adı: ' . $f['eski'][0] . ' → ' . $f['yeni'][0] . ' (' . $f['yeni'][1] . ')',
            'not_degisti' => 'kaynak notu değişti: ' . $satir($f['yeni']),
            'alan_degisti' => ['ad' => 'kurum adı', 'tur' => 'tür', 'adres' => 'adres', 'ilce' => 'ilçe', 'eposta' => 'e-posta', 'kod' => 'kod'][$f['alan']]
                . ': "' . $f['eski'] . '" → "' . $f['yeni'] . '"',
            'yeni_kurum' => "GİB'de yeni birim (" . count($f['yeni']['satirlar'] ?? []) . ' numara)',
            'kaybolan_kurum' => "GİB'de artık yok",
            'supheli' => 'ayrıştırılamayan satır: ' . ($f['yeni']['birim'] ?? '') . ' "' . ($f['yeni']['ham'] ?? '') . '"',
            'kisisel' => 'kişisel olabilecek satır atlandı (numara gösterilmez)',
            default => $f['tur'],
        };
        return mb_substr("{$bas} — {$govde}" . (($f['neden'] ?? '') !== '' ? " [{$f['neden']}]" : ''), 0, 400);
    }

    /**
     * Bildirim başlığı ve önemi.
     * @return array{0: string, 1: string} [onem, baslik]
     */
    public static function baslik(array $kosu): array
    {
        $on = 'Kurum rehberi GİB kontrolü' . ($kosu['kapsam'] === 'il' ? ' (tek il)' : '') . ($kosu['kuru'] ? ' (kuru deneme)' : '') . ': ';
        return match ($kosu['durum']) {
            'durdu' => [Notlar::UYARI, $on . 'tarama durdu, değişiklik yapılmadı — ' . mb_substr((string) $kosu['mesaj'], 0, 120)],
            'esik_asildi' => [Notlar::ALARM, $on . 'eşik aşıldı, hiçbir değişiklik uygulanmadı (' . (int) $kosu['bekleyen'] . ' değişiklik onay bekliyor)'],
            'uygulama_hatasi' => [Notlar::ALARM, $on . 'uygulama geri alındı, site değişmedi (' . (int) $kosu['bekleyen'] . ' değişiklik onay bekliyor)'],
            default => (static function () use ($kosu, $on): array {
                $p = [];
                if ((int) ($kosu['uygulanan'] ?? 0) > 0) {
                    $p[] = $kosu['uygulanan'] . ' güvenli değişiklik uygulandı';
                }
                if ((int) ($kosu['otomatik_aday'] ?? 0) > 0) {
                    $p[] = $kosu['otomatik_aday'] . ' güvenli değişiklik uygulanabilir (uygulanmadı)';
                }
                if ((int) ($kosu['bekleyen'] ?? 0) > 0) {
                    $p[] = $kosu['bekleyen'] . ' değişiklik onay bekliyor';
                }
                if ((int) ($kosu['bildirim'] ?? 0) > 0) {
                    $p[] = $kosu['bildirim'] . ' bilgi notu';
                }
                return [(int) ($kosu['bekleyen'] ?? 0) > 0 ? Notlar::UYARI : Notlar::BILGI, $on . ($p ? implode(', ', $p) : 'değişiklik yok')];
            })(),
        };
    }

    /** Panel notu + e-posta. @return string başlık */
    private function bildir(array $kosu, array $farklar): string
    {
        [$onem, $baslik] = self::baslik($kosu);
        $goster = array_values(array_filter($farklar, static fn ($f) => $f['sinif'] !== 'zaten'));
        $sira = ['otomatik' => 0, 'bekliyor' => 1, 'bildirim' => 2];
        usort($goster, static fn ($a, $b) => ($sira[$a['sinif']] ?? 9) <=> ($sira[$b['sinif']] ?? 9));
        $etiket = ['otomatik' => $kosu['durum'] === 'tamam' && !$kosu['kuru'] ? 'Uygulandı' : 'Uygulanabilir', 'bekliyor' => 'Onay bekliyor', 'bildirim' => 'Bilgi'];
        $satirlar = array_map(static fn ($f) => ($etiket[$f['sinif']] ?? $f['sinif']) . ': ' . self::farkMetni($f), $goster);
        $mesaj = 'Koşu #' . $kosu['id'] . ', ' . (int) $kosu['istek'] . ' GİB isteği, ' . (int) ($kosu['il_sayisi'] ?? 0) . ' il.'
            . ($kosu['mesaj'] !== '' ? ' ' . $kosu['mesaj'] : '')
            . ' Ayrıntı ve tam liste: Yönetim → Kurum Numaraları → GİB kontrolü.';
        Notlar::ekle($onem, 'kurum_rehberi', $baslik, ['mesaj' => $mesaj, 'satirlar' => array_slice($satirlar, 0, 200), 'kosu_id' => $kosu['id']], self::KOD);

        $govde = $mesaj . "\n\n" . ($satirlar ? implode("\n", array_slice($satirlar, 0, 100)) . (count($satirlar) > 100 ? "\n… ve " . (count($satirlar) - 100) . ' satır daha.' : '')
            : 'GİB rehberinde sitedeki kurum numaralarını etkileyen bir değişiklik yok.')
            . "\n\nOtomatik yalnız güvenli değişiklikler uygulanır (mevcut kurumun mevcut birimindeki numara/dahili değişikliği, mevcut kuruma yeni numara);"
            . ' silme, yeni kurum, ad, adres ve tür değişiklikleri yalnız bildirilir.';
        try {
            foreach ((new Nobetci())->alicilar() as $alici) {
                if (!($this->gonder)($alici, mb_substr($baslik, 0, 150), 'Kurum rehberi GİB kontrolü', $govde)) {
                    Logger::error('Kurum rehberi kontrolü e-postası gönderilemedi', ['alici' => Mailer::mask($alici)]);
                }
            }
        } catch (\Throwable $e) {
            Logger::error('Kurum rehberi kontrolü e-postası: ' . $e->getMessage());
        }
        return $baslik;
    }

    /**
     * Bir koşunun uyguladığı değişiklikleri geri alır; kaynak görüntüsünde de geri çevirir (farklar sonraki koşuda yeniden gelir).
     * @return array{geri: int, cakisma: list<string>, neden: string}
     */
    public function geriAl(int $kosuId): array
    {
        $k = $this->db->fetch('SELECT * FROM kurum_rehberi_kosu WHERE id = ?', [$kosuId]);
        if (!$k) {
            return ['geri' => 0, 'cakisma' => [], 'neden' => 'Koşu bulunamadı'];
        }
        if ($k['geri_alindi'] !== null) {
            return ['geri' => 0, 'cakisma' => [], 'neden' => 'Bu koşu zaten geri alındı'];
        }
        $a = json_decode((string) $k['ayrinti'], true);
        $kayit = (array) ($a['uygulama']['kayit'] ?? []);
        if ($kayit === []) {
            return ['geri' => 0, 'cakisma' => [], 'neden' => 'Koşu siteye bir şey yazmamış'];
        }
        $r = (new Uygulama($this->db))->geriAl($kayit);
        $oto = array_values(array_filter((array) ($a['farklar'] ?? []), static fn ($f) => ($f['sinif'] ?? '') === 'otomatik'));
        $this->db->transaction(function () use ($oto, $kosuId): void {
            $g = Karsilastirici::goruntuyeIsle(self::goruntuOku($this->db), $oto, true);
            $iller = array_flip(array_column($oto, 'il'));
            self::goruntuYaz($this->db, array_intersect_key($g, $iller), Database::now());
            $this->db->update('kurum_rehberi_kosu', ['geri_alindi' => Database::now()], 'id = :id', ['id' => $kosuId]);
        });
        Notlar::ekle(Notlar::UYARI, 'kurum_rehberi', "Kurum rehberi GİB kontrolü: koşu #{$kosuId} geri alındı ({$r['geri']} değişiklik"
            . ($r['cakisma'] ? ', ' . count($r['cakisma']) . ' çakışma' : '') . ')', ['satirlar' => $r['cakisma']], self::KOD);
        return $r + ['neden' => ''];
    }
}
