<?php

namespace App\Support;

use App\Models\Lead;
use App\Models\User;
use Illuminate\Support\Facades\URL;

/**
 * Passwordless links sent to artisans in their notifications.
 */
class MagicLink
{
    public static function forLead(Lead $lead): string
    {
        $user = $lead->company->users()->oldest('id')->first();

        if ($user === null) {
            return route('app.leads.show', $lead);
        }

        return self::forUser($user, $lead);
    }

    public static function forUser(User $user, ?Lead $lead = null): string
    {
        return URL::temporarySignedRoute(
            'magic-link',
            now()->addHours(config('rappelo.magic_link_hours')),
            array_filter(['user' => $user->id, 'lead' => $lead?->id]),
        );
    }
}
