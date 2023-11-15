<?php

namespace App\Repositories\Watchdog;

use App\Models\Company;
use App\Repositories\Base\Repository;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\Watchdog;

class WatchdogRepository extends Repository
{
    public function __construct()
    {
        parent::__construct(new Watchdog());
    }

    public function filterWatchdog($input) {
        $order = $input['order'] ?? 'ASC';
        $page = $input['page'] ?? null;
        $company_id = $input['company_id'] ?? null;
        $whatsapp = $input['whatsapp'] ?? null;
        $dateInit = $input['dateInit'] ?? null; //dd($dateInit);
        $dateEnd = $input['dateEnd'] ?? null; //dd($dateEnd);

        $origin = $input['origin'] ?? null;
        $success = $input['success'] ?? null;
        $source = $input['source'] ?? null;
        $user_id = $input['user_id'] ?? null;
        $class = $input['class'] ?? null;
        $function = $input['function'] ?? null;
        $message = $input['message'] ?? null;
        
        $Company = null;
        if ($company_id) {
            $Company = Company::where('id', $company_id)->first();
        }
        if (!$company_id && !$Company && $whatsapp) {
            $Company = Company::where('whatsapp', $whatsapp)->first();
        }
        if(!$Company) {
            return null;
        }
        $WatchdogModel = new Watchdog();
        $WatchdogModel->setTable($Company->id);
        
        $resp = $WatchdogModel
            ->where(function($query) use ($class){
                if ($class) {
                    $query->where('class', 'LIKE', '%'. $class.'%');
                }})
            ->where(function($query) use ($function){
                if ($function) {
                    $query->where('function', 'LIKE', '%'. $function.'%');
                }})
            ->where(function($query) use ($message){
                if ($message) {
                    $query->where('message', 'LIKE', '%'. $message.'%');
                }})
            ->where(function($query) use ($origin){
                if ($origin) {
                    $query->where('origin', $origin);
                }})
            ->where(function($query) use ($success){
                if ($success) {
                    $query->where('success', $success);
                }})
            ->where(function($query) use ($source){
                if ($source) {
                    $query->where('source', $source);
                }})
            ->where(function($query) use ($user_id){
                if ($user_id) {
                    $query->where('user_id', $user_id);
                }})
            ->where(function($query) use ($dateInit, $dateEnd){
                if ($dateInit && $dateEnd) {
                    $query->where('created_at', '>=', $dateInit)
                        ->where('created_at', '<=', $dateEnd);
                }})
            ->orderBy('created_at', $order)
            ->get();

        return $resp;
    }

    public function add($company_id = 0, int $origin = 1, bool $success = true, int $source = 0, int $user_id=0, string $class='', string $function='', string $message)
    {
        if (!$company_id) {
            $company_id = 'watchdog';
        }

       return  $this->model->setTable($company_id)->create([
            'origin' => $origin,
            'success' => $success,
            'source' => $source,
            'user_id' => $user_id,
            'class' => $class,
            'function' => $function,
            'message' => $message
        ]);
    }

    public function createdByDate(int $company_id, string $date)
    {
       return $this->model->setTable($company_id)->createdByDate($date);
    }
}
