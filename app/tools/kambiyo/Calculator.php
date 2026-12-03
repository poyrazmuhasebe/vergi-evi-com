<?php
declare(strict_types=1);

namespace App\Tools\Kambiyo;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Num;
use App\Core\Tax;

/**
 * Kambiyo vergisi (kambiyo muamelelerinde BSMV) — bilgilendirme amaçlı.
 *
 *  Dayanak: 6802 s. Gider Vergileri K. md. 33; 98/11591 s. BKK eki md. 1/1-(e) (3031 s. CK, RG 30.09.2020: binde 2).
 *  Vergi bankanın döviz SATIŞ tutarı üzerinden alınır (müşterinin döviz alımı). Döviz bozdurma ve sıfır oranlı alıcılar vergisizdir.
 *    İleri: satış = kuruş(miktar × kur) · BSMV = kuruş(satış × binde / 1000) · toplam = satış + BSMV
 *    Ters (TL bütçe B): satış = kuruş(B / (1 + oran)); satış + BSMV > B ise kuruş farkı satıştan düşülür; döviz = aşağı(satış / kur; 2)
 *
 * Oran Yıllık Parametreler → kambiyo_bsmv_binde (formülde param.kambiyo_bsmv_binde; kodda Tax::sayiParam ile aynı değer).
 * Formül sistemi: yayında sürüm varsa doğrulamalar ve tutarlar onunla (formul.json); yoksa ya da formül hata verirse kod() (yedek)
 * aynı doğrulama sırası, aynı mesajlar ve aynı işlem sırasıyla hesaplar. assets/js/tools/kambiyo.js birebir tekrarlar.
 */
final class Calculator
{
    public const KIPLER = ['miktar', 'butce'];
    public const YONLER = ['alis', 'bozdurma'];
    /** Alıcı türü → sıfır oranlı mı (98/11591 eki md. 1/1-e alt bentleri). */
    public const ALICILAR = [
        'genel' => 'Gerçek kişi ya da diğer işletme',
        'sanayi' => 'Sanayi sicil belgeli işletme (oran sıfır)',
        'ihracatci' => 'İhracatçı birliğine üye ihracatçı (oran sıfır)',
        'diger_sifir' => 'Diğer sıfır oranlı işlem (banka, döviz kredisi ödemesi vb.)',
    ];
    public const PARAMETRELER = ['kambiyo_bsmv_binde'];
    public const VARSAYILAN_BINDE = 2.0;
    public const CIKTILAR = ['vergi_binde', 'satis_tutari', 'bsmv', 'toplam', 'doviz', 'kurus_farki'];
    /** Hata alanı → form alanı (getCode sırası). */
    public const ALANLAR = ['miktar', 'butce', 'kur'];

    /** @return array<string, float> */
    public static function params(): array
    {
        return ['kambiyo_bsmv_binde' => Tax::sayiParam('kambiyo_bsmv_binde', self::VARSAYILAN_BINDE)];
    }

    /** Zorunlu sayı: boş, sayı olmayan, sonsuz ya da 10¹⁸'i aşan → −1 (doğrulama hatası). */
    private static function zorunlu(?float $x): float
    {
        return $x !== null && is_finite($x) && abs($x) <= 1e18 ? $x : -1.0;
    }

    /**
     * Form değerlerinden (metin) formül girdileri. Seçimler listede değilse varsayılana döner.
     * @param array<string, mixed> $q
     * @return array<string, float|string>
     */
    public static function girdi(array $q): array
    {
        $s = static fn (string $k): string => is_string($q[$k] ?? null) ? trim($q[$k]) : '';
        $kip = in_array($s('kip'), self::KIPLER, true) ? $s('kip') : 'miktar';
        $alici = array_key_exists($s('alici'), self::ALICILAR) ? $s('alici') : 'genel';
        return [
            'kip' => $kip,
            'yon' => $s('yon') === 'bozdurma' ? 'bozdurma' : 'alis',
            'sifir_oran' => $alici === 'genel' ? 'hayir' : 'evet',
            'miktar' => $kip === 'miktar' ? self::zorunlu(Num::parse($s('miktar'))) : 0.0,
            'butce' => $kip === 'butce' ? self::zorunlu(Num::parse($s('butce'))) : 0.0,
            'kur' => self::zorunlu(Num::parse($s('kur'))),
        ];
    }

    /**
     * Yayındaki formülle (yoksa koddaki yedek hesapla) tutarlar. Doğrulama hatası InvalidArgumentException (alan getCode ile ALANLAR sırası).
     * @param array<string, float|string> $f girdi() çıktısı
     * @return array<string, float>
     */
    public static function hesapla(array $f): array
    {
        try {
            $r = Arac::sayilar('kambiyo', $f, self::CIKTILAR);
        } catch (DogrulamaHatasi $e) {
            throw new \InvalidArgumentException($e->getMessage(), self::alanKodu($e->alan));
        }
        return $r ?? self::kod($f, self::params());
    }

    private static function alanKodu(?string $alan): int
    {
        $i = array_search($alan === null ? 'miktar' : explode(',', $alan)[0], self::ALANLAR, true);
        return $i === false ? 0 : (int) $i;
    }

