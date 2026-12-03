<?php
declare(strict_types=1);

namespace App\Tools\Ortalamavade;

use App\Core\Formul\Arac;
use App\Core\Formul\Plan;
use App\Core\Logger;
use App\Core\Num;

/**
 * Çek / senet listesinin ağırlıklı ortalama vadesi.
 *
 *   gün_i      = vade_i − baz tarih (takvim günü; baz tarihten önceki vadeler eksi)
 *   ortalama   = Σ (tutar_i × gün_i) / Σ tutar_i
 *   ort. tarih = baz tarih + yuvarla(ortalama)   (yarım gün yukarı, eksi değerlerde mutlak değere göre)
 *
 * Ortalama vade tarihi baz tarihten bağımsızdır (yuvarlama hariç); baz tarih yalnızca "kaç gün" sorusunun yanıtını değiştirir.
 * Aynı formül görünümün betiğinde birebir tekrarlanır.
 *
 * Formül sistemi: yayında bir sürüm varsa hesap (günler, ağırlıklı ortalama, yuvarlama, ortalama tarih, paylar) onunla yapılır
 * (ilk tanım app/tools/ortalamavade/formul.json; form satırlarının okunması burada kalır, geçerli satırlar liste girdisi olur);
 * yoksa ya da formül hata verirse aşağıdaki kod (yedek) çalışır. Tarihlerin "GG.AA.YYYY" biçimlenmesi kodda.
 */
final class Calculator
{
    public const AZAMI_SATIR = 200;
    public const AZAMI_HATA = 'En fazla 200 satır girilebilir. Fazla satırları silin ya da listeyi bölerek hesaplayın.';

