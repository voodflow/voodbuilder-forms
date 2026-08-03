---
title: Installation
description: Install Vforms in a Laravel + Filament 5 host.
---

# Installation

```bash
composer require voodflow/vforms
php artisan vendor:publish --tag=vforms-migrations
php artisan migrate
php artisan vendor:publish --tag=vforms-assets
```

Register the plugin on your Filament panel:

```php
\Voodflow\Vforms\VformsPlugin::make(),
```

Vforms registers its own routes under `forms` and `forms-admin` (configurable). It does not require VoodBuilder or Voodflow.

### Path repository (monorepo)

Point Composer at `packages/voodflow/vforms` and require `voodflow/vforms`.
