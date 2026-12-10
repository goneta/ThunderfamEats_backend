window.StoreMapName = "TableOrderStore";

window.App = Vue.createApp({
  data() {
    return {
      loading: false,
      customer_name: "",
      table: typeof table !== "undefined" ? JSON.parse(table) : "",
      pin: ["", "", "", ""], // Array for 4 PIN digits
      api: typeof api_url !== "undefined" ? api_url : "",
      main_url: typeof main_url !== "undefined" ? main_url : "",
      qr_url: typeof qr_url !== "undefined" ? qr_url : "",
      errors: {
        customer_name: "",
        table_code: "",
      },
    };
  },

  computed: {
    // Dynamically builds table_code from array
    table_code() {
      return this.pin.join("");
    },
  },

  mounted() {
    lucide.createIcons();
    // Auto-focus the first PIN box when mounted
    // this.$nextTick(() => {
    //   const firstInput = document.getElementById("pin-0");
    //   if (firstInput) firstInput.focus();
    // });
    this.$nextTick(() => {
      const nameInput = document.getElementById("customer_name");
      if (nameInput) nameInput.focus();
    });
  },

  updated() {
    lucide.createIcons();
  },

  components: {
    "notification-alert": window.utilitiesAlert,
  },

  methods: {
    handleInput(index, event) {
      this.errors.table_code = "";

      const cleanedVal = event.target.value.replace(/[^0-9]/g, "");
      this.pin[index] = cleanedVal;

      if (cleanedVal && index < this.pin.length - 1) {
        const nextInput = document.getElementById(`pin-${index + 1}`);
        if (nextInput) nextInput.focus();
      }

      if (
        this.pin.every((digit) => digit !== "") &&
        this.customer_name.trim()
      ) {
        this.JoinTable();
      }
    },

    handleKeyDown(index, event) {
      if (event.key === "Backspace" && !this.pin[index] && index > 0) {
        const prevInput = document.getElementById(`pin-${index - 1}`);
        if (prevInput) {
          prevInput.focus();
          this.pin[index - 1] = "";
        }
        return;
      }

      const allowedKeys = [
        "Backspace",
        "Tab",
        "ArrowLeft",
        "ArrowRight",
        "Delete",
      ];
      if (allowedKeys.includes(event.key) || event.ctrlKey || event.metaKey) {
        return;
      }

      if (!/^[0-9]$/.test(event.key)) {
        event.preventDefault();
      }
    },

    handlePaste(event) {
      event.preventDefault();
      const pasteData = event.clipboardData.getData("text").trim();
      if (!pasteData) return;

      const numericChars = pasteData
        .replace(/[^0-9]/g, "")
        .slice(0, 4)
        .split("");

      numericChars.forEach((char, i) => {
        if (i < this.pin.length) {
          this.pin[i] = char;
        }
      });

      if (this.pin.every((digit) => digit !== "")) {
        this.JoinTable();
      } else {
        const lastIndex = Math.min(numericChars.length, this.pin.length - 1);
        const input = document.getElementById(`pin-${lastIndex}`);
        if (input) input.focus();
      }
    },

    validateForm() {
      this.errors.customer_name = "";
      this.errors.table_code = "";
      let isValid = true;

      // Validate Customer Name
      if (!this.customer_name || !this.customer_name.trim()) {
        this.errors.customer_name = "Please enter your name.";
        isValid = false;
      } else if (this.customer_name.trim().length < 2) {
        this.errors.customer_name = "Name must be at least 2 characters.";
        isValid = false;
      }

      // Validate PIN Code
      if (!this.table_code || this.table_code.length < 4) {
        this.errors.table_code = "Please enter the complete 4-digit code.";
        isValid = false;
      }

      return isValid;
    },

    async JoinTable() {
      if (!this.validateForm()) return;

      if (this.loading) return;
      this.loading = true;
      try {
        const response = await axios.post(
          `${this.api}/JoinTable`,
          new URLSearchParams({
            table_uuid: this.table?.table_uuid ?? "",
            customer_name: this.customer_name,
            table_code: this.table_code,
          }).toString(),
        );
        const results = response.data;
        if (results.code == 1) {
          window.setInLocalStorageStore1(
            window.StoreMapName,
            "table_session",
            results.details,
          );
          location.href = `${main_url}/${qr_url}`;
        } else {
          this.$refs.ref_alert.showToast("", results.msg, "error");
        }
      } catch (error) {
        console.debug("error", error);
        this.$refs.ref_alert.showToast("", error, "error");
      } finally {
        this.loading = false;
      }
    },
  },
}).mount("#join-app");
