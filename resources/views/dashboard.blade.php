<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Workspace E-Kinerja
                </h2>
                <p class="mt-0.5 text-sm text-gray-500">
                    {{ $activeUser->name }}
                    <span class="text-gray-300">&middot;</span>
                    {{ $activeUser->jabatan ?? 'ASN' }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1 rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3.104v5.714a2.25 2.25 0 01-.659 1.591L5 14.5M9.75 3.104c-.251.023-.501.05-.75.082m.75-.082a24.301 24.301 0 014.5 0m0 0v5.714c0 .597.237 1.17.659 1.591L19.8 15.3M14.25 3.104c.251.023.501.05.75.082M4.5 19.5l1.5-3h12l1.5 3M4.5 19.5h15" />
                    </svg>
                    {{ $activeUser->preferred_model }}
                </span>
                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                    {{ $monthlyLogCount }} output bulan ini
                </span>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if ($rhks->isEmpty())
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-10 text-center">
                        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-indigo-50 text-indigo-600">
                            <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25" />
                            </svg>
                        </div>
                        <h3 class="mt-4 text-lg font-semibold text-gray-900">Belum ada RHK aktif</h3>
                        <p class="mt-1 text-sm text-gray-500">
                            Tambahkan RHK beserta IKI dan Rencana Aksi. AI akan otomatis membuatkan bank kegiatan harian.
                        </p>
                        @if (auth()->user()->isAdmin() && ! session()->has('impersonate_user_id'))
                            <p class="mt-2 text-xs text-amber-600">
                                Administrator: gunakan menu <strong>Bantu Input ASN</strong> di navbar untuk mengelola akun ASN.
                            </p>
                        @endif
                        <a href="{{ route('user-rhks.create') }}"
                           class="mt-5 inline-flex items-center gap-1.5 rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700">
                            + Tambah RHK
                        </a>
                    </div>
                </div>
            @else
                <!-- RHK Selector -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-5">
                        <form method="GET" action="{{ route('dashboard') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                            <div class="flex-1">
                                <label for="rhk-select" class="block text-xs font-semibold uppercase tracking-wide text-gray-500">
                                    RHK Aktif
                                </label>
                                <select id="rhk-select" name="rhk" onchange="this.form.submit()"
                                        class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    @foreach ($rhks as $rhk)
                                        <option value="{{ $rhk->id }}" @selected($selectedRhk?->id === $rhk->id)>
                                            {{ $rhk->tahun }} &mdash; {{ \Illuminate\Support\Str::limit($rhk->rhk_text, 110) }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <a href="{{ route('user-rhks.index') }}"
                               class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50">
                                Kelola RHK
                            </a>
                        </form>

                        @if ($selectedRhk)
                            <div class="mt-4 grid gap-3 border-t border-gray-100 pt-4 sm:grid-cols-2">
                                <div>
                                    <p class="text-[11px] font-semibold uppercase tracking-wide text-gray-400">IKI</p>
                                    <p class="mt-1 text-sm text-gray-700">{{ $selectedRhk->iki_text }}</p>
                                </div>
                                <div>
                                    <p class="text-[11px] font-semibold uppercase tracking-wide text-gray-400">Rencana Aksi</p>
                                    <p class="mt-1 text-sm text-gray-700">{{ $selectedRhk->rencana_aksi }}</p>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                @if ($selectedRhk)
                    <!-- Context Generator -->
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-5"
                             x-data="contextGenerator({
                                rhkId: {{ $selectedRhk->id }},
                                endpoint: @js(route('dashboard.quick-generate')),
                                csrf: @js(csrf_token()),
                             })">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <h3 class="text-base font-semibold text-gray-900">Generate Kegiatan dengan AI</h3>
                                    <p class="mt-0.5 text-sm text-gray-500">
                                        Jelaskan konteks pekerjaan hari ini, AI akan menyusun variasi narasi kegiatan yang siap dipakai.
                                    </p>
                                </div>
                                <span class="hidden shrink-0 rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-medium text-slate-600 sm:inline">
                                    {{ $activeUser->preferred_model }}
                                </span>
                            </div>

                            <div class="mt-4">
                                <label for="context-input" class="block text-xs font-semibold uppercase tracking-wide text-gray-500">
                                    Konteks Kegiatan Hari Ini (Opsional)
                                </label>
                                <textarea id="context-input" rows="3" x-model="context"
                                          placeholder="Contoh: memeriksa kelengkapan dokumen penawaran 3 paket pengadaan, koordinasi dengan PPK, dan menyusun berita acara."
                                          class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                                <p class="mt-1 text-xs text-gray-400">Kosongkan jika hanya ingin variasi dari bank kegiatan.</p>
                            </div>

                            <div class="mt-3 flex flex-wrap items-center gap-3">
                                <button type="button" @click="generate()" :disabled="loading"
                                        class="inline-flex items-center gap-2 rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-60">
                                    <svg x-show="! loading" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.259 8.715L18 9.75l-.259-1.035a3.375 3.375 0 00-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 002.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 002.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 00-2.456 2.456z" />
                                    </svg>
                                    <svg x-show="loading" x-cloak class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                    </svg>
                                    <span x-text="loading ? 'Menyusun kegiatan...' : 'Generate AI'"></span>
                                </button>
                                <p x-show="loading" x-cloak class="text-xs text-gray-500">Proses dapat memakan waktu hingga 2 menit.</p>
                            </div>

                            <p x-show="error" x-cloak x-text="error" class="mt-3 rounded-md bg-red-50 px-3 py-2 text-sm text-red-700"></p>

                            <div x-show="activities.length > 0" x-cloak class="mt-5 space-y-3">
                                <p class="text-xs font-semibold uppercase tracking-wide text-gray-400">
                                    Rekomendasi AI <span x-text="'(' + activities.length + ')'"></span>
                                </p>

                                <template x-for="(activity, index) in activities" :key="index">
                                    <div class="rounded-lg border border-indigo-100 bg-indigo-50/40 p-4">
                                        <div class="flex items-start justify-between gap-3">
                                            <p class="text-sm font-medium text-gray-800" x-text="activity.judul_kegiatan"></p>
                                            <span class="shrink-0 rounded-full bg-white px-2 py-0.5 text-[11px] font-medium text-indigo-600"
                                                  x-text="activity.satuan_output"></span>
                                        </div>

                                        <div class="mt-3 flex flex-wrap items-center gap-2">
                                            <div x-data="copyText(activity.judul_kegiatan)">
                                                <button type="button" @click="copy()"
                                                        class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-xs font-semibold shadow-sm transition"
                                                        :class="copied ? 'bg-emerald-600 text-white' : 'bg-slate-900 text-white hover:bg-slate-800'">
                                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 7.5V6.108c0-1.135.845-2.098 1.976-2.192.373-.03.748-.057 1.123-.08M15.75 18H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08M15.75 18.75v-1.875a3.375 3.375 0 00-3.375-3.375h-1.5a1.125 1.125 0 01-1.125-1.125v-1.5A3.375 3.375 0 006.375 7.5H5.25m11.9-3.664A2.251 2.251 0 0015 2.25h-1.5a2.251 2.251 0 00-2.15 1.586m5.8 0c.065.21.1.433.1.664v.75h-6V4.5c0-.231.035-.454.1-.664M6.75 7.5H4.875c-.621 0-1.125.504-1.125 1.125v12c0 .621.504 1.125 1.125 1.125h8.25c.621 0 1.125-.504 1.125-1.125V8.625c0-.621-.504-1.125-1.125-1.125H6.75z" />
                                                    </svg>
                                                    <span x-text="copied ? 'Tersalin!' : 'Salin'"></span>
                                                </button>
                                            </div>
                                        </div>

                                        <form method="POST" action="{{ route('daily-logs.store') }}" class="mt-3 flex flex-col gap-2 border-t border-indigo-100 pt-3 sm:flex-row sm:items-center">
                                            @csrf
                                            <input type="hidden" name="user_rhk_id" value="{{ $selectedRhk->id }}">
                                            <input type="hidden" name="final_narasi" :value="activity.judul_kegiatan">
                                            <input type="hidden" name="kuantitas" value="1">
                                            <input type="hidden" name="tanggal_kegiatan" value="{{ now()->toDateString() }}">
                                            <input type="text" name="link_simadu" placeholder="Link Bukti SiMADU (opsional)"
                                                   class="block w-full flex-1 rounded-md border-gray-300 text-xs shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                            <button type="submit" class="shrink-0 rounded-md bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-emerald-700">
                                                Simpan ke Riwayat
                                            </button>
                                        </form>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    <!-- Bank Kegiatan / Templates -->
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-5">
                            <div class="flex items-center justify-between gap-3">
                                <div>
                                    <h3 class="text-base font-semibold text-gray-900">Bank Kegiatan Harian</h3>
                                    <p class="mt-0.5 text-sm text-gray-500">Rekomendasi dari RHK terpilih, diurutkan berdasarkan yang paling jarang dipakai.</p>
                                </div>
                                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-medium text-slate-600">
                                    {{ $templates->count() }} kegiatan
                                </span>
                            </div>

                            <div class="mt-4 grid gap-3 md:grid-cols-2">
                                @forelse ($templates as $template)
                                    <div class="flex flex-col rounded-lg border border-gray-200 p-4" x-data="copyText(@js($template->judul_kegiatan))">
                                        <div class="flex items-start justify-between gap-3">
                                            <p class="text-sm font-medium text-gray-800">{{ $template->judul_kegiatan }}</p>
                                            <span class="shrink-0 rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">
                                                {{ $template->satuan_output }}
                                            </span>
                                        </div>

                                        <p class="mt-2 text-[11px] text-gray-400">
                                            Dipakai {{ $template->used_count }}x
                                            <span class="text-gray-300">&middot;</span>
                                            terakhir {{ $template->last_used_at?->diffForHumans() ?? 'belum pernah' }}
                                        </p>

                                        <div class="mt-3">
                                            <button type="button" @click="copy()"
                                                    class="inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-xs font-semibold shadow-sm transition"
                                                    :class="copied ? 'bg-emerald-600 text-white' : 'bg-slate-900 text-white hover:bg-slate-800'">
                                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 7.5V6.108c0-1.135.845-2.098 1.976-2.192.373-.03.748-.057 1.123-.08M15.75 18H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08M15.75 18.75v-1.875a3.375 3.375 0 00-3.375-3.375h-1.5a1.125 1.125 0 01-1.125-1.125v-1.5A3.375 3.375 0 006.375 7.5H5.25m11.9-3.664A2.251 2.251 0 0015 2.25h-1.5a2.251 2.251 0 00-2.15 1.586m5.8 0c.065.21.1.433.1.664v.75h-6V4.5c0-.231.035-.454.1-.664M6.75 7.5H4.875c-.621 0-1.125.504-1.125 1.125v12c0 .621.504 1.125 1.125 1.125h8.25c.621 0 1.125-.504 1.125-1.125V8.625c0-.621-.504-1.125-1.125-1.125H6.75z" />
                                                </svg>
                                                <span x-text="copied ? 'Tersalin!' : 'Salin'"></span>
                                            </button>
                                        </div>

                                        <form method="POST" action="{{ route('daily-logs.store') }}" class="mt-3 flex flex-1 flex-col gap-2 border-t border-gray-100 pt-3">
                                            @csrf
                                            <input type="hidden" name="user_rhk_id" value="{{ $selectedRhk->id }}">
                                            <input type="hidden" name="activity_template_id" value="{{ $template->id }}">
                                            <input type="hidden" name="final_narasi" value="{{ $template->judul_kegiatan }}">
                                            <input type="hidden" name="kuantitas" value="1">
                                            <input type="hidden" name="tanggal_kegiatan" value="{{ now()->toDateString() }}">
                                            <input type="text" name="link_simadu" placeholder="Link Bukti SiMADU (opsional)"
                                                   class="block w-full rounded-md border-gray-300 text-xs shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                            <button type="submit" class="mt-auto rounded-md bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-emerald-700">
                                                Simpan ke Riwayat
                                            </button>
                                        </form>
                                    </div>
                                @empty
                                    <div class="rounded-lg border border-dashed border-gray-300 p-6 text-center md:col-span-2">
                                        <p class="text-sm text-gray-500">
                                            Bank kegiatan belum tersedia. Buka <strong>RHK Saya</strong> lalu tekan
                                            <strong>Generate Ulang Bank Kegiatan</strong>.
                                        </p>
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                @endif

                <!-- History -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="flex items-center justify-between gap-3 border-b border-gray-100 px-5 py-4">
                        <div>
                            <h3 class="text-base font-semibold text-gray-900">Riwayat Log Harian</h3>
                            <p class="mt-0.5 text-sm text-gray-500">25 catatan terakhir.</p>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-100 text-sm">
                            <thead class="bg-gray-50 text-left text-[11px] uppercase tracking-wide text-gray-500">
                                <tr>
                                    <th class="px-4 py-3 font-semibold">Tanggal</th>
                                    <th class="px-4 py-3 font-semibold">Narasi Kegiatan</th>
                                    <th class="px-4 py-3 font-semibold">Kuantitas</th>
                                    <th class="px-4 py-3 font-semibold">Bukti SiMADU</th>
                                    <th class="px-4 py-3 font-semibold">Dicatat Oleh</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 text-gray-700">
                                @forelse ($logs as $log)
                                    <tr class="align-top hover:bg-gray-50/60">
                                        <td class="whitespace-nowrap px-4 py-3 text-xs text-gray-500">
                                            {{ $log->tanggal_kegiatan?->format('d M Y') ?? '-' }}
                                        </td>
                                        <td class="px-4 py-3">
                                            <p class="max-w-xl text-sm text-gray-800">{{ $log->final_narasi }}</p>
                                            @if ($log->activityTemplate)
                                                <span class="mt-1 inline-flex rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-medium text-slate-500">
                                                    Bank Kegiatan
                                                </span>
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3 text-xs text-gray-600">
                                            {{ $log->kuantitas }} {{ $log->activityTemplate?->satuan_output ?? 'Dokumen' }}
                                        </td>
                                        <td class="px-4 py-3">
                                            @if ($log->link_simadu)
                                                <a href="{{ $log->link_simadu }}" target="_blank" rel="noopener noreferrer"
                                                   class="inline-flex items-center gap-1 text-xs font-semibold text-indigo-600 hover:text-indigo-800">
                                                    Buka
                                                    <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                                                    </svg>
                                                </a>
                                            @else
                                                <span class="text-xs text-gray-400">&mdash;</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-xs text-gray-600">
                                            {{ $log->creator?->name ?? '-' }}
                                            @if ($log->creator && $log->creator->id !== $log->user_id)
                                                <span class="mt-1 block text-[10px] font-semibold uppercase tracking-wide text-amber-600">
                                                    Bantuan input
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-10 text-center text-sm text-gray-500">
                                            Belum ada riwayat. Simpan rekomendasi kegiatan untuk mulai mencatat.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
