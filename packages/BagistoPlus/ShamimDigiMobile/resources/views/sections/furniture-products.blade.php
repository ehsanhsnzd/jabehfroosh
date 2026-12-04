@once
    <span id="bestsellers" aria-hidden="true"></span>
@endonce

<div class="sc sh-featured-products">
    <x-shop::products.carousel
        title=""
        :src="route('shop.api.products.carousel', $getFilters())"
        :navigation-link="$section->settings->category?->slug ? $section->settings->category->url : route('shop.search.index')"
    >
        <x-slot:heading>
            <div class="sh-featured-products__heading">
                <span {{ $section->liveUpdate()->text('eyebrow') }}>{{ $section->settings->eyebrow }}</span>
                <h2 {{ $section->liveUpdate()->text('heading') }}>{{ $section->settings->heading }}</h2>
            </div>
        </x-slot>
    </x-shop::products.carousel>
</div>
