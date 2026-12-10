// Universal QR checkout, step "Payment": only used when the customer has something to choose
// (service.payment.choice): Pay Now or Pay Later, and for Pay Now the enabled Payment Methods
// (online payment page, or paying at the counter where the order waits for the POS payment).
// With nothing to choose the app skips this sheet.
// The server checks the choice again against the same settings.
window.universalPayment = {
  template: "#xtemplate_universal_payment",
  props: ["api", "cart_uuid", "service", "total", "labels", "wallet", "total_raw", "user_token"],

  data() {
    return {
      timing: "",
      method: "",
      loading: false,
    };
  },

  watch: {
    // an old error is no longer true once the customer picks something
    timing() {
      this.pickSingleMethod();
    },
  },

  computed: {
    timings() {
      return this.service?.payment?.timings ?? [];
    },
    // Payment Methods of Pay Now, only the ones enabled in the Universal QR settings
    methods() {
      return this.service?.payment?.methods ?? [];
    },
    // the wallet cannot cover the order (when its balance is known)
    walletShort() {
      return !!this.wallet && Number(this.wallet.balance_raw) < Number(this.total_raw);
    },
    // nothing can be offered, for example the matching payment method is switched off
    noMethod() {
      return this.timings.length === 0;
    },
  },

  created() {
    this.timing = this.timings.length === 1 ? this.timings[0] : "";
    this.pickSingleMethod();
  },

  methods: {
    pickSingleMethod() {
      if (this.methods.length === 1) {
        this.method = this.methods[0];
      } else if (!this.methods.includes(this.method)) {
        this.method = "";
      }
    },

    async submit() {
      if (this.loading) return;
      const l = this.labels ?? {};
      if (this.noMethod) {
        this.$root.showToast(l.no_method, "error");
        return;
      }
      if (!this.timing) {
        this.$root.showToast(l.timing_required, "error");
        return;
      }
      if (this.timing === "now" && this.method === "wallet" && this.walletShort) {
        this.$root.showToast(l.wallet_short, "error");
        return;
      }

      this.loading = true;
      try {
        const response = await axios.post(`${this.api}/universalSavePayment`, {
          cart_uuid: this.cart_uuid,
          timing: this.timing,
          method: this.timing === "now" ? this.method : "",
        }, { headers: this.user_token ? { "X-Customer-Token": this.user_token } : {} });
        const results = response.data;
        if (results.code == 1) {
          this.$emit("saved", results.details);
        } else if (results.details?.reason === "order_type_unavailable") {
          this.$root.chooseOrderTypeAgain(results.msg);
        } else {
          this.$root.showToast(results.msg, "error");
        }
      } catch (error) {
        this.$root.showToast(error?.message ?? String(error), "error");
      } finally {
        this.loading = false;
      }
    },
  },
};
