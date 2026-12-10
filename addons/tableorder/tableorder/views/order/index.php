<style>
    /* overrides the fixed inline top of the shared category bar so it sits right under the header */
    #universal-order-app #categoryNav { top: var(--universal-header-h, 96px) !important; }
</style>
<div id="universal-order-app" v-cloak class="app-shell mx-auto relative min-h-screen bg-ink-50 shadow-2xl max-w-[480px]">
    <?php $this->renderPartial("header"); ?>


    <!-- ============ LOADING ============ -->
    <section v-if="stage=='loading'" class="px-4 pt-16 flex items-center justify-center">
        <div class="h-6 w-6 border-3 border-slate-200 border-t-ember-500 rounded-full animate-spin"></div>
    </section>


    <!-- ============ SERVICE SELECTION ============ -->
    <section v-if="stage=='select'" class="px-4 pb-6" style="padding-top: 28px; padding-bottom: calc(1.5rem + env(safe-area-inset-bottom));">
        <h1 class="font-display font-bold text-ink-950" style="font-size: 30px; line-height: 1.15; margin: 0 0 8px;">
            <?php echo qt("How would you like to order?") ?>
        </h1>
        <p class="text-ink-600" style="font-size: 14.5px; margin: 0 0 22px;">
            <?php echo qt("Choose an option to see the menu.") ?>
        </p>

        <!-- one large card per service: picture panel (tinted with the service colour), name, description, feature chips -->
        <div class="flex flex-col" style="gap: 16px;">
            <button v-for="service in services" :key="service.code" type="button"
                @click="selectService(service.code)"
                :disabled="!!pending_service"
                :aria-busy="pending_service == service.code"
                class="w-full flex items-stretch text-left bg-white overflow-hidden shadow-card active:scale-[.98] transition border-2"
                style="border-radius: 24px; min-height: 150px; padding: 6px; gap: 14px;"
                :class="{
                  'border-white' : service.code != selected_service,
                  'border-ember-500' : service.code == selected_service,
                  'opacity-50' : pending_service && pending_service != service.code
                }">
                <div class="shrink-0 flex items-center justify-center overflow-hidden"
                    :style="{ width: '38%', borderRadius: '20px', background: service.color ? service.color + '33' : '#fdf0e0' }">
                    <img v-if="service.image" :src="service.image" :alt="service.name" class="object-contain" style="width: 84%; height: 84%;" />
                    <i v-else-if="service.profile == 'address'" data-lucide="truck" class="w-8 h-8 text-ember-600"></i>
                    <i v-else data-lucide="shopping-bag" class="w-8 h-8 text-ember-600"></i>
                </div>

                <div class="flex-1 min-w-0 flex flex-col justify-between" style="padding: 10px 6px 8px 0;">
                    <div class="flex items-start justify-between" style="gap: 8px;">
                        <div class="min-w-0">
                            <div class="font-display font-bold text-ink-950" style="font-size: 21px; line-height: 1.15;">{{ service.name }}</div>
                            <p class="text-ink-600" style="font-size: 12.5px; line-height: 1.4; margin: 6px 0 0;">{{ service.description }}</p>
                        </div>
                        <!-- v-show on wrappers: lucide swaps the <i> for an <svg>, so it must never be added / removed by Vue -->
                        <span class="shrink-0 flex items-center justify-center bg-ember-50 text-ember-600" style="width: 36px; height: 36px; border-radius: 9999px;">
                            <span v-show="pending_service == service.code" class="h-5 w-5 border-3 border-slate-200 border-t-ember-500 rounded-full animate-spin"></span>
                            <span v-show="pending_service != service.code" class="flex items-center"><i data-lucide="chevron-right" class="w-4 h-4"></i></span>
                        </span>
                    </div>

                    <div v-if="service.features && service.features.length" class="flex flex-wrap" style="gap: 8px 12px; margin-top: 10px;">
                        <span v-for="feature in service.features" :key="feature.text" class="flex items-center text-ink-600" style="gap: 6px; font-size: 11px;">
                            <span class="shrink-0 flex items-center justify-center bg-ember-50 text-ember-600" style="width: 24px; height: 24px; border-radius: 9999px;"><i :data-lucide="feature.icon" class="w-3 h-3"></i></span>
                            {{ feature.text }}
                        </span>
                    </div>
                </div>
            </button>
        </div>
    </section>


    <template v-if="stage=='menu'">

        <!-- ============ HERO ============ -->
        <section class="relative px-4 pt-4 pb-4 bg-gradient-to-br from-turmeric-100 via-ember-50 to-ink-50 text-ink-950 rounded-3xl mx-3 mt-2 border border-ember-100/70">
            <h1 class="font-display text-[26px] leading-[1.15] font-semibold text-ink-950">
                <?php echo qt("What are you") ?>
                <br />
                <?php echo qt("craving today?") ?>
            </h1>
            <p class="text-[12.5px] text-ink-600 mt-2 max-w-[85%]">
                <?php echo qt("Browse the menu, order what you love, and enjoy your meal. Your order goes straight to the kitchen - no app, no waiting.") ?>
            </p>

            <button @click="openSearch=true" class="w-full mt-4 flex items-center gap-2 bg-white rounded-2xl px-3.5 py-2.5 shadow-card border border-ink-100 text-left">
                <i data-lucide="search" class="w-3.5 h-3.5"></i>
                <span class="flex-1 text-[13px] text-ink-400">
                    <?php echo qt("Search dishes and drinks...") ?>
                </span>
            </button>
        </section>


        <!-- ============ CATEGORY CHIPS ============ -->
        <categorytabs ref="categorytabs"
            :loading="menuLoading"
            :data="categories"
            :cat_id="selectedCatId"
            @onselect-category="onselectCategory">
        </categorytabs>


        <!-- ============ RECOMMENDED ITEMS ============ -->
        <recommended-items ref="recommended_items"
            :loading="menuLoading"
            :data="recomendedItems"
            :canorder="true"
            @on-clickitem="onClickitem">
        </recommended-items>


        <!-- ============ MENU ITEMS ============ -->
        <menu-items ref="menu_items"
            :data="categories"
            :canorder="true"
            @on-clickitem="onClickitem">
        </menu-items>


        <!-- ============ ITEM DETAILS ============ -->
        <bottom-sheet
            :is-open="showItemModal"
            :has-body="false"
            @close="closeItemSheet">
            <item-details
                ref="item_details"
                :api="api_url"
                :merchant_id="merchant?.merchant_id"
                :cart_uuid="cart_uuid"
                @close="closeItemSheet"
                @show-toast="showToast"
                @after-addtocart="afterAddtoCart"></item-details>
        </bottom-sheet>


        <!-- ============ CART BAR ============ -->
        <div class="fixed z-40 left-0 right-0 bottom-0 mx-auto px-3 pb-3 flex flex-col gap-2 max-w-[480px]">
            <div v-show="update_cart" class="flex items-center justify-center">
                <div class="h-6 w-6 border-3 border-slate-200 border-t-ember-500 rounded-full animate-spin"></div>
            </div>
            <button v-show="showScrollTop" type="button" @click="scrollToTop" aria-label="<?php echo qt("Back to top") ?>"
                class="flex items-center justify-center rounded-full bg-ember-500 text-white shadow-pop active:scale-95 transition"
                style="width: 44px; height: 44px; align-self: flex-end;">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5"/><path d="m5 12 7-7 7 7"/></svg>
            </button>
            <cart v-show="hasCartItems"
                :loading="update_cart"
                :count="CartItemsCount"
                :total="CartItemsTotal"
                @show-cart="showCartDetails=true"></cart>
        </div>


        <!-- ============ CART DETAILS (checkout is a later phase) ============ -->
        <bottom-sheet
            :is-open="showCartDetails"
            :has-body="false"
            @close="showCartDetails = false">
            <cart-details
                :cart_data="cart_data"
                :cart_uuid="cart_uuid"
                :api="api_url"
                :loading="update_cart"
                :checkout_disabled="true"
                :proceed_checkout="true"
                :clear_cart="true"
                :edit_items="true"
                @clear-cart="clearCart"
                @edit-item="editCartItem"
                @close="showCartDetails = false"
                @show-toast="showToast"
                @load-cart="loadCart"
                @proceed-checkout="proceedCheckout">
            </cart-details>
        </bottom-sheet>


        <!-- ============ CHECKOUT STEP: CUSTOMER INFORMATION ============ -->
        <bottom-sheet
            :is-open="showCustomerInfo"
            :has-body="false"
            @close="closeCustomerInfo">
            <universal-customer-info
                :api="api_url"
                :cart_uuid="cart_uuid"
                :config="customer_info"
                :phone="phone"
                :initial="saved_customer"
                :labels="<?php echo CommonUtility::safeJsonEncode([
                            'name_required' => t("Please enter your name"),
                            'name_long' => t("Name is too long"),
                            'mobile_required' => t("Please enter your mobile number"),
                            'prefix_required' => t("Please choose the country code"),
                            'mobile_invalid' => t("Please enter a valid mobile number"),
                            'email_required' => t("Please enter your email address"),
                            'email_invalid' => t("Please enter a valid email address"),
                        ]) ?>"
                @back="backFromCustomer"
                @close="closeCustomerInfo"
                @saved="afterCustomerSaved"></universal-customer-info>
        </bottom-sheet>


        <!-- ============ CHECKOUT STEP: PAYMENT (Pay Now / Pay Later) ============ -->
        <bottom-sheet
            :is-open="showPayment"
            :has-body="false"
            @close="showPayment = false">
            <universal-payment
                :api="api_url"
                :cart_uuid="cart_uuid"
                :service="serviceForPayment"
                :total="CartItemsTotal"
                :total_raw="cartTotalRaw"
                :wallet="walletUsable ? account_profile?.wallet : null"
                :user_token="userToken"
                :labels="<?php echo CommonUtility::safeJsonEncode([
                            'wallet_short' => t("Your wallet balance is not enough for this order."),
                            'timing_required' => t("Please choose when you would like to pay"),
                            'method_required' => t("Please choose how you would like to pay"),
                            'no_method' => t("No payment method is available right now. Please ask a staff member for help."),
                        ]) ?>"
                @back="backFromPayment"
                @close="showPayment = false"
                @saved="afterPaymentSaved"></universal-payment>
        </bottom-sheet>


        <!-- ============ CHECKOUT STEP: PLACE ORDER ============ -->
        <bottom-sheet
            :is-open="showPlaceOrder"
            :has-body="false"
            @close="closePlaceOrder">
            <universal-place-order
                :api="api_url"
                :cart_uuid="cart_uuid"
                :cart_data="cart_data"
                :service="selectedServiceData"
                :services="services"
                :customer="customer_details"
                :can_edit_customer="asksCustomerInfo()"
                :payment="payment_choice"
                :user_token="userToken"
                @adjusted="loadCart"
                @edit-customer="editCustomer"
                @change-service="changeServiceFromReview"
                @back="backFromPlaceOrder"
                @close="closePlaceOrder"
                @placed="afterOrderPlaced"
                @done="closePlaceOrder"></universal-place-order>
        </bottom-sheet>


        <!-- ============ SEARCH FOOD ============ -->
        <search-food
            v-show="openSearch"
            :is-open="openSearch"
            :data="categories"
            :api="api_url"
            :canorder="true"
            @on-clickitem="onClickitem"
            @close="openSearch = false"
            @show-toast="showToast">
        </search-food>

    </template>


    <!-- ============ LANGUAGE SHEET ============ -->
    <bottom-sheet
        :is-open="showLangModal"
        title="<?php echo qt("Choose language") ?>"
        @close="showLangModal = false">
        <div class="space-y-2">
            <a v-for="lang_items in language_data?.data" :key="lang_items.code"
                :href="`${entry_url}?language=${lang_items.code}`"
                class="lang-option w-full flex items-center justify-between rounded-xl border-2 px-4 py-3"
                :class="{
              'border-ink-100' : lang_items.code!=language,
              'border-ember-500 bg-ember-50' : lang_items.code==language
            }">
                <div class="text-left">
                    <div class="text-[13.5px] font-medium">{{lang_items.title}}</div>
                    <div class="text-[11px] text-slate-500">{{lang_items.description}}</div>
                </div>
                <i v-show="lang_items.code==language" data-lucide="check" class="w-3.5 h-3.5 text-ember-600"></i>
            </a>
        </div>
    </bottom-sheet>

    <!-- ============ OPTIONAL ACCOUNT: login / sign up and the account panels (the table page's components) ============ -->
    <bottom-sheet :is-open="showLoginPanel" :has-body="false" @close="showLoginPanel = false">
        <login-modal
            :api="api_url"
            :customer_token="''"
            :settings="settings"
            @close="showLoginPanel = false"
            @after-login="afterLogin"
            @show-toast="showToast"></login-modal>
    </bottom-sheet>

    <bottom-sheet :is-open="showUserPanel" :has-body="false" @close="showUserPanel = false">
        <?php echo $this->renderPartial('/components/user-menu') ?>
    </bottom-sheet>

    <bottom-sheet :is-open="userProfilePanel" :has-body="false" @close="userProfilePanel = false">
        <profile
            :api="api_url"
            :user_token="userToken"
            :current_user="currentUser"
            :phone_prefix="phone_prefix"
            @close="userProfilePanel = false"
            @show-toast="showToast"
            @after-profilesaved="afterProfilesaved"
            @back="userProfilePanel=false; showUserPanel=true;"></profile>
    </bottom-sheet>

    <bottom-sheet :is-open="userOrdersPanel" :has-body="false" @close="userOrdersPanel = false">
        <user-orders
            :api="api_url"
            :user_token="userToken"
            :cart_uuid="cart_uuid"
            :transaction_type="transaction_type"
            @after-reorder="afterReorder"
            @show-toast="showToast"
            @close="userOrdersPanel = false"
            @back="userOrdersPanel=false; showUserPanel=true;"></user-orders>
    </bottom-sheet>

    <bottom-sheet :is-open="userWalletPanel" :has-body="false" @close="userWalletPanel = false">
        <user-wallet
            :api="api_url"
            :user_token="userToken"
            @show-toast="showToast"
            @close="userWalletPanel = false"
            @back="userWalletPanel=false; showUserPanel=true;"></user-wallet>
    </bottom-sheet>

    <bottom-sheet :is-open="userPointsPanel" :has-body="false" @close="userPointsPanel = false">
        <user-points
            :api="api_url"
            :user_token="userToken"
            @show-toast="showToast"
            @close="userPointsPanel = false"
            @back="userPointsPanel=false; showUserPanel=true;"></user-points>
    </bottom-sheet>

    <bottom-sheet :is-open="userCouponsPanel" :has-body="false" @close="userCouponsPanel = false">
        <user-coupons
            :api="api_url"
            :user_token="userToken"
            @show-toast="showToast"
            @close="userCouponsPanel = false"
            @back="userCouponsPanel=false; showUserPanel=true;"></user-coupons>
    </bottom-sheet>

    <bottom-sheet :is-open="userFavoritePanel" :has-body="false" @close="userFavoritePanel = false">
        <user-favorites
            :api="api_url"
            :user_token="userToken"
            @show-toast="showToast"
            @close="userFavoritePanel = false"
            @back="userFavoritePanel=false; showUserPanel=true;"
            @on-clickitem="onClickitem"></user-favorites>
    </bottom-sheet>

    <bottom-sheet :is-open="userNotificationsPanel" :has-body="false" @close="userNotificationsPanel = false">
        <user-notifications
            :api="api_url"
            :user_token="userToken"
            @show-toast="showToast"
            @close="userNotificationsPanel = false"
            @back="userNotificationsPanel=false; showUserPanel=true;"></user-notifications>
    </bottom-sheet>

    <notification-alert ref="ref_alert"></notification-alert>

</div>
<!-- universal order -->


<script type="text/x-template" id="xtemplate_categorytabs">
    <?php echo $this->renderPartial('/components/categorytabs') ?>
</script>

<script type="text/x-template" id="xtemplate_recommended_items">
    <?php echo $this->renderPartial('/components/recommended-items') ?>
</script>

<script type="text/x-template" id="xtemplate_menu_items">
    <?php echo $this->renderPartial('/components/menu-items') ?>
</script>

<script type="text/x-template" id="xtemplate_search_food">
    <?php echo $this->renderPartial('/components/search-food') ?>
</script>

<script type="text/x-template" id="xtemplate_item_details">
    <?php echo $this->renderPartial('/components/item-details') ?>

    <loader ref="ref_loading"
        :label="<?php echo CommonUtility::safeJsonEncode([
                    'title' => t("Processing..."),
                    'subtitle' => t("Please hang tight while we process your request.")
                ]) ?>">
    </loader>
