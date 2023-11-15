<?php

namespace App\Repositories;

use App\Models\Api;
use App\Models\Contact;
use App\Models\Status;
use App\Repositories\Base\Repository;
// use InfyOm\Generator\Common\BaseRepository;
use App\Repositories\BaseRepository;

/**
 * Class StatusRepository
 * @package App\Repositories
 * @version April 9, 2020, 6:33 pm -03
 *
 * @method Status findWithoutFail($id, $columns = ['*'])
 * @method Status find($id, $columns = ['*'])
 * @method Status first($columns = ['*'])
*/
class JoseTestRepository
{

    //(new JoseTestRepository(app()))->changeNumber();
    public function changeNumber()
    {   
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
}
