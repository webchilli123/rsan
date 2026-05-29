<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Helpers\DateUtility;

class JobCard extends BaseModel
{
    public $dates = ["start_date", "due_date"];

    public static function boot()
    {
        parent::boot();

        self::creating(function ($model) {
            $model->beforeSave();
        });

        self::updating(function ($model) {
            $model->beforeSave();
        });
    }

    protected function beforeSave()
    {
        $date_fields = ["start_date", "due_date"];
        foreach ($date_fields as $date_field) {
            if ($this->{$date_field}) {
                $this->{$date_field} = DateUtility::getDate($this->{$date_field}, DateUtility::DATE_FORMAT);
            }
        }
    }

    public function getStartDateAttribute($value)
    {
        if ($value) {
            return DateUtility::getDate($value, DateUtility::DATE_OUT_FORMAT);
        }

        return $value;
    }

    public function processes(){
        return $this->hasMany(JobCardProcess::class, 'job_card_id');
    }

    public function getDueDateAttribute($value)
    {
        if ($value) {
            return DateUtility::getDate($value, DateUtility::DATE_OUT_FORMAT);
        }

        return $value;
    }

    public function assignedUser()
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }
 
    public function saleOrder()
    {
        return $this->belongsTo(SaleOrder::class);
    }

    public function item()
    {
        return $this->belongsTo(Item::class, 'item_id');
    }

    public function bom()
    {
        return $this->belongsTo(Bom::class, 'bom_id');
    }

    public function jobCardItems()
    {
        return $this->hasMany(JobCardItem::class);
    }

    public function checkPending()
    {
        return $this->pending_qty;
    }
}
