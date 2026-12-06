<?php
declare(strict_types=1);

namespace App\Core\Guncelleme;

/**
 * Doğrulanmış değişiklikleri parametre deposuna yazar (Depo: ParamsController ile aynı tablolar/doğrulama) ve geri alır.
 * Tüm yazımlar TEK veritabanı işleminde yapılır; herhangi bir hata → hiçbir şey değişmez. Her yazım için geri alma bilgisi
 * (hedef, önceki ham değer, yazılan ham değer) döner; Yonetici bunu guncelleme_gecmis'e kaydeder.
 * Geri alma yalnız hedefteki değer hâlâ yazdığımız değerse yapılır (arada elle değiştirildiyse 409, hiçbir şey değişmez).
 * Tablo satırları bugün yürürlükteki kopyaya yazılır; aynı tablonun İLERİ TARİHLİ dönem kopyalarına da (taslak/yayında) yalnız orada
 * bulunmayan satırlar eklenir — yoksa o dönem başlayınca eklenen aylar kaybolurdu. Her kopya ayrı yazımdır (geri al hepsini döndürür).
 * Takvim değişikliği (tur takvim, OG v2 T3): takvim kaydının tarih/açıklama/kaynak alanları yazılır (Depo takvim hedefi); geri alma
 * aynı kuralla (kayıt arada panelden değiştiyse 409). Önbellek temizliği takvim önbelleğini de siler (Cache::clear).
 */
final class Uygulayici
{
    public function __construct(private Depo $depo, private ?string $bugun = null)
    {
    }

    /**
     * @param array<int, array<string, mixed>> $degisiklikler Dogrulayici'dan geçmiş, uygulanacak değişiklikler
     * @return array<int, array{hedef: array, onceki: ?string, sonraki: ?string}> yazımlar
     */
    public function uygula(array $degisiklikler): array
    {
        if ($degisiklikler === []) {
            return [];
        }
        $plan = []; // hedef anahtarı => [hedef, yeni ham değer üretici girdileri]
        foreach ($degisiklikler as $d) {
            if ($d['tur'] === 'takvim') {
                $h = Depo::takvimHedefi((int) $d['anahtar']);
                $plan[self::hk($h)] = ['hedef' => $h, 'takvim' => (array) $d['deger']];
            } elseif ($d['tur'] === 'deger') {
                $h = Depo::degerHedefi($d['param'], (string) $d['valid_from']);
                $plan[self::hk($h)] = ['hedef' => $h, 'deger' => $this->depo->normallestir($d['param'], (string) $d['yeni'])];
            } else {
                $h = $this->depo->tabloHedefi($d['param'], $this->bugun);
                $plan[self::hk($h)] ??= ['hedef' => $h, 'satirlar' => []];
                $plan[self::hk($h)]['satirlar'][(string) $d['anahtar']] = $d['deger'];
                foreach ($this->depo->ileriTabloHedefleri($d['param'], $this->bugun) as $ih) {
                    $plan[self::hk($ih)] ??= ['hedef' => $ih, 'satirlar' => [], 'yalniz_eksik' => true];
                    $plan[self::hk($ih)]['satirlar'][(string) $d['anahtar']] = $d['deger'];
                }
            }
        }
        $db = $this->depo->db();
        $yazimlar = $db->transaction(function () use ($plan): array {
            $out = [];
            foreach ($plan as $p) {
                $onceki = $this->depo->oku($p['hedef']);
                if (isset($p['takvim'])) {
                    if ($onceki === null) {
                        throw new GuncellemeHatasi('Takvim kaydı bulunamadı: #' . (int) $p['hedef']['id'], 422);
                    }
                    $o = (array) json_decode($onceki, true);
                    $yeni = Depo::takvimMetni((string) ($p['takvim']['tarih'] ?? ''), (string) ($p['takvim']['aciklama'] ?? $o['aciklama'] ?? ''),
                        (string) ($p['takvim']['kaynak'] ?? $o['kaynak'] ?? ''));
                    if (($h = Depo::takvimBicimHatasi($yeni)) !== null) {
                        throw new GuncellemeHatasi('Takvim kaydı #' . (int) $p['hedef']['id'] . ': ' . $h, 422);
                    }
                    if ($onceki !== $yeni) {
                        $this->depo->yaz($p['hedef'], $yeni);
                        $out[] = ['hedef' => $p['hedef'], 'onceki' => $onceki, 'sonraki' => $yeni];
                    }
                    continue;
                }
                if (isset($p['satirlar'])) {
                    if ($onceki === null) {
                        throw new GuncellemeHatasi($p['hedef']['skey'] . ': mevcut tablo bulunamadı.', 422);
                    }
                    $satirlar = $p['satirlar'];
                    if (!empty($p['yalniz_eksik'])) {
                        [$t, $liste] = Tablo::coz($onceki);
                        $satirlar = array_diff_key($satirlar, Tablo::harita($t, $liste));
                        if ($satirlar === []) {
                            continue;
                        }
                    }
                    try {
                        $yeni = Tablo::uygula($onceki, $satirlar);
                    } catch (GuncellemeHatasi $e) {
                        throw new GuncellemeHatasi(isset($p['yalniz_eksik']) ? $this->depo->etiket($p['hedef']['skey']) . ' (' . tr_date((string) $p['hedef']['valid_from'])
                            . ' tarihli dönem kopyası): ' . $e->getMessage() : $e->getMessage(), 422);
                    }
                } else {
                    $yeni = $p['deger'];
                }
                if (($h = $this->depo->bicimHatasi($p['hedef']['skey'], $yeni)) !== null) {
                    throw new GuncellemeHatasi($this->depo->etiket($p['hedef']['skey']) . ': ' . $h, 422);
                }
                if ($onceki === $yeni) {
                    continue;
                }
                $this->depo->yaz($p['hedef'], $yeni);
                $out[] = ['hedef' => $p['hedef'], 'onceki' => $onceki, 'sonraki' => $yeni];
            }
            return $out;
        });
        Depo::onbellekTemizle();
        return $yazimlar;
    }

    /**
     * Yazımları ters sırada geri alır.
     * @param array<int, array{hedef: array, onceki: ?string, sonraki: ?string}> $yazimlar
     */
    public function geriAl(array $yazimlar): void
    {
        $this->depo->db()->transaction(function () use ($yazimlar): void {
            foreach (array_reverse($yazimlar) as $y) {
                $simdi = $this->depo->oku($y['hedef']);
                if ($simdi !== $y['sonraki']) {
                    if ($y['hedef']['tablo'] === 'takvim') {
                        throw new GuncellemeHatasi('Takvim kaydı #' . (int) $y['hedef']['id'] . ' bu güncellemeden sonra değiştirilmiş; geri alma yapılmadı. Kaydı Beyanname takvimi ekranından düzeltin.', 409);
                    }
                    throw new GuncellemeHatasi($this->depo->etiket($y['hedef']['skey']) . ' bu güncellemeden sonra değiştirilmiş; geri alma yapılmadı. Değeri Parametre dönemleri ekranından düzeltin.', 409);
                }
                $this->depo->yaz($y['hedef'], $y['onceki']);
            }
        });
        Depo::onbellekTemizle();
    }

    private static function hk(array $h): string
    {
        return $h['tablo'] . '|' . $h['skey'] . '|' . ($h['valid_from'] ?? '');
    }
}
