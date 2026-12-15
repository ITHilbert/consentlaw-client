{{-- Kurzform für <x-consentlaw::document type="widerrufsbelehrung" /> --}}
@props(['locale' => null, 'showStaleNotice' => false])

<x-consentlaw::document type="widerrufsbelehrung" :locale="$locale" :show-stale-notice="$showStaleNotice" {{ $attributes }}>
    {{ $slot ?? '' }}
</x-consentlaw::document>
