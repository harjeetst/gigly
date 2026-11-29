<section class="card flex h-[32rem] flex-col gap-3 p-4!" x-data="chat(<?php echo e($conversationId); ?>)">
    <header class="flex items-center justify-between">
        <h2><?php echo e($otherName); ?></h2>
        <span class="text-xs" :class="online > 1 ? 'badge-green' : 'badge-gray'" x-text="online > 1 ? <?php echo \Illuminate\Support\Js::from(__('Online'))->toHtml() ?> : <?php echo \Illuminate\Support\Js::from(__('Offline'))->toHtml() ?>"></span>
    </header>
    
    <div class="flex-1 space-y-3 overflow-y-auto" wire:poll.30s x-ref="log" role="log" aria-live="polite" aria-label="<?php echo e(__('Messages')); ?>">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $messages; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $message): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
            <?php $mine = $message->user_id === auth()->id(); ?>
            <div class="flex <?php echo e($mine ? 'justify-end' : ''); ?>" <?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::$currentLoop['key'] = 'msg'.e($message->id).''; ?>wire:key="msg<?php echo e($message->id); ?>">
                <div class="max-w-[85%] rounded-2xl px-3 py-2 text-sm <?php echo e($mine ? 'bg-brand-600 text-white' : 'bg-muted'); ?>">
                    <p class="whitespace-pre-line break-words"><?php echo e($message->body); ?></p>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $message->files; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $file): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($file->scan_status->value === 'clean'): ?><a class="block underline" href="<?php echo e($file->url()); ?>">📎 <?php echo e($file->original_name); ?></a>
                        <?php else: ?><span class="block opacity-80">📎 <?php echo e($file->original_name); ?> (<?php echo e(__($file->scan_status->value)); ?>)</span><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                    <p class="mt-1 text-[11px] opacity-80"><?php if (isset($component)) { $__componentOriginalaf8581b069835932dd35341474f6fb22 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalaf8581b069835932dd35341474f6fb22 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.time','data' => ['at' => $message->created_at,'relative' => true]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.time'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['at' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($message->created_at),'relative' => true]); ?>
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
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($mine): ?> · <?php echo e($message->id <= $otherReadId ? __('Read') : __('Sent')); ?><?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?></p>
                </div>
            </div>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
            <p class="hint text-center"><?php echo e(__('No messages yet. Say hello.')); ?></p>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </div>
    <p class="hint h-4 text-xs" x-text="typing ? typing + ' ' + <?php echo \Illuminate\Support\Js::from(__('is typing…'))->toHtml() ?> : ''" aria-live="polite"></p>
    <form wire:submit="send" class="space-y-2">
        <div class="flex gap-2">
            <label class="sr-only" for="body<?php echo e($conversationId); ?>"><?php echo e(__('Message')); ?></label>
            <input id="body<?php echo e($conversationId); ?>" class="input" wire:model="body" placeholder="<?php echo e(__('Write a message…')); ?>" autocomplete="off" x-on:input="whisper(<?php echo \Illuminate\Support\Js::from(auth()->user()->name)->toHtml() ?>)">
            <button class="btn-primary" wire:loading.attr="disabled" wire:target="send,attachments"><?php echo e(__('Send')); ?></button>
        </div>
        <input type="file" multiple wire:model="attachments" class="text-xs" aria-label="<?php echo e(__('Attach files')); ?>">
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__errorArgs = ['body'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="error"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
    </form>
</section>
<?php /**PATH /Users/harjeetsingh/Documents/Nov2026/laravel-gigly/resources/views/livewire/messaging/chat.blade.php ENDPATH**/ ?>