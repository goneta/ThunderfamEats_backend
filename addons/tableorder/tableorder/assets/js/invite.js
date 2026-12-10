window.StoreMapName = "TableOrderStore";

window.App = Vue.createApp({
  data() {
    return {
      loading: false,
      customer_name: "",
      api: typeof api_url !== "undefined" ? api_url : "",
      main_url: typeof main_url !== "undefined" ? main_url : "",
      invite_token: typeof invite_token !== "undefined" ? invite_token : "",
      qr_url: typeof qr_url !== "undefined" ? qr_url : "",
      errors: {
        customer_name: "",
      },
    };
  },

  mounted() {
    lucide.createIcons();
    this.$nextTick(() => {
      if (this.$refs.customer_name) {
        this.$refs.customer_name.focus();
      }
    });
  },

  updated() {
    lucide.createIcons();
  },

  components: {
    "notification-alert": window.utilitiesAlert,
  },

  methods: {
    validateForm() {
      this.errors.customer_name = "";

      if (!this.customer_name || !this.customer_name.trim()) {
        this.errors.customer_name = "Please enter your name.";
        return false;
      }

      if (this.customer_name.trim().length < 2) {
        this.errors.customer_name = "Name must be at least 2 characters.";
        return false;
      }

      return true;
    },

    async JoinTable() {
      if (!this.validateForm()) return;

      if (this.loading) return;
      this.loading = true;
      try {
        const response = await axios.post(
          `${this.api}/Join`,
          new URLSearchParams({
            customer_name: this.customer_name,
            invite_token: this.invite_token,
          }).toString(),
        );
        const results = response.data;
        console.debug("results", results.details);
        if (results.code == 1) {
          window.setInLocalStorageStore1(
            window.StoreMapName,
            "table_session",
            results.details,
          );
          location.href = `${main_url}/${qr_url}`;
        } else {
          this.$refs.ref_alert.showToast("", results.msg, "error");
        }
      } catch (error) {
        console.debug("error", error);
        this.$refs.ref_alert.showToast("", error, "error");
      } finally {
        this.loading = false;
      }
    },
  },
}).mount("#join-app");
