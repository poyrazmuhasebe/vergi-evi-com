<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * Kurum rehberi: GİB İstanbul rehberinin üçüncü uygulaması (0132 ve 0134'ün devamı). Kaynak dosyalar (kurum-numaralari/vergi-daireleri-istanbul.php,
 * derleme.php) aynı sonucu taşır; yöntem İdempotent; SQLite ve MySQL uyumlu.
 *  - eski_bina: hizmet binası taşınmış 8 vergi dairesinde (Bayrampaşa, Beyoğlu, Esenyurt, Göztepe, Hisar, Kadıköy, Sarıyer, Silivri) GİB rehberinde
 *    olmayan satırlar silinmez; açıklamasına KurumRehberi::ESKI_BINA_NOTU yazılır (sayfada soluk, "Eski bina" etiketli, listenin sonunda).
 *    Satır yalnız aynı birim adı, telefon ve dahiliyle ve açıklaması boşken güncellenir; açıklaması panelden yazılmışsa dokunulmaz, not düşer.
 *    GİB'in verdiği yeni bina numaralarına dokunulmaz.
 *  - birlestir: derlemedeki iki kurum GİB'deki aynı birimle birleşir (adres ve santral bloğu aynı bina): numaraları "doğrulanmamış" kaynak
 *    türüyle GİB kurumunun listesinin sonuna taşınır, numara talepleri GİB kurumuna bağlanır, eski kurum silinir, eski adresi
 *    (kurum_slug_gecmisi) GİB kurumuna 301 ile gider. Eski kurum panelden değiştirilmişse (alanları ya da numaraları beklenenden farklı)
 *    birleştirilmez, not düşer.
 *  - Değişen kurumun updated_at'i ilerler.
 */
