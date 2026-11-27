@php
    $currentUser = $activeUser ?? auth()->user();
    $isImpersonating = auth()->user()?->isAdmin() && session()->has('impersonate_user_id') && $currentUser;
    $models = config('services.ollama.models', []);
    $activeModel = $currentUser?->preferred_model ?? config('services.ollama.default_model');
    $asnUsers = $impersonatableUsers ?? collect();
@endphp

@if ($isImpersonating)
    <div class="bg-amber-500 text-white shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2.5">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-sm font-semibold leading-snug">
                    Mode Bantu Input ASN: Anda sedang mengelola E-Kinerja atas nama
                    {{ $currentUser->name }} ({{ $currentUser->jabatan ?? 'ASN' }})
                </p>
                <form method="POST" action="{{ route('admin.impersonate.stop') }}" class="shrink-0">
                    @csrf
                    <button
                        type="submit"
                        class="inline-flex items-center gap-1.5 rounded-md bg-red-600 px-3 py-1.5 text-xs font-bold uppercase tracking-wide text-white shadow hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-white focus:ring-offset-2 focus:ring-offset-amber-500"
                    >
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 15L3 9m0 0l6-6M3 9h12a6 6 0 010 12h-3" />
                        </svg>
                        Kembali ke Dashboard Admin
                    </button>
                </form>
            </div>
        </div>
    </div>
@endif

