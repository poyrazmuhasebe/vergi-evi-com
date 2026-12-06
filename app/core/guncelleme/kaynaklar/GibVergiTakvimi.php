<?php
declare(strict_types=1);

namespace App\Core\Guncelleme\Kaynaklar;

use App\Core\Database;
use App\Core\Guncelleme\Istemci;
use App\Core\Guncelleme\IstemciHatasi;
use App\Core\Guncelleme\Sonuc;
use App\Core\Guncelleme\TakvimKaynagi;

/**
 * GİB vergi takvimi karşılaştırması (OG v2 T2/T4; docs/arastirma/otomatik-guncelleme/takvim-analizi.md §3a–b).
 * GİB portalının anahtarsız JSON API'sinden (belgesiz; POST) [bugün, bugün+PENCERE_GUN] aralığındaki son günler okunur ve sitedeki
 * takvim kayıtlarıyla app/data/takvim_gib_esleme.php eşlemesiyle karşılaştırılır:
 *  - Tarih aynı → "GİB'le uyumlu" (sayı mesajda). Kayıt "GİB takvimi yayımlanınca teyit edilmelidir." ibaresini taşıyorsa ibareyi
 *    kaldıran açıklama değişikliği AYRI kaynakta (GibTakvimTeyit, gib_takvim_teyit; otomatik, ayrı geçmiş kaydı) üretilir.
 *  - GİB tarihi ileride + açıklamada VUK sirküleri → süre uzatımı ÖNERİSİ (Sonuc::takvimKaydi; sirküler no + GİB bağlantısı; onaylı,
 *    asla otomatik değil). Yeni tarih mevcut tarihten en çok Dogrulayici::TAKVIM_AZAMI_ILERI gün ileride olabilir.
 *  - Sirkülersiz tarih farkı, GİB tarihi sitedekinden ERKEN, eşleşmeyen GİB kaydı (eksik tür ya da sitede yok), sitede olup GİB'de
 *    olmayan kayıt → yalnız izleme bildirimi (not; değer yazılmaz).
 *  - GİB duyuruları (type 2, son DUYURU_GUN gün): başlıkta "süre uzatım / son gün / mali tatil" → izleme bildirimi (erken uyarı).
 *    Duyuru isteği başarısızsa karşılaştırma sonucu korunur, mesaja yazılır.
 * Bozuk/boş GİB yanıtı → hata/okunamadı ("0 kayıt" da hata; sessiz "güncel" yok).
 * İstek bütçesi: koşu başına takvim 1 (en çok 2 sayfa) + duyuru 1 istek; günlük 03:00 koşusu + gün içi en çok 3 ek koşu (GUN_ICI_SAATLER,
 * yalnız son güne ≤ GUN_ICI_YAKIN gün kalan kayıt varken) → günde en çok 12 istek.
 */
final class GibVergiTakvimi implements TakvimKaynagi
{
    public const KOD = 'gib_takvim';
    public const TAKVIM_URL = 'https://gib.gov.tr/api/gibportal/vergiTakvimi/specification/list?page=%d&size=100&sortFieldName=stopdate&sortType=ASC';
    public const DUYURU_URL = 'https://gib.gov.tr/api/gibportal/duyuru/listPublish?page=0&size=20&sortFieldName=startdate&sortType=DESC';
    public const SAYFA_URL = 'https://gib.gov.tr/vergi-takvimi';
    public const DUYURU_SAYFA_URL = 'https://gib.gov.tr/duyurular';
    public const PENCERE_GUN = 45;
    public const AZAMI_SAYFA = 2;
    public const DUYURU_GUN = 14;
    /** Eşlemede ±gün (dönem okunamayan kayıtlar). */
    public const YAKIN_GUN = 15;
    public const TEYIT_IBARESI = 'GİB takvimi yayımlanınca teyit edilmelidir.';
    /** Gün içi ek kontrol saatleri (İstanbul) ve "son güne yakın" eşiği (gün). */
    public const GUN_ICI_SAATLER = ['12:00', '15:00', '17:30'];
    public const GUN_ICI_YAKIN = 2;
    public const GUN_ICI_AYARI = 'gib_takvim_gun_ici_son';
    public const YAYIN = 'GİB vergi takvimi';
    private const DUYURU_DESENI = '/süre\s*uzat|uzatıl|son\s*gün|mali\s*tatil|verme\s*süre/u';
    private const SIRKULER_DESENI = '/(\d{1,4})\s*(?:Sıra\s*No\.?\s*lu|Sayılı|No\.?\s*lu)\s*(?:Vergi\s+Usul\s+Kanunu|VUK)\s+Sirküler/iu';
    private const AYLAR = ['ocak' => 1, 'şubat' => 2, 'mart' => 3, 'nisan' => 4, 'mayıs' => 5, 'haziran' => 6, 'temmuz' => 7,
        'ağustos' => 8, 'eylül' => 9, 'ekim' => 10, 'kasım' => 11, 'aralık' => 12];

