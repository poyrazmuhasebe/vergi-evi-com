<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Mailer;
use App\Core\RateLimit;
use App\Core\Request;
use App\Core\Settings;

/**
 * Yönetim paneli → E-posta ayarları ve test (yalnız tam yönetici).
 *  - Gönderici adı/adresi (ayar mail_from_name / mail_from; adres alan adı config mail.domain olmalı: SPF/DKIM hizası).
 *  - Canlı DNS denetimi (dns_get_record): SPF, DKIM, DMARC, MX, mail A kaydı, PTR — beklenen değerle karşılaştırma.
 *  - Yerel posta sunucusu bağlantı denetimi (EHLO/QUIT; ileti göndermez).
 *  - Test e-postası: YALNIZ oturumdaki yöneticinin kendi kayıtlı adresine; 10 dakikada en çok 3.
 */
final class EpostaController extends AdminController
{
    public function index(Request $req): void
    {
        $this->requireRole('admin');
        $user = Auth::user() ?? [];
        $transport = Mailer::transport();
        $this->view('admin/eposta/index', [
            'transport' => $transport,
            'host' => (string) Mailer::config('host'),
            'port' => (int) Mailer::config('port'),
            'from' => Mailer::fromAddress(),
            'fromName' => Mailer::fromName(),
            'domain' => (string) Mailer::config('domain'),
            'fileDir' => $transport === 'file' ? Mailer::fileDir() : '',
            'probe' => $transport === 'smtp' ? Mailer::probe() : null,
            'checks' => self::dnsChecks(),
            'myEmail' => (string) ($user['email'] ?? ''),
            'myEmailMasked' => ($user['email'] ?? '') !== '' ? Mailer::mask((string) $user['email']) : '',
        ]);
    }

    public function save(Request $req): void
    {
        $this->requireRole('admin');
        $from = trim($req->str('mail_from'));
        $name = trim($req->str('mail_from_name'));
        $domain = strtolower((string) Mailer::config('domain'));
        $errors = [];
        if (!Mailer::isValidAddress($from)) {
            $errors[] = 'Geçerli bir gönderici adresi girin.';
        } elseif (strtolower(substr($from, (int) strrpos($from, '@') + 1)) !== $domain) {
            $errors[] = 'Gönderici adresi @' . $domain . ' ile bitmeli (SPF ve DKIM yalnız bu alan adı için geçerli).';
        }
        if ($name === '' || mb_strlen($name) > 80 || preg_match('/[\r\n\0<>"]/', $name)) {
            $errors[] = 'Gönderici adı 1–80 karakter olmalı; satır sonu, <, > ve " içeremez.';
        }
        if ($errors) {
            $this->flash('error', implode(' ', $errors));
            $this->redirect(admin_path('eposta'));
        }
        Settings::set('mail_from', $from);
        Settings::set('mail_from_name', $name);
        Audit::log('eposta_ayar', 'Gönderici: ' . $name . ' <' . $from . '>');
        $this->flash('success', 'E-posta gönderici ayarları kaydedildi.');
        $this->redirect(admin_path('eposta'));
    }

    public function test(Request $req): void
    {
        $this->requireRole('admin');
        $user = Auth::user() ?? [];
        $to = (string) ($user['email'] ?? '');
        if ($to === '' || !Mailer::isValidAddress($to)) {
            $this->flash('error', 'Hesabınızda geçerli bir e-posta adresi kayıtlı değil. Önce Yöneticiler ekranından adresinizi ekleyin.');
            $this->redirect(admin_path('eposta'));
        }
        if (!RateLimit::hit('eposta_test:' . (int) ($user['id'] ?? 0), 3, 600)) {
            $this->flash('error', 'Çok sık test e-postası gönderildi. 10 dakika sonra yeniden deneyin.');
            $this->redirect(admin_path('eposta'));
        }
        $site = Settings::get('site_name', 'Site Adı');
        $body = "Bu ileti {$site} yönetim panelinden gönderilen bir deneme e-postasıdır.\n\n"
            . 'Gönderen yönetici: ' . (string) ($user['username'] ?? '') . "\nZaman: " . date('d.m.Y H:i:s')
            . "\n\nBu iletiyi siz istemediyseniz yönetim paneli erişimlerinizi gözden geçirin.";
        $ok = Mailer::sendTemplate($to, $site . ' — test e-postası', 'Test e-postası', $body, ['link' => self::panelUrl(), 'link_label' => 'Yönetim paneline git']);
        Audit::log($ok ? 'eposta_test' : 'eposta_test_hata', 'Alıcı: ' . Mailer::mask($to) . ($ok ? '' : ' — ' . Mailer::lastError()));
        if ($ok) {
            $msg = Mailer::transport() === 'file'
                ? 'Test iletisi dosyaya yazıldı (geliştirme kipi; gerçek gönderim yok): ' . basename(Mailer::lastFile())
                : 'Test e-postası ' . Mailer::mask($to) . ' adresine gönderilmek üzere posta sunucusuna teslim edildi. Gelen kutunuzu (ve istenmeyen klasörünü) kontrol edin.';
            $this->flash('success', $msg);
        } else {
            $this->flash('error', 'Test e-postası gönderilemedi: ' . Mailer::lastError());
        }
        $this->redirect(admin_path('eposta'));
    }

