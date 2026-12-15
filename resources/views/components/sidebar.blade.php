@php
    $user = auth()->user();
    $isAdmin = ($role ?? $user->role) === 'ADMIN';
    $pendingCount = $sidebarPendingCount ?? 0;

    $initials = collect(explode(' ', trim((string) $user->name)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => strtoupper(mb_substr($part, 0, 1)))
        ->implode('') ?: 'U';

    $navGroups = $isAdmin
        ? [
            [
                'heading' => 'Overview',
                'items' => [
                    ['route' => 'admin.dashboard', 'pattern' => 'admin.dashboard', 'label' => 'Dashboard', 'icon' => 'layout-dashboard', 'badge' => null],
                ],
            ],
            [
                'heading' => 'Management',
                'items' => [
                    ['route' => 'admin.properties.index', 'pattern' => 'admin.properties.*', 'label' => 'Properties', 'icon' => 'building-2', 'badge' => null],
                    ['route' => 'admin.bookings.index', 'pattern' => 'admin.bookings.*', 'label' => 'Bookings', 'icon' => 'calendar-days', 'badge' => $pendingCount > 0 ? $pendingCount : null],
                    ['route' => 'admin.users.index', 'pattern' => 'admin.users.*', 'label' => 'Users', 'icon' => 'users', 'badge' => null],
                ],
            ],
            [
                'heading' => 'Analytics',
                'items' => [
                    ['route' => 'admin.reports.sales', 'pattern' => 'admin.reports.*', 'label' => 'Sales Report', 'icon' => 'bar-chart-3', 'badge' => null],
                ],
            ],
            [
                'heading' => 'System',
                'items' => [
                    ['route' => 'admin.settings.index', 'pattern' => 'admin.settings.*', 'label' => 'Settings', 'icon' => 'sliders-horizontal', 'badge' => null],
                ],
            ],
        ]
        : [
            [
                'heading' => 'Owner Portal',
                'items' => [
                    ['route' => 'client.dashboard', 'hash' => '#overview', 'tab' => 'overview', 'pattern' => 'client.dashboard', 'label' => 'Overview', 'icon' => 'layout-dashboard', 'badge' => null],
                    ['route' => 'client.dashboard', 'hash' => '#calendar', 'tab' => 'calendar', 'pattern' => 'client.dashboard', 'label' => 'Booking Calendar', 'icon' => 'calendar-days', 'badge' => null],
                    ['route' => 'client.dashboard', 'hash' => '#bookings', 'tab' => 'bookings', 'pattern' => 'client.dashboard', 'label' => 'Bookings & Payouts', 'icon' => 'receipt', 'badge' => null],
                    ['route' => 'client.dashboard', 'hash' => '#properties', 'tab' => 'villas', 'pattern' => 'client.dashboard', 'label' => 'My Villas', 'icon' => 'building-2', 'badge' => null],
                ],
            ],
        ];
@endphp

<div
    x-data="{
        isOpen: false,
        activeClientTab: (window.location.hash === '#calendar' ? 'calendar' : (window.location.hash === '#bookings' ? 'bookings' : (window.location.hash === '#properties' ? 'villas' : 'overview')))
    }"
    @keydown.escape.window="isOpen = false"
    @client-tab-changed.window="activeClientTab = $event.detail"
