@extends('layouts.patient.layout')

@section('title')
    <title>{{ seoSetting()->where('page_name', 'FaQ')->first()?->seo_title ?? 'Frequently Asked Questions | MedFind' }}</title>
@endsection

@section('meta')
    <meta name="description" content="{{ seoSetting()->where('page_name', 'FaQ')->first()?->seo_description ?? __('Frequently Asked Questions') }}">
@endsection

@section('patient-content')
    <x-patient.information-page :heading="__('Frequently Asked Questions')" type="faq">
        @foreach ($faqCategories as $category)
            @if ($category->faq_list->isNotEmpty())
                <h2>{{ $category->title }}</h2>
                @foreach ($category->faq_list as $faq)
                    <details>
                        <summary>{{ $faq->question }}</summary>
                        <div class="mf-information__answer">{!! $faq->answer !!}</div>
                    </details>
                @endforeach
            @endif
        @endforeach
    </x-patient.information-page>
@endsection
