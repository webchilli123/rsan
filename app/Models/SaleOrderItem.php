<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaleOrderItem extends BaseModel
{
  public array $child_model_class = [
        SaleBillItem::class => [
            "foreignKey" => "sale_order_item_id",
            "preventDelete" => true
        ],        
    ];
    
    public function jobCard()
    {
        return $this->hasOne(JobCard::class, 'sale_order_item_id');
    }

    public function saleOrder()
    {
        return $this->belongsTo(SaleOrder::class, 'sale_order_id');
    }

    public function item()
    {
        return $this->belongsTo(Item::class, 'item_id');
    }
}
