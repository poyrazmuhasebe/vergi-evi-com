<?php
declare(strict_types=1);

namespace App\Tools\Earsiv;

/**
 * GİB mesajlarının kullanıcıya anlaşılır karşılıkları (docs/E_ARSIV_ANALIZ.md §6).
 * Yalnızca gerçekten gözlenmiş metinler çevrilir; eşleşmeyen metin olduğu gibi gösterilir.
 */
final class Messages
{
    public const ZAMAN_ASIMI = 'GİB portalı zamanında yanıt vermedi. İstek GİB\'e ulaşmış olabilir: fatura oluşturma, silme, imzalama ya da iptal gibi bir işlem yapıyorsanız, tekrar denemeden önce "Belgeler" listesinden sonucunu kontrol edin (aksi halde işlem iki kez yapılabilir).';
    public const BAGLANTI_YOK = 'Sunucumuz GİB portalına ulaşamadı. GİB portalı geçici olarak erişilemiyor olabilir; birkaç dakika sonra tekrar deneyin.';
    public const SSL_HATASI = 'Sunucumuz GİB portalının güvenlik sertifikasını doğrulayamadı. Bu, sunucu yapılandırmasından kaynaklanan bir sorundur (kök sertifika paketi eksik); bilgileriniz GİB\'e gönderilmedi. Lütfen site yöneticisine bildirin.';
    public const OTURUM_BITTI = 'GİB oturumunuz sona erdi, lütfen tekrar giriş yapın.';
    public const GIRIS_BASARISIZ = 'Giriş başarısız. Kullanıcı kodunuzu ve şifrenizi kontrol edip tekrar deneyin.';
    public const BAKIM = 'GİB portalı beklenmeyen bir sayfa döndürdü; portal bakımda olabilir. Birkaç dakika sonra tekrar deneyin.';

    private const BILINEN = [
        'bu işlem için yetkiniz yok' => 'GİB bu isteği reddetti. Bu mesaj çoğunlukla gönderilen isteğin GİB tarafından tanınmadığını gösterir; hesabınızın yetkisiyle ilgili olmayabilir. Sorun sürerse işlemi GİB portalından yapın ve durumu bize bildirin.',
        'genel sistem hatası' => 'GİB tarafında beklenmeyen bir sistem hatası oluştu. Bir süre sonra tekrar deneyin; sürerse işlemi GİB portalından yapın.',
        'silinmiş belgeler düzenlenemez' => 'Bu belge GİB\'de silinmiş; silinmiş belgeler üzerinde işlem yapılamaz. Listeyi yenileyip belgenin durumunu kontrol edin.',
        'sisteme giriş için eksik bilgi' => 'Giriş bilgileri eksik gönderildi. Kullanıcı kodunu ve şifreyi girip tekrar deneyin.',
    ];

    private const OTURUM_PARCALARI = ['oturum sonland', 'token geçersiz', 'tekrar giriş yapınız', 'süresi dol'];

    /** Türkçe doğru küçük harf (İ→i, I→ı). */
    public static function lower(string $s): string
    {
        return mb_strtolower(str_replace(['İ', 'I'], ['i', 'ı'], $s), 'UTF-8');
    }

    public static function translate(string $raw): string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return 'GİB portalı işlemi reddetti.';
        }
        $low = self::lower($raw);
        foreach (self::BILINEN as $part => $desc) {
            if (str_contains($low, $part)) {
                $short = preg_replace('/\s+/u', ' ', $raw) ?? $raw;
                if (mb_strlen($short) > 160) {
                    $short = mb_substr($short, 0, 159) . '…';
                }
                return $desc . "\n\n(GİB mesajı: \"" . $short . '")';
            }
        }
        return $raw;
    }

    public static function isSessionError(string $raw): bool
    {
        $low = self::lower($raw);
        foreach (self::OTURUM_PARCALARI as $p) {
            if (str_contains($low, $p)) {
                return true;
            }
        }
        return false;
    }

    public static function outage(int $status): string
    {
        return sprintf('GİB portalı şu an hizmet vermiyor (HTTP %d). Bu geçici bir GİB kesintisi olabilir; art arda denemeyin, birkaç dakika sonra tekrar deneyin.', $status);
    }
}
