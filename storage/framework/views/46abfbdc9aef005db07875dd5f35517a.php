<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['flow', 'currency']));

foreach ($attributes->all() as $__key => $__value) {
    if (in_array($__key, $__propNames)) {
        $$__key = $$__key ?? $__value;
    } else {
        $__newAttributes[$__key] = $__value;
    }
}

$attributes = new \Illuminate\View\ComponentAttributeBag($__newAttributes);

unset($__propNames);
unset($__newAttributes);

foreach (array_filter((['flow', 'currency']), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<?php
    use App\Domain\Shared\ValueObjects\Money;
    $max = max(1, ...array_map(fn ($m) => max($m['in'], $m['out']), $flow));
?>
<figure>
    <div class="flex h-40 items-end gap-3" aria-hidden="true">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $flow; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $month): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
            <div class="flex h-full flex-1 flex-col justify-end">
                <div class="flex h-full items-end justify-center gap-1">
                    <div class="w-3 rounded-t bg-brand-500" style="height: <?php echo e(intdiv($month['in'] * 100, $max)); ?>%" title="<?php echo e(__('In')); ?> <?php echo e(Money::of($month['in'], $currency)); ?>"></div>
                    <div class="w-3 rounded-t bg-slate-400" style="height: <?php echo e(intdiv($month['out'] * 100, $max)); ?>%" title="<?php echo e(__('Out')); ?> <?php echo e(Money::of($month['out'], $currency)); ?>"></div>
                </div>
                <p class="mt-1 text-center text-xs text-soft"><?php echo e(\Carbon\Carbon::createFromFormat('!Y-m', $month['month'])->format('M')); ?></p>
            </div>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
    </div>
    <figcaption class="mt-2 flex gap-4 text-xs text-soft">
        <span><span class="inline-block size-2 rounded-full bg-brand-500"></span> <?php echo e(__('Money in')); ?></span>
        <span><span class="inline-block size-2 rounded-full bg-slate-400"></span> <?php echo e(__('Money out')); ?></span>
    </figcaption>
    <table class="sr-only">
        <caption><?php echo e(__('Monthly money in and out')); ?></caption>
        <tr><th><?php echo e(__('Month')); ?></th><th><?php echo e(__('In')); ?></th><th><?php echo e(__('Out')); ?></th></tr>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $flow; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $month): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?><tr><td><?php echo e($month['month']); ?></td><td><?php echo e(Money::of($month['in'], $currency)); ?></td><td><?php echo e(Money::of($month['out'], $currency)); ?></td></tr><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
    </table>
</figure>
<?php /**PATH /Users/harjeetsingh/Documents/Nov2026/laravel-gigly/resources/views/components/ui/flow-chart.blade.php ENDPATH**/ ?>