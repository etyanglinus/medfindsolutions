@extends('layouts.patient.layout')
@section('title')<title>{{ __('Healthcare Schools & Courses') }} – {{ $setting->app_name }}</title>@endsection
@section('meta')<meta name="description" content="{{ __('Find published Kenyan healthcare training institutions and admin-approved courses. Browse nursing, clinical medicine, pharmacy and more.') }}">@endsection

@section('patient-content')
<div class="mf-public-page">

    {{-- ── Hero ── --}}
    <header class="mf-page-hero">
        <div class="container text-center">
            <span class="mf-page-hero__eyebrow">{{ __('Kenya Healthcare Education Directory') }}</span>
            <h1>{{ __('Healthcare Courses') }}</h1>
            <p class="mx-auto">{{ __('Find healthcare training institutions and courses in Kenya. Compare intakes, fees, clinical training and accreditation, then contact admissions directly.') }}</p>

            @include('patient.partials.course-search', ['variant' => 'hero'])
        </div>
    </header>

    <div class="container py-5">

        {{-- ── Browse every course in the MedFind list ── --}}
        <section class="mb-5 mf-course-browse" aria-labelledby="browse-courses-title">
            <div class="d-flex justify-content-between align-items-end flex-wrap gap-2 mb-3">
                <div>
                    <h2 id="browse-courses-title" class="mf-section-title"><i class="fas fa-book-open me-2"></i>{{ __('Browse by course') }}</h2>
                    <p class="text-muted small mb-0">{{ __('Choose a course to see the institutions that offer it.') }}</p>
                </div>
                @if($course !== '' || $location !== '' || $term !== '')
                    <a class="small text-decoration-none" href="{{ route('website.healthcare-courses') }}"><i class="fas fa-times me-1"></i>{{ __('Clear filters') }}</a>
                @endif
            </div>
            <div class="mf-course-grid" id="mf-course-grid">
                @foreach($courseCatalog as $index => $item)
                    <a href="{{ route('website.healthcare-courses', array_filter(['course' => $item['name'], 'location' => $location])) }}"
                       class="mf-course-chip {{ $course === $item['name'] ? 'is-active' : '' }} {{ $index >= 18 && $course !== $item['name'] ? 'is-extra' : '' }}"
                       @if($course === $item['name']) aria-current="true" @endif>
                        <span>{{ __($item['name']) }}</span>
                        @if($item['count'] > 0)<small>{{ $item['count'] }}</small>@endif
                    </a>
                @endforeach
                @foreach($otherCourses as $name)
                    <a href="{{ route('website.healthcare-courses', ['course' => $name]) }}" class="mf-course-chip is-extra {{ $course === $name ? 'is-active' : '' }}"><span>{{ $name }}</span></a>
                @endforeach
            </div>
            <button type="button" class="btn btn-link px-0 mt-2 mf-course-toggle" aria-controls="mf-course-grid" aria-expanded="false"
                    data-more="{{ __('Show all :count courses', ['count' => $courseCatalog->count() + $otherCourses->count()]) }}" data-less="{{ __('Show fewer courses') }}">
                {{ __('Show all :count courses', ['count' => $courseCatalog->count() + $otherCourses->count()]) }} <i class="fas fa-chevron-down ms-1"></i>
            </button>
        </section>

        {{-- ── Institutions ── --}}
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <div>
                <h2 style="font-weight:800;color:var(--mf-ink);font-size:1.3rem;margin:0">
                    @if($course !== '')
                        {{ __('Institutions offering :course', ['course' => __($course)]) }}
                    @else
                        {{ __('Healthcare training institutions') }}
                    @endif
                    @if($institutions->total() > 0)
                        <span style="font-size:.85rem;font-weight:500;color:var(--mf-muted);margin-left:.5rem">
                            ({{ $institutions->total() }})
                        </span>
                    @endif
                </h2>
                <p class="text-muted small mb-0">{{ __('Every institution is reviewed by MedFind before it appears here.') }}@if($location !== '') · <i class="fas fa-map-marker-alt"></i> {{ $location }}@endif</p>
            </div>
            <a href="{{ route('website.partner.register', ['type' => 'school']) }}"
               class="btn btn-primary rounded-pill px-4" style="font-weight:600">
                <i class="fas fa-plus me-2"></i>{{ __('List your institution') }}
            </a>
        </div>

        <div class="row g-4">
            @forelse($institutions as $institution)
                <div class="col-lg-6">
                    <article class="mf-school-card h-100 position-relative">
                        @include('patient.partials.featured-badge', ['item' => $institution])
                        {{-- blue top accent bar --}}
                        <div class="mf-school-card__accent"></div>

                        <div class="mf-school-card__body">
                            {{-- Header row --}}
                            <div class="d-flex gap-3 align-items-start">
                                <div class="mf-school-card__logo flex-shrink-0">
                                    @if($institution->logo)
                                        <img src="{{ asset(str_starts_with($institution->logo, 'partner-logos/') ? 'uploads/store/'.$institution->logo : $institution->logo) }}"
                                             alt="{{ $institution->name }}">
                                    @else
                                        <i class="fas fa-graduation-cap"></i>
                                    @endif
                                </div>
                                <div class="flex-grow-1 min-width-0">
                                    <h3 class="mf-school-card__name">
                                        <a href="{{ route('website.healthcare-institution', ['slug' => $institution->slug]) }}">
                                            {{ $institution->name }}
                                        </a>
                                    </h3>
                                    <p class="mf-school-card__meta">
                                        {{ $institution->institution_type }}
                                        @if($institution->location)
                                            &nbsp;·&nbsp;<i class="fas fa-map-marker-alt me-1"></i>{{ $institution->location }}
                                        @endif
                                    </p>
                                    <div class="d-flex flex-wrap gap-1 mt-1">
                                        @if($institution->providerProfile?->isVerified())
                                            <span class="mf-badge mf-badge--verified">
                                                <i class="fas fa-check-circle"></i>{{ __('MedFind Verified Institution') }}
                                            </span>
                                        @endif
                                        @if(!empty($institution->public_entitlements['featured_intake_campaign']))
                                            <span class="mf-badge mf-badge--intake">
                                                <i class="fas fa-star"></i>{{ __('Featured institution') }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            {{-- Intake banner --}}
                            @if(!empty($institution->public_entitlements['intake_promotion'])
                                && $institution->intake_campaign_title
                                && (!$institution->intake_campaign_ends_at || $institution->intake_campaign_ends_at->isFuture()))
                                <div class="mf-intake-banner">
                                    <strong>{{ $institution->intake_campaign_title }}</strong>
                                    @if($institution->intake_campaign_ends_at)
                                        <small>
                                            <i class="fas fa-clock me-1"></i>
                                            {{ __('Applications close :date', ['date' => $institution->intake_campaign_ends_at->format('d M Y')]) }}
                                        </small>
                                    @endif
                                </div>
                            @endif

                            {{-- Description --}}
                            @if($institution->about)
                                <p class="text-muted mt-3 mb-2" style="font-size:.86rem;line-height:1.7">
                                    {{ Str::limit(strip_tags($institution->about), 200) }}
                                </p>
                            @endif

                            {{-- Courses --}}
                            @if($institution->public_courses->isNotEmpty())
                                <div class="mt-3">
                                    <div style="font-size:.7rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--mf-muted);margin-bottom:.5rem">
                                        {{ __('Courses offered') }}
                                    </div>
                                    <div class="d-flex flex-wrap gap-2">
                                        @foreach($institution->public_courses->take(5) as $offered)
                                            <a href="{{ route('website.healthcare-course', ['slug' => $offered->slug]) }}"
                                               class="mf-course-tag {{ $course !== '' && Str::contains(Str::lower($offered->name), Str::lower($course)) ? 'is-match' : '' }}">
                                                @if($offered->is_featured)<i class="fas fa-star me-1" aria-hidden="true"></i>@endif{{ $offered->name }}
                                            </a>
                                        @endforeach
                                        @if($institution->public_courses->count() > 5)
                                            <a href="{{ route('website.healthcare-institution', ['slug' => $institution->slug]) }}#courses" class="mf-course-tag mf-course-tag--more">
                                                +{{ $institution->public_courses->count() - 5 }} {{ __('more') }}
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            @endif

                            {{-- CTA --}}
                            <div class="mt-3 pt-2 border-top d-flex gap-2 flex-wrap">
                                <a href="{{ route('website.healthcare-institution', ['slug' => $institution->slug]) }}"
                                   class="btn btn-sm btn-primary rounded-pill px-4">
                                    {{ __('View institution') }} <i class="fas fa-arrow-right ms-1"></i>
                                </a>
                                @if(!empty($institution->public_entitlements['whatsapp']) && $institution->whatsapp)
                                    <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $institution->whatsapp) }}"
                                       target="_blank" rel="noopener"
                                       class="btn btn-sm btn-outline-success rounded-pill px-3">
                                        <i class="fab fa-whatsapp me-1"></i>{{ __('WhatsApp') }}
                                    </a>
                                @endif
                            </div>
                        </div>
                    </article>
                </div>
            @empty
                <div class="col-12">
                    <div class="mf-empty">
                        <i class="fas fa-graduation-cap d-block mb-3"></i>
                        <h3>{{ __('No institutions found') }}</h3>
                        <p class="mb-3">
                            @if($course !== '')
                                {{ __('No institution offering :course is listed yet. Try another course or check back soon.', ['course' => __($course)]) }}
                            @elseif($term !== '' || $location !== '')
                                {{ __('No institutions match your search. Try a different course or location.') }}
                            @else
                                {{ __('Institutions will appear here once MedFind has reviewed and approved them.') }}
                            @endif
                        </p>
                        @if($term !== '' || $course !== '' || $location !== '')
                            <a href="{{ route('website.healthcare-courses') }}"
                               class="btn btn-outline-primary rounded-pill px-4">
                                {{ __('Clear search') }}
                            </a>
                        @endif
                    </div>
                </div>
            @endforelse
        </div>

        @if($institutions->hasPages())
            <div class="mt-5 d-flex justify-content-center">
                {{ $institutions->links() }}
            </div>
        @endif

        {{-- ── Plans ── --}}
        <section class="mt-5">
            <div class="text-center mb-4">
                <span class="mf-page-hero__eyebrow" style="color:var(--mf-blue)">{{ __('School visibility plans') }}</span>
                <h2 class="mt-2" style="font-weight:800;color:var(--mf-ink)">{{ __('Reach students across Kenya') }}</h2>
                <p class="text-muted">{{ __('Every listing is paid; there is no free listing. Choose the plan that fits your institution.') }}</p>
            </div>
            <div class="row g-4 justify-content-center">
                @foreach($plans as $index => $plan)
                    <div class="col-md-4">
                        <div class="mf-plan-card {{ $index === 1 ? 'mf-plan-card--featured' : '' }} h-100">
                            @if($index === 1)
                                <div class="mb-3"><span class="mf-plan-card__badge">{{ __('Most popular') }}</span></div>
                            @endif
                            <h3>{{ $plan['name'] }}</h3>
                            <p>{{ $plan['tagline'] ?? '' }}</p>
                            <div class="mf-plan-card__price">
                                KES {{ number_format($plan['price']) }}<span>/{{ $plan['duration'] }}</span>
                            </div>
                            <ul class="mt-3">
                                @foreach($plan['features'] as $feature)
                                    <li>{{ $feature }}</li>
                                @endforeach
                            </ul>
                            <a class="btn {{ $index === 1 ? 'btn-primary' : 'btn-outline-primary' }} rounded-pill w-100"
                               href="{{ route('website.partner.register', ['type' => 'school']) }}">
                                {{ __('Get started') }} <i class="fas fa-arrow-right ms-2"></i>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
            <p class="text-muted text-center small mt-3">
                <i class="fas fa-info-circle me-1"></i>
                {{ __('Your listing goes live only after MedFind approves it. Payment does not automatically mean approval or the MedFind Verified badge.') }}
            </p>
        </section>

        {{-- ── CTA strip ── --}}
        <div class="mf-cta-strip mt-5 row align-items-center g-3">
            <div class="col-md-8">
                <h2 class="mb-1">{{ __('Are you a healthcare training institution?') }}</h2>
                <p>{{ __('Register on MedFind, choose a visibility plan, and start connecting with students, nurses, clinicians and healthcare professionals across Kenya.') }}</p>
            </div>
            <div class="col-md-4 text-md-end">
                <a href="{{ route('website.partner.register', ['type' => 'school']) }}"
                   class="btn btn-danger rounded-pill px-5"
                   style="font-weight:600;min-height:48px;line-height:48px;padding-top:0;padding-bottom:0">
                    {{ __('Register your institution') }} <i class="fas fa-arrow-right ms-2"></i>
                </a>
            </div>
        </div>

    </div>{{-- /container --}}
</div>{{-- /mf-public-page --}}
<script>
document.addEventListener('DOMContentLoaded', function () {
    var toggle = document.querySelector('.mf-course-toggle');
    var grid = document.getElementById('mf-course-grid');
    if (!toggle || !grid) return;
    if (!grid.querySelector('.is-extra')) { toggle.hidden = true; return; }
    toggle.addEventListener('click', function () {
        var open = grid.classList.toggle('is-expanded');
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        toggle.innerHTML = (open ? toggle.dataset.less : toggle.dataset.more) + ' <i class="fas fa-chevron-' + (open ? 'up' : 'down') + ' ms-1"></i>';
    });
});
</script>
@include('seo.browse-links', ['browseType' => 'school'])
@endsection
