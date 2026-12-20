<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\CodeSync;
use App\Core\Database;
use App\Core\PageImages;

/*
 * Faiz, gecikme, kredi ve ticari hesap araçlarında (34 araç) sayfa fotoğrafları ve sadeleştirilmiş metin. İdempotent; SQLite ve MySQL uyumlu.
 *  1) media: sayfa fotoğraflarının kayıtları (başlık bandı, içerik figürleri, kapanış; App\Core\PageImages). Liste üretim betiğinin
 *     yazdığı database/content/sayfa-gorselleri.php'den okunur; yalnız eksik kayıt eklenir, panelde değiştirilmiş kayda dokunulmaz.
 *  2) İçerik: tekrar eden ve dolgu cümleleri çıkarılmış metin. Formül, oran/tutar, dayanak, SSS, örnek hesap, uyarılar ve son kontrol
 *     tarihleri aynen kalır. Yeni değer aracın meta.php dosyasından okunur. Alan yalnız önceki varsayılanı (sha256) ya da kodla son
 *     eşitlenen değeri (code_sync) taşıyorsa değişir; panelden yazılmış metne dokunulmaz ve audit_log'a tek not düşer.
 */
return [
    'description' => 'Faiz, gecikme, kredi ve ticari hesap araçlarında (34 araç) sayfa fotoğrafları ve sadeleştirilmiş metin',
    'up' => static function (Database $db): void {
        $now = Database::now();
        PageImages::seed($db);

        $atlanan = [];
        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        $sha = static fn (?string $s): string => hash('sha256', $norm($s));

        // slug => [modül, önceki varsayılan içeriğin özeti]
        $araclar = [
            'sgk-borcu-taksitlendirme-hesaplama' => ['sgktecil', 'd5f32cf92ee55943c89a2ffb553c7947b438d22b71878981e095eef459f63314'],
            'yasal-faiz-hesaplama' => ['yasalfaiz', 'ba53cae6a0ed382462b6dc150c01483b57498b378f42e71066081341f370e97f'],
            'mevduat-faizi-hesaplama' => ['mevduat', '310fbd2e7a33b7a3a624d50dbea887d06cff08cc29d5f94dc54475ba07ff8aaa'],
            'yapilandirma-hesaplama' => ['yapilandirma', '9feb593e3ad169133cbf8efe984b76f6130d29112fbd4ca0ba205f88aa6709fc'],
            'kredi-hesaplama' => ['kredi', '91a432b6d94d9e3ded76fbdf2f0b72bca146e0e1904a19bdffa2688d47417869'],
            'tecil-faizi-hesaplama' => ['vergitecil', '22be493667e94cabd81728b260c02b1c751d069ebdc118704fcc2bc33303f9d5'],
            'kredi-erken-kapama-hesaplama' => ['erkenkapama', 'efee8dfe991663e3ea43631b011f3402b0cdd1c59a5516c575721bdeb265b45b'],
            'menkul-kiymet-getiri-hesaplama' => ['menkulkiymet', '42f0cdd21c73cbb5f93fb1b54caba7fb587357d556a9e4f5694e102670eec642'],
            'kredi-karti-gecikme-faizi-hesaplama' => ['kredikarti', '42a5e9494296c41294c36d3da9366cf57cbf932946dfc588f7b49b42e70988fe'],
            'leasing-kredi-karsilastirma' => ['leasing', 'ebc62874a398607a4701de32abc36d12b6f463a855e5d5b691a6d230d14bdc67'],
            'adat-hesaplama' => ['adat', '9f3e707886d7b47fe495348f1b636ca88cd7c3a727460f2bae4e0f4b5ab3431e'],
            'faiz-hesaplama' => ['faiz', '25ee5fda4b4e134b36f61a895cd342ba7c824002b3e9a9242947daa4e7e87d8e'],
            'pismanlik-zammi-hesaplama' => ['pismanlik', 'e110aa175025ab9900deed7aa7f080b17af781394c82c9e1f23258d23e57740b'],
            'kar-marji-hesaplama' => ['karmarji', 'fcea1640bb7a6de61a42ba1d765623e34345f894b34deaf707bbfd99d517fa0f'],
            'kira-artis-orani-hesaplama' => ['kiraartis', '54460ca61d3ea479ff4ae549eaed6203878d6b893179654d644828bb5f43a82f'],
            'doviz-cevirici' => ['dovizcevirici', '279ad6e7f2430407608f8cd3663a3b303cc41ab02f516fb6391911708bea7d49'],
            'is-gunu-hesaplama' => ['isgunu', '6d5d85a098a1e27e07dcd19bba204e8dd93d8a65149241041f98d21f4b8bde6a'],
            'gun-hesaplama' => ['gunfarki', '415c7bd4f79e5fa8e9c21675d744ee377aaaab292842dd3d53e853a4bb644506'],
            'zam-hesaplama' => ['zam', '69a1396ceefa55e2d2ba4572f8b495551c9ed4004d505e7cf12a106f19878e0d'],
            'ortalama-vade-hesaplama' => ['ortalamavade', 'aff89576af91b5375d5152050a409a97f2bd25bfaf36501041b3790452defb46'],
            'basabas-noktasi-hesaplama' => ['basabas', '6c6dca9c5a8d403341c3f576c210885835b9eb45a574419c756f11d4b82d3991'],
            'enflasyon-hesaplama' => ['enflasyon', '182ad25d7714d230a94fe5e9110e592632a934817fbed8a4388616467170b915'],
            'noter-ucreti-hesaplama' => ['noter', 'cebe7835e5435b0f6ad1a4d8051c201fd51b9dcc18b3ac8fb207cd34e86e1d0b'],
            'pazaryeri-kar-hesaplama' => ['pazaryeri', '27f111d344418ea64f3246ed80b8bfa84dbe4b7bb6ea475c0ac50497d5622c62'],
            'emlakci-komisyonu-hesaplama' => ['emlakci', 'e55c2e868f9416d7443341593fd76e6d08a29d0d07105693383a885c14c4ef84'],
            'sirket-kurulus-masrafi-hesaplama' => ['sirketkurulus', 'f73de08a1e0b6c11f067490e82f2ed619be930a5d38e2fad0d9e66ad224b36ed'],
            'sermaye-artirimi-hesaplama' => ['sermayeartirimi', '965eb702007f7aac1a1f27be38c6b60265556b9b8cae9761423f43f88a432236'],
            'desi-hesaplama' => ['desi', 'e39908d1939107fb29e3d8e88c90c31ea39f31e1305837745592d4311ed9d4ac'],
            'ymm-tasdik-ucreti-hesaplama' => ['ymmtasdik', '57fee7bc8f311358016509ae688d34d48dc7440cd4e25b44c7188df756e904a0'],
            'net-bugunku-deger-hesaplama' => ['nbd', '41287c4631452ad8659473131ce65eb739a2dc84a2e2fc78947b383aaed0d2db'],
            'smmm-ucret-tarifesi-hesaplama' => ['smmmucret', '4a8ff0c1c07f66fa922210d0c6de98c44c79f4ddc19b35ad5875e5966f271078'],
            'vade-farki-hesaplama' => ['vadefarki', 'fa26ee3d41b2e18eed1bdc58dde32833e60023f5f2a0f6653d94f3db64cfff0c'],
            'yuzde-hesaplama' => ['yuzde', 'fe37a04efe2db5b51a5466899821141143124eb2d6e199d974fc1448ed6f87f9'],
            'iskonto-hesaplama' => ['iskonto', '2e8d6533c7ffa51b8c4f67dffcf3b78c0168086838d138acce5d81b8b1105e7b'],
        ];
        foreach ($araclar as $slug => [$modul, $eski]) {
            $f = ROOT_PATH . '/app/tools/' . $modul . '/meta.php';
            $row = $db->fetch('SELECT id, content FROM tools WHERE slug = ?', [$slug]);
            if (!$row || !is_file($f)) {
                continue;
            }
            $yeni = (string) (CodeSync::codeValues(((array) require $f) + ['module' => $modul])['content'] ?? '');
            $mevcut = (string) $row['content'];
            if ($yeni === '' || $norm($mevcut) === $norm($yeni)) {
                continue;
            }
            $eslenen = $db->value('SELECT hash FROM code_sync WHERE tool_slug = ? AND field = ?', [$slug, 'content']);
            if ($sha($mevcut) !== $eski && !(is_string($eslenen) && $eslenen === $sha($mevcut))) {
                $atlanan[] = $slug;
                continue;
            }
            $db->update('tools', ['content' => $yeni, 'updated_at' => $now], 'id = :id', ['id' => $row['id']]);
            $db->delete('code_sync', 'tool_slug = ? AND field = ?', [$slug, 'content']);
            $db->insert('code_sync', ['tool_slug' => $slug, 'field' => 'content', 'hash' => $sha($yeni), 'synced_at' => $now]);
        }

        if ($atlanan) {
            $detay = mb_substr('0147: panelden değiştirildiği için sadeleştirilmiş metin uygulanmadı: ' . implode(', ', $atlanan)
                . '. Önerilen metin aracın meta.php dosyasında (Kod ile eşitle).', 0, 500);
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
