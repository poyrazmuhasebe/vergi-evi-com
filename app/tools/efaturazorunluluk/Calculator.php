<?php
declare(strict_types=1);

namespace App\Tools\Efaturazorunluluk;

use InvalidArgumentException;

/**
 * e-Fatura / e-Arşiv / e-SMM zorunluluk kontrolü (509 Sıra No.lu VUK Genel Tebliği; 573 ve 589 Sıra No. değişiklikleriyle).
 * Saf fonksiyonlar: tarih 'YYYY-AA-GG' metni, tutarlar float. Görünüm betiği (views/index.php) aynı mantığı birebir uygular.
 */
final class Calculator
{
    public const DEFTERLER = [
        'bilanco' => 'Bilanço esası',
        'isletme' => 'İşletme hesabı esası',
        'basit' => 'Basit usul',
    ];

    public const FAALIYETLER = [
        'internet' => 'İnternet üzerinden mal veya hizmet satışı (kendi siteniz, pazaryeri, diğer elektronik ortamlar)',
        'gayrimenkul' => 'Gayrimenkul inşa, alım, satım, kiralama veya bunlara aracılık',
        'motorlu' => 'Motorlu taşıt imal, alım, satım, kiralama veya bunlara aracılık',
        'araci' => 'E-ticaret aracı hizmet sağlayıcı (pazaryeri işletmecisi)',
        'ilanreklam' => 'İnternette gayrimenkul/motorlu taşıt ilanı yayımlama ya da internet reklamcılığı aracılığı',
        'otel' => 'Belgeli otel işletmesi (Kültür ve Turizm Bakanlığı veya belediye belgeli)',
        'epdk' => 'ÖTV (I) sayılı liste malları nedeniyle EPDK lisansı (bayilik dahil)',
        'otv3' => 'ÖTV (III) sayılı liste mallarının imali, inşası veya ithali',
        'sebze' => 'Sebze-meyve komisyoncusu veya tüccarı (5957 sayılı Kanun)',
        'sgk' => 'SGK ile sözleşmeli sağlık hizmeti sunucusu, ilaç veya medikal malzeme tedarikçisi',
        'sarj' => 'EPDK şarj ağı işletmecisi veya sertifikalı şarj istasyonu işletmecisi',
        'serbest' => 'Serbest meslek faaliyeti (vergiden muaf olmayan)',
    ];

    /** meta.php 'settings' varsayılanları; canlıda değerler Tax::get() ile okunur (tool.php). */
    public const DEFAULT_PARAMS = [
        'esik_2018_2020' => 5000000.0,
        'esik_2021' => 4000000.0,
        'esik_genel' => 3000000.0,
        'esik_sektorel_2020_2021' => 1000000.0,
        'esik_sektorel' => 500000.0,
        'portal_esik' => 3000.0,
        'kagit_sinir_baslangic' => '2025-01-01',
        'kagit_bitis_bilanco' => '2026-01-01',
        'kagit_bitis_isletme' => '2027-01-01',
    ];

    public const ILK_YIL = 2018;

