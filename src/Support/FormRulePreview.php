<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;

/**
 * Admin chrome for the IF→THEN rule studio (badges, live summary, preview).
 */
final class FormRulePreview
{
    /** Flat sidebar block — no nested gray cards (light mode was too boxy). */
    public const SURFACE = 'space-y-1.5 py-1';

    public const LABEL = 'text-xs font-medium text-gray-500 dark:text-gray-400';

    public const BODY = 'text-sm text-gray-950 dark:text-white';

    public const CHIP = 'inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium text-gray-600 dark:text-gray-300 bg-gray-950/5 dark:bg-white/10';

    public const DIVIDER = 'border-t border-gray-950/5 dark:border-white/10 pt-3 mt-1';

    /**
     * @return array<string, mixed>
     */
    public static function ruleFromGet(Get $get): array
    {
        return [
            'id' => $get('id'),
            'name' => $get('name'),
            'enabled' => $get('enabled') ?? true,
            'conditions' => [
                'operator' => $get('conditions.operator') ?? 'and',
                'rules' => $get('conditions.rules') ?? [],
            ],
            'actions' => $get('actions') ?? [],
            'else_actions' => $get('else_actions') ?? [],
            'evaluate_on' => $get('evaluate_on') ?? ['on_change', 'on_submit'],
            'step' => $get('step'),
        ];
    }

    /**
     * @param  array<string, mixed>  $rule
     */
    public static function badgesHtml(array $rule): HtmlString
    {
        $rule = FormRuleAst::normalizeRule($rule) ?? FormRuleAst::emptyRule();
        $enabled = (bool) ($rule['enabled'] ?? true);
        $evaluateOn = is_array($rule['evaluate_on'] ?? null) ? $rule['evaluate_on'] : [];
        $severity = FormRuleAst::actionSeverity($rule);

        $html = '<div class="flex flex-wrap gap-1.5">';
        $html .= self::filamentBadge(
            $enabled
                ? FormsLang::get('rules.badge_active', 'Active')
                : FormsLang::get('rules.badge_inactive', 'Inactive'),
            $enabled ? 'success' : 'gray',
        );
        if (in_array('on_change', $evaluateOn, true)) {
            $html .= self::filamentBadge(FormsLang::get('rules.when_on_change', 'On field change'), 'info');
        }
        if (in_array('on_submit', $evaluateOn, true)) {
            $html .= self::filamentBadge(FormsLang::get('rules.when_on_submit', 'On submit'), 'gray');
        }
        if (in_array('on_step', $evaluateOn, true)) {
            $html .= self::filamentBadge(FormsLang::get('rules.when_on_step', 'On step advance'), 'warning');
        }
        $html .= self::filamentBadge(
            $severity === 'warn'
                ? FormsLang::get('rules.action_warn', 'Warn')
                : FormsLang::get('rules.action_block', 'Block submit'),
            $severity === 'warn' ? 'warning' : 'danger',
        );
        if (FormRuleAst::hasElse($rule)) {
            $html .= self::filamentBadge(FormsLang::get('rules.badge_else', 'ELSE'), 'gray');
        }
        $html .= '</div>';

        return new HtmlString($html);
    }

    /**
     * @param  array<string, mixed>  $rule
     * @param  array<string, string>  $fieldLabels
     * @param  list<array<string, mixed>>  $schemaFields
     */
    public static function sidebarHtml(
        array $rule,
        array $fieldLabels,
        array $schemaFields,
        ?string $livewireId,
        ?string $locale = null,
    ): HtmlString {
        return FormsLang::withLocale($locale, function () use ($rule, $fieldLabels, $schemaFields, $livewireId): HtmlString {
            return new HtmlString(
                '<div class="space-y-4">'
                . (string) self::summaryHtml($rule, $fieldLabels, $schemaFields, $locale)
                . (string) self::previewHtml($rule, $fieldLabels, $schemaFields, $livewireId, $locale)
                . '</div>',
            );
        });
    }

