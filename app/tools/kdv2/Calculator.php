<?php
declare(strict_types=1);

namespace App\Tools\Kdv2;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Num;
use App\Core\Tax;

/**
 * Sorumlu sıfatıyla KDV (KDV-2) ve yurt dışı hizmet stopajı — bilgilendirme amaçlı.
 *
 *  KDVK md. 9/1: yurt dışından alınan ve Türkiye'de yararlanılan hizmette KDV alıcıca (tam tevkifat) 2 No.lu beyannameyle ödenir.
 *  KVK md. 30 / 2009/14593 s. BKK (dar mükellef kurum), GVK md. 94 / 2009/14592 s. BKK (dar mükellef gerçek kişi): vergi kesintisi.
 *    tutar_tl = kuruş(tutar × kur)
 *    brüt     = net ödemede kuruş(net / (1 − s)), brüt ödemede tutar_tl;  stopaj = net: kuruş(brüt − net) · brüt: kuruş(brüt × s)
 *    KDV-2    = kuruş(brüt × KDV oranı) (KDVK md. 24/b: stopaj matraha dahil); Türkiye'de yararlanılmıyorsa 0
 *  Stopaj oranı: kullanıcı girdisi (ÇVÖA); boşsa ödeme türünün Yıllık Parametreler'deki oranı (kdv2_stopaj_*).
 *
 * Formül sistemi: yayında sürüm varsa onunla (formul.json); yoksa ya da hata verirse kod() aynı sırayla hesaplar.
 * assets/js/tools/kdv2.js birebir tekrarlar.
 */
final class Calculator
{
    /** Ödeme türü → [etiket, parametre anahtarı (null: oran 0 / kullanıcı)]. */
    public const TURLER = [
        'sm_kurum' => ['Serbest meslek, danışmanlık — yabancı şirket', 'kdv2_stopaj_serbest_meslek_kurum'],
        'gh_kurum' => ['Yazılım lisansı, telif, marka, know-how — yabancı şirket', 'kdv2_stopaj_gayrimaddi_kurum'],
        'reklam_kurum' => ['İnternet reklam hizmeti — yabancı şirket', 'kdv2_stopaj_reklam_kurum'],
        'kira_kurum' => ['Gayrimenkul kirası — yabancı şirket', 'kdv2_stopaj_kira_kurum'],
        'sm_gercek' => ['Serbest meslek — yurt dışında yaşayan gerçek kişi', 'kdv2_stopaj_serbest_meslek_gercek'],
        'diger' => ['Diğer hizmet (ticari kazanç; stopaj yok)', null],
        'ozel' => ['Oranı kendim gireceğim', null],
    ];
    public const PARAMETRELER = ['kdv2_stopaj_serbest_meslek_kurum', 'kdv2_stopaj_gayrimaddi_kurum', 'kdv2_stopaj_reklam_kurum',
        'kdv2_stopaj_kira_kurum', 'kdv2_stopaj_serbest_meslek_gercek'];
    public const VARSAYILANLAR = ['kdv2_stopaj_serbest_meslek_kurum' => 20.0, 'kdv2_stopaj_gayrimaddi_kurum' => 20.0, 'kdv2_stopaj_reklam_kurum' => 15.0,
        'kdv2_stopaj_kira_kurum' => 20.0, 'kdv2_stopaj_serbest_meslek_gercek' => 20.0];
    public const CIKTILAR = ['tablo_orani', 'stopaj_orani', 'tutar_tl', 'brut', 'stopaj', 'karsi_tarafa', 'kdv2', 'toplam_odeme'];
    public const ALANLAR = ['tutar', 'kur', 'stopaj', 'kdv'];

    /** @return array<int, int|float> */
    public static function kdvSecenekleri(): array
    {
        return [0, ...Tax::kdvOranlari()];
    }

