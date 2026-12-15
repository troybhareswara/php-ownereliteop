<div
    x-data
    class="fixed bottom-4 right-4 z-50 space-y-2"
>
    <template x-for="t in $store.toast.items" :key="t.id">
        <div
            :class="{
                'border-emerald-200 bg-emerald-50': t.type === 'success',
                'border-red-200 bg-red-50': t.type === 'error',
                'border-amber-200 bg-amber-50': t.type === 'warning',
                'border-blue-200 bg-blue-50': t.type === 'info',
            }"
            class="flex items-center gap-3 px-4 py-3 rounded-lg border shadow-lg"
        >
            <template x-if="t.type === 'success'">
                <i data-lucide="check-circle" class="h-5 w-5 text-emerald-500 shrink-0"></i>
            </template>
            <template x-if="t.type === 'error'">
                <i data-lucide="x-circle" class="h-5 w-5 text-red-500 shrink-0"></i>
            </template>
            <template x-if="t.type === 'warning'">
                <i data-lucide="alert-circle" class="h-5 w-5 text-amber-500 shrink-0"></i>
            </template>
            <template x-if="t.type === 'info'">
                <i data-lucide="alert-circle" class="h-5 w-5 text-blue-500 shrink-0"></i>
            </template>
            <p class="text-sm font-medium text-stone-700" x-text="t.message"></p>
            <button
                type="button"
                @click="$store.toast.remove(t.id)"
                class="ml-2 p-1 rounded hover:bg-black/5 cursor-pointer"
            >
                <i data-lucide="x" class="h-4 w-4 text-stone-400"></i>
            </button>
        </div>
    </template>
</div>
