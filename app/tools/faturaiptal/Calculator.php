<?php
declare(strict_types=1);

namespace App\Tools\Faturaiptal;

use App\Core\Takvim;

/**
 * Fatura iptal, itiraz ve düzenleme sürelerinin son günü. Saf fonksiyonlar (tarih: DateTimeImmutable, gece yarısı).
 * Görünüm betiği (assets/js/tools/faturaiptal.js) aynı kuralları birebir uygular; tatil listesi Takvim::tatiller()'den gelir.
 *
 * Gün sayımı: süre "alıcıya iletildiği / aldığı tarihten itibaren N gün" olarak tanımlıdır; başlangıç günü sayılmaz,
 * son gün = başlangıç + N takvim günü (ör. 3 Kasım'da iletilen faturada 8 gün → 11 Kasım).
 * Kaydırma: GİB sistemleri (e-Arşiv/e-Fatura iptal, ret yanıtı, Ba-Bs kabul) takvim günüyle çalışır, son gün tatile denk gelse de uzamaz.
 * TTK md. 21/2 itirazında son gün tatile rastlarsa TBK md. 93 uyarınca tatili izleyen ilk iş gününe geçebilir; araç bunu ayrıca
 * gösterir ama ana sonuç olarak asıl son günü verir (hak kaybı riskine karşı). VUK md. 231/5'te kaydırma yapılmaz.
 */
final class Calculator
{
    public const TURLER = [
        'earsiv' => 'e-Arşiv fatura veya e-SMM',
        'efatura_temel' => 'e-Fatura (temel senaryo)',
        'efatura_ticari' => 'e-Fatura (ticari senaryo)',
        'kagit' => 'Kâğıt fatura',
    ];
    public const IPTAL_GUN = 8;
    public const ITIRAZ_GUN = 8;
    public const DUZENLEME_GUN = 7;
    public const BABS_GUN = 15;

    private const KILAVUZ_EARSIV = 'GİB e-Arşiv Uygulamaları İptal, İhtar/İtiraz Bildirim Kılavuzu (sürüm 1.1, Ocak 2025)';
    private const KILAVUZ_EFATURA = 'GİB e-Fatura Uygulaması İptal, İhtar/İtiraz Bildirim Kılavuzu (sürüm 1.2, Ocak 2025)';

