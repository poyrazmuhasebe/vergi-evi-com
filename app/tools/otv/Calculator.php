<?php
declare(strict_types=1);

namespace App\Tools\Otv;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Logger;
use App\Core\Num;
use App\Core\Tax;

/**
 * Binek otomobil ÖTV'si (4760 s. ÖTV Kanunu (II) sayılı liste, 87.03 G.T.İ.P.).
 *
 * Oran ve matrah dilimleri: 23/7/2025 tarihli ve 10115 sayılı Cumhurbaşkanı Kararı (RG 24.07.2025, 32965):
 * - İçten yanmalı ve hibrit: ≤1400 cm³ (650.000 / 900.000 / 1.100.000 TL: %70 / 75 / 80 / 90); 1400–1600 cm³ (850.000 / 1.100.000 /
 *   1.650.000 TL: %75 / 80 / 90 / 100); 1600–2000 cm³ %150 / 170 (1.650.000 TL), elektrik motor gücü 50 kW'ı geçen ve 1800 cm³'ü
 *   geçmeyen hibritlerde %70 / 80 (1.250.000 TL); 2000 cm³ üstü %220, elektrik motor gücü 100 kW'ı geçen ve 2500 cm³'ü geçmeyen
 *   hibritlerde %150 / 170 (1.650.000 TL).
 * - Şarj edilebilir hibrit (CO2 < 25 g/km, elektrikli menzil ≥ 70 km): ≤1600 cm³ %45 / 75 (1.350.000 TL); 1600–1800 cm³ ve matrah
 *   ≤ 1.350.000 TL %85. Kararda satırı olmayan boşluk durumlarında (1600–1800 cm³ ve matrah > 1.350.000 TL; 1800 cm³ üstü)
 *   tahmini hesap yapılmaz, BOSLUK_* uyarısı verilir (Mevzuat raporu 2026-12: yorum resmî kaynakla doğrulanamadı).
 * - Sadece elektrik motorlu: ≤160 kW %25 / 55, >160 kW %65 / 75 (1.650.000 TL).
 * Dilim sınırları "aşmayanlar" (dahil) olarak uygulanır. 7590 s.K. md. 14 (RG 31.07.2026/33326; RG metninden teyit edildi, 02.12.2026)
 * ile 4760 s.K. md. 12/1'e eklenen hükümle 87.03'teki otomobillerde oranla hesaplanan ÖTV 31.07.2026'dan itibaren 100.000 TL'den az
 * olamaz (asgari maktu vergi). Tutar her yıl bir önceki yılın VUK yeniden değerleme oranında artırılır, 100 TL'yi aşmayan kesirler
 * dikkate alınmaz: 2026 YDO %27,83 (599 Sıra No. VUK GT, RG 24.11.2026/33440) → 100.000 × 1,2783 = 127.830 → 01.01.2027'den
 * 127.800 TL. Yıllık tutarlar otv_asgari_maktu_tarihcesi parametresindedir (asgari()); md. 12/2-(ç) ile Cumhurbaşkanı tutarları
 * 10 katına kadar artırabilir veya sıfıra indirebilir (o durumda tarihçeye satır eklenir).
 * KDV matrahına ÖTV dahildir: KDV = (vergisiz fiyat + ÖTV) × %20. Ters hesapta anahtar teslim fiyat dilim geçişindeki sıçrama
 * aralığına düşüyorsa sonuç yoktur; bu durumda hata metni sınırdaki iki fiyatı gösterir.
 * Motosiklet kipi (arac=motosiklet; (II) sayılı liste 87.11, GİB güncel liste 31.07.2026 sürümünden teyit, 02.12.2026): matrah dilimi
 * YOKTUR, oran yalnız silindir hacmine (içten yanmalı ve hibrit: 250 cm³'ü geçmeyen %8, geçen %37) ya da sadece elektrik motorlularda
 * motor gücüne (8711.60.90: 20 kW'ı geçmeyen %3, geçen %37) göre belirlenir; sürekli nominal gücü 250 W'ı geçmeyen yardımcı elektrik
 * motorlu pedal yardımlı taşıtlar (8711.60.10) %3. Oranlar otv_tarife_motosiklet parametresindedir (VARSAYILAN_TARIFE_MOTO). Asgari
 * maktu ÖTV (md. 12/1) yalnız 87.03 içindir, motosiklete uygulanmaz (listenin 7590 dipnotu 87.03'e bağlı). ileri()/geri() tek dilimli
 * [[null, oran]] listesi ve asgari = 0 ile yeniden kullanılır; ters hesapta sıçrama aralığı oluşmaz.
 *
 * FORMÜL SİSTEMİ (02.12.2026): form() önce yayındaki formülle (app/tools/otv/formul.json, Arac::calistir) hesaplar; yayında sürüm yoksa,
 * tanım bozuksa ya da formül çalışırken hata verirse aşağıdaki kod (yedek hesap) aynen çalışır. Formüle girdi olarak: yön, araç, tür, cc/kW
 * (girilmediyse 0; doğrulama sonucu aynı), fiyat, KDV oranı (kdv_genel), hesap tarihindeki asgari maktu ÖTV (otv_asgari_maktu + tarih
 * bağımlı otv_asgari_maktu_tarihcesi kodda seçilir) ve tarife listesi (otv_tarife + otv_tarife_motosiklet JSON'ları kodda doğrulanıp
 * tarifeListesi() ile satırlara açılır). Sınıf seçimi (cc → hibrit kW istisnası → matrah dilimi), oran, asgari ÖTV, ileri/ters hesap ve hata
 * türü formüldedir. Değişken metinli hatalar (şarj edilebilir hibrit boşlukları, sıçrama aralığı) formülün hata_kodu / hata_* çıktılarından
 * koddaki aynı metin işlevleriyle (boslukCc, boslukMatrah, aralikHata) kurulur; sabit metinli hatalar formülün doğrulamalarıdır.
 * Aynı hesap assets/js/tools/otv.js içinde birebir tekrarlanır.
 */
