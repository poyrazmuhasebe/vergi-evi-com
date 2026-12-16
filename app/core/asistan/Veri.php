<?php
declare(strict_types=1);

namespace App\Core\Asistan;

use App\Core\Cache;
use App\Core\Database;
use App\Core\Logger;
use App\Core\RateWidgets;
use App\Core\Request;
use App\Core\Settings;
use App\Core\WhatsApp;

/**
 * Sohbet asistanının istemciye giden verisi (GET /asistan/veri): etkin düğümler, çözülmüş mesajlar, seçenekler, WhatsApp bilgisi.
 *
 * - Mesajlar düz metindir: {{ad-alani:anahtar}} canlı değer yer tutucuları (RateWidgets) çözülür, HTML ve tablo yer tutucusu atılır.
 * - Bağlantı hedefleri path() ile alt klasör kurulumuna göre yazılır; düğüm seçeneğinin hedefi etkin bir düğüm değilse seçenek düşer
 *   (panelde kapatılan düğüme ölü düğme kalmasın).
 * - WhatsApp kapalı ya da numara geçersizse whatsapp.etkin = false: istemci 'whatsapp' türlü seçenekleri göstermez. Seçenekler veride
 *   kalır; açılınca ayrı içerik düzenlemesi gerekmez.
 * - Düğüm bölümü dosya önbelleğindedir. Anahtar veritabanı imzasını (sayı + son değişiklik) içerir: panel düzenlemesi ya da yeni
 *   tohum bir sonraki istekte görünür. Süre sınırı canlı değerlerin (oranlar, tarihler) güncel kalması içindir.
 */
final class Veri
{
    public const VARSAYILAN_BASLIK = 'Site Adı Yardım';
    /** Pencere notu: asistan kendini kişi ya da yapay zekâ olarak tanıtmaz. */
    public const NOT = 'Hazır yanıtlarla çalışır; WhatsApp’tan da yazabilirsiniz.';
    public const NOT_WHATSAPPSIZ = 'Hazır yanıtlarla çalışır.';
    public const VARSAYILAN_MESAJ_ONEK = 'Merhaba, Site Adı Yardım üzerinden yazıyorum.';
    public const ONBELLEK_SN = 600;

    /** @var array<string, mixed>|null istek içi ham veri */
    private static ?array $ham = null;
    private static ?string $imza = null;

    public static function aktif(): bool
    {
        return Settings::get('asistan_aktif', '1') === '1';
    }

    public static function baslik(): string
    {
        return trim(Settings::get('asistan_baslik', self::VARSAYILAN_BASLIK)) ?: self::VARSAYILAN_BASLIK;
    }

    /** @return array{etkin: bool, taban_url: string, mesaj_onek: string} */
    public static function whatsapp(): array
    {
        $numara = WhatsApp::normalize(Settings::get('whatsapp_numara'));
        $etkin = Settings::get('whatsapp_aktif', '1') === '1' && WhatsApp::isValid($numara);
        return ['etkin' => $etkin, 'taban_url' => $etkin ? 'https://wa.me/' . $numara : '',
            'mesaj_onek' => trim(Settings::get('whatsapp_mesaj')) ?: self::VARSAYILAN_MESAJ_ONEK];
    }

    /** Yalnız istek içi belleği bırakır (dosya önbelleği kalır): uzun süren süreçte ve testte yeni istek gibi davranmak için. */
    public static function yeniIstek(): void
    {
        self::$ham = null;
        self::$imza = null;
    }

    /** Önbellekleri bırakır (tohum, panel kaydı). */
    public static function gecersiz(): void
    {
        self::$ham = null;
        self::$imza = null;
        Cache::forget('asistan_veri');
        Cache::forget('asistan_niyet_dizini');
    }

