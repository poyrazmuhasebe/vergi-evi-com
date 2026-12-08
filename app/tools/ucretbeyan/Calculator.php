<?php
declare(strict_types=1);

namespace App\Tools\Ucretbeyan;

use App\Core\Num;
use App\Core\Tax;
use App\Tools\Maas\Formulden;

/**
 * Ücret geliri beyan kontrolü (GVK md. 86/1-b, md. 103).
 *
 * Tevkif yoluyla vergilendirilmiş ücretlerde yıllık beyan gerekir, eğer:
 *  - tek işveren: ücret toplamı > tarifenin 4. gelir dilimi tutarı;
 *  - birden fazla işveren: birinci dışındaki işverenlerden alınanların toplamı > 2. gelir dilimi tutarı
 *    veya birinci dahil toplam > 4. gelir dilimi tutarı.
 * Karşılaştırma vergi matrahı (gayrisafi − SGK/işsizlik primi vb. GVK 63 indirimleri − engellilik indirimi) üzerinden yapılır
 * (GİB Ücret Geliri Elde Edenler İçin Vergi Rehberi, Şubat 2026, yayın no 586, 4.2.2). Birinci işveren mükellefçe serbestçe seçilir.
 * Beyannamede asgari ücret istisnası ayrıca uygulanmaz; ücret toplamına ücret tarifesi uygulanır ve yıl içinde
 * istisna ÖNCESİ hesaplanan vergiler mahsup edilir (GVGT Seri No 319 md. 9/1; aynı rehber 4.3.4).
 * Sınırlar Tax::tariff('ucret') içindeki 2. ve 4. dilim üst sınırlarıdır (yeni parametre yok).
 * İstemci karşılığı: assets/js/tools/ucretbeyan.js (birebir aynı hesap ve hata metinleri). Yayındaki formül (formul.json) varsa hesapla() onunla.
 */
final class Calculator
{
    public const AZAMI = 10;

    /** Formda JS kapalıyken gösterilen en az satır sayısı. */
    public const BOS_SATIR = 3;

    /**
     * 2. ve 4. gelir dilimi üst sınırları (ücret tarifesi).
     * @param array<int, array{0:?float,1:float}>|null $tarife
     * @return array{s2: float, s4: float}
     */
    public static function sinirlar(?array $tarife = null): array
    {
        $t = $tarife ?? Tax::tariff('ucret');
        if (!isset($t[1][0], $t[3][0])) {
            throw new \InvalidArgumentException('Gelir vergisi tarifesinin dilim sınırları eksik olduğu için beyan sınırı kontrol edilemedi; Hata bildirin bağlantısından haber verin.');
        }
        return ['s2' => (float) $t[1][0], 's4' => (float) $t[3][0]];
    }

    /**
     * Form satırlarını doğrular. Tamamen boş satırlar atlanır.
     * @param string[] $matrahlar
     * @param string[] $vergiler
     * @return array<int, array{no: int, matrah: float, vergi: float}>
     */
    public static function satirlar(array $matrahlar, array $vergiler): array
    {
        $n = max(count($matrahlar), count($vergiler));
        if ($n > self::AZAMI) {
            throw new \InvalidArgumentException('En fazla ' . self::AZAMI . ' işveren girilebilir.');
        }
        $out = [];
        for ($i = 0; $i < $n; $i++) {
            $m = trim((string) ($matrahlar[$i] ?? ''));
            $v = trim((string) ($vergiler[$i] ?? ''));
            $no = $i + 1;
            if ($m === '' && $v === '') {
                continue;
            }
            if ($m === '') {
                throw new \InvalidArgumentException("{$no}. işveren: matrah eksik.");
            }
            $mn = Num::parse($m);
            if (!Num::valid($mn, 0.01)) {
                throw new \InvalidArgumentException("{$no}. işveren: matrahı 0'dan büyük, rakam ve ondalık için virgülle girin (ör. 850.000,00).");
            }
            $vn = $v === '' ? 0.0 : Num::parse($v);
            if (!Num::valid($vn)) {
                throw new \InvalidArgumentException("{$no}. işveren: vergiyi rakam ve ondalık için virgülle girin (ör. 150.000,00).");
            }
            if ($vn > $mn) {
                throw new \InvalidArgumentException("{$no}. işveren: vergi matrahtan büyük olamaz.");
            }
            $out[] = ['no' => $no, 'matrah' => $mn, 'vergi' => $vn];
        }
        if (!$out) {
            throw new \InvalidArgumentException('En az bir işverenin yıllık matrahını girin.');
        }
        return $out;
    }

