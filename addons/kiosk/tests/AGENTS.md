# Kiosk package verification

## Purpose

Contains lightweight checks for the generated Addon Manager archive. These are packaging
contract checks, not substitutes for installing and exercising the add-on in Yii.

## Responsibilities and dependencies

- `verify-package.ps1` opens the generated outer and nested ZIPs and checks manifest paths,
  required module and deployment files, migration tokens, and common local-secret artifacts.
- Requires Windows PowerShell and the .NET compression assemblies.
- The source of truth and build instructions are in [`../AGENTS.md`](../AGENTS.md) and
  [`../README.md`](../README.md).

## Workflow and limitations

Run `..\build-package.ps1` from the repository root first, then run
`..\tests\verify-package.ps1`. Keep required-entry assertions synchronized with the package
manifest and migration changes. PHP lint and non-production database/browser verification are
separate required checks before production use.

## Security

Never include credentials or local database configuration in the package. The checker detects
common filenames but is not a secret scanner; review all archive entries and source changes.

## Related documentation

- [`../README.md`](../README.md) — build, installation, and runtime test workflow
- [`../../../docs/kiosk-addon-audit.md`](../../../docs/kiosk-addon-audit.md) — current status
