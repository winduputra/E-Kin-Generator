<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class ResolveActiveUser
{
    /**
     * Resolve the active workspace user (including admin impersonation) for the request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $authUser = $request->user();

        if ($authUser instanceof User) {
            $activeUser = $authUser;

            if ($authUser->isAdmin() && $request->session()->has('impersonate_user_id')) {
                $target = User::find($request->session()->get('impersonate_user_id'));

                if ($target && $target->id !== $authUser->id && $target->role === 'user') {
                    $activeUser = $target;
                } else {
                    $request->session()->forget('impersonate_user_id');
                }
            }

            $request->attributes->set('active_user', $activeUser);

            View::share('activeUser', $activeUser);

            if ($authUser->isAdmin()) {
                View::share(
                    'impersonatableUsers',
                    User::query()
                        ->where('role', 'user')
                        ->orderBy('name')
                        ->get(['id', 'name', 'jabatan', 'nip']),
                );
            }
        }

        return $next($request);
    }
}
