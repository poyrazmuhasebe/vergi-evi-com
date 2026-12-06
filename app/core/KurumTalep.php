<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Ziyaretçi kurum numarası talepleri (tablo kurum_numara_talepleri). Akış: /kurum-numaralari?talep=… formu →
 * POST /kurum-numaralari/talep (CSRF, tuzak alan, imzalı zaman damgası, ip_hash başına sınır, yinelenen talep engeli) →
 * Yönetim → Numara talepleri'nde onay/ret. Onay tek transaction'da kurum_numaralari'na işler (telefon/birim değişince kaynak_turu = 'ziyaretci').
 * Kişisel veri: ad-soyad istenmez, açık IP saklanmaz (ip_hash = HMAC-SHA256(ip, app_key)), e-posta isteğe bağlıdır.
 */
final class KurumTalep
{
    public const TABLO = 'kurum_numara_talepleri';
    public const TURLER = ['yeni_numara' => 'Yeni numara', 'dahili' => 'Dahili ekle', 'duzeltme' => 'Düzeltme öner'];
    public const DURUMLAR = ['bekliyor' => 'Bekliyor', 'onaylandi' => 'Onaylandı', 'reddedildi' => 'Reddedildi'];
    /** Onaylanan ziyaretçi numaralarının kaynak türü ve sitede görünen etiketi. */
    public const KAYNAK = 'ziyaretci';
    public const KAYNAK_ETIKET = 'Ziyaretçi bildirimi, yönetici onaylı';
    public const SAATLIK = 5;
    public const GUNLUK = 20;
    /** Form gösterimi ile gönderim arasındaki süre sınırları (saniye). */
    public const EN_AZ_SURE = 3;
    public const EN_COK_SURE = 7200;
    public const ACIKLAMA_MIN = 10;
    public const ACIKLAMA_MAX = 300;
    /** Formdaki hedef numara listesinin "listede yok" seçeneği (numara_id = 0; seçilirse talep yeni numaraya döner). */
    public const NUMARA_YOK_ETIKET = 'Birim / numara listede yok — yeni numara olarak bildir';
    /** Form alanları (POST adları) — tuzak alan ve belirteç hariç. */
    public const ALANLAR = ['tur', 'kurum_id', 'numara_id', 'kurum_adi', 'il', 'ilce', 'birim', 'telefon', 'dahili', 'aciklama', 'kaynak', 'eposta'];

    /**
     * Türkiye telefon numarasını doğrular ve tek biçime getirir. Boş → '', geçersiz → null.
     * Sabit hat / GSM / 0850-0800: "0212 453 82 00" (başında +90, 90 ya da 0 olabilir; alan kodu 2xx-4xx, 5xx, 800/811/822/850/888).
     * 444'lü: "444 0 189". Kısa numara (112, ALO 170, 189, 1500 …): rakamlar ("ALO" öneki atılır).
     */
    public static function telefon(string $s): ?string
    {
        $s = trim($s);
        if ($s === '') {
            return '';
        }
        $s = (string) preg_replace('/^alo\s*/iu', '', $s);
        if (!preg_match('/^\+?[0-9 ()\-.\/]{3,24}$/', $s)) {
            return null;
        }
        $d = (string) preg_replace('/\D/', '', $s);
        // Ülke kodu (+90 / 90) atılır; ardından yazılmış tek baştaki 0 da atılır ("+90 0212 …" → "0212 …")
        if (str_starts_with($s, '+')) {
            if (!str_starts_with($d, '90')) {
                return null;
            }
            $d = '0' . (string) preg_replace('/^0/', '', substr($d, 2));
        } elseif (str_starts_with($d, '90') && (strlen($d) === 12 || (strlen($d) === 13 && $d[2] === '0'))) {
            $d = '0' . (string) preg_replace('/^0/', '', substr($d, 2));
        }
        if (preg_match('/^0?444(\d)(\d{3})$/', $d, $m)) {
            return '444 ' . $m[1] . ' ' . $m[2];
        }
        if (preg_match('/^1\d{2,3}$/', $d)) {
            return $d;
        }
        if (strlen($d) === 10 && $d[0] !== '0') {
            $d = '0' . $d;
        }
        if (preg_match('/^0([2-4]\d{2}|5\d{2}|8(?:00|11|22|50|88))(\d{3})(\d{2})(\d{2})$/', $d, $m)) {
            return '0' . $m[1] . ' ' . $m[2] . ' ' . $m[3] . ' ' . $m[4];
        }
        return null;
    }

