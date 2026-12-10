// Universal QR checkout, last step "Place Order": a review of what the customer chose, then the
// order. The server re-checks everything (cart, customer details, payment choice, opening hours);
// this screen only shows the result. Phase scope: Pay Later orders go to the kitchen at once.
window.universalPlaceOrder = {
  template: "#xtemplate_universal_place_order",
  props: ["api", "cart_uuid", "cart_data", "service", "services", "customer", "can_edit_customer", "payment", "labels", "user_token"],

  components: {
    "universal-adjustments": window.universalAdjustments,
  },

  data() {
    return {
      choosing_service: false,
      loading: false,
      placed: null,
    };
  },

  computed: {
    items() {
      return this.cart_data?.data?.items ?? [];
    },

    summary() {
      return this.cart_data?.data?.summary ?? [];
    },

    total() {
      return this.cart_data?.data?.total?.value ?? "";
    },

    payNow() {
      return this.payment?.timing === "now";
    },

    payWallet() {
      return this.payNow && this.payment?.method === "wallet";
    },

    payCounter() {
      return this.payNow && this.payment?.method === "counter";
    },

    canPlace() {
      return !this.loading && this.items.length > 0 && !!this.payment?.timing;
    },

    trackUrl() {
      const token = this.placed?.tracking_token;
      let base = "";
      try {
        base = JSON.parse(window.universal_config)?.status_url ?? "";
      } catch (e) {}
      return token && base ? base + token : "";
    },

    queueText() {
      const n = Number(this.placed?.queue_number ?? 0);
      return n > 0 ? String(n).padStart(3, "0") : "";
    },
  },

  methods: {
    pickService(code) {
      this.choosing_service = false;
      this.$emit("changeService", code);
    },

    async placeOrder() {
      if (!this.canPlace) return;
      this.loading = true;
      let leaving = false;
      try {
        // a logged in customer's token makes the order theirs
        const headers = this.$root.userToken ? { "X-Customer-Token": this.$root.userToken } : {};
        const response = await axios.post(`${this.api}/universalPlaceOrder`, {
          cart_uuid: this.cart_uuid,
        }, { headers });
        const results = response.data;
        if (results.code == 1) {
          this.$emit("placed", results.details);
          // Pay Now: the order waits for its payment, so the customer goes to the payment page
          // (the button stays busy until the browser has left)
          if (results.details?.pay_url) {
            leaving = true;
            window.location.href = results.details.pay_url;
            return;
          }
          this.placed = results.details;
          this.$root.showToast(results.msg, "success");
        } else {
          if (/user token/i.test(results.msg ?? "")) {
            this.$root.expireAccount();
          } else if (results.details?.reason === "order_type_unavailable") {
            this.$root.chooseOrderTypeAgain(results.msg);
          } else {
            this.$root.showToast(results.msg, "error");
          }
        }
      } catch (error) {
        this.$root.showToast(error?.message ?? String(error), "error");
      } finally {
        if (!leaving) {
          this.loading = false;
        }
      }
    },
  },
};
