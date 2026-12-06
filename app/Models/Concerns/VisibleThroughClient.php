<?php

namespace App\Models\Concerns;

use App\Models\OrganizationMember;
use Illuminate\Database\Eloquent\Builder;

/**
 * For models that hang off a client (`client()` relation, `client_id` column):
 * keeps rows whose client the member may open.
 *
 *   Task::query()->visibleThroughClient($membership)
 *   DocumentRequest::query()->visibleThroughClient($membership, allowMissingClient: false)
 *
 * Admins and managers see everything; see Client::scopeAccessibleBy for the rule.
 */
trait VisibleThroughClient
{
    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeVisibleThroughClient(Builder $query, ?OrganizationMember $member, bool $allowMissingClient = true): Builder
    {
        if ($member?->isAdmin() || $member?->isManager()) {
            return $query;
        }

        return $query->where(function (Builder $scoped) use ($member, $allowMissingClient): void {
            if ($allowMissingClient) {
                $scoped->whereNull('client_id')
                    ->orWhereHas('client', fn (Builder $client) => $client->accessibleBy($member));

                return;
            }

            $scoped->whereHas('client', fn (Builder $client) => $client->accessibleBy($member));
        });
    }
}
