<?php

namespace App\Http\Controllers\Backend;

use App\Models\Bom;
use App\Helpers\ArrayHelper;
use App\Helpers\DateUtility;
use App\Models\AutoIncreament;
use App\Models\Company;
use App\Models\Item;
use App\Models\LedgerAccount;
use App\Models\LedgerCategory;
use App\Models\LedgerPayment;
use App\Models\LedgerTransaction;
use App\Models\Party;
use App\Models\Product;
use App\Models\PurchaseBill;
use App\Models\PurchaseBillItem;
use App\Models\PurchaseBillItemWarehouse;
use App\Models\PurchaseBillPurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseReturn;
use App\Models\Setting;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;

class BomController extends BackendController
{
      public String $routePrefix = "bom";

    public $modelClass = Bom::class;

    public function index()
    {
        $conditions = $this->_get_conditions(Route::currentRouteName());

        // dd($conditions);
        $records = $this->getPaginagteRecords($this->modelClass::where($conditions)->with([
            "item",
            "bomItems" => function ($q) {
                $q->with([
                    "item"
                ]);
            }
        ]), Route::currentRouteName());

        // $finishedItemList = Item::getListCache();
        $conditions = [
            "is_finished" => 1
        ];

        // if ($model && $model->item_id) {
        //     $conditions["or_id"] = $model->item_id;
        // }

        $finishedItemList = Item::getList("id", "display_name", $conditions);

        $this->setForView(compact("records", "finishedItemList"));

        return $this->viewIndex(__FUNCTION__);
    }

    private function _get_conditions($cahe_key)
    {
        $conditions = $this->getConditions($cahe_key, [
            ["field" => "item_id", "type" => "int", "view_field" => "item_id"],
            ["field" => "name", "type" => "string", "view_field" => "name"],
            // ["field" => "party_bill_no", "type" => "string", "view_field" => "party_bill_no"],
            // ["field" => "narration", "type" => "string", "view_field" => "narration"],
            // ["field" => "bill_date", "type" => "from_date", "view_field" => "from_bill_date"],
            // ["field" => "bill_date", "type" => "to_date", "view_field" => "to_bill_date"],
        ]);

        return $conditions;
    }

    public function create()
    {
        $model = new $this->modelClass();
        // $model->voucher_no = AutoIncreament::getNextCounter(AutoIncreament::TYPE_PURCHASE_BILL);
        // $model->bill_date = date(DateUtility::DATE_OUT_FORMAT);

        $form = [
            'url' => route($this->routePrefix . '.store'),
            'method' => 'POST',
        ];

        $this->_set_list_for_form($model);

        $this->setForView(compact("model", 'form'));

        return $this->view("form");
    }

    public function create_with_po()
    {
        $model = new $this->modelClass();
        $model->voucher_no = AutoIncreament::getNextCounter(AutoIncreament::TYPE_PURCHASE_BILL);
        $model->bill_date = date(DateUtility::DATE_OUT_FORMAT);

        $form = [
            'url' => route($this->routePrefix . '.store'),
            'method' => 'POST',
        ];

        $this->_set_list_for_form($model);

        $this->setForView(compact("model", 'form'));

        return $this->view("form_with_po");
    }


    private function _set_list_for_form($model)
    {
        // $conditions = [
        //     "or_id" => []
        // ];

        // if ($model && $model->party_id) {
        //     $conditions["or_id"] = $model->party_id;
        // }

        // $partyList = Party::getList("id", "name", $conditions);

        // $conditions = [
        //     "or_id" => []
        // ];

        // if ($model && $model->warehouse_id) {
        //     $conditions["or_id"] = $model->warehouse_id;
        // }

        // $warehouseList = Warehouse::getList("id", "name", $conditions);

        $conditions = [
            "is_finished" => 1
        ];

        if ($model && $model->item_id) {
            $conditions["or_id"] = $model->item_id;
        }

        $finishedItemList = Item::getList("id", "display_name", $conditions);

        $conditions = [
            "is_finished" => 0
        ];

        if ($model && $model->bomItems) {
            foreach ($model->bomItems as $bomItems) {
                $conditions["or_id"][] = $bomItems->item_id;
            }
        }

        $itemList = Item::getList("id", "display_name", $conditions);

        $this->setForView(compact('itemList','finishedItemList'));
    }

