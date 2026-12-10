window.userFavorites = {
  template: "#xtemplate_user_favorites",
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
        const response = await axios.get(`${this.api}/Favorites`, {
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

    async addTofav(value) {
      value.loading = true;
      console.debug("addTofav", value);
      try {
        const params = new URLSearchParams({
          item_token: value.item_uuid,
          cat_id: value.cat_id,
        }).toString();
        const response = await axios.post(`${this.api}/addTofav`, params, {
          headers: {
            "X-Customer-Token": this.user_token,
          },
        });
        const results = response.data;
        if (results.code == 1) {
          if (this.data?.items) {
            const index = this.data.items.findIndex(
              (item) => item.item_uuid === results.details?.item_token,
            );
            if (index !== -1) {
              this.data.items.splice(index, 1);
            }
          }
        } else {
          this.$emit("showToast", results.msg, "error");
        }
      } catch (error) {
        console.debug(error);
      } finally {
        value.loading = false;
      }
    },

    showItems(value) {
      console.debug("showItems", value);
      this.$emit("close");
      this.$emit("onClickitem", {
        item_uuid: value?.item_uuid,
        cat_id: value?.cat_id,
        merchant_id: value?.merchant_id,
      });
    },
  },
};
