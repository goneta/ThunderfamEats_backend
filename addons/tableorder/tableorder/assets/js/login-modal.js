window.loginModal = {
  template: "#xtemplate_login_modal",
  props: ["api", "customer_token", "settings"],

  data() {
    return {
      tab: "login",
      username: "",
      password: "",
      fullname: "",
      mobile_prefix: "",
      mobile_number: "",

      loadingLogin: false,
      errors: {},

      loadingSignup: false,
      errors: {
        first_name: "",
        last_name: "",
        email: "",
        password: "",
        cpassword: "",
      },

      forms: {
        first_name: "",
        last_name: "",
        email: "",
        password: "",
        cpassword: "",
      },
    };
  },

  components: {
    "google-auth": window.googleAuth,
    "facebook-auth": window.facebookAuth,
    "apple-auth": window.AppleAuth,
  },

  methods: {
    validateLoginForm() {
      this.errors = {};

      if (!this.username.trim()) {
        this.errors.username = "Email or mobile number is required.";
      }

      if (!this.password) {
        this.errors.password = "Password is required.";
      } else if (this.password.length < 4) {
        this.errors.password = "Password must be at least 4 characters.";
      }

      // Return true if there are no keys in errors object
      return Object.keys(this.errors).length === 0;
    },

    async Login() {
      if (this.loadingLogin) return;

      if (!this.validateLoginForm()) return;

      this.loadingLogin = true;
      try {
        const payload = new URLSearchParams({
          username: this.username,
          password: this.password,
          customer_token: this.customer_token,
        }).toString();
        const response = await axios.post(`${api_url}/Login`, payload);
        const results = response.data;
        if (results.code == 1) {
          this.$emit("showToast", results.msg, "success");
          this.$emit("afterLogin", results.details);
          this.$emit("close");
        } else {
          this.$emit("showToast", results.msg, "error");
        }
      } catch (error) {
        console.debug("error", error);
      } finally {
        this.loadingLogin = false;
      }
    },

    validateSignup() {
      // Clear previous errors
      this.errors = {
        first_name: "",
        last_name: "",
        email: "",
        password: "",
        cpassword: "",
      };

      let valid = true;

      // First name
      this.forms.first_name = this.forms.first_name?.trim() || "";

      if (!this.forms.first_name) {
        this.errors.first_name = "First name is required.";
        valid = false;
      } else if (this.forms.first_name.length < 2) {
        this.errors.first_name = "First name must be at least 2 characters.";
        valid = false;
      }

      // Last name
      this.forms.last_name = this.forms.last_name?.trim() || "";

      if (!this.forms.last_name) {
        this.errors.last_name = "Last name is required.";
        valid = false;
      } else if (this.forms.last_name.length < 2) {
        this.errors.last_name = "Last name must be at least 2 characters.";
        valid = false;
      }

      // Email
      this.forms.email = this.forms.email?.trim() || "";

      const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

      if (!this.forms.email) {
        this.errors.email = "Email is required.";
        valid = false;
      } else if (!emailRegex.test(this.forms.email)) {
        this.errors.email = "Please enter a valid email address.";
        valid = false;
      }

      // Password
      if (!this.forms.password) {
        this.errors.password = "Password is required.";
        valid = false;
      } else if (this.forms.password.length < 8) {
        this.errors.password = "Password must be at least 8 characters.";
        valid = false;
      }

      // Confirm password
      if (!this.forms.cpassword) {
        this.errors.cpassword = "Please confirm your password.";
        valid = false;
      } else if (this.forms.password !== this.forms.cpassword) {
        this.errors.cpassword = "Passwords do not match.";
        valid = false;
      }

      return valid;
    },

    async Signup() {
      if (this.loadingSignup) return;

      if (!this.validateSignup()) {
        return;
      }

      this.loadingSignup = true;
      try {
        const response = await axios.post(
          `${api_url}/Signup?customer_token=${this.customer_token}`,
          this.forms,
        );
        const results = response.data;
        if (results.code == 1) {
          this.$emit("showToast", results.msg, "success");
          this.$emit("afterLogin", results.details);
          this.$emit("close");
        } else {
          this.$emit("showToast", results.msg, "error");
        }
      } catch (error) {
        console.debug("error", error);
      } finally {
        this.loadingSignup = false;
      }
    },

    close() {
      this.$emit("close");
    },

    afterLogin(value) {
      this.$emit("afterLogin", value);
    },
  },
};
