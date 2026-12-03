<?php
declare(strict_types=1);

/**
 * Otomatik güncelleme paneli (iş "OG", Panel departmanı): görünümler fikstür veriyle (GORUNUM-VERILERI.md sözleşmesi) uyarı/hata
 * vermeden üretilmeli; CSP (satır içi betik, on*= ve style= yok), JS kapalıyken çalışan formlar, süzgeç, cron yardımı, modal iskeleti,
 * öneri/geçmiş formları ve JS dosyasının istemci güdümlü döngü kuralları denetlenir. dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Core\View;

$ogKaynak = static fn (string $kod, string $ad, string $kat, string $sik, array $ek = []): array => array_merge([
    'kod' => $kod, 'ad' => $ad, 'aciklama' => $ad . ' açıklaması', 'kategori' => $kat, 'siklik' => $sik, 'kaynak_url' => 'https://www.tuik.gov.tr/',
    'parametreler' => [['skey' => 'kira_artis_tablosu', 'label' => 'Kira artış tablosu']],
    'araclar' => [['slug' => 'kira-artis', 'ad' => 'Kira Artış Hesaplama', 'url' => '/araclar/kira-artis']],
    'otomatik_uygun' => true, 'aktif' => true, 'otomatik_uygula' => true, 'son_sorgu' => '2026-12-02 03:00:05', 'son_durum' => 'guncel', 'son_mesaj' => '', 'bekleyen' => 0,
], $ek);
$ogDegisim = ['param' => 'kira_artis_tablosu', 'param_adi' => 'Kira artış tablosu', 'tur' => 'tablo_satir', 'anahtar' => '2026-11', 'eski' => null,
    'yeni' => '[30.5,"2026-12-03"]', 'valid_from' => null, 'aciklama' => 'Kasım 2026 on iki aylık ortalama', 'guvenli' => false, 'neden' => 'aralık dışı', 'uygulandi' => false];
$ogGecmis = static fn (int $id, string $tetik, string $durum, bool $uyg, string $onay, array $deg = []): array => [
    'id' => $id, 'kod' => 'tuik_tufe', 'kaynak_ad' => 'TÜİK TÜFE', 'zaman' => '2026-12-02 03:00:0' . ($id % 10), 'tetik' => $tetik, 'durum' => $durum,
    'mesaj' => 'mesaj <b>' . $id . '</b>', 'uygulandi' => $uyg, 'onay_durumu' => $onay, 'admin_adi' => $tetik === 'panel' ? 'Yönetici' : null,
    'geri_alinabilir' => $uyg && $onay !== 'geri_alindi', 'degisiklikler' => $deg];
$ogVeri = [
    'kaynaklar' => [
        $ogKaynak('tuik_tufe', 'TÜİK TÜFE', 'Endeks', 'aylık'),
        $ogKaynak('tcmb_faiz', 'TCMB avans faizi', 'Faiz', '6 aylık', ['son_durum' => 'hata', 'son_mesaj' => 'Bağlantı zaman aşımı', 'otomatik_uygula' => false]),
        $ogKaynak('gib_html', 'GİB duyuru <x>', 'Bordro', 'yıllık', ['otomatik_uygun' => false, 'otomatik_uygula' => false, 'bekleyen' => 2, 'son_durum' => 'guncelleme_var',
            'araclar' => array_map(static fn ($i) => ['slug' => 'a' . $i, 'ad' => 'Araç ' . $i, 'url' => '/araclar/a' . $i], range(1, 6))]),
        $ogKaynak('yeni_kaynak', 'Yeni kaynak', 'Endeks', 'günlük', ['son_sorgu' => null, 'son_durum' => null, 'aktif' => false]),
    ],
    'kategoriler' => ['Bordro', 'Endeks', 'Faiz'], 'sikliklar' => ['günlük', 'aylık', '6 aylık', 'yıllık'],
    'ayar' => ['aktif' => true, 'son_calisma' => '2026-11-20', 'saat' => '03:00', 'saat_dilimi' => 'Europe/Istanbul', 'tablolar_hazir' => true],
    'cron' => ['linux' => "0 * * * * www-data php '/srv/site/app/cli/guncelle.php' >/dev/null 2>&1", 'linux_dosya' => '/etc/cron.d/vergievi-guncelleme',
        'cpanel' => "php '/srv/site/app/cli/guncelle.php' >/dev/null 2>&1", 'cpanel_zaman' => ['dakika' => '0', 'saat' => '*', 'gun' => '*', 'ay' => '*', 'haftanin_gunu' => '*'],
        'betik' => '/srv/site/app/cli/guncelle.php', 'php' => 'php', 'elle' => "php '/srv/site/app/cli/guncelle.php' --zorla", 'gunluk' => '/srv/site/storage/logs/guncelleme.log'],
    'bekleyenler' => [$ogGecmis(7, 'cron', 'guncelleme_var', false, 'bekliyor', [$ogDegisim])],
    'sonGecmis' => [$ogGecmis(9, 'panel', 'guncelleme_var', true, 'yok', [array_merge($ogDegisim, ['uygulandi' => true, 'guvenli' => true])]),
        $ogGecmis(8, 'cron', 'guncel', false, 'yok'), $ogGecmis(7, 'cron', 'guncelleme_var', false, 'bekliyor', [$ogDegisim]), $ogGecmis(6, 'cron', 'hata', false, 'yok'),
        $ogGecmis(5, 'panel', 'guncelleme_var', true, 'geri_alindi', [$ogDegisim])],
    'yollar' => ['sorgula' => '/yonetim/otomatik-guncelleme/sorgula', 'ayar' => '/yonetim/otomatik-guncelleme/ayar', 'gecmis' => '/yonetim/otomatik-guncelleme/gecmis',
        'oneri' => '/yonetim/otomatik-guncelleme/oneri', 'gecmis_geri_al' => '/yonetim/otomatik-guncelleme/gecmis'],
    'csrf' => 'x', 'f' => ['q' => '', 'kategori' => '', 'durum' => '', 'siklik' => ''],
];
$ogRender = static function (string $gorunum, array $veri): array {
    $sorun = [];
    set_error_handler(static function (int $no, string $msg, string $file, int $line) use (&$sorun): bool {
        // Tam takımda önceki testler çıktı gönderdiği için Session ini_set()/session_start "headers already sent" uyarısı verir
        // (formul-koruma / _render kalıbı): oturum/başlık uyarıları görünümün sorunu değildir, yok sayılır.
        if (!preg_match('/headers (have )?already (been )?sent|session/i', $msg)) {
            $sorun[] = $msg . ' (' . basename($file) . ':' . $line . ')';
        }
        return true;
    });
    try {
        $html = View::render($gorunum, $veri);
    } catch (Throwable $e) {
        $html = '';
        $sorun[] = get_class($e) . ': ' . $e->getMessage();
    } finally {
        restore_error_handler();
    }
    return [$html, $sorun];
};
$ogCspTemiz = static fn (string $h): array => [
    (bool) preg_match('/<script(?![^>]*\bsrc=)(?![^>]*application\/json)[^>]*>/i', $h),
    (bool) preg_match('/\son[a-z]+\s*=/i', $h),
    (bool) preg_match('/\sstyle\s*=/i', $h),
];

[$h, $s] = $ogRender('admin/otomatik-guncelleme/index', $ogVeri);
$eq('og panel: sayfa uyarısız üretilir', $s, []);
$eq('og panel: CSP (satır içi betik / on*= / style= yok)', $ogCspTemiz($h), [false, false, false]);
$eq('og panel: ayar formu JS kapalıyken çalışır (gizli 0 + anahtar, CSRF, doğru yol)', [
    str_contains($h, 'action="/yonetim/otomatik-guncelleme/ayar"'), substr_count($h, 'name="_csrf"') >= 4,
    (bool) preg_match('/name="aktif" value="0">.*?name="aktif" value="1" role="switch" checked/s', $h),
    str_contains($h, 'her gün 03:00, Türkiye saati'),
], [true, true, true, true]);
$eq('og panel: cron yardımı (crontab satırı, cron.d, cPanel komutu, elle, günlük, uyarı)', [
    str_contains($h, '0 * * * * php &#039;/srv/site/app/cli/guncelle.php&#039; &gt;/dev/null 2&gt;&amp;1'),
    str_contains($h, '0 * * * * www-data php'), str_contains($h, '/etc/cron.d/vergievi-guncelleme'), str_contains($h, '--zorla'),
    str_contains($h, '/srv/site/storage/logs/guncelleme.log'), str_contains($h, 'Cron İşleri'), str_contains($h, 'Neden saatte bir?'),
    str_contains($h, 'og-cron-uyari'), substr_count($h, 'data-og-kopyala='),
], [true, true, true, true, true, true, true, true, 4]);
// Denetim MAJOR-2: crontab satırı linux_komut (gerçek PHP yolu), cPanel komutu ayrı; elle deneme sudo -u; kilit sorunu uyarısı
[$hc, $sc] = $ogRender('admin/otomatik-guncelleme/index', array_merge($ogVeri, ['cron' => [
    'linux' => "0 * * * * www-data /usr/bin/php8.3 '/srv/site/app/cli/guncelle.php' >/dev/null 2>&1", 'linux_komut' => "0 * * * * /usr/bin/php8.3 '/srv/site/app/cli/guncelle.php' >/dev/null 2>&1",
    'linux_kullanici' => 'www-data', 'cpanel' => "/usr/bin/php8.3 '/srv/site/app/cli/guncelle.php' >/dev/null 2>&1", 'betik' => '/srv/site/app/cli/guncelle.php', 'php' => '/usr/bin/php8.3',
    'elle' => "sudo -u www-data /usr/bin/php8.3 '/srv/site/app/cli/guncelle.php' --zorla", 'elle_cpanel' => "/usr/bin/php8.3 '/srv/site/app/cli/guncelle.php' --zorla",
    'gunluk' => '/srv/site/storage/logs/guncelleme.log'], 'ayar' => $ogVeri['ayar'] + ['kilit_sorunlari' => ['storage/cache/guncelleme-cron.lock']]]));
$eq('og panel: crontab satırı gerçek PHP yolu (linux_komut), cPanel ayrı, sudo -u, /usr/local/bin/php sabit yok, kilit uyarısı', [$sc,
    (bool) preg_match('#<code id="og-cron-satir">0 \* \* \* \* /usr/bin/php8\.3 #', $hc), (bool) preg_match('#<code id="og-cron-komut">/usr/bin/php8\.3 #', $hc),
    str_contains($hc, 'sudo -u www-data /usr/bin/php8.3'), str_contains($hc, '/usr/local/bin/php'), str_contains($hc, 'Kilit/günlük dosyası yazılamıyor — sahibini/iznini düzeltin'),
    str_contains($hc, 'storage/cache/guncelleme-cron.lock'), str_contains($hc, 'command -v php'), $ogCspTemiz($hc)],
    [[], true, true, true, false, true, true, true, [false, false, false]]);
// Denetim MINOR-8: 'ayar' izni yoksa genel anahtar ve EVDS formu yok, durum okunur
[$hy, $sy] = $ogRender('admin/otomatik-guncelleme/index', array_merge($ogVeri, ['genelYetki' => false, 'evds' => ['kayitli' => true, 'bozuk' => false]]));
$eq('og panel: genel ayar yetkisi yokken formlar gizli, kaynak formu var', [$sy, str_contains($hy, 'name="aktif"'), str_contains($hy, 'name="evds_api_anahtari"'),
    str_contains($hy, 'yalnız Site ayarları yetkisi olan yönetici'), str_contains($hy, 'data-og-kaynak-form'), str_contains($hy, '>Kayıtlı<')], [[], false, false, true, true, true]);
// Denetim MAJOR-1 (c): öneri ve uygulanmış geçmiş satırında yazım yeri / yıl devri notu
$ogNotlu = array_merge($ogDegisim, ['tur' => 'deger', 'anahtar' => null, 'param' => 'gecikme_zammi_aylik', 'valid_from' => '2026-11-27', 'not' => 'Dönemli değer <yıl devri>']);
[$hn, $sn] = $ogRender('admin/otomatik-guncelleme/index', array_merge($ogVeri, ['bekleyenler' => [$ogGecmis(7, 'cron', 'guncelleme_var', false, 'bekliyor', [$ogNotlu])],
    'sonGecmis' => [$ogGecmis(9, 'panel', 'guncelleme_var', true, 'yok', [array_merge($ogNotlu, ['uygulandi' => true])])]]));
$eq('og panel: değişiklik notu (kaçışlı) öneride ve geçmişte', [$sn, substr_count($hn, 'Dönemli değer &lt;yıl devri&gt;')], [[], 2]);
$eq('og panel: JS durdurma — sunucuda tamamlanmış olabilir uyarısı, iptal edilen istekten sonra sayfa yenilenir', [
    str_contains((string) file_get_contents(ROOT_PATH . '/assets/js/admin-guncelleme.js'), 'sunucuda tamamlanmış olabilir, geçmişi kontrol edin'),
    (bool) preg_match('/say\.iptal\+\+; tamamlanan\+\+/', (string) file_get_contents(ROOT_PATH . '/assets/js/admin-guncelleme.js'))], [true, true]);
$eq('og panel: son çalışma (son cron kaydı) ve özeti', [str_contains($h, '02.12.2026 03:00'), str_contains($h, '3 kaynak: 1 güncel, 1 onay bekliyor, 1 hata')], [true, true]);
$eq('og panel: kaynak tablosu (satırlar, süzgeç verisi, kaçış, yalnız-öneri kilidi, araç linki)', [
    substr_count($h, 'data-og-kod='), str_contains($h, 'data-f-durum="bekliyor"'), str_contains($h, 'data-f-durum="yok"'), str_contains($h, 'data-f-mod="oneri"'),
    str_contains($h, 'GİB duyuru &lt;x&gt;'), str_contains($h, 'GİB duyuru <x>'), (bool) preg_match('/name="kaynak\[gib_html\]\[otomatik_uygula\]"[^>]*disabled/', $h),
    str_contains($h, '+2 araç daha'), str_contains($h, 'href="/araclar/kira-artis"'), str_contains($h, 'name="kaynak[yeni_kaynak][aktif]" value="1" data-og-ayar="aktif">'),
], [4, true, true, true, true, false, true, true, true, true]);
$eq('og panel: sorgu denetimleri JS yokken gizli + "JS gerekir" notu', [
    (bool) preg_match('/<span class="og-js og-dugme-cift" hidden>\s*<button type="button" class="btn btn-ghost btn-sm" data-og-tek="0"/', $h),
    str_contains($h, 'data-og-coklu="1" disabled'), str_contains($h, '<noscript><small class="muted">JS gerekir</small></noscript>'),
], [true, true, true]);
$eq('og panel: modal (dialog, uyarı metni, ilerleme, aria-live, Durdur/Kapat)', [
    str_contains($h, '<dialog class="modal og-modal"'), str_contains($h, 'Sorgulama sürerken yönetim panelinden çıkmayın ve bu kutuyu kapatmayın; pencere kapanırsa işlem durur.'),
    str_contains($h, '<progress'), str_contains($h, 'aria-live="polite" aria-atomic="true" data-og-simdi'), str_contains($h, 'data-og-durdur>Durdur<'), str_contains($h, 'data-og-kapat>Kapat<'),
], [true, true, true, true, true, true]);
preg_match('#<script type="application/json" id="og-veri">(.*?)</script>#s', $h, $ogM);
$eq('og panel: JSON veri bloğu', json_decode($ogM[1] ?? 'null', true), ['sorgula' => '/yonetim/otomatik-guncelleme/sorgula', 'ayar' => '/yonetim/otomatik-guncelleme/ayar', 'hazir' => true]);
$eq('og panel: öneri (fark, neden, onayla/reddet formu) ve geçmiş (geri al yalnız uygulanmış + geri alınmamış)', [
    str_contains($h, 'action="/yonetim/otomatik-guncelleme/oneri/7/onayla"'), str_contains($h, 'action="/yonetim/otomatik-guncelleme/oneri/7/reddet"'),
    str_contains($h, 'Neden onay gerekiyor: aralık dışı'), str_contains($h, '2026-11 <small class="muted">(yeni satır)</small>'),
    str_contains($h, 'action="/yonetim/otomatik-guncelleme/gecmis/9/geri-al"'), str_contains($h, '/gecmis/5/geri-al'), str_contains($h, 'mesaj &lt;b&gt;9'),
    str_contains($h, 'href="/yonetim/otomatik-guncelleme/gecmis">Tüm geçmiş'),
], [true, true, true, true, true, false, true, true]);

// Süzgeç görünümde de uygulanır (JS kapalı): durum=bekliyor → yalnız gib_html görünür
[$h2, $s2] = $ogRender('admin/otomatik-guncelleme/index', array_merge($ogVeri, ['f' => ['q' => '', 'kategori' => '', 'durum' => 'bekliyor', 'siklik' => '', 'mod' => '']]));
preg_match_all('/<tr data-ara="[^"]*"[^>]*data-og-kod="([^"]+)"[^>]*?(\shidden)?>/', $h2, $ogT, PREG_SET_ORDER);
$eq('og panel: sunucu süzgeci (durum=bekliyor)', [$s2, array_values(array_map(static fn ($m) => $m[1], array_filter($ogT, static fn ($m) => empty($m[2])))), str_contains($h2, 'data-liste-sunucu')], [[], ['gib_html'], true]);
[$h3] = $ogRender('admin/otomatik-guncelleme/index', array_merge($ogVeri, ['f' => ['q' => 'kira artis', 'kategori' => 'Faiz', 'durum' => '', 'siklik' => '']]));
preg_match_all('/<tr data-ara="[^"]*"[^>]*data-og-kod="([^"]+)"[^>]*?(\shidden)?>/', $h3, $ogT, PREG_SET_ORDER);
$eq('og panel: arama (araç adı, Türkçe duyarsız) + kategori', array_values(array_map(static fn ($m) => $m[1], array_filter($ogT, static fn ($m) => empty($m[2])))), ['tcmb_faiz']);

// Tablolar kurulmamış + ayar kapalı + boş veri: uyarı, cron uyarısı yok, sorgu "hazır değil"
[$h4, $s4] = $ogRender('admin/otomatik-guncelleme/index', ['ayar' => ['aktif' => false, 'son_calisma' => null, 'tablolar_hazir' => false]]);
$eq('og panel: boş veri / tablolar hazır değil', [$s4, str_contains($h4, 'Veritabanı güncellemesi gerekli'), str_contains($h4, 'og-cron-uyari'), str_contains($h4, '"hazir":false'),
    str_contains($h4, 'Henüz tanımlı kaynak yok'), str_contains($h4, 'Onay bekleyen öneri yok'), str_contains($h4, 'Henüz sorgu yapılmadı')], [[], true, false, true, true, true, true]);

// Geçmiş sayfası
[$h5, $s5] = $ogRender('admin/otomatik-guncelleme/gecmis', ['kayitlar' => $ogVeri['sonGecmis'], 'sayfa' => 2, 'sayfaSayisi' => 3, 'toplam' => 75,
    'f' => ['kod' => 'tuik_tufe', 'durum' => '', 'onay' => ''], 'kaynaklar' => $ogVeri['kaynaklar'], 'yollar' => $ogVeri['yollar']]);
$eq('og panel: geçmiş sayfası (sayfalama süzgeci korur, geri al, CSP)', [$s5, str_contains($h5, 'Sayfa 2 / 3'), str_contains($h5, 'kod=tuik_tufe&amp;sayfa=3'),
    str_contains($h5, '/gecmis/9/geri-al'), $ogCspTemiz($h5), str_contains($h5, '<option value="tuik_tufe" selected>')], [[], true, true, true, [false, false, false], true]);

// Adaptör-b: izleme bildirimleri, EVDS gizli alanı, son çalışma zamanı/özeti (controller anahtarları), izleme kaynağı satırı
$ogBil = ['id' => 41, 'kod' => 'rg_izleme', 'zaman' => '2026-12-02 03:00:09', 'tetik' => 'cron', 'durum' => 'izleme', 'onay_durumu' => 'incelenecek',
    'mesaj' => 'KKDF', 'uygulandi' => false, 'degisiklikler' => [],
    'baslik' => 'Kaynak Kullanımını Destekleme Fonu <Kesintisi> Hakkında Karar', 'url' => 'https://www.resmigazete.gov.tr/eskiler/2026/11/20261127-14.pdf',
    'yayin_tarihi' => '2026-11-27', 'konu' => 'KKDF / BSMV', 'yayin' => 'Resmî Gazete',
    'parametreler' => [['skey' => 'kkdf_tuketici', 'label' => 'KKDF tüketici'], ['skey' => 'bsmv_konut', 'label' => 'bsmv_konut']],
    'araclar' => [['slug' => 'kredi-hesaplama', 'ad' => 'Kredi Hesaplama', 'url' => '/araclar/kredi-hesaplama']],
    'bildirim' => ['baslik' => 'x', 'url' => 'https://www.resmigazete.gov.tr/eskiler/2026/11/20261127-14.pdf', 'konu' => 'KKDF / BSMV']];
$ogVeriB = array_merge($ogVeri, [
    'bildirimler' => [$ogBil],
    'evds' => ['kayitli' => true, 'bozuk' => false],
    'ayar' => $ogVeri['ayar'] + ['son_calisma_zaman' => '2026-12-02 03:00:04', 'son_calisma_ozet' => '4 kaynak: 3 güncel, 1 onay bekliyor; 1 yeni düzenleme bildirimi'],
    'kaynaklar' => array_merge($ogVeri['kaynaklar'], [$ogKaynak('rg_izleme', 'RG izleme', 'İzleme', 'günlük', ['otomatik_uygun' => false, 'otomatik_uygula' => false,
        'izleme' => true, 'incelenecek' => 1, 'parametreler' => [], 'araclar' => []])]),
    'yollar' => $ogVeri['yollar'] + ['bildirim' => '/yonetim/otomatik-guncelleme/bildirim'],
]);
[$h6, $s6] = $ogRender('admin/otomatik-guncelleme/index', $ogVeriB);
$eq('og panel (b): uyarısız + CSP', [$s6, $ogCspTemiz($h6)], [[], [false, false, false]]);
$eq('og panel (b): incelenmesi gereken düzenlemeler (başlık kaçışlı, RG bağlantısı, konu, parametre/araç, incelendi formu)', [
    str_contains($h6, 'İncelenmesi gereken düzenlemeler'), str_contains($h6, 'Fonu &lt;Kesintisi&gt;'), str_contains($h6, 'href="https://www.resmigazete.gov.tr/eskiler/2026/11/20261127-14.pdf"'),
    str_contains($h6, 'Konu: KKDF / BSMV'), str_contains($h6, '2 ilgili parametre'), str_contains($h6, '<code>kkdf_tuketici</code>'), str_contains($h6, 'href="/araclar/kredi-hesaplama"'),
    str_contains($h6, 'action="/yonetim/otomatik-guncelleme/bildirim/41/incelendi"'), str_contains($h6, 'hiçbir değer değiştirilmedi'),
], [true, true, true, true, true, true, true, true, true]);
$eq('og panel (b): izleme kaynağı satırı ("yalnız bildirim", incelenecek rozeti)', [str_contains($h6, 'Yalnız bildirim üretir; hiçbir değeri değiştirmez.'), str_contains($h6, '1 incelenecek</a>')], [true, true]);
$eq('og panel (b): son çalışma zamanı ve özeti controller anahtarlarından', [str_contains($h6, '02.12.2026 03:00'), str_contains($h6, '4 kaynak: 3 güncel, 1 onay bekliyor; 1 yeni düzenleme bildirimi')], [true, true]);
$eq('og panel (b): EVDS alanı maskeli (password, değer yok, sil seçeneği, nasıl alınır)', [
    (bool) preg_match('/<input type="password" name="evds_api_anahtari" value=""/', $h6), str_contains($h6, 'autocomplete="new-password"'), str_contains($h6, 'name="evds_sil" value="1"'),
    str_contains($h6, 'evds3.tcmb.gov.tr'), str_contains($h6, 'API Anahtarı'), str_contains($h6, '>Kayıtlı<'),
], [true, true, true, true, true, true]);
[$h7] = $ogRender('admin/otomatik-guncelleme/index', array_merge($ogVeri, ['evds' => ['kayitli' => false, 'bozuk' => false]]));
$eq('og panel (b): EVDS kayıtlı değilken sil seçeneği yok; bildirim yokken boş metin', [str_contains($h7, 'name="evds_sil"'), str_contains($h7, 'Kayıtlı değil'), str_contains($h7, 'İncelenecek düzenleme yok')], [false, true, true]);
[$h8, $s8] = $ogRender('admin/otomatik-guncelleme/gecmis', ['kayitlar' => [$ogBil + ['kaynak_ad' => 'RG izleme']], 'sayfa' => 1, 'sayfaSayisi' => 1, 'toplam' => 1,
    'f' => ['kod' => '', 'durum' => 'izleme', 'onay' => 'incelenecek'], 'kaynaklar' => $ogVeriB['kaynaklar'], 'yollar' => $ogVeri['yollar']]);
$eq('og panel (b): geçmişte izleme kaydı ve süzgeç seçenekleri', [$s8, str_contains($h8, 'Düzenleme bildirimi</span>'), str_contains($h8, '>İncelenecek</span>'), str_contains($h8, 'Düzenleme metni'),
    str_contains($h8, '<option value="izleme" selected>'), str_contains($h8, '<option value="incelenecek" selected>')], [[], true, true, true, true, true]);
$eq('og panel (b): JS özetinde bildirim sayısı', str_contains((string) file_get_contents(ROOT_PATH . '/assets/js/admin-guncelleme.js'), 'yeni düzenleme bildirimi'), true);

// JS: istemci güdümlü döngü kuralları (tek kaynak/istek, AbortController, beforeunload, Esc=cancel, kapatınca durdur)
$ogJs = (string) file_get_contents(ROOT_PATH . '/assets/js/admin-guncelleme.js');
$eq('og panel: JS sözleşmesi', [
    str_contains($ogJs, "JSON.stringify({ kod, uygula: !!uygula, csrf })"), str_contains($ogJs, 'new AbortController()'), str_contains($ogJs, "'X-CSRF-Token': csrf"),
    str_contains($ogJs, "addEventListener('beforeunload'"), str_contains($ogJs, "removeEventListener('beforeunload'"), str_contains($ogJs, "modal.addEventListener('cancel'"),
    str_contains($ogJs, "addEventListener('pagehide'"), str_contains($ogJs, 'window.confirm('), !str_contains($ogJs, 'innerHTML'), !str_contains($ogJs, 'eval('),
], [true, true, true, true, true, true, true, true, true, true]);
$ogCss = (string) file_get_contents(ROOT_PATH . '/assets/css/admin.css');
$eq('og panel: CSS bölümü tek ve işaretli', [substr_count($ogCss, '/* === Otomatik güncelleme (OG, panel) === */'), substr_count($ogCss, '/* === SON: Otomatik güncelleme (OG, panel) === */')], [1, 1]);

