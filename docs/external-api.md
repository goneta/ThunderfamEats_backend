# External API — `interface/*` (customer) and `interfacemerchant/*` (merchant)

Reference for integrating an external application (e.g. **TqrPay**) with the ThunderfamEats
backend. Owning contracts: [`protected/controllers/AGENTS.md`](../protected/controllers/AGENTS.md),
[`protected/components/AGENTS.md`](../protected/components/AGENTS.md).

> These are the **supported, version-controlled** API surfaces. The ad-hoc `interfaceai/*`
> endpoints (getClient/getMerchants…) seen on some deployments are **not in this repository**
> and are not covered here; prefer the endpoints below.

---

## 1. Conventions

- **Transport:** HTTPS. Use `POST` for mutations. Actions that read `$this->data` accept
  `Content-Type: application/json`. Several legacy actions call `Yii::app()->input->post()` or
  `request->getPost()` directly and read PHP form fields instead; those endpoints are marked
  **FORM POST** and must use `application/x-www-form-urlencoded` (or multipart form data).
  Read endpoints may accept GET query parameters, as noted per endpoint. Sending JSON to a
  form-only action leaves its `$_POST` fields empty.
- Example **FORM POST** (replace all placeholders; keep the merchant token server-side):
  ```sh
  curl --location 'https://<host>/interfacemerchant/getItem' \
    --header 'Authorization: token <MERCHANT_TOKEN>' \
    --header 'Content-Type: application/x-www-form-urlencoded' \
    --data-urlencode 'id=<ITEM_TOKEN>'
  ```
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
| **App key** | `Authorization: Bearer <APP_KEY>` | `AppIdentity::verifyToken` / `AppMerchantIdentity::verifyToken` | actions specifically listed in the controller app-key rules (signup, feeds, attributes, merchant lookup) |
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
`POST interfacemerchant/Login` with the merchant username and password returns
`details.user_token`, the merchant JWT. The current merchant access rules do not include the
`Login` action in the app-key list. Send the returned token as
`Authorization: token <merchant_token>` on authenticated merchant endpoints.

### 2.4 Auth flow (TqrPay)
```
                 Bearer APP_KEY
  TqrPay ───────────────────────────▶ interface/userLogin  (or interfacemerchant/Login)
         ◀───────────── details.user_token
                 Authorization: token <user_token>
  TqrPay ───────────────────────────▶ interface/orderHistory, PlaceOrder, …
```

### 2.5 Route-level authentication in this repository

The `accessControl` rules are action lists, not a blanket check for every action. In the current
code, the customer profile, saved-address/payment, notifications, wallet-balance, AI/Firebase,
`PlaceOrder`, and order-history/detail actions require a customer token. `registerUser`,
`userLogin`, `getMerchantFeed`, and `getAttributes` are in the customer app-key list.

`getMerchantInfo`, `addCartItems`, `getCart`, `updateCartItems`, `removeCartItem`, and
`clearCart` are not in those customer access-rule lists; `getCartCheckout` is in the
customer-token list. On the merchant side, signup/lookups (`getAttributes`, `ForgotPassword`,
`CreateAccountMerchant`, `getMerchant`, `CreateMerchantUser`, `getPlan`) are in the app-key list;
profile/menu actions are in the merchant-token list. `Login` is not in the merchant app-key
list, though it validates the supplied merchant credentials.

Do not assume an app key is checked for actions omitted from the lists. These are observations
of the current rules, not a recommendation to expose unauthenticated routes. Review and tighten
route access on the server if every integration request must require an app key.

---

## 3. Customer API — `interface/*` (`InterfaceController`)

Base: `https://<host>/interface/<action>`

### Signup, login, and merchant reads

#### `registerUser` — sign a customer up (Bearer app key required by current access rules)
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

#### `userLogin` — obtain the user token (JSON POST; Bearer app key required by current access rules)
Body: `{ "username": "alex@example.com", "password": "secret123", "local_id": "" }`
→ `details.user_token` (use as `Authorization: token …`), plus `details.user_data`,
`details.user_settings`.

