<?php
declare(strict_types=1);

namespace App\Core;

use App\Tools\Maas\Bordro;

/**
 * Araç sayfasında formun üstündeki tek satırlık "güncel değer" şeridi: aracın sonucunu en çok belirleyen tutar ya da oran
 * (kıdem tavanı, asgari ücret, kira artış sınırı, gecikme zammı) ve geçerli olduğu dönem. Başlıkta yalnız aracın adı varken,
 * değeri arayan okur formu doldurmadan cevabı görür.
 * Değerler parametrelerden okunur (seçili hesap yılı dahil); elle yazılmış tutar yoktur. Düz metin döner; görünüm e() ile basar.
 * Desteklenmeyen modülde ya da değer çözülemezse null (şerit hiç basılmaz).
 */
final class DegerSeridi
{
    /** Şerit gösterilen modüller => değer türü. */
    public const MODUL = [
        'kidem' => 'kidem', 'istencikis' => 'kidem',
        'ihbar' => 'ihbar',
        'maas' => 'asgari', 'nettenbrute' => 'asgari', 'asgariucret' => 'asgari', 'isverenmaliyeti' => 'asgari',
        'sgkprimi' => 'sgk',
        'gelirvergisi' => 'gv', 'gvdilimleri' => 'gv',
        'kiraartis' => 'kira',
        'gecikmezammi' => 'gecikme',
    ];

    public static function metin(string $module): ?string
    {
        $tur = self::MODUL[$module] ?? null;
        if ($tur === null) {
            return null;
        }
        try {
            return self::uret($tur);
        } catch (\Throwable $e) {
            Logger::error('Değer şeridi üretilemedi', ['modul' => $module, 'hata' => $e->getMessage()]);
            return null;
        }
    }

    private static function uret(string $tur): ?string
    {
        $tutar = static fn (float $v): string => tl($v) . "\u{00a0}TL";
        $yil = (string) Tax::period();
        switch ($tur) {
            case 'kidem':
                $gun = TutarTablolari::referansGunu();
                [$bas, $bit] = TutarTablolari::tavanDonemi($gun);
                $s = 'Kıdem tazminatı tavanı ' . TutarTablolari::donemEtiketi($bas, $bit) . ' arası çıkışlarda ' . $tutar(Tax::severanceCeiling($gun));
                if ($bit === null) {
                    $s = 'Kıdem tazminatı tavanı ' . TutarTablolari::donemEtiketi($bas, null) . ' ' . $tutar(Tax::severanceCeiling($gun));
                }
                $onceki = (new \DateTimeImmutable($bas))->modify('-1 day');
                $rows = TutarTablolari::tavanSatirlari();
                if ($rows && $rows[0][0] <= $onceki->format('Y-m-d')) {
                    [$ob, $obit] = TutarTablolari::tavanDonemi($onceki);
                    $s .= ' (' . TutarTablolari::donemEtiketi($ob, $obit) . ': ' . $tutar(Tax::severanceCeiling($onceki)) . ')';
                }
                return $s . '. Tavan, işten çıkış tarihine göre seçilir.';
            case 'ihbar':
                $a = Tax::float('asgari_ucret_brut');
                return 'Bildirim süresi hizmet süresine göre 2, 4, 6 ya da 8 hafta. ' . $yil . ' brüt asgari ücret ' . $tutar($a)
                    . ' (günlük ' . $tutar(Num::round2($a / 30)) . '); ihbar tazminatında tavan yoktur.';
            case 'asgari':
                $p = Bordro::params();
                $net = Bordro::ay($p['asgari'], 1, 0.0, $p)['net'];
                return $yil . ' asgari ücreti brüt ' . $tutar($p['asgari']) . ', net ' . $tutar($net) . '; SGK prime esas kazanç tavanı ' . $tutar($p['tavan']) . '.';
            case 'sgk':
                return $yil . ' prime esas kazanç tabanı ' . $tutar(Tax::float('asgari_ucret_brut')) . ', tavanı ' . $tutar(Tax::sgkCeiling())
                    . '; işçi payı %' . Num::format(Tax::float('sgk_isci_orani')) . ', işsizlik işçi payı %' . Num::format(Tax::float('issizlik_isci_orani')) . '.';
            case 'gv':
                $t = Tax::tariff('ucret');
                if (count($t) < 2) {
                    return null;
                }
                $oranlar = array_map(static fn (array $d): string => '%' . Num::format((float) $d[1]), $t);
                return $yil . ' ücret gelirlerinde vergi dilimleri ' . implode(', ', $oranlar) . '; ilk dilim sınırı ' . tl((float) $t[0][0], 0) . "\u{00a0}TL.";
            case 'kira':
                $oran = RateWidgets::metin('kira', 'oran');
                $ay = RateWidgets::metin('kira', 'uygulama-ay');
                $veri = RateWidgets::metin('kira', 'veri-ay');
                if (!$oran || !$ay || !$veri) {
                    return null;
                }
                return $ay . ' yenilemelerinde kira artış sınırı %' . $oran . ' (' . $veri . ' itibarıyla TÜFE 12 aylık ortalaması).';
            case 'gecikme':
                $oran = RateWidgets::metin('gecikme', 'oran');
                $bas = RateWidgets::metin('gecikme', 'baslangic');
                if (!$oran || !$bas) {
                    return null;
                }
                return 'Gecikme zammı ' . $bas . ' itibarıyla aylık %' . $oran . '; ay kesirlerinde günlük hesaplanır.';
        }
        return null;
    }
}
