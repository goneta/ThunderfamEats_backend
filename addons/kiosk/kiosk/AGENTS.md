# Kiosk Yii module

## Purpose

Provides the public Yii module routes consumed by the separately built KioskMobile client:
device pairing, menu discovery, cart construction, order placement, and payment handoff.

## Ownership

- `controllers/` owns HTTP transport and request validation.
- `components/` owns kiosk-specific payment helpers. Device identity is shared through
  `backend.components.CKioskDevice` so both the public API and merchant panel use one class.
- `filesupdate/` owns fresh-install and upgrade SQL executed by Addon Manager.
- `views/` and `assets/` own the hosted payment/receipt handoff UI.

## Local contracts

- Merchant service types come from `CServices`; do not use `st_tags` for service availability.
- Order totals, service fees, taxes, payment selection, and persistence stay in the existing
  cart/order/payment components.
- Bearer credentials are hashed at rest and bound to device ID, merchant ID, and active device
  status before an API request is accepted.
- New POST API routes must stay covered by the `kiosk/api/*` CSRF exemption in
  `protected/config/front_main.php`.
- A module directory is discovered by front configuration only after Addon Manager extracts
  `KioskModule.php` into `protected/modules/kiosk/`.

## Verification

Lint PHP sources, inspect both migration scripts and the generated ZIP, then test pairing,
merchant isolation, menu, cart, order, and payment flow on a non-production database.

## Child DOX Index

- `controllers/` — public web and API actions.
- `components/` — device identity and payment link helpers.
- `filesupdate/` — Addon Manager schema installers.
- `views/` — hosted checkout and receipt views.
