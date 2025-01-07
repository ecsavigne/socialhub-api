<?php

namespace App\Repositories;

use App\Http\Controllers\StatusController;
use App\Jobs\CopyRowJob;
use App\Models\Api;
use App\Models\CompanyApi; 
use App\Models\Company; 
use App\Models\Contact;
use App\Repositories\Company\CompanyRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class JoseTestRepository
{

    //(new JoseTestRepository(app()))->changeNumber();
    public function changeNumber() {   
        $companiId = 3070;
        
        $Contacts = Contact::where('phone', 'like',  '%'.'+'.'%')->where('company_id', $companiId)->get(); 
        $i=0; 
        foreach ($Contacts as $Contact) {
            $Contact->phone = str_replace("+", "", $Contact->phone);
            try {
                $Contact->save();
                echo "$Contact->id was updated \n";
            } catch (\Throwable $th) {
                if (str_contains($th->getMessage(), "Duplicate entry")) {
                    $i++;
                    $phoneOk = str_replace("+", "", $Contact->phone);
                    $A = Contact::where('company_id', $companiId)->where('phone', $phoneOk)->first();
                    $A->is_group = $Contact->is_group;   // correcting the case where the group_id are NULL (works..)
                    $A->save();

                    $sales = new Api();
                    $sales::setGlobalTable($Contact->company_id);
                    $messages = $sales->where('contact_id', $Contact->id)->get();
                    echo "\nContact $Contact->id have this messages: \n";
                    foreach ($messages as $message) {
                        try {
                            // $message->contact_id = $A->id;
                            // $message->save();
                            echo "Message $message->id of contact $Contact->id will have this Contact_id now  $A->id \n";
                        } catch (\Throwable $th) {
                            echo "Message of contact $Contact->id not exist \n";
                            // throw $th;
                        }
                    }
                    // $Contact->delete();
                    // echo "$Contact->id was deleted, message is $message->id, company is, $Contact->company_id \n";
                }
            }   
        }
        echo $i;
    }

    // (new JoseTestRepository(app()))->migrate();
    public function migrate() {
        $schemas = [
            'socialhub.api', 
            // 'socialhub.bling', 
            // 'socialhub.tiny', 
            // 'socialhub.tray', 
            // 'socialhub.tracking', 
            // 'socialhub.shippings', 
            // 'socialhub.contaazul'
        ];

        foreach ($schemas as $schema) {
            $this->fromMysqlToPostgres($schema);            
        }
    }

    public function fromMysqlToPostgres($connectionOrigin) {
        $connectionDestination = "pg.$connectionOrigin";

        $standardTables = [
            'companies',
            'users',
            'statuses',
            'messages_types',
            'contacts',
            'apis',
            'company_apis',
            'temporary_tokens',
            'company_products',
        ];
        
        foreach ($standardTables as $table) {
            // DB::connection($connectionDestination)->table($table)->truncate();            
            DB::connection($connectionOrigin)->table($table)->orderBy('id', 'ASC')
            ->chunk(5000, function ($objs) use ($connectionOrigin, $connectionDestination, $table) {
                foreach ($objs as $obj) {
                    CopyRowJob::dispatch($connectionOrigin, $connectionDestination, $table, $obj, 'copy_rows');
                }
                usleep(450);
            });
            break;
        }
        
        $tables = Schema::connection($connectionOrigin)->getAllTables();
        foreach ($tables as $tableObj) {
            if (is_numeric($table)) {
                $table = ((array)$tableObj)["Tables_in_socialhub.api"];            
                (new CompanyRepository(app()))->createApisTable($table);
                // DB::connection($connectionDestination)->table($table)->truncate();
                
                DB::connection($connectionOrigin)->table($table)->orderBy('id', 'ASC')
                    ->chunk(5000, function ($objs) use ($connectionOrigin, $connectionDestination, $table) {
                        foreach ($objs as $obj) {
                            CopyRowJob::dispatch($connectionOrigin, $connectionDestination, $table, $obj, 'copy_rows');
                        }
                        usleep(450);
                    });
            }            
        }
    }

    public function saveRow($connectionOrigin, $connectionDestination, $table, $obj) {
        DB::connection($connectionDestination)->table($table)->insert((array)$obj);
    }

    //(new JoseTestRepository(app()))->preCheckIsWhatsapp();
    public static function preCheckIsWhatsapp(): bool
    {
        $phone_number = '31988687554';
        $phone_number = preg_replace("/[^0-9]/", "", $phone_number);

        /* verifica que o numero obrigatoriamente tem que iniciar com 55 */
        if(! Str::startsWith($phone_number, '55'))
        {
            $phone_number = "55$phone_number";
        }

       /* verifica o numero que não atende ao tamanho mínimo ou máximo certamente é inválido */
       if(strlen($phone_number) < 12 || strlen($phone_number) > 13){
            echo "El numero no esta entre 12 y 13 digitos";
            return false;
       }


       /* TODO: adicionar qualquer numero que saibamos antecipadamente
       ser inválidos ou que provavelmente não existem */
       $invalid_numbers=['5511123456789'];

       if(in_array($phone_number, $invalid_numbers)){
           return false;
       }


       /* Comparar se a quantidade de numeros repetidos é aceitável
        para ser de um provavel numero existente */
       $n= strlen($phone_number);
       $cnt= 0;

       for($i= $n-1; $i > 4;$i--){
           if($phone_number[$i] == $phone_number[$i-1]){
             $cnt++;
           }else{
             $cnt = 0;
           }
       }

       if($cnt >= 8){
        echo "El numero tiene muchos digitos repetidos";
        return false;
       }

       return true;

    }

    //(new JoseTestRepository(app()))->updateWhatsappNumberOfContact();
    public function updateWhatsappNumberOfContact() {
        $companyId = 8753;
        // $phone = '5541985326974';
        // $contact = Contact::where('company_id', $companyId)->where('phone', $phone)->first();

        // Contact::with('company')
        //             ->whereHas('company', function ($query){
        //                 $query->whereNull('deleted_at');
        //             })
        Contact::where('company_id', $companyId)
                    ->where('status_id', StatusController::CONTACT_VALID)
                    ->chunk(100, function ($contacts) use ($companyId){
                        foreach ($contacts as $contact) {
                            echo "\ncontact $contact->phone";
                            $phone_number = $contact->phone;
                            $resp = $this->checkWhatsappNew($companyId, $phone_number);
                            // echo "\nResp: " .json_encode($resp);
                            if (isset($resp->status) && !$resp->status) {
                                // echo "\n\nContato com status false";
                                // Contact::where('id', $contact->id)->update(['verified' => StatusController::CONTACT_INVALID]);
                                // $apiMessage->update(['status_id' => StatusController::API_FAIL]);
                            }else {
                                // echo "\n\nContato sin status o com status true ";
                                if ($phone_number != $contact->phone) {
                                    echo "\n/nNumero diferente no wharsapp: $phone_number e contact_table: $contact->phone";
                                    $ifAlreadyExist = Contact::where('company_id', $companyId)->where('phone', $phone_number)->first();
                                    
                                    if ($ifAlreadyExist) {
                                        $contact = $ifAlreadyExist;
                                        Api::where('contact_id', $contact->id)->update(['contact_id' => $ifAlreadyExist->id]);
                                        // $apiMessage->update(['contact_id' => $ifAlreadyExist->id]);
                                    }else {
                                        try {
                                        // Log::alert("Here 1: $companyId");
                                        $contact->verified = StatusController::CONTACT_VALID;
                                        $contact->phone = $phone_number;
                                        echo "\n\nContacto novo para ser salvo no DB $contact";
                                        $contact->save();
                                    } catch (\Throwable $th) {
                                        echo "throw $th";
                                    }
                                    }
                    
                                }
                            }
                            // sleep(1);
                        }
                    });
    }
    //(new JoseTestRepository(app()))->checkWhatsappNew();
    public function checkWhatsappNew($companyId, &$phone) {
        
        $companyApi = CompanyApi::where('company_id', $companyId)->first();
        // echo "\nCompany: $companyId";
        
        // $contact = Contact::where('company_id', $companyId)->where('phone', $phone)->first();
        // echo "\nContact: $contact";
        $contactInfo  = null;
        
        
        $url = "{$companyApi->getTunnel()}/CheckItsWhatsapps";
        $params = [
            'Numbers' => json_encode([$phone]),
            'RequestOrigin' => 'RequestOrigin-API-checkWhatsapp'
        ];
        $contactInfo = Http::get($url, $params)->object();
        echo "\n\nInfo do contato:" .json_encode($contactInfo);

        $jid = isset($contactInfo->numbers[0]->JID) ? $contactInfo->numbers[0]->JID : $contactInfo->numbers[0]->Query;
        // $whatsapp = str_replace("@s.whatsapp.net", "", $jid);
        $whatsapp = preg_replace('/[^\d]/', '', $jid);
        // if ($contactInfo->jid) $phone = $contactInfo->numbers[0]->Query;
        echo "\n\nActual contact is:" .$whatsapp;

        // return $contactInfo;
    }  

    public function checkWhatsapp($companyId, &$phone) {
        
        $companyApi = CompanyApi::where('company_id', $companyId)->first();
        // echo "\nCompany: $companyId";
        
        // $contact = Contact::where('company_id', $companyId)->where('phone', $phone)->first();
        // echo "\nContact: $contact";
        $contactInfo  = null;
        
        
        $url = "{$companyApi->getTunnel()}/CheckItsWhatsapp";
        $params = [
            'RemoteJid' => $phone,
            'RequestOrigin' => 'RequestOrigin-API-checkWhatsapp'
        ];
        $contactInfo = Http::get($url, $params)->object();
        // echo "\n\nInfo do contato:" .json_encode($contactInfo);

        if ($contactInfo->jid) $phone = $contactInfo->jid;
        // echo "\n\nActual contac is:" .$phone;
        
        return $contactInfo;
    }  

    // (new JoseTestRepository())->changeWhatsmeowByService()
    public function changeWhatsmeowByService() {
        // $CWs = CompanyApi::where('company_id', 1)->withTrashed()->get();
        $CWs = CompanyApi::withTrashed()->get();
        foreach ($CWs as $CW) {
            $CW->update(['api_tunnel' => str_replace('whatsmeow', 'service', $CW->api_tunnel)]);
        }
    }    

    // (new JoseTestRepository(app()))->getSendStatistics()
    public function getSendStatistics($period=null) {

        $beginDate = now()->startOfYear();
        $finalDate = now()->endOfYear();
        $betweenDates = isset($period) ? $period : [$beginDate, $finalDate];

        $Companies = Company
                    // ::with('shippingsCampaign')
                    // ->whereHas('shippingsCampaign')
                    ::whereHas('companyApis')
                    // ->where('id', 1)
                    ->orderBy('id', 'ASC')
                    ->get();
        foreach ($Companies as $Company) {

            $api = new Api();
            $api::setGlobalTable($Company->id);

            $sendedTotal = $api->whereBetween('created_at', $betweenDates)->where('sended', false)->count();
            echo "Company: $Company->id\n";
            echo "Company: $Company->id, Total de envios no periodo: $sendedTotal \n";

            $whatsappAgrupados = Campaigns
                ::where('company_id', $Company->id)
                ->select('whatsapp', DB::raw('count(*) as total'))
                ->groupBy('whatsapp')
                ->get();

            foreach ($whatsappAgrupados as $whatsappAgrupado) {
                $sendedTotalByWhatsapp = 0;

                $Apis = Api
                        ::where('company_id', $company_id)
                        ->where(function ($query) use ($betweenDates) {
                            if ($betweenDates) {
                                $query->whereBetween('created_at', $betweenDates);
                            }
                        })
                        ->get();
                foreach ($Apis as $Api) {
                    $sended = $api->where('campaign_id', $Api->id)->where('sended', true)->count();
                    echo "Company: $Api->company_id, Campaign: $Api->id => SENDED: $sended\n";

                }

                echo "Company: $Company->id, Total de envios por Whatsapp\n";
                echo "Company: $Company->id, Whatsapp: {$whatsappAgrupado->whatsapp}, Envios: $sendedTotalByWhatsapp \n";
            }
        }
    }
}
