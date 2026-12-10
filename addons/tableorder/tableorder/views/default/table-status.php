<div class="mx-auto relative min-h-screen bg-ink-50 shadow-2xl max-w-[480px]">

    <div class="fixed inset-0 z-[96] bg-ink-50 flex flex-col mx-auto max-w-[480px]">
        <div class="flex-1 overflow-y-auto px-6 flex flex-col items-center justify-center text-center">
            <div class="w-20 h-20 rounded-full bg-ink-100 text-ink-500 flex items-center justify-center mb-6">
                <i data-lucide="circle-x" class="w-3.5 h-3.5"></i>
            </div>
            <!-- <span class="inline-flex items-center gap-1.5 text-[10.5px] font-mono px-2.5 py-1 rounded-full bg-ink-100 text-ink-500 mb-4">
                <span class="w-4 h-4 rounded-full bg-turmeric-300 text-ink-950 text-[9px] font-bold flex items-center justify-center">12</span>Table 12
            </span> -->
            <h1 class="font-display text-[21px] font-semibold text-ink-950 mb-2 leading-snug">
                <?php echo qt("This table is currently occupied.") ?>
            </h1>
            <p class="text-[13px] text-ink-500 mb-8 max-w-[300px] leading-relaxed">
                <?php echo qt("Please ask the restaurant staff for assistance.") ?>
            </p>

            <div class="hidden">
                <button class="bg-ink-950 text-white text-[13px] font-semibold px-6 py-3 rounded-xl active:scale-[.98] transition flex items-center justify-center gap-2">
                    <i class="ti ti-bell-ringing-2 text-[15px]"></i> <span><?php echo qt("Notify staff") ?></span>
                </button>
            </div>
            <div class="flex items-center gap-2 text-leaf-700 bg-leaf-50 border border-leaf-100 rounded-xl px-4 py-2.5">
                <i class="ti ti-circle-check text-[15px]"></i>
                <span class="text-[12.5px] font-semibold"><?php echo qt("Staff notified") ?> &bullet; <?php echo qt("someone will be with you shortly.") ?></span>
            </div>
        </div>
    </div>

</div>