<nav x-data="{ open: false }" class="bg-white border-b border-gray-100">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2">
                        <x-application-logo class="block h-9 w-auto fill-current text-indigo-600" />
                        <span class="hidden lg:block text-sm font-bold tracking-tight text-slate-800">E-KinGen</span>
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                        Dashboard
                    </x-nav-link>
                    @if (! auth()->user()?->isAdmin() || $isImpersonating)
                        <x-nav-link :href="route('user-rhks.index')" :active="request()->routeIs('user-rhks.*')">
                            RHK Saya
                        </x-nav-link>
                    @endif
                    @if (auth()->user()?->isAdmin())
                        <x-nav-link :href="route('admin.users.index')" :active="request()->routeIs('admin.users.*')">
                            Kelola User ASN
                        </x-nav-link>
                    @endif
                </div>
            </div>

            <!-- Right Side: Model switcher + impersonation + profile -->
            <div class="hidden sm:flex sm:items-center sm:gap-3 sm:ms-6">
                <form method="POST" action="{{ route('switch-model') }}" class="flex items-center gap-1.5">
                    @csrf
                    <label for="nav-preferred-model" class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">
                        Model AI
                    </label>
                    <select
                        id="nav-preferred-model"
                        name="preferred_model"
                        onchange="this.form.submit()"
                        class="rounded-md border-gray-300 py-1 pl-2 pr-7 text-xs font-medium text-slate-700 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        title="Ganti model AI untuk akun aktif"
                    >
                        @foreach ($models as $model)
                            <option value="{{ $model }}" @selected($activeModel === $model)>{{ $model }}</option>
                        @endforeach
                    </select>
                </form>

                @if (auth()->user()?->isAdmin())
                    <x-dropdown align="right" width="w-64">
                        <x-slot name="trigger">
                            <button class="inline-flex items-center gap-1.5 rounded-md border border-amber-300 bg-amber-50 px-2.5 py-1.5 text-xs font-semibold text-amber-800 hover:bg-amber-100 focus:outline-none">
                                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                                </svg>
                                Bantu Input ASN
                                <svg class="h-3.5 w-3.5" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </button>
                        </x-slot>

                        <x-slot name="content">
                            <div class="px-4 py-2 text-[11px] font-semibold uppercase tracking-wide text-gray-400">
                                Pilih Akun ASN
                            </div>
                            <div class="max-h-72 overflow-y-auto">
                                @forelse ($asnUsers as $asn)
                                    <form method="POST" action="{{ route('admin.impersonate', $asn) }}">
                                        @csrf
                                        <button type="submit" class="block w-full px-4 py-2 text-start text-sm text-gray-700 hover:bg-gray-100 focus:bg-gray-100 focus:outline-none">
                                            <span class="block font-medium">{{ $asn->name }}</span>
                                            <span class="block text-xs text-gray-500">
                                                {{ $asn->jabatan ?? 'ASN' }}@if ($asn->nip) &middot; NIP {{ $asn->nip }}@endif
                                            </span>
                                        </button>
                                    </form>
                                @empty
                                    <div class="px-4 py-2 text-sm text-gray-500">Belum ada akun ASN.</div>
                                @endforelse
                            </div>
                            <div class="border-t border-gray-100">
                                <x-dropdown-link :href="route('admin.users.index')">
                                    Kelola User ASN
                                </x-dropdown-link>
                            </div>
                        </x-slot>
                    </x-dropdown>
                @endif

                <!-- Settings Dropdown -->
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 bg-white hover:text-gray-700 focus:outline-none transition ease-in-out duration-150">
                            <div>{{ auth()->user()->name }}</div>

                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <div class="px-4 py-2 border-b border-gray-100">
                            <div class="text-sm font-medium text-gray-800">{{ auth()->user()->name }}</div>
                            <div class="text-xs text-gray-500">{{ auth()->user()->email ?: 'NIP '.auth()->user()->nip }}</div>
                            <div class="mt-1 text-[11px] font-semibold uppercase tracking-wide text-indigo-600">
                                {{ auth()->user()->isAdmin() ? 'Administrator' : 'ASN' }}
                            </div>
                            @if ($isImpersonating)
                                <div class="mt-1 text-xs font-medium text-amber-600">
                                    Membantu: {{ $currentUser->name }}
                                </div>
                            @endif
                        </div>

                        <x-dropdown-link :href="route('profile.edit')">
                            Profil
                        </x-dropdown-link>

                        <!-- Authentication -->
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault();
                                                this.closest('form').submit();">
                                Keluar
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 focus:text-gray-500 transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                Dashboard
            </x-responsive-nav-link>
            @if (! auth()->user()?->isAdmin() || $isImpersonating)
                <x-responsive-nav-link :href="route('user-rhks.index')" :active="request()->routeIs('user-rhks.*')">
                    RHK Saya
                </x-responsive-nav-link>
            @endif
            @if (auth()->user()?->isAdmin())
                <x-responsive-nav-link :href="route('admin.users.index')" :active="request()->routeIs('admin.users.*')">
                    Kelola User ASN
                </x-responsive-nav-link>
            @endif
        </div>

        <!-- Responsive model switcher -->
        <div class="border-t border-gray-200 px-4 py-3">
            <form method="POST" action="{{ route('switch-model') }}" class="flex items-center gap-2">
                @csrf
                <label for="mobile-preferred-model" class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                    Model AI
                </label>
                <select
                    id="mobile-preferred-model"
                    name="preferred_model"
                    onchange="this.form.submit()"
                    class="flex-1 rounded-md border-gray-300 py-1.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                >
                    @foreach ($models as $model)
                        <option value="{{ $model }}" @selected($activeModel === $model)>{{ $model }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        @if (auth()->user()?->isAdmin() && $asnUsers->isNotEmpty())
            <div class="border-t border-gray-200 px-4 py-3">
                <p class="text-xs font-semibold uppercase tracking-wide text-amber-600">Bantu Input ASN</p>
                <div class="mt-2 space-y-1">
                    @foreach ($asnUsers as $asn)
                        <form method="POST" action="{{ route('admin.impersonate', $asn) }}">
                            @csrf
                            <button type="submit" class="w-full rounded-md bg-amber-50 px-3 py-2 text-start text-sm text-amber-900 hover:bg-amber-100">
                                <span class="block font-medium">{{ $asn->name }}</span>
                                <span class="block text-xs text-amber-700">{{ $asn->jabatan ?? 'ASN' }}</span>
                            </button>
                        </form>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Responsive Settings Options -->
        <div class="pt-4 pb-1 border-t border-gray-200">
            <div class="px-4">
                <div class="font-medium text-base text-gray-800">{{ auth()->user()->name }}</div>
                <div class="font-medium text-sm text-gray-500">{{ auth()->user()->email ?: 'NIP '.auth()->user()->nip }}</div>
                @if ($isImpersonating)
                    <div class="mt-1 text-xs font-medium text-amber-600">Membantu: {{ $currentUser->name }}</div>
                @endif
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')">
                    Profil
                </x-responsive-nav-link>

                <!-- Authentication -->
                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault();
                                        this.closest('form').submit();">
                        Keluar
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>
