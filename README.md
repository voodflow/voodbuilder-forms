# voodflow/voodbuilder-forms

Companion FilamentPHP 5 plugin for **managed forms**: page/element embeds, API-driven fields, mid-form gates, submission analytics, and optional **Voodflow** workflow nodes.

VoodBuilder and Voodflow never hard-depend on Forms. Forms announces itself:

- → VoodBuilder via `Voodbuilder::registerModule(FormsModule)` + `editorBlock()`
- → Voodflow via `Voodflow::nodePath()` + `Voodflow::registerEvent(FormSubmitted::class)`

## Install

```bash
composer require voodflow/voodbuilder-forms
php artisan vendor:publish --tag=voodbuilder-forms-migrations
php artisan migrate
php artisan vendor:publish --tag=voodbuilder-forms-assets
```

```php
->plugins([
    \Voodflow\Voodbuilder\VoodbuilderPlugin::make(),
    \Voodflow\VoodbuilderForms\VoodbuilderFormsPlugin::make(),
    \Voodflow\Voodflow\VoodflowPlugin::make(), // optional
])
```

## Layout today vs composable editor

| Layer | Role |
|-------|------|
| **Field registry** (`schema.fields`) | Name, type, validation, data sources, checks — admin source of truth |
| **Layout** | `width` / `help` / `intro_text` / **steps|tabs** (`settings.navigation`) |
| **Page editor** | Drop the named form block; add Text/Heading **around** it |

`settings.layout_mode`:

- `schema` (default) — `FormRenderer` builds the HTML
- `canvas` (roadmap) — page HTML owns composition; controls tagged `data-vb-field="{name}"` bind to the registry

See `src/Support/FormComposableArchitecture.php`.

### Steps / tabs (Filament-like)

1. Fields tab → add **Steps / tabs** (`id`, `label`)
2. On each field set **Step / tab id**
3. Settings → **Navigation** = Steps or Tabs

## Roadmap (composable canvas)

1. Expand-in-editor: materialize field components on the GrapesJS canvas  
2. Free text/columns beside bound fields  
3. `layout_mode=canvas` as default for design-heavy forms  

## Capabilities

| Capability | How |
|------------|-----|
| Create forms | Filament `FormResource` |
| Embed | Managed form blocks + `FormRenderer` |
| Collect & analyse | `BuilderFormSubmission` |
| API selects / search | `BuilderFormDataSource` |
| Mid-form gates | `CheckEngine` |
| Workflows | `FormSubmitted` + FormGate / FormLookup / SaveSubmission nodes |

## Config

See `config/voodbuilder-forms.php`.
