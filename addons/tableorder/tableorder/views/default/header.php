   <!-- ============ HEADER ============ -->
   <header class="sticky top-0 z-30 bg-white text-ink-950 border-b border-ink-100">
       <div class="px-4 pt-3 pb-3 flex items-center justify-between">
           <div class="flex items-center gap-2.5">
               <div class="w-9 h-9 rounded-full bg-ember-500 text-white flex items-center justify-center shrink-0 overflow-hidden">
                   <span class="font-mono text-[15px] font-bold">
                       {{ merchant?.initials }}
                   </span>
               </div>
               <div class="leading-none">
                   <p class="font-display text-[15px] tracking-wide text-ink-950">
                       {{ merchant?.restaurant_name }}
                   </p>
                   <p class="text-[10px] text-ink-400 font-mono mt-0.5">
                       {{ website_info?.subtitle }}
                   </p>
               </div>
           </div>
           <div class="flex items-center gap-2">
               <button v-if="language_data?.enabled" @click="showLangModal=!showLangModal" class="flex items-center gap-1 h-8 px-2 rounded-full bg-ink-100 text-ink-700 active:bg-ink-200">
                   <i data-lucide="languages" class="w-3.5 h-3.5"></i>
                   <span class="text-[10.5px] font-mono font-semibold uppercase">
                       {{language_data?.language}}
                   </span>
               </button>

               <button v-if="isLogin" @click="showUserPanel=true" class="w-8 h-8 rounded-full bg-ink-100 text-ink-700 flex items-center justify-center active:bg-ink-200 overflow-hidden">
                   <span id="loginBtnIcon" class="w-full h-full rounded-full bg-ember-500 text-white flex items-center justify-center font-mono text-[10.5px] font-bold">
                       {{ currentUser?.initials ?? 'G' }}
                   </span>
               </button>
               <button v-else @click="showLoginPanel=true" class="w-8 h-8 rounded-full bg-ink-100 text-ink-700 flex items-center justify-center active:bg-ink-200 overflow-hidden">
                   <i data-lucide="user" class="w-3.5 h-3.5"></i>
               </button>

               <button @click="showActiveOrders=!showActiveOrders" class="relative w-8 h-8 rounded-full bg-ink-100 text-ink-700 flex items-center justify-center active:bg-ink-200">
                   <i data-lucide="shopping-bag" class="w-3.5 h-3.5"></i>
                   <span v-show="orderInfo" class="absolute -top-1 -right-1 min-w-[16px] h-4 px-1 rounded-full bg-ember-500 text-white text-[9px] font-mono font-bold flex items-center justify-center">
                       {{orderInfo?.total_items}}
                   </span>
               </button>
           </div>
       </div>
       <div class="px-4 pb-3 flex items-center justify-between">
           <div class="flex items-center gap-1.5 bg-ember-50 border border-ember-100 rounded-full pl-1 pr-3 py-1">
               <span class="w-6 h-6 rounded-full bg-turmeric-300 text-ink-950 text-[11px] font-mono font-bold flex items-center justify-center">
                   {{table?.table_prefix}}
               </span>
               <span class="text-[11.5px] text-ink-700">
                   {{table?.table_prefix}}-{{table?.table_name}} &bullet; Dine&#8209;in
               </span>
           </div>
           <div v-show="hasActiveOrders" class="flex items-center gap-1.5">
               <button class="flex items-center gap-1.5 text-[10.5px] font-mono px-2.5 py-1 rounded-full bg-ink-950 text-white">
                   <i data-lucide="receipt-text" class="w-2.5 h-2.5"></i>
                   <span id="runningBillChipTotal">
                       {{geOrderTotal?.value ?? 0}}
                   </span>
               </button>
               <span class="text-[10.5px] font-mono px-2.5 py-1 rounded-full bg-leaf-500 text-white">
                   {{orderOverAllStatus}}
               </span>
           </div>
       </div>
   </header>

   <!-- <pre>{{currentUser}}</pre> -->

   <!-- ============ RESTAURANT BANNER ============ -->
   <section id="bannerSection" class="relative w-full h-[136px] overflow-hidden bg-ink-100">
       <img
           v-if="merchant?.banner_url"
           :src="merchant.banner_url"
           :alt="merchant?.restaurant_name"
           class="absolute inset-0 w-full h-full object-cover" />
       <div v-else class="absolute inset-0 weave-light flex items-center justify-center"
           style="background: linear-gradient(135deg, rgb(253, 237, 199) 0%, rgb(255, 220, 199) 55%, rgb(215, 230, 205) 100%);">
           <div class="flex flex-col items-center gap-1">
               <span class="font-display text-[34px] font-semibold text-ink-950/15 tracking-widest">
                   {{ merchant?.initials }}
               </span>
               <span class="text-[9.5px] font-mono uppercase tracking-[0.2em] text-ink-950/35">
                   {{ merchant?.restaurant_name }}
               </span>
           </div>
       </div>
   </section>
   <div class="relative px-4 -mt-8 mb-1 flex items-end gap-3">
       <div class="w-16 h-16 shrink-0 rounded-2xl bg-ember-500 ring-4 ring-white shadow-card flex items-center justify-center overflow-hidden">
           <img
               v-if="merchant?.logo_url"
               :src="merchant?.logo_url"
               :alt="merchant?.name"
               class="w-full h-full object-cover" />
           <span v-else class="font-display text-[19px] font-semibold text-white">
               {{ merchant?.initials }}
           </span>
       </div>
       <div class="pb-1 min-w-0">
           <p id="bannerRestaurantName" class="font-display text-[16.5px] font-semibold leading-tight truncate text-ink-950">
               {{ merchant?.restaurant_name }}
           </p>
           <p class="text-[11px] text-ink-400 mt-0.5 truncate">
               {{ merchant?.cuisines }}
           </p>
       </div>
   </div>
   <!-- TOP HEADER -->