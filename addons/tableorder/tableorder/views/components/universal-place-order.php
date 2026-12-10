<!-- ============ AFTER THE ORDER: confirmation ============ -->
<div v-if="placed" class="text-center" style="padding-bottom: 8px;">
    <div class="mx-auto flex items-center justify-center rounded-full bg-leaf-500 text-white" style="width: 64px; height: 64px; background: #16a34a;">
        <i data-lucide="check" class="w-8 h-8"></i>
    </div>
    <h3 class="font-display text-[22px] font-bold mt-3 mb-1"><?php echo qt("Order placed!") ?></h3>
    <p v-if="placed.pay_at_counter" class="text-[13px] text-ink-600 mb-4"><?php echo qt("Please pay at the counter. Your order goes to the kitchen once your payment is received.") ?></p>
    <p v-else class="text-[13px] text-ink-600 mb-4"><?php echo qt("Your order was sent to the kitchen.") ?></p>

    <div class="rounded-2xl bg-white border border-ink-100 px-4 py-3 mb-3">
        <p class="text-[11px] uppercase tracking-wider text-ink-400 font-mono"><?php echo qt("Order number") ?></p>
        <p class="font-mono text-[18px] font-semibold text-ink-950">{{ placed.display_order }}</p>
        <template v-if="queueText">
            <p class="text-[11px] uppercase tracking-wider text-ink-400 font-mono mt-3"><?php echo qt("Queue number") ?></p>
            <p class="font-display font-bold text-ember-600" style="font-size: 38px; line-height: 1.1;">{{ queueText }}</p>
        </template>
    </div>

    <p v-if="service?.instruction && !placed.pay_at_counter" class="rounded-2xl bg-ember-50 px-4 py-3 text-[13px] text-ink-800 mb-3">{{ service.instruction }}</p>

    <div class="rounded-2xl bg-white border border-ink-100 px-4 py-3 mb-4 flex items-center justify-between gap-3 text-left">
        <span class="text-[12.5px] text-ink-600 min-w-0">
            <template v-if="placed.pay_at_counter"><?php echo qt("Pay at the counter, we start preparing once your payment is received.") ?></template>
            <template v-else-if="placed.payment?.method === 'wallet'"><?php echo qt("Paid with your wallet.") ?></template>
            <template v-else><?php echo qt("Pay at the counter when you collect your order.") ?></template>
        </span>
        <span class="font-mono text-[14px] font-semibold">{{ placed.total }}</span>
    </div>

    <a v-if="trackUrl" :href="trackUrl"
        class="w-full h-12 mb-2 bg-white border border-ink-200 text-ink-800 text-[14px] font-semibold rounded-xl flex items-center justify-center">
        <?php echo qt("Track my order") ?>
    </a>
    <button type="button" @click="this.$emit('done')"
        class="w-full h-12 bg-ember-500 hover:bg-ember-600 text-white text-[14px] font-semibold rounded-xl flex items-center justify-center">
        <?php echo qt("Back to menu") ?>
    </button>
</div>