    /**
     * İçeriğin tazelik imzası: düğüm/niyet sayısı ve son değişikliği, seçenek sayısı ve en büyük kimliği. Tablo yoksa ''.
     */
    public static function imza(): string
    {
        if (self::$imza !== null) {
            return self::$imza;
        }
        try {
            $r = Database::instance()->fetch('SELECT (SELECT COUNT(*) FROM asistan_dugum) AS a, (SELECT MAX(updated_at) FROM asistan_dugum) AS b,
                (SELECT COUNT(*) FROM asistan_secenek) AS c, (SELECT MAX(id) FROM asistan_secenek) AS d,
                (SELECT COUNT(*) FROM asistan_niyet) AS e, (SELECT MAX(updated_at) FROM asistan_niyet) AS f');
            return self::$imza = substr(sha1(implode('|', array_map('strval', array_values($r ?? [])))), 0, 12);
        } catch (\Throwable) {
            return self::$imza = '';
        }
    }

    /**
     * Veritabanındaki etkin düğümler (yer tutucular çözülmemiş) ve etkin niyetler.
     * @return array{dugumler: array<string, array{mesajlar: list<string>, secenekler: list<array{etiket: string, tur: string, hedef: string}>}>,
     *               niyetler: list<array{anahtar: string, ifadeler: list<string>, dugum: string, oncelik: int}>}
     */
    public static function ham(): array
    {
        if (self::$ham !== null) {
            return self::$ham;
        }
        $bos = ['dugumler' => [], 'niyetler' => []];
        try {
            $db = Database::instance();
            $dugumRows = $db->fetchAll('SELECT id, anahtar, mesajlar FROM asistan_dugum WHERE aktif = 1 ORDER BY sira, id');
            $secRows = $db->fetchAll('SELECT dugum_id, etiket, tur, hedef FROM asistan_secenek ORDER BY dugum_id, sira, id');
            $niyetRows = $db->fetchAll('SELECT anahtar, ifadeler, dugum_anahtar, oncelik FROM asistan_niyet WHERE aktif = 1 ORDER BY id');
        } catch (\Throwable) {
            return self::$ham = $bos; // tablolar henüz yok (veritabanı güncellemesi bekleniyor)
        }
        $idAnahtar = [];
        $dugumler = [];
        foreach ($dugumRows as $r) {
            $m = json_decode((string) $r['mesajlar'], true);
            $mesajlar = array_values(array_filter(array_map('strval', is_array($m) ? $m : [(string) $r['mesajlar']]), static fn ($x) => trim($x) !== ''));
            $idAnahtar[(int) $r['id']] = (string) $r['anahtar'];
            $dugumler[(string) $r['anahtar']] = ['mesajlar' => $mesajlar, 'secenekler' => []];
        }
        foreach ($secRows as $s) {
            $a = $idAnahtar[(int) $s['dugum_id']] ?? null;
            if ($a !== null) {
                $dugumler[$a]['secenekler'][] = ['etiket' => (string) $s['etiket'], 'tur' => (string) $s['tur'], 'hedef' => (string) $s['hedef']];
            }
        }
        $niyetler = [];
        foreach ($niyetRows as $n) {
            if (isset($dugumler[(string) $n['dugum_anahtar']])) {
                $niyetler[] = ['anahtar' => (string) $n['anahtar'], 'ifadeler' => Tohum::ifadeler((string) $n['ifadeler']),
                    'dugum' => (string) $n['dugum_anahtar'], 'oncelik' => (int) $n['oncelik']];
            }
        }
        return self::$ham = ['dugumler' => $dugumler, 'niyetler' => $niyetler];
    }

    /** İstemci verisi (sözleşme): {surum, baslik, not, whatsapp, dugumler}. */
    public static function veri(): array
    {
        $wa = self::whatsapp();
        $dugumler = self::dugumler();
        return ['surum' => substr(sha1(self::imza() . '|' . json_encode($dugumler, JSON_UNESCAPED_UNICODE)), 0, 12), 'baslik' => self::baslik(),
            // Boş düğüm listesi JSON'da [] değil {} olmalı: istemci onu anahtarlı nesne olarak okur
            'not' => $wa['etkin'] ? self::NOT : self::NOT_WHATSAPPSIZ, 'whatsapp' => $wa, 'dugumler' => $dugumler ?: new \stdClass()];
    }

    /** Çözülmüş düğümler (önbellekli). @return array<string, array{mesajlar: list<string>, secenekler: list<array>}> */
    public static function dugumler(): array
    {
        $anahtar = self::imza() . '|' . Request::basePath();
        $c = Cache::get('asistan_veri');
        if (is_array($c) && ($c['k'] ?? null) === $anahtar) {
            return $c['v'];
        }
        $out = [];
        $ham = self::ham()['dugumler'];
        foreach ($ham as $a => $d) {
            $mesajlar = array_values(array_filter(array_map([self::class, 'mesaj'], $d['mesajlar']), static fn ($m) => $m !== ''));
            $secenekler = [];
            foreach ($d['secenekler'] as $s) {
                $s = self::secenekCikti($s, $ham);
                if ($s !== null) {
                    $secenekler[] = $s;
                }
            }
            $out[$a] = ['mesajlar' => $mesajlar, 'secenekler' => $secenekler];
        }
        if ($out !== []) {
            Cache::set('asistan_veri', ['k' => $anahtar, 'v' => $out], self::ONBELLEK_SN);
        }
        return $out;
    }

    /** İstemciye giden seçenek; hedefi geçersizse null. */
    public static function secenekCikti(array $s, ?array $dugumler = null): ?array
    {
        $dugumler ??= self::ham()['dugumler'];
        $hedef = (string) $s['hedef'];
        switch ($s['tur']) {
            case 'dugum':
                if (!isset($dugumler[$hedef])) {
                    return null;
                }
                break;
            case 'baglanti':
                if (!Tohum::siteIciYol($hedef)) {
                    return null;
                }
                $hedef = path($hedef);
                break;
            case 'whatsapp':
                break;
            case 'cozuldu':
                $hedef = '';
                break;
            default:
                return null;
        }
        return ['etiket' => (string) $s['etiket'], 'tur' => (string) $s['tur'], 'hedef' => $hedef];
    }

    /** Mesaj: canlı değer yer tutucuları çözülmüş düz metin. Tablo yer tutucusu ve HTML atılır. */
    public static function mesaj(string $m): string
    {
        if (str_contains($m, '{{')) {
            $m = (string) preg_replace('/\{\{\s*tablo:[a-z0-9-]+\s*\}\}/', '', $m);
            try {
                $m = html_entity_decode(RateWidgets::apply($m), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            } catch (\Throwable $e) {
                Logger::error('Asistan mesajı yer tutucusu çözülemedi', ['hata' => mb_substr($e->getMessage(), 0, 120)]);
            }
        }
        // Yalnız etiket biçimi atılır: strip_tags "brüt < 33.030" gibi düz metnin geri kalanını da silerdi
        $m = (string) preg_replace('#</?[a-z][a-z0-9]*(?:\s[^<>]*)?/?>#i', '', $m);
        return trim((string) preg_replace('/[ \t]+/u', ' ', $m));
    }

    /**
     * Bağlam düğümünden seçeneklerle ulaşılan düğümler (kendisi dahil, en çok $derinlik adım). Bağlam, kullanıcının o an
     * bulunduğu dal: o daldaki niyetlere eşitlikte küçük öncelik verilir ("tavan" sorusu kıdem dalındaysa kıdem tavanı).
     * @return array<string, true>
     */
    public static function altDal(string $baglam, int $derinlik = 3): array
    {
        $dugumler = self::ham()['dugumler'];
        if (!isset($dugumler[$baglam]) || in_array($baglam, ['baslangic', 'anlasilamadi'], true)) {
            return [];
        }
        $gor = [$baglam => true];
        $sinir = [$baglam];
        for ($i = 0; $i < $derinlik && $sinir; $i++) {
            $yeni = [];
            foreach ($sinir as $a) {
                foreach ($dugumler[$a]['secenekler'] ?? [] as $s) {
                    if ($s['tur'] === 'dugum' && isset($dugumler[$s['hedef']]) && !isset($gor[$s['hedef']])) {
                        $gor[$s['hedef']] = true;
                        $yeni[] = $s['hedef'];
                    }
                }
            }
            $sinir = $yeni;
        }
        return $gor;
    }
}
