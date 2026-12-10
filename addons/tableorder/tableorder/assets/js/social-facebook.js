window.facebookAuth = {
  props: ["settings", "name", "processing", "customer_token"],

  data() {
    return {
      isLoggingIn: false,
      appId: null,
      isSdkReady: false,
    };
  },

  mounted() {
    this.appId = this.settings?.social_fb_appid;
    this.setupFacebookSDK();
  },

  methods: {
    setupFacebookSDK() {
      // Check if SDK is already present
      if (window.FB) {
        this.initFB();
        return;
      }

      // Otherwise, wait for window.fbAsyncInit which the script triggers automatically
      window.fbAsyncInit = () => {
        this.initFB();
      };
    },

    initFB() {
      FB.init({
        appId: this.appId,
        cookie: true,
        xfbml: true,
        version: "v19.0", // Use a stable Graph API version
      });
      this.isSdkReady = true;
    },

    triggerLogin() {
      console.debug("triggerLogin");
      if (!this.isSdkReady || typeof FB === "undefined") {
        alert("Facebook SDK is still loading, please wait a moment.");
        return;
      }

      FB.login(
        (response) => {
          if (response.authResponse) {
            const accessToken = response.authResponse.accessToken;
            const fbUserId = response.authResponse.userID;
            this.verifyFacebookTokenWithBackend(accessToken, fbUserId);
          } else {
            console.log("User cancelled login or did not fully authorize.");
          }
        },
        { scope: "email,public_profile" },
      );
    },

    async verifyFacebookTokenWithBackend(accessToken, fbUserId) {
      console.debug("accessToken", accessToken);
      console.debug("fbUserId", fbUserId);
      if (this.isLoggingIn) return;
      this.isLoggingIn = true;
      try {
        const payload = new URLSearchParams({
          token: accessToken,
          user_id: fbUserId,
        }).toString();
        const response = await axios.post(
          `${api_url}/FacebookLogin?customer_token=${this.customer_token}`,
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

    //
  },

  template: `    
  <button 
    @click="triggerLogin"
    class="flex-1 flex flex-col items-center justify-center gap-1 rounded-xl border border-ink-200 bg-white py-3 active:bg-ink-100">
        <svg class="text-[#1877F2]" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-brand-facebook">
            <path stroke="none" d="M0 0h24v24H0z" fill="none" />
            <path d="M7 10v4h3v7h4v-7h3l1 -4h-4v-2a1 1 0 0 1 1 -1h3v-4h-3a5 5 0 0 0 -5 5v2h-3" />
        </svg>
        <span class="text-[9.5px] text-ink-500">
           {{ isLoggingIn ? processing  : name }}
        </span>
    </button>
  `,
};
