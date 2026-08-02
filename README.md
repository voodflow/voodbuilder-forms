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

## Voodflow nodes

Forms registers three workflow nodes when Voodflow is present:

| Node | Role |
|------|------|
| Form Gate | Branch on payload/resolved meta (`true` / `false`) |
| Form Lookup | Resolve a Forms data source |
| Save Form Submission | Create/update a submission row |

UI follows the same React pattern as vtuts/vdocs (`components/*.jsx` + `voodflow:build-node`):

```bash
php artisan voodflow:build-node FormGateNode
php artisan voodflow:build-node FormLookupNode
php artisan voodflow:build-node FormSaveSubmissionNode
```

## Admin fill + visibility

On each form (General tab):

| Toggle | Effect |
|--------|--------|
| **Available in page editor / front** | GrapesJS block + public `/forms/*` API |
| **Fillable in admin** | Staff page **Fill forms** + authenticated `/forms-admin/*` |

Backend-only forms: turn editor off, admin fill on. Public API returns 404.

Admin fill uses the same runtime (lookup, checks, action buttons, `FormSubmitted` / `FormActionTriggered`). Put gate/workflow logic in **Voodflow**; Forms only dispatches events.

### Mid-form action → Voodflow

Fields tab → **Action buttons** (e.g. “Verify access”). Click runs checks then fires `FormActionTriggered`. Register a Voodflow workflow on that event. Forms does not interpret outcomes.

Voodflow-specific UI (workflow id, event labels) appears only when `voodflow/voodflow` is installed and `FORMS_VOODFLOW_ENABLED` is true.

## Security

- Server-side resolve only (client meta never trusted for gates)
- Public schema strips workflow ids / validation internals
- SSRF block on HTTP data sources (private/loopback/metadata)
- Honeypot, CSRF (`web`), throttles, same-origin check, payload key allowlist
- Admin runtime requires `auth` + `fillable_in_admin`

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
