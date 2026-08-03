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
