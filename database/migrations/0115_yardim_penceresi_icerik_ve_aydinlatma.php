<?php
declare(strict_types=1);

use App\Core\Asistan\Tohum;
use App\Core\Asistan\Veri;
use App\Core\Cache;
use App\Core\Database;

/*
 * Yardım penceresi içerik düzeltmeleri ve aydınlatma metinleri.
 *  - asistan_dugum / asistan_secenek / asistan_niyet: aşağıdaki düğüm ve niyetler, panelde değiştirilmemişse (önceki içerik
 *    dosyasındaki hâlin sha256 özeti eşitse) database/content/asistan.php'deki yeni hâliyle değiştirilir. "Uzmana WhatsApp'tan sor"
 *    seçenekleri "WhatsApp'tan yazın" olur (işleten için unvan izlenimi vermesin); düğümü panelde değiştirilmiş olsa da yalnız bu
 *    etiket eski değerine eşitse yeniden adlandırılır. Mevzuat ifadeleri (MTV tescil tarihi, SGK gecikme cezası, pişmanlıkta gecikme
 *    faizi, fatura düzenleme sınırı, kıdemde artık süre) ve yeni niyet söyleyişleri. Yeni düğümler (konu dışı, hukuki) ve niyetleri
 *    Tohum::uygula ile eklenir (yalnız eksikse).
 *  - KVKK Aydınlatma Metni ve Gizlilik Politikası: yardım penceresi satırı/paragrafı. Sayfa önceki varsayılan metni taşıyorsa
 *    bütünüyle yeni metin yazılır; panelden değiştirilmişse yalnız parçalar çapa ile eklenir, çapa yoksa audit_log'a not düşülür.
 * Değiştirilmiş kayda dokunulmaz. İdempotent.
 */
