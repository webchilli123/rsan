<div class="card summary-card">

    <div class="card-header">
        <x-Backend.pagination-links :records="$records" />
    </div>

    <div class="card-body">

        <div class="d-flex flex-wrap gap-2 action-buttons">
            <a class="btn btn-info waves-effect waves-light"
                href="{{ url(route($routePrefix . '.csv', $search)) }}">Export CSV</a>
        </div>

        <table class="table table-striped table-bordered table-hover mb-0">
            <thead>
                <tr>
                    <th><?= sortable_anchor('id', 'ID') ?></th>
                    <th><?= sortable_anchor('name', 'Name') ?></th>
                    <th>Image</th>
                    <th>Item Info</th>
                    <th>Active / De-Active</th>
                    <th>Info</th>
                    <th style="width: 12%">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($records as $record)
                    <tr>
                        <td>{{ $record->id }}</td>
                        <td>
                            {{ strtoupper($record->getDisplayName()) }}
                        </td>
                        <td>
                            @if ($record->image)
                                <img src="{{ asset('uploads/items/' . $record->image) }}" width="80">
                            @endif
                        </td>
                        <td>
                            Sku : {{ $record->sku }}
                            <br />
                            Specification : {{ $record->specification }}
                            <br />
                            Cateogry : {{ $record->itemCategory->name }}
                            <br />
                            Unit : {{ $record->unit->name }}
                            <br />
                            weight : {{ $record->weight }}
                            <br />
                            Available Quantity : {{ $record->warehouseStocks->weight_qty ?? '0' }}
                        </td>
                        <td>
                            <x-backend.active-deactive :isActive="$record->is_active" :routePrefix="$routePrefix" :id="$record->id" />
                        </td>
                        <td>
                            <x-Backend.index-table-info :record="$record" :userList="$userListCache" />
                            <br>
                            <br>
                            @if ($record->is_finished)
                                <span class="badge badge-info">Finished</span>
                            @endif
                        </td>
                        <td>
                            <x-Backend.summary-comman-actions :id="$record->id" :routePrefix="$routePrefix" />
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-footer">
        <x-Backend.pagination-links :records="$records" />
    </div>
</div>
