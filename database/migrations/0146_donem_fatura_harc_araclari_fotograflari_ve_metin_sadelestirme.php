<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\CodeSync;
use App\Core\Database;
use App\Core\PageImages;

/*
 * Dönem sonu, fatura, doğrulama ve harç/vekalet araçlarında (26 araç) sayfa fotoğrafları ve sadeleştirilmiş metin. İdempotent; SQLite ve MySQL uyumlu.
 *  1) media: sayfa fotoğraflarının kayıtları (başlık bandı, içerik figürleri, kapanış; App\Core\PageImages). Liste üretim betiğinin
 *     yazdığı database/content/sayfa-gorselleri.php'den okunur; yalnız eksik kayıt eklenir, panelde değiştirilmiş kayda dokunulmaz.
 *  2) İçerik: tekrar eden ve dolgu cümleleri çıkarılmış metin. Formül, oran/tutar, dayanak, SSS, örnek hesap, uyarılar ve son kontrol
 *     tarihleri aynen kalır. Yeni değer aracın meta.php dosyasından okunur. Alan yalnız önceki varsayılanı (sha256) ya da kodla son
 *     eşitlenen değeri (code_sync) taşıyorsa değişir; panelden yazılmış metne dokunulmaz ve audit_log'a tek not düşer.
 */
return [
    'description' => 'Dönem sonu, fatura, doğrulama ve harç/vekalet araçlarında (26 araç) sayfa fotoğrafları ve sadeleştirilmiş metin',
    'up' => static function (Database $db): void {
        $now = Database::now();
        PageImages::seed($db);

        $atlanan = [];
        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        $sha = static fn (?string $s): string => hash('sha256', $norm($s));

        // slug => [modül, önceki varsayılan içeriğin özeti]
        $araclar = [
            'dava-harci-hesaplama' => ['davaharci', '48e17273ac3c5a06b6c81b08f431d3c85a74b854d3e4ad7a0dc722804db515af'],
            'vekalet-ucreti-hesaplama' => ['vekalet', '8edd00a14df4fd6227885835d00a1984c9a500f11e7de4ffe14731454e5fef55'],
            'icra-masrafi-hesaplama' => ['icramasrafi', 'd36252e460fc686561d54cc2ac4da9d980dc30fa28804c98a134a816f3605e9f'],
            'vkn-dogrulama' => ['vkn', '463b013c176932f9f467e8a5890732be4372a205c1baac9718ba6a3d0c5e6920'],
            'tckn-dogrulama' => ['tckn', '71851513cdf8bec3e3012c3653ecb48a2836b4ef455063d0c77f2ccc870803fd'],
            'iban-dogrulama' => ['iban', '3729f04558d76e76831b17cbb06c3038bca71495e4a0d0a2f7e56ac8b9b1ce7c'],
            'vergi-dairesi-kodlari' => ['vergidairesi', '7da77d206ffdeec644130baa1e01673f602c1dde64b50ba9502541141f6346a4'],
            'e-arsiv-fatura' => ['earsiv', 'df6df563fbcd3c3bb79de4893ff2f52e9bfef555e0664172c6738455d696e881'],
            'tutari-yaziya-cevirme' => ['yaziyla', '1f299b1399d3a246bbb69d5961cdf3d95a575d2d141318168a5e5ce5cbfb4a20'],
            'e-fatura-e-arsiv-zorunluluk-kontrolu' => ['efaturazorunluluk', 'b787075bf1b2c99abb9047e178379d4c74ede46ce92399eb19c1fca382b4c762'],
            'gider-pusulasi-hesaplama' => ['giderpusulasi', 'ae59473a894bb58ce2bf6bd1b8b3e3cf3f029dbf91432b111a390b3b6df8db5a'],
            'mustahsil-makbuzu-hesaplama' => ['mustahsil', '4f95b5ffbc59afc870a0fc995d86bd55d2316342a083cfa689b3f0213e04ea24'],
            'proforma-fatura' => ['proforma', '9e5d65aabf9986a8dbbdd1aa6a381a2b4e4d8c732b463aab8a759196f90325b7'],
            'fatura-iptal-suresi' => ['faturaiptal', '713ef446447ad92b23d4efcb5e74ac609adabe722782de0e08a71c952c9e8b95'],
            'amortisman-hesaplama' => ['amortisman', '98414a570d38835a82416305653d806e838a673a6f761e6290c5e9fe827b9638'],
            'doviz-degerleme-hesaplama' => ['dovizdegerleme', '5aa02e343bde1e872aacf840809a266c8ca419ae12e2756c42fb7ea151e41309'],
            'enflasyon-duzeltmesi-katsayisi' => ['enflasyonkatsayi', '3feb1c18515a353850e8a25c0a89f0c25ce30a9abb0e936c3ef97b0035763fd0'],
            'finansman-gider-kisitlamasi-hesaplama' => ['fgk', '7ce0e247f96b176e130610f0846c90a6a77084585695990bfaced8eaa20bb290'],
            'gecmis-yil-zarari-mahsubu' => ['gyzarar', '3d8c55fb999da4bc40368e3030daac20b71f823502a14a027e7f3fdc24cf533b'],
            'kidem-tazminati-karsiligi-hesaplama' => ['kidemkarsilik', '4d97dd11459b20513905968bbbb6b4ded0f4f490c5651ceb549b04819aaa111b'],
            'finansal-oran-analizi' => ['finansaloran', '741945eaac8a40e775639efc845294016ff628d5f8b51c2ddc7b1f19ee1484fd'],
            'stok-maliyeti-hesaplama' => ['stokmaliyet', '040955e74bdf2a638cb77abadc929e7086a8d168adbee122bd0930b3ad4f4463'],
            'pesin-gider-dagitimi-hesaplama' => ['pesingider', '883f658fb3a5b51994c822b02a84c27f0b0057d7b69502658df5cc5735f22531'],
            'kur-farki-hesaplama' => ['kurfarki', 'e74fb95e8e2af0ae4506b20265cd3f301e9d7a8aa22cb336ff33a8393907088b'],
            'reeskont-hesaplama' => ['reeskont', '800b0079380f9e6b9eafccc42afd17938c12add6a0f55e4cc181c05c2ee48c2e'],
            'yeniden-degerleme-hesaplama' => ['yenidendegerleme', '6c9e728f11fb9408fd897e82de8342de2107ed5b2477b082c6b8cdc9e706f1df'],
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
            $detay = mb_substr('0146: panelden değiştirildiği için sadeleştirilmiş metin uygulanmadı: ' . implode(', ', $atlanan)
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
