<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['status']));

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

foreach (array_filter((['status']), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<?php
    $value = $status instanceof BackedEnum ? $status->value : (string) $status;
    $tone = match ($value) {
        'active', 'published', 'verified', 'succeeded', 'released', 'completed', 'accepted', 'paid', 'delivered', 'resolved' => 'badge-green',
        'pending', 'pending_funding', 'in_review', 'submitted', 'shortlisted', 'paused', 'revision_requested', 'requested', 'under_review', 'processing' => 'badge-amber',
        'rejected', 'cancelled', 'failed', 'disputed', 'withdrawn' => 'badge-red',
        'funded', 'filled', 'open' => 'badge-blue',
        default => 'badge-gray',
    };
?>
<span <?php echo e($attributes->class($tone)); ?>><?php echo e(__(Str::headline($value))); ?></span>
<?php /**PATH /Users/harjeetsingh/Documents/Nov2026/laravel-gigly/resources/views/components/ui/status.blade.php ENDPATH**/ ?>