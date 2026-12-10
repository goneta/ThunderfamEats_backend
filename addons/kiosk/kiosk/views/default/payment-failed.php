<div class="mx-auto relative min-h-screen bg-ink-50 shadow-2xl max-w-[480px] flex flex-col justify-between">

    <div class="flex-1 overflow-y-auto px-6 pt-16 pb-6 flex flex-col items-center text-center justify-center">
        <div class="w-20 h-20 rounded-full bg-rose-500 text-white flex items-center justify-center mb-5 icon-pop shadow-lg shadow-rose-500/20 shrink-0">
            <svg xmlns="http://www.w3.org/2000/svg" width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-receipt-off">
                <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                <path d="M5 21v-16m2 -2h10a2 2 0 0 1 2 2v10m0 4v2l-3 -2l-2 2l-2 -2l-2 2l-2 -2l-3 2" />
                <path d="M3 3l18 18" />
            </svg>
        </div>

        <h1 class="font-display text-[24px] font-semibold text-ink-950 mb-1.5"><?php echo qt("Payment Failed") ?></h1>
        <p class="text-[13px] text-ink-500 mb-6 max-w-[300px] leading-relaxed">
            <?php echo qt("We couldn't process your payment. Your order has not been placed yet.") ?>
        </p>

        <div class="w-full rounded-2xl bg-rose-50 border border-rose-200/80 p-4 text-left flex items-start gap-3 shadow-card mb-6">
            <div class="w-5 h-5 rounded-full bg-rose-100 text-rose-700 flex items-center justify-center shrink-0 mt-0.5">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-alert-circle">
                    <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                    <path d="M3 12a9 9 0 1 0 18 0a9 9 0 0 0 -18 0" />
                    <path d="M12 8v4" />
                    <path d="M12 16h.01" />
                </svg>
            </div>
            <div class="flex-1">
                <span class="block text-[11px] font-bold text-rose-800 uppercase tracking-wider mb-0.5"><?php echo qt("Reason") ?></span>
                <p class="text-[12.5px] font-medium text-rose-950 leading-normal">
                    <?php echo htmlspecialchars($error_message ?? qt("Transaction was declined by the bank or gateway."), ENT_QUOTES, 'UTF-8'); ?>
                </p>
            </div>
        </div>

        <p class="text-[11.5px] text-ink-400 max-w-[320px] leading-relaxed">
            <?php echo qt("Please check your payment credentials, or switch to paying with cash/card at the counter.") ?>
        </p>
    </div>

    <!-- Action Buttons -->
    <div class="px-6 pb-8 pt-2 flex flex-col gap-2.5">
        <a href="<?php echo CHtml::encode($retry_payment_url ?? '#'); ?>" class="w-full bg-rose-600 hover:bg-rose-700 text-white text-[13.5px] font-semibold py-3.5 rounded-xl active:scale-[.98] transition flex items-center justify-center gap-2 shadow-sm">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-refresh">
                <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                <path d="M20 11a8.1 8.1 0 0 0 -15.5 -2m-.5 -4v4h4" />
                <path d="M4 13a8.1 8.1 0 0 0 15.5 2m.5 4v-4h-4" />
            </svg>
            <span><?php echo qt("Try Payment Again") ?></span>
        </a>

        <a href="<?php echo CHtml::encode($change_payment_url ?? '#'); ?>" class="w-full bg-white border border-ink-200 text-ink-700 text-[13.5px] font-semibold py-3 rounded-xl active:scale-[.98] transition flex items-center justify-center gap-2">
            <span><?php echo qt("Change Payment Method") ?></span>
        </a>
    </div>

</div>