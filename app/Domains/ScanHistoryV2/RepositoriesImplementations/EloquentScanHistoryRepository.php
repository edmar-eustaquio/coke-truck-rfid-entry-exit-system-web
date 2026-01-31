<?php

namespace App\Domains\ScanHistoryV2\RepositoriesImplementations;

use App\Domains\ScanHistoryV2\Models\ScanHistory;
use App\Domains\ScanHistoryV2\Repositories\ScanHistoryRepository;

class EloquentScanHistoryRepository implements ScanHistoryRepository
{

    public function __construct(private ScanHistory $model) {}

    private function buildSearchQuery($q, $req)
    {
        $user = auth()->user();
        if ($user->role != 'Admin')
            $q->where('location', $user->branch);

        $search = $req['search'];
        if ($req['search']) {
            $search = "%$search%";
            $q->whereHas('truck', function ($q) use ($search) {
                $q->where('vehicle_id', "LIKE", $search)
                    ->orWhere('plate_no', "LIKE", $search)
                    ->orWhere('location', "LIKE", $search);
            });
        }
        if ($req['date_from'])
            $q->where('date_scan', '>=', $req['date_from']);
        if ($req['date_until'])
            $q->where('date_scan', '<=', $req['date_until']);
        // if ($req['type'])
        //     $q->where('type', $req['type']);
        if ($req['location_code'])
            $q->where('location_code', $req['location_code']);

        if (!$req['station']) return;

        $q->whereRaw(
            "JSON_CONTAINS(details, JSON_OBJECT('station', ?), '$')",
            [$req['station']]
        );
    }

    public function all($req)
    {
        return $this->model
            ->with('truck:id,vehicle_id,plate_no')
            ->where(fn($q) => $this->buildSearchQuery($q, $req))
            ->orderByDesc('date_scan')
            ->orderByDesc('time_scan')
            // ->when(!empty($req['date']), function ($q) use ($req) {
            //     $q->orderByRaw("
            //         (
            //             SELECT MAX(
            //                 STR_TO_DATE(
            //                     CONCAT(j.date, ' ', j.time),
            //                     '%Y-%m-%d %h:%i:%s %p'
            //                 )
            //             )
            //             FROM JSON_TABLE(
            //                 scan_histories.details,
            //                 '$[*]' COLUMNS (
            //                     date DATE PATH '$.date',
            //                     time VARCHAR(11) PATH '$.time'
            //                 )
            //             ) j
            //             WHERE j.date = ?
            //         ) DESC
            //     ", [$req['date']]);
            // }, function ($q) {
            //     $q->orderByRaw("
            //         (
            //             SELECT MAX(
            //                 STR_TO_DATE(
            //                     CONCAT(j.date, ' ', j.time),
            //                     '%Y-%m-%d %h:%i:%s %p'
            //                 )
            //             )
            //             FROM JSON_TABLE(
            //                 scan_histories.details,
            //                 '$[*]' COLUMNS (
            //                     date DATE PATH '$.date',
            //                     time VARCHAR(11) PATH '$.time'
            //                 )
            //             ) j
            //         ) DESC
            //     ");
            // })
            ->paginate($req['page_size'] ?? 10);
    }

    public function allWithTruck($req)
    {
        $page_size = $req['page_size'] ?? 10;
        return $this->model
            ->with('truck')
            ->where(fn($q) => $this->buildSearchQuery($q, $req))
            ->offset($req['page'] ? ($req['page'] - 1) * $page_size : 0)
            ->limit($page_size)
            ->orderByDesc('date_scan')
            ->orderByDesc('time_scan')
            // ->when(!empty($req['date']), function ($q) use ($req) {
            //     $q->orderByRaw("
            //         (
            //             SELECT MAX(
            //                 STR_TO_DATE(
            //                     CONCAT(j.date, ' ', j.time),
            //                     '%Y-%m-%d %h:%i:%s %p'
            //                 )
            //             )
            //             FROM JSON_TABLE(
            //                 scan_histories.details,
            //                 '$[*]' COLUMNS (
            //                     date DATE PATH '$.date',
            //                     time VARCHAR(11) PATH '$.time'
            //                 )
            //             ) j
            //             WHERE j.date = ?
            //         ) DESC
            //     ", [$req['date']]);
            // }, function ($q) {
            //     $q->orderByRaw("
            //         (
            //             SELECT MAX(
            //                 STR_TO_DATE(
            //                     CONCAT(j.date, ' ', j.time),
            //                     '%Y-%m-%d %h:%i:%s %p'
            //                 )
            //             )
            //             FROM JSON_TABLE(
            //                 scan_histories.details,
            //                 '$[*]' COLUMNS (
            //                     date DATE PATH '$.date',
            //                     time VARCHAR(11) PATH '$.time'
            //                 )
            //             ) j
            //         ) DESC
            //     ");
            // })
            ->get();
    }

