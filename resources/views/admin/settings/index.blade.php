@extends('layouts.dashboard')

@section('title', 'Settings | Elite Operates')

@section('content')
@php
    use App\Support\Format;
    $initialRate = (int) old('usd_rate', $usdRate);
@endphp

<div
    x-data="{
        usdRate: {{ $initialRate }},
        presets: [16000, 16500, 17000, 17500, 18000],
        isSubmitting: false,
        get numericRate() {
            const val = Number(this.usdRate || 0);
            return Number.isFinite(val) && val > 0 ? val : 0;
        },
        toUsd(idrAmount) {
            if (this.numericRate <= 0) return '$0.00';
            const usd = Math.round((idrAmount / this.numericRate) * 100) / 100;
            return '$' + usd.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },
        formatIdr(amount) {
            return new Intl.NumberFormat('id-ID').format(Number(amount || 0));
        }
    }"
    class="space-y-6 pb-10"
>
    {{-- Header --}}
    <header>
        <nav aria-label="Breadcrumb" class="flex items-center gap-1.5 text-xs font-medium text-stone-500 mb-2">
            <a href="{{ route('admin.dashboard') }}" class="hover:text-[#8B4513] transition-colors">Admin</a>
            <span aria-hidden="true">/</span>
            <span class="text-stone-800">Settings</span>
        </nav>
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-stone-900">System Settings</h1>
            <p class="text-sm text-stone-500 mt-0.5">Configure USD exchange rate and review server timezone configuration</p>
        </div>
    </header>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Left Column: Exchange Rate Form --}}
        <form
            method="POST"
            action="{{ route('admin.settings.update') }}"
            @submit="isSubmitting = true"
            class="lg:col-span-8 space-y-6"
        >
            @csrf
            @method('PUT')

            @if ($errors->any())
                <div class="p-3.5 text-sm text-red-700 bg-red-50 rounded-xl border border-red-200 flex items-start gap-2.5">
                    <i data-lucide="alert-triangle" class="h-4 w-4 text-red-600 mt-0.5 shrink-0" aria-hidden="true"></i>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <div class="rounded-xl bg-white border border-stone-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-stone-100 flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-semibold text-stone-900">USD Exchange Rate</h2>
                        <p class="text-xs text-stone-500 mt-0.5">Used to estimate USD equivalents across dashboards and reports</p>
                    </div>
                    <div class="p-2.5 rounded-xl bg-[#8B4513]/10 text-[#8B4513] shrink-0">
                        <i data-lucide="dollar-sign" class="h-5 w-5" aria-hidden="true"></i>
                    </div>
                </div>

                <div class="p-6 space-y-5">
                    {{-- Input --}}
                    <div class="space-y-1.5">
                        <label for="usd_rate" class="text-sm font-medium text-stone-700 block">
                            1 USD in IDR <span class="text-red-500">*</span>
                        </label>
                        <div class="relative flex items-center">
                            <span class="absolute left-4 text-sm font-semibold text-stone-500 pointer-events-none">Rp</span>
                            <input
                                id="usd_rate"
                                name="usd_rate"
                                type="number"
                                min="1000"
                                max="1000000"
                                step="1"
                                x-model.number="usdRate"
                                required
                                class="w-full h-11 pl-11 pr-20 text-sm font-mono font-semibold text-stone-900 bg-stone-50 border border-stone-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#8B4513]/40 focus:border-[#8B4513]/50 transition-colors tabular-nums"
                            >
                            <span class="absolute right-4 text-xs font-medium text-stone-400 pointer-events-none">/ USD</span>
                        </div>
                        <p class="text-xs text-stone-500">Enter whole IDR amount between Rp 1.000 and Rp 1.000.000</p>
                    </div>

                    {{-- Quick Presets --}}
                    <div class="space-y-2">
                        <span class="text-xs font-medium text-stone-500 block">Quick Presets</span>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="preset in presets" :key="preset">
                                <button
                                    type="button"
                                    @click="usdRate = preset"
                                    :class="numericRate === preset
                                        ? 'bg-[#8B4513] text-white border-[#8B4513] shadow-xs'
                                        : 'bg-stone-50 text-stone-700 border-stone-200 hover:border-[#8B4513]/40 hover:text-[#8B4513]'"
                                    class="h-8 px-3 rounded-lg border text-xs font-mono font-semibold transition-colors cursor-pointer tabular-nums"
                                    x-text="`Rp ${formatIdr(preset)}`"
                                ></button>
                            </template>
                        </div>
                    </div>

                    {{-- Live Conversion Preview --}}
                    <div class="rounded-xl bg-[#FDF8F3] border border-[#8B4513]/20 p-4 space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold uppercase tracking-wider text-[#8B4513]">Live Conversion Preview</span>
                            <span class="text-xs font-mono text-stone-600 tabular-nums" x-text="`Rate: Rp ${formatIdr(numericRate)} / USD`"></span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="rounded-lg bg-white border border-stone-200/80 p-3">
                                <p class="text-[11px] text-stone-500">Rp 1.000.000</p>
                                <p class="mt-0.5 text-sm font-bold text-stone-900 font-mono tabular-nums" x-text="toUsd(1000000)"></p>
                            </div>
                            <div class="rounded-lg bg-white border border-stone-200/80 p-3">
                                <p class="text-[11px] text-stone-500">Rp 10.000.000</p>
                                <p class="mt-0.5 text-sm font-bold text-stone-900 font-mono tabular-nums" x-text="toUsd(10000000)"></p>
                            </div>
                            <div class="rounded-lg bg-white border border-stone-200/80 p-3">
                                <p class="text-[11px] text-stone-500">Rp 100.000.000</p>
                                <p class="mt-0.5 text-sm font-bold text-[#8B4513] font-mono tabular-nums" x-text="toUsd(100000000)"></p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="px-6 py-4 bg-stone-50/70 border-t border-stone-100 flex items-center justify-between gap-3">
                    <span class="text-xs text-stone-500">
                        Current saved rate: <strong class="font-mono text-stone-800">{{ Format::currency($usdRate) }}</strong>
                    </span>
                    <button
                        type="submit"
                        :disabled="isSubmitting || numericRate < 1000"
                        class="inline-flex items-center justify-center h-10 px-5 text-sm font-semibold bg-gradient-to-r from-[#8B4513] to-[#A0522D] text-white rounded-lg shadow-sm hover:shadow-md transition-all disabled:opacity-70 cursor-pointer"
                    >
                        <span x-show="isSubmitting" x-cloak>Saving...</span>
                        <span x-show="!isSubmitting">Save Exchange Rate</span>
                    </button>
                </div>
            </div>
        </form>

        {{-- Right Column: System & Timezone Info --}}
        <aside class="lg:col-span-4 space-y-6">
            <div class="rounded-xl bg-white border border-stone-200 p-5 space-y-4">
                <div class="flex items-center gap-2.5">
                    <div class="p-2 rounded-lg bg-stone-100 text-stone-700">
                        <i data-lucide="clock" class="h-4 w-4" aria-hidden="true"></i>
                    </div>
                    <div>
                        <h2 class="text-sm font-semibold text-stone-900">System &amp; Timezone Info</h2>
                        <p class="text-xs text-stone-500">Runtime regional configuration</p>
                    </div>
                </div>

                <div class="space-y-3 pt-2 border-t border-stone-100 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-stone-500">Application Timezone</span>
                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-mono font-semibold">{{ $appTimezone }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-stone-500">Current Server Time</span>
                        <span class="font-mono font-medium text-stone-800">{{ $serverNow }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-stone-500">Last Rate Update</span>
                        <span class="font-mono text-stone-700">
                            {{ $usdSetting?->updated_at ? $usdSetting->updated_at->format('d M Y H:i') : 'Default' }}
                        </span>
                    </div>
                </div>
            </div>

            <div class="rounded-xl bg-white border border-stone-200 p-5 space-y-3">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-stone-500">Modules Using USD Rate</h2>
                <ul class="space-y-2.5 text-xs text-stone-600">
                    <li class="flex items-center gap-2">
                        <i data-lucide="check-circle-2" class="h-4 w-4 text-emerald-600 shrink-0" aria-hidden="true"></i>
                        <span>Owner Portal Revenue Card</span>
                    </li>
                    <li class="flex items-center gap-2">
                        <i data-lucide="check-circle-2" class="h-4 w-4 text-emerald-600 shrink-0" aria-hidden="true"></i>
                        <span>Admin Booking Form Live Summary</span>
                    </li>
                    <li class="flex items-center gap-2">
                        <i data-lucide="check-circle-2" class="h-4 w-4 text-emerald-600 shrink-0" aria-hidden="true"></i>
                        <span>Admin Sales Report Overview</span>
                    </li>
                </ul>
            </div>
        </aside>
    </div>
</div>
@endsection
