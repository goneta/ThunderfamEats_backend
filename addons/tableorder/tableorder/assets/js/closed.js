window.StoreMapName = "TableOrderStore";
const POS_CART_UUID = "tableorder_cart_uuid";

window.App = Vue.createApp({
  data() {
    return {
      redirect: typeof redirect !== "undefined" ? redirect : "",
    };
  },

  methods: {
    refresh() {      
      window.removeFromLocalStorageStore1(window.StoreMapName, "order_uuid");
      window.removeFromLocalStorageStore1(window.StoreMapName, "table_session");
      window.removeFromLocalStorageStore1(window.StoreMapName, POS_CART_UUID);
      location.href = this.redirect;
    },
  },
}).mount("#app-closed");
