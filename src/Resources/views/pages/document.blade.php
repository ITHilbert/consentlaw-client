{{-- Fertige Seite für ein Rechtsdokument (nur bei consentlaw.routes.enabled). --}}
@php
    $titles = [
        'impressum' => __('Impressum'),
        'datenschutz' => __('Datenschutzerklärung'),
        'agb' => __('Allgemeine Geschäftsbedingungen'),
        'cookie-richtlinie' => __('Cookie-Richtlinie'),
        'avv' => __('Auftragsverarbeitungsvertrag'),
        'widerrufsbelehrung' => __('Widerrufsbelehrung'),
    ];
    $pageTitle = $titles[$document->type] ?? ucfirst($document->type);
@endphp

@extends($layout ?? 'consentlaw::layouts.minimal')

@section('title', $pageTitle)

@section('content')
    <article class="consentlaw-page">
        {!! \ITHilbert\ConsentLaw\Support\MailSchutzFilter::anwenden($document->contentHtml()) !!}
    </article>
@endsection
