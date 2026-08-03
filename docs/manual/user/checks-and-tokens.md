---
title: Checks and tokens
description: Gate rules, multi-select meta, bypass, and progression lock.
---

# Checks and tokens

Checks (gates) compare a **Left** value to an optional **Right** value with an operator (`gte`, `gte_all`, `is_true`, …). Values may be literals or `{{dot.path}}` tokens resolved by `TokenResolver` against the runtime context (`fields` / `payload`, `resolved`, `meta`, `form`).

## Token syntax

| Pattern | Meaning |
|---------|---------|
| `{{fields.field_name}}` | Posted value for that field |
| `{{payload.field_name}}` | Same as `fields` (alias) |
| `{{resolved.field_name.value}}` | Lookup / select value after resolve |
| `{{resolved.field_name.label}}` | Lookup label |
| `{{resolved.field_name.meta.key}}` | Meta key from the field’s data source |
| `{{form.slug}}` / `{{form.name}}` / `{{form.id}}` | Current form |

Example:

```text
Left:  {{resolved.student_matricola.meta.training_level}}
Op:    gte
Right: 1
```

## Multi-select / tags meta

A **Tags** field resolves every selected value server-side. Meta keys become **lists**:

```text
{{resolved.labs.meta.required_level}}  →  [1, 4, 2]
```

Use list operators so **one** check covers all selected rooms (no per-room gate):

| Operator | Meaning |
|----------|---------|
| `gte_all` | Left ≥ every value in Right (empty Right → pass) |
| `lte_all` / `gt_all` / `lt_all` / `eq_all` | Same idea for other comparisons |

Aliases: `every_gte`, `gte_every` → `gte_all`.

```text
Left:  {{resolved.student_matricola.meta.training_level}}
Op:    gte_all
Right: {{resolved.labs.meta.required_level}}
```

When rooms are added/removed in the data source, this check keeps working — it always compares against the **resolved** meta of the current selection.

## Bypass (acknowledge / continue anyway)

Configure in admin — no custom JS:

1. Add a **checkbox** field (e.g. `continue_anyway`, label “Continua comunque”).
2. On the blocking check, set **Logic = OR** and add a second rule:

```text
Rule A: {{resolved.student_matricola.meta.training_valid}}  is_true
Rule B: {{fields.continue_anyway}}  is_true
```

3. Put both fields in **Trigger fields** (`student_matricola`, `continue_anyway`) for `on_change`, and mirror the same rules on `on_submit` if submit must stay gated.

The checkbox value is stored in the submission payload (intentional acknowledgement). Do not use bypass to skip authentication.

Toggling the bypass re-runs scoped `on_change` checks: when the OR rule passes, stale field/form errors clear and **Continue** unlocks. Navigating to later steps must keep `continue_anyway` in the client payload (step hide ≠ visibility hide).

## Progression lock (Continue / Submit)

When a check fails with `on_fail: block`:

- The public runtime **disables Continue** (wizard) and **Submit**.
- Advancing a step re-runs `on_change` / `on_step` checks **for the current step only** (checks whose `trigger_fields` intersect fields on that step, or checks with an empty `trigger_fields` list / matching optional `step` id). Later-step gates (e.g. teacher while still on student) are not evaluated yet.
- Final **Submit** still runs full `on_submit` checks (and any unscoped mid-form rules you mirror there).
- Clearing the failure (or satisfying a bypass rule) re-enables the buttons.

## Admin autocomplete

On **Forms → Edit → Checks / gates → Rules**, Left and Right are free-text inputs with a **datalist** of suggestions built from the current form’s fields:

1. Field value tokens (`{{fields.*}}`, `{{payload.*}}`)
2. For fields with a data source: `.value`, `.label`, and known `.meta.*` keys
3. Form identity tokens

You can always type a custom token or literal that is not in the list.

Meta keys come from:

- Field-level `meta_paths` keys
- HTTP source `meta_paths`
- Eloquent / Model Integration `meta_columns`
- Callbacks that implement `SuggestsMetaKeys` (see developer [Extending](../developer/extending))
