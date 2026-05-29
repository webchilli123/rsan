<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BomItem extends BaseModel
{
    public function bom()
    {
        return $this->belongsTo(Bom::class, 'bom_id');
    }

    public function item()
    {
        return $this->belongsTo(Item::class, 'item_id');
    }
}
