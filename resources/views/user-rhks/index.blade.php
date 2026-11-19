<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    RHK Saya
                </h2>
                <p class="mt-0.5 text-sm text-gray-500">
                    {{ $activeUser->name }}
                    <span class="text-gray-300">&middot;</span>
                    {{ $activeUser->jabatan ?? 'ASN' }}
                </p>
            </div>
            <a href="{{ route('user-rhks.create') }}"
               class="inline-flex items-center justify-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700">
                + Tambah RHK
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            @if (session()->has('impersonate_user_id'))
                <div class="mb-4 rounded-md border border-amber-200 bg-amber-50 px-4 py-2 text-xs font-medium text-amber-800">
                    Anda sedang mengelola RHK atas nama {{ $activeUser->name }} (mode bantu input ASN).
                </div>
            @endif

            @if ($rhks->isEmpty())
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-10 text-center">
                        <h3 class="text-lg font-semibold text-gray-900">Belum ada RHK</h3>
                        <p class="mt-1 text-sm text-gray-500">
                            Mulai dengan menambahkan RHK, IKI, dan Rencana Aksi. AI akan menyiapkan bank kegiatan harian.
                        </p>
                        <a href="{{ route('user-rhks.create') }}"
                           class="mt-5 inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700">
                            + Tambah RHK
                        </a>
                    </div>
                </div>
            @else
                <div class="grid gap-4 lg:grid-cols-2">
                    @foreach ($rhks as $rhk)
                        <div class="flex flex-col rounded-lg bg-white p-5 shadow-sm ring-1 ring-gray-100">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-600">
                                    {{ $rhk->tahun }}
                                </span>
                                @if ($rhk->is_active)
                                    <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">Aktif</span>
                                @else
                                    <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-[11px] font-semibold text-gray-500">Nonaktif</span>
                                @endif
                                <span class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-[11px] font-semibold text-indigo-700">
                                    {{ $rhk->activity_templates_count }} bank kegiatan
                                </span>
                            </div>

                            <h3 class="mt-3 text-sm font-semibold leading-snug text-gray-900">
                                {{ $rhk->rhk_text }}
                            </h3>

                            <dl class="mt-3 space-y-2 text-sm">
                                <div>
                                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-gray-400">IKI</dt>
                                    <dd class="mt-0.5 text-gray-700">{{ $rhk->iki_text }}</dd>
                                </div>
                                <div>
                                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-gray-400">Rencana Aksi</dt>
                                    <dd class="mt-0.5 text-gray-700">{{ $rhk->rencana_aksi }}</dd>
                                </div>
                            </dl>

                            <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-gray-100 pt-4">
                                <a href="{{ route('dashboard', ['rhk' => $rhk->id]) }}"
                                   class="inline-flex items-center rounded-md bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-800">
                                    Buka Workspace
                                </a>
                                <a href="{{ route('user-rhks.edit', $rhk) }}"
                                   class="inline-flex items-center rounded-md border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50">
                                    Edit
                                </a>
                                <form method="POST" action="{{ route('user-rhks.regenerate', $rhk) }}"
                                      onsubmit="return confirm('Buat ulang bank kegiatan dengan AI? Bank kegiatan lama akan diganti.');">
                                    @csrf
                                    <button type="submit"
                                            class="inline-flex items-center rounded-md border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">
                                        Generate Ulang Bank Kegiatan
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('user-rhks.destroy', $rhk) }}"
                                      onsubmit="return confirm('Hapus RHK ini beserta bank kegiatannya?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="inline-flex items-center rounded-md border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-100">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
