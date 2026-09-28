<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateContactRequest;
use App\Models\CompanyApi;
use App\Models\Contact;
use App\Repositories\Contact\ContactRepository;
use App\Services\Whatsapp\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ContactController extends Controller
{
    private $contactRepository;

    public function __construct(ContactRepository $contactRepository)
    {
        $this->contactRepository = $contactRepository;        
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        try {
            $CompanyApi = CompanyApi::whereApiToken($request->api_token)->first();
            $input = $request->except('api_token');

            if (!$CompanyApi) {
                $data['success'] = false;
                $data['message'] = 'invalid api_token!';
                $code = 400;
            } else {
                $input['company_id'] = $CompanyApi->company_id;
                $contacts = $this->contactRepository->getContacts($input);
                
                if ($contacts) {
                    $data['success'] = true;
                    $data['data'] = $contacts;
                    $code = 200;
                }
            }

            return response()->json($data, $code);
        } catch (\Throwable $th) {
            return response()->json($th->getMessage(), 509);
            // throw $th;
        }
    }

    public function show($id, Request $request)
    {
        try {
            $CompanyApi = CompanyApi::whereApiToken($request->api_token)->first();
            if (!$CompanyApi) {
                $data['success'] = false;
                $data['message'] = 'invalid api_token!';
                $code = 400;
            } else {
                $contact = $this->contactRepository->where('id', $id)->first();
                if ($contact) {
                    $data['success'] = true;
                    $data['data'] = $contact;
                    $code = 200;
                } else {
                    $data['success'] = false;
                    $data['message'] = 'contact not found!';
                    $code = 400;
                }
            }

            return response()->json($data, $code);
        } catch (\Throwable $th) {
            return response()->json($th->getMessage(), 509);
            // throw $th;
        }
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        Log::info('AAAAAAAAAAAAAAAAAAAAAAAAAAAAA--- Iniciando ContactController@store ---');
        Log::debug('AAAAAAAAAAAAAAAAAAAAAAAAAAAAA---Request Data:', $request->all());

        try {
            $input = $request->except('api_token');
            $operation = 'create';
            
            Log::debug('AAAAAAAAAAAAAAAAAAAAAAAAAAAAA Llamando a trait con operation: ' . $operation);
            $resp = $this->trait($input, $request->only('api_token'), $operation);
            Log::debug('AAAAAAAAAAAAAAAAAAAAAAAAAAAAA Respuesta obtenida de trait:', $resp);
    
            Log::info('AAAAAAAAAAAAAAAAAAAAAAAAAAAAA--- Finalizando ContactController@store exitosamente ---');
            return response()->json($resp['response']['data'], $resp['response']['code']);
        } catch (\Throwable $th) {
            Log::error('AAAAAAAAAAAAAAAAAAAAAAAAAAAAA Error en ContactController@store:', [
                'message' => $th->getMessage(),
                'file' => $th->getFile(),
                'line' => $th->getLine()
            ]);
            return response()->json($th->getMessage(), 509);
            // throw $th;
        }
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Contact  $contact
     * @return \Illuminate\Http\Response
     */
    public function update($id, Request $request)
    {
        // $input = $request->except('api_token');
        $input = $request->all();
        Log::debug("Deguging INPUT ", [$input]);
        $operation = 'update';
        $resp = $this->trait($input, $request->only('api_token'), $operation, $id);

        return response()->json($resp['response']['data'], $resp['response']['code']);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Contact  $contact
     * @return \Illuminate\Http\Response
     */
    public function destroy($id, Request $request)
    {
        $CompanyApi = CompanyApi::whereApiToken($request->only('api_token'))->first();
        if(!$CompanyApi) {
            $data['success'] = false;
            $data['message'] = 'invalid api_token!';
            $code = 400;
        } else {
            $contact = $this->contactRepository->whereId($id)->first();
            if ($contact) {
                $contact->forceDelete();
                $data['success'] = true;
                $data['message'] = 'Contact removed successfully!';
                $code = 200;
            } else {
                $data['success'] = false;
                $data['message'] = 'contact not found!';
                $code = 400;
            }
        }
        return response()->json($data, $code);
    }

    public function trait($input, $token, $operation, int $id = null): array
    {
        Log::info('AAAAAAAAAAAAAAAAAAAAAAAAAAAAA--- Iniciando trait ---');
        Log::debug('AAAAAAAAAAAAAAAAAAAAAAAAAAAAA---Request Data:', $input);
        try {
            $CompanyApi = CompanyApi::whereApiToken($token)->first();
            if(!$CompanyApi) {
                $data['success'] = false;
                $data['message'] = 'invalid api_token!';
                $code = 400;
            } else {
                $isCorrectNumber = Phone::preCheckIsWhatsapp($input['phone']);
                Log::debug('AAAAAAAAAAAAAAAAAAAAAAAAAAAAA isCorrectNumber:', [$isCorrectNumber]);
                if (!$isCorrectNumber) {
                    $data['success'] = false;
                    $data['message'] = 'invalid whatsapp number!';
                    $code = 400;
                } else {
                    $input['company_id'] = $CompanyApi->company_id;
                    switch ($operation) {
                        case 'create':
                            Log::debug('AAAAAAAAAAAAAAAAAAAAAAAAAAAAA Entrando a create');
                            $contact = $this->contactRepository->where([
                                ['company_id', $input['company_id']],
                                ['phone', $input['phone']]
                            ])->first();
                            Log::debug('AAAAAAAAAAAAAAAAAAAAAAAAAAAAA Contact:', [$contact]);
                            if (!$contact) {
                                $contact = $this->contactRepository->create($input);
                                $data['success'] = true;
                                $data['message'] = 'Contact stored successfully!';
                                $data['data'] = $contact;
                                $code = 200;
                                Log::debug('AAAAAAAAAAAAAAAAAAAAAAAAAAAAA Contact created:', [$contact]);
                            } else {
                                $data['success'] = false;
                                $data['message'] = 'Contact already exists!';
                                $code = 400;
                                Log::debug('AAAAAAAAAAAAAAAAAAAAAAAAAAAAA Contact already exists:', [$contact]);
                            }
                            break;
                        case 'update':
                            $contact = $this->contactRepository->where('id', $id)->first();
                            if ($contact) {
                                $contact = $this->contactRepository->update($input, $id);
                                $data['success'] = true;
                                $data['message'] = 'Contact updated successfully!';
                                $data['data'] = $contact;
                                $code = 200;
                            } else {
                                $data['success'] = false;
                                $data['message'] = 'contact not found!';
                                $code = 400;
                            }
                            break;
                    }                    
                }
            }
            Log::debug('AAAAAAAAAAAAAAAAAAAAAAAAAAAAA Trait response:', [$data, $code]);
            return [
                'response' => [
                    'data' => $data,
                    'code' => $code
                ]
            ];
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function traitNew($input, $token, $operation, int $id = null): array
    {
        try {
            $CompanyApi = CompanyApi::whereApiToken($token)->first();
            if(!$CompanyApi) {
                $data['success'] = false;
                $data['message'] = 'invalid api_token!';
                $code = 400;
            } else {
                $isCorrectNumber = Phone::preCheckIsWhatsapp($input['phone']);

                if (!$isCorrectNumber) {
                    $data['success'] = false;
                    $data['message'] = 'invalid whatsapp number!';
                    $code = 400;
                } else {
                    $input['company_id'] = $CompanyApi->company_id;
                    switch ($operation) {
                        case 'create':
                            $contact = $this->contactRepository->where([
                                ['company_id', $input['company_id']],
                                ['phone', $input['phone']]
                            ])->first();
                            if (!$contact) {
                                $contact = $this->contactRepository->create($input);
                                $data['success'] = true;
                                $data['message'] = 'Contact stored successfully!';
                                $data['data'] = $contact;
                                $code = 200;
                            } else {
                                $data['success'] = false;
                                $data['message'] = 'Contact already exists!';
                                $code = 400;
                            }
                            break;
                        case 'update':
                            $contact = $this->contactRepository->where('id', $id)->first();
                            if ($contact) {
                                $contact = $this->contactRepository->update($input, $id);
                                $data['success'] = true;
                                $data['message'] = 'Contact updated successfully!';
                                $data['data'] = $contact;
                                $code = 200;
                            } else {
                                $data['success'] = false;
                                $data['message'] = 'contact not found!';
                                $code = 400;
                            }
                            break;
                    }                    
                }
            }
            return [
                'response' => [
                    'data' => $data,
                    'code' => $code
                ]
            ];
        } catch (\Throwable $th) {
            throw $th;
        }
    }

}
