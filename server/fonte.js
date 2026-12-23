  // ─── DA DOVE ARRIVA IL CONTATTO (23-12-2026) ──────────────────────
  // Solo conteggi anonimi. La fonte passa da una pagina all'altra soltanto con il consenso "Analisi".
  var CHIAVE_FONTE = "cr_fonte";
  function rilevaFonte() {
    var q = new URLSearchParams(location.search), u = (q.get("utm_source") || "").toLowerCase(), m = (q.get("utm_medium") || "").toLowerCase();
    var note = { google: 1, bing: 1, facebook: 1, instagram: 1, linkedin: 1, youtube: 1, whatsapp: 1 };
    if (u === "google_maps" || u === "gbp" || (u === "google" && /scheda|maps|gbp|local/.test(m))) return "google_maps";
    if (/chatgpt|openai|perplexity|copilot|gemini|claude/.test(u)) return "ai";
    if (note[u]) return u;
    if (q.has("gclid")) return "google";
    var rif = document.referrer, h = "";
    if (rif) { try { h = new URL(rif).hostname.toLowerCase(); } catch (_) { h = ""; } }
    if (h === location.hostname || h === "www." + location.hostname) return "";   // arriva da un'altra pagina del sito
    if (/(^|\.)instagram\.com$|instagram\.android/.test(h)) return "instagram";
    if (q.has("fbclid") || /(^|\.)(facebook\.com|fb\.com|fb\.me)$|facebook\.(katana|orca)/.test(h)) return "facebook";
    if (/(^|\.)(linkedin\.com|lnkd\.in)$|linkedin\.android/.test(h)) return "linkedin";
    if (/(^|\.)(youtube\.com|youtu\.be)$|android\.youtube/.test(h)) return "youtube";
    if (/chatgpt|openai|perplexity|gemini\.google|copilot|claude\.ai/.test(h)) return "ai";
    if (/^maps\.google|business\.google/.test(h) || (/(^|\.)google\.[a-z.]+$/.test(h) && /\/maps/.test(rif))) return "google_maps";
    if (/(^|\.)google\.[a-z.]+$|googlequicksearchbox/.test(h)) return "google";
    if (/(^|\.)(bing\.com|duckduckgo\.com|ecosia\.org|qwant\.com|virgilio\.it|libero\.it)$|search\.yahoo/.test(h)) return "bing";
    if (/whatsapp|wa\.me/.test(h)) return "whatsapp";
    return h ? "siti" : "diretto";
  }
  function consensoAnalisi() {
    try { return !!JSON.parse(localStorage.getItem("cookie_consent_v2") || "null").v.analytics; } catch (_) { return false; }
  }
  var fonteIngresso = rilevaFonte();
  function ricordaFonte() {
    try {
      if (!consensoAnalisi()) sessionStorage.removeItem(CHIAVE_FONTE);
      else if (fonteIngresso) sessionStorage.setItem(CHIAVE_FONTE, fonteIngresso);
    } catch (_) {}
  }
  function fonteContatto() {
    if (fonteIngresso) return fonteIngresso;
    if (consensoAnalisi()) { try { return sessionStorage.getItem(CHIAVE_FONTE) || "non_nota"; } catch (_) {} }
    return "non_nota";
  }
  function conta(azione) {
    if (navigator.webdriver || !navigator.sendBeacon) return;
    navigator.sendBeacon("/conta.php", new URLSearchParams({ a: azione, f: fonteContatto(), p: location.pathname }));
  }
  function initFonte() {
    ricordaFonte();
    var nav = performance.getEntriesByType && performance.getEntriesByType("navigation")[0];
    if (fonteIngresso && (!nav || nav.type === "navigate")) conta("visita");
    document.addEventListener("click", function (e) {
      var a = e.target.closest && e.target.closest("a[href]");
      if (!a) return;
      var href = a.getAttribute("href");
      if (/^tel:/i.test(href)) conta("telefono");
      else if (/^mailto:/i.test(href)) conta("email");
      else if (/wa\.me|api\.whatsapp/i.test(href)) conta("whatsapp");
    });
  }
  function campoCome(id) {
    return '<label for="' + id + '-come">Come ci hai conosciuto? (facoltativo)</label><select id="' + id + '-come" name="come"><option value="">— Scegli —</option>' +
      '<option value="google">Google</option><option value="passaparola">Me ne ha parlato qualcuno</option><option value="facebook">Facebook o Instagram</option>' +
      '<option value="youtube">YouTube</option><option value="linkedin">LinkedIn</option><option value="ai">ChatGPT o altra AI</option>' +
      '<option value="cliente">Sono già cliente</option><option value="altro">Altro</option></select>';
  }

