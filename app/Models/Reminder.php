<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class Reminder extends Model
{
    protected $fillable = ['user_id', 'belonging_id', 'name', 'schedule', 'notify_household', 'enabled'];

    protected function casts(): array
    {
        return ['notify_household' => 'boolean', 'enabled' => 'boolean'];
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
