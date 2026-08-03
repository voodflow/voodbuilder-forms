---
title: Extending
description: Field types, data sources, and events.
---

# Extending

## Field types

```php
app(\Voodflow\Vforms\Support\Fields\FieldTypeRegistry::class)
    ->register('sku', ['label' => 'SKU', 'supports_data_source' => true]);
```

## Data sources

- **http** — absolute URLs, SSRF-checked
- **eloquent** — only models listed in `eloquent_allowlist`
- **callback** — named callables from `config('vforms.callbacks')` or `DataSourceManager::registerCallback()`

## Events

- `FormSubmitted`
- `FormActionTriggered`
- `FormCheckFailed`

Optional Voodflow registration happens only when `voodflow/voodflow` is installed and `vforms.voodflow.enabled` is true.
