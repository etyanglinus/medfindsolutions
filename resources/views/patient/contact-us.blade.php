@extends('layouts.patient.layout')

@php
    $seo = seoSetting()->where('page_name', 'Contact')->first();
    $contactTitle = $contactInfo?->header ?: __('Contact Us');
    $email = trim($contactInfo?->email ?? '') ?: 'info@medfindsolutions.co.ke';
    $phones = preg_split('/\R+/', trim($contactInfo?->phone ?: '+254 117 295 891'), -1, PREG_SPLIT_NO_EMPTY);
    $address = trim($contactInfo?->address ?? '') ?: __('Nairobi, Kenya');
    $captchaEnabled = ($setting?->recaptcha_status ?? '') === 'active';
@endphp

@section('title')
    <title>{{ $seo?->seo_title ?: __('Contact Us | MedFind Solutions') }}</title>
@endsection

@section('meta')
    <meta name="description" content="{{ $seo?->seo_description ?: __('Contact MedFind Solutions about listings, subscriptions, partnerships, or using the healthcare directory.') }}">
@endsection

@section('patient-content')
    <div class="mf-contact">
        <header class="mf-contact__hero">
            <div class="container mf-contact__hero-grid">
                <div>
                    <nav class="mf-contact__breadcrumb" aria-label="{{ __('Breadcrumb') }}">
                        <a href="{{ route('home') }}">{{ __('Home') }}</a>
                        <span aria-hidden="true">/</span>
                        <span aria-current="page">{{ $contactTitle }}</span>
                    </nav>
                    <h1>{{ $contactTitle }}</h1>
                    <p>{{ __('Ask us about provider listings, subscriptions, partnerships, or using the MedFind directory.') }}</p>
                </div>
                <img class="mf-contact__hero-photo"
                    src="{{ asset('uploads/website-images/medfind-contact-team.webp') }}"
                    alt="{{ __('A smiling healthcare support representative wearing a headset') }}"
                    width="1280" height="720" fetchpriority="high">
            </div>
        </header>

        <div class="container mf-contact__layout">
            <section class="mf-contact__card mf-contact__form" aria-labelledby="contact-message-heading">
                <h2 id="contact-message-heading">{{ __('Send us a message') }}</h2>
                <p class="mf-contact__intro">{{ __('Fields marked with an asterisk are required.') }}</p>

                @if (session('message'))
                    <div class="alert {{ session('alert-type') === 'success' ? 'alert-success' : 'alert-danger' }}" role="status">
                        {{ session('message') }}
                    </div>
                @endif

                <form action="{{ route('send-contact-message') }}" method="POST">
                    @csrf
                    <div class="mf-contact__fields">
                        @foreach ([
                            'name' => [__('Full name'), 'text', 'name', true],
                            'email' => [__('Email address'), 'email', 'email', true],
                            'phone' => [__('Phone number'), 'tel', 'tel', false],
                            'subject' => [__('Subject'), 'text', 'off', true],
                        ] as $name => [$label, $type, $autocomplete, $required])
                            <div>
                                <label for="contact-{{ $name }}">{{ $label }} @if ($required)<span aria-hidden="true">*</span>@endif</label>
                                <input class="form-control @error($name) is-invalid @enderror"
                                    id="contact-{{ $name }}" name="{{ $name }}" type="{{ $type }}"
                                    value="{{ old($name) }}" autocomplete="{{ $autocomplete }}"
                                    @required($required)
                                    @error($name) aria-invalid="true" aria-describedby="contact-{{ $name }}-error" @enderror>
                                @error($name)
                                    <div class="invalid-feedback" id="contact-{{ $name }}-error">{{ $message }}</div>
                                @enderror
                            </div>
                        @endforeach

                        <div class="mf-contact__wide">
                            <label for="contact-message">{{ __('Message') }} <span aria-hidden="true">*</span></label>
                            <textarea class="form-control @error('message') is-invalid @enderror"
                                id="contact-message" name="message" rows="6" required
                                @error('message') aria-invalid="true" aria-describedby="contact-message-error" @enderror>{{ old('message') }}</textarea>
                            @error('message')
                                <div class="invalid-feedback" id="contact-message-error">{{ $message }}</div>
                            @enderror
                        </div>

                        @if ($captchaEnabled)
                            <div class="mf-contact__wide">
                                <div class="g-recaptcha" data-sitekey="{{ $setting->recaptcha_site_key }}"></div>
                                @error('g-recaptcha-response')
                                    <div class="text-danger mt-2" role="alert">{{ $message }}</div>
                                @enderror
                            </div>
                        @endif
                    </div>

                    <button type="submit" class="mf-contact__submit">
                        {{ __('Send message') }} <i class="fas fa-arrow-right" aria-hidden="true"></i>
                    </button>
                </form>
            </section>

            <aside class="mf-contact__card mf-contact__details" aria-labelledby="contact-details-heading">
                <h2 id="contact-details-heading">{{ __('Get in touch') }}</h2>
                <dl>
                    <div>
                        <dt><i class="far fa-envelope" aria-hidden="true"></i> {{ __('Email') }}</dt>
                        <dd><a href="mailto:{{ $email }}">{{ $email }}</a></dd>
                    </div>
                    <div>
                        <dt><i class="fas fa-phone-alt" aria-hidden="true"></i> {{ __('Phone') }}</dt>
                        @foreach ($phones as $phone)
                            <dd><a href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}">{{ $phone }}</a></dd>
                        @endforeach
                    </div>
                    <div>
                        <dt><i class="fas fa-map-marker-alt" aria-hidden="true"></i> {{ __('Location') }}</dt>
                        <dd>{!! nl2br(e($address)) !!}</dd>
                    </div>
                </dl>

                <a class="mf-contact__faq" href="{{ route('website.faq') }}">
                    {{ __('Read frequently asked questions') }} <i class="fas fa-arrow-right" aria-hidden="true"></i>
                </a>
            </aside>
        </div>
    </div>
