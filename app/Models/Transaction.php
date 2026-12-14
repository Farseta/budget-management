<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class Transaction extends Model
{
    protected $fillable = [
        'user_id',
        'account_id',
        'destination_account_id',
        'category_id',
        'amount',
        'description',
        'is_emergency',
        'transaction_date',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'is_emergency' => 'boolean',
            'transaction_date' => 'date',
        ];
    }

    public function scopeAccessibleBy(Builder $query, User $user): Builder
    {
        $userIdColumn = $query->qualifyColumn('user_id');

        if ($user->role === 'parent') {
            $familyUserIds = $user->family_id
                ? User::where('family_id', $user->family_id)->pluck('id')
                : collect([$user->id]);

            return $query->whereIn($userIdColumn, $familyUserIds);
        }

        // Jika child: hanya lihat transaksi miliknya sendiri atau yang masuk ke rekeningnya,
        // serta pastikan kategorinya bukan kategori khusus parent
        return $query->where(function (Builder $q) use ($user, $userIdColumn) {
            $q->where($userIdColumn, $user->id)
                ->orWhereHas('account', function (Builder $acc) use ($user) {
                    $acc->where('user_id', $user->id);
                });
        })
            ->whereHas('category', function (Builder $cat) {
                $cat->where('is_parent_only', false);
            });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    public function destinationAccount(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'destination_account_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }
}
