{{-- Healthcare Courses search: course dropdown (client's full list), location, optional keyword.
     Usage: @include('patient.partials.course-search', ['variant' => 'hero' | 'home']) --}}
@php
    $selectedCourse = $course ?? request('course', '');
    $selectedLocation = $location ?? request('location', '');
    $keyword = $term ?? request('q', '');
    $formId = 'mf-course-search-' . ($variant ?? 'hero');
@endphp
<form method="GET" action="{{ route('website.healthcare-courses') }}" class="mf-course-search mf-course-search--{{ $variant ?? 'hero' }}" id="{{ $formId }}" role="search" aria-label="{{ __('Search healthcare courses') }}">
    <div class="mf-course-search__field mf-course-search__field--course">
        <label for="{{ $formId }}-course"><i class="fas fa-graduation-cap" aria-hidden="true"></i>{{ __('Course') }}</label>
        <select id="{{ $formId }}-course" name="course">
            <option value="">{{ __('All healthcare courses') }}</option>
            @foreach(\App\Support\HealthcareDirectoryCatalog::COURSES as $option)
                <option value="{{ $option }}" @selected($selectedCourse === $option)>{{ __($option) }}</option>
            @endforeach
        </select>
    </div>
    <div class="mf-course-search__field">
        <label for="{{ $formId }}-location"><i class="fas fa-map-marker-alt" aria-hidden="true"></i>{{ __('Location') }}</label>
        <select id="{{ $formId }}-location" name="location">
            <option value="">{{ __('Anywhere in Kenya') }}</option>
            @foreach(\App\Support\HealthcareDirectoryCatalog::KENYA_COUNTIES as $county)
                <option value="{{ $county }}" @selected($selectedLocation === $county)>{{ $county }}</option>
            @endforeach
        </select>
    </div>
    @if(($variant ?? 'hero') === 'hero')
        <div class="mf-course-search__field">
            <label for="{{ $formId }}-q"><i class="fas fa-search" aria-hidden="true"></i>{{ __('Institution or keyword') }}</label>
            <input id="{{ $formId }}-q" type="search" name="q" value="{{ $keyword }}" placeholder="{{ __('e.g. KMTC, Nairobi') }}">
        </div>
    @endif
    <button type="submit" class="mf-course-search__submit"><i class="fas fa-search me-2" aria-hidden="true"></i>{{ __('Find courses') }}</button>
</form>
