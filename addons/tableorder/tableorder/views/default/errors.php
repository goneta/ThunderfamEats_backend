<div id="app-closed" v-cloakx class="mx-auto relative min-h-screen bg-ink-50 shadow-2xl max-w-[480px] flex flex-col justify-between">

   <div class="flex-1 overflow-y-auto px-6 pt-16 pb-6 flex flex-col items-center text-center justify-center">
      <!-- Error Icon -->
      <div class="w-24 h-24 rounded-full bg-rose-500 text-white flex items-center justify-center mb-6 icon-pop shadow-lg shadow-rose-500/20 shrink-0">
         <!-- <i class="ti ti-alert-circle text-[46px]"></i> -->
         <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-alert-square-rounded">
            <path stroke="none" d="M0 0h24v24H0z" fill="none" />
            <path d="M12 3c7.2 0 9 1.8 9 9c0 7.2 -1.8 9 -9 9c-7.2 0 -9 -1.8 -9 -9c0 -7.2 1.8 -9 9 -9" />
            <path d="M12 8v4" />
            <path d="M12 16h.01" />
         </svg>
      </div>

      <!-- Title & Subtitle -->
      <h1 class="font-display text-[24px] font-semibold text-ink-950 mb-2">         
         <?php echo $title ?? qt('Something Went Wrong')?>
      </h1>
      <p class="text-[13px] text-ink-500 max-w-[300px] leading-relaxed mb-6">         
          <?php echo $message ?? qt("We couldn't load this page or complete your request. Please try again or head back to the main screen.")?>
      </p>

      <!-- Contextual Help Box -->
      <div class="w-full rounded-2xl bg-white border border-ink-100 p-4 text-left flex items-start gap-3 shadow-card">
         <i class="ti ti-info-circle text-ink-400 text-[18px] shrink-0 mt-0.5"></i>
         <p class="text-[12px] text-ink-500 leading-normal">
            <strong><?php echo qt("the problem persists, check your internet connection or ask a staff member for assistance.") ?></strong>
         </p>
      </div>
   </div>

   <!-- Action Buttons -->
   <div class="hiddenx px-6 pb-8 pt-3 space-y-2.5">
      <button type="button" @click="refresh" class="w-full bg-ink-950 text-white text-[13.5px] font-semibold py-3.5 rounded-xl active:scale-[.98] transition flex items-center justify-center gap-2">
         <i class="ti ti-refresh text-[16px]"></i> <span><?php echo qt("Try Again") ?></span>
      </button>
      <!-- <button class="w-full bg-white border border-ink-200 text-ink-800 text-[13.5px] font-semibold py-3.5 rounded-xl active:scale-[.98] transition flex items-center justify-center gap-2">
         <i class="ti ti-arrow-left text-[16px]"></i> <span>Go Back</span>
      </button> -->
   </div>
   

</div>