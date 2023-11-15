<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Contact extends BaseModel
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'name',
        'email',
        'phone',
        'status_id',
        'verified',
        'is_group'
    ];

    protected $hidden = [
        'company_id',
		'updated_at',
		'deleted_at',
        'status_id'
    ];

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id', 'id');
    }

    public function apis()
    {
        $apis = new Api();
        $apis::setGlobalTable($this->company_id);
        $apis = $apis->whereContactId($this->contact_id);
        
        return $apis;
    }
}
