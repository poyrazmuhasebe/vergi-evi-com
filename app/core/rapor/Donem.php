<?php
declare(strict_types=1);

namespace App\Core\Rapor;

use App\Core\Ziyaretci\Depo;

/**
 * Anonim PDF raporunun dönemi (docs/planlar/pdf-rapor/D2.md). Değişmez değer nesnesi; yalnız Donem::coz ile kurulur.
 *
 * HİÇBİR DÖNEM BUGÜNÜ İÇERMEZ (kullanıcı kararı 5): dışarıya verilen raporda yarım gün olmasın; aynı gün farklı saatlerde indirilen iki
 * raporun farkı dakikalık bir ziyaretçiyi ortaya çıkarmasın (QA MAJOR-2). Hazır dönemler (bugün = Europe/Istanbul takvim günü):
 *  - son7 / son30 / son90: dün biten tam günler (ör. son7 = bugün−7 … bugün−1). (Panelin "Son 7 gün"ü bugünü içerir: bilinçli fark.)
 *  - buay: ayın 1'i … dün; en az EN_KISA_OZEL (7) tam gün dolmadıysa (ayın 1–7'si) Türkçe hata ("Geçen ay"ı seçin).
 *  - gecenay: önceki takvim ayının tamamı.
 *  - ozel: bas, bit (YYYY-AA-GG; ikisi dahil; baştaki/sondaki boşluk ve satır sonu atılır). bit ≤ dün, bas ≤ bit, en az EN_KISA_OZEL,
 *    en çok EN_UZUN_GUN gün (kısa özel aralık, örtüşen iki aralığın farkıyla tek günü yalıtmayı kolaylaştırırdı).
 * Hatalı girdide \InvalidArgumentException (Türkçe, kullanıcıya gösterilebilir mesaj).
 */
