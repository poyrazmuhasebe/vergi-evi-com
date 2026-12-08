<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Beyanname ve ödeme takvimi (/beyanname-takvimi): tarih kaydırma (VUK md. 18), Türkçe tarih biçimi, .ics üretimi (RFC 5545)
 * ve `takvim` tablosu erişimi. Tarih/ics metotları saf işlevlerdir; veritabanı gerektirmez (dev/tests/_takvim.php).
 *
 * Kaydırma kuralı: son gün hafta sonuna (Cumartesi/Pazar) ya da tam gün resmî tatile denk gelirse süre izleyen ilk iş gününe uzar
 * (VUK md. 18; SGK primlerinde de aynı uygulama). Arife ve 28 Ekim yarım gün tatildir; GİB uygulamasında süre bu günlerde uzamaz
 * (ör. Eylül 2026 KDV beyannamesi 28 Ekim 2026 arife gününde sona erdi), bu yüzden yarım günler iş günü sayılır.
 */
final class Takvim
{
    public const TURLER = [
        'kdv' => 'KDV',
        'muhtasar' => 'Muhtasar ve Prim Hizmet',
        'damga' => 'Damga Vergisi',
        'gecici' => 'Geçici Vergi',
        'gelir' => 'Gelir Vergisi',
        'kurumlar' => 'Kurumlar Vergisi',
        'sgk' => 'SGK',
        'babs' => 'Ba-Bs',
        'edefter' => 'e-Defter',
        'defter' => 'Defter Tasdiki',
        'otv' => 'ÖTV',
        'bsmv' => 'BSMV',
        'kkdf' => 'KKDF',
        'oiv' => 'Özel İletişim Vergisi',
        'dhv' => 'Dijital Hizmet Vergisi',
        'konaklama' => 'Konaklama Vergisi',
        'turizm' => 'Turizm Payı',
        'sov' => 'Şans Oyunları Vergisi',
        'gkkp' => 'Geri Kazanım Katılım Payı',
        'haberlesme' => 'Haberleşme Vergisi',
        'yakv' => 'Yerel Asgari Tamamlayıcı KV',
        'kakv' => 'Küresel Asgari Tamamlayıcı KV',
        'yapilandirma' => 'Yapılandırma Taksiti (7440)',
        'diger' => 'Diğer',
    ];

    /** Kitle süzgeci (/beyanname-takvimi?kitle=): genel kullanıcı sektörel yükümlülüklerde boğulmasın. Kod => [ad, türler]. */
    public const KITLELER = [
        // 7440 yapılandırma taksitleri genel kitlede: sektöre bağlı değil; vergi ve SGK borcunu yapılandıran her tür mükellefi (gerçek kişi dahil) ilgilendirir
        'genel' => ['Genel (tüm mükellefler)', ['kdv', 'muhtasar', 'damga', 'gecici', 'gelir', 'kurumlar', 'sgk', 'babs', 'edefter', 'defter', 'diger', 'yapilandirma']],
        'otv' => ['ÖTV mükellefleri', ['otv']],
        'finans' => ['Banka, sigorta ve finans', ['bsmv', 'kkdf']],
        'turizm' => ['Turizm ve konaklama', ['konaklama', 'turizm']],
        'dijital' => ['Dijital hizmet ve iletişim', ['dhv', 'oiv', 'haberlesme']],
        'sektorel' => ['Diğer sektörel (şans oyunları, geri kazanım)', ['sov', 'gkkp']],
        // Yerel ve küresel asgari tamamlayıcı KV yalnız konsolide hasılatı 750 milyon avroyu aşan çok uluslu grupları ilgilendirir (KVK ek md. 1)
        'cokuluslu' => ['Çok uluslu gruplar (küresel asgari vergi)', ['yakv', 'kakv']],
    ];

    /** Türün kitlesi (tanımsız tür: genel). */
    public static function kitle(string $tur): string
    {
        foreach (self::KITLELER as $k => [, $turler]) {
            if (in_array($tur, $turler, true)) {
                return $k;
            }
        }
        return 'genel';
    }

    /** Kayıt GİB duyurusu/takvimiyle teyit gerektiriyor mu (sayfada "Teyit edilmeli" rozeti). */
    public static function teyitGerekli(array $r): bool
    {
        $a = (string) ($r['aciklama'] ?? '');
        return str_contains($a, 'GİB takvimi yayımlanınca teyit edilmelidir') || str_contains($a, 'GİB duyurusuyla teyit edilmelidir');
    }

