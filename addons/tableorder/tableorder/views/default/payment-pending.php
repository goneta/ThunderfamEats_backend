<div id="verify-payment" v-cloak class="mx-auto relative min-h-screen bg-ink-50 shadow-2xl max-w-[480px] flex flex-col justify-between">

    <div class="flex-1 overflow-y-auto px-6 pt-16 pb-6 flex flex-col items-center text-center justify-center">
        <!-- Status Icon (Animated Loading Spinner) -->
        <div class="relative w-20 h-20 flex items-center justify-center mb-5 shrink-0">
            <!-- Pulsing outer ring -->
            <div class="absolute inset-0 rounded-full bg-sky-500/20 animate-ping"></div>
            <!-- Main Spinner Container -->
            <div class="w-20 h-20 rounded-full bg-sky-500 text-white flex items-center justify-center icon-pop shadow-lg shadow-sky-500/20 relative z-10">
                <svg class="animate-spin" xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                    <path d="M12 3a9 9 0 1 0 9 9" />
                </svg>
            </div>
        </div>

        <h1 class="font-display text-[24px] font-semibold text-ink-950 mb-1.5"><?php echo qt("Confirming Your Payment") ?></h1>
        <p class="text-[13px] text-ink-500 mb-8 max-w-[300px] leading-relaxed">            
            <?php echo qt("Please wait a moment while we confirm your payment with the gateway.") ?>
        </p>

        <div class="w-full rounded-2xl bg-white border border-sky-200/80 p-4 text-left flex items-start gap-3 shadow-card mb-6">
            <div class="w-5 h-5 rounded-full bg-sky-100 text-sky-700 flex items-center justify-center shrink-0 mt-0.5">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-clock">
                    <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                    <path d="M3 12a9 9 0 1 0 18 0a9 9 0 0 0 -18 0" />
                    <path d="M12 7v5l3 3" />
                </svg>
            </div>
            <div class="flex-1">
                <span class="block text-[11px] font-bold text-sky-800 uppercase tracking-wider mb-0.5"><?php echo qt("Processing Order") ?></span>
                <p class="text-[12px] text-ink-600 leading-normal">                    
                    <?php echo qt("This usually takes a few seconds. This page will automatically update as soon as payment is verified.") ?>
                </p>
            </div>
        </div>

        <p class="text-[11.5px] text-ink-400 max-w-[320px] leading-relaxed">            
            <?php echo qt("Please do not navigate away or close this page while we process your transaction.") ?>
        </p>
    </div>

    <div class="px-6 pb-8 pt-2">
        <!-- <button @click="startPolling" class="w-full bg-ink-950 text-white text-[13.5px] font-semibold py-3.5 rounded-xl active:scale-[.98] transition flex items-center justify-center gap-2 shadow-sm">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-refresh">
                <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                <path d="M20 11a8.1 8.1 0 0 0 -15.5 -2m-.5 -4v4h4" />
                <path d="M4 13a8.1 8.1 0 0 0 15.5 2m.5 4v-4h-4" />
            </svg>
            <span>Check Status Now</span>
        </button> -->
         <a href="<?php echo $change_payment_url ?? '#'; ?>" class="w-full bg-white border border-ink-200 text-ink-700 text-[13.5px] font-semibold py-3 rounded-xl active:scale-[.98] transition flex items-center justify-center gap-2">
            <span><?php echo qt("Change Payment Method") ?></span>
        </a>
    </div>

</div>