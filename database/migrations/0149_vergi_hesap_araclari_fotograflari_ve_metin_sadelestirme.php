<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\CodeSync;
use App\Core\Database;
use App\Core\PageImages;

/*
 * Vergi hesap araçlarında (36 araç) sayfa fotoğrafları ve sadeleştirilmiş metin. İdempotent; SQLite ve MySQL uyumlu.
 *  1) media: sayfa fotoğraflarının kayıtları (başlık bandı, içerik figürleri, kapanış; App\Core\PageImages). Liste üretim betiğinin
 *     yazdığı database/content/sayfa-gorselleri.php'den okunur; yalnız eksik kayıt eklenir, panelde değiştirilmiş kayda dokunulmaz.
 *  2) İçerik: tekrar eden ve dolgu cümleleri çıkarılmış metin. Formül, oran/tutar, dayanak, SSS, örnek hesap, uyarılar ve son kontrol
 *     tarihleri aynen kalır. Yeni değer aracın meta.php dosyasından okunur. Alan yalnız önceki varsayılanı (sha256) ya da kodla son
 *     eşitlenen değeri (code_sync) taşıyorsa değişir; panelden yazılmış metne dokunulmaz ve audit_log'a tek not düşer.
 */
return [
    'description' => 'Vergi hesap araçlarında (36 araç) sayfa fotoğrafları ve sadeleştirilmiş metin',
    'up' => static function (Database $db): void {
        $now = Database::now();
        PageImages::seed($db);

        $atlanan = [];
        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        $sha = static fn (?string $s): string => hash('sha256', $norm($s));

        // slug => [modül, önceki varsayılan içeriğin özeti]
        $araclar = [
            'mtv-hesaplama' => ['mtv', 'b73b8ee8a9e1102a5096e1bd6c09de5def74e4ce05ae9c22b17906ffe9ba6129'],
            'stopaj-hesaplama' => ['stopaj', '3742cd3181e8f0fd1bda1e62f0c401876d2309b226606356503e9377c34f0277'],
            'iki-bilinmeyenli-kdv-matrah-hesaplama' => ['kdvmatrah', '8466606bbe5ccf3c0b829bc5e821a2efa2a4473e4e208d2b273ad93f624ba5d1'],
            'kdv-beyannamesi-hesaplama' => ['kdvbeyan', '72dda6452d0cfdf09c9f30298a277f0bc9428c4393954ae81b285941eb715722'],
            'toplu-kdv-hesaplama' => ['toplukdv', '5cb60b1c37b3b77e2a6457c1cfb5730f38e25dda5baa49328999d015770c1aba'],
            'kdv2-sorumlu-sifatiyla-hesaplama' => ['kdv2', '52012783b5745d3e17feb92d1629f2f72c49c67cac2afe4d28c26c4805cd4fde'],
            'kdv-tevkifat-hesaplama' => ['kdvtevkifat', '4c4f15ee62f45ef38243ae37cc24ae5cfe40bb26652b9610ff164050121eaec2'],
            'tevkifat-kodu-bul' => ['tevkifatkodu', '79c68386b69feac18f1a831d4aa8f06a0648ffb593cb9918cc49fff340bb6555'],
            'asgari-kurumlar-vergisi-hesaplama' => ['asgarikv', '509b79548178147db3c1ed0ee1c673cb54f210ce3c9603fed5283a77051306f9'],
            'gelir-vergisi-hesaplama' => ['gelirvergisi', '6d002f18ca951db92f815d817b02b52ba33680ac6b02592dad9a8472ab422a07'],
            'gelir-vergisi-dilimleri' => ['gvdilimleri', '1920e01d98fd29e68c1507e8b608a6ea61d33ace3f933e835a7b2808b4041416'],
            'serbest-meslek-makbuzu-hesaplama' => ['smm', 'c838900d37e9577babd6274528717eb75bb5384b645fd255afe9964cfd477d64'],
            'kira-stopaji-hesaplama' => ['kirastopaji', '8ab3ae81e69054733279d5b8c4eb12d6f5a527a3a2b667742881958a92853522'],
            'kira-geliri-vergisi-hesaplama' => ['kirageliri', '8ce6392c70bae303c326c664a4eafce32f94468228f2cc0709afb650fbb76087'],
            'kurumlar-vergisi-hesaplama' => ['kurumlarvergisi', '607f352c28885c0cb89c1ea1af20e2b80e084654a4bbbead82c03f3c8c365668'],
            'gecici-vergi-hesaplama' => ['gecicivergi', '27f0f6b9cc4dd008af7c89e5c0b639ddfc00eade3d5e5f60370648eb72c3d29f'],
            'damga-vergisi-hesaplama' => ['damga', 'c7124ef8feada53f9405386a59d32eab21962b3b111c588e2cf5bec5e82fc3cc'],
            'emlak-vergisi-hesaplama' => ['emlak', 'a7b57a2bd73f61cc43e85c938b9fe5953e7e5a45987160a34bf1e6fc3611ae4a'],
            'degerli-konut-vergisi-hesaplama' => ['degerlikonut', '44ccd0bedf84613c7c95703d45619727d26cc625dc4621dddb2f7158c408a548'],
            'deger-artis-kazanci-hesaplama' => ['degerartis', '3c8abec1c181c82286379923d9e286d237b4de911228d48a8d1a542272528b8e'],
            'tapu-harci-hesaplama' => ['tapuharci', 'a3be5e00d477419fbee9271ce3623f94daaf3cd73e93a70f08ecb7c21bc4a24c'],
            'harc-hesaplama' => ['harc', '1a26c1325870f783ac5a3760fb4bd36a72ec0f0bbf6cf37384e8f7fb42f9c335'],
            'veraset-ve-intikal-vergisi-hesaplama' => ['veraset', 'a3aedc841aa20528286b8b353082bd86913b16a36ab7c6758b58af6f5167297f'],
            'vergi-cezasi-hesaplama' => ['vergicezasi', '03f4c8902b414c43f038e63ce0eb04a3ff0fa8bd95b5f4b6dce6538a5e5f77b3'],
            'otv-hesaplama' => ['otv', '402d3dd210d6f19ec18e89914f43feea547aed4e59c7c270b8997d0032fd66e3'],
            'defter-tutma-usulu-tespiti' => ['defterusulu', 'cbd3e11e9f1c060b3aee15705d956dbad94c0debb8e2ac6b03c92eaa4b5d1b0d'],
            'gumruk-vergisi-hesaplama' => ['gumruk', '80681bf474a49d75574fdf696700f65d49779150fc51d7669e525c00697c8788'],
            'esnaf-muafiyeti-kontrol' => ['esnafmuaf', '19b64ca2c2d94b382284dbb18deeb7baf537f9f8ce8335d4d6b7209a421c3104'],
            'kambiyo-vergisi-hesaplama' => ['kambiyo', '26b83e64ac3ade1adc14661262cbc5739756deca235531f93b4369c0cff63911'],
            'konaklama-vergisi-hesaplama' => ['konaklama', '734d0d201de2571ffd572878feaeb77ea3dd44bb3ead5728f99d688e30a4dca5'],
            'e-tebligat-sure-hesaplama' => ['etebligat', '5167e9f50e8d5bac453d0abcb3e258f9646e2270ebbabc2a56009dc4c9fce061'],
            'sahis-limited-karsilastirma' => ['sahislimited', '10105010d87df05d92f85ce46fe7d6b18368608e26f51846417f5ec61d9c57cb'],
            'kar-dagitimi-hesaplama' => ['kardagitimi', 'a0476e47e7197faea8fca80c3b2253ca571bf3df48635b437ad59b8374f929ab'],
            'binek-oto-gider-kisitlamasi-hesaplama' => ['binekoto', 'ec813d1075d918cb8c97ec4322599e4db08f0829480b010b56b1d2879730b473'],
            'engellilik-indirimi-hesaplama' => ['engelli', 'da0336ada2a7469b5961fe341c2b86d2ba8c61c896b4f4eed8b6d21e484f6f8a'],
            'ucret-geliri-beyan-kontrolu' => ['ucretbeyan', '850f30a5d8be998c0f020df24626e55c3644bfdd73040011a0d7b50706caf738'],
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
            $detay = mb_substr('0149: panelden değiştirildiği için sadeleştirilmiş metin uygulanmadı: ' . implode(', ', $atlanan)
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
