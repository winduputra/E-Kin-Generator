<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserRhk;
use App\Services\OllamaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserRhkController extends Controller
{
    /**
     * List RHKs owned by the active workspace user.
     */
    public function index(): View
    {
        $activeUser = $this->workspaceUser();

        $rhks = $activeUser->userRhks()
            ->withCount('activityTemplates')
            ->orderByDesc('tahun')
            ->orderByDesc('id')
            ->get();

        return view('user-rhks.index', compact('activeUser', 'rhks'));
    }

    /**
     * Show the form for creating a new RHK.
     */
    public function create(): View
    {
        $activeUser = $this->workspaceUser();

        $rhk = new UserRhk([
            'tahun' => (int) now()->year,
            'is_active' => true,
        ]);

        return view('user-rhks.create', compact('activeUser', 'rhk'));
    }

    /**
     * Persist a new RHK and ask Ollama to decompose it into activity templates.
     */
    public function store(Request $request, OllamaService $ollama): RedirectResponse
    {
        $activeUser = $this->workspaceUser();

        $validated = $this->validatePayload($request);

        /** @var UserRhk $rhk */
        $rhk = $activeUser->userRhks()->create($validated);

        $count = $this->generateTemplates($ollama, $rhk, $activeUser);

        if ($count === 0) {
            return redirect()
                ->route('user-rhks.index')
                ->with('warning', 'RHK berhasil disimpan, tetapi bank kegiatan gagal dibuat oleh AI. Silakan gunakan tombol "Generate Ulang Bank Kegiatan" nanti.');
        }

        return redirect()
            ->route('user-rhks.index')
            ->with('success', "RHK berhasil disimpan dan {$count} bank kegiatan berhasil dibuat.");
    }

    /**
     * Show the form for editing an RHK.
     */
    public function edit(UserRhk $userRhk): View
    {
        $this->ensureOwnership($userRhk);

        return view('user-rhks.edit', [
            'activeUser' => active_user(),
            'rhk' => $userRhk,
        ]);
    }

    /**
     * Update an RHK.
     */
    public function update(Request $request, UserRhk $userRhk): RedirectResponse
    {
        $this->ensureOwnership($userRhk);

        $userRhk->update($this->validatePayload($request));

        return redirect()
            ->route('user-rhks.index')
            ->with('success', 'RHK berhasil diperbarui.');
    }

    /**
     * Delete an RHK together with its activity templates.
     */
    public function destroy(UserRhk $userRhk): RedirectResponse
    {
        $this->ensureOwnership($userRhk);

        $userRhk->delete();

        return redirect()
            ->route('user-rhks.index')
            ->with('success', 'RHK berhasil dihapus.');
    }

    /**
     * Regenerate the activity template bank for an RHK.
     */
    public function regenerate(UserRhk $userRhk, OllamaService $ollama): RedirectResponse
    {
        $this->ensureOwnership($userRhk);

        $activeUser = active_user();
        $count = $this->generateTemplates($ollama, $userRhk, $activeUser);

        if ($count === 0) {
            return back()->with('warning', 'AI gagal membuat bank kegiatan. Periksa koneksi server Ollama lalu coba lagi.');
        }

        return back()->with('success', "{$count} bank kegiatan berhasil dibuat ulang.");
    }

    /**
     * Validate the RHK payload.
     *
     * @return array<string, mixed>
     */
    private function validatePayload(Request $request): array
    {
        $validated = $request->validate([
            'rhk_text' => ['required', 'string', 'max:2000'],
            'iki_text' => ['required', 'string', 'max:2000'],
            'rencana_aksi' => ['required', 'string', 'max:2000'],
            'tahun' => ['required', 'integer', 'min:2020', 'max:2100'],
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        return $validated;
    }

    /**
     * Resolve the active workspace user, blocking admins who are not assisting an ASN.
     */
    private function workspaceUser(): User
    {
        $activeUser = active_user();

        abort_unless($activeUser !== null, 403);

        abort_if(
            $activeUser->isAdmin() && ! session()->has('impersonate_user_id'),
            403,
            'Pilih akun ASN melalui menu Bantu Input ASN untuk mengelola RHK.',
        );

        return $activeUser;
    }

    /**
     * Ensure the RHK belongs to the active workspace user.
     */
    private function ensureOwnership(UserRhk $rhk): void
    {
        $activeUser = active_user();

        abort_unless($activeUser !== null && $rhk->user_id === $activeUser->id, 403);
    }

    /**
     * Generate templates and return how many were created (0 on failure).
     */
    private function generateTemplates(OllamaService $ollama, UserRhk $rhk, ?User $activeUser): int
    {
        if ($activeUser === null) {
            return 0;
        }

        $model = $activeUser->preferred_model ?: (string) config('services.ollama.default_model');

        try {
            return count($ollama->decomposeRhk($rhk, $model));
        } catch (\Throwable $exception) {
            report($exception);

            return 0;
        }
    }
}
