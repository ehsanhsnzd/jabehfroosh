<?php

namespace App\Http\Controllers;

use Illuminate\View\View;
use Webkul\Category\Repositories\CategoryRepository;

class CategoryDirectoryController extends Controller
{
    public function __invoke(CategoryRepository $categories): View
    {
        $tree = $categories->getVisibleCategoryTree(core()->getCurrentChannel()->root_category_id);

        // Walking from the channel root also excludes descendants of disabled parents.
        $artwork = [
            'پیتزا' => 'pizza', 'برگر' => 'burger', 'ساندویچ' => 'sandwich',
            'سوخاری' => 'fried', 'سیب' => 'fries', 'کاغذ' => 'sandwich-paper',
            'لیوان' => 'cup', 'سطل' => 'bucket', 'قاشق' => 'cutlery',
            'سفره' => 'tablecloth', 'ساشه' => 'sachet', 'آجیل' => 'nuts',
            'بستنی' => 'icecream', 'پاکت' => 'takeaway', 'ظرف' => 'disposable',
        ];
        $serialize = function ($category) use (&$serialize, $artwork): array {
            $image = $category->logo_url ?? $category->banner_url;

            if (! $image) {
                $illustration = 'food';

                foreach ($artwork as $keyword => $file) {
                    if (str_contains($category->name ?? '', $keyword)) {
                        $illustration = $file;
                        break;
                    }
                }

                $image = asset('themes/shop/shamim-pack/images/catalog-'.$illustration.'.webp');
            }

            return [
                'id' => $category->id,
                'name' => $category->name,
                'url' => $category->url,
                'image' => $image,
                'description' => trim(html_entity_decode(strip_tags($category->description ?? ''))),
                'children' => $category->children->map($serialize)->values()->all(),
            ];
        };

        $directory = $tree->map($serialize)->values()->all();

        return view('shop::categories.directory', compact('directory'));
    }
}
