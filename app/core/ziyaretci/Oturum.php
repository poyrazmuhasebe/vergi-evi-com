<?php
declare(strict_types=1);

namespace App\Core\Ziyaretci;

/**
 * Ziyaret (oturum) atama motoru — ziyaretçi v2, Z2 dalga 1. Saf PHP; veritabanına doğrudan dokunmaz (yeni ziyaret satırını çağıranın
 * verdiği $yeni geri çağrısı yazar). Hem canlı aktarım (Depo::dosyaAktar; son 30 dakikanın satırlarıyla önceden beslenir) hem geçmiş
 * yeniden hesaplama (Depo::gunuYenidenKur; günün bütün satırları sırayla) AYNI kuralları bu sınıftan kullanır.
 *
 * Kurallar (satırlar zaman sırasıyla; gün sınırı kesindir — tuz gece değişir, ziyaret iki güne bölünür):
 *  1) Aynı günlük kimliğin son isteğinden en çok PENCERE (30 dk) sonra gelen istek o ziyarete devam eder; ANCAK istek dış bir kaynakla
 *     (Referer başka site) geliyor ve bu kaynak ziyaretin giriş kaynağından farklıysa yeni ziyaret başlar (GA/Matomo davranışı:
 *     aynı aramadan açılan ikinci sekme aynı ziyarettir, başka siteden yeniden gelmek yeni ziyarettir).
 *  2) Devam edilemiyorsa ve istek site içi Referer taşıyorsa (IP değişimi: Wi-Fi ↔ mobil ağ), son 30 dk içinde Referer'daki YOLU
 *     görmüş, aynı UA-ailesi, aynı birincil dil ve AYNI iç trafik (ic) değerindeki BAŞKA kimliğin ziyaretine bağlanır (en yeni aday).
 *     Bağlanan kimliğin o gün DAHA ÖNCE HİÇ satırı olmamalıdır (IP değişiminin imzası budur; sekmeyi önceden açmış başka bir kişi
 *     ya da Referer'ı sahteleyen bir kazıyıcı zaten satırı olan bir kimliktir — denetim M1). Canlı aktarımda "o gün görülen kimlikler"
 *     çağırandan ($gorulen) gelir; yeniden hesaplamada motor günün başından beslendiği için kendisi bilir. Puanlamadan sonra kovası
 *     sahibinden farklı çıkan bağlı satırlar Depo::kovaAyir ile ayrı ziyarete ayrılır.
 *  3) Aksi hâlde yeni ziyaret; kanal Cozumleyici::kanal (ilk isteğin kaynağı, motoru, iç Referer'ı ve yolu).
 * Bilinen sınırlar: aynı IP + aynı tarayıcı ailesi + aynı dildeki iki kişi tek kimliktir; gece yarısını aşan ziyaret iki sayılır;
 * geç aktarılan (sırası bozulmuş) kuyruk dosyası satırları yaklaşık atanır.
 */
final class Oturum
{
    public const PENCERE = 1800;

    /** @var array<string, array{t: int, zid: int}> kimlik → son istek */
    private array $son = [];
    /** @var array<int, array{kaynak: string, kanal: string}> */
    private array $ziyaret = [];
    /** @var list<array{t: int, yol: string, aile: string, dil: string, ic: int, k: string, zid: int}> bağlama adayları (zaman sırasıyla) */
    private array $yakin = [];
    /** @var array<string, bool> o gün (motorun gördüğü satırlardan önce) satırı olan kimlikler */
    private array $gorulen = [];

    /**
     * @param list<array{zaman: string, ziyaretci: string, yol: string, aile: string, dil: string, ziyaret_id: int|string}> $onceki zaman sırasıyla
     * @param array<int, array{kaynak: string, kanal: string}> $ziyaretler önceki satırların ziyaret bilgisi
     * @param array<string, bool> $gorulen o gün $onceki'den de önce satırı olan kimlikler (canlı aktarım; bağlama dışı kalırlar)
     */
    public function __construct(array $onceki = [], array $ziyaretler = [], array $gorulen = [])
    {
        $this->ziyaret = $ziyaretler;
        $this->gorulen = $gorulen;
        foreach ($onceki as $r) {
            $this->not($r, strtotime((string) $r['zaman']), (int) $r['ziyaret_id']);
        }
    }

