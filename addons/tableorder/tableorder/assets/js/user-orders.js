window.userOrders = {
  template: "#xtemplate_user_orders",
  props: ["api", "user_token", "cart_uuid", "transaction_type"],

  data() {
    return {
      loading: false,
      data: [],
      current_page: 1,
      page_size: 10,
      sortKey: "o.order_id",
      sortOrder: "DESC",
      total_pages: 0,
      reloading: false,

      order_uuid: null,
      order_loading: false,
      order_data: [],

      order_again_loading: false,
      showReceipt: false,
    };
  },

  components: {
    loader: window.utilitiesModal,
    "bottom-sheet": window.bottomSheet,
    receipt: window.Receipt,
  },

  mounted() {
    lucide.createIcons();
    this.fetchRows(1);
  },

  updated() {
    lucide.createIcons();
  },

  computed: {
    displayedPages() {
      const current = this.current_page;
      const total = this.total_pages;
      const range = 1;
      let start = Math.max(1, current - range);
      let end = Math.min(total, current + range);
      const pages = [];
      for (let i = start; i <= end; i++) {
        pages.push(i);
      }
      return pages;
    },

    order_info() {
      return this.order_data?.order?.order_info ?? null;
    },

    TableInfo() {
      return this.order_data?.order_table_data ?? null;
    },

    KOTdetails() {
      return this.order_data?.kot_details ?? null;
    },

    KOTdetails2() {
      return this.order_data?.kot_details[0] ?? null;
    },

    hasOrders() {
      return this.order_data?.items?.length > 0 ? true : false;
    },
  },

  methods: {
    async fetchRows(page, reloading) {
      if (reloading) {
        if (!reloading) return;
        this.reloading = true;
      } else {
        if (this.loading) return;
        this.loading = true;
      }
      try {
        const payload = {
          page: page,
          page_size: this.page_size,
          sortKey: this.sortKey,
          sortOrder: this.sortOrder,
        };
        const response = await axios.get(`${this.api}/Orders`, {
          params: payload,
          headers: {
            "X-Customer-Token": this.user_token,
          },
        });
        const results = response.data;
        this.data = results.details;
        this.current_page = results.details.current_page;
        this.total_pages = results.details.total_pages;
      } catch (error) {
        console.debug("error", error);
      } finally {
        this.loading = false;
        this.reloading = false;
      }
    },

    resetPage() {
      this.current_page = 1;
      this.total_pages = 0;
    },

    PaginateTo(value) {
      this.fetchRows(value, true);
    },

    async getOrder(value) {
      this.order_uuid = value;

      if (this.order_loading) return;
      this.order_loading = true;
      this.reloading = true;
      try {
        const payload = new URLSearchParams({
          order_uuid: this.order_uuid,
        }).toString();
        //   const response = await axios.post(
        //   `${this.api_url}/fetchOrder`,
        //   new URLSearchParams({
        //     order_uuid: this.order_uuid,
        //   }).toString(),
        // );
        const response = await axios.post(`${this.api}/fetchOrder`, payload, {
          headers: {
            "X-Customer-Token": this.user_token,
          },
        });
        const results = response.data;
        this.order_data = results.details?.data;
      } catch (error) {
        console.debug("error", error);
      } finally {
        this.order_loading = false;
        this.reloading = false;
      }
    },

    async orderAgain() {
      if (this.order_again_loading) return;
      this.order_again_loading = true;
      try {
        const payload = {
          cart_uuid: this.cart_uuid,
          order_uuid: this.order_uuid,
          transaction_type: this.transaction_type,
        };
        const response = await axios.get(`${this.api}/reOrder`, {
          params: payload,
          headers: {
            "X-Customer-Token": this.user_token,
          },
        });
        const results = response.data;
        console.debug("results", results);
        this.$emit("afterReorder", results.details.cart_uuid);
      } catch (error) {
        console.debug("error", error);
      } finally {
        this.order_again_loading = false;
      }
    },

    viewReceipt() {
      this.showReceipt = true;
      console.debug("viewReceipt", this.order_info);
    },

    //
  },
};
