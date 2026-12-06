<?php
declare(strict_types=1);

namespace App\Core\Ziyaretci;

use App\Core\Database;

/**
 * Ziyaretçi paneli sorguları (salt okuma). Tüm sorgular hazırlanmış ifadeyle; sütun/tablo adları yalnız sabitlerden gelir.
 * "Ziyaretçi" sayıları çerezsiz günlük özete dayanır: bir aralıktaki toplam, günlük tekil ziyaretçilerin TOPLAMIDIR
 * (aynı kişi iki farklı günde iki kez sayılır; özet her gün değiştiği için günler arası eşleştirme bilerek yapılamaz).
 */
final class Rapor
{
    public const CANLI_DAKIKA = 5;
    public const LISTE_TAVAN = 150;
    public const EN_UZUN_ARALIK = 366;

    /**
     * Son CANLI_DAKIKA dakikadaki ziyaretçiler (veritabanı + henüz aktarılmamış kuyruk). Botlar ayrı listede; insan listesinde süzgeçle
     * seçilen şüpheli ve iç trafik (yönetici) satırları 'kova' alanıyla işaretli gelir; kova sayıları ayrı verilir (insanSayi yalnız kova 0). Aktarılmamış
     * kuyruk satırının sınıfı ön değerdir (bot adı); kesin puan aktarımda hesaplanır. Görüntüleme = GET ve durum < 400 (Depo::GORUNTULEME).
     * Z3 süzgeci: $kovalar (varsayılan [0]) insan listesine giren kovaları, görüntüleme ve sayfa sayımını, seciliSayi'yı belirler.
     * @param list<int> $kovalar
     * @return array{simdi: string, insan: list<array>, bot: list<array>, sayfalar: list<array{0: string, 1: int}>, insanSayi: int, seciliSayi: int, botSayi: int, supheliSayi: int, icSayi: int, goruntuleme: int}
     */
    public static function canli(?Database $db = null, ?int $simdi = null, array $kovalar = [0]): array
    {
        $db ??= Database::instance();
        $kovalar = self::kovalar($kovalar);
        $simdi ??= time();
        $bas = $simdi - self::CANLI_DAKIKA * 60;
        $satirlar = $db->fetchAll('SELECT zaman, ziyaretci, ip, yontem, yol, durum, cihaz, tarayici, os, bot, ulke, bolge, sehir, kaynak, motor, sinif, ic FROM '
            . Depo::TABLO . ' WHERE zaman >= ? ORDER BY zaman', [date('Y-m-d H:i:s', $bas)]);
        foreach (self::kuyrukSatirlari($bas) as $r) {
            $satirlar[] = $r;
        }
        $grup = [];
        $sayfa = [];
        $goruntuleme = 0;
        foreach ($satirlar as $r) {
            $z = (string) $r['ziyaretci'];
            $t = strtotime((string) $r['zaman']);
            if ($t < $bas) {
                continue;
            }
            $g = &$grup[$z];
            if ($g === null) {
                $g = ['z' => $z, 'ip' => (string) $r['ip'], 'ilk' => $t, 'son' => $t, 'adet' => 0, 'sayfa' => '', 'durum' => 0, 'cihaz' => (string) $r['cihaz'],
                    'tarayici' => (string) $r['tarayici'], 'os' => (string) $r['os'], 'bot' => (string) $r['bot'], 'ulke' => (string) $r['ulke'],
                    'sehir' => (string) $r['sehir'], 'bolge' => (string) $r['bolge'], 'kaynak' => '', 'motor' => '', 'kova' => 0];
            }
            $g['kova'] = BotPuani::kova((string) ($r['sinif'] ?? 'i'), (int) ($r['ic'] ?? 0));
            if ((string) $r['bot'] !== '') {
                $g['kova'] = 1;
            }
            $g['adet']++;
            if ($t >= $g['son']) {
                $g['son'] = $t;
                $g['sayfa'] = (string) $r['yol'];
                $g['durum'] = (int) $r['durum'];
            }
            $g['ilk'] = min($g['ilk'], $t);
            if ($g['kaynak'] === '' && (string) $r['kaynak'] !== '') {
                $g['kaynak'] = (string) $r['kaynak'];
                $g['motor'] = (string) $r['motor'];
            }
            unset($g);
            $kova = (string) $r['bot'] !== '' ? 1 : BotPuani::kova((string) ($r['sinif'] ?? 'i'), (int) ($r['ic'] ?? 0));
            if (in_array($kova, $kovalar, true) && $kova !== 1 && ($r['yontem'] ?? 'G') === 'G' && (int) $r['durum'] < 400) {
                $goruntuleme++;
                $sayfa[(string) $r['yol']] = ($sayfa[(string) $r['yol']] ?? 0) + 1;
            }
        }
        $insan = $bot = [];
        $kovaSay = array_fill(0, Depo::KOVA_SAYISI, 0);
        foreach ($grup as $g) {
            $g['gun'] = date('Y-m-d', $g['ilk']);
            $kovaSay[$g['kova']]++;
            if ($g['kova'] !== 1 && in_array($g['kova'], $kovalar, true)) {
                $insan[] = $g;
            } elseif ($g['kova'] === 1) {
                $bot[] = $g;
            }
        }
        $secili = 0;
        foreach ($kovalar as $k) {
            $secili += $k !== 1 ? $kovaSay[$k] : 0;
        }
        $sirala = static fn (array $a, array $b): int => $b['son'] <=> $a['son'];
        usort($insan, $sirala);
        usort($bot, $sirala);
        arsort($sayfa);
        $sayfalar = [];
        foreach (array_slice($sayfa, 0, 10, true) as $y => $n) {
            $sayfalar[] = [(string) $y, $n];
        }
        return ['simdi' => date('H:i:s', $simdi), 'insan' => array_slice($insan, 0, self::LISTE_TAVAN), 'bot' => array_slice($bot, 0, self::LISTE_TAVAN),
            'sayfalar' => $sayfalar, 'insanSayi' => $kovaSay[0], 'seciliSayi' => $secili, 'botSayi' => $kovaSay[1], 'supheliSayi' => $kovaSay[2], 'icSayi' => $kovaSay[3], 'goruntuleme' => $goruntuleme];
    }

