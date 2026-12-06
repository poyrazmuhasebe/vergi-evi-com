<?php
declare(strict_types=1);

namespace App\Core\Guncelleme\Kaynaklar;

use App\Core\Guncelleme\Istemci;
use App\Core\Guncelleme\IstemciHatasi;
use App\Core\Guncelleme\Kaynak;
use App\Core\Guncelleme\Sonuc;
use App\Core\Guncelleme\Tablo;
use App\Core\Tax;

/**
 * TÜFE (2025=100) ve Yİ-ÜFE (2003=100) aylık endeks düzeyleri, ANAHTARSIZ → enflasyon_tufe_tablosu, yiufe_tablosu {"YYYY-AA": endeks}.
 * EVDS anahtarı gerektirmez (kullanıcı kararı 3; tcmb_evds_endeks pasif kalır). Ayrıntı: docs/arastirma/otomatik-guncelleme/kaynaklar.md.
 *
 * Yol (her seri için):
 *  1) TÜİK Veri Portalı bülten listesi (GET /api/tr/press, X-Requested-With) → BAŞLIĞA göre son bülten (id tahmini yok) → bülten
 *     (period "Kasım 2026", date, ilk tablo: aylık / Aralık'a göre / yıllık / 12 ay ort. %).
 *  2) Bülten ayı tablodaki son aydan yeniyse (ya da yayımdan sonraki DOGRULAMA_GUNU gün içinde kesinleşme denetimi için) bültenin
 *     tables[] listesinden BAŞLIĞI beklenen XLS indirilir (imzalı /api/tr/data/downloads?… adresi), Biff8Okuyucu ile okunur:
 *     "Yıl | Ocak … Aralık" matrisi; "Endeks" bölümü endeks, sonraki bölümler TÜİK'in kendi değişim oranları. Baz ("[2025=100]" /
 *     "[2003=100]") ilk satırlarda yoksa yapı değişmiş sayılır.
 *  3) TCMB'nin anahtarsız enflasyon sayfaları (Tüketici Fiyatları / Üretici Fiyatları; ikinci, bağımsız yayıncı) → ay için yıllık
 *     ve aylık %. Yalnız yeni değer varken istenir.
 *
 * Doğrulama (yeni ay için hepsi geçerse guvenli=true → otomatik uygulanabilir; biri bile tutmazsa guvenli=false ve nedeni yazılır):
 *  (a) XLS'teki önceki aylar (tablonun son 12 ayı) tablodakiyle aynı (Tablo::esit) ve en az 6 ay örtüşüyor; farklı geçmiş ay →
 *      düzeltme ÖNERİSİ (guvenli=false) + yeni aylar da öneri.
 *  (b) Endeksten hesaplanan aylık % ve yıllık %, TCMB sayfasındaki değerle ±0,01 (2 ondalığa yuvarlanarak) aynı. TCMB okunamazsa,
 *      ay sayfada yoksa ya da tutmazsa → öneri.
 *  (c) Hesaplanan aylık %, TÜİK'in kendi oranlarıyla (XLS oran bölümü, bülten tablosu) ±0,01 aynı (aynı yayıncı: iç tutarlılık).
 *  (d) TÜFE için kira_artis_tablosu'nda o ay varsa 12 aylık ortalama değişim ±0,01 aynı (ek doğrulama).
 *  (e) Sıçrama: yeni / önceki ∈ [0,95; 1,15] (aralık Dogrulayici'ye de verilir); endeks 2 ondalıklı olmalı.
 * Yİ-ÜFE'nin yeni ayı XLS'te henüz yoksa (TÜİK dosyaları bazen bültenden önce üretilip geç güncelleniyor) değer, önceki endeks ×
 * (1 + bülten/TCMB aylık %) ile TÜRETİLİR ve yalnız ÖNERİ olur ("türetildi, kesin endeks bekleniyor"; üç türetme yolunun aralığı
 * nedende). Kesin değer sonraki günlerde XLS'te çıkınca (yayımdan sonraki DOGRULAMA_GUNU gün) farklıysa düzeltme önerilir.
 * TÜFE türetilmez. Yeni ay yayımlanmış ama okunamamışsa sonuç ASLA "güncel" değildir (Y1): eksik/hata.
 */
final class TuikEndeks implements Kaynak
{
    public const TUIK_KOK = 'https://veriportali.tuik.gov.tr';
    public const TCMB_TUFE_URL = 'https://www.tcmb.gov.tr/wps/wcm/connect/TR/TCMB+TR/Main+Menu/Istatistikler/Enflasyon+Verileri/Tuketici+Fiyatlari';
    public const TCMB_UFE_URL = 'https://www.tcmb.gov.tr/wps/wcm/connect/TR/TCMB+TR/Main+Menu/Istatistikler/Enflasyon+Verileri/Uretici+Fiyatlari';
    public const KIRA = 'kira_artis_tablosu';
    /** Yayımdan sonra bu kadar gün, tablo güncel olsa da XLS indirilip son ayın kesin değeri denetlenir (türetilmiş Yİ-ÜFE düzeltmesi). */
    public const DOGRULAMA_GUNU = 7;
    /** Tolerans: 2 ondalıklı yüzdelerde yuvarlama payı. */
    private const TOLERANS = 0.0101;

