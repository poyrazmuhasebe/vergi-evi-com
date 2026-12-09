<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * Öncelikli 20 aracın içeriğinde:
 *  - İki soruyu tek başlıkta birleştiren H2'ler tek soruya iner; bir aracın H2'lerinde "… ve …" yapısı en çok bire düşer.
 *  - Gecikme zammı: belediye örneği gerçek bir taksit tarihine (31.05.2026 Pazar → 01.06.2026) taşınır, SSS'deki aynı örnek de;
 *    "kaydırma yapmaz" cümlesi formdaki "ilk iş gününe kaydır" kutusuna uygun yazılır; ecrimisil satırındaki teyit notu ve oran
 *    tablosunun eski sürüm tarihi kalkar. Rakam değiştiği için bu aracın content_updated_at değeri ilerler.
 *  - Emekli maaşı: 2008 öncesi hizmeti anlatan iki madde birleşir, kaynak paragrafında tek kontrol tarihi kalır.
 *  - MTV: "Araçta kasko değeri" cümlesi hesap formunu açıkça anar, kuralın dayanağı (197 s.K. geçici md. 8) eklenir.
 *  - Kira artışı: kaynağı sitede bulunmayan özel kapsamlı gösterge rakamı araç içeriğinden ve /oranlar/kira-artis-orani'dan çıkar.
 *
 * Değişiklik metnin yalnız ilgili parçasında yapılır, sayfanın geri kalanındaki panel düzenlemeleri korunur. Bir aracın parçalarından
 * biri bulunamazsa (panelden değiştirilmiş) o araca hiç dokunulmaz, audit_log'a not düşülür. Parça zaten yeni hâlindeyse atlanır;
 * idempotent. Yeni metnin kaynağı aracın meta.php'si ve database/content/oranlar.php'dir. code_sync özeti güncellenmez: içerik
 * meta.php ile aynı olduğunda panelin "Kod ile eşitle" ekranı açıldığında özet kendiliğinden kaydedilir.
 */
