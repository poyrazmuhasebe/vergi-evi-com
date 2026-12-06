<?php
declare(strict_types=1);

namespace App\Core\Rapor;

use App\Controllers\PageController;
use App\Core\Database;
use App\Core\Ziyaretci\Cozumleyici;
use App\Core\Ziyaretci\Depo;
use App\Core\Ziyaretci\Ongoru;
use App\Core\Ziyaretci\Rapor;

/**
 * Anonim ziyaretçi raporu verisi (PDF'e girecek düz dizi; şema docs/planlar/pdf-rapor/D2.md). Salt okuma; panel ile AYNI tanımlar:
 * sayılar App\Core\Ziyaretci\Rapor'un işlevlerinden (gunToplamlari = tekil/görüntülemenin tek tanımı, ziyaretOzeti, gunlukZiyaret,
 * kanallar, girisSayfalari, araclar) ve günlük özet tablosundan (ziyaretci_gunluk; panelin dönem raporundaki dağılım tablolarıyla aynı
 * kaynak). Yalnız insan trafiği (kova 0 — panelin varsayılan süzgeci). Her sayı Gizlilik'ten geçer (5'in katına yuvarlama; eşikler ham
 * sayıyla); IP, ziyaretçi kimliği, UA/tarayıcı, bölge/şehir hiç okunmaz; yönetici (iç, kova 3) trafiği hiçbir sayıda yer almaz.
 * Donem bugünü içermez (kullanıcı kararı 5); bu sınıf yazmaz.
 */
final class ZiyaretciRaporu
{
    public const KOVALAR = [0];
    public const GIRIS_LIMIT = 15;
    public const ARAC_LIMIT = 15;
    public const KAYNAK_LIMIT = 10;
    public const ULKE_LIMIT = 10;
    public const KUCUK_TABLO_LIMIT = 8;

