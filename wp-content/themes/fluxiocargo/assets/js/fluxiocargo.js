/**
 * Fluxiocargo - JS teme (vanilla JS, bez jQuery-ja).
 *
 * Svaka funkcionalnost je posebna funkcija i pokreće se na DOMContentLoaded:
 *
 *   initMobileNav()      otvaranje menija na telefonu      [data-toggle="#id"]
 *   initStickyHeader()   lepljivo zaglavlje: promo + kontakt traka odlaze, glavna traka ostaje (--fc-skok, .is-stuck)
 *   initMultiSelect()    Tom Select na multi select poljima  .fc-multiselect
 *   initDetailModal()    klik na red tabele ili karticu -> detalji (AJAX)  [data-detail][data-id] (+ Enter na kartici)
 *   initPrikaz()         izbor prikaza oglasa (kartice/lista) se pamti u kolačiću fc_prikaz
 *   initConfirm()        potvrda pre brisanja                form[data-confirm]
 *   initStops()          dodatni utovari/istovari (po formi)  [data-add-stop], [data-stops], template[data-stop-template]
 *   initVehicleSelect()  popuna polja iz voznog parka         select[data-vehicle-select]
 *   initPanel()          panel iznad liste (Objavi…)          [data-panel="#id"], "Odustani" [data-form-close]
 *   initInlineEdit()     izmena oglasa ISPOD reda (AJAX)       tr[data-edit][data-id], [data-edit-toggle]
 *   initPomoc()          uputstvo iz baze znanja u popup-u    [data-pomoc="kljuc"]
 *   initRegisterType()   prikaz polja po tipu naloga          [data-show-for], [data-required-for]
 *   initZipLookup()      poštanski broj iz baze (bez Google-a) input[data-places] + [data-place-zip]
 *   window.fcInitPlaces  Google Places autocomplete (callback Google skripte)
 *
 * Globalni podaci iz PHP-a: window.fcData (ajaxUrl, nonce, mapsKey, i18n) - inc/setup.php
 */
