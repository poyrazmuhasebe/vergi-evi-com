<?php
declare(strict_types=1);

namespace App\Core\KurumKontrol;

use App\Core\Database;
use App\Core\KurumRehberi;

/**
 * Önceki GİB görüntüsü (kurum_rehberi_kaynak) ile yeni tarama arasındaki farklar, sınıflandırma ve eşik korumaları.
 *
 * Karşılaştırma iki GİB görüntüsü arasındadır, site ile GİB arasında değil: sitede bilinçli olarak farklı tutulan satırlar (eski bina
 * hatları, GİB dışı kaynaklı numaralar, panelden düzeltilmiş kayıtlar) yalnız GİB'de gerçekten bir şey değiştiğinde gündeme gelir.
 *
 * Fark türleri: numara_degisti (aynı kurum + aynı birimde tek numara başka numaraya döndü), numara_eklendi, numara_kayboldu,
 * birim_adi_degisti (aynı numara başka birim adıyla), not_degisti, alan_degisti (ad/tür/adres/ilçe/e-posta/kod), yeni_kurum,
 * kaybolan_kurum, supheli (ayrıştırılamayan yeni satır), kisisel (cep numarası ya da kişi adı biçimli birim; numarası saklanmaz).
 *
 * Sınıf: 'otomatik' — yalnız numara_degisti ve numara_eklendi, sitedeki satır kaynak değerle birebir aynıysa (panelden değişmemiş) ve
 * yeni değer geçerli biçimdeyse; 'zaten' — site zaten yeni hâlde; 'bildirim' — GİB'de kaybolan numara/kurum ve şüpheli satır: siteye
 * dokunulmaz, bir kez bildirilir; 'bekliyor' — geri kalan her şey (yeni kurum, ad/slug, adres, tür, birim adı, not): siteye dokunulmaz,
 * GİB'de durdukça her koşuda yeniden bildirilir. Görüntüye (kurum_rehberi_kaynak) otomatik + zaten + bildirim işlenir.
 */
final class Karsilastirici
{
    public const ORAN_SINIRI = 0.03;
    public const DUSUS_SINIRI = 0.20;
    public const IL_SAYISI = 81;

    private const KISI = '/\b(bey|hanım|bay|bayan)\b/iu';

    /** @return array{0: string, 1: string} [telefon|dahili anahtarı] */
    private static function no(array $r): string
    {
        return $r[1] . '|' . $r[2];
    }

    /**
     * Yeni görüntüdeki adları önceki görüntüyle uyumlar: yalnız "(İl)" eki farkı ad değişikliği sayılmaz (ek, birden çok ilde aynı adlı
     * birim olup olmamasına bağlı; tek ilin taranması ya da başka ildeki değişiklik mevcut kurumun adını değiştirmesin).
     */
    public static function adlariUyumla(array $eski, array $yeni): array
    {
        foreach ($yeni['kurumlar'] as $kim => &$k) {
            $o = $eski['kurumlar'][$kim] ?? null;
            if ($o !== null && $o['ad'] !== $k['ad']) {
                $ek = ' (' . $k['il'] . ')';
                $yalin = static fn (string $s): string => str_ends_with($s, $ek) ? substr($s, 0, -strlen($ek)) : $s;
                if ($yalin($o['ad']) === $yalin($k['ad'])) {
                    $k['ad'] = $o['ad'];
                }
            }
        }
        unset($k);
        return $yeni;
    }

