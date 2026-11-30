<x-shop::layouts>
    <x-slot:title>{{ $theme->settings->support_title }}</x-slot>

    <div class="container my-8 px-4" style="padding-bottom: 100px">
        <div class="m-auto w-full max-w-[870px] rounded-xl border p-8">
            <h1 class="text-2xl font-bold">{{ $theme->settings->support_title }}</h1>
            <p class="mt-4">{{ $theme->settings->support_hours }}</p>

            @if (trim((string) $theme->settings->support_address) !== '')
                <address class="my-8 not-italic" style="white-space: pre-line">{{ $theme->settings->support_address }}</address>
            @endif

            @php ($mapUrl = trim((string) $theme->settings->support_map_url))
            @if (preg_match('~^https?://~i', $mapUrl))
                <a class="mb-8 inline-block underline" href="{{ $mapUrl }}" target="_blank" rel="noopener noreferrer">مشاهده روی نقشه ↗</a>
            @endif

            @include('shop::partials.support-options')
        </div>
    </div>
</x-shop::layouts>
