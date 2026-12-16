<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Değişiklik günlüğü (/degisiklik-gunlugu, içerikte {{tablo:degisiklik-gunlugu}}): elle tutulan bir liste değil, sitenin kendi
 * kayıtlarından üretilir; bu yüzden bakım istemez ve atlanan bir değişiklik olmaz.
 *  - Araç: içerik tarihi (content_updated_at; sayfadaki "Son güncelleme" ile aynı alan) pencere içinde olan yayındaki araçlar
 *    (beta sayfası noindex olduğu için girmez).
 *  - Oran ve rehber sayfası: güncelleme tarihi pencere içinde olan aktif sayfalar.
 *  - Değer: yayına alınan parametre kayıtları (yürürlük tarihiyle); yıl devrinde önceki yılın değerinin aynen kopyalandığı kayıtlar
 *    değişiklik olmadığı için girmez.
 * Aynı gün aynı türde GRUP_ESIGI ya da daha fazla değişiklik (ör. toplu içerik geçişinde onlarca araç) tek satırda toplanır: satır
 * kaç sayfanın değiştiğini söyler, sayfalar açılır listede tek tek bağlantılıdır. Böylece aynı genel cümle listeyi doldurmaz ve
 * satır sınırı geçmişi kesmez; yine de kesilirse başlık bunu ve listenin başladığı günü açıkça yazar.
 * Yalnız ne zaman neyin değiştiği söylenir; metin farkı ya da değerin kendisi burada gösterilmez (değer ilgili oran sayfasındadır).
 * Bilgi hatası düzeltmeleri ayrıca Editoryal İlkeler sayfasındaki düzeltme günlüğünde açıklanır.
 */
final class DegisiklikGunlugu
{
    /** Listelenen geçmiş (gün). */
    public const GUN = 90;
    /** Tabloda en çok bu kadar satır (en yeniler; gruplanmış satır bir sayılır). */
    public const SATIR = 150;
    /** Aynı gün aynı türde bu kadar ya da daha fazla değişiklik tek satırda toplanır. */
    public const GRUP_ESIGI = 3;

    /** Türün çoğul adı (grup satırında "12 araç"). */
    private const SAYI_ADI = ['Araç' => 'araç', 'Oran sayfası' => 'oran sayfası', 'Rehber' => 'rehber', 'Değer' => 'değer'];
    private const GRUP_METNI = [
        'Araç' => 'Açıklama, örnek ya da hesap güncellendi',
        'Oran sayfası' => 'Sayfa metni güncellendi',
        'Rehber' => 'Sayfa metni güncellendi',
        'Değer' => 'Değerler yayına alındı (yürürlük tarihleri listede)',
    ];

    /**
     * @return list<array{tarih:string, tur:string, ad:string, url:?string, metin:string, ogeler:list<array{ad:string, url:?string}>}>
     *   en yeni üstte, en çok SATIR satır; ogeler yalnız grup satırında dolu
     */
    public static function olaylar(?\DateTimeImmutable $bugun = null): array
    {
        return array_slice(self::tumu($bugun), 0, self::SATIR);
    }

