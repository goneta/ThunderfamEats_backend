window.itemDetails = {
  template: "#xtemplate_item_details",
  props: [
    "api",
    "merchant_id",
    "methods",
    "cart_uuid",
    "is_request_bill",
    "order_uuid",
    "user_token",
    "session_id",
  ],
  data() {
    return {
      modal: false,
      loading: false,
      loading_add: false,

      size: "",
      with_qty: false,
      qty: 1,
      item_qty: 1,
      items: [],
      meta: [],
      size_data: [],
      size_datas: [],
      if_sold_out: "",
      items_not_available: [],
      category_not_available: [],
      points_data: null,
      item_size_id: 0,
      ingredients_data: [],
      ingredients: [],
      addons: {},
      special_instructions: "",
      sold_out_options: [],
      item_total: 0,
      disabled_cart: true,
      favorites: [],
      number_config: [],
      deep_link: "",
      show_nav: false,
      item_gallery: [],
      image_featured: "",
      cooking_ref: 0,
      item_data: null,
      cooking_data: [],
      isAddmoreItems: false,
      loading_addfav: false,
      edit_row: null,
    };
  },

  components: {
    "money-format": window.ComponentsMoney,
    "confirm-addmoreitems": window.utilityConfirm,
    loader: window.utilitiesModal,
  },

  mounted() {
    lucide.createIcons();
  },

  updated() {
    lucide.createIcons();
  },

  computed: {
    selectedSize() {
      const result = this.size_data.find(
        (item) => item.value === this.item_size_id,
      );
      return result ? result?.price : "";
    },
  },

  watch: {
    modal(newval) {
      if (newval) {
        document.body.classList.add("overflow-hidden");
      } else {
        document.body.classList.remove("overflow-hidden");
      }
    },
    addons: {
      handler(newValue, oldValue) {
        this.ItemSummary();
      },
      deep: true,
    },
    item_size_id() {
      this.ItemSummary();
    },
    cooking_ref() {
      this.ItemSummary();
    },
    ingredients() {
      this.ItemSummary();
    },
    item_qty() {
      this.ItemSummary();
    },
  },

  methods: {
    closeModal() {
      console.debug("closeModal");
      this.modal = !this.modal;
      this.$emit("close");
    },

    empty(data) {
      if (
        typeof data === "undefined" ||
        data === null ||
        data === "" ||
        data === "null" ||
        data === "undefined"
      ) {
        return true;
      }
      return false;
    },

    resetData() {
      this.item_qty = 1;
      this.items = [];
      this.item_size_id = 0;
      this.size_data = [];
      this.size_datas = [];
      this.cooking_ref = 0;
      this.cooking_data = [];
      this.ingredients = [];
      this.ingredients_data = [];
      this.addons = {};
      this.special_instructions = "";
      this.if_sold_out = "";
      this.sold_out_options = [];
      this.item_total = 0;
      this.disabled_cart = true;
      this.slide_items = 0;
      this.item_data = null;
    },

    // prefill: a cart row being edited (Universal QR); the sheet opens with its choices and replaces that row
    async ItemShow(value, prefill = null) {
      this.resetData();
      this.edit_row = prefill ? prefill.cart_row : null;

      this.item_data = value;
      value.session_id = this.session_id;

      this.modal = true;
      this.loading = true;
      try {
        const response = await axios.get(`${this.api}/getMenuItem`, {
          params: value,
          headers: {
            "X-Customer-Token": this.user_token ?? "",
          },
        });
        let data = response.data;

        if (data.code != 1) {
          this.resetData();
          return;
        }

        this.items = data.details.data.items;
        this.meta = data.details.data.meta;
        this.size_datas = data.details.data.items.price;
        const soldOutData = data.details.sold_out_options;

        this.if_sold_out = data.details.default_sold_out_options;

        this.items_not_available = data.details.data.items_not_available;
        this.category_not_available = data.details.data.category_not_available;
        this.points_data = data.details.points;

        const prices = data.details.data.items.price;

        // const metaCookingRef = data.details.data.meta
        //   ? data.details.data.meta.cooking_ref
        //   : {};
        // const metaCookingRefDetails = data.details.data.meta
        //   ? data.details.data.meta_details.cooking_ref
        //   : {};

        // const metaIngredients = data.details.data.meta
        //   ? data.details.data.meta.ingredients
        //   : {};

        // const metaIngredientsDetails = data.details.data.meta
        //   ? data.details.data.meta_details.ingredients
        //   : {};

        const metaCookingRef = data?.details?.data?.meta?.cooking_ref || {};

        const metaCookingRefDetails =
          data?.details?.data?.meta_details?.cooking_ref || {};

        const metaIngredients = data?.details?.data?.meta?.ingredients || {};

        const metaIngredientsDetails =
          data?.details?.data?.meta_details?.ingredients || {};

        const addons = data.details.data ? data.details.data.addons : {};
        const addonItems = data.details.data
          ? data.details.data.addon_items
          : {};

        if (Object.keys(soldOutData).length > 0) {
          Object.entries(soldOutData).forEach(
            ([itemSoldKey, itemsSoldData]) => {
              this.sold_out_options.push({
                label: itemsSoldData,
                value: itemSoldKey,
              });
            },
          );
        }

        if (Object.keys(prices).length > 0) {
          Object.entries(prices).forEach(([key, items]) => {
            if (items.discount <= 0) {
              this.size_data.push({
                label: items.size_name,
                price: items.pretty_price,
                value: parseInt(items.item_size_id),
              });
            } else {
              this.size_data.push({
                label:
                  items.size_name + " " + items.pretty_price_after_discount,
                price: items.pretty_price,
                value: parseInt(items.item_size_id),
              });
            }
          });
          this.item_size_id = parseInt(Object.keys(prices)[0]);
        }

        if (typeof metaCookingRef !== "undefined" && metaCookingRef !== null) {
          if (metaCookingRef.length > 0) {
            Object.entries(metaCookingRef).forEach(([key, value]) => {
              this.cooking_data.push({
                label: metaCookingRefDetails[value].meta_name,
                value: metaCookingRefDetails[value].meta_id,
              });
            });
          }
        }

        if (
          typeof metaIngredients !== "undefined" &&
          metaIngredients !== null
        ) {
          if (metaIngredients.length > 0) {
            Object.entries(metaIngredients).forEach(([key, value]) => {
              if (metaIngredientsDetails[value]) {
                this.ingredients_data.push({
                  label: metaIngredientsDetails[value].meta_name,
                  value: metaIngredientsDetails[value].meta_id,
                });
              }
              if (this.items.ingredients_preselected) {
                if (metaIngredientsDetails[value]) {
                  this.ingredients.push(metaIngredientsDetails[value].meta_id);
                }
              }
            });
          }
        }

        // addons
        if (Object.keys(this.items.item_addons).length > 0) {
          Object.entries(this.items.item_addons).forEach(
            ([sizeId, SubcatID]) => {
              const addOnsAdded = [];
              Object.entries(SubcatID).forEach(([key, child]) => {
                if (addons[sizeId]) {
                  if (addons[sizeId][child]) {
                    const addonDetails = addons[sizeId][child];
                    const subItems = [];
                    Object.entries(addonDetails.sub_items).forEach(
                      ([key2, subItemsID]) => {
                        if (addonItems[subItemsID]) {
                          const subItemsAdd = addonItems[subItemsID];
                          addonItems[subItemsID].checked = false;
                          addonItems[subItemsID].disabled = false;
                          addonItems[subItemsID].qty = 1;
                          subItems.push(subItemsAdd);
                        }
                      },
                    );

                    const subdata = {
                      subcat_id: addonDetails.subcat_id,
                      subcategory_name: addonDetails.subcategory_name,
                      subcategory_description:
                        addonDetails.subcategory_description,
                      multi_option: addonDetails.multi_option,
                      multi_option_min: addonDetails.multi_option_min,
                      multi_option_value: addonDetails.multi_option_value,
                      require_addon: addonDetails.require_addon,
                      pre_selected: addonDetails.pre_selected,
                      sub_items_checked: "",
                      sub_items: subItems,
                    };
                    addOnsAdded.push(subdata);
                  }
                }
              });
              this.addons[sizeId] = addOnsAdded;
            },
          );
        }
        // addons

        if (prefill) {
          this.applyPrefill(prefill);
        }
      } catch (error) {
        console.debug("error", error);
        this.$emit("showToast", error, "error");
      } finally {
        this.loading = false;
      }
    },

    // the choices of a cart row put back into the sheet (size first: the add-ons belong to the size)
    applyPrefill(cartItem) {
      const size = parseInt(cartItem.price?.item_size_id);
      if (size && this.size_datas[size]) {
        this.item_size_id = size;
      }
      this.item_qty = parseInt(cartItem.qty) > 0 ? parseInt(cartItem.qty) : 1;
      this.special_instructions = cartItem.special_instructions ?? "";
      const soldOut = this.sold_out_options.find(
        (option) => option.value === cartItem.if_sold_out,
      );
      if (soldOut) {
        this.if_sold_out = soldOut;
      }

      const raw = cartItem.attributes_raw || {};
      const cooking = Object.keys(raw.cooking_ref || {});
      if (cooking.length > 0) {
        const found = this.cooking_data.find(
          (option) => String(option.value) === cooking[0],
        );
        if (found) this.cooking_ref = found.value;
      }
      const ingredients = Object.keys(raw.ingredients || {});
      this.ingredients = this.ingredients_data
        .filter((option) => ingredients.includes(String(option.value)))
        .map((option) => option.value);

      const groups = this.addons[this.item_size_id] || [];
      (cartItem.addons || []).forEach((chosen) => {
        const group = groups.find(
          (g) => String(g.subcat_id) === String(chosen.subcat_id),
        );
        if (!group) return;
        (chosen.addon_items || []).forEach((addon) => {
          const sub = group.sub_items.find(
            (s) => String(s.sub_item_id) === String(addon.sub_item_id),
          );
          if (!sub) return;
          if (group.multi_option === "one") {
            group.sub_items_checked = sub.sub_item_id;
          } else {
            sub.checked = true;
            if (group.multi_option === "multiple") {
              sub.qty = parseInt(addon.qty) > 0 ? parseInt(addon.qty) : 1;
            }
          }
        });
      });
      this.ItemSummary();
    },

    ItemSummary() {
      console.debug("ItemSummary");
      let $itemTotal = 0;
      const $requiredAddon = [];
      const $requiredAddonAdded = [];
      let $min_addon = [];
      let $min_addon_added = [];

      if (!this.empty(this.size_datas[this.item_size_id])) {
        const item = this.size_datas[this.item_size_id];
        if (item.discount > 0) {
          $itemTotal += this.item_qty * parseFloat(item.price_after_discount);
        } else $itemTotal += this.item_qty * parseFloat(item.price);
      }

      if (!this.empty(this.addons[this.item_size_id])) {
        this.addons[this.item_size_id].forEach((item, index) => {
          if (item.require_addon === "1") {
            $requiredAddon.push(item.subcat_id);
          }

          if (item.multi_option === "custom") {
            let totalCheck = 0;
            const multiOptionValue = item.multi_option_value;
            let multi_option_min = item.multi_option_min;

            if (multiOptionValue > 0) {
              $min_addon.push({
                subcat_id: item.subcat_id,
                min: multi_option_min,
                max: multiOptionValue,
              });
            }

            const itemIndex = [];
            const itemIndex2 = [];
            item.sub_items.forEach((item2, index2) => {
              if (item2.checked === true) {
                totalCheck++;
                $itemTotal += this.item_qty * parseFloat(item2.price);
                $requiredAddonAdded.push(item.subcat_id);
              } else itemIndex.push(index2);

              if (item2.disabled === true) {
                itemIndex2.push(index2);
              }
            });

            $min_addon_added[item.subcat_id] = {
              total: totalCheck,
            };

            if (totalCheck >= multiOptionValue) {
              itemIndex.forEach((item3, index3) => {
                item.sub_items[item3].disabled = true;
              });
            } else {
              itemIndex2.forEach((item3, index3) => {
                item.sub_items[item3].disabled = false;
              });
            }
          } else if (item.multi_option === "one") {
            item.sub_items.forEach((item2, index2) => {
              if (item2.sub_item_id === item.sub_items_checked) {
                $itemTotal += this.item_qty * parseFloat(item2.price);
                $requiredAddonAdded.push(item.subcat_id);
              }
            });
          } else if (item.multi_option === "multiple") {
            var item_index = [];
            let multi_option_min = item.multi_option_min;
            var multi_option_value = item.multi_option_value;
            var limit = 0;

            if (multi_option_value > 0) {
              $min_addon.push({
                subcat_id: item.subcat_id,
                min: multi_option_min,
                max: multi_option_value,
              });
            }

            item.sub_items.forEach((item2, index2) => {
              if (item2.checked === true) {
                $itemTotal += item2.qty * parseFloat(item2.price);
                $requiredAddonAdded.push(item.subcat_id);
                limit += item2.qty;
              }
              item_index.push(index2);
            });

            $min_addon_added[item.subcat_id] = {
              total: limit,
            };

            this.addons[this.item_size_id][index].qty_selected = limit;
            if (
              this.addons[this.item_size_id][index].qty_selected >=
              multi_option_value
            ) {
              item_index.forEach((item3, index2) => {
                this.addons[this.item_size_id][index].sub_items[
                  item3
                ].disabled = true;
              });
            } else {
              item_index.forEach((item3, index2) => {
                this.addons[this.item_size_id][index].sub_items[
                  item3
                ].disabled = false;
              });
            }
          } /* endif custom */
        });
        // end loop addons
      }

      if ($itemTotal > 0) {
        this.item_total = $itemTotal;
      }

      let $requiredMeet = true;
      if ($requiredAddon.length > 0) {
        $requiredAddon.forEach((requiedItem, requiredIndex) => {
          if ($requiredAddonAdded.includes(requiedItem) === false) {
            $requiredMeet = false;
            return false;
          }
        });
      }

      // CHECK COOKING REF
      if (this.items.cooking_ref_required) {
        let $cooking_ref_check = false;
        if (this.cooking_ref > 0) {
          $cooking_ref_check = true;
        }
        if (!$cooking_ref_check) {
          $requiredMeet = false;
        }
      }

      // CHECK ADDON MINIMUM AND MAXIMUM
      if (Object.keys($min_addon).length > 0) {
        let min_value, min_selected;
        Object.entries($min_addon).forEach(
          ([key_min_addon, items_min_addon]) => {
            min_value = parseInt(items_min_addon.min);
            if ($min_addon_added[items_min_addon.subcat_id]) {
              min_selected = parseInt(
                $min_addon_added[items_min_addon.subcat_id].total,
              );
            }
            if (min_selected > 0) {
              if (min_value > min_selected) {
                $requiredMeet = false;
              }
            }
          },
        );
      }

      if ($requiredMeet) {
        this.disabled_cart = false;
      } else this.disabled_cart = true;

      // CHECK COOKING REF
      if (this.items.cooking_ref_required) {
        let $cooking_ref_check = false;
        if (this.cooking_ref > 0) {
          $cooking_ref_check = true;
        }
        if (!$cooking_ref_check) {
          $requiredMeet = false;
        }
      }

      // CHECK ADDON MINIMUM AND MAXIMUM
      if (Object.keys($min_addon).length > 0) {
        let min_value, min_selected;
        Object.entries($min_addon).forEach(
          ([key_min_addon, items_min_addon]) => {
            min_value = parseInt(items_min_addon.min);
            if ($min_addon_added[items_min_addon.subcat_id]) {
              min_selected = parseInt(
                $min_addon_added[items_min_addon.subcat_id].total,
              );
            }
            if (min_selected > 0) {
              if (min_value > min_selected) {
                $requiredMeet = false;
              }
            }
          },
        );
      }

      if ($requiredMeet) {
        this.disabled_cart = false;
      } else this.disabled_cart = true;

      // CHECK COOKING REF
      if (this.items.cooking_ref_required) {
        let $cooking_ref_check = false;
        if (this.cooking_ref > 0) {
          $cooking_ref_check = true;
        }
        if (!$cooking_ref_check) {
          $requiredMeet = false;
        }
      }

      // CHECK ADDON MINIMUM AND MAXIMUM
      if (Object.keys($min_addon).length > 0) {
        let min_value, min_selected;
        Object.entries($min_addon).forEach(
          ([key_min_addon, items_min_addon]) => {
            min_value = parseInt(items_min_addon.min);
            if ($min_addon_added[items_min_addon.subcat_id]) {
              min_selected = parseInt(
                $min_addon_added[items_min_addon.subcat_id].total,
              );
            }
            if (min_selected > 0) {
              if (min_value > min_selected) {
                $requiredMeet = false;
              }
            }
          },
        );
      }

      if ($requiredMeet) {
        this.disabled_cart = false;
      } else this.disabled_cart = true;
    },

    async AddToCart() {
      const $ingredients = [];
      if (this.ingredients.length > 0) {
        this.ingredients.forEach((ingredientsId, index) => {
          $ingredients.push({
            meta_id: ingredientsId,
            checked: true,
            meta_name: "",
          });
        });
      }

      const $meta = {
        cooking_ref: [
          {
            meta_id: this.cooking_ref,
            checked: this.cooking_ref,
            meta_name: "",
          },
        ],
        ingredients: $ingredients,
      };

      let params = {
        merchant_id: this.merchant_id,
        //cart_uuid: window.AdminPOS.getCartUUID(),
        cart_uuid: this.cart_uuid,
        cat_id: this.item_data.cat_id,
        item_size_id: this.item_size_id,
        item_token: this.item_data.item_uuid,
        item_qty: this.item_qty,
        special_instructions: this.special_instructions,
        if_sold_out: this.if_sold_out.value,
        transaction_type: this.transaction_type,
        meta: $meta,
        item_addons: !this.empty(this.addons[this.item_size_id])
          ? this.addons[this.item_size_id]
          : [],
        edit_cart: this.edit_cart ? this.edit_cart : false,
      };
      if (this.edit_row) {
        params.replace_row = this.edit_row;
      }

      if (this.is_request_bill) {
        params.is_request_bill = 1;
        params.order_uuid = this.order_uuid;
      }

      this.loading_add = true;
      try {
        const methods = this.methods ? this.methods : "addCartItems";
        const response = await axios.post(`${this.api}/${methods}`, params);
        const results = response.data;
        if (results.code == 1) {
          this.modal = false;
          this.$emit("afterAddtocart");
        } else {
          this.$emit("showToast", results.msg, "error");
        }
      } catch (error) {
        console.debug("error", error);
        this.$emit("showToast", error, "error");
      } finally {
        this.loading_add = false;
      }
    },

    async addMoreAndCancel() {
      //this.$refs.ref_loading.modal = true;
      this.isAddmoreItems = false;
      this.AddToCart();
    },

    async addfavorites() {
      if (!this.user_token) {
        this.$emit("showToast", "Log in to save favorites", "error");
        this.$emit("showLogin");
        this.$emit("close");
        return;
      }

      if (this.loading_addfav) return;
      this.loading_addfav = true;
      try {
        const payload = new URLSearchParams({
          item_token: this.item_data?.item_uuid,
          cat_id: this.item_data?.cat_id,
        }).toString();
        const response = await axios.post(`${api_url}/addTofav`, payload, {
          headers: {
            "X-Customer-Token": this.user_token ?? "",
          },
        });
        const results = response.data;
        if (results.code == 1) {
          console.debug("results", results.details);
          this.items.save_item = results.details?.found ?? false;
        } else {
          this.$emit("showToast", results.msg, "error");
        }
      } catch (error) {
        console.debug("error", error);
      } finally {
        this.loading_addfav = false;
      }
    },

    //
  },
};
