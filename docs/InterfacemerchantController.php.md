# protected/controllers/InterfacemerchantController.php

Reference for [`protected/controllers/InterfacemerchantController.php`](../protected/controllers/InterfacemerchantController.php).
Owning contract: [`protected/controllers/AGENTS.md`](../protected/controllers/AGENTS.md).
External integration guide: [`external-api.md`](external-api.md).

## File purpose

Implements the merchant-facing JSON API under `interfacemerchant/<action>`. It covers owner
authentication, merchant signup, store profile, menu/category/item management, addons, item
prices, availability, orders, and merchant operations.

## Responsibilities and architecture

The controller extends `InterfacemerchantCommon`, which parses JSON request bodies, applies Yii
`accessControl` rules, initializes language/settings, and emits the standard `{code,msg,details}`
JSON response. Actions orchestrate Yii ActiveRecord models and domain components such as
`CMerchants`, `CMerchantMenu`, `CPlan`, and `CImageUploader`.

## Entry points and public actions

Routes use `https://<host>/interfacemerchant/<action>`. The actions relevant to external
integrations include:

- App key action group: `getAttributes`, `CreateAccountMerchant`, `CreateMerchantUser`,
  `getPlan`, `getMerchant`, and `ForgotPassword`.
- Credential login: `Login` validates the merchant username/password and returns a merchant
  `user_token`; note that `Login` is not included in the app-key action list in the current
  `InterfacemerchantCommon::accessRules()`.
- Merchant-token action group: `UpdateProfile`, `geStoreMenu`, category/item CRUD, price CRUD,
  addon CRUD/linking, and `saveAvailability`.

Exact sample requests and the distinction between app keys and merchant tokens are documented
in [`external-api.md`](external-api.md). Preserve legacy action spelling, including
`geStoreMenu`.

## Inputs and outputs

`beforeAction()` parses JSON POST into `$this->data`; form POST fields are also used by some
legacy actions. Signup and menu writes accept structured JSON fields; media can be supplied as
base64 data or as a previously uploaded filename/path pair. Responses use `{code,msg,details}`;
validation errors are returned in `msg`.

## Database interactions

Actions read and write merchant/login, menu category, item, price-size, addon category, addon
item, item-addon relationship, and availability data through `AR_*` models and components.
The application uses the configured `st_` table prefix. No database schema is defined here.

## Side effects

Signup creates merchant/login records; password-reset requests trigger email behavior; profile
and menu actions persist changes and image uploads. Treat create, update, and delete requests as
non-idempotent unless the specific action documents otherwise.

## Security considerations

- The API-key and merchant-token checks are action-list based, not global. Check
  `InterfacemerchantCommon::accessRules()` before adding routes or assuming an action is gated.
- `Login` is not in the current app-key list; enforce rate limiting and monitor credential
  abuse at the deployment layer.
- Merchant-token actions are scoped through `Yii::app()->merchant`; do not accept a merchant id
  from the request as authority.
- Never expose private media credentials or log tokens/passwords. Keep upload validation and
  image processing in the existing uploader.

## Error handling and performance

Actions catch exceptions and return translated messages through the JSON envelope. Menu list
and detail calls can touch multiple related tables; preserve existing eager-loading/caching
behavior when changing them. There is no general automated controller test suite.

## Known limitations

- This is a large legacy controller with many action naming conventions and inconsistent input
  parsing; verify each action instead of assuming a common DTO.
- `getMerchant` currently loads a merchant by `merchant_uuid` but does not assign the model to
  `details`; callers should not rely on it returning a merchant record. Use the customer
  `interface/getMerchantInfo` route to read a merchant menu. See [`external-api.md`](external-api.md).
- The `Login` action is not included in the app-key access-rule list, as noted above.

## Future improvements

- Extract menu/account operations into smaller services and define request schemas.
- Add integration tests for token scopes, merchant ownership, and menu CRUD.
- Decide and enforce a consistent app-key policy for every public integration action.

## Related files

- Base/access rules: the `InterfacemerchantCommon` base class is defined in this same PHP file;
  see [`controllers/AGENTS.md`](../protected/controllers/AGENTS.md).
- Customer API: [`InterfaceController.php.md`](InterfaceController.php.md).
- Authentication: `protected/components/AppMerchantIdentity.php`.
- Route and CSRF config: [`front_main.php.md`](front_main.php.md).
- External requests: [`external-api.md`](external-api.md).
