@extends('layouts.app')

@section('body')
    <div class="flex min-h-screen bg-stone-50">
        @include('components.sidebar', ['role' => auth()->user()->role])

        <main class="flex-1 pt-[70px] px-4 pb-6 sm:px-6 lg:p-8 overflow-x-hidden min-w-0">
            @yield('content')
        </main>
    </div>
@endsection
