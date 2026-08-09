# External API — `interface/*` (customer) and `interfacemerchant/*` (merchant)

Reference for integrating an external application (e.g. **TqrPay**) with the ThunderfamEats
backend. Owning contracts: [`protected/controllers/AGENTS.md`](../protected/controllers/AGENTS.md),
[`protected/components/AGENTS.md`](../protected/components/AGENTS.md).

> These are the **supported, version-controlled** API surfaces. The ad-hoc `interfaceai/*`
> endpoints (getClient/getMerchants…) seen on some deployments are **not in this repository**
> and are not covered here; prefer the endpoints below.

---

## 1. Conventions

- **Transport:** HTTPS. Requests are `POST` with `Content-Type: application/json`; parameters
  go in the **JSON body** (controllers read the raw body into `$this->data`). A few read
  endpoints also accept **GET query** params — noted per endpoint.
- **Response envelope:** every response is
  ```json
  { "code": 1, "msg": "Ok", "details": { ... } }
  ```
  **`code === 1` = success.** Any other code is a failure and `msg` holds the reason (string,
  or an array of validation messages).
- **CSRF:** `interface/*` and `interfacemerchant/*` are in `noCsrfValidationRoutes`
  (`protected/config/front_main.php`) — no CSRF token needed.
- **CORS:** responses send `Access-Control-Allow-Origin: *`. Fine for server-to-server; never
  expose the app key to a browser client.

## 2. Authentication — two layers

Both APIs use JWTs (HS256) signed with the server's `CRON_KEY` (in `k-config.php`, `iss` = the
server domain). The `Authorization` **scheme keyword** selects the layer:

| Layer | Header | Verified by | Needed for |
|-------|--------|-------------|------------|
| **App key** | `Authorization: Bearer <APP_KEY>` | `AppIdentity::verifyToken` / `AppMerchantIdentity::verifyToken` | app-level endpoints (login, signup, feeds, attributes, `getMerchant`) |
| **User/Merchant token** | `Authorization: token <USER_TOKEN>` | `AppIdentity::verifyCustomer` / `AppMerchantIdentity::verifyMerchant` | per-customer / per-merchant endpoints (orders, profile, menu management) |

### 2.1 App key (Bearer)
A JWT that must be **registered in the DB** as an API key (`st_option`, `merchant_id = 0`) —
`AppIdentity::validateAPIKeys()` rejects any token not stored there — and signed with
`CRON_KEY` with `iss` = your domain. **Generate/obtain it in the back-office admin (API keys).**
It is the same key the customer app ships as `api_token`. Store it server-side in TqrPay.

### 2.2 User token (customer) — from login
`POST interface/userLogin` (with the Bearer app key) returns `details.user_token`, a
server-signed JWT. Send it back as `Authorization: token <user_token>` on customer endpoints.
You never build this JWT yourself.

### 2.3 Merchant token — from login
`POST interfacemerchant/Login` (with the Bearer app key) returns `details.user_token`, the
merchant JWT. Send it as `Authorization: token <merchant_token>` on authenticated merchant
endpoints.

### 2.4 Auth flow (TqrPay)
```
                 Bearer APP_KEY
  TqrPay ───────────────────────────▶ interface/userLogin  (or interfacemerchant/Login)
         ◀───────────── details.user_token
                 Authorization: token <user_token>
  TqrPay ───────────────────────────▶ interface/orderHistory, PlaceOrder, …
```

---

## 3. Customer API — `interface/*` (`InterfaceController`)

Base: `https://<host>/interface/<action>`

### App-level (Bearer app key)

#### `registerUser` — sign a customer up
Body:
```json
{
  "first_name": "Alex", "last_name": "Skafas",
  "email_address": "alex@example.com",
  "mobile_prefix": "44", "mobile_number": "6934410184",
  "password": "secret123", "cpassword": "secret123",
  "local_id": "", "recaptcha_response": "", "next_url": "", "redirect": ""
}
```
Required: `first_name`, `last_name`, `email_address`, `mobile_prefix`, `mobile_number`,
`password`, `cpassword`. `recaptcha_response` only if signup captcha is enabled. If email/phone
verification is on, the account is created `pending` and a code is sent (verify via
`verifyCodeSignup`).

#### `userLogin` — obtain the user token
Body: `{ "username": "alex@example.com", "password": "secret123", "local_id": "" }`
→ `details.user_token` (use as `Authorization: token …`), plus `details.user_data`,
`details.user_settings`.

