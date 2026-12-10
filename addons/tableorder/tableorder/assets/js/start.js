window.StoreMapName = "TableOrderStore";
const POS_CART_UUID = "tableorder_cart_uuid";

window.App = Vue.createApp({
  data() {
    return {
      loading: false,
      api: typeof api_url !== "undefined" ? api_url : "",
      main_url: typeof main_url !== "undefined" ? main_url : "",
      qr_url: typeof qr_url !== "undefined" ? qr_url : "",
      table_id: typeof table_id !== "undefined" ? table_id : "",
      merchant_id: typeof merchant_id !== "undefined" ? merchant_id : "",
    };
  },

  mounted() {
    this.createTableSession();
    lucide.createIcons();
  },

  updated() {
    lucide.createIcons();
  },

  components: {
    "notification-alert": window.utilitiesAlert,
  },

  methods: {
    async createTableSession() {
      if (this.loading) return;
      this.loading = true;

      try {
        const tableResp = getFromLocalStorageStore1(
          window.StoreMapName,
          "table_session",
        );
        console.debug("tableResp", tableResp);
        const table_session = tableResp?.table_session ?? null;

        const response = await axios.post(
          `${this.api}/createTableSession`,
          new URLSearchParams({
            session_id: table_session?.session_id ?? "",
            customer_token: table_session?.customer_token ?? "",
            table_id: this.table_id,
            merchant_id: this.merchant_id,
          }).toString(),
        );
        const results = response.data;
        // console.debug("results", results.details);
        // return;
        if (results.code == 1) {
          //const table_session = results.details?.table_session;
          const redirect = results.details?.redirect;
          console.debug("redirect", redirect);
          if (redirect) {
            location.href = redirect;
          } else {
            window.removeFromLocalStorageStore1(
              window.StoreMapName,
              POS_CART_UUID,
            );
            window.setInLocalStorageStore1(
              window.StoreMapName,
              "table_session",
              results.details,
            );
            //location.href = `${main_url}/${qr_url}`;
            window.location.replace(`${main_url}/${qr_url}`);
          }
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
}).mount("#start-app");
