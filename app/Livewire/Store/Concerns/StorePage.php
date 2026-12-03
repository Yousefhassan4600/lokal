<?php

namespace App\Livewire\Store\Concerns;

use App\Models\Customer;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;

/** Language + signed-in shopper helpers shared by the storefront Livewire components. */
trait StorePage
{
    #[Locked]
    public string $locale = 'en';

    public function bootStorePage(): void
    {
        if (in_array($this->locale, ['en', 'ar'], true)) {
            app()->setLocale($this->locale);
        }
    }

    public function hydrateStorePage(): void
    {
        app()->setLocale(in_array($this->locale, ['en', 'ar'], true) ? $this->locale : 'en');
    }

    /** The signed-in, verified shopper; anyone else is sent to the login page. */
    protected function shopper(): ?Customer
    {
        $customer = Auth::guard('customer')->user();
        if (! $customer || ! $customer->is_active || ! $customer->phone_verified) {
            $this->redirect("/{$this->locale}/login");

            return null;
        }

        return $customer;
    }

    protected function toast(string $message): void
    {
        $this->dispatch('toast', message: $message);
    }
}
