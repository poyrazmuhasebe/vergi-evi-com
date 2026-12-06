<?php
declare(strict_types=1);

/**
 * Vergi Dairesi Kodları aracı. Arama ve il süzgeci sunucuda (App\Tools\Vergidairesi\Rehber); sonuç sayfa başına
 * Rehber::SAYFA_BOYUTU kayıtla basılır. JS kapalıyken form GET ile gönderilir, sayfa bağlantıları normal bağlantıdır.
 * JS açıkken assets/js/tools/vergidairesi.js aynı adresi ?parca=1 ile ister; yanıt yalnız views/sonuc.php bölümüdür.
 */

use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Tools\Vergidairesi\Rehber;

return [
    'module' => 'vergidairesi',
    'render' => static function (Request $req, array $tool, array $data): void {
        // ?q= (form) ya da site aramasının derin bağlantısı ?ara= (kişisel veri biçimi doldurulmaz)
        $q = \App\Core\TextMatch::adresSorgusu($req->query('q'), $req->query('ara'), Rehber::AZAMI_SORGU);
        $ilHam = $req->query('il');
        $il = '';
        $hata = null;
        if (is_string($ilHam) && trim($ilHam) !== '') {
            $il = Rehber::il(mb_substr($ilHam, 0, 60)) ?? '';
            if ($il === '') {
                $hata = Rehber::IL_HATA;
            }
        } elseif ($ilHam !== null && !is_string($ilHam)) {
            $hata = Rehber::IL_HATA;
        }
        $liste = Rehber::liste();
        $sonuc = Rehber::ara($liste, $q, $il);
        [$gorunen, $sayfa, $toplamSayfa] = Rehber::sayfa($sonuc, $req->query('sayfa'));
        // Son sayfadan büyük numara (?sayfa=19+): kopya içerik yerine 301 ile son sayfaya (diğer parametreler korunur).
        $ham = $req->query('sayfa');
        if (is_string($ham) && ctype_digit($ham) && (strlen(ltrim($ham, '0')) > 9 || (int) $ham > $toplamSayfa) && $req->query('parca') !== '1') {
            $qs = array_filter(['q' => $q, 'il' => $il, 'sayfa' => $toplamSayfa > 1 ? (string) $toplamSayfa : ''], static fn ($v) => $v !== '');
            header('Location: ' . url('/araclar/' . $tool['slug']) . ($qs ? '?' . http_build_query($qs, '', '&', PHP_QUERY_RFC3986) : ''), true, 301);
            exit;
        }
        $sonucData = [
            'tool' => $tool, 'q' => $q, 'il' => $il, 'hata' => $hata, 'gorunen' => $gorunen, 'sayfa' => $sayfa,
            'toplamSayfa' => $toplamSayfa, 'say' => count($sonuc), 'toplam' => count($liste),
            'vurgu' => $sonuc ? Rehber::vurguTerimleri($q) : [], 'oneri' => $sonuc ? null : Rehber::oneri($liste, $q, $il),
        ];
        if ($req->query('parca') === '1') {
            // JS'in istediği sonuç bölümü (tam sayfa değil); dizinlenmez, önbelleğe alınmaz.
            header('X-Robots-Tag: noindex');
            header('Cache-Control: no-store');
            Response::securityHeaders();
            Response::text(View::render('tool:vergidairesi/sonuc', $sonucData), 'text/html');
        }
        // Arama/il süzgeci sonuçları dizinlenmez. Süzgeçsiz sayfalama (?sayfa=N) kurum rehberi deseniyle dizine açıktır:
        // canonical kendi adresi, başlıkta "(Sayfa N)", açıklama başında "Sayfa N / T" (tüm kayıtlar dizine açık sayfalarda kalır).
        if ($req->query('q') !== null || $req->query('ara') !== null || $req->query('il') !== null) {
            $data['seo']->robots = 'noindex,follow';
        } elseif ($sayfa > 1) {
            $data['seo']->canonical = '/araclar/' . $tool['slug'] . '?sayfa=' . $sayfa;
            $data['seo']->title = \App\Core\Seo::fill($data['seo']->title) . ' (Sayfa ' . $sayfa . ')';
            // Sayfa bilgisi başta (sayfalar ayrışır); açıklama önekle birlikte 160'a sığacak biçimde tam cümle/yan cümlede kısaltılır
            // (dış denetim S3: önek açıklamayı taşırıp ortadan kesilmesine yol açıyordu).
            $onek = 'Sayfa ' . $sayfa . ' / ' . $toplamSayfa . ': ';
            $data['seo']->description = $onek . \App\Core\Seo::clip(\App\Core\Seo::fill($data['seo']->description), \App\Core\Seo::DESCRIPTION_MAX - mb_strlen($onek));
        }
        View::display('tool:vergidairesi/index', $data + $sonucData + ['iller' => Rehber::iller()]);
    },
];
