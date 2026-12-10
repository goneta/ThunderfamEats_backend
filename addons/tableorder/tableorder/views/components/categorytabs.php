<nav id="categoryNav" class="categoryNav drag-scroll sticky z-20 bg-ink-50/95 backdrop-blur border-b border-ink-100 px-4 py-2.5 flex gap-2 overflow-x-auto no-scrollbar"
    style="top: 112px;">    
    <div class="swiper-wrapper slide-width-auto">
        <div class="swiper-slide" v-for="(items, index) in data" :key="index">            
            <button @click="onselectCategory(items.category_uiid,items.cat_id)" 
            class="chip shrink-0 flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-white border border-ink-100 text-[12.5px] font-medium text-ink-600"
            :class="{
              'active' : selectedCatId==items.cat_id
            }"
            >
                <i data-lucide="cooking-pot" class="w-3.5 h-3.5"></i>
                {{items.category_name}}
            </button>
        </div>
    </div>
</nav>