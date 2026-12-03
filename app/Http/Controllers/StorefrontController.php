<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Storefront pages: each is a Blade shell around one Livewire component (no JSON endpoints). */
class StorefrontController extends Controller
{
    public function shop(string $locale): View
    {
        return $this->page($locale, 'store.showroom', null, 'is-shop');
    }

    public function checkout(string $locale): View
    {
        return $this->page($locale, 'store.checkout', ['Checkout', 'إتمام الطلب']);
    }

    public function signIn(Request $request, string $locale, string $screen): View|RedirectResponse
    {
        $customer = auth('customer')->user();
        if ($customer?->phone_verified) {
            return redirect()->intended("/{$locale}/account");
        }
        if ($screen === 'verify' && ! $request->session()->has('otp_phone')) {
            return redirect("/{$locale}/login");
        }
        $title = ['login' => ['Log in', 'تسجيل الدخول'], 'register' => ['Create account', 'إنشاء حساب'], 'verify' => ['Verify your number', 'تأكيد رقمك']][$screen];

        return $this->page($locale, 'store.sign-in', $title, '', ['screen' => $screen]);
    }

    public function account(string $locale): View
    {
        return $this->page($locale, 'store.account', ['My account', 'حسابي']);
    }

    public function order(string $locale, int $order): View
    {
        abort_unless(auth('customer')->user()?->orders()->whereKey($order)->exists(), 404);

        return $this->page($locale, 'store.order-details', ['Order', 'طلب'], '', ['orderId' => $order]);
    }

    /** @param  array{0: string, 1: string}|null  $title  English and Arabic */
    private function page(string $locale, string $component, ?array $title, string $bodyClass = '', array $params = []): View
    {
        app()->setLocale($locale);

        return view('store.page', [
            // Not "$component": Blade uses that variable name itself inside <x-…> components.
            'pageComponent' => $component,
            'params' => ['locale' => $locale, ...$params],
            'title' => $title ? tr(...$title) : null,
            'bodyClass' => $bodyClass,
        ]);
    }
}
