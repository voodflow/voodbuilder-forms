---
title: Fields and layouts
description: Field types, visibility, steps and tabs.
---

# Fields and layouts

## Field types

text, email, number, textarea, select, **tags** (multi-select chips), search, checkbox, radio, hidden, tel, url, date, datetime, verify, file, signature, heading, html, **comparison_list**.

**Verify** shows an input plus a button that calls the form verify endpoint (lookup + optional checks). No workflow engine required. Success and error messages stay next to the field until the value changes, verify runs again, or a blocking check replaces them — they are not cleared by Continue or other step-scoped `runChecks` sweeps.

**Tags** lets the user pick multiple options as chips. Bind a data source with mode `options` (same as select). Posted value is an array; resolved meta keys are lists usable with `gte_all` (see [Checks and tokens](./checks-and-tokens)). Optional: set **Verify button label** on a tags field to show a button that re-resolves all selected values and runs checks (same messages / status persistence as verify fields). Leave the label empty to rely on selection-change checks only.

**Comparison list** is display-only: it iterates `resolved[source_field].items` and compares a left token (e.g. student training level) to each item’s meta key with an operator (`gte`, …). Configure pass/fail row templates in Filament (`row_pass` / `row_fail` with `{{item.label}}`, `{{item.meta.*}}`, `{{left}}`, `{{right}}`). Use checks (`gte_all`) as the gate; the list is the per-row UX.

**Checkbox** uses the Tailwind UI “list with description” pattern: control on the left, label + hint on the right. Markup combines Tailwind utilities with semantic `.vforms-*` classes; scoped chrome CSS keeps verify buttons and checkbox gaps visible in Filament Fill forms when the admin theme has not scanned `FormTailwind`.

## Layout width

Each field has `width`: `full` (default), `half`, `third`, or `two_thirds`. The renderer uses a 6-column Tailwind grid (`md:grid-cols-6`); put two `half` fields in the same step to share a row. Defaults come from the schema (`FormSchemaDefaults::field`) unless you override them in admin or in the page builder.

## Visibility

Per field: `always`, `when`, or `unless` with AND/OR rules against other field values. The browser hides fields for UX; the server re-evaluates and never trusts client “hidden” flags.

## Steps / tabs

1. Add step definitions on the **Steps / tabs** tab.
2. Assign each field a step id on the Fields tab.
3. Settings → Navigation = Steps or Tabs.

Wizard **Continue** is disabled while blocking checks fail (and re-checked before advancing).
