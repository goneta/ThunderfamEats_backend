# Kiosk backend add-on source

## Purpose

Maintains the installable Kiosk backend archive for ThunderfamEats. The generated `kiosk.zip`
is uploaded through the website's Back Office → Addon Manager. Do not manually copy its module
files into an installation.

## Ownership

- `kiosk/` contains the Yii front-app module and versioned Addon Manager migrations.
- `deploy/backoffice-protected/` contains merchant-panel controllers, models, and shared
  components that the package extracts into `backoffice/protected/`.
- `deploy/backoffice-themes/` contains the merchant Kiosk views extracted into
  `backoffice/themes/`.
- The generated package must preserve the manifest's root folder name `kiosk/` and the nested
  deployment ZIP paths declared in `kiosk/package.json`.

## Local contracts

- Merchant services are sourced through `CServices` and remain separate from `st_tags` and
  service fees.
- Every kiosk database query is scoped to the authenticated merchant or its assigned device.
- Device bearer credentials are stored as SHA-256 hashes; only the one-time pairing response
  contains the raw token.
- Order totals and payment behavior continue through the existing cart, order, and payment
  components. Do not recalculate or bypass them in this add-on.
- Update both fresh-install and upgrade SQL for each package version. Keep the manifest version,
  SQL filenames, and add-on UUID in sync.

## Work guidance

- Read the repository, back-office, and documentation `AGENTS.md` contracts before editing.
- Keep controller and view additions compatible with Yii 1.x and the existing classic merchant
  panel.
- Regenerate the nested back-office deployment ZIP and outer `kiosk.zip` after source changes.
- Update [`../../docs/kiosk-addon-audit.md`](../../docs/kiosk-addon-audit.md),
  [`../../docs/README.md`](../../docs/README.md), and the append-only
  [`../../CLAUDE.md`](../../CLAUDE.md) entry when package behavior or structure changes.

## Verification

- Run PHP lint on every PHP file in the module and deployment source.
- Inspect the generated ZIP paths and run the package contract checker before delivery.
- Runtime checkout, device pairing, and merchant UI checks require a non-production database
  and must be performed after import through Addon Manager.

## Child DOX Index

- [`kiosk/`](kiosk/) — Yii front-app module, APIs, and package migrations.
- [`deploy/`](deploy/) — files extracted by Addon Manager into the merchant panel.
