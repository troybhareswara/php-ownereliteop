@props(['status'])

@php
    $config = match ($status) {
        'PENDING' => [
            'pill' => 'bg-amber-50 text-amber-800 border border-amber-200/80',
            'dot' => 'bg-amber-500',
        ],
        'COMPLETED' => [
            'pill' => 'bg-emerald-50 text-emerald-800 border border-emerald-200/80',
            'dot' => 'bg-emerald-500',
        ],
        'CANCELLED' => [
            'pill' => 'bg-red-50 text-red-700 border border-red-200/80',
            'dot' => 'bg-red-500',
        ],
        'ADMIN' => [
            'pill' => 'bg-[#8B4513]/10 text-[#8B4513] border border-[#8B4513]/20',
            'dot' => 'bg-[#8B4513]',
        ],
        'CLIENT' => [
            'pill' => 'bg-stone-100 text-stone-700 border border-stone-200',
            'dot' => 'bg-stone-500',
        ],
        default => [
            'pill' => 'bg-stone-100 text-stone-700 border border-stone-200',
            'dot' => 'bg-stone-400',
        ],
    };
@endphp

<span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-semibold tracking-wide {{ $config['pill'] }}">
    <span class="h-1.5 w-1.5 rounded-full {{ $config['dot'] }}" aria-hidden="true"></span>
    <span>{{ $status }}</span>
</span>
