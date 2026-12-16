<?php
declare(strict_types=1);

namespace App\Core\Asistan;

use App\Core\Arama\KisiselBicim;
use App\Core\Database;
use App\Core\RateLimit;
use App\Core\Request;
use App\Core\TextMatch;

/**
 * Asistanın anonim sayaçları: anlaşılamayan sorular (asistan_bulunamayan) ve günlük olaylar (asistan_olay).
 *
 * Anlaşılamayan soru ham saklanmaz: rakamlar (kimlik, telefon, IBAN, tutar) silinir, e-posta biçimli sözcük atılır, gizlenmiş
 * e-posta yazımı ("ad at gmail dot com") içeren soru hiç yazılmaz; Türkçe küçük harf, en çok 120 karakter. Aynı maskeli metin
 * tek satırdır, sayaç artar. IP, çerez, oturum, saat yok (ilk/son görülme yalnız gün).
 * Kişisel bilgi içerebilecek soru hiç yazılmaz (kisiselOlabilir): özel ad olabilecek sözcük, sağlık ya da aile terimi, harfleri
 * boşlukla ayrılmış yazım. Kural bilerek kaba tutuldu: kaçan bir adın saklanmasındansa yararlı bir sorunun kaybı yeğlenir.
 * Kötüye kullanıma karşı: istemci başına saatte ISTEMCI_SAAT yazım (RateLimit sayacı; IP özetlenir), toplam EN_COK_SATIR satır
 * (aşılınca yalnız var olan satırların sayacı artar).
 */
final class Kayit
{
    public const OLAYLAR = ['acildi', 'cozuldu', 'whatsapp', 'baglanti', 'bulunamadi'];
    /** İstemcinin GET /asistan/olay ile gönderebileceği olaylar ('bulunamadi' yalnız sunucuda sayılır). */
    public const ISTEMCI_OLAYLARI = ['acildi', 'cozuldu', 'whatsapp', 'baglanti'];
    public const METIN_EN_COK = 120;
    public const ISTEMCI_SAAT = 20;
    public const EN_COK_SATIR = 5000;
    /** Saklama süresi (gün): bakım bundan eski kayıtları siler (temizle). */
    public const SAKLAMA_GUN = 365;
    /** Sağlık ve aile terimleri (katlanmış; sözcük bu köklerle başlıyorsa): özel nitelikli ya da üçüncü kişiye ait bilgi işareti. */
    public const HASSAS = ['hasta', 'hastane', 'teshis', 'kanser', 'ameliyat', 'tedavi', 'ilac', 'psikiyatr', 'psikolog', 'depresyon', 'hamile',
        'gebe', 'kemoterapi', 'diyaliz', 'bosan', 'nafaka', 'velayet', 'aldat', 'esim', 'esimin', 'kocam', 'kizim', 'oglum',
        'annem', 'babam', 'cocugum', 'kardesim', 'nisanli', 'sevgili'];
    /** Sık ad ve hitaplar (katlanmış, tam sözcük): küçük harfle yazılmış ad-soyadı da yakalamak için. */
    public const ADLAR = ['bey', 'hanim', 'hanimefendi', 'beyefendi', 'mehmet', 'ahmet', 'mustafa', 'ali', 'huseyin', 'hasan', 'ibrahim', 'ismail',
        'osman', 'yusuf', 'murat', 'omer', 'ramazan', 'halil', 'suleyman', 'abdullah', 'mahmut', 'recep', 'kemal', 'fatih', 'emre', 'burak',
        'mert', 'eren', 'hakan', 'serkan', 'onur', 'baris', 'volkan', 'yasin', 'enes', 'emir', 'kerem', 'cem', 'tolga', 'orhan', 'selim',
        'fatma', 'ayse', 'emine', 'hatice', 'zeynep', 'elif', 'meryem', 'sultan', 'hacer', 'esra', 'merve', 'busra', 'kubra', 'ozlem', 'yasemin',
        'zehra', 'leyla', 'sevgi', 'derya', 'gul', 'aysel', 'hulya', 'filiz', 'tugba', 'ebru', 'seda', 'gamze', 'melek', 'songul', 'nurcan',
        'yilmaz', 'kaya', 'sahin', 'celik', 'yildiz', 'yildirim', 'ozturk', 'aydin', 'ozdemir', 'arslan', 'dogan', 'kilic', 'aslan',
        'cetin', 'koc', 'kurt', 'ozkan', 'simsek', 'polat', 'korkmaz', 'erdogan'];

