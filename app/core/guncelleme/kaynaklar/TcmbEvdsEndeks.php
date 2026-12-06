<?php
declare(strict_types=1);

namespace App\Core\Guncelleme\Kaynaklar;

use App\Core\Config;
use App\Core\Guncelleme\Istemci;
use App\Core\Guncelleme\IstemciHatasi;
use App\Core\Guncelleme\Kaynak;
use App\Core\Guncelleme\Sonuc;
use App\Core\Guncelleme\Tablo;
use App\Core\Settings;
use App\Core\Tax;

/**
 * TÜFE (2025=100) ve Yİ-ÜFE (2003=100) aylık endeks düzeyleri → enflasyon_tufe_tablosu, yiufe_tablosu {"YYYY-AA": endeks}.
 *
 * Kaynak: TCMB EVDS resmî web servisi (belgelenmiş uç): GET https://evds3.tcmb.gov.tr/igmevdsms-dis/series=A-B&startDate=GG-AA-YYYY
 * &endDate=GG-AA-YYYY&type=json, API anahtarı İSTEK BAŞLIĞINDA "key". Seriler: TP.TUKFIY2025.GENEL, TP.TUFE1YI.T1.
 * Belgesiz iç uçlar (ör. /igmevdsms-dis/fe) KULLANILMAZ.
 * Anahtar: Site Ayarları `evds_api_anahtari` (yoksa config `evds_api_anahtari`). Anahtar ASLA mesaja/günlüğe/geçmişe yazılmaz.
 * Anahtar boşsa: TÜİK bülten listesine bakar; tablolar güncelse "güncel", yeni ay yayımlanıp tabloda yoksa ya da liste okunamazsa
 * eksik/hata (Y1: asla yanıltıcı "güncel" değil). PASİF (0080): anahtarsız asıl yol TuikEndeks.
 *
 * Doğrulama: tablonun son 12 ayı EVDS ile (2 ondalık) aynı olmalı (aksi halde farklı satırlar + yeni satırlar ÖNERİ); yeni ay =
 * son ay + 1 (Dogrulayici), aylık değişim −%5…+%15 (aralık). Otomatik uygulama için ÇAPRAZ DENETİM şart: TÜİK bültenindeki
 * "bir önceki aya göre" oranı (±0,01) ya da TÜFE için kira_artis_tablosu'ndaki on iki aylık ortalama oranı (±0,01) tutmalı.
 * Bültendeki yüzdeden endeks TÜRETİLMEZ.
 */
final class TcmbEvdsEndeks implements Kaynak
{
    public const URL = 'https://evds3.tcmb.gov.tr/igmevdsms-dis/';
    public const AYAR = 'evds_api_anahtari';
    /** param => [EVDS seri kodu, yanıt alanı, TÜİK bülten başlığı] */
    public const SERILER = [
        'enflasyon_tufe_tablosu' => ['TP.TUKFIY2025.GENEL', 'TP_TUKFIY2025_GENEL', TuikBulten::TUFE],
        'yiufe_tablosu' => ['TP.TUFE1YI.T1', 'TP_TUFE1YI_T1', TuikBulten::YIUFE],
    ];
    public const KIRA = 'kira_artis_tablosu';
    /** TÜİK çapraz denetimi yalnız EVDS isteğinden sonra bu kadar süre kaldıysa yapılır (kaynak başına ≤ 10 sn). */
    private const CAPRAZ_SURE = 4.0;

    /** @param (\Closure(): string)|null $anahtar testler için anahtar sağlayıcı */
    public function __construct(private ?\Closure $anahtar = null)
    {
    }

    public function kod(): string
    {
        return 'tcmb_evds_endeks';
    }

    public function ad(): string
    {
        return 'TÜFE ve Yİ-ÜFE endeksleri (TCMB EVDS)';
    }

    public function aciklama(): string
    {
        return 'TCMB EVDS servisinden TÜFE ve Yİ-ÜFE aylık endekslerini okur ve endeks tablolarına yeni ayı ekler; TÜİK bülteniyle çapraz denetler. EVDS API anahtarı gerekir (ücretsiz). Kullanılmıyor (pasif, kullanıcı kararı 05.12.2026): endeksleri anahtarsız "TÜFE ve Yİ-ÜFE endeksleri (TÜİK)" kaynağı alır; bu kaynak geri dönüş seçeneği olarak duruyor.';
    }

