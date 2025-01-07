<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCompanyApisTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::connection('pg.socialhub.api')->create('company_apis', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->autoIncrement();
            $table->unsignedBigInteger('company_id')->index('fk_company_apis_company');
            $table->string('name', 500)->nullable();
            $table->string('whatsapp', 30)->unique()->nullable();
            $table->string('api_tunnel')->nullable();
            $table->string('api_token', 500)->nullable();
            $table->integer('api_contracted')->nullable()->default(0);
            $table->integer('chatbot_intercept_contact')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('company_id', 'fk_company_apis_company')->references('id')->on('companies')
                ->onUpdate('CASCADE')->onDelete('CASCADE');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::connection('pg.socialhub.api')->dropIfExists('company_apis');
    }
}
