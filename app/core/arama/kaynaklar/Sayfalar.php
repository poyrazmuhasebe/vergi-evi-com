<?php
declare(strict_types=1);

namespace App\Core\Arama\Kaynaklar;

use App\Core\Arama\Kaynak;
use App\Core\Arama\Metin;
use App\Core\Database;

/**
 * Yönetim → Sayfalar (yayındaki sayfalar; başlık + içerik) ve sabit hedefler (EXTRA_PAGES: araç dışı rotalar, hub'lar).
 * Her sayfa bir belge; <h2> bölümleri ayrıca bölüm belgesi (url sayfa#çapa; çapa pages/page.php ile aynı kuralla: var olan id ya da
 * slugify + tekilleştirme). Sayfa ile bölümleri 'katla' ile tek sonuçta birleşir (en iyi eşleşen gösterilir). {{tablo:…}} ve
 * {{deger:…}} yer tutucuları dizinlenmez (tablo satırları ayrı kaynaklardır, değerler bayatlamasın).
 */
final class Sayfalar implements Kaynak
{
    /** [yol, başlık, anahtar kelimeler (virgüllü), özet, niyet] */
    private const EXTRA_PAGES = [
        ['/kurum-numaralari', 'Kurum Numaraları Rehberi', 'kurum numaraları, vergi dairesi telefon, sgk telefon, kurum telefon numaraları, çağrı merkezi, adres',
            'Vergi daireleri, SGK il ve merkez müdürlükleri, bakanlıklar ve çağrı merkezlerinin telefon ve adresleri.', 'kurum'],
        ['/beyanname-takvimi', 'Beyanname ve Ödeme Takvimi', 'vergi takvimi, beyanname takvimi, beyanname son gün, muhtasar, kdv beyannamesi tarihi, ödeme tarihleri, son ödeme günü',
            'Beyanname verme ve vergi/prim ödeme son günleri; tatile denk gelen günler kaydırılmış olarak.', 'takvim'],
        // Ba-Bs 2024'te kaldırıldı (takvimde kayıt yok); "ba bs ne zaman" arayan kaldırıldığını söyleyen takvim notuna gider
        ['/beyanname-takvimi?tur=babs', 'Form Ba-Bs bildirimi (kaldırıldı)', 'ba bs, ba-bs, babs, form ba, form bs, ba bs formu, ba bs bildirimi, ba bs son gün',
            'Form Ba ve Form Bs bildirimleri 565 Sıra No.lu VUK Genel Tebliği ile Eylül 2024 döneminden itibaren kaldırıldı; verilecek bildirim yoktur.', 'takvim'],
        ['/araclar', 'Tüm Araçlar', 'tüm araçlar, araç listesi, hesaplama araçları, bütün araçlar', 'Sitedeki tüm hesaplama araçlarının kategorilere göre listesi.', ''],
        ['/oranlar', 'Oranlar ve Tablolar', 'oranlar, oran tabloları, güncel oranlar, tutarlar, parametreler', 'Güncel vergi, SGK ve bordro oranları ile tablolar.', ''],
        ['/rehber', 'Rehberler', 'rehberler, rehber, rehber yazıları, nasıl yapılır', 'Şirket kuruluşu, e-fatura ve vergi konularında adım adım rehberler.', ''],
        ['/hata-bildir', 'Hata Bildir', 'hata bildir, hata bildirimi, yanlış hesaplama, düzeltme öner', 'Araç ya da sayfalardaki hataları bildirme formu.', ''],
    ];

    public function kod(): string
    {
        return 'sayfa';
    }

    public function grup(): string
    {
        return 'sayfalar';
    }

    public function imza(): string
    {
        try {
            $r = Database::instance()->fetch('SELECT COUNT(*) AS n, MAX(updated_at) AS u, SUM(is_active) AS a FROM pages');
            return md5(json_encode([$r, self::EXTRA_PAGES]) ?: '');
        } catch (\Throwable) {
            return 'yok';
        }
    }

    public function belgeler(): iterable
    {
        foreach (self::EXTRA_PAGES as [$yol, $baslik, $kw, $ozet, $niyet]) {
            yield ['id' => 'sabit:' . $yol, 'baslik' => $baslik, 'url' => $yol, 'alanlar' => [$baslik, $kw, str_replace(['/', '-'], ' ', $yol), '', $ozet],
                'ozet' => $ozet, 'niyet' => $niyet, 'katla' => $yol];
        }
        try {
            $rows = Database::instance()->fetchAll('SELECT slug, title, section, content FROM pages WHERE is_active = 1 ORDER BY sort_order, title');
        } catch (\Throwable) {
            return;
        }
        $bolumAdi = ['oranlar' => 'Oranlar', 'rehber' => 'Rehber'];
        foreach ($rows as $p) {
            $sec = (string) ($p['section'] ?? '');
            $url = ($sec !== '' ? '/' . $sec : '') . '/' . $p['slug'];
            $title = (string) $p['title'];
            $html = (string) ($p['content'] ?? '');
            $duz = Metin::duz($html);
            $ust = $bolumAdi[$sec] ?? 'Kurumsal';
            yield [
                'id' => 'sayfa:' . $url,
                'baslik' => $title,
                'url' => $url,
                'alanlar' => [$title, '', str_replace('-', ' ', (string) $p['slug']), $ust, '', '', $duz],
                'kodlar' => Metin::kanunAtiflari($title . ' ' . $duz),
                'ozet' => $duz,
                'ust' => $ust,
                'katla' => $url,
            ];
            foreach (self::bolumler($html) as [$id, $h2, $metin]) {
                yield [
                    'id' => 'sayfa:' . $url . '#' . $id,
                    'baslik' => $title . ' › ' . $h2,
                    'url' => $url . '#' . $id,
                    'alanlar' => [$h2, '', '', $title, $h2, '', $metin],
                    'kodlar' => Metin::kanunAtiflari($h2 . ' ' . $metin),
                    'ozet' => $metin,
                    'ust' => $title,
                    'agirlik' => 0.95,
                    'katla' => $url,
                ];
            }
        }
    }

    /**
     * <h2> bölümleri: [çapa, başlık metni, bölüm düz metni (h3 dahil, sonraki h2'ye kadar)]. Çapa kuralı pages/page.php ile aynı.
     * @return list<array{0: string, 1: string, 2: string}>
     */
    public static function bolumler(string $html): array
    {
        if (!preg_match_all('~<h2(\s[^>]*)?>(.*?)</h2>~is', $html, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            return [];
        }
        $out = [];
        $used = [];
        $n = count($m);
        foreach ($m as $i => $x) {
            $attrs = $x[1][0] ?? '';
            $text = trim(html_entity_decode(strip_tags($x[2][0]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if (preg_match('~\sid="([^"]+)"~', $attrs, $idm)) {
                $id = $idm[1];
            } else {
                $base = slugify($text) ?: 'bolum';
                $id = $base;
                for ($k = 2; isset($used[$id]); $k++) {
                    $id = $base . '-' . $k;
                }
            }
            $used[$id] = true;
            $bas = $x[0][1] + strlen($x[0][0]);
            $son = $i + 1 < $n ? $m[$i + 1][0][1] : strlen($html);
            if ($text === '' || !preg_match('/^[A-Za-z0-9\-_:.]+$/', $id)) {
                continue;
            }
            $out[] = [$id, $text, Metin::duz(substr($html, $bas, $son - $bas))];
        }
        return $out;
    }
}
