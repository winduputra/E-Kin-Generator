<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Daftar PNS / ASN BPBJ
                </h2>
                <p class="mt-0.5 text-sm text-gray-500">
                    Kelola akun ASN, bantu input E-Kinerja, dan atur RHK masing-masing ASN.
                </p>
            </div>
            <div x-data>
                <button
                    type="button"
                    @click="$dispatch('open-modal', 'create-asn')"
                    class="inline-flex items-center justify-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                >
                    + Tambah ASN Baru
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
                <div class="flex items-center justify-between border-b border-gray-100 px-4 py-3">
                    <p class="text-sm font-semibold text-gray-700">Total ASN</p>
                    <span class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-semibold text-indigo-700">
                        {{ $asnUsers->count() }} akun
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100 text-sm">
                        <thead class="bg-gray-50 text-left text-[11px] uppercase tracking-wide text-gray-500">
                            <tr>
                                <th class="w-12 px-4 py-3 font-semibold">No.</th>
                                <th class="px-4 py-3 font-semibold">Nama ASN</th>
                                <th class="px-4 py-3 font-semibold">Jumlah RHK</th>
                                <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($asnUsers as $asn)
                                <tr class="align-top hover:bg-gray-50/60">
                                    <td class="px-4 py-3 text-xs font-semibold text-gray-500">
                                        {{ $loop->iteration }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <p class="font-medium text-gray-900">{{ $asn->name }}</p>
                                        <p class="text-xs text-gray-500">
                                            NIP {{ $asn->nip }}
                                            @if ($asn->jabatan)
                                                &middot; {{ $asn->jabatan }}
                                            @endif
                                        </p>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3">
                                        <span class="rounded-full bg-sky-50 px-2.5 py-0.5 text-[11px] font-semibold text-sky-700">
                                            {{ $asn->user_rhks_count }} RHK
                                        </span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap items-center justify-end gap-1.5">
                                            <form method="POST" action="{{ route('admin.impersonate', $asn) }}">
                                                @csrf
                                                <button
                                                    type="submit"
                                                    class="rounded-md bg-emerald-600 px-2.5 py-1 text-[11px] font-semibold text-white shadow-sm hover:bg-emerald-700"
                                                    title="Bantu input E-Kinerja ASN ini"
                                                >
                                                    Bantu Input
                                                </button>
                                            </form>

                                            <form method="POST" action="{{ route('admin.impersonate.rhks', $asn) }}">
                                                @csrf
                                                <button
                                                    type="submit"
                                                    class="rounded-md bg-indigo-600 px-2.5 py-1 text-[11px] font-semibold text-white shadow-sm hover:bg-indigo-700"
                                                    title="Kelola daftar RHK ASN ini"
                                                >
                                                    Edit RHK
                                                </button>
                                            </form>

                                            <div x-data>
                                                <button
                                                    type="button"
                                                    @click="$dispatch('open-modal', 'profile-user-{{ $asn->id }}')"
                                                    class="rounded-md bg-amber-500 px-2.5 py-1 text-[11px] font-semibold text-white shadow-sm hover:bg-amber-600"
                                                    title="Edit profil ASN ini"
                                                >
                                                    Profil
                                                </button>
                                            </div>

                                            <form
                                                method="POST"
                                                action="{{ route('admin.users.destroy', $asn) }}"
                                                onsubmit="return confirm('Hapus akun {{ $asn->name }} beserta seluruh RHK dan log-nya?');"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <input type="hidden" name="redirect_to" value="dashboard">
                                                <button
                                                    type="submit"
                                                    class="rounded-md bg-red-600 px-2.5 py-1 text-[11px] font-semibold text-white shadow-sm hover:bg-red-700"
                                                >
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-10 text-center text-sm text-gray-500">
                                        Belum ada akun ASN. Klik "+ Tambah ASN Baru" untuk menambahkan.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <p class="text-xs text-gray-400">
                Gunakan tombol <span class="font-semibold text-emerald-600">Bantu Input</span> untuk masuk ke workspace E-Kinerja ASN.
                Tombol <span class="font-semibold text-indigo-600">Edit RHK</span> membuka daftar RHK ASN tersebut.
            </p>
        </div>
    </div>

    <!-- Create ASN Modal -->
    <x-modal name="create-asn" maxWidth="lg" focusable>
        <form method="POST" action="{{ route('admin.users.store') }}" class="p-6">
            @csrf
            <input type="hidden" name="redirect_to" value="dashboard">
            <input type="hidden" name="role" value="user">
            <input type="hidden" name="preferred_model" value="{{ config('services.ollama.default_model') }}">

            <h2 class="text-lg font-semibold text-gray-900">Tambah ASN Baru</h2>
            <p class="mt-1 text-sm text-gray-500">Akun ASN langsung aktif dan dapat login menggunakan NIP.</p>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <x-input-label for="asn-name" value="Nama Lengkap" />
                    <x-text-input id="asn-name" name="name" type="text" class="mt-1 block w-full" :value="old('name')" required />
                    <x-input-error :messages="$errors->get('name')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="asn-nip" value="NIP" />
                    <x-text-input id="asn-nip" name="nip" type="text" inputmode="numeric" class="mt-1 block w-full" :value="old('nip')" required />
                    <x-input-error :messages="$errors->get('nip')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="asn-email" value="Email (Opsional)" />
                    <x-text-input id="asn-email" name="email" type="email" class="mt-1 block w-full" :value="old('email')" />
                    <x-input-error :messages="$errors->get('email')" class="mt-1" />
                </div>
                <div class="sm:col-span-2">
                    <x-input-label for="asn-jabatan" value="Jabatan" />
                    <x-text-input id="asn-jabatan" name="jabatan" type="text" class="mt-1 block w-full" :value="old('jabatan')" />
                    <x-input-error :messages="$errors->get('jabatan')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="asn-password" value="Password" />
                    <x-text-input id="asn-password" name="password" type="password" class="mt-1 block w-full" required placeholder="Minimal 8 karakter" />
                    <x-input-error :messages="$errors->get('password')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="asn-password-confirmation" value="Konfirmasi Password" />
                    <x-text-input id="asn-password-confirmation" name="password_confirmation" type="password" class="mt-1 block w-full" required />
                </div>
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <x-secondary-button type="button" @click="$dispatch('close-modal', 'create-asn')">Batal</x-secondary-button>
                <x-primary-button>Tambah ASN</x-primary-button>
            </div>
        </form>
    </x-modal>

    @foreach ($asnUsers as $asn)
        <!-- Profile Modal -->
        <x-modal name="profile-user-{{ $asn->id }}" maxWidth="md" focusable>
            <form method="POST" action="{{ route('admin.users.profile.update', $asn) }}" class="p-6">
                @csrf
                @method('PUT')

                <h2 class="text-lg font-semibold text-gray-900">Profil ASN</h2>
                <p class="mt-1 text-sm text-gray-500">Ubah nama, NIP, jabatan, dan password baru tanpa perlu password lama.</p>

                <div class="mt-4 space-y-4">
                    <div>
                        <x-input-label :for="'profile-name-'.$asn->id" value="Nama Lengkap" />
                        <x-text-input :id="'profile-name-'.$asn->id" name="name" type="text" class="mt-1 block w-full" :value="$asn->name" required />
                        <x-input-error :messages="$errors->get('name')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label :for="'profile-nip-'.$asn->id" value="NIP" />
                        <x-text-input :id="'profile-nip-'.$asn->id" name="nip" type="text" inputmode="numeric" class="mt-1 block w-full" :value="$asn->nip" required />
                        <x-input-error :messages="$errors->get('nip')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label :for="'profile-jabatan-'.$asn->id" value="Jabatan" />
                        <x-text-input :id="'profile-jabatan-'.$asn->id" name="jabatan" type="text" class="mt-1 block w-full" :value="$asn->jabatan" />
                        <x-input-error :messages="$errors->get('jabatan')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label :for="'profile-password-'.$asn->id" value="Password Baru (Opsional)" />
                        <x-text-input :id="'profile-password-'.$asn->id" name="password" type="password" class="mt-1 block w-full" placeholder="Kosongkan jika tidak diubah" />
                        <x-input-error :messages="$errors->get('password')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label :for="'profile-password-confirmation-'.$asn->id" value="Konfirmasi Password Baru" />
                        <x-text-input :id="'profile-password-confirmation-'.$asn->id" name="password_confirmation" type="password" class="mt-1 block w-full" />
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <x-secondary-button type="button" @click="$dispatch('close-modal', 'profile-user-{{ $asn->id }}')">Batal</x-secondary-button>
                    <x-primary-button>Simpan Profil</x-primary-button>
                </div>
            </form>
        </x-modal>
    @endforeach
</x-app-layout>
