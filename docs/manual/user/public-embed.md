---
title: Public pages and embed
description: Standalone form URL and secure iframe embed.
---

# Public pages and embed

Vforms can serve forms **without VoodBuilder** on the form host itself.

## URLs

| Page | Path | Use |
|------|------|-----|
| Standalone | `/forms/{slug}/view` | Full-page fill UI (minimal chrome) |
| Embed | `/forms/{slug}/embed` | iframe `src` for partner sites |

`{slug}` is preferred. UUID works when the form uses UUIDs.

## Requirements

1. Form **Enabled**
2. **Available on public front** (`available_in_editor` / “Available in page editor / front”) = on  
   Lab Access demo keeps this **off** on purpose (admin fill only). Turn it on only when you want public/embed traffic.

JSON API routes (`/forms/{id}/submit`, …) use the same gate.

## Layout CSS

View/embed pages ship a minimal shell (no host Tailwind / VoodBuilder theme). The rendered form always includes scoped **`FormChromeCss`**: 6-column grid, field gaps, half-width columns, checkbox spacing, step panels, and `[hidden]` enforcement. No remote Tailwind CDN is required. Re-publish assets after package updates:

```bash
php artisan vendor:publish --tag=vforms-assets --force
```

### Theme and brand (query params)

Unlike forms on a VoodBuilder page (which inherit host `--color-vp-*` + light/dark), standalone `/view` and `/embed` are a **separate document**. They do **not** automatically follow the parent page’s dark mode. Customize via query string:

| Param | Values | Default |
|-------|--------|---------|
| `theme` | `light`, `dark`, `auto` | `light` (`auto` = `prefers-color-scheme`) |
| `brand` | `#RRGGBB` or `RRGGBB` | Cosmolab indigo `#3451b2` |
| `brand2` | same | derived from `brand` |

Example:

```
/forms/your-slug/embed?embed_token=…&theme=auto&brand=0ea5e9
```

Embed background stays transparent so the parent page shows through; form controls still use the chosen palette.

## Allowlist

Settings → **Allowed embed origins**: list of exact origins, e.g. `https://partner.example`.

| Allowlist | Framing |
|-----------|---------|
| Empty (default) | Same-origin only (`CSP: frame-ancestors 'self'` + `X-Frame-Options: SAMEORIGIN`) |
| One or more origins | Those origins + `'self'` via CSP. `X-Frame-Options` omitted (cannot express multi-origin) |

Rejected entries: `*`, `null`, `javascript:`, `data:`, paths, wildcards.

## Partner snippet

```html
<iframe
  src="https://your-app.example/forms/your-slug/embed?theme=auto&brand=0ea5e9&lang=en"
  title="Your form"
  style="width:100%;min-height:640px;border:0;"
  loading="lazy"
  referrerpolicy="strict-origin-when-cross-origin"
></iframe>
```

Optional locale: `?lang=en` or `?locale=it` (host whitelist only — typically `cosmolab.locales`). Switches package chrome strings (Continue/Back/Submit) and validation locale; **field labels stay as authored** in the schema unless you maintain translated content yourself.

Filament Settings shows a copy-paste snippet after the slug is saved.

## Security (what partners cannot do)

- Parent page JS **cannot** read the iframe DOM, session cookie, or CSRF token (browser same-origin policy). Always embed with an **iframe**, not a cross-origin script widget.
- Submissions still require Laravel CSRF + session on the form host.
- `/forms/{uuid}/submit` still enforces same-origin (`FORMS_REQUIRE_SAME_ORIGIN`) — evil.com cannot call the API as the user’s browser against your host without a same-origin context.
- No CORS-with-credentials for arbitrary origins. Rate limits, honeypot, and input sanitize stay on.

### Cookies in cross-site iframes

Browsers may block third-party cookies. If the session cookie is not sent inside a cross-site iframe, CSRF submits fail. Host operators may set `SESSION_SAME_SITE=none` (with `Secure`) — this is an **ops** choice, not forced by the package.

## Livewire alternative

Same-origin Blade:

```blade
<livewire:vforms.public-form slug="contact" />
```
