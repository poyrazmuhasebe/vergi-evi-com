<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * Kurum rehberi: GİB "Adres ve Telefon Bilgileri" rehberinden İstanbul dışındaki 80 ilin vergi daireleri, defterdarlıkları ve defterdarlık
 * birimleri (1.731 kurum, 3.363 numara) ile Gelir İdaresi Başkanlığı'nın (Dikmen Hizmet Binası) üç "Engellilik İndirimi" hattı. Veri
 * migration'ın yanındaki dondurulmuş dosyadan (veri/0137_gib_il_rehberi.php) okunur: içerik dosyaları (kurum-numaralari/iller/*.php) ileride
 * panelden ya da elle değişse de bu migration'ın sonucu değişmez. Yöntem ve kurallar: İdempotent;
 * SQLite ve MySQL uyumlu.
 *  - kurumlar: yalnız aynı ad (birleştirme anahtarı) ve ilde kurum yoksa, numaralarıyla eklenir; sıra numarası yeni kurulumla aynı (dizinin
 *    sonu, mevcut sıralar kaymaz). Aynı adla başka türde kurum (panelden eklenmiş) varsa dokunulmaz, not düşer.
 *  - ekle: mevcut kurumda aynı birim, telefon ve dahiliyle satır yoksa eklenir (listenin sonuna). Kurum yoksa not düşer.
 *  - seo_meta page:kurum-numaralari: başlık ve açıklama 81 il kapsamını söyler (database/content/seo.php ile aynı). Kayıt yoksa eklenir;
 *    varsa yalnız boş alan ya da önceki varsayılanı (sha256 özeti; İstanbul kapsamlı metin) taşıyan alan değişir, panel metnine not düşer.
 *  - Notlar audit_log 'veritabani_guncelle_not', "0137:" önekiyle, bir kez. Eklenen/değişen kurumun updated_at'i ilerler.
 */
$veri = static fn (): array => require __DIR__ . '/veri/0137_gib_il_rehberi.php';

