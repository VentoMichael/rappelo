<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Signs the artisan in from the link in their notification, without a password.
 * The route is protected by a temporary signed URL.
 */
class MagicLinkController extends Controller
{
    public function __invoke(Request $request, User $user, ?int $lead = null): RedirectResponse
    {
        Auth::login($user, remember: true);
        $request->session()->regenerate();

        if ($lead !== null && Lead::query()->whereKey($lead)->exists()) {
            return redirect()->route('app.leads.show', $lead);
        }

        return redirect()->route('app.leads');
    }
}
