/* Kayıtlı tema tercihini ve kapatılmış duyuruları ilk boyamadan önce uygular (FOUC ve yerleşim kayması önlemi). <head> içinde, theme-color metalarından sonra ve CSS'ten önce,
   defer'sız yüklenir (layouts/main.php). Tercih yalnız sistem temasından farklıysa saklanır (site.js tema düğmesi). */
try {
  var t = localStorage.getItem('ma-tema');
  if (t === 'light' || t === 'dark') {
    document.documentElement.dataset.theme = t;
    var ms = document.querySelectorAll('meta[name="theme-color"]');
    for (var i = 0; i < ms.length; i++) { var c = ms[i].getAttribute('data-tc-' + t); if (c) ms[i].content = c; }
  }
} catch (e) {}
/* Kapatılmış duyuru jetonları (site.js yazar): partials/duyuru.php'deki kural bu niteliğe bakıp şeridi gizler. */
try {
  var dk = localStorage.getItem('ve-duyuru-kapali');
  if (dk && /^[a-z0-9 -]{1,200}$/.test(dk)) document.documentElement.setAttribute('data-duyuru-kapali', dk);
} catch (e) {}
