<?php
declare(strict_types=1);

namespace App\Core\Rapor;

use App\Core\Arama\Gunluk;
use App\Core\Database;

/**
 * Anonim site araması raporu verisi (tablo arama_kayitlari; şema docs/planlar/pdf-rapor/D2.md). Salt okuma.
 * Kayıt modeli (App\Core\Arama\Gunluk): satır = gün × yüzey × normalleştirilmiş sorgu; sayac = o gün o sorguyu arayan istemci sayısı
 * (aynı istemci günde bir kez sayılır); yüzey 'sayfa' (/arama) her sorguyu, 'oneri' (yazarken öneri kutusu) yalnız sonuçsuz sorguları yazar;
 * kayıtlar Gunluk::SAKLAMA_GUN (90) gün tutulur.
 * Sorgu metni yalnız Gizlilik eşiklerini (dönemde ≥ ARAMA_ESIK arama ve bir günde ≥ ARAMA_EN_AZ_ISTEMCI istemci) ve içerik süzgecini
 * (Gizlilik::sorguNedeni) geçerse diziye girer; geri kalanlar yalnız sayı olarak ("gösterilmeyen farklı sorgu") yer alır.
 * Tüm sayımlar Gizlilik::yuvarla ile 5'in katına yuvarlanır (eşikler ham sayıyla); sorgu metni Gizlilik::sorguMetni biçimindedir (NFKC).
 */
final class AramaRaporu
{
    public const LISTE_LIMIT = 20;
    public const YUZEYLER = ['sayfa' => 'Arama sayfası', 'oneri' => 'Öneri kutusu (yalnız sonuçsuz sorgular)'];

