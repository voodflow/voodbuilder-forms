# Companion & third-party integration

How **other packages** and the **host application** integrate with Vforms without forking it.

## Soft-gate model

| Companion | Availability check | Enable flags |
|-----------|--------------------|--------------|
| VoodBuilder | `class_exists(\Voodflow\Voodbuilder\Voodbuilder::class)` | `vforms.enabled`, not `vforms.standalone` |
| Voodflow | `class_exists(\Voodflow\Voodflow\Voodflow::class)` | `vforms.enabled`, `vforms.voodflow.enabled` |

Implementation: `Support\VoodbuilderIntegration`, `Support\VoodflowIntegration`.

Vforms **suggests** companions in `composer.json` but never requires them. Companions must treat Vforms the same way.

## Working with VoodBuilder

When VoodBuilder is present and standalone mode is off:

1. `VformsPlugin::register()` / `Vforms::activate()` registers `FormsModule` via `Voodbuilder::registerModule()`
2. `FormsEditorBlocks::register()` adds GrapesJS sidebar blocks
3. View composers inject `form-runtime.js` + theme bridge CSS on VoodBuilder public layouts
4. Canvas styles append Vforms CSS URLs without requiring VoodBuilder’s Vite theme to `@import` them

Host/app responsibilities:

- Publish `vforms-assets`
- Optionally scan Vforms paths in the Filament Vite theme (`FormTailwind.php`, `form-runtime.js`)
- Do **not** add `.vforms-*` rules inside VoodBuilder core CSS

Editor JS for the Forms companion lives in `resources/js/editor/plugin.js` and is published to `public/vendor/vforms/editor-plugin.js`. Prefer the VoodBuilder editor plugin bridge over patching GrapesJS.

## Working with Voodflow

When Voodflow is available, `FormsVoodflowServiceProvider` registers:

- Node path under `src/Nodes` via `Voodflow::nodePath()`
- Form lifecycle events for the workflow trigger picker

Forms UI must degrade gracefully when Voodflow is absent (labels/actions hidden by soft gates).

Event classes companions may listen to (also useful without Voodflow):

- `Voodflow\Vforms\Events\FormSubmitted`
- `Voodflow\Vforms\Events\FormActionTriggered`
- `Voodflow\Vforms\Events\FormCheckFailed`
- `Voodflow\Vforms\Events\FormRuleTriggered`

## Host ServiceProvider pattern

```php
use Voodflow\Vforms\Support\DataSources\DataSourceManager;
use Voodflow\Vforms\Support\Fields\FieldTypeRegistry;
use Voodflow\Vforms\Support\Rules\RuleActionRegistry;
use Voodflow\Vforms\Support\Rendering\RendererHooks;
use Voodflow\Vforms\Support\Analytics\AnalyticsHooks;

public function boot(): void
{
    app(FieldTypeRegistry::class)->register('sku', 'SKU', 'custom', true);

    app(DataSourceManager::class)->registerCallback(
        'users-by-email',
        \App\Forms\UsersByEmailLookup::class,
    );

    app(RuleActionRegistry::class)->register(
        'notify_slack',
        'Notify Slack',
        'pass',
        function (array $context): void { /* … */ },
    );

    app(RendererHooks::class)->afterForm(fn (array $ctx): string => '<!-- footer -->');

    app(AnalyticsHooks::class)->after(function ($form, string $event, $submission, array $payload, array $meta): void {
        // forward to your stack
    });
}
```

### Custom HTTP / Eloquent / static drivers

```php
app(DataSourceManager::class)->registerDriver('acme_crm', new AcmeCrmDriver);
```

Drivers implement `DataSourceDriverInterface`. Optional `SuggestsMetaKeys` powers Checks token autocomplete.

### Eloquent safety

Prefer **Model integrations** (`vforms_model_integrations`). Legacy FQCN configs must appear in `config('vforms.eloquent_allowlist')`.

## Filament plugin

```php
->plugins([
    \Voodflow\Vforms\VformsPlugin::make(),
])
```

Omitting the plugin disables admin resources even if Composer still installs the package. Public routes still register when `vforms.enabled` is true (by design for embed-only hosts — disable via config if unwanted).

## Config & env (companion-relevant)

| Key | Role |
|-----|------|
| `FORMS_STANDALONE` / `vforms.standalone` | Skip VoodBuilder module/blocks |
| `FORMS_VOODFLOW_ENABLED` | Toggle workflow bridge |
| `vforms.auto_register_module` | Register FormsModule during `Application::booting` without Filament plugin |
| `vforms.security.block_ssrf` | HTTP datasource + webhook URL checks |
| `vforms.callbacks` | Named callables for callback datasources |
| `vforms.http.*` | Timeouts; relative URLs off by default |

## Submissions pipeline (for companions)

`FormSubmissionService` owns validate → checks → persist → notify → webhook → auto-reply → events.

Companions should:

- Listen to domain events rather than wrapping the controller
- Use `FormWebhookDispatcher` only via form settings (or dispatch their own listener)
- Treat uploaded files through `FormUploadService` / `UploadGuard` allowlists

## Asset publishing for companions

Tag `vforms-assets` publishes:

| Source | Public path |
|--------|-------------|
| `resources/js/runtime/form-runtime.js` | `vendor/vforms/form-runtime.js` |
| `resources/js/editor/plugin.js` | `vendor/vforms/editor-plugin.js` |
| `resources/css/voodbuilder-bridge.css` | `vendor/vforms/voodbuilder-bridge.css` |
| `resources/dist/checks-flow.*` | `vendor/vforms/checks-flow.*` |

## Testing companions

Package unit tests live under `tests/Unit/`. Host feature coverage should assert soft-gates (VoodBuilder absent → no module fatal; Voodflow absent → no node discovery fatal).

See also [Extending](../manual/developer/extending.md) and [Security](../manual/developer/security.md).
