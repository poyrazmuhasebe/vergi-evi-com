<?php
declare(strict_types=1);

namespace App\Core\ResmiDuyuru;

use App\Core\Database;
use App\Core\Duyurular;
use App\Core\Guncelleme\Kilit;

/**
 * Tüm aktif kaynakları sırayla çeker, ayrıştırır, yeni kayıtları ekler ve kaynak durumunu yazar. Bir kaynağın hatası diğerlerini
 * durdurmaz. Boş liste de hatadır: kurum sitesi yeniden tasarlandığında ayrıştırıcı sessizce sıfır kayıt döndürür; bunun "yeni
 * duyuru yok"tan ayırt edilebilmesi gerekir. Kaynaklar arasında bekleme yapılır (nazik istemci; aynı anda tek istek).
 * Çift çalışma (cron ile paneldeki "Şimdi çek" çakışması) dosya kilidiyle önlenir.
 */
final class Toplayici
{
    public const KILIT = 'resmi-duyurular';

    public function __construct(
        private Istemci $http,
        private Database $db,
        private float $beklemeSn = 2.0,
        private ?string $simdi = null,
    ) {
    }

    /**
     * Kilit alınamazsa null. Değilse kaynak kodu => ['ok' => bool, 'eklenen' => int, 'bulunan' => int, 'hata' => string, 'suzulen' => int,
     * 'elenen' => int, 'mukerrer' => int]
     * ve '_silinen' => eski kayıt silme sayısı.
     * @param list<string>|null $kodlar yalnız bu kaynaklar (null: tüm aktifler)
     * @return array<string, mixed>|null
     */
    public function calistir(?array $kodlar = null): ?array
    {
        $kilit = Kilit::al(self::KILIT);
        if ($kilit === null) {
            return null;
        }
        try {
            $sonuc = [];
            $degisti = false;
            $ilk = true;
            foreach (Duyurular::KAYNAKLAR as $kod => $k) {
                if (!$k['aktif'] || ($kodlar !== null && !in_array($kod, $kodlar, true))) {
                    continue;
                }
                if (!$ilk && $this->beklemeSn > 0) {
                    usleep((int) ($this->beklemeSn * 1_000_000));
                }
                $ilk = false;
                $sonuc[$kod] = $this->kaynak($kod);
                $degisti = $degisti || $sonuc[$kod]['eklenen'] > 0 || $sonuc[$kod]['suzulen'] > 0;
            }
            $silinen = Duyurular::eskileriSil($this->db, $this->simdi());
            if ($degisti || $silinen > 0) {
                Duyurular::onbellekTemizle();
            }
            $sonuc['_silinen'] = $silinen;
            return $sonuc;
        } finally {
            $kilit->birak();
        }
    }

