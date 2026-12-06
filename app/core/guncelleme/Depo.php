<?php
declare(strict_types=1);

namespace App\Core\Guncelleme;

use App\Controllers\Admin\ParamsController;
use App\Core\Cache;
use App\Core\Database;
use App\Core\Settings;
use App\Core\Tax;

/**
 * Parametre deposuna erişim — YENİ YAZMA YOLU İCAT ETMEZ: Yönetim → Parametre dönemleri (ParamsController) ile aynı tablolar
 * (settings temel değeri, param_values dönemli değer), aynı doğrulama/normalleştirme (ParamsController::validate / normalize,
 * doğrudan çağrılır) ve aynı önbellek temizliği (Tax::flush + Cache::clear).
 *
 * Hedef: ['tablo' => 'settings'|'param_values', 'skey' => …, 'valid_from' => ?'Y-m-d'].
 * Tekil değer (tur deger): YILA BAĞLI anahtarlar (adı _YYYY_1 / _YYYY_2 ile biten; ör. emeklizam_tufe_2026_1) Site Ayarları temel
 * değerine yazılır — anahtar zaten yılı taşıdığı için tarih duyarlılığı gerekmez ve parametre yılı ilerleyince değer görünmez olmaz.
 * Diğerleri yürürlük tarihli dönemli değer (param_values) olur; yıl devrinde App\Core\YilDevri yeni yıl başına taşır.
 * JSON tablo parametreleri (tur tablo_satir) BUGÜN yürürlükte olan yerde güncellenir: yayındaki, temel yıl başından sonra başlayan
 * bir dönemli kayıt varsa o satır (Tax::resolve kuralı), yoksa Site Ayarları'ndaki temel değer.
 * Takvim hedefi (OG v2 T3, tur takvim): ['tablo' => 'takvim', 'skey' => 'takvim#<id>', 'valid_from' => null, 'id' => <id>]; ham değer
 * kaydın {"tarih","aciklama","kaynak"} JSON'udur (oku/yaz aynı biçim; geri alma ve gölge geri okuması bu metni karşılaştırır).
 */
class Depo
{
    /** Otomatik güncellemenin açtığı dönem satırının (parametre_yili) notu. */
    public const DONEM_NOTU = 'Otomatik güncelleme';

    public function __construct(private ?Database $db = null)
    {
    }

    public function db(): Database
    {
        return $this->db ??= Database::instance();
    }

    /** @return array{skey: string, svalue: string, label: string}|null Parametreler grubundaki tanım (temel değer + etiket). */
    public function tanim(string $skey): ?array
    {
        $r = $this->db()->fetch("SELECT skey, svalue, label FROM settings WHERE sgroup = 'parametreler' AND skey = ?", [$skey]);
        return $r ? ['skey' => (string) $r['skey'], 'svalue' => (string) $r['svalue'], 'label' => (string) ($r['label'] ?? '')] : null;
    }

    public function etiket(string $skey): string
    {
        $t = $this->tanim($skey);
        return $t && $t['label'] !== '' ? $t['label'] : $skey;
    }

    /** Tablo parametresinin bugün yürürlükteki kayıt yeri. */
    public function tabloHedefi(string $skey, ?string $bugun = null): array
    {
        $bugun ??= date('Y-m-d');
        $baseStart = sprintf('%04d-01-01', Tax::baseYear());
        $hedef = null;
        foreach ($this->db()->fetchAll("SELECT valid_from, svalue FROM param_values WHERE skey = ? AND status = 'yayinda' ORDER BY valid_from", [$skey]) as $r) {
            $from = substr((string) $r['valid_from'], 0, 10);
            if ($from <= $bugun && ($from >= $baseStart || $bugun < $baseStart) && trim((string) $r['svalue']) !== '') {
                $hedef = $from;
            }
        }
        return $hedef !== null ? ['tablo' => 'param_values', 'skey' => $skey, 'valid_from' => $hedef] : ['tablo' => 'settings', 'skey' => $skey, 'valid_from' => null];
    }

    /**
     * Tablo parametresinin bugünden SONRA başlayan dönem kopyaları (taslak ya da yayında; boş olmayan). Bugünkü kopyaya eklenen
     * satırlar bunlara da eklenir (Uygulayici), yoksa o dönem başlayınca kaybolurlardı.
     * @return array<int, array{tablo: string, skey: string, valid_from: string}>
     */
    public function ileriTabloHedefleri(string $skey, ?string $bugun = null): array
    {
        $bugun ??= date('Y-m-d');
        $out = [];
        foreach ($this->db()->fetchAll('SELECT valid_from, svalue FROM param_values WHERE skey = ? AND valid_from > ? ORDER BY valid_from', [$skey, $bugun]) as $r) {
            if (trim((string) $r['svalue']) !== '') {
                $out[] = ['tablo' => 'param_values', 'skey' => $skey, 'valid_from' => substr((string) $r['valid_from'], 0, 10)];
            }
        }
        return $out;
    }

