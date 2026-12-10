window.callSpecialRequest = {
  template: "#xtemplate_call_special_request",
  props: ["table_session", "api", "call_requested_list"],

  data() {
    return {
      request_type: "others",
      message: "",
      loading: false,
      requested_list: [],
    };
  },

  mounted() {
    if (this.call_requested_list?.length > 0) {
      this.requested_list = this.call_requested_list;
    }
  },

  computed: {
    hasMessage() {
      return this.message ? true : false;
    },
  },

  methods: {
    async formSubmit() {
      if (this.loading) return;
      this.loading = true;

      try {
        const payload = {
          ...this.table_session,
          request_type: this.request_type,
          message: this.message,
        };
        const response = await axios.post(
          `${api_url}/sendTableRequest`,
          payload,
        );
        const results = response.data;
        if (results.code == 1) {
          //   this.requested_list = [
          //     ...this.requested_list,
          //     ...results.details?.requested_list,
          //   ];
          this.requested_list = [
            ...results.details?.requested_list,
            ...this.requested_list,
          ];
          this.$emit("setRequestedlist", this.requested_list);
          this.$emit("close");
          this.$emit("showToast", results.msg, "success");
        } else {
          this.$emit("showToast", results.msg, "error");
        }
      } catch (error) {
        console.debug("error", error);
      } finally {
        this.loading = false;
      }
    },
  },
};
