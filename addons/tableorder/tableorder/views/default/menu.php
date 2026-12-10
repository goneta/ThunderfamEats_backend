<div id="table-order-app" v-cloak class="app-shell mx-auto relative min-h-screen bg-ink-50 shadow-2xl max-w-[480px]">
    <?php $this->renderPartial("header"); ?>


    <!-- ============ HERO ============ -->
    <section class="relative px-4 pt-4 pb-4 bg-gradient-to-br from-turmeric-100 via-ember-50 to-ink-50 text-ink-950 rounded-3xl mx-3 mt-2 border border-ember-100/70">
        <p class="text-[11px] tracking-[0.18em] uppercase text-ember-600 font-mono mb-1">
            <?php echo $greeting ?? '' ?>
        </p>
        <h1 id="heroHeading" class="font-display text-[26px] leading-[1.15] font-semibold text-ink-950">
            <?php echo qt("What are you") ?>
            <br />
            <?php echo qt("craving today?") ?>
        </h1>
        <p id="heroSub" class="text-[12.5px] text-ink-600 mt-2 max-w-[85%]">
            <?php echo qt("Browse the menu, order what you love, and enjoy your meal. Your order goes straight to the kitchen - no app, no waiting.") ?>
        </p>

        <button @click="openSearch=true" class="w-full mt-4 flex items-center gap-2 bg-white rounded-2xl px-3.5 py-2.5 shadow-card border border-ink-100 text-left">
            <i data-lucide="search" class="w-3.5 h-3.5"></i>
            <span data-i18n="search_placeholder" class="flex-1 text-[13px] text-ink-400">
                <?php echo qt("Search dishes and drinks...") ?>
            </span>
        </button>
    </section>


    <!-- ============ JOIN BANNER ============ -->
    <section v-if="customer_session?.is_host && !joinBannerDismiss" class="px-4 pt-4">
        <div class="rounded-2xl bg-ink-950 text-white p-4 relative overflow-hidden">
            <div class="weave-light absolute inset-0 opacity-30"></div>
            <button @click="dismissedJoinBanner()" class="absolute top-3 right-3 w-6 h-6 rounded-full bg-white/10 flex items-center justify-center z-10">
                <i data-lucide="x" class="w-3.5 h-3.5"></i>
            </button>
            <div class="relative flex items-center gap-3">
                <div class="w-11 h-11 rounded-xl bg-turmeric-300 text-ink-950 flex items-center justify-center shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-users-group">
                        <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                        <path d="M10 13a2 2 0 1 0 4 0a2 2 0 0 0 -4 0" />
                        <path d="M8 21v-1a2 2 0 0 1 2 -2h4a2 2 0 0 1 2 2v1" />
                        <path d="M15 5a2 2 0 1 0 4 0a2 2 0 0 0 -4 0" />
                        <path d="M17 10h2a2 2 0 0 1 2 2v1" />
                        <path d="M5 5a2 2 0 1 0 4 0a2 2 0 0 0 -4 0" />
                        <path d="M3 13v-1a2 2 0 0 1 2 -2h2" />
                    </svg>
                </div>
                <div class="flex-1 min-w-0 pr-5">
                    <p data-i18n="invite_others_title" class="text-[13.5px] font-semibold">
                        <?php echo qt("Invite others to order") ?>
                    </p>
                    <p data-i18n="invite_others_sub" class="text-[11.5px] text-ink-200/80 mt-0.5">
                        <?php echo qt("Share this code with people at your table.") ?>
                    </p>
                </div>
            </div>
            <div class="relative flex items-center gap-2 mt-3">
                <div class="flex-1 rounded-xl bg-white/10 px-4 py-2.5 text-center">
                    <span id="tableSessionCode" class="font-mono text-[22px] font-semibold tracking-[0.3em]">
                        {{table_session?.join_code}}
                    </span>
                </div>
                <button @click="copyCode(table_session?.join_code)" class="shrink-0 w-10 h-10 rounded-xl bg-white/10 flex items-center justify-center active:bg-white/20">
                    <i data-lucide="copy" class="w-4 h-4"></i>
                </button>
            </div>
        </div>
    </section>
    <!-- ============ JOIN BANNER ============ -->


    <!-- ORDERING CLOSE -->
    <section v-if="!canStillOrder" class="px-4 pt-4">
        <div class="rounded-2xl bg-ink-950 text-white p-4 flex items-start gap-3">
            <div class="w-9 h-9 rounded-full bg-turmeric-300 text-ink-950 flex items-center justify-center shrink-0">
                <i data-lucide="clock" class="w-3.5 h-3.5"></i>
            </div>
            <div class="min-w-0">
                <p class="text-[13.5px] font-semibold"><?php echo qt("Ordering is closed") ?></p>
                <p class="text-[11.5px] text-ink-200/80 mt-0.5 leading-relaxed">
                    <?php echo qt("The bill has been requested for this table. Please wait while the payment is completed.") ?>
                </p>
            </div>
        </div>
    </section>
    <!-- ORDERING CLOSE -->


    <!-- ============ PROMOTIONAL BANNER ============ -->
    <!-- <promotional-banner
        ref="promotional_banner"
        :loading="menuLoading"
        :data="promoList">
    </promotional-banner> -->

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
        :canorder="canStillOrder"
        @on-clickitem="onClickitem">
    </recommended-items>


    <!-- ============ MENU ITEMS ============ -->
    <menu-items ref="menu_items"
        :data="categories"
        :canorder="canStillOrder"
        @on-clickitem="onClickitem">
    </menu-items>


    <!-- ============ ITEMS DETAILS ============ -->

    
    <bottom-sheet
        :is-open="showItemModal"
        :has-body="false"
        @close="closeItemSheet">
        <item-details
            ref="item_details"
            :api="api_url"
            :merchant_id="merchant?.merchant_id"
            :cart_uuid="cart_uuid"
            :is_request_bill="isRequestedBill"
            :order_uuid="order_uuid"
            :user_token="userToken"
            :session_id="table_session?.session_id"
            @show-login="showLogin"
            @close="closeItemSheet"

            @show-toast="showToast"
            @after-addtocart="afterAddtoCart"></item-details>
    </bottom-sheet>

    <!-- ============ FLOATING CALL-STAFF BUTTON (signature) ============ -->     
    <!-- <div v-if="table_session?.session_id && settings?.enabled_table_request" class="fixed z-40" style="right: calc(50% - 240px + 16px); bottom: 96px;"> -->
    <div v-if="table_session?.session_id && settings?.enabled_table_request" class="fixed z-40 right-4 bottom-20 sm:bottom-[96px] sm:right-[calc(50%-240px+16px)]">
        <div id="callWrap" class="relative">
            <span class="pulse-ring absolute inset-0 rounded-full bg-achuete-500/40"></span>
            <button @click="showCallPanel=true" class="relative w-14 h-14 rounded-full bg-achuete-500 text-white shadow-pop flex items-center justify-center active:scale-95 transition">
                <i data-lucide="bell" class="w-5 h-5 rotate-45"></i>
                <span id="requestBadge" class="hidden absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-turmeric-300 text-ink-950 text-[10px] font-mono font-bold flex items-center justify-center">0</span>
            </button>
        </div>
    </div>


    <!-- ============ LANGUAGE SHEET ============ -->
    <bottom-sheet
        :is-open="showLangModal"
        title="<?php echo qt("Choose language") ?>"
        @close="showLangModal = false">
        <div class="space-y-2">
            <a v-for="lang_items in language_data?.data" :key="lang"
                :href="`${main_url}/${merchant?.restaurant_slug}/qr/${table?.table_uuid}?language=${lang_items.code}`"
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


    <!-- ============ ACTIVE/CART ORDERS ============ -->
    <div id="bottomBars" class="fixed z-40 left-0 right-0 bottom-0 mx-auto px-3 pb-3 flex flex-col gap-2 max-w-[480px]">
        <div v-show="update_cart || loading_orders" class="flex items-center justify-center">
            <div class="h-6 w-6 border-3 border-slate-200 border-t-ember-500 rounded-full animate-spin"></div>
        </div>

        <active-order
            v-show="hasActiveOrders"
            :data="{
              'order_id': order_data?.order?.order_info?.display_order_number,
              'over_all_status' : orderOverAllStatus,
              'progress_steps' :  orderProgressSteps
            }"
            @show="showActiveOrders=true">
        </active-order>

        <cart v-show="hasCartItems"
            :loading="update_cart"
            :count="CartItemsCount"
            :total="CartItemsTotal"
            @show-cart="showCartDetails=true"></cart>
    </div>



    <!-- ============ CART DETAILS ============ -->
    <bottom-sheet
        :is-open="showCartDetails"
        :has-body="false"
        @close="showCartDetails = false">
        <cart-details
            :cart_data="cart_data"
            :session_id="table_session?.session_id"
            :customer_token="table_session?.customer_token"
            :order_uuid="order_uuid"
            @close="showCartDetails = false"
            :api="api_url"
            :merchant_id="merchant?.merchant_id"
            :cart_uuid="cart_uuid"
            :loading="update_cart"
            :customer_session="customer_session"
            :edit_items="true"
            @edit-item="editCartItem"
            @close="showItemModal = false"
            @show-toast="showToast"
            @load-cart="loadCart"
            @after-sendorder="afterSendorder"
            @refresh="refresh"
            @show-invite="showInvite">
        </cart-details>
    </bottom-sheet>

    <!-- ORDER DETAILS -->
    <bottom-sheet
        :is-open="showActiveOrders"
        :has-body="false"
        @close="showActiveOrders = false">

        <order-details
            :data="order_data"
            :order_uuid="order_uuid"
            :loading_orders="loading_orders"
            :settings="settings"
            :transaction_type="transaction_type"
            :user_token="userToken"
            :table_session="table_session"
            :customer_session="customer_session"
            :progress_steps="orderProgressSteps"
            @close="showActiveOrders = false"
            @refresh="fetchActiveOrder"
            @show-toast="showToast"
            @refresh="refresh"
            @after-payment="afterPayment"
            @show-invite="showInvite">
        </order-details>
    </bottom-sheet>


    <!-- CALL REQUEST MODAL -->
    <bottom-sheet
        :is-open="showCallPanel"
        :has-body="false"
        @close="showCallPanel = false">

        <call-request
            ref="ref_call_request"
            :api="api_url"
            :call_request_list="call_request_list"
            :call_requested_list="call_requested_list"
            :table_session="table_session"
            @close="showCallPanel = false"
            @set-Calllist="setCalllist"
            @show-specialrequest="showCallPanel=false; showCallSpecialPanel=true"
            @show-toast="showToast">
        </call-request>

    </bottom-sheet>

    <bottom-sheet
        :is-open="showCallSpecialPanel"
        :has-body="true"
        title="<?php echo qt("Tell the kitchen") ?>"
        @close="showCallSpecialPanel = false">

        <call-special-request
            :api="api_url"
            :table_session="table_session"
            :call_requested_list="call_requested_list"
            @close="showCallSpecialPanel = false"
            @set-requestedlist="setRequestedlist"
            @close="showCallSpecialPanel = false"
            @show-toast="showToast"></call-special-request>

    </bottom-sheet>
    <!-- CALL REQUEST MODAL -->


    <!-- ============ LOGIN SHEET ============ -->
    <bottom-sheet
        :is-open="showLoginPanel"
        :has-body="false"
        @close="showLoginPanel = false">
        <login-modal
            :api="api_url"
            :customer_token="table_session?.customer_token"
            :settings="settings"
            @close="showLoginPanel = false"
            @after-login="afterLogin"
            @show-toast="showToast"></login-modal>
    </bottom-sheet>
    <!-- ============ LOGIN SHEET ============ -->


    <!-- USER MENU -->
    <bottom-sheet
        :is-open="showUserPanel"
        :has-body="false"
        @close="showUserPanel = false">
        <?php echo $this->renderPartial('/components/user-menu') ?>
    </bottom-sheet>
    <!-- USER MENU -->


    <!-- USER PROFILE -->
    <bottom-sheet
        :is-open="userProfilePanel"
        :has-body="false"
        @close="userProfilePanel = false">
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
    <!-- USER PROFILE -->


    <!-- USER ORDERS -->
    <bottom-sheet
        :is-open="userOrdersPanel"
        :has-body="false"
        @close="userOrdersPanel = false">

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
    <!-- USER ORDERS -->


    <!-- USER WALLET -->
    <bottom-sheet
        :is-open="userWalletPanel"
        :has-body="false"
        @close="userWalletPanel = false">

        <user-wallet
            :api="api_url"
            :user_token="userToken"
            @show-toast="showToast"
            @close="userWalletPanel = false"
            @back="userWalletPanel=false; showUserPanel=true;"></user-wallet>

    </bottom-sheet>
    <!-- USER WALLET -->

    <!-- USER POINTS -->
    <bottom-sheet
        :is-open="userPointsPanel"
        :has-body="false"
        @close="userPointsPanel = false">

        <user-points
            :api="api_url"
            :user_token="userToken"
            @show-toast="showToast"
            @close="userPointsPanel = false"
            @back="userPointsPanel=false; showUserPanel=true;"></user-points>

    </bottom-sheet>
    <!-- USER POINTS -->

    <!-- USER VOUCHERS -->
    <bottom-sheet
        :is-open="userCouponsPanel"
        :has-body="false"
        @close="userCouponsPanel = false">

        <user-coupons
            :api="api_url"
            :user_token="userToken"
            @show-toast="showToast"
            @close="userCouponsPanel = false"
            @back="userCouponsPanel=false; showUserPanel=true;">
        </user-coupons>

    </bottom-sheet>
    <!-- USER VOUCHERS -->

    <!-- USER FAVORITES -->
    <bottom-sheet
        :is-open="userFavoritePanel"
        :has-body="false"
        @close="userFavoritePanel = false">

        <user-favorites
            :api="api_url"
            :user_token="userToken"
            @show-toast="showToast"
            @close="userFavoritePanel = false"
            @back="userFavoritePanel=false; showUserPanel=true;"
            @on-clickitem="onClickitem">
        </user-favorites>

    </bottom-sheet>
    <!-- USER FAVORITES -->

    <!-- USER NOTIFICATIONS -->
    <bottom-sheet
        :is-open="userNotificationsPanel"
        :has-body="false"
        @close="userNotificationsPanel = false">

        <user-notifications
            :api="api_url"
            :user_token="userToken"
            @show-toast="showToast"
            @close="userNotificationsPanel = false"
            @back="userNotificationsPanel=false; showUserPanel=true;">
        </user-notifications>

    </bottom-sheet>
    <!-- USER NOTIFICATIONS -->

    <notification-alert ref="ref_alert"></notification-alert>
    <loader ref="ref_loading"
        :label="<?php echo CommonUtility::safeJsonEncode([
                    'title' => t("Processing..."),
                    'subtitle' => t("Please hang tight while we process your request.")
                ]) ?>">
    </loader>


    <!-- INVITE MODAL -->
    <bottom-sheet
        :is-open="showInvitePanel"
        :has-body="false"
        @close="showInvitePanel = false">

        <group-order
            :api="api_url"
            :table_session="table_session"
            @close="showInvitePanel = false"
            @show-toast="showToast">
        </group-order>

    </bottom-sheet>
    <!-- INVITE MODAL -->

    <!-- SEARCH FOOD -->
    <search-food
        v-show="openSearch"
        :is-open="openSearch"
        :data="categories"
        :api="api_url"
        :canorder="canStillOrder"
        @on-clickitem="onClickitem"
        @close="openSearch = false"
        @show-toast="showToast">
    </search-food>
    <!-- SEARCH FOOD -->

    <confirm-void
        ref="ref_void"
        v-if="isOrderVoided"
        @confirm="VoidOrder"
        :show-cancel="false"
        :label="<?php echo CommonUtility::safeJsonEncode([
                    'title' => t("You requested the bill."),
                    'subtitle' => t("Adding more items will cancel the current bill request."),
                    'cancel' => t("Cancel"),
                    'delete' => t("Start New Order")
                ]) ?>">
        ></confirm-void>

    <loader ref="ref_loader"
        :label="<?php echo CommonUtility::safeJsonEncode([
                    'title' => t("Processing..."),
                    'subtitle' => t("Please hang tight while we process your request.")
                ]) ?>">
    </loader>

