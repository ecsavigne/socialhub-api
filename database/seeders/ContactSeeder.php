<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Contact;
use Illuminate\Support\Facades\DB;

class ContactSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $this->command->info('Truncate Contacts Table...');
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('contacts')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        
        for($i=1; $i <= 10; $i++){

            if(is_null(Contact::find($i)))
            {
                Contact::create([
                    'id' => $i,
                    'company_id' => 1,
                    'name' =>  $i == 1? 'test' : 'name_'.$i,
                    'email' => 'authomatic_'.$i.'@gmail.com',
                    'phone' => $i == 1? '5521991796523' : '5521991796523_'.$i,
                    'status_id' => 1
                ]);
                $this->command->info('Created authomatic contact name_'.$i);
            }
        }
    }
}
