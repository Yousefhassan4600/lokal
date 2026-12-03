@php($price = fn ($value) => new \Illuminate\Support\HtmlString(store_money($value).' <small>'.e($currency).'</small>'))
<main class="co">
    <x-store.header :secure="true"/>

    @if ($done)
        <section class="co-done">
            <div class="co-done-mark"><x-store.icon name="check" :size="38" :stroke="2.4"/></div>
            <p class="co-eyebrow">{{ tr('Order confirmed', 'تم تأكيد الطلب') }}</p>
            <h1>{{ tr('Thank you!', 'شكراً لك!') }}</h1>
            <p>{{ tr('We received your order and will call you to confirm delivery.', 'استلمنا طلبك وسنتصل بك لتأكيد التوصيل.') }}</p>
            <dl>
                <div><dt>{{ tr('Order number', 'رقم الطلب') }}</dt><dd>{{ $done['invoice'] }}</dd></div>
                <div><dt>{{ tr('Total', 'الإجمالي') }}</dt><dd>{{ $price($done['total']) }}</dd></div>
            </dl>
            <div class="co-done-actions">
                <a href="/{{ $locale }}/account/orders/{{ $done['id'] }}" class="co-cta">{{ tr('View order', 'عرض الطلب') }}</a>
                <a href="/{{ $locale }}?in" class="co-ghost">{{ tr('Continue shopping', 'متابعة التسوق') }}</a>
            </div>
        </section>
    @elseif (! $cart['items'])
        <section class="co-done co-empty">
            <img src="/showroom/bag.webp" alt="" width="96" height="140">
            <h1>{{ tr('Your bag is empty', 'حقيبتك فارغة') }}</h1>
            <p>{{ tr('Walk back into the shop and pick something you love.', 'عد إلى المتجر واختر ما يعجبك.') }}</p>
            <a href="/{{ $locale }}?in" class="co-cta">{{ tr('Back to shop', 'العودة للمتجر') }}</a>
        </section>
    @else
        <div class="co-title">
            <p class="co-eyebrow">{{ tr('Checkout', 'إتمام الطلب') }}</p>
            <h1>{{ tr('Your bag', 'حقيبتك') }} <span>{{ $cart['count'] }}</span></h1>
        </div>
        <div class="co-grid">
            <div class="co-main">
                <section class="co-card">
                    <h2><i>01</i>{{ tr('Items', 'المنتجات') }}</h2>
                    <ul class="co-items">
                        @foreach ($cart['items'] as $item)
                            <li wire:key="item-{{ $item['id'] }}" wire:loading.class="is-busy" wire:target="setQuantity">
                                <div class="co-thumb">@if ($item['image'])<img src="{{ $item['image'] }}" alt="" loading="lazy" decoding="async">@endif</div>
                                <div class="co-info">
                                    <strong>{{ $item['name'] }}</strong>
                                    <span class="co-meta">
                                        @if ($item['color'])<span><i style="background: {{ $item['color']['hex'] }}"></i>{{ $item['color']['name'] }}</span>@endif
                                        @if ($item['size'])<span class="co-size">{{ $item['size'] }}</span>@endif
                                    </span>
                                    <span class="co-unit">{{ $price($item['price']) }}@if ($item['was'])<s>{{ store_money($item['was']) }}</s>@endif</span>
                                </div>
                                <div class="co-qty" aria-label="{{ tr('Quantity', 'الكمية') }}">
                                    <button type="button" wire:click="setQuantity({{ $item['id'] }}, {{ $item['quantity'] - 1 }})" aria-label="{{ tr('Less', 'أقل') }}">
                                        <x-store.icon :name="$item['quantity'] > 1 ? 'minus' : 'trash'" :size="14"/>
                                    </button>
                                    <output>{{ $item['quantity'] }}</output>
                                    <button type="button" wire:click="setQuantity({{ $item['id'] }}, {{ $item['quantity'] + 1 }})" @disabled($item['quantity'] >= $item['max']) aria-label="{{ tr('More', 'أكثر') }}"><x-store.icon name="plus" :size="14"/></button>
                                </div>
                                <b class="co-line">{{ $price($item['total']) }}</b>
                            </li>
                        @endforeach
                    </ul>
                </section>

                <section class="co-card">
                    <h2><i>02</i>{{ tr('Deliver to', 'التوصيل إلى') }}<span class="co-h2-note">{{ $customer?->full_name }} · <bdi dir="ltr">{{ $customer?->phone }}</bdi></span></h2>
                    @if ($addresses)
                        <div class="co-pick" role="radiogroup" aria-label="{{ tr('Delivery address', 'عنوان التوصيل') }}">
                            @foreach ($addresses as $a)
                                <label wire:key="addr-{{ $a['id'] }}" @class(['is-on' => $a['id'] === $addressId])>
                                    <input type="radio" name="address" value="{{ $a['id'] }}" wire:model.live="addressId">
                                    <span class="co-dot"></span>
                                    <span class="co-pick-body">
                                        <b><x-store.icon name="pin" :size="14"/>{{ $a['place'] }}@if ($a['is_default'])<i class="co-tag is-gold"><x-store.icon name="star" :size="11"/>{{ tr('Default', 'افتراضي') }}</i>@endif</b>
                                        <span>{{ $a['line'] }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    @endif
                    @error('addressId')<p class="co-error" role="alert">{{ $message }}</p>@enderror
                    @if ($adding)
                        <div class="co-add-panel">
                            <livewire:store.address-form :locale="$locale" :compact="true" :cancellable="(bool) $addresses" wire:key="new-address"/>
                        </div>
                    @else
                        <button type="button" class="co-add-line" wire:click="$set('adding', true)"><x-store.icon name="plus" :size="16"/>{{ tr('Add a new address', 'أضف عنواناً جديداً') }}</button>
                    @endif
                    <label class="co-notes"><span>{{ tr('Notes for the courier (optional)', 'ملاحظات للمندوب (اختياري)') }}</span>
                        <textarea rows="2" wire:model.blur="notes"></textarea></label>
                </section>

                <section class="co-card">
                    <h2><i>03</i>{{ tr('Payment', 'الدفع') }}</h2>
                    <div class="co-pay" role="radiogroup">
                        @foreach ($payments as $p)
                            <label wire:key="pay-{{ $p['id'] }}" @class(['is-on' => $p['id'] === $paymentId])>
                                <input type="radio" name="payment" value="{{ $p['id'] }}" wire:model.live="paymentId">
                                <span class="co-dot"></span>
                                <span>{{ $p['name'] }}@if ($p['fee'] > 0)<small>+ {{ store_money($p['fee']) }} {{ $currency }}</small>@endif</span>
                            </label>
                        @endforeach
                    </div>
                    @if ($chosen && $chosen['details'])<p class="co-note">{{ tr('Transfer to', 'حوّل إلى') }}: <b dir="ltr">{{ implode(' · ', $chosen['details']) }}</b></p>@endif
                </section>
            </div>

            <aside class="co-summary">
                <h2>{{ tr('Summary', 'الملخص') }}</h2>
                <dl>
                    <div><dt>{{ tr('Subtotal', 'المجموع الفرعي') }}</dt><dd>{{ $price($cart['subtotal']) }}</dd></div>
                    @if ($cart['discount'] > 0)
                        <div class="is-save"><dt>{{ tr('Coupon', 'الكوبون') }} · {{ $cart['coupon'] }}<button type="button" wire:click="removeCoupon">{{ tr('Remove', 'إزالة') }}</button></dt><dd>− {{ $price($cart['discount']) }}</dd></div>
                    @endif
                    <div><dt>{{ tr('Delivery', 'التوصيل') }}</dt><dd>{{ $cart['delivery'] > 0 ? $price($cart['delivery']) : tr('Free', 'مجاني') }}</dd></div>
                    @if ($fee > 0)<div><dt>{{ tr('Payment fee', 'رسوم الدفع') }}</dt><dd>{{ $price($fee) }}</dd></div>@endif
                    <div class="co-total"><dt>{{ tr('Total', 'الإجمالي') }}</dt><dd>{{ $price($cart['total'] + $fee) }}</dd></div>
                </dl>
                @if ($cart['tax'] > 0)<p class="co-tax">{{ tr('Includes VAT', 'شامل ضريبة القيمة المضافة') }} {{ store_money($cart['tax']) }} {{ $currency }}</p>@endif
                @if (! $cart['coupon'])
                    <form class="co-coupon" wire:submit="applyCoupon">
                        <x-store.icon name="tag" :size="15"/>
                        <input wire:model="coupon" placeholder="{{ tr('Coupon code', 'كود الخصم') }}" dir="ltr">
                        <button type="submit" wire:loading.attr="disabled" wire:target="applyCoupon">{{ tr('Apply', 'تطبيق') }}</button>
                    </form>
                @endif
                @error('bag')<p class="co-error" role="alert">{{ $message }}</p>@enderror
                <button type="button" class="co-cta" wire:click="placeOrder" wire:loading.attr="disabled" wire:target="placeOrder">
                    <span wire:loading.remove wire:target="placeOrder">{{ tr('Place order', 'تأكيد الطلب') }} · {{ $price($cart['total'] + $fee) }}</span>
                    <span wire:loading wire:target="placeOrder">{{ tr('Placing order…', 'جارٍ تنفيذ الطلب…') }}</span>
                </button>
            </aside>
        </div>
    @endif
</main>
