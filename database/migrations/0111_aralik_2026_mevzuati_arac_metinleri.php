<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\CodeSync;
use App\Core\Database;

/*
 * Aralık 2026 mevzuatı araç metinlerine işlenir: yıllık %18 özel tecil (Tahsilat Genel Tebliği Seri: B Sıra No: 21 ve SGK 2026/24
 * sayılı Genelge), 7599 sayılı Kanun (6111 teşvikinin 31.12.2028'e uzaması, 2017 öncesi GSS borçlarının silinmesi, üretim kazancı
 * indiriminde dört sektörün hariç tutulması), imalat teşvikinin 2027'de 2 puana inme koşulu ve emlak vergisinde 2027 artış kuralı.
 * Aynı metinlerde yıl geçişiyle eskiyecek "2026'da" kalıpları tarih aralığına, eksik ya da tutarsız örnek hesaplar açık hesaba,
 * kanun madde atıfları resmî metindeki numaraya döner; iki aracın adındaki sabit yıl kalkar (yıl SEO başlığında {Yıl} ile gelir).
 *
 * Alan yalnız bir önceki varsayılanı taşıyorsa (sha256 özeti) ya da kodla son eşitlenen değerle aynıysa (code_sync özeti) değişir;
 * panelden değiştirilmiş alana dokunulmaz, audit_log'a not düşülür. Yeni değerin kaynağı aracın meta.php'sidir. İdempotent.
 * content_updated_at yalnız mevzuatı değişen araçlarda ilerler; yazım ve örnek düzeltmeleri tarih değiştirmez.
 */
