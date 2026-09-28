<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateStatusRequest;
use App\Http\Requests\UpdateStatusRequest;
use App\Repositories\StatusRepository;
use Illuminate\Http\Request;

class StatusController extends Controller
{
    /**
     * Valores de apis.status_id = status.statusable_id (convención front / morphOne en Api).
     */
    const API_RECEIVED   = 1;
    const API_SENDED     = 2;
    const API_STOPPED    = 3;
    const API_FAIL       = 4;
    const API_PROCESSING = 5;

    const CONTACT_TO_VERIFY     = 1; 
    const CONTACT_VALID         = 2; 
    const CONTACT_INVALID       = 3;

    const COMPANY_ACTIVE = 1;
    const COMPANY_DELETED = 2;
    const COMPANY_INACTIVE = 3;
    const COMPANY_PENDING = 4;
    const COMPANY_BEGINNER = 5;
    const COMPANY_VERIFY_ACCOUNT = 6;
    const COMPANY_PAUSED = 7;

    const CONTACT_ACTIVE = 1;
    const CONTACT_UNASSIGNED = 2;
    const CONTACT_PRIORITY = 3;
    const CONTACT_ARCHIVED = 4;
    const CONTACT_SILENCED = 5;

    /** @var  StatusRepository */
    private $statusRepository;

    public function __construct(StatusRepository $statusRepository)
    {
        $this->statusRepository = $statusRepository;
    }

    public function index(Request $request)
    {
        $User = auth()->guard('api')->user();
        $input = $request->all();
        // $statuses = $this->statusRepository->filterStatuses($input);
        // return response()->json($statuses);
        $resp = $this->statusRepository->filter($input, $User);
        return $resp->toJson();
    }

    public function store(CreateStatusRequest $request)
    {
        $input = $request->all();
        $resp = $this->statusRepository->create($input);
        return $resp->toJson();
    }

    public function update($id, UpdateStatusRequest $request)
    {
        $resp = $this->statusRepository->update($request->all(), $id);
        return $resp->toJson();
    }

    public function destroy($id)
    {
        $this->statusRepository->delete($id);
        return "true";
    }
}
