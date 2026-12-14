<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

class History extends Model
{
    use HasFactory;

    protected $fillable = [
        'family_id',
        'user_id',
        'actor_name',
        'action',
        'module',
        'reference_id',
        'description',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(User::class, 'family_id');
    }

    /**
     * Filter riwayat berdasarkan lingkup keluarga (Parent & seluruh Child).
     */
    public function scopeAccessibleBy(Builder $query, User $user): Builder
    {
        $familyId = $user->parent_id ?? $user->id;

        return $query->where('family_id', $familyId);
    }

    /**
     * Helper statis untuk mencatat log aktivitas dari controller mana pun.
     */
    public static function record(
        string $action,
        string $module,
        string $description,
        ?int $referenceId = null,
        ?User $actor = null
    ): ?self {
        $actor = $actor ?? Auth::user();

        if (! $actor) {
            return null;
        }

        return self::create([
            'family_id'    => $actor->family_id,
            'user_id'      => $actor->id,
            'actor_name'   => $actor->name,
            'action'       => strtolower($action),
            'module'       => $module,
            'reference_id' => $referenceId,
            'description'  => $description,
        ]);
    }
}
