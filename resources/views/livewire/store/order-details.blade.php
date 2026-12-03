@php($price = fn ($value) => new \Illuminate\Support\HtmlString(store_money($value).' <small>'.e($currency).'</small>'))
<main class="co">
    <x-store.header :back-href="'/'.$locale.'/account?tab=orders'" :back-label="tr('My orders', 'طلباتي')"/>
    <div class="co-title co-account-title">
        <div>
            <p class="co-eyebrow">{{ tr('Order', 'طلب') }} · {{ $order['date'] }}</p>
            <h1 class="co-invoice" dir="ltr">{{ $order['invoice'] }}</h1>
        </div>
        @if ($order['status'])<span class="co-pill is-big is-{{ $order['slug'] ?? 'open' }}">{{ $order['status'] }}</span>@endif
    </div>
    <div class="co-grid">
        <div class="co-main">
            @if ($order['history'])
                <section class="co-card">
                    <h2>{{ tr('Progress', 'مراحل الطلب') }}</h2>
                    <ol class="co-timeline">
                        @foreach ($order['history'] as $h)
                            <li @class(['is-now' => $loop->last])><b>{{ $h['name'] }}</b><span>{{ $h['at'] }}</span></li>
                        @endforeach
                    </ol>
                </section>
            @endif
            <section class="co-card">
                <h2>{{ tr('Items', 'المنتجات') }}</h2>
                <ul class="co-items">
                    @foreach ($order['items'] as $item)
                        <li>
                            <div class="co-thumb">@if ($item['image'])<img src="{{ $item['image'] }}" alt="" loading="lazy" decoding="async">@endif</div>
                            <div class="co-info">
                                <strong>{{ $item['name'] }}</strong>
                                <span class="co-meta">
                                    @if ($item['color'])<span><i style="background: {{ $item['color']['hex'] }}"></i>{{ $item['color']['name'] }}</span>@endif
                                    @if ($item['size'])<span class="co-size">{{ $item['size'] }}</span>@endif
                                </span>
                                <span class="co-unit">{{ $price($item['price']) }} × {{ $item['quantity'] }}</span>
                            </div>
                            <span></span>
                            <b class="co-line">{{ $price($item['total']) }}</b>
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>
        <aside class="co-summary">
            <h2>{{ tr('Summary', 'الملخص') }}</h2>
            <dl>
                <div><dt>{{ tr('Subtotal', 'المجموع الفرعي') }}</dt><dd>{{ $price($order['subtotal']) }}</dd></div>
                @if ($order['discount'] > 0)<div class="is-save"><dt>{{ tr('Coupon', 'الكوبون') }}</dt><dd>− {{ $price($order['discount']) }}</dd></div>@endif
                <div><dt>{{ tr('Delivery', 'التوصيل') }}</dt><dd>{{ $order['delivery'] > 0 ? $price($order['delivery']) : tr('Free', 'مجاني') }}</dd></div>
                @if ($order['fee'] > 0)<div><dt>{{ tr('Payment fee', 'رسوم الدفع') }}</dt><dd>{{ $price($order['fee']) }}</dd></div>@endif
                <div class="co-total"><dt>{{ tr('Total', 'الإجمالي') }}</dt><dd>{{ $price($order['total']) }}</dd></div>
            </dl>
            @if ($order['tax'] > 0)<p class="co-tax">{{ tr('Includes VAT', 'شامل ضريبة القيمة المضافة') }} {{ store_money($order['tax']) }} {{ $currency }}</p>@endif
            <div class="co-facts">
                @if ($order['address'])<p><x-store.icon name="pin" :size="16"/><span><b>{{ $order['address']['place'] }}</b>{{ $order['address']['line'] }}</span></p>@endif
                @if ($order['payment'])<p><x-store.icon name="card" :size="16"/><span><b>{{ $order['payment'] }}</b>{{ $order['paid'] ? tr('Paid', 'مدفوع') : tr('Not paid yet', 'لم يُدفع بعد') }}</span></p>@endif
                @if ($order['notes'])<p><x-store.icon name="note" :size="16"/><span>{{ $order['notes'] }}</span></p>@endif
            </div>
        </aside>
    </div>
</main>
