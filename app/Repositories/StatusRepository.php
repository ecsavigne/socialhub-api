<?php

namespace App\Repositories;

use App\Models\Status;
use App\Repositories\Base\Repository;
// use InfyOm\Generator\Common\BaseRepository;
use App\Repositories\BaseRepository;

/**
 * Class StatusRepository
 * @package App\Repositories
 * @version April 9, 2020, 6:33 pm -03
 *
 * @method Status findWithoutFail($id, $columns = ['*'])
 * @method Status find($id, $columns = ['*'])
 * @method Status first($columns = ['*'])
*/
class StatusRepository extends Repository
{
    /**
     * @var array
     */
    protected $fieldSearchable = [
        'name',
        'model',
        'description'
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

    public function filterStatuses($input)
    {
        return Status::where('statusable_type', $input['model'])->get();
    }

    /**
     * Configure the Model
     **/
    public function model()
    {
        return Status::class;
    }
}
