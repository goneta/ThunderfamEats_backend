<div class="flex items-center justify-between mb-4">
    <button type="button" @click="this.$emit('back')" class="w-8 h-8 rounded-full bg-ink-100 flex items-center justify-center">
        <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
    </button>
    <h3 class="font-display text-[17px] font-semibold"><?php echo qt("Customer Information") ?></h3>
    <button type="button" @click="this.$emit('close')" class="w-8 h-8 rounded-full bg-ink-100 flex items-center justify-center">
        <i data-lucide="x" class="w-3.5 h-3.5"></i>
    </button>
</div>

<form @submit.prevent="submit" novalidate class="overflow-y-auto" style="max-height: 70vh;">

    <p class="text-[12.5px] text-ink-600 mb-4"><?php echo qt("Tell us who this order is for.") ?></p>


    <!-- Customer name -->
    <div v-if="showName" class="mb-3">
        <label for="uq_name" class="text-[11px] uppercase tracking-wider text-ink-400 font-mono">
            <?php echo qt("Name") ?>
            <span v-if="isRequired('ask_name')">*</span>
            <span v-else class="normal-case tracking-normal">(<?php echo qt("Optional") ?>)</span>
        </label>
        <input id="uq_name" v-model="name" type="text" maxlength="80" autocomplete="name"
            placeholder="<?php echo qt("Your name") ?>"
            class="w-full mt-1 rounded-xl border bg-white px-3.5 py-2.5 text-[13px] outline-none focus:border-ember-500"
            :class="errors.name ? 'border-rose-500' : 'border-ink-200'">
        <p v-if="errors.name" role="alert" class="mt-1 text-[11.5px] text-rose-600">{{ errors.name }}</p>
    </div>

    <!-- Mobile number -->
    <div v-if="showMobile" class="mb-3">
        <label for="uq_mobile" class="text-[11px] uppercase tracking-wider text-ink-400 font-mono">
            <?php echo qt("Mobile number") ?>
            <span v-if="isRequired('ask_mobile')">*</span>
            <span v-else class="normal-case tracking-normal">(<?php echo qt("Optional") ?>)</span>
        </label>
        <div class="mt-1 flex gap-2">
            <select v-model="prefix" aria-label="<?php echo qt("Country code") ?>"
                class="w-[100px] rounded-xl border border-ink-200 bg-white px-3 py-2.5 text-[13px] outline-none focus:border-ember-500 cursor-pointer">
                <option v-for="item in prefixes" :key="item.value" :value="item.value">{{ item.label }}</option>
            </select>
            <input id="uq_mobile" v-model="mobile" type="tel" inputmode="tel" autocomplete="tel-national" maxlength="20"
                placeholder="9XX XXX XXXX"
                class="w-full rounded-xl border bg-white px-3.5 py-2.5 text-[13px] outline-none focus:border-ember-500"
                :class="errors.mobile ? 'border-rose-500' : 'border-ink-200'">
        </div>
        <p v-if="errors.mobile" role="alert" class="mt-1 text-[11.5px] text-rose-600">{{ errors.mobile }}</p>
    </div>

    <!-- Email -->
    <div v-if="showEmail" class="mb-3">
        <label for="uq_email" class="text-[11px] uppercase tracking-wider text-ink-400 font-mono">
            <?php echo qt("Email") ?>
            <span v-if="isRequired('ask_email')">*</span>
            <span v-else class="normal-case tracking-normal">(<?php echo qt("Optional") ?>)</span>
        </label>
        <input id="uq_email" v-model="email" type="email" inputmode="email" autocomplete="email" maxlength="120"
            placeholder="<?php echo qt("juan@email.com") ?>"
            class="w-full mt-1 rounded-xl border bg-white px-3.5 py-2.5 text-[13px] outline-none focus:border-ember-500"
            :class="errors.email ? 'border-rose-500' : 'border-ink-200'">
        <p v-if="errors.email" role="alert" class="mt-1 text-[11.5px] text-rose-600">{{ errors.email }}</p>
    </div>

    <button type="submit" :disabled="loading"
        class="mt-2 w-full h-12 bg-ember-500 hover:bg-ember-600 text-white text-[14px] font-semibold rounded-xl flex items-center justify-center gap-2 transition-all disabled:cursor-not-allowed disabled:opacity-60">
        <span v-show="loading" class="h-5 w-5 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
        <span>{{ loading ? '<?php echo qt("Processing") ?>...' : '<?php echo qt("Continue") ?>' }}</span>
    </button>
</form>
