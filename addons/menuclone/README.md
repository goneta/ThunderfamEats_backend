# ThunderfamEats Menu Clone add-on

The Addon Manager archive is [`release/MenuCloneModules.zip`](release/MenuCloneModules.zip).
Upload it through **Back Office → Addon Manager → Install / Update Addon**. Its exact filename
is intentional: the manager uses that name to locate the internal `MenuCloneModules/` folder.

The package registers the existing Menu Clone add-on, then copies its component and cron-style
controller into the front application. It does not create application tables. The controller
uses the existing `CRON_KEY`; pass the configured key only through the existing runtime workflow
and never store it in this package.

## Build and validation

From the repository root:

```powershell
.\addons\menuclone\build-package.ps1
.\addons\menuclone\tests\verify-package.ps1
```

The archive check validates its Addon Manager contract. PHP lint and a real merchant/catalog
duplication check should be performed before production use, using a non-production database.