    /** @param array<string, mixed> $r */
    private function not(array $r, int $t, int $zid): void
    {
        $k = (string) $r['ziyaretci'];
        if (!isset($this->son[$k]) || $t >= $this->son[$k]['t']) {
            $this->son[$k] = ['t' => $t, 'zid' => $zid];
        }
        $this->yakin[] = ['t' => $t, 'yol' => (string) $r['yol'], 'aile' => (string) ($r['aile'] ?? ''), 'dil' => (string) ($r['dil'] ?? ''),
            'ic' => (int) ($r['ic'] ?? 0), 'k' => $k, 'zid' => $zid];
        if (count($this->yakin) > 4000) {
            // Bellek sınırı: pencereden eski adayları at
            $sinir = $t - self::PENCERE;
            $this->yakin = array_values(array_filter($this->yakin, static fn (array $a): bool => $a['t'] >= $sinir));
        }
    }

    /**
     * Satırlara ziyaret_id, giris (ziyaretin ilk isteği mi) ve kanal (ziyaretin kanalı) yazar.
     * @param list<array<string, mixed>> $satirlar zaman sırasıyla; zaman, ziyaretci, yol, kaynak, motor, ic_onceki, aile, dil
     * @param callable(array<string, mixed> $ilk, string $kanal): int $yeni yeni ziyaret satırını yazar, kimliğini döndürür
     * @return list<array<string, mixed>>
     */
    public function ata(array $satirlar, callable $yeni): array
    {
        foreach ($satirlar as $i => $r) {
            $t = strtotime((string) $r['zaman']);
            $k = (string) $r['ziyaretci'];
            $kaynak = (string) ($r['kaynak'] ?? '');
            $zid = 0;
            $p = $this->son[$k] ?? null;
            if ($p !== null && $p['zid'] > 0 && $t - $p['t'] <= self::PENCERE && date('Y-m-d', $p['t']) === date('Y-m-d', $t)
                && !($kaynak !== '' && $kaynak !== ($this->ziyaret[$p['zid']]['kaynak'] ?? ''))) {
                $zid = $p['zid'];
            }
            $ic = (string) ($r['ic_onceki'] ?? '');
            if ($zid === 0 && $ic !== '' && $kaynak === '') {
                $zid = $this->bagla($r, $t, $ic);
            }
            if ($zid === 0) {
                $kanal = Cozumleyici::kanal($kaynak, (string) ($r['motor'] ?? ''), $ic, (string) $r['yol']);
                $zid = $yeni($r, $kanal);
                $this->ziyaret[$zid] = ['kaynak' => $kaynak, 'kanal' => $kanal];
                $satirlar[$i]['giris'] = 1;
            } else {
                $satirlar[$i]['giris'] = 0;
            }
            $satirlar[$i]['ziyaret_id'] = $zid;
            $satirlar[$i]['kanal'] = $this->ziyaret[$zid]['kanal'] ?? '';
            $this->not($r, $t, $zid);
        }
        return $satirlar;
    }

    /**
     * İç Referer bağlama: aynı aile + dil + iç trafik değeri, başka kimlik, son 30 dk içinde Referer yolunu görmüş en yeni ziyaret.
     * Kimliğin o gün daha önce satırı varsa bağlanmaz (yeni IP'nin ilk isteği değildir).
     */
    private function bagla(array $r, int $t, string $icYol): int
    {
        $aile = (string) ($r['aile'] ?? '');
        $k = (string) $r['ziyaretci'];
        if ($aile === '' || str_starts_with($aile, 'bot:') || isset($this->son[$k]) || isset($this->gorulen[$k])) {
            return 0;
        }
        $dil = (string) ($r['dil'] ?? '');
        $ic = (int) ($r['ic'] ?? 0);
        $gun = date('Y-m-d', $t);
        for ($i = count($this->yakin) - 1; $i >= 0; $i--) {
            $a = $this->yakin[$i];
            if ($a['t'] > $t) {
                continue;
            }
            if ($t - $a['t'] > self::PENCERE) {
                break;
            }
            if ($a['zid'] > 0 && $a['k'] !== $k && $a['yol'] === $icYol && $a['aile'] === $aile && $a['dil'] === $dil && $a['ic'] === $ic && date('Y-m-d', $a['t']) === $gun) {
                return $a['zid'];
            }
        }
        return 0;
    }
}
