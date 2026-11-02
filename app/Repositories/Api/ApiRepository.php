<?php

namespace App\Repositories\Api;

use App\Business\FileUtils;
use App\Http\Controllers\StatusController;
use App\Models\Api;
use App\Models\CompanyApi;
use App\Models\Contact;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Prettus\Repository\Eloquent\BaseRepository;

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
        Log::debug("getApis, company_id: $company_id");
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

    public function sendTemplate($input, CompanyApi $CompanyApi, ?bool $isGroup = false)
    {
        try{
            Log::debug("sendTemplate1 >>>> Repository input: ", [$input]);
            $payload = [];
            if (isset($input['vars']) && !is_string($input['vars'])) {
                $payload['data_json'] = json_encode(
                    $input['vars'],
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                );

                if ($payload['data_json'] === false) {
                    throw new \InvalidArgumentException(
                        'No se pudo codificar data_json: ' . json_last_error_msg()
                    );
                }
            }

            Log::debug("sendTemplate1 >>>> Repository 1: ");

            // Check if the Contact already exist for this company
            $Contact = Contact::where([
                'company_id' => $CompanyApi->company_id,
                'phone' => $input['contact_phone'] ?? $input['group'],
            ])->first();

            if (!$Contact) { // if not exist, insert the contact
                $Contact = Contact::create([
                    'company_id' => $CompanyApi->company_id,
                    'name' => $input['name'] ?? ($input['phone'] ?? $input['group']),
                    'phone' => $input['contact_phone'] ?? $input['group'],
                    'email' => $input['email'] ?? null,
                    'is_group' => $isGroup
                ]);
            }
            
            $payload['remote_jid'] = $Contact->phone;
            $payload['company_phone'] =  $CompanyApi->whatsapp;
            $payload['company_id'] = $CompanyApi->company_id;
            $payload['category'] = $input['category'] ;
            $payload['template_id'] = $input['template_id'];
            $payload['source'] = 5;

            $usr = User::whereName($input['user_name'])
            ->whereCompanyId($CompanyApi->company_id)
            ->first();
            if (!$usr) {
                throw new \InvalidArgumentException(
                        "usuario (". $input['user_name']. ") não existe nesta empresa: (".$payload['company_id'].")"
                    );
            }
            $payload['user_id'] = $usr->id;

            $client = new \GuzzleHttp\Client();
            $api_tunnel = "https://oficial.crmsocialhub.com.br/S4h_EPRZm-b46kyoUbUJ";
            $url =  "$api_tunnel/template/SendTemplate";
            $data = [
                'headers' => [
                    'X-Internal-Service-Token' => env('X_INTERNAL_SERVICE_WPP_OFFICIAL'),
                    'X-Internal-Service-Source' => env('X_INTERNAL_SERVICE_SOURCE_API'),
                ],
               'json' => $payload,
               'http_errors' => false,
            ];
            Log::debug("sendTemplate1 from api url ($url): ", [$payload]);
            $response = $client->request('POST', $url, $data);
            $bodyResponse = json_decode($response->getBody(), true);

            return $bodyResponse;
        } catch(\Throwable $th) {
            Log::debug("Error: ", [$th]);
            throw $th;
        }
    }
   
    public function getTemplates(CompanyApi $CompanyApi)
    {
        try{
            Log::debug("getTemplates >>>> Repository input: ", [$CompanyApi]);
            $payload = [];

            Log::debug("getTemplates >>>> Repository 1: ");
          
            $payload['company_id'] = $CompanyApi->company_id;
            $payload['src'] = 1;
            $payload['company_jid'] = $CompanyApi->whatsapp;
            $payload['status'] = "APPROVED";

            $client = new \GuzzleHttp\Client();
            $api_tunnel = "https://oficial.crmsocialhub.com.br/S4h_EPRZm-b46kyoUbUJ";
            $url =  "$api_tunnel/template";
            $data = [
                'headers' => [
                    'X-Internal-Service-Token' => env('X_INTERNAL_SERVICE_WPP_OFFICIAL'),
                    'X-Internal-Service-Source' => env('X_INTERNAL_SERVICE_SOURCE_API'),
                ],
               'query' => $payload,
               'http_errors' => false,
            ];
            Log::debug("getTemplates from api url ($url): ", [$payload]);
            $response = $client->request('GET', $url, $data);
            $bodyResponse = json_decode($response->getBody(), true);

            return $bodyResponse;
        } catch(\Throwable $th) {
            Log::debug("Error: ", [$th]);
            throw $th;
        }
    }
    
    /**
     * Configure the Model
     **/
    public function model()
    {
        return Api::class;
    }
}