    public static function degerHedefi(string $skey, string $validFrom): array
    {
        if (self::yilaBagliMi($skey)) {
            return ['tablo' => 'settings', 'skey' => $skey, 'valid_from' => null];
        }
        return ['tablo' => 'param_values', 'skey' => $skey, 'valid_from' => $validFrom];
    }

    /** Anahtar adı yılı taşıyor mu (…_YYYY_1 / …_YYYY_2: 6 aylık zam oranları)? */
    public static function yilaBagliMi(string $skey): bool
    {
        return (bool) preg_match('/_(19|20)\d{2}_[12]$/', $skey);
    }

    /** Geçmiş/öneri satırında gösterilecek yazım yeri notu (yıl devri davranışı dahil). */
    public static function hedefNotu(array $d): string
    {
        if (($d['tur'] ?? 'deger') !== 'deger' || (string) ($d['param'] ?? '') === '') {
            return '';
        }
        if (self::yilaBagliMi((string) $d['param'])) {
            return 'Yıla bağlı anahtar: Site Ayarları temel değerine yazılır; parametre yılı ilerleyince de geçerli kalır.';
        }
        return 'Dönemli değer (Parametre dönemleri). Parametre yılı ilerletilirken temel değerden farklıysa yeni yılın 1 Ocak dönemine '
            . 'kendiliğinden taşınır; Site Ayarları temel değerini değiştirecekseniz o dönemdeki değeri kaldırın.';
    }

    public static function takvimHedefi(int $id): array
    {
        return ['tablo' => 'takvim', 'skey' => 'takvim#' . $id, 'valid_from' => null, 'id' => $id];
    }

    /** @return array{id: int, tarih: string, baslik: string, aciklama: string, kaynak: string, tur: string, is_active: int}|null */
    public function takvimSatiri(int $id): ?array
    {
        $r = $this->db()->fetch('SELECT id, tarih, baslik, aciklama, kaynak, tur, is_active FROM takvim WHERE id = ?', [$id]);
        return $r ? ['id' => (int) $r['id'], 'tarih' => substr((string) $r['tarih'], 0, 10), 'baslik' => (string) $r['baslik'],
            'aciklama' => (string) $r['aciklama'], 'kaynak' => (string) $r['kaynak'], 'tur' => (string) $r['tur'], 'is_active' => (int) $r['is_active']] : null;
    }