return [
    'description' => 'Kurum rehberi: GİB il rehberinden 80 ilin vergi daireleri ve defterdarlık birimleri eklendi; dizin başlığı 81 il kapsamında',
    'veri' => $veri,
    'up' => static function (Database $db) use ($veri): void {
        $now = Database::now();
        $notlar = [];
        $v = $veri();
        $kr = App\Core\KurumRehberi::class;
        $anahtar = static fn (string $ad, string $il): string => $kr::kurumKey($ad) . '|' . $kr::norm($il);
        $mevcut = [];
        foreach ($db->fetchAll('SELECT id, ad, il, tur FROM kurumlar') as $k) {
            $mevcut[$anahtar((string) $k['ad'], (string) $k['il'])] = $k;
        }

        $db->transaction(static function () use ($db, $v, $now, $anahtar, &$mevcut, &$notlar): void {
            foreach ($v['kurumlar'] as [$ad, $tur, $il, $ilce, $kod, $adres, $eposta, $kaynak, $sira, $numaralar]) {
                $a = $anahtar($ad, $il);
                if (isset($mevcut[$a])) {
                    if ((string) $mevcut[$a]['ad'] !== $ad || (string) $mevcut[$a]['tur'] !== $tur) {
                        $notlar[] = "{$ad} ({$il}) adlı (ya da aynı adlı) kurum zaten var; GİB il rehberindeki kayıt eklenmedi, elle kontrol edin";
                    }
                    continue;
                }
                $kid = (int) $db->insert('kurumlar', ['ad' => $ad, 'tur' => $tur, 'il' => $il, 'ilce' => $ilce, 'kod' => $kod, 'adres' => $adres,
                    'eposta' => $eposta, 'web' => '', 'aciklama' => '', 'kaynak_turu' => 'resmi', 'kaynak' => $kaynak, 'is_active' => 1,
                    'sort_order' => $sira, 'updated_at' => $now]);
                foreach ($numaralar as $i => [$birim, $tel, $dah, $not]) {
                    $db->insert('kurum_numaralari', ['kurum_id' => $kid, 'birim' => $birim, 'telefon' => $tel, 'dahili' => $dah, 'aciklama' => $not,
                        'kaynak_turu' => 'resmi', 'gizli' => 0, 'sort_order' => ($i + 1) * 10, 'updated_at' => $now]);
                }
                $mevcut[$a] = ['id' => $kid, 'ad' => $ad, 'il' => $il, 'tur' => $tur];
            }

            foreach ($v['ekle'] as [$ad, $il, $numaralar]) {
                $kid = (int) ($mevcut[$anahtar($ad, $il)]['id'] ?? 0);
                if ($kid === 0) {
                    $notlar[] = "{$ad} ({$il}) kaydı bulunamadı; GİB il rehberindeki " . count($numaralar) . ' numarayı elle kontrol edin';
                    continue;
                }
                $degisti = false;
                foreach ($numaralar as [$birim, $tel, $dah, $not]) {
                    if ($db->value('SELECT 1 FROM kurum_numaralari WHERE kurum_id = ? AND birim = ? AND telefon = ? AND dahili = ?', [$kid, $birim, $tel, $dah])) {
                        continue;
                    }
                    $sira = (int) $db->value('SELECT COALESCE(MAX(sort_order), 0) FROM kurum_numaralari WHERE kurum_id = ?', [$kid]) + 10;
                    $db->insert('kurum_numaralari', ['kurum_id' => $kid, 'birim' => $birim, 'telefon' => $tel, 'dahili' => $dah, 'aciklama' => $not,
                        'kaynak_turu' => 'resmi', 'gizli' => 0, 'sort_order' => $sira, 'updated_at' => $now]);
                    $degisti = true;
                }
                if ($degisti) {
                    $db->update('kurumlar', ['updated_at' => $now], 'id = :id', ['id' => $kid]);
                }
            }
        });

        $key = 'page:kurum-numaralari';
        $sha = static fn (string $s): string => hash('sha256', rtrim(str_replace("\r\n", "\n", $s)));
        $yeniSeo = [
            'title' => ['81 İl Vergi Dairesi Telefonları, SGK ve Dahili Numaralar', '7699eb16de5fcabb86d21c6bb0427d8ac41ec428b61ae6381b09db95a2d6b8d0', 'başlık'],
            'description' => ['81 ildeki vergi daireleri ve defterdarlıklar, İstanbul SGK merkezleri: santral ve dahili numaralar; VİMER 189 ve ALO 170. İle ya da kuruma göre arayın.',
                '02ede077652a24767f0b88ca7dfdd7e95f997c61cb9918a5fb7d8ceb4dbad41d', 'açıklama'],
        ];
        $row = $db->fetch('SELECT id, title, description FROM seo_meta WHERE route_key = ?', [$key]);
        if (!$row) {
            $db->insert('seo_meta', ['route_key' => $key, 'title' => $yeniSeo['title'][0], 'description' => $yeniSeo['description'][0], 'updated_at' => $now]);
        } else {
            $set = [];
            foreach ($yeniSeo as $alan => [$yeni, $eskiOzet, $etiket]) {
                $mevcut = (string) ($row[$alan] ?? '');
                if ($mevcut === $yeni) {
                    continue;
                }
                if (trim($mevcut) === '' || $sha($mevcut) === $eskiOzet) {
                    $set[$alan] = $yeni;
                } else {
                    $notlar[] = "SEO {$key} {$etiket} panelden değiştirilmiş; 81 il kapsamı için önerilen metin: \"{$yeni}\"";
                }
            }
            if ($set) {
                $db->update('seo_meta', $set + ['updated_at' => $now], 'id = :id', ['id' => $row['id']]);
            }
        }

        foreach ($notlar as $not) {
            $detay = mb_substr('0137: ' . $not, 0, 500);
            if ($db->fetch("SELECT id FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail = ?", [$detay])) {
                continue;
            }
            $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => $detay, 'ip' => '', 'created_at' => $now]);
            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, $detay . "\n");
            }
        }
        Cache::clear();
        if (class_exists(\App\Core\Search::class)) {
            \App\Core\Search::flush();
        }
    },
];
