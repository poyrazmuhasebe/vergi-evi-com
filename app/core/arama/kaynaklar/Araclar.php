<?php
declare(strict_types=1);

namespace App\Core\Arama\Kaynaklar;

use App\Core\Arama\Kaynak;
use App\Core\Arama\Metin;
use App\Core\Tools;

/** Aktif araçlar: ad + menü etiketi, anahtar kelimeler, slug, kategori, kısa açıklama, giriş, rehber içerik + SSS; kanun atıfları kod. */
final class Araclar implements Kaynak
{
    public function kod(): string
    {
        return 'arac';
    }

    public function grup(): string
    {
        return 'araclar';
    }

    public function imza(): string
    {
        $h = hash_init('md5');
        // Satırın tamamı (ad, açıklama, içerik, SSS dahil): updated_at yazmayan yol (migration) ya da aynı saniyede iki düzenleme
        // da dizini tazeler
        foreach (Tools::all() as $t) {
            hash_update($h, (string) json_encode($t, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR) . "\n");
        }
        foreach (Tools::categories(false) as $c) {
            hash_update($h, (string) json_encode($c, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR) . "\n");
        }
        return hash_final($h);
    }

    public function belgeler(): iterable
    {
        $kat = [];
        foreach (Tools::categories(false) as $c) {
            $kat[(int) $c['id']] = (string) $c['name'];
        }
        foreach (Tools::active() as $t) {
            $faq = json_decode((string) ($t['faq_json'] ?? ''), true);
            $faqText = '';
            foreach (is_array($faq) ? $faq : [] as $f) {
                $faqText .= ' ' . ($f['q'] ?? '') . ' ' . Metin::duz((string) ($f['a'] ?? ''));
            }
            $kategori = $kat[(int) ($t['category_id'] ?? 0)] ?? (string) ($t['category_name'] ?? '');
            $intro = Metin::duz((string) ($t['intro'] ?? ''));
            $icerik = Metin::duz((string) ($t['content'] ?? '')) . $faqText;
            yield [
                'id' => 'arac:' . $t['id'],
                'ref' => (int) $t['id'],
                'baslik' => (string) $t['name'],
                'url' => '/araclar/' . $t['slug'],
                'alanlar' => [
                    $t['name'] . ' ' . ($t['menu_label'] ?? ''),
                    str_replace(',', ' ', (string) ($t['keywords'] ?? '')),
                    str_replace('-', ' ', (string) $t['slug']),
                    $kategori,
                    (string) $t['short_desc'],
                    $intro,
                    $icerik,
                ],
                'kodlar' => Metin::kanunAtiflari($t['name'] . ' ' . $t['short_desc'] . ' ' . $intro . ' ' . $icerik),
                'ozet' => (string) $t['short_desc'],
                'ust' => $kategori,
                'one_cikan' => (int) $t['is_featured'],
            ];
        }
    }
}
