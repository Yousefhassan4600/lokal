@php
    $order = $getRecord();
    $order->load([
        'customer',
        'address.country',
        'address.city',
        'address.area',
        'paymentMethod',
        'orderItems.productOptionCombination.product',
        'orderItems.orderItemAdditions.productAddition.addition',
        'orderStatuses.orderStatusType',
    ]);
    $currency = store_currency_label();
    $setting = \App\Models\Setting::first();
    $taxRate = $order->tax_rate ?? 0;
    $isRtl = app()->getLocale() === 'ar';
@endphp

<style>
    .vo-wrap {
        --vo-bg: #ffffff;
        --vo-bg-card: #f9fafb;
        --vo-bg-hover: #f3f4f6;
        --vo-border: #e5e7eb;
        --vo-border-light: #f3f4f6;
        --vo-text: #1f2937;
        --vo-text-secondary: #374151;
        --vo-text-label: #6b7280;
        --vo-text-muted: #9ca3af;
        --vo-text-icon: #9ca3af;
        --vo-violet: #7c3aed;
        --vo-violet-light: #ede9fe;
        --vo-violet-text: #6d28d9;
        --vo-violet-border: #ddd6fe;
        --vo-green-bg: #f0fdf4;
        --vo-green-text: #166534;
        --vo-green-border: #bbf7d0;
        --vo-amber-bg: #fffbeb;
        --vo-amber-text: #92400e;
        --vo-amber-dark: #78350f;
        --vo-amber-border: #fde68a;
        --vo-red: #dc2626;
        --vo-emerald: #059669;
        --vo-blue-bg: #e0f2fe;
        --vo-blue-text: #0369a1;
        --vo-blue-border: #bae6fd;
        --vo-mono-bg: #f1f5f9;
        --vo-notes-bg: #fefce8;
        --vo-notes-text: #92400e;
        --vo-notes-dark: #78350f;
        --vo-shadow: 0 1px 3px rgba(0,0,0,0.08);
    }
    .dark .vo-wrap {
        --vo-bg: #111827;
        --vo-bg-card: #1f2937;
        --vo-bg-hover: #374151;
        --vo-border: #374151;
        --vo-border-light: #1f2937;
        --vo-text: #e5e7eb;
        --vo-text-secondary: #d1d5db;
        --vo-text-label: #9ca3af;
        --vo-text-muted: #6b7280;
        --vo-text-icon: #6b7280;
        --vo-violet: #a78bfa;
        --vo-violet-light: rgba(139, 92, 246, 0.15);
        --vo-violet-text: #c4b5fd;
        --vo-violet-border: rgba(139, 92, 246, 0.3);
        --vo-green-bg: rgba(34, 197, 94, 0.1);
        --vo-green-text: #4ade80;
        --vo-green-border: rgba(34, 197, 94, 0.3);
        --vo-amber-bg: rgba(245, 158, 11, 0.1);
        --vo-amber-text: #fbbf24;
        --vo-amber-dark: #fcd34d;
        --vo-amber-border: rgba(245, 158, 11, 0.3);
        --vo-red: #f87171;
        --vo-emerald: #34d399;
        --vo-blue-bg: rgba(59, 130, 246, 0.1);
        --vo-blue-text: #60a5fa;
        --vo-blue-border: rgba(59, 130, 246, 0.3);
        --vo-mono-bg: #374151;
        --vo-notes-bg: rgba(245, 158, 11, 0.1);
        --vo-notes-text: #fbbf24;
        --vo-notes-dark: #fcd34d;
        --vo-shadow: 0 1px 3px rgba(0,0,0,0.3);
    }
</style>