    /** @return array<string, mixed> */
    public static function veri(Donem $d, ?Database $db = null): array
    {
        $db ??= Database::instance();
        $t = Gunluk::TABLO;
        $w = 'gun >= ? AND gun <= ?';
        $p = [$d->bas, $d->bit];

        $yuzey = ['sayfa' => [0, 0], 'oneri' => [0, 0]]; // [arama, sonuçsuz arama]
        foreach ($db->fetchAll("SELECT yuzey, COALESCE(SUM(sayac), 0) n, COALESCE(SUM(CASE WHEN sonuc = 0 THEN sayac ELSE 0 END), 0) s FROM {$t} WHERE {$w} GROUP BY yuzey", $p) as $r) {
            $y = (string) $r['yuzey'] === 'sayfa' ? 'sayfa' : 'oneri';
            $yuzey[$y][0] += (int) $r['n'];
            $yuzey[$y][1] += (int) $r['s'];
        }
        $toplam = $yuzey['sayfa'][0] + $yuzey['oneri'][0];
        $sonucsuzToplam = $yuzey['sayfa'][1] + $yuzey['oneri'][1];
        $farkli = (int) $db->value("SELECT COUNT(DISTINCT sorgu) FROM {$t} WHERE {$w}", $p);

        // En çok aranan: eşik SQL'de (HAVING), içerik süzgeci PHP'de
        $esik = [Gizlilik::ARAMA_ESIK, Gizlilik::ARAMA_EN_AZ_ISTEMCI];
        $uygun = [];
        $dusen = 0;
        foreach ($db->fetchAll("SELECT sorgu, SUM(sayac) adet, MAX(sonuc) en_cok FROM {$t} WHERE {$w} GROUP BY sorgu HAVING SUM(sayac) >= ? AND MAX(sayac) >= ?"
            . ' ORDER BY adet DESC, sorgu', array_merge($p, $esik)) as $r) {
            if (Gizlilik::sorguGosterilebilir((string) $r['sorgu'], (int) $r['en_cok'] > 0)) {
                $uygun[] = $r;
            } else {
                $dusen++;
            }
        }
        $sirala = static function (array &$satirlar): void { // yuvarlanmış sayıya göre, eşitlikte sorgu (QA n6: ham sıra sızdırmasın)
            usort($satirlar, static fn (array $a, array $b): int => [Gizlilik::siraAnahtari((int) $b['adet']), (string) $a['sorgu']]
                <=> [Gizlilik::siraAnahtari((int) $a['adet']), (string) $b['sorgu']]);
        };
        $sirala($uygun);
        $populer = [];
        foreach (array_slice($uygun, 0, self::LISTE_LIMIT) as $r) {
            $populer[] = [Gizlilik::sorguMetni((string) $r['sorgu']), Gizlilik::yuvarla((int) $r['adet']), Gizlilik::oran((int) $r['adet'], $toplam),
                (int) $r['en_cok'] > 0 ? 'Var' : 'Yok'];
        }

        // Sonuçsuz aramalar (ürün fırsatı): yalnız sonuç bulamayan satırlar; aynı süzgeç
        $sonucsuz = [];
        $sonucsuzHam = [];
        foreach ($db->fetchAll("SELECT sorgu, SUM(sayac) adet FROM {$t} WHERE {$w} AND sonuc = 0 GROUP BY sorgu HAVING SUM(sayac) >= ? AND MAX(sayac) >= ?"
            . ' ORDER BY adet DESC, sorgu', array_merge($p, $esik)) as $r) {
            if (Gizlilik::sorguGosterilebilir((string) $r['sorgu'], false)) {
                $sonucsuzHam[] = $r;
            }
        }
        $sirala($sonucsuzHam);
        foreach (array_slice($sonucsuzHam, 0, self::LISTE_LIMIT) as $r) {
            $sonucsuz[] = [Gizlilik::sorguMetni((string) $r['sorgu']), Gizlilik::yuvarla((int) $r['adet']), Gizlilik::oran((int) $r['adet'], $sonucsuzToplam)];
        }

        $gunluk = [];
        $gunVeri = [];
        foreach ($db->fetchAll("SELECT gun, SUM(sayac) n, SUM(CASE WHEN sonuc = 0 THEN sayac ELSE 0 END) s FROM {$t} WHERE {$w} GROUP BY gun", $p) as $r) {
            $gunVeri[substr((string) $r['gun'], 0, 10)] = [(int) $r['n'], (int) $r['s']];
        }
        foreach ($d->gunler() as $g) {
            $gunluk[] = [$g, Donem::kisaTarih($g), Gizlilik::yuvarla($gunVeri[$g][0] ?? 0), Gizlilik::yuvarla($gunVeri[$g][1] ?? 0)];
        }

        $kapsam = self::kapsamNotu($d);
        $ozet = [
            'toplamArama' => Gizlilik::yuvarla($toplam),
            'sayfaArama' => Gizlilik::yuvarla($yuzey['sayfa'][0]),
            'oneriSonucsuz' => Gizlilik::yuvarla($yuzey['oneri'][0]),
            'sonucsuzOrani' => Gizlilik::oran($yuzey['sayfa'][1], $yuzey['sayfa'][0]),
            'farkliSorgu' => Gizlilik::yuvarla($farkli),
            'esikUstuFarkliSorgu' => Gizlilik::yuvarla(count($uygun)),
            'gosterilmeyenFarkliSorgu' => Gizlilik::yuvarla($farkli - count($uygun)),
            'suzgectenDusen' => Gizlilik::yuvarla($dusen),
        ];
        $m = [ZiyaretciRaporu::class, 'metin'];
        $kutular = [
            ['etiket' => 'Toplam arama', 'deger' => $m($ozet['toplamArama']), 'alt' => 'arama sayfası + öneri kutusu'],
            ['etiket' => 'Sonuçsuz arama oranı', 'deger' => ZiyaretciRaporu::yuzde($ozet['sonucsuzOrani']), 'alt' => 'arama sayfasında'],
            ['etiket' => 'Gösterilebilir farklı sorgu', 'deger' => $m($ozet['esikUstuFarkliSorgu']), 'alt' => 'eşik üstü, kişisel veri süzgecinden geçen'],
            ['etiket' => 'Gösterilmeyen farklı sorgu', 'deger' => $m($ozet['gosterilmeyenFarkliSorgu']), 'alt' => 'eşik altı ya da süzgeçten düşen'],
        ];
        $veriVar = $toplam > 0;
        $bos = $veriVar ? null : 'Bu dönemde kayıt yok.';
        $notEk = $kapsam !== null ? ' ' . $kapsam : '';
        $sut = static fn (array $b): array => array_map(static fn (int $i, string $s): array => ['baslik' => $s, 'hiza' => $i === 0 || ($i === 1 && $b[0] === 'Gün') ? 'sol' : 'sag'],
            array_keys($b), $b);
        return [
            'tur' => 'arama',
            'baslik' => 'Site araması raporu',
            'donem' => $d->dizi(),
            'olusturma' => ZiyaretciRaporu::olusturma($d),
            'kaynak' => 'ozet',
            'veriVar' => $veriVar,
            'ozet' => $ozet,
            'kutular' => $kutular,
            'gunluk' => ['baslik' => 'Günlük arama sayısı', 'sutunlar' => $sut(['Gün', 'Etiket', 'Arama', 'Sonuçsuz']), 'satirlar' => $gunluk, 'not' => $kapsam],
            'bolumler' => [
                'populer' => ['baslik' => 'En çok aranan sorgular', 'sutunlar' => $sut(['Sorgu', 'Arama', 'Yüzde', 'Sonuç']), 'satirlar' => $populer,
                    'not' => $bos ?? ('Yalnız dönemde en az ' . Gizlilik::ARAMA_ESIK . ' kez ve bir günde en az ' . Gizlilik::ARAMA_EN_AZ_ISTEMCI
                        . ' farklı cihaz/bağlantıdan aranmış, kişisel veri biçimi taşımayan sorgular. Yüzde: toplam aramaya göre.' . $notEk)],
                'sonucsuz' => ['baslik' => 'Sonuç bulunamayan aramalar', 'sutunlar' => $sut(['Sorgu', 'Arama', 'Yüzde']), 'satirlar' => $sonucsuz,
                    'not' => $bos ?? ('Sitede karşılığı olmayan, aynı eşiklerden geçen sorgular (içerik/araç fırsatı). Yüzde: sonuçsuz aramalara göre.' . $notEk)],
                'yuzey' => ['baslik' => 'Aramanın yapıldığı yer', 'sutunlar' => $sut(['Yer', 'Arama', 'Yüzde']),
                    'satirlar' => $veriVar ? [[self::YUZEYLER['sayfa'], Gizlilik::yuvarla($yuzey['sayfa'][0]), Gizlilik::oran($yuzey['sayfa'][0], $toplam)],
                        [self::YUZEYLER['oneri'], Gizlilik::yuvarla($yuzey['oneri'][0]), Gizlilik::oran($yuzey['oneri'][0], $toplam)]] : [],
                    'not' => $bos ?? 'Arama sayfası her sorguyu kaydeder; yazarken açılan öneri kutusu yalnız sonuç bulamayan sorguları kaydeder.'],
            ],
            'gizlilik' => Gizlilik::notlar($d),
            'yontem' => self::yontem($kapsam),
        ];
    }

