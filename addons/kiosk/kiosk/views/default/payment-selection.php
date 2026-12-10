<div id="app-pay" v-cloak class="mx-auto relative min-h-screen bg-ink-50 shadow-2xl max-w-[480px] flex flex-col">

    <div class="sticky top-0 z-10 bg-ink-50/80 backdrop-blur-md px-4 py-3 flex items-center justify-between border-b border-ink-100">
        <a href="<?php echo $back_url ?? 'history.back()' ?>" class="w-9 h-9 rounded-full flex items-center justify-center text-ink-600 hover:text-ink-950 hover:bg-ink-100/70 active:bg-ink-200/70 transition-colors">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-chevron-left">
                <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                <path d="M15 6l-6 6l6 6" />
            </svg>
        </a>
        <span class="text-xs font-semibold text-ink-700 tracking-wide uppercase">Pay Online</span>
        <div class="w-9"></div>
    </div>

    <!-- scroll body -->
    <div class="flex-1 overflow-y-auto px-6 pt-4 pb-6 flex flex-col items-center">


        <!-- Order Summary Card -->
        <div class="w-full rounded-2xl bg-white border border-ink-100 shadow-card p-5 mb-4 mt-4">
            <div class="text-[11px] uppercase tracking-wider text-ink-400 font-mono mb-3">
                <?php echo qt("Order Summary") ?>
            </div>

            <div class="flex items-center justify-between text-xs text-ink-600 pb-3 border-b border-ink-100">
                <span v-pre class="font-medium"><?php echo qt("Order #") ?><?php echo CHtml::encode($display_order_number ?? '') ?></span>
                <span v-pre class="font-mono bg-ink-100 text-ink-800 px-2 py-0.5 rounded-md font-semibold">
                    <?php echo CHtml::encode($restaurant_name ?? '') ?>
                </span>
            </div>

            <div class="pt-3 flex items-baseline justify-between">
                <span class="text-xs text-ink-500 font-medium"><?php echo qt("Amount Due") ?></span>
                <span v-pre class="font-mono text-2xl font-semibold text-ink-950"><?php echo CHtml::encode($total ?? '') ?></span>
            </div>
        </div>

        <div class="w-full rounded-2xl bg-white border border-ink-100 shadow-card p-5 mb-4">
            <p class="text-[11px] uppercase tracking-wider text-ink-400 font-mono mb-3">
                <?php echo qt("Choose a payment method") ?>
            </p>


            <template v-if="payment_list?.length>0">
                <div class="space-y-2.5">
                    <a v-for="(items,index) in payment_list" :key="items"
                        :href="items.payment_url"
                        class="w-full flex items-center justify-between rounded-xl border-2 border-ink-200 bg-white px-3.5 py-3
                 hover:bg-ember-50 hover:border-ember-500 active:scale-[0.99] transition-all duration-150 group cursor-pointer">
                        <span class="flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-lg text-xs font-bold flex items-center justify-center text-white shrink-0 shadow-sm"
                                :class="[
                              getColorClass(index,500)
                            ]">
                                {{items.initial}}
                            </span>
                            <span class="text-[13px] font-semibold text-ink-800 group-hover:text-ink-950">
                                {{items.payment_name}}
                            </span>
                        </span>
                        <span>
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-chevron-right">
                                <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                                <path d="M9 6l6 6l-6 6" />
                            </svg>
                        </span>
                    </a>
                </div>
            </template>
            <template v-else>
                <div class="w-12 h-12 rounded-full bg-ink-100/70 text-ink-400 flex items-center justify-center mb-3">
                    <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect width="20" height="14" x="2" y="5" rx="2" />
                        <line x1="2" x2="22" y1="10" y2="10" />
                        <line x1="6" x2="6.01" y1="15" y2="15" />
                        <line x1="10" x2="14" y1="15" y2="15" />
                    </svg>
                </div>
                <h4 class="text-xs font-semibold text-ink-800 mb-1"><?php echo qt("No payment methods available") ?></h4>
                <p class="text-[11.5px] text-ink-500 max-w-[240px] leading-relaxed">
                    <?php echo qt("There are currently no active gateways available for this order. Please ask staff for assistance.") ?>
                </p>
        </div>
        </template>



    </div>


</div>
<!-- scroll body -->

</div>