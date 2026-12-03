<main class="co co-auth-page">
    <x-store.header/>
    <div class="co-auth">
        <aside class="co-auth-art" aria-hidden="true">
            <p class="co-eyebrow">{{ $store['name'] }}</p>
            <h2>{{ $screen === 'register' ? tr('Your own corner of the shop.', 'ركنك الخاص في المتجر.') : tr('Step back inside.', 'عُد إلى الداخل.') }}</h2>
            <p>{{ tr('Save your addresses, follow your orders and check out in seconds.', 'احفظ عناوينك، تابع طلباتك وأتمم الشراء في ثوانٍ.') }}</p>
            <img src="/showroom/bag.webp" alt="" width="150" height="218">
            <i class="co-blob a"></i><i class="co-blob b"></i>
        </aside>

        <section class="co-auth-card">
            @if ($screen === 'verify')
                <div x-data="otp">
                    <div class="co-verify-mark"><x-store.icon name="shield" :size="30" :stroke="1.8"/></div>
                    <h1>{{ tr('Enter your code', 'أدخل الرمز') }}</h1>
                    <p class="co-sub">{{ tr('We sent a 4-digit code to', 'أرسلنا رمزاً من 4 أرقام إلى') }} <b dir="ltr">{{ $phone }}</b></p>
                    <form @submit.prevent="digits.join('').length === 4 && submit()">
                        <div class="co-otp" dir="ltr" wire:ignore>
                            @for ($i = 0; $i < 4; $i++)
                                <input data-digit inputmode="numeric" maxlength="4" autocomplete="{{ $i === 0 ? 'one-time-code' : 'off' }}"
                                       aria-label="{{ tr('Digit', 'الرقم') }} {{ $i + 1 }}" @input="put({{ $i }}, $event.target.value)" @keydown="back({{ $i }}, $event)">
                            @endfor
                        </div>
                        @error('code')<p class="co-error" role="alert">{{ $message }}</p>@enderror
                        <p class="co-hint">{{ tr('Test mode: your code is', 'وضع التجربة: رمزك هو') }} <b dir="ltr">1111</b></p>
                        <button type="submit" class="co-cta" :disabled="digits.join('').length < 4" wire:loading.attr="disabled" wire:target="verify">
                            <span wire:loading.remove wire:target="verify">{{ tr('Verify', 'تأكيد') }}</span>
                            <span wire:loading wire:target="verify">{{ tr('Checking…', 'جارٍ التحقق…') }}</span>
                        </button>
                    </form>
                    <p class="co-switch" x-data="{ wait: {{ $resendIn }} }" x-init="setInterval(() => wait > 0 && wait--, 1000)" @code-sent.window="wait = 30">
                        <span x-show="wait > 0">{{ tr('Send a new code in', 'إرسال رمز جديد بعد') }} <b x-text="wait + 's'"></b></span>
                        <button type="button" class="co-linkish" x-show="wait <= 0" x-cloak wire:click="resend" @click="setTimeout(() => wait = {{ 30 }}, 400)">{{ tr('Send a new code', 'أرسل رمزاً جديداً') }}</button>
                        · <a href="/{{ $locale }}/{{ $mode === 'register' ? 'register' : 'login' }}">{{ tr('Change number', 'تغيير الرقم') }}</a>
                    </p>
                </div>
            @else
                @php($register = $screen === 'register')
                <p class="co-eyebrow">{{ $register ? tr('New here', 'جديد هنا') : tr('Welcome back', 'أهلاً بعودتك') }}</p>
                <h1>{{ $register ? tr('Create your account', 'أنشئ حسابك') : tr('Log in', 'تسجيل الدخول') }}</h1>
                <p class="co-sub">{{ $register ? tr('It takes a minute — we’ll text you a code to confirm your number.', 'دقيقة واحدة — سنرسل لك رمزاً لتأكيد رقمك.') : tr('Enter your phone number and we’ll send you a code.', 'أدخل رقم هاتفك وسنرسل لك رمزاً.') }}</p>
                <form class="co-fields" wire:submit="send" novalidate>
                    @if ($register)
                        <label><span>{{ tr('First name', 'الاسم الأول') }}</span><input wire:model="first_name" autocomplete="given-name" @error('first_name') aria-invalid="true" @enderror>@error('first_name')<em>{{ $message }}</em>@enderror</label>
                        <label><span>{{ tr('Last name', 'اسم العائلة') }}</span><input wire:model="last_name" autocomplete="family-name" @error('last_name') aria-invalid="true" @enderror>@error('last_name')<em>{{ $message }}</em>@enderror</label>
                    @endif
                    <label class="is-wide co-phone"><span>{{ tr('Phone number', 'رقم الهاتف') }}</span>
                        <div><x-store.icon name="phone" :size="16"/><input type="tel" inputmode="tel" autocomplete="tel" dir="ltr" placeholder="01xxxxxxxxx" wire:model="phone" @if (! $register) autofocus @endif @error('phone') aria-invalid="true" @enderror></div>
                        @error('phone')<em>{{ $message }}</em>@enderror</label>
                    @if ($register)
                        <label class="is-wide"><span>{{ tr('Email (optional)', 'البريد الإلكتروني (اختياري)') }}</span><input type="email" dir="ltr" autocomplete="email" wire:model="email" @error('email') aria-invalid="true" @enderror>@error('email')<em>{{ $message }}</em>@enderror</label>
                        <label class="co-check is-wide"><input type="checkbox" wire:model="terms"><span>{{ tr('I agree to the store terms and privacy policy', 'أوافق على شروط المتجر وسياسة الخصوصية') }}</span></label>
                        @error('terms')<em class="is-wide co-error-inline">{{ $message }}</em>@enderror
                    @endif
                    <button type="submit" class="co-cta is-wide" wire:loading.attr="disabled" wire:target="send">
                        <span wire:loading.remove wire:target="send">{{ $register ? tr('Create account', 'إنشاء الحساب') : tr('Send code', 'أرسل الرمز') }}</span>
                        <span wire:loading wire:target="send">{{ tr('Sending code…', 'جارٍ الإرسال…') }}</span>
                        <x-store.icon name="arrow-right" :size="17" class="co-flip" wire:loading.remove wire:target="send"/>
                    </button>
                </form>
                <p class="co-switch">
                    @if ($register)
                        {{ tr('Already have an account?', 'لديك حساب بالفعل؟') }} <a href="/{{ $locale }}/login">{{ tr('Log in', 'سجّل الدخول') }}</a>
                    @else
                        {{ tr('New to the shop?', 'جديد على المتجر؟') }} <a href="/{{ $locale }}/register" x-data @click.prevent="location.href = $el.href + ($wire.phone ? '?phone=' + encodeURIComponent($wire.phone) : '')">{{ tr('Create an account', 'أنشئ حساباً') }}</a>
                    @endif
                </p>
            @endif
        </section>
    </div>
</main>
