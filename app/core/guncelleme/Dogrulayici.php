<?php
declare(strict_types=1);

namespace App\Core\Guncelleme;

use App\Core\Tax;

/**
 * Kaynağın bildirdiği değerleri veritabanıyla karşılaştırır ve OTOMATİK uygulanabilirliği belirler (BRIEF "OG" karar 1).
 *
 *  - Biçim (hata → değişiklik ATILIR, Yonetici hata olarak raporlar): parametre kaynağın parametreler() listesinde ve
 *    Parametreler grubunda olmalı; değer ParamsController::validate'ten geçmeli; tarih/anahtar biçimi doğru olmalı.
 *  - Değişmeyen değer/satır atılır (eski = yeni → değişiklik yok).
 *  - Aralık: kaynağın verdiği [min, max] dışı → güvenli değil. Aralık verilmemiş dönemli sayıda eski değere göre ±%50 üstü sıçrama → güvenli değil.
 *  - Süreklilik: eski değer değişiyorsa (tablo satırı / aynı yürürlük tarihli dönem değeri) → güvenli değil; tabloda yeni satır
 *    son satırdan sonra gelmeli ve "YYYY-AA" anahtarlarında ay atlanmamalı → değilse güvenli değil; bir yıldan eski yürürlük → güvenli değil.
 *  - Kaynak otomatikUygunMu() false ya da değişikliği guvenli=false bildirdiyse → güvenli değil.
 * 'guvenli' yalnız daraltılır; güvenli olmayan değişiklik "onay bekliyor" önerisi olur.
 */
final class Dogrulayici
{
    public function __construct(private Depo $depo, private ?string $bugun = null)
    {
    }

    /**
     * @param array<int, array<string, mixed>> $degisiklikler
     * @return array{0: array<int, array<string, mixed>>, 1: string[]} [kalan değişiklikler, biçim hataları]
     */
    public function dogrula(Kaynak $kaynak, array $degisiklikler): array
    {
        $bugun = $this->bugun ?? date('Y-m-d');
        $izinli = $kaynak->parametreler();
        $hatalar = [];
        $out = [];
        $tablolar = [];
        foreach ($degisiklikler as $d) {
            if (!is_array($d) || !isset($d['param'], $d['tur']) || !is_string($d['param'])) {
                $hatalar[] = 'Geçersiz değişiklik kaydı.';
                continue;
            }
            $d += ['anahtar' => null, 'eski' => null, 'yeni' => '', 'deger' => null, 'valid_from' => null, 'aciklama' => '',
                'guvenli' => true, 'aralik' => null, 'neden' => '', 'uygulandi' => false];
            $d['guvenli'] = (bool) $d['guvenli'];
            $d['uygulandi'] = false;
            if (!in_array($d['param'], $izinli, true)) {
                $hatalar[] = $d['param'] . ': kaynak bu parametreyi güncelleyemez.';
                continue;
            }
            $tanim = $this->depo->tanim($d['param']);
            if ($tanim === null) {
                $hatalar[] = $d['param'] . ': parametre bulunamadı (Parametreler grubunda değil).';
                continue;
            }
            $d['param_adi'] = $tanim['label'] !== '' ? $tanim['label'] : $d['param'];
            if (!$d['guvenli']) {
                $d['neden'] = $d['neden'] ?: 'Kaynak bu değeri kesin olarak doğrulayamadı.';
            }
            if ($d['tur'] === 'tablo_satir') {
                $tablolar[$d['param']][] = $d;
            } elseif ($d['tur'] === 'deger') {
                $r = $this->deger($d, $bugun);
                if (is_string($r)) {
                    $hatalar[] = $d['param_adi'] . ': ' . $r;
                } elseif ($r !== null) {
                    $out[] = $r;
                }
            } else {
                $hatalar[] = $d['param'] . ': bilinmeyen değişiklik türü.';
            }
        }
        foreach ($tablolar as $param => $satirlar) {
            [$kalan, $hata] = $this->tablo($param, $satirlar);
            array_push($hatalar, ...$hata);
            array_push($out, ...$kalan);
        }
        if (!$kaynak->otomatikUygunMu()) {
            foreach ($out as &$d) {
                if ($d['guvenli']) {
                    $d['guvenli'] = false;
                    $d['neden'] = 'Kaynak yapılandırılmış veri sunmuyor; yönetici onayı gerekir.';
                }
            }
            unset($d);
        }
        return [$out, $hatalar];
    }

