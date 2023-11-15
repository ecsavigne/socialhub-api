<?php

use App\Models\MessagesTypeKKKKKK;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MessagesTypesTableSeederKKKKK extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run(){
        $this->command->info('Creating MessagesTypes:');
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('messages_types')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');        

        $this->createMessagesTypes();
    }

    public function createMessagesTypes(){
        MessagesTypeKKKKKK::create([
            'id' => 1,
            'name' => 'Text',
            'description' => 'Text message type',
        ]);
        $this->command->info('Text message type created');
        
        MessagesTypeKKKKKK::create([
            'id' => 2,
            'name' => 'Image',
            'description' => 'Image message type',
        ]);
        $this->command->info('Image message type created');

        MessagesTypeKKKKKK::create([
            'id' => 3,
            'name' => 'Audio',
            'description' => 'Audio message type',
        ]);
        $this->command->info('Audio message type created');
        
        MessagesTypeKKKKKK::create([
            'id' => 4,
            'name' => 'Video',
            'description' => 'Video message type',
        ]);
        $this->command->info('Video message type created');

        MessagesTypeKKKKKK::create([
            'id' => 5,
            'name' => 'Documents',
            'description' => 'Documents message type',
        ]);
        $this->command->info('Documents message type created');
        
        MessagesTypeKKKKKK::create([
            'id' => 6,
            'name' => 'Reminder',
            'description' => 'Message was remindered by attendant',//lembrete
        ]);
        $this->command->info('Reminder message type created');
        
        MessagesTypeKKKKKK::create([
            'id' => 7,
            'name' => 'Summary',
            'description' => 'Message was remindered by attendant',//lembrete
        ]);
        $this->command->info('Summary message type created');


    }


}
