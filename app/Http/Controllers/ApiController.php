<?php

namespace App\Http\Controllers;

use App\Models\CompanyApi;
use Illuminate\Http\Request;
use App\Services\Whatsapp\Phone;
use App\Jobs\SendWhatsAppMsg;
// use App\Jobs\SendWhatsappMessage;
use App\Models\Contact;
use App\Repositories\Api\ApiRepository;
use App\Services\Http\HttpServiceBusiness;
use Illuminate\Http\JsonResponse;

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
                // $isCorrectNumber = Phone::preCheckIsWhatsapp($input['phone']);
                $isCorrectNumber = true;
                $input['phone'] = preg_replace("/[^0-9]/", "", $input['phone']);

                if (!$isCorrectNumber) {
                    $data = [
                        'success' => false,
                        'message' => 'invalid whatsapp number!'
                    ];
                    $code = 400;
                    return response()->json($data, $code);
                } else {
                    $code = 200;
                    $data['success'] = true;

                    $api = $this->apiRepository->storeMessages($input, $CompanyApi);
                    if ($request->withoutRestriction) {
                        SendWhatsAppMsg::dispatch($CompanyApi, $api->id, 'api_messages');
                        // SendWhatsappMessage::dispatch($CompanyApi, $api->id, 'api_messages');
                        $data['message'] = 'Message queued successfully. Will be send immediately!';
                    } else {
                        $data['message'] = 'Message stored successfully. Will be processing in few seconds!';
                    }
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
                $data['success'] = true;
                if ($request->withoutRestriction) {
                    SendWhatsAppMsg::dispatch($CompanyApi, $api->id, true, 'api_messages');
                    // SendWhatsappMessage::dispatch($CompanyApi, $api->id, true, 'api_messages');
                    $data['message'] = 'Message queued successfully. Will be send immediately!';
                } else {
                    $data['message'] = 'Message stored successfully. Will be processing in few seconds!';
                }                
            }

            return response()->json($data, $code);
        } catch (\Throwable $th) {
            throw $th;
            // return response()->json($th->getMessage(), 509);
        }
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
}
