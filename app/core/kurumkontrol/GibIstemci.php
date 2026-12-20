<?php
declare(strict_types=1);

namespace App\Core\KurumKontrol;

/**
 * GİB "Adres ve Telefon Bilgileri" sayfasının (istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri) kendi çağırdığı veri uçlarına
 * yavaş, tek bağlantılı istemci. Sayfanın robots.txt'si taramayı kapatıyor; bu rehber için tanınan istisnanın koşulları burada zorunlu:
 *  - tek süreç, paralel istek yok; istekler arası 4–9 sn rastgele bekleme; her 40 istekte 60–120 sn mola;
 *  - proxy, IP döndürme, CAPTCHA çözme yok; yeniden deneme yok;
 *  - 403/429/5xx (200 dışı her durum), CAPTCHA izi, JSON olmayan ya da beklenen biçimde olmayan yanıt, ağ hatası → TaramaDurdu.
 * İstekler sayfanın gönderdiği biçimde: masaüstü Chrome kullanıcı ajanı, Origin/Referer istanbul.gib.gov.tr, JSON gövde.
 * Testler taşıyıcıyı (ağ) ve bekleme işlevini değiştirir; gerçek ağ yalnız varsayılan taşıyıcıyla.
 */
final class GibIstemci
{
    public const API = 'https://gib.gov.tr/api/gibportal/';
    public const SAYFA = 'https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri';
    public const UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';
    public const BEKLE_MIN = 4.0;
    public const BEKLE_MAX = 9.0;
    public const MOLA_ARALIGI = 40;
    public const MOLA_MIN = 60.0;
    public const MOLA_MAX = 120.0;

    /** @var callable(string, string, list<string>, ?string): array{0: int, 1: string, 2: string} yöntem, url, başlıklar, gövde → [durum, içerik türü, gövde] */
    private $tasiyici;
    /** @var callable(float): void */
    private $uyu;
    private bool $ilkIstek = true;

    /** @param int $istek önceki koşulardan devralınan istek sayısı (mola düzeni kaldığı yerden sürer) */
    public function __construct(?callable $tasiyici = null, ?callable $uyu = null, private int $istek = 0)
    {
        $this->tasiyici = $tasiyici ?? [self::class, 'curl'];
        $this->uyu = $uyu ?? static function (float $sn): void {
            usleep((int) round($sn * 1e6));
        };
    }

    public function istekSayisi(): int
    {
        return $this->istek;
    }

    /** @return list<array{ilkod: string, il: string, ilDisplayName: string}> */
    public function ilListesi(): array
    {
        $j = $this->istek('GET', 'map/listIlBilgi', null);
        $out = [];
        foreach ($this->liste($j, 'il listesi') as $x) {
            if (!is_array($x) || !isset($x['ilkod'], $x['il']) || !is_string($x['il'])) {
                throw new TaramaDurdu('il listesi beklenen biçimde değil');
            }
            $out[] = ['ilkod' => (string) $x['ilkod'], 'il' => $x['il'], 'ilDisplayName' => (string) ($x['ilDisplayName'] ?? $x['il'])];
        }
        return $out;
    }

    /** @return list<string> katman adları */
    public function katmanlar(string $il): array
    {
        $j = $this->istek('POST', 'katman/listAll?sortFieldName=title&sortType=ASC', ['ilkodu' => $il]);
        $out = [];
        foreach ($this->liste($j, 'katman listesi') as $k) {
            if (!is_array($k) || !is_string($k['title'] ?? null)) {
                throw new TaramaDurdu("katman listesi beklenen biçimde değil ({$il})");
            }
            $out[] = $k['title'];
        }
        return $out;
    }

    /** @return list<array<string, mixed>> birimler (vdKodu, vdAdi, vdUzunAdi …) */
    public function birimler(string $il, string $katman): array
    {
        $j = $this->istek('POST', 'birim/listWithSicil', ['ilkodu' => $il, 'title' => $katman]);
        $out = [];
        foreach ($this->liste($j, 'birim listesi') as $b) {
            if (!is_array($b) || !is_string($b['vdUzunAdi'] ?? null)) {
                throw new TaramaDurdu("birim listesi beklenen biçimde değil ({$il} / {$katman})");
            }
            // Kayıt kimliği gibi alanlar alınmaz; yalnız ayrıştırmanın kullandığı alanlar
            $out[] = ['vdKodu' => (string) ($b['vdKodu'] ?? ''), 'vdAdi' => (string) ($b['vdAdi'] ?? ''), 'vdUzunAdi' => $b['vdUzunAdi'],
                'vdIlAdi' => (string) ($b['vdIlAdi'] ?? '')];
        }
        return $out;
    }

