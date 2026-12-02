<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Storefront pages that need a signed-in customer with a verified phone.
 * `:profile` also requires a completed profile (checkout); the account page itself only needs sign-in.
 */
class EnsureStoreCustomer
{
    public function handle(Request $request, Closure $next, string $need = 'verified'): Response
    {
        $locale = in_array($request->route('locale') ?? $request->input('locale'), ['en', 'ar'], true)
            ? ($request->route('locale') ?? $request->input('locale')) : 'en';
        $customer = Auth::guard('customer')->user();

        if (! $customer || ! $customer->is_active || ! $customer->phone_verified) {
            if ($customer) {
                Auth::guard('customer')->logout();
            }
            if ($request->expectsJson() && ! $request->header('X-Inertia')) {
                abort(401, __('Please log in first.'));
            }

            return redirect()->guest("/{$locale}/login");
        }

        if ($need === 'profile' && ! $customer->profile_completed) {
            if ($request->isMethod('GET')) {
                session()->put('url.intended', $request->fullUrl());
            }

            return redirect("/{$locale}/account?tab=profile")->with('status', __('Please complete your profile first.'));
        }

        return $next($request);
    }
}