    /**
     * param => ad, bülten başlığı, XLS başlıkları (öncelik sırasıyla; büyük/küçük harf ve boşluk duyarsız TAM eşleşme), baz, TCMB adresi/türü.
     * @var array<string, array{ad: string, bulten: string, xls: string[], baz: string, tcmb: string, tcmbTur: string, turet: bool}>
     */
    public const SERILER = [
        'enflasyon_tufe_tablosu' => ['ad' => 'TÜFE', 'bulten' => TuikBulten::TUFE, 'xls' => ['Tüketici fiyat endeksi ve değişim oranları'],
            'baz' => '2025=100', 'tcmb' => self::TCMB_TUFE_URL, 'tcmbTur' => 'tufe', 'turet' => false],
        'yiufe_tablosu' => ['ad' => 'Yİ-ÜFE', 'bulten' => TuikBulten::YIUFE,
            'xls' => ['Yurt içi üretici fiyat endeksi ve değişim oranı', 'Yurt İçi Üretici Fiyat Endeksi (2003=100)'],
            'baz' => '2003=100', 'tcmb' => self::TCMB_UFE_URL, 'tcmbTur' => 'ufe', 'turet' => true],
    ];
    /** XLS oran bölümü anahtarları (TuikBulten satır etiketleriyle aynı adlar). */
    private const BOLUM_AYLIK = 'aylik';
    private const BOLUM_ARALIK = 'aralik';
    private const BOLUM_YILLIK = 'yillik';
    private const BOLUM_ORTALAMA = 'ortalama';

    public function __construct(private ?string $bugun = null)
    {
    }

    public function kod(): string
    {
        return 'tuik_endeks';
    }

    public function ad(): string
    {
        return 'TÜFE ve Yİ-ÜFE endeksleri (TÜİK, anahtarsız)';
    }

