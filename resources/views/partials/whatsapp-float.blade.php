@php
    // Kenyan numbers: 0712 345 678 or +254 712 345 678 -> 254712345678 (the form wa.me needs).
    $waDigits = preg_replace('/\D+/', '', (string) ($settings->whatsapp_number ?? ''));
    if (strlen($waDigits) === 10 && str_starts_with($waDigits, '0')) {
        $waDigits = '254'.substr($waDigits, 1);
    } elseif (strlen($waDigits) === 9 && in_array($waDigits[0], ['7', '1'], true)) {
        $waDigits = '254'.$waDigits;
    }
    $waText = app()->getLocale() === 'sw'
        ? 'Habari, ningependa kuwasiliana na kampeni.'
        : 'Hello, I would like to get in touch with the campaign.';
    $waLabel = app()->getLocale() === 'sw' ? 'Wasiliana nasi kwa WhatsApp' : 'Chat with us on WhatsApp';
@endphp
@if (strlen($waDigits) >= 9)
    <a href="https://wa.me/{{ $waDigits }}?text={{ rawurlencode($waText) }}"
       target="_blank" rel="noopener" aria-label="{{ $waLabel }}" title="{{ $waLabel }}"
       style="position:fixed;right:1rem;bottom:1rem;z-index:70;display:flex;align-items:center;justify-content:center;width:3.5rem;height:3.5rem;border-radius:9999px;background:#25D366;box-shadow:0 6px 16px rgba(0,0,0,.3);">
        <svg viewBox="0 0 32 32" aria-hidden="true" style="width:1.9rem;height:1.9rem;fill:#fff;">
            <path d="M16.003 3C9.38 3 4 8.378 4 15c0 2.35.68 4.54 1.85 6.4L4 29l7.77-1.82A11.93 11.93 0 0 0 16 27c6.62 0 12-5.378 12-12S22.62 3 16.003 3zm0 21.8c-1.9 0-3.67-.55-5.17-1.5l-.37-.22-4.6 1.08 1.1-4.48-.24-.38A9.72 9.72 0 0 1 6.2 15c0-5.4 4.4-9.8 9.8-9.8s9.8 4.4 9.8 9.8-4.4 9.8-9.8 9.8zm5.4-7.34c-.3-.15-1.75-.86-2.02-.96-.27-.1-.47-.15-.67.15-.2.3-.77.96-.94 1.16-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.14-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.48 0 1.46 1.07 2.88 1.22 3.08.15.2 2.1 3.2 5.08 4.49.71.31 1.26.49 1.7.63.71.23 1.36.2 1.87.12.57-.08 1.75-.72 2-1.41.25-.69.25-1.29.17-1.41-.07-.12-.27-.2-.57-.35z"/>
        </svg>
    </a>
@endif
