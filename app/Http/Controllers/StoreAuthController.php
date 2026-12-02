<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Support\Storefront\StoreData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Phone + one-time-code sign in for shoppers. The code is always 1111 for now
 * (no SMS provider yet); swap `sendCode()` for a real SMS call later.
 */
class StoreAuthController extends Controller
{
    private const CODE = '1111';
    private const RESEND_SECONDS = 30;
    private const MAX_TRIES = 5;

    /** Login, register and code screens. */
    public function page(Request $request, string $locale, string $screen): Response|RedirectResponse
    {
        app()->setLocale($locale);
        $customer = Auth::guard('customer')->user();
        if ($customer && $customer->phone_verified) {
            return redirect()->intended("/{$locale}/account");
        }
        $phone = $request->session()->get('otp_phone');
        if ($screen === 'verify' && ! $phone) {
            return redirect("/{$locale}/login");
        }
        $sentAt = $phone ? Customer::where('phone', $phone)->value('otp_last_sent_at') : null;

        return Inertia::render('Auth', [
            'locale' => $locale,
            'screen' => $screen,
            'store' => StoreData::store(),
            'phone' => $phone,
            'mode' => $request->session()->get('otp_mode', 'login'),
            'resendIn' => $sentAt ? (int) max(0, self::RESEND_SECONDS - now()->diffInSeconds(Carbon::parse($sentAt), true)) : 0,
            'prefill' => $request->only('phone'),
        ]);
    }

    public function send(Request $request): RedirectResponse
    {
        $locale = $this->locale($request);
        $request->merge(['phone' => $this->normalize($request->input('phone'))]);
        $register = $request->input('mode') === 'register';
        $data = $request->validate([
            'phone' => ['required', 'string', 'regex:/^\+?[0-9]{8,15}$/'],
            'first_name' => [$register ? 'required' : 'nullable', 'string', 'max:60'],
            'last_name' => [$register ? 'required' : 'nullable', 'string', 'max:60'],
            'email' => ['nullable', 'email', 'max:160'],
            'terms' => [$register ? 'accepted' : 'nullable'],
        ], ['phone.regex' => __('Enter a valid phone number.')]);

        $customer = Customer::withTrashed()->where('phone', $data['phone'])->first();
        if ($customer && ($customer->trashed() || ! $customer->is_active)) {
            return back()->withErrors(['phone' => __('This number can’t sign in. Please contact the store.')]);
        }
        if (! $register && ! $customer?->phone_verified) {
            return back()->withErrors(['phone' => __('No account uses this number yet — create one.')]);
        }
        if ($register && $customer?->phone_verified && $customer->profile_completed) {
            return back()->withErrors(['phone' => __('This number already has an account — log in instead.')]);
        }
        if ($register && filled($data['email'] ?? null)
            && Customer::withTrashed()->where('email', $data['email'])->whereKeyNot($customer?->id ?? 0)->exists()) {
            return back()->withErrors(['email' => __('This email is already used by another account.')]);
        }

        $customer ??= new Customer(['phone' => $data['phone'], 'is_active' => true]);
        if ($register) {
            $customer->fill([
                'first_name' => $data['first_name'], 'last_name' => $data['last_name'],
                'email' => $data['email'] ?? $customer->email, 'terms_accepted' => true,
            ]);
        }
        $this->sendCode($customer);
        $request->session()->put(['otp_phone' => $customer->phone, 'otp_mode' => $register ? 'register' : 'login']);

        return redirect("/{$locale}/verify");
    }

    public function resend(Request $request): RedirectResponse
    {
        $customer = Customer::where('phone', $request->session()->get('otp_phone'))->first();
        if (! $customer) {
            return redirect('/'.$this->locale($request).'/login');
        }
        if ($customer->otp_last_sent_at && now()->diffInSeconds(Carbon::parse($customer->otp_last_sent_at), true) < self::RESEND_SECONDS) {
            return back()->withErrors(['code' => __('Please wait a few seconds before asking for a new code.')]);
        }
        $this->sendCode($customer);

        return back()->with('status', __('We sent you a new code.'));
    }

    public function verify(Request $request): RedirectResponse
    {
        $locale = $this->locale($request);
        $data = $request->validate(['code' => ['required', 'digits:4']]);
        $customer = Customer::where('phone', $request->session()->get('otp_phone'))->first();
        if (! $customer) {
            return redirect("/{$locale}/login");
        }
        if ($customer->otp_failed_attempts >= self::MAX_TRIES) {
            return back()->withErrors(['code' => __('Too many wrong tries. Ask for a new code.')]);
        }
        $expired = ! $customer->otp_expires_at || now()->greaterThan(Carbon::parse($customer->otp_expires_at));
        if ($expired || ! hash_equals((string) $customer->otp_code, $data['code'])) {
            $customer->forceFill(['otp_failed_attempts' => $customer->otp_failed_attempts + 1])->save();

            return back()->withErrors(['code' => $expired ? __('This code has expired. Ask for a new one.') : __('That code isn’t right.')]);
        }

        $customer->forceFill([
            'otp_code' => null, 'otp_expires_at' => null, 'otp_failed_attempts' => 0,
            'phone_verified' => true,
            'profile_completed' => $customer->profile_completed || filled($customer->first_name),
        ])->save();
        Auth::guard('customer')->login($customer, true);
        $request->session()->regenerate();
        $request->session()->forget(['otp_phone', 'otp_mode']);

        return redirect()->intended("/{$locale}/account");
    }

    public function logout(Request $request): RedirectResponse
    {
        $locale = $this->locale($request);
        Auth::guard('customer')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect("/{$locale}");
    }

    /** For now every code is 1111; this is where an SMS would be sent. */
    private function sendCode(Customer $customer): void
    {
        $customer->forceFill([
            'otp_code' => self::CODE,
            'otp_expires_at' => now()->addMinutes(10),
            'otp_last_sent_at' => now(),
            'otp_failed_attempts' => 0,
        ])->save();
    }

    private function normalize(?string $phone): string
    {
        $phone = preg_replace('/[^\d+]/', '', strtr((string) $phone, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']));

        return str_starts_with($phone, '+') ? '+'.str_replace('+', '', $phone) : str_replace('+', '', $phone);
    }

    private function locale(Request $request): string
    {
        $locale = in_array($request->input('locale'), ['en', 'ar'], true) ? $request->input('locale') : 'en';
        app()->setLocale($locale);

        return $locale;
    }
}
