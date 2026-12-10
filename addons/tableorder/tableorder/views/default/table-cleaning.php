<div class="mx-auto relative min-h-screen bg-ink-50 shadow-2xl max-w-[480px] flex flex-col justify-between">

    <div class="flex-1 overflow-y-auto px-6 pt-16 pb-6 flex flex-col items-center text-center justify-center">
        <!-- Status Icon -->
        <div class="w-20 h-20 rounded-full bg-sky-500 text-white flex items-center justify-center mb-5 icon-pop shadow-lg shadow-sky-500/20 shrink-0">
            <svg xmlns="http://www.w3.org/2000/svg" width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-sparkles">
                <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                <path d="M16 18a2 2 0 0 1 2 2a2 2 0 0 1 2 -2a2 2 0 0 1 -2 -2a2 2 0 0 1 -2 2z" />
                <path d="M16 6a2 2 0 0 1 2 2a2 2 0 0 1 2 -2a2 2 0 0 1 -2 -2a2 2 0 0 1 -2 2z" />
                <path d="M9 18a6 6 0 0 1 6 -6a6 6 0 0 1 -6 -6a6 6 0 0 1 -6 6a6 6 0 0 1 6 6z" />
            </svg>
        </div>

        <!-- Title & Subtitle -->
        <h1 class="font-display text-[24px] font-semibold text-ink-950 mb-1.5"><?php echo qt("Table Being Cleaned") ?></h1>
        <p class="text-[13px] text-ink-500 mb-8 max-w-[300px] leading-relaxed">
            <?php echo qt("This table is currently being cleaned and prepared for the next guests.") ?>
        </p>

        <!-- Information Callout Box -->
        <div class="w-full rounded-2xl bg-white border border-sky-200/80 p-4 text-left flex items-start gap-3 shadow-card mb-6">
            <div class="w-5 h-5 rounded-full bg-sky-100 text-sky-700 flex items-center justify-center shrink-0 mt-0.5">
                <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-sparkles">
                    <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                    <path d="M16 18a2 2 0 0 1 2 2a2 2 0 0 1 2 -2a2 2 0 0 1 -2 -2a2 2 0 0 1 -2 2m0 -12a2 2 0 0 1 2 2a2 2 0 0 1 2 -2a2 2 0 0 1 -2 -2a2 2 0 0 1 -2 2m-7 12a6 6 0 0 1 6 -6a6 6 0 0 1 -6 -6a6 6 0 0 1 -6 6a6 6 0 0 1 6 6" />
                </svg>
            </div>
            <p class="text-[12px] text-ink-600 leading-normal">
                <?php echo qt("Ordering is temporarily paused while restaurant staff reset and sanitize this table.") ?>
            </p>
        </div>

        <!-- Footer Help Text -->
        <p class="text-[11.5px] text-ink-400 max-w-[320px] leading-relaxed">
            <?php echo qt("Please wait a moment or notify a staff member if you have already been seated.") ?>
        </p>
    </div>

    <!-- Action Button -->
    <div class="px-6 pb-8 pt-2">
        <a href="<?php echo $redirect ?? '#'; ?>" onclick="window.location.reload()" class="w-full bg-ink-950 text-white text-[13.5px] font-semibold py-3.5 rounded-xl active:scale-[.98] transition flex items-center justify-center gap-2 shadow-sm">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-refresh">
                <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                <path d="M20 11a8.1 8.1 0 0 0 -15.5 -2m-.5 -4v4h4" />
                <path d="M4 13a8.1 8.1 0 0 0 15.5 2m.5 4v-4h-4" />
            </svg>
            <span><?php echo qt("Check Availability Again") ?></span>
        </a>
    </div>

</div>