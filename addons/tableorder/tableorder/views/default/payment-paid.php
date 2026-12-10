<div class="mx-auto relative min-h-screen bg-ink-50 shadow-2xl max-w-[480px] flex flex-col justify-between">

    <div class="flex-1 overflow-y-auto px-6 pt-16 pb-6 flex flex-col items-center text-center justify-center">
        <!-- Status Icon -->
        <div class="w-20 h-20 rounded-full bg-amber-500 text-white flex items-center justify-center mb-5 icon-pop shadow-lg shadow-amber-500/20 shrink-0">
            <svg xmlns="http://www.w3.org/2000/svg" width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-receipt-check">
                <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                <path d="M5 21v-16a2 2 0 0 1 2 -2h10a2 2 0 0 1 2 2v16l-3 -2l-2 2l-2 -2l-2 2l-2 -2l-3 2" />
                <path d="M9 11l2 2l4 -4" />
            </svg>
        </div>

        <!-- Title & Subtitle -->
        <h1 class="font-display text-[24px] font-semibold text-ink-950 mb-1.5"><?php echo qt("Order Already Paid") ?></h1>
        <p class="text-[13px] text-ink-500 mb-8 max-w-[300px] leading-relaxed">
            <?php echo qt("This table's order has already been settled and completed.") ?>
        </p>

        <!-- Information Callout Box -->
        <div class="w-full rounded-2xl bg-white border border-amber-200/80 p-4 text-left flex items-start gap-3 shadow-card mb-6">
            <div class="w-5 h-5 rounded-full bg-amber-100 text-amber-700 flex items-center justify-center shrink-0 mt-0.5">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-info-circle">
                    <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                    <path d="M3 12a9 9 0 1 0 18 0a9 9 0 0 0 -18 0" />
                    <path d="M12 9h.01" />
                    <path d="M11 12h1v4h1" />
                </svg>
            </div>
            <p class="text-[12px] text-ink-600 leading-normal">
                <?php echo qt("New items or guests cannot be added to this bill while the restaurant finalizes the order.") ?>
            </p>
        </div>

        <!-- Footer Help Text -->
        <p class="text-[11.5px] text-ink-400 max-w-[320px] leading-relaxed">
            <?php echo qt("If you need to place a new order, please ask a staff member to open a new session for your table.") ?>
        </p>
    </div>

    <!-- Action Button -->
    <div class="px-6 pb-8 pt-2">
        <a href="<?php echo $redirect ?? '#'; ?>" class="w-full bg-ink-950 text-white text-[13.5px] font-semibold py-3.5 rounded-xl active:scale-[.98] transition flex items-center justify-center gap-2 shadow-sm">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-refresh">
                <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                <path d="M20 11a8.1 8.1 0 0 0 -15.5 -2m-.5 -4v4h4" />
                <path d="M4 13a8.1 8.1 0 0 0 15.5 2m.5 4v-4h-4" />
            </svg>
            <span><?php echo qt("Refresh Page") ?></span>
        </a>
    </div>

</div>