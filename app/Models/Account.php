<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class Account extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'balance',
        'type',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'balance' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function scopeAccessibleBy(Builder $query, User $user): Builder
    {
        if ($user->role === 'parent') {
            $familyUserIds = $user->family_id
                ? User::where('family_id', $user->family_id)->pluck('id')
                : collect([$user->id]);

            return $query->whereIn('user_id', $familyUserIds);
        }

        // Child hanya bisa melihat dan memakai dompet miliknya sendiri
        return $query->where('user_id', $user->id);
    }
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'account_id');
    }

    public function monthlyExpectations(): HasMany
    {
        return $this->hasMany(MonthlyExpectation::class, 'account_id');
    }

    public function incomingTransfer(): HasMany
    {
        return $this->hasMany(Transaction::class, 'destination_account_id');
    }
}
