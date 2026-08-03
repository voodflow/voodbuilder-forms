---
title: Checks and tokens
description: Gate rules and {{resolved.*.meta.*}} token autocomplete.
---

# Checks and tokens

Checks (gates) compare a **Left** value to an optional **Right** value with an operator (`gte`, `is_true`, …). Values may be literals or `{{dot.path}}` tokens resolved by `TokenResolver` against the runtime context (`fields` / `payload`, `resolved`, `meta`, `form`).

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