<div class="vo-wrap" dir="{{ $isRtl ? 'rtl' : 'ltr' }}" style="display: flex; flex-direction: column; gap: 1.5rem; {{ $isRtl ? 'text-align: right;' : 'text-align: left;' }}">

    {{-- ==================== Section 1: Order Information ==================== --}}
    <div style="background: var(--vo-bg); border-radius: 12px; box-shadow: var(--vo-shadow); border: 1px solid var(--vo-border); overflow: hidden;">
        <div style="padding: 1.5rem;">
            <h2 style="font-size: 1.15rem; font-weight: 700; color: var(--vo-text); margin-bottom: 1.25rem; text-align: center;">{{ __('Order Information') }}</h2>

            {{-- Stat cards row --}}
            <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem; margin-bottom: 1.5rem;">
                {{-- Order Number --}}
                <div style="border-radius: 10px; border: 1px solid var(--vo-border); background: var(--vo-bg-card); padding: 1rem; text-align: center;">
                    <div style="display: flex; align-items: center; justify-content: center; gap: 0.5rem; margin-bottom: 0.5rem;">
                        <svg style="width: 1.25rem; height: 1.25rem; color: var(--vo-text-icon);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 100 4 2 2 0 000-4z"/></svg>
                        <span style="font-size: 0.8rem; color: var(--vo-text-label);">{{ __('Order Number') }}</span>
                    </div>
                    <p style="font-size: 1.1rem; font-weight: 700; color: var(--vo-text);">{{ $order->invoice_number }}</p>
                </div>

                {{-- Creation Date --}}
                <div style="border-radius: 10px; border: 1px solid var(--vo-border); background: var(--vo-bg-card); padding: 1rem; text-align: center;">
                    <div style="display: flex; align-items: center; justify-content: center; gap: 0.5rem; margin-bottom: 0.5rem;">
                        <svg style="width: 1.25rem; height: 1.25rem; color: var(--vo-text-icon);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <span style="font-size: 0.8rem; color: var(--vo-text-label);">{{ __('Created At') }}</span>
                    </div>
                    <p style="font-size: 1.1rem; font-weight: 700; color: var(--vo-text);">{{ $order->created_at->format('Y-m-d h:i A') }}</p>
                </div>

                {{-- Order Source --}}
                <div style="border-radius: 10px; border: 1px solid var(--vo-border); background: var(--vo-bg-card); padding: 1rem; text-align: center;">
                    <div style="display: flex; align-items: center; justify-content: center; gap: 0.5rem; margin-bottom: 0.5rem;">
                        <svg style="width: 1.25rem; height: 1.25rem; color: var(--vo-text-icon);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        <span style="font-size: 0.8rem; color: var(--vo-text-label);">{{ __('Source') }}</span>
                    </div>
                    <p style="font-size: 1.1rem; font-weight: 700; color: var(--vo-text);">{{ __($order->ordered_from=='pos' ?__('Point of Sale') : __('Web')) }}</p>
                </div>

                {{-- Payment Method --}}
                <div style="border-radius: 10px; border: 1px solid var(--vo-border); background: var(--vo-bg-card); padding: 1rem; text-align: center;">
                    <div style="display: flex; align-items: center; justify-content: center; gap: 0.5rem; margin-bottom: 0.5rem;">
                        <svg style="width: 1.25rem; height: 1.25rem; color: var(--vo-text-icon);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                        <span style="font-size: 0.8rem; color: var(--vo-text-label);">{{ __('Payment Method') }}</span>
                    </div>
                    @if($order->paymentMethod)
                        <div style="display: flex; align-items: center; justify-content: center; gap: 0.5rem;">
                            <span style="font-size: 1.1rem; font-weight: 700; color: var(--vo-text);">{{ $order->paymentMethod->name }}</span>
                            @if($order->paymentMethod->image)
                                <img src="{{ storage_image($order->paymentMethod->image) }}" alt="" style="width: 1.5rem; height: 1.5rem; border-radius: 4px; object-fit: contain;">
                            @endif
                        </div>

                        @php
                            $paymentTransaction = \App\Models\PaymentTransaction::where('order_id', $order->id)->latest()->first();
                        @endphp
                        @if($paymentTransaction?->payment_transaction_number || $order->transfer_image || ($order->is_paid && $paymentTransaction))
                            <div style="margin-top: 0.75rem; display: flex; flex-direction: column; align-items: center; gap: 0.5rem; border-top: 1px solid var(--vo-border); padding-top: 0.75rem;">
                                @if($paymentTransaction?->payment_transaction_number)
                                    <div style="display: flex; align-items: center; gap: 0.35rem; margin-top: 0.5rem;">
                                        <span style="font-size: 0.65rem; color: var(--vo-text-label); font-weight: 600;">{{ __('Transaction ID') }}:</span>
                                        <span style="font-size: 0.65rem; font-family: monospace; color: var(--vo-text-secondary); padding: 0.1rem 0.3rem; background: var(--vo-mono-bg); border-radius: 4px;">{{ $paymentTransaction->payment_transaction_number }}</span>
                                    </div>
                                @endif

                                @if($order->transfer_image)
                                    <a href="{{ storage_image($order->transfer_image) }}" target="_blank" style="display: block; width: 100%; text-decoration: none;">
                                        <img src="{{ storage_image($order->transfer_image) }}"
                                            alt="{{ __('Proof of Payment') }}"
                                            style="width: 100%; max-height: 220px; object-fit: contain; border-radius: 8px; border: 1px solid var(--vo-border); background: var(--vo-bg);">
                                    </a>
                                @endif

                                <div style="display: flex; align-items: center; gap: 0.5rem;">
                                    @if($order->transfer_image)
                                        <a href="{{ storage_image($order->transfer_image) }}" target="_blank" style="display: inline-flex; align-items: center; padding: 0.2rem 0.4rem; background: var(--vo-green-bg); color: var(--vo-green-text); font-size: 0.65rem; border-radius: 4px; border: 1px solid var(--vo-green-border); text-decoration: none; font-weight: 600; white-space: nowrap;">
                                            <svg style="width: 0.75rem; height: 0.75rem; margin-inline-end: 0.2rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                            {{ __('View Receipt') }}
                                        </a>
                                    @endif

                                    @if($order->is_paid && $paymentTransaction)
                                        <span style="display: inline-flex; align-items: center; padding: 0.2rem 0.4rem; background: var(--vo-amber-bg); color: var(--vo-amber-text); font-size: 0.65rem; border-radius: 4px; border: 1px solid var(--vo-amber-border); cursor: pointer; font-weight: 600; white-space: nowrap;">
                                            <svg style="width: 0.75rem; height: 0.75rem; margin-inline-end: 0.2rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 15v-1a4 4 0 00-4-4H8m0 0l3 3m-3-3l3-3m9 14V5a2 2 0 00-2-2H6a2 2 0 00-2 2v16l4-2 4 2 4-2 4 2z"/></svg>
                                            {{ __('Refund') }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                        @endif
                    @else
                        <p style="font-size: 1.1rem; font-weight: 700; color: var(--vo-text-muted);">---</p>
                    @endif
                </div>
            </div>

            {{-- Order Status & Payment Status --}}
            @php
                $statusTypes = \App\Models\OrderStatusType::where('is_active', true)
                    ->where('is_active', true)
                    ->orderBy('sort')
                    ->get();
                $currentStatusTypeId = $order->status?->order_status_type_id;
            @endphp
            <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 1rem; margin-bottom: 1.5rem;">
                {{-- Order Status --}}
                <div>
                    <label style="display: block; font-size: 0.8rem; font-weight: 500; color: var(--vo-text-label); margin-bottom: 0.35rem; {{ $isRtl ? 'text-align: right;' : 'text-align: left;' }}">{{ __('Order Status') }}</label>
                    <select
                        wire:change="updateOrderStatus($event.target.value)"
                        style="width: 100%; border-radius: 8px; border: 1px solid var(--vo-border); background: var(--vo-bg-card); padding: 0.75rem 1rem; font-weight: 600; color: var(--vo-text); font-size: 0.875rem; direction: {{ $isRtl ? 'rtl' : 'ltr' }}; appearance: auto; cursor: pointer; outline: none;"
                    >
                        @foreach($statusTypes as $statusType)
                            <option value="{{ $statusType->id }}" {{ $currentStatusTypeId == $statusType->id ? 'selected' : '' }}>
                                {{ $statusType->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Payment Status --}}
                <div>
                    <label style="display: block; font-size: 0.8rem; font-weight: 500; color: var(--vo-text-label); margin-bottom: 0.35rem; {{ $isRtl ? 'text-align: right;' : 'text-align: left;' }}">{{ __('Payment Status') }}</label>
                    <select
                        wire:change="updatePaymentStatus($event.target.value)"
                        style="width: 100%; border-radius: 8px; border: 1px solid var(--vo-border); background: var(--vo-bg-card); padding: 0.75rem 1rem; font-weight: 600; color: {{ $order->is_paid ? 'var(--vo-emerald)' : 'var(--vo-red)' }}; font-size: 0.875rem; direction: {{ $isRtl ? 'rtl' : 'ltr' }}; appearance: auto; cursor: pointer; outline: none;"
                    >
                        <option value="1" {{ $order->is_paid ? 'selected' : '' }}>{{ __('Paid') }}</option>
                        <option value="0" {{ !$order->is_paid ? 'selected' : '' }}>{{ __('Unpaid') }}</option>
                    </select>
                </div>
            </div>

            {{-- Products Table --}}
            <div style="overflow-x: auto; border-radius: 8px; border: 1px solid var(--vo-border);">
                <table style="width: 100%; font-size: 0.875rem; border-collapse: collapse;">
                    <thead>
                        <tr style="background: var(--vo-bg-card);">
                            <th style="padding: 0.75rem 1rem; {{ $isRtl ? 'text-align: right;' : 'text-align: left;' }} font-weight: 500; color: var(--vo-text-label); border-bottom: 1px solid var(--vo-border);">{{ __('Product') }}</th>
                            <th style="padding: 0.75rem 1rem; text-align: center; font-weight: 500; color: var(--vo-text-label); border-bottom: 1px solid var(--vo-border);">{{ __('Quantity') }}</th>
                            <th style="padding: 0.75rem 1rem; text-align: center; font-weight: 500; color: var(--vo-text-label); border-bottom: 1px solid var(--vo-border);">{{ __('Price') }}</th>
                            <th style="padding: 0.75rem 1rem; text-align: center; font-weight: 500; color: var(--vo-text-label); border-bottom: 1px solid var(--vo-border);">{{ __('Additions') }}</th>
                            <th style="padding: 0.75rem 1rem; text-align: center; font-weight: 500; color: var(--vo-text-label); border-bottom: 1px solid var(--vo-border);">{{ __('') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($order->orderItems as $item)
                            @php
                                $combination = $item->productOptionCombination;
                                $product = $combination?->product;
                            @endphp
                            {{-- Product row --}}
                            <tr style="border-bottom: 1px solid var(--vo-border-light);">
                                <td style="padding: 1rem;">
                                    <div style="display: flex; align-items: center; gap: 0.75rem;">
                                        @if($product?->image)
                                            <img src="{{ storage_image($product->image) }}" alt="" style="width: 3rem; height: 3rem; border-radius: 8px; object-fit: cover;">
                                        @else
                                            <div style="width: 3rem; height: 3rem; border-radius: 8px; background: var(--vo-bg-hover); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                                <svg style="width: 1.5rem; height: 1.5rem; color: var(--vo-text-muted);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                            </div>
                                        @endif
                                        <div>
                                            <a href="#" style="font-weight: 500; color: var(--vo-violet); text-decoration: none;">
                                                {{ $combination?->product_name_with_options_names ?? __('Product') }}
                                            </a>
                                            <p style="font-size: 0.75rem; color: var(--vo-text-muted); margin-top: 0.15rem;">{{ $combination?->sku ?? '' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td style="padding: 1rem; text-align: center; color: var(--vo-text-secondary);">{{ $item->quantity }}</td>
                                <td style="padding: 1rem; text-align: center;">
                                    <div>
                                        <span style="color: var(--vo-text); font-weight: 500;">{{ number_format($item->final_price, 2) }} {{ $currency }}</span>
                                        @if($item->price != $item->final_price)
                                            <br>
                                            <span style="font-size: 0.75rem; color: var(--vo-text-muted); text-decoration: line-through;">{{ number_format($item->price, 2) }} {{ $currency }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td style="padding: 1rem; text-align: center;">
                                    @if($item->orderItemAdditions->isNotEmpty())
                                        <div style="display: flex; flex-wrap: wrap; gap: 0.3rem; justify-content: center;">
                                            @foreach($item->orderItemAdditions as $addition)
                                                <span style="display: inline-flex; align-items: center; border-radius: 9999px; background: var(--vo-violet-light); padding: 0.2rem 0.6rem; font-size: 0.7rem; color: var(--vo-violet-text); border: 1px solid var(--vo-violet-border); white-space: nowrap;">
                                                    {{ $addition->productAddition?->addition?->name ?? '-' }}
                                                    <span style="margin-inline-start: 0.25rem; color: var(--vo-violet); font-weight: 500;">({{ number_format($addition->price, 2) }})</span>
                                                </span>
                                            @endforeach
                                        </div>
                                    @else
                                        <span style="color: var(--vo-text-muted);">-</span>
                                    @endif
                                </td>
                                <td style="padding: 1rem; text-align: center;">
                                    <div style="display: flex; align-items: center; justify-content: center; gap: 0.35rem;">
                                        <button
                                            wire:click="updateItemQuantity({{ $item->id }}, {{ $item->quantity + 1 }})"
                                            style="width: 1.75rem; height: 1.75rem; border-radius: 6px; border: 1px solid var(--vo-border); background: var(--vo-bg-card); color: var(--vo-emerald); cursor: pointer; display: inline-flex; align-items: center; justify-content: center; font-size: 1rem; font-weight: 700; line-height: 1;"
                                            title="{{ __('Increase Quantity') }}"
                                        >+</button>
                                        @if($item->quantity > 1)
                                            <button
                                                wire:click="updateItemQuantity({{ $item->id }}, {{ $item->quantity - 1 }})"
                                                style="width: 1.75rem; height: 1.75rem; border-radius: 6px; border: 1px solid var(--vo-border); background: var(--vo-bg-card); color: #d97706; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; font-size: 1rem; font-weight: 700; line-height: 1;"
                                                title="{{ __('Decrease Quantity') }}"
                                            >&minus;</button>
                                        @endif
                                        <button
                                            wire:click="removeOrderItem({{ $item->id }})"
                                            wire:confirm="{{ __('Are you sure?') }}"
                                            style="width: 1.75rem; height: 1.75rem; border-radius: 6px; border: 1px solid var(--vo-border); background: var(--vo-bg-card); color: var(--vo-red); cursor: pointer; display: inline-flex; align-items: center; justify-content: center;"
                                            title="{{ __('Remove') }}"
                                        >
                                            <svg style="width: 0.85rem; height: 0.85rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            {{-- Notes row --}}
                            @if($item->notes)
                                <tr style="border-bottom: 1px solid var(--vo-border-light); background: var(--vo-notes-bg);">
                                    <td colspan="6" style="padding: 0.5rem 1rem;">
                                        <div style="display: flex; align-items: center; gap: 0.5rem; {{ $isRtl ? 'padding-right: 3.75rem;' : 'padding-left: 3.75rem;' }}">
                                            <svg style="width: 0.9rem; height: 0.9rem; color: var(--vo-notes-text); flex-shrink: 0;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/></svg>
                                            <span style="font-size: 0.8rem; color: var(--vo-notes-text); font-weight: 500;">{{ __('Notes') }}:</span>
                                            <span style="font-size: 0.8rem; color: var(--vo-notes-dark);">{{ $item->notes }}</span>
                                        </div>
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Order Notes --}}
    @if($order->notes)
        <div style="background: var(--vo-amber-bg); border-radius: 12px; box-shadow: var(--vo-shadow); border: 1px solid var(--vo-amber-border); overflow: hidden;">
            <div style="padding: 1rem 1.5rem; display: flex; align-items: flex-start; gap: 0.75rem;">
                <svg style="width: 1.25rem; height: 1.25rem; color: var(--vo-amber-text); flex-shrink: 0; margin-top: 0.1rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/></svg>
                <div>
                    <span style="font-size: 0.85rem; font-weight: 600; color: var(--vo-amber-text);">{{ __('Order Notes') }}</span>
                    <p style="font-size: 0.85rem; color: var(--vo-amber-dark); margin-top: 0.25rem;">{{ $order->notes }}</p>
                </div>
            </div>
        </div>
    @endif

    {{-- ==================== Section 2: Invoice ==================== --}}
    <div style="background: var(--vo-bg); border-radius: 12px; box-shadow: var(--vo-shadow); border: 1px solid var(--vo-border); overflow: hidden;">
        <div style="padding: 1.5rem;">
            <h2 style="font-size: 1.15rem; font-weight: 700; color: var(--vo-text); margin-bottom: 1.25rem; text-align: center;">{{ __('Invoice') }}</h2>

            <div style="display: flex; flex-direction: column; gap: 0;">
                {{-- Subtotal --}}
                <div style="display: flex; align-items: center; justify-content: space-between; padding: 0.75rem 0; border-bottom: 1px solid var(--vo-border-light);">
                    <span style="font-size: 0.875rem; color: var(--vo-text-label);">{{ __('Subtotal') }}</span>
                    <span style="color: var(--vo-text); font-weight: 500;">{{ number_format($order->sub_total, 2) }} {{ $currency }}</span>
                </div>

                {{-- Coupon Discount --}}
                @if($order->coupon_discount > 0)
                    <div style="display: flex; align-items: center; justify-content: space-between; padding: 0.75rem 0; border-bottom: 1px solid var(--vo-border-light);">
                        <span style="font-size: 0.875rem; color: var(--vo-text-label);">{{ __('Coupon') }}</span>
                        <span style="color: var(--vo-red); font-weight: 500;">- {{ number_format($order->coupon_discount, 2) }} {{ $currency }}</span>
                    </div>
                @endif

                {{-- Delivery Cost --}}
                @if($order->delivery_cost > 0)
                    <div style="display: flex; align-items: center; justify-content: space-between; padding: 0.75rem 0; border-bottom: 1px solid var(--vo-border-light);">
                        <span style="font-size: 0.875rem; color: var(--vo-text-label);">{{ __('Delivery') }}</span>
                        <span style="color: var(--vo-text); font-weight: 500;">{{ number_format($order->delivery_cost, 2) }} {{ $currency }}</span>
                    </div>
                @endif

                {{-- COD --}}
                @if($order->cod > 0)
                    <div style="display: flex; align-items: center; justify-content: space-between; padding: 0.75rem 0; border-bottom: 1px solid var(--vo-border-light);">
                        <span style="font-size: 0.875rem; color: var(--vo-text-label);">{{ __('COD') }}</span>
                        <span style="color: var(--vo-text); font-weight: 500;">{{ number_format($order->cod, 2) }} {{ $currency }}</span>
                    </div>
                @endif

                {{-- VAT --}}
                @if($order->tax > 0)
                    <div style="display: flex; align-items: center; justify-content: space-between; padding: 0.75rem 0; border-bottom: 1px solid var(--vo-border-light);">
                        <span style="font-size: 0.875rem; color: var(--vo-text-label);">{{ __('VAT') }} ({{ $taxRate }}%)</span>
                        <span style="color: var(--vo-text); font-weight: 500;">{{ number_format($order->tax, 2) }} {{ $currency }}</span>
                    </div>
                @endif

                {{-- Total --}}
                <div style="display: flex; align-items: center; justify-content: space-between; padding: 1rem 0; margin-top: 0.5rem; border-top: 2px solid var(--vo-border);">
                    <span style="font-size: 0.9rem; font-weight: 600; color: var(--vo-text-secondary);">{{ __('Total') }}</span>
                    <span style="font-size: 1.15rem; font-weight: 700; color: var(--vo-text);">{{ number_format($order->total, 2) }} {{ $currency }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- ==================== Section 4: Customer ==================== --}}
    <div style="background: var(--vo-bg); border-radius: 12px; box-shadow: var(--vo-shadow); border: 1px solid var(--vo-border); overflow: hidden;">
        <div style="padding: 1.5rem;">
            @if($order->customer)
                @php
                    $customer = $order->customer;
                @endphp

                <div style="display: flex; flex-direction: column; gap: 0;">
                    {{-- Name --}}
                    <div style="display: flex; align-items: center; justify-content: space-between; padding: 0.75rem 0; border-bottom: 1px solid var(--vo-border-light);">
                        <span style="font-size: 0.8rem; font-weight: 500; color: var(--vo-text-label);">{{ __('Name') }}</span>
                        <span style="color: var(--vo-text);">{{ $customer->full_name }}</span>
                    </div>

                    {{-- Email --}}
                    <div style="display: flex; align-items: center; justify-content: space-between; padding: 0.75rem 0; border-bottom: 1px solid var(--vo-border-light);">
                        <span style="font-size: 0.8rem; font-weight: 500; color: var(--vo-text-label);">{{ __('Email') }}</span>
                        <span style="color: var(--vo-text); font-family: monospace; font-size: 0.875rem;">{{ $customer->email ?? '---' }}</span>
                    </div>

                    {{-- Phone --}}
                    <div style="display: flex; align-items: center; justify-content: space-between; padding: 0.75rem 0; border-bottom: 1px solid var(--vo-border-light);">
                        <span style="font-size: 0.8rem; font-weight: 500; color: var(--vo-text-label);">{{ __('Phone') }}</span>
                        <span style="color: var(--vo-text); font-family: monospace;">{{ $customer->phone ?? '---' }}</span>
                    </div>

                    {{-- Country --}}
                    @if($order->deliveryAddress()?->country)
                        <div style="display: flex; align-items: center; justify-content: space-between; padding: 0.75rem 0; border-bottom: 1px solid var(--vo-border-light);">
                            <span style="font-size: 0.8rem; font-weight: 500; color: var(--vo-text-label);">{{ __('Country') }}</span>
                            <span style="color: var(--vo-text);">{{ $order->deliveryAddress()->country->name ?? '---' }}</span>
                        </div>
                    @endif

                    {{-- View Details Button --}}
                    <div style="padding-top: 0.75rem;">
                        <a href="{{ \App\Filament\Resources\Customers\CustomerResource::getUrl('edit', ['record' => $customer]) }}" style="display: inline-flex; align-items: center; padding: 0.4rem 0.75rem; border: 1px solid var(--vo-border); border-radius: 6px; font-size: 0.8rem; color: var(--vo-text-secondary); text-decoration: none; background: var(--vo-bg);">
                            {{ __('View Details') }}
                        </a>
                    </div>
                </div>
            @else
                <p style="text-align: center; color: var(--vo-text-muted);">{{ __('No customer information') }}</p>
            @endif
        </div>
    </div>

    {{-- ==================== Section 5: Shipping Address ==================== --}}
    @if($order->deliveryAddress())
        @php
            $address = $order->deliveryAddress();
        @endphp
        <div style="background: var(--vo-bg); border-radius: 12px; box-shadow: var(--vo-shadow); border: 1px solid var(--vo-border); overflow: hidden;">
            <div style="padding: 1.5rem;">
                <h2 style="font-size: 1.15rem; font-weight: 700; color: var(--vo-text); margin-bottom: 1.25rem; text-align: center;">{{ __('Shipping') }}</h2>

                <div style="display: flex; flex-direction: column; gap: 0;">
                    {{-- Country --}}
                    <div style="display: flex; align-items: center; justify-content: space-between; padding: 0.75rem 0; border-bottom: 1px solid var(--vo-border-light);">
                        <span style="font-size: 0.8rem; font-weight: 500; color: var(--vo-text-label);">{{ __('Country') }}</span>
                        <span style="color: var(--vo-text);">{{ $address->country?->name ?? '---' }}</span>
                    </div>

                    {{-- City --}}
                    <div style="display: flex; align-items: center; justify-content: space-between; padding: 0.75rem 0; border-bottom: 1px solid var(--vo-border-light);">
                        <span style="font-size: 0.8rem; font-weight: 500; color: var(--vo-text-label);">{{ __('City') }}</span>
                        <span style="color: var(--vo-text);">{{ $address->city?->name ?? '---' }}</span>
                    </div>

                    {{-- Area --}}
                    <div style="display: flex; align-items: center; justify-content: space-between; padding: 0.75rem 0; border-bottom: 1px solid var(--vo-border-light);">
                        <span style="font-size: 0.8rem; font-weight: 500; color: var(--vo-text-label);">{{ __('Area') }}</span>
                        <span style="color: var(--vo-text);">{{ $address->area?->name ?? '---' }}</span>
                    </div>

                    {{-- Street --}}
                    <div style="display: flex; align-items: center; justify-content: space-between; padding: 0.75rem 0; border-bottom: 1px solid var(--vo-border-light);">
                        <span style="font-size: 0.8rem; font-weight: 500; color: var(--vo-text-label);">{{ __('Street') }}</span>
                        <span style="color: var(--vo-text);">{{ $address->street_name ?? '---' }}</span>
                    </div>

                    {{-- National Address --}}
                    <div style="display: flex; align-items: center; justify-content: space-between; padding: 0.75rem 0; border-bottom: 1px solid var(--vo-border-light);">
                        <span style="font-size: 0.8rem; font-weight: 500; color: var(--vo-text-label);">{{ __('Short Address') }}</span>
                        <span style="color: var(--vo-text);">{{ $address->national_address ?? '---' }}</span>
                    </div>

                    {{-- Building Number --}}
                    <div style="display: flex; align-items: center; justify-content: space-between; padding: 0.75rem 0; border-bottom: 1px solid var(--vo-border-light);">
                        <span style="font-size: 0.8rem; font-weight: 500; color: var(--vo-text-label);">{{ __('Building Number') }}</span>
                        <span style="color: var(--vo-text);">{{ $address->building_name ?? '---' }}</span>
                    </div>

                    {{-- Notes --}}
                    @if($address->notes)
                        <div style="display: flex; align-items: center; justify-content: space-between; padding: 0.75rem 0; border-bottom: 1px solid var(--vo-border-light);">
                            <span style="font-size: 0.8rem; font-weight: 500; color: var(--vo-text-label);">{{ __('Notes') }}</span>
                            <span style="color: var(--vo-text);">{{ $address->notes }}</span>
                        </div>
                    @endif

                    {{-- Map Location --}}
                    @if($address->lat && $address->lng)
                        <div style="display: flex; align-items: center; justify-content: space-between; padding: 0.75rem 0;">
                            <span style="font-size: 0.8rem; font-weight: 500; color: var(--vo-text-label);">{{ __('Map Location') }}</span>
                            <a href="https://www.google.com/maps?q={{ $address->lat }},{{ $address->lng }}" target="_blank" style="display: inline-flex; align-items: center; gap: 0.35rem; color: var(--vo-violet); text-decoration: none;">
                                <svg style="width: 1.25rem; height: 1.25rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- ==================== Section 6: Order Timeline ==================== --}}
    <div style="background: var(--vo-bg); border-radius: 12px; box-shadow: var(--vo-shadow); border: 1px solid var(--vo-border); overflow: hidden;">
        <div style="padding: 1.5rem;">
            <h2 style="font-size: 1.15rem; font-weight: 700; color: var(--vo-text); margin-bottom: 0.25rem; text-align: center;">{{ __('Order Timeline') }}</h2>
            <p style="font-size: 0.8rem; color: var(--vo-text-label); text-align: center; margin-bottom: 1.5rem;">{{ __('Track order with all its details') }}</p>

            @php
                $statuses = $order->orderStatuses()->latest()->get();
                $groupedStatuses = $statuses->groupBy(function ($status) {
                    return $status->created_at->format('Y-m-d');
                });
            @endphp

            @foreach($groupedStatuses as $date => $dayStatuses)
                {{-- Date Header --}}
                <div style="text-align: center; margin-bottom: 1rem;">
                    <span style="font-size: 0.85rem; font-weight: 600; color: var(--vo-text-secondary);">
                        {{ \Illuminate\Support\Carbon::parse($date)->translatedFormat('d F Y') }}
                    </span>
                </div>

                {{-- Timeline Items --}}
                <div style="position: relative; margin-bottom: 1.5rem;">
                    @foreach($dayStatuses as $index => $statusLog)
                        <div style="display: flex; align-items: flex-start; gap: 1rem; margin-bottom: {{ $loop->last ? '0' : '1.5rem' }};">
                            {{-- Timeline dot and line --}}
                            <div style="display: flex; flex-direction: column; align-items: center;">
                                @if($loop->parent->first && $loop->first)
                                    <div style="width: 1rem; height: 1rem; border-radius: 50%; border: 2px solid var(--vo-violet); background: var(--vo-bg); margin-top: 0.25rem; position: relative; z-index: 10;"></div>
                                @else
                                    <div style="width: 1rem; height: 1rem; border-radius: 50%; background: var(--vo-violet); margin-top: 0.25rem; position: relative; z-index: 10;"></div>
                                @endif
                                @if(!($loop->parent->last && $loop->last))
                                    <div style="width: 2px; background: var(--vo-border); flex: 1; min-height: 2.5rem;"></div>
                                @endif
                            </div>

                            {{-- Content --}}
                            <div style="flex: 1; padding-bottom: 0.5rem;">
                                <p style="font-size: 0.875rem; color: var(--vo-text);">
                                    {{ $statusLog->orderStatusType?->name ?? __('Unknown Status') }}
                                </p>
                                <p style="font-size: 0.75rem; color: var(--vo-text-muted); margin-top: 0.25rem;">
                                    {{ $statusLog->created_at->format('h:i A') }} | {{ $statusLog->created_at->diffForHumans() }}
                                </p>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endforeach

            @if($statuses->isEmpty())
                <p style="text-align: center; color: var(--vo-text-muted); padding: 1rem 0;">{{ __('No status history') }}</p>
            @endif
        </div>
    </div>

</div>
