<ul class="sh-directory__nested-links">
    @foreach ($nodes as $node)
        <li>
            <a href="{{ $node['url'] }}">{{ $node['name'] }}</a>
            @if ($node['children'])
                @include('shamim-digi-mobile::categories.directory-links', ['nodes' => $node['children']])
            @endif
        </li>
    @endforeach
</ul>