return [
    'description' => 'Araç metinlerinde %18 özel tecil, 7599 sayılı Kanun, 2027 imalat teşviki ve emlak artış kuralı; tarih aralıklı ifadeler, örnek hesap ve madde atıfları',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $notlar = [];
        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        $sha = static fn (?string $s): string => hash('sha256', $norm($s));

        // slug => [modül, [alan => önceki değerin özeti]]
        $araclar = [
            'asgari-kurumlar-vergisi-hesaplama' => ['asgarikv', ['content' => 'c46da847f9f697e36cc46a9ffe6befa5c09e9937a09b30ba551905605eb7576f']],
            'damga-vergisi-hesaplama' => ['damga', ['content' => '5ed5da7ed996be1e66e726f392860d2c954e197fd888f670be9a67d93309912a']],
            'dava-harci-hesaplama' => ['davaharci', ['name' => '0e94485756b9c2156bc1c28ca8c4a0cd7ae10ed4f24db600bdf66dbf9012967a']],
            'e-arsiv-fatura' => ['earsiv', ['content' => 'a0a6b2b28f8b65d9d976b0c02335dc835481f8d93e43741beeeda44a95bdc584', 'faq_json' => '9fd884727acc602feb4799105cd95409ca08b7923665f1aa1e7f440f7782b950']],
            'e-fatura-e-arsiv-zorunluluk-kontrolu' => ['efaturazorunluluk', ['faq_json' => 'fd237668a05a2487945ba92262a510a3a5129d7c92beb056dac7a105994e0ad4']],
            'emlak-vergisi-hesaplama' => ['emlak', ['content' => '54aad59130d1265563bf4f3e77f6384584e885e1d7bc63b88f8528fe117f10d6', 'faq_json' => '05e2413aea91ac4a9c6865fb7c88aca7b97e4cb4b41281f5994cfcb746241232']],
            'emlakci-komisyonu-hesaplama' => ['emlakci', ['content' => 'c3b963cd722d9c0e912a8a327d30b67ec110c43c6a779c6bd005d6e55bd91d4f']],
            'kredi-erken-kapama-hesaplama' => ['erkenkapama', ['content' => '9c88f31e3e22a146cb08bb8b03b41076cacdd3d2283bec790701770df87456b4', 'faq_json' => 'e1e1233feab7c7ad9899c4678b14f31a1706b181ec4bcae6383043dc85b08d47']],
            'gecici-vergi-hesaplama' => ['gecicivergi', ['content' => '1d71b25c8bbcc74761db8c2a4efcc35f6ba5c73881f0213c48c7e09bb77a2ef8']],
            'gss-primi-hesaplama' => ['gssprimi', ['content' => '3b2c115d27c22f3bca19191caec069bcfc5e0c16dc32a6ea895540505dc510be', 'faq_json' => 'a58f177cd1c637a1312a7fb255e39e39944e73c99f510f4b4fefe08da5b145ae']],
            'gumruk-vergisi-hesaplama' => ['gumruk', ['content' => '2d78cd00c15131d67beedd0d78b769201f757dc71c8ee5cac72006b5d4a78f22']],
            'harcirah-hesaplama' => ['harcirah', ['content' => 'ea85130aa8dfd6390c8808fd70fdd06e18a9f2f45a0ac77b9a1fba112bebf75b', 'faq_json' => '80cde47c24ace8000cae34e7960753ba7d87bb9f6216795c402bd16bb0e780cf']],
            'icra-masrafi-hesaplama' => ['icramasrafi', ['name' => '8345b01696f16168701e9a3b399297a766e21b34ec139caec4676091832692dc', 'faq_json' => '2cdc2bd84b75505cd92d6828b062d0a6785e54af00a48698ec014a0fe835fde7']],
            'isten-cikis-hesaplama' => ['istencikis', ['content' => 'e08c71618b18e1c8237c91cbf3b6638b33d8c9fa848593e316c44171e266d915']],
            'isveren-maliyeti-hesaplama' => ['isverenmaliyeti', ['content' => '6a8230a65b6ffdba35568c73c8c0b20f1fb67fa55ab9b30ea0075f60f3dae460']],
            'kambiyo-vergisi-hesaplama' => ['kambiyo', ['content' => 'bb285458f06f29f9b85ab067ccbe44da4593ec4c8effecef7353cc33f1f903e3']],
            'kidem-tazminati-hesaplama' => ['kidem', ['content' => 'd7d2dc27870d5fe601da0e7e5a24a5195e66d595a52994ca8f9916817e06e958']],
            'kredi-hesaplama' => ['kredi', ['content' => '7c26d76eaa94cf585feee0582279e3501ec1091d8e85d0c0079c12bc8ea229a1']],
            'kurumlar-vergisi-hesaplama' => ['kurumlarvergisi', ['content' => '4b6351408de1780feac17822073c97c1e5763b0bc48082e5e3a8a8adf321699e', 'faq_json' => '9abdb12e0ca934da002f083a26494652bcb43b2e750f0150e9ec6c7d5ea98910']],
            'menkul-kiymet-getiri-hesaplama' => ['menkulkiymet', ['content' => 'fbcd7554430915ca5554bc87038353c964089d438e740473f785ee1722065399', 'faq_json' => '8fabe153cf10c778a29b17f0b8dc70d6cd9a3848a3b481cc5d9d3c6599548060']],
            'noter-ucreti-hesaplama' => ['noter', ['content' => '47440f19e1a2ff8f40a608018663cc44caa422b5b2a904780696e75f45c29ea6']],
            'sermaye-artirimi-hesaplama' => ['sermayeartirimi', ['content' => '6a3a135ef83b3419ca510338ee95f4ac7e9cb5d120b66fbbf098f2e4c441632a']],
            'sgk-borcu-taksitlendirme-hesaplama' => ['sgktecil', ['content' => 'bbe3456acbd446036685683af1f84ba67bdc3a1906e28963f72922a5f30ed236', 'faq_json' => '5942bd6aba3158b5f2da63aafffa86a0dc1bade23c93eab7c20c838c709d2f79']],
            'sgk-tesvik-hesaplama' => ['sgktesvik', ['content' => '47f55cf4db942184fae08fd15e9ee0b43afb091d65cbc17bcea3ac88080a812e']],
            'smmm-ucret-tarifesi-hesaplama' => ['smmmucret', ['content' => '4a9ce65eaf3e87e390f61dfe38410c8d2263750d991611405e699caed94811d0']],
            'vekalet-ucreti-hesaplama' => ['vekalet', ['content' => '2d17bb95a6dbcd53bba27ef8d674ad7b0fd8d68325de64eaf94d4cc7849f7488']],
            'tecil-faizi-hesaplama' => ['vergitecil', ['content' => '7ddc12ca36d16b907b00fdc8a408968b399decce6119f2836f65a0ce234c540f', 'faq_json' => '24dd4d9befcca8aa29f6516373b2a243d39d893150b59499c6d4e6d47901c67b']],
            'yapilandirma-hesaplama' => ['yapilandirma', ['content' => '3ffd4d5ed40ad1f31d29f41110f7932be3a39d0eaf535cea0eec53c9773b9e90', 'faq_json' => '2e1575bc01e4b159a0b0ca2fbc652a2f28632229f157121513fcb0a2378e4114']],
            'yasal-faiz-hesaplama' => ['yasalfaiz', ['content' => 'feac56d36c2fe4841e1ddad9b701526eb5e108559c8bc31478617757e6ae88f4']],        ];
        $mevzuat = ['vergitecil', 'sgktecil', 'sgktesvik', 'isverenmaliyeti', 'kurumlarvergisi', 'gecicivergi', 'asgarikv', 'emlak', 'gssprimi', 'yapilandirma'];

        foreach ($araclar as $slug => [$modul, $alanlar]) {
            $f = ROOT_PATH . '/app/tools/' . $modul . '/meta.php';
            $row = $db->fetch('SELECT * FROM tools WHERE slug = ?', [$slug]);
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
                    $notlar[] = "{$slug} {$alan} alanı panelden değiştirilmiş; dokunulmadı, önerilen metin aracın meta.php dosyasında (Kod ile eşitle ile karşılaştırın)";
                }
            }
            if (!$degisen) {
                continue;
            }
            $guncel = $degisen + ['updated_at' => $now];
            if (in_array($modul, $mevzuat, true) && (isset($degisen['content']) || isset($degisen['faq_json']))) {
                $guncel['content_updated_at'] = $now;
            }
            $db->update('tools', $guncel, 'id = :id', ['id' => $row['id']]);
            foreach ($degisen as $alan => $deger) {
                $db->delete('code_sync', 'tool_slug = ? AND field = ?', [$slug, $alan]);
                $db->insert('code_sync', ['tool_slug' => $slug, 'field' => $alan, 'hash' => $sha($deger), 'synced_at' => $now]);
            }
        }

        foreach ($notlar as $not) {
            $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => mb_substr('0111: ' . $not, 0, 500), 'ip' => '', 'created_at' => $now]);
            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, "0111 not: {$not}\n");
            }
        }
        Cache::clear();
    },
];
