@extends('backend.layouts.pdf')

@section('content')

<header class="d-flex justify-content-end align-items-center mb-4 d-print-none">
    <button class="btn btn-warning summary-action-button css-toggler mb-1" onclick="return window.print();">
        <i class="fa-solid fa-print"></i> Print
    </button>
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
    Job Card Info
</h6>

<table class="table table-bordered">
    <tbody>
        <tr>
            <td style="width: 50%">
                <b>Job Card No. : </b> {{ $model->job_no }}
                <br />
                <b>Serial No. : </b> {{ $model->serial_number }}
                <br />
                <b>Name : </b> {{ $model->name }}
                <br />
                <b>Status : </b> {{ ucfirst($model->status) }}
            </td>
            <td>
                <b>Start Date : </b> {{ $model->start_date }}
                <br />
                <b>Due Date : </b> {{ $model->due_date }}
                <br />
                <b>Completed Qty : </b> {{ $model->completed_qty }}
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
                <th>Cut Length</th>
                <th>Piece</th>
                <th>Colour</th>
                <th>Estimated Weight Per Piece</th>
                <th>Total Estimated Weight</th>
                <th>Actual Weight</th>
            </tr>
        </thead>
        <tbody>
            @php
                $jobItems = $model->jobCardItems;
                $totalCutLength = 0;
            @endphp

            @forelse ($jobItems as $k => $jobItem)
                @php
                    $totalCutLength += (float) $jobItem->planned_qty;
                @endphp
                <tr>
                    <td>{{ $k + 1 }}</td>
                    <td>{{ $jobItem->rawItem?->sku ?? $jobItem->rawItem?->name }}</td>
                    <td>
                        @if (!empty($jobItem->rawItem?->image))
                            <img src="{{ asset('uploads/items/' . $jobItem->rawItem->image) }}" width="60" onerror="this.onerror=null;this.src='{{ asset('img/dummy.jpg') }}'" />
                        @else
                            -
                        @endif
                    </td>
                    <td>{{ $jobItem->planned_qty }}</td>
                    <td>{{ $jobItem->piece }}</td>
                    <td>{{ $jobItem->colour }}</td>
                    <td>{{ $jobItem->estimated_piece }}</td>
                    <td>{{ $jobItem->total_piece }}</td>
                    <td>{{ $jobItem->actual_piece }}</td>
                </tr>
            @empty
                @php
                    $totalCutLength = (float) $model->planned_qty;
                @endphp
                <tr>
                    <td>1</td>
                    <td>{{ $model->item?->sku ?? $model->item?->name }}</td>
                    <td>
                        @if (!empty($model->item?->image))
                            <img src="{{ asset('uploads/items/' . $model->item->image) }}" width="60" onerror="this.onerror=null;this.src='{{ asset('img/dummy.jpg') }}'" />
                        @else
                            -
                        @endif
                    </td>
                    <td>{{ $model->planned_qty }}</td>
                    <td>{{ $model->piece }}</td>
                    <td>{{ $model->colour }}</td>
                    <td>{{ $model->estimated_piece }}</td>
                    <td>{{ $model->total_piece }}</td>
                    <td>{{ $model->actual_piece }}</td>
                </tr>
            @endforelse

            <tr style="font-weight:700;">
                <td colspan="3" class="text-right">Total Cut Length</td>
                <td>{{ $totalCutLength }}</td>
                <td colspan="5"></td>
            </tr>
        </tbody>
    </table>
</section>

<h6 style="border-bottom: 1px solid #000; padding: 10px;">
    Production Processes
</h6>

<section class="table-responsive rounded mb-2">
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>Sr. No.</th>
                <th>Process</th>
                <th>Sequence</th>
                <th>Received Qty</th>
                <th>Sent Qty</th>
                <th>Pending Qty</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($model->processes as $k => $process)
                <tr>
                    <td>{{ $k + 1 }}</td>
                    <td>{{ $process->process?->name ?? '-' }}</td>
                    <td>{{ $process->sequence }}</td>
                    <td>{{ $process->received_qty ?? 0 }}</td>
                    <td>{{ $process->send_qty ?? 0 }}</td>
                    <td>{{ ($process->received_qty ?? 0) - ($process->send_qty ?? 0) }}</td>
                    <td>{{ strtoupper($process->status) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center">No production processes found</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</section>

@include($partial_path . ".print-footer")

@endsection
