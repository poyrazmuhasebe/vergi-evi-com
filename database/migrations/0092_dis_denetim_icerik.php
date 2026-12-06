<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;
use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Hata;
use App\Core\Formul\Tanim;

/*
 * Dış denetim Departman 4 (içerik) Aşama 3b düzeltmeleri — veri kısmı (docs/denetim/dis-denetim/D4.md). İdempotent.
 *  1) C1-B pages (oranlar): "Tablo sitedeki … parametrelerinden üretilir", "yayımlanıp sisteme işlenene kadar", "otomatik güncelleme yeni
 *     satırı ekler" gibi iç sistem dili kullanıcıya dönük cümlelerle değişti (database/content/oranlar.php, 13 sayfa). sha256 korumalı
 *     (0064/0091 kalıbı): mevcut metin bir önceki varsayılanla birebir aynıysa yeni metin yazılır; panelden düzenlenmişse dokunulmaz,
 *     audit_log'a not düşülür. kira-artis-orani ve tufe-endeksi-tablosu için "önceki" = 0091'in yazdığı metin (0091 bu dosyayı
 *     çalıştığı anda okuduğundan, iki migration aynı yayında çalışırsa 0091 zaten yeni metni yazar ve burada atlanır).
 *  2) C1-B tool_categories.content (vergi-hesaplamalari, bordro-sgk-tazminat): "Parametre dönemi" alanı → "Hesap yılı" (donem_field
 *     etiketiyle aynı), SSS başlığı "hangi yılın parametrelerini" → "hangi yılın tutarlarını". Aynı sha256 koruması.
 *  3) C4 seo_meta page:kurum-numaralari: başlık ve açıklama kapsamı söyler (İstanbul vergi daireleri ve SGK; Ankara'da bakanlık ve
 *     başkanlık santralleri; VİMER 189, ALO 170). Her alan ayrı: değer boşsa ya da bir önceki varsayılanla aynıysa yazılır; panelden
 *     değiştirilmişse dokunulmaz (not). Kayıt yoksa eklenir. H1 değişmez (kod).
 *  4) C1-B formül hata metinleri (smmmucret, memurmaasi, sgkprimi, ucretbeyan, sgktesvik formul.json; yalnız yapılandırma bozukken
 *     çıkan doğrulamalar): "Yıllık Parametreler ekranını kontrol edin" gibi yönetici dili yerine kullanıcıya dönük metin.
 *     0077 kalıbı, daha sıkı koşulla: son sürüm sistemin eklediği ve yayındaki ise VE tanımı koddaki tanımın yalnız bu hata metinleri
 *     eski hâliyle aynısıysa yeni sürüm eklenir; taban testleri geçerse yayına alınır. Başka her farkta (yöneticinin değişikliği ya da
 *     bekleyen başka kod değişikliği) dokunulmaz, not düşülür.
 */
