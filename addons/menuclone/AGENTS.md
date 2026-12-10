# Menu Clone Addon Manager package

## Purpose

Maintains the installable Menu Clone add-on archive for ThunderfamEats. The website's Addon
Manager installs `release/MenuCloneModules.zip`; this source directory is not a live application
path.

## Ownership

- `MenuCloneModules/` is the exact root folder extracted by Addon Manager. It contains the
  manifest, SQL scripts, banner image, and the two files copied into the front app. Its contract
  is owned here; keep repository-only instructions outside the install payload.
- `build-package.ps1` creates the correctly named release archive.
- `tests/` checks archive layout and package metadata.

## Local contracts

- The ZIP filename must be `MenuCloneModules.zip`, with an internal `MenuCloneModules/` root;
  Addon Manager derives the expected folder from the uploaded filename.
- Keep `package.json` version and UUID aligned with `filesupdate/v<version>.sql` and
  `filesupdate/v<version>-update.sql`.
- Package copy destinations are relative to the repository root and must remain
  `protected/components/CScrapmenu.php` and `protected/controllers/ScrapmenuController.php`.
- Preserve the repository's sanitized controller version; do not restore vendor debug logs.
- The controller is intended for background use and requires the existing `CRON_KEY`; never put
  its value into this package or documentation.

## Work guidance

- Review source, SQL, manifest, and destinations before rebuilding.
- Keep migration scripts limited to add-on registration; the module does not add schema tables.
- Rebuild and run the package verifier after changing any package source.
- Update the docs index and append-only `CLAUDE.md` when package behavior or layout changes.

## Verification

- Lint both PHP files with the repository PHP CLI.
- Run `build-package.ps1` and `tests/verify-package.ps1`.
- The actual merchant duplication flow must be smoke-tested on a non-production database.

## Child DOX Index

- [`MenuCloneModules/AGENTS.md`](MenuCloneModules/AGENTS.md) — package root and Addon Manager contract.
- [`tests/AGENTS.md`](tests/AGENTS.md) — archive contract checks.
