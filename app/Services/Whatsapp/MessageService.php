<?php

namespace App\Services\Whatsapp;

use App\Http\Controllers\StatusController;
use App\Models\CompanyApi;
use App\Models\Contact;
use App\Services\Http\HttpServiceBusiness;
use Illuminate\Support\Facades\Log;

class MessageService
{
    public function send(CompanyApi $companyApi, int $api_id) {
        try {
            $apiMessage = $companyApi->apis()->find($api_id);
            $contact = $apiMessage->contact;
            $phone_number2 = $contact->phone;
            $phone_number = $contact->phone;
            $resp = (new HttpServiceBusiness())->checkWhatsapp($companyApi, $phone_number);
            if (isset($resp->verifyNumbers->$phone_number2) && !$resp->verifyNumbers->$phone_number2->IsIn) {
                // $contact->update(['verified' => StatusController::CONTACT_INVALID]);
                Contact::where('id', $contact->id)->update(['verified' => StatusController::CONTACT_INVALID]);
                $apiMessage->update(['status_id' => StatusController::API_FAIL]);
                return;
            } else {
                if ($phone_number != $contact->phone) {
                    $ifAlreadyExist = Contact::where('company_id', $companyApi->company_id)->where('phone', $phone_number)->first();
                    if ($ifAlreadyExist) {
                        $apiMessage->update(['contact_id' => $ifAlreadyExist->id]);
                        $contact = $ifAlreadyExist;
                    }else{
                        try {
                            Log::alert("Here 1: $companyApi->company_id");
                            $contact->verified = StatusController::CONTACT_VALID;
                            $contact->phone = $phone_number;
                            $contact->save();
                        } catch (\Throwable $th) {
                            //throw $th;
                        }
                    }
                }
            }
    
            if (!$apiMessage['file_name']) {
                $responseJson = (new HttpServiceBusiness())->sendToWhatsapp($companyApi, $contact, $apiMessage->message);
            } else {
                $responseJson = (new HttpServiceBusiness())->sendFileToWhatsapp($companyApi, $contact, $apiMessage->file_name, $apiMessage->file_type, $apiMessage->message);
            }
    
            if ($responseJson) {
                if ($responseJson->status) {
                    Log::debug("MessageService-send: Company $contact->company_id has send successfully the message $apiMessage->id from integrationId $companyApi->id to Contact $contact->id ($contact->phone)");
                    $apiMessage->message_id = $responseJson->MsgID;
                    $apiMessage->status_id = StatusController::API_SENDED;
                    $apiMessage->sended = true;
                } 
                else {
                    Log::debug("MessageService-send: Company $contact->company_id  has FAILED sending the message $apiMessage->id from integrationId $companyApi->id to Contact $contact->id ($contact->phone). Service response is: ", [$responseJson]);
                    $apiMessage->status_id = StatusController::API_FAIL;
                    $apiMessage->sended = false;
                }
            } else {
                if ($responseJson === null) {
                    $apiMessage->status_id = StatusController::API_FAIL;
                    $apiMessage->sended = false;
                }
            }

            // Log::debug("AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAa", [$companyApi->chatbot_intercept_contact]);
            if ($apiMessage->sended && !$companyApi->chatbot_intercept_contact) {
                $companyWhatsapp = $companyApi->whatsapp;
                $this->avoidChatbotInterception($contact, $companyWhatsapp);
            }

            $apiMessage->save();
            
        } catch (\Throwable $th) {
            Log::debug("MessageService-send: Company $contact->company_id an EXCEPTION occurr sending the message $apiMessage->id to Contact $contact->id ($contact->phone). Exception is: ", [$th]);
            return false;
        }
    }

   public function avoidChatbotInterception($Contact, $companyWhatsapp) {
        try {
            $client = new \GuzzleHttp\Client();
            $response = $client->request('POST', 'https://under3.socialhub.pro/api/avoidChatbotInterception', [
                'form_params' => [
                    'company_id' => $Contact->company_id,
                    'company_whatsapp' => $companyWhatsapp,
                    'whatsapp' => $Contact->phone,
                    'contactName' => $Contact->name
                ]
            ]);
            Log::debug("ShippingBusiness-avoidChatbotInterception: Company $Contact->company_id, whatsapp $Contact->whatsapp_id (contact_id: $Contact->id)");
        } catch (\Throwable $th) {
            Log::debug("ShippingBusiness-avoidChatbotInterception: Error sending request. Company $Contact->company_id, whatsapp $Contact->whatsapp_id (contact_id: $Contact->id)." . (string)$th);
        }
    }

    public function sendToGroup(CompanyApi $companyApi, int $api_id) {
        try {
            $apiMessage = $companyApi->apis()->find($api_id);
            $contact = $apiMessage->contact;
            $group = $contact->phone;
            $resp = (new HttpServiceBusiness())->checkGroup($companyApi, $group);

            if (isset($resp->status) && !$resp->status) {
                Contact::where('id', $contact->id)->update(['verified' => StatusController::CONTACT_INVALID]);
                $apiMessage->update(['status_id' => StatusController::API_FAIL]);
                return;
            } else {
                Contact::where('id', $contact->id)->update(['verified' => StatusController::CONTACT_VALID]);
            }
    
            if (!$apiMessage['file_name']) {
                $responseJson = (new HttpServiceBusiness())->sendToWhatsapp($companyApi, $contact, $apiMessage->message, true);
            } else {
                $responseJson = (new HttpServiceBusiness())->sendFileToWhatsapp($companyApi, $contact, $apiMessage->file_name, $apiMessage->file_type, $apiMessage->message, true);
            }
    
            if ($responseJson->status) {
                Log::debug("MessageService-sendToGroup: Company $contact->company_id has send successfully the message $apiMessage->id to Group $contact->id ($contact->phone)");
                $apiMessage->message_id = $responseJson->MsgID;
                $apiMessage->status_id = StatusController::API_SENDED;
                $apiMessage->sended = true;
            } else {
                Log::debug("MessageService-sendToGroup: Company $contact->company_id  has FAILED sending the message $apiMessage->id to Group $contact->id ($contact->phone). Service response is: ", [$responseJson]);
                $apiMessage->status_id = StatusController::API_FAIL;
                $apiMessage->sended = false;
            }
            
            $apiMessage->save();

        } catch (\Throwable $th) {
            Log::debug("MessageService-sendToGroup: Company $contact->company_id an EXCEPTION occurr sending the message $apiMessage->id to Group $contact->id ($contact->phone). Exception is: ", [$th]);
            return false;
        }
    }
}
