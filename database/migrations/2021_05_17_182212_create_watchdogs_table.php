<?php

use App\Repositories\Watchdog\WatchdogRepository;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateWatchdogsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up(string $tableName = "watchdog")
    {
        $connection = "socialhub.api.watchdog";
        if(!Schema::connection($connection)->hasTable($tableName)) {
            Schema::connection($connection)->create($tableName, function (Blueprint $table) {
                $table->id();
                $table->integer('origin')->nullable(); // 1:USER, 2: CHAT, 3: BLING, 4: CORREIOS, 5: TINY, 6: SHIPPING, 7: TRAY
                $table->boolean('success')->nullable(); // true, false
                $table->integer('source')->nullable();  // 0: OUTCOMMING, 1: INCOMMING, 2:NONE
                $table->integer('user_id')->nullable(); // 0: SYSTEM, any>0: user_id
                $table->string('class', 300)->nullable(); // Class name
                $table->string('function', 300)->nullable(); // Function name
                $table->mediumText('message')->nullable(); // personalized log message
                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down($tableName = "watchdog")
    {
        $connection = 'socialhub.api.watchdog';
        Schema::connection($connection)->dropIfExists($tableName);
    }
}
