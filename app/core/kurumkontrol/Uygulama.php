<?php
declare(strict_types=1);

namespace App\Core\KurumKontrol;

use App\Core\Cache;
use App\Core\Database;
use App\Core\KurumRehberi;

/**
 * Güvenli sınıftaki farkların ('otomatik') siteye yazılması: TEK veritabanı işleminde yazılır, işlem açıkken değişen kurumların sayfaları
 * uygulama içinden üretilir (önbellek gölge kipinde: dosya önbelleğine kaydedilmemiş veri düşmez) ve denetlenir; sorun varsa ROLLBACK.
 * Kayıttan sonra (önbellek + arama dizini temizlenmiş) sayfalar bir kez daha denetlenir; sorun varsa yazılanlar geri alınır.
 *
 * Uygulama kaydı (geri alma için) her yazım için: islem guncelle|ekle, numara_id, kurum_id, eski (güncellemede), yeni
 * [birim, telefon, dahili, aciklama]. Geri alma yalnız satır hâlâ uygulamanın yazdığı değerdeyse yapılır (sonradan panelden değiştirilen
 * satıra dokunulmaz, çakışma olarak bildirilir).
 */
final class Uygulama
{
    /** @var callable(int): array{ok: bool, sorun: string} kurum id → sayfa denetimi (testler değiştirir) */
    private $denetle;

    public function __construct(private Database $db, ?callable $denetle = null)
    {
        $this->denetle = $denetle ?? [$this, 'sayfaDenetle'];
    }

    /**
     * @param list<array> $farklar yalnız sinif = otomatik olanlar yazılır
     * @param ?callable(Database): void $islemIci kayıttan önce aynı işlemde çalışır (kaynak görüntüsü güncellemesi)
     * @return array{durum: string, neden: string, kayit: list<array>, kurumlar: list<int>}
     *         durum: uygulandi | bos | geri_alindi (sağlık denetimi başarısız; işlem geri alındı) | hata
     */
    public function uygula(array $farklar, ?callable $islemIci = null): array
    {
        $oto = array_values(array_filter($farklar, static fn ($f) => ($f['sinif'] ?? '') === 'otomatik'));
        $kayit = [];
        $kurumlar = [];
        if ($oto === [] && $islemIci === null) {
            return ['durum' => 'bos', 'neden' => '', 'kayit' => [], 'kurumlar' => []];
        }
        $now = Database::now();
        $this->db->begin();
        try {
            foreach ($oto as $f) {
                [$b, $t, $d, $n] = $f['yeni'];
                $kid = (int) $f['hedef']['kurum_id'];
                $yeni = ['birim' => $b, 'telefon' => $t, 'dahili' => $d, 'aciklama' => $n];
                if ($f['tur'] === 'numara_degisti') {
                    $nid = (int) $f['hedef']['numara_id'];
                    $eski = $this->db->fetch('SELECT birim, telefon, dahili, aciklama FROM kurum_numaralari WHERE id = ? AND kurum_id = ?', [$nid, $kid]);
                    [$eb, $et, $ed, $en] = $f['eski'];
                    if (!$eski || $eski !== ['birim' => $eb, 'telefon' => $et, 'dahili' => $ed, 'aciklama' => $en]) {
                        throw new \RuntimeException("satır sınıflandırmadan sonra değişti (numara #{$nid})");
                    }
                    $this->db->update('kurum_numaralari', $yeni + ['updated_at' => $now], 'id = :id', ['id' => $nid]);
                    $kayit[] = ['islem' => 'guncelle', 'numara_id' => $nid, 'kurum_id' => $kid, 'eski' => $eski, 'yeni' => $yeni];
                } elseif ($f['tur'] === 'numara_eklendi') {
                    $sira = (int) $this->db->value('SELECT COALESCE(MAX(sort_order), 0) FROM kurum_numaralari WHERE kurum_id = ?', [$kid]) + 10;
                    $nid = $this->db->insert('kurum_numaralari', $yeni + ['kurum_id' => $kid, 'kaynak_turu' => 'resmi', 'gizli' => 0, 'sort_order' => $sira,
                        'updated_at' => $now]);
                    $kayit[] = ['islem' => 'ekle', 'numara_id' => $nid, 'kurum_id' => $kid, 'eski' => null, 'yeni' => $yeni];
                } else {
                    throw new \LogicException('Otomatik uygulanamayan fark türü: ' . $f['tur']);
                }
                $kurumlar[$kid] = true;
            }
            foreach (array_keys($kurumlar) as $kid) {
                $this->db->update('kurumlar', ['updated_at' => $now], 'id = :id', ['id' => $kid]);
            }
            if ($islemIci !== null) {
                $islemIci($this->db);
            }
            $sorun = $this->denetleHepsi(array_keys($kurumlar), $kayit, true);
            if ($sorun !== '') {
                $this->db->rollBack();
                return ['durum' => 'geri_alindi', 'neden' => 'Sağlık denetimi (kayıt öncesi): ' . $sorun, 'kayit' => [], 'kurumlar' => []];
            }
            if (!$this->db->inTransaction()) {
                throw new \RuntimeException('veritabanı işlemi beklenmedik biçimde kapandı');
            }
            $this->db->pdo()->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            return ['durum' => 'hata', 'neden' => mb_substr($e->getMessage(), 0, 300), 'kayit' => [], 'kurumlar' => []];
        }
        self::onbellekTemizle();
        $sorun = $this->denetleHepsi(array_keys($kurumlar), $kayit, false);
        if ($sorun !== '') {
            $g = $this->geriAl($kayit);
            return ['durum' => 'geri_alindi', 'neden' => 'Sağlık denetimi (kayıt sonrası): ' . $sorun . '; yazılanlar geri alındı'
                . ($g['cakisma'] ? ' (' . count($g['cakisma']) . ' çakışma)' : ''), 'kayit' => [], 'kurumlar' => []];
        }
        return ['durum' => $kayit ? 'uygulandi' : 'bos', 'neden' => '', 'kayit' => $kayit, 'kurumlar' => array_keys($kurumlar)];
    }

