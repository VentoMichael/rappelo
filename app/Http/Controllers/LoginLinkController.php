<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\LoginLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Sign-in without a password: the artisan receives a one-day link by e-mail.
 */
class LoginLinkController extends Controller
{
    public function create(): View
    {
        return view('pages::auth.login-link');
    }

    /**
     * Answers the same way whether the address is known or not, so the form
     * cannot be used to find out who uses Rappelo.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(['email' => ['required', 'email', 'max:190']]);

        User::query()
            ->where('email', Str::lower($validated['email']))
            ->where('is_admin', false)
            ->first()
            ?->notify(new LoginLink);

        return back()->with('status', __('Si un compte existe pour cette adresse, un lien de connexion vient d\'y être envoyé.'));
    }
}
