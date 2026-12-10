<Transition name="sheet-slide">
    <div v-if="isOpen" class="fixed inset-0 z-[50]">
        <div class="sheet fixed inset-0 z-[45] bg-ink-50 flex flex-col mx-auto max-w-[480px]">
            <div class="sticky top-0 bg-ink-50 border-b border-ink-100 px-4 py-3 flex items-center gap-2.5">
                <button @click="$emit('close')" class="w-8 h-8 rounded-full bg-ink-100 flex items-center justify-center shrink-0">
                    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                </button>
                <div class="flex-1 flex items-center gap-2 bg-white rounded-2xl px-3.5 py-2.5 border border-ink-100">
                    <i data-lucide="search" class="w-3.5 h-3.5 cursor-pointer"></i>
                    <input v-model="q" ref="q" type="text" placeholder="<?php echo qt("Search sinigang, adobo, halo-halo...") ?>"
                        class="flex-1 bg-transparent !text-[13.5px] text-ink-950 placeholder:text-ink-400 outline-none search-input"
                        style="border: none;">
                    <span v-if="q" @click="q=null">
                        <i data-lucide="x" class="w-3.5 h-3.5 cursor-pointer"></i>
                    </span>
                </div>
            </div>

            <div id="searchOverlayResults" class="flex-1 overflow-y-auto px-4 py-4">
                <p v-if="!q || filteredData?.length<=0" class="text-center text-[12.5px] text-ink-400 py-16 px-8">
                    {{ filteredData?.length<=0 ? "<?php echo qt("We couldn't find a match. Try another dish name or category.") ?>" : '<?php echo qt("Start typing to search the menu.") ?>'  }}
                </p>

                <div v-if="q && filteredData?.length>0" class="space-y-3">
                    <template v-for="category in filteredData" :key="category.category_uiid">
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
                    </template>
                </div>

            </div>
        </div>
    </div>
</Transition>