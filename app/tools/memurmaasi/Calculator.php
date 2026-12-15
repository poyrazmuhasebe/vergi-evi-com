<?php
declare(strict_types=1);

namespace App\Tools\Memurmaasi;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Num;
use App\Core\Tax;

/**
 * Memur maaşı (657 s.K. kadrolu memur, kullanıcı girdili; unvan cetveli yok)
 *
 *   Kalemler (her biri ayrı kuruşa): aylık = gösterge × AK; ek gösterge × AK; taban 1000 × TK; kıdem (yıl × 20, 25+ yılda 500) × AK;
 *   yan ödeme = toplam puan × YK; ÖHT, ek ödeme = EYDMA × oran (EYDMA = 9500 × AK, yuvarlanmamış); ilave ödeme 15965 × AK;
 *   TS ikramiyesi 707 × AK (sendika üyesi); eş 2273 × AK; çocuk 250 × AK (0–6 yaş × 2, engelli × 1,6).
 *   Matrahlar: GV = aylık + ek gösterge + taban + kıdem + yan ödeme + ÖHT (+ ilave ÖHT, makam); DV = GV kalemleri + ek ödeme + ilave ödeme
 *   + TS ikramiyesi; aile yardımı hiçbir kesintiye tabi değil.
 *   5510 (2008 sonrası): PEK = aylık + ek gösterge + taban + kıdem + asıl ÖHT + makam; %9 + %5 personel, %12 + %7,5 kurum.
 *   5434 (2008 öncesi): keseneğe esas = (keseneğe esas gösterge × AK) + ek gösterge + taban + kıdem + yansıma (EYDMA × ek md. 70/b oranı);
 *   %16 kişi, %20 kurum, %12 kurum GSS.
 *   GV matrahı = GV kalemleri − personel SG − sendika aidatı − engellilik indirimi; kümülatif ücret tarifesi; asgari ücret istisnası
 *   (App\Tools\Maas\Bordro::asgariIstisna ile aynı). Kümülatif girilmezse önceki ayların matrahları, her ay O AYIN katsayılarıyla
 *   (aynı kadro ve girdiler varsayılarak) toplanır (tahmini; ayMatrahi = formüldeki ay_matrahi işlevi).
 *   DV = DV matrahı × binde 7,59 − asgari ücret DV istisnası. BES: 5510'da PEK × %3, 5434'te kullanıcı tutarı (matrahtan düşülmez).
 *
 * Formül sistemi: yayında bir sürüm varsa doğrulama ve tüm sayılar onunla (ilk tanım formul.json); yoksa / bozuksa aşağıdaki kod (yedek)
 * aynı sırayla, aynı mesajlarla çalışır. JS: assets/js/tools/memurmaasi.js (yalnız formül; formül yoksa form sunucuda hesaplanır).
 */
final class Calculator
{
    /** 657 md. 43 I sayılı cetvel (formul.json tablo.gosterge ile aynı). */
    public const CETVEL = \App\Tools\Emekliikramiye\Calculator::CETVEL;

    /** Memur katsayı tarihçesi kod varsayılanı (seed: memur_katsayi_tarihcesi): [yürürlük, aylık, taban, yan ödeme, künye]. */
    public const VARSAYILAN_KATSAYILAR = '[["2026-01-01",1.387871,22.722793,0.440141,"06.01.2026 tarihli, Sıra No 1"],["2026-07-01",1.575512,25.794915,0.499649,"02.07.2026 tarihli, Sıra No 5"]]';
    public const VARSAYILAN_YANSIMA = '[[8400,255],[7800,215],[7000,195],[5400,165],[3600,145],[2800,85],[0,55]]';
    public const VARSAYILAN_ENGELLI = '{"1":12000,"2":7000,"3":3000}';

    /** Kod varsayılanları (meta.php 'settings' ile aynı); değerler Yıllık Parametreler'den okunur. */
    public const PARAMLAR = [
        'memur_taban_gostergesi' => 1000.0, 'memur_kidem_gostergesi_yil' => 20.0, 'memur_kidem_gostergesi_azami' => 500.0,
        'memur_kidem_azami_yil' => 25.0, 'memur_eydma_gostergesi' => 9500.0, 'memur_es_gostergesi' => 2273.0, 'memur_cocuk_gostergesi' => 250.0,
        'memur_cocuk_0_6_kati' => 2.0, 'memur_engelli_cocuk_artis_orani' => 60.0, 'memur_ts_ikramiyesi_gostergesi' => 707.0,
        'memur_ilave_odeme_gostergesi' => 15965.0, 'memur_5510_myo_personel' => 9.0, 'memur_5510_myo_isveren' => 12.0,
        'memur_5510_gss_personel' => 5.0, 'memur_5510_gss_isveren' => 7.5, 'memur_5434_kesenek' => 16.0, 'memur_5434_kurum' => 20.0,
        'memur_5434_gss_kurum' => 12.0, 'memur_bes_orani' => 3.0,
    ];

