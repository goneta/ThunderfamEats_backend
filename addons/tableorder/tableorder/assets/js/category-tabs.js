window.categoryTabs = {
  template: "#xtemplate_categorytabs",
  props: ["data", "loading", "cat_id"],

  data() {
    return {
      selectedCatId: null,
    };
  },

  // updated() {
  //   if (this.data?.length > 0) {
  //     if (!this.selectedCatId) {
  //       this.selectedCatId = this.data[0]?.cat_id;
  //     }
  //   }

  //   if (this.cat_id) {
  //     this.selectedCatId = this.cat_id;
  //   }

  //   this.$nextTick(() => {
  //     this.initSwiper();
  //   });
  // },

  mounted() {
    this.$nextTick(() => {
      this.initSwiper();
    });
  },

  watch: {
    cat_id(newVal) {
      if (newVal) {
        this.selectedCatId = newVal;
        this.scrollToActiveCategory(newVal);
      }
    },

    data: {
      immediate: true,
      handler(newData) {
        if (newData && newData.length > 0 && !this.selectedCatId) {
          this.selectedCatId = newData[0]?.cat_id;
        }
      },
    },
  },

  methods: {
    initSwiper() {
      this.swiperInstance = new Swiper(".categoryNav", {
        loop: false,
        spaceBetween: 10,
        slidesPerView: "auto",
        freeMode: true,        
      });
    },

    onselectCategory(value, id) {
      this.selectedCatId = id;
      this.$emit("onselectCategory", value);
    },

    scrollToActiveCategory(catId) {
      if (!this.data || !this.swiperInstance) return;

      const targetIndex = this.data.findIndex(
        (item) => String(item.cat_id) === String(catId),
      );

      if (targetIndex !== -1) {
        this.swiperInstance.slideTo(targetIndex - 2, 300);
      }
    },
  },
};
