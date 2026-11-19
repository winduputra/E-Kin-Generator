<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Tambah RHK
        </h2>
        <p class="mt-0.5 text-sm text-gray-500">
            Untuk {{ $activeUser->name }} &middot; {{ $activeUser->jabatan ?? 'ASN' }}
        </p>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                @include('user-rhks._form', ['rhk' => $rhk])
            </div>
        </div>
    </div>
</x-app-layout>
