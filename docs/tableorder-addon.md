# Smart Table Ordering Add-on

## Status and install package

The maintainted Addon Manager archive is
[`../addons/tableorder/release/tableorder.zip`](../addons/tableorder/release/tableorder.zip).
Upload it without renaming through **Back Office → Addon Manager → Install / Update Addon**.
The archive contains the required `tableorder/` root folder and `package.json` expected from its
filename.

## What was corrected for this website

- The vendor manifest already carries the add-on UUID, version, banner, and module source, but
  this site did not register `tableorder` from its `front_main.php`. The front app now enables it
  when Addon Manager has extracted `TableorderModule.php`.
- The module builds API URLs as `/tableorder/api/v1/<action>`, while the Yii controller route is
  `tableorder/v1/api/<action>`. An explicit URL rule now maps the module's expected URL to its
  controller.
- JSON API requests are included in the CSRF allowlist. The module API base controller verifies
  the configured JWT key and table/customer tokens; the `join` and `fetchorder` actions have
  their own session/order-token flow.
- Vendor `require 'php-jwt/vendor/autoload.php'` paths do not exist relative to this repository.
  Packaged controllers now load the existing JWT library through the `backend_webroot` Yii alias.
- Vendor `require_once 'get-cart.php'` resolves to the core cart-calculation script at
  `protected/models/get-cart.php`; packaged API calls now use the `application.models` alias.
- Fresh-install and upgrade migrations are single SQL statements, as required by the Addon
  Manager's `CDbCommand::query()` execution path. They only insert/update `st_addons`; the module
  uses the core table/order schema.

## Feature scope from the vendor manual

The manual describes QR table creation/management, host/guest shared table sessions, browsing
and adding menu items, placing and tracking orders, bill requests, online payment, and restaurant
completion of the paid table order. The module contains the matching customer UI and JSON API.
Merchant table/QR setup remains in the existing platform features; the add-on itself does not
add a separate merchant dashboard copy action in its manifest.

Vendor requirements state the latest Karenderia Multiple Restaurant System, PHP 8.2+, MySQL 5.6+,
Apache rewrite, and PHP JSON/mbstring/PDO/ZipArchive/fileinfo/image extensions. Confirm these
against the target server before importing.

## Routes and security

- Module pages are served under `/tableorder/...`.
- The UI's API base is `/tableorder/api/v1`; it maps to the module's `controllers/v1/ApiController`.
- QR scan/session URLs also use the existing `/qr/...` site routes.
- The module signs/verifies JWTs using the site's `CRON_KEY` from ignored `k-config.php`.
  Never include that runtime secret in the package. API request authentication, customer identity,
  table UUIDs, and active session rules remain important authorization boundaries.

## Build and verification

From the repository root:

```powershell
.\addons\tableorder\build-package.ps1
.\addons\tableorder\tests\verify-package.ps1
```

PHP lint and archive validation pass for the package source. The add-on has not been imported into
a database; QR registration/session, guest joining, cart/order, bill, payment, and order-close
flows still need staging smoke tests with representative merchants and tables.

## Related references

- [`../addons/tableorder/AGENTS.md`](../addons/tableorder/AGENTS.md) — source/package rules
- [`../addons/tableorder/README.md`](../addons/tableorder/README.md) — build and upload steps
- [`front_main.php.md`](front_main.php.md) — module registration, URL rules, and CSRF policy
- [`AddonController.php.md`](AddonController.php.md) — Addon Manager extraction contract
- [`../protected/AGENTS.md`](../protected/AGENTS.md) — front/API application contract
