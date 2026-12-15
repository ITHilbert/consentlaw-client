{{-- Schaltfläche "Cookie-Einstellungen": öffnet den Banner erneut (banner.js reagiert auf data-consentlaw-cookie-einstellungen, kein Inline-JavaScript). Ohne Token oder bei ausgeschaltetem Banner leer. --}}
@if (app(\ITHilbert\ConsentLaw\Support\BannerFreigabe::class)->aktiv())
@once
<style>:where(button[data-consentlaw-cookie-einstellungen]) { background: none; border: 0; padding: 0; font: inherit; color: inherit; cursor: pointer; }</style>
@endonce
<button type="button" data-consentlaw-cookie-einstellungen {{ $attributes->filter(fn ($wert, $name) => ! in_array(strtolower((string) $name), ['onclick', 'href', 'data-consentlaw-cookie-einstellungen'], true)) }}>{{ $slot->isEmpty() ? 'Cookie-Einstellungen' : $slot }}</button>
@endif