    /**
     * Kaynağın tüm liste adreslerini (Duyurular::listeAdresleri; aralarında bekleme) çeker; aynı bağlantı bir kez sayılır. bulunan:
     * süzgeç öncesi kayıt; elenen: bu çekimde süzgece takılan; suzulen: süzgece artık uymadığı için silinen eski kayıt sayısı;
     * mukerrer: başka bir kayıtla aynı duyuru sayılıp eklenmeyen (ya da daha resmî kaynağın kaydıyla değiştirilen) yeni kayıt sayısı
     * (Duyurular::kaydet).
     * @return array{ok: bool, eklenen: int, bulunan: int, hata: string, suzulen: int, elenen: int, mukerrer: int}
     */
    public function kaynak(string $kod): array
    {
        $k = Duyurular::KAYNAKLAR[$kod] ?? null;
        if ($k === null) {
            throw new \InvalidArgumentException('Bilinmeyen kaynak: ' . $kod);
        }
        $simdi = $this->simdi();
        $gun = substr($simdi, 0, 10);
        $ilkCekim = !$this->db->value('SELECT son_basari FROM resmi_duyuru_kaynak WHERE kaynak = ?', [$kod]);
        $this->durumYaz($kod, ['son_deneme' => $simdi]);
        try {
            $kayitlar = [];
            $gorulen = [];
            foreach (Duyurular::listeAdresleri($k, $gun) as $i => $url) {
                if (Duyurular::guvenliUrl($url) === null) {
                    throw new \RuntimeException('Kaynak adresi resmî (.gov.tr, https) değil; çekilmedi.');
                }
                if ($i > 0 && $this->beklemeSn > 0) {
                    usleep((int) ($this->beklemeSn * 1_000_000));
                }
                // Ek başlık (ör. TÜİK'in X-Requested-With'i) yalnız tanımında olan kaynağın isteğine gider; 'post' gövdesi olan kaynak
                // sitenin kendi herkese açık listeleme ucuna salt okuma JSON sorgusu gönderir
                $y = isset($k['post'])
                    ? $this->http->post($url, (array) $k['post'], (array) ($k['basliklar'] ?? []))
                    : $this->http->get($url, (array) ($k['basliklar'] ?? []));
                foreach (Ayristirici::ayristir($k['tur'], $y->govde, $y->url !== '' ? $y->url : $url, $gun) as $x) {
                    $anahtar = Duyurular::urlAnahtar($x['url']);
                    if (!isset($gorulen[$anahtar])) {
                        $gorulen[$anahtar] = true;
                        $kayitlar[] = $x;
                    }
                }
            }
            if ($kayitlar === [] && $k['tur'] !== 'resmi_gazete') {
                // Resmî Gazete'de konu süzgecine uyan başlık olmayan gün olağandır; diğer kaynaklarda boş liste yapı değişikliğidir
                throw new \RuntimeException('Listede duyuru bulunamadı; sayfa yapısı değişmiş olabilir.');
            }
            // Süzgeç boş listeye indirirse bu hata değildir (sayfa okundu, yalnız konu dışı kayıtlar vardı)
            $uygun = Ayristirici::suz($kayitlar, $k);
            $sayac = [];
            $eklenen = Duyurular::kaydet($this->db, $kod, $uygun, $simdi, $ilkCekim, $sayac);
            // Sözcük listesi genişlediyse önceki çekimlerden kalan konu dışı kayıtlar da gider
            $suzulen = Duyurular::suzgeceUymayanlariSil($this->db, $kod);
            $this->durumYaz($kod, ['son_basari' => $simdi, 'ardisik_hata' => 0, 'son_hata' => '',
                'kayit_sayisi' => (int) $this->db->value('SELECT COUNT(*) FROM resmi_duyurular WHERE kaynak = ?', [$kod])]);
            return ['ok' => true, 'eklenen' => $eklenen, 'bulunan' => count($kayitlar), 'hata' => '', 'suzulen' => $suzulen,
                'elenen' => count($kayitlar) - count($uygun), 'mukerrer' => (int) ($sayac['mukerrer'] ?? 0)];
        } catch (\Throwable $e) {
            $mesaj = mb_substr(trim((string) preg_replace('/\s+/u', ' ', $e->getMessage())), 0, 250);
            $this->db->query('UPDATE resmi_duyuru_kaynak SET ardisik_hata = ardisik_hata + 1, son_hata = ? WHERE kaynak = ?', [$mesaj, $kod]);
            return ['ok' => false, 'eklenen' => 0, 'bulunan' => 0, 'hata' => $mesaj, 'suzulen' => 0, 'elenen' => 0, 'mukerrer' => 0];
        }
    }

    /** @param array<string, mixed> $alanlar */
    private function durumYaz(string $kod, array $alanlar): void
    {
        if (!$this->db->value('SELECT 1 FROM resmi_duyuru_kaynak WHERE kaynak = ?', [$kod])) {
            $this->db->insert('resmi_duyuru_kaynak', ['kaynak' => $kod, 'ardisik_hata' => 0, 'son_hata' => '', 'kayit_sayisi' => 0]);
        }
        $this->db->update('resmi_duyuru_kaynak', $alanlar, 'kaynak = :k', ['k' => $kod]);
    }

    private function simdi(): string
    {
        return $this->simdi ?? Database::now();
    }
}
