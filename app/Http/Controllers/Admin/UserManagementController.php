<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    /**
     * List all ASN accounts.
     */
    public function index(): View
    {
        $users = User::query()
            ->withCount(['userRhks', 'dailyLogs'])
            ->orderBy('role')
            ->orderBy('name')
            ->paginate(20);

        return view('admin.users.index', [
            'users' => $users,
            'models' => config('services.ollama.models', []),
        ]);
    }

    /**
     * Create a new ASN account.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'string', 'email', 'max:255', 'unique:users,email'],
            'nip' => ['required', 'string', 'max:30', 'unique:users,nip'],
            'jabatan' => ['nullable', 'string', 'max:255'],
            'role' => ['nullable', Rule::in(['admin', 'user'])],
            'preferred_model' => ['nullable', Rule::in(config('services.ollama.models', []))],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'] ?? null,
            'nip' => $validated['nip'],
            'jabatan' => $validated['jabatan'] ?? null,
            'role' => $validated['role'] ?? 'user',
            'preferred_model' => $validated['preferred_model'] ?? (string) config('services.ollama.default_model'),
            'password' => $validated['password'],
            'email_verified_at' => now(),
        ]);

        $redirect = $request->input('redirect_to') === 'dashboard'
            ? route('dashboard')
            : route('admin.users.index');

        return redirect($redirect)
            ->with('success', 'Akun ASN berhasil ditambahkan.');
    }

    /**
     * Update an ASN account.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'nip' => ['required', 'string', 'max:30', Rule::unique('users', 'nip')->ignore($user->id)],
            'jabatan' => ['nullable', 'string', 'max:255'],
            'role' => ['required', Rule::in(['admin', 'user'])],
            'preferred_model' => ['required', Rule::in(config('services.ollama.models', []))],
        ]);

        $validated['email'] = $validated['email'] ?? null;

        if ($user->id === auth()->id() && $validated['role'] !== 'admin') {
            return back()->with('error', 'Anda tidak dapat menurunkan role akun sendiri.');
        }

        $user->update($validated);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Data akun berhasil diperbarui.');
    }

    /**
     * Update an ASN profile (name, NIP, jabatan, and optionally password).
     */
    public function updateProfile(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nip' => ['required', 'string', 'max:30', Rule::unique('users', 'nip')->ignore($user->id)],
            'jabatan' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        if (blank($validated['password'] ?? null)) {
            unset($validated['password']);
        }

        $user->update($validated);

        return back()->with('success', "Profil {$user->name} berhasil diperbarui.");
    }

    /**
     * Reset an ASN password without email verification.
     */
    public function updatePassword(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user->update(['password' => $validated['password']]);

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Password akun {$user->name} berhasil diubah.");
    }

    /**
     * Delete an ASN account.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }

        if ($user->role === 'admin' && User::where('role', 'admin')->count() <= 1) {
            return back()->with('error', 'Minimal harus ada satu akun admin.');
        }

        if ((int) $request->session()->get('impersonate_user_id') === $user->id) {
            $request->session()->forget('impersonate_user_id');
        }

        $user->delete();

        $redirect = $request->input('redirect_to') === 'dashboard'
            ? route('dashboard')
            : route('admin.users.index');

        return redirect($redirect)
            ->with('success', 'Akun berhasil dihapus.');
    }
}
