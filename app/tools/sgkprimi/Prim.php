<?php
declare(strict_types=1);

namespace App\Tools\Sgkprimi;

use App\Core\Formul\Arac;
use App\Core\Num;
use App\Core\Tax;

/**
 * 4/a sigortalısı için aylık SGK primi (işçi ve işveren payları, sigorta kollarına göre döküm).
 *
 *   Taban (gün orantılı) = brüt asgari ücret / 30 × gün                 (5510 md. 82)
 *   Tavan (gün orantılı) = taban × tavan katsayısı (9)                  (7566 s.K. ile 2026'dan itibaren)
 *   PEK                  = brüt ücretin [taban, tavan] aralığına çekilmiş hâli (kuruş)
 *   Toplamlar            = PEK × sgk_isci_orani (%14) · PEK × sgk_isveren_orani (%21,75) · PEK × işsizlik (%1 / %2)   (kuruş)
 *   Döküm                = MYÖ işçi/işveren ve GSS işveren oranları bu aracın parametreleri; GSS işçi = toplam işçi − MYÖ işçi,
 *                          kısa vade işveren = toplam işveren − MYÖ − GSS (oran ve tutar kalandan bulunur, kuruş farkı oluşmaz)
 *   Hazine teşviki       = teşviksiz işveren SGK − round2(PEK × (işveren oranı − puan)) (5510 md. 81/1-ı; maaş aracıyla aynı)
 * Aynı adımlar views/index.php betiğinde birebir tekrarlanır.
 * Yayındaki formül (app/tools/sgkprimi/formul.json; Yönetim → Hesaplama formülleri) varsa doğrulama ve tüm tutarlar onunla
 * hesaplanır; yoksa / bozuksa aşağıdaki koddaki hesap (yedek) çalışır. Kalem adları ve dökümün yapısı koddan gelir.
 */
final class Prim
{
    public const ISYERI = ['imalat', 'diger', 'yok'];

    /** Formül çıktı adları (sayısal). */
    public const CIKTILAR = ['puan', 'taban', 'tavan', 'pek', 'gunluk', 'tabanAlti', 'tavanAsimi', 'sgkIsci', 'sgkIsveren', 'sgkIsverenNet',
        'issizlikIsci', 'issizlikIsveren', 'isci', 'isverenOnce', 'tesvik', 'isveren', 'toplam', 'myoIsci', 'myoIsveren', 'gssIsci',
        'gssIsveren', 'kvIsveren', 'gssIsciOrani', 'kvOrani'];

    /** Formül girdileri (parametreler girdi olarak; sonlu olmayan brüt −1 → koddakiyle aynı hata). */
    public static function formulGirdisi(float $brut, int $gun, string $isyeri, array $p): array
    {
        return [
            'brut' => is_finite($brut) ? $brut : -1.0, 'gun' => (float) $gun, 'isyeri' => $isyeri,
            'asgari' => (float) $p['asgari'], 'tavan_katsayisi' => (float) $p['katsayi'],
            'sgk_isci_orani' => (float) $p['sgkIsci'], 'issizlik_isci_orani' => (float) $p['issizlikIsci'],
            'sgk_isveren_orani' => (float) $p['sgkIsveren'], 'issizlik_isveren_orani' => (float) $p['issizlikIsveren'],
            'myo_isci_orani' => (float) $p['myoIsci'], 'myo_isveren_orani' => (float) $p['myoIsveren'], 'gss_isveren_orani' => (float) $p['gssIsveren'],
            'puan_imalat' => (float) $p['puanImalat'], 'puan_diger' => (float) $p['puanDiger'],
        ];
    }

    public static function params(): array
    {
        $f = static fn (string $k, string $d): float => (float) str_replace(',', '.', Tax::get($k, $d));
        return [
            'asgari' => Tax::float('asgari_ucret_brut'),
            'katsayi' => Tax::float('sgk_tavan_katsayi'),
            'sgkIsci' => Tax::float('sgk_isci_orani'),
            'issizlikIsci' => Tax::float('issizlik_isci_orani'),
            'sgkIsveren' => Tax::float('sgk_isveren_orani'),
            'issizlikIsveren' => Tax::float('issizlik_isveren_orani'),
            'myoIsci' => $f('sgkprimi_myo_isci', '9'),
            'myoIsveren' => $f('sgkprimi_myo_isveren', '12'),
            'gssIsveren' => $f('sgkprimi_gss_isveren', '7.5'),
            'puanImalat' => $f('sgk_tesvik_imalat', '5'),
            'puanDiger' => $f('sgk_tesvik_diger', '2'),
            'yil' => (string) \App\Core\BaslikYili::degerYili(['asgari-ucret']),
        ];
    }

