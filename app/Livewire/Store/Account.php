<?php

namespace App\Livewire\Store;

use App\Livewire\Store\Concerns\StorePage;
use App\Models\Order;
use App\Support\Storefront\StoreData;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Shopper account: orders, saved addresses (add / edit / delete / default) and profile. */
class Account extends Component
{
    use StorePage;

    #[Url]
    public string $tab = 'orders';

    /** null, 'new' or the id of the address being edited. */
    public int|string|null $editing = null;

    public string $first_name = '';
    public string $last_name = '';
    public string $email = '';

    public function mount(string $locale): void
    {
        $this->locale = $locale;
        app()->setLocale($locale);
        $customer = $this->shopper();
        if (! $customer) {
            return;
        }
        $this->fill(['first_name' => (string) $customer->first_name, 'last_name' => (string) $customer->last_name, 'email' => (string) $customer->email]);
        if (! in_array($this->tab, ['orders', 'addresses', 'profile'], true) || ! $customer->profile_completed) {
            $this->tab = $customer->profile_completed ? 'orders' : 'profile';
        }
        if ($this->tab === 'addresses' && ! $customer->addresses()->exists()) {
            $this->editing = 'new';
        }
    }

    public function saveProfile(): void
    {
        $customer = $this->shopper();
        if (! $customer) {
            return;
        }
        $data = $this->validate([
            'first_name' => ['required', 'string', 'max:60'],
            'last_name' => ['required', 'string', 'max:60'],
            'email' => ['nullable', 'email', 'max:160', Rule::unique('customers', 'email')->ignore($customer->id)],
        ], [], ['first_name' => tr('first name', 'الاسم الأول'), 'last_name' => tr('last name', 'اسم العائلة')]);
        $customer->fill([...$data, 'email' => $data['email'] ?: null, 'profile_completed' => true])->save();

        // Sent here from checkout to finish the profile? Go back there.
        if (session()->has('url.intended')) {
            $this->redirect(session()->pull('url.intended'));

            return;
        }
        $this->toast(__('Profile saved.'));
    }

    public function edit(int|string|null $id): void
    {
        $this->editing = $id;
    }

    #[On('address-saved')]
    #[On('address-cancel')]
    public function closeEditor(): void
    {
        $this->editing = null;
    }

    public function makeDefault(int $id): void
    {
        $customer = $this->shopper();
        $address = $customer?->addresses()->find($id);
        if (! $address) {
            return;
        }
        DB::transaction(function () use ($customer, $address) {
            $customer->addresses()->update(['is_default' => false]);
            $address->update(['is_default' => true]);
        });
    }

    public function deleteAddress(int $id): void
    {
        $customer = $this->shopper();
        $address = $customer?->addresses()->find($id);
        if (! $address) {
            return;
        }
        $wasDefault = $address->is_default;
        $address->delete();
        if ($wasDefault) {
            $customer->addresses()->latest('id')->first()?->update(['is_default' => true]);
        }
        $this->toast(__('Address removed.'));
    }

    public function logout(): void
    {
        Auth::guard('customer')->logout();
        session()->invalidate();
        session()->regenerateToken();
        $this->redirect("/{$this->locale}");
    }

    public function render()
    {
        $customer = Auth::guard('customer')->user();
        $orders = $customer?->orders()
            ->with(['status.orderStatusType', 'orderItems.product', 'orderItems.productOptionCombination'])
            ->latest('id')->limit(50)->get() ?? collect();

        return view('livewire.store.account', [
            'customer' => $customer,
            'addresses' => $customer ? StoreData::addresses($customer) : [],
            'currency' => store_currency_label(),
            'orders' => $orders->map(fn (Order $order) => [
                'id' => $order->id,
                'invoice' => $order->invoice_number,
                'date' => $order->created_at?->translatedFormat('j M Y'),
                'total' => (float) $order->total,
                'status' => $order->status?->orderStatusType?->name,
                'slug' => $order->status?->orderStatusType?->slug,
                'count' => (int) $order->orderItems->sum('quantity'),
                'images' => $order->orderItems->take(3)->map(fn ($item) => StoreData::item($item->productOptionCombination, $item->product)['image'])->filter()->values()->all(),
            ])->all(),
        ]);
    }
}
