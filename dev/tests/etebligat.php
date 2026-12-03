<?php
declare(strict_types=1);

/**
 * e-Tebligat süre hesabı (app/tools/etebligat): mevzuat dosyasındaki çözülmüş örnekler (docs/arastirma/yeni-araclar/e-tebligat-sure-hesaplama.md §4),
 * kenar durumlar ve hatalar. dev/test-araclar.php yükler.
 */

use App\Tools\Etebligat\Calculator as Et;

$etP = Et::params();
$eq('etebligat parametreleri', [$etP['gun'], $etP['sureler'], $etP['ara'], $etP['mali']], [5.0, Et::VARSAYILAN_SURELER, Et::VARSAYILAN_ARA, Et::VARSAYILAN_MALI]);
$etS = static fn (array $q): array => Et::sorgu($q + ['belge' => 'ihbarname', 'cumartesi' => '1'], '2026-12-02');
$etSon = static function (array $s): array {
    $o = [];
    foreach ($s['sonuc']['sureler'] ?? [] as $r) {
        if ($r['ilgili']) {
            $o[$r['kod']] = $r['son_gun'];
        }
    }
    return $o;
};

$s = $etS(['iletim' => '2026-12-03']);
$eq('et örnek 1 ihbarname', [$s['sonuc']['teblig_tarihi'], $s['sonuc']['ilk_son_gun'], $etSon($s)], ['2026-12-08', '2027-01-07',
    ['vergi_dava' => '2027-01-07', 'ceza_indirim' => '2027-01-07', 'uzlasma' => '2027-01-07']]);
$eq('et örnek 1 tabloda 3 satır, gün adıyla', [count($s['satirlar']), $s['satirlar'][0]['son'], Et::tarihMetni('2026-12-08')], [3, '07.01.2027 Perşembe', '08.12.2026 Salı']);
$s = $etS(['iletim' => '2026-12-25', 'belge' => 'odeme_emri']);
$eq('et örnek 2 ödeme emri', [$s['sonuc']['teblig_tarihi'], $etSon($s)], ['2026-12-30', ['odeme_emri_itiraz' => '2027-01-14', 'odeme_emri_odeme' => '2027-01-14']]);
$s = $etS(['iletim' => '2027-04-11']);
$eq('et örnek 3 Kurban + 19 Mayıs', [$s['sonuc']['teblig_tarihi'], $etSon($s)['vergi_dava'], $s['satirlar'][0]['aciklama']], ['2027-04-16', '2027-05-20', '16.05.2027 Pazar tatil olduğundan izleyen iş günü']);
$s = $etS(['iletim' => '2027-07-02']);
$eq('et örnek 4 (denetim E4): tebliğ mali tatilde', [$s['sonuc']['teblig_tarihi'], $etSon($s)], ['2027-07-07', ['vergi_dava' => '2027-09-07', 'ceza_indirim' => '2027-08-19', 'uzlasma' => '2027-08-19']]);
$eq('et örnek 4 açıklama', $s['satirlar'][1]['aciklama'], 'mali tatil nedeniyle 06.08.2027 Cuma yerine (5604 s. K. md. 1)');
// Denetim M1–M3, E7, E8 (5604 md. 1/2-c, 1/3, 1/5, 1/6; İYUK 8/3)
$eq('et denetim M2 (tebliğ 13.06.2026)', $etSon($etS(['iletim' => '2026-06-08'])), ['vergi_dava' => '2026-09-07', 'ceza_indirim' => '2026-07-27', 'uzlasma' => '2026-07-27']);
$eq('et denetim M1 (tebliğ 15.06.2027)', $etSon($etS(['iletim' => '2027-06-10'])), ['vergi_dava' => '2027-09-07', 'ceza_indirim' => '2027-07-27', 'uzlasma' => '2027-07-27']);
$eq('et denetim M3 (tebliğ 22.06.2027, md. 1/6)', $etSon($etS(['iletim' => '2027-06-17'])), ['vergi_dava' => '2027-09-07', 'ceza_indirim' => '2027-07-26', 'uzlasma' => '2027-07-26']);
$eq('et denetim E7 (tebliğ 26.07.2026)', $etSon($etS(['iletim' => '2026-07-21'])), ['vergi_dava' => '2026-09-07', 'ceza_indirim' => '2026-08-25', 'uzlasma' => '2026-08-25']);
$eq('et denetim E8 (tebliğ 02.08.2026)', $etSon($etS(['iletim' => '2026-07-28'])), ['vergi_dava' => '2026-09-01', 'ceza_indirim' => '2026-09-01', 'uzlasma' => '2026-09-01']);
$eq('et denetim E6 idari (mali tatil yok)', $etSon($etS(['iletim' => '2026-06-20', 'belge' => 'idari'])), ['idari_dava' => '2026-09-07']);
$s = $etS(['iletim' => '2026-06-08', 'mali_yok' => '1']);
$eq('et ÖTV/BSMV: mali tatil uygulanmaz (md. 1/7)', [$etSon($s), in_array('ÖTV, BSMV, ÖİV, şans oyunları vergisi ile gümrük, il özel idaresi ve belediyelerin vergi, resim ve harçlarında mali tatil uygulanmaz (5604 s. K. md. 1/7).', $s['notlar'], true)],
    [['vergi_dava' => '2026-07-13', 'ceza_indirim' => '2026-07-13', 'uzlasma' => '2026-07-13'], true]);
