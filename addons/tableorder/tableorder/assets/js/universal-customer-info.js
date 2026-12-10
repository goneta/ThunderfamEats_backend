// Universal QR checkout, step "Customer Information". Which fields appear, and which are
// required, comes from the restaurant's Universal QR settings (config = hidden|optional|required
// per name / mobile / email). The server validates again: this only helps the customer.
window.universalCustomerInfo = {
  template: "#xtemplate_universal_customer_info",
  props: ["api", "cart_uuid", "config", "phone", "initial", "labels"],

  data() {
    return {
      name: "",
      prefix: "",
      mobile: "",
      email: "",
      errors: {},
      loading: false,
    };
  },

  computed: {
    prefixes() {
      return this.phone?.prefixes ?? [];
    },

    showName() {
      return this.mode("ask_name") !== "hidden";
    },
    showMobile() {
      return this.mode("ask_mobile") !== "hidden";
    },
    showEmail() {
      return this.mode("ask_email") !== "hidden";
    },
  },

  created() {
    this.name = this.initial?.name ?? "";
    this.mobile = this.initial?.mobile ?? "";
    this.email = this.initial?.email ?? "";
    this.prefix = this.initial?.prefix || this.phone?.default_prefix || this.prefixes[0]?.value || "";
  },

  methods: {
    mode(field) {
      return this.config?.[field] ?? "hidden";
    },

    isRequired(field) {
      return this.mode(field) === "required";
    },

    validate() {
      const errors = {};
      const l = this.labels ?? {};

      if (this.showName) {
        const name = this.name.trim();
        if (!name && this.isRequired("ask_name")) errors.name = l.name_required;
        else if (name.length > 80) errors.name = l.name_long;
      }

      if (this.showMobile) {
        const digits = this.mobile.replace(/[\s\-().]/g, "").replace(/^0+/, "");
        if (!digits) {
          if (this.isRequired("ask_mobile")) errors.mobile = l.mobile_required;
        } else if (!this.prefix) {
          errors.mobile = l.prefix_required;
        } else if (!/^\d{5,15}$/.test(digits) || (this.prefix + digits).length > 15) {
          errors.mobile = l.mobile_invalid;
        }
      }

      if (this.showEmail) {
        const email = this.email.trim();
        if (!email) {
          if (this.isRequired("ask_email")) errors.email = l.email_required;
        } else if (email.length > 120 || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
          errors.email = l.email_invalid;
        }
      }

      this.errors = errors;
      return Object.keys(errors).length === 0;
    },

    async submit() {
      if (this.loading) return;
      if (!this.validate()) return;

      this.loading = true;
      try {
        const response = await axios.post(`${this.api}/universalSaveCustomer`, {
          cart_uuid: this.cart_uuid,
          customer: {
            name: this.name,
            prefix: this.prefix,
            mobile: this.mobile,
            email: this.email,
          },
        });
        const results = response.data;
        if (results.code == 1) {
          this.$emit("saved", results.details);
        } else {
          this.$root.showToast(results.msg, "error");
        }
      } catch (error) {
        this.$root.showToast(error?.message ?? String(error), "error");
      } finally {
        this.loading = false;
      }
    },
  },
};
