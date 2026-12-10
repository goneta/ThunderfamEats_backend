# Smart Table Ordering Addon Manager package

## Purpose

Maintains the Smart Table Ordering module source and the ZIP imported through the website's
Addon Manager. The installable artifact is `release/tableorder.zip`.

## Ownership

- `tableorder/` is the exact internal folder extracted by Addon Manager.
- The package builder creates the ZIP and its required internal root.
- The verifier checks the manifest, routes' module entry, migrations, and runtime dependencies.

## Local Contracts

- The archive must be named `tableorder.zip` and contain `tableorder/package.json`.
- Keep `package.json` version and UUID synchronized with `filesupdate/v<version>.sql` and
  `filesupdate/v<version>-update.sql`.
- The front app auto-registers the module when `TableorderModule.php` is extracted, maps its
  `/tableorder/api/v1/*` API alias, and exempts only the module API route prefixes from CSRF.
- Resolve shared JWT and cart includes through application aliases; do not add copies of the
  website's existing libraries or `get-cart.php`.
- Never include runtime secrets. JWT signing uses the existing configured `CRON_KEY`.

## Work Guidance

- Review the vendor manual and all manifest/migration paths before modifying the package.
- Keep module behavior and merchant/table workflows intact; package-level compatibility edits
  should avoid unrelated rewrites to the large API controller.
- Update docs and append the project journal whenever module/package behavior changes.

## Verification

- Lint all executable PHP files in the module.
- Build `tableorder.zip` and run `tests/verify-package.ps1`.
- Import and exercise QR session, host/guest, cart/order, bill, payment and merchant table flows
  only on a backed-up non-production database.

## Child DOX Index

- [`tableorder/`](tableorder/) — Yii module payload; package root is fixed by Addon Manager naming.
- [`tests/AGENTS.md`](tests/AGENTS.md) — generated ZIP contract checks.
- [Integration guide](../../docs/tableorder-addon.md) — vendor manual findings, route mapping, and staging checks.