#### `getMerchantInfo` — read a merchant + its menu (public view; not access-rule protected)
**GET** with query string:
```
GET /interface/getMerchantInfo?slug=<merchant-slug>&latitude=<lat>&longitude=<lng>&currency_code=<cur>
```
Params: `slug` (required, the merchant slug), optional `place_id`, `cart_uuid`, `currency_code`,
`latitude`, `longitude`, `state_id`, `city_id`, `area_id`, `postal_id`. Returns merchant info,
opening hours and menu. This action is not in the current `InterfaceCommon::accessRules()`
app-key or customer-token lists. (`getMerchantFeed` lists/searches merchants; `getMerchantInfo`
is the single-merchant + menu read.)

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

#### `MyPayments` — optional **FORM POST** field `exclude=<provider_to_hide>`. Returns saved payment methods + `default_payment_uuid`.

The action reads `exclude` through Yii's POST form accessor; omit it unless you need to hide a
provider, or send it as a form field rather than assuming it is read from the decoded JSON body.

#### `getwalletbalance` — no body. Returns `{ "total": "…" }` (digital-wallet balance).

#### `getNotification` — optional `page` query parameter or **FORM POST** field (20 per page). Example: `GET /interface/getNotification?page=1`.

#### `firebaseCustomToken` — no body. Returns `{ "token": "<firebase custom token>" }` (uid = client_uuid; valid 1h). Requires `FIREBASE_SA_JSON_PATH` configured server-side.

#### `aichat`
```json
{ "message": "Where is my order?", "context": "", "history": [] }
```
`message` required (≤2000 chars). `context` optional read-only context (≤4000). `history`
optional prior turns. Read-only assistant; requires `TFE_AI_API_KEY` server-side, else returns
a non-1 code.

### Cart flow (build a cart → checkout → PlaceOrder)

The order is created from a **cart** identified by a `cart_uuid`. Typical end-to-end flow:

1. `getMerchantInfo` (read the merchant + menu; get item tokens, sizes, addon subcats).
2. `addCartItems` (repeat per item) → returns/echoes the `cart_uuid` to reuse.
3. `getCart` / `getCartCheckout` (review totals; optionally with a delivery address).
4. `updateCartItems` / `removeCartItem` / `clearCart` as needed.
5. `PlaceOrder` with the `cart_uuid`.

In the current customer access rules, `getCartCheckout` and `PlaceOrder` require a customer
token. The cart-add, direct-cart-read, update, remove, and clear actions are not listed in those
rules, so they do not receive the same route-level customer-token check.

#### `addCartItems` — add (or edit) one line item
```json
{
  "slug": "<merchant slug or id>",
  "cart_uuid": "",
  "transaction_type": "delivery",
  "item_token": "<item token>",
  "cat_id": 0,
  "item_size_id": 0,
  "item_qty": 2,
  "special_instructions": "No onions",
  "if_sold_out": "",
  "inline_qty": 0,
  "cart_row": "",
  "item_addons": [
    {
      "multi_option": "one",
      "subcat_id": 12,
      "sub_items_checked": 34,
      "sub_items": []
    },
    {
      "multi_option": "many",
      "subcat_id": 15,
      "sub_items": [
        { "sub_item_id": 51, "qty": 1, "checked": 1 },
        { "sub_item_id": 52, "qty": 2, "checked": 1 }
      ]
    }
  ]
}
```
- `slug` (required): merchant slug or numeric id. `cart_uuid` empty = start a new cart; reuse the
  returned value for subsequent adds. Adding an item from a **different merchant** clears the cart.
