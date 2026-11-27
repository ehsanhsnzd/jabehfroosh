@push('meta')
    <meta name="description" content="دسته‌بندی محصولات جعبه فروش؛ انواع جعبه غذا، کاغذ بسته‌بندی، ظروف و ملزومات سرو. بسته‌بندی مناسب کسب‌وکارتان را پیدا کنید.">
    <link rel="canonical" href="{{ route('shop.categories.directory') }}">
@endpush

<x-shop::layouts :has-footer="false" :has-feature="false">
    <x-slot:title>دسته‌بندی محصولات | جعبه فروش</x-slot>

    <v-category-directory>
        <div class="sh-directory sh-directory--loading" role="status">در حال آماده‌سازی دسته‌بندی‌ها…</div>
    </v-category-directory>

    <noscript>
        <div class="sh-directory">
            <h1>دسته‌بندی محصولات</h1>
            @foreach ($directory as $category)
                <h2><a href="{{ $category['url'] }}">{{ $category['name'] }}</a></h2>
                @include('shamim-digi-mobile::categories.directory-links', ['nodes' => $category['children']])
            @endforeach
        </div>
    </noscript>

    @pushOnce('scripts')
        <script type="text/x-template" id="v-category-directory-template">
            <section class="sh-directory" dir="rtl" ref="directory" aria-label="دسته‌بندی محصولات">
{{--                <header class="sh-directory__heading" ref="heading">--}}
{{--                    <div>--}}
{{--                        <span class="sh-directory__eyebrow">برای هر محصول، یک بسته‌بندی</span>--}}
{{--                        <h1>دسته‌بندی محصولات</h1>--}}
{{--                    </div>--}}
{{--                    <label class="sh-directory__search">--}}
{{--                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></svg>--}}
{{--                        <input type="search" v-model="query" placeholder="جستجو در دسته‌بندی‌ها…" aria-label="جستجو در دسته‌بندی‌ها" autocomplete="off">--}}
{{--                    </label>--}}
{{--                </header>--}}

                <div v-if="categories.length" class="sh-directory__workspace" ref="workspace">
                    <nav class="sh-directory__rail" aria-label="دسته‌های اصلی">
                        <button v-for="(category, index) in filteredCategories" :key="category.id" type="button"
                            :class="['sh-directory__tab', { 'is-active': activeId === category.id }]"
                            :aria-current="activeId === category.id ? 'true' : null" :aria-controls="'directory-panel-' + category.id"
                            @click="selectCategory(category)">
                            <span class="sh-directory__tab-image"><img :src="category.image" alt="" loading="lazy" v-on:error="fallbackImage"></span>
                            <span>@{{ category.name }}</span>
                            <svg class="sh-directory__tab-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path d="m14 7-5 5 5 5"/></svg>
                        </button>
                    </nav>

                    <div class="sh-directory__content" ref="content" aria-live="polite">
                        <p v-if="!filteredCategories.length" class="sh-directory__empty">دسته‌ای با این نام پیدا نشد. عبارت دیگری را امتحان کنید.</p>
                        @foreach ($directory as $category)
                            <section v-show="activeId === {{ $category['id'] }} && filteredCategories.length" id="directory-panel-{{ $category['id'] }}" aria-label="{{ $category['name'] }}">
                                <a class="sh-directory__all-link" href="{{ $category['url'] }}">همهٔ محصولات {{ $category['name'] }} <span aria-hidden="true">←</span></a>
                                <div class="sh-directory__intro">
                                    <div>
                                        <span class="sh-directory__eyebrow">انتخاب بسته‌بندی</span>
                                        <h2>{{ $category['name'] }}</h2>
                                        @if ($category['description'])
                                            <p>{{ \Illuminate\Support\Str::limit($category['description'], 180) }}</p>
                                        @else
                                            <p>مدل‌ها را ببینید و بسته‌بندی مناسب کارتان را انتخاب کنید.</p>
                                        @endif
                                    </div>
                                    <img src="{{ $category['image'] }}" alt="" loading="lazy" v-on:error="fallbackImage">
                                </div>

                                @if ($category['children'])
                                    <div class="sh-directory__section-heading"><h3>انتخاب بر اساس نوع محصول</h3><span>{{ count($category['children']) }} دسته</span></div>
                                    <div class="sh-directory__tiles">
                                        @foreach ($category['children'] as $child)
                                            <a class="sh-directory__tile" href="{{ $child['url'] }}">
                                                <span><img src="{{ $child['image'] }}" alt="" loading="lazy" v-on:error="fallbackImage"></span>
                                                <h4>{{ $child['name'] }}</h4>
                                            </a>
                                        @endforeach
                                        <a class="sh-directory__tile sh-directory__tile--all" href="{{ $category['url'] }}">
                                            <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg></span>
                                            <h4>همهٔ مدل‌ها</h4>
                                        </a>
                                    </div>

                                    <div class="sh-directory__groups">
                                        @foreach ($category['children'] as $child)
                                            <details class="sh-directory__group" @if ($loop->first) open @endif>
                                                <summary>{{ $child['name'] }}<span aria-hidden="true">⌄</span></summary>
                                                @if ($child['children'])
                                                    <a class="sh-directory__group-all" href="{{ $child['url'] }}">مشاهدهٔ همه ←</a>
                                                    @include('shamim-digi-mobile::categories.directory-links', ['nodes' => $child['children']])
                                                @else
                                                    <p class="sh-directory__group-description">{{ $child['description'] ? \Illuminate\Support\Str::limit($child['description'], 160) : 'برای مقایسهٔ مدل‌ها و دیدن مشخصات، وارد این دسته شوید.' }}</p>
                                                    <a class="sh-directory__group-all" href="{{ $child['url'] }}">مشاهدهٔ محصولات {{ $child['name'] }} ←</a>
                                                @endif
                                            </details>
                                        @endforeach
                                    </div>
                                @endif
                            </section>
                        @endforeach

                        <section v-if="filteredCategories.length" class="sh-directory__products" aria-label="محصولات این دسته">
                            <div class="sh-directory__section-heading"><h3>از محصولات این دسته</h3><a :href="activeCategory.url">مشاهده همه ←</a></div>
                            <div v-if="loading" class="sh-directory__product-grid" role="status" aria-label="در حال دریافت محصولات">
                                <div v-for="item in 4" :key="item" class="sh-directory__skeleton"></div>
                            </div>
                            <div v-else-if="products.length" class="sh-directory__product-grid">
                                <a v-for="product in products" :key="product.id" :href="productUrl(product)" class="sh-directory__product">
                                    <img :src="product.base_image?.medium_image_url || fallback" :alt="product.name" loading="lazy" v-on:error="fallbackImage">
                                    <h4>@{{ product.name }}</h4>
                                    <span>@{{ product.is_catalog_inquiry ? 'مشاهده و استعلام قیمت' : product.min_price }}</span>
                                </a>
                            </div>
                            <div v-else class="sh-directory__empty">
                                <p>@{{ loadFailed ? 'دریافت محصولات انجام نشد.' : 'محصولات این دسته را در صفحهٔ اختصاصی آن ببینید.' }}</p>
                                <button v-if="loadFailed" type="button" @click="loadProducts">تلاش دوباره</button>
                                <a :href="activeCategory.url">رفتن به محصولات ←</a>
                            </div>
                        </section>
                    </div>
                </div>
                <div v-else class="sh-directory__empty">دسته‌بندی محصولات به‌زودی در این بخش نمایش داده می‌شود.</div>
            </section>
        </script>

        <script type="module">
            app.component('v-category-directory', {
                template: '#v-category-directory-template',
                data() {
                    const categories = @json($directory);
                    return {
                        categories, activeId: categories[0]?.id ?? null, query: '', products: [],
                        loading: false, loadFailed: false, requestNumber: 0, productCache: {},
                        fallback: @json(asset('themes/shop/shamim-pack/images/catalog-food.webp')),
                    };
                },
                computed: {
                    filteredCategories() {
                        const query = this.normalize(this.query);
                        const matches = category => this.normalize(category.name).includes(query) || category.children.some(matches);
                        return this.categories.filter(matches);
                    },
                    activeCategory() {
                        return this.categories.find(category => category.id === this.activeId) ?? {};
                    },
                },
                watch: {
                    query() {
                        if (!this.filteredCategories.some(category => category.id === this.activeId) && this.filteredCategories.length) {
                            this.selectCategory(this.filteredCategories[0]);
                        }
                    },
                },
                mounted() {
                    const selected = Number(new URL(window.location.href).searchParams.get('category'));
                    if (this.categories.some(category => category.id === selected)) this.activeId = selected;
                    this.loadProducts();
                    this.$nextTick(() => {
                        const rail = this.$refs.directory.querySelector('.sh-directory__rail');
                        const active = rail?.querySelector('.is-active');
                        if (active) rail.scrollTop += active.getBoundingClientRect().top - rail.getBoundingClientRect().top;
                        this.resizeObserver = new ResizeObserver(() => this.sizeWorkspace());
                        [this.$refs.heading, document.querySelector('.sh-digi-mobile-header'), document.querySelector('.sh-mobile-bottom-nav')]
                            .filter(Boolean).forEach(element => this.resizeObserver.observe(element));
                        this.sizeWorkspace();
                    });
                    window.addEventListener('resize', this.sizeWorkspace);
                    window.visualViewport?.addEventListener('resize', this.sizeWorkspace);
                },
                beforeUnmount() {
                    this.resizeObserver?.disconnect();
                    window.removeEventListener('resize', this.sizeWorkspace);
                    window.visualViewport?.removeEventListener('resize', this.sizeWorkspace);
                    this.requestNumber++;
                },
                methods: {
                    normalize(value) {
                        return value.replace(/ي/g, 'ی').replace(/ك/g, 'ک').replace(/[\s\u200c]+/g, '').toLowerCase();
                    },
                    sizeWorkspace() {
                        const workspace = this.$refs.workspace;
                        if (!workspace) return;
                        const nav = document.querySelector('.sh-mobile-bottom-nav');
                        const hasNav = nav && nav.getClientRects().length > 0;
                        this.$refs.directory.classList.toggle('sh-directory--mobile-nav', Boolean(hasNav));
                        if (hasNav) {
                            const height = Math.max(0, nav.getBoundingClientRect().top - workspace.getBoundingClientRect().top);
                            this.$refs.directory.style.setProperty('--directory-height', `${height}px`);
                        } else {
                            this.$refs.directory.style.removeProperty('--directory-height');
                        }
                    },
                    selectCategory(category) {
                        this.activeId = category.id;
                        this.$refs.content.scrollTop = 0;
                        const url = new URL(window.location.href);
                        url.searchParams.set('category', category.id);
                        window.history.replaceState({}, '', url);
                        this.loadProducts();
                    },
                    async loadProducts() {
                        if (!this.activeId) return;
                        const id = this.activeId;
                        const request = ++this.requestNumber;
                        this.loadFailed = false;
                        this.products = this.productCache[id] ?? [];
                        this.loading = !this.productCache[id];
                        if (!this.loading) return;
                        try {
                            const response = await this.$axios.get(@json(route('shop.api.products.index')), {
                                params: { category_id: id, limit: 12, sort: 'name-asc' },
                            });
                            if (request !== this.requestNumber) return;
                            this.products = response.data.data.slice(0, 6);
                            this.productCache[id] = this.products;
                        } catch {
                            if (request === this.requestNumber) this.loadFailed = true;
                        } finally {
                            if (request === this.requestNumber) this.loading = false;
                        }
                    },
                    productUrl(product) {
                        return @json(url('/')) + '/' + product.url_key;
                    },
                    fallbackImage(event) {
                        if (event.target.getAttribute('src') !== this.fallback) event.target.src = this.fallback;
                    },
                },
            });
        </script>
    @endPushOnce
</x-shop::layouts>
