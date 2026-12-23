@props([
    'id',
    'position' => 'top-right', // top-right, top-left, bottom-right, bottom-left, top-center, bottom-center
    'duration' => 5000,
])

<div
    x-data="{
        toasts: [],
        show(toast) {
            const id = Date.now();
            this.toasts.push({ id, ...toast });
            setTimeout(() => this.remove(id), {{ $duration }});
        },
        remove(id) {
            this.toasts = this.toasts.filter(t => t.id !== id);
        }
    }"
    x-init="
        window.showToast = (toast) => $dispatch('show-toast', toast);
        $watch('toasts', value => console.log('Toasts:', value));
    "
    @show-toast.window="show($event.detail)"
    class="fixed z-[200] {{ [
        'top-right' => 'top-4 right-4',
        'top-left' => 'top-4 left-4',
        'bottom-right' => 'bottom-4 right-4',
        'bottom-left' => 'bottom-4 left-4',
        'top-center' => 'top-4 left-1/2 -translate-x-1/2',
        'bottom-center' => 'bottom-4 left-1/2 -translate-x-1/2',
    ][$position] ?? 'top-4 right-4' }} space-y-2 pointer-events-none"
    aria-live="polite"
    aria-atomic="true"
>
    <template x-for="toast in toasts" :key="toast.id">
        <div
            x-show="true"
            x-transition:enter="transform ease-out duration-300"
            x-transition:enter-start="translate-y-2 opacity-0 sm:translate-y-0 sm:translate-x-2"
            x-transition:enter-end="translate-y-0 opacity-100 sm:translate-x-0"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="pointer-events-auto max-w-sm w-full bg-white dark:bg-[#111624] shadow-lg rounded-2xl border border-slate-200 dark:border-white/10 p-4 flex items-start gap-3"
            :class="{
                'border-l-4 border-l-emerald-500': toast.type === 'success',
                'border-l-4 border-l-rose-500': toast.type === 'error',
                'border-l-4 border-l-amber-500': toast.type === 'warning',
                'border-l-4 border-l-indigo-500': toast.type === 'info'
            }"
            role="alert"
        >
            {{-- Icon --}}
            <div class="flex-shrink-0">
                <template x-if="toast.type === 'success'">
                    <svg class="w-5 h-5 text-emerald-500" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                    </svg>
                </template>
                <template x-if="toast.type === 'error'">
                    <svg class="w-5 h-5 text-rose-500" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                    </svg>
                </template>
                <template x-if="toast.type === 'warning'">
                    <svg class="w-5 h-5 text-amber-500" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M8.257 3.098c.39-.673 1.387-.673 1.776 0l7.5 12.9c.39.673-.108 1.5-.888 1.5H3.64c-.78 0-1.278-.827-.888-1.5l7.5-12.9zM10 6a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 6zm0 8a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/>
                    </svg>
                </template>
                <template x-if="toast.type === 'info'">
                    <svg class="w-5 h-5 text-indigo-500" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a.75.75 0 000 1.5h.253a.25.25 0 01.244.304l-.459 2.066A1.75 1.75 0 0010.747 15H11a.75.75 0 000-1.5h-.253a.25.25 0 01-.244-.304l.459-2.066A1.75 1.75 0 009.253 9H9z" clip-rule="evenodd"/>
                    </svg>
                </template>
            </div>

            {{-- Content --}}
            <div class="flex-1 min-w-0">
                <p class="text-sm font-semibold text-slate-900 dark:text-white" x-text="toast.title"></p>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400" x-text="toast.message"></p>
            </div>

            {{-- Close Button --}}
            <button
                type="button"
                @click="remove(toast.id)"
                class="flex-shrink-0 text-slate-400 hover:text-slate-600 dark:hover:text-white transition-colors"
                aria-label="Close notification"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
    </template>
</div>

<script>
    // Global toast function
    window.toast = {
        success: (title, message) => {
            window.dispatchEvent(new CustomEvent('show-toast', {
                detail: { type: 'success', title, message }
            }));
        },
        error: (title, message) => {
            window.dispatchEvent(new CustomEvent('show-toast', {
                detail: { type: 'error', title, message }
            }));
        },
        warning: (title, message) => {
            window.dispatchEvent(new CustomEvent('show-toast', {
                detail: { type: 'warning', title, message }
            }));
        },
        info: (title, message) => {
            window.dispatchEvent(new CustomEvent('show-toast', {
                detail: { type: 'info', title, message }
            }));
        }
    };
</script>