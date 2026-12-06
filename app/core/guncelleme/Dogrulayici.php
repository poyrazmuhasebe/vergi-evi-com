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
 *  - Parametre profili (Profiller, OG v2): mutlak aralık dışı (D) ya da birim/ölçek hatası (B) → 'karantina' = true (hiç uygulanmaz,
 *    onaya da sunulmaz); sıçrama eşiği aşımı (D) → güvenli değil (onay). Profil varsa eski genel ±%50 kuralı yerine profil eşiği geçer.
 *  - Önceki yıla ait dönemli değer (yürürlük < temel yıl başı; Y5) → güvenli değil (C).
 *  - Takvim kaydı (tur takvim, OG v2 T3; yalnız TakvimKaynagi): kayıt var ve yayında olmalı, değer biçimi geçerli (aksi biçim hatası).
 *    Yön ve pencere: yeni son gün mevcut son günden ÖNCE olamaz (geçmişe kaydırma yok), bugünden önce olamaz ve mevcut tarihten en çok
 *    TAKVIM_AZAMI_ILERI gün ileride olabilir → aksi 'karantina' (D). Tarih değişen her kayıt güvenli değil (C, onay); yeni gün iş günü
 *    değilse ayrıca not edilir. Değişmeyen kayıt atılır. Tek istisna: tarih ve dayanak aynı, açıklamadan yalnız "GİB takvimi
 *    yayımlanınca teyit edilmelidir." ibaresi kalkıyorsa kaynağın 'guvenli'si korunur (otomatik uygulanabilir; Profiller 'takvim').
 * 'guvenli' yalnız daraltılır; güvenli olmayan değişiklik "onay bekliyor" önerisi olur. Her değişikliğe 'kategori' (ilk bulgunun kodu,
 * yoksa null) ve 'karantina' (bool) alanları eklenir.
 */
final class Dogrulayici
{
    /** Takvim son gününün bir öneriyle en çok kaç gün ileri alınabileceği (süre uzatımları pratikte 1–10 gün). */
    public const TAKVIM_AZAMI_ILERI = 30;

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
            $d['kategori'] = null;
            $d['karantina'] = false;
            $d['uygulandi'] = false;
            if ($d['tur'] === 'takvim') {
                $r = $kaynak instanceof TakvimKaynagi ? $this->takvim($d, $bugun) : 'kaynak takvim kaydı değiştiremez.';
                if (is_string($r)) {
                    $hatalar[] = 'Takvim kaydı #' . (is_scalar($d['anahtar']) ? (string) $d['anahtar'] : '?') . ': ' . $r;
                } elseif ($r !== null) {
                    $out[] = $r;
                }
                continue;
            }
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

