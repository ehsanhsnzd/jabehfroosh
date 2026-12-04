<?php

namespace Webkul\Shop\Http\Controllers\API;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Webkul\Category\Repositories\CategoryRepository;
use Webkul\Marketing\Jobs\UpdateCreateSearchTerm as UpdateCreateSearchTermJob;
use Webkul\Product\Helpers\CatalogRegion;
use Webkul\Product\Repositories\ProductRepository;
use Webkul\Shop\Helpers\CatalogApiCache;
use Webkul\Shop\Helpers\StorefrontRegion;
use Webkul\Shop\Http\Resources\ProductCardResource;

class ProductController extends APIController
{
    /**
     * Create a controller instance.
     *
     * @return void
     */
    public function __construct(
        protected CategoryRepository $categoryRepository,
        protected ProductRepository $productRepository,
        protected CatalogApiCache $catalogApiCache
    ) {}

    /**
     * Product listings.
     */
    public function index(): JsonResource|JsonResponse
    {
        $searchEngine = 'database';

        if (core()->getConfigData('catalog.products.search.engine') == 'elastic') {
            $searchEngine = core()->getConfigData('catalog.products.search.storefront_mode');
        }

        $searchData = $this->resolveSearchQueryData($searchEngine);

        $query = $searchData['effective_query'] ?? $searchData['original_query'];

        /**
         * Search results are never cached: the search-term space is unbounded
         * and the search-term job must run on every request.
         */
        if (! empty($query)) {
            $products = $this->getProducts($searchEngine, $query);

            /**
             * Update or create search term only if
             * there is only one filter that is query param
             */
            if (count(request()->except(['mode', 'sort', 'limit'])) == 1) {
                UpdateCreateSearchTermJob::dispatch([
                    'term' => $query,
                    'results' => $products->total(),
                    'channel_id' => core()->getCurrentChannel()->id,
                    'locale' => app()->getLocale(),
                ]);
            }

            return ProductCardResource::collection($products);
        }

        /**
         * Listing/carousel responses (no search term) are cached per catalog
         * version, so repeated homepage visits skip the database entirely.
         */
        $data = $this->catalogApiCache->remember('products', request()->query(), function () use ($searchEngine) {
            return ProductCardResource::collection($this->getProducts($searchEngine, ''))
                ->response()
                ->getData(true);
        });

        return response()->json($data)->withHeaders($this->catalogCacheHeaders());
    }

    public function carousel(): JsonResource|JsonResponse
    {
        $filters = request()->validate([
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'collection' => ['sometimes', Rule::in(['all', 'discounted', 'most_viewed', 'best_selling'])],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);

        $load = fn () => ProductCardResource::collection($this->productRepository->getCarouselProducts(array_merge($filters, [
            'channel_id' => core()->getCurrentChannel()->id,
            'status' => 1,
            'visible_individually' => 1,
            'catalog_region' => StorefrontRegion::selected(),
        ])));

        // Live statistics must not wait for a catalog edit to change their ranking.
        if (in_array($filters['collection'] ?? 'all', ['most_viewed', 'best_selling'], true)) {
            return $load();
        }

        $data = $this->catalogApiCache->remember('product-carousel-v1', $filters, fn () => $load()->response()->getData(true));

        return response()->json($data)->withHeaders($this->catalogCacheHeaders());
    }

    public function recordView(int $id): JsonResponse
    {
        $product = $this->productRepository->findOrFail($id);
        abort_unless($product->status && $product->visible_individually
            && $product->channels()->where('channels.id', core()->getCurrentChannel()->id)->exists(), 404);

        $key = 'product-view:'.hash('sha256', request()->session()->getId().':'.core()->getCurrentChannel()->id.':'.$id);
        if (Cache::add($key, true, now()->addMinutes(30))) {
            $this->productRepository->incrementStorefrontViews($id);
        }

        return response()->json(['recorded' => true]);
    }

    /**
     * Fetch the storefront product listing for the given search engine and query.
     */
    protected function getProducts(string $searchEngine, string $query)
    {
        return $this->productRepository
            ->setSearchEngine($searchEngine)
            ->getAll(array_merge(request()->query(), [
                'query' => $query,
                'channel_id' => core()->getCurrentChannel()->id,
                'status' => 1,
                'visible_individually' => 1,
                'catalog_region' => StorefrontRegion::selected(),
            ]));
    }

    /**
     * Resolve search query data.
     */
    protected function resolveSearchQueryData($searchEngine): array
    {
        if (request()->query('suggest', '') === '0') {
            return [
                'original_query' => request()->query('query', ''),
                'effective_query' => null,
            ];
        }

        $originalQuery = request()->query('query', '');

        return [
            'original_query' => $originalQuery,
            'effective_query' => $this->getEffectiveQuery($originalQuery, $searchEngine),
        ];
    }

    /**
     * It will return the effective query based on the search engine.
     */
    protected function getEffectiveQuery(string $originalQuery, string $searchEngine): ?string
    {
        $effectiveQuery = $this->productRepository->setSearchEngine($searchEngine)->getSuggestions($originalQuery);

        return $effectiveQuery;
    }

    /**
     * Related product listings.
     *
     * @param  int  $id
     */
    public function relatedProducts($id): JsonResource
    {
        $product = $this->productRepository->findOrFail($id);

        $relatedQuery = $product->related_products();
        CatalogRegion::apply($relatedQuery->getQuery(), StorefrontRegion::selected());

        $relatedProducts = $relatedQuery
            ->take(core()->getConfigData('catalog.products.product_view_page.no_of_related_products'))
            ->get();

        return ProductCardResource::collection($relatedProducts);
    }

    /**
     * Up-sell product listings.
     *
     * @param  int  $id
     */
    public function upSellProducts($id): JsonResource
    {
        $product = $this->productRepository->findOrFail($id);

        $upSellQuery = $product->up_sells();
        CatalogRegion::apply($upSellQuery->getQuery(), StorefrontRegion::selected());

        $upSellProducts = $upSellQuery
            ->take(core()->getConfigData('catalog.products.product_view_page.no_of_up_sells_products'))
            ->get();

        return ProductCardResource::collection($upSellProducts);
    }
}