    /** GSM (05xx) numarası mı — kişisel olabilir, yönetim ekranında uyarı gösterilir. */
    public static function gsmMi(string $tel): bool
    {
        return preg_match('/^05\d{2} /', $tel) === 1;
    }

    /** Dahili numara(lar): yalnız rakam, en çok 6 hane, birden çoksa virgülle (en çok 10). Boş → '', geçersiz → null. */
    public static function dahili(string $s): ?string
    {
        $s = trim($s);
        if ($s === '') {
            return '';
        }
        $out = [];
        foreach (preg_split('/\s*[,;]\s*/', $s) ?: [] as $p) {
            $p = trim($p);
            if ($p === '') {
                continue;
            }
            if (!preg_match('/^\d{1,6}$/', $p)) {
                return null;
            }
            $out[$p] = true;
        }
        if (!$out || count($out) > 10) {
            return null;
        }
        return implode(', ', array_map('strval', array_keys($out)));
    }

    /** Mevcut dahili alanına yenileri ekler (sıra korunur, yineleme yok): "12, 13" + "13, 14" → "12, 13, 14". */
    public static function dahiliBirlestir(string $eski, string $yeni): string
    {
        $out = [];
        foreach ([$eski, $yeni] as $s) {
            foreach (preg_split('/\s*[,;\/]\s*/', trim($s)) ?: [] as $p) {
                $p = trim($p);
                if ($p !== '') {
                    $out[$p] = true;
                }
            }
        }
        return implode(', ', array_map('strval', array_keys($out)));
    }

    /** Açık IP yerine saklanan geri döndürülemez özet (uygulama gizli anahtarıyla HMAC-SHA256). */
    public static function ipHash(string $ip): string
    {
        // IPv6'da /64 önek (RateLimit::istemci): adres döndürerek saatlik/günlük sınır atlatılamasın. IPv4'te değer eskisiyle aynı.
        return hash_hmac('sha256', 'kurum-talep|' . RateLimit::istemci($ip), (string) Config::get('app_key', 'x'));
    }

    /** Formun gösterildiği anın imzalı zaman damgası ("zaman.imza"). */
    public static function formToken(?int $now = null, ?string $sid = null): string
    {
        $t = (string) ($now ?? time());
        return $t . '.' . self::tokenImza($t, $sid ?? session_id());
    }

    /** İmza oturum kimliğine bağlıdır: belirteç başka bir oturumda (bot havuzu, kopyalanmış form) kullanılamaz. */
    private static function tokenImza(string $t, string $sid): string
    {
        return substr(hash_hmac('sha256', 'kurum-talep-form|' . $t . '|' . $sid, (string) Config::get('app_key', 'x')), 0, 32);
    }

    /**
     * Zaman damgası denetimi: null = geçerli; aksi hâlde 'gecersiz' | 'hizli' | 'sure' | 'kullanildi' (aynı oturumda başarıyla
     * gönderilmiş belirteç; tokenKullanildi ile işaretlenir).
     */
    public static function tokenHata(string $tok, ?int $now = null, ?string $sid = null): ?string
    {
        if (!preg_match('/^(\d{9,11})\.([0-9a-f]{32})$/', $tok, $m)) {
            return 'gecersiz';
        }
        if (!hash_equals(self::tokenImza($m[1], $sid ?? session_id()), $m[2])) {
            return 'gecersiz';
        }
        if (in_array($tok, (array) ($_SESSION['_kt_tok'] ?? []), true)) {
            return 'kullanildi';
        }
        $yas = ($now ?? time()) - (int) $m[1];
        if ($yas < self::EN_AZ_SURE) {
            return 'hizli';
        }
        return $yas > self::EN_COK_SURE ? 'sure' : null;
    }

    /** Başarıyla gönderilen belirteci oturumda işaretler (yeniden gönderim engeli; son 20 belirteç). */
    public static function tokenKullanildi(string $tok): void
    {
        $l = array_values(array_filter((array) ($_SESSION['_kt_tok'] ?? []), 'is_string'));
        $l[] = $tok;
        $_SESSION['_kt_tok'] = array_slice($l, -20);
    }

