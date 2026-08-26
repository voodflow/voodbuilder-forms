# Vforms — sales overview

**Managed forms for FilamentPHP 5** — build, embed, gate, and analyze form submissions without locking customers into a page builder or workflow engine.

## Who it is for

- SaaS and agency hosts that need a Filament-native form admin
- Sites that already run VoodBuilder and want drag-and-drop form blocks
- Automation teams that optionally trigger Voodflow on submit / check fail

## Core value

| Capability | Outcome |
|------------|---------|
| Schema builder | Multistep forms, conditionals, repeaters, calculated fields |
| Data sources | HTTP, Eloquent model integrations, static options, host callbacks |
| Checks / gates | Mid-form verification with tokenized meta (`{{resolved…}}`) |
| Public runtime | JSON API + HTML view/embed + Livewire component |
| Submissions | Admin inbox, CSV export, webhooks, auto-reply, captcha |
| Soft companions | VoodBuilder blocks and Voodflow nodes only when packages exist |

## Competitive framing

- **Not** a full CMS — pair with VoodBuilder when you need pages
- **Not** a BPM suite — pair with Voodflow when you need automation
- Ships production-minded defaults: CSRF, throttles, SSRF guards, embed origin allowlists, public schema stripping

## Packaging

| SKU angle | Message |
|-----------|---------|
| Standalone | `composer require voodflow/vforms` + `VformsPlugin` |
| Builder companion | Same package; editor blocks appear when VoodBuilder is installed |
| Automation companion | Optional nodes when Voodflow is installed |

## Proof points for technical buyers

- Explicit `$fillable`, policies, and separate public vs admin runtimes
- HTTP data sources and outbound webhooks SSRF-checked; redirects disabled
- Host extension via registries (field types, rule actions, renderer/analytics hooks, data-source drivers)

## Next reads

- [Developer hub](../developer/README.md)
- [Companion integration](../developer/companion-integration.md)
- [User manual](../manual/user/index.md)
