@props(['title', 'src', 'navigationLink', 'selectedProducts', 'liveUpdate', 'prevIcon', 'nextIcon'])
<v-products-carousel
    src="{{ $src }}"
    title="{{ $title }}"
    navigation-link="{{ $navigationLink ?? '' }}"
    :selected-products="@js($selectedProducts ?? [])"
>
    @isset($heading)
        <template #heading>{{ $heading }}</template>
    @endisset

    <x-shop::shimmer.products.carousel :navigation-link="$navigationLink ?? false" />
</v-products-carousel>

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-products-carousel-template"
    >
        <div
            class="container py-10 max-lg:px-8 max-md:py-6 max-sm:py-4 max-sm:!px-4"
            v-if="! isLoading && products.length"
        >
            <div class="flex justify-between">
                <slot name="heading">
                    <h2 v-if="title" class="font-dmserif text-3xl max-md:text-2xl max-sm:text-xl" {!! isset($liveUpdate) ? $liveUpdate['title'] : '' !!}>
                        @{{ title }}
                    </h2>
                </slot>

                <div class="sh-product-carousel-tools">
                    <a
                        :href="navigationLink"
                        class="inline-flex shrink-0"
                        v-if="navigationLink"
                    >
                        <p class="flex items-center whitespace-nowrap text-base max-sm:text-sm">
                            @lang('shop::app.components.products.carousel.view-all')

                            <span class="icon-arrow-right text-2xl max-md:text-lg max-sm:text-sm"></span>
                        </p>
                    </a>

                    <div v-if="products.length > 1" class="sh-product-carousel-arrows">
                        <button type="button" :disabled="!canScroll" aria-label="@lang('shop::app.components.products.carousel.previous')" @click="swipeLeft">
                            @isset($prevIcon)
                                @svg($prevIcon, ['class' => 'h-5 w-5 rtl:transform rtl:rotate-180'])
                            @else
                                <span class="icon-arrow-left-stylish rtl:icon-arrow-right-stylish inline-block text-2xl"></span>
                            @endisset
                        </button>
                        <button type="button" :disabled="!canScroll" aria-label="@lang('shop::app.components.products.carousel.next')" @click="swipeRight">
                            @isset($nextIcon)
                                @svg($nextIcon, ['class' => 'h-5 w-5 rtl:transform rtl:rotate-180'])
                            @else
                                <span class="icon-arrow-right-stylish rtl:icon-arrow-left-stylish inline-block text-2xl"></span>
                            @endisset
                        </button>
                    </div>
                </div>
            </div>

            <div
                ref="swiperContainer"
                class="sh-product-rail flex gap-8 pb-2.5 [&>*]:flex-[0] mt-10 overflow-auto scroll-smooth scrollbar-hide max-md:gap-7 max-md:mt-5 max-sm:gap-4 max-md:pb-0 max-md:whitespace-nowrap"
            >
                <x-shop::products.card
                    class="min-w-[291px] max-md:h-fit max-md:min-w-56 max-sm:min-w-[192px]"
                    v-for="product in products"
                />
            </div>

        </div>

        <!-- Product Card Listing -->
        <template v-if="isLoading">
            <x-shop::shimmer.products.carousel :navigation-link="$navigationLink ?? false" />
        </template>
    </script>

    <script type="module">
        app.component('v-products-carousel', {
            template: '#v-products-carousel-template',

            props: [
                'src',
                'title',
                'navigationLink',
                'selectedProducts'
            ],

            data() {
                return {
                    isLoading: true,

                    products: [],

                    requestId: 0,

                    canScroll: false,
                };
            },

            mounted() {
                if (this.selectedProducts.length > 0) {
                    this.isLoading = false;
                    this.products = this.selectedProducts;
                    this.observeRail();
                } else {
                    this.getProducts();
                }
            },

            watch: {
                src() {
                    if (!this.selectedProducts.length) this.getProducts();
                },
            },

            beforeUnmount() {
                this.railObserver?.disconnect();
                this.productsAbortController?.abort();
                this.requestId++;
            },

            methods: {
                getProducts() {
                    this.productsAbortController?.abort();
                    this.productsAbortController = new AbortController();
                    const requestId = ++this.requestId;
                    this.railObserver?.disconnect();
                    this.isLoading = true;

                    this.$axios.get(this.src, { signal: this.productsAbortController.signal })
                        .then(response => {
                            if (requestId !== this.requestId) return;
                            this.products = response.data.data;
                            this.isLoading = false;
                            this.observeRail();
                        }).catch(error => {
                            if (requestId !== this.requestId || error.code === 'ERR_CANCELED') return;
                            this.products = [];
                            this.isLoading = false;
                        });
                },

                observeRail() {
                    this.$nextTick(() => {
                        this.railObserver?.disconnect();
                        const rail = this.$refs.swiperContainer;
                        if (!rail) return;
                        const measure = () => this.canScroll = rail.scrollWidth > rail.clientWidth + 1;
                        this.railObserver = new ResizeObserver(measure);
                        this.railObserver.observe(rail);
                        measure();
                    });
                },

                scrollProducts(direction) {
                    const rail = this.$refs.swiperContainer;
                    if (!rail?.firstElementChild) return;
                    const step = rail.firstElementChild.getBoundingClientRect().width + (parseFloat(getComputedStyle(rail).columnGap) || 0);
                    const max = rail.scrollWidth - rail.clientWidth;
                    const rtl = getComputedStyle(rail).direction === 'rtl';
                    const current = Math.min(max, Math.abs(rail.scrollLeft));
                    const forward = (rtl ? -direction : direction) > 0;
                    const next = forward
                        ? (current >= max - 1 ? 0 : Math.min(max, current + step))
                        : (current <= 1 ? max : Math.max(0, current - step));
                    rail.scrollTo({ left: rtl ? -next : next, behavior: 'smooth' });
                },

                swipeLeft() { this.scrollProducts(-1); },
                swipeRight() { this.scrollProducts(1); },
            },
        });
    </script>
@endPushOnce
