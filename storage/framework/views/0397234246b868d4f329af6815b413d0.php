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
    <h1><?php echo e(__('Audit log')); ?></h1>
    <?php if (isset($component)) { $__componentOriginald816e58425c8bb369623a9433739178c = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginald816e58425c8bb369623a9433739178c = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.field','data' => ['name' => 'action','type' => 'search','label' => __('Action starts with'),'wire:model.live.debounce.400ms' => 'action']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.field'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'action','type' => 'search','label' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute(__('Action starts with')),'wire:model.live.debounce.400ms' => 'action']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginald816e58425c8bb369623a9433739178c)): ?>
<?php $attributes = $__attributesOriginald816e58425c8bb369623a9433739178c; ?>
<?php unset($__attributesOriginald816e58425c8bb369623a9433739178c); ?>
<?php endif; ?>
<?php if (isset($__componentOriginald816e58425c8bb369623a9433739178c)): ?>
<?php $component = $__componentOriginald816e58425c8bb369623a9433739178c; ?>
<?php unset($__componentOriginald816e58425c8bb369623a9433739178c); ?>
<?php endif; ?>
    <div class="card overflow-x-auto">
        <table class="table">
            <thead><tr><th><?php echo e(__('When')); ?></th><th><?php echo e(__('Who')); ?></th><th><?php echo e(__('Action')); ?></th><th><?php echo e(__('Subject')); ?></th><th><?php echo e(__('Details')); ?></th><th>IP</th></tr></thead>
            <tbody>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $entries; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                    <tr <?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::$currentLoop['key'] = 'a'.e($e->id).''; ?>wire:key="a<?php echo e($e->id); ?>"><td><?php if (isset($component)) { $__componentOriginalaf8581b069835932dd35341474f6fb22 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalaf8581b069835932dd35341474f6fb22 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.time','data' => ['at' => $e->created_at]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.time'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['at' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($e->created_at)]); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalaf8581b069835932dd35341474f6fb22)): ?>
<?php $attributes = $__attributesOriginalaf8581b069835932dd35341474f6fb22; ?>
<?php unset($__attributesOriginalaf8581b069835932dd35341474f6fb22); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalaf8581b069835932dd35341474f6fb22)): ?>
<?php $component = $__componentOriginalaf8581b069835932dd35341474f6fb22; ?>
<?php unset($__componentOriginalaf8581b069835932dd35341474f6fb22); ?>
<?php endif; ?></td><td><?php echo e($e->user?->name ?? __('System')); ?></td><td><code><?php echo e($e->action); ?></code></td>
                        <td><?php echo e($e->auditable_type); ?> <?php echo e($e->auditable_id); ?></td><td class="max-w-xs break-words text-xs"><?php echo e($e->properties ? json_encode($e->properties) : ''); ?></td><td><?php echo e($e->ip); ?></td></tr>
                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php echo e($entries->links()); ?>

</div>
<?php /**PATH /Users/harjeetsingh/Documents/Nov2026/laravel-gigly/resources/views/livewire/admin/audit-log.blade.php ENDPATH**/ ?>