final class Calculator
{
    public const VARSAYILAN_TARIFE = '{"icten":[{"cc":1400,"d":[[650000,70],[900000,75],[1100000,80],[null,90]]},{"cc":1600,"d":[[850000,75],[1100000,80],[1650000,90],[null,100]]},{"cc":2000,"d":[[1650000,150],[null,170]],"h":{"kw":50,"cc":1800,"d":[[1250000,70],[null,80]]}},{"cc":null,"d":[[null,220]],"h":{"kw":100,"cc":2500,"d":[[1650000,150],[null,170]]}}],"phev":[{"cc":1600,"d":[[1350000,45],[null,75]]},{"cc":1800,"d":[[1350000,85]]}],"ev":[{"kw":160,"d":[[1650000,25],[null,55]]},{"kw":null,"d":[[1650000,65],[null,75]]}]}';
    public const TIPLER = ['icten' => 'Benzinli / dizel', 'hibrit' => 'Hibrit', 'phev' => 'Şarj edilebilir hibrit', 'ev' => 'Elektrikli'];
    /** Araç: otomobil (87.03, varsayılan) / motosiklet (87.11). */
    public const ARACLAR = ['otomobil' => 'Otomobil', 'motosiklet' => 'Motosiklet'];
    /** Motosiklet tarifesi: icten/ev = [[cc|kW üst sınır (dahil) ya da null, oran %], …], pedal = oran %. */
    public const VARSAYILAN_TARIFE_MOTO = '{"icten":[[250,8],[null,37]],"ev":[[20,3],[null,37]],"pedal":3}';
    public const MOTO_TIPLER = ['icten' => 'Benzinli / hibrit', 'ev' => 'Elektrikli', 'pedal' => 'Pedal yardımlı (en çok 250 W)'];
    public const MOTO_CC_ALT = 20;
    public const MOTO_CC_UST = 3000;
    public const MOTO_KW_UST = 500;
    public const MOTO_CC_HATA = 'Motosikletin silindir hacmini cm³ olarak girin (20–3.000).';
    public const MOTO_CC_LITRE_HATA = 'Motosikletin silindir hacmini litre değil cm³ olarak girin (ör. 1,2 litre yerine 1.200).';
    public const MOTO_KW_HATA = 'Elektrikli motosikletin motor gücünü kW olarak girin (0\'dan büyük, en fazla 500).';

    public const BICIM_HATA = 'Tutarları yalnızca rakam ve ondalık için virgülle girin (ör. 1.250.000).';
    public const FIYAT_HATA = 'Fiyatı girin (0\'dan büyük olmalı).';
    public const CC_HATA = 'Motor silindir hacmini cm³ olarak girin (50–10.000).';
    /** 50 cm³'ün altı: litre biçimi (2.0, 1,6, 16) sessizce küçük gruba düşmesin. */
    public const CC_LITRE_HATA = 'Motor silindir hacmini litre değil cm³ olarak girin (ör. 1,6 litre yerine 1.598).';
    public const CC_ALT = 50;
    /** Asgari maktu ÖTV tarihçesi: [["yürürlük YYYY-AA-GG", TL], …]; ilk satırdan önce otv_asgari_maktu temel değeri geçerlidir. */
    public const VARSAYILAN_ASGARI_TARIHCE = '[["2027-01-01",127800]]';
    public const KW_HATA = 'Elektrik motor gücünü kW olarak girin (0\'dan büyük, en fazla 2.000).';
    public const TIP_HATA = 'Araç türünü seçin.';
    public const DUSUK_HATA = 'Anahtar teslim fiyat, asgari ÖTV ile KDV\'yi karşılamıyor; daha yüksek bir fiyat girin.';
    public const ARALIK_HATA = 'Bu anahtar teslim fiyat ÖTV dilim geçişine denk geliyor';
    /** Şarj edilebilir hibrit boşlukları: Kararda satır yok, hesap yapılmaz (önek; metnin devamı sınırları gösterir). */
    public const BOSLUK_CC_HATA = 'Kararda bu motor hacmindeki şarj edilebilir hibrit için satır yok';
    public const BOSLUK_MATRAH_HATA = 'Kararda bu matrahtaki şarj edilebilir hibrit için satır yok';
    public const BOSLUK_SON = 'Resmî oran netleşmediği için tahmini hesap yapılmadı; uygulanacak oranı satıcıdan veya Gelir İdaresinden (özelge yoluyla) teyit edin.';

