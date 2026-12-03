<?php
declare(strict_types=1);

namespace App\Tools\Earsiv;

/**
 * Fatura formunun doğrulanması, hesaplanması ve GİB payload'ına dönüştürülmesi (§3, §4).
 * Tek hesap kaynağı budur; earsiv.js ekranda aynı formülü kullanır.
 *
 * Form girdisi (JSON):
 *  faturaTarihi GG/AA/YYYY, saat SS:DD:SS, paraBirimi, dovizKuru, faturaTipi,
 *  vknTckn, unvan, ad, soyad, vergiDairesi, ulke, adres, il, ilce, telefon, eposta,
 *  irsaliyeNo, irsaliyeTarihi, not, iadeFaturaNo, iadeFaturaTarihi, faturaUuid, belgeNumarasi,
 *  kalemler: [{ad, miktar, birim, birimFiyat, iskontoOrani, kdvOrani, tevkifatKodu}]
 */
final class Invoice
{
    public const MAX_MIKTAR = 1_000_000_000;
    public const MAX_FIYAT = 10_000_000_000;

    /** Tutarı GİB biçimine çevirir: 2 hane, gereksiz sıfırlar atılır, nokta ondalık. */
    public static function amount(float $n): string
    {
        $s = sprintf('%.2f', round($n, 2));
        $s = rtrim(rtrim($s, '0'), '.');
        return ($s === '-0' || $s === '') ? '0' : $s;
    }

    /** Kalem hesabı (§4.1). */
    public static function line(float $miktar, float $birimFiyat, float $iskonto, int $kdv, ?string $tevkifatKodu): array
    {
        $brut = $miktar * $birimFiyat;
        $isk = $brut * ($iskonto / 100);
        $net = $brut - $isk;
        $kdvT = $net * ($kdv / 100);
        $oran = null;
        $tevT = 0.0;
        if ($tevkifatKodu !== null && $tevkifatKodu !== '' && isset(Constants::TEVKIFAT_KODLARI[$tevkifatKodu])) {
            $oran = (int) Constants::TEVKIFAT_KODLARI[$tevkifatKodu]['oran'];
            $tevT = $kdvT * ($oran / 10);
        }
        return ['brut' => $brut, 'iskonto' => $isk, 'net' => $net, 'kdv' => $kdvT, 'tevkifatOrani' => $oran, 'tevkifat' => $tevT];
    }

    /** Toplamlar (§4.2). */
    public static function totals(array $lines): array
    {
        $t = ['malHizmet' => 0.0, 'iskonto' => 0.0, 'kdv' => 0.0, 'tevkifataTabi' => 0.0, 'tevkifataTabiKdv' => 0.0, 'tevkifat' => 0.0];
        foreach ($lines as $l) {
            $t['malHizmet'] += $l['net'];
            $t['iskonto'] += $l['iskonto'];
            $t['kdv'] += $l['kdv'];
            if ($l['tevkifatOrani'] !== null) {
                $t['tevkifataTabi'] += $l['net'];
                $t['tevkifataTabiKdv'] += $l['kdv'];
                $t['tevkifat'] += $l['tevkifat'];
            }
        }
        $t['vergilerDahil'] = $t['malHizmet'] + $t['kdv'];
        $t['odenecek'] = $t['vergilerDahil'] - $t['tevkifat'];
        $t['tevkifatVar'] = $t['tevkifataTabi'] > 0 || array_filter($lines, static fn ($l) => $l['tevkifatOrani'] !== null) !== [];
        return $t;
    }