(function () {
  'use strict';

  var data = window.fcData || {};

  /* ---------------------------------------------------------------
   * Mobilni meni
   * ------------------------------------------------------------- */
  function initMobileNav() {
    var header = document.querySelector('header');
    if (header) {
      document.documentElement.style.setProperty('--fc-header-h', header.getBoundingClientRect().bottom + 'px');
    }
    document.querySelectorAll('[data-toggle]').forEach(function (btn) {
      btn.addEventListener('click', function (e) {
        var target = document.querySelector(btn.getAttribute('data-toggle'));
        if (target) {
          e.preventDefault();
          target.classList.toggle('hidden');
        }
      });
    });
  }

  /* ---------------------------------------------------------------
   * Lepljivo zaglavlje
   * ------------------------------------------------------------- */
  function initStickyHeader() {
    var header = document.querySelector('.fc-site-header');
    var bar = header ? header.querySelector('.fc-glavna-traka') : null;
    if (!header || !bar) {
      return;
    }
    function measure() {
      var skok = bar.getBoundingClientRect().top - header.getBoundingClientRect().top;
      document.documentElement.style.setProperty('--fc-skok', Math.max(0, Math.round(skok)) + 'px');
    }
    function onScroll() {
      header.classList.toggle('is-stuck', window.scrollY > 10);
    }
    measure();
    onScroll();
    window.addEventListener('resize', measure);
    window.addEventListener('scroll', onScroll, { passive: true });
  }

  /* ---------------------------------------------------------------
   * Multi select (Tom Select)
   * ------------------------------------------------------------- */
  function initMultiSelect(root) {
    if (typeof window.TomSelect === 'undefined') {
      return;
    }
    (root || document).querySelectorAll('select.fc-multiselect').forEach(function (el) {
      if (el.tomselect) {
        return;
      }
      new window.TomSelect(el, {
        plugins: ['remove_button'],
        maxOptions: 200,
        hidePlaceholder: true,
        placeholder: '—'
      });
    });
  }

  /* ---------------------------------------------------------------
   * Modal sa detaljima oglasa
   * ------------------------------------------------------------- */
  function initDetailModal() {
    var modal = document.getElementById('fc-modal');
    var content = document.getElementById('fc-modal-content');
    if (!modal || !content) {
      return;
    }

    function close() {
      modal.hidden = true;
      content.innerHTML = '';
      document.body.classList.remove('overflow-hidden');
    }

    function open(kind, id) {
      content.innerHTML = '<p class="py-10 text-center text-slate-500">' + (data.i18n ? data.i18n.loading : '...') + '</p>';
      modal.hidden = false;
      document.body.classList.add('overflow-hidden');

      var url = data.ajaxUrl + '?action=fc_listing_detail&nonce=' + encodeURIComponent(data.nonce) +
        '&kind=' + encodeURIComponent(kind) + '&id=' + encodeURIComponent(id);

      fetch(url, { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          content.innerHTML = (res && res.data && res.data.html) ? res.data.html : '';
          initConfirm(content);
        })
        .catch(function () {
          close();
        });
    }

    document.addEventListener('click', function (e) {
      var row = e.target.closest('[data-detail]');
      // Klik na link, dugme ili formu u redu radi svoje (npr. strelica = cela strana).
      if (!row || e.target.closest('a, button, form, input')) {
        return;
      }
      open(row.getAttribute('data-detail'), row.getAttribute('data-id'));
    });

    modal.addEventListener('click', function (e) {
      if (e.target === modal || e.target.closest('[data-modal-close]')) {
        close();
      }
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && !modal.hidden) {
        close();
      }
      // Enter na kartici (tastatura) otvara brzi detalj.
      if (e.key === 'Enter' && e.target.matches && e.target.matches('[data-detail]')) {
        open(e.target.getAttribute('data-detail'), e.target.getAttribute('data-id'));
      }
    });
  }

  /* ---------------------------------------------------------------
   * Izbor prikaza oglasa (kartice / lista) – pamti se 1 godinu
   * ------------------------------------------------------------- */
  function initPrikaz() {
    document.querySelectorAll('[data-prikaz]').forEach(function (a) {
      a.addEventListener('click', function () {
        document.cookie = 'fc_prikaz=' + a.getAttribute('data-prikaz') + ';path=/;max-age=31536000;SameSite=Lax';
      });
    });
  }

  /* ---------------------------------------------------------------
   * Potvrda brisanja
   * ------------------------------------------------------------- */
  function initConfirm(root) {
    (root || document).querySelectorAll('form[data-confirm]').forEach(function (form) {
      if (form.dataset.confirmBound) {
        return;
      }
      form.dataset.confirmBound = '1';
      form.addEventListener('submit', function (e) {
        if (!window.confirm(data.i18n ? data.i18n.confirmDelete : 'OK?')) {
          e.preventDefault();
        }
      });
    });
  }

  /* ---------------------------------------------------------------
   * Dodatni utovari / istovari (forma tereta) – po formi, jer forma može biti više puta na strani
   * ------------------------------------------------------------- */
  function initStops(root) {
    (root || document).querySelectorAll('[data-add-stop]').forEach(function (addBtn) {
      var form = addBtn.closest('form');
      var list = form ? form.querySelector('[data-stops]') : null;
      var tpl = form ? form.querySelector('template[data-stop-template]') : null;
      if (!list || !tpl || addBtn.dataset.stopsBound) {
        return;
      }
      addBtn.dataset.stopsBound = '1';
      var max = parseInt(addBtn.getAttribute('data-max'), 10) || 6;

      function refresh() {
        addBtn.disabled = list.querySelectorAll('[data-stop]').length >= max;
      }

      addBtn.addEventListener('click', function () {
        if (list.querySelectorAll('[data-stop]').length >= max) {
          return;
        }
        var node = tpl.content.firstElementChild.cloneNode(true);
        list.appendChild(node);
        initPlacesIn(node);
        initZipLookup(node);
        refresh();
      });

      list.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-remove-stop]');
        if (btn) {
          btn.closest('[data-stop]').remove();
          refresh();
        }
      });
      refresh();
    });
  }

  /* ---------------------------------------------------------------
   * Vozilo iz voznog parka -> popuni polja (forma slobodnog kamiona)
   * ------------------------------------------------------------- */
  function initVehicleSelect(root) {
    (root || document).querySelectorAll('select[data-vehicle-select]').forEach(function (select) {
      if (select.dataset.vehicleBound) {
        return;
      }
      select.dataset.vehicleBound = '1';
      select.addEventListener('change', function () {
        var opt = select.options[select.selectedIndex];
        if (!opt || !opt.dataset.vehicle) {
          return;
        }
        var v = JSON.parse(opt.dataset.vehicle);
        var form = select.form;
        Object.keys(v).forEach(function (key) {
          var field = form.querySelector('[name="' + key + '"]');
          if (field && v[key] && v[key] !== '0') {
            field.value = v[key];
          }
        });
      });
    });
  }

  /* Sve što forma treba posle umetanja u stranu (AJAX ili otvaranje panela). */
  function initFormFeatures(root) {
    initMultiSelect(root);
    initPlacesIn(root);
    initZipLookup(root);
    initStops(root);
    initVehicleSelect(root);
    initConfirm(root);
  }

  /* ---------------------------------------------------------------
   * Panel iznad liste (npr. "Objavi teret" u Moj nalog): [data-panel="#id"] otvara/zatvara
   * element sa hidden atributom; link radi i bez JS-a (vodi na ?action=new).
   * ------------------------------------------------------------- */
  function initPanel() {
    document.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-panel]');
      if (!btn) {
        return;
      }
      var panel = document.querySelector(btn.getAttribute('data-panel'));
      if (!panel) {
        return;
      }
      e.preventDefault();
      panel.hidden = !panel.hidden;
      if (!panel.hidden) {
        initFormFeatures(panel);
        panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    });
    // "Odustani" u formi koja je u panelu ili ispod reda samo zatvara.
    document.addEventListener('click', function (e) {
      var close = e.target.closest('[data-form-close]');
      if (!close) {
        return;
      }
      var editRow = close.closest('tr.fc-edit-red');
      var panel = close.closest('[hidden], #fc-novi-oglas, [data-panel-body]');
      if (editRow) {
        e.preventDefault();
        var prev = editRow.previousElementSibling;
        if (prev) {
          prev.classList.remove('fc-edit-otvoren');
        }
        editRow.remove();
      } else if (panel) {
        e.preventDefault();
        panel.hidden = true;
      }
    });
  }

  /* ---------------------------------------------------------------
   * Izmena ispod reda ("Moj nalog"): klik na red tr[data-edit] ili dugme [data-edit-toggle]
   * otvara formu u novom redu ispod (AJAX fc_listing_edit_form). Ponovni klik zatvara.
   * ------------------------------------------------------------- */
  function initInlineEdit() {
    document.addEventListener('click', function (e) {
      var toggle = e.target.closest('[data-edit-toggle]');
      var row = e.target.closest('tr[data-edit]');
      if (!row || (!toggle && e.target.closest('a, button, form, input, select, label'))) {
        return;
      }
      e.preventDefault();
      var next = row.nextElementSibling;
      var open = next && next.classList.contains('fc-edit-red');
      document.querySelectorAll('tr.fc-edit-red').forEach(function (r) { r.remove(); });
      document.querySelectorAll('tr.fc-edit-otvoren').forEach(function (r) { r.classList.remove('fc-edit-otvoren'); });
      if (open) {
        return;
      }
      var cols = row.children.length;
      var tr = document.createElement('tr');
      tr.className = 'fc-edit-red';
      tr.innerHTML = '<td colspan="' + cols + '"><div class="p-4 md:p-6"><p class="py-6 text-center text-slate-500">' +
        (data.i18n ? data.i18n.loading : '...') + '</p></div></td>';
      row.classList.add('fc-edit-otvoren');
      row.parentNode.insertBefore(tr, row.nextSibling);

      var url = data.ajaxUrl + '?action=fc_listing_edit_form&nonce=' + encodeURIComponent(data.nonce) +
        '&kind=' + encodeURIComponent(row.getAttribute('data-edit')) + '&id=' + encodeURIComponent(row.getAttribute('data-id'));
      fetch(url, { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          var box = tr.querySelector('div');
          box.innerHTML = (res && res.data && res.data.html) ? res.data.html : '';
          initFormFeatures(box);
          initPomoc(box);
          tr.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        });
    });
  }

  /* ---------------------------------------------------------------
   * Uputstva (baza znanja): [data-pomoc="kljuc"] otvara kratko uputstvo u popup-u
   * (AJAX fc_kb_pomoc) sa linkom na ceo članak u bazi znanja.
   * ------------------------------------------------------------- */
  var pomocDialog = null;
  function pomocOpen(key) {
    if (!pomocDialog) {
      pomocDialog = document.createElement('dialog');
      pomocDialog.className = 'fc-pomoc-dialog';
      pomocDialog.addEventListener('click', function (e) {
        if (e.target === pomocDialog || e.target.closest('[data-pomoc-close]')) {
          pomocDialog.close();
        }
      });
      document.body.appendChild(pomocDialog);
    }
    pomocDialog.innerHTML = '<div class="fc-pomoc-box"><p class="py-6 text-center text-slate-500">' + (data.i18n ? data.i18n.loading : '...') + '</p></div>';
    if (typeof pomocDialog.showModal === 'function') {
      pomocDialog.showModal();
    } else {
      pomocDialog.setAttribute('open', '');
    }
    fetch(data.ajaxUrl + '?action=fc_kb_pomoc&kljuc=' + encodeURIComponent(key), { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        pomocDialog.innerHTML = (res && res.data && res.data.html) ? res.data.html : '';
      });
  }
  function initPomoc() {
    if (document.documentElement.dataset.pomocBound) {
      return;
    }
    document.documentElement.dataset.pomocBound = '1';
    document.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-pomoc]');
      if (btn) {
        e.preventDefault();
        e.stopPropagation();
        pomocOpen(btn.getAttribute('data-pomoc'));
      }
    }, true);
  }

  /* ---------------------------------------------------------------
   * Registracija: polja po tipu naloga
   *   data-show-for="carrier,driver"     element se vidi samo za te tipove
   *   data-required-for="shipper,carrier" polje je obavezno samo za te tipove
   * ------------------------------------------------------------- */
  function initRegisterType() {
    var form = document.querySelector('[data-register-form]');
    if (!form) {
      return;
    }
    function apply() {
      var checked = form.querySelector('[data-type-switch]:checked');
      var type = checked ? checked.value : 'shipper';
      form.querySelectorAll('[data-show-for]').forEach(function (el) {
        el.hidden = el.getAttribute('data-show-for').split(',').indexOf(type) === -1;
      });
      form.querySelectorAll('[data-required-for]').forEach(function (el) {
        el.required = el.getAttribute('data-required-for').split(',').indexOf(type) !== -1;
      });
    }
    form.querySelectorAll('[data-type-switch]').forEach(function (r) {
      r.addEventListener('change', apply);
    });
    apply();
  }

  /* ---------------------------------------------------------------
   * Poštanski broj iz tabele fc_postal_codes (kada nema Google ključa)
   * ------------------------------------------------------------- */
  function initZipLookup(root) {
    if (data.mapsKey) {
      return; // Google Places popunjava PTT.
    }
    (root || document).querySelectorAll('[data-place-group]').forEach(function (group) {
      var city = group.querySelector('[data-places]');
      var zip = group.querySelector('[data-place-zip]');
      var country = group.querySelector('[data-place-country]');
      if (!city || !zip || city.dataset.zipBound) {
        return;
      }
      city.dataset.zipBound = '1';
      city.addEventListener('change', function () {
        if (zip.value || !city.value) {
          return;
        }
        var url = data.ajaxUrl + '?action=fc_zip_lookup&nonce=' + encodeURIComponent(data.nonce) +
          '&city=' + encodeURIComponent(city.value) + '&country=' + encodeURIComponent(country ? country.value : '');
        fetch(url, { credentials: 'same-origin' })
          .then(function (r) { return r.json(); })
          .then(function (res) {
            if (res && res.data && res.data.zip && !zip.value) {
              zip.value = res.data.zip;
            }
          });
      });
    });
  }

  /* ---------------------------------------------------------------
   * Google Places autocomplete (učitava se samo ako postoji API ključ)
   * Grad: država, PTT (+ koordinate centra). Adresa: koordinate tačne lokacije (mapa utovara).
   * ------------------------------------------------------------- */
  function initPlacesIn(root) {
    if (!window.google || !window.google.maps || !window.google.maps.places) {
      return;
    }
    function coordsText(place) {
      if (!place.geometry || !place.geometry.location) {
        return '';
      }
      return place.geometry.location.lat().toFixed(7) + ', ' + place.geometry.location.lng().toFixed(7);
    }
    function fillCommon(place, group) {
      var country = group.querySelector('[data-place-country]');
      var zip = group.querySelector('[data-place-zip]');
      var city = group.querySelector('[data-places]');
      var street = '';
      var number = '';
      (place.address_components || []).forEach(function (c) {
        if (c.types.indexOf('country') !== -1 && country) {
          country.value = c.short_name;
        }
        if (c.types.indexOf('postal_code') !== -1 && zip && !zip.value) {
          zip.value = c.long_name;
        }
        if (c.types.indexOf('locality') !== -1 && city && !city.value) {
          city.value = c.long_name;
        }
        if (c.types.indexOf('route') !== -1) {
          street = c.long_name;
        }
        if (c.types.indexOf('street_number') !== -1) {
          number = c.long_name;
        }
      });
      return (street + ' ' + number).trim();
    }
    // Grad: popunjava državu i PTT (+ koordinate centra grada ako adresa nije uneta).
    (root || document).querySelectorAll('input[data-places]').forEach(function (input) {
      if (input.dataset.placesBound) {
        return;
      }
      input.dataset.placesBound = '1';
      var group = input.closest('[data-place-group]') || input.form;
      var ac = new window.google.maps.places.Autocomplete(input, {
        types: ['(cities)'],
        fields: ['address_components', 'name', 'geometry']
      });
      ac.addListener('place_changed', function () {
        var place = ac.getPlace();
        if (!place || !place.address_components) {
          return;
        }
        input.value = place.name || input.value;
        fillCommon(place, group);
        var coords = group.querySelector('[data-place-coords]');
        var address = group.querySelector('[data-places-address]');
        if (coords && (!address || !address.value)) {
          coords.value = coordsText(place);
        }
      });
    });
    // Adresa (ulica i broj): popunjava koordinate, a prazna polja grad/PTT/država.
    (root || document).querySelectorAll('input[data-places-address]').forEach(function (input) {
      if (input.dataset.placesBound) {
        return;
      }
      input.dataset.placesBound = '1';
      var group = input.closest('[data-place-group]') || input.form;
      var ac = new window.google.maps.places.Autocomplete(input, {
        types: ['address'],
        fields: ['address_components', 'geometry', 'name']
      });
      ac.addListener('place_changed', function () {
        var place = ac.getPlace();
        if (!place || !place.geometry) {
          return;
        }
        var street = fillCommon(place, group);
        input.value = street || place.name || input.value;
        var coords = group.querySelector('[data-place-coords]');
        if (coords) {
          coords.value = coordsText(place);
        }
      });
    });
  }
  window.fcInitPlaces = function () {
    initPlacesIn(document);
  };

  document.addEventListener('DOMContentLoaded', function () {
    initMobileNav();
    initStickyHeader();
    initMultiSelect();
    initDetailModal();
    initPrikaz();
    initConfirm();
    initStops();
    initVehicleSelect();
    initPanel();
    initInlineEdit();
    initPomoc();
    initRegisterType();
    initZipLookup();
  });
})();
