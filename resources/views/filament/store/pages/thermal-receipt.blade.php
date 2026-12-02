@php
    $store = \App\Models\Setting::current();
    $storeName = $store?->name ?? '';
    $address = $order->deliveryAddress();
    $currency = store_currency_label();
    $couponDiscount = (float) ($order->coupon_discount ?? 0);
    $paidFromWallet = (float) ($order->paid_from_wallet ?? 0);
    $receiptTotal = max(0, (float) ($order->total ?? 0) - $paidFromWallet);
    $logoPath = $store?->logo;

    if (is_array($logoPath)) {
        $logoPath = reset($logoPath) ?: null;
    }

    if (is_string($logoPath) && str_starts_with($logoPath, '[')) {
        $decodedLogoPath = json_decode($logoPath, true);
        $logoPath = is_array($decodedLogoPath) ? reset($decodedLogoPath) : $logoPath;
    }

    $logoPath = filled($logoPath) ? trim((string) $logoPath, '/') : null;
    $storeLogo = $logoPath
        && (file_exists(storage_path('app/public/'.$logoPath)) || file_exists(public_path('storage/'.$logoPath)))
            ? asset('storage/'.$logoPath)
            : null;
    $addressParts = collect([
        $address?->country?->name,
        $address?->city?->name,
        $address?->area?->name,
        $address?->street_name,
        $address?->building_name,
        $address?->apartment_number ? __('Apartment').' '.$address->apartment_number : null,
        $address?->floor_number ? __('Floor').' '.$address->floor_number : null,
    ])->filter()->implode(' - ');
@endphp

