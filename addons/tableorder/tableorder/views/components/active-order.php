<button @click="this.$emit('show')" class="rounded-2xl bg-leaf-600 text-white shadow-pop px-4 py-3 flex items-center justify-between text-left">
    <div class="flex items-center gap-3">
        <div class="relative">
            <i data-lucide="chef-hat" class="w-4 h-4"></i>
        </div>
        <div class="leading-tight">
            <p class="text-[12px] text-leaf-100">
                <?php echo qt("Order #") ?>{{data?.order_id}}
            </p>
            <p class="text-[13px] font-semibold">
                <!-- Served - enjoy! -->
                {{data?.over_all_status}}
            </p>
        </div>
    </div>
    <span class="text-[12px] font-semibold flex items-center gap-1">
        <span><?php echo qt("View Order") ?></span>
        <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
    </span>
</button>