    /** Birimin adres/telefon kaydı; GİB'de kayıt yoksa null (arayüz de boş gösterir). */
    public function adres(string $il, string $birimTitle): ?array
    {
        $j = $this->istek('POST', 'adres/getAdresFromBirim', ['ilkodu' => $il, 'birimTitle' => $birimTitle]);
        if (!array_key_exists('resultContainer', $j)) {
            throw new TaramaDurdu("adres yanıtı beklenen biçimde değil ({$il} / {$birimTitle})");
        }
        $r = $j['resultContainer'];
        if ($r === null) {
            return null;
        }
        if (!is_array($r)) {
            throw new TaramaDurdu("adres yanıtı beklenen biçimde değil ({$il} / {$birimTitle})");
        }
        $al = static fn (array $x, array $alanlar): array => array_intersect_key($x, array_flip($alanlar));
        $temel = ['title', 'adres', 'telefon', 'fax', 'eposta', 'updated_at'];
        $y = $al($r, $temel);
        foreach (['birimAdresDetayList' => ['title', 'telefon', 'telefon2', 'fax'], 'subeAdresList' => ['title', 'adres', 'telefon', 'fax']] as $k => $alanlar) {
            $y[$k] = is_array($r[$k] ?? null) ? array_values(array_map(static fn ($s) => is_array($s) ? $al($s, $alanlar) : [], $r[$k])) : null;
        }
        return $y;
    }

    private function liste(array $j, string $ne): array
    {
        if (!array_key_exists('resultContainer', $j) || !is_array($j['resultContainer'] ?? [])) {
            throw new TaramaDurdu("{$ne} beklenen biçimde değil");
        }
        return array_values((array) ($j['resultContainer'] ?? []));
    }

    /** Yavaşlık kuralı + durma koşulları; başarılı yanıtın JSON'u. */
    private function istek(string $yontem, string $yol, ?array $govde): array
    {
        if (!$this->ilkIstek) {
            if ($this->istek > 0 && $this->istek % self::MOLA_ARALIGI === 0) {
                ($this->uyu)(self::rastgele(self::MOLA_MIN, self::MOLA_MAX));
            }
            ($this->uyu)(self::rastgele(self::BEKLE_MIN, self::BEKLE_MAX));
        }
        $this->ilkIstek = false;
        $basliklar = ['Accept: application/json, text/plain, */*', 'Accept-Language: tr-TR,tr;q=0.9,en;q=0.8',
            'Origin: https://istanbul.gib.gov.tr', 'Referer: ' . self::SAYFA];
        $body = null;
        if ($govde !== null) {
            $basliklar[] = 'Content-Type: application/json';
            $body = (string) json_encode($govde, JSON_UNESCAPED_UNICODE);
        }
        $this->istek++;
        try {
            [$durum, $tur, $metin] = ($this->tasiyici)($yontem, self::API . $yol, $basliklar, $body);
        } catch (\Throwable $e) {
            throw new TaramaDurdu('ağ hatası: ' . mb_substr($e->getMessage(), 0, 200));
        }
        $ozet = self::ozet($yol, $govde);
        if ($durum !== 200) {
            throw new TaramaDurdu("HTTP {$durum}: {$ozet}");
        }
        if (stripos(substr($metin, 0, 5000), 'captcha') !== false) {
            throw new TaramaDurdu("CAPTCHA izi: {$ozet}");
        }
        $j = json_decode($metin, true);
        if (!is_array($j)) {
            throw new TaramaDurdu("JSON olmayan yanıt ({$tur}): {$ozet}");
        }
        return $j;
    }

    private static function ozet(string $yol, ?array $govde): string
    {
        return strtok($yol, '?') . ($govde !== null ? ' ' . mb_substr((string) json_encode($govde, JSON_UNESCAPED_UNICODE), 0, 160) : '');
    }

    private static function rastgele(float $a, float $b): float
    {
        return $a + (mt_rand() / mt_getrandmax()) * ($b - $a);
    }

    /** @return array{0: int, 1: string, 2: string} */
    public static function curl(string $yontem, string $url, array $basliklar, ?string $govde): array
    {
        $ch = curl_init($url);
        $o = [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $basliklar, CURLOPT_USERAGENT => self::UA, CURLOPT_TIMEOUT => 45,
            CURLOPT_CONNECTTIMEOUT => 15, CURLOPT_ENCODING => '', CURLOPT_FOLLOWLOCATION => false, CURLOPT_CUSTOMREQUEST => $yontem,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS];
        if ($govde !== null) {
            $o[CURLOPT_POSTFIELDS] = $govde;
        }
        curl_setopt_array($ch, $o);
        $metin = curl_exec($ch);
        if ($metin === false) {
            $hata = curl_error($ch);
            curl_close($ch);
            throw new \RuntimeException($hata !== '' ? $hata : 'bağlantı kurulamadı');
        }
        $durum = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $tur = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        curl_close($ch);
        return [$durum, $tur, (string) $metin];
    }
}
