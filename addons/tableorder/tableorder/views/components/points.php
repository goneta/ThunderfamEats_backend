<div class="relative z-50 w-full max-h-[75vh] flex flex-col overflow-hidden">

    <!-- ── HEADER (Fixed Top) ── -->
    <div class="shrink-0 pb-3">
        <div class="flex items-center justify-between mb-1">
            <div>
                <h3 class="font-display text-[19px] font-semibold"><?php echo qt("Apply Points") ?></h3>
                <p class="text-[11.5px] text-ink-400 font-mono">{{data?.points_balance?.value}} <?php echo qt("points available to use") ?></p>
            </div>
            <button @click="pointsModal=!pointsModal" class="w-8 h-8 rounded-full bg-ink-100 flex items-center justify-center">
                <i data-lucide="x" class="w-3.5 h-3.5"></i>
            </button>
        </div>
    </div>
    <!-- ── HEADER ── -->

    <!-- ── Scrollable Body ── -->
    <div class="overflow-y-auto min-h-0 flex-1 space-y-3 pr-1 scrollbar-hide relative">

        <!-- <pre>{{settings?.points_use_thresholds}}</pre> -->

        <div class="space-y-2.5 mb-5">
            <template v-if="settings?.points_use_thresholds">
                <button v-for="items in pts_data" ::key="items"
                    @click="points_id=items.id;points=items.points"
                    class="w-full flex items-center justify-between rounded-xl border-2 px-4 py-3 border-ink-100"
                    :disabled="data?.points_balance?.raw<=items.points"
                    :class="{ 
                    'opacity-50 cursor-not-allowed pointer-events-none': data?.points_balance?.raw<=items.points,
                    '!border-ember-500 !bg-ember-50'  : points_id==items.id
                 }">
                    <span class="text-[14px] font-semibold text-ink-800">{{ items.label2 }}</span>
                    <span class="text-[12px] font-mono text-ink-400">{{ items.label }}</span>
                </button>
            </template>
            <template v-else>
                <input
                    v-model="points"
                    type="numeric"
                    placeholder="<?php echo qt("Enter points to convert to discount") ?>"
                    class="w-full rounded-xl border bg-white pl-5 pr-3.5 py-2.5 text-[13px] outline-none transition-colors border-ink-200 focus:border-ember-500 uppercase placeholder:normal-case" />
            </template>
        </div>

        <div class="flex items-center gap-2.5">
            <button type="button" @click="pointsModal=!pointsModal" class="flex-1 border border-ink-200 text-ink-700 text-[13px] font-semibold py-3 rounded-xl active:bg-ink-100">
                <?php echo qt("Cancel") ?>
            </button>
            <button @click="RedeemPoints"
                :disabled="redeem_pts_loading"
                class="flex flex-1 items-center justify-center bg-ink-950 hover:bg-black text-white text-[13.5px] font-semibold px-5 py-2.5 rounded-xl active:scale-[.98] transition shrink-0"
                :class="{
               'opacity-50 cursor-not-allowed pointer-events-none' : !canRedeemPts
             }">
                <svg v-if="redeem_pts_loading" aria-hidden="true" role="status" class="w-4 h-4 me-2 text-white animate-spin" viewBox="0 0 100 101" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M100 50.5908C100 78.2051 77.6142 100.591 50 100.591C22.3858 100.591 0 78.2051 0 50.5908C0 22.9766 22.3858 0.59082 50 0.59082C77.6142 0.59082 100 22.9766 100 50.5908ZM9.08144 50.5908C9.08144 73.1895 27.4013 91.5094 50 91.5094C72.5987 91.5094 90.9186 73.1895 90.9186 50.5908C90.9186 27.9921 72.5987 9.67226 50 9.67226C27.4013 9.67226 9.08144 27.9921 9.08144 50.5908Z" fill="#E5E7EB" />
                    <path d="M93.9676 39.0409C96.393 38.4038 97.8624 35.9116 97.0079 33.5539C95.2932 28.8227 92.871 24.3692 89.8167 20.348C85.8452 15.1192 80.8826 10.7238 75.2124 7.41289C69.5422 4.10194 63.2754 1.94025 56.7698 1.05124C51.7666 0.367541 46.6976 0.446843 41.7345 1.27873C39.2613 1.69328 37.813 4.19778 38.4501 6.62326C39.0873 9.04874 41.5694 10.4717 44.0505 10.1071C47.8511 9.54855 51.7191 9.52689 55.5402 10.0491C60.8642 10.7766 65.9928 12.5457 70.6331 15.2552C75.2735 17.9648 79.3347 21.5619 82.5849 25.841C84.9175 28.9121 86.7997 32.2913 88.1811 35.8758C89.083 38.2158 91.5421 39.6781 93.9676 39.0409Z" fill="currentColor" />
                </svg>
                {{ redeem_pts_loading ? '<?php echo qt("Processing") ?>...' : '<?php echo qt("Redeem now") ?>' }}
            </button>

        </div>

    </div>
    <!-- ── Scrollable Body ── -->

</div>