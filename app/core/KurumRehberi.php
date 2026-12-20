<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Resmî kurum numaraları rehberi (/kurum-numaralari).
 * Veri: kurumlar + kurum_numaralari tabloları (Yönetim → Kurum Numaraları). İlk veri database/content/kurum-numaralari/*.php
 * dosyalarından (biçim: BICIM.md) gelir; yeni kurulumda seed, mevcut kurulumda migration 0008 aktarır.
 * Kişisel veri kuralı: gizli=1 numaralar sitede hiçbir yolla gösterilmez.
 */
final class KurumRehberi
{
    public const TURLER = [
        'vergi_dairesi' => 'Vergi dairesi',
        'sgk' => 'SGK',
        'bakanlik' => 'Bakanlık / başkanlık',
        'belediye' => 'Belediye',
        'diger' => 'Diğer',
        // Defterdarlığa bağlı vergi dairesi dışı birimler (uygulama denetim, takdir komisyonu, muhasebe, saymanlık, grup müdürlükleri).
        // Sonda: içerik dosyalarının dizin sırası türe göre kurulur; araya giren tür mevcut kurulumların sort_order'ını kaydırırdı.
        'defterdarlik' => 'Defterdarlık birimi',
    ];

    /** Servis filtresi: anahtar => [etiket, birim adında aranacak sözcükler] */
    public const SERVISLER = [
        'santral' => ['Santral / genel', ['santral', 'genel', 'iletişim', 'çağrı', 'alo', 'vimer']],
        'mudur' => ['Müdür / sekreter', ['müdür', 'sekreter']],
        'sicil' => ['Sicil', ['sicil']],
        'yoklama' => ['Yoklama', ['yoklama']],
        'vergilendirme' => ['Vergilendirme', ['vergilendirme', 'gelir uzman', 'süreksiz', 'beyan']],
        'kdv' => ['KDV iade', ['kdv', 'iade']],
        'icra' => ['İcra / tahsilat / takip', ['icra', 'haciz', 'tahsilat', 'takip', 'satış']],
        'isveren' => ['İşveren / bildirge / tahakkuk', ['işveren', 'bildirge', 'tahakkuk', 'prim', 'bağkur', 'bağ-kur', 'emeklilik', 'sigortalı']],
        'denetim' => ['Denetim / inceleme / tarama', ['denetim', 'inceleme', 'tarama', 'kontrol']],
        'muhasebe' => ['Muhasebe / mutemetlik', ['muhasebe', 'mutemet']],
        'hukuk' => ['Hukuk / ihtilaf', ['hukuk', 'ihtilaf', 'uzlaşma']],
        'evrak' => ['Evrak / özlük', ['evrak', 'özlük', 'arşiv']],
        'faks' => ['Faks', ['faks']],
    ];

    public static function dir(): string
    {
        return ROOT_PATH . '/database/content/kurum-numaralari';
    }