@endsection

@push('css')
<style>
    .mf-contact { background: #edf5f5; color: #143540; padding-bottom: clamp(3rem, 7vw, 6.5rem); }
    .mf-contact__hero {
        background: linear-gradient(115deg, #082c36, #0b484f);
        color: #fff;
        padding: clamp(2.5rem, 6vw, 5.5rem) 0 clamp(5rem, 8vw, 7.5rem);
    }
    .mf-contact__hero-grid { display: grid; grid-template-columns: minmax(0, .9fr) minmax(0, 1.1fr); align-items: center; gap: clamp(1.5rem, 5vw, 4.5rem); }
    .mf-contact__hero-photo {
        width: 100%;
        height: auto;
        display: block;
        border-radius: 1rem;
        box-shadow: 0 1rem 2.5rem rgba(4,25,31,.28);
    }
    .mf-contact__breadcrumb { display: flex; flex-wrap: wrap; gap: .55rem; color: #e1f6f2; font-size: .9rem; }
    .mf-contact__breadcrumb a { color: inherit; text-decoration: underline; text-underline-offset: .2em; }
    .mf-contact__hero h1 { color: #fff; font-size: clamp(2.5rem, 6vw, 4.8rem); line-height: 1.07; margin: .85rem 0; max-width: 14ch; }
    .mf-contact__hero p { color: #eef8f7; font-size: clamp(1rem, 2vw, 1.15rem); line-height: 1.55; margin: 0; max-width: 38ch; }
    .mf-contact__layout { display: grid; grid-template-columns: minmax(0, 1.8fr) minmax(16rem, 1fr); gap: 1.4rem; align-items: start; margin-top: -3rem; position: relative; }
    .mf-contact__card { border: 1px solid #d3e4e4; border-radius: 1rem; padding: clamp(1.35rem, 4vw, 2.65rem); }
    .mf-contact__form { background: #fff; box-shadow: 0 .85rem 2.5rem rgba(11,57,61,.07); }
    .mf-contact__card h2 { color: inherit; font-size: clamp(1.4rem, 3vw, 1.85rem); margin-bottom: .55rem; }
    .mf-contact__intro { color: #52696e; margin-bottom: 1.4rem; }
    .mf-contact__fields { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; }
    .mf-contact__wide { grid-column: 1 / -1; }
    .mf-contact__fields label { display: block; font-weight: 650; margin-bottom: .35rem; }
    .mf-contact__fields label span { color: #ad2637; }
    .mf-contact__fields .form-control { color: #143540; min-height: 3rem; padding: .65rem .85rem; border-radius: .5rem; border-color: #a9c2c5; }
    .mf-contact__fields .form-control.is-invalid { border-color: #b52c3d; }
    .mf-contact__fields textarea.form-control { min-height: 8rem; resize: vertical; }
    .mf-contact__fields .form-control:focus { border-color: #167c75; box-shadow: 0 0 0 .2rem rgba(22,124,117,.18); }
    .mf-contact__submit { display: inline-flex; align-items: center; gap: .8rem; margin-top: 1.4rem; padding: .8rem 1.2rem; border: 0; border-radius: .55rem; background: #08615c; color: #fff; font-weight: 700; }
    .mf-contact__submit:hover { background: #054844; }
    .mf-contact__submit:focus-visible, .mf-contact a:focus-visible { outline: 3px solid #17938a; outline-offset: 3px; }
    .mf-contact__details { background: #0b3942; border-color: #0b3942; color: #fff; }
    .mf-contact__details dl { margin: .9rem 0 1.25rem; }
    .mf-contact__details dl div { padding: .8rem 0; border-bottom: 1px solid rgba(232,252,249,.2); }
    .mf-contact__details dt { font-size: .87rem; color: #a3eade; }
    .mf-contact__details dt i { width: 1.25rem; }
    .mf-contact__details dd { margin: .22rem 0 0 1.25rem; overflow-wrap: anywhere; }
    .mf-contact__details a { color: #fff; text-decoration: underline; text-underline-offset: .2em; }
    .mf-contact__faq { display: inline-flex; align-items: baseline; gap: .5rem; font-weight: 650; }
    @media (max-width: 767.98px) {
        .mf-contact__layout { grid-template-columns: minmax(0, 1fr); gap: 1rem; }
        .mf-contact__hero-grid { grid-template-columns: minmax(0, 1fr); }
    }
    @media (max-width: 479.98px) {
        .mf-contact__fields { grid-template-columns: minmax(0, 1fr); }
        .mf-contact__submit { justify-content: center; width: 100%; }
    }
    @media (prefers-reduced-motion: no-preference) {
        .mf-contact__hero .container, .mf-contact__card { animation: mf-contact-in .45s ease-out both; }
        .mf-contact__submit i { transition: transform .2s ease; }
        .mf-contact__submit:hover i { transform: translateX(.2rem); }
    }
    @keyframes mf-contact-in {
        from { opacity: .65; transform: translateY(.4rem); }
        to { opacity: 1; transform: translateY(0); }
    }
</style>
@endpush

@if ($captchaEnabled)
    @push('js')
        <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    @endpush
@endif