    /**
     * Live summary + used fields (safe to re-render without remounting the Alpine preview).
     *
     * @param  array<string, mixed>  $rule
     * @param  array<string, string>  $fieldLabels
     * @param  list<array<string, mixed>>  $schemaFields
     */
    public static function summaryHtml(
        array $rule,
        array $fieldLabels,
        array $schemaFields,
        ?string $locale = null,
    ): HtmlString {
        return FormsLang::withLocale($locale, function () use ($rule, $fieldLabels, $schemaFields): HtmlString {
            $normalized = FormRuleAst::normalizeRule($rule) ?? FormRuleAst::emptyRule();
            $summary = FormRuleAst::liveSummary($normalized, $fieldLabels, $schemaFields);
            $used = FormRuleAst::inferTriggerFields($normalized);

            $chips = '';
            foreach ($used as $name) {
                $label = $fieldLabels[$name] ?? $name;
                $chips .= '<span class="' . self::CHIP . '">'
                    . e($label) . '</span>';
            }

            $usedHtml = $used === []
                ? ''
                : '<div>'
                    . '<div class="' . self::LABEL . ' mb-1.5">' . e(FormsLang::get('rules.used_fields', 'Used fields')) . '</div>'
                    . '<div class="flex flex-wrap gap-1.5">' . $chips . '</div></div>';

            return new HtmlString(
                '<div class="space-y-4">'
                . '<div class="' . self::SURFACE . '">'
                . '<div class="' . self::LABEL . ' mb-1">' . e(FormsLang::get('rules.live_summary', 'Live summary')) . '</div>'
                . '<p class="' . self::BODY . ' leading-relaxed">' . e($summary) . '</p>'
                . '</div>'
                . $usedHtml
                . '<p class="text-xs text-gray-500 dark:text-gray-400">'
                . e(FormsLang::get(
                    'rules.deps_note',
                    'Dependencies are inferred automatically from the fields used in this rule.',
                ))
                . '</p>'
                . '</div>',
            );
        });
    }

    /**
     * Interactive IF sandbox (Alpine). Re-render only when IF conditions change.
     *
     * @param  array<string, mixed>  $rule
     * @param  array<string, string>  $fieldLabels
     * @param  list<array<string, mixed>>  $schemaFields
     */
    public static function previewHtml(
        array $rule,
        array $fieldLabels,
        array $schemaFields,
        ?string $livewireId,
        ?string $locale = null,
    ): HtmlString {
        return FormsLang::withLocale($locale, function () use ($rule, $fieldLabels, $schemaFields, $livewireId): HtmlString {
            $normalized = FormRuleAst::normalizeRule($rule) ?? FormRuleAst::emptyRule();
            $slots = self::previewSlots($normalized, $schemaFields, $fieldLabels);

            return new HtmlString(self::previewPanelHtml($normalized, $slots, $livewireId));
        });
    }

    /**
     * @param  array<string, mixed>  $rule
     * @param  list<array<string, mixed>>  $schemaFields
     * @param  array<string, string>  $fieldLabels
     * @return list<array<string, mixed>>
     */
    public static function previewSlots(array $rule, array $schemaFields, array $fieldLabels = []): array
    {
        $fieldsByName = [];
        foreach ($schemaFields as $field) {
            if (! is_array($field)) {
                continue;
            }
            $name = trim((string) ($field['name'] ?? ''));
            if ($name !== '') {
                $fieldsByName[$name] = $field;
            }
        }

        $slots = [];
        $seen = [];
        $conditions = is_array($rule['conditions']['rules'] ?? null) ? $rule['conditions']['rules'] : [];

        foreach ($conditions as $condition) {
            if (! is_array($condition)) {
                continue;
            }
            $raw = $condition['field'] ?? null;
            if (! is_string($raw) || $raw === '') {
                continue;
            }
            $slot = self::slotFromToken($raw, $fieldsByName, $fieldLabels, $condition);
            if ($slot === null || isset($seen[$slot['id']])) {
                continue;
            }
            $seen[$slot['id']] = true;
            $slots[] = $slot;
        }

        return $slots;
    }