// ---------- Gerçek controller → görünüm (yalnız MySQL/MariaDB test veritabanı; _panel_liste.php kalıbı: her istek ayrı süreçte index.php) ----------
if (!App\Core\Config::isTest() || App\Core\Database::instance()->driver() !== 'mysql' || !is_file(ROOT_PATH . '/app/controllers/admin/OtomatikGuncellemeController.php')) {
    return;
}
$ogDb = App\Core\Database::instance();
$ogPanel = '/' . trim((string) App\Core\Config::get('admin_path', 'yonetim'), '/');
$ogAdmin = $ogDb->insert('admins', ['username' => 'test_og_' . getmypid(), 'name' => 'Test', 'email' => 'test@example.com',
    'password_hash' => password_hash('Og-Parola-123', PASSWORD_DEFAULT), 'role' => 'admin', 'is_active' => 1, 'must_change_password' => 0, 'created_at' => App\Core\Database::now()]);
$ogBetik = sys_get_temp_dir() . '/og-istek-' . getmypid() . '.php';
file_put_contents($ogBetik, '<?php
$o = json_decode((string) file_get_contents($argv[1]), true);
$_SERVER["REQUEST_METHOD"] = $o["m"]; $_SERVER["REQUEST_URI"] = $o["u"]; $_SERVER["SCRIPT_NAME"] = "/index.php";
$_SERVER["HTTP_HOST"] = "localhost"; $_SERVER["REMOTE_ADDR"] = "127.0.0.1"; $_SERVER["HTTP_USER_AGENT"] = "og-testi";
if ($o["ajax"]) { $_SERVER["HTTP_X_REQUESTED_WITH"] = "fetch"; $_SERVER["HTTP_ACCEPT"] = "application/json"; }
parse_str((string) parse_url($o["u"], PHP_URL_QUERY), $_GET);
$_POST = $o["p"];
session_save_path(sys_get_temp_dir()); session_name("MA_OTURUM"); session_start();
$_SESSION["admin_id"] = $o["admin"]; $_SESSION["admin_ua"] = hash("sha256", "og-testi"); $_SESSION["_last"] = time();
$_SESSION["_csrf"] = "deneme-belirteci"; $_COOKIE["MA_OTURUM"] = session_id();
if ($o["m"] === "POST") { $_POST["_csrf"] = "deneme-belirteci"; }
register_shutdown_function(static function (): void { echo "\n@@KOD:" . http_response_code(); session_destroy(); });
require ' . var_export(ROOT_PATH . '/index.php', true) . ';
');
$ogIstek = static function (string $m, string $u, array $p = [], bool $ajax = false) use ($ogBetik, $ogAdmin): array {
    $j = $ogBetik . '.json';
    file_put_contents($j, json_encode(['m' => $m, 'u' => $u, 'p' => $p, 'admin' => $ogAdmin, 'ajax' => $ajax]));
    $out = (string) shell_exec(escapeshellarg(PHP_BINARY) . (($ini = php_ini_loaded_file()) ? ' -c ' . escapeshellarg($ini) : '') . ' ' . escapeshellarg($ogBetik) . ' ' . escapeshellarg($j) . ' 2>&1');
    @unlink($j);
    $kod = preg_match('/@@KOD:(\d+)\s*$/', $out, $m2) ? (int) $m2[1] : 0;
    return [$kod, preg_replace('/\n@@KOD:\d+\s*$/', '', $out)];
};
$ogSorun = static fn (string $o): bool => (bool) preg_match('/(Warning|Notice|Deprecated|Fatal error|SQLSTATE|Exception:)/', $o);
try {
    [$k, $o] = $ogIstek('GET', $ogPanel . '/otomatik-guncelleme');
    $eq('og panel (gerçek controller): sayfa 200, uyarısız, CSP temiz, menü etkin', [$k, $ogSorun($o), $ogCspTemiz($o), str_contains($o, 'Otomatik güncelleme</h1>'),
        str_contains($o, 'id="og-veri"'), (bool) preg_match('#href="[^"]*/otomatik-guncelleme" class="is-active"#', $o)], [200, false, [false, false, false], true, true, true]);
    $ogHazir = !str_contains($o, 'Veritabanı güncellemesi gerekli');
    [$k, $o] = $ogIstek('GET', $ogPanel . '/otomatik-guncelleme?durum=bekliyor&q=kira');
    $eq('og panel (gerçek controller): süzgeçli sayfa', [$k, $ogSorun($o), !$ogHazir || str_contains($o, '<option value="bekliyor" selected>')], [200, false, true]);
    if (!$ogHazir) {
        $eq('og panel (gerçek controller): tablolar yok → "hazır değil" uyarısı + sorgu pasif', [str_contains($o, '"hazir":false')], [true]);
        return;
    }
    [$k, $o] = $ogIstek('GET', $ogPanel . '/otomatik-guncelleme/gecmis');
    $eq('og panel (gerçek controller): geçmiş sayfası', [$k, $ogSorun($o), str_contains($o, 'Otomatik güncelleme geçmişi'), $ogCspTemiz($o)], [200, false, true, [false, false, false]]);
    if (preg_match('/data-og-kod="([^"]+)"/', $ogIstek('GET', $ogPanel . '/otomatik-guncelleme')[1], $ogKm)) {
        // Panel JS'inin gönderdiği biçim: form-encoded tek kaynak + fetch başlıkları → {ok}
        [$k, $o] = $ogIstek('POST', $ogPanel . '/otomatik-guncelleme/ayar', ['islem' => 'kaynaklar', 'kaynak' => [$ogKm[1] => ['aktif' => '0']]], true);
        $ogJ = (array) json_decode(trim($o), true);
        $eq('og panel (gerçek controller): satır ayarı fetch → ok', [$k, $ogJ['ok'] ?? null], [200, true]);
        $ogIstek('POST', $ogPanel . '/otomatik-guncelleme/ayar', ['islem' => 'kaynaklar', 'kaynak' => [$ogKm[1] => ['aktif' => '1']]], true);
    }
    // Adaptör-b: EVDS gizli ayarı — şifreli saklanır, sayfada/yanıtta/işlem kaydında açık değer yok; boş → korunur; sil → silinir
    if (App\Core\Crypto::appKeyValid((string) App\Core\Config::get('app_key', ''))) {
        $ogGizli = 'OgEvdsDeneme' . getmypid();
        $ogAudit = (int) $ogDb->value('SELECT COALESCE(MAX(id), 0) FROM audit_log');
        [$k, $o] = $ogIstek('POST', $ogPanel . '/otomatik-guncelleme/ayar', ['islem' => 'evds', 'evds_api_anahtari' => $ogGizli], true);
        App\Core\Settings::flush();
        $ogHam = (string) $ogDb->value('SELECT svalue FROM settings WHERE skey = ?', ['evds_api_anahtari']);
        [$k2, $o2] = $ogIstek('GET', $ogPanel . '/otomatik-guncelleme');
        $ogAuditMetin = (string) json_encode($ogDb->fetchAll('SELECT * FROM audit_log WHERE id > ?', [$ogAudit]), JSON_UNESCAPED_UNICODE);
        $eq('og panel (gerçek, b): EVDS anahtarı şifreli kaydedilir, hiçbir yerde açık görünmez', [$k, str_contains($o, $ogGizli), str_starts_with($ogHam, 's1:') || str_starts_with($ogHam, 'g1:'),
            str_contains($ogHam, $ogGizli), App\Core\Guncelleme\GizliAyar::evdsAnahtari() === $ogGizli, $k2, str_contains($o2, $ogGizli), str_contains($o2, '>Kayıtlı<'),
            str_contains($ogAuditMetin, $ogGizli), str_contains($ogAuditMetin, 'EVDS API anahtar'),
            (string) $ogDb->value('SELECT label FROM settings WHERE skey = ?', ['evds_api_anahtari'])],
            [200, false, true, false, true, 200, false, true, false, true, '']);
        $ogIstek('POST', $ogPanel . '/otomatik-guncelleme/ayar', ['islem' => 'evds', 'evds_api_anahtari' => ''], true);
        App\Core\Settings::flush();
        $eq('og panel (gerçek, b): boş gönderim mevcut anahtarı korur', App\Core\Guncelleme\GizliAyar::evdsAnahtari(), $ogGizli);
        [$k] = $ogIstek('POST', $ogPanel . '/otomatik-guncelleme/ayar', ['islem' => 'evds', 'evds_api_anahtari' => 'ab<c'], true);
        App\Core\Settings::flush();
        $eq('og panel (gerçek, b): geçersiz biçim 422, eski korunur', [$k, App\Core\Guncelleme\GizliAyar::evdsAnahtari()], [422, $ogGizli]);
        $ogIstek('POST', $ogPanel . '/otomatik-guncelleme/ayar', ['islem' => 'evds', 'evds_sil' => '1'], true);
        App\Core\Settings::flush();
        $eq('og panel (gerçek, b): sil → boş', [App\Core\Guncelleme\GizliAyar::evdsAnahtari(), (string) $ogDb->value('SELECT svalue FROM settings WHERE skey = ?', ['evds_api_anahtari'])], ['', '']);
    }
    // Adaptör-b: izleme bildirimi sayfada görünür, "incelendi" işaretlenir (parametreye dokunulmaz)
    $ogBid = $ogDb->insert('guncelleme_gecmis', ['kod' => 'rg_izleme', 'zaman' => App\Core\Database::now(), 'tetik' => 'cron', 'durum' => 'izleme',
        'mesaj' => 'Harçlar Kanunu Genel Tebliği (Seri No: 99)', 'degisiklikler' => json_encode(['degisiklikler' => [], 'yazimlar' => [], 'bildirim' => [
            'baslik' => 'Harçlar Kanunu Genel Tebliği (Seri No: 99)', 'url' => 'https://www.resmigazete.gov.tr/eskiler/2026/12/20261202-9.htm', 'tarih' => '2026-12-02',
            'konu' => 'Harçlar', 'yayin' => 'Resmî Gazete', 'parametreler' => ['harc_pasaport'], 'araclar' => []]], JSON_UNESCAPED_UNICODE),
        'ozet' => hash('sha256', 'og-panel-test-' . getmypid()), 'uygulandi' => 0, 'onay_durumu' => 'incelenecek']);
    [$k, $o] = $ogIstek('GET', $ogPanel . '/otomatik-guncelleme');
    $eq('og panel (gerçek, b): bildirim bölümünde', [$k, $ogSorun($o), str_contains($o, 'Harçlar Kanunu Genel Tebliği (Seri No: 99)'), str_contains($o, '/bildirim/' . $ogBid . '/incelendi'),
        str_contains($o, '<code>harc_pasaport</code>')], [200, false, true, true, true]);
    [$k, $o] = $ogIstek('POST', $ogPanel . '/otomatik-guncelleme/bildirim/' . $ogBid . '/incelendi', [], true);
    $eq('og panel (gerçek, b): incelendi → kapanır, ikinci kez 409', [$k, (string) $ogDb->value('SELECT onay_durumu FROM guncelleme_gecmis WHERE id = ?', [$ogBid]),
        $ogIstek('POST', $ogPanel . '/otomatik-guncelleme/bildirim/' . $ogBid . '/incelendi', [], true)[0]], [200, 'incelendi', 409]);
    $ogDb->delete('guncelleme_gecmis', 'id = ?', [$ogBid]);
} finally {
    @unlink($ogBetik);
    $ogDb->delete('admins', 'id = ?', [$ogAdmin]);
}
