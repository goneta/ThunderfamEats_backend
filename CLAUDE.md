# CLAUDE.md — ThunderfamEats Backend Engineering Journal

Persistent engineering journal and AI working memory for the ThunderfamEats Backend.
Read this first, then the DOX chain ([`AGENTS.md`](AGENTS.md) and children) and the reference
docs in [`docs/`](docs/README.md). **Append** a dated entry to the Change Log on every change;
never overwrite prior entries.

---

## Project overview

ThunderfamEats Backend is a **Yii 1.x (PHP)** application based on the *Karenderia Multiple
Restaurant System (KMRS)*, customized for ThunderfamEats. It powers a multi-restaurant food
ordering / delivery / booking platform and serves three surfaces from one repo:

1. **Storefront + customer web** — themed site (`themes/karenderia_v2`) rendered by the front
   app (`protected/`), entry `index.php`.
2. **JSON APIs** — for the customer, driver, merchant, kitchen and POS mobile apps, plus
   payment webhooks.
3. **Back office** — a second bundled Yii app (`backoffice/`) for administration.

## Repository structure

```
/                     front app bootstrap (index.php), web-server glue, k-config.*
  protected/          front/API application (controllers, models, components, jobs,
                      commands, modules, config, extensions, vendor)
  backoffice/         admin application (own controllers/models/migrations/config)
  framework/          bundled Yii 1.1 (vendored; do not edit)
  themes/             karenderia_v2 views + assets (front view layer)
  assets/             published web assets
  docs/               per-file reference docs + master index
  upload/  *ignored*  user media (also historically held leaked service-account keys)
  backup1/ *ignored*  local full-copy backup
```
Full map: [`AGENTS.md`](AGENTS.md) → Repository Map. Directory contracts: the `AGENTS.md` in
each area. Per-file docs: [`docs/README.md`](docs/README.md).

## Coding standards

- Yii 1.x conventions: controllers thin, logic in components (`C*`) and models (`AR_*`).
- Table prefix `st_` via `DB_PREFIX`; never hardcode the prefix, use AR / `{{table}}`.
- SQL: AR conditions or the `q()` helper / parameter binding — never concatenate request input.
- Side effects (email/push/print/refund/status fan-out) run as `AR_job_queue` jobs, not inline.
- User-facing strings via `t()` / `Yii::t()`.
- Do not edit `framework/` or vendored `vendor/` / `extensions/` code.
- Never log or commit secrets, tokens, card data or PII.

## Architecture decisions

- **Single shared DB** across front and back office; the front app imports `backend.*`
  aliases into `backoffice/protected`.
- **Cache:** Redis when available (`RedisHelper`), file cache otherwise — chosen at config
  time in `front_main.php`.
- **Async model:** DB-backed queue (`AR_job_queue`) drained by the `processjobs` console
  command; scheduled work via `commands/Process*` (or web `Task*Controller`, guarded by
  `CRON_KEY`, for hosts without shell cron).
- **Payments:** one module per gateway under `protected/modules/*`; credentials stored
  per-merchant in the DB, not in code. Webhooks are CSRF-exempt and must verify signatures.
- **Vendored framework:** Yii and third-party libs are committed (no Composer at root) so the
  repo is directly deployable.

## Development guidelines

- Before editing, read the DOX chain from root to the target path (see `AGENTS.md`).
- New API/webhook routes must be added to `noCsrfValidationRoutes` in `front_main.php`.
- Verify by exercising the affected page/endpoint against a local DB (seed from
  `karenderia.sql`) and checking `protected/runtime/application.log`. A standalone CinetPay
  pure-logic runner exists; there is no general application test suite.
- Update the relevant `docs/*.md`, the owning `AGENTS.md`, and append a Change Log entry here.

## Security considerations

- `k-config.php` (DB password + `CRON_KEY`) is **git-ignored**; use `k-config.sample.php` as
  the template. See [`docs/k-config.sample.php.md`](docs/k-config.sample.php.md).
- `.gitignore` blocks `.env*` (except `*.sample`), `*.pem`/`*.key`/`*.p12`/`*.keystore`,
  `*firebase-adminsdk*.json`, `google-services.json`, `karenderia.sql`, `upload/`, backups,
  `protected/runtime/*` and `phpinfo.php`. Verify new config with `git check-ignore`.
- Both web entry points now default `YII_DEBUG` to `false`; local development can override it in
  ignored `k-config.php`.
- Firebase **service-account private keys** exist under the (ignored) `upload/` and `backup1/`
  trees. They are excluded from git but remain on disk and were exposed via a public upload
  path — **rotate them** (see Known issues).

## Known issues / Technical debt

- **Exposed secrets (rotate):** the working tree's live `k-config.php` DB password and
  `CRON_KEY`, plus Firebase admin-SDK JSON keys under `upload/`, were present in plaintext.
  Excluded from git, but should be rotated since they lived in a servable path.
- `phpinfo.php` is git-ignored and absent from this checkout; confirm it is absent from deployed
  hosts as well.
- No general application test suite; only the standalone CinetPay pure-logic runner exists.
- No Composer/dependency manager at root; framework and libs are vendored, so the blanket
  `*.pem`/`*.key` ignore also excludes vendored CA bundles (e.g. razorpay `cacert.pem`) that
  some HTTP clients expect — re-add per-library if SSL verification fails.
- Monolithic controllers (`InterfaceController` ~11k lines, `ApiController` ~7k lines).
- Module list duplicated between `front_main.php` and `console.php`.

## Completed work

- DOX documentation tree initialized (root + child `AGENTS.md`, `docs/` reference layer).
- Security audit + `.gitignore` + sanitized `k-config.sample.php`; initial repository import.

## Current work in progress

- Kiosk add-on integration is blocked pending a complete backend package from its author. The supplied v1.0.0 archive is missing runtime classes, schema, merchant management pages/actions, and Yii route registration. See [`docs/kiosk-addon-audit.md`](docs/kiosk-addon-audit.md).

## Pending tasks / Future roadmap

- Rotate all exposed credentials (DB, `CRON_KEY`, Firebase service accounts).
- Remove the ignored `phpinfo.php` endpoint from the live server if present.
- Expand per-file `docs/*.md` coverage to remaining key controllers/components.
- Expand automated tests beyond the CinetPay pure-logic runner and, ideally, add Composer-managed
  dependency metadata.
- Consider Git LFS or a separate store for large media if any binaries must be versioned.
- Obtain the corrected Kiosk backend add-on package and resume integration through the website's Addon Manager; do not install the current incomplete archive.

## Database changes

- None made in code. Schema originates from `karenderia.sql` (ignored dump); module schema
  installers live in `protected/modules/*/filesupdate/*.sql`; admin migrations in
  `backoffice/protected/migrations/`.

## API changes

- None. API surface documented in
  [`docs/InterfaceController.php.md`](docs/InterfaceController.php.md) and
  [`protected/controllers/AGENTS.md`](protected/controllers/AGENTS.md).

## Deployment notes

