@extends('layouts.dashboard')

@section('title', ($user ? 'Edit User' : 'Add User') . ' | Elite Operates')

@section('content')
@php
    $selectedRole = old('role', $user?->role ?? 'CLIENT');
@endphp

<div
    x-data="{
        role: {{ \Illuminate\Support\Js::from($selectedRole) }},
        showPassword: false,
        isSubmitting: false
    }"
    class="space-y-6 pb-10"
>
    {{-- Header --}}
    <header>
        <nav aria-label="Breadcrumb" class="flex items-center gap-1.5 text-xs font-medium text-stone-500 mb-2">
            <a href="{{ route('admin.dashboard') }}" class="hover:text-[#8B4513] transition-colors">Admin</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('admin.users.index') }}" class="hover:text-[#8B4513] transition-colors">Users</a>
            <span aria-hidden="true">/</span>
            <span class="text-stone-800">{{ $user ? 'Edit' : 'Add User' }}</span>
        </nav>
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-stone-900">{{ $user ? 'Edit User' : 'Add User' }}</h1>
                <p class="text-sm text-stone-500 mt-0.5">{{ $user ? 'Update account credentials, profile, and role permissions' : 'Create a new property owner or administrator account' }}</p>
            </div>
            <a
                href="{{ route('admin.users.index') }}"
                class="inline-flex items-center gap-1.5 h-9 px-3.5 text-xs font-medium rounded-lg border border-stone-200 bg-white text-stone-700 hover:bg-stone-50 transition-colors self-start"
            >
                <i data-lucide="arrow-left" class="h-3.5 w-3.5" aria-hidden="true"></i>
                <span>Back to Users</span>
            </a>
        </div>
    </header>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Left Column: Account Form --}}
        <form
            method="POST"
            action="{{ $user ? route('admin.users.update', $user) : route('admin.users.store') }}"
            @submit="isSubmitting = true"
            class="lg:col-span-8 space-y-6"
        >
            @csrf
            @if ($user)
                @method('PUT')
            @endif

            @if ($errors->any())
                <div class="p-3.5 text-sm text-red-700 bg-red-50 rounded-xl border border-red-200 flex items-start gap-2.5">
                    <i data-lucide="alert-triangle" class="h-4 w-4 text-red-600 mt-0.5 shrink-0" aria-hidden="true"></i>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <div class="rounded-xl bg-white border border-stone-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-stone-100">
                    <h2 class="text-base font-semibold text-stone-900">Account Details</h2>
                    <p class="text-xs text-stone-500 mt-0.5">Profile information and login credentials</p>
                </div>

                <div class="p-6 space-y-5">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="space-y-1.5">
                            <label for="name" class="text-sm font-medium text-stone-700 block">
                                Name <span class="text-red-500">*</span>
                            </label>
                            <input
                                id="name"
                                name="name"
                                type="text"
                                value="{{ old('name', $user?->name) }}"
                                required
                                minlength="2"
                                class="w-full h-11 px-4 text-sm bg-stone-50 border border-stone-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#8B4513]/40 focus:border-[#8B4513]/50 transition-colors placeholder:text-stone-400"
                                placeholder="Full name"
                            >
                        </div>

                        <div class="space-y-1.5">
                            <label for="email" class="text-sm font-medium text-stone-700 block">
                                Email <span class="text-red-500">*</span>
                            </label>
                            <input
                                id="email"
                                name="email"
                                type="email"
                                value="{{ old('email', $user?->email) }}"
                                required
                                class="w-full h-11 px-4 text-sm bg-stone-50 border border-stone-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#8B4513]/40 focus:border-[#8B4513]/50 transition-colors placeholder:text-stone-400"
                                placeholder="user@example.com"
                            >
                        </div>
                    </div>

                    <div class="space-y-2">
                        <span class="text-sm font-medium text-stone-700 block">
                            Account Role <span class="text-red-500">*</span>
                        </span>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <label
                                @click="role = 'CLIENT'"
                                :class="role === 'CLIENT' ? 'border-[#8B4513] bg-amber-50/40 ring-1 ring-[#8B4513]' : 'border-stone-200 bg-stone-50/50 hover:bg-stone-50'"
                                class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition-all"
                            >
                                <input type="radio" name="role" value="CLIENT" x-model="role" class="mt-1 accent-[#8B4513]">
                                <div>
                                    <p class="text-sm font-semibold text-stone-900">Client Owner</p>
                                    <p class="text-xs text-stone-500 mt-0.5">Read-only portal for assigned properties, revenue &amp; calendar.</p>
                                </div>
                            </label>

                            <label
                                @click="role = 'ADMIN'"
                                :class="role === 'ADMIN' ? 'border-[#8B4513] bg-amber-50/40 ring-1 ring-[#8B4513]' : 'border-stone-200 bg-stone-50/50 hover:bg-stone-50'"
                                class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition-all"
                            >
                                <input type="radio" name="role" value="ADMIN" x-model="role" class="mt-1 accent-[#8B4513]">
                                <div>
                                    <p class="text-sm font-semibold text-stone-900">Administrator</p>
                                    <p class="text-xs text-stone-500 mt-0.5">Full management access across properties, bookings, users &amp; reports.</p>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label for="password" class="text-sm font-medium text-stone-700 block">
                            Password {{ $user ? '(leave blank to keep current)' : '' }}
                            @if (! $user) <span class="text-red-500">*</span> @endif
                        </label>
                        <div class="relative">
                            <input
                                id="password"
                                name="password"
                                :type="showPassword ? 'text' : 'password'"
                                minlength="10"
                                @if (! $user) required @endif
                                class="w-full h-11 pl-4 pr-11 text-sm bg-stone-50 border border-stone-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#8B4513]/40 focus:border-[#8B4513]/50 transition-colors placeholder:text-stone-400"
                                placeholder="Min. 10 chars (upper, lower & number)"
                            >
                            <button
                                type="button"
                                @click="showPassword = !showPassword"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-stone-400 hover:text-stone-700 p-1 cursor-pointer"
                                :aria-label="showPassword ? 'Hide password' : 'Show password'"
                            >
                                <i x-show="!showPassword" data-lucide="eye" class="w-4 h-4" aria-hidden="true"></i>
                                <i x-show="showPassword" x-cloak data-lucide="eye-off" class="w-4 h-4" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex gap-3">
                <button
                    type="submit"
                    :disabled="isSubmitting"
                    class="inline-flex items-center justify-center h-11 px-6 text-sm font-semibold bg-gradient-to-r from-[#8B4513] to-[#A0522D] text-white rounded-lg shadow-sm hover:shadow-md transition-all disabled:opacity-70 cursor-pointer"
                >
                    <span x-show="isSubmitting" x-cloak>Saving...</span>
                    <span x-show="!isSubmitting">{{ $user ? 'Update User' : 'Create User' }}</span>
                </button>
                <a
                    href="{{ route('admin.users.index') }}"
                    class="inline-flex items-center justify-center h-11 px-6 text-sm font-medium border border-stone-200 bg-white text-stone-700 rounded-lg hover:bg-stone-50 transition-colors"
                >
                    Cancel
                </a>
            </div>
        </form>

        {{-- Right Column: Role Summary + Assigned Properties --}}
        <aside class="lg:col-span-4 space-y-6">
            <div class="rounded-xl bg-white border border-stone-200 p-5 space-y-3">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-stone-500">Access Summary</h2>
                <div class="p-3 rounded-lg bg-stone-50 border border-stone-100 text-xs text-stone-600 space-y-1.5">
                    <p class="font-semibold text-stone-900" x-text="role === 'ADMIN' ? 'Administrator Permissions' : 'Client Owner Permissions'"></p>
                    <template x-if="role === 'ADMIN'">
                        <ul class="list-disc list-inside space-y-1">
                            <li>Create, edit, and delete properties, bookings &amp; users</li>
                            <li>Access executive dashboard &amp; sales reports</li>
                            <li>Review flagged booking anomalies</li>
                        </ul>
                    </template>
                    <template x-if="role === 'CLIENT'">
                        <ul class="list-disc list-inside space-y-1">
                            <li>View only assigned properties &amp; revenue charts</li>
                            <li>Inspect read-only booking calendar &amp; payouts</li>
                            <li>No access to admin routes or other owners</li>
                        </ul>
                    </template>
                </div>
            </div>

            @if ($user)
                <div class="rounded-xl bg-white border border-stone-200 p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="text-xs font-semibold uppercase tracking-wider text-stone-500">Assigned Properties</h2>
                        <span class="text-xs font-semibold text-stone-700 tabular-nums">{{ $user->properties->count() }}</span>
                    </div>

                    @if ($user->properties->isEmpty())
                        <p class="text-xs text-stone-500 py-4 text-center">No properties assigned to this account.</p>
                    @else
                        <div class="space-y-2">
                            @foreach ($user->properties as $prop)
                                <a
                                    href="{{ route('admin.properties.edit', $prop) }}"
                                    class="flex items-center justify-between gap-2 p-2.5 rounded-lg border border-stone-100 bg-stone-50/70 hover:bg-amber-50/50 hover:border-[#8B4513]/30 transition-colors"
                                >
                                    <div class="min-w-0">
                                        <p class="text-xs font-semibold text-stone-900 truncate">{{ $prop->name }}</p>
                                        <p class="text-[11px] text-stone-500 truncate">{{ $prop->address }}</p>
                                    </div>
                                    <span class="text-[11px] font-semibold text-stone-600 bg-white px-2 py-0.5 rounded border border-stone-200 tabular-nums shrink-0">
                                        {{ $prop->bookings_count ?? 0 }} bookings
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif
        </aside>
    </div>
</div>
@endsection
