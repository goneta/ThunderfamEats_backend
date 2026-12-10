# Menu Clone package checks

## Purpose

Verifies the Menu Clone Addon Manager ZIP's filename/root structure, manifest copy destinations,
versioned migrations, PHP payload, and expected image.

## Ownership and dependencies

- `verify-package.ps1` reads the generated archive using .NET ZIP support.
- The package builder and source rules are in [`../AGENTS.md`](../AGENTS.md).

## Workflow

Run `..\build-package.ps1` first, then `..\tests\verify-package.ps1`. Keep expected manifest
paths and filenames synchronized with `MenuCloneModules/package.json`.

## Security and limitations

The verifier checks common secret filenames but is not a full secret scanner and cannot validate
database behavior. Review the package and run merchant-clone smoke tests in a non-production
environment.

## Related documentation

- [`../README.md`](../README.md) — build and install steps
- [`../../../docs/menuclone-addon.md`](../../../docs/menuclone-addon.md) — integration reference
