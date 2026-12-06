<?php
declare(strict_types=1);

namespace App\Core\Pdf;

/**
 * Küçük A4 PDF yazıcı (harici kütüphane yok). Birim mm, sol üst köşe başlangıç, kenar 18 mm, otomatik sayfa sonu.
 * Ayrıntı ve tasarım kararları: docs/planlar/pdf-rapor/D1.md.
 *
 * Yazı tipi: Onest Regular/Bold (OFL), app/data/fonts/onest/ — TrueType CIDFontType2 + Identity-H olarak, kullanılan
 * gliflerle sınırlı alt küme biçiminde gömülür; ToUnicode CMap sayesinde metin kopyalanabilir/aranabilir.
 * Glifi olmayan karakter: önce Unicode ayrıştırması (ör. "ǅ" → "Dž"; intl varsa), olmazsa yazı tipinin "eksik glif" kutusu çizilir,
 * kopyalamada özgün karakter geri gelir. Uyarı üretilmez.
 *
 * Sayfa numarası "Sayfa X / Y": sayfa içerikleri bellekte tutulur, alt bilgi cikti() sırasında (toplam sayı bilinince) eklenir.
 * Değerler: int/float Türkçe biçimlenir (12.345 / 12.345,50 — float her zaman 2 ondalık); dizgi ('<5' gibi) olduğu gibi basılır. Grafiklerde sayısal olmayan
 * dizgi değer en küçük (açık renkli) çubukla gösterilir (çubuk grafikte kendi etiketiyle; sütun grafikte açıklama satırıyla).
 */
final class Belge
{
    public const SAYFA_GENISLIK = 210.0;
    public const SAYFA_YUKSEKLIK = 297.0;
    public const KENAR = 18.0;
    public const ICERIK_GENISLIK = self::SAYFA_GENISLIK - 2 * self::KENAR;
    private const ALT_SINIR = self::SAYFA_YUKSEKLIK - self::KENAR;   // içerik bu çizgiyi geçmez
    /** sutunGrafik 'otomatik' kipte bu sayıdan çok noktada sütun üstü etiketler kapanır (yalnız en yüksek sütun etiketlenir). */
    public const ETIKET_SINIRI = 31;
    private const PT = 72 / 25.4;                                    // 1 mm = 2,8346 pt

    // Site paleti (assets/css/main.css "Gece Mavisi ve Kum", açık tema) — baskı için beyaz zemin.
    public const RENK_METIN = [28, 35, 51];          // --ink-900
    public const RENK_SOLUK = [84, 92, 107];         // --ink-600
    public const RENK_ANA = [31, 59, 97];            // --navy-700
    public const RENK_ANA_KOYU = [20, 36, 58];       // --navy-900
    public const RENK_ANA_ACIK = [229, 235, 242];    // --navy-100
    public const RENK_ANA_SOLUK = [200, 210, 224];   // --navy-150
    public const RENK_VURGU = [176, 68, 42];         // --coral-700
    public const RENK_ZEMIN = [250, 245, 236];       // --sand-75
    public const RENK_CIZGI = [220, 210, 192];       // --sand-300
    public const RENK_CIZGI_KOYU = [126, 118, 101];  // --sand-600

    private const YAZI_DIZINI = __DIR__ . '/../../data/fonts/onest/';
    private const YAZILAR = ['F1' => 'Onest-Regular.ttf', 'F2' => 'Onest-Bold.ttf'];

    private string $baslikMetni;
    private \DateTimeImmutable $tarih;
    /** @var list<string> sayfa içerik akışları (sıkıştırılmamış) */
    private array $sayfalar = [];
    private float $y = self::KENAR;
    private ?string $altSol = null;

    /** @var array<string, YaziTipi> */
    private array $tipler = [];
    /** @var array<string, array<int, string>> yazı → CID → Unicode (ToUnicode) */
    private array $kullanilan = [];
    /** @var array<string, array<int, int>> yazı → glifi olmayan kod noktası → ayrılmış CID */
    private array $eksik = [];
    /** @var array<string, array<int, list<array{0:int,1:int,2:string}>>> yazı → kod noktası → [[cid, genişlik1000, unicode]] */
    private array $glifOnbellek = [];

    public function __construct(string $baslik, ?\DateTimeImmutable $tarih = null)
    {
        $this->baslikMetni = trim(self::temizle($baslik, false));
        $this->tarih = $tarih ?? new \DateTimeImmutable('now');
        foreach (self::YAZILAR as $k => $dosya) {
            $this->tipler[$k] = YaziTipi::yukle(self::YAZI_DIZINI . $dosya);
            $this->kullanilan[$k] = [];
            $this->eksik[$k] = [];
        }
    }

    // ------------------------------------------------------------------ Genel API

    public function baslik(string $s, int $seviye = 1): self
    {
        $seviye = max(1, min(3, $seviye));
        [$punto, $once, $sonra, $renk] = match ($seviye) {
            1 => [17.0, 7.0, 2.5, self::RENK_ANA],
            2 => [12.5, 6.0, 2.0, self::RENK_ANA_KOYU],
            default => [10.5, 4.0, 1.5, self::RENK_METIN],
        };
        $satirlar = $this->satirlaraBol(self::temizle($s, false), self::ICERIK_GENISLIK, $punto, true);
        if ($satirlar === [] || $satirlar === ['']) {
            return $this;
        }
        $lh = self::satirYuk($punto, 1.25);
        $cizgi = $seviye === 1 ? 2.6 : 0.0;
        $blok = count($satirlar) * $lh + $cizgi;
        // Başlık sayfa dibinde yalnız kalmasın: arkasından en az ~20 mm içerik sığmalı.
        $this->yer(($this->ustte() ? 0 : $once) + $blok + 20);
        if (!$this->ustte()) {
            $this->y += $once;
        }
        foreach ($satirlar as $satir) {
            $this->yaz(self::KENAR, $this->y + self::tabanOfset($punto, 1.25), $satir, $punto, true, $renk);
            $this->y += $lh;
        }
        if ($cizgi > 0) {
            $this->y += 0.8;
            $this->dolguDikdortgen(self::KENAR, $this->y, 14, 0.7, self::RENK_VURGU);
            $this->y += $cizgi - 0.8;
        }
        $this->y += $sonra;
        return $this;
    }

    /**
     * @param array{punto?:float|int, kalin?:bool, renk?:array<int,int>, hiza?:string, satirAraligi?:float, sonra?:float} $o
     */
    public function metin(string $s, array $o = []): self
    {
        $punto = self::sayiSecenek($o['punto'] ?? 10, 5, 40, 10);
        $kalin = (bool) ($o['kalin'] ?? false);
        $renk = self::renkSecenek($o['renk'] ?? null, self::RENK_METIN);
        $hiza = self::hizaSecenek($o['hiza'] ?? 'sol');
        $aralik = self::sayiSecenek($o['satirAraligi'] ?? 1.4, 1.0, 3.0, 1.4);
        $sonra = self::sayiSecenek($o['sonra'] ?? 2.0, 0, 50, 2.0);
        $s = self::temizle($s, true);
        if (trim($s) === '') {
            return $this;
        }
        $lh = self::satirYuk($punto, $aralik);
        foreach ($this->satirlaraBol($s, self::ICERIK_GENISLIK, $punto, $kalin) as $satir) {
            $this->yer($lh);
            if ($satir !== '') {
                $this->hizaliYaz(self::KENAR, self::ICERIK_GENISLIK, $this->y + self::tabanOfset($punto, $aralik), $satir, $punto, $kalin, $renk, $hiza);
            }
            $this->y += $lh;
        }
        $this->y += $sonra;
        return $this;
    }

