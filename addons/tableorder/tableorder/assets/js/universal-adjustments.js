// Universal QR, Review screen: VOUCHER / COUPON, ADD A TIP and USE YOUR POINTS, the same three blocks the table page
// has on its order screen, but applied to the cart (the order does not exist yet). Each block is offered only when
// the restaurant / website has it on; the server decides and checks everything again at Place Order.
window.universalAdjustments = {
  template: "#xtemplate_universal_adjustments",
  props: ["api", "cart_uuid", "user_token"],

  data() {
    return {
      data: null,
      busy: "",
      voucher_code: "",
      custom_open: false,
      custom_tip: "",
      points_open: false,
      points: "",
      points_id: null,
    };
  },

  computed: {
    voucher() {
      return this.data?.voucher ?? { enabled: false };
    },
    tip() {
      return this.data?.tip ?? { enabled: false, list: [] };
    },
    pts() {
      return this.data?.points ?? { enabled: false };
    },
    // nothing to offer: the whole block stays away
    any() {
      return !!(this.voucher.enabled || this.tip.enabled || this.pts.enabled);
    },
    headers() {
      return this.user_token ? { "X-Customer-Token": this.user_token } : {};
    },
  },

  created() {
    this.load();
  },

  watch: {
    cart_uuid() {
      this.load();
    },
    user_token() {
      this.load();
    },
  },

  methods: {
    async post(action, payload = {}) {
      const response = await axios.post(
        `${this.api}/${action}`,
        { cart_uuid: this.cart_uuid, ...payload },
        { headers: this.headers },
      );
      return response.data;
    },

    async load() {
      if (!this.cart_uuid) return;
      try {
        const results = await this.post("universalAdjustments");
        this.data = results.code == 1 ? results.details : null;
      } catch (error) {
        this.data = null;
      }
    },

    // one action: the toast says the result, then the list and the cart summary are refreshed
    async run(key, action, payload) {
      if (this.busy) return false;
      this.busy = key;
      try {
        const results = await this.post(action, payload);
        if (results.code == 1) {
          this.$root.showToast(results.msg, "success");
          await this.load();
          this.$emit("changed");
          return true;
        }
        this.$root.showToast(results.msg, "error");
      } catch (error) {
        this.$root.showToast(error?.message ?? String(error), "error");
      } finally {
        this.busy = "";
      }
      return false;
    },

    async applyVoucher() {
      const code = this.voucher_code.trim();
      if (!code) {
        this.$root.showToast(this.$root.labels_checkout?.voucher_required || "Voucher is required", "error");
        return;
      }
      if (await this.run("voucher", "universalApplyVoucher", { voucher_code: code })) this.voucher_code = "";
    },

    async setTip(item) {
      if (item.price === "fixed") {
        this.custom_open = !this.custom_open;
        return;
      }
      this.custom_open = false;
      await this.run("tip", "universalSetTip", { tip_value: item.price, tip_type: item.tip_type ?? "fixed" });
    },

    async addCustomTip() {
      const value = parseFloat(this.custom_tip);
      if (!(value > 0)) {
        this.$root.showToast(this.$root.labels_checkout?.tip_required || "Tips must be greater than zero", "error");
        return;
      }
      if (await this.run("tip", "universalSetTip", { tip_value: value, tip_type: "fixed" })) {
        this.custom_tip = "";
        this.custom_open = false;
      }
    },

    isTipApplied(item) {
      const applied = this.tip.applied?.value;
      return !!applied && item.price !== "fixed" && Math.abs(Number(item.price) - Number(applied)) < 0.005;
    },

    async applyPoints() {
      const payload = this.pts.use_thresholds ? { points_id: this.points_id } : { points: this.points };
      if (this.pts.use_thresholds ? !this.points_id : !(parseFloat(this.points) > 0)) {
        this.$root.showToast(this.$root.labels_checkout?.points_required || "Please choose the points to use", "error");
        return;
      }
      if (await this.run("points", "universalApplyPoints", payload)) {
        this.points_open = false;
        this.points = "";
        this.points_id = null;
      }
    },

    remove(type) {
      return this.run("remove-" + type, "universalRemoveAdjustment", { type });
    },
  },
};