    /** Formül çıktıları (hepsi sayı; formul.json 'ciktilar' ile aynı sıra). */
    public const CIKTILAR = ['aylik', 'ek_gosterge_ayligi', 'taban_ayligi', 'kidem_ayligi', 'yan_odeme', 'oht', 'ek_odeme', 'ilave_odeme',
        'ts_ikramiyesi', 'es_yardimi', 'cocuk_yardimi', 'gv_matrahina_giren', 'dv_matrahi', 'toplam_brut', 'sosyal_guvenlik_matrahi', 'yansima',
        'sosyal_guvenlik_kesintisi', 'sendika_kesintisi', 'engellilik_indirimi', 'gv_matrahi', 'onceki_kumulatif', 'gv_hesaplanan',
        'asgari_gv_istisnasi', 'gelir_vergisi', 'damga_vergisi', 'bes_kesintisi', 'toplam_kesinti', 'net_maas', 'kurum_payi', 'isveren_maliyeti'];

    /** Sayısal form alanları (form adı => formül girdisi). Boş = 0 (kderece/kkademe boş = kadro, kumulatif boş = tahmin). */
    public const SAYI_ALANLARI = ['ay' => 'ay', 'derece' => 'derece', 'kademe' => 'kademe', 'kderece' => 'kesenek_derece',
        'kkademe' => 'kesenek_kademe', 'ek' => 'ek_gosterge', 'hizmet' => 'hizmet_yili', 'yan' => 'yan_odeme_puani', 'risk' => 'is_riski_puani',
        'temin' => 'temin_guclugu_puani', 'mali' => 'mali_sorumluluk_puani', 'oht' => 'oht_orani', 'oht_ilave' => 'oht_ilave_puani',
        'ekodeme' => 'ek_odeme_orani', 'makam' => 'makam_tazminati', 'c06' => 'cocuk_0_6', 'c6' => 'cocuk_6_ustu', 'ec06' => 'engelli_cocuk_0_6',
        'ec6' => 'engelli_cocuk_6_ustu', 'aidat' => 'sendika_aidati', 'bes_tutar' => 'bes_tutari', 'engelli' => 'engelli_derece',
        'kumulatif' => 'kumulatif_matrah'];

    /** Seçim alanları: form adı => [formül girdisi, seçenekler, varsayılan]. */
    public const SECIM_ALANLARI = ['rejim' => ['rejim', ['5510', '5434'], '5510'], 'medeni' => ['medeni', ['bekar', 'evli'], 'bekar'],
        'es' => ['es_calisiyor', ['hayir', 'evet'], 'hayir'], 'sendika' => ['sendika', ['hayir', 'evet'], 'hayir'], 'bes' => ['bes', ['hayir', 'evet'], 'hayir']];

