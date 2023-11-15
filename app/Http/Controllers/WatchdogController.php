<?php

namespace App\Http\Controllers;

use App\Models\Watchdog;
use App\Repositories\Watchdog\WatchdogRepository;
use Illuminate\Http\Request;

class WatchdogController extends Controller
{
    private $watchdogRepository;

    public function __construct(WatchdogRepository $watchdogRepository)
    {
        $this->watchdogRepository = $watchdogRepository;
    }
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $input = $request->all();        
        $watchdogs = $this->watchdogRepository->filterWatchdog($input);
        return response()->json($watchdogs, 200);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Watchdog  $watchdog
     * @return \Illuminate\Http\Response
     */
    public function show(Watchdog $watchdog)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Watchdog  $watchdog
     * @return \Illuminate\Http\Response
     */
    public function edit(Watchdog $watchdog)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Watchdog  $watchdog
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Watchdog $watchdog)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Watchdog  $watchdog
     * @return \Illuminate\Http\Response
     */
    public function destroy(Watchdog $watchdog)
    {
        //
    }
}
