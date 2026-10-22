# Sommelier

A recommendation layer for Laravel, in the style of Scout: one `Scenario` API and drivers (`gorse`, `null`). A feed block asks a scenario; when the driver gives nothing, the block uses its own fallback query.

Work in progress. The design is in the DSC workspace, `designs/dsc-core-design.md` §6.9.1.

## Development

```bash
composer update
composer test
```
