<v-shimmer-image {{ $attributes }}>
    <div {{ $attributes->merge(['class' => 'shimmer']) }}></div>
</v-shimmer-image>

@pushOnce('scripts')
    <script type="text/x-template" id="v-shimmer-image-template">
        <div ref="placeholder" class="shimmer" v-bind="$attrs" v-show="isLoading" aria-hidden="true"></div>
        <img ref="image" v-bind="$attrs" :src="resolvedSrc || undefined" decoding="async"
            :fetchpriority="fetchPriority" @load="onLoad" v-on:error="onError" v-show="!isLoading">
    </script>
    <script type="module">
        app.component('v-shimmer-image', {
            template: '#v-shimmer-image-template',
            props: {
                lazy: { type: Boolean, default: true },
                src: { type: String, default: '' },
            },
            data() {
                return { isLoading: true, resolvedSrc: '', fetchPriority: 'auto',
                    fallback: @json(bagisto_asset('images/medium-product-placeholder.webp')) };
            },
            watch: {
                src() { this.prepareImage(); },
            },
            mounted() { this.prepareImage(); },
            beforeUnmount() { this.observer?.disconnect(); },
            methods: {
                prepareImage() {
                    this.observer?.disconnect();
                    this.isLoading = true;
                    this.resolvedSrc = '';
                    this.$nextTick(() => {
                        const placeholder = this.$refs.placeholder;
                        if (!placeholder) return;
                        const rect = placeholder.getBoundingClientRect();
                        if (!this.lazy || !('IntersectionObserver' in window) || (rect.bottom > 0 && rect.top < window.innerHeight && rect.right > 0 && rect.left < window.innerWidth)) {
                            this.startLoading(true);
                            return;
                        }
                        this.observer = new IntersectionObserver(entries => {
                            if (entries.some(entry => entry.isIntersecting)) this.startLoading(false);
                        }, { rootMargin: '400px 0px' });
                        this.observer.observe(placeholder);
                    });
                },
                startLoading(priority) {
                    this.observer?.disconnect();
                    this.fetchPriority = priority ? 'high' : 'auto';
                    this.resolvedSrc = this.src || this.fallback;
                },
                onLoad() { this.isLoading = false; },
                onError() {
                    if (this.resolvedSrc !== this.fallback) this.resolvedSrc = this.fallback;
                    else this.isLoading = false;
                },
            },
        });
    </script>
@endPushOnce
