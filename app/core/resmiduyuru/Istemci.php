<?php
declare(strict_types=1);

namespace App\Core\ResmiDuyuru;

use App\Core\Guncelleme\Istemci as GuvenliIstemci;
use App\Core\Guncelleme\Yanit;

/**
 * Duyuru toplayıcının ağ çıkışı. Otomatik güncellemenin güvenli istemcisini (yalnız https/443, IP'ye ve özel ağa istek yok, gövde ve
 * süre sınırı, adrese sabitleme) .gov.tr ile sınırlar: izinli kök "gov.tr" olduğundan yönlendirme de yalnız başka bir .gov.tr
 * adresine izlenir. Kurumların günlüklerinde kim olduğumuz görünsün diye açık bir kullanıcı-ajanı gönderilir; kaynak başına ek başlık
 * yalnız EK_BASLIKLAR'dan olabilir. POST yalnız listesi sitenin kendi ön yüzünün herkese açık, kimlik doğrulamasız JSON listeleme
 * ucundan gelen kaynak içindir (Duyurular::KAYNAKLAR 'post'): salt okuma sorgusu, form ya da giriş değil.
 * Testler gonder()/gonderPost()'u ezen sahte alt sınıf kullanır.
 */
class Istemci extends GuvenliIstemci
{
    public const IZINLI = ['gov.tr'];
    public const KULLANICI_AJANI_BOT = 'VergiEviDuyuruBot/1.0 (+https://alanadi.com)';

    /**
     * Kaynak tanımının (Duyurular::KAYNAKLAR 'basliklar') gönderebileceği ek başlıklar. Kimliği değiştiren başlıklar (User-Agent,
     * Referer, Cookie …) bu listede yoktur ve atılır: kurum günlüklerinde her istek aynı açık bot kimliğiyle görünür.
     */
    public const EK_BASLIKLAR = ['x-requested-with', 'accept'];

    public function get(string $url, array $basliklar = []): Yanit
    {
        return parent::get($url, $this->kimlik($basliklar));
    }

    /** @param array<mixed>|string $govde */
    public function post(string $url, array|string $govde, array $basliklar = []): Yanit
    {
        return parent::post($url, $govde, $this->kimlik($basliklar));
    }

    /**
     * @param array<string, string> $basliklar
     * @return array<string, string>
     */
    private function kimlik(array $basliklar): array
    {
        $basliklar = array_filter($basliklar, static fn ($ad): bool => in_array(strtolower((string) $ad), self::EK_BASLIKLAR, true), ARRAY_FILTER_USE_KEY);
        $basliklar['User-Agent'] = self::KULLANICI_AJANI_BOT;
        $basliklar['Accept-Language'] ??= 'tr-TR,tr;q=0.9';
        return $basliklar;
    }
}
