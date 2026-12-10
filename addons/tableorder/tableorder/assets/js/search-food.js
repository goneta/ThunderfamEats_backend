window.searchFood = {
  template: "#xtemplate_search_food",
  props: {
    api: {
      type: String,
      default: "",
    },
    isOpen: {
      type: Boolean,
      required: true,
      default: false,
    },
    data: {
      type: Array,
      required: true,
    },
    canorder: {
      type: Boolean,
      required: true,
      default: false,
    },
  },

  data() {
    return {
      q: "",
    };
  },

  computed: {
    filteredData() {
      if (!this.q || !this.q.trim()) {
        return this.data;
      }

      const searchTerm = this.q.trim().toLowerCase();

      return this.data
        .map((category) => {
          const matchingItems = (category.item_list || []).filter((item) => {
            return (
              item.item_name &&
              item.item_name.toLowerCase().includes(searchTerm)
            );
          });

          return {
            ...category,
            item_list: matchingItems,
          };
        })
        .filter((category) => category.item_list.length > 0); // Exclude empty categories
    },
  },

  mounted() {
    lucide.createIcons();
  },

  updated() {
    lucide.createIcons();
  },

  watch: {
    isOpen(val) {
      document.body.style.overflow = val ? "hidden" : "";
      if (val) {
        this.$nextTick(() => {
          this.$refs.q.focus();
        });
        document.body.classList.add("overflow-hidden");
      } else {
        document.body.classList.remove("overflow-hidden");
      }
    },
  },

  beforeDestroy() {
    document.body.style.overflow = "";
  },

  methods: {
    getColorClass(index, weight) {
      if (!window.KotStatus) {
        return "bg-amber-50";
      }
      const w = weight || 50;
      return window.KotStatus.getColorClass(index, w);
    },
  },
};
