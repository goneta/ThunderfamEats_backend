<div v-if="loading" class="relative z-50 w-full overflow-hidden">
    <?php $this->renderPartial("/components/item-skeleton"); ?>
</div>

<div v-else class="relative z-50 w-full overflow-hidden">

    <!-- HEADER -->
    <div class="flex items-start gap-3 mb-1">
        <div v-show="items.has_photo" class="w-16 h-16 shrink-0 rounded-xl bg-leaf-50 flex items-center justify-center">
            <img :src="items.url_image" class="w-14 h-14 object-contain" />
        </div>
        <div class="flex-1">
            <div class="flex items-center gap-1">
            </div>
            <h3 class="font-display text-[19px] font-semibold leading-tight">{{items.item_name}}</h3>
            <p class="text-[12px] text-ink-400 mt-0.5 line-clamp-2" v-html="items.item_description"></p>
        </div>
        <button @click="addfavorites()" class="w-8 h-8 rounded-full bg-ink-100 flex items-center justify-center shrink-0">
            <svg v-if="loading_addfav" class="w-4 h-4 animate-spin text-amber-600" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
            </svg>
            <template v-else>
                <svg v-if="items?.save_item" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="currentColor"
                    class="text-ember-500 icon icon-tabler icons-tabler-filled icon-tabler-heart">
                    <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                    <path d="M6.979 3.074a6 6 0 0 1 4.988 1.425l.037 .033l.034 -.03a6 6 0 0 1 4.733 -1.44l.246 .036a6 6 0 0 1 3.364 10.008l-.18 .185l-.048 .041l-7.45 7.379a1 1 0 0 1 -1.313 .082l-.094 -.082l-7.493 -7.422a6 6 0 0 1 3.176 -10.215z" />
                </svg>
                <svg v-else xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-heart">
                    <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                    <path d="M19.5 12.572l-7.5 7.428l-7.5 -7.428a5 5 0 1 1 7.5 -6.566a5 5 0 1 1 7.5 6.572" />
                </svg>
            </template>
        </button>
        <button @click="closeModal" class="w-8 h-8 rounded-full bg-ink-100 flex items-center justify-center shrink-0">
            <i data-lucide="x" class="w-3.5 h-3.5"></i>
        </button>
    </div>
    <!-- HEADER -->


    <!-- ── Scrollable Body ── -->
    <div class="overflow-y-auto max-h-[60vh] scrollbar-hide">

        <div class="mt-4 space-y-4">

            <!-- Size Options -->
            <template v-if="size_data.length>1">
                <div>
                    <div class="flex items-center justify-between mb-2.5">
                        <p class="font-syne font-bold text-xs uppercase tracking-widest text-neutral-400"><?php echo qt("Choose Size") ?></p>
                        <span class="bg-orange-50 text-orange-500 text-xs font-semibold px-2 py-0.5 rounded-full"><?php echo qt("Required") ?></span>
                    </div>
                    <div class="space-x-2">

                        <label
                            v-for="size in size_data"
                            :key="size.value"
                            class="inline-block flex items-center justify-between px-3.5 py-2.5 rounded-xl border-2 cursor-pointer transition-all"
                            :class="item_size_id === size.value ? 'border-orange-500 bg-orange-50' : 'border-neutral-200 hover:border-neutral-300'">

                            <input type="radio" v-model="item_size_id" :value="size.value" class="hidden" />

                            <div class="flex items-center gap-3">
                                <div class="w-4 h-4 rounded-full border-2 flex items-center justify-center shrink-0 transition-all"
                                    :class="item_size_id === size.value ? 'border-orange-500' : 'border-neutral-300'">
                                    <div v-if="item_size_id === size.value" class="w-2 h-2 rounded-full bg-orange-500"></div>
                                </div>
                                <span class="text-sm font-medium transition-colors"
                                    :class="item_size_id === size.value ? 'text-orange-500' : 'text-neutral-700'">
                                    {{ size.label }}
                                </span>
                            </div>

                            <span class="text-xs text-neutral-400 font-medium">{{ size.price }}</span>
                        </label>
                    </div>
                </div>
                <hr class="border-neutral-100" />
            </template>


            <!-- COOKING Options -->
            <template v-if="cooking_data.length>1">
                <div>
                    <div class="flex items-center justify-between mb-2.5">
                        <p class="font-syne font-bold text-xs uppercase tracking-widest text-neutral-400"><?php echo qt("Cooking Reference") ?></p>
                        <span v-if="items.cooking_ref_required" class="bg-orange-50 text-orange-500 text-xs font-semibold px-2 py-0.5 rounded-full"><?php echo qt("Required") ?></span>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <label
                            v-for="item in cooking_data"
                            :key="item.value"
                            class="flex items-center justify-between px-3.5 py-2.5 rounded-xl border-2 cursor-pointer transition-all"
                            :class="cooking_ref === item.value ? 'border-orange-500 bg-orange-50' : 'border-neutral-200 hover:border-neutral-300'">

                            <input type="radio" v-model="cooking_ref" :value="item.value" class="hidden" />

                            <div class="flex items-center gap-3">
                                <div class="w-4 h-4 rounded-full border-2 flex items-center justify-center shrink-0 transition-all"
                                    :class="cooking_ref === item.value ? 'border-orange-500' : 'border-neutral-300'">
                                    <div v-if="cooking_ref === item.value" class="w-2 h-2 rounded-full bg-orange-500"></div>
                                </div>
                                <span class="text-sm font-medium transition-colors"
                                    :class="cooking_ref === item.value ? 'text-orange-500' : 'text-neutral-700'">
                                    {{ item.label }}
                                </span>
                            </div>
                        </label>
                    </div>
                </div>
                <hr class="border-neutral-100" />
            </template>

            <!-- Ingredients Options -->
            <template v-if="ingredients_data.length>1">
                <div>
                    <div class="flex items-center justify-between mb-2.5">
                        <p class="font-syne font-bold text-xs uppercase tracking-widest text-neutral-400"><?php echo qt("Ingredients") ?></p>
                    </div>
                    <div class="grid grid-cols-2 gap-1.5">
                        <label
                            v-for="item in ingredients_data"
                            :key="item.value"
                            class="border-2 rounded-xl px-3 py-2.5 cursor-pointer transition-all"
                            :class="ingredients.includes(item.value) ? 'border-orange-500 bg-orange-50' : 'border-neutral-200 hover:border-neutral-300'">

                            <input type="checkbox" v-model="ingredients" :value="item.value" class="hidden" />

                            <div class="flex items-center justify-between">
                                <span class="text-sm font-medium transition-colors"
                                    :class="ingredients.includes(item.value) ? 'text-orange-500' : 'text-neutral-700'">
                                    {{ item.label }}
                                </span>
                                <div class="w-4 h-4 rounded border-2 flex items-center justify-center shrink-0 transition-all"
                                    :class="ingredients.includes(item.value) ? 'bg-orange-500 border-orange-500' : 'border-neutral-300'">
                                    <svg v-if="ingredients.includes(item.value)" class="w-2.5 h-2.5 text-white" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                    </svg>
                                </div>
                            </div>
                        </label>
                    </div>
                </div>
                <hr class="border-neutral-100" />
            </template>


            <!-- ADDONS -->
            <template v-if="addons[item_size_id]">
                <template
                    v-for="addons in addons[item_size_id]"
                    :key="addons.subcat_id">

                    <!-- SINGLE OPTIONS -->
                    <div v-if="addons.multi_option=='one'">
                        <div class="flex items-center justify-between mb-1.5">
                            <p class="text-[11px] uppercase tracking-wider text-ink-400 font-mono">{{ addons.subcategory_name }}</p>
                            <span class="bg-neutral-100 text-neutral-500 text-[11px] font-semibold px-2 py-0.5 rounded-full"><?php echo t("Select 1") ?></span>
                            <span v-if="addons.require_addon == 1" class="bg-orange-50 text-orange-500 text-[11px] font-semibold px-2 py-0.5 rounded-full"><?php echo qt("Required") ?></span>
                        </div>
                        <div class="grid grid-cols-2 gap-1.5">
                            <label
                                v-for="sub_items in addons.sub_items"
                                :key="sub_items.sub_item_id"
                                class="flex items-center justify-between px-3.5 py-2.5 rounded-xl border-2 cursor-pointer transition-all"
                                :class="addons.sub_items_checked === sub_items.sub_item_id ? 'border-orange-500 bg-orange-50' : 'border-neutral-200 hover:border-neutral-300'">

                                <input type="radio" v-model="addons.sub_items_checked" :value="sub_items.sub_item_id" class="hidden" />

                                <div class="flex items-center gap-3">
                                    <div class="w-4 h-4 rounded-full border-2 flex items-center justify-center shrink-0 transition-all"
                                        :class="addons.sub_items_checked === sub_items.sub_item_id ? 'border-orange-500' : 'border-neutral-300'">
                                        <div v-if="addons.sub_items_checked === sub_items.sub_item_id" class="w-2 h-2 rounded-full bg-orange-500"></div>
                                    </div>
                                    <span class="text-[13px] text-ink-700 line-clamp-2"
                                        :class="addons.sub_items_checked === sub_items.sub_item_id ? 'text-orange-500' : 'text-neutral-700'">
                                        {{ sub_items.sub_item_name }}
                                    </span>
                                </div>
                                <span class="text-xs text-neutral-400 font-medium">{{ sub_items.pretty_price }}</span>
                            </label>
                        </div>
                    </div>
                    <!-- SINGLE OPTIONS -->

                    <!-- CUSTOM -->
                    <div v-if="addons.multi_option=='custom'">
                        <div class="flex items-center justify-between mb-2.5">
                            <p class="text-[11px] uppercase tracking-wider text-ink-400 font-mon">
                                {{addons.subcategory_name}}
                            </p>
                            <span class="bg-neutral-100 text-neutral-500 text-[11px] font-semibold px-2 py-0.5 rounded-full">
                                <template v-if="addons.multi_option_min > 0">
                                    <?php echo t("Select minimum") ?> {{ addons.multi_option_min }} to maximum {{ addons.multi_option_value }}
                                </template>
                                <template v-else>
                                    <?php echo t("Choose up to") ?>
                                    {{ addons.multi_option_value }}
                                </template>
                            </span>
                        </div>
                        <div class="grid grid-cols-2 gap-1.5">
                            <label
                                v-for="sub_items in addons.sub_items"
                                :key="sub_items.sub_item_id"
                                class="border-2 rounded-xl px-3 py-2.5 cursor-pointer transition-all"
                                :class="[
                                      sub_items.checked ? 'border-orange-500 bg-orange-50' : 'border-neutral-200 hover:border-neutral-300',
                                      sub_items.disabled ? 'opacity-50 cursor-not-allowed pointer-events-none bg-neutral-100 border-neutral-100' 
                                      : 'cursor-pointer hover:border-neutral-300'
                                    ]
                                    ">
                                <input type="checkbox" v-model="sub_items.checked" :value="sub_items.sub_item_id" class="hidden" :disabled="sub_items.disabled" />

                                <div class="flex items-center justify-between">
                                    <span class="text-[13px] text-ink-700 line-clamp-2"
                                        :class="sub_items.checked ? 'text-orange-500' : 'text-neutral-700'">
                                        {{ sub_items.sub_item_name }}
                                    </span>
                                    <div class="w-4 h-4 rounded border-2 flex items-center justify-center shrink-0 transition-all"
                                        :class="sub_items.checked ? 'bg-orange-500 border-orange-500' : 'border-neutral-300'">
                                        <svg v-if="sub_items.checked" class="w-2.5 h-2.5 text-white" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                        </svg>
                                    </div>
                                </div>
                                <span class="text-xs text-neutral-400">{{ sub_items.pretty_price }}</span>
                            </label>
                        </div>
                    </div>
                    <!-- CUSTOM -->

                    <!-- MULTIPLE -->
                    <div v-if="addons.multi_option === 'multiple'">
                        <div class="flex items-center justify-between mb-2.5">
                            <p class="text-[11px] uppercase tracking-wider text-ink-400 font-mono">
                                {{addons.subcategory_name}}
                            </p>
                            <span class="bg-neutral-100 text-neutral-500 text-[13px] font-semibold px-2 py-0.5 rounded-full">
                                <template v-if="addons.multi_option_min > 0">
                                    <?php echo t("Select minimum") ?>
                                    {{ addons.multi_option_min }} <?php echo t("to maximum") ?>
                                    {{ addons.multi_option_value }}
                                </template>
                                <template v-else>
                                    <?php echo t("Choose up to") ?>
                                    {{ addons.multi_option_value }}
                                </template>
                            </span>
                            <span v-if="addons.require_addon == 1" class="bg-orange-50 text-orange-500 text-[13px] font-semibold px-2 py-0.5 rounded-full">
                                <?php echo qt("Required") ?>
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-1.5">
                            <label
                                v-for="sub_items in addons.sub_items"
                                :key="sub_items.sub_item_id"
                                class="border-2 rounded-xl px-3 py-2.5 cursor-pointer transition-all select-none"
                                :class="[                                        
                                        sub_items.checked ? 'border-orange-500 bg-orange-50' : 'border-neutral-200',
                                                                                
                                        sub_items.disabled && !sub_items.checked
                                        ? 'opacity-50 cursor-not-allowed pointer-events-none bg-neutral-100 border-neutral-100' 
                                        : 'cursor-pointer hover:border-neutral-300'
                                    ]">
                                <div class="flex items-center justify-between mb-1">
                                    <span class="text-[13px] text-ink-700 line-clamp-2"
                                        :class="sub_items.checked ? 'text-orange-500' : 'text-neutral-700'">
                                        {{ sub_items.sub_item_name }}
                                    </span>

                                    <!-- With Qty: stepper control -->
                                    <div v-if="sub_items.checked == true" class="flex items-center gap-1.5" @click.prevent>
                                        <button
                                            class="w-5 h-5 rounded flex items-center justify-center text-sm leading-none transition"
                                            :class="items.disabled ? 'bg-orange-500 text-white hover:bg-orange-600' : 'bg-neutral-200 text-neutral-500 hover:bg-neutral-300'"
                                            @click="
                                            sub_items.qty > 1
                                                ? sub_items.qty--
                                                : (sub_items.checked = false)
                                            ">
                                            <i data-lucide="minus" class="w-3.5 h-3.5"></i>
                                        </button>
                                        <span class="text-xs font-bold w-4 text-center">
                                            {{ sub_items.qty }}
                                        </span>
                                        <button
                                            class="w-5 h-5 rounded bg-orange-500 hover:bg-orange-600 text-white flex items-center justify-center text-sm leading-none transition"
                                            @click="sub_items.qty++"
                                            :disabled="sub_items.disabled">
                                            <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </div>
                                    <div v-else>
                                        <button
                                            @click="sub_items.checked = true"
                                            :disabled="sub_items.disabled"
                                            class="w-5 h-5 rounded flex items-center justify-center text-sm leading-none transition"
                                            :class="[
                                                   sub_items.disabled ? 'opacity-50 cursor-not-allowed pointer-events-none bg-neutral-100 border-neutral-100' : 'bg-orange-500 hover:bg-orange-600 text-white'
                                                ]">
                                            <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </div>

                                </div>
                                <span class="text-xs text-neutral-400">{{ sub_items.pretty_price }}</span>
                            </label>
                        </div>

                    </div>
                    <!-- MULTIPLE -->


                    <hr class="border-neutral-100" />
                </template>
            </template>

            <!-- Special Instructions -->
            <div class="pb-4">
                <p class="text-[11px] uppercase tracking-wider text-ink-400 font-mono mb-2">
                    <?php echo qt("Special Instructions") ?>
                </p>
                <textarea v-model="special_instructions" rows="2"
                    placeholder="<?php echo qt("e.g. no pickles, extra sauce on the side...") ?>"
                    class="w-full rounded-xl border border-ink-200 bg-white px-3.5 py-2.5 text-[12.5px] outline-none focus:border-ember-500 resize-none"></textarea>
            </div>

        </div>
    </div>
    <!-- ── Scrollable Body ── -->

    <!-- ── Footer ── -->
    <div class="flex items-center justify-between mt-5 border-t border-neutral-100">
        <div class="flex items-center gap-3 bg-ink-100 rounded-full px-1 py-1">
            <button @click="item_qty > 1 ? item_qty-- : 1" class="qty-btn w-8 h-8 rounded-full bg-white flex items-center justify-center shadow-sm">
                <i data-lucide="minus" class="w-3.5 h-3.5"></i>
            </button>
            <span class="w-5 text-center font-mono text-[14px]">{{ item_qty }}</span>
            <button @click="item_qty++" class="qty-btn w-8 h-8 rounded-full bg-white flex items-center justify-center shadow-sm">
                <i data-lucide="plus" class="w-3.5 h-3.5"></i>
            </button>
        </div>
        <button
            @click="!is_request_bill ? AddToCart() : isAddmoreItems=true"
            :disabled="loading_add"
            class="flex-1 ml-3 bg-ink-950 text-white text-[13.5px] font-semibold py-3 rounded-xl active:scale-[.98] transition flex items-center justify-center gap-2">
            <!-- Add · <span class="font-mono">₱249.00</span> -->
            <template v-if="loading_add">
                <svg aria-hidden="true" role="status" class="w-4 h-4 me-2 text-white animate-spin" viewBox="0 0 100 101" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M100 50.5908C100 78.2051 77.6142 100.591 50 100.591C22.3858 100.591 0 78.2051 0 50.5908C0 22.9766 22.3858 0.59082 50 0.59082C77.6142 0.59082 100 22.9766 100 50.5908ZM9.08144 50.5908C9.08144 73.1895 27.4013 91.5094 50 91.5094C72.5987 91.5094 90.9186 73.1895 90.9186 50.5908C90.9186 27.9921 72.5987 9.67226 50 9.67226C27.4013 9.67226 9.08144 27.9921 9.08144 50.5908Z" fill="#E5E7EB" />
                    <path d="M93.9676 39.0409C96.393 38.4038 97.8624 35.9116 97.0079 33.5539C95.2932 28.8227 92.871 24.3692 89.8167 20.348C85.8452 15.1192 80.8826 10.7238 75.2124 7.41289C69.5422 4.10194 63.2754 1.94025 56.7698 1.05124C51.7666 0.367541 46.6976 0.446843 41.7345 1.27873C39.2613 1.69328 37.813 4.19778 38.4501 6.62326C39.0873 9.04874 41.5694 10.4717 44.0505 10.1071C47.8511 9.54855 51.7191 9.52689 55.5402 10.0491C60.8642 10.7766 65.9928 12.5457 70.6331 15.2552C75.2735 17.9648 79.3347 21.5619 82.5849 25.841C84.9175 28.9121 86.7997 32.2913 88.1811 35.8758C89.083 38.2158 91.5421 39.6781 93.9676 39.0409Z" fill="currentColor" />
                </svg>
            </template>
            {{ loading_add ? '<?php echo qt("Processing") ?>...' : (edit_row ? '<?php echo qt("Update cart") ?>' : '<?php echo qt("Add") ?>') }}
            <span v-if="!loading_add" class="font-mono">&middot; <money-format :amount="item_total"></money-format></span>
        </button>
    </div>
    <!-- ── Footer ── -->

</div>
<!-- main  -->