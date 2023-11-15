<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateStatusRequest;
use App\Http\Requests\UpdateStatusRequest;
use App\Repositories\StatusRepository;
use App\Http\Controllers\AppBaseController;
use Illuminate\Http\Request;
use Laracasts\Flash\Flash;
use Prettus\Repository\Criteria\RequestCriteria;
use Response;

class StatusController extends Controller
{
    const API_RECEIVED = 1; 
    const API_SENDED   = 2; 
    const API_STOPPED  = 3; 
    const API_FAIL     = 4;
    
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

    public function __construct(StatusRepository $statusRepo)
    {
        $this->statusRepository = $statusRepo;
    }

    /**
     * Display a listing of the Status.
     *
     * @param Request $request
     * @return Response
     */
    public function index(Request $request)
    {
        $input = $request->all();
        $statuses = $this->statusRepository->filterStatuses($input);
        return response()->json($statuses);
    }

    /**
     * Show the form for creating a new Status.
     *
     * @return Response
     */
    public function create()
    {
        return view('statuses.create');
    }

    /**
     * Store a newly created Status in storage.
     *
     * @param CreateStatusRequest $request
     *
     * @return Response
     */
    public function store(CreateStatusRequest $request)
    {
        $input = $request->all();

        $status = $this->statusRepository->create($input);

        return redirect(route('statuses.index'));
    }

    /**
     * Display the specified Status.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function show($id)
    {
        $status = $this->statusRepository->findWithoutFail($id);

        return view('statuses.show')->with('status', $status);
    }

    /**
     * Show the form for editing the specified Status.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function edit($id)
    {
        $status = $this->statusRepository->findWithoutFail($id);

        return view('statuses.edit')->with('status', $status);
    }

    /**
     * Update the specified Status in storage.
     *
     * @param  int              $id
     * @param UpdateStatusRequest $request
     *
     * @return Response
     */
    public function update($id, UpdateStatusRequest $request)
    {
        $status = $this->statusRepository->findWithoutFail($id);

        $status = $this->statusRepository->update($id, $request->all());
    }

    /**
     * Remove the specified Status from storage.
     *
     * @param  int $id
     *
     * @return Response
     */
    public function destroy($id)
    {
        $status = $this->statusRepository->findWithoutFail($id);

    }
}
