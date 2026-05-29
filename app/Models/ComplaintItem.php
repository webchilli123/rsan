<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ComplaintItem extends BaseModel
{
    public function item()
    {
        return $this->belongsTo(Item::class, 'item_id');
    }
}
