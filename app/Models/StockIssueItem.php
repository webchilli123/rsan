<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockIssueItem extends BaseModel
{
    public function issue()
    {
        return $this->belongsTo(StockIssue::class, 'stock_issue_id');
    }

    public function item()
    {
        return $this->belongsTo(Item::class, 'item_id');
    }
}