    /** Tek satırlık metin: denetim karakterleri atılır, boşluklar sadeleşir. */
    public static function metin(mixed $v): string
    {
        $s = is_string($v) ? $v : '';
        $s = (string) preg_replace('/[\x00-\x1F\x7F\x{200B}-\x{200F}\x{2028}-\x{202E}\x{2066}-\x{2069}]+/u', ' ', $s);
        return trim((string) preg_replace('/\s+/u', ' ', $s));
    }

    /**
     * Talep girdisini doğrular. $yonetici: yönetim ekranı (pasif kurum ve gizli numara hedef olabilir; kurum değişince eski kuruma ait
     * hedef numara sessizce bırakılır). $onay: onay anı (dahili/düzeltmede hedef numara zorunlu).
     * @return array{0: array, 1: array<string,string>} [temiz veri, alan => Türkçe hata]
     */
    public static function dogrula(array $in, Database $db, bool $yonetici = false, bool $onay = false): array
    {
        $g = static fn (string $k): string => self::metin($in[$k] ?? '');
        $err = [];
        $tur = $g('tur');
        if (!isset(self::TURLER[$tur])) {
            $err['tur'] = 'Talep türünü seçin.';
            $tur = 'yeni_numara';
        }
        // "Listede yok" seçimi (kurum_id = 0 ya da numara_id = 0): olmayan kayda dahili/düzeltme olmaz; talep yeni numaraya döner
        if ($tur !== 'yeni_numara' && ($g('kurum_id') === '0' || $g('numara_id') === '0')) {
            $tur = 'yeni_numara';
        }
        $d = ['tur' => $tur, 'kurum_id' => null, 'numara_id' => null, 'kurum_adi' => '', 'kurum_turu' => 'diger', 'il' => '', 'ilce' => '',
            'birim' => $g('birim'), 'telefon' => '', 'dahili' => '', 'aciklama' => $g('aciklama'), 'kaynak' => $g('kaynak'), 'eposta' => $g('eposta')];

        $kid = ctype_digit($g('kurum_id')) ? (int) $g('kurum_id') : 0;
        $nid = ctype_digit($g('numara_id')) ? (int) $g('numara_id') : 0;
        $numara = null;
        if ($tur !== 'yeni_numara' && $nid > 0) {
            $numara = $db->fetch('SELECT n.* FROM kurum_numaralari n JOIN kurumlar k ON k.id = n.kurum_id WHERE n.id = ?'
                . ($yonetici ? '' : ' AND n.gizli = 0 AND k.is_active = 1'), [$nid]);
            if (!$numara) {
                $err['numara_id'] = 'Seçilen numara bulunamadı. Listeden yeniden seçin.';
            } elseif ($kid === 0) {
                $kid = (int) $numara['kurum_id'];
            } elseif ((int) $numara['kurum_id'] !== $kid) {
                if (!$yonetici || $onay) {
                    $err['numara_id'] = 'Seçilen numara bu kuruma ait değil.';
                }
                $numara = null;
            }
        }
        if ($kid > 0) {
            $kurum = $db->fetch('SELECT id FROM kurumlar WHERE id = ?' . ($yonetici ? '' : ' AND is_active = 1'), [$kid]);
            if (!$kurum) {
                $err['kurum_id'] = 'Seçilen kurum bulunamadı. Listeden yeniden seçin.';
            } else {
                $d['kurum_id'] = $kid;
            }
        } elseif ($tur !== 'yeni_numara') {
            $err['kurum_id'] = 'Dahili eklemek ya da düzeltme önermek için listeden kurumu seçin.';
        } else {
            $d['kurum_adi'] = mb_substr($g('kurum_adi'), 0, 201);
            $d['il'] = mb_substr($g('il'), 0, 61);
            $d['ilce'] = mb_substr($g('ilce'), 0, 61);
            if (mb_strlen($d['kurum_adi']) < 3 || mb_strlen($d['kurum_adi']) > 200) {
                $err['kurum_adi'] = 'Kurum listede yoksa kurumun adını yazın (3–200 karakter).';
            }
            if (mb_strlen($d['il']) < 2 || mb_strlen($d['il']) > 60) {
                $err['il'] = 'Kurumun bulunduğu ili yazın.';
            }
            if (mb_strlen($d['ilce']) > 60) {
                $err['ilce'] = 'İlçe adı en çok 60 karakter olabilir.';
            }
            $kt = $g('kurum_turu');
            $d['kurum_turu'] = isset(KurumRehberi::TURLER[$kt]) ? $kt : 'diger';
        }
        if ($d['numara_id'] === null && $numara && !isset($err['numara_id'])) {
            $d['numara_id'] = (int) $numara['id'];
        }
        if ($onay && $tur !== 'yeni_numara' && $d['numara_id'] === null && !isset($err['numara_id'])) {
            $err['numara_id'] = 'Onay için hedef numarayı seçin.';
        }

        if (mb_strlen($d['birim']) > 160) {
            $err['birim'] = 'Birim / bölüm adı en çok 160 karakter olabilir.';
        } elseif ($tur === 'yeni_numara' && mb_strlen($d['birim']) < 2) {
            $err['birim'] = 'Numaranın ait olduğu birimi ya da bölümü yazın (ör. Santral, Sicil servisi).';
        }
        $tel = self::telefon($g('telefon'));
        if ($tel === null) {
            $err['telefon'] = 'Telefon numarası geçerli değil. Örnek: 0212 453 82 00, 0850 …, 444 0 189 ya da ALO 170 gibi kısa numara.';
        } else {
            $d['telefon'] = $tel;
            if ($tur === 'yeni_numara' && $tel === '') {
                $err['telefon'] = 'Telefon numarasını yazın (ör. 0212 453 82 00).';
            }
        }
        $dah = self::dahili($g('dahili'));
        if ($dah === null) {
            $err['dahili'] = 'Dahili yalnız rakamlardan oluşur (en çok 6 hane); birden fazlaysa virgülle ayırın: 8539, 8540.';
        } else {
            $d['dahili'] = $dah;
            if ($tur === 'dahili' && $dah === '') {
                $err['dahili'] = 'Eklenecek dahili numarayı yazın (ör. 8539).';
            }
        }
        if ($tur === 'duzeltme' && $d['birim'] === '' && $d['telefon'] === '' && $d['dahili'] === '' && !isset($err['telefon']) && !isset($err['dahili'])) {
            $err['telefon'] = 'Düzeltme için doğru birim adını, telefonu ya da dahiliyi yazın.';
        }
        $al = mb_strlen($d['aciklama']);
        if ($al < self::ACIKLAMA_MIN || $al > self::ACIKLAMA_MAX) {
            $err['aciklama'] = $al < self::ACIKLAMA_MIN
                ? 'Numaranın nereye ait olduğunu ve ne için arandığını kısaca yazın (en az 10 karakter).'
                : 'Açıklama en çok 300 karakter olabilir.';
        }
        if (mb_strlen($d['kaynak']) > 300) {
            $err['kaynak'] = 'Kaynak en çok 300 karakter olabilir.';
        }
        if ($d['eposta'] !== '' && (mb_strlen($d['eposta']) > 190 || !filter_var($d['eposta'], FILTER_VALIDATE_EMAIL))) {
            $err['eposta'] = 'E-posta adresi geçerli değil. İsterseniz boş bırakabilirsiniz.';
        }

        // Rehberde zaten olan numara/dahili
        if (!$err && $tur === 'yeni_numara' && $d['kurum_id'] !== null && self::rehberdeVar($db, $d['kurum_id'], $d['telefon'], $d['dahili'])) {
            $err['telefon'] = 'Bu numara bu kurumun listesinde zaten var.';
        }
        if (!$err && $tur === 'dahili' && $numara && self::dahiliBirlestir((string) $numara['dahili'], $d['dahili']) === self::dahiliBirlestir((string) $numara['dahili'], '')) {
            $err['dahili'] = 'Bu dahili numara seçilen numarada zaten kayıtlı.';
        }
        return [$d, $err];
    }

