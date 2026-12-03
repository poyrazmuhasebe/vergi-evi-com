<?php
declare(strict_types=1);

namespace App\Core\Guncelleme\Kaynaklar;

use App\Core\Guncelleme\Depo;
use App\Core\Guncelleme\Istemci;
use App\Core\Guncelleme\Kaynak;
use App\Core\Guncelleme\Sonuc;
use App\Core\Tax;

/**
 * Emekli zammı / memur zammı 6 aylık TÜFE değişimi (emeklizam_tufe_YYYY_1|2, memurzam_enflasyon_YYYY_1|2).
 *
 * İLK YARI (_1, Ocak–Haziran): TÜİK "Haziran YYYY" TÜFE bülteninin "Bir önceki yılın Aralık ayına göre değişim oranı" (tablo + özet
 * cümlesi). En güncel bülten Haziran değilse Haziran bülteni previousPresses listesinden bulunur (yalnız anahtar boşsa istenir).
 * Tablo ile cümle aynı ve (varsa) enflasyon_tufe_tablosu'ndan hesaplanan Haziran/Aralık oranıyla tutarlıysa güvenli → otomatik.
 * Yürürlük (valid_from) = Haziran bülteninin yayım tarihi. Değer YALNIZ var olan anahtara yazılır; yılın anahtarı tanımlı değilse
 * yeni parametre yaratılmaz, mesajda öneri olarak bildirilir (anahtar adları yıla bağlı; geliştirici meta.php'ye ekler).
 * İKİNCİ YARI (_2, Temmuz–Aralık): TÜİK ilan etmez, Aralık/Haziran endeksinden TÜRETİLİR → her zaman ÖNERİ (onay bekler).
 * Endeksler enflasyon_tufe_tablosu'ndan okunur (EVDS kaynağı doldurur); Aralık yoksa üretilmez.
 */
final class TuikZamOrani implements Kaynak
{
    public const ILK_YIL = 2026;
    public const ONEKLER = ['emeklizam_tufe_', 'memurzam_enflasyon_'];
    public const TUFE_TABLOSU = 'enflasyon_tufe_tablosu';
    private const ARALIK = [-20.0, 100.0];

    public function kod(): string
    {
        return 'tuik_emekli_memur_zam';
    }

    public function ad(): string
    {
        return 'Emekli ve memur zammı (6 aylık TÜFE değişimi)';
    }

    public function aciklama(): string
    {
        return 'Haziran TÜFE bülteninden Ocak–Haziran dönemi değişimini (Aralık ayına göre) okur ve emekli/memur zammı parametresine yazar. Temmuz–Aralık oranı endeks tablosundan türetilir ve yalnız öneri olarak sunulur.';
    }

    public function kategori(): string
    {
        return 'Bordro';
    }

    public function siklik(): string
    {
        return '6 aylık';
    }

    public function kaynakUrl(): string
    {
        return 'https://veriportali.tuik.gov.tr/';
    }

    public function parametreler(): array
    {
        $out = [];
        for ($y = self::ILK_YIL; $y <= (int) date('Y') + 1; $y++) {
            foreach (self::ONEKLER as $o) {
                $out[] = $o . $y . '_1';
                $out[] = $o . $y . '_2';
            }
        }
        return $out;
    }

    public function araclar(): array
    {
        return ['emekli-zammi-hesaplama', 'memur-maas-zammi-hesaplama'];
    }

    public function otomatikUygunMu(): bool
    {
        return true;
    }

    public function sorgula(Istemci $http): Sonuc
    {
        $son = TuikBulten::sonBulten($http, TuikBulten::TUFE);
        $ay = $son === null ? null : TuikBulten::ay($son, TuikBulten::TUFE);
        if ($son === null || $ay === null) {
            return Sonuc::hata('TÜİK bülten listesinde güncel "' . TuikBulten::TUFE . '" bülteni okunamadı.');
        }
        [$y1, $y2] = self::yillar($ay);
        $depo = new Depo();
        $durum = [];
        foreach ([$y1 . '_1', $y2 . '_2'] as $ek) {
            foreach (self::ONEKLER as $o) {
                $k = $o . $ek;
                $durum[$k] = $depo->tanim($k) === null ? null : trim(Tax::get($k));
            }
        }
        $haziran = null;
        $bos1 = array_filter(self::ONEKLER, static fn ($o) => ($durum[$o . $y1 . '_1'] ?? null) === '');
        if (substr($ay, 5) === '06') {
            $haziran = $son;
        } elseif ($bos1 !== []) {
            $id = TuikBulten::oncekiId($son, TuikBulten::TUFE, $y1 . '-06');
            if ($id === null) {
                return Sonuc::hata('Haziran ' . $y1 . ' TÜFE bülteni TÜİK listesinde bulunamadı.');
            }
            $haziran = TuikBulten::bulten($http, $id);
        }
        $tufe = json_decode(Tax::get(self::TUFE_TABLOSU), true);
        return self::coz($son, $haziran, $durum, is_array($tufe) ? $tufe : []);
    }

    /** @return array{0: int, 1: int} [son Haziran'ın yılı, son Aralık'ın yılı] */
    public static function yillar(string $ay): array
    {
        $y = (int) substr($ay, 0, 4);
        $a = (int) substr($ay, 5, 2);
        return [$a >= 6 ? $y : $y - 1, $a === 12 ? $y : $y - 1];
    }

