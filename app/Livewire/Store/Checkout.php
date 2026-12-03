<?php

namespace App\Livewire\Store;

use App\Livewire\Store\Concerns\StorePage;
use App\Support\Storefront\Bag;
use App\Support\Storefront\StoreData;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Component;

/** Light checkout: bag lines, coupon, saved address picker, payment and "Place order". */
class Checkout extends Component
{
    use StorePage;

    public ?int $addressId = null;
    public ?int $paymentId = null;
    public string $notes = '';
    public string $coupon = '';
    public bool $adding = false;
    /** @var array{invoice: string, total: float, id: int}|null */
    public ?array $done = null;

    public function mount(string $locale): void
    {
        $this->locale = $locale;
        app()->setLocale($locale);
        $customer = $this->shopper();
        $addresses = $customer ? StoreData::addresses($customer) : [];
        $this->addressId = collect($addresses)->firstWhere('is_default', true)['id'] ?? ($addresses[0]['id'] ?? null);
        $this->adding = ! $addresses;
        $this->paymentId = Bag::payments()[0]['id'] ?? null;
    }

    public function setQuantity(int $item, int $quantity): void
    {
        $this->attempt(fn () => Bag::setQuantity($item, $quantity));
    }

    public function applyCoupon(): void
    {
        if (trim($this->coupon) === '') {
            return;
        }
        if ($this->attempt(fn () => Bag::applyCoupon($this->coupon))) {
            $this->coupon = '';
        }
    }

    public function removeCoupon(): void
    {
        $this->attempt(fn () => Bag::applyCoupon(null));
    }

    #[On('address-saved')]
    public function addressSaved(int $id): void
    {
        $this->addressId = $id;
        $this->adding = false;
        $this->resetErrorBag('addressId');
    }

    #[On('address-cancel')]
    public function addressCancel(): void
    {
        $this->adding = false;
    }

    public function placeOrder(): void
    {
        $customer = $this->shopper();
        if (! $customer) {
            return;
        }
        if (! $customer->profile_completed) {
            $this->redirect("/{$this->locale}/account?tab=profile");

            return;
        }
        $this->attempt(function () use ($customer) {
            $order = Bag::place($customer, $this->addressId, $this->paymentId, $this->notes);
            $this->done = ['invoice' => $order->invoice_number, 'total' => (float) $order->total, 'id' => $order->id];
        });
    }

    /** Run a bag change; turn its problem into a message on the page instead of an error screen. */
    private function attempt(callable $action): bool
    {
        $this->resetErrorBag();
        try {
            $action();

            return true;
        } catch (ValidationException $e) {
            foreach ($e->errors() as $key => $messages) {
                $this->addError($key, $messages[0]);
            }

            return false;
        }
    }

    public function render()
    {
        $customer = auth('customer')->user();
        $payments = Bag::payments();

        return view('livewire.store.checkout', [
            'cart' => Bag::summary(),
            'customer' => $customer,
            'addresses' => $customer ? StoreData::addresses($customer) : [],
            'payments' => $payments,
            'fee' => (float) (collect($payments)->firstWhere('id', $this->paymentId)['fee'] ?? 0),
            'chosen' => collect($payments)->firstWhere('id', $this->paymentId),
            'currency' => store_currency_label(),
        ]);
    }
}
