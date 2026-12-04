@inject ('reviewHelper', 'Webkul\Product\Helpers\Review')
@inject ('productViewHelper', 'Webkul\Product\Helpers\View')

@php
    $avgRatings = $reviewHelper->getAverageRating($product);

    $percentageRatings = $reviewHelper->getPercentageRating($product);

    $customAttributeValues = $productViewHelper->getAdditionalData($product);

    $attributeData = collect($customAttributeValues)->filter(fn($item) => !empty($item['value']));

    $colorAttribute = app(\Webkul\Attribute\Repositories\AttributeRepository::class)
        ->findOneByField('code', 'color');

    $colorAttributeValue = $colorAttribute
        ? $product->attribute_values->firstWhere('attribute_id', $colorAttribute->id)
        : null;

    $colorOption = $colorAttributeValue?->integer_value
        ? app(\Webkul\Attribute\Repositories\AttributeOptionRepository::class)->find($colorAttributeValue->integer_value)
        : null;

    $colorLabel = $colorOption?->label ?: $colorOption?->admin_name;

    $colorSwatches = [
        'white' => '#ffffff',
        'black' => '#111827',
        'red' => '#dc2626',
        'green' => '#16a34a',
        'blue' => '#2563eb',
        'yellow' => '#facc15',
        'orange' => '#f97316',
        'pink' => '#ec4899',
        'purple' => '#9333ea',
        'grey' => '#9ca3af',
        'gray' => '#9ca3af',
        'brown' => '#92400e',
    ];

    $colorSwatch = $colorOption?->swatch_value
        ?: ($colorSwatches[strtolower($colorOption?->admin_name ?? '')] ?? '#e5e7eb');

    $displayProductName = $product->name;

    if ($colorLabel && ! str_contains($displayProductName, $colorLabel)) {
        $displayProductName .= ' – '.$colorLabel;
    }

    $isCatalogInquiry = str_starts_with($product->sku, 'SP-') && (float) $product->price <= 0;

    $productPrices = $product->getTypeInstance()->getProductPrices();

    $regularPrice = data_get($productPrices, 'regular.price', data_get($productPrices, 'from.regular.price'));

    $finalPrice = data_get($productPrices, 'final.price', data_get($productPrices, 'from.final.price'));

    $discountPercent = $regularPrice && $finalPrice && $finalPrice < $regularPrice
        ? (int) round((($regularPrice - $finalPrice) / $regularPrice) * 100)
        : 0;
@endphp

<!-- SEO Meta Content -->
@push('meta')
    <meta name="description"
        content="{{ trim($product->meta_description) != '' ? $product->meta_description : \Illuminate\Support\Str::limit(strip_tags($product->description), 120, '') }}"
    />

    <meta name="keywords" content="{{ $product->meta_keywords }}" />

    @if (core()->getConfigData('catalog.rich_snippets.products.enable'))
        <script type="application/ld+json">
            {!! app('Webkul\Product\Helpers\SEO')->getProductJsonLd($product) !!}
        </script>
    @endif

    <?php $productBaseImage = product_image()->getProductBaseImage($product); ?>

    <meta name="twitter:card" content="summary_large_image" />

    <meta name="twitter:title" content="{{ $displayProductName }}" />

    <meta name="twitter:description" content="{!! htmlspecialchars(trim(strip_tags($product->description))) !!}" />

    <meta name="twitter:image:alt" content="" />

    <meta name="twitter:image" content="{{ $productBaseImage['medium_image_url'] }}" />

    <meta property="og:type" content="og:product" />

    <meta property="og:title" content="{{ $displayProductName }}" />

    <meta property="og:image" content="{{ $productBaseImage['medium_image_url'] }}" />

    <meta property="og:description" content="{!! htmlspecialchars(trim(strip_tags($product->description))) !!}" />

    <meta property="og:url" content="{{ route('shop.product_or_category.index', $product->url_key) }}" />
