---
title: Extending
description: Field types, rule actions, renderer/analytics hooks, data sources, and events.
---

# Extending

## Field types

```php
app(\Voodflow\Vforms\Support\Fields\FieldTypeRegistry::class)
    ->register('sku', 'SKU', 'custom', true);
```

## Custom rule actions

Beyond built-in `block` / `warn` / `show_message` / `trigger_workflow`:

```php
app(\Voodflow\Vforms\Support\Rules\RuleActionRegistry::class)
    ->register('notify_slack', 'Notify Slack', 'pass', function (array $context): void {
        // $context: form, trigger, rule, result, action, payload, resolved, meta
    });
```

## Renderer hooks

```php
$hooks = app(\Voodflow\Vforms\Support\Rendering\RendererHooks::class);
$hooks->beforeField(fn (array $ctx): string => '<!-- field: '.$ctx['field_name'].' -->');
$hooks->afterForm(fn (array $ctx): string => '<p class="legal">…</p>');
```

Hooks: `before_form`, `after_form`, `before_field`, `after_field`, `before_actions`, `after_actions`.

## Analytics hooks

```php
$analytics = app(\Voodflow\Vforms\Support\Analytics\AnalyticsHooks::class);
$analytics->before(function ($form, string $event, $submission, array $payload, array $meta): bool {
    return $event !== 'view'; // return false to skip persistence
});
$analytics->after(function ($form, string $event, $submission, array $payload, array $meta): void {
    // forward to your analytics stack
});
```

## Data sources

- **http** — absolute URLs, SSRF-checked (`isSafeHttpUrl`), **redirects disabled**
- **eloquent** (UI: Model integration) — selects a **Vforms** Model Integration (`vforms_model_integrations`); value/label/search/meta come from its essential fields. No dependency on voodflow. Legacy FQCN + `eloquent_allowlist` still works if `model_integration_id` is absent.
- **callback** — named callables from `config('vforms.callbacks')` or `DataSourceManager::registerCallback()`

Register custom drivers with `DataSourceManager::registerDriver($name, $driver)`. See [Companion integration](../../developer/companion-integration.md).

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
- `FormRuleTriggered`

Optional Voodflow registration happens only when `voodflow/voodflow` is installed and `vforms.voodflow.enabled` is true.

## Standalone submit extras

Per-form settings (Filament → Settings):

- `after_submit=redirect` + `redirect_url` / `thank_you_page`
- `webhook` — native outbound POST (HMAC optional)
- `captcha` — Turnstile / reCAPTCHA (keys in `config/vforms.php`)
- `auto_reply` — mail to submitter email field
- `prefill` — query / auth / signed token
