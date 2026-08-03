---
title: Fields and layouts
description: Field types, visibility, steps and tabs.
---

# Fields and layouts

## Field types

text, email, number, textarea, select, **tags** (multi-select chips), search, checkbox, radio, hidden, tel, url, date, datetime, verify, file, signature, heading, html, **comparison_list**.

**Verify** shows an input plus a button that calls the form verify endpoint (lookup + optional checks). No workflow engine required. Success and error messages stay next to the field until the value changes, verify runs again, or a blocking check replaces them — they are not cleared by Continue or other step-scoped `runChecks` sweeps.

**Tags** lets the user pick multiple options as chips via a **searchable combobox** (not a plain `<select>`). Bind a data source with mode `options` (load list, filter locally) or `search` (query the source as you type). Posted value is an array; resolved meta keys are lists usable with `gte_all` (see [Checks and tokens](./checks-and-tokens)). Optional: set **Verify button label** on a tags field only if you need an explicit re-check button; leave it empty so checks run on each add/remove (recommended).

**Comparison list** is display-only: it iterates `resolved[source_field].items` and compares a left token to each item’s meta key. Default **table** display shows three columns (item / meta / result). Configure headers and pass/fail result text in Filament. Use checks (`gte_all`) as the gate; the list/table is the per-row UX.

**Managed form in the page editor** is schema HTML, not Grapes layout children. Toggling Layers visibility on inner “Layout” nodes does nothing useful — edit fields in Forms admin. Re-drop the form block after schema/UI changes to refresh canvas markup.

**Checkbox** uses the Tailwind UI “list with description” pattern: control on the left, label + hint on the right. Markup combines Tailwind utilities with semantic `.vforms-*` classes; scoped chrome CSS keeps verify buttons and checkbox gaps visible in Filament Fill forms when the admin theme has not scanned `FormTailwind`.

## Layout width

Each field has `width`: `full` (default), `half`, `third`, or `two_thirds`. The renderer uses a 6-column grid (`md:grid-cols-6` utilities plus semantic `.vforms-form-grid` / `.vforms-form-field--half`). Put two `half` fields in the same step to share a row. Defaults come from the schema (`FormSchemaDefaults::field`) unless you override them in admin or in the page builder.

Standalone **/view** and **/embed** pages do **not** load the host Tailwind build. `FormChromeCss` (injected with every render) implements the layout utilities the markup needs — grid, gaps, half/full spans, checkbox spacing, panels — and keeps `[hidden]{display:none!important}` so inactive steps stay collapsed. Prefer this scoped CSS over a remote Tailwind CDN.

## Visibility

Per field: `always`, `when`, or `unless` with AND/OR rules. Rule `field` may be:

- a payload key (`continue_anyway`)
- a dotted path into lookup meta (`resolved.student_matricola.meta.training_valid`)
- a `{{token}}` (same context as checks)

Example — show a bypass checkbox only after verify when training is invalid:

```json
{
  "mode": "when",
  "logic": "and",
  "rules": [
    { "field": "resolved.student_matricola.meta.training_valid", "operator": "is_not_null" },
    { "field": "resolved.student_matricola.meta.training_valid", "operator": "is_false" }
  ]
}
```

`is_not_null` + `is_false` avoids showing the bypass before lookup (missing meta must not count as false). When visibility rules hide the field **on the active step** (e.g. training became valid), the runtime clears the checkbox. Hiding a field only because its **step panel** is inactive does **not** clear the value — `continue_anyway` must remain in the submit payload. The server re-evaluates visibility with enriched resolved meta and never trusts client “hidden” flags. Hiding a bypass does not weaken other gates — checks still use their OR rules.

## After submit

In **Settings → After submit**:

| Strategy | Behaviour |
|----------|-----------|
| **Reset** (default) | Clear values, return to step 1, show the success message |
| **Lock** | Stay on the current view; disable Submit, Back, and inputs; show the success message |

Configure the success message text in the same Settings tab.

## Steps / tabs

1. Add step definitions on the **Steps / tabs** tab.
2. Assign each field a step id on the Fields tab.
3. Settings → Navigation = Steps or Tabs.

Wizard **Continue** is disabled while blocking checks fail (and re-checked before advancing).
