<?php
declare(strict_types=1);

/**
 * Anonim rapor — arama sorgusu ad/soyad süzgecinin sözlüğü (App\Core\Rapor\Gizlilik::sorguNedeni, kod 'ad').
 * Kısaca: TÜİK'in yayımladığı "en çok kullanılan
 * adlar / soyadlar" listelerinde (genel nüfus ve son yılların doğumları) yıllardır üst sıralarda görülen adlar ile Türkiye'de yaygın
 * bilinen adlar ve soyadlar ELLE derlendi (internetten dosya indirilmedi; bilgi derleyenin genel bilgisidir). Liste tam değildir;
 * amaç dışarı verilen raporda ad/soyad içeren aramaların büyük çoğunluğunu yakalamaktır.
 *
 * Karşılaştırma ASCII'ye katlanmış küçük harfle yapılır (ş→s, ı→i, ğ→g, ü→u, ö→o, ç→c, â→a, î→i, û→u): "ayşe" ve "ayse" aynıdır.
 *  - erkek, kadin, soyad : sözcük olarak (ve kesin adlarda Türkçe çekim ekiyle: "ahmetin", "hasanın") geçerse sorgu düşer.
 *  - belirsiz            : aynı zamanda yaygın sözcük / yer adı / ay adı olan adlar ve soyadlar (deniz, umut, kasım, nisan, fatih,
 *                          aydın, demir, çelik, türk, yurt, kaynak…). Tek başına sorguyu DÜŞÜRMEZ ("aydın vergi dairesi", "kasım
 *                          beyannamesi", "yurt dışı", "demir kdv"). Düşürür: belirsiz bir AD (erkek/kadin listesinde) + ikinci bir
 *                          belirsiz ad ya da soyad ("deniz umut", "fatih aydın"); kesin ad/soyad zaten tek başına düşürür ("umut kaya").
 *                          Yalnız belirsiz soyadlarından oluşan sorgu ("altın gümüş", "demir çelik") düşmez (kişi adı değil, ürün/sektör).
 *  - ekliSozcuk          : kesin ad + çekim eki biçiminde olup ASCII yazımı da olağan sözcük olan sözcükler (arif + e → arife,
 *                          tarhan + a → tarhana); ad sayılmaz. Türkçe harfle farklı yazılanlar ("yaşını", "eşinin") yazım uyumuyla
 *                          zaten ayrılır, listeye girmez; ASCII "yasinin", "esinin" addır.
 *  - ifadeler            : ad içeren ama kişi olmayan yerleşik ifadeler (ilçe, üniversite, kurum adları); kontrolden önce sorgudan
 *                          çıkarılır ("yunus emre vergi dairesi" düşmez; "yunus emre yılmaz" yine düşer).
 * Bakım: yeni araç/sayfa adı bir adla çakışırsa (dev/tests/_rapor_verisi.php araç adlarını tarar) sözcük 'belirsiz'e ya da ifade
 * 'ifadeler'e eklenir.
 */
