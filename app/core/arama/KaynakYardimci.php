<?php
declare(strict_types=1);

namespace App\Core\Arama;

use App\Core\Database;
use App\Core\Tools;

/**
 * Kaynak sağlayıcılarının (app/core/arama/kaynaklar/*) ortak yardımcıları — Arama Kaynakları departmanı.
 * Sağlayıcı DEĞİLDİR (Kaynak arayüzünü uygulamaz; kaynaklar/ dizininde değildir).
 *  - tabloSayfasi(): {{tablo:ad}} yer tutucusunu taşıyan YAYINDAKİ sayfa (adres verinin bugünkü kaynağından, sabit yazılmaz)
 *  - aracAdresi(): modülün AKTİF araç kaydının adresi
 *  - duz(), kisa(): düz metin (HTML/yer tutucu temizliği) ve ≤N karakter özet
 *  - trBaslik(): BÜYÜK HARFLİ hesap adlarını Türkçe başlık biçimine çevirir
 *  - mevzuatKodlari(): "GVK md. 103", "4857 s.K. md. 17" → ['gvk 103', '4857 17'] (kimlik niteliğindeki mevzuat atıfları)
 */
final class KaynakYardimci
{
    /** @var array<string, array{url: string, baslik: string, imza: string}|null> */
    private static array $sayfalar = [];

    /** Kanun kısaltmaları (katlanmış) ve sayı adlı kanunlar: atıf ancak "md." / "madde" / "s.K." ile kurulmuşsa kod sayılır. */
    private const KANUNLAR = ['vuk', 'gvk', 'kvk', 'kdvk', 'otvk', 'dvk', 'hk', 'mtvk', 'vik', 'aatuhk', 'ttk', 'sgk'];

    /**
     * {{tablo:<ad>}} yer tutucusunu içeren aktif sayfa (bölüm 'oranlar' öncelikli); yoksa null (kaynak boş döner).
     * @return array{url: string, baslik: string, imza: string}|null
     */
    public static function tabloSayfasi(string $tablo): ?array
    {
        if (array_key_exists($tablo, self::$sayfalar)) {
            return self::$sayfalar[$tablo];
        }
        try {
            $r = Database::instance()->fetch(
                "SELECT slug, section, title, updated_at FROM pages WHERE is_active = 1 AND content LIKE ? ORDER BY (section = 'oranlar') DESC, id LIMIT 1",
                ['%{{tablo:' . $tablo . '}}%']
            );
        } catch (\Throwable) {
            $r = null;
        }
        if (!is_array($r)) {
            return self::$sayfalar[$tablo] = null;
        }
        $sec = (string) ($r['section'] ?? '');
        return self::$sayfalar[$tablo] = [
            'url' => ($sec !== '' ? '/' . $sec : '') . '/' . $r['slug'],
            'baslik' => (string) $r['title'],
            'imza' => $sec . '/' . $r['slug'] . '|' . ($r['updated_at'] ?? ''),
        ];
    }

    /** Testler ve uzun süreçler için istek içi sayfa önbelleğini boşaltır. */
    public static function sifirla(): void
    {
        self::$sayfalar = [];
    }

    /**
     * Modülün aktif araç kaydı (ör. 'vergidairesi' → /araclar/vergi-dairesi-kodlari); araç pasif ya da yoksa null.
     * @return array{url: string, ad: string, imza: string}|null
     */
    public static function aracAdresi(string $module): ?array
    {
        $t = Tools::byModule($module);
        if ($t === null || (int) $t['is_active'] !== 1) {
            return null;
        }
        return ['url' => '/araclar/' . $t['slug'], 'ad' => (string) $t['name'], 'imza' => $t['slug'] . '|' . ($t['updated_at'] ?? '')];
    }

    /** Dosyaların değişiklik imzası (mtime + boyut). */
    public static function dosyaImza(string ...$dosyalar): string
    {
        $out = [];
        foreach ($dosyalar as $f) {
            $out[] = (string) @filemtime($f) . ':' . (string) @filesize($f);
        }
        return implode(',', $out);
    }

