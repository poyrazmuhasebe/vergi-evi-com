<?php
declare(strict_types=1);

namespace App\Tools\Konaklama;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Num;
use App\Core\Tax;

/**
 * Konaklama vergisi (6802 s. Gider Vergileri K. md. 34) — bilgilendirme amaçlı.
 *
 *  Matrah KDV hariç bedel; vergi faturada ayrıca gösterilir, KDV matrahına girmez. Vergiyi doğuran olay hizmetin sunulmasıdır:
 *  oran hizmet tarihine göre konaklama_vergisi_orani_tarihcesi tablosundan (Yıllık Parametreler; [["YYYY-AA-GG", %], …]).
 *    Tek tarih (KDV/KV hariç): KV = kuruş(matrah × oran / 100) · KDV = kuruş(matrah × KDV / 100) · toplam = matrah + KDV + KV
 *    Tek tarih (dahil, ters): matrah = kuruş(toplam / (1 + KDV/100 + oran/100)); matrah ilk değer ±2 kuruş içinde toplamı
 *    girilen tutara en yakın tutan ilk aday; KDV ve KV her zaman matrah × oran (KDVK md. 28); tam eşitlik yoksa toplam 1 kuruş sapar (toplam_farki)
 *    Gece gece: matrah = kuruş(gecelik × gece); KV = kuruş(Σ gecelik × o gecenin oranı / 100)
 *  İstisna (öğrenci yurdu, diplomatik misyon): oran 0.
 *
 * Formül sistemi: yayında sürüm varsa onunla (formul.json); yoksa ya da hata verirse kod() aynı sırayla hesaplar.
 * Tarih biçimi denetimi sorgu()'dadır (formüle her zaman geçerli tarih gider). assets/js/tools/konaklama.js birebir tekrarlar.
 */
final class Calculator
{
    public const VARSAYILAN_TARIHCE = [['2023-01-01', 2.0], ['2026-05-01', 1.0], ['2028-01-01', 2.0]];
    public const PARAMETRELER = ['konaklama_vergisi_orani_tarihcesi'];
    public const CIKTILAR = ['oran', 'gece_sayisi', 'matrah', 'konaklama_vergisi', 'kdv', 'toplam', 'kurus_farki', 'toplam_farki'];
    public const ALANLAR = ['tutar', 'kdv', 'tarih', 'giris', 'cikis'];
    public const HATA_TARIH = 'Tarihi geçerli biçimde seçin.';
    public const HATA_ONCE = 'Konaklama vergisi 01.01.2023\'ten itibaren uygulanır; daha önceki bir tarih seçilemez.';

    /** Seçilebilir KDV oranları: %0 + ortak kdv_oranlari. @return array<int, int|float> */
    public static function kdvSecenekleri(): array
    {
        return [0, ...Tax::kdvOranlari()];
    }