@endPush

<!-- Page Layout -->
<x-shop::layouts>
    <!-- Page Title -->
    <x-slot:title>
        {{ trim($product->meta_title) != '' ? $product->meta_title : $displayProductName }}
    </x-slot>

    {!! view_render_event('bagisto.shop.products.view.before', ['product' => $product]) !!}

    <!-- Breadcrumbs -->
    @if (core()->getConfigData('general.general.breadcrumbs.shop'))
        <div class="flex justify-center px-7 max-lg:hidden">
            <x-shop::breadcrumbs name="product" :entity="$product" />
        </div>
    @endif

    <!-- Product Information Vue Component -->
    <v-product>
        <x-shop::shimmer.products.view />
    </v-product>

    <!-- Information Section -->
    <div class="1180:mt-20">
        <div class="max-1180:hidden">
            <x-shop::tabs ref="productTabs" position="center">
                <!-- Description Tab -->
                {!! view_render_event('bagisto.shop.products.view.description.before', ['product' => $product]) !!}

                <x-shop::tabs.item
                    id="descritpion-tab"
                    class="container mt-[60px] !p-0"
                    :title="trans('shop::app.products.view.description')"
                    :is-selected="true"
                >
                    <div class="container mt-[60px] max-1180:px-5">
                        <div class="text-lg text-on-background/60 max-1180:text-sm">
                            {!! $product->description !!}
                        </div>
                    </div>
                </x-shop::tabs.item>

                {!! view_render_event('bagisto.shop.products.view.description.after', ['product' => $product]) !!}

                <!-- Additional Information Tab -->
                @if (count($attributeData))
                    <x-shop::tabs.item
                        id="information-tab"
                        class="container mt-[60px] !p-0"
                        :title="trans('shop::app.products.view.additional-information')"
                        :is-selected="false"
                    >
                        <div class="container mt-[60px] max-1180:px-5">
                            <div class="mt-8 grid max-w-max grid-cols-[auto_1fr] gap-4">
                                @foreach ($customAttributeValues as $customAttributeValue)
                                    @if (!empty($customAttributeValue['value']))
                                        <div class="grid">
                                            <div class="text-base text-on-background">
                                                {!! $customAttributeValue['label'] !!}
                                            </div>
                                        </div>

                                        @if ($customAttributeValue['type'] == 'file')
                                            <a href="{{ Storage::url($product[$customAttributeValue['code']]) }}" download="{{ $customAttributeValue['label'] }}">
                                                <span class="icon-download text-2xl"></span>
                                            </a>
                                        @elseif ($customAttributeValue['type'] == 'image')
                                            <a href="{{ Storage::url($product[$customAttributeValue['code']]) }}" download="{{ $customAttributeValue['label'] }}">
                                                <img class="h-5 min-h-5 w-5 min-w-5" src="{{ Storage::url($customAttributeValue['value']) }}" />
                                            </a>
                                        @else
                                            <div class="grid">
                                                <div class="text-base text-on-background/60">
                                                    {!! $customAttributeValue['value'] !!}
                                                </div>
                                            </div>
                                        @endif
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    </x-shop::tabs.item>
                @endif

                <!-- Reviews Tab -->
                <x-shop::tabs.item
                    id="review-tab"
                    class="container mt-[60px] !p-0"
                    :title="trans('shop::app.products.view.review')"
                    :is-selected="false"
                >
                    @include('shop::products.view.reviews')
                </x-shop::tabs.item>
            </x-shop::tabs>
        </div>
    </div>

    <!-- Information Section -->
    <div class="container mt-6 grid gap-3 !p-0 max-1180:px-5 1180:hidden">
        <!-- Description Accordion -->
        <x-shop::accordion class="max-md:border-none" :is-active="true">
            <x-slot:header class="bg-surface max-md:!py-3 max-sm:!py-2">
                <p class="text-base font-medium 1180:hidden">
                    @lang('shop::app.products.view.description')
                </p>
            </x-slot>

            <x-slot:content class="max-sm:px-0">
                <div class="mb-5 text-lg text-on-background/60 max-1180:text-sm max-md:mb-1 max-md:px-4">
                    {!! $product->description !!}
                </div>
            </x-slot>
        </x-shop::accordion>

        <!-- Additional Information Accordion -->
        @if (count($attributeData))
            <x-shop::accordion class="max-md:border-none" :is-active="false">
                <x-slot:header class="bg-description max-md:!py-3 max-sm:!py-2">
                    <p class="text-base font-medium 1180:hidden">
                        @lang('shop::app.products.view.additional-information')
                    </p>
                </x-slot>

                <x-slot:content class="max-sm:px-0">
                    <div class="container max-1180:px-5">
                        <div class="grid max-w-max grid-cols-[auto_1fr] gap-4 text-lg text-on-background/60 max-1180:text-sm">
                            @foreach ($customAttributeValues as $customAttributeValue)
                                @if (!empty($customAttributeValue['value']))
                                    <div class="grid">
                                        <p class="text-base text-on-background">
                                            {{ $customAttributeValue['label'] }}
                                        </p>
                                    </div>

                                    @if ($customAttributeValue['type'] == 'file')
                                        <a href="{{ Storage::url($product[$customAttributeValue['code']]) }}" download="{{ $customAttributeValue['label'] }}">
                                            <span class="icon-download text-2xl"></span>
                                        </a>
                                    @elseif ($customAttributeValue['type'] == 'image')
                                        <a href="{{ Storage::url($product[$customAttributeValue['code']]) }}" download="{{ $customAttributeValue['label'] }}">
                                            <img
                                                class="h-5 min-h-5 w-5 min-w-5"
                                                src="{{ Storage::url($customAttributeValue['value']) }}"
                                                alt="Product Image"
                                            />
                                        </a>
                                    @else
                                        <div class="grid">
                                            <p class="text-base text-on-background/60">
                                                {{ $customAttributeValue['value'] ?? '-' }}
                                            </p>
                                        </div>
                                    @endif
                                @endif
                            @endforeach
                        </div>
                    </div>
                </x-slot>
            </x-shop::accordion>
        @endif

        <!-- Reviews Accordion -->
        <x-shop::accordion class="max-md:border-none" :is-active="false">
            <x-slot:header
                id="review-accordian-button"
                class="bg-surface max-md:!py-3 max-sm:!py-2"
            >
                <p class="text-base font-medium">
                    @lang('shop::app.products.view.review')
                </p>
            </x-slot>

            <x-slot:content>
                @include('shop::products.view.reviews')
            </x-slot>
        </x-shop::accordion>
    </div>

    <!-- Featured Products -->
    <x-shop::products.carousel :title="trans('shop::app.products.view.related-product-title')" :src="route('shop.api.products.related.index', ['id' => $product->id])" />

    <!-- Up-sell Products -->
    <x-shop::products.carousel :title="trans('shop::app.products.view.up-sell-title')" :src="route('shop.api.products.up-sell.index', ['id' => $product->id])" />

    {!! view_render_event('bagisto.shop.products.view.after', ['product' => $product]) !!}

    @pushOnce('scripts')
        <script
            type="text/x-template"
            id="v-product-template"
        >
            <x-shop::form
                v-slot="{ meta, errors, handleSubmit }"
                as="div"
                @invalid-submit="onInvalidSubmit"
            >
                <form
                    id="shamim-product-form"
                    ref="formData"
                    @submit="handleSubmit($event, addToCart, onInvalidSubmit)"
                >
                    <input
                        type="hidden"
                        name="product_id"
                        value="{{ $product->id }}"
                    >

                    <input
                        type="hidden"
                        name="is_buy_now"
                        v-model="is_buy_now"
                    >

                    <div class="container px-[60px] max-1180:px-0">
                        <div class="sh-product-overview mt-12 flex gap-9 max-1180:flex-wrap max-lg:mt-0 max-sm:gap-y-4">
                            <!-- Gallery Blade Inclusion -->
                            @include('shop::products.view.gallery')

                            <!-- Details -->
                            <div class="relative max-w-[590px] max-1180:w-full max-1180:max-w-full max-1180:px-5 max-sm:px-4">
                                {!! view_render_event('bagisto.shop.products.name.before', ['product' => $product]) !!}

                                <div class="flex justify-between gap-4">
                                    <h1 class="break-words text-3xl font-medium max-sm:text-xl">
                                        {{ $displayProductName }}
                                    </h1>

                                    @if (core()->getConfigData('customer.settings.wishlist.wishlist_option'))
                                        <div
                                            class="flex max-h-[46px] min-h-[46px] min-w-[46px] cursor-pointer items-center justify-center rounded-full border bg-background hover:bg-surface text-2xl transition-all hover:opacity-[0.8] max-sm:max-h-7 max-sm:min-h-7 max-sm:min-w-7 max-sm:text-base"
                                            role="button"
                                            aria-label="@lang('shop::app.products.view.add-to-wishlist')"
                                            tabindex="0"
                                            :class="isWishlist ? 'icon-heart-fill text-danger' : 'icon-heart'"
                                            @click="addToWishlist"
                                        >
                                        </div>
                                    @endif
                                </div>

                                {!! view_render_event('bagisto.shop.products.name.after', ['product' => $product]) !!}

                                @if ($colorLabel)
                                    <div class="mt-3 flex items-center gap-2 text-sm text-on-background/70 max-sm:mt-2">
                                        <span class="font-medium text-on-background">رنگ:</span>

                                        <span class="inline-flex items-center gap-2 rounded-full border border-on-background/15 bg-white px-3 py-1.5">
                                            <span
                                                class="h-4 w-4 rounded-full border border-on-background/25"
                                                style="background-color: {{ $colorSwatch }}"
                                                aria-hidden="true"
                                            ></span>

                                            <span>{{ $colorLabel }}</span>
                                        </span>
                                    </div>
                                @endif

                                <!-- Rating -->
                                {!! view_render_event('bagisto.shop.products.rating.before', ['product' => $product]) !!}

                                @if ($totalRatings = $reviewHelper->getTotalFeedback($product))
                                    <!-- Scroll To Reviews Section and Activate Reviews Tab -->
                                    <div
                                        class="mt-1 w-max cursor-pointer max-sm:mt-1.5"
                                        role="button"
                                        tabindex="0"
                                        @click="scrollToReview"
                                    >
                                        <x-shop::products.ratings
                                            class="transition-all hover:border-on-background/15 max-sm:px-3 max-sm:py-1"
                                            :average="$avgRatings"
                                            :total="$totalRatings"
                                            ::rating="true"
                                        />
                                    </div>
                                @endif

                                {!! view_render_event('bagisto.shop.products.rating.after', ['product' => $product]) !!}

                                <!-- Pricing -->
                                {!! view_render_event('bagisto.shop.products.price.before', ['product' => $product]) !!}

                                <br>
                                @if ($product->type === 'simple' && ! str_starts_with($product->sku, 'SP-'))
                                    <p class="sh-digi-product-card__unit-price">
                                        قیمت هر {!! $productResource['sale_unit'] !!}
                                        {!! core()->formatPrice($product->parent?->price ?? $product->price) !!}
                                    </p>
                                @endif

                                <div class="mt-[22px] flex items-center gap-2.5 text-2xl !font-medium max-sm:mt-2 max-sm:gap-x-2.5 max-sm:gap-y-0 max-sm:text-lg">
                                    @if ($isCatalogInquiry)
                                        <span class="text-primary">استعلام قیمت و سفارش عمده</span>
                                    @else
                                        {!! $product->getTypeInstance()->getPriceHtml() !!}
                                    @endif
                                </div>

                                @if (! $isCatalogInquiry && \Webkul\Tax\Facades\Tax::isInclusiveTaxProductPrices())
                                    <span class="text-sm font-normal text-on-background/60 max-sm:text-xs">
                                        (@lang('shop::app.products.view.tax-inclusive'))
                                    </span>
                                @endif

                                @if (! $isCatalogInquiry && count($product->getTypeInstance()->getCustomerGroupPricingOffers()))
                                    <div class="mt-2.5 grid gap-1.5">
                                        @foreach ($product->getTypeInstance()->getCustomerGroupPricingOffers() as $offer)
                                            <p class="text-on-background/60 [&>*]:text-on-background">
                                                {!! $offer !!}
                                            </p>
                                        @endforeach
                                    </div>
                                @endif

                                {!! view_render_event('bagisto.shop.products.price.after', ['product' => $product]) !!}

                                {!! view_render_event('bagisto.shop.products.short_description.before', ['product' => $product]) !!}

                                <div class="mt-6 text-lg text-on-background/60 max-sm:mt-1.5 max-sm:text-sm">
                                    {!! $product->short_description !!}
                                </div>

                                {!! view_render_event('bagisto.shop.products.short_description.after', ['product' => $product]) !!}

                                @include('shop::products.view.types.simple')

                                @include('shop::products.view.types.configurable')

                                @include('shop::products.view.types.grouped')

                                @include('shop::products.view.types.bundle')

                                @include('shop::products.view.types.downloadable')

                                @include('shop::products.view.types.booking')

                                @if ($isCatalogInquiry)
                                    <div class="mt-8 max-w-[470px] max-sm:mt-4">
                                        <a
                                            href="tel:09991240501"
                                            class="primary-button block w-full max-w-full text-center max-md:py-3 max-sm:rounded-lg max-sm:py-2.5"
                                        >
                                            تماس برای قیمت و سفارش: ۰۹۹۹۱۲۴۰۵۰۱
                                        </a>

                                        <p class="mt-3 text-sm text-on-background/60">
                                            برای دریافت قیمت روز، حداقل تیراژ و شرایط چاپ اختصاصی تماس بگیرید.
                                        </p>
                                    </div>
                                @else
                                <!-- Product Actions and Quantity Box -->
                                <div class="mt-8 flex max-w-[470px] gap-4 max-sm:mt-4">

                                    {!! view_render_event('bagisto.shop.products.view.quantity.before', ['product' => $product]) !!}
                                    @if ($product->getTypeInstance()->showQuantityBox())
                                        <div id="sh-desktop-product-quantity"></div>
                                    @endif


                                    {!! view_render_event('bagisto.shop.products.view.quantity.after', ['product' => $product]) !!}

                                    @if (core()->getConfigData('sales.checkout.shopping_cart.cart_page'))
                                        <!-- Add To Cart Button -->
                                        {!! view_render_event('bagisto.shop.products.view.add_to_cart.before', ['product' => $product]) !!}

                                        <div class="sh-digi-product-inline-cart">
                                            <x-shop::products.cart-link :product-id="$product->id">
                                                <x-shop::button
                                                    type="submit"
                                                    class="secondary-button w-full max-w-full max-md:py-3 max-sm:rounded-lg max-sm:py-1.5"
                                                    button-type="secondary-button"
                                                    :loading="false"
                                                    :title="trans('shop::app.products.view.add-to-cart')"
                                                    :disabled="! $product->isSaleable(1)"
                                                    ::loading="isStoring.addToCart"
                                                    ::disabled="isStoring.addToCart"
                                                    @click="is_buy_now=0;"
                                                />
                                            </x-shop::products.cart-link>
                                        </div>

                                        {!! view_render_event('bagisto.shop.products.view.add_to_cart.after', ['product' => $product]) !!}
                                    @endif
                                </div>

                                <!-- Buy Now Button -->
                                @if (core()->getConfigData('sales.checkout.shopping_cart.cart_page'))
                                    {!! view_render_event('bagisto.shop.products.view.buy_now.before', ['product' => $product]) !!}

                                    @if (core()->getConfigData('catalog.products.storefront.buy_now_button_display'))
                                        <x-shop::button
                                            type="submit"
                                            class="primary-button mt-5 w-full max-w-[470px] max-md:py-3 max-sm:mt-3 max-sm:rounded-lg max-sm:py-1.5"
                                            button-type="primary-button"
                                            :title="trans('shop::app.products.view.buy-now')"
                                            :disabled="! $product->isSaleable(1)"
                                            ::loading="isStoring.buyNow"
                                            @click="is_buy_now=1;"
                                            ::disabled="isStoring.buyNow"
                                        />
                                    @endif

                                    {!! view_render_event('bagisto.shop.products.view.buy_now.after', ['product' => $product]) !!}
                                @endif
                                @endif

                                {!! view_render_event('bagisto.shop.products.view.additional_actions.before', ['product' => $product]) !!}

                                <!-- Share Buttons -->
                                <div class="mt-10 flex gap-9 max-md:mt-4 max-md:flex-wrap max-sm:justify-center max-sm:gap-3">
                                    {!! view_render_event('bagisto.shop.products.view.compare.before', ['product' => $product]) !!}

                                    <div
                                        class="flex cursor-pointer items-center justify-center gap-2.5 max-sm:gap-1.5 max-sm:text-base"
                                        role="button"
                                        tabindex="0"
                                        @click="is_buy_now=0; addToCompare({{ $product->id }})"
                                    >
                                        @if (core()->getConfigData('catalog.products.settings.compare_option'))
                                            <span
                                                class="icon-compare text-2xl"
                                                role="presentation"
                                            ></span>

                                            @lang('shop::app.products.view.compare')
                                        @endif
                                    </div>

                                    {!! view_render_event('bagisto.shop.products.view.compare.after', ['product' => $product]) !!}
                                </div>

                                {!! view_render_event('bagisto.shop.products.view.additional_actions.after', ['product' => $product]) !!}
                            </div>
                        </div>
                    </div>
                    @if (! $isCatalogInquiry && core()->getConfigData('sales.checkout.shopping_cart.cart_page'))
                        <aside class="sh-digi-product-bottom-bar" aria-label="افزودن محصول به سبد خرید">
                            <div class="sh-digi-product-bottom-bar__price">
                                @if ($discountPercent)
                                    <span class="sh-digi-product-bottom-bar__discount">        {{ persian_number($discountPercent) }}٪
                </span>
                                @endif

                                <div class="sh-digi-product-bottom-bar__price-html">
                                    {!! $product->getTypeInstance()->getPriceHtml() !!}
                                </div>
                            </div>

                            @if ($product->getTypeInstance()->showQuantityBox())
                                <div id="sh-mobile-product-quantity" class="sh-digi-product-bottom-bar__quantity-slot"></div>
                            @endif

                            <x-shop::products.cart-link :product-id="$product->id">
                                <button
                                    type="submit"
                                    form="shamim-product-form"
                                    class="sh-digi-product-bottom-bar__submit"
                                    @click="is_buy_now=0"
                                    :disabled="{{ $product->isSaleable(1) ? 'false' : 'true' }} || isStoring.addToCart || isStoring.buyNow"
                                >
                                    افزودن به سبد خرید
                                </button>
                            </x-shop::products.cart-link>
                        </aside>

                    @endif
                    @if (! $isCatalogInquiry && $product->getTypeInstance()->showQuantityBox())
                        <teleport v-if="purchaseTargetsReady" :to="isMobilePurchase && {{ core()->getConfigData('sales.checkout.shopping_cart.cart_page') ? 'true' : 'false' }} ? '#sh-mobile-product-quantity' : '#sh-desktop-product-quantity'">
                            <x-shop::quantity-changer name="quantity" value="1" class="sh-product-purchase-quantity" />
                        </teleport>
                    @endif
                </form>
            </x-shop::form>
        </script>

        <script type="module">
            app.component('v-product', {
                template: '#v-product-template',

                data() {
                    return {
                        isWishlist: Boolean(
                            "{{ (bool) auth()->guard()->user()?->wishlist_items->where('channel_id', core()->getCurrentChannel()->id)->where('product_id', $product->id)->count() }}"
                        ),

                        isCustomer: '{{ auth()->guard('customer')->check() }}',

                        is_buy_now: 0,

                        purchaseTargetsReady: false,

                        isMobilePurchase: window.matchMedia('(max-width: 980px)').matches,

                        isStoring: {
                            addToCart: false,

                            buyNow: false,
                        },
                    }
                },

                mounted() {
                    this.purchaseMedia = window.matchMedia('(max-width: 980px)');
                    this.updatePurchaseLayout = event => this.isMobilePurchase = event.matches;
                    this.purchaseMedia.addEventListener('change', this.updatePurchaseLayout);
                    this.purchaseTargetsReady = true;
                    const bar = this.$refs.formData.querySelector('.sh-digi-product-bottom-bar');
                    if (bar) {
                        this.barObserver = new ResizeObserver(() => {
                            document.body.style.setProperty('--sh-product-bar-height', `${bar.getBoundingClientRect().height}px`);
                        });
                        this.barObserver.observe(bar);
                    }
                    @if (! \BagistoPlus\Visual\Facades\ThemeEditor::inDesignMode() && ! \BagistoPlus\Visual\Facades\ThemeEditor::inPreviewMode())
                    this.$axios.post('{{ route('shop.api.products.view', $product->id) }}').catch(() => {});
                    @endif
                },

                beforeUnmount() {
                    this.barObserver?.disconnect();
                    this.purchaseMedia?.removeEventListener('change', this.updatePurchaseLayout);
                    document.body.style.removeProperty('--sh-product-bar-height');
                },

                methods: {
                    onInvalidSubmit({ errors }) {
                        const message = Object.values(errors).find(Boolean);
                        if (message) this.$emitter.emit('add-flash', { type: 'error', message });
                    },
                    addToCart(params) {
                        const operation = this.is_buy_now ? 'buyNow' : 'addToCart';

                        this.isStoring[operation] = true;

                        let formData = new FormData(this.$refs.formData);

                        this.ensureQuantity(formData);

                        this.$axios.post('{{ route('shop.api.checkout.cart.store') }}', formData, {
                                headers: {
                                    'Content-Type': 'multipart/form-data'
                                }
                            })
                            .then(response => {
                                if (response.data.message) {
                                    this.$emitter.emit('update-mini-cart', response.data.data);

                                    if (operation === 'addToCart' && ! response.data.redirect) {
                                        this.$emitter.emit('shamim-product-added-to-cart', {{ $product->id }});
                                    }

                                    this.$emitter.emit('add-flash', {
                                        type: 'success',
                                        message: response.data.message
                                    });

                                    if (response.data.redirect) {
                                        window.location.href = response.data.redirect;
                                    }
                                } else {
                                    this.$emitter.emit('add-flash', {
                                        type: 'warning',
                                        message: response.data.data.message
                                    });
                                }

                                this.isStoring[operation] = false;
                            })
                            .catch(error => {
                                this.isStoring[operation] = false;

                                this.$emitter.emit('add-flash', {
                                    type: 'warning',
                                    message: error.response.data.message
                                });
                            });
                    },

                    addToWishlist() {
                        if (this.isCustomer) {
                            this.$axios.post('{{ route('shop.api.customers.account.wishlist.store') }}', {
                                    product_id: "{{ $product->id }}"
                                })
                                .then(response => {
                                    this.isWishlist = !this.isWishlist;

                                    this.$emitter.emit('add-flash', {
                                        type: 'success',
                                        message: response.data.data.message
                                    });
                                })
                                .catch(error => {});
                        } else {
                            window.location.href = "{{ route('shop.customer.session.index') }}";
                        }
                    },

                    addToCompare(productId) {
                        /**
                         * This will handle for customers.
                         */
                        if (this.isCustomer) {
                            this.$axios.post('{{ route('shop.api.compare.store') }}', {
                                    'product_id': productId
                                })
                                .then(response => {
                                    this.$emitter.emit('add-flash', {
                                        type: 'success',
                                        message: response.data.data.message
                                    });
                                })
                                .catch(error => {
                                    if ([400, 422].includes(error.response.status)) {
                                        this.$emitter.emit('add-flash', {
                                            type: 'warning',
                                            message: error.response.data.data.message
                                        });

                                        return;
                                    }

                                    this.$emitter.emit('add-flash', {
                                        type: 'error',
                                        message: error.response.data.message
                                    });
                                });

                            return;
                        }

                        /**
                         * This will handle for guests.
                         */
                        let existingItems = this.getStorageValue(this.getCompareItemsStorageKey()) ?? [];

                        if (existingItems.length) {
                            if (!existingItems.includes(productId)) {
                                existingItems.push(productId);

                                this.setStorageValue(this.getCompareItemsStorageKey(), existingItems);

                                this.$emitter.emit('add-flash', {
                                    type: 'success',
                                    message: "@lang('shop::app.products.view.add-to-compare')"
                                });
                            } else {
                                this.$emitter.emit('add-flash', {
                                    type: 'warning',
                                    message: "@lang('shop::app.products.view.already-in-compare')"
                                });
                            }
                        } else {
                            this.setStorageValue(this.getCompareItemsStorageKey(), [productId]);

                            this.$emitter.emit('add-flash', {
                                type: 'success',
                                message: "@lang('shop::app.products.view.add-to-compare')"
                            });
                        }
                    },

                    updateQty(quantity, id) {
                        this.isLoading = true;

                        let qty = {};

                        qty[id] = quantity;

                        this.$axios.put('{{ route('shop.api.checkout.cart.update') }}', {
                                qty
                            })
                            .then(response => {
                                if (response.data.message) {
                                    this.cart = response.data.data;
                                } else {
                                    this.$emitter.emit('add-flash', {
                                        type: 'warning',
                                        message: response.data.data.message
                                    });
                                }

                                this.isLoading = false;
                            }).catch(error => this.isLoading = false);
                    },

                    getCompareItemsStorageKey() {
                        return 'compare_items';
                    },

                    setStorageValue(key, value) {
                        localStorage.setItem(key, JSON.stringify(value));
                    },

                    getStorageValue(key) {
                        let value = localStorage.getItem(key);

                        if (value) {
                            value = JSON.parse(value);
                        }

                        return value;
                    },

                    scrollToReview() {
                        let accordianElement = document.querySelector('#review-accordian-button');

                        if (accordianElement) {
                            accordianElement.click();

                            accordianElement.scrollIntoView({
                                behavior: 'smooth'
                            });
                        }

                        let tabElement = document.querySelector('#review-tab-button');

                        if (tabElement) {
                            tabElement.click();

                            tabElement.scrollIntoView({
                                behavior: 'smooth'
                            });
                        }
                    },

                    ensureQuantity(formData) {
                        if (!formData.has('quantity')) {
                            formData.append('quantity', 1);
                        }
                    },
                },
            });
        </script>
    @endPushOnce

    @if (! $isCatalogInquiry && core()->getConfigData('sales.checkout.shopping_cart.cart_page'))
        @pushOnce('scripts')
            <script>
                document.body.classList.add('shamim-product-page');
            </script>
        @endPushOnce
    @endif
</x-shop::layouts>
