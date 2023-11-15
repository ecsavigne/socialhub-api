<?php

namespace Database\Seeders;

use App\Models\User;
use App\Repositories\UsersAttendantRepository;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UsersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run(){
        $this->command->info('Truncate Users Table...');
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('users')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $this->command->info('Creating Users:');

        $this->createAdmins();
        $this->createManagers();        
    }

    public function createAdmins(){
        User::create([
            'id' => 1,
            'company_id' => NULL,
            'name' => 'Admin',
            'email' => 'admin@socialhub.pro',
        ]);
        $this->command->info('Admin created');
    }

    public function createManagers(){
        User::create([
            'id' => 3,
            'company_id' => 1,
            'name' => 'Manager',
            'email' => 'manager@socialhub.pro',
        ]);
        $this->command->info('Manager 1 created');
    }
}