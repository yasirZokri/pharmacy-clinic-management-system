@props(['name', 'label' => null, 'type' => 'text', 'required' => false, 'hint' => null, 'value' => null])

@php($id = $attributes->get('id') ?? $name)

<div>
    <label for="{{ $id }}" class="block text-sm font-medium text-gray-700">
        {{ $label ?? ucfirst($name) }}
        @if ($required)
            <span class="text-red-500">*</span>
        @endif
    </label>

    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $value) }}"
           @if ($required) required @endif
           {{ $attributes->merge(['class' => 'mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 sm:text-sm']) }}>

    @if ($hint)
        <p class="mt-1 text-xs text-gray-500">{{ $hint }}</p>
    @endif

    @error($name)
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
