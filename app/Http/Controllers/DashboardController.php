<?php

namespace App\Http\Controllers;

use App\Models\DailyLog;
use App\Models\User;
use App\Models\UserRhk;
use App\Services\OllamaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Show the daily E-Kinerja workspace.
     */
    public function index(Request $request): View
    {
        $authUser = $request->user();

        if ($authUser?->isAdmin() && ! $request->session()->has('impersonate_user_id')) {
            $asnUsers = User::query()
                ->where('role', 'user')
                ->withCount('userRhks')
                ->orderBy('name')
                ->get();

            return view('dashboard-admin', [
                'asnUsers' => $asnUsers,
                'models' => config('services.ollama.models', []),
            ]);
        }

        $activeUser = active_user();

        abort_unless($activeUser !== null, 403);

        $rhks = $activeUser->userRhks()
            ->orderByDesc('tahun')
            ->orderByDesc('is_active')
            ->orderByDesc('id')
            ->get();

        $selectedRhk = $rhks->firstWhere('id', (int) $request->query('rhk')) ?? $rhks->first();

        $templates = $selectedRhk
            ? $selectedRhk->activityTemplates()
                ->orderBy('used_count')
                ->orderBy('last_used_at')
                ->get()
            : collect();

        $logs = $activeUser->dailyLogs()
            ->with(['activityTemplate.userRhk', 'creator'])
            ->orderByDesc('tanggal_kegiatan')
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        $monthlyLogCount = (int) $activeUser->dailyLogs()
            ->whereBetween('tanggal_kegiatan', [
                now()->startOfMonth()->toDateString(),
                now()->endOfMonth()->toDateString(),
            ])
            ->sum('kuantitas');

        $models = config('services.ollama.models', []);

        return view('dashboard', compact(
            'activeUser',
            'rhks',
            'selectedRhk',
            'templates',
            'logs',
            'monthlyLogCount',
            'models',
        ));
    }

    /**
     * Generate 3 contextual activities from a free-text "Konteks Hari Ini".
     */
    public function quickGenerate(Request $request, OllamaService $ollama): JsonResponse
    {
        $activeUser = active_user();

        abort_unless($activeUser !== null, 403);

        $validated = $request->validate([
            'user_rhk_id' => ['required', 'integer'],
            'context' => ['required', 'string', 'max:1000'],
        ]);

        /** @var UserRhk $rhk */
        $rhk = $activeUser->userRhks()->findOrFail($validated['user_rhk_id']);
        $model = $activeUser->preferred_model ?: (string) config('services.ollama.default_model');

        $activities = $ollama->generateContextualActivities($rhk, $validated['context'], $model);

        if ($activities === []) {
            return response()->json([
                'message' => 'AI tidak dapat menghasilkan kegiatan saat ini. Periksa koneksi server Ollama lalu coba lagi.',
            ], 502);
        }

        return response()->json(['activities' => $activities]);
    }

    /**
     * Persist a daily log and refresh template usage statistics.
     */
    public function storeDailyLog(Request $request): RedirectResponse
    {
        $activeUser = active_user();

        abort_unless($activeUser !== null, 403);

        $validated = $request->validate([
            'user_rhk_id' => ['required', 'integer'],
            'activity_template_id' => ['nullable', 'integer'],
            'final_narasi' => ['required', 'string', 'max:2000'],
            'kuantitas' => ['nullable', 'integer', 'min:1', 'max:100'],
            'tanggal_kegiatan' => ['nullable', 'date'],
            'link_simadu' => ['nullable', 'string', 'max:2048'],
        ]);

        /** @var UserRhk $rhk */
        $rhk = $activeUser->userRhks()->findOrFail($validated['user_rhk_id']);

        $template = null;

        if (! empty($validated['activity_template_id'])) {
            $template = $rhk->activityTemplates()->find($validated['activity_template_id']);
        }

        DailyLog::create([
            'user_id' => $activeUser->id,
            'created_by' => (int) auth()->id(),
            'activity_template_id' => $template?->id,
            'tanggal_kegiatan' => $validated['tanggal_kegiatan'] ?? now()->toDateString(),
            'final_narasi' => $validated['final_narasi'],
            'kuantitas' => $validated['kuantitas'] ?? 1,
            'link_simadu' => filled($validated['link_simadu'] ?? null) ? $validated['link_simadu'] : null,
        ]);

        if ($template !== null) {
            $template->increment('used_count');
            $template->forceFill(['last_used_at' => now()])->save();
        }

        return redirect()
            ->route('dashboard', ['rhk' => $rhk->id])
            ->with('success', 'Log harian berhasil disimpan ke riwayat.');
    }

    /**
     * Switch the preferred Ollama model for the active workspace user.
     */
    public function switchModel(Request $request): RedirectResponse
    {
        $activeUser = active_user();

        abort_unless($activeUser !== null, 403);

        $validated = $request->validate([
            'preferred_model' => ['required', 'string', Rule::in(config('services.ollama.models', []))],
        ]);

        $activeUser->update(['preferred_model' => $validated['preferred_model']]);

        return back()->with('success', 'Model AI diubah ke '.$validated['preferred_model'].'.');
    }
}
