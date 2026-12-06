<?php

namespace App\Support\Portal;

use App\Models\ClientPortalAccess;
use App\Models\Plan;
use App\Support\Billing\OrganizationAccessibility;
use App\Support\Billing\PlanLimitChecker;

/**
 * Single source of truth for "may this portal access be served right now?",
 * shared by the web middleware and the portal API.
 */
class PortalAccessGuard
{
    public const REVOKED = 'revoked';

    public const ONBOARDING_PENDING = 'onboarding_pending';

    public const ORGANIZATION_BLOCKED = 'organization_blocked';

    public const FEATURE_UNAVAILABLE = 'feature_unavailable';

    public function __construct(
        private OrganizationAccessibility $organizationAccessibility,
        private PlanLimitChecker $planLimitChecker,
    ) {}

    /**
     * Returns the reason the access must be refused, or null when it may proceed.
     */
    public function denialReason(ClientPortalAccess $access): ?string
    {
        if ($access->status !== ClientPortalAccess::STATUS_ACTIVE) {
            return self::REVOKED;
        }

        if (! $access->hasCompletedOnboarding()) {
            return self::ONBOARDING_PENDING;
        }

        $access->loadMissing(['organization.subscription']);

        if (! $this->organizationAccessibility->isAccessible($access->organization)) {
            return self::ORGANIZATION_BLOCKED;
        }

        if (Plan::query()->exists() && ! $this->planLimitChecker->hasFeature($access->organization, 'portal')) {
            return self::FEATURE_UNAVAILABLE;
        }

        return null;
    }

    public function message(ClientPortalAccess $access, string $reason): string
    {
        return match ($reason) {
            self::REVOKED => 'Seu acesso ao portal foi revogado.',
            self::ORGANIZATION_BLOCKED => $this->organizationAccessibility->blockMessage(
                $this->organizationAccessibility->blockReason($access->organization)
            ),
            self::FEATURE_UNAVAILABLE => 'O portal do cliente não está incluído no plano deste escritório.',
            default => 'Conclua o cadastro do seu acesso ao portal.',
        };
    }
}
