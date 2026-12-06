<?php
declare(strict_types=1);

namespace App\Core\Rapor;

use App\Core\Database;
use App\Core\Pdf\Belge;

/**
 * Anonim PDF raporunun düzeni (docs/planlar/pdf-rapor/D3.md): D2'nin zaten anonimleştirilmiş dizilerini (ZiyaretciRaporu::veri,
 * AramaRaporu::veri) D1'in App\Core\Pdf\Belge yazıcısıyla sayfaya döker. Veri seçmez, süzmez, sayı üretmez: gizlilik D2'nin işidir;
 * bu sınıf yalnız biçimler (int → binlik, float → yüzde, null → "—", '<5' olduğu gibi).
 *
 * Düzen: başlık ("Site Adı — Ziyaretçi raporu"), dönem satırı, oluşturma anı (Europe/Istanbul; dönem hiçbir zaman bugünü içermez),
 * "Anonim rapor — kişisel veri içermez" + kısa yuvarlama ibaresi (ayrıntısı D2 'gizlilik' maddesinde), KPI kutuları (D2 'kutular';
 * D1 Belge::kutular satır başına en çok 4), günlük sütun grafik(ler)i ('<5' D1'de açık renkli kısa sütun, null boş), bölümler
 * (D2 'bolumler' sırasıyla: tablo; kanallar ve popüler sorgularda ayrıca yatay çubuk grafik; boş bölümde yalnız not), sonda
 * "Yöntem ve gizlilik": önce ortak D2 'gizlilik' maddeleri (dönem, yuvarlama, kişisel veri, güvence sınırı) BİR KEZ, sonra rapora özgü
 * 'yontem' maddeleri. Boş dönem (veriVar false) tek sayfa "Bu dönemde veri yok".
 * Genel rapor: ziyaretçi + arama bölümleri, tek alt bilgi; 'gizlilik' bir kez, iki 'yontem' alt başlıklarla.
 * PDF'e yönetim paneli adresi, yönetici adı, sunucu yolu, IP ya da başka kişisel veri GİRMEZ (girdi yalnız D2 dizileri + Donem).
 */
final class RaporPdf
{
    public const SITE = 'Site Adı';
    public const ALAN_ADI = 'alanadi.com';
    public const ANONIM = 'Anonim rapor — kişisel veri içermez';
    public const VERI_YOK = 'Bu dönemde veri yok.';
    /** Rapor türü => [sayfa başlığı, dosya adı parçası] */
    public const TURLER = [
        'ziyaretci' => ['Ziyaretçi raporu', 'ziyaretci-raporu'],
        'arama' => ['Site araması raporu', 'arama-raporu'],
        'genel' => ['Genel rapor (ziyaretçi ve site araması)', 'genel-rapor'],
    ];
    /** KPI kutuları: satır başına en çok (D1 Belge::kutular 'enCokSutun'; 7 kutu tek satırda okunmaz → 4 + 3). */
    private const KUTU_SATIR = 4;

    public static function ziyaretci(Donem $d, ?Database $db = null): string
    {
        return self::olustur('ziyaretci', $d, ZiyaretciRaporu::veri($d, $db), null);
    }

    public static function arama(Donem $d, ?Database $db = null): string
    {
        return self::olustur('arama', $d, null, AramaRaporu::veri($d, $db));
    }

    public static function genel(Donem $d, ?Database $db = null): string
    {
        return self::olustur('genel', $d, ZiyaretciRaporu::veri($d, $db), AramaRaporu::veri($d, $db));
    }

    /** İndirme dosya adı: vergievi-ziyaretci-raporu-2026-11-01_2026-11-30.pdf */
    public static function dosyaAdi(string $tur, Donem $d): string
    {
        return 'vergievi-' . (self::TURLER[$tur][1] ?? 'rapor') . '-' . $d->bas . '_' . $d->bit . '.pdf';
    }

