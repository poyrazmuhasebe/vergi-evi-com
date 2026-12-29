<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\CodeSync;
use App\Core\Database;
use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Hata;
use App\Core\Formul\Tanim;
use App\Core\Tax;

/*
 * Defter tasdik ücreti hesaplama (yeni araç, deftertasdik). İdempotent; SQLite ve MySQL uyumlu.
 *  1) defter_tasdik_harci ve defter_onaylama_ucreti ayarları ile araç kaydı yoksa eklenir; araç yayında ve noter aracının hemen altında açılır.
 *     Araç zaten varsa hiçbir alanına dokunulmaz. SEO kaydı ve arama anahtar kelimeleri yalnız boşsa yazılır.
 *  2) Formülün ilk sürümü: kayıt yoksa eklenir, testleri geçerse yayına alınır.
 *  3) 2027-01-01 taslak dönemine defter_onaylama_ucreti (2027 Noterlik Ücret Tarifesi md. 9; RG 23.12.2026/33469). Dönem taslak değilse eklenmez,
 *     not düşer. 2027 harçları ilan edilmediği için defter_tasdik_harci satırı eklenmez.
 *  4) Noter ücreti ve şirket kuruluş aracında, bilanço esasına geçiş rehberinde ve Ticari Hesaplamalar kategorisinde yeni araca bağlantı:
 *     noter aracının "2027 harçları yayımlanmadı" cümleleri duruma bağlı yer tutucuya döner. Metin yalnız önceki varsayılansa değişir, panelden değiştirilmişse not düşer.
 */
