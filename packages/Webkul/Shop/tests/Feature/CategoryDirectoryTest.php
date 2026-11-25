<?php

use App\Http\Controllers\CategoryDirectoryController;
use Webkul\Category\Repositories\CategoryRepository;
use Webkul\Faker\Helpers\Category as CategoryFaker;

it('builds the category directory from the current channel tree and preserves nested links', function () {
    $factory = (new CategoryFaker)->factory()->afterCreating(function ($category) {
        $category->translations()->update(['locale' => core()->getCurrentLocale()->code]);
    });
    $root = $factory->create(['parent_id' => null]);
    $parent = $factory->create(['parent_id' => $root->id, 'position' => 2]);
    $child = $factory->create(['parent_id' => $parent->id]);
    $grandchild = $factory->create(['parent_id' => $child->id]);
    $first = $factory->create(['parent_id' => $root->id, 'position' => 1]);
    $factory->create(['parent_id' => $root->id, 'status' => 0]);
    $factory->create(['parent_id' => null]);
    core()->getCurrentChannel()->root_category_id = $root->id;

    $directory = app(CategoryDirectoryController::class)(app(CategoryRepository::class))->getData()['directory'];

    expect(array_column($directory, 'id'))->toBe([$first->id, $parent->id])
        ->and($directory[1]['children'][0]['id'])->toBe($child->id)
        ->and($directory[1]['children'][0]['children'][0]['url'])->toBe($grandchild->fresh()->url)
        ->and($directory[1]['name'])->toBe($parent->fresh()->name)
        ->and($directory[1]['image'])->toContain('catalog-food.webp');
});

it('does not promote children of hidden categories into the public directory', function () {
    $factory = (new CategoryFaker)->factory();
    $root = $factory->create(['parent_id' => null]);
    $hidden = $factory->create(['parent_id' => $root->id, 'status' => 0]);
    $factory->create(['parent_id' => $hidden->id, 'status' => 1]);
    core()->getCurrentChannel()->root_category_id = $root->id;

    $directory = app(CategoryDirectoryController::class)(app(CategoryRepository::class))->getData()['directory'];

    expect($directory)->toBe([]);
});

it('renders the category directory with the theme and points the bottom navigation to it', function () {
    core()->getCurrentChannel()->update(['theme' => 'shamim-digi-mobile']);

    $this->get(route('shop.categories.directory'))->assertOk()
        ->assertSee('v-category-directory-template', false)
        ->assertSee('جستجو در دسته‌بندی‌ها')
        ->assertSee('href="'.route('shop.categories.directory').'"', false);
});