    /**
     * @param  array<string, mixed>  $rule
     * @param  array<string, mixed>  $fields
     * @param  array<string, mixed>  $resolved
     * @return array{matched: bool, passed: bool, message: ?string, severity: string}
     */
    public static function evaluate(array $rule, array $fields, array $resolved = []): array
    {
        $engine = new CheckEngine;
        $result = $engine->evaluateRuleAst($rule, [
            'fields' => $fields,
            'payload' => $fields,
            'resolved' => $resolved,
            'meta' => [],
        ]);

        $matched = (bool) ($result['matched'] ?? false);
        $normalized = FormRuleAst::normalizeRule($rule) ?? FormRuleAst::emptyRule();
        $branch = $result['branch'] ?? ($matched ? 'then' : null);
        $severity = (string) ($result['severity'] ?? FormRuleAst::actionSeverity($normalized));
        $customMessage = $branch === 'else'
            ? FormRuleAst::elseActionMessage($normalized)
            : FormRuleAst::actionMessage($normalized);

        return [
            'matched' => $matched,
            'branch' => $branch,
            'passed' => (bool) ($result['passed'] ?? true),
            'message' => $branch !== null && $customMessage !== '' ? $customMessage : null,
            'severity' => $severity,
        ];
    }

    /**
     * @param  array<string, mixed>  $fieldsByName
     * @param  array<string, string>  $fieldLabels
     * @param  array<string, mixed>  $condition
     * @return array<string, mixed>|null
     */
    private static function slotFromToken(
        string $token,
        array $fieldsByName,
        array $fieldLabels,
        array $condition,
    ): ?array {
        $token = trim($token);
        $record = FormRuleAst::fieldNameFromToken($token);
        $meta = null;

        if (preg_match('/\.meta\.([^.}]+)(?:}})?$/', $token, $m) === 1) {
            $meta = $m[1];
        }

        if ($record === '') {
            return null;
        }

        $schemaField = $fieldsByName[$record] ?? [];
        $type = (string) ($schemaField['type'] ?? 'text');
        $label = $fieldLabels[$record] ?? (string) ($schemaField['label'] ?? $record);
        if ($meta !== null) {
            $label = $label . ' · ' . CheckTokenSuggestions::metaLabel($meta);
        }

        $operator = Comparison::normalizeOperator($condition['operator'] ?? '');
        $isCheckbox = $type === 'checkbox'
            || ($meta === null && in_array($operator, ['is_true', 'is_false'], true));

        $default = $condition['value'] ?? null;
        if ($isCheckbox) {
            $input = 'checkbox';
            // Match the operator so the first paint shows a firing rule when possible.
            $default = $operator === 'is_true';
        } elseif (in_array($operator, ['lt', 'lte', 'gt', 'gte'], true) || is_numeric($default)) {
            $input = 'number';
            $threshold = is_numeric($default) ? (float) $default : 0.0;
            $default = match ($operator) {
                'lt' => $threshold > 0 ? $threshold - 1 : 0,
                'lte', 'gte' => $threshold,
                'gt' => $threshold + 1,
                default => ($default === null || $default === '') ? 0 : $default,
            };
        } else {
            $input = 'text';
            $default = is_scalar($default) ? (string) $default : '';
        }

        if ($meta !== null) {
            return [
                'id' => 'resolved.' . $record . '.meta.' . $meta,
                'kind' => 'resolved_meta',
                'record' => $record,
                'meta' => $meta,
                'name' => $record,
                'label' => $label,
                'input' => $input === 'checkbox' ? 'text' : $input,
                'default' => $default,
            ];
        }

        return [
            'id' => 'fields.' . $record,
            'kind' => $input === 'checkbox' ? 'checkbox' : 'field',
            'name' => $record,
            'label' => $fieldLabels[$record] ?? $label,
            'input' => $input,
            'default' => $default,
        ];
    }

