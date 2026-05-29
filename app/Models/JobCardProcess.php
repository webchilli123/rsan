<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JobCardProcess extends BaseModel
{
    public function process(){
        return $this->belongsTo(Process::class, 'process_id');
    }
}
