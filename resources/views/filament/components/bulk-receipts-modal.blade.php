<div style="padding: 0.5rem; display: flex; flex-direction: column; gap: 1.5rem;">
    {{-- Summary Banner --}}
    <div style="background: linear-gradient(135deg, #fff7ed, #ffedd5); border: 1px solid #fdba74; padding: 1.25rem; border-radius: 12px;">
        <div style="display: flex; align-items: center; gap: 0.75rem;">
            <div style="width: 44px; height: 44px; background: #ea580c; border-radius: 10px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                <svg style="width: 22px; height: 22px; color: white;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
            </div>
            <div>
                <h3 style="font-weight: 700; font-size: 1.1rem; color: #9a3412; margin: 0;">{{ __('Print Invoices') }}</h3>
                <p style="font-size: 0.85rem; color: #ea580c; margin: 0.25rem 0 0 0;">{{ __(':total orders selected', ['total' => $totalCount]) }}</p>
            </div>
        </div>
    </div>

    {{-- Count Card --}}
    <div style="display: flex; justify-content: center;">
        <div style="position: relative; overflow: hidden; padding: 1.5rem 2.5rem; border-radius: 12px; background: linear-gradient(135deg, #ecfdf5, #d1fae5); border: 2px solid #6ee7b7; text-align: center;">
            <div style="position: absolute; top: -16px; right: -16px; width: 80px; height: 80px; background: rgba(16,185,129,0.1); border-radius: 50%;"></div>
            <div style="position: relative; display: flex; flex-direction: column; align-items: center; gap: 0.75rem;">
                <div style="width: 48px; height: 48px; background: #10b981; border-radius: 12px; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 12px rgba(16,185,129,0.3);">
                    <svg style="width: 26px; height: 26px; color: white;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                <div>
                    <span style="display: block; font-size: 2.25rem; font-weight: 900; color: #065f46; line-height: 1;">{{ $totalCount }}</span>
                    <span style="display: block; font-size: 0.75rem; font-weight: 700; color: #047857; text-transform: uppercase; letter-spacing: 0.05em; margin-top: 0.25rem;">{{ __('Invoices Ready') }}</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Info Note --}}
    <div style="background: linear-gradient(135deg, #eff6ff, #dbeafe); border: 1px solid #93c5fd; border-radius: 10px; padding: 1rem;">
        <div style="display: flex; align-items: center; gap: 0.5rem;">
            <svg style="width: 18px; height: 18px; color: #2563eb; flex-shrink: 0;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <p style="font-size: 0.8rem; color: #1e40af; margin: 0;">{{ __('All invoices will be displayed on a single page, one under each other, with page breaks for printing.') }}</p>
        </div>
    </div>

    {{-- Action Button --}}
    <div style="padding-top: 0.5rem;">
        <a href="{{ route('orders.bulk-receipts', ['orders' => implode(',', $orderIds)]) }}"
           target="_blank"
           style="display: flex; align-items: center; justify-content: center; width: 100%; font-weight: 700; text-decoration: none; border-radius: 12px; gap: 0.75rem; padding: 0.875rem 1.5rem; font-size: 1rem; color: white; background: linear-gradient(135deg, #ea580c, #c2410c); box-shadow: 0 4px 14px rgba(234,88,12,0.35); transition: all 0.2s ease;"
           onmouseover="this.style.background='linear-gradient(135deg, #c2410c, #9a3412)'; this.style.boxShadow='0 6px 20px rgba(234,88,12,0.45)'; this.style.transform='translateY(-1px)';"
           onmouseout="this.style.background='linear-gradient(135deg, #ea580c, #c2410c)'; this.style.boxShadow='0 4px 14px rgba(234,88,12,0.35)'; this.style.transform='translateY(0)';">
            <svg style="width: 22px; height: 22px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
            </svg>
            <span>{{ __('Open Invoices in New Tab') }}</span>
            <svg style="width: 18px; height: 18px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
            </svg>
        </a>
    </div>
</div>