    /** @var array<int, array>|null */
    private static ?array $esleme = null;
    /** @var \WeakMap<Istemci, array<string, array|Sonuc>>|null istemci başına analiz belleği */
    private static ?\WeakMap $analizler = null;

    public function __construct(private ?string $bugun = null)
    {
    }

    public function kod(): string
    {
        return self::KOD;
    }

    public function ad(): string
    {
        return 'GİB vergi takvimi karşılaştırması';
    }

    public function aciklama(): string
    {
        return 'Beyanname takvimini GİB vergi takvimiyle karşılaştırır. Sirkülerle süre uzatımı onay önerisi olur; diğer farklar ve GİB duyurularındaki süre uzatımları not olarak bildirilir. Takvim hiçbir zaman otomatik değiştirilmez.';
    }

    public function kategori(): string
    {
        return 'Takvim';
    }

    public function siklik(): string
    {
        return 'günlük';
    }

    public function kaynakUrl(): string
    {
        return self::SAYFA_URL;
    }

    public function parametreler(): array
    {
        return [];
    }

    public function araclar(): array
    {
        return [];
    }

    public function otomatikUygunMu(): bool
    {
        return false; // yön asimetrisi: yanlış uzatma süre kaçırtır; her takvim değişikliği onaylı
    }

    /** @return array<int, array{0: string, 1: string, 2: ?string, 3: string, 4: string, 5: bool}> */
    public static function esleme(): array
    {
        return self::$esleme ??= (array) require APP_PATH . '/data/takvim_gib_esleme.php';
    }

    public function sorgula(Istemci $http): Sonuc
    {
        $a = self::analiz($http, $this->bugunu());
        if ($a instanceof Sonuc) {
            return $a;
        }
        $k = $a['karsilastirma'];
        try {
            $duyuru = self::duyurular($http, $a['bas']);
            $duyuruNotu = '';
        } catch (IstemciHatasi $e) {
            $duyuru = [];
            $duyuruNotu = ' GİB duyuruları okunamadı (' . $e->getMessage() . ').';
        }
        $bildirimler = array_merge($k['bildirimler'], $duyuru);
        $mesaj = sprintf('GİB takvimi %s–%s: %d kayıt; %d eşleşen site kaydının %d\'i GİB\'le uyumlu, %d süre uzatımı önerisi, %d fark/eksik notu (teyit ibaresi: %s).',
            tr_date($a['bas']), tr_date($a['bit']), $a['gib_sayi'], $k['eslesen'], $k['uyumlu'], $k['uzatma'], count($k['bildirimler']), GibTakvimTeyit::KOD) . $duyuruNotu;
        return new Sonuc($k['degisiklikler'] === [] ? Sonuc::GUNCEL : Sonuc::GUNCELLEME_VAR, $mesaj, $k['degisiklikler'], $bildirimler);
    }

    public function bugunu(): string
    {
        return $this->bugun ?? (new \DateTimeImmutable('now', new \DateTimeZone('Europe/Istanbul')))->format('Y-m-d');
    }