    /** Henüz aktarılmamış kuyruk dosyalarındaki ($bas sonrası) satırlar, ayrıntı satırı biçiminde. */
    public static function kuyrukSatirlari(int $bas): array
    {
        $out = [];
        foreach (glob(Kayit::dizin() . '/kuyruk-*.jsonl') ?: [] as $f) {
            if (!preg_match('/kuyruk-(\d{12})\.jsonl$/', $f, $m) || strtotime(substr($m[1], 0, 8) . ' ' . substr($m[1], 8, 2) . ':' . substr($m[1], 10, 2)) + 60 < $bas) {
                continue;
            }
            foreach (@file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $l) {
                $j = json_decode($l, true);
                if (is_array($j) && (float) ($j['t'] ?? 0) >= $bas && ($r = Depo::satir($j)) !== null) {
                    $out[] = $r;
                }
            }
        }
        return $out;
    }

    /** Rapor kovalarını doğrular (0 insan, 1 bot, 2 şüpheli, 3 iç); boşsa [0]. @return list<int> */
    public static function kovalar(array $k): array
    {
        $k = array_values(array_unique(array_filter(array_map('intval', $k), static fn (int $x): bool => $x >= 0 && $x < Depo::KOVA_SAYISI)));
        sort($k);
        return $k ?: [0];
    }

    /**
     * Gün × kova toplamları [g görüntüleme, z tekil]: TEK TANIM (denetim M1.3). Tekil = o gün görüntülemesi olan farklı günlük kimlik
     * (ziyaretci_kayitlari.ziyaretci; iç Referer bağlamasıyla aynı ziyarete bağlanan iki kimlik iki tekildir). Tamamlanmış günler
     * ziyaretci_gunluk 'toplam' satırlarından (aynı tanımla Depo::gunVerisi üretir), bugün ve özeti henüz üretilmemiş günler doğrudan
     * ayrıntıdan. Dönem raporu, özet ekranı ve ziyaretOzeti::tekil bu fonksiyonu kullanır.
     * @return array<string, array<int, array{0: int, 1: int}>> gün => kova => [g, z] (yalnız verisi olan günler)
     */
    public static function gunToplamlari(string $bas, string $bit, ?Database $db = null, ?int $simdi = null): array
    {
        $db ??= Database::instance();
        $bugun = date('Y-m-d', $simdi ?? time());
        $bit = min($bit, $bugun);
        $out = [];
        if ($bas > $bit) {
            return $out;
        }
        $bos = array_fill(0, Depo::KOVA_SAYISI, [0, 0]);
        foreach ($db->fetchAll('SELECT gun, bot, SUM(goruntuleme) g, SUM(ziyaretci) z FROM ' . Depo::GUNLUK . " WHERE gun >= ? AND gun <= ? AND gun < ? AND boyut = 'toplam' GROUP BY gun, bot",
            [$bas, $bit, $bugun]) as $r) {
            $g = substr((string) $r['gun'], 0, 10);
            $out[$g] ??= $bos;
            $out[$g][(int) $r['bot']] = [(int) $r['g'], (int) $r['z']];
        }
        // Bugün ve 'toplam' satırı olmayan günler: ayrıntıdan (ayrıntı 30 gün durur; daha eski günler zaten özetlenmiştir)
        $eksik = [];
        for ($g = max($bas, date('Y-m-d', strtotime($bugun . ' -' . Depo::SAKLAMA_GUN . ' days'))); $g <= $bit; $g = date('Y-m-d', strtotime($g . ' +1 day'))) {
            if (!isset($out[$g])) {
                $eksik[] = $g;
            }
        }
        if ($eksik) {
            $ilk = $eksik[0];
            $bit = $eksik[count($eksik) - 1];
            $gor = Depo::GORUNTULEME;
            foreach ($db->fetchAll('SELECT SUBSTR(zaman, 1, 10) d, ' . Depo::KOVA . " b, SUM(CASE WHEN {$gor} THEN 1 ELSE 0 END) g, COUNT(DISTINCT CASE WHEN {$gor} THEN ziyaretci END) z FROM "
                . Depo::TABLO . ' WHERE zaman >= ? AND zaman < ? GROUP BY d, b', [$ilk . ' 00:00:00', date('Y-m-d', strtotime($bit . ' +1 day')) . ' 00:00:00']) as $r) {
                $g = substr((string) $r['d'], 0, 10);
                if (isset($out[$g]) && $g < $bugun) {
                    continue; // özeti var: özet kullanılır
                }
                $out[$g] ??= $bos;
                $out[$g][(int) $r['b']] = [(int) $r['g'], (int) $r['z']];
            }
        }
        return $out;
    }

