<?php

namespace App\Http\Controllers;

use App\Domains\Antenna\Repositories\AntennaRepository;
use App\Domains\Reader\Repositories\ReaderRepository;
use App\Domains\ScanHistoryV2\Services\ScanHistoryService;
use App\Domains\Truck\Repositories\TruckRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ScanHistoryController extends Controller
{
    function __construct(private ScanHistoryService $historyService) {}

    function getStatusById($arduinoId)
    {
        // return response("0");
        if (Cache::get("saved:$arduinoId")) return response("2");
        if (Cache::get("read:$arduinoId")) return response("1");
        return response("0");
    }

    function storeFromReaderBySerial(
        $serial,
        Request $req,
        TruckRepository $truckRepo,
        ReaderRepository $readerRepo,
        AntennaRepository $antennaRepo
    ) {
        $validated = validator($req->post(), [
            '*.data.idHex' => 'required',
            '*.data.antenna' => 'required|integer',
        ])->validate();

        $this->historyService->storeFromReaderBySerial($serial, $validated, $truckRepo, $readerRepo, $antennaRepo);
    }

    function storeFromAndroidReader(Request $req, TruckRepository $truckRepo)
    {
        $validated = $req->validate([
            'rfids' => 'required|array',
            'location_code' => 'required',
            'location' => 'required',
            'station' => 'required',
            'station_no' => 'required',
            'entry_or_exit_site' => 'required',
        ]);

        return response(
            $this->historyService->storeFromAndroidReader($validated, $truckRepo)
        );
    }


    function index()
    {
        return inertia('History/Index', [
            'LOCATIONS' => config('locations')
        ]);
    }

    function all(Request $req)
    {
        return response($this->historyService->all($req));
    }

    public function export(Request $req)
    {
        return $this->historyService->export($req);
    }
}