return [
    'description' => 'Araç içeriğinde çift soru ve "ve" yoğunluğu azalan başlıklar; gecikme zammı belediye örneği ve kaydırma cümlesi; emekli maaşı, MTV ve kira artışı metin düzeltmeleri',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $notlar = [];
        $norm = static fn (?string $s): string => str_replace("\r\n", "\n", (string) $s);
        $h2 = static fn (string $eski, string $yeni): array => ["<h2>{$eski}</h2>", "<h2>{$yeni}</h2>"];

        // Parçaları sırayla uygular. Eski parça tam bir kez geçiyorsa değişir; hiç geçmiyor ve yeni parça varsa zaten uygulanmıştır;
        // aksi hâlde metin panelden değiştirilmiştir ve null döner (hiçbir parça uygulanmaz).
        $uygula = static function (string $metin, array $parcalar): ?string {
            foreach ($parcalar as [$eski, $yeni]) {
                $adet = substr_count($metin, $eski);
                if ($adet === 1) {
                    $metin = str_replace($eski, $yeni, $metin);
                } elseif ($adet > 0 || !str_contains($metin, $yeni)) {
                    return null;
                }
            }
            return $metin;
        };

        $icerik = [
            'asgari-ucret-hesaplama' => [
                $h2('Asgari ücret işveren maliyeti: teşvikli ve teşviksiz', 'Asgari ücretlinin işverene maliyeti'),
                $h2('SGK tabanı ve hesaba girmeyen teşvikler', 'Hesaba girmeyen teşvikler'),
            ],
            'damga-vergisi-hesaplama' => [
                $h2('Kira ve hizmet sözleşmesinde damga vergisi tutarı', 'Sözleşme türüne göre damga vergisi tutarı'),
                $h2('Damga vergisini kim öder ve ne zaman beyan edilir?', 'Matrah, istisna ve ödeme'),
            ],
            'emekli-maasi-hesaplama' => [
                $h2('7.200 prim günü ve 65.000 TL ortalama kazançla emekli maaşı', '7.200 prim günüyle emekli maaşı (ortalama kazanç 65.000 TL)'),
                [
                    '<li>2008 öncesi hizmetiniz varsa aylık, 2008 öncesi ve sonrası süreler için ayrı ayrı hesaplanıp prim günü oranında birleştirilir. Eski dönem formülleri (506 sayılı Kanun ve 2000–2008 arası hükümler) farklı bağlama oranları kullanır; bu araç onları hesaplamaz.</li>',
                    '<li>2008 öncesi hizmetin aylığı eski kurallarla (4/a\'da 506 sayılı Kanun, 4/b\'de 1479 sayılı Kanun) ayrı hesaplanıp prim günü oranında birleştirilir; 4/b ayrıntısı yukarıda. Bu kısım hesaba girmez, sonuç eksik kalır.</li>',
                ],
                [
                    'md. 28\'dedir (kontrol tarihi 02.12.2026). Kaynak:',
                    'md. 28\'dedir. Kaynak:',
                ],
                [
                    've 7590 sayılı Kanun; kaynak ve kontrol tarihi 22.11.2026.',
                    've 7590 sayılı Kanun; kaynak ve kontrol tarihi 02.12.2026.',
                ],
            ],
            'emlak-vergisi-hesaplama' => [
                $h2('Kesin vergi değeri nereden öğrenilir, yeni binada ne değişir?', 'Kesin vergi değeri nereden öğrenilir?'),
            ],
            'enflasyon-hesaplama' => [
                $h2('Oranlar neden toplanmaz, 2025=100 bazı neyi değiştirir?', 'Enflasyon oranları neden toplanmaz?'),
                $h2('TÜFE ve Yİ-ÜFE düzeyleri nereden alınıyor?', 'Endeks düzeyleri nereden alınıyor?'),
                $h2('Yasal dayanak ve kapsam', 'Yasal dayanak'),
            ],
            'gecikme-zammi-hesaplama' => [
                $h2('Belediye alacakları ve alacak türüne göre gecikme zammı', 'Alacak türüne göre gecikme zammı'),
                [
                    '<td>2886 sayılı Kanun md. 75 (madde atfı ayrıca teyit edilmelidir)</td>',
                    '<td>2886 sayılı Kanun md. 75</td>',
                ],
                [
                    '<p>Belediyenin 10.000,00 TL\'lik emlak vergisi taksitinde vade 31.10.2026, ödeme 15.12.2026 olsun. 01.11–26.11.2026 arasındaki 26 gün %3,7 oranıyla (26 × 0,1234 = %3,2084) 320,84 TL; 27.11–15.12.2026 arasındaki 19 gün %3,2 oranıyla (19 × 0,1067 = %2,0273) 202,73 TL; toplam <strong>523,57 TL</strong>. Vadesi 30.11.2026 olan 2.500,00 TL\'lik taksit 30.01.2027\'de ödenirse 2 tam ay × %3,2 = %6,4, yani <strong>160,00 TL</strong> zam çıkar.</p>',
                    '<p>Belediyenin 10.000,00 TL\'lik emlak vergisi birinci taksitinin son günü 31.05.2026 Pazar olduğundan süre 01.06.2026 Pazartesi biter; borç 15.12.2026\'da ödensin. 02.06–26.11.2026 arasındaki 5 ay 25 gün %3,7 oranıyla (5 × 3,7 + 25 × 0,1234 = %21,585) 2.158,50 TL; 27.11–15.12.2026 arasındaki 19 gün %3,2 oranıyla (19 × 0,1067 = %2,0273) 202,73 TL; toplam <strong>2.361,23 TL</strong>. Bu sonuç "ilk iş gününe kaydır" kutusu işaretliyken çıkar; kutu boşsa vade 31.05.2026 sayılır ve zam 2.373,57 TL olur. Vadesi 30.11.2026 Pazartesi olan 2.500,00 TL\'lik ikinci taksit 30.01.2027\'de ödenirse 2 tam ay × %3,2 = %6,4, yani <strong>160,00 TL</strong> zam çıkar.</p>',
                ],
                [
                    'zam 160,42 + 101,46 = <strong>261,88 TL</strong>.',
                    'zam 1.079,25 + 101,46 = <strong>1.180,71 TL</strong>.',
                ],
                [
                    'sayfasında; araç vade tarihini sizden alır, son günün tatile denk gelmesi durumunda kaydırma yapmaz.</p>',
                    'sayfasında. Vade olarak girdiğiniz tarih, "ilk iş gününe kaydır" kutusu işaretlenmedikçe olduğu gibi kullanılır.</p>',
                ],
                [
                    '"tecil faizi ve gecikme zammı oranları" tablosundan (13.11.2025 sürümü) ve ilgili',
                    '"tecil faizi ve gecikme zammı oranları" tablosundan ve ilgili',
                ],
            ],
            'gelir-vergisi-dilimleri' => [
                $h2('Kümülatif vergi matrahı ve üst dilime geçiş', 'Kümülatif matrahla üst dilime geçiş'),
            ],
            'ihbar-tazminati-hesaplama' => [
                $h2('İhbar tazminatı nedir, nasıl hesaplanır?', 'İhbar tazminatı nasıl hesaplanır?'),
            ],
            'issizlik-maasi-hesaplama' => [
                $h2('İşsizlik maaşı nedir, kimler alabilir?', 'İşsizlik maaşını kimler alabilir?'),
                $h2('55.000 TL kazanç, 750 gün prim: aylık ve toplam ödenek', '750 gün primi olan çalışanın ödeneği (aylık kazanç 55.000 TL)'),
                $h2('Ödemenin kesildiği durumlar ve GSS primi', 'Ödenek hangi durumlarda kesilir?'),
                $h2('Yasal dayanak ve kaynaklar', 'Yasal dayanak'),
            ],
            'isten-cikis-hesaplama' => [
                $h2('Bildirimsiz fesih, istifa ve yüksek ücret: üç çıkış örneği', 'Üç çıkış örneği: bildirimsiz fesih, istifa, yüksek ücret'),
            ],
            'kdv-hesaplama' => [
                $h2('%20, %10 ve %1 KDV ile örnek tutarlar', 'KDV oranlarına göre örnek tutarlar'),
                $h2('Hesaplanan KDV, indirilecek KDV ve beyan', 'Ödenecek KDV nasıl bulunur?'),
                $h2('İskontolu ve çok kalemli faturada KDV', 'İskontolu ya da çok kalemli faturada KDV'),
            ],
            'kdv-tevkifat-hesaplama' => [
                $h2('Tevkif edilen KDV ve satıcıya ödenecek tutar formülü', 'Satıcıya ödenecek tutar formülü'),
                $h2('Tevkifatı kim uygular, hangi tutarın altında uygulanmaz?', 'Tevkifatı kim uygular?'),
            ],
            'kira-artis-orani-hesaplama' => [
                $h2('Kira zammı hesaplama: artış tutarı ve yeni kira', 'Kira zammı hesaplama formülü'),
                $h2('Kira artışında hangi TÜFE geçerli, %25 sınırı sürüyor mu?', 'Kira artışında hangi TÜFE oranı geçerli?'),
                [
                    'TÜFE göstergeleri (ör. Ekim 2026 için %30,45) kira artışı için kullanılmaz.',
                    'TÜFE göstergeleri kira artışında kullanılmaz.',
                ],
            ],
            'maas-hesaplama' => [
                $h2('Net maaş hesaplama örneği: asgari ücret ve 60.000 TL brüt', 'Asgari ücretten 60.000 TL brüte net maaş örnekleri'),
            ],
            'mtv-hesaplama' => [
                $h2('Yıllık MTV ve taksit tutarı formülü', 'Yıllık MTV formülü'),
                $h2('Elektrikli ve hibrit taşıtlar', 'Elektrikli taşıtta motor gücü, hibritte silindir hacmi'),
                $h2('Yeni tescil ve ikinci el devirde araç vergisi', 'Yıl içinde tescil ya da devirde araç vergisi'),
                [
                    'kasko değerinin %5\'ini aşarsa bir önceki satırın aynı yaş tutarı uygulanır. Araçta kasko değeri girerseniz bu kontrol yapılır.</li>',
                    'kasko değerinin %5\'ini aşarsa bir önceki satırın aynı yaş tutarı uygulanır (197 sayılı Kanun geçici md. 8). Hesap formuna kasko değerini girerseniz bu kontrol yapılır.</li>',
                ],
            ],
            'sgk-primi-hesaplama' => [
                $h2('Eksik günlü ay ve sınırlar', 'Eksik günlü ayda prim sınırları'),
                $h2('Teşvik şartları ve farklı oranlı sigortalılar', 'Teşvikten yararlanma şartları'),
            ],
            'yeniden-degerleme-hesaplama' => [
                $h2('Yeniden değerleme nedir, kimler yapabilir?', 'Yeniden değerlemeyi kimler yapabilir?'),
                $h2('537 Sıra No.lu Tebliğdeki makine örneği: hesap ve yevmiye kaydı', '537 Sıra No.lu Tebliğdeki makine örneği'),
                $h2('Özel fon ve elden çıkarma', 'Özel fon ne zaman kazanca eklenir?'),
                $h2('Yasal dayanak ve kaynaklar', 'Yasal dayanak'),
            ],
            'yillik-izin-hesaplama' => [
                $h2('Kaç gün izin hakkım var? Hizmet yılı ve yaş kuralı', 'Kaç gün izin hakkım var?'),
                $h2('İzin planı: bitiş ve işe dönüş tarihi', 'İzin planında işe dönüş günü'),
                $h2('Kullanılmayan izin ücreti ve kesintileri', 'Kullanılmayan izin ücreti'),
                $h2('Yasal dayanak ve kaynaklar', 'Yasal dayanak'),
            ],
        ];
        // SSS sütunu JSON (JSON_UNESCAPED_UNICODE); parçada kaçışlanacak karakter yok.
        $sss = [
            'gecikme-zammi-hesaplama' => [
                [
                    'Örneğin vadesi 31.10.2026 olan 10.000 TL taksit 15.12.2026\'da ödenirse zam 523,57 TL olur (26 gün %3,7, 19 gün %3,2 oranıyla).',
                    'Örneğin 2026 birinci taksitinin son günü 31.05.2026 Pazar olduğundan süre 01.06.2026 Pazartesi biter; 10.000 TL taksit 15.12.2026\'da ödenirse zam 2.361,23 TL olur (5 ay 25 gün %3,7, 19 gün %3,2 oranıyla).',
                ],
            ],
        ];
        $tarihIlerler = ['gecikme-zammi-hesaplama'];

        foreach ($icerik as $slug => $parcalar) {
            $row = $db->fetch('SELECT id, content, faq_json FROM tools WHERE slug = ?', [$slug]);
            if (!$row) {
                continue;
            }
            $eskiIcerik = $norm($row['content']);
            $eskiSss = $norm($row['faq_json']);
            $yeniIcerik = $uygula($eskiIcerik, $parcalar);
            $yeniSss = isset($sss[$slug]) ? $uygula($eskiSss, $sss[$slug]) : $eskiSss;
            if ($yeniIcerik === null || $yeniSss === null) {
                $notlar[] = "{$slug} içeriği ya da SSS'si panelden değiştirilmiş; dokunulmadı, önerilen metin aracın meta.php dosyasında (Kod ile eşitle ile karşılaştırın)";
                continue;
            }
            $set = [];
            if ($yeniIcerik !== $eskiIcerik) {
                $set['content'] = $yeniIcerik;
                if (in_array($slug, $tarihIlerler, true)) {
                    $set['content_updated_at'] = $now;
                }
            }
            if ($yeniSss !== $eskiSss) {
                $set['faq_json'] = $yeniSss;
            }
            if ($set) {
                $db->update('tools', $set + ['updated_at' => $now], 'id = :id', ['id' => $row['id']]);
            }
        }

        $sayfa = $db->fetch("SELECT id, content FROM pages WHERE slug = 'kira-artis-orani' AND section = 'oranlar'");
        if ($sayfa) {
            $metin = $norm($sayfa['content']);
            $yeni = $uygula($metin, [[
                'Bazı haberlerde bu değerler kira artış oranı gibi verilebilir; örneğin Ekim 2026 için özel kapsamlı B göstergesinin 12 aylık ortalaması %30,45\'tir. Kira artışında',
                'Bazı haberlerde bu değerler kira artış oranı gibi verilebilir. Kira artışında',
            ]]);
            if ($yeni === null) {
                $notlar[] = '/oranlar/kira-artis-orani içeriği panelden değiştirilmiş; özel kapsamlı gösterge örneğini database/content/oranlar.php\'deki metinle elle eşitleyin';
            } elseif ($yeni !== $metin) {
                $db->update('pages', ['content' => $yeni, 'updated_at' => $now], 'id = :id', ['id' => $sayfa['id']]);
            }
        }

        foreach ($notlar as $not) {
            $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => mb_substr('0105: ' . $not, 0, 500), 'ip' => '', 'created_at' => $now]);
            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, "0105 not: {$not}\n");
            }
        }
        Cache::clear();
    },
];
