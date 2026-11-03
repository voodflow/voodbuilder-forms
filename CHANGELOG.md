# Changelog

## [0.0.10] - 2026-10-22

### Fixed

- Rules studio (Regole del form) looked cramped after 0.0.9: borders were soft gray, but padding/gaps were missing because Filament’s Tailwind purge also drops package-view utilities (`p-*`, `gap-*`, `space-y-*`, `mb-*`).
- Scoped `.vrs` CSS now sets explicit rem padding/gap/margin (`!important`) on chrome, shell header, editor, condition cards, THEN/ELSE actions, settings, preview, labels, and nested field grids — same strategy as the border fix, independent of host Tailwind content paths.
- Marker `data-vforms-rules-studio="0.0.10"` for hard-refresh verification.

## [0.0.11] - 2026-11-03

### Fixed

- **Deleting translations no longer crashes.** The shared helper called `forceDeleteQuietly()`, which does not exist in Laravel (`deleteQuietly()` is a soft delete and `forceDelete()` is only available on SoftDeletes models), so "delete translation" ended in a `BadMethodCallException`. Members are now removed with a bulk force delete on their own query: quiet, hard, and valid for both soft-deleting and plain models.

## [0.0.9] - 2026-10-22

### Fixed

- Rules studio borders still looked jet-black on hosts that keep a **published** `resources/views/vendor/vforms/filament/rules-studio.blade.php` (Laravel prefers published views over the package). That stale Blade still used purged Tailwind `border` / `border-gray-*` → `currentColor` black in light mode.
- Hardened package CSS: high-specificity `.vrs …` rules with explicit `border-color: rgb(229 231 235) !important` (and dark equivalents) on condition cards, THEN/ELSE panels, settings shells, and nested selects/textareas — not purgeable utilities.
- Hosts: delete (or re-publish) `resources/views/vendor/vforms/**` after upgrading so the package Blade is resolved.

## [0.0.8] - 2026-10-22

### Fixed

- Rules studio (Regole del form): condition/action cards no longer render harsh black borders when Tailwind utilities from the package view are purged. Structural borders/surfaces now use scoped CSS (`--vrs-border` = Filament gray-200 / `dark: white/10`) with soft rings like native sections/repeaters.
- Softened IF badge (slate, not near-black) and preview banners/effects use the same scoped palette.

## [0.0.7] - 2026-10-21

### Fixed

- `/verify` applies `fill_map` into the payload **before** `enrichResolved`, so dependent lookups (e.g. clearance CSV joined by email) resolve in the same response instead of keeping stale meta.
- New field option `clear_fields`: wiping listed fields when a verify value changes or verify succeeds (stops tags like `labs` carrying over after switching person).
- Tags clear resets in-memory selection via `vforms:clear-field`, not only the DOM chips.

## [0.0.6] - 2026-10-21

### Fixed

- Without Filament Shield, Forms admin resources are visible to Filament panel users (same pattern as VoodBuilder / Vdocs). With Shield installed, named abilities (`ViewAny:Form`, …) are enforced.
- New `VformsAuthorization` helper + `vforms.authorization.driver` / `VFORMS_AUTHORIZATION` (`auto` | `permissions` | `panel`).
- Registered policies for `FormDataSource` and `ModelIntegration`.

## [0.0.5] - 2026-09-25

### Changed

- Site languages come only from the host app: `APP_LOCALES` / `APP_LOCALE` in `.env` (read via `config('app.locales')` / `config('app.default_locale')`). Removed `vforms.locales` / `vforms.default_locale` (`FORMS_DEFAULT_LOCALE`).

### Upgrade

- Add `'locales' => env('APP_LOCALES', env('APP_LOCALE', 'en'))` and `'default_locale' => env('APP_LOCALE', 'en')` to the host `config/app.php`, set `APP_LOCALES=en,it` (comma separated) and drop language keys from the published package config.

## [0.0.4] - 2026-09-25

### Changed

- Package health: security policy, Dependabot with update cooldown, pinned GitHub Actions, lean Composer dist (`export-ignore`)
- Laravel Pint added (`composer format`) and applied — formatting only, no behaviour change

### Fixed

- LabAccess demo seeder no longer has a PHP parse error (unescaped apostrophes)

## [0.0.3] - 2026-09-25

### Changed

- Form Gate / Form Lookup / Save Submission workflow nodes use the functional emerald accent.

## [0.0.2] - 2026-09-16

### Changed

- Remove in-repo work documentation (checklists, sales/developer stubs, internal notes); keep public README assets under `docs/images/` (and product academy/manual where applicable)

