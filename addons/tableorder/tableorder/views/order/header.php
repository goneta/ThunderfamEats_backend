   <!-- ============ HEADER (Universal QR: no table) ============ -->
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

               <!-- optional account: the avatar opens the account menu, the person icon the login / sign up (inline icons, the buttons are swapped) -->
               <button v-if="isLogin" @click="showUserPanel=true" aria-label="<?php echo qt("My Account") ?>" class="w-8 h-8 rounded-full bg-ink-100 text-ink-700 flex items-center justify-center active:bg-ink-200 overflow-hidden">
                   <span class="w-full h-full rounded-full bg-ember-500 text-white flex items-center justify-center font-mono text-[10.5px] font-bold">
                       {{ currentUser?.initials ?? 'G' }}
                   </span>
               </button>
               <button v-else @click="showLoginPanel=true" aria-label="<?php echo qt("Log in") ?>" class="w-8 h-8 rounded-full bg-ink-100 text-ink-700 flex items-center justify-center active:bg-ink-200 overflow-hidden">
                   <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/></svg>
               </button>
           </div>
       </div>
       <div v-if="selectedServiceData && stage=='menu'" class="px-4 pb-3 flex items-center justify-between">
           <div class="flex items-center gap-1.5 bg-ember-50 border border-ember-100 rounded-full px-3 py-1">
               <span class="text-[11.5px] text-ink-700">
                   {{ selectedServiceData.name }}
               </span>
           </div>
           <div class="flex items-center gap-2">
               <a v-if="trackUrl" :href="trackUrl" class="text-[10.5px] font-mono px-2.5 py-1 rounded-full bg-ember-50 border border-ember-100 text-ember-600 active:bg-ember-100">
                   <template v-if="active_orders.length"><?php echo qt("Track order") ?></template>
                   <template v-else><?php echo qt("My Orders") ?></template>
               </a>
               <button v-if="services.length > 1" @click="changeService" class="text-[10.5px] font-mono px-2.5 py-1 rounded-full bg-ink-100 text-ink-700 active:bg-ink-200">
                   <?php echo qt("Change") ?>
               </button>
           </div>
       </div>
   </header>

   <!-- ============ RESTAURANT BANNER ============ -->
   <section class="relative w-full h-[136px] overflow-hidden bg-ink-100" :style="{ height: stage == 'select' ? '96px' : '136px' }">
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
               :alt="merchant?.restaurant_name"
               class="w-full h-full object-cover" />
           <span v-else class="font-display text-[19px] font-semibold text-white">
               {{ merchant?.initials }}
           </span>
       </div>
       <div class="pb-1 min-w-0">
           <p class="font-display text-[16.5px] font-semibold leading-tight truncate text-ink-950">
               {{ merchant?.restaurant_name }}
           </p>
           <p class="text-[11px] text-ink-400 mt-0.5 truncate">
               {{ merchant?.cuisines }}
           </p>
       </div>
   </div>
