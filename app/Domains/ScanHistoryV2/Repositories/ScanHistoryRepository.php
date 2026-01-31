<?php

namespace App\Domains\ScanHistoryV2\Repositories;

interface ScanHistoryRepository
{
    function all($req);
    function allWithTruck($req);
    function getForDashboard($req);
    function getOnsiteTrucks($req);
    function getForDashboardExport($req);
    function getForDashboardTotal($req);
    function find($id);
    function create(array $data);
    function insert(array $data);
    function updateOutById($id, $date, $time, $station, $currentIsEntry = false);
    function updateById($id, $station, $now, $details, $inMainGate, $hasExitError = false);
}