    /** Takvim kaydının ham değeri (oku/yaz biçimi). */
    public static function takvimMetni(string $tarih, string $aciklama, string $kaynak): string
    {
        return (string) json_encode(['tarih' => $tarih, 'aciklama' => $aciklama, 'kaynak' => $kaynak], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** Takvim ham değerinin biçim hatası (null = geçerli): tarih Y-m-d, açıklama ≤ 1000, kaynak ≤ 300 karakter. */
    public static function takvimBicimHatasi(?string $metin): ?string
    {
        $d = $metin === null ? null : json_decode($metin, true);
        if (!is_array($d) || !is_string($d['tarih'] ?? null) || !is_string($d['aciklama'] ?? null) || !is_string($d['kaynak'] ?? null)) {
            return 'takvim kaydı değeri geçersiz.';
        }
        $dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $d['tarih']);
        if ($dt === false || $dt->format('Y-m-d') !== $d['tarih']) {
            return 'geçersiz takvim tarihi.';
        }
        if (mb_strlen($d['aciklama']) > 1000 || mb_strlen($d['kaynak']) > 300) {
            return 'takvim açıklaması (1000) ya da kaynak metni (300) çok uzun.';
        }
        return null;
    }

    /** Hedefteki ham değer; satır yoksa null. */
    public function oku(array $hedef): ?string
    {
        if ($hedef['tablo'] === 'takvim') {
            $r = $this->takvimSatiri((int) $hedef['id']);
            return $r === null ? null : self::takvimMetni($r['tarih'], $r['aciklama'], $r['kaynak']);
        }
        if ($hedef['tablo'] === 'settings') {
            $v = $this->db()->value("SELECT svalue FROM settings WHERE sgroup = 'parametreler' AND skey = ?", [$hedef['skey']]);
        } else {
            $v = $this->db()->value('SELECT svalue FROM param_values WHERE skey = ? AND valid_from = ?', [$hedef['skey'], $hedef['valid_from']]);
        }
        return $v === null || $v === false ? null : (string) $v;
    }

    /** Hedefe yazar ($deger null → param_values satırı silinir). Çağıran işlem (transaction) içinde çağırır. */
    public function yaz(array $hedef, ?string $deger): void
    {
        $db = $this->db();
        if ($hedef['tablo'] === 'takvim') {
            if (($h = self::takvimBicimHatasi($deger)) !== null) {
                throw new GuncellemeHatasi('Takvim kaydı #' . (int) $hedef['id'] . ': ' . $h, 422);
            }
            $v = json_decode((string) $deger, true);
            $n = $db->update('takvim', ['tarih' => $v['tarih'], 'aciklama' => $v['aciklama'], 'kaynak' => $v['kaynak'], 'updated_at' => Database::now()],
                'id = :id', ['id' => (int) $hedef['id']]);
            if ($n === 0 && $this->takvimSatiri((int) $hedef['id']) === null) {
                throw new GuncellemeHatasi('Takvim kaydı bulunamadı: #' . (int) $hedef['id'], 404);
            }
            return;
        }
        if ($hedef['tablo'] === 'settings') {
            if ($deger === null) {
                throw new GuncellemeHatasi('Temel değer silinemez.', 422);
            }
            $n = (int) $db->value("SELECT COUNT(*) FROM settings WHERE sgroup = 'parametreler' AND skey = ?", [$hedef['skey']]);
            if ($n === 0) {
                throw new GuncellemeHatasi('Parametre bulunamadı: ' . $hedef['skey'], 404);
            }
            $db->update('settings', ['svalue' => $deger, 'updated_at' => Database::now()], "sgroup = 'parametreler' AND skey = :k", ['k' => $hedef['skey']]);
            return;
        }
        $onceki = $db->fetch('SELECT status, note FROM param_values WHERE skey = ? AND valid_from = ?', [$hedef['skey'], $hedef['valid_from']]);
        $db->delete('param_values', 'skey = ? AND valid_from = ?', [$hedef['skey'], $hedef['valid_from']]);
        if ($deger !== null) {
            // Dönem satırı (parametre_yili) varsa onun durumu; yoksa dönem satırı da yayında olarak açılır: Parametre dönemleri ekranı
            // dönemi parametre_yili satırıyla tanır (düzenle / varsayılana dön / taslağa al bu satır olmadan "Dönem bulunamadı" verir).
            $donem = $db->value('SELECT status FROM param_values WHERE valid_from = ? AND skey = ?', [$hedef['valid_from'], 'parametre_yili']);
            if (!$donem) {
                $db->insert('param_values', ['skey' => 'parametre_yili', 'valid_from' => $hedef['valid_from'], 'svalue' => substr((string) $hedef['valid_from'], 0, 4),
                    'status' => 'yayinda', 'note' => self::DONEM_NOTU, 'updated_at' => Database::now()]);
            }
            $status = $onceki['status'] ?? ($donem ?: 'yayinda');
            $db->insert('param_values', ['skey' => $hedef['skey'], 'valid_from' => $hedef['valid_from'], 'svalue' => $deger,
                'status' => (string) $status, 'note' => (string) ($onceki['note'] ?? ''), 'updated_at' => Database::now()]);
        } elseif ((int) $db->value('SELECT COUNT(*) FROM param_values WHERE valid_from = ? AND skey <> ?', [$hedef['valid_from'], 'parametre_yili']) === 0) {
            // Geri alma: yalnız otomatik güncellemenin açtığı, artık boş kalan dönem satırı da kaldırılır
            $db->delete('param_values', 'valid_from = ? AND skey = ? AND note = ?', [$hedef['valid_from'], 'parametre_yili', self::DONEM_NOTU]);
        }
    }

    /** ParamsController::validate — temel değerin biçimine göre (sayı/JSON/tarih/tarife). null = geçerli. */
    public function bicimHatasi(string $skey, string $deger): ?string
    {
        $t = $this->tanim($skey);
        if ($t === null) {
            return 'parametre bulunamadı.';
        }
        return ParamsController::validate($t['svalue'], $deger, $skey);
    }

    /** ParamsController::normalize (sayıda virgül → nokta). */
    public function normallestir(string $skey, string $deger): string
    {
        $t = $this->tanim($skey);
        return $t === null ? $deger : ParamsController::normalize($t['svalue'], $deger);
    }

    /** Yönetim panelindeki kaydetmeyle aynı önbellek temizliği (+ ayarlar ve formül önbelleği). */
    public static function onbellekTemizle(): void
    {
        Tax::flush();
        Settings::flush();
        Cache::clear();
        \App\Core\Search::flush(); // site araması dizini: parametre/oran tablosu kaynakları imzayla yeniden üretilir
        if (class_exists(\App\Core\Formul\Arac::class)) {
            \App\Core\Formul\Arac::flush();
        }
    }
}
