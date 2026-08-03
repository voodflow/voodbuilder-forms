---
title: Fields and layouts
description: Field types, visibility, steps and tabs.
---

# Fields and layouts

## Field types

text, email, number, textarea, select, **tags** (multi-select chips), search, checkbox, radio, hidden, tel, url, date, datetime, verify, file, signature, heading, html.

**Verify** shows an input plus a button that calls the form verify endpoint (lookup + optional checks). No workflow engine required. Success and error messages stay next to the field until the value changes, verify runs again, or a blocking check replaces them — they are not cleared by Continue or other step-scoped `runChecks` sweeps.

**Tags** lets the user pick multiple options as chips. Bind a data source with mode `options` (same as select). Posted value is an array; resolved meta keys are lists usable with `gte_all` (see [Checks and tokens](./checks-and-tokens)).

## Visibility

Per field: `always`, `when`, or `unless` with AND/OR rules against other field values. The browser hides fields for UX; the server re-evaluates and never trusts client “hidden” flags.

## Steps / tabs

1. Add step definitions on the **Steps / tabs** tab.
2. Assign each field a step id on the Fields tab.
3. Settings → Navigation = Steps or Tabs.

Wizard **Continue** is disabled while blocking checks fail (and re-checked before advancing).