<div class="card summary-card">

    {{-- Pagination --}}
    <div class="card-header">
        <x-backend.pagination-links :records="$records" />
    </div>

    <div class="card-body p-0">
        <table class="table table-striped table-bordered table-hover mb-0">
            <thead>
                <tr>
                    <th><?= sortable_anchor('id', 'ID') ?></th>
                    <th>Job Card No</th>
                    <th>Job Details</th>
                    <th>Production</th>
                    {{-- <th>Process</th> --}}
                    <th>Info</th>
                    <th style="width:12%">Actions</th>
                </tr>
            </thead>

            <tbody>
                @forelse($records as $record)
                @php
                    $jobItems = $record->jobCardItems;
                    $demandQty = $jobItems->count() ? $jobItems->sum('required_qty') : $record->demand_qty;
                    $plannedQty = $jobItems->count() ? $jobItems->sum('planned_qty') : $record->planned_qty;
                    $jobCardPending = 0;
                    if ($jobItems->count()) {
                        foreach ($jobItems as $ji) {
                            $itemReceived = (int) ($ji->piece ?? $ji->planned_qty ?? 0);
                            $itemSent = (int) ($ji->sent_qty ?? 0);
                            $jobCardPending += max(0, $itemReceived - $itemSent);
                        }
                    } else {
                        $jobCardPending = max(0, $plannedQty - $record->completed_qty);
                    }
                @endphp
                    <tr>
                        <td>{{ $record->id }}</td>
                        <td>
                            <strong>{{ $record->job_no }}</strong><br>
                            <small class="text-muted">
                            {{ ucfirst($record->status) }}
                        </small><br>
                            <strong>Serial No :</strong> {{ $record->serial_number ?? '-' }} <br>
                            <strong>Name :</strong> {{ $record->name ?? '-' }} <br>
                            <strong>Start Date :</strong> {{ $record->start_date ?? '-' }} <br>
                            <strong>Due Date :</strong> {{ $record->due_date ?? '-' }}
                        </td>
                        <td>
                            <strong>Item :</strong>
                            @if ($jobItems->count())
                                @foreach ($jobItems as $jobItem)
                                    {{ $jobItem->rawItem?->sku ? strToUpper($jobItem->rawItem->sku) : '-' }}@if (!$loop->last), @endif
                                @endforeach
                            @else
                                {{ $record->item?->sku ? strToUpper($record->item->sku) : '-' }}
                            @endif
                        </td>
                        <td>
                            <strong>Demand :</strong> {{ $demandQty ?? 0 }} <br>
                            <strong>Planned :</strong> {{ $plannedQty ?? 0 }} <br>
                            <strong>Completed :</strong> {{ $record->completed_qty }} <br>
                            <strong>Pending :</strong>
                            {{ number_format($jobCardPending) }}
                        </td>
                        <td>
                            <x-backend.index-table-info :record="$record" :userList="$userListCache" />
                        </td>
                        <td>
                            <x-backend.summary-comman-actions
                                :id="$record->id"
                                :routePrefix="$routePrefix"
                            />

                            <br><br>

                            <a target="_blank" class="btn btn-warning summary-action-button css-toggler mb-1" href="{{ route($routePrefix . '.print', [$record->id]) }}">
                                <i class="fa-solid fa-print"></i> Print
                            </a>

                            <span class="btn btn-info btn-sm css-toggler"
                                data-sr-css-class-toggle-target="#record-{{ $record->id }}"
                                data-sr-css-class-toggle-class="hidden">
                                Details
                            </span>
                        </td>
                    </tr>

                    {{-- Process DETAILS --}}
                    <tr id="record-{{ $record->id }}" class="hidden">
                        <td></td>
                        <td colspan="5">

                            @php
                                $jobItems = $record->jobCardItems;
                            @endphp

                            {{-- <h5 class="mb-2">Items Info</h5> --}}
{{-- 
                            <table class="table table-striped table-bordered table-hover mb-0 sub-table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Item</th>
                                        <th>Required Qty</th>
                                        <th>Planned Qty</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($jobItems as $i => $ji)
                                        <tr>
                                            <td>{{ $i + 1 }}</td>
                                            <td>{{ $ji->rawItem?->sku ?? $ji->rawItem?->name ?? '-' }}</td>
                                            <td>{{ $ji->required_qty ?? 0 }}</td>
                                            <td>{{ $ji->planned_qty ?? 0 }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center text-muted">No items found</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table> --}}

                            <h5 class="mb-2">Production Processes</h5>

                            <table class="table table-striped table-bordered table-hover mb-0 sub-table"
                                data-record-id="{{ $record->id }}">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Item</th>
                                        <th>Process</th>
                                        <th>Demand  Qty</th>
                                        <th>Sent Qty</th>
                                        <th>Pending Qty</th>
                                        <th>Status</th>
                                        @if(!empty($jobCardPending))
                                        <th>Send Qty</th>
                                        <th>Action</th>
                                        @endif
                                    </tr>
                                </thead>

                                <tbody>
                                    @php
                                        $processes = $record->processes;
                                    @endphp

                                    @forelse($processes as $index => $process)
                                        @php
                                            $firstSeq = $processes->min('sequence');
                                        @endphp

                                        @php
                                            // Prefer stored per-item sent quantities. Compute remainder to distribute
                                            $storedSentSum = $jobItems->sum('sent_qty') ?? 0;
                                            $remainingSent = max(0, (($process->send_qty ?? 0) - $storedSentSum));
                                        @endphp
                                        @forelse($jobItems as $jiIndex => $ji)
                                            @php
                                                // Distribute the process-level sent qty across items in order
                                                $itemReceived = (int) ($ji->piece ?? $ji->planned_qty ?? 0);
                                                $distSent = 0;
                                                if ($remainingSent > 0) {
                                                    $distSent = min($remainingSent, $itemReceived);
                                                    $remainingSent -= $distSent;
                                                }
                                                $itemSent = isset($ji->sent_qty) ? (int) $ji->sent_qty : $distSent;
                                                $itemPending = $itemReceived - $itemSent;
                                            @endphp
                                            <tr>
                                                <td>{{ $jiIndex + 1 }}</td>
                                                <td>{{ $ji->rawItem?->sku ? strToUpper($ji->rawItem->sku) : ($ji->rawItem?->name ?? '-') }}</td>
                                                <td>{{ $process->process?->name ?? '-' }}</td>
                                                <td>{{ $itemReceived }}</td>
                                                <td>{{ $itemSent }}</td>
                                                <td>{{ $itemPending }}</td>
                                                <td>{{ $itemPending > 0 ? 'PENDING' : 'COMPLETED' }}</td>
                                                @if(!empty($jobCardPending))
                                                <td>
                                                    @if ($itemPending > 0)
                                                        <input type="number" class="form-control" name="send_qty"
                                                            max="{{ $itemPending }}" min="1">
                                                    @endif
                                                    <span class="error text-danger"></span>
                                                </td>
                                                <td>
                                                    @if ($itemPending > 0)
                                                        <button class="btn btn-primary send-process"
                                                            data-id="{{ $process->id }}" data-job-card-item-id="{{ $ji->id }}">
                                                            Send
                                                        </button>
                                                    @endif
                                                </td>
                                                @endif
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="{{ !empty($jobCardPending) ? 9 : 7 }}" class="text-center text-muted">No items found</td>
                                            </tr>
                                        @endforelse

                                    @empty
                                        @forelse($jobItems as $jiIndex => $ji)
                                            <tr>
                                                <td>{{ $jiIndex + 1 }}</td>
                                                <td>{{ $ji->rawItem?->sku ? strToUpper($ji->rawItem->sku) : ($ji->rawItem?->name ?? '-') }}</td>
                                                <td class="text-muted">Not assigned</td>
                                                <td>{{ $ji->piece ?? 0 }}</td>
                                                <td>0</td>
                                                <td>{{ $ji->piece ?? 0 }}</td>
                                                <td>PENDING</td>
                                                @if(!empty($jobCardPending))
                                                <td>
                                                    @if ($jiIndex == 0)
                                                        <input type="number" class="form-control" name="send_qty"
                                                            max="{{ $ji->piece ?? 0 }}" min="1">
                                                    @endif
                                                    <span class="error text-danger"></span>
                                                </td>
                                                <td>
                                                    @if ($jiIndex == 0)
                                                        <button class="btn btn-primary send-process" data-job-card-id="{{ $record->id }}" data-job-card-item-id="{{ $ji->id }}">
                                                            Send
                                                        </button>
                                                    @endif
                                                </td>
                                                @endif
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="{{ !empty($jobCardPending) ? 9 : 7 }}" class="text-center text-muted">
                                                    No production processes found
                                                </td>
                                            </tr>
                                        @endforelse
                                    @endforelse
                                </tbody>
                            </table>

                        </td>
                    </tr>

                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted">
                            No job cards found
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card-footer">
        <x-backend.pagination-links :records="$records" />
    </div>

</div>
<script>
    $(document).ready(function() {

        let openRecord = localStorage.getItem('openJobCard');

        if (openRecord) {

            $('#record-' + openRecord).removeClass('hidden');

            localStorage.removeItem('openJobCard');
        }

    });

    // $(document).on('click', '.send-process', function() {

    //     let row = $(this).closest('tr');
    //     let processId = $(this).data('id');
    //     let qty = $(this).closest('tr').find('input').val();

    //     let recordId = row.closest('table').data('record-id');

    //     row.find('.error').text('');

    //     $.post("{{ route('process.send') }}", {
    //         process_id: processId,
    //         send_qty: qty,
    //         _token: "{{ csrf_token() }}"
    //     }, function(res) {
    //         if (res.status) {
    //             // save opened record id
    //             localStorage.setItem('openJobCard', recordId);
    //             location.reload();
    //         } else {
    //             row.find('.error').text(res.message);
    //         }
    //     });

    // });

    $(document).on('click', '.send-process', function() {

    let row = $(this).closest('tr');
    let processId = $(this).data('id');
    let jobCardId = $(this).data('job-card-id');
    let jobCardItemId = $(this).data('job-card-item-id');
    let qty = row.find('input[name="send_qty"]').val();

    let recordId = row.closest('table').data('record-id');

    row.find('.error').text('');

    

    Swal.fire({
        title: "Are you sure?",
        text: "This action cannot be reverted!",
        icon: "warning",
        showCancelButton: true,
        confirmButtonColor: constants.swal.button.confirm_color,
        cancelButtonColor: constants.swal.button.cancel_color,
        confirmButtonText: "Yes, confirm it!"
    }).then((result) => {

        if (result.isConfirmed) {

            let postUrl = '';
            let postData = { send_qty: qty, _token: "{{ csrf_token() }}" };

            if (jobCardId) {
                postUrl = "{{ route('process.create_send') }}";
                postData.job_card_id = jobCardId;
            } else {
                postUrl = "{{ route('process.send') }}";
                postData.process_id = processId;
            }

            if (jobCardItemId) {
                postData.job_card_item_id = jobCardItemId;
            }

            // client-side guard: do not allow sending more than displayed pending
            var displayedPending = parseFloat(row.find('td').eq(5).text()) || 0;
            if (qty > displayedPending) {
                row.find('.error').text('Cannot send more than pending quantity');
                return;
            }
            $.post(postUrl, postData, function(res) {

                if (res.status) {
                    localStorage.setItem('openJobCard', recordId);
                    location.reload();
                } else {
                    row.find('.error').text(res.message);
                }

            });

        }

    });

});
</script>
