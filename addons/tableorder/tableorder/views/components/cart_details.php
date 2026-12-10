<div class="relative z-50 w-full max-h-[75vh] flex flex-col overflow-hidden">

    <!-- ── HEADER (Fixed Top) ── -->
    <div class="shrink-0 pb-3">
        <div class="flex items-center justify-between mb-1">
            <h3 class="font-display text-[19px] font-semibold"><?php echo qt("Your cart") ?></h3>
            <button @click="closeModal" class="w-8 h-8 rounded-full bg-ink-100 flex items-center justify-center">
                <i data-lucide="x" class="w-3.5 h-3.5"></i>
            </button>
        </div>

        <!-- Universal QR only (prop clear_cart): empties the whole cart after a confirmation -->
        <div v-if="clear_cart && hasCartItems" class="mt-1">
            <button v-if="!confirm_clear" type="button" @click="confirm_clear = true" :disabled="loading"
                class="flex items-center gap-1.5 text-[12.5px] font-semibold text-red-500 px-2 py-1 -ml-2 rounded-lg active:bg-red-50 disabled:opacity-50">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M6 6l1 14h10l1-14"/><path d="M10 11v6M14 11v6"/></svg>
                <span><?php echo qt("Clear cart") ?></span>
            </button>
            <div v-else class="flex items-center justify-between gap-2 rounded-xl bg-red-50 border border-red-100 px-3 py-2">
                <span class="text-[12.5px] text-red-700"><?php echo qt("Remove all items from your cart?") ?></span>
                <span class="flex items-center gap-1.5 shrink-0">
                    <button type="button" @click="confirm_clear = false" class="text-[12.5px] font-semibold text-ink-700 px-2.5 py-1 rounded-lg bg-white border border-ink-200"><?php echo qt("Cancel") ?></button>
                    <button type="button" @click="confirm_clear = false; this.$emit('clearCart')" class="text-[12.5px] font-semibold text-white px-2.5 py-1 rounded-lg bg-red-500"><?php echo qt("Yes, clear") ?></button>
                </span>
            </div>
        </div>

        <button v-if="customer_session?.is_host" @click="this.$emit('showInvite',true)" class="w-full flex items-center justify-between rounded-xl bg-turmeric-100 border border-turmeric-300/50 px-3.5 py-2.5 mt-2">
            <span id="groupOrderCartLabel" class="flex items-center gap-2 text-[12px] text-ink-700 font-medium">
                <i data-lucide="users-round" class="w-3.5 h-3.5 text-turmeric-600"></i>
                <span><?php echo qt("Invite friends to add their order") ?></span>
            </span>
            <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-ink-500"></i>
        </button>
    </div>
    <!-- ── HEADER ── -->

    <!-- ── Scrollable Body ── -->
    <div class="overflow-y-auto min-h-0 flex-1 space-y-3 pb-4 pr-1 scrollbar-hide relative">

        <div v-if="loading"
            class="absolute inset-0 z-[100] flex items-center justify-center bg-white/60 backdrop-blur-[2px] rounded-xl transition-all duration-300">
            <div class="flex flex-col items-center">
                <div class="h-8 w-8 border-4 border-slate-200 border-t-ember-500 rounded-full animate-spin"></div>
                <span class="mt-2 text-sm font-medium text-slate-600"><?php echo qt("Updating") ?>...</span>
            </div>
        </div>

        <div v-show="!hasCartItems" class="text-center py-10">
            <div class="flex justify-center">
                <i data-lucide="clipboard" class="w-5 h-5 block mb-2 text-ink-200"></i>
            </div>
            <p class="text-[13px] text-ink-400"><?php echo qt("No items yet. Add something delicious from the menu.") ?></p>
        </div>

        <template v-if="hasCartItems">
            <div v-for="items in hasCartItems" :key="items.cart_row" class="flex items-start gap-3 bg-white rounded-xl border border-ink-100 p-3">
                <div class="flex-1 min-w-0">
                    <p class="text-[13px] font-medium">
                        {{items.item_name}}
                        <span v-if="items.price.size_name">( {{items.price.size_name}} )</span>
                    </p>
                    <p class="text-[11px] text-ink-400 mt-0.5">
                        <template v-if="items.attributes != ''">
                            <template
                                v-for="attributes in items.attributes"
                                :key="attributes">
                                <template v-for="(attributes_data, attributes_index) in attributes">
                                    {{ attributes_data
                                }}<template v-if="attributes_index < attributes.length - 1">,
                                    </template>
                                </template>
                            </template>
                        </template>
                    </p>

                    <div class="flex items-center justify-between mt-2">
                        <span class="font-mono text-[12.5px] text-ink-600">
                            <template v-if="items.price.discount > 0">
                                <span>
                                    <del>{{ items.price.pretty_price }}</del>
                                    {{ items.price.pretty_price_after_discount }}
                                </span>
                            </template>
                            <template v-else>
                                <span>{{ items.price.pretty_price }}</span>
                            </template>
                            &times; {{items.qty}}
                        </span>
                        <div class="flex items-center gap-2">
                            <button @click="lessCartQty(items.qty > 1 ? items.qty-- : 1, items)" class="w-6 h-6 rounded-full bg-ink-100 flex items-center justify-center">
                                <i data-lucide="minus" class="w-3 h-3"></i>
                            </button>
                            <span class="font-mono text-[12px] w-3 text-center">
                                {{items.qty}}
                            </span>
                            <button @click="addCartQty(items.qty++, items)" class="w-6 h-6 rounded-full bg-ink-100 flex items-center justify-center">
                                <i data-lucide="plus" class="w-3 h-3"></i>
                            </button>
                            <!-- Universal QR only (prop edit_items): reopens the item with its choices -->
                            <button v-if="edit_items" type="button" @click="this.$emit('editItem', items)" aria-label="<?php echo qt("Edit") ?>" class="w-6 h-6 rounded-full bg-ink-100 flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                            </button>
                            <button @click="removeCartItem(items.cart_row)" class="w-6 h-6 rounded-full bg-achuete-400/10 text-achuete-500 flex items-center justify-center ml-1">
                                <i data-lucide="trash-2" class="w-3 h-3"></i>
                            </button>
                        </div>
                    </div>

                    <!-- ADDONS -->
                    <div class="pl-5 space-y-1 mt-2 mb-1">
                        <template v-for="addons in items.addons" :key="addons">
                            <div v-for="(addon_items,addons_index) in addons.addon_items" :key="addon_items" class="flex items-center justify-between">
                                <div class="flex items-center gap-1.5">
                                    <div class="w-1 h-1 rounded-full bg-orange-600 shrink-0"></div>
                                    <span class="text-[12px] text-stone-500">{{ addon_items.sub_item_name }} <span class="text-stone-400">×{{addon_items.qty}}</span>
                                    </span>
                                </div>
                                <span class="text-[12px] font-medium text-stone-500">+{{ addon_items.pretty_addons_total  }}</span>
                            </div>
                        </template>

                        <!-- Note -->
                        <div v-if="items.special_instructions" class="flex items-center gap-1.5 mb-1 pt-1.5 border-t border-stone-200">
                            <svg class="w-3 h-3 text-stone-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.586 3.586a2 2 0 112.828 2.828L12 14l-4 1 1-4 8.586-8.414z"></path>
                            </svg>
                            <span class="text-xs text-stone-400 italic">
                                {{ items.special_instructions }}
                            </span>
                        </div>
                    </div>


                </div>
            </div>
        </template>

        <!-- Totals summary -->
        <div class="border-t border-ink-100 pt-3 space-y-1.5 pb-2">
            <div v-for="itemSummary in Summary" :key="itemSummary" class="flex items-center justify-between text-[12.5px] text-ink-600"
                :class="[
                   itemSummary.type=='total' ? 'text-[15.5px] font-semibold pt-1.5' :''
                ]">
                <span>{{ itemSummary.name }}</span>
                <span class="font-mono"
                    :class="[
                   itemSummary.type=='total' ? 'text-ember-600' :''
                ]">{{ itemSummary.value }}</span>
            </div>
        </div>

    </div>
    <!-- ── Scrollable Body ── -->

    <!-- ── Sticky Docked Footer ── -->    
    <div v-if="!checkout_disabled || proceed_checkout" class="shrink-0 pt-3 border-t border-ink-100 bg-ink-50 relative z-10">
        <!-- Universal QR only: the next step is the checkout flow of that page, not this app's order submit -->
        <button
            v-if="proceed_checkout"
            @click="this.$emit('proceedCheckout')"
            :disabled="loading || !canSubmit"
            class="w-full bg-ember-500 hover:bg-ember-600 text-white text-[14px] font-semibold py-3.5 rounded-xl active:scale-[.98] transition flex items-center justify-center gap-2 shadow-sm disabled:opacity-50 disabled:cursor-not-allowed disabled:bg-ember-500 disabled:shadow-none disabled:active:scale-100">
            <span><?php echo qt("Proceed to Checkout") ?></span>
            <span class="flex items-center"><i data-lucide="arrow-right" class="w-3.5 h-3.5"></i></span>
        </button>
        <button
            v-if="!checkout_disabled"
            @click="SubmitOrder"
            :disabled="loading || !canSubmit"
            class="w-full bg-ember-500 hover:bg-ember-600 text-white text-[14px] font-semibold py-3.5 rounded-xl active:scale-[.98] transition flex items-center justify-center gap-2 shadow-sm disabled:opacity-50 disabled:cursor-not-allowed disabled:bg-ember-500 disabled:shadow-none disabled:active:scale-100">
            <i data-lucide="send" class="w-3.5 h-3.5"></i>
            <span><?php echo qt("Place Order") ?></span>
        </button>
    </div>
    <!-- ── Sticky Docked Footer ── -->    

</div>