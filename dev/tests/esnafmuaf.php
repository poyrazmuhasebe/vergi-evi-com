<?php
declare(strict_types=1);

/** Esnaf muaflığı ve basit usul kontrolü testleri — dev/test-araclar.php içinden yüklenir ($eq, $err). */

use App\Tools\Esnafmuaf\Calculator as Em;

$emMeta = require dirname(__DIR__, 2) . '/app/tools/esnafmuaf/meta.php';
$emP = ['asgari' => 33030.0, 'stopaj' => ['esnaf_9_6' => 2, 'esnaf_hurda' => 2, 'esnaf_mal' => 5, 'esnaf_hizmet' => 10]];
foreach ($emMeta['settings'] as [$k, $v]) {
    $emP[substr($k, strlen('esnafmuaf_'))] = (float) $v;
}
$eq('em meta = varsayılan', array_intersect_key($emP, Em::VARSAYILAN), Em::VARSAYILAN);
$emK = static fn (array $in) => Em::kontrol($in, $emP, 2026);

// İçerikteki örnekler
$r = $emK(['faaliyet' => 'ev', 'inet' => 250000.0]);
$eq('em örnek ev', [$r['kod'], $r['dayanak'], $r['gerekceler'][1]], ['muaf', 'GVK md. 9/6', 'İnternet satışınız 250.000,00 TL; sınır 2026 için brüt asgari ücretin yıllık tutarı olan 396.360,00 TL.']);
$eq('em örnek ev stopaj', str_contains($r['yukumlulukler'][1], 'evde üretilen ürünlerde %2.'), true);
$r = $emK(['faaliyet' => 'isyeri', 'bsb' => 'evet', 'nufus' => 'buyuk', 'grup' => 'alimsatim', 'kira' => 90000.0, 'alim' => 800000.0, 'satis' => 1000000.0]);
$eq('em örnek bakkal', [$r['kod'], $r['dayanak']], ['gercek', '10380 ve 10679 sayılı Cumhurbaşkanı Kararları, GVK md. 51/12']);
$r = $emK(['faaliyet' => 'isyeri', 'bsb' => 'hayir', 'grup' => 'hizmet', 'kira' => 48000.0, 'hizmet' => 520000.0]);
$eq('em örnek berber', $r['kod'], 'basit');
$r = $emK(['faaliyet' => 'isyeri', 'bsb' => 'hayir', 'grup' => 'hizmet', 'kira' => 48000.0, 'hizmet' => 640000.0]);
$eq('em örnek berber aşım', [$r['kod'], $r['baslik']], ['gecis', 'Bu yıl basit usul, 2027 yılından itibaren gerçek usul']);
$eq('em içerik örneği', str_contains($emMeta['content'], '396.360 TL') && str_contains($emMeta['content'], '640.000 TL'), true);

// Kenar: had tam sınırda (aşmıyor) ve 1 TL fazlası; 9/6 internet sınırı aşımı → 9/10; büyükşehirde gezici/pazar ve mahalle istisnası
$eq('em sınırda', $emK(['faaliyet' => 'isyeri', 'bsb' => 'hayir', 'grup' => 'hizmet', 'kira' => 60000.0, 'hizmet' => 600000.0])['kod'], 'basit');
$eq('em kira 1 TL fazla', $emK(['faaliyet' => 'isyeri', 'bsb' => 'hayir', 'grup' => 'hizmet', 'kira' => 60001.0, 'hizmet' => 1.0])['kod'], 'gercek');
$eq('em birlikte', $emK(['faaliyet' => 'isyeri', 'bsb' => 'hayir', 'grup' => 'alimsatim', 'alim' => 100000.0, 'satis' => 900000.0, 'hizmet' => 300001.0])['kod'], 'gecis');
$r = $emK(['faaliyet' => 'ev', 'inet' => 400000.0, 'isci' => false]);
$eq('em 9/6 aşım → izleyen yıl mükellef', [$r['kod'], $r['baslik'], str_contains(implode(' ', $r['yukumlulukler']), 'banka'), str_contains($r['gerekceler'][1], '2027 yılı Ocak ayı sonuna kadar GVK md. 9/10')], ['gecis', 'Bu yıl muaf (GVK md. 9/6), 2027 başından gelir vergisi mükellefi', false, true]);
$eq('em özel had notu', in_array(Em::OZEL_HAD_NOTU, $emK(['faaliyet' => 'isyeri', 'bsb' => 'hayir', 'grup' => 'alimsatim', 'satis' => 1000.0])['gerekceler'], true), true);
$r = $emK(['faaliyet' => 'evnet', 'hasilat' => 2100000.0, 'isci' => true]);
$eq('em 9/10 aşım', [$r['kod'], str_contains($r['yukumlulukler'][0], '%2')], ['gecis', true]);
$eq('em pazarcı büyükşehir', $emK(['faaliyet' => 'isyeri', 'bsb' => 'evet', 'nufus' => 'buyuk', 'grup' => 'alimsatim', 'pazarci' => true, 'satis' => 500000.0])['kod'], 'basit');
$eq('em mahalle istisnası', $emK(['faaliyet' => 'isyeri', 'bsb' => 'evet', 'nufus' => 'buyuk', 'grup' => 'lokanta', 'mahalle' => true, 'satis' => 500000.0])['kod'], 'basit');
$eq('em mahalle taksi', $emK(['faaliyet' => 'isyeri', 'bsb' => 'evet', 'nufus' => 'buyuk', 'grup' => 'yolcu', 'mahalle' => true, 'hizmet' => 500000.0])['kod'], 'gercek');
$eq('em gezici motorlu', $emK(['faaliyet' => 'gezici', 'motorlu' => true, 'bsb' => 'evet', 'nufus' => 'buyuk', 'grup' => 'alimsatim', 'satis' => 300000.0])['kod'], 'basit');
$eq('em gerçek usul mükellefi', $emK(['faaliyet' => 'ev', 'gercek' => true])['kod'], 'gercek');
$eq('em md51', $emK(['faaliyet' => 'isyeri', 'bsb' => 'hayir', 'grup' => 'hizmet', 'md51' => true, 'hizmet' => 1.0])['dayanak'], 'GVK md. 51');

// Hatalar
$eq('em hata faaliyet', $err(fn () => $emK(['faaliyet' => ''])), 'Faaliyetinizi seçin.');
$eq('em hata grup', $err(fn () => $emK(['faaliyet' => 'ev', 'isci' => true])), 'Basit usul kontrolü için faaliyet grubunuzu seçin.');
$eq('em hata nüfus', $err(fn () => $emK(['faaliyet' => 'isyeri', 'bsb' => 'evet', 'grup' => 'imalat', 'satis' => 1.0])), 'İlçenizin nüfusunun 30.000\'i aşıp aşmadığını seçin.');
$eq('em hata tutar', $err(fn () => $emK(['faaliyet' => 'isyeri', 'bsb' => 'hayir', 'grup' => 'hizmet'])), 'Basit usul hadleri için bu yılki mal alımı, satış veya hizmet hasılatı tutarlarından en az birini girin (yoksa 0 yazın).');
$eq('em hata alanı', [Em::hataAlani('İlçenizin nüfusunun 30.000\'i aşıp aşmadığını seçin.'), Em::hataAlani(Em::HATA_BSB), Em::hataAlani('Yıllık kira bedeli için 0 veya daha büyük bir tutar girin (ör. 250.000).')], ['nufus', 'bsb', 'kira']);
