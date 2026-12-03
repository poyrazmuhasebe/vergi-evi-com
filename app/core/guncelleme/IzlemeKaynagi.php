<?php
declare(strict_types=1);

namespace App\Core\Guncelleme;

/**
 * Değişiklik izleme kaynağı (C sınıfı parametreler): hiçbir parametreyi DEĞİŞTİRMEZ; parametreler() boş döner ve sorgula()
 * yalnız Sonuc::izleme([...Sonuc::bildirim(...)]) üretir. Yonetici bildirimleri geçmişe "incelenecek" kaydı olarak yazar;
 * panel "İncelenmesi gereken düzenlemeler" bölümünde gösterir, yönetici "incelendi" işaretler.
 */
interface IzlemeKaynagi extends Kaynak
{
}