    /** Kurumun yayımlanan numaralarında aynı telefon (ve verilmişse aynı dahililer) var mı. */
    public static function rehberdeVar(Database $db, int $kurumId, string $tel, string $dahili): bool
    {
        $hedef = (string) preg_replace('/\D/', '', $tel);
        if ($hedef === '') {
            return false;
        }
        foreach ($db->fetchAll('SELECT telefon, dahili FROM kurum_numaralari WHERE kurum_id = ?', [$kurumId]) as $n) {
            foreach (preg_split('/\s*(?:,|\/|\s[-–]\s)\s*/u', (string) $n['telefon']) ?: [] as $p) {
                $p = self::telefon($p);
                if ($p !== null && $p !== '' && preg_replace('/\D/', '', $p) === $hedef
                    && ($dahili === '' || self::dahiliBirlestir((string) $n['dahili'], $dahili) === self::dahiliBirlestir((string) $n['dahili'], ''))) {
                    return true;
                }
            }
        }
        return false;
    }

    /** ip_hash için hız sınırı (saatte SAATLIK, günde GUNLUK talep). */
    public static function sinirIcinde(Database $db, string $ipHash, ?int $now = null): bool
    {
        $now ??= time();
        $saat = (int) $db->value('SELECT COUNT(*) FROM ' . self::TABLO . ' WHERE ip_hash = ? AND created_at >= ?', [$ipHash, date('Y-m-d H:i:s', $now - 3600)]);
        $gun = (int) $db->value('SELECT COUNT(*) FROM ' . self::TABLO . ' WHERE ip_hash = ? AND created_at >= ?', [$ipHash, date('Y-m-d H:i:s', $now - 86400)]);
        return $saat < self::SAATLIK && $gun < self::GUNLUK;
    }

