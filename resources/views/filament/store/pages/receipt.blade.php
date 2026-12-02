@php
    $store = \App\Models\Setting::current();
    $renderStorePolicy = static function (mixed $content): string {
        if (blank($content)) {
            return '';
        }

        try {
            return is_array($content)
                ? (new \Tiptap\Editor(['content' => $content]))->getHTML()
                : (string) $content;
        } catch (\Throwable) {
            return is_array($content) ? '' : (string) $content;
        }
    };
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
    $storeName = $store?->name ?? '';
    $address = $order->deliveryAddress();
    $couponDiscount = (float) ($order->coupon_discount ?? 0);
    $paidFromWallet = (float) ($order->paid_from_wallet ?? 0);
    $invoiceTotal = max(0, (float) ($order->total ?? 0) - $paidFromWallet);
    $refundPolicyHtml = $renderStorePolicy($store?->refund_policy);
    $policyItems = collect([
        $store?->has_return_policy && $store?->return_days
            ? __('Return is available for :days days from delivery.', ['days' => $store->return_days])
            : null,
        $store?->has_replacement_policy && $store?->replace_days
            ? __('Replacement is available for :days days from delivery.', ['days' => $store->replace_days])
            : null,
    ])->filter();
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
    <!--    internet explorer compatibility meta-->
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <!--    first mobile meta-->
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $order->invoice_number }} - {{ $storeName }}</title>
    @if ($storeLogo)
        <!-- icon -->
        <link rel="shortcut icon" href="{{ $storeLogo }}">
    @endif
    <!--    bootstrap-->
    <link rel="stylesheet" href="/filament/orders/receipt/css/{{ app()->getLocale() === 'ar' ? 'bootstrap-arabic.min.css' : 'bootstrap.min.css' }}">
    <!--    fontawesome-->
    <link rel="stylesheet" href="/filament/orders/receipt/css/font-awesome.min.css">
    <!--	opensasn fonts-->
    <link href="https://fonts.googleapis.com/css?family=Cairo" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@700&amp;display=swap" rel="stylesheet">

    <!--    my stylesheet-->
    <link rel="stylesheet" href="/filament/orders/receipt/css/style.css?v=2.0">
    <style>
        .store-logo-box {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 70px;
            height: 70px;
            padding: 8px;
            background-color: #000 !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
            border: 1px solid #000;
            border-radius: 4px;
        }

        .store-logo-box img {
            display: block;
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }

        .receipt-logo-column {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            padding-left: 0;
            margin-top: 12px;
        }

        .store-brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            direction: ltr;
        }

        .store-brand-name {
            margin: 0;
            direction: auto;
            font-weight: 700;
        }

        .invoice-download-button {
            display: inline-block;
            padding: 10px 24px;
            border: 0;
            border-radius: 6px;
            color: #fff !important;
            font-weight: 700;
            cursor: pointer;
        }

        .bill h3.special,
        .bill h3.new-special,
        .bill .new-div h3.special,
        .bill .new-total h4.special {
            color: var(--invoice-color) !important;
        }

        .bill .bottom-footer {
            background: transparent !important;
            margin-top: 40px;
        }

        @media (max-width: 767px) {
            .bill {
                padding: 20px 0;
                overflow: visible;
            }

            .bill > .container {
                width: 100%;
                padding-inline: 12px;
            }

            .bill .order-info > .row > [class*="col-"],
            .bill .export > .row > [class*="col-"],
            .bill .new-div > .row > [class*="col-"] {
                float: none;
                width: 100%;
                margin-left: 0;
            }

            .receipt-logo-column {
                justify-content: flex-start;
                padding-inline: 15px;
            }

            .store-brand {
                width: 100%;
                justify-content: flex-start;
            }

            .store-logo-box {
                width: 56px;
                height: 56px;
            }

            .bill .new-table {
                display: block;
                width: 100%;
                overflow-x: auto;
                white-space: nowrap;
                -webkit-overflow-scrolling: touch;
            }

            .bill h3.special,
            .bill h3.new-special,
            .bill .new-total h4.special {
                font-size: 21px;
            }

            .bill .export .row h3,
            .bill .new-div h3,
            .bill .new-total h3 {
                font-size: 15px;
                overflow-wrap: anywhere;
            }

            .receipt-address-label {
                width: 25%;
            }

            .receipt-address-label h3 {
                white-space: nowrap;
                overflow-wrap: normal;
                word-break: keep-all;
            }

            .receipt-address-value {
                width: 75%;
            }

            .invoice-summary-list li {
                gap: 10px;
            }

            .invoice-download-button {
                width: 100%;
            }
        }

        @media print {
            .no-print {
                display: none !important;
            }
        }

        .invoice-summary-list {
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .invoice-summary-list li {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            padding: 4px 0;
        }

        .invoice-summary-list h3 {
            margin: 0;
        }

        .invoice-summary-list .price {
            direction: ltr;
            white-space: nowrap;
            text-align: left;
        }

        .invoice-summary-list .discount-row h3,
        .invoice-summary-list .wallet-row h3 {
            color: #198754;
        }

        .invoice-summary-list .list-total {
            margin-top: 6px;
            padding-top: 8px;
            border-top: 1px solid #ccc;
        }
    </style>
</head>
<!--[if lt IE 9]>
<script src="/filament/orders/receipt/js/html5shiv.min.js"></script>
<script src="/filament/orders/receipt/js/respond.min.js"></script>z
<![endif]-->

<body dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">



<!-- start bill -->
<div class="bill riyal-symbol" style="--invoice-color: {{ $store?->theme_color ?: '#0da487' }}">
    <div class="container">
        <div class="order-info">
            <div class="row">

                <div class="col-sm-6 col-xs-6">

                    <div class="row">
                        <div class="col-sm-5 col-xs-5">
                            <h4 class="bill-bold">
                                {{ __('Invoice Number') }}
                            </h4>
                        </div>
                        <div class="col-sm-6 col-xs-6">
                            <h4 class="">  <span style="margin-right: 10px;">
                             {{$order->invoice_number }}
                          </span></h4>
                        </div>

                    </div>




                    <div class="row">
                        <div class="col-sm-5 col-xs-5">
                            <h4 class="bill-bold">
                                {{ __('Order Date') }}
                            
                            </h4>
                        </div>
                        <div class="col-sm-6 col-xs-6">
                            <h4 class="">  <span style="margin-right: 10px;">
                            {{ $order->created_at }}
                          </span></h4>
                        </div>

                    </div>
                    {{-- <div class="row">
                        <div class="col-sm-5 col-xs-5">
                            <h4 class="bill-bold">
                                <!-- @if(request('type') != null && request('type') == "order") -->
                                <!-- تاريخ طباعة الطلب   -->
                                <!-- @else -->
                                تاريخ الطباعة
                                <!-- @endif -->

                            </h4>

                        </div>
                        <div class="col-sm-6 col-xs-6">
                            <h4> <span style="margin-right: 10px;">
                           {{ now() }}
                           </span></h4>
                        </div>
                    </div> --}}
                </div>
                <div class="col-sm-4 col-sm-offset-2 col-xs-6 receipt-logo-column">
                    <div class="store-brand">
                        @if ($storeLogo)
                            <span class="store-logo-box">
                                <img src="{{ $storeLogo }}" alt="{{ $storeName }}">
                            </span>
                        @endif
                        <h3 class="store-brand-name">{{ $storeName }}</h3>
                    </div>
                </div>
            </div>

            <hr>

            <div class="export">
                <h3 class="special">
                    <!-- @if(request('type') != null && request('type') == "order") -->
                    {{ __('Order To') }}
                    <!-- @else -->
                    <!-- فاتورة الي    -->
                    <!-- @endif  -->
                </h3>
                <div class="row">
                    <div class="col-sm-6 col-xs-6" style="border-left: 1px solid #ccc">
                        <div class="row">

                            <div class="col-sm-4 col-xs-4">
                                <h3 class="bill-bold">{{ __('Customer Name') }}</h3>
                            </div>
                            <div class="col-sm-8 col-xs-8">
                                <h3>
                                    {{ $order->deliveryCustomer()?->full_name }}
                                </h3>
                            </div>

                        </div>
                    </div>
                    @if($order->is_store_pickup)
                    <div class="col-xs-6" style="border-inline-start: 1px solid #ccc">
                        <div class="row">
                            <div class="col-xs-4">
                                <h3 class="bill-bold">{{ __('Fulfilment Method') }}</h3>
                            </div>
                            <div class="col-xs-8">
                                <h3>{{ __('Pickup from Store') }}</h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-xs-6">
                        <div class="row">
                            <div class="col-xs-4">
                                <h3 class="bill-bold">{{ __('Mobile Number') }}</h3>
                            </div>
                            <div class="col-xs-8">
                                <h3>{{ $order->deliveryCustomer()?->phone ?? '' }}</h3>
                            </div>
                        </div>
                    </div>
                    @else
                    <div class="col-xs-6" style="border-inline-start: 1px solid #ccc">
                        <div class="row">

                            <div class="col-xs-4">
                                <h3 class="bill-bold">{{ __('Country') }}</h3>
                            </div>
                            <div class="col-xs-8">
                                <h3 style="direction: ltr; text-align:right">
                                    {{ $address?->country?->name }}
                                </h3>
                            </div>
                        </div>

                    </div>
                    <div class="col-xs-6" style="border-inline-start: 1px solid #ccc">
                        <div class="row">

                            <div class="col-xs-4">
                                <h3 class="bill-bold">{{ __('City') }}</h3>
                            </div>
                            <div class="col-xs-8">
                                <h3>
                                    {{ $address?->city?->name }}
                                </h3>
                            </div>
                        </div>
                    </div>

                    <div class="col-xs-6">
                        <div class="row">

                            <div class="col-xs-4">
                                <h3 class="bill-bold">{{ __('Street') }}</h3>
                            </div>
                            <div class="col-xs-8">
                                <h3> {{$address?->street_name ?? ''}} </h3>
                            </div>
                        </div>
                    </div>





                    <!-- {{-- @if($order->customer_address_id != null) --}} -->


                    <div class="col-xs-6" style="border-inline-start: 1px solid #ccc">
                        <div class="row">

                            <div class="col-xs-4">
                                <h3 class="bill-bold">{{ __('Area') }}</h3>
                            </div>
                            <div class="col-xs-8">
                                <h3> {{$address?->area?->name ?? ''}} </h3>
                            </div>
                        </div>

                    </div>


                    <div class="col-xs-6">
                        <div class="row">

                            <div class="col-xs-4">
                                <h3 class="bill-bold">{{ __('Mobile Number') }}</h3>
                            </div>
                            <div class="col-xs-8">
                                <h3>  {{ $order->deliveryCustomer()?->phone ?? ''}} </h3>
                            </div>
                        </div>
                    </div>
                    @if($address?->building_name || $address?->apartment_number || $address?->floor_number)
                    <div class="col-xs-6" style="border-inline-start: 1px solid #ccc">
                        <div class="row">
                            <div class="col-xs-4">
                                <h3 class="bill-bold">{{ __('Address Details') }}</h3>
                            </div>
                            <div class="col-xs-8">
                                <h3>
                                    {{ collect([$address?->building_name, $address?->apartment_number ? __('Apartment').' '.$address->apartment_number : null, $address?->floor_number ? __('Floor').' '.$address->floor_number : null])->filter()->implode(' - ') }}
                                </h3>
                            </div>
                        </div>
                    </div>
                    @endif
                    @if($addressParts)
                    <div class="col-xs-12">
                        <div class="row">
                            <div class="col-xs-2 receipt-address-label">
                                <h3 class="bill-bold">{{ __('Address') }}</h3>
                            </div>
                            <div class="col-xs-10 receipt-address-value">
                                <h3>{{ $addressParts }}</h3>
                            </div>
                        </div>
                    </div>
                    @endif
                    @endif


                    <!-- {{-- @endif --}} -->

                </div>
            </div>

            <table class="table table-hover table-striped new-table">
                <thead>
                <tr>
                    <th>#</th>
                    <th>{{ __('Item / Product') }}</th>
                    <th>{{ __('Quantity') }}</th>
                    <th>{{ __('Product Price') }}</th>
                    <th>{{ __('Product Discount') }}</th>
                    <th>{{ __('Tax %') }}</th>
                    <!-- {{-- <th>ضريبة</th> --}} -->
                    <th>{{ __('Amount') }}</th>
                </tr>
                </thead>
                <tbody>
                @if(isset($order->orderItems))
                    @foreach($order->orderItems as $key=>$item)
                    @php
                        $additionsUnitTotal = (float) ($item->orderItemAdditions?->sum('price') ?? 0);
                        $additionsTotal = $additionsUnitTotal * (float) $item->quantity;
                        $itemUnitPrice = (float) $item->price + $additionsUnitTotal;
                        $itemDiscount = (float) ($item->total_discount ?? 0);

                        if ($itemDiscount <= 0) {
                            $itemDiscount = max(0, ((float) $item->price - (float) $item->final_price) * (float) $item->quantity);
                        }

                        $itemLineTotal = (float) ($item->total ?? 0) + $additionsTotal;
                    @endphp
                    <tr>
                        <td>{{$key+1}}</td>
                        <td>
                            {{$item->productOptionCombination?->product_name_with_options_names ?? $item->product?->name ?? __('Product') }}
                            @if($item->orderItemAdditions && $item->orderItemAdditions->count() > 0)
                                <br>+
                                @foreach($item->orderItemAdditions as $addition)
                                    {{$addition->productAddition?->addition?->name}},
                                @endforeach
                            @endif
                        </td>
                        <td>{{ $item->quantity }}</td>
                        <td>{{ number_format($itemUnitPrice, 2) }}</td>
                        <td>{{ number_format($itemDiscount, 2) }}</td>
                        <td>{{ number_format($item->order->tax *100 ?? 0, 0) }}</td>
                        <td>{{ number_format($itemLineTotal, 2) }} {{ store_currency_label() }}</td>
                    </tr>
                    @endforeach
                @endif
                </tbody>
            </table>

            <div class="row">

                <div class="col-xs-5 col-sm-2">
                    <h3 class="quantity-h">{{ __('Items Count') }}</h3>
                </div>
                <div class="col-xs-7 col-sm-8">
                    <h3>{{$order->orderItems->count()}} </h3>
                </div>
            </div>
            <div class="new-div">
                <h3 class="special">{{ __('Payment and Delivery Details') }}</h3>

                <div class="row">
                    <div class="col-xs-5">
                        <div class="row">
                            <div class="col-xs-5 col-sm-5">
                                <h3 class="bill-bold">{{ __('Payment Method') }}</h3>
                            </div>
                            <div class="col-xs-7 col-sm-7">
                                <h3>
                                    {{ $order->paymentMethod?->name ?? __('Wallet') }}
                                </h3>
                            </div>
                        </div>
                    </div>
                    <div class="col-xs-7" style="border-inline-start: 1px solid #ccc">
                        <div class="row">
                            <!-- @if($order->shipment_id != null) -->
                            <div class="col-xs-5 col-sm-6">
                                <h3 class="bill-bold">{{ __('Expected Delivery Time') }}</h3>
                            </div>
                            <div class="col-xs-7 col-sm-6">
                                <h3>{{ __('Coordinated with the store') }}</h3>
                            </div>
                            <!-- @endif -->
                        </div>
                    </div>



                </div>
            </div>

            <hr>


            <div class="new-total">

                <div class="" style=" break-inside: avoid;">
                    <h4 class="special">
                        <!-- @if(request('type') != null && request('type') == "order") -->
                        <!-- تفاصيل الطلب  -->
                        <!-- @else -->
                        {{ __('Invoice Details') }}
                        <!-- @endif  -->
                    </h4>
                    <ul class="invoice-summary-list">
                        <li>
                            <h3>{{ (float) ($order->tax ?? 0) > 0 ? __('Products value excluding VAT') : __('Products value') }}</h3>
                            <h3 class="price">{{ number_format($order->sub_total_without_tax ?? 0, 2) }} {{ store_currency_label() }}</h3>
                        </li>
                        @if((float) ($order->tax ?? 0) > 0)
                            <li>
                                <h3>{{ __('VAT') }} ({{ number_format($order->tax_rate ?? 0, 2) }}%)</h3>
                                <h3 class="price">{{ number_format($order->vat ?? 0, 2) }} {{ store_currency_label() }}</h3>
                            </li>
                        @endif
                        <li>
                            <h3>{{ __('Delivery') }}</h3>
                            <h3 class="price">{{ number_format($order->delivery_cost_without_tax ?? 0, 2) }} {{ store_currency_label() }}</h3>
                        </li>
                        @if($couponDiscount > 0)
                            <li class="discount-row">
                                <h3>{{ __('Coupon') }}</h3>
                                <h3 class="price">-{{ number_format($couponDiscount, 2) }} {{ store_currency_label() }}</h3>
                            </li>
                        @endif
                        @if($paidFromWallet > 0)
                            <li class="wallet-row">
                                <h3>{{ __('Paid from wallet') }}</h3>
                                <h3 class="price">-{{ number_format($paidFromWallet, 2) }} {{ store_currency_label() }}</h3>
                            </li>
                        @endif
                        @if((float) ($order->cod ?? 0) > 0)
                            <li>
                                <h3>{{ __('Cash on Delivery') }}</h3>
                                <h3 class="price">{{ number_format($order->cod ?? 0, 2) }} {{ store_currency_label() }}</h3>
                            </li>
                        @endif
                        <li class="list-total">
                            <h3 class="bill-bold">{{ __('Grand Total') }}</h3>
                            <h3 class="bill-bold price">{{ number_format($invoiceTotal, 2) }} {{ store_currency_label() }}</h3>
                        </li>
                    </ul>
                </div>
                <hr>
                <div class="clearfix"></div>
                <div style=" break-inside: avoid;">

                    <h3 class="bill-bold special new-special">
                        {{ __('Return and Replacement Policy') }}
                    </h3>
                    @if(filled(trim(strip_tags($refundPolicyHtml))))
                        {!! $refundPolicyHtml !!}
                    @elseif($policyItems->isNotEmpty())
                        <ul>
                            @foreach($policyItems as $policyItem)
                                <li>{{ $policyItem }}</li>
                            @endforeach
                        </ul>
                    @endif
                    <div class="bottom-footer text-center">
                        <button type="button" onclick="window.print()" class="invoice-download-button no-print" style="background-color: {{ $store?->theme_color ?: '#0da487' }}">
                            <i class="fa fa-download"></i> {{ __('Download Invoice PDF') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>


    <script src="/filament/orders/receipt/js/html5shiv.min.js"></script>
    <script src="/filament/orders/receipt/js/jquery-1.12.3.min.js"></script>
    <script src="/filament/orders/receipt/js/bootstrap.min.js"></script>
    <script src="/filament/orders/receipt/js/main.js"></script>
</body>

</html>
