/**
 * Public form runtime — wire managed forms (lookup / checks / AJAX submit).
 *
 * If the mount already contains a rendered <form data-vforms-form-id> (from PHP
 * FormRenderer), enhance it. Otherwise rebuild from the schema API.
 * Markup uses Tailwind utilities + semantic .vforms-* hooks (keep in sync with
 * FormTailwind.php). FormChromeCss (injected by PHP FormRenderer) styles the
 * semantic hooks when the host CSS has not scanned FormTailwind (Filament admin).
 */
(function (window, document) {
  'use strict';

  var TW = {
    form: 'vforms-form block w-full box-border text-slate-900 text-sm leading-snug',
    grid: 'vforms-form-grid grid grid-cols-1 md:grid-cols-6 gap-4 m-0 w-full',
    field: 'vforms-form-field min-w-0 flex flex-col items-stretch gap-0',
    fieldFull: 'vforms-form-field--full col-span-1 md:col-span-6 w-full',
    fieldHalf: 'vforms-form-field--half col-span-1 md:col-span-3 w-full',
    fieldThird: 'vforms-form-field--third col-span-1 md:col-span-2 w-full',
    fieldTwoThirds: 'vforms-form-field--two_thirds col-span-1 md:col-span-4 w-full',
    label: 'vforms-form-label block w-full mb-1.5 font-semibold text-slate-900',
    req: 'vforms-form-req text-red-500',
    control: 'vforms-form-control block w-full border border-slate-300 rounded-lg bg-white px-3 py-2.5 text-inherit focus:outline focus:outline-2 focus:outline-sky-400 focus:outline-offset-1',
    checkboxInput: 'vforms-checkbox-input size-4 rounded border-slate-300 text-sky-600 focus:ring-2 focus:ring-sky-600',
    radioInput: 'vforms-radio-input size-4 border-slate-300 text-sky-600 focus:ring-2 focus:ring-sky-600',
    checkRow: 'vforms-check-row relative flex gap-x-3 w-full max-w-full',
    checkControl: 'vforms-check-control flex h-6 shrink-0 items-center',
    checkCopy: 'vforms-check-copy text-sm/6 min-w-0 flex-1',
    checkLabel: 'vforms-check-label font-medium text-slate-900',
    checkDescription: 'vforms-check-description text-slate-500',
    help: 'vforms-form-help block w-full m-0 mt-1.5 text-xs text-slate-500',
    fieldError: 'vforms-form-field-error block w-full m-0 mt-1.5 text-xs text-red-700',
    fieldErrorOk: 'vforms-form-field-error block w-full m-0 mt-1.5 text-xs text-green-700',
    verifyStatus: 'vforms-form-verify-status block w-full m-0 mt-1.5 text-xs text-slate-500',
    intro: 'vforms-form-intro m-0 mb-4 text-slate-600',
    outro: 'vforms-form-outro m-0 mt-4 text-slate-600',
    heading: 'vforms-form-heading m-0 text-base font-bold text-slate-900',
    actions: 'vforms-form-actions flex flex-wrap gap-3 mt-5 items-center w-full',
    btnPrimary: 'vforms-form-btn vforms-form-btn--primary appearance-none border border-transparent rounded-lg px-4 py-2.5 font-semibold cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed bg-sky-600 text-white hover:bg-sky-700',
    btnGhost: 'vforms-form-btn vforms-form-btn--ghost appearance-none border border-slate-300 rounded-lg px-4 py-2.5 font-semibold cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed bg-slate-200 text-slate-900 hover:bg-slate-300',
    message: 'vforms-form-message mt-3 text-sm',
    messageOk: 'vforms-form-message mt-3 text-sm text-green-700',
    messageError: 'vforms-form-message mt-3 text-sm text-red-700',
    honeypot: 'vforms-form-honeypot absolute -left-[9999px] h-px w-px overflow-hidden',
    tabs: 'vforms-form-tabs flex flex-wrap gap-2 m-0 mb-4 w-full',
    tab: 'vforms-form-tab appearance-none border border-slate-300 bg-white rounded-full px-3.5 py-1.5 cursor-pointer text-sm text-slate-700',
    tabActive: 'vforms-form-tab is-active appearance-none border border-sky-600 bg-sky-600 rounded-full px-3.5 py-1.5 cursor-pointer text-sm text-white',
    steps: 'vforms-form-steps flex flex-wrap gap-3 list-none m-0 mb-4 p-0 w-full',
    step: 'vforms-form-step flex items-center gap-1.5 text-xs text-slate-500',
    stepActive: 'vforms-form-step is-active flex items-center gap-1.5 text-xs text-sky-600 font-semibold',
    stepIndex: 'vforms-form-step__index inline-flex size-5 items-center justify-center rounded-full bg-slate-200 text-[11px] text-slate-700',
    stepIndexActive: 'vforms-form-step__index inline-flex size-5 items-center justify-center rounded-full bg-sky-600 text-[11px] text-white',
    panel: 'vforms-form-panel block w-full',
    panelDesc: 'vforms-form-panel__desc m-0 mb-4 text-xs text-slate-500 col-span-1 md:col-span-6 w-full',
    verifyRow: 'vforms-form-verify flex gap-2 items-stretch w-full',
    radios: 'vforms-form-radios flex flex-col gap-1.5 w-full',
    tags: 'vforms-tags flex flex-col gap-2 w-full',
    tagsChips: 'vforms-tags__chips flex flex-wrap gap-1.5 min-h-0',
    tagsChip: 'vforms-tags__chip inline-flex items-center gap-1.5 px-2 py-1 rounded-md bg-sky-100 text-sky-900 text-xs',
    tagsChipRemove: 'vforms-tags__chip-remove appearance-none border-0 bg-transparent text-inherit cursor-pointer p-0 leading-none',
    tagsValues: 'vforms-tags__values hidden',
    typeahead: 'vforms-typeahead relative w-full',
    typeaheadList: 'vforms-typeahead__list absolute z-40 left-0 right-0 top-[calc(100%+0.25rem)] m-0 p-1 list-none max-h-64 overflow-auto border border-slate-300 rounded-lg bg-white shadow-lg',
    typeaheadOption: 'vforms-typeahead__option block w-full text-left border-0 bg-transparent rounded-md px-2.5 py-1.5 text-sm text-inherit cursor-pointer hover:bg-sky-100 hover:text-sky-900',
    typeaheadOptionActive: 'vforms-typeahead__option is-active block w-full text-left border-0 bg-sky-100 rounded-md px-2.5 py-1.5 text-sm text-sky-900 cursor-pointer',
    typeaheadEmpty: 'vforms-typeahead__empty px-2.5 py-2 text-xs text-slate-500',
    htmlBlock: 'vforms-form-html w-full text-sm text-slate-700',
    comparisonList: 'vforms-comparison-list w-full m-0 p-0 list-none flex flex-col gap-2',
    comparisonRowPass: 'vforms-comparison-row vforms-comparison-row--pass flex gap-3 items-start rounded-lg border border-green-200 bg-green-50 px-3 py-2.5 text-sm text-green-900',
    comparisonRowFail: 'vforms-comparison-row vforms-comparison-row--fail flex gap-3 items-start rounded-lg border border-red-200 bg-red-50 px-3 py-2.5 text-sm text-red-900',
    comparisonEmpty: 'vforms-comparison-empty m-0 text-sm text-slate-500',
  };

  function fieldWidthClass(width) {
    switch (width) {
      case 'half': return TW.fieldHalf;
      case 'third': return TW.fieldThird;
      case 'two_thirds': return TW.fieldTwoThirds;
      default: return TW.fieldFull;
    }
  }

  function pathGet(obj, path) {
    if (!path) return undefined;
    var parts = String(path).split('.');
    var cur = obj;
    for (var i = 0; i < parts.length; i++) {
      if (cur == null || typeof cur !== 'object') return undefined;
      cur = cur[parts[i]];
    }
    return cur;
  }

  function resolveToken(template, context) {
    if (template == null) return '';
    var raw = String(template);
    var only = raw.match(/^\{\{\s*([^}]+?)\s*\}\}$/);
    if (only) {
      var v = pathGet(context, only[1].trim());
      return v == null ? '' : v;
    }
    return raw.replace(/\{\{\s*([^}]+?)\s*\}\}/g, function (_, path) {
      var val = pathGet(context, String(path).trim());
      if (val == null) return '';
      if (typeof val === 'object') {
        try { return JSON.stringify(val); } catch (e) { return ''; }
      }
      return String(val);
    });
  }

  function toFloat(v) {
    var n = parseFloat(v);
    return isNaN(n) ? 0 : n;
  }

  function evaluateComparison(left, operator, right) {
    var op = String(operator || 'gte').toLowerCase();
    if (op === 'gte' || op === '>=') return toFloat(left) >= toFloat(right);
    if (op === 'gt' || op === '>') return toFloat(left) > toFloat(right);
    if (op === 'lte' || op === '<=') return toFloat(left) <= toFloat(right);
    if (op === 'lt' || op === '<') return toFloat(left) < toFloat(right);
    if (op === 'eq' || op === '=' || op === 'equals') return String(left) === String(right);
    if (op === 'neq' || op === '!=') return String(left) !== String(right);
    return toFloat(left) >= toFloat(right);
  }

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
    root.className = TW.tags;
    root.setAttribute('data-vforms-tags', field.name);

    var chips = document.createElement('div');
    chips.className = TW.tagsChips;
    chips.setAttribute('data-vforms-tags-chips', '');

    var picker = document.createElement('select');
    picker.className = TW.control;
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
    values.className = TW.tagsValues;
    values.setAttribute('data-vforms-tags-values', '');

    root.appendChild(chips);
    root.appendChild(picker);
    root.appendChild(values);
    return root;
  }

  function buildTypeahead(field) {
    var root = document.createElement('div');
    root.className = TW.typeahead;
    root.setAttribute('data-vforms-typeahead', field.name);

    var listId = 'vforms-form-' + field.name + '-list';
    var query = document.createElement('input');
    query.type = 'search';
    query.id = 'vforms-form-' + field.name;
    query.className = TW.control;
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
    list.className = TW.typeaheadList;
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
    el.className = type === 'checkbox' ? TW.checkboxInput : TW.control;
    return el;
  }

  function buildFieldEl(field) {
    var type = field.type || 'text';
    var wrap = document.createElement('div');
    wrap.className = TW.field + ' ' + fieldWidthClass(field.width || 'full');
    wrap.setAttribute('data-vforms-field', field.name);
    wrap.setAttribute('data-vforms-field-type', type);
    if (field.step) wrap.setAttribute('data-vforms-field-step', field.step);
    if (field.data_source) wrap.setAttribute('data-vforms-data-source', field.data_source);
    if (field.data_source_mode) wrap.setAttribute('data-vforms-data-source-mode', field.data_source_mode);
    if (field.visibility) {
      wrap.setAttribute('data-vforms-visibility-mode', (field.visibility.mode || 'always'));
      wrap.setAttribute('data-vforms-visibility', JSON.stringify(field.visibility));
      if ((field.visibility.mode || 'always') === 'when') {
        wrap.classList.add('hidden');
      }
    }

    if (type === 'hidden') {
      wrap.className = 'hidden';
    }

    if (type === 'heading') {
      var h = document.createElement('h3');
      h.className = TW.heading;
      h.textContent = field.label || field.name;
      wrap.appendChild(h);
      return wrap;
    }

    if (type === 'html') {
      var html = document.createElement('div');
      html.className = TW.htmlBlock;
      html.textContent = field.default || field.help || '';
      wrap.appendChild(html);
      return wrap;
    }

    if (type === 'comparison_list') {
      var clLabel = document.createElement('label');
      clLabel.className = TW.label;
      clLabel.textContent = field.label || field.name;
      wrap.appendChild(clLabel);
      var box = document.createElement('ul');
      box.className = TW.comparisonList;
      box.setAttribute('data-vforms-comparison-list', field.name);
      var empty = document.createElement('li');
      empty.className = TW.comparisonEmpty;
      empty.textContent = field.empty_text || '';
      box.appendChild(empty);
      wrap.appendChild(box);
      if (field.help) {
        var clHelp = document.createElement('p');
        clHelp.className = TW.help;
        clHelp.textContent = field.help;
        wrap.appendChild(clHelp);
      }
      return wrap;
    }

    if (type !== 'checkbox' && type !== 'hidden') {
      var label = document.createElement('label');
      label.htmlFor = 'vforms-form-' + field.name;
      label.className = TW.label;
      label.textContent = field.label || field.name;
      if (field.required) {
        var star = document.createElement('span');
        star.className = TW.req;
        star.textContent = ' *';
        label.appendChild(star);
      }
      wrap.appendChild(label);
    }

    var input = buildInput(field);
    if (type === 'checkbox') {
      // Tailwind UI “list with description”: check left, label + hint right.
      var row = document.createElement('div');
      row.className = TW.checkRow;
      var control = document.createElement('div');
      control.className = TW.checkControl;
      input.className = TW.checkboxInput;
      if (field.help) {
        input.setAttribute('aria-describedby', input.id + '-description');
      }
      control.appendChild(input);
      row.appendChild(control);
      var copy = document.createElement('div');
      copy.className = TW.checkCopy;
      var cbLabel = document.createElement('label');
      cbLabel.className = TW.checkLabel;
      cbLabel.htmlFor = input.id;
      cbLabel.textContent = field.label || field.name;
      if (field.required) {
        var cbStar = document.createElement('span');
        cbStar.className = TW.req;
        cbStar.textContent = ' *';
        cbLabel.appendChild(cbStar);
      }
      copy.appendChild(cbLabel);
      if (field.help) {
        var desc = document.createElement('p');
        desc.id = input.id + '-description';
        desc.className = TW.checkDescription;
        desc.textContent = field.help;
        copy.appendChild(desc);
      }
      row.appendChild(copy);
      wrap.appendChild(row);
    } else if (type === 'tags') {
      var tagsRoot = buildTags(field);
      var tagsVerifyLabel = String(field.verify_label || '').trim();
      if (tagsVerifyLabel) {
        var tagsRow = document.createElement('div');
        tagsRow.className = TW.verifyRow;
        var tagsCell = document.createElement('div');
        tagsCell.className = 'min-w-0 flex-1';
        tagsCell.appendChild(tagsRoot);
        tagsRow.appendChild(tagsCell);
        var tagsVbtn = document.createElement('button');
        tagsVbtn.type = 'button';
        tagsVbtn.className = TW.btnGhost + ' shrink-0 whitespace-nowrap self-end';
        tagsVbtn.setAttribute('data-vforms-verify-field', field.name);
        tagsVbtn.setAttribute('data-vforms-verify-run-checks', field.verify_run_checks === false ? '0' : '1');
        tagsVbtn.textContent = tagsVerifyLabel;
        tagsRow.appendChild(tagsVbtn);
        wrap.appendChild(tagsRow);
        var tagsStatus = document.createElement('p');
        tagsStatus.className = TW.verifyStatus;
        tagsStatus.setAttribute('data-vforms-verify-status', field.name);
        tagsStatus.hidden = true;
        wrap.appendChild(tagsStatus);
      } else {
        wrap.appendChild(tagsRoot);
      }
    } else if (wantsTypeahead(field)) {
      wrap.appendChild(buildTypeahead(field));
    } else if (type === 'verify') {
      var row = document.createElement('div');
      row.className = TW.verifyRow;
      input.className = TW.control + ' min-w-0 flex-1';
      row.appendChild(input);
      var vbtn = document.createElement('button');
      vbtn.type = 'button';
      vbtn.className = TW.btnGhost + ' shrink-0 whitespace-nowrap';
      vbtn.setAttribute('data-vforms-verify-field', field.name);
      vbtn.setAttribute('data-vforms-verify-run-checks', field.verify_run_checks === false ? '0' : '1');
      vbtn.textContent = field.verify_label || 'Check';
      row.appendChild(vbtn);
      wrap.appendChild(row);
      var status = document.createElement('p');
      status.className = TW.verifyStatus;
      status.setAttribute('data-vforms-verify-status', field.name);
      status.hidden = true;
      wrap.appendChild(status);
    } else if (type === 'radio') {
      var radios = document.createElement('div');
      radios.className = TW.radios;
      radios.setAttribute('role', 'radiogroup');
      (field.options || []).forEach(function (opt, i) {
        if (!opt || typeof opt !== 'object') return;
        var rl = document.createElement('label');
        rl.className = TW.checkRow;
        rl.htmlFor = 'vforms-form-' + field.name + '-' + i;
        var rc = document.createElement('div');
        rc.className = TW.checkControl;
        var ri = document.createElement('input');
        ri.type = 'radio';
        ri.name = field.name;
        ri.value = opt.value;
        ri.id = 'vforms-form-' + field.name + '-' + i;
        ri.className = TW.radioInput;
        if (field.required) ri.required = true;
        rc.appendChild(ri);
        rl.appendChild(rc);
        var rcopy = document.createElement('div');
        rcopy.className = TW.checkCopy;
        var rt = document.createElement('span');
        rt.className = TW.checkLabel;
        rt.textContent = opt.label || opt.value;
        rcopy.appendChild(rt);
        rl.appendChild(rcopy);
        radios.appendChild(rl);
      });
      wrap.appendChild(radios);
    } else {
      input.className = TW.control;
      wrap.appendChild(input);
    }

    if (type !== 'heading' && type !== 'html' && type !== 'hidden' && type !== 'verify'
      && !(type === 'tags' && String(field.verify_label || '').trim())) {
      var err = document.createElement('p');
      err.className = TW.fieldError;
      err.setAttribute('data-vforms-field-error', field.name);
      err.hidden = true;
      wrap.appendChild(err);
    }

    if (field.help && type !== 'html' && type !== 'checkbox') {
      var help = document.createElement('p');
      help.className = TW.help;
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
    form.className = TW.form;
    form.method = 'post';
    form.action = endpoints.submit || '#';
    form.noValidate = true;
    form.setAttribute('data-vforms-form-id', String((schema && schema.id) || ''));
    form.setAttribute('data-vforms-form-nav', useNav ? navigation : 'none');

    if (settings.intro_text) {
      var intro = document.createElement('div');
      intro.className = TW.intro;
      intro.textContent = settings.intro_text;
      form.appendChild(intro);
    }

    if (useNav) {
      if (navigation === 'tabs') {
        var tablist = document.createElement('div');
        tablist.className = TW.tabs;
        tablist.setAttribute('role', 'tablist');
        steps.forEach(function (step, i) {
          if (!step || !step.id) return;
          var tab = document.createElement('button');
          tab.type = 'button';
          tab.className = i === 0 ? TW.tabActive : TW.tab;
          tab.setAttribute('role', 'tab');
          tab.setAttribute('data-vforms-form-tab', step.id);
          tab.setAttribute('data-vforms-tab-active', i === 0 ? '1' : '0');
          tab.textContent = step.label || step.id;
          tablist.appendChild(tab);
        });
        form.appendChild(tablist);
      } else {
        var ol = document.createElement('ol');
        ol.className = TW.steps;
        steps.forEach(function (step, i) {
          if (!step || !step.id) return;
          var li = document.createElement('li');
          li.className = i === 0 ? TW.stepActive : TW.step;
          li.setAttribute('data-vforms-form-step-label', step.id);
          li.setAttribute('data-vforms-step-active', i === 0 ? '1' : '0');
          var idx = document.createElement('span');
          idx.className = i === 0 ? TW.stepIndexActive : TW.stepIndex;
          idx.setAttribute('data-vforms-step-index', '');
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
        panel.className = TW.panel + ' ' + TW.grid;
        panel.setAttribute('data-vforms-form-panel', step.id);
        if (i !== 0) panel.hidden = true;
        if (step.description) {
          var desc = document.createElement('div');
          desc.className = TW.panelDesc;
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
        orphanPanel.className = TW.panel + ' ' + TW.grid;
        orphanPanel.setAttribute('data-vforms-form-panel', '__default__');
        appendFields(orphanPanel, orphans);
        form.appendChild(orphanPanel);
      }
    } else {
      var grid = document.createElement('div');
      grid.className = TW.grid;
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
      hp.className = TW.honeypot;
      form.appendChild(hp);
    }

    var msg = document.createElement('div');
    msg.className = TW.message;
    msg.hidden = true;
    msg.setAttribute('data-vforms-form-message', '');
    form.appendChild(msg);

    var actionsWrap = document.createElement('div');
    actionsWrap.className = TW.actions;

    actions.forEach(function (action) {
      if (!action || !action.id) return;
      var ab = document.createElement('button');
      ab.type = 'button';
      ab.className = TW.btnGhost;
      ab.setAttribute('data-vforms-form-action', action.id);
      ab.textContent = action.label || action.id;
      actionsWrap.appendChild(ab);
    });

    var multiStep = useNav && navigation === 'steps' && steps.length > 1;
    if (multiStep) {
      var prev = document.createElement('button');
      prev.type = 'button';
      prev.className = TW.btnGhost;
      prev.setAttribute('data-vforms-form-prev', '');
      prev.hidden = true;
      prev.textContent = 'Back';
      actionsWrap.appendChild(prev);

      var next = document.createElement('button');
      next.type = 'button';
      next.className = TW.btnPrimary;
      next.setAttribute('data-vforms-form-next', '');
      next.textContent = 'Continue';
      actionsWrap.appendChild(next);
    }

    var btn = document.createElement('button');
    btn.type = 'submit';
    btn.className = TW.btnPrimary;
    btn.setAttribute('data-vforms-form-submit', '');
    if (multiStep) btn.hidden = true;
    btn.textContent = settings.submit_label || 'Submit';
    actionsWrap.appendChild(btn);
    form.appendChild(actionsWrap);

    if (settings.outro_text) {
      var outro = document.createElement('div');
      outro.className = TW.outro;
      outro.textContent = settings.outro_text;
      form.appendChild(outro);
    }

    return form;
  }

  function formHasRenderableFields(form) {
    return !!(form && form.querySelector('[data-vforms-field]'));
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
    if (form.querySelector('[data-vforms-form-panel].grid')) return true;
    if (schemaFieldMarkupStale(form, schema)) return true;
    // Never destroy a good server-rendered stepped/tabs form (avoids flash → flat).
    if (formHasNavigation(form) && formHasRenderableFields(form)) {
      return false;
    }
    // Stale baked HTML: schema is stepped/tabs but markup is a flat single page.
    if (schemaWantsNavigation(schema) && !formHasNavigation(form)) return true;
    return false;
  }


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
        el.className = TW.fieldError;
        el.setAttribute('data-vforms-field-error', name);
        wrap.appendChild(el);
      }
      if (message) {
        el.hidden = false;
        el.textContent = message;
        el.dataset.state = state || 'error';
        el.className = state === 'ok' ? TW.fieldErrorOk : TW.fieldError;
      } else {
        el.hidden = true;
        el.textContent = '';
        el.dataset.state = '';
        el.className = TW.fieldError;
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
        msg.className = TW.message;
        return;
      }
      msg.hidden = false;
      msg.textContent = text;
      msg.dataset.state = state || 'error';
      msg.className = state === 'ok' ? TW.messageOk : TW.messageError;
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
        if (field.type === 'heading' || field.type === 'html' || field.type === 'comparison_list') return;
        payload[field.name] = fieldValue(field.name);
      });
      return payload;
    }

    function mergeResolved(incoming) {
      if (!incoming || typeof incoming !== 'object') return;
      Object.keys(incoming).forEach(function (k) {
        var next = incoming[k];
        var prev = resolved[k];
        if (!next || typeof next !== 'object') {
          resolved[k] = next;
          return;
        }
        resolved[k] = Object.assign({}, (prev && typeof prev === 'object') ? prev : {}, next);
        if (!Object.prototype.hasOwnProperty.call(next, 'items') && prev && Array.isArray(prev.items)) {
          resolved[k].items = prev.items;
        }
      });
    }

    function renderComparisonLists() {
      var contextBase = { fields: {}, payload: {}, resolved: resolved };
      (schema.fields || []).forEach(function (field) {
        if (!field || !field.name) return;
        if (field.type === 'heading' || field.type === 'html' || field.type === 'comparison_list') return;
        contextBase.fields[field.name] = fieldValue(field.name);
        contextBase.payload[field.name] = contextBase.fields[field.name];
      });

      (schema.fields || []).forEach(function (field) {
        if (!field || field.type !== 'comparison_list' || !field.name) return;
        var el = form.querySelector('[data-vforms-comparison-list="' + field.name + '"]');
        if (!el) return;

        var cfg = field;
        try {
          var raw = el.getAttribute('data-vforms-comparison-config');
          if (raw) cfg = Object.assign({}, field, JSON.parse(raw));
        } catch (e) {}

        var source = cfg.source_field || '';
        var items = (resolved[source] && Array.isArray(resolved[source].items)) ? resolved[source].items : [];
        el.innerHTML = '';
        el.className = TW.comparisonList;

        if (!items.length) {
          var empty = document.createElement('li');
          empty.className = TW.comparisonEmpty;
          empty.textContent = cfg.empty_text || '';
          el.appendChild(empty);
          return;
        }

        var left = resolveToken(cfg.compare_left || '', contextBase);
        var metaKey = cfg.compare_meta || 'required_level';
        var op = cfg.operator || 'gte';

        items.forEach(function (item) {
          if (!item || typeof item !== 'object') return;
          var right = pathGet(item, 'meta.' + metaKey);
          var passed = evaluateComparison(left, op, right);
          var rowCtx = Object.assign({}, contextBase, {
            item: item,
            left: left,
            right: right,
          });
          var text = resolveToken(passed ? (cfg.row_pass || '') : (cfg.row_fail || ''), rowCtx);
          var li = document.createElement('li');
          li.className = passed ? TW.comparisonRowPass : TW.comparisonRowFail;
          li.textContent = text;
          el.appendChild(li);
        });
      });
    }

    function isTruthy(value) {
      if (value === true || value === 1) return true;
      if (value === false || value === 0 || value == null || value === '') return false;
      var s = String(value).toLowerCase();
      return s === '1' || s === 'true' || s === 'yes' || s === 'on';
    }

    function evalVisibilityRule(rule, payload) {
      if (!rule || !rule.field) return true;
      var actual = payload[rule.field];
      var expected = rule.value;
      var op = String(rule.operator || 'eq').toLowerCase();
      if (op === 'is_empty') return !actual && actual !== 0;
      if (op === 'is_not_empty') return !!(actual || actual === 0);
      if (op === 'is_true') return isTruthy(actual);
      if (op === 'is_false') return !isTruthy(actual);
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
          wrap.classList.remove('hidden');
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
        wrap.classList.toggle('hidden', !visible);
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
        mergeResolved(result.data.resolved);
      }
      renderComparisonLists();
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

    collectPayload().then(function (payload) {
      applyVisibility(payload);
      renderComparisonLists();
    });

    form.addEventListener('change', function (e) {
      collectPayload().then(function (payload) {
        applyVisibility(payload);
        renderComparisonLists();
      });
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
          chip.className = TW.tagsChip;
          chip.textContent = item.label || item.value;
          var remove = document.createElement('button');
          remove.type = 'button';
          remove.className = TW.tagsChipRemove;
          remove.setAttribute('aria-label', 'Remove');
          remove.textContent = '×';
          remove.addEventListener('click', function () {
            selected = selected.filter(function (s) { return String(s.value) !== String(item.value); });
            syncTagsUi();
            setFieldError(field.name, '', '');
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

        renderComparisonLists();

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
        setFieldError(field.name, '', '');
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
      var listEl = typeaheadRoot ? typeaheadRoot.querySelector('[role="listbox"]') : null;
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
          btn.className = i === activeIndex ? TW.typeaheadOptionActive : TW.typeaheadOption;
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
          empty.className = TW.typeaheadEmpty;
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
          btn.className = TW.typeaheadOption;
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
          } else if (typeof next === 'boolean') {
            el.value = next ? '1' : '0';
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
        var sourceField = (schema.fields || []).find(function (f) { return f && f.name === fieldName; });
        var value = fieldValue(fieldName);
        if (Array.isArray(value) && value.length === 0) {
          value = '';
        }
        vbtn.disabled = true;
        var payload = await collectPayload();
        payload[fieldName] = value;
        var result = await api(verifyUrl, {
          field: fieldName,
          value: value,
          payload: payload,
          run_checks: vbtn.getAttribute('data-vforms-verify-run-checks') !== '0',
          page_path: window.location.pathname,
        });
        if (result.data.resolved) mergeResolved(result.data.resolved);
        renderComparisonLists();
        var resolvedRow = result.data.resolved && result.data.resolved[fieldName];
        if (resolvedRow && resolvedRow.meta && sourceField && sourceField.type !== 'tags') {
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
            } else if (typeof next === 'boolean') {
              el.value = next ? '1' : '0';
            } else {
              el.value = String(next);
            }
          });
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
      if (result.data.resolved) mergeResolved(result.data.resolved);
      renderComparisonLists();
      if (result.ok) {
        clearAllFieldErrors();
        setFormMessage(result.data.message || 'OK', 'ok');
        setProgressionBlocked(false);
      } else {
        applyErrorPayload(Object.assign({}, result.data, { ok: false }), { keepSuccessMessage: true });
        if (result.data.blocked) setProgressionBlocked(true);
      }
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
        if (result.data.resolved) mergeResolved(result.data.resolved);
        renderComparisonLists();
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

    var form = mount.querySelector('form[data-vforms-form-id], form[data-vforms-form-nav]');
    if (shouldRebuildForm(form, schema)) {
      form = buildFormFromSchema(schema, endpoints);
      mount.innerHTML = '';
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
          tabs.forEach(function (t) {
            var on = t === tab;
            t.className = on ? TW.tabActive : TW.tab;
            t.setAttribute('data-vforms-tab-active', on ? '1' : '0');
          });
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
    var submit = form.querySelector('[data-vforms-form-submit]');
    var labels = form.querySelectorAll('[data-vforms-form-step-label]');

    function show(i) {
      idx = i;
      panels.forEach(function (panel, n) { panel.hidden = n !== idx; });
      labels.forEach(function (label, n) {
        var on = n === idx;
        label.className = on ? TW.stepActive : TW.step;
        label.setAttribute('data-vforms-step-active', on ? '1' : '0');
        var indexEl = label.querySelector('[data-vforms-step-index]');
        if (indexEl) indexEl.className = on ? TW.stepIndexActive : TW.stepIndex;
      });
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
