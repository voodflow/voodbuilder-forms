# Vforms documentation

English product and technical documentation for **`voodflow/vforms`**.

| Section | Audience | Description |
|---------|----------|-------------|
| [Sales overview](./sales/README.md) | Buyers, partners, PMs | Value proposition, features, companions |
| [Developer hub](./developer/README.md) | Integrators & companion authors | Extension points, companions, publishing |
| [User + developer manuals](./manual/index.md) | Editors & host-app developers | VitePress-ready how-to manuals |
| [Release checklist](./RELEASE_CHECKLIST.md) | Maintainers | Ship readiness, security, quality |

## Package position

Vforms is a **standalone Filament 5 forms product**. It soft-gates optional companions:

- **VoodBuilder** — page-editor blocks, site layout script/CSS inject
- **Voodflow** — workflow nodes + Laravel event registration

Neither companion is required. See [Companion integration](./developer/companion-integration.md).

## Quick links

- Install: [manual/developer/installation](./manual/developer/installation.md)
- Security model: [manual/developer/security](./manual/developer/security.md)
- Extending: [manual/developer/extending](./manual/developer/extending.md)
- Package README: [`../README.md`](../README.md)