$eq('et ödeme emri mali tatilde uzamaz', $etSon($etS(['iletim' => '2026-06-25', 'belge' => 'odeme_emri'])), ['odeme_emri_itiraz' => '2026-07-16', 'odeme_emri_odeme' => '2026-07-16']);
// md. 1/1: Haziranın son günü tatilse (30.06.2029 Cumartesi) mali tatil 03.07.2029'da başlar; 02.07.2029 tebliği tatil dışı
$eq('et 30 Haziran tatil kuralı', $etSon($etS(['iletim' => '2029-05-28']))['ceza_indirim'], '2029-07-02');
$s = $etS(['iletim' => '2027-01-28', 'belge' => 'odeme_emri']);
$eq('et örnek 5', [$s['sonuc']['teblig_tarihi'], $s['sonuc']['ilk_son_gun']], ['2027-02-02', '2027-02-17']);
$s = $etS(['iletim' => '2026-12-27']);
$eq('et örnek 6 tebliğ 01.01.2027 uzatılmaz', [$s['sonuc']['teblig_tarihi'], $s['sonuc']['teblig_tatil'], $s['sonuc']['ilk_son_gun'], count($s['notlar'])], ['2027-01-01', 1.0, '2027-02-01', 1]);
// Kenarlar
$s = $etS(['iletim' => '2026-12-03', 'belge' => 'idari']);
$eq('et idari 60 gün (Cumartesi → Pazartesi)', $etSon($s), ['idari_dava' => '2027-02-08']);
$s = $etS(['iletim' => '2026-12-03', 'belge' => 'idari', 'cumartesi' => '']);
$eq('et Cumartesi iş günü sayılırsa', $etSon($s), ['idari_dava' => '2027-02-06']);
// Ara verme sınırı: ham son 19.07 (uzamaz), 20.07 ve 31.08 (uzar → 07.09), 01.09 (uzamaz)
foreach (['2027-06-14' => '2027-07-19', '2027-06-15' => '2027-09-07', '2027-07-27' => '2027-09-07', '2027-07-28' => '2027-09-01'] as $il => $son) {
    $eq("et ara verme sınırı {$il} (mali tatil hariç)", $etSon($etS(['iletim' => $il, 'mali_yok' => '1']))['vergi_dava'], $son);
}
// 7 Eylül hafta sonu: 2030-09-07 Cumartesi → 09.09.2030
$eq('et 7 Eylül Cumartesi', $etSon($etS(['iletim' => '2030-07-10']))['vergi_dava'], '2030-09-09');
// Arife notu: 2027-03-08 Ramazan arifesi (yarım gün)
$eq('et arife notu', in_array('Son günlerden biri arife ya da 28 Ekim (yarım gün). Araç bu günü iş günü saydı; süre o gün mesai bitiminde sona erebilir.',
    $etS(['iletim' => '2027-02-01'])['notlar'], true), true);
// Bayramı tanımlı olmayan yıl notu
$eq('et eksik bayram yılı', str_contains(implode(' ', $etS(['iletim' => '2031-03-01'])['notlar']), '2031, 2032 yılı için dinî bayram'), true);
// Hatalar
$eq('et hata: 2009', $etS(['iletim' => '2009-06-01'])['hata'], 'İletim tarihi 2010 ile 2098 arasında olmalı.');
$eq('et hata: geçersiz tarih', $etS(['iletim' => '2026-02-30'])['hata'], Et::HATA_TARIH);
$eq('et hata: gönderilmiş boş iletim', $etS(['iletim' => ''])['hata'], Et::HATA_TARIH);
$eq('et girdisiz açılış', [$etS([])['sonuc'], $etS([])['hata'], $etS([])['in']['iletim'], Et::sorgu([], '2026-12-02')['in']['cumartesi']], [null, null, '2026-12-02', '1']);
// Koddaki hesap doğrudan, farklı parametrelerle (tebliğ 7. gün, 10 günlük süre)
$r = Et::kod(['iletim' => '2026-12-03', 'belge' => 'ihbarname', 'cumartesi_tatil' => 'evet', 'mali_tatil' => 'evet', 'tatiller' => Et::tatilListesi(2026, Et::bayramlar())],
    ['gun' => 7.0, 'sureler' => [['x', 10.0, 0.0, 'ihbarname', 'basvuru']], 'ara' => Et::VARSAYILAN_ARA, 'mali' => Et::VARSAYILAN_MALI]);
$eq('et kod() parametreyle', [$r['teblig_tarihi'], $r['ilk_son_gun']], ['2026-12-10', '2026-12-21']);
