<?php
declare(strict_types=1);

/** VKN Doğrulama testleri (app/tools/vkn). dev/test-araclar.php tarafından yüklenir. */

use App\Tools\Earsiv\Validator as EarsivValidator;
use App\Tools\Vkn\VknCheck as Vkn;

// İçerikteki örnek: 9876543217 — adımlar ve Σp = 33, kontrol basamağı 7
$st = Vkn::steps('987654321');
$eq('vkn örnek x', array_column($st, 'x'), [8, 6, 4, 2, 0, 8, 6, 4, 2]);
$eq('vkn örnek p', array_column($st, 'p'), [1, 6, 8, 2, 0, 2, 3, 7, 4]);
$eq('vkn örnek Σp', array_sum(array_column($st, 'p')), 33);
$eq('vkn örnek basamak', Vkn::checkDigit('987654321'), 7);
$r = Vkn::check('9876543217');
$eq('vkn örnek geçerli', [$r['gecerli'], $r['mesaj']], [true, 'Kontrol basamağı algoritmaya uygun.']);
$r = Vkn::check('9876543210');
$eq('vkn örnek geçersiz', [$r['gecerli'], $r['beklenen'], $r['mesaj']], [false, 7, 'Kontrol basamağı tutmuyor: son hane 7 olmalıydı, 0 girildi.']);
// Kenar: tüm x değerleri 0 (Σp = 0 → basamak 0), baştaki sıfır, ayırıcılar
$eq('vkn Σp sıfır', Vkn::check('1234567890')['gecerli'], true);
$eq('vkn baştaki sıfır', Vkn::check('0123456789')['gecerli'], true);
$eq('vkn ayırıcılar', [Vkn::check(' 987 654-3217 ')['vkn'], Vkn::check('987.654.3217')['gecerli']], ['9876543217', true]);
// p = 9 kuralı: x = 9 → 9 × 2^n mod 9 = 0 → p = 9
$eq('vkn p=9 kuralı', Vkn::steps('000000000')[0]['p'], 9);
// Earsiv Validator ile tutarlılık
$tutarli = true;
foreach (['000000000', '111111111', '123456789', '987654321', '555000555', '090909090', '314159265'] as $f9) {
    for ($c = 0; $c <= 9; $c++) {
        $v = EarsivValidator::vkn($f9 . $c);
        if (Vkn::check($f9 . $c)['gecerli'] !== $v || $v !== ($c === Vkn::checkDigit($f9))) {
            $tutarli = false;
        }
    }
}
$eq('vkn earsiv ile aynı', $tutarli, true);
// Hatalar
$eq('vkn kısa', Vkn::check('123456789')['mesaj'], 'VKN 10 haneli olmalı. Girdiğiniz değer 9 hane.');
$eq('vkn 11 hane', Vkn::check('10000000146')['mesaj'], 'VKN 10 haneli olmalı. Girdiğiniz değer 11 hane; 11 haneli numaralar TC kimlik numarasıdır.');
$eq('vkn harf', Vkn::check('12345A7890')['mesaj'], 'VKN yalnızca rakamlardan oluşur; harf veya başka işaret içeremez.');
$eq('vkn boş', Vkn::check('   ')['mesaj'], 'VKN girin.');
$eq('vkn checkDigit hata', $err(fn () => Vkn::checkDigit('12')), 'Kontrol basamağı için 9 rakam gerekir.');
// Toplu kontrol
$b = Vkn::bulk("9876543217\n\n9876543210; 1234567890 ,abc\r\n");
$eq('vkn toplu', [count($b['satirlar']), $b['gecerli'], $b['gecersiz'], $b['kirpildi']], [4, 2, 2, false]);
$b = Vkn::bulk(implode("\n", array_fill(0, Vkn::MAX_SATIR + 5, '1234567890')));
$eq('vkn toplu sınır', [count($b['satirlar']), $b['kirpildi']], [Vkn::MAX_SATIR, true]);
// Düzeltme turu 1 (22.11.2026): kontrol basamağı tüm tek hane değişikliklerini yakalar (içerikteki ifade buna göre düzeltildi)
$yakalar = true;
foreach (['987654321', '123456789', '000000000', '555000555', '314159265', '090909090'] as $f9) {
    $v = $f9 . Vkn::checkDigit($f9);
    for ($i = 0; $i < 10; $i++) {
        for ($d = 0; $d <= 9; $d++) {
            if ((string) $d !== $v[$i] && Vkn::check(substr_replace($v, (string) $d, $i, 1))['gecerli']) {
                $yakalar = false;
            }
        }
    }
}
$eq('vkn tek hane hatası yakalanır', $yakalar, true);
$m = require ROOT_PATH . '/app/tools/vkn/meta.php';
$eq('vkn içerik', [
    str_contains($m['content'], 'tek hanelik hataların tamamını yakalamaz'),
    str_contains($m['content'], 'Kontrol basamağı tek hanelik yazım hatalarını yakalar; ancak bazı yer değiştirme hatalarını'),
    str_contains($m['content'], 'mükerrer 257'),
    str_contains(strip_tags($m['content']), 'Sıra No: 3; 29.08.2006 tarihli ve 26274 sayılı'), // künye Resmî Gazete'ye bağlı
    str_contains($m['content'], 'kaynak ve kontrol tarihi 22.11.2026'),
], [false, true, false, true, true]);
