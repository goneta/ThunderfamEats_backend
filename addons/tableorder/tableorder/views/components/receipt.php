<div class="relative z-50 w-full max-h-[75vh] flex flex-col overflow-hidden">
    <div class="sticky top-0 z-10 backdrop-blur px-4 py-3 flex items-center justify-between">
        <button @click="this.$emit('close')" class="w-8 h-8 rounded-full bg-white shadow-sm flex items-center justify-center">
            <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
        </button>
        <h3 class="font-display text-[16px] font-semibold"><?php echo qt("Receipt") ?></h3>
        <button class="w-8 h-8 rounded-full bg-white shadow-sm flex items-center justify-center">
            <i data-lucide="share-2" class="w-3.5 h-3.5"></i>
        </button>
    </div>


    <div class="overflow-y-auto min-h-0 flex-1 space-y-3 pb-4 pr-1 scrollbar-hide relative">
        <div class="bg-white rounded-2xl shadow-card p-6 mx-auto max-w-[360px]">
            <div class="text-center mb-4">
                <div v-if="!merchant?.logo" class="w-11 h-11 rounded-full bg-ember-500 text-white flex items-center justify-center mx-auto mb-2 font-display text-[15px] font-semibold">
                    AN
                </div>
                <div v-else class="w-11 h-11 rounded-full bg-white flex items-center justify-center mx-auto mb-2 overflow-hidden border border-ink-100 shadow-sm">
                    <img :src="merchant?.url_logo" :alt="merchant?.restaurant_name" class="w-full h-full object-contain">
                </div>
                <p class="font-display text-[15px] font-semibold">
                    {{merchant?.restaurant_name}}
                </p>
                <p class="text-[10.5px] text-ink-400 mt-0.5"><?php echo qt("Thank you for dining with us!") ?></p>
            </div>


            <div class="border-t border-dashed border-ink-200 my-3"></div>

            <div class="space-y-1 text-[11.5px] text-ink-500 font-mono mb-3">
                <div class="flex items-center justify-between">
                    <span><?php echo qt("Order") ?></span>
                    <span id="receiptOrderNumber" class="text-ink-800">#{{order_info?.display_order_number}}</span>
                </div>
                <div v-if="TableInfo?.display_name" class="flex items-center justify-between">
                    <span><?php echo qt("Table") ?></span>
                    <span class="text-ink-800">{{ TableInfo?.display_name }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <span><?php echo qt("Date") ?></span>
                    <span class="text-ink-800">
                        {{order_info?.place_on_raw}}
                    </span>
                </div>
            </div>

            <div class="border-t border-dashed border-ink-200 my-3"></div>

            <div class="space-y-1.5 mb-3">
                <div v-for="items in data?.items" :key="items" class="flex items-start justify-between text-[12px] py-0.5">
                    <span class="text-ink-700 pr-2">
                        <!-- 1× Sinigang na Baboy -->
                        {{items.qty}}&times; {{items.item_name}} <span v-if="items.price.size_name">( {{items.price.size_name}} )</span>
                    </span>
                    <span class="font-mono text-ink-800 shrink-0">
                        {{ items.price?.pretty_total_after_discount }}
                    </span>
                </div>
            </div>

            <div class="border-t border-dashed border-ink-200 my-3"></div>

            <div class="space-y-1.5 text-[12px]">
                <template v-for="itemSummary in data?.summary" :key="itemSummary">
                    <div v-if="itemSummary.type!='total'" class="flex items-center justify-between text-ink-500">
                        <span>{{ itemSummary.name }}</span>
                        <span id="receiptSubtotal" class="font-mono text-ink-700">{{ itemSummary.value }}</span>
                    </div>
                </template>
            </div>

            <div class="border-t border-dashed border-ink-200 my-3"></div>

            <div class="flex items-center justify-between text-[16px] font-semibold mb-3">
                <span><?php echo qt("Total") ?></span><span id="receiptTotal" class="font-mono text-ember-600">
                    {{geOrderTotal?.value}}
                </span>
            </div>

            <div class="rounded-xl bg-leaf-50 border border-leaf-100 px-3.5 py-2.5 flex items-center justify-between text-[11.5px]">
                <span class="flex items-center gap-1.5 text-leaf-700 font-semibold">
                    <i data-lucide="check" class="w-3.5 h-3.5"></i>
                    <span>
                        <!-- Paid via At the table -->
                        <?php echo qt("Paid via") ?> {{order_info?.payment_name1}}
                    </span>
                    <!-- <span class="font-mono text-leaf-600">123</span> -->
            </div>

            <div class="border-t border-dashed border-ink-200 my-4"></div>
            <p class="text-center text-[10.5px] text-ink-400 leading-relaxed">
                <?php echo qt("This receipt was generated digitally.") ?><br>
                <?php echo qt("Thank you for your visit!") ?>
            </p>
        </div>
    </div>
</div>