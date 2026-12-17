<html>
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
        <style>
            @font-face {
                font-family: 'SST Arabic';
                src: url('{{ asset("fonts/SST_Arabic-Medium.ttf") }}') format('truetype');
                font-weight: normal;
                font-style: normal;
            }
            body {
                font-family: 'SST Arabic', -apple-system, DejaVu Sans, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
                font-size: 1rem;
                font-weight: 400;
                line-height: 1.5;
                color: #212529;
                direction: rtl;
            }
            .font-weight-bold { font-weight: 700 !important; }
            .text-left        { text-align: left !important; }
            .text-right       { text-align: right !important; }

            /* ── Header / Logo ── */
            .invoice-header {
                text-align: right;
                line-height: 1.5em;
                min-height: 100px;
                margin-bottom: 12px;
            }
            .invoice-header .logo-container { margin-bottom: 8px; }
            .invoice-header .invoice-logo {
                max-width: 280px;
                width: 100%;
                height: auto;
                display: block;
            }

            /* ── Info section ── */
            .invoice-middle {
                display: block;
                width: 100%;
                overflow: hidden;
                margin-bottom: 10px;
            }

            /* ── Table ── */
            .invoice-table { display: block; width: 100%; }
            .invoice-table .table {
                border-collapse: collapse !important;
                width: 100% !important;
            }
            .invoice-table .table thead {
                border-top: 2px solid #333;
                border-bottom: 2px solid #333;
                background-color: #f5f5f5;
            }
            .invoice-table .table tfoot {
                border-top: 2px solid #333;
            }
            .invoice-table .table tr {
                border-bottom: 1px solid #ddd;
            }
            .invoice-table th,
            .invoice-table td {
                padding: 6px 5px;
            }

            /* ── 5-Column widths (Item | Qty | Price | Discount | Total) ── */
            .col-item     { width: 42%; text-align: right; }
            .col-qty      { width: 10%; text-align: center; }
            .col-price    { width: 16%; text-align: center; }
            .col-discount { width: 12%; text-align: center; }
            .col-total    { width: 20%; text-align: center; }

            /* ── Footer summary rows ── */
            .summary-label { text-align: right; font-weight: bold; }
            .summary-value { text-align: left;  width: 30%; }
            .due-row td    { font-weight: bold; color: #c0392b; font-size: 1.05em; }
        </style>
    </head>
    <body>
        <div id="cart-print">

            {{-- ══ LOGO ══ --}}
            <div class="invoice-header">
                <div class="logo-container">
                    @php
                        $logoPath = public_path('uploads/logo/logo_technologya.png');
                        $logoData = '';
                        if (file_exists($logoPath)) {
                            $type     = pathinfo($logoPath, PATHINFO_EXTENSION);
                            $data     = file_get_contents($logoPath);
                            $logoData = 'data:image/' . $type . ';base64,' . base64_encode($data);
                        }
                    @endphp
                    <img class="invoice-logo" src="{{ $logoData }}" alt="Logo">
                </div>
            </div>

            {{-- ══ ORDER INFO ══ --}}
            <div class="invoice-middle">
                <table style="border-collapse:collapse; width:100%; line-height:1.6em;">
                    <tr>
                        <td>
                            <p><span class="font-weight-bold">@lang('default.invoice_id'):</span> {{ $order->invoice_id }}</p>
                            @if(isset($order->order_type) && $order->order_type == 'receiving')
                                <p><span class="font-weight-bold">@lang('default.supplier'):</span> {{ $order->supplier_name ?? $order->customer_name }}</p>
                                @if(isset($order->phone_number) && $order->phone_number)
                                    <p><span class="font-weight-bold">@lang('default.phone_number'):</span> {{ $order->phone_number }}</p>
                                @endif
                            @else
                                <p><span class="font-weight-bold">@lang('default.sold_to'):</span> {{ $order->customer_name }}</p>
                            @endif
                            <p><span class="font-weight-bold">@lang('default.sold_by'):</span> {{ $order->created_by_name ?? ($order->employee_name ?? '') }}</p>
                        </td>
                        <td style="text-align:left; vertical-align:top;">
                            <p><span class="font-weight-bold">@lang('default.date'):</span> {{ $order->date }}</p>
                        </td>
                    </tr>
                </table>
            </div>

            {{-- ══ ITEMS TABLE ══ --}}
            <div class="invoice-table" style="line-height:1em;">
                <table class="table">
                    <thead>
                        <tr style="font-size:small;">
                            <th class="col-item">@lang('default.item')</th>
                            <th class="col-qty">@lang('default.qty')</th>
                            <th class="col-price">@lang('default.price')</th>
                            <th class="col-discount">@lang('default.discount')</th>
                            <th class="col-total">@lang('default.total')</th>
                        </tr>
                    </thead>

                    <tbody style="font-size:x-small;">
                        @foreach($orderItems as $item)
                        <tr>
                            <td class="col-item">{{ $item->title }}</td>
                            <td class="col-qty">{{ $item->quantity }}</td>
                            <td class="col-price">{{ $item->price }}</td>
                            <td class="col-discount">
                                @if($item->discount > 0)
                                    {{ $item->discount }}%
                                @else
                                    -
                                @endif
                            </td>
                            <td class="col-total">{{ $item->total }}</td>
                        </tr>
                        @endforeach
                    </tbody>

                    <tfoot style="font-size:small;">
                        {{-- Sub Total --}}
                        <tr>
                            <td class="summary-label" colspan="4">@lang('default.sub_total')</td>
                            <td class="summary-value">{{ $order->sub_total }}</td>
                        </tr>

                        {{-- Grand Total --}}
                        <tr>
                            <td class="summary-label" colspan="4">@lang('default.total')</td>
                            <td class="summary-value">{{ $order->total }}</td>
                        </tr>

                        {{-- Payment Method / Paid --}}
                        <tr>
                            <td class="summary-label" colspan="4">{{ $order->method }}</td>
                            <td class="summary-value">{{ $order->paid ?? $order->total }}</td>
                        </tr>

                        {{-- Remaining / Due --}}
                        <tr class="due-row">
                            <td class="summary-label" colspan="4">@lang('default.due')</td>
                            <td class="summary-value">{{ $order->due_amount ?? $order->due ?? 0 }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

        </div>
    </body>
</html>