<!-- ============ BEFORE THE ORDER: review ============ -->
<div v-else>
    <div class="flex items-center justify-between mb-4">
        <button type="button" @click="this.$emit('back')" class="w-8 h-8 rounded-full bg-ink-100 flex items-center justify-center">
            <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
        </button>
        <h3 class="font-display text-[17px] font-semibold"><?php echo qt("Review your order") ?></h3>
        <button type="button" @click="this.$emit('close')" class="w-8 h-8 rounded-full bg-ink-100 flex items-center justify-center">
            <i data-lucide="x" class="w-3.5 h-3.5"></i>
        </button>
    </div>

    <div class="overflow-y-auto" style="max-height: 66vh;">

        <!-- order type + items -->
        <div class="rounded-2xl bg-white border border-ink-100 px-3.5 py-3 mb-3">
            <div class="flex items-center justify-between mb-2">
                <p class="text-[11px] uppercase tracking-wider text-ink-400 font-mono">{{ service?.name }}</p>
                <button v-if="services && services.length > 1" type="button" @click="choosing_service = !choosing_service"
                    class="text-[12px] font-semibold text-ember-600 px-2 py-0.5 rounded-lg active:bg-ember-50">
                    <?php echo qt("Change") ?>
                </button>
            </div>
            <div v-if="choosing_service" class="flex flex-wrap gap-2 mb-2">
                <button v-for="s in services" :key="s.code" type="button" @click="pickService(s.code)"
                    class="px-3 py-1.5 rounded-full text-[12.5px] font-semibold border"
                    :class="s.code === service?.code ? 'bg-ember-500 text-white border-ember-500' : 'bg-white text-ink-800 border-ink-200'">
                    {{ s.name }}
                </button>
            </div>
            <div v-for="item in items" :key="item.cart_row" class="flex items-start justify-between gap-3 py-1.5">
                <span class="text-[13px] text-ink-950 min-w-0">
                    <span class="font-mono text-ink-400">{{ item.qty }}&times;</span> {{ item.item_name }}
                    <span v-if="item.price?.size_name" class="text-ink-400">({{ item.price.size_name }})</span>
                </span>
                <span class="font-mono text-[12.5px] shrink-0">{{ item.price?.pretty_price }}</span>
            </div>
            <div class="border-t border-ink-100 mt-2 pt-2">
                <div v-for="line in summary" :key="line.name" class="flex items-center justify-between text-[12.5px] text-ink-600"
                    :class="line.type == 'total' ? 'text-[15px] font-semibold pt-1' : ''">
                    <span>{{ line.name }}</span>
                    <span class="font-mono" :class="line.type == 'total' ? 'text-ember-600' : ''">{{ line.value }}</span>
                </div>
            </div>
        </div>

        <!-- voucher / tip / points: applied to the cart, the summary above follows -->
        <universal-adjustments :api="api" :cart_uuid="cart_uuid" :user_token="user_token" @changed="this.$emit('adjusted')"></universal-adjustments>

        <!-- customer -->
        <div v-if="can_edit_customer || (customer && (customer.name || customer.mobile || customer.email))" class="rounded-2xl bg-white border border-ink-100 px-3.5 py-3 mb-3">
            <div class="flex items-center justify-between mb-1">
                <p class="text-[11px] uppercase tracking-wider text-ink-400 font-mono"><?php echo qt("Customer Information") ?></p>
                <button v-if="can_edit_customer" type="button" @click="this.$emit('editCustomer')"
                    class="text-[12px] font-semibold text-ember-600 px-2 py-0.5 rounded-lg active:bg-ember-50">
                    <?php echo qt("Edit") ?>
                </button>
            </div>
            <p v-if="customer?.name" class="text-[13px]">{{ customer.name }}</p>
            <p v-if="customer?.mobile" class="text-[13px] text-ink-600">+{{ customer.prefix }} {{ customer.mobile }}</p>
            <p v-if="customer?.email" class="text-[13px] text-ink-600">{{ customer.email }}</p>
            <p v-if="!customer?.name && !customer?.mobile && !customer?.email" class="text-[12.5px] text-ink-400"><?php echo qt("No details added yet.") ?></p>
        </div>

        <!-- payment -->
        <div class="rounded-2xl bg-white border border-ink-100 px-3.5 py-3 mb-3">
            <p class="text-[11px] uppercase tracking-wider text-ink-400 font-mono mb-1"><?php echo qt("Payment") ?></p>
            <template v-if="payment?.timing === 'now'">
                <p class="text-[13px]">
                    <?php echo qt("Pay Now") ?> &middot;
                    <template v-if="payCounter"><?php echo qt("Pay at Counter") ?></template>
                    <template v-else-if="payWallet"><?php echo qt("Wallet") ?></template>
                    <template v-else><?php echo qt("Online payment") ?></template>
                </p>
            </template>
            <template v-else>
                <p class="text-[13px]"><?php echo qt("Pay Later") ?></p>
                <p class="text-[12px] text-ink-600 mt-0.5"><?php echo qt("Pay at the counter when you collect your order.") ?></p>
            </template>
        </div>

        <p v-if="payWallet" class="mb-3 rounded-xl bg-ember-50 px-3 py-2 text-[12.5px] text-ink-800">
            <?php echo qt("The total is taken from your wallet when you place the order, and your order goes to the kitchen at once.") ?>
        </p>
        <p v-if="payNow && !payCounter && !payWallet" class="mb-3 rounded-xl bg-ember-50 px-3 py-2 text-[12.5px] text-ink-800">
            <?php echo qt("After you place your order you will be taken to the payment page. Your order goes to the kitchen once your payment is confirmed.") ?>
        </p>
        <p v-if="payCounter" class="mb-3 rounded-xl bg-ember-50 px-3 py-2 text-[12.5px] text-ink-800">
            <?php echo qt("After you place your order, pay at the counter. Your order goes to the kitchen once the cashier has received your payment.") ?>
        </p>
    </div>

    <button type="button" @click="placeOrder" :disabled="!canPlace"
        class="mt-2 w-full h-12 bg-ember-500 hover:bg-ember-600 text-white text-[14px] font-semibold rounded-xl flex items-center justify-center gap-2 transition-all disabled:cursor-not-allowed disabled:opacity-60">
        <span v-show="loading" class="h-5 w-5 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
        <span>{{ loading ? '<?php echo qt("Placing your order") ?>...' : '<?php echo qt("Place Order") ?>' }}</span>
    </button>
</div>