    /**
     * @param ?\DateTimeInterface $tarih asgari tutarın tarihi (null: Tax::date(), yani seçili dönem / bugün)
     * @param string $temelBaslangic otv_asgari_maktu temel değerinin o tarihteki yürürlük başlangıcı (null $get ile Tax::timeline'dan)
     * @return array{tarife: array, asgari: float, asgariBaslangic: string, kdv: float}
     */
    public static function params(?callable $get = null, ?\DateTimeInterface $tarih = null, string $temelBaslangic = '0000-01-01'): array
    {
        $tarih ??= Tax::date();
        if ($get === null) {
            foreach (Tax::timeline('otv_asgari_maktu', '100000') as [$bas]) {
                if ($bas <= $tarih->format('Y-m-d')) {
                    $temelBaslangic = $bas;
                }
            }
        }
        $get ??= static fn (string $k, string $d): string => Tax::get($k, $d);
        $t = json_decode((string) $get('otv_tarife', self::VARSAYILAN_TARIFE), true);
        if (!self::gecerli($t)) {
            $t = json_decode(self::VARSAYILAN_TARIFE, true);
        }
        $num = static function (string $raw, float $d): float {
            $raw = trim($raw);
            $v = is_numeric($raw) ? (float) $raw : Num::parse($raw);
            return $v !== null && is_finite($v) && $v >= 0 ? $v : $d;
        };
        [$asgari, $bas] = self::asgari($num((string) $get('otv_asgari_maktu', '100000'), 100000.0),
            (string) $get('otv_asgari_maktu_tarihcesi', self::VARSAYILAN_ASGARI_TARIHCE), $tarih->format('Y-m-d'), $temelBaslangic);
        $tm = json_decode((string) $get('otv_tarife_motosiklet', self::VARSAYILAN_TARIFE_MOTO), true);
        if (!self::gecerliMoto($tm)) {
            $tm = json_decode(self::VARSAYILAN_TARIFE_MOTO, true);
        }
        return ['tarife' => $t, 'asgari' => $asgari, 'asgariBaslangic' => $bas, 'kdv' => $num((string) $get('kdv_genel', '20'), 20.0), 'moto' => $tm];
    }

    /**
     * Tarihteki asgari maktu ÖTV ve yürürlük başlangıcı (GG.AA.YYYY). Tarihçenin o tarihte yürürlükteki son satırı temel değerin
     * önüne geçer; ancak temel değer (otv_asgari_maktu) panelden o satırdan SONRA ya da aynı gün başlayan dönemli bir kayıtla
     * değiştirilmişse temel değer kullanılır. Bozuk tarihçe yok sayılır (varsayılan tarihçe).
     * @return array{0: float, 1: string}
     */
    public static function asgari(float $temel, string $tarihceJson, string $tarih, string $temelBaslangic = '0000-01-01'): array
    {
        $tarihce = self::tarihce($tarihceJson) ?? self::tarihce(self::VARSAYILAN_ASGARI_TARIHCE);
        $deger = $temel;
        $bas = '2026-07-31'; // 7590 s.K. yürürlüğü
        foreach ($tarihce as [$from, $v]) {
            if ($from <= $tarih && $from > $temelBaslangic) {
                [$deger, $bas] = [$v, $from];
            }
        }
        if ($deger === $temel && $temelBaslangic > $bas) {
            $bas = $temelBaslangic;
        }
        return [$deger, implode('.', array_reverse(explode('-', $bas)))];
    }

