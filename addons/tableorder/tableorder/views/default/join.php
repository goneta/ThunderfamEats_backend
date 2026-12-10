<div id="join-app" v-cloak class="mx-auto relative min-h-screen bg-ink-50 shadow-2xl max-w-[480px] bg-white flex flex-col items-center justify-center">

    <div class="w-full bg-white rounded-3xl p-6 text-center max-w-[360px]">
        <div class="w-14 h-14 rounded-2xl bg-ember-50 text-ember-600 flex items-center justify-center mx-auto mb-4">
            <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-users-group">
                <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                <path d="M10 13a2 2 0 1 0 4 0a2 2 0 0 0 -4 0" />
                <path d="M8 21v-1a2 2 0 0 1 2 -2h4a2 2 0 0 1 2 2v1" />
                <path d="M15 5a2 2 0 1 0 4 0a2 2 0 0 0 -4 0" />
                <path d="M17 10h2a2 2 0 0 1 2 2v1" />
                <path d="M5 5a2 2 0 1 0 4 0a2 2 0 0 0 -4 0" />
                <path d="M3 13v-1a2 2 0 0 1 2 -2h2" />
            </svg>
        </div>
        <h1 class="font-display text-[20px] font-semibold text-ink-950 mb-2">
            <?php echo $join_label ?? 'Join the Table Order' ?>
        </h1>
        <p class="text-[13px] text-ink-500 mb-5 leading-relaxed">
            <?php echo qt("Enter the join code shared by someone at your table to join the group order") ?>.
        </p>


        <form @submit.prevent="JoinTable">

            <label class="block text-[11px] uppercase tracking-wider text-ink-400 font-mono mb-1.5 text-left">
                <?php echo qt("Your name") ?>
            </label>
            <input
                v-model="customer_name"
                id="customer_name"
                @input="errors.customer_name = ''"
                type="text"
                placeholder="<?php echo qt("e.g. John") ?>"
                :class="[
            'w-full rounded-xl border bg-white px-3.5 py-3 text-[14px] outline-none transition-colors',
            errors.customer_name ? 'border-red-500 focus:border-red-500' : 'border-ink-200 focus:border-ember-500',
            errors.customer_name ? 'mb-1.5' : 'mb-5'
         ]" />

            <p v-if="errors.customer_name" class="text-red-500 text-xs mb-4 text-left font-sans">
                {{ errors.customer_name }}
            </p>

            <label class="block text-[11px] uppercase tracking-wider text-ink-400 font-mono mb-2 text-center">
                <?php echo qt("Table Code") ?>
            </label>

            <div class="flex justify-center gap-2 mb-3" @paste="handlePaste">
                <input
                    v-for="(digit, index) in pin"
                    :key="index"
                    :id="'pin-' + index"
                    type="text"
                    inputmode="numeric"
                    pattern="[0-9]*"
                    maxlength="1"
                    v-model="pin[index]"
                    @input="handleInput(index, $event)"
                    @keydown="handleKeyDown(index, $event)"
                    :class="[
                        'w-12 h-14 text-center text-xl font-bold rounded-xl border bg-white outline-none transition-all shadow-sm',
                        errors.table_code ? 'border-red-500 text-red-500 focus:border-red-500' : 'border-ink-200 focus:border-ember-500 focus:ring-2 focus:ring-ember-500/20'
                    ]" />
            </div>

            <p v-if="errors.table_code" class="text-red-500 text-xs mb-4 text-center font-sans">
                {{ errors.table_code }}
            </p>

            <p class="text-[11.5px] text-ink-400 mb-5">
                <?php echo qt("Ask the host or another guest for the join code.") ?>
            </p>

            <button
                type="submit"
                :disabled="loading"
                class="w-full h-12 bg-ink-950 text-white text-[13.5px] font-semibold rounded-xl flex items-center justify-center gap-2 transition-all">
                <div v-if="loading" class="h-5 w-5 border-2 border-white/30 border-t-white rounded-full animate-spin"></div>
                <span>{{ loading ? '<?php echo qt("Processing") ?>...' : '<?php echo qt("Join Table") ?>' }}</span>
            </button>
        </form>

    </div>

    <notification-alert ref="ref_alert"></notification-alert>

</div>