<?php
declare(strict_types=1);

namespace App\Tools\Finansaloran;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Formul\Kayit;
use App\Core\Num;
use App\Core\Tax;
use App\Core\Yiufe;

/**
 * Finansal oran analizi: üç kip.
 *  kik   — KİK ekonomik ve mali yeterlik (YİİUY 35–37, MAİUY 33–34, HAİUY 35–36): yılların parasal ortalaması, YYİ düzeltmesi,
 *          cari oran ≥ 0,75, özkaynak oranı ≥ 0,15, KV banka borçları / özkaynak < 0,50 (birlikte; yuvarlamasız) ve iş hacmi.
 *  tecil — 6183 md. 48 likidite oranı: SGK (iki hane kesme; ≥ 1,01 ret, ≤ 0,50 → 72 ay, arası 36 ay) ve vergi dairesi
 *          (2014/1 İç Genelge eşikleri — doğrulanmadığı için kullanıcı girdisi).
 *  genel — cari, asit-test, nakit, kaldıraç, devir hızları, kârlılık (dönem başı varsa ortalamalarla).
 * Yasal eşikler Yıllık Parametrelerdendir (meta.php 'settings', fo_ önekli).
 *
 * Formül sistemi: yayında sürüm varsa doğrulamalar ve sonuçlar onunla (app/tools/finansaloran/formul.json: üç işlev kayıt döner);
 * yoksa ya da formül hata verirse kod() (yedek) aynı girdi eşlemesi, doğrulama sırası ve işlem sırasıyla hesaplar.
 * Aynı hesap assets/js/tools/finansaloran.js'te birebir tekrarlanır.
 */
final class Calculator
{
    public const KIPLER = ['kik', 'tecil', 'genel'];
    public const IS_TURLERI = ['yapim' => 'Yapım işi', 'mal' => 'Mal alımı', 'hizmet' => 'Hizmet alımı'];
    /** donemler liste girdisinin sütunları (formul.json ile aynı sıra). */
    public const SUTUNLAR = ['dv', 'stok', 'hazir', 'menkul', 'alacak', 'gaag', 'yyi_maliyet', 'ta', 'kvyk', 'yyi_hakedis', 'kvbb', 'uvyk', 'ok',
        'satis', 'smm', 'faaliyet_gider', 'amortisman', 'net_kar'];
    /** KİK yıl tablosu kalemleri: form alanı k{yıl}_{kalem}. */
    public const KIK_KALEMLER = ['dv' => 'Dönen varlıklar (1)', 'yyi_maliyet' => 'YYİ maliyetleri (17)', 'kvyk' => 'Kısa vadeli yabancı kaynaklar (3)',
        'yyi_hakedis' => 'YYİ hakediş gelirleri (350)', 'ta' => 'Aktif (pasif) toplamı', 'ok' => 'Özkaynaklar (5)', 'kvbb' => 'Kısa vadeli banka kredileri (300)'];
    /** Genel/tecil kipi form alanları (dönem sonu) — sütun adlarıyla aynı. */
    public const GENEL_ALANLAR = ['dv', 'stok', 'hazir', 'menkul', 'alacak', 'gaag', 'ta', 'kvyk', 'uvyk', 'ok', 'satis', 'smm', 'faaliyet_gider', 'amortisman', 'net_kar'];
    public const BAS_ALANLAR = ['stok', 'alacak', 'ok', 'ta'];
    public const GIB_VARSAYILAN = ['gib_red_ust' => '1', 'gib_dusuk_ust' => '0,50', 'gib_orta_ay' => '18', 'gib_dusuk_ay' => '36'];
    public const PARAMETRELER = ['fo_kik_cari_oran_min', 'fo_kik_ozkaynak_oran_min', 'fo_kik_kvbb_ozkaynak_max', 'fo_kik_ort_yil_yapim', 'fo_kik_ort_yil_mal_hizmet',
        'fo_kik_ilk_donem_ay', 'fo_kik_ciro_toplam_oran', 'fo_kik_ciro_is_oran', 'fo_kik_yalniz_b_toplam_oran', 'fo_kik_hizmet_carpan',
        'fo_tecil_sgk_red_alt', 'fo_tecil_sgk_dusuk_ust', 'fo_tecil_sgk_orta_ay', 'fo_tecil_sgk_dusuk_ay'];
    /** Boş/sayı olmayan özkaynak ve net kâr (negatif olabilir) için sınır değeri: doğrulama "> −10¹⁵" ister. */
    public const OK_BOS = -1e18;

