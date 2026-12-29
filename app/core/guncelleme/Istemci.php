<?php
declare(strict_types=1);

namespace App\Core\Guncelleme;

/**
 * Otomatik güncellemenin TEK ağ çıkışı — güvenli HTTP istemcisi:
 *  - yalnız https, yalnız 443; kullanıcı:parola içeren adres yok; IP adresine doğrudan istek yok;
 *  - yalnız IZINLI alan adları (ve alt alanları); yönlendirme en çok 3 kez ve yalnız AYNI izinli kök alana;
 *  - DNS çözümü özel/ayrılmış ağa (127/8, 10/8, 172.16/12, 192.168/16, 169.254/16, 100.64/10, ::1 …) çıkıyorsa ret; bağlantı
 *    çözülen adrese sabitlenir (CURLOPT_RESOLVE; DNS yeniden bağlama saldırısına karşı);
 *  - önce IPv4; istek gönderilemeden bağlantı ya da TLS kurulamazsa (YEDEK_HATALARI) aynı süre sınırı içinde bir kez IPv6 denenir:
 *    aynı kurumun iki adresi farklı sunuculara çıkabiliyor ve biri sertifika zincirini eksik gönderebiliyor. Sertifika doğrulaması
 *    iki yolda da açıktır, IPv6 adresi de aynı özel ağ denetiminden geçer ve sabitlenir;
 *  - gövde ≤ 5 MB, toplam süre ≤ 8 sn; kullanıcı-ajanı genel (kişisel bilgi yok);
 *  - POST (post(): yalnız JSON gövde, ≤ 64 KB) aynı adres/SSRF/boyut/süre denetimlerinden geçer; POST'ta yönlendirme HİÇ izlenmez
 *    (3xx → ret: gövdenin başka adrese yeniden gönderilmesi ya da sessizce GET'e dönüşmesi önlenir);
 *  - XML yalnız xml() ile ve DOCTYPE/ENTITY reddedilerek, ağ erişimi kapalı (LIBXML_NONET) ayrıştırılır (XXE kapalı).
 * Testler gonder()'i ezen sahte alt sınıf kullanır: adres/yönlendirme denetimi yine bu sınıfta çalışır.
 */
class Istemci
{
    /** İzinli kök alan adları (alt alanlar dahil: data.tuik.gov.tr, evds3.tcmb.gov.tr …). */
    public const IZINLI = [
        'tuik.gov.tr',
        'tcmb.gov.tr',
        'gib.gov.tr',
        'sgk.gov.tr',
        'resmigazete.gov.tr',
        'hmb.gov.tr',
        'csgb.gov.tr',
        'ailevecalisma.gov.tr',
        'mevzuat.gov.tr',
        'bddk.org.tr',
    ];
    public const AZAMI_BAYT = 5 * 1024 * 1024;
    public const ZAMAN_ASIMI = 8;
    /** Bağlantı kurma zaman aşımı (sn; toplam süreden kısa olabilir). */
    public const BAGLANTI_ZAMAN_ASIMI = 5;
    /** IPv6 ile yeniden denenen curl hataları: 7 bağlanılamadı, 28 zaman aşımı, 35 TLS el sıkışması, 60 sertifika doğrulanamadı. */
    public const YEDEK_HATALARI = [7, 28, 35, 60];
    /** IPv6 denemesi için gereken en az kalan süre (sn). */
    public const YEDEK_ASGARI_SURE = 1.0;
    public const AZAMI_YONLENDIRME = 3;
    public const KULLANICI_AJANI = 'Mozilla/5.0 (compatible; OranGuncelleme/1.0)';
    /** POST isteğinin JSON gövdesi için üst sınır (bayt). */
    public const AZAMI_ISTEK_GOVDESI = 64 * 1024;

