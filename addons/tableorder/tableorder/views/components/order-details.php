<div class="relative z-50 w-full max-h-[75vh] flex flex-col overflow-hidden">

    <!-- ── HEADER (Fixed Top) ── -->
    <div class="shrink-0 pb-3">
        <div class="flex items-center justify-between mb-4">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <h3 class="font-display text-[19px] font-semibold"><?php echo qt("Active table order") ?></h3>
                    <span v-if="loading_orders && data?.items?.length>0" class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-amber-50 text-amber-700 border border-amber-200">
                        <svg class="w-3 h-3 animate-spin text-amber-600" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                        <?php echo qt("Updating Orders") ?>...
                    </span>
                </div>
                <p v-show="hasOrders" class="text-[11.5px] text-ink-400 font-mono">
                    {{order_info?.display_order_number}}/{{order_info?.queue_number_pretty}} &bullet; {{TableInfo?.display_name}} &bullet; {{order_info?.order_type1}}
                </p>
            </div>
            <button @click="this.$emit('close')" class="w-8 h-8 rounded-full bg-ink-100 flex items-center justify-center">
                <i data-lucide="x" class="w-3.5 h-3.5"></i>
            </button>
        </div>

        <button @click="$emit('refresh')" class="w-full flex items-center justify-center gap-2 rounded-xl border border-ink-200 text-ink-600 text-[12px] font-semibold py-2.5 mb-3 active:bg-ink-100">
            <span v-if="loading_orders">
                <div class="h-3 w-3 border-2 border-slate-200 border-t-ember-500 rounded-full animate-spin"></div>
            </span>
            <span v-else>
                <i data-lucide="refresh-cw" class="w-3.5 h-3.5"></i>
            </span>
            <span><?php echo qt("Refresh order status") ?></span>
        </button>
        <button v-if="isHost" @click="this.$emit('showInvite',true)" class="w-full flex items-center justify-between rounded-xl bg-turmeric-100 border border-turmeric-300/50 px-3.5 py-2.5 mt-2">
            <span class="flex items-center gap-2 text-[12px] text-ink-700 font-medium">
                <i data-lucide="users-round" class="w-3.5 h-3.5 text-turmeric-600"></i>
                <span><?php echo qt("Invite friends to order") ?></span>
            </span>
            <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-ink-500"></i>
        </button>
    </div>
    <!-- ── HEADER ── -->


    <!-- ── Scrollable Body ── -->
    <div class="overflow-y-auto min-h-0 flex-1 space-y-3 pb-4 pr-1 scrollbar-hide relative">

        <!-- ── Loading Overlay ── -->
        <div v-if="loading_orders && !data?.items?.length" class="absolute inset-0 z-[100] bg-white/60 backdrop-blur-[2px] rounded-xl flex flex-col items-center justify-center transition-all duration-300">
            <div class="h-8 w-8 border-4 border-slate-200 border-t-ember-500 rounded-full animate-spin"></div>
            <p class="mt-2 text-sm font-medium" :class="reloading ? 'text-slate-600' : 'text-indigo-900'">
                <?php echo qt("Updating") ?>...
            </p>
        </div>

        <div v-show="hasOrders" class="mb-4 rounded-2xl bg-leaf-50 border border-leaf-100 p-4">
            <!-- <pre>{{progress_steps}}</pre> -->
            <div class="flex items-center justify-between">
                <template v-for="(progress, index) in progress_steps" :key="progress">
                    <div class="flex flex-col items-center gap-1.5 flex-1" data-step="1">
                        <div class="step-dot w-7 h-7 rounded-full flex items-center justify-center text-[13px]"
                            :class="{
                      'bg-leaf-500 text-white' : progress.is_completed,
                      'bg-ink-200 text-ink-400' : !progress.is_completed,
                    }">
                            <i v-if="progress.is_completed" data-lucide="check" class="w-3.5 h-3.5"></i>
                        </div>
                        <span class="text-[9.5px] text-leaf-700 text-center">
                            {{progress.label}}
                        </span>
                    </div>
                    <div
                        v-if="index < progress_steps.length - 1"
                        class="flex-1 h-[2px] mx-2 -mt-4"
                        :class="{
                        'bg-leaf-300': progress.is_completed && progress_steps[index + 1]?.is_completed,
                        'bg-ink-200': !(progress.is_completed && progress_steps[index + 1]?.is_completed)
                        }">
                    </div>
                </template>

                <!-- <div class="step-dot w-7 h-7 rounded-full bg-ink-200 text-ink-400 flex items-center justify-center text-[13px]"><i class="ti ti-toque-2"></i></div> -->

                <!-- <div class="flex flex-col items-center gap-1.5 flex-1" data-step="1">
                    <div class="step-dot w-7 h-7 rounded-full bg-leaf-500 text-white flex items-center justify-center text-[13px]">
                        <i data-lucide="check" class="w-3.5 h-3.5"></i>
                    </div>
                    <span class="text-[9.5px] text-leaf-700 text-center">Received</span>
                </div>
                <div class="flex-1 h-[2px] bg-leaf-300 -mt-4"></div>
                <div class="flex flex-col items-center gap-1.5 flex-1" data-step="2">
                    <div class="step-dot w-7 h-7 rounded-full bg-leaf-500 text-white flex items-center justify-center text-[13px]">
                        <i data-lucide="check" class="w-3.5 h-3.5"></i>
                    </div>
                    <span class="text-[9.5px] text-leaf-700 text-center">Preparing</span>
                </div>
                <div class="flex-1 h-[2px] bg-ink-200 -mt-4"></div>
                <div class="flex flex-col items-center gap-1.5 flex-1" data-step="3">
                    <div class="step-dot w-7 h-7 rounded-full bg-leaf-500 text-white flex items-center justify-center text-[13px]">
                        <i data-lucide="check" class="w-3.5 h-3.5"></i>
                    </div>
                    <span class="text-[9.5px] text-leaf-700 text-center">Served</span>
                </div> -->
            </div>
        </div>

        <div v-show="!hasOrders" class="text-center py-10">
            <div class="flex justify-center">
                <i data-lucide="clipboard" class="w-5 h-5 block mb-2 text-ink-200"></i>
            </div>
            <p class="text-[13px] text-ink-400"><?php echo qt("No items yet. Add something delicious from the menu.") ?></p>
        </div>
        <!-- <pre>{{customer_session?.customer_session_id}}</pre>
        <pre>{{customer_session?.is_host}}</pre> -->
        <!-- <pre>{{data?.items}}</pre> -->
        <!-- <pre>{{data?.table_participants}}</pre> -->

        <template v-if="hasOrders">
            <p class="text-[11px] uppercase tracking-wider text-ink-400 font-mono mb-2"><?php echo qt("Items ordered") ?></p>
            <div v-for="items in data?.items" :key="items" class="flex items-start gap-3 bg-white rounded-xl border border-ink-100 p-3">
                <div class="flex-1 min-w-0">
                    <!-- <p class="text-[13px] font-medium">
                        {{items.item_name}}
                        <span v-if="items.price.size_name">( {{items.price.size_name}} )</span>
                    </p> -->
                    <p class="text-[13px] font-medium flex items-center gap-2 flex-wrap">
                        <span :class="{ 'line-through text-red-500': items.is_crossed_out }">
                            {{items.item_name}}
                        </span>
                        <span v-if="items.price.size_name" :class="{ 'line-through text-red-400': items.is_crossed_out }">( {{items.price.size_name}} )</span>
                        <span v-if="items.is_crossed_out" class="inline-flex items-center text-[10px] font-bold font-mono text-red-600 bg-red-100 rounded px-1.5 py-0.5 uppercase tracking-wider">
                            {{items.kot_status}}
                        </span>
                    </p>

                    <div v-if="items.is_crossed_out && items.void_reason" class="flex items-center gap-1.5 text-[11px] text-red-600 font-medium mt-1 bg-red-50 px-2 py-1 rounded border border-red-100
                    >                    
                        <svg class=" w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                        </svg>
                        <span><?php echo qt("Reason") ?>: {{ items.void_reason }}</span>
                    </div>

                    <span v-if="data?.table_participants?.length > 1" class="inline-flex items-center gap-1 text-[10px] font-mono text-turmeric-600 bg-turmeric-100 rounded-full px-1.5 py-0.5 mt-1">
                        <i data-lucide="user" class="w-2.5 h-2.5"></i>
                        <template v-if="customer_session?.customer_session_id == items.table_customer_session_id">
                            {{ items.table_customer_name || 'You' }}
                            &bullet;
                            {{ customer_session?.is_host ? 'Host' : 'Guest' }}
                        </template>

                        <template v-else>
                            {{ items.table_customer_name || 'Guest' }}
                            &bullet;
                            {{
                            data?.table_participants?.find(p => p.customer_session_id == items.table_customer_session_id)?.is_host 
                            ? '<?php echo qt("Host") ?>' 
                            : '<?php echo qt("Guest") ?>' 
                        }}
                        </template>
                    </span>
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
                            <span class="font-mono text-[12.5px] font-semibold shrink-0">
                                {{ items.price?.pretty_total_after_discount }}
                            </span>
                        </div>
                    </div>

                    <!-- ADDONS -->
                    <div class="pl-4 space-y-1 mt-1 mb-1">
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

            <!-- COUPON -->
            <template v-if="settings?.enabled_voucher && isHost">
                <p class="text-[11px] uppercase tracking-wider text-ink-400 font-mono mb-2"><?php echo qt("VOUCHER / COUPON") ?></p>
                <div class="flex items-center gap-2">
                    <div class="relative flex-1">
                        <div class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-gray-400">
                            <i data-lucide="tag" class="w-3.5 h-3.5"></i>
                        </div>
                        <input
                            v-model="voucher_code"
                            :disabled="loading_voucher"
                            type="text"
                            placeholder="<?php echo qt("Enter voucher code") ?>"
                            class="w-full rounded-xl border bg-white pl-9 pr-3.5 py-2.5 text-[13px] outline-none transition-colors border-ink-200 focus:border-ember-500 uppercase placeholder:normal-case
                            disabled:bg-gray-100 disabled:text-gray-400 disabled:cursor-not-allowed disabled:border-gray-200
                            " />
                    </div>
                    <button @click="applyPromoCode"
                        :disabled="loading_voucher"
                        class="flex items-center justify-center bg-ink-950 hover:bg-black text-white text-[13.5px] font-semibold px-5 py-2.5 rounded-xl active:scale-[.98] transition shrink-0">
                        <svg v-if="loading_voucher" aria-hidden="true" role="status" class="w-4 h-4 me-2 text-white animate-spin" viewBox="0 0 100 101" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M100 50.5908C100 78.2051 77.6142 100.591 50 100.591C22.3858 100.591 0 78.2051 0 50.5908C0 22.9766 22.3858 0.59082 50 0.59082C77.6142 0.59082 100 22.9766 100 50.5908ZM9.08144 50.5908C9.08144 73.1895 27.4013 91.5094 50 91.5094C72.5987 91.5094 90.9186 73.1895 90.9186 50.5908C90.9186 27.9921 72.5987 9.67226 50 9.67226C27.4013 9.67226 9.08144 27.9921 9.08144 50.5908Z" fill="#E5E7EB" />
                            <path d="M93.9676 39.0409C96.393 38.4038 97.8624 35.9116 97.0079 33.5539C95.2932 28.8227 92.871 24.3692 89.8167 20.348C85.8452 15.1192 80.8826 10.7238 75.2124 7.41289C69.5422 4.10194 63.2754 1.94025 56.7698 1.05124C51.7666 0.367541 46.6976 0.446843 41.7345 1.27873C39.2613 1.69328 37.813 4.19778 38.4501 6.62326C39.0873 9.04874 41.5694 10.4717 44.0505 10.1071C47.8511 9.54855 51.7191 9.52689 55.5402 10.0491C60.8642 10.7766 65.9928 12.5457 70.6331 15.2552C75.2735 17.9648 79.3347 21.5619 82.5849 25.841C84.9175 28.9121 86.7997 32.2913 88.1811 35.8758C89.083 38.2158 91.5421 39.6781 93.9676 39.0409Z" fill="currentColor" />
                        </svg>
                        {{ loading_voucher ? '<?php echo qt("Processing") ?>...' : '<?php echo qt("Apply") ?>' }}
                    </button>
                </div>
            </template>
            <!-- COUPON -->

            <!-- TIPS -->
            <template v-if="settings?.enabled_tip && isHost">
                <p class="text-[11px] uppercase tracking-wider text-ink-400 font-mono mb-2"><?php echo qt("ADD A TIP") ?></p>
                <div class="space-y-2.5">
                    <div class="grid grid-cols-5 gap-2" id="tipOptions">
                        <button v-for="item_tips in data?.tip_list" :key="tips"
                            @click="setTip(item_tips)"
                            class="relative border border-ink-200 bg-white text-ink-950 hover:border-ember-500 hover:text-ember-500 font-semibold text-[13px] py-2.5 rounded-xl transition active:scale-[.98]">
                            <div>{{ item_tips.price=='fixed' ? 'Custom' :  item_tips.label}}</div>
                            <div v-if="item_tips.tip_type!='fixed'" class="text-[11px] font-normal text-slate-400">{{item_tips.price_pretty}}</div>

                            <div v-if="item_tips?.loading" class="flex flex-col items-center justify-center transition-all duration-300
                            absolute inset-0 z-[100] bg-white/60 backdrop-blur-[2px] rounded-xl">
                                <div class="h-5 w-5 border-3 border-slate-200 border-t-ember-500 rounded-full animate-spin"></div>
                            </div>

                        </button>
                    </div>

                    <!-- Custom Tip Input Field (Shown when 'Custom' is selected) -->
                    <template v-if="enabled_custom_tip">
                        <div class="flex items-center gap-2">
                            <div class="relative flex-1">
                                <div class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-gray-400">
                                    <i data-lucide="badge-percent" class="w-3.5 h-3.5"></i>
                                </div>
                                <input
                                    v-model="custom_tip"
                                    :disabled="loading_custom_tip"
                                    type="numeric"
                                    placeholder="<?php echo qt("Enter custom tip amount") ?>"
                                    class="w-full rounded-xl border bg-white pl-9 pr-3.5 py-2.5 text-[13px] outline-none transition-colors border-ink-200 focus:border-ember-500 uppercase placeholder:normal-case
                            disabled:bg-gray-100 disabled:text-gray-400 disabled:cursor-not-allowed disabled:border-gray-200
                            " />
                            </div>
                            <button @click="addCustomTip"
                                :disabled="loading_custom_tip"
                                class="flex items-center justify-center bg-ink-950 hover:bg-black text-white text-[13.5px] font-semibold px-5 py-2.5 rounded-xl active:scale-[.98] transition shrink-0">
                                <svg v-if="loading_voucher" aria-hidden="true" role="status" class="w-4 h-4 me-2 text-white animate-spin" viewBox="0 0 100 101" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M100 50.5908C100 78.2051 77.6142 100.591 50 100.591C22.3858 100.591 0 78.2051 0 50.5908C0 22.9766 22.3858 0.59082 50 0.59082C77.6142 0.59082 100 22.9766 100 50.5908ZM9.08144 50.5908C9.08144 73.1895 27.4013 91.5094 50 91.5094C72.5987 91.5094 90.9186 73.1895 90.9186 50.5908C90.9186 27.9921 72.5987 9.67226 50 9.67226C27.4013 9.67226 9.08144 27.9921 9.08144 50.5908Z" fill="#E5E7EB" />
                                    <path d="M93.9676 39.0409C96.393 38.4038 97.8624 35.9116 97.0079 33.5539C95.2932 28.8227 92.871 24.3692 89.8167 20.348C85.8452 15.1192 80.8826 10.7238 75.2124 7.41289C69.5422 4.10194 63.2754 1.94025 56.7698 1.05124C51.7666 0.367541 46.6976 0.446843 41.7345 1.27873C39.2613 1.69328 37.813 4.19778 38.4501 6.62326C39.0873 9.04874 41.5694 10.4717 44.0505 10.1071C47.8511 9.54855 51.7191 9.52689 55.5402 10.0491C60.8642 10.7766 65.9928 12.5457 70.6331 15.2552C75.2735 17.9648 79.3347 21.5619 82.5849 25.841C84.9175 28.9121 86.7997 32.2913 88.1811 35.8758C89.083 38.2158 91.5421 39.6781 93.9676 39.0409Z" fill="currentColor" />
                                </svg>
                                {{ loading_custom_tip ? '<?php echo qt("Processing") ?>...' : '<?php echo qt("Add Tip") ?>' }}
                            </button>
                        </div>

                        <button @click="removeAdjustment('tip')"
                            :disabled="loading_adjustment.tip"
                            class="w-full border border-ink-200 text-ink-700 text-[13.5px] font-semibold py-3 rounded-xl active:bg-ink-100 flex items-center justify-center gap-2
            disabled:opacity-50 disabled:cursor-not-allowed disabled:bg-slate-300 disabled:shadow-none
            ">
                            <div v-if="request_bill_loading" class="flex items-center justify-center">
                                <div class="h-6 w-6 border-3 border-slate-200 border-t-ember-500 rounded-full animate-spin"></div>
                            </div>
                            <span v-else><i data-lucide="circle-x" class="w-3.5 h-3.5"></i></span>
                            {{ loading_adjustment.tip ? '<?php echo qt("Processing") ?>...' : '<?php echo qt("No tip at this time") ?>' }}
                        </button>
                    </template>
                    <!-- Custom Tip Input Field (Shown when 'Custom' is selected) -->


                </div>

            </template>
            <!-- TIPS -->

            <!-- POINTS -->
            <template v-if="ifShowPoints && isHost">
                <p class="text-[11px] uppercase tracking-wider text-ink-400 font-mono mb-2"><?php echo qt("USE YOUR POINTS") ?></p>
                <div class="space-y-2">

                    <!-- Card Container -->
                    <div class="divide-y divide-gray-100 rounded-xl border border-ink-200 bg-white">

                        <!-- Redeem Points Row -->
                        <div
                            @click="showPoints"
                            class="flex items-center justify-between p-3.5 cursor-pointer hover:bg-gray-50/50 transition-colors rounded-b-xl select-none">
                            <div class="flex items-center gap-3">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-amber-50 text-amber-600">
                                    <i data-lucide="star" class="w-4 h-4"></i>
                                </div>
                                <div class="flex flex-col">
                                    <span class="text-[13px] font-medium text-ink-950 leading-tight"><?php echo qt("Redeem points") ?></span>
                                    <span class="text-[12.5px] text-gray-400 mt-0.5">
                                        {{data?.points_balance?.value}} <?php echo qt("pts") ?>
                                    </span>
                                </div>
                            </div>
                            <span>
                                <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-ink-500"></i>
                            </span>
                        </div>

                    </div>
                </div>
            </template>
            <!-- WALLET & POINTS -->



            <!-- Totals summary -->
            <div class="border-t border-ink-100 pt-3 space-y-1.5 pb-2">
                <div v-for="itemSummary in data?.summary" :key="itemSummary" class="flex items-center justify-between text-[12.5px] text-ink-600"
                    :class="[
                   itemSummary.type=='total' ? 'text-[15.5px] font-semibold pt-1.5' :''
                ]">
                    <span class="inline-flex items-center gap-2 font-medium text-gray-800">
                        {{ itemSummary.name }}

                        <button
                            v-if="['voucher', 'tip','points_discount'].includes(itemSummary.type)"
                            @click="removeAdjustment(itemSummary.type)"
                            type="button"
                            class="p-1 rounded-md text-red-400 hover:text-red-600 hover:bg-red-50 active:scale-95 transition-all duration-150 inline-flex items-center justify-center shrink-0"
                            title="<?php echo qt("Delete item") ?>">
                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                        </button>
                    </span>
                    <span class="font-mono"
                        :class="[
                   itemSummary.type=='total' ? 'text-ember-600' :''
                ]">{{ itemSummary.value }}</span>
                </div>
            </div>
        </template>

        <button
            v-if="isHost || !request_bill_success"
            @click="addMoreItems"
            class="w-full mb-2.5 border border-ink-200 text-ink-700 text-[13px] font-semibold py-3 rounded-xl active:bg-ink-100 flex items-center justify-center gap-2">
            <i data-lucide="plus" class="w-3.5 h-3.5"></i>
            <span>
                {{ hasOrders ? '<?php echo qt("Order more items") ?>' : '<?php echo qt("Add your first items") ?>' }}
            </span>
        </button>

    </div>
    <!-- ── Scrollable Body ── -->


    <!-- ── Sticky Docked Footer ── -->
    <div v-if="request_bill_success" class="mt-4 rounded-2xl border border-ink-100 bg-white p-4 space-y-3">
        <div id="billRequestedCard" class="rounded-2xl bg-leaf-50 border border-leaf-100 p-4">
            <div class="flex items-start gap-3">
                <div class="w-9 h-9 rounded-full bg-leaf-500 text-white flex items-center justify-center shrink-0">
                    <i data-lucide="receipt-text" class="w-4 h-4"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-[13px] font-semibold text-leaf-800"><?php echo qt("Bill Requested") ?></p>
                    <p class="text-[11.5px] text-leaf-700 mt-0.5 leading-snug"><?php echo qt("Please wait. A staff member will bring your bill to the table.") ?></p>
                    <p id="billRequestedTime" class="text-[10.5px] font-mono text-leaf-600 mt-1.5 flex items-center gap-1">
                        <i data-lucide="clock" class="w-3.5 h-3.5"></i>
                        <relative-time :datetime="order_info?.bill_requested_at"></relative-time>
                    </p>
                </div>
            </div>
        </div>

        <button v-if="isHost" @click="isCancelBillRequest=true" class="w-full border border-ink-200 text-ink-700 text-[13.5px] font-semibold py-3 rounded-xl active:bg-ink-100 flex items-center justify-center gap-2
        disabled:opacity-50 disabled:cursor-not-allowed disabled:bg-slate-300 disabled:shadow-none"
            :disabled="cancel_bill_loading">
            <div v-if="cancel_bill_loading" class="flex items-center justify-center">
                <div class="h-6 w-6 border-3 border-slate-200 border-t-ember-500 rounded-full animate-spin"></div>
            </div>
            <span v-else><i class="ti ti-receipt text-[16px]"></i></span>
            {{ cancel_bill_loading ? '<?php echo qt("Processing") ?>...' : '<?php echo qt("Cancel request") ?>' }}
        </button>
    </div>

    <div v-else-if="hasOrders && isHost" class="mt-4 rounded-2xl border border-ink-100 bg-white p-4">        
        <div @click="showPaymentSection = !showPaymentSection" class="flex items-center justify-between cursor-pointer select-none">
            <p class="text-[12px] uppercase tracking-wider text-ink-400 font-mono mb-0"><?php echo qt("How would you like to pay?") ?></p>
            <button type="button" class="p-1 text-ink-500 hover:text-ink-800 transition-transform duration-200">
                <span v-if="showPaymentSection"><i data-lucide="chevron-down" class="w-4 h-4 transition-transform duration-200"></i></span>
                <span v-else><i data-lucide="chevron-up" class="w-4 h-4 transition-transform duration-200"></i></span>
            </button>
        </div>

        <div v-show="showPaymentSection" class="mt-3 space-y-3">
            <div class="grid grid-cols-2 gap-2.5 mb-3">
                <button @click="payment_type='counter'" class="rounded-xl border-2 px-3 py-3 text-left"
                    :class="{
              'border-ember-500 bg-ember-50' : payment_type=='counter',
              'border-ink-100' : payment_type!='counter'
             }">
                    <i data-lucide="coins" class="w-5 h-5"></i>
                    <span class="text-[12px] font-semibold block"><?php echo qt("Pay at table") ?></span>
                    <span class="text-[10px] text-ink-400"><?php echo qt("Cash or card with staff") ?></span>
                </button>
                <button @click="payment_type='online'" class="rounded-xl border-2 px-3 py-3 text-left"
                    :class="{
              'border-ember-500 bg-ember-50' : payment_type=='online',
              'border-ink-100' : payment_type!='online'
             }">
                    <i data-lucide="credit-card" class="w-5 h-5"></i>
                    <span class="text-[12px] font-semibold block"><?php echo qt("Pay online") ?></span>
                    <span class="text-[10px] text-ink-400">
                        <?php echo qt("Pay securely online") ?>
                    </span>
                </button>

                <button v-if="showWallet" @click="payment_type='wallet'"
                    :disabled="isInsufficientBalance"
                    class="col-span-2 rounded-xl border-2 px-3 py-3 text-left flex items-center justify-between"
                    :class="{
              'border-ember-500 bg-ember-50' : payment_type=='wallet',
              'border-ink-100' : payment_type!='wallet',
              'border-ink-100 hover:border-ink-300': payment_type != 'wallet' && !isInsufficientBalance
             }">
                    <div class="flex items-center gap-2.5">
                        <i data-lucide="wallet" class="w-5 h-5"></i>
                        <div>
                            <span class="text-[12px] font-semibold block"><?php echo qt("Pay with Wallet") ?></span>
                            <span class="text-[10px] font-mono block" :class="isInsufficientBalance ? 'text-red-500 font-medium' : 'text-ink-400'">
                                {{ data?.wallet_balance?.value }} <?php echo qt("available") ?>
                                <template v-if="isInsufficientBalance"> (<?php echo qt("Insufficient") ?>)</template>
                            </span>
                        </div>
                    </div>
                    <span v-if="isInsufficientBalance" class="text-[10px] bg-red-100 text-red-600 font-medium px-2 py-0.5 rounded-full">
                        <?php echo qt("Low Balance") ?>
                    </span>
                </button>
            </div>

            <div v-show="payment_type=='counter'">
                <button @click="requestBill"
                    :disabled="request_bill_loading"
                    class="w-full border border-ink-200 text-ink-700 text-[13.5px] font-semibold py-3 rounded-xl active:bg-ink-100 flex items-center justify-center gap-2
            disabled:opacity-50 disabled:cursor-not-allowed disabled:bg-slate-300 disabled:shadow-none
            ">
                    <div v-if="request_bill_loading" class="flex items-center justify-center">
                        <div class="h-5 w-5 border-3 border-slate-200 border-t-ember-500 rounded-full animate-spin"></div>
                    </div>
                    <span v-else><i data-lucide="receipt-text" class="w-3.5 h-3.5"></i></span>
                    {{ request_bill_loading ? '<?php echo qt("Processing") ?>...' : '<?php echo qt("Request the bill") ?>' }}
                </button>
            </div>
            <div v-show="payment_type=='online'">
                <button
                    @click="payOnline"
                    class="w-full bg-[#0070ba] hover:bg-[#005ea6] text-white text-[13.5px] font-semibold py-3 rounded-xl active:scale-[.98] transition flex items-center justify-center gap-2">
                    <i data-lucide="credit-card" class="w-3.5 h-3.5"></i>
                    <?php echo qt("Continue to Payment") ?> &bullet; {{geOrderTotal?.value}}
                </button>
            </div>
            <div v-show="payment_type=='wallet'">
                <button
                    @click="payWithWallet"
                    :disabled="pay_loading_wallet"
                    class="w-full text-white text-[13.5px] font-semibold py-3 rounded-xl active:scale-[.98] transition flex items-center justify-center gap-2 bg-ink-950
                disabled:opacity-50 disabled:cursor-not-allowed disabled:bg-slate-300 disabled:shadow-none">
                    <div v-if="pay_loading_wallet" class="flex items-center justify-center">
                        <div class="h-4 w-4 border-3 border-slate-200 border-t-ember-500 rounded-full animate-spin"></div>
                    </div>
                    <span v-else>
                        <i data-lucide="wallet" class="w-3.5 h-3.5"></i>
                    </span>
                    <?php echo qt("Confirm & Pay") ?> &bullet;
                    {{ pay_loading_wallet ? '<?php echo qt("Processing") ?>...' : geOrderTotal?.value }}
                </button>
            </div>
        </div>
    </div>
    <!-- ── Sticky Docked Footer ── -->


</div>