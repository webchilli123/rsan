<div class="card summary-card">

    <div class="card-header">
        <x-Backend.pagination-links :records="$records" />
    </div>

    <div class="card-body">
        <table class="table table-striped table-bordered table-hover mb-0">
            <thead>
                <tr>
                    <th class="text-center" style="width: 8%"><?= sortable_anchor('id', 'ID') ?></th>
                    <th>Name</th>
                    <th>Item</th>
                    <th>Version</th>
                    {{-- <th style="width: 15%">Amount Info</th> --}}
                    {{-- <th style="width: 15%">Info</th> --}}
                    <th style="width: 12%">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($records as $record)
                <tr>
                    <td class="text-center">{{ $record->id }}</td>
                    <td>{{ $record->name }}</td>
                    <td>{{ $record->item->sku }}</td>
                    <td>{{ $record->version }}</td>
                    <td>
                        <x-Backend.summary-comman-actions :id="$record->id" :routePrefix="$routePrefix" />

                        {{-- <br/><br/>
                        
                        <a href="{{ route('purchase-bill-item-movement.index', ['purchase_bill_id' => $record->id]) }}" 
                            class="btn btn-secondary btn-sm summary-action-button">
                            <i class="fas fa-suitcase"></i> Move Items To Warehouse
                        </a>
                        
                        <br/><br/>
                        
                        <a href="{{ route($routePrefix . '.return_items', ['id' => $record->id]) }}" 
                            class="btn btn-secondary btn-sm summary-action-button">
                            <i class="fas fa-suitcase"></i> Return
                        </a>
                        
                        <br/><br/> --}}
                        <br/>

                        <span class="btn btn-info btn-sm css-toggler"
                            data-sr-css-class-toggle-target="#record-{{ $record->id }}" data-sr-css-class-toggle-class="hidden"
                        >
                            Details
                        </span>
                    </td>
                </tr>
                <tr id="record-{{ $record->id }}" class="hidden">
                    <td></td>
                    <td colspan="6">
                        <h4>Items</h4>
                        <table class="table table-striped table-bordered table-hover mb-0 sub-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Item</th>
                                    <th>Qty</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($record->bomItems as $k => $purchase_bill_item)
                                <tr>
                                    <td><?= $k + 1 ?></td>
                                    <td>{{ $purchase_bill_item->item->getDisplayName() }}</td>
                                    <td>{{ $purchase_bill_item->qty }}</td>
                                </tr>

                                @endforeach
                            </tbody>
                        </table>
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