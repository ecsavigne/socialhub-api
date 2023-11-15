<?php

namespace Database\Seeders;

use App\Models\Contact;
use App\Models\Status;
use App\Models\Statuses;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        $this->call([
            CompanySeeder::class,
            CompanyApiSeeder::class,
            // RolesSeeder::class,
            // UsersSeeder::class,
            StatusSeeder::class,
            ContactSeeder::class,
            UsersSeeder::class
        ]);
    }
}
