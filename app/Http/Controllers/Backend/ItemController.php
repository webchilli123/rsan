<?php

namespace App\Http\Controllers\Backend;

use App\Helpers\CsvUtility;
use App\Helpers\DateUtility;
use App\Helpers\FileUtility;
use App\Helpers\Util;
use App\Models\Brand;
use App\Models\Item;
use App\Models\Unit;
use App\Models\ItemBrand;
use App\Models\ItemGroup;
use App\Models\ItemCategory;
use App\Models\Product;
use App\Models\Warehouse;
use App\Models\Setting;
use App\Models\User;
use App\Models\WarehouseStock;
use Exception;
use Illuminate\Http\Request;
use Yajra\DataTables\DataTables;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;
use Milon\Barcode\DNS1D;
use Illuminate\Support\Facades\Storage;

class ItemController extends BackendController
{
    public String $routePrefix = "item";
    public $modelClass = Item::class;

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $records = $this->getPaginagteRecords($this->_getBuilder(), Route::currentRouteName());

        $this->setForView(compact("records"));

        return $this->viewIndex(__FUNCTION__);
    }

    private function _getBuilder()
    {
        $cache_key = Route::currentRouteName();

        $conditions = $this->getConditions($cache_key . ".1", [
            ["field" => "name", "type" => "string"],
            ["field" => "sku", "type" => "string"],
            ["field" => "is_active", "type" => "int"],
        ]);

        $builder = $this->modelClass::where($conditions)->with([
            "unit",
            "itemCategory",
            "warehouseStocks"
        ])
            ->orderBy('id', 'DESC');

        return $builder;
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $model = new $this->modelClass();

        $form = [
            'url' => route($this->routePrefix . '.store'),
            'method' => 'POST',
        ];

        $model->is_active = 1;

        $this->_set_form_list(null);

        $this->setForView(compact("model", 'form'));

        return $this->view("form");
    }

    private function _set_form_list($model)
    {

        $conditions = [
            "or_id" => []
        ];

        if ($model && $model->brand_id) {
            $conditions["or_id"] = $model->brand_id;
        }

        $brandList = Brand::getList("id", "name", $conditions);

        $conditions = [
            "or_id" => []
        ];

        if ($model && $model->unit_id) {
            $conditions["or_id"] = $model->unit_id;
        }

        $unitList = Unit::getList("id", "name", $conditions);

        $conditions = [
            "or_id" => []
        ];

        if ($model && $model->item_category_id) {
            $conditions["or_id"] = $model->item_category_id;
        }

        $categoryList = ItemCategory::getList("id", "name", $conditions);

        $conditions = [
            "or_id" => []
        ];

        if ($model && $model->item_group_id) {
            $conditions["or_id"] = $model->item_group_id;
        }

        $groupList = ItemGroup::getList("id", "name", $conditions);

        $conditions = [
            "or_id" => []
        ];

        if ($model && $model->warehouse_id) {
            $conditions["or_id"] = $model->warehouse_id;
        }

        $warehouseList = Warehouse::getList("id", "name", $conditions);

        $item_sku_pattern = Setting::getValueOrFail("item_sku_pattern");

        $this->setForView(compact('brandList', 'warehouseList', 'groupList', 'categoryList', 'unitList', 'item_sku_pattern'));
    }

    private function _get_comman_validation_rules()
    {
        return [
            'is_finished'      => 'required|in:0,1',
            'image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'warehouse_id'     => 'required|exists:warehouses,id',
            // 'opening_stock'    => 'nullable|numeric|min:0',
            'opening_stock_weight'    => 'nullable|numeric|min:0',
            'min_stock'        => 'nullable|numeric|min:0',
            'max_stock'        => 'nullable|numeric|min:0',
            'unit_id'          => 'required|exists:units,id',
            'brand_id' => 'required|exists:brands,id',
            'item_category_id' => 'required|exists:item_categories,id',
            'name'             => 'required|string|max:255',
            'specification'    => 'nullable|string',
            'sku'              => 'required|string|max:255',
            'weight'           => 'nullable|decimal:0,3',
            'purchase_price'   => 'nullable|numeric|min:0',
            'selling_price'    => 'nullable|numeric|min:0',
            'gst'              => 'nullable|numeric|min:0|max:100',
            'discount'         => 'nullable|numeric|min:0|max:100',
            'is_active'        => 'nullable|in:0,1',
        ];
    }

    private function _get_comman_validation_messages()
    {
        return [

            // is_finished
            'is_finished.required' => 'Please select whether the item is finished or not.',
            'is_finished.in'       => 'Invalid value for finished item.',

            // warehouse
            'warehouse_id.required' => 'Please select a warehouse.',
            'warehouse_id.exists'   => 'Selected warehouse does not exist.',

            // stock
            'opening_stock.numeric' => 'Opening stock must be a number.',
            'opening_stock.min'     => 'Opening stock cannot be negative.',

            'min_stock.numeric' => 'Minimum stock must be a number.',
            'min_stock.min'     => 'Minimum stock cannot be negative.',

            'max_stock.numeric' => 'Maximum stock must be a number.',
            'max_stock.min'     => 'Maximum stock cannot be negative.',

            // unit
            'unit_id.required' => 'Please select a unit.',
            'unit_id.exists'   => 'Selected unit is invalid.',

            // item group
            'item_group_id.required' => 'Please select an item group.',
            'item_group_id.exists'   => 'Selected item group is invalid.',

            // item category
            'item_category_id.required' => 'Please select an item category.',
            'item_category_id.exists'   => 'Selected item category is invalid.',

            // name
            'name.required' => 'Item name is required.',
            'name.max'      => 'Item name cannot be longer than 255 characters.',

            // specification
            'specification.string' => 'Specification must be valid text.',

            // SKU
            'sku.required' => 'SKU is required.',
            'sku.max'      => 'SKU cannot be longer than 255 characters.',

            // prices
            'purchase_price.numeric' => 'Purchase price must be a number.',
            'purchase_price.min'     => 'Purchase price cannot be negative.',

            'selling_price.numeric' => 'Selling price must be a number.',
            'selling_price.min'     => 'Selling price cannot be negative.',

            // GST
            'gst.numeric' => 'GST must be a number.',
            'gst.min'     => 'GST cannot be less than 0.',
            'gst.max'     => 'GST cannot be more than 100.',

            // discount
            'discount.numeric' => 'Discount must be a number.',
            'discount.min'     => 'Discount cannot be less than 0.',
            'discount.max'     => 'Discount cannot be more than 100.',

            // weght
            'weight.decimal' => 'Weight must be a valid number with up to 3 decimal places.',

            // active
            'is_active.in' => 'Invalid status selected.',
        ];
    }

    public function store(Request $request)
    {
        $rules = $this->_get_comman_validation_rules();
        $messages = $this->_get_comman_validation_messages();
        // dd($request->all());

        $rules = array_merge($rules, [
            'sku' => 'required|min:2|max:255|unique:' . $this->tableName,
            'name' => 'required|min:2|max:255|unique:' . $this->tableName,
        ]);

        $validatedData = $request->validate($rules, $messages);
        // dd($validatedData);
        try {

            // if ($request->hasFile('image')) {
            //     $validatedData['image'] = $request->file('image')->store('items', 'public');
            // }

            if ($request->hasFile('image')) {

                $file = $request->file('image');

                // create unique filename
                $filename = time() . '_' . $file->getClientOriginalName();

                // move to public/uploads/items
                $file->move(public_path('uploads/items'), $filename);

                // save in DB
                $validatedData['image'] = $filename;
            }

            $item = $this->modelClass::create($validatedData);

            // if (!empty($request->opening_stock) && $request->opening_stock > 0) {
            //     WarehouseStock::updateQty(
            //         $request->warehouse_id,
            //         $item->id,
            //         $request->opening_stock,
            //         $request->purchase_price ?? null,
            //         true
            //     );
            // }

            // if (!empty($request->opening_stock) && $request->opening_stock > 0) {
            if (!empty($request->opening_stock_weight) && $request->opening_stock_weight > 0) {
                WarehouseStock::updateQty(
                    $request->warehouse_id,
                    $item->id,
                    // $request->opening_stock,
                    $request->opening_stock_weight ?? 0,
                    $request->purchase_price ?? null,
                    true
                );
            }

            return back()->with('success', 'Record created successfully');
        } catch (Exception $ex) {
            return back()->withInput()->with('fail', $ex->getMessage());
        }
    }

    public function edit($id)
    {
        $model = $this->modelClass::findOrFail($id);

        $form = [
            'url' => route($this->routePrefix . '.update', $id),
            'method' => 'PUT',
        ];

        $this->_set_form_list($model);

        $this->setForView(compact("model", "form"));

        return $this->view("form");
    }


    public function update(Request $request, $id)
    {
        $rules = $this->_get_comman_validation_rules();

        $validatedData = $request->validate(array_merge($rules, [
            'sku' => [
                "required",
                "min:2",
                "max:255",
                Rule::unique($this->tableName)->where(function ($query) use ($request, $id) {
                    return $query
                        ->where('id',  '<>', $id)
                        ->where('sku', $request->input('sku'));
                })
            ],
            'name' => [
                "required",
                "min:2",
                "max:255",
                Rule::unique($this->tableName)->where(function ($query) use ($request, $id) {
                    return $query
                        ->where('id',  '<>', $id)
                        ->where('name', $request->input('name'));
                })
            ]
        ]));

        try {
            $model = $this->modelClass::findOrFail($id);

            unset($validatedData['opening_stock']);
            unset($validatedData['opening_stock_weight']);

            // if ($request->hasFile('image')) {
            //     $validatedData['image'] = $request->file('image')->store('items', 'public');
            // }

            // if ($request->hasFile('image')) {

            //     if ($model->image && Storage::disk('public')->exists($model->image)) {
            //         Storage::disk('public')->delete($model->image);
            //     }

            //     $validatedData['image'] = $request->file('image')->store('items', 'public');
            // }

            if ($request->hasFile('image')) {

                // delete old image
                if ($model->image && file_exists(public_path('uploads/items/' . $model->image))) {
                    unlink(public_path('uploads/items/' . $model->image));
                }

                // upload new image
                $file = $request->file('image');
                $filename = time() . '_' . $file->getClientOriginalName();
                $file->move(public_path('uploads/items'), $filename);

                $validatedData['image'] = $filename;
            }

            $model->update($validatedData);

            // if (!empty($request->opening_stock) && $request->opening_stock > 0) {

            //     // Update item opening_stock only if it is empty
            //     if (empty($model->opening_stock)) {
            //         $model->opening_stock = $request->opening_stock;
            //         $model->opening_stock_weight = $request->opening_stock_weight;
            //         $model->save();
            //     }

            //     $stock = WarehouseStock::where('warehouse_id', $request->warehouse_id)
            //         ->where('item_id', $model->id)
            //         ->first();

            //     // Create or update warehouse opening stock only if empty
            //     if (!$stock || empty($stock->opening_qty)) {
            //         WarehouseStock::updateQty(
            //             $request->warehouse_id,
            //             $model->id,
            //             $request->opening_stock,
            //             $request->opening_stock_weight ?? 0,
            //             $request->purchase_price ?? null,
            //             true
            //         );
            //     }
            // }

            if (!empty($request->opening_stock_weight) && $request->opening_stock_weight > 0) {

                // Update item opening_stock only if it is empty
                if (empty($model->opening_stock_weight)) {
                    $model->opening_stock_weight = $request->opening_stock_weight;
                    $model->save();
                }

                $stock = WarehouseStock::where('warehouse_id', $request->warehouse_id)
                    ->where('item_id', $model->id)
                    ->first();

                // Create or update warehouse opening stock only if empty
                if (!$stock || empty($stock->opening_stock_weight)) {
                    WarehouseStock::updateQty(
                        $request->warehouse_id,
                        $model->id,
                        $request->opening_stock_weight ?? 0,
                        $request->purchase_price ?? null,
                        true
                    );
                }
            }

            $model->save();

            return redirect()->route($this->routePrefix . ".index")->with('success', 'Record updated successfully');
        } catch (Exception $ex) {
            return back()->withInput()->with('fail', $ex->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Item  $item
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {

        $id = $this->modelClass::find($id);
        // dd($id);
        return $this->_destroy($id);
    }

    public function set_warehouse_opening_qty($id, Request $request)
    {
        $item = $this->modelClass::with("unit")->findOrFail($id);

        if ($request->isMethod("post")) {
            // dd($request->all());

            $validateData = $request->validate([
                'warehouse_stocks.*.warehouse_id' => 'required',
                'warehouse_stocks.*.opening_qty' => 'required|numeric|min:0'
            ], [
                "warehouse_stocks.*.warehouse_id.required" => "Warehouse is required",
                "warehouse_stocks.*.opening_qty.required" => "Opening Qty is required",
                "warehouse_stocks.*.opening_qty.numeric" => "Opening Qty should be numeric",
                "warehouse_stocks.*.opening_qty.min" => "Opening Qty should be more than or equal to 0",
            ]);

            try {
                $counters = [
                    "Warehouse Stock" => [
                        "Insert" => 0,
                        "Update" => 0,
                    ],
                ];

                $fail_msg_list = [];

                foreach ($validateData['warehouse_stocks'] as $warehouse_stock) {
                    $warehouse_stock['item_id'] = $item->id;

                    $warehouseStockModel = new WarehouseStock();
                    $id = $warehouseStockModel->getUniqueId($warehouse_stock);

                    $is_insert = null;
                    $is_update = null;

                    if ($id) {
                        $warehouseStockModel = WarehouseStock::with("warehouse")->find($id)->first();
                        $warehouseStockModel->fill($warehouse_stock);
                        if ($warehouseStockModel->getAvailabilitQty() < 0) {
                            $qty = abs($warehouseStockModel->qty);
                            $name = $warehouseStockModel->warehouse->getDisplayName();
                            $fail_msg_list[] = "There are some inventory transactions of Warehouse $name, So can not go below $qty";
                        } else {
                            if ($warehouseStockModel->isDirty()) {
                                $warehouseStockModel->save();

                                $counters["Warehouse Stock"]['Update']++;
                            }
                        }
                    } else {
                        $warehouseStockModel->fill($warehouse_stock);
                        $warehouseStockModel->save();
                        $counters["Warehouse Stock"]['Insert']++;
                    }

                    if ($is_insert) {
                    }

                    if ($is_update) {
                    }
                }

                if ($fail_msg_list) {
                    $msg = implode(", ", $fail_msg_list);

                    Session::flash("fail", $msg);

                    return back();
                }

                $msg_list = [];
                foreach ($counters as $title => $arr) {
                    foreach ($arr as $db_op => $counter) {
                        if ($counter > 0) {
                            $msg_list[] = $title . " " . $db_op . " : " . $counter;
                        }
                    }
                }

                if ($msg_list) {
                    $msg = implode(", ", $msg_list);

                    Session::flash("success", $msg);
                }
            } catch (Exception $ex) {
                Session::flash("fail", $ex->getMessage());
            }

            return back();
        }

        $warehouses = Warehouse::with([
            "warehouseStock" => function ($q) use ($id) {
                $q->where("item_id", $id);
            }
        ])->get();

        // dd($warehouses);

        $this->setForView(compact("item", "warehouses"));

        return $this->view(__FUNCTION__);
    }

    public function ajax_get($id)
    {
        $response = ["status" => 1];
        try {
            $model = $this->modelClass::findOrFail($id);

            $response['data'] = $model->toArray();
        } catch (Exception $ex) {
            $response['status'] = 0;
            $response['msg'] = $ex->getMessage();
        }

        return $this->responseJson($response);
    }

    public function csv()
    {
        $builder = $this->_getBuilder();
        $count = $builder->count();

        $this->beforeCSVExport($builder);

        $records = $builder->get()->toArray();



        // d($records); exit;

        $csv_records = [];

        // $item_category_list = Item::getTreeList();

        $yes_no_list = config('constant.yes_no');
        $user_list = User::getListCache();

        foreach ($records as $record) {
            $csv_records[] = [
                'ID' => $record['id'],
                'Item' => $record['item']['name'] ?? "",
                'Brand' => $record['brand']['name'] ?? "",
                'Specification' => $record['specification'] ?? "",
                'Sku' => $record['sku'] ?? "",
                'Capacity' => $record['capacity'] ?? "",
                'Material Type' => $record['material_type'] ?? "",
                'Opening Stock' => $record['opening_stock'] ?? "",
                'Warehouse' => $record['warehouse']['name'] ?? "",
                'Min Stock' => $record['min_stock'] ?? "",
                'Max Stock' => $record['max_stock'] ?? "",
                'Rack Location' => $record['rack_location'] ?? "",
                'Batch' => $record['batch'] ?? "",
                'Purchase Price' => $record['purchase_price'] ?? "",
                'Selling Price' => $record['selling_price'] ?? "",
                'Dicount' => $record['discount'] ?? "",
                'GST Percentage' => $record['gst'] ?? "",
                // 'Unit' => $record['unit']['name'] ?? "",
                // 'HSN' => $record['hsn_code'] ?? "",
                // 'Purchase Rate' => $record['purchase_rate'] ?? "",
                // 'Sale Rate' => $record['sale_rate'] ?? "",
                // 'Finished' => $yes_no_list[$record['is_finished_item']] ?? "",
                // 'Active' => $yes_no_list[$record['is_active']] ?? "",
                // 'Created' => if_date_time($record['created_at']),
                // 'Created By' => $user_list[$record['created_by']] ?? "",
                // 'Updated' => if_date_time($record['updated_at']),
                // 'Updated By' => $user_list[$record['updated_by']] ?? "",
            ];
        }

        $path = config('constant.path.temp');
        FileUtility::createFolder($path);
        $file = $path . $this->tableName .  "_" . date(DateUtility::DATETIME_OUT_FORMAT_FILE) . ".csv";

        $csvUtility = new CsvUtility($file);
        $csvUtility->write($csv_records);

        download_start($file, "application/octet-stream");
    }
}