    /**
     * @param array<int, array{no: int, matrah: float, vergi: float}> $liste satirlar() çıktısı
     * @param int|null $birinci birinci işverenin form sıra numarası (1'den); null = en yüksek matrahlı işveren
     * @param array<int, array{0:?float,1:float}>|null $tarife null = Tax::tariff('ucret')
     * @return array{tek: bool, birinci: int, enYuksek: int, toplam: float, diger: float, s2: float, s4: float,
     *   asim2: bool, asim4: bool, beyan: bool, gerekce: string[], vergi: float, mahsup: float, fark: float,
     *   enYuksekleBeyan: ?bool, rows: array<int, array{no: int, matrah: float, vergi: float, birinci: bool}>}
     */
    public static function hesapla(array $liste, ?int $birinci = null, ?array $tarife = null): array
    {
        // Yayındaki formül (app/tools/ucretbeyan/formul.json) varsa sınır denetimi ve hesap onunla; yoksa / bozuksa aşağıdaki kod (yedek).
        $f = self::formul($liste, $birinci, $tarife);
        if ($f !== null) {
            return $f;
        }
        ['s2' => $s2, 's4' => $s4] = self::sinirlar($tarife);
        $enYuksek = $liste[0]['no'];
        $max = $liste[0]['matrah'];
        foreach ($liste as $r) {
            if ($r['matrah'] > $max) {
                $max = $r['matrah'];
                $enYuksek = $r['no'];
            }
        }
        if ($birinci !== null && !in_array($birinci, array_column($liste, 'no'), true)) {
            throw new \InvalidArgumentException('Birinci işveren olarak matrahı girilmiş bir satır seçin.');
        }
        $b = $birinci ?? $enYuksek;
        $toplam = 0.0;
        $mahsup = 0.0;
        $rows = [];
        foreach ($liste as $r) {
            $toplam += $r['matrah'];
            $mahsup += $r['vergi'];
            $rows[] = $r + ['birinci' => $r['no'] === $b];
        }
        $tek = count($liste) === 1;
        $digerHesap = static function (int $bir) use ($liste): float {
            $s = 0.0;
            foreach ($liste as $r) {
                if ($r['no'] !== $bir) {
                    $s += $r['matrah'];
                }
            }
            return $s;
        };
        $diger = $tek ? 0.0 : $digerHesap($b);
        $asim2 = !$tek && $diger > $s2;
        $asim4 = $toplam > $s4;
        $beyan = $asim2 || $asim4;
        $gerekce = self::gerekce($tek, $toplam, $diger, $s2, $s4, $asim2, $asim4);
        // Birinci işveren en yüksek matrahlı işveren seçilmediyse, en yüksek seçildiğinde sonuç değişir mi?
        $enYuksekleBeyan = null;
        if (!$tek && $b !== $enYuksek) {
            $enYuksekleBeyan = $digerHesap($enYuksek) > $s2 || $asim4;
        }
        $vergi = self::tarifeVergisi($toplam, $tarife);
        return [
            'tek' => $tek, 'birinci' => $b, 'enYuksek' => $enYuksek, 'toplam' => $toplam, 'diger' => $diger,
            's2' => $s2, 's4' => $s4, 'asim2' => $asim2, 'asim4' => $asim4, 'beyan' => $beyan, 'gerekce' => $gerekce,
            'vergi' => $vergi, 'mahsup' => $mahsup, 'fark' => $vergi - $mahsup, 'enYuksekleBeyan' => $enYuksekleBeyan, 'rows' => $rows,
        ];
    }

    /** Kararın gerekçe cümleleri (JS: ucretbeyan.js aynı metinler). @return string[] */
    private static function gerekce(bool $tek, float $toplam, float $diger, float $s2, float $s4, bool $asim2, bool $asim4): array
    {
        $gerekce = [];
        if ($tek) {
            $gerekce[] = $asim4
                ? sprintf('Tek işverenden alınan ücret matrahı %s TL, 4. gelir dilimi tutarı olan %s TL\'yi aşıyor.', Num::tl($toplam), Num::tl($s4, 0))
                : sprintf('Tek işverenden alınan ücret matrahı %s TL, 4. gelir dilimi tutarı olan %s TL\'yi aşmıyor.', Num::tl($toplam), Num::tl($s4, 0));
        } else {
            $gerekce[] = sprintf('Birinci işveren dışındakilerden alınan ücret matrahı %s TL; 2. gelir dilimi tutarı olan %s TL\'yi %s.',
                Num::tl($diger), Num::tl($s2, 0), $asim2 ? 'aşıyor' : 'aşmıyor');
            $gerekce[] = sprintf('Birinci işveren dahil toplam ücret matrahı %s TL; 4. gelir dilimi tutarı olan %s TL\'yi %s.',
                Num::tl($toplam), Num::tl($s4, 0), $asim4 ? 'aşıyor' : 'aşmıyor');
        }
        return $gerekce;
    }

