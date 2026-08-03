---
title: Fields and layouts
description: Field types, visibility, steps and tabs.
---

# Fields and layouts

## Field types

text, email, number, textarea, select, search, checkbox, radio, hidden, tel, url, date, datetime, verify, file, signature, heading, html.

**Verify** shows an input plus a button that calls the form verify endpoint (lookup + optional checks). No workflow engine required.

## Visibility

Per field: `always`, `when`, or `unless` with AND/OR rules against other field values. The browser hides fields for UX; the server re-evaluates and never trusts client “hidden” flags.

## Steps / tabs

1. Add step definitions on the Fields tab.
2. Assign each field a step id.
3. Settings → Navigation = Steps or Tabs.
