<?php
declare(strict_types=1);

/** IBAN Doğrulama testleri (app/tools/iban). dev/test-araclar.php tarafından yüklenir. */

use App\Tools\Iban\Banks;
use App\Tools\Iban\IbanCheck as Iban;

// İçerikteki örnek: TR33 0006 1005 1978 6457 8413 26 → sayısal dizi ve parça parça mod 97
$eq('iban örnek sayısal', Iban::numeric('TR330006100519786457841326'), '0006100519786457841326292733');
$eq('iban örnek parçalar', [Iban::mod97('000610051'), Iban::mod97('189786457'), Iban::mod97('408413262'), Iban::mod97('92733')], [18, 40, 0, 1]);
$r = Iban::check('TR33 0006 1005 1978 6457 8413 26');
$eq('iban örnek', [$r['gecerli'], $r['kalan'], $r['bicimli'], $r['bankaKodu'], $r['banka'], $r['rezerv'], $r['hesapNo']],
    [true, 1, 'TR33 0006 1005 1978 6457 8413 26', '00061', null, '0', '0519786457841326']);
$r = Iban::check('TR330006100519786457841327');
$eq('iban örnek hatalı', [$r['gecerli'], $r['kalan'], $r['mesaj']], [false, 28, "Kontrol basamakları tutmuyor (mod 97 sonucu 28, 1 olmalı). IBAN'da yazım hatası olabilir."]);
// Banka adı: kontrol basamağı hesaplanmış Ziraat (00010) IBAN'ı, küçük harfle girilmiş
$kk = static fn (string $body): string => str_pad((string) (98 - Iban::mod97(Iban::numeric('TR00' . $body))), 2, '0', STR_PAD_LEFT);
$body = '000100' . '0000000000000001';
$r = Iban::check('tr' . $kk($body) . $body);
$eq('iban banka adı', [$r['gecerli'], $r['banka']], [true, 'T.C. Ziraat Bankası']);
// Kenar: yabancı IBAN (DE 22, GB 22), "IBAN" önekli, rezerv alanı uyarısı
$eq('iban DE', Iban::check('DE89 3704 0044 0532 0130 00')['gecerli'], true);
$eq('iban GB', Iban::check('GB82 WEST 1234 5698 7654 32')['gecerli'], true);
$eq('iban önek', Iban::check('IBAN TR33 0006 1005 1978 6457 8413 26')['gecerli'], true);
$body = '000101' . '0000000000000001';
$r = Iban::check('TR' . $kk($body) . $body);
$eq('iban rezerv uyarı', [$r['gecerli'], $r['uyari']], [true, "TR IBAN'ında 10. karakter (rezerv alanı) normalde 0'dır; burada 1 yazılmış."]);
// Hatalar
$eq('iban kısa', Iban::check('TR33 0006 1005 1978 6457 8413')['mesaj'], 'IBAN 26 karakter olmalı. Girdiğiniz değer 24 karakter.');
$eq('iban DE uzun', Iban::check('DE89370400440532013000 1')['mesaj'], "DE IBAN'ı 22 karakter olmalı. Girdiğiniz değer 23 karakter.");
$eq('iban ülke yok', Iban::check('XX12345678')['mesaj'], 'XX ülke kodu, aracın kullandığı SWIFT IBAN ülke listesinde yok. Ülke kodunu kontrol edin.');
$eq('iban başlangıç', Iban::check('1234567890')['mesaj'], 'IBAN iki harfli ülke kodu ve iki haneli kontrol numarasıyla başlamalı (ör. TR12).');
$eq('iban TR harf', Iban::check('TR33000610051978645784132A')['mesaj'], "TR IBAN'ında ülke kodundan sonra yalnızca rakam bulunur.");
$eq('iban Türkçe karakter', Iban::check('TR33 0006 1005 1978 6457 8413 2İ')['gecerli'], false);
$eq('iban boş', Iban::check('')['mesaj'], 'IBAN girin.');
// Banka listesi biçimi: 5 hane, 0 ile başlar
$eq('iban banka kodları', array_values(array_filter(array_keys(Banks::LIST), static fn ($k) => !preg_match('/^0\d{4}$/', (string) $k))), []);
// Düzeltme turu 1 (22.11.2026)
// SWIFT IBAN Registry: 89 ülke; son yıllarda eklenen 12 ülke tabloda, mevcut uzunluklar değişmedi
$eq('iban ülke sayısı', count(Iban::LENGTHS), 89);
$eq('iban yeni ülkeler', array_intersect_key(Iban::LENGTHS, array_flip(['RU', 'LY', 'SD', 'BI', 'DJ', 'SO', 'NI', 'MN', 'FK', 'OM', 'YE', 'HN'])),
    ['BI' => 27, 'DJ' => 27, 'FK' => 18, 'HN' => 28, 'LY' => 25, 'MN' => 20, 'NI' => 28, 'OM' => 23, 'RU' => 33, 'SD' => 18, 'SO' => 23, 'YE' => 30]);
