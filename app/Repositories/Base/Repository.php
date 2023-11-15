<?php

namespace App\Repositories\Base;

use Illuminate\Database\Eloquent\Model;
use App\Traits\AsUser;


abstract class Repository{


    use AsUser;

    protected Model $model;
    protected Array $with = [];

    public function __construct(Model $model)
    {
        $this->model = $model;
    }



    public function model(){
        return $this->model;
    }


    public function find($id)
    {
       return $this->model->with($this->with)->find($id);
    }


    public function where(array $params)
    {
       return $this->model->where($params);
    }


    public function get(Array $columns = ['*'])
    {
       return $this->model->with($this->with)->get($columns);
    }


    public function paginate(int $perPage = null, Array $columns = ['*'], string $pageName = 'page', int $page = null)
    {
       $perPage = $perPage ?? $this->model->getPerPage();
       return $this->model->with($this->with)->paginate($perPage, $columns, $pageName, $page);
    }


    public function with($with = [])
    {
        $this->with = $with;
        return $this;
    }


    public function create(Array $params = [])
    {
       return $this->model->create($params);
    }


    public function update($id, Array $params)
    {
        $Obj = $this->model->find($id);
        if(isset($Obj))
        {
           $Obj->fill($params);
           $Obj->save();
        }
       return $Obj;
    }


    public function updateModel(Model $model, Array $params)
    {
        $model->fill($params);
        $model->save();
        return $model;
    }


    public function delete($id)
    {
       $Obj = $this->model->find($id);
       if(isset($Obj))
       {
          $Obj->delete();
       }
    }


    public function forceDelete($id)
    {
       $Obj = $this->model->find($id);

       if(isset($Obj))
       {
         if(method_exists($Obj, 'forceDelete'))
         {
            $Obj->forceDelete();
         }else{
            $Obj->delete();
          }
       }
    }




}