    public static function onbellekTemizle(): void
    {
        Cache::clear();
        if (class_exists(\App\Core\Search::class)) {
            \App\Core\Search::flush();
        }
    }

    /** @param list<int> $kurumlar */
    private function denetleHepsi(array $kurumlar, array $kayit, bool $golge): string
    {
        if ($kurumlar === []) {
            return '';
        }
        $eskiKip = Cache::golgede();
        if ($golge) {
            Cache::golgeKipi(true);
        }
        try {
            foreach ($kurumlar as $kid) {
                $r = ($this->denetle)($kid, array_values(array_filter($kayit, static fn ($k) => $k['kurum_id'] === $kid)));
                if (!$r['ok']) {
                    return $r['sorun'];
                }
            }
            return '';
        } finally {
            if ($golge) {
                Cache::golgeKipi($eskiKip);
            }
        }
    }

    /**
     * Varsayılan sayfa denetimi: kurum yayımlanan veride, sayfası PHP uyarısız üretiliyor (h1 var) ve yazılan her numara sayfada görünüyor.
     * @return array{ok: bool, sorun: string}
     */
    public function sayfaDenetle(int $kid, array $kayit = []): array
    {
        Cache::forget('kurum_rehberi');
        $k = null;
        foreach (KurumRehberi::publicData() as $x) {
            if ((int) $x['id'] === $kid) {
                $k = $x;
                break;
            }
        }
        if ($k === null || (string) ($k['slug'] ?? '') === '') {
            return ['ok' => false, 'sorun' => "kurum #{$kid} yayımlanan rehberde yok"];
        }
        $sorunlar = [];
        $html = '';
        $sunucu = $_SERVER;
        $get = $_GET;
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['HTTP_HOST'] ??= 'localhost';
        $_SERVER['SCRIPT_NAME'] ??= '/index.php';
        $_SERVER['REQUEST_URI'] = '/kurum-numaralari/' . $k['slug'];
        $_SERVER['QUERY_STRING'] = '';
        $_GET = [];
        set_error_handler(static function (int $no, string $msg) use (&$sorunlar): bool {
            if (!str_contains($msg, 'headers already sent') && !str_contains($msg, 'Cannot modify header') && !str_contains($msg, 'Cannot set response code')) {
                $sorunlar[] = $msg;
            }
            return true;
        });
        ob_start();
        try {
            (new \App\Controllers\KurumController())->goster(new \App\Core\Request(), (string) $k['slug']);
        } catch (\Throwable $e) {
            $sorunlar[] = get_class($e) . ': ' . $e->getMessage();
        } finally {
            $html = (string) ob_get_clean();
            restore_error_handler();
            $_SERVER = $sunucu;
            $_GET = $get;
        }
        if ($sorunlar) {
            return ['ok' => false, 'sorun' => "{$k['ad']} sayfası: " . mb_substr($sorunlar[0], 0, 200)];
        }
        if (!str_contains($html, '<h1') || strlen($html) < 1000) {
            return ['ok' => false, 'sorun' => "{$k['ad']} sayfası boş ya da eksik üretildi"];
        }
        foreach ($kayit as $y) {
            if (!str_contains($html, e((string) $y['yeni']['telefon']))) {
                return ['ok' => false, 'sorun' => "{$k['ad']} sayfasında yeni numara görünmüyor ({$y['yeni']['telefon']})"];
            }
        }
        return ['ok' => true, 'sorun' => ''];
    }

    /**
     * Uygulama kaydını geri alır (tek işlemde). Satır uygulamanın yazdığı değerde değilse dokunulmaz.
     * @return array{geri: int, cakisma: list<string>}
     */
    public function geriAl(array $kayit): array
    {
        $geri = 0;
        $cakisma = [];
        $now = Database::now();
        $this->db->transaction(function () use ($kayit, &$geri, &$cakisma, $now): void {
            foreach (array_reverse($kayit) as $k) {
                $simdi = $this->db->fetch('SELECT birim, telefon, dahili, aciklama FROM kurum_numaralari WHERE id = ? AND kurum_id = ?',
                    [(int) $k['numara_id'], (int) $k['kurum_id']]);
                if ($simdi !== $k['yeni']) {
                    $cakisma[] = "numara #{$k['numara_id']}: " . ($simdi === null ? 'satır silinmiş' : 'satır sonradan değiştirilmiş');
                    continue;
                }
                if ($k['islem'] === 'guncelle') {
                    $this->db->update('kurum_numaralari', $k['eski'] + ['updated_at' => $now], 'id = :id', ['id' => (int) $k['numara_id']]);
                } else {
                    $this->db->delete('kurum_numaralari', 'id = ?', [(int) $k['numara_id']]);
                }
                $this->db->update('kurumlar', ['updated_at' => $now], 'id = :id', ['id' => (int) $k['kurum_id']]);
                $geri++;
            }
        });
        self::onbellekTemizle();
        return ['geri' => $geri, 'cakisma' => $cakisma];
    }
}