    /**
     * @param  array<string, mixed>  $rule
     * @param  list<array<string, mixed>>  $slots
     */
    private static function previewPanelHtml(array $rule, array $slots, ?string $livewireId): string
    {
        $title = e(FormsLang::get('rules.preview', 'Preview'));
        $ok = e(FormsLang::get('rules.preview_ok', 'Would allow continue'));
        $blocked = e(FormsLang::get('rules.preview_blocked', 'Would block'));
        $warned = e(FormsLang::get('rules.preview_warned', 'Would warn'));
        $matchedLabel = e(FormsLang::get('rules.preview_matched', 'MATCHED'));
        $notMatchedLabel = e(FormsLang::get('rules.preview_not_matched', 'NOT MATCHED'));
        $thenFired = e(FormsLang::get('rules.preview_then_fired', 'THEN applied'));
        $elseFired = e(FormsLang::get('rules.preview_else_fired', 'ELSE applied'));
        $empty = e(FormsLang::get('rules.preview_empty', 'Add IF conditions to preview this rule.'));

        if ($slots === [] || $livewireId === null || $livewireId === '') {
            return '<div class="' . self::SURFACE . ' ' . self::DIVIDER . '">'
                . '<div class="' . self::LABEL . ' mb-1">' . $title . '</div>'
                . '<p class="text-sm text-gray-500 dark:text-gray-400">' . $empty . '</p></div>';
        }

        $defaults = [];
        $fieldsHtml = '';
        foreach ($slots as $index => $slot) {
            if (! is_array($slot) || ($slot['id'] ?? '') === '') {
                continue;
            }
            $defaults[] = $slot['default'] ?? '';
            $label = e((string) ($slot['label'] ?? ''));
            $slotIndex = count($defaults) - 1;
            if (($slot['kind'] ?? '') === 'checkbox' || ($slot['input'] ?? '') === 'checkbox') {
                $fieldsHtml .= '<label class="flex items-center gap-2 py-1 text-sm text-gray-950 dark:text-white">'
                    . '<input type="checkbox" class="fi-checkbox-input" x-model="values[' . $slotIndex . ']" @change="run()">'
                    . '<span>' . $label . '</span></label>';
            } else {
                $type = ($slot['input'] ?? 'text') === 'number' ? 'number' : 'text';
                $fieldsHtml .= '<label class="block space-y-1">'
                    . '<span class="' . self::LABEL . '">' . $label . '</span>'
                    . '<input type="' . $type . '" class="vforms-rp-input" x-model="values[' . $slotIndex . ']" @input="run()">'
                    . '</label>';
            }
        }

        $cfg = [
            'livewireId' => $livewireId,
            'ruleId' => (string) ($rule['id'] ?? ''),
            'rule' => $rule,
            'slots' => array_values(array_filter($slots, static fn ($s): bool => is_array($s) && ($s['id'] ?? '') !== '')),
            'values' => $defaults,
            'labels' => compact('ok', 'blocked', 'warned', 'matchedLabel', 'notMatchedLabel', 'thenFired', 'elseFired'),
        ];
        $b64 = base64_encode((string) json_encode($cfg, JSON_UNESCAPED_UNICODE));

        $howTo = e(FormsLang::get(
            'rules.preview_help',
            'Change the values below to simulate the IF side. The result updates immediately.',
        ));

        return '<div class="' . self::SURFACE . ' ' . self::DIVIDER . '" wire:ignore x-data="vformsRulePreview(\'' . $b64 . '\')">'
            . '<div class="' . self::LABEL . ' mb-1">' . $title . '</div>'
            . '<p class="mb-2 text-xs text-gray-500 dark:text-gray-400">' . $howTo . '</p>'
            . '<div class="space-y-2">' . $fieldsHtml . '</div>'
            . '<div class="mt-3 rounded-lg px-3 py-2 text-sm" x-show="status" x-cloak :class="bannerClass">'
            . '<div class="flex flex-wrap items-center justify-between gap-2">'
            . '<p class="font-medium" x-text="status"></p>'
            . '<span class="rounded-full px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide" :class="badgeClass" x-text="matchBadge"></span>'
            . '</div>'
            . '<p class="mt-1 text-xs opacity-80" x-show="branchLabel" x-text="branchLabel"></p>'
            . '<p class="mt-1 text-gray-700 dark:text-gray-200" x-show="message" x-text="message"></p>'
            . '</div>'
            . '</div>';
    }