    /**
     * Oran tarihçesi (seçili dönemin parametresi). Bozuksa kod varsayılanı. Satır: [YYYY-AA-GG, oran %], tarihe göre artan.
     * @return array<int, array{0: string, 1: float}>
     */
    public static function tarihce(?string $json = null): array
    {
        $raw = json_decode($json ?? Tax::get('konaklama_vergisi_orani_tarihcesi'), true);
        if (!is_array($raw) || $raw === []) {
            return self::VARSAYILAN_TARIHCE;
        }
        $out = [];
        foreach ($raw as $r) {
            if (!is_array($r) || !isset($r[0], $r[1]) || !is_string($r[0]) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $r[0]) || !is_numeric($r[1])) {
                return self::VARSAYILAN_TARIHCE;
            }
            $out[] = [$r[0], (float) $r[1]];
        }
        return $out;
    }

    /** Tarihte yürürlükteki oran (formüldeki tablo_tarih: ilk sütunu ≤ tarih olan son satır). */
    public static function oranAt(string $tarih, array $t): ?float
    {
        $o = null;
        foreach ($t as $r) {
            if (strcmp($r[0], $tarih) <= 0) {
                $o = $r[1];
            } else {
                break;
            }
        }
        return $o;
    }

    /** YYYY-AA-GG, takvimde var, 2000–2100; değilse null. */
    public static function tarih(string $s): ?string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $s, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) && (int) $m[1] >= 2000 && (int) $m[1] <= 2100 ? $s : null;
    }

    private static function gun(string $a, string $b): int
    {
        $u = new \DateTimeZone('UTC');
        return intdiv((new \DateTimeImmutable($b, $u))->getTimestamp() - (new \DateTimeImmutable($a, $u))->getTimestamp(), 86400);
    }

    private static function gunEkle(string $t, int $n): string
    {
        return (new \DateTimeImmutable($t, new \DateTimeZone('UTC')))->modify("+{$n} days")->format('Y-m-d');
    }

    /**
     * @param array<string, float|string> $f girdiler (tarihler geçerli)
     * @return array<string, float>
     */
    public static function hesapla(array $f): array
    {
        try {
            $r = Arac::sayilar('konaklama', $f, self::CIKTILAR);
        } catch (DogrulamaHatasi $e) {
            throw new \InvalidArgumentException($e->getMessage(), self::alanKodu($e->alan));
        }
        return $r ?? self::kod($f, self::tarihce());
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
     * @param array<int, array{0: string, 1: float}> $t oran tarihçesi
     * @return array<string, float>
     */
    public static function kod(array $f, array $t): array
    {
        $gece = $f['kip'] === 'gece';
        if (!($f['tutar'] > 0 && $f['tutar'] <= 1e12)) {
            self::hata('Tutarı girin; 0\'dan büyük olmalı.', 'tutar');
        }
        if (!($f['kdv_orani'] >= 0 && $f['kdv_orani'] <= 100)) {
            self::hata('KDV oranını listeden seçin.', 'kdv');
        }
        if (!($gece || self::gun($t[0][0], $f['tarih']) >= 0)) {
            self::hata(self::HATA_ONCE, 'tarih');
        }
        if (!(!$gece || self::gun($t[0][0], $f['giris']) >= 0)) {
            self::hata(self::HATA_ONCE, 'giris');
        }
        if (!(!$gece || self::gun($f['giris'], $f['cikis']) >= 1)) {
            self::hata('Çıkış tarihi giriş tarihinden sonra olmalı.', 'cikis');
        }
        if (!(!$gece || self::gun($f['giris'], $f['cikis']) <= 366)) {
            self::hata('Gece gece hesapta konaklama en fazla 366 gece olabilir.', 'cikis');
        }
        $muaf = $f['muaf'] === 'evet';
        $geceSayisi = $gece ? self::gun($f['giris'], $f['cikis']) : 1;
        $kvToplam = 0.0;
        for ($i = 1; $gece && $i <= $geceSayisi; $i++) {
            $o = $muaf ? 0.0 : (float) self::oranAt(self::gunEkle($f['giris'], $i - 1), $t);
            $kvToplam += $f['tutar'] * $o / 100;
        }
        $oran = $muaf ? 0.0 : (float) self::oranAt($gece ? $f['giris'] : $f['tarih'], $t);
        $matrahIlk = $gece ? Num::round2($f['tutar'] * $geceSayisi)
            : ($f['tur'] === 'dahil' ? Num::round2($f['tutar'] / (1 + $f['kdv_orani'] / 100 + $oran / 100)) : Num::round2($f['tutar']));
        $dahil = !$gece && $f['tur'] === 'dahil';
        $matrah = $matrahIlk;
        if ($dahil) { // adaylar: ilk, −1, +1, −2, +2 kuruş; girilen toplama en yakın ilk aday, eşitlikte toplamı aşmayan (KDV ve KV her adayda matrah × oran)
            $enIyi = null;
            foreach ([0, -1, 1, -2, 2] as $kayma) {
                $aday = Num::round2($matrahIlk + $kayma / 100);
                $adayToplam = Num::round2($aday + Num::round2($aday * $f['kdv_orani'] / 100) + Num::round2($aday * $oran / 100));
                $sapma = Num::round2($f['tutar'] - $adayToplam) < 0 ? Num::round2($adayToplam - $f['tutar']) + 0.005 : Num::round2($f['tutar'] - $adayToplam);
                if ($enIyi === null || $sapma < $enIyi) {
                    $enIyi = $sapma;
                    $matrah = $aday;
                }
            }
        }
        $fark = $dahil ? Num::round2($matrah - $matrahIlk) + 0.0 : 0.0;
        $kv = $gece ? Num::round2($kvToplam) : Num::round2($matrah * $oran / 100);
        $kdv = Num::round2($matrah * $f['kdv_orani'] / 100);
        $toplam = Num::round2($matrah + $kdv + $kv);
        return ['oran' => $oran, 'gece_sayisi' => (float) $geceSayisi, 'matrah' => $matrah, 'konaklama_vergisi' => $kv, 'kdv' => $kdv,
            'toplam' => $toplam, 'kurus_farki' => $fark, 'toplam_farki' => $dahil ? Num::round2($f['tutar'] - $toplam) + 0.0 : 0.0];
    }

    /**
     * Notlar ve gece gece dökümü (koddan): oranlara göre gece sayısı.
     * @param array<string, float|string> $f
     * @param array<string, float> $r
     * @return string[]
     */
    public static function notlar(array $f, array $r): array
    {
        $n = [];
        $t = self::tarihce();
        $son = $f['kip'] === 'gece' ? self::gunEkle($f['cikis'], -1) : $f['tarih'];
        if ($f['muaf'] === 'evet') {
            $n[] = 'İstisna seçildi: öğrenci yurtlarında öğrencilere ve karşılıklılık şartıyla diplomatik temsilciliklere verilen hizmetlerde konaklama vergisi alınmaz.';
        } elseif ($f['kip'] === 'gece') {
            $say = [];
            for ($i = 0; $i < (int) $r['gece_sayisi']; $i++) {
                $o = (float) self::oranAt(self::gunEkle($f['giris'], $i), $t);
                $say[Num::format($o)] = ($say[Num::format($o)] ?? 0) + 1;
            }
            $p = [];
            foreach ($say as $o => $k) {
                $p[] = $k . ' gece %' . $o;
            }
            $n[] = 'Gece gece döküm: ' . implode(', ', $p) . '. Oranın değiştiği konaklamada tek faturada gece bazlı ayrımın uygulaması için Gelir İdaresinin açıklamasını izleyin.';
        }
        if ($f['kip'] === 'tek' && $f['tur'] === 'dahil' && $r['kurus_farki'] != 0) {
            $n[] = 'Yuvarlamadan doğan ' . Num::format($r['kurus_farki']) . ' TL kuruş farkı matraha eklendi; KDV ve konaklama vergisi düzeltilmiş matrahtan hesaplandı.';
        }
        if ($f['kip'] === 'tek' && $f['tur'] === 'dahil' && $r['toplam_farki'] != 0) {
            $n[] = 'Bu tutar için vergiler matrahla kuruşu kuruşuna tutan bir fatura toplamı yok; fatura toplamı girdiğiniz tutardan ' . Num::format(abs($r['toplam_farki'])) . ' TL ' . ($r['toplam_farki'] > 0 ? 'az' : 'fazla') . '.';
        }
        if (strcmp($son, '2028-01-01') >= 0) {
            $n[] = '%1 indirimli oran 31.12.2027\'ye kadar geçerlidir; 2028 için yeni bir Cumhurbaşkanı Kararı çıkmazsa kanuni oran %2 uygulanır.';
        }
        return $n;
    }

    /**
     * @param array<string, mixed> $q
     * @return array{in: array<string, string>, f: ?array, sonuc: ?array, notlar: string[], hata: ?string, hataAlan: string}
     */
    public static function sorgu(array $q, string $bugun): array
    {
        $s = static fn (string $k, string $d = ''): string => is_string($q[$k] ?? null) && trim($q[$k]) !== '' ? trim($q[$k]) : $d;
        $kip = $s('kip') === 'gece' ? 'gece' : 'tek';
        $kdv = Num::parse($s('kdv', '10'));
        $kdvOk = $kdv !== null && is_finite($kdv) && in_array($kdv, array_map('floatval', self::kdvSecenekleri()), true);
        // Tarih alanı hiç gönderilmediyse (ilk açılış) bugün; gönderilmiş boş alan hata verir.
        $t = static fn (string $k, string $d): string => is_string($q[$k] ?? null) ? trim($q[$k]) : $d;
        $in = ['kip' => $kip, 'tur' => $s('tur') === 'dahil' ? 'dahil' : 'haric', 'tarih' => $t('tarih', $bugun), 'giris' => $t('giris', $bugun),
            'cikis' => $t('cikis', self::tarih($bugun) ? self::gunEkle($bugun, 1) : ''), 'tutar' => $s('tutar'), 'kdv' => $s('kdv', '10'), 'muaf' => $s('muaf') === '1' ? '1' : ''];
        $bos = ['in' => $in, 'f' => null, 'sonuc' => null, 'notlar' => []];
        if ($in['tutar'] === '') {
            $gonderildi = array_key_exists('tutar', $q) && $q['tutar'] !== null;
            return $bos + ['hata' => $gonderildi ? 'Tutarı girin; 0\'dan büyük olmalı.' : null, 'hataAlan' => 'tutar'];
        }
        if (is_string($q['kip'] ?? null) && !in_array(trim($q['kip']), ['tek', 'gece'], true)) {
            return $bos + ['hata' => 'Hesap türünü seçin (tek tarih ya da gece gece).', 'hataAlan' => 'tutar'];
        }
        foreach ($kip === 'gece' ? ['giris', 'cikis'] : ['tarih'] as $k) {
            if (self::tarih($in[$k]) === null) {
                return $bos + ['hata' => self::HATA_TARIH, 'hataAlan' => $k];
            }
        }
        $t = $kip === 'gece' ? $in['giris'] : $in['tarih'];
        $tutar = Num::parse($in['tutar']);
        $f = ['kip' => $kip, 'tur' => $in['tur'], 'tarih' => $t, 'giris' => $t, 'cikis' => $kip === 'gece' ? $in['cikis'] : $t,
            'tutar' => $tutar !== null && is_finite($tutar) && abs($tutar) <= 1e18 ? $tutar : -1.0, 'kdv_orani' => $kdvOk ? (float) $kdv : -1.0,
            'muaf' => $in['muaf'] === '1' ? 'evet' : 'hayir'];
        try {
            $r = self::hesapla($f);
            return ['in' => $in, 'f' => $f, 'sonuc' => $r, 'notlar' => self::notlar($f, $r), 'hata' => null, 'hataAlan' => ''];
        } catch (\InvalidArgumentException $e) {
            return ['in' => $in, 'f' => $f, 'sonuc' => null, 'notlar' => [], 'hata' => $e->getMessage(), 'hataAlan' => self::ALANLAR[$e->getCode()] ?? 'tutar'];
        }
    }
}