    /** @return array<string, mixed> */
    public static function veri(Donem $d, ?Database $db = null): array
    {
        $db ??= Database::instance();
        $k = self::KOVALAR;
        $gunler = $d->gunler();

        // 1) Görüntüleme ve günlük tekil (tek tanım: Rapor::gunToplamlari); kova payları (ayrı tutulan trafik)
        $gt = Rapor::gunToplamlari($d->bas, $d->bit, $db, $d->simdi);
        $gunG = [];
        $gor = $tekil = 0;
        $kovaG = array_fill(0, Depo::KOVA_SAYISI, 0);
        foreach ($gunler as $g) {
            $gunG[$g] = (int) ($gt[$g][0][0] ?? 0);
            $gor += $gunG[$g];
            $tekil += (int) ($gt[$g][0][1] ?? 0);
            for ($b = 0; $b < Depo::KOVA_SAYISI; $b++) {
                $kovaG[$b] += (int) ($gt[$g][$b][0] ?? 0);
            }
        }

        // 2) Ziyaret özeti (ziyaretler tablosu; IP/UA içermez, 400 gün) ve kapsama: görüntülemesi olup ziyaret kaydı olmayan gün
        $zo = Rapor::ziyaretOzeti($d->bas, $d->bit, $k, $db, null, $d->simdi);
        $gz = Rapor::gunlukZiyaret($d->bas, $d->bit, $k, $db);
        $eksik = [];
        $kapsanan = 0;
        foreach ($gunler as $g) {
            if (($gz[$g][0] ?? 0) > 0) {
                $kapsanan++;
            } elseif ($gunG[$g] > 0) {
                $eksik[] = $g;
            }
        }
        $ziyaretYok = $eksik && $kapsanan === 0;
        $ziyaretNotu = $ziyaretYok ? 'Bu dönem için ziyaret ayrıntısı saklanmıyor (ziyaret özetleri ' . Depo::ZIYARET_SAKLAMA_GUN
            . ' gün tutulur; ziyaret kaydı başlamadan önceki günler için yoktur).'
            : ($eksik ? count($eksik) . ' gün için ziyaret ayrıntısı yok (' . Donem::etiketYap($eksik[0], $eksik[count($eksik) - 1])
                . ' arası); ziyaret sayıları bu günleri içermez.' : null);
        $veriVar = $gor > 0 || $zo['ziyaret'] > 0;
        // Ziyaretçi kaydı başlamadan önceki günler "0" değil "veri yok" (null) gösterilir
        $ilk = self::ilkKayitGunu($db);
        $baslangicNotu = $ilk !== null && $d->bas < $ilk ? ($d->bit < $ilk
            ? 'Ziyaretçi kaydı ' . Donem::tarihMetni($ilk) . ' tarihinde başladı; bu dönem için veri yok.'
            : 'Ziyaretçi kaydı ' . Donem::tarihMetni($ilk) . ' tarihinde başladı; öncesi için veri yok (grafikte boş).') : null;

        $bugunVeri = $d->bugunuIcerir() ? Depo::gunVerisi($db, $d->bugun) : null;
        $boyut = static fn (string $b): array => self::boyutDegerleri($db, $d, $b, $bugunVeri);

        // 3) Özet (dönemin tamamı kayıt başlangıcından önceyse sayılar null: "0" değil "veri yok")
        $oncesi = $ilk !== null && $d->bit < $ilk;
        $ziyaretYok = $ziyaretYok || $oncesi;
        $n = (int) $zo['ziyaret'];
        // Ayrı tutulan = bot (kova 1) + şüpheli (kova 2). Yönetici (iç, kova 3) ne sayı ne oran olarak dışarı verilir (QA m4).
        $ayri = $kovaG[1] + $kovaG[2];
        // Sayımlar yuvarlanır (Gizlilik::yuvarla); oranlar yalnız yuvarlanmış sayılardan; eşikler ham sayıyla
        $ozet = [
            'ziyaret' => $ziyaretYok ? null : Gizlilik::yuvarla($n),
            'gunlukTekilToplami' => $oncesi ? null : Gizlilik::yuvarla($tekil),
            'goruntuleme' => $oncesi ? null : Gizlilik::yuvarla($gor),
            'sayfaZiyaret' => !$ziyaretYok && $n >= Gizlilik::KUCUK ? Gizlilik::bolum((int) $zo['goruntuleme'], $n) : null,
            'ortSureSn' => !$ziyaretYok && $zo['cokSayfa'] >= Gizlilik::KUCUK ? Gizlilik::sure((int) $zo['ortSure']) : null,
            'cokSayfaZiyaret' => $ziyaretYok ? null : Gizlilik::yuvarla((int) $zo['cokSayfa']),
            'tekSayfaOrani' => $ziyaretYok ? null : Gizlilik::oran((int) $zo['tekSayfa'], $n),
            'ayriTutulanOrani' => $oncesi ? null : Gizlilik::oran($ayri, $ayri + $kovaG[0]),
            'ayriTutulan' => $oncesi ? null : ['bot' => Gizlilik::yuvarla($kovaG[1]), 'supheli' => Gizlilik::yuvarla($kovaG[2])],
        ];
        $kutular = [
            ['etiket' => 'Ziyaret', 'deger' => self::metin($ozet['ziyaret']), 'alt' => '30 dk hareketsizlikle biter'],
            ['etiket' => 'Günlük tekil ziyaretçi toplamı', 'deger' => self::metin($ozet['gunlukTekilToplami']), 'alt' => 'çerezsiz, yaklaşık; aynı kişi her gün ayrı sayılır'],
            ['etiket' => 'Sayfa görüntüleme', 'deger' => self::metin($ozet['goruntuleme']), 'alt' => 'başarılı sayfa açılışı'],
            ['etiket' => 'Ziyaret başına sayfa', 'deger' => $ozet['sayfaZiyaret'] === null ? '—' : number_format($ozet['sayfaZiyaret'], 1, ',', '.'), 'alt' => ''],
            ['etiket' => 'Ortalama ziyaret süresi', 'deger' => $ozet['ortSureSn'] === null ? '—' : Ongoru::sure($ozet['ortSureSn']), 'alt' => 'yalnız birden çok sayfalı ziyaretler'],
            ['etiket' => 'Tek sayfalık ziyaret oranı', 'deger' => self::yuzde($ozet['tekSayfaOrani']), 'alt' => 'hemen çıkma'],
            ['etiket' => 'Ayrı tutulan trafik', 'deger' => self::yuzde($ozet['ayriTutulanOrani']), 'alt' => 'bot ve şüpheli istemciler; sayfa isteği payı'],
        ];

        // 4) Günlük seri (boş gün 0; ziyaret kaydı olmayan gün ziyaret null)
        $seri = [];
        foreach ($gunler as $g) {
            $z = (int) ($gz[$g][0] ?? 0);
            $once = $ilk !== null && $g < $ilk && $gunG[$g] === 0 && $z === 0;
            $seri[] = [$g, Donem::kisaTarih($g), $once || in_array($g, $eksik, true) || $ziyaretYok ? null : Gizlilik::yuvarla($z), $once ? null : Gizlilik::yuvarla($gunG[$g])];
        }
        $seriNotu = implode(' ', array_filter([$baslangicNotu, $ziyaretNotu])) ?: null;

        // 5) Bölümler
        $bolumler = [
            'kanallar' => self::kanallar($d, $db, $n, $ziyaretYok, $ziyaretNotu),
            'giris' => self::girisSayfalari($d, $db, $zo, $ziyaretYok, $ziyaretNotu),
            'araclar' => self::araclar($d, $db, $boyut('sayfa')),
            'motorlar' => self::boyutTablosu('Arama motorları ve yapay zekâ asistanları', 'Kaynak', $boyut('motor'),
                static fn (string $v): ?string => preg_match('/^[\p{L}0-9 .&()\-]{1,40}$/u', $v) ? $v : null, self::KAYNAK_LIMIT),
            'yonlendirenler' => self::boyutTablosu('Gelinen siteler (alan adı)', 'Alan adı', $boyut('kaynak'),
                static fn (string $v): ?string => Gizlilik::alanAdi($v), self::KAYNAK_LIMIT, 'Yalnız alan adı (tam adres ve sorgu dizgesi kaydedilmez); arama motorları dahil.'),
            'cihaz' => self::boyutTablosu('Cihaz türü', 'Cihaz', $boyut('cihaz'), static fn (string $v): string => Gizlilik::cihazAdi($v), self::KUCUK_TABLO_LIMIT),
            'os' => self::boyutTablosu('İşletim sistemi (aile)', 'Sistem', $boyut('os'), static fn (string $v): string => Gizlilik::osAilesi($v), self::KUCUK_TABLO_LIMIT,
                'Yalnız aile; sürüm ve tarayıcı bilgisi rapora girmez.'),
            'ulke' => self::boyutTablosu('Ülke', 'Ülke', $boyut('ulke'), static fn (string $v): string => Gizlilik::ulkeAdi($v), self::ULKE_LIMIT,
                'Yalnız ülke düzeyi; bölge ve şehir rapora girmez.'),
        ];
        if (!$veriVar) {
            foreach ($bolumler as &$b) {
                $b['satirlar'] = [];
                $b['not'] = $ilk !== null && $d->bit < $ilk ? $baslangicNotu : 'Bu dönemde kayıt yok.';
            }
            unset($b);
        }

        return [
            'tur' => 'ziyaretci',
            'baslik' => 'Ziyaretçi raporu',
            'donem' => $d->dizi(),
            'olusturma' => self::olusturma($d),
            'kaynak' => $d->hamVeriVar() ? 'ham' : 'ozet',
            'veriVar' => $veriVar,
            'ozet' => $ozet,
            'kutular' => $kutular,
            'gunluk' => ['baslik' => 'Günlük ziyaret ve sayfa görüntüleme', 'sutunlar' => self::sutunlar(['Gün', 'Etiket', 'Ziyaret', 'Görüntüleme']),
                'satirlar' => $seri, 'not' => $seriNotu],
            'bolumler' => $bolumler,
            'gizlilik' => Gizlilik::notlar($d),
            'yontem' => self::yontem($seriNotu),
        ];
    }

