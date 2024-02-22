<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateContactsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::connection('pg.socialhub.api')->create('contacts', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->autoIncrement();
            
            $table->foreignId('company_id')->nullable()->index()->constrained()->onDelete('CASCADE')->onUpdate('CASCADE');
            $table->foreignId('status_id')->nullable()->index()->constrained()->onDelete('CASCADE')->onUpdate('CASCADE');
			
            $table->string('name', 100)->nullable();
			$table->string('email', 100)->nullable();
			$table->string('phone', 45);
            $table->integer('verified')->default(1);
            $table->integer('is_group')->default(0);
            
            
            $table->timestamps();
            $table->softDeletes();
            
            $table->unique(['company_id', 'phone']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::connection('pg.socialhub.api')->dropIfExists('contacts');
    }
}
