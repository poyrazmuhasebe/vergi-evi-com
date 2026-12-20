<?php
declare(strict_types=1);

namespace App\Core\KurumKontrol;

/**
 * İl il GİB taraması, kaldığı yerden devam ederek. Durum klasörü (Kontrol::klasor()):
 *   durum.json   — koşu kimliği, dönem, kapsam, il listesi, biten iller, istek sayısı, durma nedeni, bitiş
 *   ham/<IL>.json — il başına katmanlar, katman başına birimler, birim başına adres yanıtı (Donusturucu'nun ham biçimi)
 * Her yanıt alındığında dosyaya yazılır: süreç ölürse (sunucu yeniden başladı, zaman aşımı) sonraki koşu aynı yerden sürer.
 * GİB'in durdurma koşulunda (TaramaDurdu) durum dosyasına neden yazılır; bu durumda kendiliğinden yeniden başlanmaz (Kontrol).
 */
final class Tarayici
{
    /** @var callable(string): void */
    private $log;

    public function __construct(private GibIstemci $istemci, private string $klasor, ?callable $log = null)
    {
        $this->log = $log ?? static function (string $s): void {
        };
    }

    public static function oku(string $yol, mixed $varsayilan = null): mixed
    {
        if (!is_file($yol)) {
            return $varsayilan;
        }
        $j = json_decode((string) file_get_contents($yol), true);
        return is_array($j) ? $j : $varsayilan;
    }

    public static function yaz(string $yol, array $veri): void
    {
        $dir = dirname($yol);
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new \RuntimeException('Durum klasörü oluşturulamadı: ' . $dir);
        }
        $gecici = $yol . '.tmp';
        if (@file_put_contents($gecici, json_encode($veri, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE)) === false
            || !@rename($gecici, $yol)) {
            throw new \RuntimeException('Durum dosyası yazılamıyor: ' . $yol);
        }
    }

    public function durumYolu(): string
    {
        return $this->klasor . '/durum.json';
    }

    public function hamYolu(string $il): string
    {
        return $this->klasor . '/ham/' . preg_replace('/[^A-Z0-9_]/', '', $il) . '.json';
    }

    /**
     * Durum dosyasındaki iller taranır (biten iller atlanır). İl listesi yoksa GİB'den alınır ve beklenen 81 ille karşılaştırılır.
     * @param ?list<string> $secili yalnız bu iller (GİB adıyla, ör. BAYBURT)
     * @return array<string, mixed> güncel durum (durdu: ?string)
     */
    public function tara(array $durum, ?array $secili = null): array
    {
        $yaz = function () use (&$durum): void {
            $durum['istek'] = $this->istemci->istekSayisi();
            self::yaz($this->durumYolu(), $durum);
        };
        try {
            if (empty($durum['iller'])) {
                $liste = $this->istemci->ilListesi();
                $beklenen = array_map([Donusturucu::class, 'sade'], \App\Core\KurumRehberi::IL_ADLARI);
                $gelen = array_map(static fn ($x) => Donusturucu::sade($x['ilDisplayName']), $liste);
                sort($beklenen);
                sort($gelen);
                if ($beklenen !== $gelen) {
                    throw new TaramaDurdu('GİB il listesi beklenen 81 ille uyuşmuyor (' . count($liste) . ' il); biçim değişmiş olabilir');
                }
                usort($liste, static fn ($a, $b) => strcmp($a['ilkod'], $b['ilkod']));
                $durum['iller'] = $liste;
                $yaz();
            }
            foreach ($durum['iller'] as $il) {
                $ad = (string) $il['il'];
                if (in_array($ad, (array) $durum['biten'], true) || ($secili !== null && !in_array($ad, $secili, true))) {
                    continue;
                }
                $durum['simdiki'] = $ad;
                $yol = $this->hamYolu($ad);
                $d = self::oku($yol) ?? ['il' => $il, 'katmanlar' => null, 'birimler' => [], 'adresler' => []];
                if ($d['katmanlar'] === null) {
                    $d['katmanlar'] = $this->istemci->katmanlar($ad);
                    self::yaz($yol, $d);
                    $yaz();
                }
                foreach ($d['katmanlar'] as $k) {
                    if (array_key_exists($k, (array) $d['birimler'])) {
                        continue;
                    }
                    $d['birimler'][$k] = $this->istemci->birimler($ad, $k);
                    self::yaz($yol, $d);
                    $yaz();
                }
                foreach ($d['birimler'] as $k => $liste) {
                    foreach ($liste as $bi) {
                        $bad = (string) $bi['vdUzunAdi'];
                        if (isset($d['adresler'][$bad])) {
                            if (!in_array($k, $d['adresler'][$bad]['katmanlar'], true)) {
                                $d['adresler'][$bad]['katmanlar'][] = $k;
                                self::yaz($yol, $d);
                            }
                            continue;
                        }
                        $d['adresler'][$bad] = ['katmanlar' => [$k], 'birim' => $bi, 'yanit' => $this->istemci->adres($ad, $bad)];
                        self::yaz($yol, $d);
                        $yaz();
                    }
                }
                $d['bitis'] = date('Y-m-d H:i:s');
                self::yaz($yol, $d);
                $durum['biten'][] = $ad;
                $yaz();
                ($this->log)("{$ad}: " . count($d['adresler']) . ' birim; toplam istek ' . $this->istemci->istekSayisi());
            }
            $durum['simdiki'] = null;
        } catch (TaramaDurdu $e) {
            $durum['durdu'] = $e->getMessage();
            ($this->log)('DURDU: ' . $e->getMessage());
        }
        $yaz();
        return $durum;
    }
}
