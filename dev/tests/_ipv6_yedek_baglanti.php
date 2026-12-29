<?php
declare(strict_types=1);

/**
 * IPv4 bağlantısı ya da sertifikası bozuk resmî kaynakta IPv6 yedeği (ağ yok): güvenli istemci (App\Core\Guncelleme\Istemci) ve TCMB kur
 * istemcisi (TcmbKur::agdanAl) — hangi hatada yeniden denenir, süre sınırı, POST'un iki kez gönderilmemesi, IPv6 özel ağ denetimi,
 * adres ailesi tercihi, günlüğe yazılan neden ve aynı nedenin seyreltilmesi.
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Core\Cache;
use App\Core\Guncelleme\Istemci;
use App\Core\Guncelleme\IstemciHatasi;
use App\Core\Guncelleme\Yanit;
use App\Core\Logger;
use App\Tools\Dovizcevirici\TcmbKur;

// ---------------------------------------------------------------- 1) IPv6 özel/ayrılmış ağ denetimi
$iyOzel = ['::', '::1', '0:0:0:0:0:0:0:1', 'fc00::1', 'fdff::1', 'fe80::1', 'febf::1', 'fec0::1', 'ff02::1', '::ffff:8.8.8.8', '::ffff:7f00:1', '0:0:0:0:0:ffff:a00:1',
    '::7f00:1', '64:ff9b::a00:1', '64:ff9b:1::1', '100::1', '2001::1', '2001:1ff::1', '2001:db8::1', '2002:7f00:1::', '3fff::1', '4000::1'];
$eq('ipv6 denetimi: özel, ayrılmış ve IPv4 taşıyan adresler reddedilir', array_values(array_filter($iyOzel, static fn ($i) => !Istemci::ozelIpMi($i))), []);
$iyGenel = ['2a04:6601:185:98::10', '2001:200::1', '2001:4860:4860::8888', '2606:4700::1111', '3ffe::1', '2003::1'];
$eq('ipv6 denetimi: genel adresler kabul', array_values(array_filter($iyGenel, static fn ($i) => Istemci::ozelIpMi($i))), []);

// ---------------------------------------------------------------- 2) Güvenli istemci
$iyD = static fn (int $hata, bool $gonderildi = false, float $sure = 0.1, bool $asti = false): array => ['hata' => $hata,
    'yanit' => $hata === 0 ? new Yanit(200, 'tamam', [], 'x') : null, 'gonderildi' => $gonderildi, 'baglandi' => $hata !== 7, 'sure' => $sure, 'asti' => $asti];
/** @param array<int, array> $sonuc aile => deneme sonucu */
$iyIstemci = static fn (array $sonuc, array $v6 = ['2a04:6601:185:98::10'], array $v4 = ['185.98.252.10'], int $uyku = 0): Istemci => new class ($sonuc, $v4, $v6, $uyku) extends Istemci {
    /** @var list<string> */
    public array $denenen = [];
    /** @var list<float> */
    public array $sureler = [];
    public function __construct(private array $sonuc, private array $v4, private array $v6, private int $uyku)
    {
    }
    protected function adresler(string $host, bool $ipv6): array
    {
        return $ipv6 ? $this->v6 : $this->v4;
    }
    protected function tekDeneme(string $url, array $basliklar, float $sure, ?string $govde, string $ip): array
    {
        $this->denenen[] = $ip;
        $this->sureler[] = $sure;
        usleep($this->uyku);
        return $this->sonuc[str_contains($ip, ':') ? 6 : 4];
    }
    public function kisa(string $url, int $sure): Yanit
    {
        return $this->gonder($url, [], $sure);
    }
};
$iyHata = static function (callable $f): string {
    try {
        $f();
        return '';
    } catch (IstemciHatasi $e) {
        return $e->getMessage();
    }
};
$iyUrl = 'https://www.tcmb.gov.tr/x';
$iyIki = ['185.98.252.10', '2a04:6601:185:98::10'];
$i = $iyIstemci([4 => $iyD(0), 6 => $iyD(0)]);
$i->get($iyUrl);
$eq('istemci: IPv4 çalışıyorsa IPv6 denenmez', $i->denenen, ['185.98.252.10']);
foreach ([7, 28, 35, 60] as $no) {
    $i = $iyIstemci([4 => $iyD($no), 6 => $iyD(0)]);
    $eq("istemci: curl {$no} → aynı istek IPv6 ile alınır", [$i->get($iyUrl)->govde, $i->denenen], ['tamam', $iyIki]);
}
$eq('istemci: ikinci denemeye yalnız kalan süre verilir', $i->sureler[0] === 8.0 && $i->sureler[1] < 8.0, true);
$i = $iyIstemci([4 => $iyD(60), 6 => $iyD(7)]);
$eq('istemci: ikisi de başarısız → iki curl numarası da mesajda, yalnız iki deneme', [$iyHata(static fn () => $i->get($iyUrl)), $i->denenen],
    ['Bağlantı hatası (curl 60, www.tcmb.gov.tr). IPv6 denemesi de başarısız (curl 7).', $iyIki]);
