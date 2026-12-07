# themes/karenderia_v2 — Front-end Theme (View Layer)

## Purpose

The active front-end theme: all storefront/customer-web views and their CSS/JS/image assets.
Rendered by the `protected/` application (`'theme' => 'karenderia_v2'` in
`config/front_main.php`). Controllers call `$this->render('<view>')`, which resolves to
`views/<controller-or-shared>/<view>.php` here.

## Ownership

Governs everything under `themes/karenderia_v2/`. Inherits the repo-wide contract from the
root `AGENTS.md`. Presentation only — no business logic, routes, or data access live here.

## Structure

- `views/layouts/` — page shells. `main-layout.php` is the HTML skeleton (`<head>`/`<body>`);
  `main_layout.php` composes nav + content + sub-footer + footer. Also `top-nav.php`,
  `footer.php`, `sub-footer.php`.
- `views/store/` — storefront pages. `index.php` is the home page (rendered by
  `StoreController::actionIndex`). `join-us.php` is the merchant CTA banner partial.
- `views/merchant/` — merchant flow. `merchant-signup.php` is the partner registration page.
- `views/account/`, `views/orders/`, `views/menu*`, `views/cart*`, etc. — feature views.
- `assets/css/` — `style.css` (main), `responsive.css`, and **`custom.css`** (the redesign
  layer, loaded LAST — see below). `style1/_new/_old.css` are historical variants.
- `assets/images/`, `assets/icons/`, `assets/flag/` — theme media.

CSS/JS are enqueued by `protected/components/AssetsFrontBundle.php` (the `front-css` bundle:
`style.css` → `responsive.css` → `custom.css`), not linked directly in the layout.

## Local Contracts

- **Redesign layer:** the 2026 UI redesign lives in `assets/css/custom.css` (design tokens,
  light/dark theming, hero/cards/footer/signup styling). It loads last so it overrides
  `style.css` without editing it. Prefer adding presentational rules there over touching
  `style.css`. See [`docs/custom.css.md`](../../docs/custom.css.md).
- **Site font:** the body font is **Rubik** (Google Fonts, loaded in
  `views/layouts/main-layout.php`) — the closest freely-licensed match to Uber's proprietary
  "Uber Move". `custom.css` §2b applies it to text elements only via `--tf-font`; icon fonts
  (zmdi / fontawesome / `.el-icon`) are deliberately not targeted so glyph icons keep working.
  Do not embed Uber's actual font files (proprietary).
- **Light/dark theme:** driven by `data-theme` on `<html>`. A no-FOUC script in
  `views/layouts/main-layout.php` applies the saved theme before paint; a toggle button in
  `views/layouts/top-nav.php` (`#tf-theme-toggle`) flips it and persists to `localStorage`
  (`tf-theme`); a click handler sits at the end of `main-layout.php`. Absent a saved choice,
  `prefers-color-scheme` decides.
- **Page scoping:** each redesigned view adds a class to `<html>` via a one-line inline script
  so page-specific restyles in `custom.css` don't leak to other pages — `tf-home`
  (`store/index.php`), `tf-merchant` (`merchant/merchant-signup.php`), `tf-feed`
  (`store/feed.php`, `/store/restaurants`), `tf-menu` (`store/menu.php`), `tf-checkout`
  (`account/checkout.php`), and `tf-locations` (`store/location_index.php`,
  `store/feed-locations.php`). Nav/footer theming is intentionally global.
- **Nav logo:** the top-nav site logo (`components/views/site-logo.php`, `class_name`
  `top-logo`) renders the **ThunderfamEats transparent wordmark PNG**
  (`/images/logo_thunderfameats.png`) via `.tf-nav-logo-img` — but only for **guests**
  (`Yii::app()->user->isGuest`); **logged-in** users keep the square admin logo icon. It is
  sized small (30px tall, 26px on mobile; `object-fit: contain`) so the full wordmark is
  visible without clipping. Footer/mobile placements always keep the admin image.
