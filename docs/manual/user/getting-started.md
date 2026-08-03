---
title: Getting started
description: Create and publish a managed form.
---

# Getting started

1. Open the Filament panel → navigation group **Forms**.
2. Create a form (name + slug). Keep **Enabled** on.
3. On **Fields**, add at least one field (for example `email`).
4. On **Settings**, set the submit label and optionally enable email notifications.
5. Toggle **Available on public front** when the form should accept public traffic.
6. Share `/forms/{slug}/view`, embed via iframe (`/forms/{slug}/embed` + allowlisted origins), Livewire (`<livewire:vforms.public-form slug="…" />`), page-editor block (when VoodBuilder is installed), or your own HTML mount that loads `form-runtime.js`.

::: tip
**Fillable in admin** is separate from the public front. Turn it on only when staff should complete the form inside the panel.
:::

::: tip
Lab Access demo forms keep **Available on public front** off (admin fill only). Enable it deliberately before testing public/embed URLs.
:::
