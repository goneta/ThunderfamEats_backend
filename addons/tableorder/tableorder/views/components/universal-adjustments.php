<!-- Voucher / tip / points of the Review screen (same look as the table page's order screen) -->
<div v-if="any" class="mb-3">

    <!-- VOUCHER / COUPON -->
    <div v-if="voucher.enabled" class="rounded-2xl bg-white border border-ink-100 px-3.5 py-3 mb-3">
        <p class="text-[11px] uppercase tracking-wider text-ink-400 font-mono mb-2"><?php echo qt("VOUCHER / COUPON") ?></p>
        <div v-if="voucher.applied" class="flex items-center justify-between gap-3 rounded-xl bg-leaf-50 border border-leaf-100 px-3 py-2.5">
            <div class="min-w-0">
                <p class="text-[13px] font-semibold text-leaf-800 uppercase">{{ voucher.applied.code }}</p>
                <p class="text-[12px] text-leaf-700"><?php echo qt("You're saving") ?> {{ voucher.applied.saving }}</p>
            </div>
            <button type="button" @click="remove('voucher')" :disabled="!!busy" class="text-[12.5px] font-semibold text-red-500 px-2 py-1 rounded-lg active:bg-red-50 disabled:opacity-50"><?php echo qt("Remove") ?></button>
        </div>
        <div v-else class="flex items-center gap-2">
            <input v-model="voucher_code" :disabled="!!busy" type="text" placeholder="<?php echo qt("Enter voucher code") ?>"
                class="flex-1 min-w-0 rounded-xl border bg-white px-3.5 py-2.5 text-[13px] outline-none transition-colors border-ink-200 focus:border-ember-500 uppercase placeholder:normal-case disabled:bg-gray-100 disabled:text-gray-400">
            <button type="button" @click="applyVoucher" :disabled="!!busy"
                class="bg-ink-950 text-white text-[13.5px] font-semibold px-5 py-2.5 rounded-xl active:scale-[.98] transition shrink-0 disabled:opacity-60">
                {{ busy === 'voucher' ? '<?php echo qt("Processing") ?>...' : '<?php echo qt("Apply") ?>' }}
            </button>
        </div>
    </div>

    <!-- ADD A TIP -->
    <div v-if="tip.enabled" class="rounded-2xl bg-white border border-ink-100 px-3.5 py-3 mb-3">
        <p class="text-[11px] uppercase tracking-wider text-ink-400 font-mono mb-2"><?php echo qt("ADD A TIP") ?></p>
        <div class="grid grid-cols-5 gap-2">
            <button v-for="item in tip.list" :key="item.value" type="button" @click="setTip(item)" :disabled="!!busy"
                class="border font-semibold text-[13px] py-2.5 rounded-xl transition active:scale-[.98] disabled:opacity-60"
                :class="isTipApplied(item) || (item.price === 'fixed' && custom_open) ? 'border-ember-500 bg-ember-50 text-ember-600' : 'border-ink-200 bg-white text-ink-950'">
                <div>{{ item.price === 'fixed' ? '<?php echo qt("Custom") ?>' : item.label }}</div>
                <div v-if="item.tip_type && item.tip_type !== 'fixed'" class="text-[11px] font-normal text-slate-400">{{ item.price_pretty }}</div>
            </button>
        </div>
        <div v-if="custom_open" class="flex items-center gap-2 mt-2.5">
            <input v-model="custom_tip" :disabled="!!busy" type="number" min="0" step="any" inputmode="decimal" placeholder="<?php echo qt("Enter custom tip amount") ?>"
                class="flex-1 min-w-0 rounded-xl border bg-white px-3.5 py-2.5 text-[13px] outline-none transition-colors border-ink-200 focus:border-ember-500 disabled:bg-gray-100">
            <button type="button" @click="addCustomTip" :disabled="!!busy"
                class="bg-ink-950 text-white text-[13.5px] font-semibold px-5 py-2.5 rounded-xl active:scale-[.98] transition shrink-0 disabled:opacity-60">
                {{ busy === 'tip' ? '<?php echo qt("Processing") ?>...' : '<?php echo qt("Add Tip") ?>' }}
            </button>
        </div>
        <button v-if="tip.applied" type="button" @click="remove('tip')" :disabled="!!busy"
            class="w-full mt-2.5 border border-ink-200 text-ink-700 text-[13px] font-semibold py-2.5 rounded-xl active:bg-ink-100 disabled:opacity-60">
            {{ busy === 'remove-tip' ? '<?php echo qt("Processing") ?>...' : '<?php echo qt("No tip at this time") ?>' }}
        </button>
    </div>

    <!-- USE YOUR POINTS (logged in only) -->
    <div v-if="pts.enabled" class="rounded-2xl bg-white border border-ink-100 px-3.5 py-3 mb-3">
        <p class="text-[11px] uppercase tracking-wider text-ink-400 font-mono mb-2"><?php echo qt("USE YOUR POINTS") ?></p>
        <div v-if="pts.applied" class="flex items-center justify-between gap-3 rounded-xl bg-leaf-50 border border-leaf-100 px-3 py-2.5">
            <div class="min-w-0">
                <p class="text-[13px] font-semibold text-leaf-800">{{ pts.applied.points }} <?php echo qt("pts") ?></p>
                <p class="text-[12px] text-leaf-700"><?php echo qt("You're saving") ?> {{ pts.applied.saving }}</p>
            </div>
            <button type="button" @click="remove('points')" :disabled="!!busy" class="text-[12.5px] font-semibold text-red-500 px-2 py-1 rounded-lg active:bg-red-50 disabled:opacity-50"><?php echo qt("Remove") ?></button>
        </div>
        <template v-else>
            <button type="button" @click="points_open = !points_open" class="w-full flex items-center justify-between rounded-xl border border-ink-200 bg-white p-3 text-left active:bg-ink-50">
                <span class="flex items-center gap-3 min-w-0">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-amber-50 text-amber-600">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3 2.7 5.5 6 .9-4.4 4.2 1 6-5.3-2.8L6.7 19.6l1-6L3.3 9.4l6-.9L12 3Z"/></svg>
                    </span>
                    <span class="flex flex-col">
                        <span class="text-[13px] font-medium text-ink-950 leading-tight"><?php echo qt("Redeem points") ?></span>
                        <span class="text-[12.5px] text-gray-400 mt-0.5">{{ pts.balance_pretty }} <?php echo qt("pts") ?></span>
                    </span>
                </span>
                <span class="text-ink-500 text-[18px] leading-none" aria-hidden="true">{{ points_open ? '&minus;' : '&rsaquo;' }}</span>
            </button>
            <div v-if="points_open" class="mt-2.5">
                <div v-if="pts.use_thresholds" class="grid grid-cols-2 gap-2">
                    <button v-for="item in pts.thresholds" :key="item.id" type="button" @click="points_id = item.id"
                        class="border rounded-xl px-3 py-2.5 text-left transition active:scale-[.98]"
                        :class="points_id === item.id ? 'border-ember-500 bg-ember-50' : 'border-ink-200 bg-white'">
                        <span class="block text-[13px] font-semibold text-ink-950">{{ item.label }}</span>
                        <span class="block text-[12px] text-ink-500">{{ item.label2 }}</span>
                    </button>
                </div>
                <input v-else v-model="points" :disabled="!!busy" type="number" min="0" step="any" inputmode="decimal" placeholder="<?php echo qt("Points to use") ?>"
                    class="w-full rounded-xl border bg-white px-3.5 py-2.5 text-[13px] outline-none transition-colors border-ink-200 focus:border-ember-500 disabled:bg-gray-100">
                <button type="button" @click="applyPoints" :disabled="!!busy"
                    class="w-full mt-2.5 bg-ink-950 text-white text-[13.5px] font-semibold py-2.5 rounded-xl active:scale-[.98] transition disabled:opacity-60">
                    {{ busy === 'points' ? '<?php echo qt("Processing") ?>...' : '<?php echo qt("Redeem points") ?>' }}
                </button>
            </div>
        </template>
    </div>
</div>
