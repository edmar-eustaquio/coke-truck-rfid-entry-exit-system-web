<?php

namespace App\Http\Controllers;

use App\Domains\Announcement\Repositories\AnnouncementRepository;
use App\Domains\Dashboard\Services\DashboardService;
use App\Domains\ScanHistory\Repositories\HistoryRepository;
use App\Domains\ScanHistory\Services\HistoryService;
use App\Domains\Truck\Services\TruckService;
use Illuminate\Http\Request;

class DashboardController
{

    function index()
    {
        return inertia('Dashboard', [
            'LOCATIONS' => config('locations'),
            'REFRESH_SECONDS_DURATION' => env('DASHBOARD_REFRESH_SECONDS_DURATION'),
            'LOGISTICS_UNITS' => config('logisticsUnitWithClusters')
        ]);
    }

    function get(
        Request $request,
        TruckService $truckService,
        DashboardService $dashboardService,
        HistoryService $historyService,
        HistoryRepository $historyRepository,
        AnnouncementRepository $announcementRepository
    ) {
        [$total, $trucks_total] = $truckService->getPerProviderTotal();
        [$onsite_total, $per_provider, $per_station] = $historyService->getOnsitePerProviderAndPerStationTotal($request);
        [$total_data, $data] = $dashboardService->get($request, $historyRepository);

        $announcement = null;
        if ($request['location_codes'] && count($request['location_codes']) == 1)
            $announcement = $announcementRepository->findByLocationCode($request['location_codes'])?->message;

        return response([
            "data" => $data,
            'total_data' => $total_data,
            "trucks_total" => $trucks_total,
            "trucks_overall_total" => $total,
            "onsite_trucks_total" => $per_provider,
            "onsite_trucks_overall_total" => $onsite_total,
            "onsite_per_station" => $per_station,
            'announcement' => $announcement
        ]);
    }

    function export(Request $request, DashboardService $dashboardService, HistoryRepository $historyRepository)
    {
        return $dashboardService->export($request, $historyRepository);
    }
}
