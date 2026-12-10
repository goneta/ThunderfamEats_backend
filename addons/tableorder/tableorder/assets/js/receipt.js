window.Receipt = {
  template: "#xtemplate_receipt",
  props: ["data"],

  mounted() {
    lucide.createIcons();
  },

  updated() {
    lucide.createIcons();
  },

  computed: {
    order_info() {
      return this.data?.order?.order_info ?? null;
    },

    TableInfo() {
      return this.data?.order_table_data ?? null;
    },

    merchant() {
      return this.data?.merchant ?? null;
    },

    KOTdetails() {
      return this.data?.kot_details ?? null;
    },

    geOrderTotal() {
      if (!this.data?.summary) {
        return null;
      }
      return this.data?.summary.find((item) => item.type === "total");
    },
  },
};
