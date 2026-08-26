# Vforms release checklist

Use before tagging a public or private Composer release of `voodflow/vforms`.

## Missing for release (must)

- [ ] Version bump in `composer.json` + changelog entry
- [ ] Migrations idempotent on fresh install and upgrade paths
- [ ] Publish tags verified: `vforms-config`, `vforms-migrations`, `vforms-assets`
- [ ] Filament 5 + Livewire 4 smoke: Form CRUD, Fill page, public `/forms/{slug}/view`, embed framing headers
- [ ] Soft-gate smoke: boot **without** VoodBuilder; boot **without** Voodflow; boot with both
- [ ] Security regression: SSRF unit tests green; HTTP driver and webhooks use `withoutRedirecting()`
- [ ] Public schema does not leak webhook secrets, workflow ids, embed allowlists, or honeypot field names
- [ ] English docs index (`docs/README.md`) links sales + developer + manuals

## Nice-to-haves

- [ ] Demo templates refreshed (`resources/templates/`)
- [ ] VitePress sidebar sync for `docs/manual/` via vdocs
- [ ] Screenshot pack for sales page
- [ ] Performance pass on lookup/typeahead under throttle

## Test status

**Result (2026-08-25, Docker PHP 8.4 / package phpunit|pest):** PASS (2 warnings)

238 tests, 1135 assertions. SSRF hardening applied (HttpDataSourceDriver / webhooks withoutRedirecting + stricter URL checks).

## Code quality

- [ ] `vendor/bin/pint --dirty` (or package Pint config) clean
- [ ] No `dd` / `dump` / leftover `TODO(release)` in `src/`
- [ ] Public APIs documented in `docs/developer/` and `docs/manual/developer/`
- [ ] New extension points registered as singletons in `VformsServiceProvider` when stateful

## Security review

| Area | Status / notes |
|------|----------------|
| SSRF (HTTP datasources) | `RuntimeSecurity::isSafeHttpUrl` + **no redirect following** |
| SSRF (webhooks) | Same URL check + `withoutRedirecting()` |
| XSS | Blade `e()` / escaped runtime HTML; public schema strips internals |
| Authz | Policies on Form / FormSubmission; admin runtime behind `auth` |
| Uploads | Extension allowlist, size cap, ULID paths |
| Embed | CSP `frame-ancestors` + origin allowlist |
| Mass assignment | Explicit `$fillable` |
| Client trust | `_resolved` stripped; server re-resolves |

### Fixes applied in this docs/security pass

- Reject URL userinfo and extra metadata / `.internal` / `.lan` hosts in `isSafeHttpUrl`
- Disable HTTP redirects on datasource and webhook clients (redirect-based SSRF bypass)

## Sign-off

| Role | Name | Date |
|------|------|------|
| Maintainer | | |
| Security review | | |
| Docs review | | |