    /**
     * Tekil kişi (TEK TANIM; gunToplamlari): [bas, bit] günlerinin seçili kovalardaki günlük tekil TOPLAMI. $kadar ('Y-m-d H:i:s')
     * verilirse yalnız o ana kadarki görüntülemeler sayılır ("dün bu saate kadar" karşılaştırması; ayrıntıdan).
     * @param list<int> $kovalar
     */
    public static function tekil(string $bas, string $bit, array $kovalar = [0], ?Database $db = null, ?string $kadar = null, ?int $simdi = null): int
    {
        $db ??= Database::instance();
        $kovalar = self::kovalar($kovalar);
        if ($kadar === null) {
            $n = 0;
            foreach (self::gunToplamlari($bas, $bit, $db, $simdi) as $t) {
                foreach ($kovalar as $k) {
                    $n += $t[$k][1] ?? 0;
                }
            }
            return $n;
        }
        $n = 0;
        foreach ($db->fetchAll('SELECT SUBSTR(zaman, 1, 10) d, COUNT(DISTINCT ziyaretci) z FROM ' . Depo::TABLO . ' WHERE zaman >= ? AND zaman < ? AND zaman <= ? AND '
            . Depo::GORUNTULEME . ' AND ' . Depo::KOVA . ' IN (' . implode(',', array_fill(0, count($kovalar), '?')) . ') GROUP BY d',
            array_merge([$bas . ' 00:00:00', date('Y-m-d', strtotime($bit . ' +1 day')) . ' 00:00:00', $kadar], $kovalar)) as $r) {
            $n += (int) $r['z'];
        }
        return $n;
    }

    /**
     * Geçmiş: [bas, bit] gün aralığı (bit dahil). Tamamlanmış günler toplam tablolarından, bugün ayrıntıdan (Depo::gunVerisi; panel önce
     * kuyruğu bu dakika dahil aktarır — bugünün kart, grafik ve tabloları aynı satırlardan gelir). Bütün değerler kova kova (0 insan,
     * 1 bot, 2 şüpheli, 3 iç); "secili" = $kovalar toplamı (kimlik-gün tek kovada olduğu için tekil sayılar toplanabilir).
     * @param list<int> $kovalar
     * @return array{gunler: array, saatler: array, boyut: array, toplam: array, secili: array{toplam: array{0:int,1:int}, gunler: array<string, array{0:int,1:int}>, saatler: array<string, array{0:int,1:int}>, boyut: array<string, list<array{d: string, g: int, z: int}>>}, kovalar: list<int>}
     */
    public static function gecmis(string $bas, string $bit, ?Database $db = null, ?int $simdi = null, array $kovalar = [0]): array
    {
        $db ??= Database::instance();
        $simdi ??= time();
        $kovalar = self::kovalar($kovalar);
        $bugun = date('Y-m-d', $simdi);
        $bos = array_fill(0, Depo::KOVA_SAYISI, [0, 0]);
        $gunler = [];
        for ($g = $bas; $g <= $bit; $g = date('Y-m-d', strtotime($g . ' +1 day'))) {
            $gunler[$g] = $bos;
        }
        $boyut = [];
        $saatler = [];
        $ekle = static function (string $b, string $d, int $bot, int $g, int $z) use (&$boyut): void {
            $boyut[$b][$bot][$d][0] = ($boyut[$b][$bot][$d][0] ?? 0) + $g;
            $boyut[$b][$bot][$d][1] = ($boyut[$b][$bot][$d][1] ?? 0) + $z;
        };
        $kapali = min($bit, date('Y-m-d', strtotime($bugun . ' -1 day')));
        foreach (self::gunToplamlari($bas, $bit, $db, $simdi) as $g => $t) {
            $gunler[$g] = $t;
        }
        if ($bas <= $kapali) {
            foreach ($db->fetchAll('SELECT gun, boyut, deger, bot, SUM(goruntuleme) g, SUM(ziyaretci) z FROM ' . Depo::GUNLUK
                . " WHERE gun >= ? AND gun <= ? AND boyut <> 'toplam' GROUP BY gun, boyut, deger, bot", [$bas, $kapali]) as $r) {
                $ekle((string) $r['boyut'], (string) $r['deger'], (int) $r['bot'], (int) $r['g'], (int) $r['z']);
            }
            foreach ($db->fetchAll('SELECT saat, bot, goruntuleme g, ziyaretci z FROM ' . Depo::SAATLIK . ' WHERE saat >= ? AND saat < ?',
                [$bas . ' 00:00:00', date('Y-m-d', strtotime($kapali . ' +1 day')) . ' 00:00:00']) as $r) {
                $saatler[substr((string) $r['saat'], 0, 13)][(int) $r['bot']] = [(int) $r['g'], (int) $r['z']];
            }
        }
        if ($bas <= $bugun && $bit >= $bugun) {
            $v = Depo::gunVerisi($db, $bugun);
            foreach ($v['saatlik'] as $s => $bl) {
                $saatler[$s] = $bl;
            }
            foreach ($v['boyut'] as $b => $degerler) {
                foreach ($degerler as $d => $botlar) {
                    foreach ($botlar as $bot => $t) {
                        $ekle((string) $b, (string) $d, (int) $bot, $t[0], $t[1]);
                    }
                }
            }
        }
        $liste = [];
        $secBoyut = [];
        foreach ($boyut as $b => $botlar) {
            foreach ($botlar as $bot => $degerler) {
                if (in_array((int) $bot, $kovalar, true)) {
                    foreach ($degerler as $d => $t) {
                        $secBoyut[$b][$d][0] = ($secBoyut[$b][$d][0] ?? 0) + $t[0];
                        $secBoyut[$b][$d][1] = ($secBoyut[$b][$d][1] ?? 0) + $t[1];
                    }
                }
                uasort($degerler, static fn ($x, $y) => $y[0] <=> $x[0]);
                foreach (array_slice($degerler, 0, 50, true) as $d => $t) {
                    $liste[$b][$bot][] = ['d' => (string) $d, 'g' => $t[0], 'z' => $t[1]];
                }
            }
        }
        $secListe = [];
        foreach ($secBoyut as $b => $degerler) {
            uasort($degerler, static fn ($x, $y) => $y[0] <=> $x[0]);
            foreach (array_slice($degerler, 0, 50, true) as $d => $t) {
                $secListe[$b][] = ['d' => (string) $d, 'g' => $t[0], 'z' => $t[1]];
            }
        }
        ksort($saatler);
        $topla = static function (array $kovaDegerleri) use ($kovalar): array {
            $t = [0, 0];
            foreach ($kovalar as $k) {
                $t[0] += $kovaDegerleri[$k][0] ?? 0;
                $t[1] += $kovaDegerleri[$k][1] ?? 0;
            }
            return $t;
        };
        $toplam = $bos;
        foreach ($gunler as $t) {
            foreach (array_keys($bos) as $b) {
                $toplam[$b][0] += $t[$b][0] ?? 0;
                $toplam[$b][1] += $t[$b][1] ?? 0;
            }
        }
        return ['gunler' => $gunler, 'saatler' => $saatler, 'boyut' => $liste, 'toplam' => $toplam, 'kovalar' => $kovalar,
            'secili' => ['toplam' => $topla($toplam), 'gunler' => array_map($topla, $gunler), 'saatler' => array_map($topla, $saatler), 'boyut' => $secListe]];
    }