    /**
     * @param array<string, array> $eski il => görüntü
     * @param array<string, array> $yeni il => görüntü (yalnız taranan iller)
     * @return list<array<string, mixed>> farklar
     */
    public static function farklar(array $eski, array $yeni): array
    {
        $out = [];
        foreach ($yeni as $il => $g) {
            $o = $eski[$il] ?? ['kurumlar' => [], 'supheli' => []];
            foreach ($g['kurumlar'] as $kim => $k) {
                $ok = $o['kurumlar'][$kim] ?? null;
                $taban = ['il' => $il, 'kimlik' => (string) $kim, 'kurum' => $ok['ad'] ?? $k['ad']];
                if ($ok === null) {
                    $out[] = $taban + ['tur' => 'yeni_kurum', 'eski' => null, 'yeni' => $k];
                    continue;
                }
                if (empty($k['ek'])) {
                    foreach (['ad', 'tur', 'adres', 'ilce', 'eposta', 'kod'] as $alan) {
                        if ((string) $ok[$alan] !== (string) $k[$alan]) {
                            $out[] = $taban + ['tur' => 'alan_degisti', 'alan' => $alan, 'eski' => (string) $ok[$alan], 'yeni' => (string) $k[$alan]];
                        }
                    }
                }
                array_push($out, ...self::satirFarklari($taban, $ok['satirlar'], $k['satirlar']));
            }
            foreach ($o['kurumlar'] as $kim => $ok) {
                if (!isset($g['kurumlar'][$kim])) {
                    $out[] = ['il' => $il, 'kimlik' => (string) $kim, 'kurum' => $ok['ad'], 'tur' => 'kaybolan_kurum', 'eski' => $ok, 'yeni' => null];
                }
            }
            foreach ((array) ($g['kisisel'] ?? []) as $kim => $n) {
                $onceki = (int) ($o['kisisel'][$kim] ?? 0);
                if ((int) $n > $onceki) {
                    $ad = $g['kurumlar'][$kim]['ad'] ?? ($o['kurumlar'][$kim]['ad'] ?? (string) $kim);
                    $out[] = ['il' => $il, 'kimlik' => (string) $kim, 'kurum' => $ad, 'tur' => 'kisisel', 'eski' => $onceki, 'yeni' => (int) $n];
                }
            }
            $eskiSup = [];
            foreach ((array) ($o['supheli'] ?? []) as $s) {
                $eskiSup[($s['kimlik'] ?? '') . '|' . ($s['ham'] ?? '')] = true;
            }
            foreach ((array) ($g['supheli'] ?? []) as $s) {
                if (!isset($eskiSup[($s['kimlik'] ?? '') . '|' . ($s['ham'] ?? '')])) {
                    $ad = $g['kurumlar'][$s['kimlik'] ?? '']['ad'] ?? ($o['kurumlar'][$s['kimlik'] ?? '']['ad'] ?? (string) ($s['kimlik'] ?? ''));
                    $out[] = ['il' => $il, 'kimlik' => (string) ($s['kimlik'] ?? ''), 'kurum' => $ad, 'tur' => 'supheli', 'eski' => null, 'yeni' => $s];
                }
            }
        }
        return $out;
    }

    /** @return list<array<string, mixed>> */
    private static function satirFarklari(array $taban, array $eski, array $yeni): array
    {
        $out = [];
        $grupla = static function (array $rows): array {
            $g = [];
            foreach ($rows as $r) {
                $g[$r[0]][self::no($r)] = $r;
            }
            return $g;
        };
        $eg = $grupla($eski);
        $yg = $grupla($yeni);
        $eklenen = [];
        $kaybolan = [];
        foreach (array_unique(array_merge(array_keys($eg), array_keys($yg))) as $birim) {
            $birim = (string) $birim;
            $e = $eg[$birim] ?? [];
            $y = $yg[$birim] ?? [];
            foreach (array_intersect_key($y, $e) as $no => $r) {
                if ($e[$no][3] !== $r[3]) {
                    $out[] = $taban + ['tur' => 'not_degisti', 'eski' => $e[$no], 'yeni' => $r];
                }
            }
            $r = array_values(array_diff_key($e, $y));
            $a = array_values(array_diff_key($y, $e));
            if (count($r) === 1 && count($a) === 1) {
                $out[] = $taban + ['tur' => 'numara_degisti', 'eski' => $r[0], 'yeni' => $a[0]];
                continue;
            }
            array_push($eklenen, ...$a);
            array_push($kaybolan, ...$r);
        }
        // Aynı numara başka birim adıyla: ad değişikliği (yeni satır eklenmez)
        foreach ($eklenen as $i => $a) {
            foreach ($kaybolan as $j => $r) {
                if (self::no($a) === self::no($r)) {
                    $out[] = $taban + ['tur' => 'birim_adi_degisti', 'eski' => $r, 'yeni' => $a];
                    unset($eklenen[$i], $kaybolan[$j]);
                    break;
                }
            }
        }
        foreach ($eklenen as $a) {
            $out[] = $taban + ['tur' => 'numara_eklendi', 'eski' => null, 'yeni' => $a];
        }
        foreach ($kaybolan as $r) {
            $out[] = $taban + ['tur' => 'numara_kayboldu', 'eski' => $r, 'yeni' => null];
        }
        return $out;
    }

