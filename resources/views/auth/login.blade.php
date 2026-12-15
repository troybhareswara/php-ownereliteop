@extends('layouts.app')

@section('title', 'Sign In | Elite Operates')

@section('body')
@php
    $initialLockout = session('lockout_seconds');
    $remainingAttempts = session('remaining_attempts');
@endphp

<div
    x-data="{
        showPassword: false,
        isLoading: false,
        lockoutTime: {{ $initialLockout ? (int) $initialLockout : 'null' }},
        init() {
            if (this.lockoutTime !== null && this.lockoutTime > 0) {
                const timer = setInterval(() => {
                    if (this.lockoutTime <= 1) {
                        this.lockoutTime = null;
                        clearInterval(timer);
                    } else {
                        this.lockoutTime--;
                    }
                }, 1000);
            }
        },
        formatTime(seconds) {
            const mins = Math.floor(seconds / 60);
            const secs = seconds % 60;
            return `${mins}:${secs.toString().padStart(2, '0')}`;
        },
        get isLockedOut() {
            return this.lockoutTime !== null && this.lockoutTime > 0;
        }
    }"
    class="min-h-screen bg-stone-50 flex items-center justify-center p-4 relative"
>
    {{-- Subtle background pattern --}}
    <div
        class="absolute inset-0 opacity-[0.02] pointer-events-none"
        style="background-image: url(&quot;data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23000' fill-opacity='1'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E&quot;);"
    ></div>

    <div class="relative w-full max-w-sm">
        {{-- Logo --}}
        <div class="flex justify-center mb-8">
            <div class="relative w-16 h-16">
                <img
                    src="{{ asset('images/logo.webp') }}"
                    alt="Elite Operates"
                    class="w-16 h-16 object-contain"
                >
            </div>
        </div>

        {{-- Card --}}
        <div class="bg-white rounded-2xl shadow-sm border border-stone-200 overflow-hidden">
            <div class="h-1.5 bg-gradient-to-r from-[#8B4513] to-[#A0522D]" aria-hidden="true"></div>
            {{-- Header --}}
            <div class="px-6 sm:px-8 pt-7 pb-5 text-center border-b border-stone-100">
                <h1 class="text-xl font-semibold text-stone-900">Welcome Back</h1>
                <p class="mt-1 text-sm text-stone-500">Sign in to your account</p>
            </div>

            {{-- Form --}}
            <div class="p-6 sm:p-8">
                <form method="POST" action="{{ route('login.attempt') }}" @submit="isLoading = true" class="space-y-5">
                    @csrf

                    {{-- Error --}}
                    @if ($errors->any())
                        <div class="p-3 text-sm text-red-600 bg-red-50 rounded-lg border border-red-100 flex items-start gap-2">
                            <i data-lucide="alert-triangle" class="h-4 w-4 mt-0.5 shrink-0"></i>
                            <span>{{ $errors->first() }}</span>
                        </div>
                    @endif

                    {{-- Lockout Warning --}}
                    <template x-if="isLockedOut">
                        <div class="p-3 text-sm text-amber-700 bg-amber-50 rounded-lg border border-amber-200 flex items-center gap-2">
                            <i data-lucide="loader-2" class="h-4 w-4 mt-0.5 animate-spin shrink-0"></i>
                            <span>Account locked. Try again in <strong x-text="formatTime(lockoutTime)"></strong></span>
                        </div>
                    </template>

                    {{-- Email --}}
                    <div class="space-y-1.5">
                        <label for="email" class="text-sm font-medium text-stone-700 block">Email</label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            inputmode="email"
                            autocomplete="email"
                            value="{{ old('email') }}"
                            :disabled="isLockedOut"
                            required
                            autofocus
                            class="w-full h-12 px-4 text-base sm:text-sm bg-stone-50 border border-stone-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#A0522D]/40 focus:border-[#A0522D]/50 transition-colors placeholder:text-stone-400 disabled:opacity-50 disabled:cursor-not-allowed"
                            placeholder="Enter your email"
                        >
                    </div>

                    {{-- Password --}}
                    <div class="space-y-1.5">
                        <label for="password" class="text-sm font-medium text-stone-700 block">Password</label>
                        <div class="relative">
                            <input
                                id="password"
                                name="password"
                                :type="showPassword ? 'text' : 'password'"
                                autocomplete="current-password"
                                :disabled="isLockedOut"
                                required
                                class="w-full h-12 pl-4 pr-12 text-base sm:text-sm bg-stone-50 border border-stone-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-[#A0522D]/40 focus:border-[#A0522D]/50 transition-colors placeholder:text-stone-400 disabled:opacity-50 disabled:cursor-not-allowed"
                                placeholder="Enter your password"
                            >
                            <button
                                type="button"
                                @click="showPassword = !showPassword"
                                :disabled="isLockedOut"
                                class="absolute right-1 top-1/2 -translate-y-1/2 min-h-[44px] min-w-[44px] flex items-center justify-center text-stone-400 hover:text-stone-600 transition-colors disabled:opacity-50 cursor-pointer rounded-lg"
                                :aria-label="showPassword ? 'Hide password' : 'Show password'"
                            >
                                <i x-show="!showPassword" data-lucide="eye" class="w-4 h-4"></i>
                                <i x-show="showPassword" x-cloak data-lucide="eye-off" class="w-4 h-4"></i>
                            </button>
                        </div>
                    </div>

                    {{-- Remaining Attempts --}}
                    @if ($remainingAttempts !== null && $remainingAttempts > 0 && $remainingAttempts <= 3)
                        <p class="text-xs text-amber-600">
                            {{ $remainingAttempts }} attempt{{ $remainingAttempts > 1 ? 's' : '' }} remaining before lockout
                        </p>
                    @endif

                    {{-- Submit --}}
                    <button
                        type="submit"
                        :disabled="isLoading || isLockedOut"
                        class="w-full h-12 bg-gradient-to-r from-[#8B4513] to-[#A0522D] hover:from-[#7a3c11] hover:to-[#8B4513] text-white text-sm font-semibold rounded-xl transition-all duration-300 shadow-sm hover:shadow-md disabled:opacity-70 disabled:cursor-not-allowed flex items-center justify-center gap-2 cursor-pointer"
                    >
                        <template x-if="isLoading">
                            <i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i>
                        </template>
                        <span x-show="!isLoading && isLockedOut" x-cloak>Locked</span>
                        <span x-show="!isLoading && !isLockedOut">Sign In</span>
                    </button>
                </form>
            </div>
        </div>

        {{-- Footer --}}
        <div class="mt-6 text-center">
            <p class="text-xs text-stone-400">Elite Operates Property Management</p>
        </div>
    </div>
</div>
@endsection