    /**
     * Form satırlarını doğrular. Tutarı ve vadesi boş satırlar atlanır.
     * @param array<int, mixed> $tutarlar
     * @param array<int, mixed> $vadeler  Y-m-d
     * @return array<int, array{0: float, 1: \DateTimeImmutable, 2: int}>  [tutar, vade, satır no]
     * @throws \InvalidArgumentException
     */
    public static function satirlar(array $tutarlar, array $vadeler): array
    {
        $tz = new \DateTimeZone('Europe/Istanbul');
        $n = max(count($tutarlar), count($vadeler));
        if ($n > self::AZAMI_SATIR) {
            throw new \InvalidArgumentException(self::AZAMI_HATA); // sessizce kesmek yerine açık uyarı (JS ile aynı)
        }
        $tutarlar = array_values($tutarlar);
        $vadeler = array_values($vadeler);
        $out = [];
        for ($i = 0; $i < $n; $i++) {
            $t = is_string($tutarlar[$i] ?? null) ? trim($tutarlar[$i]) : '';
            $v = is_string($vadeler[$i] ?? null) ? trim($vadeler[$i]) : '';
            if ($t === '' && $v === '') {
                continue;
            }
            $no = $i + 1;
            if ($t === '') {
                throw new \InvalidArgumentException("{$no}. satır: tutar eksik.");
            }
            if ($v === '') {
                throw new \InvalidArgumentException("{$no}. satır: vade tarihi eksik.");
            }
            $tn = Num::parse($t);
            if (!Num::valid($tn, 0.01)) {
                throw new \InvalidArgumentException("{$no}. satır: tutarı 0'dan büyük, rakam ve ondalık için virgülle girin (ör. 10.000,00).");
            }
            if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $mm) || !checkdate((int) $mm[2], (int) $mm[3], (int) $mm[1]) || (int) $mm[1] < 1900 || (int) $mm[1] > 2200) {
                throw new \InvalidArgumentException("{$no}. satır: vade tarihi geçersiz.");
            }
            $out[] = [$tn, new \DateTimeImmutable($v, $tz), $no];
        }
        if ($out === []) {
            throw new \InvalidArgumentException('En az bir satıra tutar ve vade tarihi girin.');
        }
        return $out;
    }

    /** Y-m-d biçimli, takvimde var olan ve 1900–2200 arasındaki tarih; aksi halde null (JS: dnum). */
    public static function tarih(mixed $v): ?\DateTimeImmutable
    {
        $s = is_string($v) ? trim($v) : '';
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]) && (int) $m[1] >= 1900 && (int) $m[1] <= 2200
            ? new \DateTimeImmutable($s, new \DateTimeZone('Europe/Istanbul')) : null;
    }

    /**
     * Sorgu parametrelerini (JS kapalıyken GET formu: baz, tutar[], vade[]) okur ve hesaplar. Baz tarih gönderilmemişse
     * bugün kullanılır; gönderilmiş ama geçersizse varsayılana dönülmez, JS ile aynı hata ("Baz tarihi seçin.") verilir.
     * Doğrulama sırası JS ile aynıdır: önce satırlar, sonra baz tarih; tüm satırlar boşsa hesap ve hata yoktur.
     * @param array<string, mixed> $q
     * @return array{baz: string, satirlar: array<int, array{tutar: string, vade: string}>, sonuc: ?array, hata: ?string, girdi: bool}
     */
    public static function sorgu(array $q, \DateTimeImmutable $today): array
    {
        $arr = static function (mixed $v): array {
            if (!is_array($v)) {
                return [];
            }
            $v = array_slice(array_values($v), 0, self::AZAMI_SATIR + 1); // +1: sınır aşımı satirlar()'da hata olarak bildirilir
            return array_map(static fn ($x) => is_string($x) ? trim($x) : '', $v);
        };
        $tutarlar = $arr($q['tutar'] ?? null);
        $vadeler = $arr($q['vade'] ?? null);
        $bazVar = array_key_exists('baz', $q);
        $bazRaw = is_string($q['baz'] ?? null) ? trim($q['baz']) : '';
        $baz = $bazVar ? self::tarih($bazRaw) : $today;

        // Formda en az 5 satır (JS kapalıyken de yeterli giriş alanı olsun)
        $n = max(5, count($tutarlar), count($vadeler));
        $satirlar = [];
        for ($i = 0; $i < $n; $i++) {
            $satirlar[] = ['tutar' => $tutarlar[$i] ?? '', 'vade' => $vadeler[$i] ?? ''];
        }
        $sonuc = null;
        $hata = null;
        if (array_filter([...$tutarlar, ...$vadeler], static fn ($x) => $x !== '') !== []) {
            try {
                $liste = self::satirlar($tutarlar, $vadeler);
                if ($baz === null) {
                    throw new \InvalidArgumentException('Baz tarihi seçin.');
                }
                $sonuc = self::hesap($baz, $liste);
            } catch (\InvalidArgumentException $e) {
                $hata = $e->getMessage();
            }
        }
        return [
            'baz' => $baz ? $baz->format('Y-m-d') : $bazRaw,
            'satirlar' => $satirlar,
            'sonuc' => $sonuc,
            'hata' => $hata,
            'girdi' => array_key_exists('tutar', $q) || $bazVar,
        ];
    }

    /**
     * Yayındaki formülle hesap (yoksa / bozuksa null); doğrulama hatası DogrulamaHatasi (InvalidArgumentException) olarak fırlar.
     * @param array<int, array{0: float, 1: \DateTimeImmutable}> $satirlar
     * @return array<string, mixed>|null
     */
    private static function formul(\DateTimeImmutable $baz, array $satirlar): ?array
    {
        $liste = [];
        foreach ($satirlar as $s) {
            $t = (float) $s[0];
            if (is_finite($t) && abs($t) > 1e18) {
                return null; // dilin sayı sınırı dışında (formdan gelmez; yalnız doğrudan çağrıda): koddaki hesap
            }
            $liste[] = ['tutar' => is_finite($t) ? $t : -1.0, 'vade' => $s[1]->format('Y-m-d')];
        }
        $c = Arac::calistir('ortalamavade', ['baz' => $baz->format('Y-m-d'), 'senetler' => $liste]);
        if ($c === null) {
            return null;
        }
        $tarih = static fn (mixed $v): ?\DateTimeImmutable => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $v)
            ? \DateTimeImmutable::createFromFormat('!Y-m-d', $v, new \DateTimeZone('Europe/Istanbul')) ?: null : null;
        $ok = ($c['gunler'] ?? null) instanceof Plan && ($c['paylar'] ?? null) instanceof Plan && count($c['gunler']->satirlar) === count($satirlar)
            && count($c['paylar']->satirlar) === count($satirlar) && is_float($c['toplam'] ?? null) && is_float($c['ortGun'] ?? null) && is_float($c['gun'] ?? null);
        $t = $ok ? $tarih($c['tarih'] ?? null) : null;
        $ilk = $ok ? $tarih($c['ilk'] ?? null) : null;
        $son = $ok ? $tarih($c['son'] ?? null) : null;
        $rows = [];
        if ($t !== null && $ilk !== null && $son !== null) {
            foreach (array_values($satirlar) as $i => $s) {
                $g = $c['gunler']->satirlar[$i]['gun'] ?? null;
                $p = $c['paylar']->satirlar[$i]['pay'] ?? null;
                if (!is_float($g) || !is_float($p)) {
                    $rows = null;
                    break;
                }
                $rows[] = ['tutar' => $s[0], 'vade' => $s[1]->format('d.m.Y'), 'gun' => (int) $g, 'pay' => $p];
            }
        } else {
            $rows = null;
        }
        if ($rows === null) {
            Logger::error('Formül beklenen çıktıyı vermedi; koddaki hesap kullanılıyor.', ['arac' => 'ortalamavade']);
            return null;
        }
        return [
            'rows' => $rows, 'adet' => count($rows), 'toplam' => $c['toplam'], 'ortGun' => $c['ortGun'], 'gun' => (int) $c['gun'],
            'tarih' => $t->format('d.m.Y'), 'tarihIso' => $t->format('Y-m-d'), 'ilk' => $ilk->format('d.m.Y'), 'son' => $son->format('d.m.Y'),
        ];
    }

    /**
     * @param array<int, array{0: float, 1: \DateTimeImmutable}> $satirlar
     * @return array{rows: array<int, array{tutar: float, vade: string, gun: int, pay: float}>, adet: int, toplam: float,
     *               ortGun: float, gun: int, tarih: string, tarihIso: string, ilk: string, son: string}
     * @throws \InvalidArgumentException
     */
    public static function hesap(\DateTimeImmutable $baz, array $satirlar): array
    {
        $f = self::formul($baz, $satirlar);
        if ($f !== null) {
            return $f;
        }
        if ($satirlar === []) {
            throw new \InvalidArgumentException('En az bir satıra tutar ve vade tarihi girin.');
        }
        $toplam = 0.0;
        $agirlik = 0.0;
        $rows = [];
        $ilk = null;
        $son = null;
        foreach ($satirlar as $s) {
            [$tutar, $vade] = $s;
            if (!is_finite($tutar) || $tutar <= 0) {
                throw new \InvalidArgumentException('Tutarlar 0\'dan büyük olmalıdır.');
            }
            $gun = self::gunFarki($baz, $vade);
            $toplam += $tutar;
            $agirlik += $tutar * $gun;
            $rows[] = ['tutar' => $tutar, 'vade' => $vade->format('d.m.Y'), 'gun' => $gun, 'pay' => 0.0];
            $ilk = $ilk === null || $vade < $ilk ? $vade : $ilk;
            $son = $son === null || $vade > $son ? $vade : $son;
        }
        foreach ($rows as &$r) {
            $r['pay'] = $r['tutar'] / $toplam * 100;
        }
        unset($r);
        $ort = $agirlik / $toplam;
        $gun = self::yuvarla($ort);
        $tarih = $baz->modify(($gun >= 0 ? '+' : '') . $gun . ' days');
        return [
            'rows' => $rows,
            'adet' => count($rows),
            'toplam' => $toplam,
            'ortGun' => $ort,
            'gun' => $gun,
            'tarih' => $tarih->format('d.m.Y'),
            'tarihIso' => $tarih->format('Y-m-d'),
            'ilk' => $ilk->format('d.m.Y'),
            'son' => $son->format('d.m.Y'),
        ];
    }

    /** İki tarih arasındaki takvim günü (b − a), saat diliminden bağımsız. */
    public static function gunFarki(\DateTimeImmutable $a, \DateTimeImmutable $b): int
    {
        $utc = new \DateTimeZone('UTC');
        $ta = (new \DateTimeImmutable($a->format('Y-m-d'), $utc))->getTimestamp();
        $tb = (new \DateTimeImmutable($b->format('Y-m-d'), $utc))->getTimestamp();
        return intdiv($tb - $ta, 86400);
    }

    /** Yarım gün mutlak değerce yukarı yuvarlanır (JS'te aynı kural: sign × floor(|x| + 0,5)). */
    public static function yuvarla(float $x): int
    {
        return (int) (($x < 0 ? -1 : 1) * floor(abs($x) + 0.5));
    }
}