    /**
     * Ağsız çözümleme.
     * @param array<string, mixed> $son en güncel TÜFE bülteni
     * @param array<string, mixed>|null $haziran Haziran bülteni (gerekmediyse null)
     * @param array<string, string|null> $durum anahtar => mevcut değer ('' boş, null = anahtar tanımlı değil)
     * @param array<string, float|int> $tufe enflasyon_tufe_tablosu
     */
    public static function coz(array $son, ?array $haziran, array $durum, array $tufe): Sonuc
    {
        $ay = TuikBulten::ay($son, TuikBulten::TUFE);
        if ($ay === null) {
            return Sonuc::hata('TÜİK bülteninin dönemi okunamadı.');
        }
        [$y1, $y2] = self::yillar($ay);
        $degs = [];
        $notlar = ['Son TÜFE bülteni: ' . TuikBulten::ayAdi($ay) . '.'];
        $eksik = [];

        // ---- İlk yarı (_1)
        $anahtar1 = array_map(static fn ($o) => $o . $y1 . '_1', self::ONEKLER);
        $var1 = array_values(array_filter($anahtar1, static fn ($k) => ($durum[$k] ?? null) !== null));
        if ($y1 >= self::ILK_YIL) {
            array_push($eksik, ...array_diff($anahtar1, $var1));
        }
        if ($var1 !== [] && $haziran !== null) {
            if (TuikBulten::ay($haziran, TuikBulten::TUFE) !== $y1 . '-06' || ($tarih = TuikBulten::tarih($haziran)) === null) {
                return Sonuc::hata('Haziran ' . $y1 . ' TÜFE bülteninin dönemi/tarihi okunamadı.');
            }
            $tablo = TuikBulten::tablo($haziran)[TuikBulten::ARALIK] ?? null;
            $cumle = TuikBulten::cumle($haziran, 'bir önceki yılın Aralık ayına göre');
            if ($tablo === null && $cumle === null) {
                return Sonuc::hata('Haziran ' . $y1 . ' bülteninde Aralık ayına göre değişim oranı bulunamadı.');
            }
            $oran = $tablo ?? $cumle;
            $neden = [];
            if ($tablo === null || $cumle === null) {
                $neden[] = 'Değer yalnız bir yerden okunabildi.';
            } elseif (abs($tablo - $cumle) > 0.0001) {
                $neden[] = 'Tablo (' . Sonuc::sayi($tablo) . ') ile metin (' . Sonuc::sayi($cumle) . ') farklı.';
            }
            $h = self::oran($tufe, ($y1 - 1) . '-12', $y1 . '-06');
            if ($h !== null && abs($h - $oran) > 0.011) {
                $neden[] = 'TÜFE endeks tablosundan hesaplanan oran (' . Sonuc::sayi(round($h, 2)) . ') farklı.';
            }
            foreach ($var1 as $k) {
                $n = $neden;
                if ($durum[$k] !== '' && is_numeric($durum[$k]) && abs((float) $durum[$k] - $oran) > 0.0001) {
                    $n[] = 'Mevcut değer (' . $durum[$k] . ') farklı.';
                }
                $d = Sonuc::deger($k, Sonuc::sayi($oran), $tarih, 'TÜİK TÜFE bülteni, Haziran ' . $y1 . ' (yayım ' . $tarih . '): bir önceki yılın Aralık ayına göre', $n === [], self::ARALIK);
                $d['neden'] = implode(' ', $n);
                $degs[] = $d;
            }
        }

        // ---- İkinci yarı (_2): türetilmiş → yalnız öneri
        $anahtar2 = array_map(static fn ($o) => $o . $y2 . '_2', self::ONEKLER);
        $bos2 = array_values(array_filter($anahtar2, static fn ($k) => ($durum[$k] ?? null) === ''));
        if ($y2 >= self::ILK_YIL) {
            array_push($eksik, ...array_filter($anahtar2, static fn ($k) => !array_key_exists($k, $durum) || $durum[$k] === null));
        }
        if ($bos2 !== []) {
            $h = self::oran($tufe, $y2 . '-06', $y2 . '-12');
            if ($h === null) {
                $notlar[] = 'Temmuz–Aralık ' . $y2 . ' oranı için TÜFE tablosunda Haziran/Aralık ' . $y2 . ' endeksi yok (EVDS kaynağı ya da elle giriş bekleniyor).';
            } else {
                $vf = $ay === $y2 . '-12' && ($t = TuikBulten::tarih($son)) !== null ? $t : ($y2 + 1) . '-01-01';
                foreach ($bos2 as $k) {
                    $d = Sonuc::deger($k, Sonuc::sayi(round($h, 2)), $vf, 'TÜFE endeksi Aralık ' . $y2 . ' / Haziran ' . $y2 . ' − 1 (türetilmiş)', false, self::ARALIK);
                    $d['neden'] = 'Türetilmiş değer (TÜİK ilan etmez); SGK/HMB açıklamasıyla karşılaştırıp onaylayın.';
                    $degs[] = $d;
                }
            }
        }
        if ($eksik !== []) {
            $notlar[] = 'Öneri: ' . implode(', ', array_unique($eksik)) . ' parametresi tanımlı değil; yeni anahtar otomatik oluşturulmaz, araç meta.php\'sine eklenmeli.';
        }
        return Sonuc::veriler($degs, implode(' ', $notlar));
    }

    /** (endeks[$bitis] / endeks[$baslangic] − 1) × 100; eksikse null. */
    private static function oran(array $tufe, string $baslangic, string $bitis): ?float
    {
        $a = $tufe[$baslangic] ?? null;
        $b = $tufe[$bitis] ?? null;
        return is_numeric($a) && is_numeric($b) && (float) $a > 0 ? ((float) $b / (float) $a - 1) * 100 : null;
    }
}
