<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\CodeSync;
use App\Core\Database;
use App\Core\PageImages;

/*
 * Bordro, SGK, tazminat ve izin hesap araçlarında (30 araç) sayfa fotoğrafları ve sadeleştirilmiş metin. İdempotent; SQLite ve MySQL uyumlu.
 *  1) media: sayfa fotoğraflarının kayıtları (başlık bandı, içerik figürleri, kapanış; App\Core\PageImages). Liste üretim betiğinin
 *     yazdığı database/content/sayfa-gorselleri.php'den okunur; yalnız eksik kayıt eklenir, panelde değiştirilmiş kayda dokunulmaz.
 *  2) İçerik: tekrar eden ve dolgu cümleleri çıkarılmış metin. Formül, oran/tutar, dayanak, SSS, örnek hesap, uyarılar ve son kontrol
 *     tarihleri aynen kalır. Yeni değer aracın meta.php dosyasından okunur. Alan yalnız önceki varsayılanı (sha256) ya da kodla son
 *     eşitlenen değeri (code_sync) taşıyorsa değişir; panelden yazılmış metne dokunulmaz ve audit_log'a tek not düşer.
 */
return [
    'description' => 'Bordro, SGK, tazminat ve izin hesap araçlarında (30 araç) sayfa fotoğrafları ve sadeleştirilmiş metin',
    'up' => static function (Database $db): void {
        $now = Database::now();
        PageImages::seed($db);

        $atlanan = [];
        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        $sha = static fn (?string $s): string => hash('sha256', $norm($s));

        // slug => [modül, önceki varsayılan içeriğin özeti]
        $araclar = [
            'isten-cikis-hesaplama' => ['istencikis', '64b71c4b7c50a7eb64c90911c56906bc649b7314f370df36e0202efa70cd8c51'],
            'ihbar-tazminati-hesaplama' => ['ihbar', '2def46ae2c602a29f6e94a916aa1c1bee80bde6f5f75eb818465c41e896e056b'],
            'issizlik-maasi-hesaplama' => ['issizlik', '9297a77f49385f2f333be016387af7c3fc8de91699b1d6e9c94f05fb91d611b1'],
            'emekli-maasi-hesaplama' => ['emeklimaasi', '2257f7cdfe3474527e097f5777839bba2ce4d9f572fab0586fd55e56dbfdf52b'],
            'netten-brute-maas-hesaplama' => ['nettenbrute', '6445421261e94375751c3189737f70352b482d8f59d12bf912d1e93955f2ae2e'],
            'asgari-ucret-hesaplama' => ['asgariucret', '06d307f14a7466147304a5710ea9af6b9dc0dd73227d81dd6d5304052f855541'],
            'yillik-izin-hesaplama' => ['yillikizin', '2d83371e8a5f31c092e1daf042dd03e88cf19e172ab76c126510661f4381f7e4'],
            'fazla-mesai-hesaplama' => ['fazlamesai', '4515a9fcb562f63b2f0cdbcd59321aa8723083890c7ba341d79d00eb982e15d2'],
            'borclanma-hesaplama' => ['borclanma', 'd3649803d098230a05e04ecb3effaa2983026d6147344bd8165652bf56a47ab7'],
            'emeklilik-hesaplama' => ['emeklilik', 'ef4de8b80371d9883e1287b372f243b9ed50ebe6b0e0d3cf57f8f2e8e4916975'],
            'saatlik-ucret-hesaplama' => ['saatlikucret', 'd462f16997891b968d50ce33d2f666de8839893564ed3c974be5c314414172a0'],
            'sgk-tesvik-hesaplama' => ['sgktesvik', '21f0cf4df0d7d76ccb235f570f4c026b102b2d9db4e47df103153f0e2dcebc76'],
            'dogum-izni-hesaplama' => ['dogumizni', '3671da0ae4273e14a4716f973229b0a14c9325a3528f6e50069aed3f745b1f51'],
            'memur-maasi-hesaplama' => ['memurmaasi', 'e19d94d4ac7bdbcfed4863dafae2c8dbbb07258755741422deddecc061991da8'],
            'yemek-ve-yol-istisnasi-hesaplama' => ['yemekyol', '6e0a58b60be800d9b93980d88b93e42ce8fe0df95b0486c992c1239d66f779da'],
            'asgari-iscilik-hesaplama' => ['asgariiscilik', '474636284cd2d004c59b20ac75b6786d473f2d9dbe335d68f25eeab37a8c32ef'],
            'gss-primi-hesaplama' => ['gssprimi', 'a717aca50ee55498f810e51653b3abb788691321ab12a58d03c15d3580114c58'],
            'mazeret-izni-hesaplama' => ['mazeretizni', 'a9fd684c7f97c962e0d6c2fd688df48586e927124d7efc06a5813737f5ce6f2b'],
            'resmi-tatil-mesaisi-hesaplama' => ['tatilmesai', 'ffaed5c9b7eb3709139342248403516c021c6e9fd4d88aab8066e9cdbce20155'],
            'rapor-parasi-hesaplama' => ['raporparasi', 'ce38e3277cc5c86440cd3f1aad8f85a943e5970b619bc62c316935760404da1e'],
            'harcirah-hesaplama' => ['harcirah', 'ae70d7b766e1166e688ee6ffdaf89e95dde7fbb572e3bc0072885d4b10860993'],
            'isveren-maliyeti-hesaplama' => ['isverenmaliyeti', '9c9b79faa8b0e96497ff4b3e70455c3118c5e112b4f3e4475ead1f66f58460c5'],
            'kisa-calisma-odenegi-hesaplama' => ['kisacalisma', '4a8b746a8e7dedaeb83248a0e2db77653a5c6e6794f69b116cb024ea96660db6'],
            'huzur-hakki-hesaplama' => ['huzurhakki', '76b401f2c32d5127e2815539bdf1fdef2fc14d65aed1abb71fd8381680196f9d'],
            'sgk-primi-hesaplama' => ['sgkprimi', '147308ee469ef0a6cf395e41c4f1be139f0af07264e09c63f5d142c777dddf5f'],
            'sgk-isten-cikis-kodlari' => ['sgkcikis', '4d65d1ebd15362a836316983ea416c934e6bb1c338771f6e4bf4ee9de679d829'],
            'bag-kur-primi-hesaplama' => ['bagkurprimi', '60e460517e093b9192f9d96f213c0cd2a8c10a4dd362a2dd223b296e57a3580f'],
            'memur-maas-zammi-hesaplama' => ['memurzam', '3c08aa1f103af592e2511edb403afce9159e49ab30bcb63aa5e2b1f092cb5911'],
            'emekli-zammi-hesaplama' => ['emeklizam', '8bb76b97bf01e22d3c64c08aed534be59f0f509fba097f4a577387452045b7ab'],
            'bes-devlet-katkisi-hesaplama' => ['besdevlet', 'e30d06dc62883e7a81b73112b6d537dc1179f45c82aaaf98c5eb988dbc4545b0'],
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
            $detay = mb_substr('0148: panelden değiştirildiği için sadeleştirilmiş metin uygulanmadı: ' . implode(', ', $atlanan)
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