    // ---------- Ziyaret sorguları (Z3 ekranları için; kaynak: ziyaretler tablosu, IP/UA içermez, 400 gün) ----------
    // Ortak kurallar: [bas, bit] gün aralığı (bit dahil), $kovalar (varsayılan [0] insan; 2 şüpheli, 3 iç trafik eklenebilir).
    // Yalnız en az bir sayfa görüntülemesi olan ziyaretler sayılır (yalnız 404/POST'tan oluşan ziyaret sayılmaz). Bugün için panel
    // önce Depo::aktar(..., zorla: true) çağırmalıdır. Hemen çıkma = tek görüntülemeli ziyaret / ziyaret. Süre = son − ilk istek;
    // tek sayfalık ziyarette ölçülemez, bu yüzden ortalama süre yalnız çok sayfalı ziyaretlerden hesaplanır (dürüstçe böyle yazılmalı).

    /**
     * @param list<int> $kovalar
     * @param ?string $basKadar 'Y-m-d H:i:s': yalnız bu ana kadar BAŞLAMIŞ ziyaretler (Z3: "dün bu saate kadar" karşılaştırması)
     * @return array{0: string, 1: list<string>} WHERE parçası ve değerleri
     */
    private static function ziyaretKosul(string $bas, string $bit, array $kovalar, ?string $basKadar = null): array
    {
        $kovalar = self::kovalar($kovalar);
        return [' FROM ' . Depo::ZIYARET . ' WHERE gun >= ? AND gun <= ? AND goruntuleme > 0 AND ' . self::ziyaretKova() . ' IN ('
            . implode(',', array_fill(0, count($kovalar), '?')) . ')' . ($basKadar !== null ? ' AND bas <= ?' : ''),
            array_merge([$bas, $bit], array_map('strval', $kovalar), $basKadar !== null ? [$basKadar] : [])];
    }

    private static function ziyaretKova(): string
    {
        return Depo::KOVA_ZIYARET;
    }

    /**
     * Ziyaret özeti: ziyaret sayısı, görüntüleme, sayfa/ziyaret, tek sayfalık ziyaret ve hemen çıkma oranı (0–1), çok sayfalı ziyaret
     * sayısı ve bunların ortalama süresi (sn), tekil kişi (Rapor::tekil — dönem raporuyla aynı tanım). $basKadar verilirse yalnız o ana kadar başlamış ziyaretler
     * (bugünün yarım gününü dünün/geçen haftanın AYNI saatine kadarki ziyaretleriyle karşılaştırmak için; o ziyaretin sonraki sayfaları dahil).
     * @param list<int> $kovalar
     * @return array{ziyaret: int, goruntuleme: int, sayfaZiyaret: float, tekSayfa: int, hemenCikma: float, cokSayfa: int, ortSure: int, tekil: int}
     */
    public static function ziyaretOzeti(string $bas, string $bit, array $kovalar = [0], ?Database $db = null, ?string $basKadar = null, ?int $simdi = null): array
    {
        $db ??= Database::instance();
        [$w, $a] = self::ziyaretKosul($bas, $bit, $kovalar, $basKadar);
        $r = $db->fetch('SELECT COUNT(*) n, COALESCE(SUM(goruntuleme), 0) g, COALESCE(SUM(CASE WHEN goruntuleme = 1 THEN 1 ELSE 0 END), 0) tek,'
            . ' COALESCE(SUM(CASE WHEN goruntuleme > 1 THEN 1 ELSE 0 END), 0) cok, COALESCE(SUM(CASE WHEN goruntuleme > 1 THEN ' . Depo::sureIfadesi($db)
            . ' ELSE 0 END), 0) sure' . $w, $a) ?: [];
        // Tekil kişi ziyaret tablosundan değil, bütün ekranlarla aynı tanımdan (Rapor::tekil; ziyaretler.kimlik 30 gün sonra boşalır)
        $r['tekil'] = self::tekil($bas, $bit, $kovalar, $db, $basKadar, $simdi);
        $n = (int) ($r['n'] ?? 0);
        $cok = (int) ($r['cok'] ?? 0);
        return ['ziyaret' => $n, 'goruntuleme' => (int) ($r['g'] ?? 0), 'sayfaZiyaret' => $n > 0 ? round((int) $r['g'] / $n, 2) : 0.0,
            'tekSayfa' => (int) ($r['tek'] ?? 0), 'hemenCikma' => $n > 0 ? round((int) $r['tek'] / $n, 4) : 0.0, 'cokSayfa' => $cok,
            'ortSure' => $cok > 0 ? (int) round((int) $r['sure'] / $cok) : 0, 'tekil' => (int) ($r['tekil'] ?? 0)];
    }

