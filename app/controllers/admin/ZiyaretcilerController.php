<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Settings;
use App\Core\Ziyaretci\Depo;
use App\Core\Ziyaretci\GeoIp;
use App\Core\Ziyaretci\Kayit;
use App\Core\Ziyaretci\Rapor;

/**
 * Yönetim → Ziyaretçiler: Google Analytics'ten bağımsız, çerezsiz ziyaretçi paneli (App\Core\Ziyaretci\*).
 * Görünümler: şu an sitede (canlı; JSON ucu birkaç saniyede bir, istekler üst üste binmez — assets/js/admin-ziyaretci.js),
 * geçmiş + SVG grafik (tarih aralığı), ziyaretçi ayrıntısı (oturum yolu), IP ayrıntısı, bot ve güvenlik; kayıt aç/kapa.
 * İzin: 'ayar' (yalnız tam yönetici; tam IP kişisel veridir). IP gösteren her ekran açılışı audit_log'a 'ziyaretci_goruntule'
 * olarak yazılır; canlı JSON ucu her yoklamada değil, yönetici oturumu başına 30 dakikada bir yazar (kayıt seli olmasın).
 * IP'yi dışa aktarma (CSV) yoktur.
 */
final class ZiyaretcilerController extends AdminController
{
    public const ARALIKLAR = ['bugun' => 'Bugün', 'dun' => 'Dün', '7' => 'Son 7 gün', '30' => 'Son 30 gün', '90' => 'Son 90 gün', '365' => 'Son 1 yıl', 'ozel' => 'Özel aralık'];
    public const GUVENLIK_SAAT = [1 => 'Son 1 saat', 24 => 'Son 24 saat', 168 => 'Son 7 gün', 720 => 'Son 30 gün'];
    private const JSON_AUDIT_SN = 1800;

    public function canli(Request $req): void
    {
        $this->requirePermission('ayar');
        $hata = self::aktar();
        $veri = $hata === null ? self::guvenli(static fn () => Rapor::canli()) : null;
        self::audit('şu an sitede');
        Session::set('ziyaretci_json_audit', time());
        $this->view('admin/ziyaretciler/canli', ['veri' => $veri, 'hata' => $hata ?? ($veri === null ? self::TABLO_YOK : null), 'acik' => Kayit::acik(),
            'geo' => GeoIp::bilgi()]);
    }

    public function canliJson(Request $req): void
    {
        $this->requirePermission('ayar');
        header('Cache-Control: no-store');
        $son = (int) Session::get('ziyaretci_json_audit', 0);
        if ($son < time() - self::JSON_AUDIT_SN) {
            self::audit('şu an sitede (canlı veri)');
            Session::set('ziyaretci_json_audit', time());
        }
        if (self::aktar() !== null || ($v = self::guvenli(static fn () => Rapor::canli())) === null) {
            Response::json(['ok' => false, 'message' => self::TABLO_YOK], 503);
        }
        Response::json(['ok' => true] + self::canliDisa($v));
    }

    public function gecmis(Request $req): void
    {
        $this->requirePermission('ayar');
        [$aralik, $bas, $bit] = self::aralik($req);
        $hata = self::aktar();
        $veri = $hata === null ? self::guvenli(static fn () => Rapor::gecmis($bas, $bit)) : null;
        // Geçmiş ekranı IP göstermez (yalnız anonim toplamlar): audit gerekmez
        $this->view('admin/ziyaretciler/gecmis', ['veri' => $veri, 'hata' => $hata ?? ($veri === null ? self::TABLO_YOK : null), 'aralik' => $aralik,
            'bas' => $bas, 'bit' => $bit, 'acik' => Kayit::acik(), 'geo' => GeoIp::bilgi()]);
    }

    public function guvenlik(Request $req): void
    {
        $this->requirePermission('ayar');
        $saat = (int) $req->str('saat', '24');
        $saat = isset(self::GUVENLIK_SAAT[$saat]) ? $saat : 24;
        $hata = self::aktar();
        $veri = $hata === null ? self::guvenli(static fn () => Rapor::guvenlik($saat)) : null;
        self::audit('bot ve güvenlik (' . self::GUVENLIK_SAAT[$saat] . ')');
        $this->view('admin/ziyaretciler/guvenlik', ['veri' => $veri, 'hata' => $hata ?? ($veri === null ? self::TABLO_YOK : null), 'saat' => $saat,
            'acik' => Kayit::acik(), 'geo' => GeoIp::bilgi()]);
    }

