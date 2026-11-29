<div class="space-y-4">
    <?php if (isset($component)) { $__componentOriginal8c9663b82a8b5f100d5b92dffcc295d2 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal8c9663b82a8b5f100d5b92dffcc295d2 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.layouts.admin-nav','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('layouts.admin-nav'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal8c9663b82a8b5f100d5b92dffcc295d2)): ?>
<?php $attributes = $__attributesOriginal8c9663b82a8b5f100d5b92dffcc295d2; ?>
<?php unset($__attributesOriginal8c9663b82a8b5f100d5b92dffcc295d2); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal8c9663b82a8b5f100d5b92dffcc295d2)): ?>
<?php $component = $__componentOriginal8c9663b82a8b5f100d5b92dffcc295d2; ?>
<?php unset($__componentOriginal8c9663b82a8b5f100d5b92dffcc295d2); ?>
<?php endif; ?>
    <h1><?php echo e(__('Payout approvals')); ?></h1>
    <div class="card overflow-x-auto">
        <table class="table">
            <thead><tr><th><?php echo e(__('User')); ?></th><th><?php echo e(__('Amount')); ?></th><th><?php echo e(__('Destination')); ?></th><th><?php echo e(__('Status')); ?></th><th></th></tr></thead>
            <tbody>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $payouts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                    <tr <?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::$currentLoop['key'] = 'p'.e($p->id).''; ?>wire:key="p<?php echo e($p->id); ?>">
                        <td><?php echo e($p->user?->name); ?></td><td class="tabular-nums"><?php echo e($p->money()); ?></td><td><?php echo e($p->destination); ?></td><td><?php if (isset($component)) { $__componentOriginal82a4bac8585b9235833ce8e881fd5b1d = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal82a4bac8585b9235833ce8e881fd5b1d = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.status','data' => ['status' => $p->status]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.status'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['status' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($p->status)]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal82a4bac8585b9235833ce8e881fd5b1d)): ?>
<?php $attributes = $__attributesOriginal82a4bac8585b9235833ce8e881fd5b1d; ?>
<?php unset($__attributesOriginal82a4bac8585b9235833ce8e881fd5b1d); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal82a4bac8585b9235833ce8e881fd5b1d)): ?>
<?php $component = $__componentOriginal82a4bac8585b9235833ce8e881fd5b1d; ?>
<?php unset($__componentOriginal82a4bac8585b9235833ce8e881fd5b1d); ?>
<?php endif; ?></td>
                        <td class="text-right whitespace-nowrap">
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($p->status->value === 'requested'): ?>
                                <button class="btn-primary btn-sm" wire:click="approve(<?php echo e($p->id); ?>)" wire:confirm="<?php echo e(__('Pay this out?')); ?>"><?php echo e(__('Approve')); ?></button>
                                <button class="btn-ghost btn-sm" wire:click="reject(<?php echo e($p->id); ?>)"><?php echo e(__('Reject')); ?></button>
                            <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </td>
                    </tr>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                    <tr><td colspan="5"><?php echo e(__('No withdrawal requests.')); ?></td></tr>
                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php echo e($payouts->links()); ?>

</div>
<?php /**PATH /Users/harjeetsingh/Documents/Nov2026/laravel-gigly/resources/views/livewire/admin/payouts.blade.php ENDPATH**/ ?>