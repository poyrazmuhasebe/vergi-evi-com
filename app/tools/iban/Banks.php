<?php
declare(strict_types=1);

namespace App\Tools\Iban;

/**
 * TR IBAN banka kodu (IBAN'ın 5–9. karakterleri; 4 haneli EFT/FAST kodunun başına 0 eklenmiş hâli) → banka adı.
 * Kaynak: TCMB "FAST Sistemi Katılımcı Listesi (2026)" PDF'i (tcmb.gov.tr → FAST → Katılımcılar; 15.10.2026 tarihli
 * Aytemiz Yatırım Bankası katılım notunu içeren sürüm). Tablodaki 38 bankanın her biri bu listede aynı kod ve unvanla yer alır
 * (Enpara Bank 0157, Dünya Katılım 0214 dahil). Kaynak ve kontrol tarihi: 22.11.2026.
 * Yalnızca bankalar alınmıştır; ödeme ve elektronik para kuruluşları (08xx/09xx) ve PTT (0807) listeye konmamıştır.
 * FAST'a katılmayan bankalar (ör. Citibank, Deutsche Bank) resmî bir kod listesiyle teyit edilemediği için eklenmemiştir.
 * Listede olmayan bir kod IBAN'ı geçersiz yapmaz; yalnızca banka adı gösterilmez.
 */
final class Banks
{
    public const SOURCE = 'TCMB FAST Sistemi Katılımcı Listesi 2026 (kaynak ve kontrol tarihi: 22.11.2026)';

    /** @var array<string, string> */
    public const LIST = [
        '00010' => 'T.C. Ziraat Bankası',
        '00012' => 'Türkiye Halk Bankası',
        '00015' => 'Türkiye Vakıflar Bankası',
        '00032' => 'Türk Ekonomi Bankası (TEB)',
        '00046' => 'Akbank',
        '00059' => 'Şekerbank',
        '00060' => 'Türk Ticaret Bankası',
        '00062' => 'Türkiye Garanti Bankası',
        '00064' => 'Türkiye İş Bankası',
        '00067' => 'Yapı ve Kredi Bankası',
        '00099' => 'ING Bank',
        '00103' => 'Fibabanka',
        '00109' => 'ICBC Turkey Bank',
        '00111' => 'QNB Bank',
        '00123' => 'HSBC Bank',
        '00124' => 'Alternatifbank',
        '00125' => 'Burgan Bank',
        '00134' => 'Denizbank',
        '00135' => 'Anadolubank',
        '00143' => 'Aktif Yatırım Bankası',
        '00146' => 'Odea Bank',
        '00152' => 'Destek Yatırım Bankası',
        '00153' => 'Misyon Yatırım Bankası',
        '00154' => 'Tera Yatırım Bankası',
        '00157' => 'Enpara Bank',
        '00158' => 'Colendi Bank',
        '00159' => 'Fups Bank',
        '00160' => 'Ziraat Dinamik Banka',
        '00161' => 'Aytemiz Yatırım Bankası',
        '00203' => 'Albaraka Türk Katılım Bankası',
        '00205' => 'Kuveyt Türk Katılım Bankası',
        '00206' => 'Türkiye Finans Katılım Bankası',
        '00209' => 'Ziraat Katılım Bankası',
        '00210' => 'Vakıf Katılım Bankası',
        '00211' => 'Türkiye Emlak Katılım Bankası',
        '00212' => 'Hayat Finans Katılım Bankası',
        '00213' => 'T.O.M. Katılım Bankası',
        '00214' => 'Dünya Katılım Bankası',
    ];

    public const BIC_SOURCE = 'Üçüncü taraf SWIFT kodu dizinleri (theswiftcodes.com, wise.com, xe.com; resmî bir liste değildir, kontrol tarihi 02.12.2026)';

    /**
     * Banka kodu → SWIFT/BIC (8 karakter, genel müdürlük; ISO 9362). Türkiye için kamuya açık resmî BIC listesi yoktur (TCMB katılımcı
     * listesi BIC vermez, SWIFT dizini ücretlidir); değerler üçüncü taraf dizinlerden derlenmiştir ve yalnız kaynaklarda tutarlı görünenler
     * alınmıştır (docs/arastirma/yeni-araclar/kip-iban-swift.md §3, "ikincil"). Çelişkili ya da tek kaynaklı olanlar (Türk Ticaret Bankası,
     * Destek, Misyon, Tera, Enpara, Colendi, Fups, Ziraat Dinamik, Aytemiz, Hayat Finans, T.O.M., Dünya Katılım) birincil teyide kadar
     * listede yoktur ("—" gösterilir). Şube BIC'i IBAN'dan çıkarılamaz; üretilmez.
     * @var array<string, string>
     */
    public const BIC = [
        '00010' => 'TCZBTR2A', '00012' => 'TRHBTR2A', '00015' => 'TVBATR2A', '00032' => 'TEBUTRIS', '00046' => 'AKBKTRIS', '00059' => 'SEKETR2A',
        '00062' => 'TGBATRIS', '00064' => 'ISBKTRIS', '00067' => 'YAPITRIS', '00099' => 'INGBTRIS', '00103' => 'FBHLTRIS', '00109' => 'ICBKTRIS',
        '00111' => 'FNNBTRIS', '00123' => 'HSBCTRIX', '00124' => 'ALFBTRIS', '00125' => 'TEKFTRIS', '00134' => 'DENITRIS', '00135' => 'ANDLTRIS',
        '00143' => 'CAYTTRIS', '00146' => 'ODEATRIS', '00203' => 'BTFHTRIS', '00205' => 'KTEFTRIS', '00206' => 'AFKBTRIS', '00209' => 'ZKBATRIS',
        '00210' => 'VAKFTRIS', '00211' => 'EMLATRIS',
    ];

    public static function name(string $code): ?string
    {
        return self::LIST[$code] ?? null;
    }

    /** Banka kodunun genel müdürlük BIC'i (8 karakter); listede yoksa null. */
    public static function bic(string $code): ?string
    {
        return self::BIC[$code] ?? null;
    }
}
