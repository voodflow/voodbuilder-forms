---
title: Configuration
description: Config keys for Vforms.
---

# Configuration

Publish or override `config/vforms.php`.

| Key | Purpose |
|-----|---------|
| `enabled` | Master switch |
| `standalone` | Force no VoodBuilder module/blocks |
| `auto_register_module` | Activate without Filament plugin (rare) |
| `voodflow.enabled` | Soft-gate workflow nodes/events |
| `runtime.*` | Route prefixes + throttles |
| `security.*` | Same-origin, SSRF, unresolved hosts |
| `uploads.*` | Disk, directory, max size, MIME allow-list |
| `notifications.*` | Mail after successful submit |
| `analytics.enabled` | Write `vforms_events` |
| `model_integrations.*` | Discover paths + excluded models for Forms Model Integrations |
| `eloquent_allowlist` | Legacy only: FQCNs for old eloquent config without `model_integration_id` |
| `callbacks` | Named callback data sources |

Environment variables use the `FORMS_*` prefix (for example `FORMS_STANDALONE`).

### Cross-site iframe cookies (host ops)

Public embed pages keep CSRF + session. Browsers may block third-party cookies inside cross-site iframes. If partners embed `/forms/{slug}/embed` from another origin, the host may need `SESSION_SAME_SITE=none` with `Secure` cookies. Vforms does **not** change Laravel session config automatically.
