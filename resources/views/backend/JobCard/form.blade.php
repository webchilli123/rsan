@extends($layout)

@section('content')
    <?php
    $page_header_links = [['title' => 'Summary', 'url' => route($routePrefix . '.index')]];
    $isEdit = !empty($model->id);
    $selectedProcesses = $isEdit ? $model->processes->pluck('sequence', 'process_id')->toArray() : [];
    $jobItems = [];

    if ($isEdit && $model->jobCardItems->count()) {
        foreach ($model->jobCardItems as $index => $jobItem) {
            $isMainItem = $jobItem->raw_item_id == $model->item_id;
            $jobItems[] = [
                'item_id' => $jobItem->raw_item_id,
                'planned_qty' => $jobItem->planned_qty ?? ($isMainItem ? $model->planned_qty : null),
                'piece' => $jobItem->piece ?? ($isMainItem ? $model->piece : null),
                'colour' => $jobItem->colour ?? ($isMainItem ? $model->colour : null),
                'estimated_piece' => $jobItem->estimated_piece ?? ($isMainItem ? $model->estimated_piece : null),
                'total_piece' => $jobItem->total_piece ?? ($isMainItem ? $model->total_piece : null),
                'actual_piece' => $jobItem->actual_piece ?? ($isMainItem ? $model->actual_piece : null),
            ];
        }
    } elseif ($isEdit) {
        $jobItems[] = [
            'item_id' => $model->item_id,
            'planned_qty' => $model->planned_qty,
            'piece' => $model->piece,
            'colour' => $model->colour,
            'estimated_piece' => $model->estimated_piece,
            'total_piece' => $model->total_piece,
            'actual_piece' => $model->actual_piece,
        ];
    }
    ?>

    @include($partial_path . '.page_header')
    <x-Backend.form-errors />

    <form action="{{ $form['url'] }}" method="POST" enctype="multipart/form-data">
        {!! csrf_field() !!}
        {{ method_field($form['method']) }}
        <input id="id" type="hidden" value="{{ $model->id }}">

        <div class="row mt-2">
            <div class="col-xs-12">
                <div class="form-group mb-3">
                    <h5>Job Card No. # <small class="text-muted"> {{ $model->job_no }} </small></h5>
                </div>

                <div class="row mb-3">
                    <div class="col-md-3 mb-2">
                        <x-inputs.text-field id="serial_number" name="serial_number" class="form-control"
                            label="Serial Number" :value="$model->serial_number ?: $model->job_no" readonly="readonly" autocomplete="off" />
                    </div>
                    <div class="col-md-3 mb-2">
                        <x-inputs.text-field id="name" name="name" class="form-control"
                            label="Name" :value="old('name', $model->name)" :mandatory="true" autocomplete="off" />
                    </div>
                    <div class="col-md-3 mb-2">
                        @if ($model->start_date)
                            <x-inputs.text-field id="start_date" name="start_date" class="form-control date-picker"
                                label="Start Date" value="{{ if_date($model->start_date) }}" :mandatory="true"
                                autocomplete="off" />
                        @else
                            <x-inputs.text-field id="start_date" name="start_date" class="form-control date-picker"
                                label="Start Date" :mandatory="true" data-date-end="0" autocomplete="off" />
                        @endif
                    </div>
                    <div class="col-md-3 mb-2">
                        @if ($model->due_date)
                            <x-inputs.text-field name="due_date" class="form-control date-picker" label="Due Date"
                                value="{{ if_date($model->due_date) }}" data-date-start="#start_date" :mandatory="true"
                                autocomplete="off" />
                        @else
                            <x-inputs.text-field name="due_date" class="form-control date-picker" label="Due Date"
                                :mandatory="true" data-date-start="0" autocomplete="off" />
                        @endif
                    </div>
                </div>

                <div class="row mt-3">
                    <div class="col-md-12">
                        <h5 class="mb-2">Production Processes</h5>
                        <p class="text-muted small">Select at least one production process so the job card can generate process details.</p>

                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th style="width:50%">Process</th>
                                    <th style="width:25%">Sequence</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($processList as $process)
                                    @php
                                        $isChecked = array_key_exists($process->id, $selectedProcesses);
                                        $sequence = old('sequence.' . $process->id, $selectedProcesses[$process->id] ?? $process->sequence);
                                    @endphp
                                    <tr>
                                        <td>
                                            <label>
                                                <input type="checkbox" name="process_id[]" value="{{ $process->id }}"
                                                    class="process-checkbox" {{ $isChecked ? 'checked' : '' }}>
                                                {{ strtoupper($process->name) }}
                                            </label>
                                        </td>
                                        <td>
                                            <input type="number" name="sequence[{{ $process->id }}]"
                                                class="form-control process-seq" value="{{ $sequence }}"
                                                min="1" {{ $isChecked ? 'required' : 'disabled' }}>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <br>

                <table class="table table-striped table-bordered order-column template-table"
                    data-sr-table-template-min-row="0" data-sr-last-id="{{ $isEdit ? count($jobItems) : 0 }}">
                    <thead>
                        <tr>
                            <th class="text-center" style="width:55px;">
                                <span class="sr-table-template-add"><i
                                        class="fas fa-plus-circle text-success icon"></i></span>
                            </th>
                            <th style="width:22%;">Item</th>
                            <th style="width:13%;">Cut Length</th>
                            <th style="width:10%;">Piece</th>
                            <th style="width:12%;">Colour</th>
                            <th style="width:16%;">Estimated Weight Per Piece</th>
                            <th style="width:16%;">Total Estimated Weight</th>
                            <th style="width:11%;">Actual Weight</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="sr-table-template-row hidden">
                            <td>
                                <span class="sr-table-template-delete"><i
                                        class="fas fa-times-circle text-danger icon"></i></span>
                            </td>
                            <input type="hidden" name="sale_items[(sr-id)][sale_order_item_id]" class="sale_order_item_id">
                            <td>
                                <x-inputs.drop-down name="sale_items[(sr-id)][item_id]" label="" :list="$itemList"
                                    class="form-control item_id will-require" pleaseSelect="true" />
                            </td>
                            <td>
                                <input type="number" step="0.01" class="form-control planned_qty will-require"
                                    name="sale_items[(sr-id)][planned_qty]">
                            </td>
                            <td>
                                <input type="number" step="0.01" class="form-control piece"
                                    name="sale_items[(sr-id)][piece]">
                            </td>
                            <td>
                                <input type="text" class="form-control" name="sale_items[(sr-id)][colour]">
                            </td>
                            <td>
                                <input type="number" step="0.01" class="form-control estimated_weight_per_piece"
                                    name="sale_items[(sr-id)][estimated_piece]">
                            </td>
                            <td>
                                <input type="number" step="0.01" class="form-control total_estimated_weight" readonly
                                    name="sale_items[(sr-id)][total_piece]">
                            </td>
                            <td>
                                <input type="number" step="0.01" class="form-control" name="sale_items[(sr-id)][actual_piece]">
                            </td>
                        </tr>

                        @if ($isEdit)
                            @foreach ($jobItems as $index => $jobItem)
                                @php $rowId = $index + 1; @endphp
                            <tr sr-id="{{ $rowId }}">
                                <td></td>
                                <input type="hidden" name="sale_items[{{ $rowId }}][sale_order_item_id]" value="">
                                <td>
                                    <x-inputs.drop-down name="sale_items[{{ $rowId }}][item_id]" label="" :list="$itemList"
                                        :value="$jobItem['item_id']" class="form-control item_id will-require select2" pleaseSelect="true" :mandatory="true" />
                                </td>
                                <td>
                                    <input type="number" step="0.01" class="form-control planned_qty will-require"
                                        name="sale_items[{{ $rowId }}][planned_qty]" value="{{ old('sale_items.' . $rowId . '.planned_qty', $jobItem['planned_qty']) }}" required>
                                </td>
                                <td>
                                    <input type="number" step="0.01" class="form-control piece"
                                        name="sale_items[{{ $rowId }}][piece]" value="{{ old('sale_items.' . $rowId . '.piece', $jobItem['piece']) }}">
                                </td>
                               <td>
                                    <input type="text" class="form-control" name="sale_items[{{ $rowId }}][colour]"
                                        value="{{ old('sale_items.' . $rowId . '.colour', $jobItem['colour']) }}">
                                </td>
                                <td>
                                    <input type="number" step="0.01" class="form-control estimated_weight_per_piece"
                                        name="sale_items[{{ $rowId }}][estimated_piece]" value="{{ old('sale_items.' . $rowId . '.estimated_piece', $jobItem['estimated_piece']) }}">
                                </td>
                                <td>
                                    <input type="number" step="0.01" class="form-control total_estimated_weight" readonly
                                        name="sale_items[{{ $rowId }}][total_piece]" value="{{ old('sale_items.' . $rowId . '.total_piece', $jobItem['total_piece']) }}">
                                </td>
                                <td>
                                    <input type="number" step="0.01" class="form-control" name="sale_items[{{ $rowId }}][actual_piece]" value="{{ old('sale_items.' . $rowId . '.actual_piece', $jobItem['actual_piece']) }}">
                                </td>
                            </tr>
                            @endforeach
                        @endif
                    </tbody>
                </table>
            </div>
        </div>

        <div class="form-buttons mt-3">
            <button type="submit" class="btn btn-primary">Save</button>
            <button type="reset" class="btn btn-secondary">Reset</button>
        </div>
    </form>

    <script type="text/javascript">
        $(function() {
            $(document).on('change', '.process-checkbox', function() {
                let seq = $(this).closest('tr').find('.process-seq');

                if ($(this).is(':checked')) {
                    seq.prop('disabled', false).attr('required', true);
                } else {
                    seq.prop('disabled', true).removeAttr('required').val('');
                }
            });

            function resetTemplateSelect2(_row) {
                _row.find(".select2-container").remove();
                _row.find("select")
                    .removeClass("select2-hidden-accessible")
                    .removeAttr("data-select2-id aria-hidden tabindex");
                _row.find("option").removeAttr("data-select2-id");
            }

            $(".template-table").srTableTemplate({
                beforeRowAdd: function(_table) {
                    resetTemplateSelect2(_table.find(".sr-table-template-row"));
                    return true;
                },
                afterRowAdd: function(_table, last_id, _tr) {
                    resetTemplateSelect2(_tr);
                    initItemSelect2(_tr);
                    _tr.find(".will-require").attr("required", true);
                }
            });

            function calculateTotalEstimatedWeight(_row) {
                var piece = parseFloat(_row.find('.piece').val()) || 0;
                var weight = parseFloat(_row.find('.estimated_weight_per_piece').val()) || 0;
                var total = piece * weight;
                _row.find('.total_estimated_weight').val(total ? total.toFixed(2) : '');
            }

            function initItemSelect2(_context) {
                _context.find('select.item_id').select2({
                    placeholder: 'Please Select',
                    theme: 'bootstrap-5',
                    width: 'resolve',
                    dropdownParent: $(document.body),
                    allowClear: true
                });
            }

            initItemSelect2($(".template-table tbody tr").not(".sr-table-template-row"));

            $(document).on('input', '.piece, .estimated_weight_per_piece', function() {
                calculateTotalEstimatedWeight($(this).closest('tr'));
            });

            $("form").submit(function() {
                var itemList = [];
                var hasDuplicateItem = false;

                $(".template-table tbody tr:not(.sr-table-template-row) .item_id").each(function() {
                    var itemId = $(this).val();

                    if (itemId && itemList.includes(itemId)) {
                        hasDuplicateItem = true;
                    }

                    if (itemId) {
                        itemList.push(itemId);
                    }
                });

                if (hasDuplicateItem) {
                    $.events.onUserError("Duplicate Items");
                    return false;
                }

                $(".sr-table-template-row input, .sr-table-template-row select").attr("disabled", true);
            });
        });
    </script>
@endsection
