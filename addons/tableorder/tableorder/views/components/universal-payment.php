<div class="flex items-center justify-between mb-4">
    <button type="button" @click="this.$emit('back')" class="w-8 h-8 rounded-full bg-ink-100 flex items-center justify-center">
        <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
    </button>
    <h3 class="font-display text-[17px] font-semibold"><?php echo qt("Payment") ?></h3>
    <button type="button" @click="this.$emit('close')" class="w-8 h-8 rounded-full bg-ink-100 flex items-center justify-center">
        <i data-lucide="x" class="w-3.5 h-3.5"></i>
    </button>
</div>

<form @submit.prevent="submit" novalidate class="overflow-y-auto" style="max-height: 72vh;">

    <!-- what is being paid -->
    <div class="mb-4 flex items-center justify-between rounded-xl bg-white border border-ink-100 px-3.5 py-2.5">
        <span class="text-[12.5px] text-ink-600">{{ service?.name }}</span>
        <span class="font-mono text-[14px] font-semibold text-ember-600">{{ total }}</span>
    </div>

    <p v-if="noMethod" role="alert" class="mb-3 rounded-xl bg-rose-50 px-3 py-2 text-[12.5px] text-rose-700">
        <?php echo qt("No payment method is available right now. Please ask a staff member for help.") ?>
    </p>

    <!-- The customer chooses: Pay Now or Pay Later -->
    <template v-if="!noMethod">
        <p v-if="timings.length > 1" class="text-[11px] uppercase tracking-wider text-ink-400 font-mono mb-2"><?php echo qt("How would you like to pay?") ?></p>
        <div v-if="timings.length > 1" class="flex flex-col gap-2 mb-4" role="radiogroup">
            <label v-for="item in timings" :key="item"
                class="flex items-start gap-3 rounded-2xl border-2 px-3.5 py-3 bg-white cursor-pointer"
                :class="timing === item ? 'border-ember-500 bg-ember-50' : 'border-ink-100'">
                <input type="radio" name="uq_timing" :value="item" v-model="timing" class="sr-only">
                <span class="mt-0.5 shrink-0 flex items-center justify-center rounded-full border-2"
                    style="width: 20px; height: 20px;" :class="timing === item ? 'border-ember-500' : 'border-ink-200'">
                    <span v-show="timing === item" class="rounded-full bg-ember-500" style="width: 10px; height: 10px;"></span>
                </span>
                <span class="min-w-0">
                    <span class="block font-display text-[15px] font-semibold text-ink-950">
                        <template v-if="item === 'now'"><?php echo qt("Pay Now") ?></template>
                        <template v-else><?php echo qt("Pay Later") ?></template>
                    </span>
                    <span class="block text-[12px] text-ink-600 leading-snug mt-0.5">
                        <template v-if="item === 'now'"><?php echo qt("Pay before your order is prepared. It goes to the kitchen once your payment is confirmed.") ?></template>
                        <template v-else><?php echo qt("Your order will be sent to the kitchen now. Pay at the counter when you collect your order.") ?></template>
                    </span>
                </span>
            </label>
        </div>

        <!-- Payment Methods of Pay Now: only what the restaurant enabled -->
        <template v-if="timing === 'now' && methods.length">
            <p class="text-[11px] uppercase tracking-wider text-ink-400 font-mono mb-2"><?php echo qt("Payment Methods") ?></p>
            <div class="flex flex-col gap-2 mb-4" role="radiogroup">
                <label v-for="item in methods" :key="item"
                    class="flex items-start gap-3 rounded-2xl border-2 px-3.5 py-3 bg-white cursor-pointer"
                    :class="[method === item ? 'border-ember-500 bg-ember-50' : 'border-ink-100', item === 'wallet' && walletShort ? 'opacity-60' : '']">
                    <input type="radio" name="uq_method" :value="item" v-model="method" class="sr-only" :disabled="item === 'wallet' && walletShort">
                    <span class="mt-0.5 shrink-0 flex items-center justify-center rounded-full border-2"
                        style="width: 20px; height: 20px;" :class="method === item ? 'border-ember-500' : 'border-ink-200'">
                        <span v-show="method === item" class="rounded-full bg-ember-500" style="width: 10px; height: 10px;"></span>
                    </span>
                    <span class="min-w-0">
                        <span class="block font-display text-[15px] font-semibold text-ink-950">
                            <template v-if="item === 'online'"><?php echo qt("Online Payment") ?></template>
                            <template v-else-if="item === 'wallet'"><?php echo qt("Wallet") ?><span v-if="wallet" class="font-mono text-[12.5px] text-ink-500"> &middot; {{ wallet.balance }}</span></template>
                            <template v-else><?php echo qt("Pay at Counter") ?></template>
                        </span>
                        <span class="block text-[12px] text-ink-600 leading-snug mt-0.5">
                            <template v-if="item === 'online'"><?php echo qt("Pay online after you place your order. Your order goes to the kitchen once your payment is confirmed.") ?></template>
                            <template v-else-if="item === 'wallet' && walletShort"><?php echo qt("Your wallet balance is not enough for this order.") ?></template>
                            <template v-else-if="item === 'wallet'"><?php echo qt("The total is taken from your wallet when you place the order. Your order goes to the kitchen at once.") ?></template>
                            <template v-else><?php echo qt("Pay at the counter. Your order goes to the kitchen once the cashier has received your payment.") ?></template>
                        </span>
                    </span>
                </label>
            </div>
        </template>
    </template>


    <button type="submit" :disabled="loading || noMethod"
        class="w-full h-12 bg-ember-500 hover:bg-ember-600 text-white text-[14px] font-semibold rounded-xl flex items-center justify-center gap-2 transition-all disabled:cursor-not-allowed disabled:opacity-60">
        <span v-show="loading" class="h-5 w-5 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
        <span>{{ loading ? '<?php echo qt("Processing") ?>...' : '<?php echo qt("Continue") ?>' }}</span>
    </button>
</form>
