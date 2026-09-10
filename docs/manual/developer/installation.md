---
title: Installation
description: Install Vforms in a Laravel + Filament 5 host.
---

# Installation

```bash
composer require voodflow/vforms
php artisan migrate
php artisan vendor:publish --tag=vforms-assets
```

The service provider registers package migrations automatically. Skip `vendor:publish --tag=vforms-migrations` in normal installs (path repo or Composer vendor). Publishing copies the same migrations into `database/migrations/` with new timestamps, so Laravel runs them twice on `migrate:fresh` — the second batch fails or leaves columns missing if entries were faked manually.

Register the plugin on your Filament panel:

```php
\Voodflow\Vforms\VformsPlugin::make(),
```

Vforms registers its own routes under `forms` and `forms-admin` (configurable). It does not require VoodBuilder or Voodflow.

### Filament Fill forms theme (recommended)

Rendered forms inject scoped chrome CSS so verify/action buttons stay visible. For full Tailwind utility parity in the admin panel, also scan Vforms in your Filament Vite theme (same pattern as other Voodflow plugins — see `voodflow/vpopups` [filament-theme.md](../../../../vpopups/docs/developer/filament-theme.md) when that package is present):

```css
@source '../../vendor/voodflow/vforms/src/Support/FormTailwind.php';
@source '../../vendor/voodflow/vforms/resources/js/runtime/form-runtime.js';
```

(Adjust the path if you use a path repository under `packages/voodflow/vforms`.)

### Path repository (monorepo)

Point Composer at `packages/voodflow/vforms` and require `voodflow/vforms`.
