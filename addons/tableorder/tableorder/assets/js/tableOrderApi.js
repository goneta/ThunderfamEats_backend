window.TableOrderApi = {
  async createTableSession(params) {
    try {
      const request = new URLSearchParams({
        merchant_id: params.merchant_id ?? "",
        session_id: params.session_id ?? "",
        table_id: params.table_id ?? "",
        customer_token: params.customer_token ?? "",
        userToken: params.userToken ?? "",
      }).toString();
      const response = await axios.post(
        `${api_url}/createTableSession`,
        request,
      );
      const results = response.data;
      if (results.code == 1) {
        return results.details;
      }
      throw results?.msg;
    } catch (error) {
      //console.error("Failed to fetch menu:", error);
      throw error;
    }
  },

  async getMenu() {
    try {
      const response = await axios.get(`${api_url}/menu`);
      const results = response.data;
      if (results.code == 1) {
        return results.details;
      }
      throw results?.msg;
    } catch (error) {
      console.error("Failed to fetch data:", error);
      throw error;
    }
  },

  // 'active' or 'history'
  async fetchActiveOrder(session_id, context = "active") {
    try {
      const request = {
        //order_uuid: order_uuid ?? "",
        session_id: session_id,
        context: context,
      };
      const response = await axios.get(`${api_url}/getOrder`, {
        params: request,
      });
      const results = response.data;
      if (results.code == 1) {
        return results.details;
      }
      throw results?.msg;
    } catch (error) {
      //console.error("Failed to fetch data:", error);
      throw error;
    }
  },

  //
};