    public const AYLAR = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];

    /** @return string[] tüm form alanları */
    public static function alanlar(): array
    {
        return [...array_keys(self::SAYI_ALANLARI), ...array_keys(self::SECIM_ALANLARI)];
    }

    /** Parametre (seçili dönem; formüldeki param.x ile aynı değer). */
    public static function p(string $k): float
    {
        return Tax::sayiParam($k, self::PARAMLAR[$k]);
    }

    /** JSON tablo parametresi: bozuksa kod varsayılanı (formül bozuk tabloda yedeğe düşer; kod varsayılanla hesaplar). */
    private static function tablo(string $k, string $varsayilan, int $sutun): array
    {
        $t = json_decode(Tax::get($k, $varsayilan), true);
        $ok = is_array($t) && $t !== [] && array_is_list($t) && array_reduce($t, static fn (bool $c, $r): bool => $c && is_array($r)
            && count($r) >= $sutun, true);
        return $ok ? $t : json_decode($varsayilan, true);
    }

    /** Katsayı tarihçesi [[başlangıç, aylık, taban, yan ödeme, künye], …] (artan); bozuksa varsayılan. */
    public static function katsayilar(): array
    {
        $t = self::tablo('memur_katsayi_tarihcesi', self::VARSAYILAN_KATSAYILAR, 4);
        $ok = array_reduce($t, static fn (bool $c, $r): bool => $c && is_string($r[0]) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $r[0])
            && is_numeric($r[1]) && is_numeric($r[2]) && is_numeric($r[3]), true);
        $t = $ok ? $t : json_decode(self::VARSAYILAN_KATSAYILAR, true);
        return array_map(static fn (array $r): array => [$r[0], (float) $r[1], (float) $r[2], (float) $r[3], (string) ($r[4] ?? '')], array_values($t));
    }

    /** 5434 ek md. 70/b yansıma eşikleri [[en az ek gösterge, oran %], …] (azalan). */
    public static function yansimaTablosu(): array
    {
        $t = self::tablo('memur_5434_yansima', self::VARSAYILAN_YANSIMA, 2);
        $ok = array_reduce($t, static fn (bool $c, $r): bool => $c && is_numeric($r[0]) && is_numeric($r[1]), true);
        $t = $ok ? $t : json_decode(self::VARSAYILAN_YANSIMA, true);
        return array_map(static fn (array $r): array => [(float) $r[0], (float) $r[1]], $t);
    }

    /** Engellilik indirimi aylık tutarları (GVK 31; engelli_indirim_tutarlari, derece => TL). */
    public static function engelliTutarlari(): array
    {
        $t = json_decode(Tax::get('engelli_indirim_tutarlari', self::VARSAYILAN_ENGELLI), true);
        $out = [];
        foreach ([1, 2, 3] as $d) {
            $v = is_array($t) ? ($t[(string) $d] ?? null) : null;
            $out[$d] = is_numeric($v) ? (float) $v : (float) json_decode(self::VARSAYILAN_ENGELLI, true)[(string) $d];
        }
        return $out;
    }

    /**
     * Form/paylaşım sorgusu → girdi, sonuç, hata.
     * @param array<string, mixed> $q
     * @return array{in: array<string, string>, sonuc: ?array, hata: ?string, hataAlan: string[], dolu: bool}
     */
    public static function sorgu(array $q, int $bugunAy): array
    {
        $dolu = false;
        $in = [];
        foreach (self::alanlar() as $k) {
            $v = $q[$k] ?? null;
            $dolu = $dolu || is_string($v);
            $in[$k] = is_string($v) ? mb_substr(trim($v), 0, 40) : '';
        }
        foreach (self::SECIM_ALANLARI as $k => [, $sec, $vars]) {
            $in[$k] = $in[$k] !== '' ? $in[$k] : $vars;
        }
        if (!$dolu) {
            // Boş form: görünür varsayılanlar (hesap yok)
            $in['ay'] = (string) $bugunAy;
            $in['derece'] = '9';
            $in['kademe'] = '1';
            return ['in' => $in, 'sonuc' => null, 'hata' => null, 'hataAlan' => [], 'dolu' => false];
        }
        try {
            $n = [];
            foreach (array_keys(self::SAYI_ALANLARI) as $k) {
                $n[$k] = $in[$k] === '' ? null : Num::parse($in[$k]);
            }
            $bozuk = array_keys(array_filter($n, static fn (?float $x): bool => $x !== null && is_nan($x)));
            if ($bozuk) {
                throw new DogrulamaHatasi('Sayıları yalnızca rakamla girin (ondalık için virgül).', implode(',', $bozuk));
            }
            if ($in['hizmet'] === '') {
                throw new DogrulamaHatasi('Hizmet yılını girin (kıdem aylığı için; yeni başlayanlar 0).', 'hizmet');
            }
            // Yıl hesap tarihinden (dönem seçimi ya da bugün): yeni yılın parametre dönemi henüz yokken Ocak seçimi önceki yılın
            // Ocak katsayılarına düşmesin, katsayısı yayımlanmamış ay açık hata versin.
            $g = ['yil' => (float) self::hesapYili()];
            foreach (self::SAYI_ALANLARI as $k => $ad) {
                $g[$ad] = $n[$k] ?? 0.0;
            }
            $g['kesenek_derece'] = $n['kderece'] ?? $g['derece'];
            $g['kesenek_kademe'] = $n['kkademe'] ?? $g['kademe'];
            foreach (self::SECIM_ALANLARI as $k => [$ad]) {
                $g[$ad] = $in[$k];
            }
            $g['kumulatif_girildi'] = $n['kumulatif'] === null ? 0.0 : 1.0;
            $sonuc = self::hesapla($g);
            return ['in' => $in, 'sonuc' => $sonuc, 'hata' => null, 'hataAlan' => [], 'dolu' => true];
        } catch (\InvalidArgumentException $e) {
            $alan = $e instanceof DogrulamaHatasi && $e->alan !== null ? explode(',', $e->alan) : ['hizmet'];
            return ['in' => $in, 'sonuc' => null, 'hata' => self::hataMetni($e->getMessage()), 'hataAlan' => $alan, 'dolu' => true];
        }
    }

    /** Formülün ve koddaki yedeğin "katsayı yayımlanmadı" mesajının başı (ikisinde aynı). */
    public const YAYIMLANMADI = 'Bu ay için memur maaş katsayıları henüz yayımlanmadı';

    /**
     * Katsayısı yayımlanmamış ay için yol gösteren ek cümle: kayıtlı son katsayıların kapsadığı dönem. Mesajın kendisi formülde durur;
     * ek cümle hem sunucuda (hataMetni) hem tarayıcıda (data-katsayi-ipucu) aynı metinle eklenir.
     */
    public static function katsayiIpucu(): string
    {
        $kt = self::katsayilar();
        $son = new \DateTimeImmutable($kt[count($kt) - 1][0]);
        $bitis = \App\Tools\Ihbar\Calculator::addMonths($son, 6)->modify('-1 day');
        return 'Kayıtlı son katsayılar ' . self::AYLAR[(int) $son->format('n') - 1] . '–' . self::AYLAR[(int) $bitis->format('n') - 1] . ' '
            . $bitis->format('Y') . ' aylarına aittir; yıl ve ay olarak bu aylardan birini seçerek hesaplayabilirsiniz.';
    }

    /** Hata mesajı; katsayısı yayımlanmamış ayda katsayiIpucu eklenir. */
    public static function hataMetni(string $mesaj): string
    {
        return str_starts_with($mesaj, self::YAYIMLANMADI) ? rtrim($mesaj) . ' ' . self::katsayiIpucu() : $mesaj;
    }

    /** Bordro yılı: hesap tarihinin yılı (Tax::date; ?donem= seçilmişse o dönemin tarihi, yoksa bugün). İstemci de bunu alır. */
    public static function hesapYili(): int
    {
        return (int) Tax::date()->format('Y');
    }

    /**
     * Yıl seçicideki yıllar: yayındaki parametre dönemleri ve içinde bulunulan yıl. Dönemi olmayan içinde bulunulan yıl da seçilebilir
     * (Ocak'ta yeni yılın dönemi açılmadan önceki yılın Aralık bordrosu ve yeni yılın ayları ayrı ayrı hesaplanabilsin); dönem
     * listesinde olmayan geçmiş yıl sunulmaz, çünkü Tax::setPeriod onu yok sayar ve hesap sessizce bugüne düşerdi.
     * @return list<int>
     */
    public static function yillar(): array
    {
        $y = array_values(array_unique([...Tax::periods(), \App\Core\Saat::yil(), self::hesapYili()]));
        sort($y);
        return $y;
    }

    /** Sayısal girdi formüle: sonlu değilse aralık dışı −1 (koddaki denetimle aynı hata). */
    private static function sn(float $x): float
    {
        return is_finite($x) ? $x : -1.0;
    }

    /**
     * Ön denetim (kodda; formüle girmeyen alanlar) + formül girdileri (formul.json 'girdiler' adlarıyla):
     * donem = hesap yılı (hesapYili) + ay (ayın 1'i), engelli_indirimi = derecenin aylık tutarı. Seçimler metin, sayılar float.
     * @param array<string, mixed> $g yil, ay, engelli_derece ve formül girdileri (donem ve engelli_indirimi hariç)
     * @return array<string, mixed>
     * @throws DogrulamaHatasi
     */
    public static function formulGirdisi(array $g): array
    {
        $ay = (float) $g['ay'];
        if (!(is_finite($ay) && $ay >= 1 && $ay <= 12 && floor($ay) === $ay)) {
            throw new DogrulamaHatasi('Ayı seçin (Ocak–Aralık).', 'ay');
        }
        $d = (float) $g['engelli_derece'];
        if (!(is_finite($d) && $d >= 0 && $d <= 3 && floor($d) === $d)) {
            throw new DogrulamaHatasi('Engellilik derecesini seçin (yok, 1, 2 ya da 3).', 'engelli');
        }
        $out = ['donem' => sprintf('%04d-%02d-01', (int) $g['yil'], (int) $ay)];
        foreach ($g as $k => $v) {
            if (in_array($k, ['yil', 'ay', 'engelli_derece'], true)) {
                continue;
            }
            $out[$k] = is_string($v) ? $v : self::sn((float) $v);
        }
        $out['engelli_indirimi'] = $d > 0 ? self::engelliTutarlari()[(int) $d] : 0.0;
        return $out;
    }

    /**
     * @param array<string, mixed> $g yil, ay, engelli_derece + formül girdileri (donem, engelli_indirimi hariç)
     * @return array<string, mixed> CIKTILAR + donemBaslangic, aylikKatsayi, tabanKatsayi, yanOdemeKatsayi (katsayı satırı; gösterim), kumulatifTahmini
     * @throws \InvalidArgumentException (DogrulamaHatasi: alan adıyla)
     */
    public static function hesapla(array $g): array
    {
        $fg = self::formulGirdisi($g);
        $f = Arac::calistir('memurmaasi', $fg);
        if ($f !== null && array_reduce(self::CIKTILAR, static fn (bool $c, string $k): bool => $c && is_float($f[$k] ?? null), true)) {
            $r = [];
            foreach (self::CIKTILAR as $k) {
                $r[$k] = $f[$k];
            }
        } else {
            $r = self::kod($fg);
        }
        // Gösterim bilgisi (formül çıktısı değil): kullanılan katsayı satırı ve tahmin etiketi
        $satir = self::katsayiSatiri($fg['donem']);
        return $r + ['donemBaslangic' => $satir[0], 'aylikKatsayi' => $satir[1], 'tabanKatsayi' => $satir[2], 'yanOdemeKatsayi' => $satir[3],
            'kumulatifTahmini' => $fg['kumulatif_girildi'] == 0 && (int) $g['ay'] > 1];
    }

    /** Tarihte yürürlükteki katsayı satırı (ilk satırdan önceyse ilk satır). */
    public static function katsayiSatiri(string $tarih): array
    {
        $kt = self::katsayilar();
        $satir = $kt[0];
        foreach ($kt as $r) {
            if ($r[0] <= $tarih) {
                $satir = $r;
            }
        }
        return $satir;
    }

    /** Asgari ücret GV istisnası (Bordro::asgariIstisna ile aynı işlem sırası). */
    private static function asgariGvIstisnasi(float $ay): float
    {
        $a = self::pAsgari();
        $am = $a - Num::round2($a * Tax::sayiParam('sgk_isci_orani', 14) / 100) - Num::round2($a * Tax::sayiParam('issizlik_isci_orani', 1) / 100);
        return Num::round2(Tax::incomeTax($am * ($ay - 1) + $am, 'ucret') - Tax::incomeTax($am * ($ay - 1), 'ucret'));
    }

    private static function pAsgari(): float
    {
        return Tax::sayiParam('asgari_ucret_brut', 33030);
    }

    /**
     * Bir ayın gelir vergisi matrahı, o ayda yürürlükteki katsayılarla (formul.json işlevi ay_matrahi ile aynı işlem sırası).
     * Kayıtlı ilk dönemden önceki ay ilk satırla hesaplanır.
     * @param array<int, array> $kt katsayı tarihçesi
     */
    private static function ayMatrahi(array $g, string $t, array $kt, \Closure $cetvel): float
    {
        $r2 = Num::round2(...);
        $P = self::p(...);
        $satir = self::katsayiSatiri(max($t, $kt[0][0]));
        [, $ak, $tk, $yk] = $satir;
        $eydma = $P('memur_eydma_gostergesi') * $ak;
        $aylik = $r2((float) $cetvel($g['derece'], $g['kademe']) * $ak);
        $ekg = $r2($g['ek_gosterge'] * $ak);
        $taban = $r2($P('memur_taban_gostergesi') * $tk);
        $kidem = $r2(($g['hizmet_yili'] >= $P('memur_kidem_azami_yil') ? $P('memur_kidem_gostergesi_azami') : $g['hizmet_yili'] * $P('memur_kidem_gostergesi_yil')) * $ak);
        $yan = $r2(($g['yan_odeme_puani'] + $g['is_riski_puani'] + $g['temin_guclugu_puani'] + $g['mali_sorumluluk_puani']) * $yk);
        $ohtAsil = $r2($eydma * $g['oht_orani'] / 100);
        $oht = $r2($ohtAsil + $r2($eydma * $g['oht_ilave_puani'] / 100));
        $makam = $r2($g['makam_tazminati']);
        $gvTabi = $r2($aylik + $ekg + $taban + $kidem + $yan + $oht + $makam);
        $pek = $g['rejim'] === '5510' ? $r2($aylik + $ekg + $taban + $kidem + $ohtAsil + $makam) : 0.0;
        $kes = 0.0;
        if ($g['rejim'] === '5434') {
            $yo = 0.0;
            foreach (self::yansimaTablosu() as [$esik, $o]) {
                if ($g['ek_gosterge'] >= $esik) {
                    $yo = $o;
                    break;
                }
            }
            $kes = $r2($r2((float) $cetvel($g['kesenek_derece'], $g['kesenek_kademe']) * $ak) + $ekg + $taban + $kidem + $r2($eydma * $yo / 100));
        }
        $sg = $r2($r2($pek * $P('memur_5510_myo_personel') / 100) + $r2($pek * $P('memur_5510_gss_personel') / 100) + $r2($kes * $P('memur_5434_kesenek') / 100));
        $once = $r2(max(0.0, $gvTabi - $sg - ($g['sendika'] === 'evet' ? $r2($g['sendika_aidati']) : 0.0)));
        return $r2($once - min($g['engelli_indirimi'], $once));
    }

    /** Koddaki (yedek) hesap — formul.json ile aynı sıra, aynı mesaj. */
    private static function kod(array $g): array
    {
        $int = static fn (float $x, float $a, float $b): bool => $x >= $a && $x <= $b && floor($x) === $x;
        $ara = static fn (float $x, float $a, float $b): bool => $x >= $a && $x <= $b;
        $h = static fn (string $m, string $alan) => new DogrulamaHatasi($m, $alan);
        $tarih = $g['donem'];
        $ay = (float) (int) substr($tarih, 5, 2);
        $kt = self::katsayilar();
        if ($tarih < $kt[0][0]) {
            throw $h('Seçilen ay için kayıtlı memur maaş katsayısı yok (kayıtlı ilk dönemden önce).', 'ay');
        }
        $bitis = \App\Tools\Ihbar\Calculator::addMonths(new \DateTimeImmutable($kt[count($kt) - 1][0]), 6)->format('Y-m-d');
        if (!($tarih < $bitis)) {
            throw $h('Bu ay için memur maaş katsayıları henüz yayımlanmadı; Hazine ve Maliye Bakanlığı genelgesi çıkınca hesaplanabilir.', 'ay');
        }
        $rejim = $g['rejim'];
        if ($rejim !== '5510' && $rejim !== '5434') {
            throw $h('Emeklilik rejimini seçin (2008 öncesi 5434 ya da 2008 sonrası 5510).', 'rejim');
        }
        $cetvel = static fn (float $d, float $k): ?int => self::CETVEL[(int) $d][(int) $k - 1] ?? null;
        if (!$int($g['derece'], 1, 15)) {
            throw $h('Dereceyi seçin (1–15).', 'derece');
        }
        if (!$int($g['kademe'], 1, 9)) {
            throw $h('Kademeyi seçin (1–9).', 'kademe');
        }
        if ($cetvel($g['derece'], $g['kademe']) === null) {
            throw $h('Seçilen derecede bu kademe yok (657 sayılı Kanun md. 43, I sayılı cetvel).', 'kademe');
        }
        $k5434 = $rejim === '5434';
        if ($k5434 && !$int($g['kesenek_derece'], 1, 15)) {
            throw $h('Emekli keseneğine esas dereceyi seçin (1–15).', 'kderece');
        }
        if ($k5434 && !$int($g['kesenek_kademe'], 1, 9)) {
            throw $h('Emekli keseneğine esas kademeyi seçin (1–9).', 'kkademe');
        }
        if ($k5434 && $cetvel($g['kesenek_derece'], $g['kesenek_kademe']) === null) {
            throw $h('Emekli keseneğine esas derecede bu kademe yok (657 sayılı Kanun md. 43, I sayılı cetvel).', 'kkademe');
        }
        $denetim = [
            ['ek_gosterge', 0, 10000, false, 'Ek göstergeyi 0 ile 10.000 arasında girin (ek göstergesiz kadroda boş bırakın).', 'ek'],
            ['hizmet_yili', 0, 50, true, 'Hizmet yılını 0 ile 50 arasında tam sayı olarak girin.', 'hizmet'],
            ['yan_odeme_puani', 0, 20000, false, 'Yan ödeme puanını 0 ile 20.000 arasında girin.', 'yan'],
            [['is_riski_puani', 'temin_guclugu_puani', 'mali_sorumluluk_puani'], 0, 20000, false,
                'İş riski, temininde güçlük ve mali sorumluluk puanlarını 0 ile 20.000 arasında girin.', 'risk,temin,mali'],
            ['oht_orani', 0, 1000, false, 'Özel hizmet tazminatı oranını 0 ile 1.000 arasında yüzde olarak girin.', 'oht'],
            ['oht_ilave_puani', 0, 1000, false, 'İlave özel hizmet tazminatı puanını 0 ile 1.000 arasında girin.', 'oht_ilave'],
            ['ek_odeme_orani', 0, 1000, false, 'Ek ödeme oranını 0 ile 1.000 arasında yüzde olarak girin.', 'ekodeme'],
            ['makam_tazminati', 0, 10000000, false, 'Makam, görev ya da temsil tazminatını 0 ile 10.000.000 TL arasında girin.', 'makam'],
        ];
        foreach ($denetim as [$adlar, $a, $b, $tam, $m, $alan]) {
            foreach ((array) $adlar as $ad) {
                if (!($tam ? $int($g[$ad], $a, $b) : $ara($g[$ad], $a, $b))) {
                    throw $h($m, $alan);
                }
            }
        }
        if ($g['medeni'] !== 'bekar' && $g['medeni'] !== 'evli') {
            throw $h('Medeni durumu seçin.', 'medeni');
        }
        if ($g['es_calisiyor'] !== 'hayir' && $g['es_calisiyor'] !== 'evet') {
            throw $h('Eşin çalışma durumunu seçin.', 'es');
        }
        if (!$int($g['cocuk_0_6'], 0, 20)) {
            throw $h('0–6 yaş çocuk sayısını 0 ile 20 arasında girin.', 'c06');
        }
        if (!$int($g['cocuk_6_ustu'], 0, 20)) {
            throw $h('6 yaş üstü çocuk sayısını 0 ile 20 arasında girin.', 'c6');
        }
        if (!($int($g['engelli_cocuk_0_6'], 0, 20) && $g['engelli_cocuk_0_6'] <= $g['cocuk_0_6'])) {
            throw $h('Engelli çocuk sayısı (0–6 yaş), 0–6 yaş çocuk sayısını aşamaz.', 'ec06');
        }
        if (!($int($g['engelli_cocuk_6_ustu'], 0, 20) && $g['engelli_cocuk_6_ustu'] <= $g['cocuk_6_ustu'])) {
            throw $h('Engelli çocuk sayısı (6 yaş üstü), 6 yaş üstü çocuk sayısını aşamaz.', 'ec6');
        }
        if ($g['sendika'] !== 'hayir' && $g['sendika'] !== 'evet') {
            throw $h('Sendika üyeliğini seçin.', 'sendika');
        }
        if (!$ara($g['sendika_aidati'], 0, 1000000)) {
            throw $h('Sendika aidatını 0 ile 1.000.000 TL arasında girin.', 'aidat');
        }
        if ($g['bes'] !== 'hayir' && $g['bes'] !== 'evet') {
            throw $h('BES otomatik katılımı seçin.', 'bes');
        }
        if (!$ara($g['bes_tutari'], 0, 1000000)) {
            throw $h('BES kesintisini 0 ile 1.000.000 TL arasında girin.', 'bes_tutar');
        }
        if (!$ara($g['engelli_indirimi'], 0, 1000000)) {
            throw $h('Seçilen engellilik derecesinin indirim tutarı eksik; maaş hesaplanamadı. Hata bildirin bağlantısından haber verin.', 'engelli'); // ayar: engelli_indirim_tutarlari
        }
        if (!$ara($g['kumulatif_matrah'], 0, 10000000000)) {
            throw $h('Kümülatif vergi matrahını 0 ile 10.000.000.000 TL arasında girin.', 'kumulatif');
        }

        $satir = $kt[0];
        foreach ($kt as $r) {
            if ($r[0] <= $tarih) {
                $satir = $r;
            }
        }
        [, $ak, $tk, $yk] = $satir;
        $P = self::p(...);
        $r2 = Num::round2(...);
        $gosterge = (float) $cetvel($g['derece'], $g['kademe']);
        $eydma = $P('memur_eydma_gostergesi') * $ak;
        $kidemG = $g['hizmet_yili'] >= $P('memur_kidem_azami_yil') ? $P('memur_kidem_gostergesi_azami') : $g['hizmet_yili'] * $P('memur_kidem_gostergesi_yil');
        $aylik = $r2($gosterge * $ak);
        $ekg = $r2($g['ek_gosterge'] * $ak);
        $taban = $r2($P('memur_taban_gostergesi') * $tk);
        $kidem = $r2($kidemG * $ak);
        $puan = $g['yan_odeme_puani'] + $g['is_riski_puani'] + $g['temin_guclugu_puani'] + $g['mali_sorumluluk_puani'];
        $yan = $r2($puan * $yk);
        $ohtAsil = $r2($eydma * $g['oht_orani'] / 100);
        $ohtIlave = $r2($eydma * $g['oht_ilave_puani'] / 100);
        $oht = $r2($ohtAsil + $ohtIlave);
        $makam = $r2($g['makam_tazminati']);
        $ekOdeme = $r2($eydma * $g['ek_odeme_orani'] / 100);
        $ilave = $r2($P('memur_ilave_odeme_gostergesi') * $ak);
        $sendika = $g['sendika'] === 'evet';
        $ts = $sendika ? $r2($P('memur_ts_ikramiyesi_gostergesi') * $ak) : 0.0;
        $es = $g['medeni'] === 'evli' && $g['es_calisiyor'] === 'hayir' ? $r2($P('memur_es_gostergesi') * $ak) : 0.0;
        $cb = $P('memur_cocuk_gostergesi') * $ak;
        $ek = 1 + $P('memur_engelli_cocuk_artis_orani') / 100;
        $kat = $P('memur_cocuk_0_6_kati');
        $cocuk = $r2(($g['cocuk_0_6'] - $g['engelli_cocuk_0_6']) * $r2($cb * $kat) + ($g['cocuk_6_ustu'] - $g['engelli_cocuk_6_ustu']) * $r2($cb)
            + $g['engelli_cocuk_0_6'] * $r2($cb * $kat * $ek) + $g['engelli_cocuk_6_ustu'] * $r2($cb * $ek));
        $gvTabi = $r2($aylik + $ekg + $taban + $kidem + $yan + $oht + $makam);
        $dvMatrah = $r2($gvTabi + $ekOdeme + $ilave + $ts);
        $brut = $r2($dvMatrah + $es + $cocuk);
        $pek = $rejim === '5510' ? $r2($aylik + $ekg + $taban + $kidem + $ohtAsil + $makam) : 0.0;
        $myoP = $r2($pek * $P('memur_5510_myo_personel') / 100);
        $gssP = $r2($pek * $P('memur_5510_gss_personel') / 100);
        $myoI = $r2($pek * $P('memur_5510_myo_isveren') / 100);
        $gssI = $r2($pek * $P('memur_5510_gss_isveren') / 100);
        $yansimaOrani = 0.0;
        if ($k5434) {
            foreach (self::yansimaTablosu() as [$esik, $o]) {
                if ($g['ek_gosterge'] >= $esik) {
                    $yansimaOrani = $o;
                    break;
                }
            }
        }
        $yansima = $r2($eydma * $yansimaOrani / 100);
        $kesG = $k5434 ? (float) $cetvel($g['kesenek_derece'], $g['kesenek_kademe']) : 0.0;
        $kesEsas = $k5434 ? $r2($r2($kesG * $ak) + $ekg + $taban + $kidem + $yansima) : 0.0;
        $kesenek = $r2($kesEsas * $P('memur_5434_kesenek') / 100);
        $kurum = $r2($kesEsas * $P('memur_5434_kurum') / 100);
        $kurumGss = $r2($kesEsas * $P('memur_5434_gss_kurum') / 100);
        $sg = $r2($myoP + $gssP + $kesenek);
        $aidat = $sendika ? $r2($g['sendika_aidati']) : 0.0;
        $once = $r2(max(0.0, $gvTabi - $sg - $aidat));
        $engIndirim = min($g['engelli_indirimi'], $once);
        $gvMatrah = $r2($once - $engIndirim);
        $girildi = $g['kumulatif_girildi'] == 1;
        if ($girildi) {
            $kum = $r2($g['kumulatif_matrah']);
        } else {
            // Tahmini kümülatif: önceki her ayın matrahı, O AYIN katsayılarıyla (formüldeki ay_matrahi + onceki_aylar planı; aynı sıra)
            $t = 0.0;
            for ($m = 1; $m < (int) $ay; $m++) {
                $t += self::ayMatrahi($g, sprintf('%s-%02d-01', substr($tarih, 0, 4), $m), $kt, $cetvel);
            }
            $kum = $r2($t);
        }
        $gvHes = $r2(Tax::incomeTax($kum + $gvMatrah, 'ucret') - Tax::incomeTax($kum, 'ucret'));
        $gvIst = min($gvHes, self::asgariGvIstisnasi($ay));
        $gv = $r2($gvHes - $gvIst);
        $binde = Tax::sayiParam('damga_ucret_binde', 7.59);
        $dvHes = $r2($dvMatrah * $binde / 1000);
        $dvIst = min($dvHes, $r2(self::pAsgari() * $binde / 1000));
        $dv = $r2($dvHes - $dvIst);
        $bes = $g['bes'] === 'evet' ? ($rejim === '5510' ? $r2($pek * $P('memur_bes_orani') / 100) : $r2($g['bes_tutari'])) : 0.0;
        $kesinti = $r2($sg + $gv + $dv + $aidat + $bes);
        $kurumPayi = $r2($myoI + $gssI + $kurum + $kurumGss);
        return ['aylik' => $aylik, 'ek_gosterge_ayligi' => $ekg, 'taban_ayligi' => $taban, 'kidem_ayligi' => $kidem, 'yan_odeme' => $yan,
            'oht' => $oht, 'ek_odeme' => $ekOdeme, 'ilave_odeme' => $ilave, 'ts_ikramiyesi' => $ts, 'es_yardimi' => $es, 'cocuk_yardimi' => $cocuk,
            'gv_matrahina_giren' => $gvTabi, 'dv_matrahi' => $dvMatrah, 'toplam_brut' => $brut,
            'sosyal_guvenlik_matrahi' => $rejim === '5510' ? $pek : $kesEsas, 'yansima' => $yansima, 'sosyal_guvenlik_kesintisi' => $sg,
            'sendika_kesintisi' => $aidat, 'engellilik_indirimi' => $engIndirim, 'gv_matrahi' => $gvMatrah, 'onceki_kumulatif' => $kum,
            'gv_hesaplanan' => $gvHes, 'asgari_gv_istisnasi' => $gvIst, 'gelir_vergisi' => $gv, 'damga_vergisi' => $dv, 'bes_kesintisi' => $bes,
            'toplam_kesinti' => $kesinti, 'net_maas' => $r2($brut - $kesinti), 'kurum_payi' => $kurumPayi, 'isveren_maliyeti' => $r2($brut + $kurumPayi)];
    }
}
