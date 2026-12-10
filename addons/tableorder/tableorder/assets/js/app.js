window.StoreMapName = "TableOrderStore";
const POS_CART_UUID = "tableorder_cart_uuid";

window.App = Vue.createApp({
  data() {
    return {
      website_info:
        typeof website_info !== "undefined" ? JSON.parse(website_info) : "",
      api_url: typeof api_url !== "undefined" ? api_url : "",
      main_url: typeof main_url !== "undefined" ? main_url : "",
      merchant: typeof merchant !== "undefined" ? JSON.parse(merchant) : "",
      table: typeof table !== "undefined" ? JSON.parse(table) : "",
      language_data:
        typeof language_data !== "undefined" ? JSON.parse(language_data) : "",
      language: typeof language !== "undefined" ? language : "",

      points_enabled:
        typeof points_enabled !== "undefined" ? points_enabled : false,
      points_use_thresholds:
        typeof points_use_thresholds !== "undefined"
          ? points_use_thresholds
          : false,
      wallet_enabled:
        typeof wallet_enabled !== "undefined" ? wallet_enabled : false,
      enabled_voucher:
        typeof enabled_voucher !== "undefined" ? enabled_voucher : false,
      enabled_tip: typeof enabled_tip !== "undefined" ? enabled_tip : false,

      settings: typeof settings !== "undefined" ? JSON.parse(settings) : "",

      realtime_enabled:
        typeof realtime_enabled !== "undefined" ? realtime_enabled : false,
      realtime_settings:
        typeof realtime_settings !== "undefined"
          ? JSON.parse(realtime_settings)
          : "",

      pusher: null,
      channel: null,

      pusher_host: null,
      channel_host: null,

      // MENU VAR
      categories: [],
      menuItems: [],
      promoList: [],
      menuLoading: false,
      recomendedItems: [],

      selectedCatId: null,
      showLangModal: false,
      showItemModal: false,
      editing_cart_item: false,

      showCartDetails: false,

      cart_uuid: null,
      update_cart: false,
      transaction_type:
        typeof transaction_type !== "undefined" ? transaction_type : "",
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

      order_uuid: null,
      table_session: [],
      customer_session: [],
      current_user: [],

      order_data: null,

      showActiveOrders: false,
      loading_orders: false,

      showCallPanel: false,
      call_request_list: [],
      call_requested_list: [],

      showCallSpecialPanel: false,
      showLoginPanel: false,

      showUserPanel: false,
      isLogin: false,
      userData: null,
      userToken: null,

      userProfilePanel: false,
      phone_prefix: [],

      userOrdersPanel: false,
      userWalletPanel: false,
      userPointsPanel: false,
      userCouponsPanel: false,
      userFavoritePanel: false,
      userNotificationsPanel: false,

      joinBannerDismiss: false,
      showInvitePanel: false,
      openSearch: false,
      isOrderVoided: false,
    };
  },

  mounted() {
    lucide.createIcons();

    const cart_uuid_stored = getFromLocalStorageStore1(
      window.StoreMapName,
      POS_CART_UUID,
    );

    if (cart_uuid_stored) {
      this.cart_uuid = cart_uuid_stored;
    }

    const order_uuid = getFromLocalStorageStore1(
      window.StoreMapName,
      "order_uuid",
    );
    if (order_uuid) {
      this.order_uuid = order_uuid;
    }

    const user_token = getFromLocalStorageStore1(
      window.StoreMapName,
      "user_token",
    );
    if (user_token) {
      this.userToken = user_token;
    }

    const user_data = getFromLocalStorageStore1(
      window.StoreMapName,
      "user_data",
    );
    if (user_data) {
      this.userData = user_data;
      this.isLogin = true;
    }

    const join_banner_dismissed = getFromLocalStorageStore1(
      window.StoreMapName,
      "join_banner_dismissed",
    );
    if (join_banner_dismissed) {
      this.joinBannerDismiss = join_banner_dismissed;
    }

    this.getTableSession();

    // this.isOrderVoided = true;
    // this.$nextTick(() => {
    //   this.$refs.ref_void.setTitle(data?.title);
    //   this.$refs.ref_void.setSubtitle(data?.message);
    // });
  },

  updated() {
    lucide.createIcons();
  },

  components: {
    categorytabs: window.categoryTabs,
    "promotional-banner": window.promoBanner,
    "recommended-items": window.recomendedItems,
    "menu-items": window.menuItems,
    "bottom-sheet": window.bottomSheet,
    "item-details": window.itemDetails,
    "notification-alert": window.utilitiesAlert,
    cart: window.Cart,
    "active-order": window.activeOrder,
    "cart-details": window.CartDetails,
    "order-details": window.orderDetails,
    "call-request": window.callRequest,
    "call-special-request": window.callSpecialRequest,
    "login-modal": window.loginModal,
    profile: window.profileModal,
    "user-orders": window.userOrders,
    "user-wallet": window.userWallet,
    "user-points": window.userPoints,
    "user-coupons": window.userCoupons,
    "user-favorites": window.userFavorites,
    "user-notifications": window.userNotifications,
    "group-order": window.groupOrder,
    "search-food": window.searchFood,
    loader: window.utilitiesModal,
    "confirm-void": window.utilityConfirm,
  },

  watch: {
    showItemModal(newval) {
      if (newval) {
        document.body.classList.add("overflow-hidden");
      } else {
        document.body.classList.remove("overflow-hidden");
      }
    },
    // the cart sheet puts the lock class on the body when it opens but removes it only from its own close button:
    // closed any other way (outside tap) the page would stay unscrollable
    showCartDetails(newval) {
      if (!newval && !this.showItemModal) {
        document.body.classList.remove("overflow-hidden");
      }
    },

    showCallPanel(value) {
      console.debug("showCallPanel", value);
      if (value) {
        this.showCallSpecialPanel = false;
      }
    },
  },

  computed: {
    getCartID() {
      return this.cart_uuid ?? "";
    },

    hasCartItems() {
      return this.cart_data?.data?.items ?? false;
    },

    Summary() {
      return this.cart_data?.data?.summary ?? false;
    },

    CartItemsCount() {
      return this.cart_data?.items_count ?? 0;
    },

    CartItemsTotal() {
      return this.cart_data?.data?.total?.value ?? "";
    },

    hasActiveOrders() {
      return this.order_data ? true : false;
    },

    orderInfo() {
      return this.order_data?.order?.order_info ?? null;
    },

    isRequestedBill() {
      const orderinfo = this.order_data?.order?.order_info ?? null;
      if (orderinfo) {
        return orderinfo?.bill_requested;
      }
      return false;
    },

    currentUser() {
      if (!this.userData || typeof this.userData !== "string") {
        return false;
      }

      try {
        const user_data = jwt_decode(this.userData);
        if (user_data && user_data.exp) {
          const currentTime = Math.floor(Date.now() / 1000);
          if (user_data.exp < currentTime) {
            console.warn("JWT token is expired.");
            return false;
          }
        }
        return user_data || false;
      } catch (error) {
        console.error("Invalid JWT token format:", error);
        return false;
      }
    },

    canStillOrder() {
      //console.debug("order_data", this.order_data);
      const orderinfo = this.order_data?.order?.order_info;
      if (orderinfo) {
        return orderinfo?.bill_requested ? false : true;
      }
      return true;
    },

    geOrderTotal() {
      return this.order_data?.summary.find((item) => item.type === "total");
    },

    orderOverAllStatus() {
      return this.order_data?.over_all_status ?? "";
    },

    orderProgressSteps() {
      return this.order_data?.progress_steps ?? [];
    },
  },

  methods: {
    async copyCode(value) {
      console.debug("copyCode", value);
      try {
        await navigator.clipboard.writeText(value);
        this.showToast("Code copied - share it with your table.", "success");
      } catch (err) {
        console.error("Failed to copy: ", err);
      }
    },

    async getTableSession() {
      const tableResp = getFromLocalStorageStore1(
        window.StoreMapName,
        "table_session",
      );
      const table_session = tableResp?.table_session ?? null;

      try {
        const payload = new URLSearchParams({
          session_id: table_session?.session_id ?? "",
          customer_token: table_session?.customer_token ?? "",
        }).toString();
        const response = await axios.post(
          `${api_url}/getTableSession`,
          payload,
          {
            headers: {
              "X-Customer-Token": this.userToken ?? "",
            },
          },
        );
        const results = response.data;
        if (results.code == 1) {
          this.table_session = results.details?.table_session ?? "";
          this.customer_session = results.details?.customer_session ?? "";
          this.current_user = results.details?.current_user ?? "";
          this.isLogin = results.details?.current_user ?? false;
          this.phone_prefix = results.details?.phone_prefix ?? [];
          const redirect = results.details?.redirect ?? null;

          if (redirect) {
            location.href = redirect;
            return;
          }

          this.initPusher();
          if (this.customer_session && this.customer_session.is_host) {
            this.initHostPusher();
          }

          if (!this.isLogin) {
            this.clearCurrentUser();
          }
          await this.loadMenu();
          await this.fetchActiveOrder();
          await this.loadCart();
        } else {
          location.href = `${main_url}/qr/invalid_session?error=${results?.msg}`;
        }
      } catch (error) {
        console.log(error);
      } finally {
      }
    },

    initPusher() {
      if (!this.realtime_enabled) {
        return;
      }

      Pusher.logToConsole = false;
      this.pusher = new Pusher(this.realtime_settings?.key, {
        cluster: this.realtime_settings?.cluster,
      });
      this.channel = this.pusher.subscribe(
        `table-session-${this.table_session?.session_id}`,
      );
      this.channel.bind(this.realtime_settings?.event, (data) => {
        console.debug("receive", data);
        console.debug("notification_type=>", data.notification_type);
        console.debug("customer_session=>", this.customer_session);

        // if (data.notification_type != "silent") {
        //   if (
        //     data.notification_type === "host_added_items" &&
        //     this.customer_session?.is_host
        //   ) {
        //     //
        //   } else {
        //     this.showToast(data?.message, "success", data?.title);
        //   }
        // }

        if (data.notification_type !== "silent") {
          const specialTypes = [
            "host_added_items",
            "host_request_bill",
            "host_bill_cancelled",
          ];
          if (
            specialTypes.includes(data.notification_type) &&
            this.customer_session?.is_host
          ) {
            // Do nothing (skip toast for these types if the user is the host)
          } else {
            this.playSound();
            this.showToast(data?.message, "success", data?.title);
          }
        }

        switch (data.notification_type) {
          case "update_table_request":
            this.call_request_list = [];
            this.call_requested_list = [];
            if (this.$refs.ref_call_request) {
              this.$refs.ref_call_request.fecthCallRequestList();
            }
            break;

          case "host_added_items":
          case "host_request_bill":
          case "host_bill_cancelled":
            if (!this.customer_session?.is_host) {
              this.refresh();
            }
            break;

          case "kot_update_status":
          case "kot_item_voided":
            this.refresh();
            break;

          case "kot_voided":
            this.isOrderVoided = true;
            this.$nextTick(() => {
              this.$refs.ref_void.setTitle(data?.title);
              this.$refs.ref_void.setSubtitle(data?.message);
            });
            break;

          case "payment_confirmed":
            setTimeout(() => {
              location.href = `${main_url}/qr/payment-success/${data?.meta_data?.order_uuid}`;
            }, 800);
            break;
        }
      });
    },

    initHostPusher() {
      console.debug("initHostPusher");
      if (!this.realtime_enabled) {
        return;
      }
      Pusher.logToConsole = false;
      this.pusher_host = new Pusher(this.realtime_settings?.key, {
        cluster: this.realtime_settings?.cluster,
      });
      this.channel_host = this.pusher_host.subscribe(
        this.customer_session?.customer_token,
      );
      this.channel_host.bind(this.realtime_settings?.event, (data) => {
        console.debug("receive host=>", data);
        const notificationType = data.notification_type;
        console.debug("notificationType", notificationType);
        this.showToast(data?.message, "success", data?.title);
        this.playSound();

        switch (notificationType) {
          case "guest_added_items":
            this.refresh();
            break;
          case "guest_join":
            this.refresh();
            break;
        }
      });
    },

    playSound() {
      const audio = document.getElementById("notification-sound");
      if (audio) {
        const volumes = {
          low: 0.3,
          medium: 0.6,
          high: 1.0,
        };
        audio.volume = volumes[this.order_volume] || 1.0;
        audio.currentTime = 0;
        audio.play().catch((e) => {
          console.log(
            "Autoplay blocked. User must interact with the page first.",
          );
        });
      }
    },

    async loadMenu() {
      this.menuLoading = true;
      try {
        const response = await TableOrderApi.getMenu();
        this.categories = response?.data?.category ?? [];
        //this.menuItems = response?.data?.items ?? [];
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
        window.scrollTo({
          top: el.offsetTop - 180,
          behavior: "smooth",
        });
      }
    },

    onClickitem(value) {
      console.debug("onClickitem", value);
      this.showItemModal = !this.showItemModal;
      this.$nextTick(() => {
        value.merchant_id = this.merchant?.merchant_id;
        this.$refs.item_details.ItemShow(value);
      });
    },

    showToast(message, type, title) {
      if (!message) {
        return;
      }
      let options = [];
      if (type == "success") {
        options = {
          position: "center",
          bgColor: "bg-ink-950 text-white border-0",
        };
      }
      this.$refs.ref_alert.showToast(
        title ? title : "",
        message,
        type,
        options,
      );
    },

    afterAddtoCart() {
      this.showItemModal = false;
      console.debug("afterAddtoCart");
      this.loadCart();
      if (this.isRequestedBill) {
        this.fetchActiveOrder();
      }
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

    afterReorder(value) {
      this.userOrdersPanel = false;
      this.cart_uuid = value;
      window.setInLocalStorageStore1(window.StoreMapName, POS_CART_UUID, value);
      this.loadCart();
    },

    async loadCart() {
      try {
        if (this.update_cart) return;
        this.update_cart = true;
        const params = {
          merchant_id: this.merchant_id,
          cart_uuid: this.getCartID,
          transaction_type: this.transaction_type,
          table_uuid: this.table?.table_uuid ?? "",
          payload: this.payload,
        };
        const response = await axios.post(`${this.api_url}/getCart`, params);
        const results = response.data;
        this.cart_data = results.details;

        const cart_uuid = this.cart_data?.cart_uuid;
        if (cart_uuid) {
          this.cart_uuid = cart_uuid;
          window.setInLocalStorageStore1(
            window.StoreMapName,
            POS_CART_UUID,
            cart_uuid,
          );
        }

        if (results.code == 2) {
          this.transaction_type =
            this.cart_data?.transaction_type ?? this.transaction_type;
        } else {
          this.transaction_type =
            this.cart_data?.checkout_data?.transaction_type ??
            this.transaction_type;
        }

        //
      } catch (error) {
        console.debug("error", error);
        this.$refs.ref_alert.showToast("", error, "error");
      } finally {
        this.update_cart = false;
      }
    },

    async afterSendorder(value) {
      console.debug("afterSendorder", value);
      this.showToast(value?.msg, "success");
      this.order_uuid = value?.details?.order_uuid ?? null;

      window.setInLocalStorageStore1(
        window.StoreMapName,
        "order_uuid",
        this.order_uuid,
      );

      await this.fetchActiveOrder();
      await this.loadCart();
    },

    async refresh() {
      await this.fetchActiveOrder();
      await this.loadCart();
    },

    async fetchActiveOrder() {
      //if (!this.order_uuid) return;
      if (!this.table_session?.session_id) return;
      if (this.loading_orders) return;
      this.loading_orders = true;
      try {
        const response = await TableOrderApi.fetchActiveOrder(
          this.table_session.session_id,
        );
        this.order_data = response?.data;
      } catch (error) {
        this.order_uuid = null;
        console.log(error);
      } finally {
        this.loading_orders = false;
      }
    },

    setCalllist(value, value2) {
      this.call_request_list = value;
      this.call_requested_list = value2;
    },

    setRequestedlist(value) {
      this.call_requested_list = value;
    },

    logOut() {
      this.clearCurrentUser();
      this.showUserPanel = false;
      this.clearTableCustomer();
    },

    clearCurrentUser() {
      window.removeFromLocalStorageStore1(window.StoreMapName, "user_token");
      window.removeFromLocalStorageStore1(window.StoreMapName, "user_data");
      this.isLogin = false;
      this.userData = null;
      this.userToken = null;
    },

    afterLogin(value) {
      console.debug("afterLogin", value);
      window.setInLocalStorageStore1(
        window.StoreMapName,
        "user_token",
        value.user_token,
      );

      window.setInLocalStorageStore1(
        window.StoreMapName,
        "user_data",
        value.user_data,
      );

      this.isLogin = true;
      this.userData = value.user_data;
      this.userToken = value.user_token;

      this.refresh();
    },

    afterProfilesaved(value) {
      if (!value) return;
      window.setInLocalStorageStore1(window.StoreMapName, "user_data", value);
      this.userData = value;
    },

    async clearTableCustomer() {
      try {
        axios.post(
          `${this.api_url}/clearTableCustomer`,
          new URLSearchParams({
            customer_token: this.table_session?.customer_token,
          }).toString(),
        );
      } catch (error) {
        console.log(error);
      } finally {
      }
    },

    userMenu(value) {
      this.showUserPanel = false;
      switch (value) {
        case "profile":
          this.userProfilePanel = true;
          break;

        case "orders":
          this.userOrdersPanel = true;
          break;

        case "wallet":
          this.userWalletPanel = true;
          break;

        case "points":
          this.userPointsPanel = true;
          break;

        case "vouchers":
          this.userCouponsPanel = true;
          break;

        case "favorites":
          this.userFavoritePanel = true;
          break;

        case "notifications":
          this.userNotificationsPanel = true;
          break;

        default:
          break;
      }
    },

    afterPayment() {
      // clear session
      window.removeFromLocalStorageStore1(window.StoreMapName, "order_uuid");
      window.removeFromLocalStorageStore1(window.StoreMapName, "table_session");
      window.removeFromLocalStorageStore1(window.StoreMapName, POS_CART_UUID);
    },

    dismissedJoinBanner() {
      this.joinBannerDismiss = true;
      window.setInLocalStorageStore1(
        window.StoreMapName,
        "join_banner_dismissed",
        this.joinBannerDismiss,
      );
    },

    showInvite(value) {
      console.debug("showInvite", value);
      this.showCartDetails = false;
      this.showActiveOrders = false;
      this.showInvitePanel = true;
    },

    showLogin() {
      console.debug("showLogin");
      this.showLoginPanel = true;
    },

    async VoidOrder() {
      this.$refs.ref_loader.modal = true;
      try {
        const response = await axios.post(
          `${this.api_url}/ResetTableSession`,
          new URLSearchParams({
            session_id: this.table_session?.session_id,
          }).toString(),
        );
        const results = response.data;
        if (results.code == 1) {
          this.afterPayment();
          const table_uuid = this.table?.table_uuid ?? "";
          location.href = `${main_url}/qr/start/${table_uuid}`;
        } else {
          this.showToast(results.msg, "error");
        }
      } catch (error) {
        console.log(error);
      } finally {
        this.$refs.ref_loader.modal = false;
      }
    },

    //
  },
}).mount("#table-order-app");