    /**
     * Günlük ziyaret serisi (grafik): gün => [ziyaret, görüntüleme, tek sayfalık].
     * @param list<int> $kovalar
     * @return array<string, array{0: int, 1: int, 2: int}>
     */
    public static function gunlukZiyaret(string $bas, string $bit, array $kovalar = [0], ?Database $db = null): array
    {
        $db ??= Database::instance();
        [$w, $a] = self::ziyaretKosul($bas, $bit, $kovalar);
        $out = [];
        for ($g = $bas; $g <= $bit; $g = date('Y-m-d', strtotime($g . ' +1 day'))) {
            $out[$g] = [0, 0, 0];
        }
        foreach ($db->fetchAll('SELECT gun, COUNT(*) n, SUM(goruntuleme) g, SUM(CASE WHEN goruntuleme = 1 THEN 1 ELSE 0 END) tek' . $w . ' GROUP BY gun', $a) as $r) {
            $out[substr((string) $r['gun'], 0, 10)] = [(int) $r['n'], (int) $r['g'], (int) $r['tek']];
        }
        return $out;
    }

    /**
     * Saatlik ziyaret serisi (ziyaretin başladığı saate göre): 'Y-m-d HH' => ziyaret sayısı (yalnız ziyaret olan saatler).
     * @param list<int> $kovalar
     * @return array<string, int>
     */
    public static function saatlikZiyaret(string $bas, string $bit, array $kovalar = [0], ?Database $db = null): array
    {
        $db ??= Database::instance();
        [$w, $a] = self::ziyaretKosul($bas, $bit, $kovalar);
        $out = [];
        foreach ($db->fetchAll('SELECT SUBSTR(bas, 1, 13) s, COUNT(*) n' . $w . ' GROUP BY s', $a) as $r) {
            $out[str_replace('T', ' ', (string) $r['s'])] = (int) $r['n'];
        }
        ksort($out);
        return $out;
    }

    /**
     * En çok görüntülenen araçlar (/araclar/{slug} ve alt yolları; aracın kendi gömme sayfası /gom/{slug} ayrı sütunda). Tamamlanmış günler
     * günlük toplamdan (ziyaretci_gunluk, boyut 'sayfa'), bugün ayrıntıdan. g = görüntüleme; z = aracın en çok görüntülenen yolundaki günlük
     * tekil toplamı (alt yollar arasında kişi tekrar sayılmasın diye toplama değil en büyüğe bakılır: alt sınır). Ad tools tablosundan.
     * @param list<int> $kovalar
     * @return list<array{slug: string, ad: string, g: int, z: int, gomme: int}>
     */
    public static function araclar(string $bas, string $bit, array $kovalar = [0], int $limit = 10, ?Database $db = null, ?int $simdi = null): array
    {
        $db ??= Database::instance();
        $simdi ??= time();
        $kovalar = self::kovalar($kovalar);
        $bugun = date('Y-m-d', $simdi);
        $yollar = []; // yol => [g, z]
        $ekle = static function (string $yol, int $g, int $z) use (&$yollar): void {
            $yollar[$yol][0] = ($yollar[$yol][0] ?? 0) + $g;
            $yollar[$yol][1] = ($yollar[$yol][1] ?? 0) + $z;
        };
        $kovaIn = implode(',', array_fill(0, count($kovalar), '?'));
        $kapali = min($bit, date('Y-m-d', strtotime($bugun . ' -1 day')));
        if ($bas <= $kapali) {
            foreach ($db->fetchAll('SELECT deger, SUM(goruntuleme) g, SUM(ziyaretci) z FROM ' . Depo::GUNLUK . " WHERE gun >= ? AND gun <= ? AND boyut = 'sayfa'"
                . " AND (deger LIKE '/araclar/%' OR deger LIKE '/gom/%') AND bot IN ({$kovaIn}) GROUP BY deger", array_merge([$bas, $kapali], $kovalar)) as $r) {
                $ekle((string) $r['deger'], (int) $r['g'], (int) $r['z']);
            }
        }
        if ($bas <= $bugun && $bit >= $bugun) {
            foreach ($db->fetchAll('SELECT yol, COUNT(*) g, COUNT(DISTINCT ziyaretci) z FROM ' . Depo::TABLO . ' WHERE zaman >= ? AND zaman < ? AND ' . Depo::GORUNTULEME
                . " AND (yol LIKE '/araclar/%' OR yol LIKE '/gom/%') AND " . Depo::KOVA . " IN ({$kovaIn}) GROUP BY yol",
                array_merge([$bugun . ' 00:00:00', date('Y-m-d', strtotime($bugun . ' +1 day')) . ' 00:00:00'], $kovalar)) as $r) {
                $ekle((string) $r['yol'], (int) $r['g'], (int) $r['z']);
            }
        }
        $arac = [];
        foreach ($yollar as $yol => [$g, $z]) {
            if (!preg_match('#^/(araclar|gom)/([^/?\#]+)#u', (string) $yol, $m)) {
                continue;
            }
            $a = &$arac[$m[2]];
            $a ??= ['slug' => $m[2], 'ad' => '', 'g' => 0, 'z' => 0, 'gomme' => 0];
            if ($m[1] === 'gom') {
                $a['gomme'] += $g;
            } else {
                $a['g'] += $g;
                $a['z'] = max($a['z'], $z);
            }
            unset($a);
        }
        $arac = array_filter($arac, static fn (array $a): bool => $a['g'] + $a['gomme'] > 0);
        usort($arac, static fn (array $x, array $y): int => [$y['g'] + $y['gomme'], $x['slug']] <=> [$x['g'] + $x['gomme'], $y['slug']]);
        $arac = array_slice($arac, 0, max(1, min(100, $limit)));
        $adlar = self::aracAdlari(array_column($arac, 'slug'), $db);
        foreach ($arac as &$a) {
            $a['ad'] = $adlar[$a['slug']] ?? '';
        }
        unset($a);
        return $arac;
    }

