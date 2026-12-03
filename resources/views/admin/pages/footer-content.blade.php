@extends('admin.master_layout')

@section('title')
    <title>{{ __('Footer Pages') }}</title>
@endsection

@section('admin-content')
    <div class="main-content">
        <section class="section">
            <x-admin.breadcrumb :title="__('Footer Pages')" :list="[__('Dashboard') => route('admin.dashboard'), __('Footer Pages') => '#']" />
            <div class="card">
                <div class="card-body">
                    <nav class="nav nav-pills flex-wrap mb-4" aria-label="{{ __('Footer pages') }}">
                        @foreach ($pages as $key => [$label])
                            <a class="nav-link {{ $page === $key ? 'active' : '' }}"
                                @if ($page === $key) aria-current="page" @endif
                                href="{{ route('admin.footer-pages.edit', ['page' => $key, 'code' => $code]) }}">{{ __($label) }}</a>
                        @endforeach
                    </nav>

                    @if (session('message'))
                        <div class="alert alert-success" role="status">{{ session('message') }}</div>
                    @endif

                    <h2 class="h4">{{ __($pages[$page][0]) }}</h2>
                    @if (session('footer-language-warning'))
                        <div class="alert alert-warning" role="alert">{{ session('footer-language-warning') }}</div>
                    @endif

                    @if ($languages->count() > 1)
                        <form method="GET" action="{{ route('admin.footer-pages.edit', ['page' => $page]) }}" class="mb-3">
                            <label for="footer-language">{{ __('Content language') }}</label>
                            <div class="d-flex align-items-center">
                                <select id="footer-language" name="code" class="form-control w-auto mr-2">
                                    @foreach ($languages as $language)
                                        <option value="{{ $language->code }}" @selected($code === $language->code)>{{ $language->name }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn btn-outline-primary">{{ __('Open language') }}</button>
                            </div>
                        </form>
                    @else
                        <p class="text-muted">{{ __('Content language') }}: {{ $languages->first()?->name ?? $code }}</p>
                    @endif

                    <form method="POST" action="{{ route('admin.footer-pages.update', ['page' => $page, 'code' => $code]) }}">
                        @csrf
                        @method('PUT')
                        <div class="form-group">
                            <label for="footer-page-content">{{ __('Page content') }}</label>
                            <p id="footer-paste-help" class="text-muted">
                                {{ __('Copy the text from your Word document and paste it below. Paragraphs and line breaks are kept.') }}
                                @if ($page === 'faq')
                                    {{ __('Put each numbered question on its own line, followed by its answer.') }}
                                @endif
                            </p>
                            <textarea id="footer-page-content" name="content" class="form-control"
                                rows="18" style="height:auto; min-height:360px" maxlength="100000"
                                aria-describedby="footer-paste-help" required>{{ old('content', $content) }}</textarea>
                            @error('content') <p class="text-danger mt-2" role="alert">{{ $message }}</p> @enderror
                        </div>
                        <button type="submit" class="btn btn-primary">{{ __('Save and publish') }}</button>
                        <a class="btn btn-outline-secondary" href="{{ $publicUrl }}" target="_blank" rel="noopener">{{ __('View public page') }}</a>
                    </form>
                </div>
            </div>
        </section>
    </div>
@endsection