- Copy `k-config.sample.php` → `k-config.php` and fill real values on each environment.
- Ensure `framework/` and vendored libs are present (they are committed).
- Run the `processjobs` worker continuously / on a short cron interval, plus the scheduled
  `Process*` commands. Keep `YII_DEBUG=false` on public hosts.

---

## Change Log

### 2026-12-10 — Audit Kiosk add-on against Addon Manager

**What changed and why**
- Audited the supplied Kiosk backend ZIP and documentation against the website's Addon Manager, Yii module configuration, current order model, and existing module boundaries.
- Recorded the exact import contract and blocking package gaps in [`docs/kiosk-addon-audit.md`](docs/kiosk-addon-audit.md) so the add-on is not mistaken for a ready-to-install module.

**Files modified**
- `docs/kiosk-addon-audit.md` (added)
- `docs/README.md`
- `CLAUDE.md`

**Architecture / security decisions**
- Preserve the website Addon Manager as the installation mechanism. Do not manually extract the module or add partial module registration that would expose failing routes.
- No PHP application code, database schema, `st_tags`, `st_services`, `st_services_fee`, or payment behavior was changed.

**Verification / remaining work**
- Confirmed the archive folder/manifest/versioned SQL shape matches the manager's expected package layout, but its SQL only registers the add-on.
- Confirmed required kiosk classes/device schema are absent and the `kiosk` Yii module is not declared in the front configuration; merchant settings/device/banner management is also absent from the backend archive.
- No add-on was installed and no database changes were made. The repository has no configured test database for a module runtime check.
- Next: obtain a complete corrected backend package from the author, then re-audit and install it through Addon Manager in a backed-up non-production environment.

### 2026-07-27 — CinetPay "Mobile Money" payment gateway (Orange/MTN/Moov/Wave)

