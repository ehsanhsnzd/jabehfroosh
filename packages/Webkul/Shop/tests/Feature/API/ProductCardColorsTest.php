<?php

use Webkul\Attribute\Models\Attribute;
use Webkul\Attribute\Models\AttributeOption;
use Webkul\Faker\Helpers\Product as ProductFaker;
use Webkul\Product\Models\ProductAttributeValue;
use Webkul\Shop\Http\Resources\ProductCardResource;

function assignCardColor($product, string $code, ?string $swatch, string $type = 'select')
{
    $attribute = Attribute::firstOrCreate(['code' => $code], [
        'admin_name' => $code, 'type' => $type, 'value_per_channel' => false, 'value_per_locale' => false,
        'is_required' => false, 'is_unique' => false, 'is_user_defined' => true, 'is_visible_on_front' => true,
    ]);
    $option = AttributeOption::factory()->create(['attribute_id' => $attribute->id, 'swatch_value' => $swatch]);
    ProductAttributeValue::where('product_id', $product->id)->where('attribute_id', $attribute->id)->delete();
    ProductAttributeValue::create([
        'product_id' => $product->id, 'attribute_id' => $attribute->id,
        $attribute->column_name => $type === 'multiselect' ? (string) $option->id : $option->id,
    ]);
    $product->unsetRelation('attribute_values');

    return [$attribute, $option];
}

it('shows both manually selected color and color2 on a product card', function () {
    $product = (new ProductFaker)->getSimpleProductFactory()->create();
    assignCardColor($product, 'color', '#ff0000');
    assignCardColor($product, 'color2', '#0000ff');

    expect((new ProductCardResource($product))->resolve(request())['print_colors'])->toBe(['#ff0000', '#0000ff']);
});

it('discovers numbered color fields dynamically including color1 color3 and color10', function () {
    $product = (new ProductFaker)->getSimpleProductFactory()->create();
    assignCardColor($product, 'color1', '#111111');
    assignCardColor($product, 'color10', '#aaaaaa');
    assignCardColor($product, 'color3', '#333333');
    assignCardColor($product, 'color_count', '#999999');

    expect((new ProductCardResource($product))->resolve(request())['print_colors'])->toBe(['#111111', '#333333', '#aaaaaa']);
});

it('ignores empty swatches and avoids repeated color dots', function () {
    $product = (new ProductFaker)->getSimpleProductFactory()->create();
    assignCardColor($product, 'color', '#ff0000');
    assignCardColor($product, 'color2', '#ff0000');
    assignCardColor($product, 'color3', null);

    expect((new ProductCardResource($product))->resolve(request())['print_colors'])->toBe(['#ff0000']);
});

it('combines configurable parent colors with the colors of its variants', function () {
    $product = (new ProductFaker)->getConfigurableProductFactory()->create();
    assignCardColor($product, 'color2', '#0000ff');
    foreach ($product->variants as $variant) {
        assignCardColor($variant, 'color', '#ff0000');
    }

    expect((new ProductCardResource($product))->resolve(request())['print_colors'])->toEqualCanonicalizing(['#ff0000', '#0000ff']);
});

it('supports multiple options in a numbered multiselect color field', function () {
    $product = (new ProductFaker)->getSimpleProductFactory()->create();
    [$attribute, $first] = assignCardColor($product, 'color12', '#111111', 'multiselect');
    $second = AttributeOption::factory()->create(['attribute_id' => $attribute->id, 'swatch_value' => '#222222']);
    ProductAttributeValue::where('product_id', $product->id)->where('attribute_id', $attribute->id)
        ->update(['text_value' => $first->id.','.$second->id]);
    $product->unsetRelation('attribute_values');

    expect((new ProductCardResource($product))->resolve(request())['print_colors'])->toBe(['#111111', '#222222']);
});

it('shows only the populated color fields and permits products with no colors', function (array $values, array $expected) {
    $product = (new ProductFaker)->getSimpleProductFactory()->create();
    foreach ($values as $code => $swatch) {
        assignCardColor($product, $code, $swatch);
    }

    expect((new ProductCardResource($product))->resolve(request())['print_colors'])->toBe($expected);
})->with([
    [[], []],
    [['color2' => '#0000ff'], ['#0000ff']],
]);
