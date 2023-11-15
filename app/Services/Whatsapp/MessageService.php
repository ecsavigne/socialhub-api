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
            $phone_number = $contact->phone;
            $resp = (new HttpServiceBusiness())->checkWhatsapp($companyApi, $phone_number);
    
            if (isset($resp->status) && !$resp->status) {
                $contact->update(['verified' => StatusController::CONTACT_INVALID]);
                $apiMessage->update(['status_id' => StatusController::API_FAIL]);
                return;
            } else {
                if ($phone_number != $contact->phone) {
                    $ifAlreadyExist = Contact::where('company_id', $companyApi->company_id)->where('phone', $phone_number)->first();

                    if ($ifAlreadyExist) {
                        $contact = $ifAlreadyExist;
                        $apiMessage->update(['contact_id' => $ifAlreadyExist->id]);
                    } else {
                        $contact->phone = $phone_number;
                    }
                }
                $contact->verified = StatusController::CONTACT_VALID;
                $contact->save();
            }
    
            if (!$apiMessage['file_name']) {
                $responseJson = (new HttpServiceBusiness())->sendToWhatsapp($companyApi, $contact, $apiMessage->message);
            } else {
                $responseJson = (new HttpServiceBusiness())->sendFileToWhatsapp($companyApi, $contact, $apiMessage->file_name, $apiMessage->file_type, $apiMessage->message);
            }
    
            if ($responseJson->status) {
                Log::debug("MessageService-send: Company $contact->company_id has send successfully the message $apiMessage->id to Contact $contact->id ($contact->phone)");
                $apiMessage->message_id = $responseJson->MsgID;
                $apiMessage->status_id = StatusController::API_SENDED;
                $apiMessage->sended = true;
            } else {
                Log::debug("MessageService-send: Company $contact->company_id  has FAILED sending the message $apiMessage->id to Contact $contact->id ($contact->phone). Service response is: ", [$responseJson]);
                $apiMessage->status_id = StatusController::API_FAIL;
                $apiMessage->sended = false;
            }
            $apiMessage->save();
            
        } catch (\Throwable $th) {
            Log::debug("MessageService-send: Company $contact->company_id an EXCEPTION occurr sending the message $apiMessage->id to Contact $contact->id ($contact->phone). Exception is: ", [$th]);
            return false;
        }
    }

    public function sendToGroup(CompanyApi $companyApi, int $api_id) {
        try {
            $apiMessage = $companyApi->apis()->find($api_id);
            $contact = $apiMessage->contact;
            $group = $contact->phone;
            $resp = (new HttpServiceBusiness())->checkGroup($companyApi, $group);

            if (isset($resp->status) && !$resp->status) {
                $contact->update(['verified' => StatusController::CONTACT_INVALID]);
                $apiMessage->update(['status_id' => StatusController::API_FAIL]);
                return;
            } else {
                $contact->verified = StatusController::CONTACT_VALID;
                $contact->save();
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