#### `getMerchantInfo` — read a merchant + its menu (customer/public view)
**GET** with query string (send the Bearer app key):
```
GET /interface/getMerchantInfo?slug=<merchant-slug>&latitude=<lat>&longitude=<lng>&currency_code=<cur>
```
Params: `slug` (required, the merchant slug), optional `place_id`, `cart_uuid`, `currency_code`,
`latitude`, `longitude`, `state_id`, `city_id`, `area_id`, `postal_id`. Returns merchant info,
opening hours and menu. (`getMerchantFeed` lists/searches merchants; `getMerchantInfo` is the
single-merchant + menu read.)

### Customer-authenticated (`Authorization: token <user_token>`)

#### `getProfile` — no body. Returns first/last name, email, `mobile_prefix`, `mobile_number`, `avatar`, `custom_fields`.

#### `saveProfile`
```json
{
  "first_name": "Alex", "last_name": "Skafas",
  "email_address": "alex@example.com",
  "mobile_prefix": "44", "mobile_number": "6934410184",
  "code": "3112",
  "file_data": "", "image_type": "png", "filename": "", "upload_path": ""
}
```
`code` = the mobile verification code, **required only when** `email_address` or the phone
number changes. Avatar: either a base64 `file_data` (+`image_type`) OR a pre-uploaded
`filename`+`upload_path`.

#### `getAddresses` — no body. Returns the saved delivery addresses.

#### `saveClientAddress`
```json
{
  "data": {
    "address": { "address2": "", "country": "France", "country_code": "FR",
                 "postal_code": "75001", "city": "Paris" },
    "address_uuid": "",
    "latitude": "48.8566", "longitude": "2.3522",
    "place_id": "<maps place id>"
  },
  "location_name": "Home", "address_label": "Home",
  "address1": "10 Rue de Rivoli", "street_number": "10",
  "formatted_address": "10 Rue de Rivoli, 75001 Paris",
  "delivery_instructions": "Ring the bell", "delivery_options": "leave_at_door"
}
```
`address_uuid` empty = create; set it to update. `latitude`/`longitude`/`place_id` live inside
`data`.

#### `MyPayments` — optional `{ "exclude": "<provider_to_hide>" }`. Returns saved payment methods + `default_payment_uuid`.

#### `getwalletbalance` — no body. Returns `{ "total": "…" }` (digital-wallet balance).

#### `getNotification` — optional `{ "page": 1 }` (20 per page). Returns the paginated notifications.

#### `firebaseCustomToken` — no body. Returns `{ "token": "<firebase custom token>" }` (uid = client_uuid; valid 1h). Requires `FIREBASE_SA_JSON_PATH` configured server-side.

#### `aichat`
```json
{ "message": "Where is my order?", "context": "", "history": [] }
```
`message` required (≤2000 chars). `context` optional read-only context (≤4000). `history`
optional prior turns. Read-only assistant; requires `TFE_AI_API_KEY` server-side, else returns
a non-1 code.

#### `PlaceOrder` — place an order from a prepared cart
```json
{
  "cart_uuid": "<cart uuid>",
  "payment_uuid": "<saved payment uuid or gateway selection>",
  "address_uuid": "<delivery address uuid>",
  "currency_code": "XOF",
  "use_digital_wallet": 0,
  "payment_change": 0,
  "local_id": "",
  "return_url": "https://tqrpay.example/callback",
  "room_uuid": "", "table_uuid": "", "guest_number": 0
}
```
The order is built from an existing **cart** (`cart_uuid`) — create/populate the cart first via
the cart endpoints (`partnerapi/*` `addCartItems`/`getCart`, or the `interface` cart actions).
`return_url` is used by redirect-based gateways. `room_uuid`/`table_uuid`/`guest_number` are for
room-service / dine-in flows.

#### `orderHistory` — optional `{ "page": 1, "q": "", "order_tab": "active" }`. Paginated order list; `order_tab` groups statuses (e.g. `active`).

#### `orderdetails` — `{ "order_uuid": "<order uuid>", "payload": ["merchant_info","items","summary","total"] }`. `order_uuid` required; `payload` selects which sections to include (omit for all).

---

## 4. Merchant API — `interfacemerchant/*` (`InterfacemerchantController`)

Base: `https://<host>/interfacemerchant/<action>`

### App-level (Bearer app key) — registration & lookups

#### `getAttributes` — no body. Returns config for the signup/app (languages, currency/money
config, membership programs, services, country/phone defaults…). Call this first to populate
membership/service pickers.

