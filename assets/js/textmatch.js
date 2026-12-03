/* Ortak akıllı metin eşleştirme çekirdeği — App\Core\TextMatch (PHP) sınıfının birebir JS karşılığı; bağımlılıksız.
   Klasik betik: window.TextMatch tanımlar (ES modülü değil). Sayfaya, onu kullanan betikten ÖNCE defer ile eklenir:
     <script src="<?= e(asset('js/textmatch.js')) ?>" defer></script>
     <script src="<?= e(asset('js/tools/<modul>.js')) ?>" defer></script>
   Kural değişikliği PHP ile birlikte yapılır; eşdeğerlik dev/tests/textmatch-vectors.json ile denetlenir
   (PHP: dev/tests/textmatch.php, tarayıcı: dev/textmatch-test.html).
   API: fold, lower, words, tokens, stem, stemKey, compile(q, synonyms, opts), terms(compiled), score(compiled, fields),
        filter(rows, q, fieldsOf, synonyms, opts), suggest(q, vocabulary, opts), highlightParts(text, terms),
        highlightNode(el | metin, compiled | terimler) — DOM güvenli (textContent + <mark>, innerHTML yok). */
(() => {
  'use strict';

  const MAX_QUERY = 80;
  const SYN_FACTOR = 0.75;
  const STOP = ['ve', 'ile', 'icin', 'nasil', 'ne', 'kac', 'mi', 'mu', 'nedir', 'neden', 'bir', 'bu', 'da', 'de',
    'en', 'gore', 'olan', 'hangi', 'veya', 'ya', 'ki', 'ama', 'gibi'];
  const SUFFIXES = ['lendirmesi', 'landirmasi', 'lendirme', 'landirma', 'lestirme', 'lastirma', 'lemesi', 'lamasi',
    'leme', 'lama', 'lari', 'leri', 'sinin', 'sunun', 'ndan', 'nden', 'lik', 'luk', 'lar', 'ler', 'nin', 'nun', 'dan',
    'den', 'tan', 'ten', 'si', 'su', 'in', 'un', 'da', 'de', 'ta', 'te', 'yi', 'yu', 'ya', 'ye', 'i', 'u', 'a', 'e'];
  const FOLD_MAP = {
    'ı': 'i', 'ğ': 'g', 'ü': 'u', 'ş': 's', 'ö': 'o', 'ç': 'c', 'â': 'a', 'î': 'i', 'û': 'u',
    'é': 'e', 'è': 'e', 'ë': 'e', 'á': 'a', 'à': 'a', 'ä': 'a', 'í': 'i', 'ó': 'o', 'ú': 'u', '\u0307': '',
  };
  const FOLD_RE = /[ığüşöçâîûéèëáàäíóú\u0307]/g;
  const VOWELS = ['a', 'e', 'i', 'u', 'o'];
  // PHP /u (UCP) \s karşılığı
  const WS = '[\\t\\n\\v\\f\\r \\x85\\u180E\\p{Zs}\\u2028\\u2029]';
  const WS_SPLIT = new RegExp(WS + '+', 'u');
  // Vurgu sözcük deseni (PHP WORD_RE): tire, eğik çizgi ve noktayla bağlı parçalar tek sözcük ("Bağ-Kur", "4/B", "A.Ş")
  const WORD_SRC = '[\\p{L}\\p{N}]+(?:[-/.][\\p{L}\\p{N}]+)*';
  const CACHE_MAX = 20000;
  const stemCache = new Map();
  const keyCache = new Map();
  const tokCache = new Map();
  const cached = (m, k, fn) => {
    let v = m.get(k);
    if (v === undefined) {
      if (m.size >= CACHE_MAX) m.clear();
      v = fn(k);
      m.set(k, v);
    }
    return v;
  };
  const DEFAULTS = { prefix: true, typo: true, numeric: null, minStem: 4, mode: 'and', stop: STOP, generic: [],
    maxQuery: MAX_QUERY, keepOrder: false, shortPrefix: [] };

  // PHP trim(): yalnız " \t\n\r\0\x0B"
  const phpTrim = (s) => String(s).replace(/^[ \t\n\r\0\x0B]+|[ \t\n\r\0\x0B]+$/g, '');
  const isDigits = (s) => /^[0-9]+$/.test(s);
  const hasDigit = (s) => /[0-9]/.test(s);
  const uniq = (arr) => Array.from(new Set(arr));
  // PHP round($x, 3) ile aynı (ondalık gösterim üzerinden)
  // Üslü gösterimli küçük sayılarda ("1e-7e3") NaN olmasın: düz yuvarlamaya düşülür
  const round3 = (x) => { const r = Number(Math.round(Number(x + 'e3')) + 'e-3'); return Number.isFinite(r) ? r : Math.round(x * 1000) / 1000; };

  // ---------------------------------------------------------------- metin işleme

  // Türkçe küçük harf: İ/I önce elle çevrilir (tarayıcı/yerel ayar farkı olmasın; "İ".toLowerCase() → "i̇" sorunu doğmaz).
  // Ayrışık yazılmış "i̇" (i + U+0307) noktası fold() içinde silinir — PHP mb_strtolower + strtr ile aynı.
  function lower(s) {
    return String(s).replace(/İ/g, 'i').replace(/I/g, 'ı').toLocaleLowerCase('tr-TR');
  }

  /** Türkçe küçük harf + katlama + noktalama temizliği. "Bağ-Kur İŞÇİ 4/B" → "bag kur isci 4b" */
  function fold(s) {
    let t = lower(s).replace(FOLD_RE, (c) => FOLD_MAP[c]);
    t = t.replace(/([0-9])[\t\n\v\f\r ]*[/-][\t\n\v\f\r ]*([a-z])(?![a-z])/g, '$1$2');
    t = t.replace(/[^a-z0-9]+/g, ' ');
    return phpTrim(t);
  }

  /** Ham metni sözcüklere böler; her sözcük için token listesi (parçalar + tireli sözcükte birleşik biçim). */
  function words(text) {
    const out = [];
    const t = splitText(String(text == null ? '' : text));
    for (const raw of phpTrim(t).split(WS_SPLIT)) {
      const parts = fold(raw).split(' ').filter((p) => p !== '');
      if (!parts.length) continue;
      // Tek parçalı sözcükte tek harf atılır, tek haneli rakam kalır ("9 Eylül" → 9).
      const toks = parts.length > 1 ? parts.filter((p) => p.length >= 4) : parts.filter((p) => p.length >= 2 || isDigits(p));
      if (parts.length > 1 && parts.length <= 3) {
        const joined = parts.join('');
        if (joined.length >= 2) toks.push(joined);
      }
      if (toks.length) out.push(uniq(toks));
    }
    return out;
  }

  // Sözcük ayırma ön işlemi (PHP splitText): rakamdan sonra gelmeyen eğik çizgi ve en az iki harften sonra harfle devam eden
  // nokta sözcük ayırır ("Ltd.Şti." → Ltd Şti.); tek harf + nokta dizileri ("A.Ş.") bitişik kalır → birleşik token (as).
  function splitText(text) {
    return text.replace(/(?<!\p{Nd})\//gu, ' ').replace(/(?<=\p{L}\p{L})\.(?=\p{L})/gu, ' ');
  }

  function tokens(text) {
    return cached(tokCache, String(text == null ? '' : text), (t) => {
      const all = [];
      words(t).forEach((w) => w.forEach((x) => all.push(x)));
      return uniq(all);
    });
  }

  function strip(t, minVowel) {
    if (hasDigit(t)) return t;
    for (let pass = 0; pass < 2; pass++) {
      let changed = false;
      for (const suf of SUFFIXES) {
        const sl = suf.length;
        if (t.length - sl >= (sl === 1 ? minVowel : 3) && t.endsWith(suf)) {
          t = t.slice(0, -sl);
          changed = true;
          break;
        }
      }
      if (!changed) break;
    }
    return t;
  }

  const stem = (t) => cached(stemCache, t, (x) => strip(x, 4));
  // Eşleştirme kökü (PHP stemKey): tek harfli (ünlü) ek yalnız en az 5 harf kalıyorsa kırpılır ("baskı" ≠ "başka").
  const stemKey = (t) => cached(keyCache, t, (x) => strip(x, 5));
  function stemUsable(w, st, minStem = 4) {
    const sl = st.length;
    if (sl >= minStem) return true;
    return sl === minStem - 1 && sl >= 1 && st !== w && !VOWELS.includes(w.charAt(sl) || 'a');
  }

  const typoMax = (len) => (len >= 7 ? 2 : 1);

  function levenshtein(a, b) {
    if (a === b) return 0;
    if (!a.length) return b.length;
    if (!b.length) return a.length;
    let prev = Array.from({ length: b.length + 1 }, (_, i) => i);
    for (let i = 1; i <= a.length; i++) {
      const cur = [i];
      for (let j = 1; j <= b.length; j++) {
        cur[j] = Math.min(prev[j] + 1, cur[j - 1] + 1, prev[j - 1] + (a[i - 1] === b[j - 1] ? 0 : 1));
      }
      prev = cur;
    }
    return prev[b.length];
  }

  // ---------------------------------------------------------------- eş anlamlılar

  const synCache = new Map();
  function synonymMap(groups) {
    const key = JSON.stringify(groups || []);
    if (synCache.has(key)) return synCache.get(key);
    const terms = new Map();
    const stems = new Map();
    const out = new Map();
    let max = 1;
    const push = (m, k, v) => { if (!m.has(k)) m.set(k, []); m.get(k).push(v); };
    (groups || []).forEach((group, gi) => {
      group.forEach((term) => {
        const n = fold(term);
        if (n === '') return;
        push(out, gi, n);
        push(terms, n, gi);
        const wc = n.split(' ').length;
        max = Math.max(max, wc);
        if (wc === 1) push(stems, stem(n), gi);
        if (wc > 1) push(terms, n.replace(/ /g, ''), gi);
      });
    });
    out.forEach((g, gi) => out.set(gi, uniq(g)));
    if (synCache.size > 16) synCache.clear();
    const res = { terms, stems, groups: out, maxWords: max };
    synCache.set(key, res);
    return res;
  }

  // ---------------------------------------------------------------- sorgu çözümleme

  function dedupeAlts(alts) {
    const seen = new Map();
    alts.forEach(([ws, f]) => {
      const k = ws.join(' ');
      if (!seen.has(k) || seen.get(k)[1] < f) seen.set(k, [ws, f]);
    });
    return Array.from(seen.values());
  }

  function compile(query, synonyms, opts) {
    const o = Object.assign({}, DEFAULTS, opts || {});
    const q = Array.from(phpTrim(String(query == null ? '' : query))).slice(0, o.maxQuery).join('');
    const stop = o.stop;
    const generic = o.generic;
    let items = [];
    for (const raw of q.split(WS_SPLIT)) {
      const parts = fold(raw).split(' ').filter((p) => p !== '');
      if (!parts.length) continue;
      const ws = parts.filter((p) => p.length >= 2 || isDigits(p));
      const joined = parts.length > 1 ? parts.join('') : null;
      if (!ws.length && joined === null) continue;
      items.push({ text: parts.join(' '), words: ws.length ? ws : [joined], joined });
    }
    const nonStop = items.filter((it) => !(it.joined === null && it.words.length === 1 && stop.includes(it.words[0])));
    if (nonStop.length) items = nonStop;
    const syn = synonymMap(synonyms);
    const units = [];
    const n = items.length;
    for (let i = 0; i < n;) {
      let took = false;
      for (let len = Math.min(syn.maxWords, n - i); len >= 2; len--) {
        const phrase = items.slice(i, i + len).map((it) => it.text).join(' ');
        if (syn.terms.has(phrase)) {
          const alts = [[phrase.split(' '), 1.0]];
          syn.terms.get(phrase).forEach((gi) => {
            syn.groups.get(gi).forEach((term) => {
              const f = term === phrase ? 1.0 : SYN_FACTOR;
              alts.push([term.split(' '), f]);
              if (term.includes(' ')) alts.push([[term.replace(/ /g, '')], f]);
            });
          });
          units.push({ label: phrase, alts: dedupeAlts(alts), required: true });
          i += len;
          took = true;
          break;
        }
      }
      if (took) continue;
      const it = items[i];
      const alts = [];
      if (it.joined !== null) alts.push([[it.joined], 1.0]);
      alts.push([it.words, 1.0]);
      const key = it.joined !== null ? it.joined : it.text;
      let gis = syn.terms.get(key) || syn.terms.get(it.text);
      if (!gis) gis = it.words.length === 1 ? (syn.stems.get(stem(it.words[0])) || []) : [];
      uniq(gis).forEach((gi) => {
        syn.groups.get(gi).forEach((term) => {
          alts.push([term.split(' '), SYN_FACTOR]);
          if (term.includes(' ')) alts.push([[term.replace(/ /g, '')], SYN_FACTOR]);
        });
      });
      const isGeneric = it.joined === null && it.words.length === 1 && (generic.includes(it.words[0]) || stop.includes(it.words[0]));
      units.push({ label: it.text, alts: dedupeAlts(alts), required: !isGeneric });
      i++;
    }
    // Sorgu yalnız genel (generic) sözcüklerden oluşuyorsa filter() tüm satırları döndürür (PHP allGeneric)
    const allGeneric = units.length > 0 && generic.length > 0 && units.every((u) => !u.required && generic.includes(u.label));
    if (units.length && !units.some((u) => u.required)) units.forEach((u) => { u.required = true; });
    const phrase = units.filter((u) => u.required).map((u) => u.label).join(' ');
    return { units, phrase, opts: o, allGeneric };
  }

  function terms(compiled) {
    const all = [];
    // Tek kelime ya da çok kelimeli öbek ("alt isveren"; vurguda bütün olarak aranır)
    ((compiled && compiled.units) || []).forEach((u) => u.alts.forEach(([ws]) => all.push(ws.join(' '))));
    return uniq(all);
  }

  // ---------------------------------------------------------------- puanlama

  function prepare(fields) {
    return Array.from(fields || []).map((f) => {
      const text = String(f && f[0] != null ? f[0] : '');
      return { toks: tokens(text), fold: ' ' + fold(text) + ' ', w: f && f[1] != null ? Number(f[1]) : 1, raw: text };
    });
  }

  function wordScore(w, field, fi, allowPrefix, o) {
    if (isDigits(w) && typeof o.numeric === 'function') {
      const r = o.numeric(w, field.raw, fi);
      if (r !== null && r !== undefined) return r === true ? 1.0 : (r === false ? 0.0 : Math.max(0, Number(r) || 0));
    }
    const len = w.length;
    const dig = hasDigit(w);
    const st = stemKey(w);
    const stUse = !dig && stemUsable(w, st, o.minStem);
    // 2 harfli sorgu: yalnız izinli (kısa) alanlarda sözcük başı önek
    const shortPrefix = allowPrefix && len === 2 && !dig && Array.isArray(o.shortPrefix) && o.shortPrefix.includes(fi);
    let best = 0;
    for (const tok of field.toks) {
      if (tok === w) return 1.0;
      const tl = tok.length;
      if (stUse && best < 0.9 && (tok === st || stemKey(tok) === st)) best = 0.9;
      if (allowPrefix && len >= 3 && tl > len && best < 0.8 && tok.startsWith(w)) best = 0.8;
      if (shortPrefix && tl > 2 && best < 0.6 && tok.startsWith(w)) best = 0.6;
      if (!dig && len >= 3 && tl < len && tl >= Math.max(3, len - 3) && best < 0.7 && w.startsWith(tok)
        && (tl >= 4 || len === 4 || (tok === st && stUse))) best = 0.7;
    }
    return best;
  }

  function typoScore(w, field) {
    const len = w.length;
    if (len < 4 || hasDigit(w)) return 0;
    const maxD = typoMax(len);
    let best = 0;
    for (const tok of field.toks) {
      const tl = tok.length;
      if (tl < 3 || Math.abs(tl - len) > maxD) continue;
      const d = levenshtein(w, tok);
      if (d <= maxD) best = Math.max(best, d === 1 ? 0.5 : 0.4);
    }
    return best;
  }

  const allowPrefixFor = (o, ui, last) => o.prefix === true || (o.prefix === 'last' && ui === last);

  function scoreRow(compiled, prep, typoAllowed) {
    const o = (compiled && compiled.opts) || DEFAULTS;
    const units = (compiled && compiled.units) || [];
    const none = { score: 0, all: false, matched: 0, fuzzy: false };
    if (!units.length || !prep.length) return none;
    const last = units.length - 1;
    let sum = 0;
    let matchedReq = 0;
    let nReq = 0;
    let fuzzyAny = false;
    units.forEach((u, ui) => {
      const allowPrefix = allowPrefixFor(o, ui, last);
      let best = 0;
      let bestFuzzy = false;
      u.alts.forEach(([ws, factor]) => {
        const per = ws.map((w) => {
          let any = false;
          const row = prep.map((field, fi) => {
            const s = wordScore(w, field, fi, allowPrefix, o);
            if (s > 0) any = true;
            return s;
          });
          let fz = false;
          if (!any && o.typo && (typoAllowed === null || typoAllowed.has(w))) {
            prep.forEach((field, fi) => { row[fi] = typoScore(w, field); });
            fz = true;
          }
          return [row, fz];
        });
        prep.forEach((field, fi) => {
          let s = Infinity;
          let fuzzy = false;
          per.forEach(([row, fz]) => { s = Math.min(s, row[fi]); fuzzy = fuzzy || fz; });
          if (s <= 0 || s === Infinity) return;
          const v = s * field.w * Number(factor);
          if (v > best) { best = v; bestFuzzy = fuzzy; }
        });
      });
      if (u.required) {
        nReq++;
        if (best > 0) { matchedReq++; sum += best; fuzzyAny = fuzzyAny || bestFuzzy; }
      } else if (best > 0) {
        sum += best * 0.3;
      }
    });
    const all = matchedReq === nReq;
    if (matchedReq === 0 || (o.mode !== 'or' && !all)) return none;
    const phrase = String(compiled.phrase || '');
    if (nReq > 1 && phrase !== '') {
      let pb = 0;
      prep.forEach((field) => { if (field.fold.includes(' ' + phrase + ' ')) pb = Math.max(pb, field.w * 0.5); });
      sum += pb;
    }
    return { score: round3(sum), all, matched: matchedReq, fuzzy: fuzzyAny };
  }

  function score(compiled, fields) {
    return scoreRow(compiled, prepare(fields), null).score;
  }

  function filter(rows, q, fieldsOf, synonyms, opts) {
    const list = Array.from(rows || []);
    const c = compile(q, synonyms, opts);
    if (!c.units.length || c.allGeneric) return list;
    const prep = list.map((r, k) => [r, prepare(fieldsOf(r, k))]);
    const typoAllowed = new Set();
    if (c.opts.typo) {
      const last = c.units.length - 1;
      const checked = new Set();
      c.units.forEach((u, ui) => {
        const allowPrefix = allowPrefixFor(c.opts, ui, last);
        u.alts.forEach(([ws]) => ws.forEach((w) => {
          if (checked.has(w) || w.length < 4 || hasDigit(w)) return;
          checked.add(w);
          const found = prep.some(([, fields]) => fields.some((field, fi) => wordScore(w, field, fi, allowPrefix, c.opts) > 0));
          if (!found) typoAllowed.add(w);
        }));
      });
    }
    const hits = [];
    prep.forEach(([r, fields], i) => {
      const res = scoreRow(c, fields, typoAllowed);
      if (res.score > 0) hits.push({ i, all: res.all ? 1 : 0, score: res.score, r });
    });
    if (!c.opts.keepOrder) hits.sort((a, b) => (b.all - a.all) || (b.score - a.score) || (a.i - b.i));
    return hits.map((h) => h.r);
  }

  // ---------------------------------------------------------------- öneri

  function closest(n, map, maxD) {
    let best = null;
    let bestD = Infinity;
    map.forEach((surface, tok) => {
      if (Math.abs(tok.length - n.length) > maxD) return;
      const d = levenshtein(n, tok);
      if (d < bestD || (d === bestD && best !== null && tok.length < best[0].length)) {
        bestD = d;
        best = [tok, String(surface)];
      }
    });
    return best !== null && bestD <= maxD ? [best[0], best[1], bestD] : null;
  }

  function surface(raw) {
    return lower(raw).replace(/[^\p{L}\p{N}\-/]+/gu, '').replace(/^[-/]+|[-/]+$/g, '');
  }

  function suggest(q, vocabulary, opts) {
    const stop = (opts && opts.stop) || STOP;
    const map = new Map();
    Array.from(vocabulary || []).forEach((text) => {
      for (const raw of phpTrim(splitText(String(text))).split(WS_SPLIT)) {
        const ws = words(raw);
        if (!ws.length) continue;
        const cands = [surface(raw)].concat(raw.split(/[-/.]+/u).map(surface));
        ws[0].forEach((tok) => {
          const c = cands.find((x) => x !== '' && fold(x).replace(/ /g, '') === tok);
          const sf = c === undefined ? tok : c;
          if (!map.has(tok) || (map.get(tok) === tok && sf !== tok)) map.set(tok, sf);
        });
      }
    });
    if (!map.size) return null;
    // Yalnız bilinen sayılan (öneri adayı olmayan) sözlük (PHP $opts['known'])
    const bilinen = new Map(map);
    Array.from((opts && opts.known) || []).forEach((text) => tokens(String(text)).forEach((t) => { if (!bilinen.has(t)) bilinen.set(t, t); }));
    const out = [];
    let changed = false;
    const qq = phpTrim(Array.from(String(q == null ? '' : q)).slice(0, MAX_QUERY).join(''));
    for (const raw of qq.split(WS_SPLIT)) {
      const n = fold(raw);
      if (n === '' || n.includes(' ') || n.length < 3 || stop.includes(n) || hasDigit(n)) { out.push(lower(raw)); continue; }
      const st = stemKey(n);
      let known = bilinen.has(n);
      if (!known) {
        for (const tok of bilinen.keys()) {
          if (tok === st || tok.startsWith(n) || stemKey(tok) === st) { known = true; break; }
        }
      }
      // Aday: Dice ≥ 0,5 ve yazılandan en çok 1 harf kısa ("hamile" → "hale" önerilmez; "bşktaş" → beşiktaş önerilir)
      const cand = known ? null : new Map(Array.from(map).filter(([tok]) => tok.length >= n.length - 1 && dice(n, tok) >= 0.5));
      const hit = known ? null : closest(n, cand, Math.max(1, Math.min(3, Math.floor(n.length / 3))));
      if (hit !== null) { out.push(hit[1]); changed = true; } else out.push(lower(raw));
    }
    return changed ? out.join(' ') : null;
  }

  // Bigram (ikili harf) Dice benzerliği, 0–1 (PHP TextMatch::dice)
  function dice(a, b) {
    if (a.length < 2 || b.length < 2) return a === b ? 1 : 0;
    const ga = new Map();
    for (let i = 0; i < a.length - 1; i++) { const g = a.slice(i, i + 2); ga.set(g, (ga.get(g) || 0) + 1); }
    let ortak = 0;
    for (let i = 0; i < b.length - 1; i++) { const g = b.slice(i, i + 2); if ((ga.get(g) || 0) > 0) { ga.set(g, ga.get(g) - 1); ortak++; } }
    return 2 * ortak / (a.length + b.length - 2);
  }

  // ---------------------------------------------------------------- vurgu

  // Bir metin tokenının bir terimle (bulanık olmayan) eşleşmesi: tam, önek (3+ harf), kök, ters önek (PHP hlMatch).
  function hlMatch(tok, t) {
    if (tok === t) return true;
    const len = t.length;
    const tl = tok.length;
    if (len >= 3 && tl > len && tok.startsWith(t)) return true;
    if (hasDigit(t)) return false;
    const st = stemKey(t);
    const stUse = stemUsable(t, st);
    if (stUse && (tok === st || stemKey(tok) === st)) return true;
    return len >= 3 && tl < len && tl >= Math.max(3, len - 3) && t.startsWith(tok) && (tl >= 4 || len === 4 || (tok === st && stUse));
  }

  /**
   * Metni [parça, işaretli mi] dizisine böler (PHP: TextMatch::highlightParts). Tek kelime: tam/önek/kök/ters önek; metinde
   * hiç böyle eşleşmesi olmayan terimde yazım hatası. Öbek ("alt isveren") yalnız ardışık sözcüklerde bütün olarak.
   */
  function highlightParts(text, termList) {
    const s = String(text == null ? '' : text);
    const singles = [];
    const phrases = new Map();
    Array.from(termList || []).forEach((t) => {
      const f = fold(String(t));
      if (f === '') return;
      if (f.includes(' ')) phrases.set(f, f.split(' '));
      else if (!singles.includes(f)) singles.push(f);
    });
    const list = [];
    const re = new RegExp(WORD_SRC, 'gu');
    let m;
    while ((m = re.exec(s)) !== null) list.push([m[0], m.index]);
    if ((!singles.length && !phrases.size) || s === '' || !list.length) return s === '' ? [] : [[s, false]];
    const toks = list.map(([w]) => tokens(w));
    const on = list.map(() => false);
    const has = (tl, t) => tl.some((tok) => hlMatch(tok, t));
    singles.forEach((t) => {
      let hit = false;
      toks.forEach((tl, i) => { if (has(tl, t)) { on[i] = true; hit = true; } });
      if (hit || t.length < 4 || hasDigit(t)) return;
      const maxD = typoMax(t.length);
      toks.forEach((tl, i) => {
        if (tl.some((tok) => tok.length >= 3 && Math.abs(tok.length - t.length) <= maxD && levenshtein(t, tok) <= maxD)) on[i] = true;
      });
    });
    phrases.forEach((p) => {
      const k = p.length;
      for (let i = 0; i + k <= list.length; i++) {
        let ok = true;
        for (let j = 0; j < k && ok; j++) ok = has(toks[i + j], p[j]);
        if (ok) for (let j = 0; j < k; j++) on[i + j] = true;
      }
    });
    const out = [];
    let pos = 0;
    list.forEach(([word, off], i) => {
      if (!on[i]) return;
      if (off > pos) out.push([s.slice(pos, off), false]);
      out.push([word, true]);
      pos = off + word.length;
    });
    if (pos < s.length) out.push([s.slice(pos), false]);
    return out;
  }

  /**
   * Vurgu: öğe verilirse textContent'i <mark>'lı düğümlerle değiştirir ve öğeyi döndürür; metin verilirse DocumentFragment
   * döndürür. İkinci bağımsız değişken derlenmiş sorgu (compile) ya da terim dizisi. innerHTML kullanılmaz.
   */
  function highlightNode(target, compiledOrTerms) {
    const ts = Array.isArray(compiledOrTerms) ? compiledOrTerms : terms(compiledOrTerms);
    const isEl = !!target && typeof target === 'object' && target.nodeType === 1;
    const text = isEl ? target.textContent : String(target == null ? '' : target);
    const frag = document.createDocumentFragment();
    highlightParts(text, ts).forEach(([part, on]) => {
      if (on) {
        const mk = document.createElement('mark');
        mk.textContent = part;
        frag.append(mk);
      } else {
        frag.append(document.createTextNode(part));
      }
    });
    if (isEl) {
      target.replaceChildren(frag);
      return target;
    }
    return frag;
  }

  window.TextMatch = Object.freeze({
    MAX_QUERY, SYN_FACTOR, STOP, fold, lower, words, tokens, stem, stemKey, stemUsable, typoMax, levenshtein, synonymMap, compile, terms,
    score, filter, closest, surface, suggest, dice, highlightParts, highlightNode,
  });
})();
