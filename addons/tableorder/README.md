# ThunderfamEats Smart Table Ordering add-on

The installable archive is [`release/tableorder.zip`](release/tableorder.zip). Upload it through
**Back Office → Addon Manager → Install / Update Addon** without renaming it. Addon Manager uses
the archive basename to locate the internal `tableorder/` module folder.

The package installs the Yii module and its UI/API assets. The front app enables the module when
the Addon Manager extracts `TableorderModule.php`. The module uses the website's existing PHP-JWT
library and cart calculator rather than bundling replacements.

## Build and verify

Run from the repository root:

```powershell
.\addons\tableorder\build-package.ps1
.\addons\tableorder\tests\verify-package.ps1
```

Lint all PHP files under `addons/tableorder/tableorder/` before distributing the ZIP. The
contract check cannot replace runtime testing against the website's database.

## Install-time runtime configuration

The package's `CRON_KEY` remains in the ignored site `k-config.php`; it is never in the archive.
Use a staging database to verify QR table setup, sessions, shared guest orders, bill requests,
and payments after import.