    /** @return array<string, mixed>|string|null değişiklik, biçim hatası metni ya da null (değişiklik yok) */
    private function deger(array $d, string $bugun): array|string|null
    {
        $vf = (string) $d['valid_from'];
        $dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $vf);
        if ($dt === false || $dt->format('Y-m-d') !== $vf || (int) substr($vf, 0, 4) < 2000 || (int) substr($vf, 0, 4) > 2100) {
            return 'geçersiz yürürlük tarihi.';
        }
        $yeni = trim(str_replace("\r", '', (string) $d['yeni']));
        if ($yeni === '') {
            return 'boş değer.';
        }
        if (($h = $this->depo->bicimHatasi($d['param'], $yeni)) !== null) {
            return $h;
        }
        $yeni = $this->depo->normallestir($d['param'], $yeni);
        $d['yeni'] = $yeni;
        $d['deger'] = $yeni;
        $hedef = Depo::degerHedefi($d['param'], $vf);
        $mevcut = $this->depo->oku($hedef);
        if ($mevcut !== null && trim($mevcut) !== '') {
            if (Tablo::esit(self::sayiMi($mevcut), self::sayiMi($yeni))) {
                return null;
            }
            $d['eski'] = $mevcut;
            $this->guvensiz($d, $hedef['tablo'] === 'settings' ? 'Mevcut değer (Site Ayarları) değişiyor.' : 'Bu yürürlük tarihli mevcut değer değişiyor.');
        } else {
            $etkin = Tax::getAt($d['param'], $dt);
            if ($etkin !== '' && Tablo::esit(self::sayiMi($etkin), self::sayiMi($yeni))) {
                return null;
            }
            $d['eski'] = $etkin === '' ? null : $etkin;
        }
        if ($vf < date('Y-m-d', strtotime($bugun . ' -1 year'))) {
            $this->guvensiz($d, 'Yürürlük tarihi bir yıldan eski.');
        }
        if (is_array($d['aralik'])) {
            $this->aralik($d, $yeni);
        } elseif (is_numeric($yeni) && is_numeric($d['eski']) && (float) $d['eski'] != 0.0
            && abs((float) $yeni / (float) $d['eski'] - 1) > 0.5) {
            $this->guvensiz($d, 'Değer öncekine göre %50\'den fazla değişiyor.');
        }
        return $d;
    }

    /** @return array{0: array<int, array<string, mixed>>, 1: string[]} */
    private function tablo(string $param, array $satirlar): array
    {
        $hedef = $this->depo->tabloHedefi($param, $this->bugun);
        $metin = $this->depo->oku($hedef);
        if ($metin === null || trim($metin) === '') {
            return [[], [$param . ': mevcut tablo bulunamadı.']];
        }
        try {
            [$tablo, $liste] = Tablo::coz($metin);
        } catch (GuncellemeHatasi $e) {
            return [[], [$param . ': ' . $e->getMessage()]];
        }
        $harita = Tablo::harita($tablo, $liste);
        $sonAnahtar = $harita === [] ? '' : (string) max(array_map('strval', array_keys($harita)));
        usort($satirlar, static fn ($a, $b) => strcmp((string) $a['anahtar'], (string) $b['anahtar']));
        $out = [];
        $hatalar = [];
        $gorulen = [];
        foreach ($satirlar as $d) {
            $k = is_scalar($d['anahtar']) ? trim((string) $d['anahtar']) : '';
            if ($k === '' || isset($gorulen[$k])) {
                $hatalar[] = $d['param_adi'] . ': geçersiz ya da yinelenen satır anahtarı.';
                continue;
            }
            $gorulen[$k] = true;
            $v = $d['deger'];
            if ($liste && (!is_array($v) || !array_is_list($v) || (string) ($v[0] ?? '') !== $k)) {
                $hatalar[] = $d['param_adi'] . ' (' . $k . '): satır [anahtar, …] biçiminde olmalı.';
                continue;
            }
            if (!$liste && !is_scalar($v) && !is_array($v)) {
                $hatalar[] = $d['param_adi'] . ' (' . $k . '): geçersiz değer.';
                continue;
            }
            if ((!$liste && preg_match('/^\d{4}-\d{2}$/', $sonAnahtar) && !preg_match('/^\d{4}-\d{2}$/', $k))
                || (preg_match('/^\d{4}-\d{2}-\d{2}$/', $sonAnahtar) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $k))) {
                $hatalar[] = $d['param_adi'] . ' (' . $k . '): anahtar biçimi tablodakilerle uyumsuz.';
                continue;
            }
            $d['anahtar'] = $k;
            $d['yeni'] = Sonuc::metin($v);
            if (array_key_exists($k, $harita)) {
                if (Tablo::esit($harita[$k], $v)) {
                    continue;
                }
                $d['eski'] = Sonuc::metin($harita[$k]);
                $this->guvensiz($d, 'Tablodaki mevcut satırın değeri değişiyor.');
            } else {
                $d['eski'] = null;
                if ($sonAnahtar !== '' && strcmp($k, $sonAnahtar) < 0) {
                    $this->guvensiz($d, 'Yeni satır tablonun sonuna değil araya ekleniyor.');
                } elseif (($beklenen = Tablo::sonrakiAy($sonAnahtar)) !== null && $k !== $beklenen) {
                    $this->guvensiz($d, 'Ay atlanmış: beklenen ' . $beklenen . ', gelen ' . $k . '. Kaynak yalnız son dönemi okur; aradaki ay(lar) kendiliğinden doldurulmaz, onaylamadan önce tabloya elle ekleyin.');
                }
                $sonAnahtar = strcmp($k, $sonAnahtar) > 0 ? $k : $sonAnahtar;
            }
            if (is_array($d['aralik'])) {
                $this->aralik($d, $v);
            }
            $out[] = $d;
        }
        if ($out !== []) {
            // Sonuç tablosu panelin doğrulamasından (ParamsController::validate) geçmeli
            try {
                $yeni = Tablo::uygula($metin, array_column($out, 'deger', 'anahtar'));
                $h = $this->depo->bicimHatasi($param, $yeni);
            } catch (GuncellemeHatasi $e) {
                $h = $e->getMessage();
            }
            if ($h !== null) {
                return [[], array_merge($hatalar, [$this->depo->etiket($param) . ': ' . $h])];
            }
        }
        return [$out, $hatalar];
    }

    private function aralik(array &$d, mixed $v): void
    {
        if (is_array($v)) {
            $sayi = null;
            foreach (array_slice(array_values($v), is_string($v[0] ?? null) ? 1 : 0) as $x) {
                if (is_int($x) || is_float($x) || (is_string($x) && is_numeric($x))) {
                    $sayi = (float) $x;
                    break;
                }
            }
            $v = $sayi;
        }
        [$min, $max] = array_values($d['aralik']) + [null, null];
        if (!is_numeric($v) || ($min !== null && (float) $v < (float) $min) || ($max !== null && (float) $v > (float) $max)) {
            $this->guvensiz($d, 'Değer beklenen aralığın dışında (' . Sonuc::metin($min) . ' – ' . Sonuc::metin($max) . ').');
        }
    }

    private function guvensiz(array &$d, string $neden): void
    {
        if ($d['guvenli']) {
            $d['neden'] = $neden;
        } elseif (!str_contains((string) $d['neden'], $neden)) {
            $d['neden'] = trim($d['neden'] . ' ' . $neden);
        }
        $d['guvenli'] = false;
    }

    private static function sayiMi(string $s): string|float
    {
        return is_numeric($s) ? (float) $s : $s;
    }
}
