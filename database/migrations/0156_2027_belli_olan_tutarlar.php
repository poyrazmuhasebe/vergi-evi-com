<?php
declare(strict_types=1);

use App\Core\Asistan\Tohum;
use App\Core\Asistan\Veri;
use App\Core\Cache;
use App\Core\CodeSync;
use App\Core\Database;
use App\Core\Guncelleme\NotDeposu;
use App\Core\Tax;

/*
 * 2027'de belli olan tutarlar: araç, oran ve rehber metinleri, kart değerleri, yardım penceresi ve 2027-01-01 taslak dönemi.
 * İdempotent; SQLite ve MySQL uyumlu.
 *  1) Metinler: araç alanı, oran ve rehber sayfası, kart değeri ve yardım penceresi mesajı YALNIZ önceki varsayılanı (araçta kodla son
 *     eşitlenen değeri de) taşıyorsa güncellenir. Panelden yazılmış metne dokunulmaz, audit_log'a tek not düşer.
 *     Reeskont ve yasal faiz (%36,75; RG 17.12.2026/33463), kredi kartı dilim sınırları (TCMB 2026/14, RG 18.12.2026/33464) ve YN ÖKC
 *     e-Belge çıktısı (VUK 600, RG 16.12.2026/33462) yalnız metindir; oran tarihçesi parametrelerine satır eklenmez.
 *  2) Taslak dönem: asgari_ucret_brut ve noter_ucret_tarifesi taslak olarak eklenir (o tarihte satır varsa dokunulmaz). İmalattaki 5 puan
 *     31.12.2027'ye uzatıldığı için (12145 sayılı Cumhurbaşkanı Kararı, RG 24.12.2026/33470) sgk_tesvik_imalat satırı yalnız hâlâ
 *     taslak ve değeri 2 ise silinir. Dönem yayındaysa hiçbir satır eklenmez, not düşer. Hiçbir değer yayına alınmaz.
 *  3) sgk_tesvik_imalat parametre notu ve açık duran uzatma kararı hatırlatması.
 */