    /**
     * @param array{defter:string, f:array<string,bool>, hasilat:array<int,float|null>, internet:array<int,float|null>, baslama:?string} $in
     * @param array<string, float|string> $p
     * @return array{bugun:string, belgeler:list<array<string,mixed>>, notlar:list<string>}
     */
    public static function kontrol(array $in, array $p, string $bugun): array
    {
        $buYil = (int) substr($bugun, 0, 4);
        $defter = $in['defter'];
        if (!isset(self::DEFTERLER[$defter])) {
            throw new InvalidArgumentException('Defter türünü seçin (bilanço esası, işletme hesabı esası veya basit usul).');
        }
        $f = [];
        foreach (array_keys(self::FAALIYETLER) as $k) {
            $f[$k] = !empty($in['f'][$k]);
        }
        $h = [];
        $net = [];
        for ($y = self::ILK_YIL; $y <= $buYil; $y++) {
            $hv = $in['hasilat'][$y] ?? null;
            $iv = $in['internet'][$y] ?? null;
            if ($hv !== null && is_nan($hv)) {
                throw new InvalidArgumentException($y . ' brüt satış hasılatını yalnızca rakam ve ondalık için virgülle girin (ör. 3.000.000).');
            }
            if ($iv !== null && is_nan($iv)) {
                throw new InvalidArgumentException($y . ' internet satış hasılatını yalnızca rakam ve ondalık için virgülle girin (ör. 500.000).');
            }
            if (($hv !== null && $hv < 0) || ($iv !== null && $iv < 0)) {
                throw new InvalidArgumentException($y . ' yılı için girilen hasılat negatif olamaz.');
            }
            if ($iv !== null && $iv > 0 && $hv === null) {
                throw new InvalidArgumentException($y . ' yılı için önce brüt satış hasılatını girin.');
            }
            if ($iv !== null && $hv !== null && $iv > $hv) {
                throw new InvalidArgumentException($y . ' internet satış hasılatı, aynı yılın brüt satış hasılatından büyük olamaz.');
            }
            $h[$y] = $hv;
            $net[$y] = $iv;
        }
        if ($h[$buYil - 2] === null || $h[$buYil - 1] === null) {
            throw new InvalidArgumentException(($buYil - 2) . ' ve ' . ($buYil - 1) . ' yılı brüt satış hasılatını girin (hasılat yoksa 0 yazın).');
        }
        $bas = $in['baslama'] ?? null;
        if ($bas !== null && !self::validDate($bas)) {
            throw new InvalidArgumentException('Faaliyete başlama tarihini takvimden geçerli bir tarih olarak seçin ya da boş bırakın.');
        }
        if ($bas !== null && ($bas < '1950-01-01' || $bas > ($buYil + 1) . '-12-31')) {
            throw new InvalidArgumentException('Faaliyete başlama tarihi 1950 ile ' . ($buYil + 1) . ' arasında olmalıdır.');
        }

        $notlar = [];
        // --- e-Fatura adayları ---
        $ef = [];
        $netSatisAday = null;
        $seen = [];
        for ($y = self::ILK_YIL; $y <= $buYil; $y++) {
            $hv = $h[$y];
            if ($hv === null) {
                continue;
            }
            $thr = $y <= 2020 ? (float) $p['esik_2018_2020'] : ($y === 2021 ? (float) $p['esik_2021'] : (float) $p['esik_genel']);
            if (!isset($seen['genel']) && $hv >= $thr) {
                $seen['genel'] = true;
                $ef[] = self::aday($y <= 2019 ? '2020-07-01' : ($y + 1) . '-07-01', 'itibaren',
                    $y . ' brüt satış hasılatı ' . self::tl($hv) . ' TL; genel eşik (' . self::tl($thr) . ' TL) ve üzerinde',
                    '509 IV.1.4/a-1, IV.1.5/a');
            }
            if ($y >= 2020) {
                $thrS = $y <= 2021 ? (float) $p['esik_sektorel_2020_2021'] : (float) $p['esik_sektorel'];
                $tS = $y <= 2021 ? '2022-07-01' : ($y + 1) . '-07-01';
                $internet = $f['internet'] || ($net[$y] !== null && $net[$y] > 0);
                if ($internet && !isset($seen['internet']) && $hv >= $thrS) {
                    $seen['internet'] = true;
                    $a = self::aday($tS, 'itibaren',
                        $y . ' brüt satış hasılatı ' . self::tl($hv) . ' TL; internet üzerinden satış yapanlar için eşik (' . self::tl($thrS) . ' TL) ve üzerinde',
                        '509 IV.1.4/a-4, IV.1.5/c');
                    $ef[] = $a;
                    $netSatisAday = $a;
                }
                if (($f['gayrimenkul'] || $f['motorlu']) && !isset($seen['gm']) && $hv >= $thrS) {
                    $seen['gm'] = true;
                    $ef[] = self::aday($tS, 'itibaren',
                        $y . ' brüt satış hasılatı ' . self::tl($hv) . ' TL; gayrimenkul/motorlu taşıt işlemleri için eşik (' . self::tl($thrS) . ' TL) ve üzerinde',
                        '509 IV.1.4/a-7, IV.1.5/e');
                }
            }
        }
        $aracArsiv = null;
        if ($f['araci'] || $f['ilanreklam']) {
            $yeni = $bas !== null && $bas >= '2020-01-01';
            $ad = $f['araci'] ? 'E-ticaret aracı hizmet sağlayıcı' : 'İnternet ilan/reklam aracısı';
            if ($f['araci'] && $f['ilanreklam']) {
                $ad = 'E-ticaret aracı hizmet sağlayıcı ve internet ilan/reklam aracısı';
            }
            $ef[] = self::aday($yeni ? self::addMonths($bas, 3) : '2020-07-01', $yeni ? 'kadar' : 'itibaren',
                $ad . '; hasılat şartı yok' . ($yeni ? ' (işe başlamadan itibaren 3 ay içinde)' : ''), '509 IV.1.4/a-4, IV.1.5/c');
            $aracArsiv = self::aday($yeni ? self::addMonths($bas, 3) : '2020-01-01', $yeni ? 'kadar' : 'itibaren',
                $ad . '; hasılat şartı yok', '509 IV.2.4.2');
        }
        if ($f['otel']) {
            $yeni = $bas !== null && $bas > '2022-01-22';
            $ef[] = self::aday($yeni ? self::firstOfMonth($bas, 4) : '2022-07-01', 'itibaren',
                'Belgeli otel işletmesi; hasılat şartı yok' . ($yeni ? ' (faaliyete başlanan ayı izleyen 4. ayın başı)' : ''), '509 IV.1.4/a-8, IV.1.5/f');
        }
        foreach (['epdk' => ['ÖTV (I) sayılı liste malları için EPDK lisansı', 'a-2'], 'otv3' => ['ÖTV (III) sayılı liste mallarının imali, inşası veya ithali', 'a-3']] as $k => [$ad, $bent]) {
            if ($f[$k]) {
                $yeni = $bas !== null && $bas >= '2020-01-01';
                $ef[] = self::aday($yeni ? self::firstOfMonth($bas, 4) : '2020-07-01', 'itibaren',
                    $ad . '; hasılat şartı yok' . ($yeni ? ' (lisans/işlem ayını izleyen 4. ayın başı)' : ''), '509 IV.1.4/' . $bent . ', IV.1.5/b');
            }
        }
        if ($f['sebze']) {
            $yeni = $bas !== null && $bas >= '2020-01-01';
            $ef[] = self::aday($yeni ? self::addMonths($bas, 3) : '2020-01-01', $yeni ? 'kadar' : 'itibaren',
                'Sebze-meyve komisyoncusu/tüccarı; hasılat şartı yok' . ($yeni ? ' (işe başlamadan itibaren 3 ay içinde)' : ''), '509 IV.1.4/a-5, IV.1.5/ç');
        }
        if ($f['sgk']) {
            $yeni = $bas !== null && $bas >= '2021-07-01';
            $ef[] = self::aday($yeni ? $bas : '2021-07-01', $yeni ? 'once' : 'itibaren',
                'SGK ile sözleşmeli sağlık hizmeti sunucusu/tedarikçi; hasılat şartı yok', '509 IV.1.4/a-6, IV.1.5/d');
        }
        if ($f['sarj']) {
            $yeni = $bas !== null && $bas > '2023-10-07';
            $ef[] = self::aday($yeni ? $bas : '2024-01-02', 'itibaren',
                'Şarj ağı/şarj istasyonu işletmecisi; hasılat şartı yok', '509 IV.1.4/a-9, IV.1.5/g');
        }
        $ef = self::sirala($ef);
        $belgeler = [];
        if ($ef) {
            $belgeler[] = self::belge('efatura', 'e-Fatura', 'zorunlu', 'Zorunlu', $ef, $bugun,
                'e-Fatura kullanıcısı olan alıcılara düzenlediğiniz faturalar e-Fatura olur; diğer alıcılara e-Arşiv fatura düzenlenir. Uygulamaya bir kez dahil olduktan sonra hasılat düşse de çıkılmaz.');
        } else {
            $esik = ($f['internet'] || $f['gayrimenkul'] || $f['motorlu']) ? (float) $p['esik_sektorel'] : (float) $p['esik_genel'];
            $belgeler[] = [
                'kod' => 'efatura', 'ad' => 'e-Fatura', 'durum' => 'degil', 'etiket' => 'Zorunlu değil', 'tarih' => null, 'tarihMetni' => '', 'gecikme' => false,
                'dayanak' => '509 IV.1.4, IV.1.5',
                'aciklama' => 'Girdiğiniz hasılat ve faaliyetlere göre e-Fatura zorunluluğu görünmüyor. Brüt satış hasılatınız bir hesap döneminde '
                    . self::tl($esik) . ' TL ve üzerine çıkarsa izleyen yılın 1 Temmuz tarihinden itibaren zorunlu olursunuz. İsteğe bağlı olarak daha önce de geçebilirsiniz.',
                'gerekceler' => [],
            ];
            if ($h[$buYil] === null) {
                $notlar[] = $buYil . ' hasılatı girilmedi. ' . $buYil . ' hesap dönemi hasılatınız eşiğe ulaşırsa e-Fatura 01.07.' . ($buYil + 1) . ' tarihinden itibaren zorunlu olur.';
            }
        }

        // --- e-Arşiv adayları ---
        $ea = [];
        if ($ef) {
            $ea[] = self::aday($ef[0]['tarih'], $ef[0]['kip'], 'e-Fatura uygulamasına dahil olunan tarihte e-Arşiv\'e de geçilir', '509 IV.2.4.1');
        }
        if ($aracArsiv !== null) {
            $ea[] = $aracArsiv;
        }
        if ($netSatisAday !== null) {
            $ea[] = self::aday($netSatisAday['tarih'], 'itibaren', 'İnternet üzerinden satış; e-Fatura ile aynı hasılat şartı', '509 IV.2.4.2');
        }
        $bitis = $defter === 'bilanco' ? (string) $p['kagit_bitis_bilanco'] : (string) $p['kagit_bitis_isletme'];
        $ea[] = self::aday($bitis, 'itibaren',
            self::DEFTERLER[$defter] . ' mükellefleri için tutarına bakılmaksızın tüm faturalar', '509 IV.2.4.3 (573 ve 589 Sıra No. ile değişik)');
        $ea = self::sirala($ea);
        $portal = self::tl((float) $p['portal_esik']);
        $acik = 'e-Fatura kullanıcısı olmayan alıcılara (nihai tüketiciler dahil) düzenlenen faturalar e-Arşiv fatura olur. GİB e-Belge Portalı (e-Arşiv Portal) ücretsizdir; özel entegratör de kullanılabilir.';
        if ($ea[0]['tarih'] > (string) $p['kagit_sinir_baslangic']) {
            $acik = self::fd((string) $p['kagit_sinir_baslangic']) . ' tarihinden itibaren vergiler dahil ' . $portal
                . ' TL\'yi aşan faturalar zaten e-Arşiv olmalıdır (aynı gün aynı kişiye düzenlenenler toplanır). ' . $acik;
        }
        $belgeler[] = self::belge('earsiv', 'e-Arşiv Fatura', 'zorunlu', 'Zorunlu', $ea, $bugun, $acik);

        // --- e-SMM ---
        if ($f['serbest']) {
            $yeni = $bas !== null && $bas >= '2020-02-01';
            $belgeler[] = self::belge('esmm', 'e-Serbest Meslek Makbuzu (e-SMM)', 'zorunlu', 'Zorunlu', [self::aday(
                $yeni ? self::endOfMonth($bas, 3) : '2020-06-01', $yeni ? 'kadar' : 'itibaren',
                'Vergiden muaf olmayan serbest meslek erbabı' . ($yeni ? ' (işe başlanan ayı izleyen 3. ayın sonu)' : ''), '509 IV.4.4, IV.4.5')], $bugun,
                'Serbest meslek makbuzları e-SMM olarak düzenlenir; kâğıt makbuz kullanılamaz. Vergiden muaf esnaf kapsamındaysanız bu zorunluluk yoktur.');
            if ($ef) {
                $notlar[] = 'Hasılat eşiği 509\'da "brüt satış hasılatı (veya satışları ile gayrisafi iş hasılatı)" olarak tanımlanır. Yalnızca serbest meslek faaliyeti olup fatura düzenlemeyenler için e-Fatura zorunluluğunun nasıl uygulanacağını mali müşavirinizle değerlendirin.';
            }
        } else {
            $belgeler[] = [
                'kod' => 'esmm', 'ad' => 'e-Serbest Meslek Makbuzu (e-SMM)', 'durum' => 'degil', 'etiket' => 'Zorunlu değil', 'tarih' => null, 'tarihMetni' => '', 'gecikme' => false,
                'dayanak' => '509 IV.4.4, IV.4.5',
                'aciklama' => 'Serbest meslek faaliyeti işaretlenmedi; e-SMM yalnızca vergiden muaf olmayan serbest meslek erbabı için zorunludur.',
                'gerekceler' => [],
            ];
        }

        // --- Kâğıt fatura ---
        $tam = $ea[0]['tarih'];
        if ($bugun >= $tam) {
            $belgeler[] = [
                'kod' => 'kagit', 'ad' => 'Kâğıt (matbu) fatura', 'durum' => 'yok', 'etiket' => 'Düzenlenemez', 'tarih' => $tam,
                'tarihMetni' => self::fd($tam) . ' tarihinden itibaren', 'gecikme' => false,
                'dayanak' => '509 IV.2.4.3; VUK 353',
                'aciklama' => 'Tutarına bakılmaksızın tüm faturalar e-Fatura veya e-Arşiv olarak düzenlenir (509 V.7 ve VIII. bölümlerindeki istisnalar hariç). Kâğıt düzenlenen her fatura için düzenleyen ve vergi mükellefi alıcı hakkında VUK 353 cezası uygulanır.',
                'gerekceler' => [],
            ];
        } else {
            $belgeler[] = [
                'kod' => 'kagit', 'ad' => 'Kâğıt (matbu) fatura', 'durum' => 'sinirli', 'etiket' => 'Sınırlı', 'tarih' => $tam,
                'tarihMetni' => self::fd(self::addDays($tam, -1)) . ' tarihine kadar', 'gecikme' => false,
                'dayanak' => '509 IV.2.4.3 (573 ve 589 Sıra No. ile değişik); VUK 353',
                'aciklama' => 'Vergiler dahil ' . $portal . ' TL\'ye kadar olan faturalar ' . self::fd(self::addDays($tam, -1))
                    . ' tarihine kadar kâğıt düzenlenebilir; ' . $portal . ' TL\'yi aşanlar e-Arşiv olmalıdır. ' . self::fd($tam) . ' tarihinden itibaren kâğıt fatura kalkar.',
                'gerekceler' => [],
            ];
        }
        if ($h[$buYil] !== null && substr($bugun, 5) < '12-31') {
            $notlar[] = $buYil . ' hesap dönemi henüz kapanmadı; ' . $buYil . ' için sonuç girdiğiniz tutara göredir.';
        }

        return ['bugun' => $bugun, 'belgeler' => $belgeler, 'notlar' => $notlar];
    }

