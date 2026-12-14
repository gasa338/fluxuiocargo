/**
 * Fluxiocargo - JS teme (vanilla JS, bez jQuery-ja).
 *
 * Svaka funkcionalnost je posebna funkcija i pokreće se na DOMContentLoaded:
 *
 *   initMobileNav()      otvaranje menija na telefonu      [data-toggle="#id"]
 *   initMultiSelect()    Tom Select na multi select poljima  .fc-multiselect
 *   initDetailModal()    klik na red tabele -> detalji (AJAX)  tr[data-detail][data-id]
 *   initConfirm()        potvrda pre brisanja                form[data-confirm]
 *   initStops()          dodatni utovari/istovari             [data-add-stop], [data-remove-stop]
 *   initVehicleSelect()  popuna polja iz voznog parka         select[data-vehicle-select]
 *   initRegisterType()   prikaz polja po tipu naloga          [data-show-for], [data-required-for]
 *   initZipLookup()      poštanski broj iz baze (bez Google-a) input[data-places] + [data-place-zip]
 *   window.fcInitPlaces  Google Places autocomplete (callback Google skripte)
 *
 * Globalni podaci iz PHP-a: window.fcData (ajaxUrl, nonce, mapsKey, i18n) - inc/core/assets.php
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
      btn.addEventListener('click', function () {
        var target = document.querySelector(btn.getAttribute('data-toggle'));
        if (target) {
          target.classList.toggle('hidden');
        }
      });
    });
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
      var row = e.target.closest('tr[data-detail]');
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
   * Dodatni utovari / istovari (forma tereta)
   * ------------------------------------------------------------- */
  function initStops() {
    var list = document.getElementById('fc-stops');
    var tpl = document.getElementById('fc-stop-template');
    var addBtn = document.querySelector('[data-add-stop]');
    if (!list || !tpl || !addBtn) {
      return;
    }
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
  }

  /* ---------------------------------------------------------------
   * Vozilo iz voznog parka -> popuni polja (forma slobodnog kamiona)
   * ------------------------------------------------------------- */
  function initVehicleSelect() {
    var select = document.querySelector('select[data-vehicle-select]');
    if (!select) {
      return;
    }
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
   * Popunjava: grad, državu (select u istoj grupi) i poštanski broj.
   * ------------------------------------------------------------- */
  function initPlacesIn(root) {
    if (!window.google || !window.google.maps || !window.google.maps.places) {
      return;
    }
    (root || document).querySelectorAll('input[data-places]').forEach(function (input) {
      if (input.dataset.placesBound) {
        return;
      }
      input.dataset.placesBound = '1';
      var group = input.closest('[data-place-group]') || input.form;
      var ac = new window.google.maps.places.Autocomplete(input, {
        types: ['(cities)'],
        fields: ['address_components', 'name']
      });
      ac.addListener('place_changed', function () {
        var place = ac.getPlace();
        if (!place || !place.address_components) {
          return;
        }
        var country = group.querySelector('[data-place-country]');
        var zip = group.querySelector('[data-place-zip]');
        input.value = place.name || input.value;
        place.address_components.forEach(function (c) {
          if (c.types.indexOf('country') !== -1 && country) {
            country.value = c.short_name;
          }
          if (c.types.indexOf('postal_code') !== -1 && zip && !zip.value) {
            zip.value = c.long_name;
          }
        });
      });
    });
  }
  window.fcInitPlaces = function () {
    initPlacesIn(document);
  };

  document.addEventListener('DOMContentLoaded', function () {
    initMobileNav();
    initMultiSelect();
    initDetailModal();
    initConfirm();
    initStops();
    initVehicleSelect();
    initRegisterType();
    initZipLookup();
  });
})();
