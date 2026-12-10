window.profileModal = {
  template: "#xtemplate_profile",
  props: ["api", "user_token", "current_user", "phone_prefix"],

  data() {
    return {
      loading: false,
      forms: {
        first_name: "",
        last_name: "",
        email: "",
        prefix: "",
        phone: "",
      },
    };
  },

  mounted() {
    if (this.current_user?.first_name) {
      this.forms.first_name = this.current_user?.first_name;
      this.forms.last_name = this.current_user?.last_name;
      this.forms.email = this.current_user?.email_address;
      this.forms.prefix = this.current_user?.phone_prefix;
      this.forms.phone = this.current_user?.contact_number_noprefix;
    }
  },

  methods: {
    async formSubmit() {
      if (this.loading) return;
      this.loading = true;

      try {
        const payload = {
          ...this.forms,          
        };
        const response = await axios.post(`${this.api}/saveProfile`, payload, {
          headers: {
            "X-Customer-Token": this.user_token,
          },
        });
        const results = response.data;
        if (results.code == 1) {
          this.$emit("afterProfilesaved", results.details?.user_data);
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
