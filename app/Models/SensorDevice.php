<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class SensorDevice extends Model
{
    protected $fillable = ['user_id', 'device_id', 'label', 'belonging_id', 'threshold_cm'];

    protected function casts(): array
    {
        return ['threshold_cm' => 'float'];
    }

    protected static function booted(): void
    {
        static::addGlobalScope('owned', function (Builder $query) {
            $query->where($query->getModel()->qualifyColumn('user_id'), Auth::id());
        });
    }

    public function belonging()
    {
        return $this->belongsTo(Belonging::class);
    }
}
