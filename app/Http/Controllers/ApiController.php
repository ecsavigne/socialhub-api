<?php

namespace App\Http\Controllers;

use App\Models\CompanyApi;
use Illuminate\Http\Request;
use App\Services\Whatsapp\Phone;
use App\Business\ApiBusiness;
use App\Models\Contact;
use App\Repositories\Api\ApiRepository;
use App\Services\Http\HttpServiceBusiness;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class ApiController extends Controller
{
    private $apiRepository;

    public function __construct(ApiRepository $apiRepository)
    {
        $this->apiRepository = $apiRepository;
    }

    public function index(Request $request) {
        try {
            $input = $request->all();
            $messages = $this->apiRepository->getApis($input);
            return response()->json($messages, 200);
        } catch (\Throwable $th) {
            return response()->json($th, 509);
        }
    }

    public function store(Request $request) {
        try {
            $input = $request->all();
            $CompanyApi = CompanyApi::whereApiToken($request->api_token)->first();
            
            if(!$CompanyApi) {
                $data = [
                    'success' => false,
                    'message' => 'invalid api_token!'
                ];
                $code = 400;
            } else {
                $isCorrectNumber = Phone::preCheckIsWhatsapp($input['phone']);

                if (!$isCorrectNumber) {
                    $data = [
                        'success' => false,
                        'message' => 'invalid whatsapp number!'
                    ];
                    $code = 400;
                    return response()->json($data, $code);
                } else {
                    $code = 200;
                    $api = $this->apiRepository->storeMessages($input, $CompanyApi);
                    $data = $this->sendResult($request, $CompanyApi, $api, false);
                }
            }

            return response()->json($data, $code);
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function update($id, Request $request) {
        //
    }

    public function destroy(Request $request) {
        //
    }

    public function getMessages(Request $request): JsonResponse {
        try {
            $input = $request->all();
            $CompanyApi = CompanyApi::whereApiToken($request->api_token)->first();
            
            if (is_null($CompanyApi)) {
                $code = 400;
                $data['success'] = false;
                $data['message'] = 'invalid api_token!';
            } else {
                if (!Contact::wherePhone($input['phone'])->exists()) {
                    $code = 400;
                    $data['success'] = false;
                    $data['message'] = 'invalid contact phone!';
                } else {
                    $messages = $this->apiRepository->getMessages($input, $CompanyApi);

                    $code = 200;
                    $data['success'] = true;
                    $data['data'] = $messages ? $messages : [];
                }
            }

            return response()->json($data, $code);
        } catch (\Throwable $th) {
            throw $th;
        }
    }
    
    public function storeGroupMessage(Request $request) {
        try {
            $input = $request->all();
            $CompanyApi = CompanyApi::whereApiToken($request->api_token)->first();
            
            if(!$CompanyApi) {
                $data = [
                    'success' => false,
                    'message' => 'invalid api_token!'
                ];
                $code = 400;
            } else {                
                $api = $this->apiRepository->storeMessages($input, $CompanyApi, true);
                $code = 200;
                $data = $this->sendResult($request, $CompanyApi, $api, true);
            }

            return response()->json($data, $code);
        } catch (\Throwable $th) {
            throw $th;
            // return response()->json($th->getMessage(), 509);
        }
    }

    /**
     * delivery: immediate (sale en segundos), queue (cola estándar, unos minutos)
     * o held (guardado pero no se enviará mientras dure el bloqueo indicado en reason).
     */
    private function sendResult(Request $request, CompanyApi $CompanyApi, $api, bool $isGroup): array
    {
        $business = new ApiBusiness();
        $data = ['success' => true, 'id' => $api->id];

        $block = $business->sendBlockReason($CompanyApi);
        if ($block) {
            Log::debug("ApiController-sendResult: Company $CompanyApi->company_id message $api->id held: {$block['reason']}");

            switch ($block['reason']) {
                case 'plan_limit_reached':
                    $message = "Message stored, but it will not be sent: monthly plan limit reached ({$block['sent']}/{$block['limit']}). "
                        . 'It will be sent only if the plan gets new balance within 3 days.';
                    $data['plan'] = ['sent' => $block['sent'], 'limit' => $block['limit']];
                    break;
                case 'no_plan':
                    $message = 'Message stored, but it will not be sent: there is no API plan for this company.';
                    break;
                default:
                    $message = 'Message stored, but it will not be sent: the API integration is not active.';
            }

            return $data + ['delivery' => 'held', 'reason' => $block['reason'], 'message' => $message];
        }

        if ($request->boolean('immediate') && $business->sendImmediately($CompanyApi, $api->id, $isGroup)) {
            return $data + ['delivery' => 'immediate', 'message' => 'Message queued successfully. Will be send immediately!'];
        }

        return $data + ['delivery' => 'queue', 'message' => 'Message stored successfully. Will be processing in few seconds!'];
    }

    public function getStatistics(Request $request) {
        $input = $request->all();
        $statistics = $this->apiRepository->getStatistics($input);
        return $statistics;
    }

    public function getJoinedGroups(Request $request): JsonResponse {
        try {
            $CompanyApi = CompanyApi::whereApiToken($request->api_token)->first();
            
            if (is_null($CompanyApi)) {
                $code = 400;
                $data['success'] = false;
                $data['message'] = 'invalid api_token!';
            } else {                
                    $joinedGroups = (new HttpServiceBusiness())->getJoinedGroups($CompanyApi);

                    $code = 200;
                    $data['success'] = true;
                    $data['data'] = $joinedGroups ? $joinedGroups : [];
            }

            return response()->json($data, $code);
        } catch (\Throwable $th) {
            throw $th;
        }
    }

     public function sendTemplate(Request $request) {
        try {
            $input = $request->all();
             $CompanyApi = CompanyApi::whereApiToken($request->api_token)->first();
             
            if(!$CompanyApi) {
                $data = [
                    'success' => false,
                    'message' => 'invalid api_token!'
                ];
                $code = 400;
            } else {                
               return $this->apiRepository->sendTemplate($input, $CompanyApi);
            } 
        } catch (\Throwable $th) {
            Log::debug(" >> ",[$th]);
            return response()->json($th->getMessage(), 509);
            throw $th;
        }
    }

     public function getTemplates(Request $request) {
        try {
             $CompanyApi = CompanyApi::whereApiToken($request->api_token)->first();
             Log::debug("getTemplates1 controller companyApi: ", [$CompanyApi]);
             
            if(!$CompanyApi) {
                $data = [
                    'success' => false,
                    'message' => 'invalid api_token!'
                ];
                $code = 400;
            } else {                
               return $this->apiRepository->getTemplates($CompanyApi);
            } 
        } catch (\Throwable $th) {
            Log::debug(" >> ",[$th]);
            return response()->json($th->getMessage(), 509);
            throw $th;
        }
    }
}
