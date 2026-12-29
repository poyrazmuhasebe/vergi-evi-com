<?php
declare(strict_types=1);

namespace App\Core;

/**
 * /oranlar gösterge paneli kart değeri (pages.card_value, migration 0071).
 *
 * Alan panelden düzenlenen kısa bir metindir; içinde RateWidgets metin yer tutucuları ({{kira:oran}} vb.) ve bu sınıfın
 * ek ad alanları kullanılabilir. Biçim (dikey çizgiyle en çok üç parça):
 *   "değer"                          → yalnız değer
 *   "değer | açıklama"               → değer + altında kısa açıklama
 *   "etiket | değer | açıklama"      → büyük (öne çıkan) kartta başlık yerine etiket; küçük kartta etiket kullanılmaz
 * Örnek: "Asgari ücret (brüt) | {{asgari:brut}} TL | net {{asgari:net}} TL".
 * Yer tutuculardan biri çözülemezse, tablo yer tutucusu ({{tablo:…}}) yazılmışsa ya da değer boş kalırsa null döner:
 * kart sayfanın özetine düşer (sayfada çiğ ya da eksik sayı görünmez). Çıktı düz metindir; görünümde e() ile basılır.
 *
 * Ek metin ad alanları (RateWidgets::metin bilinmeyen ad alanında buraya düşer; içerikte de kullanılabilir):
 *  - asgari:brut|net|maliyet          aylık asgari ücret (bekâr, teşviksiz; Bordro) — "33.030,00"
 *  - asgari:not, sgk:not              kart açıklaması: "net 28.075,50 TL"; yeni yılın tutarı açıklanmış ama yayımlanmamışsa yanına eklenir
 *  - sgk:taban|tavan                  SGK prime esas kazanç alt/üst sınırı (aylık)
 *  - kidem:tavan|baslangic            bugün yürürlükteki kıdem tazminatı tavanı ve o tavanın başladığı gün ("1 Temmuz 2026")
 *  - ydo:oran|yil                     ilan edilmiş son yeniden değerleme oranı ve yılı (yeniden_degerleme_oranlari)
 *  - gv:en-dusuk|en-yuksek            ücret gelirleri tarifesinin en düşük / en yüksek dilim oranı
 *  - memur:aylik|taban|yan-odeme|baslangic   bugün yürürlükteki memur maaş katsayıları (memur_katsayi_tarihcesi)
 *  - defter:alis|satis|hasilat|yil    içinde bulunulan yılın (yoksa son bilinen yılın) bilanço esası hadleri
 */
final class CardValue
{
    public const METIN = ['asgari', 'sgk', 'kidem', 'ydo', 'gv', 'memur', 'defter'];

    /** Kart metninin en çok uzunluğu (sütun VARCHAR(255)). */
    public const MAX = 255;

    /**
     * @return array{label: string, value: string, note: string, numeric: bool}|null
     */
    public static function resolve(?string $tpl): ?array
    {
        $tpl = trim((string) $tpl);
        $text = $tpl === '' ? null : self::fill($tpl);
        if ($text === null) {
            return null;
        }
        $parts = array_map('trim', explode('|', $text));
        $parts = array_slice($parts, 0, 3);
        [$label, $value, $note] = match (count($parts)) {
            1 => ['', $parts[0], ''],
            2 => ['', $parts[0], $parts[1]],
            default => [$parts[0], $parts[1], $parts[2]],
        };
        // numeric: değer rakam içeriyor mu (sayısız metin, ör. "Faydalı ömür listesi", kartta büyük rakam gibi vurgulanmaz)
        return $value === '' ? null : ['label' => $label, 'value' => $value, 'note' => $note, 'numeric' => (bool) preg_match('/\d/', $value)];
    }

    /**
     * Kart başlığında baştaki yıl ("2027 Asgari Ücret: …") kart değerinin dönemine (bugün yürürlükteki değer → içinde bulunulan
     * yıl) çekilir; yalnız başlık bir SONRAKİ yılı gösteriyorsa (sayfa yeni yılı önden karşılıyor). Başka yıllara dokunulmaz.
     * $degerYili verilirse (BaslikYili: yeni yılın değeri henüz yayında değilse önceki yıl) takvim yılı yerine o kullanılır; yoksa
     * 1 Ocak'ta değer girilmeden kart "2027" başlığıyla 2026 tutarını gösterirdi.
     */
    public static function donemBasligi(string $title, ?\DateTimeInterface $bugun = null, ?int $degerYili = null): string
    {
        $yil = $degerYili ?? (int) ($bugun ?? Saat::bugun())->format('Y');
        return (string) preg_replace_callback('/^((?:19|20)\d{2})(?=\s)/u', static fn ($m): string => (int) $m[1] > $yil ? (string) $yil : $m[1], $title);
    }

    /**
     * Metindeki {{ad:anahtar}} yer tutucularını çözer (başlık ve açıklama gibi düz metinler için; kaçış yapılmaz).
     * Biri bile çözülemezse ya da tablo yer tutucusu varsa null: çağıran varsayılan metne düşer, yarım ya da çiğ metin görünmez.
     */
    public static function fill(string $tpl): ?string
    {
        if (!str_contains($tpl, '{{')) {
            return $tpl;
        }
        if (preg_match('/\{\{\s*tablo:/', $tpl)) {
            return null;
        }
        $ok = true;
        $text = (string) preg_replace_callback('/\{\{\s*([a-z_]+):([a-z0-9_-]+)\s*\}\}/', static function ($m) use (&$ok): string {
            try {
                $v = RateWidgets::metin($m[1], $m[2]);
            } catch (\Throwable) {
                $v = null;
            }
            if ($v === null || $v === '') {
                $ok = false;
                return '';
            }
            return $v;
        }, $tpl);
        return $ok && !str_contains($text, '{{') ? $text : null;
    }

