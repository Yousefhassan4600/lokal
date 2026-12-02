<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductOptionCombination;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Storefront (guest) cart: one cart per browser session, keyed by a token kept in the session.
 */
class CartController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return response()->json($this->summary($this->cart($request, false)));
    }

    /** Add one size/colour combination to the bag (or raise its quantity), within stock and order limits. */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'combination_id' => ['required', 'integer'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        $combination = ProductOptionCombination::with('product')->findOrFail($data['combination_id']);
        $product = $combination->product;
        abort_unless($product && $product->canBePurchased($combination), 422, __('This option is not available right now.'));

        return DB::transaction(function () use ($request, $combination, $product, $data) {
            $cart = $this->cart($request, true);
            $item = $cart->items()->where('product_option_combination_id', $combination->id)->first();
            $quantity = (int) ($item?->quantity ?? 0) + (int) ($data['quantity'] ?? 1);

            $stock = $product->availableQuantity($combination);
            abort_if($stock !== null && $quantity > $stock, 422, __('Not enough stock for this size.'));
            $max = $combination->max_num_in_order ?: $product->max_num_in_order;
            abort_if($max && $quantity > $max, 422, __('You can add up to :max of this item.', ['max' => $max]));

            $price = (float) ($combination->price ?? $product->price);
            $effective = (float) ($combination->price_after_discount ?: $price);
            $values = [
                'product_id' => $product->id,
                'quantity' => $quantity,
                'price' => $price,
                'price_after_discount' => $effective,
                'total' => $effective * $quantity,
            ];
            $item
                ? $item->update($values)
                : $cart->items()->create($values + ['product_option_combination_id' => $combination->id]);

            $cart->recalculateTotals();

            return response()->json($this->summary(Cart::find($cart->id)));
        });
    }

    /** Number of pieces in this visitor's bag (for the storefront page props). */
    public static function countFor(Request $request): int
    {
        $token = $request->session()->get('cart_token');

        return $token
            ? (int) CartItem::whereHas('cart', fn ($query) => $query->where('session_id', $token)->whereNull('customer_id'))->sum('quantity')
            : 0;
    }

    private function cart(Request $request, bool $create): ?Cart
    {
        $token = $request->session()->get('cart_token');
        if (! $token && ! $create) {
            return null;
        }
        if (! $token) {
            $token = (string) Str::uuid();
            $request->session()->put('cart_token', $token);
        }

        return $create
            ? Cart::firstOrCreate(['session_id' => $token, 'customer_id' => null])
            : Cart::where('session_id', $token)->whereNull('customer_id')->first();
    }

    private function summary(?Cart $cart): array
    {
        return [
            'count' => $cart ? (int) $cart->items()->sum('quantity') : 0,
            'total' => (float) ($cart?->total ?? 0),
        ];
    }
}
