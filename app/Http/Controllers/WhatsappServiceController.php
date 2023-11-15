<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Contact;
use Illuminate\Support\Facades\Log;
use Facades\App\Services\Http\HttpServiceBusiness;
use App\Http\Controllers\StatusController as STATUS;
use App\Services\Http\HttpServiceBusiness as HttpHttpServiceBusiness;
use App\Services\Whatsapp\Phone;

class WhatsappServiceController extends API_Controller
{
    public function sendTextMessage(Contact $Contact, Request $request) {
         $contactWhatsapp = $Contact->phone;
         $message = $request->message;
        try {
            $isCorrectPhoneNumber = Phone::preCheckIsWhatsapp($contactWhatsapp);
            if($isCorrectPhoneNumber) {
                $resp = HttpHttpServiceBusiness::checkContactIsWhatsapp($Contact);
                if($resp->status) {
                    $data['data'] = HttpHttpServiceBusiness::sendToWhatsapp($Contact, $message);

                    if($Contact->phone != $contactWhatsapp){
                       $Contact->phone = $contactWhatsapp;
                    }
                    $Contact->verified = STATUS::CONTACT_VALID;
                    $Contact->save();
                }
                else {
                    $Contact->verified = STATUS::CONTACT_INVALID;
                    $Contact->save();
                    $data['data'] = 'contact invalid';
                }
            }
            else {
                $Contact->verified = STATUS::CONTACT_INVALID;
                $Contact->save();
                $data['data'] = 'contact invalid';
            }
            Log::debug("\n\r-----------------------------------\n\r\n\r RPI: ExternalRPIController > sendTextMessage: The Company ( $Contact->company_id) send a new message: ($message) to ($contactWhatsapp) succesfully. \n\r-----------------------------------\n\r\n\r ");
            return response()->json($data);
        } catch (\Throwable $th) {
            $msg = (string)($th);
            Log::debug("\n\r-----------------------------------\n\r\n\r RPI: ExternalRPIController > sendTextMessage: an ERROR ocurr to Company ($Contact->company_id) to send a message: ($message) to ($contactWhatsapp). The error is: $msg \n\r-----------------------------------\n\r\n\r ");
           return response()->json([], 500);
        }
    }

    public function sendFileMessage(Contact $Contact, Request $request) {
        $contactWhatsapp = $Contact->phone;
        $message = $request->message;
        $file_name = $request->file_name;
        $file_type = $request->file_type;
        try {
           $response = HttpHttpServiceBusiness::sendFileToWhatsapp($Contact, $file_name, $file_type);
            Log::debug("\n\r-----------------------------------\n\r\n\r RPI: ExternalRPIController > sendFileMessage: The Company ($Contact->company_id) send a new file message to ($contactWhatsapp) succesfully. \n\r-----------------------------------\n\r\n\r ");
            return response()->json($response);

        } catch (\Throwable $th) {
            $msg = (string)($th);
            Log::debug("\n\r-----------------------------------\n\r\n\r RPI: KKK ExternalRPIController > sendFileMessage: an ERROR ocurr to Company ($Contact->company_id) to send a file message to ($contactWhatsapp). The error is: $msg \n\r-----------------------------------\n\r\n\r ");
            return response()->json($th->getMessage());
        }
    }
}