    /** @return list<array{tarih:string, tur:string, ad:string, url:?string, metin:string, ogeler:list<array{ad:string, url:?string}>}> */
    private static function tumu(?\DateTimeImmutable $bugun = null): array
    {
        $bugun ??= Saat::bugun();
        $esik = $bugun->modify('-' . self::GUN . ' days')->format('Y-m-d 00:00:00');
        $db = Database::instance();
        $olaylar = [];

        foreach ($db->fetchAll("SELECT slug, name, content_updated_at, updated_at FROM tools WHERE is_active = 1 AND status NOT IN ('planned', 'beta')") as $t) {
            $tarih = Seo::contentDate($t);
            if ($tarih !== null && $tarih >= $esik) {
                $olaylar[] = ['tarih' => $tarih, 'tur' => 'Araç', 'ad' => (string) $t['name'], 'url' => '/araclar/' . $t['slug'],
                    'metin' => self::GRUP_METNI['Araç']];
            }
        }
        foreach ($db->fetchAll("SELECT slug, section, title, updated_at FROM pages WHERE is_active = 1 AND section IN ('oranlar', 'rehber') AND updated_at >= ?", [$esik]) as $p) {
            $olaylar[] = ['tarih' => (string) $p['updated_at'], 'tur' => $p['section'] === 'oranlar' ? 'Oran sayfası' : 'Rehber', 'ad' => (string) $p['title'],
                'url' => '/' . $p['section'] . '/' . $p['slug'], 'metin' => 'Sayfa metni güncellendi'];
        }
        $etiketler = [];
        foreach ($db->fetchAll("SELECT skey, label FROM settings WHERE sgroup = 'parametreler'") as $s) {
            $etiketler[(string) $s['skey']] = trim((string) ($s['label'] ?? ''));
        }
        $rows = $db->fetchAll("SELECT skey, valid_from, note, updated_at FROM param_values WHERE status = 'yayinda' AND updated_at >= ? ORDER BY updated_at DESC", [$esik]);
        foreach ($rows as $r) {
            $etiket = $etiketler[(string) $r['skey']] ?? '';
            if ($etiket === '' || str_starts_with((string) $r['note'], YilDevri::NOT)) {
                continue; // etiketsiz iç kayıt ya da yıl devri kopyası
            }
            $olaylar[] = ['tarih' => (string) $r['updated_at'], 'tur' => 'Değer', 'ad' => $etiket, 'url' => null,
                'metin' => 'Yürürlük tarihi ' . date('d.m.Y', (int) strtotime((string) $r['valid_from'])) . ' olan değer yayına alındı'];
        }

        // Aynı gün + aynı tür: eşik ve üstü tek satır (tarih grubun en yeni olayı; öğeler ada göre)
        $kume = [];
        foreach ($olaylar as $o) {
            $kume[substr($o['tarih'], 0, 10) . '|' . $o['tur']][] = $o;
        }
        $satirlar = [];
        foreach ($kume as $grup) {
            if (count($grup) < self::GRUP_ESIGI) {
                foreach ($grup as $o) {
                    $satirlar[] = $o + ['ogeler' => []];
                }
                continue;
            }
            usort($grup, static fn (array $a, array $b): int => strcmp($a['ad'], $b['ad']));
            $tur = $grup[0]['tur'];
            $satirlar[] = ['tarih' => max(array_column($grup, 'tarih')), 'tur' => $tur,
                'ad' => count($grup) . ' ' . (self::SAYI_ADI[$tur] ?? mb_strtolower($tur)), 'url' => null,
                'metin' => self::GRUP_METNI[$tur] ?? $grup[0]['metin'],
                'ogeler' => array_map(static fn (array $o): array => [
                    'ad' => $tur === 'Değer' ? $o['ad'] . ' (' . preg_replace('/^Yürürlük tarihi (\S+) .*$/u', 'yürürlük $1', $o['metin']) . ')' : $o['ad'],
                    'url' => $o['url'],
                ], $grup)];
        }
        usort($satirlar, static fn (array $a, array $b): int => [$b['tarih'], $a['ad']] <=> [$a['tarih'], $b['ad']]);
        return $satirlar;
    }

    /** En yeni olayın tarihi (sayfanın "Son güncelleme"si için); olay yoksa null. */
    public static function sonTarih(): ?string
    {
        try {
            $o = self::olaylar();
        } catch (\Throwable) {
            return null;
        }
        return $o[0]['tarih'] ?? null;
    }

    public static function html(): string
    {
        $tumu = self::tumu();
        if ($tumu === []) {
            return '<p class="meta-line">' . e('Son ' . self::GUN . ' günde araç, oran sayfası ya da değer değişikliği yok.') . '</p>';
        }
        $o = array_slice($tumu, 0, self::SATIR);
        $baslik = count($tumu) > count($o)
            // Satır sınırı geçmişi kestiyse "son 90 gün" iddiası yerine listenin gerçekten kapsadığı gün yazılır
            ? 'En yeni ' . count($o) . ' satır: ' . date('d.m.Y', (int) strtotime((string) end($o)['tarih'])) . ' ve sonrası (son ' . self::GUN . ' günün tamamı sığmadı; en yeni üstte)'
            : 'Son ' . self::GUN . ' gündeki değişiklikler (en yeni üstte)';
        $baslik .= '; aynı gün aynı türde ' . self::GRUP_ESIGI . ' ya da daha fazla değişiklik tek satırda toplanır';
        $h = '<table class="tbl tbl-oran"><caption>' . e($baslik) . '</caption><thead><tr>'
            . '<th scope="col">Tarih</th><th scope="col">Tür</th><th scope="col">Sayfa ya da değer</th><th scope="col">Değişiklik</th></tr></thead><tbody>';
        $bag = static fn (string $ad, ?string $url): string => $url !== null ? '<a href="' . e(path($url)) . '">' . e($ad) . '</a>' : e($ad);
        foreach ($o as $r) {
            if ($r['ogeler'] !== []) {
                // Açılır liste JS istemez; öğeler sayfa kaynağında (SSR) her zaman bulunur
                $ad = '<details><summary>' . e($r['ad']) . '</summary><ul>'
                    . implode('', array_map(static fn (array $g): string => '<li>' . $bag($g['ad'], $g['url']) . '</li>', $r['ogeler']))
                    . '</ul></details>';
            } else {
                $ad = $bag($r['ad'], $r['url']);
            }
            $iso = date('Y-m-d', (int) strtotime($r['tarih']));
            $h .= '<tr><td><time datetime="' . e($iso) . '">' . e(date('d.m.Y', (int) strtotime($r['tarih']))) . '</time></td><td>' . e($r['tur'])
                . '</td><th scope="row">' . $ad . '</th><td>' . e($r['metin']) . '</td></tr>';
        }
        return $h . '</tbody></table>';
    }
}
