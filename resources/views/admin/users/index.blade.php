<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Kelola User ASN
                </h2>
                <p class="mt-0.5 text-sm text-gray-500">
                    Kelola akun, reset password, dan bantu input E-Kinerja ASN.
                </p>
            </div>
            <div x-data>
                <button type="button" @click="$dispatch('open-modal', 'create-user')"
                        class="inline-flex items-center justify-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700">
                    + Tambah Akun
                </button>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            @if ($errors->any())
                <div class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    <ul class="list-inside list-disc space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100 text-sm">
                        <thead class="bg-gray-50 text-left text-[11px] uppercase tracking-wide text-gray-500">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Nama / Email</th>
                                <th class="px-4 py-3 font-semibold">NIP / Jabatan</th>
                                <th class="px-4 py-3 font-semibold">Role</th>
                                <th class="px-4 py-3 font-semibold">Aktivitas</th>
                                <th class="px-4 py-3 font-semibold">Model AI</th>
                                <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($users as $user)
                                <tr class="align-top hover:bg-gray-50/60">
                                    <td class="px-4 py-3">
                                        <p class="font-medium text-gray-900">{{ $user->name }}</p>
                                        <p class="text-xs text-gray-500">{{ $user->email ?: '—' }}</p>
                                    </td>
                                    <td class="px-4 py-3">
                                        <p class="text-xs text-gray-700">{{ $user->nip ?: '—' }}</p>
                                        <p class="text-xs text-gray-500">{{ $user->jabatan ?: '—' }}</p>
                                    </td>
                                    <td class="px-4 py-3">
                                        @if ($user->isAdmin())
                                            <span class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-[11px] font-semibold text-indigo-700">Admin</span>
                                        @else
                                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-600">ASN</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-xs text-gray-600">
                                        {{ $user->user_rhks_count }} RHK<br>
                                        {{ $user->daily_logs_count }} log
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">
                                            {{ $user->preferred_model }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap items-center justify-end gap-1.5">
                                            @if (! $user->isAdmin() && $user->id !== auth()->id())
                                                <form method="POST" action="{{ route('admin.impersonate', $user) }}">
                                                    @csrf
                                                    <button type="submit"
                                                            class="rounded-md border border-amber-200 bg-amber-50 px-2.5 py-1 text-[11px] font-semibold text-amber-800 hover:bg-amber-100"
                                                            title="Masuk sebagai akun ini">
                                                        Bantu Input
                                                    </button>
                                                </form>
                                            @endif

                                            <div x-data>
                                                <button type="button" @click="$dispatch('open-modal', 'edit-user-{{ $user->id }}')"
                                                        class="rounded-md border border-gray-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-gray-700 hover:bg-gray-50">
                                                    Edit
                                                </button>
                                            </div>

                                            <div x-data>
                                                <button type="button" @click="$dispatch('open-modal', 'password-user-{{ $user->id }}')"
                                                        class="rounded-md border border-gray-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-gray-700 hover:bg-gray-50">
                                                    Reset Password
                                                </button>
                                            </div>

                                            @if ($user->id !== auth()->id())
                                                <form method="POST" action="{{ route('admin.users.destroy', $user) }}"
                                                      onsubmit="return confirm('Hapus akun {{ $user->name }} beserta seluruh RHK dan log-nya?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                            class="rounded-md border border-red-200 bg-red-50 px-2.5 py-1 text-[11px] font-semibold text-red-700 hover:bg-red-100">
                                                        Hapus
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-10 text-center text-sm text-gray-500">
                                        Belum ada akun.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($users->hasPages())
                    <div class="border-t border-gray-100 px-4 py-3">
                        {{ $users->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Create Modal -->
    <x-modal name="create-user" maxWidth="lg" focusable>
        <form method="POST" action="{{ route('admin.users.store') }}" class="p-6">
            @csrf
            <h2 class="text-lg font-semibold text-gray-900">Tambah Akun ASN</h2>
            <p class="mt-1 text-sm text-gray-500">Akun langsung aktif tanpa verifikasi email.</p>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <x-input-label for="create-name" value="Nama Lengkap" />
                    <x-text-input id="create-name" name="name" type="text" class="mt-1 block w-full" :value="old('name')" required />
                    <x-input-error :messages="$errors->get('name')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="create-email" value="Email (Opsional)" />
                    <x-text-input id="create-email" name="email" type="email" class="mt-1 block w-full" :value="old('email')" />
                    <x-input-error :messages="$errors->get('email')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="create-nip" value="NIP" />
                    <x-text-input id="create-nip" name="nip" type="text" inputmode="numeric" class="mt-1 block w-full" :value="old('nip')" required />
                    <x-input-error :messages="$errors->get('nip')" class="mt-1" />
                </div>
                <div class="sm:col-span-2">
                    <x-input-label for="create-jabatan" value="Jabatan" />
                    <x-text-input id="create-jabatan" name="jabatan" type="text" class="mt-1 block w-full" :value="old('jabatan')" />
                    <x-input-error :messages="$errors->get('jabatan')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="create-role" value="Role" />
                    <select id="create-role" name="role" class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="user" @selected(old('role', 'user') === 'user')>ASN</option>
                        <option value="admin" @selected(old('role') === 'admin')>Admin</option>
                    </select>
                    <x-input-error :messages="$errors->get('role')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="create-model" value="Model AI" />
                    <select id="create-model" name="preferred_model" class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        @foreach ($models as $model)
                            <option value="{{ $model }}" @selected(old('preferred_model', config('services.ollama.default_model')) === $model)>{{ $model }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('preferred_model')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="create-password" value="Password" />
                    <x-text-input id="create-password" name="password" type="password" class="mt-1 block w-full" required />
                    <x-input-error :messages="$errors->get('password')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="create-password-confirmation" value="Konfirmasi Password" />
                    <x-text-input id="create-password-confirmation" name="password_confirmation" type="password" class="mt-1 block w-full" required />
                </div>
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <x-secondary-button type="button" @click="$dispatch('close-modal', 'create-user')">Batal</x-secondary-button>
                <x-primary-button>Tambah Akun</x-primary-button>
            </div>
        </form>
    </x-modal>

    @foreach ($users as $user)
        <!-- Edit Modal -->
        <x-modal name="edit-user-{{ $user->id }}" maxWidth="lg" focusable>
            <form method="POST" action="{{ route('admin.users.update', $user) }}" class="p-6">
                @csrf
                @method('PUT')
                <h2 class="text-lg font-semibold text-gray-900">Edit Akun</h2>
                <p class="mt-1 text-sm text-gray-500">NIP {{ $user->nip }}</p>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <x-input-label :for="'edit-name-'.$user->id" value="Nama Lengkap" />
                        <x-text-input :id="'edit-name-'.$user->id" name="name" type="text" class="mt-1 block w-full" :value="$user->name" required />
                    </div>
                    <div>
                        <x-input-label :for="'edit-email-'.$user->id" value="Email (Opsional)" />
                        <x-text-input :id="'edit-email-'.$user->id" name="email" type="email" class="mt-1 block w-full" :value="$user->email" />
                    </div>
                    <div>
                        <x-input-label :for="'edit-nip-'.$user->id" value="NIP" />
                        <x-text-input :id="'edit-nip-'.$user->id" name="nip" type="text" inputmode="numeric" class="mt-1 block w-full" :value="$user->nip" required />
                    </div>
                    <div class="sm:col-span-2">
                        <x-input-label :for="'edit-jabatan-'.$user->id" value="Jabatan" />
                        <x-text-input :id="'edit-jabatan-'.$user->id" name="jabatan" type="text" class="mt-1 block w-full" :value="$user->jabatan" />
                    </div>
                    <div>
                        <x-input-label :for="'edit-role-'.$user->id" value="Role" />
                        <select :id="'edit-role-'.$user->id" name="role" class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="user" @selected($user->role === 'user')>ASN</option>
                            <option value="admin" @selected($user->role === 'admin')>Admin</option>
                        </select>
                    </div>
                    <div>
                        <x-input-label :for="'edit-model-'.$user->id" value="Model AI" />
                        <select :id="'edit-model-'.$user->id" name="preferred_model" class="mt-1 block w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @foreach ($models as $model)
                                <option value="{{ $model }}" @selected($user->preferred_model === $model)>{{ $model }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <x-secondary-button type="button" @click="$dispatch('close-modal', 'edit-user-{{ $user->id }}')">Batal</x-secondary-button>
                    <x-primary-button>Simpan Perubahan</x-primary-button>
                </div>
            </form>
        </x-modal>

        <!-- Password Modal -->
        <x-modal name="password-user-{{ $user->id }}" maxWidth="md" focusable>
            <form method="POST" action="{{ route('admin.users.password', $user) }}" class="p-6">
                @csrf
                @method('PUT')
                <h2 class="text-lg font-semibold text-gray-900">Reset Password</h2>
                <p class="mt-1 text-sm text-gray-500">Atur password baru untuk {{ $user->name }} tanpa verifikasi email.</p>

                <div class="mt-4 space-y-4">
                    <div>
                        <x-input-label :for="'password-new-'.$user->id" value="Password Baru" />
                        <x-text-input :id="'password-new-'.$user->id" name="password" type="password" class="mt-1 block w-full" required />
                    </div>
                    <div>
                        <x-input-label :for="'password-confirm-'.$user->id" value="Konfirmasi Password" />
                        <x-text-input :id="'password-confirm-'.$user->id" name="password_confirmation" type="password" class="mt-1 block w-full" required />
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <x-secondary-button type="button" @click="$dispatch('close-modal', 'password-user-{{ $user->id }}')">Batal</x-secondary-button>
                    <x-primary-button>Simpan Password</x-primary-button>
                </div>
            </form>
        </x-modal>
    @endforeach
</x-app-layout>
