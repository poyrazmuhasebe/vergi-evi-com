<?php
declare(strict_types=1);

namespace App\Core\Arama;

use App\Core\AdminListe;
use App\Core\Database;
use App\Core\RateLimit;
use App\Core\Request;
use App\Core\Search;
use App\Core\TextMatch;

/**
 * Anonim arama günlüğü (tablo arama_kayitlari; migration 0068, KVKK Aydınlatma Metni satırı).
 * Yalnız normalleştirilmiş sorgu (≤ 80 karakter), sonuç sayısı, yüzey ve gün tutulur; IP, çerez, oturum ya da zaman damgası YOK.
 * Aynı gün + yüzey + sorgu tek satırdır, sayaç artar. 90 günden eski satırlar app/cli/bakim.php ile silinir.
 * Kişisel veri biçimli sorgular (sağlamalı TCKN/VKN, IBAN, e-posta, telefon, kart, aralıksız 10+ haneli sayı, IP; KisiselBicim) yazılmaz.
 * Yüzey 'sayfa' (/arama) her sorguyu, 'oneri' (yazarken öneri kutusu) yalnız sonuçsuz sorguları yazar: her tuş vuruşundaki
 * yarım kelimeler popüler listesini kirletmesin, öneri ucu her istekte veritabanına yazmasın. Salt rakamlı öneri sorguları
 * (yazılmakta olan kimlik/telefon numarası önekleri) hiç yazılmaz.
 *
 * Kötüye kullanıma dayanıklılık (IP saklamadan): /arama ve öneri ucu IP başına dakikada sınırlı (ToolController). Ek olarak
 * kayıt, RateLimit'in geçici sayaçlarıyla süzülür (dosya adı HMAC(IP) özeti, içerik yalnız zaman damgaları, 1 gün sonra silinir;
 * IP açık yazılmaz, arama_kayitlari ile ilişkilendirilmez):
 *  - aynı istemci aynı sorguyu günde en çok 1 kez saydırır → popüler listede sayaç ≈ o gün o sorguyu arayan istemci sayısı
 *    (tek kaynaklı tekrar şişirmesi etkisiz);
 *  - aynı istemciden saatte en çok ISTEMCI_SAAT kayıt (rastgele sorgu seli tabloyu şişiremez; arama yine çalışır, yalnız kaydedilmez);
 *  - site genelinde saatte en çok GENEL_SAAT kayıt (çok sayıda adres bloğuyla sayaç dosyası seli yapılamaz);
 *  - gün başına en çok GUNLUK_SATIR yeni satır (toplam üst sınır; aşılınca yalnız var olan satırların sayacı artar).
 * Panel popüler listesi ayrıca kaç farklı günde arandığını gösterir (tek günlük patlama ayırt edilir).
 */
final class Gunluk
{
    public const TABLO = 'arama_kayitlari';
    public const SAKLAMA_GUN = 90;
    public const ISTEMCI_SAAT = 30;
    public const GUNLUK_SATIR = 3000;
    /**
     * Site genelinde saatte en çok bu kadar kayıt sayaç dosyasına ulaşır. İstemci kotası /64 başınadır; çok sayıda adres bloğu olan
     * bir saldırgan her blokla yeni sayaç dosyaları (inode) açabilirdi. Tavan dolunca istemci ve tekillik dosyaları hiç açılmaz;
     * arama çalışmayı sürdürür, yalnız o saat kaydedilmez. Meşru trafik bu sayının çok altında.
     */
    public const GENEL_SAAT = 3000;
    public const GENEL_ANAHTAR = 'arama-kayit:genel';

    /**
     * Sorgu günlüğe yazılamayacak kadar hassas mı (kişisel veri BİÇİMİ: e-posta, IBAN, sağlamalı TCKN/VKN, telefon, Luhn'lu kart,
     * aralıksız 10+ hane, IP). Kural tek yerde: KisiselBicim::tur (görünmez biçim karakterleri atılır, NFKC, Unicode rakam; harfle
     * kesilmeyen öbeklerin her penceresi — TCKN ve önekli telefon düzenden bağımsız, VKN/kart yıl/tutar öbeği yoksa düzenden bağımsız).
     * Ayrık yıl + tutar ("asgari ücret 2026 22.104", "kdv 1.000.000") kaydedilir; dışarı verilen rapor 7+ haneli sayıyı yine gizler.
     */
    public static function hassas(string $q): bool
    {
        return KisiselBicim::tur($q) !== null;
    }

