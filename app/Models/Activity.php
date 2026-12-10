<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class Activity extends Model
{
    protected $fillable = ['user_id', 'message', 'detail'];

    protected static function booted(): void
    {
        static::addGlobalScope('owned', function (Builder $query) {
            $query->where($query->getModel()->qualifyColumn('user_id'), Auth::id());
        });
    }
}
