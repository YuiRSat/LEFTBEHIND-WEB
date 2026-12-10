<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class HouseholdMember extends Model
{
    protected $fillable = ['user_id', 'name', 'relationship', 'email', 'status', 'box_access'];

    protected function casts(): array
    {
        return ['box_access' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::addGlobalScope('owned', function (Builder $query) {
            $query->where($query->getModel()->qualifyColumn('user_id'), Auth::id());
        });
    }
}