    private function _get_comman_validation_rules()
    {
        return [
            'item_id' => ['required'],
            'name' => ['required'],
            'remarks' => "",
            "purchase_items.*.id" => "",
            "purchase_items.*.item_id" => ["required"],
            "purchase_items.*.qty" => ["required", "numeric"],
        ];
    }

    private function _get_comman_validation_messages()
    {
        return [
            "purchase_items.*.item_id.required" => "Item is required",

            "purchase_items.*.qty.required" => "Qty is required",
            "purchase_items.*.qty.numeric" => "Qty should be numeric",
            "purchase_items.*.qty.min" => "Qty should be greter than 0",
            "purchase_items.*.qty.not_in" => "Qty should be greter than 0",
        ];
    }

    public function store(Request $request)
    {
        $rules = array_merge($this->_get_comman_validation_rules(), []);

        $messages = $this->_get_comman_validation_messages();

        $validatedData = $request->validate($rules, $messages);

        try {
            DB::beginTransaction();

            $arry_helper = new ArrayHelper($validatedData);

            $save_data = $arry_helper->getOnlyWhichHaveKeys([
                "item_id",
                "name",
                "remarks"
            ]);
            
            $lastVersion = Bom::where('item_id', $save_data['item_id'])->max('version');

            $save_data['version'] = $lastVersion ? $lastVersion + 1 : 1;
            // $save_data['version'] = Bom::where('item_id', $save_data['item_id'])->max('version') + 1;
            $model = $this->modelClass::create($save_data);
            if (!$model) {
                throw_exception("Fail To Save");
            }

            $this->_afterSave($validatedData, $model);

            DB::commit();

            return back()->with('success', 'Record created successfully');
        } catch (Exception $ex) {
            DB::rollBack();

            return back()->withInput()->with('fail', $ex->getMessage());
        }
    }

    protected function beforeEditOrDelete($model)
    {
        if (!$model->relationLoaded('bomItems')) {
            $model->load('bomItems');
        }

        $purchase_bill_id_list = $model->bomItems->pluck("id")->toArray();

        // $moved_count = PurchaseBillItemWarehouse::whereIn("purchase_bill_item_id", $purchase_bill_id_list)->count();

        $name = $model->getDisplayName();

        // if ($moved_count > 0) {
        //     abort(\ACTION_NOT_PROCEED, "Items of Bill : $name has moved to warehouse. can not edit or delete");
        // }

        // if (!$model->relationLoaded('purchaseReturn')) {
        //     $model->load('purchaseReturn');
        // }

        // if ($model->purchaseReturn) {
        //     abort(\ACTION_NOT_PROCEED, "Bill : $name has marked return. can not be edit or delete");
        // }
    }

    public function edit($id)
    {
        $model = $this->modelClass::with([
            "bomItems",
        ])->findOrFail($id);

        // $this->beforeEditOrDelete($model);

        $form = [
            'url' => route($this->routePrefix . '.update', $id),
            'method' => 'PUT',
        ];

        $purchase_items = $model->bomItems->toArray();

        $this->_set_list_for_form($model);

        $this->setForView(compact("model", "form", "purchase_items"));

        $view_name = "form";

        return $this->view($view_name);
    }

    public function update($id, Request $request)
    {
        $rules = array_merge($this->_get_comman_validation_rules(), []);

        $messages = $this->_get_comman_validation_messages();

        $validatedData = $request->validate($rules, $messages);

        try {
            DB::beginTransaction();

            $arry_helper = new ArrayHelper($validatedData);

            $save_data = $arry_helper->getOnlyWhichHaveKeys([
               "item_id",
                "name",
                "remarks"
            ]);

            $model = $this->modelClass::findOrFail($id);

            $model->fill($save_data);

            if (!$model->save()) {
                throw_exception("Fail To Save");
            }

            $this->_afterSave($validatedData, $model);

            DB::commit();

            return redirect()->route($this->routePrefix . ".index")->with('success', 'Record updated successfully');
        } catch (Exception $ex) {
            DB::rollBack();

            return back()->withInput()->with('fail', $ex->getMessage());
        }
    }

    // private function _afterSave($validatedData, PurchaseBill $model)
    // {
    //     if (!$validatedData['purchase_items']) {
    //         throw new Exception("Items are required");
    //     }

