<?php
declare(strict_types=1);

namespace App\Tools\Earsiv;

/**
 * Deneme modu: GİB'e hiç istek atmadan, oturumda tutulan örnek verilerle GİB yanıtlarını taklit eder.
 * Yönetim panelinde "Deneme modu" açıkken ya da girişte "Deneme hesabı" seçildiğinde kullanılır.
 * Yanıt biçimleri docs/E_ARSIV_ANALIZ.md'deki gerçek yanıtlarla aynıdır.
 */
final class MockTransport
{
    private const DB = 'earsiv_mock_db';

    public function __invoke(string $endpoint, array $form): array
    {
        if ($endpoint === 'assos-login') {
            if (($form['assoscmd'] ?? '') === 'logout') {
                return $this->json(['data' => 'ok']);
            }
            if (($form['sifre'] ?? '') === 'hatali') {
                return $this->json(['error' => '1', 'messages' => [['type' => '4', 'text' => 'Kullanıcı adı veya şifre hatalı.']]]);
            }
            return $this->json(['token' => 'deneme' . bin2hex(random_bytes(8))]);
        }
        $cmd = (string) ($form['cmd'] ?? '');
        $jp = json_decode((string) ($form['jp'] ?? '{}'), true) ?: [];
        $db = &$this->db();

        switch ($cmd) {
            case 'EARSIV_PORTAL_KULLANICI_BILGILERI_GETIR':
                return $this->json(['data' => $db['user']]);
            case 'EARSIV_PORTAL_KULLANICI_BILGILERI_KAYDET':
                $db['user'] = array_merge($db['user'], array_intersect_key($jp, $db['user']));
                return $this->json(['data' => 'Kullanıcı bilgileriniz kaydedilmiştir.']);
            case 'SICIL_VEYA_MERNISTEN_BILGILERI_GETIR':
                $v = (string) ($jp['vknTcknn'] ?? '');
                if (strlen($v) === 10) {
                    return $this->json(['data' => ['unvan' => 'ÖRNEK TİCARET LİMİTED ŞİRKETİ', 'vergiDairesi' => 'KADIKÖY VERGİ DAİRESİ MÜD.']]);
                }
                return $this->json(['data' => ['unvan' => '', 'adi' => 'ALİ', 'soyadi' => 'YILMAZ', 'vergiDairesi' => '']]);
            case 'EARSIV_PORTAL_TASLAKLARI_GETIR':
                $a = Validator::date((string) ($jp['baslangic'] ?? ''));
                $b = Validator::date((string) ($jp['bitis'] ?? ''));
                if (!$a || !$b) {
                    return $this->json(['error' => '1', 'messages' => [['text' => 'Bu işlem için yetkiniz yok.']]]);
                }
                $rows = array_values(array_filter($db['drafts'], static function ($r) use ($a, $b) {
                    $d = \DateTimeImmutable::createFromFormat('!d-m-Y', $r['belgeTarihi'], new \DateTimeZone('Europe/Istanbul'));
                    return $d && $d >= $a && $d <= $b;
                }));
                return $this->json(['data' => array_map(static fn ($r) => array_diff_key($r, ['_payload' => 1]), $rows)]);
            case 'EARSIV_PORTAL_FATURA_OLUSTUR':
                if (!empty($jp['faturaUuid'])) {
                    foreach ($db['drafts'] as &$r) {
                        if ($r['ettn'] === $jp['faturaUuid']) {
                            $r['_payload'] = $jp;
                            $r['aliciVknTckn'] = $jp['vknTckn'];
                            $r['aliciUnvanAdSoyad'] = $jp['aliciUnvan'] ?: trim($jp['aliciAdi'] . ' ' . $jp['aliciSoyadi']);
                            $r['toplamTutar'] = $jp['odenecekTutar'];
                        }
                    }
                    unset($r);
                    return $this->json(['data' => 'Faturanız başarıyla oluşturulmuştur. Düzenlenen Belgeler menüsünden faturanıza ulaşabilirsiniz.']);
                }
                $db['seq']++;
                $ettn = sprintf('%08x-%04x-4%03x-a%03x-%012x', random_int(0, 0xffffffff), random_int(0, 0xffff), random_int(0, 0xfff), random_int(0, 0xfff), random_int(0, 0xffffffffffff));
                $jp['faturaUuid'] = $ettn;
                $jp['belgeNumarasi'] = 'GIB' . date('Y') . str_pad((string) $db['seq'], 9, '0', STR_PAD_LEFT);
                $db['drafts'][] = [
                    'ettn' => $ettn, 'belgeNumarasi' => $jp['belgeNumarasi'], 'aliciVknTckn' => $jp['vknTckn'],
                    'aliciUnvanAdSoyad' => $jp['aliciUnvan'] ?: trim($jp['aliciAdi'] . ' ' . $jp['aliciSoyadi']),
                    'belgeTarihi' => str_replace('/', '-', $jp['faturaTarihi']), 'belgeTuru' => 'FATURA', 'onayDurumu' => 'Onaylanmadı',
                    'faturaOid' => bin2hex(random_bytes(7)), 'toplamTutar' => $jp['odenecekTutar'], 'saticiVknTckn' => $db['user']['vknTckn'],
                    'saticiUnvanAdSoyad' => $db['user']['unvan'], 'talepDurumColumn' => '----------', '_payload' => $jp,
                ];
                return $this->json(['data' => 'Faturanız başarıyla oluşturulmuştur. Düzenlenen Belgeler menüsünden faturanıza ulaşabilirsiniz.']);
            case 'EARSIV_PORTAL_FATURA_GETIR':
                foreach ($db['drafts'] as $r) {
                    if ($r['ettn'] === ($jp['ettn'] ?? '')) {
                        $p = $r['_payload'];
                        $p['dovzTLkur'] = (float) $p['dovzTLkur'];
                        foreach ($p['malHizmetTable'] as &$k) {
                            $k['birimFiyat'] = (float) $k['birimFiyat'];
                            $k['kdvOrani'] = (int) $k['kdvOrani'];
                            $k['iskontoArttm'] = 'İskonto';
                        }
                        unset($k);
                        $p['hesaplanankdv'] = 0;
                        return $this->json(['data' => $p]);
                    }
                }
                return $this->json(['error' => '1', 'messages' => [['text' => 'Belge bulunamadı.']]]);
            case 'EARSIV_PORTAL_FATURA_SIL':
                $e = $jp['silinecekler'][0]['ettn'] ?? '';
                foreach ($db['drafts'] as &$r) {
                    if ($r['ettn'] === $e) {
                        if ($r['onayDurumu'] === 'Silinmiş') {
                            unset($r);
                            return $this->json(['error' => '1', 'messages' => [['text' => 'Silinmiş belgeler düzenlenemez!']]]);
                        }
                        $r['onayDurumu'] = 'Silinmiş';
                    }
                }
                unset($r);
                return $this->json(['data' => '1 fatura başarıyla silindi.']);
            case 'EARSIV_PORTAL_FATURA_GOSTER':
                foreach ($db['drafts'] as $r) {
                    if ($r['ettn'] === ($jp['ettn'] ?? '')) {
                        return $this->json(['data' => $this->html($r, $db['user'], (string) ($jp['onayDurumu'] ?? ''))]);
                    }
                }
                return $this->json(['data' => '']);
            case 'EARSIV_PORTAL_IPTAL_TALEBI_OLUSTUR':
                foreach ($db['drafts'] as &$r) {
                    if ($r['ettn'] === ($jp['ettn'] ?? '')) {
                        $r['iptalItiraz'] = '0';
                        $r['talepDurum'] = '0';
                        $r['talepDurumColumn'] = 'İptal Aşamasında';
                    }
                }
                unset($r);
                return $this->json(['data' => 'İptal talebiniz başarıyla oluşturulmuştur.']);
            case 'EARSIV_PORTAL_GELEN_IPTAL_ITIRAZ_TALEPLERINI_GETIR':
                return $this->json(['data' => array_values($db['requests'])]);
            case 'EARSIV_PORTAL_IPTAL_ITIRAZ_TALEP_DURUM_GUNCELLE':
                foreach ($db['requests'] as &$q) {
                    if ($q['iptalItirazOid'] === ($jp['iptalItirazOid'] ?? '')) {
                        $q['iptalItirazDurumuColumn'] = ((int) $jp['talepCevabi']) === 1 ? 'Kabul Edildi' : 'Reddedildi';
                    }
                }
                unset($q);
                return $this->json(['data' => 'İşleminiz başarıyla gerçekleştirildi.']);
            case 'EARSIV_PORTAL_ADIMA_KESILEN_BELGELERI_GETIR':
                return $this->json(['data' => [[
                    'belgeNumarasi' => 'ABC2026000000123', 'saticiVknTckn' => '1460415308', 'saticiUnvanAdSoyad' => 'DENEME TEDARİK A.Ş.',
                    'belgeTarihi' => date('d-m-Y'), 'belgeTuru' => 'FATURA', 'onayli' => 'Onaylandı', 'talepDurumColumn' => '----------',
                ]]]);
            case 'EARSIV_PORTAL_TELEFONNO_SORGULA':
                return $this->json(['data' => ['telefon' => '***']]);
            case 'EARSIV_PORTAL_SMSSIFRE_GONDER':
                $db['oid'] = bin2hex(random_bytes(7));
                return $this->json(['data' => ['oid' => $db['oid']]]);
            case GibClient::SMS_ONAY_CMD:
                if (($jp['SIFRE'] ?? '') !== '123456' || ($jp['OID'] ?? '') !== ($db['oid'] ?? '')) {
                    return $this->json(['data' => ['msg' => 'Girilen SMS şifresi hatalı.']]);
                }
                $e = $jp['DATA'][0]['ettn'] ?? '';
                foreach ($db['drafts'] as &$r) {
                    if ($r['ettn'] === $e) {
                        $r['onayDurumu'] = 'Onaylandı';
                    }
                }
                unset($r);
                return $this->json(['data' => ['msg' => 'SMS şifreniz doğrulandı, işlem başarılı.']]);
        }
        return $this->json(['error' => '1', 'messages' => [['text' => 'Bu işlem için yetkiniz yok.']]]);
    }