return [
    'description' => 'Dış denetim içerik: oran sayfaları ve kategori SSS dilinde iç terimler; kurum numaraları başlık/açıklama; formül hata metinleri',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $notlar = [];
        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        $sha = static fn (?string $s): string => hash('sha256', $norm($s));

        // 1) Oran sayfaları: slug => bir önceki varsayılan içeriğin sha256 özeti
        $sayfalar = [
            'asgari-ucret' => 'a5b1ddd0694a724d3b680c3b14923685222a1d0072645506b1d9f1acbad3d7d8',
            'gelir-vergisi-dilimleri' => '418603b315b8bebc9005b19c48fb56ab35b6493d680bcd45e292344f4b7fff93',
            'sgk-taban-tavan' => 'c279c37f37cd3ef65bb16072b4ac37887f994ce6b584ddb7892f746932efea7b',
            'kidem-tazminati-tavani' => 'ccf0612710140c4630fe621d583a30b32b42a8a88e9443b0be3b549fff7ab45b',
            'gecikme-zammi-ve-tecil-faizi-orani' => 'b63b9ac56249b7ce0a775f9593a4631b18fb0105cc0759a670e97aaef1b42f2f',
            'kira-artis-orani' => 'f21cefdc7e2d03f723704a259174acc357bcf0b6cbae425d9aba04d1d8956435',
            'yi-ufe-endeksi' => 'b9f3bb347b84d8a849cc769f747632f359ec2479b1d94599e9c220126e9ddb8e',
            'tufe-endeksi-tablosu' => 'e69d28b0bacea604ef7e49a86dd6f63ac4049d455f38462713f821e03dc14e28',
            'defter-tutma-hadleri' => 'e9d84ecbc43a351ee1bb0103dcbb5c2e8175cb7f8fe9dfbab26d490416c5e9fd',
            'damga-vergisi-oranlari' => 'bbfa354b9dae41f264ef06043052a35e87564d0c26ba7f76880d514c5f5c8eca',
            'ticaret-sicili-harclari' => '37744fd1a3fd02b1066056840dad461549f4001351b43d49eb41b2552b5a4304',
            'reeskont-ve-avans-faiz-orani' => '9798e1578af872b752870978d9135293f0ca70757f7deb6c24f7d26ecac49678',
            'memur-ve-emekli-zam-oranlari' => '5510d2d7b9871fcb10299e3e4cc9fd9836f9bc9e20a7c67a99aab042c69fed00',
        ];
        $oranlar = require dirname(__DIR__) . '/content/oranlar.php';
        foreach ($sayfalar as $slug => $onceki) {
            $row = $db->fetch('SELECT content FROM pages WHERE slug = ? AND section = ?', [$slug, 'oranlar']);
            if (!$row || !isset($oranlar[$slug])) {
                continue;
            }
            $yeni = (string) $oranlar[$slug][1];
            $cur = $sha($row['content']);
            if ($cur === $sha($yeni)) {
                continue;
            }
            if ($cur === $onceki) {
                $db->update('pages', ['content' => $yeni, 'updated_at' => $now], 'slug = :s AND section = :sec', ['s' => $slug, 'sec' => 'oranlar']);
            } else {
                $notlar[] = "/oranlar/{$slug} içeriği panelden değiştirilmiş; \"sitedeki parametrelerden üretilir\" / \"sisteme işlenene kadar\" gibi iç terimleri elle düzeltin (database/content/oranlar.php)";
            }
        }

        // 2) Kategori giriş içerikleri
        $kategoriler = [
            'vergi-hesaplamalari' => '4e269f5617a2964c16a7dce5fc02d56bffb70ec2478cc625409b27d5c23adb6a',
            'bordro-sgk-tazminat' => 'a39909f188df863965186cafcf3354558198ea3990c0b6220bbaf3aac5e0a3fb',
        ];
        $katIcerik = require dirname(__DIR__) . '/content/kategori-icerikleri.php';
        foreach ($kategoriler as $slug => $onceki) {
            $row = $db->fetch('SELECT id, content FROM tool_categories WHERE slug = ?', [$slug]);
            if (!$row || !isset($katIcerik[$slug])) {
                continue;
            }
            $yeni = (string) $katIcerik[$slug];
            $cur = $sha($row['content']);
            if ($cur === $sha($yeni)) {
                continue;
            }
            if ($cur === $onceki) {
                $db->update('tool_categories', ['content' => $yeni, 'updated_at' => $now], 'id = :id', ['id' => $row['id']]);
            } else {
                $notlar[] = "/kategori/{$slug} içeriği panelden değiştirilmiş; \"Parametre dönemi\" / \"parametrelerini\" ifadelerini elle düzeltin (database/content/kategori-icerikleri.php)";
            }
        }

        // 3) /kurum-numaralari başlık ve açıklaması
        $seo = require dirname(__DIR__) . '/content/seo.php';
        $key = 'page:kurum-numaralari';
        if (isset($seo[$key])) {
            [$baslik, $aciklama] = $seo[$key];
            $onceki = [
                'title' => 'Vergi Dairesi ve SGK Telefon Numaraları: Resmî Kurumlar',
                'description' => 'İstanbul vergi daireleri, SGK il ve sosyal güvenlik merkezleri ile diğer resmî kurumların santral, servis ve dahili numaraları; kuruma ve ilçeye göre arama.',
            ];
            $row = $db->fetch('SELECT id, title, description FROM seo_meta WHERE route_key = ?', [$key]);
            if (!$row) {
                $db->insert('seo_meta', ['route_key' => $key, 'title' => $baslik, 'description' => $aciklama, 'updated_at' => $now]);
            } else {
                $set = [];
                foreach (['title' => $baslik, 'description' => $aciklama] as $alan => $deger) {
                    $mevcut = trim((string) $row[$alan]);
                    if ($mevcut === $deger) {
                        continue;
                    }
                    if ($mevcut === '' || $mevcut === $onceki[$alan]) {
                        $set[$alan] = $deger;
                    } else {
                        $notlar[] = "{$key} {$alan} panelden girilmiş; dokunulmadı (kapsamı söyleyen öneri: {$deger})";
                    }
                }
                if ($set) {
                    $db->update('seo_meta', $set + ['updated_at' => $now], 'id = :id', ['id' => $row['id']]);
                }
            }
        }

        // 4) Formül hata metinleri: modül => [yeni metin => eski metin]
        $metinler = [
            'smmmucret' => ['Bu hesap için gerekli tarife tutarı tanımlı değil; lütfen daha sonra tekrar deneyin.'
                => "Tarife parametresinde bu satır bulunamadı; Yıllık Parametreler'deki tarife tablosunu kontrol edin."],
            'memurmaasi' => ['Bu engellilik derecesi için indirim tutarı tanımlı değil; lütfen daha sonra tekrar deneyin.'
                => 'Engellilik indirimi tutarı geçersiz (Yıllık Parametreler: engelli_indirim_tutarlari).'],
            'sgkprimi' => ['Bu hesap için gerekli SGK oranları tanımlı değil; lütfen daha sonra tekrar deneyin.'
                => 'SGK oran parametreleri tutarsız; Yıllık Parametreler ekranını kontrol edin.'],
            'ucretbeyan' => ['Bu hesap için gerekli gelir vergisi tarifesi tanımlı değil; lütfen daha sonra tekrar deneyin.'
                => 'Ücret tarifesinde en az dört sınırlı gelir dilimi olmalı; parametreleri kontrol edin.'],
            'sgktesvik' => ['Bu hesap için gerekli asgari ücret ve tavan bilgisi tanımlı değil; lütfen daha sonra tekrar deneyin.'
                => 'Asgari ücret ve tavan katsayısı parametreleri geçersiz.'],
        ];
        $jf = JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION;
        foreach ($metinler as $modul => $degisim) {
            $kayit = Depo::formul($modul);
            if ($kayit === null) {
                continue; // formül hiç eklenmemiş: ilk sürümü koddaki güncel tanımdan gelir
            }
            $t = Arac::kodTanimi($modul);
            if ($t === null) {
                continue;
            }
            try {
                $d = Tanim::derle($t, Arac::izinliParametreler());
            } catch (Hata) {
                continue;
            }
            $son = Depo::sonSurum((int) $kayit['id']);
            $sonTanim = $son === null ? null : json_decode((string) $son['tanim'], true);
            if ($sonTanim == $d['kaynak']) {
                continue; // zaten güncel
            }
            $eski = json_decode(strtr((string) json_encode($d['kaynak'], $jf), $degisim), true);
            $sistemin = $son !== null && (int) $son['admin_id'] === 0 && (string) $son['degistiren'] === 'Sistem' && (int) $son['yayinda'] === 1;
            if (!$sistemin || !is_array($eski) || $sonTanim != $eski) {
                $notlar[] = "{$modul} formülü panelden ya da başka bir kod değişikliğiyle farklı; hata metnindeki \"Yıllık Parametreler\" ifadesini formül ekranından elle düzeltin";
                continue;
            }
            $testler = Tanim::testler($d, [Arac::class, 'paramOku']);
            $ad = (string) ($db->value('SELECT name FROM tools WHERE module = ?', [$modul]) ?: $modul);
            $no = Depo::yeniSurum($modul, $ad, $d['kaynak'], 'Sistem güncellemesi: kullanıcıya dönük hata metni (migration 0092, dış denetim C1-B).',
                $testler, 'Sistem', 0);
            if ($testler !== [] && array_filter($testler, static fn (array $r): bool => !$r['gecti']) === []) {
                Depo::yayinla((int) Depo::formul($modul)['id'], $no);
            } else {
                $notlar[] = "{$modul} formülünün yeni sürümü (hata metni) testlerden geçmediği için yayına alınmadı; formül ekranından inceleyin";
            }
        }
        Arac::flush();

        foreach ($notlar as $n) {
            $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => mb_substr('0092: ' . $n, 0, 500), 'ip' => '', 'created_at' => $now]);
            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, "0092 not: {$n}\n");
            }
        }
        Cache::clear();
    },
];