final class Donem
{
    public const TURLER = ['son7' => 'Son 7 gün', 'son30' => 'Son 30 gün', 'son90' => 'Son 90 gün', 'buay' => 'Bu ay', 'gecenay' => 'Geçen ay', 'ozel' => 'Özel aralık'];
    public const EN_UZUN_GUN = 366;
    public const EN_KISA_OZEL = 7;
    public const SAAT_DILIMI = 'Europe/Istanbul';
    public const AYLAR = [1 => 'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];

    /**
     * @param string $tur TURLER anahtarı
     * @param string $bas dönemin ilk günü (Y-m-d)
     * @param string $bit dönemin son günü (Y-m-d, dahil)
     * @param string $etiket Türkçe okunur aralık ("1–30 Kasım 2026")
     * @param string $bugun raporun "bugün"ü (Y-m-d)
     * @param int $simdi raporun "şimdi"si (Unix zaman; Rapor sorgularına iletilir)
     */
    private function __construct(
        public readonly string $tur,
        public readonly string $bas,
        public readonly string $bit,
        public readonly string $etiket,
        public readonly string $bugun,
        public readonly int $simdi,
    ) {
    }

    /**
     * Girdiden dönem: ['donem' => son7|son30|son90|buay|gecenay|ozel, 'bas' => 'Y-m-d', 'bit' => 'Y-m-d'] (bas/bit yalnız ozel'de).
     * $bugun verilirse "şimdi" odur (testler; saat de taşır), yoksa şu an (Europe/Istanbul).
     */
    public static function coz(array $girdi, ?\DateTimeImmutable $bugun = null): self
    {
        $tz = new \DateTimeZone(self::SAAT_DILIMI);
        $an = ($bugun ?? new \DateTimeImmutable('now', $tz))->setTimezone($tz);
        $gun = $an->setTime(0, 0);
        $dun = $gun->modify('-1 day');
        $tur = $girdi['donem'] ?? '';
        if (!is_string($tur) || !isset(self::TURLER[$tur])) {
            throw new \InvalidArgumentException('Geçersiz dönem. Son 7 gün, son 30 gün, son 90 gün, bu ay, geçen ay ya da özel aralık seçin.');
        }
        [$bas, $bit] = match ($tur) {
            'son7' => [$gun->modify('-7 days'), $dun],
            'son30' => [$gun->modify('-30 days'), $dun],
            'son90' => [$gun->modify('-90 days'), $dun],
            'buay' => [$gun->modify('first day of this month'), $dun],
            'gecenay' => [$gun->modify('first day of previous month'), $gun->modify('last day of previous month')],
            'ozel' => [self::tarih($girdi['bas'] ?? null, 'Başlangıç', $tz), self::tarih($girdi['bit'] ?? null, 'Bitiş', $tz)],
        };
        if ($tur === 'buay' && ($bas > $bit || (int) $bas->diff($bit)->days + 1 < self::EN_KISA_OZEL)) {
            // Ana oturum kararı (2026-12-06): "bu ay" da en az EN_KISA_OZEL tam gün (ayın 2'sinde tek günlük rapor = fark saldırısı yüzeyi)
            throw new \InvalidArgumentException('Bu ay henüz ' . self::EN_KISA_OZEL . ' tam gün dolmadı; Geçen ay\'ı seçin.');
        }
        if ($bas > $bit) {
            throw new \InvalidArgumentException('Başlangıç tarihi bitiş tarihinden sonra olamaz.');
        }
        if ($bit > $dun) {
            throw new \InvalidArgumentException('Bitiş tarihi en geç dün olabilir (rapor bugünü içermez).');
        }
        $gunSayisi = (int) $bas->diff($bit)->days + 1;
        if ($gunSayisi > self::EN_UZUN_GUN) {
            throw new \InvalidArgumentException('Dönem en çok ' . self::EN_UZUN_GUN . ' gün olabilir (seçilen: ' . $gunSayisi . ' gün).');
        }
        if ($tur === 'ozel' && $gunSayisi < self::EN_KISA_OZEL) {
            throw new \InvalidArgumentException('Özel aralık en az ' . self::EN_KISA_OZEL . ' gün olmalı (seçilen: ' . $gunSayisi . ' gün).');
        }
        $b = $bas->format('Y-m-d');
        $s = $bit->format('Y-m-d');
        return new self($tur, $b, $s, self::etiketYap($b, $s), $gun->format('Y-m-d'), $an->getTimestamp());
    }

    /**
     * Katı YYYY-AA-GG (geçerli takvim günü; 2000 öncesi kabul edilmez); değilse Türkçe hata. Baştaki/sondaki boşluk ve satır sonu
     * (kopyala-yapıştır, elle yazılmış adres) atılır, sonra kesin desen (\z: sonda satır sonu kabul eden $ değil — QA m7).
     */
    private static function tarih(mixed $s, string $ad, \DateTimeZone $tz): \DateTimeImmutable
    {
        if (is_string($s)) {
            $s = trim($s);
        }
        if (!is_string($s) || !preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $s)) {
            throw new \InvalidArgumentException($ad . ' tarihi geçersiz (YYYY-AA-GG biçiminde bir tarih girin).');
        }
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $s, $tz);
        if ($d === false || $d->format('Y-m-d') !== $s) {
            throw new \InvalidArgumentException($ad . ' tarihi geçersiz (takvimde olmayan bir gün).');
        }
        if ($s < '2000-01-01') {
            throw new \InvalidArgumentException($ad . ' tarihi 2000 yılından önce olamaz.');
        }
        return $d;
    }

    /** Hazır dönemin adı ("Son 30 gün", "Özel aralık"). */
    public function ad(): string
    {
        return self::TURLER[$this->tur];
    }

    public function gunSayisi(): int
    {
        return (int) (new \DateTimeImmutable($this->bas))->diff(new \DateTimeImmutable($this->bit))->days + 1;
    }

    /** Dönemin günleri (Y-m-d, artan). @return list<string> */
    public function gunler(): array
    {
        $out = [];
        $g = new \DateTimeImmutable($this->bas);
        $son = new \DateTimeImmutable($this->bit);
        while ($g <= $son) {
            $out[] = $g->format('Y-m-d');
            $g = $g->modify('+1 day');
        }
        return $out;
    }

    /** Dönem bugünü içeriyor mu. coz() artık bugünü içeren dönem kurmaz (kullanıcı kararı 5): her zaman false; geri uyum için duruyor. */
    public function bugunuIcerir(): bool
    {
        return $this->bit >= $this->bugun;
    }

    /**
     * Dönemin TÜM günleri için ham ayrıntı (ziyaretci_kayitlari) hâlâ saklanıyor mu? Ayrıntı zamana göre Depo::SAKLAMA_GUN × 24 saat
     * tutulur (saatlik bakım): bugün−SAKLAMA_GUN günü şu an kısmen silinmiş olabilir, bu yüzden ilk gün en erken bugün−(SAKLAMA_GUN−1).
     * Not: rapor sayıları bundan bağımsızdır (tamamlanmış günler günlük özetlerden gelir; D2.md "Kaynaklar").
     */
    public function hamVeriVar(): bool
    {
        $ilk = (new \DateTimeImmutable($this->bugun))->modify('-' . (Depo::SAKLAMA_GUN - 1) . ' days')->format('Y-m-d');
        return $this->bas >= $ilk;
    }

    /** "6 Aralık 2026" */
    public static function tarihMetni(string $gun): string
    {
        [$y, $m, $d] = array_map('intval', explode('-', $gun));
        return $d . ' ' . self::AYLAR[$m] . ' ' . $y;
    }

    /** "5 Ara" (grafik ekseni için kısa). */
    public static function kisaTarih(string $gun): string
    {
        [, $m, $d] = array_map('intval', explode('-', $gun));
        return $d . ' ' . mb_substr(self::AYLAR[$m], 0, 3);
    }

    /**
     * Türkçe aralık etiketi (yarım çizgi U+2013): aynı gün "6 Aralık 2026"; aynı ay "1–30 Kasım 2026"; aynı yıl "15 Ekim – 13 Kasım 2026";
     * yıl geçişi "15 Aralık 2025 – 13 Ocak 2026".
     */
    public static function etiketYap(string $bas, string $bit): string
    {
        if ($bas === $bit) {
            return self::tarihMetni($bas);
        }
        [$y1, $m1, $d1] = array_map('intval', explode('-', $bas));
        [$y2, $m2, $d2] = array_map('intval', explode('-', $bit));
        if ($y1 === $y2 && $m1 === $m2) {
            return $d1 . '–' . $d2 . ' ' . self::AYLAR[$m2] . ' ' . $y2;
        }
        if ($y1 === $y2) {
            return $d1 . ' ' . self::AYLAR[$m1] . ' – ' . $d2 . ' ' . self::AYLAR[$m2] . ' ' . $y2;
        }
        return self::tarihMetni($bas) . ' – ' . self::tarihMetni($bit);
    }

    /** PDF/denetim için düz özet. @return array{tur: string, ad: string, bas: string, bit: string, etiket: string, gunSayisi: int, bugunDahil: bool} */
    public function dizi(): array
    {
        return ['tur' => $this->tur, 'ad' => $this->ad(), 'bas' => $this->bas, 'bit' => $this->bit, 'etiket' => $this->etiket,
            'gunSayisi' => $this->gunSayisi(), 'bugunDahil' => $this->bugunuIcerir()];
    }
}