    private static function panelUrl(): string
    {
        $u = url(trim((string) \App\Core\Config::get('admin_path', 'yonetim'), '/'));
        return preg_match('~^https?://~', $u) ? $u : '';
    }

    /** Varsayılan çözümleyici: dns_get_record / gethostbyaddr (uyarılar bastırılır). @return string[] */
    public static function resolve(string $name, string $type): array
    {
        if ($type === 'PTR') {
            $h = @gethostbyaddr($name);
            return ($h === false || $h === $name) ? [] : [rtrim($h, '.')];
        }
        $map = ['TXT' => DNS_TXT, 'MX' => DNS_MX, 'A' => DNS_A];
        $recs = @dns_get_record($name, $map[$type] ?? DNS_TXT);
        if (!is_array($recs)) {
            return [];
        }
        $out = [];
        foreach ($recs as $r) {
            if ($type === 'TXT') {
                $out[] = isset($r['entries']) && is_array($r['entries']) ? implode('', $r['entries']) : (string) ($r['txt'] ?? '');
            } elseif ($type === 'MX') {
                $out[] = (int) ($r['pri'] ?? 0) . ' ' . rtrim((string) ($r['target'] ?? ''), '.');
            } else {
                $out[] = (string) ($r['ip'] ?? '');
            }
        }
        return $out;
    }

    /** Beklenen DNS değerleri (kullanıcının Hostinger'a gireceği). @return array<string, array{host: string, type: string, value: string}> */
    public static function expected(): array
    {
        $ip = (string) Mailer::config('server_ip');
        $sel = (string) Mailer::config('dkim_selector');
        $dk = (string) Mailer::config('dkim_public_key');
        return [
            'spf' => ['host' => '@', 'type' => 'TXT', 'value' => 'v=spf1 ip4:' . $ip . ' -all'],
            'dkim' => ['host' => $sel . '._domainkey', 'type' => 'TXT', 'value' => 'v=DKIM1; h=sha256; k=rsa; p=' . ($dk !== '' ? $dk : '(sunucudaki açık anahtar)')],
            'dmarc' => ['host' => '_dmarc', 'type' => 'TXT', 'value' => 'v=DMARC1; p=none; rua=mailto:(rapor adresi)'],
            'mx' => ['host' => '@', 'type' => 'MX', 'value' => '10 mail.' . (string) Mailer::config('domain') . ' (ya da e-posta sağlayıcınızın MX kayıtları)'],
            'a' => ['host' => 'mail', 'type' => 'A', 'value' => $ip],
            'ptr' => ['host' => $ip, 'type' => 'PTR', 'value' => 'mail.' . (string) Mailer::config('domain')],
        ];
    }