    /**
     * KPI kutuları: satır başına en çok `enCokSutun` (varsayılan 4; 1–8) kutu, fazlası alt satıra geçer. Kutular dengeli dağıtılır
     * (5 → 3 + 2, 7 → 4 + 3, 9 → 3 + 3 + 3) ve tüm satırlarda aynı genişliktedir (sütunlar hizalı; eksik son satır sola yaslı).
     * Satır yüksekliği o satırın en uzun kutusuna göre; satırlar arasında sayfa bölünebilir, satır kendisi bölünmez.
     * @param list<array{etiket?:string, deger?:mixed, alt?:string|null}> $kutular
     * @param array<string, mixed> $o
     */
    public function kutular(array $kutular, array $o = []): self
    {
        $kutular = array_values(array_filter($kutular, 'is_array'));
        $n = count($kutular);
        if ($n === 0) {
            return $this;
        }
        $enCok = (int) self::sayiSecenek($o['enCokSutun'] ?? 4, 1, 8, 4);
        $satirSayisi = (int) ceil($n / $enCok);
        $boy = (int) ceil($n / $satirSayisi);   // satır başına kutu (dengeli)
        $bosluk = $boy > 4 ? 3.0 : 4.0;
        $w = (self::ICERIK_GENISLIK - $bosluk * ($boy - 1)) / $boy;
        $ic = 3.2;
        $iw = $w - 2 * $ic - 0.8;  // sol vurgu şeridi payı
        $pE = 7.5;
        $pA = 7.0;
        $lhE = self::satirYuk($pE, 1.3);
        $lhA = self::satirYuk($pA, 1.3);
        foreach (array_chunk($kutular, $boy) as $sira => $parca) {
            if ($sira > 0) {
                $this->y -= 5 - $bosluk;   // satırlar arası boşluk = kutular arası boşluk
            }
            $hazir = [];
            $h = 0.0;
            foreach ($parca as $k) {
                $etiket = $this->enCokSatir($this->satirlaraBol(self::temizle((string) ($k['etiket'] ?? ''), false), $iw, $pE, false), 2, $iw, $pE, false);
                $deger = self::bicimle($k['deger'] ?? '');
                $pD = 16.0;
                while ($pD > 9.0 && $this->genislik($deger, $pD, true) > $iw) {
                    $pD -= 0.5;
                }
                $deger = $this->kisalt($deger, $iw, $pD, true);
                $altMetin = self::temizle((string) ($k['alt'] ?? ''), false);
                $alt = trim($altMetin) === '' ? [] : $this->enCokSatir($this->satirlaraBol($altMetin, $iw, $pA, false), 2, $iw, $pA, false);
                $kh = $ic + count($etiket) * $lhE + 1.2 + self::satirYuk(16.0, 1.15) + ($alt ? 0.6 + count($alt) * $lhA : 0) + $ic;
                $h = max($h, $kh);
                $hazir[] = [$etiket, $deger, $pD, $alt];
            }
            $this->yer($h + 5);
            $x = self::KENAR;
            foreach ($hazir as [$etiket, $deger, $pD, $alt]) {
                $this->dikdortgen($x, $this->y, $w, $h, self::RENK_ZEMIN, self::RENK_CIZGI, 0.25);
                $this->dolguDikdortgen($x, $this->y, 0.8, $h, self::RENK_ANA);
                $tx = $x + 0.8 + $ic;
                $yy = $this->y + $ic;
                foreach ($etiket as $s) {
                    $this->yaz($tx, $yy + self::tabanOfset($pE, 1.3), $s, $pE, false, self::RENK_SOLUK);
                    $yy += $lhE;
                }
                $yy += 1.2;
                $dh = self::satirYuk(16.0, 1.15);
                // Değer satırı sabit yükseklikte; küçültülmüş punto aynı tabana oturur.
                $this->yaz($tx, $yy + self::tabanOfset(16.0, 1.15), $deger, $pD, true, self::RENK_ANA_KOYU);
                $yy += $dh;
                if ($alt) {
                    $yy += 0.6;
                    foreach ($alt as $s) {
                        $this->yaz($tx, $yy + self::tabanOfset($pA, 1.3), $s, $pA, false, self::RENK_SOLUK);
                        $yy += $lhA;
                    }
                }
                $x += $w + $bosluk;
            }
            $this->y += $h + 5;
        }
        return $this;
    }

