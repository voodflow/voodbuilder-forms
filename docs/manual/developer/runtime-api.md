---
title: Runtime API
description: Public and admin JSON endpoints.
---

# Runtime API

## Public (`web` + throttle + same-origin)

Prefix default: `/forms`

| Method | Path | Action |
|--------|------|--------|
| GET | `{form}/view` | Standalone HTML fill page |
| GET | `{form}/embed` | Embed-optimized HTML (iframe `src`) |
| GET | `{form}` | Public schema (JSON) |
| POST | `{form}/submit` | Submit |
| POST | `{form}/lookup` | Field lookup |
| POST | `{form}/check` | Run checks |
| POST | `{form}/action` | Mid-form action |
| POST | `{form}/upload` | File upload |
| POST | `{form}/verify` | Verify field |

Route names: `vforms.*` (`vforms.view`, `vforms.embed`, `vforms.schema`, …)

`{form}` on HTML pages accepts **slug** (preferred) or UUID. JSON API binding remains UUID (HasUuids).

HTML pages send `Content-Security-Policy: frame-ancestors …` from `allowed_embed_origins` (see [Security](./security)).

## Admin (`web` + `auth` + throttle)

Prefix default: `/forms-admin` — same actions, requires authenticated user and `fillable_in_admin`.

Route names: `vforms.admin.*`

CSRF is enforced by Laravel’s `web` middleware stack on POST endpoints.

## Check scoping (`POST …/check`)

| Body field | Effect |
|------------|--------|
| `changed_field` | For `on_change`, only checks listing that name in `trigger_fields` |
| `scope_fields` | When sweeping (no `changed_field`), only checks whose `trigger_fields` intersect this list (empty `trigger_fields` still run as global mid-form gates) |
| `scope_step` | Skips checks that declare a different `step` id |

Wizard **Continue** sends `scope_fields` / `scope_step` for the active panel. **Submit** does not use these — `on_submit` evaluates the full check set with the full payload (including values from other steps such as a bypass checkbox that is only visible on step 1).

Conditional visibility may hide a field for UX; the client must **not** clear values merely because the step panel is inactive. Submit validation re-checks visibility with **server-enriched** resolved meta so a still-applicable bypass stays in the payload.

### After submit (`settings.after_submit`)

| Value | Client behaviour after HTTP 200 |
|-------|----------------------------------|
| `reset` (default) | Clear fields / resolved meta, go to step 1, show `success_message` |
| `lock` | Keep the current view; disable Submit, Back, and inputs; show `success_message` |

Client-side: verify field status (`data-vforms-verify-status`) is not cleared when checks pass after verify or when Continue re-evaluates the step. The runtime clears **blocking** errors (`data-state=error`) when checks pass (e.g. bypass OR rule), and clears verify status on input (stale value) or when verify / a blocking check writes a new message.
