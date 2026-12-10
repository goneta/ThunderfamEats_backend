<div class="flex items-center justify-between mb-5">
    <button @click="this.$emit('back')" class="w-8 h-8 rounded-full bg-ink-100 flex items-center justify-center">
        <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
    </button>
    <h3 class="font-display text-[17px] font-semibold"><?php echo qt("Profile") ?></h3>
    <button @click="this.$emit('close')" class="w-8 h-8 rounded-full bg-ink-100 flex items-center justify-center">
        <i data-lucide="x" class="w-3.5 h-3.5"></i>
    </button>
</div>

<form @submit.prevent="formSubmit">


    <div class="flex flex-col items-center mb-3">
        <button type="button" class="relative w-20 h-20 rounded-full bg-ember-500 text-white flex items-center justify-center font-display text-[26px] font-semibold mb-2.5">
            <span id="profilePageAvatarInitials">
                {{current_user?.initials}}
            </span>
            <span class="hidden absolute -bottom-0.5 -right-0.5 w-7 h-7 rounded-full bg-white border-2 border-ink-50 text-ink-600 flex items-center justify-center">
                <i data-lucide="camera" class="w-3.5 h-3.5"></i>
            </span>
        </button>
        <p class="text-[11px] text-ink-400 font-mono">
            <?php echo qt("Member since") ?> {{current_user?.member_since}}
        </p>
    </div>

    <div class="grid grid-cols-2 gap-4">
        <div>
            <label class="text-[11px] uppercase tracking-wider text-ink-400 font-mono"><?php echo qt("Fist Name") ?></label>
            <input v-model="forms.first_name" type="text" class="w-full mt-1 mb-3 rounded-xl border border-ink-200 bg-white px-3.5 py-2.5 text-[13px] outline-none focus:border-ember-500">
        </div>
        <div>
            <label class="text-[11px] uppercase tracking-wider text-ink-400 font-mono"><?php echo qt("Last Name") ?></label>
            <input v-model="forms.last_name" type="text" class="w-full mt-1 mb-3 rounded-xl border border-ink-200 bg-white px-3.5 py-2.5 text-[13px] outline-none focus:border-ember-500">
        </div>
    </div>

    <div>
        <label class="text-[11px] uppercase tracking-wider text-ink-400 font-mono"><?php echo qt("Mobile number") ?></label>
        <div class="mt-1 mb-3 flex gap-2">
            <select
                v-model="forms.prefix"
                class="w-[100px] rounded-xl border border-ink-200 bg-white px-3 py-2.5 text-[13px] outline-none focus:border-ember-500 cursor-pointer">
                <option v-for="items in phone_prefix" :key="items" :value="items.value">
                    {{items.name}}
                </option>
            </select>
            <input
                v-model="forms.phone"
                type="tel"
                placeholder="9XX XXX XXXX"
                class="w-full rounded-xl border border-ink-200 bg-white px-3.5 py-2.5 text-[13px] outline-none focus:border-ember-500">
        </div>
    </div>

    <label class="text-[11px] uppercase tracking-wider text-ink-400 font-mono"><?php echo qt("Email") ?></label>
    <input v-model="forms.email" type="email" placeholder="<?php echo qt("juan@email.com") ?>" class="w-full mt-1 mb-3 rounded-xl border border-ink-200 bg-white px-3.5 py-2.5 text-[13px] outline-none focus:border-ember-500">

    <button
        type="submit"
        :disabled="loading"
        class="mt-3 w-full h-12 bg-ink-950 text-white text-[13.5px] font-semibold rounded-xl flex items-center justify-center gap-2 transition-all
        disabled:cursor-not-allowed disabled:bg-slate-300 disabled:shadow-none
           ">

        <!-- Spinner -->
        <div v-if="loading" class="h-5 w-5 border-2 border-white/30 border-t-white rounded-full animate-spin"></div>

        <!-- Button Label -->
        <span>{{ loading ? '<?php echo qt("Processing") ?>...' : '<?php echo qt("Save changes") ?>' }}</span>
    </button>

</form>