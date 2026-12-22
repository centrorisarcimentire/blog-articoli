  // ─── TI RICHIAMIAMO NOI (22-12-2026) ──────────────────────────────
  // Modulo breve: nome, telefono e privacy. Usato nella nuvoletta e in fondo agli articoli.

  // Avviso di chiusura per ferie: compare e sparisce da solo.
  function avvisoFerie() {
    var ora = new Date();
    if (ora >= new Date(2026, 11, 23, 12, 30) && ora < new Date(2027, 0, 4))
      return "Siamo chiusi per le feste dal 24 dicembre: ti richiamiamo da lunedì 4 gennaio.";
    return "";
  }

  function campiRichiamami(id) {
    return '<div><label for="' + id + '-nome">Nome e cognome *</label>' +
      '<input id="' + id + '-nome" type="text" name="nome" required maxlength="80" autocomplete="name"></div>' +
      '<div><label for="' + id + '-tel">Telefono *</label>' +
      '<input id="' + id + '-tel" type="tel" name="telefono" required autocomplete="tel" inputmode="tel" pattern="[+]?[0-9 .\\/\\-]{8,20}" title="Scrivi un numero di telefono valido"></div>' +
      '<input type="checkbox" name="botcheck" tabindex="-1" autocomplete="off" aria-hidden="true" style="display:none">' +
      '<label class="contact-form__checkbox"><input type="checkbox" name="privacy" value="si" required>' +
      '<span>Ho letto l\'<a href="privacy-policy.html">Informativa privacy</a>. *</span></label>' +
      '<button type="submit" class="btn btn--primary">Richiamatemi</button>';
  }

  function attivaRichiamami(form, origine, fatto) {
    form.addEventListener("submit", function (e) {
      e.preventDefault();
      if (!form.checkValidity()) { form.reportValidity(); return; }
      var btn = form.querySelector('button[type="submit"]'), orig = btn.textContent;
      var vecchio = form.querySelector(".form-error"); if (vecchio) vecchio.remove();
      btn.textContent = "Invio in corso…"; btn.disabled = true;
      ["pagina", "origine"].forEach(function (n) {
        var i = form.elements[n];
        if (!i) { i = document.createElement("input"); i.type = "hidden"; i.name = n; form.appendChild(i); }
        i.value = n === "pagina" ? location.pathname : origine;
      });
      sendViaWeb3Forms(form, "Da richiamare — richiesta dal sito")
        .then(function (data) {
          if (!data || !data.success) throw new Error();
          if (window.gtag) window.gtag("event", "contatto", { metodo: "richiamami", origine: origine, pagina: location.pathname });
          form.reset();
          fatto();
        })
        .catch(function () { showFormError(form, "Invio non riuscito. Riprova o chiamaci al +39 346 7427990."); })
        .then(function () { btn.textContent = orig; btn.disabled = false; });
    });
  }

  function testoConferma() {
    return avvisoFerie() || "Ti richiamiamo entro 24 ore lavorative.";
  }

  function initRichiamamiArticoli() {
    var art = document.querySelector("article.prose");
    if (!art) return;
    var box = document.createElement("section");
    box.className = "cr-richiamami";
    box.setAttribute("aria-label", "Ti richiamiamo noi");
    box.innerHTML = '<p class="cr-richiamami__titolo">Ti richiamiamo noi</p>' +
      '<p class="cr-richiamami__testo">Lasciaci nome e telefono: ne parliamo a voce, gratis e senza impegno. ' + testoConferma() + '</p>' +
      '<form novalidate>' + campiRichiamami("ra") + '</form>';
    var firma = art.querySelector(":scope > hr");
    if (firma) art.insertBefore(box, firma); else art.appendChild(box);
    attivaRichiamami(box.querySelector("form"), "fondo pagina", function () {
      box.innerHTML = '<p class="cr-richiamami__titolo" role="status" tabindex="-1">Richiesta inviata, grazie!</p>' +
        '<p class="cr-richiamami__testo">' + testoConferma() + '</p>';
      box.firstChild.focus();
    });
  }

