window.callRequest = {
  template: "#xtemplate_call_request",
  props: ["table_session", "api", "call_request_list", "call_requested_list"],

  data() {
    return {
      request_list: [],
      requested_list: [],
      loading: false,

      request_type: null,
      isConfirmRequest: false,
    };
  },

  updated() {
    lucide.createIcons();
  },

  mounted() {
    this.request_type = null;

    if (this.call_requested_list?.length > 0) {
      this.requested_list = this.call_requested_list;
    }

    if (this.call_request_list?.length > 0) {
      this.request_list = this.call_request_list;
    } else {
      this.fecthCallRequestList();
    }
  },

  components: {
    "confirm-sendrequest": window.utilityConfirm,
    loader: window.utilitiesModal,
  },

  computed: {
    hasRequestedList() {
      return this.requested_list?.length > 0 ? true : false;
    },
  },

  methods: {
    getStatusBg(value) {
      const colorMap = {
        pending: "bg-turmeric-100 text-turmeric-600",
        acknowledged: "bg-amber-100 text-leaf-700",
        completed: "bg-green-100 text-green-700",
        cancelled: "bg-red-100 text-red-700",
      };
      const activePool = colorMap[value] || "bg-turmeric-100 text-turmeric-600";
      return activePool;
    },

    getStatuIcon(value) {
      const iconMap = {
        pending: "clock",
        acknowledged: "check",
        completed: "circle-check",
        cancelled: "x",
      };
      const activePool = iconMap[value] || "clock";
      return activePool;
    },

    async fecthCallRequestList() {
      this.loading = true;
      try {
        const response = await axios.post(
          `${this.api}/fecthCallRequestList`,
          this.table_session,
        );
        const results = response.data;
        if (results.code == 1) {
          this.request_list = results.details?.request_list;
          this.requested_list = results.details?.requested_list;
          this.$emit("setCalllist", this.request_list, this.requested_list);
        } else {
          this.request_list = [];
          this.requested_list = [];
        }
      } catch (error) {
        this.$emit("showToast", error, "error");
      } finally {
        this.loading = false;
      }
    },

    setRequestItem(value) {
      this.request_type = value;
      this.isConfirmRequest = true;      
      this.$refs.ref_sendrequest.setTitle(`Request ${value?.value}?`);
    },

    async CallRequest() {
      this.isConfirmRequest = false;
      this.$refs.ref_loading.modal = true;

      try {
        const payload = {
          ...this.table_session,
          request_type: this.request_type?.value,
          request_icons: this.request_type?.icon,
        };
        const response = await axios.post(
          `${api_url}/sendTableRequest`,
          payload,
        );
        const results = response.data;
        if (results.code == 1) {
          // this.requested_list = [
          //   ...this.requested_list,
          //   ...results.details?.requested_list,
          // ];
          this.requested_list = [
            ...results.details?.requested_list,
            ...this.requested_list,
          ];
          this.$emit("setCalllist", this.request_list, this.requested_list);
          this.$emit("showToast", results.msg, "success");
        } else {
          this.$emit("showToast", results.msg, "error");
        }
      } catch (error) {
        this.$emit("showToast", error, "error");
      } finally {
        this.$refs.ref_loading.modal = false;
      }
    },
  },
};