    //     $warehouse_id = $model->warehouse_id;

    //     $not_saved_list = $model->purchaseBillItem()
    //         ->pluck("qty", "id")
    //         ->toArray();

    //     foreach ($validatedData['purchase_items'] as $arr) {

    //         if ($arr['qty'] <= 0) {
    //             continue;
    //         }

    //         $bill_item = $model->purchaseBillItem()->find($arr['id']);

    //         if ($bill_item) {

    //             $old_qty = $bill_item->qty;
    //             $new_qty = $arr['qty'];

    //             $oldRate = $bill_item->rate;
    //             $newRate = $arr['rate'];

    //             $bill_item->update($arr);

    //             $diff = $new_qty - $old_qty;

    //             if ($diff != 0) {

    //                 WarehouseStock::updateQty(
    //                     $warehouse_id,
    //                     $bill_item->item_id,
    //                     $diff,
    //                     $newRate
    //                 );
    //             }

    //             else if ($oldRate != $newRate) {

    //                 WarehouseStock::updateQty(
    //                     $warehouse_id,
    //                     $bill_item->item_id,
    //                     0,
    //                     $newRate
    //                 );
    //             }

    //             unset($not_saved_list[$arr['id']]);
    //         }
    //         else {

    //             $purchaseBillItem = new PurchaseBillItem();
    //             $purchaseBillItem->fill($arr);
    //             $bill_item = $model->purchaseBillItem()->save($purchaseBillItem);

    //             WarehouseStock::updateQty(
    //                 $warehouse_id,
    //                 $bill_item->item_id,
    //                 $arr['qty'],
    //                 $arr['rate'] ?? null
    //             );
    //         }
    //     }

    //     if ($not_saved_list) {

    //         $not_saved_bill_items = $model->purchaseBillItem()
    //             ->whereIn("id", array_keys($not_saved_list))
    //             ->get();

    //         foreach ($not_saved_bill_items as $not_saved_bill_item) {

    //             WarehouseStock::updateQty(
    //                 $warehouse_id,
    //                 $not_saved_bill_item->item_id,
    //                 -$not_saved_list[$not_saved_bill_item->id]
    //             );

    //             $not_saved_bill_item->delete();
    //         }
    //     }
    // }

//     private function _afterSave($validatedData, Bom $model)
// {
//     if (empty($validatedData['purchase_items'])) {
//         throw new Exception("BOM items are required");
//     }

//     foreach ($validatedData['purchase_items'] as $arr) {

//         if (empty($arr['item_id']) || $arr['qty'] <= 0) {
//             continue;
//         }

//         $qty = (float) $arr['qty'];
//         $wastagePercent = 0;

//         $wastageQty = ($qty * $wastagePercent) / 100;
//         $totalQty = $qty + $wastageQty;

//         $model->bomItems()->create([
//             'item_id'         => $arr['item_id'],
//             'qty'             => $qty,
//             'wastage_percent' => $wastagePercent,
//             'wastage_qty'     => $wastageQty,
//             'total_qty'       => $totalQty,
//             // 'created_by'      => auth()->id(),
//         ]);
//     }
// }

private function _afterSave($validatedData, Bom $model)
{
    if (empty($validatedData['purchase_items'])) {
        throw new Exception("BOM items are required");
    }

    $existingIds = $model->bomItems()
        ->pluck('id')
        ->toArray();

    $savedIds = [];

    foreach ($validatedData['purchase_items'] as $row) {

        if (empty($row['item_id']) || $row['qty'] <= 0) {
            continue;
        }

        $data = [
            'item_id'         => $row['item_id'],
            'qty'             => $row['qty'],
            'wastage_percent' => 0,
            'wastage_qty'     => 0,
            'total_qty'       => $row['qty'],
        ];

        // 2️⃣ UPDATE
        if (!empty($row['id'])) {

            $bomItem = $model->bomItems()->where('id', $row['id'])->first();

            if ($bomItem) {
                $bomItem->update($data);
                $savedIds[] = $bomItem->id;
            }

        }
        // 3️⃣ CREATE
        else {

            $bomItem = $model->bomItems()->create($data);
            $savedIds[] = $bomItem->id;
        }
    }

    $deleteIds = array_diff($existingIds, $savedIds);

    if (!empty($deleteIds)) {
        $model->bomItems()->whereIn('id', $deleteIds)->delete();
    }
}


