@extends('layouts.patient.layout')
@section('title')
    <title>{{ seoSetting()->where('page_name', 'About')->first()->seo_title ?? 'About | Medfind' }}</title>
@endsection
@section('meta')
    <meta name="description"
        content="{{ seoSetting()->where('page_name', 'About')->first()->seo_description ?? 'About | Medfind' }}">
@endsection
@section('patient-content')
    @php
        $aboutContent = \App\Support\AboutPageContent::render($about?->about_description);
        $showMission = $about?->mission_status && !\App\Support\AboutPageContent::hasHeading($aboutContent, 'Our Mission');
        $showVision = $about?->vision_status && !\App\Support\AboutPageContent::hasHeading($aboutContent, 'Our Vision');
    @endphp
    <x-patient.information-page :heading="__('About Us')" type="about-us">
        @if ($about?->status)
            @if ($about->about_image || $about->background_image)
                <figure>
                    <img src="{{ url($about->about_image ?: $about->background_image) }}" alt="" loading="lazy">
                </figure>
            @endif
            {!! $aboutContent !!}
        @endif
        @if ($showMission)
            @if ($about->mission_image)
                <figure><img src="{{ url($about->mission_image) }}" alt="" loading="lazy"></figure>
            @endif
            {!! $about->mission_description !!}
        @endif
        @if ($showVision)
            @if ($about->vision_image)
                <figure><img src="{{ url($about->vision_image) }}" alt="" loading="lazy"></figure>
            @endif
            {!! $about->vision_description !!}
        @endif
    </x-patient.information-page>

    <!--Counter Start-->
    <div class="counter-page pt_40 pb_70"
        style="background-image: url({{ asset('uploads/website-images/overview-banner.webp') }})">
        <div class="container">
            <div class="row">
                @foreach ($overviews as $overview)
                    <div class="col-lg-3 col-6 mt_30 wow fadeInDown" data-wow-delay="0.2s">
                        <div class="counter-item">
                            <div class="counter-icon">
                                <img src="{{ !empty($overview?->icon) ? url($overview?->icon) : '' }}" loading="lazy">
                            </div>
                            <span class="counter counter_up">{{ $overview?->qty }}</span>
                            <p class="title">{{ $overview?->title }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
    <!--Counter End-->
   
@endsection