    /** Bugün yürürlükteki kıdem tavanının başlangıç günü ("1 Temmuz 2026"); kayıtlı dönem yoksa (yalnız temel yıl değeri) null. */
    private static function kidemBaslangic(\DateTimeImmutable $today): ?string
    {
        $bas = null;
        foreach (Tax::severanceTable() as [$from]) {
            if ($from !== '1900-01-01' && $from <= $today->format('Y-m-d')) {
                $bas = $from;
            }
        }
        if ($bas === null) {
            return null;
        }
        $d = new \DateTimeImmutable($bas);
        return $d->format('j') . ' ' . Takvim::AYLAR[(int) $d->format('n')] . ' ' . $d->format('Y');
    }

    /** Açıklanmış ama dönemi yayına alınmamış yeni yıl tutarı: "; 2027 (açıklandı): brüt 42.966,00 TL"; bekleyen yoksa boş. */
    private static function yeniYil(string $ad, callable $tutar): string
    {
        $yil = YeniYil::bekleyenYil('asgari_ucret_brut');
        return $yil === null ? '' : '; ' . $yil . ' (açıklandı): ' . $ad . ' ' . Num::tl((float) YeniYil::bekleyenle($yil, $tutar)) . ' TL';
    }

    /** Tek bir ek ad alanı değeri; bilinmiyorsa null (RateWidgets::metin'in yedeği). */
    public static function metin(string $ns, string $key): ?string
    {
        $today = Saat::bugun();
        switch ($ns) {
            case 'asgari':
                $p = \App\Tools\Maas\Bordro::params();
                $r = \App\Tools\Maas\Bordro::ay($p['asgari'], 1, 0.0, $p, 0.0);
                return match ($key) {
                    'brut' => Num::tl((float) $p['asgari']),
                    'net' => Num::tl((float) $r['net']),
                    'maliyet' => Num::tl((float) $r['maliyet']),
                    'not' => 'net ' . Num::tl((float) $r['net']) . ' TL' . self::yeniYil('brüt', static fn (): float => Tax::float('asgari_ucret_brut')),
                    default => null,
                };
            case 'sgk':
                return match ($key) {
                    'taban' => Num::tl(Tax::float('asgari_ucret_brut')),
                    'tavan' => Num::tl(Tax::sgkCeiling()),
                    'not' => 'aylık; taban ' . Num::tl(Tax::float('asgari_ucret_brut')) . ' TL' . self::yeniYil('tavan', static fn (): float => Tax::sgkCeiling()),
                    default => null,
                };
            case 'kidem':
                return match ($key) {
                    'tavan' => Num::tl(Tax::severanceCeiling($today)),
                    'baslangic' => self::kidemBaslangic($today),
                    default => null,
                };
            case 'ydo':
                $o = array_filter(\App\Tools\Yenidendegerleme\Calculator::oranlar(Tax::get(\App\Tools\Yenidendegerleme\Calculator::KEY, '') ?: null),
                    static fn (array $r): bool => $r['yil'] !== null);
                if (!$o) {
                    return null;
                }
                $y = (int) array_key_last($o);
                return match ($key) {
                    'oran' => Num::tl((float) $o[$y]['yil']),
                    'yil' => (string) $y,
                    default => null,
                };
            case 'gv':
                $rates = array_map(static fn (array $d): float => (float) $d[1], Tax::tariff('ucret'));
                if (!$rates) {
                    return null;
                }
                return match ($key) {
                    'en-dusuk' => Num::format(min($rates)),
                    'en-yuksek' => Num::format(max($rates)),
                    default => null,
                };
            case 'memur':
                $iso = $today->format('Y-m-d');
                $rows = array_values(array_filter(OranTablolari::memurKatsayilari(), static fn (array $r): bool => $r[0] <= $iso));
                $r = $rows[count($rows) - 1] ?? null;
                if ($r === null) {
                    return null;
                }
                return match ($key) {
                    'aylik' => Num::format($r[1], 6),
                    'taban' => Num::format($r[2], 6),
                    'yan-odeme' => Num::format($r[3], 6),
                    'baslangic' => (new \DateTimeImmutable($r[0]))->format('d.m.Y'),
                    default => null,
                };
            case 'defter':
                $h = \App\Tools\Defterusulu\Calculator::hadler();
                $years = array_filter(array_keys($h), static fn (int $y): bool => $y <= (int) $today->format('Y'));
                if (!$years) {
                    return null;
                }
                $y = max($years);
                return match ($key) {
                    'alis' => Num::tl((float) $h[$y]['alis'], 0),
                    'satis' => Num::tl((float) $h[$y]['satis'], 0),
                    'hasilat' => Num::tl((float) $h[$y]['hasilat'], 0),
                    'yil' => (string) $y,
                    default => null,
                };
        }
        return null;
    }
}