#### `CreateAccountMerchant` — step 1: create the merchant (business)
```json
{
  "restaurant_name": "Chez Alex",
  "address": "10 Rue de Rivoli, Paris",
  "contact_email": "owner@chezalex.com",
  "membership_type": "2",
  "latitude": "48.8566", "lontitude": "2.3522",
  "phone": { "mobile_prefix": "33", "mobile_number": "612345678" },
  "services": ["delivery","pickup"],
  "currency": "EUR"
}
```
→ `details.merchant_uuid`. Note the field is **`lontitude`** (spelled that way in the API).
`membership_type` is a program `type_id` from `getAttributes`. `services` only applies to
membership programs that let the merchant pick services.

#### `CreateMerchantUser` — step 2: create the owner login for that merchant
```json
{
  "merchant_uuid": "<from CreateAccountMerchant>",
  "first_name": "Alex", "last_name": "Skafas",
  "contact_email": "owner@chezalex.com",
  "phone": { "mobile_prefix": "33", "mobile_number": "612345678" },
  "username": "owner@chezalex.com",
  "password": "secret123", "cpassword": "secret123"
}
```
→ `details.merchant_uuid` + `details.redirect` (`choose_plan` for membership 1, `getbacktoyou`
for membership 2).

#### `getPlan` — `{ "merchant_uuid": "<uuid>" }`. Returns subscription plans/details for the plan-selection step.

#### `getMerchant` — `{ "merchant_uuid": "<uuid>" }`. Returns the merchant record (lookup).

#### `ForgotPassword` — `{ "email_address": "owner@chezalex.com" }`. Triggers the reset email; returns `details.uuid`.

#### `Login` — obtain the merchant token
`{ "username": "owner@chezalex.com", "password": "secret123" }` → `details.user_token` (use as
`Authorization: token …`), plus `user_data`, `menu_access`, `app_settings`.

### Merchant-authenticated (`Authorization: token <merchant_token>`)

#### `UpdateProfile`
```json
{
  "first_name": "Alex", "last_name": "Skafas",
  "email_address": "owner@chezalex.com", "contact_number": "33612345678",
  "file_data": "", "image_type": "png", "filename": "", "upload_path": ""
}
```
Avatar: base64 `file_data`(+`image_type`) OR pre-uploaded `filename`+`upload_path`.

#### `geStoreMenu` — no body. Returns the merchant's `category` list (incl. an "Uncategorized" bucket) and `items`.

#### `addCategory`
```json
{
  "cat_id": 0,
  "category_name": "Starters", "category_description": "",
  "status": "publish", "dish": [],
  "featured_filename": "", "upload_path": "", "file_data": "", "image_type": "png"
}
```
`cat_id` = 0 to create, or an existing category id to update. Image: `file_data`(+`image_type`)
or `featured_filename`+`upload_path`.

#### `createItem`
```json
{
  "id": "",
  "item_name": "Margherita", "item_short_description": "Classic",
  "item_description": "Tomato, mozzarella, basil",
  "item_price": 8.50, "item_unit": "", "category_selected": "<cat id/uiid>",
  "item_featured": "0", "status": "publish",
  "featured_filename": "", "upload_path": "", "file_data": "", "image_type": "png",
  "translation_data": []
}
```
`id` = empty to create, or the item's `item_token` to update. `translation_data` is optional
multi-language name/description.

#### `getItem` — `{ "id": "<item_token>" }`. Returns the item (with category, price, addons, attributes).

> More menu management (addons, prices, availability, attributes, delete) exists in
> `InterfacemerchantController` following the same `Authorization: token` + JSON-body pattern —
> ask for the exact bodies when you wire those.

---

## 5. Security notes for integrators
- Keep the **app key** server-side only (it's a shared secret; combined with `*`-CORS it must
  not reach browsers).
- User/merchant tokens are per-account; a customer only ever sees their own data via their
  token, a merchant only their own store.
- The API never returns password hashes or raw credentials (unlike the ad-hoc `interfaceai`).
- Prefer creating an API key **per external integration** so it can be revoked independently.

## 6. Related
- Auth internals: `protected/components/AppIdentity.php` (customer), `AppMerchantIdentity.php`
  (merchant).
- Controllers: `protected/controllers/InterfaceController.php`,
  `protected/controllers/InterfacemerchantController.php`.
- Route/CSRF registration: [`docs/front_main.php.md`](front_main.php.md).
- Chat/AI config: [`docs/ai-gateway-and-firebase-token.md`](ai-gateway-and-firebase-token.md).
