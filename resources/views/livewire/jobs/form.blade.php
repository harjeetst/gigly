<div class="mx-auto max-w-3xl space-y-6">
    <h1>{{ $jobId ? __('Edit job') : __('Post a job') }}</h1>
    <form wire:submit="save(false)" class="card grid gap-4 sm:grid-cols-2">
        <x-ui.field class="sm:col-span-2" name="form.title" :label="__('Title')" wire:model="form.title" />
        <x-ui.field class="sm:col-span-2" name="form.description" type="textarea" :label="__('Description')" :hint="__('At least 50 characters. Describe the deliverables.')" wire:model="form.description" />
        <x-ui.field name="form.category_id" type="select" :label="__('Category')" wire:model="form.category_id">
            <option value="">{{ __('Choose…') }}</option>
            @foreach ($categories as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
        </x-ui.field>
        <x-ui.field name="form.experience_level" type="select" :label="__('Experience level')" wire:model="form.experience_level">
            <option value="entry">{{ __('Entry') }}</option><option value="intermediate">{{ __('Intermediate') }}</option><option value="expert">{{ __('Expert') }}</option>
        </x-ui.field>
        <x-ui.field name="form.budget_type" type="select" :label="__('Budget type')" wire:model="form.budget_type">
            <option value="fixed">{{ __('Fixed price') }}</option><option value="hourly">{{ __('Hourly') }}</option>
        </x-ui.field>
        <x-ui.field name="form.currency" type="select" :label="__('Currency')" wire:model="form.currency">
            @foreach (config('gigly.currencies') as $code)<option value="{{ $code }}">{{ $code }}</option>@endforeach
        </x-ui.field>
        <x-ui.field name="form.budget_min" :label="__('Budget from')" inputmode="decimal" wire:model="form.budget_min" />
        <x-ui.field name="form.budget_max" :label="__('Budget to')" inputmode="decimal" wire:model="form.budget_max" />
        <x-ui.field name="form.deadline" type="date" :label="__('Deadline (optional)')" wire:model="form.deadline" />
        <x-ui.field name="attachments" type="file" :label="__('Attachments')" multiple wire:model="attachments" />
        <fieldset class="sm:col-span-2">
            <legend class="label">{{ __('Skills (up to 10)') }}</legend>
            <div class="flex max-h-48 flex-wrap gap-2 overflow-y-auto">
                @foreach ($skills as $id => $name)
                    <label class="badge-gray cursor-pointer gap-1.5 has-checked:bg-brand-100 has-checked:text-brand-900"><input type="checkbox" class="check" value="{{ $id }}" wire:model="form.skill_ids"> {{ $name }}</label>
                @endforeach
            </div>
            @error('form.skill_ids')<p class="error" role="alert">{{ $message }}</p>@enderror
        </fieldset>
        <div class="flex flex-wrap gap-3 sm:col-span-2">
            <button type="submit" class="btn-secondary" wire:loading.attr="disabled">{{ __('Save') }}</button>
            <button type="button" class="btn-primary" wire:click="save(true)" wire:loading.attr="disabled">{{ __('Save and publish') }}</button>
        </div>
    </form>
</div>