    /**
     * Saf düzen (veritabanına dokunmaz; testler fikstür diziyle çağırır). $ziyaret/$arama: D2 dizileri; türün gerektirmediği null.
     */
    public static function olustur(string $tur, Donem $d, ?array $ziyaret, ?array $arama): string
    {
        if (!isset(self::TURLER[$tur])) {
            throw new \InvalidArgumentException('Bilinmeyen rapor türü.');
        }
        $an = (new \DateTimeImmutable('@' . $d->simdi))->setTimezone(new \DateTimeZone(Donem::SAAT_DILIMI));
        $ad = self::TURLER[$tur][0];
        $b = new Belge(self::SITE . ' — ' . $ad . ' — ' . $d->etiket, $an);
        $b->altBilgi(self::SITE . ' · ' . self::ALAN_ADI . ' · ' . $ad . ' · ' . $d->etiket . ' · Anonim toplu veri');
        $parcalar = array_values(array_filter([$ziyaret, $arama], 'is_array'));
        $veriVar = false;
        foreach ($parcalar as $p) {
            $veriVar = $veriVar || !empty($p['veriVar']);
        }
        self::ust($b, $ad, $d, $an, $veriVar);
        if (!$veriVar) {
            self::veriYok($b, $parcalar);
            return $b->cikti();
        }

        // Ortak gizlilik/dönem maddeleri iki raporda birebir aynıdır (D2 Faz D): ilk dolu olan alınır, yoksa doğrudan Gizlilik::notlar
        $gizlilik = [];
        foreach ($parcalar as $p) {
            if ($gizlilik === [] && !empty($p['gizlilik']) && is_array($p['gizlilik'])) {
                $gizlilik = $p['gizlilik'];
            }
        }
        $gizlilik = $gizlilik !== [] ? $gizlilik : Gizlilik::notlar($d);
        if ($tur === 'genel') {
            // Parçalar ilk sayfada başlar (boş kapak yok); ikinci parça yeni sayfada, yöntem akışla (başlık sayfa dibinde yalnız kalmaz: D1)
            $b->metin('İçerik: 1) Ziyaretçiler · 2) Site araması · 3) Yöntem ve gizlilik.', ['punto' => 9, 'renk' => Belge::RENK_SOLUK, 'sonra' => 1]);
            $b->baslik('1. Ziyaretçiler', 1);
            self::ziyaretciGovde($b, (array) $ziyaret);
            $b->sayfaSonu();
            $b->baslik('2. Site araması', 1);
            self::aramaGovde($b, (array) $arama);
            self::yontem($b, $gizlilik, [['Ziyaretçi verisi', (array) ($ziyaret['yontem'] ?? [])], ['Site araması', (array) ($arama['yontem'] ?? [])]], '3. ');
        } elseif ($tur === 'ziyaretci') {
            self::ziyaretciGovde($b, (array) $ziyaret);
            self::yontem($b, $gizlilik, [['', (array) ($ziyaret['yontem'] ?? [])]]);
        } else {
            self::aramaGovde($b, (array) $arama);
            self::yontem($b, $gizlilik, [['', (array) ($arama['yontem'] ?? [])]]);
        }
        return $b->cikti();
    }

    /** Hücre biçimi (D2.md "D3 için notlar" 3): int → "1.234", float (yüzde) → "%12,3", null → "—", dizgi ('<5', ad) olduğu gibi. */
    public static function hucre(mixed $v): string
    {
        return match (true) {
            $v === null => '—',
            is_int($v) => ZiyaretciRaporu::metin($v),
            is_float($v) => ZiyaretciRaporu::yuzde($v),
            is_bool($v) => $v ? 'Evet' : 'Hayır',
            default => (string) $v,
        };
    }

    // ------------------------------------------------------------------ Parçalar

