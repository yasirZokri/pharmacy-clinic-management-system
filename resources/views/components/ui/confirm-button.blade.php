@props(['action', 'method' => 'POST', 'message' => 'Are you sure?', 'variant' => 'danger', 'size' => 'sm'])

<form method="POST" action="{{ $action }}" x-data="{ confirmMessage: {{ Js::from($message) }} }"
      @submit="if (! confirm(confirmMessage)) { $event.preventDefault() }">
    @csrf
    @if (strtoupper($method) !== 'POST')
        @method($method)
    @endif

    <x-ui.button type="submit" :variant="$variant" :size="$size" {{ $attributes }}>
        {{ $slot }}
    </x-ui.button>
</form>
