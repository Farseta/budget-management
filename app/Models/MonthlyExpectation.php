<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class MonthlyExpectation extends Model
{
    protected $fillable = [
        'user_id',
        'category_id',
        'account_id',
        'target_amount',
        'rule_type',
        'period_month',
    ];

    protected function casts(): array
    {
        return [
            'target_amount' => 'decimal:2',
        ];
    }
    public function scopeAccessibleBy(Builder $query, User $user): Builder
    {
        $familyUserIds = $user->family_id
            ? User::where('family_id', $user->family_id)->pluck('id')
            : collect([$user->id]);

        $query->whereIn('user_id', $familyUserIds);

        // Jika akun adalah child, sembunyikan anggaran yang memakai kategori khusus parent
        if ($user->role === 'child') {
            $query->whereHas('category', function (Builder $cat) {
                $cat->where('is_parent_only', false);
            });
        }

        return $query;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id');
    }
}