    /** @return array<string, float> */
    public static function params(): array
    {
        $p = [];
        foreach (self::VARSAYILANLAR as $k => $v) {
            $p[$k] = Tax::sayiParam($k, $v);
        }
        return $p;
    }

    private static function sayi(string $s, float $bos): float
    {
        if ($s === '') {
            return $bos;
        }
        $x = Num::parse($s);
        return $x !== null && is_finite($x) && abs($x) <= 1e18 ? $x : -2.0;
    }

    /**
     * Form değerlerinden formül girdileri. Stopaj boş → −1 (parametredeki oran), geçersiz → −2; kur boş → 1.
     * @param array<string, mixed> $q
     * @return array<string, float|string>
     */
    public static function girdi(array $q): array
    {
        $s = static fn (string $k): string => is_string($q[$k] ?? null) ? trim($q[$k]) : '';
        $kdv = Num::parse($s('kdv') === '' ? Tax::get('kdv_genel', '20') : $s('kdv'));
        $kdvOk = $kdv !== null && is_finite($kdv) && in_array($kdv, array_map('floatval', self::kdvSecenekleri()), true);
        $tutar = self::sayi($s('tutar'), -1.0);
        $kur = self::sayi($s('kur'), 1.0);
        return [
            'tur' => array_key_exists($s('tur'), self::TURLER) ? $s('tur') : 'gh_kurum',
            'tutar_turu' => $s('tutar_turu') === 'net' ? 'net' : 'brut',
            'tutar' => $tutar === -2.0 ? -1.0 : $tutar,
            'stopaj_girilen' => self::sayi($s('stopaj'), -1.0),
            'kur' => $kur === -2.0 ? -1.0 : $kur,
            'kdv_orani' => $kdvOk ? (float) $kdv : -1.0,
            // İşaret kutusu: formda hiç gönderim yoksa (ilk açılış) işaretli kabul edilir
            'faydalanma' => ($q['tutar'] ?? null) === null || $s('faydalanma') === '1' ? 'evet' : 'hayir',
        ];
    }

    /**
     * @param array<string, float|string> $f
     * @return array<string, float>
     */
    public static function hesapla(array $f): array
    {
        try {
            $r = Arac::sayilar('kdv2', $f, self::CIKTILAR);
        } catch (DogrulamaHatasi $e) {
            throw new \InvalidArgumentException($e->getMessage(), self::alanKodu($e->alan));
        }
        return $r ?? self::kod($f, self::params());
    }

    private static function alanKodu(?string $alan): int
    {
        $i = array_search($alan === null ? 'tutar' : explode(',', $alan)[0], self::ALANLAR, true);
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
        if (!($f['tutar'] > 0 && $f['tutar'] <= 1e12)) {
            self::hata('Tutarı girin; 0\'dan büyük olmalı.', 'tutar');
        }
        if (!($f['kur'] > 0 && $f['kur'] <= 1e6)) {
            self::hata('Kuru girin; 0\'dan büyük olmalı (TL ödemede boş bırakın).', 'kur');
        }
        if ($f['tur'] === 'ozel' && $f['stopaj_girilen'] == -1) {
            self::hata('Stopaj oranını girin (anlaşma veya özel oran).', 'stopaj');
        }
        if (!($f['stopaj_girilen'] == -1 || ($f['stopaj_girilen'] >= 0 && $f['stopaj_girilen'] < 100))) {
            self::hata('Stopaj oranı %0 ile %99,99 arasında olmalı.', 'stopaj');
        }
        if (!($f['kdv_orani'] >= 0 && $f['kdv_orani'] <= 100)) {
            self::hata('KDV oranını listeden seçin.', 'kdv');
        }
        $anahtar = self::TURLER[$f['tur']][1] ?? null;
        $tablo = $anahtar === null ? 0.0 : $p[$anahtar];
        $oran = ($f['stopaj_girilen'] >= 0 ? (float) $f['stopaj_girilen'] : $tablo) + 0.0; // −0 → 0 (formülle aynı)
        $tl = Num::round2($f['tutar'] * $f['kur']);
        $net = $f['tutar_turu'] === 'net';
        $brut = $net ? Num::round2($tl / (1 - $oran / 100)) : $tl;
        $stopaj = $net ? Num::round2($brut - $tl) : Num::round2($brut * $oran / 100);
        $karsi = Num::round2($brut - $stopaj);
        $kdv2 = $f['faydalanma'] === 'evet' ? Num::round2($brut * $f['kdv_orani'] / 100) : 0.0;
        return ['tablo_orani' => $tablo, 'stopaj_orani' => $oran, 'tutar_tl' => $tl, 'brut' => $brut, 'stopaj' => $stopaj, 'karsi_tarafa' => $karsi,
            'kdv2' => $kdv2, 'toplam_odeme' => Num::round2($karsi + $stopaj + $kdv2)];
    }