    /**
     * Canlı DNS denetimi. $resolver(name, type): string[] — testlerde sahte çözümleyici verilir.
     * Durum: ok (yeşil) | warn (sarı) | fail (kırmızı).
     * @return array<string, array{label: string, status: string, found: string, note: string, host: string, type: string, expected: string}>
     */
    public static function dnsChecks(?callable $resolver = null): array
    {
        $resolver ??= [self::class, 'resolve'];
        $domain = (string) Mailer::config('domain');
        $ip = (string) Mailer::config('server_ip');
        $sel = (string) Mailer::config('dkim_selector');
        $dkimKey = (string) Mailer::config('dkim_public_key');
        $exp = self::expected();
        $out = [];
        $row = static function (string $key, string $label, string $status, array $found, string $note) use ($exp): array {
            return ['label' => $label, 'status' => $status, 'found' => $found ? implode(' | ', $found) : '(kayıt yok)', 'note' => $note,
                'host' => $exp[$key]['host'], 'type' => $exp[$key]['type'], 'expected' => $exp[$key]['value']];
        };

        // SPF
        $spf = array_values(array_filter($resolver($domain, 'TXT'), static fn ($t) => stripos(trim($t), 'v=spf1') === 0));
        if (count($spf) === 0) {
            $out['spf'] = $row('spf', 'SPF', 'fail', [], 'SPF kaydı yok.');
        } elseif (count($spf) > 1) {
            $out['spf'] = $row('spf', 'SPF', 'fail', $spf, 'Birden çok SPF kaydı var; tek kayıt kalmalı (fazlasını silin).');
        } elseif (preg_match('/(^|\s)ip4:' . preg_quote($ip, '/') . '(\/32)?(\s|$)/', $spf[0])) {
            $out['spf'] = preg_match('/[-~]all\s*$/', $spf[0])
                ? $row('spf', 'SPF', 'ok', $spf, 'Sunucu IP adresi yetkili.')
                : $row('spf', 'SPF', 'warn', $spf, 'Sunucu yetkili ama kayıt "-all" ile bitmiyor.');
        } else {
            $out['spf'] = $row('spf', 'SPF', 'fail', $spf, 'Sunucu IP adresi (' . $ip . ') SPF kaydında yok; bu sunucudan giden e-postalar reddedilir.');
        }

        // DKIM
        $dk = array_values(array_filter($resolver($sel . '._domainkey.' . $domain, 'TXT'), static fn ($t) => stripos($t, 'p=') !== false));
        if (!$dk) {
            $out['dkim'] = $row('dkim', 'DKIM', 'fail', [], 'DKIM kaydı yok; iletiler imzalı gider ama doğrulanamaz.');
        } else {
            $p = preg_match('/(?:^|;)\s*p=([A-Za-z0-9+\/=\s]*)/', $dk[0], $m) ? preg_replace('/\s+/', '', $m[1]) : '';
            $short = [strlen($dk[0]) > 70 ? substr($dk[0], 0, 60) . '…' : $dk[0]];
            if ($p === '') {
                $out['dkim'] = $row('dkim', 'DKIM', 'fail', $short, 'Kayıtta açık anahtar (p=) boş.');
            } elseif ($dkimKey === '') {
                $out['dkim'] = $row('dkim', 'DKIM', 'warn', $short, 'Kayıt var; beklenen anahtar yapılandırmada (mail.dkim_public_key) tanımlı olmadığından karşılaştırılamadı.');
            } elseif ($p === preg_replace('/\s+/', '', $dkimKey)) {
                $out['dkim'] = $row('dkim', 'DKIM', 'ok', $short, 'Açık anahtar sunucudakiyle aynı.');
            } else {
                $out['dkim'] = $row('dkim', 'DKIM', 'fail', $short, 'Açık anahtar sunucudakiyle eşleşmiyor (eksik/yanlış kopyalanmış olabilir).');
            }
        }

        // DMARC
        $dm = array_values(array_filter($resolver('_dmarc.' . $domain, 'TXT'), static fn ($t) => stripos(trim($t), 'v=DMARC1') === 0));
        if (!$dm) {
            $out['dmarc'] = $row('dmarc', 'DMARC', 'warn', [], 'DMARC kaydı yok (Gmail/Yahoo toplu gönderimde ister).');
        } elseif (count($dm) > 1) {
            $out['dmarc'] = $row('dmarc', 'DMARC', 'fail', $dm, 'Birden çok DMARC kaydı var; tek kayıt kalmalı.');
        } else {
            $pol = preg_match('/;\s*p=(none|quarantine|reject)/i', $dm[0], $m) ? strtolower($m[1]) : '';
            $spfOk = ($out['spf']['status'] ?? '') === 'ok';
            $dkimOk = ($out['dkim']['status'] ?? '') !== 'fail';
            if ($pol === '') {
                $out['dmarc'] = $row('dmarc', 'DMARC', 'fail', $dm, 'Politika (p=) geçersiz.');
            } elseif ($pol !== 'none' && !($spfOk && $dkimOk)) {
                $out['dmarc'] = $row('dmarc', 'DMARC', 'fail', $dm, 'Politika "' . $pol . '" ama SPF/DKIM henüz hazır değil: iletiler reddedilir ya da istenmeyene düşer. Önce p=none kullanın.');
            } else {
                $out['dmarc'] = $row('dmarc', 'DMARC', 'ok', $dm, 'Politika: ' . $pol . (stripos($dm[0], 'rua=') === false ? ' (rapor adresi rua= yok)' : '') . '.');
            }
        }

        // MX
        $mx = $resolver($domain, 'MX');
        if (!$mx) {
            $out['mx'] = $row('mx', 'MX', 'warn', [], 'MX kaydı yok (A kaydına düşülür).');
        } elseif (count($mx) === 1 && preg_match('/^\d+\s*\.?$/', trim($mx[0]))) {
            $out['mx'] = $row('mx', 'MX', 'fail', ['0 . (null MX)'], 'Null MX: alan adı posta almıyor. Bazı alıcılar bu alan adından gelen e-postayı reddeder (RFC 7505 §4.2).');
        } else {
            $out['mx'] = $row('mx', 'MX', 'ok', $mx, 'Alan adı posta alabilir.');
        }

        // mail A
        $a = $resolver('mail.' . $domain, 'A');
        $out['a'] = in_array($ip, $a, true)
            ? $row('a', 'mail A kaydı', 'ok', $a, 'mail.' . $domain . ' sunucuyu gösteriyor.')
            : $row('a', 'mail A kaydı', 'warn', $a, 'mail.' . $domain . ' sunucuyu göstermiyor (PTR/HELO tutarlılığı için önerilir).');

        // PTR
        $ptr = $resolver($ip, 'PTR');
        $want = 'mail.' . $domain;
        if ($ptr && (strcasecmp($ptr[0], $want) === 0 || strcasecmp($ptr[0], $domain) === 0)) {
            $out['ptr'] = $row('ptr', 'PTR (ters DNS)', 'ok', $ptr, 'Ters DNS alan adınızı gösteriyor.');
        } else {
            $out['ptr'] = $row('ptr', 'PTR (ters DNS)', 'warn', $ptr, 'Ters DNS ' . $want . ' değil; Hostinger VPS panelinden değiştirin.');
        }
        return $out;
    }
}
