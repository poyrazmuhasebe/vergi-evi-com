<?php
declare(strict_types=1);

namespace App\Tools\Etebligat;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Formul\Plan;
use App\Core\Num;
use App\Core\Tax;
use App\Tools\Isgunu\Calculator as Isgunu;

/**
 * e-Tebligat tebliğ tarihi ve süre sonları — bilgilendirme amaçlı.
 *
 *  VUK md. 107/A (7587 s. K. md. 9 ile değişik, yürürlük 01.07.2026): elektronik tebligat, muhataba iletildiği tarihi izleyen
 *  5. günün sonunda yapılmış sayılır. Araç 5. günü tatil nedeniyle uzatmaz (yalnız uyarır).
 *  Süreler tebliği izleyen günden başlar: son gün = tebliğ + gün (VUK md. 18, İYUK md. 8/1). İYUK sürelerinde son gün 20.07–31.08
 *  adli ara vermeye rastlarsa ara verme bitiminden itibaren 7 gün uzar (İYUK md. 8/3, 61). Son gün hafta sonu ya da tam gün resmî
 *  tatilse izleyen ilk iş günü (İYUK md. 8/2, VUK md. 18). Yarım günler (arife, 28 Ekim) iş günü sayılır.
 *  Mali tatil (5604 s. K. md. 1, 1–20 Temmuz): tebliğ tatildeyse süre tatil sonundan işler (1/5); vergi davası süresi tatilde işlemez (1/3);
 *  uzlaşma ve cezada indirim başvurusunun son günü tatildeyse 7 gün uzar (1/2-c); tatil bitimini izleyen 5 gün içinde biten süre 5. günde
 *  biter (1/6); ÖTV, BSMV, ÖİV, şans oyunları, gümrük ve yerel vergilerde uygulanmaz (1/7, kullanıcı seçer).
 *  Tatil listesi İş günü aracının kurallarıyla (Isgunu\Calculator::tatiller + isgunu_dini_bayramlar) üretilir.
 *
 * Formül sistemi: yayında sürüm varsa onunla (formul.json); yoksa ya da hata verirse kod() aynı kurallarla hesaplar.
 * assets/js/tools/etebligat.js birebir tekrarlar.
 */
