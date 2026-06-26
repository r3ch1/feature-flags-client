<?php

namespace R3ch1\FeatureFlags\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Estado persistido de uma feature flag desta app (fonte da verdade).
 */
class FeatureFlag extends Model
{
    protected $table = 'feature_flags';

    protected $fillable = [
        'key',
        'enabled',
        'enabled_by',
        'enabled_at',
    ];

    protected $casts = [
        'enabled'    => 'boolean',
        'enabled_at' => 'datetime',
    ];
}