    /** Rapor anı, Türkiye saatiyle (varsayılan saat diliminden bağımsız): 'd.m.Y H:i'. */
    public static function olusturma(Donem $d): string
    {
        return (new \DateTimeImmutable('@' . $d->simdi))->setTimezone(new \DateTimeZone(Donem::SAAT_DILIMI))->format('d.m.Y H:i');
    }

    /**
     * Ziyaretçi kaydının ilk günü (Y-m-d) ya da null (hiç kayıt yok): günlük özet her günü — boş gün dahil — 'toplam' satırıyla işaretler;
     * özet yoksa ayrıntının ilk satırı.
     */
    private static function ilkKayitGunu(Database $db): ?string
    {
        $g = $db->value('SELECT MIN(gun) FROM ' . Depo::GUNLUK . ' WHERE boyut = ?', ['toplam']);
        if ($g === null || $g === false || $g === '') {
            $g = $db->value('SELECT MIN(zaman) FROM ' . Depo::TABLO);
        }
        return $g === null || $g === false || $g === '' ? null : substr((string) $g, 0, 10);
    }

    /**
     * Ziyaretçi raporuna ÖZGÜ yöntem maddeleri (ortak dönem/gizlilik maddeleri 'gizlilik' anahtarında: Gizlilik::notlar).
     * @return list<string>
     */
    private static function yontem(?string $ziyaretNotu): array
    {
        $y = [
            'Yalnız insan trafiği: bilinen botlar ve davranışı nedeniyle şüpheli sayılan istemciler sayılara katılmadı (sayfa isteği payları "Ayrı tutulan trafik" kutusunda); site yöneticisinin kendi trafiği hiçbir sayıda yer almaz.',
            'Sayfa görüntüleme: başarılı (durum < 400) sayfa açılışı; form gönderimi ve hatalı istekler sayılmaz. Ziyaret: 30 dakika hareketsizlikle ya da farklı bir dış kaynaktan gelişle biten oturum (çerezsiz).',
            'Tekil ziyaretçi değerleri günlük tekil ziyaretçilerin TOPLAMIDIR (çerezsiz; kimlik özeti her gün değişir): aynı kişi farklı günlerde ayrı sayılır, dönem tekili değildir.',
            'Ortalama ziyaret süresi yalnız birden çok sayfalı ziyaretlerden hesaplanır (tek sayfalık ziyaretin süresi ölçülemez) ve ' . Gizlilik::SURE_ADIM . ' saniyeye yuvarlanır.',
            'Sayfa ve araç adları yalnız sitedeki herkese açık sayfalar için gösterilir; tanınmayan adresler "' . Gizlilik::DIGER . '" satırındadır.',
            'Kaynak: sayfa görüntüleme, tekil ve dağılım tabloları günlük özetlerden (kalıcı); ziyaret, kanal, giriş sayfası ve süre ziyaret özetlerinden (IP ve tarayıcı bilgisi içermez, '
                . Depo::ZIYARET_SAKLAMA_GUN . ' gün saklanır). Yüzdeler ilgili tablonun toplamına göredir.',
        ];
        if ($ziyaretNotu !== null) {
            $y[] = $ziyaretNotu;
        }
        return $y;
    }

