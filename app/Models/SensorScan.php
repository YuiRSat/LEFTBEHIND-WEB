<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SensorScan extends Model
{
    protected $table = 'local_sensor_scans';

    protected $fillable = [
        'user_id',
        'device_id',
        'distance_cm',
        'threshold_cm',
        'present',
        'source',
        'remote_id',
        'scanned_at',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'distance_cm' => 'float',
            'threshold_cm' => 'float',
            'present' => 'boolean',
            'scanned_at' => 'datetime',
            'processed_at' => 'datetime',
        ];
    }
}
