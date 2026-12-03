<?php
declare(strict_types=1);

namespace App\Tools\Sermayeartirimi;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Num;
use App\Core\Tax;

/**
 * Sermaye artırımı masrafı (limited / anonim şirket).
 *   Rekabet Kurumu payı = kuruş(artış × rekabet_payi_onbinde / 10000) — 4054 s. K. md. 39/1-c ("sermaye artırımı halinde artan kısmın on binde dördü").
 *   Ticaret sicil harcı 0 (492 s. HK md. 123 son fıkra), damga vergisi 0 (DVK 2 sayılı tablo IV-16) — istisna, hesaplanmaz.
 *   Oda, TTSG ilan, noter ve diğer ücretler kullanıcı girdisi; toplam = Rekabet payı + ücretler.
 *   Anonim: nakdi artırılan payların sermaye_anonim_on_odeme_orani (%25) kadarı tescilden önce ödenir (TTK 344/1, 459/3); limitedde şart yok
 *   (tescilden itibaren 24 ay). Asgari sermaye (7887 s. CK): asgari_sermaye_limited / asgari_sermaye_anonim / asgari_sermaye_anonim_kayitli → uyarı.
 *
 * Formül sistemi: yayında sürüm varsa doğrulamalar ve tutarlar onunla (app/tools/sermayeartirimi/formul.json); yoksa ya da formül hata
 * verirse kod() (yedek) aynı işlem sırasıyla hesaplar. Aynı hesap assets/js/tools/sermayeartirimi.js'te.
 */
final class Calculator
{
    public const SIRKETLER = ['limited' => 'Limited şirket', 'anonim' => 'Anonim şirket', 'anonim_kayitli' => 'Anonim (kayıtlı sermaye)'];
    public const ARTIRIMLAR = ['nakdi' => 'Nakdi (bedelli)', 'ic' => 'İç kaynak (bedelsiz)', 'karma' => 'Karma'];
    public const PARAMETRELER = ['rekabet_payi_onbinde', 'sermaye_anonim_on_odeme_orani', 'asgari_sermaye_limited', 'asgari_sermaye_anonim', 'asgari_sermaye_anonim_kayitli'];
    public const CIKTILAR = ['artis', 'rekabet_payi', 'nakdi_kisim', 'ic_kaynak_kisim', 'on_odeme', 'ucretler', 'toplam_masraf', 'asgari_sermaye', 'asgari_alti'];
    public const ALANLAR = ['mevcut', 'yeni', 'nakdi', 'oda', 'ilan', 'noter', 'diger'];

    /** @return array<string, float> */
    public static function params(): array
    {
        return ['rekabet_payi_onbinde' => Tax::sayiParam('rekabet_payi_onbinde', 4.0),
            'sermaye_anonim_on_odeme_orani' => Tax::sayiParam('sermaye_anonim_on_odeme_orani', 25.0),
            'asgari_sermaye_limited' => Tax::sayiParam('asgari_sermaye_limited', 50000.0),
            'asgari_sermaye_anonim' => Tax::sayiParam('asgari_sermaye_anonim', 250000.0),
            'asgari_sermaye_anonim_kayitli' => Tax::sayiParam('asgari_sermaye_anonim_kayitli', 500000.0)];
    }

    private static function zorunlu(?float $x): float
    {
        return $x !== null && is_finite($x) && abs($x) <= 1e18 ? $x : -1.0;
    }

    private static function istege(?float $x): float
    {
        return $x === null ? 0.0 : self::zorunlu($x);
    }

