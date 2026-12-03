<?php
declare(strict_types=1);

/**
 * IBAN Doğrulama aracı: TR IBAN (26 karakter) ve yabancı IBAN'lar için ISO 13616 mod-97 kontrolü, 4'lü biçimlendirme,
 * TR banka kodundan banka adı ve (geçerli IBAN'da, listede varsa) SWIFT/BIC kodu (Banks.php; BIC'ler ikincil kaynaktan, uyarıyla). JS kapalıyken form GET ile gönderilir ve sonuç sunucuda hesaplanır;
 * değer veritabanına yazılmaz.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Iban\Banks;
use App\Tools\Iban\IbanCheck;

return [
    'module' => 'iban',
    'render' => static function (Request $req, array $tool, array $data): void {
        $ibanRaw = mb_substr($req->str('iban'), 0, 60);
        $sonuc = $ibanRaw !== '' ? IbanCheck::check($ibanRaw) : null;
        if ($ibanRaw !== '') {
            $data['seo']->robots = 'noindex,follow';
        }
        $banks = Banks::LIST;
        $bankSource = Banks::SOURCE;
        $bics = Banks::BIC;
        View::display('tool:iban/index', $data + compact('ibanRaw', 'sonuc', 'banks', 'bankSource', 'bics'));
    },
];
