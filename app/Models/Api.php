<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Api extends BaseModel
{
    use HasFactory;

    protected static $globalTable = 'apis';
    public $connection = "socialhub.api";

    public $fillable = [
        'contact_id',
        'sended',
        'message',
        'type_id',
        'data',
        'message_id',
        'status_id',
        'file_name',
        'file_type',
        'integration_id'
    ];

    public function getTable() {
        return self::$globalTable ;
    }

    public static function setGlobalTable($table) {
        self::$globalTable = $table;
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\MorphOne
     **/
    public function status()
    {
        return $this->morphOne(\App\Models\Status::class, 'statusable', 'statusable_type', 'statusable_id', 'status_id');
    }

    public function type()
    {
        return $this->hasOne(MessagesType::class, 'file_type', 'id');
    }

    public function contact(){
        return $this->belongsTo(Contact::class, 'contact_id', 'id');
    }

    public function companyApi(){
        return $this->belongsTo(CompanyApi::class, 'integration_id', 'id');
    }

    public function findApiMessage($table, $id){
        return $this->setTable($table)->find($id);
    }
}