    /**
     * Formu doğrular ve GİB payload'ını üretir.
     * @return array{payload:array, totals:array}
     * @throws \InvalidArgumentException kullanıcıya gösterilecek ilk hata
     */
    public static function build(array $f): array
    {
        $tz = new \DateTimeZone('Europe/Istanbul');
        $tarih = Validator::date((string) ($f['faturaTarihi'] ?? ''));
        if (!$tarih) {
            throw new \InvalidArgumentException('Fatura tarihini GG/AA/YYYY biçiminde girin.');
        }
        $today = new \DateTimeImmutable('today', $tz);
        if ($tarih > $today) {
            throw new \InvalidArgumentException('Fatura tarihi bugünden ileri olamaz.');
        }
        $saat = (string) ($f['saat'] ?? '');
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $saat)) {
            $saat = (new \DateTimeImmutable('now', $tz))->format('H:i:s');
        } elseif (strlen($saat) === 5) {
            $saat .= ':00';
        }

        $tip = (string) ($f['faturaTipi'] ?? Constants::VARSAYILAN_FATURA_TIPI);
        if (!isset(Constants::FATURA_TIPLERI[$tip])) {
            throw new \InvalidArgumentException('Geçersiz fatura tipi.');
        }
        $para = (string) ($f['paraBirimi'] ?? 'TRY');
        if (!isset(Constants::PARA_BIRIMLERI[$para])) {
            throw new \InvalidArgumentException('Geçersiz para birimi.');
        }
        $kur = 0.0;
        if ($para !== 'TRY') {
            $kur = Validator::number($f['dovizKuru'] ?? '') ?? 0.0;
            if ($kur <= 0) {
                throw new \InvalidArgumentException('Döviz cinsinden faturada TL kuru girilmelidir.');
            }
        }

        $vkn = trim((string) ($f['vknTckn'] ?? ''));
        if (!Validator::vknTckn($vkn)) {
            throw new \InvalidArgumentException(strlen($vkn) === 10 ? 'Geçersiz VKN (kontrol basamağı hatalı).' : (strlen($vkn) === 11 ? 'Geçersiz TCKN (kontrol basamağı hatalı).' : 'Alıcının 10 haneli VKN\'sini ya da 11 haneli TCKN\'sini girin.'));
        }
        $isVkn = strlen($vkn) === 10;
        $unvan = trim((string) ($f['unvan'] ?? ''));
        $ad = trim((string) ($f['ad'] ?? ''));
        $soyad = trim((string) ($f['soyad'] ?? ''));
        if ($isVkn && $unvan === '') {
            throw new \InvalidArgumentException('Alıcı unvanı GİB sorgusundan alınamadı. VKN\'yi kontrol edin.');
        }
        if (!$isVkn && ($ad === '' || $soyad === '')) {
            throw new \InvalidArgumentException('Alıcı adı/soyadı GİB sorgusundan alınamadı. TCKN\'yi kontrol edin.');
        }
        $adres = trim((string) ($f['adres'] ?? ''));
        if ($adres === '') {
            throw new \InvalidArgumentException('Alıcı adresini girin.');
        }
        $ulke = (string) ($f['ulke'] ?? Constants::VARSAYILAN_ULKE);
        if (!in_array($ulke, Constants::ULKELER, true)) {
            throw new \InvalidArgumentException('Geçersiz ülke.');
        }

        $kalemler = $f['kalemler'] ?? [];
        if (!is_array($kalemler) || $kalemler === []) {
            throw new \InvalidArgumentException('En az bir mal/hizmet kalemi girin.');
        }
        if (count($kalemler) > 200) {
            throw new \InvalidArgumentException('Bir faturada en fazla 200 kalem olabilir.');
        }
        $tevkifatli = in_array($tip, Constants::TEVKIFATLI_TIPLER, true);
        $lines = [];
        $table = [];
        foreach (array_values($kalemler) as $i => $k) {
            $n = ($i + 1) . '. kalem: ';
            $ad_ = trim((string) ($k['ad'] ?? ''));
            if ($ad_ === '') {
                throw new \InvalidArgumentException($n . 'Mal/hizmet adını girin.');
            }
            $miktar = Validator::number($k['miktar'] ?? '');
            if ($miktar === null) {
                throw new \InvalidArgumentException($n . 'Miktar geçerli bir sayı olmalıdır (yalnızca rakam ve virgül/nokta).');
            }
            if ($miktar <= 0 || $miktar > self::MAX_MIKTAR) {
                throw new \InvalidArgumentException($n . 'Miktar 0\'dan büyük ve en fazla 1.000.000.000 olmalıdır.');
            }
            $fiyat = Validator::number($k['birimFiyat'] ?? '');
            if ($fiyat === null) {
                throw new \InvalidArgumentException($n . 'Birim fiyat geçerli bir sayı olmalıdır (yalnızca rakam ve virgül/nokta).');
            }
            if ($fiyat <= 0 || $fiyat > self::MAX_FIYAT) {
                throw new \InvalidArgumentException($n . 'Birim fiyat 0\'dan büyük ve en fazla 10.000.000.000 olmalıdır.');
            }
            $isk = Validator::number(($k['iskontoOrani'] ?? '') === '' ? '0' : $k['iskontoOrani']);
            if ($isk === null || $isk > 100) {
                throw new \InvalidArgumentException($n . 'İskonto oranı 0 ile 100 arasında olmalıdır.');
            }
            $kdv = (int) ($k['kdvOrani'] ?? 20);
            if (!in_array($kdv, Constants::KDV_ORANLARI, true)) {
                throw new \InvalidArgumentException($n . 'KDV oranı %0, %1, %10 veya %20 olmalıdır.');
            }
            $birim = (string) ($k['birim'] ?? Constants::VARSAYILAN_BIRIM);
            if (!isset(Constants::BIRIMLER[$birim])) {
                throw new \InvalidArgumentException($n . 'Geçersiz birim.');
            }
            $tk = trim((string) ($k['tevkifatKodu'] ?? ''));
            if ($tk !== '') {
                if (!$tevkifatli) {
                    throw new \InvalidArgumentException($n . 'KDV tevkifatı yalnızca fatura tipi "TEVKİFAT" (ya da ilgili iade/yatırım teşvik türü) iken uygulanabilir. Fatura tipini değiştirin ya da tevkifatı kaldırın.');
                }
                if (!isset(Constants::TEVKIFAT_KODLARI[$tk])) {
                    throw new \InvalidArgumentException($n . 'Geçersiz tevkifat kodu.');
                }
            }
            $l = self::line($miktar, $fiyat, $isk, $kdv, $tk !== '' ? $tk : null);
            $lines[] = $l;

            $row = [
                'malHizmet' => mb_substr($ad_, 0, 500),
                'miktar' => $miktar,
                'birim' => $birim,
                'birimFiyat' => self::rawNumber($fiyat),
                'fiyat' => self::amount($l['brut']),
                'iskontoOrani' => $isk,
                'iskontoTutari' => self::amount($l['iskonto']),
                'iskontoNedeni' => '',
                'malHizmetTutari' => self::amount($l['net']),
                'kdvOrani' => (string) $kdv,
                'vergiOrani' => 0,
                'kdvTutari' => self::amount($l['kdv']),
                'vergininKdvTutari' => '0',
                'ozelMatrahTutari' => '0',
                'hesaplananotvtevkifatakatkisi' => '0',
            ];
            if ($l['tevkifatOrani'] !== null) {
                $row['tevkifatKodu'] = $tk;
                $row['V9015Orani'] = $l['tevkifatOrani'] * 10;
                $row['V9015Tutari'] = self::amount($l['tevkifat']);
            }
            $table[] = $row;
        }
        $t = self::totals($lines);
        if ($tevkifatli && !$t['tevkifatVar']) {
            throw new \InvalidArgumentException('Tevkifat tipindeki faturada en az bir kaleme tevkifat kodu seçin.');
        }

        $iadeTable = [];
        if (in_array($tip, Constants::IADE_TIPLERI, true)) {
            $no = trim((string) ($f['iadeFaturaNo'] ?? ''));
            $dt = trim((string) ($f['iadeFaturaTarihi'] ?? ''));
            if ($no === '' || !Validator::date($dt)) {
                throw new \InvalidArgumentException('İade faturasında iade edilen faturanın numarasını ve tarihini (GG/AA/YYYY) girin.');
            }
            $iadeTable[] = ['faturaNo' => mb_substr($no, 0, 32), 'duzenlenmeTarihi' => $dt];
        }

        $irsTarih = trim((string) ($f['irsaliyeTarihi'] ?? ''));
        if ($irsTarih !== '' && !Validator::date($irsTarih)) {
            throw new \InvalidArgumentException('İrsaliye tarihini GG/AA/YYYY biçiminde girin.');
        }
        $eposta = trim((string) ($f['eposta'] ?? ''));
        if ($eposta !== '' && !filter_var($eposta, FILTER_VALIDATE_EMAIL)) {
            $eposta = '';
        }
        $tarihStr = $tarih->format('d/m/Y');

        $payload = [
            'faturaUuid' => (string) ($f['faturaUuid'] ?? ''),
            'belgeNumarasi' => (string) ($f['belgeNumarasi'] ?? ''),
            'faturaTarihi' => $tarihStr,
            'saat' => $saat,
            'paraBirimi' => $para,
            'dovzTLkur' => $para === 'TRY' ? '0' : self::rawNumber($kur),
            'faturaTipi' => $tip,
            'hangiTip' => '5000/30000',
            'vknTckn' => $vkn,
            'aliciUnvan' => $isVkn ? $unvan : '',
            'aliciAdi' => $isVkn ? '' : $ad,
            'aliciSoyadi' => $isVkn ? '' : $soyad,
            'binaAdi' => '', 'binaNo' => '', 'kapiNo' => '', 'kasabaKoy' => '',
            'vergiDairesi' => trim((string) ($f['vergiDairesi'] ?? '')),
            'ulke' => $ulke,
            'bulvarcaddesokak' => mb_substr($adres, 0, 500),
            'mahalleSemtIlce' => trim((string) ($f['ilce'] ?? '')),
            'sehir' => trim((string) ($f['il'] ?? '')) !== '' ? trim((string) $f['il']) : ' ',
            'postaKodu' => '',
            'tel' => trim((string) ($f['telefon'] ?? '')),
            'fax' => '',
            'eposta' => $eposta,
            'websitesi' => '',
            'irsaliyeNumarasi' => mb_substr(trim((string) ($f['irsaliyeNo'] ?? '')), 0, 50),
            'irsaliyeTarihi' => $irsTarih,
            'iadeTable' => $iadeTable,
            'ihracKayitliKarsiBelgeNo' => '',
            'yatirimTesvikNumarasi' => '',
            'yatirimTesvikTarihi' => $tarihStr,
            'kdvOranKontrolMuafiyeti' => false,
            'vergiCesidi' => $t['tevkifatVar'] ? Constants::KDV_TEVKIFAT_VERGI_TURU : ' ',
            'malHizmetTable' => $table,
            'tip' => 'İskonto',
            'matrah' => self::amount($t['malHizmet']),
            'malhizmetToplamTutari' => self::amount($t['malHizmet']),
            'toplamIskonto' => self::amount($t['iskonto']),
            'hesaplanankdv' => self::amount($t['kdv']),
            'vergilerToplami' => self::amount($t['kdv']),
            'vergilerDahilToplamTutar' => self::amount($t['vergilerDahil']),
            'odenecekTutar' => self::amount($t['odenecek']),
            'not' => mb_substr(trim((string) ($f['not'] ?? '')), 0, 1000),
            'siparisNumarasi' => '', 'siparisTarihi' => '',
            'fisNo' => '', 'fisTarihi' => '', 'fisSaati' => ' ', 'fisTipi' => ' ',
            'zRaporNo' => '', 'okcSeriNo' => '',
        ];
        if ($t['tevkifatVar']) {
            $payload['tevkifataTabiIslemTutar'] = self::amount($t['tevkifataTabi']);
            $payload['tevkifataTabiIslemKdv'] = self::amount($t['tevkifataTabiKdv']);
            $payload['hesaplananV9015'] = self::amount($t['tevkifat']);
        }
        return ['payload' => $payload, 'totals' => $t];
    }

    /** JS String(n) benzeri: 1250 → "1250", 12.5 → "12.5" */
    private static function rawNumber(float $n): string
    {
        if (floor($n) === $n && abs($n) < 1e15) {
            return (string) (int) $n;
        }
        return rtrim(rtrim(sprintf('%.10F', $n), '0'), '.');
    }

    /**
     * FATURA_GETIR yanıtını forma çevirir (§3.4). Desteklenmeyen alan doluysa düzenleme reddedilir.
     * @throws \InvalidArgumentException
     */
    public static function fromGib(array $g): array
    {
        $reject = 'Bu taslakta web aracının desteklemediği alanlar var. Lütfen GİB portalından düzenleyin.';
        foreach ($g as $k => $v) {
            if (preg_match('/^(komisyon|navlun|hammaliye|nakliye|gelirVergisi|bagkurTevkifati|halRusumu|ticaretBorsasi|milliSavunmaFonu|diger|ozelMatrah)/', (string) $k) && self::filled($v)) {
                throw new \InvalidArgumentException($reject);
            }
        }
        $items = $g['malHizmetTable'] ?? [];
        if (!is_array($items) || $items === []) {
            throw new \InvalidArgumentException('Taslakta mal/hizmet kalemi bulunamadı.');
        }
        $kalemler = [];
        foreach ($items as $it) {
            foreach ($it as $k => $v) {
                if (preg_match('/^(V\d{4}|ozelMatrah|tevkifatIade|yatirimTesvik|hesaplananotvtevkifatakatkisi)/', (string) $k) && self::filled($v)) {
                    throw new \InvalidArgumentException($reject);
                }
            }
            if ((float) ($it['iskontoOrani'] ?? 0) != 0 && ($it['iskontoArttm'] ?? 'İskonto') !== 'İskonto') {
                throw new \InvalidArgumentException($reject);
            }
            $kdv = (int) ($it['kdvOrani'] ?? 0);
            $birim = (string) ($it['birim'] ?? '');
            if (!in_array($kdv, Constants::KDV_ORANLARI, true) || !isset(Constants::BIRIMLER[$birim]) || (float) ($it['miktar'] ?? 0) <= 0 || (float) ($it['birimFiyat'] ?? 0) <= 0) {
                throw new \InvalidArgumentException($reject);
            }
            $kalemler[] = [
                'ad' => (string) ($it['malHizmet'] ?? ''),
                'miktar' => self::rawNumber((float) $it['miktar']),
                'birim' => $birim,
                'birimFiyat' => self::rawNumber((float) $it['birimFiyat']),
                'iskontoOrani' => self::rawNumber((float) ($it['iskontoOrani'] ?? 0)),
                'kdvOrani' => (string) $kdv,
                'tevkifatKodu' => '',
            ];
        }
        $tip = (string) ($g['faturaTipi'] ?? '');
        $para = (string) ($g['paraBirimi'] ?? 'TRY');
        $ulke = (string) ($g['ulke'] ?? 'Türkiye');
        if (!isset(Constants::FATURA_TIPLERI[$tip]) || !isset(Constants::PARA_BIRIMLERI[$para]) || !in_array($ulke, Constants::ULKELER, true) || !Validator::date((string) ($g['faturaTarihi'] ?? ''))) {
            throw new \InvalidArgumentException($reject);
        }
        $eposta = trim((string) ($g['eposta'] ?? ''));
        return [
            'faturaUuid' => (string) ($g['faturaUuid'] ?? ''),
            'belgeNumarasi' => (string) ($g['belgeNumarasi'] ?? ''),
            'faturaTarihi' => (string) $g['faturaTarihi'],
            'saat' => (string) ($g['saat'] ?? ''),
            'paraBirimi' => $para,
            'dovizKuru' => $para === 'TRY' ? '' : self::rawNumber((float) ($g['dovzTLkur'] ?? 0)),
            'faturaTipi' => $tip,
            'vknTckn' => (string) ($g['vknTckn'] ?? ''),
            'unvan' => (string) ($g['aliciUnvan'] ?? ''),
            'ad' => (string) ($g['aliciAdi'] ?? ''),
            'soyad' => (string) ($g['aliciSoyadi'] ?? ''),
            'vergiDairesi' => (string) ($g['vergiDairesi'] ?? ''),
            'ulke' => $ulke,
            'adres' => (string) ($g['bulvarcaddesokak'] ?? ''),
            'il' => trim((string) ($g['sehir'] ?? '')),
            'ilce' => (string) ($g['mahalleSemtIlce'] ?? ''),
            'telefon' => (string) ($g['tel'] ?? ''),
            'eposta' => $eposta,
            'irsaliyeNo' => (string) ($g['irsaliyeNumarasi'] ?? ''),
            'irsaliyeTarihi' => (string) ($g['irsaliyeTarihi'] ?? ''),
            'not' => (string) ($g['not'] ?? ''),
            'kalemler' => $kalemler,
        ];
    }

    private static function filled(mixed $v): bool
    {
        if ($v === null || $v === '' || $v === false) {
            return false;
        }
        if (is_numeric($v)) {
            return (float) $v != 0.0;
        }
        return is_array($v) ? $v !== [] : true;
    }
}
