# protected/controllers/ScrapmenuController.php

Reference for [`ScrapmenuController.php`](../protected/controllers/ScrapmenuController.php).
Owning contracts: [`protected/controllers/AGENTS.md`](../protected/controllers/AGENTS.md) and
[`addons/menuclone/AGENTS.md`](../addons/menuclone/AGENTS.md).

## Purpose and entry points

Implements the Menu Clone background endpoint. `beforeAction()` requires the runtime `CRON_KEY`
in query parameter `key`; `actionDuplicatemerchant()` optionally delegates execution to the
installed `ERunActions` extension and calls `copyMerchant()`.

Route and inputs:

```text
/scrapmenu/duplicatemerchant?key=<runtime-cron-key>&merchant_id=<source-id>&payload=<comma-separated-options>
```

`merchant_id` is the source merchant. `payload` may contain `banner`, `items`, `category`,
`size`, `addon_category`, `addon_items`, `cooking_ref`, `ingredients`, `pages`, `menu`,
`settings`, `gallery`, and `media_library`.

## Responsibilities and database effects

Creates a merchant record and copies selected catalog, categories, sizes, add-ons, translations,
availability, promotions, pages, menus, settings, tax, zones, media, and merchant metadata. It
also creates a main merchant user with generated credentials, creates a notification, and
refreshes application cache. Database writes use the shared table prefix and many existing
ActiveRecord/helpers.

## Dependencies

`SiteCommon`, `CRON_KEY`, `Yii::app()->params['settings']['runactions_enabled']`, optional
`ext.runactions.components.ERunActions`, `TableDataStatus`, `AR_merchant`, `CommonUtility`,
`AttributesTools`, `AR_notifications`, `CCacheData`, and the existing merchant/catalog schema.

## Security and limitations

This is a privileged, write-heavy background endpoint. Protect the configured CRON key, call it
only through the authorized background workflow, validate source merchant IDs and payload flags,
and do not expose key values in logs. The long copy sequence is not wrapped in a transaction and
uses manually allocated IDs in some paths; retries, parallel requests, or mid-run errors may
produce partial data. It returns no structured response suitable for robust retry logic.

## Packaging and related files

Addon Manager installs this controller via `MenuCloneModules/package.json`; the package and
runtime source are maintained under [`../addons/menuclone/`](../addons/menuclone/README.md).
See [`menuclone-addon.md`](menuclone-addon.md) for the exact package and route contract.
