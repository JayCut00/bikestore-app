<p {{ $attributes }}>{!! implode('<br>', array_map(e(...), config('shop.hours'))) !!}</p>
