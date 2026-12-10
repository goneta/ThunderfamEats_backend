# backoffice/protected/controllers/AddonController.php

Reference for [`AddonController.php`](../backoffice/protected/controllers/AddonController.php).
Owning contract: [`backoffice/AGENTS.md`](../backoffice/AGENTS.md).

## Purpose and architecture

Implements the Back Office Addon Manager upload and installation flow for Yii add-on ZIPs.
The controller is the installation boundary between a package's declared root folder, its
versioned SQL, and optional files extracted into the repository. The Kiosk integration guide is
[`kiosk-addon-audit.md`](kiosk-addon-audit.md).

## Actions and inputs

- `actionIndex()` redirects to the add-on manager.
- `actionmanager()` renders the installed add-on list.
- `actioninstall()` validates an `AR_addons` upload, saves its ZIP under `upload/addons/`, then
  redirects to extraction by filename. Installation is disabled in demo mode.
- `actionextract()` accepts `filename` from the query string. It extracts the archive under
  `protected/modules/<archive-base-name>/`, reads that folder's `package.json`, selects the fresh
  install SQL or upgrade SQL based on the registered UUID, executes it, copies the optional image,
  and processes manifest `file` entries (`copy` or nested-ZIP `extract`).

The package contract requires the ZIP name, root directory, manifest version, SQL names, and
manifest destinations to agree. For example, `kiosk.zip` must contain `kiosk/package.json` and
`kiosk/filesupdate/v101.sql` (or `v101-update.sql` for an existing registration).

## Dependencies and side effects

Uses `AR_addons`, `CommonUtility`, Yii upload/input/DB/cache services, and PHP `ZipArchive`.
Installation writes files under `upload/`, `protected/modules/`, and manifest-selected paths;
executes SQL against the shared application database; and flushes Yii cache after successful
installation so schema/menu metadata is reloaded.

## Security and error handling

Addon installation is a privileged operation and has broad filesystem and database effects.
Only trusted packages should be installed. Review archive paths, SQL, PHP source, and manifest
destinations before upload. The current extractor trusts `filename` and package manifest paths;
path traversal defenses, archive size limits, signatures, and transactional rollback are known
hardening opportunities. Errors render the standard error template; the controller does not
provide a complete rollback if SQL succeeds but a later file extraction fails.

## Performance and limitations

Package extraction and SQL execution are synchronous in the web request, so archive size and
migration duration should remain bounded. The controller does not verify application-level
health after install, nor does it provide a generic uninstall/rollback path.

## Related files

- [`front_main.php.md`](front_main.php.md) — conditional Kiosk module and route registration
- [`kiosk-addon-audit.md`](kiosk-addon-audit.md) — package contract, current validation, and
  staging installation steps
- [`../addons/kiosk/README.md`](../addons/kiosk/README.md) — local package build and upload guide
- [`../backoffice/AGENTS.md`](../backoffice/AGENTS.md) — privileged back-office change rules