    /** @return array<string, mixed>|string|null takvim değişikliği, biçim hatası metni ya da null (değişiklik yok) */
    private function takvim(array $d, string $bugun): array|string|null
    {
        $id = is_scalar($d['anahtar']) && ctype_digit((string) $d['anahtar']) ? (int) $d['anahtar'] : 0;
        $v = $d['deger'];
        if ($id <= 0 || $d['param'] !== 'takvim' || !is_array($v)) {
            return 'geçersiz takvim değişikliği.';
        }
        $r = $this->depo->takvimSatiri($id);
        if ($r === null) {
            return 'kayıt bulunamadı.';
        }
        if ($r['is_active'] !== 1) {
            return 'kayıt yayında değil.';
        }
        $yeniTarih = is_string($v['tarih'] ?? null) ? $v['tarih'] : '';
        $yeni = Depo::takvimMetni($yeniTarih, is_string($v['aciklama'] ?? null) ? trim($v['aciklama']) : $r['aciklama'],
            is_string($v['kaynak'] ?? null) ? trim($v['kaynak']) : $r['kaynak']);
        if (($h = Depo::takvimBicimHatasi($yeni)) !== null) {
            return $h;
        }
        $eski = Depo::takvimMetni($r['tarih'], $r['aciklama'], $r['kaynak']);
        if ($yeni === $eski) {
            return null;
        }
        // Eskimiş öneri: öneri oluşturulduktan sonra kayıt (açıklama dahil) panelden değiştiyse onay o değişikliği EZMEZ
        $taban = substr(hash('sha256', $eski), 0, 16);
        if (isset($d['deger']['taban']) && $d['deger']['taban'] !== $taban) {
            return 'kayıt bu öneriden sonra değiştirilmiş (öneri eskimiş); yeniden sorgulayın.';
        }
        $v = (array) json_decode($yeni, true) + ['taban' => $taban];
        $d['deger'] = $v;
        $d['yeni'] = $yeniTarih;
        $d['eski'] = $r['tarih'];
        $d['param_adi'] = $r['baslik'];
        // Öneri kartı (denetim m4): onayla yazılacak tam metin eskisiyle birlikte görünsün
        $d['takvim_metin'] = ['eski_aciklama' => (string) $r['aciklama'], 'yeni_aciklama' => (string) ($v['aciklama'] ?? ''),
            'eski_kaynak' => (string) $r['kaynak'], 'yeni_kaynak' => (string) ($v['kaynak'] ?? '')];
        if ($yeniTarih !== $r['tarih']) {
            $sinir = (new \DateTimeImmutable($r['tarih']))->modify('+' . self::TAKVIM_AZAMI_ILERI . ' days')->format('Y-m-d');
            if ($yeniTarih < $r['tarih']) {
                $this->guvensiz($d, 'Son gün öne (geçmişe) kaydırılamaz: mevcut ' . $r['tarih'] . ', önerilen ' . $yeniTarih . '.', 'D');
                $d['karantina'] = true;
            } elseif ($yeniTarih < $bugun) {
                $this->guvensiz($d, 'Önerilen son gün (' . $yeniTarih . ') geçmişte kalıyor.', 'D');
                $d['karantina'] = true;
            } elseif ($yeniTarih > $sinir) {
                $this->guvensiz($d, 'Son gün en çok ' . self::TAKVIM_AZAMI_ILERI . ' gün ileri alınabilir (önerilen ' . $yeniTarih . ', sınır ' . $sinir . ').', 'D');
                $d['karantina'] = true;
            }
            $this->guvensiz($d, 'Takvim son günü değişiyor; yönetici onayı gerekir.', 'C');
            if (!\App\Core\Takvim::isGunu(new \DateTimeImmutable($yeniTarih))) {
                $this->guvensiz($d, 'Önerilen son gün iş günü değil.', 'C');
            }
        }
        // Tek otomatik istisna (karar 2026-12-05): tarih ve dayanak aynı, açıklamadan YALNIZ "teyit edilmeli" ibaresi kalkıyor
        $yalnizTeyit = $yeniTarih === $r['tarih'] && $v['kaynak'] === $r['kaynak']
            && str_contains($r['aciklama'], Kaynaklar\GibVergiTakvimi::TEYIT_IBARESI)
            && $v['aciklama'] === Kaynaklar\GibVergiTakvimi::ibareKaldir($r['aciklama']);
        if (!$yalnizTeyit && ($d['guvenli'] || $d['neden'] === '')) {
            // Diğer her takvim değişikliği (tarih ya da açıklama) onaya düşer
            $this->guvensiz($d, 'Takvim kaydının açıklaması değişiyor (tarih aynı); yönetici onayı gerekir.', 'C');
        }
        return $d;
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
            $this->guvensiz($d, $hedef['tablo'] === 'settings' ? 'Mevcut değer (Site Ayarları) değişiyor.' : 'Bu yürürlük tarihli mevcut değer değişiyor.', 'C');
        } else {
            $etkin = Tax::getAt($d['param'], $dt);
            if ($etkin !== '' && Tablo::esit(self::sayiMi($etkin), self::sayiMi($yeni))) {
                return null;
            }
            $d['eski'] = $etkin === '' ? null : $etkin;
        }
        if ($vf < date('Y-m-d', strtotime($bugun . ' -1 year'))) {
            $this->guvensiz($d, 'Yürürlük tarihi bir yıldan eski.', 'C');
        }
        if ($hedef['tablo'] === 'param_values' && $vf < sprintf('%04d-01-01', Tax::baseYear())) {
            // Y5: yıl devrinden sonra gelen önceki yıl değeri yalnız o yılın tarihlerinde geçerli olur; yeni temel yıla taşınmaz
            $this->guvensiz($d, 'Önceki yıla ait değer (temel yıl ' . Tax::baseYear() . '): onaylanırsa yalnız ' . substr($vf, 0, 4)
                . ' tarihlerinde geçerli olur; yeni yıl için Parametre dönemlerinde 1 Ocak dönemine de girin.', 'C');
        }
        if (is_array($d['aralik'])) {
            $this->aralik($d, $yeni);
        }
        if (Profiller::bul($d['param']) !== null) {
            $onceki = $d['eski'];
            if ($onceki === null && ($ok = Profiller::oncekiAnahtar($d['param'])) !== null) {
                $onceki = Tax::getAt($ok, $dt);
                $onceki = $onceki === '' ? null : $onceki;
            }
            $this->profil($d, $yeni, $onceki);
        } elseif (!is_array($d['aralik']) && is_numeric($yeni) && is_numeric($d['eski']) && (float) $d['eski'] != 0.0
            && abs((float) $yeni / (float) $d['eski'] - 1) > 0.5) {
            $this->guvensiz($d, 'Değer öncekine göre %50\'den fazla değişiyor.', 'D');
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
        $sonDeger = $sonAnahtar === '' ? null : ($harita[$sonAnahtar] ?? null);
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
                $onceki = $harita[$k];
                $this->guvensiz($d, 'Tablodaki mevcut satırın değeri değişiyor.', 'C');
            } else {
                $d['eski'] = null;
                $onceki = $sonDeger;
                if ($sonAnahtar !== '' && strcmp($k, $sonAnahtar) < 0) {
                    $this->guvensiz($d, 'Yeni satır tablonun sonuna değil araya ekleniyor.', 'C');
                } elseif (($beklenen = Tablo::sonrakiAy($sonAnahtar)) !== null && $k !== $beklenen) {
                    $this->guvensiz($d, 'Ay atlanmış: beklenen ' . $beklenen . ', gelen ' . $k . '. Kaynak yalnız son dönemi okur; aradaki ay(lar) kendiliğinden doldurulmaz, onaylamadan önce tabloya elle ekleyin.', 'C');
                }
                if (strcmp($k, $sonAnahtar) > 0) {
                    $sonAnahtar = $k;
                    $sonDeger = $v;
                }
            }
            if (is_array($d['aralik'])) {
                $this->aralik($d, $v);
            }
            $this->profil($d, $v, $onceki);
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
            $this->guvensiz($d, 'Değer beklenen aralığın dışında (' . Sonuc::metin($min) . ' – ' . Sonuc::metin($max) . ').', 'D');
        }
    }

    /** Profil bulguları: karantina (B/D) ya da onay (sıçrama, D). */
    private function profil(array &$d, mixed $yeni, mixed $onceki): void
    {
        foreach (Profiller::denetle($d['param'], $yeni, $onceki) as $b) {
            $this->guvensiz($d, $b['neden'], $b['kategori']);
            if ($b['karar'] === Profiller::KARANTINA) {
                $d['karantina'] = true;
            }
        }
    }

    private function guvensiz(array &$d, string $neden, ?string $kategori = null): void
    {
        if ($kategori !== null && ($d['kategori'] ?? null) === null) {
            $d['kategori'] = $kategori;
        }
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
