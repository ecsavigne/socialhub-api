<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model as Model;

/**
 * Class Status
 * @package App\Models
 * @version April 9, 2020, 6:33 pm -03
 *
 * @property string name
 * @property string model
 * @property string description
 * @property string statusable_type
 * @property integer statusable_id
 */
class Status extends Model
{

    public $table = 'status';

    public $connection = "socialhub.api";
    
    const CREATED_AT = 'created_at';
    const UPDATED_AT = 'updated_at';

    public $fillable = [
        'name',
        'model',
        'description',
        'statusable_type',
        'statusable_id',
    ];

    /**
     * The attributes that should be casted to native types.
     *
     * @var array
     */
    protected $casts = [
        'id' => 'integer',
        'name' => 'string',
        'model' => 'string',
        'description' => 'string',
        'statusable_type' => 'string',
        'statusable_id' => 'integer'
    ];

    /**
     * Validation rules
     *
     * @var array
     */
    public static $rules = [
        
    ];

    public function statusable(){

        return $this->morphTo();
    }
    
}