- **Category → tag-based merchant listing:** each banner category card links to
  `/store/restaurants?tag=<code>` (the URL param is **`tag`**, not `service` — these are
  merchant categories from `st_tags`, unrelated to `st_services`). The card code is resolved
  to backend **Tag** name(s) (Attributes → Tags / `st_tags`) by the single map
  `CMerchantListingV1::serviceTagMap()` (e.g. `order_food` → `Restaurants` + `Takeaway`,
  `delivery` → `Pharmacy` + `Supermarket`). `StoreController::actionRestaurants` reads `?tag=`,
  emits the resolved tag names as a `service_tags` JSON array; the address-mode feed Vue
  (`assets/js/front.js`, `#vue-feed`) sends them as `filters.tags`; and
  `CMerchantListingV1::preFilter`'s **additive** `tags` case restricts merchants to those
  carrying any of the tags (`{{option}}` where `option_name='tags'` joined to `{{tags}}` on
  `tag_id`, matched by `tag_name`). No-op without the param, so the default feed is unchanged.
  This reuses the existing location-based restaurants feed (the page shown after "Locate your
  location"); no separate page. Merchant↔tag assignments are fully dynamic (managed in Admin →
  Attributes → Tags); only the card→tag semantic map in `serviceTagMap()` is code, and it
  references tag **names** so it survives tag-id changes.
- **Home banner:** `store/index.php`'s hero is a full-width, always-dark **"everything app"
  banner** (`#main-search-banner` → `.tf-banner`, glassmorphic, neon palette): headline +
  subtitle (no wordmark — that now lives in the nav), the preserved `component-auto-complete`
  search, a 10-card service category grid (`.tf-cat`, green/blue/orange/red, inline-SVG icons)
  and a 4-item trust bar (`.tf-trust`). **FR/EN copy** is selected in the view via
  `$tfFr = stripos(Yii::app()->language,'fr')===0`. Each category card links to
  `/store/restaurants?tag=<card-code>`; `StoreController::actionRestaurants` and
  `CMerchantListingV1::serviceTagMap()` resolve that code to backend `st_tags.tag_name` values,
  and the location-based feed applies the existing `filters.tags` merchant filter. This keeps
  `st_tags` categorization separate from `st_services` service availability. Merchant/tag
  assignments update dynamically from admin data; changing a card's semantic tag mapping still
  requires updating the single code map. The advantage cards below stay filled red/yellow/blue.
- **feed.php note:** the real results route is `StoreController::actionRestaurants`, which
  passes `tabs_suggestion` / `responsive` / `place_details`. The bare `actionFeed`
  (`/store/feed`) renders the same view without those vars and 500s under `YII_DEBUG` — a
  pre-existing quirk, not a redesign regression. Verify feed changes via `/store/restaurants`.
- **Do not alter functional markup** when restyling: Vue component tags and directives
  (`component-auto-complete`, `v-model`, `@submit`), form field `id`/`name`, `t()` source
  strings, and route URLs (`Yii::app()->createUrl(...)`) must stay byte-identical — only
  wrappers, classes, and copy-for-display change.
- User-facing strings go through `t()`; new strings need matching entries in the translation
  DB to render in non-English locales.

## Common workflows

- **Restyle a section:** add/adjust rules in `custom.css` using the `--tf-*` design tokens;
  scope page-specific rules under `html.tf-home` / `html.tf-merchant`.
- **Add a themed color:** define it as a `--tf-*` variable in both the light `:root` block and
  the `[data-theme="dark"]` + `prefers-color-scheme` blocks.

## Verification

No automated tests. Verify visually by loading the home and merchant-signup pages in light and
dark mode across desktop/tablet/mobile widths, and confirm the search box, merchant form,
recaptcha and submit still function. (A throwaway static preview served over `http.server`
was used to confirm the redesign computes correctly in both themes.)

## Security considerations

- Theme JS is UI-only; never place tokens, secrets or PII in view scripts.
- Escape dynamic values in views with `CHtml::encode()` / `CJavaScript::quote()` as the
  existing views do.

## Related documentation

- Redesign stylesheet: [`docs/custom.css.md`](../../docs/custom.css.md)
- Asset bundling: `protected/components/AssetsFrontBundle.php`
  (see [`protected/components/AGENTS.md`](../../protected/components/AGENTS.md))
- Controllers that render these views:
  [`protected/controllers/AGENTS.md`](../../protected/controllers/AGENTS.md)
- Reference index: [`/docs`](../../docs/README.md)
