# Vforms — developer hub

Technical entry point for host apps and third-party / companion packages.

## Start here

1. [Installation](../manual/developer/installation.md)
2. [Configuration](../manual/developer/configuration.md)
3. [Companion integration](./companion-integration.md) ← **required reading for plugins**
4. [Extending](../manual/developer/extending.md)
5. [Runtime API](../manual/developer/runtime-api.md)
6. [Security](../manual/developer/security.md)

## Extension map

| Surface | Entry |
|---------|-------|
| Filament admin | `Voodflow\Vforms\VformsPlugin` on the panel |
| Service provider | `Voodflow\Vforms\VformsServiceProvider` (auto-discovered) |
| Facades / helpers | `Voodflow\Vforms\Vforms` |
| Data sources | `DataSourceManager::registerDriver()` / `registerCallback()` |
| Field types | `FieldTypeRegistry` |
| Rule actions | `RuleActionRegistry` |
| Renderer HTML hooks | `RendererHooks` |
| Analytics | `AnalyticsHooks` |
| Laravel events | `FormSubmitted`, `FormActionTriggered`, `FormCheckFailed`, `FormRuleTriggered` |
| VoodBuilder module | Soft-gated via `VoodbuilderIntegration` + `FormsModule` |
| Voodflow nodes | Soft-gated via `FormsVoodflowServiceProvider` + `VoodflowIntegration` |

## Publishing

```bash
php artisan vendor:publish --tag=vforms-config
php artisan vendor:publish --tag=vforms-assets
php artisan vendor:publish --tag=vforms-views   # only if you must override Blade
```

Optional: `--tag=vforms-migrations` only when forking schema into the host app. With the default package install, migrations already run via `VformsServiceProvider::runsMigrations()` — publishing duplicates them and breaks clean installs.

Assets land under `public/vendor/vforms/` (`form-runtime.js`, editor plugin, checks-flow, bridge CSS).

## Namespaces

- PHP: `Voodflow\Vforms\…`
- Views: `vforms::…`
- Lang: `vforms::…`
- Config: `config/vforms.php` / `config('vforms.*')`
- Livewire: `vforms.public-form`

## Do / don’t

**Do**

- Register extensions from your ServiceProvider `boot()` / `packageBooted()`
- Keep companions optional (`class_exists` + config soft-gates)
- Re-resolve lookups server-side; never trust `_resolved` from the client
- Use Model Integrations or `eloquent_allowlist` for Eloquent sources

**Don’t**

- Hard-require `voodflow/voodbuilder` or `voodflow/voodflow` from Vforms
- Publish `vforms-migrations` when the package already runs migrations (duplicate timestamps → `migrate:fresh` fails or skips columns like `deleted_at`)
- Patch Filament or Livewire internals for form chrome
- Follow HTTP redirects from user-configured URLs without re-validating the target
- Expose webhook secrets, workflow ids, or embed allowlists in the public schema

## Related manuals

Product how-tos live under [`../manual/`](../manual/index.md). Sales framing: [`../sales/README.md`](../sales/README.md).