$i = $iyIstemci([4 => $iyD(60), 6 => $iyD(0)], []);
$eq('istemci: IPv6 kaydı yok → bugünkü hata, ek deneme yok', [$iyHata(static fn () => $i->get($iyUrl)), $i->denenen], ['Bağlantı hatası (curl 60, www.tcmb.gov.tr).', ['185.98.252.10']]);
foreach ([['::1'], ['fd00::1'], ['2a04:6601:185:98::10', '::ffff:127.0.0.1']] as $v6) {
    $i = $iyIstemci([4 => $iyD(60), 6 => $iyD(0)], $v6);
    $eq('istemci: AAAA özel ağa çıkıyorsa IPv6 denenmez (' . implode(', ', $v6) . ')', [$iyHata(static fn () => $i->get($iyUrl)) !== '', $i->denenen], [true, ['185.98.252.10']]);
}
$i = $iyIstemci([4 => $iyD(0), 6 => $iyD(0)], ['2a04::1'], ['10.0.0.1']);
$eq('istemci: A kaydı özel ağsa hiç istek yapılmaz (IPv6\'ya da geçilmez)', [$iyHata(static fn () => $i->get($iyUrl)) !== '', $i->denenen], [true, []]);
$i = $iyIstemci([4 => $iyD(28, true, 8.0), 6 => $iyD(0)]);
$eq('istemci: istek gönderildikten sonraki zaman aşımı yeniden denenmez (POST iki kez işlenmez)', [$iyHata(static fn () => $i->post($iyUrl, ['a' => 1])) !== '', count($i->denenen)], [true, 1]);
$i = $iyIstemci([4 => $iyD(60), 6 => $iyD(0)]);
$eq('istemci: gönderilmemiş POST IPv6 ile gönderilir', [$i->post($iyUrl, ['a' => 1])->govde, count($i->denenen)], ['tamam', 2]);
$i = $iyIstemci([4 => $iyD(56), 6 => $iyD(0)]);
$eq('istemci: listede olmayan hata (curl 56) yeniden denenmez', [$iyHata(static fn () => $i->get($iyUrl)) !== '', count($i->denenen)], [true, 1]);
$i = $iyIstemci([4 => $iyD(28), 6 => $iyD(0)], ['2a04:6601:185:98::10'], ['185.98.252.10'], 100000);
$eq('istemci: kalan süre yetersizse ikinci deneme yok (toplam sınır aşılmaz)', [$iyHata(static fn () => $i->kisa($iyUrl, 1)) !== '', count($i->denenen)], [true, 1]);

// ---------------------------------------------------------------- 3) TCMB kur istemcisi
$iySaat = 0.0;
$iyCagri = [];
/** @param array<int, array{0:int, 1:float, 2?:bool}> $davranis aile => [curl hata no, süren sn, istek gönderildi mi] */
$iyAl = static function (array $davranis) use (&$iySaat, &$iyCagri): \Closure {
    return static function (array $urls, int $aile, float $sure) use ($davranis, &$iySaat, &$iyCagri): array {
        $iyCagri[] = [$aile, array_keys($urls), $sure];
        [$hata, $gecen] = $davranis[$aile];
        $iySaat += min($gecen, $sure);
        return array_map(static fn () => [$hata === 0 ? 200 : 0, $hata === 0 ? 'IPv' . $aile : '', $hata, $davranis[$aile][2] ?? false], $urls);
    };
};
$iyKur = static function (array $davranis, int $sure = 12, array $urls = [0 => 'a']) use (&$iySaat, &$iyCagri, $iyAl): array {
    $iySaat = 0.0;
    $iyCagri = [];
    $r = TcmbKur::agdanAl($urls, $sure, $iyAl($davranis));
    return [$r[0], array_column($iyCagri, 0), Cache::get('tcmbkur_ipv6_once') === 1];
};
$iyLog = static fn (): array => array_map(static fn (array $s): string => $s['level'] . ' ' . $s['message'],
    array_values(array_filter(Logger::recent(500), static fn (array $s): bool => str_contains($s['message'], 'TCMB kur dosyası alınamadı') && str_contains($s['message'], '2031-01-'))));
