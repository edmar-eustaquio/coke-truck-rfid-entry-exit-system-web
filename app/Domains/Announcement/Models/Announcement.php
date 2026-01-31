<?php

namespace App\Domains\Announcement\Models;

use Illuminate\Database\Eloquent\Model;

class Announcement extends Model
{
    protected $fillable = [
        "location_name",
        "location_code",
        "message"
    ];
}
