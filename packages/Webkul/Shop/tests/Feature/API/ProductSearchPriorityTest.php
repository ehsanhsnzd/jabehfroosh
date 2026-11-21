<?php

use Webkul\Core\Facades\ElasticSearch;
use Webkul\Faker\Helpers\Category as CategoryFaker;
use Webkul\Faker\Helpers\Product as ProductFaker;
use Webkul\Product\Helpers\Indexers\ElasticSearch as ElasticIndexer;
use Webkul\Product\Repositories\ElasticSearchRepository;

use function Pest\Laravel\getJson;

function prioritySearchProduct($category, string $name, int $priority)
{
    return (new ProductFaker(['attribute_value' => ['name' => ['text_value' => $name, 'locale' => app()->getLocale()]]]))
        ->getSimpleProductFactory()->hasAttached($category)->create(['search_priority' => $priority]);
}

it('ranks higher priority first in category and global search while retaining the selected sort for ties', function () {
    $needle = 'priorityneedle'.bin2hex(random_bytes(5));
    $category = (new CategoryFaker)->factory()->create();
    $other = (new CategoryFaker)->factory()->create();
    $low = prioritySearchProduct($category, $needle.' Alpha', 0);
    $middle = prioritySearchProduct($category, $needle.' Beta', 10);
    $high = prioritySearchProduct($category, $needle.' Zeta', 50);
    $highEarlierName = prioritySearchProduct($category, $needle.' Gamma', 50);
    $outside = prioritySearchProduct($other, $needle.' Outside', 999);
    $result = getJson(route('shop.api.products.index', ['category_id' => $category->id, 'query' => $needle, 'sort' => 'name-asc', 'suggest' => '0']))->assertOk();
    expect(array_column($result->json('data'), 'id'))->toBe([$highEarlierName->id, $high->id, $middle->id, $low->id]);
    getJson(route('shop.api.products.index', ['query' => $needle, 'sort' => 'name-asc', 'suggest' => '0']))
        ->assertOk()->assertJsonPath('data.0.id', $outside->id);
    $listing = getJson(route('shop.api.products.index', ['category_id' => $category->id, 'sort' => 'name-asc']))->assertOk();
    expect(array_column($listing->json('data'), 'id'))->toBe([$low->id, $middle->id, $highEarlierName->id, $high->id]);
});

it('applies search priority before pagination instead of reordering only the current page', function () {
    $needle = 'prioritypages'.bin2hex(random_bytes(5));
    $category = (new CategoryFaker)->factory()->create();
    $ids = [];
    foreach (range(1, 13) as $priority) {
        $ids[] = prioritySearchProduct($category, $needle.' '.$priority, $priority)->id;
    }
    foreach ([1 => array_slice(array_reverse($ids), 0, 12), 2 => [$ids[0]]] as $page => $expected) {
        $result = getJson(route('shop.api.products.index', ['category_id' => $category->id, 'query' => $needle, 'limit' => 12, 'page' => $page, 'suggest' => '0']))
            ->assertOk()->assertJsonPath('meta.total', 13);
        expect(array_column($result->json('data'), 'id'))->toBe($expected);
    }
});

it('includes product priority in Elasticsearch documents', function () {
    $product = (new ProductFaker)->getSimpleProductFactory()->create(['search_priority' => 83]);
    $channel = core()->getDefaultChannel();
    $indices = app(ElasticIndexer::class)->setProduct($product)->setChannel($channel)->setLocale($channel->locales->first())->getIndices();
    expect($indices['search_priority'])->toBe(83);
});

it('sorts Elasticsearch search results by priority before paginating and preserves normal listing sorting', function (bool $search) {
    ElasticSearch::shouldReceive('search')->once()->withArgs(function ($request) use ($search) {
        $sort = $request['body']['sort'];
        if ($search) {
            expect($sort[0])->toBe(['search_priority' => ['order' => 'desc', 'unmapped_type' => 'long', 'missing' => 0]])
                ->and($sort[1])->toBe(['name.keyword' => ['order' => 'asc']]);
        } else {
            expect($sort)->toBe(['name.keyword' => ['order' => 'asc']]);
        }
        expect($request['body']['from'])->toBe(12)->and($request['body']['size'])->toBe(12);

        return true;
    })->andReturn(['hits' => ['total' => ['value' => 0], 'hits' => []]]);
    app(ElasticSearchRepository::class)->search($search ? ['query' => 'large'] : [], ['sort' => 'name', 'order' => 'asc', 'from' => 12, 'limit' => 12]);
})->with([true, false]);
