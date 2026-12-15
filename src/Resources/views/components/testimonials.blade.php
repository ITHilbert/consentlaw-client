{{--
    Listet die Kundenstimmen der Domain mit dem Hinweis zur Echtheit (§ 5b Abs. 3 UWG).

    Nutzung:
        <x-consentlaw::testimonials />
        <x-consentlaw::testimonials>Noch keine Kundenstimmen.</x-consentlaw::testimonials>

    Stimmen erscheinen nur zusammen mit dem Hinweis aus consentLaw (echtheit_hinweis).
    Fehlt er, bleibt die Komponente leer bzw. zeigt den Slot und warnt im Log.
    Bewusst ohne Schema.org-Markup (kein AggregateRating) und ohne Echtheits-Etikett.
--}}
@props([
    'locale' => null,
    'class' => 'consentlaw-testimonials',
])

@include('consentlaw::components.partials.neu-laden', ['typ' => 'testimonials', 'locale' => $locale])

@php
    $inhalt = app(\ITHilbert\ConsentLaw\Support\KomponentenInhalt::class)->testimonials($locale);
    $stimmen = $inhalt['stimmen'];
    $hinweis = $inhalt['hinweis'];
@endphp

@if($stimmen->isNotEmpty() && $hinweis !== null)
    <div {{ $attributes->merge(['class' => $class]) }}>
        @foreach($stimmen as $stimme)
            <figure class="consentlaw-testimonial">
                @if($stimme->sterne !== null)
                    <span class="consentlaw-testimonial__sterne" role="img" aria-label="{{ __(':anzahl von 5 Sternen', ['anzahl' => $stimme->sterne]) }}"><span aria-hidden="true">{{ str_repeat('★', $stimme->sterne).str_repeat('☆', 5 - $stimme->sterne) }}</span></span>
                @endif

                <blockquote class="consentlaw-testimonial__text">{!! nl2br(e($stimme->text)) !!}</blockquote>

                <figcaption class="consentlaw-testimonial__autor">
                    <span class="consentlaw-testimonial__name">{{ $stimme->name }}</span>@if($stimme->firma !== null), <span class="consentlaw-testimonial__firma">{{ $stimme->firma }}</span>@endif
                    @if($stimme->datum !== null)
                        <time class="consentlaw-testimonial__datum" datetime="{{ $stimme->datum->format('Y-m-d') }}">{{ $stimme->datum->format('d.m.Y') }}</time>
                    @endif
                </figcaption>
            </figure>
        @endforeach

        <p class="consentlaw-testimonials__hinweis">{{ $hinweis }}</p>
    </div>
@elseif(trim((string) $slot) !== '')
    {{ $slot }}
@endif
