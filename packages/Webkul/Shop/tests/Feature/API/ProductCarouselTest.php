<?php

use BagistoPlus\ShamimDigiMobile\Sections\FurnitureProducts;
use BagistoPlus\Visual\Sections\Section;
use BagistoPlus\Visual\Sections\Support\SectionData;
use Webkul\Faker\Helpers\Category as CategoryFaker;
use Webkul\Faker\Helpers\Product as ProductFaker;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Models\OrderItem;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

function carouselProduct($category, int $priority = 0)
{
    return (new ProductFaker)->getSimpleProductFactory()->hasAttached($category)->create(['search_priority' => $priority]);
}

it('honors arbitrary carousel counts and prioritizes the selected category before pagination', function () {
    $category = (new CategoryFaker)->factory()->create();
    $other = (new CategoryFaker)->factory()->create();
    carouselProduct($other, 999);
    $ids = [];
    foreach (range(1, 13) as $priority) {
        $ids[] = carouselProduct($category, $priority)->id;
    }
    foreach ([1, 3, 7, 10, 20] as $limit) {
        $response = getJson(route('shop.api.products.carousel', ['category_id' => $category->id, 'limit' => $limit]))
            ->assertOk()->assertJsonCount(min(13, $limit), 'data')->assertJsonPath('meta.total', 13);
        expect(array_column($response->json('data'), 'id'))->toBe(array_slice(array_reverse($ids), 0, $limit));
    }
    getJson(route('shop.api.products.carousel', ['category_id' => $category->id, 'limit' => 10, 'page' => 2]))
        ->assertOk()->assertJsonCount(3, 'data')->assertJsonPath('data.0.id', $ids[2]);
});

it('ranks discounts within product priority and excludes products without a discount', function () {
    $category = (new CategoryFaker)->factory()->create();
    $low = carouselProduct($category);
    $high = carouselProduct($category, 10);
    $largest = carouselProduct($category);
    $regular = carouselProduct($category, 999);
    foreach ([[$low, 70], [$high, 90], [$largest, 40], [$regular, 100]] as [$product, $price]) {
        $product->price_indices()->update(['regular_min_price' => 100, 'min_price' => $price]);
    }
    $response = getJson(route('shop.api.products.carousel', ['category_id' => $category->id, 'collection' => 'discounted']))->assertOk();
    expect(array_column($response->json('data'), 'id'))->toBe([$high->id, $largest->id, $low->id]);
});

it('ranks viewed products within priority and deduplicates repeat views from the same session', function () {
    $category = (new CategoryFaker)->factory()->create();
    $low = carouselProduct($category);
    $high = carouselProduct($category, 10);
    $largest = carouselProduct($category);
    foreach ([[$low, 2], [$high, 1], [$largest, 20]] as [$product, $views]) {
        $product->newQuery()->whereKey($product->id)->update(['storefront_views' => $views]);
    }
    $response = getJson(route('shop.api.products.carousel', ['category_id' => $category->id, 'collection' => 'most_viewed']))->assertOk();
    expect(array_column($response->json('data'), 'id'))->toBe([$high->id, $largest->id, $low->id]);
    $this->withCredentials()->withCookie(config('session.cookie'), session()->getId());
    postJson(route('shop.api.products.view', $high->id))->assertOk();
    postJson(route('shop.api.products.view', $high->id))->assertOk();
    expect((int) $high->fresh()->storefront_views)->toBe(2);
});

it('ranks actual net invoiced sales within priority and ignores canceled and fully refunded sales', function () {
    $category = (new CategoryFaker)->factory()->create();
    $high = carouselProduct($category, 10);
    $largest = carouselProduct($category);
    $low = carouselProduct($category);
    $canceled = carouselProduct($category, 999);
    $refunded = carouselProduct($category, 999);
    foreach ([[$high, 1, 0, 'completed'], [$largest, 20, 2, 'completed'], [$low, 5, 0, 'completed'], [$canceled, 100, 0, 'canceled'], [$refunded, 100, 100, 'closed']] as [$product, $invoiced, $refund, $status]) {
        $order = Order::factory()->create(['status' => $status, 'channel_id' => core()->getCurrentChannel()->id]);
        OrderItem::factory()->create(['order_id' => $order->id, 'product_id' => $product->id, 'qty_invoiced' => $invoiced, 'qty_refunded' => $refund]);
    }
    $response = getJson(route('shop.api.products.carousel', ['category_id' => $category->id, 'collection' => 'best_selling']))->assertOk();
    expect(array_column($response->json('data'), 'id'))->toBe([$high->id, $largest->id, $low->id]);
});

it('validates carousel inputs', function (array $params, string $field) {
    getJson(route('shop.api.products.carousel', $params))->assertUnprocessable()->assertJsonValidationErrors($field);
})->with([
    [['limit' => 0], 'limit'],
    [['limit' => 51], 'limit'],
    [['collection' => 'invalid'], 'collection'],
    [['category_id' => -1], 'category_id'],
]);

it('keeps duplicate section filters independent and renders the configured heading', function () {
    themes()->set('shamim-digi-mobile');
    $category = (new CategoryFaker)->factory()->create();
    $translation = $category->translateOrNew(core()->getCurrentLocale()->code);
    $translation->name = 'Pizza';
    $translation->slug = 'carousel-pizza';
    $category->save();
    $category->refresh();
    $schema = new Section('shamim-digi-mobile::furniture-products', 'Products', settings: array_map(fn ($setting) => $setting->toArray(), FurnitureProducts::settings()));
    foreach ([['one', 3, 'discounted'], ['two', 7, 'best_selling']] as [$id, $limit, $collection]) {
        $data = SectionData::make($id, ['settings' => ['category' => $category->id, 'limit' => $limit, 'collection' => $collection, 'heading' => 'Pizza '.$id]], $schema);
        $component = (new ReflectionClass(FurnitureProducts::class))->newInstanceWithoutConstructor();
        $component->section = $data;
        expect($component->getFilters())->toBe(['category_id' => $category->id, 'collection' => $collection, 'limit' => $limit]);
        $html = view()->file(base_path('packages/BagistoPlus/ShamimDigiMobile/resources/views/sections/furniture-products.blade.php'), ['section' => $data, 'getFilters' => fn () => $component->getFilters()])->render();
        expect($html)->toContain('Pizza '.$id, 'limit='.$limit, 'collection='.$collection)
            ->toContain('navigation-link="'.e($category->url).'"')
            ->not->toContain('class="sh-title"');
    }
});
