<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;
use App\Core\Settings;

/*
 * Oran ve rehber sayfaları: gecikme zammı sayfasında %18 özel tecil (Seri: B Sıra No: 21, SGK 2026/24), cezalara gecikme zammı
 * kuralının 6183 md. 51/3'e göre düzeltilmesi ve SGK tecilinin 6183 md. 48'e bağlanması; Yİ-ÜFE tanımında on iki aylık ortalama;
 * fatura sınırı ve damga vergisi sayfalarında "2026'da" + güncel değer yer tutucusu yerine "bugün yürürlükteki" kalıbı; kâğıt fatura
 * anlatımında tarih aralığı; ticaret sicili harçları başlığında sabit yıl kalkar.
 * Hakkımızda ve ana sayfa tanımı yasaklı tanıtım kalıbından arınır. SGK tecil kaynağına 2026/24 Genelgesi, yapılandırma aracının
 * durum kontrol tarihine yeni tarama tarihi yazılır.
 *
 * Sayfa alanı yalnız bir önceki varsayılanı taşıyorsa (sha256 özeti) değişir; ayar değeri ve varsayılanı (default_value) yalnız
 * önceki varsayılana eşitse değişir. Panelden
 * değiştirilmiş değere dokunulmaz, audit_log'a not düşülür. Yeni metnin kaynağı database/content altındaki dosyalardır. İdempotent.
 */
return [
    'description' => 'Tecil, fatura sınırı, damga ve kâğıt fatura sayfaları; ticaret sicili başlığı; site tanımı; SGK tecil kaynağı ve yapılandırma kontrol tarihi',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $notlar = [];
        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        $sha = static fn (?string $s): string => hash('sha256', $norm($s));

        // [içerik dosyası, pages.section, slug, alan, önceki değerin özeti]
        $sayfalar = [
            ['oranlar', 'oranlar', 'yeniden-degerleme-orani', 'content', '18c49139501f0b4c37852882285dd16de44e35513edda8a0044635986b45fcce'],
            ['oranlar', 'oranlar', 'gecikme-zammi-ve-tecil-faizi-orani', 'content', '479a514dd29b677d7b7b6dd676618f7a0a2e67e91cdb281194e4240e2ee993b6'],
            ['oranlar', 'oranlar', 'fatura-duzenleme-siniri', 'content', 'f10cbc9da4cc109594e139f5604da2b1aa017fa64f8564ed51ecef4ae4d49ead'],
            ['oranlar', 'oranlar', 'damga-vergisi-oranlari', 'content', 'a09b34d3676c47fc4cd3b1c44ae97b7a85e15f8528e96be086cec9b1385cb962'],
            ['oranlar', 'oranlar', 'ticaret-sicili-harclari', 'title', '4dc13a95e4f2cceb098504008c45d33a850db56f980ca642b6d1982eab9bd668'],
            ['rehberler', 'rehber', 'kagit-fatura-kalkiyor-2027', 'content', '226f78af19fded04857cf858ff85ab2177ee51dbc85706134a2bba8a263d82bd'],
            ['rehberler', 'rehber', 'sahis-sirketi-nasil-kurulur', 'content', '971cb67a9fe38c75d38b22acfd020833d66879d34f55f501dc66417cb7caac88'],
            ['kurumsal-sayfalar', '', 'hakkimizda', 'content', '5fbe7d2379d25bb9e2e7e27cb40eeb3d583bdb38eff77e18844d935d7e8e5f13'],
        ];
        $kaynak = [];
        foreach ($sayfalar as [$dosya, $bolum, $slug, $alan, $eski]) {
            $kaynak[$dosya] ??= (array) require ROOT_PATH . '/database/content/' . $dosya . '.php';
            $yeni = (string) ($kaynak[$dosya][$slug][$alan === 'title' ? 0 : 1] ?? '');
            $row = $db->fetch('SELECT id, ' . ($alan === 'title' ? 'title' : 'content') . ' AS deger FROM pages WHERE slug = ? AND section = ?', [$slug, $bolum]);
            if (!$row || $yeni === '' || $norm((string) $row['deger']) === $norm($yeni)) {
                continue;
            }
            if ($sha((string) $row['deger']) === $eski) {
                $db->update('pages', [$alan === 'title' ? 'title' : 'content' => $yeni, 'updated_at' => $now], 'id = :id', ['id' => $row['id']]);
            } else {
                $notlar[] = "{$slug} sayfasının {$alan} alanı panelden değiştirilmiş; dokunulmadı, önerilen metin database/content/{$dosya}.php dosyasında";
            }
        }

        // Ayarlar: [anahtar, önceki varsayılanlar => yeni değer]
        $eskiTanim = 'Site Adı (alanadi.com), vergi, muhasebe, bordro ve SGK hesaplarını kolaylaştırmak için hazırlanmış ücretsiz, bağımsız bir çevrimiçi platformdur.';
        $yeniTanim = 'Site Adı (alanadi.com), vergi, muhasebe, bordro ve SGK hesapları için ücretsiz hesaplama araçları sunan bağımsız bir sitedir.';
        $ek = ' Resmî bir kurum ya da vergi dairesi değildir; Gelir İdaresi Başkanlığı, Sosyal Güvenlik Kurumu (SGK) ya da e-Devlet ile bir bağlantısı yoktur.';
        $ayarlar = [
            'home_tanim' => [$eskiTanim . $ek => $yeniTanim . $ek, $eskiTanim => $yeniTanim],
            'sgk_tecil_kaynak' => ['6183 s.K. md. 48 (7582 s.K.), 11414 s. CK, SGK 2026/15 Genelgesi' => '6183 s.K. md. 48 (7582 s.K.), 11414 s. CK, SGK 2026/15 ve 2026/24 Genelgeleri'],
            'yapilandirma_kontrol_tarihi' => ['2026-11-23' => '2026-12-15'],
        ];
        foreach ($ayarlar as $anahtar => $esleme) {
            // Paneldeki "varsayılana dön" değeri de yalnız eski varsayılansa yenisine geçer
            foreach ($esleme as $eski => $yeni) {
                $db->query('UPDATE settings SET default_value = ? WHERE skey = ? AND default_value = ?', [$yeni, $anahtar, (string) $eski]);
            }
            $mevcut = $db->value('SELECT svalue FROM settings WHERE skey = ?', [$anahtar]);
            if (!is_string($mevcut) || in_array($norm($mevcut), array_map($norm, $esleme), true)) {
                continue;
            }
            $hedef = null;
            foreach ($esleme as $eski => $yeni) {
                if ($norm($mevcut) === $norm((string) $eski)) {
                    $hedef = $yeni;
                    break;
                }
            }
            if ($hedef !== null) {
                $db->update('settings', ['svalue' => $hedef], 'skey = :k', ['k' => $anahtar]);
            } else {
                $notlar[] = "{$anahtar} ayarı panelden değiştirilmiş; dokunulmadı, önerilen değer dev/seed-data.php'de";
            }
        }

        foreach ($notlar as $not) {
            $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => mb_substr('0112: ' . $not, 0, 500), 'ip' => '', 'created_at' => $now]);
            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, "0112 not: {$not}\n");
            }
        }
        Settings::flush();
        Cache::clear();
    },
];
