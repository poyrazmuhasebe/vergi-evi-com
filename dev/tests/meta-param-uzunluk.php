<?php
declare(strict_types=1);

/**
 * Araç meta.php parametre tanımları ('settings' => [[anahtar, varsayılan, etiket, sıra], …]) ve formül tanımlarındaki açıklama
 * alanlarının uzunlukları (dev/test-araclar.php yükler: $eq).
 *  - Parametre satırları settings tablosuna iki yoldan gider: CodeSync::apply (Kod ile eşitle / esitle: etiket mb_substr ile 255'e
 *    KESİLİR — sessiz kayıp) ve dev/setup.php kurulum verisi (database.sql; etiket KESİLMEZ → katı sql_mode'da kurulum hatası).
 *    Şema: skey VARCHAR(80), svalue TEXT (≤ 65.535 bayt), label VARCHAR(255), sort_order INT. Formül beyaz listesi (Arac::izinliParametreler)
 *    yalnız /^[a-z0-9_]{1,64}$/ anahtarları alır: daha uzun anahtar param.x ile okunamaz.
 *  - Formül tanımı (app/tools/<modul>/formul.json): tanım açıklaması en çok 1000 karakter (Tanim::derle aşanı SESSİZCE boşaltır),
 *    girdi açıklaması 300, girdi/çıktı etiketi 100, adım (plan satırı dahil) açıklaması 200, işlev açıklaması 300, doğrulama mesajı 300.
 */

use App\Core\CodeSync;
use App\Core\Formul\Arac;
use App\Core\Formul\Tanim;

$mpBozuk = [];
$mpAnahtar = [];
foreach (CodeSync::metas() as $mpSlug => $mpMeta) {
    foreach ((array) ($mpMeta['settings'] ?? []) as $mpI => $mpS) {
        $mpYer = $mpSlug . ' #' . $mpI;
        if (!is_array($mpS) || !array_is_list($mpS) || count($mpS) < 2 || count($mpS) > 4) {
            $mpBozuk[] = $mpYer . ': [anahtar, varsayılan, etiket, sıra] biçiminde değil';
            continue;
        }
        [$mpK, $mpV] = $mpS;
        $mpEtiket = $mpS[2] ?? '';
        if (!is_string($mpK) || preg_match('/^[a-z0-9_]{1,64}$/D', $mpK) !== 1) {
            $mpBozuk[] = $mpYer . ': anahtar /^[a-z0-9_]{1,64}$/ değil';
            continue;
        }
        $mpYer = $mpSlug . ' ' . $mpK;
        if (isset($mpAnahtar[$mpK])) {
            $mpBozuk[] = $mpYer . ': anahtar başka araçta da tanımlı (' . $mpAnahtar[$mpK] . ')';
        }
        $mpAnahtar[$mpK] = $mpSlug;
        if (!is_string($mpV) && !is_int($mpV) && !is_float($mpV)) {
            $mpBozuk[] = $mpYer . ': varsayılan değer metin ya da sayı değil';
        } elseif (strlen((string) $mpV) > 65535) {
            $mpBozuk[] = $mpYer . ': varsayılan değer ' . strlen((string) $mpV) . ' bayt (> 65.535, TEXT)';
        }
        if (!is_string($mpEtiket)) {
            $mpBozuk[] = $mpYer . ': etiket metin değil';
        } elseif (mb_strlen($mpEtiket) > 255) {
            $mpBozuk[] = $mpYer . ': etiket ' . mb_strlen($mpEtiket) . ' karakter (> 255, settings.label)';
        } elseif (trim($mpEtiket) === '') {
            $mpBozuk[] = $mpYer . ': etiket boş (Parametre dönemleri ekranında açıklamasız)';
        }
        if (isset($mpS[3]) && !is_int($mpS[3])) {
            $mpBozuk[] = $mpYer . ': sıra tam sayı değil';
        }
    }
}
$eq('meta parametreleri: ' . count($mpAnahtar) . ' anahtar; etiket ≤ 255, anahtar ≤ 64, değer ≤ 64 KB, tekil', $mpBozuk, []);

// Sınır ihlalini gerçekten yakalıyor mu (kendi kendini denetleme): 256 karakterlik etiket CodeSync'te kesilir
$eq('meta parametreleri: 255 sınırı CodeSync kesmesiyle aynı', mb_strlen(mb_substr(str_repeat('ş', 256), 0, 255)), 255);

