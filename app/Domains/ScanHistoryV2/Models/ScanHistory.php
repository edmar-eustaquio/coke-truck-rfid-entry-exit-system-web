<?php

namespace App\Domains\ScanHistoryV2\Models;

use App\Domains\Truck\Models\Truck;
use Illuminate\Database\Eloquent\Model;

class ScanHistory extends Model
{
    protected $fillable = [
        'truck_id',
        'date_scan',
        'time_scan',
        'location_code',
        'location',
        'station',
        'entry_error',
        'exit_error',
        'in_main_gate',
        'last_has_exit_error',
        'details'
    ];

    protected $casts = [
        'details' => 'array',
    ];

    public function truck()
    {
        return $this->belongsTo(Truck::class, 'truck_id');
    }
}
