<?php

namespace App\Livewire\Store;

use App\Livewire\Store\Concerns\StorePage;
use App\Models\Customer;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Phone + one-time-code sign in: login, register and the 4-digit code screen.
 * The code is always 1111 for now (no SMS provider yet); `sendCode()` is where an SMS would go.
 */
class SignIn extends Component
{
    use StorePage;

    private const CODE = '1111';
    private const RESEND_SECONDS = 30;
    private const MAX_TRIES = 5;

    #[Locked]
    public string $screen = 'login';

    public string $phone = '';
    public string $first_name = '';
    public string $last_name = '';
    public string $email = '';
    public bool $terms = false;
    public int $resendIn = 0;

    public function mount(string $locale, string $screen): void
    {
        $this->locale = $locale;
        $this->screen = $screen;
        app()->setLocale($locale);
        $this->phone = (string) (request()->query('phone') ?? '');
        if ($screen === 'verify') {
            $this->phone = (string) session('otp_phone');
            $this->resendIn = $this->secondsLeft(Customer::where('phone', $this->phone)->value('otp_last_sent_at'));
        }
    }

    public function send(): void
    {
        $this->phone = $this->normalize($this->phone);
        $register = $this->screen === 'register';
        $data = $this->validate([
            'phone' => ['required', 'string', 'regex:/^\+?[0-9]{8,15}$/'],
            'first_name' => [$register ? 'required' : 'nullable', 'string', 'max:60'],
            'last_name' => [$register ? 'required' : 'nullable', 'string', 'max:60'],
            'email' => ['nullable', 'email', 'max:160'],
            'terms' => [$register ? 'accepted' : 'nullable'],
        ], ['phone.regex' => __('Enter a valid phone number.')], [
            'phone' => tr('phone', 'رقم الهاتف'), 'first_name' => tr('first name', 'الاسم الأول'),
            'last_name' => tr('last name', 'اسم العائلة'), 'terms' => tr('terms', 'الشروط'),
        ]);

        $customer = Customer::withTrashed()->where('phone', $data['phone'])->first();
        if ($customer && ($customer->trashed() || ! $customer->is_active)) {
            $this->addError('phone', __('This number can’t sign in. Please contact the store.'));

            return;
        }
        if (! $register && ! $customer?->phone_verified) {
            $this->addError('phone', __('No account uses this number yet — create one.'));

            return;
        }
        if ($register && $customer?->phone_verified && $customer->profile_completed) {
            $this->addError('phone', __('This number already has an account — log in instead.'));

            return;
        }
        if ($register && filled($data['email']) && Customer::withTrashed()->where('email', $data['email'])->whereKeyNot($customer?->id ?? 0)->exists()) {
            $this->addError('email', __('This email is already used by another account.'));

            return;
        }

        $customer ??= new Customer(['phone' => $data['phone'], 'is_active' => true]);
        if ($register) {
            $customer->fill(['first_name' => $data['first_name'], 'last_name' => $data['last_name'], 'email' => $data['email'] ?: $customer->email, 'terms_accepted' => true]);
        }
        $this->sendCode($customer);
        session()->put(['otp_phone' => $customer->phone, 'otp_mode' => $register ? 'register' : 'login']);

        $this->redirect("/{$this->locale}/verify");
    }

    public function resend(): void
    {
        $customer = Customer::where('phone', session('otp_phone'))->first();
        if (! $customer) {
            $this->redirect("/{$this->locale}/login");

            return;
        }
        if ($this->secondsLeft($customer->otp_last_sent_at) > 0) {
            $this->addError('code', __('Please wait a few seconds before asking for a new code.'));

            return;
        }
        $this->sendCode($customer);
        $this->resendIn = self::RESEND_SECONDS;
        $this->resetErrorBag();
        $this->toast(__('We sent you a new code.'));
    }

    /** Called with the 4 digits; false keeps the shopper on the code screen. */
    public function verify(string $code): bool
    {
        $this->resetErrorBag();
        $customer = Customer::where('phone', session('otp_phone'))->first();
        if (! $customer) {
            $this->redirect("/{$this->locale}/login");

            return false;
        }
        if (! preg_match('/^\d{4}$/', $code)) {
            $this->addError('code', __('That code isn’t right.'));

            return false;
        }
        if ($customer->otp_failed_attempts >= self::MAX_TRIES) {
            $this->addError('code', __('Too many wrong tries. Ask for a new code.'));

            return false;
        }
        $expired = ! $customer->otp_expires_at || now()->greaterThan(Carbon::parse($customer->otp_expires_at));
        if ($expired || ! hash_equals((string) $customer->otp_code, $code)) {
            $customer->forceFill(['otp_failed_attempts' => $customer->otp_failed_attempts + 1])->save();
            $this->addError('code', $expired ? __('This code has expired. Ask for a new one.') : __('That code isn’t right.'));

            return false;
        }

        $customer->forceFill([
            'otp_code' => null, 'otp_expires_at' => null, 'otp_failed_attempts' => 0, 'phone_verified' => true,
            'profile_completed' => $customer->profile_completed || filled($customer->first_name),
        ])->save();
        Auth::guard('customer')->login($customer, true);
        session()->regenerate();
        session()->forget(['otp_phone', 'otp_mode']);
        $this->redirectIntended("/{$this->locale}/account");

        return true;
    }

    private function sendCode(Customer $customer): void
    {
        $customer->forceFill([
            'otp_code' => self::CODE, 'otp_expires_at' => now()->addMinutes(10),
            'otp_last_sent_at' => now(), 'otp_failed_attempts' => 0,
        ])->save();
    }

    private function secondsLeft(mixed $sentAt): int
    {
        return $sentAt ? (int) max(0, self::RESEND_SECONDS - now()->diffInSeconds(Carbon::parse($sentAt), true)) : 0;
    }

    private function normalize(?string $phone): string
    {
        $phone = preg_replace('/[^\d+]/', '', strtr((string) $phone, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']));

        return str_starts_with($phone, '+') ? '+'.str_replace('+', '', $phone) : str_replace('+', '', $phone);
    }

    public function render()
    {
        return view('livewire.store.sign-in', [
            'store' => \App\Support\Storefront\StoreData::store(),
            'mode' => session('otp_mode', 'login'),
        ]);
    }
}