    /** @return array<string, mixed> */
    public static function params(): array
    {
        $p = [];
        foreach (self::PARAMETRELER as $k) {
            if ($k === 'fo_kik_hizmet_carpan') {
                $t = json_decode(Tax::get($k), true);
                $p[$k] = is_array($t) ? array_values(array_filter($t, static fn ($r): bool => is_array($r) && count($r) >= 2 && is_numeric($r[0]) && is_numeric($r[1]))) : [];
                continue;
            }
            $p[$k] = Tax::float($k);
        }
        return $p;
    }

    private static function zorunlu(?float $x): float
    {
        return $x !== null && is_finite($x) && abs($x) <= 1e18 ? $x : -1.0;
    }

    private static function istege(?float $x): float
    {
        return $x === null ? 0.0 : self::zorunlu($x);
    }

    /** Özkaynak / net kâr: boş → $bos; sayı olmayan → −10¹⁸ (doğrulama hatası). */
    private static function eksi(?float $x, ?float $bos): ?float
    {
        if ($x === null) {
            return $bos;
        }
        return is_finite($x) && abs($x) < 1e15 ? $x : self::OK_BOS;
    }

    /**
     * Form değerlerinden formül girdileri.
     * @param array<string, mixed> $q
     * @return array<string, mixed>
     */
    public static function girdi(array $q, ?string $bugun = null): array
    {
        $s = static fn (string $k, string $d = ''): string => is_string($q[$k] ?? null) ? trim($q[$k]) : $d;
        $n = static fn (string $k): ?float => Num::parse($s($k));
        $kip = in_array($s('kip'), self::KIPLER, true) ? $s('kip') : 'kik';
        $bos = array_fill_keys(self::SUTUNLAR, 0.0);
        $rows = [];
        if ($kip === 'kik') {
            $son = 1;
            for ($y = 1; $y <= 3; $y++) {
                foreach (array_keys(self::KIK_KALEMLER) as $c) {
                    if ($s('k' . $y . '_' . $c) !== '') {
                        $son = $y;
                    }
                }
            }
            for ($y = 1; $y <= $son; $y++) {
                $v = static fn (string $c): ?float => $n('k' . $y . '_' . $c);
                $rows[] = array_merge($bos, ['dv' => self::zorunlu($v('dv')), 'yyi_maliyet' => self::istege($v('yyi_maliyet')), 'kvyk' => self::zorunlu($v('kvyk')),
                    'yyi_hakedis' => self::istege($v('yyi_hakedis')), 'ta' => self::zorunlu($v('ta')), 'ok' => self::eksi($v('ok'), self::OK_BOS),
                    'kvbb' => self::istege($v('kvbb'))]);
            }
        } elseif ($kip === 'tecil') {
            $rows[] = array_merge($bos, ['dv' => self::zorunlu($n('dv')), 'stok' => self::istege($n('stok')), 'hazir' => self::istege($n('hazir')),
                'alacak' => self::istege($n('alacak')), 'kvyk' => self::zorunlu($n('kvyk'))]);
        } else {
            $r = [];
            foreach (self::SUTUNLAR as $c) {
                $r[$c] = match ($c) {
                    'dv', 'kvyk' => self::zorunlu($n($c)),
                    'ok', 'net_kar' => self::eksi($n($c), 0.0),
                    'yyi_maliyet', 'yyi_hakedis', 'kvbb' => 0.0,
                    default => self::istege($n($c)),
                };
            }
            $rows[] = $r;
            $basVar = false;
            foreach (self::BAS_ALANLAR as $c) {
                $basVar = $basVar || $s($c . '_bas') !== '';
            }
            if ($basVar) {
                $r2 = array_fill_keys(self::SUTUNLAR, null);
                foreach (self::BAS_ALANLAR as $c) {
                    $x = $n($c . '_bas');
                    $r2[$c] = $c === 'ok' ? self::eksi($x, null) : ($x === null ? null : self::zorunlu($x));
                }
                $rows[] = $r2;
            }
        }
        $tarih = $s('ihale_tarihi');
        $dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $tarih);
        if (!$dt || $dt->format('Y-m-d') !== $tarih || (int) $dt->format('Y') < 2000 || (int) $dt->format('Y') > 2100) {
            $tarih = $bugun ?? Tax::date()->format('Y-m-d');
        }
        // İş hacmi güncellemesi (YİİUY 37, MAİUY 35, HAİUY 37): Yİ-ÜFE endeksleri yiufe_tablosu'ndan (ay yoksa 0)
        $ilan = $s('ilan_tarihi');
        $ilanDt = \DateTimeImmutable::createFromFormat('!Y-m-d', $ilan);
        if (!$ilanDt || $ilanDt->format('Y-m-d') !== $ilan || (int) $ilanDt->format('Y') < 2000 || (int) $ilanDt->format('Y') > 2100) {
            $ilan = $tarih;
        }
        $endeks = static fn (string $ym): float => Yiufe::get(Yiufe::addMonths($ym, -1)) ?? 0.0;
        $cy = $s('ciro_yili');
        $ciroYili = $cy === '' ? 0.0 : (preg_match('/^\d{4}$/D', $cy) && (int) $cy >= 1990 && (int) $cy <= 2100 ? (float) $cy : -1.0);
        $ft = $s('fatura_tarihi');
        $ftDt = \DateTimeImmutable::createFromFormat('!Y-m-d', $ft);
        $ftOk = $ftDt && $ftDt->format('Y-m-d') === $ft && (int) $ftDt->format('Y') >= 1990 && (int) $ftDt->format('Y') <= 2100;
        $yaygin = (int) $s('yaygin_yil');
        $gib = static fn (string $k): float => self::zorunlu(Num::parse($s($k, self::GIB_VARSAYILAN[$k])));
        return [
            'kip' => $kip,
            'donemler' => $rows,
            'is_turu' => array_key_exists($s('is_turu'), self::IS_TURLERI) ? $s('is_turu') : 'yapim',
            'ihale_tarihi' => $tarih,
            'usul' => $s('usul') === 'belli' ? 'belli' : 'acik',
            'teklif' => self::istege($n('teklif')),
            'toplam_ciro' => self::istege($n('toplam_ciro')),
            'is_ciro' => self::istege($n('is_ciro')),
            'asgari_toplam_idare' => self::istege($n('asgari_toplam_idare')),
            'asgari_is_idare' => self::istege($n('asgari_is_idare')),
            'yaygin_yil' => (float) ($yaygin >= 0 && $yaygin <= 3 ? $yaygin : 0),
            'yalniz_b' => $s('yalniz_b') === '1' ? 'evet' : 'hayir',
            'defter' => $s('defter') === 'isletme' ? 'isletme' : 'bilanco',
            'gib_red_ust' => $gib('gib_red_ust'),
            'gib_dusuk_ust' => $gib('gib_dusuk_ust'),
            'gib_orta_ay' => $gib('gib_orta_ay'),
            'gib_dusuk_ay' => $gib('gib_dusuk_ay'),
            'gun' => $s('gun') === '360' ? 360.0 : 365.0,
            'ciro_yili' => $ciroYili,
            'is_guncelle' => $ftOk ? 'evet' : 'hayir',
            'endeks_ilan' => $endeks(substr($ilan, 0, 7)),
            'endeks_ciro' => $ciroYili > 0 ? (Yiufe::get(sprintf('%04d-06', (int) $ciroYili)) ?? 0.0) : 0.0,
            'endeks_fatura' => $ftOk ? $endeks(substr($ft, 0, 7)) : 0.0,
            'ilan_tarihi' => $ilan,
        ];
    }

    /**
     * @param array<string, mixed> $f girdi() çıktısı
     * @return array{kik: ?array, is_hacmi: ?array, tecil: ?array, genel: ?array}
     */
    public static function hesapla(array $f): array
    {
        try {
            $c = Arac::calistir('finansaloran', $f);
        } catch (DogrulamaHatasi $e) {
            throw new GirdiHatasi($e->getMessage(), $e->alan === null ? 'k1_dv' : explode(',', $e->alan)[0]);
        }
        if ($c !== null) {
            $out = [];
            foreach (['kik', 'is_hacmi', 'tecil', 'genel'] as $k) {
                $v = $c[$k] ?? false;
                if ($v === null) {
                    $out[$k] = null;
                } elseif ($v instanceof Kayit && self::gecerliKayit($v->alanlar)) {
                    $out[$k] = $v->alanlar;
                } else {
                    $out = null; // beklenmeyen çıktı: koddaki hesap
                    break;
                }
            }
            if ($out !== null) {
                return $out;
            }
        }
        return self::kod($f, self::params());
    }

    /** Kayıt alanları yalnız sayı, mantıksal ya da boş olmalı. @param array<string, mixed> $a */
    private static function gecerliKayit(array $a): bool
    {
        foreach ($a as $v) {
            if (!is_float($v) && !is_bool($v) && $v !== null) {
                return false;
            }
        }
        return true;
    }

    /** @param list<array<string, ?float>> $rows */
    private static function enKucuk(array $rows, string $c): float
    {
        $m = null;
        foreach ($rows as $r) {
            if ($m === null || $r[$c] < $m) {
                $m = $r[$c];
            }
        }
        return (float) $m;
    }

    /**
     * Koddaki (yedek) hesap — formul.json ile aynı doğrulama sırası, mesajlar ve işlem sırası.
     * @param array<string, mixed> $f
     * @param array<string, mixed> $p
     * @return array{kik: ?array, tecil: ?array, genel: ?array}
     */
    public static function kod(array $f, array $p): array
    {
        $kip = $f['kip'];
        $rows = $f['donemler'];
        $r1 = $rows[0] ?? array_fill_keys(self::SUTUNLAR, 0.0);
        $kik = $kip === 'kik';
        $tecil = $kip === 'tecil';
        $genel = $kip === 'genel';
        $limit = $f['is_turu'] === 'yapim' ? $p['fo_kik_ort_yil_yapim'] : $p['fo_kik_ort_yil_mal_hizmet'];
        $kontrol = [
            [!$kik || count($rows) <= $limit, 'Mal ve hizmet alımında en çok iki, yapım işlerinde en çok üç yılın tutarları girilir.', 'k3_dv'],
            [!$kik || self::enKucuk($rows, 'dv') > 0, 'Her yıl için dönen varlıkları girin (0\'dan büyük).', 'k1_dv'],
            [!$kik || self::enKucuk($rows, 'kvyk') > 0, 'Her yıl için kısa vadeli yabancı kaynakları girin (0\'dan büyük).', 'k1_kvyk'],
            [!$kik || self::enKucuk($rows, 'ta') > 0, 'Her yıl için aktif (pasif) toplamını girin (0\'dan büyük).', 'k1_ta'],
            [!$kik || self::enKucuk($rows, 'ok') > -1e15, 'Her yıl için özkaynak tutarını girin (negatifse eksi işaretiyle).', 'k1_ok'],
            [!$kik || (self::enKucuk($rows, 'yyi_maliyet') >= 0 && self::enKucuk($rows, 'yyi_hakedis') >= 0 && self::enKucuk($rows, 'kvbb') >= 0),
                'Yıllara yaygın inşaat tutarları ve kısa vadeli banka borçları 0 veya daha büyük olmalı.', 'k1_kvbb'],
            [!$kik || ($f['teklif'] >= 0 && $f['toplam_ciro'] >= 0 && $f['is_ciro'] >= 0 && $f['asgari_toplam_idare'] >= 0 && $f['asgari_is_idare'] >= 0),
                'İş hacmi tutarları 0 veya daha büyük olmalı.', 'teklif'],
            [!$kik || $f['ciro_yili'] == 0 || ($f['ciro_yili'] >= 1990 && $f['endeks_ciro'] > 0 && $f['endeks_ilan'] > 0),
                'Toplam ciro güncellemesi için gelir yılını girin (ör. 2025); Yİ-ÜFE tablosunda o yılın Haziran endeksi ve ilan ayından önceki ayın endeksi bulunmalı.', 'ciro_yili'],
            [!$kik || $f['is_guncelle'] === 'hayir' || ($f['endeks_fatura'] > 0 && $f['endeks_ilan'] > 0),
                'İşle ilgili ciro güncellemesi için Yİ-ÜFE tablosunda fatura ayından ve ilan ayından önceki ayın endeksi bulunmalı.', 'fatura_tarihi'],
            [!$tecil || $f['defter'] === 'isletme' || $r1['dv'] > 0, 'Dönen varlıkları girin (0\'dan büyük).', 'dv'],
            [!$tecil || $f['defter'] === 'isletme' || ($r1['stok'] >= 0 && $r1['stok'] <= $r1['dv']), 'Stoklar 0 ile dönen varlıklar toplamı arasında olmalı.', 'stok'],
            [!$tecil || $f['defter'] === 'bilanco' || ($r1['hazir'] >= 0 && $r1['alacak'] >= 0), 'Kasa, banka ve alacak tutarları 0 veya daha büyük olmalı.', 'hazir'],
            [!$tecil || $r1['kvyk'] > 0, 'Kısa vadeli borçları girin; kısa vadeli borç olmadan likidite oranı hesaplanamaz.', 'kvyk'],
            [!$tecil || ($f['gib_dusuk_ust'] > 0 && $f['gib_dusuk_ust'] < $f['gib_red_ust'] && $f['gib_red_ust'] <= 10 && $f['gib_orta_ay'] >= 1 && $f['gib_orta_ay'] <= 120
                && $f['gib_dusuk_ay'] >= 1 && $f['gib_dusuk_ay'] <= 120), 'Vergi dairesi eşiklerini kontrol edin: alt sınır üst sınırdan küçük, süreler 1 ile 120 ay arasında olmalı.', 'gib_red_ust'],
            [!$genel || $r1['dv'] > 0, 'Dönen varlıkları girin (0\'dan büyük).', 'dv'],
            [!$genel || $r1['kvyk'] > 0, 'Kısa vadeli yabancı kaynakları girin (0\'dan büyük).', 'kvyk'],
        ];
        foreach ($kontrol as [$ok, $m, $alan]) {
            if (!$ok) {
                throw new GirdiHatasi($m, $alan);
            }
        }
        if ($genel) {
            foreach (['stok', 'hazir', 'menkul', 'alacak', 'gaag', 'ta', 'uvyk', 'satis', 'smm', 'faaliyet_gider', 'amortisman'] as $c) {
                if (!($r1[$c] >= 0)) {
                    throw new GirdiHatasi('Tutarlar 0 veya daha büyük olmalı; yalnız özkaynak ve net kâr negatif olabilir.', 'stok');
                }
            }
            if (!($r1['ok'] > -1e15 && $r1['net_kar'] > -1e15)) {
                throw new GirdiHatasi('Özkaynak ve dönem net kârını sayı olarak girin (negatifse eksi işaretiyle).', 'ok');
            }
            $r2 = $rows[1] ?? null;
            if ($r2 !== null) {
                foreach (['stok', 'alacak', 'ta'] as $c) {
                    if (!($r2[$c] === null || $r2[$c] >= 0)) {
                        throw new GirdiHatasi('Dönem başı tutarları 0 veya daha büyük olmalı; özkaynak negatif olabilir.', 'stok_bas');
                    }
                }
                if (!($r2['ok'] === null || $r2['ok'] > -1e15)) {
                    throw new GirdiHatasi('Dönem başı tutarları 0 veya daha büyük olmalı; özkaynak negatif olabilir.', 'stok_bas');
                }
            }
        }
        $out = ['kik' => null, 'is_hacmi' => null, 'tecil' => null, 'genel' => null];
        if ($kik) {
            $out['kik'] = self::kik($f, $p);
            if (!($out['kik']['duz_dv'] >= 0 && $out['kik']['duz_ta'] > 0)) {
                throw new GirdiHatasi('Yıllara yaygın inşaat maliyetleri dönen varlıklardan ve aktif toplamından büyük olamaz.', 'k1_yyi_maliyet');
            }
            $out['is_hacmi'] = self::isHacmi($f, $p);
        } elseif ($tecil) {
            $out['tecil'] = self::tecil($f, $p);
        } else {
            $out['genel'] = self::genel($f);
        }
        return $out;
    }

    /** @return array<string, float|bool|null> */
    private static function kik(array $f, array $p): array
    {
        $rows = $f['donemler'];
        $a = ['yil_sayisi' => (float) count($rows)];
        foreach (['dv', 'yyi_maliyet', 'kvyk', 'yyi_hakedis', 'ta', 'ok', 'kvbb'] as $c) {
            $t = 0.0;
            foreach ($rows as $r) {
                $t += $r[$c];
            }
            $a['ort_' . $c] = $t / $a['yil_sayisi'];
        }
        $a['duz_dv'] = $a['ort_dv'] - $a['ort_yyi_maliyet'];
        $a['duz_kvyk'] = $a['ort_kvyk'] - $a['ort_yyi_hakedis'];
        $a['duz_ta'] = $a['ort_ta'] - $a['ort_yyi_maliyet'];
        $a['cari_oran'] = $a['duz_kvyk'] > 0 ? $a['duz_dv'] / $a['duz_kvyk'] : null;
        $a['cari_saglar'] = $a['cari_oran'] === null || $a['cari_oran'] >= $p['fo_kik_cari_oran_min'];
        $a['ozkaynak_orani'] = $a['duz_ta'] > 0 ? $a['ort_ok'] / $a['duz_ta'] : null;
        $a['ozkaynak_saglar'] = $a['ozkaynak_orani'] !== null && $a['ozkaynak_orani'] >= $p['fo_kik_ozkaynak_oran_min'];
        $a['kvbb_orani'] = $a['ort_ok'] > 0 ? $a['ort_kvbb'] / $a['ort_ok'] : null;
        $a['kvbb_saglar'] = $a['kvbb_orani'] !== null && $a['kvbb_orani'] < $p['fo_kik_kvbb_ozkaynak_max'];
        $a['yeterli'] = $a['cari_saglar'] && $a['ozkaynak_saglar'] && $a['kvbb_saglar'];
        $ay = (int) substr($f['ihale_tarihi'], 5, 2);
        $a['bilanco_yili'] = (float) ((int) substr($f['ihale_tarihi'], 0, 4) - ($ay <= $p['fo_kik_ilk_donem_ay'] ? 2 : 1));
        return $a;
    }

    /** İş hacmi (YİİUY 36–37, MAİUY 34–35, HAİUY 36–37). @return array<string, float|bool|null> */
    private static function isHacmi(array $f, array $p): array
    {
        $a = [];
        $acik = $f['usul'] === 'acik';
        $a['is_hacmi_var'] = $acik ? $f['teklif'] > 0 : $f['asgari_toplam_idare'] > 0 && $f['asgari_is_idare'] > 0;
        $carpan = 1.0;
        if ($f['is_turu'] === 'hizmet' && $acik) {
            foreach ($p['fo_kik_hizmet_carpan'] as $r) {
                if ((float) $r[0] === $f['yaygin_yil']) {
                    $carpan = (float) $r[1];
                    break;
                }
            }
        }
        $a['carpan'] = $carpan;
        $a['asgari_toplam'] = $acik ? Num::round2($f['teklif'] * $p['fo_kik_ciro_toplam_oran'] / 100 * $carpan) : $f['asgari_toplam_idare'];
        $a['asgari_is'] = $acik ? Num::round2($f['teklif'] * $p['fo_kik_ciro_is_oran'] / 100 * $carpan) : $f['asgari_is_idare'];
        $a['yalniz_b_uygula'] = $f['yalniz_b'] === 'evet' && $f['is_turu'] === 'yapim' && $acik;
        $a['yarim_is_kati'] = 0.5;
        $a['b_toplam_asgari'] = Num::round2($f['teklif'] * $p['fo_kik_yalniz_b_toplam_oran'] / 100);
        $a['toplam_katsayi'] = $f['ciro_yili'] > 0 ? $f['endeks_ilan'] / $f['endeks_ciro'] : 1.0;
        $a['is_katsayi'] = $f['is_guncelle'] === 'evet' ? $f['endeks_ilan'] / $f['endeks_fatura'] : 1.0;
        $a['guncel_toplam_ciro'] = Num::round2($f['toplam_ciro'] * $a['toplam_katsayi']);
        $a['guncel_is_ciro'] = Num::round2($f['is_ciro'] * $a['is_katsayi']);
        $a['toplam_saglar'] = $a['guncel_toplam_ciro'] >= $a['asgari_toplam'];
        $a['is_saglar'] = $a['guncel_is_ciro'] >= $a['asgari_is'];
        $a['is_hacmi_yeterli'] = $a['yalniz_b_uygula']
            ? $a['is_saglar'] || ($a['guncel_is_ciro'] >= $a['asgari_is'] * $a['yarim_is_kati'] && $a['guncel_toplam_ciro'] >= $a['b_toplam_asgari'])
            : $a['toplam_saglar'] || $a['is_saglar'];
        return $a;
    }

    /** @return array<string, float|bool|null> */
    private static function tecil(array $f, array $p): array
    {
        $r = $f['donemler'][0];
        $a = [];
        $a['pay'] = $f['defter'] === 'bilanco' ? $r['dv'] - $r['stok'] : $r['hazir'] + $r['alacak'];
        $a['borc'] = $r['kvyk'];
        $a['likidite'] = $a['pay'] / $a['borc'];
        $a['likidite_kesik'] = floor($a['pay'] * 100 / $a['borc'] + 0.0000001) / 100;
        $a['sgk_ret'] = $a['likidite_kesik'] >= $p['fo_tecil_sgk_red_alt'];
        $a['sgk_ay'] = $a['sgk_ret'] ? 0.0 : ($a['likidite_kesik'] <= $p['fo_tecil_sgk_dusuk_ust'] ? $p['fo_tecil_sgk_dusuk_ay'] : $p['fo_tecil_sgk_orta_ay']);
        $a['gib_ret'] = $a['likidite'] > $f['gib_red_ust'];
        $a['gib_ay'] = $a['gib_ret'] ? 0.0 : ($a['likidite'] <= $f['gib_dusuk_ust'] ? $f['gib_dusuk_ay'] : $f['gib_orta_ay']);
        return $a;
    }

    /** @return array<string, float|bool|null> */
    private static function genel(array $f): array
    {
        $rows = $f['donemler'];
        $r = $rows[0];
        $b = $rows[1] ?? null;
        $a = ['bas_var' => count($rows) >= 2, 'kvyk' => $r['kvyk'], 'ok' => $r['ok'], 'ta' => $r['ta'], 'satis' => $r['satis']];
        $a['cari_oran'] = $r['dv'] / $a['kvyk'];
        $a['asit_test'] = ($r['dv'] - $r['stok']) / $a['kvyk'];
        $a['asit_test_gaag'] = ($r['dv'] - $r['stok'] - $r['gaag']) / $a['kvyk'];
        $a['nakit_orani'] = ($r['hazir'] + $r['menkul']) / $a['kvyk'];
        $a['borc_ozkaynak'] = $a['ok'] > 0 ? ($a['kvyk'] + $r['uvyk']) / $a['ok'] : null;
        $a['kaldirac'] = $a['ta'] > 0 ? ($a['kvyk'] + $r['uvyk']) / $a['ta'] * 100 : null;
        $a['ozkaynak_aktif'] = $a['ta'] > 0 ? $a['ok'] / $a['ta'] * 100 : null;
        foreach (['stok', 'alacak', 'ok', 'ta'] as $c) {
            $a['ort_' . $c] = $a['bas_var'] && $b[$c] !== null ? ($b[$c] + $r[$c]) / 2 : $r[$c];
        }
        $a['stok_devir_hizi'] = $a['ort_stok'] > 0 ? $r['smm'] / $a['ort_stok'] : null;
        $a['stok_devir_suresi'] = $a['stok_devir_hizi'] === null || $a['stok_devir_hizi'] == 0 ? null : $f['gun'] / $a['stok_devir_hizi'];
        $a['alacak_devir_hizi'] = $a['ort_alacak'] > 0 ? $a['satis'] / $a['ort_alacak'] : null;
        $a['alacak_tahsil_suresi'] = $a['alacak_devir_hizi'] === null || $a['alacak_devir_hizi'] == 0 ? null : $f['gun'] / $a['alacak_devir_hizi'];
        $a['brut_kar_marji'] = $a['satis'] > 0 ? ($a['satis'] - $r['smm']) / $a['satis'] * 100 : null;
        $a['faaliyet_kari'] = $a['satis'] - $r['smm'] - $r['faaliyet_gider'];
        $a['faaliyet_kar_marji'] = $a['satis'] > 0 ? $a['faaliyet_kari'] / $a['satis'] * 100 : null;
        $a['favok'] = $a['faaliyet_kari'] + $r['amortisman'];
        $a['favok_marji'] = $a['satis'] > 0 ? $a['favok'] / $a['satis'] * 100 : null;
        $a['net_kar_marji'] = $a['satis'] > 0 ? $r['net_kar'] / $a['satis'] * 100 : null;
        $a['roe'] = $a['ort_ok'] > 0 ? $r['net_kar'] / $a['ort_ok'] * 100 : null;
        $a['roa'] = $a['ort_ta'] > 0 ? $r['net_kar'] / $a['ort_ta'] * 100 : null;
        return $a;
    }

    /**
     * Bilanço yılı açıklaması (koddan).
     * @param array<string, mixed> $f
     */
    public static function yilMetni(array $f, array $kik): string
    {
        $y = (int) $kik['bilanco_yili'];
        $ilk = (int) substr($f['ihale_tarihi'], 0, 4) - $y === 2;
        $ek = $f['is_turu'] === 'yapim' ? ($ilk ? ($y - 1) . ' ve ' . ($y - 2) : ($y - 1) . ' (ve gerekirse ' . ($y - 2) . ')') : (string) ($y - 1);
        $m = 'İhale tarihi ' . date('d.m.Y', (int) strtotime($f['ihale_tarihi'])) . ': ' . $y . ' yılı bilançosu sunulur. Kriterler sağlanamazsa '
            . $y . ' ile ' . $ek . ' yıllarının tutar ortalaması kullanılabilir.';
        if (($f['ilan_tarihi'] ?? $f['ihale_tarihi']) < '2026-05-09') {
            $m .= ' İlanı 09.05.2026\'dan önce yapılan ihalelerde değişiklik öncesi hüküm uygulanır (YİİUY geçici md. 35); sunulacak yıl farklı olabilir.';
        }
        return $m;
    }

    /**
     * @param array<string, mixed> $q
     * @return array{in: array<string, string>, f: array, sonuc: ?array, hata: ?string, hataAlan: string}
     */
    public static function sorgu(array $q): array
    {
        $s = static fn (string $k, string $d = ''): string => is_string($q[$k] ?? null) ? trim($q[$k]) : $d;
        $f = self::girdi($q);
        $in = ['kip' => $f['kip'], 'is_turu' => $f['is_turu'], 'ihale_tarihi' => $s('ihale_tarihi', Tax::date()->format('Y-m-d')), 'usul' => $f['usul'],
            'yaygin_yil' => (string) (int) $f['yaygin_yil'], 'yalniz_b' => $f['yalniz_b'] === 'evet' ? '1' : '', 'defter' => $f['defter'], 'gun' => (string) (int) $f['gun']];
        foreach (['teklif', 'toplam_ciro', 'is_ciro', 'asgari_toplam_idare', 'asgari_is_idare', 'ilan_tarihi', 'fatura_tarihi', 'ciro_yili'] as $k) {
            $in[$k] = $s($k);
        }
        foreach (self::GIB_VARSAYILAN as $k => $v) {
            $in[$k] = $s($k, $v);
        }
        for ($y = 1; $y <= 3; $y++) {
            foreach (array_keys(self::KIK_KALEMLER) as $c) {
                $in['k' . $y . '_' . $c] = $s('k' . $y . '_' . $c);
            }
        }
        foreach (self::GENEL_ALANLAR as $c) {
            $in[$c] = $s($c);
        }
        foreach (self::BAS_ALANLAR as $c) {
            $in[$c . '_bas'] = $s($c . '_bas');
        }
        $ana = $f['kip'] === 'kik' ? 'k1_dv' : 'dv';
        $anaTecil = $f['kip'] === 'tecil' ? 'kvyk' : $ana;
        if ($in[$anaTecil] === '') {
            $gonderildi = array_key_exists($anaTecil, $q) && $q[$anaTecil] !== null;
            $m = match ($f['kip']) {
                'kik' => 'Her yıl için dönen varlıkları girin (0\'dan büyük).',
                'tecil' => 'Kısa vadeli borçları girin; kısa vadeli borç olmadan likidite oranı hesaplanamaz.',
                default => 'Dönen varlıkları girin (0\'dan büyük).',
            };
            return ['in' => $in, 'f' => $f, 'sonuc' => null, 'hata' => $gonderildi ? $m : null, 'hataAlan' => $anaTecil];
        }
        try {
            return ['in' => $in, 'f' => $f, 'sonuc' => self::hesapla($f), 'hata' => null, 'hataAlan' => ''];
        } catch (GirdiHatasi $e) {
            return ['in' => $in, 'f' => $f, 'sonuc' => null, 'hata' => $e->getMessage(), 'hataAlan' => $e->alan];
        }
    }
}
