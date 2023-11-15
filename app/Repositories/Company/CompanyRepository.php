<?php

namespace App\Repositories\Company;

use App\Models\Company;
use App\Models\CompanyApi;
use App\Models\Contact;
use App\Models\User;
use CreateApisTable;
use CreateWatchdogsTable;
use Prettus\Repository\Eloquent\BaseRepository;

class CompanyRepository extends BaseRepository
{
    public function getCompanies($input)
    {
        $filter = ($input['filter']) ?? "";
        $with = (isset($input['with'])) ? json_decode($input['with']) : [];

        $id = ($input['id']) ?? null;

        $betweenCreated = isset($input['created']) ? json_decode($input['created']) : null;
        $betweenUpdated = isset($input['updated']) ? json_decode($input['updated']) : null;
        $dates = [
            'created' => [
                'begin' => $betweenCreated[0] ?? now()->startOfYear(),
                'end' => $betweenCreated[1] ?? now()->endOfYear(),
            ],
            'updated' => [
                'begin' => $betweenUpdated[0] ?? now()->startOfYear(),
                'end' => $betweenUpdated[1] ?? now()->endOfYear(),
            ]
        ];

        $companies = $this->with($with)
            ->where(function($query) use ($id) {
                if ($id) {
                    $query->where('id', $id);
                }})
            ->where(function($query) use ($filter){
                if ($filter) {
                    $query->orWhere('name', 'like', "%$filter%");
                }})
            ->where(function($query) use ($betweenCreated, $dates) {
                if ($betweenCreated) {
                    $query->whereBetween('created_at', [$dates['created']['begin'], $dates['created']['end']]);
                }})
            ->where(function($query) use ($betweenUpdated, $dates) {
                if ($betweenUpdated) {
                    $query->whereBetween('updated_at', [$dates['updated']['begin'], $dates['updated']['end']]);
                }})
            ->paginate(10);

        return $companies;
    }

    public function createApisTable(int $company_id)
    {
        try {
            $migrationsDir = __DIR__.'/../../../database/migrations/2021_05_17_162725_create_apis_table.php';
            require_once($migrationsDir);

            $table = new CreateApisTable();
            $table->up((string)$company_id);
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function createWatchdogTable(int $company_id)
    {
        try {
            $migrationsDir = __DIR__.'/../../../database/migrations/2021_05_17_182212_create_watchdogs_table.php';
            require_once($migrationsDir);

            $table = new CreateWatchdogsTable();
            $table->up((string)$company_id);
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function deleteFullCompany(int $companyId)
    {
        try {
            $chatsMigrationsDir = __DIR__.'/../../database/migrations/2021_05_17_162725_create_apis_table.php';
            require_once($chatsMigrationsDir);  
            $chatsTable = new CreateApisTable();
            $chatsTable->down((string)$companyId);

            CompanyApi::where('company_id', $companyId)->forceDelete();

            User::where('company_id', $companyId)->forceDelete();

            Contact::where('company_id', $companyId)->forceDelete();

            $this->whereId($companyId)->forceDelete();

            return true;
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function model()
    {
        return Company::class;
    }
}

