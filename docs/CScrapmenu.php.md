# protected/components/CScrapmenu.php

Reference for [`CScrapmenu.php`](../protected/components/CScrapmenu.php). Owning contracts:
[`protected/components/AGENTS.md`](../protected/components/AGENTS.md) and
[`addons/menuclone/AGENTS.md`](../addons/menuclone/AGENTS.md).

## Purpose and responsibilities

Provides `CScrapmenu::Duplicateitem($merchant_id, $item_id)` to create a copy of one menu item
for the same merchant. It copies the item row, translations, item metadata, category links, size
and subcategory relationships, related add-on item links, availability, and promotion records.
The add-on package installs this file through the Addon Manager manifest.

## Inputs, outputs, and side effects

- Inputs: integer-like merchant ID and item ID; both are used in item-scoped queries.
- Output: no explicit return value. A new item and associated records are inserted when the
  source item exists.
- Side effects: database writes and `CCacheData::add()` cache refresh.

## Dependencies

Yii's database command builder, `TableDataStatus`, `AttributesTools`, `CommonUtility`, global
`q()` quoting helper, and existing `CCacheData` component; tables include `item`, translations,
metadata, relationship, availability, and promotion tables.

## Security, errors, and limitations

The helper itself does not authenticate callers or verify merchant authorization; callers must
establish the trusted merchant context and pass the correct merchant/item pair. Most SQL values
are quoted through `q()`. It relies on manually reading auto-increment values to allocate IDs and
performs several independent inserts without a transaction, so concurrent execution or partial
failure can leave incomplete copies. It currently returns no structured failure result.

## Related files

- [`ScrapmenuController.php.md`](ScrapmenuController.php.md) — merchant-wide copy workflow
- [`menuclone-addon.md`](menuclone-addon.md) — package install and route behavior
- [`protected/components/AGENTS.md`](../protected/components/AGENTS.md)
- [`../addons/menuclone/MenuCloneModules/CScrapmenu.php`](../addons/menuclone/MenuCloneModules/CScrapmenu.php) — packaged source
