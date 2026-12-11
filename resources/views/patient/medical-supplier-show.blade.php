@extends('layouts.patient.layout')
@push('seo')@include('seo.jsonld', ['data' => \App\Support\StructuredData::supplier($supplier)])@include('seo.jsonld', ['data' => \App\Support\StructuredData::breadcrumbs([['name' => __('Home'), 'url' => route('home')], ['name' => __('Medical suppliers'), 'url' => route('website.medical-suppliers')], ['name' => $supplier->name, 'url' => url()->current()]])])@endpush
@section('title')<title>{{ $supplier->name }} – {{ __('Medical Supplier') }} – {{ $setting->app_name }}</title>@endsection
@section('meta')<meta name="description" content="{{ \Illuminate\Support\Str::limit($supplier->description ?: __('Medical supplier in Kenya. Explore products and request a quotation.'), 155) }}">@endsection
@section('patient-content')
@php
    $e = $supplier->public_entitlements;
    $media = fn ($path, $prefix) => asset(str_starts_with($path, $prefix) ? 'uploads/store/'.$path : $path);
    $canQuote = !empty($e['inquiries']);
    $whatsApp = $supplier->whatsapp ? 'https://wa.me/'.preg_replace('/\D+/', '', $supplier->whatsapp) : null;
    $catalogues = !empty($e['catalogue']) ? $supplier->public_products->filter(fn ($p) => $p->catalogue_is_public && $p->catalogue_path) : collect();
    $mainCats = $supplier->main_categories;
    $sections = array_filter([
        'products' => __('Products'), 'about' => __('About'),
        'brands' => $supplier->brands ? __('Brands') : null, 'services' => $supplier->services ? __('Services') : null,
        'catalogues' => $catalogues->isNotEmpty() ? __('Catalogues') : null, 'gallery' => $supplier->gallery_images ? __('Gallery') : null,
        'areas' => $supplier->counties_served ? __('Areas served') : null,
    ]);
