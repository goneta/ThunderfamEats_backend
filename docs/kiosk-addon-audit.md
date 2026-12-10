# Kiosk Add-on Integration and Package Status

Audit date: 2026-12-10
Source package: Karenderia Restaurant Self-Ordering Kiosk App, vendor version `1.0.0`; local compatibility package `1.0.1`
Package UUID: `gDQkncxxtMlwL2DZhJR4lExlRRgQMoik1pt+50Y+VEbgvQ0pGQhMXFsD3kykdjYnlE7OWzfk768HyLF/GHfup6xbMTH3E0iJl3wLMZA=`

## Current status

The original vendor `kiosk.zip` was incomplete for this checkout. A completed, locally built
compatibility package is now available at [`../addons/kiosk/release/kiosk.zip`](../addons/kiosk/release/kiosk.zip).
It is structured for **Back Office → Addon Manager → Install / Update Addon** and includes the
module, versioned SQL, merchant management backend, and classic merchant-dashboard views.

The package has not been imported into a local, staging, or production database. ZIP contract
validation and PHP syntax checks pass; runtime database and browser workflows still need a
non-production installation.

## Addon Manager contract

[`AddonController.php`](../backoffice/protected/controllers/AddonController.php) implements the
back-office import flow:

1. `actioninstall()` accepts a ZIP upload and stores it under `upload/addons/`.
2. `actionextract()` extracts the add-on root into the front app's `protected/modules/` directory.
3. It expects a root folder matching the ZIP filename (`kiosk/` for `kiosk.zip`), with
   `package.json` and versioned `filesupdate/v<version>.sql` / update SQL.
4. It executes the SQL and applies any additional files listed in `package.json`.
5. The installer flushes Yii's application cache so the schema and merchant menu are reloaded.

The rebuilt archive contains the `kiosk/` root, `package.json`, `filesupdate/v101.sql`,
`filesupdate/v101-update.sql`, and nested deployment ZIPs for `backoffice/protected` and
`backoffice/themes`. The SQL creates device, merchant-settings, and banner tables; adds the
order-to-device field if absent; and registers merchant menu routes. The update script is
idempotent for those schema/menu objects.

`front_main.php` conditionally registers the `kiosk` module when its module entry file exists,
and maps `/kiosk/api/v1/<action>` to the versioned API controller. Kiosk API prefixes are in the
CSRF exemption allowlist because device API actions authenticate with signed bearer tokens.

## Compatibility work included

- Shared settings, banner, and device components, plus device and banner ActiveRecord models.
- Pairing issues a random bearer token and stores only its SHA-256 hash. API authorization checks
  the paired device, merchant ownership, and active state.
- Merchant-scoped settings, device registration/reset/enable, and banner management pages.
- Banner selection validates that linked menu items/categories belong to the signed-in merchant.
- Existing `CServices` and `st_services` remain the source of kiosk order types. The add-on does
  not couple tags, services, or service fees; payment/order behavior remains in existing flows.
- Addon Manager cache flush after applying schema and files.

## Installation and remaining verification

Take a database/files backup and import the package through **Back Office → Addon Manager →
Install / Update Addon** in a non-production environment. Verify module route registration,
merchant settings, device pairing/reset/disable, menu, cart, order, payment, and banner workflows.
The project has no module-specific uninstall migration; plan removal separately because schema
and order metadata may contain active data. Do not manually copy module files as a substitute
for the manager.

## Related project contracts

- [Repository instructions](../AGENTS.md)
- [Back-office instructions](../backoffice/AGENTS.md)
- [Documentation instructions](AGENTS.md)
- [Front app configuration reference](front_main.php.md)
- [Addon Manager controller reference](AddonController.php.md)
- [Kiosk package build and usage guide](../addons/kiosk/README.md)
- [Engineering journal](../CLAUDE.md)
