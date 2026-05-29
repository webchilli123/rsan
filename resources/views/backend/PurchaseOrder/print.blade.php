<?php

use App\Helpers\FileUtility;
// dd($company->toArray());
?>

@extends('backend.layouts.pdf')

@section('content')

<header class="d-flex justify-content-end align-items-center mb-4 d-print-none">
    <button class="btn btn-warning summary-action-button css-toggler mb-1" onclick="return window.print();"><i class="fa-solid fa-print"></i> Print</button>
</header>

@include($partial_path . ".print-header")

<style>
    html, body {
        overflow-x: hidden !important;
        margin: 10px !important;
        padding: 0 !important;
    }
    body {
        min-width: 0 !important;
    }
    .table-responsive {
        width: 100%;
        overflow-x: hidden !important;
    }
    .table-responsive .table {
        width: 100%;
        max-width: 100%;
        table-layout: fixed;
    }
    .table th, .table td {
        white-space: normal;
        word-break: break-word;
        vertical-align: middle;
    }
    .table img {
        max-width: 60px;
        height: auto;
        display: block;
    }

    @media print {
        html, body {
            overflow-x: hidden !important;
            margin: 0 !important;
        }
        .table-responsive { overflow-x: hidden !important; }
        .table { table-layout: fixed; width: 100% !important; }
        .table th, .table td { word-break: break-word; }
    }
</style>

<h6 style="border-bottom: 1px solid #000; padding: 10px;">
    Order Info
</h6>

<table class="table table-bordered">
    <tbody>
        <tr>
            <td style="width : 50%">
                <b> Order No. : </b> {{ $model->voucher_no }}
                <br />
                <b> P.O. Date : </b> {{ $model->po_date }}
                <br />
                <b> Expected Delivery Date : </b> {{ if_date($model->expected_delivery_date) }}
                <br />
                <b> Shipping Instructions : </b> {{ $model->shipping_instructions }}
                <br />
                <b> Comments : </b> {{ $model->comments }}
            </td>
            <td>
                <b>Party : </b> {{ $model->party->name }}
                <br />
                <b>City : </b> {{ $model->party->city?->name }}
                <br />
                <b>Address : </b> {{ $model->party->address }}
                <br />
                <b>Mobile : </b> {{ $model->party->mobile }}
                <br />
                <b>Phone : </b> {{ $model->party->phone }}
            </td>
        </tr>
    </tbody>
</table>

<h6 style="border-bottom: 1px solid #000; padding: 10px;">
    Items Info
</h6>

<section class="table-responsive rounded mb-2">
    <table class="table table-bordered">
        <thead>
            <tr>
                    <th>Sr. No.</th>
                    <th>Item</th>
                    <th>Image</th>
                    <th>Demand Qty</th>
                    <th>Receive Qty</th>
                    <th>Unit</th>
                    <th>Expected Rate</th>
                    <th>Expected Amount</th>
                    <th>Comments</th>
                </tr>
        </thead>
        <tbody>
                <?php $total_required = 0; $total_received = 0; $total_expected_amount = 0; ?>
                @foreach($model->purchaseOrderItem as $k => $purchaseOrderItem)
            <tr>
                <td>{{ $k + 1 }}</td>
                <td>{{ $purchaseOrderItem->item->name }}</td>
                    <td>
                        @if(!empty($purchaseOrderItem->item->image))
                            <img src="{{ asset('uploads/items/' . $purchaseOrderItem->item->image) }}" width="80" onerror="this.onerror=null;this.src='{{ asset('img/dummy.jpg') }}'" />
                        @else
                            <img src="{{ asset('img/dummy.jpg') }}" width="80" />
                        @endif
                    </td>
                <td>{{ $purchaseOrderItem->required_qty }}</td>
                <td>{{ $purchaseOrderItem->received_qty }}</td>
                <td>{{ $purchaseOrderItem->item->unit?->name }}</td>
                <td>{{ $purchaseOrderItem->rate }}</td>
                    <td>{{ $purchaseOrderItem->amount }}</td>
                <td>{{ $purchaseOrderItem->comments }}</td>
            </tr>
                <?php
                    $total_required += (float) $purchaseOrderItem->required_qty;
                    $total_received += (float) $purchaseOrderItem->received_qty;
                    $total_expected_amount += (float) $purchaseOrderItem->amount;
                ?>
            @endforeach
                <tr style="font-weight:700;">
                    <td colspan="3" class="text-right">Total</td>
                    <td>{{ $total_required }}</td>
                    <td>{{ $total_received }}</td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                </tr>
        </tbody>
    </table>
    <div class="m-2 row">
        <div class="col-md-8">
            {!! $model->terms !!}
        </div>
        <div class="col-md-4 text-right">
            <h3>Total Amount : {{ $model->total_amount }} </h3>
        </div>
    </div>
</section>

@include($partial_path . ".print-footer");

@endsection