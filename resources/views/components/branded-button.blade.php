@if($href)
    <a href="{{ $href }}" class="{{ $classes }}" @foreach($customAttributes as $key => $value) {{ $key }}="{{ $value }}" @endforeach>
        {{ $slot }}
    </a>
@else
    <button class="{{ $classes }}" @foreach($customAttributes as $key => $value) {{ $key }}="{{ $value }}" @endforeach>
        {{ $slot }}
    </button>
@endif