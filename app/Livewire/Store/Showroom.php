<?php

namespace App\Livewire\Store;

use App\Livewire\Store\Concerns\StorePage;
use App\Support\Storefront\Bag;
use App\Support\Storefront\Catalog;
use App\Support\Storefront\StoreData;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Renderless;
use Livewire\Component;

/**
 * The 3D shop. The page itself (street, 3D hall, product card) runs in the browser with Alpine;
 * the only server call is "add to bag", which never re-renders the page.
 */
class Showroom extends Component
{
    use StorePage;

    public function mount(string $locale): void
    {
        $this->locale = $locale;
        app()->setLocale($locale);
    }

    /** @return array{ok: bool, count: int, message: string} */
    #[Renderless]
    public function add(int $combination): array
    {
        try {
            $count = Bag::add($combination);

            return ['ok' => true, 'count' => $count, 'message' => tr('Added to bag', 'أُضيف إلى الحقيبة')];
        } catch (ValidationException $e) {
            return ['ok' => false, 'count' => Bag::count(), 'message' => collect($e->errors())->flatten()->first() ?? tr('Could not add it to the bag.', 'تعذّرت الإضافة إلى الحقيبة.')];
        }
    }

    public function render()
    {
        return view('livewire.store.showroom', [
            'boot' => [
                'locale' => $this->locale,
                'currency' => store_currency_label(),
                'categories' => Catalog::categories(),
                'store' => StoreData::store(),
                'count' => Bag::count(),
                'checkout' => "/{$this->locale}/checkout",
            ],
        ]);
    }
}
