// Universal QR Ordering, phase 1: service selection and menu. No table, no table session.
// Own store name so nothing here can touch a table QR session or cart in the same browser.
window.StoreMapName = "UniversalQrStore";
const UNIVERSAL_STATE = "universal_state";

window.UniversalApp = Vue.createApp({
  data() {
    const config =
      typeof universal_config !== "undefined" ? JSON.parse(universal_config) : {};
    return {
      website_info:
        typeof website_info !== "undefined" ? JSON.parse(website_info) : "",
      api_url: typeof api_url !== "undefined" ? api_url : "",
      merchant: typeof merchant !== "undefined" ? JSON.parse(merchant) : "",
      language_data:
        typeof language_data !== "undefined" ? JSON.parse(language_data) : "",
      language: typeof language !== "undefined" ? language : "",

      qr_source: config.qr_source ?? "universal",
      token: config.token ?? "",
      entry_url: config.entry_url ?? "",
      table_id: null,
      services: config.services ?? [],

      // checkout step 1: which customer fields to ask (hidden | optional | required) and the country codes
      customer_info: config.customer_info ?? {},
      phone: config.phone ?? { prefixes: [], default_prefix: "" },
      showCustomerInfo: false,
      customer_edit_mode: false,
      // optional customer account (login / sign up), the same panels as the table page
      isLogin: false,
      userToken: null,
      userData: null,
      account_profile: null,
      settings: typeof settings !== "undefined" ? JSON.parse(settings) : {},
      phone_prefix: config.account_prefix ?? [],
      showLoginPanel: false,
      showUserPanel: false,
      userProfilePanel: false,
      userOrdersPanel: false,
      userWalletPanel: false,
      userPointsPanel: false,
      userCouponsPanel: false,
      userFavoritePanel: false,
      userNotificationsPanel: false,
      active_orders: [],
      recent_orders: [],
      // real-time notices about the customer's orders (Pusher, the same service the table page uses)
      realtime_enabled: typeof realtime_enabled !== "undefined" ? realtime_enabled : false,
      realtime_settings: typeof realtime_settings !== "undefined" ? JSON.parse(realtime_settings) : {},
      pusher: null,
      subscribed: {},
      showScrollTop: false,
      status_url: config.status_url ?? "",
      orders_url: config.orders_url ?? "",
      changing_service: false,
      saved_customer: null,
      // checkout step 2: Pay Now / Pay Later and the method
      showPayment: false,
      payment_choice: null,
      // checkout step 3: review and Place Order
      showPlaceOrder: false,
      customer_details: {},
      labels_checkout: config.labels ?? {},

      // loading | select | menu
      stage: "loading",
      selected_service: null,
      // service just tapped on the selection screen, shown loading until the menu is ready
      pending_service: null,
      transaction_type: "",

      categories: [],
      promoList: [],
      recomendedItems: [],
      menuLoading: false,
      selectedCatId: null,

      showLangModal: false,
      showItemModal: false,
      editing_cart_item: false,
      showCartDetails: false,
      openSearch: false,

      cart_uuid: null,
      update_cart: false,
      cart_data: null,
      payload: [
        "items",
        "merchant_info",
        "service_fee",
        "delivery_fee",
        "packaging",
        "tax",
        "tips",
        "checkout",
        "discount",
        "distance_local_new",
        "summary",
        "total",
        "subtotal",
        "items_count",
        "points",
        "points_discount",
        "bags_capacity",
      ],
    };
  },

  mounted() {
    lucide.createIcons();
    this.init();
    window.addEventListener("resize", this.syncStickyTop);
    window.addEventListener("load", this.syncStickyTop);
    window.addEventListener("scroll", this.onPageScroll, { passive: true });
  },

  beforeUnmount() {
    window.removeEventListener("resize", this.syncStickyTop);
    window.removeEventListener("load", this.syncStickyTop);
    window.removeEventListener("scroll", this.onPageScroll);
  },

  updated() {
    lucide.createIcons();
    this.syncStickyTop();
  },

  components: {
    categorytabs: window.categoryTabs,
    "recommended-items": window.recomendedItems,
    "menu-items": window.menuItems,
    "bottom-sheet": window.bottomSheet,
    "item-details": window.itemDetails,
    "notification-alert": window.utilitiesAlert,
    cart: window.Cart,
    "cart-details": window.CartDetails,
    "search-food": window.searchFood,
    "login-modal": window.loginModal,
    profile: window.profileModal,
    "user-orders": window.userOrders,
    "user-wallet": window.userWallet,
    "user-points": window.userPoints,
    "user-coupons": window.userCoupons,
    "user-favorites": window.userFavorites,
    "user-notifications": window.userNotifications,
    "universal-customer-info": window.universalCustomerInfo,
    "universal-payment": window.universalPayment,
    "universal-place-order": window.universalPlaceOrder,
  },

  watch: {
    showItemModal(newval) {
      document.body.classList.toggle("overflow-hidden", !!newval);
    },
    // the cart sheet puts the lock class on the body when it opens but removes it only from its own close button:
    // closed any other way (X, outside tap) the page would stay unscrollable
    showCartDetails(newval) {
      if (!newval && !this.showItemModal) document.body.classList.remove("overflow-hidden");
    },
  },

  computed: {
    // the wallet can be offered: logged in and the website's digital wallet is on (the server checks it again)
    walletUsable() {
      return this.isLogin && !!this.settings?.wallet_enabled;
    },

    // the selected order type with the payment ways of this customer (a logged in customer may also pay from the wallet)
    serviceForPayment() {
      return this.selectedServiceData ? { ...this.selectedServiceData, payment: this.activePayment() } : null;
    },

    cartTotalRaw() {
      return Number(this.cart_data?.data?.total?.raw ?? 0);
    },

    // the logged in customer, decoded from the token the login gives (false when none or expired)
    currentUser() {
      if (!this.userData || typeof this.userData !== "string") return false;
      try {
        const user = jwt_decode(this.userData);
        if (user && user.exp && user.exp < Math.floor(Date.now() / 1000)) return false;
        return user || false;
      } catch (error) {
        return false;
      }
    },

    // "Track order" of the menu header, from the orders this browser placed that are still active (the server
    // says which): none = no button, one = that order, several = the My Orders list
    trackUrl() {
      if (this.active_orders.length === 1) {
        return this.status_url + this.active_orders[0].token;
      }
      // nothing active but orders from the last 24 hours (served, completed or cancelled): the customer can still look at them
      return this.active_orders.length > 1 || this.recent_orders.length ? this.orders_url : "";
    },

    getCartID() {
      return this.cart_uuid ?? "";
    },

    hasCartItems() {
      return this.cart_data?.data?.items ?? false;
    },

    CartItemsCount() {
      return this.cart_data?.items_count ?? 0;
    },

    CartItemsTotal() {
      return this.cart_data?.data?.total?.value ?? "";
    },

    selectedServiceData() {
      return this.services.find((s) => s.code === this.selected_service) ?? null;
    },
  },

  methods: {
    init() {
      this.loadAccount();
      this.loadTrackedOrder();
      // Coming back with the browser's Back button can restore this page exactly as it was left (page cache):
      // an item or checkout sheet open and the page locked against scrolling. Start from the menu instead.
      window.addEventListener("pageshow", (event) => {
        if (!event.persisted) return;
        this.showItemModal = false;
        this.showCartDetails = false;
        this.showCustomerInfo = false;
        this.showPayment = false;
        this.showPlaceOrder = false;
        this.openSearch = false;
        document.body.classList.remove("overflow-hidden");
        document.body.style.overflow = "";
        this.loadCart();
        this.loadTrackedOrder();
      });
      document.addEventListener("visibilitychange", () => {
        if (!document.hidden) this.loadTrackedOrder();
      });
      const saved = getFromLocalStorageStore1(
        window.StoreMapName,
        UNIVERSAL_STATE,
      );
      const codes = this.services.map((s) => s.code);

      // a saved choice only counts while that service is still offered for this restaurant
      let service = null;
      if (saved && saved.token === this.token && codes.includes(saved.service)) {
        service = saved.service;
        this.selected_service = saved.service;
        this.cart_uuid = saved.cart_uuid ?? null;
      } else if (this.services.length === 1) {
        service = this.services[0].code;
      }

      if (service) {
        this.enterMenu(service);
      } else {
        this.stage = "select";
      }
    },

    // the shared category bar is pinned at a fixed top (made for the table header); pin it right
    // under this page's header instead, whatever the header height is (see the style in the view)
    syncStickyTop() {
      const header = document.querySelector("#universal-order-app header");
      if (!header) return;
      const height = header.getBoundingClientRect().height;
      if (height > 0) {
        document.documentElement.style.setProperty("--universal-header-h", `${height}px`);
      }
    },

    // "back to top" is offered once the customer has reached the bottom of the menu
    onPageScroll() {
      const root = document.documentElement;
      const nearBottom = window.innerHeight + window.scrollY >= root.scrollHeight - 200;
      this.showScrollTop = this.stage === "menu" && window.scrollY > 300 && nearBottom;
    },

    scrollToTop() {
      window.scrollTo({ top: 0, behavior: "smooth" });
    },

    saveState() {
      window.setInLocalStorageStore1(window.StoreMapName, UNIVERSAL_STATE, {
        qr_source: this.qr_source,
        token: this.token,
        service: this.selected_service,
        table_id: null,
        cart_uuid: this.cart_uuid,
      });
    },

    async selectService(code) {
      if (this.pending_service) return;
      this.pending_service = code;
      try {
        // another service keeps the cart: the server moves it to the new service. Only when that is not
        // possible (no cart yet, or the server refuses) does the customer start with an empty cart.
        if (code !== this.selected_service && this.cart_uuid) {
          const moved = await this.moveCartToService(code);
          if (!moved) {
            this.cart_uuid = null;
            this.cart_data = null;
          }
        }
        await this.enterMenu(code);
      } finally {
        this.pending_service = null;
      }
    },

    async moveCartToService(code) {
      try {
        const response = await axios.post(`${this.api_url}/universalChangeService`, {
          cart_uuid: this.cart_uuid,
          service: code,
        });
        return response.data.code == 1;
      } catch (error) {
        return false;
      }
    },

    changeService() {
      this.showCartDetails = false;
      this.stage = "select";
    },

    // the server says the order type of the cart is not offered any more (the settings changed, or an old cart):
    // the customer is sent back to pick the type, and whatever is picked moves the cart to it, even the same type
    // the page remembered
    chooseOrderTypeAgain(message) {
      this.showPayment = false;
      this.showPlaceOrder = false;
      this.showCustomerInfo = false;
      this.showCartDetails = false;
      this.selected_service = null;
      this.stage = "select";
      this.showToast(message, "error");
    },

    // the menu is requested only now, after a service is known, and shown once it is ready
    async enterMenu(code) {
      this.selected_service = code;
      this.transaction_type = code;
      this.saveState();
      await Promise.all([this.loadMenu(), this.loadCart()]);
      this.stage = "menu";
    },

    async loadMenu() {
      if (this.categories.length) return;
      this.menuLoading = true;
      try {
        const response = await TableOrderApi.getMenu();
        this.categories = response?.data?.category ?? [];
        this.promoList = response?.data?.promo_list ?? [];
        this.recomendedItems = response?.data?.recommended_items ?? [];
      } catch (error) {
        console.log(error);
      } finally {
        this.menuLoading = false;
      }
    },

    onselectCategory(value) {
      const el = document.getElementById(value);
      if (el) {
        window.scrollTo({ top: el.offsetTop - 180, behavior: "smooth" });
      }
    },

    onClickitem(value) {
      this.showItemModal = !this.showItemModal;
      this.$nextTick(() => {
        value.merchant_id = this.merchant?.merchant_id;
        this.$refs.item_details.ItemShow(value);
      });
    },

    showToast(message, type, title) {
      if (!message) return;
      let options = [];
      if (type == "success") {
        options = { position: "center", bgColor: "bg-ink-950 text-white border-0" };
      }
      this.$refs.ref_alert.showToast(title ? title : "", message, type, options);
    },

    // true when the restaurant wants at least one customer field (name / mobile / email)
    asksCustomerInfo() {
      return ["ask_name", "ask_mobile", "ask_email"].some(
        (field) => (this.customer_info?.[field] ?? "hidden") !== "hidden",
      );
    },

    // The payment ways of the chosen service come from the Universal QR settings. Only when the
    // restaurant lets the CUSTOMER CHOOSE (Pay Now or Pay Later) is the payment sheet shown; with a
    // single way the checkout goes straight to the review and Place Order.
    // Pay Now = the order is placed and the customer is sent to the payment page.
    // Pay Later = the order is sent to the kitchen now and paid at the counter.
    // the payment ways of the selected type for this customer
    activePayment() {
      const s = this.selectedServiceData;
      if (this.walletUsable && s?.payment_wallet) return s.payment_wallet;
      return s?.payment ?? { timings: [], methods: [], choice: false };
    },

    goToPayment() {
      const payment = this.activePayment();
      if (payment.choice || payment.timings.length === 0) {
        // a choice to make, or nothing to offer (the sheet then says so)
        this.showPayment = true;
        return;
      }
      const timing = payment.timings[0];
      this.payment_choice = { timing, method: timing === "later" ? "counter" : (payment.methods?.[0] ?? "online") };
      this.showPlaceOrder = true;
    },

    // every field the restaurant requires is already filled in
    customerSatisfied(details) {
      const filled = {
        ask_name: details?.name,
        ask_mobile: details?.mobile,
        ask_email: details?.email,
      };
      return Object.keys(filled).every(
        (field) => (this.customer_info?.[field] ?? "hidden") !== "required" || !!String(filled[field] ?? "").trim(),
      );
    },

    // stores the known details on the current cart; the server validates them again
    async saveCustomerSilently(details) {
      try {
        const response = await axios.post(`${this.api_url}/universalSaveCustomer`, {
          cart_uuid: this.cart_uuid,
          customer: {
            name: details.name ?? "",
            prefix: details.prefix ?? "",
            mobile: details.mobile ?? "",
            email: details.email ?? "",
          },
        });
        return response.data.code == 1 ? (response.data.details ?? {}) : null;
      } catch (error) {
        return null;
      }
    },

    // ---- optional account (the table page's login, profile, orders, wallet ... panels) ----
    loadAccount() {
      const token = getFromLocalStorageStore1(window.StoreMapName, "user_token");
      const data = getFromLocalStorageStore1(window.StoreMapName, "user_data");
      if (!token || !data) return;
      this.userToken = token;
      this.userData = data;
      this.isLogin = !!this.currentUser;
      if (!this.isLogin) {
        this.clearCurrentUser();
        return;
      }
      this.verifyAccount();
    },

    // the stored token may have been revoked or expired: ask the server, and keep the fresh profile for the checkout
    async verifyAccount() {
      if (!this.userToken) return;
      try {
        const response = await axios.get(`${this.api_url}/universalCurrentUser`, {
          headers: { "X-Customer-Token": this.userToken },
        });
        if (response.data.code == 1) {
          this.account_profile = response.data.details ?? null;
          if (!this.account_profile) this.clearCurrentUser();
        } else {
          this.clearCurrentUser();
        }
      } catch (error) {
        // the server answered with an error (a token it cannot read): drop the login; no answer at all (offline): keep what is stored
        if (error?.response) this.clearCurrentUser();
      }
    },

    // the logged in customer as the customer-information form wants it, null for a guest
    accountCustomer() {
      if (!this.isLogin) return null;
      const p = this.account_profile;
      const u = this.currentUser || {};
      const c = {
        name: p ? p.name : `${u.first_name ?? ""} ${u.last_name ?? ""}`.trim(),
        prefix: p ? p.prefix : (u.phone_prefix ?? ""),
        mobile: p ? p.mobile : (u.contact_number_noprefix ?? ""),
        email: p ? p.email : (u.email_address ?? ""),
      };
      return Object.values(c).some((v) => v) ? c : null;
    },

    afterLogin(value) {
      window.setInLocalStorageStore1(window.StoreMapName, "user_token", value.user_token);
      window.setInLocalStorageStore1(window.StoreMapName, "user_data", value.user_data);
      this.userToken = value.user_token;
      this.userData = value.user_data;
      this.isLogin = true;
      this.account_profile = null;
      this.customer_details = {};
      this.payment_choice = null;
      this.verifyAccount();
      this.loadTrackedOrder();
    },

    clearCurrentUser() {
      this.unsubscribeOrders();
      window.removeFromLocalStorageStore1(window.StoreMapName, "user_token");
      window.removeFromLocalStorageStore1(window.StoreMapName, "user_data");
      this.isLogin = false;
      this.userData = null;
      this.userToken = null;
      this.account_profile = null;
    },

    logOut() {
      this.clearCurrentUser();
      // the browser forgets the orders it remembered too: after logging out nothing of the previous session is shown
      window.removeFromLocalStorageStore1(window.StoreMapName, "universal_orders");
      this.showUserPanel = false;
      this.customer_details = {};
      this.payment_choice = null;
      this.loadTrackedOrder();
    },

    // the server refused the token while ordering: carry on as a guest
    expireAccount() {
      this.clearCurrentUser();
      this.customer_details = {};
      this.loadTrackedOrder();
      this.showToast(this.labels_checkout?.session_expired || "Your session expired. Please log in again or place the order as a guest.", "error");
    },

    afterProfilesaved(value) {
      if (!value) return;
      window.setInLocalStorageStore1(window.StoreMapName, "user_data", value);
      this.userData = value;
      this.account_profile = null;
      this.verifyAccount();
    },

    userMenu(value) {
      this.showUserPanel = false;
      const panels = {
        profile: "userProfilePanel",
        orders: "userOrdersPanel",
        wallet: "userWalletPanel",
        points: "userPointsPanel",
        vouchers: "userCouponsPanel",
        favorites: "userFavoritePanel",
        notifications: "userNotificationsPanel",
      };
      if (panels[value]) this[panels[value]] = true;
    },

    // "Order again" from the account's orders: the cart now holds that order
    afterReorder(cart_uuid) {
      this.userOrdersPanel = false;
      if (cart_uuid) {
        this.cart_uuid = cart_uuid;
        this.saveState();
        this.loadCart();
      }
    },

    // "Clear cart" in the Your cart sheet: the server empties the cart, this page starts again with no cart
    async clearCart() {
      if (!this.cart_uuid) return;
      try {
        const response = await axios.post(`${this.api_url}/universalClearCart`, { cart_uuid: this.cart_uuid });
        const results = response.data;
        if (results.code != 1) {
          this.showToast(results.msg, "error");
          return;
        }
        this.cart_uuid = null;
        this.cart_data = null;
        this.payment_choice = null;
        this.saveState();
        this.showCartDetails = false;
        this.showToast(results.msg, "success");
        // a cart is born when the page asks for it (the answer carries the new cart id the next item goes into)
        await this.loadCart();
      } catch (error) {
        this.showToast(error?.message ?? error, "error");
      }
    },

    // "Proceed to Checkout": the customer information is asked only when the customer has not given it
    // yet (it is remembered in this browser); it can be changed later from the review screen
    async proceedCheckout() {
      this.showCartDetails = false;
      if (!this.asksCustomerInfo()) {
        this.customer_details = {};
        this.goToPayment();
        return;
      }
      const known = this.accountCustomer()
        ?? (Object.values(this.customer_details ?? {}).some((v) => v)
          ? this.customer_details
          : (getFromLocalStorageStore1(window.StoreMapName, "universal_customer") ?? null));
      this.customer_edit_mode = false;
      if (known && this.customerSatisfied(known)) {
        const saved = await this.saveCustomerSilently(known);
        if (saved) {
          this.customer_details = saved;
          this.goToPayment();
          return;
        }
      }
      this.saved_customer = known;
      this.showCustomerInfo = true;
    },

    // "Edit" on the review screen: the same form, prefilled, and back to the review afterwards
    editCustomer() {
      this.showPlaceOrder = false;
      this.saved_customer = this.customer_details;
      this.customer_edit_mode = true;
      this.showCustomerInfo = true;
    },

    backFromCustomer() {
      this.showCustomerInfo = false;
      if (this.customer_edit_mode) {
        this.customer_edit_mode = false;
        this.showPlaceOrder = true;
      } else {
        this.showCartDetails = true;
      }
    },

    closeCustomerInfo() {
      this.showCustomerInfo = false;
      if (this.customer_edit_mode) {
        this.customer_edit_mode = false;
        this.showPlaceOrder = true;
      }
    },

    afterCustomerSaved(details) {
      // kept in this browser only, to pre-fill the next order
      if (details && Object.values(details).some((v) => v)) {
        window.setInLocalStorageStore1(window.StoreMapName, "universal_customer", details);
      }
      this.customer_details = details ?? {};
      this.showCustomerInfo = false;
      if (this.customer_edit_mode) {
        this.customer_edit_mode = false;
        this.showPlaceOrder = true;
        return;
      }
      this.goToPayment();
    },

    // back goes to the previous step that was really shown
    backFromPayment() {
      this.showPayment = false;
      this.showCartDetails = true;
    },

    afterPaymentSaved(choice) {
      this.payment_choice = choice;
      this.showPayment = false;
      this.showPlaceOrder = true;
    },

    backFromPlaceOrder() {
      this.showPlaceOrder = false;
      if (this.activePayment().choice) {
        this.showPayment = true;
      } else {
        this.showCartDetails = true;
      }
    },

    // the order exists: the cart is gone on the server, so start clean here, and remember the order
    // in this browser (the tracking page of a later phase reads it)
    // the browser only remembers the tokens of its orders (last 24 hours, this restaurant); which of them are
    // still active is asked from the server
    // ---- real-time notices: the kitchen / cashier changed one of this customer's orders ----
    initRealtime() {
      if (this.pusher || !this.realtime_enabled || typeof Pusher === "undefined") return;
      Pusher.logToConsole = false;
      this.pusher = new Pusher(this.realtime_settings?.key, { cluster: this.realtime_settings?.cluster });
    },

    // one channel per order, named from its secret tracking token (nobody else can guess it)
    subscribeOrders(tokens) {
      this.initRealtime();
      if (!this.pusher) return;
      tokens.forEach((token) => {
        if (!token || this.subscribed[token]) return;
        this.subscribed[token] = true;
        this.pusher
          .subscribe(`universal-${token}`)
          .bind(this.realtime_settings?.event, (data) => this.onOrderEvent(data, token));
      });
    },

    // the live channels of the orders this page listens to are left (logout: the next person must not get these notices)
    unsubscribeOrders() {
      if (this.pusher) {
        Object.keys(this.subscribed).forEach((token) => this.pusher.unsubscribe(`universal-${token}`));
      }
      this.subscribed = {};
    },

    onOrderEvent(data, token) {
      if (data?.notification_type !== "universal_order_update") return;
      this.playSound();
      this.showToast(data.message, "success", data.title);
      this.loadTrackedOrder();
    },

    // the same sound the table page plays (the layout holds the audio element); the browser may refuse it until the
    // customer has touched the page, the notice itself always shows
    playSound() {
      const audio = document.getElementById("notification-sound");
      if (!audio) return;
      audio.volume = 1.0;
      audio.currentTime = 0;
      audio.play().catch(() => {});
    },

    async loadTrackedOrder() {
      const list = getFromLocalStorageStore1(window.StoreMapName, "universal_orders") ?? [];
      const recent = Date.now() - 24 * 60 * 60 * 1000;
      const tokens = (this.userToken ? [] : list)
        .filter(
          (o) =>
            o.tracking_token &&
            (!o.merchant_token || o.merchant_token === this.token) &&
            new Date(o.placed_at).getTime() > recent,
        )
        .map((o) => o.tracking_token);
      this.subscribeOrders(tokens);
      if ((!tokens.length && !this.userToken) || !this.orders_url) {
        this.active_orders = [];
        this.recent_orders = [];
        return;
      }
      try {
        const headers = { Accept: "application/json" };
        if (this.userToken) headers["X-Customer-Token"] = this.userToken;
        const response = await fetch(`${this.orders_url}?format=json&tokens=${tokens.join(",")}`, { headers });
        const results = await response.json();
        this.active_orders = results.details?.active ?? [];
        this.recent_orders = results.details?.recent ?? [];
        // the account's orders of other devices too
        this.subscribeOrders([...this.active_orders, ...this.recent_orders].map((o) => o.token));
      } catch (error) {
        // the button simply stays as it was
      }
    },

    afterOrderPlaced(order) {
      // a logged in customer's order belongs to the account: it is not kept in the browser, so it does not show
      // again for the next guest after logging out
      if (!this.userToken) {
        const key = "universal_orders";
        const list = getFromLocalStorageStore1(window.StoreMapName, key) ?? [];
        list.unshift({
          order_uuid: order.order_uuid,
          tracking_token: order.tracking_token,
          display_order: order.display_order,
          queue_number: order.queue_number,
          service: order.service,
          merchant_token: this.token,
          placed_at: new Date().toISOString(),
        });
        window.setInLocalStorageStore1(window.StoreMapName, key, list.slice(0, 10));
      }
      this.loadTrackedOrder();

      // Pay Now: the customer is on the way to the payment page and the cart must stay (the server keeps
      // it until the payment completes): leaving the payment page unpaid brings the customer back to it
      if (!order.pay_url) {
        this.cart_uuid = null;
        this.cart_data = null;
        this.payment_choice = null;
        this.saveState();
        // ask for the new, empty cart now: without its id, the next item added would go to a cart the page never reads
        this.loadCart();
      }
    },

    // "Change" order type on the review: the cart keeps its items, the totals are asked again for the new
    // service and the payment step is repeated because its options depend on the service
    async changeServiceFromReview(code) {
      if (!code || code === this.selected_service || this.changing_service) return;
      this.changing_service = true;
      try {
        const response = await axios.post(`${this.api_url}/universalChangeService`, {
          cart_uuid: this.cart_uuid,
          service: code,
        });
        if (response.data.code != 1) {
          this.showToast(response.data.msg, "error");
          return;
        }
        this.selected_service = code;
        this.transaction_type = code;
        this.payment_choice = null;
        this.saveState();
        await this.loadCart();
        this.showPlaceOrder = false;
        this.goToPayment();
        this.showToast(response.data.msg, "success");
      } catch (error) {
        this.showToast(error?.message ?? error, "error");
      } finally {
        this.changing_service = false;
      }
    },

    closePlaceOrder() {
      this.showPlaceOrder = false;
    },

    afterAddtoCart() {
      this.showItemModal = false;
      this.loadCart();
      this.backToCartAfterEdit();
    },

    // "Edit" on a cart row: the cart sheet steps aside (it would cover the item sheet), the item opens with the
    // row's choices, and the cart comes back after Update or Close
    editCartItem(item) {
      this.editing_cart_item = true;
      this.showCartDetails = false;
      this.showItemModal = true;
      this.$nextTick(() => {
        this.$refs.item_details.ItemShow(
          { item_uuid: item.item_token, cat_id: item.cat_id, merchant_id: this.merchant?.merchant_id },
          item,
        );
      });
    },

    closeItemSheet() {
      this.showItemModal = false;
      this.backToCartAfterEdit();
    },

    backToCartAfterEdit() {
      if (!this.editing_cart_item) return;
      this.editing_cart_item = false;
      this.showCartDetails = true;
    },

    async loadCart(retry = true) {
      if (this.update_cart) return;
      this.update_cart = true;
      try {
        const response = await axios.post(`${this.api_url}/getCart`, {
          cart_uuid: this.getCartID,
          transaction_type: this.transaction_type,
          payload: this.payload,
        });
        const results = response.data;
        const details = results.details;

        // an existing cart keeps its first service: if it is not the selected one, start clean
        const cart_service =
          results.code == 2
            ? details?.transaction_type
            : details?.checkout_data?.transaction_type;
        if (retry && cart_service && cart_service !== this.selected_service) {
          this.cart_uuid = null;
          this.cart_data = null;
          this.saveState();
          this.update_cart = false;
          return await this.loadCart(false);
        }

        this.cart_data = details;
        if (details?.cart_uuid) {
          this.cart_uuid = details.cart_uuid;
          this.saveState();
        }
      } catch (error) {
        console.debug("error", error);
        this.showToast(error?.message ?? error, "error");
      } finally {
        this.update_cart = false;
      }
    },
  },
}).mount("#universal-order-app");