return [
    'description' => 'Defter tasdik ücreti hesaplama aracı, 2027 taslağında defter onaylama ücreti ve ilgili sayfalardan bağlantılar',
    'up' => static function (Database $db): void {
        $slug = 'defter-tasdik-ucreti-hesaplama';
        $modul = 'deftertasdik';
        $now = Database::now();
        $icerik = dirname(__DIR__) . '/content/';
        $ozet = static fn (?string $t): string => hash('sha256', rtrim(str_replace("\r\n", "\n", (string) $t)));
        $not = static function (string $detay) use ($db, $now): void {
            $detay = mb_substr('0158: ' . $detay, 0, 500);
            if (!$db->fetch("SELECT id FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail = ?", [$detay])) {
                $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => $detay, 'ip' => '', 'created_at' => $now]);
            }
        };

        // 1) Ayarlar ve araç
        $yeniArac = !$db->value('SELECT 1 FROM tools WHERE slug = ?', [$slug]);
        CodeSync::apply([], ['defter_tasdik_harci', 'defter_onaylama_ucreti'], [$slug]);
        if ($yeniArac) {
            $db->query('UPDATE tools SET is_active = 1, sort_order = 71 WHERE slug = ?', [$slug]);
            // Yeni kurulumda (database.sql) bütün giriş metinleri boştur, "Kod ile eşitle" doldurur; tek araca yazılırsa 0121 onu kurulu site sayar.
            if (!$db->value("SELECT 1 FROM tools WHERE slug <> ? AND intro IS NOT NULL AND intro <> ''", [$slug])) {
                $db->query('UPDATE tools SET intro = NULL WHERE slug = ?', [$slug]);
                $db->delete('code_sync', 'tool_slug = ? AND field = ?', [$slug, 'intro']);
            }
        }
        $kelime = (string) ((require $icerik . 'arama-anahtar-kelimeleri.php')[$slug] ?? '');
        $db->query("UPDATE tools SET keywords = ? WHERE slug = ? AND (keywords IS NULL OR keywords = '')", [mb_substr($kelime, 0, 500), $slug]);
        [$baslik, $aciklama] = (require $icerik . 'seo.php')['tool:' . $slug];
        $row = $db->fetch('SELECT id, title, description FROM seo_meta WHERE route_key = ?', ['tool:' . $slug]);
        if (!$row) {
            $db->insert('seo_meta', ['route_key' => 'tool:' . $slug, 'title' => $baslik, 'description' => $aciklama, 'updated_at' => $now]);
        } elseif (trim((string) $row['title']) === '' && trim((string) $row['description']) === '') {
            $db->update('seo_meta', ['title' => $baslik, 'description' => $aciklama, 'updated_at' => $now], 'id = :id', ['id' => $row['id']]);
        }

        // 2) Formülün ilk sürümü
        $tanim = Depo::formul($modul) === null ? Arac::kodTanimi($modul) : null;
        if ($tanim !== null) {
            try {
                $d = Tanim::derle($tanim, Arac::izinliParametreler());
                $testler = Tanim::testler($d, [Arac::class, 'paramOku']);
                $no = Depo::yeniSurum($modul, 'Defter Tasdik Ücreti Hesaplama', $d['kaynak'], 'İlk sürüm: koddaki hesabın formül karşılığı (migration 0158).', $testler, 'Sistem', 0);
                if ($testler !== [] && array_filter($testler, static fn (array $r): bool => !$r['gecti']) === []) {
                    Depo::yayinla((int) Depo::formul($modul)['id'], $no);
                }
            } catch (Hata) {
                $not('deftertasdik formülü derlenemedi; koddaki hesap kullanılıyor');
            }
        }
        Arac::flush();

        // 3) 2027 taslağı
        $tarih = '2027-01-01';
        $anahtar = 'defter_onaylama_ucreti';
        foreach ((array) require $icerik . 'param-donemleri.php' as $p) {
            if ($p[0] !== $anahtar || $p[1] !== $tarih || $db->value('SELECT 1 FROM param_values WHERE skey = ? AND valid_from = ?', [$anahtar, $tarih])) {
                continue;
            }
            if ($db->value('SELECT status FROM param_values WHERE skey = ? AND valid_from = ?', ['parametre_yili', $tarih]) === 'taslak') {
                $db->insert('param_values', ['skey' => $anahtar, 'valid_from' => $tarih, 'svalue' => $p[2], 'status' => 'taslak',
                    'note' => mb_substr($p[4], 0, 255), 'updated_at' => $now]);
            } else {
                $not('2027-01-01 dönemi taslak olmadığı için defter_onaylama_ucreti eklenmedi; Parametre dönemleri ekranında girin: ' . $p[2]);
            }
        }

        // 4) Metinler: slug => [modül, [alan => önceki varsayılanın özeti]]
        foreach ([
            'noter-ucreti-hesaplama' => ['noter', ['content' => '77c4b0301927e7eb8f0160591ea2b2cf2121088e9f19ace2cb2d18fea01bd32b',
                'faq_json' => '1a9640580640ed984499b16a17f6b32f5b210eabd5233f7963292d6aacceb580']],
            'sirket-kurulus-masrafi-hesaplama' => ['sirketkurulus', ['content' => '4111c594013d43ad7191149fbeff1e7a2a9d32ec6f09fb20e1fd46a72795dbf8']],
        ] as $s => [$m, $alanlar]) {
            $row = $db->fetch('SELECT id, content, faq_json FROM tools WHERE slug = ?', [$s]);
            if (!$row) {
                continue;
            }
            $kod = CodeSync::codeValues(((array) require APP_PATH . '/tools/' . $m . '/meta.php') + ['module' => $m]);
            foreach ($alanlar as $alan => $onceki) {
                $yeni = (string) ($kod[$alan] ?? '');
                if ($yeni === '' || $ozet($row[$alan]) === $ozet($yeni)) {
                    continue;
                }
                if ($ozet($row[$alan]) !== $onceki) {
                    $not('/araclar/' . $s . ' ' . $alan . ' alanı panelden değiştirilmiş; /araclar/' . $slug . ' bağlantısını ve yeni metni elle ekleyin (Kod ile eşitle)');
                    continue;
                }
                $db->update('tools', [$alan => $yeni, 'updated_at' => $now, 'content_updated_at' => $now], 'id = :id', ['id' => $row['id']]);
                $db->delete('code_sync', 'tool_slug = ? AND field = ?', [$s, $alan]);
                $db->insert('code_sync', ['tool_slug' => $s, 'field' => $alan, 'hash' => $ozet($yeni), 'synced_at' => $now]);
            }
        }

        $rehber = 'bilanco-esasina-gecis-2027';
        $yeni = (string) ((require $icerik . 'rehberler.php')[$rehber][1] ?? '');
        $row = $db->fetch("SELECT id, content FROM pages WHERE slug = ? AND section = 'rehber'", [$rehber]);
        if ($row && $yeni !== '' && $ozet($row['content']) !== $ozet($yeni)) {
            if ($ozet($row['content']) === '4bc42524e3009816451ae9d86fd35d618bd6828ce94cb54be03fc77a25d1560b') {
                $db->update('pages', ['content' => $yeni, 'updated_at' => $now], 'id = :id', ['id' => $row['id']]);
            } else {
                $not('/rehber/' . $rehber . ' içeriği panelden değiştirilmiş; /araclar/' . $slug . ' bağlantısını elle ekleyin');
            }
        }

        $row = $db->fetch('SELECT id, content FROM tool_categories WHERE slug = ?', ['ticari-hesaplamalar']);
        if ($row && !str_contains((string) $row['content'], '/araclar/' . $slug)) {
            $eski = '<li><strong>Ücret tarifeleri:</strong> noter ücreti, <a';
            if (substr_count((string) $row['content'], $eski) === 1) {
                $db->update('tool_categories', ['content' => str_replace($eski, '<li><strong>Ücret tarifeleri:</strong> noter ücreti, <a href="/araclar/' . $slug . '">defter tasdik ücreti</a>, <a', (string) $row['content']),
                    'updated_at' => $now], 'id = :id', ['id' => $row['id']]);
            } else {
                $not('/kategori/ticari-hesaplamalar içeriği panelden değiştirilmiş; /araclar/' . $slug . ' bağlantısını elle ekleyin');
            }
        }
        Tax::flush();
        Cache::clear();
    },
];
