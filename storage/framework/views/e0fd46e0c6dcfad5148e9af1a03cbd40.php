<div class="pointer-events-none fixed inset-x-0 bottom-4 z-50 flex flex-col items-center gap-2 px-4" aria-live="polite"
    x-data="{ items: [], add(message, type = 'success') { const id = Date.now() + Math.random(); this.items.push({ id, message, type }); setTimeout(() => this.items = this.items.filter(i => i.id !== id), 5000) } }"
    x-on:toast.window="add($event.detail.message, $event.detail.type)"
    x-init="<?php if(session('status')): ?> add(<?php echo \Illuminate\Support\Js::from(session('status'))->toHtml() ?>) <?php endif; ?>; <?php if(session('error')): ?> add(<?php echo \Illuminate\Support\Js::from(session('error'))->toHtml() ?>, 'error') <?php endif; ?>">
    <template x-for="item in items" :key="item.id">
        <div class="pointer-events-auto w-full max-w-sm rounded-xl px-4 py-3 text-sm font-medium text-white shadow-lg"
            :class="item.type === 'error' ? 'bg-red-700' : 'bg-slate-900 dark:bg-slate-700'" x-text="item.message"></div>
    </template>
</div>
<?php /**PATH /Users/harjeetsingh/Documents/Nov2026/laravel-gigly/resources/views/components/ui/toasts.blade.php ENDPATH**/ ?>