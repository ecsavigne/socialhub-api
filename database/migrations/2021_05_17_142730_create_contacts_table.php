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
        Schema::create('contacts', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->autoIncrement();
            $table->unsignedBigInteger('company_id')->nullable()->index();
			$table->string('name', 100)->nullable();
			$table->string('email', 100)->nullable();
			$table->string('phone', 45);
            $table->integer('verified')->default(1);
            $table->integer('is_group')->default(0);
			$table->unsignedBigInteger('status_id')->nullable()->default('2')->index();
            $table->unique(['company_id', 'phone']);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('company_id', 'fk_contacts_company')->references('id')->on('companies')
                ->onUpdate('CASCADE')->onDelete('CASCADE');
            $table->foreign('status_id', 'fk_contacts_status')->references('id')->on('status')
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
        Schema::dropIfExists('contacts');
    }
}
