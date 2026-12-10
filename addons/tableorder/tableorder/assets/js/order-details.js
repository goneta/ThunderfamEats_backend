window.orderDetails = {
  template: "#xtemplate_order_details",
  props: [
    "data",
    "loading",
    "order_uuid",
    "settings",
    "transaction_type",
    "loading_orders",
    "user_token",
    "table_session",
    "customer_session",
    "progress_steps",
  ],

  components: {
    "relative-time": window.relativeTime,
    "confirm-cancelbillrequest": window.utilityConfirm,
    "confirm-addmoreitems": window.utilityConfirm,
    loader: window.utilitiesModal,
    "bottom-sheet": window.bottomSheet,
  },

  data() {
    return {
      payment_type: "counter",
      request_bill_loading: false,
      request_bill_success: false,
      cancel_bill_loading: false,
      isCancelBillRequest: false,
      isAddmoreItems: false,

      loading_voucher: false,
      voucher_code: "",

      loading_tip: false,
      enabled_custom_tip: false,
      custom_tip: null,
      loading_custom_tip: false,
      loading_adjustment: {
        tip: false,
        voucher: false,
      },

      pts_redeem_enabled: false,

      pointsModal: false,
      pts_data: [],
      points_loading: false,
      points_id: null,

      points: 0,
      redeem_pts_loading: false,
      pay_loading_wallet: false,
      showPaymentSection: true,
    };
  },

  watch: {
    data(newval) {
      console.debug(newval);
    },
  },

  mounted() {
    lucide.createIcons();
    const orderinfo = this.data?.order?.order_info;
    if (orderinfo) {
      this.request_bill_success = orderinfo?.bill_requested;
    }
  },

  updated() {
    lucide.createIcons();
  },

  computed: {
    isHost() {
      return this.customer_session?.is_host ?? false;
    },

    ifShowPoints() {
      if (!this.user_token) {
        return false;
      }
      if (this.settings?.points_enabled) {
        return true;
      }
      return false;
    },

    showWallet() {
      if (!this.user_token) {
        return false;
      }
      if (this.settings?.wallet_enabled) {
        return true;
      }
      return false;
    },

    order_info() {
      return this.data?.order?.order_info ?? null;
    },

    TableInfo() {
      return this.data?.order_table_data ?? null;
    },

    KOTdetails() {
      return this.data?.kot_details ?? null;
    },

    KOTdetails2() {
      return this.data?.kot_details[0] ?? null;
    },

    hasOrders() {
      return this.data?.items?.length > 0 ? true : false;
    },

    canRedeemPts() {
      if (this.settings?.points_use_thresholds) {
        return this.points_id ? true : false;
      } else {
        return this.points > 0 ? true : false;
      }
    },

    geOrderTotal() {
      return this.data?.summary.find((item) => item.type === "total");
    },

    isInsufficientBalance() {
      const balance = this.data?.wallet_balance?.raw ?? 0;
      const total = this.geOrderTotal?.raw ?? 0;
      return balance < total;
    },
  },

  methods: {
    async requestBill() {
      if (this.request_bill_loading) return true;
      this.request_bill_loading = true;
      try {
        const request = new URLSearchParams({
          order_uuid: this.order_uuid,
          session_id: this.table_session?.session_id,
        }).toString();
        const response = await axios.post(`${api_url}/requestBill`, request);
        const results = response.data;
        if (results.code == 1) {
          this.request_bill_success = true;
          this.$emit("refresh");
        } else {
          this.request_bill_success = false;
          this.$emit("showToast", results.msg, "error");
        }
      } catch (error) {
        this.$emit("showToast", error, "error");
      } finally {
        this.request_bill_loading = false;
      }
    },

    async cancelBillRequest() {
      this.isCancelBillRequest = false;
      if (this.cancel_bill_loading) return;
      this.cancel_bill_loading = true;
      try {
        const request = new URLSearchParams({
          order_uuid: this.order_uuid,
          session_id: this.table_session?.session_id,
        }).toString();
        const response = await axios.post(
          `${api_url}/cancelBillRequest`,
          request,
        );
        const results = response.data;
        if (results.code == 1) {
          this.request_bill_success = false;
          this.$emit("showToast", results.msg, "success");
          this.$emit("refresh");
        } else {
          this.$emit("showToast", results.msg, "error");
        }
      } catch (error) {
        this.$emit("showToast", error, "error");
      } finally {
        this.cancel_bill_loading = false;
      }
    },

    addMoreItems() {
      console.debug("addMoreItems", this.request_bill_success);
      if (this.request_bill_success) {
        this.isAddmoreItems = true;
      } else {
        this.$emit("close");
      }
    },

    async addMoreAndCancel() {
      this.$refs.ref_loading.modal = true;
      this.isAddmoreItems = false;
      try {
        const request = new URLSearchParams({
          order_uuid: this.order_uuid,
        }).toString();
        const response = await axios.post(
          `${api_url}/cancelBillRequest`,
          request,
        );
        const results = response.data;
        if (results.code == 1) {
          this.request_bill_success = false;
          this.$emit("close");
          this.$emit("refresh");
        } else {
          this.$emit("showToast", results.msg, "error");
        }
      } catch (error) {
        this.$emit("showToast", error, "error");
      } finally {
        this.$refs.ref_loading.modal = false;
      }
    },

    async applyPromoCode() {
      console.debug("applyPromoCode");

      if (!this.voucher_code) {
        this.$emit("showToast", "Voucher is required", "error");
        return;
      }

      if (this.loading_voucher) return;
      this.loading_voucher = true;

      try {
        const request = new URLSearchParams({
          order_uuid: this.order_uuid,
          voucher_code: this.voucher_code,
          transaction_type: this.transaction_type,
        }).toString();
        const response = await axios.post(`${api_url}/applyPromoCode`, request);
        const results = response.data;
        if (results.code == 1) {
          this.voucher_code = "";
          this.$emit("showToast", results.msg, "success");
          this.$emit("refresh");
        } else {
          this.$emit("showToast", results.msg, "error");
        }
      } catch (error) {
        this.$emit("showToast", error, "error");
      } finally {
        this.loading_voucher = false;
      }
    },

    async setTip(value) {
      const tip_value = value?.price ?? 0;
      const tip_type = value?.tip_type ?? "fixed";
      if (tip_value == "fixed") {
        this.enabled_custom_tip = !this.enabled_custom_tip;
        return;
      }

      value.loading = true;

      if (this.loading_tip) return;
      this.loading_tip = true;

      try {
        const request = new URLSearchParams({
          order_uuid: this.order_uuid,
          tip_value: tip_value,
          tip_type: tip_type,
        }).toString();
        const response = await axios.post(`${api_url}/addTip`, request);
        const results = response.data;
        if (results.code == 1) {
          this.$emit("showToast", results.msg, "success");
          this.$emit("refresh");
        } else {
          this.$emit("showToast", results.msg, "error");
        }
      } catch (error) {
        this.$emit("showToast", error, "error");
      } finally {
        this.loading_tip = false;
        value.loading = false;
      }
    },

    async addCustomTip() {
      if (this.loading_custom_tip) return;
      this.loading_custom_tip = true;

      try {
        const request = new URLSearchParams({
          order_uuid: this.order_uuid,
          tip_value: parseFloat(this.custom_tip),
          tip_type: "fixed",
        }).toString();
        const response = await axios.post(`${api_url}/addTip`, request);
        const results = response.data;
        if (results.code == 1) {
          this.custom_tip = null;
          this.enabled_custom_tip = false;
          this.$emit("showToast", results.msg, "success");
          this.$emit("refresh");
        } else {
          this.$emit("showToast", results.msg, "error");
        }
      } catch (error) {
        this.$emit("showToast", error, "error");
      } finally {
        this.loading_custom_tip = false;
      }
    },

    async removeAdjustment(value) {
      console.debug("removeAdjustment", value);
      this.loading_adjustment.tip = true;

      try {
        const request = new URLSearchParams({
          order_uuid: this.order_uuid,
          promotype: value,
        }).toString();
        const response = await axios.post(
          `${api_url}/removeAdjustment`,
          request,
        );
        const results = response.data;
        if (results.code == 1) {
          this.custom_tip = null;
          this.enabled_custom_tip = false;
          //this.$emit("showToast", results.msg, "success");
          this.$emit("refresh");
        } else {
          this.$emit("showToast", results.msg, "error");
        }
      } catch (error) {
        this.$emit("showToast", error, "error");
      } finally {
        this.loading_adjustment.tip = false;
      }
    },

    async showPoints() {
      this.points = 0;
      this.points_id = null;
      this.pointsModal = !this.pointsModal;
      if (this.points_loading) return;
      this.points_loading = true;
      try {
        const response = await axios.get(`${api_url}/PointsThreshold`);
        const results = response.data;
        if (results.code == 1) {
          this.pts_data = results.details?.data ?? [];
        } else {
          this.pts_data = [];
        }
      } catch (error) {
      } finally {
        this.points_loading = false;
      }
    },

    async RedeemPoints() {
      if (this.redeem_pts_loading) return;
      this.redeem_pts_loading = true;

      try {
        const payload = new URLSearchParams({
          order_uuid: this.order_uuid,
          points_id: this.points_id,
          points: this.points,
        }).toString();
        const response = await axios.post(`${api_url}/RedeemPoints`, payload, {
          headers: {
            "X-Customer-Token": this.user_token,
          },
        });
        const results = response.data;
        if (results.code == 1) {
          this.pointsModal = false;
          this.$emit("refresh");
        } else {
          this.$emit("showToast", results.msg, "error");
        }
      } catch (error) {
        console.debug("error", error);
      } finally {
        this.redeem_pts_loading = false;
      }
    },

    async payWithWallet() {
      console.debug("payWithWallet");
      if (this.pay_loading_wallet) return;
      this.pay_loading_wallet = true;

      try {
        const payload = new URLSearchParams({
          order_uuid: this.order_uuid,
          session_id: this.table_session?.session_id ?? "",
          customer_token: this.table_session?.customer_token ?? "",
        }).toString();
        const response = await axios.post(
          `${api_url}/payOrderWithWallet`,
          payload,
          {
            headers: {
              "X-Customer-Token": this.user_token,
            },
          },
        );
        const results = response.data;
        if (results.code == 1) {
          //this.$emit("afterPayment");
          location.href = `${main_url}/${qr_url}/payment-success?order_uuid=${this.order_uuid}`;
        } else {
          this.$emit("showToast", results.msg, "error");
        }
      } catch (error) {
        console.debug("error", error);
      } finally {
        this.pay_loading_wallet = false;
      }
    },

    payOnline() {
      console.debug("payOnline", this.order_uuid);
      location.href = `${main_url}/qr/pay/${this.order_uuid}`;
    },

    //
  },
};
