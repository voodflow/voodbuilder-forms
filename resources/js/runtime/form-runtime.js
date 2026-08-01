/**
 * Public form runtime — wire managed forms (lookup / checks / AJAX submit).
 *
 * If the mount already contains a rendered <form class="vb-form"> (from PHP
 * FormRenderer), enhance it. Otherwise rebuild from the schema API.
 */
(function (window, document) {
  'use strict';

  function csrfToken() {
    var el = document.querySelector('meta[name="csrf-token"]');
    return el ? el.getAttribute('content') : '';
  }

  function widthClass(width) {
    switch (width) {
      case 'half': return 'col-span-12 md:col-span-6';
      case 'third': return 'col-span-12 md:col-span-4';
      case 'two_thirds': return 'col-span-12 md:col-span-8';
      default: return 'col-span-12';
    }
  }

  async function api(url, body) {
    var res = await fetch(url, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': csrfToken(),
        'X-Requested-With': 'XMLHttpRequest',
      },
      credentials: 'same-origin',
      body: JSON.stringify(body || {}),
    });
    var data = await res.json().catch(function () { return {}; });
    return { ok: res.ok, status: res.status, data: data };
  }

  function buildInput(field) {
    var type = field.type || 'text';
    var el;
    if (type === 'textarea') {
      el = document.createElement('textarea');
      el.rows = 4;
    } else if (type === 'select') {
      el = document.createElement('select');
      var empty = document.createElement('option');
      empty.value = '';
      empty.textContent = field.placeholder || '—';
      el.appendChild(empty);
      (field.options || []).forEach(function (opt) {
        if (!opt || typeof opt !== 'object') return;
        var o = document.createElement('option');
        o.value = opt.value;
        o.textContent = opt.label || opt.value;
        el.appendChild(o);
      });
    } else if (type === 'checkbox') {
      el = document.createElement('input');
      el.type = 'checkbox';
      el.value = '1';
    } else {
      el = document.createElement('input');
      el.type = type === 'search' ? 'search' : type;
    }
    el.name = field.name;
    el.id = 'vb-form-' + field.name;
    if (field.placeholder && type !== 'select' && type !== 'checkbox') el.placeholder = field.placeholder;
    if (field.required) el.required = true;
    el.className = 'vb-form-control w-full rounded-lg border border-vp-divider bg-vp-bg px-3 py-2 text-sm';
    return el;
  }

  function buildFormFromSchema(schema, endpoints) {
    var form = document.createElement('form');
    form.className = 'vb-form vb-gjs-form grid grid-cols-12 gap-4 text-left';
    form.method = 'post';
    form.action = endpoints.submit || '#';
    form.noValidate = true;

    var settings = schema.settings || {};
    if (settings.intro_text) {
      var intro = document.createElement('div');
      intro.className = 'vb-form-intro col-span-12 text-sm text-vp-text-2';
      intro.textContent = settings.intro_text;
      form.appendChild(intro);
    }

    (schema.fields || []).forEach(function (field) {
      var wrap = document.createElement('div');
      wrap.className = 'vb-form-field ' + widthClass(field.width || 'full');
      wrap.dataset.vbField = field.name;
      wrap.dataset.vbFieldType = field.type || 'text';
      if (field.data_source) wrap.dataset.vbDataSource = field.data_source;
      if (field.data_source_mode) wrap.dataset.vbDataSourceMode = field.data_source_mode;

      if (field.type !== 'checkbox') {
        var label = document.createElement('label');
        label.htmlFor = 'vb-form-' + field.name;
        label.className = 'vb-form-label mb-1 block text-sm font-medium';
        label.textContent = field.label || field.name;
        if (field.required) {
          var star = document.createElement('span');
          star.className = 'text-red-500';
          star.textContent = ' *';
          label.appendChild(star);
        }
        wrap.appendChild(label);
      }

      var input = buildInput(field);
      if (field.type === 'checkbox') {
        var cbLabel = document.createElement('label');
        cbLabel.className = 'inline-flex items-center gap-2 text-sm';
        cbLabel.appendChild(input);
        cbLabel.appendChild(document.createTextNode(' ' + (field.label || field.name)));
        wrap.appendChild(cbLabel);
      } else {
        wrap.appendChild(input);
      }

      if (field.help) {
        var help = document.createElement('p');
        help.className = 'vb-form-help mt-1 text-xs text-vp-text-2';
        help.textContent = field.help;
        wrap.appendChild(help);
      }

      form.appendChild(wrap);
    });

    if (settings.honeypot !== false) {
      var hp = document.createElement('input');
      hp.type = 'text';
      hp.name = settings.honeypot_field || '_gotcha';
      hp.tabIndex = -1;
      hp.autocomplete = 'off';
      hp.style.cssText = 'position:absolute;left:-9999px';
      form.appendChild(hp);
    }

    var msg = document.createElement('div');
    msg.className = 'vb-form-message col-span-12 text-sm';
    msg.hidden = true;
    msg.setAttribute('data-vb-form-message', '');
    form.appendChild(msg);

    var actions = document.createElement('div');
    actions.className = 'vb-form-actions col-span-12';
    var btn = document.createElement('button');
    btn.type = 'submit';
    btn.className = 'vb-form-submit inline-flex items-center rounded-lg bg-vp-brand-3 px-5 py-2.5 text-sm font-medium text-white';
    btn.textContent = settings.submit_label || 'Submit';
    actions.appendChild(btn);
    form.appendChild(actions);

    if (settings.outro_text) {
      var outro = document.createElement('div');
      outro.className = 'vb-form-outro col-span-12 text-sm text-vp-text-2';
      outro.textContent = settings.outro_text;
      form.appendChild(outro);
    }

    return form;
  }

  function wireForm(form, schema, endpoints) {
    var resolved = {};
    var msg = form.querySelector('[data-vb-form-message]') || form.querySelector('.vb-form-message');
    var btn = form.querySelector('button[type="submit"]');

    async function collectPayload() {
      var payload = {};
      (schema.fields || []).forEach(function (field) {
        var el = form.elements[field.name];
        if (!el) return;
        payload[field.name] = el.type === 'checkbox' ? !!el.checked : el.value;
      });
      return payload;
    }

    async function runChecks(changedField) {
      if (!endpoints.check) return;
      var payload = await collectPayload();
      var result = await api(endpoints.check, {
        payload: payload,
        resolved: resolved,
        trigger: 'on_change',
        changed_field: changedField,
        page_path: window.location.pathname,
      });
      if (result.data.resolved) {
        resolved = Object.assign(resolved, result.data.resolved);
      }
      if (!msg) return;
      if (result.data.blocked) {
        msg.hidden = false;
        msg.textContent = (result.data.log || []).map(function (r) { return r.message; }).filter(Boolean).join(' ') || 'Blocked';
        msg.dataset.state = 'blocked';
        if (btn) btn.disabled = true;
      } else {
        msg.hidden = true;
        msg.textContent = '';
        msg.dataset.state = '';
        if (btn) btn.disabled = false;
      }
    }

    (schema.fields || []).forEach(function (field) {
      var mode = field.data_source_mode;
      if (!mode || !field.data_source) return;
      var input = form.elements[field.name];
      if (!input) return;

      var runLookup = async function (query, value) {
        var result = await api(endpoints.lookup, {
          field: field.name,
          query: query,
          value: value,
          limit: 25,
        });
        var options = (result.data && result.data.options) || [];
        if (input.tagName === 'SELECT') {
          var keepFirst = input.options[0] ? input.options[0].cloneNode(true) : null;
          input.innerHTML = '';
          if (keepFirst) input.appendChild(keepFirst);
          options.forEach(function (opt) {
            var o = document.createElement('option');
            o.value = opt.value;
            o.textContent = opt.label;
            o.dataset.meta = JSON.stringify(opt.meta || {});
            input.appendChild(o);
          });
        }
        return options;
      };

      if (mode === 'options') {
        runLookup('', null);
      }

      var debounce;
      input.addEventListener('input', function () {
        clearTimeout(debounce);
        debounce = setTimeout(async function () {
          var options = await runLookup(input.value, mode === 'lookup' ? input.value : null);
          if (mode === 'lookup' && options[0]) resolved[field.name] = options[0];
          await runChecks(field.name);
        }, 280);
      });

      input.addEventListener('change', async function () {
        if (input.tagName === 'SELECT' && input.selectedOptions[0]) {
          var meta = {};
          try { meta = JSON.parse(input.selectedOptions[0].dataset.meta || '{}'); } catch (e) {}
          resolved[field.name] = {
            value: input.value,
            label: input.selectedOptions[0].textContent,
            meta: meta,
          };
        }
        await runChecks(field.name);
      });
    });

    form.addEventListener('submit', async function (e) {
      e.preventDefault();
      if (btn) btn.disabled = true;
      var payload = await collectPayload();
      payload._page_path = window.location.pathname;
      var result = await api(endpoints.submit, payload);
      if (msg) {
        msg.hidden = false;
        msg.textContent = result.data.message || (result.ok ? 'OK' : 'Error');
        msg.dataset.state = result.ok ? 'ok' : 'error';
      }
      if (result.data.resolved) resolved = Object.assign(resolved, result.data.resolved);
      if (btn) btn.disabled = false;
    });

    form.querySelectorAll('[data-vb-form-action]').forEach(function (actionBtn) {
      actionBtn.addEventListener('click', async function () {
        if (!endpoints.action) return;
        actionBtn.disabled = true;
        var payload = await collectPayload();
        var result = await api(endpoints.action, {
          action_id: actionBtn.getAttribute('data-vb-form-action'),
          payload: payload,
          page_path: window.location.pathname,
        });
        if (result.data.resolved) resolved = Object.assign(resolved, result.data.resolved);
        if (msg) {
          msg.hidden = false;
          msg.textContent = result.data.message || (result.ok ? 'OK' : 'Blocked');
          msg.dataset.state = result.ok ? 'ok' : 'blocked';
        }
        actionBtn.disabled = false;
      });
    });
  }

  async function hydrateMount(mount) {
    var formId = mount.getAttribute('data-voodbuilder-form-mount');
    if (!formId) return;

    // Skip GrapesJS editor canvas: avoid fighting the component tree.
    if (mount.closest('.gjs-frame, .gjs-cv-canvas, [data-voodbuilder-editor]')) {
      return;
    }

    var root = mount.closest('[data-voodbuilder-managed-form]') || mount;
    var schemaUrl = (root.getAttribute('data-voodbuilder-form-action') || '').replace(/\/submit$/, '') ||
      ('/forms/' + formId);

    var schemaRes = await fetch(schemaUrl, {
      headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      credentials: 'same-origin',
    });
    if (!schemaRes.ok) {
      if (!mount.querySelector('form')) mount.textContent = 'Form unavailable';
      return;
    }
    var envelope = await schemaRes.json();
    var schema = envelope.schema || {};
    var endpoints = envelope.endpoints || {};
    if (!endpoints.action && endpoints.submit) {
      endpoints.action = String(endpoints.submit).replace(/\/submit$/, '/action');
    }

    var form = mount.querySelector('form.vb-form');
    var needsRebuild = !form || !form.querySelector('.vb-form-field');
    if (needsRebuild) {
      form = buildFormFromSchema(schema, endpoints);
      mount.innerHTML = '';
      mount.appendChild(form);
    }

    wireForm(form, schema, endpoints);
    wireNavigation(form);
  }

  function wireNavigation(form) {
    var nav = form.getAttribute('data-vb-form-nav') || 'none';
    if (nav === 'tabs') {
      var tabs = form.querySelectorAll('[data-vb-form-tab]');
      tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
          var id = tab.getAttribute('data-vb-form-tab');
          tabs.forEach(function (t) { t.classList.toggle('is-active', t === tab); });
          form.querySelectorAll('[data-vb-form-panel]').forEach(function (panel) {
            panel.hidden = panel.getAttribute('data-vb-form-panel') !== id;
          });
        });
      });
      return;
    }

    if (nav !== 'steps') return;

    var panels = Array.prototype.slice.call(form.querySelectorAll('[data-vb-form-panel]'))
      .filter(function (p) { return p.getAttribute('data-vb-form-panel') !== '__default__'; });
    if (panels.length < 2) return;

    var idx = 0;
    var prev = form.querySelector('[data-vb-form-prev]');
    var next = form.querySelector('[data-vb-form-next]');
    var submit = form.querySelector('.vb-form-submit');
    var labels = form.querySelectorAll('[data-vb-form-step-label]');

    function show(i) {
      idx = i;
      panels.forEach(function (panel, n) { panel.hidden = n !== idx; });
      labels.forEach(function (label, n) { label.classList.toggle('is-active', n === idx); });
      if (prev) prev.hidden = idx === 0;
      if (next) next.hidden = idx >= panels.length - 1;
      if (submit) submit.hidden = idx < panels.length - 1;
    }

    if (prev) prev.addEventListener('click', function () { show(Math.max(0, idx - 1)); });
    if (next) next.addEventListener('click', function () { show(Math.min(panels.length - 1, idx + 1)); });
    show(0);
  }

  function boot() {
    document.querySelectorAll('[data-voodbuilder-form-mount]').forEach(function (mount) {
      if (!mount.getAttribute('data-voodbuilder-form-mount')) return;
      hydrateMount(mount).catch(function (err) {
        console.error('[voodbuilder-forms]', err);
      });
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }

  window.VoodbuilderFormsRuntime = { boot: boot };
})(window, document);
