<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class Category extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'type',
        'is_parent_only',
    ];
    protected $casts = [
        'is_parent_only' => 'boolean',
    ];
    public function scopeAccessibleBy(Builder $query, User $user): Builder
    {
        $familyUserIds = $user->family_id
            ? User::where('family_id', $user->family_id)->pluck('id')
            : collect([$user->id]);

        $query->whereIn('user_id', $familyUserIds);

        
        if ($user->role === 'child') {
            $query->where('is_parent_only', false);
        }

        return $query;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'category_id');
    }

    public function monthlyExpectations(): HasMany
    {
        return $this->hasMany(MonthlyExpectation::class, 'category_id');
    }
}