    /**
     * Tablo. Sütun: ['baslik'=>string, 'oran'=>float (göreli genişlik), 'hiza'=>sol|orta|sag (verilmezse sayısal sütun sağa)].
     * Satır: hücre değerleri listesi. Seçenekler: punto (8.5), zebra (true), tasma ('kaydir' | 'kisalt'), enCokSatir (4; kaydırmada
     * hücre başına satır sınırı, aşan "…" ile biter), sonSatirKalin (false; toplam satırı), bos ('Gösterilecek veri yok.').
     * Sayfa bölünürse başlık satırı yeni sayfada tekrarlanır.
     * @param list<array{baslik?:string, oran?:float|int, hiza?:string}> $sutunlar
     * @param list<list<mixed>> $satirlar
     * @param array<string, mixed> $o
     */
    public function tablo(array $sutunlar, array $satirlar, array $o = []): self
    {
        $sutunlar = array_values(array_filter($sutunlar, 'is_array'));
        $n = count($sutunlar);
        if ($n === 0) {
            return $this;
        }
        $satirlar = array_values(array_map(static fn ($s) => is_array($s) ? array_values($s) : [$s], $satirlar));
        $punto = self::sayiSecenek($o['punto'] ?? 8.5, 5, 14, 8.5);
        $zebra = (bool) ($o['zebra'] ?? true);
        $kisaltma = ($o['tasma'] ?? 'kaydir') === 'kisalt';
        $enCok = (int) self::sayiSecenek($o['enCokSatir'] ?? 4, 1, 20, 4);
        $sonKalin = (bool) ($o['sonSatirKalin'] ?? false);

        $oranlar = [];
        foreach ($sutunlar as $s) {
            $oranlar[] = isset($s['oran']) && is_numeric($s['oran']) && (float) $s['oran'] > 0 ? (float) $s['oran'] : 1.0;
        }
        $toplam = array_sum($oranlar);
        $gen = array_map(static fn (float $r) => $r / $toplam * self::ICERIK_GENISLIK, $oranlar);
        $hizalar = [];
        foreach ($sutunlar as $i => $s) {
            if (isset($s['hiza'])) {
                $hizalar[$i] = self::hizaSecenek((string) $s['hiza']);
                continue;
            }
            $sayisal = $satirlar !== [];
            foreach ($satirlar as $r) {
                $v = $r[$i] ?? null;
                if ($v !== null && $v !== '' && !is_int($v) && !is_float($v) && !preg_match('/^[<>≤≥~]?\s*-?[\d.,]+\s*%?$/u', (string) $v)) {
                    $sayisal = false;
                    break;
                }
            }
            $hizalar[$i] = $sayisal ? 'sag' : 'sol';
        }
        $padX = 1.8;
        $padY = 1.35;
        $lh = self::satirYuk($punto, 1.3);
        $hucre = function (mixed $v, int $i, bool $kalin, int $sinir) use ($gen, $padX, $punto, $kisaltma): array {
            $w = $gen[$i] - 2 * $padX;
            $metin = self::temizle(self::bicimle($v), true);
            if ($kisaltma) {
                return [$this->kisalt(str_replace("\n", ' ', $metin), $w, $punto, $kalin)];
            }
            return $this->enCokSatir($this->satirlaraBol($metin, $w, $punto, $kalin), $sinir, $w, $punto, $kalin);
        };
        $basliklar = [];
        $basH = 0.0;
        foreach ($sutunlar as $i => $s) {
            $basliklar[$i] = $hucre($s['baslik'] ?? '', $i, true, 3);
            $basH = max($basH, count($basliklar[$i]) * $lh + 2 * $padY);
        }
        $basCiz = function () use ($basliklar, $basH, $gen, $hizalar, $padX, $padY, $punto, $lh): void {
            $this->dolguDikdortgen(self::KENAR, $this->y, self::ICERIK_GENISLIK, $basH, self::RENK_ANA_ACIK);
            $x = self::KENAR;
            foreach ($basliklar as $i => $satirlar) {
                $yy = $this->y + $padY;
                foreach ($satirlar as $s) {
                    $this->hizaliYaz($x + $padX, $gen[$i] - 2 * $padX, $yy + self::tabanOfset($punto, 1.3), $s, $punto, true, self::RENK_ANA_KOYU, $hizalar[$i]);
                    $yy += $lh;
                }
                $x += $gen[$i];
            }
            $this->cizgi(self::KENAR, $this->y + $basH, self::KENAR + self::ICERIK_GENISLIK, $this->y + $basH, self::RENK_ANA, 0.6);
            $this->y += $basH;
        };

        if ($satirlar === []) {
            $bos = self::temizle((string) ($o['bos'] ?? 'Gösterilecek veri yok.'), false);
            $rh = $lh + 2 * $padY;
            $this->yer($basH + $rh + 4);
            $basCiz();
            $this->yaz(self::KENAR + $padX, $this->y + $padY + self::tabanOfset($punto, 1.3), $this->kisalt($bos, self::ICERIK_GENISLIK - 2 * $padX, $punto, false), $punto, false, self::RENK_SOLUK);
            $this->y += $rh;
            $this->cizgi(self::KENAR, $this->y, self::KENAR + self::ICERIK_GENISLIK, $this->y, self::RENK_CIZGI, 0.3);
            $this->y += 4;
            return $this;
        }

        $son = count($satirlar) - 1;
        $ilk = true;
        foreach ($satirlar as $ri => $r) {
            $kalin = $sonKalin && $ri === $son;
            $hucreler = [];
            $rh = 0.0;
            for ($i = 0; $i < $n; $i++) {
                $hucreler[$i] = $hucre($r[$i] ?? '', $i, $kalin, $enCok);
                $rh = max($rh, count($hucreler[$i]) * $lh + 2 * $padY);
            }
            if ($ilk) {
                $this->yer($basH + $rh);
                $basCiz();
                $ilk = false;
            } elseif ($this->y + $rh > self::ALT_SINIR) {
                $this->sayfaAc();
                $basCiz();
            }
            if ($zebra && $ri % 2 === 1) {
                $this->dolguDikdortgen(self::KENAR, $this->y, self::ICERIK_GENISLIK, $rh, self::RENK_ZEMIN);
            }
            if ($kalin) {
                $this->cizgi(self::KENAR, $this->y, self::KENAR + self::ICERIK_GENISLIK, $this->y, self::RENK_CIZGI_KOYU, 0.5);
            }
            $x = self::KENAR;
            foreach ($hucreler as $i => $satirlarH) {
                $yy = $this->y + $padY;
                foreach ($satirlarH as $s) {
                    $this->hizaliYaz($x + $padX, $gen[$i] - 2 * $padX, $yy + self::tabanOfset($punto, 1.3), $s, $punto, $kalin, self::RENK_METIN, $hizalar[$i]);
                    $yy += $lh;
                }
                $x += $gen[$i];
            }
            $this->y += $rh;
            $this->cizgi(self::KENAR, $this->y, self::KENAR + self::ICERIK_GENISLIK, $this->y, self::RENK_CIZGI, 0.3);
        }
        $this->y += 4;
        return $this;
    }

    /**
     * Yatay çubuk grafik: [[etiket, değer], …]. Değer int/float → orantılı çubuk; sayısal olmayan dizgi ('<5') → en küçük
     * açık renkli çubuk + kendi etiketi; null → çubuk yok, "—".
     * Seçenekler: baslik, renk ([r,g,b]), etiketOrani (0.34), punto (8.5), bos ('Gösterilecek veri yok.').
     * @param list<array{0:mixed,1:mixed}> $veri
     * @param array<string, mixed> $o
     */
    public function cubukGrafik(array $veri, array $o = []): self
    {
        $punto = self::sayiSecenek($o['punto'] ?? 8.5, 6, 12, 8.5);
        $renk = self::renkSecenek($o['renk'] ?? null, self::RENK_ANA);
        $etiketOrani = self::sayiSecenek($o['etiketOrani'] ?? 0.34, 0.15, 0.6, 0.34);
        $baslik = self::temizle((string) ($o['baslik'] ?? ''), false);
        $satirlar = [];
        $enBuyuk = 0.0;
        foreach ($veri as $r) {
            if (!is_array($r)) {
                continue;
            }
            $r = array_values($r);
            $sayi = self::sayiMi($r[1] ?? null);
            if ($sayi !== null) {
                $enBuyuk = max($enBuyuk, $sayi);
            }
            $satirlar[] = [self::temizle(self::bicimle($r[0] ?? ''), false), $r[1] ?? null, $sayi];
        }
        $lhB = $baslik !== '' ? self::satirYuk(10, 1.3) + 1.5 : 0.0;
        $rh = 6.4;
        $bh = 4.2;
        if ($satirlar === []) {
            $bos = self::temizle((string) ($o['bos'] ?? 'Gösterilecek veri yok.'), false);
            $this->yer($lhB + 10);
            $this->grafikBasligi($baslik);
            $this->yaz(self::KENAR, $this->y + self::tabanOfset($punto, 1.3), $bos, $punto, false, self::RENK_SOLUK);
            $this->y += self::satirYuk($punto, 1.3) + 4;
            return $this;
        }
        $etiketW = self::ICERIK_GENISLIK * $etiketOrani;
        $degerW = 0.0;
        $degerMetin = [];
        foreach ($satirlar as $i => [, $ham]) {
            $degerMetin[$i] = $ham === null || $ham === '' ? '—' : self::temizle(self::bicimle($ham), false);
            $degerW = max($degerW, $this->genislik($degerMetin[$i], $punto, false));
        }
        $degerW = min($degerW + 2.5, self::ICERIK_GENISLIK * 0.25);
        $alanX = self::KENAR + $etiketW;
        $alanW = self::ICERIK_GENISLIK - $etiketW - $degerW;
        $olcek = $enBuyuk > 0 ? $alanW / $enBuyuk : 0.0;

        $this->yer($lhB + min(3, count($satirlar)) * $rh);
        $this->grafikBasligi($baslik);
        foreach ($satirlar as $i => [$etiket, $ham, $sayi]) {
            if ($this->y + $rh > self::ALT_SINIR) {
                $this->sayfaAc();
            }
            $taban = $this->y + ($rh - $bh) / 2;
            $metinTaban = $this->y + self::tabanOfset($punto, $rh / self::satirYuk($punto, 1.0));
            $this->yaz(self::KENAR, $metinTaban, $this->kisalt($etiket, $etiketW - 2.5, $punto, false), $punto, false, self::RENK_METIN);
            $this->dolguDikdortgen($alanX, $taban, $alanW, $bh, self::RENK_ZEMIN);
            $bw = 0.0;
            if ($sayi !== null) {
                $bw = $sayi > 0 ? max(0.6, $sayi * $olcek) : 0.0;
                if ($bw > 0) {
                    $this->dolguDikdortgen($alanX, $taban, $bw, $bh, $renk);
                }
            } elseif ($ham !== null && $ham !== '') {
                // '<5' çubuğu 5 değerli çubuktan uzun görünmesin (büyük ölçekte 5 → 0,6 mm).
                $bw = $olcek > 0 ? min(1.4, max(0.6, 5 * $olcek)) : 1.4;
                $this->dolguDikdortgen($alanX, $taban, $bw, $bh, self::RENK_ANA_SOLUK);
            }
            $this->yaz($alanX + $bw + 1.5, $metinTaban, $degerMetin[$i], $punto, false, self::RENK_METIN);
            $this->y += $rh;
        }
        $this->y += 4;
        return $this;
    }

