<?php

it('renders the support page without the old contact form', function () {
    $this->get(route('shop.home.contact_us'))
        ->assertOk()
        ->assertDontSee('name="message"', false)
        ->assertSee('support-widget__options', false);
});

it('uses configured support destinations and hides empty or unsafe links', function () {
    $settings = (object) [
        'support_phone' => '+982112345678',
        'support_email' => 'support@example.com',
        'support_bale_url' => '',
        'support_rubika_url' => '',
        'support_telegram_url' => 'https://t.me/custom_support',
        'support_whatsapp_url' => 'javascript:alert(1)',
        'support_instagram_url' => '',
    ];

    $html = view()->file(base_path('packages/BagistoPlus/ShamimDigiMobile/resources/views/partials/support-options.blade.php'), [
        'theme' => (object) ['settings' => $settings],
    ])->render();

    expect($html)->toContain('tel:+982112345678', 'mailto:support@example.com', 'https://t.me/custom_support')
        ->not->toContain('javascript:', 'ble.ir', 'rubika.ir', '09991240501');
});
