<div class="relative z-50 w-full max-h-[75vh] flex flex-col overflow-hidden">

    <!-- ── HEADER (Fixed Top) ── -->
    <div class="shrink-0 pb-3">
        <div class="flex items-center justify-between mb-1">
            <h3 class="font-display text-[19px] font-semibold"><?php echo qt("Group Order") ?></h3>
            <button @click="this.$emit('close')" class="w-8 h-8 rounded-full bg-ink-100 flex items-center justify-center">
                <i data-lucide="x" class="w-3.5 h-3.5"></i>
            </button>
        </div>
    </div>
    <!-- ── HEADER ── -->


    <!-- ── Scrollable Body ── -->
    <div class="overflow-y-auto min-h-0 flex-1 space-y-3 pb-4 pr-1 scrollbar-hide relative">

        <template v-if="!start_group_order">
            <section>
                <div class="rounded-2xl bg-ink-950 text-white p-4 relative overflow-hidden">
                    <div class="weave-light absolute inset-0 opacity-30"></div>
                    <button @click="dismissedJoinBanner()" class="absolute top-3 right-3 w-6 h-6 rounded-full bg-white/10 flex items-center justify-center z-10">
                        <i data-lucide="x" class="w-3.5 h-3.5"></i>
                    </button>
                    <div class="relative flex items-center gap-3">
                        <div class="w-11 h-11 rounded-xl bg-turmeric-300 text-ink-950 flex items-center justify-center shrink-0">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-users-group">
                                <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                                <path d="M10 13a2 2 0 1 0 4 0a2 2 0 0 0 -4 0" />
                                <path d="M8 21v-1a2 2 0 0 1 2 -2h4a2 2 0 0 1 2 2v1" />
                                <path d="M15 5a2 2 0 1 0 4 0a2 2 0 0 0 -4 0" />
                                <path d="M17 10h2a2 2 0 0 1 2 2v1" />
                                <path d="M5 5a2 2 0 1 0 4 0a2 2 0 0 0 -4 0" />
                                <path d="M3 13v-1a2 2 0 0 1 2 -2h2" />
                            </svg>
                        </div>
                        <div class="flex-1 min-w-0 pr-5">
                            <p data-i18n="invite_others_title" class="text-[13.5px] font-semibold"><?php echo qt("Invite others to order") ?></p>
                            <p data-i18n="invite_others_sub" class="text-[11.5px] text-ink-200/80 mt-0.5"><?php echo qt("Share this code with people at your table.") ?></p>
                        </div>
                    </div>
                    <div class="relative flex items-center gap-2 mt-3">
                        <div class="flex-1 rounded-xl bg-white/10 px-4 py-2.5 text-center">
                            <span id="tableSessionCode" class="font-mono text-[22px] font-semibold tracking-[0.3em]">
                                {{table_session?.join_code}}
                            </span>
                        </div>
                        <button @click="copyCode(table_session?.join_code)" class="shrink-0 w-10 h-10 rounded-xl bg-white/10 flex items-center justify-center active:bg-white/20">
                            <i data-lucide="copy" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>
            </section>


            <div class="flex items-center gap-2.5 my-4">
                <span class="flex-1 h-px bg-ink-200"></span>
                <span data-i18n="or_not_at_table" class="text-[10.5px] text-ink-400 font-mono">
                    <?php echo qt("or invite someone not here yet") ?>
                </span>
                <span class="flex-1 h-px bg-ink-200"></span>
            </div>

            <div id="groupOrderIntro">
                <div class="rounded-2xl bg-turmeric-100 border border-turmeric-300/50 p-4 my-3">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon icon-tabler icons-tabler-outline icon-tabler-users-group text-turmeric-600 text-[22px] mb-2 block">
                        <path stroke="none" d="M0 0h24v24H0z" fill="none" />
                        <path d="M10 13a2 2 0 1 0 4 0a2 2 0 0 0 -4 0" />
                        <path d="M8 21v-1a2 2 0 0 1 2 -2h4a2 2 0 0 1 2 2v1" />
                        <path d="M15 5a2 2 0 1 0 4 0a2 2 0 0 0 -4 0" />
                        <path d="M17 10h2a2 2 0 0 1 2 2v1" />
                        <path d="M5 5a2 2 0 1 0 4 0a2 2 0 0 0 -4 0" />
                        <path d="M3 13v-1a2 2 0 0 1 2 -2h2" />
                    </svg>
                    <p data-i18n="group_order_pitch" class="text-[12.5px] text-ink-700 leading-relaxed"><?php echo qt("Friend still on the way? Send them this table's link they add their own order from their phone, and it's already on its way to the kitchen by the time they sit down.") ?></p>
                </div>
                <!-- <button @click="createInvite" class="w-full bg-ink-950 text-white text-[13.5px] font-semibold py-3 rounded-xl active:scale-[.98] transition flex items-center justify-center gap-2">
                    <i data-lucide="user-plus" class="w-3.5 h-3.5"></i>
                    <span data-i18n="start_group_order">Invite Friends</span>
                </button> -->

                <button
                    type="button"
                    @click="createInvite"
                    :disabled="loading_create_invite"
                    class="w-full h-12 bg-ink-950 text-white text-[13.5px] font-semibold rounded-xl flex items-center justify-center gap-2 transition-all        
           ">

                    <!-- Spinner -->
                    <div v-if="loading_create_invite" class="h-5 w-5 border-2 border-white/30 border-t-white rounded-full animate-spin"></div>
                    <span v-else><i data-lucide="user-plus" class="w-3.5 h-3.5"></i></span>

                    <!-- Button Label -->
                    <span>{{ loading_create_invite ? '<?php echo qt("Processing") ?>...' : '<?php echo qt("Invite Friends") ?>' }}</span>
                </button>

            </div>

        </template>

        <template v-else>
            <div id="groupOrderActive">
                <p class="text-[11px] uppercase tracking-wider text-ink-400 font-mono mt-2 mb-2">
                    <?php echo qt("Share this link") ?>
                </p>
                <div class="flex items-center gap-2 mb-3">
                    <div class="flex-1 rounded-xl border border-ink-200 bg-white px-3.5 py-2.5 overflow-hidden">
                        <p id="groupOrderLink" class="text-[11.5px] font-mono text-ink-600 truncate">
                            {{share_url}}
                        </p>
                    </div>
                    <button @click="copyGroupLink" class="w-10 h-10 shrink-0 rounded-xl bg-ink-100 flex items-center justify-center active:bg-ink-200">
                        <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                    </button>
                </div>
                <button @click="copyGroupLink" class="w-full bg-ink-950 text-white text-[13.5px] font-semibold py-3 rounded-xl active:scale-[.98] transition flex items-center justify-center gap-2 mb-4">
                    <i data-lucide="share-2" class="w-3.5 h-3.5"></i>
                    <span>
                        <?php echo qt("Share invite link") ?>
                    </span>
                </button>

                <p class="text-[11px] uppercase tracking-wider text-ink-400 font-mono mb-2"><?php echo qt("Who's in") ?></p>
                <div id="groupOrderParticipants" class="space-y-2 mb-1">
                    <div v-for="items in data?.participants" :key="items" class="flex items-center gap-2.5 bg-white rounded-xl border border-ink-100 px-3.5 py-2.5">
                        <div class="w-8 h-8 rounded-full bg-ember-500 text-white flex items-center justify-center font-mono text-[11px] font-bold shrink-0">
                            {{ items.initials}}
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-[12.5px] font-medium">
                                {{items.name}}
                            </p>
                        </div>
                        <!-- <span class="text-[11px] font-mono text-ink-500">0 items</span> -->
                    </div>                  
                </div>
                <p class="text-[11px] text-ink-400 mt-2 flex items-center gap-1.5">
                    <span class="h-4 w-4 border-2 border-slate-200 border-t-ember-500 rounded-full animate-spin"></span>
                    <span><?php echo qt("Waiting for friends to join they'll see this table's menu the moment they open the link.") ?></span>
                </p>
            </div>
        </template>

    </div>
    <!-- ── Scrollable Body ── -->

</div>