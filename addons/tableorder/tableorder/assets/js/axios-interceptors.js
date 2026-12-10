if (typeof axios !== "undefined") {
  axios.interceptors.request.use(
    function (config) {
      // 1. Inject your global language parameter
      config.params = {
        ...config.params,
        language: typeof language !== "undefined" ? language : "",
      };

      // 2. Retrieve your merchant token (change this to how you actually store it)
      const authToken = typeof auth_token !== "undefined" ? auth_token : "";      

      // 3. Inject the Bearer token into the Authorization header
      if (authToken) {
        config.headers = {
          ...config.headers,
          Authorization: `Bearer ${authToken}`,
        };
      }

      return config;
    },
    function (error) {
      return Promise.reject(error);
    },
  );
}
