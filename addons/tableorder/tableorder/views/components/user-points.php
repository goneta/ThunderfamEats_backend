<div class="relative z-50 w-full max-h-[85vh] min-h-[50vh] flex flex-col overflow-hidden">

    <div class="flex items-center justify-between mb-4">
        <h3 class="font-display text-[19px] font-semibold"><?= qt("Loyalty Points"); ?></h3>
        <button @click="this.$emit('close')" class="w-8 h-8 rounded-full bg-ink-100 flex items-center justify-center">
            <i data-lucide="x" class="w-3.5 h-3.5"></i>
        </button>
    </div>


    <div class="rounded-2xl p-5 mb-4 relative overflow-hidden text-ink-950" style="background:linear-gradient(135deg, #fdedc7 0%, #ffdcc7 100%);">
        <div class="weave-light absolute inset-0 opacity-30"></div>
        <p class="relative text-[11px] uppercase tracking-wider text-ink-950/50 font-mono mb-1"><?= qt("Points Balance"); ?></p>
        <p id="loyaltyPointsAmount" class="relative font-display text-[34px] font-semibold leading-none">{{data?.balance_raw ?? 0}} pts</p>
        <p id="loyaltyNextTier" class="relative text-[11px] text-ink-950/60 mt-2">
            {{ data?.pts_needed ?? '' }}
        </p>
        <div v-if="useThreshold" class="relative w-full h-2 rounded-full bg-white/50 mt-1.5 overflow-hidden">
            <div class="h-full bg-ember-500 rounded-full transition-all" :style="`width: ${data?.pts_progress}%;`"></div>
        </div>
    </div>

    <p class="text-[11px] uppercase tracking-wider text-ink-400 font-mono mb-2"><?= qt("Points history"); ?></p>

    <!-- ── Scrollable Body ── -->
    <div class="overflow-y-auto min-h-0 flex-1 space-y-3 pb-4 pr-1 scrollbar-hide relative">

        <div v-if="loading || reloading"
            :class="reloading ? 'absolute inset-0 z-[100] bg-white/60 backdrop-blur-[2px] rounded-xl' : 'min-h-[30vh]'"
            class="flex flex-col items-center justify-center transition-all duration-300">
            <div class="h-8 w-8 border-4 border-slate-200 border-t-ember-500 rounded-full animate-spin"></div>
            <p class="mt-2 text-sm font-medium" :class="reloading ? 'text-slate-600' : 'text-indigo-900'">
                {{ loading ? '<?= t("Loading"); ?>...' : '<?= qt("Updating"); ?>...' }}
            </p>
        </div>

        <div v-if="data?.items?.length<=0" class="text-center py-14">
            <div class="mb-2 flex justify-center">
                <i data-lucide="coins" class="w-6 h-6 text-ink-200"></i>
            </div>
            <p class="text-[13px] text-ink-400 px-6">
                <?= qt("You haven't earned any loyalty points yet. Place an order and start earning rewards!"); ?>
            </p>
        </div>

        <div v-else class="space-y-2">
            <div v-for="items in data?.items" :key="items" class="flex items-center gap-3 bg-white rounded-xl border border-ink-100 p-3">
                <div class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0"
                    :class="items.transaction_type === 'debit' ? 'bg-gray-50 text-dark' : 'bg-amber-50 text-amber-600'">
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-[12.5px] font-medium truncate">
                        {{items.transaction_description}}
                    </p>
                    <p class="text-[10.5px] text-ink-400 font-mono">
                        {{items.transaction_date}}
                    </p>
                </div>
                <span class="font-mono text-[12.5px] font-semibold shrink-0"
                    :class="items.transaction_type === 'debit' ? 'text-dark' : 'text-amber-600'">
                    {{ items.transaction_type!='debit'?'+':'-' }}{{ items.pts }} <?= qt("pts"); ?>
                </span>
            </div>
        </div>

    </div>
    <!-- ── Scrollable Body ── -->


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

</div>