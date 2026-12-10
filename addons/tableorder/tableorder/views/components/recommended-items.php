<section id="recommendedSection" class="pt-4">
    <p class="text-[11px] uppercase tracking-wider text-ink-400 font-mono flex items-center gap-1.5 px-4 mb-2">
        <i data-lucide="sparkles" class="w-3.5 h-3.5 text-ember-600"></i>
        <?php echo qt("Recommended for You") ?>
    </p>
    <div class="recommendedItems flex gap-3 px-4 overflow-x-auto no-scrollbar">

        <div class="swiper-wrapper">
            <div class="swiper-slide" v-for="(items, index) in data" :key="items.item_id"
                @click="canorder ? $emit('onClickitem',{
                   item_uuid : items.item_token,
                   cat_id : items.cat_id
                }) : null"
                class="card-item shrink-0 w-[128px] bg-white rounded-2xl border border-ink-100 shadow-card p-2.5 cursor-pointer
                hover:-translate-y-[1px] hover:shadow-[0_4px_16px_rgba(0,0,0,0.08)]">
                <div class="w-full h-[72px] rounded-xl flex items-center justify-center relative mb-2"
                    :class="[
                getColorClass(index,50)
            ]">
                    <img :src="items.url_image" alt="<?php echo qt("Soup") ?>" class="w-15 h-15 object-contain" />
                </div>
                <p class="font-display text-[12.5px] font-medium leading-snug line-clamp-2 mb-1">
                    {{items.item_name}}
                </p>
                <div class="flex items-center justify-between">
                    <span class="font-mono text-[11.5px] font-semibold text-ink-800">
                        {{items.pretty_price}}
                    </span>
                    <button v-if="canorder" class="w-6 h-6 rounded-full bg-ink-950 text-white flex items-center justify-center active:scale-90 transition shrink-0">
                        <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                    </button>
                </div>
            </div>
        </div>

    </div>
</section>