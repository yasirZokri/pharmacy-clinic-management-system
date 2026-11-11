@props(['name', 'label', 'checked' => false])

<div>
    <input type="hidden" name="{{ $name }}" value="0">

    <label for="{{ $name }}" class="inline-flex items-center gap-2">
        <input id="{{ $name }}" name="{{ $name }}" type="checkbox" value="1"
               @checked((bool) old($name, $checked))
               {{ $attributes->merge(['class' => 'rounded border-gray-300 text-primary-600 shadow-sm focus:ring-primary-500']) }}>

        <span class="text-sm text-gray-700">{{ $label }}</span>
    </label>

    @error($name)
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