return [
    'description' => 'Yardım penceresi: içerik düzeltmeleri (WhatsApp etiketi, mevzuat ifadeleri, yeni niyetler) ve KVKK/Gizlilik metni',
    'up' => static function (Database $db): void {
        $now = Database::now();
        // Önceki içerik dosyasındaki hâlin özeti: sha256(json([mesajlar JSON, [[etiket, tur, hedef], …]])) / sha256(json([ifadeler, düğüm, öncelik]))
        $dugumOzet = [
            'anlasilamadi' => 'cabfad4a6beb3403822ace81636142db78a679b2088fcf1046047d832aae0355',
            'uzman' => 'ff96de35e6be3fd11e7ddc9b54d71037acf73818f7a2adf9f4a1f6d892ed5445',
            'maas_bordro' => '979dab015ec781f0ff52c38ac1d54485bda3942c124bce7402949689f56c549d',
            'isveren_maliyeti' => '437765beeddb4e7f190f5a2ecf209377964550e97e73c8bf5b7b197b23408c6e',
            'isten_ayrilis' => '4fd2505f4ddb92577601c4d0510676059d615240ebbcb0c81f5c32b8534fae22',
            'kidem' => 'fdbafe7dea1e5653eb10db04d88d289c7a00a67d7913e1ed45ce606d437db7e1',
            'ihbar' => '1453279fe348cdc130c193ca80a5f39624750f12f547d753b980573d52859548',
            'issizlik' => 'b9eb6886f3aef52820efb33f5aed22f05e4c68864264430fc9615b5da7cf0f2b',
            'isci_hak' => '4913b829365745b18197f2042c6087a212ba391e6b2ae7a984b94443a8296480',
            'kira' => '6fda03851d2980c4cdf2886618b3a36f4b1d32ac5bafa1ef6bb830a6dadf06eb',
            'kira_beyan' => '23aeb8e107e8245d49fa636b31d5df74d5e1a32e87da572b9216caa7a33aad19',
            'kdv' => '2fc9c02d9ae6c6284fb2c55b1a7364c42f19d6cf48c50df01ec8aa38f5a77935',
            'kdv_tevkifat' => '83d232753b6f565b0b4306d5b2a14be3cfdc2b897915a74f980584e5a28e7f5e',
            'kdv_beyan' => '7561eaa0a9db826c364fe292b4fe86916a3c40b42bbb21e32993352cc4b87c51',
            'gecikme_tecil' => '2554ae73cb5e83e3c7ab420404954fba966bdfb174cbf0efb528ab6a3575fb59',
            'gecikme_zammi' => '2b2ddda2555fcb4d71c17e3d87a3d2a93028f883a7b977245e371fec7da444b0',
            'tecil' => 'a867b19cd6db7ffb9ca2f3f0ce3a4d84bc15035b1170fde41a09f6dd5ee7c4d2',
            'pismanlik' => '0e63978c0c546d2ad48eac52f63ab4ee904950d48055d7f5821275ea6bef4d6c',
            'yapilandirma' => '8915e281d7c255065d6b9bc4b04e2679c1e4ef636076c276f6d2722c7b05924f',
            'vergi_cezasi' => '7330f3396c4c3a0d76acd97cd68cb92a1e331cff35a5b0b9c95d98b484c480b8',
            'emlak_mtv' => 'c0dcbf5af1deb8bf0709a7f556716f1291f982f056debef625fe8a8eca0d7bb1',
            'mtv' => 'd6805de7fc2517e2613a78b30e2c15c1722e2a413df460a37fa8fc114970b17b',
            'sirket' => 'eabe24849ffde091ff58d7b825ce2715fd5d53179b5ac85a1d59ac6a025a9de6',
            'sahis_limited' => 'f094e1c829f8e09618eeb4c7239563c7bc758dc9740a7c26984f18ba5ba36ccf',
            'sgk_emeklilik' => '5b2f905208fdbb21a5cef0167a369ae2f22ffc4676232254456a2a7146b96b0e',
            'vergi_sgk_soru' => '9c69dd7568f35a5e55bb37636623e05844f9a59444f9dca5a97ba906bd09f1a1',
            'beyanname_duzeltme' => '17d980c5a0fa8f37da9cdaac086a3de9fc6b3eae49283f44085633f4c022bdde',
            'inceleme' => '5483f21ad51d7b2d9d5f4ce9bae9e42b7d7d05a62ac36683073ec9b721a32b98',
            'sgk_prim' => '8b245332cd3f92c68e8a9744858a561231e2f70cf729ea80ef15824558cb52b9',
            'esnaf_defter' => '985d90044f615d9f7c6598f5a243ef122a30d448bd53c0580966cc8f91baa736',
            'earsiv' => 'c45ccf3872d443a2945dd1ea2fce848926ab00f42566992160b680fa1978b093',
            'fatura_iptal' => '6a1688405769163c3b57cb40a6a7a8b30941fb2349da0875bef2b0cdb448e38a',
            'diger_belge' => '1f30904031e3f668e0c8a49878c1de80cd503d1d5fd341cdea06cd27f4a29165',
            'baska' => '81be278a204274ccc9ab2e53e01db1200d9caf64561d804f2acaef730b806a02',
            'site' => '47c440772dc782f6026b8f3aad0df84540bb3034c39315349426500b93def81e',
        ];
        $niyetOzet = [
            'net_brut' => '3bdb325c60d4ad65d5437a2a51d6dbeae73a26603d8370fced4eb8c60dd1fac0',
            'yillik_izin' => 'fb69b09513a7734048a6597f0a2e0b94846fb3892d6040512bb6c96dbb6769e6',
            'isten_cikis' => '041c9f1fecf7f42c977e987545f3b8951f5cc59a4ef849c630538179dc3eacf1',
            'kira_artis' => 'd661ac9222340f32d1800cd21a0f61823fefc11da55d22bd12186d9c9f0f4758',
            'yapilandirma' => 'b0f560af3fbcf3eb2c7c958283ff0fa6d5de69c10122fd15fb4829fa4bcb9888',
            'kurulus' => '6d8061729db3b75711836e9c306b6a83000f7cdc71815c45cc09ffaf21e30efd',
            'vergi_dilimi' => '9c1ecde6a87b33e513734b1d9b2f688774ff4df0509874fa6f98abab33c383d1',
            'doviz' => 'f6faa4f5387354cde64388e995d970403ddae50f36a8571fd220ad739a1539f7',
            'vergi_dairesi' => 'd4b7f31beb6c066615c70a7a9f568c492a984eb00e532c5a8a77559daa457aa8',
            'gib' => '7deb2fcb22be1df4a421a2fed5466a3a5813a5b641701a83f0fd2521d8b5c720',
            'kurum_adres' => 'b7f7fe70e5f4c44342d6e86ffba5fbcd1febadbb906d8768a7f0cc02f0ff225b',
            'site' => '56bbcc83b2406ab507a6c10831f479323a33a5478c21edf8ba3aa386adb25f6d',
        ];
        $veri = Tohum::oku();
        if ($veri !== null) {
            $v = Tohum::duzenle($veri);
            $db->transaction(static function () use ($db, $v, $now, $dugumOzet, $niyetOzet): void {
                foreach ($dugumOzet as $anahtar => $ozet) {
                    $d = $db->fetch('SELECT id, mesajlar FROM asistan_dugum WHERE anahtar = ?', [$anahtar]);
                    $yeni = $v['dugumler'][$anahtar] ?? null;
                    if (!$d || $yeni === null) {
                        continue;
                    }
                    $sec = $db->fetchAll('SELECT etiket, tur, hedef FROM asistan_secenek WHERE dugum_id = ? ORDER BY sira, id', [$d['id']]);
                    $simdi = hash('sha256', (string) json_encode([(string) $d['mesajlar'], array_map(static fn ($s) => [(string) $s['etiket'],
                        (string) $s['tur'], (string) $s['hedef']], $sec)], JSON_UNESCAPED_UNICODE));
                    if ($simdi !== $ozet) {
                        continue;
                    }
                    $db->update('asistan_dugum', ['mesajlar' => Tohum::json($yeni['mesajlar']), 'updated_at' => $now], 'id = :id', ['id' => $d['id']]);
                    $db->delete('asistan_secenek', 'dugum_id = ?', [$d['id']]);
                    foreach ($yeni['secenekler'] as $i => $s) {
                        $db->insert('asistan_secenek', $s + ['dugum_id' => (int) $d['id'], 'sira' => ($i + 1) * 10]);
                    }
                }
                foreach (["Uzmana WhatsApp'tan sor", "Uzmana WhatsApp'tan yaz"] as $eski) {
                    $db->query("UPDATE asistan_secenek SET etiket = ? WHERE tur = 'whatsapp' AND etiket = ?", ["WhatsApp'tan yazın", $eski]);
                }
                $db->query("UPDATE asistan_secenek SET etiket = ? WHERE tur = 'dugum' AND hedef = 'uzman' AND etiket = ?",
                    ["WhatsApp'tan yazmak istiyorum", 'Uzmana yazmak istiyorum']);
                foreach ($niyetOzet as $anahtar => $ozet) {
                    $n = $db->fetch('SELECT id, ifadeler, dugum_anahtar, oncelik FROM asistan_niyet WHERE anahtar = ?', [$anahtar]);
                    $yeni = $v['niyetler'][$anahtar] ?? null;
                    if (!$n || $yeni === null || hash('sha256', (string) json_encode([(string) $n['ifadeler'], (string) $n['dugum_anahtar'], (int) $n['oncelik']],
                        JSON_UNESCAPED_UNICODE)) !== $ozet) {
                        continue;
                    }
                    $db->update('asistan_niyet', ['ifadeler' => implode("\n", $yeni['ifadeler']), 'dugum_anahtar' => $yeni['dugum'],
                        'oncelik' => $yeni['oncelik'], 'updated_at' => $now], 'id = :id', ['id' => $n['id']]);
                }
            });
            Tohum::uygula($db, $veri);
        }

        // Yasal metinler
        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        $yasal = require dirname(__DIR__) . '/content/yasal-metinler.php';
        // Yeni parça = yeni metinde çapanın hemen önündeki blok (yasal-metinler.php tek kaynak kalsın diye buradan kesilir)
        $parca = static function (string $metin, string $isaret, string $capa): ?string {
            $b = strpos($metin, $isaret);
            $c = $b === false ? false : strpos($metin, $capa, $b);
            return $c === false ? null : substr($metin, $b, $c - $b) . $capa;
        };
        $metinler = [
            'kvkk-aydinlatma-metni' => ['onceki' => 'c58dafea628020a32856087823015927c939f4ae6cd7f5e17a3fa99b3a939073', 'parcalar' => [
                ['"Yardım penceresi" tablo satırı', '<tr><td>Yardım penceresi</td>', '<tr><td>Site araması</td>'],
                ['"Yardım penceresi" paragrafı', '<p><strong>Yardım penceresi:</strong>', '<p><strong>Yedekler:</strong>'],
            ]],
            'gizlilik-politikasi' => ['onceki' => '3bfe703e06991fca4142259f844cede7f986fffc03a84876a66a637986871167', 'parcalar' => [
                ['"Yardım penceresi" bölümü', '<h2>Yardım penceresi</h2>', '<h2>Sunucu kayıtları</h2>'],
            ]],
        ];
        foreach ($metinler as $slug => $m) {
            $yeni = $norm($yasal[$slug][1] ?? '');
            $sayfa = $db->fetch("SELECT id, content FROM pages WHERE slug = ? AND section = ''", [$slug]);
            if (!$sayfa || $yeni === '') {
                continue;
            }
            $icerik = $norm($sayfa['content']);
            if ($icerik === $yeni) {
                continue;
            }
            if (hash('sha256', $icerik) === $m['onceki']) {
                $db->update('pages', ['content' => $yeni, 'updated_at' => $now], 'id = :id', ['id' => $sayfa['id']]);
                continue;
            }
            $degisti = false;
            foreach ($m['parcalar'] as [$ad, $isaret, $capa]) {
                $p = $parca($yeni, $isaret, $capa);
                if ($p === null || str_contains($icerik, $isaret)) {
                    continue;
                }
                if (substr_count($icerik, $capa) === 1) {
                    $icerik = str_replace($capa, $p, $icerik);
                    $degisti = true;
                    continue;
                }
                $not = "0115: /{$slug} içeriği panelden değiştirilmiş; {$ad} otomatik eklenemedi. "
                    . 'database/content/yasal-metinler.php\'deki metinle elle ekleyin';
                if (!$db->value("SELECT COUNT(*) FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail = ?", [$not])) {
                    $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'ip' => '', 'created_at' => $now, 'detail' => $not]);
                    if (PHP_SAPI === 'cli') {
                        fwrite(STDERR, "0115 not: /{$slug} elle güncellenmeli ({$ad})\n");
                    }
                }
            }
            if ($degisti) {
                $db->update('pages', ['content' => $icerik, 'updated_at' => $now], 'id = :id', ['id' => $sayfa['id']]);
            }
        }
        Veri::gecersiz();
        Cache::clear();
    },
];