    /** Görüntü biçimi: Türkçe küçük harf, tek boşluk, en çok 80 karakter. */
    public static function normal(string $q): string
    {
        $q = (string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', mb_scrub($q, 'UTF-8'));
        $q = trim((string) preg_replace('/\s+/u', ' ', TextMatch::lower($q)));
        return mb_substr($q, 0, Search::MAX_QUERY);
    }

    /** Sorguyu günlüğe işler (kurallar sınıf açıklamasında). Hata sessizce yutulur: arama günlük yüzünden bozulmaz. */
    /**
     * @param string|null $istemci hız sınırı anahtarı (RateLimit::istemci); null: web isteğinde istemci IP'sinden türetilir,
     *                             komut satırında süzgeç uygulanmaz.
     */
    public static function kaydet(string $q, int $sonuc, string $yuzey, ?string $istemci = null): bool
    {
        $yuzey = $yuzey === 'sayfa' ? 'sayfa' : 'oneri';
        $n = self::normal($q);
        if (mb_strlen($n) < 2 || self::hassas($n) || ($yuzey === 'oneri' && ($sonuc > 0 || mb_strlen($n) < 3 || preg_match('/^[\d\s.\-\/+()]+$/', $n)))) {
            return false;
        }
        if ($istemci === null && PHP_SAPI !== 'cli') {
            $istemci = RateLimit::istemci(Request::clientIp());
        }
        if ($istemci !== null) {
            // Her farklı sorgu kendi tekillik sayaç dosyasını açar. Bu yüzden önce saatlik kota bakılır (aynı kilit altında): kota
            // doluysa tekillik dosyası hiç açılmaz; yoksa rastgele sorgu seli kota dolduktan sonra da diske dosya ekleyebilirdi.
            // İstemci başına saatte en çok ISTEMCI_SAAT + 1 dosya. Günün tekrarlanan sorgusu kotadan düşmez.
            $tekil = 'arama-kayit-q:' . $istemci . '|' . date('Y-m-d') . '|' . $yuzey . '|' . $n;
            if (!RateLimit::hitIf(self::GENEL_ANAHTAR, self::GENEL_SAAT, 3600, static fn (): bool => RateLimit::hitIf('arama-kayit:' . $istemci,
                self::ISTEMCI_SAAT, 3600, static fn (): bool => RateLimit::hit($tekil, 1, 86400)))) {
                return false;
            }
        }
        try {
            $db = Database::instance();
            $gun = date('Y-m-d');
            // Var olan satır: yalnız sayaç; yeni satır: günlük üst sınır altındaysa
            if ($db->query('UPDATE ' . self::TABLO . ' SET sayac = sayac + 1, sonuc = ? WHERE gun = ? AND yuzey = ? AND sorgu = ?',
                [$sonuc, $gun, $yuzey, $n])->rowCount() > 0) {
                return true;
            }
            if ((int) $db->value('SELECT COUNT(*) FROM ' . self::TABLO . ' WHERE gun = ?', [$gun]) >= self::GUNLUK_SATIR) {
                return false;
            }
            if ($db->driver() === 'sqlite') {
                $db->query('INSERT INTO ' . self::TABLO . ' (gun, yuzey, sorgu, sonuc, sayac) VALUES (?, ?, ?, ?, 1)
                    ON CONFLICT(gun, yuzey, sorgu) DO UPDATE SET sayac = sayac + 1, sonuc = excluded.sonuc', [$gun, $yuzey, $n, $sonuc]);
            } else {
                $db->query('INSERT INTO ' . self::TABLO . ' (gun, yuzey, sorgu, sonuc, sayac) VALUES (?, ?, ?, ?, 1)
                    ON DUPLICATE KEY UPDATE sayac = sayac + 1, sonuc = VALUES(sonuc)', [$gun, $yuzey, $n, $sonuc]);
            }
            return true;
        } catch (\Throwable) {
            return false; // tablo henüz yok (veritabanı güncellemesi bekleniyor) ya da veritabanı yok
        }
    }

    /** SAKLAMA_GUN'den eski kayıtları siler; silinen satır sayısı. */
    public static function temizle(Database $db, int $gun = self::SAKLAMA_GUN): int
    {
        return $db->delete(self::TABLO, 'gun < ?', [date('Y-m-d', strtotime('-' . max(1, $gun) . ' days'))]);
    }

    /** Panelde sorgu araması yapılırken taranan en çok aday sorgu (seçili sıralamada ilk N; AdminListe::sqlSuz). */
    public const ARAMA_SINIRI = 5000;
    /** Panel tarih aralıkları (gün sayısı; bugün dahil). 'ozel': bas/bit. */
    public const ARALIKLAR = ['bugun' => 'Bugün', '7' => 'Son 7 gün', '30' => 'Son 30 gün', '90' => 'Son 90 gün', 'ozel' => 'Özel aralık'];
    public const SIRALAR = ['adet' => 'Arama sayısı', 'son' => 'Son arama tarihi', 'sorgu' => 'Sorgu (A–Z)'];
    public const BOYUTLAR = [25, 50, 100];
    /** Seçili satır silmede tek istekte en çok sorgu. */
    public const SECIM_MAX = 500;

    /**
     * Özet (eski imza; testler ve geriye uyum): son $gun gün içinde en çok aranan ve sonuçsuz sorgular.
     * @return array{populer: list<array>, sonucsuz: list<array>, toplam: int, tekil: int}
     */
    public static function ozet(int $gun = 30, int $limit = 100, string $yuzey = ''): array
    {
        $f = ['aralik' => 'ozel', 'bas' => date('Y-m-d', strtotime('-' . max(1, $gun) . ' days')), 'bit' => '', 'yuzey' => $yuzey, 'sonucsuz' => ''];
        $k = self::kartlar($f, max(1, min(500, $limit)));
        return ['populer' => $k['populer'], 'sonucsuz' => $k['sonucsuz'], 'toplam' => $k['toplam'], 'tekil' => $k['tekil']];
    }

    /**
     * Süzgeç WHERE'i (parametreli): tarih aralığı, yüzey, yalnız sonuçsuz. $f: aralik, bas, bit, yuzey, sonucsuz.
     * @return array{0: string, 1: list<string>}
     */
    public static function kosul(array $f): array
    {
        [$bas, $bit] = self::tarihler($f);
        $w = [];
        $p = [];
        if ($bas !== '') {
            $w[] = 'gun >= ?';
            $p[] = $bas;
        }
        if ($bit !== '') {
            $w[] = 'gun <= ?';
            $p[] = $bit;
        }
        if (in_array($f['yuzey'] ?? '', ['sayfa', 'oneri'], true)) {
            $w[] = 'yuzey = ?';
            $p[] = $f['yuzey'];
        }
        if (($f['sonucsuz'] ?? '') === '1') {
            $w[] = 'sonuc = 0';
        }
        return [$w ? implode(' AND ', $w) : '1 = 1', $p];
    }

    /** @return array{0: string, 1: string} aralığın başlangıç ve bitiş günü (YYYY-AA-GG; boş: sınırsız) */
    public static function tarihler(array $f): array
    {
        $a = (string) ($f['aralik'] ?? '30');
        if ($a === 'ozel') {
            return [(string) ($f['bas'] ?? ''), (string) ($f['bit'] ?? '')];
        }
        $gun = $a === 'bugun' ? 1 : max(1, (int) $a);
        return [date('Y-m-d', strtotime('-' . ($gun - 1) . ' days')), ''];
    }

    /**
     * Özet kartları (seçili aralık/yüzey; arama kutusu ve sonuçsuz süzgeci hariç): toplam arama, tekil sorgu, sonuçsuz oranı,
     * en çok aranan ve en çok sonuçsuz $limit sorgu.
     * @return array{toplam: int, tekil: int, sonucsuz_adet: int, sonucsuz_oran: float, populer: list<array>, sonucsuz: list<array>}
     */
    public static function kartlar(array $f, int $limit = 10): array
    {
        $db = Database::instance();
        [$w, $p] = self::kosul(['sonucsuz' => ''] + $f);
        $t = self::TABLO;
        $lim = max(1, min(500, $limit));
        $toplam = (int) $db->value("SELECT COALESCE(SUM(sayac), 0) FROM {$t} WHERE {$w}", $p);
        $sonucsuz = (int) $db->value("SELECT COALESCE(SUM(sayac), 0) FROM {$t} WHERE {$w} AND sonuc = 0", $p);
        return [
            'toplam' => $toplam,
            'tekil' => (int) $db->value("SELECT COUNT(DISTINCT sorgu) FROM {$t} WHERE {$w}", $p),
            'sonucsuz_adet' => $sonucsuz,
            'sonucsuz_oran' => $toplam > 0 ? round(100 * $sonucsuz / $toplam, 1) : 0.0,
            'populer' => $db->fetchAll("SELECT sorgu, SUM(sayac) AS adet, COUNT(DISTINCT gun) AS gun_sayisi, MIN(sonuc) AS en_az, MAX(sonuc) AS en_cok, MAX(gun) AS son_gun
                FROM {$t} WHERE {$w} GROUP BY sorgu ORDER BY adet DESC, sorgu LIMIT {$lim}", $p),
            'sonucsuz' => $db->fetchAll("SELECT sorgu, SUM(sayac) AS adet, COUNT(DISTINCT gun) AS gun_sayisi, MAX(gun) AS son_gun
                FROM {$t} WHERE {$w} AND sonuc = 0 GROUP BY sorgu ORDER BY adet DESC, sorgu LIMIT {$lim}", $p),
        ];
    }

    /**
     * Sorgu listesi (sorgu başına toplanmış): süzgeç + sıralama; $q panelin ortak akıllı araması (AdminListe::sqlSuz — SQL ön
     * süzgeç + TextMatch son süzgeç). Sorgusuz: SQL sayfalama ($sinir/$atla); sorgulu: eşleşenlerin tamamı (en çok ARAMA_SINIRI aday),
     * sayfalama çağıranda. $sinir 0: sınırsız (CSV).
     * @return array{rows: list<array>, toplam: int, kesik: bool}
     */
    public static function liste(array $f, string $q, string $sira = 'adet', int $sinir = 0, int $atla = 0): array
    {
        $db = Database::instance();
        [$w, $p] = self::kosul($f);
        $order = match ($sira) {
            'son' => 'son_gun DESC, adet DESC, sorgu',
            'sorgu' => 'sorgu, adet DESC',
            default => 'adet DESC, sorgu',
        };
        $sql = 'SELECT sorgu, SUM(sayac) AS adet, COUNT(DISTINCT gun) AS gun_sayisi, MIN(sonuc) AS en_az, MAX(sonuc) AS en_cok, MAX(gun) AS son_gun, MIN(gun) AS ilk_gun FROM '
            . self::TABLO . " WHERE {$w}";
        if (trim($q) === '') {
            $toplam = (int) $db->value('SELECT COUNT(DISTINCT sorgu) FROM ' . self::TABLO . " WHERE {$w}", $p);
            // LIMIT/OFFSET tamsayıya zorlanmış değerlerdir
            $rows = $db->fetchAll($sql . " GROUP BY sorgu ORDER BY {$order}" . ($sinir > 0 ? ' LIMIT ' . (int) $sinir . ' OFFSET ' . max(0, (int) $atla) : ''), $p);
            return ['rows' => $rows, 'toplam' => $toplam, 'kesik' => false];
        }
        $getir = static fn (string $ek, array $ekP, int $lim): array => $db->fetchAll($sql . ($ek !== '' ? ' AND ' . $ek : '')
            . " GROUP BY sorgu ORDER BY {$order} LIMIT " . (int) $lim, array_merge($p, $ekP));
        $s = AdminListe::sqlSuz($q, 'sorgu', $getir, static fn ($r) => [(string) $r['sorgu']], self::ARAMA_SINIRI);
        return ['rows' => $s['rows'], 'toplam' => count($s['rows']), 'kesik' => $s['kesik']];
    }

    /**
     * Panel silme. $tur: 'tumu' (tablo), 'aralik' (kosul($f) — tarih aralığı + yüzey + sonuçsuz süzgeci), 'secili' ($sorgular, aynı
     * süzgeç içinde). Silinen satır (gün × yüzey × sorgu) sayısı döner.
     * @param list<string> $sorgular
     */
    public static function sil(string $tur, array $f = [], array $sorgular = []): int
    {
        $db = Database::instance();
        if ($tur === 'tumu') {
            return $db->delete(self::TABLO, '1 = 1', []);
        }
        [$w, $p] = self::kosul($f);
        if ($tur === 'secili') {
            $sorgular = array_values(array_unique(array_filter(array_map('strval', $sorgular), static fn ($s) => $s !== '')));
            if (!$sorgular) {
                return 0;
            }
            $w .= ' AND sorgu IN (' . implode(',', array_fill(0, count($sorgular), '?')) . ')';
            array_push($p, ...$sorgular);
        } elseif ($tur !== 'aralik') {
            return 0;
        }
        return $db->delete(self::TABLO, $w, $p);
    }

    /** Silinecek satır sayısı (onay adımında gösterilir); sil() ile aynı kapsam. */
    public static function sayi(string $tur, array $f = [], array $sorgular = []): int
    {
        $db = Database::instance();
        if ($tur === 'tumu') {
            return (int) $db->value('SELECT COUNT(*) FROM ' . self::TABLO);
        }
        [$w, $p] = self::kosul($f);
        if ($tur === 'secili') {
            if (!$sorgular) {
                return 0;
            }
            $w .= ' AND sorgu IN (' . implode(',', array_fill(0, count($sorgular), '?')) . ')';
            array_push($p, ...array_values($sorgular));
        }
        return (int) $db->value('SELECT COUNT(*) FROM ' . self::TABLO . " WHERE {$w}", $p);
    }
}