**New gateway module `protected/modules/cinetpay/`** — customer-facing label is
**Mobile Money**; CinetPay is the technical provider aggregating Orange Money,
MTN MoMo, Moov Money and Wave behind its hosted checkout (single checkout entry,
operators chosen on CinetPay's page). Follows the `touchpay`/`vivawallet`/
`razorpay` module conventions end-to-end: `CinetpayModule` + thin REST client
`PaymentCinetpay` (no SDK — the official PHP package is a 2020 PHP-5.6 release)
+ `ApiController` (`createcheckout` consumed by PlaceOrder's generic
`payment_url`, `verifypayment` return with self-refreshing pending page,
`notify` webhook, `successful`/`failed`/`cancel` pages) + `filesupdate/v100.sql`
(gateway row `Mobile Money`, **inactive** + empty credentials) + registration in
`front_main.php` (`modules` + `cinetpay/api/*` CSRF exemption).

**Security doctrine (why this differs from the older gateway modules):**
verify-first — neither the notify body nor the browser return is trusted, every
applied status comes from `/v2/payment/check`; idempotent paid transition
(replayed notifies and the notify/return race are no-ops; never downgrades);
check-API-unreachable ⇒ webhook answers **503** so CinetPay retries; HMAC
`x-token` validated constant-time when the Secret Key is configured (403 on
forge); unique reference per attempt (`TFE{order_id}T{ts}` — CinetPay
transaction ids are single-use); amount cross-checked before applying success;
failed/cancelled leave the order draft/unpaid (no duplicate orders, no stock
effects, retry allowed).

**Credential exposure fixed while wiring it:** `interface/fetchpaymentmethod`
attached FULL gateway credentials (attr1..attr9) to every checkout payload —
for CinetPay that would have shipped the API key + HMAC secret to every device.
Added `sanitizeServerOnlyCredentials()` (InterfaceController) and a `cinetpay`
case returning nothing in `CPayments::getPaymentCredentialsPublic()`. The app
needs zero CinetPay credentials (fully server-side redirect flow).

**No app changes required:** PlaceOrder's generic `payment_url` + the existing
`payment-callback` deep link cover the whole journey; the checkout shows the
gateway automatically once active + enabled per merchant (`merchant_meta`).

**Verified:** `php -l` clean on all new/modified files; standalone unit tests
**28/28 green** (`php protected/modules/cinetpay/tests/run-tests.php`): HMAC
accept/forge/tamper/absent-field vectors, verify-first status mapping
(662→pending, 600→unknown⇒503), XOF/XAF amount rules, currency mapping.
Controller flows (redirects, idempotent apply, 403/503) need the Yii runtime +
DB → staging curl matrix in `docs/cinetpay-mobile-money.md`. Not deployed —
owner applies v100.sql, sets credentials in the back-office, registers the
notify URL in the CinetPay panel and runs one sandbox payment.

### 2026-07-26 — Expose `ai_assistant_enabled` to the customer app

**Gap closed.** The `aichat` gateway shipped on 2026-07-22 and the app reads
`attributes_data.ai_assistant_enabled` to decide whether to use it
(`MobileVue/src/api/assistant.js` → `hasGateway()`), but `getAttributes` never
returned that key — so the assistant could never leave read-only mode, however
the server was configured. `initSettings()` is a **whitelist**: a key absent from
it is unavailable downstream, so exposing the flag took three edits, not one.

- `protected/controllers/InterfaceCommon.php` — added `'ai_assistant_enabled'`
  to the `initSettings()` option list.
- `protected/controllers/InterfaceController.php` — `actiongetAttributes()` now
  reads the option (next to `chat_enabled`) and casts it to a bool…
- …and returns it as `attributes_data.ai_assistant_enabled`.

**Defaults to false when the option row is absent**, so this is inert until the
owner opts in — no behaviour change on any existing deployment. Turning it on is
a single row (`merchant_id=0`, `option_name='ai_assistant_enabled'`,
`option_value='1'`) and needs **no app release**; setting it back to `'0'`
instantly returns the app to its deterministic read-only intents.

Real conversational answers still require `TFE_AI_API_KEY` too: with the flag on
but no key, `aichat` returns a non-`1` code and the app falls back. Enabling
steps + verification curl: `docs/ai-gateway-and-firebase-token.md`.

**Verified:** `php -l` (WampServer PHP 8.2) clean on both modified controllers.
Not deployed — the owner applies the SQL row and the `k-config.php` keys.

### 2026-07-22 — Customer-app chat auth + AI assistant gateway (InterfaceController)

**What was changed**
- Added two customer-authenticated endpoints to `protected/controllers/InterfaceController.php`:
  - `actionfirebaseCustomToken` (+ private `loadFirebaseServiceAccount`) — `POST /interface/firebaseCustomToken`. Mints a Firebase **custom token** (RS256 JWT via the already-vendored `Firebase\JWT\JWT`, signed with the service-account key) whose `uid` = the authenticated customer's `client_uuid`. Fulfils the app contract in `MobileVue/docs/backend/firebase-custom-token.md` and unblocks participant-only Firestore chat rules. Config: `FIREBASE_SA_JSON_PATH` in `k-config.php`.
  - `actionaichat` (+ private `aiCall`) — `POST /interface/aichat`. Server-side, **read-only** AI assistant for the customer app. Builds a system prompt (app description + customer first name + locale + optional app-supplied read-only `context`), calls the configured LLM (Anthropic Messages API in v1) via cURL with a **server-side** key, returns `{ details:{ reply } }`. The prompt forbids write/order/payment claims; no DB writes. Config: `TFE_AI_PROVIDER` / `TFE_AI_MODEL` / `TFE_AI_API_KEY`.
- Registered both actions under `verifyCustomer` in `protected/controllers/InterfaceCommon.php` `accessRules()`.
- Documented the new `k-config.php` defines in `k-config.sample.php` (commented; secrets stay in the git-ignored `k-config.php` / service-account JSON).
- New reference doc: `docs/ai-gateway-and-firebase-token.md` (setup, config, curl tests, security, owner verification checklist).

**Notes / not done here**
- No route/CSRF change: `interface/*` is already in `front_main.php` → `noCsrfValidationRoutes`.
- Both endpoints are **disabled until configured** and fail closed (non-`1` code); the app degrades gracefully (deterministic read-only assistant; chat connect-error).
- Authored without a local PHP CLI — `php -l` and a live curl test against a staging DB are on the owner's verification checklist (see the doc). Static brace/paren balance was checked. Not deployed.

### 2026-07-15 — Repository security hardening + DOX documentation initialization

**What was changed**
- Performed a full security audit of the untracked codebase before the first real commit
  (previously only `README.md` was tracked).
- Added a comprehensive [`.gitignore`](.gitignore) covering secrets, DB dumps, user uploads,
  backups, runtime/cache, OS/IDE files, `node_modules`, and diagnostic endpoints.
- Added sanitized [`k-config.sample.php`](k-config.sample.php) template (placeholders only);
  kept the real `k-config.php` git-ignored.
- Initialized the DOX documentation tree: expanded the root [`AGENTS.md`](AGENTS.md) with
  project overview / repo map / security contract / child index; created child `AGENTS.md`
  for `protected/`, `protected/controllers/`, `protected/models/`, `protected/components/`,
  `protected/commands/`, `protected/modules/`, and `backoffice/`.
- Created the reference-doc layer under [`docs/`](docs/README.md): master index plus per-file
  docs for `index.php`, `k-config.sample.php`, `front_main.php`, `console.php`, `params.php`,
  and `InterfaceController.php`.
- Created this `CLAUDE.md`.

**Why**
- The repo was about to receive its first full import; live DB credentials, a `CRON_KEY`,
  Firebase service-account private keys, a 400 MB `upload/` tree, DB dumps and local backups
  were all untracked and at risk of being committed and pushed publicly.
- The user requested the same DOX documentation architecture used for the ThunderfamEats
  Customer App, to serve as long-term technical documentation.

**Files modified / added**
- Added: `.gitignore`, `k-config.sample.php`, `CLAUDE.md`, `docs/README.md`,
  `docs/index.php.md`, `docs/k-config.sample.php.md`, `docs/front_main.php.md`,
  `docs/console.php.md`, `docs/params.php.md`, `docs/InterfaceController.php.md`,
  `protected/AGENTS.md`, `protected/controllers/AGENTS.md`, `protected/models/AGENTS.md`,
  `protected/components/AGENTS.md`, `protected/commands/AGENTS.md`,
  `protected/modules/AGENTS.md`, `backoffice/AGENTS.md`.
- Modified: `AGENTS.md` (replaced the "not yet indexed" placeholder with the real index).

**Architectural decisions**
- Keep the vendored `framework/` (29 MB) and library trees committed (no Composer at root; the
  repo must stay directly deployable).
- Use a security-first blanket ignore for `*.pem`/`*.key` etc., accepting that a few vendored
  public CA bundles are also excluded (documented as re-addable if needed).
- Keep module `filesupdate/*.sql` schema installers versioned (DDL, not data dumps).

**Security improvements**
- No secrets, keys, dumps, uploads or backups are staged for commit (verified via
  `git check-ignore` and a pattern scan of the staged file list).

**Remaining work / Suggested next steps**
- **Rotate** the DB password, `CRON_KEY`, and all Firebase service-account keys that were
  present in plaintext on disk / a servable path.
- Set `YII_DEBUG = false` and remove `phpinfo.php` from the server.
- Continue expanding `docs/*.md` for remaining key controllers/components and back-office.
- Add automated tests; evaluate migrating dependencies to Composer.

### 2026-07-16 — Front-end UI redesign (home + merchant signup, light/dark)

**Objectives**
- Redesign the public storefront **home page** and the **merchant signup page** to match the
  provided mockups (dark + light mode), purely presentationally — no change to routes, APIs,
  controllers, models, business logic, auth, payments, validations or the registration flow.

**What was changed**
- Added a redesign stylesheet, `themes/karenderia_v2/assets/css/custom.css` (previously empty,
  already enqueued **last** in the `front-css` bundle so it overrides `style.css` without
  editing it). It defines `--tf-*` design tokens, light/dark theming, and restyles nav, hero,
  advantage cards, promo cards, join banner, app section, footer and the merchant form/hero.
- Light/dark theming via `data-theme` on `<html>`: a no-FOUC init script + a toggle handler in
  `views/layouts/main-layout.php`, a toggle button (`#tf-theme-toggle`) in
  `views/layouts/top-nav.php`, persisted to `localStorage` (`tf-theme`), defaulting to
  `prefers-color-scheme`.
- `views/store/index.php`: restructured the hero into a two-column layout (heading + subtitle +
  existing "Locate Your Location" search component + `full-header@2x.png` illustration); added a
  "Nos avantages exclusifs" section title; rebuilt the three advantage cards
  (`.tf-advantages`) using `addons-*_new.png`, removing broken inline styles. Added a `tf-home`
  page-scope marker.
- `views/merchant/merchant-signup.php`: added a hero banner ("Grow your business…" + Register
  Now), wrapped the existing Vue form as a floating card, and added a new "How it works"
  3-step section. Added a `tf-merchant` page-scope marker. All real form fields (store name,
  address autocomplete, membership, services, recaptcha, submit) were preserved unchanged.

**UI / architectural decisions**
- CSS-override layer (`custom.css`) instead of touching `style.css` → additive, low-risk,
  trivially revertible.
- Page-scope classes (`tf-home` / `tf-merchant`) added to `<html>` so deep restyles don't leak
  to other pages; nav/footer theming kept global for consistency.
- Reused existing theme illustrations (`full-header`, `addons-*_new`, `benefits-*`, `register`)
  and the already-bundled `zmdi` icon font — no new assets committed.
- Kept the merchant form's real functional fields rather than the mockup's simplified fields,
  to preserve the registration flow.

**Verification**
- No PHP runtime available locally; validated via a throwaway static preview served over
  `python -m http.server` and inspected in-browser: confirmed correct DOM/section order and
  that `custom.css` computes correctly in **both** light and dark (tokens flip, green accent
  `#32b268`, 3-col advantage/steps grids, themed nav/footer/form card). Preview file removed
  before commit. Functional markup (Vue directives, form ids, `t()` strings, route URLs) left
  byte-identical.

**Files modified / added**
- Added: `themes/karenderia_v2/assets/css/custom.css`, `themes/karenderia_v2/AGENTS.md`,
  `docs/custom.css.md`.
- Modified: `themes/karenderia_v2/views/layouts/main-layout.php`,
  `themes/karenderia_v2/views/layouts/top-nav.php`,
  `themes/karenderia_v2/views/store/index.php`,
  `themes/karenderia_v2/views/merchant/merchant-signup.php`,
  `AGENTS.md` (child index), `docs/README.md` (index).

**Known limitations / future improvements**
- Deep page theming is scoped to home + signup; inner pages keep the legacy look but inherit
  the themed nav/footer. Extend token theming to restaurants/menu/checkout next.
- New display strings (hero copy, "How it works") use `t()` source strings; add translation-DB
  entries for full non-English rendering.

### 2026-07-23 — Extend redesign to restaurants/feed page + fix upload/.htaccess (Apache 2.4)

**Context**
- After the home + merchant redesign, the running local site (`thunderfameats.local`, WAMP,
  DocumentRoot = this repo) appeared "not redesigned." Diagnosis: the server *was* serving the
  new design (verified `GET /` and `/merchant/signup` return 200 with the redesign markup and
  `custom.css` loads as 200/text/css). The perceived issue was client-side: (1) browser cache,
  and (2) `StoreController::actionIndex` redirects `/` → `/store/restaurants` once a
  `kmrs_local_id` location cookie is set, and that results page had not been redesigned.

**What was changed**
- **Redesign extended to `/store/restaurants`** (`themes/karenderia_v2/views/store/feed.php`):
  added a `tf-feed` page-scope marker and wrapped each result column's content in a
  `.tf-store-card` div. Added a `12b. Restaurants / feed` section to `custom.css` theming the
  filter sidebar (as a card), result cards, "Show more" button, fast-delivery banner and page
  background — all via the existing `--tf-*` tokens, light/dark. No Vue directives, ids or
  routes changed.
- **Fixed `upload/.htaccess`** (git-ignored, server-local): replaced Apache 2.2 `deny from all`
  (which Apache 2.4 rejects → HTTP 500 on every `/upload/*` request, breaking user-uploaded
  images) with `Require all denied` wrapped in `mod_authz_core` / fallback blocks. Verified:
  an uploaded image now returns 200 (was 500) and a `.php` in `upload/` returns 403 (blocked).

**Verification**
- `feed.php` parses cleanly (a `/store/feed` request executed to line 41 before a pre-existing
  `Undefined variable $tabs_suggestion` runtime notice — that route, `actionFeed`, omits the
  vars `actionRestaurants` passes; unrelated to this change). Div balance confirmed (1 wrapper
  open/close). `custom.css` feed rules validated in a throwaway static preview: cards get
  14px radius + border + shadow and the sidebar becomes a card in both light and dark
  (tokens flip body `#fff`/`#0e0f11`, card `#fff`/`#1a1c1f`). Preview removed before commit.

**Files modified / added**
- Modified: `themes/karenderia_v2/views/store/feed.php`,
  `themes/karenderia_v2/assets/css/custom.css`, `themes/karenderia_v2/AGENTS.md`,
  `docs/custom.css.md`, `CLAUDE.md`.
- Server-local (git-ignored, not committed): `upload/.htaccess`.

**Known limitations / next steps**
- The location-mode results view (`feed-locations.php`) is not themed (site runs address mode).
- Menu / cart / checkout pages still use the legacy look; extend `--tf-*` theming there next.

### 2026-07-24 — New home hero (centered) + extend theme to menu/cart/checkout/location

**Objectives**
- Rework the home hero to match a second set of mockups (a full-bleed hero with a **centered**
  translucent "Locate Your Location" pill + subtitle, and **filled colour** advantage cards),
  in light and dark; and extend the `--tf-*` theming to the remaining customer pages
  (menu, cart, checkout, location-mode). Presentational only.

**What was changed**
- **Home hero redesign** (`views/store/index.php` + `custom.css` §5): replaced the earlier
  two-column hero (heading left / illustration right) with a centred, full-bleed band
  `.tf-hero.tf-hero-centered` — a themed gradient (blue in light, deep gradient in dark), the
  isometric `full-header@2x.png` bleeding off the right (`.tf-hero-illustration`), and centred
  content (`.tf-hero-center`) with the existing `component-auto-complete` styled as a
  translucent pill plus a subtitle ("Your favorite services, delivered fast"). Removed the big
  `.tf-hero-title` heading (mockups have none). The `component-auto-complete` is byte-identical.
- **Filled advantage cards** (`custom.css` §7): `.tf-adv-1/2/3` are now solid red/yellow/blue
  with white text and the illustration filling the top — the `addons-*_new.png` art is drawn
  for those colours. (Markup unchanged from the previous entry.)
- **Menu / cart / checkout / location theming** (`custom.css` §12c + page markers): added
  `tf-menu` (`store/menu.php`), `tf-checkout` (`account/checkout.php`) and `tf-locations`
  (`store/location_index.php`, `store/feed-locations.php`) `<html>` markers, and rules theming
  page backgrounds, headings/text, Bootstrap `.card`/element-plus `.el-card` panels, the menu
  category sidebar (`.sticky-sidebar`/`.menu-category`), form controls, and the location-mode
  sidebar/results — all via the existing tokens, light/dark. No structural markup changes on
  these pages.

**Verification**
- Static preview (served via `python -m http.server`, removed before commit) screenshotted in
  both themes: light hero = blue gradient + centred translucent pill + subtitle + isometric
  bleed; dark hero = deep gradient equivalent; advantage cards render as filled red/yellow/blue
  with white copy; responsive collapse confirmed. The live WAMP host was offline at commit time,
  so live-server verification is on the owner's checklist (hard-refresh to clear CSS cache).

**Files modified**
- `themes/karenderia_v2/views/store/index.php`, `themes/karenderia_v2/views/store/menu.php`,
  `themes/karenderia_v2/views/store/location_index.php`,
  `themes/karenderia_v2/views/store/feed-locations.php`,
  `themes/karenderia_v2/views/account/checkout.php`,
  `themes/karenderia_v2/assets/css/custom.css`, `themes/karenderia_v2/AGENTS.md`,
  `docs/custom.css.md`, `CLAUDE.md`.

**Known limitations / next steps**
- The hero's chef illustration and food-photography background from the mockups are not in the
  repo's assets; the hero approximates them with a gradient + isometric art. Add those images
  and wire them into `#main-search-banner` for a pixel match.
- Deep theming still excludes some inner pages (account, wallet, orders history).

### 2026-07-24 — New "everything app" home banner (neon, glassmorphic, FR/EN)

**Objectives**
- Replace the home hero with the full-width dark "everything app" banner from the new mockups
  (green/blue/orange/red neon service palette, glassmorphic, modern, mobile-responsive), with
  a French version under French locale and an English version under English. Presentational.

**What was changed**
- **Home banner** (`views/store/index.php` + `custom.css` §5): replaced the centred hero with a
  full-width, always-dark `.tf-banner` (glassmorphic, neon palette): the ThunderfamEats
  wordmark, a colour-accented headline (`.tf-banner-title`) + subtitle, the preserved
  `component-auto-complete` location search, a **10-card service category grid**
  (`.tf-cat-grid`/`.tf-cat` — Home Services, Barber, Hairdresser, Book Taxi, Hotel,
  Book Restaurants, Order Food, Grocery, Delivery, Takeout — each a neon-outlined glass card
  with an inline-SVG icon in green/blue/orange/red) and a **4-item trust bar** (`.tf-trust`:
  Trusted & Verified, Fast & Convenient, Quality Service, Available Near You).
- **FR/EN**: the view computes `$tfFr = stripos((string)Yii::app()->language,'fr')===0` and
  emits French copy when the site language starts with `fr`, English otherwise. This delivers
  both language versions out of the box without depending on translation-DB entries.
- **Responsive**: category grid 5 → 3 → 2 columns (≤991 / ≤575), trust bar 4 → 2 → 1; verified
  no horizontal overflow.
- Icons are inline SVGs (no icon-font dependency); the banner is always dark regardless of the
  site light/dark toggle, matching the mockups.

**Verification**
- Static preview (served via `python -m http.server`, removed before commit): computed styles
  confirmed gradient banner, 5-col grid, per-colour neon borders/icons (green #34d17a, blue
  #4aa3ff, orange #f0a53a, red #ff6065), 16px glass cards with backdrop-blur, 10 cards + 4 trust
  items, and responsive collapse with no overflow. WAMP was offline; live check + hard-refresh
  is on the owner's list. `component-auto-complete` left byte-identical.

**Files modified**
- `themes/karenderia_v2/views/store/index.php`,
  `themes/karenderia_v2/assets/css/custom.css`, `themes/karenderia_v2/AGENTS.md`,
  `docs/custom.css.md`, `CLAUDE.md`.

**Known limitations / next steps**
- Category cards are `href="javascript:;"` placeholders; wire each to its real service/listing
  route when those exist.
- The mockup's photo strip and phone-mockup render are AI composites not in the repo; add the
  image assets to `assets/images/` and place them in `.tf-banner` for a pixel match.
- The neon palette is applied to the banner; rolling it across all inner pages (menu/checkout/
  account) is a further step.

### 2026-07-25 — Nav wordmark logo + remove banner wordmark

**What was changed**
- Removed the `.tf-wordmark` text from the top of the home banner (`store/index.php`) and its
  orphaned CSS in `custom.css`; the banner now opens with the headline.
- Replaced the top-nav square site logo with the **ThunderfamEats brand image** the owner
  supplied at `/images/logo_thunderfameats.jpeg`: `components/views/site-logo.php` emits an
  `<img class="tf-nav-logo-img">` when `class_name` contains `top-logo` (footer/mobile
  placements keep the admin image). New CSS section 4b sizes it (40px tall, 32px on mobile)
  and rounds the corners so the on-black wordmark reads as a clean logo chip on either a light
  or dark nav.

**Why**
- The user asked to move the ThunderfamEats branding out of the banner and into the nav (in
  place of the square logo) and dropped the real logo file into `images/`.

**Files modified / added**
- Added: `images/logo_thunderfameats.jpeg` (brand logo asset).
- Modified: `themes/karenderia_v2/views/store/index.php`,
  `protected/components/views/site-logo.php`,
  `themes/karenderia_v2/assets/css/custom.css`, `themes/karenderia_v2/AGENTS.md`,
  `docs/custom.css.md`, `CLAUDE.md`.

**Not done here (needs decision) — category → merchant listing**
- The banner's 10 category cards remain `href="javascript:;"` placeholders. Making a click
  "list all merchants that have the service" requires the platform's real service-code
  taxonomy (the web storefront is food-delivery-focused and has no per-service listing yet,
  and the true services — Livraison/Pickup/Dinein/Book A Taxi/Book A Room/… — differ from the
  banner's illustrative labels). A safe implementation means adding a service filter to the
  merchant feed + a route and testing against the live DB, so it was deferred pending the
  owner's confirmation of the mapping/approach.

### 2026-07-25 — Logo shows only for guests + service-filtered category listing

**What was changed**
- **Nav logo (guests only):** `components/views/site-logo.php` now shows the ThunderfamEats
  brand image (`/images/logo_thunderfameats.jpeg`) in the top nav only when
  `Yii::app()->user->isGuest`; **logged-in** users keep the square admin logo icon.
- **Category → service-filtered feed** (the owner chose: link to the existing restaurants
  feed, filtered to the clicked service). Implemented by mirroring the existing
  `cuisine_filter` mechanism:
  - `views/store/index.php`: each banner category card links to
    `/store/restaurants?service=<code>` (codes: home_services, barber, hairdresser, book_taxi,
    hotel, book_restaurants, order_food, grocery, delivery, takeout).
  - `StoreController::actionRestaurants`: reads `?service=` and emits `var service_filter=...`.
  - `assets/js/front.js` (`#vue-feed`): adds a `service` field, reads `service_filter` on
    mount, and includes `'service'` in the `getFeedV1` filters.
  - `CMerchantListingV1::preFilter`: adds an **additive** `case "service"` that restricts
    merchants to those with a `{{services_fee}}` row joined to `{{services}}` on
    `service_code`. No-op when absent, so the default feed query is unchanged.

**Why**
- The owner asked to move branding into the nav (guests) while keeping the compact square icon
  for signed-in users, and to make category clicks list merchants offering that service.

**Verification / caveats**
- No local PHP/DB (WAMP offline) — the filter is additive and fails safe: without `?service=`
  the feed is byte-for-byte unchanged; with an unknown code it simply returns no merchants
  rather than erroring. The card `service` codes are label-derived and **must be aligned to the
  live `st_services.service_code` values** (the demo dump only has delivery/pickup/dinein/pos;
  production has more). Owner to verify on the live server and adjust codes as needed.
- The feed is location-gated: `/store/restaurants` redirects to `/` until a delivery location
  is set, so a category click filters once the location (search pill) is chosen.

**Files modified / added**
- Modified: `themes/karenderia_v2/views/store/index.php`,
  `protected/components/views/site-logo.php`,
  `protected/controllers/StoreController.php`,
  `protected/components/CMerchantListingV1.php`, `assets/js/front.js`,
  `themes/karenderia_v2/AGENTS.md`, `docs/custom.css.md`, `CLAUDE.md`.

### 2026-07-25 — Transparent nav logo + tinted category theme + Rubik font

**What was changed**
- **Nav logo → transparent PNG, resized:** `components/views/site-logo.php` now serves
  `/images/logo_thunderfameats.png` (transparent wordmark) for guests, and `custom.css` §4b
  sizes it small (30px tall, 26px on mobile, `object-fit: contain`, no rounded chip) so the
  full wordmark is visible without clipping. Added `images/logo_thunderfameats.png`.
- **Service category theme (from the app "Catégories" mockup):** `custom.css` category cards
  (`.tf-cat`) now have a **subtle per-colour tinted fill** (`--cbg`) and **centred icon +
  label**, and the 10 cards cycle the full **green/blue/orange/red** neon palette
  (`store/index.php` card classes reassigned). The card `service` links are unchanged.
- **Site font → Rubik:** loaded from Google Fonts in `views/layouts/main-layout.php` and
  applied site-wide to text elements via `custom.css` §2b (`--tf-font`). Rubik is the closest
  freely-licensed match to Uber's **proprietary "Uber Move"** typeface (which cannot legally be
  embedded). Icon fonts (zmdi / fontawesome / element-plus) are deliberately not targeted, so
  glyph icons keep rendering — verified via a static preview (body/headings/buttons resolve to
  Rubik; a `.zmdi` element keeps `Material-Design-Iconic-Font`).

**Why**
- The owner asked to use the transparent PNG logo sized to be fully visible, apply the attached
  neon category colour theme, and match the UberEats site font.

**Files modified / added**
- Added: `images/logo_thunderfameats.png`.
- Modified: `themes/karenderia_v2/views/layouts/main-layout.php`,
  `themes/karenderia_v2/views/store/index.php`,
  `protected/components/views/site-logo.php`,
  `themes/karenderia_v2/assets/css/custom.css`, `themes/karenderia_v2/AGENTS.md`,
  `docs/custom.css.md`, `CLAUDE.md`.

**Notes**
- Rubik loads from Google Fonts (consistent with the site's existing CDN use); self-host it if
  you prefer no external dependency. The exact Uber Move is proprietary and was not used.

### 2026-07-26 — Service cards filter by backend Tags (st_tags) instead of service codes

**What was changed**
- Replaced the placeholder `service_code` filtering with the real backend **Tags** taxonomy
  (Admin → Attributes → Tags / `st_tags`). Merchant↔tag assignments live in `{{option}}`
  (`option_name='tags'`, `option_value=tag_id`); the filter joins `{{option}}` → `{{tags}}` on
  `tag_id` and matches by `tag_name`.
- `CMerchantListingV1`: added `serviceTagMap()` (single source of truth: card code → backend
  tag name(s)) and `serviceTags($code)`; replaced the `service` case in `preFilter` with a
  `tags` case that restricts merchants to those carrying any of the given tag names (additive,
  no-op when absent). Supports multi-tag cards.
- `StoreController::actionRestaurants`: resolves `?service=<code>` → tag names via
  `serviceTagMap()` and emits a `service_tags` JSON array (was `service_filter`).
- `assets/js/front.js` (`#vue-feed`): reads `service_tags` into a `tags` array and sends it as
  `filters.tags` (replacing the old `service` field).
- `views/store/index.php`: card links unchanged (`?service=<code>`) but the code→tag mapping is
  now authoritative; renamed the `takeout` card to `takeaway`, and **added Transport and
  Education cards** — the grid is now 12 cards cycling green/blue/orange/red.

**Mapping (card code → st_tags.tag_name)** — `CMerchantListingV1::serviceTagMap()`:
hairdresser→Hairdressers · barber→Barbers · book_taxi→Taxi · hotel→Hotel ·
book_restaurants→Restaurants · order_food→Restaurants+Takeaway · grocery→Shops ·
delivery→Pharmacy+Supermarket · home_services→Home Services · transport→Rental Car+Transport ·
education→School · takeaway→Takeaway.

**Why**
- The owner clarified that service categories are the backend Tags, not service codes; the
  frontend must filter merchants by the real admin-managed tags so the two stay in sync.

**Dynamic / verification**
- Merchant↔tag data is fully admin-driven; only the card→tag *names* map is code (survives
  tag-id changes). Verified the 12-card grid + new icons render with no overflow via a static
  preview. Filtering itself needs live-DB verification (WAMP/DB offline here): the `tags` case
  is additive so the default feed is unchanged; a tag with no merchants simply returns none.
  Assumes merchant tags are stored in `{{option}}` as `option_value=tag_id` (per
  `MerchantTools::getMerchantOptions` + the admin tag dropdown) — confirm on the live DB.

**Files modified**
- `protected/components/CMerchantListingV1.php`,
  `protected/controllers/StoreController.php`, `assets/js/front.js`,
  `themes/karenderia_v2/views/store/index.php`,
  `themes/karenderia_v2/AGENTS.md`, `protected/components/AGENTS.md`,
  `docs/custom.css.md`, `CLAUDE.md`.

### 2026-07-26 — Category `?tag=` URL + banner layout tweaks (title/grid/button)

**What was changed**
- **Tag URL param:** category cards now link to `/store/restaurants?tag=<code>` (was
  `?service=<code>`) — reflecting that these are `st_tags` merchant categories, not
  `st_services`. `store/index.php` renames the link helper `$tfSvc`→`$tfTag` (param `service`
  →`tag`); `StoreController::actionRestaurants` reads `?tag=` (var `$tag_code`) and resolves it
  via `CMerchantListingV1::serviceTagMap` → `service_tags`, unchanged downstream. The filtering
  (preFilter `tags` case, `{{option}}`+`{{tags}}`) is the existing tag logic — reused, not a new
  service filter. Still reuses the location-based restaurants feed (no separate page). Fixes the
  incorrect `?service=barber` link; the reported redirect/connection error on the staging host
  is a server-side redirect issue to confirm on the live server (the app logic doesn't loop).
- **Banner title one line** (`custom.css` §5): `.tf-banner-title` gets `white-space: nowrap`
  and a smaller responsive size (`clamp(0.92rem, 2.9vw, 2.2rem)`) so
  "Tous vos besoins quotidiens, à portée de main !" stays on a single line.
- **Category grid 6-per-row** (`custom.css` §12b): `.tf-cat-grid` is now `repeat(6, 1fr)`
  (12 cards → 2 rows of 6); cards made more compact (min-height 104px, padding 14/10, icon
  30px, label .9rem). Responsive 6 → 4 → 3 → 2 (breakpoints 1100/991/767/575), no overflow.
- **Compact "Locate your location" button** (`custom.css` §5): `.home-search-wrap` max-width
  330px (was 520px), tighter padding, smaller input/button font, with rules to compact the
  green button rendered inside the search component.

**Verification**
- Static preview (removed before commit): title renders on one line with no horizontal
  overflow; grid collapses correctly (6→3 at the pane width); search wrap constrained to 330px.
- The `?tag=` filtering itself still needs the live-DB check (WAMP/DB offline here).

**Files modified**
- `protected/controllers/StoreController.php`,
  `themes/karenderia_v2/views/store/index.php`,
  `themes/karenderia_v2/assets/css/custom.css`,
  `themes/karenderia_v2/AGENTS.md`, `CLAUDE.md`.

### 2026-07-27 — External API reference doc (`docs/external-api.md`)

**What was added**
- New reference doc [`docs/external-api.md`](docs/external-api.md) for integrating an external
  app (e.g. **TqrPay**) with the customer `interface/*` (`InterfaceController`) and merchant
  `interfacemerchant/*` (`InterfacemerchantController`) APIs. Documents: conventions (POST JSON,
  `{code,msg,details}` envelope, CSRF-exempt, `*` CORS); the **two auth layers** — a `Bearer`
  **app key** (JWT registered in `st_option`, signed with `CRON_KEY`, `iss`=domain, validated by
  `AppIdentity`/`AppMerchantIdentity::verifyToken` + `validateAPIKeys`) for app-level actions,
  and a `token` **user/merchant JWT** (from `interface/userLogin` / `interfacemerchant/Login`,
  returned as `details.user_token`) for per-account actions; and the auth flow.
- **Per-endpoint request bodies** pulled from the actual controllers for the endpoints TqrPay
  needs: customer — `registerUser`, `userLogin`, `getMerchantInfo` (read merchant+menu),
  `getProfile`, `saveProfile`, `getAddresses`, `saveClientAddress`, `MyPayments`,
  `getwalletbalance`, `getNotification`, `firebaseCustomToken`, `aichat`, `PlaceOrder`,
  `orderHistory`, `orderdetails`; merchant — `getAttributes`, `CreateAccountMerchant`,
  `CreateMerchantUser`, `getPlan`, `getMerchant`, `ForgotPassword`, `Login`, `UpdateProfile`,
  `geStoreMenu`, `addCategory`, `createItem`, `getItem`.
- Cross-linked from `docs/README.md` and `protected/controllers/AGENTS.md`.

**Notes**
- Documentation only — no code changed. Field names reflect the code exactly, including the
  `CreateAccountMerchant` `lontitude` spelling and the `interface/orderdetails` (lowercase)
  action name. The order flow requires a prepared cart (`cart_uuid`) before `PlaceOrder`.
- Reiterated that the ad-hoc `interfaceai/*` endpoints are **not** in this repo and that the
  documented APIs never return password hashes/credentials (unlike the `interfaceai` sample).

**Files added / modified**
- Added: `docs/external-api.md`.
- Modified: `docs/README.md`, `protected/controllers/AGENTS.md`, `CLAUDE.md`.

### 2026-07-27 — external-api.md: cart flow + full merchant menu management

**What was added**
- Extended `docs/external-api.md` with the **cart flow** (`interface/*`): `addCartItems`
  (incl. the `item_addons[]` one/many structure), `getCart`/`getCartCheckout`,
  `updateCartItems`, `removeCartItem`, `clearCart` — covering the full "add items → checkout →
  `PlaceOrder`" journey end-to-end.
- Added the remaining **merchant menu management** (`interfacemerchant/*`, `token` auth):
  categories (`getCategoryList`, `getCategory`, `deleteCategory`), items (`deleteItem`), prices
  (`getPriceAttributes`, `getPriceList`, `getPrice`, `createItemPrice`, `deletePrice`), addon
  categories (`getAddonCategoryList`, `getAddonCategory`, `addAddonCategory`,
  `deleteAddonCategory`), addon items (`addAddonItem`, `getAddonItem`, `deleteAddonItem`,
  `setAddonItemAvailable`), item↔addon links (`getAddonlist`, `itemAddonCreate`, `getItemAddon`,
  `deleteItemAddon`), and availability (`saveAvailability`).
- Generated a **7-page PDF** of the request-parameter reference (built with reportlab from the
  same content) and delivered it to the owner for hand-off. Doc-only; field names verified
  against the controllers.

### 2026-12-07 — Restore API hand-off PDF and reconcile local checkout

**What changed and why**
- Fast-forwarded the local `main` checkout to GitHub `main` after finding it was two commits
  behind; this brought in the already-published external API guide and its cart/menu-management
  additions.
- Generated the printable API reference from `docs/external-api.md` and stored it at
  `docs/ThunderfamEats-External-API.pdf` so the PDF remains with its canonical Markdown source.
- Audited the documented actions against `InterfaceCommon::accessRules()`,
  `InterfacemerchantCommon::accessRules()`, and the controller bodies. Corrected `PlaceOrder`
  optional fields, marked JSON versus form/query transport per action (including cart updates,
  order history, and merchant lookup/menu actions), and documented current access-rule gaps.
  Clarified that merchant `getMerchant` currently returns no record in `details`;
  `interface/getMerchantInfo` is the public merchant/menu read.
- Added the `docs/AGENTS.md` documentation contract and a per-file reference for
  `InterfacemerchantController.php`; cross-linked both controller references and the PDF in the
  documentation indexes.

**Files added / modified**
- Added: `docs/AGENTS.md`, `docs/InterfacemerchantController.php.md`,
  `docs/ThunderfamEats-External-API.pdf`.
- Modified: `AGENTS.md`, `docs/README.md`, `docs/external-api.md`,
  `docs/InterfaceController.php.md`, `CLAUDE.md`.

**Implementation and security notes**
- No PHP behavior was changed. The Markdown guide remains authoritative; the PDF is a generated
  derivative.
- The route-level auth audit found that several customer cart/read routes and merchant `Login`
  are not covered by their controllers' app-key rule lists. `getCartCheckout` and order/profile
  actions do require customer auth; merchant menu actions require merchant auth. This is
  documented as current behavior and needs an owner decision before any auth policy changes.
- The `getMerchant` merchant action looks up a model but does not return it. Integrations should
  use `interface/getMerchantInfo` for the menu until the lookup contract is intentionally fixed.

**Verification and remaining work**
- Verified the guide's controller action names and selected request fields against the checked-in
  code; confirmed the generated 8-page PDF parses and contains the `lontitude`, lowercase
  `orderdetails`, `cart_uuid`, `payment_method`, and merchant menu-management sections.
- Live API smoke tests remain pending: they require an approved non-production API key plus
  test customer/merchant credentials and a target host. No credentials were added to the repo.
- Next: provide a test host and credentials through an approved secret channel if live endpoint
  verification is required; decide whether to tighten the identified route-level auth gaps.
### 2026-12-07 — Fix merchant lookup response

**What changed and why**
- Fixed `interfacemerchant/getMerchant`: it previously set a successful response after loading
  the merchant but left `details` empty, so callers received no lookup result.
- The response now contains a deliberately limited `details.merchant` object with the UUID,
  restaurant name/slug, merchant type, and status. It avoids exposing the complete merchant
  ActiveRecord and its internal configuration fields.
- Updated the external API guide and controller reference to document the corrected response.

**Files modified**
- `protected/controllers/InterfacemerchantController.php`
- `docs/external-api.md`
- `docs/InterfacemerchantController.php.md`
- `CLAUDE.md`

**Architecture / security decisions**
- Kept the endpoint and form field unchanged; only its previously empty success payload is now
  populated with an allowlisted set of merchant identity fields.
- No database schema, authentication, payment, or service/tag behavior changed.

**Verification / remaining work**
- PHP CLI is not installed in this environment, so PHP lint and the standalone CinetPay test
  runner could not be executed. Run both in the project PHP environment before deployment.
- The external API still requires a valid back-office app key for a live smoke test.
- Suggested next step: verify `getMerchant` with an existing UUID and an unknown UUID on staging;
  confirm success returns the documented object and the missing UUID returns the normal error
  envelope.

### 2026-12-10 — Build installable Kiosk Addon Manager package

**What changed and why**
- Completed the Kiosk backend compatibility work after confirming the supplied vendor archive
  omitted runtime classes, database schema, merchant setup screens, and front-app route
  registration needed by this repository.
- Added `addons/kiosk/` as the maintained package source and generated
  `addons/kiosk/release/kiosk.zip` for upload through Back Office → Addon Manager.
- Added version `1.0.1` fresh-install and upgrade SQL for device, settings, and banner storage,
  order/device association, and merchant navigation entries.
- Added merchant-scoped settings, device registration/reset/enable, and banner management code
  and classic theme forms. Pairing tokens are random and stored as hashes.
- Front app configuration conditionally enables the Kiosk module once the Addon Manager installs
  it, adds the KioskMobile API route, and exempts the token-authenticated API route prefixes from
  CSRF. Addon Manager now flushes app cache after a successful installation.
- Kept merchant tags separate from merchant services and service fees; Kiosk order types use
  `CServices` and the existing service table.

**Files added / modified**
- Added package source and deployment files under `addons/kiosk/`, including the built
  `addons/kiosk/release/kiosk.zip` and its archive contract checker.
- Modified `protected/config/front_main.php` and
  `backoffice/protected/controllers/AddonController.php`.
- Updated `backoffice/AGENTS.md`, `docs/README.md`, `docs/front_main.php.md`, and
  `docs/kiosk-addon-audit.md`; added `docs/AddonController.php.md`.

**Verification and remaining work**
- PHP lint passed for all Kiosk source/deployment PHP files and both integration PHP files.
- Rebuilt the outer package and verified its manifest, SQL names/tokens, nested merchant backend
  archive, dashboard view archive, and absence of known local credential/database artifacts.
- The archive has not been imported into any database. Run the documented pairing, settings,
  merchant isolation, menu, cart, order, payment, and banner checks after importing through
  Addon Manager into a backed-up non-production environment.
- No commit or push was requested in this session.

### 2026-12-10 — Package Menu Clone for Addon Manager

**What changed and why**
- Added a maintained Menu Clone package source under `addons/menuclone/` and a generated
  `release/MenuCloneModules.zip` whose filename and internal root match the Addon Manager's
  extraction convention.
- Preserved the repo's already-installed component/controller implementation in the package;
  the controller omits three vendor debug log lines found in the Downloads copy.
- Kept manifest deployment targets at `protected/components/CScrapmenu.php` and
  `protected/controllers/ScrapmenuController.php`, which match the existing application files.
- Removed trailing `COMMIT` statements from the fresh-install/update SQL so each migration is a
  single statement, matching the Addon Manager's `CDbCommand::query()` execution behavior.
- Added package build and archive contract scripts, plus DOX contracts and reference docs. The
  package builder excludes repository-only `AGENTS.md` from the installed module.

**Files added / modified**
- Added `addons/menuclone/` package source, SQL, banner image, build/check scripts, and DOX files.
- Added `docs/menuclone-addon.md`, `docs/CScrapmenu.php.md`, and
  `docs/ScrapmenuController.php.md`; updated `docs/README.md` and root/addons DOX indexes.
- Updated this journal.

**Verification and remaining work**
- PHP lint passed for the two packaged PHP files.
- Built `MenuCloneModules.zip` and verified the inner root, manifest version/copy targets,
  required image and migration paths, and absence of common secret/config filenames.
- Confirmed versioned SQL files are allowed by `.gitignore` and the packaged controller is the
  repository's sanitized copy.
- A staging install and actual merchant/menu clone run remain necessary; no database was changed.

### 2026-12-10 — Package Smart Table Ordering for Addon Manager

**What changed and why**
- Added the vendor Table Order module as an Addon Manager package at
  `addons/tableorder/release/tableorder.zip`, preserving the required `tableorder/` archive root
  and vendor UUID/version.
- Read the vendor manual and checked its paths against the Addon Manager and this repository.
- Added conditional front-app module registration after extraction, an explicit rewrite from the
  module's `/tableorder/api/v1/<action>` URL to its Yii `tableorder/v1/api/<action>` controller,
  and the corresponding CSRF-exempt API prefixes.
- Fixed module-relative dependency includes: JWT autoload now uses the existing back-office
  vendor library through `backend_webroot`; `get-cart.php` now resolves to the core file under
  `protected/models` through Yii's `application.models` alias.
- Rewrote the fresh/update migration scripts as single SQL statements for the Addon Manager
  execution contract; they only register/version the add-on and do not create feature tables.
- Added package builder/verifier and DOX/reference documentation. The user manual documents QR
  table sessions, host/guest orders, bill requests, payments, and order completion.

**Files added / modified**
- Added source, package scripts, generated archive, and instructions under `addons/tableorder/`.
- Modified `protected/config/front_main.php`, `protected/AGENTS.md`, `addons/AGENTS.md`,
  `docs/AGENTS.md`, `docs/README.md`, and `docs/front_main.php.md`.
- Added `docs/tableorder-addon.md` and updated this journal.

**Verification and remaining work**
- PHP lint passed for the changed module source files.
- The Addon Manager archive check passed for root/manifest/version, migration files, module
  entry/API/controller/assets, and absence of common local-secret files and vendor manual files.
- Confirmed `get-cart.php` and the PHP-JWT autoloader exist at the aliased application paths.
- No database was changed. Import into a backed-up staging environment and test QR sessions,
  host/guest joins, cart/order, bill, payment, and merchant order completion before production.

### 2026-12-07 — Default both web apps to production-safe debug mode

**What changed and why**
- Changed the front and back-office entry points to default `YII_DEBUG` to `false`. They
  previously enabled debug output unconditionally unless another bootstrap pre-defined it,
  exposing stack traces and paths in a public deployment.
- Added an explicit `YII_DEBUG=false` placeholder to `k-config.sample.php`; local developers can
  set it to true in their ignored `k-config.php` when needed.
- Updated bootstrap, deployment, and Firebase/AI integration documentation plus this journal.

**Files modified**
- `index.php`, `backoffice/index.php`, `k-config.sample.php`
- `docs/index.php.md`, `docs/deploy-troubleshooting.md`,
  `docs/ai-gateway-and-firebase-token.md`, `docs/k-config.sample.php.md`, `CLAUDE.md`

**Architecture / security decisions**
- Retained a pre-definition override so each environment can set debug mode before the app
  starts, while the committed default is safe for public hosts.

**Verification / remaining work**
- Confirmed both entry points now fall back to false and the sample config explicitly defines
  false. PHP CLI is unavailable here, so PHP lint could not run.
- Confirm the ignored `phpinfo.php` endpoint is absent from the live server, rotate previously
  exposed credentials, and keep production `k-config.php` at `YII_DEBUG=false`.
- The repository audit also found and corrected stale theme guidance that described the
  implemented home category → `st_tags` merchant-filter flow as unfinished.
- Updated `protected/AGENTS.md` and the current project summary to distinguish the standalone
  CinetPay checks from the absence of a general application test suite.
- Additional file updated: `themes/karenderia_v2/AGENTS.md`.