    /**
     * @param array<string, mixed> $q brut, gun (1–30), isyeri (imalat|diger|yok)
     * @throws \InvalidArgumentException
     */
    public static function formdan(array $q, array $p): array
    {
        $s = static fn (string $k, string $d = ''): string => is_string($q[$k] ?? null) ? trim($q[$k]) : $d;
        $gun = $s('gun', '30');
        if (!preg_match('/^\d{1,2}$/', $gun)) {
            throw new \InvalidArgumentException('Prim gün sayısını 1 ile 30 arasında tam sayı olarak girin.');
        }
        $brut = Num::parse($s('brut'));
        if ($brut === null) {
            throw new \InvalidArgumentException('Aylık brüt ücreti girin (0\'dan büyük olmalı).');
        }
        if (is_nan($brut)) {
            throw new \InvalidArgumentException('Brüt ücreti yalnızca rakam ve ondalık için virgülle girin (ör. 50.000,00).');
        }
        return self::hesapla($brut, (int) $gun, $s('isyeri', 'diger'), $p);
    }

    /** @throws \InvalidArgumentException */
    public static function hesapla(float $brut, int $gun, string $isyeri, array $p): array
    {
        $f = Arac::sayilar('sgkprimi', self::formulGirdisi($brut, $gun, $isyeri, $p), self::CIKTILAR);
        if ($f !== null) {
            return self::formulSonucu($brut, $gun, $isyeri, $p, $f);
        }
        if (!is_finite($brut) || $brut <= 0) {
            throw new \InvalidArgumentException('Aylık brüt ücreti girin (0\'dan büyük olmalı).');
        }
        if ($brut > 1e9) {
            throw new \InvalidArgumentException('Brüt ücret en fazla 1.000.000.000 TL olabilir.');
        }
        if ($gun < 1 || $gun > 30) {
            throw new \InvalidArgumentException('Prim gün sayısını 1 ile 30 arasında tam sayı olarak girin.');
        }
        if (!in_array($isyeri, self::ISYERI, true)) {
            throw new \InvalidArgumentException('İşyeri türünü seçin (imalat, imalat dışı ya da teşviksiz).');
        }
        $puan = match ($isyeri) {
            'imalat' => $p['puanImalat'],
            'diger' => $p['puanDiger'],
            default => 0.0,
        };
        $gssIsciOran = $p['sgkIsci'] - $p['myoIsci'];
        $kvOran = $p['sgkIsveren'] - $p['myoIsveren'] - $p['gssIsveren'];
        if ($p['asgari'] <= 0 || $p['katsayi'] < 1 || $gssIsciOran < 0 || $kvOran < -1e-9 || $puan < 0 || $puan > $p['sgkIsveren']) {
            throw new \InvalidArgumentException('SGK prim oranları eksik ya da birbiriyle uyumsuz; prim hesaplanamadı. Sorunu Hata bildirin bağlantısından iletin.'); // oran ayarları tutarsız
        }
        $taban = $p['asgari'] / 30 * $gun;
        $tavan = $taban * $p['katsayi'];
        $pek = Num::round2(min(max($brut, $taban), $tavan));
        $r2 = static fn (float $oran): float => Num::round2($pek * $oran / 100);

        $sgkIsci = $r2($p['sgkIsci']);
        $sgkIsveren = $r2($p['sgkIsveren']);
        $myoIsci = $r2($p['myoIsci']);
        $myoIsveren = $r2($p['myoIsveren']);
        $gssIsveren = $r2($p['gssIsveren']);
        $issIsci = $r2($p['issizlikIsci']);
        $issIsveren = $r2($p['issizlikIsveren']);
        $sgkIsverenNet = $r2(max(0.0, $p['sgkIsveren'] - $puan));
        $tesvik = Num::round2($sgkIsveren - $sgkIsverenNet);
        $isci = Num::round2($sgkIsci + $issIsci);
        $isvOnce = Num::round2($sgkIsveren + $issIsveren);
        $isvSonra = Num::round2($sgkIsverenNet + $issIsveren);

        $kalemler = [
            ['kod' => 'myo', 'ad' => 'Malullük, yaşlılık ve ölüm sigortası', 'oranIsci' => $p['myoIsci'], 'oranIsveren' => $p['myoIsveren'], 'isci' => $myoIsci, 'isveren' => $myoIsveren],
            ['kod' => 'gss', 'ad' => 'Genel sağlık sigortası', 'oranIsci' => $gssIsciOran, 'oranIsveren' => $p['gssIsveren'], 'isci' => Num::round2($sgkIsci - $myoIsci), 'isveren' => $gssIsveren],
            ['kod' => 'kv', 'ad' => 'Kısa vadeli sigorta kolları', 'oranIsci' => 0.0, 'oranIsveren' => max(0.0, $kvOran), 'isci' => 0.0, 'isveren' => Num::round2($sgkIsveren - $myoIsveren - $gssIsveren)],
            ['kod' => 'issizlik', 'ad' => 'İşsizlik sigortası', 'oranIsci' => $p['issizlikIsci'], 'oranIsveren' => $p['issizlikIsveren'], 'isci' => $issIsci, 'isveren' => $issIsveren],
        ];
        return [
            'brut' => $brut,
            'gun' => $gun,
            'isyeri' => $isyeri,
            'puan' => $puan,
            'taban' => Num::round2($taban),
            'tavan' => Num::round2($tavan),
            'pek' => $pek,
            'gunluk' => Num::round2($pek / $gun),
            'tabanAlti' => $brut < Num::round2($taban),
            'tavanAsimi' => $brut > Num::round2($tavan) ? Num::round2($brut - $tavan) : 0.0,
            'kalemler' => $kalemler,
            'sgkIsci' => $sgkIsci,
            'sgkIsveren' => $sgkIsveren,
            'sgkIsverenNet' => $sgkIsverenNet,
            'issizlikIsci' => $issIsci,
            'issizlikIsveren' => $issIsveren,
            'isci' => $isci,
            'isverenOnce' => $isvOnce,
            'tesvik' => $tesvik,
            'isveren' => $isvSonra,
            'toplam' => Num::round2($isci + $isvSonra),
        ];
    }
    /** Formül çıktılarından koddaki hesapla() ile aynı yapıdaki sonuç (kalem adları ve oranlar koddan). */
    private static function formulSonucu(float $brut, int $gun, string $isyeri, array $p, array $f): array
    {
        return [
            'brut' => $brut,
            'gun' => $gun,
            'isyeri' => $isyeri,
            'puan' => $f['puan'],
            'taban' => $f['taban'],
            'tavan' => $f['tavan'],
            'pek' => $f['pek'],
            'gunluk' => $f['gunluk'],
            'tabanAlti' => $f['tabanAlti'] !== 0.0,
            'tavanAsimi' => $f['tavanAsimi'],
            'kalemler' => [
                ['kod' => 'myo', 'ad' => 'Malullük, yaşlılık ve ölüm sigortası', 'oranIsci' => $p['myoIsci'], 'oranIsveren' => $p['myoIsveren'], 'isci' => $f['myoIsci'], 'isveren' => $f['myoIsveren']],
                ['kod' => 'gss', 'ad' => 'Genel sağlık sigortası', 'oranIsci' => $f['gssIsciOrani'], 'oranIsveren' => $p['gssIsveren'], 'isci' => $f['gssIsci'], 'isveren' => $f['gssIsveren']],
                ['kod' => 'kv', 'ad' => 'Kısa vadeli sigorta kolları', 'oranIsci' => 0.0, 'oranIsveren' => $f['kvOrani'], 'isci' => 0.0, 'isveren' => $f['kvIsveren']],
                ['kod' => 'issizlik', 'ad' => 'İşsizlik sigortası', 'oranIsci' => $p['issizlikIsci'], 'oranIsveren' => $p['issizlikIsveren'], 'isci' => $f['issizlikIsci'], 'isveren' => $f['issizlikIsveren']],
            ],
            'sgkIsci' => $f['sgkIsci'],
            'sgkIsveren' => $f['sgkIsveren'],
            'sgkIsverenNet' => $f['sgkIsverenNet'],
            'issizlikIsci' => $f['issizlikIsci'],
            'issizlikIsveren' => $f['issizlikIsveren'],
            'isci' => $f['isci'],
            'isverenOnce' => $f['isverenOnce'],
            'tesvik' => $f['tesvik'],
            'isveren' => $f['isveren'],
            'toplam' => $f['toplam'],
        ];
    }
}
