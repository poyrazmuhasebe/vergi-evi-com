<?php
declare(strict_types=1);

namespace App\Core\Arama\Kaynaklar;

use App\Core\Arama\Kaynak;
use App\Core\Arama\Metin;
use App\Core\Database;
use App\Core\Takvim;

/**
 * Beyanname takvimi olayları (yayındakiler): /beyanname-takvimi#t-{id}. Tarihli belge: Search son günü geçmiş olayı sonuçlara almaz,
 * yaklaşanı öne alır (tarih sorgu anında değerlendirilir; dizin her gün yeniden üretilmez, bu yüzden süzme dizinde yapılmaz).
 */
final class TakvimOlaylari implements Kaynak
{
    public function kod(): string
    {
        return 'takvim';
    }

    public function grup(): string
    {
        return 'takvim';
    }

    public function imza(): string
    {
        try {
            $r = Database::instance()->fetch('SELECT COUNT(*) AS n, MAX(updated_at) AS u, SUM(is_active) AS a, MAX(id) AS m FROM takvim');
            return md5(json_encode($r) ?: '');
        } catch (\Throwable) {
            return 'yok';
        }
    }

    public function belgeler(): iterable
    {
        foreach (Takvim::active() as $r) {
            $tarih = (string) $r['tarih'];
            if (!Takvim::gecerliTarih($tarih)) {
                continue;
            }
            $d = new \DateTimeImmutable($tarih);
            $ay = Takvim::AYLAR[(int) $d->format('n')] . ' ' . $d->format('Y');
            $tur = Takvim::TURLER[(string) $r['tur']] ?? 'Diğer';
            $tarihMetni = Takvim::tarihKisa($d) . ' ' . Takvim::gunAdi($d);
            $aciklama = Metin::duz((string) ($r['aciklama'] ?? ''));
            yield [
                'id' => 'takvim:' . $r['id'],
                'baslik' => (string) $r['baslik'],
                'url' => '/beyanname-takvimi#t-' . (int) $r['id'],
                'alanlar' => [
                    (string) $r['baslik'],
                    $tur . ' ' . $ay . ' beyanname ödeme',
                    '',
                    'Beyanname takvimi ' . $tur . ' ' . Takvim::KITLELER[Takvim::kitle((string) $r['tur'])][0],
                    $aciklama,
                    '',
                    Metin::duz((string) ($r['kaynak'] ?? '')),
                ],
                'ozet' => $tarihMetni . ' — ' . $aciklama,
                'ust' => 'Beyanname takvimi · ' . $tur,
                'tarih' => $tarih,
            ];
        }
    }
}