    /**
     * Araç slug'larının adları (tools.name): slug => ad. Tablo okunamazsa boş (ekran slug'ı gösterir).
     * @param list<string> $sluglar
     * @return array<string, string>
     */
    public static function aracAdlari(array $sluglar, ?Database $db = null): array
    {
        $sluglar = array_values(array_unique(array_filter(array_map('strval', $sluglar), static fn (string $s): bool => $s !== '')));
        if (!$sluglar) {
            return [];
        }
        $db ??= Database::instance();
        $out = [];
        try {
            foreach (array_chunk($sluglar, 200) as $parca) {
                foreach ($db->fetchAll('SELECT slug, name FROM tools WHERE slug IN (' . implode(',', array_fill(0, count($parca), '?')) . ')', $parca) as $r) {
                    $out[(string) $r['slug']] = (string) $r['name'];
                }
            }
        } catch (\Throwable) {
            return [];
        }
        return $out;
    }

    /**
     * Sayfa yolunun okunur adı: "/" → Ana sayfa, /araclar/{slug} → aracın adı ($adlar, aracAdlari), /gom/{slug} → "<ad> (gömme)"; yoksa "".
     * @param array<string, string> $adlar
     */
    public static function sayfaAdi(string $yol, array $adlar): string
    {
        if ($yol === '/') {
            return 'Ana sayfa';
        }
        if (preg_match('#^/(araclar|gom)/([^/?\#]+)/?$#u', $yol, $m) && isset($adlar[$m[2]])) {
            return $adlar[$m[2]] . ($m[1] === 'gom' ? ' (gömme)' : '');
        }
        return '';
    }

    /**
     * Kayıtlı yol panelde BAĞLANTI olarak verilebilir mi? (denetim m7) Yol ziyaretçinin yazdığı adrestir: "/%5Cornek.com" kayıtta
     * "/\\ornek.com" olur ve tarayıcı "/\\" dizisini "//" sayıp dış siteye gider; sekme/satır sonu gibi denetim karakterleri de
     * tarayıcıda atılır ("/\t/ornek.com" → "//ornek.com"). Yalnız tek "/" ile başlayan, "\\", "//", boşluk ve denetim karakteri
     * içermeyen yol bağlanır; gerisi düz metin gösterilir.
     */
    public static function guvenliYol(string $yol): bool
    {
        return preg_match('#^/(?![/\\\\])[^\\\\\x00-\x20\x7f]*$#u', $yol) === 1 && !str_contains($yol, '//');
    }

    /** Güvenli yolun site içi adresi (path()) ya da güvenli değilse '' (ekran düz metin gösterir). */
    public static function yolUrl(string $yol): string
    {
        return self::guvenliYol($yol) ? path($yol) : '';
    }

    /**
     * Yol için HTML: güvenliyse yeni sekmede açılan site içi bağlantı, değilse düz metin (ikisi de e() ile kaçışlı).
     * $metin verilmezse yolun kendisi yazılır.
     */
    public static function yolHtml(string $yol, ?string $metin = null): string
    {
        $m = e($metin ?? $yol);
        $u = self::yolUrl($yol);
        return $u !== '' ? '<a href="' . e($u) . '" target="_blank" rel="noopener noreferrer">' . $m . '</a>' : '<span class="zy-yol-metin">' . $m . '</span>';
    }

    /** Yol listesindeki araç slug'ları (sayfaAdi için). @param list<string> $yollar @return list<string> */
    public static function yolSluglari(array $yollar): array
    {
        $out = [];
        foreach ($yollar as $y) {
            if (preg_match('#^/(?:araclar|gom)/([^/?\#]+)#u', (string) $y, $m)) {
                $out[] = $m[1];
            }
        }
        return array_values(array_unique($out));
    }

    /**
     * Giriş sayfaları: yol, ziyaret, hemen çıkan ziyaret, hemen çıkma oranı. @param list<int> $kovalar
     * @return list<array{yol: string, ziyaret: int, hemenCikan: int, hemenCikma: float}>
     */
    public static function girisSayfalari(string $bas, string $bit, array $kovalar = [0], int $limit = 25, ?Database $db = null): array
    {
        return self::sayfaListesi('giris_yol', $bas, $bit, $kovalar, $limit, $db);
    }

    /** Çıkış sayfaları (son görüntülenen sayfa): yol, ziyaret, tek sayfalık ziyaret. @param list<int> $kovalar */
    public static function cikisSayfalari(string $bas, string $bit, array $kovalar = [0], int $limit = 25, ?Database $db = null): array
    {
        return self::sayfaListesi('cikis_yol', $bas, $bit, $kovalar, $limit, $db);
    }