    /** Aynı kurum + telefon (+ dahili, hedef numara) için bekleyen talep var mı. */
    public static function yineleniyor(Database $db, array $d): bool
    {
        // NULL karşılaştırması sabit parçalarla (SQLite'ta COALESCE ifadesi metin parametreyle eşleşmez)
        $params = [(string) $d['telefon'], (string) $d['dahili']];
        $sql = 'SELECT kurum_adi, il FROM ' . self::TABLO . " WHERE durum = 'bekliyor' AND telefon = ? AND dahili = ?";
        foreach (['kurum_id', 'numara_id'] as $c) {
            if (($d[$c] ?? null) === null) {
                $sql .= " AND {$c} IS NULL";
            } else {
                $sql .= " AND {$c} = ?";
                $params[] = (int) $d[$c];
            }
        }
        $rows = $db->fetchAll($sql, $params);
        foreach ($rows as $r) {
            if (($d['kurum_id'] ?? null) !== null || KurumRehberi::kurumKey((string) $r['kurum_adi']) === KurumRehberi::kurumKey((string) $d['kurum_adi'])) {
                return true;
            }
        }
        return false;
    }

    /** Doğrulanmış talebi kaydeder. */
    public static function kaydet(Database $db, array $d, string $ipHash): int
    {
        return $db->insert(self::TABLO, [
            'tur' => $d['tur'], 'kurum_id' => $d['kurum_id'], 'numara_id' => $d['numara_id'], 'kurum_adi' => $d['kurum_adi'],
            'kurum_turu' => $d['kurum_turu'] ?? 'diger', 'il' => $d['il'], 'ilce' => $d['ilce'], 'birim' => $d['birim'], 'telefon' => $d['telefon'],
            'dahili' => $d['dahili'], 'aciklama' => $d['aciklama'], 'kaynak' => $d['kaynak'], 'eposta' => $d['eposta'], 'ip_hash' => $ipHash,
            'durum' => 'bekliyor', 'yonetici_notu' => '', 'islem_yapan' => '', 'islem_tarihi' => null, 'created_at' => Database::now(),
        ]);
    }

    /** Kayıtlı talebin form girdisi biçimi (yönetici düzenlemesi bunun üzerine yazılır). */
    public static function girdi(array $row): array
    {
        $in = [];
        foreach (array_merge(self::ALANLAR, ['kurum_turu']) as $k) {
            $in[$k] = (string) ($row[$k] ?? '');
        }
        return $in;
    }