    public function aciklama(): string
    {
        return 'TÜİK bültenindeki resmî XLS tablosundan TÜFE ve Yİ-ÜFE aylık endekslerini okur; değeri TCMB enflasyon sayfasındaki aylık/yıllık değişimle çapraz denetler. Tutarsa otomatik uygulanabilir, tutmazsa onaya düşer. Yİ-ÜFE kesin endeksi XLS\'te gecikirse yüzdeden türetilen değer yalnız öneri olur. API anahtarı gerekmez.';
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
        return 'https://veriportali.tuik.gov.tr/';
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

    public function sorgula(Istemci $http): Sonuc
    {
        $bugun = $this->bugun ?? date('Y-m-d');
        $kira = json_decode(Tax::get(self::KIRA), true);
        $kira = is_array($kira) ? $kira : [];
        $liste = TuikBulten::liste($http); // okunamazsa IstemciHatasi → hata (yeni ay olup olmadığı bilinemez)
        $degs = [];
        $notlar = [];
        $sorunlar = [];
        foreach (self::SERILER as $p => $s) {
            $t = json_decode(Tax::get($p), true);
            $tablo = is_array($t) ? $t : [];
            try {
                $r = self::seri($http, $p, $tablo, $liste, $kira, $bugun);
            } catch (IstemciHatasi $e) {
                $r = ['degs' => [], 'not' => '', 'sorun' => $s['ad'] . ': kaynak okunamadı (' . $e->getMessage() . ').'];
            }
            array_push($degs, ...$r['degs']);
            if ($r['not'] !== '') {
                $notlar[] = $r['not'];
            }
            if ($r['sorun'] !== '') {
                $sorunlar[] = $r['sorun'];
            }
        }
        return self::sonuc($degs, $notlar, $sorunlar);
    }

    /**
     * Seri başına sonuçları birleştirir. Sorun varken değişiklik yoksa ASLA "güncel" dönmez (Y1).
     * @param array<int, array<string, mixed>> $degs
     * @param string[] $notlar
     * @param string[] $sorunlar
     */
    public static function sonuc(array $degs, array $notlar, array $sorunlar): Sonuc
    {
        $mesaj = trim(implode(' ', $notlar));
        if ($sorunlar !== []) {
            $uyari = 'UYARI: ' . implode(' ', $sorunlar);
            if ($degs === []) {
                return self::eksik(trim($uyari . ' ' . $mesaj));
            }
            $mesaj = trim($uyari . ' ' . $mesaj);
        }
        return Sonuc::veriler($degs, $mesaj);
    }

    /**
     * "Yeni dönem yayımlandı ama değer alınamadı" sonucu (Y1). Sonuc'ta 'eksik' durumu (og-v2 İP-2) VAR VE Yonetici onu tanıyorsa
     * (Yonetici::DURUMLAR) 'eksik', yoksa hata: Yonetici 'eksik'i henüz işlemiyorsa onu "değişiklik yok → güncel"e çevirebilir.
     * Hiçbir durumda yeşil "güncel" dönmez.
     */
    public static function eksik(string $mesaj): Sonuc
    {
        if (method_exists(Sonuc::class, 'eksik') && defined(Sonuc::class . '::EKSIK')
            && in_array(constant(Sonuc::class . '::EKSIK'), \App\Core\Guncelleme\Yonetici::DURUMLAR, true)) {
            return Sonuc::eksik($mesaj);
        }
        return Sonuc::hata($mesaj);
    }

    /**
     * Tek seri: bülten → (gerekirse) XLS + TCMB → değişiklikler.
     * @return array{degs: array<int, array<string, mixed>>, not: string, sorun: string}
     */
    private static function seri(Istemci $http, string $p, array $tablo, array $liste, array $kira, string $bugun): array
    {
        $s = self::SERILER[$p];
        $id = TuikBulten::sonId($liste, $s['bulten']);
        if ($id === null) {
            return ['degs' => [], 'not' => '', 'sorun' => $s['ad'] . ': TÜİK bülten listesinde "' . $s['bulten'] . '" başlığı bulunamadı (başlık değişmiş olabilir).'];
        }
        $bulten = TuikBulten::bulten($http, $id);
        $ay = TuikBulten::ay($bulten, $s['bulten']);
        if ($ay === null) {
            return ['degs' => [], 'not' => '', 'sorun' => $s['ad'] . ': bülten dönemi okunamadı.'];
        }
        if ($tablo === []) {
            return ['degs' => [], 'not' => '', 'sorun' => $s['ad'] . ': mevcut tablo boş; otomatik güncelleme yapılamaz.'];
        }
        $son = (string) max(array_map('strval', array_keys($tablo)));
        $tarih = TuikBulten::tarih($bulten);
        $yeniAy = strcmp($ay, $son) > 0;
        $denetim = !$yeniAy && $ay === $son && $tarih !== null && self::gunFarki($tarih, $bugun) <= self::DOGRULAMA_GUNU;
        if (!$yeniAy && !$denetim) {
            return ['degs' => [], 'not' => $s['ad'] . ' güncel (son bülten ' . TuikBulten::ayAdi($ay) . ').', 'sorun' => ''];
        }
        $xls = null;
        $xlsHata = '';
        try {
            $xls = self::xlsSeri(Biff8Okuyucu::oku($http->get(self::xlsAdres($bulten, $s['xls']))->govde), $s['baz']);
        } catch (\RuntimeException | \ValueError $e) { // IstemciHatasi da RuntimeException'dır; ValueError: bozuk XLS'te unpack (denetim M3)
            $xlsHata = $e->getMessage();
        }
        $tcmb = null;
        if ($yeniAy || ($xls !== null && isset($xls['endeks'][$ay]) && !Tablo::esit($tablo[$ay] ?? null, $xls['endeks'][$ay]))) {
            try {
                $tcmb = self::tcmb($http->get($s['tcmb'])->govde, $s['tcmbTur']);
            } catch (IstemciHatasi) {
                $tcmb = null;
            }
        }
        return self::coz($p, $tablo, $bulten, $xls, $xlsHata, $tcmb, $kira);
    }

    /**
     * Ağsız çekirdek: değişiklikleri ve sorunları üretir (testler doğrudan çağırır).
     * @param array<string, float|int|string> $tablo mevcut endeks tablosu
     * @param array<string, mixed> $bulten TÜİK bülteni (data)
     * @param array{endeks: array<string, float>, oranlar: array<string, array<string, float>>}|null $xls xlsSeri() çıktısı
     * @param array<string, array{0: ?float, 1: ?float}>|null $tcmb tcmb() çıktısı: ay => [yıllık, aylık]
     * @param array<string, mixed> $kira kira_artis_tablosu
     * @return array{degs: array<int, array<string, mixed>>, not: string, sorun: string}
     */
    public static function coz(string $p, array $tablo, array $bulten, ?array $xls, string $xlsHata, ?array $tcmb, array $kira = []): array
    {
        $s = self::SERILER[$p] ?? throw new \InvalidArgumentException('Bilinmeyen seri: ' . $p);
        $ad = $s['ad'];
        $ay = TuikBulten::ay($bulten, $s['bulten']);
        if ($ay === null || $tablo === []) {
            return ['degs' => [], 'not' => '', 'sorun' => $ad . ': bülten dönemi ya da mevcut tablo okunamadı.'];
        }
        $ayAdi = TuikBulten::ayAdi($ay);
        $son = (string) max(array_map('strval', array_keys($tablo)));
        $bultenOran = TuikBulten::tablo($bulten) ?? [];
        if (strcmp($ay, $son) <= 0) {
            return self::kesinlesme($p, $tablo, $ay, $xls, $tcmb);
        }
        // Eklenecek aylar: son+1 … bülten ayı (cron aksadıysa birden çok ay)
        $aylar = [];
        for ($a = Tablo::sonrakiAy($son); $a !== null && strcmp($a, $ay) <= 0 && count($aylar) < 12; $a = Tablo::sonrakiAy($a)) {
            $aylar[] = $a;
        }
        if ($aylar === [] || end($aylar) !== $ay) {
            return ['degs' => [], 'not' => '', 'sorun' => $ad . ': bülten ayı (' . $ayAdi . ') tablodan çok ileride; elle denetleyin.'];
        }
        $xlsVar = $xls !== null && isset($xls['endeks'][$ay]);
        if (!$xlsVar) {
            $neden = $xls === null ? 'XLS okunamadı' . ($xlsHata !== '' ? ' (' . $xlsHata . ')' : '') : 'XLS\'te ' . $ayAdi . ' endeksi henüz yok (dosya gecikmeli olabilir)';
            if ($s['turet'] && count($aylar) === 1) {
                return self::turet($p, $tablo, $ay, $bultenOran, $tcmb, $neden);
            }
            return ['degs' => [], 'not' => '', 'sorun' => $ad . ' ' . $ayAdi . ' yayımlandı ama endeks alınamadı: ' . $neden . '. Tablo son: ' . $son . '.'];
        }
        // (a) süreklilik: XLS'teki geçmiş aylar tabloyla aynı mı?
        $degs = [];
        $ihlal = [];
        $ortusen = 0;
        $esik = self::ayEkle($son, -11);
        foreach ($tablo as $k => $v) {
            $k = (string) $k;
            if (strcmp($k, $esik) < 0) {
                continue;
            }
            if (!isset($xls['endeks'][$k])) {
                continue;
            }
            $ortusen++;
            if (!Tablo::esit($v, $xls['endeks'][$k])) {
                $ihlal[] = $k;
                $d = Sonuc::tabloSatiri($p, $k, self::yuvarla($xls['endeks'][$k]), 'TÜİK XLS ' . $ad . ' ' . TuikBulten::ayAdi($k) . ' (tablodaki değer farklı)', false);
                $d['neden'] = 'Tablodaki geçmiş değer (' . Sonuc::metin($v) . ') TÜİK XLS ile (' . Sonuc::sayi($xls['endeks'][$k]) . ') uyuşmuyor; revizyon ya da hatalı giriş olabilir.';
                $degs[] = $d;
            }
        }
        $tum = $tablo;
        foreach ($aylar as $a) {
            if (isset($xls['endeks'][$a])) {
                $tum[$a] = round($xls['endeks'][$a], 2);
            }
        }
        foreach ($aylar as $a) {
            $neden = [];
            $teyit = [];
            $v = $xls['endeks'][$a] ?? null;
            if ($v === null) {
                // Ara ay XLS'te yok: sonraki aylar da güvenilir hesaplanamaz
                $sorun = $ad . ': XLS\'te ' . TuikBulten::ayAdi($a) . ' yok (ay atlanmış); elle denetleyin.';
                return ['degs' => $degs, 'not' => '', 'sorun' => $sorun];
            }
            $deger = round($v, 2);
            if (abs($deger - $v) > 1e-6) {
                $neden[] = 'XLS değeri beklenen 2 ondalıklı biçimde değil (' . Sonuc::sayi($v) . ').';
            }
            $onceki = $tum[self::ayEkle($a, -1)] ?? null;
            $yilOnce = $tum[self::ayEkle($a, -12)] ?? null;
            $aralik = null;
            if (!is_numeric($onceki) || (float) $onceki <= 0 || $deger <= 0) {
                $neden[] = 'Önceki ay endeksi yok; değişim hesaplanamadı.';
                $aylik = null;
            } else {
                $aylik = ($deger / (float) $onceki - 1) * 100;
                $aralik = [round((float) $onceki * 0.95, 2), round((float) $onceki * 1.15, 2)];
                if ($deger < $aralik[0] || $deger > $aralik[1]) {
                    $neden[] = 'Sıçrama: aylık değişim %' . Sonuc::sayi(round($aylik, 2)) . ' (izin −5…+15).';
                }
            }
            $yillik = is_numeric($yilOnce) && (float) $yilOnce > 0 ? ($deger / (float) $yilOnce - 1) * 100 : null;
            if ($ihlal !== []) {
                $neden[] = 'Süreklilik bozuk: ' . implode(', ', array_slice($ihlal, 0, 3)) . ' TÜİK XLS ile uyuşmuyor.';
            }
            if ($ortusen < 6) {
                $neden[] = 'XLS ile tablo yeterince örtüşmüyor (' . $ortusen . ' ay); yapı değişmiş olabilir.';
            }
            // (c) TÜİK iç tutarlılık
            if ($aylik !== null) {
                foreach (['XLS' => $xls['oranlar'][self::BOLUM_AYLIK][$a] ?? null, 'bülten' => $a === $ay ? ($bultenOran[TuikBulten::AYLIK] ?? null) : null] as $yer => $o) {
                    if ($o !== null && !self::tutar($aylik, (float) $o)) {
                        $neden[] = 'TÜİK ' . $yer . ' aylık değişimi (%' . Sonuc::sayi((float) $o) . ') endeksle (%' . Sonuc::sayi(round($aylik, 2)) . ') uyuşmuyor.';
                    }
                }
            }
            if ($yillik !== null && $a === $ay && isset($bultenOran[TuikBulten::YILLIK]) && !self::tutar($yillik, (float) $bultenOran[TuikBulten::YILLIK])) {
                $neden[] = 'TÜİK bülteni yıllık değişimi (%' . Sonuc::sayi((float) $bultenOran[TuikBulten::YILLIK]) . ') endeksle (%' . Sonuc::sayi(round($yillik, 2)) . ') uyuşmuyor.';
            }
            // (b) TCMB çapraz denetim (ikinci yayıncı)
            $tc = $tcmb[$a] ?? null;
            if ($tcmb === null) {
                $neden[] = 'TCMB enflasyon sayfası okunamadı; çapraz denetim yapılamadı.';
            } elseif ($tc === null || $tc[1] === null || $tc[0] === null) {
                $neden[] = 'TCMB sayfasında ' . TuikBulten::ayAdi($a) . ' yok; çapraz denetim yapılamadı.';
            } else {
                if ($aylik === null || !self::tutar($aylik, $tc[1])) {
                    $neden[] = 'TCMB aylık değişimi (%' . Sonuc::sayi($tc[1]) . ') endeksle (' . ($aylik === null ? '—' : '%' . Sonuc::sayi(round($aylik, 2))) . ') uyuşmuyor.';
                } else {
                    $teyit[] = 'TCMB aylık %' . Sonuc::sayi($tc[1]);
                }
                if ($yillik === null || !self::tutar($yillik, $tc[0])) {
                    $neden[] = 'TCMB yıllık değişimi (%' . Sonuc::sayi($tc[0]) . ') endeksle (' . ($yillik === null ? '—' : '%' . Sonuc::sayi(round($yillik, 2))) . ') uyuşmuyor.';
                } else {
                    $teyit[] = 'yıllık %' . Sonuc::sayi($tc[0]);
                }
            }
            // (d) TÜFE: kira tablosu 12 aylık ortalama
            if ($p === 'enflasyon_tufe_tablosu' && isset($kira[$a][0]) && is_numeric($kira[$a][0])) {
                $ort = self::ortalamaDegisim($tum, $a);
                if ($ort === null || !self::tutar($ort, (float) $kira[$a][0])) {
                    $neden[] = 'Kira tablosundaki 12 aylık ortalama (%' . Sonuc::sayi((float) $kira[$a][0]) . ') endekslerle (' . ($ort === null ? '—' : '%' . Sonuc::sayi(round($ort, 2))) . ') uyuşmuyor.';
                } else {
                    $teyit[] = '12 ay ort. %' . Sonuc::sayi((float) $kira[$a][0]);
                }
            }
            $d = Sonuc::tabloSatiri($p, $a, $deger, 'TÜİK XLS ' . $ad . ', ' . TuikBulten::ayAdi($a) . ($teyit !== [] ? ' (teyit: ' . implode(', ', $teyit) . ')' : ''), $neden === [], $aralik);
            $d['neden'] = implode(' ', $neden);
            $degs[] = $d;
        }
        $not = $ad . ' ' . $ayAdi . ': ' . Sonuc::sayi($tum[$ay]) . ($degs !== [] && array_filter(array_column($degs, 'guvenli')) === [] ? ' (onaya düştü).' : '.');
        return ['degs' => $degs, 'not' => $not, 'sorun' => ''];
    }

    /**
     * Tablo bülten ayını zaten içeriyor: XLS'teki kesin değer farklıysa (ör. türetilmiş Yİ-ÜFE onaylanmıştı) düzeltme ÖNERİSİ.
     * @return array{degs: array<int, array<string, mixed>>, not: string, sorun: string}
     */
    private static function kesinlesme(string $p, array $tablo, string $ay, ?array $xls, ?array $tcmb): array
    {
        $ad = self::SERILER[$p]['ad'];
        $not = $ad . ' güncel (son bülten ' . TuikBulten::ayAdi($ay) . ').';
        $v = $xls['endeks'][$ay] ?? null;
        if ($v === null || !array_key_exists($ay, $tablo) || Tablo::esit($tablo[$ay], $v)) {
            return ['degs' => [], 'not' => $not, 'sorun' => ''];
        }
        $deger = round($v, 2);
        $d = Sonuc::tabloSatiri($p, $ay, $deger, 'TÜİK XLS ' . $ad . ', ' . TuikBulten::ayAdi($ay) . ' (kesin endeks)', false);
        $tc = $tcmb[$ay] ?? null;
        $onceki = $tablo[self::ayEkle($ay, -1)] ?? null;
        $tcNot = '';
        if ($tc !== null && $tc[1] !== null && is_numeric($onceki) && (float) $onceki > 0) {
            $tcNot = self::tutar(($deger / (float) $onceki - 1) * 100, $tc[1]) ? ' TCMB aylık %' . Sonuc::sayi($tc[1]) . ' ile tutarlı.' : ' TCMB aylık %' . Sonuc::sayi($tc[1]) . ' ile TUTARSIZ.';
        }
        $d['neden'] = 'Tablodaki değer (' . Sonuc::metin($tablo[$ay]) . ') TÜİK XLS\'teki kesin endeksten farklı (türetilmiş ya da elle girilmiş olabilir); kesin değer öneriliyor.' . $tcNot;
        return ['degs' => [$d], 'not' => $ad . ' ' . TuikBulten::ayAdi($ay) . ': kesin endeks ' . Sonuc::sayi($deger) . ' tablodakinden farklı (onaya düştü).', 'sorun' => ''];
    }

    /**
     * Yİ-ÜFE: XLS'te yeni ay yokken bülten (yoksa TCMB) aylık yüzdesinden TÜRETİLEN değer — her zaman öneri.
     * @return array{degs: array<int, array<string, mixed>>, not: string, sorun: string}
     */
    private static function turet(string $p, array $tablo, string $ay, array $bultenOran, ?array $tcmb, string $gerekce): array
    {
        $ad = self::SERILER[$p]['ad'];
        $ayAdi = TuikBulten::ayAdi($ay);
        $onceki = $tablo[self::ayEkle($ay, -1)] ?? null;
        $aylik = $bultenOran[TuikBulten::AYLIK] ?? null;
        $kaynak = 'TÜİK bülteni';
        if ($aylik === null && isset($tcmb[$ay][1])) {
            $aylik = $tcmb[$ay][1];
            $kaynak = 'TCMB';
        }
        if (!is_numeric($onceki) || $aylik === null) {
            return ['degs' => [], 'not' => '', 'sorun' => $ad . ' ' . $ayAdi . ' yayımlandı ama endeks alınamadı: ' . $gerekce . '; türetme için aylık oran da yok.'];
        }
        $deger = round((float) $onceki * (1 + (float) $aylik / 100), 2);
        $yollar = [$deger];
        $yilOnce = $tablo[self::ayEkle($ay, -12)] ?? null;
        if (is_numeric($yilOnce) && isset($bultenOran[TuikBulten::YILLIK])) {
            $yollar[] = round((float) $yilOnce * (1 + (float) $bultenOran[TuikBulten::YILLIK] / 100), 2);
        }
        $aralikAy = (string) ((int) substr($ay, 0, 4) - 1) . '-12';
        if (isset($tablo[$aralikAy], $bultenOran[TuikBulten::ARALIK]) && is_numeric($tablo[$aralikAy])) {
            $yollar[] = round((float) $tablo[$aralikAy] * (1 + (float) $bultenOran[TuikBulten::ARALIK] / 100), 2);
        }
        $tcNot = '';
        if (isset($tcmb[$ay][1])) {
            $tcNot = abs((float) $tcmb[$ay][1] - (float) $aylik) < 0.005 ? ' TCMB aylık %' . Sonuc::sayi($tcmb[$ay][1]) . ' aynı.' : ' TCMB aylık %' . Sonuc::sayi($tcmb[$ay][1]) . ' FARKLI.';
        }
        $d = Sonuc::tabloSatiri($p, $ay, $deger, $ad . ' ' . $ayAdi . ' (türetildi, kesin endeks bekleniyor)', false,
            [round((float) $onceki * 0.95, 2), round((float) $onceki * 1.15, 2)]);
        $d['neden'] = 'Türetildi, kesin endeks bekleniyor: ' . $gerekce . '. Değer ' . Sonuc::sayi((float) $onceki) . ' × (1 + %' . Sonuc::sayi((float) $aylik)
            . ' ' . $kaynak . ' aylık) ile hesaplandı; yüzdeler yuvarlanmış olduğundan resmî değerden birkaç kuruş sapabilir (yollar: '
            . implode(' / ', array_map([Sonuc::class, 'sayi'], $yollar)) . ').' . $tcNot . ' Kesin değer XLS\'te çıkınca düzeltme önerilir.';
        return ['degs' => [$d], 'not' => $ad . ' ' . $ayAdi . ': türetildi, kesin endeks bekleniyor (' . Sonuc::sayi($deger) . ', onaya düştü).', 'sorun' => ''];
    }

    /**
     * Bültenin tables[] listesinden başlığı beklenen XLS'in tam adresi. Başlık yoksa IstemciHatasi (yapı değişmiş).
     * @param string[] $basliklar öncelik sırasıyla
     */
    public static function xlsAdres(array $bulten, array $basliklar): string
    {
        $tablolar = is_array($bulten['tables'] ?? null) ? $bulten['tables'] : [];
        foreach ($basliklar as $baslik) {
            foreach ($tablolar as $t) {
                if (!is_array($t) || self::norm((string) ($t['title'] ?? '')) !== self::norm($baslik) || strtolower((string) ($t['type'] ?? '')) !== 'xls') {
                    continue;
                }
                $u = (string) ($t['url'] ?? '');
                if (!preg_match('#^/api/tr/data/downloads\?[A-Za-z0-9%=&_.+/-]{1,2000}$#', $u)) {
                    throw new IstemciHatasi('TÜİK XLS adresi beklenen biçimde değil.');
                }
                return self::TUIK_KOK . $u;
            }
        }
        throw new IstemciHatasi('Bültende "' . $basliklar[0] . '" XLS tablosu bulunamadı (başlık değişmiş olabilir).');
    }

    /**
     * Okunan XLS sayfalarından "Yıl | Ocak … Aralık" matrisini çıkarır: endeks bölümü + değişim oranı bölümleri.
     * @param array<string, array<int, array<int, string|float>>> $sayfalar Biff8Okuyucu::oku çıktısı
     * @return array{endeks: array<string, float>, oranlar: array<string, array<string, float>>}
     * @throws \RuntimeException yapı tanınmazsa
     */
    public static function xlsSeri(array $sayfalar, string $baz): array
    {
        foreach ($sayfalar as $satirlar) {
            ksort($satirlar);
            $bazVar = false;
            foreach (array_slice($satirlar, 0, 10, true) as $hucreler) {
                foreach ($hucreler as $h) {
                    if (is_string($h) && str_contains(str_replace(' ', '', $h), $baz)) {
                        $bazVar = true;
                    }
                }
            }
            $ayKolon = null;
            $yilKolon = null;
            $bolum = null;
            $bolumler = [];
            foreach ($satirlar as $hucreler) {
                ksort($hucreler);
                if ($ayKolon === null) {
                    foreach ($hucreler as $c => $h) {
                        if (is_string($h) && self::norm($h) === 'yıl') {
                            $harita = [];
                            foreach ($hucreler as $c2 => $h2) {
                                $n = is_string($h2) ? (TuikBulten::AYLAR[self::norm($h2)] ?? null) : null;
                                if ($n !== null) {
                                    $harita[$c2] = $n;
                                }
                            }
                            if (count($harita) === 12 && count(array_unique($harita)) === 12) {
                                $ayKolon = $harita;
                                $yilKolon = $c;
                            }
                        }
                    }
                    if ($ayKolon === null) {
                        $bolum = self::bolum($hucreler, $bolum, $bolumler);
                        continue;
                    }
                    continue;
                }
                $yil = self::yil($hucreler[$yilKolon] ?? null);
                if ($yil === null) {
                    $bolum = self::bolum($hucreler, $bolum, $bolumler);
                    continue;
                }
                if ($bolum === null) {
                    continue;
                }
                foreach ($ayKolon as $c => $n) {
                    $v = $hucreler[$c] ?? null;
                    if (is_float($v) && is_finite($v)) {
                        $bolumler[$bolum][sprintf('%04d-%02d', $yil, $n)] = $v;
                    }
                }
            }
            if ($ayKolon === null || empty($bolumler['endeks'])) {
                continue;
            }
            if (!$bazVar) {
                throw new \RuntimeException('XLS tablosunda beklenen baz (' . $baz . ') yok; yapı değişmiş olabilir.');
            }
            $endeks = $bolumler['endeks'];
            unset($bolumler['endeks']);
            foreach ($endeks as $v) {
                if ($v <= 0) {
                    throw new \RuntimeException('XLS endeks bölümünde geçersiz (sıfır/negatif) değer.');
                }
            }
            return ['endeks' => $endeks, 'oranlar' => $bolumler];
        }
        throw new \RuntimeException('XLS içinde "Yıl | Ocak … Aralık" endeks tablosu bulunamadı; yapı değişmiş olabilir.');
    }

    /**
     * Bölüm etiketi satırı mı? Öyleyse yeni bölüm adı (bir bölüm yalnız bir kez açılır), değilse mevcut bölüm.
     * @param array<int, string|float> $hucreler
     * @param array<string, array<string, float>> $bolumler
     */
    private static function bolum(array $hucreler, ?string $bolum, array $bolumler): ?string
    {
        $metin = '';
        foreach ($hucreler as $h) {
            if (is_string($h)) {
                $metin .= ' ' . self::norm($h);
            }
        }
        $metin = trim($metin);
        if ($metin === '') {
            return $bolum;
        }
        $yeni = match (true) {
            str_contains($metin, 'on iki aylık') || str_contains($metin, '12 aylık') => self::BOLUM_ORTALAMA,
            str_contains($metin, 'aralık ayına') => self::BOLUM_ARALIK,
            str_contains($metin, 'aynı ayına') || str_contains($metin, 'yıllık değişim') || str_contains($metin, '(yıllık)') => self::BOLUM_YILLIK,
            str_contains($metin, 'önceki aya') => self::BOLUM_AYLIK,
            str_starts_with($metin, 'endeks') => 'endeks',
            default => null,
        };
        if ($yeni === null) {
            return $bolum;
        }
        return isset($bolumler[$yeni]) ? null : $yeni;
    }

    /** "2026", 2026.0, "1982(1)" → 2026 / 1982; değilse null. */
    private static function yil(string|float|null $h): ?int
    {
        if (is_float($h)) {
            return $h >= 1900 && $h <= 2200 && floor($h) === $h ? (int) $h : null;
        }
        return is_string($h) && preg_match('/^\s*((?:19|20|21)\d{2})\s*(\(\d{1,2}\))?\s*$/', $h, $m) ? (int) $m[1] : null;
    }

    /**
     * TCMB enflasyon sayfası tablosu → ay => [yıllık %, aylık %]. Başlık beklenen biçimde değilse null (okunamadı).
     * $tur: 'tufe' (Ay-Yıl | TÜFE (Yıllık % Değişim) | TÜFE (Aylık % Değişim)) ya da
     *       'ufe' (Ay-Yıl | Yıllık Değişim [ÜFE, Yİ-ÜFE] | Aylık Değişim [ÜFE, Yİ-ÜFE]) — Yİ-ÜFE sütunları alınır.
     * @return array<string, array{0: ?float, 1: ?float}>|null
     */
    public static function tcmb(string $html, string $tur): ?array
    {
        if (!preg_match('#<table[^>]*>(.*?)</table>#su', $html, $t) || !preg_match_all('#<tr[^>]*>(.*?)</tr>#su', $t[1], $tr)) {
            return null;
        }
        $satirlar = [];
        foreach ($tr[1] as $s) {
            preg_match_all('#<t[dh][^>]*>(.*?)</t[dh]>#su', $s, $td);
            $satirlar[] = array_map(static fn ($h) => trim(preg_replace('/[\s\x{00A0}]+/u', ' ', html_entity_decode(strip_tags($h), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? ''), $td[1]);
        }
        $ust = array_map([self::class, 'norm'], $satirlar[0] ?? []);
        if ($tur === 'tufe') {
            if ($ust !== ['ay-yıl', 'tüfe (yıllık % değişim)', 'tüfe (aylık % değişim)']) {
                return null;
            }
            [$yk, $ak, $bas] = [1, 2, 1];
        } else {
            $alt = array_map([self::class, 'norm'], $satirlar[1] ?? []);
            if ($ust !== ['ay-yıl', 'yıllık değişim', 'aylık değişim'] || $alt !== ['', 'üfe', 'yi-üfe', 'üfe', 'yi-üfe']) {
                return null;
            }
            [$yk, $ak, $bas] = [2, 4, 2];
        }
        $out = [];
        foreach (array_slice($satirlar, $bas) as $h) {
            if (!preg_match('/^(\d{1,2})-(\d{4})$/', $h[0] ?? '', $m) || (int) $m[1] < 1 || (int) $m[1] > 12) {
                continue;
            }
            $sayi = static fn (string $x): ?float => preg_match('/^-?\d{1,3}(\.\d{1,2})?$/', $x) ? (float) $x : null;
            $out[sprintf('%04d-%02d', (int) $m[2], (int) $m[1])] = [$sayi($h[$yk] ?? ''), $sayi($h[$ak] ?? '')];
        }
        return $out === [] ? null : $out;
    }

    private static function tutar(float $hesap, float $ilan): bool
    {
        return abs(round($hesap, 2) - $ilan) <= self::TOLERANS;
    }

    /** Kayan nokta gürültüsünü temizler (2 ondalıklı değer → tam 2 ondalık); daha hassas değer (2025 TÜFE, 6 ondalık) olduğu gibi kalır. */
    private static function yuvarla(float $v): float
    {
        return abs(round($v, 2) - $v) < 1e-9 ? round($v, 2) : round($v, 6);
    }

    /** Karşılaştırma için: küçük harf (Türkçe I/İ), boşluklar tekil. */
    public static function norm(string $s): string
    {
        $s = str_replace(['I', 'İ'], ['ı', 'i'], trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $s) ?? ''));
        return mb_strtolower($s, 'UTF-8');
    }

    private static function ayEkle(string $ay, int $n): string
    {
        return (new \DateTimeImmutable($ay . '-01'))->modify(($n >= 0 ? '+' : '') . $n . ' months')->format('Y-m');
    }

    private static function gunFarki(string $a, string $b): int
    {
        return (int) (new \DateTimeImmutable($a))->diff(new \DateTimeImmutable($b))->format('%r%a');
    }

    /** On iki aylık ortalamalara göre değişim (%); 24 ay endeks gerekir. */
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