    /** $yontemVar: "Yöntem ve gizlilik" bölümü basılacak mı (boş dönem sayfasında yok → kapak ona gönderme yapmaz). */
    private static function ust(Belge $b, string $ad, Donem $d, \DateTimeImmutable $an, bool $yontemVar = true): void
    {
        $b->baslik(self::SITE . ' — ' . $ad, 1);
        $b->metin('Dönem: ' . $d->etiket . ' · ' . $d->ad() . ' · ' . $d->gunSayisi() . ' gün', ['punto' => 10.5, 'kalin' => true, 'sonra' => 0.8]);
        // Dönem dünde biter (Donem); controller rapordan önce dönemin tüm günlerinin aktarılıp özetlendiğini denetler (RaporController::
        // ziyaretciBekliyor) — bu yüzden "rapor anına kadar" gibi bir kayıt anı ibaresi yok, sayılar tamamlanmış günlerin kesin özetidir.
        $b->metin('Oluşturma: ' . Donem::tarihMetni($an->format('Y-m-d')) . ', ' . $an->format('H:i') . ' (Türkiye saati) · Yalnız tamamlanmış günler; bugün dahil değildir.',
            ['punto' => 9, 'renk' => Belge::RENK_SOLUK, 'sonra' => 0.8]);
        $b->metin(self::ANONIM, ['punto' => 9.5, 'kalin' => true, 'renk' => Belge::RENK_ANA, 'sonra' => 0.5]);
        $b->metin(self::yuvarlamaKisa($yontemVar), ['punto' => 8.5, 'renk' => Belge::RENK_SOLUK, 'sonra' => 3]);
    }

    /** Kapaktaki kısa gizlilik ibaresi; ayrıntılı yuvarlama maddesi D2 'gizlilik' (Gizlilik::notlar) — sayılar ve "<5" aynı sabitlerden. */
    public static function yuvarlamaKisa(bool $ayrinti = true): string
    {
        return 'Yalnız toplu sayılar; IP adresi, ziyaretçi kimliği, tarayıcı ve şehir/bölge yer almaz. Sayılar ' . Gizlilik::YUVARLAMA
            . '\'in katına yuvarlanmıştır; 1–4 arası "' . Gizlilik::KUCUK_METIN . '" gösterilir' . ($ayrinti ? ' (ayrıntı: Yöntem ve gizlilik).' : '.');
    }

    /** @param list<array<string, mixed>> $parcalar */
    private static function veriYok(Belge $b, array $parcalar): void
    {
        $b->bosluk(6);
        $b->metin(self::VERI_YOK, ['punto' => 14, 'kalin' => true, 'renk' => Belge::RENK_ANA_KOYU, 'sonra' => 3]);
        $notlar = [];
        foreach ($parcalar as $p) {
            foreach (array_merge([$p['gunluk']['not'] ?? null], array_column((array) ($p['bolumler'] ?? []), 'not')) as $n) {
                if (is_string($n) && trim($n) !== '' && trim($n) !== 'Bu dönemde kayıt yok.') {
                    $notlar[$n] = true;
                    break;
                }
            }
        }
        foreach (array_keys($notlar) as $n) {
            $b->metin($n, ['punto' => 9.5, 'renk' => Belge::RENK_SOLUK]);
        }
        $b->metin('Seçilen dönemde raporlanacak kayıt bulunmadı. Başka bir dönem seçerek yeniden deneyebilirsiniz.', ['punto' => 9.5, 'renk' => Belge::RENK_SOLUK]);
    }

    /** @param array<string, mixed> $v ZiyaretciRaporu::veri */
    private static function ziyaretciGovde(Belge $b, array $v): void
    {
        if (empty($v['veriVar'])) {
            self::bosParca($b, $v);
            return;
        }
        self::kutular($b, (array) ($v['kutular'] ?? []));
        $ayri = $v['ozet']['ayriTutulan'] ?? null;
        if (is_array($ayri)) {
            // D2 Faz D: yalnız bot + şüpheli (yönetici trafiği dış raporda hiçbir yerde yok — QA m4)
            $b->metin('Ayrı tutulan sayfa istekleri: bot ' . self::hucre($ayri['bot'] ?? null) . ' · şüpheli ' . self::hucre($ayri['supheli'] ?? null)
                . ' — sayılara katılmadı.', ['punto' => 8, 'renk' => Belge::RENK_SOLUK, 'sonra' => 2]);
        }
        $g = (array) ($v['gunluk'] ?? []);
        $b->baslik((string) ($g['baslik'] ?? 'Günlük seri'), 2);
        self::seriler($b, $g, [2 => 'Ziyaret', 3 => 'Sayfa görüntüleme'], 42.0);
        foreach ((array) ($v['bolumler'] ?? []) as $anahtar => $bolum) {
            self::bolum($b, (array) $bolum, $anahtar === 'kanallar' ? 1 : null);
        }
    }