</div>
<!-- table order -->


<script type="text/x-template" id="xtemplate_categorytabs">
    <?php echo $this->renderPartial('/components/categorytabs') ?>
</script>

<script type="text/x-template" id="xtemplate_promo_banner">
    <?php echo $this->renderPartial('/components/promo-banner') ?>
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

     <confirm-addmoreitems
    v-if="isAddmoreItems"
    @close="isAddmoreItems = false"
    @confirm="addMoreAndCancel"
    :label="<?php echo CommonUtility::safeJsonEncode([
                'title' => t("You requested the bill."),
                'subtitle' => t("Adding more items will cancel the current bill request."),
                'cancel' => t("Cancel"),
                'delete' => t("Confirm")
            ]) ?>">
    ></confirm-addmoreitems>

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

<script type="text/x-template" id="xtemplate_cart_details">
    <?php echo $this->renderPartial('/components/cart_details') ?>

     <loader ref="ref_loading"
        :label="<?php echo CommonUtility::safeJsonEncode([
                    'title' => t("Processing..."),
                    'subtitle' => t("Please hang tight while we process your request.")
                ]) ?>">
    </loader>
</script>


<script type="text/x-template" id="xtemplate_active_order">
    <?php echo $this->renderPartial('/components/active-order') ?>
</script>

