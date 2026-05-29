@extends($layout)

@section('content')
    <?php
    $page_header_links = [['title' => 'Summary', 'url' => route($routePrefix . '.index')]];
    ?>

    @include($partial_path . '.page_header')

    <x-Backend.form-errors />

    <form action="{{ $form['url'] }}" method="POST" enctype="multipart/form-data">
    {!! csrf_field() !!}
    {{ method_field($form['method']) }}

    <div class="col-md-12">

        {{-- BASIC DETAILS --}}
        <div class="card mb-3">
            <div class="card-header bg-primary text-white">
                <strong>Basic Details</strong>
            </div>

            <div class="card-body">
                <div class="row">

                    <div class="col-md-4">
                        <x-Inputs.text-field
                            name="name"
                            label="Name"
                            :value="$model->name"
                            placeholder="Enter Name"
                            mandatory="true"
                        />
                    </div>

                    <div class="col-md-4">
                        <x-Inputs.text-field
                            name="email"
                            label="Email"
                            :value="$model->email"
                            placeholder="Enter Email"
                        />
                    </div>

                    <div class="col-md-4">
                        <x-Inputs.text-field
                            name="mobile"
                            label="Mobile"
                            :value="$model->mobile"
                            placeholder="Enter Mobile"
                            mandatory="true"
                        />
                    </div>

                </div>
            </div>
        </div>

        {{-- ORGANIZATION DETAILS --}}
        <div class="card mb-3">
            <div class="card-header bg-secondary text-white">
                <strong>Organization Details</strong>
            </div>

            <div class="card-body">
                <div class="row">

                    <div class="col-md-6">
                        <x-Inputs.drop-down
                            name="department_id"
                            label="Department"
                            :list="$records['departments']"
                            class="select2"
                            mandatory="true"
                            :value="$model->department_id"
                        />
                    </div>

                    <div class="col-md-6">
                        <x-Inputs.drop-down
                            name="designation_id"
                            label="Designation"
                            :list="$records['designations']"
                            class="select2"
                            mandatory="true"
                            :value="$model->designation_id"
                        />
                    </div>

                </div>
            </div>
        </div>

        {{-- ADDRESS DETAILS --}}
        <div class="card mb-3">
            <div class="card-header bg-primary text-white">
                <strong>Address Details</strong>
            </div>

            <div class="card-body">
                <div class="row">

                    <div class="col-md-6">
                        <x-Inputs.drop-down
                            name="current_state_id"
                            id="cState"
                            label="Current State"
                            :list="$records['states']"
                            class="select2"
                            :value="$model->current_state_id"
                        />
                    </div>

                    <div class="col-md-6">
                        <x-Inputs.drop-down
                            name="current_city_id"
                            id="cCity"
                            label="Current City"
                            class="select2"
                            :data-id="$model->current_city_id"
                        />
                    </div>

                    {{-- <div class="col-md-6 mt-2">
                        <x-Inputs.drop-down
                            name="permanent_state_id"
                            id="pState"
                            label="Permanent State"
                            :list="$records['states']"
                            class="select2"
                            mandatory="true"
                            :value="$model->permanent_state_id"
                        />
                    </div>

                    <div class="col-md-6 mt-2">
                        <x-Inputs.drop-down
                            name="permanent_city_id"
                            id="pCity"
                            label="Permanent City"
                            class="select2"
                            mandatory="true"
                            :data-id="$model->permanent_city_id"
                        />
                    </div> --}}

                </div>
            </div>
        </div>

        {{-- OTHER DETAILS --}}
        <div class="card mb-3">
            <div class="card-header bg-secondary text-white">
                <strong>Other Information</strong>
            </div>

            <div class="card-body">
                <div class="row">

                    {{-- <div class="col-md-6">
                        <x-Inputs.file-field
                            type="file"
                            label="Image"
                            name="image"
                        />
                    </div> --}}

                    <div class="col-md-6" style="padding-top: 35px;">
                        <x-Inputs.checkbox
                            name="is_active"
                            label="Active"
                            :value="$model->is_active"
                        />
                    </div>

                </div>
            </div>
        </div>

        {{-- FORM BUTTONS --}}
        <div class="form-buttons">
            <button type="submit" class="btn btn-primary">Submit</button>
            <button type="reset" class="btn btn-secondary">Reset</button>
        </div>

    </div>
</form>


@endsection

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>

<script>
    $(document).ready(function() {

        var cId = $('#cCity').data('id');

        if (cId && cId != '' && cId != 'undefined') {

            $('#cCity option:eq(0)').remove();

            $.ajax({
                url: '/cityname/' + cId,
                type: 'GET',
                dataType: 'json',
                success: function(data) {
                    if (data.cities) {
                        $.each(data.cities, function(id, name) {
                            $('#cCity').append('<option value="' + id + '">' +
                                name + '</option>');
                        });
                    } else {
                        $('#cCity').append('<option value="">No Records Found</option>')
                    }
                }
            })

        }

        var pId = $('#pCity').data('id');

        if (pId && pId != '' && pId != 'undefined') {

            $('#pCity option:eq(0)').remove();

            $.ajax({
                url: '/cityname/' + pId,
                type: 'GET',
                dataType: 'json',
                success: function(data) {
                    if (data.cities) {
                        $.each(data.cities, function(id, name) {
                            $('#pCity').append('<option value="' + id + '">' +
                                name + '</option>');
                        });
                    } else {
                        $('#pCity').append('<option value="">No Records Found</option>')
                    }
                }
            })

        }
        // state city dropdown
        function updateCities(stateId, selectedId) {

            $('#' + selectedId).html('<option value="">Select</option>');

            $.ajax({
                url: '/cities/' + stateId,
                type: 'GET',
                dataType: 'json',
                success: function(data) {
                    if (data.cities) {
                        $.each(data.cities, function(id, name) {
                            $('#' + selectedId).append('<option value="' + id + '">' +
                                name + '</option>');
                        });
                    } else {
                        $('#' + selectedId).append('<option value="">No Records Found</option>')
                    }
                },
            })

        }

        // current state city
        $('#cState').on('change', function() {
            var stateId = $(this).val();
            if (stateId) {
                updateCities(stateId, 'cCity');
            } else {
                $('#cCity').html('<option value="">Select</option>');
            }
        });

        // permanent state city
        $('#pState').on('change', function() {
            var stateId = $(this).val();
            if (stateId) {
                updateCities(stateId, 'pCity');
            } else {
                $('#pCity').html('<option value="">Select</option>');
            }
        });

    })
</script>