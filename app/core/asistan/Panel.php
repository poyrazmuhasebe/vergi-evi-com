<?php
declare(strict_types=1);

namespace App\Core\Asistan;

use App\Core\Database;

/**
 * Yönetim paneli işlemleri (Yönetim → Yardım penceresi): düğüm, seçenek ve niyet kaydı, anlaşılamayan soruyu niyete ekleme,
 * olay özeti. Doğrulama burada, denetleyici yalnız formu taşır; böylece kurallar testte doğrudan sınanır.
 *
 * Kurallar:
 *  - Düğüm anahtarı yalnız eklerken verilir: seçenekler, niyetler ve olay sayaçları anahtara bağlıdır, yeniden adlandırma bunları koparırdı.
 *  - 'baslangic' ve 'anlasilamadi' pencerenin çalışması için gerekir: kapatılamaz, silinemez.
 *  - Seçenek hedefi: dugum → var olan düğüm; baglanti → site içi yol ("/…"); whatsapp → ek mesaj (isteğe bağlı); cozuldu → boş.
 *  - Başka bir düğümün seçeneği ya da bir niyet bu düğümü gösteriyorsa düğüm silinemez (ölü düğme kalmasın).
 * Her kayıt sonrası önbellekler (istemci verisi, niyet dizini) bırakılır.
 */
final class Panel
{
    public const ZORUNLU = ['baslangic', 'anlasilamadi'];
    public const MESAJ_SAYISI = 5;
    public const TUR_ADLARI = ['dugum' => 'Düğüme git', 'baglanti' => 'Sayfa bağlantısı', 'whatsapp' => 'WhatsApp', 'cozuldu' => 'Sorunum çözüldü'];
    public const OLAY_ADLARI = ['acildi' => 'Açıldı', 'cozuldu' => 'Çözüldü', 'whatsapp' => 'WhatsApp', 'baglanti' => 'Sayfaya gidildi',
        'bulunamadi' => 'Anlaşılamadı'];

