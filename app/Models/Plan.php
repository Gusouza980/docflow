<?php

namespace App\Models;

use Database\Factories\PlanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    /** @use HasFactory<PlanFactory> */
    use HasFactory;

    public const BILLING_INTERVAL_MONTH = 'month';

    public const BILLING_INTERVAL_YEAR = 'year';

    public const LIMIT_UNLIMITED = -1;

    /**
     * Whether plan features and limits are enforced.
     *
     * Local and test environments may run without any plan seeded (everything is open).
     * Production never does: an empty catalogue there means every paid feature is closed
     * until plans exist, instead of silently opening everything.
     */
    public static function enforced(): bool
    {
        return app()->environment('production') || static::query()->exists();
    }

    protected $fillable = [
        'slug',
        'name',
        'description',
        'price_cents',
        'billing_interval',
        'trial_days',
        'limits',
        'features',
        'is_public',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'limits' => 'array',
            'features' => 'array',
            'is_public' => 'boolean',
            'is_active' => 'boolean',
            'price_cents' => 'integer',
            'trial_days' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function organizations(): HasMany
    {
        return $this->hasMany(Organization::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function limit(string $key, mixed $default = null): mixed
    {
        return $this->limits[$key] ?? $default;
    }

    public function hasFeature(string $key): bool
    {
        return (bool) ($this->features[$key] ?? false);
    }
}
