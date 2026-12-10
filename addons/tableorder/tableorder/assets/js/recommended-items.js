window.recomendedItems = {
  template: "#xtemplate_recommended_items",
  props: ["data", "loading","canorder"],

  // the Universal QR app mounts this with the menu already loaded, so updated() never runs;
  // the table app mounts it empty (nothing to do here) and starts it from updated()
  mounted() {
    if (this.data && this.data.length) {
      this.$nextTick(() => {
        this.initSwiper();
      });
    }
  },

  updated() {
    this.$nextTick(() => {
      this.initSwiper();
    });
  },

  methods: {
    initSwiper() {
      this.swiperInstance = new Swiper(".recommendedItems", {
        slidesPerView: 3.25,
        loop: false,
        spaceBetween: 12,
      });
    },

    getColorClass(index, weight) {
      if (!window.KotStatus) {
        return "bg-amber-50";
      }
      const w = weight || 50;
      return window.KotStatus.getColorClass(index, w);
    },
  },
};
