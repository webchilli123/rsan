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
            <div class="row mb-2">
                {{-- <div class="col-md-2 mb-2 fromLeadDiv" style="padding-top: 33px;">
                    <x-Inputs.checkbox name="is_from_lead" id="fromLead" label="Choose From Lead" :value="old('is_new', $model->is_from_lead ?? false)" />
                </div>
                <div class="col-md-3 mb-2 showLead d-none">
                        <label for="" class="form-label">Leads</label>
                        <select id="lead" name="lead_id" class="form-control select2">
                            <option value="">Select</option>
                            @foreach ($leads as $lead)
                            <option value="{{ $lead->id }}">{{ $lead->date . " (" . $lead->party->name . ")" }}</option>
                            @endforeach
                        </select>
                </div> --}}
                <div class="col-md-4 mb-2 dateDiv">
                    <div class="form-group">
                        <x-Inputs.text-field name="date" class="form-control date-picker" label="Date"
                            :mandatory="true" :value="old('date', $model->date)" autocomplete="off" />
                    </div>
                </div>
                <div class="col-md-4 mb-2 existing-customer">
                    <x-Inputs.drop-down id="existing-customer-fields" name="party_id" label="Party"
                        class="form-control select2" :value="old('party_id', $model->party_id ?? '')" :list="$partyList" :mandatory="true" />
                </div>
                <div class="col-md-4 mb-2" id="new-customer-fields" style="display: none;">
                    <div class="row">
                        <div class="col-sm-6">
                            <x-Inputs.text-field name="customer_name" class="form-control" :value="old('customer_name', $model->customer_name ?? '')"
                                label="Customer Name *" />
                        </div>
                        <div class="col-sm-6">
                            <x-Inputs.text-field name="customer_email" class="form-control" :value="old('customer_email', $model->customer_email ?? '')"
                                label="Customer Email *" />
                        </div>
                    </div>
                </div>
                <div class="col-md-2 mb-2 isNew" style="padding-top: 33px;">
                    <x-Inputs.checkbox name="is_new" id="new-customer" label="New" :value="old('is_new', $model->is_new ?? false)" />
                </div>
            </div>

            {{-- <table id="item_table" class="table table-striped table-bordered order-column template-table"
                data-sr-table-template-min-row="1" data-sr-last-id="0">
                <thead>
                    <tr>
                        <th class="text-center" style="width : 80px;">
                            <span class="sr-table-template-add">
                                <i class="fas fa-plus-circle text-success icon"></i>
                            </span>
                        </th>
                        <th style="width : 50%;">Item</th>
                        <th style="width : 15%;">Price</th>
                        <th style="width : 15%;">Min. Qty To Purchase</th>
                        <th style="width : 20%;">Amount</th>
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
                            <input type="hidden" name="quotation_items[(sr-counter)][id]" />
                            <x-Inputs.drop-down name="quotation_items[(sr-counter)][item_id]" label="" :list="$itemList"
                                class="form-control" />
                        </td>
                        <td>
                            <x-Inputs.text-field name="quotation_items[(sr-counter)][price]" label=""
                                class="form-control validate-float price" />
                        </td>
                        <td>
                            <x-Inputs.text-field name="quotation_items[(sr-counter)][qty]" label=""
                                class="form-control validate-float qty" />
                        </td>
                        <td>
                            <x-Inputs.text-field name="quotation_items[(sr-counter)][amount]" label=""
                                class="form-control validate-float amount" readonly />
                        </td>
                    </tr>
                    <?php
                    $quotation_items = old('quotation_items', $quotation_items ?? []);
                    ?>
                    @foreach ($quotation_items as $k => $quotation_items)
                        <?php $id = $quotation_items['id'] ?? $k; ?>
                        <tr class="" sr-id="{{ $id }}">
                            <td>
                                <input type="hidden" name="quotation_items[{{ $id }}][id]" value="{{ $id }}" /> 
                                <span class="sr-table-template-delete">
                                    <i class="fas fa-times-circle text-danger icon"></i>
                                </span>
                            </td>
                            <td>
                                <?php $value = old('quotation_items.item_id.' . $loop->index, $quotation_items['item_id'] ?? ''); ?>
                                <x-Inputs.drop-down name="quotation_items[{{ $id }}][item_id]" label="" :list="$itemList"
                                    :value="$value" class="form-control select2" :mandatory="true" />
                            </td>
                            <td>
                                <?php $value = old('quotation_items.price.' . $loop->index, $quotation_items['price'] ?? ''); ?>
                                <x-Inputs.text-field name="quotation_items[{{ $id }}][price]" label="" :value="$value"
                                    class="form-control validate-float price" :mandatory="true" />
                            </td>
                            <td>
                                <?php $value = old('quotation_items.qty.' . $loop->index, $quotation_items['qty'] ?? ''); ?>
                                <x-Inputs.text-field name="quotation_items[{{ $id }}][qty]" label="" :value="$value"
                                    class="form-control validate-float qty" :mandatory="true" />
                            </td>
                            <td>
                                <?php $value = old('quotation_items.amount.' . $loop->index, $quotation_items['amount'] ?? ''); ?>
                                <x-Inputs.text-field name="quotation_items[{{ $id }}][amount]" label="" :value="$value"
                                    class="form-control validate-float amount" :mandatory="true" readonly />
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table> --}}

            <table id="item_table" class="table table-striped table-bordered order-column template-table"
                data-sr-table-template-min-row="1" data-sr-last-id="0">
                <thead>
                    <tr>
                        <th class="text-center" style="width : 50px;">
                            <span class="sr-table-template-add">
                                <i class="fas fa-plus-circle text-success icon"></i>
                            </span>
                        </th>
                        <th style="width : 35%;">Item</th>
                        <th style="width : 10%;">Weight</th>
                        <th style="width : 10%;">Min. Qty</th>
                        <th style="width : 15%;">Price</th>
                        <th style="width : 10%;">Color</th>
                        <th style="width : 10%;">Remarks</th>
                        <th style="width : 10%;">Amount</th>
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
                            <input type="hidden" name="quotation_items[(sr-counter)][id]" />
                            <x-Inputs.drop-down name="quotation_items[(sr-counter)][item_id]" label=""
                                :list="$itemList" class="form-control item_id" />
                            <span class="weight_span"></span>
                        </td>
                        <td>
                            <x-Inputs.text-field name="quotation_items[(sr-counter)][weight]" label=""
                                class="form-control validate-float cal_amount weight" />
                        </td>
                        <td>
                            <x-Inputs.text-field name="quotation_items[(sr-counter)][qty]" label=""
                                class="form-control validate-float cal_amount qty" />
                        </td>
                        <td>
                            <x-Inputs.text-field name="quotation_items[(sr-counter)][price]" label=""
                                class="form-control validate-float cal_amount price" />
                        </td>
                        <td>
                            <x-Inputs.text-field name="quotation_items[(sr-counter)][color]" label=""
                                class="form-control color" />
                        </td>
                        <td>
                            <x-Inputs.text-field name="quotation_items[(sr-counter)][remarks]" label=""
                                class="form-control remarks" />
                        </td>
                        <td>
                            <span class="amount"></span>
                            <input type="hidden" name="quotation_items[(sr-counter)][amount]" class="amount" />
                        </td>
                    </tr>
                    <?php
                    $quotation_items = old('quotation_items', $quotation_items ?? []);
                    ?>
                    @foreach ($quotation_items as $k => $sale_item)
                        <?php $id = $sale_item['id'] ?? $k; ?>
                        <tr class="" sr-counter="{{ $id }}">
                            <td>
                                <input type="hidden" name="quotation_items[{{ $id }}][id]"
                                    value="{{ $sale_item['id'] }}" />
                                <span class="sr-table-template-delete">
                                    <i class="fas fa-times-circle text-danger icon"></i>
                                </span>
                            </td>
                            <td>
                                <?php $value = $sale_item['item_id'] ?? ''; ?>
                                <x-Inputs.drop-down name="quotation_items[{{ $id }}][item_id]"
                                    errorName="quotation_items.{{ $id }}.item_id" label="" :list="$itemList"
                                    :value="$value" class="form-control select2 item_id" :mandatory="true" />
                                <span class="weight_span">Weight : </span>
                            </td>
                            <td>
                                <?php $value = $sale_item['weight'] ?? ''; ?>
                                <x-Inputs.text-field name="quotation_items[{{ $id }}][weight]"
                                    errorName="quotation_items.{{ $id }}.weight" label="" :value="$value"
                                    class="form-control validate-float cal_amount weight" :mandatory="true" />
                            </td>
                            <td>
                                <?php $value = $sale_item['qty'] ?? ''; ?>
                                <x-Inputs.text-field name="quotation_items[{{ $id }}][qty]"
                                    errorName="quotation_items.{{ $id }}.qty" label="" :value="$value"
                                    class="form-control validate-float cal_amount qty" :mandatory="true" />
                            </td>
                            <td>
                                <?php $value = $sale_item['price'] ?? ''; ?>
                                <x-Inputs.text-field name="quotation_items[{{ $id }}][price]"
                                    errorName="quotation_items.{{ $id }}.price" label="" :value="$value"
                                    class="form-control validate-float cal_amount price" :mandatory="true" />
                            </td>
                            <td>
                                <?php $value = $sale_item['color'] ?? ''; ?>
                                <x-Inputs.text-field name="quotation_items[{{ $id }}][color]"
                                    errorName="quotation_items.{{ $id }}.color" label="" :value="$value"
                                    class="form-control color" :mandatory="true" />
                            </td>
                            <td>
                                <?php $value = $sale_item['remarks'] ?? ''; ?>
                                <x-Inputs.text-field name="quotation_items[{{ $id }}][remarks]"
                                    errorName="quotation_items.{{ $id }}.remarks" label="" :value="$value"
                                    class="form-control remarks" :mandatory="true" />
                            </td>
                            <td>
                                <span class="amount">{{ number_format($model->amount, 2, '.', '') }}</span>
                                <input type="hidden" name="quotation_items[{{ $id }}][amount]"
                                    value="{{ $model->amount }}" class="amount" />
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="row mb-3 mt-3">
                <div class="col-md-6">
                    {{-- <x-Inputs.text-area name="narration" label="Narration" :value="$model->narration" :mandatory="true" /> --}}
                    <x-Inputs.text-area name="comments" label="Comments" :value="$model->comments" />
                        <div class="mb-3">
                        <label for="" class="form-label">Terms & Conditions</label>
                        <textarea name="terms" id="terms" cols="30" rows="6" class="form-control">
                            {{ old('terms', $model->terms ?? $company->terms) }}
                        </textarea>
                    </div>
                </div>
                <div class="col-md-6 text-right">
                    <div>
                        <div class="pull-right" style="width: 300px;">
                            <div class="row mb-1">
                                <div class="col-6" style="padding-top: 7px;">
                                    GST :
                                </div>
                                <div class="col-6">
                                    <x-Inputs.text-field name="other_charge" :value="$model->other_charge"
                                        class="form-control cal_amount other_charge" label="" />
                                </div>
                            </div>
                            {{-- <div class="row mb-1">
                                <div class="col-6" style="padding-top: 7px;">
                                    Freight :
                                </div>
                                <div class="col-6">
                                    <x-Inputs.text-field name="freight" :value="$model->freight"
                                        class="form-control cal_amount freight" label="" />
                                </div>
                            </div>
                            <div class="row mb-1">
                                <div class="col-6" style="padding-top: 7px;">
                                    Discount :
                                </div>
                                <div class="col-6">
                                    <x-Inputs.text-field name="discount" :value="$model->discount"
                                        class="form-control cal_amount discount" label="" />
                                </div>
                            </div> --}}
                        </div>
                        <div style="clear: both;"></div>
                    </div>
                    <label class="form-label">
                        Total Amount :
                        <span class="total_amount"></span>
                        <input type="hidden" name="amount" class="total_amount">
                    </label>
                    {{-- <br />
                    <label class="form-label">
                        Total IGST :
                        <span class="total_igst"></span>
                        <input type="hidden" name="igst" class="total_igst">
                    </label>
                    <br />
                    <label class="form-label">
                        Total SGST :
                        <span class="total_sgst"></span>
                        <input type="hidden" name="sgst" class="total_sgst">
                    </label>
                    <br />
                    <label class="form-label">
                        Total CGST :
                        <span class="total_cgst"></span>
                        <input type="hidden" name="cgst" class="total_cgst">
                    </label> --}}
                    <br />
                    <label class="form-label">
                        Total Receivable :
                        <span class="receivable_amount"></span>
                        <input type="hidden" name="receivable_amount" class="receivable_amount">
                    </label>
                </div>
            </div>
            <div class="col-md-6 mb-2">
                <x-Inputs.drop-down name="status" id="status-dropdown" label="Status" :list="$quotationstatusList"
                    class="form-control select2" :value="old('status', $model->status ?? '')" :mandatory="true" />
            </div>
            <div class="row status-dependent" id="follow-up-fields" style="display: none;">
                <div class="col-md-6 mb-2">
                    <x-Inputs.drop-down name="follow_up_user_id" label="Follow Up By *" :list="$userList"
                        :value="old('follow_up_user_id', $model->follow_up_user_id ?? '')" class="form-control select2" />
                </div>
                <div class="col-md-6 mb-2">
                    <x-Inputs.text-field name="follow_up_date" class="form-control date-picker" :value="old('follow_up_date', $model->follow_up_date ?? '')"
                        label="Follow Up Date" />
                </div>
                <div class="col-md-6 mb-2">
                    <x-Inputs.drop-down name="follow_up_type" label="Follow Up Type *" :list="$followtypeList"
                        :value="old('follow_up_type', $model->follow_up_type ?? '')" class="form-control select2" />
                </div>
            </div>
            {{-- <div class="mb-3">
                <label>Attachments</label>
                <input type="file" name="file[]" id="files" multiple class="form-control" />
                <div id="selected-files"></div>

            </div>
            @if (isset($model) && !empty($model->quotationFiles) && count($model->quotationFiles) > 0)
                <table class="table">
                    <thead>
                        <tr>
                            <th>File</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($model->quotationFiles as $file)
                            <tr id="file-row-{{ $file->id }}">
                                <td>{{ basename($file->file) }}</td>
                                <td>
                                    <a href="{{ Storage::url($file->file) }}" download
                                        class="btn btn-sm btn-primary">Download</a>
                                    <button type="button" class="btn btn-sm btn-danger delete-file"
                                        data-id="{{ $file->id }}">Delete</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif --}}
            <div class="form-buttons">
                <button type="submit" class="btn btn-primary">Save</button>
                <button type="reset" class="btn btn-secondary">Reset</button>
            </div>
        </div>
    </form>

    <script type="text/javascript">
        $(function() {

            tinymce.init({
            selector: '[name=terms]',
            height: 420,
            branding: false,
            plugins: 'lists link image paste table fullscreen',
            toolbar: `undo redo | bold italic underline | alignleft
                    aligncenter alignright alignjustify | bullist numlist outdent indent
                    | table |link image | fullscreen`,
        });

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

            function toggleCustomerFields() {
                if ($('#new-customer').is(':checked')) {
                    $('#new-customer-fields').show().find('input, select, textarea').attr("required", true);
                    $('#existing-customer-fields').closest('.existing-customer').hide().find('select')
                        .removeAttr("required").val('');
                } else {
                    $('#new-customer-fields').hide().find('input, select, textarea')
                        .removeAttr("required").val('');
                    $('#existing-customer-fields').closest('.existing-customer').show().find('select').attr(
                        "required",
                        true);
                }
            }

            $('#new-customer').change(toggleCustomerFields);
            toggleCustomerFields();

            function toggleStatusFields(clearValues = false) {
                let selectedStatus = $('#status-dropdown').val();

                $('.status-dependent').hide().find('input, select, textarea')
                    .removeAttr("required");

                if (clearValues) {
                    $('.status-dependent').find('input, select, textarea').val('');
                }

                if (selectedStatus === 'follow_up') {
                    $('#follow-up-fields').show().find('input, select, textarea').attr("required", true);
                }
            }

            toggleStatusFields(false);


            $('#status-dropdown').change(function() {
                toggleStatusFields(true);
            });

            // $('.delete-file').click(function() {
            //     let fileId = $(this).data('id');
            //     let row = $(this).closest('tr');
            //     $.ajax({
            //         url: '{{ route('quotations.attachment.delete', '') }}/' + fileId,
            //         type: 'DELETE',
            //         headers: {
            //             'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            //         },
            //         success: function(response) {
            //             row.remove();
            //         },
            //         error: function() {
            //             alert('Error deleting file');
            //         }
            //     });
            // });


            // $(document).on("keyup", ".price, .qty", function() {
            //     let row = $(this).closest("tr");
            //     let price = parseFloat(row.find(".price").val()) || 0;
            //     let qty = parseFloat(row.find(".qty").val()) || 0;
            //     let total = price * qty;

            //     row.find(".amount").val(total.toFixed(2));
            // });


            // document.getElementById("files").addEventListener("change", function(event) {
            //     let fileList = event.target.files;
            //     let selectedFilesContainer = document.getElementById("selected-files");
            //     selectedFilesContainer.innerHTML = "";

            //     for (let i = 0; i < fileList.length; i++) {
            //         let fileName = fileList[i].name;
            //         let fileItem = document.createElement("div");
            //         fileItem.textContent = fileName;
            //         selectedFilesContainer.appendChild(fileItem);
            //     }
            // });

            // new updated for Quotation
            function cal_total_amounts() {
                var total_amount = 0;
                // total_igst = 0,
                // total_sgst = 0,
                // total_cgst = 0;

                $("#item_table tbody tr").each(function() {
                    var _tr = $(this);

                    var qty = _tr.find("input.qty").val();
                    qty = qty ? parseFloat(qty) : 0;

                    var price = _tr.find("input.price").val();
                    price = price ? parseFloat(price) : 0;

                    var weight = _tr.find("input.weight").val();
                    weight = weight ? parseFloat(weight) : 0;

                    var total_weight = qty * weight;
                    var amount = total_weight * price;

                    // var amount = price * qty;
                    total_amount += amount;
                });

                $("span.total_amount").html(total_amount.toFixed(2));
                $("input.total_amount").val(total_amount.toFixed(2));

                // var freight = $("input.freight").val();
                // freight = freight ? parseFloat(freight) : 0;

                var other_charge = $("input.other_charge").val();
                other_charge = other_charge ? parseFloat(other_charge) : 0;

                var discount = $("input.discount").val();
                discount = discount ? parseFloat(discount) : 0;

                var receivable_amount = total_amount + other_charge - discount;

                $("span.receivable_amount").html(receivable_amount.toFixed(2));
                $("input.receivable_amount").val(receivable_amount.toFixed(2));
            }

            cal_total_amounts();

            $(document).on("keyup", "input.cal_amount", function() {
                var _tr = $(this).closest("tr");

                var qty = _tr.find("input.qty").val();
                qty = qty ? parseFloat(qty) : 0;

                var price = _tr.find("input.price").val();
                price = price ? parseFloat(price) : 0;

                var weight = _tr.find("input.weight").val();
                    weight = weight ? parseFloat(weight) : 0;

                var total_weight = qty * weight;
                var amount = total_weight * price;

                // var amount = price * qty;

                _tr.find("span.amount").html(amount.toFixed(2));
                _tr.find("input.amount").val(amount.toFixed(2));
            });

            $(document).on("blur", "input.cal_amount", function() {
                cal_total_amounts();
            });

            $("input.cal_amount").trigger("keyup");

            $(document).on("change", ".item_id", function() {
                var _tr = $(this).closest("tr");
                var v = $(this).val();
                if (v && v != "0") {

                    ajaxGetJson("/item-ajax_get/" + v, function(response) {
                        _tr.find(".price").val(response['data']['selling_price']);
                        _tr.find(".weight").val(response['data']['weight']);
                        _tr.find(".weight_span").html("Weight: " + response['data']['weight']);

                    });
                }
            });

            $("#party_id").change(function(e, opt) {

                var v = $(this).val();
                if (v && v != "0") {
                    ajaxGetJson("/party-ajax_get/" + v, function(response) {
                        party = response['data'];
                        console.log(party);
                        if (opt == "undefined") {
                            $(".item_id").trigger("change");
                        }
                    });
                } else {
                    party = null;
                }
            });

            $("#party_id").trigger("change", {
                pageLoad: true
            });

            $("form").submit(function() {
                if (!form_check_unique_list(".item_id")) {
                    $.events.onUserError("Duplicate Items");
                    return false;
                }

                $(".sr-table-template-row select, .sr-table-template-row input").attr("disabled", true);
            });
        });
    </script>
@endsection
