@extends('layouts.dashboard')

@section('title', ($property ? 'Edit Property' : 'Add Property') . ' | Elite Operates')

@section('content')
@php
    use App\Support\Format;
    $existingUrl = $property?->thumbnailUrl();
    $ownersMap = $users->pluck('name', 'id')->all();
    $ownersList = $users->map(fn ($u) => [
        'id' => $u->id,
        'name' => $u->name,
        'email' => $u->email,
    ])->values()->all();

    $defaultOwnerIds = $property
        ? ($property->owners->pluck('id')->all() ?: ($property->owner_id ? [$property->owner_id] : []))
        : [];
    $initialOwnerIds = array_values(array_unique(array_filter((array) old('owner_ids', $defaultOwnerIds))));
@endphp

<div
    x-data="propertyForm({
        existingUrl: {{ $existingUrl ? \Illuminate\Support\Js::from($existingUrl) : 'null' }},
        name: {{ \Illuminate\Support\Js::from(old('name', $property?->name ?? '')) }},
        address: {{ \Illuminate\Support\Js::from(old('address', $property?->address ?? '')) }},
        ownerIds: {{ \Illuminate\Support\Js::from($initialOwnerIds) }},
        ownersList: {{ \Illuminate\Support\Js::from($ownersList) }},
        ownersMap: {{ \Illuminate\Support\Js::from($ownersMap) }}
    })"
    class="space-y-6 pb-10"