    /** @return array{tarih:string, kip:string, metin:string, dayanak:string} */
    private static function aday(string $tarih, string $kip, string $metin, string $dayanak): array
    {
        return ['tarih' => $tarih, 'kip' => $kip, 'metin' => $metin, 'dayanak' => $dayanak];
    }

    /** Tarihe göre artan sıralama (eşit tarihlerde ekleme sırası korunur). */
    private static function sirala(array $a): array
    {
        $i = 0;
        foreach ($a as &$x) {
            $x['_s'] = $i++;
        }
        unset($x);
        usort($a, static fn ($x, $y) => [$x['tarih'], $x['_s']] <=> [$y['tarih'], $y['_s']]);
        return array_map(static function ($x) {
            unset($x['_s']);
            return $x;
        }, $a);
    }

    private static function belge(string $kod, string $ad, string $durum, string $etiket, array $adaylar, string $bugun, string $aciklama): array
    {
        $ilk = $adaylar[0];
        return [
            'kod' => $kod, 'ad' => $ad, 'durum' => $durum, 'etiket' => $etiket, 'tarih' => $ilk['tarih'],
            'tarihMetni' => self::tarihMetni($ilk), 'gecikme' => $ilk['tarih'] < $bugun,
            'dayanak' => $ilk['dayanak'], 'aciklama' => $aciklama,
            'gerekceler' => array_map(static fn ($a) => self::tarihMetni($a) . ': ' . $a['metin'] . ' (' . $a['dayanak'] . ')', $adaylar),
        ];
    }