    /** Yönetici düzenlemesini (onaysız) kaydeder. @return array<string,string> hatalar */
    public static function guncelle(Database $db, int $id, array $edits): array
    {
        $row = self::bul($db, $id);
        if (!$row || $row['durum'] !== 'bekliyor') {
            return ['_' => 'Yalnız bekleyen talepler düzenlenebilir.'];
        }
        [$d, $err] = self::dogrula(array_merge(self::girdi($row), $edits), $db, true);
        if ($err) {
            return $err;
        }
        $db->update(self::TABLO, self::satir($d), 'id = :id', ['id' => $id]);
        return [];
    }

    private static function satir(array $d): array
    {
        return ['tur' => $d['tur'], 'kurum_id' => $d['kurum_id'], 'numara_id' => $d['numara_id'], 'kurum_adi' => $d['kurum_adi'],
            'kurum_turu' => $d['kurum_turu'], 'il' => $d['il'], 'ilce' => $d['ilce'], 'birim' => $d['birim'], 'telefon' => $d['telefon'],
            'dahili' => $d['dahili'], 'aciklama' => $d['aciklama'], 'kaynak' => $d['kaynak'], 'eposta' => $d['eposta']];
    }

    public static function bul(Database $db, int $id): ?array
    {
        return $db->fetch('SELECT * FROM ' . self::TABLO . ' WHERE id = ?', [$id]);
    }

    /**
     * Talebi onaylar ve rehbere işler (tek transaction): yeni_numara → kuruma numara satırı (kurum yoksa önce kurum);
     * dahili → hedef numaranın dahili alanına birleştirerek ekler; duzeltme → hedef numaranın dolu alanlarını günceller.
     * Telefon ya da birim değişirse (yeni numarada her zaman) kaynak_turu = 'ziyaretci'; yalnız dahili değişen numara etiketini korur. Ardından rehber önbelleği ve arama dizini temizlenir.
     * @return array{kurum_id:int, numara_id:int}
     * @throws \InvalidArgumentException doğrulama hatası (mesaj Türkçe)
     */
    public static function onayla(Database $db, int $id, array $edits, string $yonetici, string $not = ''): array
    {
        $row = self::bul($db, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Talep bulunamadı.');
        }
        if ($row['durum'] !== 'bekliyor') {
            throw new \InvalidArgumentException('Bu talep zaten işlenmiş.');
        }
        [$d, $err] = self::dogrula(array_merge(self::girdi($row), $edits), $db, true, true);
        if ($err) {
            throw new \InvalidArgumentException(implode(' ', array_unique(array_values($err))));
        }
        $now = Database::now();
        $sonuc = self::tx($db, static function () use ($db, $d, $id, $now, $yonetici, $not): array {
            $kid = $d['kurum_id'];
            if ($d['tur'] === 'yeni_numara') {
                if ($kid === null) {
                    $kid = $db->insert('kurumlar', [
                        'ad' => mb_substr($d['kurum_adi'], 0, 200), 'tur' => $d['kurum_turu'], 'il' => $d['il'], 'ilce' => $d['ilce'], 'kod' => '',
                        'adres' => '', 'eposta' => '', 'web' => '', 'aciklama' => '', 'kaynak_turu' => self::KAYNAK, 'kaynak' => self::KAYNAK_ETIKET,
                        'is_active' => 1, 'sort_order' => (int) $db->value('SELECT COALESCE(MAX(sort_order), 0) FROM kurumlar') + 10, 'updated_at' => $now,
                    ]);
                }
                $nid = $db->insert('kurum_numaralari', [
                    'kurum_id' => $kid, 'birim' => mb_substr($d['birim'], 0, 160), 'telefon' => $d['telefon'], 'dahili' => $d['dahili'],
                    'aciklama' => mb_substr($d['aciklama'], 0, 300), 'kaynak_turu' => self::KAYNAK, 'gizli' => 0,
                    'sort_order' => (int) $db->value('SELECT COALESCE(MAX(sort_order), 0) FROM kurum_numaralari WHERE kurum_id = ?', [$kid]) + 10,
                    'updated_at' => $now,
                ]);
            } else {
                $nid = (int) $d['numara_id'];
                $n = $db->fetch('SELECT * FROM kurum_numaralari WHERE id = ? AND kurum_id = ?', [$nid, $kid]);
                if (!$n) {
                    throw new \InvalidArgumentException('Hedef numara bulunamadı.');
                }
                $set = ['updated_at' => $now];
                if ($d['tur'] === 'dahili') {
                    $set['dahili'] = self::dahiliBirlestir((string) $n['dahili'], $d['dahili']);
                    if ($d['birim'] !== '' && trim((string) $n['birim']) === '') {
                        $set['birim'] = mb_substr($d['birim'], 0, 160);
                    }
                } else {
                    foreach (['birim', 'telefon', 'dahili'] as $f) {
                        if ($d[$f] !== '') {
                            $set[$f] = $d[$f];
                        }
                    }
                }
                // Kaynak etiketi yalnız numaranın kimliği (telefon ya da birim) değişince "ziyaretçi" olur; yalnız dahili eklenen
                // numara mevcut etiketini (resmî, derleme…) korur.
                if ((isset($set['telefon']) && $set['telefon'] !== (string) $n['telefon']) || (isset($set['birim']) && $set['birim'] !== (string) $n['birim'])) {
                    $set['kaynak_turu'] = self::KAYNAK;
                }
                if (mb_strlen((string) ($set['dahili'] ?? '')) > 80) {
                    throw new \InvalidArgumentException('Birleşen dahili listesi 80 karakteri aşıyor; numarayı Kurum Numaraları ekranında düzenleyin.');
                }
                $db->update('kurum_numaralari', $set, 'id = :id', ['id' => $nid]);
            }
            $db->update(self::TABLO, self::satir(['kurum_id' => $kid, 'numara_id' => $nid] + $d) + [
                'durum' => 'onaylandi', 'yonetici_notu' => mb_substr($not, 0, 500), 'islem_yapan' => mb_substr($yonetici, 0, 100), 'islem_tarihi' => $now,
            ], 'id = :id', ['id' => $id]);
            return ['kurum_id' => (int) $kid, 'numara_id' => $nid];
        });
        self::onbellekTemizle();
        return $sonuc;
    }

