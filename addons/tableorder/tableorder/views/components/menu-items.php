<main class="px-4 pt-4 pb-40">

    <section v-for="category in data" :key="category.category_uiid" :id="`category-section-${category.cat_id}`" class="category-section mb-7">
        <div class="flex items-center gap-2 mb-3">
            <i class="ti ti-award text-ember-600 text-[16px]"></i>
            <h2 :id="category.category_uiid" class="font-display text-[17px] font-semibold">
                {{category.category_name}}
            </h2>
        </div>
        <div class="space-y-3">

            <div v-for="(items,index) in category.item_list" :key="items.item_uuid"
                @click="canorder ? $emit('onClickitem', {
                    item_uuid: items.item_uuid,
                    cat_id: category.cat_id
                }) : null"
                class="group card-item transition bg-white rounded-2xl border border-ink-100 shadow-card p-3 flex gap-3 cursor-pointer
                hover:-translate-y-[1px] hover:shadow-[0_4px_16px_rgba(0,0,0,0.08)]">
                <div v-if="items.has_photo" class="w-16 h-16 shrink-0 rounded-xl flex items-center justify-center relative"
                    :class="[
                    getColorClass(index,50)
                 ]">
                    <img :src="items.url_image" class="w-14 h-14 object-contain" />
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-start justify-between gap-2">
                        <h4 class="font-semibold text-stone-900 text-sm leading-snug group-hover:text-achuete-600 transition-colors">
                            {{items.item_name}}
                        </h4>
                    </div>

                    <div class="gap-2 flex items-center">
                        <span v-for="(dish_list,index_dish) in items.dish_list" :key="dish_list" class="inline-block mt-0.5 text-[9px] font-semibold px-1.5 py-0.5 rounded text-white"
                            :class="[
                getColorClass(index_dish,500)
            ]">
                            {{ dish_list.dish_name }}
                        </span>
                        <!-- <span class="inline-block mt-0.5 text-[9px] font-semibold px-1.5 py-0.5 rounded bg-turmeric-300 text-ink-950">Best Seller</span>
                        <span class="inline-block mt-0.5 text-[9px] font-semibold px-1.5 py-0.5 rounded bg-achuete-500 text-white">Spicy</span> -->
                    </div>

                    <p class="text-[11.5px] text-ink-400 mt-1 line-clamp-2 leading-snug" v-html="items.item_description">
                    </p>
                    <div class="flex items-center justify-between mt-2">
                        <span class="font-mono text-[13.5px] font-semibold text-ink-800">
                            {{items.lowest_price}}
                        </span>
                        <div class="flex items-center gap-1">
                            <button v-if="canorder" class="px-3 py-1.5 bg-stone-100 hover:bg-red-600 hover:text-white text-stone-800 text-xs font-bold rounded-lg transition-colors">
                                + <?php echo qt("Add") ?>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </section>
</main>