    public static function chromeStyle(): string
    {
        return <<<'CSS'
<style>
/* Preview inputs: Filament dark class is on <html>, Tailwind in PHP strings is not compiled. */
.vforms-rp-input {
  display: block;
  width: 100%;
  border-radius: 0.5rem;
  border: 0;
  background-color: rgb(255 255 255);
  padding: 0.375rem 0.75rem;
  font-size: 0.875rem;
  line-height: 1.5rem;
  color: rgb(3 7 18);
  box-shadow: inset 0 0 0 1px rgb(3 7 18 / 0.1);
  outline: none;
}
.vforms-rp-input:focus {
  box-shadow: inset 0 0 0 2px var(--primary-600, #d97706);
}
.dark .vforms-rp-input {
  background-color: rgb(255 255 255 / 0.05);
  color: rgb(255 255 255);
  box-shadow: inset 0 0 0 1px rgb(255 255 255 / 0.12);
}
.dark .vforms-rp-input:focus {
  box-shadow: inset 0 0 0 2px var(--primary-400, #fbbf24);
}
/* Flatten condition rows: light inset ring instead of heavy nested cards. */
.vforms-rule-studio .fi-fo-repeater-item {
  background-color: transparent !important;
  box-shadow: inset 0 0 0 1px rgb(3 7 18 / 0.06) !important;
}
.dark .vforms-rule-studio .fi-fo-repeater-item {
  box-shadow: inset 0 0 0 1px rgb(255 255 255 / 0.08) !important;
}
.vforms-badge {
  display: inline-flex;
  align-items: center;
  border-radius: 0.375rem;
  padding: 0.125rem 0.5rem;
  font-size: 0.65rem;
  font-weight: 700;
  letter-spacing: 0.04em;
  vertical-align: middle;
}
.vforms-badge-if {
  background: rgb(17 24 39);
  color: #fff;
}
.dark .vforms-badge-if {
  background: rgb(255 255 255 / 0.9);
  color: rgb(17 24 39);
}
.vforms-badge-then {
  background: rgb(124 58 237);
  color: #fff;
}
.vforms-badge-else {
  background: rgb(100 116 139);
  color: #fff;
}
</style>
CSS;
    }

    public static function alpineScript(): string
    {
        return self::chromeStyle() . <<<'JS'
<script>
window.vformsRulePreview = window.vformsRulePreview || function (b64) {
  const bin = atob(b64)
  const bytes = Uint8Array.from(bin, (c) => c.charCodeAt(0))
  const cfg = JSON.parse(new TextDecoder().decode(bytes))
  const values = {}
  ;(cfg.slots || []).forEach((slot, i) => {
    values[i] = Array.isArray(cfg.values) ? cfg.values[i] : (slot.default ?? '')
  })

  const isBlank = (v) => v === null || v === undefined || v === ''
  const isNumeric = (v) => !isBlank(v) && !Number.isNaN(Number(v))
  const toBool = (v) => {
    if (typeof v === 'boolean') return v
    if (typeof v === 'number') return v !== 0
    if (typeof v === 'string') {
      const s = v.trim().toLowerCase()
      if (['1', 'true', 'yes', 'on'].includes(s)) return true
      if (['0', 'false', 'no', 'off', ''].includes(s)) return false
    }
    return !!v
  }
  const stripToken = (raw) => String(raw ?? '').replace(/^\{\{\s*|\s*\}\}$/g, '').trim()
  const resolveToken = (raw, fields, resolved) => {
    if (raw === null || raw === undefined) return null
    if (typeof raw === 'number' || typeof raw === 'boolean') return raw
    const t = stripToken(raw)
    if (t === '') return ''
    let m = t.match(/^fields\.(.+)$/)
    if (m) return fields[m[1]] ?? null
    m = t.match(/^resolved\.([^.]+)\.meta\.(.+)$/)
    if (m) return resolved[m[1]]?.meta?.[m[2]] ?? null
    m = t.match(/^resolved\.([^.]+)(?:\.value)?$/)
    if (m) {
      const row = resolved[m[1]]
      if (row && typeof row === 'object' && 'value' in row) return row.value
      return row ?? null
    }
    if (Object.prototype.hasOwnProperty.call(fields, t)) return fields[t]
    if (/^-?\d+(\.\d+)?$/.test(t)) return Number(t)
    return raw
  }
  const compare = (left, op, right) => {
    switch (op) {
      case 'eq': return isNumeric(left) && isNumeric(right) ? Number(left) === Number(right) : String(left) === String(right)
      case 'neq': return !(isNumeric(left) && isNumeric(right) ? Number(left) === Number(right) : String(left) === String(right))
      case 'gt': return isNumeric(left) && Number(left) > Number(right)
      case 'gte': return isNumeric(left) && Number(left) >= Number(right)
      case 'lt': return isNumeric(left) && Number(left) < Number(right)
      case 'lte': return isNumeric(left) && Number(left) <= Number(right)
      case 'is_true': return toBool(left) === true
      case 'is_false': return toBool(left) === false
      case 'is_null': return left === null || left === undefined
      case 'is_not_null': return left !== null && left !== undefined
      case 'is_empty': return isBlank(left) || (Array.isArray(left) && left.length === 0)
      case 'is_not_empty': return !isBlank(left) && !(Array.isArray(left) && left.length === 0)
      case 'contains': {
        const needle = String(right ?? '').trim().toLowerCase()
        if (!needle) return false
        return String(left ?? '').toLowerCase().includes(needle)
      }
      case 'not_contains': {
        const needle = String(right ?? '').trim().toLowerCase()
        if (!needle) return true
        return !String(left ?? '').toLowerCase().includes(needle)
      }
      case 'starts_with': {
        const needle = String(right ?? '').trim().toLowerCase()
        return needle !== '' && String(left ?? '').toLowerCase().startsWith(needle)
      }
      case 'ends_with': {
        const needle = String(right ?? '').trim().toLowerCase()
        return needle !== '' && String(left ?? '').toLowerCase().endsWith(needle)
      }
      default:
        return null
    }
  }
  const pickOutcome = (actions) => {
    let severity = 'block'
    let message = ''
    for (const a of (Array.isArray(actions) ? actions : [])) {
      if (!a || typeof a !== 'object') continue
      if (a.type === 'warn') severity = 'warn'
      const msg = String(a.message || '').trim()
      if (msg) message = msg
    }
    return { severity, message }
  }
  const evaluateLocal = (rule, fields, resolved) => {
    const conditions = rule?.conditions?.rules
    if (!Array.isArray(conditions) || conditions.length === 0) {
      return { matched: false, branch: null, severity: 'block', message: '', local: true }
    }
    const logic = String(rule?.conditions?.operator || 'and').toLowerCase() === 'or' ? 'or' : 'and'
    const results = []
    for (const c of conditions) {
      if (!c || typeof c !== 'object') continue
      const op = String(c.operator || 'eq').toLowerCase()
      const left = resolveToken(c.field ?? c.left, fields, resolved)
      const needsRight = !['is_null','is_not_null','is_empty','is_not_empty','is_true','is_false'].includes(op)
      const right = needsRight ? resolveToken(c.value ?? c.right, fields, resolved) : null
      const ok = compare(left, op, right)
      if (ok === null) return null
      results.push(!!ok)
    }
    if (results.length === 0) return { matched: false, branch: null, severity: 'block', message: '', local: true }
    const matched = logic === 'or' ? results.some(Boolean) : results.every(Boolean)
    const elseActions = Array.isArray(rule.else_actions) ? rule.else_actions : []
    if (matched) {
      return { matched: true, branch: 'then', ...pickOutcome(rule.actions), local: true }
    }
    if (elseActions.length > 0) {
      return { matched: false, branch: 'else', ...pickOutcome(elseActions), local: true }
    }
    return { matched: false, branch: null, severity: 'block', message: '', local: true }
  }

  return {
    livewireId: cfg.livewireId,
    ruleId: cfg.ruleId,
    fallbackRule: cfg.rule || null,
    slots: cfg.slots || [],
    values,
    labels: cfg.labels || {},
    status: '',
    message: '',
    matchBadge: '',
    branchLabel: '',
    bannerClass: '',
    badgeClass: '',
    _seq: 0,
    init() {
      this.$nextTick(() => this.run())
    },
    coerce(slot, raw) {
      if (slot.kind === 'checkbox' || slot.input === 'checkbox') return !!raw
      if (slot.input === 'number' && raw !== '' && raw !== null && !Number.isNaN(Number(raw))) return Number(raw)
      return raw
    },
    applyResult(result) {
      const matched = !!(result && result.matched)
      const branch = result?.branch || null
      const severity = result?.severity || 'block'
      this.matchBadge = matched
        ? (this.labels.matchedLabel || 'MATCHED')
        : (this.labels.notMatchedLabel || 'NOT MATCHED')
      this.badgeClass = matched
        ? 'bg-success-600/15 text-success-700 dark:text-success-400'
        : 'bg-gray-500/15 text-gray-700 dark:text-gray-300'
      this.branchLabel = branch === 'then'
        ? (this.labels.thenFired || 'THEN applied')
        : (branch === 'else' ? (this.labels.elseFired || 'ELSE applied') : '')
      if (!branch) {
        this.status = this.labels.ok || 'Would allow continue'
        this.bannerClass = 'bg-success-50 text-success-800 dark:bg-success-400/10 dark:text-success-300'
        this.message = ''
      } else if (severity === 'warn') {
        this.status = this.labels.warned || 'Would warn'
        this.bannerClass = 'bg-warning-50 text-warning-900 dark:bg-warning-400/10 dark:text-warning-200'
        this.message = result?.message || ''
      } else {
        this.status = this.labels.blocked || 'Would block'
        this.bannerClass = 'bg-danger-50 text-danger-900 dark:bg-danger-400/10 dark:text-danger-200'
        this.message = result?.message || ''
      }
    },
    async run() {
      const seq = ++this._seq
      const fields = {}
      const resolved = {}
      this.slots.forEach((slot, i) => {
        const value = this.coerce(slot, this.values[i])
        if (slot.kind === 'resolved_meta') {
          if (!resolved[slot.record]) resolved[slot.record] = { value: null, meta: {} }
          resolved[slot.record].meta[slot.meta] = value
        } else if (slot.name) {
          fields[slot.name] = value
        }
      })
      const rule = this.fallbackRule || { id: this.ruleId }
      const local = evaluateLocal(rule, fields, resolved)
      if (local) {
        if (seq !== this._seq) return
        this.applyResult(local)
        return
      }
      try {
        const component = window.Livewire?.find(this.livewireId)
        if (!component?.call) return
        const result = await component.call('evaluateRulePreview', rule, fields, resolved)
        if (seq !== this._seq) return
        this.applyResult(result)
      } catch (e) {
        if (seq !== this._seq) return
        this.status = 'Preview failed'
        this.bannerClass = 'bg-danger-50 text-danger-900'
        this.message = String(e)
      }
    }
  }
}
</script>
JS;
    }

    private static function filamentBadge(string $label, string $color): string
    {
        try {
            return Blade::render(
                '<x-filament::badge :color="$color" size="sm">{{ $label }}</x-filament::badge>',
                ['color' => $color, 'label' => $label],
            );
        } catch (\Throwable) {
            return '<span class="' . self::CHIP . '">'
                . e($label) . '</span>';
        }
    }
}
