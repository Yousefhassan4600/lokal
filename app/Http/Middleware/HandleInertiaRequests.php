<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'appName' => config('app.name'),
            // Storefront: who is signed in (for the account icon) and one-off messages.
            'auth' => fn () => ['customer' => \App\Support\Storefront\StoreData::customer(
                \Illuminate\Support\Facades\Auth::guard('customer')->user()?->phone_verified ? \Illuminate\Support\Facades\Auth::guard('customer')->user() : null,
            )],
            'flash' => fn () => ['status' => $request->session()->get('status')],
        ];
    }
}
