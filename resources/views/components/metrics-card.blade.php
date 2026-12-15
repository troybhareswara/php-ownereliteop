@props([
    'title',
    'value',
    'description' => null,
    'icon' => null,
])

<div class="rounded-xl bg-white border border-stone-200 transition-all duration-200 hover:shadow-md hover:border-stone-300">
    <div class="p-4 sm:p-5">
        <div class="flex items-start justify-between gap-3 sm:gap-4">
            <div class="flex-1 min-w-0">
                <p class="text-xs sm:text-sm font-medium text-stone-500">{{ $title }}</p>
                <p class="mt-1 sm:mt-1.5 text-xl sm:text-2xl font-semibold text-stone-900 truncate font-mono tabular-nums">
                    {{ $value }}
                </p>
                @if ($description)
                    <p class="mt-1 text-[10px] sm:text-xs text-stone-400">{{ $description }}</p>
                @endif
            </div>
            @if ($icon)
                <div
                    class="p-2 sm:p-2.5 rounded-lg shrink-0"
                    style="background: linear-gradient(135deg, rgba(139, 69, 19, 0.08), rgba(160, 82, 45, 0.08))"
                >
                    <i data-lucide="{{ $icon }}" class="h-4 w-4 sm:h-5 sm:w-5 text-[#8B4513]"></i>
                </div>
            @endif
        </div>
    </div>
</div>