$eq('iban tablo sıralı', array_keys(Iban::LENGTHS), (static function () { $k = array_keys(Iban::LENGTHS); sort($k); return $k; })());
$r = Iban::check('RU0304452522540817810538091310419');
$eq('iban RU geçerli', [$r['gecerli'], $r['beklenenUzunluk'], $r['kalan']], [true, 33, 1]);
$eq('iban RU kısa', Iban::check('RU030445252254081781053809131041')['mesaj'], "RU IBAN'ı 33 karakter olmalı. Girdiğiniz değer 32 karakter.");
// Normalizasyon JS ile aynı: yalnızca ASCII harf büyütülür; Türkçe 'ı'/'ş' ve 'ß' karakter hatası verir
$eq('iban ascii büyütme', [Iban::normalize('tr33 0006'), Iban::normalize('ıban tr33'), Iban::normalize('ß')], ['TR330006', 'ıBANTR33', 'ß']);
$eq('iban ı hatası', Iban::check('ıban TR33 0006 1005 1978 6457 8413 26')['mesaj'], 'IBAN yalnızca harf ve rakamlardan oluşur; Türkçe karakter veya noktalama içeremez.');
// Bölünmez boşluk (web'den kopyalama) ayırıcı sayılır
$eq('iban bölünmez boşluk', Iban::check("TR33\u{00A0}0006\u{202F}1005 1978-6457 8413 26")['gecerli'], true);
// JS betiği aynı kuralları kullanıyor
$js = (string) file_get_contents(ROOT_PATH . '/app/tools/iban/views/index.php')
    . (string) file_get_contents(ROOT_PATH . '/assets/js/tools/iban.js'); // görünüm + araç betiği (satır içi betik yok, CSP)
$eq('iban JS ascii büyütme', [str_contains($js, ".replace(/[a-z]/g, (c) => c.toUpperCase())"), str_contains($js, 'String(v).replace(/[ \t\n\r\f\x0B\u00A0\u202F\-]+/g, ' . "'')"), str_contains($js, "ülke kodu, aracın kullandığı SWIFT IBAN ülke listesinde yok. Ülke kodunu kontrol edin.")], [true, true, true]);
// Banka tablosu: TCMB FAST Katılımcı Listesi 2026'daki 38 banka; yeni kodlar
$eq('iban banka sayısı', count(Banks::LIST), 38);
$eq('iban yeni banka kodları', [Banks::name('00157'), Banks::name('00161'), Banks::name('00214'), Banks::name('00100'), Banks::name('00150')],
    ['Enpara Bank', 'Aytemiz Yatırım Bankası', 'Dünya Katılım Bankası', null, null]);
// İçerik: tebliğ künyesi
$m = require ROOT_PATH . '/app/tools/iban/meta.php';
$eq('iban içerik tebliğ', [str_contains($m['content'], 'Sayı: 2008/6; 10.10.2008 tarihli ve 27020 sayılı'), str_contains($m['content'], '89 ülke'), str_contains($m['content'], 'Son kontrol: Kasım 2026')], [true, true, false]);

// Kip (02.12.2026): SWIFT/BIC gösterimi — docs/arastirma/yeni-araclar/kip-iban-swift.md §4 test vakaları
$ib = static fn (string $v): array => array_intersect_key(Iban::check($v), array_flip(['gecerli', 'banka', 'bic', 'bic11']));
$eq('iban BIC Garanti', $ib('TR63 0006 2000 0000 0000 1234 56'), ['gecerli' => true, 'banka' => 'Türkiye Garanti Bankası', 'bic' => 'TGBATRIS', 'bic11' => 'TGBATRISXXX']);
$eq('iban BIC QNB', $ib('TR350011100000000000123456'), ['gecerli' => true, 'banka' => 'QNB Bank', 'bic' => 'FNNBTRIS', 'bic11' => 'FNNBTRISXXX']);
$eq('iban BIC Albaraka', $ib('TR240020300000000000123456'), ['gecerli' => true, 'banka' => 'Albaraka Türk Katılım Bankası', 'bic' => 'BTFHTRIS', 'bic11' => 'BTFHTRISXXX']);
$eq('iban BIC yok (Fups)', $ib('TR630015900000000000123456'), ['gecerli' => true, 'banka' => 'Fups Bank', 'bic' => null, 'bic11' => null]);
$eq('iban BIC kod listede yok', $ib('TR330006100519786457841326'), ['gecerli' => true, 'banka' => null, 'bic' => null, 'bic11' => null]);
$eq('iban BIC geçersizde gösterilmez', $ib('TR630006200000000000123457'), ['gecerli' => false, 'banka' => 'Türkiye Garanti Bankası', 'bic' => null, 'bic11' => null]);
$eq('iban BIC yabancıda gösterilmez', $ib('DE89370400440532013000'), ['gecerli' => true, 'banka' => null, 'bic' => null, 'bic11' => null]);
// Liste: yalnız LIST'teki bankalar, BIC8 biçimi (4 harf + TR + 2 karakter), [DOĞRULA] bankalar yok
$eq('iban BIC listesi kodları', array_values(array_diff(array_keys(Banks::BIC), array_keys(Banks::LIST))), []);
$eq('iban BIC biçimi', array_keys(array_filter(Banks::BIC, static fn ($b) => !preg_match('/^[A-Z]{4}TR[A-Z0-9]{2}$/', $b))), []);
$eq('iban BIC doğrulanmayanlar yok', array_values(array_intersect(['00060', '00152', '00153', '00154', '00157', '00158', '00159', '00160', '00161', '00212', '00213', '00214'], array_keys(Banks::BIC))), []);
$eq('iban BIC sayısı', count(Banks::BIC), 26);
$eq('iban JS BIC', [str_contains($js, "o.bic11 = bic + 'XXX'"), str_contains((string) file_get_contents(ROOT_PATH . '/assets/js/tools/iban.js'), "if (o.gecerli && typeof bic === 'string')")], [true, true]);
$m = require ROOT_PATH . '/app/tools/iban/meta.php';
$eq('iban içerik BIC uyarısı', [str_contains($m['content'], 'TGBATRIS'), str_contains($m['content'], 'bankanızdan teyit edin')], [true, true]);
$eq('iban gömülmez', in_array('iban', App\Core\Embed::EXCLUDED_MODULES, true), true);
