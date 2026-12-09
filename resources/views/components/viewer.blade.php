<iframe src="{{ $src }}"
        title="{{ $name ?? basename($path) }}"
        loading="lazy"
        allow="fullscreen"
        {{ $attributes->merge(['style' => 'width:100%;height:'.$height.';border:0;display:block;']) }}></iframe>