    /**
     * Sütun grafik (günlük seri; 7–366 nokta rahat okunur): [[etiket, değer], …]. Y ekseninde 3–5 kılavuz çizgi ve değer,
     * X ekseninde etiketler sığdığı kadar seyreltilir (adım 1, 2, 3, 5, 7, 14, …). Sayısal olmayan dizgi ('<5') açık renkli
     * en kısa sütunla çizilir ve grafiğin altına açıklama satırı eklenir; null → sütun yok.
     * Seçenekler: baslik, yukseklik (mm, 55), renk, punto (6.5), kucukAciklama (dizgi), bos, etiketler:
     *   'otomatik' (varsayılan): ≤ ETIKET_SINIRI (31) noktada yalnız > 0 sayısal sütunların üstüne değer (0, null, '<5' etiketsiz;
     *     '<5' rengi + açıklama satırıyla anlatılır); daha çok noktada ya da etiketler sütuna sığmıyorsa yalnız en yüksek sütun etiketlenir.
     *   'hepsi': sığıyorsa (≤ 62 nokta) her sütun (0 ve '<5' dahil; Faz A davranışı). 'yok': hiç değer etiketi yok.
     * @param list<array{0:mixed,1:mixed}> $veri
     * @param array<string, mixed> $o
     */
    public function sutunGrafik(array $veri, array $o = []): self
    {
        $punto = self::sayiSecenek($o['punto'] ?? 6.5, 5, 10, 6.5);
        $yuk = self::sayiSecenek($o['yukseklik'] ?? 55, 25, 200, 55);
        $renk = self::renkSecenek($o['renk'] ?? null, self::RENK_ANA);
        $baslik = self::temizle((string) ($o['baslik'] ?? ''), false);
        $noktalar = [];
        $enBuyuk = 0.0;
        $tamsayi = true;
        $besKati = true;   // tüm sayısal değerler 5'in katı tam sayı mı (gizlilik yuvarlaması) → eksen adımı 5'in katı
        foreach ($veri as $r) {
            if (!is_array($r)) {
                continue;
            }
            $r = array_values($r);
            $sayi = self::sayiMi($r[1] ?? null);
            if ($sayi !== null) {
                $enBuyuk = max($enBuyuk, $sayi);
                $tamsayi = $tamsayi && floor($sayi) === $sayi;
                $besKati = $besKati && floor($sayi) === $sayi && fmod($sayi, 5.0) === 0.0;
            }
            $noktalar[] = [self::temizle(self::bicimle($r[0] ?? ''), false), $r[1] ?? null, $sayi];
        }
        $lhB = $baslik !== '' ? self::satirYuk(10, 1.3) + 1.5 : 0.0;
        $xEtiketH = self::satirYuk($punto, 1.2) + 2.0;
        $kucukVar = false;
        foreach ($noktalar as [, $ham, $sayi]) {
            if ($sayi === null && $ham !== null && $ham !== '') {
                $kucukVar = true;
            }
        }
        $aciklamaH = $kucukVar ? self::satirYuk(7, 1.3) + 1 : 0.0;
        $this->yer($lhB + $yuk + $xEtiketH + $aciklamaH + 4);
        $this->grafikBasligi($baslik);

        if ($noktalar === []) {
            $bh = min($yuk, 20.0);
            $this->dikdortgen(self::KENAR, $this->y, self::ICERIK_GENISLIK, $bh, null, self::RENK_CIZGI, 0.3);
            $bos = self::temizle((string) ($o['bos'] ?? 'Gösterilecek veri yok.'), false);
            $this->hizaliYaz(self::KENAR, self::ICERIK_GENISLIK, $this->y + $bh / 2 + 1.2, $bos, 9, false, self::RENK_SOLUK, 'orta');
            $this->y += $bh + 4;
            return $this;
        }

        // Y ölçeği: 1/2/2,5/5 × 10^k adımlarla en çok 5, en az 3 aralık.
        // 5'in katı veride adım da 5'in katı (0, 5, 10, 15 — 0, 2, 4 … yerine); yalnız 0 ve '<5' varsa eksen 0–5 (tek aralık).
        [$adim, $aralik] = self::eksenAdimi($enBuyuk, $tamsayi, $besKati && ($enBuyuk > 0 || $kucukVar));
        $tepe = $adim * $aralik;
        $yEtiketler = [];
        $yEtiketW = 0.0;
        for ($i = 0; $i <= $aralik; $i++) {
            $yEtiketler[$i] = self::bicimle($tamsayi || floor($adim) === $adim ? (int) round($adim * $i) : round($adim * $i, 6));
            $yEtiketW = max($yEtiketW, $this->genislik($yEtiketler[$i], $punto, false));
        }
        $alanX = self::KENAR + $yEtiketW + 2.0;
        $alanW = self::KENAR + self::ICERIK_GENISLIK - $alanX;
        $ust = $this->y + 1.5;   // üst değer etiketi payı
        $alanH = $yuk - 1.5;
        $alt = $ust + $alanH;
        for ($i = 0; $i <= $aralik; $i++) {
            $yy = $alt - $i / $aralik * $alanH;
            if ($i > 0) {
                $this->cizgi($alanX, $yy, $alanX + $alanW, $yy, self::RENK_CIZGI, 0.3);
            }
            $this->hizaliYaz(self::KENAR, $yEtiketW, $yy + self::satirYuk($punto, 1.0) * 0.35, $yEtiketler[$i], $punto, false, self::RENK_SOLUK, 'sag');
        }

        $adet = count($noktalar);
        $yuva = $alanW / $adet;
        // Yoğun seride (≈ 150+ nokta) sütunlar bitişik çizilir: araya giren kıl payı boşluklar düşük çözünürlükte hareli görünür.
        $bw = $yuva >= 2.0 ? min(12.0, $yuva * 0.68) : ($yuva >= 1.0 ? $yuva * 0.8 : $yuva + 0.02);
        $etiketKip = in_array($o['etiketler'] ?? 'otomatik', ['otomatik', 'hepsi', 'yok'], true) ? $o['etiketler'] ?? 'otomatik' : 'otomatik';
        $pDeger = $punto - 0.5;
        $sigar = function (array $secili) use ($noktalar, $pDeger, $yuva): bool {
            foreach ($secili as $i) {
                if ($this->genislik(self::bicimle($noktalar[$i][1]), $pDeger, false) > $yuva - 0.6) {
                    return false;
                }
            }
            return true;
        };
        $etiketli = [];   // etiket basılacak nokta indeksleri
        if ($etiketKip === 'hepsi') {
            $etiketli = array_keys(array_filter($noktalar, static fn (array $n): bool => $n[1] !== null && $n[1] !== ''));
            if ($adet > 62 || !$sigar($etiketli)) {
                $etiketli = [];
            }
        } elseif ($etiketKip === 'otomatik') {
            $etiketli = array_keys(array_filter($noktalar, static fn (array $n): bool => $n[2] !== null && $n[2] > 0));
            if ($etiketli !== [] && ($adet > self::ETIKET_SINIRI || !$sigar($etiketli))) {
                // Yalnız en yüksek sütun (eşitlikte ilki); etiket sütundan geniş olabilir, grafik alanına kenetlenir.
                $tepeI = $etiketli[0];
                foreach ($etiketli as $i) {
                    if ($noktalar[$i][2] > $noktalar[$tepeI][2]) {
                        $tepeI = $i;
                    }
                }
                $etiketli = [$tepeI];
            }
        }
        $etiketli = array_flip($etiketli);
        // '<5' sütunu 5 değerli sütundan uzun görünmesin (büyük ölçekte 5 → 0,3 mm iken '<5' 0,9 mm idi).
        $kucukH = min(0.9, max(0.3, 5 / $tepe * $alanH));
        foreach ($noktalar as $i => [, $ham, $sayi]) {
            $x = $alanX + $i * $yuva + ($yuva - $bw) / 2;
            $h = null;
            if ($sayi !== null) {
                $h = $sayi > 0 ? max(0.3, $sayi / $tepe * $alanH) : 0.0;
                if ($h > 0) {
                    $this->dolguDikdortgen($x, $alt - $h, $bw, $h, $renk);
                }
            } elseif ($ham !== null && $ham !== '') {
                $h = $kucukH;
                $this->dolguDikdortgen($x, $alt - $h, $bw, $h, self::RENK_ANA_SOLUK);
            }
            if ($h !== null && isset($etiketli[$i])) {
                $et = self::bicimle($ham);
                $ew = $this->genislik($et, $pDeger, false);
                $sol = max($alanX, min($alanX + $alanW - $ew, $x + $bw / 2 - $ew / 2));
                $this->yaz($sol, $alt - $h - 0.7, $et, $pDeger, false, self::RENK_SOLUK);
            }
        }
        $this->cizgi($alanX, $alt, $alanX + $alanW, $alt, self::RENK_CIZGI_KOYU, 0.5);

        // X etiketleri: sığan en çok etiket sayısına göre adım.
        $etiketW = 0.0;
        foreach ($noktalar as [$etiket]) {
            $etiketW = max($etiketW, $this->genislik($etiket, $punto, false));
        }
        $sigan = max(1, (int) floor($alanW / ($etiketW + 2.5)));
        $gerek = (int) ceil($adet / $sigan);
        $xAdim = $gerek;
        foreach ([1, 2, 3, 5, 7, 14, 21, 28, 30, 60, 90, 120, 180, 365] as $aday) {
            if ($aday >= $gerek) {
                $xAdim = $aday;
                break;
            }
        }
        $tabanX = $alt + 1.6 + self::tabanOfset($punto, 1.2);
        for ($i = 0; $i < $adet; $i += $xAdim) {
            $etiket = $noktalar[$i][0];
            $orta = $alanX + ($i + 0.5) * $yuva;
            $ew = $this->genislik($etiket, $punto, false);
            $sol = max($alanX, min($alanX + $alanW - $ew, $orta - $ew / 2));
            $this->cizgi($orta, $alt, $orta, $alt + 1.0, self::RENK_CIZGI_KOYU, 0.4);
            $this->yaz($sol, $tabanX, $etiket, $punto, false, self::RENK_SOLUK);
        }
        $this->y = $alt + $xEtiketH;
        if ($kucukVar) {
            $acik = self::temizle((string) ($o['kucukAciklama'] ?? 'Açık renkli kısa sütun: 5’ten az (gizlilik eşiği nedeniyle tam değer gösterilmez).'), false);
            $this->dolguDikdortgen($alanX, $this->y + 0.9, 3.0, 2.0, self::RENK_ANA_SOLUK);
            $this->yaz($alanX + 4.5, $this->y + self::tabanOfset(7, 1.3), $this->kisalt($acik, $alanW - 4.5, 7, false), 7, false, self::RENK_SOLUK);
            $this->y += $aciklamaH;
        }
        $this->y += 4;
        return $this;
    }

