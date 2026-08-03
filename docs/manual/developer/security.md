---
title: Security
description: Hardening model for Vforms runtimes.
---

# Security

Vforms treats the browser as untrusted.

| Concern | Control |
|---------|---------|
| CSRF | Laravel `web` middleware + session |
| Authz | Public: `enabled` + front flags; Admin: `auth` + `fillable_in_admin` |
| Mass assignment | Explicit `$fillable` on models; runtime uses sanitized input keys only |
| XSS | Server HTML uses `e()` / Blade escaping; public schema strips internals |
| Uploads | Extension allow-list, size cap, ULID paths, signature data-URL PNG/JPEG only |
| SSRF | `RuntimeSecurity::isSafeHttpUrl()` blocks private/link-local/metadata |
| Injection | No raw SQL from payloads; eloquent driver allow-list; callback map only |
| Rate limits | Separate throttles for submit, lookup, upload, admin |
| Client meta | `_resolved` / nested objects stripped; server re-resolves lookups |

Unit coverage lives under `tests/Unit/` (SSRF, sanitize, schema stripping, upload guards, access flags).