>
    {{-- Mobile Header --}}
    <header class="lg:hidden fixed top-0 left-0 right-0 h-14 bg-white/95 backdrop-blur-md border-b {{ $isAdmin ? 'border-stone-200 px-4' : 'border-stone-200/70 px-4' }} z-40 flex items-center justify-between">
        @if ($isAdmin)
            <div class="flex items-center gap-2 min-w-0">
                <button
                    type="button"
                    @click="isOpen = true"
                    class="min-h-[44px] min-w-[44px] -ml-1.5 rounded-xl flex items-center justify-center hover:bg-stone-100 active:bg-stone-200 transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#8B4513]"
                    aria-label="Open navigation menu"
                    :aria-expanded="isOpen"
                >
                    <i data-lucide="menu" class="h-5 w-5 text-stone-700" aria-hidden="true"></i>
                </button>
                <img src="{{ asset('images/logo.webp') }}" alt="Elite Operates" class="w-8 h-8 object-contain shrink-0">
                <div class="min-w-0">
                    <span class="font-semibold text-stone-900 text-sm block truncate">Elite Operates</span>
                </div>
            </div>
        @else
            <div class="flex items-center gap-2.5 min-w-0">
                <img src="{{ asset('images/logo.webp') }}" alt="Elite Operates" class="w-7 h-7 object-contain shrink-0">
                <span class="font-semibold text-stone-900 text-sm tracking-tight truncate">Elite Operates</span>
            </div>

            <div class="flex items-center gap-1.5 shrink-0">
                @include('components.notification-dropdown', ['mobile' => true])
                <button
                    type="button"
                    @click="isOpen = true; $nextTick(() => window.refreshLucideIcons())"
                    class="w-9 h-9 rounded-full bg-[#8B4513]/10 text-[#8B4513] text-xs font-semibold flex items-center justify-center hover:bg-[#8B4513]/15 transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#8B4513]"
                    aria-label="Open navigation menu"
                    :aria-expanded="isOpen"
                >
                    {{ $initials }}
                </button>
            </div>
        @endif
    </header>

    @if ($isAdmin)
        {{-- Mobile Overlay (Admin Drawer) --}}
        <div
            x-show="isOpen"
            x-cloak
            @click="isOpen = false"
            class="fixed inset-0 bg-black/40 z-40 lg:hidden backdrop-blur-sm"
            aria-hidden="true"
        ></div>
    @else
        {{-- Mobile Account Bottom Sheet (Client Only) --}}
        <template x-teleport="body">
            <div x-show="isOpen" x-cloak class="lg:hidden">
                <div
                    @click="isOpen = false"
                    class="fixed inset-0 bg-black/35 backdrop-blur-[1px] z-50"
                    aria-hidden="true"
                ></div>

                <div
                    class="fixed inset-x-0 bottom-0 z-[60] bg-white rounded-t-3xl shadow-2xl border-t border-stone-200/80 pb-safe"
                    role="dialog"
                    aria-modal="true"
                    aria-label="Account menu"
                >
                    <div class="px-5 pt-3 pb-6 space-y-5">
                        <div class="w-10 h-1 rounded-full bg-stone-200 mx-auto" aria-hidden="true"></div>

                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3.5 min-w-0">
                                <div class="w-12 h-12 rounded-full bg-gradient-to-br from-[#8B4513] to-[#A0522D] text-white text-sm font-bold flex items-center justify-center shrink-0 shadow-xs">
                                    {{ $initials }}
                                </div>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <p class="text-base font-semibold text-stone-900 truncate">{{ $user->name }}</p>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-[#8B4513]/10 text-[#8B4513] shrink-0">
                                            Owner Portal
                                        </span>
                                    </div>
                                    <p class="text-xs text-stone-500 truncate mt-0.5">{{ $user->email }}</p>
                                </div>
                            </div>

                            <button
                                type="button"
                                @click="isOpen = false"
                                class="w-9 h-9 rounded-full flex items-center justify-center text-stone-400 hover:text-stone-700 hover:bg-stone-100 transition-colors cursor-pointer shrink-0"
                                aria-label="Close navigation menu"
                            >
                                <i data-lucide="x" class="h-4.5 w-4.5" aria-hidden="true"></i>
                            </button>
                        </div>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button
                                type="submit"
                                class="w-full h-12 rounded-xl bg-red-50 hover:bg-red-100 active:scale-[0.99] text-red-600 font-semibold text-sm flex items-center justify-center gap-2 transition-all cursor-pointer"
                                aria-label="Sign out of your account"
                            >
                                <i data-lucide="log-out" class="h-4.5 w-4.5 shrink-0" aria-hidden="true"></i>
                                <span>Sign Out</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </template>
    @endif

    {{-- Sidebar / Drawer --}}
    <aside
        @if ($isAdmin)
            :class="isOpen ? 'flex fixed inset-y-0 left-0 z-50 w-64' : 'hidden lg:flex lg:w-64 lg:sticky lg:top-0 lg:h-screen'"
            class="min-h-screen bg-white border-r border-stone-200 flex-col shrink-0"
        @else
            class="hidden lg:flex lg:w-64 lg:sticky lg:top-0 lg:h-screen min-h-screen bg-white border-r border-stone-200 flex-col shrink-0"
        @endif
        aria-label="{{ $isAdmin ? 'Admin navigation' : 'Client navigation' }}"
    >
        {{-- Mobile Close Header --}}
        <div class="lg:hidden p-4 border-b border-stone-100 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <img src="{{ asset('images/logo.webp') }}" alt="Elite Operates" class="w-10 h-10 object-contain">
                <span class="font-semibold text-stone-900 text-sm">Elite Operates</span>
            </div>
            <button
                type="button"
                @click="isOpen = false"
                class="p-1.5 rounded-lg hover:bg-stone-100 active:bg-stone-200 transition-colors cursor-pointer"
                aria-label="Close navigation menu"
            >
                <i data-lucide="x" class="h-5 w-5 text-stone-500" aria-hidden="true"></i>
            </button>
        </div>

        {{-- Desktop Header --}}
        <div class="hidden lg:block p-5 border-b border-stone-100">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('images/logo.webp') }}" alt="Elite Operates" class="w-10 h-10 object-contain">
                    <div>
                        <h1 class="text-base font-semibold text-stone-900 leading-tight">Elite Operates</h1>
                        <p class="text-xs text-stone-500 mt-0.5">{{ $isAdmin ? 'Admin Panel' : 'Owner Portal' }}</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- User Info --}}
        <div class="p-3.5 mx-3 mt-4 rounded-xl bg-stone-50 border border-stone-200/70">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-full bg-gradient-to-br from-[#8B4513] to-[#A0522D] text-white text-xs font-bold flex items-center justify-center shrink-0 shadow-xs">
                    {{ $initials }}
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between gap-1.5">
                        <p class="text-sm font-semibold text-stone-900 truncate">{{ $user->name }}</p>
                        <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-[#8B4513]/10 text-[#8B4513] shrink-0">
                            {{ $user->role }}
                        </span>
                    </div>
                    <p class="text-xs text-stone-500 truncate">{{ $user->email }}</p>
                </div>
            </div>
        </div>

        {{-- Grouped Navigation --}}
        <nav class="flex-1 px-3 py-4 space-y-5 overflow-y-auto" aria-label="Main navigation">
            @foreach ($navGroups as $group)
                <div>
                    <p class="px-3 text-[11px] font-semibold text-stone-400 uppercase tracking-wider mb-2">
                        {{ $group['heading'] }}
                    </p>
                    <div class="space-y-1">
                        @foreach ($group['items'] as $link)
                            @php
                                $hasTab = ! $isAdmin && isset($link['tab']);
                                $isActive = $hasTab
                                    ? (request()->routeIs($link['pattern']) && $link['tab'] === 'overview')
                                    : request()->routeIs($link['pattern']);
                                $href = route($link['route']) . ($link['hash'] ?? '');
                            @endphp
                            @if ($hasTab)
                                <a
                                    href="{{ $href }}"
                                    @if (request()->routeIs('client.dashboard'))
                                        @click.prevent="isOpen = false; activeClientTab = '{{ $link['tab'] }}'; window.dispatchEvent(new CustomEvent('client-tab', { detail: '{{ $link['tab'] }}' }))"
                                    @else
                                        @click="isOpen = false; activeClientTab = '{{ $link['tab'] }}'; window.dispatchEvent(new CustomEvent('client-tab', { detail: '{{ $link['tab'] }}' }))"
                                    @endif
                                    :class="activeClientTab === '{{ $link['tab'] }}'
                                        ? 'bg-[#8B4513]/10 text-[#8B4513] font-semibold'
                                        : 'text-stone-600 font-medium hover:bg-stone-100/80 hover:text-stone-900'"
                                    class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm transition-colors duration-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#8B4513] focus-visible:ring-offset-2"
                                    :aria-current="activeClientTab === '{{ $link['tab'] }}' ? 'page' : false"
                                >
                                    <i
                                        data-lucide="{{ $link['icon'] }}"
                                        :class="activeClientTab === '{{ $link['tab'] }}' ? 'text-[#8B4513]' : 'text-stone-400'"
                                        class="h-4.5 w-4.5 shrink-0 transition-colors"
                                        aria-hidden="true"
                                    ></i>
                                    <span class="truncate flex-1">{{ $link['label'] }}</span>
                                </a>
                            @else
                                <a
                                    href="{{ $href }}"
                                    class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-all duration-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#8B4513] focus-visible:ring-offset-2 {{ $isActive ? 'bg-gradient-to-r from-[#8B4513] to-[#A0522D] text-white shadow-sm' : 'text-stone-600 hover:bg-stone-100 hover:text-stone-900 active:bg-stone-200' }}"
                                    @if ($isActive) aria-current="page" @endif
                                >
                                    <i data-lucide="{{ $link['icon'] }}" class="h-4.5 w-4.5 shrink-0 {{ $isActive ? 'text-white' : 'text-stone-400' }}" aria-hidden="true"></i>
                                    <span class="truncate flex-1">{{ $link['label'] }}</span>
                                    @if ($link['badge'])
                                        <span class="px-1.5 py-0.5 text-[10px] font-semibold rounded-full tabular-nums {{ $isActive ? 'bg-white/20 text-white' : 'bg-amber-100 text-amber-800' }}">
                                            {{ $link['badge'] }}
                                        </span>
                                    @elseif ($isActive)
                                        <i data-lucide="chevron-right" class="hidden lg:block h-4 w-4 text-white/70 shrink-0" aria-hidden="true"></i>
                                    @endif
                                </a>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endforeach
        </nav>

        {{-- Logout --}}
        <div class="p-3 border-t border-stone-100">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button
                    type="submit"
                    class="flex items-center gap-3 w-full px-3 py-2.5 rounded-lg text-sm font-medium transition-colors duration-200 text-stone-600 hover:bg-red-50 hover:text-red-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-500 focus-visible:ring-offset-2 active:scale-[0.98] cursor-pointer"
                    aria-label="Sign out of your account"
                >
                    <i data-lucide="log-out" class="h-4.5 w-4.5 shrink-0" aria-hidden="true"></i>
                    <span>Sign Out</span>
                </button>
            </form>
        </div>
    </aside>
</div>