    public function bosluk(float $mm): self
    {
        if ($mm <= 0) {
            return $this;
        }
        if ($this->sayfalar === []) {
            $this->sayfaAc();
        }
        $this->y += $mm;
        if ($this->y > self::ALT_SINIR) {
            $this->sayfaAc();
        }
        return $this;
    }

    /** Yeni sayfa; sayfa zaten boşsa (en üstteyse) bir şey yapmaz — boş sayfa üretilmez. */
    public function sayfaSonu(): self
    {
        if ($this->sayfalar !== [] && !$this->ustte()) {
            $this->sayfaAc();
        }
        return $this;
    }

    /** Her sayfanın altında: sol metin + sağda "Sayfa X / Y". Çağrılmasa da sayfa numarası basılır. */
    public function altBilgi(string $sol): self
    {
        $this->altSol = self::temizle($sol, false);
        return $this;
    }

    /** Şu anki sayfada kalan dikey alan (mm). */
    public function kalanAlan(): float
    {
        return $this->sayfalar === [] ? self::ALT_SINIR - self::KENAR : max(0.0, self::ALT_SINIR - $this->y);
    }

    public function sayfaSayisi(): int
    {
        return max(1, count($this->sayfalar));
    }

    /** Metnin mm cinsinden genişliği (kaydırma yok). */
    public function metinGenisligi(string $s, float $punto = 10, bool $kalin = false): float
    {
        return $this->genislik(self::temizle($s, false), $punto, $kalin);
    }

    /** PDF baytları. Birden çok kez çağrılabilir (belge değişmez). */
    public function cikti(): string
    {
        $sayfalar = $this->sayfalar ?: [''];
        $toplam = count($sayfalar);
        $akislar = [];
        foreach ($sayfalar as $i => $icerik) {
            $akislar[] = $icerik . $this->altBilgiCiz($i + 1, $toplam);
        }

        $govde = [];
        $no = 0;
        $yeni = static function () use (&$no): int {
            return ++$no;
        };
        $katalogNo = $yeni();
        $sayfalarNo = $yeni();
        $bilgiNo = $yeni();
        $yaziNo = [];
        foreach (array_keys(self::YAZILAR) as $k) {
            if ($this->kullanilan[$k] !== []) {
                $yaziNo[$k] = $this->yaziNesneleri($k, $yeni, $govde);
            }
        }
        $kaynak = '<< /ProcSet [/PDF /Text]';
        if ($yaziNo) {
            $kaynak .= ' /Font <<';
            foreach ($yaziNo as $k => $n) {
                $kaynak .= " /{$k} {$n} 0 R";
            }
            $kaynak .= ' >>';
        }
        $kaynak .= ' >>';
        $kutu = sprintf('[0 0 %s %s]', self::sayi(self::SAYFA_GENISLIK * self::PT), self::sayi(self::SAYFA_YUKSEKLIK * self::PT));
        $cocuklar = [];
        foreach ($akislar as $akis) {
            $sNo = $yeni();
            $aNo = $yeni();
            $cocuklar[] = "{$sNo} 0 R";
            $govde[$sNo] = "<< /Type /Page /Parent {$sayfalarNo} 0 R /MediaBox {$kutu} /Resources {$kaynak} /Contents {$aNo} 0 R >>";
            $govde[$aNo] = self::akis($akis);
        }
        $govde[$katalogNo] = "<< /Type /Catalog /Pages {$sayfalarNo} 0 R /Lang (tr-TR) /ViewerPreferences << /DisplayDocTitle true >> >>";
        $govde[$sayfalarNo] = '<< /Type /Pages /Kids [' . implode(' ', $cocuklar) . '] /Count ' . count($cocuklar) . ' >>';
        $tarih = $this->tarih->format('YmdHis') . str_replace(':', "'", $this->tarih->format('P')) . "'";
        $govde[$bilgiNo] = '<< /Title ' . self::metinDizgisi($this->baslikMetni) . ' /Producer (Site Adı) /Creator (Site Adı)'
            . " /CreationDate (D:{$tarih}) /ModDate (D:{$tarih}) >>";

        $cikti = "%PDF-1.7\n%\xE2\xE3\xCF\xD3\n";
        $ofsetler = [];
        for ($i = 1; $i <= $no; $i++) {
            $ofsetler[$i] = strlen($cikti);
            $cikti .= "{$i} 0 obj\n{$govde[$i]}\nendobj\n";
        }
        $xref = strlen($cikti);
        $cikti .= "xref\n0 " . ($no + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= $no; $i++) {
            $cikti .= sprintf("%010d 00000 n \n", $ofsetler[$i]);
        }
        $kimlik = md5($this->baslikMetni . $tarih . $xref);
        $cikti .= "trailer\n<< /Size " . ($no + 1) . " /Root {$katalogNo} 0 R /Info {$bilgiNo} 0 R /ID [<{$kimlik}> <{$kimlik}>] >>\n"
            . "startxref\n{$xref}\n%%EOF\n";
        return $cikti;
    }

