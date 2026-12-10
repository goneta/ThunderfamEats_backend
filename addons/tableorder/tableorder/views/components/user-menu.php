<div class="flex items-center gap-3 mb-5">
    <div id="profileAvatar" class="w-12 h-12 rounded-full bg-ember-500 text-white flex items-center justify-center font-display text-[16px] font-semibold">
        {{ currentUser?.initials ?? 'G' }}
    </div>
    <div>
        <p id="profileName" class="text-[14.5px] font-semibold">
            {{currentUser?.email_address}}
        </p>
        <p id="profileMeta" class="text-[11.5px] text-ink-400"><?php echo qt("Signed in") ?></p>
    </div>
</div>

<p class="text-[11px] uppercase tracking-wider text-ink-400 font-mono mb-1"><?php echo qt("My Account") ?></p>
<div class="rounded-2xl border border-ink-100 bg-white overflow-hidden mb-4">
    <button @click="userMenu('profile')" class="w-full flex items-center gap-3 px-3.5 py-3 border-b border-ink-100 active:bg-ink-50 hover:text-achuete-600">
        <i data-lucide="user" class="w-4 h-4 text-ink-500"></i>
        <span class="flex-1 text-left text-[13.5px] text-ink-800 hover:text-achuete-600"><?php echo qt("Profile") ?></span>
        <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-ink-300"></i>
    </button>
    <button @click="userMenu('orders')" class="w-full flex items-center gap-3 px-3.5 py-3 border-b border-ink-100 active:bg-ink-50 hover:text-achuete-600">
        <i data-lucide="receipt-text" class="w-4 h-4 text-ink-500"></i>
        <span class="flex-1 text-left text-[13.5px] text-ink-800 hover:text-achuete-600"><?php echo qt("My Orders") ?></span>
        <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-ink-300"></i>
    </button>
    <button v-if="settings?.wallet_enabled" @click="userMenu('wallet')" class="w-full flex items-center gap-3 px-3.5 py-3 border-b border-ink-100 active:bg-ink-50 hover:text-achuete-600">
        <i data-lucide="wallet" class="w-4 h-4 text-ink-500"></i>
        <span class="flex-1 text-left text-[13.5px] text-ink-800 hover:text-achuete-600"><?php echo qt("Wallet") ?></span>
        <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-ink-300"></i>
    </button>
    <button v-if="settings?.points_enabled" @click="userMenu('points')" class="w-full flex items-center gap-3 px-3.5 py-3 border-b border-ink-100 active:bg-ink-50 hover:text-achuete-600">
        <i data-lucide="star" class="w-4 h-4 text-ink-500"></i>
        <span class="flex-1 text-left text-[13.5px] text-ink-800 hover:text-achuete-600"><?php echo qt("Loyalty Points") ?></span>
        <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-ink-300"></i>
    </button>
    <button @click="userMenu('vouchers')" class="w-full flex items-center gap-3 px-3.5 py-3 border-b border-ink-100 active:bg-ink-50 hover:text-achuete-600">
        <i data-lucide="ticket" class="w-4 h-4 text-ink-500"></i>
        <span class="flex-1 text-left text-[13.5px] text-ink-800 hover:text-achuete-600"><?php echo qt("Vouchers / Coupons") ?></span>
        <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-ink-300"></i>
    </button>
    <button @click="userMenu('favorites')" class="w-full flex items-center gap-3 px-3.5 py-3 border-b border-ink-100 active:bg-ink-50 hover:text-achuete-600">
        <i data-lucide="heart" class="w-4 h-4 text-ink-500"></i>
        <span class="flex-1 text-left text-[13.5px] text-ink-800 hover:text-achuete-600"><?php echo qt("Favorites") ?></span>
        <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-ink-300"></i>
    </button>
    <button @click="userMenu('notifications')" class="w-full flex items-center gap-3 px-3.5 py-3 active:bg-ink-50 hover:text-achuete-600">
        <i data-lucide="bell" class="w-4 h-4 text-ink-500"></i>
        <span class="flex-1 text-left text-[13.5px] text-ink-800 hover:text-achuete-600"><?php echo qt("Notifications") ?></span>
        <span id="notifBadge" class="hidden min-w-[18px] h-[18px] px-1 rounded-full bg-ember-500 text-white text-[10px] font-mono font-bold items-center justify-center">0</span>
        <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-ink-300"></i>
    </button>
</div>

<!-- <button @click="logOut" class="w-full border border-ink-200 text-ink-700 text-[13px] font-semibold py-3 rounded-xl active:bg-ink-100">
    Log out
</button> -->
<button @click="logOut" class="w-full flex items-center justify-center gap-2 border border-achuete-400/30 text-achuete-600 text-[13px] font-semibold py-3 rounded-xl active:bg-achuete-400/10">
    <i data-lucide="log-out" class="w-3.5 h-3.5"></i>
    <span><?php echo qt("Log out") ?></span>
</button>