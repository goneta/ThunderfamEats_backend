<div id="start-app" v-cloak class="mx-auto relative min-h-screen bg-ink-50 shadow-2xl max-w-[480px] bg-white flex flex-col items-center justify-center">

    <div class="w-full bg-white rounded-3xl p-6 text-center max-w-[360px]">
        <div class="w-14 h-14 rounded-2xl bg-ember-50 text-ember-600 flex items-center justify-center mx-auto mb-4">
            <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-users-group">
                <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                <path d="M10 13a2 2 0 1 0 4 0a2 2 0 0 0 -4 0" />
                <path d="M8 21v-1a2 2 0 0 1 2 -2h4a2 2 0 0 1 2 2v1" />
                <path d="M15 5a2 2 0 1 0 4 0a2 2 0 0 0 -4 0" />
                <path d="M17 10h2a2 2 0 0 1 2 2v1" />
                <path d="M5 5a2 2 0 1 0 4 0a2 2 0 0 0 -4 0" />
                <path d="M3 13v-1a2 2 0 0 1 2 -2h2" />
            </svg>
        </div>
        <h1 class="font-display text-[20px] font-semibold text-ink-950 mb-2">
            <?php echo $start_label ?? '' ?>
        </h1>        
        <p class="text-[11px] text-ink-400 mt-2 flex items-center justify-center gap-1.5">
            <span class="h-4 w-4 shrink-0 border-2 border-slate-200 border-t-ember-500 rounded-full animate-spin"></span>
            <span><?php echo qt("Please wait while we process your request.") ?></span>
        </p>

    </div>

    <notification-alert ref="ref_alert"></notification-alert>

</div>