    private function &db(): array
    {
        if (!isset($_SESSION[self::DB]) || !is_array($_SESSION[self::DB])) {
            $_SESSION[self::DB] = [
                'seq' => 0,
                'oid' => null,
                'user' => [
                    'vknTckn' => '1460415308', 'unvan' => 'DENEME MUHASEBE HİZMETLERİ', 'ad' => '', 'soyad' => '', 'sicilNo' => '', 'mersisNo' => '',
                    'vergiDairesi' => 'KADIKÖY', 'cadde' => 'Örnek Cad.', 'apartmanAdi' => '', 'apartmanNo' => '1', 'kapiNo' => '2', 'kasaba' => 'Merkez',
                    'ilce' => 'Kadıköy', 'il' => 'İstanbul', 'postaKodu' => '34710', 'ulke' => 'Türkiye', 'telNo' => '05551234567', 'faksNo' => '',
                    'ePostaAdresi' => 'deneme@example.com', 'webSitesiAdresi' => '', 'isMerkezi' => '',
                ],
                'drafts' => [],
                'requests' => [[
                    'iptalItirazOid' => '1amu3wkp5w1s61', 'belgeNumarasi' => 'XYZ2026000000045', 'saticiVknTckn' => '1460415308', 'saticiUnvanAdSoyad' => 'DENEME MUHASEBE HİZMETLERİ',
                    'aliciVknTckn' => '8590921777', 'aliciUnvanAdSoyad' => 'ÖRNEK ALICI LTD. ŞTİ.', 'iptalItirazTalepTarihi' => date('d-m-Y'), 'belgeTuru' => 'FATURA',
                    'itirazYontemi' => '', 'referansBelgeId' => '', 'referansBelgeTarihi' => '', 'iptalItirazDurumuColumn' => 'Aşamasında',
                ]],
            ];
        }
        return $_SESSION[self::DB];
    }