$veri = static fn (): array => [
    'eski_bina' => [
        'Bayrampaşa Vergi Dairesi' => [
            ['Müdür', '0212 453 84 92', ''],
            ['Özlük', '0212 453 85 03', ''],
            ['Vergilendirme 1 Servisi', '0212 453 85 05', ''],
            ['Vergilendirme 2 Servisi', '0212 453 85 08', ''],
            ['Vergilendirme 3 Servisi', '0212 453 85 07', ''],
            ['Vergilendirme 4 Servisi', '0212 453 85 11', ''],
            ['Vergilendirme 5 Servisi', '0212 453 85 10', ''],
            ['KDV İade 1 Servisi', '0212 453 85 13', ''],
            ['KDV İade 1 Servisi', '0212 453 85 15', ''],
            ['KDV İade 2 Servisi', '0212 453 85 14', ''],
            ['KDV İade 2 Servisi', '0212 453 85 15', ''],
            ['Sicil Servisi', '0212 453 85 22', ''],
            ['İcra Servisi', '0212 453 85 19', ''],
            ['İcra Servisi', '0212 453 85 23', ''],
            ['Takip Servisi', '0212 453 85 18', ''],
            ['Muhasebe Kayıt Servisi', '0212 453 85 00', ''],
            ['Muhasebe Kayıt Servisi', '0212 453 85 06', ''],
            ['Tarama Kontrol Servisi', '0212 453 85 17', ''],
            ['Evrak Kayıt Servisi', '0212 453 85 05', ''],
            ['Evrak Kayıt Servisi', '0212 453 85 04', ''],
            ['İhtilaflı İşler Servisi', '0212 453 85 16', ''],
        ],
        'Beyoğlu Vergi Dairesi' => [
            ['Santral', '0212 293 91 17', ''],
            ['Santral', '0212 244 16 35', ''],
            ['Santral', '0212 252 92 45', ''],
            ['Santral', '0212 293 91 18', ''],
            ['Santral', '0212 293 23 37', ''],
            ['Santral', '0212 252 92 14', ''],
            ['Müdür', '0212 252 83 24', ''],
            ['Özlük', '', '135, 136'],
            ['Sekreter', '', '111'],
            ['Vergilendirme 1 Servisi', '', '118'],
            ['KDV İade 1 Servisi', '', '124'],
            ['KDV İade 2 Servisi', '', '125'],
            ['KDV İade 3 Servisi', '', '126'],
            ['Sicil Servisi', '', '127'],
            ['Faks', '0212 252 92 13', ''],
        ],
        'Esenyurt Vergi Dairesi' => [
            ['Müdür', '0212 620 14 44', ''],
            ['Özlük', '', '115'],
            ['Sekreter', '', '110'],
            ['Vergilendirme 1 Servisi', '', '117'],
            ['Vergilendirme 2 Servisi', '', '117'],
            ['Vergilendirme 3 Servisi', '', '118'],
            ['Vergilendirme 4 Servisi', '', '118'],
            ['Vergilendirme 5 Servisi', '', '119'],
            ['KDV İade 1 Servisi', '', '123'],
            ['KDV İade 2 Servisi', '', '124, 134'],
            ['KDV İade 3 Servisi', '', '137, 133, 142'],
            ['Sicil Servisi', '', '130, 132'],
            ['İcra Servisi', '', '126, 141'],
            ['Takip Servisi', '', '127'],
            ['Muhasebe Kayıt Servisi', '', '125'],
            ['Tarama Kontrol Servisi', '', '114, 135'],
            ['Evrak Kayıt Servisi', '', '129'],
            ['Geçici Takdir Komisyonu', '', '114'],
        ],
        'Göztepe Vergi Dairesi' => [
            ['Santral', '0216 414 53 76', ''],
            ['Santral', '0216 414 53 78', ''],
            ['Santral', '0216 414 53 79', ''],
            ['Santral', '0216 348 88 54', ''],
            ['Santral', '0216 348 88 55', ''],
            ['Santral', '0216 348 88 56', ''],
            ['Santral', '0216 330 60 16', ''],
            ['Santral', '0216 330 60 17', ''],
            ['Santral', '0216 336 05 80', ''],
            ['Santral', '0216 338 41 38', ''],
            ['Santral', '0216 346 69 02', ''],
            ['Müdür', '0216 337 19 14', ''],
            ['Özlük', '', '151'],
            ['Sekreter', '', '143'],
            ['Vergilendirme 1 Servisi', '', '154'],
            ['Vergilendirme 2 Servisi', '', '154'],
            ['Vergilendirme 3 Servisi', '', '155'],
            ['Vergilendirme 4 Servisi', '', '156'],
            ['Vergilendirme 5 Servisi', '', '157'],
            ['Vergilendirme 6 Servisi', '', '158'],
            ['Süreksiz Yükümlülükler Servisi', '', '157'],
            ['KDV İade 1 Servisi', '', '159'],
            ['KDV İade 2 Servisi', '', '160'],
            ['Sicil Servisi', '', '167'],
            ['İcra Servisi', '', '164'],
            ['Takip Servisi', '', '166'],
            ['Muhasebe Kayıt Servisi', '', '162'],
            ['Tarama Kontrol Servisi', '', '151'],
            ['Evrak Kayıt Servisi', '', '168'],
            ['İhtilaflı İşler Servisi', '', '152'],
            ['Geçici Takdir Komisyonu', '', '169'],
        ],
        'Hisar Veraset ve Harçlar Vergi Dairesi' => [
            ['Santral', '0212 528 00 97', ''],
            ['Santral', '0212 522 34 32', ''],
            ['Müdür', '0212 513 89 20', ''],
            ['Özlük', '0212 528 05 01', ''],
            ['Sekreter', '0212 513 89 20', ''],
            ['Danışma', '0212 513 89 20', ''],
            ['Vergilendirme 1 Servisi', '', '134, 140'],
            ['Vergilendirme 2 Servisi', '', '135'],
            ['Vergilendirme 3 Servisi', '', '133'],
            ['Vergilendirme 4 Servisi', '', '115'],
            ['İcra Servisi', '', '117'],
            ['Takip Servisi', '', '116'],
            ['Muhasebe Kayıt Servisi', '', '118'],
            ['Tarama Kontrol Servisi', '', '122'],
            ['Evrak Kayıt Servisi', '', '120'],
            ['İhtilaflı İşler Servisi', '', '129'],
        ],
        'Kadıköy Vergi Dairesi' => [
            ['Santral', '0216 414 53 76', ''],
            ['Santral', '0216 414 53 78', ''],
            ['Santral', '0216 414 53 79', ''],
            ['Santral', '0216 348 88 54', ''],
            ['Santral', '0216 348 88 55', ''],
            ['Santral', '0216 348 88 56', ''],
            ['Santral', '0216 330 60 16', ''],
            ['Santral', '0216 330 60 17', ''],
            ['Santral', '0216 336 05 80', ''],
            ['Santral', '0216 338 41 38', ''],
            ['Santral', '0216 346 69 02', ''],
            ['Müdür', '0216 330 97 57', ''],
            ['Özlük', '', '103'],
            ['Mutemetlik', '', '110, 111'],
            ['Vergilendirme 1 Servisi', '', '114'],
            ['Vergilendirme 2 Servisi', '', '115'],
            ['Vergilendirme 3 Servisi', '', '116'],
            ['Vergilendirme 4 Servisi', '', '117'],
            ['Vergilendirme 5 Servisi', '', '118'],
            ['Vergilendirme 6 Servisi', '', '119'],
            ['Süreksiz Yükümlülükler Servisi', '', '177'],
            ['KDV İade Servisi', '', '120'],
            ['Sicil Servisi', '', '128, 129'],
            ['İcra Servisi', '', '123, 124'],
            ['Takip Servisi', '', '125, 126'],
            ['Muhasebe Kayıt Servisi', '', '121, 122'],
            ['Tarama Kontrol Servisi', '', '105, 112'],
            ['Evrak Kayıt Servisi', '', '130'],
            ['İhtilaflı İşler Servisi', '', '113'],
            ['Faks', '0216 345 74 57', ''],
        ],
        'Sarıyer Vergi Dairesi' => [
            ['Santral', '0212 242 84 92', ''],
            ['Santral', '0212 242 96 71', ''],
            ['Santral', '0212 271 56 02', ''],
            ['Santral', '0212 242 12 02', ''],
            ['Müdür', '0212 218 35 77', ''],
            ['Vergilendirme 4 Servisi', '', '122'],
            ['Vergilendirme 5 Servisi', '', '123'],
            ['Süreksiz Yükümlülükler Servisi', '', '134'],
            ['KDV İade Servisi', '', '115'],
            ['Sicil Servisi', '', '142'],
            ['İcra Servisi', '', '140'],
            ['Takip Servisi', '', '138'],
        ],
        'Silivri Vergi Dairesi' => [
            ['Santral', '0212 728 51 95', ''],
            ['Santral', '0212 728 51 96', ''],
            ['Santral', '0212 727 13 06', ''],
            ['Müdür', '0212 727 25 22', ''],
            ['Özlük', '', '513'],
            ['Sekreter', '', '512'],
            ['Vergilendirme 1 Servisi', '', '520, 524'],
            ['Vergilendirme 2 Servisi', '', '566'],
            ['Vergilendirme 3 Servisi', '', '522'],
            ['Vergilendirme 4 Servisi', '', '521'],
            ['Süreksiz Yükümlülükler Servisi', '', '522'],
            ['KDV İade 1 Servisi', '', '532'],
            ['KDV İade 2 Servisi', '', '533'],
            ['Sicil Servisi', '', '534'],
            ['İcra Servisi', '', '528'],
            ['Takip Servisi', '', '526, 540'],
            ['Muhasebe Kayıt Servisi', '', '514, 554'],
            ['Tarama Kontrol Servisi', '', '513, 555'],
            ['Evrak Kayıt Servisi', '', '561'],
            ['İhtilaflı İşler Servisi', '', '513, 555'],
            ['Geçici Takdir Komisyonu', '', '513, 555'],
        ],
    ],
    // [derleme kurumu, GİB kurumu, derleme kurumunun ilçesi, beklenen numaralar [birim, telefon, dahili, not]]
    'birlestir' => [
        ['Avcılar Grup Müdürlüğü', 'Avcılar Uygulama Denetim Müdürlüğü', 'Avcılar', [['Yoklama', '0212 422 00 33', '', 'Santralde 3 → 1 tuşlayın']]],
        ['Esenler Uygulama Grup Müdürlüğü', 'Esenler Uygulama Denetim Müdürlüğü Büyük Mükellef', 'Esenler', [['Birim belirtilmemiş', '0212 440 79 19', '', '']]],
    ],
];

