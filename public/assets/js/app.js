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

  /* --- Confirmation avant une action sensible (suppression, annulation...) --- */
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
      e.preventDefault();
      e.stopImmediatePropagation();
      return;
    }
    // Pas de double envoi : boutons desactives + texte "Enregistrement..."
    if (form.hasAttribute('data-submit-once') || form.dataset.confirm) {
      if (form.dataset.submitting === '1') {
        e.preventDefault();
        return;
      }
      form.dataset.submitting = '1';
      form.querySelectorAll('button[type="submit"], button:not([type])').forEach(function (btn) {
        if (btn.dataset.loadingText) btn.textContent = btn.dataset.loadingText;
        btn.setAttribute('aria-busy', 'true');
        setTimeout(function () { btn.disabled = true; }, 0);
      });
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
      delete form.dataset.submitting;
      form.querySelectorAll('button').forEach(function (btn) { btn.disabled = false; btn.removeAttribute('aria-busy'); });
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