    /**
     * Soru kişisel bilgi içerebilir mi: (1) ilk sözcük dışında büyük harfle başlayan ve asistanın sözlüğünde (niyet ifadeleri,
     * genel sözcükler) geçmeyen sözcük — özel ad olabilir; (2) sık ad/soyad ya da hitap (bey, hanım); (3) sağlık ya da aile
     * terimi; (4) art arda üç tek harfli sözcük ("a h m e t") — gizlenmiş ad ya da adres.
     */
    public static function kisiselOlabilir(string $q): bool
    {
        $sozluk = Eslestirici::sozluk();
        $tek = 0;
        foreach (array_values(preg_split('/[^\p{L}\p{N}]+/u', $q, -1, PREG_SPLIT_NO_EMPTY) ?: []) as $i => $w) {
            $f = TextMatch::fold($w);
            $tek = mb_strlen($w) === 1 ? $tek + 1 : 0;
            if ($tek >= 3 || in_array($f, self::ADLAR, true)) {
                return true;
            }
            foreach (self::HASSAS as $h) {
                if (str_starts_with($f, $h)) {
                    return true;
                }
            }
            $buyuk = preg_match('/^\p{Lu}/u', $w) === 1;
            if ($i > 0 && $buyuk && $f !== '' && !ctype_digit($f) && !isset($sozluk[$f]) && !isset($sozluk[TextMatch::stemKey($f)])
                && !(mb_strlen($w) <= 5 && mb_strtoupper($w, 'UTF-8') === $w)) { // KDV, SGK, ÖTV gibi kısaltmalar ad değildir
                return true;
            }
        }
        return false;
    }

    /** Saklanabilir maskeli metin; saklanmayacaksa null. */
    public static function maske(string $q): ?string
    {
        if (self::kisiselOlabilir($q)) {
            return null;
        }
        $m = TextMatch::lower(KisiselBicim::metin($q));
        if (KisiselBicim::epostaGizli($m, false)) {
            return null;
        }
        $m = (string) preg_replace('/\S*[@＠﹫]\S*/u', ' ', $m);
        $m = (string) preg_replace('/\p{N}+/u', ' ', $m);
        // Rakamlar silinince kalan ayırıcı yığınları ("( ) - -", "%", "tr  ") tek boşluğa iner
        $m = (string) preg_replace('/[\p{C}]+/u', ' ', $m);
        $m = (string) preg_replace('/(?<=\s|^)[^\p{L}\s]+(?=\s|$)/u', ' ', $m);
        $m = trim((string) preg_replace('/\s+/u', ' ', $m));
        $m = mb_substr($m, 0, self::METIN_EN_COK);
        return mb_strlen(trim($m)) >= 3 && preg_match('/\p{L}/u', $m) ? trim($m) : null;
    }

    /** Anlaşılamayan soruyu sayar. Yazıldıysa true. Hata sessizce yutulur (yanıt sayaç yüzünden bozulmaz). */
    public static function bulunamayan(string $q, ?string $istemci = null): bool
    {
        $metin = self::maske($q);
        if ($metin === null) {
            return false;
        }
        if ($istemci === null && PHP_SAPI !== 'cli') {
            $istemci = RateLimit::istemci(Request::clientIp());
        }
        if ($istemci !== null && !RateLimit::hit('asistan-bulunamayan:' . $istemci, self::ISTEMCI_SAAT, 3600)) {
            return false;
        }
        try {
            $db = Database::instance();
            $gun = date('Y-m-d');
            if ($db->query('UPDATE asistan_bulunamayan SET sayi = sayi + 1, son_gorulme = ? WHERE metin = ?', [$gun, $metin])->rowCount() > 0) {
                return true;
            }
            if ((int) $db->value('SELECT COUNT(*) FROM asistan_bulunamayan') >= self::EN_COK_SATIR) {
                return false;
            }
            $guncelle = $db->driver() === 'sqlite' ? 'ON CONFLICT(metin) DO UPDATE SET sayi = sayi + 1, son_gorulme = excluded.son_gorulme'
                : 'ON DUPLICATE KEY UPDATE sayi = sayi + 1, son_gorulme = VALUES(son_gorulme)';
            $db->query('INSERT INTO asistan_bulunamayan (metin, sayi, ilk_gorulme, son_gorulme) VALUES (?, 1, ?, ?) ' . $guncelle, [$metin, $gun, $gun]);
            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /** Saklama süresi dolan anlaşılamayan soruları siler (son görülmesi SAKLAMA_GUN günden eski). Silinen satır sayısı. */
    public static function temizle(?Database $db = null): int
    {
        $db ??= Database::instance();
        return $db->query('DELETE FROM asistan_bulunamayan WHERE son_gorulme < ?', [date('Y-m-d', strtotime('-' . self::SAKLAMA_GUN . ' days'))])->rowCount();
    }

    /** Günlük olay sayacı (+1). Bilinmeyen olay ya da geçersiz düğüm anahtarı yazılmaz. */
    public static function olay(string $dugum, string $olay): bool
    {
        if (!in_array($olay, self::OLAYLAR, true) || ($dugum !== '' && !preg_match(Tohum::ANAHTAR_DESENI, $dugum))) {
            return false;
        }
        try {
            $db = Database::instance();
            $gun = date('Y-m-d');
            if ($db->query('UPDATE asistan_olay SET sayi = sayi + 1 WHERE gun = ? AND dugum_anahtar = ? AND olay = ?', [$gun, $dugum, $olay])->rowCount() > 0) {
                return true;
            }
            $guncelle = $db->driver() === 'sqlite' ? 'ON CONFLICT(gun, dugum_anahtar, olay) DO UPDATE SET sayi = sayi + 1'
                : 'ON DUPLICATE KEY UPDATE sayi = sayi + 1';
            $db->query('INSERT INTO asistan_olay (gun, dugum_anahtar, olay, sayi) VALUES (?, ?, ?, 1) ' . $guncelle, [$gun, $dugum, $olay]);
            return true;
        } catch (\Throwable) {
            return false;
        }
    }
}
