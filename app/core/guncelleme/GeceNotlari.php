<?php
declare(strict_types=1);

namespace App\Core\Guncelleme;

use App\Core\Database;
use App\Core\Logger;

/**
 * Cron koşusu sonu notları (OG v2 §4.2; Yonetici::cron çağırır, yalnız tüm kaynakların koşusunda — --kaynak= tek kaynak sayılmaz):
 *  - Ardışık hata sayacı (guncelleme_kaynak.ardisik_hata, migration 0081): hata / eksik / okunamadı → +1; güncel / güncelleme var → 0
 *    (+ son_basari). Karantina ve izleme sayacı değiştirmez (kaynak okundu, ama değer denetimden geçmedi: ayrı uyarı notu var).
 *    Sayaç ESIK'e (3) ULAŞTIĞI koşuda bir kez ALARM notu; kaynak düzelince "düzeldi" bilgi notu ve açık alarm sistemce kapatılır.
 *    Panel elle sorguları sayaca girmez (cron kanıtı esas).
 *  - Gece özeti: koşu başına tek BİLGİ notu (günde tek satır; aynı gün yeniden koşulursa güncellenir) ve not dosyasına bir satır.
 */
final class GeceNotlari
{
    public const ESIK = 3;
    private const HATALI = [Sonuc::HATA, Sonuc::EKSIK, Sonuc::OKUNAMADI];
    private const BASARILI = [Sonuc::GUNCEL, Sonuc::GUNCELLEME_VAR];

    /**
     * @param array<int, array<string, mixed>> $sonuclar Yonetici::cron sonuçları
     * @param array<int, array<string, mixed>> $kosular gölge koşu özetleri
     * @param array<string, string> $adlar kod => kaynak adı
     * @return array{alarm: string[], duzeldi: string[]}
     */
    public static function isle(array $sonuclar, array $kosular, \DateTimeImmutable $simdi, array $adlar, ?Database $db = null): array
    {
        $db ??= Database::instance();
        $kosu = $simdi->setTimezone(new \DateTimeZone(Yonetici::SAAT_DILIMI))->format('Y-m-d');
        $out = ['alarm' => [], 'duzeldi' => []];
        try {
            $out = self::sayac($db, $sonuclar, $adlar, $kosu);
        } catch (\Throwable $e) {
            // 0081 uygulanmamış (sütun yok) ya da DB hatası: sayaç atlanır, özet yine yazılır
            Logger::error('Güncelleme ardışık hata sayacı: ' . $e->getMessage());
        }
        self::ozet($sonuclar, $kosular, $kosu, $out);
        return $out;
    }

    /** @return array{alarm: string[], duzeldi: string[]} */
    private static function sayac(Database $db, array $sonuclar, array $adlar, string $kosu): array
    {
        $out = ['alarm' => [], 'duzeldi' => []];
        foreach ($sonuclar as $s) {
            $kod = (string) ($s['kod'] ?? '');
            $durum = (string) ($s['durum'] ?? '');
            if ($kod === '' || !preg_match('/^[a-z0-9_]{2,60}$/', $kod)) {
                continue;
            }
            $ad = $adlar[$kod] ?? $kod;
            $once = (int) ($db->value('SELECT ardisik_hata FROM guncelleme_kaynak WHERE kod = ?', [$kod]) ?? 0);
            if (in_array($durum, self::HATALI, true)) {
                $yeni = $once + 1;
                $db->update('guncelleme_kaynak', ['ardisik_hata' => min(30000, $yeni)], 'kod = :kod', ['kod' => $kod]);
                if ($yeni === self::ESIK) {
                    Notlar::ekle(Notlar::ALARM, 'ardisik_hata', $ad . ': art arda ' . self::ESIK . ' koşudur okunamıyor ya da değer alınamıyor; kaynağı elle denetleyin.',
                        ['durum' => $durum, 'mesaj' => (string) ($s['mesaj'] ?? ''), 'ardisik' => $yeni], $kod, isset($s['gecmis_id']) ? (int) $s['gecmis_id'] : null, $kosu);
                    $out['alarm'][] = $kod;
                }
            } elseif (in_array($durum, self::BASARILI, true)) {
                $db->update('guncelleme_kaynak', ['ardisik_hata' => 0, 'son_basari' => Database::now()], 'kod = :kod', ['kod' => $kod]);
                if ($once >= self::ESIK) {
                    NotDeposu::kapat(null, ['ardisik_hata'], $kod);
                    Notlar::ekle(Notlar::BILGI, 'duzeldi', $ad . ': kaynak yeniden okunuyor (' . $once . ' hatalı koşudan sonra); alarm kapatıldı.',
                        ['durum' => $durum, 'onceki_ardisik' => $once], $kod, isset($s['gecmis_id']) ? (int) $s['gecmis_id'] : null, $kosu);
                    $out['duzeldi'][] = $kod;
                }
            }
        }
        return $out;
    }

    private static function ozet(array $sonuclar, array $kosular, string $kosu, array $sayac): void
    {
        $n = ['uygulandi' => 0, 'onay' => 0, 'guncel' => 0, 'karantina' => 0, 'eksik' => 0, 'hata' => 0];
        $kaynaklar = [];
        foreach ($sonuclar as $s) {
            $d = (string) ($s['durum'] ?? '');
            $t = match (true) {
                !empty($s['uygulandi']) => 'uygulandi',
                $d === Sonuc::KARANTINA => 'karantina',
                in_array($d, [Sonuc::EKSIK, Sonuc::OKUNAMADI], true) => 'eksik',
                $d === Sonuc::HATA => 'hata',
                !empty($s['onay_bekliyor']) => 'onay',
                default => 'guncel',
            };
            $n[$t]++;
            $kaynaklar[] = ['kod' => (string) ($s['kod'] ?? ''), 'durum' => $d, 'uygulandi' => !empty($s['uygulandi']), 'onay_bekliyor' => !empty($s['onay_bekliyor'])];
        }
        $golge = 'yok';
        if ($kosular !== []) {
            $son = end($kosular);
            $golge = !empty($son['alarm']) ? 'ALARM' : ((string) ($son['durum'] ?? '') === Golge::GECTI ? 'geçti' : ((string) ($son['durum'] ?? '') === Golge::BASARISIZ ? 'başarısız' : 'yapılamadı'));
        }
        $gun = \DateTimeImmutable::createFromFormat('Y-m-d', $kosu);
        $baslik = 'Gece özeti ' . ($gun ? $gun->format('d.m.Y') : $kosu) . ': ' . count($sonuclar) . ' kaynak; ' . $n['uygulandi'] . ' uygulandı, '
            . $n['onay'] . ' onayda, ' . $n['karantina'] . ' karantina, ' . $n['eksik'] . ' eksik/okunamadı, ' . $n['hata'] . ' hata; gölge: ' . $golge . '.'
            . ($sayac['alarm'] !== [] ? ' Ardışık hata alarmı: ' . count($sayac['alarm']) . '.' : '');
        Notlar::ekle(Notlar::BILGI, 'ozet', $baslik, ['sayilar' => $n, 'kaynaklar' => $kaynaklar, 'golge' => array_slice($kosular, 0, 20),
            'ardisik_alarm' => $sayac['alarm'], 'duzeldi' => $sayac['duzeldi']], null, null, $kosu);
    }
}
