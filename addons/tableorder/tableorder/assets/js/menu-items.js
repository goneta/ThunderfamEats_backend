window.menuItems = {
  template: "#xtemplate_menu_items",
  props: ["data", "loading","canorder"],

  data() {
    return {
      observer: null,
      isManualClick: false,
    };
  },

  // the Universal QR page creates this component once the menu is already loaded, so no update follows
  mounted() {
    this.$nextTick(() => {
      this.initScrollSpy();
    });
  },

  updated() {
    this.$nextTick(() => {
      this.initScrollSpy();
    });
  },

  beforeUnmount() {
    this.destroyObserver();
  },

  methods: {
    destroyObserver() {
      if (this.observer) {
        this.observer.disconnect();
        this.observer = null;
      }
    },

    initScrollSpy() {
      // Clear any previous instance
      this.destroyObserver();

      const sections = document.querySelectorAll(".category-section");
      //console.debug("Found category sections to observe:", sections.length);

      if (sections.length === 0) return;

      const options = {
        root: null, // Set to document body / window
        rootMargin: "-130px 0px -50% 0px",
        threshold: 0,
      };

      this.observer = new IntersectionObserver((entries) => {
        if (this.isManualClick) return;

        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            const sectionId = entry.target.id;
            const catId = sectionId.replace("category-section-", "");
            //this.selectedCatId = catId;
            // the table page's root app is window.App, the Universal QR page's is window.UniversalApp
            const rootApp = window.App || window.UniversalApp;
            if (rootApp) rootApp.selectedCatId = catId;
          }
        });
      }, options);

      sections.forEach((section) => {
        this.observer.observe(section);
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
