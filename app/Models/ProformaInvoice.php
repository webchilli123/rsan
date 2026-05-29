<?php

namespace App\Models;

use App\Helpers\DateUtility;

class ProformaInvoice extends BaseModel
{
    public array $child_model_class = [
        ProformaInvoiceItem::class => [
            "foreignKey" => "proforma_invoice_id",
            "preventDelete" => false
        ],
    ];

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
        $date_fields = ["pi_date"];
        foreach ($date_fields as $date_field) {
            if ($this->{$date_field}) {
                $this->{$date_field} = DateUtility::getDate($this->{$date_field}, DateUtility::DATE_FORMAT);
            }
        }
    }

    public function getPiDateAttribute($value)
    {
        if ($value) {
            return DateUtility::getDate($value, DateUtility::DATE_OUT_FORMAT);
        }

        return $value;
    }

    public function proformaInvoiceItems()
    {
        return $this->hasMany(ProformaInvoiceItem::class, "proforma_invoice_id");
    }

    public function party()
    {
        return $this->belongsTo(Party::class, "party_id");
    }

    public function getPdfUrlAttribute()
    {
        return $this->pdf_path ? Storage::url($this->pdf_path) : null;
    }

    public function user()
    {
        return $this->belongsTo(User::class, "follow_up_user_id");
    }
}
