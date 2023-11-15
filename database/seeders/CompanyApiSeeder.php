<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\CompanyApi;
use App\Models\Company;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CompanyApiSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $this->command->info('Truncate Company Apis Table...');
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('company_apis')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

       $Company = Company::find(1);

        $Company->companyApis()->create([
            'name' => 'teste', 
            'api_token' => Str::random(30),
            'api_contracted' => true,
            'whatsapp' => '5521990685109',
            'api_tunnel' => 'https://servicex31.socialhub.pro/S4h_EPRZm-b46kyoUbUJ/'
        ]);
    }
}