final class Calculator
{
    public const BELGELER = [
        'ihbarname' => 'Vergi / ceza ihbarnamesi',
        'odeme_emri' => 'Ödeme emri',
        'idari' => 'Diğer idari işlem',
    ];
    /** Süre kodu → [ad, dayanak]. Parametre tablosuna eklenen bilinmeyen kod adıyla gösterilir. */
    public const SURE_ADLARI = [
        'vergi_dava' => ['Vergi mahkemesinde dava açma', 'İYUK md. 7'],
        'ceza_indirim' => ['Cezada indirim (VUK 376) başvurusu', 'VUK md. 376'],
        'uzlasma' => ['Tarhiyat sonrası uzlaşma başvurusu', 'VUK ek md. 1; Uzlaşma Yönetmeliği md. 9'],
        'odeme_emri_itiraz' => ['Ödeme emrine karşı dava (itiraz)', '6183 s. K. md. 58'],
        'odeme_emri_odeme' => ['Ödeme veya mal bildirimi', '6183 s. K. md. 55'],
        'idari_dava' => ['İdare mahkemesinde dava açma', 'İYUK md. 7'],
    ];
    /** [kod, gün, adli ara verme 1/0, belge türü, mali tatil kuralı: basvuru (5604 md. 1/2-c) | dava (md. 1/3) | yok] */
    public const VARSAYILAN_SURELER = [['vergi_dava', 30.0, 1.0, 'ihbarname', 'dava'], ['ceza_indirim', 30.0, 0.0, 'ihbarname', 'basvuru'],
        ['uzlasma', 30.0, 0.0, 'ihbarname', 'basvuru'], ['odeme_emri_itiraz', 15.0, 0.0, 'odeme_emri', 'yok'], ['odeme_emri_odeme', 15.0, 0.0, 'odeme_emri', 'yok'],
        ['idari_dava', 60.0, 1.0, 'idari', 'yok']];
    public const VARSAYILAN_ARA = [7.0, 20.0, 8.0, 31.0, 7.0];
    /** Mali tatil (5604 md. 1): [başlangıç ay, gün, bitiş ay, gün, 1/2-c uzama günü, 1/6 gün]. */
    public const VARSAYILAN_MALI = [7.0, 1.0, 7.0, 20.0, 7.0, 5.0];
    public const PARAMETRELER = ['etebligat_teblig_gunu', 'etebligat_sureler', 'etebligat_ara_verme', 'etebligat_mali_tatil'];
    public const HATA_TARIH = 'İletim tarihini geçerli biçimde seçin.';
    private const GUNLER = ['', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi', 'Pazar'];

    /** @return array<int, array{ramazan?: string, kurban?: string}> */
    public static function bayramlar(): array
    {
        return Isgunu::bayramlar(Tax::get('isgunu_dini_bayramlar', Isgunu::VARSAYILAN_BAYRAMLAR));
    }

    /**
     * Parametreler (seçili dönem); bozuksa kod varsayılanı.
     * @return array{gun: float, sureler: array<int, array{0: string, 1: float, 2: float, 3: string, 4: string}>, ara: float[], mali: float[]}
     */
    public static function params(): array
    {
        $s = json_decode(Tax::get('etebligat_sureler'), true);
        $sureler = [];
        foreach (is_array($s) ? $s : [] as $r) {
            if (!is_array($r) || !isset($r[0], $r[1], $r[2], $r[3], $r[4]) || !is_string($r[0]) || !is_numeric($r[1]) || !is_numeric($r[2]) || !is_string($r[3]) || !is_string($r[4])
                || (float) $r[1] < 0 || (float) $r[1] > 3650) {
                $sureler = [];
                break;
            }
            $sureler[] = [$r[0], (float) $r[1], (float) $r[2], $r[3], $r[4]];
        }
        $a = json_decode(Tax::get('etebligat_ara_verme'), true);
        $ara = is_array($a) && isset($a[0]) && is_array($a[0]) && count($a[0]) >= 5 && count(array_filter(array_slice($a[0], 0, 5), 'is_numeric')) === 5
            ? array_map('floatval', array_slice($a[0], 0, 5)) : self::VARSAYILAN_ARA;
        $m = json_decode(Tax::get('etebligat_mali_tatil'), true);
        $mali = is_array($m) && isset($m[0]) && is_array($m[0]) && count($m[0]) >= 6 && count(array_filter(array_slice($m[0], 0, 6), 'is_numeric')) === 6
            ? array_map('floatval', array_slice($m[0], 0, 6)) : self::VARSAYILAN_MALI;
        return ['gun' => Tax::sayiParam('etebligat_teblig_gunu', 5.0), 'sureler' => $sureler ?: self::VARSAYILAN_SURELER, 'ara' => $ara, 'mali' => $mali];
    }

    /**
     * İletim yılı ve izleyen yılın tam gün tatilleri (formüle liste girdisi).
     * @return array<int, array{tarih: string}>
     */
    public static function tatilListesi(int $yil, array $bayramlar): array
    {
        $l = [];
        foreach ([$yil, $yil + 1] as $y) {
            foreach (Isgunu::tatiller($y, $bayramlar) as $t => $h) {
                if ($h[1] < 0.5) {
                    $l[] = ['tarih' => $t];
                }
            }
        }
        return $l;
    }

    /** YYYY-AA-GG, takvimde var, 1950–2100; değilse null. */
    public static function tarih(string $s): ?string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $s, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) && (int) $m[1] >= 1950 && (int) $m[1] <= 2100 ? $s : null;
    }

    private static function d(string $t): \DateTimeImmutable
    {
        return new \DateTimeImmutable($t, new \DateTimeZone('UTC'));
    }

    private static function ekle(string $t, int $n): string
    {
        return self::d($t)->modify(($n >= 0 ? '+' : '') . $n . ' days')->format('Y-m-d');
    }

    /** mktime gibi taşan tarih (formüldeki tarih(y; a; g)). */
    private static function kur(int $y, int $a, int $g): string
    {
        return (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->setDate($y, $a, $g)->format('Y-m-d');
    }

    /**
     * Yayındaki formülle (yoksa koddaki yedek hesapla) sonuç.
     * @param array{iletim: string, belge: string, cumartesi_tatil: string, mali_tatil: string, tatiller: array} $f
     * @return array{teblig_tarihi: string, teblig_tatil: float, ilk_son_gun: ?string, sureler: array<int, array>}
     */
    public static function hesapla(array $f): array
    {
        try {
            $c = Arac::calistir('etebligat', $f);
        } catch (DogrulamaHatasi $e) {
            throw new \InvalidArgumentException($e->getMessage());
        }
        $r = $c === null ? null : self::formulSonucu($c);
        return $r ?? self::kod($f, self::params());
    }

    /** Formül çıktısını kodun biçimine çevirir; beklenmeyen tür → null (yedek hesap). */
    private static function formulSonucu(array $c): ?array
    {
        if (!is_string($c['teblig_tarihi'] ?? null) || !is_float($c['teblig_tatil'] ?? null) || !(($c['sureler'] ?? null) instanceof Plan)
            || !(($c['ilk_son_gun'] ?? null) === null || is_string($c['ilk_son_gun']))) {
            return null;
        }
        $rows = [];
        foreach ($c['sureler']->satirlar as $s) {
            $r = ['kod' => $s['kod'] ?? null, 'gun_sayisi' => $s['gun_sayisi'] ?? null, 'ilgili' => $s['ilgili'] ?? null, 'ham_son' => $s['ham_son'] ?? null,
                'mt_son' => $s['mt_son'] ?? null, 'ara_icinde' => $s['ara_icinde'] ?? null, 'ara_son' => $s['ara_son'] ?? null, 'son_gun' => $s['son_gun'] ?? null];
            if (!is_string($r['kod']) || !is_float($r['gun_sayisi']) || !is_bool($r['ilgili']) || !is_string($r['ham_son']) || !is_string($r['mt_son']) || !is_bool($r['ara_icinde'])
                || !is_string($r['ara_son']) || !is_string($r['son_gun'])) {
                return null;
            }
            $rows[] = $r;
        }
        return ['teblig_tarihi' => $c['teblig_tarihi'], 'teblig_tatil' => $c['teblig_tatil'], 'ilk_son_gun' => $c['ilk_son_gun'], 'sureler' => $rows];
    }

    /** İzleyen ilk iş günü (formüldeki is_gunu: en çok 20 gün ileri). @param array<string, true> $tatil */
    private static function isGunu(string $t, array $tatil, bool $cumartesi): string
    {
        $g = $t;
        for ($i = 1; $i <= 20; $i++) {
            $g = self::ekle($t, $i - 1);
            $dow = (int) self::d($g)->format('N');
            if (!($dow === 7 || ($dow === 6 && $cumartesi) || isset($tatil[$g]))) {
                break;
            }
        }
        return $g;
    }

    /**
     * Koddaki (yedek) hesap — formul.json ile aynı kural ve sıra.
     * @param array{iletim: string, belge: string, cumartesi_tatil: string, mali_tatil: string, tatiller: array} $f
     * @param array{gun: float, sureler: array, ara: float[]} $p
     */
    public static function kod(array $f, array $p): array
    {
        $y = (int) substr($f['iletim'], 0, 4);
        if (!($y >= 2010 && $y <= 2098)) {
            throw new \InvalidArgumentException('İletim tarihi 2010 ile 2098 arasında olmalı.');
        }
        $tatil = [];
        foreach ($f['tatiller'] as $r) {
            $tatil[$r['tarih']] = true;
        }
        $cmt = $f['cumartesi_tatil'] === 'evet';
        $teblig = self::ekle($f['iletim'], (int) floor($p['gun']));
        $mt = $f['mali_tatil'] === 'evet';
        $ty = (int) substr($teblig, 0, 4);
        $mtYasal = self::kur($ty, (int) $p['mali'][0], (int) $p['mali'][1]);
        $onceki = self::ekle($mtYasal, -1);
        $mtBas = self::isGunu($onceki, $tatil, $cmt) !== $onceki ? self::ekle(self::isGunu($mtYasal, $tatil, $cmt), 1) : $mtYasal; // 5604 md. 1/1
        $mtBit = self::kur($ty, (int) $p['mali'][2], (int) $p['mali'][3]);
        $tebligTatilde = $mt && strcmp($mtBas, $teblig) <= 0 && strcmp($teblig, $mtBit) <= 0;
        $gunFarki = static fn (string $a, string $b): int => intdiv(self::d($b)->getTimestamp() - self::d($a)->getTimestamp(), 86400);
        $rows = [];
        $ilk = null;
        foreach ($p['sureler'] as [$kod, $gun, $ara, $belge, $mtTur]) {
            $gun = floor($gun);
            $ilgili = $belge === $f['belge'];
            $ham = self::ekle($teblig, (int) $gun);
            $mtVar = $mt && $mtTur !== 'yok';
            if ($mtVar && $tebligTatilde) {
                $mtHam = self::ekle($mtBit, (int) $gun); // md. 1/5
            } elseif ($mtVar && $mtTur === 'dava' && strcmp($teblig, $mtBas) < 0 && strcmp($mtBas, $ham) <= 0) {
                $mtHam = self::ekle($ham, $gunFarki($mtBas, $mtBit) + 1); // md. 1/3: tatilde işlemez
            } elseif ($mtVar && $mtTur === 'basvuru' && strcmp($mtBas, $ham) <= 0 && strcmp($ham, $mtBit) <= 0) {
                $mtHam = self::ekle($mtBit, (int) floor($p['mali'][4])); // md. 1/2-c
            } else {
                $mtHam = $ham;
            }
            $son6 = self::ekle($mtBit, (int) floor($p['mali'][5]));
            $mtSon = $mtVar && strcmp($mtBit, $mtHam) < 0 && strcmp($mtHam, $son6) <= 0 ? $son6 : $mtHam; // md. 1/6
            $hy = (int) substr($mtSon, 0, 4);
            $bas = self::kur($hy, (int) $p['ara'][0], (int) $p['ara'][1]);
            $bit = self::kur($hy, (int) $p['ara'][2], (int) $p['ara'][3]);
            $icinde = $ara == 1 && strcmp($bas, $mtSon) <= 0 && strcmp($mtSon, $bit) <= 0;
            $araSon = $icinde ? self::ekle($bit, (int) floor($p['ara'][4])) : $mtSon;
            $son = $ilgili ? self::isGunu($araSon, $tatil, $cmt) : $araSon;
            $rows[] = ['kod' => $kod, 'gun_sayisi' => (float) $gun, 'ilgili' => $ilgili, 'ham_son' => $ham, 'mt_son' => $mtSon, 'ara_icinde' => $icinde, 'ara_son' => $araSon, 'son_gun' => $son];
            if ($ilgili && $ilk === null) {
                $ilk = $son;
            }
        }
        return ['teblig_tarihi' => $teblig, 'teblig_tatil' => self::isGunu($teblig, $tatil, $cmt) !== $teblig ? 1.0 : 0.0, 'ilk_son_gun' => $ilk, 'sureler' => $rows];
    }

    /** "08.12.2026 Salı" */
    public static function tarihMetni(string $t): string
    {
        $d = self::d($t);
        return $d->format('d.m.Y') . ' ' . self::GUNLER[(int) $d->format('N')];
    }

    /**
     * Görünüm satırları (seçilen belge türü) ve notlar.
     * @return array{satirlar: array<int, array{ad: string, dayanak: string, gun: string, son: string, aciklama: string}>, notlar: string[]}
     */
    public static function sunum(array $f, array $r, array $bayramlar): array
    {
        $satirlar = [];
        $yarim = [];
        $y = (int) substr($f['iletim'], 0, 4);
        foreach ([$y, $y + 1] as $yy) {
            foreach (Isgunu::tatiller($yy, $bayramlar) as $t => $h) {
                if ($h[1] >= 0.5) {
                    $yarim[$t] = $h[0];
                }
            }
        }
        $arifeli = false;
        foreach ($r['sureler'] as $s) {
            if (!$s['ilgili']) {
                continue;
            }
            [$ad, $dayanak] = self::SURE_ADLARI[$s['kod']] ?? [$s['kod'], ''];
            $ac = [];
            if ($s['mt_son'] !== $s['ham_son']) {
                $ac[] = 'mali tatil nedeniyle ' . self::tarihMetni($s['ham_son']) . ' yerine (5604 s. K. md. 1)';
            }
            if ($s['ara_icinde']) {
                $ac[] = 'adli ara verme nedeniyle uzadı (İYUK md. 8/3)';
            }
            if ($s['son_gun'] !== $s['ara_son']) {
                $ac[] = self::tarihMetni($s['ara_son']) . ' tatil olduğundan izleyen iş günü';
            }
            $arifeli = $arifeli || isset($yarim[$s['son_gun']]);
            $satirlar[] = ['ad' => $ad, 'dayanak' => $dayanak, 'gun' => Num::format($s['gun_sayisi']) . ' gün', 'son' => self::tarihMetni($s['son_gun']),
                'aciklama' => implode('; ', $ac)];
        }
        $n = [];
        if ($r['teblig_tatil'] > 0) {
            $n[] = 'Tebliğ sayılan gün hafta sonuna ya da resmî tatile rastlıyor. Kanun "beşinci günün sonunda" dediği için araç bu günü uzatmadı; tartışmalı durumda erken davranın.';
        }
        if ($arifeli) {
            $n[] = 'Son günlerden biri arife ya da 28 Ekim (yarım gün). Araç bu günü iş günü saydı; süre o gün mesai bitiminde sona erebilir.';
        }
        $eksik = array_values(array_filter([$y, $y + 1], static fn (int $yy): bool => empty($bayramlar[$yy]['ramazan']) || empty($bayramlar[$yy]['kurban'])));
        if ($eksik) {
            $n[] = implode(', ', $eksik) . ' yılı için dinî bayram tarihleri tanımlı değil; bu yıllarda yalnız sabit tarihli tatiller dikkate alındı.';
        }
        if ($f['belge'] === 'odeme_emri') {
            $n[] = '6183 sayılı Kanundaki sürelere adli ara verme ve mali tatil uygulanıp uygulanmayacağı tartışmalıdır; araç bu süreleri uzatmaz, son güne bırakmayın.';
        }
        if ($f['mali_tatil'] === 'hayir') {
            $n[] = 'ÖTV, BSMV, ÖİV, şans oyunları vergisi ile gümrük, il özel idaresi ve belediyelerin vergi, resim ve harçlarında mali tatil uygulanmaz (5604 s. K. md. 1/7).';
        }
        return ['satirlar' => $satirlar, 'notlar' => $n];
    }

    /**
     * @param array<string, mixed> $q
     */
    public static function sorgu(array $q, string $bugun): array
    {
        $s = static fn (string $k, string $d = ''): string => is_string($q[$k] ?? null) && trim($q[$k]) !== '' ? trim($q[$k]) : $d;
        $girdi = ($q['iletim'] ?? null) !== null;
        // İletim alanı hiç gönderilmediyse (ilk açılış) bugün; gönderilmiş boş alan hata verir.
        $in = ['iletim' => is_string($q['iletim'] ?? null) ? trim($q['iletim']) : $bugun, 'belge' => array_key_exists($s('belge'), self::BELGELER) ? $s('belge') : 'ihbarname',
            'cumartesi' => !$girdi || $s('cumartesi') === '1' ? '1' : '', 'mali_yok' => $girdi && $s('mali_yok') === '1' ? '1' : ''];
        $bos = ['in' => $in, 'f' => null, 'sonuc' => null, 'satirlar' => [], 'notlar' => []];
        if (!$girdi) {
            return $bos + ['hata' => null];
        }
        if (self::tarih($in['iletim']) === null) {
            return $bos + ['hata' => self::HATA_TARIH];
        }
        $b = self::bayramlar();
        $f = ['iletim' => $in['iletim'], 'belge' => $in['belge'], 'cumartesi_tatil' => $in['cumartesi'] === '1' ? 'evet' : 'hayir',
            'mali_tatil' => $in['mali_yok'] === '1' ? 'hayir' : 'evet', 'tatiller' => self::tatilListesi((int) substr($in['iletim'], 0, 4), $b)];
        try {
            $r = self::hesapla($f);
        } catch (\InvalidArgumentException $e) {
            return ['in' => $in, 'f' => $f, 'sonuc' => null, 'satirlar' => [], 'notlar' => [], 'hata' => $e->getMessage()];
        }
        return ['in' => $in, 'f' => $f, 'sonuc' => $r, 'hata' => null] + self::sunum($f, $r, $b);
    }
}