    /** @return list<array> düğümler; seçenek sayısı, gelen seçenek ve niyet sayısıyla */
    public static function dugumler(Database $db): array
    {
        $rows = $db->fetchAll('SELECT d.*, (SELECT COUNT(*) FROM asistan_secenek s WHERE s.dugum_id = d.id) AS secenek_sayisi
            FROM asistan_dugum d ORDER BY d.sira, d.id');
        $gelen = [];
        foreach ($db->fetchAll("SELECT hedef, COUNT(*) AS n FROM asistan_secenek WHERE tur = 'dugum' GROUP BY hedef") as $r) {
            $gelen[(string) $r['hedef']] = (int) $r['n'];
        }
        $niyet = [];
        foreach ($db->fetchAll('SELECT dugum_anahtar, COUNT(*) AS n FROM asistan_niyet GROUP BY dugum_anahtar') as $r) {
            $niyet[(string) $r['dugum_anahtar']] = (int) $r['n'];
        }
        foreach ($rows as &$r) {
            $r['mesaj_listesi'] = self::mesajlar((string) $r['mesajlar']);
            $r['gelen'] = $gelen[$r['anahtar']] ?? 0;
            $r['niyet_sayisi'] = $niyet[$r['anahtar']] ?? 0;
        }
        unset($r);
        return $rows;
    }

    /** @return list<string> */
    public static function mesajlar(string $json): array
    {
        $m = json_decode($json, true);
        return is_array($m) ? array_values(array_map('strval', $m)) : [$json];
    }

    /** @return list<array{etiket: string, tur: string, hedef: string, sira: int}> */
    public static function secenekler(Database $db, int $dugumId): array
    {
        return array_map(static fn ($r) => ['etiket' => (string) $r['etiket'], 'tur' => (string) $r['tur'], 'hedef' => (string) $r['hedef'],
            'sira' => (int) $r['sira']], $db->fetchAll('SELECT etiket, tur, hedef, sira FROM asistan_secenek WHERE dugum_id = ? ORDER BY sira, id', [$dugumId]));
    }

    /**
     * Düğümü kaydeder (yeni ya da var olan). $girdi: anahtar (yalnız yeni), mesajlar (liste), aktif, sira,
     * secenekler (liste: etiket, tur, hedef, sira, sil). Boş seçenek satırı yok sayılır. Hata: \InvalidArgumentException.
     * @return int düğüm kimliği
     */
    public static function dugumKaydet(Database $db, ?array $mevcut, array $girdi): int
    {
        $anahtar = $mevcut !== null ? (string) $mevcut['anahtar'] : trim((string) ($girdi['anahtar'] ?? ''));
        if ($mevcut === null) {
            if (!preg_match(Tohum::ANAHTAR_DESENI, $anahtar)) {
                throw new \InvalidArgumentException('Anahtar küçük harf, rakam, tire ve alt çizgiden oluşmalı (en çok 60 karakter; ör. kidem_tavani).');
            }
            if ($db->value('SELECT 1 FROM asistan_dugum WHERE anahtar = ?', [$anahtar])) {
                throw new \InvalidArgumentException('Bu anahtarla bir düğüm zaten var.');
            }
        }
        $mesajlar = [];
        foreach ((array) ($girdi['mesajlar'] ?? []) as $m) {
            $m = trim(str_replace("\r\n", "\n", (string) $m));
            if ($m !== '') {
                if (mb_strlen($m) > Tohum::MESAJ_EN_COK) {
                    throw new \InvalidArgumentException('Bir mesaj en çok ' . Tohum::MESAJ_EN_COK . ' karakter olabilir.');
                }
                $mesajlar[] = $m;
            }
        }
        if (!$mesajlar) {
            throw new \InvalidArgumentException('En az bir mesaj yazın.');
        }
        $aktif = in_array($girdi['aktif'] ?? '1', ['1', 1, true, 'on'], true) ? 1 : 0;
        if (!$aktif && in_array($anahtar, self::ZORUNLU, true)) {
            throw new \InvalidArgumentException('"' . $anahtar . '" düğümü pencerenin çalışması için gereklidir, kapatılamaz.');
        }
        $secenekler = [];
        foreach (array_values((array) ($girdi['secenekler'] ?? [])) as $i => $s) {
            if (!is_array($s) || !empty($s['sil'])) {
                continue;
            }
            $etiket = trim((string) ($s['etiket'] ?? ''));
            $hedef = trim((string) ($s['hedef'] ?? ''));
            $tur = (string) ($s['tur'] ?? '');
            if ($etiket === '' && $hedef === '') {
                continue; // boş satır
            }
            $no = $i + 1;
            if (!isset(self::TUR_ADLARI[$tur])) {
                throw new \InvalidArgumentException($no . '. seçeneğin türü geçersiz.');
            }
            $ok = Tohum::secenek(['etiket' => $etiket, 'tur' => $tur, 'hedef' => $hedef]);
            if ($ok === null) {
                throw new \InvalidArgumentException($no . '. seçenek geçersiz: ' . match (true) {
                    $etiket === '' => 'etiket boş.',
                    mb_strlen($etiket) > Tohum::ETIKET_EN_COK => 'etiket en çok ' . Tohum::ETIKET_EN_COK . ' karakter.',
                    $tur === 'baglanti' => 'bağlantı "/" ile başlayan site içi bir adres olmalı (ör. /araclar/kdv-hesaplama).',
                    $tur === 'dugum' => 'hedef bir düğüm anahtarı olmalı.',
                    default => 'hedef en çok ' . Tohum::HEDEF_EN_COK . ' karakter.',
                });
            }
            if ($tur === 'dugum' && $hedef !== $anahtar && !$db->value('SELECT 1 FROM asistan_dugum WHERE anahtar = ?', [$hedef])) {
                throw new \InvalidArgumentException($no . '. seçeneğin hedef düğümü ("' . $hedef . '") yok.');
            }
            $secenekler[] = $ok + ['sira' => (int) ($s['sira'] ?? $no * 10), '_i' => $i];
        }
        // Sıra alanına göre; eşitlikte formdaki sıra
        usort($secenekler, static fn ($a, $b) => [$a['sira'], $a['_i']] <=> [$b['sira'], $b['_i']]);
        $now = Database::now();
        $kayit = ['mesajlar' => Tohum::json($mesajlar), 'aktif' => $aktif, 'sira' => (int) ($girdi['sira'] ?? ($mevcut['sira'] ?? 0)),
            'updated_at' => $now];
        $id = (int) $db->transaction(static function () use ($db, $mevcut, $anahtar, $kayit, $secenekler): int {
            if ($mevcut !== null) {
                $id = (int) $mevcut['id'];
                $db->update('asistan_dugum', $kayit, 'id = :id', ['id' => $id]);
                $db->delete('asistan_secenek', 'dugum_id = ?', [$id]);
            } else {
                $id = $db->insert('asistan_dugum', $kayit + ['anahtar' => $anahtar]);
            }
            foreach ($secenekler as $j => $s) {
                $db->insert('asistan_secenek', ['dugum_id' => $id, 'etiket' => $s['etiket'], 'tur' => $s['tur'], 'hedef' => $s['hedef'],
                    'sira' => ($j + 1) * 10]);
            }
            return $id;
        });
        Veri::gecersiz();
        return $id;
    }

    /** Düğümü siler; kendisine giden seçenek ya da niyet varsa nedenini anlatan hata. */
    public static function dugumSil(Database $db, array $d): void
    {
        $a = (string) $d['anahtar'];
        if (in_array($a, self::ZORUNLU, true)) {
            throw new \InvalidArgumentException('"' . $a . '" düğümü pencerenin çalışması için gereklidir, silinemez.');
        }
        $gelen = $db->fetchAll("SELECT DISTINCT d.anahtar FROM asistan_secenek s JOIN asistan_dugum d ON d.id = s.dugum_id
            WHERE s.tur = 'dugum' AND s.hedef = ? AND d.id <> ?", [$a, (int) $d['id']]);
        $niyet = $db->fetchAll('SELECT anahtar FROM asistan_niyet WHERE dugum_anahtar = ?', [$a]);
        if ($gelen || $niyet) {
            throw new \InvalidArgumentException('Düğüm kullanılıyor; önce bağlantıları kaldırın. ' . implode('; ', array_filter([
                $gelen ? 'Seçenekle giden düğümler: ' . implode(', ', array_column($gelen, 'anahtar')) : '',
                $niyet ? 'Niyetler: ' . implode(', ', array_column($niyet, 'anahtar')) : '',
            ])) . '.');
        }
        $db->transaction(static function () use ($db, $d): void {
            $db->delete('asistan_secenek', 'dugum_id = ?', [(int) $d['id']]);
            $db->delete('asistan_dugum', 'id = ?', [(int) $d['id']]);
        });
        Veri::gecersiz();
    }

    /** @return list<array> niyetler (ifade sayısı ve hedef düğümün durumuyla) */
    public static function niyetler(Database $db): array
    {
        $rows = $db->fetchAll('SELECT n.*, d.aktif AS dugum_aktif FROM asistan_niyet n LEFT JOIN asistan_dugum d ON d.anahtar = n.dugum_anahtar
            ORDER BY n.dugum_anahtar, n.anahtar');
        foreach ($rows as &$r) {
            $r['ifade_listesi'] = Tohum::ifadeler((string) $r['ifadeler']);
        }
        unset($r);
        return $rows;
    }

    /**
     * Niyeti kaydeder. $girdi: anahtar (yalnız yeni), ifadeler (satır satır metin ya da liste), dugum, oncelik (-9..9), aktif.
     * @return int niyet kimliği
     */
    public static function niyetKaydet(Database $db, ?array $mevcut, array $girdi): int
    {
        $anahtar = $mevcut !== null ? (string) $mevcut['anahtar'] : trim((string) ($girdi['anahtar'] ?? ''));
        if ($mevcut === null) {
            if (!preg_match(Tohum::ANAHTAR_DESENI, $anahtar)) {
                throw new \InvalidArgumentException('Anahtar küçük harf, rakam, tire ve alt çizgiden oluşmalı (en çok 60 karakter).');
            }
            if ($db->value('SELECT 1 FROM asistan_niyet WHERE anahtar = ?', [$anahtar])) {
                throw new \InvalidArgumentException('Bu anahtarla bir niyet zaten var.');
            }
        }
        $ham = $girdi['ifadeler'] ?? '';
        foreach (is_array($ham) ? $ham : (preg_split('/\R/u', (string) $ham) ?: []) as $satir) {
            if (mb_strlen(trim((string) $satir)) > 120) {
                throw new \InvalidArgumentException('Bir ifade en çok 120 karakter olabilir: "' . mb_substr(trim((string) $satir), 0, 40) . '…"');
            }
        }
        $ifadeler = Tohum::ifadeler($ham);
        if (!$ifadeler) {
            throw new \InvalidArgumentException('En az bir ifade yazın (her satıra bir ifade).');
        }
        $dugum = (string) ($girdi['dugum'] ?? '');
        if (!$db->value('SELECT 1 FROM asistan_dugum WHERE anahtar = ?', [$dugum])) {
            throw new \InvalidArgumentException('Hedef düğüm seçin.');
        }
        $kayit = ['ifadeler' => implode("\n", $ifadeler), 'dugum_anahtar' => $dugum,
            'oncelik' => max(-9, min(9, (int) ($girdi['oncelik'] ?? 0))),
            'aktif' => in_array($girdi['aktif'] ?? '1', ['1', 1, true, 'on'], true) ? 1 : 0, 'updated_at' => Database::now()];
        if ($mevcut !== null) {
            $db->update('asistan_niyet', $kayit, 'id = :id', ['id' => (int) $mevcut['id']]);
            $id = (int) $mevcut['id'];
        } else {
            $id = $db->insert('asistan_niyet', $kayit + ['anahtar' => $anahtar]);
        }
        Veri::gecersiz();
        return $id;
    }

    public static function niyetSil(Database $db, array $n): void
    {
        $db->delete('asistan_niyet', 'id = ?', [(int) $n['id']]);
        Veri::gecersiz();
    }

    /**
     * Anlaşılamayan soruyu niyete ifade olarak ekler ve kaydı siler (ifade zaten varsa yalnız kayıt silinir).
     * @return bool ifade eklendi mi
     */
    public static function bulunamayaniEkle(Database $db, int $kayitId, int $niyetId): bool
    {
        $k = $db->fetch('SELECT id, metin FROM asistan_bulunamayan WHERE id = ?', [$kayitId]);
        $n = $db->fetch('SELECT * FROM asistan_niyet WHERE id = ?', [$niyetId]);
        if (!$k) {
            throw new \InvalidArgumentException('Kayıt bulunamadı (silinmiş olabilir).');
        }
        if (!$n) {
            throw new \InvalidArgumentException('Niyet seçin.');
        }
        $ifadeler = Tohum::ifadeler((string) $n['ifadeler']);
        $yeni = !in_array((string) $k['metin'], $ifadeler, true);
        $db->transaction(static function () use ($db, $k, $n, $ifadeler, $yeni): void {
            if ($yeni) {
                $ifadeler[] = (string) $k['metin'];
                $db->update('asistan_niyet', ['ifadeler' => implode("\n", $ifadeler), 'updated_at' => Database::now()], 'id = :id', ['id' => (int) $n['id']]);
            }
            $db->delete('asistan_bulunamayan', 'id = ?', [(int) $k['id']]);
        });
        Veri::gecersiz();
        return $yeni;
    }

    /**
     * Son $gun günün olay özeti.
     * @return array{toplam: array<string, int>, whatsapp: list<array{dugum: string, sayi: int}>, cozuldu: list<array{dugum: string, sayi: int}>,
     *               baslangic: string}
     */
    public static function olayOzeti(Database $db, int $gun = 30): array
    {
        $bas = date('Y-m-d', strtotime('-' . max(0, $gun - 1) . ' days'));
        $toplam = array_fill_keys(array_keys(self::OLAY_ADLARI), 0);
        foreach ($db->fetchAll('SELECT olay, SUM(sayi) AS n FROM asistan_olay WHERE gun >= ? GROUP BY olay', [$bas]) as $r) {
            $toplam[(string) $r['olay']] = (int) $r['n'];
        }
        $enCok = static fn (string $olay): array => array_map(static fn ($r) => ['dugum' => (string) $r['dugum_anahtar'], 'sayi' => (int) $r['n']],
            $db->fetchAll('SELECT dugum_anahtar, SUM(sayi) AS n FROM asistan_olay WHERE gun >= ? AND olay = ? GROUP BY dugum_anahtar
                ORDER BY n DESC, dugum_anahtar LIMIT 10', [$bas, $olay]));
        return ['toplam' => $toplam, 'whatsapp' => $enCok('whatsapp'), 'cozuldu' => $enCok('cozuldu'), 'baslangic' => $bas];
    }
}