    private static function tarihMetni(array $a): string
    {
        return match ($a['kip']) {
            'kadar' => 'en geç ' . self::fd($a['tarih']) . ' tarihine kadar',
            'once' => 'SGK\'ya ilk faturayı düzenlemeden önce (' . self::fd($a['tarih']) . ')',
            default => self::fd($a['tarih']) . ' tarihinden itibaren',
        };
    }

    public static function validDate(string $s): bool
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m)) {
            return false;
        }
        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }

    /** GG.AA.YYYY */
    public static function fd(string $d): string
    {
        return substr($d, 8, 2) . '.' . substr($d, 5, 2) . '.' . substr($d, 0, 4);
    }

    /** Tutar: tam sayıysa kuruşsuz, değilse 2 ondalık; binlik nokta, ondalık virgül. */
    public static function tl(float $x): string
    {
        $c = (int) round($x * 100);
        $int = intdiv($c, 100);
        $frac = $c % 100;
        $s = number_format($int, 0, ',', '.');
        return $frac !== 0 ? $s . ',' . str_pad((string) $frac, 2, '0', STR_PAD_LEFT) : $s;
    }

    private static function ymd(int $y, int $m, int $d): string
    {
        return sprintf('%04d-%02d-%02d', $y, $m, $d);
    }

    private static function daysIn(int $y, int $m): int
    {
        return (int) (new \DateTimeImmutable(sprintf("%04d-%02d-01", $y, $m), new \DateTimeZone("UTC")))->format("t");
    }

    /** Ayın ilk günü, n ay sonra (ör. 2026-03-15, 4 → 2026-07-01). */
    public static function firstOfMonth(string $d, int $n): string
    {
        $t = (int) substr($d, 0, 4) * 12 + (int) substr($d, 5, 2) - 1 + $n;
        return self::ymd(intdiv($t, 12), $t % 12 + 1, 1);
    }

    /** n ay sonraki ayın son günü (ör. 2026-03-15, 3 → 2026-06-30). */
    public static function endOfMonth(string $d, int $n): string
    {
        $t = (int) substr($d, 0, 4) * 12 + (int) substr($d, 5, 2) - 1 + $n;
        $y = intdiv($t, 12);
        $m = $t % 12 + 1;
        return self::ymd($y, $m, self::daysIn($y, $m));
    }

    /** Tarihe n ay ekler; gün ayın son gününü aşarsa son güne çekilir (ör. 2026-01-31 + 3 → 2026-04-30). */
    public static function addMonths(string $d, int $n): string
    {
        $t = (int) substr($d, 0, 4) * 12 + (int) substr($d, 5, 2) - 1 + $n;
        $y = intdiv($t, 12);
        $m = $t % 12 + 1;
        return self::ymd($y, $m, min((int) substr($d, 8, 2), self::daysIn($y, $m)));
    }

    public static function addDays(string $d, int $n): string
    {
        return (new \DateTimeImmutable($d . ' 00:00:00', new \DateTimeZone('UTC')))->modify(($n >= 0 ? '+' : '') . $n . ' day')->format('Y-m-d');
    }
}

