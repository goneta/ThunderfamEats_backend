window.googleAuth = {
  props: ["settings", "name", "processing", "customer_token"],

  data() {
    return {
      isLoggingIn: false,
      googleClientId: null,
    };
  },

  mounted() {
    this.googleClientId = this.settings?.social_google_client_id;
    this.initGoogleClient();
  },

  methods: {
    initGoogleClient() {
      if (typeof google === "undefined") {
        // Retry slightly later if script is still loading asynchronously
        setTimeout(this.initGoogleClient, 500);
        return;
      }

      google.accounts.id.initialize({
        client_id: this.googleClientId,
        callback: this.handleCredentialResponse,
        auto_select: false,
        cancel_on_tap_outside: true,
      });
    },

    triggerGoogleLogin() {
      // Prompts the Google Account chooser popup
      google.accounts.id.prompt((notification) => {
        if (notification.isNotDisplayed() || notification.isSkippedMoment()) {
          // Fallback to Code Client model if One Tap prompt is blocked/skipped
          this.renderCodeClient();
        }
      });
    },

    renderCodeClient() {
      // Alternative: Popup flow via Token Client
      const client = google.accounts.oauth2.initTokenClient({
        client_id: this.googleClientId,
        scope: "email profile openid",
        callback: (response) => {
          if (response.access_token) {
            this.verifyTokenWithBackend(response.access_token, "access_token");
          }
        },
      });
      client.requestAccessToken();
    },

    handleCredentialResponse(response) {
      // This receives the JWT "credential" (ID token) from One Tap / Button render
      console.debug("response", response);
      const idToken = response.credential;
      this.verifyTokenWithBackend(idToken, "id_token");
    },

    async verifyTokenWithBackend(token, tokenType) {
      if (this.isLoggingIn) return;
      this.isLoggingIn = true;
      try {
        const payload = new URLSearchParams({
          token: token,
          type: tokenType,
        }).toString();
        const response = await axios.post(`${api_url}/GoogleLogin?customer_token=${this.customer_token}`, payload);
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
    @click="triggerGoogleLogin"
    class="flex-1 flex flex-col items-center justify-center gap-1 rounded-xl border border-ink-200 bg-white py-3 active:bg-ink-100">
        <svg class="text-ink-700" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-brand-google">
            <path stroke="none" d="M0 0h24v24H0z" fill="none" />
            <path d="M20.945 11a9 9 0 1 1 -3.284 -5.997l-2.655 2.392a5.5 5.5 0 1 0 2.119 6.605h-4.125v-3h7.945" />
        </svg>
        <span class="text-[9.5px] text-ink-500">
           {{ isLoggingIn ? processing  : name }}
        </span>
    </button>
  `,
};
