window.App = Vue.createApp({
  data() {
    return {
      data: [],
      loading: false,
      api_url: typeof api_url !== "undefined" ? api_url : "",
      order_uuid: typeof order_uuid !== "undefined" ? order_uuid : "",
      payment_token: typeof payment_token !== "undefined" ? payment_token : "",
      payment_succes_url:
        typeof payment_succes_url !== "undefined" ? payment_succes_url : "",
      pollTimer: null,
      pollAttempts: 0,
      maxPollAttempts: 20, // 20 checks, 2 seconds apart
      timed_out: false,
      error: "",
    };
  },
  mounted() {
    // Start polling when the app mounts
    this.startPolling();
  },
  unmounted() {
    // Prevent memory leaks if the user navigates away
    this.stopPolling();
  },
  methods: {
    startPolling() {
      // Execute immediately on load, then set up 2-second interval
      this.fetchOrder();
      this.pollTimer = setInterval(() => {
        if (this.pollAttempts >= this.maxPollAttempts) {
          this.stopPolling();
          this.timed_out = true;
          return;
        }
        this.fetchOrder();
      }, 2000);
    },
    checkAgain() {
      this.timed_out = false;
      this.error = "";
      this.pollAttempts = 0;
      this.startPolling();
    },
    stopPolling() {
      if (this.pollTimer) {
        clearInterval(this.pollTimer);
        this.pollTimer = null;
      }
    },
    async fetchOrder() {
      if (this.loading) return;
      this.loading = true;
      this.pollAttempts++;

      try {
        const timestamp = Date.now();
        const response = await axios.post(
          `${this.api_url}/phoneOrder?_t=${timestamp}`,
          new URLSearchParams({
            order_uuid: this.order_uuid,
            payment_token: this.payment_token,
          }).toString(),
        );
        const results = response.data;

        if (results.code == 1) {
          this.data = results.details?.data?.order?.order_info;
          const payment_status = this.data?.payment_status ?? null;
          if (payment_status === "paid") {
            this.stopPolling();
            location.href = this.payment_succes_url;
          }
        } else {
          this.stopPolling();
          this.error = results.msg;
        }
      } catch (error) {
        this.stopPolling();
        this.timed_out = true;
      } finally {
        this.loading = false;
      }
    },
  },
}).mount("#verify-payment");
