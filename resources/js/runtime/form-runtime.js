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
    form: 'vforms-form block w-full box-border text-vp-text-1 text-inherit leading-relaxed',
    grid: 'vforms-form-grid grid grid-cols-1 md:grid-cols-6 gap-5 m-0 w-full',
    field: 'vforms-form-field min-w-0 flex flex-col items-stretch gap-2',
    fieldFull: 'vforms-form-field--full col-span-1 md:col-span-6 w-full',
    fieldHalf: 'vforms-form-field--half col-span-1 md:col-span-3 w-full',
    fieldThird: 'vforms-form-field--third col-span-1 md:col-span-2 w-full',
    fieldTwoThirds: 'vforms-form-field--two_thirds col-span-1 md:col-span-4 w-full',
    label: 'vforms-form-label block w-full m-0 font-semibold text-vp-text-1',
    req: 'vforms-form-req text-red-500',
    control: 'vforms-form-control block w-full min-h-11 rounded-lg border border-solid border-vp-divider bg-vp-bg-elv px-3 py-2.5 text-inherit focus:outline focus:outline-2 focus:outline-offset-1 focus:border-vp-brand-2',
    controlInfo: 'vforms-form-control vforms-form-control--info block w-full min-h-11 rounded-lg border border-solid border-vp-divider bg-vp-bg-elv px-3 py-2.5 font-medium focus:outline-none resize-none',
    checkboxInput: 'vforms-checkbox-input size-4 rounded border-vp-divider text-vp-brand-2 focus:ring-2 focus:ring-vp-brand-2',
    radioInput: 'vforms-radio-input size-4 border-vp-divider text-vp-brand-2 focus:ring-2 focus:ring-vp-brand-2',
    checkRow: 'vforms-check-row relative flex gap-x-3 w-full max-w-full',
    checkControl: 'vforms-check-control flex h-6 shrink-0 items-center',
    checkCopy: 'vforms-check-copy min-w-0 flex-1 leading-normal',
    checkLabel: 'vforms-check-label font-medium text-vp-text-1',
    checkDescription: 'vforms-check-description text-vp-text-2',
    help: 'vforms-form-help block w-full m-0 text-vp-text-2',
    fieldError: 'vforms-form-field-error block w-full m-0 text-red-700',
    fieldErrorOk: 'vforms-form-field-error block w-full m-0 text-green-700',
    verifyStatus: 'vforms-form-verify-status block w-full m-0 text-vp-text-2',
    intro: 'vforms-form-intro m-0 mb-5 text-vp-text-2',
    outro: 'vforms-form-outro m-0 mt-5 text-vp-text-2',
    heading: 'vforms-form-heading m-0 font-bold text-vp-text-1',
    actions: 'vforms-form-actions flex flex-wrap gap-3 mt-6 items-center w-full',
    btnPrimary: 'vforms-form-btn vforms-form-btn--primary appearance-none border border-transparent rounded-lg px-4 py-2.5 font-semibold cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed text-white',
    btnGhost: 'vforms-form-btn vforms-form-btn--ghost appearance-none border rounded-lg px-4 py-2.5 font-semibold cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed',
    message: 'vforms-form-message vforms-form-message--box mt-4',
    messageOk: 'vforms-form-message vforms-form-message--box mt-4 text-green-800',
    messageError: 'vforms-form-message vforms-form-message--box mt-4 text-red-800',
    messageInfo: 'vforms-form-message vforms-form-message--box mt-4 text-blue-800',
    messageBlocked: 'vforms-form-message vforms-form-message--box mt-4 text-amber-900',
    result: 'vforms-form-result',
    resultHeader: 'vforms-form-result__header',
    resultIcon: 'vforms-form-result__icon',
    resultTitle: 'vforms-form-result__title',
    resultBody: 'vforms-form-result__body',
    resultMessage: 'vforms-form-result__message',
    resultMeta: 'vforms-form-result__meta',
    resultLocked: 'vforms-form-result__locked',
    resultActions: 'vforms-form-result__actions',
    resultAgain: 'vforms-form-result__again vforms-form-btn vforms-form-btn--primary appearance-none border border-transparent rounded-lg px-4 py-2.5 font-semibold cursor-pointer text-white',
    honeypot: 'vforms-form-honeypot absolute -left-[9999px] h-px w-px overflow-hidden',
    fieldFull: 'vforms-form-field--full col-span-1 md:col-span-6 w-full',
    tabs: 'vforms-form-tabs flex flex-wrap gap-2 m-0 mb-5 w-full',
    tab: 'vforms-form-tab appearance-none border border-vp-divider bg-vp-bg-elv rounded-full px-3.5 py-1.5 cursor-pointer text-vp-text-2',
    tabActive: 'vforms-form-tab is-active appearance-none border border-vp-brand-2 bg-vp-brand-2 rounded-full px-3.5 py-1.5 cursor-pointer text-white',
    steps: 'vforms-form-steps',
    step: 'vforms-form-step',
    stepActive: 'vforms-form-step is-active',
    stepIndex: 'vforms-form-step__index',
    stepIndexActive: 'vforms-form-step__index',
    panel: 'vforms-form-panel block w-full',
    panelDesc: 'vforms-form-panel__desc m-0 mb-5 text-vp-text-2 col-span-1 md:col-span-6 w-full',
    verifyRow: 'vforms-form-verify flex flex-nowrap gap-2 items-stretch w-full min-w-0',
    radios: 'vforms-form-radios flex flex-row flex-nowrap gap-3 w-full overflow-x-auto',
    tags: 'vforms-tags flex flex-col gap-2 w-full',
    tagsChips: 'vforms-tags__chips flex flex-wrap gap-1.5 min-h-0',
    tagsChip: 'vforms-tags__chip inline-flex items-center gap-1.5 px-2 py-1 rounded-md font-medium bg-vp-gray-soft text-vp-brand-1 border border-vp-divider',
    tagsChipRemove: 'vforms-tags__chip-remove appearance-none border-0 bg-transparent text-vp-brand-1/70 hover:text-vp-brand-1 cursor-pointer p-0 leading-none',
    tagsValues: 'vforms-tags__values hidden',
    typeahead: 'vforms-typeahead relative w-full',
    typeaheadList: 'vforms-typeahead__list absolute z-40 left-0 right-0 top-[calc(100%+0.25rem)] m-0 p-1 list-none max-h-64 overflow-auto border border-vp-divider rounded-lg bg-vp-bg-elv shadow-lg',
    typeaheadOption: 'vforms-typeahead__option block w-full text-left border-0 bg-transparent rounded-md px-2.5 py-1.5 text-inherit cursor-pointer',
    typeaheadOptionActive: 'vforms-typeahead__option is-active block w-full text-left border-0 rounded-md px-2.5 py-1.5 cursor-pointer',
    typeaheadEmpty: 'vforms-typeahead__empty px-2.5 py-2 text-vp-text-2',
    htmlBlock: 'vforms-form-html w-full text-vp-text-2',
    comparisonList: 'vforms-comparison-list w-full overflow-x-auto',
    comparisonTable: 'vforms-comparison-table w-full border-collapse text-left',
    comparisonThead: 'vforms-comparison-thead border-b border-vp-divider font-semibold uppercase tracking-wide text-vp-text-2',
    comparisonTh: 'vforms-comparison-th px-3 py-2 font-semibold',
    comparisonTd: 'vforms-comparison-td px-3 py-2.5 align-middle text-vp-text-1',
    comparisonRowPass: 'vforms-comparison-row vforms-comparison-row--pass border-b border-vp-divider bg-green-50/60',
    comparisonRowFail: 'vforms-comparison-row vforms-comparison-row--fail border-b border-vp-divider bg-red-50/60',
    comparisonRowBypass: 'vforms-comparison-row vforms-comparison-row--bypass border-b border-vp-divider bg-amber-50/70',
    comparisonResultPass: 'vforms-comparison-result vforms-comparison-result--pass font-medium text-green-800',
    comparisonResultFail: 'vforms-comparison-result vforms-comparison-result--fail font-medium text-red-800',
    comparisonResultBypass: 'vforms-comparison-result vforms-comparison-result--bypass font-medium text-amber-800',
    comparisonEmpty: 'vforms-comparison-empty vforms-form-message--box m-0 text-blue-800',
    comparisonListRowPass: 'vforms-comparison-row vforms-comparison-row--pass flex gap-3 items-start rounded-lg border border-green-200 bg-green-50 px-3 py-2.5 text-green-900',
    comparisonListRowFail: 'vforms-comparison-row vforms-comparison-row--fail flex gap-3 items-start rounded-lg border border-red-200 bg-red-50 px-3 py-2.5 text-red-900',
    comparisonListRowBypass: 'vforms-comparison-row vforms-comparison-row--bypass flex gap-3 items-start rounded-lg border border-amber-200 bg-amber-50 px-3 py-2.5 text-amber-900',
    repeater: 'vforms-repeater flex flex-col gap-3 w-full',
    repeaterRows: 'vforms-repeater__rows flex flex-col gap-3',
    repeaterRow: 'vforms-repeater__row rounded-lg border border-solid border-vp-divider bg-vp-bg-elv p-3 flex flex-col gap-3',
    repeaterRowHead: 'vforms-repeater__row-head flex items-center justify-between gap-2',
    repeaterRowTitle: 'vforms-repeater__row-title text-sm font-semibold text-vp-text-1',
    repeaterSubgrid: 'vforms-repeater__subgrid grid grid-cols-1 md:grid-cols-2 gap-3',
    repeaterSubfield: 'vforms-repeater__subfield flex flex-col gap-1',
    repeaterAdd: 'vforms-repeater__add self-start',
    repeaterRemove: 'vforms-repeater__remove',
    calculated: 'vforms-calculated vforms-form-control block w-full min-h-11 rounded-lg border border-solid border-vp-divider bg-vp-bg-elv px-3 py-2.5 font-medium text-vp-text-1 cursor-default',
  };

  function fieldWidthClass(width) {
    switch (width) {
      case 'half': return TW.fieldHalf;
      case 'third': return TW.fieldThird;
      case 'two_thirds': return TW.fieldTwoThirds;
      default: return TW.fieldFull;
    }
  }

  function uiLabels(schema) {
    var ui = (schema && schema.ui) || {};
    var settings = (schema && schema.settings) || {};
    return {
      back: ui.back || 'Back',
      continue: ui.continue || 'Continue',
      submit: settings.submit_label || ui.submit || 'Submit',
      blocked: ui.blocked || 'Blocked',
      verified: ui.verified || 'Verified.',
      verifyError: ui.verify_error || 'Could not verify this value.',
      submitAnother: ui.submit_another || 'Submit Another Response',
      submittedOn: ui.submitted_on || 'Submitted on :date at :time',
      formLocked: ui.form_locked || 'This form is locked. You cannot submit again.',
    };
  }

  function bypassFieldsActive(cfg, payload) {
    var keys = Array.isArray(cfg.bypass_fields) ? cfg.bypass_fields.slice() : [];
    if (cfg.bypass_field) keys.push(cfg.bypass_field);
    for (var i = 0; i < keys.length; i++) {
      var key = keys[i];
      if (!key) continue;
      var value = payload[key];
      if (value === true || value === 1 || value === '1' || value === 'true' || value === 'on' || value === 'yes') {
        return true;
      }
    }
    return false;
  }

  function comparisonStatus(passed, bypass) {
    if (passed) return 'pass';
    if (bypass) return 'bypass';
    return 'fail';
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

  /**
   * Named controls for a real <form> or nestable div[role=form] (Builder preview).
   * HTMLFormElement.elements is missing on nestable shells — query by name instead.
   */
  function namedControls(root, name) {
    if (!root || !name) return null;
    if (root.tagName === 'FORM' && root.elements) {
      var fromForm = typeof root.elements.namedItem === 'function'
        ? root.elements.namedItem(name)
        : root.elements[name];
      if (fromForm) return fromForm;
    }
    var safe = String(name).replace(/\\/g, '\\\\').replace(/"/g, '\\"');
    var list = root.querySelectorAll('[name="' + safe + '"]');
    if (!list.length) return null;
    return list.length === 1 ? list[0] : list;
  }

    function asControlList(els) {
      if (!els) return [];
      if (els.length && !els.type) return Array.prototype.slice.call(els);
      return [els];
    }

  function resolveToken(template, context) {
    if (template == null) return '';
    var raw = resolveConditionals(String(template), context);
    var only = raw.match(/^\{\{\s*([^}]+?)\s*\}\}$/);
    if (only) {
      var innerOnly = only[1].trim();
      if (innerOnly.charAt(0) === '#' || innerOnly === 'else' || innerOnly.charAt(0) === '/') {
        return '';
      }
      var v = pathGet(context, innerOnly);
      return v == null ? '' : v;
    }
    return raw.replace(/\{\{\s*([^}]+?)\s*\}\}/g, function (_, path) {
      var inner = String(path).trim();
      if (inner.charAt(0) === '#' || inner === 'else' || inner.charAt(0) === '/') {
        return '';
      }
      var val = pathGet(context, inner);
      if (val == null) return '';
      if (typeof val === 'object') {
        try { return JSON.stringify(val); } catch (e) { return ''; }
      }
      return String(val);
    });
  }

  /**
   * Mirror TokenResolver::resolveConditionals — {{#if left op right}}…{{else}}…{{/if}}
   */
  function resolveConditionals(value, context) {
    var raw = String(value == null ? '' : value);
    var previous = null;
    var guard = 0;
    while (previous !== raw && guard < 20) {
      previous = raw;
      guard += 1;
      // Fresh regex each pass — avoid /g lastIndex sticking across iterations.
      var blockRe = /\{\{\s*#if\s+([^}]+?)\s*\}\}([\s\S]*?)\{\{\s*\/if\s*\}\}/;
      raw = raw.replace(blockRe, function (_, cond, body) {
        var parts = String(body).split(/\{\{\s*else\s*\}\}/);
        var thenPart = parts[0] == null ? '' : parts[0];
        var elsePart = parts[1] == null ? '' : parts.slice(1).join('{{else}}');
        return evaluateTemplateCondition(String(cond).trim(), context) ? thenPart : elsePart;
      });
    }
    return raw;
  }

  function resolveConditionOperand(raw, context) {
    if (raw == null) return null;
    var s = String(raw).trim().replace(/^["']|["']$/g, '');
    if (s === '') return null;
    if (s === 'today' || /^(fields|resolved|form|payload|meta|item)\./.test(s)) {
      return pathGet(context, s);
    }
    var wrapped = s.match(/^\{\{\s*([^}]+?)\s*\}\}$/);
    if (wrapped) return pathGet(context, wrapped[1].trim());
    if (/^-?\d+(\.\d+)?$/.test(s)) return s.indexOf('.') >= 0 ? parseFloat(s) : parseInt(s, 10);
    var lower = s.toLowerCase();
    if (lower === 'true') return true;
    if (lower === 'false') return false;
    if (lower === 'null') return null;
    return s;
  }

  function evaluateTemplateCondition(condition, context) {
    var m = String(condition || '').trim().match(/^(\S+)(?:\s+(\S+)(?:\s+(.+))?)?$/);
    if (!m) return false;
    var leftPath = String(m[1] || '').replace(/^[{}\s]+|[{}\s]+$/g, '');
    var op = m[2] ? String(m[2]).toLowerCase() : 'is_true';
    var rightRaw = m[3] != null ? String(m[3]).trim() : null;
    var left = pathGet(context, leftPath);
    var unary = ['is_null', 'is_not_null', 'is_empty', 'is_not_empty', 'is_true', 'is_false'];
    if (!m[2]) op = 'is_true';
    if (op === '==') op = 'eq';
    if (op === '!=') op = 'neq';
    var right = null;
    if (unary.indexOf(op) === -1) {
      right = resolveConditionOperand(rightRaw, context);
    }
    if (op === 'is_true') {
      return !!(left === true || left === 1
        || String(left == null ? '' : left).toLowerCase() === '1'
        || String(left == null ? '' : left).toLowerCase() === 'true'
        || String(left == null ? '' : left).toLowerCase() === 'yes'
        || String(left == null ? '' : left).toLowerCase() === 'on');
    }
    if (op === 'is_false') {
      return !(left === true || left === 1
        || String(left == null ? '' : left).toLowerCase() === '1'
        || String(left == null ? '' : left).toLowerCase() === 'true'
        || String(left == null ? '' : left).toLowerCase() === 'yes'
        || String(left == null ? '' : left).toLowerCase() === 'on');
    }
    if (op === 'is_null') return left == null;
    if (op === 'is_not_null') return left != null;
    if (op === 'is_empty') {
      if (Array.isArray(left)) return left.length === 0;
      return !left && left !== 0;
    }
    if (op === 'is_not_empty') {
      if (Array.isArray(left)) return left.length > 0;
      return !!(left || left === 0);
    }
    return evaluateComparison(left, op, right);
  }

  /** Mirror FormStepLabels::forStepper — drop "1. " / "1Studente" so the badge is not duplicated. */
  function stepDisplayLabel(label) {
    var trimmed = String(label == null ? '' : label).trim();
    if (!trimmed) return '';
    var stripped = trimmed.replace(/^\d+(?:\s*[\.\)\:\-\u2013\u2014]\s*|\s+|(?=[A-Za-z\u00C0-\u024F]))/, '');
    return stripped !== '' ? stripped : trimmed;
  }

  function stringifyExtraCell(value) {
    if (value == null) return '';
    if (typeof value === 'object') {
      try { return JSON.stringify(value); } catch (e) { return ''; }
    }
    return String(value).trim();
  }

  function evaluateExtraColumnRule(rule, rowCtx) {
    if (!rule) return false;
    var left = resolveToken(rule.left == null ? '' : String(rule.left), rowCtx);
    var right = (rule.right == null || rule.right === '')
      ? null
      : resolveToken(String(rule.right), rowCtx);
    var op = String(rule.operator || 'eq').toLowerCase();
    var truthy = (left === true || left === 1
      || String(left == null ? '' : left).toLowerCase() === '1'
      || String(left == null ? '' : left).toLowerCase() === 'true'
      || String(left == null ? '' : left).toLowerCase() === 'yes'
      || String(left == null ? '' : left).toLowerCase() === 'on');
    if (op === 'is_true') return truthy;
    if (op === 'is_false') return !truthy;
    if (op === 'is_null') return left == null || left === '';
    if (op === 'is_not_null') return !(left == null || left === '');
    if (op === 'is_empty') {
      if (Array.isArray(left)) return left.length === 0;
      return !left && left !== 0;
    }
    if (op === 'is_not_empty') {
      if (Array.isArray(left)) return left.length > 0;
      return !!(left || left === 0);
    }
    return evaluateComparison(left, op, right);
  }

  function ruleAppliesToStatus(rule, status) {
    var when = String((rule && rule.when_status) || '').trim().toLowerCase();
    if (!when) return true;
    return when.split(',').map(function (s) { return s.trim(); }).filter(Boolean).indexOf(status) !== -1;
  }

  /**
   * comparison_list extra columns: value_pass/fail/bypass + optional value_rules.
   * Mirrors ComparisonExtraColumnResolver (PHP).
   */
  function resolveExtraColumnCell(col, status, rowCtx) {
    if (!col || typeof col !== 'object') return '';
    var statusKey = status === 'pass' || status === 'bypass' || status === 'fail'
      ? ('value_' + status)
      : 'value_fail';
    var baseTpl = String(col[statusKey] || '').trim();
    if (!baseTpl) baseTpl = String(col.value || '').trim();
    var base = stringifyExtraCell(resolveToken(baseTpl, rowCtx));
    var parts = [];
    var rules = Array.isArray(col.value_rules) ? col.value_rules : [];
    rules.forEach(function (rule) {
      if (!rule || typeof rule !== 'object') return;
      if (!ruleAppliesToStatus(rule, status)) return;
      if (!evaluateExtraColumnRule(rule, rowCtx)) return;
      var text = stringifyExtraCell(resolveToken(String(rule.value || ''), rowCtx));
      if (!text) return;
      if (String(rule.mode || 'append').toLowerCase() === 'replace') {
        base = text;
        parts = [];
        return;
      }
      parts.push(text);
    });
    var out = [];
    if (base) out.push(base);
    parts.forEach(function (part) {
      if (part && out.indexOf(part) === -1) out.push(part);
    });
    return out.join('; ');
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

  function analyticsSessionId() {
    var key = 'vforms_session';
    try {
      var existing = sessionStorage.getItem(key);
      if (existing && /^[a-zA-Z0-9_-]{8,64}$/.test(existing)) {
        return existing;
      }
      var id = (window.crypto && crypto.randomUUID
        ? crypto.randomUUID().replace(/-/g, '')
        : (String(Date.now()) + Math.random().toString(36).slice(2)))
        .slice(0, 32);
      sessionStorage.setItem(key, id);
      return id;
    } catch (e) {
      return String(Date.now()) + 'x';
    }
  }

  /**
   * Track only real fill contexts: public/site/embed/voodbuilder pages, and
   * Filament “Fill forms”. Skip Builder preview / Edit form mounts.
   */
  function analyticsAllowed(trackingRoot, form) {
    if (!trackingRoot && !form) return false;
    var root = trackingRoot || form;
    if (root.getAttribute('data-vforms-track') === '0') return false;
    if (root.getAttribute('data-vforms-builder-preview') === '1') return false;
    if (root.closest && root.closest('[data-vforms-builder-preview]')) return false;
    if (form && form.getAttribute('data-vforms-nestable') === '1') return false;
    if (root.closest && root.closest('.gjs-frame, .gjs-cv-canvas, [data-voodbuilder-editor], [data-vforms-editor]')) {
      return false;
    }
    var channel = root.getAttribute('data-vforms-forms-channel') || '';
    if (channel === 'admin') {
      return root.getAttribute('data-vforms-track') === '1'
        || root.getAttribute('data-vforms-analytics-context') === 'fill';
    }
    return true;
  }

  /** Deduplicate view/start across remounts / double script loads in one tab session. */
  function analyticsEventAlreadySent(eventName, formId, sessionId) {
    if (eventName !== 'view' && eventName !== 'start') return false;
    var mem = window.__vformsAnalyticsSent || (window.__vformsAnalyticsSent = {});
    var key = eventName + ':' + String(formId || '') + ':' + String(sessionId || '');
    if (mem[key]) return true;
    try {
      var storageKey = 'vforms_analytics_' + key;
      if (sessionStorage.getItem(storageKey) === '1') {
        mem[key] = 1;
        return true;
      }
      sessionStorage.setItem(storageKey, '1');
    } catch (e) {
      // sessionStorage unavailable — still dedupe in-memory for this page life.
    }
    mem[key] = 1;
    return false;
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

    var combo = document.createElement('div');
    combo.className = TW.typeahead;
    combo.setAttribute('data-vforms-tags-combobox', '');

    var picker = document.createElement('input');
    picker.type = 'text';
    picker.className = TW.control;
    picker.id = 'vforms-form-' + field.name;
    picker.placeholder = field.placeholder || 'Search and add…';
    picker.autocomplete = 'off';
    picker.setAttribute('inputmode', 'search');
    picker.setAttribute('data-vforms-tags-picker', '');
    picker.setAttribute('role', 'combobox');
    picker.setAttribute('aria-autocomplete', 'list');
    picker.setAttribute('aria-expanded', 'false');
    if (field.required) picker.required = true;

    var list = document.createElement('ul');
    list.className = TW.typeaheadList;
    list.setAttribute('role', 'listbox');
    list.setAttribute('data-vforms-tags-list', '');
    list.hidden = true;

    combo.appendChild(picker);
    combo.appendChild(list);

    var values = document.createElement('div');
    values.className = TW.tagsValues;
    values.setAttribute('data-vforms-tags-values', '');

    root.appendChild(chips);
    root.appendChild(combo);
    root.appendChild(values);
    return root;
  }

  function parseRepeaterConfig(field, root) {
    var cfg = {
      subfields: (field && field.subfields) || [],
      min_rows: field && field.min_rows != null ? Number(field.min_rows) : 0,
      max_rows: field && field.max_rows != null ? Number(field.max_rows) : 20,
      add_label: (field && field.add_label) || 'Add row',
      item_label: (field && field.item_label) || 'Row',
    };
    if (root) {
      var raw = root.getAttribute('data-vforms-repeater-config');
      if (raw) {
        try {
          var parsed = JSON.parse(raw);
          if (parsed && typeof parsed === 'object') {
            if (Array.isArray(parsed.subfields)) cfg.subfields = parsed.subfields;
            if (parsed.min_rows != null) cfg.min_rows = Number(parsed.min_rows);
            if (parsed.max_rows != null) cfg.max_rows = Number(parsed.max_rows);
            if (parsed.add_label) cfg.add_label = parsed.add_label;
            if (parsed.item_label) cfg.item_label = parsed.item_label;
          }
        } catch (e) {}
      }
    }
    if (!cfg.max_rows || cfg.max_rows < 1) cfg.max_rows = 20;
    return cfg;
  }

  function buildRepeaterSubInput(fieldName, sub, rowIndex) {
    var subName = sub.name;
    var inputName = fieldName + '[' + rowIndex + '][' + subName + ']';
    var type = sub.type || 'text';
    var el;
    if (type === 'textarea') {
      el = document.createElement('textarea');
      el.rows = Number((sub.attrs && sub.attrs.rows) || 3);
    } else if (type === 'select') {
      el = document.createElement('select');
      var empty = document.createElement('option');
      empty.value = '';
      empty.textContent = sub.placeholder || '—';
      el.appendChild(empty);
      (sub.options || []).forEach(function (opt) {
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
      el.type = type === 'number' ? 'number' : (type === 'email' ? 'email' : (type === 'date' ? 'date' : (type === 'url' ? 'url' : (type === 'tel' ? 'tel' : 'text'))));
    }
    el.name = inputName;
    el.className = TW.control;
    el.setAttribute('data-vforms-repeater-sub', subName);
    if (sub.required) el.required = true;
    if (sub.placeholder && el.placeholder !== undefined) el.placeholder = sub.placeholder;
    return el;
  }

  function buildRepeaterRow(field, cfg, rowIndex) {
    var row = document.createElement('div');
    row.className = TW.repeaterRow;
    row.setAttribute('data-vforms-repeater-row', String(rowIndex));

    var head = document.createElement('div');
    head.className = TW.repeaterRowHead;
    var title = document.createElement('span');
    title.className = TW.repeaterRowTitle;
    title.setAttribute('data-vforms-repeater-row-title', '');
    title.textContent = (cfg.item_label || 'Row') + ' ' + (rowIndex + 1);
    head.appendChild(title);
    var removeBtn = document.createElement('button');
    removeBtn.type = 'button';
    removeBtn.className = TW.btnGhost + ' ' + TW.repeaterRemove;
    removeBtn.setAttribute('data-vforms-repeater-remove', '');
    removeBtn.textContent = 'Remove';
    head.appendChild(removeBtn);
    row.appendChild(head);

    var grid = document.createElement('div');
    grid.className = TW.repeaterSubgrid;
    (cfg.subfields || []).forEach(function (sub) {
      if (!sub || !sub.name) return;
      var wrap = document.createElement('div');
      wrap.className = TW.repeaterSubfield;
      if (sub.type !== 'checkbox' && sub.type !== 'hidden') {
        var lbl = document.createElement('label');
        lbl.className = TW.label + ' text-sm';
        lbl.textContent = sub.label || sub.name;
        if (sub.required) {
          var star = document.createElement('span');
          star.className = TW.req;
          star.textContent = ' *';
          lbl.appendChild(star);
        }
        wrap.appendChild(lbl);
      }
      wrap.appendChild(buildRepeaterSubInput(field.name, sub, rowIndex));
      grid.appendChild(wrap);
    });
    row.appendChild(grid);
    return row;
  }

  function buildRepeater(field) {
    var root = document.createElement('div');
    root.className = TW.repeater;
    root.setAttribute('data-vforms-repeater', field.name);
    var cfg = parseRepeaterConfig(field, null);
    root.setAttribute('data-vforms-repeater-config', JSON.stringify(cfg));

    var rows = document.createElement('div');
    rows.className = TW.repeaterRows;
    rows.setAttribute('data-vforms-repeater-rows', '');
    root.appendChild(rows);

    var addBtn = document.createElement('button');
    addBtn.type = 'button';
    addBtn.className = TW.btnGhost + ' ' + TW.repeaterAdd;
    addBtn.setAttribute('data-vforms-repeater-add', '');
    addBtn.textContent = cfg.add_label || 'Add row';
    root.appendChild(addBtn);

    return root;
  }

  function collectRepeaterValue(root) {
    var out = [];
    root.querySelectorAll('[data-vforms-repeater-row]').forEach(function (row) {
      var item = {};
      row.querySelectorAll('[data-vforms-repeater-sub]').forEach(function (el) {
        var key = el.getAttribute('data-vforms-repeater-sub');
        if (!key) return;
        if (el.type === 'checkbox') {
          item[key] = !!el.checked;
        } else {
          item[key] = el.value;
        }
      });
      if (Object.keys(item).length) out.push(item);
    });
    return out;
  }

  function evaluateCalculatedFormula(formula, context) {
    if (!formula) return '';
    var expr = String(formula);
    expr = expr.replace(/\b(sum|min|max|age)\s*\(([^)]*)\)/gi, function (_, fn, argsRaw) {
      var fnName = String(fn).toLowerCase();
      var args = String(argsRaw).split(',').map(function (a) { return a.trim(); }).filter(Boolean);
      if (fnName === 'age') {
        var dVal = resolveToken(args[0] || '', context);
        if (!dVal) return '0';
        var d = new Date(String(dVal));
        if (isNaN(d.getTime())) return '0';
        var today = new Date();
        var age = today.getFullYear() - d.getFullYear();
        var m = today.getMonth() - d.getMonth();
        if (m < 0 || (m === 0 && today.getDate() < d.getDate())) age -= 1;
        return String(Math.max(0, age));
      }
      var nums = args.map(function (a) {
        var v = resolveToken(a, context);
        return isNaN(Number(v)) ? 0 : Number(v);
      });
      if (!nums.length) return '0';
      if (fnName === 'sum') return String(nums.reduce(function (a, b) { return a + b; }, 0));
      if (fnName === 'min') return String(Math.min.apply(null, nums));
      if (fnName === 'max') return String(Math.max.apply(null, nums));
      return '0';
    });
    expr = resolveToken(expr, context);
    expr = String(expr).trim();
    if (expr === '') return '';
    if (/^[\d\s+\-*/().]+$/.test(expr)) {
      try {
        var tokens = [];
        var i = 0;
        while (i < expr.length) {
          var ch = expr[i];
          if ((ch >= '0' && ch <= '9') || ch === '.') {
            var num = ch;
            while (i + 1 < expr.length && ((expr[i + 1] >= '0' && expr[i + 1] <= '9') || expr[i + 1] === '.')) {
              num += expr[++i];
            }
            tokens.push(num);
          } else if ('+-*/()'.indexOf(ch) >= 0) {
            tokens.push(ch);
          }
          i += 1;
        }
        var pos = 0;
        function parsePrimary() {
          if (tokens[pos] === '-') { pos += 1; return -parsePrimary(); }
          if (tokens[pos] === '+') { pos += 1; return parsePrimary(); }
          if (tokens[pos] === '(') {
            pos += 1;
            var v = parseAdd();
            if (tokens[pos] === ')') pos += 1;
            return v;
          }
          return Number(tokens[pos++]);
        }
        function parseMul() {
          var v = parsePrimary();
          while (pos < tokens.length && (tokens[pos] === '*' || tokens[pos] === '/')) {
            var op = tokens[pos++];
            var r = parsePrimary();
            v = op === '*' ? v * r : v / r;
          }
          return v;
        }
        function parseAdd() {
          var v = parseMul();
          while (pos < tokens.length && (tokens[pos] === '+' || tokens[pos] === '-')) {
            var op = tokens[pos++];
            var r = parseMul();
            v = op === '+' ? v + r : v - r;
          }
          return v;
        }
        var result = parseAdd();
        if (!isFinite(result)) return '';
        return String(Math.round(result * 10000) / 10000).replace(/\.?0+$/, function (m) { return m === '.' ? '' : m; });
      } catch (e) {
        return expr;
      }
    }
    return expr;
  }

  function buildCalculated(field) {
    var root = document.createElement('div');
    root.className = TW.calculated;
    root.setAttribute('data-vforms-calculated', field.name);
    root.setAttribute('data-vforms-calculated-formula', String(field.formula || ''));
    var display = document.createElement('span');
    display.setAttribute('data-vforms-calculated-display', '');
    display.textContent = '—';
    var hidden = document.createElement('input');
    hidden.type = 'hidden';
    hidden.name = field.name;
    hidden.value = '';
    hidden.setAttribute('data-vforms-calculated-value', '');
    root.appendChild(display);
    root.appendChild(hidden);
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
    var isInfo = field.ui === 'info';
    if (type === 'textarea') {
      el = document.createElement('textarea');
      el.rows = Number((field.attrs && field.attrs.rows) || (isInfo ? 1 : 4));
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
    el.className = type === 'checkbox'
      ? TW.checkboxInput
      : (isInfo ? TW.controlInfo : TW.control);
    if (field.attrs && typeof field.attrs === 'object') {
      Object.keys(field.attrs).forEach(function (key) {
        if (key === 'rows' || key === 'class') return;
        var val = field.attrs[key];
        if (val === false || val == null) return;
        if (val === true || val === '') {
          el.setAttribute(key, key);
          return;
        }
        el.setAttribute(key, String(val));
      });
    }
    return el;
  }

  function buildFieldEl(field) {
    var type = field.type || 'text';
    var wrap = document.createElement('div');
    wrap.className = TW.field + ' ' + fieldWidthClass(field.width || 'full');
    wrap.setAttribute('data-vforms-field', field.name);
    wrap.setAttribute('data-vforms-field-type', type);
    if (field.ui === 'info') {
      wrap.classList.add('vforms-form-field--info');
      wrap.setAttribute('data-vforms-ui', 'info');
    }
    if (field.step) wrap.setAttribute('data-vforms-field-step', field.step);
    if (field.data_source) wrap.setAttribute('data-vforms-data-source', field.data_source);
    if (field.data_source_mode) wrap.setAttribute('data-vforms-data-source-mode', field.data_source_mode);
    if (field.visibility) {
      wrap.setAttribute('data-vforms-visibility-mode', (field.visibility.mode || 'always'));
      wrap.setAttribute('data-vforms-visibility', JSON.stringify(field.visibility));
      if ((field.visibility.mode || 'always') === 'when') {
        wrap.classList.add('hidden');
        wrap.classList.add('vforms-form-field--hidden');
      }
    }
    if (field.display_template) {
      wrap.setAttribute('data-vforms-display-template', String(field.display_template));
      try {
        wrap.setAttribute('data-vforms-display-template-b64', btoa(unescape(encodeURIComponent(String(field.display_template)))));
      } catch (e) {}
    }

    if (type === 'hidden') {
      wrap.className = 'vforms-form-field--hidden hidden';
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
      html.innerHTML = field.content || field.default || field.help || '';
      wrap.appendChild(html);
      return wrap;
    }

    if (type === 'comparison_list') {
      var clLabel = document.createElement('label');
      clLabel.className = TW.label;
      clLabel.textContent = field.label || field.name;
      wrap.appendChild(clLabel);
      var box = document.createElement('div');
      box.className = TW.comparisonList;
      box.setAttribute('data-vforms-comparison-list', field.name);
      var empty = document.createElement('p');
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

    if (type === 'repeater') {
      wrap.appendChild(buildRepeater(field));
      if (field.help) {
        var repHelp = document.createElement('p');
        repHelp.className = TW.help;
        repHelp.textContent = field.help;
        wrap.appendChild(repHelp);
      }
      return wrap;
    }

    if (type === 'calculated') {
      wrap.appendChild(buildCalculated(field));
      if (field.help) {
        var calcHelp = document.createElement('p');
        calcHelp.className = TW.help;
        calcHelp.textContent = field.help;
        wrap.appendChild(calcHelp);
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
      input.className = field.ui === 'info' ? TW.controlInfo : TW.control;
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

  function buildResultPanel(labels) {
    labels = labels || {};
    var result = document.createElement('div');
    result.className = TW.result;
    result.hidden = true;
    result.setAttribute('data-vforms-form-result', '');

    var header = document.createElement('div');
    header.className = TW.resultHeader;
    var icon = document.createElement('div');
    icon.className = TW.resultIcon;
    icon.setAttribute('aria-hidden', 'true');
    icon.innerHTML = '<svg viewBox="0 0 24 24" fill="none"><path d="M5 13l4 4L19 7" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    var title = document.createElement('div');
    title.className = TW.resultTitle;
    title.setAttribute('data-vforms-form-result-title', '');
    header.appendChild(icon);
    header.appendChild(title);

    var body = document.createElement('div');
    body.className = TW.resultBody;
    var message = document.createElement('p');
    message.className = TW.resultMessage;
    message.setAttribute('data-vforms-form-result-message', '');
    var meta = document.createElement('p');
    meta.className = TW.resultMeta;
    meta.setAttribute('data-vforms-form-result-meta', '');
    var locked = document.createElement('p');
    locked.className = TW.resultLocked;
    locked.hidden = true;
    locked.setAttribute('data-vforms-form-result-locked', '');
    var actions = document.createElement('div');
    actions.className = TW.resultActions;
    var again = document.createElement('button');
    again.type = 'button';
    again.className = TW.resultAgain;
    again.hidden = true;
    again.setAttribute('data-vforms-form-result-again', '');
    again.innerHTML = '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 4v6h6M20 20v-6h-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><path d="M20 9A8 8 0 0 0 6.3 6.3L4 10M4 15a8 8 0 0 0 13.7 2.7L20 14" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    var againLabel = document.createElement('span');
    againLabel.setAttribute('data-vforms-form-result-again-label', '');
    againLabel.textContent = labels.submitAnother || 'Submit Another Response';
    again.appendChild(againLabel);
    actions.appendChild(again);
    body.appendChild(message);
    body.appendChild(meta);
    body.appendChild(locked);
    body.appendChild(actions);

    result.appendChild(header);
    result.appendChild(body);
    return result;
  }

  function buildFormFromSchema(schema, endpoints, options) {
    options = options || {};
    var nestable = !!options.nestable;
    var settings = schema.settings || {};
    var labels = uiLabels(schema);
    var navigation = settings.navigation || 'none';
    var steps = Array.isArray(schema.steps) ? schema.steps : [];
    var actions = Array.isArray(schema.actions) ? schema.actions : [];
    var fields = Array.isArray(schema.fields) ? schema.fields : [];
    var useNav = (navigation === 'steps' || navigation === 'tabs') && steps.length > 0;

    var form = document.createElement(nestable ? 'div' : 'form');
    form.className = TW.form;
    form.setAttribute('data-vforms-form-id', String((schema && schema.id) || ''));
    if (schema && schema.name) {
      form.setAttribute('data-vforms-form-name', String(schema.name));
    }
    form.setAttribute('data-vforms-form-nav', useNav ? navigation : 'none');
    if (nestable) {
      form.setAttribute('role', 'form');
      form.setAttribute('data-vforms-nestable', '1');
      if (endpoints.submit) {
        form.setAttribute('data-vforms-form-action', endpoints.submit);
      }
    } else {
      form.method = 'post';
      form.action = endpoints.submit || '#';
      form.noValidate = true;
    }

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
        var stepsStyle = settings.steps_style || 'progress';
        if (stepsStyle !== 'progress' && stepsStyle !== 'circles' && stepsStyle !== 'simple') {
          stepsStyle = 'progress';
        }
        form.setAttribute('data-vforms-steps-style', stepsStyle);
        var ol = document.createElement('ol');
        ol.className = TW.steps + ' vforms-form-steps--' + stepsStyle;
        ol.setAttribute('data-vforms-form-steps', '');
        ol.setAttribute('data-vforms-steps-style', stepsStyle);
        ol.style.visibility = 'hidden';
        steps.forEach(function (step, i) {
          if (!step || !step.id) return;
          var li = document.createElement('li');
          li.className = 'vforms-form-step' + (i === 0 ? ' is-active' : '');
          li.setAttribute('data-vforms-form-step-label', step.id);
          li.setAttribute('data-vforms-step-active', i === 0 ? '1' : '0');
          li.setAttribute('data-vforms-step-state', i === 0 ? 'active' : 'upcoming');
          var idx = document.createElement('span');
          idx.className = 'vforms-form-step__index';
          idx.setAttribute('data-vforms-step-index', '');
          idx.textContent = String(i + 1);
          li.appendChild(idx);
          var lab = document.createElement('span');
          lab.className = 'vforms-form-step__label';
          lab.textContent = stepDisplayLabel(step.label || step.id);
          li.appendChild(lab);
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

    var captcha = settings.captcha;
    if (captcha && captcha.enabled && captcha.site_key) {
      var captchaWrap = document.createElement('div');
      captchaWrap.className = TW.fieldFull || 'vforms-form-field vforms-form-field--full';
      captchaWrap.setAttribute('data-vforms-captcha', '');
      captchaWrap.setAttribute('data-vforms-captcha-driver', captcha.driver || '');
      captchaWrap.setAttribute('data-vforms-captcha-sitekey', captcha.site_key || '');
      form.appendChild(captchaWrap);
    }

    var msg = document.createElement('div');
    msg.className = TW.message;
    msg.hidden = true;
    msg.setAttribute('data-vforms-form-message', '');
    form.appendChild(msg);
    form.appendChild(buildResultPanel(labels));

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
    var multiTab = useNav && navigation === 'tabs' && steps.length > 1;
    if (multiStep) {
      var prev = document.createElement('button');
      prev.type = 'button';
      prev.className = TW.btnGhost;
      prev.setAttribute('data-vforms-form-prev', '');
      prev.hidden = true;
      prev.textContent = labels.back;
      actionsWrap.appendChild(prev);

      var next = document.createElement('button');
      next.type = 'button';
      next.className = TW.btnPrimary;
      next.setAttribute('data-vforms-form-next', '');
      next.textContent = labels.continue;
      actionsWrap.appendChild(next);
    }

    var btn = document.createElement('button');
    btn.type = nestable ? 'button' : 'submit';
    btn.className = TW.btnPrimary;
    btn.setAttribute('data-vforms-form-submit', '');
    if (multiStep || multiTab) btn.hidden = true;
    btn.textContent = labels.submit;
    actionsWrap.appendChild(btn);
    form.appendChild(actionsWrap);

    if (settings.outro_text) {
      var outro = document.createElement('div');
      outro.className = TW.outro;
      outro.textContent = settings.outro_text;
      form.appendChild(outro);
    }

    if (nestable) {
      form.querySelectorAll('[required]').forEach(function (el) {
        el.removeAttribute('required');
      });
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
      if (field.type === 'tags') {
        if (!wrap.querySelector('[data-vforms-tags]')) return true;
        // Old select picker → rebuild as searchable combobox.
        if (wrap.querySelector('select[data-vforms-tags-picker]')) return true;
        if (!wrap.querySelector('input[data-vforms-tags-picker]')) return true;
      }
    }
    return false;
  }

  function shouldRebuildForm(form, schema) {
    if (!form) return true;
    if (!formHasRenderableFields(form)) return true;
    if (schemaFieldMarkupStale(form, schema)) return true;
    // Never destroy a good server-rendered stepped/tabs form (avoids flash → flat,
    // and preserves page content-width wrappers around the form).
    if (formHasNavigation(form) && formHasRenderableFields(form)) {
      return false;
    }
    // Stale baked HTML: schema is stepped/tabs but markup is a flat single page.
    if (schemaWantsNavigation(schema) && !formHasNavigation(form)) return true;
    return false;
  }

  /**
   * Host that should own the <form> after a rebuild. Prefer the page content-width
   * shell so we never wipe data-voodbuilder-content-width / max-width wrappers.
   */
  function formHost(mount, existingForm) {
    if (existingForm && existingForm.parentElement) {
      return existingForm.parentElement;
    }
    var shell = mount.querySelector(
      '[data-voodbuilder-role="content"], .voodbuilder-editor-container, [data-voodbuilder-content-width]'
    );
    return shell || mount;
  }

  function replaceMountForm(mount, existingForm, nextForm) {
    if (existingForm && existingForm.parentNode) {
      existingForm.replaceWith(nextForm);
      ensureFormChromeCss(existingForm.parentNode || mount);
      return;
    }
    var host = formHost(mount, existingForm);
    // Drop previous forms only — keep theme chrome <style data-vforms-css>.
    Array.prototype.slice.call(host.children).forEach(function (child) {
      var tag = String(child.tagName || '').toLowerCase();
      if (tag === 'form' || child.hasAttribute('data-vforms-form-id') || child.getAttribute('data-vforms-nestable') === '1') {
        child.remove();
      }
    });
    host.appendChild(nextForm);
    ensureFormChromeCss(host);
  }

  function ensureFormChromeCss(host) {
    if (!host || !host.querySelector) return;
    if (host.querySelector('style[data-vforms-css]')) return;
    var root = host.closest('[data-vforms-managed-form], [data-voodbuilder-managed-form]') || host;
    if (root.querySelector && root.querySelector('style[data-vforms-css]')) return;
    // Fallback: mark form so public theme.css (.vforms-form) still applies.
    var form = host.querySelector ? host.querySelector('form.vforms-form, form[data-vforms-form-id], [data-vforms-form-id][data-vforms-nestable="1"]') : null;
    if (form && !form.classList.contains('vforms-form')) {
      form.classList.add('vforms-form');
    }
  }


  function wireForm(form, schema, endpoints, lookupMeta, prefill) {
    if (!form || form.dataset.vformsWired === '1') return;
    form.dataset.vformsWired = '1';

    var resolved = {};
    var msg = form.querySelector('[data-vforms-form-message]') || form.querySelector('.vforms-form-message');
    var resultPanel = form.querySelector('[data-vforms-form-result]');
    var btn = form.querySelector('[data-vforms-form-submit]') || form.querySelector('button[type="submit"]');
    lookupMeta = lookupMeta || {};
    prefill = prefill && typeof prefill === 'object' ? prefill : {};
    var defaultMinQuery = typeof lookupMeta.min_query_length === 'number' ? lookupMeta.min_query_length : 2;
    var defaultMaxLimit = typeof lookupMeta.max_limit === 'number' ? lookupMeta.max_limit : 25;
    var labels = uiLabels(schema);

    if (!resultPanel) {
      resultPanel = buildResultPanel(labels);
      if (msg && msg.parentNode) {
        msg.parentNode.insertBefore(resultPanel, msg.nextSibling);
      } else {
        form.appendChild(resultPanel);
      }
    } else {
      var againSpan = resultPanel.querySelector('[data-vforms-form-result-again-label]');
      if (againSpan) againSpan.textContent = labels.submitAnother;
    }

    // Nestable preview is inside Filament's <form>: detach controls so they cannot
    // participate in admin Save, strip HTML required (blocks Filament submit), and
    // keep the submit control as type=button.
    var isNestable = form.getAttribute('data-vforms-nestable') === '1';
    if (isNestable) {
      var detachFormId = '_vforms_detached_' + (form.getAttribute('data-vforms-form-id') || 'preview');
      form.querySelectorAll('input, select, textarea, button').forEach(function (el) {
        if (!el) return;
        el.removeAttribute('required');
        if (!el.getAttribute('form')) {
          el.setAttribute('form', detachFormId);
        }
      });
      if (btn) btn.type = 'button';
      form.addEventListener('keydown', function (e) {
        if (e.key !== 'Enter') return;
        var t = e.target;
        if (t && (t.tagName === 'INPUT' || t.tagName === 'SELECT')) {
          e.preventDefault();
        }
      });
    }

    var trackingRoot = form.closest('[data-vforms-managed-form], [data-voodbuilder-managed-form], [data-vforms-form-mount], [data-voodbuilder-form-mount]') || form;
    var sessionId = analyticsSessionId();
    var startedTracked = false;
    var formIdForAnalytics = form.getAttribute('data-vforms-form-id')
      || attr(trackingRoot, 'data-vforms-form-mount', 'data-voodbuilder-form-mount')
      || '';
    var canTrackAnalytics = analyticsAllowed(trackingRoot, form);

    function runtimeTrackingMeta() {
      var source = trackingRoot.getAttribute('data-vforms-source')
        || trackingRoot.getAttribute('data-voodbuilder-source')
        || 'voodbuilder';
      var context = trackingRoot.getAttribute('data-vforms-analytics-context')
        || (trackingRoot.getAttribute('data-vforms-forms-channel') === 'admin' ? 'admin' : 'public');
      var meta = {
        _page_path: window.location.pathname,
        _source: source,
        _session: sessionId,
        _context: context,
      };
      if (source === 'embed') {
        var token = trackingRoot.getAttribute('data-vforms-embed-token') || '';
        if (!token) {
          try {
            token = new URLSearchParams(window.location.search).get('embed_token') || '';
          } catch (e) {
            token = '';
          }
        }
        if (token) {
          meta._embed_token = token;
        }
      }
      return meta;
    }

    function trackAnalytics(eventName) {
      if (!canTrackAnalytics || !endpoints.track) return;
      if (analyticsEventAlreadySent(eventName, formIdForAnalytics, sessionId)) return;
      api(endpoints.track, Object.assign({ event: eventName, session: sessionId }, runtimeTrackingMeta())).catch(function () {});
    }

    trackAnalytics('view');
    form.addEventListener('focusin', function () {
      if (startedTracked) return;
      startedTracked = true;
      trackAnalytics('start');
    }, true);

    function fieldValue(name) {
      var repeaterRoot = form.querySelector('[data-vforms-repeater="' + name + '"]');
      if (repeaterRoot) {
        return collectRepeaterValue(repeaterRoot);
      }
      var calcRoot = form.querySelector('[data-vforms-calculated="' + name + '"]');
      if (calcRoot) {
        var calcHidden = calcRoot.querySelector('[data-vforms-calculated-value]');
        return calcHidden ? calcHidden.value : '';
      }
      var tagsRoot = form.querySelector('[data-vforms-tags="' + name + '"]');
      if (tagsRoot) {
        return Array.prototype.map.call(
          tagsRoot.querySelectorAll('[data-vforms-tags-value]'),
          function (el) { return el.value; }
        );
      }
      var els = namedControls(form, name);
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

    function resolveFillMap(field, fieldName) {
      var fillMap = field && field.fill_map && typeof field.fill_map === 'object' ? field.fill_map : null;
      fillMap = coerceFillMap(fillMap);
      if (fillMap && Object.keys(fillMap).length) {
        return fillMap;
      }
      var name = fieldName || (field && field.name) || '';
      if (!name) return null;
      var wrap = form.querySelector('[data-vforms-field="' + name + '"]');
      var raw = wrap ? wrap.getAttribute('data-vforms-fill-map') : null;
      if (!raw) return null;
      try {
        return coerceFillMap(JSON.parse(raw));
      } catch (e) {}
      return null;
    }

    function fillMapRowPair(row) {
      if (!row || typeof row !== 'object') return null;
      var target = row.key != null && row.key !== '' ? row.key : row.target;
      var meta = row.value != null ? row.value : row.meta;
      if (target == null || target === '') return null;
      return [String(target), meta];
    }

    function coerceFillMap(fillMap) {
      if (!fillMap || typeof fillMap !== 'object') return null;
      if (Array.isArray(fillMap)) {
        var fromList = {};
        fillMap.forEach(function (row) {
          var pair = fillMapRowPair(row);
          if (pair) fromList[pair[0]] = pair[1];
        });
        return Object.keys(fromList).length ? fromList : null;
      }
      var keys = Object.keys(fillMap);
      if (!keys.length) return null;
      var first = fillMap[keys[0]];
      if (first && typeof first === 'object' && !Array.isArray(first)) {
        var fromRows = {};
        keys.forEach(function (k) {
          var pair = fillMapRowPair(fillMap[k]);
          if (pair) fromRows[pair[0]] = pair[1];
        });
        if (Object.keys(fromRows).length) return fromRows;
      }
      return fillMap;
    }

    function applyFillMapToTargets(fillMap, meta, sourceFieldName) {
      if (meta && typeof meta === 'object') {
        (schema.fields || []).forEach(function (target) {
          if (!target || !target.name || target.name === sourceFieldName) return;
          // display_template owns the value — skip raw meta fill for this target.
          if (resolveDisplayTemplate(target)) return;
          var metaKey = fillMap ? fillMap[target.name] : null;
          if (metaKey == null && Object.prototype.hasOwnProperty.call(meta, target.name)) {
            metaKey = target.name;
          }
          if (metaKey == null || metaKey === '') return;
          if (!Object.prototype.hasOwnProperty.call(meta, metaKey)) return;
          var el = namedControls(form, target.name);
          if (!el || el.tagName === 'BUTTON') return;
          if (el.length && !el.type) el = el[0];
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
      applyDisplayTemplates();
    }

    /**
     * Wipe fields previously filled by verify fill_map (student/teacher not found,
     * or lookup key edited after a successful lookup).
     */
    function clearFillMapTargets(fillMap, sourceFieldName) {
      var targetNames = {};
      if (fillMap && typeof fillMap === 'object') {
        Object.keys(fillMap).forEach(function (name) {
          if (name && name !== sourceFieldName) targetNames[name] = true;
        });
      }
      Object.keys(targetNames).forEach(function (name) {
        clearNamedFieldValue(name);
      });
      applyDisplayTemplates();
    }

    function resolveDisplayTemplate(field) {
      if (!field) return '';
      var tpl = field.display_template;
      if (tpl != null && String(tpl).trim() !== '') {
        return String(tpl);
      }
      var name = field.name || '';
      if (!name) return '';
      var wrap = form.querySelector('[data-vforms-field="' + name + '"]');
      if (!wrap) return '';
      var b64 = wrap.getAttribute('data-vforms-display-template-b64');
      if (b64) {
        try {
          return decodeURIComponent(escape(atob(b64)));
        } catch (e1) {
          try { return atob(b64); } catch (e2) {}
        }
      }
      var attr = wrap.getAttribute('data-vforms-display-template');
      return attr && String(attr).trim() !== '' ? String(attr) : '';
    }

    function buildFormTokenContext() {
      var context = {
        fields: {},
        payload: {},
        resolved: resolved,
        form: {
          id: form.getAttribute('data-vforms-form-id') || (schema && schema.id) || '',
          slug: (schema && schema.slug) || '',
          name: (schema && schema.name) || '',
        },
        today: new Date().toISOString().slice(0, 10),
      };
      (schema.fields || []).forEach(function (field) {
        if (!field || !field.name) return;
        if (field.type === 'heading' || field.type === 'html' || field.type === 'comparison_list') return;
        context.fields[field.name] = fieldValue(field.name);
        context.payload[field.name] = context.fields[field.name];
      });
      return context;
    }

    /**
     * Grow info / display-template textareas so the full message is visible (no inner scroll).
     */
    function autosizeTextarea(el) {
      if (!el || el.tagName !== 'TEXTAREA') return;
      el.style.overflow = 'hidden';
      el.style.height = 'auto';
      var next = Math.max(el.scrollHeight, 44);
      el.style.height = next + 'px';
    }

    function autosizeInfoTextareas() {
      form.querySelectorAll('textarea.vforms-form-control--info, textarea[data-vforms-ui="info"], [data-vforms-ui="info"] textarea').forEach(autosizeTextarea);
    }

    /**
     * Resolve field.display_template into the control value after lookup/verify.
     * If every {{token}} is empty, clear the field (avoid leftover punctuation).
     */
    function applyDisplayTemplates() {
      var context = buildFormTokenContext();
      (schema.fields || []).forEach(function (field) {
        if (!field || !field.name) return;
        var tpl = resolveDisplayTemplate(field);
        if (!tpl) return;
        var el = namedControls(form, field.name);
        if (!el || el.tagName === 'BUTTON') return;
        if (el.length && !el.type) el = el[0];
        if (!el || el.tagName === 'BUTTON') return;
        if (el.type === 'checkbox' || el.type === 'radio' || el.type === 'file' || el.type === 'button' || el.type === 'submit') {
          return;
        }

        var anyFilled = false;
        String(tpl).replace(/\{\{\s*([^}]+?)\s*\}\}/g, function (_, path) {
          var p = String(path).trim();
          if (p.charAt(0) === '#' || p === 'else' || p.charAt(0) === '/') return '';
          var val = pathGet(context, p);
          if (val != null && val !== '') anyFilled = true;
          return '';
        });

        var text = anyFilled ? resolveToken(tpl, context) : '';
        if (text == null) text = '';
        if (typeof text === 'object') {
          try { text = JSON.stringify(text); } catch (e) { text = ''; }
        }
        // Display templates may be authored with line breaks around {{#if}};
        // collapse whitespace so the info box reads as one sentence.
        el.value = String(text).replace(/\s+/g, ' ').trim();
        autosizeTextarea(el);
      });
      autosizeInfoTextareas();
    }

    function clearNamedFieldValue(name) {
      if (!name) return;
      delete resolved[name];
      var tagsRoot = form.querySelector('[data-vforms-tags="' + name + '"]');
      if (tagsRoot) {
        // Reset the tags controller's in-memory selection (DOM alone is not enough).
        try {
          tagsRoot.dispatchEvent(new CustomEvent('vforms:clear-field', { bubbles: false }));
        } catch (e) {}
        var chipsEl = tagsRoot.querySelector('[data-vforms-tags-chips]');
        var valuesEl = tagsRoot.querySelector('[data-vforms-tags-values]');
        if (chipsEl) chipsEl.innerHTML = '';
        if (valuesEl) valuesEl.innerHTML = '';
        return;
      }
      var els = namedControls(form, name);
      if (!els) return;
      asControlList(els).forEach(function (el) {
        if (!el || el.disabled || el.type === 'button' || el.type === 'submit' || el.type === 'file') {
          return;
        }
        if (el.type === 'checkbox' || el.type === 'radio') {
          el.checked = false;
        } else if (el.type === 'hidden' && el.hasAttribute('data-vforms-typeahead-value')) {
          el.value = '';
        } else {
          el.value = '';
        }
      });
    }

    /**
     * Wipe fields listed in field.clear_fields (e.g. labs tags when re-verifying a person).
     */
    function clearConfiguredFields(sourceField, sourceFieldName) {
      if (!sourceField) return;
      var names = Array.isArray(sourceField.clear_fields) ? sourceField.clear_fields : [];
      names.forEach(function (name) {
        if (!name || name === sourceFieldName) return;
        clearNamedFieldValue(String(name));
      });
      if (names.length) {
        applyDisplayTemplates();
        renderComparisonLists();
      }
    }

    function setProgressionBlocked(blocked) {
      form.dataset.vformsCheckBlocked = blocked ? '1' : '0';
      refreshProgressionGate();
    }

    function requiredVerifyFieldsForScope() {
      var nav = form.getAttribute('data-vforms-form-nav') || 'none';
      var scope = currentStepScope();
      return (schema.fields || []).filter(function (f) {
        if (!f || f.type !== 'verify' || !f.name || !f.required) return false;
        if ((nav === 'steps' || nav === 'tabs') && scope.fields && scope.fields.indexOf(f.name) === -1) {
          return false;
        }
        return true;
      });
    }

    function stepMissingRequiredVerify() {
      var nav = form.getAttribute('data-vforms-form-nav') || 'none';
      if (nav !== 'steps') return false;
      return requiredVerifyFieldsForScope().some(function (f) {
        var row = resolved[f.name];
        if (!row) return true;
        if (row.value == null || row.value === '') return true;
        return false;
      });
    }

    /**
     * Steps: Continue stays disabled until required verify on this step has a
     * successful lookup (resolved value) and on_change checks are not blocking.
     */
    function refreshProgressionGate() {
      var missingVerify = stepMissingRequiredVerify();
      var checksBlocked = form.dataset.vformsCheckBlocked === '1';
      var blocked = missingVerify || checksBlocked;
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
      var isVerify = el.hasAttribute('data-vforms-verify-status');
      var baseClass = isVerify ? TW.verifyStatus : TW.fieldError;
      if (message) {
        el.hidden = false;
        el.removeAttribute('hidden');
        el.textContent = message;
        el.dataset.state = state || 'error';
        el.className = state === 'ok'
          ? (isVerify ? TW.verifyStatus + ' text-green-700' : TW.fieldErrorOk)
          : (isVerify ? TW.verifyStatus + ' text-red-700' : TW.fieldError);
      } else {
        el.hidden = true;
        el.setAttribute('hidden', '');
        el.textContent = '';
        el.dataset.state = '';
        el.className = baseClass;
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
      var kind = state || 'error';
      msg.dataset.state = kind;
      if (kind === 'ok') {
        msg.className = TW.messageOk;
      } else if (kind === 'info') {
        msg.className = TW.messageInfo;
      } else if (kind === 'blocked') {
        msg.className = TW.messageBlocked;
      } else {
        msg.className = TW.messageError;
      }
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
      var captchaToken = readCaptchaResponse();
      if (captchaToken) {
        payload._captcha_response = captchaToken;
      }
      return payload;
    }

    function readCaptchaResponse() {
      var wrap = form.querySelector('[data-vforms-captcha]');
      if (!wrap) return '';
      var hidden = wrap.querySelector('input[name="_captcha_response"], input[name="cf-turnstile-response"], input[name="g-recaptcha-response"]');
      if (hidden && hidden.value) return String(hidden.value);
      var textarea = form.querySelector('textarea[name="g-recaptcha-response"]');
      if (textarea && textarea.value) return String(textarea.value);
      return '';
    }

    function ensureCaptchaHost() {
      if (form.querySelector('[data-vforms-captcha]')) return;
      var captcha = schema.settings && schema.settings.captcha;
      if (!captcha || !captcha.enabled || !captcha.site_key) return;
      var wrap = document.createElement('div');
      wrap.className = TW.fieldFull || 'vforms-form-field vforms-form-field--full';
      wrap.setAttribute('data-vforms-captcha', '');
      wrap.setAttribute('data-vforms-captcha-driver', captcha.driver || '');
      wrap.setAttribute('data-vforms-captcha-sitekey', captcha.site_key || '');
      var actionsEl = form.querySelector('[data-vforms-form-actions]');
      if (actionsEl && actionsEl.parentNode) {
        actionsEl.parentNode.insertBefore(wrap, actionsEl);
      } else {
        form.appendChild(wrap);
      }
    }

    function mountCaptchaWidget() {
      var wrap = form.querySelector('[data-vforms-captcha]');
      if (!wrap || wrap.getAttribute('data-vforms-captcha-ready') === '1') return;
      var driver = wrap.getAttribute('data-vforms-captcha-driver') || '';
      var siteKey = wrap.getAttribute('data-vforms-captcha-sitekey') || '';
      if (!driver || !siteKey || driver === 'none') return;

      var hidden = document.createElement('input');
      hidden.type = 'hidden';
      hidden.name = '_captcha_response';
      hidden.value = '';
      wrap.appendChild(hidden);

      function setToken(token) {
        hidden.value = token || '';
      }

      if (driver === 'turnstile') {
        var script = document.querySelector('script[data-vforms-turnstile]');
        if (!script) {
          script = document.createElement('script');
          script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
          script.async = true;
          script.defer = true;
          script.setAttribute('data-vforms-turnstile', '1');
          document.head.appendChild(script);
        }
        var tryRender = function () {
          if (!window.turnstile || typeof window.turnstile.render !== 'function') {
            setTimeout(tryRender, 50);
            return;
          }
          var slot = document.createElement('div');
          wrap.appendChild(slot);
          window.turnstile.render(slot, {
            sitekey: siteKey,
            callback: setToken,
            'expired-callback': function () { setToken(''); },
            'error-callback': function () { setToken(''); },
          });
          wrap.setAttribute('data-vforms-captcha-ready', '1');
        };
        tryRender();
        return;
      }

      if (driver === 'recaptcha_v2' || driver === 'recaptcha_v3') {
        var rcScript = document.querySelector('script[data-vforms-recaptcha]');
        if (!rcScript) {
          rcScript = document.createElement('script');
          rcScript.src = 'https://www.google.com/recaptcha/api.js?render=' + (driver === 'recaptcha_v3' ? encodeURIComponent(siteKey) : 'explicit');
          rcScript.async = true;
          rcScript.defer = true;
          rcScript.setAttribute('data-vforms-recaptcha', '1');
          document.head.appendChild(rcScript);
        }
        if (driver === 'recaptcha_v2') {
          var tryRc2 = function () {
            if (!window.grecaptcha || typeof window.grecaptcha.render !== 'function') {
              setTimeout(tryRc2, 50);
              return;
            }
            var slot2 = document.createElement('div');
            wrap.appendChild(slot2);
            window.grecaptcha.render(slot2, {
              sitekey: siteKey,
              callback: setToken,
              'expired-callback': function () { setToken(''); },
            });
            wrap.setAttribute('data-vforms-captcha-ready', '1');
          };
          tryRc2();
        } else {
          wrap.setAttribute('data-vforms-captcha-ready', '1');
          wrap.setAttribute('data-vforms-captcha-v3', '1');
          wrap.setAttribute('data-vforms-captcha-sitekey', siteKey);
        }
      }
    }

    async function ensureCaptchaToken() {
      var wrap = form.querySelector('[data-vforms-captcha]');
      if (!wrap || wrap.getAttribute('data-vforms-captcha-v3') !== '1') return;
      var siteKey = wrap.getAttribute('data-vforms-captcha-sitekey') || '';
      if (!siteKey || !window.grecaptcha || typeof window.grecaptcha.execute !== 'function') return;
      try {
        var token = await window.grecaptcha.execute(siteKey, { action: 'submit' });
        var hidden = wrap.querySelector('input[name="_captcha_response"]');
        if (hidden) hidden.value = token || '';
      } catch (e) {}
    }

    function applyPrefillValues(values) {
      if (!values || typeof values !== 'object') return;
      Object.keys(values).forEach(function (name) {
        var value = values[name];
        if (value === null || value === undefined) return;
        var el = form.querySelector('[name="' + name + '"]');
        if (!el) return;
        if (el.type === 'checkbox') {
          el.checked = value === true || value === 1 || value === '1' || value === 'true';
          return;
        }
        if (el.type === 'radio') {
          form.querySelectorAll('input[type="radio"][name="' + name + '"]').forEach(function (radio) {
            radio.checked = String(radio.value) === String(value);
          });
          return;
        }
        if (el.tagName === 'SELECT' || el.tagName === 'TEXTAREA' || el.tagName === 'INPUT') {
          el.value = String(value);
        }
      });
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
      var contextBase = buildFormTokenContext();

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
        var display = (cfg.display || 'table') === 'list' ? 'list' : 'table';
        var metaKey = cfg.compare_meta || '';
        var op = cfg.operator || 'gte';
        var left = resolveToken(cfg.compare_left || '', contextBase);

        el.innerHTML = '';
        el.className = TW.comparisonList;

        if (!items.length) {
          var empty = document.createElement('p');
          empty.className = TW.comparisonEmpty;
          empty.textContent = cfg.empty_text || '';
          el.appendChild(empty);
          return;
        }

        if (display === 'list') {
          var list = document.createElement('ul');
          list.className = 'm-0 p-0 list-none flex flex-col gap-2';
          var bypassOn = bypassFieldsActive(cfg, contextBase.payload || {});
          items.forEach(function (item) {
            if (!item || typeof item !== 'object') return;
            var right = pathGet(item, 'meta.' + metaKey);
            var passed = evaluateComparison(left, op, right);
            var status = comparisonStatus(passed, !passed && bypassOn);
            var rowCtx = Object.assign({}, contextBase, { item: item, left: left, right: right });
            var textTpl = status === 'pass'
              ? (cfg.row_pass || cfg.result_pass || 'OK')
              : (status === 'bypass' ? (cfg.row_bypass || cfg.result_bypass || 'Override') : (cfg.row_fail || cfg.result_fail || 'Fail'));
            var text = resolveToken(textTpl, rowCtx);
            var li = document.createElement('li');
            li.className = status === 'pass'
              ? TW.comparisonListRowPass
              : (status === 'bypass' ? TW.comparisonListRowBypass : TW.comparisonListRowFail);
            li.textContent = text;
            list.appendChild(li);
          });
          el.appendChild(list);
          return;
        }

        var extraColumns = Array.isArray(cfg.extra_columns) ? cfg.extra_columns.filter(function (col) {
          return col && typeof col === 'object' && String(col.label || '').trim() !== '';
        }) : [];

        var table = document.createElement('table');
        table.className = TW.comparisonTable;
        var thead = document.createElement('thead');
        thead.className = TW.comparisonThead;
        var hr = document.createElement('tr');
        var headers = [cfg.column_item || 'Item', cfg.column_meta || 'Meta'];
        extraColumns.forEach(function (col) {
          headers.push(String(col.label).trim());
        });
        headers.push(cfg.column_result || 'Result');
        headers.forEach(function (title) {
          var th = document.createElement('th');
          th.className = TW.comparisonTh;
          th.scope = 'col';
          th.textContent = title;
          hr.appendChild(th);
        });
        thead.appendChild(hr);
        table.appendChild(thead);
        var tbody = document.createElement('tbody');
        var bypassOnTable = bypassFieldsActive(cfg, contextBase.payload || {});

        items.forEach(function (item) {
          if (!item || typeof item !== 'object') return;
          var right = pathGet(item, 'meta.' + metaKey);
          var passed = evaluateComparison(left, op, right);
          var status = comparisonStatus(passed, !passed && bypassOnTable);
          var rowCtx = Object.assign({}, contextBase, { item: item, left: left, right: right });
          var resultTpl = status === 'pass'
            ? (cfg.result_pass || 'OK')
            : (status === 'bypass' ? (cfg.result_bypass || 'Override') : (cfg.result_fail || 'Fail'));
          var resultText = resolveToken(resultTpl, rowCtx);
          var tr = document.createElement('tr');
          tr.className = status === 'pass'
            ? TW.comparisonRowPass
            : (status === 'bypass' ? TW.comparisonRowBypass : TW.comparisonRowFail);

          var tdLabel = document.createElement('td');
          tdLabel.className = TW.comparisonTd;
          tdLabel.textContent = item.label || String(item.value == null ? '' : item.value);

          var tdMeta = document.createElement('td');
          tdMeta.className = TW.comparisonTd;
          tdMeta.textContent = right == null ? '' : String(right);

          tr.appendChild(tdLabel);
          tr.appendChild(tdMeta);

          extraColumns.forEach(function (col) {
            var tdExtra = document.createElement('td');
            tdExtra.className = TW.comparisonTd;
            tdExtra.textContent = resolveExtraColumnCell(col, status, rowCtx);
            tr.appendChild(tdExtra);
          });

          var tdResult = document.createElement('td');
          tdResult.className = TW.comparisonTd;
          var resultSpan = document.createElement('span');
          resultSpan.className = status === 'pass'
            ? TW.comparisonResultPass
            : (status === 'bypass' ? TW.comparisonResultBypass : TW.comparisonResultFail);
          resultSpan.textContent = resultText;
          tdResult.appendChild(resultSpan);

          tr.appendChild(tdResult);
          tbody.appendChild(tr);
        });

        table.appendChild(tbody);
        el.appendChild(table);
      });
    }

    function reindexRepeaterRows(repeaterRoot) {
      var rowsEl = repeaterRoot.querySelector('[data-vforms-repeater-rows]');
      if (!rowsEl) return;
      var fieldName = repeaterRoot.getAttribute('data-vforms-repeater') || '';
      rowsEl.querySelectorAll('[data-vforms-repeater-row]').forEach(function (row, index) {
        row.setAttribute('data-vforms-repeater-row', String(index));
        var title = row.querySelector('[data-vforms-repeater-row-title]');
        if (title) {
          var cfg = parseRepeaterConfig(null, repeaterRoot);
          title.textContent = (cfg.item_label || 'Row') + ' ' + (index + 1);
        }
        row.querySelectorAll('[data-vforms-repeater-sub]').forEach(function (el) {
          var sub = el.getAttribute('data-vforms-repeater-sub');
          if (sub) el.name = fieldName + '[' + index + '][' + sub + ']';
        });
      });
    }

    function initRepeaterField(repeaterRoot, field) {
      if (!repeaterRoot || repeaterRoot.getAttribute('data-vforms-repeater-ready') === '1') return;
      var cfg = parseRepeaterConfig(field, repeaterRoot);
      var rowsEl = repeaterRoot.querySelector('[data-vforms-repeater-rows]');
      var addBtn = repeaterRoot.querySelector('[data-vforms-repeater-add]');
      if (!rowsEl || !addBtn) return;

      function rowCount() {
        return rowsEl.querySelectorAll('[data-vforms-repeater-row]').length;
      }

      function syncAddButton() {
        addBtn.hidden = rowCount() >= cfg.max_rows;
      }

      function addRow() {
        if (rowCount() >= cfg.max_rows) return;
        var idx = rowCount();
        var row = buildRepeaterRow(field || { name: repeaterRoot.getAttribute('data-vforms-repeater') }, cfg, idx);
        rowsEl.appendChild(row);
        syncAddButton();
        updateCalculatedFields();
      }

      addBtn.addEventListener('click', function () { addRow(); });

      repeaterRoot.addEventListener('click', function (e) {
        var btn = e.target && e.target.closest ? e.target.closest('[data-vforms-repeater-remove]') : null;
        if (!btn || !repeaterRoot.contains(btn)) return;
        var row = btn.closest('[data-vforms-repeater-row]');
        if (!row) return;
        var min = cfg.min_rows || 0;
        if (rowCount() <= min) return;
        row.remove();
        reindexRepeaterRows(repeaterRoot);
        syncAddButton();
        updateCalculatedFields();
      });

      repeaterRoot.addEventListener('input', function () { updateCalculatedFields(); });
      repeaterRoot.addEventListener('change', function () { updateCalculatedFields(); });

      var start = Math.max(cfg.min_rows || 0, rowCount() ? 0 : (cfg.min_rows > 0 ? cfg.min_rows : 1));
      if (rowCount() === 0) {
        for (var i = 0; i < start; i++) addRow();
      }
      syncAddButton();
      repeaterRoot.setAttribute('data-vforms-repeater-ready', '1');
    }

    function initRepeaters() {
      (schema.fields || []).forEach(function (field) {
        if (!field || field.type !== 'repeater' || !field.name) return;
        var root = form.querySelector('[data-vforms-repeater="' + field.name + '"]');
        if (root) initRepeaterField(root, field);
      });
    }

    function updateCalculatedFields() {
      collectPayload().then(function (payload) {
        var context = buildFormTokenContext();
        context.fields = payload;
        context.payload = payload;
        (schema.fields || []).forEach(function (field) {
          if (!field || field.type !== 'calculated' || !field.name) return;
          var root = form.querySelector('[data-vforms-calculated="' + field.name + '"]');
          if (!root) return;
          var formula = field.formula || root.getAttribute('data-vforms-calculated-formula') || '';
          var value = evaluateCalculatedFormula(formula, context);
          var display = root.querySelector('[data-vforms-calculated-display]');
          var hidden = root.querySelector('[data-vforms-calculated-value]');
          if (display) display.textContent = value === '' ? '—' : String(value);
          if (hidden) hidden.value = value === '' ? '' : String(value);
        });
      });
    }

    function isTruthy(value) {
      if (value === true || value === 1) return true;
      if (value === false || value === 0 || value == null || value === '') return false;
      var s = String(value).toLowerCase();
      return s === '1' || s === 'true' || s === 'yes' || s === 'on';
    }

    function resolveVisibilityActual(fieldRef, payload) {
      if (!fieldRef) return undefined;
      var key = String(fieldRef).trim();
      if (!key) return undefined;
      var token = key.match(/^\{\{\s*([^}]+?)\s*\}\}$/);
      if (token) {
        key = String(token[1] || '').trim();
      }
      if (Object.prototype.hasOwnProperty.call(payload, key)) {
        return payload[key];
      }
      if (key.indexOf('.') !== -1) {
        var ctx = { payload: payload, fields: payload, resolved: resolved };
        return pathGet(ctx, key);
      }
      return payload[key];
    }

    function toVisibilityList(value) {
      if (Array.isArray(value)) return value.slice();
      if (value == null || value === '') return [];
      if (typeof value === 'string') {
        return value.split(',').map(function (s) { return s.trim(); }).filter(Boolean);
      }
      return [value];
    }

    function compareAllVisibility(left, right, predicate) {
      var items = toVisibilityList(right);
      if (items.length === 0) return true;
      for (var i = 0; i < items.length; i++) {
        if (!predicate(left, items[i])) return false;
      }
      return true;
    }

    function resolveVisibilityExpected(value, payload) {
      if (value == null) return value;
      if (typeof value !== 'string') return value;
      var trimmed = value.trim();
      if (trimmed.indexOf('{{') === -1) return value;
      var context = { payload: payload, fields: payload, resolved: resolved };
      var only = trimmed.match(/^\{\{\s*([^}]+?)\s*\}\}$/);
      if (only) {
        var resolvedValue = pathGet(context, only[1].trim());
        return resolvedValue === undefined ? null : resolvedValue;
      }
      return resolveToken(trimmed, context);
    }

    function evalVisibilityRule(rule, payload) {
      if (!rule || !rule.field) return true;
      var actual = resolveVisibilityActual(rule.field, payload);
      var expected = resolveVisibilityExpected(rule.value, payload);
      var op = String(rule.operator || 'eq').toLowerCase();
      if (op === 'is_null') return actual == null;
      if (op === 'is_not_null') return actual != null;
      if (op === 'is_empty') {
        if (Array.isArray(actual)) return actual.length === 0;
        return !actual && actual !== 0;
      }
      if (op === 'is_not_empty') {
        if (Array.isArray(actual)) return actual.length > 0;
        return !!(actual || actual === 0);
      }
      if (op === 'is_true') return isTruthy(actual);
      if (op === 'is_false') return !isTruthy(actual);
      if (op === 'gte_all') return compareAllVisibility(actual, expected, function (l, r) { return toFloat(l) >= toFloat(r); });
      if (op === 'not_gte_all') return !compareAllVisibility(actual, expected, function (l, r) { return toFloat(l) >= toFloat(r); });
      if (op === 'lte_all') return compareAllVisibility(actual, expected, function (l, r) { return toFloat(l) <= toFloat(r); });
      if (op === 'gt_all') return compareAllVisibility(actual, expected, function (l, r) { return toFloat(l) > toFloat(r); });
      if (op === 'lt_all') return compareAllVisibility(actual, expected, function (l, r) { return toFloat(l) < toFloat(r); });
      if (op === 'eq_all') return compareAllVisibility(actual, expected, function (l, r) { return String(l) === String(r); });
      if (op === 'gte' || op === '>=') return toFloat(actual) >= toFloat(expected);
      if (op === 'gt' || op === '>') return toFloat(actual) > toFloat(expected);
      if (op === 'lte' || op === '<=') return toFloat(actual) <= toFloat(expected);
      if (op === 'lt' || op === '<') return toFloat(actual) < toFloat(expected);
      if (op === 'eq' || op === '=' || op === 'equals') return String(actual) === String(expected);
      if (op === 'neq' || op === '!=') return String(actual) !== String(expected);
      if (op === 'contains') {
        var hay = String(actual == null ? '' : actual).toLowerCase();
        var needle = String(expected == null ? '' : expected).toLowerCase().trim();
        // Empty needle must not match (''.indexOf('') === 0 in JS).
        if (!needle) return false;
        return hay.indexOf(needle) !== -1;
      }
      if (op === 'date_before' || op === 'date_after' || op === 'date_on_or_before' || op === 'date_on_or_after'
        || op === 'within_days' || op === 'within_weeks' || op === 'within_months'
        || op === 'not_within_days' || op === 'not_within_weeks' || op === 'not_within_months') {
        return evaluateDateVisibility(actual, op, expected);
      }
      return String(actual) === String(expected);
    }

    function parseVisibilityDate(value) {
      if (value == null || value === '') return null;
      if (typeof value === 'string') {
        var t = value.trim().toLowerCase();
        if (t === 'today' || t === 'now' || t === 'oggi') {
          var d = new Date();
          d.setHours(0, 0, 0, 0);
          return d;
        }
      }
      var parsed = new Date(value);
      if (isNaN(parsed.getTime())) return null;
      parsed.setHours(0, 0, 0, 0);
      return parsed;
    }

    function evaluateDateVisibility(left, op, right) {
      var a = parseVisibilityDate(left);
      if (!a) {
        if (op === 'not_within_days' || op === 'not_within_weeks' || op === 'not_within_months') {
          return true;
        }
        return false;
      }
      if (op === 'within_days' || op === 'within_weeks' || op === 'within_months'
        || op === 'not_within_days' || op === 'not_within_weeks' || op === 'not_within_months') {
        var n = Math.max(0, Math.floor(toFloat(right)));
        var today = new Date();
        today.setHours(0, 0, 0, 0);
        var within = false;
        if (a >= today) {
          var horizon = new Date(today.getTime());
          if (op === 'within_weeks' || op === 'not_within_weeks') horizon.setDate(horizon.getDate() + (n * 7));
          else if (op === 'within_months' || op === 'not_within_months') horizon.setMonth(horizon.getMonth() + n);
          else horizon.setDate(horizon.getDate() + n);
          within = a <= horizon;
        }
        if (op === 'not_within_days' || op === 'not_within_weeks' || op === 'not_within_months') {
          return !within;
        }
        return within;
      }
      var b = parseVisibilityDate(right) || (function () {
        var d = new Date();
        d.setHours(0, 0, 0, 0);
        return d;
      })();
      if (op === 'date_before') return a < b;
      if (op === 'date_after') return a > b;
      if (op === 'date_on_or_before') return a <= b;
      if (op === 'date_on_or_after') return a >= b;
      return false;
    }

    function setFieldVisibility(wrap, visible) {
      wrap.classList.toggle('hidden', !visible);
      wrap.classList.toggle('vforms-form-field--hidden', !visible);
      wrap.classList.toggle('is-hidden', !visible);
      if (visible) {
        return;
      }
      // Only clear when the field is on the active step panel (user saw it become
      // inapplicable, e.g. training became valid). Off-step panels use HTML
      // [hidden] for navigation — clearing there would wipe continue_anyway
      // before submit while the checkbox is correctly out of view.
      var panel = wrap.closest('[data-vforms-form-panel]');
      if (panel && panel.hidden) {
        return;
      }
      // Clear interactive value when visibility rules hide an on-step field.
      wrap.querySelectorAll('input, select, textarea').forEach(function (el) {
        if (!el || el.disabled || el.type === 'hidden' || el.type === 'file' || el.type === 'button' || el.type === 'submit') {
          return;
        }
        if (el.type === 'checkbox' || el.type === 'radio') {
          el.checked = false;
        } else {
          el.value = '';
        }
      });
    }

    function clearStaleCheckErrors() {
      form.querySelectorAll('[data-vforms-field-error], [data-vforms-verify-status]').forEach(function (el) {
        if (el.dataset.state !== 'error') {
          return;
        }
        el.hidden = true;
        el.textContent = '';
        el.dataset.state = '';
        el.className = TW.fieldError;
      });
    }

    function clearInteractiveFields() {
      (schema.fields || []).forEach(function (field) {
        if (!field || !field.name) return;
        if (field.type === 'heading' || field.type === 'html' || field.type === 'comparison_list') return;
        var repeaterRoot = form.querySelector('[data-vforms-repeater="' + field.name + '"]');
        if (repeaterRoot) {
          repeaterRoot.removeAttribute('data-vforms-repeater-ready');
          var rowsEl = repeaterRoot.querySelector('[data-vforms-repeater-rows]');
          if (rowsEl) rowsEl.innerHTML = '';
          initRepeaterField(repeaterRoot, field);
          return;
        }
        var tagsRoot = form.querySelector('[data-vforms-tags="' + field.name + '"]');
        if (tagsRoot) {
          var chipsEl = tagsRoot.querySelector('[data-vforms-tags-chips]');
          var valuesEl = tagsRoot.querySelector('[data-vforms-tags-values]');
          if (chipsEl) chipsEl.innerHTML = '';
          if (valuesEl) valuesEl.innerHTML = '';
          return;
        }
        var els = namedControls(form, field.name);
        if (!els) return;
        asControlList(els).forEach(function (el) {
          if (!el || el.disabled || el.type === 'button' || el.type === 'submit' || el.type === 'file') return;
          if (el.type === 'checkbox' || el.type === 'radio') {
            el.checked = false;
          } else if (el.type === 'hidden' && el.hasAttribute('data-vforms-typeahead-value')) {
            el.value = '';
          } else {
            el.value = '';
          }
        });
      });
    }

    function lockFormAfterSubmit() {
      form.dataset.vformsLocked = '1';
      form.querySelectorAll('input, select, textarea, button').forEach(function (el) {
        if (!el || el.getAttribute('data-vforms-honeypot') != null) return;
        if (el.getAttribute('data-vforms-form-result-again') != null) return;
        el.disabled = true;
      });
      setProgressionBlocked(true);
    }

    function formatSubmittedAt(iso) {
      var d = iso ? new Date(iso) : new Date();
      if (isNaN(d.getTime())) d = new Date();
      var dateStr = d.toLocaleDateString(undefined, { year: 'numeric', month: 'long', day: 'numeric' });
      var timeStr = d.toLocaleTimeString(undefined, { hour: '2-digit', minute: '2-digit' });
      return String(labels.submittedOn || 'Submitted on :date at :time')
        .replace(':date', dateStr)
        .replace(':time', timeStr);
    }

    function formDisplayName() {
      return (schema && schema.name)
        || form.getAttribute('data-vforms-form-name')
        || '';
    }

    function hideSuccessResult() {
      form.classList.remove('is-submitted');
      if (!resultPanel) return;
      resultPanel.hidden = true;
      var titleEl = resultPanel.querySelector('[data-vforms-form-result-title]');
      var messageEl = resultPanel.querySelector('[data-vforms-form-result-message]');
      var metaEl = resultPanel.querySelector('[data-vforms-form-result-meta]');
      var lockedEl = resultPanel.querySelector('[data-vforms-form-result-locked]');
      var againBtn = resultPanel.querySelector('[data-vforms-form-result-again]');
      if (titleEl) titleEl.textContent = '';
      if (messageEl) messageEl.textContent = '';
      if (metaEl) metaEl.textContent = '';
      if (lockedEl) {
        lockedEl.hidden = true;
        lockedEl.textContent = '';
      }
      if (againBtn) againBtn.hidden = true;
    }

    function showSuccessResult(successText, strategy, submittedAt) {
      setFormMessage('', '');
      if (!resultPanel) return;
      var titleEl = resultPanel.querySelector('[data-vforms-form-result-title]');
      var messageEl = resultPanel.querySelector('[data-vforms-form-result-message]');
      var metaEl = resultPanel.querySelector('[data-vforms-form-result-meta]');
      var lockedEl = resultPanel.querySelector('[data-vforms-form-result-locked]');
      var againBtn = resultPanel.querySelector('[data-vforms-form-result-again]');
      var againLabel = resultPanel.querySelector('[data-vforms-form-result-again-label]');
      if (titleEl) titleEl.textContent = formDisplayName();
      if (messageEl) messageEl.textContent = successText || '';
      if (metaEl) metaEl.textContent = formatSubmittedAt(submittedAt);
      if (againLabel) againLabel.textContent = labels.submitAnother;
      form.classList.add('is-submitted');
      resultPanel.hidden = false;
      if (strategy === 'lock') {
        if (againBtn) againBtn.hidden = true;
        if (lockedEl) {
          lockedEl.hidden = false;
          lockedEl.textContent = labels.formLocked;
        }
        lockFormAfterSubmit();
      } else {
        if (lockedEl) {
          lockedEl.hidden = true;
          lockedEl.textContent = '';
        }
        if (againBtn) againBtn.hidden = false;
      }
    }

    async function resetFormAfterSubmit(successText) {
      form.dataset.vformsLocked = '0';
      Object.keys(resolved).forEach(function (k) { delete resolved[k]; });
      clearInteractiveFields();
      var payload = await collectPayload();
      applyVisibility(payload);
      renderComparisonLists();
      clearAllFieldErrors();
      setProgressionBlocked(false);
      if (typeof form._vformsShowStep === 'function') {
        form._vformsShowStep(0);
      }
      form.querySelectorAll('input, select, textarea, button').forEach(function (el) {
        if (!el || el.getAttribute('data-vforms-honeypot') != null) return;
        if (el.hasAttribute('readonly') || el.readOnly) return;
        el.disabled = false;
      });
      // Blanket enable re-opens Continue; re-apply verify gate for step 1.
      refreshProgressionGate();
      if (successText) {
        setFormMessage(successText, 'ok');
      } else {
        setFormMessage('', '');
      }
    }

    async function submitAnotherResponse() {
      hideSuccessResult();
      await resetFormAfterSubmit('');
      if (btn) btn.disabled = false;
    }

    function applyVisibility(payload) {
      (schema.fields || []).forEach(function (field) {
        if (!field || !field.name) return;
        // Permanent schema-hidden / display-only wraps keep their chrome classes.
        // comparison_list participates in visibility (e.g. show after labs selected).
        if (field.type === 'hidden' || field.type === 'heading' || field.type === 'html') {
          return;
        }
        var wrap = form.querySelector('[data-vforms-field="' + field.name + '"]');
        if (!wrap) return;
        var vis = field.visibility || {};
        var mode = vis.mode || wrap.getAttribute('data-vforms-visibility-mode') || 'always';
        if (mode === 'always' || !mode) {
          setFieldVisibility(wrap, true);
          return;
        }
        var rules = visibilityRulesList(vis.rules);
        if (!rules.length) {
          try {
            var raw = wrap.getAttribute('data-vforms-visibility');
            var parsed = raw ? JSON.parse(raw) : null;
            if (parsed) {
              rules = visibilityRulesList(parsed.rules);
              if (parsed.logic) vis.logic = parsed.logic;
              if (parsed.mode) mode = parsed.mode;
            }
          } catch (e) {}
        }
        var logic = (vis.logic || 'and') === 'or' ? 'or' : 'and';
        var results = rules.map(function (r) { return evalVisibilityRule(r, payload); });
        // No rules under when/unless: treat as not matched (hide for when, show for unless).
        var matched = results.length === 0 ? false : (logic === 'or'
          ? results.some(Boolean)
          : results.every(Boolean));
        var visible = mode === 'when' ? matched : (mode === 'unless' ? !matched : true);
        setFieldVisibility(wrap, visible);
      });
    }

    function visibilityRulesList(rules) {
      if (Array.isArray(rules)) {
        return rules.filter(function (r) { return r && r.field; });
      }
      // Filament repeater state / JSON object keyed by UUID.
      if (rules && typeof rules === 'object') {
        return Object.keys(rules).map(function (k) { return rules[k]; }).filter(function (r) {
          return r && r.field;
        });
      }
      return [];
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
      var body = Object.assign({
        payload: payload,
        resolved: resolved,
        trigger: options.trigger || 'on_change',
      }, runtimeTrackingMeta());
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
          // When keepFieldStatus (post-verify), prefer an existing verify error text
          // so we do not flash empty / overwrite with a weaker summary.
          var existing = fieldErrorEl(changedField);
          var keepExisting = options.keepFieldStatus
            && existing
            && !existing.hidden
            && existing.dataset.state === 'error'
            && String(existing.textContent || '').trim() !== '';
          if (!keepExisting) {
            setFieldError(changedField, checkMsg, 'error');
          }
          setFormMessage('', '');
        } else {
          setFormMessage(checkMsg, 'blocked');
        }
        setProgressionBlocked(true);
      } else {
        // Checks passed (including OR bypass): drop stale blocking field errors
        // so a bypass checkbox can unlock Continue and clear previous fail copy.
        // Keep verify success (data-state=ok) until the value changes or verify re-runs.
        clearStaleCheckErrors();
        if (changedField && !options.keepFieldStatus) {
          var statusEl = fieldErrorEl(changedField);
          var preserveVerifyOk = statusEl
            && statusEl.hasAttribute('data-vforms-verify-status')
            && !statusEl.hidden
            && statusEl.dataset.state === 'ok';
          if (!preserveVerifyOk && statusEl && statusEl.dataset.state !== 'ok') {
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
      initRepeaters();
      updateCalculatedFields();
    });

    form.addEventListener('change', function (e) {
      if (form.dataset.vformsLocked === '1') return;
      var t = e.target;
      if (!t || !t.name) return;
      // Bypass / checkbox: re-evaluate gates for this field, clear stale errors if
      // OR rules pass, and unlock Continue — before a delayed visibility sweep.
      if (t.type === 'checkbox') {
        runChecks(t.name).then(function () {
          return collectPayload();
        }).then(function (payload) {
          applyVisibility(payload);
          renderComparisonLists();
        });
        return;
      }
      collectPayload().then(function (payload) {
        applyVisibility(payload);
        renderComparisonLists();
        updateCalculatedFields();
      });
    });

    form.addEventListener('input', function (e) {
      if (form.dataset.vformsLocked === '1') return;
      var t = e.target;
      if (!t || !t.name) return;
      if (t.closest && t.closest('[data-vforms-calculated]')) return;
      updateCalculatedFields();
    }, true);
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
      var schemaField = (schema.fields || []).find(function (f) { return f && f.name === t.name; });
      if (schemaField && schemaField.type === 'verify') {
        delete resolved[t.name];
        clearFillMapTargets(resolveFillMap(schemaField, t.name), t.name);
        clearConfiguredFields(schemaField, t.name);
        collectPayload().then(function (payload) {
          applyVisibility(payload);
          renderComparisonLists();
        });
        setFormMessage('', '');
        refreshProgressionGate();
      }
    });

    // Tags (multi-select chips) — searchable combobox + chip remove.
    (schema.fields || []).forEach(function (field) {
      if (!field || !field.name || field.type !== 'tags') return;
      var tagsRoot = form.querySelector('[data-vforms-tags="' + field.name + '"]');
      if (!tagsRoot) return;
      var picker = tagsRoot.querySelector('[data-vforms-tags-picker]');
      var listEl = tagsRoot.querySelector('[data-vforms-tags-list]');
      var chipsEl = tagsRoot.querySelector('[data-vforms-tags-chips]');
      var valuesEl = tagsRoot.querySelector('[data-vforms-tags-values]');
      if (!picker || !chipsEl || !valuesEl) return;

      var selected = [];
      var cachedOptions = [];
      var latestOptions = [];
      var activeIndex = -1;
      var lookupSeq = 0;
      var debounce;
      var mode = field.data_source_mode || 'options';
      var minQueryLength = mode === 'search' ? defaultMinQuery : 0;
      var maxLimit = defaultMaxLimit;

      tagsRoot.addEventListener('vforms:clear-field', function () {
        selected = [];
        syncTagsUi();
      });

      function closeList() {
        if (!listEl) return;
        listEl.hidden = true;
        listEl.innerHTML = '';
        picker.setAttribute('aria-expanded', 'false');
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

      function syncTagsUi() {
        chipsEl.innerHTML = '';
        valuesEl.innerHTML = '';
        selected.forEach(function (item) {
          var chip = document.createElement('span');
          chip.className = TW.tagsChip;
          var label = document.createElement('span');
          label.textContent = item.label || item.value;
          chip.appendChild(label);
          var remove = document.createElement('button');
          remove.type = 'button';
          remove.className = TW.tagsChipRemove;
          remove.setAttribute('aria-label', 'Remove');
          remove.textContent = '×';
          remove.addEventListener('mousedown', function (e) {
            // Keep focus/search state stable; avoid blur race that clears suggestions.
            e.preventDefault();
          });
          remove.addEventListener('click', function () {
            selected = selected.filter(function (s) { return String(s.value) !== String(item.value); });
            syncTagsUi();
            setFieldError(field.name, '', '');
            closeList();
            runChecks(field.name);
            picker.focus();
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
        collectPayload().then(applyVisibility);
        picker.value = '';
        if (field.required) {
          picker.required = selected.length === 0;
        }
      }

      function addTag(opt) {
        if (!opt) return;
        var val = opt.value == null ? '' : String(opt.value);
        if (!val) return;
        if (selected.some(function (s) { return String(s.value) === val; })) {
          closeList();
          picker.value = '';
          return;
        }
        selected.push({
          value: opt.value,
          label: opt.label || val,
          meta: opt.meta || {},
        });
        syncTagsUi();
        setFieldError(field.name, '', '');
        closeList();
        runChecks(field.name);
        picker.focus();
      }

      function availableOptions(pool) {
        return (pool || []).filter(function (opt) {
          if (!opt) return false;
          var val = opt.value == null ? '' : String(opt.value);
          return val && !selected.some(function (s) { return String(s.value) === val; });
        });
      }

      function renderOptions(options) {
        if (!listEl) return;
        latestOptions = availableOptions(options);
        listEl.innerHTML = '';
        if (!latestOptions.length) {
          var empty = document.createElement('li');
          empty.className = TW.typeaheadEmpty;
          empty.textContent = 'Nessun risultato';
          listEl.appendChild(empty);
          listEl.hidden = false;
          picker.setAttribute('aria-expanded', 'true');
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
            addTag(opt);
          });
          li.appendChild(btn);
          listEl.appendChild(li);
        });
        listEl.hidden = false;
        picker.setAttribute('aria-expanded', 'true');
        setActiveOption(0);
      }

      function filterCached(query) {
        var q = String(query || '').trim().toLowerCase();
        if (!q) return availableOptions(cachedOptions);
        return availableOptions(cachedOptions).filter(function (opt) {
          var hay = String(opt.label || '') + ' ' + String(opt.value == null ? '' : opt.value);
          return hay.toLowerCase().indexOf(q) !== -1;
        });
      }

      async function fetchOptions(query) {
        if (!field.data_source || !endpoints.lookup) return [];
        var seq = ++lookupSeq;
        var result = await api(endpoints.lookup, {
          field: field.name,
          query: query || '',
          value: null,
          limit: maxLimit,
        });
        // Stale response — do not wipe a newer suggestion list with [].
        if (seq !== lookupSeq) return null;
        if (result.data && result.data.meta) {
          if (typeof result.data.meta.min_query_length === 'number') {
            minQueryLength = result.data.meta.min_query_length;
          }
          if (typeof result.data.meta.limit === 'number') {
            maxLimit = result.data.meta.limit;
          }
        }
        return (result.data && result.data.options) || [];
      }

      async function refreshSuggestions(query) {
        var typed = String(query == null ? picker.value : query);
        if (mode === 'options') {
          if (!cachedOptions.length) {
            cachedOptions = await fetchOptions('');
            if (cachedOptions === null) return;
          }
          renderOptions(filterCached(typed));
          return;
        }
        // search mode: empty = browse; short typed query waits for min length
        var trimmed = typed.trim();
        if (trimmed.length > 0 && trimmed.length < minQueryLength) {
          closeList();
          return;
        }
        var options = await fetchOptions(trimmed);
        if (options === null) return;
        renderOptions(options);
      }

      if (field.data_source && (mode === 'options' || mode === 'search')) {
        fetchOptions('').then(function (options) {
          if (options) cachedOptions = options;
        });
      }

      picker.addEventListener('focus', function () {
        refreshSuggestions(picker.value);
      });
      picker.addEventListener('input', function () {
        clearTimeout(debounce);
        debounce = setTimeout(function () {
          refreshSuggestions(picker.value);
        }, 180);
      });
      picker.addEventListener('keydown', function (e) {
        if (!listEl || listEl.hidden) {
          if (e.key === 'ArrowDown') {
            e.preventDefault();
            refreshSuggestions(picker.value);
          }
          return;
        }
        if (e.key === 'ArrowDown') {
          e.preventDefault();
          setActiveOption(Math.min(latestOptions.length - 1, activeIndex + 1));
        } else if (e.key === 'ArrowUp') {
          e.preventDefault();
          setActiveOption(Math.max(0, activeIndex - 1));
        } else if (e.key === 'Enter') {
          e.preventDefault();
          if (activeIndex >= 0 && latestOptions[activeIndex]) {
            addTag(latestOptions[activeIndex]);
          }
        } else if (e.key === 'Escape') {
          closeList();
        }
      });
      picker.addEventListener('blur', function () {
        setTimeout(closeList, 120);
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
      var input = queryInput || namedControls(form, field.name);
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
        applyFillMapToTargets(resolveFillMap(field, field.name), meta, field.name);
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
      vbtn.addEventListener('click', async function (e) {
        if (e && typeof e.preventDefault === 'function') e.preventDefault();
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
        var result = await api(verifyUrl, Object.assign({
          field: fieldName,
          value: value,
          payload: payload,
          run_checks: vbtn.getAttribute('data-vforms-verify-run-checks') !== '0',
        }, runtimeTrackingMeta()));
        if (result.data.resolved) mergeResolved(result.data.resolved);
        var resolvedRow = result.data.resolved && result.data.resolved[fieldName];
        var fillMap = resolveFillMap(sourceField, fieldName);
        if (result.data.found && resolvedRow && resolvedRow.meta && sourceField && sourceField.type !== 'tags') {
          // Drop prior later-step selections (labs, bypass) before filling identity meta.
          clearConfiguredFields(sourceField, fieldName);
          applyFillMapToTargets(fillMap, resolvedRow.meta, fieldName);
        } else if (!result.data.found) {
          // Not found: drop lookup meta and clear previously auto-filled siblings.
          delete resolved[fieldName];
          clearFillMapTargets(fillMap, fieldName);
          clearConfiguredFields(sourceField, fieldName);
        }

        // Always re-evaluate visibility after meta fill — even when verify returns
        // 422 because on_change checks blocked (e.g. show a bypass checkbox).
        var payloadAfterFill = await collectPayload();
        applyVisibility(payloadAfterFill);
        renderComparisonLists();

        // Field-adjacent status only; never mirror verify field errors into the form summary.
        // Never runChecks(null): a global on_change sweep would evaluate later-step gates
        // while still on an earlier step. /verify already scoped when enabled.
        // Keep verify ok/error visible until the input changes or verify runs again.
        var runClientChecks = vbtn.getAttribute('data-vforms-verify-run-checks') !== '0';
        if (result.ok) {
          var okMsg = result.data.message || 'OK';
          setFieldError(fieldName, okMsg, 'ok');
          setFormMessage('', '');
          setProgressionBlocked(false);
          if (runClientChecks) {
            var checkResult = await runChecks(fieldName, { keepFieldStatus: true });
            if (!checkResult.blocked) {
              setFieldError(fieldName, okMsg, 'ok');
            }
          }
        } else {
          // Always surface the verify/check message on the field immediately
          // (do not wait for a bypass checkbox toggle).
          applyErrorPayload(Object.assign({}, result.data, { ok: false }), { preserveOtherFieldErrors: true });
          var errText = result.data.message || '';
          if (result.data.field_errors && result.data.field_errors[fieldName]) {
            var bag = result.data.field_errors[fieldName];
            errText = Array.isArray(bag) ? bag.filter(Boolean).join(' ') : String(bag || errText);
          }
          if (!errText && result.data.log) {
            errText = (result.data.log || []).map(function (r) { return r && !r.passed ? r.message : ''; }).filter(Boolean).join(' ');
          }
          if (errText) {
            setFieldError(fieldName, errText, 'error');
            setFormMessage('', '');
          }
          if (result.data.blocked || result.data.found) {
            setProgressionBlocked(!!result.data.blocked);
          }
          // Sync visibility/gates after a found-but-blocked verify so bypass
          // checkboxes appear; keep the field error (keepFieldStatus).
          if (result.data.found && runClientChecks) {
            await runChecks(fieldName, { keepFieldStatus: true });
            if (errText) {
              setFieldError(fieldName, errText, 'error');
            }
          }
        }
        vbtn.disabled = false;
      });
    });

    async function handleSubmit(e) {
      if (e && typeof e.preventDefault === 'function') e.preventDefault();
      if (form.dataset.vformsLocked === '1') return;
      if (form.dataset.vformsBlocked === '1') {
        setFormMessage((schema.settings && schema.settings.blocked_message) || 'Blocked', 'blocked');
        return;
      }
      if (btn) btn.disabled = true;
      await ensureCaptchaToken();
      var payload = await collectPayload();
      Object.assign(payload, runtimeTrackingMeta());
      var result = await api(endpoints.submit, payload);
      if (result.data.resolved) mergeResolved(result.data.resolved);
      renderComparisonLists();
      if (result.ok) {
        clearAllFieldErrors();
        var successText = result.data.message
          || (schema.settings && schema.settings.success_message)
          || 'OK';
        var strategy = (schema.settings && schema.settings.after_submit) || 'reset';
        var redirectUrl = result.data.redirect_url
          || (schema.settings && schema.settings.redirect_url)
          || (schema.settings && schema.settings.thank_you_page)
          || '';
        if (strategy === 'redirect' && redirectUrl) {
          window.location.assign(String(redirectUrl));
          return;
        }
        showSuccessResult(successText, strategy, result.data.submitted_at || null);
      } else {
        applyErrorPayload(Object.assign({}, result.data, { ok: false }), { keepSuccessMessage: true });
        if (result.data.blocked) setProgressionBlocked(true);
        if (!result.data.blocked && btn) btn.disabled = false;
      }
    }

    form.addEventListener('submit', handleSubmit);
    // Nestable preview uses <div role="form"> — no native submit event.
    if (form.tagName !== 'FORM' && btn) {
      btn.addEventListener('click', handleSubmit);
    }

    var againBtn = resultPanel && resultPanel.querySelector('[data-vforms-form-result-again]');
    if (againBtn) {
      againBtn.addEventListener('click', function (e) {
        if (e && typeof e.preventDefault === 'function') e.preventDefault();
        submitAnotherResponse();
      });
    }

    form.querySelectorAll('button[data-vforms-form-action]').forEach(function (actionBtn) {
      actionBtn.addEventListener('click', async function (e) {
        if (e && typeof e.preventDefault === 'function') e.preventDefault();
        if (!endpoints.action) return;
        actionBtn.disabled = true;
        var payload = await collectPayload();
        var result = await api(endpoints.action, Object.assign({
          action_id: actionBtn.getAttribute('data-vforms-form-action'),
          payload: payload,
        }, runtimeTrackingMeta()));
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
    form._vformsRefreshProgressionGate = refreshProgressionGate;
    refreshProgressionGate();
    applyPrefillValues(prefill);
    ensureCaptchaHost();
    mountCaptchaWidget();
    autosizeInfoTextareas();
    if (typeof requestAnimationFrame === 'function') {
      requestAnimationFrame(autosizeInfoTextareas);
    }
    window.addEventListener('resize', autosizeInfoTextareas);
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
    var isBuilderPreview = mount.getAttribute('data-vforms-builder-preview') === '1'
      || !!mount.closest('[data-vforms-builder-preview]');

    // Builder preview: wire the live HTML (current Filament state). Do not rebuild
    // from the saved API schema — that would discard unsaved Builder edits.
    if (isBuilderPreview) {
      var previewForm = mount.querySelector('[data-vforms-form-id][data-vforms-nestable="1"], [data-vforms-form-id][role="form"], form[data-vforms-form-id]');
      if (!previewForm || !formHasRenderableFields(previewForm)) {
        return;
      }
      var payloadEl = mount.querySelector('[data-vforms-preview-payload]');
      var previewEnvelope = null;
      if (payloadEl && payloadEl.textContent) {
        try { previewEnvelope = JSON.parse(payloadEl.textContent); } catch (err) { previewEnvelope = null; }
      }
      var previewSchema = (previewEnvelope && previewEnvelope.schema) ? previewEnvelope.schema : {};
      if (previewEnvelope && previewEnvelope.id && !previewSchema.id) {
        previewSchema.id = previewEnvelope.id;
      }
      if (previewEnvelope && previewEnvelope.name && !previewSchema.name) {
        previewSchema.name = previewEnvelope.name;
      }
      if (previewEnvelope && previewEnvelope.slug && !previewSchema.slug) {
        previewSchema.slug = previewEnvelope.slug;
      }
      var previewEndpoints = (previewEnvelope && previewEnvelope.endpoints) ? previewEnvelope.endpoints : {};
      if (!previewEndpoints.submit) {
        var submitUrl = attr(root, 'data-vforms-form-action', 'data-voodbuilder-form-action')
          || previewForm.getAttribute('data-vforms-form-action')
          || '';
        var baseUrl = String(submitUrl).replace(/\/submit$/, '');
        previewEndpoints = {
          submit: submitUrl || (baseUrl + '/submit'),
          lookup: baseUrl + '/lookup',
          check: baseUrl + '/check',
          verify: baseUrl + '/verify',
          action: baseUrl + '/action',
          upload: baseUrl + '/upload',
          track: baseUrl + '/track',
        };
      }
      var previewRoot = mount.closest('[data-vforms-preview-steps-style]');
      var previewStepsStyle = (previewSchema.settings && previewSchema.settings.steps_style)
        || (previewRoot && previewRoot.getAttribute('data-vforms-preview-steps-style'))
        || 'progress';
      if (previewStepsStyle !== 'progress' && previewStepsStyle !== 'circles' && previewStepsStyle !== 'simple') {
        previewStepsStyle = 'progress';
      }
      previewForm.setAttribute('data-vforms-steps-style', previewStepsStyle);
      var previewStepsOl = previewForm.querySelector('[data-vforms-form-steps]');
      if (previewStepsOl) {
        var previewVariant = 'vforms-form-steps--' + previewStepsStyle;
        if (!previewStepsOl.classList.contains(previewVariant)) {
          previewStepsOl.classList.remove('vforms-form-steps--progress', 'vforms-form-steps--circles', 'vforms-form-steps--simple');
          previewStepsOl.classList.add(previewVariant);
        }
        previewStepsOl.setAttribute('data-vforms-steps-style', previewStepsStyle);
      }
      wireForm(previewForm, previewSchema, previewEndpoints, (previewEnvelope && previewEnvelope.meta) || {}, (previewEnvelope && previewEnvelope.prefill) || {});
      wireNavigation(previewForm);
      return;
    }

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
    if (envelope.id && !schema.id) schema.id = envelope.id;
    if (envelope.name && !schema.name) schema.name = envelope.name;
    if (envelope.slug && !schema.slug) schema.slug = envelope.slug;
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
    if (!endpoints.track && endpoints.submit) {
      endpoints.track = String(endpoints.submit).replace(/\/submit$/, '/track');
    }

    var form = mount.querySelector('form[data-vforms-form-id], form[data-vforms-form-nav], [data-vforms-form-id][data-vforms-nestable="1"], [data-vforms-form-id][role="form"]');
    var nestable = !!mount.closest('[data-vforms-builder-preview]')
      || mount.getAttribute('data-vforms-builder-preview') === '1'
      || !!(form && form.getAttribute('data-vforms-nestable') === '1');
    if (shouldRebuildForm(form, schema)) {
      var nextForm = buildFormFromSchema(schema, endpoints, { nestable: nestable });
      replaceMountForm(mount, form, nextForm);
      form = nextForm;
    } else if (form && schemaWantsNavigation(schema)) {
      form.setAttribute('data-vforms-form-nav', (schema.settings && schema.settings.navigation) || 'steps');
      if (schema.settings && schema.settings.steps_style) {
        form.setAttribute('data-vforms-steps-style', schema.settings.steps_style);
      }
    }

    if (envelope.availability && envelope.availability.ok === false) {
      if (form) {
        form.dataset.vformsLocked = '1';
        form.dataset.vformsBlocked = '1';
        var closedMsg = envelope.availability.message || 'This form is not accepting submissions.';
        var msgEl = form.querySelector('[data-vforms-form-message]') || form.querySelector('.vforms-form-message');
        if (msgEl) {
          msgEl.hidden = false;
          msgEl.textContent = closedMsg;
          msgEl.dataset.state = 'blocked';
          msgEl.className = TW.messageBlocked;
        }
        form.querySelectorAll('input, select, textarea, button').forEach(function (el) {
          if (!el || el.getAttribute('data-vforms-honeypot') != null) return;
          el.disabled = true;
        });
      } else {
        mount.textContent = envelope.availability.message || 'Form unavailable';
        return;
      }
    }

    wireForm(form, schema, endpoints, lookupMeta, envelope.prefill || {});
    wireNavigation(form);
  }

  function wireNavigation(form) {
    var nav = form.getAttribute('data-vforms-form-nav') || 'none';
    var submit = form.querySelector('[data-vforms-form-submit]');

    if (nav === 'tabs') {
      var tabs = form.querySelectorAll('[data-vforms-form-tab]');
      var tabPanels = Array.prototype.slice.call(form.querySelectorAll('[data-vforms-form-panel]'))
        .filter(function (p) { return p.getAttribute('data-vforms-form-panel') !== '__default__'; });
      function showTab(id) {
        var idx = -1;
        tabs.forEach(function (t, n) {
          var on = t.getAttribute('data-vforms-form-tab') === id;
          if (on) idx = n;
          t.className = on ? TW.tabActive : TW.tab;
          t.setAttribute('data-vforms-tab-active', on ? '1' : '0');
        });
        tabPanels.forEach(function (panel) {
          panel.hidden = panel.getAttribute('data-vforms-form-panel') !== id;
        });
        if (submit && tabPanels.length > 1) {
          submit.hidden = idx < tabPanels.length - 1;
        }
      }
      tabs.forEach(function (tab) {
        tab.addEventListener('click', function (e) {
          if (e && typeof e.preventDefault === 'function') e.preventDefault();
          showTab(tab.getAttribute('data-vforms-form-tab'));
        });
      });
      if (tabs.length) {
        showTab(tabs[0].getAttribute('data-vforms-form-tab'));
      }
      form._vformsShowTab = showTab;
      return;
    }

    if (nav !== 'steps') return;

    var panels = Array.prototype.slice.call(form.querySelectorAll('[data-vforms-form-panel]'))
      .filter(function (p) { return p.getAttribute('data-vforms-form-panel') !== '__default__'; });
    if (panels.length < 2) return;

    var idx = 0;
    var prev = form.querySelector('[data-vforms-form-prev]');
    var next = form.querySelector('[data-vforms-form-next]');
    var labels = form.querySelectorAll('[data-vforms-form-step-label]');
    var stepsStyle = form.getAttribute('data-vforms-steps-style') || 'progress';
    var stepsOl = form.querySelector('[data-vforms-form-steps]');
    if (stepsOl) {
      var variant = 'vforms-form-steps--' + stepsStyle;
      if (!stepsOl.classList.contains(variant)) {
        stepsOl.classList.remove('vforms-form-steps--progress', 'vforms-form-steps--circles', 'vforms-form-steps--simple');
        stepsOl.classList.add(variant);
      }
      stepsOl.setAttribute('data-vforms-steps-style', stepsStyle);
    }

    function show(i) {
      idx = i;
      panels.forEach(function (panel, n) { panel.hidden = n !== idx; });
      labels.forEach(function (label, n) {
        var on = n === idx;
        var state = n < idx ? 'complete' : (on ? 'active' : 'upcoming');
        // Keep semantic hooks only — chrome CSS variants own the look (progress/circles/simple).
        label.classList.add('vforms-form-step');
        label.classList.toggle('is-active', on);
        label.setAttribute('data-vforms-step-active', on ? '1' : '0');
        label.setAttribute('data-vforms-step-state', state);
        var indexEl = label.querySelector('[data-vforms-step-index]');
        if (indexEl) {
          indexEl.className = 'vforms-form-step__index';
          if (stepsStyle === 'progress' && state === 'complete') {
            indexEl.textContent = '✓';
          } else {
            indexEl.textContent = String(n + 1);
          }
        }
      });
      if (prev) prev.hidden = idx === 0;
      if (next) next.hidden = idx >= panels.length - 1;
      if (submit) submit.hidden = idx < panels.length - 1;
      if (typeof form._vformsRefreshProgressionGate === 'function') {
        form._vformsRefreshProgressionGate();
      }
    }

    if (prev) prev.addEventListener('click', function (e) {
      if (e && typeof e.preventDefault === 'function') e.preventDefault();
      if (form.dataset.vformsLocked === '1') return;
      show(Math.max(0, idx - 1));
    });
    if (next) next.addEventListener('click', async function (e) {
      if (e && typeof e.preventDefault === 'function') e.preventDefault();
      if (form.dataset.vformsLocked === '1') return;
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
    form._vformsShowStep = show;
    show(0);
  }

  function boot(force) {
    document.querySelectorAll('[data-vforms-form-mount], [data-voodbuilder-form-mount]').forEach(function (mount) {
      if (!attr(mount, 'data-vforms-form-mount', 'data-voodbuilder-form-mount')) return;
      if (mount.dataset.vformsHydrating === '1') return;
      if (!force && mount.dataset.vformsBooted === '1') {
        var wired = mount.querySelector('[data-vforms-form-id][data-vforms-wired="1"], form[data-vforms-wired="1"]');
        if (wired) return;
      }
      mount.dataset.vformsBooted = '1';
      mount.dataset.vformsHydrating = '1';
      hydrateMount(mount).catch(function (err) {
        console.error('[vforms]', err);
      }).finally(function () {
        delete mount.dataset.vformsHydrating;
      });
    });
  }

  function rebootMountsIn(root) {
    if (!root || !root.querySelectorAll) return;
    root.querySelectorAll('[data-vforms-form-mount], [data-voodbuilder-form-mount]').forEach(function (mount) {
      delete mount.dataset.vformsBooted;
      mount.querySelectorAll('[data-vforms-form-id]').forEach(function (formEl) {
        delete formEl.dataset.vformsWired;
      });
    });
    boot(true);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () { boot(false); });
  } else {
    boot(false);
  }

  document.addEventListener('livewire:navigated', function () { boot(true); });
  document.addEventListener('livewire:init', function () {
    if (!window.Livewire || typeof window.Livewire.hook !== 'function') return;
    window.Livewire.hook('morph.updated', function (_context) {
      var el = _context && _context.el;
      if (!el) return;
      if (el.matches && (el.matches('[data-vforms-form-mount]') || el.matches('[data-vforms-builder-preview-root]'))) {
        rebootMountsIn(el);
        return;
      }
      if (el.querySelector && el.querySelector('[data-vforms-form-mount], [data-vforms-builder-preview-root]')) {
        rebootMountsIn(el);
      }
    });
  });

  window.VformsRuntime = { boot: boot, rebootMountsIn: rebootMountsIn };
})(window, document);
