<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JobCardItem extends BaseModel
{
    public function rawItem()
    {
        return $this->belongsTo(Item::class, 'raw_item_id');
    }
}