    public function destroy($id)
    {
        $model = $this->modelClass::findOrFail($id);

        $this->beforeEditOrDelete($model);

        return $this->_destroy($model);
    }


    public function ajax_get_items($party_id, $purchase_ids, $id = 0)
    {
        $response = ["status" => 1, "data" => []];

        try {
            $qty_variation_per = Setting::getValueOrFail("purchase_qty_variation_percentage_between_order_and_bill");
            $rate_variation_per = Setting::getValueOrFail("purchase_rate_variation_percentage_between_order_and_bill");

            $purchase_id_list = explode(",", $purchase_ids);

            // dd($purchase_id_list);

            $purchase_order_items = PurchaseOrderItem::whereIn("purchase_order_id", $purchase_id_list)->with([
                "item" => function ($q) {
                    $q->with(["unit"]);
                },
                "purchaseOrder"
            ])->get();

            // d($records);

            $bill_item_records = [];

            if ($id) {
                $temp = PurchaseBillItem::where("purchase_bill_id", $id)->get()->toArray();

                foreach ($temp as $arr) {
                    $bill_item_records[$arr['item_id']][$arr['purchase_order_item_id']] = $arr;
                }

                // d($bill_item_records); exit;
            }

            $item_list = Item::getListCache("id", "name");

            $records = [];

            foreach ($purchase_order_items as $k => $purchase_order_item) {
                // $bill_item_record = $bill_item_records[$record->item_id] ?? [];

                $record = $purchase_order_item->toArray();
                $record['number_round_type'] = $purchase_order_item->item->unit->number_round_type;

                $record['purchase_order_item_id'] = $record['id'];
                unset($record['id']);

                $record['item']['full_name'] = $item_list[$record['item']['id']];

                if (!isset($record["item"]['unit']) || empty($record["item"]['unit'])) {
                    $record["item"]['unit'] = [];
                }



                if (isset($bill_item_records[$record['item_id']][$record['purchase_order_item_id']])) {
                    $bill_item = $bill_item_records[$record['item_id']][$record['purchase_order_item_id']];
                    // d($bill_item);

                    $record =  array_merge($record, $bill_item);

                    $record['received_qty'] -= $bill_item['qty'];
                } else {

                    $party = Party::with("city")->findOrFail($party_id);

                    $company = Company::first();

                    $tax_rate = $record['item']['tax_rate'];

                    $record['sgst_per'] = $record['cgst_per'] = $record['igst_per'] = 0;
                    if ($company['state_id'] == $party['city']['state_id']) {
                        $tax_rate = round($tax_rate * 0.5, 1);
                        $record['sgst_per'] = $record['cgst_per'] = $tax_rate;
                    } else {
                        $record['igst_per'] = $tax_rate;
                    }
                }

                // d($record);

                $record['pending_qty'] = $record['required_qty'] - $record['received_qty'];
                $record['max_qty'] = 0;

                if ($record['pending_qty'] > 0) {
                    $variation_qty = $record['pending_qty'] * $qty_variation_per / 100;
                    $variation_qty = $purchase_order_item->item->unit->round($variation_qty);
                    $record['max_qty'] = $record['pending_qty'] + $variation_qty;
                }

                $record['max_rate'] = 1000000;
                if ($record['rate'] > 0) {
                    $variation_rate = $record['rate'] * $rate_variation_per  / 100;
                    $variation_rate = round($variation_rate, 1);
                    $record['max_rate'] = $record['rate'] + $variation_rate;
                }

                $records[$k] = $record;
            }

            $response['data'] = $records;
        } catch (Exception $ex) {
            $response['status'] = 0;
            $response['msg'] = $ex->getMessage();
        }

        return $this->responseJson($response);
    }

