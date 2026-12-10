window.App = Vue.createApp({
  data() {
    return {
      loading: false,
      data: [],
      api_url: typeof api_url !== "undefined" ? api_url : "",
      order_uuid: typeof order_uuid !== "undefined" ? order_uuid : "",
      payment_token: typeof payment_token !== "undefined" ? payment_token : "",
      showReceipt: false,
      error: "",
    };
  },

  components: {
    "bottom-sheet": window.bottomSheet,
    receipt: window.Receipt,
  },

  mounted() {
    this.fetchOrder();
  },

  methods: {
    async fetchOrder() {
      if (this.loading) return;
      this.loading = true;
      try {
        const response = await axios.post(
          `${this.api_url}/phoneOrder`,
          new URLSearchParams({
            order_uuid: this.order_uuid,
            payment_token: this.payment_token,
          }).toString(),
        );
        const results = response.data;
        if (results.code == 1) {
          this.data = results.details?.data;
        } else {
          this.error = results.msg;
        }
      } catch (error) {
      } finally {
        this.loading = false;
      }
    },

    viewReceipt() {
      this.showReceipt = true;
    },
  },
}).mount("#payment-success");
