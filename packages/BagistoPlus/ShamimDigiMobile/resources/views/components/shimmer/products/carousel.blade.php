<div class="container py-10 max-lg:px-8 max-md:py-6 max-sm:!px-4 max-sm:py-4">
    <div class="flex items-center justify-between">
        <h3 class="shimmer h-8 w-[200px] max-sm:h-7"></h3>

        <div class="flex items-center justify-between gap-8 max-lg:hidden">
            <span class="shimmer inline-block h-6 w-6" role="presentation"></span>

            <span class="shimmer inline-block h-6 w-6 max-sm:hidden" role="presentation"></span>
        </div>

        <div class="shimmer h-7 w-24 max-sm:h-5 max-sm:w-[68px] lg:hidden"></div>
    </div>

    <div class="sh-product-rail sh-product-rail--loading scrollbar-hide mt-10 flex gap-8 overflow-auto pb-2.5 max-md:mt-5 max-sm:gap-4">
        <x-shop::shimmer.products.cards.grid class="min-w-[291px] max-md:h-fit max-md:min-w-56 max-sm:min-w-[192px]" :count="4" />
    </div>

</div>
