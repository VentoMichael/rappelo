<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StopImpersonationController extends Controller
{
    /**
     * Signs the admin back in after they used "Se connecter en tant que".
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $impersonatorId = $request->session()->pull('impersonator_id');
        $admin = is_int($impersonatorId) ? User::query()->find($impersonatorId) : null;

        abort_unless($admin?->is_admin === true, 403);

        AuditLog::record('company.impersonation_stopped', $request->user()?->company);

        Auth::login($admin);
        $request->session()->regenerate();

        return redirect('/admin/companies');
    }
}