    /** @return list<array{0: string, 1: float}>|null artan tarihli geçerli tarihçe; bozuksa null */
    public static function tarihce(string $json): ?array
    {
        $t = json_decode($json, true);
        if (!is_array($t) || !array_is_list($t)) {
            return null;
        }
        $out = [];
        $onceki = '';
        foreach ($t as $r) {
            if (!is_array($r) || count($r) !== 2 || !is_string($r[0]) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $r[0]) || $r[0] <= $onceki
                || !is_numeric($r[1]) || (float) $r[1] < 0) {
                return null;
            }
            $out[] = [$r[0], (float) $r[1]];
            $onceki = $r[0];
        }
        return $out;
    }

    /** Tarife JSON yapısı denetimi (bozuk panel girişine karşı). */
    public static function gecerli(mixed $t): bool
    {
        $dil = static function (mixed $d, bool $acik = true): bool {
            if (!is_array($d) || $d === []) {
                return false;
            }
            $onceki = 0.0;
            foreach (array_values($d) as $i => $r) {
                if (!is_array($r) || count($r) !== 2 || !is_numeric($r[1])) {
                    return false;
                }
                $son = $i === count($d) - 1;
                if ($r[0] === null ? !$son : (!is_numeric($r[0]) || $r[0] <= $onceki)) {
                    return false;
                }
                $onceki = (float) $r[0];
            }
            return !$acik || end($d)[0] === null;
        };
        if (!is_array($t) || !isset($t['icten'], $t['phev'], $t['ev']) || !is_array($t['icten']) || !is_array($t['phev']) || !is_array($t['ev'])) {
            return false;
        }
        foreach (['icten' => 'cc', 'ev' => 'kw'] as $g => $k) {
            if ($t[$g] === [] || end($t[$g])[$k] !== null) {
                return false;
            }
            foreach ($t[$g] as $grp) {
                if (!is_array($grp) || !array_key_exists($k, $grp) || !$dil($grp['d'] ?? null)
                    || (isset($grp['h']) && (!is_numeric($grp['h']['kw'] ?? null) || !is_numeric($grp['h']['cc'] ?? null) || !$dil($grp['h']['d'] ?? null)))) {
                    return false;
                }
            }
        }
        foreach ($t['phev'] as $grp) {
            if (!is_array($grp) || !is_numeric($grp['cc'] ?? null) || !$dil($grp['d'] ?? null, false)) {
                return false;
            }
        }
        return true;
    }

    /** Motosiklet tarifesi JSON yapısı denetimi: icten/ev artan eşikli, son eşik null; pedal sayı; oranlar 0–1000. */
    public static function gecerliMoto(mixed $t): bool
    {
        $oranOk = static fn (mixed $o): bool => is_int($o) || is_float($o) ? $o >= 0 && $o <= 1000 : false;
        if (!is_array($t) || !isset($t['icten'], $t['ev']) || !array_key_exists('pedal', $t) || !$oranOk($t['pedal'])) {
            return false;
        }
        foreach (['icten', 'ev'] as $g) {
            $d = $t[$g];
            if (!is_array($d) || $d === [] || !array_is_list($d)) {
                return false;
            }
            $onceki = 0.0;
            foreach ($d as $i => $r) {
                $son = $i === count($d) - 1;
                if (!is_array($r) || count($r) !== 2 || !$oranOk($r[1] ?? null)
                    || ($son ? $r[0] !== null : (!(is_int($r[0]) || is_float($r[0])) || $r[0] <= $onceki))) {
                    return false;
                }
                $onceki = $son ? $onceki : (float) $r[0];
            }
        }
        return true;
    }

    /**
     * Motosiklet (87.11): tek dilimli liste [[null, oran]] (matrah dilimi yok) ve grup açıklaması.
     * @return array{dilimler: list<array{0: ?float, 1: float}>, grup: string}
     */
    public static function motosikletDilimler(string $tip, ?float $cc, ?float $kw, array $p): array
    {
        if (!isset(self::MOTO_TIPLER[$tip])) {
            throw new \InvalidArgumentException(self::TIP_HATA);
        }
        $t = $p['moto'] ?? json_decode(self::VARSAYILAN_TARIFE_MOTO, true);
        $cs = static fn (float $n): string => Num::format($n, 0);
        if ($tip === 'pedal') {
            return ['dilimler' => [[null, (float) $t['pedal']]], 'grup' => 'Sürekli nominal gücü 250 W\'ı geçmeyen yardımcı elektrik motorlu pedal yardımlı taşıt (8711.60.10)'];
        }
        if ($tip === 'icten') {
            if (!Num::valid($cc, self::MOTO_CC_ALT, self::MOTO_CC_UST)) {
                throw new \InvalidArgumentException($cc !== null && is_finite($cc) && $cc > 0 && $cc < self::MOTO_CC_ALT ? self::MOTO_CC_LITRE_HATA : self::MOTO_CC_HATA);
            }
            [$deger, $birim, $ad] = [$cc, ' cm³\'ü', 'Motosiklet (87.11, benzinli / hibrit), motor silindir hacmi '];
        } else {
            if (!Num::valid($kw, 0.01, self::MOTO_KW_UST)) {
                throw new \InvalidArgumentException(self::MOTO_KW_HATA);
            }
            [$deger, $birim, $ad] = [$kw, ' kW\'ı', 'Sadece elektrik motorlu motosiklet (8711.60.90), motor gücü '];
        }
        $alt = 0.0;
        foreach ($t[$tip] as [$ust, $oran]) {
            if ($ust === null || $deger <= $ust) {
                return ['dilimler' => [[null, (float) $oran]], 'grup' => $ad . ($ust === null ? $cs($alt) . $birim . ' geçen' : ($alt > 0 ? $cs($alt) . $birim . ' geçen, ' : '') . $cs((float) $ust) . $birim . ' geçmeyen')];
            }
            $alt = (float) $ust;
        }
        throw new \InvalidArgumentException(self::TIP_HATA); // gecerliMoto() son eşiğin null olmasını garanti eder
    }

    /**
     * Araca uygulanan dilimler: [[üst sınır|null, oran %], …] (son eleman null, tüm matrahları kapsar) ve grup açıklaması.
     * @return array{dilimler: list<array{0: ?float, 1: float}>, grup: string}
     */
    public static function dilimler(string $tip, ?float $cc, ?float $kw, array $p): array
    {
        if (!isset(self::TIPLER[$tip])) {
            throw new \InvalidArgumentException(self::TIP_HATA);
        }
        if ($tip !== 'ev' && !Num::valid($cc, self::CC_ALT, 10000)) {
            throw new \InvalidArgumentException($cc !== null && is_finite($cc) && $cc > 0 && $cc < self::CC_ALT ? self::CC_LITRE_HATA : self::CC_HATA);
        }
        if ($tip !== 'icten' && !Num::valid($kw, 0.01, 2000)) {
            throw new \InvalidArgumentException(self::KW_HATA);
        }
        $t = $p['tarife'];
        $norm = static fn (array $d): array => array_map(static fn (array $r): array => [$r[0] === null ? null : (float) $r[0], (float) $r[1]], array_values($d));
        $cs = static fn (?float $n): string => Num::format((float) $n, 0);
        if ($tip === 'ev') {
            $alt = 0.0;
            foreach ($t['ev'] as $g) {
                if ($g['kw'] === null || $kw <= $g['kw']) {
                    return ['dilimler' => $norm($g['d']), 'grup' => 'Sadece elektrik motorlu, motor gücü ' . ($g['kw'] === null ? $cs($alt) . ' kW\'ı geçen' : $cs((float) $g['kw']) . ' kW\'ı geçmeyen')];
                }
                $alt = (float) $g['kw'];
            }
        }
        // İçten yanmalı / hibrit grubu (şarj edilebilir hibritte yedek kural)
        $genel = static function () use ($t, $tip, $cc, $kw, $norm, $cs): array {
            $alt = 0.0;
            foreach ($t['icten'] as $g) {
                if ($g['cc'] === null || $cc <= $g['cc']) {
                    $ad = 'Motor silindir hacmi ' . ($alt > 0 ? $cs($alt) . ' cm³\'ü geçen' : '') . ($alt > 0 && $g['cc'] !== null ? ', ' : '') . ($g['cc'] !== null ? $cs((float) $g['cc']) . ' cm³\'ü geçmeyen' : '');
                    $h = $g['h'] ?? null;
                    if ($tip !== 'icten' && $h !== null && $kw > $h['kw'] && $cc <= $h['cc']) {
                        return ['dilimler' => $norm($h['d']), 'grup' => $ad . '; elektrik motor gücü ' . $cs((float) $h['kw']) . ' kW\'ı geçen ve ' . $cs((float) $h['cc']) . ' cm³\'ü geçmeyen hibrit'];
                    }
                    return ['dilimler' => $norm($g['d']), 'grup' => $ad];
                }
                $alt = (float) $g['cc'];
            }
            throw new \InvalidArgumentException(self::CC_HATA); // gecerli() son grubun cc=null olmasını garanti eder
        };
        if ($tip !== 'phev') {
            return $genel();
        }
        $alt = 0.0;
        foreach ($t['phev'] as $g) {
            if ($cc <= $g['cc']) {
                $d = $norm($g['d']);
                $ad = 'Şarj edilebilir hibrit, motor silindir hacmi ' . ($alt > 0 ? $cs($alt) . '–' . $cs((float) $g['cc']) . ' cm³' : $cs((float) $g['cc']) . ' cm³\'e kadar');
                $son = end($d)[0];
                if ($son !== null) {
                    $ad .= '; ' . Num::tl($son, 0) . ' TL\'yi aşan matrah için Kararda satır yok';
                }
                return ['dilimler' => $d, 'grup' => $ad];
            }
            $alt = (float) $g['cc'];
        }
        throw new \InvalidArgumentException(self::boslukCc($alt));
    }

    /** Tarifedeki son şarj edilebilir hibrit satırının (1800 cm³) üstü: Kararda satır yok. */
    public static function boslukCc(float $ustCc): string
    {
        return self::BOSLUK_CC_HATA . ': 10115 sayılı Cumhurbaşkanı Kararı şarj edilebilir hibritler için yalnız motor silindir hacmi '
            . Num::tl($ustCc, 0) . ' cm³\'e kadar olanlara oran belirliyor. ' . self::BOSLUK_SON;
    }

    /** Son dilimi üst sınırlı şarj edilebilir hibrit satırında sınırı aşan matrah: Kararda satır yok. */
    public static function boslukMatrah(float $ust, ?float $fiyatSiniri = null): string
    {
        return self::BOSLUK_MATRAH_HATA . ': 10115 sayılı Cumhurbaşkanı Kararı bu motor hacmindeki şarj edilebilir hibritler için yalnız '
            . Num::tl($ust, 0) . ' TL\'ye kadar vergisiz fiyata (ÖTV matrahına) oran belirliyor'
            . ($fiyatSiniri === null ? '' : ' (bu sınırda anahtar teslim fiyat ' . Num::tl(Num::round2($fiyatSiniri)) . ' TL)')
            . '; aşan matrah için satır yok. ' . self::BOSLUK_SON;
    }

    /** Matraha uygulanan oran. */
    public static function oran(float $matrah, array $dilimler): float
    {
        foreach ($dilimler as [$ust, $oran]) {
            if ($ust === null || $matrah <= $ust) {
                return $oran;
            }
        }
        return end($dilimler)[1];
    }

    /** Vergisiz fiyattan anahtar teslim fiyat. */
    public static function ileri(float $matrah, array $dilimler, array $p): array
    {
        if (!Num::valid($matrah, 0.01, 1e12)) {
            throw new \InvalidArgumentException(self::FIYAT_HATA);
        }
        $son = end($dilimler)[0];
        if ($son !== null && $matrah > $son) {
            throw new \InvalidArgumentException(self::boslukMatrah($son));
        }
        $oran = self::oran($matrah, $dilimler);
        $oranla = $matrah * $oran / 100;
        $asgariUyg = $p['asgari'] > 0 && $oranla < $p['asgari'];
        $otv = Num::round2($asgariUyg ? $p['asgari'] : $oranla);
        $kdvMatrah = Num::round2($matrah + $otv);
        $kdv = Num::round2($kdvMatrah * $p['kdv'] / 100);
        return self::paket($matrah, $oran, $oranla, $asgariUyg, $otv, $kdvMatrah, $kdv, Num::round2($kdvMatrah + $kdv));
    }

    /** Anahtar teslim fiyattan vergisiz fiyat (dilim sınırlarını dikkate alarak). */
    public static function geri(float $fiyat, array $dilimler, array $p): array
    {
        if (!Num::valid($fiyat, 0.01, 1e13)) {
            throw new \InvalidArgumentException(self::FIYAT_HATA);
        }
        $k = 1 + $p['kdv'] / 100;
        $base = $fiyat / $k; // vergisiz fiyat + ÖTV
        $alt = 0.0;
        foreach ($dilimler as [$ust, $oran]) {
            $icinde = static fn (float $m): bool => $m > $alt + 1e-9 && ($ust === null || $m <= $ust + 1e-6);
            $m1 = $base / (1 + $oran / 100);
            if ($icinde($m1) && !($p['asgari'] > 0 && $m1 * $oran / 100 < $p['asgari'] - 1e-6)) {
                return self::geriPaket($fiyat, $m1, $oran, false, $p);
            }
            if ($p['asgari'] > 0) {
                $m2 = $base - $p['asgari'];
                if ($icinde($m2) && $m2 * $oran / 100 < $p['asgari']) {
                    return self::geriPaket($fiyat, $m2, $oran, true, $p);
                }
            }
            if ($ust === null) {
                break;
            }
            $alt = $ust;
        }
        [$son, $sonOran] = end($dilimler);
        if ($son !== null) {
            $sinir = ($son + max($son * $sonOran / 100, $p['asgari'])) * $k;
            if ($fiyat > $sinir) {
                throw new \InvalidArgumentException(self::boslukMatrah($son, $sinir));
            }
        }
        if ($base - ($p['asgari'] > 0 ? $p['asgari'] : 0) <= 0.01) {
            throw new \InvalidArgumentException(self::DUSUK_HATA);
        }
        // Sıçrama aralığı: sınırdaki iki anahtar teslim fiyat
        foreach ($dilimler as $i => [$ust, $oran]) {
            if ($ust === null || !isset($dilimler[$i + 1])) {
                continue;
            }
            $alti = ($ust + max($ust * $oran / 100, $p['asgari'])) * $k;
            $ustu = ($ust + max($ust * $dilimler[$i + 1][1] / 100, $p['asgari'])) * $k;
            if ($fiyat > $alti && $fiyat < $ustu) {
                throw new \InvalidArgumentException(self::aralikHata($ust, $alti, $ustu));
            }
        }
        throw new \InvalidArgumentException(self::FIYAT_HATA);
    }

    public static function aralikHata(float $ust, float $alti, float $ustu): string
    {
        return self::ARALIK_HATA . ': vergisiz fiyat ' . Num::tl($ust) . ' TL iken anahtar teslim fiyat ' . Num::tl(Num::round2($alti))
            . ' TL; vergisiz fiyat bu sınırı aştığında anahtar teslim fiyat en az ' . Num::tl(Num::round2($ustu)) . ' TL olur. Arada kalan fiyatlar oluşmaz.';
    }

    private static function geriPaket(float $fiyat, float $m, float $oran, bool $asgariUyg, array $p): array
    {
        $matrah = Num::round2($m);
        $otv = Num::round2($asgariUyg ? $p['asgari'] : $matrah * $oran / 100); // oranla ÖTV ile aynı (yuvarlanmış) matrahtan
        $kdv = Num::round2($fiyat - $matrah - $otv);
        return self::paket($matrah, $oran, $matrah * $oran / 100, $asgariUyg, $otv, Num::round2($matrah + $otv), $kdv, Num::round2($fiyat));
    }

    private static function paket(float $matrah, float $oran, float $oranla, bool $asgariUyg, float $otv, float $kdvMatrah, float $kdv, float $toplam): array
    {
        return ['matrah' => $matrah, 'oran' => $oran, 'oranla' => Num::round2($oranla), 'asgariUyg' => $asgariUyg, 'otv' => $otv,
            'kdvMatrah' => $kdvMatrah, 'kdv' => $kdv, 'toplam' => $toplam, 'vergiPayi' => $toplam > 0 ? ($otv + $kdv) / $toplam * 100 : 0.0,
            'efektifOtv' => $matrah > 0 ? $otv / $matrah * 100 : 0.0];
    }

    /**
     * JS kapalıyken form.
     * @param array<string, string> $q yon (ileri|geri), arac (otomobil|motosiklet), tip (otomobil), mtip (motosiklet), cc, kw, fiyat
     */
    public static function form(array $q, array $p): array
    {
        $s = static fn (string $k, string $d = ''): string => trim((string) ($q[$k] ?? $d));
        $in = ['yon' => $s('yon') === 'geri' ? 'geri' : 'ileri', 'tip' => $s('tip', 'icten'), 'cc' => $s('cc'), 'kw' => $s('kw'), 'fiyat' => $s('fiyat'),
            'arac' => $s('arac') === 'motosiklet' ? 'motosiklet' : 'otomobil', 'mtip' => $s('mtip', 'icten')];
        $out = ['in' => $in, 'sonuc' => null, 'grup' => null, 'dilimler' => null, 'hata' => null, 'hataAlan' => [], 'girdi' => $in['fiyat'] !== ''];
        if (!$out['girdi']) {
            return $out;
        }
        $n = [];
        foreach (['fiyat', 'cc', 'kw'] as $k) {
            $n[$k] = Num::parse($in[$k]);
            if ($n[$k] !== null && is_nan($n[$k])) {
                return ['hata' => self::BICIM_HATA, 'hataAlan' => [$k]] + $out;
            }
        }
        try {
            $fr = self::formul($in, $n, $p); // yayındaki formül; null → aşağıdaki koddaki hesap (yedek)
            if ($fr !== null) {
                [$out['grup'], $out['dilimler']] = [$fr['grup'], $fr['dilimler']];
                if ($fr['hata'] !== null) {
                    throw new \InvalidArgumentException($fr['hata']);
                }
                $out['sonuc'] = $fr['sonuc'];
                return $out;
            }
            $moto = $in['arac'] === 'motosiklet';
            $d = $moto ? self::motosikletDilimler($in['mtip'], $n['cc'], $n['kw'], $p) : self::dilimler($in['tip'], $n['cc'], $n['kw'], $p);
            $pp = $moto ? ['asgari' => 0.0] + $p : $p; // asgari maktu ÖTV yalnız 87.03
            $out['grup'] = $d['grup'];
            $out['dilimler'] = $d['dilimler'];
            $out['sonuc'] = $in['yon'] === 'geri' ? self::geri((float) $n['fiyat'], $d['dilimler'], $pp) : self::ileri((float) $n['fiyat'], $d['dilimler'], $pp);
        } catch (\InvalidArgumentException $e) {
            $m = $e->getMessage();
            $alan = $e instanceof DogrulamaHatasi && $e->alan !== null ? explode(',', $e->alan) : match (true) {
                $m === self::CC_HATA, $m === self::CC_LITRE_HATA, $m === self::MOTO_CC_HATA, $m === self::MOTO_CC_LITRE_HATA => ['cc'],
                $m === self::KW_HATA, $m === self::MOTO_KW_HATA => ['kw'],
                str_starts_with($m, self::BOSLUK_CC_HATA) => ['cc'],
                $m === self::FIYAT_HATA, $m === self::DUSUK_HATA, str_starts_with($m, self::ARALIK_HATA), str_starts_with($m, self::BOSLUK_MATRAH_HATA) => ['fiyat'], default => [],
            };
            return ['hata' => $m, 'hataAlan' => $alan] + $out;
        }
        return $out;
    }

    /** Formül çıktılarının adları (form() bunları bekler; sayısal sonuçlar paket() ile aynı adlarla). */
    public const FORMUL_CIKTILARI = ['hata_kodu', 'hata_sinir', 'hata_fiyat_1', 'hata_fiyat_2', 'ilk_dilim', 'dilim_sayisi',
        'matrah', 'oran', 'oranla', 'otv', 'kdvMatrah', 'kdv', 'toplam', 'vergiPayi', 'efektifOtv'];

    /**
     * Formüle verilen tarife listesi: otv_tarife (87.03) ve otv_tarife_motosiklet (87.11) JSON'larının (params() doğrulamış) satırlara
     * açılmış hâli. Her satır bir matrah dilimidir; aynı sınıfın (grup + sınıf + hibrit istisnası) dilimleri ardışıktır.
     * grup: icten | phev | ev | moto_icten | moto_ev | moto_pedal; sinif: bölümdeki sınıf sırası (1'den); sinif_alt / sinif_ust: sınıfın cc ya da
     * kW aralığı (üst boş = sınırsız); hibrit: 1 = sınıfın hibrit kW istisnası dilimleri; hibrit_kw / hibrit_cc: sınıfın istisna eşikleri
     * (yoksa boş); matrah_ust: dilimin vergisiz fiyat üst sınırı (boş = üzeri); oran: %.
     * @return list<array{grup: string, sinif: float, sinif_alt: float, sinif_ust: ?float, hibrit: float, hibrit_kw: ?float, hibrit_cc: ?float, matrah_ust: ?float, oran: float}>
     */
    public static function tarifeListesi(array $p): array
    {
        $f = static fn (mixed $v): ?float => $v === null ? null : (float) $v;
        $satir = static fn (string $grup, int $sinif, float $alt, ?float $ust, int $hibrit, ?float $hkw, ?float $hcc, ?float $mu, float $oran): array => [
            'grup' => $grup, 'sinif' => (float) $sinif, 'sinif_alt' => $alt, 'sinif_ust' => $ust, 'hibrit' => (float) $hibrit,
            'hibrit_kw' => $hkw, 'hibrit_cc' => $hcc, 'matrah_ust' => $mu, 'oran' => $oran];
        $out = [];
        foreach (['icten' => 'cc', 'phev' => 'cc', 'ev' => 'kw'] as $g => $k) {
            $alt = 0.0;
            foreach (array_values($p['tarife'][$g]) as $i => $grp) {
                $ust = $f($grp[$k] ?? null);
                $h = $grp['h'] ?? null;
                foreach ($h === null ? [$grp['d']] : [$grp['d'], $h['d']] as $hib => $dl) {
                    foreach (array_values($dl) as [$mu, $oran]) {
                        $out[] = $satir($g, $i + 1, $alt, $ust, $hib, $h === null ? null : (float) $h['kw'], $h === null ? null : (float) $h['cc'], $f($mu), (float) $oran);
                    }
                }
                $alt = $ust ?? $alt;
            }
        }
        $tm = $p['moto'] ?? json_decode(self::VARSAYILAN_TARIFE_MOTO, true);
        foreach (['icten' => 'moto_icten', 'ev' => 'moto_ev'] as $k => $g) {
            $alt = 0.0;
            foreach ($tm[$k] as $i => [$ust, $oran]) {
                $out[] = $satir($g, $i + 1, $alt, $f($ust), 0, null, null, null, (float) $oran);
                $alt = $ust === null ? $alt : (float) $ust;
            }
        }
        $out[] = $satir('moto_pedal', 1, 0.0, null, 0, null, null, null, (float) $tm['pedal']);
        return $out;
    }

    /** Tarife listesindeki sınıf satırından grup açıklaması (dilimler() / motosikletDilimler() ile aynı metin). */
    public static function grupMetni(array $r, ?float $sonMatrahUst): string
    {
        $cs = static fn (float $n): string => Num::format($n, 0);
        [$alt, $ust] = [(float) $r['sinif_alt'], $r['sinif_ust'] === null ? null : (float) $r['sinif_ust']];
        switch ($r['grup']) {
            case 'ev':
                return 'Sadece elektrik motorlu, motor gücü ' . ($ust === null ? $cs($alt) . ' kW\'ı geçen' : $cs($ust) . ' kW\'ı geçmeyen');
            case 'phev':
                return 'Şarj edilebilir hibrit, motor silindir hacmi ' . ($alt > 0 ? $cs($alt) . '–' . $cs((float) $ust) . ' cm³' : $cs((float) $ust) . ' cm³\'e kadar')
                    . ($sonMatrahUst !== null ? '; ' . Num::tl($sonMatrahUst, 0) . ' TL\'yi aşan matrah için Kararda satır yok' : '');
            case 'moto_pedal':
                return 'Sürekli nominal gücü 250 W\'ı geçmeyen yardımcı elektrik motorlu pedal yardımlı taşıt (8711.60.10)';
            case 'moto_icten':
            case 'moto_ev':
                [$birim, $ad] = $r['grup'] === 'moto_icten' ? [' cm³\'ü', 'Motosiklet (87.11, benzinli / hibrit), motor silindir hacmi ']
                    : [' kW\'ı', 'Sadece elektrik motorlu motosiklet (8711.60.90), motor gücü '];
                return $ad . ($ust === null ? $cs($alt) . $birim . ' geçen' : ($alt > 0 ? $cs($alt) . $birim . ' geçen, ' : '') . $cs($ust) . $birim . ' geçmeyen');
        }
        $ad = 'Motor silindir hacmi ' . ($alt > 0 ? $cs($alt) . ' cm³\'ü geçen' : '') . ($alt > 0 && $ust !== null ? ', ' : '') . ($ust !== null ? $cs($ust) . ' cm³\'ü geçmeyen' : '');
        return (float) $r['hibrit'] === 1.0
            ? $ad . '; elektrik motor gücü ' . $cs((float) $r['hibrit_kw']) . ' kW\'ı geçen ve ' . $cs((float) $r['hibrit_cc']) . ' cm³\'ü geçmeyen hibrit'
            : $ad;
    }

    /**
     * Formül girdileri (JS: otv.js formulHesap aynı girdileri kurar). Boş cc / kW 0 olarak verilir: doğrulama sonucu boşla aynıdır
     * (0 ve boş ikisi de "girin" hatası; litre hatası yalnız 0'dan büyük değerde).
     * @return array<string, mixed>
     */
    public static function formulGirdisi(array $in, array $n, array $p): array
    {
        return ['arac' => $in['arac'], 'yon' => $in['yon'], 'tip' => $in['tip'], 'mtip' => $in['mtip'],
            'cc' => $n['cc'] ?? 0.0, 'kw' => $n['kw'] ?? 0.0, 'fiyat' => $n['fiyat'] ?? 0.0, 'kdv_orani' => (float) $p['kdv'],
            'asgari_maktu' => (float) $p['asgari'], 'tarife' => self::tarifeListesi($p)];
    }

    /**
     * Yayındaki formülle hesap. Formül yok / bozuk / sınır dışı / beklenmeyen çıktı → null (koddaki hesap). Doğrulama hatası
     * DogrulamaHatasi olarak fırlar. Dönüş: grup ve dilimler (görünüm; hata_kodu 1'de null), hata metni (ya da null) ve sonuç paketi.
     * @param array<string, string> $in form() girdileri (yon, arac normalleştirilmiş)
     * @param array<string, ?float> $n ayrıştırılmış fiyat, cc, kw
     * @return array{grup: ?string, dilimler: ?array, hata: ?string, sonuc: ?array}|null
     */
    public static function formul(array $in, array $n, array $p): ?array
    {
        if (Arac::derli('otv') === null) {
            return null;
        }
        $girdi = self::formulGirdisi($in, $n, $p);
        $liste = $girdi['tarife'];
        $c = Arac::calistir('otv', $girdi);
        if ($c === null) {
            return null;
        }
        $ok = is_bool($c['asgariUyg'] ?? null);
        foreach (self::FORMUL_CIKTILARI as $k) {
            $ok = $ok && is_float($c[$k] ?? null);
        }
        $kod = $ok ? $c['hata_kodu'] : -1.0;
        [$ilk, $adet] = $ok ? [$c['ilk_dilim'], $c['dilim_sayisi']] : [0.0, 0.0];
        $blokGecerli = $ilk === floor($ilk) && $adet === floor($adet) && $ilk >= 1 && $adet >= 1 && $ilk + $adet - 1 <= count($liste);
        if (!in_array($kod, [0.0, 1.0, 2.0, 3.0, 4.0, 5.0, 6.0], true) || ($kod !== 1.0 && !$blokGecerli)) {
            Logger::error('Formül beklenen çıktıyı vermedi; koddaki hesap kullanılıyor.', ['arac' => 'otv']);
            return null;
        }
        $out = ['grup' => null, 'dilimler' => null, 'hata' => null, 'sonuc' => null];
        if ($kod !== 1.0) {
            $blok = array_slice($liste, (int) $ilk - 1, (int) $adet);
            $out['dilimler'] = array_map(static fn (array $r): array => [$r['matrah_ust'], $r['oran']], $blok);
            $out['grup'] = self::grupMetni($blok[0], end($blok)['matrah_ust']);
        }
        $out['hata'] = match ($kod) {
            1.0 => self::boslukCc($c['hata_sinir']),
            2.0 => self::boslukMatrah($c['hata_sinir']),
            3.0 => self::boslukMatrah($c['hata_sinir'], $c['hata_fiyat_1']),
            4.0 => self::aralikHata($c['hata_sinir'], $c['hata_fiyat_1'], $c['hata_fiyat_2']),
            5.0 => self::DUSUK_HATA,
            6.0 => self::FIYAT_HATA,
            default => null,
        };
        if ($kod === 0.0) {
            $out['sonuc'] = ['matrah' => $c['matrah'], 'oran' => $c['oran'], 'oranla' => $c['oranla'], 'asgariUyg' => $c['asgariUyg'], 'otv' => $c['otv'],
                'kdvMatrah' => $c['kdvMatrah'], 'kdv' => $c['kdv'], 'toplam' => $c['toplam'], 'vergiPayi' => $c['vergiPayi'], 'efektifOtv' => $c['efektifOtv']];
        }
        return $out;
    }
}