    /** @param list<string> $basliklar @return list<array{baslik: string, hiza: string}> (ilk sütun sola, gerisi sağa) */
    private static function sutunlar(array $basliklar): array
    {
        $out = [];
        foreach ($basliklar as $i => $b) {
            $out[] = ['baslik' => $b, 'hiza' => $i === 0 || ($i === 1 && $basliklar[0] === 'Gün') ? 'sol' : 'sag'];
        }
        return $out;
    }

    private static function bolum(string $baslik, array $sutunlar, array $satirlar, ?string $not): array
    {
        return ['baslik' => $baslik, 'sutunlar' => self::sutunlar($sutunlar), 'satirlar' => $satirlar, 'not' => $not];
    }

    private static function kanallar(Donem $d, Database $db, int $n, bool $ziyaretYok, ?string $ziyaretNotu): array
    {
        $sut = ['Kanal', 'Ziyaret', 'Görüntüleme', 'Yüzde'];
        if ($ziyaretYok) {
            return self::bolum('Kanallar', $sut, [], $ziyaretNotu);
        }
        $kalem = [];
        foreach (Rapor::kanallar($d->bas, $d->bit, self::KOVALAR, $db) as $r) {
            $kalem[] = ['etiket' => Cozumleyici::KANALLAR[$r['kanal']] ?? 'Bilinmiyor', 'ziyaret' => $r['ziyaret'], 'goruntuleme' => $r['goruntuleme']];
        }
        $b = Gizlilik::birlestir($kalem, 'ziyaret', ['ziyaret', 'goruntuleme'], self::KUCUK_TABLO_LIMIT);
        return self::bolum('Kanallar', $sut, Gizlilik::satirlar($b, ['ziyaret', 'goruntuleme'], 'ziyaret', $n),
            'Kanal, ziyaretin giriş kaynağıdır (arama motoru, yapay zekâ asistanı, sosyal medya, yönlendiren site, gömülü araç ya da doğrudan).'
            . ($ziyaretNotu !== null ? ' ' . $ziyaretNotu : ''));
    }

