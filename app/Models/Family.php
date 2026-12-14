<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Family extends Model
{
    protected $fillable = [
        'family_name',
        'parent_invite_code',
        'child_invite_code',
    ];

    protected static function booted(): void
    {
        static::creating(function ($family) {
            $family->parent_invite_code = $family->generateUniqueInviteCode('PRT');
            $family->child_invite_code = $family->generateUniqueInviteCode('CHD');
        });
    }

    public static function generateUniqueInviteCode(string $prefix): string
    {
        do {
            $code = $prefix . '-' . Str::upper(Str::random(6));
        } while (self::where('parent_invite_code', $code)->exists() || self::where('child_invite_code', $code)->exists());

        return $code;
    }

    public function member(): HasMany
    {
        return $this->hasMany(User::class, 'family_id');
    }


}
