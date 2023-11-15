<?php

namespace Database\Seeders;

use App\Models\Status;
use Illuminate\Database\Seeder;

class StatusSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $this->CreateContactsStatus();
        $this->CreateApiStatus();
    }

    function CreateContactsStatus() {
        $this->command->info('Creating Users ContactsStatus:');
        Status::create([
            'name' => 'ACTIVE',
            'description' => 'Contacts Status ACTIVE',
            'statusable_type' => 'App\Models\Contact',
            'statusable_id' => '1'
        ]);
        $this->command->info('ContactsStatus ACTIVE');
        
        Status::create([
            'name' => 'UNASSIGNED',
            'description' => 'Contact not assigned to attendant yet',
            'statusable_type' => 'App\Models\Contact',
            'statusable_id' => '2'
        ]);
        $this->command->info('Contacts Status UNASSIGNED');
        Status::create([
            'name' => 'PRIORITY',
            'description' => 'Contact have high priority',
            'statusable_type' => 'App\Models\Contact',
            'statusable_id' => '3'
        ]);
        $this->command->info('Contacts Status PRIORITY');
        
        Status::create([
            'name' => 'FOLLOWUP',
            'description' => 'Contact need to be folowup by attendant',
            'statusable_type' => 'App\Models\Contact',
            'statusable_id' => '4'
        ]);
        $this->command->info('Contacts Status FOLLOWUP');
        Status::create([
            'name' => 'ARCHIVED',
            'description' => 'Conversation wit this contact was classed and is archived. The contact will be not appear in the contact list',
            'statusable_type' => 'App\Models\Contact',
            'statusable_id' => '5'
        ]);
        $this->command->info('Contacts Status ARCHIVED');

        Status::create([
            'name' => 'SILENCED',
            'description' => 'Contact without Notifications',
            'statusable_type' => 'App\Models\Contact',
            'statusable_id' => '6'
        ]);
        $this->command->info('Contacts Status SILENCED');
    }

    function CreateApiStatus() {
        $this->command->info('Creating Status Api:');
        Status::create([
            'name' => 'RECEIVED',
            'statusable_type' => 'App\Models\Api',
            'statusable_id' => '1',
            'description' => 'Api Status RECEIVED',
        ]);
        Status::create([
            'name' => 'SENDED',
            'statusable_type' => 'App\Models\Api',
            'statusable_id' => '2',
            'description' => 'Api Status SENDED',
        ]);
        Status::create([
            'name' => 'STOPPED',
            'statusable_type' => 'App\Models\Api',
            'statusable_id' => '3',
            'description' => 'Api Status STOPPED',
        ]);
        Status::create([
            'name' => 'FAIL',
            'statusable_type' => 'App\Models\Api',
            'statusable_id' => '4',
            'description' => 'Api Status FAIL',
        ]);
    }
}
