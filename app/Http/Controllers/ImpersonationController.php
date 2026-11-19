<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ImpersonationController extends Controller
{
    /**
     * Start assisting an ASN account.
     */
    public function start(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === 'user', 403);

        $request->session()->put('impersonate_user_id', $user->id);

        return redirect()
            ->route('dashboard')
            ->with('success', "Mode Bantu Input ASN aktif untuk {$user->name}.");
    }

    /**
     * Stop assisting and return to the admin account.
     */
    public function stop(Request $request): RedirectResponse
    {
        $request->session()->forget('impersonate_user_id');

        return redirect()
            ->route('dashboard')
            ->with('success', 'Kembali ke akun Admin.');
    }
}