return [
    'description' => 'Kurum rehberi: taşınmış 8 vergi dairesinin eski bina hatları işaretlendi, derlemedeki iki grup müdürlüğü GİB kaydıyla birleşti',
    'veri' => $veri,
    'up' => static function (Database $db) use ($veri): void {
        $now = Database::now();
        $notlar = [];
        $v = $veri();
        $notMetni = App\Core\KurumRehberi::ESKI_BINA_NOTU;
        $kurumId = static fn (string $ad): int => (int) $db->value('SELECT id FROM kurumlar WHERE ad = ? AND il = ?', [$ad, 'İstanbul']);
        $degisen = [];

        foreach ($v['eski_bina'] as $ad => $satirlar) {
            $kid = $kurumId($ad);
            if ($kid === 0) {
                $notlar[] = "{$ad} kaydı bulunamadı; GİB rehberinde olmayan eski bina hatları işaretlenmedi, elle kontrol edin";
                continue;
            }
            foreach ($satirlar as [$birim, $tel, $dah]) {
                $rows = $db->fetchAll('SELECT id, aciklama FROM kurum_numaralari WHERE kurum_id = ? AND birim = ? AND telefon = ? AND dahili = ? ORDER BY id', [$kid, $birim, $tel, $dah]);
                if (!$rows) {
                    continue; // panelden silinmiş ya da değiştirilmiş: işaretlenecek satır yok
                }
                foreach ($rows as $r) {
                    $acik = trim((string) $r['aciklama']);
                    if ($acik === $notMetni) {
                        continue;
                    }
                    if ($acik !== '') {
                        $notlar[] = "{$ad} {$birim} " . trim("{$tel} {$dah}") . " satırının açıklaması panelden yazılmış; eski hizmet binası hattı olarak işaretlenmedi, elle kontrol edin";
                        continue;
                    }
                    $db->update('kurum_numaralari', ['aciklama' => $notMetni, 'updated_at' => $now], 'id = :id', ['id' => (int) $r['id']]);
                    $degisen[$kid] = true;
                }
            }
        }

        $rakam = static fn (string $s): string => (string) preg_replace('/\D/', '', $s);
        foreach ($v['birlestir'] as [$eskiAd, $hedefAd, $eskiIlce, $beklenen]) {
            $eski = $db->fetch('SELECT * FROM kurumlar WHERE ad = ? AND il = ?', [$eskiAd, 'İstanbul']);
            if (!$eski) {
                continue; // birleştirilmiş ya da panelden silinmiş
            }
            $hedefId = $kurumId($hedefAd);
            if ($hedefId === 0) {
                $notlar[] = "{$hedefAd} kaydı bulunamadı; {$eskiAd} birleştirilmedi, elle kontrol edin";
                continue;
            }
            $eid = (int) $eski['id'];
            $nums = $db->fetchAll('SELECT * FROM kurum_numaralari WHERE kurum_id = ? ORDER BY sort_order, id', [$eid]);
            // Eski kurumda yalnız içerikteki numaralar (ya da hiç numara: panelden silinmiş) olmalı; panelden eklenmiş ya da değiştirilmiş numara
            // varsa birleştirilmez
            $gercek = array_map(static fn (array $n): string => implode('|', [(string) $n['birim'], (string) $n['telefon'], (string) $n['dahili'], (string) $n['aciklama']]), $nums);
            $numaraUygun = !array_diff($gercek, array_map(static fn ($b) => implode('|', $b), $beklenen));
            $alanlarAyni = (string) $eski['tur'] === 'diger' && (string) $eski['ilce'] === $eskiIlce && (string) $eski['kod'] === '' && (string) $eski['adres'] === ''
                && (string) $eski['eposta'] === '' && (string) $eski['web'] === '' && (string) $eski['aciklama'] === '' && (string) $eski['kaynak_turu'] === 'derleme'
                && (int) $eski['is_active'] === 1;
            if (!$alanlarAyni || !$numaraUygun) {
                $notlar[] = "{$eskiAd} panelden değiştirilmiş; {$hedefAd} ile birleştirilmedi (aynı birim), elle kontrol edin";
                continue;
            }
            $sira = (int) $db->value('SELECT MAX(sort_order) FROM kurum_numaralari WHERE kurum_id = ?', [$hedefId]);
            $hedefNo = array_map(static fn ($n) => $rakam((string) $n['telefon']) . '/' . $rakam((string) $n['dahili']),
                $db->fetchAll('SELECT telefon, dahili FROM kurum_numaralari WHERE kurum_id = ?', [$hedefId]));
            foreach ($nums as $n) {
                if (in_array($rakam((string) $n['telefon']) . '/' . $rakam((string) $n['dahili']), $hedefNo, true)) {
                    $db->query('DELETE FROM kurum_numaralari WHERE id = ?', [(int) $n['id']]); // GİB kaydında aynı numara zaten var
                    continue;
                }
                $sira += 10;
                $db->update('kurum_numaralari', ['kurum_id' => $hedefId, 'sort_order' => $sira, 'updated_at' => $now], 'id = :id', ['id' => (int) $n['id']]);
            }
            $db->query('UPDATE kurum_numara_talepleri SET kurum_id = ? WHERE kurum_id = ?', [$hedefId, $eid]);
            // Eski adres (bugünkü slug ve kendi geçmişi) GİB kurumuna yönlenir; slug sütunu 0075 öncesi kurulumda yoktur
            try {
                $sluglar = array_map('strval', array_column($db->fetchAll('SELECT slug FROM kurum_slug_gecmisi WHERE kurum_id = ?', [$eid]), 'slug'));
                $sluglar[] = (string) ($eski['slug'] ?? '') !== '' ? (string) $eski['slug'] : App\Core\KurumRehberi::slugUret($eskiAd);
                foreach (array_unique($sluglar) as $s) {
                    $db->query('DELETE FROM kurum_slug_gecmisi WHERE slug = ?', [$s]);
                    $db->query('INSERT INTO kurum_slug_gecmisi (slug, kurum_id, created_at) VALUES (?, ?, ?)', [$s, $hedefId, $now]);
                }
            } catch (\Throwable) {
            }
            $db->query('DELETE FROM kurumlar WHERE id = ?', [$eid]);
            $degisen[$hedefId] = true;
        }

        foreach (array_keys($degisen) as $kid) {
            $db->update('kurumlar', ['updated_at' => $now], 'id = :id', ['id' => $kid]);
        }
        foreach ($notlar as $not) {
            $detay = mb_substr('0135: ' . $not, 0, 500);
            if ($db->fetch("SELECT id FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail = ?", [$detay])) {
                continue;
            }
            $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => $detay, 'ip' => '', 'created_at' => $now]);
            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, $detay . "\n");
            }
        }
        Cache::clear();
        if (class_exists(\App\Core\Search::class)) {
            \App\Core\Search::flush();
        }
    },
];
