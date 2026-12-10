<!-- guest / signed-out state -->
<div class="flex items-center gap-4 mb-4">
    <!-- Left: Icon / Image -->
    <div class="w-12 h-12 rounded-2xl bg-ember-50 text-ember-600 flex items-center justify-center shrink-0">
        <i data-lucide="circle-user" class="w-5 h-5"></i>
    </div>

    <!-- Right: Text Content -->
    <div>
        <h3 id="loginHeading" class="font-display text-[18px] font-semibold mb-0.5"><?php echo qt("Welcome back") ?></h3>
        <p id="loginSub" class="text-[12.5px] text-ink-400"><?php echo qt("Log in to see your order history and saved favorites.") ?></p>
    </div>
</div>

<!-- Log In / Sign Up tabs -->
<div class="flex bg-ink-100 rounded-xl p-1 mb-4">
    <button @click="tab='login'" class="flex-1 text-[12.5px] font-semibold py-2 rounded-lg transition"
        :class="{
      'bg-white text-ink-950 shadow-card' : this.tab=='login'
    }">
        <?php echo qt("Log in") ?>
    </button>
    <button @click="tab='signup'" class="flex-1 text-[12.5px] font-semibold py-2 rounded-lg transition"
        :class="{
      'bg-white text-ink-950 shadow-card' : this.tab=='signup'
    }">
        <?php echo qt("Sign up") ?>
    </button>
</div>

<!-- Social login -->
<div v-if="settings?.has_social_login" class="flex items-center justify-center gap-2.5 mb-4 w-full">

    <google-auth
        v-if="settings?.social_google_enabled"
        :settings="settings"
        :customer_token="customer_token"
        name="<?php echo qt("Google") ?>"
        processing="<?php echo qt("Processing") ?>"
        @show-toast="showToast"
        @after-login="afterLogin"
        @close="close"></google-auth>

    <facebook-auth
        v-if="settings?.social_fb_enabled"
        :settings="settings"
        :customer_token="customer_token"
        name="<?php echo qt("Facebook") ?>"
        processing="<?php echo qt("Processing") ?>"
        @show-toast="showToast"
        @after-login="afterLogin"
        @close="close"></facebook-auth>


    <apple-auth
        v-if="settings?.social_apple_enabled"
        :settings="settings"
        :customer_token="customer_token"
        name="<?php echo qt("Apple") ?>"
        processing="<?php echo qt("Processing") ?>"
        @show-toast="showToast"
        @after-login="afterLogin"
        @close="close"></apple-auth>

</div>

<div class="flex items-center gap-2.5 mb-4">
    <span class="flex-1 h-px bg-ink-200"></span>
    <span class="text-[10.5px] text-ink-400 font-mono"><?php echo qt("or continue with email") ?></span>
    <span class="flex-1 h-px bg-ink-200"></span>
</div>

<!-- Log in fields (existing user) -->
<!-- <div v-show="tab=='login'" id="loginFieldsLogin"> -->
<form @submit.prevent="Login" v-show="tab=='login'">

    <label class="text-[11px] uppercase tracking-wider text-ink-400 font-mono"><?php echo qt("Email or mobile") ?></label>
    <input
        v-model="username"
        @input="errors.username = ''"
        type="text"
        placeholder="<?php echo qt("eg. juan@email.com") ?>"
        :class="['w-full mt-1 rounded-xl border bg-white px-3.5 py-2.5 text-[13px] outline-none transition-colors', errors.username ? 'border-red-500 focus:border-red-500' : 'border-ink-200 focus:border-ember-500']" />
    <p v-if="errors.username" class="text-[11px] text-red-500 mt-1 mb-2">{{ errors.username }}</p>
    <div v-else class="mb-3"></div>

    <label class="text-[11px] uppercase tracking-wider text-ink-400 font-mono">
        <?php echo qt("Password") ?>
    </label>
    <input
        v-model="password"
        @input="errors.password = ''"
        type="password"
        placeholder="<?php echo qt("Password") ?>"
        :class="['w-full mt-1 rounded-xl border bg-white px-3.5 py-2.5 text-[13px] outline-none transition-colors', errors.password ? 'border-red-500 focus:border-red-500' : 'border-ink-200 focus:border-ember-500']" />
    <p v-if="errors.password" class="text-[11px] text-red-500 mt-1 mb-1">{{ errors.password }}</p>
    <div v-else class="mb-1.5"></div>

    <button type="button" class="text-[11.5px] text-ember-600 font-medium mb-4"><?php echo qt("Forgot password?") ?></button>

    <button type="submit" class="w-full bg-ink-950 text-white text-[13.5px] font-semibold py-3 rounded-xl active:scale-[.98] transition mb-2 flex items-center justify-center gap-2 transition-all">
        <div v-if="loadingLogin" class="h-5 w-5 border-2 border-white/30 border-t-white rounded-full animate-spin"></div>
        <span>{{ loadingLogin ? '<?php echo qt("Processing") ?>...' : '<?php echo qt("Log in") ?>' }}</span>
    </button>