    public function kategori(): string
    {
        return 'Endeks';
    }

    public function siklik(): string
    {
        return 'aylık';
    }

    public function kaynakUrl(): string
    {
        return 'https://evds3.tcmb.gov.tr/';
    }

    public function parametreler(): array
    {
        return array_keys(self::SERILER);
    }

    public function araclar(): array
    {
        return ['enflasyon-hesaplama', 'deger-artis-kazanci-hesaplama', 'finansal-oran-analizi'];
    }

    public function otomatikUygunMu(): bool
    {
        return true;
    }

    /** API anahtarı (boş olabilir). Değer yalnız istek başlığına konur. */
    private function anahtar(): string
    {
        if ($this->anahtar !== null) {
            return trim((string) ($this->anahtar)());
        }
        // Panelde şifreli saklanan değer (App\Core\Guncelleme\GizliAyar; açık değer veritabanında yok), yoksa config.php
        $k = trim(\App\Core\Guncelleme\GizliAyar::oku(self::AYAR));
        return $k !== '' ? $k : trim((string) Config::get(self::AYAR, ''));
    }

    public function sorgula(Istemci $http): Sonuc
    {
        $tablolar = [];
        foreach (array_keys(self::SERILER) as $p) {
            $t = json_decode(Tax::get($p), true);
            $tablolar[$p] = is_array($t) ? $t : [];
        }
        $anahtar = $this->anahtar();
        if ($anahtar === '') {
            return self::anahtarsiz($http, $tablolar);
        }
        if (!preg_match('/^[A-Za-z0-9_-]{5,100}$/', $anahtar)) {
            return Sonuc::hata('EVDS API anahtarı geçersiz biçimde; panelden yeniden girin.');
        }
        $t0 = microtime(true);
        try {
            $evds = Istemci::json($http->get(self::adres(date('Y-m-d')), ['key' => $anahtar]));
        } catch (IstemciHatasi $e) {
            // İstemci mesajı başlık içermez; yine de anahtar geçebilecek hiçbir metin eklenmez.
            if (preg_match('/HTTP (401|403)\b/', $e->getMessage())) {
                return Sonuc::hata('EVDS isteği reddedildi (yetki); API anahtarını panelden denetleyin.');
            }
            throw new IstemciHatasi(str_replace($anahtar, '***', $e->getMessage()));
        }
        $bultenler = [];
        if (microtime(true) - $t0 < self::CAPRAZ_SURE) {
            try {
                $liste = TuikBulten::liste($http);
                foreach (self::SERILER as $p => [, , $baslik]) {
                    if (microtime(true) - $t0 < self::CAPRAZ_SURE + 2) {
                        $bultenler[$p] = TuikBulten::sonBulten($http, $baslik, $liste);
                    }
                }
            } catch (IstemciHatasi) {
                // çapraz denetim yapılamadı → değişiklikler öneri olur
            }
        }
        $kira = json_decode(Tax::get(self::KIRA), true);
        return self::coz($evds, $tablolar, is_array($kira) ? $kira : [], $bultenler);
    }

    /** EVDS istek adresi (son ~25 ay). Anahtar adreste YOK (başlıkta). */
    public static function adres(string $bugun): string
    {
        $bas = (new \DateTimeImmutable($bugun))->modify('first day of this month')->modify('-25 months')->format('d-m-Y');
        $son = (new \DateTimeImmutable($bugun))->format('d-m-Y');
        $seri = implode('-', array_column(self::SERILER, 0));
        return self::URL . 'series=' . $seri . '&startDate=' . $bas . '&endDate=' . $son . '&type=json';
    }