    /** Talebi not ile reddeder (kayıt silinmez; durum değişir). */
    public static function reddet(Database $db, int $id, string $not, string $yonetici): void
    {
        $row = self::bul($db, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Talep bulunamadı.');
        }
        if ($row['durum'] !== 'bekliyor') {
            throw new \InvalidArgumentException('Bu talep zaten işlenmiş.');
        }
        $db->update(self::TABLO, ['durum' => 'reddedildi', 'yonetici_notu' => mb_substr(self::metin($not), 0, 500),
            'islem_yapan' => mb_substr($yonetici, 0, 100), 'islem_tarihi' => Database::now()], 'id = :id', ['id' => $id]);
    }

    /** $gun günden eski reddedilmiş talepleri siler; silinen sayısı. */
    public static function eskiReddedilenleriSil(Database $db, int $gun = 90): int
    {
        return $db->delete(self::TABLO, "durum = 'reddedildi' AND COALESCE(islem_tarihi, created_at) < ?", [date('Y-m-d H:i:s', time() - $gun * 86400)]);
    }

    public static function bekleyenSayisi(Database $db): int
    {
        try {
            return (int) $db->value('SELECT COUNT(*) FROM ' . self::TABLO . " WHERE durum = 'bekliyor'");
        } catch (\Throwable) {
            return 0; // tablo henüz yok (veritabanı güncellemesi bekleniyor)
        }
    }

    public static function onbellekTemizle(): void
    {
        Cache::forget('kurum_rehberi');
        Search::flush();
    }

    /** Listede maskeli e-posta: "ah***@g***.com". */
    public static function epostaMaske(string $e): string
    {
        if ($e === '' || !str_contains($e, '@')) {
            return $e === '' ? '' : '***';
        }
        [$u, $h] = explode('@', $e, 2);
        $nokta = strrpos($h, '.');
        $alan = $nokta === false ? $h : substr($h, 0, $nokta);
        $uzanti = $nokta === false ? '' : substr($h, $nokta);
        return mb_substr($u, 0, 2) . '***@' . mb_substr($alan, 0, 1) . '***' . $uzanti;
    }

    /** İç içe transaction olmadan çalıştırır (çağıran zaten transaction içindeyse onun parçası olur; testler). */
    private static function tx(Database $db, callable $fn): mixed
    {
        return $db->pdo()->inTransaction() ? $fn() : $db->transaction(static fn () => $fn());
    }
}
