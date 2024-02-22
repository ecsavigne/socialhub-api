<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTemporaryTokensTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::connection('pg.socialhub.api')->create('temporary_tokens', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable()->index('fk_temporary_tokens_company');
            $table->string('api_token');
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('company_id', 'fk_temporary_tokens_company')->references('id')->on('companies')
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
        Schema::connection('pg.socialhub.api')->dropIfExists('temporary_tokens');
    }
}
