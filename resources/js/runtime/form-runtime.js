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

  function wantsTypeahead(field) {
    return !!(field && (field.type === 'search' || field.data_source_mode === 'search'));
  }

  function buildTags(field) {
    var root = document.createElement('div');
    root.className = 'vforms-tags';
    root.setAttribute('data-vforms-tags', field.name);

    var chips = document.createElement('div');
    chips.className = 'vforms-tags__chips';
    chips.setAttribute('data-vforms-tags-chips', '');

    var picker = document.createElement('select');
    picker.className = 'vforms-form-control';
    picker.id = 'vforms-form-' + field.name;
    picker.setAttribute('data-vforms-tags-picker', '');
    if (field.required) picker.required = true;
    var empty = document.createElement('option');
    empty.value = '';
    empty.textContent = field.placeholder || 'Add…';
    picker.appendChild(empty);
    (field.options || []).forEach(function (opt) {
      if (!opt || typeof opt !== 'object') return;
      var o = document.createElement('option');
      o.value = opt.value == null ? '' : String(opt.value);
      o.textContent = opt.label || opt.value;
      picker.appendChild(o);
    });

    var values = document.createElement('div');
    values.className = 'vforms-tags__values';
    values.setAttribute('data-vforms-tags-values', '');

    root.appendChild(chips);
    root.appendChild(picker);
    root.appendChild(values);
    return root;
  }

  function buildTypeahead(field) {
    var root = document.createElement('div');
    root.className = 'vforms-typeahead';
    root.setAttribute('data-vforms-typeahead', field.name);

    var listId = 'vforms-form-' + field.name + '-list';
    var query = document.createElement('input');
    query.type = 'search';
    query.id = 'vforms-form-' + field.name;
    query.className = 'vforms-form-control';
    query.autocomplete = 'off';
    query.spellcheck = false;
    query.setAttribute('role', 'combobox');
    query.setAttribute('aria-autocomplete', 'list');
    query.setAttribute('aria-expanded', 'false');
    query.setAttribute('aria-controls', listId);
    query.setAttribute('data-vforms-typeahead-query', '');
    if (field.placeholder) query.placeholder = field.placeholder;
    if (field.required) query.required = true;

    var hidden = document.createElement('input');
    hidden.type = 'hidden';
    hidden.name = field.name;
    hidden.setAttribute('data-vforms-typeahead-value', '');

    var list = document.createElement('ul');
    list.id = listId;
    list.className = 'vforms-typeahead__list';
    list.setAttribute('role', 'listbox');
    list.hidden = true;

    root.appendChild(query);
    root.appendChild(hidden);
    root.appendChild(list);
    return root;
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
    } else if (type === 'tags') {
      wrap.appendChild(buildTags(field));
    } else if (wantsTypeahead(field)) {
      wrap.appendChild(buildTypeahead(field));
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

    if (type !== 'heading' && type !== 'html' && type !== 'hidden' && type !== 'verify') {
      var err = document.createElement('p');
      err.className = 'vforms-form-field-error';
      err.setAttribute('data-vforms-field-error', field.name);
      err.hidden = true;
      wrap.appendChild(err);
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
        panel.className = 'vforms-form-panel';
        panel.setAttribute('data-vforms-form-panel', step.id);
        if (i !== 0) panel.hidden = true;
        if (step.description) {
          var desc = document.createElement('div');
          desc.className = 'vforms-form-panel__desc';
          desc.textContent = step.description;
          panel.appendChild(desc);
        }
        var stepGrid = document.createElement('div');
        stepGrid.className = 'vforms-form-grid';
        appendFields(stepGrid, fields.filter(function (f) {
          return f && String(f.step || '') === String(step.id);
        }));
        panel.appendChild(stepGrid);
        form.appendChild(panel);
      });

      var orphans = fields.filter(function (f) {
        return f && f.name && !f.step;
      });
      if (orphans.length) {
        var orphanPanel = document.createElement('div');
        orphanPanel.className = 'vforms-form-panel';
        orphanPanel.setAttribute('data-vforms-form-panel', '__default__');
        var orphanGrid = document.createElement('div');
        orphanGrid.className = 'vforms-form-grid';
        appendFields(orphanGrid, orphans);
        orphanPanel.appendChild(orphanGrid);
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

  function schemaFieldMarkupStale(form, schema) {
    var fields = schema.fields || [];
    for (var i = 0; i < fields.length; i++) {
      var field = fields[i];
      if (!field || !field.name || field.type === 'heading' || field.type === 'html') continue;
      var wrap = form.querySelector('[data-vforms-field="' + field.name + '"]');
      if (!wrap) return true;
      var domType = wrap.getAttribute('data-vforms-field-type') || '';
      if (domType !== String(field.type || 'text')) return true;
      if (wantsTypeahead(field) && !wrap.querySelector('[data-vforms-typeahead]')) return true;
      if (field.type === 'select' && !wrap.querySelector('select')) return true;
      if (field.type === 'tags' && !wrap.querySelector('[data-vforms-tags]')) return true;
    }
    return false;
  }

  function shouldRebuildForm(form, schema) {
    if (!form) return true;
    if (!formHasRenderableFields(form)) return true;
    // Old markup put step description inside the flex grid (beside fields).
    if (form.querySelector('.vforms-form-panel.vforms-form-grid')) return true;
    if (schemaFieldMarkupStale(form, schema)) return true;
    // Never destroy a good server-rendered stepped/tabs form (avoids flash → flat).
    if (formHasNavigation(form) && formHasRenderableFields(form)) {
      return false;
    }
    // Stale baked HTML: schema is stepped/tabs but markup is a flat single page.
    if (schemaWantsNavigation(schema) && !formHasNavigation(form)) return true;
    return false;
  }

  var SCOPED_CSS = '<style data-vforms-css>.vforms-form{display:block;width:100%;box-sizing:border-box;color:#0f172a;font-size:14px;line-height:1.45}.vforms-form *,.vforms-form *::before,.vforms-form *::after{box-sizing:border-box}.vforms-form-grid{display:flex;flex-wrap:wrap;gap:1rem;margin:0}.vforms-form-field{width:100%;min-width:0;display:flex;flex-direction:column;align-items:stretch}.vforms-form-field--half{width:calc(50% - .5rem)}.vforms-form-field--third{width:calc(33.333% - .67rem)}.vforms-form-field--two_thirds{width:calc(66.666% - .34rem)}@media (max-width:720px){.vforms-form-field--half,.vforms-form-field--third,.vforms-form-field--two_thirds{width:100%}}.vforms-form-label{display:block;width:100%;margin:0 0 .35rem;font-weight:600}.vforms-form-req{color:#ef4444}.vforms-form-control{display:block;width:100%;border:1px solid #cbd5e1;border-radius:.5rem;background:#fff;padding:.55rem .75rem;font:inherit;color:inherit}.vforms-form-help,.vforms-form-panel__desc,.vforms-form-verify-status,.vforms-form-field-error{display:block;width:100%;margin:.35rem 0 0;font-size:12px;color:#64748b}.vforms-form-verify-status[data-state="ok"]{color:#15803d}.vforms-form-verify-status[data-state="error"],.vforms-form-field-error{color:#b91c1c}.vforms-form-panel{display:block;width:100%}.vforms-form-panel__desc{margin:0 0 1rem}.vforms-form-intro,.vforms-form-outro{margin:0 0 1rem;color:#475569}.vforms-form-actions{display:flex;flex-wrap:wrap;gap:.75rem;margin-top:1.25rem;align-items:center}.vforms-form-btn{appearance:none;border:0;border-radius:.5rem;padding:.6rem 1.1rem;font:inherit;font-weight:600;cursor:pointer}.vforms-form-btn:disabled{opacity:.45;cursor:not-allowed}.vforms-form-btn--primary{background:#0284c7;color:#fff}.vforms-form-btn--ghost{background:#e2e8f0;color:#0f172a}.vforms-form-message{margin-top:.75rem;font-size:13px}.vforms-form-message[data-state="ok"]{color:#15803d}.vforms-form-message[data-state="error"],.vforms-form-message[data-state="blocked"]{color:#b91c1c}.vforms-form-honeypot{position:absolute!important;left:-9999px!important}.vforms-form-tabs{display:flex;flex-wrap:wrap;gap:.5rem;margin:0 0 1rem}.vforms-form-tab{appearance:none;border:1px solid #cbd5e1;background:#fff;border-radius:999px;padding:.4rem .9rem;cursor:pointer;font:inherit}.vforms-form-tab.is-active{background:#0284c7;border-color:#0284c7;color:#fff}.vforms-form-steps{display:flex;flex-wrap:wrap;gap:.75rem;list-style:none;margin:0 0 1rem;padding:0}.vforms-form-step{display:flex;align-items:center;gap:.4rem;color:#64748b;font-size:13px}.vforms-form-step.is-active{color:#0284c7;font-weight:600}.vforms-form-step__index{display:inline-flex;width:1.4rem;height:1.4rem;align-items:center;justify-content:center;border-radius:999px;background:#e2e8f0;font-size:12px}.vforms-form-step.is-active .vforms-form-step__index{background:#0284c7;color:#fff}.vforms-form-check{display:inline-flex;align-items:center;gap:.5rem}.vforms-tags{display:flex;flex-direction:column;gap:.5rem;width:100%}.vforms-tags__chips{display:flex;flex-wrap:wrap;gap:.35rem}.vforms-tags__chip{display:inline-flex;align-items:center;gap:.35rem;padding:.25rem .55rem;border-radius:.4rem;background:#e0f2fe;color:#0c4a6e;font-size:13px}.vforms-tags__chip-remove{appearance:none;border:0;background:transparent;color:inherit;cursor:pointer;font:inherit;line-height:1;padding:0}.vforms-tags__values{display:none}.vforms-typeahead{position:relative}.vforms-typeahead__list{position:absolute;z-index:40;left:0;right:0;top:calc(100% + .25rem);margin:0;padding:.25rem;list-style:none;max-height:16rem;overflow:auto;border:1px solid #cbd5e1;border-radius:.5rem;background:#fff;box-shadow:0 10px 25px rgba(15,23,42,.12)}.vforms-typeahead__option{display:block;width:100%;text-align:left;border:0;background:transparent;border-radius:.35rem;padding:.45rem .6rem;font:inherit;color:inherit;cursor:pointer}.vforms-typeahead__option:hover,.vforms-typeahead__option.is-active{background:#e0f2fe;color:#0c4a6e}.vforms-typeahead__empty{padding:.55rem .6rem;color:#64748b;font-size:12px}</style>';

  function wireForm(form, schema, endpoints, lookupMeta) {
    var resolved = {};
    var msg = form.querySelector('[data-vforms-form-message]') || form.querySelector('.vforms-form-message');
    var btn = form.querySelector('button[type="submit"]');
    lookupMeta = lookupMeta || {};
    var defaultMinQuery = typeof lookupMeta.min_query_length === 'number' ? lookupMeta.min_query_length : 2;
    var defaultMaxLimit = typeof lookupMeta.max_limit === 'number' ? lookupMeta.max_limit : 25;

    function fieldValue(name) {
      var tagsRoot = form.querySelector('[data-vforms-tags="' + name + '"]');
      if (tagsRoot) {
        return Array.prototype.map.call(
          tagsRoot.querySelectorAll('[data-vforms-tags-value]'),
          function (el) { return el.value; }
        );
      }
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

    function setProgressionBlocked(blocked) {
      form.dataset.vformsBlocked = blocked ? '1' : '0';
      var nextBtn = form.querySelector('[data-vforms-form-next]');
      if (nextBtn) nextBtn.disabled = !!blocked;
      if (btn) btn.disabled = !!blocked;
    }

    function fieldErrorEl(name) {
      return form.querySelector('[data-vforms-verify-status="' + name + '"]')
        || form.querySelector('[data-vforms-field-error="' + name + '"]');
    }

    function setFieldError(name, message, state) {
      var el = fieldErrorEl(name);
      if (!el) {
        var wrap = form.querySelector('[data-vforms-field="' + name + '"]');
        if (!wrap) return;
        el = document.createElement('p');
        el.className = 'vforms-form-field-error';
        el.setAttribute('data-vforms-field-error', name);
        wrap.appendChild(el);
      }
      if (message) {
        el.hidden = false;
        el.textContent = message;
        el.dataset.state = state || 'error';
      } else {
        el.hidden = true;
        el.textContent = '';
        el.dataset.state = '';
      }
    }

    function clearAllFieldErrors() {
      form.querySelectorAll('[data-vforms-field-error], [data-vforms-verify-status]').forEach(function (el) {
        el.hidden = true;
        el.textContent = '';
        el.dataset.state = '';
      });
    }

    function setFormMessage(text, state) {
      if (!msg) return;
      if (!text) {
        msg.hidden = true;
        msg.textContent = '';
        msg.dataset.state = '';
        return;
      }
      msg.hidden = false;
      msg.textContent = text;
      msg.dataset.state = state || 'error';
    }

    function applyErrorPayload(data, options) {
      options = options || {};
      var keepSuccessMessage = !!options.keepSuccessMessage;
      var fieldErrors = (data && data.field_errors) || {};
      var formErrors = (data && data.form_errors) || [];
      var legacyErrors = (data && data.errors) || {};

      if (!Object.keys(fieldErrors).length && legacyErrors && typeof legacyErrors === 'object') {
        Object.keys(legacyErrors).forEach(function (key) {
          var base = String(key).split('.')[0];
          var list = legacyErrors[key];
          if (!Array.isArray(list) || !list.length) return;
          if (!fieldErrors[base]) fieldErrors[base] = [];
          fieldErrors[base] = fieldErrors[base].concat(list);
        });
      }

      if (!options.preserveOtherFieldErrors) {
        clearAllFieldErrors();
      }

      Object.keys(fieldErrors).forEach(function (name) {
        var list = fieldErrors[name];
        var text = Array.isArray(list) ? list.filter(Boolean).join(' ') : String(list || '');
        if (text) setFieldError(name, text, 'error');
      });

      if (formErrors.length) {
        setFormMessage(formErrors.filter(Boolean).join(' '), data.blocked ? 'blocked' : 'error');
        return;
      }

      // Field-only failures must not replay into the bottom summary.
      if (Object.keys(fieldErrors).some(function (k) { return (fieldErrors[k] || []).length; })) {
        setFormMessage('', '');
        return;
      }

      if (keepSuccessMessage && data && data.message) {
        setFormMessage(data.message, data.ok === false ? (data.blocked ? 'blocked' : 'error') : 'ok');
        return;
      }

      if (data && data.message && data.ok === false) {
        setFormMessage(data.message, data.blocked ? 'blocked' : 'error');
        return;
      }

      if (data && data.ok && data.message) {
        setFormMessage(data.message, 'ok');
        return;
      }

      setFormMessage('', '');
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

    function currentStepScope() {
      var panel = form.querySelector('[data-vforms-form-panel]:not([hidden])');
      if (!panel) {
        return { fields: null, step: null };
      }
      var stepId = panel.getAttribute('data-vforms-form-panel');
      if (stepId === '__default__') {
        return { fields: null, step: null };
      }
      var names = [];
      panel.querySelectorAll('[data-vforms-field]').forEach(function (el) {
        var n = el.getAttribute('data-vforms-field');
        if (n) names.push(n);
      });
      return { fields: names, step: stepId || null };
    }

    async function runChecks(changedField, options) {
      options = options || {};
      if (!endpoints.check) return { blocked: false };
      var payload = await collectPayload();
      applyVisibility(payload);
      var body = {
        payload: payload,
        resolved: resolved,
        trigger: options.trigger || 'on_change',
        page_path: window.location.pathname,
      };
      // Omit changed_field to evaluate all (or step-scoped) checks for this trigger.
      if (changedField !== null && changedField !== undefined) {
        body.changed_field = changedField;
      }
      if (Array.isArray(options.scope_fields)) {
        body.scope_fields = options.scope_fields;
      }
      if (options.scope_step) {
        body.scope_step = options.scope_step;
      }
      var result = await api(endpoints.check, body);
      if (result.data.resolved) {
        resolved = Object.assign(resolved, result.data.resolved);
      }
      if (result.data.blocked) {
        // Checks without a dedicated field slot use the form summary.
        var checkMsg = (result.data.log || []).map(function (r) { return r.message; }).filter(Boolean).join(' ') || 'Blocked';
        if (changedField && fieldErrorEl(changedField)) {
          setFieldError(changedField, checkMsg, 'error');
          setFormMessage('', '');
        } else {
          setFormMessage(checkMsg, 'blocked');
        }
        setProgressionBlocked(true);
      } else {
        // Do not wipe verify success next to the field — Continue / runChecks after
        // a successful verify used to clear the green message immediately.
        // Status is cleared on input change (stale) or the next verify click.
        // Check errors (state=error) still clear when checks pass.
        if (changedField && !options.keepFieldStatus) {
          var statusEl = fieldErrorEl(changedField);
          var preserveVerifyOk = statusEl
            && statusEl.hasAttribute('data-vforms-verify-status')
            && !statusEl.hidden
            && statusEl.dataset.state === 'ok';
          if (!preserveVerifyOk) {
            setFieldError(changedField, '', '');
          }
        }
        if (!options.keepMessage) setFormMessage('', '');
        setProgressionBlocked(false);
      }
      return { blocked: !!result.data.blocked, data: result.data };
    }

    async function evaluateProgression() {
      // Only current-step on_change / on_step gates — later steps (e.g. teacher) wait until visited / submit.
      var scope = currentStepScope();
      var scopeOpts = {};
      if (scope.fields) scopeOpts.scope_fields = scope.fields;
      if (scope.step) scopeOpts.scope_step = scope.step;
      var changeResult = await runChecks(null, Object.assign({ trigger: 'on_change' }, scopeOpts));
      if (changeResult.blocked) return true;
      var stepResult = await runChecks(null, Object.assign({ trigger: 'on_step' }, scopeOpts));
      return !!stepResult.blocked;
    }

    collectPayload().then(applyVisibility);

    form.addEventListener('change', function (e) {
      collectPayload().then(applyVisibility);
      var t = e.target;
      if (!t || !t.name) return;
      // Bypass / checkbox: scope to this field so later-step gates stay quiet.
      if (t.type === 'checkbox') {
        runChecks(t.name);
      }
    });
    form.addEventListener('input', function (e) {
      collectPayload().then(applyVisibility);
      var t = e.target;
      if (!t || !t.name) return;
      // Clearing/correcting a field drops its adjacent error and any stale summary
      // that only echoed that same field copy.
      var prev = fieldErrorEl(t.name);
      var prevText = prev && !prev.hidden ? String(prev.textContent || '') : '';
      setFieldError(t.name, '', '');
      if (msg && !msg.hidden && prevText && String(msg.textContent || '') === prevText) {
        setFormMessage('', '');
      }
    });

    // Tags (multi-select chips) — options list + chip remove.
    (schema.fields || []).forEach(function (field) {
      if (!field || !field.name || field.type !== 'tags') return;
      var tagsRoot = form.querySelector('[data-vforms-tags="' + field.name + '"]');
      if (!tagsRoot) return;
      var picker = tagsRoot.querySelector('[data-vforms-tags-picker]');
      var chipsEl = tagsRoot.querySelector('[data-vforms-tags-chips]');
      var valuesEl = tagsRoot.querySelector('[data-vforms-tags-values]');
      if (!picker || !chipsEl || !valuesEl) return;

      var selected = [];
      var optionMeta = {};

      function syncTagsUi() {
        chipsEl.innerHTML = '';
        valuesEl.innerHTML = '';
        selected.forEach(function (item) {
          var chip = document.createElement('span');
          chip.className = 'vforms-tags__chip';
          chip.textContent = item.label || item.value;
          var remove = document.createElement('button');
          remove.type = 'button';
          remove.className = 'vforms-tags__chip-remove';
          remove.setAttribute('aria-label', 'Remove');
          remove.textContent = '×';
          remove.addEventListener('click', function () {
            selected = selected.filter(function (s) { return String(s.value) !== String(item.value); });
            syncTagsUi();
            runChecks(field.name);
          });
          chip.appendChild(remove);
          chipsEl.appendChild(chip);

          var hidden = document.createElement('input');
          hidden.type = 'hidden';
          hidden.name = field.name + '[]';
          hidden.value = item.value == null ? '' : String(item.value);
          hidden.setAttribute('data-vforms-tags-value', '');
          valuesEl.appendChild(hidden);
        });

        resolved[field.name] = {
          value: selected.map(function (s) { return s.value; }),
          label: selected.map(function (s) { return s.label || s.value; }).join(', '),
          items: selected.map(function (s) {
            return { value: s.value, label: s.label || '', meta: s.meta || {} };
          }),
          meta: (function () {
            var lists = {};
            selected.forEach(function (s) {
              var meta = s.meta || {};
              Object.keys(meta).forEach(function (k) {
                if (!lists[k]) lists[k] = [];
                lists[k].push(meta[k]);
              });
            });
            return lists;
          })(),
        };

        Array.prototype.forEach.call(picker.options, function (opt) {
          if (!opt.value) return;
          opt.disabled = selected.some(function (s) { return String(s.value) === String(opt.value); });
        });
        picker.value = '';
        if (field.required) {
          picker.required = selected.length === 0;
        }
      }

      async function loadTagOptions() {
        if (!field.data_source || !endpoints.lookup) return;
        var result = await api(endpoints.lookup, {
          field: field.name,
          query: '',
          value: null,
          limit: defaultMaxLimit,
        });
        var options = (result.data && result.data.options) || [];
        var keepFirst = picker.options[0] ? picker.options[0].cloneNode(true) : null;
        picker.innerHTML = '';
        if (keepFirst) picker.appendChild(keepFirst);
        options.forEach(function (opt) {
          var o = document.createElement('option');
          o.value = opt.value == null ? '' : String(opt.value);
          o.textContent = opt.label || o.value;
          o.dataset.meta = JSON.stringify(opt.meta || {});
          optionMeta[o.value] = opt.meta || {};
          picker.appendChild(o);
        });
      }

      if (field.data_source && field.data_source_mode === 'options') {
        loadTagOptions();
      }

      picker.addEventListener('change', function () {
        var val = picker.value;
        if (!val) return;
        if (selected.some(function (s) { return String(s.value) === String(val); })) {
          picker.value = '';
          return;
        }
        var label = picker.selectedOptions[0] ? picker.selectedOptions[0].textContent : val;
        var meta = optionMeta[val] || {};
        try {
          if (picker.selectedOptions[0] && picker.selectedOptions[0].dataset.meta) {
            meta = JSON.parse(picker.selectedOptions[0].dataset.meta || '{}');
          }
        } catch (err) {}
        selected.push({ value: val, label: label, meta: meta });
        syncTagsUi();
        runChecks(field.name);
      });
    });

    (schema.fields || []).forEach(function (field) {
      var mode = field.data_source_mode;
      if ((!mode || !field.data_source) && field.type !== 'verify') return;
      // Skip auto-lookup for verify fields — user presses the button.
      if (field.type === 'verify') return;
      // Tags have dedicated wiring above.
      if (field.type === 'tags') return;
      if (!mode || !field.data_source) return;

      var typeaheadRoot = form.querySelector('[data-vforms-typeahead="' + field.name + '"]');
      var queryInput = typeaheadRoot ? typeaheadRoot.querySelector('[data-vforms-typeahead-query]') : null;
      var valueInput = typeaheadRoot ? typeaheadRoot.querySelector('[data-vforms-typeahead-value]') : null;
      var listEl = typeaheadRoot ? typeaheadRoot.querySelector('.vforms-typeahead__list') : null;
      var input = queryInput || form.elements[field.name];
      if (!input || input.tagName === 'BUTTON') return;

      var activeIndex = -1;
      var latestOptions = [];
      var minQueryLength = defaultMinQuery;
      var maxLimit = defaultMaxLimit;
      var lookupSeq = 0;

      function closeList() {
        if (!listEl) return;
        listEl.hidden = true;
        listEl.innerHTML = '';
        if (queryInput) queryInput.setAttribute('aria-expanded', 'false');
        activeIndex = -1;
      }

      function setActiveOption(index) {
        if (!listEl) return;
        var buttons = listEl.querySelectorAll('[data-vforms-typeahead-option]');
        activeIndex = index;
        buttons.forEach(function (btn, i) {
          btn.classList.toggle('is-active', i === activeIndex);
        });
      }

      function pickOption(opt) {
        if (!opt) return;
        latestOptions = [];
        if (valueInput) valueInput.value = opt.value == null ? '' : String(opt.value);
        if (queryInput) queryInput.value = opt.label || String(opt.value == null ? '' : opt.value);
        resolved[field.name] = {
          value: opt.value,
          label: opt.label || '',
          meta: opt.meta || {},
        };
        applyMetaFill(opt.meta || {});
        closeList();
      }

      function renderTypeaheadOptions(options) {
        if (!listEl || !queryInput) return;
        latestOptions = options || [];
        listEl.innerHTML = '';
        if (!latestOptions.length) {
          var empty = document.createElement('li');
          empty.className = 'vforms-typeahead__empty';
          empty.textContent = 'No matches';
          listEl.appendChild(empty);
          listEl.hidden = false;
          queryInput.setAttribute('aria-expanded', 'true');
          return;
        }
        latestOptions.forEach(function (opt, index) {
          var li = document.createElement('li');
          li.setAttribute('role', 'presentation');
          var btn = document.createElement('button');
          btn.type = 'button';
          btn.className = 'vforms-typeahead__option';
          btn.setAttribute('role', 'option');
          btn.setAttribute('data-vforms-typeahead-option', String(index));
          btn.textContent = opt.label || String(opt.value == null ? '' : opt.value);
          btn.addEventListener('mousedown', function (e) {
            e.preventDefault();
            pickOption(opt);
            runChecks(field.name);
          });
          li.appendChild(btn);
          listEl.appendChild(li);
        });
        listEl.hidden = false;
        queryInput.setAttribute('aria-expanded', 'true');
        setActiveOption(0);
      }

      var runLookup = async function (query, value) {
        var seq = ++lookupSeq;
        var result = await api(endpoints.lookup, {
          field: field.name,
          query: query,
          value: value,
          limit: maxLimit,
        });
        if (seq !== lookupSeq) return [];
        if (result.data && result.data.meta) {
          if (typeof result.data.meta.min_query_length === 'number') {
            minQueryLength = result.data.meta.min_query_length;
          }
          if (typeof result.data.meta.limit === 'number') {
            maxLimit = result.data.meta.limit;
          }
        }
        var options = (result.data && result.data.options) || [];
        if (input.tagName === 'SELECT') {
          var previous = input.value;
          var keepFirst = input.options[0] ? input.options[0].cloneNode(true) : null;
          input.innerHTML = '';
          if (keepFirst) input.appendChild(keepFirst);
          options.forEach(function (opt) {
            var o = document.createElement('option');
            o.value = opt.value == null ? '' : String(opt.value);
            o.textContent = opt.label;
            o.dataset.meta = JSON.stringify(opt.meta || {});
            input.appendChild(o);
          });
          if (previous) {
            input.value = previous;
          }
        }
        return options;
      };

      function applyMetaFill(meta) {
        if (!meta || typeof meta !== 'object') return;
        var fillMap = field.fill_map && typeof field.fill_map === 'object' ? field.fill_map : null;
        (schema.fields || []).forEach(function (target) {
          if (!target || !target.name || target.name === field.name) return;
          var metaKey = fillMap ? fillMap[target.name] : null;
          if (metaKey == null && Object.prototype.hasOwnProperty.call(meta, target.name)) {
            metaKey = target.name;
          }
          if (metaKey == null || metaKey === '') return;
          if (!Object.prototype.hasOwnProperty.call(meta, metaKey)) return;
          var el = form.elements[target.name];
          if (!el || el.tagName === 'BUTTON') return;
          var next = meta[metaKey];
          if (next == null) next = '';
          if (el.type === 'checkbox') {
            el.checked = !!next && next !== '0' && next !== 'false';
          } else {
            el.value = String(next);
          }
        });
      }

      if (mode === 'options') {
        runLookup('', null);
      }

      var debounce;
      // SELECT + options mode: selecting a value fires "input" in browsers and
      // must not re-fetch/rebuild options (that resets the selection).
      if (!(mode === 'options' && input.tagName === 'SELECT')) {
        input.addEventListener('input', function () {
          clearTimeout(debounce);
          if (valueInput) valueInput.value = '';
          delete resolved[field.name];
          var typed = String(input.value || '');
          debounce = setTimeout(async function () {
            if (mode === 'search') {
              if (typed.trim().length < minQueryLength) {
                closeList();
                return;
              }
              var options = await runLookup(typed, null);
              renderTypeaheadOptions(options);
              return;
            }
            var lookupOptions = await runLookup(typed, mode === 'lookup' ? typed : null);
            if (mode === 'lookup' && lookupOptions[0]) {
              resolved[field.name] = lookupOptions[0];
              applyMetaFill(lookupOptions[0].meta || {});
            }
            await runChecks(field.name);
          }, 280);
        });
      }

      if (mode === 'search' && queryInput) {
        queryInput.addEventListener('keydown', function (e) {
          if (!listEl || listEl.hidden) return;
          if (e.key === 'ArrowDown') {
            e.preventDefault();
            setActiveOption(Math.min(activeIndex + 1, latestOptions.length - 1));
          } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            setActiveOption(Math.max(activeIndex - 1, 0));
          } else if (e.key === 'Enter' && activeIndex >= 0) {
            e.preventDefault();
            pickOption(latestOptions[activeIndex]);
            runChecks(field.name);
          } else if (e.key === 'Escape') {
            closeList();
          }
        });
        queryInput.addEventListener('blur', function () {
          setTimeout(closeList, 150);
        });
      }

      input.addEventListener('change', async function () {
        if (input.tagName === 'SELECT' && input.selectedOptions[0]) {
          var meta = {};
          try { meta = JSON.parse(input.selectedOptions[0].dataset.meta || '{}'); } catch (e) {}
          resolved[field.name] = {
            value: input.value,
            label: input.selectedOptions[0].textContent,
            meta: meta,
          };
          applyMetaFill(meta);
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
        var resolvedRow = result.data.resolved && result.data.resolved[fieldName];
        if (resolvedRow && resolvedRow.meta) {
          var sourceField = (schema.fields || []).find(function (f) { return f && f.name === fieldName; });
          if (sourceField) {
            var fillMap = sourceField.fill_map && typeof sourceField.fill_map === 'object' ? sourceField.fill_map : null;
            (schema.fields || []).forEach(function (target) {
              if (!target || !target.name || target.name === fieldName) return;
              var metaKey = fillMap ? fillMap[target.name] : null;
              if (metaKey == null && Object.prototype.hasOwnProperty.call(resolvedRow.meta, target.name)) {
                metaKey = target.name;
              }
              if (metaKey == null || metaKey === '') return;
              if (!Object.prototype.hasOwnProperty.call(resolvedRow.meta, metaKey)) return;
              var el = form.elements[target.name];
              if (!el || el.tagName === 'BUTTON') return;
              var next = resolvedRow.meta[metaKey];
              if (next == null) next = '';
              if (el.type === 'checkbox') {
                el.checked = !!next && next !== '0' && next !== 'false';
              } else {
                el.value = String(next);
              }
            });
          }
        }

        // Field-adjacent status only; never mirror verify field errors into the form summary.
        // Never runChecks(null): a global on_change sweep would evaluate later-step gates
        // (e.g. teacher) while still on the student step. /verify already scoped when enabled.
        // Keep verify ok/error visible until the input changes or verify runs again.
        if (result.ok) {
          var okMsg = result.data.message || 'OK';
          setFieldError(fieldName, okMsg, 'ok');
          setFormMessage('', '');
          setProgressionBlocked(false);
          if (vbtn.getAttribute('data-vforms-verify-run-checks') !== '0') {
            var checkResult = await runChecks(fieldName, { keepFieldStatus: true });
            if (!checkResult.blocked) {
              setFieldError(fieldName, okMsg, 'ok');
            }
          }
        } else {
          applyErrorPayload(Object.assign({}, result.data, { ok: false }), { preserveOtherFieldErrors: true });
          if (!result.data.field_errors || !Object.keys(result.data.field_errors).length) {
            setFieldError(fieldName, result.data.message || 'Error', 'error');
            setFormMessage('', '');
          }
          if (result.data.blocked) setProgressionBlocked(true);
        }
        vbtn.disabled = false;
      });
    });

    form.addEventListener('submit', async function (e) {
      e.preventDefault();
      if (form.dataset.vformsBlocked === '1') {
        setFormMessage((schema.settings && schema.settings.blocked_message) || 'Blocked', 'blocked');
        return;
      }
      if (btn) btn.disabled = true;
      var payload = await collectPayload();
      payload._page_path = window.location.pathname;
      var result = await api(endpoints.submit, payload);
      if (result.ok) {
        clearAllFieldErrors();
        setFormMessage(result.data.message || 'OK', 'ok');
        setProgressionBlocked(false);
      } else {
        applyErrorPayload(Object.assign({}, result.data, { ok: false }), { keepSuccessMessage: true });
        if (result.data.blocked) setProgressionBlocked(true);
      }
      if (result.data.resolved) resolved = Object.assign(resolved, result.data.resolved);
      if (!result.data.blocked && btn) btn.disabled = false;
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
        if (result.ok) {
          setFormMessage(result.data.message || 'OK', 'ok');
          setProgressionBlocked(false);
        } else {
          // Action blockers are form-level unless the API returns field_errors.
          applyErrorPayload(Object.assign({}, result.data, {
            ok: false,
            form_errors: (result.data.form_errors && result.data.form_errors.length)
              ? result.data.form_errors
              : (result.data.field_errors && Object.keys(result.data.field_errors).length ? [] : [result.data.message || 'Blocked']),
          }));
          if (result.data.blocked) setProgressionBlocked(true);
        }
        actionBtn.disabled = false;
      });
    });

    form._vformsEvaluateProgression = evaluateProgression;
    form._vformsSetProgressionBlocked = setProgressionBlocked;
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
    var lookupMeta = envelope.meta || {};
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

    wireForm(form, schema, endpoints, lookupMeta);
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
    if (next) next.addEventListener('click', async function () {
      if (next.disabled) return;
      if (typeof form._vformsEvaluateProgression === 'function') {
        next.disabled = true;
        var blocked = false;
        try {
          blocked = await form._vformsEvaluateProgression();
        } catch (err) {
          console.error('[vforms]', err);
          blocked = true;
        }
        // Re-apply visibility of next vs submit for current step; lock if blocked.
        show(idx);
        if (blocked) {
          if (typeof form._vformsSetProgressionBlocked === 'function') {
            form._vformsSetProgressionBlocked(true);
          } else {
            next.disabled = true;
          }
          return;
        }
      }
      show(Math.min(panels.length - 1, idx + 1));
    });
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
