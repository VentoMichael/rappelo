<?php

namespace App\Http\Controllers;

use App\Http\Requests\CorrectEmailRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

/**
 * A new artisan mistyped their address when signing up: the confirmation link
 * would never arrive, so they correct it on the page that waits for it.
 */
class CorrectEmailController extends Controller
{
    public function __invoke(CorrectEmailRequest $request): RedirectResponse
    {
        $user = $request->user();
        $email = $request->validated('email');

        DB::transaction(function () use ($user, $email): void {
            // The company was created with the same mistyped address.
            if ($user->company?->email === $user->email) {
                $user->company->update(['email' => $email]);
            }

            $user->update(['email' => $email]);
        });

        $user->sendEmailVerificationNotification();

        return redirect()->route('verification.notice')->with('status', 'verification-link-sent');
    }
}