    /**
     * GET isteği. 2xx dışı yanıt, izinsiz adres ya da yönlendirme IstemciHatasi fırlatır.
     * @param array<string, string> $basliklar ek istek başlıkları (ör. API anahtarı; hata mesajlarına YAZILMAZ)
     */
    public function get(string $url, array $basliklar = []): Yanit
    {
        $kok = $this->dogrula($url);
        $baslangic = microtime(true);
        for ($i = 0; ; $i++) {
            $kalan = self::ZAMAN_ASIMI - (microtime(true) - $baslangic);
            if ($kalan <= 0) {
                throw new IstemciHatasi('Zaman aşımı (' . self::ZAMAN_ASIMI . ' sn).');
            }
            $y = $this->gonder($url, $basliklar, (int) max(1, ceil($kalan)));
            if (strlen($y->govde) > self::AZAMI_BAYT) {
                throw new IstemciHatasi('Yanıt çok büyük (en çok 5 MB).');
            }
            if ($y->durum >= 300 && $y->durum < 400) {
                if ($i >= self::AZAMI_YONLENDIRME) {
                    throw new IstemciHatasi('Çok fazla yönlendirme.');
                }
                $hedef = self::coz($url, $y->baslik('location'));
                if ($hedef === '' || $this->dogrula($hedef) !== $kok) {
                    throw new IstemciHatasi('Yönlendirme reddedildi: hedef aynı izinli alanda değil (' . self::hostOf($hedef) . ').');
                }
                $url = $hedef;
                continue;
            }
            if ($y->durum < 200 || $y->durum >= 300) {
                throw new IstemciHatasi('Kaynak HTTP ' . $y->durum . ' döndü (' . self::hostOf($url) . ').');
            }
            return $y;
        }
    }

    /**
     * JSON gövdeli POST isteği (ör. GİB portal API'si). get() ile aynı adres denetimi (https, 443, izin listesi, IP yok), aynı
     * yanıt boyutu ve süre sınırı; gövde ≤ AZAMI_ISTEK_GOVDESI; yönlendirme izlenmez (3xx → IstemciHatasi). Content-Type her zaman
     * application/json (çağıranın verdiği Content-Type yok sayılır).
     * @param array<mixed>|string $govde dizi → JSON'a çevrilir; metin → geçerli JSON olmalı
     * @param array<string, string> $basliklar ek istek başlıkları (hata mesajlarına YAZILMAZ)
     */
    public function post(string $url, array|string $govde, array $basliklar = []): Yanit
    {
        $this->dogrula($url);
        if (is_array($govde)) {
            $json = json_encode($govde, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($json === false) {
                throw new IstemciHatasi('İstek gövdesi JSON\'a çevrilemedi.');
            }
        } else {
            $json = $govde;
            json_decode($json, true, 64);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new IstemciHatasi('İstek gövdesi geçerli JSON değil.');
            }
        }
        if (strlen($json) > self::AZAMI_ISTEK_GOVDESI) {
            throw new IstemciHatasi('İstek gövdesi çok büyük (en çok 64 KB).');
        }
        $basliklar = array_filter($basliklar, static fn ($k): bool => strtolower((string) $k) !== 'content-type', ARRAY_FILTER_USE_KEY);
        $basliklar['Content-Type'] = 'application/json';
        $y = $this->gonderPost($url, $json, $basliklar, self::ZAMAN_ASIMI);
        if (strlen($y->govde) > self::AZAMI_BAYT) {
            throw new IstemciHatasi('Yanıt çok büyük (en çok 5 MB).');
        }
        if ($y->durum >= 300 && $y->durum < 400) {
            throw new IstemciHatasi('POST isteğinde yönlendirme izlenmez (HTTP ' . $y->durum . ', ' . self::hostOf($url) . ').');
        }
        if ($y->durum < 200 || $y->durum >= 300) {
            throw new IstemciHatasi('Kaynak HTTP ' . $y->durum . ' döndü (' . self::hostOf($url) . ').');
        }
        return $y;
    }

