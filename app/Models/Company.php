<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;

use Laravel\Passport\HasApiTokens;

class Company extends Model
{
    use HasFactory, SoftDeletes;// Authenticatable, HasApiTokens;

    public $incrementing = false;

    protected $fillable = [
        'id', 
        'name',
    ];

    protected $casts = [
        'id' => 'integer',
        'name' => 'string'
    ];

    public function companyApis()
    {
        return $this->hasMany(CompanyApi::class, 'company_id', 'id');
    }

    public function contacts()
    {
        return $this->hasMany(Contact::class, 'company_id', 'id');
    }

    public function apis()
    {
        $apis = new Api();
        $apis::setGlobalTable($this->id);

       return $apis;
    }

    public function ammountMessagesSendedOnMonth(): int
    {
        $api = new Api();
        $api::setGlobalTable($this->id);
        return $api->where('created_at', '>', now()->startOfMonth())->whereSended(true)->count();
    }
}
