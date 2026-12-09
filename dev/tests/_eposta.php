<?php
declare(strict_types=1);

/**
 * E-posta altyapısı (App\Core\Mailer, Yönetim → E-posta): adres doğrulama, maskeleme, CRLF (başlık enjeksiyonu) reddi,
 * RFC 2047 kodlama (çözülünce aynı metin, ≤ 76 karakterlik satırlar, çok baytlı karakter bölünmez), multipart/alternative
 * yapısı, Message-ID/Date, file taşıması (.eml test önbelleğine), şablon kaçışlama, migration 0042 ayarları, DNS denetimi
 * (sahte çözümleyiciyle), panel rotası ve menü dosyası. Gerçek SMTP gönderimi YAPILMAZ.
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Controllers\Admin\EpostaController;
use App\Core\Config;
use App\Core\Mailer;
use App\Core\Settings;

// --- Adres doğrulama ve maskeleme
$eq('eposta: adres doğrulama', [
    Mailer::isValidAddress('ali@alanadi.com'), Mailer::isValidAddress('a.b+c@ornek.com.tr'), Mailer::isValidAddress(''),
    Mailer::isValidAddress("ali@ornek.com\r\nBcc: x@y.com"), Mailer::isValidAddress('ali@ornek.com>'), Mailer::isValidAddress('ali ornek@x.com'),
    Mailer::isValidAddress('ali'), Mailer::isValidAddress(str_repeat('a', 250) . '@x.com'),
], [true, true, false, false, false, false, false, false]);
$eq('eposta: maskeleme', [Mailer::mask('ahmet@ornek.com'), Mailer::mask('x'), Mailer::maskText('550 <veli@ornek.com>: yok')],
    ['a***@ornek.com', '***', '550 <v***@ornek.com>: yok']);

// --- CRLF enjeksiyonu: başlık değerlerinde satır sonu reddedilir
$red = static function (callable $f): bool {
    try {
        $f();
        return false;
    } catch (\InvalidArgumentException) {
        return true;
    }
};
$eq('eposta: CRLF reddi', [
    $red(static fn () => Mailer::build('ali@ornek.com', "Konu\r\nBcc: kurban@ornek.com", 'metin')),
    $red(static fn () => Mailer::build('ali@ornek.com', "Konu\nX: y", 'metin')),
    $red(static fn () => Mailer::build("ali@ornek.com\r\nBcc: k@ornek.com", 'Konu', 'metin')),
    $red(static fn () => Mailer::build('ali@ornek.com', 'Konu', 'metin', null, ['reply_to' => "a@b.com\nBcc: c@d.com"])),
    $red(static fn () => Mailer::build('ali@ornek.com', 'Konu', 'metin', null, ['from_name' => "Ad\r\nBcc: c@d.com"])),
    $red(static fn () => Mailer::build('ali@ornek.com', 'Konu', 'metin', null, ['to_name' => "Ad\0"])),
    $red(static fn () => Mailer::encodeHeader("Şube\r\nX: y")),
    $red(static fn () => Mailer::build('ali@ornek.com', 'Konu', "Gövde\r\nBcc: serbest (gövdede satır sonu olağan)")),
], [true, true, true, true, true, true, true, false]);
$eq('eposta: send() geçersiz girdide false', [Mailer::send("a@b.com\r\nBcc: c@d.com", 'K', 'm'), Mailer::lastError() !== ''], [false, true]);

// --- RFC 2047 kodlama
$konu = 'Parola sıfırlama isteği — Site Adı: ğüşöçİı ' . str_repeat('ş', 40);
$enc = Mailer::encodeHeader($konu);
$satirlarKisa = true;
foreach (explode("\r\n", 'Subject: ' . $enc) as $l) {
    $satirlarKisa = $satirlarKisa && strlen($l) <= 78;
}
$eq('eposta: RFC 2047 çözülünce aynı', [iconv_mime_decode('Subject: ' . $enc, 0, 'UTF-8'), $satirlarKisa, preg_match('/^[\x20-\x7E\r\n]*$/', $enc) === 1],
    ['Subject: ' . $konu, true, true]);
$eq('eposta: ASCII başlık olduğu gibi', [Mailer::encodeHeader('Test e-postasi'), Mailer::encodeHeader('=?x?=') !== '=?x?='], ['Test e-postasi', true]);
$eq('eposta: gönderici biçimi', [
    Mailer::formatAddress('noreply@alanadi.com', 'Site Adi'), Mailer::formatAddress('a@b.com'), Mailer::formatAddress('a@b.com', 'A "B"'),
    str_starts_with(Mailer::formatAddress('a@b.com', 'Şirket'), '=?UTF-8?B?'),
], ['"Site Adi" <noreply@alanadi.com>', 'a@b.com', '"A \\"B\\"" <a@b.com>', true]);

// --- İleti yapısı
$m = Mailer::build('ali@ornek.com', 'Deneme ğüş', "Merhaba\n.\nnokta satırı\nçok uzun " . str_repeat('ğ', 80), '<p>Merhaba</p>', ['reply_to' => 'destek@alanadi.com']);
[$hdr, $gvd] = explode("\r\n\r\n", $m['data'], 2);
$hdr = str_replace("\r\n", "\n", $hdr);
$eq('eposta: başlıklar', [
    (bool) preg_match('/^Date: \w{3}, \d{1,2} \w{3} \d{4} \d\d:\d\d:\d\d [+-]\d{4}$/m', $hdr),
    (bool) preg_match('/^Message-ID: <[0-9a-f]{24}\.\d+@alanadi\.com>$/m', $hdr),
    (bool) preg_match('/^From: =\?UTF-8\?B\?U2l0ZSBBZMSx\?= <noreply@alanadi\.com>$/m', $hdr),
    (bool) preg_match('/^To: ali@ornek\.com$/m', $hdr),
    (bool) preg_match('/^Reply-To: destek@alanadi\.com$/m', $hdr),
    (bool) preg_match('/^MIME-Version: 1\.0$/m', $hdr),
    (bool) preg_match('/^Content-Type: multipart\/alternative; boundary="(=_ve_[0-9a-f]{20})"$/m', $hdr, $bm),
    $m['envelope_from'],
    !str_contains(str_replace("\r\n", '', $m['data']), "\n"),
], [true, true, true, true, true, true, true, 'noreply@alanadi.com', true]);
$b = $bm[1] ?? 'x';
$eq('eposta: multipart parçaları', [
    substr_count($gvd, '--' . $b . "\r\n"), substr_count($gvd, '--' . $b . "--\r\n"),
    str_contains($gvd, "Content-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: quoted-printable"),
    str_contains($gvd, "Content-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: quoted-printable"),
    max(array_map('strlen', explode("\r\n", $gvd))) <= 76,
], [2, 1, true, true, true]);
$parca = explode('--' . $b, $gvd)[1];
$eq('eposta: düz metin parça çözülür', str_replace("\r\n", "\n", quoted_printable_decode(explode("\r\n\r\n", $parca, 2)[1])),
    "Merhaba\n.\nnokta satırı\nçok uzun " . str_repeat('ğ', 80) . "\n");
$tek = Mailer::build('ali@ornek.com', 'K', 'yalnız metin');
$eq('eposta: tek parça düz metin', [str_contains($tek['data'], "Content-Type: text/plain; charset=UTF-8\r\n"), str_contains($tek['data'], 'multipart')], [true, false]);

// --- Şablon: kaçışlama, yalnız http(s) bağlantı
$t = Mailer::template('Başlık <b>', "Satır 1 <script>\n\nParagraf 2", ['link' => 'https://alanadi.com/x?a=1&b=2', 'link_label' => 'Aç']);
$t2 = Mailer::template('B', 'M', ['link' => 'javascript:alert(1)']);
$eq('eposta: şablon', [
    str_contains($t['html'], '&lt;script&gt;'), str_contains($t['html'], '<script>'), str_contains($t['html'], 'href="https://alanadi.com/x?a=1&amp;b=2"'),
    str_contains($t['text'], "Aç:\nhttps://alanadi.com/x?a=1&b=2"), str_contains($t['text'], 'Başlık <b>'), str_contains($t2['html'] . $t2['text'], 'javascript:'),
], [true, false, true, true, true, false]);

// --- file taşıması (test kipinde test önbelleğine yazar; gerçek gönderim yok)
$mailKeep = Config::get('mail');
$ref = new ReflectionProperty(Config::class, 'items');
$items = $ref->getValue();
$items['mail'] = ['transport' => 'file'];
$ref->setValue(null, $items);
$ok = Mailer::sendTemplate('alici@ornek.com', 'Dosya testi ş', 'Başlık', 'Gövde metni');
$dosya = Mailer::lastFile();
$icerik = is_file($dosya) ? (string) file_get_contents($dosya) : '';
$eq('eposta: file taşıması', [
    $ok, Mailer::transport(), str_starts_with($dosya, STORAGE_PATH . Config::testCacheDir() . '/mail-out/'), str_ends_with($dosya, '.eml'),
    str_starts_with($icerik, "X-Envelope-From: <noreply@alanadi.com>\r\nX-Envelope-To: <alici@ornek.com>\r\n"),
    is_file(dirname($dosya) . '/.htaccess'),
], [true, 'file', true, true, true, true]);
// Günlükte alıcı maskeli, içerik yok
$gunluk = (string) @file_get_contents(App\Core\Logger::dir() . '/app-' . date('Y-m') . '.log');
$eq('eposta: günlükte açık adres/içerik yok', [str_contains($gunluk, 'alici@ornek.com'), str_contains($gunluk, 'Gövde metni'), str_contains($gunluk, 'a***@ornek.com')], [false, false, true]);
if (is_file($dosya)) {
    @unlink($dosya);
}
// Test kipinde config smtp olsa da ileti dosyaya yazılır (test koşusu ağ postası göndermez)
$items['mail'] = ['transport' => 'smtp', 'host' => '127.0.0.1', 'port' => 1, 'timeout' => 2];
$ref->setValue(null, $items);
$eq('eposta: test kipinde smtp yapılandırması dosyaya yazar', [Mailer::transport(), Mailer::send('alici@ornek.com', 'K', 'm'), Mailer::lastFile() !== ''], ['file', true, true]);
@unlink(Mailer::lastFile());
// SMTP: kapalı bir porta bağlanma hatası yakalanır (ileti gönderilmez; SMTP yolu doğrudan çağrılır)
$smtpHata = '';
try {
    (new ReflectionMethod(Mailer::class, 'smtpSend'))->invoke(null, Mailer::build('alici@ornek.com', 'K', 'm'));
} catch (\RuntimeException $e) {
    $smtpHata = $e->getMessage();
}
$eq('eposta: bağlantı hatası yakalanır', [str_contains($smtpHata, 'bağlanılamadı'), Mailer::probe()['ok']], [true, false]);
$items['mail'] = $mailKeep;
if ($mailKeep === null) {
    unset($items['mail']);
}
$ref->setValue(null, $items);

// --- Migration 0042 ayarları ve gönderici seçimi
Settings::flush();
$eq('eposta: varsayılan ayarlar', [Settings::get('mail_from'), Settings::get('mail_from_name'), Mailer::fromAddress(), Mailer::fromName()],
    ['noreply@alanadi.com', 'Site Adı', 'noreply@alanadi.com', 'Site Adı']);
$db = App\Core\Database::instance();
$eq('eposta: ayarlar Site Ayarları ekranında görünmez', $db->value("SELECT COUNT(*) FROM settings WHERE skey IN ('mail_from','mail_from_name') AND label = ''"), 2);
Settings::set('mail_from', "kotu\r\n@x");
$eq('eposta: geçersiz ayar → varsayılan', Mailer::fromAddress(), 'noreply@alanadi.com');
Settings::set('mail_from', 'noreply@alanadi.com');

// --- DNS denetimi (sahte çözümleyici)
$dkimP = 'MIIBIjANBgkqhkiG9w0BAQEFAAOCAQ8AMIIBCgKCAQEAtest';
$items = $ref->getValue();
$items['mail'] = ['dkim_public_key' => $dkimP];
$ref->setValue(null, $items);
$iyi = static fn (string $n, string $t): array => match ($t . ' ' . $n) {
    'TXT alanadi.com' => ['v=spf1 ip4:203.0.113.10 -all', 'google-site-verification=abc'],
    'TXT posta._domainkey.alanadi.com' => ['v=DKIM1; h=sha256; k=rsa; p=' . $dkimP],
    'TXT _dmarc.alanadi.com' => ['v=DMARC1; p=none; rua=mailto:dmarc@alanadi.com'],
    'MX alanadi.com' => ['10 mail.alanadi.com'],
    'A mail.alanadi.com' => ['203.0.113.10'],
    'PTR 203.0.113.10' => ['mail.alanadi.com'],
    default => [],
};
$simdiki = static fn (string $n, string $t): array => match ($t . ' ' . $n) {
    'TXT alanadi.com' => ['v=spf1 -all', 'google-site-verification=abc'],
    'TXT _dmarc.alanadi.com' => ['v=DMARC1; p=reject'],
    'MX alanadi.com' => ['0 '],
    'PTR 203.0.113.10' => ['sunucu.ornek-hosting.test'],
    default => [],
};
$durumlar = static fn (array $c): array => array_map(static fn ($r) => $r['status'], $c);
$eq('eposta: DNS denetimi (hazır)', $durumlar(EpostaController::dnsChecks($iyi)),
    ['spf' => 'ok', 'dkim' => 'ok', 'dmarc' => 'ok', 'mx' => 'ok', 'a' => 'ok', 'ptr' => 'ok']);
$eq('eposta: DNS denetimi (bugünkü Hostinger varsayılanı)', $durumlar(EpostaController::dnsChecks($simdiki)),
    ['spf' => 'fail', 'dkim' => 'fail', 'dmarc' => 'fail', 'mx' => 'fail', 'a' => 'warn', 'ptr' => 'warn']);
$cift = static fn (string $n, string $t): array => $t . ' ' . $n === 'TXT alanadi.com' ? ['v=spf1 -all', 'v=spf1 ip4:203.0.113.10 -all'] : $iyi($n, $t);
$yanlisAnahtar = static fn (string $n, string $t): array => $t . ' ' . $n === 'TXT posta._domainkey.alanadi.com' ? ['v=DKIM1; k=rsa; p=BASKA'] : $iyi($n, $t);
$eq('eposta: DNS denetimi (çift SPF, yanlış DKIM)', [EpostaController::dnsChecks($cift)['spf']['status'], EpostaController::dnsChecks($yanlisAnahtar)['dkim']['status']], ['fail', 'fail']);
$eq('eposta: beklenen SPF değeri', EpostaController::expected()['spf']['value'], 'v=spf1 ip4:203.0.113.10 -all');
$items['mail'] = $mailKeep;
if ($mailKeep === null) {
    unset($items['mail']);
}
$ref->setValue(null, $items);

// --- Panel dosyaları
$nav = require dirname(__DIR__, 2) . '/app/routes/admin-nav/eposta.php';
$eq('eposta: menü öğesi yalnız tam yönetici', $nav, [['eposta', 'E-posta', 'inbox', 'admin']]);
$rotalar = (string) file_get_contents(dirname(__DIR__, 2) . '/app/routes/admin/eposta.php');
$eq('eposta: rotalar', [str_contains($rotalar, "get('/eposta'"), str_contains($rotalar, "post('/eposta/test'"), str_contains($rotalar, "post('/eposta/ayarlar'")], [true, true, true]);
$ctl = (string) file_get_contents(dirname(__DIR__, 2) . '/app/controllers/admin/EpostaController.php');
$eq('eposta: her eylem tam yönetici ister', substr_count($ctl, "\$this->requireRole('admin');"), 3);