    /**
     * Adresi denetler; izinli kök alanı döndürür, değilse IstemciHatasi.
     * Kurallar: https, port yok ya da 443, kullanıcı bilgisi yok, ana makine IP değil ve izin listesinde.
     */
    public function dogrula(string $url): string
    {
        $p = parse_url($url);
        if (!is_array($p) || !isset($p['scheme'], $p['host'])) {
            throw new IstemciHatasi('Geçersiz adres.');
        }
        if (strtolower($p['scheme']) !== 'https') {
            throw new IstemciHatasi('Yalnız https adreslere istek yapılır.');
        }
        if (isset($p['user']) || isset($p['pass'])) {
            throw new IstemciHatasi('Kullanıcı bilgisi içeren adres reddedildi.');
        }
        if (isset($p['port']) && (int) $p['port'] !== 443) {
            throw new IstemciHatasi('Yalnız 443 numaralı porta istek yapılır.');
        }
        $host = strtolower(rtrim($p['host'], '.'));
        if (str_starts_with($host, '[') || filter_var($host, FILTER_VALIDATE_IP) !== false || preg_match('/^[0-9.]+$|^0x/i', $host)) {
            throw new IstemciHatasi('IP adresine doğrudan istek yapılmaz.');
        }
        if (!preg_match('/^[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)+$/', $host)) {
            throw new IstemciHatasi('Geçersiz alan adı.');
        }
        $kok = self::izinliKok($host);
        if ($kok === null) {
            throw new IstemciHatasi('Alan adı izin listesinde değil: ' . $host);
        }
        return $kok;
    }

    public static function izinliKok(string $host): ?string
    {
        $host = strtolower(rtrim($host, '.'));
        foreach (static::IZINLI as $d) {
            if ($host === $d || str_ends_with($host, '.' . $d)) {
                return $d;
            }
        }
        return null;
    }

