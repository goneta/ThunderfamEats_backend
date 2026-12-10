window.groupOrder = {
  template: "#xtemplate_group_order",
  props: ["table_session", "api"],

  data() {
    return {
      start_group_order: false,
      share_url: null,
      loading_create_invite: false,
      data: [],

      pollTimer: null,
    };
  },

  updated() {
    lucide.createIcons();
  },

  mounted() {
    lucide.createIcons();
  },

  beforeUnmount() {
    this.stopPolling();
  },

  methods: {
    async copyCode(code) {
      try {
        await navigator.clipboard.writeText(code);
        this.$emit(
          "showToast",
          "Code copied - share it with your table.",
          "success",
        );
      } catch (err) {
        console.error("Failed to copy: ", err);
      }
    },

    async copyGroupLink() {
      try {
        await navigator.clipboard.writeText(this.share_url);
        this.$emit("showToast", "Link copied!", "success");
      } catch (err) {
        console.error("Failed to copy: ", err);
      }
    },

    async createInvite() {
      if (this.loading_create_invite) return;
      this.loading_create_invite = true;

      try {
        const payload = new URLSearchParams({
          session_id: this.table_session?.session_id ?? "",
          customer_token: this.table_session?.customer_token ?? "",
        }).toString();
        const response = await axios.post(`${this.api}/createInvite`, payload);
        const results = response.data;
        if (results.code == 1) {
          this.data = results.details?.data ?? [];
          this.share_url = results.details?.data?.invite_url ?? "";
          this.start_group_order = true;
          this.startPolling(5000);
        } else {
          this.$emit("showToast", results.msg, "error");
        }
      } catch (error) {
        this.$emit("showToast", error, "error");
      } finally {
        this.loading_create_invite = false;
      }
    },

    startPolling(intervalMs = 5000) {
      this.stopPolling(); // Avoid duplicate intervals
      this.pollTimer = setInterval(() => {
        this.fetchParticipants();
      }, intervalMs);
    },

    stopPolling() {
      if (this.pollTimer) {
        clearInterval(this.pollTimer);
        this.pollTimer = null;
      }
    },

    async fetchParticipants() {
      try {
        const payload = new URLSearchParams({
          session_id: this.table_session?.session_id ?? "",
          customer_token: this.table_session?.customer_token ?? "",
        }).toString();

        const response = await axios.post(
          `${this.api}/getParticipants`,
          payload,
        );
        const results = response.data;

        if (results.code == 1) {
          this.data.participants = results.details?.participants ?? [];
        }
      } catch (error) {
        console.error("Error polling participants:", error);
      }
    },

    //
  },
};
