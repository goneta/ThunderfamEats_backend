window.AppleAuth = {
  props: ["settings", "name", "processing", "customer_token"],

  data() {
    return {
      isLoggingIn: false,
      appleConfig: {},
    };
  },

  mounted() {
    this.appleConfig = {
      clientId: this.settings?.app_apple_app_id,
      //redirectURI: this.settings?.apple_redirect,
      redirectURI: "https://test.bastisapp.com/interface/app_apple_callback",
      scope: "name email",
      state: "origin:web",
      usePopup: true,
    };
    this.initAppleSDK();
  },

  methods: {
    initAppleSDK() {
      if (typeof AppleID === "undefined") {
        setTimeout(this.initAppleSDK, 500);
        return;
      }
      AppleID.auth.init(this.appleConfig);
    },
    async triggerLogin() {
      if (typeof AppleID === "undefined") {
        alert("Apple SDK is still loading.");
        return;
      }
      try {
        // Triggers the Apple ID popup
        const response = await AppleID.auth.signIn();

        if (response && response.authorization) {
          const { code, id_token } = response.authorization;
          // User object (name & email) is only provided by Apple on the FIRST popup authorization
          const user = response.user || null;

          this.verifyAppleTokenWithBackend(code, id_token, user);
        }
      } catch (error) {
        console.log("Apple Sign-In closed or failed", error);
      }
    },

    async verifyAppleTokenWithBackend(code, idToken, userObj) {
      if (this.isLoggingIn) return;
      this.isLoggingIn = true;
      try {
        const payload = {
          code: code,
          id_token: idToken,
          user: userObj,
        };
        const response = await axios.post(
          `${api_url}/AppleLogin?customer_token=${this.customer_token}`,
          payload,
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
        this.isLoggingIn = false;
      }
    },
  },

  template: `    
  <button 
    @click="triggerLogin"
    class="flex-1 flex flex-col items-center justify-center gap-1 rounded-xl border border-ink-200 bg-white py-3 active:bg-ink-100">
         <svg class="text-ink-950" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-brand-apple">
            <path stroke="none" d="M0 0h24v24H0z" fill="none" />
            <path d="M8.286 7.008c-3.216 0 -4.286 3.23 -4.286 5.92c0 3.229 2.143 8.072 4.286 8.072c1.165 -.05 1.799 -.538 3.214 -.538c1.406 0 1.607 .538 3.214 .538s4.286 -3.229 4.286 -5.381c-.03 -.011 -2.649 -.434 -2.679 -3.23c-.02 -2.335 2.589 -3.179 2.679 -3.228c-1.096 -1.606 -3.162 -2.113 -3.75 -2.153c-1.535 -.12 -3.032 1.077 -3.75 1.077c-.729 0 -2.036 -1.077 -3.214 -1.077" />
            <path d="M12 4a2 2 0 0 0 2 -2a2 2 0 0 0 -2 2" />
        </svg>
        <span class="text-[9.5px] text-ink-500">
           {{ isLoggingIn ? processing  : name }}
        </span>
    </button>
  `,
};
