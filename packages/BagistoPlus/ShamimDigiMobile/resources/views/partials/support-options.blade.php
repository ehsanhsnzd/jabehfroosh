@php
    $phone = trim((string) $theme->settings->support_phone);
    $phoneTarget = preg_replace('/[^0-9+]/', '', $phone);
    $email = trim((string) $theme->settings->support_email);
    $channels = [
        'bale' => 'بله',
        'rubika' => 'روبیکا',
        'telegram' => 'تلگرام',
        'whatsapp' => 'واتساپ',
        'instagram' => 'اینستاگرام',
    ];
@endphp

<div class="support-widget__options">
    @if ($phoneTarget !== '')
        <a class="support-option support-option--phone" href="tel:{{ $phoneTarget }}">
            <span class="support-option__icon" aria-hidden="true">☎</span>
            <span style="min-width: 0; overflow-wrap: anywhere"><strong>تماس تلفنی</strong><small dir="ltr">{{ $phone }}</small></span>
            <b aria-hidden="true">←</b>
        </a>
    @endif

    @if (filter_var($email, FILTER_VALIDATE_EMAIL))
        <a class="support-option support-option--phone" href="mailto:{{ $email }}">
            <span class="support-option__icon" aria-hidden="true">@</span>
            <span style="min-width: 0; overflow-wrap: anywhere"><strong>ایمیل</strong><small dir="ltr">{{ $email }}</small></span>
            <b aria-hidden="true">←</b>
        </a>
    @endif

    @foreach ($channels as $channel => $label)
        @php ($contactUrl = trim((string) $theme->settings->{'support_'.$channel.'_url'}))
        @if (preg_match('~^https?://~i', $contactUrl))
            <a class="support-option support-option--{{ in_array($channel, ['bale', 'rubika']) ? $channel : 'bale' }}" href="{{ $contactUrl }}" target="_blank" rel="noopener noreferrer">
                <span class="support-option__icon" aria-hidden="true">↗</span>
                <span style="min-width: 0; overflow-wrap: anywhere"><strong>{{ $label }}</strong><small dir="ltr">{{ $contactUrl }}</small></span>
                <b aria-hidden="true">←</b>
            </a>
        @endif
    @endforeach
</div>
