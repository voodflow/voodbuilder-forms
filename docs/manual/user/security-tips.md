---
title: Security tips
description: Editor-facing security guidance for Vforms.
---

# Security tips

- Prefer **required** flags over leaking database validation rules to the public schema.
- Keep honeypot enabled unless you have a strong reason to disable it.
- Do not put secrets in data-source config unless the host encrypts them at rest.
- File fields only accept extensions listed in host config (`uploads.mimes`).
- Public forms should stay behind HTTPS in production; same-origin checks are on by default.
- For iframe embeds, list only trusted partner origins. Empty allowlist means same-origin framing only.
- Never ask integrators for a cross-origin JS widget that talks to `/forms/*/submit` — that would require weakening CSRF/same-origin.
