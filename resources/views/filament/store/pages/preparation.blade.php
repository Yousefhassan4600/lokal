<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <!--    internet explorer compatibility meta-->
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <!--    first mobile meta-->
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>NAFUD</title>
    <!-- icon -->
    <link rel="shortcut icon" href="/filament/orders/bill/images/favicon.png">
    <!--    bootstrap-->
    <link rel="stylesheet" href="/filament/orders/bill/css/bootstrap-arabic.min.css">
    <link rel="stylesheet" href="/filament/orders/bill/css/owl.carousel.min.css">
    <!--    fontawesome-->
    <link rel="stylesheet" href="/filament/orders/bill/css/font-awesome.min.css">
    <!--	opensasn fonts-->
    <link href="https://fonts.googleapis.com/css?family=Cairo" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@700&amp;display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/assets/owl.carousel.min.css">
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/assets/owl.theme.default.min.css">
    <!--    my stylesheet-->
    <link rel="stylesheet" href="/filament/orders/receipt/css/style.css?v=1.0">
</head>
<!--[if lt IE 9]>
<script src="js/html5shiv.min.js"></script>
<script src="js/respond.min.js"></script>
<![endif]-->

<body>
<!-- start bill -->
<div class="bill">

    <div class="container">
        <button onclick="window.print()" class="print center-block"><i class="fa fa-print"></i> طباعة</button>

        <div class="bill-list">
            <div class="row">

                <div class="col-sm-6 col-xs-6">
                    <img src="/frontend/images/logo-ar.png" alt="">
                    {{-- <h5>nafud.com</h5> --}}
                    <h4>الرقم الضريبي : 310385985200003</h4>
                </div>
                <div class="col-sm-6 col-xs-6">
                    @if(isset($order->id))
                        <img class="qr-square" src="/filament/orders/receipt/images/download.png" alt="QR Code">
                    @endif
                </div>
            </div>
        </div>
        <div class="bill-list">
            <div class="row">
                <div class="col-sm-6 col-xs-6">
                    <h4>الرقم الضريبي: <span class="bill-bold"> 310385985200003</span></h4>
                    <span class="qr-num">{{$order->invoice_number}}</span>
                </div>
                <div class="col-sm-6 col-xs-6">
                    <div class="bill-left">

                        <h4>تاريخ الطلب : <span style="margin-right: 10px;">{{$order->created_at}}</span></h4>
                        <h4> تاريخ طباعةالفاتوره : <span style="margin-right: 10px;">{{ \Carbon\Carbon::now()}}</span>
                        </h4>

                    </div>
                </div>
            </div>
        </div>

        <table class="table table-hover">
            <thead>
            <tr>
                <th style="width: 40%">رمز المنتج</th>
                <th>المنتجات</th>
                <th>السعر ( شامل الضريبة )</th>
                <th>الكمية</th>
                <th>الاجمالى</th>
            </tr>
            </thead>
            <tbody>
            @if(isset($order->orderItems))
                @foreach($order->orderItems as $key=>$item)
                    <tr>
                        <th style="width: 20%; padding-bottom: 40px">
                            <img src="/filament/orders/receipt/images/download.png" class="img-responsive center-block" style="width: 40%" alt="Product QR">
                            <span style="text-align:center; display:block;">{{$item->id}}</span>
                        </th>
                        <td>
                            {{$item->productOptionCombination?->product_name_with_options_names ?? $item->product?->name ?? __('Product') }}
                            @if($item->orderItemAdditions && $item->orderItemAdditions->count() > 0)
                                <br>+
                                @foreach($item->orderItemAdditions as $addition)
                                    {{$addition->addition?->name}}({{ number_format($addition->price, 2) }}) {{ store_currency_label() }},
                                @endforeach
                            @endif
                        </td>
                        <td>
                            <span class="riyal-symbol" style="margin-right: 20px;">
                                {{ number_format($item->final_price + ($item->orderItemAdditions?->sum('price') ?? 0), 2) }} {{ store_currency_label() }}
                            </span>
                        </td>
                        <td>{{ $item->quantity }}</td>
                        <td class="riyal-symbol">{{ number_format(($item->final_price + ($item->orderItemAdditions?->sum('price') ?? 0)) * $item->quantity, 2) }} {{ store_currency_label() }}</td>
                    </tr>
                @endforeach
            @endif
            </tbody>
        </table>



    </div>
</div>

<script src="/filament/orders/bill/js/html5shiv.min.js"></script>
<script src="/filament/orders/bill/js/jquery-1.12.3.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/owl.carousel.min.js"></script>
<script src="/filament/orders/bill/js/owl.carousel.min.js"></script>
<script src="/filament/orders/bill/js/bootstrap-arabic.min.js"></script>
<script src="/filament/orders/bill/js/main.js"></script>
</body>

</html>
