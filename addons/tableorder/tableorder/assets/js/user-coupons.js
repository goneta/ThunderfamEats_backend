window.userCoupons = {
  template: "#xtemplate_user_coupons",
  props: ["api", "user_token"],

  data() {
    return {
      loading: false,
      data: [],
      current_page: 1,
      page_size: 10,
      sortKey: "DESC",
      sortOrder: "order_id",
      total_pages: 0,
      reloading: false,
    };
  },

  mounted() {
    lucide.createIcons();
    this.fetchRows(1);
  },

  updated() {
    lucide.createIcons();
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
        const payload = {};
        const response = await axios.get(`${this.api}/Promo`, {
          params: payload,
        });
        const results = response.data;
        this.data = results.details?.data ?? [];
      } catch (error) {
        console.debug("error", error);
      } finally {
        this.loading = false;
        this.reloading = false;
      }
    },

    async copyVoucherCode(code) {
      try {
        await navigator.clipboard.writeText(code);
        this.$emit(
          "showToast",
          "Code copied - paste it at checkout.",
          "success",
        );
      } catch (err) {
        console.error("Failed to copy: ", err);
      }
    },
  },
};