    /**
     * @param array<string, mixed> $q
     * @return array<string, float|string>
     */
    public static function girdi(array $q): array
    {
        $s = static fn (string $k): string => is_string($q[$k] ?? null) ? trim($q[$k]) : '';
        return [
            'sirket' => array_key_exists($s('sirket'), self::SIRKETLER) ? $s('sirket') : 'limited',
            'mevcut' => self::zorunlu(Num::parse($s('mevcut'))),
            'yeni' => self::zorunlu(Num::parse($s('yeni'))),
            'artirim' => array_key_exists($s('artirim'), self::ARTIRIMLAR) ? $s('artirim') : 'nakdi',
            'nakdi' => self::zorunlu(Num::parse($s('nakdi'))),
            'oda' => self::istege(Num::parse($s('oda'))),
            'ilan' => self::istege(Num::parse($s('ilan'))),
            'noter' => self::istege(Num::parse($s('noter'))),
            'diger' => self::istege(Num::parse($s('diger'))),
        ];
    }

    /**
     * @param array<string, float|string> $f
     * @return array<string, float>
     */
    public static function hesapla(array $f): array
    {
        try {
            $c = Arac::calistir('sermayeartirimi', $f);
        } catch (DogrulamaHatasi $e) {
            throw new \InvalidArgumentException($e->getMessage(), self::alanKodu($e->alan));
        }
        if ($c !== null) {
            $r = [];
            foreach (self::CIKTILAR as $k) {
                if (!is_float($c[$k] ?? null)) {
                    $r = null;
                    break;
                }
                $r[$k] = $c[$k];
            }
            if ($r !== null) {
                return $r;
            }
        }
        return self::kod($f, self::params());
    }

    private static function alanKodu(?string $alan): int
    {
        $i = array_search($alan === null ? 'mevcut' : explode(',', $alan)[0], self::ALANLAR, true);
        return $i === false ? 0 : (int) $i;
    }

    private static function hata(string $mesaj, string $alan): never
    {
        throw new \InvalidArgumentException($mesaj, self::alanKodu($alan));
    }

    /**
     * Koddaki (yedek) hesap — formul.json ile aynı doğrulama sırası, mesajlar ve işlem sırası.
     * @param array<string, float|string> $f
     * @param array<string, float> $p
     * @return array<string, float>
     */
    public static function kod(array $f, array $p): array
    {
        if (!($f['mevcut'] > 0 && $f['mevcut'] <= 1e13)) {
            self::hata('Mevcut (tescilli) sermayeyi girin (0\'dan büyük).', 'mevcut');
        }
        if (!($f['yeni'] > $f['mevcut'] && $f['yeni'] <= 1e13)) {
            self::hata('Yeni sermaye mevcut sermayeden büyük olmalı.', 'yeni');
        }
        if (!($f['artirim'] !== 'karma' || ($f['nakdi'] > 0 && $f['nakdi'] < $f['yeni'] - $f['mevcut']))) {
            self::hata('Karma artırımda nakdi kısım 0\'dan büyük ve artış tutarından küçük olmalı.', 'nakdi');
        }
        foreach (['oda', 'ilan', 'noter', 'diger'] as $k) {
            if (!($f[$k] >= 0 && $f[$k] <= 1e13)) {
                self::hata('Oda, ilan, noter ve diğer masraflar 0 veya daha büyük olmalı.', 'oda');
            }
        }
        $artis = Num::round2($f['yeni'] - $f['mevcut']);
        $rekabet = Num::round2($artis * $p['rekabet_payi_onbinde'] / 10000);
        $nakdi = $f['artirim'] === 'nakdi' ? $artis : ($f['artirim'] === 'karma' ? $f['nakdi'] : 0.0);
        $ucret = Num::round2($f['oda'] + $f['ilan'] + $f['noter'] + $f['diger']);
        $asgari = $f['sirket'] === 'limited' ? $p['asgari_sermaye_limited'] : ($f['sirket'] === 'anonim' ? $p['asgari_sermaye_anonim'] : $p['asgari_sermaye_anonim_kayitli']);
        return ['artis' => $artis, 'rekabet_payi' => $rekabet, 'nakdi_kisim' => (float) $nakdi, 'ic_kaynak_kisim' => Num::round2($artis - $nakdi),
            'on_odeme' => $f['sirket'] !== 'limited' ? Num::round2($nakdi * $p['sermaye_anonim_on_odeme_orani'] / 100) : 0.0,
            'ucretler' => $ucret, 'toplam_masraf' => Num::round2($rekabet + $ucret), 'asgari_sermaye' => (float) $asgari,
            'asgari_alti' => $f['yeni'] < $asgari ? 1.0 : 0.0];
    }

