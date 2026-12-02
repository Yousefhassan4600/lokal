<div style="padding: 0.5rem;">
    @if($customer)
        <div style="background: linear-gradient(135deg, #eff6ff, #e0e7ff); border: 1px solid #bfdbfe; padding: 1.5rem; border-radius: 12px; margin-bottom: 1.5rem;">
            <div style="display: flex; align-items: center; margin-bottom: 1rem;">
                <div style="width: 32px; height: 32px; background: #3b82f6; border-radius: 8px; display: flex; align-items: center; justify-content: center; margin-inline-end: 0.75rem;">
                    <svg style="width: 20px; height: 20px; color: white;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                </div>
                <h3 style="font-weight: 700; font-size: 1.1rem; color: #1e3a8a;">{{ __('Customer Information') }}</h3>
            </div>
            <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 1rem;">
                <div>
                    <label style="display: block; font-size: 0.75rem; font-weight: 600; color: #1e40af; margin-bottom: 0.25rem;">{{ __('Name') }}</label>
                    <p style="font-size: 0.875rem; color: #1e3a8a; background: rgba(255,255,255,0.6); border-radius: 8px; padding: 0.5rem 0.75rem; border: 1px solid #bfdbfe;">{{ $customer->full_name ?? __('N/A') }}</p>
                </div>
                <div>
                    <label style="display: block; font-size: 0.75rem; font-weight: 600; color: #1e40af; margin-bottom: 0.25rem;">{{ __('Phone') }}</label>
                    <p style="font-size: 0.875rem; color: #1e3a8a; background: rgba(255,255,255,0.6); border-radius: 8px; padding: 0.5rem 0.75rem; border: 1px solid #bfdbfe; font-family: monospace;">{{ $customer->phone ?? __('N/A') }}</p>
                </div>
                <div style="grid-column: span 2;">
                    <label style="display: block; font-size: 0.75rem; font-weight: 600; color: #1e40af; margin-bottom: 0.25rem;">{{ __('Email') }}</label>
                    <p style="font-size: 0.875rem; color: #1e3a8a; background: rgba(255,255,255,0.6); border-radius: 8px; padding: 0.5rem 0.75rem; border: 1px solid #bfdbfe; font-family: monospace;">{{ $customer->email ?? __('N/A') }}</p>
                </div>
            </div>
        </div>
    @endif

    @if($address)
        <div style="background: linear-gradient(135deg, #ecfdf5, #d1fae5); border: 1px solid #6ee7b7; padding: 1.5rem; border-radius: 12px;">
            <div style="display: flex; align-items: center; margin-bottom: 1rem;">
                <div style="width: 32px; height: 32px; background: #10b981; border-radius: 8px; display: flex; align-items: center; justify-content: center; margin-inline-end: 0.75rem;">
                    <svg style="width: 20px; height: 20px; color: white;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </div>
                <h3 style="font-weight: 700; font-size: 1.1rem; color: #065f46;">{{ __('Delivery Address') }}</h3>
            </div>
            <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 1rem;">
                <div>
                    <label style="display: block; font-size: 0.75rem; font-weight: 600; color: #047857; margin-bottom: 0.25rem;">{{ __('Country') }}</label>
                    <p style="font-size: 0.875rem; color: #065f46; background: rgba(255,255,255,0.6); border-radius: 8px; padding: 0.5rem 0.75rem; border: 1px solid #6ee7b7;">{{ $address->country?->name ?? __('N/A') }}</p>
                </div>
                <div>
                    <label style="display: block; font-size: 0.75rem; font-weight: 600; color: #047857; margin-bottom: 0.25rem;">{{ __('City') }}</label>
                    <p style="font-size: 0.875rem; color: #065f46; background: rgba(255,255,255,0.6); border-radius: 8px; padding: 0.5rem 0.75rem; border: 1px solid #6ee7b7;">{{ $address->city?->name ?? __('N/A') }}</p>
                </div>
                <div>
                    <label style="display: block; font-size: 0.75rem; font-weight: 600; color: #047857; margin-bottom: 0.25rem;">{{ __('Area') }}</label>
                    <p style="font-size: 0.875rem; color: #065f46; background: rgba(255,255,255,0.6); border-radius: 8px; padding: 0.5rem 0.75rem; border: 1px solid #6ee7b7;">{{ $address->area?->name ?? __('N/A') }}</p>
                </div>
                {{-- <div>
                    <label style="display: block; font-size: 0.75rem; font-weight: 600; color: #047857; margin-bottom: 0.25rem;">{{ __('State') }}</label>
                    <p style="font-size: 0.875rem; color: #065f46; background: rgba(255,255,255,0.6); border-radius: 8px; padding: 0.5rem 0.75rem; border: 1px solid #6ee7b7;">{{ $address->state?->name ?? __('N/A') }}</p>
                </div> --}}
                <div style="grid-column: span 2;">
                    <label style="display: block; font-size: 0.75rem; font-weight: 600; color: #047857; margin-bottom: 0.25rem;">{{ __('Address Named') }}</label>
                    <p style="font-size: 0.875rem; color: #065f46; background: rgba(255,255,255,0.6); border-radius: 8px; padding: 0.5rem 0.75rem; border: 1px solid #6ee7b7;">{{ $address->national_address ?? __('N/A') }} ({{ __($address->address_type?->name ?? '') }})</p>
                </div>
                <div style="grid-column: span 2;">
                    <label style="display: block; font-size: 0.75rem; font-weight: 600; color: #047857; margin-bottom: 0.25rem;">{{ __('Street Name') }}</label>
                    <p style="font-size: 0.875rem; color: #065f46; background: rgba(255,255,255,0.6); border-radius: 8px; padding: 0.5rem 0.75rem; border: 1px solid #6ee7b7;">{{ $address->street_name ?? __('N/A') }}</p>
                </div>
                <div>
                    <label style="display: block; font-size: 0.75rem; font-weight: 600; color: #047857; margin-bottom: 0.25rem;">{{ __('Building Number') }}</label>
                    <p style="font-size: 0.875rem; color: #065f46; background: rgba(255,255,255,0.6); border-radius: 8px; padding: 0.5rem 0.75rem; border: 1px solid #6ee7b7; font-family: monospace;">{{ $address->building_name ?? __('N/A') }}</p>
                </div>
                      @if($address->floor_number)
                    <div>
                        <label style="display: block; font-size: 0.75rem; font-weight: 600; color: #047857; margin-bottom: 0.25rem;">{{ __('Floor Number') }}</label>
                        <p style="font-size: 0.875rem; color: #065f46; background: rgba(255,255,255,0.6); border-radius: 8px; padding: 0.5rem 0.75rem; border: 1px solid #6ee7b7; font-family: monospace;">{{ $address->floor_number }}</p>
                    </div>
                @endif
                @if($address->apartment_number)
                    <div>
                        <label style="display: block; font-size: 0.75rem; font-weight: 600; color: #047857; margin-bottom: 0.25rem;">{{ __('Apartment Number') }}</label>
                        <p style="font-size: 0.875rem; color: #065f46; background: rgba(255,255,255,0.6); border-radius: 8px; padding: 0.5rem 0.75rem; border: 1px solid #6ee7b7; font-family: monospace;">{{ $address->apartment_number }}</p>
                    </div>
                @endif
                @if($address->postal_code)
                    <div>
                        <label style="display: block; font-size: 0.75rem; font-weight: 600; color: #047857; margin-bottom: 0.25rem;">{{ __('Postal Code') }}</label>
                        <p style="font-size: 0.875rem; color: #065f46; background: rgba(255,255,255,0.6); border-radius: 8px; padding: 0.5rem 0.75rem; border: 1px solid #6ee7b7; font-family: monospace;">{{ $address->postal_code }}</p>
                    </div>
                @endif
                @if($address->notes)
                    <div style="grid-column: span 2;">
                        <label style="display: block; font-size: 0.75rem; font-weight: 600; color: #047857; margin-bottom: 0.25rem;">{{ __('Notes') }}</label>
                        <p style="font-size: 0.875rem; color: #065f46; background: rgba(255,255,255,0.6); border-radius: 8px; padding: 0.5rem 0.75rem; border: 1px solid #6ee7b7; min-height: 2.5rem; line-height: 1.6;">{{ $address->notes }}</p>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>