    private static function girisSayfalari(Donem $d, Database $db, array $zo, bool $ziyaretYok, ?string $ziyaretNotu): array
    {
        $sut = ['Sayfa', 'Ziyaret', 'Yüzde', 'Hemen çıkma'];
        if ($ziyaretYok) {
            return self::bolum('En çok giriş yapılan sayfalar', $sut, [], $ziyaretNotu);
        }
        $liste = Rapor::girisSayfalari($d->bas, $d->bit, self::KOVALAR, 200, $db);
        $adlar = self::sayfaAdlari(array_column($liste, 'yol'), $db);
        $kalem = [];
        $topZ = $topT = 0;
        foreach ($liste as $r) {
            $ad = $adlar[$r['yol']] ?? null;
            $kalem[] = ['etiket' => $ad ?? '', 'ziyaret' => $r['ziyaret'], 'tek' => $r['hemenCikan'], 'gizli' => $ad === null];
            $topZ += $r['ziyaret'];
            $topT += $r['hemenCikan'];
        }
        // Listenin (200) dışında kalanlar da "Diğer"e: tablo toplamı dönem ziyaretine eşit kalsın
        if ((int) $zo['ziyaret'] > $topZ) {
            $kalem[] = ['etiket' => '', 'ziyaret' => (int) $zo['ziyaret'] - $topZ, 'tek' => max(0, (int) $zo['tekSayfa'] - $topT), 'gizli' => true];
        }
        $satir = [];
        foreach (Gizlilik::birlestir($kalem, 'ziyaret', ['ziyaret', 'tek'], self::GIRIS_LIMIT) as $r) {
            $satir[] = [$r['etiket'], Gizlilik::yuvarla($r['ziyaret']), Gizlilik::oran($r['ziyaret'], (int) $zo['ziyaret']), Gizlilik::oran($r['tek'], $r['ziyaret'])];
        }
        return self::bolum('En çok giriş yapılan sayfalar', $sut, $satir, 'Ziyaretin ilk sayfası. Hemen çıkma: o sayfada tek sayfa görüp ayrılan ziyaretlerin oranı.'
            . ($ziyaretNotu !== null ? ' ' . $ziyaretNotu : ''));
    }

    /** @param array<string, array{0: int, 1: int}> $sayfa boyut 'sayfa' değerleri (araç toplamı için) */
    private static function araclar(Donem $d, Database $db, array $sayfa): array
    {
        $liste = Rapor::araclar($d->bas, $d->bit, self::KOVALAR, 100, $db, $d->simdi);
        $aktif = self::aktifAraclar(array_column($liste, 'slug'), $db);
        $kalem = [];
        $topG = $topE = 0;
        foreach ($liste as $a) {
            $ad = $aktif[$a['slug']] ?? null;
            $kalem[] = ['etiket' => $ad ?? '', 'goruntuleme' => $a['g'], 'gomme' => $a['gomme'], 'tekil' => $a['z'], 'gizli' => $ad === null];
            $topG += $a['g'];
            $topE += $a['gomme'];
        }
        // Rapor::araclar ilk 100 aracı verir; geri kalan araç görüntülemeleri "Diğer"e (toplam = bütün araç görüntülemesi)
        $tumG = $tumE = 0;
        foreach ($sayfa as $yol => [$g]) {
            if (preg_match('#^/araclar/[^/?\#]+#u', (string) $yol)) {
                $tumG += $g;
            } elseif (preg_match('#^/gom/[^/?\#]+#u', (string) $yol)) {
                $tumE += $g;
            }
        }
        if ($tumG > $topG || $tumE > $topE) {
            $kalem[] = ['etiket' => '', 'goruntuleme' => max(0, $tumG - $topG), 'gomme' => max(0, $tumE - $topE), 'tekil' => 0, 'gizli' => true];
        }
        $toplam = max($tumG, $topG);
        $satir = [];
        foreach (Gizlilik::birlestir($kalem, 'tekil', ['goruntuleme', 'gomme', 'tekil'], self::ARAC_LIMIT) as $r) {
            $satir[] = [$r['etiket'], Gizlilik::yuvarla($r['goruntuleme']), Gizlilik::yuvarla($r['gomme']), Gizlilik::oran($r['goruntuleme'], $toplam)];
        }
        return self::bolum('En çok kullanılan araçlar', ['Araç', 'Görüntüleme', 'Gömülü', 'Yüzde'], $satir,
            'Araç sayfası ve alt sayfalarının görüntülenmesi; "Gömülü": aracın başka sitelerdeki gömülü sürümü. Yüzde: araç görüntülemeleri içindeki pay. '
            . Gizlilik::KUCUK . '\'ten az ziyaretçili araçlar "' . Gizlilik::DIGER . '"de.');
    }