    /**
     * @return array{kalemler: list<array>, uyarilar: list<string>}
     * @throws \InvalidArgumentException
     */
    public static function hesapla(string $tur, \DateTimeImmutable $iletim, ?\DateTimeImmutable $faturaTarihi, ?\DateTimeImmutable $teslim, \DateTimeImmutable $bugun): array
    {
        if (!isset(self::TURLER[$tur])) {
            throw new \InvalidArgumentException('Fatura türünü seçin.');
        }
        $iletim = $iletim->setTime(0, 0);
        $bugun = $bugun->setTime(0, 0);
        $ft = ($faturaTarihi ?? $iletim)->setTime(0, 0);
        if ($ft > $iletim) {
            throw new \InvalidArgumentException('Fatura tarihi, faturanın alıcıya iletildiği tarihten sonra olamaz.');
        }
        if ((int) $iletim->diff($ft)->days > 366) {
            throw new \InvalidArgumentException('Fatura tarihi ile iletim tarihi arasında en fazla bir yıl olabilir.');
        }
        $kalemler = [];
        $uyarilar = [];
        $kagit = $tur === 'kagit';

        if (!$kagit) {
            $son = $iletim->modify('+' . self::IPTAL_GUN . ' days');
            [$baslik, $aciklama, $dayanak] = match ($tur) {
                'earsiv' => [
                    'e-Arşiv / e-SMM iptal talebi',
                    'Satıcı veya alıcı, GİB e-Arşiv Portal ya da özel entegratör üzerinden iptal talebi oluşturur; karşı tarafın onaylaması zorunlu değildir. Süre geçince sistem talep oluşturmaya izin vermez; bu durumda iade faturası veya gider pusulası gibi yollara başvurulur.',
                    self::KILAVUZ_EARSIV . ', bölüm 3',
                ],
                'efatura_temel' => [
                    'e-Fatura iptal talebi (e-Fatura İptal/İtiraz Portalı)',
                    'Temel ve diğer senaryolarda iptal talebi mali mühür veya e-imza ile e-Fatura İptal/İtiraz Portalı\'nda oluşturulur ve karşı tarafça onaylanır. 8 günü aşan sürede sistem talep oluşturmaya ve onaylamaya izin vermez.',
                    self::KILAVUZ_EFATURA . ', bölüm 2 ve 4',
                ],
                default => [
                    'Ret uygulama yanıtı (ticari fatura)',
                    'Ticari senaryodaki e-Fatura, alıcı tarafından e-Fatura sistemi içinden verilen "Ret" uygulama yanıtıyla iptal edilir. Yanıt verilmezse fatura kabul edilmiş sayılır.',
                    self::KILAVUZ_EFATURA . ', bölüm 2',
                ],
            };
            $kalemler[] = self::kalem('iptal', $baslik, $iletim, $son, null, $bugun, $aciklama,
                'GİB sistemi takvim günüyle çalışır; son gün hafta sonu veya tatile denk gelse de süre uzamaz.', $dayanak);
        }

        $son = $iletim->modify('+' . self::ITIRAZ_GUN . ' days');
        $uzamis = Takvim::kaydir($son);
        $yontem = 'Noter, taahhütlü mektup, telgraf veya güvenli elektronik imzalı KEP ile (TTK md. 18/3)';
        $aciklama = match ($tur) {
            'efatura_ticari' => $yontem . ' ya da e-Fatura sistemi içinden ret yanıtıyla itiraz edilir. Süresinde itiraz edilmezse fatura içeriği kabul edilmiş sayılır.',
            'kagit' => $yontem . ' itiraz edilir. Süresinde itiraz edilmezse fatura içeriği kabul edilmiş sayılır.',
            default => $yontem . ' itiraz edilir; e-Fatura temel senaryoda sistem içinden itiraz yolu yoktur. Harici yolla yapılan itiraz GİB portalında bildirilerek karşı tarafın onayına sunulur. Süresinde itiraz edilmezse fatura içeriği kabul edilmiş sayılır.',
        };
        if ($tur === 'earsiv') {
            $aciklama = $yontem . ' itiraz edilir; itiraz GİB e-Arşiv Portal\'da bildirilerek karşı tarafın onayına sunulur. Süresinde itiraz edilmezse fatura içeriği kabul edilmiş sayılır.';
        }
        $kalemler[] = self::kalem('itiraz', 'Fatura içeriğine itiraz (TTK md. 21/2)', $iletim, $son, $uzamis, $bugun, $aciklama,
            $uzamis->format('Y-m-d') !== $son->format('Y-m-d')
                ? self::tbkNotu($son, $uzamis)
                : '',
            'Türk Ticaret Kanunu md. 21/2 ve 18/3; Türk Borçlar Kanunu md. 93');

        if (!$kagit) {
            $ay = $ft->modify('first day of next month');
            $son = $ay->setDate((int) $ay->format('Y'), (int) $ay->format('n'), self::BABS_GUN);
            $kalemler[] = self::kalem('babs', 'İtiraz talebinin karşı tarafça kabulü (Ba-Bs etkisi)', $ft, $son, null, $bugun,
                'İtiraz talebi, faturanın ait olduğu ayı izleyen ayın 15. günü sonuna kadar kabul edilirse fatura alıcının sanal Ba ve satıcının sanal Bs formunda yer almaz. Bu tarihe kadar kabul edilmeyen ya da reddedilen talepte fatura, onaylamayan tarafın formunda kalır.',
                'Sistem tarihidir; tatil nedeniyle uzamaz.',
                ($tur === 'earsiv' ? self::KILAVUZ_EARSIV . ', bölüm 4.2 ve 4.4' : self::KILAVUZ_EFATURA . ', bölüm 5.2 ve 5.4'));
        }

        if ($teslim !== null) {
            $teslim = $teslim->setTime(0, 0);
            $son = $teslim->modify('+' . self::DUZENLEME_GUN . ' days');
            $kalemler[] = self::kalem('duzenleme', 'Fatura düzenleme süresi (VUK md. 231/5)', $teslim, $son, null, $bugun,
                'Fatura, malın teslimi veya hizmetin yapıldığı tarihten itibaren en geç 7 gün içinde düzenlenir; teslim günü sayılmaz. Bu sürede düzenlenmeyen fatura hiç düzenlenmemiş sayılır ve VUK md. 353 özel usulsüzlük cezası gündeme gelir.',
                'Son günün tatile denk gelmesi hâlinde VUK md. 18 kaydırmasının uygulanıp uygulanmayacağı tartışmalıdır; araç kaydırma yapmaz.',
                self::OZELGE_231);
            if ($faturaTarihi !== null && $ft > $son) {
                $uyarilar[] = 'Fatura tarihi (' . Takvim::tarihKisa($ft) . '), teslimden itibaren 7 günlük süreyi (son gün ' . Takvim::tarihKisa($son) . ') aşıyor.';
            } elseif ($faturaTarihi !== null) {
                $k = array_key_last($kalemler);
                $kalemler[$k]['durum'] = 'tamam';
                $kalemler[$k]['kalanMetin'] = 'Fatura süresinde düzenlenmiş';
            }
        }
        return ['kalemler' => $kalemler, 'uyarilar' => $uyarilar];
    }

    public const OZELGE_231 = 'Vergi Usul Kanunu md. 231/5; İstanbul VDB özelgesi 17.02.2020, 11395140-105[VUK-1-22879]-177270 (teslim günü hariç sayım)';

