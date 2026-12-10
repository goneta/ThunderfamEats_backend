window.CartDetails = {
  template: "#xtemplate_cart_details",
  props: [
    "cart_data",
    "api",
    "cart_uuid",
    "loading",
    "session_id",
    "order_uuid",
    "customer_token",
    "customer_session",
    "checkout_disabled",
    "proceed_checkout",
    "clear_cart",
    "edit_items",
  ],

  data() {
    return {
      modal: false,
      order_tyming: "now",
      create_kot: true,
      table_required: true,
      transaction_type: null,
      confirm_clear: false,
    };
  },

  components: {
    loader: window.utilitiesModal,
  },

  watch: {
    modal(newval) {
      if (newval) {
        document.body.classList.add("overflow-hidden");
      } else {
        document.body.classList.remove("overflow-hidden");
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

    canSubmit() {
      return this.cart_data?.data?.items ? true : false;
    },
  },

  mounted() {
    if (this.cart_data) {
      this.transaction_type =
        this.cart_data?.checkout_data?.transaction_type ?? "";
    }
    this.modal = true;
  },

  methods: {
    closeModal() {
      console.debug("closeModal");
      this.modal = !this.modal;
      this.$emit("close");
    },

    addCartQty(itemQty, item) {
      itemQty++;
      this.updateCartQty(itemQty, item);
    },

    lessCartQty(itemQty, item) {
      itemQty--;
      if (itemQty > 0) {
        this.updateCartQty(itemQty, item);
      } else {
        this.removeCartItem(item.cart_row);
      }
    },

    async updateCartQty(itemQty, item) {
      try {
        const params = new URLSearchParams({
          cart_uuid: this.getCartID,
          row: item.cart_row,
          item_qty: itemQty,
        }).toString();
        const response = await axios.post(
          `${this.api}/updateCartItems`,
          params,
        );
        const results = response.data;
        if (results.code == 1) {
          this.loadCart();
        } else {
          this.$refs.ref_alert.showToast("", results.msg, "error");
        }
      } catch (error) {
        this.$refs.ref_alert.showToast("", error, "error");
      } finally {
      }
    },

    async removeCartItem(cart_row) {
      try {
        const params = new URLSearchParams({
          cart_uuid: this.getCartID,
          row: cart_row,
        }).toString();
        const response = await axios.post(`${this.api}/removeCartItem`, params);
        const results = response.data;
        if (results.code == 1) {
          this.loadCart();
        } else {
          this.$refs.ref_alert.showToast("", results.msg, "error");
        }
      } catch (error) {
        this.$refs.ref_alert.showToast("", error, "error");
      } finally {
      }
    },

    loadCart() {
      this.$emit("loadCart");
    },

    SubmitOrder() {
      console.debug("SubmitOrder");
      console.debug("order_uuid", this.order_uuid);
      if (this.order_uuid) {
        this.SubmitNewKot();
      } else {
        this.SendOrder("kot");
      }
    },

    async SendOrder(flow_status) {
      try {
        this.$refs.ref_loading.modal = true;
        const params = new URLSearchParams({
          flow_status: flow_status,
          cart_uuid: this.getCartID,
          transaction_type: this.transaction_type,
          whento_deliver: this.order_tyming,
          create_kot: this.create_kot == true ? 1 : 0,
          table_required: this.table_required == true ? 1 : 0,
          session_id: this.session_id ?? "",
          customer_token: this.customer_token,
        }).toString();
        const response = await axios.post(`${this.api}/SendOrder`, params);
        const results = response.data;
        console.debug("results", results);
        if (results.code == 1) {
          this.modal = false;
          this.$emit("close");
          this.$emit("afterSendorder", results);
        } else {
          this.$emit("showToast", results.msg, "error");
        }
      } catch (error) {
        this.$emit("showToast", error, "error");
      } finally {
        this.$refs.ref_loading.modal = false;
      }
    },

    async SubmitNewKot() {
      try {
        this.$refs.ref_loading.modal = true;
        const params = new URLSearchParams({
          cart_uuid: this.getCartID,
          //order_uuid: this.order_uuid,
          session_id: this.session_id ?? "",
          customer_token: this.customer_token,
        }).toString();
        const response = await axios.post(`${this.api}/SubmitNewKot`, params);
        const results = response.data;
        console.debug("results", results);
        if (results.code == 1) {
          this.modal = false;
          this.$emit("close");
          this.$emit("refresh");
          this.$emit("showToast", results.msg, "success");
        } else {
          this.$emit("showToast", results.msg, "error");
        }
        this.$emit("afterSubmitnewkot", results);
      } catch (error) {
        this.$emit("showToast", error, "error");
      } finally {
        this.$refs.ref_loading.modal = false;
      }
    },

    //
  },

  //
};
