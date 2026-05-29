<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Quotation #{{ $record->id }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 13px;
            color: #000;
            margin: 20px;
            position: relative;
            min-height: 100vh;
        }

        .header {
            width: 100%;
            border-bottom: 2px solid #000;
            padding-bottom: 10px;
            margin-bottom: 12px;
        }

        /* FLEX WRAPPER */
        .header-main {
            width: 100%;
            display: flex;
            align-items: center;
            /* vertical center */
        }

        /* LEFT LOGO AREA (20%) */
        .header-left {
            width: 20%;
            display: flex;
            justify-content: center;
            /* center image */
            align-items: center;
        }

        .header-left img {
            max-height: 130px;
            max-width: 100%;
            object-fit: contain;
        }

        .header-right-full {
            width: 80%;
            text-align: center;
            font-family: Arial, sans-serif;
        }

        .header-right-full .company-name {
            font-size: 30px;
            font-weight: 900;
            letter-spacing: 1px;
            margin-bottom: 3px;
        }

        .header-right-full .company-deal {
            font-size: 15px;
            font-style: italic;
            margin-top: 2px;
        }

        .header-right-full .company-address {
            font-size: 14px;
            margin-top: 4px;
            font-weight: 900;
        }

        .header-top {
            width: 100%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 13px;
            margin-bottom: 6px;
        }

        .top-left .print-logo {
            max-width: 250px;
            max-height: 100px;
            object-fit: contain;
        }

        @media print {
            .no-print {
                display: none;
            }
        }

        .section-title {
            border-bottom: 1px solid #000;
            font-weight: bold;
            margin-top: 15px;
            padding-bottom: 4px;
        }

        table {
            border-collapse: collapse;
            width: 100%;
            margin-top: 10px;
        }

        th,
        td {
            border: 1px solid #000;
            padding: 6px;
            text-align: left;
        }

        th {
            background-color: #f1f1f1;
        }

        .no-border td {
            border: none;
        }

        .footer {
            margin-top: 40px;
            font-size: 12px;
            border-top: 2px solid #000;
            padding-top: 10px;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .bank-details {
            border-top: 2px solid #000;
            margin-top: 15px;
            padding-top: 10px;
            font-size: 12px;
        }

        .terms {
            margin-top: 10px;
            font-size: 12px;
        }

        .footer-logos {
            display: flex;
            justify-content: center;
            align-items: center;
            flex-wrap: wrap;
            text-align: center;
            margin-top: 25px;
            padding-top: 10px;
            border-top: 2px solid #000;
            gap: 25px;
        }

        .footer-logos img {
            height: 35px;
            max-width: 100px;
            object-fit: contain;
        }
    </style>
</head>

<body>

    <div class="no-print" style="text-align:right; margin-bottom:10px;">
        <button onclick="window.print()">🖨 Print</button>
    </div>
    <div class="header">

        <div class="header-top">
            <div class="top-left">
                @if (!empty($company->logo_for_pdf))
                    <img class="print-logo" src="{{ url($company->logo_for_pdf) }}" alt="Logo">
                @endif
            </div>
            <div class="top-right">
                <strong>📞</strong> {{ $company->phone_number }}
            </div>
        </div>

        <div class="header-main">

            <div class="header-left">
            </div>

            <div class="header-right-full">

                <div class="company-name">
                    {{ strtoupper($company->name) }}
                </div>

                {{-- <div class="company-deal">
                    Deals in : High Speed Steel Engineering Cutting Tools, Carbide Tips, Measuring Instruments, CNC tools, VMC toolings, Abrasives and Grinding Wheel. And Specialist in cutomized tooling solutions for solid carbide, HSS and indexable toolings.
                </div> --}}

                <div class="company-address">
                    {{ $company->address }}
                </div>

            </div>

        </div>
    </div>


    <table class="no-border">
        <tr>
            <td><b>Date:</b> {{ \Carbon\Carbon::parse($record->date)->format('d-M-Y') }}</td>
            <td><b>Quotation No:</b> {{ $record->id }}</td>
        </tr>
        <tr>
            <td colspan="2">
                <b>To:</b>
                @if ($record->is_new === 0)
                    {{ $record->party->name ?? 'N/A' }}
                @else
                    {{ $record->customer_name }}
                @endif
                <br>
                <b>Phone:</b>
                {{ $record->party->phone ?? ($record->customer_phone ?? 'N/A') }}
            </td>
        </tr>
    </table>

    <p><b>Subject:</b> Estimated offer for
        {{ $record->quotationItem->pluck('Item.name')->implode(', ') ?? 'products' }}</p>

    <table>
        <thead>
            <tr>
                <th>S. No.</th>
                <th>Product</th>
                <th>Image</th>
                <th>Color</th>
                <th>Remarks</th>
                <th>Unit</th>
                <th>Weight</th>
                <th>Quantity</th>
                <th>Rate</th>
                {{-- <th>GST</th> --}}
                <th>Total</th>
            </tr>
        </thead>


        <tbody>
            @php
                $subTotal = 0;
                $totalWeight = 0;
                $totalQuantity = 0;
            @endphp

            @foreach ($record->quotationItem as $index => $item)
                @php
                    $lineWeight = $item->qty * $item->weight;
                    $lineAmount = $item->price * $lineWeight;

                    $subTotal += $lineAmount;
                    $totalWeight += $lineWeight;
                    $totalQuantity += $item->qty;

                @endphp

                <tr>
                    <td>{{ $index + 1 }}</td>

                    {{-- @if (!empty($item->image))
                        <td><img src="{{ url('storage/' . $item->image) }}" width="50"></td>
                    @else
                        <td>-</td>
                    @endif --}}

                    <td>{{ $item->Item->name ?? 'N/A' }} @if (strlen($item->Item->description) > 0)
                            <br><br> <b>Description:</b> {{ $item->item_description ?? 'N/A' }}
                        @endif
                    </td>
                    <td>
                        @if ($item->Item->image)
                            <img src="{{ asset('uploads/items/' . $item->Item->image) }}" width="80">
                        @endif
                    </td>
                    <td>{{ $item->color }}</td>
                    <td>{{ $item->remarks }}</td>
                    <td>{{ $item->Item->Unit->name }}</td>
                    <td>{{ $item->weight }}</td>
                    <td>{{ $item->qty }}</td>
                    <td>{{ number_format($item->price, 2) }}</td>
                    <td>{{ number_format($lineAmount, 2) }}</td>
                </tr>
            @endforeach

            <tr>
                <td colspan="6" class="text-right"><strong>Total:</strong></td>
                <td><strong>{{ number_format($totalWeight, 4) }}</strong></td>
                <td><strong>{{ number_format($totalQuantity) }}</strong></td>
                <td colspan="2"></td>
            </tr>

            @if ($record->other_charge ?? false)
                <tr>
                    <td colspan="9" class="text-right"><strong>GST:</strong></td>
                    <td><strong>{{ number_format($record->other_charge, 2) }}</strong></td>
                </tr>
            @endif
            @if ($record->discount ?? false)
                <tr>
                    <td colspan="9" class="text-right"><strong>Discount:</strong></td>
                    <td><strong>{{ number_format($record->discount, 2) }}</strong></td>
                </tr>
            @endif
            <tr>
                <td colspan="9" class="text-right"><strong>Grand Total:</strong></td>
                <td><strong>{{ number_format($subTotal + $record->other_charge - $record->discount, 2) }}</strong>
                </td>
           
            </tr>
            {{-- <tr>
                <td colspan="9" class="text-right"><strong>Total Weight:</strong></td>
                 <td><strong>{{ number_format($totalWeight, 2) }}</strong>
                </td>
               
            </tr>
            <tr>
  <td colspan="9" class="text-right"><strong>Total Quantity:</strong></td>
                 <td><strong>{{ number_format($totalQuantity, 2) }}</strong>

            </tr> --}}
        </tbody>

    </table>

    @php
        $clean = strip_tags($record->terms);
        $parts = preg_split('/\s*\d+\.\)\s*/', $clean, -1, PREG_SPLIT_NO_EMPTY);
    @endphp

    <div class="terms">
        <ul>
            @foreach ($parts as $line)
                <li>{{ trim($line) }}</li>
            @endforeach
        </ul>

        <p>Warm regards,</p>
        <p><b>{{ $company->name }}</b><br>
        </p>
    </div>


    {{-- @if (!empty($company->bank_name) && !empty($company->account_number) && !empty($company->ifsc_code))
        <div class="bank-details">
            <b>BANK DETAILS:</b> {{ $company->bank_name }}<br>
            IFSC: {{ $company->ifsc_code }}, A/C: {{ $company->account_number }}<br>
            Google Pay: {{ $company->phone_number }}
        </div>
    @endif --}}

</body>

</html>
