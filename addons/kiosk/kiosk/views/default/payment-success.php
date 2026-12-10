<div id="payment-success" v-cloak class="mx-auto relative min-h-screen bg-ink-50 shadow-2xl max-w-[480px]">

    <?php
    //dump($data)
    ?>
    <div class="flex-1 overflow-y-auto px-6 pt-14 pb-6 flex flex-col items-center text-center">
        <div class="w-20 h-20 rounded-full bg-leaf-500 text-white flex items-center justify-center mb-5 icon-pop">
            <svg xmlns="http://www.w3.org/2000/svg" width="50" height="50" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-check">
                <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                <path d="M5 12l5 5l10 -10" />
            </svg>
        </div>
        <p class="font-display text-[24px] font-semibold mb-1.5"><?php echo qt("Payment Successful!") ?></p>
        <p class="text-[13px] text-ink-500 mb-8"><?php echo qt("Your payment has been successfully processed.") ?></p>

        <div class="w-full rounded-2xl bg-white border border-ink-100 shadow-card p-5 mb-4">
            <p class="text-[11px] uppercase tracking-wider text-ink-400 font-mono mb-1"><?php echo qt("Amount paid") ?></p>
            <p v-pre id="walletSuccessAmount" class="font-mono text-[32px] font-semibold text-ink-950 mb-4">
                <?php echo CHtml::encode($data['total'] ?? '') ?>
            </p>
            <div class="space-y-2.5 pt-4 border-t border-ink-100 text-left">
                <div class="flex items-center justify-between text-[12.5px]">
                    <span class="text-ink-500"><?php echo qt("Order") ?></span>
                    <span v-pre id="walletSuccessOrderNum" class="font-mono font-semibold text-ink-800">
                        #<?php echo CHtml::encode($data['display_order_number'] ?? '') ?>
                    </span>
                </div>
                <div class="flex items-center justify-between text-[12.5px]">
                    <span class="text-ink-500"><?php echo qt("Paid via") ?></span>
                    <span v-pre class="font-medium text-ink-800 flex items-center gap-1.5">
                        <?php echo CHtml::encode($data['payment_name'] ?? '') ?>
                    </span>
                </div>
                <div class="flex items-center justify-between text-[12.5px]">
                    <span class="text-ink-500"><?php echo qt("Date & Time") ?></span>
                    <span v-pre class="font-medium text-ink-800 flex items-center gap-1.5">
                        <?php echo CHtml::encode($data['date_created'] ?? '') ?>
                    </span>
                </div>
                <div class="flex items-center justify-between text-[12.5px]">
                    <span class="text-ink-500"><?php echo qt("Payment Reference") ?></span>
                    <span v-pre class="font-medium text-ink-800 flex items-center gap-1.5">
                        <?php echo CHtml::encode($data['payment_reference'] ?? '') ?>
                    </span>
                </div>
            </div>
        </div>

        <p v-if="error" class="text-[12px] text-rose-600 mb-3">{{ error }}</p>

        <?php if ($data['flow_status'] != 'closed'): ?>

            <p class="text-[11.5px] text-ink-400 mb-3">
                <?php echo qt("Please wait while the restaurant finalizes your order.") ?>
            </p>

            <div class="w-full rounded-xl bg-leaf-50/80 border border-leaf-200/60 p-3.5 flex items-start gap-3 text-left">
                <div class="w-5 h-5 rounded-full bg-leaf-500 text-white flex items-center justify-center shrink-0 mt-0.5">
                    <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-check">
                        <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                        <path d="M5 12l5 5l10 -10" />
                    </svg>
                </div>
                <div>
                    <p class="text-[12.5px] font-semibold text-leaf-950 leading-tight mb-0.5"><?php echo qt("Payment received") ?></p>
                    <p class="text-[11.5px] text-leaf-700 leading-normal"><?php echo qt("The cashier has been notified.") ?></p>
                </div>
            </div>
        <?php endif; ?>

    </div>

    <div class="px-6 pb-8 pt-2 space-y-2.5">
        <button @click="viewReceipt" class="w-full bg-ink-950 text-white text-[13.5px] font-semibold py-3.5 rounded-xl active:scale-[.98] transition flex items-center justify-center gap-2"> <span><?php echo qt("View Receipt") ?></span>
        </button>
    </div>

    <bottom-sheet
        :is-open="showReceipt"
        :has-body="false"
        :data="data"
        bg_color="bg-ink-100/95"
        @close="showReceipt = false">
        <receipt
            :data="data"
            @close="showReceipt = false"></receipt>
    </bottom-sheet>

</div>

<script type="text/x-template" id="xtemplate_receipt">
    <?php echo $this->renderPartial('/components/receipt') ?>
</script>