</form>

<!-- Sign up fields (new user) -->
<form @submit.prevent="Signup" v-show="tab=='signup'" class="space-y-2">

    <div class="grid grid-cols-2 gap-3">
        <div>
            <label class="text-[11px] uppercase tracking-wider text-ink-400 font-mono"><?php echo qt("First name") ?> <span class="text-red-300">*</span></label>
            <input v-model="forms.first_name" type="text" placeholder="<?php echo qt("John") ?>" class="w-full mt-1 rounded-xl border border-ink-200 bg-white px-3.5 py-2.5 text-[13px] outline-none focus:border-ember-500" />
            <p v-if="errors.first_name" class="mt-1 text-[11px] text-red-500">
                {{ errors.first_name }}
            </p>
        </div>
        <div>
            <label class="text-[11px] uppercase tracking-wider text-ink-400 font-mono"><?php echo qt("Last name") ?> <span class="text-red-300">*</span></label>
            <input v-model="forms.last_name" type="text" placeholder="<?php echo qt("Doe") ?>" class="w-full mt-1 rounded-xl border border-ink-200 bg-white px-3.5 py-2.5 text-[13px] outline-none focus:border-ember-500" />
            <p v-if="errors.last_name" class="mt-1 text-[11px] text-red-500">
                {{ errors.last_name }}
            </p>
        </div>
    </div>

    <div>
        <label class="text-[11px] uppercase tracking-wider text-ink-400 font-mono"><?php echo qt("Email") ?> <span class="text-red-300">*</span></label>
        <input v-model="forms.email" type="text" placeholder="<?php echo qt("Johndoe@gmail.com") ?>" class="w-full mt-1 rounded-xl border border-ink-200 bg-white px-3.5 py-2.5 text-[13px] outline-none focus:border-ember-500" />
        <p v-if="errors.email" class="mt-1 text-[11px] text-red-500">
            {{ errors.email }}
        </p>
    </div>

    <div class="grid grid-cols-2 gap-3 mb-3">
        <div>
            <label class="text-[11px] uppercase tracking-wider text-ink-400 font-mono"><?php echo qt("Password") ?> <span class="text-red-300">*</span></label>
            <input v-model="forms.password" type="password" class="w-full mt-1 rounded-xl border border-ink-200 bg-white px-3.5 py-2.5 text-[13px] outline-none focus:border-ember-500" />
            <p v-if="errors.password" class="mt-1 text-[11px] text-red-500">
                {{ errors.password }}
            </p>
        </div>
        <div>
            <label class="text-[11px] uppercase tracking-wider text-ink-400 font-mono"><?php echo qt("Confirm Password") ?> <span class="text-red-300">*</span></label>
            <input v-model="forms.cpassword" type="password" class="w-full mt-1 rounded-xl border border-ink-200 bg-white px-3.5 py-2.5 text-[13px] outline-none focus:border-ember-500" />
            <p v-if="errors.cpassword" class="mt-1 text-[11px] text-red-500">
                {{ errors.cpassword }}
            </p>
        </div>
    </div>

    <button type="submit" class="w-full bg-ink-950 text-white text-[13.5px] font-semibold py-3 rounded-xl active:scale-[.98] transition mb-2 flex items-center justify-center gap-2 transition-all">
        <div v-if="loadingSignup" class="h-5 w-5 border-2 border-white/30 border-t-white rounded-full animate-spin"></div>
        <span>{{ loadingSignup ? '<?php echo qt("Processing") ?>...' : '<?php echo qt("Create account") ?>' }}</span>
    </button>
    </div>
</form>

<button @click="$emit('close')" type="button" class="w-full text-ink-500 text-[12.5px] font-medium py-2">
    <?php echo qt("Continue as guest") ?>
</button>
</div>