    public function ziyaretci(Request $req, string $z): void
    {
        $this->requirePermission('ayar');
        $z = strtolower($z);
        if (!preg_match('/^[0-9a-f]{16}$/', $z)) {
            \App\Core\App::notFound();
        }
        self::aktar();
        $rows = self::guvenli(static fn () => Rapor::ziyaretci($z)) ?? [];
        self::audit('ziyaretçi ayrıntısı', 'ziyaretçi: ' . $z);
        $this->view('admin/ziyaretciler/ziyaretci', ['z' => $z, 'rows' => $rows, 'acik' => Kayit::acik(), 'geo' => GeoIp::bilgi()]);
    }

    public function ip(Request $req): void
    {
        $this->requirePermission('ayar');
        $ip = trim($req->str('ip'));
        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            $this->flash('error', 'Geçerli bir IP adresi girin.');
            $this->redirect(admin_path('ziyaretciler/guvenlik'));
        }
        self::aktar();
        $v = self::guvenli(static fn () => Rapor::ip($ip)) ?? ['rows' => [], 'ozet' => null];
        self::audit('IP ayrıntısı', 'IP: ' . self::ipIzi($ip));
        $this->view('admin/ziyaretciler/ip', ['ip' => $ip, 'rows' => $v['rows'], 'ozet' => $v['ozet'], 'konum' => GeoIp::bul($ip),
            'acik' => Kayit::acik(), 'geo' => GeoIp::bilgi()]);
    }

    /** Kayıt aç/kapa (POST + CSRF, 'ayar'; işlem kaydına yazılır). */
    public function ayar(Request $req): void
    {
        $this->requirePermission('ayar');
        $yeni = $req->str('acik') === '1' ? '1' : '0';
        $eski = Kayit::acik() ? '1' : '0';
        if ($yeni !== $eski) {
            Settings::set('ziyaretci_kaydi', $yeni);
            Audit::log('ayar_guncelle', 'Ziyaretçi kaydı ' . ($yeni === '1' ? 'açıldı' : 'kapatıldı'), null, 'ayar: ziyaretci_kaydi',
                [['ziyaretci_kaydi', $eski === '1' ? 'açık' : 'kapalı', $yeni === '1' ? 'açık' : 'kapalı']]);
        }
        $this->flash('success', $yeni === '1' ? 'Ziyaretçi kaydı açık.' : 'Ziyaretçi kaydı kapatıldı; yeni istek kaydedilmez (var olan kayıtlar saklama süresince durur).');
        $geri = $req->str('geri');
        $this->redirect(admin_path(in_array($geri, ['ziyaretciler/gecmis', 'ziyaretciler/guvenlik'], true) ? $geri : 'ziyaretciler'));
    }

    public const TABLO_YOK = 'Ziyaretçi tabloları bulunamadı ya da veritabanına ulaşılamadı. Veritabanı güncellemesini (Kod ile eşitle → Veritabanı) uygulayın.';

    /** Bekleyen kuyruğu aktarır; hata metni ya da null. */
    private static function aktar(): ?string
    {
        try {
            Depo::aktar(Database::instance());
            return null;
        } catch (\Throwable) {
            return self::TABLO_YOK;
        }
    }

    private static function guvenli(callable $f): mixed
    {
        try {
            return $f();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * İşlem kaydına (audit_log, 730 gün) tam IP yazılmaz (ayrıntı tablosu 30 günde silinir; kayıt bunu aşmasın): maskeli IP
     * (IPv4 son oktet, IPv6 /48 sonrası) + uygulama anahtarıyla HMAC kısa özeti. Aynı IP hep aynı izi verir (denetimde
     * "aynı adres mi" sorusu yanıtlanır), iz anahtar olmadan IP'ye çevrilemez. Ör. "203.0.113.x #3fa94c1d".
     */
    public static function ipIzi(string $ip): string
    {
        $bin = @inet_pton($ip);
        if ($bin === false) {
            return '?';
        }
        if (strlen($bin) === 4) {
            $maske = implode('.', array_slice(explode('.', inet_ntop($bin)), 0, 3)) . '.x';
        } else {
            $maske = inet_ntop(substr($bin, 0, 6) . str_repeat("\0", 10)) . '/48';
        }
        $iz = substr(hash_hmac('sha256', 'ziyaretci-audit-ip|' . inet_ntop($bin), (string) \App\Core\Config::get('app_key', 'x')), 0, 8);
        return $maske . ' #' . $iz;
    }

    private static function audit(string $ekran, string $hedef = ''): void
    {
        Audit::log('ziyaretci_goruntule', 'Ziyaretçi paneli (IP içerir): ' . $ekran, null, $hedef !== '' ? $hedef : 'ziyaretçiler');
    }

    /** Canlı veri → JSON (yalnız gereken alanlar; tarayıcıda textContent ile basılır). */
    public static function canliDisa(array $v): array
    {
        $kisa = static fn (array $g): array => [
            'z' => $g['z'], 'ip' => $g['ip'], 'sayfa' => $g['sayfa'], 'sayfaUrl' => path($g['sayfa']), 'durum' => $g['durum'], 'adet' => $g['adet'],
            'ilk' => date('H:i:s', $g['ilk']), 'son' => date('H:i:s', $g['son']), 'sure' => $g['son'] - $g['ilk'],
            'cihaz' => \App\Core\Ziyaretci\Cozumleyici::CIHAZLAR[$g['cihaz']] ?? $g['cihaz'], 'tarayici' => $g['tarayici'], 'os' => $g['os'],
            'bot' => $g['bot'], 'konum' => self::konum($g['ulke'], $g['sehir']), 'kaynak' => $g['kaynak'], 'motor' => $g['motor'],
            'url' => admin_path('ziyaretciler/ziyaretci/' . $g['z']), 'ipUrl' => admin_path('ziyaretciler/ip') . '?ip=' . rawurlencode($g['ip']),
        ];
        return ['simdi' => $v['simdi'], 'insanSayi' => $v['insanSayi'], 'botSayi' => $v['botSayi'], 'goruntuleme' => $v['goruntuleme'],
            'insan' => array_map($kisa, $v['insan']), 'bot' => array_map($kisa, $v['bot']), 'sayfalar' => array_map(static fn (array $s): array => [$s[0], $s[1], path($s[0])], $v['sayfalar'])];
    }

    /** Ülke kodu + şehir → okunur konum; bilinmiyorsa "Bilinmiyor". */
    public static function konum(string $ulke, string $sehir): string
    {
        if ($ulke === '--') {
            return 'Yerel ağ';
        }
        if ($ulke === '') {
            return 'Bilinmiyor';
        }
        return $sehir !== '' ? $sehir . ', ' . $ulke : $ulke;
    }

    /** @return array{0: string, 1: string, 2: string} [aralık kodu, başlangıç, bitiş] */
    public static function aralik(Request $req): array
    {
        $a = $req->str('aralik', '7');
        $a = isset(self::ARALIKLAR[$a]) ? $a : '7';
        $bugun = date('Y-m-d');
        $tarih = static function (string $s): string {
            $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $s);
            return $d && $d->format('Y-m-d') === $s ? $s : '';
        };
        if ($a === 'ozel') {
            $bas = $tarih($req->str('bas'));
            $bit = $tarih($req->str('bit'));
            if ($bas === '' || $bit === '') {
                return ['7', date('Y-m-d', strtotime('-6 days')), $bugun];
            }
            if ($bas > $bit) {
                [$bas, $bit] = [$bit, $bas];
            }
            $bit = min($bit, $bugun);
            $bas = max($bas, date('Y-m-d', strtotime($bit . ' -' . (Rapor::EN_UZUN_ARALIK - 1) . ' days')));
            return ['ozel', min($bas, $bit), $bit];
        }
        return match ($a) {
            'bugun' => ['bugun', $bugun, $bugun],
            'dun' => ['dun', date('Y-m-d', strtotime('-1 day')), date('Y-m-d', strtotime('-1 day'))],
            default => [$a, date('Y-m-d', strtotime('-' . ((int) $a - 1) . ' days')), $bugun],
        };
    }
}
