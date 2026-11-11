@props(['action' => null, 'name' => 'search', 'placeholder' => 'Search...', 'value' => null])

<form method="GET" action="{{ $action ?? url()->current() }}" class="flex flex-col gap-2 sm:flex-row">
    @foreach (request()->except([$name, 'page']) as $key => $queryValue)
        @if (is_scalar($queryValue))
            <input type="hidden" name="{{ $key }}" value="{{ $queryValue }}">
        @endif
    @endforeach

    <input type="search" name="{{ $name }}" value="{{ $value ?? request($name) }}"
           placeholder="{{ $placeholder }}"
           class="block w-full rounded-md border-gray-300 shadow-sm focus:border-primary-500 focus:ring-primary-500 sm:text-sm">

    <div class="flex gap-2">
        <x-ui.button type="submit" variant="secondary">Search</x-ui.button>

        @if (request()->filled($name))
            <x-ui.button :href="url()->current()" variant="secondary">Clear</x-ui.button>
        @endif
    </div>
</form>