</script>

<script type="text/x-template" id="xtemplate_cart">
    <?php echo $this->renderPartial('/components/cart') ?>
</script>

<script type="text/x-template" id="xtemplate_universal_customer_info">
    <?php echo $this->renderPartial('/components/universal-customer-info') ?>
</script>

<script type="text/x-template" id="xtemplate_universal_payment">
    <?php echo $this->renderPartial('/components/universal-payment') ?>
</script>

<script type="text/x-template" id="xtemplate_universal_adjustments">
    <?php echo $this->renderPartial('/components/universal-adjustments') ?>
</script>

<script type="text/x-template" id="xtemplate_universal_place_order">
    <?php echo $this->renderPartial('/components/universal-place-order') ?>
</script>

<script type="text/x-template" id="xtemplate_login_modal">
    <?php echo $this->renderPartial('/components/login-modal') ?>
</script>

<script type="text/x-template" id="xtemplate_profile">
    <?php echo $this->renderPartial('/components/profile') ?>
</script>

<script type="text/x-template" id="xtemplate_user_orders">
    <?php echo $this->renderPartial('/components/user-orders') ?>
    <loader ref="ref_loading"
        :label="<?php echo CommonUtility::safeJsonEncode([
                    'title' => t("Processing..."),
                    'subtitle' => t("Please hang tight while we process your request.")
                ]) ?>">
    </loader>

    <!-- "View Receipt" of an order, as on the table page -->
    <bottom-sheet
        :is-open="showReceipt"
        :has-body="false"
        :data="data"
        bg_color="bg-ink-100/95"
        @close="showReceipt = false">
        <receipt
            :data="order_data"
            @close="showReceipt = false"></receipt>
    </bottom-sheet>
</script>

<script type="text/x-template" id="xtemplate_receipt">
    <?php echo $this->renderPartial('/components/receipt') ?>
</script>

<script type="text/x-template" id="xtemplate_user_wallet">
    <?php echo $this->renderPartial('/components/user-wallet') ?>
</script>

<script type="text/x-template" id="xtemplate_user_points">
    <?php echo $this->renderPartial('/components/user-points') ?>
</script>

<script type="text/x-template" id="xtemplate_user_coupons">
    <?php echo $this->renderPartial('/components/user-coupons') ?>
</script>

<script type="text/x-template" id="xtemplate_user_favorites">
    <?php echo $this->renderPartial('/components/user-favorites') ?>
</script>

<script type="text/x-template" id="xtemplate_user_notifications">
    <?php echo $this->renderPartial('/components/user-notifications') ?>
</script>

<script type="text/x-template" id="xtemplate_cart_details">
    <?php echo $this->renderPartial('/components/cart_details') ?>

    <loader ref="ref_loading"
        :label="<?php echo CommonUtility::safeJsonEncode([
                    'title' => t("Processing..."),
                    'subtitle' => t("Please hang tight while we process your request.")
                ]) ?>">
    </loader>
</script>
