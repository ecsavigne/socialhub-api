<?php

namespace App\Services\Whatsapp;

use Illuminate\Support\Facades\Log;
use App\Http\Controllers\WhatsappServiceController;
use App\Services\Http\HttpServiceBusiness;
use App\Models\Company;
use Illuminate\Support\Str;

class Phone
{
    public static function preCheckIsWhatsapp(string &$phone_number): bool
    {
        $phone_number = preg_replace("/[^0-9]/", "", $phone_number);

        /* verifica que o numero obrigatoriamente tem que iniciar com 55 */
        if(! Str::startsWith($phone_number, '55'))
        {
            $phone_number = "55$phone_number";
        }

       /* verifica o numero que não atende ao tamanho mínimo ou máximo certamente é inválido */
       if(strlen($phone_number) < 12 || strlen($phone_number) > 13){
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
          return false;
       }

       return true;

    }
}
