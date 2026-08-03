---
title: Runtime API
description: Public and admin JSON endpoints.
---

# Runtime API

## Public (`web` + throttle + same-origin)

Prefix default: `/forms`

| Method | Path | Action |
|--------|------|--------|
| GET | `{form}` | Public schema |
| POST | `{form}/submit` | Submit |
| POST | `{form}/lookup` | Field lookup |
| POST | `{form}/check` | Run checks |
| POST | `{form}/action` | Mid-form action |
| POST | `{form}/upload` | File upload |
| POST | `{form}/verify` | Verify field |

Route names: `vforms.*`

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

Wizard **Continue** sends `scope_fields` / `scope_step` for the active panel. **Submit** does not use these — `on_submit` evaluates the full check set.

Client-side: verify field status (`data-vforms-verify-status`) is not cleared when checks pass after verify or when Continue re-evaluates the step. The runtime clears it on input (stale value) or when verify / a blocking check writes a new message.