    /**
     * Formül yolu: yayındaki tanım varsa hesapla() ile aynı dizi, yoksa null. Formül param.gv_tarife_ucret'i kullanır; tarife verilmişse ve
     * yürürlükteki ücret tarifesinden farklıysa (yalnız testler) koddaki hesap çalışır. Gerekçe metinleri ve satırlar kodda üretilir.
     * @throws \InvalidArgumentException doğrulama
     */
    private static function formul(array $liste, ?int $birinci, ?array $tarife): ?array
    {
        if ($liste === [] || count($liste) > 5000 || ($tarife !== null && $tarife != Tax::tariff('ucret'))) {
            return null;
        }
        $satir = array_map(static fn (array $r): array => ['no' => (float) $r['no'], 'matrah' => (float) $r['matrah'], 'vergi' => (float) $r['vergi']], $liste);
        $c = Formulden::cikti('ucretbeyan', ['isverenler' => $satir, 'birinci' => (float) ($birinci ?? 0), 'birinci_secili' => $birinci === null ? 0.0 : 1.0],
            ['birinci', 'enYuksek', 'toplam', 'diger', 's2', 's4', 'vergi', 'mahsup', 'fark'], [], ['tek', 'asim2', 'asim4', 'beyan', 'enYuksekleBeyan']);
        if ($c === null || !is_bool($c['tek']) || !is_bool($c['asim2']) || !is_bool($c['asim4']) || !is_bool($c['beyan'])
            || ($c['enYuksekleBeyan'] !== null && !is_bool($c['enYuksekleBeyan']))) {
            return null;
        }
        $b = (int) $c['birinci'];
        return [
            'tek' => $c['tek'], 'birinci' => $b, 'enYuksek' => (int) $c['enYuksek'], 'toplam' => $c['toplam'], 'diger' => $c['diger'], 's2' => $c['s2'], 's4' => $c['s4'],
            'asim2' => $c['asim2'], 'asim4' => $c['asim4'], 'beyan' => $c['beyan'],
            'gerekce' => self::gerekce($c['tek'], $c['toplam'], $c['diger'], $c['s2'], $c['s4'], $c['asim2'], $c['asim4']),
            'vergi' => $c['vergi'], 'mahsup' => $c['mahsup'], 'fark' => $c['fark'], 'enYuksekleBeyan' => $c['enYuksekleBeyan'],
            'rows' => array_map(static fn (array $r): array => $r + ['birinci' => $r['no'] === $b], $liste),
        ];
    }

    /** Ücret tarifesine göre vergi (Tax::incomeTax ile aynı; tarife verilirse onunla). */
    public static function tarifeVergisi(float $matrah, ?array $tarife = null): float
    {
        if ($tarife === null) {
            return Tax::incomeTax($matrah, 'ucret');
        }
        $tax = 0.0;
        $prev = 0.0;
        foreach ($tarife as [$limit, $rate]) {
            $upper = $limit === null ? $matrah : min($matrah, (float) $limit);
            if ($upper > $prev) {
                $tax += ($upper - $prev) * $rate / 100;
            }
            if ($limit === null || $matrah <= $limit) {
                break;
            }
            $prev = (float) $limit;
        }
        return $tax;
    }

    /**
     * Sorgu (POST gövdesi / paylaşılan bağlantı) okuma ve hesap.
     * @return array{satirlar: array<int, array{matrah: string, vergi: string}>, birinci: string, sonuc: ?array, hata: ?string, girdi: bool}
     */
    public static function sorgu(array $q): array
    {
        $arr = static function (mixed $v): array {
            if (!is_array($v)) {
                return [];
            }
            return array_map(static fn ($x) => is_string($x) ? trim($x) : '', array_slice(array_values($v), 0, self::AZAMI + 1));
        };
        $matrahlar = $arr($q['matrah'] ?? null);
        $vergiler = $arr($q['vergi'] ?? null);
        $birinciRaw = is_string($q['birinci'] ?? null) ? trim($q['birinci']) : '';
        // Gösterilecek satır: son dolu satır + bir boş satır (JS kapalıyken yeni işveren eklenebilsin), en az BOS_SATIR, en çok AZAMI.
        $dolu = 0;
        for ($i = max(count($matrahlar), count($vergiler)) - 1; $i >= 0; $i--) {
            if (($matrahlar[$i] ?? '') !== '' || ($vergiler[$i] ?? '') !== '') {
                $dolu = $i + 1;
                break;
            }
        }
        $n = min(self::AZAMI, max(self::BOS_SATIR, $dolu + 1));
        $satirlar = [];
        for ($i = 0; $i < $n; $i++) {
            $satirlar[] = ['matrah' => $matrahlar[$i] ?? '', 'vergi' => $vergiler[$i] ?? ''];
        }
        $sonuc = null;
        $hata = null;
        if (array_filter([...$matrahlar, ...$vergiler], static fn ($x) => $x !== '') !== []) {
            try {
                $liste = self::satirlar($matrahlar, $vergiler);
                $birinci = null;
                if ($birinciRaw !== '') {
                    if (!preg_match('/^\d{1,2}$/', $birinciRaw)) {
                        throw new \InvalidArgumentException('Birinci işveren olarak matrahı girilmiş bir satır seçin.');
                    }
                    $birinci = (int) $birinciRaw;
                }
                $sonuc = self::hesapla($liste, $birinci);
            } catch (\InvalidArgumentException $e) {
                $hata = $e->getMessage();
            }
        }
        return [
            'satirlar' => $satirlar,
            'birinci' => $birinciRaw,
            'sonuc' => $sonuc,
            'hata' => $hata,
            'girdi' => array_key_exists('matrah', $q),
        ];
    }
}
