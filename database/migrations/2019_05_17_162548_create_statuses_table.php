<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateStatusesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::connection('pg.socialhub.api')->create('statuses', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary();
            $table->string('name', 45)->nullable();
			$table->string('description', 300)->nullable();
            $table->morphs('statusable');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::connection('pg.socialhub.api')->dropIfExists('statuses');
    }
}
