-- ------------------------------------------------------------
-- Site Adı — veritabanı şeması (MySQL 5.7+/MariaDB 10.3+)
-- Not: GİB kullanıcı kodu/şifresi/token'ı için HİÇBİR tablo yoktur ve olmayacaktır.
-- Yerel geliştirmede dev/setup.php bu dosyayı SQLite'a uyarlayarak kullanır;
-- bu yüzden sözdizimi sade tutulmuştur (her satır bir sütun, ENUM/trigger yok).
-- ------------------------------------------------------------

CREATE TABLE admins (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username VARCHAR(60) NOT NULL,
  name VARCHAR(120) NOT NULL DEFAULT '',
  email VARCHAR(190) NOT NULL DEFAULT '',
  password_hash VARCHAR(255) NOT NULL,
  role VARCHAR(20) NOT NULL DEFAULT 'icerik',
  is_active TINYINT NOT NULL DEFAULT 1,
  must_change_password TINYINT NOT NULL DEFAULT 0,
  last_login_at DATETIME NULL,
  last_login_ip VARCHAR(45) NULL,
  prev_login_at DATETIME NULL,
  prev_login_ip VARCHAR(45) NULL,
  totp_secret VARCHAR(255) NULL,
  totp_enabled TINYINT NOT NULL DEFAULT 0,
  totp_last_step BIGINT NULL,
  totp_enabled_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_admins_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE login_attempts (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username VARCHAR(100) NOT NULL DEFAULT '',
  ip VARCHAR(45) NOT NULL,
  ip_anahtar VARCHAR(45) NOT NULL DEFAULT '',
  success TINYINT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_login_attempts_ip (ip, created_at),
  KEY idx_login_attempts_ip_anahtar (ip_anahtar, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE audit_log (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  admin_id INT UNSIGNED NOT NULL DEFAULT 0,
  action VARCHAR(60) NOT NULL,
  detail VARCHAR(500) NOT NULL DEFAULT '',
  ip VARCHAR(45) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  target VARCHAR(190) NOT NULL DEFAULT '',
  changes TEXT NULL,
  ua VARCHAR(120) NOT NULL DEFAULT '',
  PRIMARY KEY (id),
  KEY idx_audit_created (created_at),
  KEY idx_audit_admin (admin_id, created_at),
  KEY idx_audit_action (action, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- İki adımlı doğrulama kurtarma kodları: yalnız HMAC-SHA256(app_key) özetleri (App\Core\Totp)
CREATE TABLE admin_recovery_codes (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  admin_id INT UNSIGNED NOT NULL,
  code_hash CHAR(64) NOT NULL,
  used_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_arc_admin (admin_id, code_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Yönetim paneli açık oturumları: oturum belirtecinin SHA-256 özeti (oturum kimliği saklanmaz)
CREATE TABLE admin_sessions (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  admin_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  ip VARCHAR(45) NOT NULL DEFAULT '',
  user_agent VARCHAR(255) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  last_seen_at DATETIME NOT NULL,
  revoked_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_admin_sessions_token (token_hash),
  KEY idx_admin_sessions_admin (admin_id, revoked_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Hesap kurtarma (migration 0043; App\Core\HesapKurtarma): belirteçlerin yalnız SHA-256 özetleri saklanır.
CREATE TABLE admin_password_resets (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  admin_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  ip VARCHAR(45) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_apr_token (token_hash),
  KEY idx_apr_admin (admin_id, used_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE admin_email_changes (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  admin_id INT UNSIGNED NOT NULL,
  old_email VARCHAR(190) NOT NULL DEFAULT '',
  new_email VARCHAR(190) NOT NULL,
  old_token_hash CHAR(64) NULL,
  new_token_hash CHAR(64) NOT NULL,
  old_confirmed_at DATETIME NULL,
  new_confirmed_at DATETIME NULL,
  ip VARCHAR(45) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  expires_at DATETIME NOT NULL,
  completed_at DATETIME NULL,
  cancelled_at DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_aec_admin (admin_id, completed_at),
  KEY idx_aec_old (old_token_hash),
  KEY idx_aec_new (new_token_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE settings (
  skey VARCHAR(80) NOT NULL,
  svalue TEXT NULL,
  sgroup VARCHAR(40) NOT NULL DEFAULT 'genel',
  label VARCHAR(255) NOT NULL DEFAULT '',
  stype VARCHAR(255) NOT NULL DEFAULT 'text',
  sort_order INT NOT NULL DEFAULT 0,
  default_value TEXT NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (skey)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE tool_categories (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug VARCHAR(120) NOT NULL,
  name VARCHAR(160) NOT NULL,
  short_desc VARCHAR(300) NOT NULL DEFAULT '',
  content MEDIUMTEXT NULL,
  icon VARCHAR(60) NOT NULL DEFAULT 'calc',
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT NOT NULL DEFAULT 1,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_tool_categories_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE tools (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  category_id INT UNSIGNED NULL,
  slug VARCHAR(120) NOT NULL,
  module VARCHAR(60) NOT NULL DEFAULT '',
  name VARCHAR(160) NOT NULL,
  menu_label VARCHAR(80) NOT NULL DEFAULT '',
  short_desc VARCHAR(300) NOT NULL DEFAULT '',
  intro TEXT NULL,
  content MEDIUMTEXT NULL,
  faq_json MEDIUMTEXT NULL,
  icon VARCHAR(60) NOT NULL DEFAULT 'calc',
  hero_media_key VARCHAR(80) NOT NULL DEFAULT '',
  status VARCHAR(20) NOT NULL DEFAULT 'planned',
  is_active TINYINT NOT NULL DEFAULT 0,
  is_featured TINYINT NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0,
  reviewed_by VARCHAR(160) NOT NULL DEFAULT '',
  keywords VARCHAR(500) NOT NULL DEFAULT '',
  updated_at DATETIME NULL,
  created_at DATETIME NULL,
  content_updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_tools_slug (slug),
  KEY idx_tools_category (category_id, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE pages (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug VARCHAR(120) NOT NULL,
  section VARCHAR(20) NOT NULL DEFAULT '',
  title VARCHAR(200) NOT NULL,
  content MEDIUMTEXT NULL,
  is_active TINYINT NOT NULL DEFAULT 1,
  show_in_footer TINYINT NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  updated_at DATETIME NULL,
  published_at DATETIME NULL,
  category_id INT UNSIGNED NULL,
  show_in_menu TINYINT NOT NULL DEFAULT 1,
  card_value VARCHAR(255) NULL,
  is_featured TINYINT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_pages_slug (slug),
  KEY idx_pages_category (category_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE page_categories (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  section VARCHAR(20) NOT NULL,
  slug VARCHAR(120) NOT NULL,
  name VARCHAR(160) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_page_categories_section_slug (section, slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE menu_items (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  location VARCHAR(20) NOT NULL DEFAULT 'header',
  parent_id INT UNSIGNED NOT NULL DEFAULT 0,
  label VARCHAR(120) NOT NULL,
  url VARCHAR(300) NOT NULL DEFAULT '',
  item_type VARCHAR(20) NOT NULL DEFAULT 'link',
  new_tab TINYINT NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  KEY idx_menu_location (location, parent_id, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE seo_meta (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  route_key VARCHAR(160) NOT NULL,
  title VARCHAR(200) NOT NULL DEFAULT '',
  description VARCHAR(320) NOT NULL DEFAULT '',
  canonical VARCHAR(300) NOT NULL DEFAULT '',
  robots VARCHAR(60) NOT NULL DEFAULT '',
  og_title VARCHAR(200) NOT NULL DEFAULT '',
  og_description VARCHAR(320) NOT NULL DEFAULT '',
  og_image_key VARCHAR(80) NOT NULL DEFAULT '',
  schema_json MEDIUMTEXT NULL,
  in_sitemap TINYINT NOT NULL DEFAULT 1,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_seo_route (route_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE media (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  mkey VARCHAR(80) NOT NULL,
  title VARCHAR(160) NOT NULL,
  mgroup VARCHAR(40) NOT NULL DEFAULT 'genel',
  default_path VARCHAR(300) NOT NULL,
  file_path VARCHAR(300) NOT NULL DEFAULT '',
  alt_text VARCHAR(250) NOT NULL DEFAULT '',
  width INT NULL,
  height INT NULL,
  usage_note VARCHAR(250) NOT NULL DEFAULT '',
  sort_order INT NOT NULL DEFAULT 0,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_media_key (mkey)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Sürümlü veritabanı güncellemeleri (database/migrations). Yeni kurulumda seed tüm sürümleri "uygulandı" olarak ekler.
CREATE TABLE schema_migrations (
  version VARCHAR(16) NOT NULL,
  description VARCHAR(200) NOT NULL DEFAULT '',
  applied_at DATETIME NOT NULL,
  PRIMARY KEY (version)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Kod ile eşitle: araç alanlarına en son koddan aktarılan değerin SHA-256 özeti (panel düzenlemesini ayırt etmek için).
CREATE TABLE code_sync (
  tool_slug VARCHAR(120) NOT NULL,
  field VARCHAR(40) NOT NULL,
  hash CHAR(64) NOT NULL,
  synced_at DATETIME NOT NULL,
  PRIMARY KEY (tool_slug, field)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Dönemli parametreler: settings'teki (parametreler grubu) temel değerin üzerine, valid_from tarihinden itibaren geçerli değer.
-- status: 'taslak' (sitede kullanılmaz, oran sayfalarında "bekleniyor") | 'yayinda'.
CREATE TABLE param_values (
  skey VARCHAR(80) NOT NULL,
  valid_from DATE NOT NULL,
  svalue TEXT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'taslak',
  note VARCHAR(255) NOT NULL DEFAULT '',
  updated_at DATETIME NULL,
  PRIMARY KEY (skey, valid_from)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Resmî kurum numaraları rehberi (/kurum-numaralari). Veri: database/content/kurum-numaralari/*.php → yönetimden düzenlenir.
-- kaynak_turu: 'resmi' (resmî kaynaktan) | 'derleme' (resmî kaynakla doğrulanmamış) | 'ziyaretci' (ziyaretçi bildirimi, yönetici onaylı).
-- gizli=1 numaralar sitede gösterilmez.
CREATE TABLE kurumlar (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  ad VARCHAR(200) NOT NULL,
  tur VARCHAR(20) NOT NULL DEFAULT 'diger',
  il VARCHAR(60) NOT NULL DEFAULT '',
  ilce VARCHAR(60) NOT NULL DEFAULT '',
  kod VARCHAR(20) NOT NULL DEFAULT '',
  adres VARCHAR(300) NOT NULL DEFAULT '',
  eposta VARCHAR(190) NOT NULL DEFAULT '',
  web VARCHAR(250) NOT NULL DEFAULT '',
  aciklama VARCHAR(300) NOT NULL DEFAULT '',
  kaynak_turu VARCHAR(10) NOT NULL DEFAULT 'derleme',
  kaynak VARCHAR(300) NOT NULL DEFAULT '',
  is_active TINYINT NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  updated_at DATETIME NULL,
  slug VARCHAR(120) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_kurumlar_slug (slug),
  KEY idx_kurumlar_tur (tur, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Kurum sayfası /kurum-numaralari/{slug} (0075): slug'ı KurumRehberi::slugEsitle doldurur; kurum adı değişince eski slug buraya
-- yazılır ve eski adres 301 ile yeni adrese gider (kalıcı adres).
CREATE TABLE kurum_slug_gecmisi (
  slug VARCHAR(120) NOT NULL,
  kurum_id INT UNSIGNED NOT NULL,
  created_at DATETIME NULL,
  PRIMARY KEY (slug),
  KEY idx_kurum_slug_gecmisi_kurum (kurum_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE kurum_numaralari (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kurum_id INT UNSIGNED NOT NULL,
  birim VARCHAR(160) NOT NULL DEFAULT '',
  telefon VARCHAR(120) NOT NULL DEFAULT '',
  dahili VARCHAR(80) NOT NULL DEFAULT '',
  aciklama VARCHAR(300) NOT NULL DEFAULT '',
  kaynak_turu VARCHAR(10) NOT NULL DEFAULT 'derleme',
  gizli TINYINT NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_kurum_numaralari_kurum (kurum_id, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Ziyaretçi kurum numarası talepleri (/kurum-numaralari → POST /kurum-numaralari/talep; Yönetim → Numara talepleri). Doğrudan yayına
-- girmez; yönetici onayıyla kurum_numaralari'na işlenir (kaynak_turu = 'ziyaretci'). tur: yeni_numara | dahili | duzeltme;
-- durum: bekliyor | onaylandi | reddedildi. Ad-soyad istenmez; açık IP saklanmaz (ip_hash = HMAC-SHA256(ip, app_key), hız sınırı için).
-- eposta isteğe bağlı, yalnız talebe dönüş için (1 yıl sonra bakım betiği siler). kurum_turu: yeni kurum onayında kullanılacak tür.
CREATE TABLE kurum_numara_talepleri (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tur VARCHAR(12) NOT NULL DEFAULT 'yeni_numara',
  kurum_id INT UNSIGNED NULL,
  numara_id INT UNSIGNED NULL,
  kurum_adi VARCHAR(200) NOT NULL DEFAULT '',
  kurum_turu VARCHAR(20) NOT NULL DEFAULT 'diger',
  il VARCHAR(60) NOT NULL DEFAULT '',
  ilce VARCHAR(60) NOT NULL DEFAULT '',
  birim VARCHAR(160) NOT NULL DEFAULT '',
  telefon VARCHAR(40) NOT NULL DEFAULT '',
  dahili VARCHAR(80) NOT NULL DEFAULT '',
  aciklama VARCHAR(300) NOT NULL DEFAULT '',
  kaynak VARCHAR(300) NOT NULL DEFAULT '',
  eposta VARCHAR(190) NOT NULL DEFAULT '',
  ip_hash VARCHAR(64) NOT NULL DEFAULT '',
  durum VARCHAR(12) NOT NULL DEFAULT 'bekliyor',
  yonetici_notu VARCHAR(500) NOT NULL DEFAULT '',
  islem_yapan VARCHAR(100) NOT NULL DEFAULT '',
  islem_tarihi DATETIME NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_knt_durum (durum, created_at),
  KEY idx_knt_ip (ip_hash, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Kullanıcı hata bildirimleri (/hata-bildir). IP saklanmaz; e-posta isteğe bağlı (1 yıl sonra silinir, bakım betiği).
CREATE TABLE hata_bildirimleri (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  sayfa VARCHAR(300) NOT NULL DEFAULT '',
  aciklama TEXT NOT NULL,
  eposta VARCHAR(190) NOT NULL DEFAULT '',
  durum VARCHAR(20) NOT NULL DEFAULT 'yeni',
  yonetici_notu VARCHAR(500) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_hata_durum (durum, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Beyanname ve ödeme takvimi (/beyanname-takvimi, .ics). Veri: database/content/beyanname-takvimi-2027.php → yönetimden düzenlenir.
-- tur: App\Core\Takvim::TURLER anahtarı; arac_slug: ilgili aracın slug'ı (boş olabilir); kaynak: yasal dayanak.
CREATE TABLE takvim (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tarih DATE NOT NULL,
  baslik VARCHAR(200) NOT NULL,
  aciklama VARCHAR(1000) NOT NULL DEFAULT '',
  tur VARCHAR(20) NOT NULL DEFAULT 'diger',
  arac_slug VARCHAR(120) NOT NULL DEFAULT '',
  kaynak VARCHAR(300) NOT NULL DEFAULT '',
  is_active TINYINT NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_takvim_tarih (tarih, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Site duyuruları (Yönetim → Duyurular; App\Core\Duyuru; mevcut kurulumlara migration 0109). Saatler Europe/Istanbul yerel saati;
-- şerit baslangic <= şimdi < bitis aralığında görünür. tema: kandil | bayram | genel; kapsam: tum | ana.
CREATE TABLE duyurular (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  baslik VARCHAR(120) NOT NULL,
  ust_baslik VARCHAR(80) NOT NULL DEFAULT '',
  metin VARCHAR(300) NOT NULL DEFAULT '',
  link_url VARCHAR(300) NOT NULL DEFAULT '',
  link_metni VARCHAR(60) NOT NULL DEFAULT '',
  tema VARCHAR(20) NOT NULL DEFAULT 'genel',
  kapsam VARCHAR(10) NOT NULL DEFAULT 'tum',
  baslangic DATETIME NOT NULL,
  bitis DATETIME NOT NULL,
  kapatilabilir SMALLINT NOT NULL DEFAULT 1,
  is_active SMALLINT NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_duyuru_aralik (is_active, baslangic, bitis)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Hesaplama formülleri (Yönetim → Hesaplama formülleri; docs/panel/formul-sistemi.md; mevcut kurulumlara migration 0038).
-- arac_slug = araç MODÜL adı (klasör, ör. kirastopaji). yayindaki_surum NULL → araç koddaki hesabı kullanır.
CREATE TABLE formuller (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  arac_slug VARCHAR(60) NOT NULL,
  ad VARCHAR(150) NOT NULL DEFAULT '',
  yayindaki_surum INT UNSIGNED NULL,
  olusturma DATETIME NOT NULL,
  guncelleme DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_formuller_arac (arac_slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Formül sürümleri: her kayıt yeni sürüm (silinmez). tanim = normalleştirilmiş tanım JSON'u; yayinda = 1 olan tek sürüm kullanılır.
CREATE TABLE formul_surumleri (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  formul_id INT UNSIGNED NOT NULL,
  surum_no INT UNSIGNED NOT NULL,
  tanim MEDIUMTEXT NOT NULL,
  degistiren VARCHAR(100) NOT NULL DEFAULT '',
  admin_id INT UNSIGNED NOT NULL DEFAULT 0,
  notu VARCHAR(255) NOT NULL DEFAULT '',
  testler_gecti SMALLINT NOT NULL DEFAULT 0,
  test_ozeti VARCHAR(100) NOT NULL DEFAULT '',
  test_sonucu MEDIUMTEXT NULL,
  yayinda SMALLINT NOT NULL DEFAULT 0,
  olusturma DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_formul_surum (formul_id, surum_no),
  KEY idx_formul_yayinda (formul_id, yayinda)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Otomatik güncelleme (iş OG; migration 0059; App\Core\Guncelleme). Kaynak başına panel ayarı + son durum (kod = Kaynak::kod();
-- satır yoksa varsayılan aktif=1, otomatik_uygula=0).
CREATE TABLE guncelleme_kaynak (
  kod VARCHAR(60) NOT NULL,
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  otomatik_uygula TINYINT(1) NOT NULL DEFAULT 0,
  son_sorgu DATETIME NULL,
  son_durum VARCHAR(20) NOT NULL DEFAULT '',
  son_mesaj VARCHAR(500) NOT NULL DEFAULT '',
  updated_at DATETIME NULL,
  ardisik_hata SMALLINT NOT NULL DEFAULT 0,
  son_basari DATETIME NULL,
  PRIMARY KEY (kod)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- OG notları (migration 0081; App\Core\Guncelleme\NotDeposu): onem bilgi|uyari|alarm, durum acik|okundu|kapatildi; ozet yineleme önleme.
-- Kişisel veri yok (yalnız okuyan_id). guncelleme_kaynak.ardisik_hata/son_basari da 0081'den.
CREATE TABLE guncelleme_not (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  zaman DATETIME NOT NULL,
  onem VARCHAR(10) NOT NULL DEFAULT 'bilgi',
  tur VARCHAR(30) NOT NULL DEFAULT '',
  kod VARCHAR(60) NULL,
  gecmis_id INT UNSIGNED NULL,
  kosu CHAR(10) NULL,
  baslik VARCHAR(200) NOT NULL DEFAULT '',
  ayrinti MEDIUMTEXT NULL,
  ozet CHAR(64) NOT NULL,
  durum VARCHAR(12) NOT NULL DEFAULT 'acik',
  okuyan_id INT UNSIGNED NULL,
  okunma DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_gn_ozet (ozet),
  KEY idx_gn_durum (durum, onem, id),
  KEY idx_gn_kod (kod, tur, id),
  KEY idx_gn_gecmis (gecmis_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Sorgu/uygulama geçmişi: durum guncel|guncelleme_var|hata|izleme (izleme = Resmî Gazete düzenleme bildirimi, parametre değiştirmez);
-- degisiklikler JSON (eski/yeni + geri alma yazımları; izlemede bildirim); onay_durumu yok|bekliyor|onaylandi|reddedildi|geri_alindi|incelenecek|incelendi.
CREATE TABLE guncelleme_gecmis (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kod VARCHAR(60) NOT NULL,
  zaman DATETIME NOT NULL,
  tetik VARCHAR(10) NOT NULL DEFAULT 'panel',
  durum VARCHAR(20) NOT NULL,
  mesaj VARCHAR(500) NOT NULL DEFAULT '',
  degisiklikler MEDIUMTEXT NULL,
  ozet CHAR(64) NOT NULL DEFAULT '',
  uygulandi TINYINT(1) NOT NULL DEFAULT 0,
  onay_durumu VARCHAR(15) NOT NULL DEFAULT 'yok',
  admin_id INT UNSIGNED NULL,
  islem_zamani DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_gg_kod (kod, id),
  KEY idx_gg_onay (onay_durumu, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Kurum rehberinin aylık GİB kontrolü (migration 0141; App\Core\KurumKontrol, app/cli/kurum-rehberi-kontrol.php). kurum_rehberi_kaynak: il başına
-- son kabul edilen GİB görüntüsü (JSON; bekleyen farklar işlenmez). kurum_rehberi_kosu: koşu kaydı; ayrinti JSON farklar, eşikler ve
-- uygulama kaydı (eski/yeni değer; geri alma). Kişisel veri yok.
CREATE TABLE kurum_rehberi_kaynak (
  il VARCHAR(60) NOT NULL,
  veri MEDIUMTEXT NOT NULL,
  birim_sayisi INT NOT NULL DEFAULT 0,
  kurum_sayisi INT NOT NULL DEFAULT 0,
  satir_sayisi INT NOT NULL DEFAULT 0,
  tarama DATETIME NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (il)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE kurum_rehberi_kosu (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  donem CHAR(7) NOT NULL,
  kapsam VARCHAR(10) NOT NULL DEFAULT 'tam',
  kuru SMALLINT NOT NULL DEFAULT 0,
  baslangic DATETIME NOT NULL,
  bitis DATETIME NULL,
  durum VARCHAR(20) NOT NULL DEFAULT 'suruyor',
  mesaj VARCHAR(500) NOT NULL DEFAULT '',
  istek INT NOT NULL DEFAULT 0,
  uygulanan INT NOT NULL DEFAULT 0,
  bekleyen INT NOT NULL DEFAULT 0,
  ayrinti MEDIUMTEXT NULL,
  geri_alindi DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_krk_donem (donem, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Anonim site araması günlüğü (App\Core\Arama\Gunluk; migration 0068): yalnız gün, yüzey (sayfa|oneri), normalleştirilmiş sorgu,
-- sonuç sayısı, sayaç. IP/çerez/oturum yok; kişisel veri biçimli sorgular yazılmaz; 90 gün sonra app/cli/bakim.php siler.
CREATE TABLE arama_kayitlari (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  gun DATE NOT NULL,
  yuzey VARCHAR(10) NOT NULL,
  sorgu VARCHAR(80) NOT NULL,
  sonuc INT NOT NULL DEFAULT 0,
  sayac INT NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_arama_kayitlari_gun_yuzey_sorgu (gun, yuzey, sorgu),
  KEY idx_arama_kayitlari_sorgu (sorgu)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Çerezsiz ziyaretçi kaydı (App\Core\Ziyaretci; migration 0074). Ayrıntı (tam IP, UA, yol, durum, cihaz, konum, kaynak alan adı,
-- günlük HMAC özeti) 30 gün sonra app/cli/bakim.php siler; saatlik/günlük toplamlar anonim ve kalıcı.
-- Ziyaretçi v2 sütunları (ziyaret_id … maskeli) migration 0082'den: ziyaret modeli, kanal, bot puanı/sınıfı, iç trafik, 7 gün IP maskeleme.
CREATE TABLE ziyaretci_kayitlari (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  zaman DATETIME NOT NULL,
  ziyaretci CHAR(16) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  yontem CHAR(1) NOT NULL DEFAULT 'G',
  yol VARCHAR(255) NOT NULL,
  durum SMALLINT NOT NULL DEFAULT 200,
  cihaz VARCHAR(10) NOT NULL DEFAULT '',
  tarayici VARCHAR(30) NOT NULL DEFAULT '',
  os VARCHAR(30) NOT NULL DEFAULT '',
  bot VARCHAR(40) NOT NULL DEFAULT '',
  ulke CHAR(2) NOT NULL DEFAULT '',
  bolge VARCHAR(80) NOT NULL DEFAULT '',
  sehir VARCHAR(80) NOT NULL DEFAULT '',
  kaynak VARCHAR(100) NOT NULL DEFAULT '',
  motor VARCHAR(20) NOT NULL DEFAULT '',
  ua VARCHAR(400) NOT NULL DEFAULT '',
  ziyaret_id INT NOT NULL DEFAULT 0,
  giris SMALLINT NOT NULL DEFAULT 0,
  kanal VARCHAR(12) NOT NULL DEFAULT '',
  ic_onceki VARCHAR(255) NOT NULL DEFAULT '',
  dil VARCHAR(8) NOT NULL DEFAULT '',
  aile VARCHAR(60) NOT NULL DEFAULT '',
  baslik SMALLINT NULL DEFAULT NULL,
  ic SMALLINT NOT NULL DEFAULT 0,
  sinif CHAR(1) NOT NULL DEFAULT 'i',
  bot_puan SMALLINT NOT NULL DEFAULT 0,
  maskeli SMALLINT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_ziyaretci_kayitlari_zaman (zaman),
  KEY idx_ziyaretci_kayitlari_ziyaretci (ziyaretci, zaman),
  KEY idx_ziyaretci_kayitlari_ip (ip, zaman),
  KEY idx_ziyaretci_kayitlari_durum (durum, zaman),
  KEY idx_ziyaretci_kayitlari_ziyaret (ziyaret_id),
  KEY idx_ziyaretci_kayitlari_maskeli (maskeli, zaman)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE ziyaretci_saatlik (
  saat DATETIME NOT NULL,
  bot SMALLINT NOT NULL DEFAULT 0,
  goruntuleme INT NOT NULL DEFAULT 0,
  ziyaretci INT NOT NULL DEFAULT 0,
  PRIMARY KEY (saat, bot)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE ziyaretci_gunluk (
  gun DATE NOT NULL,
  boyut VARCHAR(12) NOT NULL,
  deger VARCHAR(190) NOT NULL DEFAULT '',
  bot SMALLINT NOT NULL DEFAULT 0,
  goruntuleme INT NOT NULL DEFAULT 0,
  ziyaretci INT NOT NULL DEFAULT 0,
  PRIMARY KEY (gun, boyut, deger, bot),
  KEY idx_ziyaretci_gunluk_boyut (boyut, gun)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- IP başına kayıt sınırını aşan istek sayaçları (0077; ayrıntı satırı yazılmaz, güvenlik ekranında görünür; 30 gün)
CREATE TABLE ziyaretci_asim (
  gun DATE NOT NULL,
  ip VARCHAR(45) NOT NULL,
  adet INT NOT NULL DEFAULT 0,
  tepe INT NOT NULL DEFAULT 0,
  son DATETIME NOT NULL,
  maskeli SMALLINT NOT NULL DEFAULT 0,
  PRIMARY KEY (gun, ip),
  KEY idx_ziyaretci_asim_son (son)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Ziyaret özeti (migration 0082; App\Core\Ziyaretci\Depo): IP ve UA İÇERMEZ; 400 gün.
CREATE TABLE ziyaretler (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  gun DATE NOT NULL,
  kimlik CHAR(16) NOT NULL DEFAULT '',
  bas DATETIME NOT NULL,
  son DATETIME NOT NULL,
  goruntuleme INT NOT NULL DEFAULT 0,
  istek INT NOT NULL DEFAULT 0,
  giris_yol VARCHAR(255) NOT NULL DEFAULT '',
  cikis_yol VARCHAR(255) NOT NULL DEFAULT '',
  kanal VARCHAR(12) NOT NULL DEFAULT '',
  motor VARCHAR(20) NOT NULL DEFAULT '',
  kaynak_alan VARCHAR(100) NOT NULL DEFAULT '',
  cihaz VARCHAR(10) NOT NULL DEFAULT '',
  ulke CHAR(2) NOT NULL DEFAULT '',
  sinif CHAR(1) NOT NULL DEFAULT 'i',
  bot_puan SMALLINT NOT NULL DEFAULT 0,
  ic SMALLINT NOT NULL DEFAULT 0,
  sure INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_ziyaretler_gun (gun, sinif),
  KEY idx_ziyaretler_kimlik (kimlik, gun)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Aktarılan ziyaretçi kuyruk dosyaları (migration 0087; Depo::dosyaAktar): sha1(ad + içerik), idempotent aktarım; IP/UA yok, 8 gün.
-- (ziyaretler.sure da 0087: süre sn; 30 günden eski ziyaretlerin bas/son'u saate yuvarlanır.)
CREATE TABLE ziyaretci_aktarilan (
  anahtar CHAR(40) NOT NULL,
  zaman DATETIME NOT NULL,
  PRIMARY KEY (anahtar),
  KEY idx_ziyaretci_aktarilan_zaman (zaman)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Sohbet asistanı "Site Adı Yardım" (App\Core\Asistan; uçlar /asistan/veri|sor|olay; mevcut kurulumlara migration 0114).
-- Başlangıç içeriği database/content/asistan.php (Tohum: anahtar yoksa eklenir, panel düzenlemesi ezilmez).
-- mesajlar: JSON dizi (1+ söyleyiş, düz metin; {{ad-alani:anahtar}} canlı değer yer tutucusu serbest).
CREATE TABLE asistan_dugum (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  anahtar VARCHAR(60) NOT NULL,
  mesajlar TEXT NOT NULL,
  aktif SMALLINT NOT NULL DEFAULT 1,
  sira INT NOT NULL DEFAULT 0,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_asistan_dugum_anahtar (anahtar)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Düğüm seçenekleri. tur: dugum (hedef = düğüm anahtarı) | baglanti (site içi yol) | whatsapp (hedef = ek mesaj) | cozuldu.
CREATE TABLE asistan_secenek (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  dugum_id INT UNSIGNED NOT NULL,
  etiket VARCHAR(120) NOT NULL,
  tur VARCHAR(12) NOT NULL,
  hedef VARCHAR(300) NOT NULL DEFAULT '',
  sira INT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_asistan_secenek_dugum (dugum_id, sira)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Serbest metin niyetleri: ifadeler satır satır; eşleşen soru dugum_anahtar düğümüne gider. oncelik: -9..9 (eşitlik bozucu).
CREATE TABLE asistan_niyet (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  anahtar VARCHAR(60) NOT NULL,
  ifadeler TEXT NOT NULL,
  dugum_anahtar VARCHAR(60) NOT NULL,
  oncelik SMALLINT NOT NULL DEFAULT 0,
  aktif SMALLINT NOT NULL DEFAULT 1,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_asistan_niyet_anahtar (anahtar)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Anlaşılamayan sorular: yalnız maskeli metin (rakamlar silinmiş, e-posta atılmış, küçük harf, ≤ 120); IP/çerez/saat yok, yalnız gün.
CREATE TABLE asistan_bulunamayan (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  metin VARCHAR(120) NOT NULL,
  sayi INT NOT NULL DEFAULT 1,
  ilk_gorulme DATE NOT NULL,
  son_gorulme DATE NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_asistan_bulunamayan_metin (metin)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Günlük anonim olay sayaçları. olay: acildi | cozuldu | whatsapp | baglanti | bulunamadi.
CREATE TABLE asistan_olay (
  gun DATE NOT NULL,
  dugum_anahtar VARCHAR(60) NOT NULL DEFAULT '',
  olay VARCHAR(12) NOT NULL,
  sayi INT NOT NULL DEFAULT 0,
  PRIMARY KEY (gun, dugum_anahtar, olay)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Resmî kurum duyuruları (App\Core\Duyurular): yalnız başlık, tarih, kaynak ve resmî sayfanın bağlantısı; metin kopyalanmaz.
-- url_ozet: bağlantının karşılaştırma biçiminin (Duyurular::urlAnahtar) SHA-256 özeti (tekrar kayıt yok). yayim_tarihi kaynaktan alınamazsa NULL (bulunduğu gün gösterilir).
-- ilk_cekim = 1: kaynağın ilk başarılı çekiminde bulunan tarihsiz kayıt; gerçek tarihi bilinmez, listede en sona sıralanır.
CREATE TABLE resmi_duyurular (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kaynak VARCHAR(30) NOT NULL,
  baslik VARCHAR(300) NOT NULL,
  url VARCHAR(600) NOT NULL,
  url_ozet CHAR(64) NOT NULL,
  yayim_tarihi DATE NULL,
  bulundu DATETIME NOT NULL,
  ilk_cekim TINYINT NOT NULL DEFAULT 0,
  gizli TINYINT NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_resmi_duyurular_url_ozet (url_ozet),
  KEY idx_resmi_duyurular_kaynak (kaynak, gizli)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Duyuru kaynaklarının sağlığı: ardışık hata sayısı panelde uyarıya döner.
CREATE TABLE resmi_duyuru_kaynak (
  kaynak VARCHAR(30) NOT NULL,
  son_deneme DATETIME NULL,
  son_basari DATETIME NULL,
  ardisik_hata INT NOT NULL DEFAULT 0,
  son_hata VARCHAR(255) NOT NULL DEFAULT '',
  kayit_sayisi INT NOT NULL DEFAULT 0,
  PRIMARY KEY (kaynak)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