    /** Fark kaç satırı etkiliyor (oran eşiği için). */
    public static function satirEtkisi(array $f): int
    {
        return match ($f['tur']) {
            'yeni_kurum' => max(1, count($f['yeni']['satirlar'] ?? [])),
            'kaybolan_kurum' => max(1, count($f['eski']['satirlar'] ?? [])),
            default => 1,
        };
    }

    /**
     * Eşik korumaları. Otomatik uygulama ancak tümü sağlanırsa: tarama tam (81 il), değişen satır < %3, hiçbir ilde GİB'in döndürdüğü
     * birim sayısı ya da sitenin kurum sayısı %20'den fazla düşmedi (GİB kesintisi / biçim değişikliği koruması).
     * @return array{gecti: bool, nedenler: list<string>, oran: float, etkilenen: int, toplam: int, iller: array<string, array>}
     */
    public static function esikler(array $eski, array $yeni, array $farklar, bool $tam): array
    {
        $nedenler = [];
        if (!$tam) {
            $nedenler[] = 'tarama tüm illeri kapsamıyor';
        }
        if ($tam && count($yeni) !== self::IL_SAYISI) {
            $nedenler[] = 'taranan il sayısı ' . count($yeni) . ' (beklenen ' . self::IL_SAYISI . ')';
        }
        $toplam = 0;
        $iller = [];
        foreach ($yeni as $il => $g) {
            $o = $eski[$il] ?? null;
            $eskiSatir = $o ? array_sum(array_map(static fn ($k) => count($k['satirlar']), $o['kurumlar'])) : 0;
            $toplam += $eskiSatir;
            $s = ['birim_eski' => (int) ($o['birim_sayisi'] ?? 0), 'birim_yeni' => (int) $g['birim_sayisi'],
                'kurum_eski' => $o ? count($o['kurumlar']) : 0, 'kurum_yeni' => count($g['kurumlar']), 'satir_eski' => $eskiSatir,
                'satir_yeni' => array_sum(array_map(static fn ($k) => count($k['satirlar']), $g['kurumlar']))];
            foreach ([['birim_eski', 'birim_yeni', 'GİB birim sayısı'], ['kurum_eski', 'kurum_yeni', 'kurum sayısı']] as [$a, $b, $ad]) {
                if ($s[$a] > 0 && $s[$b] < $s[$a] * (1 - self::DUSUS_SINIRI)) {
                    $nedenler[] = "{$il}: {$ad} {$s[$a]} → {$s[$b]} (%" . (int) round((1 - $s[$b] / $s[$a]) * 100) . ' düşüş)';
                }
            }
            $iller[$il] = $s;
        }
        $etkilenen = array_sum(array_map([self::class, 'satirEtkisi'], array_filter($farklar, static fn ($f) => $f['tur'] !== 'supheli')));
        $oran = $toplam > 0 ? $etkilenen / $toplam : ($etkilenen > 0 ? 1.0 : 0.0);
        if ($oran >= self::ORAN_SINIRI) {
            $nedenler[] = sprintf('değişen satır oranı %%%.1f (sınır %%%d; %d / %d satır)', $oran * 100, (int) (self::ORAN_SINIRI * 100), $etkilenen, $toplam);
        }
        return ['gecti' => $nedenler === [], 'nedenler' => $nedenler, 'oran' => round($oran, 4), 'etkilenen' => $etkilenen, 'toplam' => $toplam, 'iller' => $iller];
    }

