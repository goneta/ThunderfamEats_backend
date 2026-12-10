# Kiosk back-office deployment files

## Purpose

Contains files copied by the Kiosk package into the existing merchant back-office application.

## Ownership

- `backoffice-protected/` maps to `backoffice/protected/` and contains the merchant controller,
  ActiveRecord models, and shared components.
- `backoffice-themes/` maps to `backoffice/themes/` and contains the classic theme views.
- `build-package.ps1` bundles each destination subtree into the nested ZIPs declared in the
  Kiosk manifest.

## Local contracts

- Controller requests must use the signed-in merchant context and scope every record operation
  by that merchant ID.
- Keep the current merchant panel Bootstrap conventions and form CSRF protection.
- The source tree is authoritative; nested ZIPs are generated deployment artifacts.

## Verification

Run PHP lint on deployment PHP files and inspect both nested ZIP paths in the final outer
`kiosk.zip` archive.

## Child DOX Index

- `backoffice-protected/` — controllers, data models, and components installed into the admin app.
- `backoffice-themes/` — Kiosk management pages installed into the merchant panel theme.
