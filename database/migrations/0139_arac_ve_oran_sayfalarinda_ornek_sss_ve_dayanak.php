<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\CodeSync;
use App\Core\Database;

/*
 * Aramada geride kalan beş araç ve üç oran sayfasının açıklayıcı içeriği: işlenmiş örnek, sık sorulan sorular, resmî dayanak. İdempotent.
 *  1) tools (content, faq_json): emekli ikramiyesi (30 yılı aşan hizmet örneği; SSK/Bağ-Kur emeklisine ikramiye), doğum izni
 *     (analık ödeneği örnekleri, izinde ücret, Bağ-Kur'lu kadın), leasing (teklifin örtük faizi, VUK mük. md. 290 kaydı), SGK borcu
 *     taksitlendirme (%18 ile Bağ-Kur örneği), yapılandırma (%18 tecille karşılaştırma). Yeni değer aracın meta.php'sinden okunur.
 *  2) pages (oranlar): SGK taban ve tavan (ikramiyenin sonraki aylara aktarılması, 7566 s.K. md. 24 künyesi, SSS), amortisman oranları
 *     (sık aranan kıymetler, VUK md. 313 sınırı, md. 320 SSS), defter tutma hadleri (VUK md. 180 geçiş örnekleri, SSS). Yeni değer
 *     database/content/oranlar.php'den okunur.
 * Varsayılan oran, tutar ve tavanlar değişmez; yalnız metin. Alan yalnız önceki varsayılanı (sha256 özeti) ya da kodla son eşitlenen değeri
 * (code_sync) taşıyorsa değişir; panelden yazılmış metne dokunulmaz ve audit_log'a tek bir not düşülür. İçerik eklendiği için
 * "Son güncelleme" tarihi (tools.content_updated_at, pages.updated_at) ilerler.
 */
return [
    'description' => 'Emekli ikramiyesi, doğum izni, leasing, SGK taksitlendirme, yapılandırma ve üç oran sayfasında örnek, SSS ve dayanak',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $atlanan = [];
        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        $sha = static fn (?string $s): string => hash('sha256', $norm($s));

        // 1) slug => [modül, [alan => önceki varsayılanın özeti]]
        $araclar = [
            'emekli-ikramiyesi-hesaplama' => ['emekliikramiye', [
                'content' => 'a66d7df4ff3f3961e703e7ebfdc1e7be8ea08bf0fb64b5ecea41ead15ac4b086',
                'faq_json' => '6d8725941bcf68b21f594e5fda2492e3c1a092695bebae50af1515f54d12c22b',
            ]],
            'dogum-izni-hesaplama' => ['dogumizni', [
                'content' => '166da0255f9f31b881677a5446147be9b22a23aae391fb3f2c398ae8e2bb33b8',
                'faq_json' => '7c7121286efa2f54d3915eeffe6160a24da692455cff5c9d2d426dfc2b1798b4',
            ]],
            'leasing-kredi-karsilastirma' => ['leasing', [
                'content' => 'b3297f5fe43c2cd036b01bb1175c29f9d42dcac186279df04dbd6a142aa2ca3b',
                'faq_json' => '4d738de01e11f64a30dfe1a2ba7b61862aa2beccec97a82145f481ab78bbcc7e',
            ]],
            'sgk-borcu-taksitlendirme-hesaplama' => ['sgktecil', [
                'content' => '033bee3f23185f3a485e80aa746d130fb9a900f4c900056adfb52c0db0a5a0a4',
                'faq_json' => '62d8880ca5431faa964eda826684d9bcecb47fe62655e1a97d24eca2928f729b',
            ]],
            'yapilandirma-hesaplama' => ['yapilandirma', [
                'content' => 'cff4f6616e28ac0d5737c1573487900aaa3f7386a33fb51675052542a3937922',
                'faq_json' => '9058a82020225f339115473581fc0080efd1183deddfb8863080659a6d1423b2',
            ]],
        ];
        foreach ($araclar as $slug => [$modul, $alanlar]) {
            $f = ROOT_PATH . '/app/tools/' . $modul . '/meta.php';
            try {
                $row = $db->fetch('SELECT * FROM tools WHERE slug = ?', [$slug]);
            } catch (\Throwable) {
                return;
            }
            if (!$row || !is_file($f)) {
                continue;
            }
            $kod = CodeSync::codeValues(((array) require $f) + ['module' => $modul]);
            $degisen = [];
            foreach ($alanlar as $alan => $eski) {
                $yeni = (string) ($kod[$alan] ?? '');
                $mevcut = (string) ($row[$alan] ?? '');
                if ($yeni === '' || $norm($mevcut) === $norm($yeni)) {
                    continue;
                }
                $eslenen = $db->value('SELECT hash FROM code_sync WHERE tool_slug = ? AND field = ?', [$slug, $alan]);
                if ($sha($mevcut) === $eski || (is_string($eslenen) && $eslenen === $sha($mevcut))) {
                    $degisen[$alan] = $yeni;
                } else {
                    $atlanan[] = "{$slug} {$alan}";
                }
            }
            if (!$degisen) {
                continue;
            }
            $guncel = $degisen + ['updated_at' => $now];
            if (isset($degisen['content'])) {
                $guncel['content_updated_at'] = $now;
            }
            $db->update('tools', $guncel, 'id = :id', ['id' => $row['id']]);
            foreach ($degisen as $alan => $deger) {
                $db->delete('code_sync', 'tool_slug = ? AND field = ?', [$slug, $alan]);
                $db->insert('code_sync', ['tool_slug' => $slug, 'field' => $alan, 'hash' => $sha($deger), 'synced_at' => $now]);
            }
        }

        // 2) oran sayfası slug => önceki varsayılanın özeti
        $kaynak = require dirname(__DIR__) . '/content/oranlar.php';
        $sayfalar = [
            'sgk-taban-tavan' => '1127957e37534d3f6109fd9c5f13f0174905a39b2040965eb68ffafa8beadf5b',
            'amortisman-oranlari-faydali-omur' => 'b54a9b88c5147b225532d6b60e1a89771d8730048e519ccba663c05dd669078e',
            'defter-tutma-hadleri' => '00fd8591204e6ee496d8ee04079925e4ae515c05e1524a7fdc0f15207f71e4f3',
        ];
        foreach ($sayfalar as $slug => $eski) {
            $yeni = (string) ($kaynak[$slug][1] ?? '');
            $row = $db->fetch("SELECT id, content FROM pages WHERE slug = ? AND section = 'oranlar'", [$slug]);
            if (!$row || $yeni === '' || $norm($row['content']) === $norm($yeni)) {
                continue;
            }
            if ($sha($row['content']) === $eski) {
                $db->update('pages', ['content' => $yeni, 'updated_at' => $now], 'id = :id', ['id' => $row['id']]);
            } else {
                $atlanan[] = "/oranlar/{$slug}";
            }
        }

        if ($atlanan) {
            $detay = mb_substr('0139: panelden değiştirildiği için güncellenmedi: ' . implode(', ', $atlanan)
                . '. Önerilen metin aracın meta.php dosyasında (Kod ile eşitle) ve database/content/oranlar.php\'de.', 0, 500);
            if (!$db->fetch("SELECT id FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail = ?", [$detay])) {
                $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => $detay, 'ip' => '', 'created_at' => $now]);
            }
            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, $detay . "\n");
            }
        }
        Cache::clear();
    },
];
