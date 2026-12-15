@extends('layouts.dashboard')

@section('title', 'Properties | Elite Operates')

@section('content')
@php
    use App\Support\Format;
    $hasActiveFilters = $search !== '' || ($ownerFilter !== '' && $ownerFilter !== 'all');
@endphp

<div x-data="{ viewMode: 'table' }" class="space-y-6 pb-10">
    {{-- Breadcrumb + Page Header --}}
    <header class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <nav aria-label="Breadcrumb" class="flex items-center gap-1.5 text-xs font-medium text-stone-500 mb-1">
                <a href="{{ route('admin.dashboard') }}" class="hover:text-[#8B4513] transition-colors">Admin</a>
                <span aria-hidden="true">/</span>
                <span class="text-stone-800">Properties</span>
            </nav>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-stone-900">Properties</h1>
            <p class="mt-0.5 text-sm text-stone-600">
                @if ($hasActiveFilters)
                    Showing {{ $properties->total() }} of {{ $totalCount }} properties
                @else
                    Manage villa &amp; apartment portfolio across {{ $totalOwnersCount }} owners
                @endif
            </p>
        </div>

        <a
            href="{{ route('admin.properties.create') }}"
            class="inline-flex items-center gap-2 h-10 px-4 rounded-lg bg-gradient-to-r from-[#8B4513] to-[#A0522D] text-sm font-semibold text-white shadow-sm hover:shadow-md hover:from-[#7a3c11] hover:to-[#8B4513] transition-all self-start focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#8B4513] focus-visible:ring-offset-2"
        >
            <i data-lucide="plus" class="h-4 w-4" aria-hidden="true"></i>
            <span>Add Property</span>
        </a>
    </header>

    {{-- 4-Card KPI Strip --}}
    <section aria-label="Property portfolio summary" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="rounded-xl bg-white border border-stone-200 border-t-[3px] border-t-[#8B4513] p-4 sm:p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Total Properties</p>
                    <p class="mt-1.5 text-2xl font-bold text-stone-900 font-mono tabular-nums">{{ $totalCount }}</p>
                    <p class="mt-1 text-xs text-stone-500">Active listings</p>
                </div>
                <div class="p-2 rounded-lg bg-[#8B4513]/10 text-[#8B4513] shrink-0">
                    <i data-lucide="building-2" class="h-5 w-5" aria-hidden="true"></i>
                </div>
            </div>
        </div>

        <div class="rounded-xl bg-white border border-stone-200 p-4 sm:p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Active Owners</p>
                    <p class="mt-1.5 text-2xl font-bold text-stone-900 font-mono tabular-nums">{{ $totalOwnersCount }}</p>
                    <p class="mt-1 text-xs text-stone-500">Client accounts assigned</p>
                </div>
                <div class="p-2 rounded-lg bg-stone-100 text-[#8B4513] shrink-0">
                    <i data-lucide="users" class="h-5 w-5" aria-hidden="true"></i>
                </div>
            </div>
        </div>

        <div class="rounded-xl bg-white border border-stone-200 p-4 sm:p-5">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Total Bookings</p>
                    <p class="mt-1.5 text-2xl font-bold text-stone-900 font-mono tabular-nums">{{ $totalPropertyBookings }}</p>
                    <p class="mt-1 text-xs text-stone-500">Across all properties</p>
                </div>
                <div class="p-2 rounded-lg bg-amber-50 text-[#A0522D] shrink-0">
                    <i data-lucide="calendar-days" class="h-5 w-5" aria-hidden="true"></i>
                </div>
            </div>
        </div>

        <div class="rounded-xl bg-white border border-stone-200 p-4 sm:p-5">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">Portfolio Revenue</p>
                    <p class="mt-1.5 text-2xl font-bold text-stone-900 font-mono tabular-nums truncate">
                        {{ Format::currencyCompact($totalPortfolioRevenue) }}
                    </p>
                    <p class="mt-1 text-xs text-stone-500">Completed stays</p>
                </div>
                <div class="p-2 rounded-lg bg-emerald-50 text-emerald-700 shrink-0">
                    <i data-lucide="wallet" class="h-5 w-5" aria-hidden="true"></i>
                </div>
            </div>
        </div>
    </section>

    {{-- Filter & View Switcher Toolbar --}}
    <div class="rounded-xl bg-white border border-stone-200 p-4">
        <form method="GET" action="{{ route('admin.properties.index') }}" class="flex flex-col lg:flex-row lg:items-center gap-3">
            <div class="relative flex-1">
                <i data-lucide="search" class="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-stone-400" aria-hidden="true"></i>
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Search property name, address, or owner..."
                    class="w-full h-10 pl-10 pr-4 text-sm bg-stone-50 border border-stone-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#8B4513]/40 focus:border-[#8B4513]/50 transition-colors placeholder:text-stone-400"
                >
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <select
                    name="owner"
                    onchange="this.form.submit()"
                    aria-label="Filter by owner"
                    class="h-10 px-3 text-sm bg-stone-50 border border-stone-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#8B4513]/40 focus:border-[#8B4513]/50 transition-colors"
                >
                    <option value="all">All Owners</option>
                    @foreach ($owners as $owner)
                        <option value="{{ $owner->id }}" @selected($ownerFilter === $owner->id)>{{ $owner->name }}</option>
                    @endforeach
                </select>

                <button
                    type="submit"
                    class="h-10 px-4 text-sm font-medium bg-stone-900 text-white rounded-lg hover:bg-stone-800 transition-colors cursor-pointer"
                >
                    Filter
                </button>

                @if ($hasActiveFilters)
                    <a
                        href="{{ route('admin.properties.index') }}"
                        class="h-10 px-3 text-sm text-stone-600 hover:text-stone-900 bg-stone-100 rounded-lg inline-flex items-center gap-1 transition-colors"
                    >
                        <i data-lucide="x" class="h-4 w-4" aria-hidden="true"></i>
                        <span>Clear</span>
                    </a>
                @endif

                {{-- Table / Grid View Toggle --}}
                <div class="inline-flex items-center bg-stone-100 rounded-lg p-1 ml-auto" role="group" aria-label="View mode">
                    <button
                        type="button"
                        @click="viewMode = 'table'; $nextTick(() => window.refreshLucideIcons())"
                        :aria-pressed="viewMode === 'table'"
                        :class="viewMode === 'table' ? 'bg-white text-[#8B4513] shadow-xs' : 'text-stone-500 hover:text-stone-800'"
                        class="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-xs font-semibold rounded-md transition-all cursor-pointer"
                        title="Table view"
                    >
                        <i data-lucide="list" class="h-3.5 w-3.5" aria-hidden="true"></i>
                        <span class="hidden sm:inline">Table</span>
                    </button>
                    <button
                        type="button"
                        @click="viewMode = 'grid'; $nextTick(() => window.refreshLucideIcons())"
                        :aria-pressed="viewMode === 'grid'"
                        :class="viewMode === 'grid' ? 'bg-white text-[#8B4513] shadow-xs' : 'text-stone-500 hover:text-stone-800'"
                        class="inline-flex items-center gap-1.5 px-2.5 py-1.5 text-xs font-semibold rounded-md transition-all cursor-pointer"
                        title="Grid view"
                    >
                        <i data-lucide="grid-2x2" class="h-3.5 w-3.5" aria-hidden="true"></i>
                        <span class="hidden sm:inline">Grid</span>
                    </button>
                </div>
            </div>
        </form>
    </div>

    @if ($properties->isEmpty())
        <div class="flex flex-col items-center justify-center py-16 text-stone-500 bg-white rounded-xl border border-stone-200">
            <div class="w-12 h-12 rounded-full bg-stone-100 flex items-center justify-center mb-3">
                <i data-lucide="building-2" class="h-6 w-6 text-stone-400" aria-hidden="true"></i>
            </div>
            <p class="font-semibold text-stone-800">No properties found</p>
            <p class="text-sm text-stone-500 mt-1">Try adjusting your search or add a new property</p>
        </div>
    @else
        {{-- Table View --}}
        <div x-show="viewMode === 'table'" class="overflow-hidden rounded-xl border border-stone-200 bg-white">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-stone-100 bg-stone-50/90">
                            <th class="px-4 py-3 text-left text-xs font-semibold text-stone-600 uppercase tracking-wide">Property</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-stone-600 uppercase tracking-wide">Owners</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold text-stone-600 uppercase tracking-wide">Bookings</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-stone-600 uppercase tracking-wide">Revenue</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-stone-600 uppercase tracking-wide">Created</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold text-stone-600 uppercase tracking-wide">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($properties as $property)
                            @php
                                $thumbUrl = $property->thumbnailUrl();
                                $assignedOwners = $property->owners->isNotEmpty()
                                    ? $property->owners
                                    : ($property->owner ? collect([$property->owner]) : collect());
                                $primaryOwner = $assignedOwners->first();
                                $ownerName = $primaryOwner?->name ?? 'Unassigned';
                                $extraOwnersCount = max(0, $assignedOwners->count() - 1);
                                $ownerInitials = collect(explode(' ', trim($ownerName)))
                                    ->filter()->take(2)->map(fn ($p) => strtoupper(mb_substr($p, 0, 1)))->implode('') ?: 'O';
                            @endphp
                            <tr class="hover:bg-stone-50/70 transition-colors">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3.5">
                                        @if ($thumbUrl)
                                            <img
                                                src="{{ $thumbUrl }}"
                                                alt="{{ $property->name }}"
                                                class="w-16 h-11 rounded-lg object-cover border border-stone-200 shrink-0"
                                            >
                                        @else
                                            <div class="w-16 h-11 bg-stone-100 border border-stone-200 rounded-lg flex items-center justify-center text-stone-400 shrink-0">
                                                <i data-lucide="building-2" class="h-4 w-4" aria-hidden="true"></i>
                                            </div>
                                        @endif
                                        <div class="min-w-0">
                                            <a href="{{ route('admin.properties.edit', $property) }}" class="font-semibold text-stone-900 hover:text-[#8B4513] transition-colors block truncate">
                                                {{ $property->name }}
                                            </a>
                                            <div class="flex items-center gap-1 text-xs text-stone-500 mt-0.5 max-w-[260px]">
                                                <i data-lucide="map-pin" class="h-3 w-3 shrink-0 text-stone-400" aria-hidden="true"></i>
                                                <span class="truncate">{{ $property->address }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-7 h-7 rounded-full bg-[#8B4513]/10 text-[#8B4513] text-[10px] font-bold flex items-center justify-center shrink-0">
                                            {{ $ownerInitials }}
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5">
                                                <span class="text-stone-900 font-medium text-xs truncate">{{ $ownerName }}</span>
                                                @if ($extraOwnersCount > 0)
                                                    <span class="px-1.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-semibold shrink-0" title="{{ $assignedOwners->pluck('name')->implode(', ') }}">
                                                        +{{ $extraOwnersCount }}
                                                    </span>
                                                @endif
                                            </div>
                                            @if ($extraOwnersCount > 0)
                                                <div class="text-[11px] text-stone-500 truncate max-w-[200px]">{{ $assignedOwners->skip(1)->pluck('name')->implode(', ') }}</div>
                                            @else
                                                <div class="text-[11px] text-stone-500">{{ $primaryOwner?->email ?? '' }}</div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <a
                                        href="{{ route('admin.bookings.index', ['property' => $property->id]) }}"
                                        class="inline-flex items-center gap-1 rounded-full bg-stone-100 hover:bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-stone-700 hover:text-[#8B4513] transition-colors tabular-nums"
                                        title="View bookings for {{ $property->name }}"
                                    >
                                        {{ $property->bookings_count ?? 0 }}
                                    </a>
                                </td>
                                <td class="px-4 py-3 text-right font-semibold text-stone-900 font-mono tabular-nums whitespace-nowrap">
                                    {{ Format::currency($property->completed_revenue ?? 0) }}
                                </td>
                                <td class="px-4 py-3 text-stone-500 text-xs whitespace-nowrap">{{ Format::date($property->created_at) }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex justify-end gap-1">
                                        <a
                                            href="{{ route('admin.bookings.index', ['property' => $property->id]) }}"
                                            class="p-2 hover:bg-stone-100 rounded-lg transition-colors text-stone-500 hover:text-[#8B4513]"
                                            title="View Bookings"
                                            aria-label="View Bookings"
                                        >
                                            <i data-lucide="calendar-days" class="h-4 w-4" aria-hidden="true"></i>
                                        </a>
                                        <a
                                            href="{{ route('admin.properties.edit', $property) }}"
                                            class="p-2 hover:bg-stone-100 rounded-lg transition-colors text-stone-500 hover:text-stone-900"
                                            title="Edit Property"
                                            aria-label="Edit Property"
                                        >
                                            <i data-lucide="edit" class="h-4 w-4" aria-hidden="true"></i>
                                        </a>
                                        <form id="delete-property-{{ $property->id }}" method="POST" action="{{ route('admin.properties.destroy', $property) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="button"
                                                @click="$store.confirm.ask({
                                                    title: 'Delete Property',
                                                    description: 'Are you sure you want to delete this property? This will also delete all associated bookings. This action cannot be undone.',
                                                    confirmText: 'Delete',
                                                    formId: 'delete-property-{{ $property->id }}'
                                                })"
                                                class="p-2 hover:bg-red-50 rounded-lg transition-colors cursor-pointer text-red-500 hover:text-red-700"
                                                title="Delete Property"
                                                aria-label="Delete Property"
                                            >
                                                <i data-lucide="trash-2" class="h-4 w-4" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Grid View --}}
        <div x-show="viewMode === 'grid'" x-cloak class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($properties as $property)
                @php
                    $thumbUrl = $property->thumbnailUrl();
                    $gridOwnersText = $property->owners->isNotEmpty()
                        ? $property->owners->pluck('name')->implode(', ')
                        : ($property->owner?->name ?? '-');
                @endphp
                <div class="rounded-xl bg-white border border-stone-200 overflow-hidden transition-all duration-200 hover:shadow-md hover:border-stone-300 flex flex-col">
                    <div class="aspect-video relative bg-stone-100">
                        @if ($thumbUrl)
                            <img src="{{ $thumbUrl }}" alt="{{ $property->name }}" class="w-full h-full object-cover">
                        @else
                            <div class="flex flex-col items-center justify-center h-full text-stone-400">
                                <i data-lucide="building-2" class="h-10 w-10 mb-1.5" aria-hidden="true"></i>
                                <span class="text-xs">No Photo</span>
                            </div>
                        @endif
                        <div class="absolute top-3 right-3 px-2.5 py-1 rounded-full bg-white/95 backdrop-blur-xs text-[11px] font-semibold text-stone-800 shadow-xs tabular-nums">
                            {{ $property->bookings_count ?? 0 }} bookings
                        </div>
                    </div>

                    <div class="p-4 flex-1 flex flex-col justify-between gap-3">
                        <div>
                            <h3 class="font-semibold text-stone-900 text-base truncate">{{ $property->name }}</h3>
                            <p class="mt-1 text-xs text-stone-500 line-clamp-2 flex items-start gap-1">
                                <i data-lucide="map-pin" class="h-3.5 w-3.5 shrink-0 text-stone-400 mt-0.5" aria-hidden="true"></i>
                                <span>{{ $property->address }}</span>
                            </p>
                        </div>

                        <div class="pt-3 border-t border-stone-100 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-[11px] text-stone-500 truncate">Owners: <span class="font-medium text-stone-800">{{ $gridOwnersText }}</span></p>
                                <p class="text-xs font-bold text-[#8B4513] font-mono tabular-nums mt-0.5">
                                    {{ Format::currencyCompact($property->completed_revenue ?? 0) }}
                                </p>
                            </div>
                            <div class="flex items-center gap-1 shrink-0">
                                <a
                                    href="{{ route('admin.properties.edit', $property) }}"
                                    class="p-2 rounded-lg border border-stone-200 hover:bg-stone-50 text-stone-600 transition-colors"
                                    title="Edit"
                                >
                                    <i data-lucide="edit" class="h-3.5 w-3.5" aria-hidden="true"></i>
                                </a>
                                <button
                                    type="button"
                                    @click="$store.confirm.ask({
                                        title: 'Delete Property',
                                        description: 'Are you sure you want to delete this property? This will also delete all associated bookings. This action cannot be undone.',
                                        confirmText: 'Delete',
                                        formId: 'delete-property-{{ $property->id }}'
                                    })"
                                    class="p-2 rounded-lg border border-stone-200 hover:bg-red-50 text-red-500 transition-colors cursor-pointer"
                                    title="Delete"
                                >
                                    <i data-lucide="trash-2" class="h-3.5 w-3.5" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="pt-1">
            {{ $properties->links() }}
        </div>
    @endif
</div>
@endsection