    /** Özel, ayrılmış, yerel, bağlantı-yerel ya da paylaşımlı (CGNAT) adres mi? (SSRF: bu adreslere istek yapılmaz.) */
    public static function ozelIpMi(string $ip): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return true;
        }
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return true;
        }
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $n = ip2long($ip);
            foreach ([['100.64.0.0', 10], ['0.0.0.0', 8], ['127.0.0.0', 8], ['169.254.0.0', 16], ['192.0.0.0', 24], ['198.18.0.0', 15], ['224.0.0.0', 4], ['240.0.0.0', 4]] as [$net, $bits]) {
                $mask = -1 << (32 - $bits);
                if (($n & $mask) === (ip2long($net) & $mask)) {
                    return true;
                }
            }
            return false;
        }
        // IPv6'da yalnız küresel tekil adres alanı (2000::/3) kabul edilir: ::1, ::ffff:0:0/96, 64:ff9b::/96, fc00::/7, fe80::/10, ff00::/8
        // bunun dışındadır. İçindeki özel amaçlı bloklar (Teredo dahil 2001::/23, belge 2001:db8::/32 ve 3fff::/20, IPv4 taşıyan 6to4
        // 2002::/16) ayrıca reddedilir. Karşılaştırma ikili biçimde yapılır: aynı adresin farklı yazılışları denetimi atlatamaz.
        $b = (string) inet_pton($ip);
        $ilk32 = strlen($b) === 16 ? (int) unpack('N', $b)[1] : 0;
        return ($ilk32 >> 29) !== 1 || ($ilk32 >> 9) === (0x20010000 >> 9) || $ilk32 === 0x20010db8
            || ($ilk32 >> 16) === 0x2002 || ($ilk32 >> 12) === (0x3fff0000 >> 12);
    }

    /**
     * Ağ aktarımı (tek istek, yönlendirme izlenmez). Testlerde ezilir.
     * @param array<string, string> $basliklar
     */
    protected function gonder(string $url, array $basliklar, int $zamanAsimi): Yanit
    {
        return $this->aktar($url, $basliklar, $zamanAsimi, null);
    }

    /**
     * POST ağ aktarımı (tek istek, yönlendirme izlenmez). Testlerde ezilir (gonder()'den ayrı: eski sahte istemciler bozulmasın).
     * @param array<string, string> $basliklar
     */
    protected function gonderPost(string $url, string $govde, array $basliklar, int $zamanAsimi): Yanit
    {
        return $this->aktar($url, $basliklar, $zamanAsimi, $govde);
    }

    /**
     * Ortak aktarım: DNS çözümü ve özel ağ reddi, IPv4 denemesi, gerekirse kalan sürede tek IPv6 denemesi. $govde null → GET, değilse POST.
     * @param array<string, string> $basliklar
     */
    private function aktar(string $url, array $basliklar, int $zamanAsimi, ?string $govde): Yanit
    {
        if (!function_exists('curl_init')) {
            throw new IstemciHatasi('Sunucuda PHP curl eklentisi yok.');
        }
        $host = (string) parse_url($url, PHP_URL_HOST);
        $ipler = $this->adresler($host, false);
        if (!$ipler) {
            throw new IstemciHatasi('Alan adı çözülemedi: ' . $host);
        }
        foreach ($ipler as $ip) {
            if (self::ozelIpMi($ip)) {
                throw new IstemciHatasi('Alan adı özel/ayrılmış bir ağ adresine çözülüyor; istek yapılmadı.');
            }
        }
        $sinir = (float) min(self::ZAMAN_ASIMI, $zamanAsimi);
        $baslangic = microtime(true);
        $d = $this->tekDeneme($url, $basliklar, $sinir, $govde, $ipler[0]);
        $ek = '';
        // İstek sunucuya ulaşmışsa yeniden denenmez (POST iki kez işlenmesin; yavaş yanıtı adres değiştirmek hızlandırmaz).
        if (!$d['gonderildi'] && in_array($d['hata'], self::YEDEK_HATALARI, true)
            && $sinir - (microtime(true) - $baslangic) >= self::YEDEK_ASGARI_SURE) {
            $ip6 = $this->ipv6Adresi($host);
            $kalan = $sinir - (microtime(true) - $baslangic);
            if ($ip6 !== null && $kalan >= self::YEDEK_ASGARI_SURE) {
                $d6 = $this->tekDeneme($url, $basliklar, $kalan, $govde, $ip6);
                if ($d6['hata'] === 0 || $d6['asti']) {
                    $d = $d6;
                } else {
                    $ek = ' IPv6 denemesi de başarısız (curl ' . $d6['hata'] . ').';
                }
            }
        }
        if ($d['asti']) {
            throw new IstemciHatasi('Yanıt çok büyük (en çok 5 MB).');
        }
        if ($d['hata'] !== 0 || $d['yanit'] === null) {
            throw new IstemciHatasi(($d['hata'] === CURLE_OPERATION_TIMEDOUT ? self::zamanAsimiMesaji($d['baglandi'], $d['sure'], $host)
                : 'Bağlantı hatası (curl ' . $d['hata'] . ', ' . $host . ').') . $ek);
        }
        return $d['yanit'];
    }

    /** Alan adının denetlenmiş ilk IPv6 adresi; kayıt yoksa ya da adreslerden biri özel/ayrılmış ağdaysa null. */
    private function ipv6Adresi(string $host): ?string
    {
        $ipler = $this->adresler($host, true);
        foreach ($ipler as $ip) {
            if (self::ozelIpMi($ip)) {
                return null;
            }
        }
        return $ipler[0] ?? null;
    }

    /**
     * Alan adının DNS adresleri (denetlenmemiş). Testlerde ezilir.
     * @return list<string>
     */
    protected function adresler(string $host, bool $ipv6): array
    {
        if (!$ipv6) {
            return array_values(@gethostbynamel($host) ?: []);
        }
        if (!function_exists('dns_get_record')) {
            return []; // bazı paylaşımlı sunucularda kapalı: yalnız IPv4 ile devam
        }
        return array_values(array_filter(array_column(@dns_get_record($host, DNS_AAAA) ?: [], 'ipv6'), 'is_string'));
    }

    /**
     * Verilen (denetlenmiş) adrese sabitlenmiş tek curl isteği. Testlerde ezilir.
     * @param array<string, string> $basliklar
     * @return array{hata: int, yanit: ?Yanit, gonderildi: bool, baglandi: bool, sure: float, asti: bool}
     *         gonderildi: TLS kuruldu, istek sunucuya ulaşmış olabilir
     */
    protected function tekDeneme(string $url, array $basliklar, float $sure, ?string $govde, string $ip): array
    {
        $host = (string) parse_url($url, PHP_URL_HOST);
        $v6 = str_contains($ip, ':');
        $yanit = '';
        $asti = false;
        $hdr = [];
        $ch = curl_init($url);
        $h = ['Accept: application/json, application/xml, text/xml, text/csv, */*;q=0.5'];
        foreach ($basliklar as $k => $v) {
            $h[] = preg_replace('/[\r\n]/', '', $k . ': ' . $v);
        }
        curl_setopt_array($ch, [
            CURLOPT_RESOLVE => [$host . ':443:' . ($v6 ? '[' . $ip . ']' : $ip)],
            CURLOPT_IPRESOLVE => $v6 ? CURL_IPRESOLVE_V6 : CURL_IPRESOLVE_V4,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT_MS => (int) round($sure * 1000),
            CURLOPT_CONNECTTIMEOUT_MS => (int) round(min(self::BAGLANTI_ZAMAN_ASIMI, $sure) * 1000),
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT => self::KULLANICI_AJANI,
            CURLOPT_HTTPHEADER => $h,
            CURLOPT_ENCODING => '',
            CURLOPT_NOPROXY => '*',
            CURLOPT_HEADERFUNCTION => static function ($c, string $line) use (&$hdr): int {
                $p = strpos($line, ':');
                if ($p !== false) {
                    $hdr[strtolower(trim(substr($line, 0, $p)))] = trim(substr($line, $p + 1));
                }
                return strlen($line);
            },
            CURLOPT_WRITEFUNCTION => static function ($c, string $parca) use (&$yanit, &$asti): int {
                if (strlen($yanit) + strlen($parca) > self::AZAMI_BAYT) {
                    $asti = true;
                    return 0; // aktarımı keser
                }
                $yanit .= $parca;
                return strlen($parca);
            },
        ]);
        if ($govde !== null) {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $govde);
            $h[] = 'Expect:'; // 100-continue beklemesi yok
            curl_setopt($ch, CURLOPT_HTTPHEADER, $h);
        }
        if (defined('CURLOPT_PROTOCOLS_STR')) {
            curl_setopt($ch, CURLOPT_PROTOCOLS_STR, 'https');
        } else {
            curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS);
        }
        $ok = curl_exec($ch);
        $kod = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $hataNo = curl_errno($ch);
        $baglandi = (float) curl_getinfo($ch, CURLINFO_CONNECT_TIME) > 0.0;
        $tls = (float) curl_getinfo($ch, CURLINFO_APPCONNECT_TIME) > 0.0;
        $gecen = (float) curl_getinfo($ch, CURLINFO_TOTAL_TIME);
        curl_close($ch);
        if ($ok === false && $hataNo === 0) {
            $hataNo = CURLE_RECV_ERROR;
        }
        return ['hata' => $hataNo, 'yanit' => $hataNo === 0 ? new Yanit($kod, $yanit, $hdr, $url) : null, 'gonderildi' => $tls,
            'baglandi' => $baglandi, 'sure' => $gecen, 'asti' => $asti];
    }

    /** Zaman aşımı mesajı: bağlantı hiç kurulamadıysa bağlanma süresi, kurulduysa yanıt süresi aşılmıştır. */
    public static function zamanAsimiMesaji(bool $baglandi, float $sure, string $host): string
    {
        $sn = rtrim(rtrim(number_format($sure, 1, ',', ''), '0'), ',');
        return $baglandi
            ? 'Zaman aşımı: ' . $host . ' yanıtı süresinde tamamlamadı (' . $sn . ' sn; en çok ' . self::ZAMAN_ASIMI . ' sn).'
            : 'Bağlantı zaman aşımı: ' . $host . ' sunucusuna bağlanılamadı (' . $sn . ' sn; bağlanma sınırı ' . self::BAGLANTI_ZAMAN_ASIMI . ' sn).';
    }

    /** JSON gövdesini diziye çevirir; bozuksa IstemciHatasi. */
    public static function json(Yanit|string $y): array
    {
        $s = $y instanceof Yanit ? $y->govde : $y;
        $s = preg_replace('/^\xEF\xBB\xBF/', '', $s) ?? $s;
        $d = json_decode($s, true, 64);
        if (!is_array($d)) {
            throw new IstemciHatasi('Kaynak geçerli JSON döndürmedi.');
        }
        return $d;
    }

    /** XML'i XXE'ye kapalı biçimde ayrıştırır: DOCTYPE/ENTITY bildirimi içeren belge reddedilir, ağ erişimi kapalı. */
    public static function xml(Yanit|string $y): \SimpleXMLElement
    {
        $s = $y instanceof Yanit ? $y->govde : $y;
        // DOCTYPE/ENTITY araması baytta yapılır: UTF-16/32 (BOM ya da boş bayt) gibi UTF-8 dışı kodlamalar bu denetimi atlatabileceği için
        // önce reddedilir; UTF-8 BOM atılır. Bildirimde UTF-8 dışı encoding (ör. ISO-8859-9) de reddedilir (resmî kaynaklar UTF-8 sunar).
        $s = preg_replace('/^\xEF\xBB\xBF/', '', $s) ?? $s;
        if (str_contains($s, "\0") || preg_match('/^(\xFE\xFF|\xFF\xFE)/', $s) || !mb_check_encoding($s, 'UTF-8')
            || (preg_match('/^<\?xml[^>]*encoding\s*=\s*["\']([^"\']+)["\']/i', $s, $m) && !in_array(strtolower($m[1]), ['utf-8', 'utf8', 'us-ascii'], true))) {
            throw new IstemciHatasi('XML belgesi UTF-8 değil; güvenlik nedeniyle reddedildi.');
        }
        if (preg_match('/<!\s*(DOCTYPE|ENTITY)/i', $s)) {
            throw new IstemciHatasi('XML belgesi DOCTYPE/ENTITY içeriyor; güvenlik nedeniyle reddedildi.');
        }
        $onceki = libxml_use_internal_errors(true);
        try {
            $x = simplexml_load_string($s, \SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($onceki);
        }
        if ($x === false) {
            throw new IstemciHatasi('Kaynak geçerli XML döndürmedi.');
        }
        return $x;
    }

    /** Göreli Location başlığını mutlak adrese çevirir. */
    private static function coz(string $taban, string $konum): string
    {
        $konum = trim($konum);
        if ($konum === '') {
            return '';
        }
        if (preg_match('#^[a-z][a-z0-9+.-]*://#i', $konum)) {
            return $konum;
        }
        $p = parse_url($taban);
        $kok = ($p['scheme'] ?? 'https') . '://' . ($p['host'] ?? '');
        if (str_starts_with($konum, '//')) {
            return ($p['scheme'] ?? 'https') . ':' . $konum;
        }
        if (str_starts_with($konum, '/')) {
            return $kok . $konum;
        }
        $dir = preg_replace('#/[^/]*$#', '/', $p['path'] ?? '/');
        return $kok . $dir . $konum;
    }

    private static function hostOf(string $url): string
    {
        return (string) (parse_url($url, PHP_URL_HOST) ?? '?');
    }
}
