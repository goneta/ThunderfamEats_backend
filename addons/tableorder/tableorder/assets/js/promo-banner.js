window.promoBanner = {
  template: "#xtemplate_promo_banner",
  props: ["data", "loading"],

  updated() {
    this.$nextTick(() => {
      this.initSwiper();
    });
  },

  methods: {
    initSwiper() {
      this.swiperInstance = new Swiper(".promoSlide", {
        slidesPerView: 1.25,
        loop: false,
        spaceBetween: 12,
        pagination: {
          el: ".my-custom-pagination",
          clickable: true,          
          renderBullet: function (index, className) {
            return `<span class="${className} inline-block w-1.5 h-1.5 rounded-full bg-gray-300 transition-all duration-300 cursor-pointer"></span>`;
          },
        },
      });
    },
  },
};