    /** TTK 21/2 son günü tatile denk gelirse not (Cumartesi için şartlı ifade). JS aynı metni basar. */
    public static function tbkNotu(\DateTimeImmutable $son, \DateTimeImmutable $uzamis): string
    {
        $cmt = (int) $son->format('N') === 6;
        return 'Son gün ' . self::neden($son) . ' denk geliyor. ' . ($cmt ? 'Cumartesi resmî tatil sayılırsa (tartışmalıdır) ' : '') . 'TBK md. 93\'e göre süre ' . Takvim::tarihKisa($uzamis) . ' tarihine uzayabilir; hak kaybı yaşamamak için asıl son güne göre hareket edin.';
    }

    /** 'YYYY-AA-GG' (2000–2100) → tarih; boş → null; geçersiz → false. */
    public static function tarih(mixed $v): \DateTimeImmutable|null|false
    {
        $s = is_string($v) ? trim($v) : '';
        if ($s === '') {
            return null;
        }
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1]) || (int) $m[1] < 2000 || (int) $m[1] > 2100) {
            return false;
        }
        return new \DateTimeImmutable($s);
    }

    /**
     * Form girdilerinden hesap (tool.php ve testler). $q: tur, iletim, ftarih, teslim.
     * @return array{sonuc: ?array, hata: ?string, alan: ?string}
     */
    public static function sorgu(array $q, \DateTimeImmutable $bugun): array
    {
        $tur = is_string($q['tur'] ?? null) ? $q['tur'] : 'earsiv';
        $iletim = self::tarih($q['iletim'] ?? '');
        $ft = self::tarih($q['ftarih'] ?? '');
        $teslim = self::tarih($q['teslim'] ?? '');
        $hata = match (true) {
            !isset(self::TURLER[$tur]) => ['Fatura türünü seçin.', 'tur'],
            $iletim === null || $iletim === false => ['Faturanın alıcıya iletildiği (alındığı) tarihi seçin.', 'iletim'],
            $ft === false => ['Fatura tarihini geçerli biçimde seçin ya da boş bırakın.', 'ftarih'],
            $teslim === false => ['Teslim veya hizmet tarihini geçerli biçimde seçin ya da boş bırakın.', 'teslim'],
            default => null,
        };
        if ($hata) {
            return ['sonuc' => null, 'hata' => $hata[0], 'alan' => $hata[1]];
        }
        try {
            return ['sonuc' => self::hesapla($tur, $iletim, $ft, $teslim, $bugun), 'hata' => null, 'alan' => null];
        } catch (\InvalidArgumentException $e) {
            return ['sonuc' => null, 'hata' => $e->getMessage(), 'alan' => str_starts_with($e->getMessage(), 'Fatura tarihi') ? 'ftarih' : null];
        }
    }

    /** "28.11.2026" biçimi. */
    public static function fd(\DateTimeImmutable $d): string
    {
        return $d->format('d.m.Y');
    }

    /** Bugünden son güne kalan takvim günü (geçmişse negatif). */
    public static function kalan(\DateTimeImmutable $bugun, \DateTimeImmutable $son): int
    {
        $g = (int) $bugun->setTime(0, 0)->diff($son->setTime(0, 0))->days;
        return $son->setTime(0, 0) < $bugun->setTime(0, 0) ? -$g : $g;
    }

    /** Kalan gün metni (PHP ve JS aynı metni basar). */
    public static function kalanMetni(int $kalan): string
    {
        return match (true) {
            $kalan < 0 => 'Süre ' . (-$kalan) . ' gün önce doldu',
            $kalan === 0 => 'Bugün son gün',
            default => $kalan . ' gün kaldı',
        };
    }

    private static function neden(\DateTimeImmutable $d): string
    {
        $t = Takvim::tatiller((int) $d->format('Y'))[$d->format('Y-m-d')] ?? null;
        if ($t && !$t[1]) {
            return $t[0] . ' tatiline';
        }
        return Takvim::gunAdi($d) . ' gününe';
    }

    private static function kalem(string $kod, string $baslik, \DateTimeImmutable $bas, \DateTimeImmutable $son, ?\DateTimeImmutable $uzamis, \DateTimeImmutable $bugun, string $aciklama, string $not, string $dayanak): array
    {
        $kalan = self::kalan($bugun, $son);
        return [
            'kod' => $kod,
            'baslik' => $baslik,
            'baslangic' => $bas->format('Y-m-d'),
            'son' => $son->format('Y-m-d'),
            'sonMetin' => Takvim::tarihKisa($son) . ' ' . Takvim::gunAdi($son),
            'uzamis' => $uzamis !== null && $uzamis->format('Y-m-d') !== $son->format('Y-m-d') ? $uzamis->format('Y-m-d') : null,
            'kalan' => $kalan,
            'kalanMetin' => self::kalanMetni($kalan),
            'durum' => $kalan < 0 ? 'doldu' : ($kalan === 0 ? 'son' : 'acik'),
            'aciklama' => $aciklama,
            'not' => $not,
            'dayanak' => $dayanak,
        ];
    }
}