    /** @param array<string, mixed> $v AramaRaporu::veri */
    private static function aramaGovde(Belge $b, array $v): void
    {
        if (empty($v['veriVar'])) {
            self::bosParca($b, $v);
            return;
        }
        self::kutular($b, (array) ($v['kutular'] ?? []));
        $o = (array) ($v['ozet'] ?? []);
        $b->metin('Arama sayfası ' . self::hucre($o['sayfaArama'] ?? null) . ' · öneri kutusu (yalnız sonuçsuz) ' . self::hucre($o['oneriSonucsuz'] ?? null)
            . ' · farklı sorgu ' . self::hucre($o['farkliSorgu'] ?? null) . ' · kişisel veri süzgecinden düşen ' . self::hucre($o['suzgectenDusen'] ?? null) . '.',
            ['punto' => 8, 'renk' => Belge::RENK_SOLUK, 'sonra' => 2]);
        $g = (array) ($v['gunluk'] ?? []);
        $b->baslik((string) ($g['baslik'] ?? 'Günlük seri'), 2);
        self::seriler($b, $g, [2 => 'Arama', 3 => 'Sonuçsuz arama'], 40.0);
        foreach ((array) ($v['bolumler'] ?? []) as $anahtar => $bolum) {
            self::bolum($b, (array) $bolum, $anahtar === 'populer' ? 1 : null);
        }
    }

    /** Genel raporda verisi olmayan parça (ör. arama kaydı yok, ziyaretçi var). */
    private static function bosParca(Belge $b, array $v): void
    {
        $b->metin(self::VERI_YOK, ['punto' => 12, 'kalin' => true, 'renk' => Belge::RENK_ANA_KOYU]);
        $not = $v['gunluk']['not'] ?? null;
        if (is_string($not) && trim($not) !== '') {
            $b->metin($not, ['punto' => 9, 'renk' => Belge::RENK_SOLUK]);
        }
    }

    /** KPI kutuları: tek çağrı; satırlara bölme ve dengeli dağıtım (7 → 4 + 3, 5 → 3 + 2) D1'in işi (eşit genişlik, hizalı sütunlar). */
    private static function kutular(Belge $b, array $kutular): void
    {
        $b->kutular(array_map(static fn (array $k): array => ['etiket' => (string) ($k['etiket'] ?? ''), 'deger' => self::hucre($k['deger'] ?? null),
            'alt' => (string) ($k['alt'] ?? '')], array_values(array_filter($kutular, 'is_array'))), ['enCokSutun' => self::KUTU_SATIR]);
    }

    /**
     * Günlük seri: her değer sütunu için ayrı sütun grafik (D1 tek seri çizer). Sütun tümüyle null ise (veri yok) grafik çizilmez.
     * @param array<int, string> $seriler satırdaki indeks => grafik başlığı
     */
    private static function seriler(Belge $b, array $g, array $seriler, float $yukseklik): void
    {
        $satirlar = array_values(array_filter((array) ($g['satirlar'] ?? []), 'is_array'));
        foreach ($seriler as $i => $ad) {
            $veri = [];
            $dolu = false;
            foreach ($satirlar as $s) {
                $deger = $s[$i] ?? null;
                $dolu = $dolu || $deger !== null;
                $veri[] = [(string) ($s[1] ?? $s[0] ?? ''), $deger];
            }
            if (!$dolu) {
                $b->metin($ad . ': bu dönem için günlük veri yok.', ['punto' => 8.5, 'renk' => Belge::RENK_SOLUK]);
                continue;
            }
            $b->sutunGrafik($veri, ['baslik' => $ad, 'yukseklik' => $yukseklik]);
        }
        if (is_string($g['not'] ?? null) && trim($g['not']) !== '') {
            $b->metin($g['not'], ['punto' => 8, 'renk' => Belge::RENK_SOLUK]);
        }
    }

