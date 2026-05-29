<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProformaInvoiceItem extends BaseModel
{
    public function Item(){
        return $this->belongsTo(Item::class,'item_id');
    }
}