    public const AYLAR = [1 => 'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
    public const GUNLER = [1 => 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi', 'Pazar'];

    /**
     * Dinî bayramların 1. günü — YALNIZ YEDEK/VARSAYILAN. Asıl kaynak `isgunu_dini_bayramlar` ayarıdır (Site Ayarları → Yıllık
     * Parametreler; otomatik güncelleme de oraya yazar); okumak için her yerde self::bayramlar() kullanılır. Bu dizi, ayar
     * okunamadığında (DB'siz komut satırı, bozuk JSON) ve ayarda bulunmayan yıllar için devreye girer. Isgunu\Calculator::
     * VARSAYILAN_BAYRAMLAR, isgunu/meta.php varsayılanı ve migration 0079 aynı veriyi taşır (dev/tests/_takvim.php eşitliği denetler).
     * Kaynak: Diyanet İşleri Başkanlığı Dinî Günler takvimi (vakithesaplama.diyanet.gov.tr; 2028–2030: icerik=185/186/187,
     * kontrol 05.12.2026). Arife bir önceki gün; Ramazan 3, Kurban 4 gün.
     */
    public const BAYRAMLAR = [
        2024 => ['ramazan' => '2024-04-10', 'kurban' => '2024-06-16'],
        2025 => ['ramazan' => '2025-03-30', 'kurban' => '2025-06-06'],
        2026 => ['ramazan' => '2026-03-20', 'kurban' => '2026-05-27'],
        2027 => ['ramazan' => '2027-03-09', 'kurban' => '2027-05-16'],
        2028 => ['ramazan' => '2028-02-26', 'kurban' => '2028-05-05'],
        2029 => ['ramazan' => '2029-02-14', 'kurban' => '2029-04-24'],
        2030 => ['ramazan' => '2030-02-04', 'kurban' => '2030-04-13'],
    ];
    /** Bayram tarihlerinin tek kaynağı olan ayar anahtarı (JSON: {"2026":{"ramazan":"2026-03-20","kurban":"2026-05-27"}, …}). */
    public const BAYRAM_AYARI = 'isgunu_dini_bayramlar';

    /** @var array{0: string, 1: array<int, array{ramazan?: string, kurban?: string}>}|null son çözülen ayar metni ve sonucu */
    private static ?array $bayramOnbellek = null;

    /**
     * Bayram ayar metnini çözer: {"2026":{"ramazan":"2026-03-20","kurban":"2026-05-27"}, …}. Geçersiz kayıtlar atlanır.
     * @return array<int, array{ramazan?: string, kurban?: string}>
     */
    public static function bayramCoz(string $json): array
    {
        $raw = json_decode($json, true);
        if (!is_array($raw)) {
            return [];
        }
        $out = [];
        foreach ($raw as $yil => $v) {
            if (!is_array($v) || !preg_match('/^\d{4}$/', (string) $yil)) {
                continue;
            }
            foreach (['ramazan', 'kurban'] as $k) {
                $s = $v[$k] ?? null;
                // Tarih, anahtarındaki yıla düşmeli (yanlış yıla yazılmış kayıt başka yılın tatillerini bozmasın).
                if (is_string($s) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])
                    && (int) $m[1] === (int) $yil) {
                    $out[(int) $yil][$k] = $s;
                }
            }
        }
        ksort($out);
        return $out;
    }

    /**
     * Geçerli bayram tablosu (tek okuma noktası): ayar (`isgunu_dini_bayramlar`) + ayarda bulunmayan yıl/bayramlar için
     * self::BAYRAMLAR yedeği. Ayardaki değer yedeğin önüne geçer (panelden ya da otomatik güncellemeyle düzeltme yapılabilir).
     * Ayar okunamazsa (veritabanı yok, sınıf yüklenemiyor) yalnız yedek döner.
     * @return array<int, array{ramazan?: string, kurban?: string}>
     */
    public static function bayramlar(): array
    {
        $json = '';
        if (class_exists(Tax::class)) {
            try {
                $json = Tax::get(self::BAYRAM_AYARI, '');
            } catch (\Throwable) {
                $json = '';
            }
        }
        if (self::$bayramOnbellek !== null && self::$bayramOnbellek[0] === $json) {
            return self::$bayramOnbellek[1];
        }
        $out = self::BAYRAMLAR;
        foreach (self::bayramCoz($json) as $yil => $b) {
            $out[$yil] = $b + ($out[$yil] ?? []);
        }
        ksort($out);
        self::$bayramOnbellek = [$json, $out];
        return $out;
    }