    /**
     * Bölüm: başlık, (isteğe bağlı) yatay çubuk grafik ($cubuk = değer sütununun indeksi), tablo, not. Satır yoksa yalnız not.
     * @param array{baslik?: string, sutunlar?: list<array{baslik: string, hiza: string}>, satirlar?: list<list<mixed>>, not?: ?string} $bolum
     */
    private static function bolum(Belge $b, array $bolum, ?int $cubuk = null): void
    {
        $b->baslik((string) ($bolum['baslik'] ?? ''), 2);
        $satirlar = array_values(array_filter((array) ($bolum['satirlar'] ?? []), 'is_array'));
        $not = is_string($bolum['not'] ?? null) ? trim($bolum['not']) : '';
        if ($satirlar === []) {
            $b->metin($not !== '' ? $not : 'Bu dönemde kayıt yok.', ['punto' => 9, 'renk' => Belge::RENK_SOLUK]);
            return;
        }
        if ($cubuk !== null && count($satirlar) > 1) {
            $b->cubukGrafik(array_map(static fn (array $s): array => [(string) ($s[0] ?? ''), $s[$cubuk] ?? null], array_slice($satirlar, 0, 10)),
                ['etiketOrani' => 0.4]);
        }
        $sutunlar = [];
        foreach (array_values((array) ($bolum['sutunlar'] ?? [])) as $i => $s) {
            $baslik = (string) ($s['baslik'] ?? '');
            $sutunlar[] = ['baslik' => $baslik, 'oran' => $i === 0 ? 3.4 : 1.15,
                'hiza' => $baslik === 'Sonuç' ? 'orta' : (string) ($s['hiza'] ?? ($i === 0 ? 'sol' : 'sag'))];
        }
        $b->tablo($sutunlar, array_map(static fn (array $s): array => array_map([self::class, 'hucre'], $s), $satirlar));
        if ($not !== '') {
            $b->metin($not, ['punto' => 7.5, 'renk' => Belge::RENK_SOLUK, 'sonra' => 1]);
        }
    }

    /**
     * "Yöntem ve gizlilik": önce ortak maddeler (D2 'gizlilik': dönem, yuvarlama, kişisel veri, güvence sınırı) BİR KEZ — genel raporda
     * da —, sonra her parçanın rapora özgü 'yontem' maddeleri (genelde alt başlıkla). 'gizlilik'teki bir madde 'yontem'de yinelenirse atlanır.
     * @param list<string> $gizlilik
     * @param list<array{0: string, 1: list<string>}> $parcalar [alt başlık ('' = yok), maddeler]
     */
    private static function yontem(Belge $b, array $gizlilik, array $parcalar, string $no = ''): void
    {
        $temiz = static fn (array $m): array => array_values(array_filter(array_map('strval', $m), static fn (string $s): bool => trim($s) !== ''));
        $madde = static fn (string $s) => $b->metin('• ' . $s, ['punto' => 8.5, 'sonra' => 1.2]);
        $b->baslik($no . 'Yöntem ve gizlilik', $no !== '' ? 1 : 2);
        $gizlilik = $temiz($gizlilik);
        $altVar = $parcalar !== [] && $parcalar[0][0] !== '';
        if ($altVar && $gizlilik !== []) {
            $b->baslik('Dönem ve gizlilik (tüm bölümler için)', 3);
        }
        foreach ($gizlilik as $s) {
            $madde($s);
        }
        foreach ($parcalar as [$altBaslik, $maddeler]) {
            $maddeler = array_values(array_diff($temiz($maddeler), $gizlilik));
            if ($maddeler === []) {
                continue;
            }
            if ($altBaslik !== '') {
                $b->baslik($altBaslik, 3);
            }
            foreach ($maddeler as $s) {
                $madde($s);
            }
        }
    }
}
