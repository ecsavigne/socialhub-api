<?php

namespace App\Services\Http;

use \App\Models\Company;
use App\Models\CompanyApi;
use \App\Models\Contact;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class HttpServiceBusiness
{
    public function isConnected(CompanyApi $companyApi): bool {
        try {
            $url = "{$companyApi->getTunnel()}/isconnected";

            // return Http::get($url, [
            //     'RequestOrigin' => 'RequestOrigin-API-isConnected'
            // ])['status'];

            $client = new \GuzzleHttp\Client();
            $response = $client->request('GET', $url, [
                'headers' => [
                    'X-Internal-Service-Token' => env('X_INTERNAL_SERVICE_WPP_OFFICIAL'),
                    'X-Internal-Service-Source' => env('X_INTERNAL_SERVICE_SOURCE_API'), 
                ],
                'http_errors' => false,
                'query' => [
                    'RequestOrigin' => 'RequestOrigin-API-isconnected'
                    ]
                ]);
            $content = $response->getBody()->getContents();
            $content = json_decode($content);
            return $content->status;
        } catch(\Throwable $th) {
            Log::error('HttpServiceBusiness-isConnected: an EXCEPTION occurr: ' . (string)$th);
            return false;
        }
    }

    public function sendToWhatsapp(CompanyApi $companyApi, Contact $contact, string $message, ?bool $isGroup = false) {
        try {
            $url = "{$companyApi->getTunnel()}/SendTextMessage";
            $RemoteJid = "$contact->phone@s.whatsapp.net";
            $client = new \GuzzleHttp\Client();
            $response = $client->request('POST', $url, [
                'headers' => [
                    'X-Internal-Service-Token' => env('X_INTERNAL_SERVICE_WPP_OFFICIAL'),
                    'X-Internal-Service-Source' => env('X_INTERNAL_SERVICE_SOURCE_API'), 
                ],
                'http_errors' => false,    
                'form_params' => [
                    'RemoteJid' => $RemoteJid,
                    'Message' => $message,
                    'Contact' => $contact,
                    'IsGroup' => $isGroup,
                    'RequestOrigin' => 'RequestOrigin-API-sendTextMessage',
                    'Source' => 5,
                ]
            ]);

            return json_decode($response->getBody()->getContents());
        } catch (\Throwable $th) {
            Log::error('HttpServiceBusiness-sendToWhatsapp: an EXCEPTION occurr: ' . (string)$th);
            return false;
        }
    }

    public function sendFileToWhatsapp(CompanyApi $companyApi, Contact $contact, string $file_name, string $file_type, ?string $message = null, ?bool $isGroup = false) {
        try {
            $url = $companyApi->getTunnel();
            $contact_Jid = "$contact->phone@s.whatsapp.net";
            $File = Storage::disk('chats_files')->get($file_name);
            $client = new \GuzzleHttp\Client();

            $EndPoint = 'SendDocumentMessage';
            $FileName = 'Document';
            switch ($file_type) {
                case '2':
                    $EndPoint = 'SendImageMessage';
                    $FileName = 'Image';
                    break;
                case '3':
                    $EndPoint = 'SendAudioMessage';
                    $FileName = 'Audio';
                    break;
                case '4':
                    $EndPoint = 'SendVideoMessage';
                    $FileName = 'Video';
                    break;
            }

            $fullUrl = "$url/$EndPoint";

            // Construir el payload de texto (si hay mensaje)
            $textMessagePayload = [
                'RemoteJid' => $contact_Jid,
                'Message' => $message,
                'IsGroup' => $isGroup,
                'RequestOrigin' => 'RequestOrigin-API-sendFileToWhatsapp',
                'Source' => 5
            ];
            $textMessageUrl = "$url/SendTextMessage";

            $content = null;

            if ($companyApi->company_id == 8738 && $message) {
                // Primero enviar el mensaje de texto
                Http::asForm()->
                     withHeaders([
                        'X-Internal-Service-Token' => env('X_INTERNAL_SERVICE_WPP_OFFICIAL'),
                        'X-Internal-Service-Source' => env('X_INTERNAL_SERVICE_SOURCE_API'),
                    ])->
                    post($textMessageUrl, $textMessagePayload);
            }

            // Enviar el archivo
            $response = $client->request('POST', $fullUrl, [
                'headers' => [
                    'X-Internal-Service-Token' => env('X_INTERNAL_SERVICE_WPP_OFFICIAL'),
                    'X-Internal-Service-Source' => env('X_INTERNAL_SERVICE_SOURCE_API'), 
                ],
                'http_errors' => false, 
                'multipart' => [
                    [
                        'name' => "$FileName",
                        'contents' => $File,
                        'filename' => "$file_name",
                    ],
                    ['name' => "RemoteJid", 'contents' => $contact_Jid],
                    ['name' => "Message", 'contents' => $message],
                    ['name' => "IsGroup", 'contents' => $isGroup],
                    ['name' => 'RequestOrigin', 'contents' => 'RequestOrigin-API-sendFileToWhatsapp'],
                    ['name' => "Source", 'contents' => 5],
                ],
            ]);

            $content = json_decode($response->getBody()->getContents());

            // Para compañías que NO sean la 8738, enviar texto después del archivo si aplica
            if ($companyApi->company_id != 8738 && $message && $content && $content->status && $FileName === 'Audio') {
                Http::asForm()->
                    withHeaders([
                        'X-Internal-Service-Token' => env('X_INTERNAL_SERVICE_WPP_OFFICIAL'),
                        'X-Internal-Service-Source' => env('X_INTERNAL_SERVICE_SOURCE_API'),
                    ])->
                    post($textMessageUrl, $textMessagePayload);
            }

            Log::debug("sendFileToWhatsapp response:", [$content]);

            return $content;

        } catch (\Throwable $th) {
            Log::debug('HttpServiceBusiness-sendFileToWhatsapp: EXCEPTION: ' . (string)$th);
            if (str_contains($th->getMessage(), "File not found at path")) {
                return null;
            }
            return false;
        }
    }

    // public function sendFileToWhatsapp(CompanyApi $companyApi, Contact $contact, string $file_name, string $file_type, ?string $message= null, ?bool $isGroup = false) {
    //     try {
    //         $url = $companyApi->getTunnel();
    //         $contact_Jid = "$contact->phone@s.whatsapp.net";
    //         $File = Storage::disk('chats_files')->get($file_name);
    //         $client = new \GuzzleHttp\Client();

    //         $EndPoint = 'SendDocumentMessage';
    //         $FileName = 'Document';
    //         switch ($file_type) {
    //             case '2':
    //                 $EndPoint = 'SendImageMessage';
    //                 $FileName = 'Image';
    //                 break;
    //             case '3':
    //                 $EndPoint = 'SendAudioMessage';
    //                 $FileName = 'Audio';
    //                 break;
    //             case '4':
    //                 $EndPoint = 'SendVideoMessage';
    //                 $FileName = 'Video';
    //                 break;
    //         }
    //         $fullUrl = "$url/$EndPoint";

    //         $response = $client->request('POST', $fullUrl, [
    //             'multipart' => [
    //                 [
    //                     'name' => "$FileName",
    //                     'contents' => $File,
    //                     'filename' => "$file_name",
    //                 ],
    //                 ['name' => "RemoteJid", 'contents' => $contact_Jid],
    //                 ['name' => "Message", 'contents' => $message],
    //                 ['name' => "IsGroup", 'contents' => $isGroup],
    //                 ['name' => 'RequestOrigin', 'contents' => 'RequestOrigin-API-sendFileToWhatsapp'],
    //                 ['name' => "Source", 'contents' => 5],
    //             ],
    //         ]);
    //         $content = $response->getBody()->getContents();
    //         $content= json_decode($content);


    //         if ($message && $content && $content->status && ($FileName == 'Audio' /*|| $FileName == 'Document'*/)) {
    //             $url = "$url/SendTextMessage";
    //             Http::asForm()->post($url, [
    //                 'RemoteJid' => $contact_Jid,
    //                 'Message' => $message,
    //                 'IsGroup' => $isGroup,
    //                 'RequestOrigin' => 'RequestOrigin-API-sendFileToWhatsapp',
    //                 'Source' => 5
    //             ]);
    //         }

    //         Log::debug("jose here", [$content]);

    //         return $content;
    //     } catch (\Throwable $th) {
    //         Log::debug('HttpServiceBusiness-sendFileToWhatsapp: an EXCEPTION occurr: ' . (string)$th);
    //         if (str_contains($th->getMessage(), "File not found at path")) {
    //             return null ;
    //         }
    //         return false;
    //     }
    // }


    public function checkWhatsapp(CompanyApi $companyApi, string &$phone) {
        $contactInfo  = null;
        try {
            $queryKey = $phone;
            $url = "{$companyApi->getTunnel()}/CheckItsWhatsapps";
            $params = [
                'Numbers' => json_encode([$queryKey]),
                'RequestOrigin' => 'RequestOrigin-API-checkWhatsapp'
            ];
            $contactInfo = Http::withHeaders([
                        'X-Internal-Service-Token' => env('X_INTERNAL_SERVICE_WPP_OFFICIAL'),
                        'X-Internal-Service-Source' => env('X_INTERNAL_SERVICE_SOURCE_API'),
                    ])->
                    get($url, $params)->object();
            $jid = isset($contactInfo->verifyNumbers->$queryKey->Jid)
                ? $contactInfo->verifyNumbers->$queryKey->Jid
                : $phone;
            $phone = preg_replace('/[^\d]/', '', $jid);
            // if ($contactInfo->jid) $phone = $contactInfo->jid;
            return $contactInfo;
        } catch (\Throwable $th) {
            Log::error('HttpServiceBusiness-checkWhatsapp: an EXCEPTION occurr: ' . (string)$th);
            return null;
        }
    }

    public function checkGroup(CompanyApi $companyApi, string $group) {
        $contactInfo = null;
        try {
            $url = "{$companyApi->getTunnel()}/CheckItsGroup";
            $params = [
                'RemoteJid' => $group,
                'RequestOrigin' => 'RequestOrigin-API-checkGroup'
            ];
            $contactInfo = Http::withHeaders([
                        'X-Internal-Service-Token' => env('X_INTERNAL_SERVICE_WPP_OFFICIAL'),
                        'X-Internal-Service-Source' => env('X_INTERNAL_SERVICE_SOURCE_API'),
                    ])->
                    get($url, $params)->object();
            Log::debug("HttpServiceBusiness-checkGroup: contactInfo: " . json_encode($contactInfo));
            return $contactInfo;
        } catch (\Throwable $th) {
            Log::error('HttpServiceBusiness-checkGroup: an EXCEPTION occurr: ' . (string)$th);
            return null;
        }
    }

    public function getJoinedGroups(CompanyApi $companyApi) {
        try {
            $url = "{$companyApi->getTunnel()}/GetJoinedGroups";
            $joinedGroups = Http::asForm()->
            withHeaders([
                'X-Internal-Service-Token' => env('X_INTERNAL_SERVICE_WPP_OFFICIAL'),
                'X-Internal-Service-Source' => env('X_INTERNAL_SERVICE_SOURCE_API'),
            ])->
            get($url, [
                'RequestOrigin' => 'RequestOrigin-API-isConnected'
            ])->object();
            return $joinedGroups;
        } catch (\Throwable $th) {
            Log::error('HttpServiceBusiness-getJoinedGroups: an EXCEPTION occurr: ' . (string)$th);
            return null;
        }
    }

    public function checkContactIsWhatsapp(Contact $Contact) {
        return $this->checkWhatsapp($Contact->company, $Contact->phone);
    }

    public function getContactInfo(Company $company, string $phone) {
        $url = $company->getTunnel().'/GetContact';
        $params['RemoteJid'] = $phone;
        $params['RequestOrigin'] = 'RequestOrigin-API-isConnected';
        return Http::withHeaders([
                        'X-Internal-Service-Token' => env('X_INTERNAL_SERVICE_WPP_OFFICIAL'),
                        'X-Internal-Service-Source' => env('X_INTERNAL_SERVICE_SOURCE_API'),
                    ])->
                    get($url, $params)->json();
    }

    public function getCompanyContactInfo(Contact $contact) {
       return $this->getContactInfo($contact->company, $contact->phone);
    }

    protected function toObject($resource) {
        return json_decode(json_encode($resource));
    }
}