    private static function sayfaListesi(string $sutun, string $bas, string $bit, array $kovalar, int $limit, ?Database $db): array
    {
        $db ??= Database::instance();
        $sutun = $sutun === 'cikis_yol' ? 'cikis_yol' : 'giris_yol';
        [$w, $a] = self::ziyaretKosul($bas, $bit, $kovalar);
        $out = [];
        foreach ($db->fetchAll("SELECT {$sutun} y, COUNT(*) n, SUM(CASE WHEN goruntuleme = 1 THEN 1 ELSE 0 END) tek" . $w
            . " GROUP BY {$sutun} ORDER BY n DESC, {$sutun} LIMIT " . max(1, min(200, $limit)), $a) as $r) {
            $out[] = ['yol' => (string) $r['y'], 'ziyaret' => (int) $r['n'], 'hemenCikan' => (int) $r['tek'], 'hemenCikma' => round((int) $r['tek'] / max(1, (int) $r['n']), 4)];
        }
        return $out;
    }

    /**
     * Kanallar (Cozumleyici::KANALLAR): kanal, ziyaret, görüntüleme, sayfa/ziyaret, hemen çıkma oranı; en çok ziyaretten aza.
     * @param list<int> $kovalar
     * @return list<array{kanal: string, ziyaret: int, goruntuleme: int, sayfaZiyaret: float, hemenCikma: float}>
     */
    public static function kanallar(string $bas, string $bit, array $kovalar = [0], ?Database $db = null): array
    {
        $db ??= Database::instance();
        [$w, $a] = self::ziyaretKosul($bas, $bit, $kovalar);
        $out = [];
        foreach ($db->fetchAll('SELECT kanal, COUNT(*) n, SUM(goruntuleme) g, SUM(CASE WHEN goruntuleme = 1 THEN 1 ELSE 0 END) tek' . $w . ' GROUP BY kanal ORDER BY n DESC, kanal', $a) as $r) {
            $n = (int) $r['n'];
            $out[] = ['kanal' => (string) $r['kanal'], 'ziyaret' => $n, 'goruntuleme' => (int) $r['g'], 'sayfaZiyaret' => round((int) $r['g'] / max(1, $n), 2),
                'hemenCikma' => round((int) $r['tek'] / max(1, $n), 4)];
        }
        return $out;
    }

    /**
     * Kova başına ziyaret sayısı (süzgeç düğmelerinde "şüpheli N, iç M" göstermek için): kova => ziyaret.
     * @return array<int, int>
     */
    public static function kovaZiyaretleri(string $bas, string $bit, ?Database $db = null): array
    {
        $db ??= Database::instance();
        $out = array_fill(0, Depo::KOVA_SAYISI, 0);
        foreach ($db->fetchAll('SELECT ' . self::ziyaretKova() . ' b, COUNT(*) n FROM ' . Depo::ZIYARET . ' WHERE gun >= ? AND gun <= ? AND goruntuleme > 0 GROUP BY b', [$bas, $bit]) as $r) {
            $out[(int) $r['b']] = (int) $r['n'];
        }
        return $out;
    }

    /**
     * Tek ziyaretçinin oturum yolu (günlük özet) — sayfa sırası ve sayfada kalma süresi (bir sonraki isteğe kadar; 30 dk'dan uzunsa
     * yeni oturum sayılır, süre boş). @return list<array>
     */
    public static function ziyaretci(string $z, ?Database $db = null): array
    {
        $db ??= Database::instance();
        if (!preg_match('/^[0-9a-f]{16}$/', $z)) {
            return [];
        }
        $rows = $db->fetchAll('SELECT zaman, ip, yontem, yol, durum, cihaz, tarayici, os, bot, ulke, bolge, sehir, kaynak, motor, ua, ziyaret_id, kanal, ic_onceki, sinif, bot_puan, ic FROM ' . Depo::TABLO
            . ' WHERE ziyaretci = ? ORDER BY zaman, id LIMIT 1000', [$z]);
        foreach (self::kuyrukSatirlari(time() - 600) as $r) {
            if ($r['ziyaretci'] === $z) {
                $rows[] = $r;
            }
        }
        usort($rows, static fn ($a, $b) => strcmp((string) $a['zaman'], (string) $b['zaman']));
        $n = count($rows);
        for ($i = 0; $i < $n; $i++) {
            $sonraki = $i + 1 < $n ? strtotime((string) $rows[$i + 1]['zaman']) - strtotime((string) $rows[$i]['zaman']) : null;
            $rows[$i]['sure'] = $sonraki !== null && $sonraki <= 1800 ? $sonraki : null;
            // Ziyaret sınırı: kayıtlı ziyaret kimliği (Oturum: 30 dk, dış kaynak, iç Referer bağlama); aktarılmamış satırda 30 dk kuralı
            $zid = (int) ($rows[$i]['ziyaret_id'] ?? 0);
            $onceki = $i > 0 ? (int) ($rows[$i - 1]['ziyaret_id'] ?? 0) : 0;
            $rows[$i]['yeniOturum'] = $i === 0 || ($zid > 0 && $onceki > 0 ? $zid !== $onceki
                : strtotime((string) $rows[$i]['zaman']) - strtotime((string) $rows[$i - 1]['zaman']) > 1800);
        }
        return $rows;
    }

