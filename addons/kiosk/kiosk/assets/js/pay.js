window.App = Vue.createApp({
  data() {
    return {
      payment_list:
        typeof payment_list !== "undefined" ? JSON.parse(payment_list) : "",
    };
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
}).mount("#app-pay");
