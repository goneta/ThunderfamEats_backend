# Table Order package verification

## Purpose

Contains the archive contract checker for the Smart Table Ordering Addon Manager package.

## Ownership and dependencies

- `verify-package.ps1` opens the generated ZIP with .NET compression support and validates root,
  manifest, required payload, migration names, and local-secret exclusions.
- Builder instructions and package ownership are in [`../AGENTS.md`](../AGENTS.md).

## Workflow

Run `..\build-package.ps1`, then `..\tests\verify-package.ps1` from the repository root.
Update expected file paths if the module manifest or version changes.

## Security and limitations

Filename checks are not a complete secret scan. The checker does not exercise database routes,
authentication or payments; these require a backed-up staging system.

## Related documentation

- [`../README.md`](../README.md) — package usage
- [`../../../docs/tableorder-addon.md`](../../../docs/tableorder-addon.md) — module guide
