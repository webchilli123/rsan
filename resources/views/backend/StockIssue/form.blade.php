@extends($layout)

@section('content')
    <?php
    $page_header_links = [['title' => 'Summary', 'url' => route($routePrefix . '.index')]];
    ?>

    @include($partial_path . '.page_header')

    <form action="{{ $form['url'] }}" method="POST" enctype="multipart/form-data">
        {!! csrf_field() !!}
        {{ method_field($form['method']) }}
        <input id="id" type="hidden" value="{{ $model->id }}">

        <div class="row mt-2">
            <div class="col-xs-12">
                <div class="form-group mb-3">
                    <h5>Stock Issue No. # <small class="text-muted"> {{ $model->issue_no }} </small></h5>
                </div>

                <div class="row mb-3">
                    <div class="col-md-4 mb-2">
                        <div class="form-group">
                            <x-inputs.drop-down id="job_card_id" name="job_card_id" label="Job Card" :list="$jobCardList"
                                :value="$model->job_card_id" class="form-control select2" :mandatory="true" />
                        </div>
                    </div>
                    <div class="col-md-4 mb-2">
                        <div class="form-group">
                            <x-inputs.drop-down id="warehouse_id" name="warehouse_id" label="Warehouse" :list="$warehouseList"
                                :value="$model->warehouse_id" class="form-control select2" :mandatory="true" />
                        </div>
                    </div>
                    <div class="col-md-4 mb-2">
                        @if ($model->issue_date)
                            <x-inputs.text-field id="issue_date" name="issue_date" class="form-control date-picker"
                                label="Issue Date" value="{{ if_date($model->issue_date) }}" :mandatory="true"
                                autocomplete="off" />
                        @else
                            <x-inputs.text-field id="issue_date" name="issue_date" class="form-control date-picker"
                                label="Issue Date" :mandatory="true" data-date-end="0" autocomplete="off" />
                        @endif
                    </div>
                </div>

                <div id="job_card_detail_box" class="card mt-2" style="display:none;">
                    <div class="card-body">
                        <h6>Job Card Details</h6>

                        <table class="table table-bordered">
                            <tr>
                                <th>Job Card No</th>
                                <td id="jobcard_no"></td>
                            </tr>

                            <tr>
                                <th>Item</th>
                                <td id="jobcard_item"></td>
                            </tr>

                            <tr>
                                <th>Qty</th>
                                <td id="jobcard_qty"></td>
                            </tr>

                            <tr>
                                <th>Date</th>
                                <td id="jobcard_date"></td>
                            </tr>
                        </table>
                    </div>
                </div>

                <table id="item_table" class="table table-striped table-bordered order-column template-table"
                    data-sr-table-template-min-row="1" data-sr-last-id="0">
                    <thead>
                        <tr>
                            <th class="text-center" style="width : 50px;">
                                <span class="sr-table-template-add">
                                    <i class="fas fa-plus-circle text-success icon"></i>
                                </span>
                            </th>
                            <th style="width : 70%;">Item</th>
                            <th style="width : 30%;">Qty</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="sr-table-template-row hidden">
                            <td>
                                <div class="block">
                                    <span class="sr-table-template-delete">
                                        <i class=" fas fa-times-circle text-danger icon"></i>
                                    </span>
                                    (sr-counter)
                                </div>
                            </td>
                            <td>
                                <input type="hidden" name="items[(sr-counter)][id]" />
                                <x-Inputs.drop-down name="items[(sr-counter)][item_id]" label=""
                                    :list="$itemList" class="form-control item_id will-require" />
                            </td>
                            <td>
                                <x-Inputs.text-field name="items[(sr-counter)][qty]" label=""
                                    class="form-control will-require validate-float cal_amount qty" />
                            </td>
                        </tr>
                        <?php
                        $items = old('items', $items ?? []);
                        ?>
                        @foreach ($items as $k => $sale_item)
                            <?php $id = $sale_item['id'] ?? $k; ?>
                            <tr class="" sr-counter="{{ $id }}">
                                <td>
                                    <input type="hidden" name="items[{{ $id }}][id]"
                                        value="{{ $sale_item['id'] }}" />
                                    <span class="sr-table-template-delete">
                                        <i class="fas fa-times-circle text-danger icon"></i>
                                    </span>
                                </td>
                                <td>
                                    <?php $value = $sale_item['item_id'] ?? ''; ?>
                                    <x-Inputs.drop-down name="items[{{ $id }}][item_id]"
                                        errorName="items.{{ $id }}.item_id" label="" :list="$itemList"
                                        :value="$value" class="form-control select2 item_id" :mandatory="true" />
                                </td>
                                <td>
                                    <?php $value = $sale_item['qty'] ?? ''; ?>
                                    <x-Inputs.text-field name="items[{{ $id }}][qty]"
                                        errorName="items.{{ $id }}.qty" label="" :value="$value"
                                        class="form-control validate-float cal_amount qty" :mandatory="true" />
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="col-md-12 mb-3">
                    <div class="form-group">
                        <x-Inputs.text-area name="remarks" label="Remarks" :value="$model->remarks" />
                    </div>
                </div>

            </div>
        </div>

        <div class="form-buttons mt-3">
            <button type="submit" class="btn btn-primary">Save</button>
            <button type="reset" class="btn btn-secondary">Reset</button>
        </div>
    </form>

    <script type="text/javascript">
        var company_state_id = '<?= $company->state_id ?>';
        var party = null;
        $(function() {
            $(".template-table").srTableTemplate({
                afterRowAdd: function(_table, last_id, _tr) {

                    setTimeout(() => {
                        _tr.find("select").select2({
                            placeHolder: "Please Select",
                            theme: "bootstrap-5",
                        });
                    }, 200);

                    _tr.find(".will-require").attr("required", true);
                }
            });


            $routePrefix = 'stock-issue';

            $("#job_card_id").change(function() {

                var job_card_id = $(this).val();

                $.ajax({
                    url: "{{ route($routePrefix . '.getJobCardDetails') }}",
                    type: "GET",
                    data: {
                        job_card_id: job_card_id
                    },
                    success: function(response) {
                        console.log(response);
                        $("#job_card_detail_box").show();

                        $("#jobcard_no").text(response.job_no);
                        $("#jobcard_item").text(response.item.display_name.toUpperCase());
                        $("#jobcard_qty").text(response.planned_qty);
                        $("#jobcard_date").text(response.start_date);
                    }
                });

            });

            $("form").submit(function() {
                if (!form_check_unique_list(".item_id")) {
                    $.events.onUserError("Duplicate Items");
                    return false;
                }

                $(".sr-table-template-row input, .sr-table-template-row select").attr("disabled", true);
            });

            $('#job_card_id').trigger('change');
        });
    </script>
@endsection
