<div class="relative z-50 w-full max-h-[85vh] flex flex-col overflow-hidden">
    <!-- ── HEADER (Fixed Top) ── -->
    <div class="shrink-0 pb-3">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="font-display text-[19px] font-semibold"><?php echo qt("Need assistance?") ?></h3>
                <p class="text-[12.5px] text-ink-400 mb-4">
                    <?php echo qt("Choose what you need and our staff will be notified right away.") ?>
                </p>
            </div>
            <button @click="this.$emit('close')" class="w-8 h-8 rounded-full bg-ink-100 flex items-center justify-center">
                <i data-lucide="x" class="w-3.5 h-3.5"></i>
            </button>
        </div>
    </div>
    <!-- ── HEADER ── -->

    <!-- ── Scrollable Body ── -->
    <div class="overflow-y-auto min-h-0x min-h-[200px] flex-1 space-y-3 pb-4 pr-1 scrollbar-hide relative">


        <div v-if="loading"
            class="absolute inset-0 z-[100] flex items-center justify-center rounded-xl transition-all duration-300">
            <div class="flex flex-col items-center">
                <div class="h-8 w-8 border-4 border-slate-200 border-t-ember-500 rounded-full animate-spin"></div>
                <span class="mt-2 text-sm font-medium text-slate-600"><?php echo qt("loading") ?>...</span>
            </div>
        </div>

        <div class="grid grid-cols-3 gap-2.5 mb-5">
            <button v-for="items in request_list" :key="items"
                @click="setRequestItem(items)"
                class="radial-item flex flex-col items-center justify-center gap-1.5 rounded-2xl bg-white border border-ink-100 py-3.5 active:scale-95 active:bg-ink-100 transition">
                <i :data-lucide="items.icon" class="w-5 h-5 text-ember-600"></i>
                <span class="text-[10.5px] text-ink-600 text-center leading-tight">{{ items.value }}</span>
            </button>
        </div>


        <div v-if="hasRequestedList">
            <div class="flex items-center justify-between pr-1">
                <p class="text-[11px] uppercase tracking-wider text-ink-400 font-mono mb-2"><?php echo qt("Your requests") ?></p>
                <button @click="fecthCallRequestList"
                    class="p-1 rounded-lg text-ink-400 hover:text-ink-950 hover:bg-slate-100 transition active:scale-95 disabled:opacity-50 disabled:pointer-events-none">
                    <div v-if="loading" class="w-3.5 h-3.5 border-2 border-indigo-500 border-t-transparent rounded-full animate-spin"></div>
                    <span v-else>
                        <i data-lucide="rotate-cw" class="w-3.5 h-3.5"></i>
                    </span>
                    <span class="pointer-events-none absolute -bottom-10 left-1/2 -translate-x-1/2 whitespace-nowrap rounded-md bg-slate-900 px-2.5 py-1 text-[11px] font-medium text-white opacity-0 shadow-md transition-all group-hover:opacity-100 z-50">
                        <?php echo qt("Refresh") ?>
                    </span>
                </button>

            </div>
            <div class="space-y-2">
                <div v-for="items in requested_list" :key="items" class="flex items-center justify-between bg-white rounded-xl border border-ink-100 px-3.5 py-2.5">
                    <div class="flex items-center gap-2.5">
                        <i class="ti ti-bowl text-ink-500 text-[15px]"></i>
                        <div class="leading-tight">
                            <p class="text-[12px] text-ink-700">
                                {{items.request_type}}
                            </p>
                            <p class="text-[11px] text-slate-400">
                                {{items.message}}
                            </p>
                            <p class="text-[10px] font-mono text-ink-400">
                                {{items.created_at}}
                            </p>
                        </div>
                    </div>
                    <span class="text-[10px] font-mono px-2 py-1 rounded-full flex items-center gap-1"
                        :class="[
                    getStatusBg(items.status_raw)
                    ]">
                        <i :data-lucide="getStatuIcon(items.status_raw)" class="w-2.5 h-2.5"></i>
                        {{ items.status_raw=='pending' ? 'Sent' : items.status }}
                    </span>
                </div>
            </div>
        </div>

    </div>
    <!-- ── Scrollable Body ── -->

    <!-- ── Sticky Docked Footer ── -->
    <div class="shrink-0 pt-2 relative z-10">
        <button @click="this.$emit('showSpecialrequest')" class="w-full flex items-center justify-between rounded-xl border border-dashed border-ink-200 px-4 py-3 mb-5 active:bg-ink-100">
            <span class="flex items-center gap-2 text-[13px] text-ink-600">
                <i data-lucide="message-square-text" class="w-3.5 h-3.5"></i>
                <?php echo qt("Make a special request") ?>
            </span>
            <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-ink-400"></i>
        </button>
    </div>

</div>