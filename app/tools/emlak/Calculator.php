<?php
declare(strict_types=1);

namespace App\Tools\Emlak;

use App\Core\Formul\Arac;
use App\Core\Num;

/**
 * Emlak vergisi (1319 sayılı Emlak Vergisi Kanunu).
 *
 * - Oranlar (binde): md. 8 bina — mesken 1, diğer binalar 2; md. 18 arazi 1, arsa 3. 5216 sayılı Kanunun uygulandığı büyükşehir
 *   belediye sınırları ve mücavir alanlarda %100 artırımlı (konut 2, işyeri 4, arsa 6, arazi 2).
 * - md. 8/2: gelirsiz, emekli (geliri yalnız SGK aylığı), gazi, engelli, şehit dul ve yetimlerinin Türkiye'deki brüt 200 m²'yi
 *   geçmeyen tek meskeni için oran sıfır uygulanır (hisseli sahiplikte hisseye düşen kısım). Kullanıcı şartları kendisi işaretler.
 * - Geçici md. 23 (7566 s.K., RG 19.12.2025; 89 Seri No.lu EV Genel Tebliği): 2026 bina ve arazi vergi değeri, 2025 vergi değerinin
 *   iki kat fazlasını (= 3 katını) geçemez. Sınır isteğe bağlı "önceki yıl vergi değeri" girildiğinde uygulanır.
 * - md. 29: vergi değerinin hesabında bin liraya, verginin hesaplanmasında bir liraya kadar kesirler dikkate alınmaz.
 * - md. 30: vergi Mart–Mayıs ve Kasım aylarında iki eşit taksitte ödenir.
 * Aynı hesap assets/js/tools/emlak.js içinde birebir tekrarlanır.
 *
 * Formül sistemi: Yönetim → Hesaplama formüllerinde yayında bir sürüm varsa hesap ve doğrulamalar onunla yapılır
 * (ilk tanım app/tools/emlak/formul.json; oranlar ve katsayı parametreler()'den girdi olarak verilir); yoksa ya da formül
 * hata verirse aşağıdaki kod (yedek) çalışır.
 */
final class Calculator
{
    public const TURLER = ['konut' => 'Konut', 'isyeri' => 'İşyeri', 'arsa' => 'Arsa', 'arazi' => 'Arazi'];
    public const UZUN = ['konut' => 'Konut (mesken)', 'isyeri' => 'İşyeri ve diğer binalar', 'arsa' => 'Arsa', 'arazi' => 'Arazi'];
    public const VARSAYILAN = ['konut' => 1.0, 'isyeri' => 2.0, 'arsa' => 3.0, 'arazi' => 1.0, 'artirim' => 100.0, 'sinirKat' => 3.0];

    public const BICIM_HATA = 'Tutarları yalnızca rakam ve ondalık için virgülle girin (ör. 2.500.000).';
    public const TUR_HATA = 'Taşınmaz türünü seçin (konut, işyeri, arsa veya arazi).';
    public const DEGER_HATA = 'Vergi değerini girin (0\'dan büyük olmalı).';
    public const YONTEM_HATA = 'Vergi değerini girin veya "m² × birim değer" seçeneğini işaretleyin.';
    public const BINA_HATA = 'Bina (konut, işyeri) vergi değeri m² × birim değerle bulunamaz; e-Devlet\'teki veya belediyedeki vergi değerini girin.';
    public const M2_HATA = 'Yüzölçümünü (m²) girin (0\'dan büyük olmalı).';
    public const BIRIM_HATA = 'Metrekare birim değerini girin (0\'dan büyük olmalı).';
    public const HISSE_HATA = 'Hisse oranı 0\'dan büyük, en fazla 100 olmalıdır.';
    public const ONCEKI_HATA = 'Önceki yıl vergi değeri 0\'dan büyük olmalıdır.';

    /** Hata metni öneki → hatalı alan(lar) (görünüm ve JS aynı tabloyu kullanır). */
    public const HATA_ALAN = [
        'Tutarları' => ['deger', 'm2', 'birim', 'hisse', 'onceki'],
        'Taşınmaz türünü' => ['tur'],
        'Bina (konut' => ['yontem'],
        'Vergi değerini' => ['deger'],
        'Yüzölçümünü' => ['m2'],
        'Metrekare birim' => ['birim'],
        'Hisse oranı' => ['hisse'],
        'Önceki yıl' => ['onceki'],
    ];

