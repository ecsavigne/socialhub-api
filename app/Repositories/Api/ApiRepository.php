<?php

namespace App\Repositories\Api;

use App\Business\FileUtils;
use App\Http\Controllers\StatusController;
use App\Models\Api;
use App\Models\CompanyApi;
use App\Models\Contact;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Prettus\Repository\Eloquent\BaseRepository;
use stdClass;

class ApiRepository extends BaseRepository
{
    public function getApis(array $input)
    {
        $filter = ($input['filter']) ?? "";
        $with = (isset($input['with'])) ? json_decode($input['with']) : [];
        
        $orderBy = $input['orderBy'] ?? 'id';
        $orderMode = $input['orderMode'] ?? 'desc';
        $perPage = $input['perPage'] ?? 10;

        $company_id = $input['company_id'] ?? null;
        $status_id = ($input['status_id']) ?? 0;
        $integration_id = ($input['integration_id']) ?? 0;

        $betweenCreated = isset($input['created']) ? json_decode($input['created']) : null;
        $betweenUpdated = isset($input['updated']) ? json_decode($input['updated']) : null;

        $dates = [
            'created' => [
                'begin' => $betweenCreated[0] ?? now()->startOfYear(), 
                'end' => $betweenCreated[1] ?? now()->endOfYear(),
            ],
            'updated' => [
                'begin' => $betweenUpdated[0] ?? now()->startOfYear(), 
                'end' => $betweenUpdated[1] ?? now()->endOfYear(),
                ]
            ];
            
        $messages = new Api();
        $messages::setGlobalTable($company_id);
        $messages = $messages
            ::with($with)
            ->where(function($query) use ($filter){
                if ($filter) {
                    $query->whereHas('contact', function ($query) use ($filter) {
                        $query->where('contacts.name', 'like', "%$filter%");
                        $query->orWhere('contacts.phone', 'like', "%$filter%");
                    }); 
                    $query->orWhere('message', 'like', "%$filter%");
                    $query->orWhere('message_id', 'like', "%$filter%");
                }})
            ->where(function($query) use ($status_id){
                if ($status_id) {
                  $query->where('status_id', $status_id);
                }})
            ->where(function($query) use ($integration_id){
                if ($integration_id) {
                  $query->where('integration_id', $integration_id);
                }})
            ->where(function($query) use ($betweenCreated, $dates){
                if ($betweenCreated) {
                  $query->whereBetween('created_at', [$dates['created']['begin'], $dates['created']['end']]);
                }})
            ->where(function($query) use ($betweenUpdated, $dates){
                if ($betweenUpdated) {
                  $query->whereBetween('updated_at', [$dates['updated']['begin'], $dates['updated']['end']]);
                }})
            ->latest('updated_at')
            ->orderBy($orderBy, $orderMode)
            ->Paginate($perPage);
            
        return $messages;
    }

    public function getMessages(array $input, CompanyApi $companyApi)
    {
        try {
            $url = "{$companyApi->getTunnel()}/getHistoryPageApi";
            $firstMessageId = $companyApi->apis()->whereNotNull('message_id')->oldest('updated_at')->first()->message_id;
            if ($companyApi->company_id == 770) {
                Log::debug("AAAAAAAAAAAAAA", [$url, $firstMessageId]);
            }
            $messages = Http::asForm()->post($url, [
                'RemoteJid' => $input['phone'],
                'CompanyId' => $companyApi->company_id,
                'PerPage' => $input['perPage'] ?? 25,
                'Page' => $input['page'] ?? 1,
                'FirstMessageId' => $firstMessageId
            ])->object();
                
            return $messages;
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function storeMessages($input, CompanyApi $CompanyApi, ?bool $isGroup = false)
    {
        // Check if the Contact already exist for this company
        $Contact = Contact::where([
            'company_id' => $CompanyApi->company_id,
            'phone' => $input['phone'] ?? $input['group'],
        ])->first();

        if (!$Contact) { // if not exist, insert the contact
            $Contact = Contact::create([
                'company_id' => $CompanyApi->company_id,
                'name' => $input['name'] ?? ($input['phone'] ?? $input['group']),
                'phone' => $input['phone'] ?? $input['group'],
                'email' => $input['email'] ?? null,
                'is_group' => $isGroup
            ]);
        }

        $file = $input['file'] ?? null;

        if (isset($file)) {
            $filePath = "companies/$Contact->company_id/contacts/$Contact->id/chat_files";
            $json_data = (new FileUtils())->SavePostFile($file, $filePath);

            if ($json_data) { // Save file to disk (public/app/..)
                $input['file_name'] = "$filePath/$json_data->SavedFileName";
                $input['file_type'] = FileUtils::trateFileExtension($json_data->ClientOriginalExtension);
            }
        }
        
        $input['integration_id'] = $CompanyApi->id;
        $input['contact_id'] = $Contact->id;
        $input['status_id'] = StatusController::API_RECEIVED;

        // Create Api message model
        $api = new Api();
        $api::setGlobalTable($CompanyApi->company->id);
        $api = $api::create($input);
        Log::debug("MONITORING-LOG ApiRepository-storeMessages: Company $CompanyApi->company_id integration_id $CompanyApi->id contact $Contact->id and message is", [$api]);

        return $api;
    }

    public function getStatistics($input)
    {
        //attach table
        $apiModel = new $this->model();
        $apiModel::setGlobalTable($input['company_id']);

        //period filter
        $period = json_decode($input['period']);

        if ($period) $createdAt = [
            'from' => Carbon::make($period->from)->format('Y-m-d 00:00:00'),
            'to' => Carbon::make($period->to)->format('Y-m-d 23:59:59')
        ];

        $message = [
            'total' => $period ? 
                    $apiModel->whereBetween('created_at', [$createdAt['from'], $createdAt['to']])->count() : 
                    $apiModel->count(),
            'send' => $period ? 
                    $apiModel->whereBetween('created_at', [$createdAt['from'], $createdAt['to']])->where('sended', true)->count() : 
                    $apiModel->where('sended', true)->count(),
            'notsend' => $period ? 
                    $apiModel->whereBetween('created_at', [$createdAt['from'], $createdAt['to']])->where('sended', false)->count() : 
                    $apiModel->where('sended', false)->count()
        ];

        return $message;
    }
    
    /**
     * Configure the Model
     **/
    public function model()
    {
        return Api::class;
    }
}