    /** @throws \InvalidArgumentException */
    private static function hata(string $mesaj, string $alan): never
    {
        throw new \InvalidArgumentException($mesaj, self::alanKodu($alan));
    }

    /**
     * Koddaki (yedek) hesap — formul.json ile aynı doğrulama sırası, mesajlar ve işlem sırası.
     * @param array<string, float|string> $f
     * @param array<string, float> $p
     * @return array<string, float>
     */
    public static function kod(array $f, array $p): array
    {
        if (!($f['kip'] === 'butce' || ($f['miktar'] > 0 && $f['miktar'] <= 1e12))) {
            self::hata('Döviz miktarını girin; 0\'dan büyük olmalı.', 'miktar');
        }
        if (!($f['kip'] === 'miktar' || ($f['butce'] > 0 && $f['butce'] <= 1e12))) {
            self::hata('TL bütçeyi girin; 0\'dan büyük olmalı.', 'butce');
        }
        if (!($f['kur'] > 0 && $f['kur'] <= 1e6)) {
            self::hata('Bankanın döviz satış kurunu girin (ör. 42,5000); 0\'dan büyük olmalı.', 'kur');
        }
        $binde = $f['yon'] === 'bozdurma' || $f['sifir_oran'] === 'evet' ? 0.0 : $p['kambiyo_bsmv_binde'];
        $oran = $binde / 1000;
        $ters = $f['kip'] === 'butce';
        $satisIlk = $ters ? Num::round2($f['butce'] / (1 + $oran)) : Num::round2($f['miktar'] * $f['kur']);
        $bsmvIlk = Num::round2($satisIlk * $oran);
        $fark = $ters ? max(0, Num::round2($satisIlk + $bsmvIlk - $f['butce'])) : 0.0;
        $satis = Num::round2($satisIlk - $fark);
        $bsmv = Num::round2($satis * $oran);
        return [
            'vergi_binde' => (float) $binde,
            'satis_tutari' => $satis,
            'bsmv' => $bsmv,
            'toplam' => Num::round2($satis + $bsmv),
            'doviz' => $ters ? floor($satis / $f['kur'] * 100) / 100 : (float) $f['miktar'],
            'kurus_farki' => (float) $fark,
        ];
    }

    /**
     * Sonuca eşlik eden notlar (koddan).
     * @param array<string, float|string> $f
     * @param array<string, float> $r
     * @return string[]
     */
    public static function notlar(array $f, array $r, string $alici): array
    {
        $n = [];
        if ($f['yon'] === 'bozdurma') {
            $n[] = 'Döviz bozdurmada (bankaya döviz satışı) kambiyo vergisi alınmaz; vergi yalnız bankanın size döviz sattığı işlemde doğar.';
        } elseif ($alici !== 'genel') {
            $n[] = 'Sıfır oran için belge şartını (sanayi sicil belgesi, ihracatçı birliği üyeliği vb.) banka arar; araç yalnız seçiminizi uygular.';
        }
        if ($f['kip'] === 'butce') {
            $n[] = 'Bankalar genellikle kesirli döviz satmaz; alınabilecek döviz aşağı yuvarlandı. Bankanın kur makası ve masrafları hesaba katılmadı.';
            if ($r['kurus_farki'] > 0) {
                $n[] = 'Toplamın bütçeyi aşmaması için satış tutarından ' . Num::format($r['kurus_farki']) . ' TL kuruş farkı düşüldü.';
            }
        }
        return $n;
    }

    /**
     * @param array<string, mixed> $q
     * @return array{in: array<string, string>, f: array, sonuc: ?array, notlar: string[], hata: ?string, hataAlan: string}
     */
    public static function sorgu(array $q): array
    {
        $s = static fn (string $k): string => is_string($q[$k] ?? null) ? trim($q[$k]) : '';
        $f = self::girdi($q);
        $alici = array_key_exists($s('alici'), self::ALICILAR) ? $s('alici') : 'genel';
        $in = ['kip' => $f['kip'], 'yon' => $f['yon'], 'alici' => $alici, 'miktar' => $s('miktar'), 'butce' => $s('butce'), 'kur' => $s('kur')];
        $ana = $f['kip'] === 'butce' ? 'butce' : 'miktar';
        if ($in[$ana] === '') {
            $gonderildi = array_key_exists($ana, $q) && $q[$ana] !== null;
            return ['in' => $in, 'f' => $f, 'sonuc' => null, 'notlar' => [],
                'hata' => $gonderildi ? ($ana === 'butce' ? 'TL bütçeyi girin; 0\'dan büyük olmalı.' : 'Döviz miktarını girin; 0\'dan büyük olmalı.') : null, 'hataAlan' => $ana];
        }
        try {
            $r = self::hesapla($f);
            return ['in' => $in, 'f' => $f, 'sonuc' => $r, 'notlar' => self::notlar($f, $r, $alici), 'hata' => null, 'hataAlan' => ''];
        } catch (\InvalidArgumentException $e) {
            return ['in' => $in, 'f' => $f, 'sonuc' => null, 'notlar' => [], 'hata' => $e->getMessage(), 'hataAlan' => self::ALANLAR[$e->getCode()] ?? 'miktar'];
        }
    }
}