    /**
     * Parametre paketi (Tax değerlerinden).
     * @return array{konut: float, isyeri: float, arsa: float, arazi: float, artirim: float, sinirKat: float}
     */
    public static function parametreler(callable $get): array
    {
        $out = [];
        $keys = ['konut' => 'emlak_oran_konut', 'isyeri' => 'emlak_oran_isyeri', 'arsa' => 'emlak_oran_arsa', 'arazi' => 'emlak_oran_arazi',
            'artirim' => 'emlak_buyuksehir_artirim', 'sinirKat' => 'emlak_sinir_kat'];
        foreach ($keys as $k => $key) {
            $raw = trim((string) $get($key, (string) self::VARSAYILAN[$k]));
            $v = Num::parse(str_replace('.', ',', $raw));
            // Artış sınırı katsayısı boş veya 0 ise sınır uygulanmaz (alan gizlenir).
            if ($k === 'sinirKat' && $raw === '') {
                $out[$k] = 0.0;
                continue;
            }
            $out[$k] = $v !== null && is_finite($v) && $v >= 0 ? $v : self::VARSAYILAN[$k];
        }
        return $out;
    }

    /**
     * JS kapalıyken gelen form değerlerini çözer ve hesaplar.
     * @param array<string, mixed> $q
     * @return array{in: array<string, string>, sonuc: ?array, hata: ?string, girdi: bool}
     */
    public static function form(array $q, array $p): array
    {
        $s = static fn (string $k, string $d = ''): string => trim((string) ($q[$k] ?? $d));
        $in = [
            'tur' => $s('tur', 'konut'),
            'bs' => $s('bs', '1') === '0' ? '0' : '1',
            'yontem' => $s('yontem', 'deger') === 'birim' ? 'birim' : 'deger',
            'deger' => $s('deger'),
            'm2' => $s('m2'),
            'birim' => $s('birim'),
            'hisse' => $s('hisse', '100'),
            'onceki' => $s('onceki'),
            'muaf' => $s('muaf') === '1' ? '1' : '',
        ];
        $birimDolu = $in['m2'] !== '' || $in['birim'] !== '';
        $girdi = $in['yontem'] === 'deger' ? $in['deger'] !== '' || $birimDolu : $birimDolu;
        $sonuc = null;
        $hata = null;
        if ($in['yontem'] === 'deger' && $in['deger'] === '' && $birimDolu) {
            // JS kapalıyken iki blok birlikte görünür; yöntem seçilmeden yalnız m² ve birim doldurulmuş.
            $hata = self::YONTEM_HATA;
        } elseif ($girdi) {
            try {
                $sonuc = self::coz($in, $p);
            } catch (\InvalidArgumentException $e) {
                $hata = $e->getMessage();
            }
        }
        return ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'girdi' => $girdi];
    }

    /** Metin girdilerini sayıya çevirip hesapla()'ya verir (hata sırası JS ile aynı). */
    public static function coz(array $in, array $p): array
    {
        if (!isset(self::TURLER[$in['tur']])) {
            throw new \InvalidArgumentException(self::TUR_HATA);
        }
        if ($in['yontem'] === 'birim' && self::bina($in['tur'])) {
            throw new \InvalidArgumentException(self::BINA_HATA);
        }
        $alanlar = $in['yontem'] === 'birim' ? ['m2', 'birim', 'hisse'] : ['deger', 'hisse'];
        if ($p['sinirKat'] > 0) {
            $alanlar[] = 'onceki';
        }
        $n = [];
        foreach ($alanlar as $a) {
            $n[$a] = Num::parse($in[$a]);
            if ($n[$a] !== null && is_nan($n[$a])) {
                throw new \InvalidArgumentException(self::BICIM_HATA);
            }
        }
        if ($in['yontem'] === 'birim') {
            if (!Num::valid($n['m2'], 1e-9, 1e9)) {
                throw new \InvalidArgumentException(self::M2_HATA);
            }
            if (!Num::valid($n['birim'], 1e-9, 1e9)) {
                throw new \InvalidArgumentException(self::BIRIM_HATA);
            }
            $deger = null;
        } else {
            $deger = $n['deger'];
        }
        return self::hesapla($in['tur'], $in['bs'] === '1', $deger, $n['hisse'] ?? 100.0, $in['muaf'] === '1', $n['onceki'] ?? null, $p,
            $n['m2'] ?? null, $n['birim'] ?? null);
    }

    /**
     * @param ?float $deger vergi değeri (TL); null ise m2 × birim değer kullanılır
     * @return array{hesaplanan: float, sinir: ?float, sinirli: bool, uygulanan: float, payDeger: float, oran: float,
     *               vergi: float, taksit1: float, taksit2: float, muafUygulandi: bool, hisse: float, tur: string, bs: bool}
     * @throws \InvalidArgumentException
     */
    public static function hesapla(string $tur, bool $bs, ?float $deger, float $hisse, bool $muaf, ?float $onceki, array $p,
        ?float $m2 = null, ?float $birim = null): array
    {
        // Boş, sayı olmayan ya da sonlu olmayan değer formüle −1 olarak verilir (koddaki denetimle aynı hata).
        $sn = static fn (?float $x): float => $x !== null && is_finite($x) && abs($x) <= 1e18 ? $x : -1.0;
        $f = Arac::sayilar('emlak', [
            'tur' => $tur, 'buyuksehir' => $bs ? 1 : 0, 'yontem' => $deger === null ? 'birim' : 'deger', 'deger' => $sn($deger),
            'm2' => $sn($m2), 'birim_deger' => $sn($birim), 'hisse' => $sn($hisse), 'muaf' => $muaf ? 1 : 0,
            'onceki_var' => $onceki === null ? 0 : 1, 'onceki' => $sn($onceki),
            'oran_konut' => $p['konut'], 'oran_isyeri' => $p['isyeri'], 'oran_arsa' => $p['arsa'], 'oran_arazi' => $p['arazi'],
            'buyuksehir_artirim' => $p['artirim'], 'sinir_kat' => $p['sinirKat'],
        ], ['hesaplanan', 'sinir', 'sinirli', 'uygulanan', 'payDeger', 'oran', 'muafUygulandi', 'vergi', 'taksit1', 'taksit2']);
        if ($f !== null) {
            return [
                'hesaplanan' => $f['hesaplanan'],
                'sinir' => $onceki !== null && $p['sinirKat'] > 0 ? $f['sinir'] : null,
                'sinirli' => $f['sinirli'] !== 0.0,
                'uygulanan' => $f['uygulanan'],
                'payDeger' => $f['payDeger'],
                'oran' => $f['oran'],
                'vergi' => $f['vergi'],
                'taksit1' => $f['taksit1'],
                'taksit2' => $f['taksit2'],
                'muafUygulandi' => $f['muafUygulandi'] !== 0.0,
                'hisse' => $hisse,
                'tur' => $tur,
                'bs' => $bs,
            ];
        }
        if (!isset(self::TURLER[$tur])) {
            throw new \InvalidArgumentException(self::TUR_HATA);
        }
        if ($deger === null) {
            if (self::bina($tur)) {
                throw new \InvalidArgumentException(self::BINA_HATA);
            }
            if (!Num::valid($m2, 1e-9, 1e9)) {
                throw new \InvalidArgumentException(self::M2_HATA);
            }
            if (!Num::valid($birim, 1e-9, 1e9)) {
                throw new \InvalidArgumentException(self::BIRIM_HATA);
            }
            // md. 29: vergi değerinin hesabında bin liraya kadar kesirler dikkate alınmaz
            $hesaplanan = floor($m2 * $birim / 1000 + 1e-9) * 1000;
            if ($hesaplanan <= 0) {
                throw new \InvalidArgumentException(self::DEGER_HATA);
            }
        } else {
            if (!Num::valid($deger, 1e-9, 1e12)) {
                throw new \InvalidArgumentException(self::DEGER_HATA);
            }
            $hesaplanan = $deger;
        }
        if (!is_finite($hisse) || $hisse <= 0 || $hisse > 100) {
            throw new \InvalidArgumentException(self::HISSE_HATA);
        }
        if ($p['sinirKat'] <= 0) {
            $onceki = null; // sınır parametresi kapalı
        }
        if ($onceki !== null && !Num::valid($onceki, 1e-9, 1e12)) {
            throw new \InvalidArgumentException(self::ONCEKI_HATA);
        }
        $sinir = $onceki !== null ?floor($onceki * $p['sinirKat'] / 1000 + 1e-9) * 1000 : null;
        $sinirli = $sinir !== null && $hesaplanan > $sinir;
        $uygulanan = $sinirli ? $sinir : $hesaplanan;
        $payDeger = $uygulanan * $hisse / 100;
        $muafUygulandi = $muaf && $tur === 'konut';
        $oran = $muafUygulandi ? 0.0 : $p[$tur] * ($bs ? 1 + $p['artirim'] / 100 : 1);
        // md. 29: verginin hesaplanmasında bir liraya kadar kesirler dikkate alınmaz
        $vergi = floor($payDeger * $oran / 1000 + 1e-9);
        $t1 = floor($vergi * 100 / 2) / 100;
        return [
            'hesaplanan' => (float) $hesaplanan,
            'sinir' => $sinir === null ? null : (float) $sinir,
            'sinirli' => $sinirli,
            'uygulanan' => (float) $uygulanan,
            'payDeger' => (float) $payDeger,
            'oran' => (float) $oran,
            'vergi' => (float) $vergi,
            'taksit1' => (float) $t1,
            'taksit2' => (float) ($vergi - $t1),
            'muafUygulandi' => $muafUygulandi,
            'hisse' => $hisse,
            'tur' => $tur,
            'bs' => $bs,
        ];
    }

    /** Bina mı? Bina vergi değeri inşaat maliyeti + arsa payıyla bulunur; m² × birim değer yöntemi yalnız arsa/arazi içindir. */
    public static function bina(string $tur): bool
    {
        return $tur === 'konut' || $tur === 'isyeri';
    }
}