    /**
     * Ortak analiz (gib_takvim ve gib_takvim_teyit aynı koşuda AYNI istemciyle sorulur): GİB takvimi istemci + gün başına bir kez
     * çekilir (WeakMap; istek bütçesi artmaz; cron/panel her süreçte yeni istemci kurar), site kayıtlarıyla karşılaştırılır.
     * @return array{bas: string, bit: string, gib_sayi: int, karsilastirma: array}|Sonuc
     */
    public static function analiz(Istemci $http, string $bugun): array|Sonuc
    {
        self::$analizler ??= new \WeakMap();
        $bit = (new \DateTimeImmutable($bugun))->modify('+' . self::PENCERE_GUN . ' days')->format('Y-m-d');
        $m = self::$analizler[$http] ?? [];
        // Yalnız GİB yanıtı bellekte (aynı istemci + gün): site kayıtları her sorguda taze okunur (onay sonrası yeniden sorgu doğru olsun)
        $gib = $m[$bugun] ??= self::cek($http, $bugun, $bit);
        self::$analizler[$http] = $m;
        if ($gib instanceof Sonuc) {
            return $gib;
        }
        return ['bas' => $bugun, 'bit' => $bit, 'gib_sayi' => count($gib), 'karsilastirma' => self::karsilastir($gib, self::siteKayitlari($bugun, $bit), $bugun)];
    }

