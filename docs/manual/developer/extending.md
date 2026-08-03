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

### Declaring meta keys for Checks autocomplete

Host callback classes (and drivers) may implement `Voodflow\Vforms\Support\DataSources\Contracts\SuggestsMetaKeys` so Filament Checks Left/Right can suggest `{{resolved.field.meta.key}}` tokens without hardcoding app keys into Vforms:

```php
use Voodflow\Vforms\Support\DataSources\Contracts\SuggestsMetaKeys;

final class UsersByEmailLookup implements SuggestsMetaKeys
{
    public function suggestMetaKeys(array $config = []): array
    {
        return ['access_level', 'department'];
    }

    public function __invoke(array $params, array $config = []): array
    {
        // return list of { value, label, meta }
    }
}

app(DataSourceManager::class)
    ->registerCallback('users-by-email', UsersByEmailLookup::class);
```

HTTP sources expose keys from `config.meta_paths`; Eloquent / Model Integration from `meta_columns`. Field-level `meta_paths` keys are always merged into suggestions.

See also the user guide [Checks and tokens](../user/checks-and-tokens).

## Model integrations

Configure Eloquent models under **Forms → Model integrations** (fields + relations). Form data sources then only pick which integration to use.

## Events

- `FormSubmitted`
- `FormActionTriggered`
- `FormCheckFailed`

Optional Voodflow registration happens only when `voodflow/voodflow` is installed and `vforms.voodflow.enabled` is true.