    /** Yeni satır otomatik yazılabilir mi: geçerli biçim, cep/kişi adı yok. Sorun varsa nedeni. */
    public static function satirSorunu(array $r): ?string
    {
        [$b, $t, $d] = $r;
        if (str_starts_with($t, '05') || preg_match(self::KISI, $b) === 1) {
            return 'kişisel veri olabilir';
        }
        if ($t === '' || preg_match(Donusturucu::TEL_BICIMI, $t) !== 1) {
            return 'telefon biçimi geçersiz';
        }
        if (preg_match('/^(\d+(, \d+)*)?$/', $d) !== 1) {
            return 'dahili biçimi geçersiz';
        }
        if ($b === '' || mb_strlen($b) > 160 || str_contains($b, '?') || mb_strlen($r[3]) > 300) {
            return 'birim adı geçersiz';
        }
        return null;
    }

    /** Kişisel olabilecek satırın numarası saklanmaz/bildirilmez. */
    private static function maskele(array $f): array
    {
        foreach (['eski', 'yeni'] as $y) {
            if (is_array($f[$y]) && isset($f[$y][1]) && is_string($f[$y][1]) && (str_starts_with($f[$y][1], '05') || preg_match(self::KISI, (string) $f[$y][0]) === 1)) {
                $f[$y][1] = '(gizlendi)';
                $f[$y][0] = preg_match(self::KISI, (string) $f[$y][0]) === 1 ? '(gizlendi)' : $f[$y][0];
            }
        }
        return $f;
    }