    private const CACHE = 'takvim';
    /** .ics SEQUENCE başlangıcı (2026-01-01 00:00 UTC): SEQUENCE = bu andan LAST-MODIFIED'a kadar geçen dakika. */
    private const SEQUENCE_EPOCH = 1767225600;

    /**
     * Yılın resmî tatilleri (2429 sayılı Kanun): tarih => [ad, yarım gün mü].
     * @return array<string, array{0: string, 1: bool}>
     */
    public static function tatiller(int $yil): array
    {
        $t = [];
        $ekle = static function (string $tarih, string $ad, bool $yarim) use (&$t): void {
            $t[$tarih] = isset($t[$tarih]) ? [$t[$tarih][0] . ' / ' . $ad, $t[$tarih][1] && $yarim] : [$ad, $yarim];
        };
        $y = sprintf('%04d', $yil);
        $ekle("{$y}-01-01", 'Yılbaşı', false);
        $ekle("{$y}-04-23", 'Ulusal Egemenlik ve Çocuk Bayramı', false);
        $ekle("{$y}-05-01", 'Emek ve Dayanışma Günü', false);
        $ekle("{$y}-05-19", 'Atatürk\'ü Anma, Gençlik ve Spor Bayramı', false);
        if ($yil >= 2017) {
            $ekle("{$y}-07-15", 'Demokrasi ve Millî Birlik Günü', false); // 2429 s.K. (6747 s.K., 2016) — 2017'den itibaren
        }
        $ekle("{$y}-08-30", 'Zafer Bayramı', false);
        $ekle("{$y}-10-28", 'Cumhuriyet Bayramı arifesi (yarım gün)', true);
        $ekle("{$y}-10-29", 'Cumhuriyet Bayramı', false);
        $bayram = self::bayramlar()[$yil] ?? [];
        foreach (['ramazan' => ['Ramazan Bayramı', 3], 'kurban' => ['Kurban Bayramı', 4]] as $k => [$ad, $sure]) {
            $ilk = $bayram[$k] ?? null;
            if ($ilk === null) {
                continue;
            }
            $d = new \DateTimeImmutable($ilk);
            $ekle($d->modify('-1 day')->format('Y-m-d'), $ad . ' arifesi (yarım gün)', true);
            for ($i = 0; $i < $sure; $i++) {
                $ekle($d->modify("+{$i} days")->format('Y-m-d'), $ad . ' ' . ($i + 1) . '. gün', false);
            }
        }
        ksort($t);
        return $t;
    }

    /** Bayram tarihi tanımlı mı (tanımsız yıl için kaydırma yalnız sabit tatillerle yapılır). */
    public static function bayramTanimli(int $yil): bool
    {
        $b = self::bayramlar()[$yil] ?? [];
        return !empty($b['ramazan']) && !empty($b['kurban']);
    }

    /** İş günü: hafta içi ve tam gün resmî tatil değil (yarım günler iş günüdür). */
    public static function isGunu(\DateTimeImmutable $d): bool
    {
        if ((int) $d->format('N') >= 6) {
            return false;
        }
        $t = self::tatiller((int) $d->format('Y'))[$d->format('Y-m-d')] ?? null;
        return $t === null || $t[1];
    }

    /** VUK md. 18: son gün tatile rastlarsa tatili izleyen ilk iş günü. */
    public static function kaydir(\DateTimeImmutable $d): \DateTimeImmutable
    {
        $d = $d->setTime(0, 0);
        for ($i = 0; $i < 30 && !self::isGunu($d); $i++) {
            $d = $d->modify('+1 day');
        }
        return $d;
    }

    /**
     * Ayın belirli günü (ayda o gün yoksa ayın son günü) ve kaydırılmış hâli.
     * $gun = 0 ayın son günü demektir.
     * @return array{asil: \DateTimeImmutable, son: \DateTimeImmutable}
     */
    public static function sonGun(int $yil, int $ay, int $gun): array
    {
        $ilk = new \DateTimeImmutable(sprintf('%04d-%02d-01', $yil, $ay));
        $max = (int) $ilk->format('t');
        $asil = $ilk->setDate($yil, $ay, $gun <= 0 ? $max : min($gun, $max));
        return ['asil' => $asil, 'son' => self::kaydir($asil)];
    }

