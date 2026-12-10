<div class="relative z-50 w-full max-h-[85vh] min-h-[50vh] flex flex-col overflow-hidden">

    <div class="flex items-center justify-between mb-4">
        <h3 class="font-display text-[19px] font-semibold"><?php echo qt("Vouchers / Coupons") ?></h3>
        <button @click="this.$emit('close')" class="w-8 h-8 rounded-full bg-ink-100 flex items-center justify-center">
            <i data-lucide="x" class="w-3.5 h-3.5"></i>
        </button>
    </div>


    <p class="text-[11px] uppercase tracking-wider text-ink-400 font-mono mb-2"><?php echo qt("Active") ?></p>

    <!-- ── Scrollable Body ── -->
    <div class="overflow-y-auto min-h-0 flex-1 space-y-3 pb-4 pr-1 scrollbar-hide relative">

        <div v-if="data?.items?.length<=0" class="text-center py-14">
            <div class="mb-2 flex justify-center">
                <i data-lucide="ticket-percent" class="w-6 h-6 text-ink-200"></i>
            </div>
            <p class="text-[13px] text-ink-400 px-6">
                <?php echo qt("You don't have any vouchers or coupons yet. Check back later for new offers.") ?>
            </p>
        </div>

        <div v-else class="space-y-2.5">
            <div v-for="items in data" :key="items" class="rounded-2xl border border-turmeric-300/50 bg-turmeric-100 p-3.5">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-full bg-white text-turmeric-600 flex items-center justify-center shrink-0">
                        <i data-lucide="badge-percent" class="w-4 h-4"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-[13.5px] font-semibold">{{ items.title }}</p>

                        </div>
                        <p class="text-[11px] text-ink-500 mt-0.5">{{ items.min_order }}</p>
                        <!-- <p v-if="items.max_order" class="text-[11px] text-ink-500 mt-0.5">{{ items.max_order }}</p>
                        <p v-if="items.max_discount_cap" class="text-[11px] text-ink-500 mt-0.5">{{ items.max_discount_cap }}</p> -->
                        <p class="text-[10.5px] text-ink-400 font-mono mt-1">
                            {{items.valid_to}}
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 mt-3">
                    <div class="flex-1 rounded-lg border border-turmeric-300/60 bg-white px-3 py-1.5 font-mono text-[12px] text-ink-700 tracking-wider text-center">
                        {{items.discount_code}}
                    </div>
                    <button @click="copyVoucherCode(items.discount_code)" class="shrink-0 w-8 h-8 rounded-lg bg-ink-950 text-white flex items-center justify-center">
                        <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                    </button>
                </div>
            </div>
        </div>

    </div>
    <!-- ── Scrollable Body ── -->




</div>