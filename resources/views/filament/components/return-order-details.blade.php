<div style="display:grid;gap:16px">
    @if($order->notes)
        <div>
            <strong>{{ __('Reason') }}</strong>
            <p style="margin:6px 0 0">{{ $order->notes }}</p>
        </div>
    @endif

    <div style="overflow-x:auto">
        <table style="width:100%;border-collapse:collapse">
            <thead>
                <tr>
                    <th style="padding:10px;text-align:start;border-bottom:1px solid #d1d5db">{{ __('Type') }}</th>
                    <th style="padding:10px;text-align:start;border-bottom:1px solid #d1d5db">{{ __('Product') }}</th>
                    <th style="padding:10px;text-align:start;border-bottom:1px solid #d1d5db">{{ __('Quantity') }}</th>
                    <th style="padding:10px;text-align:start;border-bottom:1px solid #d1d5db">{{ __('Amount') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->orderItems as $item)
                    <tr>
                        <td style="padding:10px;border-bottom:1px solid #e5e7eb">{{ __(str($item->line_role?->value ?? $item->line_role)->headline()->toString()) }}</td>
                        <td style="padding:10px;border-bottom:1px solid #e5e7eb">{{ $item->productOptionCombination?->product_name_with_options_names ?? $item->product?->name ?? '-' }}</td>
                        <td style="padding:10px;border-bottom:1px solid #e5e7eb">{{ $item->quantity }}</td>
                        <td style="padding:10px;border-bottom:1px solid #e5e7eb">{{ number_format($item->total_with_additions, 2) }} {{ \App\Models\Setting::current()?->currency?->value }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div style="display:flex;justify-content:space-between;gap:16px">
        <span>{{ __('Amount Due') }}: <strong>{{ number_format($order->amount_due, 2) }}</strong></span>
    </div>
</div>
