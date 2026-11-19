<?php

use App\Models\User;

if (! function_exists('active_user')) {
    /**
     * Resolve the user whose workspace is currently active.
     *
     * Admins may temporarily act on behalf of an ASN via the impersonation session key.
     */
    function active_user(): ?User
    {
        $request = request();

        if ($request && $request->attributes->has('active_user')) {
            $candidate = $request->attributes->get('active_user');

            if ($candidate instanceof User) {
                return $candidate;
            }
        }

        $authUser = auth()->user();

        if (! $authUser) {
            return null;
        }

        if ($authUser->isAdmin() && session()->has('impersonate_user_id')) {
            return User::find(session('impersonate_user_id')) ?? $authUser;
        }

        return $authUser;
    }
}