    private function html(array $r, array $u, string $onay): string
    {
        $p = $r['_payload'];
        $e = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $rows = '';
        foreach ($p['malHizmetTable'] as $i => $k) {
            $rows .= '<tr><td>' . ($i + 1) . '</td><td>' . $e($k['malHizmet']) . '</td><td>' . $e($k['miktar']) . ' ' . $e(Constants::BIRIMLER[$k['birim']] ?? $k['birim']) . '</td><td>' . $e($k['birimFiyat']) . '</td><td>%' . $e($k['kdvOrani']) . '</td><td>' . $e($k['malHizmetTutari']) . '</td></tr>';
        }
        $gibMark = $onay === 'Silinmiş' ? "<p style='position:absolute;top:40%;left:20%;transform:rotate(310deg);font-size:60px;color:lightcoral'>İPTAL EDİLMİŞ</p>" : '';
        return '<html><head><title>e-Arşiv Fatura</title><style>body{font-family:Arial;font-size:12px;margin:24px}table{border-collapse:collapse;width:100%}td,th{border:1px solid #999;padding:4px}</style></head><body>'
            . $gibMark . '<h2>e-Arşiv Fatura (DENEME)</h2><p><b>Satıcı:</b> ' . $e($u['unvan']) . ' — VKN ' . $e($u['vknTckn']) . '</p>'
            . '<p><b>Sayın:</b> ' . $e($r['aliciUnvanAdSoyad']) . ' — ' . $e($p['vknTckn']) . '<br>' . $e($p['bulvarcaddesokak']) . '</p>'
            . '<p><b>Fatura No:</b> ' . $e($r['belgeNumarasi']) . ' · <b>Tarih:</b> ' . $e($p['faturaTarihi']) . ' · <b>ETTN:</b> ' . $e($r['ettn']) . '</p>'
            . '<table><tr><th>#</th><th>Mal/Hizmet</th><th>Miktar</th><th>Birim fiyat</th><th>KDV</th><th>Tutar</th></tr>' . $rows . '</table>'
            . '<p style="text-align:right">Matrah: ' . $e($p['matrah']) . '<br>KDV: ' . $e($p['hesaplanankdv']) . '<br><b>Ödenecek: ' . $e($p['odenecekTutar']) . ' ' . $e($p['paraBirimi']) . '</b></p>'
            . '<canvas id="qr" width="90" height="90" style="border:1px solid #000"></canvas><script>var c=document.getElementById("qr").getContext("2d");c.fillRect(10,10,20,20);c.fillRect(60,10,20,20);c.fillRect(10,60,20,20);</script>'
            . '</body></html>';
    }

    private function json(array $data): array
    {
        return ['status' => 200, 'body' => (string) json_encode($data, JSON_UNESCAPED_UNICODE)];
    }
}