    /**
     * Farkları sitedeki kayıtlara göre sınıflar (sinif, neden, hedef). Siteden yalnız okur.
     * @return list<array<string, mixed>>
     */
    public static function siniflandir(array $farklar, Database $db): array
    {
        $kurumlar = [];
        foreach ($db->fetchAll('SELECT id, ad, il, tur, adres, ilce, eposta, kod FROM kurumlar') as $k) {
            $kurumlar[KurumRehberi::kurumKey((string) $k['ad']) . '|' . KurumRehberi::norm((string) $k['il'])][] = $k;
        }
        $satirOnbellek = [];
        $satirlar = static function (int $kid) use ($db, &$satirOnbellek): array {
            return $satirOnbellek[$kid] ??= $db->fetchAll('SELECT id, birim, telefon, dahili, aciklama, kaynak_turu, gizli FROM kurum_numaralari WHERE kurum_id = ?', [$kid]);
        };
        $out = [];
        foreach ($farklar as $f) {
            $f['sinif'] = 'bekliyor';
            $f['neden'] = '';
            $f['hedef'] = null;
            $adaylar = $kurumlar[KurumRehberi::kurumKey((string) $f['kurum']) . '|' . KurumRehberi::norm((string) $f['il'])] ?? [];
            $site = count($adaylar) === 1 ? $adaylar[0] : null;
            $tur = $f['tur'];
            $yeniSatir = in_array($tur, ['numara_degisti', 'numara_eklendi', 'birim_adi_degisti', 'not_degisti'], true) ? $f['yeni'] : null;
            if ($yeniSatir !== null && self::satirSorunu($yeniSatir) === 'kişisel veri olabilir') {
                $f = self::maskele($f);
                $f['tur'] = 'kisisel';
                $f['sinif'] = 'bildirim';
                $f['neden'] = 'Kişisel veri olabilir (cep numarası ya da kişi adı); atlandı';
                $out[] = $f;
                continue;
            }
            if (in_array($tur, ['numara_degisti', 'numara_eklendi'], true)) {
                $sorun = self::satirSorunu($f['yeni']);
                if ($site === null) {
                    $f['neden'] = $adaylar ? 'Sitede aynı adlı birden çok kurum var' : 'Kurum sitede bulunamadı';
                } elseif ($sorun !== null) {
                    $f['neden'] = 'Yeni değer: ' . $sorun;
                } else {
                    $rows = $satirlar((int) $site['id']);
                    [$yb, $yt, $yd] = $f['yeni'];
                    $zaten = array_filter($rows, static fn ($r) => $r['birim'] === $yb && $r['telefon'] === $yt && $r['dahili'] === $yd);
                    if ($zaten) {
                        $f['sinif'] = 'zaten';
                        $f['neden'] = 'Sitede zaten var';
                    } elseif ($tur === 'numara_eklendi') {
                        $baska = array_filter($rows, static fn ($r) => $r['telefon'] === $yt && $r['dahili'] === $yd);
                        if ($baska) {
                            $f['neden'] = 'Aynı numara sitede başka birim adıyla var';
                        } else {
                            $f['sinif'] = 'otomatik';
                            $f['hedef'] = ['kurum_id' => (int) $site['id']];
                        }
                    } else {
                        [$eb, $et, $ed, $en] = $f['eski'];
                        $tam = array_values(array_filter($rows, static fn ($r) => $r['birim'] === $eb && $r['telefon'] === $et && $r['dahili'] === $ed
                            && $r['aciklama'] === $en && (int) $r['gizli'] === 0 && $r['kaynak_turu'] === 'resmi'));
                        if (count($tam) === 1) {
                            $f['sinif'] = 'otomatik';
                            $f['hedef'] = ['kurum_id' => (int) $site['id'], 'numara_id' => (int) $tam[0]['id']];
                        } elseif (count($tam) > 1) {
                            $f['neden'] = 'Sitede eski değerle birden çok satır var';
                        } elseif (array_filter($rows, static fn ($r) => $r['telefon'] === $et && $r['dahili'] === $ed)) {
                            $f['neden'] = 'Satır panelden değiştirilmiş (kaynak değerle aynı değil)';
                        } else {
                            $f['neden'] = 'Eski numara sitede yok (panelden değiştirilmiş ya da silinmiş)';
                        }
                    }
                }
            } elseif ($tur === 'numara_kayboldu' && $site !== null) {
                [$eb, $et, $ed] = $f['eski'];
                if (!array_filter($satirlar((int) $site['id']), static fn ($r) => $r['telefon'] === $et && $r['dahili'] === $ed)) {
                    $f['sinif'] = 'zaten';
                    $f['neden'] = 'Sitede zaten yok';
                } else {
                    $f['sinif'] = 'bildirim';
                    $f['neden'] = "GİB'de artık yok; site numaraları otomatik silinmez (bir kez bildirilir)";
                }
            } elseif ($tur === 'yeni_kurum' && $site !== null) {
                $f['sinif'] = 'zaten';
                $f['neden'] = 'Aynı ad ve ilde kurum sitede var';
            } elseif (in_array($tur, ['birim_adi_degisti', 'not_degisti'], true) && $site !== null
                && array_filter($satirlar((int) $site['id']), static fn ($r) => $r['birim'] === $f['yeni'][0] && $r['telefon'] === $f['yeni'][1]
                    && $r['dahili'] === $f['yeni'][2] && ($tur === 'birim_adi_degisti' || $r['aciklama'] === $f['yeni'][3]))) {
                $f['sinif'] = 'zaten';
                $f['neden'] = 'Sitede zaten güncel';
            } elseif ($tur === 'alan_degisti' && $site !== null && in_array($f['alan'], ['adres', 'ilce', 'eposta', 'kod', 'tur'], true)
                && (string) $site[$f['alan']] === (string) $f['yeni']) {
                $f['sinif'] = 'zaten';
                $f['neden'] = 'Sitede zaten güncel';
            } else {
                $f['neden'] = match ($tur) {
                    'yeni_kurum' => "GİB'de yeni birim; yeni kurum otomatik eklenmez",
                    'kaybolan_kurum' => "GİB'de artık yok; kurum otomatik silinmez (bir kez bildirilir)",
                    'alan_degisti' => match ($f['alan']) {
                        'ad' => 'Kurum adı (ve sayfa adresi) otomatik değişmez',
                        'tur' => 'Kurum türü otomatik değişmez',
                        'adres', 'ilce' => 'Adres değişikliği otomatik uygulanmaz',
                        default => 'Kurum bilgisi otomatik değişmez',
                    },
                    'birim_adi_degisti' => 'Birim adı değişikliği otomatik uygulanmaz',
                    'not_degisti' => 'Kaynak notu değişti; otomatik uygulanmaz',
                    'supheli' => 'Ayrıştırılamayan satır; elle bakılmalı',
                    'numara_kayboldu' => 'Kurum sitede bulunamadı',
                    default => 'Otomatik uygulanmaz',
                };
            }
            if ($f['sinif'] === 'bekliyor' && in_array($f['tur'], ['kaybolan_kurum', 'numara_kayboldu', 'supheli', 'kisisel'], true)) {
                // Silme hiçbir zaman otomatik değil; şüpheli satır elle bakılır. Bir kez bildirilir, görüntüye işlenir (her ay yinelenmez).
                $f['sinif'] = 'bildirim';
            }
            $out[] = $f;
        }
        return $out;
    }

