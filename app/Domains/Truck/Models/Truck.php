<?php

namespace App\Domains\Truck\Models;

use Illuminate\Database\Eloquent\Model;
use \App\Domains\ScanHistory\Models\History;
use App\Domains\ScanHistoryV2\Models\ScanHistory;

class Truck extends Model
{
    protected $fillable = [
        'rfid',
        'vehicle_id',
        'plate_no',
        'capacity',
        'agent',
        'location_code',
        'location',
        'provider',
    ];

    public function histories()
    {
        return $this->hasMany(History::class, 'truck_id');
    }

    public function entryHistory()
    {
        return $this->hasOne(History::class)
            ->where('entry_or_exit_site', 'Entry')
            ->orWhere('entry_or_exit_site', 'Full')
            ->latestOfMany();
    }

    public function latestHistory()
    {
        return $this->hasOne(History::class, 'truck_id')
            ->orderBy('date_scan', 'desc')
            ->orderBy('time_scan', 'desc')
            ->latestOfMany();
    }

    public function latestScanHistory()
    {
        return $this->hasOne(ScanHistory::class, 'truck_id')
            ->orderBy('date_scan', 'desc')
            ->orderBy('time_scan', 'desc')
            ->latestOfMany();
    }
}
