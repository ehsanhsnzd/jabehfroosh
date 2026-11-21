<div class="box-shadow rounded bg-white p-4 dark:bg-gray-900">
    <x-admin::form.control-group class="!mb-0">
        <x-admin::form.control-group.label>@lang('admin::product-priority.title')</x-admin::form.control-group.label>
        <x-admin::form.control-group.control
            type="number"
            name="search_priority"
            :value="old('search_priority', $product?->search_priority ?? 0)"
            rules="required|integer|min_value:0|max_value:1000000"
            min="0"
            max="1000000"
            step="1"
            :label="trans('admin::product-priority.title')"
        />
        <p class="mt-2 text-xs text-gray-500 dark:text-gray-300">@lang('admin::product-priority.help')</p>
        <x-admin::form.control-group.error control-name="search_priority" />
    </x-admin::form.control-group>
</div>