    /**
     * Önceki görüntü + uygulanan/zaten güncel farklar = yeni kaynak görüntüsü. Bekleyen farklar görüntüye işlenmez: GİB'de durdukça
     * sonraki koşularda yeniden bildirilir. Geri almada ters yönde (uygulanan farkları geri çevirerek) kullanılır.
     * @param array<string, array> $goruntu il => görüntü (değiştirilir)
     * @param list<array> $farklar
     */
    public static function goruntuyeIsle(array $goruntu, array $farklar, bool $ters = false): array
    {
        foreach ($farklar as $f) {
            $il = $f['il'];
            $kim = $f['kimlik'];
            [$eski, $yeni] = $ters ? [$f['yeni'], $f['eski']] : [$f['eski'], $f['yeni']];
            $k = &$goruntu[$il]['kurumlar'][$kim];
            switch ($f['tur']) {
                case 'yeni_kurum':
                case 'kaybolan_kurum':
                    if ($yeni === null) {
                        unset($goruntu[$il]['kurumlar'][$kim]);
                    } else {
                        $k = $yeni;
                    }
                    break;
                case 'alan_degisti':
                    if (is_array($k)) {
                        $k[$f['alan']] = $yeni;
                    }
                    break;
                case 'numara_degisti':
                case 'numara_eklendi':
                case 'numara_kayboldu':
                case 'birim_adi_degisti':
                case 'not_degisti':
                    if (!is_array($k)) {
                        break;
                    }
                    $rows = $k['satirlar'];
                    $yer = null;
                    if ($eski !== null) {
                        foreach ($rows as $i => $r) {
                            if ($r === $eski) {
                                $yer = $i;
                                break;
                            }
                        }
                    }
                    if ($yer !== null && $yeni !== null) {
                        $rows[$yer] = $yeni;
                    } elseif ($yer !== null) {
                        array_splice($rows, $yer, 1);
                    } elseif ($yeni !== null && !in_array($yeni, $rows, true)) {
                        $rows[] = $yeni;
                    }
                    $k['satirlar'] = array_values($rows);
                    break;
                case 'kisisel':
                    if (is_int($yeni)) {
                        $goruntu[$il]['kisisel'][$kim] = $yeni;
                    }
                    break;
                case 'supheli':
                    $s = &$goruntu[$il]['supheli'];
                    $s = is_array($s) ? $s : [];
                    if ($ters) {
                        $s = array_values(array_filter($s, static fn ($x) => $x !== $f['yeni']));
                    } elseif (!in_array($f['yeni'], $s, true)) {
                        $s[] = $f['yeni'];
                    }
                    unset($s);
                    break;
            }
            unset($k);
            if (isset($goruntu[$il]['kurumlar'][$kim]) && $goruntu[$il]['kurumlar'][$kim] === null) {
                unset($goruntu[$il]['kurumlar'][$kim]);
            }
        }
        return $goruntu;
    }
}
