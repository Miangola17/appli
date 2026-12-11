/*
 * Comportements communs de l'interface. Tout fonctionne aussi sans JavaScript
 * (le serveur valide et protege tout) : ce script ameliore seulement le confort.
 */
(function () {
  'use strict';

  var SEARCH_DELAY = 400; // ms : delai apres la derniere frappe avant de lancer la recherche
  var FLASH_DELAY = 6000; // ms : duree d'affichage des messages de succes / information

  function on(selector, event, handler) {
    document.addEventListener(event, function (e) {
      var target = e.target.closest(selector);
      if (target) handler(e, target);
    });
  }

  /* --- Envoi d'un formulaire, meme si la connexion coupe --- */
  var ATTENTE_MAX = 20000; // ms : apres, on considere que l'envoi a echoue

  function bloquer(form) {
    form.dataset.submitting = '1';
    form.querySelectorAll('button[type="submit"], button:not([type])').forEach(function (btn) {
      btn.dataset.texte = btn.textContent;
      if (btn.dataset.loadingText) btn.textContent = btn.dataset.loadingText;
      btn.setAttribute('aria-busy', 'true');
      btn.disabled = true;
    });
  }

  function debloquer(form) {
    delete form.dataset.submitting;
    form.querySelectorAll('button[aria-busy]').forEach(function (btn) {
      if (btn.dataset.texte) btn.textContent = btn.dataset.texte;
      btn.removeAttribute('aria-busy');
      btn.disabled = false;
    });
  }

  function allerVers(adresse) {
    var url = new URL(adresse, location.href);
    var memePage = url.pathname === location.pathname && url.search === location.search;
    location.href = url.href;
    // Avec juste un #ancre en plus, le navigateur ne recharge pas tout seul
    if (memePage && url.hash) location.reload();
  }

  function envoyer(form) {
    var ancien = form.querySelector('[data-echec]');
    if (ancien) ancien.remove();
    var donnees = new FormData(form);
    var arret = new AbortController();
    var minuteur = setTimeout(function () { arret.abort(); }, ATTENTE_MAX);
    bloquer(form);

    fetch(form.getAttribute('action'), {
      method: 'POST',
      body: donnees,
      headers: { 'X-Requested-With': 'fetch' },
      signal: arret.signal
    }).then(function (reponse) {
      var adresse = reponse.headers.get('X-Redirect');
      if (adresse) {
        clearTimeout(minuteur);
        allerVers(adresse);
        return;
      }
      // Pas de redirection : page d'erreur (403, 404, 500), on l'affiche
      return reponse.text().then(function (html) {
        clearTimeout(minuteur);
        document.open();
        document.write(html);
        document.close();
      });
    }).catch(function () {
      clearTimeout(minuteur);
      debloquer(form);
      afficherEchec(form);
    });
  }

  // On reste sur la page : tout ce qui est ecrit dans le formulaire est garde
  function afficherEchec(form) {
    var bloc = document.createElement('div');
    bloc.className = 'flash flash--error echec';
    bloc.setAttribute('role', 'alert');
    bloc.setAttribute('data-echec', '');
    bloc.innerHTML = '<span class="flash__icon" aria-hidden="true">✕</span>' +
      '<p><strong>Connexion perdue :</strong> l\'envoi n\'a pas abouti. Votre saisie est gardée.</p>' +
      '<button type="button" class="btn btn--secondary btn--small">Réessayer</button>';
    var bouton = bloc.querySelector('button');
    bouton.addEventListener('click', function () { envoyer(form); });
    form.prepend(bloc);
    bouton.focus();
  }

  /* --- En ligne / hors ligne --- */
  var bandeau = document.createElement('div');
  bandeau.className = 'hors-ligne';
  bandeau.setAttribute('role', 'status');
  document.body.prepend(bandeau);

  function afficherConnexion() {
    bandeau.textContent = navigator.onLine ? '' : '⚠ Vous êtes hors ligne. Restez sur cette page pour ne pas perdre votre saisie.';
  }
  window.addEventListener('online', afficherConnexion);
  window.addEventListener('offline', afficherConnexion);
  afficherConnexion();

  /* --- Confirmation avant une action sensible (suppression, annulation...) --- */
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
      e.preventDefault();
      e.stopImmediatePropagation();
      return;
    }
    // Formulaires qui enregistrent : envoyes sans quitter la page
    if (form.method === 'post' && window.fetch) {
      e.preventDefault();
      if (form.dataset.submitting !== '1') envoyer(form);
      return;
    }
    // Filtres : on retire les champs vides pour garder une URL lisible
    if (form.hasAttribute('data-filters')) {
      form.querySelectorAll('input, select').forEach(function (field) {
        if (field.name && field.value === '') field.disabled = true;
      });
      var search = form.querySelector('[data-autosubmit-delay]');
      if (search && document.activeElement === search) sessionStorage.setItem('refocus-search', '1');
    }
  }, true);

  // Bouton "retour" du navigateur : on reactive les formulaires restaures depuis le cache
  window.addEventListener('pageshow', function () {
    document.querySelectorAll('form[data-submitting]').forEach(function (form) {
      debloquer(form);
    });
    document.querySelectorAll('[data-filters] [disabled]').forEach(function (f) { f.disabled = false; });
  });

  /* --- Envoi automatique des filtres --- */
  on('[data-autosubmit]', 'change', function (e, field) {
    var form = field.form;
    if (!form) return;
    if (form.dataset.confirmChange && !window.confirm(form.dataset.confirmChange)) {
      form.reset();
      return;
    }
    form.requestSubmit ? form.requestSubmit() : form.submit();
  });

  // Recherche avec delai : pas de requete a chaque frappe
  var timer = null;
  on('[data-autosubmit-delay]', 'input', function (e, field) {
    clearTimeout(timer);
    var value = field.value.trim();
    if (value.length === 1) return; // trop court pour etre utile
    timer = setTimeout(function () {
      field.form.requestSubmit ? field.form.requestSubmit() : field.form.submit();
    }, SEARCH_DELAY);
  });
  if (sessionStorage.getItem('refocus-search')) {
    sessionStorage.removeItem('refocus-search');
    var search = document.querySelector('[data-autosubmit-delay]');
    if (search) {
      search.focus();
      var len = search.value.length;
      search.setSelectionRange && search.setSelectionRange(len, len);
    }
  }

  /* --- Messages flash --- */
  on('[data-close-flash]', 'click', function (e, btn) {
    btn.closest('[data-flash]').remove();
  });
  document.querySelectorAll('.flash--success[data-flash], .flash--info[data-flash]').forEach(function (flash) {
    setTimeout(function () {
      flash.classList.add('is-leaving');
      setTimeout(function () { flash.remove(); }, 400);
    }, FLASH_DELAY);
  });

  /* --- Divers --- */
  on('[data-history-back]', 'click', function () {
    if (history.length > 1) history.back(); else window.location.href = '/';
  });

  on('[data-toggle-menu]', 'click', function (e, btn) {
    var open = document.body.classList.toggle('menu-open');
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
  });

  on('[data-check-all]', 'change', function (e, master) {
    var form = master.closest('form');
    form.querySelectorAll('input[name="' + master.dataset.checkAll + '"]').forEach(function (cb) {
      cb.checked = master.checked;
    });
  });

  /* --- Lignes d'emprunt : ajouter / retirer un livre --- */
  var lines = document.querySelector('[data-lines]');
  if (lines) {
    var max = parseInt(lines.dataset.max || '10', 10);
    var counter = lines.querySelectorAll('[data-line]').length;
    var addBtn = document.querySelector('[data-add-line]');

    var refresh = function () {
      var all = lines.querySelectorAll('[data-line]');
      all.forEach(function (line) {
        line.querySelector('[data-remove-line]').hidden = all.length === 1;
      });
      if (addBtn) addBtn.disabled = all.length >= max;
    };

    if (addBtn) addBtn.addEventListener('click', function () {
      var model = lines.querySelector('[data-line]');
      var clone = model.cloneNode(true);
      counter++;
      clone.querySelectorAll('select, input').forEach(function (field) {
        var base = field.id.replace(/-\d+$/, '');
        field.id = base + '-' + counter;
        var label = clone.querySelector('label[for^="' + base + '-"]');
        if (label) label.htmlFor = field.id;
        if (field.tagName === 'SELECT') field.selectedIndex = 0; else field.value = '1';
      });
      lines.appendChild(clone);
      refresh();
      clone.querySelector('select').focus();
    });

    on('[data-remove-line]', 'click', function (e, btn) {
      if (lines.querySelectorAll('[data-line]').length > 1) {
        btn.closest('[data-line]').remove();
        refresh();
      }
    });
    refresh();
  }
})();
