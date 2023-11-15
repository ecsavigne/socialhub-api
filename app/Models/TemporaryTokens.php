<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TemporaryTokens extends Model
{
    use HasFactory, SoftDeletes;

    public $connection = "socialhub.api";
    public $incrementing = true;

    public $fillable = [
        'company_id',
        'api_token'
    ];

    public function company(){
        return $this->belongsTo(Company::class, 'company_id', 'id');
    }
}
