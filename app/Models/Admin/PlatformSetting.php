<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Model;

class PlatformSetting extends Model
{
    protected $fillable = ['require_verification'];

    protected $casts = ['require_verification' => 'boolean'];

    public static function current(): self
    {
        return static::firstOrCreate(['id' => 1], ['require_verification' => true]);
    }

    public static function requiresVerification(): bool
    {
        return static::current()->require_verification;
    }

    public static function canBook($user): bool
    {
        return $user && (!static::requiresVerification() || (int) $user->is_verified === 1);
    }
}