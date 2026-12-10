<div class="relative z-50 w-full max-h-[85vh] min-h-[50vh] flex flex-col overflow-hidden">

    <template v-if="order_data?.items?.length>0">
        <div class="flex items-center justify-between mb-5">
            <button @click="order_data=null" class="w-8 h-8 rounded-full bg-ink-100 flex items-center justify-center">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
            </button>
            <h3 class="font-display text-[17px] font-semibold"><?php echo qt("Order #") ?>{{ order_info?.display_order_number }}</h3>
            <button @click="this.$emit('close')" class="w-8 h-8 rounded-full bg-ink-100 flex items-center justify-center">
                <i data-lucide="x" class="w-3.5 h-3.5"></i>
            </button>
        </div>
        <p class="text-[11px] uppercase tracking-wider text-ink-400 font-mono mb-2">
            <template v-if="order_info?.order_type=='dinein'">
                {{order_info?.place_on_raw}} &bullet; {{TableInfo?.display_name}} &bullet; {{order_info?.order_type1}}
            </template>
            <template v-else>
                {{order_info?.place_on_raw}} &bullet; {{order_info?.order_type1}}
            </template>
        </p>
    </template>

    <template v-else>
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-display text-[19px] font-semibold"><?php echo qt("My Orders") ?></h3>
            <button @click="this.$emit('close')" class="w-8 h-8 rounded-full bg-ink-100 flex items-center justify-center">
                <i data-lucide="x" class="w-3.5 h-3.5"></i>
            </button>
        </div>
        <p class="text-[11px] uppercase tracking-wider text-ink-400 font-mono mb-2"><?php echo qt("Past orders") ?></p>
    </template>


    <!-- ── Scrollable Body ── -->
    <div class="overflow-y-auto min-h-0 flex-1 space-y-3 pb-4 pr-1 scrollbar-hide relative">


        <div v-if="loading || reloading"
            :class="reloading ? 'absolute inset-0 z-[100] bg-white/60 backdrop-blur-[2px] rounded-xl' : 'min-h-[30vh]'"
            class="flex flex-col items-center justify-center transition-all duration-300">
            <div class="h-8 w-8 border-4 border-slate-200 border-t-ember-500 rounded-full animate-spin"></div>
            <p class="mt-2 text-sm font-medium" :class="reloading ? 'text-slate-600' : 'text-indigo-900'">
                {{ loading ? '<?= qt("loading") ?>...' : '<?= qt("Updating") ?>...' }}
            </p>
        </div>



        <template v-if="order_data?.items?.length>0">
            <!-- ORDER DETAILS -->
            <div v-for="items in order_data?.items" :key="items" class="flex items-start gap-3 bg-white rounded-xl border border-ink-100 p-3">
                <div class="flex-1 min-w-0">
                    <p class="text-[13px] font-medium">
                        {{items.item_name}}
                        <span v-if="items.price.size_name">( {{items.price.size_name}} )</span>
                    </p>
                    <p class="text-[11px] text-ink-400 mt-0.5">
                        <template v-if="items.attributes != ''">
                            <template
                                v-for="attributes in items.attributes"
                                :key="attributes">
                                <template v-for="(attributes_data, attributes_index) in attributes">
                                    {{ attributes_data
                                }}<template v-if="attributes_index < attributes.length - 1">,
                                    </template>
                                </template>
                            </template>
                        </template>
                    </p>

                    <div class="flex items-center justify-between mt-2">
                        <span class="font-mono text-[12.5px] text-ink-600">
                            <template v-if="items.price.discount > 0">
                                <span>
                                    <del>{{ items.price.pretty_price }}</del>
                                    {{ items.price.pretty_price_after_discount }}
                                </span>
                            </template>
                            <template v-else>
                                <span>{{ items.price.pretty_price }}</span>
                            </template>
                            &times; {{items.qty}}
                        </span>
                        <div class="flex items-center gap-2">
                            <span class="font-mono text-[12.5px] font-semibold shrink-0">
                                {{ items.price?.pretty_total_after_discount }}
                            </span>
                        </div>
                    </div>

                    <!-- ADDONS -->
                    <div class="pl-4 space-y-1 mt-1 mb-1">
                        <template v-for="addons in items.addons" :key="addons">
                            <div v-for="(addon_items,addons_index) in addons.addon_items" :key="addon_items" class="flex items-center justify-between">
                                <div class="flex items-center gap-1.5">
                                    <div class="w-1 h-1 rounded-full bg-orange-600 shrink-0"></div>
                                    <span class="text-[12px] text-stone-500">{{ addon_items.sub_item_name }} <span class="text-stone-400">×{{addon_items.qty}}</span>
                                    </span>
                                </div>
                                <span class="text-[12px] font-medium text-stone-500">+{{ addon_items.pretty_addons_total  }}</span>
                            </div>
                        </template>

                        <!-- Note -->
                        <div v-if="items.special_instructions" class="flex items-center gap-1.5 mb-1 pt-1.5 border-t border-stone-200">
                            <svg class="w-3 h-3 text-stone-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.586 3.586a2 2 0 112.828 2.828L12 14l-4 1 1-4 8.586-8.414z"></path>
                            </svg>
                            <span class="text-xs text-stone-400 italic">
                                {{ items.special_instructions }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Totals summary -->
            <div class="border-t border-ink-100 pt-3 space-y-1.5 pb-2">
                <div v-for="itemSummary in order_data?.summary" :key="itemSummary" class="flex items-center justify-between text-[12.5px] text-ink-600"
                    :class="[
                   itemSummary.type=='total' ? 'text-[15.5px] font-semibold pt-1.5' :''
                ]">
                    <span>{{ itemSummary.name }}</span>
                    <span class="font-mono"
                        :class="[
                   itemSummary.type=='total' ? 'text-ember-600' :''
                ]">{{ itemSummary.value }}</span>
                </div>
            </div>


        </template>

        <template v-else>

            <!-- ORDER LIST -->

            <div v-if="data?.items?.length<=0" class="text-center py-14">
                <div class="mb-2 flex justify-center">
                    <i data-lucide="shopping-bag" class="w-6 h-6 text-ink-200"></i>
                </div>
                <p class="text-[13px] text-ink-400 px-6">
                    <?= qt("You haven't placed any orders yet. Start exploring and place your first order!") ?>
                </p>
            </div>

            <div v-else class="space-y-2.5">
                <button v-for="items in data?.items" :key="items"
                    @click="getOrder(items.order_uuid)" class="w-full text-left rounded-2xl border border-ink-100 bg-white p-3.5 flex items-center gap-3 active:bg-ink-50">
                    <div class="w-10 h-10 rounded-full bg-ink-100 text-ink-600 flex items-center justify-center shrink-0">
                        <i data-lucide="receipt-text" class="w-4 h-4"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[13px] font-semibold">{{ items.display_order_number }}</span>
                            <span class="text-[9.5px] font-mono px-2 py-0.5 rounded-full shrink-0 capitalize"
                                :class="`bg-status-${items.status_raw}/10 text-status-${items.status_raw}`">
                                {{items.status}}
                            </span>
                        </div>
                        <p class="text-[11px] text-ink-400 mt-0.5 truncate">
                            {{ items.date_created }} &bull; {{ items.total_items }}
                        </p>
                    </div>
                    <div class="text-right shrink-0">
                        <p class="font-mono text-[12.5px] font-semibold">
                            {{items.total}}
                        </p>
                        <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-ink-300"></i>
                    </div>
                </button>
            </div>

        </template>

    </div>
    <!-- END BODY -->

    <template v-if="order_data?.items?.length>0">
        <div class="space-y-3">
            <button @click="orderAgain"
                :disabled="order_again_loading"
                class="w-full bg-ink-950 text-white text-[13.5px] font-semibold py-3 rounded-xl active:scale-[.98] transition flex items-center justify-center gap-2">

                <svg v-if="order_again_loading" aria-hidden="true" role="status" class="w-4 h-4 me-2 text-white animate-spin" viewBox="0 0 100 101" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M100 50.5908C100 78.2051 77.6142 100.591 50 100.591C22.3858 100.591 0 78.2051 0 50.5908C0 22.9766 22.3858 0.59082 50 0.59082C77.6142 0.59082 100 22.9766 100 50.5908ZM9.08144 50.5908C9.08144 73.1895 27.4013 91.5094 50 91.5094C72.5987 91.5094 90.9186 73.1895 90.9186 50.5908C90.9186 27.9921 72.5987 9.67226 50 9.67226C27.4013 9.67226 9.08144 27.9921 9.08144 50.5908Z" fill="#E5E7EB" />
                    <path d="M93.9676 39.0409C96.393 38.4038 97.8624 35.9116 97.0079 33.5539C95.2932 28.8227 92.871 24.3692 89.8167 20.348C85.8452 15.1192 80.8826 10.7238 75.2124 7.41289C69.5422 4.10194 63.2754 1.94025 56.7698 1.05124C51.7666 0.367541 46.6976 0.446843 41.7345 1.27873C39.2613 1.69328 37.813 4.19778 38.4501 6.62326C39.0873 9.04874 41.5694 10.4717 44.0505 10.1071C47.8511 9.54855 51.7191 9.52689 55.5402 10.0491C60.8642 10.7766 65.9928 12.5457 70.6331 15.2552C75.2735 17.9648 79.3347 21.5619 82.5849 25.841C84.9175 28.9121 86.7997 32.2913 88.1811 35.8758C89.083 38.2158 91.5421 39.6781 93.9676 39.0409Z" fill="currentColor" />
                </svg>
                <span v-else>
                    <i data-lucide="repeat" class="w-3.5 h-3.5"></i>
                </span>
                <span>
                    {{ order_again_loading ? '<?= qt("Processing"); ?>...' : '<?= qt("Order this again"); ?>' }}
                </span>
            </button>

            <button @click="viewReceipt" class="w-full border border-ink-200 text-ink-700 text-[13px] font-semibold py-3 rounded-xl active:bg-ink-100 flex items-center justify-center gap-2">
                <i data-lucide="receipt-text" class="w-3.5 h-3.5"></i>
                <span><?= qt("View Receipt"); ?></span>
            </button>
        </div>
    </template>

    <template v-else>
        <!-- PAGINATIONS -->
        <div v-if="data?.items?.length > 0 && !loading" class="items-center justify-between mt-4 pt-3 border-t border-ink-100 flex">
            <button @click="PaginateTo(data?.current_page - 1)" :disabled="data?.current_page === 1" class="w-8 h-8 rounded-full flex items-center justify-center shrink-0 active:bg-ink-100"
                :class="{
          'text-ink-200' :data?.current_page === 1,
          'text-ink-600' :data?.current_page != 1,
        }">
                <i data-lucide="chevron-left" class="w-3.5 h-3.5"></i>
            </button>
            <div class="flex items-center gap-1">
                <button
                    v-for="page in displayedPages"
                    :key="page"
                    @click="PaginateTo(page)"
                    class="w-7 h-7 rounded-full text-[11.5px] font-mono font-semibold flex items-center justify-center shrink-0 transition-colors"
                    :class="{
                'bg-ink-950 text-white': data?.current_page === page,
                'text-ink-600 hover:bg-ink-100': data?.current_page !== page
            }">
                    {{ page }}
                </button>
            </div>
            <button @click="PaginateTo(data?.current_page + 1)" :disabled="data?.current_page === data?.total_pages" class="w-8 h-8 rounded-full flex items-center justify-center shrink-0 active:bg-ink-100"
                :class="{
          'text-ink-600' : data?.current_page === data?.total_pages,
          'text-ink-200' : data?.current_page != data?.total_pages,
        }">
                <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
            </button>
        </div>
    </template>

</div>