    /**
     * GİB takvim kayıtları (yalnız gerekli alanlar) ya da hata sonucu.
     * @return array<int, array{id: int, title: string, description: string, stop: string, period: string, priority: int}>|Sonuc
     */
    public static function cek(Istemci $http, string $bas, string $bit): array|Sonuc
    {
        $govde = ['searchRequestListDTOS' => [['column' => 'stopdate', 'value' => $bas . 'T00:00:00,' . $bit . 'T23:59:59', 'joinTable' => 'subject',
            'operation' => 'BETWEEN', 'formatDate' => true, 'formatBoolean' => false]], 'globalOperator' => 'AND'];
        $out = [];
        $disarida = 0;
        for ($sayfa = 0; $sayfa < self::AZAMI_SAYFA; $sayfa++) {
            $d = Istemci::json($http->post(sprintf(self::TAKVIM_URL, $sayfa), $govde));
            $rc = $d['resultContainer'] ?? null;
            if ((int) ($d['status'] ?? 0) !== 200 || !is_array($rc) || !is_array($rc['content'] ?? null) || !array_is_list($rc['content'])) {
                return Sonuc::okunamadi('GİB vergi takvimi yanıtının yapısı beklenenden farklı (resultContainer.content yok).');
            }
            foreach ($rc['content'] as $g) {
                $stop = is_array($g) && is_string($g['stopdate'] ?? null) ? substr($g['stopdate'], 0, 10) : '';
                $dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $stop);
                if ($dt === false || $dt->format('Y-m-d') !== $stop || !is_string($g['title'] ?? null) || trim($g['title']) === '') {
                    return Sonuc::okunamadi('GİB vergi takvimi kaydında son gün (stopdate) ya da başlık okunamadı.');
                }
                if ($stop < $bas || $stop > $bit) {
                    // GİB süzgeci uzun yükleme süreli e-Defter kayıtlarını pencere dışından da döndürüyor (2026-12-05 gözlemi): atılır
                    $disarida++;
                    continue;
                }
                $out[] = ['id' => (int) ($g['id'] ?? 0), 'title' => trim(preg_replace('/\s+/u', ' ', $g['title']) ?? ''),
                    'description' => is_string($g['description'] ?? null) ? trim(preg_replace('/\s+/u', ' ', $g['description']) ?? '') : '',
                    'stop' => $stop, 'period' => is_string($g['periodDescription'] ?? null) ? trim($g['periodDescription']) : '',
                    'priority' => (int) ($g['priority'] ?? 0)];
            }
            if (($rc['last'] ?? true) === true || count($rc['content']) === 0) {
                break;
            }
            if ($sayfa === self::AZAMI_SAYFA - 1) {
                return Sonuc::okunamadi('GİB vergi takvimi ' . self::PENCERE_GUN . ' günlük pencerede ' . (int) ($rc['totalElements'] ?? 0)
                    . ' kayıt bildiriyor (en çok ' . (self::AZAMI_SAYFA * 100) . ' beklenir).');
            }
        }
        if ($disarida > count($out)) {
            return Sonuc::okunamadi('GİB vergi takvimi kayıtlarının çoğu istenen tarih aralığı dışında (' . $disarida . ' / ' . ($disarida + count($out)) . '); süzgeç değişmiş olabilir.');
        }
        if ($out === []) {
            return Sonuc::hata('GİB vergi takvimi ' . tr_date($bas) . '–' . tr_date($bit) . ' aralığında hiç kayıt döndürmedi (0 kayıt; API değişmiş olabilir).');
        }
        return $out;
    }

    /** Karşılaştırmaya giren site kayıtları: GİB penceresinin YAKIN/30 gün öncesinden sonrasına kadar, yayında. @return array<int, array> */
    public static function siteKayitlari(string $bas, string $bit): array
    {
        $b = (new \DateTimeImmutable($bas))->modify('-31 days')->format('Y-m-d');
        $s = (new \DateTimeImmutable($bit))->modify('+' . self::YAKIN_GUN . ' days')->format('Y-m-d');
        return array_map(static fn (array $r): array => ['id' => (int) $r['id'], 'tarih' => substr((string) $r['tarih'], 0, 10), 'baslik' => (string) $r['baslik'],
            'aciklama' => (string) $r['aciklama'], 'kaynak' => (string) $r['kaynak'], 'tur' => (string) $r['tur']],
            Database::instance()->fetchAll('SELECT id, tarih, baslik, aciklama, kaynak, tur FROM takvim WHERE is_active = 1 AND tarih BETWEEN ? AND ? ORDER BY tarih, id', [$b, $s]));
    }

    /**
     * GİB ↔ site karşılaştırması (ağsız; testler doğrudan çağırır).
     * @param array<int, array> $gib cek() çıktısı
     * @param array<int, array> $site siteKayitlari() çıktısı
     * @return array{degisiklikler: array, teyit_degisiklikler: array, bildirimler: array, eslesen: int, uyumlu: int, uzatma: int, teyit: int, kapsam_disi: string[]}
     */
    public static function karsilastir(array $gib, array $site, string $bugun): array
    {
        $siteSinif = [];
        foreach ($site as $s) {
            if (($c = self::siteSinifi($s)) !== null) {
                $siteSinif[$c][] = $s + ['donem' => self::siteDonemi($s['baslik'])];
            }
        }
        $esleme = [];      // site id => [GİB kayıtları]
        $siteById = [];
        $bildirimler = [];
        $kapsamDisi = [];
        $gibSinifTarih = []; // sınıf => [tarih => true] (ters denetim)
        $ufuk = '';
        foreach ($gib as $g) {
            $c = self::gibSinifi($g);
            if ($c === null) {
                $kapsamDisi[$g['title']] = true;
                continue;
            }
            if (!str_starts_with($c, 'edefter')) {
                $ufuk = max($ufuk, $g['stop']);
            }
            $s = self::eslestir($g, $siteSinif[$c] ?? []);
            if ($s === null) {
                $bildirimler[] = self::not('GİB takviminde var, sitede karşılığı yok: ' . $g['title'] . ' (' . $g['period'] . ', son gün ' . tr_date($g['stop']) . ').',
                    $g['stop'], 'Sitede eksik: ' . $c . ' ' . $g['period'] . ' ' . $g['stop']);
                continue;
            }
            $esleme[$s['id']][] = $g;
            $siteById[$s['id']] = $s;
            $gibSinifTarih[$c][$s['id']] = true;
        }
        $degs = [];
        $teyitDegs = [];
        $uyumlu = 0;
        $uzatma = 0;
        $teyit = 0;
        foreach ($esleme as $id => $gl) {
            $s = $siteById[$id];
            $tarihler = array_values(array_unique(array_column($gl, 'stop')));
            $etiket = '#' . $id . ' ' . $s['baslik'];
            if (count($tarihler) > 1) {
                $bildirimler[] = self::not('GİB bu site kaydı için farklı son günler gösteriyor: ' . $etiket . ' (site ' . tr_date($s['tarih']) . '; GİB '
                    . implode(', ', array_map('tr_date', $tarihler)) . '). Kaydı elle gözden geçirin.', $s['tarih'], 'Çoklu GİB tarihi: ' . $id . ' ' . implode(',', $tarihler));
                continue;
            }
            $gt = $tarihler[0];
            if ($gt === $s['tarih']) {
                $uyumlu++;
                if (str_contains($s['aciklama'], self::TEYIT_IBARESI)) {
                    $teyit++;
                    $teyitDegs[] = Sonuc::takvimKaydi($id, $s['tarih'], self::ibareKaldir($s['aciklama']), null,
                        'GİB vergi takvimi bu son günü (' . tr_date($gt) . ') aynen yayımladı; "' . self::TEYIT_IBARESI . '" ibaresi kaldırılır, tarih değişmez. Kaynak: ' . self::SAYFA_URL, true);
                }
                continue;
            }
            $sirkuler = null;
            foreach ($gl as $g) {
                if (preg_match(self::SIRKULER_DESENI, $g['title'] . ' ' . $g['description'], $m)) {
                    $sirkuler = $m[1];
                    break;
                }
            }
            $fark = (int) (new \DateTimeImmutable($s['tarih']))->diff(new \DateTimeImmutable($gt))->format('%r%a');
            if ($gt > $s['tarih'] && $sirkuler !== null && $fark <= \App\Core\Guncelleme\Dogrulayici::TAKVIM_AZAMI_ILERI && $gt >= $bugun) {
                $uzatma++;
                $ek = 'Süre, ' . $sirkuler . ' Sayılı Vergi Usul Kanunu Sirküleri ile ' . tr_date($gt) . ' tarihine uzatılmıştır (GİB vergi takvimi).';
                $aciklama = trim(self::ibareKaldir($s['aciklama']) . ' ' . $ek);
                if (mb_strlen($aciklama) > 1000) {
                    $aciklama = mb_substr($ek, 0, 1000);
                }
                $kaynak = trim($s['kaynak'] . '; ' . $sirkuler . ' Sayılı VUK Sirküleri (süre uzatımı)', '; ');
                $degs[] = Sonuc::takvimKaydi($id, $gt, $aciklama, mb_strlen($kaynak) <= 300 ? $kaynak : null,
                    'Süre uzatımı: son gün ' . tr_date($s['tarih']) . ' → ' . tr_date($gt) . ' (' . $sirkuler . ' Sayılı VUK Sirküleri; GİB kayıt no '
                    . implode(', ', array_column($gl, 'id')) . '). Kaynak: ' . self::SAYFA_URL);
                continue;
            }
            if ($gt < $s['tarih']) {
                $metin = 'GİB son günü sitedekinden ERKEN: ' . $etiket . ' — site ' . tr_date($s['tarih']) . ', GİB ' . tr_date($gt)
                    . '. Kullanıcı süreyi kaçırabilir; kaydı hemen gözden geçirin (GİB takvimi de hatalı olabilir).';
            } elseif ($sirkuler !== null) {
                $metin = 'GİB süre uzatımı otomatik öneri sınırı dışında: ' . $etiket . ' — site ' . tr_date($s['tarih']) . ', GİB ' . tr_date($gt)
                    . ' (' . $sirkuler . ' Sayılı VUK Sirküleri, ' . $fark . ' gün). Elle değerlendirin.';
            } else {
                $metin = 'GİB ile tarih farkı (sirküler yok): ' . $etiket . ' — site ' . tr_date($s['tarih']) . ', GİB ' . tr_date($gt)
                    . '. Kural ya da tatil hatası olabilir; GİB takvimi de hatalı olabilir. Elle doğrulayın.';
            }
            $bildirimler[] = self::not($metin, $gt, 'Tarih farkı: ' . $id . ' ' . $s['tarih'] . '→' . $gt);
        }
        // Ters denetim: GİB'in (e-Defter dışı) yayımladığı ufka kadar sitede olup GİB'de karşılığı olmayan kayıtlar
        if ($ufuk !== '') {
            foreach (self::esleme() as [$c, , , , , $ters]) {
                if (!$ters) {
                    continue;
                }
                foreach ($siteSinif[$c] ?? [] as $s) {
                    if ($s['tarih'] >= $bugun && $s['tarih'] <= $ufuk && !isset($gibSinifTarih[$c][$s['id']])) {
                        $bildirimler[] = self::not('Sitede var, GİB takviminde karşılığı yok: #' . $s['id'] . ' ' . $s['baslik'] . ' (' . tr_date($s['tarih']) . ').',
                            $s['tarih'], 'GİB\'de yok: ' . $s['id'] . ' ' . $s['tarih']);
                    }
                }
            }
        }
        if ($kapsamDisi !== []) {
            $basliklar = array_keys($kapsamDisi);
            sort($basliklar, SORT_STRING);
            // Kümeye göre tekilleştirilir: aynı tür listesi bir kez bildirilir, liste değişince yeniden
            $bildirimler[] = self::not('Sitenin takviminde bulunmayan GİB türleri (' . count($basliklar) . '): ' . implode('; ', $basliklar),
                $bugun, 'Kapsam dışı türler ' . substr(hash('sha256', implode('|', $basliklar)), 0, 12));
        }
        return ['degisiklikler' => $degs, 'teyit_degisiklikler' => $teyitDegs, 'bildirimler' => $bildirimler, 'eslesen' => count($esleme), 'uyumlu' => $uyumlu, 'uzatma' => $uzatma,
            'teyit' => $teyit, 'kapsam_disi' => array_keys($kapsamDisi)];
    }

    /** @return array<int, array<string, mixed>> son DUYURU_GUN gündeki süre uzatımı/son gün duyuruları (izleme bildirimi) */
    public static function duyurular(Istemci $http, string $bugun): array
    {
        $d = Istemci::json($http->post(self::DUYURU_URL, ['type' => 2, 'ilkodu' => 'UNIVERSAL']));
        $liste = $d['resultContainer']['content'] ?? null;
        if (!is_array($liste)) {
            throw new IstemciHatasi('duyuru yanıtının yapısı beklenenden farklı');
        }
        $esik = (new \DateTimeImmutable($bugun))->modify('-' . self::DUYURU_GUN . ' days')->format('Y-m-d');
        $out = [];
        foreach ($liste as $x) {
            $baslik = is_array($x) && is_string($x['title'] ?? null) ? trim(preg_replace('/\s+/u', ' ', $x['title']) ?? '') : '';
            $tarih = substr((string) ($x['startdate'] ?? $x['ts'] ?? ''), 0, 10);
            if ($baslik === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tarih) || $tarih < $esik || $tarih > $bugun
                || !preg_match(self::DUYURU_DESENI, self::kucuk($baslik))) {
                continue;
            }
            $url = is_string($x['url'] ?? null) && preg_match('#^https://([a-z0-9-]+\.)*gib\.gov\.tr/#i', $x['url']) ? $x['url'] : self::DUYURU_SAYFA_URL;
            $out[] = Sonuc::bildirim('GİB duyurusu (süre/son gün): ' . $baslik, $url, $tarih, 'GİB duyurusu: ' . mb_substr($baslik, 0, 200), [], [], 'GİB duyuruları');
        }
        return $out;
    }

    /** Gün içi ek kontrol: geçilmiş ama yapılmamış en son saat dilimi ("Y-m-d H:i") ya da null. $simdi İstanbul saatine çevrilir. */
    public static function gunIciDilim(\DateTimeImmutable $simdi, string $sonDilim): ?string
    {
        $ist = $simdi->setTimezone(new \DateTimeZone('Europe/Istanbul'));
        $saat = $ist->format('H:i');
        $dilim = null;
        foreach (self::GUN_ICI_SAATLER as $s) {
            if ($saat >= $s) {
                $dilim = $ist->format('Y-m-d') . ' ' . $s;
            }
        }
        return $dilim !== null && strcmp($dilim, trim($sonDilim)) > 0 ? $dilim : null;
    }

    /** Son güne GUN_ICI_YAKIN gün ya da daha az kalan yayında takvim kaydı var mı? */
    public static function sonGunYakin(Database $db, string $bugun): bool
    {
        $bit = (new \DateTimeImmutable($bugun))->modify('+' . self::GUN_ICI_YAKIN . ' days')->format('Y-m-d');
        return (bool) $db->value('SELECT 1 FROM takvim WHERE is_active = 1 AND tarih BETWEEN ? AND ? LIMIT 1', [$bugun, $bit]);
    }

    // ---------------------------------------------------------------- yardımcılar

    public static function gibSinifi(array $g): ?string
    {
        foreach (self::esleme() as [$c, $baslik, $aciklama]) {
            if (preg_match('~' . $baslik . '~iu', $g['title']) && ($aciklama === null || preg_match('~' . $aciklama . '~iu', $g['description']))) {
                return $c;
            }
        }
        return null;
    }

    public static function siteSinifi(array $s): ?string
    {
        foreach (self::esleme() as [$c, , , $tur, $baslik]) {
            if ($s['tur'] === $tur && preg_match('~' . $baslik . '~iu', $s['baslik'])) {
                return $c;
            }
        }
        return null;
    }

    /** "Kasım 2026 Dönemi" → "2026-11"; "16-30 Kasım 2026 Dönemi" → "2026-11/2"; "1-15 …" → "/1"; okunamazsa null. */
    public static function gibDonemi(string $p): ?string
    {
        return preg_match('/^(?:(\d{1,2})\s*[-–]\s*\d{1,2}\s+)?(\p{L}+)\s+(\d{4})\s+Dönemi$/u', trim($p), $m) ? self::donem($m[1], $m[2], $m[3]) : null;
    }

    /** Site başlığının son parantezi: "(Kasım 2026)", "(16–30 Kasım 2026)", "(Kasım 2026 primleri)" → dönem; yoksa null. */
    public static function siteDonemi(string $baslik): ?string
    {
        return preg_match('/\((?:(\d{1,2})\s*[-–]\s*\d{1,2}\s+)?(\p{L}+)\s+(\d{4})(?:\s+primleri)?\)\s*$/u', $baslik, $m) ? self::donem($m[1], $m[2], $m[3]) : null;
    }

    private static function donem(string $gun, string $ay, string $yil): ?string
    {
        $a = self::AYLAR[self::kucuk($ay)] ?? null;
        if ($a === null) {
            return null;
        }
        return sprintf('%04d-%02d', (int) $yil, $a) . ($gun === '' ? '' : ((int) $gun <= 1 ? '/1' : '/2'));
    }

    /** GİB kaydına karşılık gelen site kaydı: iki tarafta dönem varsa dönemle, yoksa ±YAKIN_GUN içindeki en yakın tarih. */
    private static function eslestir(array $g, array $adaylar): ?array
    {
        $gd = self::gibDonemi($g['period']);
        $en = null;
        $enFark = PHP_INT_MAX;
        foreach ($adaylar as $s) {
            $fark = abs((int) (new \DateTimeImmutable($s['tarih']))->diff(new \DateTimeImmutable($g['stop']))->format('%r%a'));
            if ($gd !== null && $s['donem'] !== null) {
                if ($gd !== $s['donem']) {
                    continue;
                }
                $fark = 0; // dönem eşleşmesi kesin
            } elseif ($fark > self::YAKIN_GUN) {
                continue;
            }
            if ($fark < $enFark) {
                $en = $s;
                $enFark = $fark;
            }
        }
        return $en;
    }

    public static function ibareKaldir(string $a): string
    {
        return trim(preg_replace('/\s{2,}/u', ' ', str_replace(self::TEYIT_IBARESI, '', $a)) ?? $a);
    }

    private static function not(string $baslik, string $tarih, string $konu): array
    {
        return Sonuc::bildirim($baslik, self::SAYFA_URL, $tarih, $konu, [], [], self::YAYIN);
    }

    /** Türkçe küçük harf (I → ı, İ → i). */
    private static function kucuk(string $s): string
    {
        return mb_strtolower(str_replace(['I', 'İ'], ['ı', 'i'], $s), 'UTF-8');
    }
}
