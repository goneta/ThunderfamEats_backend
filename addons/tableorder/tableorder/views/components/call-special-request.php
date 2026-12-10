<form @submit.prevent="formSubmit" class="space-y-4">
    <textarea v-model="message" rows="3" placeholder="Extra spicy dipping sauce for the pork dish, and can we get a high chair for a baby?"
        class="w-full rounded-xl border border-ink-200 bg-white px-3.5 py-3 text-[13px] outline-none focus:border-ember-500 resize-none"></textarea>


    <button
        type="submit"
        :disabled="loading || !hasMessage"
        class="w-full h-12 bg-ink-950 text-white text-[13.5px] font-semibold rounded-xl flex items-center justify-center gap-2 transition-all
        disabled:cursor-not-allowed disabled:bg-slate-300 disabled:shadow-none
           ">

        <!-- Spinner -->
        <div v-if="loading" class="h-5 w-5 border-2 border-white/30 border-t-white rounded-full animate-spin"></div>

        <!-- Button Label -->
        <span>{{ loading ? '<?php echo qt("Processing") ?>...' : '<?php echo qt("Send to staff") ?>' }}</span>
    </button>
</form>