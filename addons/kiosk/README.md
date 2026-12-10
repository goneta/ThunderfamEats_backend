# ThunderfamEats Kiosk backend add-on

The deployable artifact is [`release/kiosk.zip`](release/kiosk.zip). Upload it through
**Back Office → Addon Manager → Install / Update Addon**. Do not extract it manually.

The archive contains the Yii Kiosk module, Addon Manager migrations, and two nested deployment
archives. Addon Manager extracts the module into `protected/modules/kiosk/`, applies the SQL,
then installs merchant-panel controllers/models/components and classic theme views under
`backoffice/`. The front app discovers the module directory and registers its routes when the
package is installed.

## Merchant configuration

After import, sign in to a merchant account and open **Kiosk** in the merchant panel. Configure
the order types already enabled for that merchant, welcome media, menu layout, idle session,
completion screen, device registrations, and promotional banners. The order-type list is read
from `st_services` through `CServices`; Kiosk settings do not alter service fees or merchant
tags.

Each device has a random device ID. Enter it once in KioskMobile to pair. The server stores only
a SHA-256 hash of the issued bearer token. Resetting or disabling a device invalidates the
existing pairing. Device API requests are bound to the device and merchant in the signed token.

## Build and verification

From the repository root, run:

```powershell
.\addons\kiosk\build-package.ps1
.\addons\kiosk\tests\verify-package.ps1
```

The builder creates the nested deployment ZIPs and outer Addon Manager archive. The contract
check verifies the manifest, root layout, migration names, deployed controllers/models/views,
and checks for common local secret/database artifacts. PHP lint should cover all PHP files under
`addons/kiosk/` and the modified Addon Manager/configuration files.

Runtime testing still requires importing the archive into a backed-up non-production database
and exercising pairing, menu, cart, order, payment, and merchant management from end to end.