    /** HTML/yer tutucu temizliği: düz metin, tek boşluk. */
    public static function duz(string $s): string
    {
        $s = (string) preg_replace('/<(script|style)\b.*?<\/\1>/is', ' ', $s);
        $s = (string) preg_replace('/\{\{[^}]*\}\}/', ' ', $s);
        $s = html_entity_decode(strip_tags(str_replace(['<', "\u{00A0}"], [' <', ' '], $s)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim((string) preg_replace('/\s+/u', ' ', $s));
    }

    /** En çok $max karakter; sözcük ortasında kesmez, kesilince "…". */
    public static function kisa(string $s, int $max = 160): string
    {
        $s = self::duz($s);
        if (mb_strlen($s) <= $max) {
            return $s;
        }
        $k = mb_substr($s, 0, $max - 1);
        $bosluk = mb_strrpos($k, ' ');
        if ($bosluk !== false && $bosluk > $max * 0.6) {
            $k = mb_substr($k, 0, $bosluk);
        }
        return rtrim($k, " ,;:.-–") . '…';
    }

    /** "İNDİRİLECEK KATMA DEĞER VERGİSİ" → "İndirilecek Katma Değer Vergisi" (bağlaçlar küçük). Karışık harfli metin olduğu gibi. */
    public static function trBaslik(string $s): string
    {
        if ($s !== mb_strtoupper(strtr($s, ['i' => 'İ', 'ı' => 'I']), 'UTF-8')) {
            return $s;
        }
        $kucuk = mb_strtolower(strtr($s, ['İ' => 'i', 'I' => 'ı']), 'UTF-8');
        $sozcukler = explode(' ', $kucuk);
        foreach ($sozcukler as $i => $w) {
            if ($w === '' || ($i > 0 && in_array($w, ['ve', 'ile', 'veya', 'ya', 'da', 'de', 'için'], true))) {
                continue;
            }
            $ilk = mb_substr($w, 0, 1);
            $ilk = $ilk === 'i' ? 'İ' : ($ilk === 'ı' ? 'I' : mb_strtoupper($ilk, 'UTF-8'));
            $sozcukler[$i] = $ilk . mb_substr($w, 1);
        }
        return implode(' ', $sozcukler);
    }

    /**
     * Metindeki mevzuat atıfları: "GVK md. 103" → 'gvk 103'; "4857 s.K. md. 17" → '4857 17'; "VUK 232" → 'vuk 232'.
     * Sayı adlı kanunda (4857, 5510, 6183, 488 …) "s.K." ya da "md." zorunludur (RG sayısı/tarihi kod sayılmasın).
     * @return list<string>
     */
    public static function mevzuatKodlari(string $s): array
    {
        $out = [];
        $kisalt = implode('|', self::KANUNLAR);
        $f = \App\Core\TextMatch::fold($s);
        // Kısaltmalı kanun: "gvk md 103", "vuk 232", "kdvk 9"
        if (preg_match_all('/\b(' . $kisalt . ')\s+(?:md\s+|madde\s+|muk\s+|(gec)\s+)?(\d{1,3})\b/', $f, $m, PREG_SET_ORDER)) {
            foreach ($m as $r) {
                // Geçici madde ayrı kod: "GVK geç. 67" → 'gvk gec 67' (GVK md. 67 ile karışmasın)
                $out[] = $r[1] . ($r[2] !== '' ? ' gec ' : ' ') . $r[3];
            }
        }
        // Sayı adlı kanun: "4857 s k md 17", "5510 md 81", "488 s k"
        if (preg_match_all('/\b(\d{3,4})\s+(?:s\s+k\s+)?(?:\(\d+\)\s+)?md\s+(\d{1,3})\b/', $f, $m, PREG_SET_ORDER)) {
            foreach ($m as $r) {
                $out[] = $r[1] . ' ' . $r[2];
            }
        }
        return array_values(array_unique($out));
    }
}