    public function return_items($purchase_bill_id, Request $request)
    {
        if ($request->isMethod("post")) {
            $rules = [
                'voucher_date' => ['required'],
                'refrence_no' => "",
                'amount' => ['required'],
                'other_deduction' => "",
                'other_deduction_reason' => "",
                'igst' => ['required'],
                'sgst' => ['required'],
                'cgst' => ['required'],
                'receivable_amount' => ['required'],
                'narration' => ['required'],
                'comments' => "",
                "purchase_items.*.id" => "",
                "purchase_items.*.item_id" => ["required"],
                "purchase_items.*.return_qty" => ["nullable", "numeric", "min:0"],
                "purchase_items.*.return_igst" => "",
                "purchase_items.*.return_sgst" => "",
                "purchase_items.*.return_cgst" => "",
                "purchase_items.*.return_amount" => ["nullable", "numeric"],
            ];

            $validatedData = $request->validate($rules);

            // d($validatedData); exit;

            try {

                if (!$validatedData['purchase_items']) {
                    throw new Exception("Items are required");
                }

                DB::beginTransaction();

                $arry_helper = new ArrayHelper($validatedData);

                $save_data = $arry_helper->ignoreKeys(["purchase_items"]);

                $save_data = array_make_all_values_zero_if_null($save_data);

                $save_data['voucher_no'] = AutoIncreament::getNextCounter(AutoIncreament::TYPE_PURCHASE_RETURN);
                $save_data['purchase_bill_id'] = $purchase_bill_id;
                // dd($save_data);

                $model = PurchaseReturn::where("purchase_bill_id", $purchase_bill_id)->first();

                if (!$model) {
                    $model = new PurchaseReturn();
                }

                $model->fill($save_data);

                if (!$model->save()) {
                    throw_exception("Fail To Save");
                }


                foreach ($validatedData['purchase_items'] as $arr) {
                    if ($arr['return_qty'] > 0) {
                        $bill_item = PurchaseBillItem::find($arr['id']);

                        if ($bill_item) {
                            unset($arr['id']);
                            unset($arr['item_id']);

                            $bill_item->fill($arr);

                            if (!$bill_item->save()) {
                                throw_exception("Fail To Save");
                            }
                        }
                    }
                }

                $model->ledgerTransaction()->delete();

                if ($model->receivable_amount > 0) {
                    $purchase_account = LedgerAccount::getByCode(LedgerAccount::CODE_purchase);

                    $party_account = $model->purchaseBill->party->ledgerAccount()->first();

                    if (!$party_account) {
                        abort(\ACTION_NOT_PROCEED, "Party's Ledger Account Not Found");
                    }

                    $save_arr = [
                        "main_account_id" => $party_account->id,
                        "other_account_id" => $purchase_account->id,
                        "voucher_type" => laravel_constant("voucher_purchase_return"),
                        "voucher_date" => $model->voucher_date,
                        "voucher_no" => $model->voucher_no,
                        "amount" => $model->receivable_amount,
                        "narration" => $model->narration,
                        "purchase_return_id" => $model->id
                    ];

                    // dd($save_arr);

                    LedgerTransaction::createDoubleEntry($save_arr);
                }

                AutoIncreament::increaseCounter(AutoIncreament::TYPE_PURCHASE_RETURN);

                DB::commit();

                

                return back()->with('success', 'Record created successfully');
            } catch (Exception $ex) {
                DB::rollBack();

                

                return back()->withInput()->with('fail', $ex->getMessage());
            }
        }

        $purchaseBill = PurchaseBill::with([
            "purchaseBillItem.item.unit",
            "purchaseBillItem.purchaseBillItemWarehouse",
            "purchaseReturn"
        ])->findOrFail($purchase_bill_id);

        $total_qty = $moved_qty = $return_qty = 0;
        foreach ($purchaseBill->purchaseBillItem as $purchaseBillItem) {
            $total_qty += $purchaseBillItem->qty;
            $return_qty += $purchaseBillItem->return_qty;

            $purchaseBillItem->moved_qty = 0;
            foreach ($purchaseBillItem->purchaseBillItemWarehouse as $purchaseBillItemWarehouse) {
                $purchaseBillItem->moved_qty += $purchaseBillItemWarehouse->qty;
            }

            $moved_qty += $purchaseBillItem->moved_qty;
        }

        // dd($purchaseBill->toArray());

        $model = $purchaseBill->purchaseReturn;

        if (is_null($model)) {
            $model = new PurchaseReturn();
            $model->voucher_no = AutoIncreament::getNextCounter(AutoIncreament::TYPE_PURCHASE_RETURN);
            $model->voucher_date = date(DateUtility::DATE_OUT_FORMAT);
        }

        $this->setForView(compact("purchaseBill", "total_qty", "return_qty", "moved_qty", "model"));

        return $this->view(__FUNCTION__);
    }
}
