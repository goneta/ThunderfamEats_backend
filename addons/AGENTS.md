# Add-on source and packaging

## Purpose

`addons/` contains maintained source and distributable packages for modules installed through
the website's Addon Manager. It is not a runtime directory; installation extracts files into
the paths declared by each package manifest.

## Ownership

- Each add-on owns its manifest, versioned SQL, module code, deployment files, and package build
  instructions in a child directory.
- The repository's Addon Manager owns extraction and SQL execution. Package code must not
  bypass that workflow by writing directly into the live application during development.

## Local contracts

- Review every manifest destination and SQL statement before packaging.
- Keep secrets, database copies, runtime uploads, and unrelated mobile build artifacts out of
  add-on archives.
- Versioned SQL is intentionally allowlisted by the root `.gitignore`.

## Verification

Follow the child add-on contract and run its package checks before delivery.

## Child DOX Index

- [`kiosk/AGENTS.md`](kiosk/AGENTS.md) — Kiosk backend package and installation contract.
- [`menuclone/AGENTS.md`](menuclone/AGENTS.md) — Menu Clone Addon Manager package.
- [`tableorder/AGENTS.md`](tableorder/AGENTS.md) — Smart Table Ordering module package.