    /** Kaydırma yapıldıysa açıklamaya eklenecek not (yoksa boş); yarım güne denk gelen son gün için de not. */
    public static function kaymaNotu(\DateTimeImmutable $asil, \DateTimeImmutable $son): string
    {
        if ($asil->format('Y-m-d') !== $son->format('Y-m-d')) {
            $t = self::tatiller((int) $asil->format('Y'))[$asil->format('Y-m-d')] ?? null;
            $neden = $t && !$t[1] ? $t[0] : 'hafta sonu';
            return 'Kanuni son gün ' . self::tarihKisa($asil) . ' (' . $neden . ') olduğundan süre izleyen ilk iş gününe uzar (VUK md. 18).';
        }
        $t = self::tatiller((int) $son->format('Y'))[$son->format('Y-m-d')] ?? null;
        if ($t && $t[1]) {
            return 'Son gün ' . $t[0] . '; yarım gün tatil süreyi uzatmaz, işlemleri öğleden önce tamamlayın.';
        }
        return '';
    }

    /** "28 Ocak 2027" */
    public static function tarihKisa(\DateTimeImmutable $d): string
    {
        return (int) $d->format('j') . ' ' . self::AYLAR[(int) $d->format('n')] . ' ' . $d->format('Y');
    }

    /** "Perşembe" */
    public static function gunAdi(\DateTimeImmutable $d): string
    {
        return self::GUNLER[(int) $d->format('N')];
    }

    /** Ay adı + yıl: "Aralık 2026" */
    public static function donem(int $yil, int $ay): string
    {
        return self::AYLAR[$ay] . ' ' . $yil;
    }

    /** Y-m-d geçerli tarih mi. */
    public static function gecerliTarih(string $s): bool
    {
        return (bool) preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }

    /**
     * Tarih, ardından sıra, ardından başlık ile sıralar (yerinde değil, yeni dizi).
     * @param array<int, array> $rows
     * @return array<int, array>
     */
    public static function sirala(array $rows): array
    {
        usort($rows, static fn ($a, $b) => [(string) $a['tarih'], (int) ($a['sort_order'] ?? 0), (string) $a['baslik']]
            <=> [(string) $b['tarih'], (int) ($b['sort_order'] ?? 0), (string) $b['baslik']]);
        return $rows;
    }

    /** Bugün ve sonrası ilk kayıt (yoksa null). */
    public static function siradaki(array $rows, string $bugun): ?array
    {
        foreach (self::sirala($rows) as $r) {
            if ((string) $r['tarih'] >= $bugun) {
                return $r;
            }
        }
        return null;
    }

    /**
     * Bugün ve sonrasının ilk $adet kaydı, yalnız genel kitlenin türleri (ana sayfa "Yaklaşan son günler"): sektörel yükümlülükler
     * (ÖTV, BSMV, konaklama…) aynı günlere yığıldığı için genel ziyaretçiye KDV/muhtasar/SGK gibi kayıtları itip öne geçmesin.
     * @return array<int, array>
     */
    public static function yaklasan(array $rows, string $bugun, int $adet = 3): array
    {
        $genel = self::KITLELER['genel'][1];
        $out = [];
        foreach (self::sirala($rows) as $r) {
            if ((string) $r['tarih'] >= $bugun && in_array((string) $r['tur'], $genel, true)) {
                $out[] = $r;
                if (count($out) >= $adet) {
                    break;
                }
            }
        }
        return $out;
    }

    /** Son güne kalan süre: "Bugün son gün", "Yarın", "12 gün kaldı". */
    public static function kalanMetni(string $tarih, string $bugun): string
    {
        $gun = (int) (new \DateTimeImmutable($bugun))->diff(new \DateTimeImmutable($tarih))->format('%r%a');
        return match (true) {
            $gun <= 0 => 'Bugün son gün',
            $gun === 1 => 'Yarın',
            default => $gun . ' gün kaldı',
        };
    }

    // ---------------------------------------------------------------- .ics (RFC 5545)

    /** TEXT değeri kaçışlama (RFC 5545 3.3.11): \ ; , ve satır sonu. */
    public static function icsEscape(string $s): string
    {
        $s = str_replace(["\r\n", "\r"], "\n", $s);
        return str_replace(['\\', ';', ',', "\n"], ['\\\\', '\\;', '\\,', '\\n'], $s);
    }