    /**
     * @param array<string, float|string> $f
     * @param array<string, float> $r
     * @return string[]
     */
    public static function notlar(array $f, array $r): array
    {
        $n = [];
        if ($r['asgari_alti'] > 0) {
            $n[] = 'Yeni sermaye ' . ($f['sirket'] === 'limited' ? 'limited şirket' : ($f['sirket'] === 'anonim' ? 'anonim şirket' : 'kayıtlı sermaye sistemindeki anonim şirketin başlangıç')) . ' asgari sermayesinin (' . Num::tl($r['asgari_sermaye'])
                . ' TL) altında kalıyor; eski şirketlerin sermayelerini 31.12.2027\'ye kadar asgari tutara yükseltmesi gerekir.';
        }
        $n[] = $f['sirket'] !== 'limited'
            ? 'Anonim şirkette nakden taahhüt edilen payların en az %25\'i tescilden önce ödenir; kalanı genel kurul kararına göre ödenir.'
            : 'Limited şirkette nakdi payların tescilden önce ödenmesi şartı yoktur; artırılan sermaye tescilden itibaren 24 ay içinde ödenir.';
        if ($r['ic_kaynak_kisim'] > 0) {
            $n[] = 'İç kaynaklardan (yedekler, enflasyon düzeltmesi farkları) yapılan artırım kâr dağıtımı sayılmaz; kâr payı stopajı doğmaz. Bu kısımda Rekabet Kurumu payının uygulaması kurumdan teyit edilmelidir.';
        }
        if ($r['nakdi_kisim'] > 0) {
            $n[] = 'Nakdi sermaye artırımında, şartları sağlanırsa kurumlar vergisi matrahından faiz indirimi (KVK md. 10/1-ı) yapılabilir; bu araç indirimi hesaplamaz.';
        }
        return $n;
    }

    /**
     * @param array<string, mixed> $q
     * @return array{in: array<string, string>, f: array, sonuc: ?array, notlar: string[], hata: ?string, hataAlan: string}
     */
    public static function sorgu(array $q): array
    {
        $s = static fn (string $k): string => is_string($q[$k] ?? null) ? trim($q[$k]) : '';
        $f = self::girdi($q);
        $in = ['sirket' => $f['sirket'], 'mevcut' => $s('mevcut'), 'yeni' => $s('yeni'), 'artirim' => $f['artirim'], 'nakdi' => $s('nakdi'),
            'oda' => $s('oda'), 'ilan' => $s('ilan'), 'noter' => $s('noter'), 'diger' => $s('diger')];
        if ($in['yeni'] === '') {
            $gonderildi = array_key_exists('yeni', $q) && $q['yeni'] !== null;
            return ['in' => $in, 'f' => $f, 'sonuc' => null, 'notlar' => [], 'hata' => $gonderildi ? 'Yeni sermaye mevcut sermayeden büyük olmalı.' : null, 'hataAlan' => 'yeni'];
        }
        try {
            $r = self::hesapla($f);
            return ['in' => $in, 'f' => $f, 'sonuc' => $r, 'notlar' => self::notlar($f, $r), 'hata' => null, 'hataAlan' => ''];
        } catch (\InvalidArgumentException $e) {
            return ['in' => $in, 'f' => $f, 'sonuc' => null, 'notlar' => [], 'hata' => $e->getMessage(), 'hataAlan' => self::ALANLAR[$e->getCode()] ?? 'mevcut'];
        }
    }
}
