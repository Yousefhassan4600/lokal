@php
    $customer = $record;
    $currency = store_currency_label();
    $isRtl = app()->getLocale() === 'ar';
    $defaultAddress = $customer->defaultAddress;

    // Stats
    $ordersCount = $customer->orders->count();
    $completedOrders = $customer->orders->filter(fn($o) => $o->status?->orderStatusType?->slug === 'delivered')->count();
    $totalSpent = $customer->orders->sum('total');
    $avgOrderValue = $ordersCount > 0 ? round($totalSpent / $ordersCount, 2) : 0;
    $walletBalance = $customer->wallet?->balance ?? 0;
    $abandonedCart = $customer->abandonedCart;
@endphp

<x-filament-panels::page>
    <style>
        .vc-wrap {
            --vc-bg: #ffffff;
            --vc-bg-card: #f9fafb;
            --vc-bg-hover: #f3f4f6;
            --vc-border: #e5e7eb;
            --vc-border-light: #f3f4f6;
            --vc-text: #1f2937;
            --vc-text-secondary: #374151;
            --vc-text-label: #6b7280;
            --vc-text-muted: #9ca3af;
            --vc-text-icon: #d1d5db;
            --vc-violet: #7c3aed;
            --vc-violet-light: #ede9fe;
            --vc-violet-soft: #faf5ff;
            --vc-green: #059669;
            --vc-green-bg: #d1fae5;
            --vc-green-text: #065f46;
            --vc-green-bright: #10b981;
            --vc-blue: #2563eb;
            --vc-blue-bg: #dbeafe;
            --vc-amber: #d97706;
            --vc-amber-bg: #fef3c7;
            --vc-pink: #db2777;
            --vc-pink-bg: #fce7f3;
            --vc-red: #dc2626;
            --vc-red-bg: #fee2e2;
            --vc-red-text: #991b1b;
            --vc-red-bright: #ef4444;
            --vc-indigo: #4f46e5;
            --vc-gray-icon-bg: #e6e6e8;
            --vc-shadow: 0 1px 3px rgba(0,0,0,0.08);
            --vc-empty-text: #9ca3af;
            --vc-empty-icon: #d1d5db;
        }
        .dark .vc-wrap {
            --vc-bg: #111827;
            --vc-bg-card: #1f2937;
            --vc-bg-hover: #374151;
            --vc-border: #374151;
            --vc-border-light: #1f2937;
            --vc-text: #e5e7eb;
            --vc-text-secondary: #d1d5db;
            --vc-text-label: #9ca3af;
            --vc-text-muted: #6b7280;
            --vc-text-icon: #4b5563;
            --vc-violet: #a78bfa;
            --vc-violet-light: rgba(139, 92, 246, 0.15);
            --vc-violet-soft: rgba(139, 92, 246, 0.08);
            --vc-green: #34d399;
            --vc-green-bg: rgba(34, 197, 94, 0.15);
            --vc-green-text: #4ade80;
            --vc-green-bright: #34d399;
            --vc-blue: #60a5fa;
            --vc-blue-bg: rgba(59, 130, 246, 0.15);
            --vc-amber: #fbbf24;
            --vc-amber-bg: rgba(245, 158, 11, 0.15);
            --vc-pink: #f472b6;
            --vc-pink-bg: rgba(236, 72, 153, 0.15);
            --vc-red: #f87171;
            --vc-red-bg: rgba(239, 68, 68, 0.15);
            --vc-red-text: #fca5a5;
            --vc-red-bright: #f87171;
            --vc-indigo: #818cf8;
            --vc-gray-icon-bg: #374151;
            --vc-shadow: 0 1px 3px rgba(0,0,0,0.3);
            --vc-empty-text: #6b7280;
            --vc-empty-icon: #4b5563;
        }
    </style>

    <div class="vc-wrap" dir="{{ $isRtl ? 'rtl' : 'ltr' }}" style="{{ $isRtl ? 'text-align: right;' : 'text-align: left;' }}">

        {{-- ==================== Customer Profile Card ==================== --}}
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">

            {{-- Profile Info --}}
            <div style="background: var(--vc-bg); border-radius: 12px; box-shadow: var(--vc-shadow); border: 1px solid var(--vc-border); padding: 1.5rem;">
                <div style="text-align: center; margin-bottom: 1.25rem;">
                    @if($customer->image)
                        <img src="{{ storage_image($customer->image) }}" alt="{{ $customer->full_name }}"
                             style="width: 80px; height: 80px; border-radius: 50%; object-fit: cover; margin: 0 auto 0.75rem;">
                    @else
                        <div style="width: 80px; height: 80px; border-radius: 50%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; margin: 0 auto 0.75rem; color: white; font-size: 1.75rem; font-weight: 700;">
                            {{ mb_substr($customer->first_name ?? '?', 0, 1) }}
                        </div>
                    @endif
                    <h2 style="font-size: 1.25rem; font-weight: 700; color: var(--vc-text); margin-bottom: 0.25rem;">{{ $customer->full_name }}</h2>
                    <p style="font-size: 0.85rem; color: var(--vc-text-label);">{{ __('Join Date') }}: {{ $customer->created_at?->format('Y-m-d') }}</p>

                    @if($customer->is_active)
                        <span style="display: inline-block; margin-top: 0.5rem; background: var(--vc-green-bg); color: var(--vc-green-text); padding: 0.25rem 0.75rem; border-radius: 9999px; font-size: 0.8rem; font-weight: 600;">{{ __('Active') }}</span>
                    @else
                        <span style="display: inline-block; margin-top: 0.5rem; background: var(--vc-red-bg); color: var(--vc-red-text); padding: 0.25rem 0.75rem; border-radius: 9999px; font-size: 0.8rem; font-weight: 600;">{{ __('Inactive') }}</span>
                    @endif
                </div>

                <div style="border-top: 1px solid var(--vc-border); padding-top: 1rem;">
                    <table style="width: 100%; border-collapse: collapse;">
                        <tr>
                            <td style="padding: 0.6rem 0.5rem; color: var(--vc-text-label); font-size: 0.875rem; white-space: nowrap;">
                                <span style="display: inline-flex; align-items: center; gap: 0.5rem;">
                                    <svg style="width: 1rem; height: 1rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                    {{ __('Phone') }}
                                </span>
                            </td>
                            <td style="padding: 0.6rem 0.5rem; font-weight: 600; color: var(--vc-text); font-size: 0.875rem;" dir="ltr">
                                <span style="display: inline-flex; align-items: center; gap: 0.5rem;">
                                    @if($customer->phone)
                                        {{-- Copy --}}
                                        <button onclick="navigator.clipboard.writeText('{{ $customer->phone }}'); this.querySelector('svg').style.color='#10b981'; setTimeout(() => this.querySelector('svg').style.color='', 1000)" title="{{ __('Copy') }}" style="background: none; border: none; cursor: pointer; padding: 2px;">
                                            <svg style="width: 1rem; height: 1rem; color: var(--vc-text-muted); transition: color 0.2s;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                        </button>
                                        {{-- Call --}}
                                        <a href="tel:{{ $customer->phone }}" title="{{ __('Call') }}" style="padding: 2px;">
                                            <svg style="width: 1rem; height: 1rem; color: var(--vc-text-muted);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                        </a>
                                        {{-- WhatsApp --}}
                                        <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '',  $customer->phone) }}" target="_blank" title="{{ __('WhatsApp') }}" style="padding: 2px;">
                                            <svg style="width: 1rem; height: 1rem; color: var(--vc-text-muted);" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                                        </a>
                                    @endif
                                    {{ $customer->phone ?? '--' }}
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <td style="padding: 0.6rem 0.5rem; color: var(--vc-text-label); font-size: 0.875rem; white-space: nowrap;">
                                <span style="display: inline-flex; align-items: center; gap: 0.5rem;">
                                    <svg style="width: 1rem; height: 1rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                    {{ __('Email') }}
                                </span>
                            </td>
                            <td style="padding: 0.6rem 0.5rem; font-weight: 600; color: var(--vc-text); font-size: 0.875rem;">
                                <span style="display: inline-flex; align-items: center; gap: 0.5rem;">
                                    {{ $customer->email ?? '--' }}
                                    @if($customer->email)
                                        {{-- Copy --}}
                                        <button onclick="navigator.clipboard.writeText('{{ $customer->email }}'); this.querySelector('svg').style.color='#10b981'; setTimeout(() => this.querySelector('svg').style.color='', 1000)" title="{{ __('Copy') }}" style="background: none; border: none; cursor: pointer; padding: 2px;">
                                            <svg style="width: 1rem; height: 1rem; color: var(--vc-text-muted); transition: color 0.2s;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                        </button>
                                        {{-- Send Email --}}
                                        <a href="mailto:{{ $customer->email }}" title="{{ __('Send Email') }}" style="padding: 2px;">
                                            <svg style="width: 1rem; height: 1rem; color: var(--vc-text-muted);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                                        </a>
                                    @endif
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <td style="padding: 0.6rem 0.5rem; color: var(--vc-text-label); font-size: 0.875rem; white-space: nowrap;">
                                <span style="display: inline-flex; align-items: center; gap: 0.5rem;">
                                    <svg style="width: 1rem; height: 1rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    {{ __('Address') }}
                                </span>
                            </td>
                            <td style="padding: 0.6rem 0.5rem; font-weight: 600; color: var(--vc-text); font-size: 0.875rem;">
                                {{ $defaultAddress ? ($defaultAddress->area?->name . ', ' . $defaultAddress->city?->name . ', ' . $defaultAddress->country?->name) : '--' }}
                            </td>
                        </tr>
                        <tr>
                            <td style="padding: 0.6rem 0.5rem; color: var(--vc-text-label); font-size: 0.875rem; white-space: nowrap;">
                                <span style="display: inline-flex; align-items: center; gap: 0.5rem;">
                                    <svg style="width: 1rem; height: 1rem;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    {{ __('Group') }}
                                </span>
                            </td>
                            <td style="padding: 0.6rem 0.5rem; font-weight: 600; color: var(--vc-text); font-size: 0.875rem;">{{ $customer->group?->name ?? '--' }}</td>
                        </tr>
                        
                    </table>
                </div>
            </div>

            {{-- Stats Cards --}}
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                {{-- Orders Count --}}
                <div style="background: var(--vc-bg); border-radius: 12px; box-shadow: var(--vc-shadow); border: 1px solid var(--vc-border); padding: 1.25rem; text-align: center;">
                    <div style="display: flex; align-items: center; justify-content: center; gap: 0.5rem; margin-bottom: 0.75rem;">
                        <div style="width: 40px; height: 40px; border-radius: 10px; background: var(--vc-violet-light); display: flex; align-items: center; justify-content: center;">
                            <svg style="width: 1.25rem; height: 1.25rem; color: var(--vc-violet);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 100 4 2 2 0 000-4z"/></svg>
                        </div>
                    </div>
                    <p style="font-size: 0.8rem; color: var(--vc-text-label); margin-bottom: 0.25rem;">{{ __('Orders') }}</p>
                    <p style="font-size: 1.75rem; font-weight: 700; color: var(--vc-text);">{{ $ordersCount }}</p>
                </div>

                {{-- Completed Orders --}}
                <div style="background: var(--vc-bg); border-radius: 12px; box-shadow: var(--vc-shadow); border: 1px solid var(--vc-border); padding: 1.25rem; text-align: center;">
                    <div style="display: flex; align-items: center; justify-content: center; gap: 0.5rem; margin-bottom: 0.75rem;">
                        <div style="width: 40px; height: 40px; border-radius: 10px; background: var(--vc-green-bg); display: flex; align-items: center; justify-content: center;">
                            <svg style="width: 1.25rem; height: 1.25rem; color: var(--vc-green);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                    </div>
                    <p style="font-size: 0.8rem; color: var(--vc-text-label); margin-bottom: 0.25rem;">{{ __('Completed Orders') }}</p>
                    <p style="font-size: 1.75rem; font-weight: 700; color: var(--vc-green);">{{ $completedOrders }}</p>
                </div>

                {{-- Total Spent --}}
                <div style="background: var(--vc-bg); border-radius: 12px; box-shadow: var(--vc-shadow); border: 1px solid var(--vc-border); padding: 1.25rem; text-align: center;">
                    <div style="display: flex; align-items: center; justify-content: center; gap: 0.5rem; margin-bottom: 0.75rem;">
                        <div style="width: 40px; height: 40px; border-radius: 10px; background: var(--vc-blue-bg); display: flex; align-items: center; justify-content: center;">
                            <svg style="width: 1.25rem; height: 1.25rem; color: var(--vc-blue);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                    </div>
                    <p style="font-size: 0.8rem; color: var(--vc-text-label); margin-bottom: 0.25rem;">{{ __('Total Purchases') }}</p>
                    <p style="font-size: 1.75rem; font-weight: 700; color: var(--vc-blue);">{{ number_format($totalSpent, 2) }}</p>
                    <p style="font-size: 0.75rem; color: var(--vc-text-muted);">{{ $currency }}</p>
                </div>

                {{-- Average Order Value --}}
                <div style="background: var(--vc-bg); border-radius: 12px; box-shadow: var(--vc-shadow); border: 1px solid var(--vc-border); padding: 1.25rem; text-align: center;">
                    <div style="display: flex; align-items: center; justify-content: center; gap: 0.5rem; margin-bottom: 0.75rem;">
                        <div style="width: 40px; height: 40px; border-radius: 10px; background: var(--vc-amber-bg); display: flex; align-items: center; justify-content: center;">
                            <svg style="width: 1.25rem; height: 1.25rem; color: var(--vc-amber);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                        </div>
                    </div>
                    <p style="font-size: 0.8rem; color: var(--vc-text-label); margin-bottom: 0.25rem;">{{ __('Average Order Value') }}</p>
                    <p style="font-size: 1.75rem; font-weight: 700; color: var(--vc-amber);">{{ number_format($avgOrderValue, 2) }}</p>
                    <p style="font-size: 0.75rem; color: var(--vc-text-muted);">{{ $currency }}</p>
                </div>

                {{-- Wallet Balance --}}
                <div style="background: var(--vc-bg); border-radius: 12px; box-shadow: var(--vc-shadow); border: 1px solid var(--vc-border); padding: 1.25rem; text-align: center;">
                    <div style="display: flex; align-items: center; justify-content: center; gap: 0.5rem; margin-bottom: 0.75rem;">
                        <div style="width: 40px; height: 40px; border-radius: 10px; background: var(--vc-pink-bg); display: flex; align-items: center; justify-content: center;">
                            <svg style="width: 1.25rem; height: 1.25rem; color: var(--vc-pink);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                        </div>
                    </div>
                    <p style="font-size: 0.8rem; color: var(--vc-text-label); margin-bottom: 0.25rem;">{{ __('Wallet Balance') }}</p>
                    <p style="font-size: 1.75rem; font-weight: 700; color: var(--vc-pink);">{{ number_format($walletBalance, 2) }} {{ $currency }}</p>
                </div>

                {{-- Abandoned Carts --}}
                <div style="background: var(--vc-bg); border-radius: 12px; box-shadow: var(--vc-shadow); border: 1px solid var(--vc-border); padding: 1.25rem; text-align: center;">
                    <div style="display: flex; align-items: center; justify-content: center; gap: 0.5rem; margin-bottom: 0.75rem;">
                        <div style="width: 40px; height: 40px; border-radius: 10px; background: var(--vc-gray-icon-bg); display: flex; align-items: center; justify-content: center;">
                                    <svg style="width: 2rem; height: 2rem; color: var(--vc-text-muted); margin: 0 auto;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 100 4 2 2 0 000-4z"/></svg>
                        </div>
                    </div>
                    <p style="font-size: 0.8rem; color: var(--vc-text-label); margin-bottom: 0.25rem;">{{ __('Abandoned Carts') }}</p>
                    <p style="font-size: 1.75rem; font-weight: 700; color: var(--vc-text-muted);">{{ number_format($abandonedCart?->sub_total ?? 0, 0) }} {{ $currency }}</p>
                </div>
            </div>
        </div>

        {{-- ==================== Orders History ==================== --}}
        <div style="background: var(--vc-bg); border-radius: 12px; box-shadow: var(--vc-shadow); border: 1px solid var(--vc-border); overflow: hidden; margin-bottom: 1.5rem;">
            <div style="padding: 1.5rem;">
                <h3 style="font-size: 1.15rem; font-weight: 700; color: var(--vc-text); margin-bottom: 1rem;">{{ __('Order History') }}</h3>

                @if($customer->orders->count() > 0)
                    <div style="overflow-x: auto;">
                        <table style="width: 100%; border-collapse: collapse; font-size: 0.875rem;">
                            <thead>
                                <tr style="background: var(--vc-bg-card); border-bottom: 2px solid var(--vc-border);">
                                    <th style="padding: 0.75rem 1rem; text-align: {{ $isRtl ? 'right' : 'left' }}; font-weight: 600; color: var(--vc-text-secondary);">#</th>
                                    <th style="padding: 0.75rem 1rem; text-align: {{ $isRtl ? 'right' : 'left' }}; font-weight: 600; color: var(--vc-text-secondary);">{{ __('Status') }}</th>
                                    <th style="padding: 0.75rem 1rem; text-align: {{ $isRtl ? 'right' : 'left' }}; font-weight: 600; color: var(--vc-text-secondary);">{{ __('Payment') }}</th>
                                    <th style="padding: 0.75rem 1rem; text-align: {{ $isRtl ? 'right' : 'left' }}; font-weight: 600; color: var(--vc-text-secondary);">{{ __('Shipping') }}</th>
                                    <th style="padding: 0.75rem 1rem; text-align: {{ $isRtl ? 'right' : 'left' }}; font-weight: 600; color: var(--vc-text-secondary);">{{ __('Total') }}</th>
                                    <th style="padding: 0.75rem 1rem; text-align: {{ $isRtl ? 'right' : 'left' }}; font-weight: 600; color: var(--vc-text-secondary);">{{ __('Created At') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($customer->orders->sortByDesc('created_at') as $order)
                                    @php
                                        $statusName = $order->status?->orderStatusType?->name ?? __('Unknown');
                                        $statusCode = $order->status?->orderStatusType?->slug ?? '';
                                        $statusColor = match($statusCode) {
                                            'pending' => '#f59e0b',
                                            'reviewed' => '#6366f1',
                                            'preparing' => '#3b82f6',
                                            'prepared' => '#8b5cf6',
                                            'out_for_delivery' => '#0891b2',
                                            'delivered' => '#10b981',
                                            'cancelled', 'rejected', 'denied' => '#ef4444',
                                            'returning', 'returned', 'return_accepted', 'return_rejected', 'return_request_received' => '#f97316',
                                            default => '#6b7280',
                                        };
                                    @endphp
                                    <tr style="border-bottom: 1px solid var(--vc-border-light);">
                                        <td style="padding: 0.75rem 1rem; font-weight: 600; color: var(--vc-indigo);">
                                            <a href="{{ route('filament.admin.resources.orders.edit', $order->id) }}" style="color: var(--vc-indigo); text-decoration: none;">{{ $order->invoice_number }}</a>
                                        </td>
                                        <td style="padding: 0.75rem 1rem;">
                                            <span style="background: {{ $statusColor }}20; color: {{ $statusColor }}; padding: 0.25rem 0.75rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600; white-space: nowrap;">
                                                {{ $statusName }}
                                            </span>
                                        </td>
                                        <td style="padding: 0.75rem 1rem; color: var(--vc-text-secondary);">
                                            <div>{{ $order->paymentMethod?->name ?? '--' }}</div>
                                            @if($order->is_paid)
                                                <span style="color: var(--vc-green-bright); font-size: 0.75rem; font-weight: 500;">{{ __('Paid') }}</span>
                                            @else
                                                <span style="color: var(--vc-red-bright); font-size: 0.75rem; font-weight: 500;">{{ __('Unpaid') }}</span>
                                            @endif
                                        </td>
                                        <td style="padding: 0.75rem 1rem; color: var(--vc-text-secondary);">{{ __('Delivery') }}</td>
                                        <td style="padding: 0.75rem 1rem; font-weight: 600; color: var(--vc-text);">{{ number_format($order->total, 2) }} {{ $currency }}</td>
                                        <td style="padding: 0.75rem 1rem; color: var(--vc-text-label);">{{ $order->created_at?->format('Y-m-d') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div style="text-align: center; padding: 2rem; color: var(--vc-empty-text);">
                        <svg style="width: 3rem; height: 3rem; margin: 0 auto 0.75rem; color: var(--vc-empty-icon);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/></svg>
                        <p style="font-weight: 600;">{{ __('No orders found') }}</p>
                    </div>
                @endif
            </div>
        </div>

         {{-- ==================== Wallet Transactions ==================== --}}
        <div style="background: var(--vc-bg); border-radius: 12px; box-shadow: var(--vc-shadow); border: 1px solid var(--vc-border); overflow: hidden; margin-bottom: 1.5rem;">
            <div style="padding: 1.5rem;">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem;">
                    <h3 style="font-size: 1.15rem; font-weight: 700; color: var(--vc-text);">{{ __('Wallet Transactions') }}</h3>
                    <div style="display: flex; gap: 0.5rem;">
                            {{ $this->depositAction }}
                            {{ $this->withdrawAction }}
                    </div>
                </div>

                @if($customer->walletTransactions->count() > 0)
                    <div style="overflow-x: auto;">
                        <table style="width: 100%; border-collapse: collapse; font-size: 0.875rem;">
                            <thead>
                                <tr style="background: var(--vc-bg-card); border-bottom: 2px solid var(--vc-border);">
                                    <th style="padding: 0.75rem 1rem; text-align: {{ $isRtl ? 'right' : 'left' }}; font-weight: 600; color: var(--vc-text-secondary);">#</th>
                                    <th style="padding: 0.75rem 1rem; text-align: {{ $isRtl ? 'right' : 'left' }}; font-weight: 600; color: var(--vc-text-secondary);">{{ __('Type') }}</th>
                                    <th style="padding: 0.75rem 1rem; text-align: {{ $isRtl ? 'right' : 'left' }}; font-weight: 600; color: var(--vc-text-secondary);">{{ __('Amount') }}</th>
                                    <th style="padding: 0.75rem 1rem; text-align: {{ $isRtl ? 'right' : 'left' }}; font-weight: 600; color: var(--vc-text-secondary);">{{ __('Description') }}</th>
                                    <th style="padding: 0.75rem 1rem; text-align: {{ $isRtl ? 'right' : 'left' }}; font-weight: 600; color: var(--vc-text-secondary);">{{ __('Date') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($customer->walletTransactions->sortByDesc('created_at') as $transaction)
                                    @php
                                        $isDeposit = $transaction->type === \App\Enums\WalletTransactionType::DEPOSIT->value;
                                    @endphp
                                    <tr style="border-bottom: 1px solid var(--vc-border-light);">
                                        <td style="padding: 0.75rem 1rem; color: var(--vc-text-secondary);">{{ $transaction->id }}</td>
                                        <td style="padding: 0.75rem 1rem;">
                                            <span style="background: {{ $isDeposit ? 'var(--vc-green-bg)' : 'var(--vc-red-bg)' }}; color: {{ $isDeposit ? 'var(--vc-green-text)' : 'var(--vc-red-text)' }}; padding: 0.25rem 0.75rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 600;">
                                                {{ $isDeposit ? __('Deposit') : __('Withdraw') }}
                                            </span>
                                        </td>
                                        <td style="padding: 0.75rem 1rem; font-weight: 600; color: {{ $isDeposit ? 'var(--vc-green)' : 'var(--vc-red)' }};">
                                            {{ $isDeposit ? '+' : '-' }}{{ number_format($transaction->amount, 2) }} {{ $currency }}
                                        </td>
                                        <td style="padding: 0.75rem 1rem; color: var(--vc-text-label);">{{ $transaction->description ?? '--' }}</td>
                                        <td style="padding: 0.75rem 1rem; color: var(--vc-text-label);">{{ $transaction->created_at?->format('Y-m-d h:i A') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div style="text-align: center; padding: 2rem; color: var(--vc-empty-text);">
                        <svg style="width: 3rem; height: 3rem; margin: 0 auto 0.75rem; color: var(--vc-empty-icon);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                        <p style="font-weight: 600;">{{ __('No transactions found') }}</p>
                    </div>
                @endif
            </div>
        </div>

        {{-- ==================== Addresses & Wishlist ==================== --}}
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">

            {{-- Saved Addresses --}}
            <div style="background: var(--vc-bg); border-radius: 12px; box-shadow: var(--vc-shadow); border: 1px solid var(--vc-border); padding: 1.5rem;">
                <h3 style="font-size: 1.15rem; font-weight: 700; color: var(--vc-text); margin-bottom: 1rem;">{{ __('Saved Addresses') }}</h3>

                @if($customer->addresses->count() > 0)
                    @foreach($customer->addresses as $address)
                        <div style="border: 1px solid var(--vc-border); border-radius: 10px; padding: 1rem; margin-bottom: 0.75rem; {{ $address->is_default ? 'border-color: var(--vc-violet); background: var(--vc-violet-soft);' : '' }}">
                            @if($address->is_default)
                                <span style="background: var(--vc-violet); color: white; padding: 0.15rem 0.5rem; border-radius: 9999px; font-size: 0.7rem; font-weight: 600; margin-bottom: 0.5rem; display: inline-block;">{{ __('Default') }}</span>
                            @endif
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.25rem; font-size: 0.85rem;">
                                <div>
                                    <span style="color: var(--vc-text-label);">{{ __('Country') }}:</span>
                                    <span style="color: var(--vc-text); font-weight: 500;">{{ $address->country?->name ?? '--' }}</span>
                                </div>
                                <div>
                                    <span style="color: var(--vc-text-label);">{{ __('City') }}:</span>
                                    <span style="color: var(--vc-text); font-weight: 500;">{{ $address->city?->name ?? '--' }}</span>
                                </div>
                                <div>
                                    <span style="color: var(--vc-text-label);">{{ __('Area') }}:</span>
                                    <span style="color: var(--vc-text); font-weight: 500;">{{ $address->area?->name ?? '--' }}</span>
                                </div>
                                <div>
                                    <span style="color: var(--vc-text-label);">{{ __('Street') }}:</span>
                                    <span style="color: var(--vc-text); font-weight: 500;">{{ $address->street_name ?? '--' }}</span>
                                </div>
                                @if($address->building_name)
                                    <div>
                                        <span style="color: var(--vc-text-label);">{{ __('Building') }}:</span>
                                        <span style="color: var(--vc-text); font-weight: 500;">{{ $address->building_name }}</span>
                                    </div>
                                @endif
                                @if($address->apartment_number)
                                    <div>
                                        <span style="color: var(--vc-text-label);">{{ __('Apartment') }}:</span>
                                        <span style="color: var(--vc-text); font-weight: 500;">{{ $address->apartment_number }}</span>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                @else
                    <div style="text-align: center; padding: 2rem; color: var(--vc-empty-text);">
                        <svg style="width: 2.5rem; height: 2.5rem; margin: 0 auto 0.5rem; color: var(--vc-empty-icon);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <p style="font-weight: 600;">{{ __('No addresses found') }}</p>
                    </div>
                @endif
            </div>

            {{-- Wishlist --}}
            <div style="background: var(--vc-bg); border-radius: 12px; box-shadow: var(--vc-shadow); border: 1px solid var(--vc-border); padding: 1.5rem;">
                <h3 style="font-size: 1.15rem; font-weight: 700; color: var(--vc-text); margin-bottom: 1rem;">{{ __('Wishlist') }}</h3>

                @if($customer->wishlist->count() > 0)
                    @foreach($customer->wishlist as $item)
                        <div style="display: flex; align-items: center; gap: 0.75rem; border: 1px solid var(--vc-border); border-radius: 10px; padding: 0.75rem; margin-bottom: 0.5rem;">
                            <img src="{{ storage_image($item->product?->image) }}" alt="{{ $item->product?->name }}"
                                 style="width: 50px; height: 50px; border-radius: 8px; object-fit: cover; border: 1px solid var(--vc-border);">
                            <div style="flex: 1;">
                                <p style="font-weight: 600; color: var(--vc-text); font-size: 0.875rem; margin-bottom: 0.15rem;">{{ $item->product?->name ?? '--' }}</p>
                                <p style="font-size: 0.8rem; color: var(--vc-text-label);">{{ number_format($item->product?->price ?? 0, 2) }} {{ $currency }}</p>
                            </div>
                        </div>
                    @endforeach
                @else
                    <div style="text-align: center; padding: 2rem; color: var(--vc-empty-text);">
                        <svg style="width: 2.5rem; height: 2.5rem; margin: 0 auto 0.5rem; color: var(--vc-empty-icon);" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
                        <p style="font-weight: 600;">{{ __('Wishlist is empty') }}</p>
                    </div>
                @endif
            </div>
        </div>

    </div>
</x-filament-panels::page>