    /** İçerik satırı katlama (RFC 5545 3.1): en çok 75 oktet; devam satırları tek boşlukla başlar; UTF-8 karakter bölünmez. */
    public static function icsFold(string $line): string
    {
        if (strlen($line) <= 75) {
            return $line;
        }
        $out = [];
        $cur = '';
        $limit = 75;
        foreach (preg_split('//u', $line, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $ch) {
            if (strlen($cur) + strlen($ch) > $limit) {
                $out[] = $cur;
                $cur = ' ';
                $limit = 75;
            }
            $cur .= $ch;
        }
        $out[] = $cur;
        return implode("\r\n", $out);
    }

    /**
     * Tüm gün etkinliklerden VCALENDAR üretir (CRLF satır sonu).
     * Satır: id, tarih, baslik, aciklama, kaynak, updated_at|created_at; $link(row) etkinliğe eklenecek adres.
     * UID = takvim-{id}@host (sabit); DTSTAMP = $now (varsayılan şimdi, UTC); LAST-MODIFIED/SEQUENCE = updated_at|created_at.
     * @param array<int, array> $rows
     */
    public static function ics(array $rows, string $host, string $calName, ?callable $link = null, ?\DateTimeImmutable $now = null): string
    {
        $host = preg_replace('/[^a-z0-9.-]/i', '', $host) ?: 'localhost';
        $l = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//' . $host . '//Beyanname Takvimi//TR', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH',
            'X-WR-CALNAME:' . self::icsEscape($calName),
            // Abone olunan takvimin yenilenme sıklığı önerisi (Apple REFRESH-INTERVAL, Outlook X-PUBLISHED-TTL; Google kendi aralığını kullanır).
            'REFRESH-INTERVAL;VALUE=DURATION:PT12H', 'X-PUBLISHED-TTL:PT12H'];
        $utc = new \DateTimeZone('UTC');
        // DTSTAMP: dosyanın üretildiği an (RFC 5545 3.8.7.2, METHOD'lu takvimde nesnenin oluşturulma zamanı)
        $now = ($now ?? new \DateTimeImmutable('now'))->setTimezone($utc);
        foreach ($rows as $r) {
            $d = new \DateTimeImmutable((string) $r['tarih']);
            // LAST-MODIFIED: kaydın son değişikliği (veritabanı saati Europe/Istanbul → UTC); SEQUENCE ondan türetilir
            // (her düzenlemede artan tamsayı: 2026-01-01'den bu yana geçen dakika). UID tarih içermez: tarih düzenlenince
            // takvim uygulaması aynı etkinliği günceller, yinelenmiş etkinlik oluşmaz.
            $modSrc = (string) (($r['updated_at'] ?? '') ?: ($r['created_at'] ?? ''));
            $mod = null;
            if ($modSrc !== '') {
                try {
                    $mod = (new \DateTimeImmutable($modSrc, new \DateTimeZone('Europe/Istanbul')))->setTimezone($utc);
                } catch (\Throwable) {
                    $mod = null;
                }
            }
            $seq = $mod ? max(0, intdiv($mod->getTimestamp() - self::SEQUENCE_EPOCH, 60)) : 0;
            $desc = trim((string) ($r['aciklama'] ?? ''));
            if (trim((string) ($r['kaynak'] ?? '')) !== '') {
                $desc .= ($desc !== '' ? "\n" : '') . 'Dayanak: ' . trim((string) $r['kaynak']);
            }
            $desc .= ($desc !== '' ? "\n" : '') . 'Tarihler kanuni sürelere göre hesaplanmıştır; GİB\'in yayımladığı vergi takvimi ve süre uzatımı duyuruları esastır.';
            $url = $link ? (string) $link($r) : '';
            $ev = ['BEGIN:VEVENT',
                'UID:takvim-' . (int) $r['id'] . '@' . $host,
                'DTSTAMP:' . $now->format('Ymd\THis\Z'),
                ...($mod ? ['LAST-MODIFIED:' . $mod->format('Ymd\THis\Z')] : []),
                'SEQUENCE:' . $seq,
                'DTSTART;VALUE=DATE:' . $d->format('Ymd'),
                'DTEND;VALUE=DATE:' . $d->modify('+1 day')->format('Ymd'),
                'SUMMARY:' . self::icsEscape((string) $r['baslik']),
                'DESCRIPTION:' . self::icsEscape($desc),
                'CATEGORIES:' . self::icsEscape(self::TURLER[(string) ($r['tur'] ?? '')] ?? 'Diğer'),
                'TRANSP:TRANSPARENT'];
            if ($url !== '') {
                $ev[] = 'URL:' . $url;
            }
            $ev[] = 'END:VEVENT';
            array_push($l, ...$ev);
        }
        $l[] = 'END:VCALENDAR';
        return implode("\r\n", array_map([self::class, 'icsFold'], $l)) . "\r\n";
    }

