<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Signs the artisan in from the link in their notification, without a password.
 * The route is protected by a temporary signed URL. Whoever reads the SMS or
 * the e-mail has the link, so it never replaces two-factor authentication and
 * never opens an admin account.
 */
class MagicLinkController extends Controller
{
    public function __invoke(Request $request, User $user, ?int $lead = null): RedirectResponse
    {
        if ($user->is_admin) {
            return redirect()->route('login')->with('status', __('Pour ce compte, connectez-vous avec votre mot de passe.'));
        }

        $destination = $lead !== null && Lead::query()->withoutGlobalScopes()->whereKey($lead)->where('company_id', $user->company_id)->exists()
            ? route('app.leads.show', $lead)
            : route('app.leads');

        if (! Auth::user()?->is($user) && $user->hasEnabledTwoFactorAuthentication()) {
            $request->session()->put(['login.id' => $user->id, 'login.remember' => true, 'url.intended' => $destination]);

            return redirect()->route('two-factor.login');
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->to($destination);
    }
}