    /**
     * Günlük özet boyutundan dağılım tablosu: ziyaretçi (günlük tekil toplamı; eşik) + görüntüleme + yüzde. $etiket değeri okunur ada
     * çevirir; null dönerse (gösterilemez) satır "Diğer"e gider.
     * @param array<string, array{0: int, 1: int}> $degerler
     * @param callable(string): ?string $etiket
     */
    private static function boyutTablosu(string $baslik, string $sutun, array $degerler, callable $etiket, int $limit, ?string $not = null): array
    {
        $kalem = [];
        $toplam = 0;
        foreach ($degerler as $v => [$g, $z]) {
            $ad = $etiket((string) $v);
            $kalem[] = ['etiket' => $ad ?? '', 'tekil' => $z, 'goruntuleme' => $g, 'gizli' => $ad === null];
            $toplam += $z;
        }
        $b = Gizlilik::birlestir($kalem, 'tekil', ['tekil', 'goruntuleme'], $limit);
        return self::bolum($baslik, [$sutun, 'Ziyaretçi', 'Görüntüleme', 'Yüzde'], Gizlilik::satirlar($b, ['tekil', 'goruntuleme'], 'tekil', $toplam),
            trim('Ziyaretçi: günlük tekil ziyaretçilerin toplamı; yüzde bu sütuna göre. ' . Gizlilik::KUCUK . '\'ten az ziyaretçili satırlar "' . Gizlilik::DIGER . '"de. ' . ($not ?? '')));
    }

    /**
     * Günlük özet boyutunun dönem toplamı (insan kovası): değer => [görüntüleme, günlük tekil toplamı]. Tamamlanmış günler ziyaretci_gunluk'tan
     * (kesilmeden; panelin dönem raporu ilk 50'yi gösterir), bugün ayrıntıdan (Depo::gunVerisi — panelle aynı).
     * @return array<string, array{0: int, 1: int}>
     */
    private static function boyutDegerleri(Database $db, Donem $d, string $boyut, ?array $bugunVeri): array
    {
        $out = [];
        $dun = (new \DateTimeImmutable($d->bugun))->modify('-1 day')->format('Y-m-d');
        $kapali = min($d->bit, $dun);
        if ($d->bas <= $kapali) {
            foreach ($db->fetchAll('SELECT deger, SUM(goruntuleme) g, SUM(ziyaretci) z FROM ' . Depo::GUNLUK
                . ' WHERE gun >= ? AND gun <= ? AND boyut = ? AND bot = ? GROUP BY deger', [$d->bas, $kapali, $boyut, 0]) as $r) {
                $out[(string) $r['deger']] = [(int) $r['g'], (int) $r['z']];
            }
        }
        foreach ($bugunVeri['boyut'][$boyut] ?? [] as $v => $kovalar) {
            if (isset($kovalar[0])) {
                $out[(string) $v][0] = ($out[(string) $v][0] ?? 0) + (int) $kovalar[0][0];
                $out[(string) $v][1] = ($out[(string) $v][1] ?? 0) + (int) $kovalar[0][1];
            }
        }
        return $out;
    }