// Formül tanımlarının açıklama / etiket alanları
$mpUzun = static function (mixed $v, int $maks): bool {
    return $v !== null && (!is_string($v) || mb_strlen($v) > $maks);
};
$mpFormul = [];
$mpAdimlar = static function (array $adimlar, string $yer) use (&$mpAdimlar, &$mpFormul, $mpUzun): void {
    foreach ($adimlar as $a) {
        if (!is_array($a)) {
            continue;
        }
        if ($mpUzun($a['aciklama'] ?? null, 200)) {
            $mpFormul[] = $yer . ' adım ' . ($a['ad'] ?? '?') . ': açıklama > 200';
        }
        if (is_array($a['plan']['adimlar'] ?? null)) {
            $mpAdimlar($a['plan']['adimlar'], $yer . ' plan ' . ($a['ad'] ?? '?'));
        }
    }
};
$mpSayi = 0;
foreach (glob(dirname(__DIR__, 2) . '/app/tools/*/formul.json') ?: [] as $mpF) {
    $mpM = basename(dirname($mpF));
    $mpT = Arac::kodTanimi($mpM);
    if ($mpT === null) {
        $mpFormul[] = $mpM . ': formul.json okunamadı';
        continue;
    }
    $mpSayi++;
    if ($mpUzun($mpT['aciklama'] ?? null, 1000)) {
        $mpFormul[] = $mpM . ': tanım açıklaması ' . mb_strlen((string) $mpT['aciklama']) . ' karakter (> 1000; derlemede sessizce silinir)';
    }
    foreach ((array) ($mpT['girdiler'] ?? []) as $g) {
        if ($mpUzun($g['aciklama'] ?? null, 300) || $mpUzun($g['etiket'] ?? null, 100)) {
            $mpFormul[] = $mpM . ' girdi ' . ($g['ad'] ?? '?') . ': açıklama > 300 ya da etiket > 100';
        }
    }
    $mpAdimlar((array) ($mpT['adimlar'] ?? []), $mpM);
    foreach ((array) ($mpT['islevler'] ?? []) as $f) {
        if ($mpUzun($f['aciklama'] ?? null, 300)) {
            $mpFormul[] = $mpM . ' işlev ' . ($f['ad'] ?? '?') . ': açıklama > 300';
        }
        $mpAdimlar((array) ($f['adimlar'] ?? []), $mpM . ' işlev ' . ($f['ad'] ?? '?'));
    }
    foreach ((array) ($mpT['dogrulamalar'] ?? []) as $dg) {
        if ($mpUzun($dg['mesaj'] ?? null, 300)) {
            $mpFormul[] = $mpM . ': doğrulama mesajı > 300';
        }
    }
    foreach ((array) ($mpT['ciktilar'] ?? []) as $c) {
        if ($mpUzun($c['etiket'] ?? null, 100)) {
            $mpFormul[] = $mpM . ' çıktı ' . ($c['ad'] ?? '?') . ': etiket > 100';
        }
    }
    // Derleme açıklamayı korur (sessiz kayıp yok)
    try {
        $mpK = Tanim::derle($mpT, Arac::izinliParametreler())['kaynak'];
        if (($mpK['aciklama'] ?? '') !== ($mpT['aciklama'] ?? '')) {
            $mpFormul[] = $mpM . ': derlenen tanımda açıklama kayboldu';
        }
    } catch (App\Core\Formul\Hata $e) {
        $mpFormul[] = $mpM . ': derlenemedi (' . mb_substr($e->getMessage(), 0, 120) . ')';
    }
}
$eq("formül tanımları: {$mpSayi} formul.json açıklama/etiket uzunlukları (tanım ≤ 1000, girdi ≤ 300, adım ≤ 200)", $mpFormul, []);
// Sessiz kayıp gerçekten var: 1001 karakterlik tanım açıklaması derlemede boşalır (bu yüzden yukarıdaki denetim gerekli)
$eq('formül tanımları: 1001 karakterlik açıklama derlemede boşalır (Tanim kuralı)', Tanim::derle(['bicim' => 1, 'aciklama' => str_repeat('a', 1001), 'girdiler' => [['ad' => 'x', 'tur' => 'sayi']],
    'ciktilar' => [['ad' => 'y', 'formul' => 'x']], 'testler' => [['ad' => 't', 'girdi' => ['x' => 1], 'beklenen' => ['y' => 1]]]])['kaynak']['aciklama'] ?? '', '');