<script type="text/x-template" id="xtemplate_order_details">
    <?php echo $this->renderPartial('/components/order-details') ?>
    
    <confirm-cancelbillrequest
    v-if="isCancelBillRequest"
    @close="isCancelBillRequest = false"
    @confirm="cancelBillRequest"
    :label="<?php echo CommonUtility::safeJsonEncode([
                'title' => t("Cancel Bill Request?"),
                'subtitle' => t("Are you sure you want to cancel your bill request? Your waiter will no longer be notified to bring the bill."),
                'cancel' => t("Keep Request"),
                'delete' => t("Confirm / Cancel Request")
            ]) ?>">
    ></confirm-cancelbillrequest>

    <confirm-addmoreitems
    v-if="isAddmoreItems"
    @close="isAddmoreItems = false"
    @confirm="addMoreAndCancel"
    :label="<?php echo CommonUtility::safeJsonEncode([
                'title' => t("You requested the bill."),
                'subtitle' => t("Adding more items will cancel the current bill request."),
                'cancel' => t("Cancel"),
                'delete' => t("Confirm")
            ]) ?>">
    ></confirm-addmoreitems>

     <loader ref="ref_loading"
        :label="<?php echo CommonUtility::safeJsonEncode([
                    'title' => t("Processing..."),
                    'subtitle' => t("Please hang tight while we process your request.")
                ]) ?>">
    </loader>

    
    <bottom-sheet
        :is-open="pointsModal"
        :has-body="false"
        @close="pointsModal = false">
    <?php echo $this->renderPartial('/components/points') ?>            
    </bottom-sheet>

</script>

<script type="text/x-template" id="xtemplate_call_request">
    <?php echo $this->renderPartial('/components/call-request') ?>

     <confirm-sendrequest
     ref="ref_sendrequest"
    v-show="isConfirmRequest"
    @close="isConfirmRequest = false"
    @confirm="CallRequest"
    confirmBg="bg-ember-500 text-white"
    :label="<?php echo CommonUtility::safeJsonEncode([
                'title' => '',
                'subtitle' => t("We'll notify the restaurant staff."),
                'cancel' => t("Cancel"),
                'delete' => t("Send Request")
            ]) ?>">
    ></confirm-sendrequest>

      <loader ref="ref_loading"
        :label="<?php echo CommonUtility::safeJsonEncode([
                    'title' => t("Processing..."),
                    'subtitle' => t("Please hang tight while we process your request.")
                ]) ?>">
    </loader>

</script>

<script type="text/x-template" id="xtemplate_call_special_request">
    <?php echo $this->renderPartial('/components/call-special-request') ?>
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

<script type="text/x-template" id="xtemplate_group_order">
    <?php echo $this->renderPartial('/components/group-order') ?>
</script>