    /**
     * @param array<string, float|string> $f
     * @param array<string, float> $r
     * @return string[]
     */
    public static function notlar(array $f, array $r): array
    {
        $n = [];
        if ($f['faydalanma'] === 'hayir') {
            $n[] = 'Hizmetten tamamen yurt dışında yararlanılıyorsa KDV-2 doğmaz (KDVK md. 6/b); vergi kesintisi yükümlülüğü ayrıca değerlendirilir.';
        }
        if ($f['tutar_turu'] === 'net') {
            $n[] = 'Stopajı siz üstlendiğiniz için brüt bedel, karşı tarafa ödenecek net tutardan hesaplandı; KDV-2 matrahı stopaj dahil brüt bedeldir.';
        }
        if ($f['tur'] === 'diger') {
            $n[] = 'Ticari kazanç niteliğindeki hizmetlerde (bulut barındırma, kargo vb.) dar mükellef kurumdan genellikle vergi kesintisi yapılmaz; ödemenin niteliğini kontrol edin.';
        } elseif ($f['tur'] !== 'ozel' && $f['stopaj_girilen'] >= 0 && $r['stopaj_orani'] > $r['tablo_orani']) {
            $n[] = 'Girdiğiniz oran iç mevzuattaki %' . Num::format($r['tablo_orani']) . ' oranından yüksek. Anlaşmalar iç mevzuat oranını artırmaz; oranı kontrol edin.';
        }
        if ($f['stopaj_girilen'] >= 0 && $r['stopaj_orani'] < $r['tablo_orani']) {
            $n[] = 'Anlaşma (ÇVÖA) oranı için karşı tarafın mukimlik belgesi gerekir.';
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
        $in = ['tur' => $f['tur'], 'tutar_turu' => $f['tutar_turu'], 'tutar' => $s('tutar'), 'stopaj' => $s('stopaj'), 'kur' => $s('kur'),
            'kdv' => $s('kdv') === '' ? Tax::get('kdv_genel', '20') : $s('kdv'), 'faydalanma' => $f['faydalanma'] === 'evet' ? '1' : ''];
        if ($in['tutar'] === '') {
            $gonderildi = array_key_exists('tutar', $q) && $q['tutar'] !== null;
            return ['in' => $in, 'f' => $f, 'sonuc' => null, 'notlar' => [], 'hata' => $gonderildi ? 'Tutarı girin; 0\'dan büyük olmalı.' : null, 'hataAlan' => 'tutar'];
        }
        try {
            $r = self::hesapla($f);
            return ['in' => $in, 'f' => $f, 'sonuc' => $r, 'notlar' => self::notlar($f, $r), 'hata' => null, 'hataAlan' => ''];
        } catch (\InvalidArgumentException $e) {
            return ['in' => $in, 'f' => $f, 'sonuc' => null, 'notlar' => [], 'hata' => $e->getMessage(), 'hataAlan' => self::ALANLAR[$e->getCode()] ?? 'tutar'];
        }
    }
}