    /**
     * Anahtar yokken: TÜİK bültenlerinden yayımlanmış son ayı bulup tabloyla karşılaştırır (değişiklik üretmez).
     * Y1 (og-v2-mimari): yeni ay yayımlanmış ama tabloda yoksa ya da TÜİK listesi okunamadıysa sonuç ASLA "güncel" değildir —
     * 'eksik' (Sonuc destekliyorsa) ya da hata döner; yalnız tablolar bültenlerle aynı aydaysa "güncel". Anahtarsız asıl yol
     * tuik_endeks kaynağıdır (bu kaynak 0080 ile pasif).
     * @param array<string, array> $tablolar
     */
    public static function anahtarsiz(Istemci $http, array $tablolar): Sonuc
    {
        $mesaj = 'EVDS API anahtarı girilmemiş; endeksler bu kaynakla alınamıyor (anahtarsız yol: "TÜFE ve Yİ-ÜFE endeksleri (TÜİK)" kaynağı).';
        $yeni = [];
        $bilinmeyen = [];
        try {
            $liste = TuikBulten::liste($http);
            foreach (self::SERILER as $p => [, , $baslik]) {
                $ad = $p === 'yiufe_tablosu' ? 'Yİ-ÜFE' : 'TÜFE';
                $b = TuikBulten::sonBulten($http, $baslik, $liste);
                $ay = $b === null ? null : TuikBulten::ay($b, $baslik);
                $son = $tablolar[$p] === [] ? '' : (string) max(array_map('strval', array_keys($tablolar[$p])));
                if ($ay === null) {
                    $bilinmeyen[] = $ad;
                } elseif (strcmp($ay, $son) > 0) {
                    $yeni[] = $ad . ' ' . TuikBulten::ayAdi($ay) . ' (tabloda son: ' . ($son === '' ? '—' : $son) . ')';
                }
            }
        } catch (IstemciHatasi) {
            return TuikEndeks::eksik($mesaj . ' TÜİK bülten listesi de okunamadı; yeni ayın yayımlanıp yayımlanmadığı bilinmiyor.');
        }
        if ($yeni !== []) {
            return TuikEndeks::eksik($mesaj . ' Yeni ay yayımlandı ama tabloda yok: ' . implode('; ', $yeni) . ' — endeksi elle girin ya da TÜİK kaynağını çalıştırın.');
        }
        if ($bilinmeyen !== []) {
            return TuikEndeks::eksik($mesaj . ' TÜİK bülteni okunamadı: ' . implode(', ', $bilinmeyen) . '.');
        }
        return Sonuc::guncel($mesaj . ' TÜİK bültenlerine göre tablolar güncel.');
    }

