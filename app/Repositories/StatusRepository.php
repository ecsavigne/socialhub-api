<?php

namespace App\Repositories;

use App\Models\Status;
use App\Repositories\Base\Repository;
use Prettus\Repository\Eloquent\BaseRepository;

// use App\Models\Status;
// use App\Repositories\BaseRepository;
// use InfyOm\Generator\Common\BaseRepository;
// use App\Repositories\BaseRepository;

/**
 * Class StatusRepository
 * @package App\Repositories
 * @version April 9, 2020, 6:33 pm -03
 *
 * @method Status findWithoutFail($id, $columns = ['*'])
 * @method Status find($id, $columns = ['*'])
 * @method Status first($columns = ['*'])
*/
class StatusRepository extends BaseRepository
{
    /**
     * @var array
     */
    protected $fieldSearchable = [
        'name',
        'description',
        'statusable_type',
        'statusable_id'
    ];

    /**
     * Return searchable fields
     *
     * @return array
     */
    public function getFieldsSearchable()
    {
        return $this->fieldSearchable;
    }

    // public function filterStatuses($input)
    // {
    //     return Status::where('statusable_type', $input['model'])->get();
    // }

    public function filter($input, $userLogged) {
        $filter = $input['filter'] ?? "";
        $with = (isset($input['with'])) ? json_decode($input['with']) : [];

        $orderBy = $input['orderBy'] ?? 'id';
        $orderMode = $input['orderMode'] ?? 'ASC';
        $perPage = $input['perPage'] ?? 100;

        $id = $input['id'] ?? 0;
        $statusable_type = $input['statusable_type'] ?? 0;

        $deleted_at = isset($input['deleted']) ? json_decode($input['deleted']) : 0;
        $created_at = isset($input['created']) ? json_decode($input['created']) : 0;
        $updated_at = isset($input['updated']) ? json_decode($input['updated']) : 0;

        $Records = $this->model()
            ::with($with)
            ->where(function($query) use ($filter){
                if ($filter) {
                    $query
                        ->where('name', 'LIKE', '%'. $filter.'%')
                        ->orWhere('description', 'LIKE', '%'. $filter.'%');
                }})
            ->where(function($query) use ($statusable_type){
                if ($statusable_type) {
                    $query->where('statusable_type', $statusable_type);
                }})
            ->where(function($query) use ($deleted_at){
            if ($deleted_at) {
                $query->whereBetween('deleted_at', $deleted_at);
            }})
            ->where(function($query) use ($created_at){
            if ($created_at) {
                $query->whereBetween('created_at', $created_at);
            }})
            ->where(function($query) use ($updated_at){
            if ($updated_at) {
                $query->whereBetween('updated_at', $updated_at);
            }})
            ->orderBy($orderBy, $orderMode)
            ->simplePaginate($perPage);
        return $Records;
    }

    /**
     * Configure the Model
     **/
    public function model()
    {
        return Status::class;
    }
}
