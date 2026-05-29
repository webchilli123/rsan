<?php

namespace App\Models;

use App\Helpers\DateUtility;

class Bom extends BaseModel
{
    public array $child_model_class = [
        BomItem::class => [
            "foreignKey" => "bom_id",
            "preventDelete" => false
        ],
    ];

    public function item()
    {
        return $this->belongsTo(Item::class, 'item_id');
    }

    public function bomItems()
    {
        return $this->hasMany(BomItem::class, 'bom_id');
    }

}