    /** Türkçe küçük harf + yalnız harf/rakam (birleştirme anahtarı ve arama için). */
    public static function norm(string $s): string
    {
        $s = str_replace(['I', 'İ'], ['ı', 'i'], $s);
        $s = mb_strtolower($s, 'UTF-8');
        return trim((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', $s));
    }

    /** Birleştirme anahtarı: "Bağcılar SGK" ile "Bağcılar Sosyal Güvenlik Merkezi" aynı kurum sayılır. */
    public static function kurumKey(string $ad): string
    {
        $n = self::norm($ad);
        return (string) preg_replace('/ (sgk|sgm|sosyal güvenlik merkezi( müdürlüğü)?)$/u', ' sosyal güvenlik merkezi', $n);
    }

    /** Birim adına göre servis grubu anahtarları. */
    public static function servisleri(string $birim): array
    {
        $b = self::norm($birim);
        $out = [];
        foreach (self::SERVISLER as $k => [, $words]) {
            foreach ($words as $w) {
                if (str_contains($b, self::norm($w))) {
                    $out[] = $k;
                    break;
                }
            }
        }
        return $out;
    }

    /**
     * İçerik dosyalarını okuyup birleştirir: aynı kurum (ad + il) tek kayıt; numaralar eklenir, tekrarlar atılır.
     * @return array{kurumlar: array<int, array>, numaralar: array<int, array>}
     */
    public static function build(?string $dir = null): array
    {
        // Kök dosyalar ada göre, ardından il dosyaları (iller/<il>.php, GİB il rehberi) ada göre: il dosyalarının 'sonda' kurumları
        // kök dosyalardaki 'sonda' kurumlarından sonra gelir (dosya adı sırası sort_order'ı belirler; BICIM.md)
        $files = glob(($dir ?? self::dir()) . '/*.php') ?: [];
        sort($files);
        $ilDosyalari = glob(($dir ?? self::dir()) . '/iller/*.php') ?: [];
        sort($ilDosyalari);
        $files = [...$files, ...$ilDosyalari];
        $byKey = [];
        foreach ($files as $f) {
            if (str_starts_with(basename($f), '_')) {
                continue;
            }
            $data = require $f;
            foreach (is_array($data) ? $data : [] as $k) {
                if (!is_array($k) || trim((string) ($k['kurum'] ?? '')) === '') {
                    continue;
                }
                $key = self::kurumKey((string) $k['kurum']) . '|' . self::norm((string) ($k['il'] ?? ''));
                if (!isset($byKey[$key])) {
                    $byKey[$key] = ['k' => $k, 'n' => []];
                } else {
                    foreach (['ilce', 'kod', 'adres', 'eposta', 'web', 'not'] as $fld) {
                        if (trim((string) ($byKey[$key]['k'][$fld] ?? '')) === '' && trim((string) ($k[$fld] ?? '')) !== '') {
                            $byKey[$key]['k'][$fld] = $k[$fld];
                        }
                    }
                    // Resmî kaynak varsa kurum resmî sayılır
                    if (($k['kaynak_turu'] ?? '') === 'resmi' && ($byKey[$key]['k']['kaynak_turu'] ?? '') !== 'resmi') {
                        $byKey[$key]['k']['kaynak_turu'] = 'resmi';
                        $byKey[$key]['k']['kaynak'] = $k['kaynak'] ?? '';
                        // Resmî kaydın adı esas alınır (ör. "Bağcılar SGK" → "Bağcılar Sosyal Güvenlik Merkezi"); eski ad nota eklenir
                        $eski = (string) $byKey[$key]['k']['kurum'];
                        $byKey[$key]['k']['kurum'] = $k['kurum'];
                        if (trim((string) ($byKey[$key]['k']['not'] ?? '')) === '' && self::norm($eski) !== self::norm((string) $k['kurum'])) {
                            $byKey[$key]['k']['not'] = $eski;
                        }
                    }
                }
                foreach ((array) ($k['numaralar'] ?? []) as $n) {
                    if (!is_array($n)) {
                        continue;
                    }
                    $n['kaynak_turu'] = $n['kaynak_turu'] ?? ($k['kaynak_turu'] ?? 'derleme');
                    $sig = self::norm((string) ($n['birim'] ?? '')) . '|' . preg_replace('/\D/', '', (string) ($n['telefon'] ?? '')) . '|' . preg_replace('/\D/', '', (string) ($n['dahili'] ?? ''));
                    if (!isset($byKey[$key]['n'][$sig])) {
                        $byKey[$key]['n'][$sig] = $n;
                    }
                }
            }
        }
        // 'birlesti' => 'Hedef kurum adı': kayıt aynı birimin resmî kaydıyla birleşmiştir; numaraları hedefin listesine eklenir (kaynak türü
        // korunur: derleme numarası "doğrulanmamış" kalır), kurum yayımlanmaz ama dizin sırasındaki yeri boş tutulur (aşağıda): mevcut
        // kurulumlarda migration kurumu siler, sonraki kurumların sort_order'ı iki kurulumda aynı kalır.
        foreach ($byKey as $key => $item) {
            $hedefAd = trim((string) ($item['k']['birlesti'] ?? ''));
            if ($hedefAd === '') {
                continue;
            }
            $hedef = self::kurumKey($hedefAd) . '|' . self::norm((string) ($item['k']['il'] ?? ''));
            if (!isset($byKey[$hedef]) || $hedef === $key) {
                throw new \RuntimeException('Kurum içerik dosyası: "' . $item['k']['kurum'] . '" birleştiği kurumu (' . $hedefAd . ') bulamadı.');
            }
            foreach ($item['n'] as $sig => $n) {
                $byKey[$hedef]['n'][$sig] ??= $n;
            }
            $byKey[$key]['n'] = [];
        }
        $order = array_keys(self::TURLER);
        // 'sonda' => true: sonradan eklenen kurum dizinin sonuna, dosya sırasıyla gelir (mevcut kurulumların sort_order'ı kaymaz; BICIM.md)
        uasort($byKey, static function ($a, $b) use ($order): int {
            $sa = !empty($a['k']['sonda']);
            $sb = !empty($b['k']['sonda']);
            if ($sa || $sb) {
                return $sa <=> $sb; // ikisi de sondaysa 0: uasort kararlı, dosya sırası korunur
            }
            $ta = array_search($a['k']['tur'] ?? 'diger', $order, true);
            $tb = array_search($b['k']['tur'] ?? 'diger', $order, true);
            return [$ta === false ? 99 : $ta, self::norm((string) $a['k']['kurum'])] <=> [$tb === false ? 99 : $tb, self::norm((string) $b['k']['kurum'])];
        });

        $kurumlar = [];
        $numaralar = [];
        $kid = 0;
        $nid = 0;
        foreach ($byKey as $item) {
            $k = $item['k'];
            $kid++;
            if (trim((string) ($k['birlesti'] ?? '')) !== '') {
                continue; // birleşen kurum: kimlik ve sıra numarası boş geçer
            }
            $tur = isset(self::TURLER[$k['tur'] ?? '']) ? $k['tur'] : 'diger';
            $kurumlar[] = [
                'id' => $kid, 'ad' => mb_substr(trim((string) $k['kurum']), 0, 200), 'tur' => $tur,
                'il' => mb_substr(trim((string) ($k['il'] ?? '')), 0, 60), 'ilce' => mb_substr(trim((string) ($k['ilce'] ?? '')), 0, 60),
                'kod' => mb_substr(trim((string) ($k['kod'] ?? '')), 0, 20), 'adres' => mb_substr(trim((string) ($k['adres'] ?? '')), 0, 300),
                'eposta' => mb_substr(trim((string) ($k['eposta'] ?? '')), 0, 190), 'web' => mb_substr(trim((string) ($k['web'] ?? '')), 0, 250),
                'aciklama' => mb_substr(trim((string) ($k['not'] ?? '')), 0, 300),
                'kaynak_turu' => ($k['kaynak_turu'] ?? '') === 'resmi' ? 'resmi' : 'derleme',
                'kaynak' => mb_substr(trim((string) ($k['kaynak'] ?? '')), 0, 300),
                'is_active' => 1, 'sort_order' => $kid * 10,
            ];
            $s = 0;
            // Resmî numaralar önce, derleme (doğrulanmamış) sonra; grup içinde dosyadaki sıra korunur
            $ns = array_values($item['n']);
            $idx = array_keys($ns);
            usort($idx, static fn ($x, $y) => [($ns[$x]['kaynak_turu'] ?? '') === 'resmi' ? 0 : 1, $x] <=> [($ns[$y]['kaynak_turu'] ?? '') === 'resmi' ? 0 : 1, $y]);
            foreach (array_map(static fn ($i) => $ns[$i], $idx) as $n) {
                $tel = trim((string) ($n['telefon'] ?? ''));
                $dah = trim((string) ($n['dahili'] ?? ''));
                if ($tel === '' && $dah === '') {
                    continue;
                }
                $nid++;
                $numaralar[] = [
                    'id' => $nid, 'kurum_id' => $kid, 'birim' => mb_substr(trim((string) ($n['birim'] ?? '')), 0, 160),
                    'telefon' => mb_substr($tel, 0, 120), 'dahili' => mb_substr($dah, 0, 80),
                    'aciklama' => mb_substr(trim((string) ($n['not'] ?? '')), 0, 300),
                    'kaynak_turu' => ($n['kaynak_turu'] ?? '') === 'resmi' ? 'resmi' : 'derleme',
                    'gizli' => !empty($n['gizli']) ? 1 : 0, 'sort_order' => (++$s) * 10,
                ];
            }
        }
        return ['kurumlar' => $kurumlar, 'numaralar' => $numaralar];
    }

    /** Boş tablolara içerik dosyalarını aktarır (migration ve yerel kurulum). Dolu tabloya dokunmaz. */
    public static function importIfEmpty(Database $db): int
    {
        if ((int) $db->value('SELECT COUNT(*) FROM kurumlar') > 0) {
            return 0;
        }
        $d = self::build();
        $now = Database::now();
        $db->transaction(static function () use ($db, $d, $now): void {
            foreach ($d['kurumlar'] as $k) {
                $db->insert('kurumlar', $k + ['updated_at' => $now]);
            }
            foreach ($d['numaralar'] as $n) {
                $db->insert('kurum_numaralari', $n + ['updated_at' => $now]);
            }
        });
        Cache::forget('kurum_rehberi');
        return count($d['kurumlar']);
    }

    /**
     * Sitede gösterilecek veri (gizli numaralar hariç), kurum başına numaralarıyla. 10 dk önbellek.
     * @return array<int, array>
     */
    public static function publicData(): array
    {
        return Cache::remember('kurum_rehberi', 600, static function (): array {
            $db = Database::instance();
            try {
                self::slugEsitle($db); // yönetimden eklenen/adı değişen kurum: slug ve eski adres geçmişi (0075 öncesinde sütun yok → atlanır)
            } catch (\Throwable) {
            }
            $kurumlar = $db->fetchAll('SELECT * FROM kurumlar WHERE is_active = 1 ORDER BY sort_order, ad');
            $nums = $db->fetchAll('SELECT * FROM kurum_numaralari WHERE gizli = 0 ORDER BY kurum_id, sort_order, id');
            $by = [];
            foreach ($nums as $n) {
                $n['servis'] = self::servisleri((string) $n['birim']);
                $n['eski'] = self::eskiBinaMi($n);
                $by[(int) $n['kurum_id']][] = $n;
            }
            // Eski bina hatları kurumun listesinin sonunda (kendi aralarında kayıt sırasıyla): güncel numaralar önce okunur
            foreach ($by as &$liste) {
                usort($liste, static fn (array $a, array $b): int => (int) $a['eski'] <=> (int) $b['eski']);
            }
            unset($liste);
            $out = [];
            foreach ($kurumlar as $k) {
                $k['numaralar'] = $by[(int) $k['id']] ?? [];
                if ($k['numaralar']) {
                    $out[] = $k;
                }
            }
            return self::isaretle($out);
        });
    }

    /**
     * Sayfa kuralları için kurum işaretleri (publicData biçiminde liste):
     *  - ortak_santral: defterdarlık birimi (tür defterdarlik) ilin defterdarlığının santral/faks numaralarından başka hiçbir numara vermiyor
     *    (dahilisiz). Böyle birimin sayfası ince içeriktir (noindex, site haritası dışı; il sayfasında listelenir).
     *  - ad_tekrar: aynı ad başka bir ilde de var ("Kale Vergi Dairesi" Denizli/Sivas): sayfa başlığına il eklenir.
     * @param list<array> $all
     * @return list<array>
     */
    public static function isaretle(array $all): array
    {
        $rakam = static fn (string $s): string => (string) preg_replace('/\D+/', '', $s);
        $defNo = [];
        $adIl = [];
        foreach ($all as $k) {
            $il = self::norm((string) $k['il']);
            $adIl[self::norm((string) $k['ad'])][$il] = true;
            if (self::defterdarlikMi($k)) {
                foreach ($k['numaralar'] as $n) {
                    foreach (self::telParcala((string) $n['telefon']) as $t) {
                        $defNo[$il][$rakam($t)] = true;
                    }
                }
            }
        }
        foreach ($all as &$k) {
            $il = self::norm((string) $k['il']);
            $ortak = $k['tur'] === 'defterdarlik' && isset($defNo[$il]) && $k['numaralar'] !== [];
            foreach ($ortak ? $k['numaralar'] : [] as $n) {
                $tel = self::telParcala((string) $n['telefon']);
                if (trim((string) $n['dahili']) !== '' || $tel === [] || array_filter($tel, static fn ($t) => !isset($defNo[$il][$rakam($t)]))) {
                    $ortak = false;
                    break;
                }
            }
            $k['ortak_santral'] = $ortak;
            // Arama ön süzgeci (araDerlenmis): kurumun ve numaralarının aranan alanları tek metinde ve token kümesi olarak
            $k['_metin'] = implode(' ¦ ', [$k['ad'], $k['ilce'], $k['kod'], $k['il'], $k['aciklama'],
                ...array_map(static fn (array $n): string => $n['birim'] . ' ¦ ' . $n['telefon'] . ' ¦ ' . $n['dahili'] . ' ¦ ' . $n['aciklama'], $k['numaralar'])]);
            $k['_tok'] = array_fill_keys(TextMatch::tokens($k['_metin']), true);
            $k['ad_tekrar'] = count($adIl[self::norm((string) $k['ad'])] ?? []) > 1;
        }
        unset($k);
        return $all;
    }

    /** İlin defterdarlığı mı (ad "… Defterdarlığı" ile biter; rozet "Defterdarlık", tür vergi_dairesi). */
    public static function defterdarlikMi(array $k): bool
    {
        return str_ends_with(self::norm((string) ($k['ad'] ?? '')), 'defterdarlığı');
    }

    /**
     * Ana rehber sayfasının (/kurum-numaralari) süzgeçsiz dizininde gösterilir mi: İstanbul dışındaki illerin vergi daireleri ve
     * defterdarlık birimleri (GİB il rehberi; 1.700+ kurum) yalnız il sayfalarında ve aramada listelenir, dizinde il bağlantıları
     * yeterlidir (dizin sayfası ve DOM'u 200 kurum düzeyinde kalır). İstanbul, ülke geneli hatlar ve diğer türler dizinde kalır.
     */
    public static function dizindeMi(array $k): bool
    {
        if (!in_array($k['tur'] ?? '', ['vergi_dairesi', 'defterdarlik'], true)) {
            return true;
        }
        $il = self::ilSlug((string) ($k['il'] ?? ''));
        return $il === null || $il === 'istanbul';
    }

    // ---------------------------------------------------------------- arama (App\Core\TextMatch)

    /**
     * Bölüm eş anlamlıları (kurum adları, açıklamalar ve birim adlarına göre; TextMatch grupları). Gruplar bilerek kısa
     * tutulur: her ek terim her satırda puanlanır. "sosyal güvenlik" öbeği "… merkezi / kurumu / il müdürlüğü" adlarını da kapsar.
     * Tek kaynak: ortak sözlük app/data/es_anlamlilar.php 'kurum'.
     */
    public static function esAnlamlilar(): array
    {
        return TextMatch::esAnlamlilar('kurum');
    }

    /** Kurum alanları [metin, ağırlık, tür]: ad > ilçe > kod > il > açıklama. */
    private static function kurumAlanlari(array $k): array
    {
        return [[(string) $k['ad'], 10, 'metin'], [(string) ($k['ilce'] ?? ''), 6, 'metin'], [(string) ($k['kod'] ?? ''), 4, 'kod'],
            [(string) ($k['il'] ?? ''), 3, 'metin'], [(string) ($k['aciklama'] ?? ''), 2, 'metin']];
    }

    /** Numara alanları: birim > telefon/dahili > not. */
    private static function numaraAlanlari(array $n): array
    {
        return [[(string) $n['birim'], 8, 'metin'], [(string) ($n['telefon'] ?? ''), 5, 'tel'], [(string) ($n['dahili'] ?? ''), 5, 'tel'],
            [(string) ($n['aciklama'] ?? ''), 2, 'metin']];
    }

    /**
     * Rakam terimi kuralı (alan türüne göre; her zaman true/false): telefon/dahili 4+ hanede bitişik rakamların içinde
     * ("4538200", "0216"), daha kısa terim tam rakam grubu ("453", "82"); kurum kodu 3+ hanede kodun içinde; metinde tam
     * sayı ("Vergilendirme 1", "ALO 170").
     */
    public static function rakamUyar(string $t, string $raw, string $tur): bool
    {
        if ($t === '' || !ctype_digit($t) || $raw === '') {
            return false;
        }
        if (($tur === 'tel' && strlen($t) >= 4) || ($tur === 'kod' && strlen($t) >= 3)) {
            return str_contains((string) preg_replace('/\D+/', '', $raw), $t);
        }
        return preg_match('/(?<!\d)' . $t . '(?!\d)/', $raw) === 1;
    }

    /**
     * Zorunlu sayılmayan genel sözcükler (katlanmış): rehberdeki her kayıt bir telefon/iletişim numarasıdır; doğal sorgulardaki
     * bu sözcükler eşleşmezse sonuç elenmez ("kadıköy vd telefon"), eşleşirse küçük ek puan verir. Yalnız bunlardan oluşan
     * sorgu normal aranır.
     */
    public const GENEL = ['telefon', 'telefonu', 'telefonlari', 'tel', 'numara', 'numarasi', 'numaralari', 'iletisim', 'no', 'numaralar'];

    /** TextMatch seçenekleri; rakam kuralı $tur alan türüne bağlanır (tek alanlı puanlama). */
    public static function secenekler(bool $typo = false, string $tur = 'metin'): array
    {
        return ['typo' => $typo, 'maxQuery' => 80, 'generic' => self::GENEL, 'numeric' => static fn (string $t, string $raw, int $fi): bool => self::rakamUyar($t, $raw, $tur)];
    }

    /**
     * Kurum ve numaralarında akıllı arama. Kurum alanları (ad, ilçe, il, kod, açıklama) sorgunun tüm zorunlu terimlerini
     * karşılıyorsa kurumun ($uygun süzgecinden geçen) tüm numaraları; karşılamıyorsa eksik terimleri numaranın kendi
     * alanlarında (birim, telefon, dahili, not) karşılayan numaraları gelir ("kadıköy sicil"). Kurumlar puana göre (eşitte
     * özgün sıra). Yazım hatası toleransı yalnız hatasız arama boş kalırsa. $bosKurum: numarası olmayan kurumlar da aranır
     * (yönetim listesi; yalnız kurum alanları).
     * @param list<array> $kurumlar publicData() biçimi (her kurumda 'numaralar')
     * @param callable|null $uygun fn(array $numara): bool — arama dışı süzgeçler (resmî, servis)
     * @return list<array>
     */
    public static function ara(array $kurumlar, string $q, ?callable $uygun = null, bool $bosKurum = false): array
    {
        $hazir = [];
        foreach ($kurumlar as $k) {
            $nums = $k['numaralar'] ?? [];
            if ($uygun) {
                $nums = array_values(array_filter($nums, $uygun));
            }
            if ($nums || $bosKurum) {
                $k['numaralar'] = $nums;
                $hazir[] = $k;
            }
        }
        $q = trim(mb_substr($q, 0, 80));
        if ($q === '') {
            return $hazir;
        }
        foreach ([false, true] as $typo) {
            $c = TextMatch::compile($q, self::esAnlamlilar(), self::secenekler($typo));
            if (!$c['units'] || $c['allGeneric']) {
                return $hazir;
            }
            $out = (new self())->araDerlenmis($hazir, $c, $typo);
            if ($out || !self::hataAdayi($c)) {
                return $out;
            }
        }
        return [];
    }

    /** Sorguda yazım hatası toleransının uygulanabileceği (4+ harfli, rakamsız) bir sözcük var mı (TextMatch kuralı). */
    public static function hataAdayi(array $c): bool
    {
        foreach ($c['units'] as $u) {
            foreach ($u['alts'] as [$words]) {
                foreach ($words as $w) {
                    if (strlen((string) $w) >= 4 && !preg_match('/\d/', (string) $w)) {
                        return true;
                    }
                }
            }
        }
        return false;
    }

    // Tek sorgu boyunca geçerli önbellekler (araDerlenmis)
    private array $c = [];
    private bool $typo = false;
    /** @var array<string, array<string, bool>> sözcük → token → eşleşebilir mi */
    private array $aday = [];
    /** @var array<string, list<string>> sözcük → sözlükte aday olduğu tokenlar (ön süzgeç) */
    private array $eslesen = [];
    /** @var array<string, array<string, true>> metin → token kümesi */
    private array $tok = [];
    /** @var array<string, float> birim|tür|metin → tek alan puanı (ağırlık 1) */
    private array $puan = [];
    /** @var array<int, array<string, array>> birim → tür → tek birimlik derlenmiş sorgu */
    private array $tek = [];

    /** @return list<array> */
    private function araDerlenmis(array $hazir, array $c, bool $typo): array
    {
        $this->c = $c;
        $this->typo = $typo;
        $units = $c['units'];
        $req = array_keys(array_filter($units, static fn (array $u): bool => $u['required']));
        $alfa = [];
        foreach ($units as $ui => $u) {
            // Harfli terim telefon/dahili alanında eşleşemez; yalnız rakam içeren birimler tel alanına bakar
            $alfa[$ui] = !array_filter($u['alts'], static fn (array $a): bool => (bool) array_filter($a[0], static fn ($w): bool => ctype_digit((string) $w)));
        }
        // Ön süzgeç için sözcük → aday tokenlar (tüm kurumların token kümesi bir kez taranır; kurum başına tarama yerine üyelik)
        $this->eslesen = [];
        if (isset($hazir[0]['_tok'])) {
            $sozluk = [];
            foreach ($hazir as $k) {
                $sozluk += $k['_tok'];
            }
            foreach ($req as $ui) {
                foreach ($units[$ui]['alts'] as [$words]) {
                    foreach ($words as $w) {
                        $w = (string) $w;
                        if (!ctype_digit($w) && !isset($this->eslesen[$w])) {
                            $this->eslesen[$w] = [];
                            foreach ($sozluk as $t => $_) {
                                if ($this->aday[$w][(string) $t] ??= self::tokenAday($w, (string) $t, $typo)) {
                                    $this->eslesen[$w][] = (string) $t;
                                }
                            }
                        }
                    }
                }
            }
        }
        $sonuc = [];
        foreach ($hazir as $i => $k) {
            // Ucuz ön süzgeç (publicData'da hazır _tok/_metin): zorunlu bir terim kurumun ve numaralarının birleşik metninde aday
            // değilse kurum puanlanmaz; 2.000 kurum, 5.000+ numarada aramanın çoğu kurumu burada elenir. Birleşik metin alan alan
            // kuralın üst kümesidir (rakamda 'tel' kuralı metin alanlarını da kapsar; kurum kodu kendi kuralıyla), sonuç değişmez.
            if (isset($k['_tok'])) {
                foreach ($req as $ui) {
                    if (!$this->tokAday($units[$ui], $k['_tok'], $k['_metin'], 'tel')
                        && ((string) $k['kod'] === '' || !$this->alanAday($units[$ui], (string) $k['kod'], 'kod'))) {
                        continue 2;
                    }
                }
            }
            $kAlan = self::kurumAlanlari($k);
            $ks = [];
            $taban = 0.0;
            foreach ($units as $ui => $u) {
                $ks[$ui] = $this->birimPuan($ui, $kAlan, $alfa[$ui]);
                $taban += $u['required'] ? $ks[$ui] : $ks[$ui] * 0.3;
            }
            $eksik = array_values(array_filter($req, static fn (int $ui): bool => $ks[$ui] <= 0));
            if (!$eksik) {
                $sonuc[] = [$taban + $this->tamIfade($kAlan, count($req)), $i, $k];
                continue;
            }
            $nums = [];
            $enIyi = 0.0;
            foreach ($k['numaralar'] as $n) {
                $nAlan = self::numaraAlanlari($n);
                $toplam = 0.0;
                foreach ($eksik as $ui) {
                    $p = $this->birimPuan($ui, $nAlan, $alfa[$ui]);
                    if ($p <= 0) {
                        continue 2;
                    }
                    $toplam += $p;
                }
                $nums[] = $n;
                $enIyi = max($enIyi, $toplam + $this->tamIfade(array_merge($kAlan, $nAlan), count($req)));
            }
            if ($nums) {
                $k['numaralar'] = $nums;
                $sonuc[] = [$taban + $enIyi, $i, $k];
            }
        }
        usort($sonuc, static fn (array $a, array $b): int => [$b[0], $a[1]] <=> [$a[0], $b[1]]);
        return array_map(static fn (array $s): array => $s[2], $sonuc);
    }

    /**
     * Birimin alanlardaki en iyi puanı (tek alan puanı × ağırlık; TextMatch'in birim puanıyla aynı). Aynı metin bir kez
     * puanlanır; puanlamadan önce ucuz aday süzgeci (TextMatch kurallarının üst kümesi) çalışır.
     */
    private function birimPuan(int $ui, array $alanlar, bool $alfa): float
    {
        $u = $this->c['units'][$ui];
        $best = 0.0;
        foreach ($alanlar as [$metin, $w, $tur]) {
            if ($metin === '' || ($alfa && $tur === 'tel')) {
                continue;
            }
            $key = $ui . '|' . $tur . '|' . $metin;
            if (!isset($this->puan[$key])) {
                $this->puan[$key] = $tur === 'tel' ? self::telPuan($u, $metin)
                    : ($this->alanAday($u, $metin, $tur) ? TextMatch::score($this->tekBirim($ui, $tur), [[$metin, 1]]) : 0.0);
            }
            $best = max($best, $this->puan[$key] * $w);
        }
        return $best;
    }

    /**
     * Telefon/dahili alanı: yalnız rakamdan oluşan seçenekler eşleşebilir; rakam terimi TextMatch'te numeric kuralının
     * sonucunu (1.0) aldığından puan doğrudan seçeneğin katsayısıdır (TextMatch::score ile aynı, tokenlamadan).
     */
    private static function telPuan(array $u, string $metin): float
    {
        $best = 0.0;
        foreach ($u['alts'] as [$words, $factor]) {
            foreach ($words as $w) {
                if (!ctype_digit((string) $w) || !self::rakamUyar((string) $w, $metin, 'tel')) {
                    continue 2;
                }
            }
            $best = max($best, (float) $factor);
        }
        return $best;
    }

    private function tekBirim(int $ui, string $tur): array
    {
        if (!isset($this->tek[$ui][$tur])) {
            $u = $this->c['units'][$ui];
            $u['required'] = true;
            $this->tek[$ui][$tur] = ['units' => [$u], 'phrase' => $u['label'],
                'opts' => array_replace($this->c['opts'], ['numeric' => self::secenekler($this->typo, $tur)['numeric']])];
        }
        return $this->tek[$ui][$tur];
    }

    /** Birimin seçeneklerinden birinin tüm sözcükleri bu metinde eşleşebilir mi (üst küme). */
    private function alanAday(array $u, string $metin, string $tur): bool
    {
        return $this->tokAday($u, $this->tok[$metin] ??= array_fill_keys(TextMatch::tokens($metin), true), $metin, $tur);
    }

    /** alanAday'ın hazır token kümesiyle biçimi. @param array<string, true> $tok */
    private function tokAday(array $u, array $tok, string $metin, string $tur = 'kod'): bool
    {
        foreach ($u['alts'] as [$words]) {
            foreach ($words as $w) {
                $w = (string) $w;
                if (ctype_digit($w)) {
                    if (!self::rakamUyar($w, $metin, $tur)) {
                        continue 2;
                    }
                    continue;
                }
                if (isset($this->eslesen[$w]) && count($this->eslesen[$w]) < count($tok)) {
                    foreach ($this->eslesen[$w] as $t) {
                        if (isset($tok[$t])) {
                            continue 2;
                        }
                    }
                    continue 2;
                }
                $var = false;
                foreach ($tok as $t => $_) {
                    $t = (string) $t;
                    if ($this->aday[$w][$t] ??= self::tokenAday($w, $t, $this->typo)) {
                        $var = true;
                        break;
                    }
                }
                if (!$var) {
                    continue 2;
                }
            }
            return true;
        }
        return false;
    }

    /** Tam ifade ödülü (TextMatch ile aynı): çok birimli sorguda bir alan zorunlu kısmı sırasıyla içeriyorsa + ağırlık × 0.5. */
    private function tamIfade(array $alanlar, int $nReq): float
    {
        $phrase = (string) $this->c['phrase'];
        if ($nReq < 2 || $phrase === '') {
            return 0.0;
        }
        $b = 0.0;
        foreach ($alanlar as [$t, $w]) {
            if ($t !== '' && str_contains(' ' . TextMatch::fold((string) $t) . ' ', ' ' . $phrase . ' ')) {
                $b = max($b, $w * 0.5);
            }
        }
        return $b;
    }

    /** Sözcük tokenla TextMatch kurallarından biriyle eşleşebilir mi (tam, önek, ters önek, kök, yazım hatası; üst küme). */
    private static function tokenAday(string $w, string $tok, bool $typo): bool
    {
        static $kok = [];
        if ($tok === $w) {
            return true;
        }
        $lw = strlen($w);
        $lt = strlen($tok);
        if (($lw >= 3 && $lt > $lw && str_starts_with($tok, $w)) || ($lt >= 3 && $lt < $lw && str_starts_with($w, $tok))) {
            return true;
        }
        $kw = $kok[$w] ??= TextMatch::stem($w);
        $kt = $kok[$tok] ??= TextMatch::stem($tok);
        if ($kw === $kt || $tok === $kw) {
            return true;
        }
        if ($typo && $lw >= 4 && $lt >= 3) {
            $max = TextMatch::typoMax($lw);
            return abs($lt - $lw) <= $max && levenshtein($w, $tok) <= $max;
        }
        return false;
    }

    /** @return list<string> vurgulanacak terimler (sorgu + eş anlamlıları) */
    public static function vurguTerimleri(string $q): array
    {
        return trim($q) === '' ? [] : TextMatch::terms(TextMatch::compile($q, self::esAnlamlilar(), self::secenekler()));
    }

    /** Kaçışlanmış HTML; eşleşen sözcükler <mark> içinde (terim yoksa yalnız kaçış). */
    public static function vurgula(string $metin, array $terimler): string
    {
        return $terimler ? TextMatch::highlightTerms($metin, $terimler) : htmlspecialchars($metin, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** Telefon sorgudaki bir rakam terimiyle eşleşiyor mu (4+ hane bitişik rakamlarda, kısa terim tam grup olarak). */
    public static function telEslesir(string $tel, array $terimler): bool
    {
        $d = (string) preg_replace('/\D+/', '', $tel);
        foreach ($terimler as $t) {
            $t = (string) $t;
            if ($t !== '' && ctype_digit($t) && (strlen($t) >= 4 ? str_contains($d, $t) : (strlen($t) >= 2 && preg_match('/(?<!\d)' . $t . '(?!\d)/', $tel) === 1))) {
                return true;
            }
        }
        return false;
    }

    /**
     * "Bunu mu demek istediniz?": sözlük kurum adları, ilçeler, birim adları ve eş anlamlılar; öneri de sonuç vermiyorsa null.
     */
    public static function oneri(array $kurumlar, string $q, ?callable $uygun = null): ?string
    {
        $q = trim(mb_substr($q, 0, 80));
        if (mb_strlen($q) < 3) {
            return null;
        }
        $sozluk = [];
        foreach ($kurumlar as $k) {
            $sozluk[$k['ad']] = true;
            $sozluk[(string) ($k['ilce'] ?? '')] = true;
            foreach ($k['numaralar'] ?? [] as $n) {
                $sozluk[(string) $n['birim']] = true;
            }
        }
        foreach (self::esAnlamlilar() as $g) {
            foreach ($g as $t) {
                $sozluk[$t] = true;
            }
        }
        $s = TextMatch::suggest($q, array_map('strval', array_keys($sozluk)));
        return $s !== null && TextMatch::fold($s) !== TextMatch::fold($q) && self::ara($kurumlar, $s, $uygun) ? $s : null;
    }

    /**
     * Yönetim listesi araması (Yönetim → Kurum Numaraları): yalnız kurum alanları, aynı kurallar. $rows: kurumlar tablosu satırları.
     * @return list<array>
     */
    public static function yonetimAra(array $rows, string $q): array
    {
        $rows = array_map(static fn (array $r): array => $r + ['numaralar' => []], $rows);
        return array_map(static function (array $r): array {
            unset($r['numaralar']);
            return $r;
        }, self::ara($rows, $q, null, true));
    }

    // ---------------------------------------------------------------- rehber görünümü (/kurum-numaralari)

    /** Telefon alanındaki numaralar ("0212 453 82 00, 0212 453 82 01" / "… / …" / "… - …" ayrılır). @return list<string> */
    public static function telParcala(string $t): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\s*(?:,|\/|\s[-–]\s)\s*/u', $t) ?: []), static fn ($x) => $x !== ''));
    }

    /** Kısa hat mı: 3–4 haneli (170, 189) ya da 444 / 0850 ile başlayan ulusal çağrı numarası. */
    public static function kisaHatMi(string $tel): bool
    {
        $d = (string) preg_replace('/\D+/', '', $tel);
        return (strlen($d) >= 3 && strlen($d) <= 4) || (strlen($d) === 7 && str_starts_with($d, '444')) || (strlen($d) === 11 && str_starts_with($d, '0850'));
    }

    /**
     * Sık aranan kısa hatlar şeridi: veriden türetilir (koda numara gömülmez). Aynı numara bir kez (ilk kurum); sıra: kısa
     * hane önce, sonra rakam sırası. @return list<array{kurum_id:int, kurum:string, birim:string, telefon:string, yol:string}>
     */
    public static function kisaHatlar(array $kurumlar): array
    {
        $out = [];
        foreach ($kurumlar as $k) {
            foreach ($k['numaralar'] ?? [] as $n) {
                foreach (self::telParcala((string) $n['telefon']) as $t) {
                    $d = (string) preg_replace('/\D+/', '', $t);
                    if (self::kisaHatMi($t) && !isset($out[$d])) {
                        $out[$d] = ['kurum_id' => (int) $k['id'], 'kurum' => (string) $k['ad'], 'birim' => (string) $n['birim'], 'telefon' => $t,
                            'yol' => self::sayfaYolu($k)];
                    }
                }
            }
        }
        uksort($out, static fn ($a, $b): int => [strlen((string) $a), (string) $a] <=> [strlen((string) $b), (string) $b]);
        return array_values($out);
    }

    /**
     * Dizin kartında gösterilen öne çıkan numaralar (en çok $max): santral/çağrı merkezi önce, faks ve eski bina hattı hiç; yoksa telefonu olan
     * ilk numaralar. Her öğe tek telefon taşır. @return list<array{birim:string, telefon:string}>
     */
    public static function oneCikan(array $k, int $max = 2): array
    {
        $aday = [[], []];
        foreach ($k['numaralar'] ?? [] as $n) {
            if (trim((string) $n['telefon']) === '' || in_array('faks', $n['servis'] ?? self::servisleri((string) $n['birim']), true) || self::eskiBinaMi($n)) {
                continue;
            }
            $santral = in_array('santral', $n['servis'] ?? self::servisleri((string) $n['birim']), true);
            foreach (self::telParcala((string) $n['telefon']) as $t) {
                $aday[$santral ? 0 : 1][] = ['birim' => (string) $n['birim'], 'telefon' => $t];
            }
        }
        return array_slice(array_merge($aday[0], $aday[1]), 0, $max);
    }

    // ---------------------------------------------------------------- kurum sayfası (/kurum-numaralari/{slug})

    /** Rotada sabit alt yollar: slug olamaz. */
    public const AYRILMIS_SLUGLAR = ['numaralar', 'talep', 'il'];

    /**
     * Hizmet binası taşınmış dairede eski binadan kalan, güncel resmî listede (GİB il rehberi) bulunmayan hat. Satır silinmez (numara
     * hâlâ çalışıyor olabilir); notu bu ifadeyle başlar, sayfada soluk ve "Eski bina" etiketli, listenin sonunda gösterilir, öne çıkan
     * numara ve yapılandırılmış veri dışında kalır.
     */
    public const ESKI_BINA_NOTU = 'Eski hizmet binası hattı; daire taşındı, güncelliği doğrulanmadı';

    public static function eskiBinaMi(array $n): bool
    {
        return str_starts_with(trim((string) ($n['aciklama'] ?? $n['not'] ?? '')), 'Eski hizmet binası hattı');
    }

    /** 81 il: il sayfası (/kurum-numaralari/il/{il}) yalnız bunlar için; "Türkiye geneli" gibi il olmayan değerler sayfa almaz. */
    public const IL_ADLARI = ['Adana', 'Adıyaman', 'Afyonkarahisar', 'Ağrı', 'Aksaray', 'Amasya', 'Ankara', 'Antalya', 'Ardahan', 'Artvin', 'Aydın',
        'Balıkesir', 'Bartın', 'Batman', 'Bayburt', 'Bilecik', 'Bingöl', 'Bitlis', 'Bolu', 'Burdur', 'Bursa', 'Çanakkale', 'Çankırı', 'Çorum',
        'Denizli', 'Diyarbakır', 'Düzce', 'Edirne', 'Elazığ', 'Erzincan', 'Erzurum', 'Eskişehir', 'Gaziantep', 'Giresun', 'Gümüşhane', 'Hakkari',
        'Hatay', 'Iğdır', 'Isparta', 'İstanbul', 'İzmir', 'Kahramanmaraş', 'Karabük', 'Karaman', 'Kars', 'Kastamonu', 'Kayseri', 'Kilis',
        'Kırıkkale', 'Kırklareli', 'Kırşehir', 'Kocaeli', 'Konya', 'Kütahya', 'Malatya', 'Manisa', 'Mardin', 'Mersin', 'Muğla', 'Muş', 'Nevşehir',
        'Niğde', 'Ordu', 'Osmaniye', 'Rize', 'Sakarya', 'Samsun', 'Şanlıurfa', 'Siirt', 'Sinop', 'Sivas', 'Şırnak', 'Tekirdağ', 'Tokat', 'Trabzon',
        'Tunceli', 'Uşak', 'Van', 'Yalova', 'Yozgat', 'Zonguldak'];

    /** Kurumun il değeri 81 ilden biriyse il sayfası adresi parçası (ör. "istanbul"), değilse null. */
    public static function ilSlug(string $il): ?string
    {
        $n = self::norm($il);
        foreach (self::IL_ADLARI as $ad) {
            if (self::norm($ad) === $n) {
                return slugify($ad);
            }
        }
        return null;
    }

    /** Adres parçasından il adı ("istanbul" → "İstanbul"); 81 ilden biri değilse null. */
    public static function ilAdi(string $slug): ?string
    {
        foreach (self::IL_ADLARI as $ad) {
            if (slugify($ad) === $slug) {
                return $ad;
            }
        }
        return null;
    }

    public static function ilYolu(string $il): ?string
    {
        $s = self::ilSlug($il);
        return $s !== null ? '/kurum-numaralari/il/' . $s : null;
    }

    /**
     * Yayımlanan kurumu olan iller: slug => ['ad' => il, 'kurumlar' => dizin sırasında kurumlar]; il adına göre sıralı.
     * @return array<string, array{ad:string, kurumlar:list<array>}>
     */
    public static function iller(array $all): array
    {
        $out = [];
        foreach ($all as $k) {
            $s = self::ilSlug((string) $k['il']);
            if ($s === null) {
                continue;
            }
            $out[$s]['ad'] ??= (string) self::ilAdi($s);
            $out[$s]['kurumlar'][] = $k;
        }
        uasort($out, static fn ($a, $b): int => strcmp(self::norm($a['ad']), self::norm($b['ad'])));
        return $out;
    }

    /** İstanbul ilçeleri: kurum adındaki ilçe ile hizmet binası ilçesi farklıysa açık not yazmak için (KurumRehberi::binaNotu). */
    public const ISTANBUL_ILCELERI = ['Adalar', 'Arnavutköy', 'Ataşehir', 'Avcılar', 'Bağcılar', 'Bahçelievler', 'Bakırköy', 'Başakşehir', 'Bayrampaşa',
        'Beşiktaş', 'Beykoz', 'Beylikdüzü', 'Beyoğlu', 'Büyükçekmece', 'Çatalca', 'Çekmeköy', 'Esenler', 'Esenyurt', 'Eyüpsultan', 'Fatih',
        'Gaziosmanpaşa', 'Güngören', 'Kadıköy', 'Kağıthane', 'Kartal', 'Küçükçekmece', 'Maltepe', 'Pendik', 'Sancaktepe', 'Sarıyer', 'Silivri',
        'Sultanbeyli', 'Sultangazi', 'Şile', 'Şişli', 'Tuzla', 'Ümraniye', 'Üsküdar', 'Zeytinburnu'];

    /** Kurum adından slug: Türkçe karakter dönüşümü, en çok 80 karakter (sözcük sınırında). */
    public static function slugUret(string $ad): string
    {
        $s = slugify($ad);
        if (strlen($s) > 80) {
            $s = substr($s, 0, 80);
            $s = str_contains($s, '-') ? substr($s, 0, (int) strrpos($s, '-')) : $s;
        }
        return $s !== '' ? $s : 'kurum';
    }

    /**
     * Slug'ları kurum adlarıyla eşitler (kimlik sırasıyla, belirlenimci): ad değişmediyse mevcut slug korunur; değiştiyse yeni slug
     * yazılır ve eskisi kurum_slug_gecmisi'ne geçer (eski adres 301). Çakışmada önce il eklenir, sonra -2, -3 … Ayrılmış alt yollar
     * ve başka kurumun eski slug'ları kullanılmaz. Pasif kurumlar da slug alır (adresleri 301 ile dizine gider). @return int değişen kurum
     */
    public static function slugEsitle(Database $db): int
    {
        $rows = $db->fetchAll('SELECT id, ad, il, slug FROM kurumlar ORDER BY id');
        $gecmis = [];
        foreach ($db->fetchAll('SELECT slug, kurum_id FROM kurum_slug_gecmisi') as $g) {
            $gecmis[(string) $g['slug']] = (int) $g['kurum_id'];
        }
        $alinan = array_fill_keys(self::AYRILMIS_SLUGLAR, -1);
        $plan = [];
        // Aynı taban slug'ı birden çok ilde (aynı adlı vergi daireleri): yeni slug doğrudan il ekiyle verilir ("kale-vergi-dairesi-sivas"),
        // ilk eklenen kurum tabanı kapmaz. Var olan slug'lar aşağıdaki koruma kuralıyla değişmez.
        $tabanIl = [];
        foreach ($rows as $r) {
            $tabanIl[self::slugUret((string) $r['ad'])][slugify((string) $r['il'])] = true;
        }
        foreach ($rows as $r) {
            $id = (int) $r['id'];
            $base = self::slugUret((string) $r['ad']);
            $cur = (string) ($r['slug'] ?? '');
            $uygun = static fn (string $s): bool => !isset($alinan[$s]) && (!isset($gecmis[$s]) || $gecmis[$s] === $id);
            $il = slugify((string) $r['il']);
            // Mevcut slug yalnız bu adın çakışma biçimlerinden biriyse korunur (taban, taban-il, taban-N); ad kısalınca ("X Ek" → "X")
            // eski "x-ek" önek eşleşmesiyle korunmaz
            if ($cur !== '' && preg_match('/^' . preg_quote($base, '/') . '(-(?:' . ($il !== '' ? preg_quote($il, '/') . '|' : '') . '\d+))?$/', $cur) && $uygun($cur)) {
                $alinan[$cur] = $id;
                continue;
            }
            $aday = [$base];
            if ($il !== '' && !str_ends_with($base, '-' . $il)) {
                if (count($tabanIl[$base] ?? []) > 1) {
                    array_unshift($aday, $base . '-' . $il);
                } else {
                    $aday[] = $base . '-' . $il;
                }
            }
            for ($i = 2; $i < 1000; $i++) {
                $aday[] = $base . '-' . $i;
            }
            foreach ($aday as $s) {
                if ($uygun($s)) {
                    $alinan[$s] = $id;
                    $plan[$id] = [$cur, $s];
                    break;
                }
            }
        }
        if (!$plan) {
            return 0;
        }
        $now = Database::now();
        $db->transaction(static function () use ($db, $plan, $now): void {
            // Önce eski değerler boşaltılır (benzersiz indekste geçici çakışma olmasın), sonra yeni slug'lar yazılır
            foreach ($plan as $id => [$eski]) {
                if ($eski !== '') {
                    $db->query('UPDATE kurumlar SET slug = NULL WHERE id = ?', [$id]);
                }
            }
            foreach ($plan as $id => [$eski, $yeni]) {
                $db->query('DELETE FROM kurum_slug_gecmisi WHERE slug = ?', [$yeni]); // ad eski hâline döndüyse
                if ($eski !== '') {
                    $db->query('DELETE FROM kurum_slug_gecmisi WHERE slug = ?', [$eski]);
                    $db->query('INSERT INTO kurum_slug_gecmisi (slug, kurum_id, created_at) VALUES (?, ?, ?)', [$eski, $id, $now]);
                }
                $db->query('UPDATE kurumlar SET slug = ? WHERE id = ?', [$yeni, $id]);
            }
        });
        return count($plan);
    }

    /** Kurum sayfasının yolu (slug yoksa dizindeki çapa). */
    public static function sayfaYolu(array $k): string
    {
        $s = (string) ($k['slug'] ?? '');
        return $s !== '' ? '/kurum-numaralari/' . $s : '/kurum-numaralari#kurum-' . (int) $k['id'];
    }

    /** Adın içinde hizmet binasının ilçesinden farklı bir İstanbul ilçesi geçiyor mu: o ilçe (ör. Bakırköy VD → "Bakırköy"), yoksa null. */
    public static function adIlcesi(array $k): ?string
    {
        $ad = ' ' . self::norm((string) $k['ad']) . ' ';
        $bina = self::norm((string) ($k['ilce'] ?? ''));
        if ($bina === '' || KurumRehberi::norm((string) ($k['il'] ?? '')) !== self::norm('İstanbul')) {
            return null;
        }
        foreach (self::ISTANBUL_ILCELERI as $ilce) {
            if (str_contains($ad, ' ' . self::norm($ilce) . ' ') && self::norm($ilce) !== $bina) {
                return $ilce;
            }
        }
        return null;
    }

    /** Hizmet binası adındaki ilçeden farklı mı (63 kurumda not fazlaydı). */
    public static function binaFarkli(array $k): bool
    {
        // Yalnız adında başka bir ilçe geçen ve binası başka ilçede olan kurum (ör. Bakırköy VD → Fatih); adında ilçe geçmeyen
        // kurumda (Boğaziçi Kurumlar VD, Mali Hizmetler SGM …) not karışıklık gidermez, gürültü olur
        return self::adIlcesi($k) !== null;
    }

    /** "Bakırköy Vergi Dairesi'nin hizmet binası Fatih ilçesindedir (Bakırköy'de değil)." — gerekmiyorsa null. */
    public static function binaNotu(array $k): ?string
    {
        if (!self::binaFarkli($k)) {
            return null;
        }
        $x = self::adIlcesi($k);
        return 'Hizmet binası ' . $k['ilce'] . ' ilçesindedir (adındaki ' . $x . ' ilçesinde değil).';
    }

    /** Sayfada gösterilen son güncelleme (kurum ve numaralarının en yenisi; Y-m-d H:i:s ya da null). */
    public static function sonGuncelleme(array $k): ?string
    {
        $d = array_filter([(string) ($k['updated_at'] ?? ''), ...array_map(static fn ($n) => (string) ($n['updated_at'] ?? ''), $k['numaralar'] ?? [])],
            static fn ($v) => $v !== '' && strtotime($v) !== false);
        return $d ? (string) max($d) : null;
    }

    /**
     * İnce içerik: 3'ten az numaralı VE resmî kaynaklı olmayan kurum sayfası noindex (sitemap dışı). Resmî kaynaklı az numaralı
     * kurumlar (SGK merkezleri: santral + faks + adres; ALO 170, VİMER) aranan, doğrulanmış bilgi olduğu için dizine açıktır.
     */
    public static function inceMi(array $k): bool
    {
        // Yalnız defterdarlığın ortak santralini veren birim (KurumRehberi::isaretle): sayfa il sayfasındaki satırdan fazlasını söylemez
        return !empty($k['ortak_santral']) || (count($k['numaralar'] ?? []) < 3 && ($k['kaynak_turu'] ?? '') !== 'resmi');
    }

    /** Aynı tür ve ildeki yakın kurumlar: önce aynı hizmet binası ilçesi, sonra dizin sırası; en çok $max. */
    public static function yakinKurumlar(array $all, array $k, int $max = 6): array
    {
        $ilce = self::norm((string) $k['ilce']);
        $ad = array_values(array_filter($all, static fn ($x) => (int) $x['id'] !== (int) $k['id'] && $x['tur'] === $k['tur']
            && self::norm((string) $x['il']) === self::norm((string) $k['il'])));
        usort($ad, static fn ($a, $b) => [self::norm((string) $a['ilce']) === $ilce ? 0 : 1] <=> [self::norm((string) $b['ilce']) === $ilce ? 0 : 1]);
        return array_slice($ad, 0, $max); // usort kararlı (PHP 8): eşitler dizin sırasında kalır
    }

    /** Telefonu tel: bağlantısına çevirir ("0212 453 82 00" → "+902124538200"; kısa numara olduğu gibi). */
    public static function telHref(string $tel): string
    {
        $d = preg_replace('/\D/', '', $tel) ?? '';
        if (strlen($d) === 11 && $d[0] === '0') {
            return '+90' . substr($d, 1);
        }
        if (strlen($d) > 11 && str_starts_with($d, '00')) {
            return '+' . substr($d, 2); // "0090 312 189 11 22" → +903121891122
        }
        return $d;
    }

    /**
     * Numaranın yanındaki "Ara" düğmesi: sunucuda basılan tel: bağlantısı (JS'siz çalışır, ilk boyamada yerini alır). Görünümler
     * bunu numara bağlantısının (a[data-kr-tel]) HEMEN ARDINA koyar; kurumlar.js "Kopyala"yı bundan sonraya ekler
     * (sıra: numara · Ara · Kopyala). Sınıf .kr-cagri: .kr-ara arama formunun sınıfıdır. Stil: main.css .kr-cagri.
     * Erişilebilir ad görünen "Ara" sözcüğünü içerir (WCAG 2.5.3). Rakamsız metinde boş döner.
     * Numara ile düğme arasında gerçek bir boşluk karakteri bulunur (aşağıdaki açıklama).
     */
    public static function araDugme(string $tel): string
    {
        $tel = trim($tel);
        $href = self::telHref($tel);
        if ($href === '') {
            return '';
        }
        // Baştaki boşluk: düğme numaraya bitişik basılırsa sayfanın düz metninde (arama sonucu özetinde) "0212 453 82 00Ara" görünür.
        // Esnek/ızgara yerleşimde boşluk düğümü yer kaplamaz; JS'in kullandığı nextElementSibling metin düğümünü atlar.
        return ' <a class="kr-cagri" href="tel:' . \e($href) . '" aria-label="' . \e($tel . ' numarasını ara') . '">'
            . '<svg class="kr-cagri-ico" viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
            . '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/></svg>'
            . 'Ara</a>';
    }

    /**
     * Rozetteki tür etiketi. Defterdarlık kayıtları dizinde vergi daireleriyle birlikte listelenir (aranan yer orası), ama bir
     * defterdarlık vergi dairesi değildir: rozet "Vergi dairesi" yerine "Defterdarlık" der.
     */
    public static function turEtiketi(array $k): string
    {
        if (str_ends_with(self::norm((string) ($k['ad'] ?? '')), 'defterdarlığı')) {
            return 'Defterdarlık';
        }
        return self::TURLER[$k['tur'] ?? ''] ?? '';
    }

    /**
     * Kaynak alanını parçalar: "GİB — Adres ve Telefon Bilgileri (Ankara › Merkez): https://… ; Müdürlükler: https://…" →
     * [['ad' => 'GİB — Adres ve Telefon Bilgileri', 'url' => 'https://…'], ['ad' => 'Müdürlükler', 'url' => 'https://…']].
     * Adresi olmayan kaynak (kullanıcı derlemesi, "GİB PDF") tek parça döner, url null. Ayraç " ; ".
     * @return list<array{ad:string, url:?string}>
     */
    public static function kaynakParcala(string $kaynak): array
    {
        $out = [];
        foreach (preg_split('/\s+;\s+/u', trim($kaynak)) ?: [] as $p) {
            $p = trim($p);
            if ($p === '') {
                continue;
            }
            if (preg_match('#^(.*?)\s*:\s*(https?://\S+)$#u', $p, $m)) {
                // Parantez içi gezinme yolu ("(Ankara › Merkez › …)") bağlantı metninde gereksiz: adres zaten oraya götürür
                $ad = trim((string) preg_replace('/\s*\([^()]*\)\s*$/u', '', $m[1]));
                $out[] = ['ad' => $ad !== '' ? $ad : $m[1], 'url' => $m[2]];
            } else {
                $out[] = ['ad' => $p, 'url' => null];
            }
        }
        return $out;
    }

    /**
     * Kaynak bağlantısı tıklanabilir basılacak mı: yalnız https/http ve kamu alanı (.gov.tr) ya da kamu kurumu niteliğindeki meslek
     * kuruluşunun kendi alanı. Başka alan düz metin kalır (rehber, kurumun yerine üçüncü taraf siteye yönlendirmesin).
     */
    public static function resmiAdresMi(?string $url): bool
    {
        if ($url === null || !preg_match('#^https?://#i', $url)) {
            return false;
        }
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        return $host !== '' && (str_ends_with($host, '.gov.tr') || in_array($host, ['ito.org.tr', 'www.ito.org.tr'], true));
    }

    /** Adresin harita aramasında açılan bağlantısı (dış servis; sayfaya harita gömülmez, betik yüklenmez). */
    public static function haritaAdresi(string $adres): string
    {
        return 'https://www.google.com/maps/search/?api=1&query=' . urlencode(trim($adres));
    }

    /**
     * Arama sonucu açıklaması için sokak düzeyinde kısa adres: mahalle öneki, posta kodu, sondaki il ve parantez notu atılır, ilçe
     * yoksa eklenir ("Maltepe Mah. Gümüşsuyu Cad. No:60 34010 Zeytinburnu / İstanbul" → "Gümüşsuyu Cad. No:60 Zeytinburnu").
     * Mahalle öneki yalnız ardında cadde/sokak/bulvar adı kalıyorsa atılır (aksi hâlde yalnız "No:13" kalırdı). Adres yoksa boş.
     */
    public static function sokakAdresi(array $k): string
    {
        $a = trim((string) ($k['adres'] ?? ''));
        if ($a === '') {
            return '';
        }
        $a = (string) preg_replace('/\s*\([^()]*\)\s*$/u', '', $a);
        $a = (string) preg_replace('/\bPK\s*:?\s*\d+|\b\d{5}\b/u', ' ', $a);
        $il = trim((string) ($k['il'] ?? ''));
        if ($il !== '') {
            $a = (string) preg_replace('/[\s,\/\-–]*' . preg_quote($il, '/') . '\s*$/u', '', $a);
        }
        $cadde = '/\b(Cad|Cd|Caddesi|Sok|Sk|Sokak|Sokağı|Bul|Bulvar|Bulvarı|Yolu|Yanyol|Yokuşu|Meydanı|Çıkmazı)\b/iu';
        $kirp = (string) preg_replace('/^.*?\b(Mahallesi|Mah\.|Mh\.)\s*/iu', '', $a, 1);
        if ($kirp !== $a && preg_match($cadde, $kirp)) {
            $a = $kirp;
        }
        $a = (string) preg_replace(['/\s+/u', '/^[\s,\/\-–]+|[\s,\/\-–]+$/u'], [' ', ''], $a);
        $ilce = trim((string) ($k['ilce'] ?? ''));
        if ($ilce !== '' && !str_contains(self::norm($a), self::norm($ilce))) {
            $a .= ' ' . $ilce;
        }
        return $a;
    }

    /**
     * Kurum sayfasındaki "sık aranan ilgili hatlar": vergi idaresi kurumlarında VİMER 189, GİB'de ayrıca e-Belge destek sayfası,
     * SGK birimlerinde ALO 170. Hatlar rehber verisinden okunur (yayında değilse çıkmaz); kurumun kendisi listelenmez.
     * @return list<array> kurum kayıtları (publicData biçimi)
     */
    public static function ilgiliHatlar(array $all, array $k): array
    {
        $ad = self::norm((string) $k['ad']);
        $sluglar = [];
        if (str_starts_with($ad, self::norm('Gelir İdaresi Başkanlığı'))) {
            $sluglar = ['vergi-iletisim-merkezi-vimer', 'gelir-idaresi-baskanligi-e-belge-uygulamalari'];
        } elseif ($k['tur'] === 'vergi_dairesi' || $k['tur'] === 'defterdarlik') {
            $sluglar = ['vergi-iletisim-merkezi-vimer'];
        } elseif ($k['tur'] === 'sgk') {
            $sluglar = ['alo-170-sgk-iletisim-merkezi'];
        }
        $by = [];
        foreach ($all as $x) {
            $by[(string) ($x['slug'] ?? '')] = $x;
        }
        $out = [];
        foreach ($sluglar as $s) {
            if (isset($by[$s]) && (int) $by[$s]['id'] !== (int) $k['id']) {
                $out[] = $by[$s];
            }
        }
        return $out;
    }
}