    private function getForDashboardQuery($q, $req)
    {
        if (!empty($req['date'])) {
            $q->whereRaw(
                "JSON_CONTAINS(details, JSON_OBJECT('date', ?), '$')",
                [$req['date']]
            );
        }
        if (!empty($req['location_codes'])) {
            $q->whereIn('location_code', $req['location_codes']);
        }

        if (empty($req['plate_no']) && empty($req['capacity'])) return;

        $q->whereHas('truck', function ($q) use ($req) {
            if (!empty($req['plate_no'])) {
                $q->where('plate_no', 'LIKE',  '%' . $req['plate_no'] . '%');
            }
            if (!empty($req['capacity'])) {
                $q->where('capacity', $req['capacity']);
            }
        });
    }

    public function getForDashboard($req)
    {
        $page_size = $req['page_size'] ?? 20;

        // if ($req['plate_no'])
        return $this->model
            ->with('truck')
            ->where(fn($q) => $this->getForDashboardQuery($q, $req))
            ->orderByDesc('date_scan')
            ->orderByDesc('time_scan')
            // ->when(!empty($req['date']), function ($q) use ($req) {
            //     $q->orderByRaw("
            //         (
            //             SELECT MAX(
            //                 STR_TO_DATE(
            //                     CONCAT(j.date, ' ', j.time),
            //                     '%Y-%m-%d %h:%i:%s %p'
            //                 )
            //             )
            //             FROM JSON_TABLE(
            //                 scan_histories.details,
            //                 '$[*]' COLUMNS (
            //                     date DATE PATH '$.date',
            //                     time VARCHAR(11) PATH '$.time'
            //                 )
            //             ) j
            //             WHERE j.date = ?
            //         ) DESC
            //     ", [$req['date']]);
            // }, function ($q) {
            //     $q->orderByRaw("
            //         (
            //             SELECT MAX(
            //                 STR_TO_DATE(
            //                     CONCAT(j.date, ' ', j.time),
            //                     '%Y-%m-%d %h:%i:%s %p'
            //                 )
            //             )
            //             FROM JSON_TABLE(
            //                 scan_histories.details,
            //                 '$[*]' COLUMNS (
            //                     date DATE PATH '$.date',
            //                     time VARCHAR(11) PATH '$.time'
            //                 )
            //             ) j
            //         ) DESC
            //     ");
            // })
            ->offset(($req['page'] ?? 0) * $page_size)
            ->limit($page_size)
            ->get();

        $baseQuery = $this->model
            ->select('*')
            ->selectRaw("
        ROW_NUMBER() OVER (
            PARTITION BY truck_id
            ORDER BY date_scan DESC, time_scan DESC
        ) as rn
    ")
            ->where(fn($q) => $this->getForDashboardQuery($q, $req));

        return $this->model
            ->fromSub($baseQuery, 't')
            ->with('truck')
            ->where('rn', 1)
            ->orderByDesc('date_scan')
            ->orderByDesc('time_scan')
            ->offset(($req['page'] ?? 0) * $page_size)
            ->limit($page_size)
            ->get();
    }
    public function getOnsiteTrucks($req)
    {
        $baseQuery = $this->model
            ->select([
                'scan_histories.truck_id',
                'scan_histories.station',
                'scan_histories.details',
                'scan_histories.date_scan',
                'scan_histories.time_scan',
            ])
            ->selectRaw("
        ROW_NUMBER() OVER (
            PARTITION BY truck_id
            ORDER BY date_scan DESC, time_scan DESC
        ) as rn
    ")
            ->where(fn($q) => $this->getForDashboardQuery($q, $req));

        return $this->model
            ->fromSub($baseQuery, 't')
            ->with('truck:id,provider')
            ->where('rn', 1)
            ->orderByDesc('date_scan')
            ->orderByDesc('time_scan')
            ->get();
        // return $this->model
        //     ->select([
        //         'scan_histories.truck_id',
        //         'scan_histories.station',
        //         'scan_histories.details',
        //     ])
        //     ->with('truck:id,provider')
        //     ->where(fn($q) => $this->getForDashboardQuery($q, $req))
        //     // ->groupBy('truck_id')
        //     ->orderByDesc('date_scan')
        //     ->orderByDesc('time_scan')
        //     ->get();
    }
    public function getForDashboardExport($req)
    {
        $page_size = $req['page_size'] ?? 20;

        // if ($req['plate_no'])
        return $this->model
            ->with('truck')
            ->where(fn($q) => $this->getForDashboardQuery($q, $req))
            ->orderByDesc('date_scan')
            ->orderByDesc('time_scan')
            // ->when(!empty($req['date']), function ($q) use ($req) {
            //     $q->orderByRaw("
            //         (
            //             SELECT MAX(
            //                 STR_TO_DATE(
            //                     CONCAT(j.date, ' ', j.time),
            //                     '%Y-%m-%d %h:%i:%s %p'
            //                 )
            //             )
            //             FROM JSON_TABLE(
            //                 scan_histories.details,
            //                 '$[*]' COLUMNS (
            //                     date DATE PATH '$.date',
            //                     time VARCHAR(11) PATH '$.time'
            //                 )
            //             ) j
            //             WHERE j.date = ?
            //         ) DESC
            //     ", [$req['date']]);
            // }, function ($q) {
            //     $q->orderByRaw("
            //         (
            //             SELECT MAX(
            //                 STR_TO_DATE(
            //                     CONCAT(j.date, ' ', j.time),
            //                     '%Y-%m-%d %h:%i:%s %p'
            //                 )
            //             )
            //             FROM JSON_TABLE(
            //                 scan_histories.details,
            //                 '$[*]' COLUMNS (
            //                     date DATE PATH '$.date',
            //                     time VARCHAR(11) PATH '$.time'
            //                 )
            //             ) j
            //         ) DESC
            //     ");
            // })
            ->offset(($req['page'] ?? 0) * $page_size)
            ->limit($page_size)
            ->get();

        $baseQuery = $this->model
            ->select('*')
            ->selectRaw("
        ROW_NUMBER() OVER (
            PARTITION BY truck_id
            ORDER BY date_scan DESC, time_scan DESC
        ) as rn
    ")
            ->where(fn($q) => $this->getForDashboardQuery($q, $req));

        return $this->model
            ->fromSub($baseQuery, 't')
            ->with('truck')
            ->where('rn', 1)
            ->orderByDesc('date_scan')
            ->orderByDesc('time_scan')
            ->offset(($req['page'] ?? 0) * $page_size)
            ->limit($page_size)
            ->get();

        // return $this->model
        //     ->with('truck')
        //     ->where(fn($q) => $this->getForDashboardQuery($q, $req))
        //     ->orderByDesc('date_scan')
        //     ->orderByDesc('time_scan')
        //     ->offset(($req['page'] ?? 0) * $page_size)
        //     ->limit($page_size)
        //     ->get();
    }
    function updateById($id, $station, $now, $details, $inMainGate, $hasExitError = false)
    {
        $data = [
            'station' => $station,
            'in_main_gate' => $inMainGate,
        ];
        if ($hasExitError)
            $data['exit_error'] = 'No exit record found';
        if ($details)
            $data['details'] = $details;
        // if ($now) {
        //     $data['out_date_scan'] = $now;
        //     $data['out_time_scan'] = $now;
        // }
        $this->model
            ->where('id', $id)
            ->update($data);
    }
    public function getForDashboardTotal($req)
    {
        // if ($req['plate_no'])
        return $this->model
            ->where(fn($q) => $this->getForDashboardQuery($q, $req))
            ->count();

        return $this->model
            ->where(fn($q) => $this->getForDashboardQuery($q, $req))
            ->distinct('truck_id')
            ->count('truck_id');
    }

    public function find($id)
    {
        return $this->model->findOrFail($id);
    }

    public function create(array $data)
    {
        $this->model->create($data);
    }

    public function insert(array $data)
    {
        $this->model->insert($data);
    }

    function updateOutById($id, $date, $time, $station, $currentIsEntry = false)
    {
        $data = [
            'out_date_scan' => $date,
            'out_time_scan' => $time,
            'current_station' => $station,
        ];
        if ($station === 'Exit') {
            $data['entry_or_exit_site'] = $currentIsEntry ? 'Full' : 'Exit';
        }
        $this->model
            ->where('id', $id)
            ->update($data);
    }
}
