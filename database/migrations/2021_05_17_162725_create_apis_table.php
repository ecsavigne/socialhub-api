<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Repositories\Api\ApiRepository;

class CreateApisTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up(string $tableName = "apis")
    {
        if(!Schema::connection('socialhub.api')->hasTable($tableName)) {
            Schema::connection('socialhub.api')->create($tableName, function (Blueprint $table) use ($tableName) {
                $table->unsignedBigInteger('id')->autoIncrement();
                $table->unsignedBigInteger('contact_id')->nullable()->index();
                $table->integer('sended')->nullable()->default(0);
                $table->mediumText('message')->nullable();
                $table->string('data', 2000)->nullable();
                $table->string('message_id')->nullable();
                $table->unsignedBigInteger('status_id')->nullable()->index();
                $table->string('file_name')->nullable();
                $table->integer('file_type')->nullable();
                $table->unsignedBigInteger('integration_id')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->foreign('contact_id', "fk_$tableName"."_contacts")->references('id')->on('contacts')
                    ->onUpdate('CASCADE')->onDelete('CASCADE');
                $table->foreign('status_id', "fk_$tableName"."_status")->references('id')->on('status')
                    ->onUpdate('CASCADE')->onDelete('CASCADE');
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(string $tableName = "apis")
    {
        Schema::dropIfExists($tableName);
    }
}