try {
    TcmbKur::saatAyarla(static function () use (&$iySaat): float {
        return $iySaat;
    });
    Cache::forget('tcmbkur_ipv6_once');
    $eq('kur: IPv4 çalışıyor → tek deneme', $iyKur([4 => [0, 3.1], 6 => [0, 3.1]]), [[200, 'IPv4', ''], [4], false]);
    $eq('kur: IPv4 sertifika hatası → IPv6 ile alınır, sonraki istek IPv6 ile başlar', $iyKur([4 => [60, 0.2], 6 => [0, 3.2]]), [[200, 'IPv6', ''], [4, 6], true]);
    $eq('kur: tercih varken doğrudan IPv6', $iyKur([4 => [60, 0.2], 6 => [0, 3.2]]), [[200, 'IPv6', ''], [6], true]);
    $eq('kur: tercih edilen IPv6 düşerse IPv4\'e dönülür ve tercih silinir', $iyKur([4 => [0, 0.2], 6 => [7, 0.0]]), [[200, 'IPv4', ''], [6, 4], false]);
    $eq('kur: IPv6\'sı olmayan sunucu → hemen hata, iki neden', $iyKur([4 => [60, 0.2], 6 => [6, 0.0]]), [[0, '', 'IPv4: curl 60, IPv6: curl 6'], [4, 6], false]);
    $eq('kur: IPv4 bağlantı zaman aşımı (5 sn) → bekleme uzamaz, sonraki istek IPv6 ile başlar', [$iyKur([4 => [28, 5.0], 6 => [0, 3.2]]), $iySaat],
        [[[0, '', 'IPv4: curl 28'], [4], true], 5.0]);
    Cache::forget('tcmbkur_ipv6_once');
    $eq('kur: sayfa bütçesinde (2 sn) ikinci deneme yok', [$iyKur([4 => [60, 0.2], 6 => [0, 3.2]], 2)[1], $iySaat], [[4], 0.2]);
    Cache::forget('tcmbkur_ipv6_once');
    $iyKur([4 => [35, 1.0], 6 => [28, 99.0]]);
    $eq('kur: iki deneme birlikte istek sınırını (8 sn) aşmaz', $iySaat, 8.0);
    $eq('kur: gönderilmiş istek yeniden denenmez', $iyKur([4 => [28, 1.0, true], 6 => [0, 3.2]]), [[0, '', 'IPv4: curl 28'], [4], false]);
    $iyCagri = [];
    $r = TcmbKur::agdanAl([3 => 'a', 5 => 'b'], 12, static function (array $u, int $aile, float $s) use (&$iyCagri): array {
        $iyCagri[] = [$aile, array_keys($u)];
        return $aile === 4 ? [3 => [404, '', 0, true], 5 => [0, '', 35, false]] : [5 => [200, 'b6', 0, true]];
    });
    $eq('kur: yalnız düşen gün yeniden istenir, anahtarlar korunur', [$r, $iyCagri], [[3 => [404, '', ''], 5 => [200, 'b6', '']], [[4, [3, 5]], [6, [5]]]]);
    TcmbKur::saatAyarla(null);

    // Günlük: neden yazılır, aynı neden seyreltilir, neden değişince ya da süre dolunca yeniden ERROR
    \App\Core\Cache::clear();
    @unlink(TcmbKur::yedekDosyasi());
    $iyNeden = 'IPv4: curl 60';
    TcmbKur::istemciAyarla(static function (string $url) use (&$iyNeden): array {
        return [0, '', $iyNeden];
    });
    $iyBas = (new DateTimeImmutable('2031-01-15 09:00', new DateTimeZone('Europe/Istanbul')))->getTimestamp();
    $iyOnce = count($iyLog());
    foreach ([[0, 'IPv4: curl 60'], [3600, 'IPv4: curl 60'], [7200, 'IPv4: curl 7'], [TcmbKur::HATA_KAYIT_ARALIGI + 60, 'IPv4: curl 60']] as [$sn, $iyNeden]) {
        TcmbKur::simdiAyarla($iyBas + $sn);
        TcmbKur::gun('2031-01-15');
    }
    $iySatir = array_reverse(array_slice($iyLog(), 0, count($iyLog()) - $iyOnce));
    $eq('kur günlüğü: aynı neden tekrarında INFO, neden değişince ve aralık dolunca ERROR', array_map(static fn (string $s): string => explode(' ', $s)[0], $iySatir), ['ERROR', 'INFO', 'ERROR', 'ERROR']);
    $eq('kur günlüğü: curl hata numarası yazılır (maskelenmez)', str_contains($iySatir[0] ?? '', '"neden":"IPv4: curl 60"'), true);
} finally {
    TcmbKur::saatAyarla(null);
    TcmbKur::istemciAyarla(null);
    TcmbKur::simdiAyarla(null);
    Cache::clear();
}

// Yukarıdaki denemeler sahte istemciyle çalışır; gerçek curl seçeneklerini kaynak metin denetimi korur
foreach (['app/core/guncelleme/Istemci.php', 'app/tools/dovizcevirici/TcmbKur.php'] as $iyDosya) {
    $iyKod = (string) file_get_contents(ROOT_PATH . '/' . $iyDosya);
    $eq('sertifika doğrulaması kapatılmamış: ' . $iyDosya, [
        preg_match_all('/CURLOPT_SSL_VERIFYPEER\s*=>\s*(\w+)/', $iyKod, $iyM) > 0 ? array_values(array_unique($iyM[1])) : [],
        preg_match_all('/CURLOPT_SSL_VERIFYHOST\s*=>\s*(\w+)/', $iyKod, $iyM) > 0 ? array_values(array_unique($iyM[1])) : [],
    ], [['true'], ['2']]);
}
$eq('güvenli istemci: IPv6 adresi köşeli ayraçla sabitlenir', str_contains((string) file_get_contents(ROOT_PATH . '/app/core/guncelleme/Istemci.php'),
    "CURLOPT_RESOLVE => [\$host . ':443:' . (\$v6 ? '[' . \$ip . ']' : \$ip)]"), true);