    // ---------------------------------------------------------------- veritabanı

    /** Yayındaki kayıtlar, tarih sırasıyla (10 dk önbellek). @return array<int, array> */
    public static function active(): array
    {
        return Cache::remember(self::CACHE, 600, static function (): array {
            try {
                return self::sirala(Database::instance()->fetchAll('SELECT * FROM takvim WHERE is_active = 1'));
            } catch (\Throwable) {
                return [];
            }
        });
    }

    public static function flush(): void
    {
        Cache::forget(self::CACHE);
    }

    /**
     * Başlangıç verisi: database/content/beyanname-takvimi-*.php dosyalarının tümü (ör. 2026-aralik, 2027), tarih sırasıyla;
     * aynı tarih + başlık bir kez. @return array<int, array>
     */
    public static function seedRows(): array
    {
        $out = [];
        foreach (self::seedFiles() as $file) {
            $rows = require $file;
            foreach (is_array($rows) ? $rows : [] as $r) {
                $out[$r['tarih'] . '|' . $r['baslik']] ??= $r;
            }
        }
        return self::sirala(array_values($out));
    }

    /** @return string[] içerik dosyaları (ad sırasıyla) */
    public static function seedFiles(): array
    {
        $files = glob(dirname(__DIR__, 2) . '/database/content/beyanname-takvimi-*.php') ?: [];
        sort($files, SORT_STRING);
        return $files;
    }

    /**
     * Eksik kayıtları ekler (migration'lar için; idempotent): aynı başlıklı bir kayıt aynı tarihte ya da ±15 gün içinde varsa
     * (yönetimden tarihi değiştirilmiş, pasifleştirilmiş kayıtlar dahil) eklemez; var olan kayıtlara hiç dokunmaz. Eklenen sayı.
     * ±15 gün: her ay yinelenen başlıklar (e-Defter) bir sonraki aya taşmaz (aradaki en kısa süre ~23 gün), GİB süre uzatımı kapsanır.
     * @param array<int, array> $rows
     */
    public static function importMissing(Database $db, array $rows): int
    {
        $now = Database::now();
        $n = 0;
        $db->transaction(static function () use ($db, $rows, $now, &$n): void {
            foreach ($rows as $r) {
                $d = new \DateTimeImmutable((string) $r['tarih']);
                $var = $db->value('SELECT 1 FROM takvim WHERE baslik = ? AND tarih BETWEEN ? AND ?',
                    [$r['baslik'], $d->modify('-15 days')->format('Y-m-d'), $d->modify('+15 days')->format('Y-m-d')]);
                if (!$var) {
                    $db->insert('takvim', $r + ['is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
                    $n++;
                }
            }
        });
        if ($n > 0) {
            self::flush();
        }
        return $n;
    }

    /**
     * Sayfa başlığı için yıl metni: bu ayın başından itibaren görünen kayıtların yılları ("2026–2027", "2027");
     * gelecek kayıt yoksa bugünün yılı. @param array<int, array> $rows
     */
    public static function yilMetni(array $rows, string $bugun): string
    {
        $ayBasi = substr($bugun, 0, 7) . '-01';
        $yillar = [];
        foreach ($rows as $r) {
            if ((string) $r['tarih'] >= $ayBasi) {
                $yillar[(int) substr((string) $r['tarih'], 0, 4)] = true;
            }
        }
        if (!$yillar) {
            return substr($bugun, 0, 4);
        }
        ksort($yillar);
        $y = array_keys($yillar);
        return count($y) > 1 ? $y[0] . '–' . end($y) : (string) $y[0];
    }

    /** SEO metnindeki {yil} yer tutucusunu yıl metniyle değiştirir. */
    public static function yerTut(string $s, string $yil): string
    {
        return str_replace('{yil}', $yil, $s);
    }

    /** Tablo boşsa başlangıç verisini ekler; eklenen kayıt sayısı. */
    public static function importIfEmpty(Database $db): int
    {
        if ((int) $db->value('SELECT COUNT(*) FROM takvim') > 0) {
            return 0;
        }
        $rows = self::seedRows();
        $now = Database::now();
        $db->transaction(static function () use ($db, $rows, $now): void {
            foreach ($rows as $r) {
                $db->insert('takvim', $r + ['is_active' => 1, 'created_at' => $now, 'updated_at' => $now]);
            }
        });
        self::flush();
        return count($rows);
    }
}
