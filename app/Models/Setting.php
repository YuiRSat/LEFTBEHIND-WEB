<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class Setting extends Model
{
    protected $fillable = ['user_id', 'key', 'value'];

    protected static function booted(): void
    {
        static::addGlobalScope('owned', function (Builder $query) {
            $query->where($query->getModel()->qualifyColumn('user_id'), Auth::id());
        });
    }
}