return [
    'description' => '2027\'de belli olan tutarlar: araç, oran ve rehber metinleri, 2027 taslak döneminde asgari ücret ve noter ücretleri',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $norm = static fn (?string $t): string => rtrim(str_replace("\r\n", "\n", (string) $t));
        $sha = static fn (?string $t): string => hash('sha256', $norm($t));
        $not = static function (string $detay) use ($db, $now): void {
            $detay = mb_substr($detay, 0, 500);
            if (!$db->fetch("SELECT id FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail = ?", [$detay])) {
                $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => $detay, 'ip' => '', 'created_at' => $now]);
            }
        };
        $icerik = dirname(__DIR__) . '/content/';

        // 1a) Araçlar: slug => [modül, [alan => önceki varsayılanın özeti]]
        $araclar = [
            'asgari-ucret-hesaplama' => ['asgariucret', ['content' => 'c629581da97797bfc1c4c0825d53112242d101a82abb8cbc2ba1e63b8f55aed0', 'faq_json' => '7f6ba5966d096e822b1037867b9868f1bce303589cc8dc6e11e3e68d72902f46']],
            'bag-kur-primi-hesaplama' => ['bagkurprimi', ['content' => '1f20c39136a04af9b9bca8b5c3259a3f10150cead687e1b1549f69362a9c74ef', 'faq_json' => 'f469ad57f0637b49a5a01f5ddc9cd55e51ab36b0b3f3f19c8ec4316397397df1']],
            'bes-devlet-katkisi-hesaplama' => ['besdevlet', ['content' => '4875445fb7f0b0d284f09402c1aed9fa546df49b11ccc2b0752638a932da252c', 'faq_json' => 'b925132106fb90e7070dad550864b16887db07c59f8a062d40f8ec3657c60c50']],
            'borclanma-hesaplama' => ['borclanma', ['content' => '27224d264de866db7814fe67ca719edf94ce9f0327199a3dd4b4415188112055']],
            'damga-vergisi-hesaplama' => ['damga', ['content' => '5a54d8ff64e87f10b5b6d2dbfd767a3b289aec352315c82b9db41a0cbcdd9d5d']],
            'dogum-izni-hesaplama' => ['dogumizni', ['content' => 'b135c866c87184f793fe05c8d7671b7cfc9671c4e0c9f114ef35802aa477a267', 'faq_json' => '629cb7ac70d0fbf3c8662b4071b7797a5f021751cd4663baf678da8bde66e95e']],
            'engellilik-indirimi-hesaplama' => ['engelli', ['content' => '7d3a0d5b3746a2516c69f07bdc3784229cdfe833db59209a55b021083bf4d24b']],
            'esnaf-muafiyeti-kontrol' => ['esnafmuaf', ['content' => '68200271f0a7d7dd04416707bc9ac22d5e20ccac129444e5c2b7641f4dba12af', 'faq_json' => 'a2a8631b68c959cecd48a01e48bec9fb5353995326f03f67fc1ab1c49b4176ce']],
            'fazla-mesai-hesaplama' => ['fazlamesai', ['content' => '5b90c0f1e318296911dc67ad1af2757e09022745305b8eb0facf0fb22d510d8c']],
            'gss-primi-hesaplama' => ['gssprimi', ['content' => '4149654709519b597ec65e558931cbee731df762004049382213a65afe6ed328', 'faq_json' => '5cc6df6e321c00a40afcd693d40f5c43f8a4a0d7aebb5e98e3ee1c253f5bc640']],
            'huzur-hakki-hesaplama' => ['huzurhakki', ['content' => '80b3a28a5a9e61ec9f8f1558c04c93833bc846d83279213df375a05b2cc51c00']],
            'issizlik-maasi-hesaplama' => ['issizlik', ['content' => '1db056675e217f9cdbb33d278341e101eb3c838144d09ae2cd6c0fe8977be218', 'faq_json' => '660833130bd7c06f97a47f4215efb988cdfa05b7b32716d112764820fec76d88']],
            'isten-cikis-hesaplama' => ['istencikis', ['content' => 'f20a3c546056f8ed6c2e2608000941c1a455fb8387b9dca1d9c6e276545217a6', 'faq_json' => '29cb8b9c68763aa5529281e4c19a449b714b805e64f69c7fbd5c53b7edc1a7b9']],
            'isveren-maliyeti-hesaplama' => ['isverenmaliyeti', ['content' => '6de8520563dd7bba347e52185b860095467a4bc6db56b4c1da84e87c4868b73f']],
            'kisa-calisma-odenegi-hesaplama' => ['kisacalisma', ['content' => '739d871642c09e8e8cfc4ac75fad9886431436dfe7a20c3ce0c7f02faaf79728', 'faq_json' => '93c347f4c51113d23c6b174b1f2811965bf684c1b144a976f3fd2787bd40e1d4']],
            'maas-hesaplama' => ['maas', ['content' => '8f1998e98a3e4d66c5bdb353064028d2cd4fd0f329c7544df5c50ede0e07eaaf']],
            'netten-brute-maas-hesaplama' => ['nettenbrute', ['content' => '5e8ea8550cedea60439cef15669acbf1abea04bb41f830c6c7dd555c111e09bb', 'faq_json' => 'bad2cb7710ed50d2b7dc2015cb09adba4296afaccb3c887ad55c3aef95ca0767']],
            'noter-ucreti-hesaplama' => ['noter', ['content' => '6373bb69f860499338fe407111cd553f7c98a832351593a0eb42e33d531c301d', 'faq_json' => '32df6c2142402b0ad91d15fa310921a3bac56492929d1f6b9391590b6ca33eba']],
            'rapor-parasi-hesaplama' => ['raporparasi', ['content' => 'a7d320014a3f1fa255bf2e9700ba281b54d80fa7d38109df6408f1dde3d5789a', 'faq_json' => '0a228bb139c75368821544539d2984405105624a9978009e50603d5e2fe49a7a']],
            'saatlik-ucret-hesaplama' => ['saatlikucret', ['content' => '9f5ec18c98eea38ae9fc83781405a3c701bede89536fe562c03b76b68bc8e223', 'faq_json' => '9b20df11ca753ea6322a5e052b2e1812407e6e5ccf925586511eb7d949bf0551']],
            'sgk-primi-hesaplama' => ['sgkprimi', ['content' => '6ed3d8fe11184e7a3eaa28e7dc3ce9f7fc4b749a00acf4abbc1706999708a279', 'faq_json' => '269fc1c421fda6f4be675ff4f0cd824e7566db19e2b407d7e763d38be1f9d798']],
            'sgk-tesvik-hesaplama' => ['sgktesvik', ['content' => 'af8e40875cb813e6f4534a9c64c1f707e78f1842d26de0d73764e65ad38cbaed', 'faq_json' => '428b6e7758bbb46923d6c133c3c147416758a0c2427c66ed8902cbaeb7c2f7da']],
            'kredi-karti-gecikme-faizi-hesaplama' => ['kredikarti', ['content' => '383c6aa02bbd89dc37f5923599100986888986cd2c0d6a495147d37651b55cd9']],
            'reeskont-hesaplama' => ['reeskont', ['content' => '8ff48f820f5ebc456cfcc3bbd7563aabfc4e849f92999f962ae03760a84098f7']],
            'yasal-faiz-hesaplama' => ['yasalfaiz', ['content' => 'ff57d0ca107c41e8dda0e1b3b82abee2e0f5da86987e74153f085f7c9da2bb57', 'faq_json' => 'f25c72ea3fb17f62400544558802c7e0861a0943a17fa421940c44ded4b07098']],
            'sirket-kurulus-masrafi-hesaplama' => ['sirketkurulus', ['content' => 'c7171a4bb9b37361bee38decbd7181a6bbc204c1361df0ce26dfb5dcd788646a', 'faq_json' => 'd4ffdbdd46323d8a3e3eaf93a9315a29fe7fb755381358e820dba57c86f4f42d']],
            'resmi-tatil-mesaisi-hesaplama' => ['tatilmesai', ['content' => '2482d08fbadced845df93c0195e4cc56e77d696d81a88e57dbd06fa6ced9edcf', 'faq_json' => '8039104df1b878a883b75b3a5c81f66575f0a205e58b391ee62b65d97011db32']],
        ];
        $atlanan = [];
        foreach ($araclar as $slug => [$modul, $alanlar]) {
            $f = ROOT_PATH . '/app/tools/' . $modul . '/meta.php';
            $row = $db->fetch('SELECT id, content, faq_json FROM tools WHERE slug = ?', [$slug]);
            if (!$row || !is_file($f)) {
                continue;
            }
            $kod = CodeSync::codeValues(((array) require $f) + ['module' => $modul]);
            foreach ($alanlar as $alan => $onceki) {
                $yeni = (string) ($kod[$alan] ?? '');
                $ozet = $sha($row[$alan]);
                if ($yeni === '' || $ozet === $sha($yeni)) {
                    continue;
                }
                if ($ozet !== $onceki && $db->value('SELECT hash FROM code_sync WHERE tool_slug = ? AND field = ?', [$slug, $alan]) !== $ozet) {
                    $atlanan[] = $slug . ' (' . $alan . ')';
                    continue;
                }
                $db->update('tools', [$alan => $yeni, 'updated_at' => $now], 'id = :id', ['id' => $row['id']]);
                $db->delete('code_sync', 'tool_slug = ? AND field = ?', [$slug, $alan]);
                $db->insert('code_sync', ['tool_slug' => $slug, 'field' => $alan, 'hash' => $sha($yeni), 'synced_at' => $now]);
            }
        }
        if ($atlanan) {
            $not('0156: panelden değiştirilmiş araç metinleri güncellenmedi; 2027 tutarlarını elle ekleyin (Kod ile eşitle): ' . implode(', ', $atlanan));
        }

        // 1b) Oran ve rehber sayfaları: [bölüm, slug, önceki varsayılan içeriklerin özetleri]
        $dosyalar = ['oranlar' => require $icerik . 'oranlar.php', 'rehber' => require $icerik . 'rehberler.php'];
        foreach ([
            ['oranlar', 'asgari-ucret', ['bfa5c774a5cbdfa954b3fb9c19b073366422cb37100ffe3ba202a189eb9e8717',
                '8a26387e1cc2b3bd8f4324e46320e31ccb6ce80f58848b86d8ec12af3a5ea9df']],
            ['oranlar', 'sgk-taban-tavan', ['6a241940c6c0399bfa68f8805dcd8881fcde06298af63d5e78a5640f8de93a92']],
            ['oranlar', 'zam-ve-oran-tablosu', ['ef4f7c7d87cbd6acd09f8a59c13d253baf17213b4459d6b92e2c66bfac15cd54']],
            ['oranlar', 'yasal-faiz-orani', ['cb2705a820ae1a6bcc8084b96bb0d2cc16a0e31c1e2afd6d1c3d7f626850a98d']],
            ['oranlar', 'kredi-karti-azami-faiz-oranlari', ['ee2e94885c39ad1422c49317e934f3f8c5c02834ec93d4b6d86b2198123d80ed']],
            ['rehber', 'bilgi-fisi-kalkiyor-2027', ['e9661b93e02e122ad431088a30e972b7297e50cf354670370f684f2c035148f9']],
            ['rehber', 'sahis-sirketi-nasil-kurulur', ['ca850c896a57105d07b501aecde14dc5fe15e0bc05ef507d254a6ef4dc2e1607']],
            ['rehber', 'limited-sirket-nasil-kurulur', ['070abfef44a1028f6182f1d862e01a3b836b261488803410070c0f11149bf1de']],
            ['rehber', 'asgari-ucret-2027-degisen-tutarlar', ['2a3b8ea9b63fd3da9cde1cec2df4c9f43d67455a9a8da9cd7c7f217c4fc0671f',
                '910f9783b1ebf9dce3711f40a26452c551cf2184714a596fc35864cd57a93b87']],
        ] as [$bolum, $slug, $onceki]) {
            $yeni = (string) ($dosyalar[$bolum][$slug][1] ?? '');
            $row = $db->fetch('SELECT id, content FROM pages WHERE slug = ? AND section = ?', [$slug, $bolum]);
            if (!$row || $yeni === '' || $sha($row['content']) === $sha($yeni)) {
                continue;
            }
            if (in_array($sha($row['content']), $onceki, true)) {
                $db->update('pages', ['content' => $yeni, 'updated_at' => $now], 'id = :id', ['id' => $row['id']]);
            } else {
                $not('0156: /' . $bolum . '/' . $slug . ' içeriği panelden değiştirilmiş; 2027 tutarlarını elle ekleyin');
            }
        }

        // 1c) Oran kartları: önceki varsayılan şablon → açıklanan yeni yıl tutarını da yazan şablon
        $kart = (array) ((require $icerik . 'kart-degerleri.php')['kart'] ?? []);
        foreach ([
            'asgari-ucret' => 'Asgari ücret (brüt) | {{asgari:brut}} TL | net {{asgari:net}} TL',
            'sgk-taban-tavan' => 'SGK prim tavanı | {{sgk:tavan}} TL | aylık; taban {{sgk:taban}} TL',
        ] as $slug => $eski) {
            if (isset($kart[$slug])) {
                $db->query("UPDATE pages SET card_value = ?, updated_at = ? WHERE slug = ? AND section = 'oranlar' AND card_value = ?", [$kart[$slug], $now, $slug, $eski]);
            }
        }

        // 1d) Yardım penceresi: iki düğümün mesajları
        $veri = Tohum::oku();
        if ($veri !== null) {
            $dugumler = Tohum::duzenle($veri)['dugumler'];
            foreach ([
                'asgari_ucret' => ['Bugün yürürlükteki asgari ücret brüt {{asgari:brut}} TL, net {{asgari:net}} TL (bekâr, teşviksiz).',
                    'Asgari ücret şu an brüt {{asgari:brut}} TL; çalışanın eline geçen tutar {{asgari:net}} TL.'],
                'sgk_taban_tavan' => ['Prime esas kazancın alt sınırı {{sgk:taban}} TL, üst sınırı {{sgk:tavan}} TL.',
                    'SGK tabanı bugün {{sgk:taban}} TL, tavanı {{sgk:tavan}} TL. Tavanı aşan ücret kısmından prim kesilmez.'],
            ] as $anahtar => $eski) {
                if (isset($dugumler[$anahtar])) {
                    $db->query('UPDATE asistan_dugum SET mesajlar = ?, updated_at = ? WHERE anahtar = ? AND mesajlar = ?',
                        [Tohum::json($dugumler[$anahtar]['mesajlar']), $now, $anahtar, Tohum::json($eski)]);
                }
            }
        }

        // 2) 2027-01-01 taslak dönemi
        $tarih = '2027-01-01';
        $imalat = $db->fetch('SELECT svalue, status FROM param_values WHERE skey = ? AND valid_from = ?', ['sgk_tesvik_imalat', $tarih]);
        if ($imalat && (float) $imalat['svalue'] === 2.0) {
            if ($imalat['status'] === 'taslak') {
                $db->delete('param_values', 'skey = ? AND valid_from = ? AND status = ?', ['sgk_tesvik_imalat', $tarih, 'taslak']);
            } else {
                $not('0156: 2027 döneminde sgk_tesvik_imalat = 2 yayında; imalattaki 5 puan 31.12.2027\'ye uzatıldı (12145 sayılı Cumhurbaşkanı Kararı), değeri Parametre dönemleri ekranında düzeltin');
            }
        }
        $satirlar = array_values(array_filter((array) require $icerik . 'param-donemleri.php', static fn (array $p): bool => $p[1] === $tarih));
        $durum = $db->value('SELECT status FROM param_values WHERE skey = ? AND valid_from = ?', ['parametre_yili', $tarih]);
        $eksik = [];
        foreach ($satirlar as $p) {
            if ($p[0] === 'parametre_yili') {
                // Dönem notu yalnız önceki varsayılansa değişir
                $db->query('UPDATE param_values SET note = ?, updated_at = ? WHERE skey = ? AND valid_from = ? AND status = ? AND note = ?', [$p[4], $now, $p[0], $tarih, 'taslak',
                    '2027 dönemi. İmalat teşviki 2 puan: 5510 geç. md. 108 (uzatma kararı yoksa yayına alınır). Emlak: 1319 geç. md. 23 sınırı 2027\'de yok.']);
            } elseif (in_array($p[0], ['asgari_ucret_brut', 'noter_ucret_tarifesi'], true)
                && !$db->value('SELECT 1 FROM param_values WHERE skey = ? AND valid_from = ?', [$p[0], $tarih])) {
                if ($durum === 'taslak') {
                    $db->insert('param_values', ['skey' => $p[0], 'valid_from' => $tarih, 'svalue' => $p[2], 'status' => 'taslak',
                        'note' => mb_substr($p[4], 0, 255), 'updated_at' => $now]);
                } else {
                    $eksik[] = $p[0];
                }
            }
        }
        if ($eksik) {
            $not('0156: 2027-01-01 dönemi taslak olmadığı için eklenmeyen değerler (Parametre dönemleri ekranında gözden geçirin): ' . implode(', ', $eksik));
        }

        // 3) Parametre notu ve kapanan hatırlatma
        $db->query('UPDATE settings SET label = ? WHERE skey = ? AND label = ?', [
            'Hazine teşviki — imalat sektörü (puan; 5510 md. 81/1-ı ve geçici md. 108: 5 puan 31.12.2027\'ye kadar, 12145 sayılı Cumhurbaşkanı Kararı; 2028 döneminde imalat dışı puanını girin)',
            'sgk_tesvik_imalat',
            'Hazine teşviki — imalat sektörü (puan; 5510 md. 81/1-ı ve geçici md. 108: 5 puan 31.12.2026\'ya kadar; 2027 Cumhurbaşkanı uzatma kararına bağlı — uzatılmazsa 2027 döneminde imalat dışı puanını girin)',
        ]);
        if (NotDeposu::tabloHazir($db)) {
            $db->query("UPDATE guncelleme_not SET durum = 'kapatildi', okunma = ? WHERE durum = 'acik' AND tur = 'hatirlatma' AND baslik = ?",
                [$now, 'Hatırlatma: imalat Hazine teşviki 5 puanı (5510 geçici md. 108) 31.12.2026\'da bitiyor — 2027 uzatma kararını izleyin']);
        }
        Tax::flush();
        Veri::gecersiz();
        Cache::clear();
    },
];
