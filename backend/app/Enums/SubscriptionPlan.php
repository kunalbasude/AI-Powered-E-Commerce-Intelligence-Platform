<?php

namespace App\Enums;

enum SubscriptionPlan: string
{
    case Free = 'free';
    case Starter = 'starter';
    case Professional = 'professional';
    case Enterprise = 'enterprise';

    public function label(): string
    {
        return match ($this) {
            self::Free => 'Free',
            self::Starter => 'Starter',
            self::Professional => 'Professional',
            self::Enterprise => 'Enterprise',
        };
    }

    public function monthlyPrice(): int
    {
        return match ($this) {
            self::Free => 0,
            self::Starter => 29,
            self::Professional => 99,
            self::Enterprise => 299,
        };
    }

    public function maxProducts(): int
    {
        return match ($this) {
            self::Free => 50,
            self::Starter => 500,
            self::Professional => 5000,
            self::Enterprise => -1,
        };
    }

    public function maxUsers(): int
    {
        return match ($this) {
            self::Free => 2,
            self::Starter => 5,
            self::Professional => 20,
            self::Enterprise => -1,
        };
    }

    public function maxAiRequests(): int
    {
        return match ($this) {
            self::Free => 100,
            self::Starter => 1000,
            self::Professional => 10000,
            self::Enterprise => -1,
        };
    }

    public function features(): array
    {
        return config("tenancy.subscription_plans.{$this->value}.features", []);
    }

    public function hasFeature(string $feature): bool
    {
        $features = $this->features();
        return in_array($feature, $features) || in_array('*', $features);
    }
}