@endphp
<div class="mf-public-page mf-supplier-profile">
    <div class="mf-supplier-profile__cover" @if($supplier->cover_image) style="background-image:url('{{ $media($supplier->cover_image, 'partner-covers/') }}')" @endif></div>

    <div class="container">
        <nav aria-label="{{ __('Breadcrumb') }}" class="mf-crumbs"><a href="{{ route('website.medical-suppliers') }}"><i class="fas fa-arrow-left me-1" aria-hidden="true"></i>{{ __('All medical suppliers') }}</a></nav>

        @if(session('quote_sent'))
            <div class="alert alert-success d-flex flex-wrap align-items-center gap-2 mf-quote-sent" role="status">
                <i class="fas fa-check-circle" aria-hidden="true"></i><span class="flex-grow-1">{{ session('quote_sent') }}</span>
                @if($whatsApp)<a class="btn btn-sm btn-success rounded-pill" target="_blank" rel="noopener" href="{{ $whatsApp }}?text={{ rawurlencode(__('Hello :name, I have just sent you a quotation request through MedFind.', ['name' => $supplier->name])) }}"><i class="fab fa-whatsapp me-1" aria-hidden="true"></i>{{ __('Also message on WhatsApp') }}</a>@endif
            </div>
        @endif

        {{-- ── Business header ── --}}
        <header class="mf-supplier-head">
            <div class="mf-supplier-head__logo">
                @if($supplier->logo)<img src="{{ $media($supplier->logo, 'partner-logos/') }}" alt="{{ $supplier->name }} {{ __('logo') }}">@else<i class="fas fa-building" aria-hidden="true"></i>@endif
            </div>
            <div class="mf-supplier-head__main">
                <span class="mf-supplier-head__kicker"><i class="fas fa-industry me-1" aria-hidden="true"></i>{{ __('Medical Supplier') }}</span>
                <h1>{{ $supplier->name }}</h1>
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    @include('patient.partials.partner-verified-badge', ['profile' => $supplier->providerProfile])
                    @foreach($supplier->supplier_types ?? [] as $type)<span class="mf-badge">{{ __($type) }}</span>@endforeach
                </div>
                <ul class="mf-supplier-head__facts">
                    @if($supplier->address)<li><i class="fas fa-map-marker-alt" aria-hidden="true"></i>{{ $supplier->address }}</li>@endif
                    @if($supplier->year_established)<li><i class="fas fa-calendar-alt" aria-hidden="true"></i>{{ __('Established :year', ['year' => $supplier->year_established]) }}</li>@endif
                    @if($supplier->counties_served)<li><i class="fas fa-truck" aria-hidden="true"></i>{{ __('Serves') }} {{ collect($supplier->counties_served)->take(3)->implode(', ') }}@if(count($supplier->counties_served) > 3) <a href="#areas">+{{ count($supplier->counties_served) - 3 }}</a>@endif</li>@endif
                    <li><i class="fas fa-box-open" aria-hidden="true"></i>{{ trans_choice(':count product|:count products', $supplier->public_products->count(), ['count' => $supplier->public_products->count()]) }}</li>
                </ul>
            </div>
            <div class="mf-supplier-head__actions">
                @if($canQuote)<a href="#quote" data-quote="" class="btn btn-primary rounded-pill px-4"><i class="fas fa-file-invoice me-2" aria-hidden="true"></i>{{ __('Request Quotation') }}</a>@endif
                @if($whatsApp)<a href="{{ $whatsApp }}" target="_blank" rel="noopener" class="btn btn-outline-success rounded-pill px-3"><i class="fab fa-whatsapp me-1" aria-hidden="true"></i>{{ __('WhatsApp') }}</a>@endif
                @if($supplier->website)<a href="{{ $supplier->website }}" target="_blank" rel="noopener nofollow" class="btn btn-link px-2">{{ __('Visit Supplier Website') }} →</a>@endif
            </div>
        </header>

        @if($supplier->promotional_banner)
            <img src="{{ asset('uploads/store/'.$supplier->promotional_banner) }}" alt="{{ __('Promotion from :name', ['name' => $supplier->name]) }}" class="img-fluid rounded-4 mt-4 w-100">
        @endif

        <nav class="mf-subnav" aria-label="{{ __('Sections') }}">
            @foreach($sections as $id => $label)<a href="#{{ $id }}">{{ $label }}</a>@endforeach
            <a href="#contact">{{ __('Contact') }}</a>
        </nav>

        <div class="row g-4 g-lg-5">
            <div class="col-lg-8">

                {{-- Products --}}
                <section id="products" class="mf-profile-section">
                    <div class="d-flex justify-content-between align-items-end flex-wrap gap-2 mb-3">
                        <h2>{{ __('Products') }}</h2>
                        @if($supplier->product_categories->count() > 1)
                            <div class="mf-chip-filter" role="group" aria-label="{{ __('Filter products by category') }}">
                                <button type="button" class="is-active" data-product-filter="">{{ __('All') }}</button>
                                @foreach($supplier->public_products->pluck('category')->filter()->unique('id') as $cat)
                                    <button type="button" data-product-filter="{{ $cat->id }}">{{ $cat->name }}</button>
                                @endforeach
                            </div>
                        @endif
                    </div>
                    <div class="row g-3">
                        @forelse($supplier->public_products as $product)
                            @php($productUrl = route('website.medical-supplier.product', ['slug' => $supplier->slug, 'productSlug' => $product->slug]))
                            <div class="col-sm-6 col-xl-4" data-product-category="{{ $product->medical_supplier_category_id }}">
                                <article class="mf-product-card h-100">
                                    <a href="{{ $productUrl }}" class="mf-product-card__img" tabindex="-1" aria-hidden="true">
                                        @if($product->image)<img src="{{ asset('uploads/store/'.$product->image) }}" alt="" loading="lazy">@else<i class="fas {{ \App\Support\HealthcareDirectoryCatalog::categoryIcon($product->category?->parent?->name ?? $product->category?->name) }}"></i>@endif
                                        @if($product->is_featured)<span class="mf-product-card__flag"><i class="fas fa-star" aria-hidden="true"></i> {{ __('Featured') }}</span>@endif
                                    </a>
                                    <div class="mf-product-card__body">
                                        @if($product->category)<div class="mf-product-card__cat">{{ $product->category->name }}</div>@endif
                                        <h3 class="mf-product-card__name"><a href="{{ $productUrl }}">{{ $product->name }}</a></h3>
                                        @if($product->brand)<p class="small mb-1"><span class="text-muted">{{ __('Brand') }}:</span> {{ $product->brand }}{{ $product->model ? ' · '.$product->model : '' }}</p>@endif
                                        @if($product->description)<p class="small text-muted mb-2 mf-clamp-2">{{ \Illuminate\Support\Str::limit(strip_tags($product->description), 110) }}</p>@endif
                                        @if($canQuote)<a href="#quote" data-quote="{{ $product->id }}" class="btn btn-sm btn-primary rounded-pill w-100 mt-auto">{{ __('Request Quotation') }}</a>@endif
                                    </div>
                                </article>
                            </div>
                        @empty
                            <div class="col-12"><div class="mf-empty py-4"><p class="mb-2">{{ __('This supplier has not listed individual products yet.') }}</p>@if($canQuote)<a href="#quote" data-quote="" class="btn btn-outline-primary rounded-pill btn-sm">{{ __('Ask for a quotation anyway') }}</a>@endif</div></div>
                        @endforelse
                    </div>
                </section>

                {{-- About --}}
                <section id="about" class="mf-profile-section">
                    <h2>{{ __('About :name', ['name' => $supplier->name]) }}</h2>
                    @if($supplier->description)<div class="mf-prose">{!! nl2br(e($supplier->description)) !!}</div>@endif
                    @if($mainCats->isNotEmpty())
                        <h3 class="h6 mt-4">{{ __('Categories supplied') }}</h3>
                        <ul class="mf-cat-list">
                            @foreach($mainCats as $main)
                                @php($subs = $supplier->product_categories->where('parent_id', $main->id))
                                <li>
                                    <a href="{{ route('website.medical-suppliers', ['category' => $main->slug]) }}"><i class="fas {{ \App\Support\HealthcareDirectoryCatalog::categoryIcon($main->name) }}" aria-hidden="true"></i>{{ $main->name }}</a>
                                    @if($subs->isNotEmpty())<span>{{ $subs->pluck('name')->implode(' · ') }}</span>@endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                @if($supplier->brands)
                    <section id="brands" class="mf-profile-section">
                        <h2>{{ __('Brands') }}</h2>
                        <div class="d-flex flex-wrap gap-2">@foreach($supplier->brands as $brandName)<a class="mf-tag" href="{{ route('website.medical-suppliers', ['brand' => $brandName]) }}">{{ $brandName }}</a>@endforeach</div>
                    </section>
                @endif

                @if($supplier->services)
                    <section id="services" class="mf-profile-section">
                        <h2>{{ __('Services') }}</h2>
                        <ul class="mf-check-list">@foreach($supplier->services as $service)<li><i class="fas fa-check" aria-hidden="true"></i>{{ $service }}</li>@endforeach</ul>
                    </section>
                @endif

                @if($catalogues->isNotEmpty())
                    <section id="catalogues" class="mf-profile-section">
                        <h2>{{ __('Catalogues & documents') }}</h2>
                        <ul class="mf-doc-list">
                            @foreach($catalogues as $product)
                                <li><a href="{{ route('website.medical-supplier.catalogue', ['slug' => $supplier->slug, 'product' => $product->id]) }}"><i class="fas fa-file-pdf" aria-hidden="true"></i><span>{{ __(':product catalogue', ['product' => $product->name]) }}</span><small>PDF</small></a></li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if($supplier->gallery_images)
                    <section id="gallery" class="mf-profile-section">
                        <h2>{{ __('Gallery') }}</h2>
                        <div class="mf-gallery">@foreach($supplier->gallery_images as $image)<a href="{{ asset('uploads/store/'.$image) }}" target="_blank" rel="noopener"><img src="{{ asset('uploads/store/'.$image) }}" alt="{{ __('Photo from :name', ['name' => $supplier->name]) }}" loading="lazy"></a>@endforeach</div>
                    </section>
                @endif

                @if($supplier->counties_served)
                    <section id="areas" class="mf-profile-section">
                        <h2>{{ __('Areas served') }}</h2>
                        <div class="d-flex flex-wrap gap-2">@foreach($supplier->counties_served as $area)<span class="mf-tag"><i class="fas fa-map-marker-alt me-1" aria-hidden="true"></i>{{ $area }}</span>@endforeach</div>
                    </section>
                @endif
            </div>

            {{-- Contact sidebar --}}
            <aside class="col-lg-4">
                <div class="mf-contact-card" id="contact">
                    <h2 class="h5">{{ __('Contact supplier') }}</h2>
                    @if($supplier->contact_person)<p class="mb-2"><i class="fas fa-user" aria-hidden="true"></i>{{ $supplier->contact_person }}</p>@endif
                    @if($supplier->phone)<p class="mb-2"><i class="fas fa-phone" aria-hidden="true"></i><a href="tel:{{ preg_replace('/\s+/', '', $supplier->phone) }}">{{ $supplier->phone }}</a></p>@endif
                    @if($supplier->official_email)<p class="mb-2"><i class="fas fa-envelope" aria-hidden="true"></i><a href="mailto:{{ $supplier->official_email }}">{{ $supplier->official_email }}</a></p>@endif
                    @if($supplier->website)<p class="mb-2"><i class="fas fa-globe" aria-hidden="true"></i><a href="{{ $supplier->website }}" target="_blank" rel="noopener nofollow">{{ __('Visit Supplier Website') }} →</a></p>@endif
                    @if($supplier->social_links)
                        <div class="mf-social mb-3">@foreach($supplier->social_links as $network => $url)@if($url)<a href="{{ $url }}" target="_blank" rel="noopener nofollow" aria-label="{{ ucfirst($network) }}"><i class="fab fa-{{ $network === 'twitter' ? 'twitter' : strtolower($network) }}" aria-hidden="true"></i></a>@endif @endforeach</div>
                    @endif
                    @if($canQuote)<a href="#quote" data-quote="" class="btn btn-primary rounded-pill w-100 mb-2">{{ __('Request Quotation') }}</a>@endif
                    @if($whatsApp)<a href="{{ $whatsApp }}" target="_blank" rel="noopener" class="btn btn-outline-success rounded-pill w-100"><i class="fab fa-whatsapp me-1" aria-hidden="true"></i>{{ __('Chat on WhatsApp') }}</a>@endif
                    <p class="small text-muted mt-3 mb-0">{{ __('MedFind does not sell products or process payments. Prices, availability and delivery are agreed directly with the supplier.') }}</p>
                </div>
            </aside>
        </div>
    </div>

    @if($canQuote)
        <div class="mf-mobile-cta d-lg-none">
            <a href="#quote" data-quote="" class="btn btn-primary rounded-pill flex-grow-1">{{ __('Request Quotation') }}</a>
            @if($whatsApp)<a href="{{ $whatsApp }}" target="_blank" rel="noopener" class="btn btn-success rounded-pill" aria-label="{{ __('WhatsApp') }}"><i class="fab fa-whatsapp" aria-hidden="true"></i></a>@endif
            @if($supplier->phone)<a href="tel:{{ preg_replace('/\s+/', '', $supplier->phone) }}" class="btn btn-outline-primary rounded-pill" aria-label="{{ __('Call') }}"><i class="fas fa-phone" aria-hidden="true"></i></a>@endif
        </div>
    @endif
</div>
@if($canQuote)@include('patient.partials.supplier-quote-modal', ['supplier' => $supplier, 'products' => $supplier->public_products])@endif
<script>
document.querySelectorAll('[data-product-filter]').forEach(function (button) {
    button.addEventListener('click', function () {
        document.querySelectorAll('[data-product-filter]').forEach(function (b) { b.classList.toggle('is-active', b === button); });
        document.querySelectorAll('[data-product-category]').forEach(function (card) {
            card.hidden = button.dataset.productFilter !== '' && card.dataset.productCategory !== button.dataset.productFilter;
        });
    });
});
</script>
@endsection