<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, viewport-fit=cover">
    <title>{{ __('Order Receipt') }} {{ $order->invoice_number }} - {{ $storeName }}</title>
    <style>
        :root { color-scheme: light; }
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; background: #fff; color: #000; }
        body { font-family: Arial, Tahoma, sans-serif; font-size: 12px; line-height: 1.45; }
        .receipt { width: 80mm; max-width: 100%; margin: 0 auto; padding: 4mm 3mm 7mm; }
        .center { text-align: center; }
        .logo { display: block; max-width: 32mm; max-height: 22mm; margin: 0 auto 2mm; object-fit: contain; filter: grayscale(1); }
        h1 { margin: 0; font-size: 18px; line-height: 1.3; }
        .receipt-title { margin: 1mm 0 2mm; font-size: 13px; font-weight: 700; }
        .separator { margin: 2mm 0; border: 0; border-top: 1px dashed #000; }
        .row { display: flex; justify-content: space-between; align-items: flex-start; gap: 3mm; margin: 1mm 0; }
        .label { flex: 0 0 auto; font-weight: 700; }
        .value { min-width: 0; text-align: left; overflow-wrap: anywhere; }
        .address { margin-top: 1mm; overflow-wrap: anywhere; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th, td { padding: 1.5mm .7mm; vertical-align: top; border-bottom: 1px dotted #777; }
        th { font-size: 10px; }
        td { font-size: 10px; }
        .item { text-align: start; }
        .quantity { width: 14mm; text-align: center; white-space: nowrap; }
        .amount { width: 22mm; text-align: end; white-space: nowrap; }
        .item-name { font-weight: 700; overflow-wrap: anywhere; }
        .addition { display: block; margin-top: .5mm; font-size: 9px; }
        .total { padding-top: 1.5mm; margin-top: 1.5mm; border-top: 2px solid #000; font-size: 14px; font-weight: 700; }
        .notes { margin-top: 2mm; padding-top: 2mm; border-top: 1px dashed #000; overflow-wrap: anywhere; }
        .footer { margin-top: 4mm; text-align: center; font-size: 10px; }
        .print-button { display: block; width: min(80mm, calc(100% - 24px)); margin: 14px auto; padding: 12px; border: 0; border-radius: 8px; background: #111; color: #fff; font: inherit; font-weight: 700; }
        @page { size: 80mm auto; margin: 0; }
        @media print {
            html, body { width: 80mm; }
            .receipt { width: 80mm; max-width: none; }
            .no-print { display: none !important; }
        }
        @media screen and (max-width: 340px) {
            body { font-size: 11px; }
            .receipt { width: 100%; padding-inline: 2.5mm; }
        }
    </style>
</head>
<body>
    <main class="receipt">
        <header class="center">
            @if($storeLogo)
                <img class="logo" src="{{ $storeLogo }}" alt="{{ $storeName }}">
            @endif
            <h1>{{ $storeName }}</h1>
            <div class="receipt-title">{{ __('Order Receipt') }}</div>
        </header>

        <hr class="separator">
        <section aria-label="{{ __('Receipt Details') }}">
            <div class="row"><span class="label">{{ __('Receipt Number') }}</span><span class="value" dir="ltr">{{ $order->invoice_number }}</span></div>
            <div class="row"><span class="label">{{ __('Order Date') }}</span><span class="value" dir="ltr">{{ $order->created_at?->format('Y-m-d H:i') }}</span></div>
            <div class="row"><span class="label">{{ __('Customer') }}</span><span class="value">{{ $order->deliveryCustomer()?->full_name ?: '—' }}</span></div>
            @if($order->deliveryCustomer()?->phone)
                <div class="row"><span class="label">{{ __('Phone') }}</span><span class="value" dir="ltr">{{ $order->deliveryCustomer()->phone }}</span></div>
            @endif
            <div class="row"><span class="label">{{ __('Payment Method') }}</span><span class="value">{{ $order->paymentMethod?->name ?? __('Wallet') }}</span></div>
            <div class="row"><span class="label">{{ __('Fulfilment') }}</span><span class="value">{{ $order->is_store_pickup ? __('Pickup from Store') : __('Delivery') }}</span></div>
            @if(! $order->is_store_pickup && $addressParts)
                <div class="address"><strong>{{ __('Address') }}:</strong> {{ $addressParts }}</div>
            @endif
        </section>

        <hr class="separator">
        <table aria-label="{{ __('Order Items') }}">
            <thead>
                <tr><th class="item">{{ __('Item') }}</th><th class="quantity">{{ __('Quantity') }}</th><th class="amount">{{ __('Total') }}</th></tr>
            </thead>
            <tbody>
                @forelse($order->orderItems as $item)
                    @php
                        $additionsUnitTotal = (float) ($item->orderItemAdditions?->sum('price') ?? 0);
                        $lineTotal = (float) ($item->total ?? 0) + ($additionsUnitTotal * (float) $item->quantity);
                    @endphp
                    <tr>
                        <td class="item">
                            <span class="item-name">{{ $item->productOptionCombination?->product_name_with_options_names ?? $item->product?->name ?? __('Product') }}</span>
                            @foreach($item->orderItemAdditions ?? [] as $addition)
                                <span class="addition">+ {{ $addition->productAddition?->addition?->name }}</span>
                            @endforeach
                        </td>
                        <td class="quantity">{{ $item->quantity }}</td>
                        <td class="amount">{{ number_format($lineTotal, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="center">{{ __('No items') }}</td></tr>
                @endforelse
            </tbody>
        </table>

        <section aria-label="{{ __('Payment Summary') }}">
            <div class="row">
                <span>{{ (float) ($order->tax ?? 0) > 0 ? __('Subtotal excluding VAT') : __('Subtotal') }}</span>
                <span dir="ltr">{{ number_format($order->sub_total_without_tax, 2) }} {{ $currency }}</span>
            </div>
            @if((float) ($order->tax ?? 0) > 0)
                <div class="row"><span>{{ __('Included VAT (:rate%)', ['rate' => number_format((float) ($order->tax_rate ?? 0), 2)]) }}</span><span dir="ltr">{{ number_format((float) $order->tax, 2) }} {{ $currency }}</span></div>
            @endif
            @if((float) ($order->delivery_cost ?? 0) > 0)
                <div class="row"><span>{{ __('Delivery Fee') }}</span><span dir="ltr">{{ number_format($order->delivery_cost_without_tax, 2) }} {{ $currency }}</span></div>
            @endif
            @if($couponDiscount > 0)
                <div class="row"><span>{{ __('Coupon Discount') }}</span><span dir="ltr">-{{ number_format($couponDiscount, 2) }} {{ $currency }}</span></div>
            @endif
            @if($paidFromWallet > 0)
                <div class="row"><span>{{ __('Wallet Payment') }}</span><span dir="ltr">-{{ number_format($paidFromWallet, 2) }} {{ $currency }}</span></div>
            @endif
            @if((float) ($order->cod ?? 0) > 0)
                <div class="row"><span>{{ __('Cash on delivery fee') }}</span><span dir="ltr">{{ number_format((float) $order->cod, 2) }} {{ $currency }}</span></div>
            @endif
            <div class="row total"><span>{{ __('Total') }}</span><span dir="ltr">{{ number_format($receiptTotal, 2) }} {{ $currency }}</span></div>
        </section>

        @if(filled($order->notes))
            <div class="notes"><strong>{{ __('Notes') }}:</strong> {{ $order->notes }}</div>
        @endif

        <footer class="footer">{{ __('Thank you for shopping at :store', ['store' => $storeName]) }}</footer>
    </main>

    <button type="button" class="print-button no-print" onclick="window.print()">{{ __('Print Thermal Receipt') }}</button>
</body>
</html>
