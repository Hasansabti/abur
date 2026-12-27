<?php

namespace App\Models\Client\Loyalty;

use Illuminate\Database\Eloquent\Model;

class LoyaltySetting extends Model
{
    protected $fillable = ['enabled', 'points_per_100', 'sar_per_point', 'max_redeem_percent'];

    protected $casts = [
        'enabled' => 'boolean',
        'points_per_100' => 'float',
        'sar_per_point' => 'float',
        'max_redeem_percent' => 'integer',
    ];

    public static function current(): self
    {
        // صف واحد فقط، والنظام متوقف حتى تفعّله الإدارة
        return static::first() ?? new static([
            'enabled' => false, 'points_per_100' => 1, 'sar_per_point' => 1, 'max_redeem_percent' => 50,
        ]);
    }
}