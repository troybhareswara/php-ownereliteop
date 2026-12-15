<div class="px-5 py-3.5 border-b border-stone-100 flex items-center justify-between gap-2">
    <div class="min-w-0">
        <div class="flex items-center gap-2">
            <h3 class="text-sm font-semibold text-stone-900">Recent Payouts</h3>
            <template x-if="$store.notifications.totalCount > 0">
                <span class="text-xs font-medium text-stone-400 tabular-nums" x-text="`(${$store.notifications.totalCount})`"></span>
            </template>
        </div>
        <p class="text-xs text-stone-400 mt-0.5">Completed in the last 30 days</p>
    </div>

    <div class="flex items-center gap-1 shrink-0">
        <button
            type="button"
            x-show="$store.notifications.unreadCount > 0"
            x-cloak
            @click="$store.notifications.markAllRead()"
            class="px-2.5 py-1 rounded-lg text-xs font-semibold text-[#8B4513] hover:bg-[#8B4513]/10 transition-colors cursor-pointer"
        >
            Mark all read
        </button>
        <button
            type="button"
            @click="close()"
            class="w-8 h-8 inline-flex items-center justify-center rounded-full text-stone-400 hover:text-stone-700 hover:bg-stone-100 transition-colors cursor-pointer"
            aria-label="Close notifications"
        >
            <i data-lucide="x" class="h-4 w-4" aria-hidden="true"></i>
        </button>
    </div>
</div>

<div class="overflow-y-auto flex-1">
    <template x-if="$store.notifications.isLoading">
        <div class="flex items-center justify-center py-8">
            <div class="h-5 w-5 border-2 border-[#8B4513] border-t-transparent rounded-full animate-spin"></div>
        </div>
    </template>

    <template x-if="!$store.notifications.isLoading && $store.notifications.bookings.length === 0">
        <div class="py-10 px-5 text-center">
            <i data-lucide="bell" class="h-6 w-6 mx-auto mb-2 text-stone-300" aria-hidden="true"></i>
            <p class="text-sm font-medium text-stone-600">No recent payouts</p>
            <p class="text-xs text-stone-400 mt-0.5">Completed payouts in the past 30 days appear here</p>
        </div>
    </template>

    <template x-if="!$store.notifications.isLoading && $store.notifications.bookings.length > 0">
        <div class="divide-y divide-stone-100">
            <template x-for="b in $store.notifications.bookings" :key="b.id">
                <button
                    type="button"
                    @click="$store.notifications.markAsRead(b.id)"
                    :class="$store.notifications.isRead(b.id) ? 'bg-white hover:bg-stone-50/70' : 'bg-[#FDF8F3]/80 hover:bg-[#FDF8F3]'"
                    class="w-full text-left px-5 py-3.5 transition-colors cursor-pointer"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-start gap-2.5 min-w-0">
                            <span
                                :class="$store.notifications.isRead(b.id) ? 'bg-transparent' : 'bg-[#8B4513]'"
                                class="w-1.5 h-1.5 rounded-full mt-2 shrink-0 transition-colors"
                                aria-hidden="true"
                            ></span>
                            <div class="min-w-0">
                                <p
                                    :class="$store.notifications.isRead(b.id) ? 'font-medium text-stone-700' : 'font-semibold text-stone-900'"
                                    class="text-sm truncate"
                                    x-text="b.propertyName"
                                ></p>
                                <p class="text-xs text-stone-400 mt-0.5 truncate" x-text="`${b.guestName} · ${b.checkInFormatted}`"></p>
                            </div>
                        </div>
                        <span class="text-sm font-semibold text-stone-900 font-mono tabular-nums shrink-0" x-text="b.priceFormatted"></span>
                    </div>
                </button>
            </template>
            <template x-if="$store.notifications.totalCount > 10">
                <div class="px-5 py-2.5 text-center bg-stone-50/60 border-t border-stone-100">
                    <span class="text-xs text-stone-400" x-text="`+${$store.notifications.totalCount - 10} more payouts in the last 30 days`"></span>
                </div>
            </template>
        </div>
    </template>
</div>
