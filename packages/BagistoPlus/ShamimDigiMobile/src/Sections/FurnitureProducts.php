<?php

namespace BagistoPlus\ShamimDigiMobile\Sections;

use BagistoPlus\Visual\Sections\BladeSection;
use BagistoPlus\Visual\Settings\Category;
use BagistoPlus\Visual\Settings\Number;
use BagistoPlus\Visual\Settings\Select;
use BagistoPlus\Visual\Settings\Text;

class FurnitureProducts extends BladeSection
{
    protected static string $view = 'shop::sections.furniture-products';

    protected static string $wrapper = 'section.products.reveal';

    protected static string $name = 'محصولات منتخب جعبه فروش';

    protected static string $description = 'کاروسل محصولات واقعی فروشگاه';

    public static function settings(): array
    {
        return [
            Text::make('eyebrow', 'برچسب')->default('انتخاب حرفه‌ای‌ها'),
            Text::make('heading', 'عنوان')->default('پرفروش‌ترین بسته‌بندی‌ها'),
            Category::make('category', 'دسته‌بندی محصولات'),
            Select::make('collection', 'فهرست محصولات')->options([
                'all' => 'همهٔ محصولات',
                'discounted' => 'پرتخفیف‌ها',
                'most_viewed' => 'پربازدیدها',
                'best_selling' => 'پرفروش‌ها',
            ])->default('all'),
            Number::make('limit', 'تعداد محصولات')->default(10)->min(1)->max(50),
        ];
    }

    public function getFilters(): array
    {
        return array_filter([
            'category_id' => $this->section->settings->category?->id,
            'collection' => $this->section->settings->collection ?: 'all',
            'limit' => max(1, min(50, (int) ($this->section->settings->limit ?? 10))),
        ]);
    }
}
