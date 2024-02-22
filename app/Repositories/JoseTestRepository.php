<?php

namespace App\Repositories;

use App\Jobs\CopyRowJob;
use App\Models\Api;
use App\Models\Contact;
use App\Repositories\Company\CompanyRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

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
}