    /** Bir IP'nin istekleri (yeniden eskiye, en çok 500) ve özeti. */
    public static function ip(string $ip, ?Database $db = null): array
    {
        $db ??= Database::instance();
        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return ['rows' => [], 'ozet' => null];
        }
        $rows = $db->fetchAll('SELECT zaman, ziyaretci, yontem, yol, durum, cihaz, tarayici, os, bot, ulke, sehir, kaynak, motor FROM ' . Depo::TABLO
            . ' WHERE ip = ? ORDER BY zaman DESC, id DESC LIMIT 500', [$ip]);
        $ozet = $db->fetch('SELECT COUNT(*) g, COUNT(DISTINCT ziyaretci) z, MIN(zaman) ilk, MAX(zaman) son, SUM(CASE WHEN durum = 404 THEN 1 ELSE 0 END) n404,'
            . ' SUM(CASE WHEN durum = 429 THEN 1 ELSE 0 END) n429 FROM ' . Depo::TABLO . ' WHERE ip = ?', [$ip]);
        return ['rows' => $rows, 'ozet' => $ozet];
    }

    /** Bot ve güvenlik görünümü: son $saat saat. */
    public static function guvenlik(int $saat, ?Database $db = null, ?int $simdi = null): array
    {
        $db ??= Database::instance();
        $simdi ??= time();
        $a = [date('Y-m-d H:i:s', $simdi - $saat * 3600)];
        $t = Depo::TABLO;
        $say = "COUNT(*) g, SUM(CASE WHEN durum = 404 THEN 1 ELSE 0 END) n404, SUM(CASE WHEN durum = 429 THEN 1 ELSE 0 END) n429, MAX(bot) bot, MAX(ulke) ulke, COUNT(DISTINCT yol) yollar, MAX(zaman) son";
        return [
            'botlar' => $db->fetchAll("SELECT bot, COUNT(*) g, COUNT(DISTINCT ip) ipler, MAX(zaman) son FROM {$t} WHERE zaman >= ? AND bot <> '' GROUP BY bot ORDER BY g DESC LIMIT 50", $a),
            'toplam' => $db->fetch("SELECT COUNT(*) g, SUM(CASE WHEN bot <> '' OR (sinif = 'b' AND ic = 0) THEN 1 ELSE 0 END) bot, SUM(CASE WHEN durum = 404 THEN 1 ELSE 0 END) n404,"
                . " SUM(CASE WHEN durum = 429 THEN 1 ELSE 0 END) n429, COUNT(DISTINCT ip) ipler FROM {$t} WHERE zaman >= ?", $a),
            'ipler' => $db->fetchAll("SELECT ip, {$say} FROM {$t} WHERE zaman >= ? GROUP BY ip ORDER BY g DESC LIMIT 50", $a),
            'avcilar' => $db->fetchAll("SELECT ip, {$say} FROM {$t} WHERE zaman >= ? GROUP BY ip HAVING SUM(CASE WHEN durum = 404 THEN 1 ELSE 0 END) >= 5 ORDER BY n404 DESC LIMIT 50", $a),
            'yollar404' => $db->fetchAll("SELECT yol, COUNT(*) g, COUNT(DISTINCT ip) ipler FROM {$t} WHERE zaman >= ? AND durum = 404 GROUP BY yol ORDER BY g DESC LIMIT 30", $a),
            'sinir' => $db->fetchAll("SELECT ip, {$say} FROM {$t} WHERE zaman >= ? GROUP BY ip HAVING SUM(CASE WHEN durum = 429 THEN 1 ELSE 0 END) > 0 ORDER BY n429 DESC LIMIT 50", $a),
            // Davranış: tarayıcı gibi görünen (bot adı yok) ama bir dakikada ŞUPHE_DAKIKA+ istek atan IP'ler
            'supheli' => $db->fetchAll("SELECT ip, MAX(c) tepe, SUM(c) g, MAX(dk) son FROM (SELECT ip, SUBSTR(zaman, 1, 16) dk, COUNT(*) c FROM {$t}"
                . " WHERE zaman >= ? AND bot = '' GROUP BY ip, SUBSTR(zaman, 1, 16)) x GROUP BY ip HAVING MAX(c) >= " . self::SUPHE_DAKIKA . ' ORDER BY tepe DESC LIMIT 50', $a),
            'asanlar' => self::asanlar($db, $a[0]),
            // Bot puanı (BotPuani): adı olmayan, davranışla şüpheli ya da bot sınıflanan kimlik-günler
            'puanlilar' => $db->fetchAll("SELECT ziyaretci, MAX(ip) ip, MAX(ulke) ulke, MAX(sinif) sinif, MAX(bot_puan) puan, COUNT(*) g,"
                . " SUM(CASE WHEN durum = 404 THEN 1 ELSE 0 END) n404, MAX(zaman) son FROM {$t} WHERE zaman >= ? AND bot = '' AND sinif IN ('s', 'b') AND ic = 0"
                . ' GROUP BY ziyaretci ORDER BY puan DESC, g DESC LIMIT 50', $a),
        ];
    }

    /**
     * IP başına kayıt sınırını (Depo::IP_DAKIKA_SINIR / IP_GUNLUK_SINIR) aşan IP'ler: aşan istekler ayrıntıya yazılmadı, yalnız sayıldı.
     * @return list<array{ip: string, adet: int, tepe: int, son: string}>
     */
    public static function asanlar(Database $db, string $bas): array
    {
        try {
            return $db->fetchAll('SELECT ip, SUM(adet) adet, MAX(tepe) tepe, MAX(son) son FROM ' . Depo::ASIM
                . ' WHERE son >= ? GROUP BY ip ORDER BY adet DESC LIMIT 50', [$bas]);
        } catch (\Throwable) {
            return []; // tablo yok (migration 0077 uygulanmadı)
        }
    }

    /** Bir dakikada bu kadar ve üstü sayfa isteği atan "insan" görünümlü IP şüpheli sayılır. */
    public const SUPHE_DAKIKA = 30;
}
