<section class="mt-4 promo-section">
    <div class="flex items-center justify-between px-4 mb-2">
        <p class="text-[11px] uppercase tracking-wider text-ink-400 font-mono flex items-center gap-1.5">
            <i data-lucide="badge-percent" class="w-3.5 h-3.5 text-ember-600"></i>
            <?php echo qt("Today's Promos") ?>
        </p>
        <div class="flex relative items-center gap-1">
            <div class="my-custom-pagination"></div>
        </div>
    </div>
    <div class="promoSlide flex gap-3 px-4 overflow-x-auto no-scrollbar snap-x snap-mandatory scroll-px-4">

        <div class="swiper-wrapper">
            <div class="swiper-slide" v-for="(items, index) in data" :key="index">
                <button class="promo-card shrink-0 w-[100%] text-left rounded-2xl !p-4 !text-white relative overflow-hidden" style="background:linear-gradient(135deg, #ff6b35 0%, #c23f13 100%);">
                    <div class="weave-light absolute inset-0 opacity-30"></div>
                    <div class="relative">
                        <span class="inline-flex items-center gap-1 text-[9.5px] font-mono font-bold uppercase tracking-wider bg-white/20 px-2 py-1 rounded-full mb-2.5">
                            <i data-lucide="gift" class="w-3 h-3"></i>
                            {{items.title}}
                        </span>
                        <p class="font-display text-[17px] font-semibold leading-tight">
                            {{items.discount_name}}
                        </p>
                        <p class="text-[11.5px] text-white/80 mt-1">{{ items.valid_to }}</p>
                        <span class="inline-flex items-center gap-1 text-[11px] font-semibold mt-3">
                            <?php echo qt("Tap to order") ?> <i data-lucide="arrow-right" class="w-3 h-3"></i>
                        </span>
                    </div>
                </button>
            </div>
        </div>

    </div>
</section>