<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class AddApiProcessingStatus extends Migration
{
    public function up()
    {
        $exists = DB::connection('socialhub.api')
            ->table('status')
            ->where('statusable_type', 'App\Models\Api')
            ->where('name', 'PROCESSING')
            ->exists();

        if ($exists) {
            return;
        }

        DB::connection('socialhub.api')->table('status')->insert([
            'name' => 'PROCESSING',
            'description' => 'Api message claimed by queue, pending WhatsApp send',
            'statusable_type' => 'App\Models\Api',
            'statusable_id' => 5,
            'created_at' => now(),
            'updated_at' => now(),
            'deleted_at' => null,
        ]);
    }

    public function down()
    {
        DB::connection('socialhub.api')
            ->table('status')
            ->where('statusable_type', 'App\Models\Api')
            ->where('name', 'PROCESSING')
            ->delete();
    }
}