    // ------------------------------------------------------------------ Yazı tipi nesneleri

    /**
     * @param callable():int $yeni
     * @param array<int, string> $govde
     */
    private function yaziNesneleri(string $k, callable $yeni, array &$govde): int
    {
        $tip = $this->tipler[$k];
        $kullanilan = $this->kullanilan[$k];
        ksort($kullanilan);
        $glifler = [];
        foreach (array_keys($kullanilan) as $cid) {
            if ($cid < $tip->glifSayisi) {
                $glifler[$cid] = true;
            }
        }
        $etiket = '';
        foreach (str_split(substr(md5($k . implode(',', array_keys($kullanilan))), 0, 6)) as $h) {
            $etiket .= chr(65 + hexdec($h));
        }
        $ad = $etiket . '+' . $tip->psAdi;

        $t0 = $yeni();
        $cidNo = $yeni();
        $tanimNo = $yeni();
        $dosyaNo = $yeni();
        $unicodeNo = $yeni();

        $ttf = $tip->altKume($glifler);
        $govde[$dosyaNo] = self::akis($ttf, '/Length1 ' . strlen($ttf));

        $bayrak = 32 | ($tip->sabitAralik ? 1 : 0) | ($tip->agirlik >= 600 ? 262144 : 0);
        $kutu = implode(' ', array_map([$tip, 'pdfOlcek'], $tip->kutu));
        $stem = (int) round(50 + ($tip->agirlik / 65) ** 2);
        $govde[$tanimNo] = "<< /Type /FontDescriptor /FontName /{$ad} /Flags {$bayrak} /FontBBox [{$kutu}]"
            . ' /ItalicAngle ' . self::sayi($tip->italikAci) . ' /Ascent ' . $tip->pdfOlcek($tip->yukselis)
            . ' /Descent ' . $tip->pdfOlcek($tip->inis) . ' /CapHeight ' . $tip->pdfOlcek($tip->buyukHarf)
            . " /StemV {$stem} /FontWeight {$tip->agirlik} /FontFile2 {$dosyaNo} 0 R >>";

        // /W: ardışık CID dizileri.
        $w = '';
        $onceki = -2;
        $grup = [];
        $bas = 0;
        foreach (array_keys($kullanilan) as $cid) {
            $gw = $tip->pdfGenislik($cid < $tip->glifSayisi ? $cid : 0);
            if ($cid !== $onceki + 1 && $grup) {
                $w .= "{$bas} [" . implode(' ', $grup) . '] ';
                $grup = [];
            }
            if (!$grup) {
                $bas = $cid;
            }
            $grup[] = $gw;
            $onceki = $cid;
        }
        if ($grup) {
            $w .= "{$bas} [" . implode(' ', $grup) . ']';
        }
        $haritaNo = null;
        $enBuyukCid = (int) array_key_last($kullanilan);
        if ($enBuyukCid >= $tip->glifSayisi) {
            // Glifi olmayan karakterlere glif sayısının ötesinde CID verildi → CIDToGIDMap akışı (hepsi .notdef'e gider).
            $harita = '';
            for ($c = 0; $c <= $enBuyukCid; $c++) {
                $harita .= pack('n', $c < $tip->glifSayisi ? $c : 0);
            }
            $haritaNo = $yeni();
            $govde[$haritaNo] = self::akis($harita);
        }
        $govde[$cidNo] = "<< /Type /Font /Subtype /CIDFontType2 /BaseFont /{$ad}"
            . ' /CIDSystemInfo << /Registry (Adobe) /Ordering (Identity) /Supplement 0 >>'
            . " /FontDescriptor {$tanimNo} 0 R /DW " . $tip->pdfGenislik(0) . " /W [{$w}]"
            . ' /CIDToGIDMap ' . ($haritaNo ? "{$haritaNo} 0 R" : '/Identity') . ' >>';

        $cmap = "/CIDInit /ProcSet findresource begin\n12 dict begin\nbegincmap\n"
            . "/CIDSystemInfo << /Registry (Adobe) /Ordering (UCS) /Supplement 0 >> def\n"
            . "/CMapName /Adobe-Identity-UCS def\n/CMapType 2 def\n"
            . "1 begincodespacerange\n<0000> <FFFF>\nendcodespacerange\n";
        foreach (array_chunk($kullanilan, 100, true) as $parca) {
            $cmap .= count($parca) . " beginbfchar\n";
            foreach ($parca as $cid => $u) {
                $cmap .= sprintf('<%04X> <%s>', $cid, strtoupper(bin2hex((string) mb_convert_encoding($u, 'UTF-16BE', 'UTF-8')))) . "\n";
            }
            $cmap .= "endbfchar\n";
        }
        $cmap .= "endcmap\nCMapName currentdict /CMap defineresource pop\nend\nend\n";
        $govde[$unicodeNo] = self::akis($cmap);

        $govde[$t0] = "<< /Type /Font /Subtype /Type0 /BaseFont /{$ad} /Encoding /Identity-H"
            . " /DescendantFonts [{$cidNo} 0 R] /ToUnicode {$unicodeNo} 0 R >>";
        return $t0;
    }

    private static function akis(string $veri, string $ek = ''): string
    {
        $z = (string) gzcompress($veri, 6);
        return '<< /Length ' . strlen($z) . ' /Filter /FlateDecode' . ($ek !== '' ? ' ' . $ek : '') . " >>\nstream\n{$z}\nendstream";
    }

