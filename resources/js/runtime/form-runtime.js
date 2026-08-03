/**
 * Public form runtime — wire managed forms (lookup / checks / AJAX submit).
 *
 * If the mount already contains a rendered <form class="vforms-form"> (from PHP
 * FormRenderer), enhance it. Otherwise rebuild from the schema API.
 */
(function (window, document) {
  'use strict';

  function csrfToken() {
    var el = document.querySelector('meta[name="csrf-token"]');
    return el ? el.getAttribute('content') : '';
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
    } else if (type === 'file') {
      el = document.createElement('input');
      el.type = 'file';
    } else if (type === 'verify') {
      el = document.createElement('input');
      el.type = 'text';
      el.autocomplete = 'off';
    } else if (type === 'datetime') {
      el = document.createElement('input');
      el.type = 'datetime-local';
    } else if (type === 'date') {
      el = document.createElement('input');
      el.type = 'date';
    } else {
      el = document.createElement('input');
      el.type = type === 'search' ? 'search' : (type || 'text');
    }
    el.name = field.name;
    el.id = 'vforms-form-' + field.name;
    if (field.placeholder && type !== 'select' && type !== 'checkbox' && type !== 'file') el.placeholder = field.placeholder;
    if (field.required) el.required = true;
    el.className = 'vforms-form-control';
    return el;
  }

  function widthAttr(width) {
    switch (width) {
      case 'half': return 'half';
      case 'third': return 'third';
      case 'two_thirds': return 'two_thirds';
      default: return 'full';
    }
  }

  function buildFieldEl(field) {
    var type = field.type || 'text';
    var wrap = document.createElement('div');
    wrap.className = 'vforms-form-field vforms-form-field--' + widthAttr(field.width || 'full');
    wrap.setAttribute('data-vforms-field', field.name);
    wrap.setAttribute('data-vforms-field-type', type);
    if (field.step) wrap.setAttribute('data-vforms-field-step', field.step);
    if (field.data_source) wrap.setAttribute('data-vforms-data-source', field.data_source);
    if (field.data_source_mode) wrap.setAttribute('data-vforms-data-source-mode', field.data_source_mode);
    if (field.visibility) {
      wrap.setAttribute('data-vforms-visibility-mode', (field.visibility.mode || 'always'));
      wrap.setAttribute('data-vforms-visibility', JSON.stringify(field.visibility));
    }

    if (type === 'heading') {
      var h = document.createElement('h3');
      h.className = 'vforms-form-heading';
      h.textContent = field.label || field.name;
      wrap.appendChild(h);
      return wrap;
    }

    if (type === 'html') {
      var html = document.createElement('div');
      html.className = 'vforms-form-html';
      html.textContent = field.default || field.help || '';
      wrap.appendChild(html);
      return wrap;
    }

    if (type !== 'checkbox' && type !== 'hidden') {
      var label = document.createElement('label');
      label.htmlFor = 'vforms-form-' + field.name;
      label.className = 'vforms-form-label';
      label.textContent = field.label || field.name;
      if (field.required) {
        var star = document.createElement('span');
        star.className = 'vforms-form-req';
        star.textContent = ' *';
        label.appendChild(star);
      }
      wrap.appendChild(label);
    }

    var input = buildInput(field);
    input.className = 'vforms-form-control';
    if (type === 'checkbox') {
      var cbLabel = document.createElement('label');
      cbLabel.className = 'vforms-form-check';
      cbLabel.appendChild(input);
      cbLabel.appendChild(document.createTextNode(' ' + (field.label || field.name)));
      wrap.appendChild(cbLabel);
    } else if (type === 'verify') {
      var row = document.createElement('div');
      row.className = 'vforms-form-verify';
      row.appendChild(input);
      var vbtn = document.createElement('button');
      vbtn.type = 'button';
      vbtn.className = 'vforms-form-btn vforms-form-btn--ghost';
      vbtn.setAttribute('data-vforms-verify-field', field.name);
      vbtn.setAttribute('data-vforms-verify-run-checks', field.verify_run_checks === false ? '0' : '1');
      vbtn.textContent = field.verify_label || 'Check';
      row.appendChild(vbtn);
      wrap.appendChild(row);
      var status = document.createElement('p');
      status.className = 'vforms-form-verify-status';
      status.setAttribute('data-vforms-verify-status', field.name);
      status.hidden = true;
      wrap.appendChild(status);
    } else if (type === 'radio') {
      var radios = document.createElement('div');
      radios.className = 'vforms-form-radios';
      radios.setAttribute('role', 'radiogroup');
      (field.options || []).forEach(function (opt, i) {
        if (!opt || typeof opt !== 'object') return;
        var rl = document.createElement('label');
        rl.className = 'vforms-form-check';
        var ri = document.createElement('input');
        ri.type = 'radio';
        ri.name = field.name;
        ri.value = opt.value;
        ri.id = 'vforms-form-' + field.name + '-' + i;
        ri.className = 'vforms-form-control';
        if (field.required) ri.required = true;
        rl.appendChild(ri);
        rl.appendChild(document.createTextNode(' ' + (opt.label || opt.value)));
        radios.appendChild(rl);
      });
      wrap.appendChild(radios);
    } else {
      wrap.appendChild(input);
    }

    if (field.help && type !== 'html') {
      var help = document.createElement('p');
      help.className = 'vforms-form-help';
      help.textContent = field.help;
      wrap.appendChild(help);
    }

    return wrap;
  }

  function appendFields(container, fields) {
    (fields || []).forEach(function (field) {
      if (!field || !field.name) return;
      container.appendChild(buildFieldEl(field));
    });
  }

  function buildFormFromSchema(schema, endpoints) {
    var settings = schema.settings || {};
    var navigation = settings.navigation || 'none';
    var steps = Array.isArray(schema.steps) ? schema.steps : [];
    var actions = Array.isArray(schema.actions) ? schema.actions : [];
    var fields = Array.isArray(schema.fields) ? schema.fields : [];
    var useNav = (navigation === 'steps' || navigation === 'tabs') && steps.length > 0;

    var form = document.createElement('form');
    form.className = 'vforms-form vforms-editor-form';
    form.method = 'post';
    form.action = endpoints.submit || '#';
    form.noValidate = true;
    form.setAttribute('data-vforms-form-nav', useNav ? navigation : 'none');

    if (settings.intro_text) {
      var intro = document.createElement('div');
      intro.className = 'vforms-form-intro';
      intro.textContent = settings.intro_text;
      form.appendChild(intro);
    }

    if (useNav) {
      if (navigation === 'tabs') {
        var tablist = document.createElement('div');
        tablist.className = 'vforms-form-tabs';
        tablist.setAttribute('role', 'tablist');
        steps.forEach(function (step, i) {
          if (!step || !step.id) return;
          var tab = document.createElement('button');
          tab.type = 'button';
          tab.className = 'vforms-form-tab' + (i === 0 ? ' is-active' : '');
          tab.setAttribute('role', 'tab');
          tab.setAttribute('data-vforms-form-tab', step.id);
          tab.textContent = step.label || step.id;
          tablist.appendChild(tab);
        });
        form.appendChild(tablist);
      } else {
        var ol = document.createElement('ol');
        ol.className = 'vforms-form-steps';
        steps.forEach(function (step, i) {
          if (!step || !step.id) return;
          var li = document.createElement('li');
          li.className = 'vforms-form-step' + (i === 0 ? ' is-active' : '');
          li.setAttribute('data-vforms-form-step-label', step.id);
          var idx = document.createElement('span');
          idx.className = 'vforms-form-step__index';
          idx.textContent = String(i + 1);
          li.appendChild(idx);
          li.appendChild(document.createTextNode(' ' + (step.label || step.id)));
          ol.appendChild(li);
        });
        form.appendChild(ol);
      }

      steps.forEach(function (step, i) {
        if (!step || !step.id) return;
        var panel = document.createElement('div');
        panel.className = 'vforms-form-panel vforms-form-grid';
        panel.setAttribute('data-vforms-form-panel', step.id);
        if (i !== 0) panel.hidden = true;
        if (step.description) {
          var desc = document.createElement('div');
          desc.className = 'vforms-form-panel__desc';
          desc.textContent = step.description;
          panel.appendChild(desc);
        }
        appendFields(panel, fields.filter(function (f) {
          return f && String(f.step || '') === String(step.id);
        }));
        form.appendChild(panel);
      });

      var orphans = fields.filter(function (f) {
        return f && f.name && !f.step;
      });
      if (orphans.length) {
        var orphanPanel = document.createElement('div');
        orphanPanel.className = 'vforms-form-panel vforms-form-grid';
        orphanPanel.setAttribute('data-vforms-form-panel', '__default__');
        appendFields(orphanPanel, orphans);
        form.appendChild(orphanPanel);
      }
    } else {
      var grid = document.createElement('div');
      grid.className = 'vforms-form-grid';
      appendFields(grid, fields);
      form.appendChild(grid);
    }

    if (settings.honeypot !== false) {
      var hp = document.createElement('input');
      hp.type = 'text';
      hp.name = settings.honeypot_field || '_gotcha';
      hp.tabIndex = -1;
      hp.autocomplete = 'off';
      hp.setAttribute('aria-hidden', 'true');
      hp.className = 'vforms-form-honeypot';
      form.appendChild(hp);
    }

    var msg = document.createElement('div');
    msg.className = 'vforms-form-message';
    msg.hidden = true;
    msg.setAttribute('data-vforms-form-message', '');
    form.appendChild(msg);

    var actionsWrap = document.createElement('div');
    actionsWrap.className = 'vforms-form-actions';

    actions.forEach(function (action) {
      if (!action || !action.id) return;
      var ab = document.createElement('button');
      ab.type = 'button';
      ab.className = 'vforms-form-btn vforms-form-btn--ghost';
      ab.setAttribute('data-vforms-form-action', action.id);
      ab.textContent = action.label || action.id;
      actionsWrap.appendChild(ab);
    });

    var multiStep = useNav && navigation === 'steps' && steps.length > 1;
    if (multiStep) {
      var prev = document.createElement('button');
      prev.type = 'button';
      prev.className = 'vforms-form-btn vforms-form-btn--ghost';
      prev.setAttribute('data-vforms-form-prev', '');
      prev.hidden = true;
      prev.textContent = 'Back';
      actionsWrap.appendChild(prev);

      var next = document.createElement('button');
      next.type = 'button';
      next.className = 'vforms-form-btn vforms-form-btn--primary';
      next.setAttribute('data-vforms-form-next', '');
      next.textContent = 'Continue';
      actionsWrap.appendChild(next);
    }

    var btn = document.createElement('button');
    btn.type = 'submit';
    btn.className = 'vforms-form-btn vforms-form-btn--primary vforms-form-submit';
    btn.textContent = settings.submit_label || 'Submit';
    if (multiStep) btn.hidden = true;
    actionsWrap.appendChild(btn);
    form.appendChild(actionsWrap);

    if (settings.outro_text) {
      var outro = document.createElement('div');
      outro.className = 'vforms-form-outro';
      outro.textContent = settings.outro_text;
      form.appendChild(outro);
    }

    return form;
  }

  function formHasRenderableFields(form) {
    return !!(form && (
      form.querySelector('.vforms-form-field') ||
      form.querySelector('[data-vforms-field]')
    ));
  }

  function schemaWantsNavigation(schema) {
    var settings = schema.settings || {};
    var navigation = settings.navigation || 'none';
    var steps = Array.isArray(schema.steps) ? schema.steps : [];
    return (navigation === 'steps' || navigation === 'tabs') && steps.length > 0;
  }

  function formHasNavigation(form) {
    return !!(form && form.querySelector('[data-vforms-form-panel], [data-vforms-form-tab], [data-vforms-form-step-label]'));
  }

  function shouldRebuildForm(form, schema) {
    // Never destroy a good server-rendered stepped/tabs form (avoids flash → flat).
    if (form && formHasNavigation(form) && formHasRenderableFields(form)) {
      return false;
    }
    if (!form) return true;
    if (!formHasRenderableFields(form)) return true;
    // Stale baked HTML: schema is stepped/tabs but markup is a flat single page.
    if (schemaWantsNavigation(schema) && !formHasNavigation(form)) return true;
    return false;
  }

  var SCOPED_CSS = '<style data-vforms-css>.vforms-form{display:block;width:100%;box-sizing:border-box;color:#0f172a;font-size:14px;line-height:1.45}.vforms-form *,.vforms-form *::before,.vforms-form *::after{box-sizing:border-box}.vforms-form-grid{display:flex;flex-wrap:wrap;gap:1rem;margin:0}.vforms-form-field{width:100%;min-width:0}.vforms-form-field--half{width:calc(50% - .5rem)}.vforms-form-field--third{width:calc(33.333% - .67rem)}.vforms-form-field--two_thirds{width:calc(66.666% - .34rem)}@media (max-width:720px){.vforms-form-field--half,.vforms-form-field--third,.vforms-form-field--two_thirds{width:100%}}.vforms-form-label{display:block;margin:0 0 .35rem;font-weight:600}.vforms-form-req{color:#ef4444}.vforms-form-control{display:block;width:100%;border:1px solid #cbd5e1;border-radius:.5rem;background:#fff;padding:.55rem .75rem;font:inherit;color:inherit}.vforms-form-help,.vforms-form-panel__desc{margin:.35rem 0 0;font-size:12px;color:#64748b}.vforms-form-intro,.vforms-form-outro{margin:0 0 1rem;color:#475569}.vforms-form-actions{display:flex;flex-wrap:wrap;gap:.75rem;margin-top:1.25rem;align-items:center}.vforms-form-btn{appearance:none;border:0;border-radius:.5rem;padding:.6rem 1.1rem;font:inherit;font-weight:600;cursor:pointer}.vforms-form-btn--primary{background:#0284c7;color:#fff}.vforms-form-btn--ghost{background:#e2e8f0;color:#0f172a}.vforms-form-message{margin-top:.75rem;font-size:13px}.vforms-form-message[data-state="ok"]{color:#15803d}.vforms-form-message[data-state="error"],.vforms-form-message[data-state="blocked"]{color:#b91c1c}.vforms-form-honeypot{position:absolute!important;left:-9999px!important}.vforms-form-tabs{display:flex;flex-wrap:wrap;gap:.5rem;margin:0 0 1rem}.vforms-form-tab{appearance:none;border:1px solid #cbd5e1;background:#fff;border-radius:999px;padding:.4rem .9rem;cursor:pointer;font:inherit}.vforms-form-tab.is-active{background:#0284c7;border-color:#0284c7;color:#fff}.vforms-form-steps{display:flex;flex-wrap:wrap;gap:.75rem;list-style:none;margin:0 0 1rem;padding:0}.vforms-form-step{display:flex;align-items:center;gap:.4rem;color:#64748b;font-size:13px}.vforms-form-step.is-active{color:#0284c7;font-weight:600}.vforms-form-step__index{display:inline-flex;width:1.4rem;height:1.4rem;align-items:center;justify-content:center;border-radius:999px;background:#e2e8f0;font-size:12px}.vforms-form-step.is-active .vforms-form-step__index{background:#0284c7;color:#fff}.vforms-form-check{display:inline-flex;align-items:center;gap:.5rem}</style>';

  function wireForm(form, schema, endpoints) {
    var resolved = {};
    var msg = form.querySelector('[data-vforms-form-message]') || form.querySelector('.vforms-form-message');
    var btn = form.querySelector('button[type="submit"]');

    function fieldValue(name) {
      var els = form.elements[name];
      if (!els) return '';
      if (els.length && els[0] && els[0].type === 'radio') {
        for (var i = 0; i < els.length; i++) {
          if (els[i].checked) return els[i].value;
        }
        return '';
      }
      if (els.type === 'checkbox') return !!els.checked;
      return els.value;
    }

    async function collectPayload() {
      var payload = {};
      (schema.fields || []).forEach(function (field) {
        if (!field || !field.name) return;
        if (field.type === 'heading' || field.type === 'html') return;
        payload[field.name] = fieldValue(field.name);
      });
      return payload;
    }

    function evalVisibilityRule(rule, payload) {
      if (!rule || !rule.field) return true;
      var actual = payload[rule.field];
      var expected = rule.value;
      var op = String(rule.operator || 'eq').toLowerCase();
      if (op === 'is_empty') return !actual && actual !== 0;
      if (op === 'is_not_empty') return !!(actual || actual === 0);
      var left = String(actual == null ? '' : actual);
      var right = String(expected == null ? '' : expected);
      if (op === 'eq' || op === '=' || op === 'equals') return left === right;
      if (op === 'neq' || op === '!=') return left !== right;
      if (op === 'contains') return left.toLowerCase().indexOf(right.toLowerCase()) !== -1;
      return left === right;
    }

    function applyVisibility(payload) {
      (schema.fields || []).forEach(function (field) {
        if (!field || !field.name) return;
        var wrap = form.querySelector('[data-vforms-field="' + field.name + '"]');
        if (!wrap) return;
        var vis = field.visibility || {};
        var mode = vis.mode || wrap.getAttribute('data-vforms-visibility-mode') || 'always';
        if (mode === 'always' || !mode) {
          wrap.classList.remove('is-hidden');
          return;
        }
        var rules = Array.isArray(vis.rules) ? vis.rules : [];
        if (!rules.length) {
          try {
            var raw = wrap.getAttribute('data-vforms-visibility');
            var parsed = raw ? JSON.parse(raw) : null;
            if (parsed && Array.isArray(parsed.rules)) rules = parsed.rules;
          } catch (e) {}
        }
        var logic = (vis.logic || 'and') === 'or' ? 'or' : 'and';
        var results = rules.map(function (r) { return evalVisibilityRule(r, payload); });
        var matched = results.length === 0 ? true : (logic === 'or'
          ? results.some(Boolean)
          : results.every(Boolean));
        var visible = mode === 'when' ? matched : (mode === 'unless' ? !matched : true);
        wrap.classList.toggle('is-hidden', !visible);
      });
    }

    async function runChecks(changedField) {
      if (!endpoints.check) return;
      var payload = await collectPayload();
      applyVisibility(payload);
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

    collectPayload().then(applyVisibility);

    form.addEventListener('change', function () {
      collectPayload().then(applyVisibility);
    });
    form.addEventListener('input', function () {
      collectPayload().then(applyVisibility);
    });

    (schema.fields || []).forEach(function (field) {
      var mode = field.data_source_mode;
      if ((!mode || !field.data_source) && field.type !== 'verify') return;
      var input = form.elements[field.name];
      if (!input || input.tagName === 'BUTTON') return;
      // Skip auto-lookup for verify fields — user presses the button.
      if (field.type === 'verify') return;
      if (!mode || !field.data_source) return;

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

    form.querySelectorAll('[data-vforms-verify-field]').forEach(function (vbtn) {
      vbtn.addEventListener('click', async function () {
        var fieldName = vbtn.getAttribute('data-vforms-verify-field');
        if (!fieldName) return;
        var verifyUrl = endpoints.verify || (endpoints.lookup ? String(endpoints.lookup).replace(/\/lookup$/, '/verify') : null);
        if (!verifyUrl) return;
        var input = form.elements[fieldName];
        var status = form.querySelector('[data-vforms-verify-status="' + fieldName + '"]');
        vbtn.disabled = true;
        var payload = await collectPayload();
        var result = await api(verifyUrl, {
          field: fieldName,
          value: input ? input.value : '',
          payload: payload,
          run_checks: vbtn.getAttribute('data-vforms-verify-run-checks') !== '0',
          page_path: window.location.pathname,
        });
        if (result.data.resolved) resolved = Object.assign(resolved, result.data.resolved);
        if (status) {
          status.hidden = false;
          status.textContent = result.data.message || (result.ok ? 'OK' : 'Error');
          status.dataset.state = result.ok ? 'ok' : 'error';
        }
        if (msg && result.data.blocked) {
          msg.hidden = false;
          msg.textContent = result.data.message || 'Blocked';
          msg.dataset.state = 'blocked';
        }
        vbtn.disabled = false;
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

    form.querySelectorAll('[data-vforms-form-action]').forEach(function (actionBtn) {
      actionBtn.addEventListener('click', async function () {
        if (!endpoints.action) return;
        actionBtn.disabled = true;
        var payload = await collectPayload();
        var result = await api(endpoints.action, {
          action_id: actionBtn.getAttribute('data-vforms-form-action'),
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

  function attr(el, name, legacy) {
    return el.getAttribute(name) || (legacy ? el.getAttribute(legacy) : null);
  }

  async function hydrateMount(mount) {
    var formId = attr(mount, 'data-vforms-form-mount', 'data-voodbuilder-form-mount');
    if (!formId) return;

    // Skip page-editor canvas: avoid fighting the component tree.
    if (mount.closest('.gjs-frame, .gjs-cv-canvas, [data-voodbuilder-editor], [data-vforms-editor]')) {
      return;
    }

    var root = mount.closest('[data-vforms-managed-form], [data-voodbuilder-managed-form]') || mount;
    var schemaUrl = (attr(root, 'data-vforms-form-action', 'data-voodbuilder-form-action') || '').replace(/\/submit$/, '') ||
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
    if (!endpoints.verify && endpoints.submit) {
      endpoints.verify = String(endpoints.submit).replace(/\/submit$/, '/verify');
    }
    if (!endpoints.upload && endpoints.submit) {
      endpoints.upload = String(endpoints.submit).replace(/\/submit$/, '/upload');
    }

    var form = mount.querySelector('form.vforms-form');
    if (shouldRebuildForm(form, schema)) {
      var existingCss = mount.querySelector('style[data-vforms-css]');
      form = buildFormFromSchema(schema, endpoints);
      mount.innerHTML = '';
      if (existingCss) {
        mount.appendChild(existingCss);
      } else {
        mount.insertAdjacentHTML('afterbegin', SCOPED_CSS);
      }
      mount.appendChild(form);
    } else if (form && schemaWantsNavigation(schema)) {
      form.setAttribute('data-vforms-form-nav', (schema.settings && schema.settings.navigation) || 'steps');
    }

    wireForm(form, schema, endpoints);
    wireNavigation(form);
  }

  function wireNavigation(form) {
    var nav = form.getAttribute('data-vforms-form-nav') || 'none';
    if (nav === 'tabs') {
      var tabs = form.querySelectorAll('[data-vforms-form-tab]');
      tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
          var id = tab.getAttribute('data-vforms-form-tab');
          tabs.forEach(function (t) { t.classList.toggle('is-active', t === tab); });
          form.querySelectorAll('[data-vforms-form-panel]').forEach(function (panel) {
            panel.hidden = panel.getAttribute('data-vforms-form-panel') !== id;
          });
        });
      });
      return;
    }

    if (nav !== 'steps') return;

    var panels = Array.prototype.slice.call(form.querySelectorAll('[data-vforms-form-panel]'))
      .filter(function (p) { return p.getAttribute('data-vforms-form-panel') !== '__default__'; });
    if (panels.length < 2) return;

    var idx = 0;
    var prev = form.querySelector('[data-vforms-form-prev]');
    var next = form.querySelector('[data-vforms-form-next]');
    var submit = form.querySelector('.vforms-form-submit');
    var labels = form.querySelectorAll('[data-vforms-form-step-label]');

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
    document.querySelectorAll('[data-vforms-form-mount], [data-voodbuilder-form-mount]').forEach(function (mount) {
      if (!attr(mount, 'data-vforms-form-mount', 'data-voodbuilder-form-mount')) return;
      hydrateMount(mount).catch(function (err) {
        console.error('[vforms]', err);
      });
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }

  window.VformsRuntime = { boot: boot };
})(window, document);
