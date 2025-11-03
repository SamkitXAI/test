<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SipPlan extends Model
{
    protected $fillable = ['user_id','input_json','result_json','corpus_final_decimal'];

    protected $casts = [
        'input_json'  => 'array',
        'result_json' => 'array',
        'corpus_final_decimal' => 'decimal:2',
    ];
}