- `item_token` (required), `item_qty` (required), `item_size_id` (0 if the item has a single price).
- `cart_row` = pass an existing row id to **edit** that line (it's removed and re-added).
- `item_addons[]`: for a single-choice group use `multi_option: "one"` + `sub_items_checked`
  (the chosen `sub_item_id`); for multi-choice use `multi_option: "many"` + `sub_items[]` with
  `checked: 1` entries. `subcat_id` is the addon category id (from `getMerchantInfo`).

#### `getCart` / `getCartCheckout` — review the cart / checkout totals
```json
{
  "cart_uuid": "<cart uuid>",
  "slug": "<merchant slug>",
  "place_id": "<maps place id / local_id>",
  "currency_code": "XOF",
  "latitude": null, "longitude": null,
  "place_data": { "address_uuid": "<delivery address uuid>" },
  "payload": ["items","merchant_info","service_fee","delivery_fee","packaging","tax","tips","checkout","discount","summary","total"]
}
```
`cart_uuid` required. Provide `place_id`/`place_data.address_uuid` (or `latitude`/`longitude`) to
compute delivery fee/distance for the chosen address. `payload` selects which sections to return
(omit for all); supported sections also include `distance_local_new`, `card_fee`, `points`, and
`points_discount`. `getCartCheckout` delegates to `getCart`.

#### `updateCartItems` — change a line quantity (**FORM POST**)
Fields: `cart_uuid=<cart uuid>`, `cart_row=<row id>`, `item_qty=3`.

#### `removeCartItem` — remove a line (**FORM POST**)
Fields: `cart_uuid=<cart uuid>`, `row=<row id>` (clears the cart if it becomes empty).

#### `clearCart` — empty the cart (**FORM POST**)
Field: `cart_uuid=<cart uuid>`.

#### `PlaceOrder` — place an order from a prepared cart
```json
{
  "cart_uuid": "<cart uuid>",
  "payment_uuid": "",
  "payment_method": "cod",
  "payment_method_merchant_id": 0,
  "address_uuid": "<delivery address uuid>",
  "currency_code": "XOF",
  "use_digital_wallet": 0,
  "payment_change": 0,
  "include_utensils": 0,
  "local_id": "",
  "return_url": "https://tqrpay.example/callback",
  "room_uuid": "", "table_uuid": "", "guest_number": 0
}
```
The order is built from the existing **cart** (`cart_uuid`) created via the cart flow above.
`return_url` is used by redirect-based gateways. `room_uuid`/`table_uuid`/`guest_number` are for
room-service / dine-in flows. Use either a saved `payment_uuid` (then omit or leave
`payment_method` empty) or use the controller's limited direct-selection fallback with
`payment_method` plus `payment_method_merchant_id` (`cod`, `razorpay`, `bank`, or `paypal`).
`include_utensils` is an optional 0/1 flag.

#### `orderHistory` — optional **FORM POST** fields `page=1`, `q=`, `order_tab=active`. Paginated order list; `order_tab` groups statuses (e.g. `active`).

#### `orderdetails` — `{ "order_uuid": "<order uuid>", "payload": ["merchant_info","items","summary","total"] }`. `order_uuid` required; `payload` selects which sections to include (omit for all).

---

## 4. Merchant API — `interfacemerchant/*` (`InterfacemerchantController`)

Base: `https://<host>/interfacemerchant/<action>`

### Signup and merchant lookup actions (Bearer app key where current access rules require it)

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

#### `getPlan` — **FORM POST** field `merchant_uuid=<uuid>`. Returns subscription plans/details for the plan-selection step.

#### `getMerchant` — **FORM POST** field `merchant_uuid=<uuid>`

Returns a limited merchant identity object in `details.merchant`: `merchant_uuid`,
`restaurant_name`, `restaurant_slug`, `merchant_type`, and `status`. The action deliberately
does not serialize the full ActiveRecord because that includes internal account/configuration
fields. Use the customer `interface/getMerchantInfo?slug=...` action to read the public merchant
profile and menu.

```json
{
  "merchant_uuid": "<merchant uuid>"
}
```

#### `ForgotPassword` — **FORM POST** field `email_address=owner@chezalex.com`. Triggers the reset email; returns `details.uuid`.

#### `Login` — obtain the merchant token (**FORM POST**; no app-key access rule)
Fields: `username=owner@chezalex.com`, `password=<password>` → `details.user_token` (use as
`Authorization: token …`), plus `user_data`, `menu_access`, `app_settings`.

The current merchant access rules do not put `Login` in the Bearer app-key action list; the
action authenticates the supplied merchant credentials. Keep credentials private and apply
server-side rate limiting to this route.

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

#### `getItem` — **FORM POST** field `id=<item_token>`. Returns the item (with category, price, addons, attributes).

#### `deleteItem` — **FORM POST** field `id=<item_token>`. Deletes the item.

**Categories**

#### `getCategoryList` — no body. Returns categories + `unit` (sizes) + `item_featured` options (helpers for the item form).

#### `getCategory` — **FORM POST** field `cat_id=<id>`. Returns one category (incl. selected dishes + translations).

#### `deleteCategory` — **FORM POST** field `cat_id=<id>` (the action also accepts `id=<id>`). Deletes the category.

**Item prices / sizes** (`AR_item_relationship_size`)

#### `getPriceAttributes` — no body. Returns `unit` (size list) + `discount_type` options for the price form.

#### `getPriceList` — **FORM POST** field `id=<item_token>`. Returns the item's price rows.

#### `getPrice` — **FORM POST** field `item_size_id=<id>`. Returns one price row.

#### `createItemPrice` — create/update a price/size row
```json
{
  "item_uuid": "<item_token>",
  "item_size_id": 0,
  "size_id": 0,
  "price": 8.50,
  "cost_price": 5.00,
  "discount": 0,
  "discount_type": "",
  "sku": "",
  "discount_start": "",
  "discount_end": ""
}
```
`item_size_id` = 0 to create, or the row id to update. `size_id` links a size from
`getPriceAttributes` (0 for a single/default price). `discount_type` from `getPriceAttributes`.

#### `deletePrice` — **FORM POST** fields `item_uuid=<item_token>`, `item_size_id=<id>`. Deletes a price row.

**Addon (option) categories** (`AR_subcategory`)

#### `getAddonCategoryList` — no body. Returns all addon categories.

#### `getAddonCategory` — **FORM POST** field `subcat_id=<id>`. Returns one addon category (+ translations).

#### `addAddonCategory` — create/update an addon category
```json
{
  "subcat_id": 0,
  "subcategory_name": "Extras",
  "subcategory_description": "",
  "status": "publish",
  "featured_filename": "", "upload_path": "", "file_data": "", "image_type": "png",
  "translation_data": []
}
```
`subcat_id` = 0 to create, or the id to update.

#### `deleteAddonCategory` — **FORM POST** field `subcat_id=<id>`.

**Addon (option) items** (`AR_subcategory_item`)

#### `addAddonItem` — create/update an addon item
```json
{
  "id": 0,
  "name": "Extra cheese",
  "description": "",
  "price": 1.50,
  "status": "publish",
  "category": [12, 15],
  "featured_filename": "", "upload_path": "", "file_data": "", "image_type": "png",
  "translation_data": []
}
```
`id` = 0 to create, or the `sub_item_id` to update. `category` = addon-category ids this option
belongs to.

#### `getAddonItem` — **FORM POST** field `id=<sub_item_id>`. Returns one addon item (+ its categories, translations).

#### `deleteAddonItem` — **FORM POST** field `id=<sub_item_id>`.

#### `setAddonItemAvailable` — **FORM POST** fields `id=<sub_item_id>`, `active=true` (`true`→publish, else pending).

**Attaching addon groups to an item** (`AR_item_addon`)

#### `getAddonlist` — **FORM POST** field `id=<item_token>`. Returns the addon groups attached to an item.

#### `itemAddonCreate` — attach/update an addon group on an item
```json
{
  "item_uuid": "<item_token>",
  "id": 0,
  "item_size_id": 0,
  "subcat_id": 12,
  "multi_option": "one",
  "multi_option_value": 1,
  "multi_option_value_selection": "",
  "require_addon": 1,
  "pre_selected": ""
}
```
`id` = 0 to create the link, or the `AR_item_addon` id to update. `subcat_id` = the addon
category to attach. `multi_option` = `one` (single choice) or `many` (multi). `require_addon`
= 1 if the group is mandatory.

#### `getItemAddon` — `{ "item_uuid": "<item_token>", "id": <item_addon id> }`. Returns one attached addon group's config.

#### `deleteItemAddon` — **FORM POST** field `id=<item_addon id>`. Detaches an addon group from the item.

**Item availability** (`AR_item_attributes`)

#### `saveAvailability` — set an item's availability schedule
```json
{
  "item_uuid": "<item_token>",
  "available": 1,
  "not_for_sale": 0,
  "available_at_specific": 1,
  "available_days": [
    { "value": "monday", "checked": 1, "start": "09:00", "end": "22:00" },
    { "value": "tuesday", "checked": 0, "start": "", "end": "" }
  ]
}
```
`available` (0/1) overall, `not_for_sale` (0/1), `available_at_specific` (0/1) to use the
per-day schedule in `available_days[]` (`value` = day, `checked` = open that day, `start`/`end`
times).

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
