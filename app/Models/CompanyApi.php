<?php

namespace App\Models;

use App\Http\Controllers\StatusController;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CompanyApi extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id',
        'name',
        'api_token',
        'api_contracted',
        'whatsapp',
        'api_tunnel',
        'chatbot_intercept_contact'
    ];

    protected $casts = [
        'company_id' => 'integer',
        'name' => 'string',
        'api_token' => 'string',
        'api_contracted' => 'integer',
        'whatsapp' => 'string', 
        'api_tunnel' =>'string',
        'chatbot_intercept_contact' =>'boolean'
    ];

    public function getTunnel()
    {
        return "{$this->api_tunnel}{$this->whatsapp}";
    }

    public function company()
    {
       return $this->belongsTo(Company::class, 'company_id', 'id');
    }

    public function apis()
    {
        $sales = new Api();
        $sales::setGlobalTable($this->company_id);
        return $sales->where('integration_id', $this->id);
    }

    public function apisStatistics($start_date, $end_date)
    {
        $statistics = [];
        $statistics['captured_sales'] = $this->apis()->count();
        $statistics['waiting_messages'] = $this->apis()->whereBetween('created_at', [$start_date, $end_date])->where('status_id', StatusController::API_RECEIVED)->count();
        $statistics['sended_messages'] = $this->apis()->whereBetween('created_at', [$start_date, $end_date])->where('status_id', StatusController::API_SENDED)->count();
        $statistics['fail_messages'] = $this->apis()->whereBetween('created_at', [$start_date, $end_date])->where('status_id', StatusController::API_FAIL)->count();
        return $statistics;
    }
}
