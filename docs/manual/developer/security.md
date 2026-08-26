---
title: Security
description: Hardening model for Vforms runtimes.
---

# Security

Vforms treats the browser as untrusted.

| Concern | Control |
|---------|---------|
| CSRF | Laravel `web` middleware + session (never disabled for embed) |
| Authz | Public: `enabled` + front flags; Admin: `auth` + `fillable_in_admin` |
| Mass assignment | Explicit `$fillable` on models; runtime uses sanitized input keys only |
| XSS | Server HTML uses `e()` / Blade escaping; public schema strips internals |
| Uploads | Extension allow-list, size cap, ULID paths, signature data-URL PNG/JPEG only |
| SSRF | `RuntimeSecurity::isSafeHttpUrl()` blocks private/link-local/metadata/userinfo; HTTP datasources and webhooks use `withoutRedirecting()` |
| Injection | No raw SQL from payloads; eloquent driver allow-list; callback map only |
| Rate limits | Separate throttles for submit, lookup, upload, admin |
| Client meta | `_resolved` / nested objects stripped; server re-resolves lookups |
| Clickjacking / embed | `CSP frame-ancestors` + optional `X-Frame-Options`; `allowed_embed_origins` |
| Cross-origin API | No CORS-with-credentials; `FORMS_REQUIRE_SAME_ORIGIN` on runtime JSON |

## Public HTML embed model

- `/forms/{slug}/view` and `/forms/{slug}/embed` are **same-origin to the form host**.
- Partner sites must use an **iframe** `src` pointing at `/embed`. Parent JS cannot read the iframe document (SOP).
- `allowed_embed_origins` is normalized strictly (scheme+host[+port] only; `*` / `null` / opaque schemes rejected).
- Empty allowlist → `frame-ancestors 'self'` and `X-Frame-Options: SAMEORIGIN`.
- Detectable parent `Referer`/`Origin` outside the allowlist (and not the app origin) → HTTP 403.
- CSP remains the primary clickjacking defense when the parent origin is not sent.
- Cross-site session cookies may need host `SESSION_SAME_SITE=none;Secure` — ops note only; package does not force it.
- Phase 2 (out of scope): cross-origin JS widget / tokenized CORS API.

Unit coverage: `tests/Unit/EmbedOriginAllowlistTest.php`. Host feature coverage: `tests/Feature/VformsPublicEmbedTest.php`.

Unit coverage also lives under `tests/Unit/` (SSRF, sanitize, schema stripping, upload guards, access flags).
