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
- **eloquent** (UI: Model integration) — selects a **Vforms** Model Integration (`vforms_model_integrations`); value/label/search/meta come from its essential fields. No dependency on voodflow. Legacy FQCN + `eloquent_allowlist` still works if `model_integration_id` is absent.
- **callback** — named callables from `config('vforms.callbacks')` or `DataSourceManager::registerCallback()`

## Model integrations

Configure Eloquent models under **Forms → Model integrations** (fields + relations). Form data sources then only pick which integration to use.

## Events

- `FormSubmitted`
- `FormActionTriggered`
- `FormCheckFailed`

Optional Voodflow registration happens only when `voodflow/voodflow` is installed and `vforms.voodflow.enabled` is true.
