@extends('layouts.patient.layout')

@php
    $pageTitle = $type === 'faq' ? __('Frequently Asked Questions') : $customPage->title;
    $seo = isset($seoName) ? seoSetting()->where('page_name', $seoName)->first() : null;
    $description = $customPage->description ?? '';
    $body = $type === 'faq'
        ? \App\Support\InformationPageContent::faq($description)
        : \App\Support\InformationPageContent::document($description, $pageTitle);
@endphp

@section('title')
    <title>{{ $seo?->seo_title ?: $pageTitle.' | '.($setting?->app_name ?? 'MedFind Solutions') }}</title>
@endsection

@section('meta')
    <meta name="description" content="{{ $seo?->seo_description ?: $pageTitle }}">
@endsection

@section('patient-content')
    <x-patient.information-page :heading="$pageTitle" :type="$type">
        {!! $body !!}
    </x-patient.information-page>
@endsection
