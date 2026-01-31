<?php

namespace App\Domains\Antenna\Models;

use Illuminate\Database\Eloquent\Model;

class Antenna extends Model
{
    public $timestamps = false;

    protected $fillable = [
        "reader_id",
        "port",
        "station",
        "station_no",
        'entry_or_exit_site',
        'last_scan_at',


        'required_last_antennas',
    ];

    protected $casts = [
        'required_last_antennas' => 'array',
    ];
}
