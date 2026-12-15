@props(['mobile' => false])

<div
    x-data="notificationDropdown('{{ route('api.notifications.payouts') }}', '{{ auth()->id() }}')"
    @if (! $mobile) @click.outside="close()" @endif
    @keydown.escape.window="close()"
    class="relative"
>
    <button
        type="button"
        @click="toggle()"
        :class="isOpen ? 'bg-stone-100 text-stone-900' : 'text-stone-500 hover:bg-stone-100 hover:text-stone-900'"
        class="relative w-10 h-10 inline-flex items-center justify-center rounded-full transition-colors duration-200 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#8B4513]"
        aria-label="Notifications"
        :aria-expanded="isOpen"
    >
        <i data-lucide="bell" class="h-5 w-5" aria-hidden="true"></i>
        <template x-if="$store.notifications.unreadCount > 0">
            <span
                class="absolute top-1.5 right-1.5 flex min-w-[16px] h-[16px] px-1 items-center justify-center rounded-full bg-[#8B4513] text-[10px] font-semibold text-white ring-2 ring-white tabular-nums"
                x-text="$store.notifications.unreadCount > 9 ? '9+' : $store.notifications.unreadCount"
            ></span>
        </template>
    </button>

    @if ($mobile)
        <template x-teleport="body">
            <div x-show="isOpen" x-cloak class="lg:hidden">
                <div
                    @click="close()"
                    class="fixed inset-0 bg-black/25 backdrop-blur-[1px] z-50"
                    aria-hidden="true"
                ></div>

                <div class="fixed inset-x-4 top-16 sm:inset-x-auto sm:right-4 sm:w-96 max-h-[75vh] z-[60] rounded-2xl bg-white shadow-xl border border-stone-200/80 overflow-hidden flex flex-col">
                    @include('components.notification-panel')
                </div>
            </div>
        </template>
    @else
        <div
            x-show="isOpen"
            x-cloak
            class="absolute right-0 mt-2 w-96 max-h-[420px] z-50 rounded-2xl bg-white shadow-lg border border-stone-200/80 overflow-hidden flex flex-col"
        >
            @include('components.notification-panel')
        </div>
    @endif
</div>
