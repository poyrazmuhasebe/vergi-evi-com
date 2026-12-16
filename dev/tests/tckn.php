<?php
declare(strict_types=1);

/** TCKN Doğrulama testleri (app/tools/tckn). dev/test-araclar.php tarafından yüklenir. */

use App\Tools\Earsiv\Validator as EarsivValidator;
use App\Tools\Tckn\TcknCheck as Tckn;

// İçerikteki örnek: 10000000146 → tek 2, çift 0, h10 = 4, h11 = 6
$r = Tckn::check('10000000146');
$eq('tckn örnek', [$r['gecerli'], $r['tek'], $r['cift'], $r['h10'], $r['h11']], [true, 2, 0, 4, 6]);
$eq('tckn örnek mesaj', $r['mesaj'], 'Numara TCKN algoritmasına uygun.');
$r = Tckn::check('10000000147');
$eq('tckn örnek 11. hane', [$r['gecerli'], $r['kurallar']['hane10'], $r['kurallar']['hane11'], $r['mesaj']], [false, true, false, '11. hane kuralı tutmuyor: 11. hane 6 olmalıydı, 7 girildi.']);
// Kenar: içerikteki negatif fark örneği (tek 3, çift 30 → 3 × 7 − 30 = −9 → 1)
$n9 = '190909131'; // tek: 1+0+0+1+1 = 3 · çift: 9+9+9+3 = 30
$n10 = $n9 . '1';
$full = $n10 . (array_sum(array_map('intval', str_split($n10))) % 10);
$r = Tckn::check($full);
$eq('tckn negatif fark', [$r['tek'], $r['cift'], $r['h10'], $r['gecerli']], [3, 30, 1, true]);
// Kenar: 0 ile başlama, boşluklu giriş
$eq('tckn sıfırla başlar', Tckn::check('01234567890')['mesaj'], 'TCKN 0 ile başlayamaz.');
$eq('tckn boşluklu', Tckn::check(' 100 000 001 46 ')['gecerli'], true);
$eq('tckn 10. hane', Tckn::check('10000000156')['mesaj'], '10. hane kuralı tutmuyor: 10. hane 4 olmalıydı, 5 girildi.');
// Earsiv Validator ile tutarlılık
$tutarli = true;
foreach (['10000000146', '10000000147', '10000000156', $full, '99999999990', '01234567890', '11111111110', '22222222220'] as $t) {
    if (Tckn::check($t)['gecerli'] !== EarsivValidator::tckn($t)) {
        $tutarli = false;
    }
}
$eq('tckn earsiv ile aynı', $tutarli, true);
// Hatalar
$eq('tckn 10 hane', Tckn::check('1234567890')['mesaj'], 'TCKN 11 haneli olmalı. Girdiğiniz değer 10 hane; 10 haneli numaralar vergi kimlik numarasıdır.');
$eq('tckn harf', Tckn::check('1000000014a')['mesaj'], 'TCKN yalnızca rakamlardan oluşur; harf veya başka işaret içeremez.');
$eq('tckn boş', Tckn::check('')['mesaj'], 'TCKN girin.');
// Düzeltme turu 1 (22.11.2026): içerik iddiaları kaynağa göre düzeltildi
$m = require ROOT_PATH . '/app/tools/tckn/meta.php';
$faq = implode(' ', array_column($m['faq'], 'a'));
$eq('tckn içerik', [
    str_contains($m['content'], 'mükerrer 257'),
    str_contains($m['content'] . $faq, 'aynı algoritmaya göre üretilir'),
    str_contains($m['content'] . $faq, 'aynı kontrol kurallarına göre üretilir;'),
    str_contains(strip_tags($m['content']), 'Sıra No: 3; 29.08.2006 tarihli ve 26274 sayılı'), // künye Resmî Gazete'ye bağlı
    str_contains($m['content'], 'kaynak ve kontrol tarihi 22.11.2026'),
], [false, false, false, true, true]);