    /** Arama kayıtları SAKLAMA_GUN gün tutulur: dönem daha eskiye uzanıyorsa not; değilse null. */
    private static function kapsamNotu(Donem $d): ?string
    {
        $ilk = (new \DateTimeImmutable($d->bugun))->modify('-' . Gunluk::SAKLAMA_GUN . ' days')->format('Y-m-d');
        if ($d->bas >= $ilk) {
            return null;
        }
        return 'Arama kayıtları ' . Gunluk::SAKLAMA_GUN . ' gün saklanır; ' . Donem::tarihMetni($ilk) . ' öncesine ait kayıt yoktur'
            . ($d->bit < $ilk ? ' (bu dönemin tamamı saklama süresinin dışında).' : '.');
    }

    /**
     * Arama raporuna ÖZGÜ yöntem maddeleri (ortak dönem/gizlilik maddeleri 'gizlilik' anahtarında: Gizlilik::notlar).
     * @return list<string>
     */
    private static function yontem(?string $kapsam): array
    {
        $y = [
            'Arama günlüğü anonimdir: IP, çerez, oturum ve saat tutulmaz; yalnız gün, normalleştirilmiş sorgu (küçük harf), sonuç sayısı ve aramanın yapıldığı yer. '
                . 'Aynı cihaz/bağlantı aynı sorguyu günde bir kez saydırır. TC kimlik, vergi no, IBAN, e-posta, telefon, kart numarası ve IP adresi biçimli '
                . 'sorgular ile 10+ haneli bitişik sayılar kaydedilmez (biçim ve sağlama hanesiyle, her öbeklemede ve görünmez karakterler atılarak '
                . 'tanınır; yıl ya da tutarla yan yana yazılmış vergi no ve kart numarasının bazı yazımları sayılı olağan sorgudan ayırt edilemediği için '
                . 'kaydedilebilir; kaydedilen öteki sayılı sorgular da raporda aşağıdaki kurallarla gizlenir).',
            'Raporda sorgu metni yalnız dönemde en az ' . Gizlilik::ARAMA_ESIK . ' kez ve en az bir günde ' . Gizlilik::ARAMA_EN_AZ_ISTEMCI . ' farklı cihaz/bağlantıdan '
                . '(aynı kişinin iki cihazı iki ayrı sayılabilir) aranmışsa ve kişisel veri biçimi taşımıyorsa gösterilir: kişi adı ya da '
                . 'soyadı içeren (sonuç bulsa da), e-posta (gizlenmiş yazımlar dahil), IP adresi, URL/alan adı, adres, plaka, herhangi bir ayırıcıyla bölünmüş 7+ haneli '
                . 'sayı, ' . Gizlilik::SORGU_EN_COK_SOZCUK . '\'ten çok sözcüklü ya da ' . Gizlilik::SORGU_EN_UZUN . ' karakterden uzun, Latin dışı yazı ya da '
                . 'simge içeren sorgular gösterilmez. Diğerleri yalnız "gösterilmeyen farklı sorgu" sayısında yer alır. Süzgeç sezgiseldir; tam güvence değildir.',
            'Sonuçsuz arama oranı yalnız arama sayfası için hesaplanır (öneri kutusu yalnız sonuçsuz sorguları kaydettiği için oranı bozar; panelin "Tümü" oranından farklıdır).',
        ];
        if ($kapsam !== null) {
            $y[] = $kapsam;
        }
        return $y;
    }
}
