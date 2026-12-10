# Menu Clone Add-on

## Purpose

Installable package for the existing Karenderia Menu Clone feature. It registers the add-on in
`st_addons`, copies its component and controller into the front application, and exposes the
merchant duplication workflow through the existing cron-key mechanism.

## Install package

Use [`addons/menuclone/release/MenuCloneModules.zip`](../addons/menuclone/release/MenuCloneModules.zip)
through **Back Office → Addon Manager → Install / Update Addon**. Keep the uploaded filename
exactly `MenuCloneModules.zip`: `AddonController::actionextract()` derives the internal module
directory from the ZIP filename and expects `MenuCloneModules/package.json` within it.

The manifest copies `CScrapmenu.php` to `protected/components/CScrapmenu.php` and
`ScrapmenuController.php` to `protected/controllers/ScrapmenuController.php`. Its migration
registers/updates the existing add-on only; the feature relies on existing application tables.

## Merchant duplication endpoint

`ScrapmenuController` uses `beforeAction()` to require the configured `CRON_KEY` as query
parameter `key`. Its action route is:

```text
/scrapmenu/duplicatemerchant?key=<configured-cron-key>&merchant_id=<source-id>&payload=<comma-separated-options>
```

The controller accepts these optional payload flags: `banner`, `items`, `category`, `size`,
`addon_category`, `addon_items`, `cooking_ref`, `ingredients`, `pages`, `menu`, `settings`,
`gallery`, and `media_library`. Merchant data and merchant metadata are copied by the workflow;
flags select additional catalog or configuration groups. The exact selected payload should be
reviewed against the controller before automating a production clone.

Never put a real CRON key in source, docs, shell history, or the package. The endpoint creates a
new merchant and writes many related rows. Use it only from the authorized background workflow
and test with disposable data first.

## Verification and limits

The package builder and verifier validate the Addon Manager archive contract. PHP lint validates
syntax, but it does not prove database compatibility or correctness of every relationship copy.
The clone action should be exercised on staging with representative items, sizes, add-ons,
availability, translations, settings, and media before production use.

The existing implementation assigns some IDs using the current table auto-increment value and
performs a long sequence of inserts/updates. Concurrent runs and partial failure deserve a future
transactional redesign; this packaging task does not change that business logic.

## Related documentation

- [`CScrapmenu.php.md`](CScrapmenu.php.md) — single-item clone helper
- [`ScrapmenuController.php.md`](ScrapmenuController.php.md) — merchant clone controller
- [`AddonController.php.md`](AddonController.php.md) — generic package extraction and SQL contract
- [`../addons/menuclone/README.md`](../addons/menuclone/README.md) — package build and installation
- [`../addons/menuclone/AGENTS.md`](../addons/menuclone/AGENTS.md) — source contract
