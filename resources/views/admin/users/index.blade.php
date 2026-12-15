@extends('layouts.dashboard')

@section('title', 'Users | Elite Operates')

@section('content')
@php
    use App\Support\Format;
    $hasActiveFilters = $search !== '' || ($roleFilter !== '' && $roleFilter !== 'all');
@endphp

<div class="space-y-6 pb-10">
    {{-- Breadcrumb + Header --}}
    <header class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <nav aria-label="Breadcrumb" class="flex items-center gap-1.5 text-xs font-medium text-stone-500 mb-1">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-[#8B4513] transition-colors">Admin</a>
                <span aria-hidden="true">/</span>
                <span class="text-stone-800">Users</span>
            </nav>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-stone-900">Users &amp; Owners</h1>
            <p class="mt-0.5 text-sm text-stone-600">
                {{ $totalUsers }} accounts &bull; {{ $adminCount }} admins &bull; {{ $clientCount }} client owners
            </p>
        </div>

        <a
            href="{{ route('admin.users.create') }}"
            class="inline-flex items-center gap-2 h-10 px-4 rounded-lg bg-gradient-to-r from-[#8B4513] to-[#A0522D] text-sm font-semibold text-white shadow-sm hover:shadow-md hover:from-[#7a3c11] hover:to-[#8B4513] transition-all self-start focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#8B4513] focus-visible:ring-offset-2"
        >
            <i data-lucide="user-plus" class="h-4 w-4" aria-hidden="true"></i>
            <span>Add User</span>
        </a>
    </header>

    {{-- 3-Card KPI Strip --}}
    <section aria-label="User summary metrics" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="rounded-xl bg-white border border-stone-200 border-t-[3px] border-t-[#8B4513] p-4 sm:p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Total Accounts</p>
                    <p class="mt-1.5 text-2xl font-bold text-stone-900 font-mono tabular-nums">{{ $totalUsers }}</p>
                    <p class="mt-1 text-xs text-stone-500">Registered users</p>
                </div>
                <div class="p-2 rounded-lg bg-[#8B4513]/10 text-[#8B4513] shrink-0">
                    <i data-lucide="users" class="h-5 w-5" aria-hidden="true"></i>
                </div>
            </div>
        </div>

        <div class="rounded-xl bg-white border border-stone-200 p-4 sm:p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Client Owners</p>
                    <p class="mt-1.5 text-2xl font-bold text-stone-900 font-mono tabular-nums">{{ $clientCount }}</p>
                    <p class="mt-1 text-xs text-stone-500">{{ $totalAssignedProperties }} properties assigned</p>
                </div>
                <div class="p-2 rounded-lg bg-amber-50 text-[#A0522D] shrink-0">
                    <i data-lucide="building-2" class="h-5 w-5" aria-hidden="true"></i>
                </div>
            </div>
        </div>

        <div class="rounded-xl bg-white border border-stone-200 p-4 sm:p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Administrators</p>
                    <p class="mt-1.5 text-2xl font-bold text-stone-900 font-mono tabular-nums">{{ $adminCount }}</p>
                    <p class="mt-1 text-xs text-stone-500">Full CRUD access</p>
                </div>
                <div class="p-2 rounded-lg bg-stone-100 text-[#8B4513] shrink-0">
                    <i data-lucide="shield" class="h-5 w-5" aria-hidden="true"></i>
                </div>
            </div>
        </div>
    </section>

    {{-- Search & Role Filter Bar --}}
    <div class="rounded-xl bg-white border border-stone-200 p-4">
        <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-col sm:flex-row sm:items-center gap-3">
            <div class="relative flex-1">
                <i data-lucide="search" class="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-stone-400" aria-hidden="true"></i>
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Search user name or email..."
                    class="w-full h-10 pl-10 pr-4 text-sm bg-stone-50 border border-stone-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#8B4513]/40 focus:border-[#8B4513]/50 transition-colors placeholder:text-stone-400"
                >
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <div class="inline-flex items-center bg-stone-100 rounded-lg p-1" role="group" aria-label="Filter by role">
                    @foreach (['all' => 'All', 'CLIENT' => 'Clients', 'ADMIN' => 'Admins'] as $key => $label)
                        <a
                            href="{{ route('admin.users.index', array_filter(['search' => $search ?: null, 'role' => $key === 'all' ? null : $key])) }}"
                            class="px-3 py-1.5 text-xs font-semibold rounded-md transition-all {{ $roleFilter === $key ? 'bg-white text-[#8B4513] shadow-xs' : 'text-stone-600 hover:text-stone-900' }}"
                        >
                            {{ $label }}
                        </a>
                    @endforeach
                </div>

                @if ($roleFilter !== 'all')
                    <input type="hidden" name="role" value="{{ $roleFilter }}">
                @endif

                <button
                    type="submit"
                    class="h-10 px-4 text-sm font-medium bg-stone-900 text-white rounded-lg hover:bg-stone-800 transition-colors cursor-pointer"
                >
                    Search
                </button>

                @if ($hasActiveFilters)
                    <a
                        href="{{ route('admin.users.index') }}"
                        class="h-10 px-3 text-sm text-stone-600 hover:text-stone-900 bg-stone-100 rounded-lg inline-flex items-center gap-1"
                    >
                        <i data-lucide="x" class="h-4 w-4" aria-hidden="true"></i>
                        <span>Clear</span>
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Table --}}
    @if ($users->isEmpty())
        <div class="flex flex-col items-center justify-center py-16 text-stone-500 bg-white rounded-xl border border-stone-200">
            <div class="w-12 h-12 rounded-full bg-stone-100 flex items-center justify-center mb-3">
                <i data-lucide="users" class="h-6 w-6 text-stone-400" aria-hidden="true"></i>
            </div>
            <p class="font-semibold text-stone-800">No users found</p>
            <p class="text-sm text-stone-500 mt-1">Adjust your search or add a new account</p>
        </div>
    @else
        <div class="overflow-hidden rounded-xl border border-stone-200 bg-white">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-stone-100 bg-stone-50/90">
                            <th class="px-4 py-3 text-left text-xs font-semibold text-stone-600 uppercase tracking-wide">User</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-stone-600 uppercase tracking-wide">Role</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-stone-600 uppercase tracking-wide">Assigned Properties</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-stone-600 uppercase tracking-wide">Owner Revenue</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-stone-600 uppercase tracking-wide">Created</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-stone-600 uppercase tracking-wide">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($users as $u)
                            @php
                                $propCount = $u->properties_count ?? 0;
                                $ownerRevenue = (float) $u->properties->sum(fn ($p) => (float) ($p->completed_revenue ?? 0));
                                $initials = collect(explode(' ', trim((string) $u->name)))
                                    ->filter()->take(2)->map(fn ($part) => strtoupper(mb_substr($part, 0, 1)))->implode('') ?: 'U';
                                $deleteDesc = $propCount > 0
                                    ? "This user owns {$propCount} property(ies). Deleting this user will also delete all associated properties and bookings. This action cannot be undone."
                                    : 'Are you sure you want to delete this user? This action cannot be undone.';
                            @endphp
                            <tr class="hover:bg-stone-50/70 transition-colors">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <div class="w-9 h-9 rounded-full flex items-center justify-center text-xs font-bold shrink-0 {{ $u->role === 'ADMIN' ? 'bg-gradient-to-br from-[#8B4513] to-[#A0522D] text-white' : 'bg-[#8B4513]/10 text-[#8B4513]' }}">
                                            {{ $initials }}
                                        </div>
                                        <div class="min-w-0">
                                            <a href="{{ route('admin.users.edit', $u) }}" class="font-semibold text-stone-900 hover:text-[#8B4513] transition-colors block truncate">
                                                {{ $u->name }}
                                            </a>
                                            <div class="text-xs text-stone-500 flex items-center gap-1 mt-0.5">
                                                <i data-lucide="mail" class="h-3 w-3 text-stone-400 shrink-0" aria-hidden="true"></i>
                                                <span class="truncate">{{ $u->email }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <x-status-badge :status="$u->role" />
                                </td>
                                <td class="px-4 py-3">
                                    @if ($propCount === 0)
                                        <span class="text-xs text-stone-400">None</span>
                                    @else
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="inline-flex items-center rounded-md bg-stone-100 px-2 py-0.5 text-xs font-semibold text-stone-700 tabular-nums">
                                                {{ $propCount }}
                                            </span>
                                            @foreach ($u->properties->take(2) as $prop)
                                                <a
                                                    href="{{ route('admin.properties.edit', $prop->id) }}"
                                                    class="inline-flex items-center rounded-md bg-amber-50/80 border border-amber-200/70 px-2 py-0.5 text-[11px] font-medium text-[#8B4513] hover:bg-amber-100 transition-colors truncate max-w-[160px]"
                                                >
                                                    {{ $prop->name }}
                                                </a>
                                            @endforeach
                                            @if ($propCount > 2)
                                                <span class="text-[11px] text-stone-500">+{{ $propCount - 2 }}</span>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right font-semibold text-stone-900 font-mono tabular-nums whitespace-nowrap">
                                    {{ $u->role === 'CLIENT' ? Format::currency($ownerRevenue) : '-' }}
                                </td>
                                <td class="px-4 py-3 text-stone-500 text-xs whitespace-nowrap">{{ Format::date($u->created_at) }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex justify-end gap-1">
                                        <a
                                            href="{{ route('admin.users.edit', $u) }}"
                                            class="p-2 hover:bg-stone-100 rounded-lg transition-colors text-stone-500 hover:text-stone-900"
                                            title="Edit"
                                            aria-label="Edit user"
                                        >
                                            <i data-lucide="edit" class="h-4 w-4" aria-hidden="true"></i>
                                        </a>
                                        @if ($u->role !== 'ADMIN' && $u->id !== auth()->id())
                                            <form id="delete-user-{{ $u->id }}" method="POST" action="{{ route('admin.users.destroy', $u) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button
                                                    type="button"
                                                    x-data
                                                    @click="$store.confirm.ask({
                                                        title: {{ \Illuminate\Support\Js::from('Delete ' . $u->name . '?') }},
                                                        description: {{ \Illuminate\Support\Js::from($deleteDesc) }},
                                                        confirmText: 'Delete',
                                                        formId: 'delete-user-{{ $u->id }}'
                                                    })"
                                                    class="p-2 hover:bg-red-50 rounded-lg transition-colors cursor-pointer text-red-500 hover:text-red-700"
                                                    title="Delete"
                                                    aria-label="Delete user"
                                                >
                                                    <i data-lucide="trash-2" class="h-4 w-4" aria-hidden="true"></i>
                                                </button>
                                            </form>
                                        @else
                                            <div class="p-2 rounded-lg opacity-30 cursor-not-allowed" title="Cannot delete admin user">
                                                <i data-lucide="trash-2" class="h-4 w-4 text-stone-400" aria-hidden="true"></i>
                                            </div>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
