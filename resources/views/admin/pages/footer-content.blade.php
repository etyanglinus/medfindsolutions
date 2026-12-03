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
                                href="{{ route('admin.footer-pages.edit', ['page' => $key]) }}">{{ __($label) }}</a>
                        @endforeach
                    </nav>

                    @if (session('message'))
                        <div class="alert alert-success" role="status">{{ session('message') }}</div>
                    @endif

                    <div class="d-flex flex-wrap align-items-center justify-content-between mb-3">
                        <h2 class="h4 mb-2">{{ __($pages[$page][0]) }}</h2>
                        @if ($hasDraft)
                            <a class="btn btn-outline-primary mb-2"
                                href="{{ route('admin.footer-pages.edit', ['page' => $page, 'draft' => $showDraft ? null : 1]) }}">
                                {{ $showDraft ? __('View saved content') : __('Open supplied draft') }}
                            </a>
                        @endif
                    </div>
                    @if ($showDraft)
                        <p class="text-muted">{{ __('This draft becomes public when you click Save and publish.') }}
                            @if ($page === 'disclaimer')
                                {{ __('Replace the effective date placeholder before publishing.') }}
                            @endif
                        </p>
                    @endif
                    <form method="POST" action="{{ route('admin.footer-pages.update', ['page' => $page]) }}">
                        @csrf
                        @method('PUT')
                        <div class="form-group">
                            <label for="footer-page-content">{{ __('Page content') }}</label>
                            <p id="footer-paste-help" class="text-muted">
                                {{ __('Copy the text from your Word document and paste it below. Paragraphs and line breaks are kept.') }}
                                @if ($page === 'about-us')
                                    {{ __('You can use Markdown for headings, bold text, dividers, and bullet lists.') }}
                                @elseif ($page === 'faq')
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
