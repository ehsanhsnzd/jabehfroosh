<?php

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Webkul\Checkout\Models\Cart;
use Webkul\Checkout\Models\CartAddress;
use Webkul\Core\Models\CoreConfig;
use Webkul\Faker\Helpers\Product;
use Webkul\Sales\Repositories\OrderRepository;
use Webkul\Shop\Helpers\CartRegionAvailability;
use Webkul\Zarinpal\Http\Controllers\ZarinpalController;
use Webkul\Zarinpal\Models\Zarinpal;

beforeEach(function () {
    foreach (['active' => '1', 'sandbox' => '1', 'merchant_id' => '00000000-0000-0000-0000-000000000000'] as $key => $value) {
        CoreConfig::query()->updateOrCreate([
            'code' => 'sales.payment_methods.zarinpal.'.$key,
            'channel_code' => core()->getCurrentChannel()->code,
            'locale_code' => null,
        ], ['value' => $value]);
    }

    Http::preventStrayRequests();
    $this->mock(CartRegionAvailability::class)->shouldReceive('validateSavedAddress')->andReturnNull();
});

it('requests and verifies the same rial amount without changing the cart currency or total', function (string $currency, string $total, int $rial) {
    $cart = Cart::factory()->create(['base_currency_code' => $currency, 'base_grand_total' => $total]);
    cart()->setCart($cart);

    Http::fake([
        '*payment/request.json' => Http::response(['data' => ['code' => 100, 'authority' => 'AMOUNT-TEST']]),
        '*payment/verify.json' => Http::response(['data' => ['code' => 100, 'ref_id' => 'AMOUNT-REF']]),
    ]);

    $this->get(route('zarinpal.payment.redirect'))
        ->assertRedirect('https://sandbox.zarinpal.com/pg/StartPay/AMOUNT-TEST')
        ->assertSessionHas('zarinpal_payment_AMOUNT-TEST.amount', $rial);

    Http::assertSent(fn ($request) => str_ends_with($request->url(), '/payment/request.json')
        && $request['amount'] === $rial && $request['currency'] === 'IRR');

    $controller = app(ZarinpalController::class);
    $verification = (new ReflectionMethod($controller, 'verify'))->invoke($controller, 'AMOUNT-TEST');
    expect($verification['data']['code'])->toBe(100);

    Http::assertSent(fn ($request) => str_ends_with($request->url(), '/payment/verify.json')
        && $request['amount'] === $rial && $request['authority'] === 'AMOUNT-TEST');
    Http::assertSentCount(2);
    expect($cart->fresh()->base_currency_code)->toBe($currency)
        ->and((float) $cart->fresh()->base_grand_total)->toBe((float) $total);
})->with([
    'store toman code' => ['TMN', '100000', 1000000],
    'gateway toman code' => ['IRT', '100000', 1000000],
    'toman alias' => ['TOMAN', '100000', 1000000],
    'rial is not multiplied' => ['IRR', '100000', 100000],
    'convert before rounding' => ['TMN', '123456.7', 1234567],
]);

it('does not silently send an unsupported currency as rials', function () {
    $cart = Cart::factory()->create(['base_currency_code' => 'USD', 'base_grand_total' => 100000]);
    cart()->setCart($cart);
    Http::fake();

    $this->get(route('zarinpal.payment.redirect'))->assertRedirect(route('shop.checkout.onepage.index'));

    Http::assertNothingSent();
});

it('keeps order invoice and accounting amounts in the original currency after a rial payment', function () {
    Mail::fake();
    $product = (new Product(['attribute_value' => [
        'price' => ['float_value' => 100000],
        'special_price' => ['float_value' => null],
    ]]))->getVirtualProductFactory()->create();
    $cart = Cart::factory()->create(['base_currency_code' => 'TMN']);
    cart()->setCart($cart);
    cart()->addProduct($product, ['product_id' => $product->id, 'quantity' => 1]);
    $cart = cart()->getCart();
    CartAddress::factory()->create(['cart_id' => $cart->id, 'country' => 'IR']);
    cart()->setCart($cart->fresh());
    cart()->savePaymentMethod(['method' => 'zarinpal']);
    cart()->collectTotals();
    $cart = cart()->getCart();
    $total = (float) $cart->base_grand_total;
    $rial = (int) round($total * 10);

    Http::fake([
        '*payment/request.json' => Http::response(['data' => ['code' => 100, 'authority' => 'ACCOUNTING-TEST']]),
        '*payment/verify.json' => Http::response(['data' => ['code' => 100, 'ref_id' => 'ACCOUNTING-REF']]),
    ]);
    $this->get(route('zarinpal.payment.redirect'))->assertRedirect();
    $this->get(route('zarinpal.payment.callback', ['Authority' => 'ACCOUNTING-TEST', 'Status' => 'OK']))
        ->assertRedirect(route('shop.checkout.onepage.success'));

    $order = app(OrderRepository::class)->findOneByField('cart_id', $cart->id);
    expect($order)->not->toBeNull()
        ->and($order->base_currency_code)->toBe('TMN')
        ->and((float) $order->base_grand_total)->toBe($total)
        ->and((float) $order->invoices()->first()->base_grand_total)->toBe($total)
        ->and((int) Zarinpal::where('order_id', $order->id)->first()->amount)->toBe((int) round($total));
    Http::assertSent(fn ($request) => str_ends_with($request->url(), '/payment/verify.json') && $request['amount'] === $rial);
});
