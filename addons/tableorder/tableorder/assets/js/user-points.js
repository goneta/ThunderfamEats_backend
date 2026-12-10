window.userPoints = {
  template: "#xtemplate_user_points",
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

    useThreshold() {
      return this.data?.pts_use_thresholds ?? false;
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
        const response = await axios.get(`${this.api}/Points`, {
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
  },
};