    /** Info sözlüğü için metin: ASCII ise (…) kaçışlı, değilse UTF-16BE + BOM onaltılı. */
    private static function metinDizgisi(string $s): string
    {
        if (!preg_match('/[^\x20-\x7E]/', $s)) {
            return '(' . strtr($s, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)']) . ')';
        }
        return '<FEFF' . strtoupper(bin2hex((string) mb_convert_encoding($s, 'UTF-16BE', 'UTF-8'))) . '>';
    }

    // ------------------------------------------------------------------ Sayfa ve çizim

    private function altBilgiCiz(int $sayfa, int $toplam): string
    {
        $onceki = $this->sayfalar;
        $this->sayfalar = [''];
        $y = self::SAYFA_YUKSEKLIK - 12.5;
        $this->cizgi(self::KENAR, $y - 3.6, self::KENAR + self::ICERIK_GENISLIK, $y - 3.6, self::RENK_CIZGI, 0.4);
        $sag = "Sayfa {$sayfa} / {$toplam}";
        $sagW = $this->genislik($sag, 7.5, false);
        $this->yaz(self::KENAR + self::ICERIK_GENISLIK - $sagW, $y, $sag, 7.5, false, self::RENK_SOLUK);
        if ($this->altSol !== null && $this->altSol !== '') {
            $this->yaz(self::KENAR, $y, $this->kisalt($this->altSol, self::ICERIK_GENISLIK - $sagW - 6, 7.5, false), 7.5, false, self::RENK_SOLUK);
        }
        $ek = $this->sayfalar[0];
        $this->sayfalar = $onceki;
        return $ek;
    }

    private function sayfaAc(): void
    {
        $this->sayfalar[] = '';
        $this->y = self::KENAR;
    }

    private function ustte(): bool
    {
        return $this->sayfalar === [] || $this->y <= self::KENAR + 0.01;
    }

    /** $h mm yer gerekir; sığmıyorsa (ve sayfa boş değilse) yeni sayfa. */
    private function yer(float $h): void
    {
        if ($this->sayfalar === []) {
            $this->sayfaAc();
        } elseif ($this->y + $h > self::ALT_SINIR && !$this->ustte()) {
            $this->sayfaAc();
        }
    }

    private function op(string $s): void
    {
        if ($this->sayfalar === []) {
            $this->sayfaAc();
        }
        $this->sayfalar[array_key_last($this->sayfalar)] .= $s . "\n";
    }

    private function grafikBasligi(string $baslik): void
    {
        if ($baslik === '') {
            return;
        }
        $this->yaz(self::KENAR, $this->y + self::tabanOfset(10, 1.3), $this->kisalt($baslik, self::ICERIK_GENISLIK, 10, true), 10, true, self::RENK_METIN);
        $this->y += self::satirYuk(10, 1.3) + 1.5;
    }

    /** @param array<int,int> $renk */
    private function yaz(float $x, float $taban, string $metin, float $punto, bool $kalin, array $renk): void
    {
        if ($metin === '') {
            return;
        }
        $f = $kalin ? 'F2' : 'F1';
        $hex = '';
        foreach ($this->glifler($metin, $f) as [$cid, , $u]) {
            $hex .= sprintf('%04X', $cid);
            $this->kullanilan[$f][$cid] ??= $u;
        }
        $this->op(sprintf('BT %s rg /%s %s Tf 1 0 0 1 %s %s Tm <%s> Tj ET', self::renk($renk), $f, self::sayi($punto),
            self::sayi($x * self::PT), self::sayi((self::SAYFA_YUKSEKLIK - $taban) * self::PT), $hex));
    }

    /** @param array<int,int> $renk */
    private function hizaliYaz(float $x, float $w, float $taban, string $metin, float $punto, bool $kalin, array $renk, string $hiza): void
    {
        if ($hiza !== 'sol') {
            $mw = $this->genislik($metin, $punto, $kalin);
            $x += $hiza === 'sag' ? $w - $mw : ($w - $mw) / 2;
        }
        $this->yaz($x, $taban, $metin, $punto, $kalin, $renk);
    }

    /** @param array<int,int> $renk */
    private function dolguDikdortgen(float $x, float $y, float $w, float $h, array $renk): void
    {
        $this->dikdortgen($x, $y, $w, $h, $renk, null, 0);
    }

    /**
     * @param array<int,int>|null $dolgu
     * @param array<int,int>|null $cerceve
     */
    private function dikdortgen(float $x, float $y, float $w, float $h, ?array $dolgu, ?array $cerceve, float $kalinlikPt): void
    {
        if ($w <= 0 || $h <= 0) {
            return;
        }
        $r = sprintf('%s %s %s %s re', self::sayi($x * self::PT), self::sayi((self::SAYFA_YUKSEKLIK - $y - $h) * self::PT), self::sayi($w * self::PT), self::sayi($h * self::PT));
        if ($dolgu !== null && $cerceve !== null) {
            $this->op(self::renk($dolgu) . ' rg ' . strtoupper(self::renk($cerceve)) . ' RG ' . self::sayi($kalinlikPt) . " w {$r} B");
        } elseif ($dolgu !== null) {
            $this->op(self::renk($dolgu) . " rg {$r} f");
        } elseif ($cerceve !== null) {
            $this->op(self::renk($cerceve) . ' RG ' . self::sayi($kalinlikPt) . " w {$r} S");
        }
    }

    /** @param array<int,int> $renk */
    private function cizgi(float $x1, float $y1, float $x2, float $y2, array $renk, float $kalinlikPt): void
    {
        $this->op(sprintf('%s RG %s w %s %s m %s %s l S', self::renk($renk), self::sayi($kalinlikPt),
            self::sayi($x1 * self::PT), self::sayi((self::SAYFA_YUKSEKLIK - $y1) * self::PT),
            self::sayi($x2 * self::PT), self::sayi((self::SAYFA_YUKSEKLIK - $y2) * self::PT)));
    }

    // ------------------------------------------------------------------ Metin ölçümü ve kaydırma

    /** @return list<array{0:int,1:int,2:string}> [cid, genişlik(1000 birim), unicode] */
    private function glifler(string $metin, string $f): array
    {
        $sonuc = [];
        foreach (mb_str_split($metin, 1, 'UTF-8') as $ch) {
            $cp = mb_ord($ch, 'UTF-8');
            if ($cp === false) {
                continue;
            }
            if (!isset($this->glifOnbellek[$f][$cp])) {
                $this->glifOnbellek[$f][$cp] = $this->karakterGlifi($f, $cp, $ch);
            }
            array_push($sonuc, ...$this->glifOnbellek[$f][$cp]);
        }
        return $sonuc;
    }

    /** @return list<array{0:int,1:int,2:string}> */
    private function karakterGlifi(string $f, int $cp, string $ch): array
    {
        $tip = $this->tipler[$f];
        $g = $tip->glif($cp);
        if ($g !== null) {
            return [[$g, $tip->pdfGenislik($g), $ch]];
        }
        // Yedek 1: uyumluluk ayrıştırması (intl varsa) — ör. "ﬁ" → "fi", "ǆ" → "dž"; yazı tipinde olmayan birleşik işaretler atılır.
        if (class_exists(\Normalizer::class)) {
            $ayrik = \Normalizer::normalize($ch, \Normalizer::FORM_KD);
            if (is_string($ayrik) && $ayrik !== '' && $ayrik !== $ch) {
                $parcalar = [];
                $tamam = true;
                foreach (mb_str_split($ayrik, 1, 'UTF-8') as $p) {
                    $pg = $tip->glif((int) mb_ord($p, 'UTF-8'));
                    if ($pg !== null) {
                        $parcalar[] = [$pg, $tip->pdfGenislik($pg), $p];
                    } elseif (!preg_match('/^\p{M}$/u', $p)) {
                        $tamam = false;
                        break;
                    }
                }
                if ($tamam && $parcalar !== []) {
                    return $parcalar;
                }
            }
        }
        // Yedek 2: yazı tipinin "eksik glif" kutusu (.notdef); ayrı CID → kopyalamada özgün karakter geri gelir.
        $cid = $this->eksik[$f][$cp] ??= $tip->glifSayisi + count($this->eksik[$f]);
        return [[$cid, $tip->pdfGenislik(0), $ch]];
    }

    private function genislik(string $metin, float $punto, bool $kalin): float
    {
        if ($metin === '') {
            return 0.0;
        }
        $t = 0;
        foreach ($this->glifler($metin, $kalin ? 'F2' : 'F1') as [, $w]) {
            $t += $w;
        }
        return $t / 1000 * $punto / self::PT;
    }

    /**
     * Sözcük kaydırma: paragraflar \n ile; sığmayan uzun sözcük karakter düzeyinde bölünür. Boş paragraf → '' satırı.
     * @return list<string>
     */
    private function satirlaraBol(string $metin, float $w, float $punto, bool $kalin): array
    {
        $sonuc = [];
        foreach (explode("\n", $metin) as $paragraf) {
            $sozcukler = preg_split('/ +/u', trim($paragraf, ' '), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            if ($sozcukler === []) {
                $sonuc[] = '';
                continue;
            }
            $satir = '';
            foreach ($sozcukler as $s) {
                $aday = $satir === '' ? $s : $satir . ' ' . $s;
                if ($this->genislik($aday, $punto, $kalin) <= $w) {
                    $satir = $aday;
                    continue;
                }
                if ($satir !== '') {
                    $sonuc[] = $satir;
                    $satir = '';
                }
                if ($this->genislik($s, $punto, $kalin) <= $w) {
                    $satir = $s;
                    continue;
                }
                // Çok uzun sözcük: karakter karakter böl.
                foreach (mb_str_split($s, 1, 'UTF-8') as $ch) {
                    if ($satir !== '' && $this->genislik($satir . $ch, $punto, $kalin) > $w) {
                        $sonuc[] = $satir;
                        $satir = '';
                    }
                    $satir .= $ch;
                }
            }
            $sonuc[] = $satir;
        }
        return $sonuc;
    }

    /**
     * Satır sayısını sınırla; aşarsa son satır kalan metinle birlikte "…" ile kısaltılır.
     * @param list<string> $satirlar
     * @return list<string>
     */
    private function enCokSatir(array $satirlar, int $sinir, float $w, float $punto, bool $kalin): array
    {
        if (count($satirlar) <= $sinir) {
            return $satirlar;
        }
        $bas = array_slice($satirlar, 0, $sinir - 1);
        $bas[] = $this->kisalt(implode(' ', array_slice($satirlar, $sinir - 1)) . ' …', $w, $punto, $kalin);
        return $bas;
    }

    /** Sığmayan metni "…" ile kısaltır. */
    private function kisalt(string $metin, float $w, float $punto, bool $kalin): string
    {
        if ($this->genislik($metin, $punto, $kalin) <= $w) {
            return $metin;
        }
        $nokta = $this->genislik('…', $punto, $kalin);
        $karakterler = mb_str_split($metin, 1, 'UTF-8');
        $t = 0.0;
        $sonuc = '';
        foreach ($karakterler as $ch) {
            $cw = $this->genislik($ch, $punto, $kalin);
            if ($t + $cw + $nokta > $w) {
                break;
            }
            $t += $cw;
            $sonuc .= $ch;
        }
        $sonuc = rtrim($sonuc, ' ');
        return $nokta <= $w ? $sonuc . '…' : '';
    }

    // ------------------------------------------------------------------ Yardımcılar

    /**
     * Değeri yazdırılacak dizgiye çevirir: int → "12.345"; float → her zaman 2 ondalık "12.345,50" (sütunda tutarlı görünüm;
     * başka hassasiyet/yüzde için çağıran dizgi verir); dizgi olduğu gibi; null → ''.
     */
    public static function bicimle(mixed $v): string
    {
        return match (true) {
            $v === null => '',
            is_bool($v) => $v ? 'Evet' : 'Hayır',
            is_int($v) => number_format($v, 0, ',', '.'),
            is_float($v) => is_finite($v) ? number_format($v, 2, ',', '.') : '—',
            is_scalar($v), $v instanceof \Stringable => (string) $v,
            default => '',
        };
    }

    /**
     * Metin temizliği: geçersiz UTF-8 onarılır, sekme → boşluk, denetim/biçim karakterleri atılır; $satirSonu false ise \n → boşluk.
     */
    private static function temizle(string $s, bool $satirSonu): string
    {
        $s = mb_scrub($s, 'UTF-8');
        $s = str_replace(["\r\n", "\r", "\t"], ["\n", "\n", ' '], $s);
        $s = (string) preg_replace('/[\x{0000}-\x{0009}\x{000B}-\x{001F}\x{007F}-\x{009F}\x{00AD}\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2060}-\x{2064}\x{FEFF}]/u', '', $s);
        $s = str_replace(["\u{2028}", "\u{2029}"], "\n", $s);
        return $satirSonu ? $s : str_replace("\n", ' ', $s);
    }

    private static function sayiMi(mixed $v): ?float
    {
        if (is_int($v) || is_float($v)) {
            return is_finite((float) $v) ? max(0.0, (float) $v) : null;
        }
        if (is_string($v) && is_numeric(trim($v))) {
            return max(0.0, (float) trim($v));
        }
        return null;
    }

    /** @return array{0:float,1:int} [adım, aralık sayısı (3–5)] */
    private static function eksenAdimi(float $enBuyuk, bool $tamsayi, bool $besKati = false): array
    {
        if ($enBuyuk <= 0) {
            return $besKati ? [5.0, 1] : [1.0, 3];
        }
        $us = (int) floor(log10($enBuyuk / 5));
        foreach (range($us - 1, $us + 2) as $k) {
            foreach ([1, 2, 2.5, 5] as $m) {
                $adim = $m * 10 ** $k;
                if ($tamsayi && ($adim < 1 || floor($adim) !== (float) $adim)) {
                    continue;
                }
                if ($besKati && fmod((float) $adim, 5.0) !== 0.0) {
                    continue;
                }
                if (ceil($enBuyuk / $adim - 1e-9) <= 5) {
                    return [(float) $adim, max(3, (int) ceil($enBuyuk / $adim - 1e-9))];
                }
            }
        }
        return [(float) (10 ** ($us + 3)), 3];
    }

    private static function satirYuk(float $punto, float $aralik): float
    {
        return $punto * $aralik / self::PT;
    }

    /** Satır kutusunun üstünden taban çizgisine uzaklık (mm); Onest ascender 970 / descender −305. */
    private static function tabanOfset(float $punto, float $aralik): float
    {
        $em = $punto / self::PT;
        return ($aralik - 1.275) / 2 * $em + 0.97 * $em;
    }

    private static function sayi(float $v): string
    {
        $s = rtrim(rtrim(sprintf('%.3F', $v), '0'), '.');
        return $s === '-0' ? '0' : $s;
    }

    /** @param array<int,int> $r */
    private static function renk(array $r): string
    {
        return sprintf('%s %s %s', self::sayi($r[0] / 255), self::sayi($r[1] / 255), self::sayi($r[2] / 255));
    }

    private static function sayiSecenek(mixed $v, float $min, float $max, ?float $varsayilan = null): float
    {
        return is_numeric($v) ? max($min, min($max, (float) $v)) : ($varsayilan ?? $min);
    }

    /**
     * @param array<int,int> $varsayilan
     * @return array<int,int>
     */
    private static function renkSecenek(mixed $v, array $varsayilan): array
    {
        if (is_array($v) && count($v) === 3) {
            $v = array_values($v);
            return [max(0, min(255, (int) $v[0])), max(0, min(255, (int) $v[1])), max(0, min(255, (int) $v[2]))];
        }
        return $varsayilan;
    }

    private static function hizaSecenek(string $h): string
    {
        return in_array($h, ['sol', 'orta', 'sag'], true) ? $h : 'sol';
    }
}