>
    {{-- Header --}}
    <header>
        <nav aria-label="Breadcrumb" class="flex items-center gap-1.5 text-xs font-medium text-stone-500 mb-2">
            <a href="{{ route('admin.dashboard') }}" class="hover:text-[#8B4513] transition-colors">Admin</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('admin.properties.index') }}" class="hover:text-[#8B4513] transition-colors">Properties</a>
            <span aria-hidden="true">/</span>
            <span class="text-stone-800">{{ $property ? 'Edit' : 'Add Property' }}</span>
        </nav>
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-stone-900">{{ $property ? 'Edit Property' : 'Add Property' }}</h1>
                <p class="text-sm text-stone-500 mt-0.5">{{ $property ? 'Update property profile, assigned client owners, and cover photo' : 'Create a new property listing and connect it to one or more client owners' }}</p>
            </div>
            <a
                href="{{ route('admin.properties.index') }}"
                class="inline-flex items-center gap-1.5 h-9 px-3.5 text-xs font-medium rounded-lg border border-stone-200 bg-white text-stone-700 hover:bg-stone-50 transition-colors self-start"
            >
                <i data-lucide="arrow-left" class="h-3.5 w-3.5" aria-hidden="true"></i>
                <span>Back to Properties</span>
            </a>
        </div>
    </header>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Left Column: Form --}}
        <form
            method="POST"
            action="{{ $property ? route('admin.properties.update', $property) : route('admin.properties.store') }}"
            enctype="multipart/form-data"
            @submit="isSubmitting = true"
            class="lg:col-span-8 space-y-6"
        >
            @csrf
            @if ($property)
                @method('PUT')
            @endif

            @if ($errors->any())
                <div class="p-3.5 text-sm text-red-700 bg-red-50 rounded-xl border border-red-200 flex items-start gap-2.5">
                    <i data-lucide="alert-triangle" class="h-4 w-4 text-red-600 mt-0.5 shrink-0" aria-hidden="true"></i>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            {{-- Section 1: Basic Info --}}
            <div class="rounded-xl bg-white border border-stone-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-stone-100">
                    <h2 class="text-base font-semibold text-stone-900">Property Information</h2>
                    <p class="text-xs text-stone-500 mt-0.5">Name, location address, and assigned client owner</p>
                </div>

                <div class="p-6 space-y-5">
                    <div class="space-y-1.5">
                        <label for="name" class="text-sm font-medium text-stone-700 block">
                            Property Name <span class="text-red-500">*</span>
                        </label>
                        <input
                            id="name"
                            name="name"
                            type="text"
                            x-model="name"
                            required
                            minlength="2"
                            class="w-full h-11 px-4 text-sm bg-stone-50 border border-stone-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#8B4513]/40 focus:border-[#8B4513]/50 transition-colors placeholder:text-stone-400"
                            placeholder="e.g., Beach Villa Sulawesi"
                        >
                    </div>

                    <div class="space-y-1.5">
                        <label for="address" class="text-sm font-medium text-stone-700 block">
                            Address <span class="text-red-500">*</span>
                        </label>
                        <textarea
                            id="address"
                            name="address"
                            rows="3"
                            x-model="address"
                            required
                            class="w-full px-4 py-3 text-sm bg-stone-50 border border-stone-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#8B4513]/40 focus:border-[#8B4513]/50 transition-colors placeholder:text-stone-400 resize-none"
                            placeholder="Full street address & area"
                        >{{ old('address', $property?->address) }}</textarea>
                    </div>

                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <label class="text-sm font-medium text-stone-700 block">
                                Client Owners <span class="text-red-500">*</span>
                            </label>
                            <span class="text-xs font-medium text-stone-500 tabular-nums" x-text="`${ownerIds.length} selected`"></span>
                        </div>

                        {{-- Hidden Inputs submitted with form --}}
                        <template x-for="id in ownerIds" :key="`hidden-owner-${id}`">
                            <input type="hidden" name="owner_ids[]" :value="id">
                        </template>
                        <input type="hidden" name="owner_id" :value="ownerIds[0] || ''">

                        {{-- Selected Owner Chips --}}
                        <div x-show="selectedOwners.length > 0" x-cloak class="flex flex-wrap gap-2">
                            <template x-for="(owner, idx) in selectedOwners" :key="`chip-${owner.id}`">
                                <span class="inline-flex items-center gap-1.5 pl-3 pr-1.5 py-1 rounded-full bg-[#8B4513]/10 text-[#8B4513] border border-[#8B4513]/20 text-xs font-semibold">
                                    <span x-text="owner.name"></span>
                                    <span x-show="idx === 0" class="px-1.5 py-0.5 rounded-full bg-[#8B4513] text-white text-[10px] font-semibold">Primary</span>
                                    <button
                                        type="button"
                                        @click="removeOwner(owner.id)"
                                        class="w-5 h-5 rounded-full inline-flex items-center justify-center hover:bg-[#8B4513]/20 transition-colors cursor-pointer"
                                        :aria-label="`Remove ${owner.name}`"
                                    >
                                        <i data-lucide="x" class="h-3 w-3" aria-hidden="true"></i>
                                    </button>
                                </span>
                            </template>
                        </div>

                        {{-- Multi-Owner Search + Checkboxes --}}
                        <div class="rounded-xl border border-stone-200 bg-stone-50/70 overflow-hidden">
                            <div class="p-2.5 border-b border-stone-200/80 bg-white relative">
                                <i data-lucide="search" class="h-4 w-4 text-stone-400 absolute left-5 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true"></i>
                                <input
                                    type="text"
                                    x-model="ownerSearch"
                                    placeholder="Search client owner by name or email..."
                                    class="w-full h-9 pl-8 pr-3 text-sm bg-stone-50 border border-stone-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#8B4513]/30 focus:border-[#8B4513]/40 placeholder:text-stone-400"
                                >
                            </div>

                            <div class="max-h-60 overflow-y-auto divide-y divide-stone-100">
                                <template x-for="owner in filteredOwners" :key="`pick-${owner.id}`">
                                    <button
                                        type="button"
                                        @click="toggleOwner(owner.id)"
                                        :aria-pressed="isOwnerSelected(owner.id)"
                                        :class="isOwnerSelected(owner.id) ? 'bg-[#FDF8F3]' : 'bg-white hover:bg-stone-50'"
                                        class="w-full px-3.5 py-2.5 flex items-center justify-between gap-3 text-left transition-colors cursor-pointer"
                                    >
                                        <div class="min-w-0">
                                            <p class="text-sm font-medium text-stone-900 truncate" x-text="owner.name"></p>
                                            <p class="text-xs text-stone-500 truncate" x-text="owner.email"></p>
                                        </div>

                                        <span
                                            :class="isOwnerSelected(owner.id)
                                                ? 'bg-[#8B4513] border-[#8B4513] text-white'
                                                : 'bg-white border-stone-300 text-transparent'"
                                            class="w-5 h-5 rounded-md border flex items-center justify-center shrink-0 transition-colors"
                                            aria-hidden="true"
                                        >
                                            <i data-lucide="check" class="h-3.5 w-3.5"></i>
                                        </span>
                                    </button>
                                </template>

                                <template x-if="filteredOwners.length === 0">
                                    <div class="py-6 px-4 text-center text-xs text-stone-500 bg-white">
                                        No client owners match "<span x-text="ownerSearch"></span>"
                                    </div>
                                </template>
                            </div>
                        </div>

                        <p x-show="ownerIds.length === 0" class="text-xs text-amber-700">
                            Select at least one client owner to connect this property.
                        </p>
                        @error('owner_ids')
                            <p class="text-xs text-red-600">{{ $message }}</p>
                        @enderror
                        @error('owner_id')
                            <p class="text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            {{-- Section 2: Cover Photo Upload --}}
            <div class="rounded-xl bg-white border border-stone-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-stone-100">
                    <h2 class="text-base font-semibold text-stone-900">Property Photo</h2>
                    <p class="text-xs text-stone-500 mt-0.5">Displayed on admin portfolio &amp; client portal cards</p>
                </div>

                <div class="p-6 space-y-4">
                    <label
                        for="thumbnail"
                        class="flex flex-col items-center justify-center px-6 py-6 border-2 border-dashed border-stone-300 rounded-xl bg-stone-50/70 hover:bg-amber-50/40 hover:border-[#8B4513]/50 transition-colors cursor-pointer text-center"
                    >
                        <div class="w-10 h-10 rounded-full bg-[#8B4513]/10 text-[#8B4513] flex items-center justify-center mb-2.5">
                            <i data-lucide="image-plus" class="h-5 w-5" aria-hidden="true"></i>
                        </div>
                        <span class="text-sm font-semibold text-stone-800">Click to choose a photo</span>
                        <span class="text-xs text-stone-500 mt-1">JPG, PNG, WebP, GIF, AVIF &bull; Auto-optimized for upload</span>
                        <input
                            id="thumbnail"
                            name="thumbnail"
                            type="file"
                            accept="image/*"
                            @change="handleFile($event)"
                            class="sr-only"
                        >
                    </label>

                    <input type="hidden" name="remove_thumbnail" :value="removeThumbnail ? '1' : '0'">

                    @error('thumbnail')
                        <p class="text-xs text-red-600">{{ $message }}</p>
                    @enderror

                    <template x-if="clientError">
                        <p class="text-xs text-red-600" x-text="clientError"></p>
                    </template>

                    <template x-if="uploadNote">
                        <p class="text-xs font-medium" :class="isOptimizing ? 'text-amber-700' : 'text-emerald-700'" x-text="uploadNote"></p>
                    </template>

                    @if ($property?->thumbnail_path && ! $existingUrl)
                        <p class="text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">
                            Legacy thumbnail file ({{ $property->thumbnail_path }}) was not found in local storage. Upload a new photo to replace it.
                        </p>
                    @endif

                    <template x-if="preview">
                        <div class="flex items-center justify-between gap-4 p-3 rounded-lg bg-stone-50 border border-stone-200">
                            <div class="flex items-center gap-3">
                                <img :src="preview" alt="Preview" class="w-20 h-14 object-cover rounded-lg border border-stone-200">
                                <div>
                                    <p class="text-xs font-semibold text-stone-800">Current Thumbnail Preview</p>
                                    <p class="text-[11px] text-stone-500">Shown across property cards</p>
                                </div>
                            </div>
                            @if ($property)
                                <button
                                    type="button"
                                    @click="clearPhoto()"
                                    class="px-3 py-1.5 text-xs font-medium text-red-600 hover:bg-red-50 rounded-lg transition-colors cursor-pointer"
                                >
                                    Remove photo
                                </button>
                            @endif
                        </div>
                    </template>
                </div>
            </div>

            {{-- Form Actions --}}
            <div class="flex items-center gap-3">
                <button
                    type="submit"
                    :disabled="isOptimizing || isSubmitting || ownerIds.length === 0"
                    class="inline-flex items-center justify-center h-11 px-6 text-sm font-semibold bg-gradient-to-r from-[#8B4513] to-[#A0522D] text-white rounded-lg shadow-sm hover:shadow-md transition-all disabled:opacity-70 disabled:cursor-not-allowed cursor-pointer"
                >
                    <span x-show="isOptimizing" x-cloak>Optimizing photo...</span>
                    <span x-show="!isOptimizing && isSubmitting" x-cloak>Saving...</span>
                    <span x-show="!isOptimizing && !isSubmitting">{{ $property ? 'Update Property' : 'Create Property' }}</span>
                </button>
                <a
                    href="{{ route('admin.properties.index') }}"
                    class="inline-flex items-center justify-center h-11 px-6 text-sm font-medium border border-stone-200 bg-white text-stone-700 rounded-lg hover:bg-stone-50 transition-colors"
                >
                    Cancel
                </a>
            </div>
        </form>

        {{-- Right Column: Live Client Card Preview + Performance --}}
        <aside class="lg:col-span-4 space-y-6">
            <div class="rounded-xl bg-white border border-stone-200 p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-stone-500">Live Card Preview</h2>
                    <span class="text-[11px] text-stone-400">Client Portal</span>
                </div>

                <div class="rounded-xl bg-white border border-stone-200 overflow-hidden shadow-xs">
                    <div class="aspect-video relative bg-stone-100">
                        <template x-if="preview">
                            <img :src="preview" alt="Live property preview" class="w-full h-full object-cover">
                        </template>
                        <template x-if="!preview">
                            <div class="flex flex-col items-center justify-center h-full text-stone-400">
                                <i data-lucide="building-2" class="h-10 w-10 mb-1.5" aria-hidden="true"></i>
                                <span class="text-xs">No Image</span>
                            </div>
                        </template>
                    </div>
                    <div class="p-4">
                        <h3 class="font-semibold text-stone-900 truncate" x-text="name || 'Property Name'"></h3>
                        <p class="mt-1 text-xs text-stone-500 line-clamp-2" x-text="address || 'Property address will appear here'"></p>
                        <p class="mt-2.5 pt-2.5 border-t border-stone-100 text-[11px] text-stone-500">
                            <span x-text="selectedOwners.length > 1 ? 'Owners:' : 'Owner:'"></span>
                            <span class="font-medium text-stone-800" x-text="selectedOwnerName"></span>
                        </p>
                    </div>
                </div>
            </div>

            @if ($property)
                <div class="rounded-xl bg-white border border-stone-200 p-5 space-y-3">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-stone-500">Property Stats</h2>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="rounded-lg bg-stone-50 p-3 border border-stone-100">
                            <p class="text-[11px] text-stone-500">Total Bookings</p>
                            <p class="mt-1 text-lg font-bold text-stone-900 font-mono tabular-nums">{{ $property->bookings_count ?? 0 }}</p>
                        </div>
                        <div class="rounded-lg bg-stone-50 p-3 border border-stone-100">
                            <p class="text-[11px] text-stone-500">Completed Rev.</p>
                            <p class="mt-1 text-sm font-bold text-[#8B4513] font-mono tabular-nums">{{ Format::currencyCompact($propertyRevenue) }}</p>
                        </div>
                    </div>
                    <a
                        href="{{ route('admin.bookings.index', ['property' => $property->id]) }}"
                        class="inline-flex items-center justify-center gap-1.5 w-full h-9 text-xs font-semibold rounded-lg border border-stone-200 text-stone-700 hover:bg-stone-50 transition-colors"
                    >
                        <span>View Property Bookings</span>
                        <i data-lucide="arrow-right" class="h-3.5 w-3.5" aria-hidden="true"></i>
                    </a>
                </div>
            @endif
        </aside>
    </div>
</div>
@endsection