    /**
     * EVDS yanıtını değişikliklere çevirir (ağsız).
     * @param array<string, mixed> $evds EVDS JSON (items[])
     * @param array<string, array> $tablolar param => mevcut tablo
     * @param array<string, array> $kira kira_artis_tablosu
     * @param array<string, array|null> $bultenler param => son TÜİK bülteni (yoksa null)
     */
    public static function coz(array $evds, array $tablolar, array $kira = [], array $bultenler = []): Sonuc
    {
        $items = $evds['items'] ?? null;
        if (!is_array($items) || $items === []) {
            return Sonuc::hata('EVDS yanıtı beklenen biçimde değil (items yok).');
        }
        $degs = [];
        $notlar = [];
        foreach (self::SERILER as $p => [$seri, $alan, $baslik]) {
            $veri = [];
            foreach ($items as $it) {
                if (!is_array($it)) {
                    continue;
                }
                $ay = self::ay((string) ($it['Tarih'] ?? ''));
                $v = $it[$alan] ?? null;
                if ($ay === null || $v === null || $v === '') {
                    continue;
                }
                if (!is_numeric($v) || (float) $v <= 0) {
                    return Sonuc::hata('EVDS ' . $seri . ' ' . $ay . ' değeri sayı değil.');
                }
                $veri[$ay] = round((float) $v, 2);
            }
            if ($veri === []) {
                return Sonuc::hata('EVDS yanıtında ' . $seri . ' verisi yok.');
            }
            ksort($veri, SORT_STRING);
            $tablo = $tablolar[$p] ?? [];
            if ($tablo === []) {
                return Sonuc::hata($p . ': mevcut tablo boş; otomatik güncelleme yapılamaz.');
            }
            $son = (string) max(array_map('strval', array_keys($tablo)));
            $esik = self::ayEkle($son, -11);
            $ihlal = [];
            $yeniler = [];
            foreach ($veri as $ay => $v) {
                if ($ay < $esik) {
                    continue;
                }
                if ($ay <= $son) {
                    if (!array_key_exists($ay, $tablo) || !Tablo::esit($tablo[$ay], $v)) {
                        $ihlal[] = $ay;
                        $d = Sonuc::tabloSatiri($p, $ay, $v, 'EVDS ' . $seri . ' (mevcut değer farklı)', false);
                        $d['neden'] = 'Tablodaki geçmiş değer EVDS ile uyuşmuyor.';
                        $degs[] = $d;
                    }
                    continue;
                }
                $yeniler[$ay] = $v;
            }
            $tum = $tablo;
            foreach ($yeniler as $ay => $v) {
                $tum[$ay] = $v;
            }
            $bulten = $bultenler[$p] ?? null;
            $bultenAy = is_array($bulten) ? TuikBulten::ay($bulten, $baslik) : null;
            $bultenAylik = $bultenAy !== null ? (TuikBulten::tablo($bulten)[TuikBulten::AYLIK] ?? null) : null;
            foreach ($yeniler as $ay => $v) {
                $onceki = $tum[self::ayEkle($ay, -1)] ?? null;
                $neden = [];
                $teyit = false;
                if ($onceki !== null && $bultenAy === $ay && $bultenAylik !== null) {
                    $hesap = ($v / (float) $onceki - 1) * 100;
                    if (abs($hesap - $bultenAylik) <= 0.011) {
                        $teyit = true;
                    } else {
                        $neden[] = 'TÜİK bülteninin aylık değişimi (' . Sonuc::sayi($bultenAylik) . ') endeksle (' . Sonuc::sayi(round($hesap, 2)) . ') uyuşmuyor.';
                    }
                }
                if ($p === 'enflasyon_tufe_tablosu' && isset($kira[$ay][0]) && is_numeric($kira[$ay][0])) {
                    $ort = self::ortalamaDegisim($tum, $ay);
                    if ($ort !== null && abs($ort - (float) $kira[$ay][0]) <= 0.011) {
                        $teyit = true;
                    } elseif ($ort !== null) {
                        $neden[] = 'Kira tablosundaki 12 aylık ortalama oran (' . Sonuc::sayi((float) $kira[$ay][0]) . ') endekslerle (' . Sonuc::sayi(round($ort, 2)) . ') uyuşmuyor.';
                    }
                }
                if (!$teyit && $neden === []) {
                    $neden[] = 'TÜİK bülteniyle çapraz denetim yapılamadı.';
                }
                if ($ihlal !== []) {
                    $neden[] = 'Süreklilik bozuk: ' . implode(', ', array_slice($ihlal, 0, 3)) . ' EVDS ile uyuşmuyor.';
                }
                $aralik = $onceki !== null ? [round((float) $onceki * 0.95, 2), round((float) $onceki * 1.15, 2)] : null;
                $d = Sonuc::tabloSatiri($p, $ay, $v, 'EVDS ' . $seri . ', ' . TuikBulten::ayAdi($ay), $neden === [], $aralik);
                $d['neden'] = implode(' ', $neden);
                $degs[] = $d;
            }
            $notlar[] = ($p === 'yiufe_tablosu' ? 'Yİ-ÜFE' : 'TÜFE') . ' EVDS son ay: ' . (string) array_key_last($veri) . '.';
        }
        return Sonuc::veriler($degs, implode(' ', $notlar));
    }

    /** EVDS "Tarih": "2026-10" | "2026-1" | "01-10-2026" → "2026-10". */
    public static function ay(string $t): ?string
    {
        $t = trim($t);
        if (preg_match('/^(\d{4})-(\d{1,2})$/', $t, $m)) {
            [$y, $a] = [(int) $m[1], (int) $m[2]];
        } elseif (preg_match('/^\d{1,2}-(\d{1,2})-(\d{4})$/', $t, $m)) {
            [$y, $a] = [(int) $m[2], (int) $m[1]];
        } else {
            return null;
        }
        return $a >= 1 && $a <= 12 ? sprintf('%04d-%02d', $y, $a) : null;
    }

    private static function ayEkle(string $ay, int $n): string
    {
        return (new \DateTimeImmutable($ay . '-01'))->modify(($n >= 0 ? '+' : '') . $n . ' months')->format('Y-m');
    }

    /** On iki aylık ortalamalara göre değişim (%), 24 ay endeks gerekir. */
    private static function ortalamaDegisim(array $t, string $ay): ?float
    {
        $s1 = $s0 = 0.0;
        for ($i = 0; $i < 12; $i++) {
            $a = $t[self::ayEkle($ay, -$i)] ?? null;
            $b = $t[self::ayEkle($ay, -$i - 12)] ?? null;
            if (!is_numeric($a) || !is_numeric($b)) {
                return null;
            }
            $s1 += (float) $a;
            $s0 += (float) $b;
        }
        return $s0 > 0 ? ($s1 / $s0 - 1) * 100 : null;
    }
}
