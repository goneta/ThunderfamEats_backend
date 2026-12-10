<div class="relative z-50 w-full max-h-[85vh] min-h-[50vh] flex flex-col overflow-hidden">

    <div class="flex items-center justify-between mb-4">
        <h3 class="font-display text-[19px] font-semibold"><?php echo qt("Favorites") ?></h3>
        <button @click="this.$emit('close')" class="w-8 h-8 rounded-full bg-ink-100 flex items-center justify-center">
            <i data-lucide="x" class="w-3.5 h-3.5"></i>
        </button>
    </div>

    <!-- ── Scrollable Body ── -->
    <div class="overflow-y-auto min-h-0 flex-1 space-y-3 pb-4 pr-1 scrollbar-hide relative">

        <div v-if="loading || reloading"
            :class="reloading ? 'absolute inset-0 z-[100] bg-white/60 backdrop-blur-[2px] rounded-xl' : 'min-h-[30vh]'"
            class="flex flex-col items-center justify-center transition-all duration-300">
            <div class="h-8 w-8 border-4 border-slate-200 border-t-ember-500 rounded-full animate-spin"></div>
            <p class="mt-2 text-sm font-medium" :class="reloading ? 'text-slate-600' : 'text-indigo-900'">
                {{ loading ? '<?= t("Loading") ?>...' : 'Updating...' }}
            </p>
        </div>

        <div v-if="data?.items?.length<=0" class="text-center py-14">
            <div class="mb-2 flex justify-center">
                <i data-lucide="heart" class="w-6 h-6 text-ink-200"></i>
            </div>
            <p class="text-[13px] text-ink-400 px-6">
                <?php echo qt("No favorites yet. tap the heart on any dish to save it here.") ?>
            </p>
        </div>

        <div v-else class="space-y-3">
            <div v-for="items in data?.items" :key="items" class="card-item transition bg-white rounded-2xl border border-ink-100 shadow-card p-3 flex gap-3 xcursor-pointer relative">
                <button @click="addTofav(items)" class="absolute top-2.5 right-2.5 w-7 h-7 rounded-full bg-white/90 shadow-sm flex items-center justify-center z-10">
                    <div v-if="items?.loading" class="h-5 w-5 border-3 border-slate-200 border-t-ember-500 rounded-full animate-spin"></div>
                    <span v-else>
                        <i data-lucide="heart" class="w-4 h-4 text-achuete-500"></i>
                    </span>
                </button>
                <div v-if="items.has_image" class="w-16 h-16 shrink-0 rounded-xl bg-ember-50 flex items-center justify-center relative">
                    <img :src="items.url_image" class="w-14 h-14 object-contain" />
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-start justify-between gap-2 pr-7">
                        <p class="font-display text-[14.5px] font-medium leading-snug">
                            {{items.item_name}}
                        </p>
                    </div>

                    <!-- <span class="inline-block mt-0.5 text-[9px] font-semibold px-1.5 py-0.5 rounded bg-ink-950 text-white">Chef’s Pick</span> -->

                    <p class="text-[11.5px] text-ink-400 mt-1 line-clamp-2 leading-snug">
                        {{items.item_description}}
                    </p>
                    <div class="flex items-center justify-between mt-2">
                        <span class="font-mono text-[13.5px] font-semibold text-ink-800">
                            {{items.lowest_price}}
                        </span>
                        <div class="flex items-center gap-1">                            
                            <button @click="showItems(items)" class="w-7 h-7 rounded-full bg-ink-950 text-white flex items-center justify-center active:scale-90 transition">
                                <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                            </button>
                        </div>
                    </div>
                </div>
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