    /**
     * Yol → herkese açık sayfanın adı ya da null (gösterilmez). Önce Gizlilik::yolTemiz; sonra yalnız veritabanında etkin kaydı olan
     * araç (/araclar/{slug} ve alt yolları → aracın adı), kategori, kurum, bölüm sayfası ve statik sayfa ile sabit sayfalar adlanır.
     * @param list<string> $yollar
     * @return array<string, ?string>
     */
    public static function sayfaAdlari(array $yollar, Database $db): array
    {
        $sabit = ['/' => 'Ana sayfa', '/araclar' => 'Tüm araçlar', '/kurum-numaralari' => 'Kurum numaraları', '/beyanname-takvimi' => 'Beyanname takvimi',
            '/arama' => 'Site içi arama'];
        foreach (PageController::SECTIONS as $sec => [$ad]) {
            $sabit['/' . $sec] = $ad;
        }
        $out = [];
        $iste = ['arac' => [], 'kategori' => [], 'kurum' => [], 'sayfa' => []];
        $bekleyen = [];
        foreach (array_unique(array_map('strval', $yollar)) as $y) {
            $t = Gizlilik::yolTemiz($y);
            $out[$y] = null;
            if ($t === null) {
                continue;
            }
            if (isset($sabit[$t])) {
                $out[$y] = $sabit[$t];
                continue;
            }
            $p = explode('/', substr($t, 1));
            $tur = match (true) {
                $p[0] === 'araclar' && count($p) >= 2 => 'arac',
                $p[0] === 'kategori' && count($p) === 2 => 'kategori',
                $p[0] === 'kurum-numaralari' && count($p) === 2 => 'kurum',
                count($p) === 1, count($p) === 2 && isset(PageController::SECTIONS[$p[0]]) => 'sayfa',
                default => null,
            };
            if ($tur === null) {
                continue;
            }
            $slug = $tur === 'sayfa' ? $p[count($p) - 1] : $p[1];
            $iste[$tur][] = $slug;
            $bekleyen[$y] = [$tur, $slug, count($p) === 2 && $tur === 'sayfa' ? $p[0] : ''];
        }
        $adlar = [
            'arac' => self::aktifAraclar($iste['arac'], $db),
            'kategori' => self::adSorgu($db, 'SELECT slug k, name ad FROM tool_categories WHERE is_active = 1 AND slug IN (%s)', $iste['kategori']),
            'kurum' => self::adSorgu($db, 'SELECT slug k, ad FROM kurumlar WHERE is_active = 1 AND slug IN (%s)', $iste['kurum']),
            'sayfa' => self::adSorgu($db, "SELECT CONCAT(section, '/', slug) k, title ad FROM pages WHERE is_active = 1 AND slug IN (%s)", $iste['sayfa']),
        ];
        foreach ($bekleyen as $y => [$tur, $slug, $sec]) {
            $anahtar = $tur === 'sayfa' ? $sec . '/' . $slug : $slug;
            $ad = $adlar[$tur][$anahtar] ?? null;
            $out[$y] = $ad !== null && trim($ad) !== '' ? trim($ad) . ($tur === 'kategori' ? ' (kategori)' : '') : null;
        }
        return $out;
    }

    /** Etkin araçların adları: slug => ad. @param list<string> $sluglar @return array<string, string> */
    private static function aktifAraclar(array $sluglar, Database $db): array
    {
        return self::adSorgu($db, 'SELECT slug k, name ad FROM tools WHERE is_active = 1 AND slug IN (%s)', $sluglar);
    }

    /**
     * $sql'deki %s yerine yalnız soru işaretleri konur (değerler bağlanır). Tablo okunamazsa boş (adlar gösterilmez, güvenli taraf).
     * @param list<string> $degerler
     * @return array<string, string>
     */
    private static function adSorgu(Database $db, string $sql, array $degerler): array
    {
        $degerler = array_values(array_unique(array_filter(array_map('strval', $degerler), static fn (string $s): bool => $s !== '')));
        $out = [];
        try {
            foreach (array_chunk($degerler, 200) as $parca) {
                foreach ($db->fetchAll(sprintf($sql, implode(',', array_fill(0, count($parca), '?'))), $parca) as $r) {
                    $out[(string) $r['k']] = (string) $r['ad'];
                }
            }
        } catch (\Throwable) {
            return [];
        }
        return $out;
    }

    /** Sayı metni (Türkçe binlik ayırıcı) ya da '<5' / '—'. */
    public static function metin(int|string|null $n): string
    {
        return $n === null ? '—' : (is_int($n) ? number_format($n, 0, ',', '.') : $n);
    }

    /** "%12,3" ya da "—". */
    public static function yuzde(?float $y): string
    {
        return $y === null ? '—' : '%' . number_format($y, 1, ',', '.');
    }
}
