<div
    x-data
    x-show="$store.confirm.open"
    x-cloak
    @keydown.escape.window="$store.confirm.cancel()"
    class="fixed inset-0 z-50"
>
    <div
        class="absolute inset-0 bg-black/50 backdrop-blur-sm"
        @click="$store.confirm.cancel()"
    ></div>

    <div class="absolute inset-0 flex items-center justify-center p-4">
        <div class="bg-white rounded-xl shadow-2xl max-w-md w-full border border-stone-200 overflow-hidden">
            <div class="p-6">
                <div class="flex items-start gap-4">
                    <div class="shrink-0 w-12 h-12 rounded-full bg-red-100 flex items-center justify-center">
                        <i data-lucide="alert-triangle" class="h-6 w-6 text-red-600"></i>
                    </div>
                    <div class="flex-1">
                        <h3 class="text-lg font-semibold text-stone-900" x-text="$store.confirm.title"></h3>
                        <p class="mt-2 text-sm text-stone-600" x-text="$store.confirm.description"></p>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 px-6 py-4 bg-stone-50 border-t border-stone-200">
                <button
                    type="button"
                    @click="$store.confirm.cancel()"
                    class="px-4 py-2 text-sm font-medium text-stone-700 bg-white border border-stone-300 rounded-lg hover:bg-stone-50 transition-colors cursor-pointer"
                    x-text="$store.confirm.cancelText"
                ></button>
                <button
                    type="button"
                    @click="$store.confirm.proceed()"
                    class="px-4 py-2 text-sm font-medium rounded-lg transition-colors bg-red-600 hover:bg-red-700 text-white cursor-pointer"
                    x-text="$store.confirm.confirmText"
                ></button>
            </div>
        </div>
    </div>
</div>
