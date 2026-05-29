<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Exception;

class WarehouseStock extends BaseModel
{
    protected static array $unique_fields = [
        "item_id",
        "warehouse_id"
    ];

    protected $table = 'warehouse_stocks';
    protected $fillable = [
        'warehouse_id',
        'item_id',
        // 'opening_qty',
        'opening_stock_weight',
        // 'qty',
        'price',
        'weight_qty'
    ];

    /**
     * set extra relationship array to overcome problem of accidential delete
     * this variable used in Controller.php -> delete()
     */
    public array $child_model_class = [];

    public function item()
    {
        return $this->belongsTo(Item::class, "item_id");
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class, "warehouse_id");
    }

    public function city()
    {
        return $this->belongsTo(City::class, "city_id");
    }

    // public function getAvailabilitQty()
    // {
    //     return $this->qty;
    // }
    public function getAvailabilitQty()
    {
        return $this->weight_qty;
    }

    // public static function updateQty($warehouse_id, $item_id, $qty, $price = null, $isOpening = false)
    // {
    //     $model = self::where("warehouse_id", $warehouse_id)->where("item_id", $item_id)->first();


    //     if ($qty == 0 && $price !== null && $model && $model->price != $price) {
    //         $model->price = $price;
    //         $model->save();
    //         return;
    //     }

    //     if ($qty < 0) {
    //         $ware_house_name = Warehouse::findOrFail($warehouse_id);
    //         $ware_house_name = $ware_house_name->getDisplayName();
    //         $item_name = Item::findOrFail($item_id);
    //         $item_name = $item_name->getDisplayName();

    //         if (!$model) {
    //             throw new Exception("Warehouse $ware_house_name have no any Item $item_name");
    //         }

    //         $available_qty = $model->getAvailabilitQty();

    //         if ($available_qty < abs($qty)) {
    //             throw new Exception("Warehouse $ware_house_name has $available_qty qty of $item_name");
    //         }

    //         $model->qty += $qty;

    //         $model->save();
    //     } else if ($qty > 0) {
    //         if (!$model) {
    //             $warehouse_arr = [
    //                 "warehouse_id" => $warehouse_id,
    //                 "item_id" => $item_id,
    //                 "opening_qty" => $isOpening ? $qty : 0,
    //                 "qty" => $qty,
    //                 "price" => $price,
    //             ];

    //             WarehouseStock::create($warehouse_arr);
    //         } else {

    //             if ($isOpening) {
    //                 $model->opening_qty += $qty;
    //             }

    //             $model->qty += $qty;

    //             if ($price !== null) {
    //                 $model->price = $price;
    //             }

    //             $model->save();
    //         }
    //     }
    // }

    public static function updateQty($warehouse_id, $item_id, $weight, $price = null, $isOpening = false, $checkAvailability = true)
    {
        $model = self::where("warehouse_id", $warehouse_id)
            ->where("item_id", $item_id)
            ->first();

        // ✅ Only price update case
        if ($weight == 0 && $price !== null && $model && $model->price != $price) {
            $model->price = $price;
            $model->save();
            return;
        }

        // ❌ Stock Out
        if ($weight < 0) {
            // dd($weight);
            $ware_house_name = Warehouse::findOrFail($warehouse_id)->getDisplayName();
            $item_name = Item::findOrFail($item_id)->getDisplayName();

            if (!$model) {
                if ($checkAvailability) {
                    throw new Exception("Warehouse $ware_house_name have no any Item $item_name");
                } else {
                    $model = new WarehouseStock();
                    $model->warehouse_id = $warehouse_id;
                    $model->item_id = $item_id;
                    $model->weight_qty = 0;
                    $model->price = $price ?? 0;
                }
            }

            $available_qty = $model->getAvailabilitQty();

            // if ($available_qty < abs($qty)) {
            //     throw new Exception("Warehouse $ware_house_name has $available_qty qty of $item_name");
            // }

            if ($checkAvailability && $available_qty < abs($weight)) {
                throw new Exception("Warehouse $ware_house_name has $available_qty qty of $item_name");
            }

            // $model->qty += $qty;
            $model->weight_qty += $weight; // ✅ weight reduce

            $model->save();
        }

        // ✅ Stock In
        // else if ($qty > 0 || $weight > 0) {
        else if ($weight > 0) {

            if (!$model) {

                $warehouse_arr = [
                    "warehouse_id" => $warehouse_id,
                    "item_id" => $item_id,
                    // "opening_qty" => $isOpening ? $qty : 0,
                    "opening_stock_weight" => $isOpening ? $weight : 0, // ✅ new
                    // "qty" => $qty,
                    "weight_qty" => $weight, // ✅ new
                    "price" => $price,
                ];

                WarehouseStock::create($warehouse_arr);
            } else {

                if ($isOpening) {
                    // $model->opening_qty += $qty;
                    $model->opening_stock_weight += $weight; // ✅ new
                }

                // $model->qty += $qty;
                $model->weight_qty += $weight; // ✅ new

                if ($price !== null) {
                    $model->price = $price;
                }

                $model->save();
            }
        }
    }
}
