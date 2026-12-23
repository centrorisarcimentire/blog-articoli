    // ── "Non so i punti" (23-12-2026): importi per diversi gradi, senza inventare un'invalidità ──
    var PUNTI_ESEMPIO = [1, 3, 5, 9, 15, 25];
    var nonSoBtn = $("sim-nonso");
    function impostaNonSo(on) {
      state.nonSo = on;
      nonSoBtn.setAttribute("aria-pressed", on ? "true" : "false");
      nonSoBtn.textContent = on ? "Ho i punti: voglio inserirli" : "Non so quanti punti ho";
      $("sim-inv-box").hidden = on;
      $("sim-nonso-info").hidden = !on;
      if (on) { state.inv = null; invInput.value = ""; $("inv-note").hidden = true; }
      aggiorna();
    }
    nonSoBtn.addEventListener("click", function () { impostaNonSo(!state.nonSo); });

    function stimaPer(p) {
      var r = SimMotore.calcola({ inv: p, cat: state.cat, eta: state.eta, giorni: state.giorni, persPct: 0, fascia: "med", spese: state.spese });
      if (r.tabella === "DOPPIA") return eur(Math.min(r.art139.totale, r.milano.totale)) + " – " + eur(Math.max(r.art139.totale, r.milano.totale));
      return eur(r.totale);
    }
    function mostraNonSo() {
      var pronto = !!state.cat && state.eta != null;
      cancelAnimationFrame(anim); mostrato = 0; tabellaPrima = null;
      $("res-change").hidden = true; $("res-table").hidden = true;
      $("pers-attiva").hidden = true; $("morale-tun").hidden = true;
      $("pers-attesa").hidden = false;
      $("pers-attesa").textContent = "Si valuta quando si conoscono i punti di invalidità.";
      $("itt-intro").textContent = "Se sei stato fermo, scrivi per quanti giorni: li aggiungiamo agli importi.";
      root.querySelectorAll("[data-itt-rate]").forEach(function (el) { el.textContent = ""; });
      $("res-total").classList.add("is-range");
      $("res-total").textContent = $("bar-total").textContent = pronto ? "Dipende dai punti" : "—";
      $("res-hint").hidden = pronto;
      $("res-hint").textContent = !state.cat ? "Indica come è avvenuto il fatto." : "Inserisci l'età per vedere gli importi.";
      $("res-breakdown").innerHTML = pronto
        ? titolo("Quanto vale, a seconda dei punti") + PUNTI_ESEMPIO.map(function (p) { return riga(p + (p === 1 ? " punto" : " punti"), stimaPer(p), "sim-pros__row--strong"); }).join("") +
          '<p class="sim-pros__note">Importi indicativi per la tua età' + (state.spese || FASCE_ITT.some(function (x) { return state.giorni[x]; }) ? ", con i giorni e le spese che hai scritto" : "") + ". I punti li stabilisce un medico legale: la prima valutazione con noi è gratuita.</p>"
        : "";
      $("res-avvisi").innerHTML = pronto && (state.cat === "LAVORO" || state.cat === "ITINERE")
        ? box("INAIL", "Da questi importi va tolto quanto già pagato dall'INAIL: sono valori lordi.") : "";
      haStima = pronto; aggiornaBarra();
      collegaContatto(null, null, false);
      tracciaSimulazione("NON_SO", pronto);
    }

