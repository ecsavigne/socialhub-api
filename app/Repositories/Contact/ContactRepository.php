<?php

namespace App\Repositories\Contact;

use App\Models\Contact;
use Prettus\Repository\Eloquent\BaseRepository;

class ContactRepository extends BaseRepository
{
    public function getContacts($input)
    {
        $filter = ($input['filter']) ?? "";
        $company_id = ($input['company_id']) ?? null;

        $betweenCreated = isset($input['created']) ? json_decode($input['created']) : null;
        $betweenUpdated = isset($input['updated']) ? json_decode($input['updated']) : null;
        $dates = [
            'created' => [
                'begin' => $betweenCreated[0] ?? now()->startOfYear(),
                'end' => $betweenCreated[1] ?? now()->endOfYear()
            ],
            'updated' => [
                'begin' => $betweenUpdated[0] ?? now()->startOfYear(),
                'end' => $betweenUpdated[1] ?? now()->endOfYear()
            ]
        ];

        $companies = $this
            ->where(function($query) use ($company_id) {
                if ($company_id) {
                    $query->where('company_id', $company_id);
                }})
            ->where(function($query) use ($filter) {
                if ($filter) {
                    $query->where('name', 'like', "%$filter%");
                    $query->orWhere('email', 'like', "%$filter%");
                    $query->orWhere('phone', 'like', "%$filter%");
                }})
            ->where(function($query) use ($betweenCreated, $dates) {
                if ($betweenCreated) {
                    $query->whereBetween('created_at', [$dates['created']['begin'], $dates['created']['end']]);
                }})
            ->where(function($query) use ($betweenUpdated, $dates) {
                if ($betweenUpdated) {
                    $query->whereBetween('updated_at', [$dates['updated']['begin'], $dates['updated']['end']]);
                }})
            ->latest("created_at")
            ->paginate(20);

        return $companies;
    }

    public function model()
    {
        return Contact::class;
    }
}