return [
    'erkek' => [
        'mehmet', 'mustafa', 'ahmet', 'ali', 'hüseyin', 'hasan', 'ibrahim', 'ismail', 'osman', 'yusuf', 'murat', 'ömer', 'ramazan', 'halil',
        'süleyman', 'abdullah', 'mahmut', 'recep', 'salih', 'kemal', 'hakan', 'kadir', 'emre', 'adem', 'metin', 'orhan', 'burak', 'serkan',
        'erkan', 'cengiz', 'tolga', 'volkan', 'onur', 'okan', 'selim', 'sinan', 'uğur', 'gökhan', 'yasin', 'enes', 'yunus', 'furkan', 'berkay',
        'oğuz', 'tarık', 'levent', 'kenan', 'cem', 'eren', 'arda', 'kerem', 'mert', 'emir', 'batuhan', 'oğuzhan', 'serdar', 'sedat', 'erdem',
        'ercan', 'erhan', 'ilker', 'koray', 'bülent', 'nihat', 'cihan', 'cüneyt', 'engin', 'ferhat', 'gürkan', 'harun', 'hamza', 'ilhan',
        'irfan', 'kaan', 'mesut', 'musa', 'necati', 'nuri', 'rıza', 'tuncay', 'turgay', 'ünal', 'vedat', 'yavuz', 'zafer', 'berk', 'alper',
        'taner', 'tamer', 'fatih', 'hüsnü', 'şükrü', 'abdurrahman', 'abdulkadir', 'abdulsamet', 'alparslan', 'anıl', 'aykut', 'aytaç', 'baran',
        'barış', 'batu', 'bekir', 'bilal', 'burhan', 'can', 'caner', 'cemal', 'cemil', 'cevdet', 'cihat', 'coşkun', 'celal', 'çağatay', 'çağlar',
        'dursun', 'ekrem', 'emin', 'emrah', 'ender', 'ensar', 'ercüment', 'erdal', 'erdinç', 'ergün', 'erol', 'ertan', 'ertuğrul', 'esat',
        'eyüp', 'fahri', 'faruk', 'fevzi', 'fikret', 'galip', 'gökay', 'gürsel', 'halit', 'hamdi', 'hamit', 'haydar', 'hayri', 'hilmi', 'hulusi',
        'ilyas', 'isa', 'ismet', 'kamil', 'kazım', 'lütfi', 'lütfü', 'mazlum', 'melih', 'metehan', 'mevlüt', 'muammer', 'muharrem', 'muhammed',
        'muhammet', 'muhittin', 'mükremin', 'münir', 'nazif', 'necdet', 'necip', 'nedim', 'nevzat', 'niyazi', 'numan', 'nurettin', 'nusret',
        'oktay', 'ozan', 'özcan', 'özkan', 'rafet', 'rahmi', 'rasim', 'raşit', 'remzi', 'reşat', 'rıdvan', 'rüstem', 'sabri', 'sadettin',
        'sadi', 'sait', 'sami', 'savaş', 'selahattin', 'selçuk', 'semih', 'serhat', 'seyfi', 'sezai', 'sezgin', 'soner', 'suat', 'şaban',
        'şamil', 'şenol', 'şevket', 'talha', 'talat', 'tahir', 'tahsin', 'tayfun', 'tayyar', 'temel', 'tevfik', 'timur', 'tufan', 'tuğrul',
        'tuncer', 'turgut', 'ufuk', 'umut', 'utku', 'vahit', 'veli', 'vural', 'yakup', 'yaşar', 'yener', 'yiğit', 'yücel', 'zeki', 'zekeriya',
        'ziya', 'eymen', 'miraç', 'asaf', 'göktuğ', 'ayaz', 'aras', 'çınar', 'kuzey', 'alp', 'efe', 'ege', 'poyraz', 'atlas', 'yağız', 'doruk',
        'mirza', 'kayra', 'toprak', 'deniz', 'ilkay', 'gökalp', 'aybars', 'tuna', 'kağan', 'kayhan', 'nazım', 'fikri', 'adil', 'hakkı',
        'servet', 'bayram', 'cuma', 'devlet', 'hikmet', 'güven', 'cafer', 'cavit', 'cevat', 'durmuş', 'eşref', 'fehmi', 'ferit', 'feyzi',
        'halis', 'haluk', 'hayati', 'hidayet', 'ihsan', 'ilhami', 'kerim', 'latif', 'mahir', 'mecit', 'memduh', 'mithat', 'muzaffer', 'naci',
        'nail', 'nazmi', 'nejat', 'ömür', 'refik', 'resul', 'rifat', 'rüştü', 'saffet', 'sebahattin', 'seyit', 'sırrı', 'şakir', 'şefik',
        'şerif', 'şinasi', 'talip', 'tarkan', 'taylan', 'turhan', 'uğurcan', 'vahap', 'vehbi', 'yahya', 'yıldıray', 'zübeyir', 'berkan', 'berke',
        'bora', 'cenk', 'çağan', 'çağrı', 'doğukan', 'egemen', 'emirhan', 'eray', 'erkin', 'göksel', 'görkem', 'gürhan', 'kıvanç', 'kutay',
        'mertcan', 'oğulcan', 'onurcan', 'orkun', 'özgür', 'sarper', 'sezer', 'tolgahan', 'tunahan', 'ulaş', 'umutcan', 'alihan', 'alperen',
        'arif', 'aziz', 'bahadır', 'bahri', 'cahit', 'davut', 'enver', 'feyyaz', 'gazi', 'idris', 'kasım', 'lokman', 'nuh', 'hızır', 'yasir',
        'zahit', 'şahin', 'yılmaz', 'kudret', 'nurullah', 'abdulbaki', 'abdullatif', 'ahmetcan', 'akif', 'arslan', 'aslan', 'erdoğan', 'ertunç',
        'fuat', 'hasret', 'kurtuluş', 'mehmetcan', 'mücahit', 'nebi', 'necmettin', 'orçun', 'reha', 'sefa', 'safa', 'süha', 'şeref', 'tacettin',
        'tekin', 'turan', 'yüksel', 'bünyamin', 'ceyhun', 'seyhan', 'ceyhan', 'erol', 'mümin',
    ],
    'kadin' => [
        'fatma', 'ayşe', 'emine', 'hatice', 'zeynep', 'elif', 'meryem', 'şerife', 'zehra', 'hanife', 'merve', 'havva', 'zeliha', 'esra',
        'fadime', 'özlem', 'hülya', 'yasemin', 'leyla', 'büşra', 'gamze', 'tuğba', 'kübra', 'rabia', 'sevim', 'songül', 'aysel', 'ayten',
        'sibel', 'esma', 'feride', 'filiz', 'gizem', 'gülsüm', 'hacer', 'hande', 'ilknur', 'nazlı', 'nermin', 'nurcan', 'selin', 'serap',
        'şule', 'tülay', 'ümran', 'yeliz', 'zuhal', 'buse', 'ceren', 'ebru', 'ecem', 'eda', 'ezgi', 'irem', 'melis', 'nilay', 'özge', 'seda',
        'sena', 'sinem', 'şeyma', 'tuba', 'aslı', 'aylin', 'berna', 'burcu', 'canan', 'cansu', 'funda', 'gülay', 'nihan', 'nesrin', 'ayla',
        'betül', 'dilara', 'hilal', 'kevser', 'gülşen', 'şenay', 'sultan', 'ayşegül', 'aynur', 'ayfer', 'aygül', 'aysun', 'ayşen', 'bahar',
        'banu', 'başak', 'belgin', 'belma', 'berrin', 'beyza', 'birgül', 'birsen', 'bilge', 'cemile', 'ceyda', 'derya', 'didem', 'dilek',
        'dilan', 'dilber', 'duygu', 'dudu', 'elçin', 'elvan', 'emel', 'esin', 'esengül', 'eylem', 'fatoş', 'fazilet', 'fehime', 'feryal',
        'feyza', 'fidan', 'figen', 'gönül', 'gül', 'gülbahar', 'gülcan', 'gülhan', 'gülizar', 'gülnur', 'gülseren', 'gülten', 'güllü', 'güzin',
        'habibe', 'halime', 'hamide', 'hayriye', 'hediye', 'hümeyra', 'inci', 'ipek', 'ışıl', 'kader', 'kadriye', 'kamile', 'kezban', 'kiraz',
        'lale', 'latife', 'makbule', 'melahat', 'melek', 'meltem', 'mine', 'mukaddes', 'münevver', 'müzeyyen', 'nagehan', 'naciye', 'nazan',
        'nazife', 'necla', 'nefise', 'neslihan', 'nevin', 'nilgün', 'nilüfer', 'nimet', 'nuray', 'nurhan', 'nuriye', 'nursel', 'nurten', 'oya',
        'öznur', 'pakize', 'pembe', 'perihan', 'pınar', 'rahime', 'rukiye', 'saadet', 'sabiha', 'safiye', 'saliha', 'sanem', 'sema', 'semra',
        'sevda', 'sevgi', 'sevil', 'sevinç', 'seher', 'selda', 'selma', 'semiha', 'serpil', 'sevtap', 'sezen', 'süheyla', 'sümeyye', 'şahika',
        'şengül', 'şükran', 'şükriye', 'tülin', 'türkan', 'ülkü', 'ümmühan', 'vildan', 'yağmur', 'yaprak', 'yeter', 'yıldız', 'zübeyde',
        'zekiye', 'zerrin', 'zümrüt', 'nisan', 'eylül', 'defne', 'asel', 'azra', 'zümra', 'ecrin', 'elisa', 'nehir', 'masal', 'duru', 'lina',
        'mira', 'ada', 'öykü', 'hira', 'nil', 'beren', 'esila', 'nisa', 'ela', 'yaren', 'zeren', 'mina', 'melisa', 'ahsen', 'alya', 'asya',
        'aybüke', 'aysima', 'belinay', 'berra', 'beril', 'buket', 'cemre', 'damla', 'dicle', 'elanur', 'eslem', 'gökçe', 'hazal', 'helin',
        'hiranur', 'ırmak', 'lara', 'meva', 'mihrimah', 'miray', 'nur', 'rana', 'rümeysa', 'selen', 'serra', 'sıla', 'simge', 'su', 'sude',
        'tuana', 'tuğçe', 'umay', 'yade', 'sevgül', 'özden', 'aslıhan', 'ayça', 'aysu', 'bengü', 'bengisu', 'berfin', 'bircan', 'cansel',
        'ceylan', 'çiğdem', 'dilay', 'ece', 'esen', 'gonca', 'hale', 'harika', 'hüsniye', 'ilayda', 'jale', 'kardelen', 'kumru', 'lerzan',
        'mehtap', 'meral', 'müge', 'nalan', 'nergis', 'nevra', 'nihal', 'nurdan', 'özgül', 'pelin', 'reyhan', 'saniye', 'sevde', 'simay',
        'şebnem', 'şirin', 'tansu', 'yonca', 'nuran', 'nurgül', 'nurşen', 'sedef', 'gülendam', 'ayşenur', 'fatmanur', 'zeynepnur', 'elifnur',
        'medine', 'mediha', 'firdevs', 'hacer', 'cennet', 'dürdane', 'emsal', 'güler', 'gülümser', 'hanım', 'huriye', 'ikbal', 'kiymet',
        'leman', 'mualla', 'nadide', 'nebahat', 'raziye', 'refika', 'remziye', 'sabahat', 'sakine', 'semahat', 'sevcan', 'şaziye', 'tijen',
        'ummuhan', 'yurdagül', 'zahide', 'zekiye', 'gülsen', 'aysen', 'ayşin', 'deniz', 'ilkay', 'özlem', 'nilsu', 'irmak', 'elçin',
    ],
    'soyad' => [
        'yılmaz', 'kaya', 'demir', 'çelik', 'şahin', 'yıldız', 'yıldırım', 'öztürk', 'aydın', 'özdemir', 'arslan', 'doğan', 'kılıç', 'aslan',
        'çetin', 'kara', 'koç', 'kurt', 'özkan', 'şimşek', 'polat', 'özcan', 'korkmaz', 'çakır', 'erdoğan', 'yavuz', 'can', 'acar', 'şen',
        'aktaş', 'güler', 'yalçın', 'güneş', 'bozkurt', 'bulut', 'keskin', 'ünal', 'turan', 'gül', 'özer', 'ışık', 'kaplan', 'avcı', 'sarı',
        'tekin', 'taş', 'köse', 'yüksel', 'ateş', 'aksoy', 'uçar', 'kahraman', 'sönmez', 'uysal', 'erdem', 'çiftçi', 'karaca', 'aydemir',
        'akbulut', 'tunç', 'toprak', 'altun', 'altıntaş', 'akın', 'aktürk', 'karakaya', 'karataş', 'kocabaş', 'ekinci', 'özbek', 'türkmen',
        'gündoğdu', 'gündüz', 'coşkun', 'dinç', 'sezer', 'başaran', 'durmaz', 'oral', 'yaman', 'akgül', 'akkaya', 'akyüz', 'altay', 'arıkan',
        'aslantaş', 'ayhan', 'bayram', 'bektaş', 'bilgin', 'bozdağ', 'budak', 'cebeci', 'ceylan', 'çakmak', 'çalışkan', 'çınar', 'çiçek',
        'demirci', 'demirel', 'dikmen', 'duman', 'durak', 'duran', 'ekmekçi', 'eren', 'ergin', 'ergün', 'erol', 'ertürk', 'esen', 'gökçe',
        'gümüş', 'güven', 'kahveci', 'kalkan', 'kandemir', 'karabulut', 'karadağ', 'karagöz', 'karakuş', 'karaman', 'kartal', 'keleş',
        'korkut', 'mutlu', 'oğuz', 'oruç', 'ozan', 'önal', 'özalp', 'özkaya', 'parlak', 'pehlivan', 'sağlam', 'sarıkaya', 'savaş', 'sevim',
        'soylu', 'sezgin', 'şener', 'tan', 'taşkın', 'taşdemir', 'tatar', 'tekeli', 'topçu', 'tosun', 'tuna', 'tuncer', 'turgut', 'türk',
        'ulusoy', 'uslu', 'uzun', 'ünlü', 'üstün', 'varol', 'yalın', 'yazıcı', 'yener', 'yeşil', 'yiğit', 'yurt', 'yurdakul', 'yücel',
        'zengin', 'akgün', 'akpınar', 'alkan', 'altın', 'atasoy', 'ayaz', 'aydoğan', 'aygün', 'başar', 'bayrak', 'baysal', 'bilgiç', 'bingöl',
        'çolak', 'dalkılıç', 'değirmenci', 'demirtaş', 'dursun', 'ekici', 'elmas', 'erbaş', 'erkoç', 'ersoy', 'ertaş', 'eryılmaz', 'gezer',
        'gültekin', 'günay', 'güngör', 'gürbüz', 'gürel', 'güzel', 'ilhan', 'inan', 'kalaycı', 'karakoç', 'kaynak', 'kılınç', 'koçak', 'kotan',
        'kuzu', 'metin', 'oktay', 'orhan', 'ölmez', 'öner', 'özgen', 'öztaş', 'sarıoğlu', 'satıcı', 'sevinç', 'soydan', 'sungur', 'şanlı',
        'taner', 'taşçı', 'tokgöz', 'tuncel', 'tüfekçi', 'türkoğlu', 'uğurlu', 'uygun', 'ünver', 'yağcı', 'yazar', 'yörük', 'zorlu', 'aksu',
        'akdağ', 'akçay', 'alkaya', 'arı', 'aslıhan', 'atalay', 'ayan', 'babacan', 'bal', 'başer', 'biçer', 'bozkaya', 'bulat', 'cömert',
        'çağlar', 'çam', 'çoban', 'dağdelen', 'demirbaş', 'dönmez', 'ercan', 'erkan', 'eroğlu', 'gedik', 'göksu', 'gönen', 'gülen', 'güneri',
        'hacıoğlu', 'ilgün', 'kabakçı', 'kalkavan', 'karabacak', 'karahan', 'kayaalp', 'kazan', 'kesici', 'kocaoğlu', 'kurtoğlu', 'kutlu',
        'mercan', 'okumuş', 'onat', 'ören', 'özay', 'özgür', 'özmen', 'öztekin', 'özyurt', 'poyraz', 'sağır', 'sayın', 'selçuk', 'serin',
        'soyer', 'şahbaz', 'şenol', 'tarhan', 'taşkıran', 'temiz', 'terzi', 'toksoy', 'turhan', 'tutar', 'uçak', 'yaşar', 'yeter', 'yolcu',
        'küçük', 'büyük', 'kasap', 'berber', 'erten', 'kocaman',
    ],
    // Aynı zamanda yaygın sözcük, yer, ay ya da kurum adı: tek başına sorguyu düşürmez (ikinci bir ad sözcüğüyle düşürür).
    'belirsiz' => [
        // ay ve gün adları, bayramlar
        'kasım', 'nisan', 'eylül', 'ramazan', 'bayram', 'cuma', 'zafer', 'kurban',
        // il / ilçe / vergi dairesi adları
        'fatih', 'aydın', 'kartal', 'yıldırım', 'seyhan', 'ceyhan', 'karaman', 'bingöl', 'nilüfer', 'selçuk', 'gazi', 'aksu', 'dicle', 'tuna',
        'ege', 'asya', 'başak', 'erdemli', 'efe',
        // sözlük anlamı olan ve muhasebe/vergi aramalarında geçebilen sözcükler
        'deniz', 'umut', 'ümit', 'barış', 'onur', 'erdem', 'özgür', 'güven', 'devlet', 'servet', 'hikmet', 'kudret', 'adil', 'hakkı', 'rıza',
        'fikri', 'nazım', 'hayati', 'metin', 'emir', 'kadir', 'veli', 'can', 'tan', 'ufuk', 'toprak', 'çınar', 'kuzey', 'atlas', 'poyraz',
        'doruk', 'savaş', 'ömür', 'şeref', 'temel', 'ulaş', 'kurtuluş', 'hasret', 'sefa', 'safa', 'ayaz',
        'bahar', 'bilge', 'derya', 'dilek', 'duygu', 'eylem', 'fazilet', 'fidan', 'gönül', 'gül', 'hediye', 'hilal', 'inci', 'ipek', 'kader',
        'kiraz', 'lale', 'melek', 'meltem', 'nimet', 'pembe', 'pınar', 'saadet', 'sevda', 'sevgi', 'sevinç', 'şükran', 'yağmur', 'yaprak',
        'yeter', 'yıldız', 'nehir', 'masal', 'duru', 'ada', 'öykü', 'ırmak', 'irmak', 'nur', 'sıla', 'simge', 'su', 'ceylan', 'gonca', 'hale',
        'harika', 'saniye', 'şirin', 'yonca', 'damla', 'sultan', 'esen', 'cennet', 'emsal', 'hanım', 'ikbal', 'kiymet', 'mutlu', 'reyhan',
        'demir', 'çelik', 'kara', 'koç', 'doğan', 'şen', 'güneş', 'bulut', 'keskin', 'ışık', 'avcı', 'sarı', 'taş', 'ateş', 'çiftçi',
        'durak', 'çakmak', 'çalışkan', 'çiçek', 'gümüş', 'parlak', 'sağlam', 'taşkın', 'türk', 'uzun', 'ünlü', 'üstün', 'yalın', 'yazıcı',
        'yeşil', 'yurt', 'zengin', 'altın', 'bayrak', 'elmas', 'güzel', 'inan', 'kaynak', 'kuzu', 'satıcı', 'uğurlu', 'uygun', 'yazar', 'zorlu',
        'arı', 'bal', 'cömert', 'çam', 'çoban', 'kazan', 'serin', 'temiz', 'terzi', 'tutar', 'uçak', 'yolcu', 'küçük', 'büyük', 'kasap',
        'berber', 'kocaman', 'sayın', 'kutlu', 'gedik', 'oruç', 'mercan', 'tatar', 'onat', 'emin',
        // vergi dairesi / ilçe adı olan adlar ve soyadlar (app/tools/vergidairesi/data.php ile tarandı)
        'karataş', 'karakuş', 'gönen', 'bozkurt', 'gökalp', 'arda', 'selim', 'altıntaş', 'demirci', 'türkoğlu', 'korkut', 'kumru', 'özalp',
        'sarıkaya', 'aras', 'eyüp', 'keleş', 'tunca',
        // Site içeriğinde olağan sözcük olarak geçen adlar/soyadlar ("vergi ziyaı", "evrak aslı",
        // "duran varlık", "demirbaş", "sona eren", "fahrî", "aslan payı", "koç burcu", "bilgine", "kalkanı", "erbaş", "öneri")
        'ziya', 'aslı', 'duran', 'demirbaş', 'eren', 'fahri', 'aslan', 'burcu', 'bilgin', 'kalkan', 'erbaş', 'öner',
    ],
    // Kök + ek biçiminde ama olağan sözcük (kök listesi yerine sözcük listesine indirildi: "yasinin maaşı" addır)
    'ekliSozcuk' => ['arife', 'tarhana', 'alpu'],
    // Ad içeren yerleşik ifadeler (kişi değil): ad kontrolünden önce sorgudan çıkarılır.
    'ifadeler' => [
        'yunus emre', 'mimar sinan', 'fatih sultan mehmet', 'mustafa kemal', 'kemal paşa', 'mustafa kemal paşa', 'gazi osman paşa',
        'osman gazi', 'orhan gazi', 'şahin bey', 'ali ağa', 'hacı bektaş', 'hacı bayram', 'seyit gazi', 'battal gazi', 'ahmet yesevi',
        'kanuni sultan süleyman', 'yavuz sultan selim', 'sultan murat', 'piri reis',
        // vergi dairesi adları (kişi adı taşıyan ya da ad + ek gibi görünen; app/tools/vergidairesi/data.php ile tarandı)
        'yahya galip', 'muhammet karagüzel', 'koca seyit', 'süleyman nazif', 'cahit sıtkı tarancı', 'asım gündüz', 'hasan tahsin',
        'adil oral', 'şehit cihan güneş', 'ali fuat cebesoy', 'namık kemal', 'topçu meydanı', 'tunceli', 'kürtün',
        // il vergi daireleri, üniversite ve saymanlık adları (GİB il rehberi; dev/tests/_rapor_verisi.php kurum adlarını tarar)
        'y galip', 'süleyman demirel', 'necmettin erbakan', 'celal bayar', 'ömer halisdemir', 'bülent ecevit', 'izzet baysal', 'şerife bacı',
        'topçu alay', 'topçu füze',
        // bitişik ad + soyad gibi görünen yer adları (bitişik ad-soyad kuralı; site içeriği ve vergi dairesi listesiyle tarandı)
        'çankaya',
    ],
];
