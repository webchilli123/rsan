<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Quotation extends BaseModel
{
 public array $child_model_class = [
        QuotationItem::class => [
            "foreignKey" => "quotation_id",
            "preventDelete" => false
        ],
        // NewQuotationFile::class => [
        //     "foreignKey" => "quotation_id",
        //     "preventDelete" => false
        // ],
    ];

    public function quotationItem()
    {
        return $this->hasMany(QuotationItem::class, "quotation_id");
    }

    public function party()
    {
        return $this->belongsTo(Party::class, "party_id");
    }

    // public function quotationFiles()
    // {
    //     return $this->hasMany(NewQuotationFile::class, 'quotation_id');
    // }

    public function getPdfUrlAttribute()
    {
        return $this->pdf_path ? Storage::url($this->pdf_path) : null;
    }
    public function user()
    {
        return $this->belongsTo(User::class, "follow_up_user_id");
    }

    public function followups()
    {
        return $this->hasMany(Followup::class);
    }

    public function latestFollowUp()
    {
        return $this->hasOne(Followup::class)->latestOfMany();
    }
}
